<?php
require __DIR__.'/../app/autoload.php';
use App\Services\MarketInventory as I;
$row=['ref'=>'a','barrio'=>'Manga','tipo'=>'Casa','situacion_al_corte'=>'disponible','modalidad'=>'arriendo','canon'=>1000000,'consultas'=>['tareas'=>3]];
$stock=I::inventory(['inmuebles'=>[$row,$row,['ref'=>'b','modalidad'=>'mixta','precio_venta'=>150000000,'contrato_al_corte'=>['inicio'=>'2026-01-01']]+$row,
    ['ref'=>'c','modalidad'=>'venta','situacion_al_corte'=>'incierto']+$row,
    ['ref'=>'d','contrato_al_corte'=>['inicio'=>'2026-01-01']]+$row]]);
if(count($stock['units'])!==2||$stock['duplicates']!==1||$stock['occupied']!==1||$stock['uncertain']!==1)throw new Exception('Cobertura');
if($stock['units'][1]['rent']||!$stock['units'][1]['sale'])throw new Exception('Mixto ocupado');
if(I::signals($stock,$stock)[0]!==['arriendo','Manga','Casa',6,2,1,1000000,1000000])throw new Exception('Cruce');
if(I::inventory(['inmuebles'=>[$row,['tipo'=>'Local']+$row]]))throw new Exception('Conflicto');
$mixed=['ref'=>'m','modalidad'=>'mixta','precio_venta'=>150000000]+$row;
$sale=['ref'=>'v','modalidad'=>'venta']+$row;
$catalog=I::inventory(['inmuebles'=>[$row,$sale,$mixed,$mixed]]);
if(count($catalog['units'])!==3||$catalog['duplicates']!==1||
    $catalog['modes']!==['arriendo'=>1,'mixta'=>1,'venta'=>1]||
    !$catalog['units'][2]['rent']||!$catalog['units'][2]['sale'])throw new Exception('Mixto contado dos veces');
echo "Oferta, cruces, contratos y duplicados correctos\n";
