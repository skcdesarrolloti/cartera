<?php
declare(strict_types=1);
namespace App\Services;

/** Comparison sleeve, never added to the adopted account or executed at a bank. */
final class InvestmentReinvestmentService
{
    public static function statistics(array $samples):array
    {
        $v=array_values(array_filter($samples,static fn($x)=>$x!==null));sort($v);$n=count($v);if(!$n)return ['n'=>0,'mean'=>null,'median'=>null,'geometric'=>null];
        return ['n'=>$n,'mean'=>array_sum($v)/$n,'median'=>$n%2?$v[intdiv($n,2)]:($v[$n/2-1]+$v[$n/2])/2,'geometric'=>(exp(array_sum(array_map(static fn($x)=>log(1+$x/100),$v))/$n)-1)*100];
    }
    public static function calculate(array $r,array $c,int $year):array
    {
        $cfg=$r['reinvestment']??[];$out=['enabled'=>($cfg['enabled']??false)===true,'annual_gross'=>null,'annual_net'=>null,'closing_balance'=>null,'deposits'=>[],'months'=>[],'issues'=>[]];
        if(!$out['enabled'])return $out;
        if(($cfg['rate_pct']??null)===null||($cfg['retention_pct']??null)===null||trim($cfg['source']??'')===''){$out['issues'][]='Completa tasa EA, retención y fuente del escenario de reinversión; cero de retención requiere confirmación.';return $out;}
        if(in_array(null,$c['net'],true)){$out['issues'][]='Primero completa pagos, retenciones y cargos del instrumento original.';return $out;}
        $limit=new \DateTimeImmutable(($year+1).'-01-01');$deposits=[];
        if($r['state']!=='cancelled')for($m=1;$m<=12;$m++){
            if($c['net'][$m]<=0)continue;$dates=array_column(array_filter($c['payments'],static fn($p)=>(int)substr($p['date'],5,2)===$m),'date');
            $date=$dates?max($dates):(new \DateTimeImmutable(sprintf('%04d-%02d-01',$year,$m)))->modify('last day of this month')->format('Y-m-d');
            $available=(new \DateTimeImmutable($date))->modify('+'.(int)$cfg['delay_days'].' days');$out['deposits'][]=['date'=>$date,'available'=>$available->format('Y-m-d'),'amount'=>$c['net'][$m]];
            if($available<$limit)$deposits[$available->format('Y-m-d')]=($deposits[$available->format('Y-m-d')]??0)+$c['net'][$m];
        }
        $balance=0.;$totalGross=$totalNet=0.;$factor=static fn(int $days)=>pow(1+$cfg['rate_pct']/100,$days/365)-1;
        for($m=1;$m<=12;$m++){$d=new \DateTimeImmutable(sprintf('%04d-%02d-01',$year,$m));$end=$d->modify('+1 month');$gross=$balance*$factor($d->diff($end)->days);$added=0.;while($d<$end){$value=$deposits[$d->format('Y-m-d')]??0.;$balance+=$value;$added+=$value;$gross+=$value*$factor($d->diff($end)->days);$d=$d->modify('+1 day');}
            // Monthly net coupon is reinvested only at month end, not daily in advance.
            $gross=round($gross,2);$tax=round(max(0.,$gross)*$cfg['retention_pct']/100,2);$net=round($gross-$tax,2);$balance=round($balance+$net,2);$totalGross+=$gross;$totalNet+=$net;
            $out['months'][$m]=['deposit'=>$added,'gross'=>$gross,'withholding'=>$tax,'net'=>$net,'balance'=>$balance];
        }
        $out['annual_gross']=round($totalGross,2);$out['annual_net']=round($totalNet,2);$out['closing_balance']=$balance;
        if($r['method']==='statement')$out['issues'][]='Para detalle de extracto se supone disponibilidad al cierre del mes; confirma fechas reales antes de invertir.';
        $out['issues'][]='Escenario de otro producto líquido, sin cargos adicionales, con tasa EA supuesta, base 365 y capitalización neta mensual. No incluye reinvertir el capital original ni renovar el título. No se suma a 42100503: registra la nueva inversión solo si decides presupuestarla.';
        return $out;
    }
}
