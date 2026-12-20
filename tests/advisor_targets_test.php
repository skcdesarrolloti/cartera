<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{MarketInventory as I,AdvisorGrowth as G};
$a=G::objectives(['staff'=>50,'funnel'=>[['tasks'=>3091,'studies'=>575,'deals'=>292]]]);
if($a['gap']!==44||$a['required']!==619)throw new Exception('Umbral');
$base=['interest'=>['arriendo|manga|Apartamento'=>['arriendo','Manga','Apartamento',70,2]],'pricesByAd'=>['arriendo|manga|Apartamento'=>[100,200]]];
$live=['units'=>[['zone'=>'Manga','type'=>'Apartamento','rent'=>true,'sale'=>false,'canon'=>150]]];
$row=I::targets($base,$live,[['detalle'=>[['month'=>2,'barrio'=>'Manga','tipo_inmueble'=>'Apartamento','estrato'=>5,'_ID'=>2]]]],0,11)[0];
if($row['available']!==1||$row['goal']!==2||$row['gap']!==1||$row['stratum']!==5||$row['high']!=165)throw new Exception('Segmento');
if(I::targets($base,[],[],0,11))throw new Exception('Inventario pendiente');
echo "Umbral y oferta piloto verificados\n";
