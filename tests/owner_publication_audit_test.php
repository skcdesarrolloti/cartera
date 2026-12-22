<?php
require __DIR__.'/../app/autoload.php';
use App\Services\OwnerPublicationAudit as Audit;
$t=Audit::parse("1|Web\n1|Web\n2\tRed\n3|Web");
$r=['modalidad'=>'arriendo','resultado'=>['ref'=>'r','id_ciclo'=>'c','id_captacion'=>'a','id_publicacion'=>'p','fecha_publicacion'=>'2026-01-01']];
$a=Audit::build($t,[1=>[$r],2=>[$r]]);
if($a['cycles']!==1||count($a['detail'])!==3||$a['groups']['Web']['published'])throw new Exception('Ciclo repetido');
$a=Audit::build($t,[1=>[$r]]);
if($a['groups']['Web']['published']!==1||$a['detail'][2]['status']!=='Sin cruce anual')throw new Exception('Cruce');
$r2=$r;
$r2['resultado']['ref']='segunda';
$a=Audit::build($t,[1=>[$r,$r2]]);
if($a['n']!==3||$a['groups']['Web']['converted']!==1||$a['refs']!==2)throw new Exception('Varias unidades');
try{Audit::parse("1|Web\n1|Red");throw new Exception('Medios ambiguos');}catch(InvalidArgumentException){}
echo "OK publicaciones\n";
