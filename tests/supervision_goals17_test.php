<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{SupervisionGoals17 as S,Goals18,DiscardAudit17};
function assert17s($x){if(!$x)throw new Exception('Falla '.debug_backtrace()[0]['line']);}
$g=Goals18::lights([],2027,'venta');
assert17s(array_values(array_intersect_key($g,S::RULES))===[100,100,20,100,100,24]);
$s=Goals18::revise([],2027,'venta',['version'=>'0','amber'=>80,'hoursAudit'=>12,'sampleAudit'=>40],1);
assert17s(Goals18::lights($s,2027,'venta')['hoursAudit']===12&&Goals18::lights($s,2027,'arriendo')['sampleAudit']===20);
$rows=[];
for($i=1;$i<=7;$i++)$rows[]=['id_llamada'=>$i,'descartada'=>true,'motivo'=>'Venta','fecha'=>'2027-02-08','fecha_descarte'=>'2027-02-08 08:00:00','causa'=>'Solicitud repetida','con_soporte'=>$i!==1,'solicita_visita'=>$i===1,'justificado'=>true];
$l=DiscardAudit17::cases('2027-02','venta',['control_descartes'=>['detalle'=>$rows,'detalle_completo'=>true,'total'=>['descartes_validados'=>7,'historicos_sin_causa'=>0]]]);
$sample=S::sample($l,'2027-02','venta',20);
assert17s(count($sample)===2&&!isset($sample[1])&&$sample===S::sample($l,'2027-02','venta',20));
$h=[1=>array_map(fn($v)=>['fecha'=>'2027-02-11 08:00:00','resultado'=>$v],['conflict','investigated','recover','assigned'])];
foreach($sample as $id=>$_)$h[$id]=[['fecha'=>'2027-02-08 10:00:00','resultado'=>'resolved']];
$m=S::measure($l,$h,'2027-02','venta',$g,new DateTimeImmutable('2027-03-01'));
$c=S::combine([$m,$m],$g);
foreach($c as $row)assert17s(!$row['partial']&&$row['gap']==0&&$row['d']>0);
assert17s($c['hoursAudit']['worst']==24&&$c['sampleAudit']['n']===4);
$a=S::measure(DiscardAudit17::cases('2026-11','arriendo',[]),[],'2026-11','arriendo',$g,new DateTimeImmutable('2027-03-01'));
assert17s(!$a['complete']&&$a['stats']['hoursAudit']['missing']===94&&$a['stats']['visitAudit']['d']===2);
echo "OK auditoría y acumulado\n";

$case=$l['rows'][1];
$case['deals']=[['id_tarea'=>123,'id_negocio'=>42,'fecha_cierre'=>'2027-02-16 11:00:00','confirmado'=>true]];
$h[1][1]['resultado']='overturned';
$h[1][3]['soporte']='123';
$cut=(new DateTimeImmutable('2027-03-01'))->getTimestamp();
$o=S::outcome($case,$h[1],$cut);
assert17s($o['hours']===24.0&&$o['overturned']&&$o['reviewed']&&!$o['missing']);
$i=S::impact([['outcomes'=>[$o,$o],'complete'=>true]]);
assert17s($i['count']===1&&$i['n']===2&&$i['d']===2);
$case['deals'][0]['id_tarea']=456;
$o=S::outcome($case,$h[1],$cut);
assert17s($o['missing']&&!$o['deals']);
$o=S::outcome($case,[$h[1][0]],$cut);
assert17s(!$o['overturned']&&$o['reviewed']);
assert17s(!S::outcome($case,[['fecha'=>'2027-02-09 09:00:00','resultado'=>'retry']],$cut)['reviewed']);
