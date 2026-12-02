<?php
declare(strict_types=1);
namespace App\Repositories;

/** Lecturas del dashboard: sin crear esquema, sincronizar APIs ni guardar métricas. */
final class DashboardExecutiveRepository
{
  public function __construct(private \mysqli $db) {}

  public function configuration(int $area, string $profile, array $sources, int $year): array
  {
    require_once dirname(__DIR__, 2).'/public/includes/finanzas_indicadores_engine.php';
    $components=\fi_fetch_scoped_rows($this->db,'finanzas_componentes',$area,'orden_vis ASC, nombre ASC');
    $ids=array_map(static fn($r)=>(int)$r['id'],array_values($components));
    $mappings=\fi_fetch_mappings_by_component($this->db,$ids);
    \fi_apply_income_profile($components,$mappings,$profile);
    $catalog=\fi_fetch_scoped_rows($this->db,'finanzas_indicadores_catalogo',$area,'categoria ASC, orden_vis ASC, nombre ASC');
    \fi_apply_global_indicator_overrides($catalog);
    \fi_apply_global_component_overrides($components,$mappings);
    $annual=[];foreach($sources[$year]??[] as $accounts)foreach($accounts as $a){$code=$a['code'];$annual[$code]=($annual[$code]??0)+$a['value'];}
    \fi_apply_model_without_class6($components,$mappings,$catalog,$annual);
    $rows=[];foreach($catalog as $code=>$r){if((int)($r['activo']??1)!==1)continue;$rows[]=['codigo'=>$code,'nombre'=>$r['nombre']??$code,
      'formula'=>$r['formula_text']??'', 'unidad'=>$r['unidad_medida']??''];}
    return ['config'=>['components'=>$components,'mappings'=>$mappings],'rows'=>$rows];
  }

  public function profile(int $area, string $requested): string
  {
    if(in_array($requested,['niif','gerencial'],true))return $requested;
    $profile=in_array($requested,['niif','gerencial'],true)?$requested:'gerencial';
    if(!$this->tableExists('finanzas_perfil_informe_config'))return $profile;
    $s=$this->db->prepare('SELECT perfil_default FROM finanzas_perfil_informe_config WHERE area_id=? LIMIT 1');
    $s->bind_param('i',$area);$s->execute();$row=$s->get_result()->fetch_assoc();$s->close();
    if($row)
      $profile=$row['perfil_default']==='niif'?'niif':'gerencial';
    return $profile;
  }

  public function waccHistory(int $area,int $year,int $month): array
  {
    if(!$this->tableExists('finanzas_wacc_metricas_mensual'))return [];
    $from=$year-4;
    $s=$this->db->prepare('SELECT anio,mes,rf_pct,rm_pct,beta_aplicado,ke_capm_pct,wacc_pct,fuente,updated_at FROM finanzas_wacc_metricas_mensual WHERE area_id=? AND anio BETWEEN ? AND ? AND (anio<? OR mes<=?) ORDER BY anio,mes');
    if(!$s)return [];
    $s->bind_param('iiiii',$area,$from,$year,$year,$month);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();return $rows;
  }

  private function tableExists(string $table): bool
  {
    $s=$this->db->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
    $s->bind_param('s',$table);$s->execute();$found=$s->get_result()->num_rows>0;$s->close();return $found;
  }
}
