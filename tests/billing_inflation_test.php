<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BillingInflationService as I,BillingForecastService as F};
$n=0;$check=static function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};$near=static fn($a,$b)=>$a!==null&&abs($a-$b)<1e-8;
$check($near(I::realGrowth(25.,5.),19.047619047619),'Fórmula exacta, no resta simplificada');
$check($near(I::realGrowth(4.,5.),-.952380952381),'Crecimiento nominal positivo puede ser real negativo');
$check(I::realGrowth(25.,null)===null&&I::realGrowth(null,5.)===null,'No inventa tasas ni crecimiento sin base');
$check(I::realGrowth(25.,0.)===25.&&I::realGrowth(25.,-100.)===null,'Cero explícito y denominador inválido');
$check($near(I::realGrowth(0.,-5.),5.26315789473684),'Acepta deflación y calcula su efecto');
$p=F::defaults(2026);$p['records']=array_filter($p['records'],static fn($date)=>$date>='2023-01',ARRAY_FILTER_USE_KEY);$p['growth_pct']=25.;$p['selected']=$p['close_method']='trend';$i=0;foreach($p['records']as$date=>&$r){$i++;$r['value']=$date==='2026-12'?null:1000.+$i*10;}unset($r);
$without=F::calculate($p);$p['inflation'][2027]=['pct'=>5.,'kind'=>'assumption','notes'=>'Hipótesis ilustrativa, no IPC oficial'];$p['inflation'][2025]=['pct'=>4.,'kind'=>'observed','notes'=>'Referencia histórica de prueba'];$p=F::validate($p,2026);$r=F::calculate($p);
$check($near($r['analyst_real_growth_pct'],19.047619047619)&&$near($r['models']['analyst']['real_growth_pct'],19.047619047619),'Meta y modelo usan la misma inflación objetivo');
$check($near($r['selected']['real_growth_pct'],(18540/17100/1.05-1)*100),'Todos los modelos descuentan inflación del mismo año');
$check($near($r['selected']['annual_constant_base'],round(18540/1.05,2)),'Importe deflactado en precios del año base');
$check($r['selected']['annual']===$without['selected']['annual']&&$r['models']['trend']['metrics']===$without['models']['trend']['metrics']&&$r['recommended']===$without['recommended'],'Inflación no aumenta presupuesto ni altera error nominal o ganador');
$check($near($r['yearly'][2025]['real_growth_pct'],(1+$r['yearly'][2025]['growth_pct']/100)/1.04*100-100)&&$r['yearly'][2024]['real_growth_pct']===null,'Historia usa inflación de cada año y conserva pendientes');
$check($r['target_inflation']['kind']==='assumption'&&$r['target_inflation']['notes']===$p['inflation'][2027]['notes'],'Conserva condición y fuente de la hipótesis');
$p['records']['2026-11']['value']=null;$r=F::calculate($p);$check($r['selected']['real_growth_pct']===null&&$near($r['analyst_real_growth_pct'],19.047619047619),'Equivalente real de meta calculable sin inventar año completo');
$p['basis']='balance';$r=F::calculate($p);$check($r['analyst_real_growth_pct']===null&&$r['selected']['real_growth_pct']===null,'No presenta saldos como crecimiento real de facturación');
foreach([[-100.,'assumption'],[INF,'assumption'],[5.,'oficial_inventado']]as[$pct,$kind]){try{I::validate([2027=>['pct'=>$pct,'kind'=>$kind,'notes'=>'']],2026);throw new RuntimeException('Aceptó inflación inválida');}catch(InvalidArgumentException){$check(true,'Rechaza referencia inválida');}}
$legacy=F::defaults(2026);unset($legacy['inflation']);$check(F::validate($legacy,2026)['inflation'][2027]['pct']===null,'Versiones previas no se convierten en inflación cero');
echo "OK: $n comprobaciones de inflación, crecimiento real, metas y compatibilidad.\n";
