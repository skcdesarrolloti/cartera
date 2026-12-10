<?php
declare(strict_types=1);
namespace App\Services;

/** Small, explicit models; COP are scaled to millions for numerical stability. */
final class BillingAdvancedModelService
{
    public const LABELS=['seasonal_linear'=>'Tendencia lineal estacional','seasonal_log'=>'Crecimiento porcentual estacional','hw_damped'=>'Holt-Winters amortiguado','sarima'=>'SARIMA estacional'];
    public const MIN_TRAIN=30;
    public const WINDOW=36;
    private const SCALE=1000000.;

    /** Least squares by QR (modified Gram-Schmidt), rejecting rank deficiency. */
    private static function leastSquares(array $x,array $y):array
    {
        $n=count($x);$p=count($x[0]);$q=[];$r=array_fill(0,$p,array_fill(0,$p,0.));
        for($j=0;$j<$p;$j++){
            $v=array_column($x,$j);
            for($k=0;$k<$j;$k++){$dot=0.;for($i=0;$i<$n;$i++)$dot+=$q[$k][$i]*$v[$i];$r[$k][$j]=$dot;for($i=0;$i<$n;$i++)$v[$i]-=$dot*$q[$k][$i];}
            $norm=sqrt(array_sum(array_map(static fn($a)=>$a*$a,$v)));if($norm<1e-10)throw new \RuntimeException('Matriz sin rango suficiente.');
            $r[$j][$j]=$norm;$q[$j]=array_map(static fn($a)=>$a/$norm,$v);
        }
        $b=array_fill(0,$p,0.);for($j=$p-1;$j>=0;$j--){$dot=0.;for($i=0;$i<$n;$i++)$dot+=$q[$j][$i]*$y[$i];for($k=$j+1;$k<$p;$k++)$dot-=$r[$j][$k]*$b[$k];$b[$j]=$dot/$r[$j][$j];}return $b;
    }
    private static function features(int $t,int $month):array
    {
        $x=[1.,$t/12];for($m=2;$m<=12;$m++)$x[]=$month===$m?1.:0.;return $x;
    }
    private static function regression(array $rows,bool $log):array
    {
        $x=[];$y=[];foreach($rows as$i=>$row){$v=$row['value']/self::SCALE;if($log&&$v<=0)throw new \RuntimeException('El modelo logarítmico requiere todos los importes positivos.');$y[]=$log?log($v):$v;$x[]=self::features($i+1,(int)substr($row['date'],5));}
        $b=self::leastSquares($x,$y);$res=[];foreach($x as$i=>$f)$res[]=$y[$i]-array_sum(array_map(static fn($a,$c)=>$a*$c,$f,$b));
        // Duan smearing, calculated only from this training sample.
        $smear=$log?array_sum(array_map('exp',$res))/count($res):1.;
        return ['type'=>$log?'seasonal_log':'seasonal_linear','n'=>count($rows),'coefficients'=>$b,'smearing'=>$smear,'residuals'=>$res];
    }
    private static function hwState(array $v,array $p):array
    {
        [$alpha,$beta,$gamma,$phi]=$p;$level=array_sum(array_slice($v,0,12))/12;$next=array_sum(array_slice($v,12,12))/12;$trend=($next-$level)/12;
        $s=array_map(static fn($a)=>$a-$level,array_slice($v,0,12));$sse=0.;$errors=[];
        for($i=12;$i<count($v);$i++){$slot=$i%12;$old=$level;$pre=$old+$phi*$trend;$pred=$pre+$s[$slot];$e=$v[$i]-$pred;$sse+=$e*$e;$errors[]=$e;$level=$alpha*($v[$i]-$s[$slot])+(1-$alpha)*$pre;$trend=$beta*($level-$old)+(1-$beta)*$phi*$trend;$s[$slot]=$gamma*($v[$i]-$pre)+(1-$gamma)*$s[$slot];}
        return ['type'=>'hw_damped','n'=>count($v),'parameters'=>$p,'level'=>$level,'trend'=>$trend,'seasonal'=>$s,'sse'=>$sse,'residuals'=>$errors];
    }
    private static function holtWinters(array $rows):array
    {
        $v=array_map(static fn($r)=>$r['value']/self::SCALE,$rows);$best=null;
        foreach([.2,.5,.8]as$a)foreach([.05,.2]as$b)foreach([.05,.3]as$g)foreach([.8,.9,.98]as$p){$fit=self::hwState($v,[$a,$b,$g,$p]);if($best===null||$fit['sse']<$best['sse'])$best=$fit;}
        // Bounded coordinate refinement of conditional SSE, deterministic and auditable.
        foreach([.05,.02,.005]as$step)for($round=0;$round<3;$round++){ $improved=false;for($j=0;$j<4;$j++)foreach([-1,1]as$direction){$p=$best['parameters'];$p[$j]=max($j===3?.8:.01,min($j===3?.98:.99,$p[$j]+$direction*$step));$fit=self::hwState($v,$p);if($fit['sse']<$best['sse']-1e-9){$best=$fit;$improved=true;}}if(!$improved)break;}
        return $best;
    }
    private static function sarima(array $rows):array
    {
        $v=array_map(static fn($r)=>$r['value']/self::SCALE,$rows);$z=[];for($i=12;$i<count($v);$i++)$z[]=$v[$i]-$v[$i-12];
        $x=array_slice($z,0,-1);$y=array_slice($z,1);$mx=array_sum($x)/count($x);$my=array_sum($y)/count($y);$xx=0.;$xy=0.;foreach($x as$i=>$a){$xx+=($a-$mx)**2;$xy+=($a-$mx)*($y[$i]-$my);}
        $raw=$xx>1e-12?$xy/$xx:0.;$phi=max(-.95,min(.95,$raw));$c=$my-$phi*$mx;$res=[];foreach($x as$i=>$a)$res[]=$y[$i]-$c-$phi*$a;
        return ['type'=>'sarima','n'=>count($rows),'phi'=>$phi,'constant'=>$c,'bounded'=>abs($raw)>.95,'last_difference'=>end($z),'last12'=>array_slice($v,-12),'residuals'=>$res];
    }
    public static function fit(array $rows,string $method):array
    {
        if(count($rows)<self::MIN_TRAIN)throw new \RuntimeException('Se requieren 30 meses reales continuos.');
        return match($method){'seasonal_linear'=>self::regression($rows,false),'seasonal_log'=>self::regression($rows,true),'hw_damped'=>self::holtWinters($rows),'sarima'=>self::sarima($rows),default=>throw new \InvalidArgumentException('Modelo avanzado inválido.')};
    }
    public static function predict(array $fit,int $h,int $month):float
    {
        if($h<1)throw new \InvalidArgumentException('Horizonte inválido.');
        switch($fit['type']){
            case 'seasonal_linear':case 'seasonal_log':$f=self::features($fit['n']+$h,$month);$v=array_sum(array_map(static fn($a,$b)=>$a*$b,$f,$fit['coefficients']));if($fit['type']==='seasonal_log')$v=exp($v)*$fit['smearing'];break;
            case 'hw_damped':$sum=0.;for($i=1;$i<=$h;$i++)$sum+=$fit['parameters'][3]**$i;$v=$fit['level']+$sum*$fit['trend']+$fit['seasonal'][($fit['n']+$h-1)%12];break;
            case 'sarima':$values=$fit['last12'];$z=$fit['last_difference'];for($i=0;$i<$h;$i++){$z=$fit['constant']+$fit['phi']*$z;$values[]=$values[$i]+$z;}$v=end($values);break;
            default:throw new \InvalidArgumentException('Ajuste inválido.');
        }
        if(!is_finite($v)||abs($v)>1e8)throw new \RuntimeException('Proyección fuera de escala; modelo no utilizable.');
        return round(max(0.,$v*self::SCALE),2);
    }
    public static function trace(array $fit):array
    {
        $type=$fit['type'];$out=['n'=>$fit['n'],'scale'=>self::SCALE,'negative_floor'=>0];
        if(in_array($type,['seasonal_linear','seasonal_log'],true))return $out+['formula'=>$type==='seasonal_log'?'ŷ = exp(a + b·t/12 + efecto del mes) × smearing × 1.000.000':'ŷ = (a + b·t/12 + efecto del mes) × 1.000.000','coefficients'=>$fit['coefficients'],'coefficient_labels'=>['Nivel a','Tendencia b por 12 meses','Febrero vs enero','Marzo vs enero','Abril vs enero','Mayo vs enero','Junio vs enero','Julio vs enero','Agosto vs enero','Septiembre vs enero','Octubre vs enero','Noviembre vs enero','Diciembre vs enero'],'smearing'=>$fit['smearing']];
        if($type==='hw_damped')return $out+['formula'=>'ŷ = [ℓ + (φ + φ² + … + φʰ)·b + s(mes)] × 1.000.000','parameters'=>$fit['parameters'],'parameter_labels'=>['α · nivel','β · tendencia','γ · temporada','φ · amortiguación'],'level'=>$fit['level'],'trend'=>$fit['trend'],'seasonal'=>$fit['seasonal'],'initialization'=>'Promedio de los primeros 12 meses; tendencia = diferencia entre promedios del segundo y primer año / 12; temporadas iniciales = mes del primer año − promedio inicial. Ajuste por SSE condicional, búsqueda acotada y refinamiento.'];
        return $out+['formula'=>'SARIMA(1,0,0)(0,1,0)[12]: z(t)=y(t)−y(t−12); z(t)=c+φ·z(t−1)+ε(t); ŷ(t+h)=ŷ(t+h−12)+ẑ(t+h)','phi'=>$fit['phi'],'constant'=>$fit['constant'],'last_difference'=>$fit['last_difference'],'last12'=>$fit['last12'],'bounded'=>$fit['bounded'],'specification'=>'Una variante parsimoniosa fija, no búsqueda automática de toda la familia SARIMA. Mínimos cuadrados condicionales con φ entre −0,95 y 0,95.'];
    }
}
