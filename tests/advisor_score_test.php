<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\AdvisorScore;

$plan=[];
foreach([3=>25,5=>20,56=>26] as $type=>$target){
    $plan[]=['year'=>2026,'month'=>2,'id_area'=>1,'id_empleado'=>5,'id_tipo'=>$type,'tipo_valor'=>'cantidad','value'=>$target];
}
$record=['year'=>2026,'month'=>1,'funcionario_id'=>5,'total'=>10,'contactadas'=>6,'convertidas'=>4,'publicadas'=>2];
$api=[
    'rules'=>['variables'=>[['id'=>'avisos','historialThreshold'=>90,'peso'=>10]]],
    'history'=>['resultados'=>[['perfil'=>'consultor','year'=>2026,'mes_num'=>2,'id_empleado'=>5,'variables'=>[
        ['id'=>'avisos','cumpl'=>1.1,'peso_pct'=>10],
        ['id'=>'captaciones','real'=>16,'ppto'=>20,'cumpl'=>.8]
    ]]]],
    'conversion'=>['filas_registro'=>[$record,['month'=>2,'total'=>30]+$record,['funcionario_id'=>7]+$record,['month'=>3]+$record]]
];
function checkScore(bool $ok,string $message):void{
    if(!$ok)throw new RuntimeException($message);
}
$build=fn($data)=>AdvisorScore::build(2026,2,2,5,$plan,[],$data);
$s=$build($api);
checkScore(count($s['rows'])===11&&$s['rows'][2][3]==='16','Cierre del consultor');
checkScore($s['rows'][6][3]==='99,00 %'&&$s['rows'][6][1]==='10 %','Referencia sin alterar el peso');
checkScore($s['series'][2]===[20,26.0,50]&&$s['rows'][9][1]==='Sin peso','Acumulado de origen al corte');
$joint=\App\Services\PrecaptureFlow::team($api,2026,1,2,[5=>['name'=>'J'],7=>['name'=>'K']],[]);
checkScore($joint['totals']['total']===20&&$joint['totals']['publicadas']===4,'Equipo sin duplicar');
$fixture=['conversion'=>['filas_registro'=>[$record,['funcionario_id'=>7,'total'=>90,'convertidas'=>0,'publicadas'=>0]+$record]]];
$flow=\App\Services\PrecaptureFlow::build($fixture,2026,1,1,[5=>'J',7=>'K']);
checkScore($flow['series'][1]===[4,null,50],'Cociente de sumas en ambas etapas');
checkScore(\App\Services\PrecaptureFlow::rates($flow['comparison'][1][1])===['0,00 %','Pendiente'],'Sin tareas');
checkScore($s['rows'][10][4]==='Sin meta'&&$s['rows'][10][5]===null,'Sin ponderación de publicación');
$api['conversion']['filas_registro'][]=$record;
checkScore($build($api)['totals']['total']===null,'Duplicado');
$api['conversion']['filas_registro']=[$record];
checkScore($build($api)['totals']['total']===null,'Mes sin base');
$api['precaptaciones']['items']=[['month'=>2,'ejecutado'=>0,'detalle'=>[]]];
checkScore($build($api)['totals']['total']===10,'Mes sin registros confirmado');
foreach($plan as &$entry)$entry['value']=0;
unset($entry);
$s=AdvisorScore::build(2026,2,0,5,$plan,[],[]);
checkScore($s['off']&&$s['series'][2]===[null,null,null],'Mes inactivo');
echo "AdvisorScore OK\n";
