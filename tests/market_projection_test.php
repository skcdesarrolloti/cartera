<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{OfferProjection as P,MarketInventory as I};

$input=['sample'=>2,'max'=>10,'arriendo'=>'2;3;4'];
$options=P::options($input);
$source=['corte'=>['ventana_desde'=>'2026-11-01','fecha'=>'2026-11-30']];
$ad=['ref'=>'a','modalidad'=>'arriendo','situacion_al_corte'=>'no','tipo'=>'Apartamento','barrio'=>'Bocagrande',
     'estrato'=>6,'canon'=>3000000,'consultas'=>['tareas'=>5]];
$span=['motivo_fin'=>'Arrendado','inicio'=>'2026-09-01','fin'=>'2026-11-01'];
$a=['intervalos'=>[$span,$span]]+$ad;
$b=['ref'=>'b','intervalos'=>[['inicio'=>'2026-10-01']+$span]]+$ad;
$c=['ref'=>'c','canon'=>2999999,'intervalos'=>[['fin'=>'2026-12-01']+$span]]+$ad;
$d=['ref'=>'d','intervalos'=>[['motivo_fin'=>'Desistido']+$span]]+$ad;
$history=I::inventory($source+['inmuebles'=>[$a,$a,$b,$c,$d]],$options);
$active=['situacion_al_corte'=>'disponible']+$ad;
$live=I::inventory(['inmuebles'=>[$active,$active,['ref'=>'mix','modalidad'=>'mixta']+$active]],$options);
$run=static fn($o)=>I::targets($history,$live,11,11,$o);
$rows=array_column($run($options),null,'low');
$high=$rows[3000000];
$ready32=['mode'=>'arriendo','stock'=>'disponible','ok'=>true,'state'=>'alerta'];
$expired32=['mode'=>'mixta','ok'=>false,'why'=>'actualizacion_vencida']+$ready32;
$coverage32=I::targets($history,$live,11,11,$options,['a'=>$ready32,'mix'=>$expired32]);
$segment32=array_column($coverage32,null,'low')[3000000];
if($segment32['ready']!==1||$segment32['renew']!==['mix']||$segment32['goal']!==$high['goal'])throw new Exception('Cruce de 3.2');
foreach([['leased'=>true],['conflict'=>true],['stock'=>'incierto']] as $issue){
    if(\App\Services\InventoryAvailability::coverage($issue+$expired32,'arriendo')!=='check')throw new Exception('Revisar antes de recuperar');
}
if(\App\Services\InventoryAvailability::coverage(['leased'=>true]+$expired32,'venta')!=='renew')throw new Exception('Mixto en venta');
if(count($high['listings'])!==3||array_sum(array_column($high['listings'],'assigned'))!==$high['hits'])throw new Exception('Frecuencia por referencia');
if(count($rows)!==2||$high['ads']!==3||$high['hits']!==15||$high['closed']!==2||$high['median']!=46||
    $high['goal']!==4||$high['gap']!==2||array_sum(array_column($rows,'available'))!==2)throw new Exception('Rotación, rangos o duplicados');
if($rows[2000000]['baseHits']!==20||$rows[2000000]['closed']!==0||!$rows[2000000]['verify'])throw new Exception('Muestra comparable');
if($run(P::options(['min'=>20]+$input))||$run(P::options(['max'=>1]+$input))[0]['goal']!==1)throw new Exception('Límites');
if(I::targets($history,$live,12,11,$options))throw new Exception('Mes sin cierre');
foreach([['max'=>0],['venta'=>'3;2'],['arriendo'=>'3;3']] as $bad){
    try{P::options($bad);throw new Exception('Parámetro inválido');}catch(InvalidArgumentException){}
}
$example=['hits'=>65,'closed'=>5,'durations'=>[220,230,240,250,260]];
$trials=P::sensitivity($example,$example,11,P::options());
if($trials['max']!==[4,true]||$trials['sample']!==[3,true])throw new Exception('Tope por perfil');
$empty=['hits'=>4];
$cases=P::sensitivity($empty,$empty,1,P::options());
if($cases['min']!==null||$cases['fallback']!==[2,false])throw new Exception('Sin histórico');
$small=['hits'=>10,'closed'=>3,'durations'=>[30,60,90]];
if(P::sensitivity($small,$example,1,P::options())['sample'][1])throw new Exception('Cambio de fuente');
echo "Proyección, días en oferta, límites y referencias únicas verificados\n";
