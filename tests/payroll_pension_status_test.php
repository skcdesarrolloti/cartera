<?php
declare(strict_types=1);
require __DIR__.'/payroll_deduction_budget_test.php';
use App\Services\{PayrollPensionStatusService as Status,MonthlyPayrollService as Payroll,PayrollDeductionBudgetService as Deductions,PayrollBudgetPositionService as Position};
$saved=[];
foreach($targets as $m=>$t)$saved[$m]=['id'=>$m,'plan'=>$t['plan']];
// A stale manual solidarity rate must not revive pension contributions for a pensioner.
$saved[4]['plan']['people'][0]['solidarity_override']=1.25;
$retired=Status::prepare($saved,2027,$catalog,null,$salesSnap,$snapshot,'p1','Confirmado por el titular: pensión de vejez, 15/12/2026; certificado por incorporar.');
foreach($retired as $m=>$t){
    $before=Payroll::calculate($saved[$m]['plan'],2027,$m,$catalog,null,$salesSnap,$snapshot);
    $after=Payroll::calculate($t['plan'],2027,$m,$catalog,null,$salesSnap,$snapshot);
    $old=array_column($before['lines'],null,'id')['p1'];$new=array_column($after['lines'],null,'id')['p1'];
    foreach(['pension_empresa','pension_trabajador','solidaridad'] as $k)$check($new['components'][$k]===0.&&$new['applied_rates'][$k]===0.,'Pensioner exemption month '.$m.' '.$k);
    $check($new['components']['salud_trabajador']===$old['components']['salud_trabajador'],'Health retained');
    $check(abs($after['totals']['employer_contributions']-($before['totals']['employer_contributions']-$old['components']['pension_empresa']))<.011,'Only patronal pension reduces employer contributions');
    foreach($before['components'] as $k=>$component)if($component['kind']==='gasto'&&$k!=='pension_empresa')$check($after['components'][$k]===$component,'Other expense preserved: '.$k);
    $check(abs($new['net_fixed']-($old['net_fixed']+$old['components']['pension_trabajador']+$old['components']['solidaridad']))<.011,'Net excludes retired pension and solidarity');
    $check($after['components']['comisiones']===$before['components']['comisiones'],'Sales and rent source commissions preserved once');
    $check(!str_contains($t['plan']['people'][0]['notes'],'Hipótesis presupuestal'),'Prior hypothesis superseded');
    $reloaded=Payroll::validate(json_decode(json_encode($t['plan']),true),$catalog);
    $check($reloaded['people'][0]['pension_status']==='retired_old_age','Pension status persists serialization');
}
$retiredSaved=[];foreach($retired as $m=>$t)$retiredSaved[$m]=['id'=>$m,'plan'=>$t['plan']];
$check(!isset(Deductions::candidates($retiredSaved,2027,$catalog,null,$salesSnap,$snapshot)['p1']),'No transition question for retired employee');
$again=Status::prepare($retiredSaved,2027,$catalog,null,$salesSnap,$snapshot,'p1','Confirmado por el titular: pensión de vejez, 15/12/2026; certificado por incorporar.');
$check($again[1]['plan']===$retired[1]['plan'],'Repeated application does not duplicate support or amounts');
$hired=Position::prepare($retiredSaved,2027,$catalog,'position-'.str_repeat('a',32),'Nuevo puesto de prueba','p1','2027-01-01',.522,2000000.);
$check(end($hired[1]['plan']['people'])['pension_status']==='contributor','New hire never inherits pensioner exemption');
try{Status::prepare($saved,2027,$catalog,null,$salesSnap,$snapshot,'missing','Confirmación válida del titular.');throw new RuntimeException('Unknown identity accepted');}catch(InvalidArgumentException){}
echo "OK: pensioner status, annual contributions, net, unchanged commissions, persistence and new hire isolation.\n";
