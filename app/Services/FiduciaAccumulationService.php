<?php
declare(strict_types=1);
namespace App\Services;
/** Open fund: changes in unit value remain invested; no fictitious coupon receipts. */
final class FiduciaAccumulationService
{
    private static function grow(?float $balance,string $from,string $until,array $r):?float
    {
        if($balance===null)return null;$a=new \DateTimeImmutable($from);$end=new \DateTimeImmutable($until);
        while($a<$end){$b=min($end,$a->modify('first day of next month'));$year=(int)$a->format('Y');$rate=$r['method']==='rate'?$r['rate_pct']:($year===$r['projection_year']?$r['variable_rates'][(int)$a->format('n')]:($year===$r['projection_year']-1?$r['historical_rates'][(int)$a->format('n')]:null));if($rate===null)return null;$balance*=pow(1+$rate/100,$a->diff($b)->days/$r['day_basis']);$a=$b;}
        return round($balance,2);
    }
    public static function calculate(array $r,int $year,string $today):array
    {
        $zero=array_fill(1,12,0.);$gross=$zero;$commissions=$zero;$balances=[];$issues=[];$jan="$year-01-01";
        $asof=(new \DateTimeImmutable($r['balance_date']))->modify('+1 day')->format('Y-m-d');
        $begin=max($jan,$r['start']??$jan,$asof);$valid=$r['entity']!==''&&$r['reference']!==''&&$r['capital']!==null&&$r['start']!==null;
        if(!$valid)$issues[]='Completa entidad, cuenta, saldo y fecha de inicio de proyección.';
        $balance=$valid?self::grow($r['capital'],$asof,$begin,$r):null;$opening=$balance;$excluded=$r['state']==='cancelled';
        for($m=1;$m<=12;$m++){$start=sprintf('%04d-%02d-01',$year,$m);$end=(new \DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');$a=max($start,$begin);$before=$balance;
            if($excluded){$gross[$m]=0.;$after=$before;}elseif($a>=$end){$gross[$m]=0.;$after=$before;}else{$after=self::grow($before,$a,$end,$r);$gross[$m]=$after===null||$before===null?null:round($after-$before,2);}
            $balances[$m]=['opening'=>$before,'gross'=>$gross[$m],'closing'=>$after];$balance=$after;
            if(($r['separate_fund_fee']??false)&&!$excluded&&$a<$end){
                $rate=$r['method']==='rate'?$r['rate_pct']:$r['variable_rates'][$m];
                if($before===null||$rate===null)$commissions[$m]=null;
                else{$daily=pow(1+$r['fund_fee_ea']/100,1/365)-1;$days=(new \DateTimeImmutable($a))->diff(new \DateTimeImmutable($end))->days;$fee=0.;for($d=0;$d<$days;$d++)$fee+=$before*pow(1+$rate/100,$d/$r['day_basis'])*$daily;$commissions[$m]=round($fee,2);}
                $gross[$m]=$gross[$m]===null||$commissions[$m]===null?null:round($gross[$m]+$commissions[$m],2);
            }
        }
        if(in_array(null,$gross,true))$issues[]='Saldo o tasa pendientes; revisa también las tasas del puente anterior al año.';
        if($r['separate_fund_fee']??false)$issues[]='Comisión interna estimada en 53051505, con igual aumento del ingreso 42100503: el saldo neto acumulado no cambia.';
        $issues[]='Sin retiros previstos: rendimiento acumulado, caja y retención proyectadas en cero. Verificar impuestos al rescatar; no supone exención.';
        $event=$r['review_date'];$days=$event===null?null:(int)(new \DateTimeImmutable($today))->diff(new \DateTimeImmutable($event))->format('%r%a');
        return ['id'=>$r['id'],'fund_commissions'=>$commissions,'gross'=>$gross,'cash'=>$zero,'withholding'=>$zero,'fees'=>$zero,'capital'=>$zero,'net'=>$zero,'payments'=>[],'issues'=>$issues,'signal'=>$event===null?'pending':($days<0?'overdue':($days<=$r['alert_days']?'soon':'ok')),'event'=>$event,'days'=>$days,'term_days'=>null,'rate_statistics'=>InvestmentReinvestmentService::statistics($r['historical_rates']),'reinvestment'=>['enabled'=>false],'accumulation'=>['opening'=>$opening,'opening_estimated'=>$asof<$jan,'balance_date'=>$r['balance_date'],'source_capital'=>$r['capital'],'bridge'=>$opening===null||$r['capital']===null?null:round($opening-$r['capital'],2),'months'=>$balances,'closing'=>$balance]];
    }
}
