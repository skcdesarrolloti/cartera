<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\BillingForecastService as F;
$n=0;$check=static function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};$near=static fn($a,$b)=>$a!==null&&abs($a-$b)<1e-8;
$p=F::defaults(2026);$p['close_method']=$p['selected']='trend';$p['allocation_mode']='seasonal';$p['growth_pct']=25.;
foreach($p['records']as$date=>&$row){$year=(int)substr($date,0,4);$month=(int)substr($date,5);$row['value']=$year<2026?1000.+$month:($month<=10?100.+10*$month:null);}unset($row);
$legacy=F::calculate($p);$check($legacy['base_total']===null,'Modo anterior sigue requiriendo noviembre');
$p['close_mode']='last_two';$p=F::validate($p,2026);$r=F::calculate($p);
$check($r['closing_estimates']['2026-11']['value']===210.&&$r['december']['value']===220.,'Dos horizontes directos desde diez meses del año base, sin mezclar años anteriores');
$check($r['base_total']===1980.&&$r['base_real_months']===10&&$r['base_estimated_months']===2,'Cierre suma diez reales y dos estimaciones identificadas');
$check($r['coverage'][2026]['real']===10&&$r['coverage'][2026]['annual']===null&&$p['records']['2026-11']['value']===null,'No convierte estimaciones de cierre en históricos reales');
$check($r['models']['analyst']['annual']===2475.&&$r['yearly'][2026]['estimated_months']===2,'Meta 25 % y comparación interanual usan cierre completo provisional');
$check(count($r['seasonality']['years'])===3&&!isset($r['seasonality']['years'][2026]),'Estacionalidad sigue usando solo años completos reales');
foreach(F::METHODS as$key=>$_){$check($r['models'][$key]['metrics']===$legacy['models'][$key]['metrics'],'Cierre estimado no altera errores históricos '.$key);$check($r['models'][$key]['annual']!==null&&$near(array_sum($r['models'][$key]['budget_months']),$r['models'][$key]['annual']),'Presupuesto de doce meses calculable y reconciliado '.$key);}
$p['records']['2026-11']=['value'=>250.,'kind'=>'real','notes'=>'Noviembre confirmado'];$r=F::calculate($p);$check(count($r['closing_estimates'])===1&&$r['base_real_months']===11&&$r['base_estimated_months']===1,'Noviembre real sustituye solo su estimación');
$train=[];for($m=1;$m<=10;$m++)$train[]=100.+$m*10;$train[]=250.;$check($near($r['december']['value'],F::predict($train,'trend',1)),'Diciembre se recalcula desde noviembre real');
$p['records']['2026-12']=['value'=>240.,'kind'=>'real','notes'=>'Diciembre confirmado'];$r=F::calculate($p);$check(!$r['closing_estimates']&&$r['base_real_months']===12&&$r['base_estimated_months']===0,'Dos reales eliminan cierre calculado');
$p['records']['2026-11']['value']=null;$r=F::calculate($p);$check($r['closing_estimates']['2026-11']['value']===210.&&$r['december']===null,'No usa diciembre posterior para estimar noviembre');
$p['records']['2026-10']['value']=null;$p['records']['2026-12']['value']=null;$r=F::calculate($p);$check(!$r['closing_estimates']&&$r['base_total']===null,'No rellena huecos anteriores a noviembre');
$p['close_mode']='manual';$p['records']['2026-10']['value']=200.;$p['records']['2026-11']['value']=250.;$r=F::calculate($p);$check(!$r['closing_estimates']&&$r['december']===null&&$r['base_total']===null,'Modo manual no genera valores del año base');
$p['records']['2026-12']=['value'=>270.,'kind'=>'estimate','notes'=>'Dato manual elegido por el analista'];$p=F::validate($p,2026);$r=F::calculate($p);$check(!$r['closing_estimates']&&$r['selected']['annual']!==null&&$r['base_estimated_months']===1&&$p['records']['2026-12']['value']===270.,'Dato manual habilita presupuesto siguiente sin sustituir el importe del analista');
echo "OK: $n comprobaciones de cierre a diez meses, horizontes, reales y presupuestos.\n";
