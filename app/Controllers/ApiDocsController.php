<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Services\{BusinessMetricsApiService,BusinessMetricsCredentialStore,ReportesApi};

/**
 * Integraciones › Documentación de APIs. Solo lectura y con la sesión de cartera.
 * Muestra las tres conexiones de cartera: la API de Reportes que consulta, la API propia
 * que consulta Reportes y la API de Métricas del panel inmobiliario. Nunca muestra claves.
 */
final class ApiDocsController
{
    public const PATH='/finanzas/integraciones/apis';
    public function __construct(private Request $request){}

    public function handle():void
    {
        header('Cache-Control: private, no-store');
        Database::connection(); // exige la sesión de cartera (redirige al login si no hay)
        if(empty($_SESSION['cartera_auth']['ok'])&&!$this->authBypass()){http_response_code(403);echo 'Inicia sesión en Gestión Financiera.';return;}
        $refresh=$this->request->query('actualizar')==='1';
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        $reportes=ReportesApi::documentation($refresh);
        $check=$reportes?ReportesApi::check($reportes):[];
        $carteraKey=strlen(ReportesApiController::key())>=24;
        $reportesToken=strlen(ReportesApi::token())>=32;
        try{$metricsToken=(new BusinessMetricsCredentialStore())->token()!==null;}catch(\Throwable){$metricsToken=false;}
        $scheme=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http';
        $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($base==='.')$base='';
        $carteraUrl=$scheme.'://'.($_SERVER['HTTP_HOST']??'localhost').$base.'/api/reportes/index.php';
        $url=$base.self::PATH;
        require dirname(__DIR__).'/Views/finanzas/api_docs.php';
    }

    private function authBypass():bool
    {
        return function_exists('carteraIsAuthBypass')&&carteraIsAuthBypass();
    }
}
