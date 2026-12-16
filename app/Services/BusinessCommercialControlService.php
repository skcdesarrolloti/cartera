<?php
declare(strict_types=1);
namespace App\Services;

/** Three contexts, one financial benchmark. Operating flows are never added twice. */
final class BusinessCommercialControlService
{
    public static function deviation(array $reference,array $normalEntries,array $normalExits,array $entries,array $exits):array
    {
        $rows=[];$entryCarry=$exitCarry=0.;$complete=true;$entryTotal=$exitTotal=0.;
        for($m=1;$m<=12;$m++){
            foreach([$reference,$normalEntries,$normalExits,$entries,$exits]as$values)if(!isset($values[$m])||!is_numeric($values[$m]))$complete=false;
            if(!$complete){$rows[$m]=['entries_effect'=>null,'exits_effect'=>null,'explained'=>null];continue;}
            $en=$entries[$m]-$normalEntries[$m];$ex=$normalExits[$m]-$exits[$m];
            $entryEffect=round($entryCarry+$en/2,2);$exitEffect=round($exitCarry+$ex/2,2);$entryCarry+=$en;$exitCarry+=$ex;
            $rows[$m]=['entries_effect'=>$entryEffect,'exits_effect'=>$exitEffect,'explained'=>round($reference[$m]+$entryEffect+$exitEffect,2)];$entryTotal+=$entryEffect;$exitTotal+=$exitEffect;
        }
        return ['months'=>$rows,'entries_effect'=>$complete?round($entryTotal,2):null,'exits_effect'=>$complete?round($exitTotal,2):null,'explained'=>$complete?round(array_sum($reference)+$entryTotal+$exitTotal,2):null];
    }
    public static function build(array $calculation,array $billing,int $movementVersion):array
    {
        $out=['available'=>false,'reason'=>'Faltan las referencias financieras o modelos operativos comparables.'];
        if(isset($calculation['approved_schedule'])&&!$calculation['approved_schedule']['applied'])return ['available'=>false,'reason'=>$calculation['approved_schedule']['notes']];
        $flows=$calculation['flows']??[];$normal=[];
        foreach(['entries','exits']as$key){$f=$flows[$key]??[];$best=$f['recommended']??null;$normal[$key]=$best===null?null:($f['models'][$best]??null);if(!$normal[$key]||!($normal[$key]['available']??false))return $out;}
        $entry=$flows['entries']['selected'];$exit=$normal['exits'];
        foreach([$entry,$exit,$normal['entries']]as$model){foreach(['months_count','months_canon']as$metric){if(count($model[$metric]??[])!==12||in_array(null,$model[$metric],true))return $out;}if(abs(array_sum($model['months_count'])-$model['count'])>.01||abs(array_sum($model['months_canon'])-$model['canon'])>.02)return $out;}
        foreach(['reference','target']as$kind)if(!is_numeric($billing[$kind]??null)||count($billing[$kind.'_months']??[])!==12||in_array(null,$billing[$kind.'_months'],true)||abs(array_sum($billing[$kind.'_months'])-$billing[$kind])>.02)return $out;
        $bridge=self::deviation($billing['reference_months'],$normal['entries']['months_canon'],$normal['exits']['months_canon'],$entry['months_canon'],$exit['months_canon']);
        $months=[];$exposure=0.;for($m=1;$m<=12;$m++){$loss=round($exit['months_canon'][$m]*(12-$m+.5),2);$exposure+=$loss;$months[$m]=['billing_reference'=>$billing['reference_months'][$m],'billing_target'=>$billing['target_months'][$m],'normal_entries_count'=>$normal['entries']['months_count'][$m],'entries_count'=>$entry['months_count'][$m],'entries_canon'=>$entry['months_canon'][$m],'exits_count'=>$exit['months_count'][$m],'exits_canon'=>$exit['months_canon'][$m],'exits_exposure'=>$loss]+$bridge['months'][$m];$months[$m]['remaining']=round($billing['target_months'][$m]-$bridge['months'][$m]['explained'],2);}
        return ['available'=>true,'reason'=>'','year'=>$calculation['target_year'],'movement_version'=>$movementVersion,'billing_version'=>$billing['version'],'billing_reference'=>$billing['reference'],'billing_target'=>$billing['target'],'billing_model'=>$billing['reference_label'],'gap'=>round($billing['target']-$billing['reference'],2),
            'entries'=>['count'=>$entry['count'],'canon'=>$entry['canon'],'normal_count'=>$normal['entries']['count'],'normal_canon'=>$normal['entries']['canon'],'model'=>$normal['entries']['label'],'additional_count'=>$entry['count']-$normal['entries']['count']],
            'exits'=>['count'=>$exit['count'],'canon'=>$exit['canon'],'model'=>$exit['label'],'rmse_count'=>$exit['rmse_count'],'rmse_canon'=>$exit['rmse_canon'],'tests'=>$exit['tests'],'annual_exposure'=>round($exposure,2)],
            'entries_effect'=>$bridge['entries_effect'],'exits_effect'=>$bridge['exits_effect'],'explained'=>$bridge['explained'],'remaining'=>round($billing['target']-$bridge['explained'],2),'months'=>$months];
    }
}
