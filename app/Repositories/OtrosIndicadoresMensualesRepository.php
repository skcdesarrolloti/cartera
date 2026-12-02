<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class OtrosIndicadoresMensualesRepository
{
  public function __construct(private mysqli $db) {}

  public function ensureSchema(): void
  {
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_otros_indicadores_mensual (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        funcionario_id INT UNSIGNED NULL,
        periodo_anio SMALLINT NOT NULL,
        periodo_mes TINYINT NOT NULL,
        indicador VARCHAR(180) NOT NULL,
        unidad VARCHAR(40) NULL,
        peso DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
        presupuesto DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        resultado DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        observaciones VARCHAR(255) NULL,
        fuente VARCHAR(60) NOT NULL DEFAULT 'subida_otros_indicadores_mensual',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_area_func_periodo_ind (area_id, funcionario_id, periodo_anio, periodo_mes, indicador),
        KEY idx_area_periodo (area_id, periodo_anio, periodo_mes)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
  }

  public function upsert(
    int $areaId,
    int $funcionarioId,
    int $anio,
    int $mes,
    string $indicador,
    string $unidad,
    float $peso,
    float $presupuesto,
    float $resultado,
    string $observaciones,
    string $fuente
  ): void {
    $this->ensureSchema();

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_otros_indicadores_mensual
      (area_id, funcionario_id, periodo_anio, periodo_mes, indicador, unidad, peso, presupuesto, resultado, observaciones, fuente)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
      ON DUPLICATE KEY UPDATE
      unidad = VALUES(unidad),
      peso = VALUES(peso),
      presupuesto = VALUES(presupuesto),
      resultado = VALUES(resultado),
      observaciones = VALUES(observaciones),
      fuente = VALUES(fuente),
      updated_at = CURRENT_TIMESTAMP"
    );
    $stmt->bind_param(
      'iiiissdddss',
      $areaId,
      $funcionarioId,
      $anio,
      $mes,
      $indicador,
      $unidad,
      $peso,
      $presupuesto,
      $resultado,
      $observaciones,
      $fuente
    );
    $stmt->execute();
    $stmt->close();
  }

  /**
   * @param array<int,int> $years
   */
  public function deleteByAreaYears(int $areaId, array $years): int
  {
    $years = array_values(array_unique(array_filter(array_map('intval', $years), static fn(int $value): bool => $value > 0)));
    if ($areaId <= 0 || $years === []) {
      return 0;
    }

    $placeholders = implode(',', array_fill(0, count($years), '?'));
    $types = 'i' . str_repeat('i', count($years));
    $sql = "DELETE FROM finanzas_otros_indicadores_mensual WHERE area_id = ? AND periodo_anio IN ($placeholders)";
    $stmt = $this->db->prepare($sql);
    $params = [$areaId, ...$years];
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $affected = (int)$stmt->affected_rows;
    $stmt->close();
    return $affected;
  }

  /**
   * @return array<int,int>
   */
  public function availableYears(int $areaId): array
  {
    $this->ensureSchema();
    if ($areaId <= 0) {
      return [];
    }

    $stmt = $this->db->prepare(
      "SELECT DISTINCT periodo_anio
       FROM finanzas_otros_indicadores_mensual
       WHERE area_id = ?
       ORDER BY periodo_anio DESC"
    );
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return array_map(static fn(array $row): int => (int)($row['periodo_anio'] ?? 0), $rows);
  }

  /**
   * @param array<int,int> $years
   * @return array<int, array{indicador:string, anio:int, mes:int, presupuesto:float, resultado:float}>
   */
  public function monthlyRowsByYears(int $areaId, array $years): array
  {
    $this->ensureSchema();
    $years = array_values(array_unique(array_filter(array_map('intval', $years), static fn(int $value): bool => $value > 0)));
    if ($areaId <= 0 || $years === []) {
      return [];
    }

    $placeholders = implode(',', array_fill(0, count($years), '?'));
    $types = 'i' . str_repeat('i', count($years));
    $sql = "SELECT t.indicador, t.periodo_anio, t.periodo_mes,
                   SUM(t.presupuesto) AS presupuesto,
                   SUM(t.resultado) AS resultado
            FROM finanzas_otros_indicadores_mensual t
            INNER JOIN (
              SELECT MAX(id) AS keep_id
              FROM finanzas_otros_indicadores_mensual
              WHERE area_id = ? AND periodo_anio IN ($placeholders)
              GROUP BY area_id, COALESCE(funcionario_id, 0), periodo_anio, periodo_mes, indicador
            ) latest ON latest.keep_id = t.id
            GROUP BY t.indicador, t.periodo_anio, t.periodo_mes
            ORDER BY t.indicador ASC, t.periodo_anio ASC, t.periodo_mes ASC";
    $stmt = $this->db->prepare($sql);
    if ($stmt === false) {
      return [];
    }

    $params = [$areaId, ...$years];
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $out[] = [
        'indicador' => trim((string)($row['indicador'] ?? '')),
        'anio' => (int)($row['periodo_anio'] ?? 0),
        'mes' => (int)($row['periodo_mes'] ?? 0),
        'presupuesto' => (float)($row['presupuesto'] ?? 0.0),
        'resultado' => (float)($row['resultado'] ?? 0.0),
      ];
    }
    return $out;
  }
}
