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
$future=CompanyResults14::load(2027,0,0,['budgets'=>[
    ['year'=>2027,'id_tipo'=>5,'id_area'=>1,'area'=>'Arrendamientos']+$b,
    ['year'=>2027,'id_tipo'=>26,'id_area'=>2,'area'=>'Ventas','tipo_valor'=>'valor','amount'=>900000] + $b
]])[2027]['months'];
if(count($future)!==12||$future[2][5]['plan']!==5||$future[2][26]['plan']!=900000||$future[2][26]['actual']!==null||$future[1][5]['plan']!==null)throw new RuntimeException('Presupuesto sin cierre');
if($r['months'][2][9]['actual']!==4||$r['months'][3][9]['actual']!==null)throw new RuntimeException('Corte mensual');
