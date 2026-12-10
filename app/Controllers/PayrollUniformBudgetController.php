<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,FinancialProjectionRepository,MonthlyPayrollRepository};
use App\Services\{FinancialAreaScopeService,RequestContextService,MonthlyPayrollService,PayrollUniformService,PayrollUniformBudgetService};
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
        $config=$seed['parameters']['uniform']['annual']??['enabled'=>true,'reference_year'=>$year-1,'base_minimum'=>$seed['parameters']['previous_minimum']??($year===2027?1750905:null),'increase_pct'=>null,'share_pct'=>30,'observations'=>''];
        $expected=[];foreach([4,8,12]as$month)$expected[$month]=(int)($snapshots[$month]['id']??0);
        $_SESSION['uniform_budget_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['uniform_budget_csrf'];$error='';
        $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($base==='.')$base='';
        if($this->request->method()==='POST'){
            try{
                $sent=$this->request->post('csrf');if(!is_string($sent)||!hash_equals($csrf,$sent))throw new \InvalidArgumentException('La sesión venció. Actualiza antes de guardar.');
                FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                $config=PayrollUniformService::annual(['enabled'=>$this->request->post('enabled')==='1','reference_year'=>$year-1,'base_minimum'=>$this->request->post('base_minimum'),'increase_pct'=>$this->request->post('increase_pct'),'observations'=>$this->request->post('observations','')]);
                $raw=$this->request->post('expected');if(!is_string($raw)||strlen($raw)>1000)throw new \InvalidArgumentException('Versiones inválidas.');
                $posted=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($posted))throw new \InvalidArgumentException('Versiones inválidas.');
                $targets=PayrollUniformBudgetService::prepare($snapshots,$config,$posted,$year,$catalog);
                $repository->updateMonthlyInputs($area,$year,4,$posted[4],$targets,'Dotaciones 51055105 · 30 % ANUAL del salario mínimo base incrementado, dividido en abril, agosto y diciembre. '.$config['observations']);
                header('Location: '.$base.self::PATH.'?'.http_build_query($context+['guardado'=>1]),true,303);return;
            }catch(\Throwable $e){http_response_code(422);$error=$e->getMessage();}
        }elseif($this->request->method()!=='GET'){http_response_code(405);return;}
        $summary=[];
        foreach([4=>'Abril',8=>'Agosto',12=>'Diciembre']as$month=>$label){
            $row=['month'=>$month,'label'=>$label,'version'=>$snapshots[$month]['id']??0,'known'=>0.,'pending'=>0,'positive'=>0,'zero'=>0,'formula'=>false,'reasons'=>[]];
            if(isset($snapshots[$month])){
                $saved=$snapshots[$month]['plan'];$row['formula']=($saved['parameters']['uniform']['annual']['enabled']??false)===true;
                foreach(MonthlyPayrollService::calculate($saved,$year,$month,$catalog)['lines']as$line){$value=$line['components']['dotacion'];if($value===null){$row['pending']++;$row['reasons'][$line['uniform_status']]=($row['reasons'][$line['uniform_status']]??0)+1;}elseif($value>0){$row['positive']++;$row['known']+=$value;}else$row['zero']++;}
            }
            $summary[]=$row;
        }
        $sidebarSections=(new DashboardSidebarMenuBuilder())->build($year,4,$area,0,'','informe_anio','','','',$profile,$area,$year);
        require dirname(__DIR__).'/Views/finanzas/dotaciones_presupuesto.php';
    }
}
