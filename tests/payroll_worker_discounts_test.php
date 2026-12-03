<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/payroll_rates_review_test.php';
use App\Services\MonthlyPayrollService as Payroll;
$discountPlan=Payroll::validate($ratePlan,$catalog);
$discountPlan['people'][0]['withholding']=50000;
$discountPlan['people'][0]['deductions']=30000;
$base=Payroll::calculate($discountPlan,2026,1,$catalog)['lines'][0];
near($base['deductions'],array_sum(array_intersect_key($base['components'],array_flip(['salud_trabajador','pension_trabajador','solidaridad','retencion','deducciones']))),'Total descuentos incluye cada concepto una sola vez');
near($base['net_fixed'],$base['gross_fixed']-$base['deductions'],'Neto informativo es devengado menos descuentos');
$discountPlan['parameters']['health']=['enabled'=>false,'from'=>'2026-02','to'=>'2026-03','source'=>'Escenario ficticio de prueba, no norma','mode'=>'total','bands'=>[['limit'=>2,'rate'=>4],['limit'=>null,'rate'=>7]]];
$discountPlan['parameters']['minimum']=1000000;
$inactive=Payroll::calculate($discountPlan,2026,2,$catalog);
check(!$inactive['simulation'],'Reforma preparada no se activa por tener rangos');
near($inactive['lines'][0]['components']['salud_trabajador'],120000,'Escala inactiva conserva tarifa general');
$discountPlan['parameters']['health']['enabled']=true;
$discountPlan=Payroll::validate($discountPlan,$catalog);
$simulated=Payroll::calculate($discountPlan,2026,2,$catalog);
check($simulated['simulation'],'Escenario activado identificado como simulacion');
near($simulated['lines'][0]['components']['salud_trabajador'],210000,'Descuento salud simulado segun rango');
near($simulated['lines'][0]['deductions']-$inactive['lines'][0]['deductions'],90000,'Diferencia de salud aumenta descuentos');
near($inactive['lines'][0]['net_fixed']-$simulated['lines'][0]['net_fixed'],90000,'Diferencia de salud reduce neto');
near($simulated['lines'][0]['cost_fixed'],$inactive['lines'][0]['cost_fixed'],'Descuento de salud no agrega costo empresarial');
near($simulated['lines'][0]['components']['salud_empresa'],$inactive['lines'][0]['components']['salud_empresa'],'Escala trabajador no cambia aporte patronal');
foreach([1,4] as $month){$outside=Payroll::calculate($discountPlan,2026,$month,$catalog);check(!$outside['simulation'],'Fuera de vigencia no simula mes '.$month);near($outside['lines'][0]['components']['salud_trabajador'],120000,'Fuera de vigencia conserva tarifa mes '.$month);}
$discountPlan['people'][0]['salary']=null;
$missing=Payroll::calculate($discountPlan,2026,2,$catalog)['lines'][0];
check($missing['deductions']===null&&$missing['net_fixed']===null,'Descuentos y neto pendientes no se convierten en cero');
echo "OK: $checks comprobaciones acumuladas con salud por vigencia y descuentos informativos.\n";
