<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class MacroIndicadoresRepository
{
  public function __construct(private mysqli $db)
  {
  }

  public function hasIndicatorSchema(): bool
  {
    return $this->tableExists('finanzas_componentes')
      && $this->tableExists('finanzas_indicadores_catalogo')
      && $this->tableExists('finanzas_componente_cuentas');
  }

  public function hasProjectionSchema(): bool
  {
    return $this->tableExists('cuentas_catalogo') && $this->tableExists('cuentas_proyeccion_mensual');
  }

  public function availableYears(int $areaId): array
  {
    if ($areaId <= 0 || !$this->hasProjectionSchema()) {
      return [];
    }

    $stmt = $this->db->prepare(
      "SELECT DISTINCT m.anio
       FROM cuentas_proyeccion_mensual m
       INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
       WHERE c.area_id = ? AND c.activo = 1
       ORDER BY m.anio DESC"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $years = [];
    foreach ($rows as $row) {
      $year = (int)($row['anio'] ?? 0);
      if ($year > 0) {
        $years[] = $year;
      }
    }
    return $years;
  }

  public function indicatorDataset(int $areaId, int $year, string $mode): array
  {
    if ($areaId <= 0 || $year <= 0 || !$this->hasIndicatorSchema() || !$this->hasProjectionSchema()) {
      return ['components' => [], 'mappings' => [], 'indicators' => [], 'years' => []];
    }

    $mode = $mode === 'presupuesto' ? 'presupuesto' : 'resultado';
    $enginePath = dirname(__DIR__, 2) . '/public/includes/finanzas_indicadores_engine.php';
    require_once $enginePath;

    return fi_build_indicator_dataset($this->db, $areaId, [$year], $mode);
  }

  private function tableExists(string $table): bool
  {
    $stmt = $this->db->prepare('SHOW TABLES LIKE ?');
    if ($stmt === false) {
      return false;
    }
    $stmt->bind_param('s', $table);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result !== false && $result->num_rows > 0;
    $stmt->close();
    return $exists;
  }
}
