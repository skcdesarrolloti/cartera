<?php
declare(strict_types=1);
namespace App\Services;

/** An incremental commercial scenario reconciled to the saved billing forecast. */
final class BusinessCommercialGapService
{
    public const MODES=[
        'occupations'=>'Ocupaciones: pronóstico normal + esfuerzo adicional',
        'auto_value'=>'Calcular captación total por valor de cánones',
        'auto_entries'=>'Calcular ocupaciones adicionales para cubrir la brecha',
        'auto_retention'=>'Calcular desocupaciones que debemos evitar',
        'auto_price'=>'Calcular incremento adicional equivalente de cánones',
        'manual'=>'Usar metas manuales del analista',
    ];

    private static function counts(int $total,array $weights):array
    {
        // Cumulative rounding preserves whole contracts and a monotone annual contribution.
        $out=[];$used=0;$cumulative=0.;$sum=array_sum($weights);
        for($m=1;$m<=12;$m++){$cumulative+=($weights[$m]??0)/$sum;$next=$m===12?$total:(int)floor($total*$cumulative+1e-9);$out[$m]=$next-$used;$used=$next;}
        return$out;
    }
    private static function cohort(array $counts,float|array $canon):array
    {
        $monthly=[];$active=0.;$canons=[];
        foreach($counts as$m=>$count){$value=round($count*(is_array($canon)?$canon[$m]:$canon),2);$canons[$m]=$value;$monthly[$m]=round($active+$value/2,2);$active+=$value;}
        return ['counts'=>$counts,'canons'=>$canons,'monthly'=>$monthly,'annual'=>round(array_sum($monthly),2),'count'=>array_sum($counts)];
    }
    private static function required(float $gap,array $model,bool $retention):array
    {
        if($gap<=0)return ['available'=>true,'unit_canon'=>null,'available_months'=>0]+self::cohort(array_fill(1,12,0),0.);
        $count=(int)$model['count'];$canon=$count>0?$model['canon']/$count:null;
        $weights=$model['months_count'];$sum=array_sum($weights);
        if($canon===null||$canon<=0||$sum<=0)return ['available'=>false,'reason'=>'Falta un canon medio positivo o una distribución mensual del modelo.'];
        $weights=array_map(static fn($n)=>$n/$sum,$weights);
        $cohortCanon=$canon;if($retention){$cohortCanon=[];foreach($model['months_count']as$m=>$n)$cohortCanon[$m]=$n>0?$model['months_canon'][$m]/$n:0.;}
        $upper=$retention?$count:1000000;
        $ceiling=self::cohort($retention?$model['months_count']:self::counts($upper,$weights),$cohortCanon);
        if($ceiling['annual']<$gap-.005)return ['available'=>false,'reason'=>$retention?'Evitar todas las salidas previstas no cubre la brecha.':'La cantidad requerida supera el límite de un millón de contratos.','maximum'=>$ceiling['annual'],'maximum_count'=>$upper];
        $lo=0;
        if($retention){
            // Different monthly canons make proportional rounding non-monotone in money.
            // Evaluate the bounded integer choices rather than assuming a monotone function.
            while($lo<$upper){$candidate=self::cohort(self::counts($lo,$weights),$cohortCanon);if($candidate['annual']>=$gap-.005)break;$lo++;}
        }else{
            $hi=$upper;while($lo<$hi){$mid=intdiv($lo+$hi,2);$candidate=self::cohort(self::counts($mid,$weights),$cohortCanon);if($candidate['annual']>=$gap-.005)$hi=$mid;else$lo=$mid+1;}
        }
        $result=self::cohort(self::counts($lo,$weights),$cohortCanon);
        // Cumulative allocation is bounded by each baseline cohort when reducing exits.
        if($retention)foreach($result['counts']as$m=>$n)if($n>$model['months_count'][$m])return ['available'=>false,'reason'=>'La distribución de retención supera las salidas previstas de un mes.'];
        return ['available'=>true,'unit_canon'=>$canon,'available_months'=>array_sum(array_map(static fn($m,$n)=>(12-$m+.5)*$n,array_keys($result['counts']),array_values($result['counts'])))/max(1,$lo)]+$result;
    }
    public static function capture(float $target,array $model,float $canon):array
    {
        $pricing=$model;$pricing['canon']=$canon*$model['count'];return self::required($target,$pricing,false);
    }
    private static function percentage(?float $value,?float $base):?float{return $value!==null&&$base!==null&&$base>0?($value/$base-1)*100:null;}

    public static function calculate(array $calculation,array $billing,string $mode,array $capture=[]):array
    {
        $out=['available'=>false,'mode'=>$mode,'reason'=>'Falta un presupuesto de facturación guardado y su modelo de referencia.'];
        if(!is_numeric($billing['target']??null)||!is_numeric($billing['reference']??null))return$out;
        $gap=round($billing['target']-$billing['reference'],2);$required=max(0.,$gap);$out+=['gap'=>$gap,'target'=>$billing['target'],'reference'=>$billing['reference'],'billing_version'=>$billing['version'],'reference_label'=>$billing['reference_label']];
        foreach(['reference','target']as$kind){$values=$billing[$kind.'_months']??[];if(count($values)!==12)return array_replace($out,['reason'=>'Faltan los doce meses de facturación para conciliar la brecha.']);for($m=1;$m<=12;$m++)if(!isset($values[$m])||!is_numeric($values[$m])||!is_finite((float)$values[$m])||$values[$m]<0)return array_replace($out,['reason'=>'Hay meses inválidos en la facturación de referencia.']);if(abs(round(array_sum($values),2)-$billing[$kind])>.011)return array_replace($out,['reason'=>'Los meses de facturación no coinciden con el total anual guardado.']);}
        $occupationOnly=$mode==='occupations';
        $models=[];foreach($occupationOnly?['entries']:['entries','exits']as$key){$flow=$calculation['flows'][$key];$best=$flow['recommended'];if($best===null)return array_replace($out,['reason'=>'No hay un modelo operativo con suficientes pruebas comparables para los movimientos analizados.']);$models[$key]=$flow['models'][$best];}
        foreach($models as$model)if(in_array(null,$model['months_count'],true)||in_array(null,$model['months_canon'],true))return array_replace($out,['reason'=>'Falta una distribución mensual completa del pronóstico operativo.']);
        $entryModel=$models['entries'];
        if($occupationOnly){
            $canon=$capture['average_canon']??2000000.;
            if(!is_numeric($canon)||!is_finite((float)$canon)||(float)$canon<=0)return array_replace($out,['reason'=>'Indica un canon mensual positivo para las ocupaciones adicionales.']);
            $weights=$calculation['flows']['entries']['seasonality']['weights']??[];
            if(count($weights)!==12||array_sum($weights)<=0)return array_replace($out,['reason'=>'Falta la estacionalidad histórica de ocupaciones para distribuir el esfuerzo adicional.']);
            $entryModel['count']=1;$entryModel['canon']=(float)$canon;$entryModel['months_count']=$weights;
        }
        $entry=self::required($required,$entryModel,false);$retention=$occupationOnly?['available'=>false,'reason'=>'Desocupaciones fuera de este análisis.']:self::required($required,$models['exits'],true);
        $pricePct=$billing['reference']>0?$required/$billing['reference']*100:null;
        $out['alternatives']=['entries'=>$entry,'retention'=>$retention,'price_pct'=>$pricePct];$out['models']=$models;
        $capture=array_replace(BusinessCaptureValueService::defaults(),$capture);
        if(!$occupationOnly){$out['capture']=BusinessCaptureValueService::calculate($required,$models['entries'],$capture);
        $out['value_scenarios']=[];foreach(['model'=>null,'two_million'=>2000000.,'seven_million'=>7000000.]as$key=>$canon)$out['value_scenarios'][$key]=BusinessCaptureValueService::calculate($required,$models['entries'],['basis'=>$canon===null?'model':'average','average_canon'=>$canon,'segments'=>[]]);}
        $selected=$models;$added=array_fill(1,12,0.);$avoided=$added;$extra=$added;$retained=$added;$price=$added;
        if($mode==='auto_value'){
            $scenario=$out['capture'];if(!$scenario['available'])return array_replace($out,['reason'=>$scenario['reason']]);
            $selected['entries']['months_count']=$scenario['counts'];$selected['entries']['months_canon']=$scenario['canons'];$extra=$scenario['monthly_additional'];foreach($scenario['counts']as$m=>$n)$added[$m]=$n-$models['entries']['months_count'][$m];
        }elseif($mode==='auto_entries'||$mode==='auto_retention'||$occupationOnly){
            $scenario=$mode!=='auto_retention'?$entry:$retention;if(!$scenario['available'])return array_replace($out,['reason'=>$scenario['reason']]);
            $key=$mode!=='auto_retention'?'entries':'exits';$sign=$key==='entries'?1:-1;
            foreach($scenario['counts']as$m=>$n){$selected[$key]['months_count'][$m]+=$sign*$n;$selected[$key]['months_canon'][$m]=round($selected[$key]['months_canon'][$m]+$sign*$scenario['canons'][$m],2);}
            if($key==='entries'){$added=$scenario['counts'];$extra=$scenario['monthly'];}else{$avoided=$scenario['counts'];$retained=$scenario['monthly'];}
        }elseif($mode==='auto_price'){
            if($pricePct===null)return array_replace($out,['reason'=>'La referencia de facturación debe ser positiva para calcular el incremento equivalente.']);
            $refMonths=$billing['reference_months']??[];if(count($refMonths)!==12||array_sum($refMonths)<=0)return array_replace($out,['reason'=>'Falta el detalle mensual de facturación para distribuir el incremento equivalente.']);
            $weights=array_map(static fn($n)=>$n/array_sum($refMonths),$refMonths);$price=BillingSeasonalityService::allocate($required,$weights);
        }else{
            foreach(['entries','exits']as$key)$selected[$key]=$calculation['flows'][$key]['selected'];
            $entryActive=$exitActive=0.;
            for($m=1;$m<=12;$m++){
                foreach(['entries','exits']as$key)if(($selected[$key]['months_canon'][$m]??null)===null||($selected[$key]['months_count'][$m]??null)===null)return array_replace($out,['reason'=>'La propuesta manual está incompleta.']);
                $entryDelta=$selected['entries']['months_canon'][$m]-$models['entries']['months_canon'][$m];$exitDelta=$models['exits']['months_canon'][$m]-$selected['exits']['months_canon'][$m];
                $added[$m]=$selected['entries']['months_count'][$m]-$models['entries']['months_count'][$m];$avoided[$m]=$models['exits']['months_count'][$m]-$selected['exits']['months_count'][$m];
                $extra[$m]=round($entryActive+$entryDelta/2,2);$retained[$m]=round($exitActive+$exitDelta/2,2);$entryActive+=$entryDelta;$exitActive+=$exitDelta;
            }
        }
        foreach(array_keys($models)as$key){$selected[$key]['count']=array_sum($selected[$key]['months_count']);$selected[$key]['canon']=round(array_sum($selected[$key]['months_canon']),2);if($mode!=='manual')$selected[$key]['label']='Meta calculada desde la brecha · '.$models[$key]['label'];$selected[$key]['nominal_growth']=self::percentage($selected[$key]['canon'],$calculation['flows'][$key]['base_canon']);$selected[$key]['real_growth']=BillingInflationService::realGrowth($selected[$key]['nominal_growth'],$calculation['inflation_pct']);}
        if($occupationOnly){$selected['exits']=$calculation['flows']['exits']['selected'];$initial=$required>0?(int)ceil($required/((float)$canon*6)):0;$initialCohort=self::cohort(self::counts($initial,$weights),(float)$canon);$out['occupations']=['canon'=>(float)$canon,'initial_count'=>$initial,'initial_contribution'=>$initialCohort['annual'],'effective_months'=>$entry['available_months'],'seasonality'=>$calculation['flows']['entries']['seasonality'],'normal_count'=>$models['entries']['count'],'normal_growth_pct'=>self::percentage($models['entries']['count'],$calculation['flows']['entries']['base_count'])];}
        $rows=[];$sum=0.;$remaining=0.;$monthlyAvailable=count($billing['reference_months']??[])===12&&count($billing['target_months']??[])===12;
        for($m=1;$m<=12;$m++){$contribution=round($extra[$m]+$retained[$m]+$price[$m],2);$sum+=$contribution;$reference=$monthlyAvailable?$billing['reference_months'][$m]:null;$target=$monthlyAvailable?$billing['target_months'][$m]:null;$balance=$target!==null?round($target-$reference-$contribution,2):null;if($balance!==null)$remaining+=$balance;$rows[$m]=['additional_entries'=>$added[$m],'avoided_exits'=>$avoided[$m],'entries_contribution'=>$extra[$m],'retention_contribution'=>$retained[$m],'price_contribution'=>$price[$m],'contribution'=>$contribution,'reference'=>$reference,'target'=>$target,'explained'=>$reference===null?null:round($reference+$contribution,2),'remaining'=>$balance,'cumulative_remaining'=>$balance===null?null:round($remaining,2)];}
        $comparison=[];foreach(array_keys($models)as$key)$comparison[$key]=['label'=>$models[$key]['label'],'baseline_count'=>$models[$key]['count'],'target_count'=>$selected[$key]['count'],'delta_count'=>$selected[$key]['count']-$models[$key]['count'],'growth_vs_model'=>self::percentage((float)$selected[$key]['count'],(float)$models[$key]['count']),'growth_vs_base'=>self::percentage((float)$selected[$key]['count'],$calculation['flows'][$key]['base_count']),'rmse_count'=>$models[$key]['rmse_count']];
        return array_replace($out,['available'=>true,'reason'=>'','selected'=>$selected,'comparison'=>$comparison,'months'=>$rows,'contribution'=>round($sum,2),'remaining'=>round($gap-$sum,2),'explained'=>round($billing['reference']+$sum,2),'covered'=>$sum>=$required-.005,'additional_entries'=>(int)array_sum($added),'avoided_exits'=>(int)array_sum($avoided)]);
    }
}
