<?php
declare(strict_types=1);
namespace App\Services;

/** Conditional Gaussian uncertainty for the explicitly fitted SARIMA(1,0,0)(0,1,0)[12].
 * Parameters are held fixed; this is not an empirically calibrated success probability. */
final class BillingSarimaUncertaintyService
{
    public static function normalCdf(float $z):float
    {
        // Abramowitz–Stegun normal-tail approximation; absolute error < 7.5e-8.
        $x=abs($z);$t=1/(1+.2316419*$x);
        $tail=exp(-$x*$x/2)/sqrt(2*M_PI)*$t*(.319381530+$t*(-.356563782+$t*(1.781477937+$t*(-1.821255978+$t*1.330274429))));
        return max(0.,min(1.,$z>=0?1-$tail:$tail));
    }
    public static function components(array $fit,int $startHorizon):array
    {
        if(($fit['type']??'')!=='sarima'||$startHorizon<1||$startHorizon>13)throw new \InvalidArgumentException('Especificación u horizonte inválido.');
        $errors=$fit['residuals'];$n=count($errors);$df=$n-2;$sse=array_sum(array_map(static fn($e)=>$e*$e,$errors));
        $variance=$df>0?$sse/$df:null;$last=$startHorizon+11;$phi=$fit['phi'];$psi=[];
        for($j=0;$j<$last;$j++){$psi[$j]=0.;for($k=0;$k<=intdiv($j,12);$k++)$psi[$j]+=$phi**($j-12*$k);}
        $weights=[];for($r=1;$r<=$last;$r++){$w=0.;for($h=max($startHorizon,$r);$h<=$last;$h++)$w+=$psi[$h-$r];$weights[$r]=$w;}
        $weightSquares=array_sum(array_map(static fn($w)=>$w*$w,$weights));$sd=$variance!==null&&$variance>1e-16?sqrt($variance*$weightSquares)*1e6:null;
        $mean=$n?array_sum($errors)/$n:0.;$den=0.;$lag=0.;foreach($errors as$i=>$e){$den+=($e-$mean)**2;if($i)$lag+=($e-$mean)*($errors[$i-1]-$mean);}
        return ['status'=>$sd===null?'insufficient_variance':'conditional_gaussian','annual_sd'=>$sd,'innovation_sd'=>$variance===null?null:sqrt($variance)*1e6,'residual_n'=>$n,'degrees_freedom'=>$df,'sse_millions_squared'=>$sse,'weight_sum_squares'=>$weightSquares,'weights'=>$weights,'residual_mean'=>$mean*1e6,'residual_lag1'=>$den>0?$lag/$den:null,'start_horizon'=>$startHorizon,'end_horizon'=>$last];
    }
    public static function evaluate(array $components,?float $mean,?float $target,?float $bias=null):array
    {
        $sd=$components['annual_sd'];$available=$sd!==null&&$mean!==null&&$target!==null;
        $tail=static fn(float $center):float=>100*self::normalCdf(($center-$target)/$sd);
        return $components+['mean'=>$mean,'target'=>$target,'pct'=>$available?$tail($mean):null,'bias_stress_pct'=>$available&&$bias!==null?$tail($mean+$bias):null,'bias_stress_mean'=>$mean!==null&&$bias!==null?$mean+$bias:null,'z_to_target'=>$available?($target-$mean)/$sd:null,'p10'=>$sd!==null&&$mean!==null?$mean-1.281551565545*$sd:null,'p90'=>$sd!==null&&$mean!==null?$mean+1.281551565545*$sd:null];
    }
}
