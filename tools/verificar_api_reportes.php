<?php
declare(strict_types=1);
// php tools/verificar_api_reportes.php
// Consulta la API publicada de Reportes gerenciales (api/version y api/catalogo) y revisa que
// cada ruta de ReportesApi::RUTAS exista con su método. Solo lectura; no escribe nada.
// Si falla, la API cambió: revisa su documentación (ReportesApi::DOCS) y ajusta cartera.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\ReportesApi;
use App\Controllers\ReportesApiController;

$get=static function(string $route):?array{
    $ch=curl_init(ReportesApi::URL.'?route='.$route);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>6,CURLOPT_TIMEOUT=>40,CURLOPT_HTTPHEADER=>ReportesApi::headers()]);
    $raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
    $r=is_string($raw)?json_decode($raw,true):null;
    return $status===200&&is_array($r)?$r:null;
};

echo 'API de reportes: '.ReportesApi::URL."\n";
$version=$get('api/version');
if(!$version){
    echo "La API de reportes todavía no publica api/version: falta subir su backend con ApiCatalogo.php.\n";
    exit(2);
}
echo "Versión {$version['version']} · huella {$version['huella']} · {$version['total_rutas']} rutas".($version['al_dia']?'':' · CON CAMBIOS SIN REGISTRAR')."\n";
$catalog=$get('api/catalogo');
if(!$catalog){echo "No se pudo leer api/catalogo.\n";exit(2);}
$routes=[];foreach($catalog['rutas'] as $r)$routes[$r['ruta']]=$r;
$bad=0;
foreach(ReportesApi::RUTAS as $route=>$method){
    $r=$routes[$route]??null;
    if(!$r){echo "  FALTA  $method $route: ya no existe en reportes.\n";$bad++;continue;}
    if(!in_array($method,$r['metodos'],true)){echo "  MÉTODO $route: cartera usa $method y reportes acepta ".implode('/',$r['metodos']).".\n";$bad++;continue;}
    if(!in_array('cartera',$r['usada_por'],true))echo "  aviso  $route: reportes no la tiene marcada como usada por cartera (ApiCatalogo::CONSUMIDORES).\n";
    echo "  ok     $method $route\n";
}
$theirs=[];foreach($routes as $route=>$r)if(in_array('cartera',$r['usada_por'],true))$theirs[]=$route;
foreach(array_diff($theirs,array_keys(ReportesApi::RUTAS)) as $route)echo "  aviso  reportes cree que cartera usa $route, pero no está en ReportesApi::RUTAS.\n";
$cartera=$catalog['cartera']??null;
if(is_array($cartera)){
    foreach(array_keys($cartera['rutas']??[]) as $route)if(!isset(ReportesApiController::RUTAS[$route])){echo "  FALTA  reportes usa la ruta de cartera $route y no existe aquí.\n";$bad++;}
    echo 'Reportes llama a cartera en '.($cartera['url']??'—').($cartera['configurada']??false?' con clave configurada.':' sin clave: sigue leyendo la base de datos de cartera.')."\n";
}
echo 'API de cartera para reportes: v'.ReportesApiController::VERSION.' · huella '.ReportesApiController::huella()."\n";
echo $bad?"$bad problemas. Documentación: ".ReportesApi::DOCS."\n":"Contrato al día.\n";
exit($bad?1:0);
