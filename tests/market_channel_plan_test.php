<?php
require __DIR__.'/../app/autoload.php';
use App\Services\MarketChannelPlan as Plan;
use App\Services\AdvisorReview;
set_error_handler(static function($n,$s){throw new Exception($s);});
$base=json_decode(file_get_contents(__DIR__.'/../app/Services/market_baseline_2027.json'),true);
$rows=[];
foreach([5=>217,1508=>42,2837=>136,4000=>90,5000=>90] as $id=>$n){
    foreach(AdvisorReview::spread($n,array_fill(0,12,1)) as $i=>$qty)
        $rows[]=['year'=>2027,'month'=>$i+1,'id_empleado'=>$id,'cantidad'=>$qty,'id_area'=>1,'tipo_valor'=>'cantidad','id_tipo'=>14];
}
$model=Plan::calculate(2027,$rows,$base,[]);
if(array_sum($model['months'])!==1824||array_map('array_sum',$model['plan'])!==[1219,221,151,144,89])throw new Exception('Mezcla incorrecta');
if(Plan::calculate(2027,array_slice($rows,1),$base,[])||Plan::calculate(2027,[...$rows,$rows[0]],$base,[]))throw new Exception('Presupuesto parcial o duplicado');
$history=[];
for($i=1;$i<=12;$i++)$history[]=['year'=>2027,'month'=>$i,'funcionario_id'=>5,'medio'=>'Finca Raíz','tareas'=>20,'con_estudio'=>4,'colocadas'=>2];
$traffic=Plan::traffic($history,2027,12);
$input=Plan::baseline($traffic,['prior'=>['por_funcionario'=>[['id_empleado'=>5,'total'=>120]]]],2027);
foreach($rows as &$r)$r['year']=2028;
unset($r);
if(array_sum(Plan::calculate(2028,$rows,$input,[])['months'])!==1150)throw new Exception('No cambia la referencia anual');
if(Plan::traffic(array_slice($history,1),2027,12))throw new Exception('Falta un mes');
$year=2027;$cut=0;$months=AdvisorReview::MONTHS;
$modelHistory=[['id'=>1,'modelo'=>json_encode($model),'creado'=>'2026-12-22']];
$fmtGoal=static fn($x)=>$x??'—';$h=static fn($x)=>htmlspecialchars($x);
foreach([0,1,12] as $m){
    ob_start();
    require __DIR__.'/../app/Views/finanzas/partials/mercados_canales_plan.php';
    $html=ob_get_clean();
    if(!str_contains($html,'registro 1'))throw new Exception('Historial');
}
echo "OK canales 2027, 2028, filtros e historial\n";
