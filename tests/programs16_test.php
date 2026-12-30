<?php
require __DIR__.'/../app/autoload.php';
use App\Services\Programs16 as P;
assert(count(P::LIST)===11);
assert(count(array_unique(array_column(P::LIST,0)))===5);
$input=['month'=>'7','goal'=>'92.5','actual'=>'9','base'=>'10','id'=>'ready','owner'=>'Analista','version'=>'0','proof'=>'Acta','due'=>'2026-08-01','action'=>'Corregir fichas'];
$save=fn($data,$r)=>P::save($data,2026,'arriendo',$r,4,'2026-12-30');
$d=$save([],$input);
assert(P::report($d,2026,'venta')['rows']===[]);
assert(P::report($d,2027,'arriendo')['rows']===[]);
assert(P::report($d,2026,'arriendo')['rows']['ready'][7]['goal']===92.5);
try{$save($d,$input);assert(false);}catch(DomainException){}
foreach([['goal'=>'101'],['actual'=>'11'],['proof'=>''],['due'=>'2026-02-30'],['action'=>''],['month'=>'13']] as $patch){
 try{$save([],$patch+$input);assert(false);}catch(InvalidArgumentException){}
}
try{P::save([],2027,'venta',$input,1,'2026-12-30');assert(false);}catch(InvalidArgumentException){}
$d['cases']=[['opened'=>'2026-07-01','due'=>'2026-07-10','handled'=>'2026-07-02','item'=>['mode'=>'arriendo']]];
$d['ledger313']['2026-07']['arriendo']['ready']=[1,3,'2026-07-04'];
$report=P::report($d,2026,'arriendo');
assert($report['auto']['ready'][7][0]===1&&$report['auto']['alerts'][7][1]===1);
assert(P::report($d,2026,'venta')['auto']===[]);
echo "OK 11 programas";
