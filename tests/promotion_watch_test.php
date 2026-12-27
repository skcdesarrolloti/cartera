<?php
require __DIR__.'/../app/autoload.php';
use App\Services\PromotionWatch as W;
use App\Repositories\PromotionBoard as B;
function check($ok){if(!$ok)throw new Exception('Fallo en '.debug_backtrace()[0]['line']);}
$today='2027-04-01';
$p=W::rules();
$u=['ref'=>'a','tipo'=>'Casa','barrio'=>'Manga','modalidad'=>'mixta','situacion_al_corte'=>'disponible',
    'fecha_validacion'=>'2027-01-01','intervalos'=>[['inicio'=>'2027-01-01','vigente'=>true]],
    'promocion'=>['codigo'=>'101','vence_revision'=>'2027-04-01','desde'=>'2027-01-02','hasta'=>$today,'portales'=>['Web','Web'],'toques'=>3,'estudios'=>0]];
$t=[];
foreach(range(1,10) as $id)$t[]=['id_busqueda'=>$id,'creada'=>'2027-03-30','demanda'=>['anuncios_relacionados'=>[['ref'=>'a','relacion'=>'consultado']]]];
$t[]=$t[0];
$fast=['codigo_inmueble'=>'102','ref'=>'b','modalidad'=>'arriendo','intervalos'=>[['inicio'=>'2027-03-01','fin'=>'2027-03-30','motivo_fin'=>'Arrendado']]];
$x=W::build($today,$p,[$u,$u,$fast],['arriendo'=>$t]);
check($x['duplicates']===1);
$z=W::build($today,$p,[$u,['tipo'=>'Otro']+$u,$fast],[]);
check(isset($z['conflicts']['a'],$z['cases']['b'])&&!isset($z['cases']['a']));
check(count($x['cases'])===2);
$a=$x['cases']['a'];
check(isset($a['actions']['due'],$a['actions']['manyarriendo'],$a['actions']['higharriendo'],$a['actions']['quietventa'],$a['actions']['plan']));
check(str_contains($a['draft'],'10 búsquedas')&&str_contains($a['draft'],'1 portal confirmado')&&str_contains($a['draft'],'seguimiento 3'));
check(isset($x['cases']['b']['actions']['fast'])&&!$x['cases']['b']['draft']);
$board=B::merge(['cases'=>[],'rules'=>$p],$x,$today);
$k=array_key_first($board['cases']);
$board['cases'][$k]['handled']=$today;
$board=B::merge($board,$x,$today);
check(count($board['cases'])===2&&B::kpi($board['cases'],2027,4)['En plazo']===[1,2]);
check(B::kpi($board['cases'],2027,3)['Gestionadas']===[0,0]);
unset($u['promocion']);
$u['intervalos'][0]['inicio']='2027-01-31';
$y=W::build($today,$p,[$u],[]);
$pending=B::merge(['cases'=>[],'rules'=>$p],$y,$today);
check(!$pending['cases']&&count($pending['waiting'])===1);
check($y['estimated']===1&&isset($y['cases']['a']['actions']['price']));
check(!isset($y['cases']['a']['actions']['due']));
try{W::rules(['window'=>91]);throw new Exception('Umbral inválido');}catch(InvalidArgumentException){}
$sample=['leads'=>0,'cotizaciones'=>0,'visitas'=>0,'calidad'=>array_fill_keys(['leads','cotizaciones','visitas'],['estado'=>'completo'])];
check(W::preventive([],18,$p,'venta')===['exposure'=>true]);
check(W::preventive($sample,15,$p,'mixta')===['exposure'=>true]);
check(isset(W::preventive(['leads'=>1]+$sample,3,$p,'venta')['interest']));
check(isset(W::preventive(['cotizaciones'=>5]+$sample,3,$p,'venta')['quotes']));
check(!W::preventive(['visitas'=>1,'portales'=>['web']]+$sample,40,$p,'venta'));
$u['modalidad']='venta';
$u['promocion']=$sample+['codigo'=>'101','desde'=>'2027-01-31','hasta'=>$today];
$scan=W::build($today,$p,[$u],[]);
check(isset($scan['cases']['a']['controls']['silent']));
$withHit=W::build($today,$p,[$u],['venta'=>[['id_busqueda'=>'a','creada'=>$today,'demanda'=>['anuncios_relacionados'=>[['ref'=>'a','relacion'=>'consultado']]]]]]);
check(!isset($withHit['cases']['a']['controls']['silent']));
$board=B::merge(['cases'=>[],'rules'=>$p],$scan,$today);
$board=B::merge($board,$scan,$today);
check(count($board['cases'])===1);
check(W::results322($board['cases'],2027,4,'venta',$today)['silent']===[0,0,1]);
check(W::results322($board['cases'],2027,4,'venta','2027-04-30')['silent']===[0,1,0]);
check(W::results322($board['cases'],2027,4,'arriendo',$today)['silent']===[0,0,0]);
$board['cases'][array_key_first($board['cases'])]['checks322']['silent']['done']=$today;
check(W::results322($board['cases'],2027,0,'venta',$today)['silent']===[1,1,0]);
echo "Control de promoción OK\n";
