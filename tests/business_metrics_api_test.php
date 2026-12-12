<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BusinessMetricsApiService as Api,BusinessMetricsCredentialStore as Store};
$checks=0;
$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$fail=static function(callable $call,string $label)use($check){try{$call();}catch(InvalidArgumentException|RuntimeException){$check(true,$label);return;}$check(false,$label);};
$secret=str_repeat('synthetic-test-',4);
$dir=sys_get_temp_dir().'/business-api-test-'.bin2hex(random_bytes(6));
$store=new Store($dir);$check($store->token()===null,'No inventa credencial');$old=$store->version();
try{
 $store->save($secret,$old);$check($store->token()===$secret,'Guarda y vuelve a leer token privado');
 $check((new Store($dir))->version()===$store->version(),'Persiste entre instancias');
 $fail(fn()=>$store->save(str_repeat('b',40),$old),'Impide sobrescribir una configuración más reciente');
 $fail(fn()=>Store::validate("abc\r\nHeader: test"),'Impide inyectar encabezados');
 $seen=[];
 $transport=static function($url,$token)use(&$seen,$secret,$check){
  $check($token===$secret&&!str_contains($url,$secret),'Token separado de URL');$seen[]=$url;parse_str(parse_url($url,PHP_URL_QUERY),$q);
  $d=['reporte'=>$q['reporte'],'periodo'=>['desde'=>'2026-01-01','hasta'=>'2026-12-10']];
  if($q['reporte']==='contratos')$d+=['resumen'=>['balance'=>59],'mensual'=>[],'detalle'=>[]];
  if($q['reporte']==='crecimiento')$d+=['types'=>[],'trend'=>[],'portfolio'=>[]];
  if($q['reporte']==='costo_entrega_recibo')$d+=['resumen'=>[],'mensual'=>[]];
  return [200,json_encode(['success'=>true,'generado'=>'2026-12-10T12:00:00-05:00','data'=>$d])];
 };
 $api=new Api($secret,$transport);$snapshot=$api->snapshot(2026,null);
 $check(count($snapshot['reports'])===3&&!$snapshot['endings_available'],'Tres reportes; no inventa vencimientos');
 $check(is_string($snapshot['queried_at'])&&strtotime($snapshot['queried_at'])!==false,'Fecha confirmada por el servidor al finalizar la consulta');
 $check($snapshot['reports']['contratos']['data']['resumen']['balance']===59,'Conserva saldo oficial');
 $check(!str_contains(json_encode($snapshot),$secret),'Nunca devuelve el token en snapshot');
 $api->report('contratos',2026,11);$check(str_contains(end($seen),'mes=2026-11')&&!str_contains(end($seen),'anio='),'Mes exacto en origen');
 $fail(fn()=>$api->report('arbitrary',2026),'Solo reportes permitidos');
 $fail(fn()=>$api->report('contratos',2026,13),'Valida mes');
 $fail(fn()=>(new Api($secret,static fn()=>[401,'{"success":false}']))->report('contratos',2026),'Rechaza token inválido');
 $fail(fn()=>(new Api($secret,static fn()=>[302,'<html>redirect</html>']))->report('contratos',2026),'No acepta redirecciones');
 $fail(fn()=>(new Api($secret,static fn()=>[200,'{"success":true,"data":{"reporte":"contratos"}}']))->report('contratos',2026),'No acepta reporte incompleto');
 $partial=new Api($secret,static function($url,$token)use($transport){if(str_contains($url,'reporte=crecimiento'))return[503,'{}'];return $transport($url,$token);});
 $result=$partial->snapshot(2026,null);$check(count($result['reports'])===2&&count($result['errors'])===1,'Fallo auxiliar explícito sin perder contratos');
}finally{foreach(glob($dir.'/*')?:[]as$file)unlink($file);if(is_dir($dir))rmdir($dir);}
echo "OK: $checks comprobaciones API y almacenamiento privado.\n";
