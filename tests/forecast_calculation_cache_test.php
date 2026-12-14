<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\ForecastCalculationCache as C;
$n=0;$check=static function($ok,$message)use(&$n){$n++;if(!$ok)throw new RuntimeException($message);};
$dir=sys_get_temp_dir().'/cartera-forecast-test-'.bin2hex(random_bytes(8));$cache=new C($dir);$key=hash('sha256','input-a');$calls=0;
$first=$cache->remember($key,static function()use(&$calls){$calls++;return ['annual'=>49.,'zero'=>0.,'monthly'=>[1=>2.25]];});
$second=(new C($dir))->remember($key,static function(){throw new RuntimeException('No debe recalcular');});$check($first===$second&&$calls===1,'Reutiliza resultado entre instancias, conservando tipos y centavos');
$next=hash('sha256','input-b');$check($cache->remember($next,static fn()=>['annual'=>71.])['annual']===71.,'Datos distintos usan clave distinta');
$busy=hash('sha256','input-busy');$lock=fopen($dir.'/'.$busy.'.json.lock','c');flock($lock,LOCK_EX);$start=microtime(true);try{$cache->remember($busy,static fn()=>[],true);$check(false,'Debe evitar cálculo concurrente');}catch(RuntimeException){$check(microtime(true)-$start<1,'Otro cálculo en curso no bloquea la solicitud');}finally{flock($lock,LOCK_UN);fclose($lock);}
try{$cache->get('../invalid');$check(false,'Debe validar clave');}catch(InvalidArgumentException){$check(true,'No acepta rutas fuera del directorio privado');}
file_put_contents($dir.'/'.$key.'.json','incompleto');$check($cache->get($key)===null,'Ignora resultado incompleto');$check($cache->remember($key,static fn()=>['annual'=>44.])['annual']===44.,'Recupera resultado incompleto sin alterar fuentes');
foreach([$key,$next,$busy]as$k)foreach(['.json','.json.lock']as$ext)if(is_file($dir.'/'.$k.$ext))unlink($dir.'/'.$k.$ext);rmdir($dir);
echo "OK: $n comprobaciones de caché privada, concurrencia e invalidación.\n";
