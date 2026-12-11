<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,FinancialProjectionRepository,BudgetAccountAnalysisRepository};
use App\Services\{FinancialAreaScopeService,RequestContextService,BudgetAccountAnalysisService,TravelBudgetService as Travel};
use App\Navigation\DashboardSidebarMenuBuilder;

final class TravelBudgetController
{
    public const PATH='/finanzas/presupuesto-gestion/variables/costos-gastos/viaticos';
    public function __construct(private Request $request){}
    public function handle():void
    {
        header('Cache-Control: no-store');if(!in_array($this->request->method(),['GET','POST'],true)){http_response_code(405);return;}
        $db=Database::connection();$area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
        $now=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));$year=RequestContextService::resolvePositiveInt($this->request,'presupuesto_anio',(int)$now->format('Y')+1,2000,2199);$profile=RequestContextService::resolveIncomeProfile($this->request);
        $context=['area_id'=>$area,'recaudos_area_id'=>$area,'anio'=>$year-1,'presupuesto_anio'=>$year,'income_profile'=>$profile];
        $catalog=(new FinancialProjectionRepository($db))->catalog($area);if(!isset($catalog[Travel::ACCOUNT])){http_response_code(404);echo 'La cuenta de viáticos 51052105 no está disponible en el catálogo.';return;}
        $document=$this->request->query('document','');
        if($document!==''){$files=['policy'=>'Politica_Viaticos_SKC_v2.pdf','form'=>'Formato_Viaticos_SKC_v2.pdf'];if(!is_string($document)||!isset($files[$document])){http_response_code(404);return;}$file=dirname(__DIR__).'/Resources/viaticos/'.$files[$document];header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="'.$files[$document].'"');readfile($file);return;}
        $repository=new BudgetAccountAnalysisRepository($db);$versions=$repository->versions($area,$year,Travel::ACCOUNT);$expected=(int)($versions[0]['id']??0);$accountPlan=$versions[0]['plan']??BudgetAccountAnalysisService::defaults();$readOnly=false;$error='';
        $version=$this->request->query('travel_version','');if($version!==''){$found=false;foreach($versions as$row)if((string)$row['id']===(string)$version&&(isset($row['plan']['travel_draft'])||isset($row['plan']['travel_budget']))){$accountPlan=$row['plan'];$found=$readOnly=true;break;}if(!$found){http_response_code(404);echo 'Versión de viáticos no encontrada.';return;}}
        $draft=$accountPlan['travel_draft']??[];$config=$draft['config']??$accountPlan['travel_budget']??Travel::defaults($year);
        if(!$readOnly)$config=Travel::validate($config);
        $foundation=$draft['foundation']??($accountPlan['foundation']?:'Presupuesto de viáticos por mes, funcionario o grupo, destino y motivo. Cantidades por viaje y persona por tarifa, Todos los costos del viaje se consolidan exclusivamente en 51052105, sin volver a presupuestarlos en otras cuentas.');$observations=$draft['observations']??$accountPlan['observations'];
        $_SESSION['travel_budget_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['travel_budget_csrf'];
        $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($base==='.')$base='';
        if($this->request->method()==='POST'){
            try{
                if($readOnly)throw new \InvalidArgumentException('Abre la versión vigente para editar.');$sent=$this->request->post('csrf');if(!is_string($sent)||!hash_equals($csrf,$sent))throw new \InvalidArgumentException('La sesión venció. Recarga antes de guardar.');FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                $posted=$this->request->post('expected');if(!is_scalar($posted)||!ctype_digit((string)$posted)||(int)$posted!==$expected)throw new \RuntimeException('Existe una versión más reciente; recarga antes de guardar.');
                $action=$this->request->post('action');if(!in_array($action,['calculate','draft','apply'],true))throw new \InvalidArgumentException('Acción inválida.');
                $payload=$this->request->post('payload');if(!is_string($payload)||strlen($payload)>2000000)throw new \InvalidArgumentException('Formulario demasiado grande.');$raw=json_decode($payload,true,64,JSON_THROW_ON_ERROR);if(!is_array($raw)||!is_array($raw['config']??null))throw new \InvalidArgumentException('Falta el modelo de viáticos.');
                if(($raw['config']['year']??null)!==$year)throw new \InvalidArgumentException('El año del formulario no coincide con el período.');$config=Travel::validate($raw['config']);$foundation=Travel::text($raw['foundation']??'',10000);$observations=Travel::text($raw['observations']??'',10000);if(mb_strlen($foundation)<8)throw new \InvalidArgumentException('Completa el fundamento (mínimo ocho caracteres).');
                $calculation=Travel::calculate($config);
                if($action!=='calculate'){
                    $accountPlan['travel_draft']=['config'=>$config,'foundation'=>$foundation,'observations'=>$observations];
                    if($action==='apply'){Travel::assertApplicable($config);$payroll=(new \App\Repositories\MonthlyPayrollRepository($db))->latestByYear($area,$year);if(isset(BudgetAccountAnalysisService::payrollAccounts($payroll)[Travel::ACCOUNT]))throw new \InvalidArgumentException('La cuenta 51052105 está asociada a nómina. Revisa esa asociación antes de aplicar para evitar duplicación.');$accountPlan['travel_budget']=$config;$accountPlan['foundation']=$foundation;$accountPlan['observations']=$observations;$accountPlan['source']='detail';$accountPlan['no_budget']=false;}
                    $normalized=BudgetAccountAnalysisService::validate($accountPlan,false,true,Travel::ACCOUNT,$catalog);$id=$repository->append($area,$year,Travel::ACCOUNT,$normalized,(int)$posted);
                    $returnTab=$this->request->post('return_tab','plan');if(!is_string($returnTab)||!in_array($returnTab,['plan','parameters','summary','documents','academy','history'],true))$returnTab='plan';header('Location: '.$base.self::PATH.'?'.http_build_query($context+['guardado'=>$id,'tipo'=>$action,'tab'=>$action==='apply'?'summary':$returnTab]),true,303);return;
                }
            }catch(\Throwable $e){http_response_code(422);$error=$e instanceof \mysqli_sql_exception?'No se pudo guardar en el servidor.':$e->getMessage();}
        }
        try{$calculation=Travel::calculate($config);}catch(\Throwable $e){$error=$error?:$e->getMessage();$calculation=Travel::calculate(Travel::defaults($year));}
        $applied=isset($accountPlan['travel_budget'])?Travel::calculate($accountPlan['travel_budget']):null;
        $sidebarSections=(new DashboardSidebarMenuBuilder())->build($year-1,12,$area,0,'','informe_anio','','','',$profile,$area,$year);
        require dirname(__DIR__).'/Views/finanzas/viaticos_presupuesto.php';
    }
}
