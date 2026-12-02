<?php
declare(strict_types=1);
namespace App\Repositories;

/** Sin inicializadores de esquema ni sincronización externa en las consultas. */
final class FinancingAnalysisRepository
{
  private ?array $tables=null;
  public function __construct(private \mysqli $db){}
  private function exists(string $table): bool
  {
    if($this->tables===null)$this->tables=array_fill_keys(array_column($this->db->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetch_all(MYSQLI_ASSOC),'TABLE_NAME'),true);
    return isset($this->tables[$table]);
  }
  public function years(int $area): array
  {
    $years=[];foreach(['finanzas_wacc_supuestos','finanzas_wacc_creditos','cuentas_proyeccion_mensual']as$table){
      if(!$this->exists($table))continue;
      $sql=$table==='cuentas_proyeccion_mensual'
        ? 'SELECT DISTINCT m.anio FROM cuentas_proyeccion_mensual m JOIN cuentas_catalogo c ON c.id=m.catalogo_id WHERE c.area_id=? AND c.activo=1 AND m.anio BETWEEN 2000 AND 3000'
        : "SELECT DISTINCT anio FROM $table WHERE area_id=? AND anio BETWEEN 2000 AND 3000";
      $s=$this->db->prepare($sql);$s->bind_param('i',$area);$s->execute();foreach($s->get_result()->fetch_all(MYSQLI_ASSOC)as$r)$years[(int)$r['anio']]=true;$s->close();
    }$out=array_keys($years);rsort($out);return $out;
  }
  public function hasActiveCredit(int $area,int $year,string $code): bool
  {
    if(!$this->exists('finanzas_wacc_creditos'))return false;
    $s=$this->db->prepare('SELECT 1 FROM finanzas_wacc_creditos WHERE area_id=? AND anio=? AND codigo_credito=? AND activo=1 LIMIT 1');$s->bind_param('iis',$area,$year,$code);$s->execute();$found=$s->get_result()->num_rows>0;$s->close();return $found;
  }
  public function read(int $area,int $year,int $month,string $profile,bool $annualHistory=true,bool $storedHistory=true): array
  {
    $inputs=[];$credits=[];$history=[];$warnings=[];$sourceMetadata=[];
    foreach(['inputs'=>'finanzas_wacc_supuestos','credits'=>'finanzas_wacc_creditos','history'=>'finanzas_wacc_metricas_mensual']as$key=>$table){
      if($key==='history'&&!$storedHistory)continue;
      if(!$this->exists($table)){$warnings[]='Sin registros disponibles en '.$table.'. La consulta no crea tablas.';continue;}
      $sql=$key==='history'?"SELECT * FROM $table WHERE area_id=? AND anio BETWEEN ? AND ? ORDER BY anio,mes": "SELECT * FROM $table WHERE area_id=? AND anio=?".($key==='credits'?' AND activo=1 ORDER BY codigo_credito,id':' LIMIT 1');
      $s=$this->db->prepare($sql);if($key==='history'){$from=$year-4;$s->bind_param('iii',$area,$from,$year);}else{$s->bind_param('ii',$area,$year);}$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
      if($key==='inputs')$inputs=$rows[0]??[];elseif($key==='credits')$credits=$rows;else$history=$rows;
    }
    // Leer la etiqueta conservada; no llamar al servicio de mercado ni crear esquema.
    if($storedHistory&&$this->exists('finanzas_wacc_fuente_api')){
      $s=$this->db->prepare('SELECT * FROM finanzas_wacc_fuente_api WHERE area_id=? AND anio=? AND activo=1 LIMIT 1');
      $s->bind_param('ii',$area,$year);$s->execute();$sourceMetadata=$s->get_result()->fetch_assoc()?:[];$s->close();
    }
    $sources=(new IndicatorPeriodSourceRepository($this->db))->read($area,$annualHistory?$year-4:$year,$year,$profile);
    // Solo diciembre puede recibir un cierre anual real. Nunca repetirlo en otros meses.
    $missing=[];
    for($y=$annualHistory?$year-4:$year;$y<=$year;$y++){
      if($y===$year&&$month!==12)continue;$has=false;foreach($sources[$y][12]??[]as$a)if(in_array(substr($a['code'],0,1),['1','2','3'],true))$has=true;
      if(!$has)$missing[]=$y;
    }
    if($missing)foreach($this->annualValues($area,min($missing),max($missing),$profile)as$y=>$values)if(in_array((int)$y,$missing,true))foreach($values as$code=>$v)$sources[$y][12][(string)$code]=(new \App\Services\BalanceMatrixService())->sourceAccount((string)$code,(float)$v,(new AccountMatrixReadRepository($this->db))->rules($area,$profile),'Cuenta '.$code.' · cierre anual');
    return compact('inputs','credits','history','sources','warnings','sourceMetadata');
  }

  /** Misma selección legacy (último id por cuenta/año), consultada por lote. */
  private function annualValues(int $area,int $from,int $to,string $profile): array
  {
    if(!$this->exists('finanzas_balance_detalle'))return [];
    $columns=array_column($this->db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_balance_detalle'")->fetch_all(MYSQLI_ASSOC),'COLUMN_NAME');
    $legacy=count(array_intersect(['hoja','fila_excel','concepto','fuente_archivo'],$columns))===4;
    $sql=$legacy
      ? 'SELECT b.periodo_anio,b.cuenta_codigo,b.valor FROM finanzas_balance_detalle b JOIN (SELECT periodo_anio,cuenta_codigo,MAX(id) id FROM finanzas_balance_detalle WHERE periodo_anio BETWEEN ? AND ? GROUP BY periodo_anio,cuenta_codigo) lastrow ON lastrow.id=b.id'
      : 'SELECT periodo_anio,cuenta_codigo,SUM(valor) valor FROM finanzas_balance_detalle WHERE periodo_anio BETWEEN ? AND ? GROUP BY periodo_anio,cuenta_codigo';
    $s=$this->db->prepare($sql);$s->bind_param('ii',$from,$to);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();$out=[];
    foreach($rows as$row){$code=preg_replace('/\D+/','',(string)$row['cuenta_codigo'])??'';if($code!==''&&$code!=='0')$out[(int)$row['periodo_anio']][$code]=(float)$row['valor'];}
    $flags=[];if($this->exists('finanzas_cuenta_perfil_config')){
      $column=$profile==='gerencial'?'aplica_gerencial':'aplica_niif';$s=$this->db->prepare("SELECT cuenta_aux,$column flag FROM finanzas_cuenta_perfil_config WHERE area_id=?");$s->bind_param('i',$area);$s->execute();foreach($s->get_result()->fetch_all(MYSQLI_ASSOC)as$row)$flags[preg_replace('/\D+/','',(string)$row['cuenta_aux'])]=(int)$row['flag'];$s->close();
    }
    foreach($out as$y=>$values){$out[$y]=[];foreach((new \App\Services\BalanceChartService())->leafValues($values)as$code=>$v)if(in_array(substr((string)$code,0,1),['1','2','3'],true)&&($flags[$code]??2)!==0)$out[$y][$code]=$v;}
    return $out;
  }
}
