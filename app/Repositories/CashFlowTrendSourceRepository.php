<?php
declare(strict_types=1);
namespace App\Repositories;

/** Cortes mensuales reales para tendencias. Solo lectura; no sustituye ceros por presupuesto. */
final class CashFlowTrendSourceRepository
{
  public function __construct(private \mysqli $db) {}

  public function read(int $area, int $from, int $to, string $profile): array
  {
    $stmt=$this->db->prepare("SELECT m.anio,m.mes,c.cuenta_aux,SUM(m.resultado) valor
      FROM cuentas_proyeccion_mensual m JOIN cuentas_catalogo c ON c.id=m.catalogo_id
      WHERE c.area_id=? AND c.activo=1 AND m.anio BETWEEN ? AND ? AND m.resultado IS NOT NULL
      AND LEFT(c.cuenta_aux,1) IN ('1','2','3')
      GROUP BY m.anio,m.mes,c.cuenta_aux ORDER BY m.anio,m.mes,c.cuenta_aux");
    if(!$stmt)throw new \RuntimeException('No fue posible consultar las fuentes de la tendencia del flujo.');
    $stmt->bind_param('iii',$area,$from,$to);$stmt->execute();$rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
    $rules=(new AccountMatrixReadRepository($this->db))->rules($area,$profile);
    $matrix=new \App\Services\BalanceMatrixService();$aliases=new \App\Services\CashFlowAccountAliasService();$out=[];
    foreach($rows as$r)$out[(int)$r['anio']][(int)$r['mes']][(string)$r['cuenta_aux']]=(float)$r['valor'];
    foreach($out as&$months)foreach($months as&$values)$values=$aliases->normalizeSnapshot($matrix->detailValues($values,$rules,$profile));
    unset($months,$values);return $out;
  }
}
