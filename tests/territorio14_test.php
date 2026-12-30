<?php
require __DIR__.'/../app/Services/Territory14.php';
$a=['ref'=>1,'codigo_inmueble'=>32,'barrio'=>'Manga','modalidad'=>'mixta','situacion_al_corte'=>'disponible'];
$b=['ref'=>2,'contrato_al_corte'=>true,'codigo_inmueble'=>33]+$a;
$x=['resultado'=>true,'inmueble'=>32];
$d=App\Services\Territory14::group([$a,$a,$b],[$x,$x]);
if($d['matched']!==1||$d['counts']['arriendo']['Manga']!==[1,1]||$d['counts']['venta']['Manga']!==[2,1])throw new Exception('Mixtas');
echo 'OK líneas, contrato y referidos';
