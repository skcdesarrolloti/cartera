<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{MarketWeekly,MarketWeeklyPdf,MarketInventory};
$zones=[['ciudad'=>'Cartagena','clave'=>'manga','barrio'=>'Manga']];
$unit=['modalidad'=>'arriendo','situacion_al_corte'=>'no','tipo'=>'Apartamento','barrio'=>'Manga',
    'estrato'=>4,'canon'=>1500000,'consultas'=>['tareas'=>4]];
$base=MarketInventory::inventory(['inmuebles'=>[['ref'=>1]+$unit,['ref'=>2]+$unit]]);
$live=['date'=>'2026-12-27','units'=>[]];
$rows=MarketInventory::targets($base,$live,0,11);
$run=static fn($stock)=>MarketWeekly::build([...$zones,...$zones],$stock,$base,null,$rows,null,0,11,2027);
$a=$run($live);
if($a['week']!=='21/12/2026 – 27/12/2026'||$a['catalog']!==1||$a['lines']['arriendo']['qty']!==1
    ||$a['lines']['venta']['qty']||$a['lines']['arriendo']['missing'][0]['prior']!==null)throw new Exception('Semana y líneas');
$b=$run($live+['unclear'=>['arriendo'=>['manga'=>true]]]);
if($b['lines']['arriendo']['qty']!==1||$b['lines']['arriendo']['rows'][0]['check']!==0||$run([]))throw new Exception('Incertidumbre');
foreach([['tipo'=>'Local'],['barrio'=>'Crespo'],['estrato'=>5],['canon'=>2000000],['modalidad'=>'venta'],['contrato_al_corte'=>true],[],['canon'=>null]] as $diff){
    $case=$diff+['situacion_al_corte'=>'incierto','ref'=>3]+$unit;
    $current=MarketInventory::inventory(['inmuebles'=>[$case,$case]]);
    $target=MarketInventory::targets($base,$current,0,11)[0];
    $expected=(int)(!$diff||array_key_exists('canon',$diff)&&$diff['canon']===null);
    if($target['verify']!==$expected||$target['gap']!==1-$expected||count($target['uncertainRefs'])!==$expected)throw new Exception('Perfil incierto');
}
$sale=['modalidad'=>'venta','precio_venta'=>300000000,'consultas'=>['tareas'=>60]]+$unit;
$history=MarketInventory::inventory(['inmuebles'=>[['ref'=>'a']+$sale,['ref'=>'b']+$sale]]);
foreach([300000000,400000000] as $price){
    $mixed=['ref'=>'x','modalidad'=>'mixta','contrato_al_corte'=>true,'precio_venta'=>$price,'situacion_al_corte'=>'incierto']+$sale;
    $stock=MarketInventory::inventory(['corte'=>['fecha'=>'2026-12-27'],'inmuebles'=>[$mixed]]);
    $profiles=MarketInventory::targets($history,$stock,0,11);
    $profile=$profiles[0];
    $line=MarketWeekly::build($zones,$stock,$history,null,$profiles,null,0,11,2027)['lines']['venta'];
    $held=(int)($price===300000000);
    if($profile['goal']<2||$profile['verify']!==$held||$line['qty']!==$profile['goal']-$held||$line['rows'][0]['check']!==$held)throw new Exception('Venta mixta');
}
if(substr_count(MarketWeeklyPdf::render($a),'/Type /Page ')!==2)throw new Exception('PDF');
echo "Mercados semanal OK\n";
