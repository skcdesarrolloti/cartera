<?php
declare(strict_types=1);
namespace App\Services;

/** Inputs and fitted coefficients for the original forecast, before budget allocation. */
final class BillingForecastTraceService
{
    public static function build(array $values,string $method,float $alpha,float $growth,?float $base,bool $balance):array
    {
        $n=count($values);$inputs=['n'=>$n];$steps=[];
        if(!$n)return ['inputs'=>$inputs,'steps'=>[]];
        $f=static fn($v):string=>$v===null?'Sin dato':number_format((float)$v,6,',','.');
        $first=(float)$values[0];$last=(float)$values[$n-1];
        switch($method){
            case 'naive':$inputs['last']=$last;$steps[]='Pronóstico mensual = último valor disponible = $ '.$f($last);break;
            case 'mean':$sum=array_sum($values);$inputs+=['sum'=>$sum,'mean'=>$sum/$n];$steps[]='Promedio = $ '.$f($sum).' / '.$n.' = $ '.$f($sum/$n);break;
            case 'moving3':$tail=array_slice($values,-3);$inputs['last_three']=$tail;if($n>=3){$inputs['mean_three']=array_sum($tail)/3;$steps[]='Promedio móvil = ('.implode(' + ',array_map($f,$tail)).') / 3 = $ '.$f($inputs['mean_three']);}break;
            case 'drift':$inputs+=['first'=>$first,'last'=>$last];if($n>1){$slope=($last-$first)/($n-1);$inputs['slope']=$slope;$steps[]='Pendiente = ('.$f($last).' − '.$f($first).') / ('.$n.' − 1) = '.$f($slope);$steps[]='Primer mes = '.$f($last).' + 1 × '.$f($slope).' = $ '.$f($last+$slope);}break;
            case 'trend':if($n>1){$xbar=($n+1)/2;$mean=array_sum($values)/$n;$xy=0.;$xx=0.;foreach($values as$i=>$value){$dx=$i+1-$xbar;$xy+=$dx*($value-$mean);$xx+=$dx*$dx;}$slope=$xy/$xx;$intercept=$mean-$slope*$xbar;$inputs+=['mean_time'=>$xbar,'mean_value'=>$mean,'cross_sum'=>$xy,'time_square_sum'=>$xx,'slope'=>$slope,'intercept'=>$intercept];$steps[]='t = 1…'.$n.'; promedio de t = '.$f($xbar).'; promedio de facturación = $ '.$f($mean);$steps[]='Pendiente b = '.$f($xy).' / '.$f($xx).' = '.$f($slope);$steps[]='Intercepto a = '.$f($mean).' − '.$f($slope).' × '.$f($xbar).' = '.$f($intercept);$steps[]='Primer mes = a + b × '.($n+1).' = $ '.$f($intercept+$slope*($n+1));}break;
            case 'ses':$level=$first;$updates=[];foreach(array_slice($values,1)as$i=>$value){$before=$level;$level=$alpha*$value+(1-$alpha)*$before;$updates[]=['t'=>$i+2,'previous'=>$before,'actual'=>$value,'level'=>$level];}$inputs+=['alpha'=>$alpha,'initial'=>$first,'level'=>$level];$steps[]='Nivel inicial = $ '.$f($first).'; alfa = '.$f($alpha);foreach(array_slice($updates,-3)as$u)$steps[]='Nivel t='.$u['t'].': '.$f($alpha).' × '.$f($u['actual']).' + '.$f(1-$alpha).' × '.$f($u['previous']).' = $ '.$f($u['level']);$steps[]='Los meses futuros conservan el último nivel = $ '.$f($level);break;
            case 'analyst':$inputs+=['base_total'=>$base,'growth_pct'=>$growth];if($base!==null){$annual=round(max(0.,$base*(1+$growth/100)),2);$steps[]='Meta anual = $ '.$f($base).' × (1 + '.$f($growth).' / 100) = $ '.$f($annual);$steps[]=$balance?'Se conserva el saldo proyectado en cada mes.':'Pronóstico original: total / 12; el presupuesto mensual aplica después la distribución elegida, conservando el total.';}break;
        }
        return ['inputs'=>$inputs,'steps'=>$steps,'clamp'=>'Los pronósticos negativos se limitan a cero y los importes se redondean a centavos.'];
    }
}
