<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{MarketInventory,OfferProjection};
$unit=['modalidad'=>'arriendo','barrio'=>'Torices','tipo'=>'Casa','estrato'=>3,'canon'=>1200000,
    'intervalos'=>[['fin'=>'2026-01-10','motivo_fin'=>'Arrendado']]];
$requests=[['zone'=>'Manga','type'=>'Apartamento','stratum'=>4,'low'=>2000000,'qty'=>1]];
foreach([1,3,60] as $n){
    $data=MarketInventory::allocation([$unit,['tipo'=>'Local']+$unit,['canon'=>null]+$unit],
        '2026-01-01','2026-11-30',['units'=>[]],$requests,OfferProjection::options(),$n);
    $rows=array_merge(...array_values($data['groups']));
    if($data['total']!==2||array_sum(array_column($rows,'qty'))!==$n||array_sum(array_column($rows,'first'))!==1)
        throw new Exception('Reparto incorrecto');
}
echo "Distribución y prioridades conciliadas\n";
