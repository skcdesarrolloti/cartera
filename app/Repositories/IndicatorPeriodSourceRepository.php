<?php
declare(strict_types=1);
namespace App\Repositories;

/** Fuentes reales de varios años en una sola lectura. No crea esquema ni guarda datos. */
final class IndicatorPeriodSourceRepository
{
  public function __construct(private \mysqli $db) {}

  public function read(int $area, int $from, int $to, string $profile,bool $includeParents=false): array
  {
    $hasProfile=$this->tableExists('finanzas_cuenta_perfil_config');
    $hasAbsence=$this->tableExists('finanzas_resultado_ausencias');
    $join=$hasProfile?' LEFT JOIN finanzas_cuenta_perfil_config cp ON cp.area_id=c.area_id AND BINARY cp.cuenta_aux=BINARY c.cuenta_aux ':'';
    // No filtrar perfiles aquí: primero se descartan padres con todos sus hijos presentes.
    $filter='';
    $classification=$hasProfile?'MAX(cp.clasificacion_indicador)':'NULL';
    $absence=$hasAbsence?' AND NOT EXISTS (SELECT 1 FROM finanzas_resultado_ausencias ra WHERE ra.catalogo_id=m.catalogo_id AND ra.anio=m.anio AND ra.mes=m.mes AND m.updated_at<=ra.created_at) ':'';
    $sql="SELECT m.anio,m.mes,c.cuenta_aux,MAX(c.nombre) nombre,SUM(m.resultado) valor,$classification clasificacion
      FROM cuentas_proyeccion_mensual m JOIN cuentas_catalogo c ON c.id=m.catalogo_id $join
      WHERE c.area_id=? AND c.activo=1 AND m.anio BETWEEN ? AND ? AND m.resultado IS NOT NULL
      AND LEFT(c.cuenta_aux,1) IN ('1','2','3','4','5','6','7') $filter $absence
      GROUP BY m.anio,m.mes,c.cuenta_aux ORDER BY m.anio,m.mes,c.cuenta_aux";
    $stmt=$this->db->prepare($sql);
    if(!$stmt)throw new \RuntimeException('No fue posible consultar los saldos mensuales de indicadores.');
    $stmt->bind_param('iii',$area,$from,$to);$stmt->execute();$rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
    $rules=(new AccountMatrixReadRepository($this->db))->rules($area,$profile);$matrix=new \App\Services\BalanceMatrixService();
    $out=[];$classifier=new \App\Services\ResultadoClassificationService();
    foreach($rows as$row){$code=(string)$row['cuenta_aux'];$year=(int)$row['anio'];$month=(int)$row['mes'];
      $out[$year][$month][$code]=['code'=>$code,'name'=>\App\Services\ReceivablesReviewService::name($code,(string)$row['nombre']),'value'=>(float)$row['valor'],
        'effective'=>$classifier->effectiveCode($code,(string)($rules[$code]['clasificacion_indicador']??'')),
        'balance_class'=>$matrix->bucket($code,$rules[$code]??[]),'classification_origin'=>$matrix->bucketOrigin($code,$rules[$code]??[]),'matrix_applied'=>true];}
    if($includeParents)return $out;
    foreach($out as &$months)foreach($months as &$accounts){
      $leaves=$matrix->detailValues(array_map(static fn($a)=>$a['value'],$accounts),$rules,$profile);
      $accounts=array_intersect_key($accounts,$leaves);
    }
    unset($months,$accounts);return $out;
  }

  private function tableExists(string $table): bool
  {
    $s=$this->db->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
    $s->bind_param('s',$table);$s->execute();$exists=$s->get_result()->num_rows>0;$s->close();return $exists;
  }
}
