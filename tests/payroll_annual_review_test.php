<?php
declare(strict_types=1);
require __DIR__.'/payroll_annual_parameters_test.php';
use App\Services\{PayrollAnnualParametersService as Annual,MonthlyPayrollService as Payroll,PayrollUniformBudgetService as Uniform};
$catalog['51053301']=['name'=>'INTERESES DE CESANTÍAS'];$review=[];
foreach($updated as $m=>$t){$p=$t['plan'];foreach($p['people'] as &$person){$person['salary_mode']='incremento';$person['base_salary']=3000000.;$person['increase_pct']=10.;$person['arl']=4.35;}unset($person);$p['people'][3]['role']='Auxiliar de Mantenimiento';$review[$m]=['id'=>$m,'plan'=>$p];}
$options=$input+['replace_individual_ten'=>'1','interest_account'=>'51053301','apply_arl_review'=>'1','consultants_arl'=>.522,'maintenance_arl'=>6.96];
$out=Annual::prepare($review,2027,$catalog,$options);
foreach($out as $m=>$t){
    $p=$t['plan'];$before=Payroll::calculate($review[$m]['plan'],2027,$m,$catalog,null,$salesSnap,$snapshot);$after=Payroll::calculate($p,2027,$m,$catalog,null,$salesSnap,$snapshot);
    $check($p['people'][0]['increase_pct']===10.1&&Payroll::salary($p['people'][0],$p['parameters'])===3303000.,'Salary increment 10 becomes 10.1 once');
    $check($p['people'][0]['arl']===.522&&$p['people'][3]['arl']===6.96,'Different risk scenarios by job nature');
    $check(str_contains($p['people'][0]['notes'],'Hipótesis'),'Risk hypothesis documented');
    $check($p['accounts']['intereses']==='51053301','Interest account changed once');
    $check($before['components']['comisiones']===$after['components']['comisiones'],'Commercial commissions preserved');
    $check($after['components']['intereses']['code']==='51053301','Calculated interest goes to requested account');
    $check($p['people'][0]['pension_status']==='retired_old_age','Retired status preserved');
}
$uniform=Uniform::calculateHeadcount(['enabled'=>true,'reference_year'=>2026,'base_minimum'=>1750905,'increase_pct'=>10.1,'round_minimum'=>true,'headcount'=>[4=>17,8=>18,12=>19]]);
$check($uniform['annual']===10409828.4,'Uniform uses real minimum 1927746 and existing delivery counts');
echo "OK: annual salary correction, non-duplicated interest destination, documented ARL hypotheses and exact minimum in uniforms.\n";
