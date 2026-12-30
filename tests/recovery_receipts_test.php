<?php
declare(strict_types=1);
// 2.3.3 · Cobros de negocios recuperados que Financiera entrega a Reportes. Sin red.
require __DIR__.'/../app/autoload.php';
use App\Services\RecoveryReceipts as R;
$checks=0;
function okReceipt(bool $v,string $why){global $checks;$checks++;if(!$v)throw new RuntimeException($why);}
function badReceipt(callable $f,string $why){try{$f();}catch(InvalidArgumentException){okReceipt(true,$why);return;}okReceipt(false,$why);}
$report=['lineas'=>[['linea'=>'arriendo','negocios'=>[['id_negocio'=>'contrato:5','fecha_negocio'=>'2027-01-10T10:00:00-05:00'],['id_negocio'=>'contrato:6','fecha_negocio'=>'2027-01-31T10:00:00-05:00'],['id_negocio'=>'contrato:9','fecha_negocio'=>'2027-02-10T10:00:00-05:00']]],['linea'=>'venta','negocios'=>[]]]];
$deals=R::deals($report,'arriendo','2027-01-31');
okReceipt(array_keys($deals)===['contrato:5','contrato:6']&&R::deals($report,'venta','2027-01-31')===[],'Solo los negocios de la línea hasta el corte');
$h=implode(';',R::HEADER)."\n";
$make=static fn(string $rows,bool $none=false,string $to='2027-01-31',string $line='arriendo')=>R::build($line,'2027-01-01',$to,$rows===''?'':$h.$rows,$none,$deals,'2027-02-15');
$good="RC-10;1;contrato:5;cobro;2027-01-15 10:30;250000;47500;0;;\nRC-11;1;contrato:5;devolucion;2027-01-20 09:00;-50000,50;0;0;RC-10;Mayor valor\n";
$b=$make($good);
okReceipt($b['summary']['own']===199999.5&&$b['summary']['without']===['contrato:6'],'Suma lo propio y dice cuál queda sin cobros');
okReceipt($b['payload']['movimientos'][0]['fecha']==='2027-01-15T10:30:00-05:00'&&$b['payload']['movimientos'][0]['concepto']==='honorarios_administracion'&&$b['payload']['movimientos'][0]['ingreso_propio_cop']===250000,'Fecha con zona, concepto de la línea y número');
okReceipt($make($good)===$b&&preg_match('/^[A-Za-z0-9:_.\-]{6,80}$/',$b['payload']['id_corte'])===1,'Reenviar lo mismo usa el mismo identificador');
$zero=$make('',true);okReceipt($zero['payload']['movimientos']===[]&&str_contains(json_encode($zero['payload']),'"movimientos":[]'),'El cero conciliado va con la lista vacía');
foreach([['',false],[$good,true]] as [$r,$none])badReceipt(fn()=>$make($r,$none),'Sin archivo ni confirmación, o los dos');
foreach(['RC;1;contrato:7;cobro;2027-01-15 10:30;1;0;0;;','RC;1;contrato:5;cobro;2027-01-15 10:30;-1;0;0;;','RC;1;contrato:5;devolucion;2027-01-15 10:30;-1;0;0;;','RC;1;contrato:5;cobro;2027-02-01 00:00;1;0;0;;',
    'RC;1;contrato:5;cobro;2027-01-15;1;0;0;;','RC;1;contrato:5;cobro;2027-01-15 10:30;1.000.000;0;0;;','RC;1;contrato:5;cobro;2027-01-15 10:30;1;;0;;','RC;1;contrato:5;cobro;2027-01-15 10:30;1;0;0;'] as $row)badReceipt(fn()=>$make($row."\n"),$row);
badReceipt(fn()=>$make("RC;1;contrato:5;cobro;2027-01-15 10:30;1;0;0;;\nRC;;contrato:5;cobro;2027-01-16 10:30;1;0;0;;\n"),'Movimiento repetido');
badReceipt(fn()=>$make('',true,'2027-02-16'),'Período futuro');
badReceipt(fn()=>$make('',true,'2027-01-31','otra'),'Línea desconocida');
// Las mismas reglas de Reportes, si el proyecto está al lado.
$api=dirname(__DIR__,2).'/reportes/backend/RecuperacionMercadeo.php';
if(is_file($api)){
    if(!defined('DB_PREFIX'))define('DB_PREFIX','test_');
    require_once $api;
    foreach([$b,$zero] as $x){
        $v=RecuperacionMercadeo::validarCorte(json_decode(json_encode($x['payload']),true),strtotime('2027-02-15 12:00:00'));
        okReceipt($v['errores']===[]&&count($v['nuevos'])===count($x['payload']['movimientos']),'Reportes acepta el envío: '.json_encode($v['errores']));
    }
}
echo "OK cobros de negocios recuperados · $checks comprobaciones\n";
