<?php
use App\Services\AutomationProgress35 as P;
require __DIR__.'/../app/Services/AutomationProgress35.php';
$now=new DateTimeImmutable('2027-01-07 01:00:00 UTC');
$in=['id'=>'05','owner'=>'Supervisión','version'=>'0','due'=>'2027-01-10','value'=>'40','blocked'=>'0','note'=>'Integrar visitas'];
$data=['progress35'=>P::update([],$in,1,$now)];
$input=['revision'=>P::revision($data),'day'=>'2027-01-06','next'=>'2027-01-13','people'=>'Gerencia e Ingeniería','decisions'=>'Probar cierres'];
$first=P::meeting($data,$input,1,$now);
foreach([['next'=>'2027-01-06'],['next'=>'2027-02-30'],['people'=>' '],['decisions'=>''],['day'=>'2027-01-07'],['revision'=>'']] as $invalid){
    try{P::meeting($data,$invalid+$input,1,$now);throw new Exception('No validó');}catch(InvalidArgumentException|DomainException){}
}
try{P::meeting($first,['revision'=>P::revision($first)]+$input,1,$now);throw new Exception('Duplicado');}catch(InvalidArgumentException){}
$later=$now->modify('+7 days');
$next=['revision'=>P::revision($first),'day'=>'2027-01-13','next'=>'2027-01-14']+$input;
$first['progress35']=P::update($first['progress35'],['version'=>'1','due'=>'2027-01-14','value'=>'80']+$in,1,$later);
try{P::meeting($first,$next,1,$later);throw new Exception('Corte desactualizado');}catch(DomainException){}
$both=P::meeting($first,['revision'=>P::revision($first)]+$next,1,$later);
$rows=array_map(fn($m)=>$m['rows']['05'],array_values($both['meetings35']));
if(array_column($rows,'value')!==[40,80]||array_column($rows,'due')!==['2027-01-10','2027-01-14']||isset($rows[1]['history'])||isset($rows[0]['actor']))throw new Exception('Historial incorrecto');
echo 'OK reuniones, Colombia, cortes, reprogramación y concurrencia';
