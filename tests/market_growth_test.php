<?php
require __DIR__.'/../app/autoload.php';
use App\Services\MarketGrowth;

$offer=['goals'=>array_fill(1,12,[3=>100,5=>80,14=>40,9=>20,50=>10]),
    'results'=>[1=>[3=>95,5=>60],2=>[5=>81]],
    'growthSources'=>[14=>['serie_mensual'=>[['month'=>1,'total'=>44]]],
        'exits'=>['modo'=>'desocupaciones','totales'=>['total_eventos'=>8],
            'serie_mensual_eventos'=>[['month'=>1,'total'=>8,'total_valor'=>123]]]]];
$placements=['colocaciones'=>[['month'=>1,'year'=>2027,'total'=>22],['month'=>1,'year'=>2026,'total'=>9]]];
$jan=MarketGrowth::build($offer,$placements,2027,1,2)['rows'];
if($jan[5]['gap']!==-20||$jan[14]['actual']!==44||$jan[9]['actual']!==22||$jan[50]['gap']!==2)throw new Exception('Mes');
$all=MarketGrowth::build($offer,$placements,2027,0,2)['rows'];
if($all[5]['target']!==960||$all[5]['plan']!==160||$all[5]['actual']!==141||$all[3]['actual']!==null)throw new Exception('Acumulado');
unset($offer['goals'][4]);
if(MarketGrowth::build($offer,[],2026,0,0)['rows'][5]['target']!==null)throw new Exception('Meta parcial');

$offer['goals'][4]=[5=>120];
$levels=MarketGrowth::build($offer,[],2027,0,0)['scenarios'];
if($levels['Arrendatarios']['levels']!==[1642,1824,2007])throw new Exception('Escenarios');
foreach([[2027,1,0],[2027,0,2],[2026,1,2]] as [$year,$m,$cut]){
    $marketData=['growth'=>MarketGrowth::build($offer,$placements,$year,$m,$cut)];
    $months=[1=>'Enero'];$h='htmlspecialchars';$periodLabel='Prueba';
    $reviewOnly=false;
    ob_start();
    require __DIR__.'/../app/Views/finanzas/partials/mercados_objetivos.php';
    $summary=ob_get_clean();
    foreach(['Portales y canales digitales','Cupos de portales','1.2 Origen de oportunidades','1.3 Portales y publicidad','1.4 Resultados de empresa','1.5 Valoración de Mercadeo','1.6 Indicadores por programa','Publicidad de la empresa'] as $label)
        if(!str_contains($summary,$label))throw new Exception('Falta en 1.1 · '.$label);
    if(!str_contains($summary,'Consolidado')||str_contains($summary,'Retoques al día')||str_contains($summary,'Conciliar llamadas'))throw new Exception('Solo presupuesto');
    $reviewOnly=true;
    ob_start();
    require __DIR__.'/../app/Views/finanzas/partials/mercados_objetivos.php';
    $html=ob_get_clean();
    if(!str_contains($html,'Retoques al día')||str_contains($html,'detalle mensual'))throw new Exception('Evaluación');
    if(str_contains($html,'973')||str_contains($html,'<progress')!==($cut>0))throw new Exception('Escenarios o progreso');
}
$ownerPlan=['plans'=>[1=>['web'=>array_fill(1,12,10)]]];
$traffic=['tasks'=>array_fill(0,5,[8,7])];
$dash=MarketGrowth::dashboard(['rows'=>$all],$ownerPlan,['n'=>15],['months'=>array_fill(0,12,40)],$traffic,0,2);
if($dash[0]['target']!==120||$dash[0]['plan']!==20||$dash[0]['gap']!==5||$dash[3]['gap']!==19||$dash[5]['gap']!==5)throw new Exception('Acumulado al corte');
$dash=MarketGrowth::dashboard(['rows'=>$jan],$ownerPlan,[],[],[],1,0);
if($dash[0]['target']!==10||array_filter(array_column($dash,'gap'),'is_numeric'))throw new Exception('Mes futuro');
if(!str_contains($html,'<div id="growth-method" data-panel14 hidden>')||str_contains($html,'Actividades semanales'))throw new Exception('Método');
echo "OK objetivos de mercadeo\n";
