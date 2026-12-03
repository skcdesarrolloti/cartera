<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/payroll_copy_uniform_test.php';

use App\Services\MonthlyPayrollService as Payroll;
use App\Services\PayrollComponentAcademy;

$guides = PayrollComponentAcademy::all();
check(array_keys($guides) === array_keys(Payroll::COMPONENTS), 'Academia cubre cada componente en el mismo orden');
foreach ($guides as $key => $guide) {
    foreach (['base', 'formula', 'conditions', 'timing'] as $field) check(is_string($guide[$field]) && trim($guide[$field]) !== '', "$key tiene $field");
    check(count($guide['sources']) > 0, "$key tiene fuentes");
    foreach ($guide['sources'] as $url) check(parse_url($url, PHP_URL_SCHEME) === 'https', "$key usa fuente HTTPS");
}
$case = $plan;
$case['people'][0]['salary'] = 9 * $case['parameters']['minimum'];
$case['people'][0]['extras'] = 0;
$case['people'][0]['non_salary'] = 4 * $case['parameters']['minimum'];
$case['people'][0]['exemption'] = 'si';
$line = Payroll::calculate(Payroll::validate($case, $catalog), 2026, 1, $catalog)['lines'][0];
foreach (['salud_empresa', 'sena', 'icbf'] as $key) near($line['components'][$key], 0, 'No salariales no eliminan exoneracion de ' . $key);
$case['people'][0]['extras'] = $case['parameters']['minimum'];
$line = Payroll::calculate(Payroll::validate($case, $catalog), 2026, 1, $catalog)['lines'][0];
check($line['components']['salud_empresa'] > 0 && $line['components']['sena'] > 0 && $line['components']['icbf'] > 0, 'En 10 SMMLV salariales exactos no hay exoneracion');
$case = $uniformPlan;
$case['people'][0]['salary'] = 3000000;
$case['people'][0]['salary_mode'] = 'directo';
$case['people'][0]['solidarity_override'] = 0;
$case['parameters']['minimum'] = 2000000;
$case['parameters']['transport'] = 300000;
foreach (range(1, 12) as $month) {
    $line = Payroll::calculate(Payroll::validate($case, $catalog), 2027, $month, $catalog)['lines'][0];
    near($line['components']['dotacion'], in_array($month, [4,8,12], true) ? 300000 : 0, 'Dotacion 2027 solo en mes presupuestal ' . $month);
    near($line['components']['salud_trabajador'], 120000, 'Salud excluye transporte y dotacion en mes ' . $month);
    near($line['net_fixed'], 3060000, 'Dotacion no cambia neto del mes ' . $month);
}
$case['people'][0]['notes'] = 'Entrega efectiva realizada en mayo por novedad operativa';
$line = Payroll::calculate(Payroll::validate($case, $catalog), 2027, 4, $catalog)['lines'][0];
near($line['components']['dotacion'], 300000, 'Observacion de entrega tardia no mueve presupuesto de abril');
echo "OK: $checks comprobaciones acumuladas, incluida academia y limites legales.\n";
