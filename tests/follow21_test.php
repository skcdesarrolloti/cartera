<?php
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{MarketDemandProfile,MarketSearchAudit,Goals18};
function verify21($x){if(!$x)throw new Exception('Falla en seguimiento 2.1.5');}
$record=Goals18::revise([],2027,'venta',['version'=>'0','amber'=>'80','follow21'=>'95'],1);
verify21(Goals18::lights($record,2027,'arriendo')['follow21']===100);
verify21(Goals18::lights($record,2027,'venta')['follow21']===95);
try{Goals18::revise([],2027,'venta',['version'=>'0','amber'=>'80','follow21'=>'101'],1);throw new Exception('Límite');}catch(InvalidArgumentException){}
$a=['id'=>7,'id_busqueda'=>'A','creada'=>'2024-11-03 10:00:00','responsable'=>['nombre'=>'A'],'resultado_busqueda'=>['estado'=>'por_aclarar']];
$e=['id_tarea'=>7,'fecha'=>'2024-11-03 10:10:00','tipo'=>'intento_humano','tipo_hora'=>'real'];
$ev=MarketSearchAudit::events(['eventos'=>[['automatico'=>1]+$e,['tipo'=>'cotizacion']+$e,['fecha'=>'2024-12-01 10:00:00']+$e]],['filas'=>[$a]]);
verify21(MarketSearchAudit::contact21($a,$ev[7],'2024-11')==='');
verify21(MarketSearchAudit::contact21($a,null,'2024-11')===null);
$ev=MarketSearchAudit::events(['eventos'=>[$e]],['filas'=>[$a]]);
$a['contact21']=MarketSearchAudit::contact21($a,$ev[7],'2024-11');
verify21($a['contact21']==='03/11 10:10');
foreach([true,false] as $sales){
 $b=['id'=>8,'creada'=>'2024-11-04 12:00:00','responsable'=>['nombre'=>'B'],'contact21'=>null]+$a;
 $c=['id'=>9,'id_busqueda'=>'C','resultado_busqueda'=>['estado'=>'postergada']]+$a;
 $rows=[$a,$b,$c];
 verify21(!isset(MarketDemandProfile::profile($rows,$sales)['pending21']));
 $groups=MarketDemandProfile::profile($rows,$sales,follow21:true)['pending21'];
 verify21(count($groups)===1&&$groups[0]['name']==='B'&&count($groups[0]['tasks'])===1&&$groups[0]['tasks'][0]['contact']===null);
}
$settings=Goals18::revise($record,2027,'venta',['version'=>'1','amber'=>'80','talk21'=>'65','budget21'=>'88'],1);
verify21(Goals18::lights($settings,2027,'venta')['talk21']===65&&Goals18::lights($settings,2027,'arriendo')['talk21']===70);
$reply=['tipo'=>'respuesta_efectiva','fecha'=>'2024-11-03 10:20:00']+$e;
$answers=MarketSearchAudit::events(['eventos'=>[$e,['automatico'=>true]+$reply,$reply]],['filas'=>[$a]],true);
verify21(count($answers[7])===1);
foreach([false,true] as $sales){
 $d=['tiene_presupuesto'=>true,'moneda'=>'COP','canon_incluye_administracion'=>false,
     ($sales?'precio_compra_maximo':'canon_tope')=>1000000];
 $test=static fn($details,$r)=>MarketSearchAudit::stages21(['demanda'=>$details]+$a,$ev[7],$r,'2024-11',$sales);
 verify21($test($d,$answers[7])['budget']==='unknown');
 $d['registro_presupuesto']=['conciliado'=>true,'id_empleado'=>1];
 $stage=$test($d,$answers[7]);
 verify21($stage['talk']==='03/11 10:20'&&$stage['budget']==='yes');
 verify21(!$test($d,[min($ev[7])-60])['talk']);
 verify21($test(['moneda'=>'USD']+$d,null)['budget']==='invalid');
 unset($d['canon_incluye_administracion']);
 verify21($test($d,null)['budget']===($sales?'yes':'invalid'));
}
echo "OK seguimiento 2.1.5\n";
