<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\StrategicObjectivesService as S;
use App\Services\StrategicObjectivesRemoteApi as R;
$tests=0;$check=static function($ok,$message)use(&$tests){if(!$ok)throw new RuntimeException($message);$tests++;};
$now=new DateTimeImmutable('2026-12-17 12:00:00',new DateTimeZone('America/Bogota'));
$check(S::closedMonth(2026,$now)===11,'Diciembre sigue abierto');$check(S::closedMonth(2027,$now)===0,'2027 no ha comenzado');$check(S::closedMonth(2025,$now)===12,'Año anterior cerrado');
$check(S::summarize([1=>10,2=>null,3=>0],3)===['value'=>null,'known'=>10.0,'count'=>2,'expected'=>3],'Pendiente no es cero; cero explícito sí cuenta');
$check(S::summarize([1=>10,2=>20],2)['value']===30.0,'Flujo se acumula');$check(S::summarize([1=>10,2=>20],2,'last')['value']===20.0,'Stock no se suma');$check(S::summarize([1=>10,2=>null],2,'last')['value']===null,'Stock faltante no se arrastra');$check(S::summarize([],0)['value']===null,'Año futuro pendiente');
$raw=['training'=>['notes'=>'Prueba','2026'=>['budget'=>[1=>'2'],'actual'=>[1=>'0']]],'breach'=>['notes'=>'Mantener fuente','2027'=>['budget'=>[1=>'999']]]];$clean=S::validateManual($raw,2027);
$check($clean['training'][2026]['actual'][1]===0.0,'Cero explícito conservado');$check($clean['training'][2026]['actual'][2]===null,'Vacío conservado');$check(!isset($clean['breach'][2027]),'Cuenta automática no admite sobreescritura');
try{S::validateManual(['training'=>[2027=>['actual'=>[1=>20]]]],2027);$check(false,'Resultado futuro debe rechazarse');}catch(InvalidArgumentException){$tests++;}
$all=S::catalog();$unique=[];foreach(S::groups()as$g)foreach($g['metrics']as$id){$check(isset($all[$id]),'Referencia de catálogo válida');$unique[$id]=true;}$check(count($all)===count($unique),'Todos los objetivos tienen vista y una identidad única');
$sample=['success'=>true,'items'=>[['month'=>1,'meta'=>10,'ejecutado'=>0],['month'=>2,'meta'=>10,'ejecutado'=>3],['month'=>12,'meta'=>10,'ejecutado'=>0]]];$remote=R::normalize($sample,2026);$check($remote['actual'][1]===0.0,'Cero anterior a actividad confirmado');$check($remote['actual'][12]===null,'Diciembre no se convierte a cero');$check(!isset($remote['detalle']),'No se conservan eventos privados');
try{R::normalize(['success'=>true,'items'=>[['month'=>1],['month'=>1]]],2026);$check(false,'Mes duplicado debe bloquearse');}catch(RuntimeException){$tests++;}
$menu=(new App\Navigation\DashboardSidebarMenuBuilder())->build(2026,12,1,0,'','');$titles=array_column($menu,'title');$i=array_search('PLANEACIÓN FINANCIERA',$titles,true);$check($titles[$i+1]==='SEGUIMIENTO DE LOS OBJETIVOS ESTRATÉGICOS','Menú independiente después de planeación');
$check(R::parameters('sales_count',2027)['area']==='Ventas','Las metas de ventas no usan las identidades de arriendos');$check(R::parameters('entries_count',2027)['area']==='Arrendamientos','Identidad de arriendos explícita');$check(R::parameters('capture_sale',2026)['area']==='Ventas','Captación filtra metas y ejecución');$check(R::parameters('sales_count',2027)['tipo']==='Numero de negocios','Nombre canónico del indicador en la API');
echo "$tests verificaciones correctas\n";
