<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,FinancialProjectionRepository,MonthlyPayrollRepository,BudgetAccountAnalysisRepository};
use App\Services\{FinancialAreaScopeService,RequestContextService,MonthlyPayrollService,PayrollUniformService,PayrollUniformBudgetService,BudgetAccountAnalysisService};
use App\Navigation\DashboardSidebarMenuBuilder;

final class PayrollUniformBudgetController
{
    public const PATH='/finanzas/presupuesto-gestion/variables/costos-gastos/dotaciones';
    public function __construct(private Request $request){}
    public function handle():void
    {
        header('Cache-Control: no-store');
        $db=Database::connection();$area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
        $year=RequestContextService::resolvePositiveInt($this->request,'presupuesto_anio',(int)date('Y')+1,1901,2199);
        $profile=RequestContextService::resolveIncomeProfile($this->request);
        $context=['area_id'=>$area,'recaudos_area_id'=>$area,'anio'=>$year,'presupuesto_anio'=>$year,'income_profile'=>$profile];
        $catalog=(new FinancialProjectionRepository($db))->catalog($area);
        if(!isset($catalog[PayrollUniformBudgetService::ACCOUNT])){http_response_code(404);echo 'Cuenta de dotaciones no disponible.';return;}
        $repository=new MonthlyPayrollRepository($db);$snapshots=$repository->latestByYear($area,$year);
        $seed=$snapshots[4]['plan']??(reset($snapshots)['plan']??[]);
        $accountRepository=new BudgetAccountAnalysisRepository($db);$versions=$accountRepository->versions($area,$year,PayrollUniformBudgetService::ACCOUNT);$accountPlan=$versions[0]['plan']??BudgetAccountAnalysisService::defaults();
        $expected=(int)($versions[0]['id']??0);
        $config=$accountPlan['uniform_headcount']??($seed['parameters']['uniform']['annual']??['enabled'=>true,'reference_year'=>$year-1,'base_minimum'=>$seed['parameters']['previous_minimum']??($year===2027?1750905:null),'increase_pct'=>null,'share_pct'=>30,'observations'=>'']);
        $config['headcount']??=[4=>null,8=>null,12=>null];
        $_SESSION['uniform_budget_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['uniform_budget_csrf'];$error='';
        $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($base==='.')$base='';
        if($this->request->method()==='POST'){
            try{
                $sent=$this->request->post('csrf');if(!is_string($sent)||!hash_equals($csrf,$sent))throw new \InvalidArgumentException('La sesión venció. Actualiza antes de guardar.');
                FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                $counts=$this->request->post('headcount');if(!is_array($counts))throw new \InvalidArgumentException('Completa el número de empleados por entrega.');
                $config=PayrollUniformBudgetService::headcount(['enabled'=>true,'reference_year'=>$year-1,'base_minimum'=>$this->request->post('base_minimum'),'increase_pct'=>$this->request->post('increase_pct'),'round_minimum'=>$this->request->post('round_minimum')==='1','headcount'=>$counts,'observations'=>$this->request->post('observations','')]);
                $posted=$this->request->post('expected');if(!is_scalar($posted)||!ctype_digit((string)$posted))throw new \InvalidArgumentException('Versión de cuenta inválida.');
                $accountPlan['foundation']='Dotación presupuestada por planta proyectada: empleados de cada entrega × salario mínimo del año anterior incrementado por el analista × 30 % anual ÷ 3. Abril, agosto y diciembre; una sola fuente para 51055105.';
                $accountPlan['observations']=$config['observations'];$accountPlan['uniform_headcount']=$config;$accountPlan['rows']=[];$accountPlan['no_budget']=false;
                $accountPlan=BudgetAccountAnalysisService::validate($accountPlan,false,false,PayrollUniformBudgetService::ACCOUNT,$catalog);
                $id=$accountRepository->append($area,$year,PayrollUniformBudgetService::ACCOUNT,$accountPlan,(int)$posted);
                header('Location: '.$base.self::PATH.'?'.http_build_query($context+['guardado'=>$id]),true,303);return;
            }catch(\Throwable $e){http_response_code(422);$error=$e->getMessage();}
        }elseif($this->request->method()!=='GET'){http_response_code(405);return;}
        $savedConfig=$versions[0]['plan']['uniform_headcount']??null;
        $savedCalculation=$savedConfig?PayrollUniformBudgetService::calculateHeadcount($savedConfig):null;
        $payrollCount=count($seed['people']??[]);
        $sidebarSections=(new DashboardSidebarMenuBuilder())->build($year,4,$area,0,'','informe_anio','','','',$profile,$area,$year);
        require dirname(__DIR__).'/Views/finanzas/dotaciones_presupuesto.php';
    }
}
