<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,FinancialProjectionRepository,BudgetAccountAnalysisRepository};
use App\Services\{FinancialAreaScopeService,RequestContextService,BudgetAccountAnalysisService,InterestBudgetService as Interest};
use App\Navigation\DashboardSidebarMenuBuilder;

final class InterestBudgetController
{
    public const PATH='/finanzas/presupuesto-gestion/variables/financieros/intereses';
    public function __construct(private Request $request){}
    public function handle():void
    {
        header('Cache-Control: no-store');if(!in_array($this->request->method(),['GET','POST'],true)){http_response_code(405);return;}
        $db=Database::connection();$area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
        $now=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));$year=RequestContextService::resolvePositiveInt($this->request,'presupuesto_anio',(int)$now->format('Y')+1,2000,2199);$profile=RequestContextService::resolveIncomeProfile($this->request);
        $context=['area_id'=>$area,'recaudos_area_id'=>$area,'anio'=>$year-1,'presupuesto_anio'=>$year,'income_profile'=>$profile];
        $catalog=(new FinancialProjectionRepository($db))->catalog($area);if(!isset($catalog[Interest::ACCOUNT])){http_response_code(404);echo 'La cuenta de intereses 53052005 no está disponible en el catálogo.';return;}
        $repository=new BudgetAccountAnalysisRepository($db);$versions=$repository->versions($area,$year,Interest::ACCOUNT);$expected=(int)($versions[0]['id']??0);$accountPlan=$versions[0]['plan']??BudgetAccountAnalysisService::defaults();$readOnly=false;$error='';
        $version=$this->request->query('interest_version','');if($version!==''){$found=false;foreach($versions as$row)if((string)$row['id']===(string)$version&&(isset($row['plan']['interest_draft'])||isset($row['plan']['interest_budget']))){$accountPlan=$row['plan'];$found=$readOnly=true;break;}if(!$found){http_response_code(404);echo 'Versión de intereses no encontrada.';return;}}
        $draft=$accountPlan['interest_draft']??[];$config=$draft['config']??$accountPlan['interest_budget']??Interest::defaults($year);
        $foundation=$draft['foundation']??($accountPlan['foundation']?:'Presupuesto de intereses por obligación: créditos vigentes, traslados a propietarios sin seguro registrados como gasto, y una sola alternativa de nuevo préstamo. Capital, intereses causados y pagos separados.');$observations=$draft['observations']??$accountPlan['observations'];
        $_SESSION['interest_budget_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['interest_budget_csrf'];
        $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($base==='.')$base='';
        if($this->request->method()==='POST'){
            try{
                if($readOnly)throw new \InvalidArgumentException('Abre la versión vigente para editar.');$sent=$this->request->post('csrf');if(!is_string($sent)||!hash_equals($csrf,$sent))throw new \InvalidArgumentException('La sesión venció. Recarga antes de guardar.');FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                $posted=$this->request->post('expected');if(!is_scalar($posted)||!ctype_digit((string)$posted)||(int)$posted!==$expected)throw new \RuntimeException('Existe una versión más reciente; recarga antes de guardar.');
                $action=$this->request->post('action');if(!in_array($action,['calculate','draft','apply'],true))throw new \InvalidArgumentException('Acción inválida.');
                $payload=$this->request->post('payload');if(!is_string($payload)||strlen($payload)>2000000)throw new \InvalidArgumentException('Formulario demasiado grande.');$raw=json_decode($payload,true,64,JSON_THROW_ON_ERROR);if(!is_array($raw)||!is_array($raw['config']??null))throw new \InvalidArgumentException('Falta el modelo de intereses.');
                if(($raw['config']['year']??null)!==$year)throw new \InvalidArgumentException('El año del formulario no coincide con el período.');$config=Interest::validate($raw['config']);$foundation=Interest::text($raw['foundation']??'',10000);$observations=Interest::text($raw['observations']??'',10000);if(mb_strlen($foundation)<8)throw new \InvalidArgumentException('Completa el fundamento (mínimo ocho caracteres).');
                $calculation=Interest::calculate($config);
                if($action!=='calculate'){
                    $accountPlan['interest_draft']=['config'=>$config,'foundation'=>$foundation,'observations'=>$observations];
                    if($action==='apply'){$accountPlan['interest_budget']=$config;$accountPlan['foundation']=$foundation;$accountPlan['observations']=$observations;$accountPlan['source']='detail';$accountPlan['no_budget']=false;}
                    $normalized=BudgetAccountAnalysisService::validate($accountPlan,false,true,Interest::ACCOUNT,$catalog);$id=$repository->append($area,$year,Interest::ACCOUNT,$normalized,(int)$posted);
                    $returnTab=$this->request->post('return_tab','new');if(!is_string($returnTab)||!in_array($returnTab,['loans','owners','new','summary','academy','history'],true))$returnTab='new';header('Location: '.$base.self::PATH.'?'.http_build_query($context+['guardado'=>$id,'tipo'=>$action,'tab'=>$action==='apply'?'summary':$returnTab]),true,303);return;
                }
            }catch(\Throwable $e){http_response_code(422);$error=$e instanceof \mysqli_sql_exception?'No se pudo guardar en el servidor.':$e->getMessage();}
        }
        try{$calculation=Interest::calculate($config);}catch(\Throwable $e){$error=$error?:$e->getMessage();$calculation=Interest::calculate(Interest::defaults($year));}
        $applied=isset($accountPlan['interest_budget'])?Interest::calculate($accountPlan['interest_budget']):null;
        $sidebarSections=(new DashboardSidebarMenuBuilder())->build($year-1,12,$area,0,'','informe_anio','','','',$profile,$area,$year);
        require dirname(__DIR__).'/Views/finanzas/intereses_presupuesto.php';
    }
}
