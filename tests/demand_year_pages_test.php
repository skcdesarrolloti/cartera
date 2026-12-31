<?php
require __DIR__.'/../app/autoload.php';
use App\Services\DemandYearPages;
$pages=new DemandYearPages(2026);
$query=static function(int $year,int $cursor=0){
    $detail=['route'=>'detail','year'=>$year,'tema'=>'Arriendo'];
    return ['detail'=>$cursor?['cursor'=>$cursor]+$detail:$detail];
};
$fetch=static function($batch){
    $result=[];
    foreach($batch as $key=>$q){
        $cursor=$q['cursor']??0;
        $result[$key]=[json_encode(['success'=>true,'tema'=>'Arriendo','filas'=>[[$q['year'],$cursor]],'paginacion'=>['siguiente_cursor'=>$cursor?null:99]]),200];
    }
    return $result;
};
$never=static fn()=>throw new RuntimeException('Petición duplicada');
foreach([0,42] as $cursor){
    $q=$query(2026,$cursor);
    if($pages->read($q,$fetch)!==$fetch($q))throw new RuntimeException('Año actual');
}
foreach([0,99] as $cursor){
    $q=$query(2025,$cursor);
    if($pages->read($q,$never)!==$fetch($q))throw new RuntimeException('Cursor del comparativo');
}
$pages=new DemandYearPages(2026);
$pages->read($query(2026),fn($batch)=>['prior22'=>[null,503]]);
$q=$query(2025);
if($pages->read($q,$fetch)!==$fetch($q))throw new RuntimeException('Recuperación');
$pages=new DemandYearPages(2026);
$pages->read($query(2026),$fetch);
$q=$query(2025,99);
if($pages->read($q,$fetch)!==$fetch($q))throw new RuntimeException('Año anterior más largo');
echo "OK años independientes, recuperación y páginas adicionales\n";
