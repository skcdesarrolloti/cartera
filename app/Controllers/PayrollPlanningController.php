<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,PayrollPlanningRepository,BudgetPlanningRepository,AccountMatrixReadRepository};
use App\Services\{FinancialAreaScopeService,PayrollPlanningService,PayrollBudgetService,BalanceMatrixService};

final class PayrollPlanningController
{
    public function __construct(private Request $request) {}
    public function handle(): void
    {
        $db=Database::connection(); // Includes the application's existing authentication gate.
        $area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
        $year=max(2000,min(2100,(int)$this->request->input('anio',date('Y'))));
        $month=max(1,min(12,(int)$this->request->input('mes',10)));
        $target=max(2000,min(2100,(int)$this->request->input('plan_anio',$year+1)));
        $profile=$this->request->input('income_profile','niif')==='gerencial'?'gerencial':'niif';
        $context=['area_id'=>$area,'anio'=>$year,'mes'=>$month,'income_profile'=>$profile,'plan_anio'=>$target];
        $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/public/index.php'))),'/');
        $link=static fn(string $path,array $extra=[])=>$base.'/'.$path.'?'.http_build_query(array_replace($context,$extra));
        $h=static fn(mixed $s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $path=rtrim($this->request->path(),'/');$portal=!str_ends_with($path,'/nomina')&&!str_ends_with($path,'nomina_planificacion.php');
        $tab=(string)$this->request->input('tab','funcionarios');if(!in_array($tab,['funcionarios','variables','parametros','proyeccion','presupuesto','historial'],true))$tab='funcionarios';
        $repo=new PayrollPlanningRepository($db);$versions=$portal?[]:$repo->versions($area,$target);$expected=(int)($versions[0]['id']??0);
        $plan=$versions[0]['plan']??PayrollPlanningService::emptyPlan();$viewVersion=(int)$this->request->query('version',0);$readOnly=false;$errors=[];$message='';
        $budgetRepo=new BudgetPlanningRepository($db);$budgetVersions=$portal?[]:$budgetRepo->versions($area,$target);$budgetExpected=(int)($budgetVersions[0]['id']??0);
        $budgetExisting=$budgetVersions[0]['plan']??($portal?[]:$budgetRepo->baseline($area,$target));
        $accountCatalog=[];
        if(!$portal){$accountCatalog=array_filter($budgetRepo->catalog($area),static fn($c)=>in_array(substr((string)$c,0,1),['5','6','7'],true),ARRAY_FILTER_USE_KEY);
            $rules=(new AccountMatrixReadRepository($db))->rules($area,'niif');$accountCatalog=array_intersect_key($accountCatalog,(new BalanceMatrixService())->detailValues(array_fill_keys(array_keys($accountCatalog),0),$rules));}
        if($viewVersion){$found=false;foreach($versions as$v)if((int)$v['id']===$viewVersion){$plan=$v['plan'];$readOnly=true;$found=true;break;}if(!$found)$errors[]='La versión solicitada no pertenece al año consultado o ya no está entre las 100 últimas versiones.';}
        if(empty($_SESSION['payroll_csrf']))$_SESSION['payroll_csrf']=bin2hex(random_bytes(32));$csrf=$_SESSION['payroll_csrf'];
        if($this->request->method()==='POST'){
            try{
                if($portal||$readOnly)throw new \InvalidArgumentException('Esta vista es de consulta.');
                if(!hash_equals($csrf,(string)$this->request->post('csrf','')))throw new \InvalidArgumentException('El formulario venció. Recarga la página.');
                FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                if($this->request->post('action')==='feed_budget'){
                    if($this->request->post('confirm_replace')!=='yes')throw new \InvalidArgumentException('Revisa y confirma la sustitución de las cuentas calculadas por nómina.');
                    $id=$repo->withLatest($area,$target,(int)$this->request->post('payroll_version',0),function(array $saved)use($budgetRepo,$area,$target,$accountCatalog):int{
                        $savedPlan=PayrollPlanningService::validate($saved['plan']);$schedule=PayrollBudgetService::schedule($savedPlan,PayrollPlanningService::calculate($savedPlan),$accountCatalog);
                        if($schedule['errors'])throw new \InvalidArgumentException(implode(' ',$schedule['errors']));
                        return $budgetRepo->appendPayroll($area,$target,$schedule['accounts'],(int)$saved['id'],'Cálculo de nómina versión '.$saved['id'].'; sin comisiones, aportes y prestaciones de Nuevos negocios.',(int)$this->request->post('budget_expected',-1));
                    });
                    header('Location: '.$link('finanzas/ayudas/nomina',['tab'=>'presupuesto','budget_saved'=>$id]),true,303);return;
                }
                $raw=(string)$this->request->post('payload','');if(strlen($raw)>2500000)throw new \InvalidArgumentException('El borrador es demasiado grande.');
                $plan=PayrollPlanningService::validate(json_decode($raw,true,128,JSON_THROW_ON_ERROR));
                $action=(string)$this->request->post('action','preview');
                if(!in_array($action,['preview','save'],true))throw new \InvalidArgumentException('Acción inválida.');
                if($action==='save'){
                    $reason=trim((string)$this->request->post('reason',''));if(mb_strlen($reason)<8||mb_strlen($reason)>2000)throw new \InvalidArgumentException('Explica el motivo del guardado (8 a 2000 caracteres).');
                    $id=$repo->append($area,$target,$plan,$reason,(int)$this->request->post('expected',-1));
                    header('Location: '.$link('finanzas/ayudas/nomina',['tab'=>'historial','saved'=>$id]),true,303);return;
                }
                $message='Cálculo actualizado para revisar. Los cambios aún no están guardados.';
            }catch(\Throwable $e){$errors[]=$e instanceof \InvalidArgumentException||$e instanceof \JsonException||$e instanceof \RuntimeException&&!($e instanceof \mysqli_sql_exception)?$e->getMessage():'No se pudo guardar el borrador. Conserva los cambios y vuelve a intentarlo.';}
        }
        if((int)$this->request->query('saved',0)>0)$message='Borrador guardado en el historial. No se modificaron datos financieros ni presupuestos existentes.';
        if((int)$this->request->query('budget_saved',0)>0)$message='Nómina incorporada en el borrador de presupuesto versión '.(int)$this->request->query('budget_saved').'. No se adoptó el presupuesto ni se modificaron saldos reales.';
        $plan['budget']??=['accounts'=>[],'confirmed'=>false];
        foreach(PayrollBudgetService::COMPONENTS as$k=>$def)if(!array_key_exists($k,$plan['budget']['accounts']))$plan['budget']['accounts'][$k]=isset($accountCatalog[$def[1]])?$def[1]:'';
        $calculation=PayrollPlanningService::calculate($plan);
        $schedule=PayrollBudgetService::schedule($plan,$calculation,$accountCatalog);
        $money=static fn(?float $v)=>$v===null?'Pendiente':'$'.number_format($v,2,',','.');
        require dirname(__DIR__).'/Views/finanzas/ayudas_nomina.php';
    }
}
