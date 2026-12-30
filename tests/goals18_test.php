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
 assert18(substr_count($html,'name="block18"')===3);
 assert18(count($rows18)>90);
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
