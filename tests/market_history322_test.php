<?php
use App\Services\SalesHistory322 as H;
use App\Services\OfferProjection as P;
foreach(['SalesHistory322','OfferProjection','DistrictCoverage'] as $file)require_once __DIR__."/../app/Services/$file.php";
$d=['linea'=>'venta','id_negocio'=>'V','ref'=>'i','fecha_ejecucion'=>'2025-03-01','intermediacion'=>'propia','confirmada'=>true,'dias_desde_publicacion'=>60];
$seen=[];
$a=H::extract(['lineas'=>[['linea'=>'venta','conciliacion'=>['propias_confirmadas'=>1,'externas'=>13]]],'negocios'=>[$d,$d,['id_negocio'=>'Z','intermediacion'=>'externa']+$d,['id_negocio'=>'Y','confirmada'=>false]+$d]],2025,12,$seen);
if(count($a['deals'])!==1||$a['outside']!==13)throw new Exception('Conciliación');
$s=['op'=>'venta','type'=>'Casa','zone'=>'A','low'=>0,'stratum'=>'4','hits'=>4,'listings'=>['i'=>[]]];
$prev=H::sample([$s],$a['deals']);
$now=H::sample([['hits'=>24]+$s],[]);
$years=[2026=>['deals'=>[],'confirmed'=>0],2025=>$a,2024=>[]];
$test=H::compare($years,[2026=>$now,2025=>$prev],12,P::options(['sample'=>1]));
if(count($test)!==2||$test[2026]['fallback']!==1||$test[2025]['own']!==1||$test[2025]['linked']!==1||$test[2025]['goal']!==1)throw new Exception('Perfil acumulado');
if(P::estimate(['hits'=>24,'closed'=>3,'durations'=>[90,90,90]],[],1,P::options(),2)['goal']!==1)throw new Exception('Demanda constante');
echo "OK\n";
