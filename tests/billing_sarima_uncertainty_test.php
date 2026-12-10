<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BillingSarimaUncertaintyService as U,BillingAdvancedModelService as M};
$n=0;$check=static function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};$near=static fn($a,$b,$tol=1e-6)=>abs($a-$b)<$tol;
$check($near(U::normalCdf(0),.5),'Distribución simétrica en cero');$check($near(U::normalCdf(1.95996398454),.975),'Cuantil normal de referencia');$check($near(U::normalCdf(-1.95996398454),.025),'Cola normal inferior');
foreach([0.,.4,-.3,.95]as$phi)foreach([1,2,13]as$start){
    $fit=['type'=>'sarima','phi'=>$phi,'residuals'=>[-1.,1.,-1.,1.]];$c=U::components($fit,$start);$last=$start+11;$weights=[];
    // Independent process recurrence: inject one unit innovation at a time.
    for($shock=1;$shock<=$last;$shock++){$y=[];$z=0.;$total=0.;for($h=1;$h<=$last;$h++){$z=$phi*$z+($h===$shock?1.:0.);$y[$h]=($y[$h-12]??0.)+$z;if($h>=$start)$total+=$y[$h];}$weights[$shock]=$total;$check($near($total,$c['weights'][$shock]),'Peso conjunto de innovación '.$shock);}
    $expected=sqrt(2*array_sum(array_map(static fn($w)=>$w*$w,$weights)))*1e6;$check($near($expected,$c['annual_sd'],.001),'Varianza conjunta respeta recurrencia y correlación');
}
$c=U::components(['type'=>'sarima','phi'=>0.,'residuals'=>[-1.,1.,-1.,1.]],2);$check($near($c['weight_sum_squares'],13.),'El puente de diciembre también aporta incertidumbre al horizonte 13');
$a=U::evaluate($c,1e9,1e9,-1e8);$check($near($a['pct'],50.,.00001),'Meta igual al centro implica 50 por ciento bajo hipótesis normal');$check($a['bias_stress_pct']<$a['pct'],'Sensibilidad al sesgo explícita sin alterar centro');$check($a['mean']===1e9,'No modifica el pronóstico al medir incertidumbre');
$b=U::evaluate($c,1e9,1e9+1.95996398454*$c['annual_sd']);$check($near($b['pct'],2.5,.00001),'Probabilidad unilateral en cuantil conocido');$check(U::evaluate($c,1e9,9e8)['pct']>$a['pct'],'Menor meta eleva probabilidad condicionada');
$zero=U::components(['type'=>'sarima','phi'=>0.,'residuals'=>[0.,0.,0.]],2);$check(U::evaluate($zero,1e9,1e9)['pct']===null,'Sin dispersión no inventa certeza');$check(U::evaluate($c,1e9,null)['pct']===null,'Sin meta no estima probabilidad');
$rows=[];for($i=0;$i<36;$i++)$rows[]=['date'=>sprintf('%d-%02d',2023+intdiv($i,12),$i%12+1),'value'=>(100+2*($i+1)+($i%12)*3)*1e6];$original=$rows;$fit=M::fit($rows,'sarima');$walk=M::sarimaWalkthrough($fit,$rows,13);
$check($walk['steps'][0]['date']==='2026-01'&&$walk['steps'][0]['previous_year_date']==='2025-01','Trazabilidad del mes de referencia');$check($near($walk['steps'][0]['forecast'],174e6,.1),'Operación concreta coincide con predicción conocida');$check($walk['steps'][12]['previous_year_kind']==='model_bridge'&&$walk['steps'][12]['previous_year_date']==='2026-01','Referencia prevista del horizonte 13 identificada');$check($near($walk['steps'][12]['previous_year_value'],$walk['steps'][0]['forecast'],.1),'Recurrencia utiliza el puente del modelo');$check(count($walk['training_differences'])===24&&count($walk['training_pairs'])===23,'Se muestran los datos que originan coeficientes');$check($original===$rows,'La explicación no cambia históricos');
echo "OK: $n comprobaciones de probabilidad condicionada, covarianza y cálculo explicable.\n";
