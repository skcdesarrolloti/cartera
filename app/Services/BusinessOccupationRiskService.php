<?php
declare(strict_types=1);
namespace App\Services;

/** Paired operating sensitivity. No exits, retention or payroll mutations. */
final class BusinessOccupationRiskService
{
    public static function compare(array $calculation,array $billing,float $canon=2000000.):array
    {
        $flow=$calculation['flows']['entries']??[];$key=$flow['recommended']??null;$model=$key===null?null:($flow['models'][$key]??null);
        $base=$billing['base_total']??null;$reference=$billing['reference']??null;$cases=$model['risk_cases']??[];
        $out=['available'=>false,'reason'=>'Faltan modelo de ocupaciones, base financiera o pruebas conjuntas de cantidad y cánones.','rows'=>[]];
        if(!$model||!($model['available']??false)||$base===null||$base<=0||$reference===null||count($cases)<6||!is_finite($canon)||$canon<=0)return $out;
        $weights=$flow['seasonality']['weights']??[];if(count($weights)!==12||array_sum($weights)<=0)return $out;
        $paths=[];foreach($cases as$case){if(count($case['count_errors'])!==12||count($case['canon_errors'])!==12)continue;$count=$value=0.;for($m=1;$m<=12;$m++){$q=max(0.,$model['risk_months_count'][$m]+$case['count_errors'][$m-1]);$count+=$q;$value+=$q<=0?0.:max(0.,$model['risk_months_canon'][$m]+$case['canon_errors'][$m-1]);}$paths[]=['count'=>(int)round($count),'canon'=>round($value,2),'origin'=>$case['origin']];}
        if(count($paths)<6)return $out;
        // Resample whole paired twelve-month errors, never independent count/value draws.
        $draws=[];$state=20261214;for($i=0;$i<20000;$i++){$state=($state*16807)%2147483647;$draws[]=(int)floor(($state/2147483647)*count($paths));}
        $pricing=$model;$pricing['count']=1;$pricing['months_count']=$weights;$rows=[];
        foreach([12.,13.,14.,15.]as$pct){$target=round($base*(1+$pct/100),2);$gap=max(0.,round($target-$reference,2));$extra=BusinessCommercialGapService::capture($gap,$pricing,$canon);if(!($extra['available']??false))return array_replace($out,['reason'=>$extra['reason']]);
            $count=(int)$model['count']+$extra['count'];$value=round($model['canon']+array_sum($extra['canons']),2);$hits=['count'=>0,'canon'=>0,'both'=>0];$exact=$hits;
            $hit=static function(array $path)use($count,$value):array{$q=$path['count']>=$count;$v=$path['canon']>=$value;return ['count'=>$q,'canon'=>$v,'both'=>$q&&$v];};
            foreach($paths as$path)foreach($hit($path)as$k=>$yes)if($yes)$exact[$k]++;
            foreach($draws as$i)foreach($hit($paths[$i])as$k=>$yes)if($yes)$hits[$k]++;
            $rows[]=['growth_pct'=>$pct,'billing_target'=>$target,'gap'=>$gap,'additional'=>$extra['count'],'target_count'=>$count,'target_canon'=>$value,'growth_count'=>$flow['base_count']>0?100*($count/$flow['base_count']-1):null,'growth_canon'=>$flow['base_canon']>0?100*($value/$flow['base_canon']-1):null,'effective_months'=>$extra['available_months'],'additional_contribution'=>$extra['annual'],'percentages'=>array_map(static fn($n)=>100*$n/20000,$hits),'historical_hits'=>$exact,'months_count'=>$extra['counts'],'months_canon'=>$extra['canons']];
        }
        return ['available'=>true,'status'=>'exploratory_paired_empirical','reason'=>'','model'=>$model['label'],'model_key'=>$key,'normal_count'=>$model['count'],'normal_canon'=>$model['canon'],'base_count'=>$flow['base_count'],'base_canon'=>$flow['base_canon'],'estimated_base_months'=>$flow['estimated_base_months'],'cases'=>count($paths),'nonoverlap'=>$model['risk_nonoverlap'],'trials'=>20000,'seed'=>20261214,'additional_canon'=>$canon,'rows'=>$rows,'paths'=>$paths];
    }
}
