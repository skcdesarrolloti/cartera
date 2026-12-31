<?php
require __DIR__.'/../app/autoload.php';
use App\Services\ReportReadSteps as Steps;
session_id('test'.bin2hex(random_bytes(12)));
session_start();
$_SESSION['cartera_auth']=['ok'=>true,'id_empleado'=>5];
$_SERVER['REQUEST_METHOD']='GET';
$_GET=['view'=>'markets','month'=>0,'year'=>2026];
$queries=['test'=>['route'=>'reportes/oferta']];
$expected=['test'=>["datos\0prueba",200]];
$key=hash('sha256',serialize([1,hash('sha256',serialize($_SESSION['cartera_auth'])),$_GET]));
$_SESSION['report_steps'][$key]=['until'=>time()+5,'step'=>1,'data'=>[
    hash('sha256',serialize($queries))=>gzcompress(serialize($expected))
]];
$_GET['month']=11;
Steps::begin(1);
if(session_status()===PHP_SESSION_ACTIVE||Steps::batch($queries,fn()=>[])!==[])throw new Exception('Filtro o bloqueo');
Steps::finish();
$_GET['month']=0;
$_SESSION['cartera_auth']['last_seen']=time();
Steps::begin(1);
if(Steps::batch($queries,fn()=>throw new Exception('Consulta repetida'))!==$expected)throw new Exception('Datos');
Steps::finish();
if(!empty($_SESSION['report_steps'])||Steps::active())throw new Exception('Limpieza');
$_SERVER['REQUEST_METHOD']='POST';
Steps::begin(1);
if(Steps::active())throw new Exception('Escritura');
$annual=Steps::annualKey([2026,'venta']);
Steps::annualSave($annual,$expected);
if(Steps::annualRead($annual,false)!==$expected||Steps::annualRead(Steps::annualKey([2026,'arriendo']),false)!==null)throw new Exception('Línea');
$_SESSION['cartera_auth']['id_empleado']=6;
if(Steps::annualKey([2026,'venta'])===$annual)throw new Exception('Sesión');
if(Steps::annualRead($annual,true)!==null||Steps::annualRead($annual,false)!==null)throw new Exception('Actualizar');
Steps::annualSave($annual,$expected);
$_SESSION['annual22'][$annual]['until']=time()-1;
if(Steps::annualRead($annual,false)!==null)throw new Exception('Caducidad');
session_destroy();
echo "Reanudación, filtros y sesión OK\n";
