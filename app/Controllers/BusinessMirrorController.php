<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Services\{FinancialAreaScopeService,RequestContextService};
use App\Navigation\DashboardSidebarMenuBuilder;

final class BusinessMirrorController
{
    public const PATH='/finanzas/presupuesto-gestion/variables/ingresos/negocios';
    public function __construct(private Request $request) {}
    public function handle(): void
    {
        header('Cache-Control: no-store');
        if(!in_array($this->request->method(),['GET','POST'],true)){http_response_code(405);header('Allow: GET, POST');return;}
        $areas=(new AreaRepository(Database::connection()))->allReadOnly();
        $area=FinancialAreaScopeService::forcedAreaId($areas);
        $year=RequestContextService::resolvePositiveInt($this->request,'anio',(int)date('Y'),2000,2100);
        $budgetYear=RequestContextService::resolvePositiveInt($this->request,'presupuesto_anio',$year+1,2000,2199);
        $profile=RequestContextService::resolveIncomeProfile($this->request);
        $context=['area_id'=>$area,'recaudos_area_id'=>$area,'anio'=>$year,'income_profile'=>$profile,'presupuesto_anio'=>$budgetYear];
        $sidebarSections=(new DashboardSidebarMenuBuilder())->build($year,12,$area,0,'','informe_anio','','','',$profile,$area,$budgetYear);
        $credentials=new \App\Services\BusinessMetricsCredentialStore();
        $_SESSION['business_metrics_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['business_metrics_csrf'];$error='';
        $json=$this->request->query('action')==='data';
        try {
            if($this->request->method()==='POST'){
                $sent=$this->request->post('csrf');if(!is_string($sent)||!hash_equals($csrf,$sent))throw new \InvalidArgumentException('La sesión venció. Actualiza antes de guardar.');
                FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                if($this->request->post('action')!=='save_connection')throw new \InvalidArgumentException('Acción inválida.');
                $token=$this->request->post('api_token');$expected=$this->request->post('expected');
                if(!is_string($token)||!is_string($expected))throw new \InvalidArgumentException('Configuración inválida.');
                $token=\App\Services\BusinessMetricsCredentialStore::validate($token);
                $now=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
                (new \App\Services\BusinessMetricsApiService($token))->report('contratos',(int)$now->format('Y'),(int)$now->format('n'));
                $credentials->save($token,$expected);
                $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($base==='.')$base='';
                header('Location: '.$base.self::PATH.'?'.http_build_query($context+['conexion_guardada'=>1]),true,303);return;
            }
            if($json){
                $raw=$this->request->query('mes','');
                if(!is_scalar($raw)||($raw!==''&&(!ctype_digit((string)$raw)||(int)$raw<1||(int)$raw>12)))throw new \InvalidArgumentException('Mes inválido.');
                $token=$credentials->token();if($token===null)throw new \RuntimeException('Configura primero la conexión API.');
                $data=(new \App\Services\BusinessMetricsApiService($token))->snapshot($year,$raw===''?null:(int)$raw);
                header('Content-Type: application/json; charset=utf-8');echo json_encode(['success'=>true,'data'=>$data],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);return;
            }
            $configured=$credentials->token()!==null;$expected=$credentials->version();
        }catch(\Throwable $exception){
            http_response_code(422);$error=$exception instanceof \InvalidArgumentException||$exception instanceof \RuntimeException?$exception->getMessage():'No se pudo completar la conexión.';
            if($json){header('Content-Type: application/json; charset=utf-8');echo json_encode(['success'=>false,'message'=>$error],JSON_UNESCAPED_UNICODE);return;}
            $configured=false;$expected='';try{$configured=$credentials->token()!==null;$expected=$credentials->version();}catch(\Throwable){}
        }
        require dirname(__DIR__).'/Views/finanzas/negocios_espejo.php';
    }
}
