<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\CompetitionNeeds as Needs;
function priorityCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Prioridades del 4.7');}
$board=['advisorQuality'=>[123]];
priorityCheck(Needs::settings($board,'arriendo')['capacity']===5);
priorityCheck(Needs::settings($board,'venta')['capacity']===3);
$input=['version'=>'0','capacity'=>'7']+array_map('strval',Needs::WEIGHTS);
$data=Needs::revise($board,'arriendo',['gap'=>'15.50','demand'=>'29.50']+$input,21);
priorityCheck(Needs::settings($data,'arriendo')['capacity']===7&&Needs::settings($data,'venta')['capacity']===3);
priorityCheck($data['advisorQuality']===[123]&&Needs::settings($data,'arriendo')['weights']['gap']===15.5);
foreach([['capacity'=>'-1'],['capacity'=>'1.5'],['loss'=>'16'],['gap'=>'-1'],['version'=>'1']] as $bad){
    try{Needs::revise($board,'venta',$bad+$input,21);priorityCheck(false);}
    catch(InvalidArgumentException $e){}catch(RuntimeException $e){priorityCheck($e->getMessage()==='Versión desactualizada');}
}
$t=['zone'=>'Crespo','type'=>'Apartamento','op'=>'arriendo','stratum'=>'5','low'=>100,'high'=>200,'hits'=>10,
    'goal'=>3,'ready'=>1,'renew'=>['abc'],'gap'=>1,'source'=>'Segmento','median'=>37,'ads'=>3,
    'listings'=>[['price'=>140,'area'=>10],['price'=>120,'area'=>10],['price'=>160,'area'=>10]]];
$r=Needs::report(['targets'=>[$t,['ready'=>3]+$t],'weekly'=>['lines'=>['arriendo'=>['rows'=>[['qty'=>1,'rank'=>1]+$t]]]]],2026,0);
priorityCheck(count($r['rows'])===1&&$r['rows'][0]['first']===1&&$r['rows'][0]['check']===0&&$r['rows'][0]['valueM2']===14.0&&$r['rows'][0]['days']===37);
echo "Prioridades verificadas\n";
