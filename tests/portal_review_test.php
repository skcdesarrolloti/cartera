<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{PortalReview as P,MarketDemandProfile};
function assertReview(bool $ok){if(!$ok)throw new RuntimeException('Evaluación de portales '.debug_backtrace()[0]['line']);}
assertReview(P::valid('2025-01','2025-12','2026-12'));
foreach([['2025-00','2025-01'],['2025-11','2025-09'],['2025-12','2026-01'],['2026-03','2026-13'],['2027-01','2027-02']] as [$x,$y])assertReview(!P::valid($x,$y,'2026-12'));
$d=['total_llamadas'=>11,'tickets_creados'=>4,'tickets_merecian'=>5,
    'por_medio'=>[['categoria'=>'Ciencuadras','total'=>11]],'por_motivo'=>[['categoria'=>'Venta','total'=>11]]];
assertReview(P::calls(['data'=>$d],'Cien Cuadras','Venta')===['calls'=>11,'tasks'=>4,'discard'=>6,'pending'=>1]);
assertReview(!P::calls(['data'=>$d],'Proppit','Venta'));
assertReview(!P::calls(['data'=>$d],'Cien Cuadras','Arriendo'));
unset($d['tickets_merecian']);
assertReview(P::calls(['data'=>$d],'Cien Cuadras','Venta')['discard']===null);
$t=['creada'=>'2026-01-04','estado'=>['grupo'=>'activo'],'medio'=>'Proppit','socialVisits'=>2,'id_busqueda'=>'A'];
$b=MarketDemandProfile::comparisonVolume([$t,$t,['id_busqueda'=>'B','socialVisits'=>0]+$t],false)['behavior'];
assertReview($b['visitedSearches']['Proppit']===1&&$b['socialVisits']['Proppit']===4);
echo "OK rangos, filtros, descartes y visitas\n";
$cut=json_decode(file_get_contents(__DIR__.'/../app/Data/proppit-2026-12-30.json'),true,512,JSON_THROW_ON_ERROR);
foreach(['arriendo'=>[485,422,39,78],'venta'=>[168,147,12,6]] as $line=>$expected){
 $totals=[0,0,0,0];
 foreach($cut[$line] as [$name,$monthly])foreach($monthly as [$month,$n,$d,$missing,$other]){
  assertReview($month>=1&&$month<=12&&$n>=$d&&$d>=$missing+$other);
  foreach([$n,$d,$missing,$other] as $i=>$v)$totals[$i]+=$v;
 }
 assertReview($totals===$expected);
}
