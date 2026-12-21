<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{MarketReconciliation as M,PropertyNeeds as N};
$plan=N::report([],N::START);
$ad=['ref'=>'x','relacion'=>'consultado'];
$r=['id'=>1,'id_busqueda'=>11,'demanda'=>['barrios_aceptados'=>[['clave'=>'a'],['clave'=>'b']],'anuncios_relacionados'=>[$ad,$ad]]];
$d=M::demand([$r,['id'=>2]+$r,['id'=>3,'id_busqueda'=>12,'demanda'=>['anuncios_relacionados'=>[$ad,['ref'=>'y']+$ad]]]+$r],['x'=>1,'y'=>1]);
if($d['mentions']!==['x'=>2,'y'=>1]||$d['unique']!==2||$d['hits']!==['x'=>1]||$d['unlinked']!==1||$d['multiZone']!==1)throw new Exception('Búsquedas y alternativas');
$e=['ref'=>'a','id_ciclo'=>1,'tipo'=>'captada','fecha'=>N::START,'operacion'=>'arriendo',
    'actual'=>['barrio'=>'Los Alpes','tipo'=>'Apartamento','estrato'=>3,'modalidad'=>'arriendo','canon'=>990000]];
$pub=['tipo'=>'publicada']+$e;
$closed=['tipo'=>'colocada']+$e;
$a=M::match($plan,[$e,$pub,$pub,$closed,['ref'=>'b']+$e,['fecha'=>'2026-12-22','ref'=>'c']+$e]);
if($a['totals']!==['capture'=>1,'publish'=>1,'close'=>1,'withdraw'=>0]||$a['results'][1]['alternatives']!==1)throw new Exception('Etapas o duplicados');
if(M::match($plan,[$e,['tipo'=>'anulada']+$e])['results'])throw new Exception('Anulación');
if(M::match($plan,[$pub,$closed])['results'])throw new Exception('Republicación sin captación');
if(M::match($plan,[$e,['id_ciclo'=>2]+$closed])['totals']['close'])throw new Exception('Mezcla de ciclos');
if(M::match($plan,[['al_evento'=>['canon'=>1000000]]+$e])['results'])throw new Exception('Tope exclusivo');
$cmp=M::compare($plan['rows'],[['qty'=>2]+$plan['rows'][1],['qty'=>0]+$plan['rows'][2]]);
if($cmp['keep']!==1||$cmp['new']!==1||$cmp['review']!==1)throw new Exception('Plan inicial');
echo "Conciliación de ciclos, plan y búsquedas únicas verificada\n";
