<?php
declare(strict_types=1);
namespace App\Repositories;

/** Fotografía consistente de consulta. No inicializa esquema ni sincroniza cuentas. */
final class AccountMatrixAuditRepository
{
  public function __construct(private \mysqli $db) {}

  public function read(int $area, int $year, int $month): array
  {
    $this->db->begin_transaction(MYSQLI_TRANS_START_READ_ONLY | MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);
    try {
      $stmt = $this->db->prepare("SELECT c.cuenta_aux,c.cuenta_mayor,c.nombre AS nombre_catalogo,
        COALESCE(NULLIF(p.nombre,''),c.nombre) AS nombre,COALESCE(p.revisada,0) AS revisada
        FROM cuentas_catalogo c LEFT JOIN finanzas_cuenta_perfil_config p
        ON p.area_id=c.area_id AND BINARY p.cuenta_aux=BINARY c.cuenta_aux
        WHERE c.area_id=? AND c.activo=1 ORDER BY c.cuenta_aux,c.id");
      $stmt->bind_param('i', $area);
      $stmt->execute();
      $catalog = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
      $stmt->close();
      $ruleReader = new AccountMatrixReadRepository($this->db);
      $sourceReader = new IndicatorPeriodSourceRepository($this->db);
      $balanceReader = new BalanceIndicadoresRepository($this->db);
      $out = ['area'=>$area,'year'=>$year,'month'=>$month,'catalog'=>$catalog,
        'rules'=>$ruleReader->rules($area),
        'raw'=>$sourceReader->read($area,$year,$year,'',true)[$year] ?? [],
        'consulted_at'=>(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s T')];
      foreach (['niif','gerencial'] as $profile) {
        $out['profiles'][$profile] = $sourceReader->read($area,$year,$year,$profile)[$year] ?? [];
        $out['balance'][$profile] = $balanceReader->chartSnapshot($area,$year,$month,$profile,true);
      }
      return $out;
    } finally {
      $this->db->rollback();
    }
  }
}
