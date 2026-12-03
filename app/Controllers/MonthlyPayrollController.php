<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Navigation\DashboardSidebarMenuBuilder;
use App\Repositories\{AreaRepository, FinancialProjectionRepository, AccountMatrixReadRepository, MonthlyPayrollRepository};
use App\Services\{FinancialAreaScopeService, BalanceMatrixService, MonthlyPayrollService, RequestContextService};
use App\Support\BudgetWorkspace;

final class MonthlyPayrollController
{
    public function __construct(private Request $request) {}

    public function handle(): void
    {
        $db = Database::connection();
        $area = FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
        $year = RequestContextService::resolveYear($this->request, [], 1900, 2199);
        $month = RequestContextService::resolvePositiveInt($this->request, 'mes', (int)date('n'), 1, 12);
        $profile = RequestContextService::resolveIncomeProfile($this->request);
        $context = ['area_id' => $area, 'anio' => $year, 'mes' => $month, 'income_profile' => $profile, 'presupuesto_anio' => $year,
            'recaudos_area_id' => RequestContextService::resolvePositiveInt($this->request, 'recaudos_area_id', $area, 1, PHP_INT_MAX)];
        $base = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
        if ($base === '.') $base = '';
        $link = static fn(array $extra = []): string => $base . BudgetWorkspace::PATH . '/costos-gastos/nomina?' . http_build_query(array_replace($context, $extra), '', '&', PHP_QUERY_RFC3986);
        $catalog = (new FinancialProjectionRepository($db))->catalog($area);
        $rules = (new AccountMatrixReadRepository($db))->rules($area);
        $detail = (new BalanceMatrixService())->detailValues(array_fill_keys(array_keys($catalog), 0.), $rules);
        $catalog = array_filter(array_intersect_key($catalog, $detail), static fn($code) => in_array(substr((string)$code, 0, 1), ['2', '5', '6', '7'], true), ARRAY_FILTER_USE_KEY);
        $repository = new MonthlyPayrollRepository($db);
        $versions = $repository->versions($area, $year, $month);
        $plan = $versions[0]['plan'] ?? MonthlyPayrollService::defaults($year, $catalog);
        $expected = (int)($versions[0]['id'] ?? 0);
        $readOnly = false; $versionLabel = ''; $errors = []; $message = '';
        $version = (string)$this->request->query('version', '');
        if ($version !== '') {
            foreach ($versions as $row) if ((string)$row['id'] === $version) {
                $readOnly = true; $plan = $row['plan']; $versionLabel = 'Versión ' . $row['id'] . ' · ' . $row['created_at']; break;
            }
            if (!$readOnly) { http_response_code(404); echo 'Versión no encontrada para este mes y año.'; return; }
        }
        $_SESSION['monthly_payroll_csrf'] ??= bin2hex(random_bytes(32));
        $csrf = (string)$_SESSION['monthly_payroll_csrf'];
        $jsonRequest = str_contains((string)$this->request->server('HTTP_ACCEPT', ''), 'application/json');
        if ($this->request->method() === 'POST') {
            try {
                if ($readOnly) throw new \InvalidArgumentException('El historial es de consulta.');
                if (!is_string($this->request->post('csrf')) || !hash_equals($csrf, $this->request->post('csrf'))) throw new \InvalidArgumentException('La sesión venció. Recarga antes de guardar.');
                FinancialAreaScopeService::assertDestination($this->request->post('area_id'), $area);
                $action = (string)$this->request->post('action', '');
                if (!in_array($action, ['calculate', 'save'], true) || ($jsonRequest && $action !== 'calculate')) throw new \InvalidArgumentException('Acción no permitida.');
                $raw = $this->request->post('payload', '');
                if (!is_string($raw) || strlen($raw) > 2000000) throw new \InvalidArgumentException('La nómina excede el tamaño permitido.');
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($decoded)) throw new \InvalidArgumentException('Contenido de nómina inválido.');
                $submitted = MonthlyPayrollService::validate($decoded, $catalog);
                // Mantiene el expected del formulario, incluso tras un conflicto o recalculo.
                $expectedRaw = $this->request->post('expected');
                if (!is_scalar($expectedRaw) || filter_var($expectedRaw, FILTER_VALIDATE_INT) === false || (int)$expectedRaw < 0) throw new \InvalidArgumentException('Versión esperada inválida.');
                $expected = (int)$expectedRaw; $plan = $submitted;
                $calculation = MonthlyPayrollService::calculate($plan, $year, $month, $catalog);
                if ($jsonRequest) {
                    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
                    echo json_encode($calculation, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE); return;
                }
                if ($action === 'save') {
                    $reason = $this->request->post('reason', '');
                    if (!is_string($reason) || mb_strlen(trim($reason)) < 8 || mb_strlen(trim($reason)) > 2000) throw new \InvalidArgumentException('Explica el motivo del guardado (8 a 2000 caracteres).');
                    $id = $repository->append($area, $year, $month, $plan, trim($reason), $expected);
                    header('Location: ' . $link(['saved' => $id]), true, 303); return;
                }
                $message = 'Cálculo actualizado. La propuesta todavía no se ha guardado.';
            } catch (\Throwable $error) {
                if ($jsonRequest) {
                    http_response_code(422); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
                    echo json_encode(['error' => $error->getMessage()], JSON_UNESCAPED_UNICODE); return;
                }
                // El navegador conserva el payload enviado para corregir errores de validacion.
                if (isset($decoded) && is_array($decoded)) $rejectedPayload = $decoded;
                $errors[] = $error->getMessage();
            }
        } elseif ($this->request->method() !== 'GET') {
            http_response_code(405); header('Allow: GET, POST'); return;
        }
        if ((int)$this->request->query('saved', 0) === (int)($versions[0]['id'] ?? -1)) $message = 'Nómina del mes guardada con historial.';
        $calculation = MonthlyPayrollService::calculate($plan, $year, $month, $catalog);
        $sidebarSections = (new DashboardSidebarMenuBuilder())->build($year, $month, $context['recaudos_area_id'], 0, '', 'informe_anio', '', '', '', $profile, $area, $year);
        header('Cache-Control: no-store');
        require dirname(__DIR__) . '/Views/finanzas/presupuesto_nomina.php';
    }
}
