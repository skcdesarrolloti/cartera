<?php
declare(strict_types=1);
namespace App\Services;

final class BillingAdvancedForecastService
{
    private static array $cache=[];
    private static function serial(string $date):int{return (int)substr($date,0,4)*12+(int)substr($date,5);}
    private static function suffix(array $rows):array
    {
        $out=[];foreach(array_reverse($rows)as$row){if($row['value']===null||$row['kind']!=='real')break;array_unshift($out,$row);}return $out;
    }
    private static function metrics(array $errors):array
    {
        $n=count($errors);$e=array_column($errors,'error');$den=array_sum(array_map('abs',array_column($errors,'actual')));
        return ['n'=>$n,'rmse'=>$n?sqrt(array_sum(array_map(static fn($a)=>$a*$a,$e))/$n):null,'mae'=>$n?array_sum(array_map('abs',$e))/$n:null,'bias'=>$n?array_sum($e)/$n:null,'wape'=>$n&&$den>0?array_sum(array_map('abs',$e))/$den*100:null];
    }
    private static function quantile(array $values,float $p):?float
    {
        if(!$values)return null;sort($values,SORT_NUMERIC);$at=(count($values)-1)*$p;$i=(int)floor($at);return $values[$i]+($at-$i)*($values[min($i+1,count($values)-1)]-$values[$i]);
    }
    public static function goalComparison(array $advanced,array $scenarios):array
    {
        $key=$advanced['recommended']??null;$model=$key!==null?($advanced['models'][$key]??null):null;
        $valid=$model!==null&&($model['available']??false)&&$model['annual']!==null&&$model['growth_pct']!==null;
        $reference=$valid?['key'=>$key,'label'=>$model['label'],'annual'=>$model['annual'],'growth_pct'=>$model['growth_pct'],'criterion'=>'Menor RMSE del total de doce meses en pruebas comunes']:null;
        $rows=[];foreach($scenarios as$row){unset($row['gap_to_trend']);$row['gap_to_reference']=$valid&&$row['annual']!==null?round($row['annual']-$model['annual'],2):null;$row['gap_pct_points']=$valid?$row['pct']-$model['growth_pct']:null;$rows[]=$row;}
        return ['reference'=>$reference,'rows'=>$rows];
    }
    private static function core(array $records,int $baseYear):array
    {
        $rows=[];foreach($records as$date=>$r)$rows[]=$r+['date'=>$date];
        // Trailing estimates are never fitted: project across their calendar position instead.
        while($rows&&($rows[count($rows)-1]['value']===null||$rows[count($rows)-1]['kind']!=='real'))array_pop($rows);
        $history=self::suffix($rows);$n=count($history);$last=$history?end($history)['date']:null;$startH=$last===null?null:self::serial(($baseYear+1).'-01')-self::serial($last);
        $models=[];$train=array_slice($history,-BillingAdvancedModelService::WINDOW);
        foreach(BillingAdvancedModelService::LABELS as$key=>$label){
            $model=['label'=>$label,'available'=>false,'reason'=>'','months'=>array_fill(1,12,null),'annual'=>null,'trace'=>null,'sensitivity_annual'=>null,'monthly_errors'=>[],'annual_tests'=>[]];
            try{
                if($startH===null||$startH<1||$startH>13)throw new \RuntimeException('Falta un corte real reciente para proyectar el año siguiente.');
                $fit=BillingAdvancedModelService::fit($train,$key);$model['trace']=BillingAdvancedModelService::trace($fit);
                if($key==='sarima'){$model['walkthrough']=BillingAdvancedModelService::sarimaWalkthrough($fit,$train,$startH+11);$model['conditional_components']=BillingSarimaUncertaintyService::components($fit,$startH);if(array_filter($model['walkthrough']['steps'],static fn($s)=>$s['raw_forecast']<0)){$model['conditional_components']['annual_sd']=null;$model['conditional_components']['status']='projection_truncated';}}
                for($m=1;$m<=12;$m++)$model['months'][$m]=BillingAdvancedModelService::predict($fit,$startH+$m-1,$m);
                $model['annual']=round(array_sum($model['months']),2);$model['available']=true;
                try{$all=BillingAdvancedModelService::fit($history,$key);$values=[];for($m=1;$m<=12;$m++)$values[]=BillingAdvancedModelService::predict($all,$startH+$m-1,$m);$model['sensitivity_annual']=round(array_sum($values),2);}catch(\RuntimeException $e){/* Sensitivity is informational, never a substitute for the main fit. */}
            }catch(\RuntimeException $e){$model['reason']=$e->getMessage();}
            $models[$key]=$model;
        }
        $active=array_keys(array_filter($models,static fn($m)=>$m['available']));$commonAnnual=[];$commonMonthly=[];$benchmarkErrors=[];$benchmarkMonthly=[];
        for($origin=BillingAdvancedModelService::MIN_TRAIN;$origin<$n;$origin++){
            $before=array_slice($history,0,$origin);$sample=array_slice($before,-BillingAdvancedModelService::WINDOW);$fits=[];$predictions=[];
            foreach($active as$key){try{$fits[$key]=BillingAdvancedModelService::fit($sample,$key);$predictions[$key]=BillingAdvancedModelService::predict($fits[$key],1,(int)substr($history[$origin]['date'],5));}catch(\RuntimeException $e){$fits=[];break;}}
            if(!$fits)continue;
            if($origin>=$n-12&&empty($history[$origin]['budget_adjusted'])){$commonMonthly[]=$history[$origin]['date'];foreach($active as$key)$models[$key]['monthly_errors'][]=['date'=>$history[$origin]['date'],'actual'=>$history[$origin]['value'],'prediction'=>$predictions[$key],'error'=>$history[$origin]['value']-$predictions[$key]];$benchmarkMonthly[]=['actual'=>$history[$origin]['value'],'error'=>$history[$origin]['value']-$history[$origin-12]['value']];}
            if($startH===null||$origin+$startH+10>=$n)continue;
            if(array_filter(array_slice($history,$origin+$startH-1,12),static fn($r)=>!empty($r['budget_adjusted'])))continue; // No evaluar contra un objetivo sustituido por el analista.
            $tests=[];$valid=true;
            foreach($active as$key){$detail=[];try{for($m=0;$m<12;$m++){$h=$startH+$m;$target=$history[$origin+$h-1];$pred=BillingAdvancedModelService::predict($fits[$key],$h,(int)substr($target['date'],5));$detail[]=['date'=>$target['date'],'actual'=>$target['value'],'prediction'=>$pred,'error'=>$target['value']-$pred,'horizon'=>$h];}}catch(\RuntimeException $e){$valid=false;break;}
                $actual=array_sum(array_column($detail,'actual'));$pred=array_sum(array_column($detail,'prediction'));$tests[$key]=['origin'=>end($before)['date'],'start'=>$detail[0]['date'],'end'=>$detail[11]['date'],'train_start'=>$sample[0]['date'],'train_end'=>end($sample)['date'],'actual'=>$actual,'prediction'=>$pred,'error'=>$actual-$pred,'months'=>$detail];
                if($key==='sarima')$tests[$key]['conditional_sd']=BillingSarimaUncertaintyService::components($fits[$key],$startH)['annual_sd'];
            }
            if($valid){$commonAnnual[]=$tests[$active[0]]['start'];foreach($active as$key)$models[$key]['annual_tests'][]=$tests[$key];$control=0.;for($m=0;$m<12;$m++)$control+=$history[$origin-12+(($startH+$m-1)%12)]['value'];$actual=$tests[$active[0]]['actual'];$benchmarkErrors[]=['actual'=>$actual,'prediction'=>$control,'error'=>$actual-$control];}
        }
        $nonoverlap=0;$end=-1;foreach($commonAnnual as$start){$s=self::serial($start);if($s>$end){$nonoverlap++;$end=$s+11;}}
        foreach($models as&$model){$model['monthly_metrics']=self::metrics($model['monthly_errors']);$model['annual_metrics']=self::metrics($model['annual_tests']);}unset($model);
        $benchmarkMonths=array_fill(1,12,null);if($n>=12&&$startH!==null&&$startH>0&&$startH<=13){$cycle=array_slice($history,-12);for($m=1;$m<=12;$m++)$benchmarkMonths[$m]=$cycle[($startH+$m-2)%12]['value'];}
        return ['models'=>$models,'benchmark'=>['label'=>'Mismo mes del último ciclo real · Seasonal Naïve','months'=>$benchmarkMonths,'annual'=>in_array(null,$benchmarkMonths,true)?null:array_sum($benchmarkMonths),'annual_metrics'=>self::metrics($benchmarkErrors),'monthly_metrics'=>self::metrics($benchmarkMonthly)],'last_real'=>$last,'train_start'=>$train[0]['date']??null,'train_end'=>$last,'train_n'=>count($train),'history_n'=>$n,'start_horizon'=>$startH,'annual_origins'=>$commonAnnual,'monthly_origins'=>$commonMonthly,'nonoverlapping_annual_windows'=>$nonoverlap,'recommended'=>null];
    }
    public static function calculate(array $plan,array $calculation):array
    {
        if(($plan['basis']??'billing')!=='billing')return ['models'=>[],'recommended'=>null,'reason'=>'Este análisis se aplica a facturación mensual, no a saldos.'];
        $records=array_replace(BillingForecastService::defaults($plan['base_year'])['records'],BillingBudgetAdjustmentService::records($plan));$hash=hash('sha256',json_encode([$records,$plan['base_year'],hash_file('sha256',__FILE__),hash_file('sha256',__DIR__.'/BillingAdvancedModelService.php'),hash_file('sha256',__DIR__.'/BillingSarimaUncertaintyService.php')]));
        if(!isset(self::$cache[$hash])){if(count(self::$cache)>11)self::$cache=[];self::$cache[$hash]=(new ForecastCalculationCache())->remember($hash,static fn()=>self::core($records,$plan['base_year']),(bool)($plan['defer_busy_forecast']??false));}
        $out=self::$cache[$hash];$base=$calculation['base_total'];$target=isset($calculation['commercial_budget'])?$calculation['selected']['annual']:$calculation['models']['analyst']['annual'];$inflation=$calculation['target_inflation']['pct'];$best=INF;
        foreach($out['models']as$key=>&$m){
            $m['growth_pct']=$m['annual']!==null&&$base!==null&&$base>0?($m['annual']/$base-1)*100:null;
            $m['real_growth_pct']=BillingInflationService::realGrowth($m['growth_pct'],$inflation);$m['signal']=BillingGrowthSignalService::classify($m['real_growth_pct']);
            $m['gap_to_analyst']=$target!==null&&$m['annual']!==null?$target-$m['annual']:null;$m['gap_to_analyst_pp']=$m['growth_pct']===null?null:$plan['growth_pct']-$m['growth_pct'];
            $m['annual_delta']=$m['annual']!==null&&$base!==null?$m['annual']-$base:null;
            $m['scenarios']=[];$totals=[];$success=0;
            if($m['available'])foreach($m['annual_tests']as$test){$total=0.;foreach($test['months']as$i=>$row)$total+=max(0.,$m['months'][$i+1]+$row['error']);$total=round($total,2);$totals[]=$total;$hit=$target!==null&&$total>=$target;if($hit)$success++;$m['scenarios'][]=['origin'=>$test['origin'],'annual'=>$total,'meets_target'=>$target===null?null:$hit];}
            $count=count($totals);$m['probability']=['status'=>$count>=6&&$target!==null?'exploratory':'insufficient','pct'=>$count>=6&&$target!==null?100*$success/$count:null,'successes'=>$success,'n'=>$count,'p10'=>self::quantile($totals,.1),'median'=>self::quantile($totals,.5),'p90'=>self::quantile($totals,.9),'target'=>$target];
            if($key==='sarima'&&$m['available']){
                $m['conditional_probability']=BillingSarimaUncertaintyService::evaluate($m['conditional_components'],$m['annual'],$target,$m['annual_metrics']['bias']);$coverage=['n'=>0,'inside80'=>0,'inside95'=>0];
                foreach($m['annual_tests']as$t)if(($t['conditional_sd']??null)!==null){$coverage['n']++;if(abs($t['error'])<=1.281551565545*$t['conditional_sd'])$coverage['inside80']++;if(abs($t['error'])<=1.95996398454*$t['conditional_sd'])$coverage['inside95']++;}
                $m['conditional_probability']['coverage']=$coverage;
            }
            if($m['available']&&$m['annual_metrics']['n']>=6&&$m['annual_metrics']['rmse']<$best){$out['recommended']=$key;$best=$m['annual_metrics']['rmse'];}
        }unset($m);
        $out['goal_comparison']=self::goalComparison($out,$calculation['scenarios']);
        $out['target']=$target;$out['target_growth_pct']=isset($calculation['commercial_budget'])?$calculation['selected']['growth_pct']:(float)$plan['growth_pct'];$out['target_year']=$plan['base_year']+1;$out['base_total']=$base;$out['base_estimated_months']=$calculation['base_estimated_months'];$out['inflation_pct']=$inflation;$out['schema']=1;
        return $out;
    }
}
