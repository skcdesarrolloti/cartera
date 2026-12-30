<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{FacadeReport,MarketDemandProfile};
function expectFa($ok){if(!$ok)throw new RuntimeException('Fallo '.debug_backtrace()[0]['line']);}
$ad=['codigo'=>'11','tipo_negocio'=>'Arriendo o Venta','ruta'=>'Ruta 4','funcionario'=>'Confidencial','barrio'=>'Manga','estado'=>'Vencido','es_nuevo'=>0,'es_retoque'=>1];
$ads=[$ad,$ad,['codigo'=>'12','tipo_negocio'=>'Venta']+$ad];
foreach([false,true] as $sales){
    $r=FacadeReport::build(2026,0,$sales,'2026-12-23',11,$ads,['Manga o Bosque'=>[1,1],'Manga o Crespo'=>[2,0]]);
    expectFa(count($r['records'])===($sales?2:1)&&!str_contains(json_encode($r),'Confidencial'));
    expectFa(array_sum(array_column($r['rows'],'calls'))===($sales?47:476));
    expectFa(array_sum(array_column($r['rows'],'search'))===3);
    expectFa(array_column($r['rows'],'route','name')['Manga o Crespo']==='Varias rutas');
    expectFa(array_column($r['rows'],'route','name')['Manga o Bosque']==='R4');
    $r=FacadeReport::build(2027,0,$sales,'2026-12-23',0,[],null);
    expectFa(!$r['live']&&!$r['calls']&&!$r['demand']);
}
$t=['creada'=>'2026-01-01','id_busqueda'=>'a','medio'=>'Aviso','estado'=>['grupo'=>'entregada'],'demanda'=>['barrios_pedidos'=>['Manga']]];
$p=MarketDemandProfile::profile([$t,$t,['id_busqueda'=>'b','medio'=>'Aviso señuelo']+$t],false);
expectFa($p['facade']===['Manga'=>[1,1]]);
$task=['facadeCounts'=>['cotizaciones'=>2,'visitas'=>0,'inmuebles_cotizados'=>3],
    'resultado_busqueda'=>['estado'=>'postergada','recuperable'=>false],
    'estado'=>['grupo'=>'postergada'],'responsable'=>['id_empleado'=>8,'nombre'=>'Prueba']]+$t;
$check=MarketDemandProfile::profile([$task,$task],false)['facadeJourney']['_review'];
expectFa(count($check)===1&&$check[0]['later']&&$check[0]['q']&&!$check[0]['none']);
expectFa($check[0]['action']==='No contactar'&&$check[0]['staff']===8);
$task['facadeCounts']['visitas']=1;
$check=MarketDemandProfile::profile([$task],false)['facadeJourney']['_review'];
expectFa($check[0]['later']&&!$check[0]['q']);
echo "OK fachadas\n";
