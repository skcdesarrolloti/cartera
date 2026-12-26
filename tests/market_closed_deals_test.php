<?php
require __DIR__.'/../app/autoload.php';
use App\Services\MarketClosedDeals as Deals;
$deal=['id_negocio'=>'secret','fecha_ejecucion'=>'2026-08-15','intermediacion'=>'propia','confirmada'=>true,'precio_venta'=>290000000,'canon_mensual'=>1500000,'dias_desde_publicacion'=>0,'valor_m2'=>12000];
$line=['linea'=>'venta','negocios'=>[$deal,$deal,['id_negocio'=>'other','confirmada'=>false]+$deal],'total'=>['negocios'=>2]];
$r=Deals::project($line,true,8,2026);
if(!$r['complete']||count($r['rows'])!==1||$r['unconfirmed']!==1||str_contains(json_encode($r),'secret')||$r['rows'][0][3]!=290000000||$r['rows'][0][9]!==null||$r['rows'][0][5]!==0)throw new RuntimeException('Ventas');
foreach([[7,2026],[0,2025]] as [$m,$y])if(Deals::project($line,true,$m,$y)['complete'])throw new RuntimeException('Periodo');
$line['linea']='arriendo';
$r=Deals::project($line,false,0,2026);
if(!$r['complete']||count($r['rows'])!==2||$r['rows'][0][3]!=1500000)throw new RuntimeException('Arriendos');
$all=['lineas'=>[['linea'=>'venta','total'=>['negocios'=>1]],['linea'=>'arriendo','total'=>['negocios'=>1]]],'negocios'=>[['linea'=>'venta']+$deal,['linea'=>'arriendo']+$deal]];
$out=App\Services\MarketRefresh::project('negocios','negocios',$all,0,2026);
foreach($out as $op)if(!$op['detail']['complete']||count($op['detail']['rows'])!==1)throw new RuntimeException('Detalle global');
echo "OK 2.4.2\n";
