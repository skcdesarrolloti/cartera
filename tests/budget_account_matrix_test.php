<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/monthly_payroll_test.php';

use App\Services\BudgetAccountMatrixService;
use App\Services\MonthlyPayrollService;

$matrixCatalog = $catalog + ['5'=>['name'=>'Gastos'],'51'=>['name'=>'Operacionales'],'5105'=>['name'=>'Gastos de personal'],
    '5305'=>['name'=>'Financieros'],'53050501'=>['name'=>'Intereses bancarios'],
    '4'=>['name'=>'Ingresos'],'41'=>['name'=>'Ingresos operacionales'],'41350501'=>['name'=>'Ingresos de servicios'],
    '42100501'=>['name'=>'Ingresos financieros'], '52950101'=>['name'=>'Gastos bancarios'], '61050501'=>['name'=>'Costos de operación']];
$service = new BudgetAccountMatrixService();
$row = static function(array $matrix,string $group,string $code): array {
    foreach($matrix['groups'][$group]['rows'] as $item)if($item['code']===$code)return $item;
    throw new RuntimeException('Cuenta ausente: '.$code.' de '.$group);
};
$savedPlan = MonthlyPayrollService::validate($plan,$matrixCatalog);
$snapshots = [1=>['id'=>1,'plan'=>$savedPlan,'created_at'=>'2026-12-03']];
$matrix=$service->build($matrixCatalog,[],$snapshots,2027);
near($row($matrix,'costos-gastos','51050605')['months'][1]['value'],3000000,'Enero alimentado por nomina guardada');
check($row($matrix,'costos-gastos','51050605')['months'][2]['value']===null,'Febrero sin guardar permanece sin alimentar');
check($row($matrix,'costos-gastos','51050605')['total']['value']===null,'Total anual incompleto no se presenta como completo');
near($row($matrix,'costos-gastos','51050605')['total']['known'],3000000,'Avance anual conserva suma disponible');
check($row($matrix,'costos-gastos','5105')['parent'],'Cuenta agrupadora visible');
near($matrix['groups']['costos-gastos']['months'][1]['known'],4878761.79,'Subtotales incluyen capacitacion sin duplicar gastos');
check(count($row($matrix,'costos-gastos','51050605')['months'])===12,'Doce columnas mensuales');
check($row($matrix,'ingresos','41350501')['months'][1]['status']==='sin_fuente','Ingresos no heredan presupuesto legacy');
check($row($matrix,'ingresos','42100501')['code']==='42100501','Ingresos financieros conservan naturaleza de ingreso');
check($row($matrix,'financieros','53050501')['code']==='53050501','Gasto 5305 en financieros');
check($row($matrix,'financieros','52950101')['code']==='52950101','Gasto bancario detectado por nombre');
check($row($matrix,'costos-gastos','61050501')['code']==='61050501','Costos de clase 6 visibles');

$newPlan=$savedPlan;$newPlan['people'][0]['salary_mode']='incremento';$newPlan['people'][0]['base_salary']=3000000;$newPlan['people'][0]['increase_pct']=10;
$snapshots[1]=['id'=>2,'plan'=>$newPlan,'created_at'=>'2026-12-03'];
$matrix=$service->build($matrixCatalog,[],$snapshots,2027);
near($row($matrix,'costos-gastos','51050605')['months'][1]['value'],3300000,'Ultima revision reemplaza aporte anterior');
check(str_contains(implode(' ',$row($matrix,'costos-gastos','51050605')['months'][1]['sources']),'versión 2'),'Trazabilidad de version fuente');

$newPlan=$savedPlan;$newPlan['people'][0]['commission_pending']=true;$newPlan['accounts']['comisiones']='51050605';
$matrix=$service->build($matrixCatalog,[],[1=>['id'=>3,'plan'=>$newPlan]],2027);
$cell=$row($matrix,'costos-gastos','51050605')['months'][1];check($cell['value']===null&&$cell['status']==='parcial','Cuenta compartida conserva comision pendiente');near($cell['known'],3000000,'Cuenta compartida muestra subtotal conocido');
$newPlan=$savedPlan;$newPlan['accounts']['salario']='';
$matrix=$service->build($matrixCatalog,[],[1=>['id'=>3,'plan'=>$newPlan]],2027);check($matrix['warnings']!==[],'Gasto sin cuenta genera advertencia');

$newPlan=$savedPlan;$newPlan['accounts']['salario']='5105';
$matrix=$service->build($matrixCatalog,[],[1=>['id'=>3,'plan'=>$newPlan]],2027);check($matrix['warnings']!==[],'Cuenta padre no se alimenta como detalle');near($matrix['groups']['costos-gastos']['months'][1]['known'],1878761.79,'Cuenta padre mal asociada no duplica salarios');
$newPlan=$savedPlan;$newPlan['accounts']['salario']='51050688';
$matrix=$service->build($matrixCatalog,[],[1=>['id'=>4,'plan'=>$newPlan]],2027);near($row($matrix,'costos-gastos','51050688')['months'][1]['value'],3000000,'Cuenta retirada mantiene monto y trazabilidad');check($matrix['warnings']!==[],'Cuenta retirada avisa revisar catalogo');

$allMonths=[];for($m=1;$m<=12;$m++)$allMonths[$m]=['id'=>10+$m,'plan'=>$savedPlan];
$matrix=$service->build($matrixCatalog,[],$allMonths,2027);near($row($matrix,'costos-gastos','51050605')['total']['value'],36000000,'Doce meses completos permiten total anual');
$empty=$savedPlan;$empty['people']=[];
$matrix=$service->build($matrixCatalog,[],[1=>['id'=>1,'plan'=>$empty]],2027);check($row($matrix,'costos-gastos','51050605')['months'][1]['status']==='sin_fuente','Version vacia de prueba no alimenta cuentas con ceros');
echo 'OK: '.$checks.' comprobaciones acumuladas de nomina y matriz presupuestal.'.PHP_EOL;
