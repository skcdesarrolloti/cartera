<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/payroll_copy_uniform_test.php';

use App\Repositories\MonthlyPayrollRepository;
use App\Services\MonthlyPayrollService;
use App\Services\PayrollCopyService;

$configPath = getenv('CARTERA_TEST_DB_CONFIG');
if (!$configPath || !is_file($configPath)) { echo 'SKIP: configura CARTERA_TEST_DB_CONFIG para una instancia local de pruebas aislada.'.PHP_EOL; exit; }
$cfg = json_decode(file_get_contents($configPath), true, 512, JSON_THROW_ON_ERROR);
if ($cfg['host'] !== '127.0.0.1' || (int)$cfg['port'] !== 13317 || $cfg['database'] !== 'cartera_payroll_test') throw new RuntimeException('Esta prueba solo admite la base temporal local cartera_payroll_test en puerto 13317.');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli($cfg['host'], $cfg['user'], $cfg['pass'], '', (int)$cfg['port']); $db->set_charset('utf8mb4');
$db->query('CREATE DATABASE IF NOT EXISTS cartera_payroll_test CHARACTER SET utf8mb4'); $db->select_db('cartera_payroll_test');
$repo = new MonthlyPayrollRepository($db); $testArea = random_int(1000000, 2000000000);
function mustFail(callable $callback, string $message): void
{
    try { $callback(); } catch (Throwable) { check(true, $message); return; }
    check(false, $message);
}
$source = $uniformPlan;
$source['people'][0]['salary_mode']='incremento';$source['people'][0]['base_salary']=3000000;$source['people'][0]['increase_pct']=10;$source['people'][0]['arl']=2.436;
$source = MonthlyPayrollService::validate($source, $catalog);
$sourceId = $repo->append($testArea,2027,1,$source,'Origen de prueba SQL',0);
$oldFebruary = $source; $oldFebruary['people'][0]['increase_pct']=5;
$oldFebruaryId=$repo->append($testArea,2027,2,$oldFebruary,'Destino con historial anterior',0);
$targets=[];foreach([2=>$oldFebruaryId,4=>0,8=>0]as$m=>$expected)$targets[$m]=['expected'=>$expected,'plan'=>PayrollCopyService::forMonth($source,2027,$m,false)];
$ids=$repo->copyMonths($testArea,2027,1,$sourceId,$targets,'Copia transaccional de prueba',false);
check(array_keys($ids)===[2,4,8],'Copia crea exactamente los destinos elegidos');
check(count($repo->versions($testArea,2027,1))===1,'Origen no recibe otra version');
$feb=$repo->versions($testArea,2027,2);check(count($feb)===2&&(int)$feb[1]['id']===$oldFebruaryId,'Destino conserva historial anterior');
near($feb[0]['plan']['people'][0]['increase_pct'],10,'Incremento persistido correctamente');near($feb[0]['plan']['people'][0]['arl'],2.436,'ARL persistida correctamente');
check($feb[0]['plan']['copy_source']['version']===$sourceId,'Version origen trazada en snapshot');
$apr=$repo->versions($testArea,2027,4)[0]['plan'];near(MonthlyPayrollService::calculate($apr,2027,4,$catalog)['totals']['uniform'],300000,'Dotacion recalculada en destino, no repetida desde enero');
check(count($repo->latestByYear($testArea,2027))===4,'Lectura anual obtiene una version por mes');
$countRows=static function()use($db,$testArea):int{return (int)$db->query('SELECT COUNT(*) n FROM finanzas_presupuesto_nomina_mensual WHERE area_id='.$testArea)->fetch_assoc()['n'];};
$before=$countRows();mustFail(fn()=>$repo->copyMonths($testArea,2027,1,$sourceId+99999,$targets,'Origen obsoleto',false),'Origen cambiado impide copiar');check($countRows()===$before,'Origen obsoleto no inserta');
$newApril=$repo->append($testArea,2027,4,$source,'Otra revision concurrente de abril',$ids[4]);
$before=$countRows();$conflict=[4=>['expected'=>$ids[4],'plan'=>$source],12=>['expected'=>0,'plan'=>$source]];
mustFail(fn()=>$repo->copyMonths($testArea,2027,1,$sourceId,$conflict,'Destino cambiado',false),'Conflicto en destino detectado');check($countRows()===$before&&$repo->versions($testArea,2027,12)===[],'Conflicto no deja copia parcial');
$invalid=$source;$invalid['invalid_number']=NAN;
$rollbackTargets=[5=>['expected'=>0,'plan'=>$source],6=>['expected'=>0,'plan'=>$invalid]];
$before=$countRows();mustFail(fn()=>$repo->copyMonths($testArea,2027,1,$sourceId,$rollbackTargets,'Error durante segundo insert',false),'Error intermedio dispara rollback');check($countRows()===$before&&$repo->versions($testArea,2027,5)===[],'Primer insert revertido al fallar el segundo');
$otherConnection=new mysqli($cfg['host'],$cfg['user'],$cfg['pass'],$cfg['database'],(int)$cfg['port']);
$lock='budget-payroll-month-'.$testArea.'-2027-5';$statement=$otherConnection->prepare('SELECT GET_LOCK(?,0) ok');$statement->bind_param('s',$lock);$statement->execute();check((int)$statement->get_result()->fetch_assoc()['ok']===1,'Bloqueo disponible desde otra conexion despues de fallo');$statement->close();$statement=$otherConnection->prepare('SELECT RELEASE_LOCK(?)');$statement->bind_param('s',$lock);$statement->execute();$statement->close();$otherConnection->close();
check($repo->versions($testArea,2027,1)[0]['plan']==$source,'Origen intacto despues de exito y fallos');
$futureSource = $repo->append($testArea,2028,1,$source,'Origen de prueba para un anio futuro',0);
$futureIds = $repo->copyMonths($testArea,2028,1,$futureSource,[2=>['expected'=>0,'plan'=>PayrollCopyService::forMonth($source,2028,2,false)]],'Copia de prueba del anio seleccionado',false);
check(isset($futureIds[2]),'Copia habilitada para 2028');
check($repo->versions($testArea,2028,2)[0]['plan']['copy_source']['year']===2028,'Trazabilidad conserva el anio seleccionado');
check($repo->versions($testArea,2027,2)[0]['id']===$ids[2],'Copia futura no altera el anio anterior');
echo 'OK: '.$checks.' comprobaciones acumuladas con transacciones MySQL reales.'.PHP_EOL;
