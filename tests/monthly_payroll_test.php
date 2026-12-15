<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require dirname(__DIR__) . '/app/autoload.php';

use App\Services\MonthlyPayrollService as Payroll;

$checks = 0;
function check(bool $condition, string $message): void
{
    global $checks;
    $checks++;
    if (!$condition) throw new RuntimeException($message);
}
function near(?float $actual, float $expected, string $message): void
{
    check($actual !== null && abs($actual - $expected) < .011, $message . ': ' . var_export($actual, true));
}
function rejects(callable $action, string $message): void
{
    try { $action(); } catch (InvalidArgumentException) { check(true, $message); return; }
    check(false, $message);
}

$catalog = [];
foreach (Payroll::COMPONENTS as $key => [$label, $kind, $code]) if ($code !== '') $catalog[$code] = ['name' => $label];
$catalog['23700501'] = ['name' => 'Descuentos de nómina'];
$catalog['51050699'] = ['name' => 'Salarios por clasificar'];
$person = ['id'=>'p1','name'=>'Funcionario de prueba','role'=>'Analista','salary'=>3000000,'days'=>30,'extras'=>0,'non_salary'=>0,'exemption'=>'no','transport_mode'=>'auto','arl'=>.522,'commission_pending'=>false,'withholding'=>0,'deductions'=>0];
$plan = Payroll::defaults(2026, $catalog); $plan['people'] = [$person];
$validated = Payroll::validate($plan, $catalog);
$calculate = static fn(array $value, int $year=2026, int $month=1): array => Payroll::calculate(Payroll::validate($value,$catalog),$year,$month,$catalog);
$result = $calculate($plan); $line = $result['lines'][0];
near($line['components']['salario'], 3000000, 'Salario completo');
near($line['components']['transporte'], 249095, 'Auxilio 2026');
near($line['ibc'], 3000000, 'Auxilio no entra al IBC');
near($line['components']['salud_trabajador'], 120000, 'Salud trabajador');
near($line['components']['salud_empresa'], 255000, 'Salud empleador sin exoneracion');
near($line['components']['pension_empresa'], 360000, 'Pension empresa');
near($line['components']['arl'], 15660, 'ARL clase I');
near($line['components']['prima'], 270757.92, 'Prima incluye auxilio');
near($line['components']['vacaciones'], 125000, 'Vacaciones excluyen auxilio');
near($line['net_fixed'], 3009095, 'Neto separado del costo');
near($line['cost_fixed'], 4878761.79, 'Costo empresa incluye capacitacion al 1 % sin duplicar descuentos');
near($result['totals']['cost_total'], $line['cost_fixed'], 'Costo completo sin comisiones pendientes');
check(in_array('51050699',array_column($result['unlinked_accounts'],'code'),true),'Cuenta de personal sin componente visible');
check($result['missing_accounts'] > 0, 'Cuentas faltantes visibles');

$variant=$plan;$variant['people'][0]['deductions']=100000;
$other=$calculate($variant)['lines'][0];near($other['cost_fixed'],$line['cost_fixed'],'Deducciones no aumentan costo');near($other['net_fixed'],$line['net_fixed']-100000,'Deduccion reduce neto');
$variant=$plan;$variant['people'][0]['exemption']='pendiente';
$other=$calculate($variant)['lines'][0];check($other['cost_fixed']===null&&$other['components']['salud_empresa']===null,'Exoneracion pendiente no se sustituye por cero');
$variant=$plan;$variant['people'][0]['exemption']='si';
$other=$calculate($variant)['lines'][0];near($other['components']['salud_empresa'],0,'Exoneracion salud');near($other['components']['sena'],0,'Exoneracion SENA');near($other['components']['icbf'],0,'Exoneracion ICBF');near($other['components']['caja'],120000,'Caja no exonerada');
$variant=$plan;$variant['people'][0]['salary']=17509050;$variant['people'][0]['exemption']='si';
$other=$calculate($variant)['lines'][0];near($other['components']['salud_empresa'],1488269.25,'En 10 SMMLV no se exonera');
$variant=$plan;$variant['people'][0]['commission_pending']=true;
$other=$calculate($variant);check($other['totals']['cost_total']===null&&$other['components']['comisiones']['amount']===null,'Comisiones pendientes no se convierten en cero');near($other['totals']['cost_fixed'],$line['cost_fixed'],'Base fija disponible con comisiones pendientes');
$variant=$plan;$variant['people'][0]['salary']=null;
check($calculate($variant)['totals']['cost_fixed']===null,'Salario faltante conserva costo pendiente');
$variant=$plan;$variant['people'][0]['days']=0;$variant['people'][0]['salary']=null;$variant['people'][0]['commission_pending']=true;$variant['people'][0]['exemption']='pendiente';
near($calculate($variant)['totals']['cost_total'],0,'Mes inactivo sin cobros ni comision pendiente');
$variant=$plan;$variant['people'][0]['days']=15;
$other=$calculate($variant)['lines'][0];near($other['components']['salario'],1500000,'Salario proporcional');near($other['components']['transporte'],124547.5,'Auxilio proporcional');
$variant=$plan;$variant['people'][0]['salary']=7000000;$variant['people'][0]['days']=10;
near($calculate($variant)['lines'][0]['components']['transporte'],0,'Salario alto no recibe auxilio por trabajar menos dias');
$variant=$plan;$variant['people'][0]['non_salary']=4000000;
$other=$calculate($variant)['lines'][0];near($other['ibc'],4200000,'Exceso no salarial sobre 40 por ciento');near($other['components']['caja'],120000,'Parafiscales sobre salarial, no exceso no salarial');
$variant=$plan;$variant['people'][0]['salary']=1e8;
near($calculate($variant)['lines'][0]['ibc'],43772625,'Tope 25 SMMLV');
$variant=$plan;$variant['people'][0]['ibc_override']=5000000;
near($calculate($variant)['lines'][0]['ibc'],5000000,'IBC manual explicitamente conservado');
foreach ([4=>1,16=>1.2,17=>1.2,18=>1.4,19=>1.6,20=>1.8,21=>2] as $multiple=>$rate) {
    $variant=$plan;$variant['people'][0]['salary']=1750905*$multiple;
    near($calculate($variant)['lines'][0]['components']['solidaridad'],round(1750905*$multiple*$rate/100,2),'Solidaridad limite '.$multiple);
}
$variant=$plan;check($calculate($variant,2027,4)['lines'][0]['components']['solidaridad']===0.,'Debajo de cuatro minimos ambas escalas producen cero');
$variant['people'][0]['salary']=8000000;check($calculate($variant,2027,4)['lines'][0]['components']['solidaridad']===null,'Desde cuatro minimos exigir regimen desde abril 2027');

$scale=['enabled'=>true,'from'=>'2026-02','to'=>'2026-10','source'=>'Escenario de prueba, no norma','mode'=>'marginal','bands'=>[['limit'=>2,'rate'=>4],['limit'=>null,'rate'=>6]]];
near(Payroll::healthCharge(2000,1000,$scale),80,'Salud limite inclusivo');near(Payroll::healthCharge(3000,1000,$scale),140,'Salud marginal');
$scale['mode']='total';near(Payroll::healthCharge(3000,1000,$scale),180,'Salud tarifa sobre todo el IBC');
$variant=$plan;$variant['parameters']['health']=$scale;$variant['parameters']['minimum']=1000000;
check(!$calculate($variant,2026,1)['simulation'],'Escala fuera de vigencia inicial');check($calculate($variant,2026,2)['simulation'],'Escala dentro de vigencia');check(!$calculate($variant,2026,11)['simulation'],'Escala vencida no aplicada');
$variant=$plan;$variant['parameters']['health']=$scale;$variant['parameters']['health']['source']='';rejects(fn()=>Payroll::validate($variant,$catalog),'Escala activa exige soporte');
$variant=$plan;$variant['parameters']['health']=$scale;$variant['parameters']['health']['bands'][1]['limit']=3;rejects(fn()=>Payroll::validate($variant,$catalog),'Escala activa exige ultimo tramo sin limite');
$variant=$plan;$variant['parameters']['health']['bands']=[['limit'=>3,'rate'=>4],['limit'=>2,'rate'=>5]];rejects(fn()=>Payroll::validate($variant,$catalog),'Limites fuera de orden rechazados');
$variant=$plan;$variant['people'][]=$person;rejects(fn()=>Payroll::validate($variant,$catalog),'Funcionarios duplicados rechazados');
$variant=$plan;$variant['accounts']['salario']='23700501';rejects(fn()=>Payroll::validate($variant,$catalog),'Pasivos no se pueden tratar como gasto');
$variant=$plan;$variant['accounts']['salud_trabajador']='51050605';rejects(fn()=>Payroll::validate($variant,$catalog),'Descuentos no duplican gasto');
$variant=$plan;$variant['people'][0]['days']=-1;rejects(fn()=>Payroll::validate($variant,$catalog),'Dias negativos rechazados');
$variant=$plan;$variant['people'][0]['salary']='NaN';rejects(fn()=>Payroll::validate($variant,$catalog),'Salario no numerico rechazado');
$variant=$plan;$variant['people'][0]['salary']=INF;rejects(fn()=>Payroll::validate($variant,$catalog),'Importes infinitos rechazados');
check(Payroll::defaults(2027,$catalog)['parameters']['minimum']===null,'Salario minimo no inventado para otro anio');

$variant=$plan;$variant['people'][0]['salary_mode']='incremento';$variant['people'][0]['base_salary']=3000000;$variant['people'][0]['increase_pct']=10;
$other=$calculate($variant,2027,1);near($other['lines'][0]['salary'],3300000,'Salario 2027 desde base 2026 e incremento');near($other['lines'][0]['components']['salario'],3300000,'Aumento entra al costo salarial');
$variant['people'][0]['increase_pct']=0;near($calculate($variant,2027,1)['lines'][0]['salary'],3000000,'Aumento cero explicito conserva salario');
$variant['people'][0]['increase_pct']=null;check($calculate($variant,2027,1)['lines'][0]['salary']===null,'Aumento pendiente no toma el salario directo anterior');
$variant['people'][0]['increase_pct']=301;rejects(fn()=>Payroll::validate($variant,$catalog),'Aumento desproporcionado rechazado');
$variant=$plan;$second=$person;$second['id']='p2';$second['name']='Segundo funcionario';$second['arl']=2.436;$second['salary_mode']='incremento';$second['base_salary']=3000000;$second['increase_pct']=20;$variant['people'][]=$second;
$other=$calculate($variant,2027,1);near($other['lines'][0]['components']['arl'],15660,'ARL primera persona conserva su tasa');near($other['lines'][1]['components']['arl'],87696,'ARL segunda persona con salario e incremento propio');near($other['lines'][1]['salary'],3600000,'Cada persona conserva incremento distinto');
$variant['people'][1]['arl']=.7;near($calculate($variant,2027,1)['lines'][1]['components']['arl'],25200,'ARL personalizada por funcionario');
echo 'OK: '.$checks.' comprobaciones de nomina mensual.'.PHP_EOL;
