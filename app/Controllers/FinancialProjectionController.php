<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,FinancialProjectionRepository,BudgetPlanningRepository,AccountMatrixReadRepository,IndicatorPeriodSourceRepository,DashboardExecutiveRepository,IndicadoresFinancierosRepository,BalanceIndicadoresRepository};
use App\Services\{FinancialAreaScopeService,FinancialProjectionService,BalanceMatrixService,BudgetPlanningService,IndicatorPeriodService,ResultadoClassificationService,ProjectedStatementService};

final class FinancialProjectionController
{
    public function __construct(private Request $request) {}
    public function handle(): void
    {
        if (!\App\Support\BudgetWorkspace::PREVIOUS_PLANNING_ENABLED) {
            (new BudgetVariablesController($this->request))->handle();
            return;
        }
        $db=Database::connection();$area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
        $year=max(2000,min(2100,(int)$this->request->input('anio',date('Y'))));$budgetRepo=new BudgetPlanningRepository($db);$repo=new FinancialProjectionRepository($db);
        $month=max(1,min(12,(int)$this->request->input('mes',$budgetRepo->latestActualMonth($area,$year))));
        $target=max($year,min($year+1,(int)$this->request->input('plan_anio',$year+1)));
        $from=max(2000,min($year,(int)$this->request->input('hist_desde',$year-5)));
        $profile=$this->request->input('income_profile','gerencial')==='niif'?'niif':'gerencial';
        $collectionArea=max(1,(int)$this->request->input('recaudos_area_id',$area));
        $component=(string)$this->request->input('componente','resultado');if(!in_array($component,['resultado','balance','indicadores','flujo'],true))$component='resultado';
        $sub=(string)$this->request->input('seccion','estadisticas');if(!in_array($sub,['estadisticas','propuesta','versiones'],true))$sub='estadisticas';
        $rate=(float)$this->request->input('tasa',0);if(!is_finite($rate)||$rate< -100||$rate>300)$rate=0.;
        $context=['area_id'=>$area,'recaudos_area_id'=>$collectionArea,'anio'=>$year,'mes'=>$month,'plan_anio'=>$target,'hist_desde'=>$from,'income_profile'=>$profile,'componente'=>$component,'seccion'=>$sub,'tasa'=>$rate];
        $basePath=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/public/index.php'))),'/');
        $link=static fn(array $extra=[])=>$basePath.'/finanzas/presupuesto-metas?'.http_build_query(array_replace($context,$extra));
        $matrix=new BalanceMatrixService();$reader=new AccountMatrixReadRepository($db);$rules=$reader->rules($area,$profile);$niif=$reader->rules($area,'niif');$gerencial=$reader->rules($area,'gerencial');
        $all=$repo->catalog($area);$all=array_intersect_key($all,$matrix->detailValues(array_fill_keys(array_keys($all),0),$rules));
        $catalog=array_filter($all,static fn($c)=>$component==='balance'?in_array(substr((string)$c,0,1),['1','2','3'],true):in_array(substr((string)$c,0,1),['4','5','6','7'],true),ARRAY_FILTER_USE_KEY);
        if($component==='flujo'){$catalog=[];foreach(FinancialProjectionService::CASH_ROWS as$c=>$name)$catalog[$c]=['name'=>$name];}
        $incomeVersions=$budgetRepo->versions($area,$target);$balanceVersions=$repo->versions($area,$target,'balance');
        $incomePlan=$incomeVersions[0]['plan']??$budgetRepo->baseline($area,$target);$balancePlan=$balanceVersions[0]['plan']??[];
        $versions=$component==='resultado'?$incomeVersions:($component==='balance'?$balanceVersions:($component==='flujo'?$repo->versions($area,$target,'flujo'):[]));
        $plan=$component==='resultado'?$incomePlan:($versions[0]['plan']??[]);$expected=(int)($versions[0]['id']??0);
        $preview=false;$previewLabel='';$versionId=(string)$this->request->input('version_id','');
        if($versionId==='original'&&$component==='resultado'){$plan=$budgetRepo->baseline($area,$target);$preview=true;$previewLabel='Presupuesto original cargado';}
        elseif($versionId!=='')foreach($versions as$v)if((string)$v['id']===$versionId){$plan=$v['plan'];$preview=true;$previewLabel='Versión '.$v['id'].' · '.$v['created_at'];break;}
        foreach($plan as$c=>$r)if(!isset($catalog[$c]))$catalog[$c]=['name'=>$r['name']??('Cuenta histórica '.$c),'historical'=>true];
        $errors=[];$message='';if(empty($_SESSION['projection_csrf']))$_SESSION['projection_csrf']=bin2hex(random_bytes(32));$csrf=$_SESSION['projection_csrf'];
        if($this->request->method()==='POST'){
            try{
                if($component==='indicadores'||$preview)throw new \InvalidArgumentException('Esta vista es de consulta.');
                if(!hash_equals($csrf,(string)$this->request->post('csrf','')))throw new \InvalidArgumentException('La sesión venció. Recarga antes de guardar.');
                FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                $reason=trim((string)$this->request->post('reason',''));if(strlen($reason)<8||strlen($reason)>4000)throw new \InvalidArgumentException('Explica los supuestos de la versión (8 a 4000 caracteres).');
                $raw=(string)$this->request->post('payload','');if(strlen($raw)>2000000)throw new \InvalidArgumentException('Propuesta demasiado grande.');$payload=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
                if(!is_array($payload))throw new \InvalidArgumentException('Propuesta inválida.');
                // Preserve saved historical rows if the catalogue has since changed.
                $allowed=$catalog;foreach($plan as$c=>$row)$allowed[$c]??=['name'=>$row['name']??('Cuenta histórica '.$c)];
                $validated=BudgetPlanningService::validate($payload,$allowed);if(!$validated)throw new \InvalidArgumentException('La propuesta está vacía.');
                foreach($validated as$c=>&$r){$r['assumption']=mb_substr((string)($payload[$c]['assumption']??''),0,1000);$r['categories']=['niif'=>$niif[$c]['clasificacion_indicador']??'','gerencial'=>$gerencial[$c]['clasificacion_indicador']??''];
                    if($component==='flujo')foreach($r['months']as$m=>$cell){if($c==='opening'&&$m!==1&&$cell['value']!==null)throw new \InvalidArgumentException('El saldo inicial se captura solo en enero; los demás meses se encadenan.');if($cell['value']!==null&&$cell['value']<0)throw new \InvalidArgumentException('Captura entradas y salidas de caja como importes positivos.');}}
                unset($r);
                $id=$component==='resultado'?$budgetRepo->append($area,$target,$validated,'borrador',$reason,(int)$this->request->post('expected',-1)):$repo->append($area,$target,$component,$validated,$reason,(int)$this->request->post('expected',-1));
                header('Location: '.$link(['seccion'=>'versiones','saved'=>$id,'version_id'=>'']),true,303);return;
            }catch(\Throwable $e){$errors[]=$e->getMessage();if(isset($validated))$plan=$validated;}
        }
        if((int)$this->request->input('saved',0)>0)$message='Borrador guardado con historial. No se adoptó ni se modificaron datos financieros o metas.';
        $sources=(new IndicatorPeriodSourceRepository($db))->read($area,$from,$year,$profile,true);
        foreach(array_keys($sources[$year]??[])as$m)if($m>$month)unset($sources[$year][$m]);
        foreach($sources as&$ms)foreach($ms as&$accounts)$accounts=array_intersect_key($accounts,$all);unset($ms,$accounts);
        // Use the same balance snapshots as the financial statements, including legacy December closes.
        $balanceChecks=[];$balanceReader=new BalanceIndicadoresRepository($db);
        for($y=$from;$y<=$year;$y++)foreach($y===$year?range(1,$month):[12]as$m){
            $snapshot=$balanceReader->chartSnapshot($area,$y,$m,$profile,true);
            if($snapshot['values']===[])continue;
            foreach(array_keys($sources[$y][$m]??[])as$c)if(in_array(substr((string)$c,0,1),['1','2','3'],true))unset($sources[$y][$m][$c]);
            foreach($snapshot['values']as$c=>$v)$sources[$y][$m][$c]=$matrix->sourceAccount((string)$c,(float)$v,$rules,$all[$c]['name']??('Cuenta histórica '.$c));
            if($m===($y===$year?$month:12))$balanceChecks[$y]=ProjectedStatementService::balanceControl($snapshot['values']);
        }
        $history=[];foreach($sources as$y=>$ms)foreach($ms as$m=>$accounts)foreach($accounts as$c=>$r)$history[$c][$y][$m]=$r['value'];
        $rows=[];foreach($catalog as$c=>$r){$stock=$component==='balance';$projection=$component==='flujo'?['closing'=>null,'models'=>[]]:FinancialProjectionService::alternatives($history[$c]??[],$year,$month,$target,$stock,$rate);
            $rows[(string)$c]=$r+['included'=>empty($r['historical'])&&($component==='flujo'||(int)($rules[$c][$profile==='niif'?'aplica_niif':'aplica_gerencial']??2)!==0),'category'=>$component==='flujo'?'Calendario de caja':($rules[$c]['clasificacion_indicador']??'Sin categoría explícita'),
                'niif'=>$niif[$c]['clasificacion_indicador']??'','gerencial'=>$gerencial[$c]['clasificacion_indicador']??'',
                'history'=>$history[$c]??[],'stats'=>$component==='flujo'?null:FinancialProjectionService::statistics($history[$c]??[],$year,$month,$stock),'projection'=>$projection,'recommendation'=>ProjectedStatementService::recommendation($projection['models'])];}
        $statementHistory=[];$statementForecast=[];
        if($component!=='flujo'){
            $statementSources=$sources;
            foreach($statementSources as&$ms)foreach($ms as&$accounts)foreach(array_keys($accounts)as$c)if((int)($rules[$c][$profile==='niif'?'aplica_niif':'aplica_gerencial']??2)===0)unset($accounts[$c]);unset($ms,$accounts);
            $statementConfiguration=(new DashboardExecutiveRepository($db))->configuration($area,$profile,$statementSources,$year);
            foreach(array_keys($statementSources)as$y)$statementHistory[$y]=ProjectedStatementService::calculate($statementConfiguration['config'],$statementSources,(int)$y,$y===$year?$month:12,$y===$year);
            $statementBudget=[];$statementMissing=0;$classifier=new ResultadoClassificationService();
            foreach($all as$c=>$r){if(!in_array(substr((string)$c,0,1),['4','5','6','7'],true)||(int)($rules[$c][$profile==='niif'?'aplica_niif':'aplica_gerencial']??2)===0)continue;
                for($m=1;$m<=12;$m++){$cell=$incomePlan[$c]['months'][$m]??null;if(!isset($cell['value'])||empty($cell['certain'])){$statementMissing++;continue;}$statementBudget[$target][$m][$c]=['code'=>(string)$c,'name'=>$r['name'],'value'=>(float)$cell['value'],'effective'=>$classifier->effectiveCode((string)$c,(string)($rules[$c]['clasificacion_indicador']??'')),'matrix_applied'=>true];}}
            $statementForecast=ProjectedStatementService::calculate($statementConfiguration['config'],$statementBudget,$target,12);
            if($statementMissing)foreach($statementForecast as&$r){$r['cut']['value']=null;$r['series']=array_fill(1,12,null);$r['cut']['reason']='Faltan '.$statementMissing.' importes mensuales confirmados en las cuentas del presupuesto.';}unset($r);
        }
        $metrics=[];$projected=[];$targets=[];$coverage=[];
        if($component==='indicadores'){
            $filtered=$sources;foreach($filtered as&$ms)foreach($ms as&$accounts)foreach(array_keys($accounts)as$c)if((int)($rules[$c][$profile==='niif'?'aplica_niif':'aplica_gerencial']??2)===0)unset($accounts[$c]);unset($ms,$accounts);
            $config=(new DashboardExecutiveRepository($db))->configuration($area,$profile,$filtered,$year);
            foreach(['ROI'=>'C_GANANCIA_NETA / C_INVERSION_TOTAL * 100','ROIC'=>'NOPAT / C_INVERSION_TOTAL * 100','ROCE'=>'(C_EBIT / (C_ACTIVOS_TOTALES - C_PASIVO_CORRIENTE)) * 100','NOPAT'=>'C_EBIT * (1 - C_TASA_IMPUESTO_EFECTIVA)']as$c=>$f)if(!in_array($c,array_column($config['rows'],'codigo'),true))$config['rows'][]=['codigo'=>$c,'nombre'=>$c,'formula'=>$f,'unidad'=>$c==='NOPAT'?'cop':'%','categoria'=>'Rentabilidad'];
            $metrics=(new IndicatorPeriodService())->build($config['rows'],$config['config'],$filtered,$year,$month,false,(new IndicadoresFinancierosRepository($db))->monthlyCollectionBase($area,$year));
            $metrics+=(new IndicatorPeriodService())->collections((new IndicadoresFinancierosRepository($db))->monthlyCollectionBase($collectionArea,$year),$year,$month);
            // Same aliases and non-inventory business scope as the financial analysis.
            foreach(['ENDEUDAMIENTO_TOTAL','ROI_INV','MARGEN_UTILIDAD_NETA']as$c)unset($metrics[$c]);
            $hasInventory=false;foreach($filtered as$ms)foreach($ms as$accounts)foreach($accounts as$c=>$r)if(str_starts_with((string)$c,'14')&&abs($r['value'])>0.000001)$hasInventory=true;
            if(!$hasInventory)foreach(['ROTACION_INVENTARIOS','DIAS_INVENTARIO','CICLO_CAJA','PRUEBA_ACIDA']as$c)unset($metrics[$c]);
            $projectionSources=[];$coverage=['resultado'=>0,'balance'=>0];$classifier=new ResultadoClassificationService();
            foreach($all as$c=>$r){if((int)($rules[$c][$profile==='niif'?'aplica_niif':'aplica_gerencial']??2)===0)continue;$kind=in_array(substr((string)$c,0,1),['1','2','3'],true)?'balance':'resultado';$p=$kind==='balance'?$balancePlan:$incomePlan;
                for($m=1;$m<=12;$m++){$cell=$p[$c]['months'][$m]??null;if(!isset($cell['value'])||empty($cell['certain'])){$coverage[$kind]++;continue;}$projectionSources[$target][$m][$c]=$matrix->sourceAccount((string)$c,(float)$cell['value'],$rules,$r['name']);$projectionSources[$target][$m][$c]['effective']=$classifier->effectiveCode((string)$c,(string)($rules[$c]['clasificacion_indicador']??''));}}
            $projected=(new IndicatorPeriodService())->build($config['rows'],$config['config'],$projectionSources,$target,12);
            foreach($projected as&$metric)if((!empty($metric['flow'])&&$coverage['resultado'])||(!empty($metric['balance'])&&$coverage['balance'])){$metric['series']=array_fill(1,12,null);$metric['cut']['value']=null;$metric['cut']['reason']='Faltan meses de cuentas en los borradores; no se interpreta un presupuesto parcial.';}unset($metric);
            foreach($projected as&$metric)$metric['cut']['reason']=str_replace(['fuentes reales','Saldos reales','Resultados acumulados','Flujos acumulados'],['bases presupuestadas','Saldos presupuestados','Resultados presupuestados acumulados','Flujos presupuestados acumulados'],$metric['cut']['reason']);unset($metric);
            $targets=(new IndicadoresFinancierosRepository($db))->indicatorTargets($area,$year,'resultado',$profile,true);
            $rows=[];
        }
        $months=[1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'];
        $h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');$money=static fn($v)=>$v===null?'Sin dato':number_format((float)$v,2,',','.');
        require dirname(__DIR__).'/Views/finanzas/proyeccion_integral.php';
    }
}
