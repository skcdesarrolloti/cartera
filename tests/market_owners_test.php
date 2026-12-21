<?php
require __DIR__.'/../app/autoload.php';
use App\Services\MarketOwners;
$sample=['mes'=>'2026-01','canal'=>'Web','oportunidades'=>12,'calificadas'=>7,'captadas'=>4,'publicadas'=>3,'perdidas'=>3,
'conversion_30'=>['captadas'=>3,'observables'=>12],'conversion_60'=>['captadas'=>4,'observables'=>12]];
$data=['resumen'=>['cohorte'=>[$sample,['mes'=>'2026-11','canal'=>'Otro']+$sample],'total'=>['oportunidades'=>24]]];
$owners=MarketOwners::build($data,2026,11);
if($owners['levels']!==[25,27,30])throw new Exception('Niveles');
foreach($owners['plans'] as $i=>$plan)if(array_sum(array_map('array_sum',$plan))!==$owners['levels'][$i])throw new Exception('Distribución');
$data['resumen']['total']['oportunidades']=23;
if(MarketOwners::build($data,2026,11))throw new Exception('No concilia');
$data['resumen']['cohorte'][]=['mes'=>'2026-12']+$sample;
$data['resumen']['total']['oportunidades']=36;
if(MarketOwners::build($data,2026,11)!==$owners)throw new Exception('Mes sin cierre');
$year=2027;$months=App\Services\AdvisorReview::MONTHS;$h='htmlspecialchars';$fmtGoal=static fn($v)=>$v??'—';
foreach([0,1,12] as $m){
    ob_start();require __DIR__.'/../app/Views/finanzas/partials/mercados_propietarios.php';$html=ob_get_clean();
    if(!str_contains($html,'Web')||!str_contains($html,'Otro'))throw new Exception('Vista');
}
echo "OK propietarios\n";
