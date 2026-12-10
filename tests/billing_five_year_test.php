<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BillingForecastService as F,BillingSeasonalityService as S};
$n=0;$check=static function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};
$p=F::defaults(2026);$check(count($p['records'])===60&&array_key_first($p['records'])==='2022-01','Cinco años, sesenta meses cronológicos');
$i=0;foreach($p['records']as&$r)$r['value']=1000.+10*++$i;unset($r);
$p['records']['2026-12']['kind']='estimate';$p['selected']='analyst';$p['close_mode']='manual';$p['allocation_mode']='seasonal';$p['growth_pct']=25.;
$real=F::calculate($p);$p['seasonality_basis']='recent_four_provisional';$p=F::validate($p,2026);$r=F::calculate($p);
$check($r['training_months']===60&&$r['training_estimates']===1,'Proyección consulta cinco años con estimado identificado');
$check(array_keys($r['seasonality']['years'])===[2023,2024,2025,2026],'Promedio estacional usa cuatro años, no cinco');
$check($r['seasonality']['years'][2026]['provisional']&&$r['seasonality']['years'][2026]['estimated_months']===1,'Identifica 2026 provisional');
$check(!in_array('2026-12',$r['origins'],true),'Estimado no entra a prueba de error');
foreach(F::METHODS as$key=>$_){$check($r['models'][$key]['metrics']===$real['models'][$key]['metrics'],'Estacionalidad no altera error del método '.$key);}
$w=$r['seasonality']['weights'];$expected=0.;foreach($r['seasonality']['years']as$y)$expected+=$y['shares'][1]/4;
$check(abs($w[1]-$expected)<1e-12&&abs(array_sum($w)-1)<1e-12,'Promedio de cuatro participaciones y total cien por ciento');
$check(abs(array_sum($r['selected']['budget_months'])-$r['selected']['annual'])<.001&&$r['selected']['annual']===$real['selected']['annual'],'Distribución conserva total anual de meta');
$actual=$p;$actual['records']['2026-12']['kind']='real';$check(!F::calculate($actual)['seasonality']['years'][2026]['provisional'],'Diciembre real elimina condición provisional');
$missing=$p;$missing['records']['2026-11']['value']=null;$check(!isset(F::calculate($missing)['seasonality']['years'][2026]),'No admite mes faltante');
$early=$p;$early['records']['2026-11']['kind']='estimate';$check(!isset(F::calculate($early)['seasonality']['years'][2026]),'No convierte otros meses estimados en reales');
$legacy=$p;$legacy['records']=array_filter($legacy['records'],static fn($date)=>$date>='2023-01',ARRAY_FILTER_USE_KEY);unset($legacy['seasonality_basis']);
$upgraded=F::validate($legacy,2026);$check(count($upgraded['records'])===60&&$upgraded['records']['2022-01']['value']===null&&$upgraded['records']['2026-12']===$p['records']['2026-12'],'Amplía versiones antiguas conservando datos y diciembre');
$check($upgraded['seasonality_basis']==='real_only'&&!isset(F::calculate($upgraded)['seasonality']['years'][2026]),'No cambia presupuesto previo al consultar');
echo "OK: $n comprobaciones de cinco años y estacionalidad provisional de cuatro años.\n";
