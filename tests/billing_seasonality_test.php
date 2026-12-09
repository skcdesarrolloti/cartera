<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BillingForecastService as F,BillingSeasonalityService as S,BillingGrowthSignalService as G};
$n=0;$check=static function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};$near=static fn($a,$b)=>abs($a-$b)<1e-8;
$p=F::defaults(2026);foreach($p['records']as$date=>&$row){$y=(int)substr($date,0,4);$m=(int)substr($date,5);if($y===2023)$row['value']=$m===1?12.:8.;if($y===2024)$row['value']=$m===1?300.:100.;}unset($row);
$profile=S::profile($p['records'],2026);$check(count($profile['years'])===2&&count($profile['excluded'])===2,'Solo años completos reales');
$check($near($profile['weights'][1],(.12+300/1400)/2),'Promedia participaciones por año, sin dominar año mayor');
$check($near(array_sum($profile['weights']),1.),'Doce pesos suman 100 %');
$allocated=S::allocate(1234.57,$profile['weights']);$check(count($allocated)===12&&$near(array_sum($allocated),1234.57),'Distribución conserva total hasta centavo');
$check($near(array_sum(S::allocate(.01,$profile['weights'])),.01)&&array_sum(S::allocate(0.,$profile['weights']))===0,'Casos un centavo y total cero');
$check(count(array_filter(S::allocate(null,$profile['weights']),static fn($v)=>$v===null))===12,'Sin presupuesto no inventa importes');
$p['records']['2024-02']['kind']='estimate';$check(count(S::profile($p['records'],2026)['years'])===1,'No usa estimaciones como perfil real');$p['records']['2024-02']['kind']='real';$p['records']['2024-02']['value']=-1.;$check(count(S::profile($p['records'],2026)['years'])===1,'Ajustes negativos requieren revisión, no pesos negativos');
$p=F::defaults(2026);$p['growth_pct']=25.;foreach($p['records']as$date=>&$row){$m=(int)substr($date,5);$row['value']=100.+$m;}unset($row);$native=F::calculate($p);$p['allocation_mode']='seasonal';$seasonal=F::calculate($p);
foreach(F::METHODS as$key=>$_){$check($native['models'][$key]['annual']===$seasonal['models'][$key]['annual']&&$native['models'][$key]['metrics']===$seasonal['models'][$key]['metrics'],'No cambia total ni atribuye errores a distribución '.$key);$check($near(array_sum($seasonal['models'][$key]['budget_months']),$seasonal['models'][$key]['annual']),'Reconcilia doce meses '.$key);}
$check(count($seasonal['seasonality']['years'])===4,'Incluye año base solo cuando tiene doce reales');
$check(G::classify(null)['state']==='pending'&&G::classify(-.01)['state']==='loss'&&G::classify(0.)['state']==='red','Gris, pérdida real y cero');
$check(G::classify(.01)['state']==='yellow'&&G::classify(2.)['state']==='yellow'&&G::classify(2.01)['state']==='green','Umbrales amarillo y verde explícitos');
echo "OK: $n comprobaciones de participación, reparto, error original y semáforo.\n";
