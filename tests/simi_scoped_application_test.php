<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\SimiApplicationService as A;
$n=0;$check=static function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};
$policy=['year'=>2026,'prior_accumulated'=>80.,'prior_result'=>20.,'reserve_amount'=>0.,'reserve_from'=>1,'zeros'=>[]];
$cut=static fn($m,$missing)=>['year'=>2026,'month'=>$m,'assets'=>1000.,'liabilities'=>400.,'equity'=>100.,'difference'=>500.,'missing'=>$missing,'parent_differences'=>[]];
$account=static fn($name,$a,$b)=>['kind'=>'Detalle','name'=>$name,'values'=>['2026-10'=>$a,'2026-11'=>$b]];
$balance=['id'=>7,'draft'=>['kind'=>'balance','periods'=>['2026-10'=>$cut(10,1),'2026-11'=>$cut(11,0)],'accounts'=>[
 '1105'=>$account('Caja',1000.,1000.),'2105'=>$account('Deuda',400.,400.),'36050501'=>$account('Resultado',20.,20.),'37050501'=>$account('Acumulado',80.,80.),'1355'=>$account('Vacío',null,0.)]]];
$pyg=['id'=>8,'draft'=>['kind'=>'pyg','mode'=>'accumulated','signs'=>'natural','periods'=>[
 '2026-10'=>['year'=>2026,'month'=>10,'earnings'=>400.,'has_income_expense'=>true,'missing'=>0],
 '2026-11'=>['year'=>2026,'month'=>11,'earnings'=>450.,'has_income_expense'=>true,'missing'=>0]],
 'accounts'=>['4105'=>$account('Ingreso',400.,450.)]]];
$entries=[$balance,$pyg];$a=new A();
try{$a->prepare($entries,$policy);throw new LogicException('Aceptó octubre incompleto');}catch(RuntimeException $e){$check(str_contains($e->getMessage(),'2026-10'),'Todos los meses sigue bloqueando vacíos sin confirmar');}
$p=$a->prepare($entries,$policy,['2026-11']);
$check(array_keys($p['cuts'])===['2026-11'],'Actualiza solo noviembre');
$c=$p['cuts']['2026-11'];
$check($c['difference']===50.&&$c['assets']===1000.&&$c['liabilities']===400.,'Conserva diferencia, activos y pasivos originales');
$check($c['balance']['36050501']===450.&&$c['equity']===550.,'Aplica P&G acumulado y criterio guardado sin ajuste');
$check($c['pyg'][4105]===50.,'Consulta octubre para convertir acumulados sin volver a aplicarlo');
$check($entries[0]['draft']['accounts'][1355]['values']['2026-10']===null,'No confirma vacío de octubre como cero');
$check(count($c['balance'])===6&&!isset($c['balance']['ajuste']),'No crea partida de cuadre');
$same=$a->prepare($entries,$policy,array_keys($p['cuts']));$check($same===$p,'Reconstrucción para guardar conserva ámbito y datos');
foreach([['2027-11'],['2026-12'],[]]as$bad){try{$a->prepare($entries,$policy,$bad);throw new LogicException('Aceptó ámbito inválido');}catch(RuntimeException $e){$check(true,'Rechaza año, mes ausente o selección vacía');}}
$bad=$entries;$bad[0]['draft']['periods']['2026-11']['parent_differences']=['1'=>10];
try{$a->prepare($bad,$policy,['2026-11']);throw new LogicException('Aceptó control estructural inconsistente');}catch(RuntimeException $e){$check(true,'Diferencia aceptable no permite totales padre inconsistentes');}
$bad=$entries;$bad[0]['preview']=true;
try{$a->prepare($bad,$policy,['2026-11']);throw new LogicException('Aceptó vista previa');}catch(RuntimeException $e){$check(true,'Rechaza originales sin guardar');}
echo "OK: $n comprobaciones de aplicación por mes, diferencias y vacíos.\n";
