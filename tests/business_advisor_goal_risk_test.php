<?php
declare(strict_types=1);
require __DIR__.'/business_advisor_forecast_test.php';
use App\Services\BusinessAdvisorGoalRiskService as Risk;
$n=0;$check=static function($ok,$message)use(&$n){$n++;if(!$ok)throw new RuntimeException($message);};
$paths=[];for($i=0;$i<6;$i++)$paths[]=['origin'=>'2024-'.sprintf('%02d',$i+1),'start'=>'2024-'.sprintf('%02d',$i+1),'end'=>'2025-'.sprintf('%02d',$i),'count'=>$i%2?90:120,'canon'=>$i%2?150.:100.];
$fore=['models'=>['m'=>[]],'reference'=>['available'=>true,'risk_paths'=>$paths]];$assignment=['count'=>110,'canon'=>130.,'months'=>array_fill(1,12,['count'=>0,'canon'=>0.])];$before=serialize([$fore,$assignment]);$risk=Risk::assess($fore,$assignment);
$check($risk['available']&&$risk['cases']===6,'Six paired paths supported');
$check(abs($risk['percentages']['count']-50)<1e-8&&abs($risk['percentages']['canon']-50)<1e-8&&abs($risk['percentages']['both'])<1e-8,'Quantity and canon remain paired, simultaneous success not invented');
$check($risk['nonoverlap']===1,'Overlapping paths not counted as independent');
$check(serialize([$fore,$assignment])===$before,'Analysis never mutates allocation or pay');
$check(!Risk::assess(['models'=>[]],$assignment)['available'],'No probability invented for new consultant');
$check(!Risk::assess($fore,null)['available'],'Unknown assigned target stays pending');
$short=$fore;$short['reference']['risk_paths']=array_slice($paths,0,5);$check(!Risk::assess($short,$assignment)['available'],'Insufficient pairs stay pending');
$attached=Risk::attach($f,$r['advisors']);$check($attached['a']['assigned_sensitivity']['available'],'Real forecasting engine produces matched paths');
$check($attached['b']['assigned_sensitivity']['available'],'Four active months support personal scenarios');
$check($attached['new']['assigned_sensitivity']['status']==='hypothesis','New consultant is an explicit hypothesis');
$check(count($f['a']['reference']['risk_paths'])>=6,'Historical annual errors preserved');
$check(array_sum($f['b']['reference_months_count'])===$f['b']['reference']['count'],'Reference monthly quantity reconciles');
for($m=5;$m<=12;$m++)$check($f['b']['reference_months_count'][$m]===0&&(float)$f['b']['reference_months_canon'][$m]===0.,'No forecast assigned outside active months');
// A test window begins in December, but January-April must use calendar errors, not its first four positions.
$test=['origin'=>'2024-11','start'=>'2024-12','end'=>'2025-11','months'=>[]];foreach([12,1,2,3,4,5,6,7,8,9,10,11]as$m)$test['months'][]=['date'=>($m===12?'2024':'2025').'-'.sprintf('%02d',$m),'error'=>$m*1e6];
$counts=['annual_tests'=>[$test],'months'=>array_fill(1,12,10e6)];$values=['annual_tests'=>[$test],'months'=>array_fill(1,12,100.)];$method=new ReflectionMethod(App\Services\BusinessAdvisorForecastService::class,'paths');$cases=$method->invoke(null,$counts,$values,[1,2,3,4]);
$check($cases[0]['count']===50,'Calendar-month matching gives 4x10 + errors 1+2+3+4');
$check($cases[0]['canon']===10000400.,'Same dated value errors kept paired');
echo "OK: $n comprobaciones de sensibilidad individual, calendario, asignación y conservación.\n";
