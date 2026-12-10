<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\BillingForecastService as F;
$n=0;$check=static function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};$near=static fn($a,$b)=>$a!==null&&abs($a-$b)<.00001;
$p=F::defaults(2026);$p['records']=array_filter($p['records'],static fn($date)=>$date>='2023-01',ARRAY_FILTER_USE_KEY);$p['selected']=$p['close_method']='trend';$p['growth_pct']=25.;$i=0;
foreach($p['records']as$date=>&$row){$i++;$row['value']=$date<'2026-11'?1000.+10*$i:null;}unset($row);
$r=F::calculate($p);$check($r['base_total']===null&&$r['models']['trend']['growth_pct']===null&&$r['scenarios'][0]['annual']===null,'No calcula crecimiento sobre año incompleto');
$p['records']['2026-11']['value']=1470.;$r=F::calculate($p);
$check($r['december']['value']===1480.&&$r['base_total']===17100.,'Ingresar noviembre activa diciembre por tendencia');
$check($r['selected']['months'][1]===1490.&&$r['selected']['months'][12]===1600.&&$r['selected']['annual']===18540.,'Doce meses de presupuesto por tendencia sin estacionalidad');
$check($near($r['selected']['growth_pct'],(18540/17100-1)*100)&&$r['selected']['annual_delta']===1440.,'Crecimiento implícito y diferencia en pesos usan mismo año base');
$check($r['scenarios'][0]['pct']===25.&&$r['scenarios'][0]['annual']===21375.&&$r['scenarios'][0]['gap_to_trend']===2835.,'Meta 25 % sobre año base, no sobre pronóstico');
$check($r['scenarios'][1]['annual']===22230.&&$r['scenarios'][1]['gap_to_trend']===3690.,'Meta 30 % y esfuerzo adicional frente a tendencia');
$check($near($r['scenarios'][0]['gap_pct_points'],25-$r['selected']['growth_pct']),'Diferencia en puntos porcentuales, sin confundir con incremento relativo');
$check($r['models']['trend']['gap_to_analyst']===2835.&&$near($r['models']['trend']['gap_to_analyst_pp'],25-$r['models']['trend']['growth_pct']),'Todos los modelos comparan contra la meta vigente del analista');
$check($r['models']['analyst']['gap_to_analyst']===0.&&$near($r['models']['analyst']['gap_to_analyst_pp'],0),'La meta se compara consigo misma sin diferencia');
$check($r['base_real_months']===11&&$r['base_estimated_months']===1,'Identifica base provisional a once meses');
$check($r['models']['analyst']['annual']===21375.&&array_sum($r['models']['analyst']['months'])===21375.,'Escenario adoptable del analista reconcilia año y meses');
$check($r['yearly'][2026]['estimated_months']===1&&$r['yearly'][2026]['growth_pct']!==null,'Comparación interanual identifica cierre estimado');
$p['records']['2026-12']=['value'=>1500.,'kind'=>'real','notes'=>'Cierre real'];$r=F::calculate($p);$check($r['december']===null&&$r['base_total']===17120.&&$r['yearly'][2026]['estimated_months']===0,'Diciembre real reemplaza estimación y recalcula base');
$check($r['base_real_months']===12&&$r['base_estimated_months']===0,'Identifica cierre con doce meses reales');
$p['growth_pct']=30.;$r=F::calculate($p);$check(count($r['scenarios'])===2&&$r['selected']['label']===F::METHODS['trend'],'Meta comparada no sustituye selección de tendencia ni duplica escenario');
foreach($p['records']as&$row)$row['value']=0.;unset($row);$r=F::calculate($p);$check($r['selected']['growth_pct']===null&&$r['selected']['annual_delta']===0.,'Base cero no genera porcentaje ficticio');
$p['basis']='balance';$r=F::calculate($p);$check($r['scenarios']===[]&&$r['selected']['growth_pct']===null,'No compara metas de facturación con saldos');
echo "OK: $n comprobaciones de cierre, crecimiento, metas y diferencia comercial.\n";
