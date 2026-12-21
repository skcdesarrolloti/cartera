<?php
require __DIR__.'/../app/autoload.php';
use App\Services\MarketListingReview as L;
$u=['ref'=>'a','barrio'=>'Manga','tipo'=>'Casa','modalidad'=>'arriendo','intervalos'=>[
 ['inicio'=>'2026-01-01','fin'=>'2026-02-02','motivo_fin'=>'Arrendado'],
 ['inicio'=>'2025-11-01','fin'=>'2026-01-02','motivo_fin'=>'Arrendado']]];
$ad=['ref'=>'a','relacion'=>'consultado'];
$t=['id'=>1,'id_busqueda'=>'x','creada'=>'2026-01-04','estado'=>['grupo'=>'perdida'],'cierre'=>['tipo_causa'=>'declarada','causa'=>'precio'],
 'demanda'=>['anuncios_relacionados'=>[$ad,$ad,['ref'=>'b']+$ad,['ref'=>'c','relacion'=>'cotizado']]]];
$r=L::build([$t,['id'=>2]+$t],[$u,$u,['ref'=>'b','intervalos'=>[]]+$u,['ref'=>'c']+$u],'2026-01-01','2026-11-30');
if($r['linked']!==1||count($r['rows'])!==2||$r['rows'][0]['days']!==32||$r['rows'][1]['closed']||!$r['rows'][1]['lead']||array_sum($r['lost'])!==1)throw new Exception('Revisar anuncios');
echo "Consultas, empates, fechas y causas verificadas\n";
