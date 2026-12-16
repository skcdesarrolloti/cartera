<?php
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{RoleCollectionBudgetService as B,CollectionHistoryStatisticsService as H,PortfolioOpeningService as O};
$area=1;$year=2027;$base='/public';$context=['area_id'=>1,'presupuesto_anio'=>2027];$billing=['id'=>24];$commercial=['id'=>1];$income=['id'=>45];$billingMonths=array_fill(1,12,100.);$incomeMonths=[];
$movementLatest=null;$advisorLatest=null;$kpiAudit=App\Services\CollectionKpiReferenceService::compare([],null,null);$latest=null;$versions=[];$error='';$message='';$expected=4;$previewed=false;$csrf='test';
$plan=B::defaults();$statistics=H::calculate([],H::settings([],2026),2026);$openingProposal=O::proposal([],null,null,2026,24);
$n=0;
foreach(['manual','historical']as$mode){$plan['mode']=$mode;$result=B::calculate($plan,$billingMonths,$statistics['reference'],$openingProposal);$original=$plan;
ob_start();require dirname(__DIR__).'/app/Views/finanzas/recaudo_kpi_presupuesto.php';$html=ob_get_clean();
foreach(['id="collection-data"','role-collection-budget.js?v=origins4','Cómo presupuestamos el recaudo con los reales de SIMI','Ayuda: MAE','Ayuda: RMSE','Ayuda: Sesgo','Ayuda: WAPE','Probar sin guardar','Este cuadro reúne presupuestos que ya existen.','Primer corte de recaudo','Abrir presupuesto de incumplimientos']as$expectedText){if(!str_contains($html,$expectedText))throw new RuntimeException('Missing rendered content: '.$expectedText);$n++;}
if($original!==$plan)throw new RuntimeException('Rendering changed saved plan');$n++;
}
echo "OK: $n full budget view rendering checks\n";
