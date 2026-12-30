<?php
use App\Services\AutomationProgress35 as Progress;
require __DIR__.'/../app/Services/AutomationProgress35.php';
$now=new DateTimeImmutable('2027-01-03T03:00:00Z');
$input=['id'=>'05','version'=>'0','owner'=>'Ingeniería','due'=>'2027-01-15','value'=>'30','blocked'=>'0'];
$first=Progress::update([],$input,11,$now);
if($first['05']['version']!==1||$first['05']['updated']!=='2027-01-02 22:00')throw new Exception();
try{Progress::update($first,$input,12,$now);throw new Exception();}catch(DomainException){}
foreach([['id'=>'36'],['id'=>'5'],['value'=>'100'],['blocked'=>'1'],['value'=>'101'],['due'=>'2027-02-29'],['owner'=>'  '],['actual'=>'2027-01-01'],['value'=>'100','actual'=>'2027-01-03','note'=>'prueba']] as $bad){
    try{Progress::update([],$bad+$input,11,$now);throw new Exception();}catch(InvalidArgumentException){}
}
$done=Progress::update($first,['version'=>'1','actual'=>'2027-01-02','value'=>'100','note'=>'Prueba aprobada']+$input,12,$now);
if($done['05']['value']!==100||$done['05']['history'][0]['actor']!==11)throw new Exception();
echo 'OK validación, versiones y cierre';
