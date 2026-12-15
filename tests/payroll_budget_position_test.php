<?php
declare(strict_types=1);
require __DIR__.'/rental_provisional_payroll_test.php';
use App\Services\PayrollBudgetPositionService as Position;
use App\Services\MonthlyPayrollService as Payroll;
$saved=$monthly;
foreach($saved as &$s){$s['plan']['parameters']['previous_minimum']=1750905.;$s['plan']['parameters']['ipc_pct']=10.;$s['plan']['parameters']['minimum']=1925995.50;}unset($s);
$id='position-'.str_repeat('a',32);
$saved[2]['plan']['parameters']['ipc_pct']=null;
$added=Position::prepare($saved,2027,$catalog,$id,'Auxiliar de Mantenimiento','p1','2027-01-01',6.96,1925995.50);
$after=[];
foreach($added as $m=>$t){
    $after[$m]=['id'=>$m+100,'plan'=>$t['plan']];
    $check(count($t['plan']['people'])===5,'One new position per month');
    $check(array_slice($t['plan']['people'],0,4)===$saved[$m]['plan']['people'],'Existing people and commissions untouched');
    $person=array_column($t['plan']['people'],null,'id')[$id];
    $check(Payroll::salary($person,$t['plan']['parameters'])===1925995.5 && $person['commission_amount']===0.,'Projected minimum and no commercial commission');
}
$group=['reference_year'=>2026,'base_minimum'=>1750905.,'increase_pct'=>10.,'headcount'=>[4=>17,8=>18,12=>19]];
$costs=Position::costs($after,2027,$catalog,$group,$salesSnap,$snapshot);
$check($costs[$id]['annual']['salary']===23111946.,'Twelve salaries reconcile');
$check($costs[$id]['annual']['commission']===0.,'No commissions attributed to auxiliary');
$check($costs[$id]['annual']['contributions']>0. && $costs[$id]['annual']['provisions']>0.,'Contributions and provisions present');
$check($costs[$id]['annual']['total']===round(array_sum(array_column($costs[$id]['months'],'total')),2),'Annual total is sum of twelve months');
try{Position::prepare($after,2027,$catalog,$id,'Auxiliar de Mantenimiento','p1','2027-01-01',6.96,1925995.50);throw new RuntimeException('Duplicate accepted');}catch(InvalidArgumentException){}
echo "OK: annual position, preservation, salary, costs and duplicate protection.\n";
