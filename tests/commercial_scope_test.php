<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\{AdvisorReview as Review,SalesReview as Sales};
function expectScope(bool $pass):void{if(!$pass)throw new RuntimeException('Error de aislamiento comercial');}
putenv('CARTERA_DEMANDA_SUPERVISORES=85');
foreach([5,1508,2837,1223,1225,2997,2998] as $id){
    $auth=['id_empleado'=>$id,'cargo'=>match($id){5,1508,2837=>'Consultor de Arriendo',1223,1225=>'Consultoría comercial',default=>'Consultor de Venta'}];
    expectScope(!Sales::portalAccess($auth));
    expectScope(!\App\Services\MarketPortals::canInspect($auth));
    expectScope(Sales::personalLine($auth)===(in_array($id,[5,1508,2837])?'arriendo':'venta'));
}
foreach(['Gerencia General','Gerencia','Gerente General','Mercadeo','Supervisor comercial'] as $role)
    expectScope(\App\Services\MarketPortals::canInspect(['cargo'=>$role,'id_empleado'=>77]));
foreach(['Consultor de Marketing','Asesor de Venta','Gerencia comercial',''] as $role)
    expectScope(!\App\Services\MarketPortals::canInspect(['cargo'=>$role,'id_empleado'=>77]));
expectScope(!\App\Services\MarketPortals::canInspect(['cargo'=>'Gerencia General']));
foreach(['Gerencia General','Consultor de Marketing','Asesor de Venta',''] as $role)
    expectScope(!Sales::portalAccess(['cargo'=>$role,'id_empleado'=>77]));
foreach(['Supervisor comercial','Mercadeo','Asistente de Promocion y Colocacion'] as $role)
    expectScope(Sales::portalAccess(['cargo'=>$role,'id_empleado'=>77]));
expectScope(Sales::portalAccess(['id_empleado'=>85]));
$events=[
    ['_ID'=>100,'id_empleado'=>5,'categoria'=>'Arriendo'],
    ['_ID'=>101,'id_empleado'=>5,'categoria'=>'Venta'],
    ['_ID'=>102,'id_empleado'=>5,'categoria'=>'Arriendo o venta'],
    ['_ID'=>103,'id_empleado'=>1508,'categoria'=>'Arriendo']
];
expectScope(Review::ownActivity(['detalle'=>$events,'ejecutado'=>4],5)===2);
expectScope(Review::ownActivity(['detalle'=>$events,'ejecutado'=>4],1508)===1);
expectScope(Review::ownActivity(['detalle'=>$events,'ejecutado'=>7],5)===null);
expectScope(Review::ownActivity(['detalle'=>[$events[0],$events[0]],'ejecutado'=>2],5)===null);
$source=['staff'=>['funcionarios'=>[['id_empleado'=>2997,'nombre'=>'Persona A','nombre_cargo'=>'Consultor de Venta'],['id_empleado'=>2998,'nombre'=>'Persona B','nombre_cargo'=>'Consultor de Venta']]],
'sale'=>['inventario_actual'=>[['id_funcionario'=>2997,'venta'=>15,'arriendo'=>1,'venta_n'=>14],['id_funcionario'=>2998,'venta'=>500,'arriendo'=>0,'venta_n'=>10]]]];
$r=Sales::build($source,2026,11,11,2997);
$own=['asesor'=>2997,'linea'=>'venta','clase'=>'Apoyo','plazo'=>'2026-11-15','estado'=>'Pendiente','solicitud'=>'TAREA PROPIA','estrategia'=>'PRIVADA','evidencia'=>''];
$pdf=Sales::pdf($r,2997,[$own,['asesor'=>2998,'solicitud'=>'AJENA']+$own,['linea'=>'arriendo','solicitud'=>'OTRA LINEA']+$own]);
foreach(['TAREA PROPIA','Persona A','15 anuncios propios'] as $value)expectScope(str_contains($pdf,$value));
foreach(['PRIVADA','AJENA','OTRA LINEA','Persona B','500 anuncios propios'] as $value)expectScope(!str_contains($pdf,$value));
try{Sales::pdf($r,2998,[]);throw new Exception('Descarga cruzada');}catch(InvalidArgumentException){}
echo "Siete perfiles, permisos, actividad y PDF individual correctos\n";
