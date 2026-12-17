<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\AdvisorWeekly as W;

function verifyWeek(bool $pass):void{if(!$pass)throw new RuntimeException('Error de seguimiento semanal');}
$weeks=W::weeks(2027);
verifyWeek($weeks['2027-01-01']==='2027-01-03'&&end($weeks)==='2027-12-31');
$team=[5=>['name'=>'A','history'=>[128,72,53,651],
    'targets'=>[14=>[19,15,19,15,17,21,24,13,23,17,23,11],9=>[9,7,9,7,8,10,11,6,11,8,11,5]]]];
$plan=W::plan($team);
$totals=[];
foreach($weeks as $s=>$e){
    $row=W::report($team,$plan,['events'=>[],'valid'=>[]],$s,$e,'2026-12-17')['rows'][0];
    foreach($row['plan']['week'] as $k=>$v)$totals[$k]=($totals[$k]??0)+$v;
    verifyWeek($row['week']['deals']===null);
}
verifyWeek($totals===['deals'=>102,'studies'=>217,'approved'=>130,'reject'=>34,'early'=>6,'late'=>23]);
$item=['fecha'=>strtotime('2027-01-09T12:00:00-05:00'),'funcionario'=>'A','categoria'=>'Motivo'];
$studies=['year'=>2027,'por_funcionario'=>[['id_empleado'=>5,'funcionario'=>'A']],
    'motivos'=>['detalle'=>[
        ['id'=>1,'etapa'=>'rechazados']+$item,
        ['id'=>2,'etapa'=>'aprobados_no_entregados','estado_contrato'=>'Por entregar']+$item,
        ['id'=>3,'etapa'=>'aprobados_no_entregados','estado_contrato'=>'Desistido']+$item]],
    'serie_mensual'=>[['month'=>1,'total'=>3,'rechazados'=>1,'desistidos'=>0,'aprobados_caidos'=>1]]];
$contracts=['items'=>[['month'=>1,'ejecutado'=>1,'detalle'=>[['_ID'=>6,'fecha_entrega'=>'2027-01-06','id_empleado'=>5]]]]];
$src=W::events(2027,$studies,$contracts);
$r=W::report($team,$plan,$src,'2027-01-04','2027-01-10','2027-01-11');
verifyWeek($r['rows'][0]['week']===['reject'=>1,'early'=>0,'late'=>1,'deals'=>1]);
verifyWeek($r['rows'][5]['week']===$r['rows'][0]['week']);
verifyWeek($r['losses'][5]['late']['Motivo']===1);
$studies['motivos']['detalle'][]=$studies['motivos']['detalle'][0];
verifyWeek(!W::events(2027,$studies,$contracts)['valid'][1]['reject']);
echo "Semanas, metas, conciliación, causas y duplicados verificados\n";
