<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;
use App\Infrastructure\Database;
use App\Navigation\DashboardSidebarMenuBuilder;
use App\Repositories\{AreaRepository,StrategicObjectivesRepository};
use App\Services\{FinancialAreaScopeService,StrategicObjectivesService as Objectives,StrategicObjectivesRemoteApi};

final class StrategicObjectivesController
{
    public const PATH='/finanzas/objetivos-estrategicos';
    public function __construct(private Request $request){}
    public function handle():void
    {
        header('Cache-Control: no-store');$db=Database::connection();$area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());$year=(int)$this->request->query('presupuesto_anio',2027);if($year<2024||$year>2199){http_response_code(400);echo 'Año inválido.';return;}
        $repo=new StrategicObjectivesRepository($db);$snapshot=$repo->snapshot($area,$year);$_SESSION['strategic_objectives_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['strategic_objectives_csrf'];$error='';$message='';
        if($this->request->query('source')!==null){
            header('Content-Type: application/json; charset=utf-8');try{$id=(string)$this->request->query('source');if(session_status()===PHP_SESSION_ACTIVE)session_write_close();if($id==='local')$data=$repo->sources($area,$year,$snapshot);else{$y=(int)$this->request->query('source_year');if(!in_array($y,[$year-1,$year],true))throw new \InvalidArgumentException('Período inválido.');$data=(new StrategicObjectivesRemoteApi())->read($id,$y,$this->request->query('refresh')==='1');}echo json_encode(['ok'=>true,'data'=>$data],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);}catch(\Throwable $e){http_response_code(422);echo json_encode(['ok'=>false,'error'=>$e->getMessage()],JSON_UNESCAPED_UNICODE);}return;
        }
        if($this->request->method()==='POST')try{
            if(!is_string($this->request->post('csrf'))||!hash_equals($csrf,$this->request->post('csrf')))throw new \InvalidArgumentException('La sesión venció; conserva lo digitado y actualiza.');
            FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
            $id=(string)$this->request->post('metric');if(!isset(Objectives::catalog()[$id]))throw new \InvalidArgumentException('Objetivo desconocido.');
            $row=$this->request->post('record',[]);if(!is_array($row))throw new \InvalidArgumentException('Registro inválido.');$data=$snapshot['data'];$data[$id]=$row;
            $repo->save($area,$year,$data,(int)$this->request->post('version'));$snapshot=$repo->snapshot($area,$year);$message='Objetivo y observaciones guardados. Los presupuestos de origen y la compensación se conservaron.';
        }catch(\Throwable $e){$error=$e->getMessage();}
        $sources=$repo->sources($area,$year,$snapshot);$catalog=Objectives::catalog();$groups=Objectives::groups();$sidebarSections=(new DashboardSidebarMenuBuilder())->build($year-1,12,$area,0,'','informe_anio','','','','niif',$area,$year);
        require dirname(__DIR__).'/Views/finanzas/objetivos_estrategicos.php';
    }
}
