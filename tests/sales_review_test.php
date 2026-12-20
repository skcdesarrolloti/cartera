<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\SalesReview;
$source=['staff'=>['funcionarios'=>[
    ['id_empleado'=>1,'nombre'=>'A','nombre_cargo'=>'Consultor de Venta'],
    ['id_empleado'=>2,'nombre'=>'B','nombre_cargo'=>'Consultor de Arriendo']]],
    25=>['items'=>[['month'=>11,'ejecutado'=>2,'meta'=>19]]]];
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
    if(array_keys($report['team'])!==[1,1223,1225])throw new Exception('Consultores externos');
}
echo "Ventas, metas, corte y perfiles verificados\n";
