<?php
require __DIR__.'/../app/autoload.php';
use App\Services\CompanyResults14;
$b=['id_empleado'=>1,'year'=>2026,'month'=>2,'tipo_valor'=>'cantidad','cantidad'=>5];
$data=['plan'=>['presupuestos'=>[
    ['id_tipo'=>7,'id_area'=>1,'area'=>'Arrendamientos']+$b,
    ['id_tipo'=>21,'id_area'=>2,'area'=>'Ventas']+$b]],
    7=>['items'=>[['month'=>2,'ejecutado'=>0]]],
    21=>['items'=>[['month'=>2,'ejecutado'=>2,'detalle'=>[['_ID'=>1,'categoria'=>'Venta'],['_ID'=>2,'categoria'=>'Arriendo/Venta']]]]],
    9=>['colocaciones'=>[['year'=>2026,'month'=>2,'total'=>4],['year'=>2025,'month'=>2,'total'=>7]]]];
$r=CompanyResults14::build($data,2026,2,2);
if($r[21]['actual']!==1||$r[21]['plan']!=5||$r[7]['actual']!=0||$r[7]['plan']!=5||$r[9]['actual']!==4||$r['own']!==null)throw new RuntimeException('Separación de líneas');
$r=CompanyResults14::build($data,2026,0,2);
if($r[21]['actual']!==null||$r[7]['plan']!==null)throw new RuntimeException('Falta enero');
echo 'OK 1.4';
