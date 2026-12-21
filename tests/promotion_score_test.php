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
$data['avisos']['fecha_snapshot_ref']='2026-10-31';
$data['assigned']['items'][0]['meta']=0;
if(PromotionScore::build($data,2026,11,11)['covered']!==15)throw new Exception('Corte o presupuesto incorrecto');
echo "OK valoración de Promoción\n";
