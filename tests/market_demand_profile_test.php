<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\MarketDemandProfile as Profile;
function checkDemand(bool $ok):void{if(!$ok)throw new RuntimeException('Perfil de demanda incorrecto');}
$base=['tipo_inmueble'=>'Casa','barrios_aceptados'=>[['barrio'=>'Manga'],['barrio'=>'Centro'],['barrio'=>'Manga']],'canon_tope'=>2000000];
$rows=[
    ['id_busqueda'=>'A','creada'=>'2026-02-01','demanda'=>$base],
    ['id_busqueda'=>'A','creada'=>'2026-01-01','demanda'=>[]],
    ['id_busqueda'=>'B','creada'=>'2026-01-01','demanda'=>['canon_tope'=>4000000]+$base],
    ['id_busqueda'=>'C','creada'=>'2026-01-01','demanda'=>['tipo_inmueble_consultado'=>'Local','barrio_inmueble_consultado'=>'Centro','preferencia_barrio'=>'sin_preferencia']],
    ['estado'=>['grupo'=>'excluida']]
];
$s=Profile::profile($rows,false);
checkDemand($s['count']===3 && $s['complete']===2 && $s['open']===1 && $s['typed']===2);
checkDemand(count($s['districts'])===2);
foreach($s['districts'] as $district){
    checkDemand($district['direct']===2 && $district['count']===2);
    $bands=$district['types'][0]['bands'];
    checkDemand(array_column($bands,'name')===['$2.000.000 a menos de $3.000.000','$4.000.000 a menos de $5.000.000']);
    checkDemand(array_sum(array_column($bands,'count'))===2);
}
checkDemand(count($s['zones'])===2 && $s['zones'][0]['count']===2 && $s['segments'][0]['median']===3000000.0);
checkDemand(Profile::profile($rows,true)['priced']===0 && !Profile::profile([[]],true));
checkDemand($s['sources']['type']['ad']===1 && $s['sources']['area']['ad']===0);
$history=[
    ['campo'=>'barrio_pedido','valor'=>'Manga','fuente'=>'historial'],
    ['campo'=>'barrio_pedido','valor'=>'MANGA'],
    ['campo'=>'barrio_pedido','valor'=>'Centro','fecha'=>'2026-12-02'],
    ['campo'=>'canon_tope','valor'=>1500000],
    ['campo'=>'precio_compra_maximo','valor'=>280000000]
];
$chain=[
    ['id_busqueda'=>'X','creada'=>'2026-01-01','demanda'=>['extraidos_de_texto'=>$history]],
    ['id_busqueda'=>'X','creada'=>'2026-02-01','demanda'=>['tipo_inmueble_consultado'=>'Casa','barrio_inmueble_consultado'=>'Bosque']],
    ['id_busqueda'=>'Y','creada'=>'2026-02-01','demanda'=>['extraidos_de_texto'=>$history]+$base]
];
foreach([false,true] as $sale){
    $p=Profile::profile($chain,$sale,'2026-11');
    foreach($p['sources'] as $counts)checkDemand(array_sum($counts)===2);
    checkDemand($p['sources']['area']['note']===1 && $p['sources']['area']['direct']===1);
    checkDemand($p['segments'][0]['origin']['type']==='ad' && $p['segments'][0]['area']==='MANGA');
    checkDemand($p['segments'][0]['median']===($sale?280000000.0:1500000.0));
    checkDemand(array_sum(array_column($p['segments'],'count'))===2);
    checkDemand($p['districts'][0]['note']===1 && $p['districts'][0]['count']===2);
    if($sale)checkDemand($p['districts'][0]['types'][0]['bands'][0]['name']==='$250.000.000 a menos de $400.000.000');
}
$chain[1]['demanda']['extraidos_de_texto'][]=['campo'=>'canon_tope','valor'=>2000000];
checkDemand(Profile::profile($chain,false)['conflicts']===1);
$activity=['total_year'=>2,'serie_mensual'=>[['month'=>4,'total'=>2]],'por_uso'=>[['categoria'=>'Habitar','total'=>2]]];
checkDemand(!Profile::activity($activity,5,5));
$profile=Profile::activity($activity,4,4)+['search'=>$s];
$view='markets';$m=4;$year=2026;$cut=11;$base='';$id=0;$sales=false;$demandOnly=true;
$months=App\Services\AdvisorReview::MONTHS;
$h=static fn($s)=>htmlspecialchars((string)$s);
$money=static fn($n)=>$n===null?'Pendiente':(string)$n;
ob_start();
require __DIR__.'/../app/Views/finanzas/partials/asesor_menu.php';
require __DIR__.'/../app/Views/finanzas/partials/mercados.php';
$html=ob_get_clean();
checkDemand(str_contains($html,'Ver detalle de Manga') && str_contains($html,'$2.000.000 a menos de $3.000.000'));
checkDemand(str_contains($html,'value="demand"') && str_contains($html,'Centro o Manga') && str_contains($html,'line=venta&amp;year=2026&amp;month=4'));
$cut=0;
ob_start();
require __DIR__.'/../app/Views/finanzas/partials/mercados.php';
$html=ob_get_clean();
checkDemand(!str_contains($html,'Manga') && str_contains($html,'aún no tiene cierre'));
echo "Perfil de demanda verificado\n";
