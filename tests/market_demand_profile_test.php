<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\MarketDemandProfile as Profile;
use App\Services\MarketDemandAttributes as Attributes;
function checkDemand(bool $ok):void{if(!$ok)throw new RuntimeException('Perfil de demanda incorrecto');}
$base=['tipo_inmueble'=>'Casa','barrios_aceptados'=>[['barrio'=>'Manga'],['barrio'=>'Centro'],['barrio'=>'Manga']],'canon_tope'=>2000000];
$rows=[
    ['id_busqueda'=>'A','creada'=>'2026-02-01','demanda'=>$base],
    ['id_busqueda'=>'A','creada'=>'2026-01-01','demanda'=>[]],
    ['id_busqueda'=>'B','creada'=>'2026-01-01','demanda'=>['canon_tope'=>4000000]+$base],
    ['id_busqueda'=>'C','creada'=>'2026-01-01','demanda'=>['tipo_inmueble_consultado'=>'Local','barrio_inmueble_consultado'=>'Centro','preferencia_barrio'=>'sin_preferencia']],
    ['estado'=>['grupo'=>'excluida']]
];
$s=Profile::profile($rows,false);
$balance=Profile::profile($rows,false,balance47:true)['requests47'];
checkDemand(!isset($s['requests47']) && array_sum(array_column($balance,'count'))===3);
$trace=Profile::profile([
    ['id_busqueda'=>'D','creada'=>'2026-02-01','demanda'=>['canon_tope'=>null,'tiene_presupuesto'=>true]],
    ['id_busqueda'=>'D','creada'=>'2026-01-01','demanda'=>$base],
    ['id_busqueda'=>'E','creada'=>'2026-02-01','demanda'=>['tiene_presupuesto'=>false]],
    ['id_busqueda'=>'F','creada'=>'2026-02-01','demanda'=>['canon_tope_descartado'=>true]+$base],
],false,balance47:true)['budget47'];
foreach(['empty','absent','previous','yesMissing','no','invalid'] as $key47)checkDemand($trace[$key47]===1);
checkDemand(count($balance[0]['zones'])===2 && $balance[0]['high']===2000000.0 && !isset($balance[0]['id_busqueda']));
checkDemand($s['count']===3 && $s['complete']===2 && $s['open']===1 && $s['typed']===2);
checkDemand(count($s['districts'])===2);
foreach($s['districts'] as $district){
    checkDemand($district['direct']===2 && $district['count']===2);
    $bands=$district['types'][0]['bands'];
    checkDemand(array_column($bands,'name')===['$2.000.000 a menos de $3.000.000','$4.000.000 a menos de $5.000.000']);
    checkDemand(array_sum(array_column($bands,'count'))===2);
}
checkDemand(count($s['zones'])===2 && $s['zones'][0]['count']===2 && $s['segments'][0]['median']===3000000.0);
checkDemand(Profile::profile($rows,true)['priced']===0 && !Profile::profile([[]],true));
checkDemand($s['sources']['type']['ad']===1 && $s['sources']['area']['ad']===0);
$history=[
    ['campo'=>'barrio_pedido','valor'=>'Manga','fuente'=>'historial'],
    ['campo'=>'barrio_pedido','valor'=>'MANGA'],
    ['campo'=>'barrio_pedido','valor'=>'Centro','fecha'=>'2026-12-02'],
    ['campo'=>'canon_tope','valor'=>1500000],
    ['campo'=>'precio_compra_maximo','valor'=>280000000]
];
$chain=[
    ['id_busqueda'=>'X','creada'=>'2026-01-01','demanda'=>['extraidos_de_texto'=>$history]],
    ['id_busqueda'=>'X','creada'=>'2026-02-01','demanda'=>['tipo_inmueble_consultado'=>'Casa','barrio_inmueble_consultado'=>'Bosque']],
    ['id_busqueda'=>'Y','creada'=>'2026-02-01','demanda'=>['extraidos_de_texto'=>$history]+$base]
];
foreach([false,true] as $sale){
    $p=Profile::profile($chain,$sale,'2026-11');
    foreach($p['sources'] as $counts)checkDemand(array_sum($counts)===2);
    checkDemand($p['sources']['area']['note']===1 && $p['sources']['area']['direct']===1);
    checkDemand($p['segments'][0]['origin']['type']==='ad' && $p['segments'][0]['area']==='MANGA');
    checkDemand($p['segments'][0]['median']===($sale?280000000.0:1500000.0));
    checkDemand(array_sum(array_column($p['segments'],'count'))===2);
    checkDemand($p['districts'][0]['note']===1 && $p['districts'][0]['count']===2);
    if($sale)checkDemand($p['districts'][0]['types'][0]['bands'][0]['name']==='$250.000.000 a menos de $400.000.000');
}
$chain[1]['demanda']['extraidos_de_texto'][]=['campo'=>'canon_tope','valor'=>2000000];
checkDemand(Profile::profile($chain,false)['conflicts']===1);
$stock=['corte'=>['fecha'=>'2026-11-30','ventana_desde'=>'2026-01-01'],'inmuebles'=>[
    ['ref'=>'a','modalidad'=>'mixta','estrato'=>'5','area_m2'=>90,'habitaciones'=>3],
    ['ref'=>'b','modalidad'=>'arriendo','estrato'=>'2','banos'=>1],
    ['ref'=>'c','modalidad'=>'venta','estrato'=>'6'],
]];
$idx=Attributes::index($stock,'2026-01-01','2026-11-30',false);
checkDemand(array_keys($idx)===['a','b'] && Attributes::index($stock,'2026-01-01','2026-10-31',false)===null);
$chain[1]['demanda']+=[
    'fecha_mudanza'=>'2026-02-20','amoblado'=>false,'habitaciones'=>2,'canon_minimo'=>1400000,
    'anuncios_relacionados'=>[['ref'=>'a','relacion'=>'consultado'],['ref'=>'a','relacion'=>'consultado'],['ref'=>'b','relacion'=>'cotizado']]
];
$chain[1]['demanda']['extraidos_de_texto'][]=['campo'=>'area_m2','valor'=>75];
$attrs=Profile::profile($chain,false,'2026-11',$idx)['attributes'];
checkDemand($attrs['estratos_aceptados']['values'][5]['ad']===1 && $attrs['banos']['missing']===2);
checkDemand($attrs['habitaciones']['values'][2]['direct']===1 && $attrs['area_m2']['values'][75]['note']===1);
checkDemand($attrs['urgencia_dias']['values']['16 a 30 días']['direct']===1 && $attrs['amoblado']['values']['Sin amoblar']['direct']===1);
checkDemand(Profile::profile($chain,true)['attributes']['precio_compra_minimo']['missing']===2);
$activity=['total_year'=>2,'serie_mensual'=>[['month'=>4,'total'=>2]],'por_uso'=>[['categoria'=>'Habitar','total'=>2]]];
checkDemand(!Profile::activity($activity,5,5));
$profile=Profile::activity($activity,4,4)+['search'=>$s];
$view='markets';$m=4;$year=2026;$cut=11;$base='';$id=0;$sales=false;$demandOnly=true;
$months=App\Services\AdvisorReview::MONTHS;
$h=static fn($s)=>htmlspecialchars((string)$s);
$money=static fn($n)=>$n===null?'Pendiente':(string)$n;
ob_start();
require __DIR__.'/../app/Views/finanzas/partials/asesor_menu.php';
require __DIR__.'/../app/Views/finanzas/partials/mercados.php';
$html=ob_get_clean();
checkDemand(substr_count($html,'data-demand="')===5 && str_contains($html,'data-filter="business"'));
foreach(['contexto','historico','calidad','cruce','resumen'] as $tab21)checkDemand(substr_count($html,'data-part="'.$tab21.'"')===1);
checkDemand(str_contains($html,'id="cross-row2"') && str_contains($html,'id="cross-col2"'));
checkDemand(substr_count($html,'id="summary21"')===1 && substr_count($html,'popovertarget="hint21-')===10);
checkDemand(str_contains($html,'Histórico y avance del año')&&!str_contains($html,'data-demand="actividad"'));
checkDemand(Profile::indicators(null)===null);
checkDemand(Profile::indicators($s)['counts']===[3,0,0,2,0]);
checkDemand(str_contains($html,'id="cross-other"') && str_contains($html,'$2.000.000 a menos de $3.000.000'));
checkDemand(substr_count($html,'id="market-update"')===1 && !str_contains($html,'data-demand="metros"'));
checkDemand(str_contains($html,'id="acciones-mercadeo"') && str_contains($html,'id="cross-zone"')&&!str_contains($html,'Guardar tarea'));
checkDemand(array_sum(array_column($s['crosses'],'count'))===3 && array_sum(array_column($s['budgets'],'count'))===3);
$one=['id_busqueda'=>'a','creada'=>'2026-02-13','demanda'=>['barrios_pedidos'=>['Manga'],'tipo_inmueble'=>'Casa','anuncios_relacionados'=>[['ref'=>'a','relacion'=>'consultado']]]];
$idx['a']+=['barrio'=>'Manga','tipo'=>'Casa'];
$cross=Profile::profile([$one,$one],false,null,$idx)['crosses'][0];
checkDemand($cross['level']==='partial');
checkDemand(str_contains($html,'Tabla dinámica') && str_contains($html,'id="cross-row"') && str_contains($html,'id="cross-col"'));
foreach(Attributes::fields(false) as $dimension=>$_){
    checkDemand(isset($cross[$dimension]) && str_contains($html,'data-filter="'.$dimension.'"'));
}
$purchase=$one;
$purchase['medio']='Referido';
$purchase['demanda']+=['forma_pago'=>'Contado','urgencia_dias'=>12,'banos'=>2,'amoblado'=>false];
$pivot=Profile::profile([$purchase,$purchase],true)['crosses'][0];
checkDemand($pivot['count']===1 && $pivot['medium'][0]==='Referido' && $pivot['month'][0]==='2026-02');
checkDemand($pivot['forma_pago'][0]==='Contado' && $pivot['urgencia_dias'][0]==='1 a 15 días' && $pivot['banos'][0]==='2' && $pivot['amoblado'][0]==='Sin amoblar');
$declared=['id_busqueda'=>'declared','creada'=>'2026-02-20','demanda'=>$rows[0]['demanda']+['area_m2'=>78,'estratos_aceptados'=>[4,5],'habitaciones'=>2]];
$mix=[$one,$one,$declared,$rows[2],$rows[3]];
$review=Profile::profile($mix,false,null,$idx);
checkDemand($review['levels']===['complete'=>1,'partial'=>1,'exploratory'=>1,'pending'=>1] && $review['directProfiles']===1);
checkDemand(Profile::profile($mix,true,null,$idx)['levels']===['complete'=>0,'partial'=>2,'exploratory'=>1,'pending'=>1]);
checkDemand(str_contains($html,'Niveles de caracterización') && str_contains($html,'id="cross-level"'));
checkDemand($cross['area_m2']===['80 a < 120','ad'] && $cross['count']===1 && $cross['habitaciones']===['3','ad']);
$one['demanda']['anuncios_relacionados'][]=['ref'=>'b','relacion'=>'consultado'];
checkDemand(Profile::profile([$one],false,null,$idx)['crosses'][0]['habitaciones'][1]==='missing');
checkDemand(str_contains($html,'value="demand"') && str_contains($html,'Centro o Manga') && str_contains($html,'line=venta&amp;year=2026&amp;month=4'));
$cut=0;
ob_start();
require __DIR__.'/../app/Views/finanzas/partials/mercados.php';
$html=ob_get_clean();
checkDemand(!str_contains($html,'id="cross-other"') && str_contains($html,'aún no tiene cierre'));
checkDemand(str_contains($html,'7. ¿Qué debe hacer Mercadeo?') && str_contains($html,'El Campestre, Torices') && !str_contains($html,'Fortalecer Ventas'));
checkDemand(str_contains($html,'75 de las 577') && str_contains($html,'54 de las 400'));
checkDemand(str_contains($html,'#kpi-piloto') && !str_contains($html,'<strong>Eficacia</strong>'));
$plan=\App\Services\PromotionScore::demandPilot(2027);
checkDemand($plan['monthly']===25 && $plan['captures']===18 && count($plan['kpis'])===4);
checkDemand(!\App\Services\PromotionScore::demandPilot(2028));
echo "Perfil de demanda verificado\n";
$trend=App\Services\MarketDemandTrend::summarize(Profile::profile($rows,false),2026,1,3);
checkDemand(array_column($trend['series'],'n')===[2,1,0] && $trend['mean']==1);
checkDemand($trend['series'][2]['change']==-50 && $trend['series'][2]['confirmed']===1);
checkDemand(!App\Services\MarketDemandTrend::summarize(Profile::profile($rows,true),2027,1,3));
$cut=3;$m=0;$profile=['search'=>Profile::profile($rows,false)];
ob_start();
require __DIR__.'/../app/Views/finanzas/partials/mercados.php';
$trendHtml=ob_get_clean();
checkDemand(str_contains($trendHtml,'Diciembre 2026') && str_contains($trendHtml,'Enero 2027') && str_contains($trendHtml,'2.2 Comportamiento'));
$pairs=App\Services\MarketDemandTrend::compare($trend,$trend);
checkDemand($pairs[1]['signal']==='Alta en ambos años' && $pairs[3]['signal']==='Baja en ambos años');
$previousTrend=$trend;
ob_start();
require __DIR__.'/../app/Views/finanzas/partials/mercados.php';
checkDemand(str_contains(ob_get_clean(),'2025 frente a 2026'));
checkDemand(App\Services\MarketDemandTrend::monthlyDeals(['items'=>[['month'=>1,'ejecutado'=>1,'detalle'=>[['_ID'=>4]]],['month'=>2,'ejecutado'=>1,'detalle'=>[['_ID'=>4]]]]],2026)===[1=>null,2=>null]);
checkDemand(App\Services\MarketDemandTrend::outcome([['estado'=>['comercial'=>'Vendido']]],[],true)==='won');
checkDemand(App\Services\MarketDemandTrend::outcome([['controles'=>['entrega_vinculada'=>true]]],[],false)==='won');
$sales=true;
$line='venta';
$profile=['search'=>Profile::profile($rows,true)];
ob_start();
require __DIR__.'/../app/Views/finanzas/partials/mercados.php';
$report=ob_get_clean();
checkDemand(str_contains($report,'Fortalecer Ventas') && !str_contains($report,'4. Piloto de 90 días · Arriendos'));
foreach(['arriendo'=>$trendHtml,'venta'=>$report] as $operation=>$rendered){
    foreach(['demand'=>5,'trend'=>6,'unmet'=>4] as $group=>$totalTabs){
        $prefix=['demand'=>'2.1.','trend'=>'2.2.','unmet'=>'2.3.'][$group];
        preg_match_all('/<button [^>]*data-'.$group.'="[^"]+"[^>]*>([^<]+)/u',$rendered,$tabs);
        checkDemand(count($tabs[1])===$totalTabs);
        foreach($tabs[1] as $pos=>$labelTab)checkDemand(str_starts_with($labelTab,$prefix.($pos+1).' '));
    }
    foreach(['context','zones','change','map','units','stock','ahead'] as $position=>$tab222){
        checkDemand(substr_count($rendered,'id="geo222-'.$tab222.'"')===1);
        checkDemand(str_contains($rendered,'aria-controls="geo222-'.$tab222.'" aria-pressed="'.($position?'false':'true').'">2.2.2.'.($position+1).' '));
    }
    checkDemand(substr_count($rendered,'id="coverage222"')===1);
    checkDemand(str_contains(html_entity_decode($rendered),'?tab=mapa_barrios&line='.$operation.'&year=2026&month=0&month_to=3'));
    checkDemand(str_contains($rendered,'id="geo222-map"'));
    checkDemand(substr_count($rendered,'<button type="button" data-geo222=')===7);
    checkDemand(substr_count($rendered,'<strong>Replicar inmuebles atractivos</strong>')===1);
}
checkDemand(str_contains($report,'Contraste con Valores de negocios') && !str_contains(explode('id="acciones-mercadeo"',$report)[0],'Preparar la demanda de'));
checkDemand(App\Services\MarketDemandTrend::outcome([],['estado'=>['grupo'=>'perdida'],'cierre'=>['causa_inferida'=>['motivo'=>'sin respuesta']]],false)==='silent');

$previousBehavior=$profile['search']['behavior']=['first'=>1,'media'=>['Prueba'=>['first'=>1,'task'=>2]],'wins'=>['Prueba'=>['first'=>1,'task'=>0]]];
$comparison=[1];$behavior=$previousBehavior;$search=['count'=>3];
ob_start();
require __DIR__.'/../app/Views/finanzas/partials/mercados_medios223.php';
$render223=ob_get_clean();
checkDemand(str_contains($render223,'Prueba (3)')&&str_contains($render223,'Prueba (1)')&&str_contains($render223,'● 0,0 %'));
checkDemand(str_contains($signal223(2,1),'▼ -50,0 %')&&str_contains($signal223(1,2),'▲ +100,0 %')&&$signal223(null,2)==='—');
