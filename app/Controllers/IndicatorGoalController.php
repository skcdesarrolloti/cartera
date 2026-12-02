<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\IndicatorGoalPlanRepository;
use App\Services\FinancialAreaScopeService;
use App\Services\IndicatorGoalPlanService;

final class IndicatorGoalController
{
  public function __construct(private Request $request) {}
  public function handle(): void
  {
    header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
    try {
      $method=$this->request->method();
      if (!in_array($method,['GET','POST'],true)) {http_response_code(405);echo json_encode(['error'=>'Método no permitido.']);return;}
      // El bootstrap existente acredita la sesión antes de entregar planes o tokens.
      $db=Database::connection();
      if(session_status()!==PHP_SESSION_ACTIVE) session_start();
      $_SESSION['indicator_goal_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['indicator_goal_csrf'];session_write_close();
      $profile=$this->request->query('income_profile','niif');
      if (!in_array($profile,['niif','gerencial'],true)) throw new \InvalidArgumentException('Perfil inválido.');
      $today=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m');
      $input=[];
      if($method==='POST') {
        if ((int)($_SERVER['CONTENT_LENGTH']??0)>65536) throw new \InvalidArgumentException('Plan demasiado grande.');
        $raw=file_get_contents('php://input',false,null,0,65537);
        if(strlen($raw)>65536) throw new \InvalidArgumentException('Plan demasiado grande.');
        $input=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
        if (!is_array($input) || !is_string($input['csrf']??null) || !hash_equals($csrf,$input['csrf'])) {http_response_code(403);echo json_encode(['error'=>'Sesión vencida. Recarga la página.']);return;}
        $plan=IndicatorGoalPlanService::validate($input['plan']??[],$today);
      }
      $area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
      if ((int)$this->request->query('area_id',$area)!==$area) throw new \InvalidArgumentException('Gestión inválida.');
      $repo=new IndicatorGoalPlanRepository($db);
      if($method==='POST') $repo->append($area,$profile,$plan,(int)($input['expected']??0),$today);
      echo json_encode(['versions'=>$repo->versions($area,$profile),'csrf'=>$csrf,'today'=>$today,'profile'=>$profile,'area'=>$area],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    } catch(\InvalidArgumentException|\JsonException $e) { http_response_code(422);echo json_encode(['error'=>$e->getMessage()],JSON_UNESCAPED_UNICODE); }
      catch(\DomainException $e) {http_response_code(409);echo json_encode(['error'=>$e->getMessage()],JSON_UNESCAPED_UNICODE);}
      catch(\Throwable $e) {http_response_code(500);echo json_encode(['error'=>'No se pudo consultar o guardar el plan. No se cambiaron cifras contables. Revisa la conexión y los permisos del servidor.'],JSON_UNESCAPED_UNICODE);}
  }
}
