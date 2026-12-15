<?php
declare(strict_types=1);
require __DIR__.'/rental_advisor_payroll_test.php';
use App\Services\{BusinessAdvisorAllocationService as Allocation,RentalAdvisorProvisionalPayrollService as Provisional,RentalAdvisorPayrollService as Rental,MonthlyPayrollService as Payroll,PayrollCopyService as Copy,BudgetAccountMatrixService as Matrix};
$plan=$p;$plan['payroll_account']='51051805';
foreach(['new1','new2']as$id){$a=$plan['advisors'][0];$a['id']=$id;$a['name']='Consultora provisional '.$id;$a['new']=true;$a['start']=2;$a['end']=12;$a['payroll_employee_id']='';$a['payroll_pct']=8.1554;$plan['advisors'][]=$a;}
$plan=Allocation::validate($plan);$allocation=Allocation::calculate($plan,$target);
$prepared=Provisional::prepare($plan,$allocation,$snapshots,2027,$catalog,'p1','2027-01-15');
$check(count($prepared['targets'])===12,'Twelve monthly plans prepared');
$check(count($prepared['targets'][1]['plan']['people'])===4,'Two provisional positions added');
$id=$prepared['plan']['advisors'][2]['payroll_employee_id'];
$person=array_column($prepared['targets'][1]['plan']['people'],null,'id')[$id];
$check(Copy::days($person,2027,1,30)===16.&&Copy::days($person,2027,2,30)===30.,'January prorated from 15th; February full month');
$check($person['commission_amount']===0.&&$person['extras']===0.&&$person['ibc_override']===null,'No copied commissions, novelties or manual overrides');
$check(Payroll::salary($person,$prepared['targets'][1]['plan']['parameters'])===3000000.,'Salary reference retained as editable hypothesis');
$snapshot=['id'=>900,'plan'=>$prepared['plan'],'result'=>$allocation];$r=Rental::calculate($snapshot['plan'],$allocation);
$check($r['employees'][$id][1]===0.&&$r['employees'][$id][2]>0.,'Commission starts February');
$snapshot['result']['rental_payroll']=$r;$monthly=[];
foreach($prepared['targets']as$m=>$t){$monthly[$m]=['id'=>$m,'plan'=>$t['plan']];$calc=Payroll::calculate($t['plan'],2027,$m,$catalog,null,$salesSnap,$snapshot);$check(abs($calc['components']['comisiones']['amount']-($r['months'][$m]+300000.))<.011,'Rental plus sales commission once in month '.$m);$check($calc['components']['extras']['amount']===200000.,'Other manual salary extras preserved separately');}
$matrix=(new Matrix)->build($catalog,[],$monthly,2027,[],['41559503'=>$salesSnap],$snapshot);
$check(abs($find($matrix,'51051805')['total']['value']-($r['annual']+3600000.))<.011,'Account 51051805 annual commission reconciles once');
$check($find($matrix,'51050605')['total']['value']>72000000.,'New positions increase annual basic salary');
$check($find($matrix,'51057005')['total']['value']>0.&&$find($matrix,'51053605')['total']['value']>0.,'Pension and benefits generated');
$reloaded=$monthly;$reloaded[2]['plan']['people'][2]['name']='Nombre definitivo';$second=Provisional::prepare($prepared['plan'],$allocation,$reloaded,2027,$catalog,'p1','2027-01-15');
$check(count($second['targets'][2]['plan']['people'])===4&&$second['targets'][2]['plan']['people'][2]['name']==='Nombre definitivo','Repeat does not duplicate or undo definitive name');
$check(Rental::calculate($second['plan'],$allocation)===$r,'Repeat preserves monthly commission values');
echo "OK: provisional positions, 12 months, stable identity, commissions and 5105 effects.\n";
