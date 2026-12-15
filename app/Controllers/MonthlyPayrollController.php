<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Navigation\DashboardSidebarMenuBuilder;
use App\Repositories\{AreaRepository, FinancialProjectionRepository, AccountMatrixReadRepository, MonthlyPayrollRepository,BudgetAccountAnalysisRepository};
use App\Services\{FinancialAreaScopeService, BalanceMatrixService, MonthlyPayrollService, RequestContextService, PayrollUniformService, PayrollCopyService, PayrollMonthlyInputsService};
use App\Support\BudgetWorkspace;

final class MonthlyPayrollController
{
    private ?array $uniformGroup=null;
    private ?array $salesSnapshot=null;
    private ?array $rentalSnapshot=null;
    public function __construct(private Request $request) {}

    public function handle(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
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
        $plan = MonthlyPayrollService::forBudget($versions[0]['plan'] ?? MonthlyPayrollService::defaults($year, $catalog), $catalog, $year);
        $expected = (int)($versions[0]['id'] ?? 0);
        $readOnly = false; $versionLabel = ''; $errors = []; $message = ''; $reviewInput = [];
        $version = (string)$this->request->query('version', '');
        if ($version !== '') {
            foreach ($versions as $row) if ((string)$row['id'] === $version) {
                $readOnly = true; $plan = PayrollUniformService::upgrade($row['plan']); $versionLabel = 'Versión ' . $row['id'] . ' · ' . $row['created_at']; break;
            }
            if (!$readOnly) { http_response_code(404); echo 'Versión no encontrada para este mes y año.'; return; }
        }
        $groupUniformPlan=$readOnly?null:((new BudgetAccountAnalysisRepository($db))->latestByYear($area,$year)['51055105']['plan']['uniform_headcount']??null);
        $this->uniformGroup=$groupUniformPlan;
        $salesSnapshot=$readOnly?null:(new \App\Repositories\BillingForecastRepository($db,\App\Services\SalesCommissionBudgetService::ACCOUNT))->latestAdopted($area,$year-1);
        if(!isset($salesSnapshot['plan']['sales_commission_budget']))$salesSnapshot=null;
        $this->salesSnapshot=$salesSnapshot;
        $rentalSnapshot=$readOnly?($plan['rental_payroll_snapshot']??null):(new \App\Repositories\BusinessAdvisorAllocationRepository($db))->latestPayrollApplied($area,$year);$this->rentalSnapshot=$rentalSnapshot;
        $rentalAmounts=\App\Services\RentalAdvisorPayrollService::amounts($rentalSnapshot);
        $salesCommissions=$salesSnapshot?\App\Services\SalesCommissionBudgetService::calculate($salesSnapshot['plan']['sales_commission_budget'])['employees']:[];
        $_SESSION['monthly_payroll_csrf'] ??= bin2hex(random_bytes(32));
        $csrf = (string)$_SESSION['monthly_payroll_csrf'];
        $jsonRequest = str_contains((string)$this->request->server('HTTP_ACCEPT', ''), 'application/json');
        if ($this->request->method() === 'POST') {
            try {
                if ($readOnly) throw new \InvalidArgumentException('El historial es de consulta.');
                if (!is_string($this->request->post('csrf')) || !hash_equals($csrf, $this->request->post('csrf'))) throw new \InvalidArgumentException('La sesión venció. Recarga antes de guardar.');
                FinancialAreaScopeService::assertDestination($this->request->post('area_id'), $area);
                $action = (string)$this->request->post('action', '');
                if (!in_array($action, ['calculate', 'save', 'preview_copy', 'confirm_copy', 'save_monthly_inputs', 'add_budget_position','complete_deductions','retired_old_age','annual_parameters'], true) || ($jsonRequest && $action !== 'calculate')) throw new \InvalidArgumentException('Acción no permitida.');
                if($action==='annual_parameters'){
                    $snapshots=$repository->latestByYear($area,$year);
                    $known=json_decode((string)$this->request->post('annual_expected',''),true,512,JSON_THROW_ON_ERROR);
                    foreach(range(1,12) as $m)if(!isset($known[$m])||(int)$known[$m]!==($snapshots[$m]['id']??0))throw new \InvalidArgumentException('Cambió la nómina del mes '.$m.'. Recarga antes de actualizar parámetros.');
                    $input=$this->request->post('annual_parameters');if(!is_array($input))throw new \InvalidArgumentException('Parámetros anuales inválidos.');
                    if($year>=2028){
                        $reference=\App\Services\PayrollAnnualParametersService::reference($repository->latestByYear($area,$year-1));
                        if($reference===null)throw new \InvalidArgumentException('Guarda primero el mínimo y auxilio de diciembre de '.($year-1).' para precargar las bases.');
                        if((int)$this->request->post('annual_reference_version',0)!==$reference['version'])throw new \InvalidArgumentException('Cambió la base del año anterior. Recarga y revisa los porcentajes antes de guardar.');
                        $input['previous_minimum']=$reference['previous_minimum'];$input['previous_transport']=$reference['previous_transport'];
                    }
                    $targets=\App\Services\PayrollAnnualParametersService::prepare($snapshots,$year,$catalog,$input);
                    $repository->updateMonthlyInputs($area,$year,$month,(int)$known[$month],$targets,'Mínimo y auxilio anual: bases e incrementos independientes; condiciones pensionales y comisiones conservadas.');
                    header('Location: '.$link(['annual_parameters_saved'=>1]).'#annual-parameters',true,303);return;
                }
                if($action==='retired_old_age'){
                    $snapshots=$repository->latestByYear($area,$year);
                    $known=json_decode((string)$this->request->post('pension_expected',''),true,512,JSON_THROW_ON_ERROR);
                    foreach(range(1,12) as $m)if(!isset($known[$m])||(int)$known[$m]!==($snapshots[$m]['id']??0))throw new \InvalidArgumentException('Cambió la nómina del mes '.$m.'. Recarga antes de guardar la condición pensional.');
                    $targets=\App\Services\PayrollPensionStatusService::prepare($snapshots,$year,$catalog,$this->uniformGroup,$this->salesSnapshot,$this->rentalSnapshot,(string)$this->request->post('pension_employee'),(string)$this->request->post('pension_support'));
                    $repository->updateMonthlyInputs($area,$year,$month,(int)$known[$month],$targets,'Pensionado de vejez/jubilación: exención de aportes pensionales y solidaridad salarial individual; salud y comisiones conservadas.');
                    header('Location: '.$link(['pension_saved'=>1]).'#annual-deductions',true,303);return;
                }
                if($action==='complete_deductions'){
                    $snapshots=$repository->latestByYear($area,$year);
                    $known=json_decode((string)$this->request->post('deduction_expected',''),true,512,JSON_THROW_ON_ERROR);
                    foreach(range(1,12) as $m)if(!isset($known[$m])||(int)$known[$m]!==($snapshots[$m]['id']??0))throw new \InvalidArgumentException('Cambió la nómina del mes '.$m.'. Recarga antes de completar descuentos.');
                    $accounts=$this->request->post('deduction_accounts');$regimes=$this->request->post('deduction_regimes',[]);
                    if(!is_array($accounts)||!is_array($regimes))throw new \InvalidArgumentException('Configuración de descuentos inválida.');
                    $targets=\App\Services\PayrollDeductionBudgetService::prepare($snapshots,$year,$catalog,$this->uniformGroup,$this->salesSnapshot,$this->rentalSnapshot,$accounts,$regimes);
                    $repository->updateMonthlyInputs($area,$year,$month,(int)$known[$month],$targets,'Configuración anual de descuentos: salud y pensión 4 %, solidaridad por IBC y régimen; cuentas de pasivo. Sin modificar gastos ni comisiones.');
                    header('Location: '.$link(['deductions_saved'=>1]).'#annual-deductions',true,303);return;
                }
                if($action==='add_budget_position'){
                    $snapshots=$repository->latestByYear($area,$year);
                    $known=json_decode((string)$this->request->post('position_expected',''),true,512,JSON_THROW_ON_ERROR);
                    foreach(range(1,12) as $m)if(!isset($known[$m]) || (int)$known[$m]!==($snapshots[$m]['id']??0))throw new \InvalidArgumentException('Cambió la nómina del mes '.$m.'. Recarga antes de crear el puesto.');
                    $arl=filter_var($this->request->post('position_arl'),FILTER_VALIDATE_FLOAT);
                    $salary=filter_var($this->request->post('position_salary'),FILTER_VALIDATE_FLOAT);
                    if($arl===false||$salary===false)throw new \InvalidArgumentException('Diligencia salario y ARL presupuestados válidos.');
                    $targets=\App\Services\PayrollBudgetPositionService::prepare($snapshots,$year,$catalog,(string)$this->request->post('position_id'),(string)$this->request->post('position_name'),(string)$this->request->post('position_reference'),(string)$this->request->post('position_start'),(float)$arl,(float)$salary);
                    $repository->updateMonthlyInputs($area,$year,$month,(int)$known[$month],$targets,'Alta de puesto presupuestado: '.(string)$this->request->post('position_name').' · salario proyectado · ingreso '.(string)$this->request->post('position_start'));
                    header('Location: '.$link(['position_saved'=>1]).'#budget-position-costs',true,303);return;
                }
                if ($action === 'confirm_copy') {
                    $ids = $this->confirmCopy($repository, $catalog, $area, $year, $month);
                    $_SESSION['monthly_payroll_copy_result'] = ['area' => $area, 'year' => $year, 'month' => $month, 'months' => array_keys($ids)];
                    header('Location: ' . $link(['copied' => 1]), true, 303); return;
                }
                $raw = $this->request->post('payload', '');
                if (!is_string($raw) || strlen($raw) > 2000000) throw new \InvalidArgumentException('La nómina excede el tamaño permitido.');
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($decoded)) throw new \InvalidArgumentException('Contenido de nómina inválido.');
                if ($action === 'save_monthly_inputs') {
                    $changesJson = $this->request->post('monthly_changes'); $expectedJson = $this->request->post('monthly_expected');
                    if (!is_string($changesJson) || strlen($changesJson) > 2000000 || !is_string($expectedJson) || strlen($expectedJson) > 1000) throw new \InvalidArgumentException('Cuadro anual inválido.');
                    $monthlyChanges = json_decode($changesJson, true, 512, JSON_THROW_ON_ERROR);
                    $monthlyExpected = json_decode($expectedJson, true, 512, JSON_THROW_ON_ERROR);
                    if (!is_array($monthlyChanges) || !is_array($monthlyExpected)) throw new \InvalidArgumentException('Valores del cuadro anual inválidos.');
                }
                $submitted = MonthlyPayrollService::validate($decoded, $catalog);
                // Mantiene el expected del formulario, incluso tras un conflicto o recalculo.
                $expectedRaw = $this->request->post('expected');
                if (!is_scalar($expectedRaw) || filter_var($expectedRaw, FILTER_VALIDATE_INT) === false || (int)$expectedRaw < 0) throw new \InvalidArgumentException('Versión esperada inválida.');
                $expected = (int)$expectedRaw; $plan = $submitted;
                if ($action === 'save_monthly_inputs') {
                    foreach($monthlyChanges as$m=>$rows)foreach($rows as$id=>$values)if((isset($salesCommissions[$id])||(($rentalSnapshot['plan']['payroll_account']??'')==='51051805'&&isset($rentalAmounts[$id])))&&array_key_exists('commission',$values))throw new \InvalidArgumentException('Esta comisión se edita en su fuente de ventas o arriendos; no se suma manualmente en nómina.');
                    $targets = PayrollMonthlyInputsService::prepare($repository->latestByYear($area, $year), $month, $expected, $plan, $monthlyChanges, $monthlyExpected, $year, $catalog);
                    $ids = $repository->updateMonthlyInputs($area, $year, $month, $expected, $targets, 'Cuadro anual de comisiones y dotación · ' . $year);
                    $_SESSION['monthly_payroll_inputs_result'] = ['area' => $area, 'year' => $year, 'month' => $month, 'months' => array_keys($ids)];
                    header('Location: ' . $link(['monthly_saved' => 1]) . '#monthly-inputs-panel', true, 303); return;
                }
                $calculation = MonthlyPayrollService::calculate($plan, $year, $month, $catalog,$this->uniformGroup,$this->salesSnapshot,$this->rentalSnapshot);
                if ($action === 'preview_copy') $copyPreview = $this->previewCopy($repository, $catalog, $area, $year, $month, $expected, $plan);
                if ($jsonRequest) {
                    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
                    echo json_encode($calculation + ['academy' => \App\Services\PayrollComponentAcademy::all($plan+['uniform_headcount'=>$this->uniformGroup])], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE); return;
                }
                if ($action === 'save') {
                    $reason = $this->request->post('reason', '');
                    if (!is_string($reason) || mb_strlen(trim($reason)) < 8 || mb_strlen(trim($reason)) > 2000) throw new \InvalidArgumentException('Explica el motivo del guardado (8 a 2000 caracteres).');
                    $id = $repository->append($area, $year, $month, $plan, trim($reason), $expected);
                    header('Location: ' . $link(['saved' => $id]), true, 303); return;
                }
                $message = isset($copyPreview) ? 'Revisa el resumen de los meses destino antes de confirmar la copia.' : 'Cálculo actualizado. La propuesta todavía no se ha guardado.';
            } catch (\Throwable $error) {
                if ($jsonRequest) {
                    http_response_code(422); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
                    echo json_encode(['error' => $error->getMessage()], JSON_UNESCAPED_UNICODE); return;
                }
                // El navegador conserva el payload enviado para corregir errores de validacion.
                if (isset($decoded) && is_array($decoded)) $rejectedPayload = $decoded;
                $errors[] = $error->getMessage();
                $latestVersions=$repository->versions($area,$year,$month);
                if (!$readOnly && isset($rejectedPayload) && (int)($latestVersions[0]['id']??0)>$expected) {
                    $conflictProposal=$rejectedPayload; unset($rejectedPayload);
                    $versions=$latestVersions;
                    $plan=MonthlyPayrollService::forBudget($versions[0]['plan'],$catalog,$year);
                    $expected=(int)$versions[0]['id'];
                }
            }
            // Toda respuesta HTML a un formulario pasa a GET. F5 consulta el servidor
            // y no vuelve a enviar una propuesta anterior a la de otro equipo.
            $reviewToken = bin2hex(random_bytes(16));
            $reviews = $_SESSION['monthly_payroll_reviews'] ?? [];
            foreach ($reviews as $key=>$review) if (($review['time']??0)<time()-900) unset($reviews[$key]);
            $reviews = array_slice($reviews,-4,null,true);
            foreach (['action','reason','copy_months','copy_novelties','copy_reason'] as $field) $reviewInput[$field]=$this->request->post($field);
            $reviews[$reviewToken] = ['area'=>$area,'year'=>$year,'month'=>$month,'time'=>time(),'plan'=>$plan,'expected'=>$expected,'errors'=>$errors,'message'=>$message,'input'=>$reviewInput,
                'rejected'=>$rejectedPayload??null,'conflictProposal'=>$conflictProposal??null,'copyPreview'=>$copyPreview??null,'monthlyChanges'=>$monthlyChanges??null,'monthlyExpected'=>$monthlyExpected??null];
            $_SESSION['monthly_payroll_reviews'] = $reviews;
            header('Location: ' . $link(['revision_nomina'=>$reviewToken]), true, 303); return;
        } elseif ($this->request->method() !== 'GET') {
            http_response_code(405); header('Allow: GET, POST'); return;
        }
        $reviewToken=$this->request->query('revision_nomina');
        if (is_string($reviewToken) && preg_match('/^[a-f0-9]{32}$/D',$reviewToken)) {
            $review=$_SESSION['monthly_payroll_reviews'][$reviewToken]??null;
            if (!$readOnly && is_array($review) && $review['area']===$area && $review['year']===$year && $review['month']===$month && $review['time']>=time()-900) {
                unset($_SESSION['monthly_payroll_reviews'][$reviewToken]);
                if ((int)($versions[0]['id']??0)>$review['expected']) {
                    $conflictProposal=$review['rejected']??$review['plan'];
                    if ($review['monthlyChanges']!==null) $conflictProposal['monthly_changes']=$review['monthlyChanges'];
                    $errors[]='Otro equipo guardó una versión más reciente mientras revisabas. Se muestran los valores vigentes; compara tu propuesta antes de modificarla.';
                } else {
                $plan=$review['plan']; $expected=$review['expected']; $errors=$review['errors']; $message=$review['message']; $reviewInput=$review['input'];
                if ($review['rejected']!==null) $rejectedPayload=$review['rejected'];
                if ($review['conflictProposal']!==null) $conflictProposal=$review['conflictProposal'];
                if ($review['copyPreview']!==null) $copyPreview=$review['copyPreview'];
                if ($review['monthlyChanges']!==null) $monthlyChanges=$review['monthlyChanges'];
                if ($review['monthlyExpected']!==null) $monthlyExpected=$review['monthlyExpected'];
                }
            }
        }
        if ((int)$this->request->query('saved', 0) === (int)($versions[0]['id'] ?? -1)) $message = 'Nómina del mes guardada con historial.';
        $copyCompleted = false;
        $copyResult = $_SESSION['monthly_payroll_copy_result'] ?? null;
        if ($this->request->query('copied') === '1' && is_array($copyResult) && $copyResult['area'] === $area && $copyResult['year'] === $year && $copyResult['month'] === $month) {
            $copyCompleted = true;
            $message = 'Copia confirmada y guardada en ' . count($copyResult['months']) . ' meses. Ya puedes revisar el presupuesto anual.';
            unset($_SESSION['monthly_payroll_copy_result']);
        }
        $copyDestinations = !$readOnly ? $repository->latestByYear($area, $year) : [];
        $annualReference=$readOnly?null:\App\Services\PayrollAnnualParametersService::reference($repository->latestByYear($area,$year-1));
        $positionCosts=$readOnly?[]:\App\Services\PayrollBudgetPositionService::costs($copyDestinations,$year,$catalog,$this->uniformGroup,$this->salesSnapshot,$this->rentalSnapshot);
        $deductionCandidates=$readOnly?[]:\App\Services\PayrollDeductionBudgetService::candidates($copyDestinations,$year,$catalog,$this->uniformGroup,$this->salesSnapshot,$this->rentalSnapshot);
        $monthlyInputs = PayrollMonthlyInputsService::table($copyDestinations, $month);
        foreach($monthlyInputs['people']as&$person)if(isset($salesCommissions[$person['id']]))foreach($person['months']as$m=>&$cell){$cell['commission']=$salesCommissions[$person['id']][$m];$cell['commission_sales']=true;}unset($person,$cell);
        if(($rentalSnapshot['plan']['payroll_account']??'')==='51051805')foreach($monthlyInputs['people']as&$person)if(isset($rentalAmounts[$person['id']]))foreach($person['months']as$m=>&$cell){$r=$rentalAmounts[$person['id']][$m];$v=$salesCommissions[$person['id']][$m]??0.;$cell['commission']=$r===null||$v===null?null:round($r+$v,2);$cell['commission_sales']=true;$cell['commission_rental']=true;}unset($person,$cell);
        $monthlyInputsSaved = false;
        $inputsResult = $_SESSION['monthly_payroll_inputs_result'] ?? null;
        if ($this->request->query('monthly_saved') === '1' && is_array($inputsResult) && $inputsResult['area'] === $area && $inputsResult['year'] === $year && $inputsResult['month'] === $month) {
            $message = 'Comisiones y dotación guardadas en los meses: ' . implode(', ', $inputsResult['months']) . '. Sus cargas y cuentas se recalculan con esos valores.';
            $monthlyInputsSaved = true;
            unset($_SESSION['monthly_payroll_inputs_result']);
        }
        $calculation = MonthlyPayrollService::calculate($plan, $year, $month, $catalog,$this->uniformGroup,$this->salesSnapshot,$this->rentalSnapshot);
        $sidebarSections = (new DashboardSidebarMenuBuilder())->build($year, $month, $context['recaudos_area_id'], 0, '', 'informe_anio', '', '', '', $profile, $area, $year);
        header('Cache-Control: no-store');
        require dirname(__DIR__) . '/Views/finanzas/presupuesto_nomina.php';
    }

    private function previewCopy(MonthlyPayrollRepository $repository, array $catalog, int $area, int $year, int $month, int $expected, array $submitted): array
    {
        $source = $repository->versions($area, $year, $month, 1);
        if (!$source || $expected <= 0 || (int)$source[0]['id'] !== $expected) throw new \InvalidArgumentException('Guarda la nómina origen y consulta su última versión antes de copiar.');
        $plan = MonthlyPayrollService::validate(MonthlyPayrollService::forBudget($source[0]['plan'], $catalog, $year), $catalog);
        if (!$plan['people']) throw new \InvalidArgumentException('Registra y guarda al menos un funcionario antes de copiar.');
        if (!hash_equals(PayrollCopyService::fingerprint($plan), PayrollCopyService::fingerprint($submitted))) throw new \InvalidArgumentException('Hay cambios en la nómina origen. Guárdalos antes de copiar a otros meses.');
        $months = PayrollCopyService::months($this->request->post('copy_months'), $month);
        $novelties = $this->request->post('copy_novelties') === '1';
        $reason = $this->request->post('copy_reason', '');
        if (!is_string($reason) || mb_strlen(trim($reason)) < 8 || mb_strlen(trim($reason)) > 1500) throw new \InvalidArgumentException('Escribe el motivo de la copia (8 a 1500 caracteres).');
        $latest = $repository->latestByYear($area, $year); $targets = []; $rows = []; $replace = false;
        foreach ($months as $target) {
            $id = (int)($latest[$target]['id'] ?? 0); $targets[$target] = $id; $replace = $replace || $id > 0;
            $copy = PayrollCopyService::forMonth($plan, $year, $target, $novelties);
            $calc = MonthlyPayrollService::calculate($copy, $year, $target, $catalog,$this->uniformGroup,$this->salesSnapshot,$this->rentalSnapshot);
            $rows[$target] = ['expected' => $id, 'people' => count($copy['people']), 'cost' => $calc['totals']['cost_fixed'], 'uniform' => $calc['totals']['uniform']];
        }
        $token = bin2hex(random_bytes(32));
        $_SESSION['monthly_payroll_copy'] = ['token' => $token, 'expires' => time() + 900, 'area' => $area, 'year' => $year, 'month' => $month,
            'source_version' => $expected, 'hash' => PayrollCopyService::fingerprint($plan), 'targets' => $targets, 'novelties' => $novelties, 'reason' => trim($reason), 'replace' => $replace];
        return ['token' => $token, 'rows' => $rows, 'replace' => $replace, 'novelties' => $novelties, 'reason' => trim($reason)];
    }

    private function confirmCopy(MonthlyPayrollRepository $repository, array $catalog, int $area, int $year, int $month): array
    {
        $pending = $_SESSION['monthly_payroll_copy'] ?? null; $token = $this->request->post('copy_token');
        if (!is_array($pending) || !is_string($token) || !hash_equals($pending['token'], $token) || $pending['expires'] < time()
            || $pending['area'] !== $area || $pending['year'] !== $year || $pending['month'] !== $month) throw new \InvalidArgumentException('La revisión de copia venció o pertenece a otro período. Revisa los meses nuevamente.');
        if ($pending['replace'] && $this->request->post('replace_existing') !== '1') throw new \InvalidArgumentException('Confirma crear una nueva revisión en los meses que ya tienen nómina.');
        $source = $repository->versions($area, $year, $month, 1);
        if ((int)($source[0]['id'] ?? 0) !== $pending['source_version']) throw new \RuntimeException('El origen cambió desde la revisión. No se copió ningún mes.');
        $plan = MonthlyPayrollService::validate(MonthlyPayrollService::forBudget($source[0]['plan'], $catalog, $year), $catalog);
        if (!hash_equals($pending['hash'], PayrollCopyService::fingerprint($plan))) throw new \RuntimeException('Cambió la validación del origen. Revisa la copia nuevamente.');
        $targets = [];
        foreach ($pending['targets'] as $target => $id) $targets[$target] = ['expected' => $id, 'plan' => PayrollCopyService::forMonth($plan, $year, (int)$target, $pending['novelties'])];
        $ids = $repository->copyMonths($area, $year, $month, $pending['source_version'], $targets, 'Copia desde mes ' . $month . ' · versión ' . $pending['source_version'] . ': ' . $pending['reason'], $pending['novelties']);
        unset($_SESSION['monthly_payroll_copy']);
        return $ids;
    }
}
