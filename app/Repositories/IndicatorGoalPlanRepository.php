<?php
declare(strict_types=1);
namespace App\Repositories;
use App\Services\IndicatorGoalPlanService;

/** Almacén separado, de solo inserción. Consultar no crea tablas ni cambia objetivos vigentes. */
final class IndicatorGoalPlanRepository
{
  public function __construct(private \mysqli $db) {}
  public function versions(int $area,string $profile): array
  {
    $profile=\App\Services\IndicatorGoalPolicyService::storageProfile($profile);
    $exists=$this->db->query("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='finanzas_indicadores_planes_meta'");
    if (!$exists || !$exists->num_rows) return [];
    $s=$this->db->prepare('SELECT id, previous_id, plan_json, created_at FROM finanzas_indicadores_planes_meta WHERE area_id=? AND perfil=? ORDER BY id ASC');
    $s->bind_param('is',$area,$profile);$s->execute();$out=[];
    foreach($s->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $out[]=['id'=>(int)$r['id'],'previous_id'=>(int)($r['previous_id']??0),'plan'=>json_decode($r['plan_json'],true,512,JSON_THROW_ON_ERROR),'created_at'=>$r['created_at'].' UTC'];
    return $out;
  }
  public function append(int $area,string $profile,array $plan,int $expected,string $today): void
  {
    $profile=\App\Services\IndicatorGoalPolicyService::storageProfile($profile);
    // Únicamente tras pulsar Guardar plan. Nunca se ejecuta desde una consulta.
    $this->db->query("CREATE TABLE IF NOT EXISTS finanzas_indicadores_planes_meta (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, area_id INT UNSIGNED NOT NULL, perfil VARCHAR(16) NOT NULL, indicator_code VARCHAR(80) NOT NULL, previous_id BIGINT UNSIGNED NULL, plan_json LONGTEXT NOT NULL, created_at DATETIME NOT NULL, KEY scope_plan(area_id,perfil,indicator_code,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $lock='indicator_goal_'.hash('sha256',$area.'|'.$profile.'|'.$plan['code']); $lock=substr($lock,0,64);
    $s=$this->db->prepare('SELECT GET_LOCK(?,5)');$s->bind_param('s',$lock);$s->execute();
    if ((int)$s->get_result()->fetch_row()[0]!==1) throw new \RuntimeException('No se pudo bloquear el plan. Intenta nuevamente.');
    try {
      $this->db->begin_transaction();
      $s=$this->db->prepare('SELECT id,plan_json FROM finanzas_indicadores_planes_meta WHERE area_id=? AND perfil=? AND indicator_code=? ORDER BY id DESC LIMIT 1 FOR UPDATE');
      $code=$plan['code'];$s->bind_param('iss',$area,$profile,$code);$s->execute();$last=$s->get_result()->fetch_assoc();
      if ((int)($last['id']??0)!==$expected) throw new \DomainException('Otro usuario revisó este plan. Recarga el historial antes de guardar.');
      $plan=IndicatorGoalPlanService::validate($plan,$today,$last?json_decode($last['plan_json'],true,512,JSON_THROW_ON_ERROR):null);
      $json=json_encode($plan,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);$prev=$expected?:null;
      $s=$this->db->prepare('INSERT INTO finanzas_indicadores_planes_meta (area_id,perfil,indicator_code,previous_id,plan_json,created_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP())');
      $s->bind_param('issis',$area,$profile,$code,$prev,$json);$s->execute();$this->db->commit();
    } catch(\Throwable $e) { $this->db->rollback();throw $e; }
    finally { $s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute(); }
  }
}
