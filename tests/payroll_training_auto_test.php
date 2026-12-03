<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/payroll_monthly_inputs_test.php';

use App\Services\{MonthlyPayrollService as Payroll, PayrollCopyService, PayrollComponentAcademy};

$case=$uniformPlan; $case['people'][0]['training']=999999;
$normalized=Payroll::validate($case,$catalog);
check($normalized['schema']===5&&!array_key_exists('training',$normalized['people'][0]),'Nueva captura no admite importe manual de capacitacion');
$calculateTraining=static fn(array $p):array=>Payroll::calculate(Payroll::validate($p,$catalog),2026,1,$catalog)['lines'][0];
$automatic=$calculateTraining($case);
near($automatic['components']['capacitacion'],30000,'Uno por ciento de basico tres millones');
$legacy=$normalized; $legacy['schema']=4; $legacy['people'][0]['training']=0;
$withoutTraining=Payroll::calculate($legacy,2026,1,$catalog)['lines'][0];
near($automatic['cost_fixed']-$withoutTraining['cost_fixed'],30000,'Solo aumenta el costo empresarial');
foreach(['ibc','benefits_base','vacations_base','gross_fixed','net_fixed','deductions','employer_contributions','provisions'] as $field) near($automatic[$field],$withoutTraining[$field],'Capacitacion no cambia '.$field);
foreach(['prima','cesantias','intereses','vacaciones','salud_empresa','pension_empresa','arl'] as $field) near($automatic['components'][$field],$withoutTraining['components'][$field],'Capacitacion no incrementa '.$field);
$variant=$case; $variant['people'][0]['days']=15;
near($calculateTraining($variant)['components']['capacitacion'],15000,'Capacitacion proporcional a quince dias');
$variant['people'][0]['days']=0;
near($calculateTraining($variant)['components']['capacitacion'],0,'Sin actividad no genera capacitacion');
$variant=$case; $variant['people'][0]['salary']=null;
check($calculateTraining($variant)['components']['capacitacion']===null,'Sin salario queda pendiente');
$variant=$case; $variant['people'][0]['extras']=1000000; $variant['people'][0]['commission_amount']=500000; $variant['people'][0]['commission_pending']=false;
near($calculateTraining($variant)['components']['capacitacion'],30000,'Comisiones y recargos no aumentan reserva del basico');
$variant=$case; $variant['people'][0]['salary_mode']='incremento'; $variant['people'][0]['base_salary']=3000000; $variant['people'][0]['increase_pct']=12.5;
near($calculateTraining($variant)['components']['capacitacion'],33750,'Aumento individual recalcula capacitacion');
$legacy['people'][0]['training']=12345;
near(Payroll::calculate($legacy,2026,1,$catalog)['lines'][0]['components']['capacitacion'],12345,'Historial antiguo conserva importe manual');
near(Payroll::calculate(Payroll::forBudget($legacy,$catalog),2026,1,$catalog)['lines'][0]['components']['capacitacion'],30000,'Presupuesto vigente aplica politica automatica');
check($legacy['schema']===4&&$legacy['people'][0]['training']===12345,'Adaptar presupuesto no reescribe version anterior');
$variant=$case; $variant['training_courses']='Curso de servicio al cliente · abril · costo orientativo $400.000';
$withCourses=$calculateTraining($variant);
near($withCourses['cost_fixed'],$automatic['cost_fixed'],'Agenda informativa no suma otro costo');
$copy=PayrollCopyService::forMonth(Payroll::validate($variant,$catalog),2026,8,false);
check($copy['training_courses']===$variant['training_courses'],'Copia conserva agenda sin importe adicional');
$variant['training_courses']=str_repeat('a',10001);
rejects(fn()=>Payroll::validate($variant,$catalog),'Agenda excesiva rechazada');
$variant=$normalized; $variant['parameters']['rates']['salud_empresa']=7.75;
check(str_contains(PayrollComponentAcademy::all($variant)['salud_empresa']['base'],'7,75 %'),'Academia muestra tarifa configurada del periodo');
check(str_contains(PayrollComponentAcademy::all($normalized)['capacitacion']['base'],'1 %'),'Academia muestra politica de capacitacion');
echo "OK: $checks comprobaciones acumuladas con capacitacion automatica.\n";
