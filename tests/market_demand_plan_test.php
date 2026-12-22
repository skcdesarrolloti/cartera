<?php
use App\Services\MarketDemandPlan;
foreach(['AdvisorGrowth','AdvisorReview','MarketGrowth','MarketDemandPlan'] as $class)require_once __DIR__."/../app/Services/$class.php";
$team=[];
foreach(array_keys(App\Services\AdvisorGrowth::TASKS) as $id){
    $team[$id]['targets']=[9=>array_fill(0,12,5),14=>array_fill(0,12,8)];
}
$team[5]['targets'][9][0]=1;
$team[5]['targets'][9][1]=1;
$rows=MarketDemandPlan::rental2027(array_reverse($team,true));
if(count($rows)!==12||array_map('array_sum',array_map(null,...array_values($rows)))!==[292,3091,1824,3090,1823,1267])throw new Exception('Totales anuales');
foreach($rows as $r)if($r[4]+$r[5]!==$r[3])throw new Exception('Origen duplicado');
unset($team[5]);
if(MarketDemandPlan::rental2027($team))throw new Exception('Plan parcial');
echo "Conciliación mensual verificada\n";
