<?php
declare(strict_types=1);
require __DIR__.'/rental_advisor_rates_test.php';
use App\Services\RentalAdvisorRateService as Rates;
$record=['months'=>[1=>0,2=>10,3=>10,4=>10,5=>10,6=>80,7=>null],'measure'=>'median','excluded'=>[]];
$stats=Rates::statistics($record);
$check($stats['raw']['n']===5&&$stats['raw']['mean']===24.&&$stats['zeros']===1,'Only positive historical rates included');
$check($stats['raw']['median']===10.&&$stats['selected']===10.,'Median selected');
$check($stats['outliers']===[6]&&$stats['lower']===10.&&$stats['upper']===10.,'Tukey fences identify extreme rate with zero IQR');
$record['excluded']=[6];$stats=Rates::statistics($record);
$check($stats['filtered']['mean']===10.&&$stats['filtered']['sd']===0.&&$stats['filtered']['cv']===0.,'Manual exclusion updates selected sample');
$check($stats['raw']['mean']===24.&&$stats['outliers']===[6],'Original sample and fences preserved after exclusion');
$record['measure']='geometric';$record['months']=[1=>4,2=>16,3=>0];$record['excluded']=[];$stats=Rates::statistics($record);
$check(abs($stats['selected']-8.)<1e-12&&$stats['raw']['mean']===10.,'Geometric and arithmetic means differ correctly');
$check(abs($stats['filtered']['sd']-sqrt(72))<1e-12&&abs($stats['filtered']['cv']-sqrt(72)*10)<1e-10,'Sample SD and coefficient of variation');
$check($stats['lower']===null&&$stats['upper']===null,'Small sample has no outlier fences');
$check(Rates::statistics(['months'=>[1=>0,2=>null]])['selected']===null,'No usable rates stays pending');
$check(Rates::statistics(['months'=>[1=>5]])['filtered']['sd']===null,'Single observation has no sample SD');
$advisor=$monthly['advisors'][0];$advisor['payroll_rate_mode']='history';$advisor['payroll_reference_year']=2026;$advisor['payroll_rate_history'][2026]=$record;
$validated=Rates::validate($advisor);$check(Rates::resolve($validated,2027)['months'][2]>7.999999,'Selected geometric mean reaches projected rates');
$advisor['payroll_rate_history'][2026]['excluded']=[1,2];$check(Rates::resolve(Rates::validate($advisor),2027)['months'][1]===null,'All positive rates excluded stays pending');
foreach([['measure'=>'invalid'],['excluded'=>[13]],['excluded'=>[1.5]]]as$bad){try{Rates::validate(['payroll_rate_history'=>[2026=>array_replace($record,$bad)]]);$check(false,'Invalid statistical choice accepted');}catch(InvalidArgumentException){$check(true,'Invalid statistical configuration rejected');}}
echo "OK: central tendency, dispersion, outlier fences, exclusions and payroll reference.\n";
