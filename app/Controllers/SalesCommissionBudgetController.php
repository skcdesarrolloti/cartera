<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,FinancialProjectionRepository,AccountMatrixReadRepository,BillingForecastRepository,MonthlyPayrollRepository};
use App\Services\{SalesCommissionBudgetService as Sales,BillingForecastService,FinancialAreaScopeService,RequestContextService,BalanceMatrixService};
use App\Navigation\DashboardSidebarMenuBuilder;
final class SalesCommissionBudgetController
{
    public const PATH='/finanzas/presupuesto-gestion/variables/ingresos/comisiones-ventas';
    public function __construct(private Request $request){}
    public function handle():void
    {
        header('Cache-Control: no-store');if(!in_array($this->request->method(),['GET','POST'],true)){http_response_code(405);return;}
        $db=Database::connection();$area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());$year=RequestContextService::resolvePositiveInt($this->request,'presupuesto_anio',2027,2024,2199);$profile=RequestContextService::resolveIncomeProfile($this->request);
        $catalog=(new FinancialProjectionRepository($db))->catalog($area);$rules=(new AccountMatrixReadRepository($db))->rules($area);$details=(new BalanceMatrixService())->detailValues(array_fill_keys(array_keys($catalog),0.),$rules);
        if(!isset($details[Sales::ACCOUNT])){http_response_code(404);echo 'La cuenta de comisiones de venta 41559503 no está disponible como detalle.';return;}
        $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($base==='.')$base='';$context=['area_id'=>$area,'recaudos_area_id'=>$area,'anio'=>$year-1,'presupuesto_anio'=>$year,'income_profile'=>$profile];$url=$base.self::PATH.'?'.http_build_query($context);
        $repo=new BillingForecastRepository($db,Sales::ACCOUNT);$versions=$repo->versions($area,$year-1);$expected=(int)($versions[0]['id']??0);$source=$versions[0]['plan']??BillingForecastService::defaults($year-1);$source['account_code']=Sales::ACCOUNT;$source['account_name']=$catalog[Sales::ACCOUNT]['name'];$source['no_budget']=false;$config=$source['sales_commission_budget']??Sales::defaults();$error='';$readOnly=false;
        $historical=$this->request->query('sales_version','');if($historical!==''){foreach($versions as$v)if((string)$v['id']===(string)$historical&&isset($v['plan']['sales_commission_budget'])){$config=$v['plan']['sales_commission_budget'];$readOnly=true;break;}if(!$readOnly){http_response_code(404);echo 'Versión no encontrada.';return;}}
        $payroll=(new MonthlyPayrollRepository($db))->latestByYear($area,$year);$people=[];foreach($payroll as$m=>$snapshot)foreach($snapshot['plan']['people']as$p)$people[$p['id']]=['id'=>$p['id'],'name'=>$p['name'],'role'=>$p['role']];
        $_SESSION['sales_commission_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['sales_commission_csrf'];$adopted=$repo->latestAdopted($area,$year-1);
        if($this->request->method()==='POST')try{
            if($readOnly)throw new \InvalidArgumentException('Abre la versión vigente para editar.');$token=$this->request->post('csrf');if(!is_string($token)||!hash_equals($csrf,$token))throw new \InvalidArgumentException('La sesión venció. Recarga antes de guardar.');FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
            $posted=$this->request->post('expected');if(!is_scalar($posted)||!ctype_digit((string)$posted)||(int)$posted!==$expected)throw new \RuntimeException('Existe una versión más reciente; no se sobrescribió.');
            $action=$this->request->post('action');if(!in_array($action,['calculate','draft','apply'],true))throw new \InvalidArgumentException('Acción inválida.');$payload=$this->request->post('payload','');if(!is_string($payload)||strlen($payload)>1500000)throw new \InvalidArgumentException('Formulario demasiado extenso.');$raw=json_decode($payload,true,64,JSON_THROW_ON_ERROR);if(!is_array($raw))throw new \InvalidArgumentException('Formulario inválido.');$config=Sales::validate($raw);$calculation=Sales::calculate($config);
            if($action!=='calculate'){
                if($action==='apply'){
                    $issues=[...$calculation['issues'],...Sales::payrollIssues($config,$payroll,$year)];if(mb_strlen($config['foundation'])<8)$issues[]='Explica el fundamento de las metas (mínimo ocho caracteres).';
                    if(!isset($details[Sales::EXTERNAL_ACCOUNT]))$issues[]='La cuenta 51950505 debe ser una cuenta de detalle vigente.';
                    foreach($payroll as$s)if(in_array(Sales::EXTERNAL_ACCOUNT,$s['plan']['accounts'],true))$issues[]='51950505 está asociada a nómina: corrige esa asociación antes de aplicar.';
                    if($issues)throw new \InvalidArgumentException(implode(' ',array_slice(array_unique($issues),0,8)));
                }
                $source['sales_commission_budget']=$config;$source['foundation']=$config['foundation'];$source['observations']=$config['observations'];
                $id=$repo->append($area,$year-1,$source,$calculation,$expected,$action==='apply');header('Location: '.$url.'&saved='.$id.'&tab=summary',true,303);return;
            }
        }catch(\Throwable $e){http_response_code(422);$error=$e instanceof \mysqli_sql_exception?'No se pudo guardar en el servidor.':$e->getMessage();}
        $config=Sales::validate($config);$calculation=Sales::calculate($config);$payrollIssues=Sales::payrollIssues($config,$payroll,$year);$sidebarSections=(new DashboardSidebarMenuBuilder())->build($year-1,12,$area,0,'','informe_anio','','','',$profile,$area,$year);
        require dirname(__DIR__).'/Views/finanzas/comisiones_ventas_presupuesto.php';
    }
}
