<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/payroll_copy_mysql_test.php';

use App\Services\{MonthlyPayrollService, PayrollMonthlyInputsService};

$snapshots = $repo->latestByYear($testArea,2027);
$submitted = MonthlyPayrollService::validate($snapshots[1]['plan'],$catalog);
$personId = $submitted['people'][0]['id'];
$changes = [1=>[$personId=>['commission'=>400000]],4=>[$personId=>['commission'=>500000,'uniform'=>320000]],8=>[$personId=>['uniform'=>450000]]];
$expected = [1=>(int)$snapshots[1]['id'],4=>(int)$snapshots[4]['id'],8=>(int)$snapshots[8]['id']];
$targets = PayrollMonthlyInputsService::prepare($snapshots,1,$sourceId,$submitted,$changes,$expected,2027,$catalog);
$newIds = $repo->updateMonthlyInputs($testArea,2027,1,$sourceId,$targets,'Prueba de cuadro anual por funcionario');
check(count($newIds)===3,'Guarda tres meses, incluido el consultado');
near($repo->versions($testArea,2027,1)[0]['plan']['people'][0]['commission_amount'],400000,'Recupera comision de enero');
near($repo->versions($testArea,2027,4)[0]['plan']['people'][0]['uniform_budget_amount'],320000,'Recupera dotacion propia de abril');
near($repo->versions($testArea,2027,8)[0]['plan']['people'][0]['uniform_budget_amount'],450000,'Recupera dotacion diferente de agosto');
check(count($repo->versions($testArea,2027,1))===2,'Conserva historial previo del origen');
$before=$countRows();
mustFail(fn()=>$repo->updateMonthlyInputs($testArea,2027,1,$sourceId,$targets,'Reenvio con origen antiguo'),'Origen antiguo bloquea reenvio');
check($countRows()===$before,'Reenvio no duplica guardados');
$current = $repo->versions($testArea,2027,1)[0]; $basePlan=$current['plan'];
$invalidPlan=$basePlan; $invalidPlan['invalid_number']=NAN;
$rollback = [5=>['expected'=>0,'plan'=>$basePlan],6=>['expected'=>0,'plan'=>$invalidPlan]];
mustFail(fn()=>$repo->updateMonthlyInputs($testArea,2027,1,(int)$current['id'],$rollback,'Fallo despues de primer insert'),'Fallo intermedio del cuadro anual hace rollback');
check($countRows()===$before && !$repo->versions($testArea,2027,5),'Ningun mes queda parcialmente guardado');
$conflict=[2=>['expected'=>0,'plan'=>$basePlan],7=>['expected'=>0,'plan'=>$basePlan]];
mustFail(fn()=>$repo->updateMonthlyInputs($testArea,2027,1,(int)$current['id'],$conflict,'Conflicto en un destino'),'Detecta destino existente con version obsoleta');
check(!$repo->versions($testArea,2027,7),'Conflicto no crea otros meses');
$otherConnection=new mysqli($cfg['host'],$cfg['user'],$cfg['pass'],$cfg['database'],(int)$cfg['port']);
$lock='budget-payroll-month-'.$testArea.'-2027-5'; $statement=$otherConnection->prepare('SELECT GET_LOCK(?,0) ok'); $statement->bind_param('s',$lock); $statement->execute();
check((int)$statement->get_result()->fetch_assoc()['ok']===1,'Libera bloqueos del cuadro anual tras fallo'); $statement->close();
$statement=$otherConnection->prepare('SELECT RELEASE_LOCK(?)');$statement->bind_param('s',$lock);$statement->execute();$statement->close();$otherConnection->close();
echo "OK: $checks comprobaciones acumuladas con guardado atomico del cuadro anual.\n";
