<?php
require __DIR__.'/../app/autoload.php';
use App\Services\MarketQuality21 as Q;
use App\Services\MarketDemandProfile as Profile;
function verify21($ok){if(!$ok)throw new RuntimeException('Error en línea '.debug_backtrace()[0]['line']);}
$base=['tipo_inmueble'=>'Casa','destinacion'=>'Vivienda','barrios_pedidos'=>['Centro','Manga'],'canon_tope'=>2000000,
'canon_incluye_administracion'=>false,'fecha_mudanza'=>'2027-02-02','flexibilidad_presupuesto'=>'fijo',
'confirmacion'=>['campos'=>['habitaciones'=>['estado'=>'obligatorio'],'banos'=>['estado'=>'deseable']]],'area_m2'=>80,'estratos_aceptados'=>[4],'habitaciones'=>2,'banos'=>1];
$row=['creada'=>'2027-01-15','id_busqueda'=>'a','demanda'=>$base];
$r=Profile::profile([$row,$row],false);
verify21($r['quality21']['total']===1&&$r['quality21']['pct']==100);
$x=$r['crosses'][0];
verify21(!array_diff_key(Q::DIMENSIONS,$x)&&$x['canon_incluye_administracion'][0]==='Sin administración'&&str_contains($x['prioridad_requisitos'][0],'Habitaciones'));
$other=$row;$other['id_busqueda']='b';$other['demanda']['fecha_mudanza']='2027-02-30';
verify21(Profile::profile([$row,$other],false)['quality21']['pct']==50);
unset($row['demanda']['flexibilidad_presupuesto']);
verify21(Profile::profile([$row],false)['quality21']['pct']===null);
$row['demanda']=['tipo_inmueble'=>'Local','forma_pago'=>'crédito','precio_compra_maximo'=>90000000,'finalidad_compra'=>'Inversión']+$base;
verify21(isset(Profile::profile([$row],true)['quality21']['pending']['sector_economico']));
$row['demanda']['sector_economico']=['nombre'=>'Salud'];
$r=Profile::profile([$row],true);
verify21($r['quality21']['complete']===1&&$r['crosses'][0]['fecha_mudanza'][0]==='No aplica');
foreach([84=>'Bajo mínimo',85=>'Mínimo',95=>'Objetivo',100=>'Superior'] as $n=>$level)
    verify21(Q::result(['total'=>100,'complete'=>$n])['level']===$level);
echo "Calidad 2.1 OK\n";
