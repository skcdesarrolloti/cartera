<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
$path=getenv('CARTERA_TEST_DB_CONFIG');if(!$path)throw new RuntimeException('Se requiere base temporal local.');
$c=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
if(($c['host']??'')!=='127.0.0.1'||(int)($c['port']??0)!==13317||($c['database']??'')!=='cartera_payroll_test')throw new RuntimeException('Solo base aislada de pruebas.');
$db=new mysqli($c['host'],$c['user'],$c['pass'],$c['database'],$c['port']);$db->set_charset('utf8mb4');
// Esquema mínimo que falta en la fixture de nómina. Nunca se ejecuta en producción.
$db->query('CREATE TABLE IF NOT EXISTS cuentas_proyeccion_mensual (catalogo_id INT NOT NULL, anio INT NOT NULL, mes INT NOT NULL, presupuesto DECIMAL(20,2) NULL, resultado DECIMAL(20,2) NULL, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY(catalogo_id,anio,mes)) ENGINE=InnoDB');
$db->query('CREATE TABLE IF NOT EXISTS finanzas_resultado_ausencias (catalogo_id INT NOT NULL, anio INT NOT NULL, mes INT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
$checks=0;$check=static function(bool $ok,string $why)use(&$checks){if(!$ok)throw new RuntimeException($why);$checks++;};
$db->begin_transaction();
try{
    $insert=$db->prepare('INSERT INTO cuentas_catalogo(area_id,cuenta_aux,nombre,activo) VALUES(?,?,?,1)');
    $id=[];foreach([[98761,'511030','Agrupadora'],[98761,'51103005','Asesoría contable de prueba'],[98762,'51103005','Otra área']]as[$area,$code,$name]){$insert->bind_param('iss',$area,$code,$name);$insert->execute();$id[]=$db->insert_id;}
    $db->query("INSERT INTO cuentas_proyeccion_mensual(catalogo_id,anio,mes,presupuesto,resultado,updated_at) VALUES ({$id[0]},2034,1,888888,9999,'2034-01-01'),({$id[1]},2034,1,888888,100,'2034-01-01'),({$id[1]},2034,2,888888,0,'2034-01-01'),({$id[1]},2034,3,888888,200,'2034-01-01'),({$id[1]},2034,4,888888,NULL,'2034-01-01'),({$id[2]},2034,1,888888,99999,'2034-01-01')");
    $db->query("INSERT INTO finanzas_resultado_ausencias(catalogo_id,anio,mes,created_at) VALUES ({$id[1]},2034,3,'2034-01-02')");
    $source=(new App\Repositories\IndicatorPeriodSourceRepository($db))->read(98761,2034,2034,'niif');
    $r=App\Services\BudgetPreviousActualService::summarize($source,2034,'51103005');
    $check($r['known']===100.0&&$r['count']===2,'Excluye otra area, presupuesto y ausencias declaradas');
    $check(!isset($source[2034][1]['511030']),'No duplica cuenta agrupadora');
    $check($r['months'][2]===0.0&&$r['months'][3]===null&&$r['months'][4]===null,'Cero informado, ausencia y resultado NULL diferenciados');
    $db->query("UPDATE cuentas_proyeccion_mensual SET resultado=250,updated_at='2034-01-03' WHERE catalogo_id={$id[1]} AND anio=2034 AND mes=3");
    $source=(new App\Repositories\IndicatorPeriodSourceRepository($db))->read(98761,2034,2034,'niif');
    $check(App\Services\BudgetPreviousActualService::summarize($source,2034,'51103005')['known']===350.0,'Nueva carga posterior a ausencia recupera resultado real vigente');
}finally{$db->rollback();}
echo "OK: $checks comprobaciones de fuente real con base aislada.\n";
