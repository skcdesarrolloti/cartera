<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
set_error_handler(static function($severity,$message,$file,$line){throw new ErrorException($message,0,$severity,$file,$line);});
$months=[];$comparisonSource=[];
for($m=1;$m<=12;$m++){
    $months[$m]=['value'=>110.,'known'=>110.,'status'=>'calculado','sources'=>[]];
    if($m<12)$comparisonSource[2026][$m]['51100505']=['value'=>100.];
}
$row=['code'=>'51100505','name'=>'Honorarios','category'=>'costos-gastos','months'=>$months,'total'=>['value'=>1320.,'known'=>1320.,'status'=>'calculado']];
$row['comparison']=\App\Services\BudgetYearComparisonService::compare([$row],$comparisonSource,2026,20.,50.);
$row['pending_detail']=\App\Services\BudgetYearComparisonService::pending($row);
$comparisonGroups=[['prefix'=>'5110','name'=>'Honorarios','rows'=>[$row],'comparison'=>$row['comparison']]];
$comparisonError='';$comparisonPendingCount=0;$budgetYear=2027;$profile='niif';$context=[];$budgetPrefix='';$budgetStatus='todos';$comparisonNotice=20.;$comparisonCritical=50.;
$h=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$link=static fn($path,$q=[])=>$path.'?'.http_build_query($q);
$accountEditorPath=static fn($code,$fallback)=>$fallback;
ob_start();require dirname(__DIR__).'/app/Views/finanzas/partials/presupuesto_comparacion_anual.php';$html=ob_get_clean();
foreach(['Variación provisional · muestra comparable','10,00 %','Avance: 91,7 %','Avance: 100,0 %','budget-state-partial','11/12 pares cuenta/mes']as$expected)if(!str_contains($html,$expected))throw new RuntimeException('Missing comparison content: '.$expected);
restore_error_handler();
echo "OK: provisional comparison renders percentage, paired coverage, progress and incomplete color without PHP warnings.\n";
