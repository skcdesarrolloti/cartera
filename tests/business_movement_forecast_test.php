<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BusinessMovementHistoryService as History,BusinessMovementForecastService as Forecast,BillingInflationService};
set_error_handler(static function($severity,$message,$file,$line){throw new ErrorException($message,0,$severity,$file,$line);});
function fixture(int $year=2026):array{
 $history=['base_year'=>$year,'years'=>[]];
 for($y=$year-4;$y<=$year;$y++){$monthly=[];$entries=$exits=0;$ec=$xc=0.;for($m=1;$m<=12;$m++){$en=8+($y-$year+4)*2+$m%4;$ex=3+$m%3;$entries+=$en;$exits+=$ex;$ec+=$en*1500000;$xc+=$ex*1200000;$monthly[]=['mes'=>sprintf('%04d-%02d',$y,$m),'ocupaciones'=>['cantidad'=>$en,'canon'=>$en*1500000],'desocupaciones'=>['cantidad'=>$ex,'canon'=>$ex*1200000]];}
 $history['years'][$y]=History::year(['generated_at'=>'2026-12-10T12:00:00Z','data'=>['periodo'=>['hasta'=>$y===$year?"$year-12-10":"$y-12-31"],'mensual'=>$monthly,'detalle'=>[['movimiento'=>'ocupacion','canon'=>1500000,'porcentaje_administracion'=>10,'porcentaje_derechos'=>20,'nombre'=>'NO COPIAR'],['movimiento'=>'desocupacion','canon'=>1200000,'porcentaje_administracion'=>8,'porcentaje_derechos'=>0]],'resumen'=>['ocupaciones'=>['cantidad'=>$entries,'canon'=>$ec],'desocupaciones'=>['cantidad'=>$exits,'canon'=>$xc],'balance'=>$entries-$exits,'canon_neto'=>$ec-$xc]]],$y);
 }return$history;
}
$checks=0;$check=static function($v,$label)use(&$checks){if(!$v)throw new RuntimeException($label);$checks++;};
$plan=Forecast::defaults(2026);$plan['planning_mode']='manual';$plan['history']=fixture();$plan['flows']['entries']=['mode'=>'count','value'=>240,'selected'=>'analyst'];$plan['flows']['exits']=['mode'=>'growth','value'=>-10,'selected'=>'analyst'];$plan['observations']='Acciones comerciales de prueba';$plan=Forecast::validate($plan,2026);
$ipc=BillingInflationService::defaults(2026);$ipc[2027]['pct']=6.62;$r=Forecast::calculate($plan,$ipc);
$check(!str_contains(json_encode($plan),'NO COPIAR'),'El snapshot no copia datos personales');
$check($r['flows']['entries']['last_real']==='2026-11','No entrena con diciembre parcial');
$check($r['flows']['entries']['estimated_base_months']===1,'Identifica referencia provisional de cierre');
$check($r['flows']['entries']['analyst']['count']===240.,'Admite meta absoluta de contratos');
$check($r['flows']['entries']['analyst']['canon']===360000000.,'Convierte contratos con canon medio de referencia');
foreach($r['flows']as$f){$check(array_sum($f['selected']['months_count'])==(int)$f['selected']['count'],'Doce cantidades cuadran');$check(abs(array_sum($f['selected']['months_canon'])-$f['selected']['canon'])<.01,'Doce importes cuadran');$check(count(array_filter($f['selected']['months_count'],static fn($v)=>!is_int($v)))===0,'Contratos enteros');$check(abs(array_sum($f['seasonality']['weights'])-1)<1e-9,'Pesos suman 100%');$check(!in_array(2026,$f['seasonality']['years'],true),'Excluye año parcial del perfil');foreach($f['models']as$m)if($m['available']){$check($m['rmse_count']<100,'RMSE en contratos, no en millones');$check(array_sum($m['months_count'])==$m['count'],'Distribución de cada modelo cuadra');}}
$check($r['selected_net_count']===240.-$r['flows']['exits']['selected']['count'],'Saldo anual de contratos');
$expected=0.;foreach($r['selected_impact']['months']as$m=>$v){$en=$r['flows']['entries']['selected']['months_canon'][$m];$ex=$r['flows']['exits']['selected']['months_canon'][$m];$expected+=round(($en*.10-$ex*.08)*(12-$m+.5)+$en*.20,2);}$check(abs($expected-$r['selected_impact']['own_annual'])<.01,'Comisión propia ponderada por permanencia y derechos una sola vez');
$check(!isset($r['income_total']),'No genera una suma duplicada a ingresos');
$plan['flows']['entries']=['mode'=>'canon','value'=>300000000.,'selected'=>'analyst'];$r2=Forecast::calculate($plan,$ipc);$check($r2['flows']['entries']['analyst']['count']===200.,'Meta en COP convierte cantidad');
$plan['history']['years'][2026]['rates']['entries']['commission_pct']=null;$r3=Forecast::calculate($plan,$ipc);$check($r3['selected_impact']['own_annual']===null,'No inventa comisión ausente');
foreach([['count',1.5],['count',-1],['growth',-101],['canon',-1]]as[$mode,$value]){$bad=$plan;$bad['flows']['entries']['mode']=$mode;$bad['flows']['entries']['value']=$value;try{Forecast::validate($bad,2026);$check(false,'Debía rechazar meta');}catch(InvalidArgumentException){$check(true,'Rechaza meta inválida');}}
$closedPlan=$plan;$closedPlan['history']['years'][2026]['months'][12]['kind']='real';$closedPlan['history']['years'][2026]['months'][12]['entries_count']=31;$closedPlan['history']['years'][2026]['months'][12]['entries_canon']=93000000.;
$closedResult=Forecast::calculate($closedPlan,$ipc);$baseRows=$closedPlan['history']['years'][2026]['months'];
$check($closedResult['flows']['entries']['base_count']==array_sum(array_column($baseRows,'entries_count')),'Diciembre real reemplaza referencia estimada de negocios sin sumar ambas');
$check($closedResult['flows']['entries']['base_canon']==array_sum(array_column($baseRows,'entries_canon'))&&$closedResult['flows']['entries']['estimated_base_months']===0,'Cierre real monetario conserva doce meses y elimina estimación');
$check($closedResult===Forecast::calculate($closedPlan,$ipc),'Repetir actualización real de movimientos no acumula valores');
echo "OK: $checks comprobaciones de proyección de movimientos.\n";
