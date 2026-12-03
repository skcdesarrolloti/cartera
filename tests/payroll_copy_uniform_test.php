<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/budget_account_matrix_test.php';

use App\Services\MonthlyPayrollService;
use App\Services\PayrollCopyService;
use App\Services\PayrollUniformService;

$uniformPlan = $plan;
$uniformPlan['parameters']['uniform'] = ['hombre' => 300000, 'mujer' => 450000];
$uniformPlan['people'][0] += ['employment_start' => '2025-01-01', 'employment_end' => '', 'uniform_type' => 'hombre', 'uniform_policy' => 'legal', 'uniform_override' => null];
$uniformPlan = MonthlyPayrollService::validate($uniformPlan, $catalog);
$uniformCalc = static fn(array $value, int $month): array => MonthlyPayrollService::calculate(MonthlyPayrollService::validate($value, $catalog), 2026, $month, $catalog);
$april = $uniformCalc($uniformPlan, 4)['lines'][0];
near($april['components']['dotacion'], 300000, 'Dotacion hombre por entrega de abril');
near($april['cost_fixed'], 5178761.79, 'Costo empresa incluye dotacion y capacitacion al 1 %');
near($april['net_fixed'], 3009095, 'Dotacion no aumenta neto en dinero');
near($april['ibc'], 3000000, 'Dotacion no aumenta IBC');
near($april['payments_base']+$april['provisions'],$april['cost_fixed'],'Pagos base y provisiones concilian costo');
$annualUniform=0.;for($m=1;$m<=12;$m++)$annualUniform+=$uniformCalc($uniformPlan,$m)['lines'][0]['components']['dotacion'];
near($annualUniform,900000,'Solo tres entregas anuales, no doce');
$variant=$uniformPlan;$variant['people'][0]['uniform_type']='mujer';
near($uniformCalc($variant,8)['lines'][0]['components']['dotacion'],450000,'Referencia mujer tiene costo diferente');
$variant['people'][0]['uniform_override']=500000;near($uniformCalc($variant,12)['lines'][0]['components']['dotacion'],500000,'Costo individual prevalece sobre referencia');
$variant=$uniformPlan;$variant['people'][0]['employment_start']='2026-01-30';near($uniformCalc($variant,4)['lines'][0]['components']['dotacion'],0,'Tres meses exactos no son mas de tres');
$variant['people'][0]['employment_start']='2026-01-29';near($uniformCalc($variant,4)['lines'][0]['components']['dotacion'],300000,'Mas de tres meses habilita entrega');
$variant=$uniformPlan;$variant['people'][0]['employment_start']='';check($uniformCalc($variant,4)['lines'][0]['components']['dotacion']===null,'Antiguedad desconocida no se sustituye por cero');
$variant=$uniformPlan;$variant['people'][0]['uniform_type']='pendiente';check($uniformCalc($variant,4)['lines'][0]['components']['dotacion']===null,'Referencia pendiente conserva costo pendiente');
$variant=$uniformPlan;$variant['parameters']['uniform']['hombre']=null;check($uniformCalc($variant,4)['lines'][0]['cost_fixed']===null,'Precio faltante no presenta costo completo');
$variant=$uniformPlan;$variant['people'][0]['salary']=3501810;near($uniformCalc($variant,4)['lines'][0]['components']['dotacion'],300000,'Hasta dos salarios minimos incluye el limite');
$variant['people'][0]['salary']=3501810.01;near($uniformCalc($variant,4)['lines'][0]['components']['dotacion'],0,'Mayor a dos salarios minimos excluye entrega legal');
$variant['people'][0]['uniform_policy']='empresa';near($uniformCalc($variant,4)['lines'][0]['components']['dotacion'],300000,'Beneficio voluntario de empresa sobre umbral');
$variant=$uniformPlan;$variant['people'][0]['employment_end']='2026-08-30';near($uniformCalc($variant,8)['lines'][0]['components']['dotacion'],0,'Retirado antes de entrega no genera suministro');
$variant=$uniformPlan;$variant['people'][0]['employment_start']='2026-02-30';rejects(fn()=>MonthlyPayrollService::validate($variant,$catalog),'Fecha inexistente rechazada');
$variant=$uniformPlan;$variant['people'][0]['employment_end']='2024-12-31';rejects(fn()=>MonthlyPayrollService::validate($variant,$catalog),'Retiro anterior a ingreso rechazado');
$variant=$uniformPlan;$variant['parameters']['uniform']['hombre']=-1;rejects(fn()=>MonthlyPayrollService::validate($variant,$catalog),'Costo negativo rechazado');

$source=$uniformPlan;$source['people'][0]['salary_mode']='incremento';$source['people'][0]['base_salary']=3000000;$source['people'][0]['increase_pct']=10;$source['people'][0]['increase_reason']='empresa';$source['people'][0]['arl']=2.436;$source['people'][0]['extras']=50000;$source['people'][0]['deductions']=20000;$source['people'][0]['days']=15;
$source=MonthlyPayrollService::validate($source,$catalog);$fingerprint=PayrollCopyService::fingerprint($source);
$copy=PayrollCopyService::forMonth($source,2027,4,false);
near($copy['people'][0]['arl'],2.436,'Copia conserva ARL');near($copy['people'][0]['increase_pct'],10,'Copia conserva porcentaje individual');near(MonthlyPayrollService::salary($copy['people'][0]),3300000,'Copia no capitaliza incremento nuevamente');
near($copy['people'][0]['days'],30,'Copia recurrente restaura dias completos');near($copy['people'][0]['extras'],0,'No repite pagos extraordinarios por defecto');near($copy['people'][0]['deductions'],0,'No repite descuentos extraordinarios por defecto');
check($copy['parameters']['uniform']===$source['parameters']['uniform']&&$copy['accounts']===$source['accounts'],'Copia conserva costos de dotacion y cuentas');
check(PayrollCopyService::fingerprint($source)===$fingerprint,'La copia no modifica el origen');
$withNovelties=PayrollCopyService::forMonth($source,2027,4,true);near($withNovelties['people'][0]['extras'],50000,'Opcion explicita conserva novedades');near($withNovelties['people'][0]['days'],15,'Opcion explicita conserva dias');
$variant=$source;$variant['people'][0]['employment_start']='2027-07-15';
near(PayrollCopyService::forMonth($variant,2027,1,false)['people'][0]['days'],0,'No copia costo salarial antes del ingreso');near(PayrollCopyService::forMonth($variant,2027,7,false)['people'][0]['days'],16,'Mes de ingreso ajustado base 30');
$variant=$source;$variant['people'][0]['employment_end']='2027-08-10';near(PayrollCopyService::forMonth($variant,2027,12,false)['people'][0]['days'],0,'No copia costo salarial despues del retiro');
check(PayrollCopyService::months(['12','2','2'],1)===[2,12],'Meses normalizados y sin duplicados');
rejects(fn()=>PayrollCopyService::months([],1),'Seleccion vacia rechazada');rejects(fn()=>PayrollCopyService::months([1,2],1),'Mes origen no se sobrescribe');rejects(fn()=>PayrollCopyService::months([13],1),'Mes fuera de rango rechazado');
$old=$plan;unset($old['parameters']['uniform'],$old['accounts']['dotacion']);$upgraded=PayrollUniformService::upgrade($old);check(isset($upgraded['parameters']['uniform'])&&array_key_exists('dotacion',$upgraded['accounts']),'Versiones antiguas admiten nuevos componentes');
echo 'OK: '.$checks.' comprobaciones acumuladas, incluida copia y dotacion.'.PHP_EOL;
