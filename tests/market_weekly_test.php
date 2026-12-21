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
if($b['lines']['arriendo']['qty']||$b['lines']['arriendo']['rows'][0]['check']!==1||$run([]))throw new Exception('Incertidumbre');
if(substr_count(MarketWeeklyPdf::render($a),'/Type /Page ')!==2)throw new Exception('PDF');
echo "Mercados semanal OK\n";
