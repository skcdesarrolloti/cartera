<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{MarketPortals as P,ReportesApi};
function verifyPortal(bool $ok){if(!$ok)throw new RuntimeException('Fallo de portales en '.debug_backtrace()[0]['line']);}
$year=2026;$m=0;$portalCursor=0;$portalErrors=false;$selectedAdvisor=0;
$h=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$to=static fn($view)=>'?view='.$view;
$today='2026-12-22';
foreach(['anuncios','lectura','conciliacion'] as $tab)verifyPortal(!P::allowed($tab,false)&&P::allowed($tab,true));
foreach([false,true] as $sales){
    $line=$sales?'venta':'arriendo';
    foreach(P::TABS as $portalTab=>$label){
        $query=P::query($portalTab,$year,$m,$sales,0,false,$today);
        if($query)verifyPortal(str_contains(ReportesApi::url($query['route'],$query),'route='));
        if($portalTab==='origen')verifyPortal($query['tema']===($sales?'Venta':'Arriendo')&&$query['hasta']==='2026-12');
        if($portalTab==='resultados')verifyPortal($query['tema']===($sales?'Venta':'Arriendo'));
        if($portalTab==='anuncios')verifyPortal($query['operacion']===($sales?'venta':'arriendo'));
        $demo=['portal'=>'<portal>','nombre'=>'<portal>','operaciones'=>[['operacion'=>'venta'],['operacion'=>'arriendo']],
            'por_operacion'=>['venta'=>['coincide'=>15],'arriendo'=>['coincide'=>40]],'productos'=>[['contratados'=>20,'usados'=>10]]];
        $portalReport=P::report($query,['success'=>true,'canales'=>[['canal'=>'<portal>','primero'=>0]],'portales'=>[$demo],
            'contratos'=>[$demo],'anuncios'=>[$demo],'paginacion'=>['siguiente_cursor'=>100]]);
        ob_start();require __DIR__.'/../app/Views/finanzas/partials/mercados_portales.php';$out=ob_get_clean();
        verifyPortal(!str_contains($out,'<portal>')&&str_contains($out,$label));
        if($portalTab==='anuncios')verifyPortal(str_contains($out,'Siguiente bloque')&&count($items)===1);
        if($portalTab==='cupos')verifyPortal(str_contains($out,'50,0 %'));
        if($portalTab==='conciliacion')verifyPortal(str_contains($out,$sales?'<td>15</td>':'<td>40</td>'));
        if($portalTab==='resultados')verifyPortal(str_contains($out,'Pendiente de carga'));
    }
}
verifyPortal(P::query('origen',2027,1,false,0,false,$today)===[]);
verifyPortal(P::query('anuncios',2027,1,false,120,true,$today)['estado']==='error');
verifyPortal(isset(P::report(['tema'=>'Venta'],['filters'=>['tema'=>'Arriendo']])['message']));
verifyPortal(P::ads([['operaciones'=>[['operacion'=>'venta']]],[]],'arriendo')===[[],1]);
echo "OK portales, líneas, cortes, permisos de rutas, nulos y paginación\n";
