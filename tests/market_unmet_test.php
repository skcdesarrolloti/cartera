<?php
require __DIR__.'/../app/autoload.php';
use App\Services\MarketDemandProfile as Profile;
function expect23($ok){if(!$ok)throw new Exception('Error 2.3 en línea '.debug_backtrace()[0]['line']);}
foreach([true,false] as $sales){
    $sample=['id_busqueda'=>'1','creada'=>'2026-01-01','estado'=>['grupo'=>'perdida'],
        'demanda'=>['barrios_aceptados'=>['Manga','Crespo'],($sales?'precio_compra_maximo':'canon_tope')=>2000000],
        'cierre'=>['tipo_causa'=>'declarada','motivo'=>'Falta de seguimiento']];
    $rows=[$sample,['creada'=>'2026-02-01']+$sample];
    $rows[]=['id_busqueda'=>'2','estado'=>['grupo'=>$sales?'vendida':'entregada']]+$sample;
    $rows[]=['id_busqueda'=>'2','creada'=>'2026-02-01']+$sample;
    $rows[]=['id_busqueda'=>'3','cierre'=>['causa_inferida'=>['motivo'=>'Sin respuesta'],'tipo_causa'=>'inferida']]+$sample;
    $rows[]=['id_busqueda'=>'4','estado'=>['grupo'=>'postergada']]+$sample;
    $rows[]=['id_busqueda'=>'5','cierre'=>['causa_confirmada_cliente'=>'directa','motivo'=>'Precio'],'demanda'=>[]]+$sample;
    $rows[]=['id_busqueda'=>'6','cierre'=>['motivo'=>'Sin inventario y precio alto'],'demanda'=>[]]+$sample;
    $rows[]=['id_busqueda'=>'7','estado'=>['grupo'=>'excluida']]+$sample;
    $search=Profile::profile($rows,$sales);
    $stats=$search['unmet'];
    expect23($search['count']===6 && array_sum($stats['states'])===6);
    expect23($stats['states']===['lost'=>3,'won'=>1,'pending'=>1,'later'=>1]);
    expect23($stats['months']['seguimiento']===[2=>1]&&$stats['months']['directa'][1]===1&&$stats['months']['pendiente'][1]===1);
    expect23(array_sum(array_column($stats['pivot'],'n'))===3 && $stats['sources']['Cliente']===1);
    expect23(array_sum(array_column($stats['money'],'sum'))==2000000);
    $closed=true;$line=$sales?'venta':'arriendo';$m=0;$cut=2;$year=2026;$months=[1=>'Enero',2=>'Febrero'];$range='Enero a febrero';
    $h='htmlspecialchars';$number='strval';
    ob_start();require __DIR__.'/../app/Views/finanzas/partials/mercados_insatisfecha.php';$html=ob_get_clean();
    expect23(substr_count($html,'data-impact23="')===3 && str_contains($html,'Escenario para 2027'));
    expect23(str_contains($html,'id="months233"')===!$sales && str_contains($html,'1 de 3 pérdidas con tope registrado'));
    expect23(str_contains($html,'Sin causa clara (1)')&&str_contains($html,'id="units233"')&&str_contains($html,'id="rights233"')===!$sales);
    expect23(substr_count($html,'data-reason232="')===count(\App\Services\MarketUnmet::CAUSES));
    expect23(substr_count($html,'data-cause23="')===3 && str_contains($html,$sales?'el valor de venta':'el canon más administración'));
    expect23(substr_count($html,'data-section23="')===4 && str_contains($html,'1 de 3 pérdidas'));
    expect23(str_contains($html,'Motivo identificado en 2 de 3 pérdidas') && substr_count($html,'aria-controls="help23"')>=15);
    expect23(str_contains($html,'Cliente · 1</small>')&&str_contains($html,'Registrada por el equipo · 1</small>'));
}
echo "2.3 dos líneas, deduplicación, estados, causas, topes y vista OK\n";
foreach([true,false] as $sale232){
    $base232=['id_busqueda'=>'A','creada'=>'2026-01-02','resultado_busqueda'=>['estado'=>'perdida'],'responsable'=>['nombre'=>'Ejemplo']];
    foreach(['visit'=>[1,1],'quote'=>[0,1],'none'=>[0,0],'check'=>[null,0]] as $group232=>[$v232,$q232]){
        $row232=['id'=>7,'counts232'=>['visitas'=>$v232,'cotizaciones'=>$q232]]+$base232;
        $result232=Profile::profile([$row232,['id'=>8,'creada'=>'2026-01-04','counts232'=>['visitas'=>0,'cotizaciones'=>0]]+$base232],$sale232);
        expect23(count($result232['unmet']['review232'])===1&&$result232['unmet']['review232'][0][1]===$group232);
    }
}
