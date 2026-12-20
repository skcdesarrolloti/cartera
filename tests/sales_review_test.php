<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\SalesReview;
$source=['staff'=>['funcionarios'=>[
    ['id_empleado'=>1,'nombre'=>'A','nombre_cargo'=>'Consultor de Venta'],
    ['id_empleado'=>2,'nombre'=>'B','nombre_cargo'=>'Consultor de Arriendo']]],
    25=>['items'=>[['month'=>11,'ejecutado'=>2,'meta'=>19,'detalle'=>[['_ID'=>11,'id_empleado'=>1],['_ID'=>12,'id_empleado'=>1]]]]]];
foreach([[1,'Ventas',3],[2,'Ventas',5],[1,'Arrendamientos',10]] as [$key,$area,$goal]){
    $source['plans']['presupuestos'][]=['area'=>$area,'id_empleado'=>$key,'year'=>2026,'month'=>11,'id_tipo'=>25,'tipo_valor'=>'cantidad','cantidad'=>$goal];
}
$r=SalesReview::build($source,2026,11,11,1);
if(array_keys($r['team'])!==[1]||$r['rows'][5]!==['Negocios','3','2','66,7 %','1'])throw new Exception('Línea o metas');
if(SalesReview::build($source,2026,11,11,0)['rows'][5][1]!=='8')throw new Exception('Consolidado');
if(SalesReview::build($source,2026,11,10,1)['rows'][5][2]!=='Pendiente')throw new Exception('Corte');
if(SalesReview::marketing(['cargo'=>'Consultor de Venta'])||!SalesReview::marketing(['cargo'=>'Mercadeo']))throw new Exception('Rol');
foreach(SalesReview::EXTERNAL as $key=>$name){
    $source['staff']['funcionarios'][]=['id_empleado'=>$key,'nombre'=>$name,'nombre_cargo'=>'Consultoría comercial'];
    $source['tickets']['por_funcionario'][]=['id_empleado'=>$key];
}
foreach([2026,2027] as $year){
    if($year===2027)unset($source['tickets']);
    $report=SalesReview::build($source,$year,11,$year===2026?11:0,0);
    if(array_keys($report['team'])!==($year===2027?[]:[1,1223,1225]))throw new Exception('Consultores externos');
}
$plan=['staff'=>$source['staff'],'plans'=>['presupuestos'=>[]]];
foreach([1223,1225] as $key){
    if(SalesReview::build($plan,2027,0,0,$key)['assigned'])throw new Exception('Meta anticipada');
    $row=['year'=>2027,'month'=>2,'area'=>'Ventas','id_empleado'=>$key,'id_tipo'=>26,'tipo_valor'=>'valor','amount'=>150000000];
    $plan['plans']['presupuestos'][]=$row;
    $plan['plans']['presupuestos'][]=$row;
    $r=SalesReview::build($plan,2027,0,0,$key);
    if(!str_contains($r['team'][$key]['name']??'','alianza'))throw new Exception('Alianza con presupuesto');
    if($r['schedule'][26]!==[2=>'$ 150.000.000']||$r['byCode'][26][2]!=='Pendiente')throw new Exception('Asignación individual');
}
if(SalesReview::build($plan,2027,0,0,0)['byCode'][26][1]!=='$ 300.000.000')throw new Exception('Duplicidad');
$plan['staff']['funcionarios'][]=['id_empleado'=>2998,'nombre'=>'Retirada','nombre_cargo'=>'Consultor de Venta'];
$plan['plans']['presupuestos'][]=['id_empleado'=>2998]+$row;
$plan['plans']['presupuestos'][]=['id_empleado'=>1,'amount'=>0]+$row;
$check=SalesReview::build($plan,2027,0,0,0);
if(array_keys($check['team'])!==[1223,1225]||$check['byCode'][26][1]!=='$ 300.000.000')throw new Exception('Retirada o sin asignación');
$plan[19]['items'][]=['month'=>2,'ejecutado'=>3,'detalle'=>[
    ['_ID'=>1,'id_empleado'=>1225,'categoria'=>'Venta'],
    ['_ID'=>2,'id_empleado'=>1225,'categoria'=>'Arriendo'],
    ['_ID'=>3,'id_empleado'=>1223,'categoria'=>'Venta']]];
if(SalesReview::build($plan,2027,2,2,1225)['byCode'][19][2]!=='1')throw new Exception('Detalle cruzado');
echo "Ventas, metas, corte y perfiles verificados\n";
