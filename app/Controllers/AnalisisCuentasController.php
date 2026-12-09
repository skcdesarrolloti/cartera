<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AccountAnalyticsRepository;
use App\Repositories\AreaRepository;
use App\Repositories\BalanceIndicadoresRepository;
use App\Repositories\CuentasResumenRepository;
use App\Repositories\Sync4142Repository;
use App\Services\AccountAnalyticsService;
use App\Services\FinancialAreaScopeService;
use App\Services\RequestContextService;
use Throwable;

final class AnalisisCuentasController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $db = Database::connection();
    $areaRepository = new AreaRepository($db);
    $areas = FinancialAreaScopeService::onlyFinancialArea($areaRepository->all());
    $selectedAreaId = FinancialAreaScopeService::forcedAreaId($areas);

    $tipo = RequestContextService::resolveTipo($this->request, 'ingresos');
    $availableYears = [];
    $availableCompareYears = [];
    $selectedCompareYear = 0;
    $isBalanceComparative = false;
    $isBalanceMonthlyValidation = false;
    $selectedCuentaMayor = '';
    $availableCuentaMayores = [];
    $selectedPresentacionBalance = 'horizontal';
    $applyBalanceAudit = false;
    $selectedBalanceMonthlyField = 'resultado';
    $selectedYear = (int)date('Y');
    $report = ['summary' => [], 'monthly' => [], 'major_rows' => [], 'account_rows' => []];
    $errorMessage = '';
    $lastUploadReport = [];

    try {
      if ($tipo === 'balance') {
        $isBalanceComparative = true;
        $balanceRepository = new BalanceIndicadoresRepository($db);
        $balanceRepository->ensureSchema();
        $availableYears = $balanceRepository->years();
         $selectedYear = RequestContextService::resolveYear($this->request, $availableYears);
     $availableYears = RequestContextService::buildYearOptions($availableYears, $selectedYear);
        // Regla global solicitada: el anio comparativo siempre es anio - 1.
        $selectedCompareYear = max(1900, $selectedYear - 1);
        $selectedCuentaMayor = RequestContextService::resolvePrefix($this->request, 'cuenta_mayor', '', 4);
        $selectedPresentacionBalance = RequestContextService::resolveInputEnum($this->request, 'presentacion_balance', ['horizontal', 'vertical', 'ambas'], 'horizontal');
        $availableCompareYears = $availableYears;
        $availableCuentaMayores = $balanceRepository->availableMajorsByYears($selectedYear, $selectedCompareYear, $selectedAreaId);
        $report = $balanceRepository->comparativeByYear($selectedYear, $selectedCompareYear, 300, $selectedAreaId, [
          'cuenta_mayor' => $selectedCuentaMayor,
        ]);
      } elseif ($tipo === 'balance_mensual') {
        $isBalanceComparative = true;
        $isBalanceMonthlyValidation = true;
        $selectedPresentacionBalance = 'horizontal';
        $balanceRepository = new BalanceIndicadoresRepository($db);
        $balanceRepository->ensureSchema();
        $syncRepository = new Sync4142Repository($db);
        $syncRepository->ensureSchema();
        $availableYears = $syncRepository->availableYears($selectedAreaId);
        $selectedYear = RequestContextService::resolveYear($this->request, $availableYears);
        $availableYears = RequestContextService::buildYearOptions($availableYears, $selectedYear);
        $selectedCompareYear = max(1900, $selectedYear - 1);
        $selectedCuentaMayor = RequestContextService::resolvePrefix($this->request, 'cuenta_mayor', '', 4);
        $applyBalanceAudit = ((int)$this->request->query('auditoria_balance', 0)) === 1;
        $queryFieldRaw = trim((string)$this->request->query('target_field', ''));
        $availableCompareYears = $availableYears;
        $availableCuentaMayoresMap = $syncRepository->majorsByYear($selectedAreaId, [$selectedYear, $selectedCompareYear], ['1', '2', '3']);
        $majors = [];
        foreach ((array)($availableCuentaMayoresMap[$selectedYear] ?? []) as $majorCode => $_flag) {
          $majors[] = ['cuenta_mayor' => (string)$majorCode];
        }
        usort($majors, static fn(array $a, array $b): int => strcmp((string)($a['cuenta_mayor'] ?? ''), (string)($b['cuenta_mayor'] ?? '')));
        $availableCuentaMayores = $majors;

        $cuentasResumenRepository = new CuentasResumenRepository($db);
        $monthlyPrefixes = $selectedCuentaMayor !== '' ? [$selectedCuentaMayor] : ['1', '2', '3'];
        if ($queryFieldRaw === 'resultado' || $queryFieldRaw === 'presupuesto') {
          $selectedBalanceMonthlyField = $queryFieldRaw;
        } elseif ($queryFieldRaw === 'resultado_fallback') {
          $selectedBalanceMonthlyField = 'resultado_fallback';
        } else {
          // Regla mensual para balance: tomar resultado y, si viene en 0,
          // usar presupuesto para evitar falsos ceros en periodos historicos.
          $selectedBalanceMonthlyField = 'resultado_fallback';
        }
        $monthlyBalanceAccounts = $cuentasResumenRepository->monthlyByAux($selectedAreaId, $selectedYear, $monthlyPrefixes, 800, true, '', $selectedBalanceMonthlyField);
        $monthlyBalanceAvailable=[];
        if ($selectedBalanceMonthlyField!=='presupuesto') {
          for ($cutMonth=1;$cutMonth<=12;$cutMonth++) {
            $monthlyBalanceAvailable[$cutMonth]=$balanceRepository->chartSnapshot($selectedAreaId,$selectedYear,$cutMonth,'',true)['values']!==[];
          }
        }
        $monthlyBalanceDiagnostic = [
          'rows_123' => 0,
          'rows_45' => 0,
          'has_data_123' => false,
          'has_data_45' => false,
        ];
        try {
          $stmtDiag = $db->prepare(
            "SELECT
               SUM(CASE WHEN (c.cuenta_aux LIKE '1%' OR c.cuenta_aux LIKE '2%' OR c.cuenta_aux LIKE '3%') THEN 1 ELSE 0 END) AS rows_123,
               SUM(CASE WHEN (c.cuenta_aux LIKE '4%' OR c.cuenta_aux LIKE '5%') THEN 1 ELSE 0 END) AS rows_45
             FROM cuentas_proyeccion_mensual m
             INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
             WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ?"
          );
          if ($stmtDiag !== false) {
            $stmtDiag->bind_param('ii', $selectedAreaId, $selectedYear);
            if ($stmtDiag->execute()) {
              $diagRow = (array)($stmtDiag->get_result()->fetch_assoc() ?: []);
              $rows123 = (int)($diagRow['rows_123'] ?? 0);
              $rows45 = (int)($diagRow['rows_45'] ?? 0);
              $monthlyBalanceDiagnostic = [
                'rows_123' => $rows123,
                'rows_45' => $rows45,
                'has_data_123' => $rows123 > 0,
                'has_data_45' => $rows45 > 0,
              ];
            }
            $stmtDiag->close();
          }
        } catch (\Throwable $diagError) {
          // Diagnostico opcional: no bloquea la vista.
        }

        $report = [
          'summary' => [],
          'monthly' => [],
          'major_rows' => [],
          'account_rows' => [],
          'monthly_balance_accounts' => $monthlyBalanceAccounts,
          'monthly_balance_available' => $monthlyBalanceAvailable,
          'monthly_balance_major' => $selectedCuentaMayor,
          'monthly_balance_field' => $selectedBalanceMonthlyField,
          'monthly_balance_diagnostic' => $monthlyBalanceDiagnostic,
          'balance_monthly_only' => true,
        ];
      } else {
        $service = new AccountAnalyticsService(new AccountAnalyticsRepository($db));
        $prefixes = $service->prefixesByType($tipo);
        $availableYears = $selectedAreaId > 0 ? $service->availableYears($selectedAreaId, $prefixes) : [];
         $selectedYear = RequestContextService::resolveYear($this->request, $availableYears);
     $availableYears = RequestContextService::buildYearOptions($availableYears, $selectedYear);
        $report = $service->buildAnalisisReport($selectedAreaId, $selectedYear, $tipo);
      }
    } catch (Throwable $e) {
      $errorMessage = $e->getMessage();
    }

    if ($isBalanceMonthlyValidation && isset($_SESSION['sync_4142_last_report']) && is_array($_SESSION['sync_4142_last_report'])) {
      $sessionReport = (array)$_SESSION['sync_4142_last_report'];
      $sessionAreaId = (int)($sessionReport['area_id'] ?? 0);
      if ($sessionAreaId === $selectedAreaId) {
        $lastUploadReport = (array)($sessionReport['result'] ?? []);
        $lastUploadReport['target_field'] = (string)($sessionReport['target_field'] ?? '');
        $lastUploadReport['generated_at'] = (string)($sessionReport['generated_at'] ?? '');
      }
    }

    if ($tipo === 'gastos') {
      $title = 'Analisis de cuentas de gastos';
    } elseif ($tipo === 'balance_mensual') {
      $title = 'Validacion de cuentas de balance mensual';
    } elseif ($tipo === 'balance') {
      $title = 'Analisis de cuentas de balance';
    } else {
      $title = 'Analisis de cuentas de ingresos';
    }
    $viewPath = dirname(__DIR__) . '/Views/finanzas/analisis_cuentas/index.php';
    require $viewPath;
  }
}


