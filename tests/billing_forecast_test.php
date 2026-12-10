<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BillingForecastService as F,BillingForecastAcademy as Academy};
$checks=0;$check=static function($ok,$why)use(&$checks){if(!$ok)throw new RuntimeException($why);$checks++;};$near=static fn($a,$b,$why)=>$check($a!==null&&abs($a-$b)<.001,$why);
$expected=['naive'=>120.,'mean'=>110.,'moving3'=>110.,'drift'=>140.,'trend'=>140.,'ses'=>112.5];foreach($expected as$m=>$v)$near(F::predict([100.,110.,120.],$m,2,.5),$v,'Formula independiente '.$m);
$check(F::predict([100.],'trend',1)===null&&F::predict([100.,110.],'moving3',1)===null,'Respeta muestras minimas');
$near(F::predict([100.,0.],'drift',2),0,'No genera facturacion negativa proyectada');
$empty=F::calculate(F::defaults(2026));$check($empty['recommended']===null&&$empty['selected']['annual']===null&&$empty['base_total']===null,'Vacios no generan presupuesto o ganador ficticio');
$p=F::defaults(2026);$p['records']=array_filter($p['records'],static fn($date)=>$date>='2023-01',ARRAY_FILTER_USE_KEY);$t=0;foreach($p['records']as$date=>&$row){$t++;if($date!=='2026-12')$row['value']=1000+10*$t;}unset($row);$p['growth_pct']=10;$p['close_method']='trend';$p['selected']='analyst';$p=F::validate($p,2026);$r=F::calculate($p);
$near($r['december']['value'],1480,'Diciembre extrapola desde noviembre');$near($r['base_total'],17100,'Cierre anual suma doce meses, incluyendo diciembre estimado');$near($r['models']['trend']['months'][1],1490,'Presupuesto inicia despues de diciembre');$near($r['models']['analyst']['annual'],18810,'Crecimiento anual 10 % aplicado una vez');
$near(array_sum($r['selected']['months']),18810,'Meses reconcilian total anual');$check($r['training_estimates']===1&&$p['records']['2026-12']['value']===null,'Cierre permanece estimado sin escribir historico real');
$check(count($r['origins'])===12&&end($r['origins'])==='2026-11','Ultimas doce pruebas reales excluyen diciembre calculado');$near($r['models']['trend']['metrics']['rmse'],0,'Tendencia exacta tiene error cero');
$near($r['models']['naive']['metrics']['rmse'],10,'RMSE de ultimo valor frente a incremento real constante de diez');$near($r['models']['naive']['metrics']['mae'],10,'MAE calculado sobre errores de prueba, no sobre ajuste');
$check($r['recommended']!==null&&$r['recommended']!=='analyst','Recomendacion excluye parametro del analista');
foreach($r['models']as$m=>$model)$check(array_column($model['errors'],'date')===$r['origins'],'Mismos meses de prueba para '.$m);
$changed=$p;$changed['records']['2026-11']['value']=900000;
$future=F::calculate($changed);$a=array_column($r['models']['trend']['errors'],null,'date');$b=array_column($future['models']['trend']['errors'],null,'date');$near($a['2026-05']['prediction'],$b['2026-05']['prediction'],'Cambiar un mes futuro no cambia pronosticos retrospectivos anteriores');
$missing=$p;$missing['records']['2026-11']['value']=null;$none=F::calculate($missing);$check($none['december']===null&&$none['selected']['annual']===null,'No comprime un hueco saltando noviembre');
$estimated=$p;$estimated['records']['2026-05']['kind']='estimate';$e=F::calculate($estimated);$check(!in_array('2026-05',$e['origins'],true)&&!in_array('2026-06',$e['origins'],true),'Estimados no son objetivo ni entrenamiento real de la prueba siguiente');
$actual=$p;$actual['records']['2026-12']['value']=2000;$actual['records']['2026-12']['kind']='real';$ar=F::calculate($actual);$check($ar['december']===null&&end($ar['origins'])==='2026-12','Diciembre real reemplaza cierre calculado y permite evaluacion');
$zero=F::defaults(2026);foreach($zero['records']as&$row)$row['value']=0.;unset($row);$zr=F::calculate($zero);$near($zr['selected']['annual'],0,'Cero real no es ausencia');$check($zr['models']['mean']['metrics']['wape']===null,'WAPE con base cero no inventa porcentaje');
$few=F::defaults(2026);foreach(array_slice(array_keys($few['records']),-17)as$date)$few['records'][$date]['value']=100.;$check(F::calculate($few)['recommended']===null,'Cinco pruebas no recomiendan ganador');
$reject=static function(callable $f,$why)use($check){try{$f();$check(false,$why);}catch(InvalidArgumentException $e){$check(true,$why);}};
$bad=$p;$bad['alpha']=0;$reject(fn()=>F::validate($bad,2026),'Alfa invalido');$bad=$p;$bad['records']['2021-12']=['value'=>1];$reject(fn()=>F::validate($bad,2026),'Anio fuera de ventana');$bad=$p;$bad['records']['2023-01']['value']=-1;$reject(fn()=>F::validate($bad,2026),'Negativo necesita observaciones');
$high=$p;$high['growth_pct']=500;$high=F::validate($high,2026);$highResult=F::calculate($high);
$near($highResult['models']['analyst']['annual'],102600,'500 % equivale a seis veces la base anual');
$near(array_sum($highResult['models']['analyst']['budget_months']),102600,'Crecimiento alto conserva los doce meses y su total');
$high['growth_pct']=735.25;$high=F::validate($high,2026);$near(F::calculate($high)['models']['analyst']['annual'],142827.75,'Acepta crecimientos altos con decimales');
$high['growth_pct']=1000001;$reject(fn()=>F::validate($high,2026),'Rechaza porcentajes fuera del límite numérico');
$high=$p;foreach($high['records']as&$row)$row['value']=1e12;unset($row);$high['growth_pct']=1000000;$reject(fn()=>F::calculate(F::validate($high,2026)),'Importe anual excesivo se rechaza antes de distribuir centavos');
$file=tempnam(sys_get_temp_dir(),'billing-csv-');try{
file_put_contents($file,"\xEF\xBB\xBFanio;mes;valor;tipo;observaciones\n2026;11;1.000.000,50;real;Cierre confirmado\n2026;12;2000000;estimado;Estimacion manual\n");$import=F::csv($file,F::defaults(2026),false);$near($import['plan']['records']['2026-11']['value'],1000000.5,'CSV formato colombiano');$check($import['plan']['records']['2026-12']['kind']==='estimate'&&count($import['changes'])===2,'CSV conserva tipos y propone diferencias');$reject(fn()=>F::csv($file,$import['plan'],false),'No reemplaza dato existente sin instruccion');
file_put_contents($file,"anio,mes,valor,tipo,observaciones\n2026,11,1234.50,real,Referencia\n2026,11,456,real,Duplicado\n");$reject(fn()=>F::csv($file,F::defaults(2026),false),'CSV duplicado no se aplica parcialmente');
}finally{unlink($file);}
$check(array_keys(Academy::methods())===array_keys(F::METHODS),'Todos los metodos tienen academia');
echo "OK: $checks comprobaciones de pronosticos, ausencia, estimaciones, evaluacion sin fuga y CSV.\n";
