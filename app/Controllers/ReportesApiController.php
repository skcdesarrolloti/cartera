<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\ReportesApiRepository;
use App\Services\ReportesApi;

/**
 * API de cartera para Reportes gerenciales: public/api/reportes/index.php?ruta=...
 *
 * Reportes la usa para Compensación y su informe financiero en lugar de conectarse
 * a esta base de datos (CarteraApi.php en reportes). Solo lectura.
 *
 * Clave compartida: cabecera X-Reportes-Clave. Aquí se configura en db.md
 * (reportes_clave = ...) o en la variable CARTERA_API_CLAVE; en reportes, en config.php
 * como CARTERA_API_CLAVE. Sin clave configurada la API responde 503 y reportes sigue
 * leyendo la base de datos como antes.
 *
 * RUTAS es el contrato: reportes guarda la lista de las que usa (CarteraApi::RUTAS)
 * y su prueba falla si alguna desaparece de aquí. Al cambiar una ruta o sus
 * parámetros, subir VERSION y anotarlo en CAMBIOS.
 */
final class ReportesApiController
{
    public const VERSION='1.0.0';
    public const CAMBIOS=[
        ['version'=>'1.0.0','fecha'=>'2026-12-18','resumen'=>'Primera versión: indicadores de compensación y resumen financiero, antes leídos directo de la base de datos.'],
    ];
    public const RUTAS=[
        'catalogo'=>['descripcion'=>'Esta documentación: versión, huella, rutas y las rutas de reportes que usa cartera. No pide clave.','parametros'=>[]],
        'compensacion/indicadores'=>['descripcion'=>'Presupuesto y resultado del mes por indicador (última versión de cada indicador por área y funcionario), por área y de todas las áreas. Lo usa compensacion/servicios-arrendatario-indicadores.',
            'parametros'=>['anio'=>'Año (obligatorio)','mes'=>'Mes 1-12 (obligatorio)']],
        'financiero/resumen'=>['descripcion'=>'Créditos a propietarios (área 3) y presupuesto/resultado de cuentas auxiliares del área 1, del año y el anterior. Lo usa reportes/financiero.',
            'parametros'=>['anio'=>'Año (obligatorio)','cuentas'=>'Cuentas auxiliares separadas por coma, solo dígitos (máximo 5)']],
    ];

    public function __construct(private Request $request,private ?\Closure $repository=null){}

    public static function huella():string
    {
        $forma=[];foreach(self::RUTAS as $ruta=>$r)$forma[$ruta]=array_keys($r['parametros']);
        ksort($forma);
        return substr(hash('sha256',json_encode($forma)),0,12);
    }

    /** Clave compartida: variable CARTERA_API_CLAVE o reportes_clave en db.md. */
    public static function key(?string $dbMd=null):string
    {
        $env=getenv('CARTERA_API_CLAVE');
        if(is_string($env)&&trim($env)!=='')return trim($env);
        $file=$dbMd??dirname(__DIR__,2).'/db.md';
        if(!is_file($file))return '';
        foreach(preg_split('/\R/',(string)file_get_contents($file)) as $line){
            if(preg_match('/^\s*reportes_clave\s*=\s*(.*?)\s*$/i',$line,$m))return $m[1];
        }
        return '';
    }

    public function handle():void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        [$status,$body]=$this->respond((string)$this->request->query('ruta',''),$this->request->method(),(string)($_SERVER['HTTP_X_REPORTES_CLAVE']??''),self::key());
        http_response_code($status);
        echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** @return array{0:int,1:array} */
    public function respond(string $route,string $method,string $given,string $key):array
    {
        if(!isset(self::RUTAS[$route]))return [404,['ok'=>false,'message'=>'Ruta no encontrada. Consulta ?ruta=catalogo.']];
        if($method!=='GET')return [405,['ok'=>false,'message'=>'Solo GET.']];
        if($route==='catalogo')return [200,['ok'=>true,'nombre'=>'API de cartera para reportes','version'=>self::VERSION,'huella'=>self::huella(),
            'autenticacion'=>'Cabecera X-Reportes-Clave con la clave compartida.','rutas'=>self::RUTAS,'cambios'=>self::CAMBIOS,
            'consume_de_reportes'=>['url'=>ReportesApi::URL,'documentacion'=>ReportesApi::DOCS,'rutas'=>ReportesApi::RUTAS]]];
        if(strlen($key)<24)return [503,['ok'=>false,'message'=>'La API de cartera para reportes no tiene clave configurada.']];
        if(!hash_equals($key,$given))return [401,['ok'=>false,'message'=>'Clave inválida.']];
        $year=(int)$this->request->query('anio',0);
        if($year<2000||$year>2199)return [422,['ok'=>false,'message'=>'anio inválido.']];
        try{
            $repo=$this->repository?($this->repository)():new ReportesApiRepository(Database::connection());
            if($route==='compensacion/indicadores'){
                $month=(int)$this->request->query('mes',0);
                if($month<1||$month>12)return [422,['ok'=>false,'message'=>'mes inválido (1-12).']];
                $areas=[];
                foreach($repo->indicatorAreas($year,$month) as $area)$areas[]=['area_id'=>$area,'filas'=>$repo->indicatorRows($year,$month,$area)];
                return [200,['ok'=>true,'anio'=>$year,'mes'=>$month,'tabla'=>'finanzas_otros_indicadores_mensual',
                    'por_area'=>$areas,'todas'=>$repo->indicatorRows($year,$month,null)]];
            }
            $codes=array_values(array_unique(array_filter(array_map('trim',explode(',',(string)$this->request->query('cuentas',''))))));
            if(!$codes||count($codes)>5)return [422,['ok'=>false,'message'=>'cuentas: de 1 a 5 cuentas separadas por coma.']];
            $accounts=[];
            foreach($codes as $code){
                if(!ctype_digit($code)||strlen($code)>12)return [422,['ok'=>false,'message'=>'Cada cuenta debe tener solo dígitos.']];
                $accounts[$code]=$repo->account($year,$code);
            }
            return [200,['ok'=>true,'anio'=>$year,'creditos'=>$repo->credits($year),
                'creditos_actualizado'=>$repo->updatedAt('finanzas_otros_indicadores_mensual'),
                'cuentas'=>$accounts,'cuentas_actualizado'=>$repo->updatedAt('cuentas_proyeccion_mensual')]];
        }catch(\Throwable $e){
            error_log('[ReportesApi] '.$e->getMessage());
            return [500,['ok'=>false,'message'=>'No se pudo consultar la base de datos de cartera.']];
        }
    }
}
