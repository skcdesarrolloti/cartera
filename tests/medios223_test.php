<?php
require __DIR__.'/../app/autoload.php';
use App\Services\MarketDemandProfile as Profile;
foreach([false,true] as $sale){
    $rows=[
        ['id_busqueda'=>'a','creada'=>'2026-01-01','medio'=>'Sitio web','estado'=>['comercial'=>$sale?'Vendido':'Entregado']],
        ['id_busqueda'=>'a','creada'=>'2026-01-02','medio'=>'Otro','demanda'=>['barrios_pedidos'=>['Manga']]],
        ['id_busqueda'=>'b','creada'=>'2026-02-01','medio_primer_contacto'=>'Aviso','demanda'=>['barrio_inmueble_consultado'=>'Manga']],
        ['id_busqueda'=>'c','creada'=>'2026-02-01','medio'=>'Web','demanda'=>['barrios_pedidos'=>['Bosque','Manga']]],
        ['id_busqueda'=>'d','creada'=>'2026-02-01','medio'=>'Web'],
        ['id_busqueda'=>'e','creada'=>'2026-02-01','medio'=>'Web','demanda'=>['extraidos_de_texto'=>[['campo'=>'barrio_pedido','valor'=>'Crespo']]]]
    ];
    $a=Profile::comparisonVolume($rows,$sale,'2026-02')['behavior']['channelsByZone'];
    $b=Profile::profile($rows,$sale,'2026-02',null,[])['behavior']['channelsByZone'];
    if($a!==$b||count($a)!==4||$a['manga']['channels']['Sitio web']['won']!==1||$a['manga']['channels']['Aviso']['ad']!==1||
        $a['crespo']['channels']['Web']['note']!==1||$a['varias zonas']['channels']['Web']['n']!==1)throw new Exception('Atribución 223');
}
echo "OK medios por barrio, dos líneas y períodos\n";
