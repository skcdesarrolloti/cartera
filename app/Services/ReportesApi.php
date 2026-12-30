<?php
declare(strict_types=1);
namespace App\Services;

/**
 * Único transporte hacia la API de Reportes gerenciales, de servidor a servidor y con origen fijo.
 *
 * RUTAS es el contrato: toda ruta que cartera consulte debe estar aquí con su método.
 * Reportes tiene la misma lista (ApiCatalogo::CONSUMIDORES['cartera']) y su prueba
 * tests/ApiCatalogoTest.php falla si una de estas rutas desaparece o cambia de método.
 * Documentación viva de la API: URL?route=api/docs · versión: URL?route=api/version.
 * Revisión desde cartera: php tools/verificar_api_reportes.php
 */
final class ReportesApi
{
    public const URL='https://sucasainmobiliaria.com.co/reportesgerenciales/index.php';
    public const DOCS=self::URL.'?route=api/docs';
    public const RUTAS=[
        'reportes/tickets/control-cierres'=>'GET',
        'reportes/negocios/recaudos'=>'GET',
        'reportes/negocios/recaudos/registrar'=>'POST',
        'barrios/poligonos'=>'GET',
        'reportes/negocios/cerrados'=>'GET',
        'reportes/oferta/promocion'=>'GET',
        'reportes/demanda/caracterizacion'=>'GET',
        'reportes/demanda/oferta'=>'GET',
        'reportes/mercadeo/origenes'=>'GET',
        'presupuestos/metas-aprobadas'=>'GET',
        'reportes/mercadeo/oportunidades'=>'GET',
        'reportes/portales/cupos'=>'GET',
        'reportes/portales/origen'=>'GET',
        'reportes/portales/visitas'=>'GET',
        'reportes/portales/resultados'=>'GET',
        'reportes/portales/lectura'=>'GET',
        'reportes/portales/conciliacion'=>'GET',
        'reportes/portales/anuncios'=>'GET',
        'compensacion/informe-anual'=>'GET',
        'compensacion/aux-servicios-escalas'=>'GET',
        'compensacion/variables'=>'GET',
        'reportes/precaptaciones/conversion'=>'GET',
        'presupuestos/list'=>'GET',
        'presupuestos/create'=>'POST',
        'areas/list'=>'GET',
        'tipos/list'=>'GET',
        'funcionarios/list'=>'GET',
        'funcionarios/globales'=>'GET',
        'historial'=>'GET',
        'funcionarios/others-apps/login'=>'POST',
        'ejecucion/mensual'=>'GET',
        'reportes/estudios-aseguradoras'=>'GET',
        'reportes/contratos/desocupaciones'=>'GET',
        'reportes/oferta'=>'GET',
        'reportes/avisos-en-fachada/rendimiento'=>'GET',
        'reportes/avisos-en-fachada/listar'=>'GET',
        'reportes/oferta/cobertura'=>'GET',
        'barrios/listar'=>'GET',
        'reportes/captaciones'=>'GET',
        'reportes/captaciones/eventos'=>'GET',
        'reportes/tickets/conversion'=>'GET',
        'reportes/tickets/conversion/detalle'=>'GET',
        'reportes/tickets/conversion/eventos'=>'GET',
        'reportes/tickets/conversion/tiempos'=>'GET',
        'reportes/tickets/calidad'=>'GET',
        'reportes/tickets'=>'GET',
        'reportes/club-pph'=>'GET',
        'llamadas/estadisticas'=>'GET',
        'reportes/cotizaciones'=>'GET',
        'reportes/colocaciones/indicadores'=>'GET',
        'reportes/financiero'=>'GET',
    ];

    /** Dónde usa cartera cada ruta (para la página de documentación). */
    public const USOS=[
        'reportes/tickets/control-cierres'=>'2.3 · Cierres y retomas',
        'reportes/negocios/recaudos'=>'2.3.3 · Negocios recuperados por conciliar',
        'reportes/negocios/recaudos/registrar'=>'2.3.3 · Entrega de cobros conciliados, con confirmación',
        'reportes/portales/visitas'=>'Mercado y publicidad · visitas por portal',
        'barrios/poligonos'=>'2.4.1 · Mapa oficial',
        'reportes/negocios/cerrados'=>'2.4.2 · Valor contratado',
        'reportes/oferta/promocion'=>'Propietarios · Renovaciones',
        'reportes/demanda/caracterizacion'=>'2.1 · Ficha de demanda',
        'reportes/demanda/oferta'=>'2.2 · Oferta y seguimiento',
        'reportes/mercadeo/origenes'=>'1.1 · Orígenes',
        'presupuestos/metas-aprobadas'=>'1.1 · Metas aprobadas',
        'reportes/mercadeo/oportunidades'=>'Objetivos de Mercadeo 1.1 · cohortes de propietarios y conversión por canal',
        'reportes/portales/cupos'=>'Mercado y publicidad y 1.1 · contratos y cupos',
        'reportes/portales/origen'=>'Mercado y publicidad · primer canal por operación',
        'reportes/portales/resultados'=>'Mercado y publicidad · archivos de portales',
        'reportes/portales/lectura'=>'Mercado y publicidad · lectura diaria',
        'reportes/portales/conciliacion'=>'Mercado y publicidad · inventario por operación',
        'reportes/portales/anuncios'=>'Mercado y publicidad · anuncios y errores',
        'compensacion/informe-anual'=>'Indicadores mensuales guardados de Arriendos',
        'compensacion/aux-servicios-escalas'=>'3.3.3.6 · Escalas del auxiliar de servicios',
        'compensacion/variables'=>'Referencias del cargo de consultor',
        'reportes/precaptaciones/conversion'=>'Conversión por consultor de origen',
        'presupuestos/list'=>'Informe de asesores (metas), vista semanal (conciliación) y Actualizar dashboards',
        'presupuestos/create'=>'Actualizar dashboards: publica las metas aprobadas de 2027',
        'areas/list'=>'Actualizar dashboards: vincular áreas',
        'tipos/list'=>'Actualizar dashboards: vincular indicadores',
        'funcionarios/list'=>'Actualizar dashboards: vincular responsables',
        'funcionarios/globales'=>'Mercadeo · grupo de Promoción',
        'historial'=>'Mercadeo · corte de avisos y tickets',
        'funcionarios/others-apps/login'=>'Inicio de sesión de cartera',
        'ejecucion/mensual'=>'Asesores (semanal y mensual) y Objetivos estratégicos',
        'reportes/estudios-aseguradoras'=>'Asesores: semanal y evaluación mensual',
        'reportes/contratos/desocupaciones'=>'Asesores: evaluación mensual',
        'reportes/oferta'=>'Oferta publicada por modalidad y tipo',
        'reportes/avisos-en-fachada/rendimiento'=>'3.3.1 · Rendimiento de avisos para Gerencia',
        'reportes/avisos-en-fachada/listar'=>'Promoción · avisos en fachada',
        'reportes/oferta/cobertura'=>'Barrios · publicaciones históricas y contratos al corte',
        'barrios/listar'=>'Barrios · directorio de zonas',
        'reportes/captaciones'=>'Asesores: evaluación mensual',
        'reportes/captaciones/eventos'=>'Mercadeo · conciliación por inmueble y ciclo',
        'reportes/tickets/conversion'=>'Evaluación mensual e Inteligencia de demanda',
        'reportes/tickets/conversion/detalle'=>'Inteligencia de demanda · búsquedas y cierres',
        'reportes/tickets/conversion/eventos'=>'Inteligencia de demanda · historial por tarea',
        'reportes/tickets/conversion/tiempos'=>'Inteligencia de demanda · atención en horas hábiles',
        'reportes/tickets/calidad'=>'Calidad del servicio · encuestas y conciliación',
        'reportes/tickets'=>'Inteligencia de demanda · tipo de inmueble en desistimientos',
        'reportes/club-pph'=>'Red de relaciones · afiliaciones',
        'llamadas/estadisticas'=>'Inteligencia de demanda · llamadas de arriendo',
        'reportes/cotizaciones'=>'Inteligencia de demanda · cotizaciones de arriendo y tareas únicas',
        'reportes/colocaciones/indicadores'=>'Asesores: evaluación mensual y comparativo',
        'reportes/financiero'=>'Objetivos estratégicos: créditos a propietarios',
    ];

    /**
     * Documentación publicada de reportes (api/version y api/catalogo), guardada 5 minutos.
     * Devuelve null si reportes aún no la publica o no responde.
     */
    public static function documentation(bool $refresh=false):?array
    {
        $dir=sys_get_temp_dir().'/skc-reportes-docs-'.substr(hash('sha256',dirname(__DIR__,2)),0,12);
        $file=$dir.'/catalogo.json';
        if(!$refresh&&is_file($file)&&filemtime($file)>time()-300){$c=json_decode((string)file_get_contents($file),true);if(is_array($c))return $c;}
        $ch=self::handle(self::URL.'?route=api/catalogo',self::headers(),6,40);
        $raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
        $r=is_string($raw)?json_decode($raw,true):null;
        if($status!==200||!is_array($r)||($r['success']??null)!==true||!is_array($r['rutas']??null))return null;
        $r['consultado']=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d H:i');
        if(!is_dir($dir))@mkdir($dir,0700,true);
        if(is_dir($dir))@file_put_contents($file,json_encode($r,JSON_UNESCAPED_UNICODE),LOCK_EX);
        return $r;
    }

    /** Compara RUTAS con la documentación publicada: [ruta=>['estado'=>ok|falta|metodo, 'doc'=>entrada o null]]. */
    public static function check(array $documentation):array
    {
        $routes=[];foreach($documentation['rutas']??[] as $r)$routes[$r['ruta']]=$r;
        $out=[];
        foreach(self::RUTAS as $route=>$method){
            $doc=$routes[$route]??null;
            $out[$route]=['estado'=>!$doc?'falta':(in_array($method,$doc['metodos']??[],true)?'ok':'metodo'),'doc'=>$doc];
        }
        return $out;
    }

    /** Token de cartera para la API de reportes: reportes_token en db.md o la variable CARTERA_REPORTES_TOKEN. */
    public static function token(?string $dbMd=null):string
    {
        return \App\Support\PrivateSetting::get('reportes_token','CARTERA_REPORTES_TOKEN',$dbMd);
    }

    public static function headers():array
    {
        $headers=['Accept: application/json'];
        $token=self::token();
        if($token!=='')array_push($headers,'X-Reportes-Token: '.$token,'X-Reportes-Cliente: cartera');
        return $headers;
    }

    /** URL de consulta. En POST los datos van en el cuerpo, no en la URL. */
    public static function url(string $route,array $data=[],bool $write=false):string
    {
        $method=self::RUTAS[$route]??null;
        if($method===null)throw new \InvalidArgumentException("Ruta de reportes no registrada en ReportesApi::RUTAS: $route");
        if(($method==='POST')!==$write)throw new \InvalidArgumentException("La ruta $route se usa con $method.");
        return self::URL.'?'.http_build_query(['route'=>$route]+($write?[]:$data));
    }

    /** Éxito según las convenciones de reportes: success=true, o error=false en rutas antiguas. */
    public static function valid(mixed $r):bool
    {
        return is_array($r)&&(($r['success']??null)===true||(array_key_exists('error',$r)&&$r['error']===false));
    }

    private static function handle(string $url,array $headers,int $connect,int $timeout)
    {
        $ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>$connect,CURLOPT_TIMEOUT=>$timeout,
            CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>$headers,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        return $ch;
    }

    /** Una consulta. Devuelve [cuerpo|false, código HTTP]; quien llama valida y decide el mensaje. */
    public static function send(string $route,array $data=[],bool $write=false,int $connect=6,int $timeout=18):array
    {
        if(!$write && ReportReadSteps::active()){
            return self::many([['route'=>$route]+$data],$connect,$timeout)[0]??[false,0];
        }
        $ch=self::handle(self::url($route,$data,$write),self::headers(),$connect,$timeout);
        if($write)curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($data)]);
        $raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        return [$raw,$status];
    }

    /** Escritura con cuerpo JSON: conserva números y listas vacías, que un formulario pierde. */
    public static function sendJson(string $route,array $data,int $connect=6,int $timeout=30):array
    {
        $ch=self::handle(self::url($route,[],true),[...self::headers(),'Content-Type: application/json'],$connect,$timeout);
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
        $raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        return [$raw,$status];
    }

    /**
     * Varias consultas GET en paralelo: [clave=>['route'=>..., parámetros...]].
     * Devuelve [clave=>[cuerpo|null, código HTTP]] para las que respondieron sin error de red.
     */
    public static function many(array $queries,int $connect=4,int $timeout=20):array
    {
        if(ReportReadSteps::active()){
            return ReportReadSteps::batch($queries,static fn()=>self::parallel($queries,$connect,min(30,$timeout)));
        }
        return self::parallel($queries,$connect,$timeout);
    }

    private static function parallel(array $queries,int $connect,int $timeout):array
    {
        $multi=curl_multi_init();$handles=[];$out=[];
        try{
            foreach($queries as $key=>$q){
                $route=(string)($q['route']??'');unset($q['route']);
                $c=self::handle(self::url($route,$q),self::headers(),$connect,$timeout);
                $handles[$key]=$c;curl_multi_add_handle($multi,$c);
            }
            do{
                $status=curl_multi_exec($multi,$active);
                if($active&&curl_multi_select($multi,1)===-1)usleep(10000);
            }while($active&&$status===CURLM_OK);
            foreach($handles as $key=>$c){
                if(curl_errno($c))continue;
                $out[$key]=[(string)curl_multi_getcontent($c),(int)curl_getinfo($c,CURLINFO_HTTP_CODE)];
            }
        }finally{
            foreach($handles as $c)curl_multi_remove_handle($multi,$c);
            curl_multi_close($multi);
        }
        return $out;
    }
}
