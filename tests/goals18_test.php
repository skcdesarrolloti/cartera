<?php
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{Goals18,PromotionWatch,Programs16};
function assert18($b){if(!$b)throw new RuntimeException('Configuración incorrecta');}
$pilotBoard=['rules'=>PromotionWatch::rules()];
$r=new class{public function query($k,$d=null){return $d;}};
$h='htmlspecialchars';$csrf='test';$manager=$actor=1;$cut=0;$m=1;
foreach([2027,2028] as $year)foreach(['arriendo','venta'] as $line){
 $sales=$line==='venta';
 ob_start();
 require dirname(__DIR__).'/app/Views/finanzas/partials/metas18.php';
 $html=ob_get_clean();
 assert18(substr_count($html,'name="block18"')===5);
 assert18(count($rows18)>90);
 assert18(!str_contains($html,'>Ver metas</a>')&&!str_contains($html,'>Ver origen</a>'));
 assert18(count($sets18)>=17);
 assert18(preg_match('~<script>(.*?)</script>~s',$html,$script)===1);
 $check=proc_open(['node','--check','-'],[['pipe','r'],STDOUT,STDERR],$pipes);
 fwrite($pipes[0],$script[1]);fclose($pipes[0]);assert18(proc_close($check)===0);
 assert18(count(array_filter($rows18,fn($row)=>str_contains($row[1],'LinkedIn · Publicaciones')))==1);
 if($year===2027)assert18(count(array_filter($rows18,fn($row)=>$row[1]==='TikTok · Captaciones exclusivas'&&$row[3]===0))===1);
 $local=array_filter($rows18,fn($i)=>$i[1]==='Local'&&$i[3]===6);
 assert18((bool)$local===($sales&&$year===2027));
 assert18(str_contains($html,'&lt;')&&str_contains($html,'≥')&&str_contains($html,'≤'));
}
$input=['amber'=>'88','version'=>'0'];
$board=Goals18::revise([],2027,'venta',$input,1);
assert18(Programs16::report($board,2027,'venta')['amber']===88);
assert18(Programs16::report($board,2027,'arriendo')['amber']===80);
assert18(Programs16::report($board,2028,'venta')['amber']===80);
foreach([$input,['amber'=>'0','version'=>'1'],['amber'=>'100','version'=>'1']] as $bad){
 try{Goals18::revise($board,2027,'venta',$bad,1);throw new RuntimeException('Regla inválida');}catch(InvalidArgumentException){}
}
echo "OK configuración, límites, operación, año y versión\n";

use App\Services\Registry18;
foreach(['arriendo','venta'] as $op)foreach(range(1,12) as $mo){
    $rows=Goals18::catalog([],2027,$op,$mo);
    $s=array_unique(array_map([Registry18::class,'section'],$rows));
    assert18(count($s)===4);
    $mix=App\Services\InventoryMix::proposal($op,$mo);
    assert18(array_sum($mix['type'])===100);
    $ready=Programs16::report([],2027,$op)['monthly'][$mo]['ready'];
    assert18($ready===($op==='venta'?65+5*intdiv($mo-1,3):97));
    assert18(count(array_filter($rows,fn($r)=>$r[1]==='Controlar la oferta cotizable'&&$r[3]===$ready))===1);
}
$stamp=Registry18::stamp($rows);
$d=Registry18::audit([],Registry18::approve([],2027,'venta',12,4,$stamp));
assert18(count($d['history18'])===1);
assert18(Registry18::approve($d,2027,'venta',12,4,$stamp)===$d);
$d2=Registry18::audit($d,Goals18::revise($d,2027,'venta',$input,1));
assert18(count($d2['history18'])===2);
try{Registry18::approve($d2,2027,'venta',12,4,$stamp);throw new RuntimeException();}catch(InvalidArgumentException){}
assert18(App\Services\DiscardGoals::get([], 'venta',2027,0)['rate']===65);
assert18(App\Services\DiscardGoals::get([], 'venta',2026,0)['rate']===75);
assert18(App\Services\DiscardGoals::get(['rate'=>72], 'venta',2027,0)['rate']===72);
assert18(PromotionWatch::rules()['quoteLimit']===1);
echo "OK 24 períodos, historial y aprobaciones\n";
