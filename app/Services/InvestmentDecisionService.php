<?php
declare(strict_types=1);
namespace App\Services;
final class InvestmentDecisionService
{
    public static function compare(array $config,array $calculation):array
    {
        $rows=[];$capital=$config['decision']['capital'];$days=$config['decision']['days'];
        foreach($config['instruments']as$r){$c=$calculation['instruments'][$r['id']];$rate=$r['method']==='variable'?($r['variable_rates'][1]??null):$r['rate_pct'];if($rate!==null&&$r['method']==='rate')$rate=match($r['rate_unit']){'monthly'=>100*(pow(1+$rate/100,12)-1),'namv'=>100*(pow(1+$rate/1200,12)-1),default=>$rate};if($r['method']==='statement')$rate=null;if($r['method']==='certificate'&&$r['capital']>0&&$r['start']&&$r['maturity']&&$r['certified_interest']!==null){$term=(new \DateTimeImmutable($r['start']))->diff(new \DateTimeImmutable($r['maturity']))->days;$rate=100*(pow(1+$r['certified_interest']/$r['capital'],365/$term)-1);}
            $scenario=$rate===null||$capital===null?null:round($capital*(pow(1+$rate/100,$days/365)-1),2);$cost=$r['fee_included']?0.:($r['fee_monthly']===null?null:round($r['fee_monthly']*12*$days/365,2));
            $referenceKind=$r['type']==='fiducia'?($r['fee_included']?'Rentabilidad neta de comisión · variable / estimada':'Verificar si la tasa es neta de comisión'):($r['certainty']==='contract'?'Tasa contractual del título vigente':'Referencia estimada');
            $rows[]=['id'=>$r['id'],'entity'=>$r['entity'],'reference'=>$r['reference'],'rate'=>$rate,'scenario_income'=>$scenario,'scenario_fees'=>$cost,'scenario_net'=>$scenario===null||$cost===null?null:round($scenario-$cost,2),'income'=>in_array(null,$c['gross'],true)?null:round(array_sum($c['gross']),2),'cash'=>in_array(null,$c['cash'],true)?null:round(array_sum($c['cash']),2),'fees'=>in_array(null,$c['fees'],true)?null:round(array_sum($c['fees']),2),'embedded'=>$r['fee_included'],'fee_ea'=>$r['fund_fee_ea'],'accumulates'=>$r['accumulate'],'event'=>$c['event'],'days'=>$c['days'],'certainty'=>$r['certainty'],'liquidity'=>$r['liquidity_notes'],'risk'=>$r['risk_notes'],'action'=>$r['decision_action'],'claim'=>$r['claim_state']];
            $last=array_key_last($rows);$rows[$last]['registered_capital']=$r['capital'];$rows[$last]['capital_date']=$r['accumulate']?$r['balance_date']:$r['start'];$rows[$last]['reference_kind']=$referenceKind;$rows[$last]['rate_source']=$r['rate_source'];$rows[$last]['maturity']=$r['maturity'];$rows[$last]['payment_mode']=$r['frequency']==='maturity'?'Intereses al vencimiento; reinversión por decidir':'Intereses pagados; reinversión no automática';
        }return ['capital'=>$capital,'days'=>$days,'rows'=>$rows];
    }
    public static function reconcile(array $config,array $source,string $lastClosed):array
    {
        $rows=[];$year=$config['year'];$count=0;
        for($m=1;$m<=12;$m++){$date=sprintf('%04d-%02d',$year,$m);$closed=$date<=$lastClosed;$pyg=$closed?($source[$year][$m]['42100503']['value']??null):null;$feePyg=$closed?($source[$year][$m]['53051505']['value']??null):null;$income=$expense=0.;$has=$hasFee=count($config['instruments'])>0;
            foreach($config['instruments']as$r){$a=$r['actuals'][$m];if($a['income']===null)$has=false;else$income+=$a['income'];if($a['fee_expense']===null)$hasFee=false;else$expense+=$a['fee_expense'];}
            $allocated=$closed&&$has?round($income,2):null;$allocatedFee=$closed&&$hasFee?round($expense,2):null;$difference=$pyg===null||$allocated===null?null:round($pyg-$allocated,2);$feeDifference=$feePyg===null||$allocatedFee===null?null:round($feePyg-$allocatedFee,2);if($pyg!==null)$count++;
            $rows[$m]=['closed'=>$closed,'pyg'=>$pyg,'allocated'=>$allocated,'difference'=>$difference,'pyg_fee'=>$feePyg,'allocated_fee'=>$allocatedFee,'fee_difference'=>$feeDifference,'status'=>!$closed?'Mes abierto / futuro':($difference===null?'Pendiente de P&G o detalle':(abs($difference)<=.01?'Conciliado':'Revisar diferencia'))];
        }return ['months'=>$rows,'known_months'=>$count,'cutoff'=>$lastClosed];
    }
}
