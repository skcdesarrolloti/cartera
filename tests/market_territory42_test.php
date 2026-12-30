<?php
require __DIR__.'/../app/autoload.php';
use App\Services\SalesHistory322;
$d=['id_negocio'=>'one','fecha_ejecucion'=>'2025-12-01','intermediacion'=>'propia','confirmada'=>1,'tipo'=>'Apartamento','barrio'=>'Crespo'];
$source=['lineas'=>[['linea'=>'venta','conciliacion'=>['propias_confirmadas'=>1,'pendientes'=>1,'externas'=>1]]],
  'negocios'=>[$d,$d,['id_negocio'=>'two','confirmada'=>false]+$d,['id_negocio'=>'three','intermediacion'=>'externa']+$d,['id_negocio'=>'four','fecha_ejecucion'=>'2025-11-30']+$d],
  'ventas_por_conciliar'=>[['clase'=>'pendiente','codigo_inmueble'=>'123','fecha'=>'2025-12-31']]];
foreach([true,false] as $manager){
    $seen=[];
    $a=SalesHistory322::territory($source,2025,12,12,$seen,$manager);
    if(!$a['complete']||count($a['rows'])!==1||$a['codes']!==($manager?['123']:[]))throw new Exception('Fecha, modalidad, acceso o duplicados');
}
$source['lineas'][0]['conciliacion']['propias_confirmadas']=2;
$seen=[];
if(SalesHistory322::territory($source,2025,12,12,$seen,true)['complete'])throw new Exception('Detalle incompleto');
echo "OK 4.2\n";
