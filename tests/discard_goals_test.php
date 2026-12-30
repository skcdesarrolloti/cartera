<?php
require __DIR__.'/../app/autoload.php';
use App\Services\DiscardGoals as G;
function checkGoal(bool $b){if(!$b)throw new RuntimeException('Meta de descarte '.debug_backtrace()[0]['line']);}
checkGoal(G::get([],'arriendo')['rate']===70&&G::get([],'venta')['rate']===75);
$old=['version'=>3,'rate'=>68];
checkGoal(!G::get($old,'venta')['complete']&&G::get($old,'venta')['rate']===68);
$controls=['unassigned'=>'0','evidence'=>'99.75','actions'=>'95','visits'=>'1'];
$record=G::update($old,67.25,$controls,1,3);
checkGoal(G::get($record,'venta')['complete']&&$record['version']===4);
$next=G::update($record,69,null,1,4);
checkGoal($next['controls']===$record['controls']&&$next['rate']===69.0);
checkGoal(G::get($next,'venta')['values']['green']===80);
$custom=G::update($record,69,['green'=>90,'amber'=>55]+$controls,1,4);
checkGoal(G::update($custom,68,null,1,5)['controls']['green']===90.0);
foreach([[],['green'=>90]+$controls,['green'=>50,'amber'=>50]+$controls,['green'=>101,'amber'=>60]+$controls,['visits'=>0.5]+$controls,['evidence'=>101]+$controls,['actions'=>-1]+$controls,['unassigned'=>'']+$controls] as $invalid){
 try{G::update($old,70,$invalid,1,3);checkGoal(false);}catch(InvalidArgumentException){}
}
try{G::update($next,72,null,1,3);throw new Exception('Versión obsoleta');}catch(RuntimeException){}
foreach(['arriendo','venta'] as $line){
 $h=static fn($s)=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
 $year=2027;$m=0;
 ob_start();require __DIR__.'/../app/Views/finanzas/partials/kpi_descartes.php';$out=ob_get_clean();
 checkGoal(substr_count($out,'data-goal="')===7&&substr_count($out,'Pendiente de API')===4);
}
echo "OK metas, edición parcial, validación, concurrencia y ambas líneas\n";

