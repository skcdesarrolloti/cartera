<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/payroll_simple_grid_test.php';

use App\Services\{MonthlyPayrollService as Payroll, PayrollMonthlyInputsService as Inputs, PayrollCopyService};

$originPlan = Payroll::validate($uniformPlan, $catalog);
$augustPlan = $originPlan; $augustPlan['people'][0]['salary'] = 3200000; $augustPlan['people'][0]['arl'] = 2.436;
$snapshots = [1 => ['id'=>11,'plan'=>$originPlan], 8=>['id'=>18,'plan'=>$augustPlan]];
$originHash = PayrollCopyService::fingerprint($originPlan);
$changes = [4=>['p1'=>['commission'=>500000,'uniform'=>320000]],8=>['p1'=>['commission'=>200000,'uniform'=>450000]],12=>['p1'=>['commission'=>null,'uniform'=>null]]];
$expected = [4=>0,8=>18,12=>0];
$targets = Inputs::prepare($snapshots,1,11,$originPlan,$changes,$expected,2026,$catalog);
check(array_keys($targets)===[4,8,12], 'Cuadro prepara solo los meses editados');
near($targets[4]['plan']['people'][0]['commission_amount'],500000,'Comision de abril independiente');
near($targets[8]['plan']['people'][0]['commission_amount'],200000,'Comision de agosto independiente');
near($targets[8]['plan']['people'][0]['salary'],3200000,'No cambia salario del mes existente');
near($targets[8]['plan']['people'][0]['arl'],2.436,'No cambia ARL del mes existente');
$aprilLine = Payroll::calculate($targets[4]['plan'],2026,4,$catalog)['lines'][0];
$augustLine = Payroll::calculate($targets[8]['plan'],2026,8,$catalog)['lines'][0];
near($aprilLine['components']['salud_empresa'],297500,'Comision mensual recalcula salud');
near($aprilLine['components']['dotacion'],320000,'Precio propio de entrega de abril');
near($augustLine['components']['dotacion'],450000,'Precio propio de entrega de agosto');
$decemberLine = Payroll::calculate($targets[12]['plan'],2026,12,$catalog)['lines'][0];
check($decemberLine['components']['dotacion']===null,'Dotacion vacia permanece pendiente pese al precio global');
check($decemberLine['cost_total']===null,'Costo anual no completa valores pendientes');
check(PayrollCopyService::fingerprint($originPlan)===$originHash,'Preparar cuadro no modifica origen');
$table = Inputs::table($snapshots,1);
check(count($table['people'][0]['months'])===12,'Cuadro incluye los doce meses');
check($table['people'][0]['months'][4]['enabled']&&!$table['people'][0]['months'][4]['exists'],'Mes ausente editable desde plantilla');
check($table['people'][0]['months'][4]['uniform']===null,'No presenta un precio de otro mes como guardado');
$sameMonth = Inputs::prepare($snapshots,1,11,$originPlan,[1=>['p1'=>['commission'=>100000]]],[1=>11],2026,$catalog);
near($sameMonth[1]['plan']['people'][0]['commission_amount'],100000,'Permite actualizar el mes consultado');
$draft = $originPlan; $draft['people'][0]['salary']=3100000;
$withDraft = Inputs::prepare($snapshots,1,11,$draft,[4=>['p1'=>['uniform'=>350000]]],[4=>0],2026,$catalog);
check(array_keys($withDraft)===[1,4],'Combina cambios del origen y del cuadro sin perder la captura');
near($withDraft[1]['plan']['people'][0]['salary'],3100000,'Conserva salario editado del origen');
check($withDraft[4]['plan']['people'][0]['commission_amount']===null,'Mes por crear inicia comisiones pendientes');
$zero = Inputs::prepare($snapshots,1,11,$originPlan,[4=>['p1'=>['uniform'=>0,'commission'=>0]]],[4=>0],2026,$catalog);
near(Payroll::calculate($zero[4]['plan'],2026,4,$catalog)['lines'][0]['components']['dotacion'],0,'Cero explicito es un presupuesto definido');
rejects(fn()=>Inputs::prepare($snapshots,1,11,$originPlan,[5=>['p1'=>['uniform'=>100]]],[5=>0],2026,$catalog),'Rechaza dotacion fuera del calendario');
rejects(fn()=>Inputs::prepare($snapshots,1,11,$originPlan,[4=>['p1'=>['uniform'=>-1]]],[4=>0],2026,$catalog),'Rechaza precio negativo');
rejects(fn()=>Inputs::prepare($snapshots,1,11,$originPlan,[4=>['intruso'=>['commission'=>1]]],[4=>0],2026,$catalog),'Rechaza funcionario ajeno');
rejects(fn()=>Inputs::prepare($snapshots,1,11,$originPlan,[13=>['p1'=>['commission'=>1]]],[13=>0],2026,$catalog),'Rechaza mes inexistente');
rejects(fn()=>Inputs::prepare($snapshots,1,11,$originPlan,[4=>['p1'=>['salary'=>1]]],[4=>0],2026,$catalog),'Cuadro no admite cambiar otros campos');
try { Inputs::prepare($snapshots,1,11,$originPlan,$changes,[4=>0,8=>17,12=>0],2026,$catalog); check(false,'Debe detectar version mensual antigua'); } catch (RuntimeException) { check(true,'Detecta version mensual antigua'); }
$copy = PayrollCopyService::forMonth($targets[4]['plan'],2026,8,false);
check($copy['people'][0]['uniform_budget_enabled']&&$copy['people'][0]['uniform_budget_amount']===null,'Copiar sin novedades no repite precio mensual de dotacion');
$table = Inputs::table([4=>['id'=>24,'plan'=>$targets[4]['plan']],8=>['id'=>28,'plan'=>$targets[8]['plan']]],4);
near($table['people'][0]['months'][4]['uniform'],320000,'Cuadro recupera precio de abril');
near($table['people'][0]['months'][8]['uniform'],450000,'Cuadro recupera precio diferente de agosto');
echo "OK: $checks comprobaciones acumuladas, incluido cuadro de comisiones y dotacion.\n";
