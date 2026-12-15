<?php
declare(strict_types=1);
require __DIR__.'/rental_provisional_payroll_test.php';
use App\Services\{PayrollSolidarityService as Solidarity,PayrollDeductionBudgetService as Deductions,MonthlyPayrollService as Payroll};
$check(Solidarity::rate(3999.,1000.,'2027-04','pending')===0.,'Low IBC needs no guessed regime');
$check(Solidarity::rate(4000.,1000.,'2027-04','pending')===null,'Threshold requires regime');
foreach([[4,1.5],[7,1.8],[11,2.5],[19,2.8],[20,2.8],[20.01,3.]] as [$multiple,$rate])$check(Solidarity::rate($multiple*1000,1000.,'2027-04','reform')===$rate,'New scale boundary '.$multiple);
$check(Solidarity::rate(4500.,1000.,'2027-03','reform')===1.,'Before April retains earlier scale');
$check(Solidarity::rate(4500.,1000.,'2027-04','legacy')===1.,'Transition retains earlier scale');
$check(Solidarity::rate(4500.,1000.,'2027-04','provisional_reform')===1.5,'Explicit budget hypothesis');
$accounts=['salud_trabajador'=>'23700601','pension_trabajador'=>'23803001','solidaridad'=>'23700501'];
foreach($accounts as $code)$catalog[$code]=['name'=>'Pasivo de prueba'];
$saved=$monthly;
foreach($saved as &$s){$s['plan']['people'][0]['salary_mode']='directo';$s['plan']['people'][0]['salary']=9000000.;$s['plan']['people'][0]['withholding']=12345.;}unset($s);
$saved=json_decode(json_encode($saved,JSON_THROW_ON_ERROR),true,512,JSON_THROW_ON_ERROR);
$candidates=Deductions::candidates($saved,2027,$catalog,null,$salesSnap,$snapshot);
$check(isset($candidates['p1']),'Candidate based on effective IBC including commissions');
$choices=array_fill_keys(array_keys($candidates),'provisional_reform');
$targets=Deductions::prepare($saved,2027,$catalog,null,$salesSnap,$snapshot,$accounts,$choices);
foreach($targets as $m=>$t){
    $before=Payroll::calculate($saved[$m]['plan'],2027,$m,$catalog,null,$salesSnap,$snapshot);
    $after=Payroll::calculate($t['plan'],2027,$m,$catalog,null,$salesSnap,$snapshot);
    $check($after['totals']['cost_total']===$before['totals']['cost_total'],'Costs unchanged month '.$m);
    $check($after['components']['comisiones']===$before['components']['comisiones'],'Sales and rental commissions unchanged');
    $check($t['plan']['people'][0]['withholding']===12345.,'Tax withholding preserved');
    foreach($after['lines'] as $l)$check($l['net_fixed']!==null,'Net complete for '.$l['name'].' month '.$m);
    $check($after['lines'][0]['components']['solidaridad']>0.,'Solidarity for high IBC');
    $check($after['lines'][0]['applied_rates']['solidaridad']===($m<4?1.:1.5),'Date-specific chosen scale');
}
$bad=$accounts;$bad['salud_trabajador']='51056905';try{Deductions::prepare($saved,2027,$catalog,null,$salesSnap,$snapshot,$bad,$choices);throw new RuntimeException('Expense account accepted');}catch(InvalidArgumentException){}
try{Deductions::prepare($saved,2027,$catalog,null,$salesSnap,$snapshot,$accounts,[]);throw new RuntimeException('Missing regime accepted');}catch(InvalidArgumentException){}
$manual=$saved;$manual[4]['plan']['people'][0]['solidarity_override']=1.25;
$t=Deductions::prepare($manual,2027,$catalog,null,$salesSnap,$snapshot,$accounts,$choices);
$check(Payroll::calculate($t[4]['plan'],2027,4,$catalog,null,$salesSnap,$snapshot)['lines'][0]['applied_rates']['solidaridad']===1.25,'Manual individual rate preserved');
echo "OK: solidarity boundaries, dates, annual net, retained commissions, expense separation and manual overrides.\n";
