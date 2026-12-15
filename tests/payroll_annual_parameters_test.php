<?php
declare(strict_types=1);
require __DIR__.'/payroll_pension_status_test.php';
use App\Services\{MonthlyPayrollService as Payroll,PayrollAnnualParametersService as Annual};
$input=['previous_minimum'=>1750905,'ipc_pct'=>10.1,'previous_transport'=>249095,'transport_increase_pct'=>(294254/249095-1)*100];
$saved=$retiredSaved;
foreach($saved as &$s){$s['plan']['people'][1]['salary_mode']='directo';$s['plan']['people'][1]['salary']=$s['plan']['parameters']['minimum'];}unset($s);
$updated=Annual::prepare($saved,2027,$catalog,$input);
foreach($updated as $m=>$t){
    $p=$t['plan'];$check($p['parameters']['minimum']===1927746.&&$p['parameters']['transport']===294254.,'Announced amounts reconciled month '.$m);
    $check($p['people'][0]['pension_status']==='retired_old_age','Pensioner exemption preserved');
    $check(Payroll::salary($p['people'][1],$p['parameters'])===1927746.,'Direct minimum position follows shared parameter');
    $before=Payroll::calculate($saved[$m]['plan'],2027,$m,$catalog,null,$salesSnap,$snapshot);$after=Payroll::calculate($p,2027,$m,$catalog,null,$salesSnap,$snapshot);
    $check($before['components']['comisiones']===$after['components']['comisiones'],'Roberto and rental commissions unchanged');
    $check($p['people'][0]['salary']===$saved[$m]['plan']['people'][0]['salary'],'Higher salary unchanged');
    $p['parameters']['transport_increase_pct']=0.;$p=Payroll::validate($p,$catalog);
    $check($p['parameters']['transport']===249095.&&$p['parameters']['minimum']===1927746.,'Transport percentage independent of salary');
    $p['parameters']['ipc_pct']=0.;$p['parameters']['transport_increase_pct']=20.;$p=Payroll::validate($p,$catalog);
    $check($p['parameters']['minimum']===1750905.&&$p['parameters']['transport']===298914.,'Salary percentage independent of transport');
    $roundtrip=Payroll::validate(json_decode(json_encode($t['plan']),true),$catalog);
    $check($roundtrip['parameters']===$t['plan']['parameters'],'Parameters persist');
}
echo "OK: independent annual minimum/transport, announced rounding, direct minimum position, retained pension status and commissions.\n";
$prior=[];foreach($updated as $m=>$t)$prior[$m]=['id'=>100+$m,'plan'=>$t['plan']];
$ref=Annual::reference($prior);
$check($ref===['version'=>112,'previous_minimum'=>1927746.,'previous_transport'=>294254.],'Next year takes December final values, not old bases');
$form=Annual::formValues(Payroll::defaults(2028,$catalog),2028,$ref);
$check($form['ipc_pct']===null&&$form['transport_increase_pct']===null,'Never guesses or reuses next-year percentages');
$check($form['previous_minimum']===1927746.&&$form['previous_transport']===294254.,'Only percentages need typing in next year');
$check(Annual::reference(array_diff_key($prior,[12=>true]))===null,'No December means pending bases');
$next=Annual::prepare($prior,2028,$catalog,array_replace($form,['ipc_pct'=>5,'transport_increase_pct'=>7]));
$check($next[1]['plan']['parameters']['minimum']===2024133.&&$next[1]['plan']['parameters']['transport']===314852.,'Two future percentages applied to correct bases');
$savedForm=Annual::formValues($next[1]['plan'],2028,$ref);
$check($savedForm['ipc_pct']===5.&&$savedForm['transport_increase_pct']===7.,'Saved next-year percentages persist');
$copied=Annual::formValues($updated[1]['plan'],2028,$ref);
$check($copied['ipc_pct']===null,'Copied previous-year parameters do not compound wrong year');
echo "OK: future-year automatic December bases and separate persistent percentages.\n";
