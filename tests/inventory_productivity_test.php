<?php
use App\Services\InventoryProductivity as P;
foreach(['InventoryStrategy','MarketClosedDeals','InventoryProductivity'] as $name)require __DIR__.'/../app/Services/'.$name.'.php';
$from='2026-01-01';$end='2026-12-27';
$unit=['ref'=>'A','modalidad'=>'mixta','codigo_inmueble'=>'20','dias_publicado'=>['dias'=>10],'consultas'=>['tareas'=>0],
 'promocion'=>['desde'=>$from,'hasta'=>$end,'cotizaciones'=>3,'visitas'=>null]];
$s=['corte'=>['fecha'=>$end,'ventana_desde'=>$from],'inmuebles'=>[$unit,$unit]];
$d=['linea'=>'venta','fecha_ejecucion'=>$end,'id_negocio'=>'test','codigo_inmueble'=>'20','confirmada'=>true,'intermediacion'=>'propia'];
$c=['lineas'=>[['total'=>['negocios'=>2],'linea'=>'venta','negocios'=>[$d,$d,['id_negocio'=>'external','confirmada'=>false]+$d]]]];
$r=P::build($s,$c,$from,$end);
if(count($r['rows'])!==1||$r['rows'][0]['deals']!==['venta'=>1]||$r['rows'][0]['queries']!==0||$r['rows'][0]['quotes']!==3||$r['rows'][0]['visits']!==null||$r['summary']['venta']['complete'])throw new Exception('base');
$s['inmuebles'][]=['ref'=>'B']+$unit;
$r=P::build($s,$c,$from,$end);
if($r['summary']['venta']['matched']||$r['summary']['venta']['complete'])throw new Exception('ambiguous');
if(P::build($s,$c,$end,$end)!==[])throw new Exception('period');

$s['inmuebles'][]=['ref'=>'retired','modalidad'=>'arriendo','intervalos'=>[['fin'=>$end]]];
if(count(P::build($s,$c,$from,$end)['rows'])!==3)throw new Exception('exit');
$s['inmuebles']=[
 ['ref'=>'A','modalidad'=>'venta','situacion_al_corte'=>'disponible','intervalos'=>[['inicio'=>'2026-12-01','vigente'=>true]]],
 ['ref'=>'B','modalidad'=>'arriendo','intervalos'=>[['inicio'=>'2025-12-31','fin'=>'2026-01-31']]],
 ['ref'=>'C','modalidad'=>'arriendo','intervalos'=>[['fin'=>$end]]]
];
if(array_column(P::build($s,[],$from,$end)['rows'],'vitrine')!==[26,31,null])throw new Exception('vitrine');
$s['inmuebles'][0]['modalidad']='arriendo';
$s['inmuebles'][0]['contrato_al_corte']=true;
if(P::build($s,[],$from,$end)['rows'][0]['active']!==false)throw new Exception('leased');
