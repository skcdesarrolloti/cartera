<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BillingForecastService as F,BillingForecastTraceService as T,BillingForecastAcademy as A};
$n=0;$check=static function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};$near=static fn($a,$b)=>abs($a-$b)<.001;
$values=[100.,110.,120.];
$trace=T::build($values,'trend',.3,25.,1200.,false);
$check($near($trace['inputs']['slope'],10.)&&$near($trace['inputs']['intercept'],90.),'Recta con coeficientes conocidos');
$check($near($trace['inputs']['intercept']+$trace['inputs']['slope']*4,F::predict($values,'trend',1)),'Sustitución de la fórmula concuerda con pronóstico');
$ses=T::build($values,'ses',.5,25.,1200.,false);$check($near($ses['inputs']['level'],112.5),'Nivel exponencial independiente y verificable');
$p=F::defaults(2026);$p['close_mode']='manual';$p['growth_pct']=25.;$p['selected']='analyst';$p['allocation_mode']='seasonal';$i=0;foreach($p['records']as&$r){$i++;$r['value']=1000.+$i*3+($i%4)*2;}unset($r);$p['records']['2026-12']['kind']='estimate';$r=F::calculate($p);
foreach(F::METHODS as$key=>$_){$m=$r['models'][$key];$check(count($m['trace']['steps'])>0&&$m['trace']['inputs']['n']===60,'Traza de proyección disponible: '.$key);$squares=0.;foreach($m['errors']as$e)$squares+=($e['actual']-$e['prediction'])**2;$check($near(sqrt($squares/$m['metrics']['n']),$m['metrics']['rmse']),'Pruebas reales reproducen error típico: '.$key);$check($near($squares,$m['squared_error_sum']),'Suma de cuadrados trazable: '.$key);$check(isset(A::methods()[$key]['english']),'Nombre inglés en academia: '.$key);}
$check($r['training_estimates']===1&&!in_array('2026-12',$r['origins'],true),'Cierre estimado separado de la evaluación real');
$check($near(array_sum($r['selected']['budget_months']),$r['selected']['annual']),'Detalle original no altera presupuesto distribuido');
echo "OK: $n comprobaciones de fórmulas, coeficientes, errores y academia.\n";
