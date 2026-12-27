<?php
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
