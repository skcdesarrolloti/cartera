<?php
require __DIR__.'/../app/autoload.php';
use App\Services\PromotionScore;
$data=['staff'=>['funcionarios'=>[['id_empleado'=>1,'activo'=>'Si','nombre_cargo'=>'Asistente de Promoción y Colocación']]],
    'groups'=>['groups'=>[['activo'=>'Si','id_empleado_global'=>1,'ids_funcionarios'=>[1,2]]]],
    'avisos'=>['fecha_snapshot_ref'=>'2026-11-30','data'=>[]],
    'profile'=>['variables'=>[]]];
foreach(['avisos_retoque'=>85,'avisos'=>90,'tickets'=>85] as $key=>$target)
    $data['profile']['variables'][]=['activa'=>true,'historialTipo'=>$key,'historialThreshold'=>$target];
foreach([1,2] as $id)$data['avisos']['data'][]=['id_empleado'=>$id,'fecha_snapshot'=>'2026-11-30',
    'retoques'=>['ok'=>67,'total'=>$id===1?80:89],'total_colocados'=>85,'total_deseados'=>86];
foreach(['assigned','value'] as $k)$data[$k]['items']=[['month'=>11,'meta'=>100,'ejecutado'=>110]];
$r=PromotionScore::build($data,2026,11,11);
if($r['covered']!==60||array_sum(array_column($r['rows'],'weight'))!==100||round($r['points'],1)!==58.3)throw new Exception('Pesos o tope');
if(PromotionScore::build($data,2026,11,10)['covered']!==0)throw new Exception('Período futuro');
if(PromotionScore::build($data,2026,0,11)['covered']!==35)throw new Exception('Acumulado parcial');
$data['tickets']=['fecha_snapshot_ref'=>'2026-11-30','data'=>[
    ['id_empleado'=>1,'fecha_snapshot'=>'2026-11-30','cumple'=>50,'total'=>52],
    ['id_empleado'=>2,'fecha_snapshot'=>'2026-11-30','cumple'=>38,'total'=>38]
]];
$score=PromotionScore::build($data,2026,11,11);
if($score['covered']!==70||$score['rows'][2]['base']!=='88 de 90'||$score['rows'][2]['points']!=10)throw new Exception('Tickets');
unset($data['tickets']['data'][1]);
$pilot=PromotionScore::pilot([1=>[5=>60]],[['month'=>1,'ejecutado'=>37]],11,1,1);
if($pilot['qualified']!==33||$pilot['published']!==23)throw new Exception('Piloto');
if(PromotionScore::pilot([1=>[5=>60]],[],0,1,1))throw new Exception('Base incompleta');
$weights=array_fill(1,12,[5=>80]);
$weights[1]=[5=>60];
foreach([2,3,4] as $n)$weights[$n]=[5=>100];
$parts=array_map(fn($m)=>PromotionScore::ownerPlan(2027,$weights,$m),range(1,12));
if(array_sum(array_column($parts,'qualified'))!==577||array_sum(array_column($parts,'captures'))!==400
    ||PromotionScore::ownerPlan(2028,$weights,0)!==[])throw new Exception('Propuesta anual de propietarios');
$testYear=(int)date('Y');
$testData=['priorAssigned'=>['items'=>[['month'=>1,'ejecutado'=>161]]]];
$ref=PromotionScore::build($testData,max(2027,$testYear),1,1)['rows'][5];
if($ref['target']!==161||!$ref['provisional']||$ref['points']!==null)throw new Exception('Referencia de tareas');
$data['avisos']['fecha_snapshot_ref']='2026-10-31';
$data['assigned']['items'][0]['meta']=0;
if(PromotionScore::build($data,2026,11,11)['covered']!==15)throw new Exception('Corte o presupuesto incorrecto');
$base=['oportunidades'=>3,'calificadas'=>2,'captadas'=>1,'publicadas'=>1];
$report=['filters'=>['linea'=>'venta'],'resumen'=>['total'=>['oportunidades'=>9],
    'cohorte'=>[['mes'=>'2026-1']+$base,['mes'=>'2026-01-01']+$base,['mes'=>'2025-12']+$base]]];
if(PromotionScore::cohorts15($report,2026,1,'venta')[1]['oportunidades']!==6||
    PromotionScore::cohorts15($report,2026,1,'arriendo'))throw new Exception('Segmentación por mes y línea');
$report['resumen']['total']['oportunidades']=6;
if(PromotionScore::cohorts15($report,2026,1,'venta'))throw new Exception('Total sin conciliar');
echo "OK valoración de Promoción\n";
