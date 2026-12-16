<?php
declare(strict_types=1);
namespace App\Services;

final class BusinessMovementForecastService
{
    public const FLOWS=['entries'=>'Ocupaciones','exits'=>'Desocupaciones'];
    public static function defaults(int $year):array
    {
        $flows=[];foreach(self::FLOWS as$key=>$label)$flows[$key]=['mode'=>'growth','value'=>0.,'selected'=>'analyst'];
        return ['base_year'=>$year,'history'=>null,'flows'=>$flows,'planning_mode'=>'occupations','capture'=>BusinessCaptureValueService::defaults(),'observations'=>''];
    }
    public static function validate(array $raw,int $year):array
    {
        $out=self::defaults($year);$out['history']=$raw['history']??null;
        if(!is_array($out['history'])||($out['history']['base_year']??null)!==$year)throw new \InvalidArgumentException('Actualiza y guarda primero los históricos del período.');
        foreach(self::FLOWS as$key=>$label){$row=$raw['flows'][$key]??[];$mode=$row['mode']??'';$selected=$row['selected']??'';$v=$row['value']??null;
            if(!in_array($mode,['growth','count','canon'],true)||!is_string($selected)||!in_array($selected,['analyst',...array_keys(BillingAdvancedModelService::LABELS)],true)||!is_numeric($v)||!is_finite((float)$v)||(float)$v<($mode==='growth'?-100:0)||(float)$v>($mode==='canon'?1e13:1e6))throw new \InvalidArgumentException('Meta inválida de '.$label.'.');
            if($mode==='count'&&floor((float)$v)!=(float)$v)throw new \InvalidArgumentException('La meta anual de contratos debe ser un número entero.');
            $out['flows'][$key]=['mode'=>$mode,'value'=>(float)$v,'selected'=>$selected];
        }
        $mode=$raw['planning_mode']??'manual';if(!is_string($mode)||!isset(BusinessCommercialGapService::MODES[$mode]))throw new \InvalidArgumentException('Modo del plan comercial inválido.');$out['planning_mode']=$mode;
        $out['occupation_exits_snapshot']=$raw['occupation_exits_snapshot']??null;
        $out['capture']=BusinessCaptureValueService::validate($raw['capture']??BusinessCaptureValueService::defaults(),$mode==='auto_value');
        $notes=$raw['observations']??'';if(!is_string($notes)||mb_strlen($notes)>6000)throw new \InvalidArgumentException('Observaciones inválidas.');$out['observations']=trim($notes);
        if(isset($raw['approved_schedule']))$out['approved_schedule']=BusinessApprovedScheduleService::validate($raw['approved_schedule'],$year);
        return$out;
    }
    private static function series(array $history,int $year,string $metric,float $factor,array $inflation):array
    {
        $p=BillingForecastService::defaults($year);$p['close_mode']='manual';$p['selected']='analyst';$p['inflation']=$inflation;$base=[];$actual=[];
        foreach($history['years']as$y=>$annual)foreach($annual['months']as$m=>$row){$date=sprintf('%04d-%02d',$y,$m);if(!isset($p['records'][$date]))continue;$actual[$date]=$row;
            if($row['kind']==='real')$p['records'][$date]=['value'=>$row[$metric]*$factor,'kind'=>'real','notes'=>'API · mes completo'];
        }
        $completed=[];foreach($p['records']as$date=>$row)if($row['value']!==null)$completed[]=$row['value'];
        for($m=1;$m<=12;$m++){$date=sprintf('%04d-%02d',$year,$m);$row=$p['records'][$date];
            if($row['value']===null){$prior=$p['records'][sprintf('%04d-%02d',$year-1,$m)]['value']??null;$estimate=$prior??($completed?array_sum(array_slice($completed,-12))/min(12,count($completed)):null);
                if($estimate!==null){$estimate=max($estimate,($actual[$date][$metric]??0)*$factor);$p['records'][$date]=['value'=>$estimate,'kind'=>'estimate','notes'=>'Referencia provisional de cierre: mismo mes del año anterior, o promedio reciente si falta; nunca menor al acumulado observado.'];}}
        }
        $calc=BillingForecastService::calculate($p);$advanced=BillingAdvancedForecastService::calculate($p,$calc);
        $profile=BillingSeasonalityService::profile($p['records'],$year,'real_only');
        return ['advanced'=>$advanced,'base'=>$calc['base_total']===null?null:$calc['base_total']/$factor,'estimated'=>$calc['base_estimated_months'],'profile'=>$profile,'factor'=>$factor];
    }
    private static function allocation(?float $total,array $weights,bool $whole):array
    {
        if($total!==null&&$total==0.)return array_fill(1,12,$whole?0:0.);
        if($total===null||count($weights)!==12)return array_fill(1,12,null);
        if(!$whole)return BillingSeasonalityService::allocate($total,$weights);
        $values=BillingSeasonalityService::allocate(round($total)/100,$weights);return array_map(static fn($n)=>(int)round($n*100),$values);
    }
    public static function calculate(array $plan,array $inflation,array $billing=[]):array
    {
        $year=$plan['base_year'];$history=$plan['history'];$out=['base_year'=>$year,'target_year'=>$year+1,'flows'=>[],'yearly'=>[],'billing'=>$billing,'inflation_pct'=>$inflation[$year+1]['pct']??null];
        foreach($history['years']as$y=>$annual){$s=$annual['summary'];$out['yearly'][$y]=['year'=>(int)$y,'cutoff'=>$annual['cutoff'],'complete'=>count(array_filter($annual['months'],static fn($r)=>$r['kind']==='real'))===12,'entries'=>$s['ocupaciones']['cantidad'],'exits'=>$s['desocupaciones']['cantidad'],'net'=>$s['balance'],'entries_canon'=>$s['ocupaciones']['canon'],'exits_canon'=>$s['desocupaciones']['canon'],'net_canon'=>$s['canon_neto']];}
        $adjustment=BusinessEntryAdjustmentService::apply($history);$out['entry_adjustment']=$adjustment['audit'];$modelHistory=$adjustment['history'];
        foreach(self::FLOWS as$key=>$label){
            // Los contratos se amplifican antes del ajuste para conservar estabilidad en los motores monetarios existentes.
            $flowHistory=$key==='entries'?$modelHistory:$history;
            $counts=self::series($flowHistory,$year,$key.'_count',1e6,$inflation);$canons=self::series($flowHistory,$year,$key.'_canon',1.,$inflation);$cfg=$plan['flows'][$key];
            $average=$counts['base']!==null&&$counts['base']>0&&$canons['base']!==null?$canons['base']/$counts['base']:null;
            $targetCount=$targetCanon=null;
            if($cfg['mode']==='growth'){$targetCount=$counts['base']===null?null:max(0.,round($counts['base']*(1+$cfg['value']/100)));$targetCanon=$canons['base']===null?null:round($canons['base']*(1+$cfg['value']/100),2);}
            elseif($cfg['mode']==='count'){$targetCount=$cfg['value'];$targetCanon=$targetCount===0.?0.:($average===null?null:round($targetCount*$average,2));}
            else{$targetCanon=$cfg['value'];$targetCount=$targetCanon===0.?0.:($average===null?null:round($targetCanon/$average));}
            $models=[];$best=null;$bestError=INF;
            foreach(BillingAdvancedModelService::LABELS as$modelKey=>$modelLabel){$c=$counts['advanced']['models'][$modelKey];$v=$canons['advanced']['models'][$modelKey];$available=$c['available']&&$v['available'];
                $n=$c['annual_metrics']['n'];$rmse=$c['annual_metrics']['rmse']===null?null:$c['annual_metrics']['rmse']/1e6;
                $row=['label'=>$modelLabel,'available'=>$available,'reason'=>implode(' ',array_unique(array_filter([$c['reason'],$v['reason']]))),'count'=>$available?round($c['annual']/1e6):null,'canon'=>$available?$v['annual']:null,'rmse_count'=>$rmse,'rmse_count_month'=>$c['monthly_metrics']['rmse']===null?null:$c['monthly_metrics']['rmse']/1e6,'rmse_canon'=>$v['annual_metrics']['rmse'],'tests'=>$n,'nominal_growth'=>$v['growth_pct'],'real_growth'=>$v['real_growth_pct'],'gap_count'=>$available&&$targetCount!==null?$targetCount-round($c['annual']/1e6):null,'gap_canon'=>$available&&$targetCanon!==null?$targetCanon-$v['annual']:null,'trace_count'=>$c['trace'],'trace_canon'=>$v['trace'],'errors'=>array_map(static fn($e)=>['date'=>$e['date'],'actual'=>$e['actual']/1e6,'prediction'=>$e['prediction']/1e6,'error'=>$e['error']/1e6],$c['monthly_errors'])];
                $row['risk_months_count']=array_map(static fn($v)=>$v===null?null:$v/1e6,$c['months']);$row['risk_months_canon']=$v['months'];$row['risk_cases']=[];
                $valueTests=array_column($v['annual_tests'],null,'origin');foreach($c['annual_tests']as$test){$paired=$valueTests[$test['origin']]??null;if(!$paired||$paired['start']!==$test['start']||$paired['end']!==$test['end'])continue;$row['risk_cases'][]=['origin'=>$test['origin'],'start'=>$test['start'],'end'=>$test['end'],'count_errors'=>array_map(static fn($r)=>$r['error']/1e6,$test['months']),'canon_errors'=>array_column($paired['months'],'error')];}
                $row['risk_nonoverlap']=$counts['advanced']['nonoverlapping_annual_windows'];
                if(isset($c['walkthrough']))$row['walkthrough']=array_map(static fn($step)=>['date'=>$step['date'],'same_month_previous_year'=>$step['previous_year_value']/1e6,'predicted_change'=>$step['predicted_change']/1e6,'forecast'=>$step['forecast']/1e6],array_slice($c['walkthrough']['steps'],-12));
                $row['months_count']=self::allocation($row['count'],$counts['profile']['weights'],true);$row['months_canon']=self::allocation($row['canon'],$canons['profile']['weights'],false);
                if($available&&$n>=6&&$rmse!==null&&$rmse<$bestError){$best=$modelKey;$bestError=$rmse;}$models[$modelKey]=$row;
            }
            $nominal=$targetCanon!==null&&$canons['base']>0?($targetCanon/$canons['base']-1)*100:null;
            $analyst=['label'=>'Meta del analista','available'=>$targetCount!==null&&$targetCanon!==null,'count'=>$targetCount,'canon'=>$targetCanon,'nominal_growth'=>$nominal,'real_growth'=>BillingInflationService::realGrowth($nominal,$out['inflation_pct']),'months_count'=>self::allocation($targetCount,$counts['profile']['weights'],true),'months_canon'=>self::allocation($targetCanon,$canons['profile']['weights'],false)];
            $selected=$cfg['selected']==='analyst'?$analyst:$models[$cfg['selected']];
            $out['flows'][$key]=['label'=>$label,'base_count'=>$counts['base'],'base_canon'=>$canons['base'],'reference_average_canon'=>$average,'estimated_base_months'=>max($counts['estimated'],$canons['estimated']),'last_real'=>$counts['advanced']['last_real'],'models'=>$models,'recommended'=>$best,'analyst'=>$analyst,'selected'=>$selected,'seasonality'=>$counts['profile'],'canon_seasonality'=>$canons['profile']];
        }
        if(($plan['planning_mode']??'')==='occupations'&&is_array($plan['occupation_exits_snapshot']??null))$out['flows']['exits']['selected']=$plan['occupation_exits_snapshot'];
        $out=BusinessApprovedScheduleService::apply($out,$plan,$billing);
        $out['bridge']=BusinessCommercialGapService::calculate($out,$billing,$plan['planning_mode']??'manual',$plan['capture']??[]);
        $out['occupation_scenarios']=BusinessOccupationScenarioService::calculate($plan['capture']['scenarios']??[],$billing);
        if(($plan['planning_mode']??'manual')!=='manual'&&$out['bridge']['available'])foreach(self::FLOWS as$key=>$label)$out['flows'][$key]['selected']=$out['bridge']['selected'][$key];
        $selected=[];$forecast=[];
        foreach(self::FLOWS as$key=>$label){$flow=$out['flows'][$key];$selected[$key]=$flow['selected'];$forecast[$key]=$flow['recommended']===null?null:$flow['models'][$flow['recommended']];}
        $rates=$modelHistory['years'][$year]['rates']??[];
        $out['selected_impact']=self::impact($selected,$rates);$out['forecast_impact']=self::impact($forecast,$rates);
        $out['selected_net_count']=($selected['entries']['count']??null)===null||($selected['exits']['count']??null)===null?null:$selected['entries']['count']-$selected['exits']['count'];
        $out['rates']=$rates;return$out;
    }
    private static function impact(array $flows,array $rates):array
    {
        $months=[];$rent=0.;$own=0.;$complete=true;$ownComplete=true;
        for($m=1;$m<=12;$m++){$entry=$flows['entries']['months_canon'][$m]??null;$exit=$flows['exits']['months_canon'][$m]??null;$h=12-$m+.5;
            if($entry===null||$exit===null){$complete=false;$months[$m]=['rent'=>null,'own'=>null];continue;}
            $r=round(($entry-$exit)*$h,2);$rent+=$r;$a=$rates['entries']['commission_pct']??null;$b=$rates['exits']['commission_pct']??null;$rights=$rates['entries']['rights_pct']??null;
            $commission=$a===null||$b===null||$rights===null?null:round(($entry*$a/100-$exit*$b/100)*$h+$entry*$rights/100,2);
            if($commission===null)$ownComplete=false;else$own+=$commission;$months[$m]=['rent'=>$r,'own'=>$commission];
        }
        return ['months'=>$months,'rent_annual'=>$complete?round($rent,2):null,'own_annual'=>$complete&&$ownComplete?round($own,2):null,'assumption'=>'Escenario de referencia: movimientos a mitad de mes, sin días de gracia, permanencia hasta diciembre y sin nuevos aumentos. No es facturación ni recaudo real.'];
    }
}
