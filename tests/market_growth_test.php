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
if(MarketGrowth::build($offer,[],2027,0,0)['scenarios']['Propietarios']['levels']!==[null,null,null])throw new Exception('Sin base anual');
$offer['goals'][4]=[5=>120];
$levels=MarketGrowth::build($offer,[],2027,0,0)['scenarios'];
if($levels['Propietarios']['levels']!==[876,973,1071]||$levels['Arrendatarios']['levels']!==[1642,1824,2007])throw new Exception('Escenarios');
foreach([[2027,1,0],[2027,0,2],[2026,1,2]] as [$year,$m,$cut]){
    $marketData=['growth'=>MarketGrowth::build($offer,$placements,$year,$m,$cut)];
    $months=[1=>'Enero'];$h='htmlspecialchars';$periodLabel='Prueba';
    ob_start();
    require __DIR__.'/../app/Views/finanzas/partials/mercados_objetivos.php';
    $html=ob_get_clean();
    if(substr_count($html,'class="why"')!==($year===2027?6:0))throw new Exception('Ayudas');
    if(str_contains($html,'973')!==($year===2027)||str_contains($html,'<progress')!==($cut>0))throw new Exception('Escenarios o progreso');
}
echo "OK objetivos de mercadeo\n";
