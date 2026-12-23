<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{MarketRefresh as Sync,ReportesApi,MarketDemandProfile};
$check=static function($v){if(!$v)throw new RuntimeException('Consulta inválida '.debug_backtrace()[0]['line']);};
$sampleRecovery=['estado'=>'conciliado','moneda'=>'COP','negocios'=>2,'ingreso_cop'=>960000,'id'=>'omitido'];
foreach(['arriendo','venta'] as $opRec){
    foreach(['conciliado','parcial'] as $stateRec){
        $recData=['lineas'=>[['linea'=>$opRec,'total'=>['recuperacion_mercadeo'=>['estado'=>$stateRec]+$sampleRecovery]]]];
        $recOut=Sync::project('cierres','cierres',$recData,1)[$opRec]['recuperacion_mercadeo']??null;
        $check($recOut===($stateRec==='conciliado'?['negocios'=>2,'ingreso_cop'=>960000]:null));
    }
}
$ad=['codigo'=>'45','ruta'=>'Ruta 1','funcionario'=>'Contacto privado','estado'=>'Vencido','es_nuevo'=>0,'es_retoque'=>1];
$test=Sync::project('fachadas','fachadas',['data'=>[$ad,$ad,['codigo'=>'46','ruta'=>null,'funcionario'=>'','es_nuevo'=>1,'es_retoque'=>0]+$ad]],0);
$check($test['total']===2&&$test['assigned']===1&&$test['Vencido']===1&&$test['Nuevo']===1&&$test['Sin funcionario']===1&&count($test['issues'])===2);
$check(!str_contains(json_encode($test),'privado')&&!Sync::project('fachadas','fachadas',['data'=>[[]]],0));
$catalog=Sync::project('fachadas','fachadas',['data'=>[['barrio'=>'MANGA']+$ad,['codigo'=>46,'barrio'=>'Líbano']+$ad]],0);
$check($catalog['conflicts']===1&&$catalog['Barrio sin ruta en catálogo']===1);
$today='2026-12-23';
$polygon=[[[1,2],[2,3],[3,2],[1,2]]];
$map=Sync::project('mapa','mapa',['features'=>[[
    'properties'=>['nombre'=>'El Bosque','correspondencias'=>[
        ['barrio'=>'Bosque','correspondencia'=>'equivalente'],
        ['barrio'=>'Bosque','correspondencia'=>'equivalente'],
        ['barrio'=>'Sector vecino','correspondencia'=>'aproximada']
    ]],
    'geometry'=>['type'=>'MultiPolygon','coordinates'=>[$polygon,$polygon]]
]]],1);
$check(count($map['rows'])===2&&array_column($map['rows'],2)===[['Bosque'],['Bosque']]);
foreach(Sync::GROUPS as $g){
    $qs=Sync::queries($g,2026,1,$today,true);
    $check((bool)$qs);
    foreach($qs as $q)$check(ReportesApi::RUTAS[$q['route']]==='GET'&&$q['rol']==='gerencia');
}
$check(!Sync::queries('negocios',2027,1,$today,true));
$check(Sync::queries('objetivos',2027,0,$today,true)['metas']['year']===2027);
$check(array_keys(Sync::queries('anuncios',2026,1,$today,false))===['cupos']);
$check(Sync::queries('portales',2026,2,$today,true)['resultadosVenta']['tema']==='Venta');
$check(Sync::queries('origenes',2026,2,$today,true)['Captacion']['hasta']==='2026-02-28');
$check(Sync::project('objetivos','metas',['metas'=>[['clave'=>'x','total_cargado'=>9,'total_aprobado'=>null]]],0)[0][2]===null);
$check(Sync::project('negocios','negocios',['lineas'=>[['linea'=>'arriendo','total'=>['mediana_m2'=>20615,'negocios'=>156]]]],0)['arriendo']['total']['mediana_m2']===20615);
$d=['creada'=>'2026-01-02','estado'=>['grupo'=>'perdida'],'id_busqueda'=>'a','cierre'=>['id_cierre'=>'10','codigo_principal'=>'precio','causa_dicha_por'=>'cliente'],'resultado_busqueda'=>['estado'=>'perdida','id_cierre'=>'10']];
$s=MarketDemandProfile::profile([$d,['creada'=>'2026-02-01','cierre'=>[]]+$d],false);
$check($s['unmet']['sources']['Cliente']===1);
$d['resultado_busqueda']['estado']='sin_respuesta';
$check(MarketDemandProfile::profile([$d],false)['unmet']['states']['pending']===1);
echo "OK actualización de mercados, filtros, permisos y cierres\n";
