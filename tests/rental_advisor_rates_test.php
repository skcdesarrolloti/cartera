<?php
declare(strict_types=1);
require __DIR__.'/rental_advisor_payroll_test.php';
use App\Services\RentalAdvisorRateService as Rates;
use App\Services\RentalAdvisorPayrollService as R;
$n=0;$check=static function($ok,$message)use(&$n){$n++;if(!$ok)throw new RuntimeException($message);};
$changed=$p;$changed['advisors'][0]['payroll_rate_mode']='history';$changed['advisors'][0]['payroll_reference_year']=2026;$changed['advisors'][0]['payroll_rate_history']=[2026=>['months'=>[1=>10,2=>20,3=>0],'notes'=>'Matriz real de cumplimiento 2026']];$changed=App\Services\BusinessAdvisorAllocationService::validate($changed);$rates=Rates::resolve($changed['advisors'][0],2027);
$check($rates['history']['average']===10.&&$rates['history']['filled']===3&&!$rates['history']['complete'],'Zeros included; missing months excluded and provisional coverage visible');
$check(count(array_unique($rates['months']))===1&&$rates['months'][12]===10.,'Historical average applied to every projected month');
$hist=R::calculate($changed,$a);$check($hist['annual']===$c['annual'],'Annual ten percent reference preserves old payroll totals');
$monthly=$changed;$monthly['advisors'][0]['payroll_rate_mode']='monthly';$monthly['advisors'][0]['payroll_rate_months']=array_fill(1,12,10.);$monthly['advisors'][0]['payroll_rate_months'][2]=20.;$monthly=App\Services\BusinessAdvisorAllocationService::validate($monthly);$var=R::calculate($monthly,$a);$check($var['employees']['p1'][2]===2000000.&&$var['annual']===$c['annual']+1000000.,'February uses its own rate and annual amount reconciles');
$blank=$monthly;$blank['advisors'][0]['payroll_rate_months'][2]=null;$check(R::calculate($blank,$a)['annual']===null,'Missing monthly rate is not replaced by an annual average');
$inactive=$monthly;$inactive['advisors'][1]['payroll_rate_mode']='monthly';$inactive['advisors'][1]['payroll_rate_months']=array_fill(1,12,null);foreach([2,3,4]as$m)$inactive['advisors'][1]['payroll_rate_months'][$m]=15.;$check(!R::calculate($inactive,$a)['issues'],'No rate required on months with zero business');
$snapshot=['id'=>90,'plan'=>$monthly,'result'=>$a];$frozen=R::frozen($snapshot);$check(R::amounts($frozen)===R::amounts($snapshot),'Frozen payroll source preserves rates and history');
$before=serialize([$monthly,$a]);$repeat=R::calculate($monthly,$a);$check($repeat===$var&&serialize([$monthly,$a])===$before,'Repeated calculation does not mutate or duplicate');
$next=$monthly;$next['advisors'][0]['payroll_reference_year']=2027;$next['advisors'][0]['payroll_rate_mode']='history';$next['advisors'][0]['payroll_rate_history'][2027]=['months'=>array_fill(1,12,12.),'notes'=>'Real 2027'];$check(Rates::resolve($next['advisors'][0],2028)['months'][1]===12.,'Future year uses explicit historical reference');
foreach([['payroll_rate_months'=>[1=>101]],['payroll_rate_months'=>[13=>10]],['payroll_rate_mode'=>'other'],['payroll_rate_mode'=>'history','payroll_reference_year'=>null]]as$bad){try{Rates::validate($bad);$check(false,'Invalid rate accepted');}catch(InvalidArgumentException){$check(true,'Invalid configuration rejected');}}
$paycalc=App\Services\MonthlyPayrollService::calculate($payroll,2027,2,$catalog,null,$salesSnap,$snapshot);$check($paycalc['components']['comisiones']['amount']===300000.,'Sales commission preserved');$check($paycalc['components']['extras']['amount']===3700000.,'Monthly rental rate applied once with other extras');
echo "OK: $n comprobaciones de tasas históricas, promedio, proyección mensual, años futuros y nómina.\n";
