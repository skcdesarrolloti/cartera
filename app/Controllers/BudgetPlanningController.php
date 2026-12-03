<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,BudgetPlanningRepository,AccountMatrixReadRepository,IndicatorPeriodSourceRepository,DashboardExecutiveRepository,IndicadoresFinancierosRepository};
use App\Services\{FinancialAreaScopeService,BalanceMatrixService,BudgetPlanningService,ResultadoClassificationService,IndicatorPeriodService};

final class BudgetPlanningController
{
    public function __construct(private Request $request) {}
    public function handle(): void
    {
        if (!\App\Support\BudgetWorkspace::PREVIOUS_PLANNING_ENABLED) {
            (new BudgetVariablesController($this->request))->handle();
            return;
        }
        // The previous editor remains available with its original versions and inputs.
        if(!str_contains($this->request->path(),'presupuesto-gestion')&&$this->request->input('plan_view','')!=='legacy'&&$this->request->input('tipo','')!=='metas'){
            (new FinancialProjectionController($this->request))->handle();return;
        }
        $db=Database::connection();$area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
        $year=max(2000,min(2100,(int)$this->request->input('anio',date('Y'))));
        $repo=new BudgetPlanningRepository($db);$requestedMonth=$this->request->input('mes',null);$month=max(1,min(12,(int)($requestedMonth??$repo->latestActualMonth($area,$year))));
        $profile=$this->request->input('income_profile','gerencial')==='niif'?'niif':'gerencial';
        $report=str_contains($this->request->path(),'presupuesto-gestion');$tab=(string)$this->request->input('tab','proyectar');if(!in_array($tab,['proyectar','matriz','versiones'],true))$tab='proyectar';
        $executionStart=$report&&$this->request->input('periodo','acumulado')==='mes'?$month:1;
        $collectionArea=max(1,(int)$this->request->input('recaudos_area_id',$area));
        $context=['area_id'=>$area,'recaudos_area_id'=>$collectionArea,'anio'=>$year,'mes'=>$month,'income_profile'=>$profile,'anio_comparar'=>$year-1];if(!$report)$context['plan_view']='legacy';
        $basePath=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/public/index.php'))),'/');
        $link=static fn(string $path,array $extra=[])=>$basePath.'/'.$path.'?'.http_build_query(array_replace($context,$extra));
        $goalEditor=!$report&&$tab==='matriz'&&$this->request->input('tipo','cuentas')==='metas';
        $target=max($year,min($year+1,(int)$this->request->input('plan_anio',$year)));if($report)$target=$year;
        $matrix=new BalanceMatrixService();$matrixReader=new AccountMatrixReadRepository($db);$rules=$matrixReader->rules($area,$profile);
        $catalog=$repo->catalog($area);$details=$matrix->detailValues(array_fill_keys(array_keys($catalog),0),$rules);$catalog=array_intersect_key($catalog,$details);uksort($catalog,static fn($a,$b)=>strcmp((string)$a,(string)$b));
        $baseline=array_intersect_key($repo->baseline($area,$target),$catalog);$versions=$repo->versions($area,$target);$adopted=null;foreach($versions as$v)if($v['estado']==='adoptado'){$adopted=$v;break;}
        $plan=$report?($adopted['plan']??$baseline):($versions[0]['plan']??$baseline);$expected=(int)($versions[0]['id']??0);$errors=[];$message='';
        $preview=false;$previewLabel='';$versionRequested=(string)$this->request->query('version_id','');
        if(!$report&&$versionRequested!==''){
            if($versionRequested==='original'){$plan=$baseline;$preview=true;$previewLabel='Presupuesto mensual original cargado';}
            else foreach($versions as$v)if((string)$v['id']===$versionRequested){$plan=$v['plan'];$preview=true;$previewLabel='Versión '.$v['id'].' · '.$v['estado'];break;}
        }
        if($preview)foreach($plan as$c=>$row){$catalog[$c]??=['name'=>$row['name']??('Cuenta histórica '.$c)];$catalog[$c]['name']=$row['name']??$catalog[$c]['name'];}
        $parametric=$repo->parametric($area);
        if(empty($_SESSION['budget_csrf']))$_SESSION['budget_csrf']=bin2hex(random_bytes(32));$csrf=$_SESSION['budget_csrf'];
        if($this->request->method()==='POST'){
            try{
                if($report)throw new \InvalidArgumentException('Este informe es solo de consulta.');
                if($preview)throw new \InvalidArgumentException('El historial es de consulta. Regresa a la propuesta actual para guardar una revisión.');
                if(!hash_equals($csrf,(string)$this->request->post('csrf','')))throw new \InvalidArgumentException('La sesión del formulario venció. Recarga antes de guardar.');
                FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                $state=(string)$this->request->post('state','borrador');if(!in_array($state,['borrador','adoptado'],true))throw new \InvalidArgumentException('Estado inválido.');
                $reason=trim((string)$this->request->post('reason',''));if(strlen($reason)<8||strlen($reason)>4000)throw new \InvalidArgumentException('Explica el motivo de esta versión (8 a 4000 caracteres).');
                $raw=(string)$this->request->post('payload','');if(strlen($raw)>2000000)throw new \InvalidArgumentException('La propuesta es demasiado grande.');
                $validated=BudgetPlanningService::validate(json_decode($raw,true,512,JSON_THROW_ON_ERROR),$catalog);
                if(!$validated)throw new \InvalidArgumentException('La propuesta no contiene cuentas.');
                $niifRules=$matrixReader->rules($area,'niif');$managementRules=$matrixReader->rules($area,'gerencial');
                foreach($validated as$c=>&$row)$row['categories']=['niif'=>$niifRules[$c]['clasificacion_indicador']??'','gerencial'=>$managementRules[$c]['clasificacion_indicador']??''];unset($row);
                if($state==='adoptado')foreach($validated as$row)for($m=1;$m<=12;$m++)if(!isset($row['months'][$m]['value'])||empty($row['months'][$m]['certain']))throw new \InvalidArgumentException('Para adoptar, define los doce meses de cada cuenta del plan; un cero requiere confirmación explícita. Puedes guardar un borrador incompleto.');
                $id=$repo->append($area,$target,$validated,$state,$reason,(int)$this->request->post('expected',-1));
                header('Location: '.$link('finanzas/presupuesto-metas',['tab'=>'versiones','plan_anio'=>$target,'saved'=>$id]),true,303);return;
            }catch(\Throwable $e){$errors[]=$e->getMessage();if(isset($validated))$plan=$validated;}
        }
        if((int)$this->request->query('saved',0)>0)$message='Versión guardada. Los registros financieros y el presupuesto original se conservan.';
        $from=!$report&&($tab==='proyectar'||$goalEditor)?$year-5:$year;
        $sources=(new IndicatorPeriodSourceRepository($db))->read($area,$from,$year,$profile);
        // Never expose actual observations after the selected cutoff to model fitting.
        foreach(array_keys($sources[$year]??[])as$m)if($m>$month)unset($sources[$year][$m]);
        $history=[];foreach($sources as$y=>$months)foreach($months as$m=>$accounts)foreach($accounts as$c=>$a)if(isset($catalog[$c]))$history[$c][$y][$m]=$a['value'];
        foreach($catalog as$c=>&$row){$row['helper']=$plan[$c]['helper']??null;$row['months']=$plan[$c]['months']??[];$row['method']=$plan[$c]['method']??'';$row['assumption']=$plan[$c]['assumption']??'';$row['adjustment']=$plan[$c]['adjustment']??'';$row['income']=str_starts_with((string)$c,'4');$row['category']=$rules[$c]['clasificacion_indicador']??'Sin categoría explícita';$row['included']=(int)($rules[$c][$profile==='niif'?'aplica_niif':'aplica_gerencial']??2)!==0;}unset($row);
        if($preview)foreach($catalog as$c=>&$row)if(isset($plan[$c]['categories'][$profile]))$row['category']=$plan[$c]['categories'][$profile];unset($row);
        $selected=(string)$this->request->input('cuenta',array_key_first($catalog)??'');if(!isset($catalog[$selected]))$selected=(string)(array_key_first($catalog)??'');
        $forecasts=BudgetPlanningService::forecasts($history[$selected]??[],$year,$month,$target);
        $budgetSources=[];$classifier=new ResultadoClassificationService();foreach($catalog as$c=>$row)if($row['included'])foreach($row['months']as$m=>$cell)if($cell['value']!==null&&!empty($cell['certain']))$budgetSources[$target][$m][$c]=['code'=>(string)$c,'name'=>$row['name'],'value'=>$cell['value'],'effective'=>$classifier->effectiveCode((string)$c,(string)$row['category']),'matrix_applied'=>true,'balance_class'=>''];
        $config=(new DashboardExecutiveRepository($db))->configuration($area,$profile,$sources,$year);
        $indicatorCodes=array_column($config['rows'],'codigo');foreach(['ROI'=>'C_GANANCIA_NETA / C_INVERSION_TOTAL * 100','ROIC'=>'NOPAT / C_INVERSION_TOTAL * 100','ROCE'=>'(C_EBIT / (C_ACTIVOS_TOTALES - C_PASIVO_CORRIENTE)) * 100','NOPAT'=>'C_EBIT * (1 - C_TASA_IMPUESTO_EFECTIVA)']as$c=>$f)if(!in_array($c,$indicatorCodes,true))$config['rows'][]=['codigo'=>$c,'nombre'=>$c,'formula'=>$f,'unidad'=>$c==='NOPAT'?'cop':'%','categoria'=>'Rentabilidad'];
        $tenantBilling=(new IndicadoresFinancierosRepository($db))->monthlyCollectionBase($area,$year);
        $actualIndicators=(new IndicatorPeriodService())->build($config['rows'],$config['config'],$sources,$year,$month,false,$tenantBilling);
        $actualIndicators+=(new IndicatorPeriodService())->collections($collectionArea===$area?$tenantBilling:(new IndicadoresFinancierosRepository($db))->monthlyCollectionBase($collectionArea,$year),$year,$month);
        $budgetIndicators=(new IndicatorPeriodService())->build($config['rows'],$config['config'],$budgetSources,$target,$month);
        $budgetCoverage=true;foreach($sources[$year]??[]as$m=>$accounts)foreach($accounts as$c=>$a)if(in_array(substr((string)$c,0,1),['4','5','6','7'],true)&&!isset($budgetSources[$target][$m][$c]))$budgetCoverage=false;
        if(!$budgetCoverage)foreach($budgetIndicators as &$metric){$metric['cut']['value']=null;$metric['series']=array_fill(1,12,null);$metric['cut']['reason']='Presupuesto parcial: hay cuentas del real sin importe presupuestado confirmado.';}unset($metric);
        $targets=(new IndicadoresFinancierosRepository($db))->indicatorTargets($area,$year,'resultado',$profile,true);
        $goalVersions=(new \App\Repositories\IndicatorGoalPlanRepository($db))->versions($area,$profile);
        $planningSuggestions=(new \App\Services\IndicadoresFinancierosService(new IndicadoresFinancierosRepository($db)))->recommendedTargets($profile);
        $reviewTargets=$targets;
        if($profile==='niif')foreach((new IndicadoresFinancierosRepository($db))->indicatorTargets($area,$year,'resultado','gerencial',true)as$c=>$t)if(!isset($reviewTargets[$c])){$t['review_profile']='GERENCIAL · referencia consultada, no copiada a NIIF';$reviewTargets[$c]=$t;}
        $annualGoalReview=\App\Services\IndicatorAnnualPlanningService::review($actualIndicators,$reviewTargets,$planningSuggestions,$year,$month);
        $goalCatalog=[];foreach($actualIndicators as$c=>$metric){$actuals=[];foreach($metric['series']as$m=>$v)if($m<=$month)$actuals[sprintf('%04d-%02d',$year,$m)]=$v;
            $goalCatalog[$c]=['code'=>$c,'name'=>$metric['name'],'unit'=>$metric['unit'],'category'=>'Indicadores del perfil','basis'=>$metric['cut']['reason'],'formula'=>$metric['cut']['formula'],'value'=>$metric['cut']['value'],'actuals'=>$actuals,'direction'=>'','reference'=>is_numeric($targets[$c]['meta']??null)?(float)$targets[$c]['meta']:null,'reference_source'=>'Meta existente del perfil '.strtoupper($profile),'definition'=>'La fórmula y las fuentes se conservan del motor de indicadores. Consulta su academia completa en Analizar indicadores.','interpretation'=>'Define un objetivo para el mismo corte y unidad del resultado.','health_ranges'=>'Consulta los umbrales configurados para este indicador antes de fijar el objetivo.','health_source'=>'Configuración → Indicadores → Umbrales.','focus'=>'Los objetivos se asignan por perfil y no modifican los saldos.','partial_return'=>!empty($metric['mixed'])&&$month<12];}
        if($goalEditor){
            $technical=(new \App\Repositories\IndicatorConfigurationRepository($db))->read($area,$year,'resultado',$profile);
            foreach($goalCatalog as$c=>&$g){$definition=$technical['indicators'][$c]??[];$t=$technical['thresholds'][$c]??[];$g['category']=$definition['categoria']??$g['category'];if(trim((string)($definition['descripcion']??''))!=='')$g['definition']=$definition['descripcion'];
                $ranges=[];foreach(['umbral_rojo'=>'Rojo','umbral_amarillo'=>'Amarillo','umbral_verde'=>'Verde','umbral_exceso'=>'Exceso']as$k=>$name)if(isset($t[$k])&&$t[$k]!=='')$ranges[]=$name.': '.$t[$k].' '.$g['unit'];
                if($ranges){$g['health_ranges']='Naturaleza: '.($t['naturaleza']??'por revisar').'. Referencias guardadas: '.implode(' · ',$ranges).'. Consulta la regla completa en Umbrales.';$g['health_source']=$t['fuente']??'Umbrales internos guardados.';}
            }unset($g);
            for($y=$year-4;$y<$year;$y++)foreach((new IndicatorPeriodService())->build($config['rows'],$config['config'],$sources,$y,12)as$c=>$metric)if(isset($goalCatalog[$c]))foreach($metric['series']as$m=>$v)$goalCatalog[$c]['actuals'][sprintf('%04d-%02d',$y,$m)]=$v;
        }
        $goalData=['catalog'=>$goalCatalog,'profile'=>$profile,'year'=>$year,'month'=>$month,'area'=>$area,'endpoint'=>$basePath.'/finanzas/estados-financieros'];
        foreach($goalCatalog as$c=>&$g)if(!empty($actualIndicators[$c]['validation_pending'])){$g['validation_pending']=true;$g['validation_reason']=$actualIndicators[$c]['cut']['reason'];}unset($g);
        foreach($goalCatalog as$c=>&$g){$g['terminology']=\App\Services\IndicatorTerminologyService::describe($c,$g['unit']);$g['goal_reading']=\App\Services\IndicatorGoalReadingService::describe($c,$g['unit']);$g['stock_only']=!empty($actualIndicators[$c]['balance'])&&empty($actualIndicators[$c]['flow']);$g['direction']=$g['goal_reading']['type']==='max'?'lower_is_better':($g['goal_reading']['type']==='min'?'higher_is_better':'');}unset($g);$goalData['catalog']=$goalCatalog;
        foreach($goalCatalog as$c=>&$g){if($c==='ROI'&&isset($targets['ROI_INV']['meta']))$g['reference']=(float)$targets['ROI_INV']['meta'];if($g['reference']!==null)$g['reference_source']='Meta común NIIF / Gerencial · base guardada en Gerencial';elseif(isset($planningSuggestions[$c]['meta'])){$g['reference']=(float)$planningSuggestions[$c]['meta'];$g['reference_source']='Propuesta inicial común NIIF / Gerencial, pendiente de adoptar.';}else $g['reference_source']='Sin referencia numérica: requiere revisión del analista.';}unset($g);$goalData['catalog']=$goalCatalog;
        $h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');$money=static fn($v)=>$v===null?'Sin dato':number_format((float)$v,2,',','.');
        $months=[1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'];
        require dirname(__DIR__).'/Views/finanzas/presupuesto_metas.php';
    }
}
