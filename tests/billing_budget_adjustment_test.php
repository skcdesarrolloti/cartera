<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BillingForecastService as F,BillingAdvancedForecastService as A};
$n=0;$check=static function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};
$p=F::defaults(2026);foreach($p['records']as$date=>&$row)$row=['value'=>2000000.+(int)substr($date,5)*10000,'kind'=>'real','notes'=>'Resultado sintético para pruebas'];unset($row);
$p['records']['2026-11']['value']=22917189.;$p['records']['2026-12']=['value'=>2430626.,'kind'=>'estimate','notes'=>'Estimado del analista'];$p['account_code']='41550505';$p['account_name']='Arrendamientos';$p['close_mode']='manual';$p['selected']='analyst';$p['growth_pct']=15;$p['allocation_mode']='seasonal';$p['seasonality_basis']='recent_four_provisional';
$actual=$p['records'];$p['budget_adjustments']=['2026-11'=>['value'=>2430626.,'reason'=>'Excluir componente extraordinario por instrucción del propietario.']];$p=F::validate($p,2026);$r=F::calculate($p);$advanced=A::calculate($p,$r);
$control=$p;$control['records']['2026-11']['value']=2430626.;$control['budget_adjustments']=[];$c=F::calculate($control);$ac=A::calculate($control,$c);
$check($p['records']===$actual,'No modifica importes ni tipos reales originales');
$check(abs(($r['raw_base_total']-$r['base_total'])-20486563.)<.001,'Base anual normalizada retira solo la diferencia autorizada');
$check($r['base_total']===$c['base_total']&&$r['selected']['annual']===$c['selected']['annual'],'Meta usa base normalizada');
$check($r['seasonality']['weights']===$c['seasonality']['weights']&&$r['selected']['budget_months']===$c['selected']['budget_months'],'Mismos valores normalizados alimentan estacionalidad y distribución');
$check(!in_array('2026-11',$r['origins'],true),'No puntúa el valor sustituido como resultado real');
foreach($r['diagnostics']['series']as$row)if($row['date']==='2026-11')$check($row['value']===22917189.,'Gráfica histórica conserva el real');
foreach($advanced['models']as$key=>$model){$check($model['annual']===$ac['models'][$key]['annual'],'Entrenamiento normalizado consistente '.$key);foreach($model['monthly_errors']as$e)$check($e['date']!=='2026-11','Error mensual excluye mes ajustado');foreach($model['annual_tests']as$t)foreach($t['months']as$e)$check($e['date']!=='2026-11','Error anual excluye ventanas con objetivo ajustado');}
$p['records']['2026-12']['value']=null;$incomplete=F::calculate($p);$check($incomplete['base_total']===null&&$incomplete['raw_base_total']===null,'Sin diciembre no inventa cierre anual');
$check(abs(($incomplete['raw_base_known']-$incomplete['normalized_base_known'])-20486563.)<.001,'Suma parcial muestra la misma normalización');
foreach([['2026-12'=>['value'=>1,'reason'=>'Mes sin resultado']],['2026-11'=>['value'=>-1,'reason'=>'No válido']],['2026-11'=>['value'=>1,'reason'=>'']]]as$bad){try{$q=$p;$q['budget_adjustments']=$bad;F::validate($q,2026);throw new RuntimeException('Debió rechazar ajuste inválido');}catch(InvalidArgumentException $e){$n++;}}
echo "OK: $n comprobaciones de normalización presupuestal, conservación del real y evaluación sin objetivos sustituidos.\n";
