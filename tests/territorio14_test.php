<?php
require __DIR__.'/../app/Services/Territory14.php';
$a=['ref'=>1,'codigo_inmueble'=>32,'barrio'=>'Manga','modalidad'=>'mixta','situacion_al_corte'=>'disponible'];
$b=['ref'=>2,'contrato_al_corte'=>true,'codigo_inmueble'=>33]+$a;
$x=['resultado'=>true,'inmueble'=>32];
$d=App\Services\Territory14::group([$a,$a,$b],[$x,$x]);
if($d['matched']!==1||$d['counts']['arriendo']['Manga']!==[1,1]||$d['counts']['venta']['Manga']!==[2,1])throw new Exception('Mixtas');
echo 'OK líneas, contrato y referidos';
require __DIR__.'/../app/Services/DistrictCoverage.php';
require __DIR__.'/../app/Services/Withdrawal14.php';
$unit=$a+['intervalos'=>[['fin'=>'2026-01-15','motivo_fin'=>'Arrendado']]];
$flow=App\Services\Withdrawal14::build([1=>[['2026-01-17','retirada','arriendo','1']]],[],[],[1=>$unit,2=>$unit],2026,'2026-12-30');
$m=$flow['arriendo']['replacement']['Manga'];
if($m['ambas']!==1||$m['comercial']!==1||$m['months'][0]!==2)throw new Exception('Salidas duplicadas');
if($d['counts']['total']['Manga'][0]!==2||count($d['list14'])!==2||$d['list14'][1][1]!==['venta'])throw new Exception('Doble conteo de fichas mixtas');
