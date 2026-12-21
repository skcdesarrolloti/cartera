<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{MarketInventory as I,AdvisorGrowth as G};
$a=G::objectives(['staff'=>50,'funnel'=>[['tasks'=>3091,'studies'=>575,'deals'=>292]]]);
if($a['gap']!==44||$a['required']!==619)throw new Exception('Umbral');
$ad=['barrio'=>'Manga','tipo'=>'Apartamento','modalidad'=>'arriendo','situacion_al_corte'=>'disponible',
    'estrato'=>5,'canon'=>1500000,'consultas'=>['tareas'=>35]];
$base=I::inventory(['inmuebles'=>[['ref'=>1]+$ad,['ref'=>2]+$ad,['ref'=>1]+$ad]]);
$live=I::inventory(['inmuebles'=>[['ref'=>3]+$ad,['ref'=>4,'estrato'=>4]+$ad,['ref'=>5,'canon'=>2000000]+$ad]]);
$row=I::targets($base,$live,0,11)[0];
if($row['available']!==1||$row['goal']!==2||$row['gap']!==1||$row['stratum']!=='5'||$row['high']!==2000000)throw new Exception('Segmento');
$live['units'][]=['stratum'=>null]+$live['units'][0];
$row=I::targets($base,$live,0,11)[0];
if($row['gap']!==0||$row['verify']!==1)throw new Exception('Falta estrato');
$single=I::inventory(['inmuebles'=>[['ref'=>7]+$ad]]);
if(I::targets($single,$live,1,11)[0]['verify']!==2)throw new Exception('Anuncio único');
if(I::targets($base,[],0,11)||I::targets($base,$live,12,11))throw new Exception('Inventario pendiente');
echo "Umbral y oferta piloto verificados\n";
