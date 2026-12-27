<?php
declare(strict_types=1);
use App\Services\InventoryPriorities as P;
use App\Services\MarketInventory as I;
use App\Repositories\PromotionBoard as B;
foreach(['InventoryStrategy','MarketInventory','InventoryAvailability','InventoryValue','InventoryPriorities'] as $file)require __DIR__.'/../app/Services/'.$file.'.php';
require __DIR__.'/../app/Repositories/PromotionBoard.php';
function assertP($value){if(!$value)throw new RuntimeException('Error de prioridades');}
$u=['ref'=>'1','modalidad'=>'mixta','situacion_al_corte'=>'disponible','promocion'=>['estado'=>'al_dia','cotizable'=>true],
    'tipo'=>'Apartamento','amoblado'=>'No','destinacion'=>'Vivienda','area_m2'=>80,'canon'=>4000000,'precio_venta'=>400000000,'estrato'=>5,
    'intervalos'=>[['inicio'=>'2026-12-31','vigente'=>true]]];
$local=['tipo'=>'Local','destinacion'=>'Comercio','area_m2'=>49]+$u;
$units=[$u,$u,['ref'=>'2','area_m2'=>120]+$u,['ref'=>'3','estrato'=>6,'contrato_al_corte'=>true]+$u,
    ['ref'=>'4','amoblado'=>'Sí']+$u,['ref'=>'5']+$local,['ref'=>'6','area_m2'=>50]+$local,
    ['ref'=>'7','tipo'=>'Oficina']+$local,['ref'=>'8','tipo'=>'Bodega','promocion'=>['estado'=>'vencido','cotizable'=>false]]+$local];
$live=I::operational(['inmuebles'=>$units]);
$data=P::measure($units,$live,'2027-01-10');
$a=$data['arriendo'];$v=$data['venta'];
assertP($a['e5_count']===[1,1]&&$a['e5_days']===[10.0,1]&&$a['e6_count']===[0,0]);
assertP($v['e6_rate']===[5000000.0,1]&&$a['furnished_rate']===[50000.0,1]);
assertP($a['local_count'][0]===1&&$a['office_count'][0]===1&&$a['warehouse_days']===[null,0]);
foreach(['arriendo','venta'] as $line){
    $goals=P::goals($line);
    assertP(count($goals)===10&&$goals===P::goals($line,$goals)&&!isset($goals['restore']));
    foreach([['e5_count'=>0]+$goals,['e5_days'=>-1]+$goals,['restore'=>1]+$goals,[]] as $invalid){
        try{P::goals($line,$invalid);assertP(false);}catch(InvalidArgumentException){}
    }
    echo json_encode($goals).PHP_EOL;
}
$batch=['availability'=>$live,'priorities314'=>$data,'cases'=>[]];
$board=B::merge([],$batch,'2027-01-10');
$board=B::merge($board,$batch,'2027-01-11');
assertP(count($board['priorityCuts'])===1&&$board['priorityCuts']['2027-01']['date']==='2027-01-11');
assertP(!isset($board['stats']['priorities314']));
