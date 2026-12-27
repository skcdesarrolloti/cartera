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
