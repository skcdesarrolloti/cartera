<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
set_error_handler(static function($n,$msg){throw new ErrorException($msg,0,$n);});
$h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$to=static fn($view,$anchor='')=>'?view='.$view.$anchor;
$year=2027;$m=0;$selectedAdvisor=0;$portalErrors=false;$manager=true;$benefitRows=[];$portalReport=[];
$profiles=array_column(require __DIR__.'/../app/Services/market_actors.php',0);
if(count(array_unique($profiles))!==18||array_slice($profiles,15)!==['Porteros','Asesores frecuentes','Captadores externos'])throw new Exception('Roles o índices de segmentos');
foreach(['arriendo','venta'] as $line){
 $sales=$line==='venta';
 foreach(['red','pendientes'] as $portalTab){
  ob_start();
  require __DIR__.'/../app/Views/finanzas/partials/mercados_portales.php';
  $html=ob_get_clean();
  foreach(['relacionamiento','owner-report','benefit-plan','redSKC'] as $id){
   if(substr_count($html,'id="'.$id.'"')!==($portalTab==='red'?1:0))throw new Exception($id);
  }
  if($portalTab==='red'&&(substr_count($html,'name="actorRed"')!==18||substr_count($html,'<button type="button" data-rel5=')!==12))throw new Exception('Actores o apartados');
 }
}
echo "OK 5 · componentes únicos, líneas y actores";
