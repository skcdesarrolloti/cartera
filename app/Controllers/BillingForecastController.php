<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,BillingForecastRepository,BillingAccountHistoryRepository,BillingMonthlyHistoryRepository,BillingClosingResetRepository};
use App\Services\{BillingForecastService as Forecast,BillingAccountHistoryService,BillingMonthlyHistoryService,FinancialAreaScopeService,RequestContextService};
use App\Navigation\DashboardSidebarMenuBuilder;

final class BillingForecastController
{
    public const PATH='/finanzas/presupuesto-gestion/variables/ingresos/facturacion';
    public function __construct(private Request $request){}
    private function calculate(array $plan):array
    {
        $result=Forecast::calculate($plan);
        $result['advanced']=\App\Services\BillingAdvancedForecastService::calculate($plan,$result);
        if(!isset($plan['account_code']))$result['advanced']['growth_risk']=\App\Services\BillingGrowthRiskService::compare($result['advanced']);
        if(isset($plan['account_code']))$result['shared_inflation']=$plan['inflation'];
        return $result;
    }
    private function importHistory(\mysqli $db,array $plan,int $area,int $year,string $profile,bool $income,string $code):array
    {
        if(!$income)return BillingMonthlyHistoryService::propose($plan,(new BillingMonthlyHistoryRepository($db))->read($area,$year));
        return \App\Services\IncomeForecastHistoryService::propose($plan,(new \App\Repositories\IndicatorPeriodSourceRepository($db))->read($area,$year-4,$year,$profile,true),$code);
    }
    public function handle():void
    {
        $db=Database::connection();$areas=(new AreaRepository($db))->allReadOnly();$area=FinancialAreaScopeService::forcedAreaId($areas);
        $baseYear=RequestContextService::resolvePositiveInt($this->request,'base_year',2026,2023,2198);$targetYear=$baseYear+1;
        $profile=RequestContextService::resolveIncomeProfile($this->request);
        $accountCode=$this->request->query('cuenta','13802001');$isIncome=$accountCode!=='13802001';$accountName='Facturación';
        if(!is_string($accountCode)){http_response_code(404);echo 'Cuenta inválida.';return;}
        $catalog=(new \App\Repositories\FinancialProjectionRepository($db))->catalog($area);$rules=(new \App\Repositories\AccountMatrixReadRepository($db))->rules($area);
            $details=(new \App\Services\BalanceMatrixService())->detailValues(array_fill_keys(array_keys($catalog),0.),$rules);
        if($isIncome){
            if(!str_starts_with($accountCode,'4')||!isset($details[$accountCode],$catalog[$accountCode])){http_response_code(404);echo 'Selecciona una cuenta de detalle de ingresos vigente.';return;}
            $accountName=$catalog[$accountCode]['name'];
        }
        if($accountCode===\App\Services\InvestmentBudgetService::ACCOUNT&&$this->request->method()==='GET'&&$this->request->query('version','')===''){ $investmentBase=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($investmentBase==='.')$investmentBase='';header('Location: '.$investmentBase.\App\Controllers\InvestmentBudgetController::PATH.'?'.http_build_query(['area_id'=>$area,'presupuesto_anio'=>$targetYear,'income_profile'=>$profile]),true,302);return;}
        if($accountCode===\App\Services\SalesCommissionBudgetService::ACCOUNT&&$this->request->method()==='GET'&&$this->request->query('version','')===''){$salesBase=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($salesBase==='.')$salesBase='';header('Location: '.$salesBase.\App\Controllers\SalesCommissionBudgetController::PATH.'?'.http_build_query(['area_id'=>$area,'presupuesto_anio'=>$targetYear,'income_profile'=>$profile]),true,302);return;}
        $repo=new BillingForecastRepository($db,$accountCode);$commonInflation=$repo->inflationReference($area,$baseYear);$versions=$repo->versions($area,$baseYear);
        if($accountCode===\App\Services\SalesCommissionBudgetService::ACCOUNT&&$this->request->method()==='POST') {http_response_code(409);echo 'Guarda esta cuenta desde Comisiones de venta por asesor.';return;}
        if($accountCode===\App\Services\SalesCommissionBudgetService::ACCOUNT&&$this->request->method()==='GET'&&$this->request->query('version','')!==''){foreach($versions as$salesVersion)if((string)$salesVersion['id']===(string)$this->request->query('version')&&isset($salesVersion['plan']['sales_commission_budget'])){$salesBase=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($salesBase==='.')$salesBase='';header('Location: '.$salesBase.\App\Controllers\SalesCommissionBudgetController::PATH.'?'.http_build_query(['area_id'=>$area,'presupuesto_anio'=>$targetYear,'income_profile'=>$profile,'sales_version'=>$salesVersion['id']]),true,302);return;}}
        $expected=(int)($versions[0]['id']??0);$plan=$versions[0]['plan']??Forecast::defaults($baseYear);$calculation=$versions[0]['calculation']??$this->calculate($plan);$readOnly=false;$error='';
        if(!$versions&&$isIncome){$plan['close_mode']='manual';$plan['selected']='analyst';$plan['allocation_mode']='seasonal';$plan['account_code']=$accountCode;$plan['account_name']=$accountName;}
        if(!$versions&&$this->request->method()==='GET'){
            $import=$this->importHistory($db,$plan,$area,$baseYear,$profile,$isIncome,$accountCode);$plan=$import['plan'];$calculation=$this->calculate($plan);
        }
        $version=$this->request->query('version','');if($version!==''){
            foreach($versions as$v)if((string)$v['id']===(string)$version){$plan=$v['plan'];$calculation=$v['calculation'];$readOnly=true;break;}
            if(!$readOnly){http_response_code(404);echo 'Versión no encontrada.';return;}
        }
        if($readOnly&&$accountCode===\App\Services\InvestmentBudgetService::ACCOUNT&&isset($plan['investment_budget'])&&$this->request->method()==='GET'){ $investmentBase=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($investmentBase==='.')$investmentBase='';header('Location: '.$investmentBase.\App\Controllers\InvestmentBudgetController::PATH.'?'.http_build_query(['area_id'=>$area,'presupuesto_anio'=>$targetYear,'income_profile'=>$profile,'investment_version'=>$version]),true,302);return;}
        $plan=Forecast::validate($plan,$baseYear);if($isIncome){$plan['account_code']=$accountCode;$plan['account_name']=$accountName;} // Completa el quinto año sin guardar ni alterar versiones anteriores.
        if($isIncome&&!$readOnly)$plan['inflation']=$commonInflation;
        $commercialView=\App\Services\IncomeOpportunityBudgetService::supports($accountCode)&&!$readOnly||isset($plan['commercial_budget']);if($commercialView)$plan['commercial_budget']??=\App\Services\IncomeOpportunityBudgetService::defaults();
        $_SESSION['billing_forecast_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['billing_forecast_csrf'];
        $json=str_contains((string)$this->request->server('HTTP_ACCEPT',''),'application/json');
        $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($base==='.')$base='';
        $url=$base.self::PATH.'?'.http_build_query(['area_id'=>$area,'base_year'=>$baseYear,'income_profile'=>$profile]+($isIncome?['cuenta'=>$accountCode]:[]));
        if($this->request->method()==='POST'){
            try{
                if($readOnly)throw new \InvalidArgumentException('Abre la versión vigente para editar.');
                $token=$this->request->post('csrf');if(!is_string($token)||!hash_equals($csrf,$token))throw new \InvalidArgumentException('La sesión venció. Recarga antes de guardar.');
                FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                $raw=$this->request->post('payload','');if(!is_string($raw)||strlen($raw)>500000)throw new \InvalidArgumentException('Propuesta demasiado extensa.');
                $decoded=json_decode($raw,true,512,JSON_THROW_ON_ERROR);if(!is_array($decoded))throw new \InvalidArgumentException('Propuesta inválida.');
                $plan=Forecast::validate($decoded,$baseYear);if($isIncome){if(($plan['account_code']??null)!==$accountCode||$plan['basis']!=='billing')throw new \InvalidArgumentException('La propuesta corresponde a otra cuenta o naturaleza.');$plan['account_name']=$accountName;$plan['inflation']=$commonInflation;if(\App\Services\IncomeOpportunityBudgetService::supports($accountCode))$plan['commercial_budget']??=\App\Services\IncomeOpportunityBudgetService::defaults();}elseif(isset($plan['account_code']))throw new \InvalidArgumentException('La propuesta corresponde a otra cuenta.');$action=$this->request->post('action');
                if(in_array($action,['reset_closing','restore_closing','import_account','import_csv'],true))throw new \InvalidArgumentException('La carga y corrección de datos reales se realiza en el módulo de datos de Gestión Financiera.');
                if($action==='import_billing'){
                    if(!$json)throw new \InvalidArgumentException('Importación inválida.');
                    $import=$this->importHistory($db,$plan,$area,$baseYear,$profile,$isIncome,$accountCode);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($import,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);return;
                }
                // Saving the analyst's target is an explicit budget decision, not a draft.
                if($action==='save_target'){$plan['selected']='analyst';$action='adopt';}
                $calculation=$this->calculate($plan);
                if($action==='calculate'){
                    if(!$json)throw new \InvalidArgumentException('Cálculo inválido.');header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($calculation,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);return;
                }
                if($json||!in_array($action,['save','adopt'],true))throw new \InvalidArgumentException('Acción inválida.');
                $exp=$this->request->post('expected');if(!is_scalar($exp)||filter_var($exp,FILTER_VALIDATE_INT)===false||(int)$exp<0)throw new \InvalidArgumentException('Versión esperada inválida.');
                if($action==='adopt')$plan['foundation']=\App\Services\BillingForecastAcademy::decisionBasis($plan);
                if($action==='adopt'&&($calculation['selected']['annual']===null||in_array(null,$calculation['selected']['budget_months'],true)))throw new \InvalidArgumentException('Para guardar el presupuesto seleccionado, completa sus doce meses calculados.');
                $id=$repo->append($area,$baseYear,$plan,$calculation,(int)$exp,$action==='adopt');$returnTab=$this->request->post('return_tab','history');if(!in_array($returnTab,['history','diagnostics','forecasts','seasonality','academy','versions'],true))$returnTab='history';$returnStep=$this->request->post('return_step','base');if(!in_array($returnStep,['base','models','target','review'],true))$returnStep='base';if($returnTab==='seasonality'){$returnTab='forecasts';$returnStep='review';}header('Location: '.$url.'&saved='.$id.'&tab='.$returnTab.($returnTab==='forecasts'?'&step='.$returnStep:''),true,303);return;
            }catch(\Throwable $e){
                if($json){http_response_code(422);header('Content-Type: application/json; charset=utf-8');echo json_encode(['error'=>$e->getMessage()],JSON_UNESCAPED_UNICODE);return;}
                http_response_code(422);$error=$e->getMessage();if(isset($exp)&&is_scalar($exp)&&filter_var($exp,FILTER_VALIDATE_INT)!==false)$expected=(int)$exp;
            }
        }
        if(!$readOnly)$calculation=$this->calculate($plan);
        if($readOnly)$calculation['advanced']=\App\Services\BillingAdvancedForecastService::calculate($plan,$calculation);
        if(!$isIncome&&!isset($calculation['advanced']['growth_risk']))$calculation['advanced']['growth_risk']=\App\Services\BillingGrowthRiskService::compare($calculation['advanced']);
        $calculation['diagnostics']=\App\Services\BillingDiagnosticService::build($plan['records'],$baseYear);
        $confirmed=$error===''&&!$readOnly&&$expected>0&&(string)$this->request->query('saved','')===(string)$expected;
        $adopted=$repo->latestAdopted($area,$baseYear);
        $contractRelationship=null;
        if($accountCode==='42100501'&&!$readOnly){
            $billingReference=(new BillingForecastRepository($db))->latestAdopted($area,$baseYear);
            $now=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
            $closedMonth=$baseYear<(int)$now->format('Y')?12:($baseYear===(int)$now->format('Y')?(int)$now->format('n')-1:0);
            $accountSource=(new \App\Repositories\IndicatorPeriodSourceRepository($db))->read($area,$baseYear-4,$baseYear,$profile,true);$accountRecords=[];
            foreach($accountSource as$year=>$periods)foreach($periods as$month=>$accounts)if(isset($accounts[$accountCode]['value']))$accountRecords[sprintf('%04d-%02d',$year,$month)]=['value'=>$accounts[$accountCode]['value'],'kind'=>'real'];
            $contractRelationship=\App\Services\ContractDefaultRelationshipService::analyze((new \App\Repositories\ContractDefaultRelationshipRepository($db))->read($area,$baseYear),$accountRecords,$baseYear,$closedMonth,isset($billingReference['calculation']['selected']['annual'])?(float)$billingReference['calculation']['selected']['annual']:null,$now->modify('first day of this month')->modify('-1 month')->format('Y-m'));
            $contractRelationship['approved_annual']=$adopted['calculation']['selected']['annual']??null;
        }
        $sidebarSections=(new DashboardSidebarMenuBuilder())->build($baseYear,12,$area,0,'','informe_anio','','','',$profile,$area,$targetYear);
        header('Cache-Control: no-store');require dirname(__DIR__).'/Views/finanzas/'.($commercialView?'presupuesto_corretajes.php':'facturacion_pronosticos.php');
    }
}
