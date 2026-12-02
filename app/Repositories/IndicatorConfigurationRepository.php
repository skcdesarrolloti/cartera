<?php
declare(strict_types=1);
namespace App\Repositories;

/** Consultar configuración no crea esquema, sincroniza catálogos ni escribe metas. */
final class IndicatorConfigurationRepository
{
  public function __construct(private \mysqli $db) { require_once dirname(__DIR__,2).'/public/includes/finanzas_indicadores_engine.php'; }
  public function read(int $area,int $year,string $mode,string $profile): array
  {
    $components=\fi_fetch_scoped_rows($this->db,'finanzas_componentes',$area,'orden_vis ASC, codigo ASC');
    $indicators=\fi_fetch_scoped_rows($this->db,'finanzas_indicadores_catalogo',$area,'categoria ASC, orden_vis ASC, codigo ASC');
    $mappings=\fi_fetch_mappings_by_component($this->db,array_column($components,'id'));$thresholds=[];
    if(\fi_table_exists($this->db,'finanzas_indicadores_umbral_matriz')){
      $s=$this->db->prepare('SELECT * FROM finanzas_indicadores_umbral_matriz WHERE area_id=? AND anio IN (0,?) AND modo=? AND perfil_meta=? ORDER BY anio ASC');
      $s->bind_param('iiss',$area,$year,$mode,$profile);$s->execute();foreach($s->get_result()->fetch_all(MYSQLI_ASSOC)as$row)$thresholds[$row['indicador_codigo']]??=$row;$s->close();
    }
    \App\Services\FinancialIndicatorBasisService::apply($components,$mappings,$indicators,true);
    return compact('components','indicators','mappings','thresholds');
  }
  public function save(int $area,string $kind,string $code,array $changes): void
  {
    if(!in_array($kind,['indicator','component'],true))throw new \InvalidArgumentException('Tipo de configuración inválido.');
    $table=$kind==='indicator'?'finanzas_indicadores_catalogo':'finanzas_componentes';
    $rows=\fi_fetch_scoped_rows($this->db,$table,$area,'codigo ASC');$row=$rows[$code]??null;
    if(!$row)throw new \InvalidArgumentException('La variable o indicador no existe.');
    $allowed=$kind==='indicator'?['formula_text']:['nombre','formula_text','origen_tipo'];
    $changes=array_intersect_key($changes,array_flip($allowed));if($changes===[])return;
    $this->db->begin_transaction();
    try{
      $id=(int)$row['id'];
      if(array_key_exists('area_scope_id',$row)&&(int)$row['area_scope_id']!==$area){
        // Copia local explícita: conserva la definición compartida y sus mapeos.
        $cols=array_values(array_diff(array_keys($row),['id','created_at','updated_at']));$expressions=[];$args=[];
        foreach($cols as$col){if($col==='area_scope_id'){$expressions[]='?';$args[]=(string)$area;}else $expressions[]='`'.$col.'`';}
        $args[]=(string)$id;$names='`'.implode('`,`',$cols).'`';$s=$this->db->prepare('INSERT INTO '.$table.' ('.$names.') SELECT '.implode(',',$expressions).' FROM '.$table.' WHERE id=?');$s->bind_param(str_repeat('s',count($args)),...$args);$s->execute();$s->close();$newId=(int)$this->db->insert_id;
        if($kind==='component'){$s=$this->db->prepare('INSERT INTO finanzas_componente_cuentas (componente_id,fuente,cuenta_codigo,match_mode,signo,orden_vis) SELECT ?,fuente,cuenta_codigo,match_mode,signo,orden_vis FROM finanzas_componente_cuentas WHERE componente_id=?');$s->bind_param('ii',$newId,$id);$s->execute();$s->close();}$id=$newId;
      }
      $sets=[];$args=[];foreach($changes as$key=>$value){$sets[]='`'.$key.'`=?';$args[]=(string)$value;}$args[]=(string)$id;
      $s=$this->db->prepare('UPDATE '.$table.' SET '.implode(',',$sets).' WHERE id=?');$s->bind_param(str_repeat('s',count($args)),...$args);$s->execute();$s->close();$this->db->commit();
    }catch(\Throwable $e){$this->db->rollback();throw $e;}
  }
}
