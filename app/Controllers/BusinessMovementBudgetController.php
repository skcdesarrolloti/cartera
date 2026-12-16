<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,BusinessMovementBudgetRepository,BillingForecastRepository};
use App\Services\{FinancialAreaScopeService,RequestContextService,BusinessMetricsCredentialStore,BusinessMetricsApiService,BusinessMovementHistoryService,BusinessMovementForecastService as Forecast};
use App\Navigation\DashboardSidebarMenuBuilder;

final class BusinessMovementBudgetController
{
    public const PATH='/finanzas/presupuesto-gestion/variables/ingresos/negocios/proyeccion';
    public function __construct(private Request $request){}
    public function handle():void
    {
        header('Cache-Control: no-store');if(!in_array($this->request->method(),['GET','POST'],true)){http_response_code(405);return;}
        $db=Database::connection();$area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
        $now=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));$year=RequestContextService::resolvePositiveInt($this->request,'base_year',(int)$now->format('Y'),2023,2100);
        $profile=RequestContextService::resolveIncomeProfile($this->request);$context=['area_id'=>$area,'recaudos_area_id'=>$area,'anio'=>$year,'base_year'=>$year,'presupuesto_anio'=>$year+1,'income_profile'=>$profile];
        $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($base==='.')$base='';
        $repository=new BusinessMovementBudgetRepository($db);$versions=$repository->versions($area,$year);$expected=(int)($versions[0]['id']??0);$plan=$versions[0]['plan']??Forecast::defaults($year);$calculation=$versions[0]['calculation']??null;$adopted=$repository->adopted($area,$year);$error='';$readOnly=false;
        $version=$this->request->query('version','');if($version!==''){$row=is_scalar($version)&&ctype_digit((string)$version)?$repository->version($area,$year,(int)$version):null;if(!$row){http_response_code(404);echo 'Versión no encontrada.';return;}$plan=$row['plan'];$calculation=$row['calculation'];$readOnly=true;}
        if(!isset($plan['planning_mode']))$plan['planning_mode']=$readOnly||$adopted?'manual':'auto_entries';
        $billingRepository=new BillingForecastRepository($db);$inflation=$billingRepository->inflationReference($area,$year);$billing=[];$billingSaved=$billingRepository->latestAdopted($area,$year);
        if($billingSaved){$b=$billingSaved['calculation'];$best=$b['advanced']['recommended']??null;$reference=$best===null?null:($b['advanced']['models'][$best]??null);$billing=['base_total'=>$b['base_total']??null,'version'=>(int)$billingSaved['id'],'target'=>$b['selected']['annual']??null,'reference'=>$reference['annual']??null,'reference_label'=>$reference['label']??null];$billing['gap']=$billing['target']!==null&&$billing['reference']!==null?$billing['target']-$billing['reference']:null;$billing['target_months']=$b['selected']['budget_months']??$b['selected']['months']??[];$weights=$b['seasonality']['weights']??[];$billing['reference_months']=($b['allocation_mode']??'model')==='seasonal'&&count($weights)===12?\App\Services\BillingSeasonalityService::allocate($billing['reference'],$weights):($reference['months']??[]);}
        $_SESSION['business_budget_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['business_budget_csrf'];$configured=(new BusinessMetricsCredentialStore())->token()!==null;
        $controlRepository=new \App\Repositories\BusinessCommercialControlRepository($db);
        $savedCommercialControl=$controlRepository->latest($area,$year);
        if($this->request->method()==='GET'&&$this->request->query('control_pdf','')!==''){
            $pdfId=$this->request->query('control_pdf');$snapshot=is_scalar($pdfId)&&ctype_digit((string)$pdfId)?$controlRepository->find($area,$year,(int)$pdfId):null;
            if(!$snapshot){http_response_code(404);echo 'Control no encontrado.';return;}
            $pdf=\App\Services\BusinessCommercialControlPdf::render($snapshot);header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="control-comercial-'.($year+1).'-v'.$snapshot['id'].'.pdf"');header('Content-Length: '.strlen($pdf));echo $pdf;return;
        }
        if($this->request->method()==='POST'){
            try{
                if($readOnly)throw new \InvalidArgumentException('Abre la versión vigente para editar.');$sent=$this->request->post('csrf');if(!is_string($sent)||!hash_equals($csrf,$sent))throw new \InvalidArgumentException('La sesión venció. Actualiza antes de guardar.');
                FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);$posted=$this->request->post('expected');if(!is_scalar($posted)||!ctype_digit((string)$posted)||(int)$posted!==$expected)throw new \RuntimeException('Hay una versión más reciente. Recarga antes de guardar.');
                $action=$this->request->post('action');if(!in_array($action,['refresh_history','normalize_entries','calculate','adopt','save_scenarios','save_control'],true))throw new \InvalidArgumentException('Acción inválida.');
                if($action==='save_control'){
                    if((string)$this->request->post('control_billing_version','')!==(string)($billing['version']??''))throw new \RuntimeException('La referencia de facturación cambió. Actualiza antes de guardar.');
                    $controlExpected=$this->request->post('expected_control');if(!is_scalar($controlExpected)||!ctype_digit((string)$controlExpected))throw new \InvalidArgumentException('Versión del control inválida.');
                    $controlCalculation=Forecast::calculate($plan,$inflation,$billing);
                    $control=\App\Services\BusinessCommercialControlService::build($controlCalculation,$billing,$expected);
                    if(!($control['available']??false))throw new \InvalidArgumentException($control['reason']);
                    $signature=$this->request->post('control_signature','');if(!is_string($signature)||!hash_equals(hash('sha256',json_encode($control,JSON_THROW_ON_ERROR)),$signature))throw new \RuntimeException('El escenario cambió. Guarda primero el plan comercial y revisa el control antes de enviarlo.');
                    $control['observations']=trim((string)$this->request->post('control_observations',''));if(strlen($control['observations'])>12000)throw new \InvalidArgumentException('Las observaciones son demasiado largas.');
                    $id=$controlRepository->append($area,$year,$control,(int)$controlExpected);header('Location: '.$base.self::PATH.'?'.http_build_query($context+['tab'=>'overview','control_saved'=>$id]),true,303);return;
                }
                if(in_array($action,['refresh_history','normalize_entries'],true)){
                    if($year>(int)$now->format('Y'))throw new \InvalidArgumentException('Consulta un año base actual o histórico.');$token=(new BusinessMetricsCredentialStore())->token();if($token===null)throw new \InvalidArgumentException('Configura primero la conexión API en el espejo.');
                    if($action==='normalize_entries'){$plan['occupation_exits_snapshot']??=$calculation['flows']['exits']['selected']??null;$plan['planning_mode']='occupations';$plan['capture']['average_canon']??=2000000.;}$plan['history']=BusinessMovementHistoryService::collect(new BusinessMetricsApiService($token),$year);
                }else{$candidate=$plan;$candidate['planning_mode']=$this->request->post('planning_mode',$plan['planning_mode']);$candidate['capture']=$this->request->post('capture',$plan['capture']??\App\Services\BusinessCaptureValueService::defaults());if(is_array($candidate['capture'])&&!array_key_exists('scenarios_present',$candidate['capture'])&&!array_key_exists('scenarios',$candidate['capture'])){$candidate['capture']['scenarios']=$plan['capture']['scenarios']??[];$candidate['capture']['scenarios_initialized']=$plan['capture']['scenarios_initialized']??false;}$candidate['flows']=$this->request->post('flows');if($candidate['planning_mode']==='occupations'||!isset($candidate['flows']['exits']))$candidate['flows']['exits']=$plan['flows']['exits'];$candidate['observations']=$this->request->post('observations','');if($candidate['planning_mode']==='occupations'&&!isset($candidate['occupation_exits_snapshot']))$candidate['occupation_exits_snapshot']=$calculation['flows']['exits']['selected']??null;$plan=Forecast::validate($candidate,$year);}
                $plan=Forecast::validate($plan,$year);$calculation=Forecast::calculate($plan,$inflation,$billing);
                if($action==='adopt'&&($calculation['entry_adjustment']['pending']??false))throw new \InvalidArgumentException('Actualiza los históricos para verificar la exclusión del contrato de Alcaldía antes de guardar un plan nuevo.');
                if($action==='adopt'&&$plan['planning_mode']!=='manual'){if(!$calculation['bridge']['available'])throw new \InvalidArgumentException($calculation['bridge']['reason']);if((string)$this->request->post('expected_billing_version','')!==(string)($billing['version']??''))throw new \RuntimeException('La facturación de referencia cambió. Calcula y revisa de nuevo antes de guardar.');}
                if($action==='adopt')foreach(($plan['planning_mode']==='occupations'?['entries'=>$calculation['flows']['entries']]:$calculation['flows'])as$flow)if(!$flow['selected']['available']||in_array(null,$flow['selected']['months_count'],true)||in_array(null,$flow['selected']['months_canon'],true))throw new \InvalidArgumentException('No se puede guardar una selección incompleta. Revisa los modelos y la estacionalidad disponible.');
                if($action!=='calculate'){$plan['edit_kind']=$action==='save_scenarios'?'scenarios':'history';$id=$repository->append($area,$year,$plan,$calculation,$expected,$action==='adopt');header('Location: '.$base.self::PATH.'?'.http_build_query($context+['guardado'=>$id,'tab'=>in_array($action,['adopt','normalize_entries','save_scenarios'],true)?'monthly':'history','scenario_saved'=>$action==='save_scenarios'?1:0]),true,303);return;}
            }catch(\Throwable $e){if(isset($candidate['capture'])&&is_array($candidate['capture'])){$captureDraft=\App\Services\BusinessCaptureValueService::formValues($candidate['capture']);if(is_string($candidate['planning_mode']??null)&&isset(\App\Services\BusinessCommercialGapService::MODES[$candidate['planning_mode']]))$plan['planning_mode']=$candidate['planning_mode'];}http_response_code(422);$error=$e instanceof \mysqli_sql_exception?'No se pudo guardar el plan en el servidor.':$e->getMessage();}
        }elseif($plan['history']!==null&&!$readOnly&&!($versions[0]['adopted']??false)){$calculation=Forecast::calculate($plan,$inflation,$billing);}
        if(!$readOnly&&$this->request->method()==='GET'&&$this->request->query('scenario','')==='occupations'&&$plan['history']!==null&&!isset($plan['approved_schedule'])){if($plan['planning_mode']!=='occupations')$plan['capture']['average_canon']=2000000.;$plan['occupation_exits_snapshot']??=$calculation['flows']['exits']['selected']??null;$plan['planning_mode']='occupations';$plan['capture']['average_canon']??=2000000.;$calculation=Forecast::calculate($plan,$inflation,$billing);}
        $occupationRisk=null;if(!$readOnly&&$plan['history']!==null){$riskCalculation=$calculation;$riskKey=$riskCalculation['flows']['entries']['recommended']??null;if($riskKey!==null&&!isset($riskCalculation['flows']['entries']['models'][$riskKey]['risk_cases']))$riskCalculation=Forecast::calculate($plan,$inflation,$billing);$occupationRisk=\App\Services\BusinessOccupationRiskService::compare($riskCalculation??[],$billing,(float)($plan['capture']['average_canon']??2000000.));}
        $controlCalculation=!$readOnly&&$plan['history']!==null?Forecast::calculate($plan,$inflation,$billing):($calculation??[]);
        $commercialControl=\App\Services\BusinessCommercialControlService::build($controlCalculation,$billing,$expected);
        $tabOverride=$this->request->method()==='POST'&&$this->request->post('action')==='calculate'?'forecast':null;
        $sidebarSections=(new DashboardSidebarMenuBuilder())->build($year,12,$area,0,'','informe_anio','','','',$profile,$area,$year+1);
        require dirname(__DIR__).'/Views/finanzas/negocios_presupuesto.php';
    }
}
