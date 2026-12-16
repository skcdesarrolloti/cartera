<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,DashboardBudgetSyncRepository};
use App\Services\{FinancialAreaScopeService,DashboardBudgetSyncService};
final class DashboardBudgetSyncController
{
    public const PATH='/finanzas/presupuesto-gestion/actualizar-dashboards';
    public function __construct(private Request $request){}
    public function handle():void
    {
        header('Cache-Control: no-store');$db=Database::connection();$area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());$year=2027;$repo=new DashboardBudgetSyncRepository($db);$repo->install();$service=new DashboardBudgetSyncService($db);$_SESSION['dashboard_sync_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['dashboard_sync_csrf'];$error='';$message='';$json=str_contains((string)$this->request->server('HTTP_ACCEPT',''),'application/json');
        try{
            if($this->request->method()==='POST'){
                if(!is_string($this->request->post('csrf'))||!hash_equals($csrf,$this->request->post('csrf')))throw new \InvalidArgumentException('La sesión venció. Actualiza antes de continuar.');FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                if((string)$this->request->post('year')!=='2027')throw new \InvalidArgumentException('Período no habilitado.');$action=$this->request->post('action');
                if($action==='settings'){
                    $raw=$this->request->post('bindings',[]);if(!is_array($raw)||count($raw)>100)throw new \InvalidArgumentException('Vinculaciones inválidas.');$known=[];foreach($service->plan($area,$year)['groups']as$g)foreach($g['streams']as$s)$known[$s['key']]=true;$bindings=[];
                    foreach($raw as$key=>$r){if(!isset($known[$key])||!is_array($r))throw new \InvalidArgumentException('Fuente de vinculación desconocida.');foreach(['employee','area','type']as$k){$v=trim((string)($r[$k]??''));if($v!==''&&(!ctype_digit($v)||(int)$v<1||strlen($v)>12))throw new \InvalidArgumentException('Usa identificadores válidos del dashboard.');$bindings[$key][$k]=$v;}}
                    $repo->saveConfig($area,$year,['auto'=>$this->request->post('auto')==='1','bindings'=>$bindings],(string)$this->request->post('config_version'));$message='Vinculaciones guardadas. No se publicaron metas al guardar esta configuración.';
                }elseif($action==='start'){$id=$service->start($area,$year,(string)$this->request->post('destination'),(string)$this->request->post('source_hash'));$run=$repo->find($area,$year,$id);}
                elseif($action==='step'){$id=(int)$this->request->post('run_id');if(session_status()===PHP_SESSION_ACTIVE)session_write_close();$run=$service->step($area,$year,$id);}
                else throw new \InvalidArgumentException('Acción inválida.');
                if($json){header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>true,'run'=>$run??null],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);return;}
            }
        }catch(\Throwable $e){$error=$e instanceof \mysqli_sql_exception?'No se pudo conservar el estado de actualización. No se informó éxito.':$e->getMessage();if($json){http_response_code(422);header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>false,'error'=>$error],JSON_UNESCAPED_UNICODE);return;}}
        try{$plan=$service->plan($area,$year);}catch(\Throwable $e){$plan=['settings'=>$repo->config($area,$year),'groups'=>[],'catalog'=>['areas'=>[],'types'=>[]]];$error=$error?:$e->getMessage();}
        $runs=$repo->recent($area,$year);$selectedRun=$repo->find($area,$year,max(0,(int)$this->request->query('run',0)));require dirname(__DIR__).'/Views/finanzas/dashboard_budget_sync.php';
    }
}
