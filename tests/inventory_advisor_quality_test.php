<?php
use App\Services\AdvisorListingQuality as Q;
foreach(['AdvisorListingQuality','InventoryStrategy','InventoryValue'] as $s)require __DIR__."/../app/Services/$s.php";
function checkQ($ok){if(!$ok)throw new RuntimeException('Control de captación');}
$stock=[];
for($i=1;$i<=6;$i++)$stock[]=['ref'=>"r$i",'modalidad'=>'mixta','barrio'=>'Manga','tipo'=>'Apartamento','destinacion'=>'Vivienda','estrato'=>5,'amoblado'=>false,'area_m2'=>100,'canon'=>$i===1?116:100,'precio_venta'=>$i===1?80:100,'situacion_al_corte'=>'disponible'];
$items=[['month'=>1,'ejecutado'=>2,'detalle'=>[['_ID'=>1,'ref'=>'r1','id_empleado'=>3,'categoria'=>'Arriendo/Venta'],['_ID'=>2,'ref'=>'r2','id_empleado'=>4,'categoria'=>'Venta']]]];
$read=static fn($s,$l)=>Q::inspect($items,$s,3,$l,1,1)['rows'];
checkQ(count($read($stock,'venta'))===1);
checkQ($read($stock,'venta')[0]['state']==='Por debajo');
checkQ($read($stock,'arriendo')[0]['state']==='Por encima');
$stock[0]['canon']=115;
checkQ($read($stock,'arriendo')[0]['state']==='En rango');
$stock[1]['amoblado']=true;
checkQ($read($stock,'venta')[0]['state']==='Muestra insuficiente');
$stock[0]['area_m2']=0;
checkQ($read($stock,'venta')[0]['state']==='Revisar datos');
checkQ(!Q::inspect($items,$stock,4,'arriendo',1,1)['rows']);
