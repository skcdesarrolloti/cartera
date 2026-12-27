<?php
require_once __DIR__.'/../app/Services/PromotionWatch.php';
require __DIR__.'/../app/Services/InventoryAvailability.php';
use App\Services\InventoryAvailability as A;
function verify313($test){if(!$test)throw new RuntimeException('Fallo disponibilidad');}
$unit=['mode'=>'mixta','leased'=>true,'state'=>'alerta','stock'=>'disponible','ok'=>true,'due'=>'2027-01-06'];
$off=array_replace($unit,['state'=>'vencido','ok'=>false,'mode'=>'venta']);
$day=['a'=>$unit,'b'=>$off,'c'=>$off];
$ledger=A::track([],$day,'2027-01-01');
verify313($ledger===A::track($ledger,$day,'2027-01-01'));
$day['a']['validated']='2027-01-03';
$day['a']['due']='2027-04-03';
$day['a']['state']='al_dia';
$day['b']=array_replace($day['a'],['mode'=>'venta']);
unset($day['c']);
$ledger=A::track($ledger,$day,'2027-01-03');
$ledger=A::track($ledger,$day,'2027-01-07');
verify313(A::results($ledger['2027-01']['venta'])===['restore'=>[1,2],'prevent'=>[1,1],'ready'=>[2,2]]);
verify313(A::results($ledger['2027-01']['arriendo'])['ready']===[0,1]);
try{A::goals('venta',['ready'=>101]+A::goals('venta'));verify313(false);}catch(InvalidArgumentException){}
verify313(A::goals('arriendo')['ready']!==A::goals('venta')['ready']);
verify313($ledger['2027-01']['arriendo']['valid']===[1,1]);
verify313($ledger['2027-01']['venta']['valid']===[2,2]);
foreach(['arriendo','venta'] as $line){
    $goals=A::goals($line);
    verify313(count($goals)===15&&$goals['quotes']===95&&$goals['exposure']===100&&$goals['quality']===($line==='venta'?80:85)&&$goals['fullCheck']===100&&$goals['marketingCheck']===100&&$goals['intakeCheck']===100&&$goals['restore']===70&&$goals['reports']===100&&$goals['prevent']===95&&$goals['valid']===95&&$goals['diagnosis']===100&&$goals['reply']===85);
    verify313(A::goals($line,['reply'=>'84.25']+$goals)['reply']===84.25);
    try{A::goals($line,['reports'=>'100.01']+$goals);verify313(false);}catch(InvalidArgumentException){}
}
