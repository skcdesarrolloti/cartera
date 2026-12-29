<?php
require __DIR__.'/../app/Services/AdvisorQualityGoals.php';
require __DIR__.'/../app/Services/DemandJourney.php';
require __DIR__.'/../app/Services/SalesReview.php';
use App\Services\AdvisorQualityGoals as G;
use App\Services\SalesReview;
function testQuality(bool $ok):void{if(!$ok)throw new RuntimeException('Calidad de información');}
$v=['first'=>'90','field'=>'5','repeat'=>'5','hours'=>'24'];
$a=G::revise(['goals313'=>[123]],'arriendo',$v,0,8);
$b=G::revise($a,'venta',['first'=>'91,25']+$v,0,8);
$c=G::revise($b,'arriendo',['hours'=>'16']+$v,1,8);
testQuality($c['advisorQuality'][2027]['venta']['values']['first']===91.25);
testQuality($c['advisorQuality'][2027]['arriendo']['values']['hours']===16.0&&$c['goals313']===[123]);
foreach([['first'=>'100.1'],['field'=>'-1'],['hours'=>'0'],['repeat'=>[]]] as $bad){
    try{G::revise($b,'venta',$bad+$v,1,8);testQuality(false);}catch(InvalidArgumentException){}
}
try{G::revise($c,'arriendo',$v,1,8);testQuality(false);}catch(RuntimeException $e){testQuality($e->getMessage()==='Versión desactualizada');}
foreach(['Consultor de arriendo','Consultor de ventas'] as $cargo){
    $auth=['cargo'=>$cargo,'id_empleado'=>999987];
    testQuality(!SalesReview::marketing($auth)&&SalesReview::personalLine($auth)!==null);
}

require_once __DIR__.'/../app/Services/MarketBalance47.php';
use App\Services\MarketBalance47 as B;
$d=G::revise($c,'venta',['budget'=>'96,25','first'=>'91.25']+$v,1,8);
$e=G::revise($d,'arriendo',['budget'=>'93','hours'=>'16']+$v,2,8);
testQuality($e['advisorQuality'][2027]['venta']['values']['budget']===96.25);
testQuality($e['advisorQuality'][2027]['arriendo']['values']['budget']===93.0);
testQuality($e['advisorQuality'][2027]['arriendo']['values']['hours']===16.0);
try{G::revise($e,'venta',['budget'=>'101']+$v,2,8);testQuality(false);}catch(InvalidArgumentException){}
$trace=['registro_presupuesto'=>['id_empleado'=>15,'conciliado'=>true]];
$yes=['tiene_presupuesto'=>'Sí','moneda'=>'COP']+$trace;
$rent=['canon_tope'=>2000000,'canon_incluye_administracion'=>false]+$yes;
testQuality(B::registration($rent,false,'direct')===[15,true]);
testQuality(B::registration(['canon_minimo'=>3000000]+$rent,false,'direct')===[15,false]);
testQuality(B::registration(['canon_tope'=>2000000]+$yes,false,'direct')===[15,false]);
testQuality(B::registration($yes,true,'empty')===[15,false]);
testQuality(B::registration(['precio_compra_maximo'=>200000000]+$yes,true,'direct')===[15,true]);
testQuality(B::registration(['tiene_presupuesto'=>'No']+$trace,true,'empty')===[15,true]);
testQuality(B::registration($trace,true,'empty')===null);
testQuality(B::registration(['tiene_presupuesto'=>'No'],true,'empty')===null);
$stats=[15=>['valid'=>3,'base'=>4],16=>['valid'=>1,'base'=>1]];
testQuality(B::score($stats,15)['rate']==75&&B::score($stats,0)['rate']==80&&B::score($stats,17)['rate']===null);
