<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Navigation\DashboardSidebarMenuBuilder;
use App\Repositories\AreaRepository;
use App\Repositories\FinancialProjectionRepository;
use App\Repositories\AccountMatrixReadRepository;
use App\Repositories\MonthlyPayrollRepository;
use App\Repositories\BudgetAccountAnalysisRepository;
use App\Services\BudgetAccountAnalysisService;
use App\Services\BudgetAccountMatrixService;
use App\Services\FinancialAreaScopeService;
use App\Services\RequestContextService;
use App\Support\BudgetWorkspace;

final class BudgetVariablesController
{
    public function __construct(private Request $request) {}

    public function handle(): void
    {
        // Mantiene el control de acceso existente y consulta solo el catalogo de areas.
        $db = Database::connection();
        $areas = (new AreaRepository($db))->allReadOnly();
        if ($this->request->method() !== 'GET' && !($this->request->method() === 'POST' && in_array($this->request->post('action'),['save_account_analysis','calculate_account_analysis','save_shared_dollar','import_technology_excel'],true))) {
            http_response_code(409);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'La planeación anterior está en pausa. Recarga Presupuesto y gestión para comenzar con las variables del presupuesto. No se guardaron cambios.';
            return;
        }

        $area = FinancialAreaScopeService::forcedAreaId($areas);
        $year = RequestContextService::resolveYear($this->request, []);
        $budgetYear = RequestContextService::resolvePositiveInt($this->request, 'presupuesto_anio', 2027, 1900, 2199);
        $month = RequestContextService::resolvePositiveInt($this->request, 'mes', (int)date('n'), 1, 12);
        $profile = RequestContextService::resolveIncomeProfile($this->request);
        $collectionArea = RequestContextService::resolvePositiveInt($this->request, 'recaudos_area_id', $area, 1, PHP_INT_MAX);
        $context = ['area_id' => $area, 'recaudos_area_id' => $collectionArea, 'anio' => $year, 'mes' => $month, 'income_profile' => $profile, 'presupuesto_anio' => $budgetYear];
        $category = basename($this->request->path());
        $selectedCategory = isset(BudgetWorkspace::CATEGORIES[$category]) ? $category : null;
        $title = $selectedCategory === null ? 'Variables del presupuesto' : BudgetWorkspace::CATEGORIES[$selectedCategory]['title'];
        $sidebarSections = (new DashboardSidebarMenuBuilder())->build($year, $month, $collectionArea, 0, '', 'informe_anio', '', '', '', $profile, $area, $budgetYear);
        $catalog = (new FinancialProjectionRepository($db))->catalog($area);
        $rules = (new AccountMatrixReadRepository($db))->rules($area);
        $payrollSnapshots=(new MonthlyPayrollRepository($db))->latestByYear($area,$budgetYear);
        $analysisRepository=new BudgetAccountAnalysisRepository($db);
        $analyses=$analysisRepository->latestByYear($area,$budgetYear);
        $incomeForecasts=(new \App\Repositories\BillingForecastRepository($db))->adoptedByYear($area,$budgetYear-1);
        $incomeWorkStatus=(new \App\Repositories\BillingForecastRepository($db))->workStatusByYear($area,$budgetYear-1);
        $matrix = (new BudgetAccountMatrixService())->build($catalog, $rules, $payrollSnapshots, $budgetYear, $analyses, $incomeForecasts,(new \App\Repositories\BusinessAdvisorAllocationRepository($db))->latestPayrollApplied($area,$budgetYear));
        $billingBudget = null;
        if ($this->request->query('vista') === 'resumen' && ($selectedCategory === null || $selectedCategory === 'ingresos')) {
            $billingBudget = (new \App\Repositories\BillingForecastRepository($db))->latestAdopted($area, $budgetYear - 1);
        }
        $_SESSION['budget_account_csrf'] ??= bin2hex(random_bytes(32));
        $analysisCsrf=$_SESSION['budget_account_csrf']; $analysisError=''; $accountAnalysis=null;
        $accountCode=$this->request->input('cuenta','');
        if (!is_string($accountCode)) $accountCode='invalid';
        if ($accountCode!=='') {
            foreach ($matrix['groups'] as $group) foreach ($group['rows'] as $row) if ($row['code']===$accountCode&&!$row['parent']) $accountAnalysis=$row;
            if ($accountAnalysis===null) { http_response_code(404); echo 'Selecciona una cuenta de detalle existente del presupuesto.'; return; }
            $payrollAccount=isset(BudgetAccountAnalysisService::payrollAccounts($payrollSnapshots)[$accountCode]);
            $analysisVersions=$analysisRepository->versions($area,$budgetYear,$accountCode);
            $analysisPlan=$analysisVersions[0]['plan']??BudgetAccountAnalysisService::defaults($payrollAccount?'payroll':'detail');
            $analysisExpected=(int)($analysisVersions[0]['id']??0); $analysisReadOnly=false;
            $version=$this->request->query('analisis_version','');
            if ($version!=='') {
                foreach ($analysisVersions as $entry) if ((string)$entry['id']===(string)$version) { $analysisPlan=$entry['plan']; $analysisReadOnly=true; break; }
                if (!$analysisReadOnly) { http_response_code(404); echo 'Versión de análisis no encontrada.'; return; }
            }
        }
        if($accountCode===\App\Services\SalesCommissionBudgetService::EXTERNAL_ACCOUNT&&$this->request->query('analisis_version','')===''){
            $salesBase=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($salesBase==='.')$salesBase='';
            if($this->request->method()==='GET'){header('Location: '.$salesBase.\App\Controllers\SalesCommissionBudgetController::PATH.'?'.http_build_query($context),true,302);return;}
            if(isset($incomeForecasts[\App\Services\SalesCommissionBudgetService::ACCOUNT]['plan']['sales_commission_budget'])){http_response_code(409);echo 'Edita las comisiones externas desde Comisiones de venta por asesor.';return;}
        }
        if($this->request->method()==='GET'&&$accountAnalysis!==null&&str_starts_with($accountCode,'4')&&$this->request->query('analisis_version','')===''){
            $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($base==='.')$base='';
            header('Location: '.$base.\App\Controllers\BillingForecastController::PATH.'?'.http_build_query(['area_id'=>$area,'base_year'=>$budgetYear-1,'income_profile'=>$profile,'cuenta'=>$accountCode]),true,302);return;
        }
        if($this->request->method()==='GET'&&$accountCode===\App\Services\TravelBudgetService::ACCOUNT&&$this->request->query('analisis_version','')===''){$interestBase=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($interestBase==='.')$interestBase='';header('Location: '.$interestBase.\App\Controllers\TravelBudgetController::PATH.'?'.http_build_query($context),true,302);return;}
        if($this->request->method()==='GET'&&$accountCode===\App\Services\InterestBudgetService::ACCOUNT&&$this->request->query('analisis_version','')===''){$interestBase=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($interestBase==='.')$interestBase='';header('Location: '.$interestBase.\App\Controllers\InterestBudgetController::PATH.'?'.http_build_query($context),true,302);return;}
        if($this->request->method()==='GET'&&isset($analysisPlan['cartagena_ica'])&&$this->request->query('analisis_version','')===''){
            $icaBase=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($icaBase==='.')$icaBase='';
            header('Location: '.$icaBase.\App\Controllers\CartagenaIcaController::PATH.'?'.http_build_query($context),true,302);return;
        }
        $mercantileDefaults=null;
        if($accountCode===\App\Services\MercantileBudgetService::ACCOUNT){
            $mercantileBalance=(new \App\Repositories\BalanceIndicadoresRepository($db))->mercantileBalance($area,$budgetYear-1);
            $mercantileDefaults=\App\Services\MercantileBudgetService::defaults($budgetYear,$mercantileBalance);
            if(!$analysisReadOnly&&!isset($analysisPlan['mercantile_budget'])&&!$analysisPlan['rows']){
                $analysisPlan['mercantile_budget']=$mercantileDefaults;
                if(trim($analysisPlan['foundation'])==='')$analysisPlan['foundation']='Renovación mercantil de la sociedad y de SuCasa Inmobiliaria según activos ordinarios del propietario, tabla del Decreto 045 de 2024 y tarifas de la vigencia. Base de Gestión Financiera identificada por corte y huella; estimación hasta confirmar cierre contable y parámetros oficiales.';
            }
        }
        $analysisJson=str_contains((string)$this->request->server('HTTP_ACCEPT',''),'application/json');
        if ($this->request->method()==='POST') {
            try {
                if($accountCode===\App\Services\TravelBudgetService::ACCOUNT)throw new \InvalidArgumentException('Edita esta cuenta desde el módulo de viáticos.');
                if($accountCode===\App\Services\InterestBudgetService::ACCOUNT)throw new \InvalidArgumentException('Edita esta cuenta desde el módulo de intereses para conservar sus componentes.');
                if(isset($incomeForecasts[$accountCode]))throw new \InvalidArgumentException('Esta cuenta usa el presupuesto de pronósticos. Abre la cuenta vigente en Ingresos para editarla.');
                if (!$accountAnalysis||$analysisReadOnly) throw new \InvalidArgumentException('Selecciona la cuenta vigente antes de guardar.');
                $token=$this->request->post('csrf');
                if (!is_string($token)||!hash_equals($analysisCsrf,$token)) throw new \InvalidArgumentException('La sesión venció. Recarga antes de guardar.');
                FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                if($this->request->post('action')==='import_technology_excel'){
                    if($accountCode!==\App\Services\TechnologyExpenseCalculator::ACCOUNT||$payrollAccount)throw new \InvalidArgumentException('El Excel se importa desde Tecnología · 51357005.');
                    $expected=$this->request->post('expected');if(!is_scalar($expected)||!ctype_digit((string)$expected))throw new \InvalidArgumentException('Recarga la versión antes de importar.');
                    $file=$_FILES['technology_excel']??null;
                    if(!is_array($file)||($file['error']??-1)!==UPLOAD_ERR_OK||!is_uploaded_file($file['tmp_name']??'')||($file['size']??0)>2000000||strtolower(pathinfo($file['name']??'',PATHINFO_EXTENSION))!=='xlsx')throw new \InvalidArgumentException('Sube el libro XLSX de tecnología, máximo 2 MB.');
                    $draft=\App\Services\TechnologyExpenseImportService::read($file['tmp_name'],basename($file['name']),$budgetYear);
                    $current=$analysisVersions[0]['plan']??BudgetAccountAnalysisService::defaults();
                    $current['technology_draft']=$draft;
                    $id=$analysisRepository->append($area,$budgetYear,$accountCode,$current,(int)$expected);
                    header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>true,'id'=>$id,'message'=>'Propuesta importada para revisión. No cambió el presupuesto aplicado ni el dólar común.'],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);return;
                }
                $raw=$this->request->post('payload','');
                if (!is_string($raw)||strlen($raw)>1000000) throw new \InvalidArgumentException('Análisis demasiado grande.');
                $decoded=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
                if (!is_array($decoded)) throw new \InvalidArgumentException('Análisis inválido.');
                if(isset($decoded['mercantile_budget'])){
                    if($accountCode!==\App\Services\MercantileBudgetService::ACCOUNT)throw new \InvalidArgumentException('Cuenta mercantil inválida.');
                    $candidate=$decoded['mercantile_budget']['balance']['id']??'';$allowed=[$mercantileBalance];
                    if(isset($analysisVersions[0]['plan']['mercantile_budget']['balance']))$allowed[]=$analysisVersions[0]['plan']['mercantile_budget']['balance'];
                    $found=false;foreach($allowed as$source)if(($source['id']??null)===$candidate){$decoded['mercantile_budget']['balance']=$source;$found=true;break;}
                    if(!$found)throw new \InvalidArgumentException('La base de balance cambió. Actualiza la cuenta y revisa el nuevo corte.');
                    if((int)($decoded['mercantile_budget']['year']??0)!==$budgetYear)throw new \InvalidArgumentException('La vigencia del cálculo no coincide con el presupuesto.');
                }
                $expected=$this->request->post('expected');
                if (!is_scalar($expected)||filter_var($expected,FILTER_VALIDATE_INT)===false||(int)$expected<0) throw new \InvalidArgumentException('Versión esperada inválida.');
                $currencyAccount=\App\Services\CurrencyExpenseBudgetService::supports($accountCode);
                if($this->request->post('action')==='save_shared_dollar'){
                    if(!$currencyAccount||$payrollAccount)throw new \InvalidArgumentException('El dólar compartido corresponde a publicidad y tecnología.');
                    $fxRaw=$decoded['currency_expense']??null;if(!is_array($fxRaw))throw new \InvalidArgumentException('Parámetro del dólar inválido.');
                    $fx=\App\Services\CurrencyExpenseBudgetService::validate(['annual_fx'=>$fxRaw['annual_fx']??null,'fx_notes'=>$fxRaw['fx_notes']??''],true);if($fx['annual_fx']===null)throw new \InvalidArgumentException('Digita un dólar proyectado mayor que cero.');
                    $peer=$this->request->post('peer_expected');if(!is_scalar($peer)||!ctype_digit((string)$peer))throw new \InvalidArgumentException('Falta la versión de la cuenta vinculada. Recarga antes de guardar.');
                    $current=$analysisVersions[0]['plan']??BudgetAccountAnalysisService::defaults();$current['currency_expense']=\App\Services\CurrencyExpenseBudgetService::fromLegacy($current,BudgetAccountMatrixService::basesFromMatrix($matrix));$current['currency_expense']['annual_fx']=$fx['annual_fx'];$current['currency_expense']['fx_notes']=$fx['fx_notes'];
                    $ids=$analysisRepository->appendCurrencyPair($area,$budgetYear,$accountCode,$current,(int)$expected,(int)$peer,BudgetAccountMatrixService::basesFromMatrix($matrix));
                    header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>true,'versions'=>$ids,'message'=>'Dólar común guardado. Publicidad y tecnología recalculadas en el resumen anual.'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);return;
                }
                $calculate=$this->request->post('action')==='calculate_account_analysis';
                if ($analysisJson&&!$calculate) throw new \InvalidArgumentException('Acción JSON inválida.');
                $detailCatalog=[];
                foreach ($matrix['groups'] as $group) foreach ($group['rows'] as $row) if (!$row['parent']) $detailCatalog[$row['code']]=$row;
                $normalized=BudgetAccountAnalysisService::validate($decoded,$payrollAccount,$calculate,$accountCode,$detailCatalog);
                if($accountCode===\App\Services\TechnologyExpenseCalculator::ACCOUNT&&isset($normalized['currency_expense'])){
                    $reference=$analysisVersions[0]['plan']['technology_draft']['reference']??$analysisVersions[0]['plan']['technology_reference']??null;
                    if($reference!==null)$normalized['technology_reference']=$reference;
                }
                if ($calculate) {
                    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
                    echo json_encode(BudgetAccountAnalysisService::calculate($normalized,BudgetAccountMatrixService::basesFromMatrix($matrix)),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE); return;
                }
                BudgetAccountAnalysisService::calculate($normalized,BudgetAccountMatrixService::basesFromMatrix($matrix));
                if($currencyAccount&&isset($normalized['currency_expense'])){
                    $peer=$this->request->post('peer_expected');if(!is_scalar($peer)||!ctype_digit((string)$peer))throw new \InvalidArgumentException('Falta la versión de la cuenta vinculada. Recarga antes de guardar.');
                    $ids=$analysisRepository->appendCurrencyPair($area,$budgetYear,$accountCode,$normalized,(int)$expected,(int)$peer,BudgetAccountMatrixService::basesFromMatrix($matrix));$id=$ids[$accountCode];
                }else{
                    if($currencyAccount&&\App\Services\CurrencyExpenseBudgetService::sharedReference($analyses)!==null)throw new \InvalidArgumentException('Abre el cuadro COP/USD vigente para conservar el dólar común de ambas cuentas.');
                    $id=$analysisRepository->append($area,$budgetYear,$accountCode,$normalized,(int)$expected);
                }
                $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/'); if ($base==='.') $base='';
                if($this->request->post('next_account')==='1'){
                    $next=\App\Services\BudgetAccountNavigation::next($matrix,$selectedCategory,$accountCode,BudgetAccountAnalysisService::payrollAccounts($payrollSnapshots));
                    if($next!==null){
                        $_SESSION['budget_account_navigation_receipt']=['area'=>$area,'year'=>$budgetYear,'from'=>$accountCode,'id'=>$id,'to'=>$next];
                        header('Location: '.$base.$this->request->path().'?'.http_build_query($context+['cuenta'=>$next,'guardado_anterior'=>$id]).'#account-analysis',true,303);return;
                    }
                }
                header('Location: '.$base.$this->request->path().'?'.http_build_query($context+['cuenta'=>$accountCode,'analisis_guardado'=>$id]).'#account-analysis',true,303); return;
            } catch (\Throwable $error) {
                if ($analysisJson) { http_response_code(422); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['error'=>$error->getMessage()],JSON_UNESCAPED_UNICODE); return; }
                http_response_code(422); $analysisError=$error->getMessage();
                if (isset($decoded)&&is_array($decoded)) $analysisPlan=$decoded;
                if (isset($expected)&&is_scalar($expected)&&filter_var($expected,FILTER_VALIDATE_INT)!==false&&(int)$expected>=0) $analysisExpected=(int)$expected;
            }
        }
        $previousSavedConfirmation=null;
        $receipt=$_SESSION['budget_account_navigation_receipt']??null;
        if($this->request->method()==='GET'&&is_array($receipt)&&$receipt['area']===$area&&$receipt['year']===$budgetYear&&$receipt['to']===$accountCode&&(string)$this->request->query('guardado_anterior','')===(string)$receipt['id']){
            foreach($analysisRepository->versions($area,$budgetYear,$receipt['from'])as$entry)if((int)$entry['id']===$receipt['id']){$previousSavedConfirmation=$receipt;break;}
        }
        $previousActual=null;$previousActualError=false;$actualSource=[];
        if ($accountAnalysis!==null || $this->request->query('vista')==='academia') {
            try {
                $actualSource=(new \App\Repositories\IndicatorPeriodSourceRepository($db))->read($area,$budgetYear-1,$budgetYear-1,$profile);
                $previousActual=\App\Services\BudgetPreviousActualService::summarize($actualSource,$budgetYear-1,$accountCode);
            } catch (\Throwable $error) {
                error_log('Budget previous actual source: '.$error->getMessage());
                $previousActualError=true;
            }
        }
        header('Cache-Control: no-store');

        $budgetPrefix=$this->request->query('grupo4','');$budgetStatus=$this->request->query('estado','todos');
        if(!is_string($budgetPrefix)||($budgetPrefix!==''&&!preg_match('/^[4-7][0-9]{3}$/D',$budgetPrefix))||!in_array($budgetStatus,['todos','pendientes','sin_presupuestar','incompletas','completas','excluidas'],true)){http_response_code(400);echo 'Selecciona un grupo de cuatro dígitos válido y un estado de presupuesto.';return;}
        $budgetCoverage=\App\Services\BudgetReviewService::coverage($matrix,$catalog);$displayMatrix=\App\Services\BudgetReviewService::filterMatrix($matrix,$budgetPrefix,$budgetStatus);$projectedStatement=null;$projectedIndicators=[];$projectionGoalError='';
        if($this->request->query('vista')==='resultado'){
            $statementRules=(new AccountMatrixReadRepository($db))->rules($area,$profile);$projectedStatement=\App\Services\BudgetReviewService::statement($matrix,$statementRules,$profile);
            try{$goalsRepo=new \App\Repositories\IndicadoresFinancierosRepository($db);$targets=$goalsRepo->indicatorTargets($area,$budgetYear,'presupuesto',$profile,true);foreach($targets as&$t)$t['budget_source']='Meta presupuestal guardada';unset($t);foreach($goalsRepo->indicatorTargets($area,$budgetYear,'resultado',$profile,true)as$c=>$t)if(!isset($targets[$c]))$targets[$c]=$t+['budget_source'=>'Meta de resultados guardada · referencia para presupuesto'];
                $goalProfile=\App\Services\IndicatorGoalPolicyService::storageProfile($profile);$defs=(new \App\Repositories\IndicatorConfigurationRepository($db))->read($area,$budgetYear,'presupuesto',$goalProfile);$resultThresholds=(new \App\Repositories\IndicatorConfigurationRepository($db))->read($area,$budgetYear,'resultado',$goalProfile);$defs['thresholds']+=$resultThresholds['thresholds'];$plans=(new \App\Repositories\IndicatorGoalPlanRepository($db))->versions($area,$profile);$projectedIndicators=\App\Services\BudgetReviewService::indicators($projectedStatement,$targets,$defs['thresholds'],$defs['indicators'],$plans,$budgetYear);
            }catch(\Throwable $e){error_log('Budget projected goals: '.$e->getMessage());$projectionGoalError='No se pudieron consultar todas las metas. No se asignan metas ni semáforos de cumplimiento por defecto.';$projectedIndicators=\App\Services\BudgetReviewService::indicators($projectedStatement,[],[],[],[],$budgetYear);}
        }
        $comparisonGroups=[];$comparisonError='';$comparisonPendingCount=0;
        $comparisonNotice=20.;$comparisonCritical=50.;
        if($this->request->query('vista')==='comparacion'){
            $rawNotice=$this->request->query('alerta_pct','20');$rawCritical=$this->request->query('critico_pct','50');
            if(!is_string($rawNotice)||!is_string($rawCritical)||!is_numeric(str_replace(',','.',$rawNotice))||!is_numeric(str_replace(',','.',$rawCritical))){http_response_code(400);echo 'Indica porcentajes de revisión válidos.';return;}
            $comparisonNotice=(float)str_replace(',','.',$rawNotice);$comparisonCritical=(float)str_replace(',','.',$rawCritical);
            if(!is_finite($comparisonNotice)||!is_finite($comparisonCritical)||$comparisonNotice<=0||$comparisonCritical<=$comparisonNotice||$comparisonCritical>10000){http_response_code(400);echo 'La alerta debe ser positiva y el umbral crítico mayor que la alerta (máximo 10.000 %).';return;}
            $comparisonSource=[];
            try{$comparisonSource=(new \App\Repositories\IndicatorPeriodSourceRepository($db))->read($area,$budgetYear-1,$budgetYear-1,$profile);}
            catch(\Throwable $e){error_log('Budget execution comparison: '.$e->getMessage());$comparisonError='No se pudo consultar la ejecución anterior. Los presupuestos y pendientes se conservan visibles; no se sustituyen los datos por cero.';}
            $comparisonRules=(new AccountMatrixReadRepository($db))->rules($area,$profile);
            foreach($budgetCoverage as$group){
                $eligible=array_values(array_filter($group['rows'],static fn($r)=>(int)($comparisonRules[$r['code']]['aplica_'.$profile]??2)!==0));
                $comparisonPendingCount+=count(array_filter($eligible,static fn($r)=>$r['total']['value']===null));
                $rows=array_values(array_filter($eligible,static fn($r)=>($selectedCategory===null||$r['category']===$selectedCategory)&&\App\Services\BudgetReviewService::matches($r,$budgetPrefix,$budgetStatus)));
                if(!$rows)continue;
                $group['rows']=$rows;$group['comparison']=\App\Services\BudgetYearComparisonService::compare($rows,$comparisonSource,$budgetYear-1,$comparisonNotice,$comparisonCritical);
                foreach($group['rows']as&$r){$r['comparison']=\App\Services\BudgetYearComparisonService::compare([$r],$comparisonSource,$budgetYear-1,$comparisonNotice,$comparisonCritical);$r['pending_detail']=\App\Services\BudgetYearComparisonService::pending($r);}unset($r);
                $comparisonGroups[]=$group;
            }
        }
        $movementBudget=($selectedCategory===null||$selectedCategory==='ingresos')&&$this->request->query('vista')==='resumen'?(new \App\Repositories\BusinessMovementBudgetRepository($db))->adopted($area,$budgetYear-1):null;
        require dirname(__DIR__) . '/Views/finanzas/presupuesto_variables.php';
    }
}
