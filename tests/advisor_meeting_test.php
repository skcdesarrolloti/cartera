<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{AdvisorDevelopment,AdvisorMeeting,AdvisorMonthlyPdf,AdvisorPipeline};

function verifyMeeting(bool $test):void { if(!$test)throw new RuntimeException('Validación fallida'); }
$data=['name'=>'Prueba','period'=>'Diciembre 2026','date'=>'01/01/2027','month'=>12,'actual'=>[9=>4,3=>25,5=>20],'goals'=>[12=>[9=>5]]];
$data['development']=AdvisorDevelopment::summary($data,null,null)+['demand'=>[],'progress'=>['rows'=>[],'letter'=>['Mensaje al consultor']]];
$data['development']+=AdvisorMeeting::prepare($data,[],[]);
$goal=['action'=>'Revisar firma','owner'=>'Consultor','key'=>'deals','date'=>'2027-01-30','target'=>'5','base'=>'999'];
$manual=['key'=>'sqm','target'=>'65','base'=>'50','action'=>'Medir área']+$goal;
$form=['discussion'=>'PRIVADO123','checked'=>[0=>'1'],'goal'=>[$goal,$manual]];
$meeting=AdvisorMeeting::save($data['development'],$form);
verifyMeeting($meeting['goals'][0]['base']===4);
$study=['key'=>'studies','target'=>10,'base'=>14]+$goal;
verifyMeeting(str_contains(AdvisorMeeting::describe($study+['result'=>11]),'Cumplido'));
verifyMeeting(str_contains(AdvisorMeeting::describe($study+['result'=>9]),'Por alcanzar'));
verifyMeeting(str_contains(AdvisorMeeting::describe($study+['result'=>null]),'pendiente'));
$data['meeting']=$meeting;
$shared=AdvisorMonthlyPdf::render($data);
$private=AdvisorMonthlyPdf::render($data,true);
verifyMeeting(!str_contains($shared,'PRIVADO123')&&str_contains($private,'PRIVADO123')&&str_contains($shared,'Revisar firma'));
$data['actual'][9]=5;
$data['month']=1;
$next=AdvisorMeeting::prepare($data,[],json_decode(json_encode($meeting),true));
verifyMeeting(count($next['carry'])===2&&str_contains(AdvisorMeeting::describe($next['carry'][0]),'Cumplido')&&str_contains(AdvisorMeeting::describe($next['carry'][1]),'pendiente'));
try{AdvisorMeeting::save($next,['goal'=>[['date'=>'2027-02-30']+$goal]]+$form);throw new RuntimeException();}catch(InvalidArgumentException){}
$task=['id'=>1,'creada'=>'2026-12-01','estado'=>['grupo'=>'en_gestion','comercial'=>'Mostrando'],'id_busqueda'=>34,'demanda'=>['barrios_pedidos'=>['Manga'],'tipo_inmueble'=>'Apartamento','canon_tope'=>6000000]];
$unit=['ref'=>'a','modalidad'=>'arriendo','tipo'=>'Apartamento','barrio'=>'Manga','canon'=>5500000,'situacion_al_corte'=>'disponible'];
$p=AdvisorPipeline::match([$task,['id'=>2]+$task],[$unit,$unit,['ref'=>'b','contrato_al_corte'=>true]+$unit],5163786);
verifyMeeting($p['active']===1&&$p['available']===1&&$p['high']===1);
echo "PDF, privacidad, acuerdos, avance y deduplicación correctos\n";
