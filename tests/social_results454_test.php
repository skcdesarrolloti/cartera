<?php
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{MarketDemandProfile,SocialResults454};
$task=['id_busqueda'=>'a','creada'=>'2026-03-04','medio'=>'Chat','medio_primer_contacto'=>'Instagram','socialVisits'=>1,'estado'=>['grupo'=>'entregada']];
$rows=[$task,$task,['id_busqueda'=>'b','creada'=>'2026-01-01','medio'=>'Facebook','socialVisits'=>null]];
$b=MarketDemandProfile::comparisonVolume($rows,false)['behavior'];
$r=SocialResults454::counts($b,['Instagram'=>1],['Youtube'=>2]);
if($r['Instagram']!==[1,1,0,2,1,1]||$r['Facebook']!==[1,0,0,null,0,0]||$r['YouTube'][2]!==2)throw new RuntimeException('conteos');
if(SocialResults454::counts(null,null,null)['Instagram']!==array_fill(0,6,null))throw new RuntimeException('sin datos');
echo "OK\n";
