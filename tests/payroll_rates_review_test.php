<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/payroll_training_auto_test.php';
use App\Services\{MonthlyPayrollService as Payroll, PayrollComponentAcademy};

$ratePlan=Payroll::validate($case,$catalog);
$ratePlan['people'][0]['exemption']='no';
$ratePlan['people'][0]['solidarity_override']=0;
$line=Payroll::calculate($ratePlan,2026,1,$catalog)['lines'][0];
$expectedRates=['salud_trabajador'=>4.,'pension_trabajador'=>4.,'salud_empresa'=>8.5,'pension_empresa'=>12.,'caja'=>4.,'sena'=>2.,'icbf'=>3.,'prima'=>100/12,'cesantias'=>100/12,'intereses'=>1.,'vacaciones'=>100/24,'capacitacion'=>1.];
foreach($expectedRates as $key=>$rate) {
    near($line['applied_rates'][$key],$rate,'Porcentaje aplicado de '.$key);
    $base=match($key){'prima','cesantias','intereses'=>$line['benefits_base'],'vacaciones'=>$line['vacations_base'],'caja','sena','icbf'=>$line['components']['salario']+$line['components']['extras']+$line['components']['comisiones'],'capacitacion'=>$line['components']['salario'],default=>$line['ibc']};
    near($line['components'][$key],round($base*$rate/100,2),'Importe coincide con base y tasa de '.$key);
}
near($line['applied_rates']['arl'],$ratePlan['people'][0]['arl'],'ARL informada individual');
$variant=$ratePlan; $variant['people'][0]['exemption']='si';
$exempt=Payroll::calculate($variant,2026,1,$catalog)['lines'][0];
foreach(['salud_empresa','sena','icbf'] as $key) { near($exempt['applied_rates'][$key],0,'Exoneracion muestra tarifa cero '.$key); near($exempt['components'][$key],0,'Exoneracion importe cero '.$key); }
near($exempt['applied_rates']['pension_empresa'],12,'Exoneracion no elimina pension');
near($exempt['applied_rates']['caja'],4,'Exoneracion no elimina caja');
$variant['people'][0]['exemption']='pendiente';
$pending=Payroll::calculate($variant,2026,1,$catalog)['lines'][0];
foreach(['salud_empresa','sena','icbf'] as $key) check($pending['applied_rates'][$key]===null,'Exoneracion pendiente no muestra tarifa definitiva '.$key);
foreach(Payroll::COMPONENTS as $key=>$definition) check(str_contains(PayrollComponentAcademy::all($ratePlan)[$key]['base'],'Tasa o criterio:'),'Academia con porcentaje o criterio '.$key);
$variant=$ratePlan; $variant['parameters']['rates']['pension_empresa']=13;
$updated=Payroll::calculate($variant,2026,1,$catalog)['lines'][0];
near($updated['applied_rates']['pension_empresa'],13,'Cambio de parametro actualiza tasa informada');
near($updated['components']['pension_empresa'],round($updated['ibc']*.13,2),'Cambio de parametro actualiza importe');
check(str_contains(PayrollComponentAcademy::all($variant)['pension_empresa']['base'],'13 %'),'Academia coincide con parametro actualizado');
echo "OK: $checks comprobaciones acumuladas con porcentajes y bases de todos los componentes.\n";
