<?php
declare(strict_types=1);
namespace App\Repositories;

/** Consulta de la matriz existente. Sin ensureSchema, sincronizaciones ni escrituras. */
final class AccountMatrixReadRepository
{
  private array $cache=[];
  public function __construct(private \mysqli $db) {}
  public function rules(int $area,string $profile=''): array
  {
    if(isset($this->cache[$area]))return $this->forProfile($this->cache[$area],$profile);
    $exists=$this->db->query("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='finanzas_cuenta_perfil_config'");
    if(!$exists||!$exists->num_rows)return $this->cache[$area]=[];
    $s=$this->db->prepare('SELECT cuenta_aux,aplica_niif,aplica_gerencial,clasificacion_indicador,clasificacion_flujo'.$this->optionalColumns().' FROM finanzas_cuenta_perfil_config WHERE area_id=?');
    $s->bind_param('i',$area);$s->execute();$out=[];foreach($s->get_result()->fetch_all(MYSQLI_ASSOC)as$r)$out[(string)$r['cuenta_aux']]=$r;$s->close();$this->cache[$area]=$out;return $this->forProfile($out,$profile);
  }
  private function optionalColumns(): string
  {
    $names=array_column($this->db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_cuenta_perfil_config'")->fetch_all(MYSQLI_ASSOC),'COLUMN_NAME');
    return (in_array('tipo_cuenta',$names,true)?',tipo_cuenta':'').(in_array('categoria_niif',$names,true)?',categoria_niif':'').(in_array('categoria_gerencial',$names,true)?',categoria_gerencial':'');
  }
  private function forProfile(array $rules,string $profile): array
  {
    if(!in_array($profile,['niif','gerencial'],true))return $rules;
    foreach($rules as &$rule)if(trim((string)($rule['categoria_'.$profile]??''))!=='')$rule['clasificacion_indicador']=$rule['categoria_'.$profile];unset($rule);return $rules;
  }
}

