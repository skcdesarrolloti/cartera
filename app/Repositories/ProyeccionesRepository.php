<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;
use mysqli_result;

final class ProyeccionesRepository
{
  public function __construct(private mysqli $db)
  {
  }

  public function availableYears(int $areaId): array
  {
    if ($areaId <= 0) {
      return [];
    }

    $stmt = $this->db->prepare(
      "SELECT DISTINCT m.anio
       FROM cuentas_proyeccion_mensual m
       INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
       WHERE c.area_id = ?
       ORDER BY m.anio DESC"
    );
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

  public function ensureForecastDecisionSchema(): void
  {
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS proyecciones_ingresos_decisiones (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio_objetivo SMALLINT NOT NULL,
        cuenta_aux VARCHAR(20) NOT NULL,
        cuenta_mayor VARCHAR(4) NOT NULL,
        nombre_cuenta VARCHAR(180) NULL,
        metodo_pronostico VARCHAR(40) NOT NULL DEFAULT 'auto',
        ajuste_pct DECIMAL(9,4) NOT NULL DEFAULT 0.0000,
        aprobado TINYINT(1) NOT NULL DEFAULT 0,
        notas VARCHAR(500) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_ingreso_decision_area_anio_cuenta (area_id, anio_objetivo, cuenta_aux),
        KEY idx_ingreso_decision_area_anio (area_id, anio_objetivo),
        KEY idx_ingreso_decision_aprobado (aprobado)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
  }

  public function ensureGlobalDecisionSchema(): void
  {
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS proyecciones_ingresos_decision_global (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio_validacion SMALLINT NOT NULL,
        projection_year SMALLINT NOT NULL,
        prefijo_cuenta VARCHAR(4) NOT NULL DEFAULT '',
        metodo_pronostico VARCHAR(40) NOT NULL DEFAULT 'best_global',
        crecimiento_pct DECIMAL(9,4) NOT NULL DEFAULT 0.0000,
        notas VARCHAR(500) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_ingreso_decision_global (area_id, anio_validacion, projection_year, prefijo_cuenta),
        KEY idx_ingreso_decision_global_area_anio (area_id, anio_validacion, projection_year)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $this->ensureGlobalDecisionProjectionYearColumn();
    $this->ensureGlobalDecisionUniqueKey();
  }

  public function monthlyTotals(int $areaId, int $year, string $prefix): array
  {
    if ($areaId <= 0 || $year <= 0) {
      return [];
    }

    $prefix = $this->normalizePrefix($prefix);
    $sql = "SELECT m.mes, SUM(m.presupuesto) AS presupuesto, SUM(m.resultado) AS resultado
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id = ? AND m.anio = ?";
    if ($prefix !== '') {
      $sql .= " AND c.cuenta_aux LIKE CONCAT(?, '%')";
    }
    $sql .= " GROUP BY m.mes ORDER BY m.mes ASC";

    $stmt = $this->db->prepare($sql);
    if ($prefix !== '') {
      $stmt->bind_param('iis', $areaId, $year, $prefix);
    } else {
      $stmt->bind_param('ii', $areaId, $year);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $totals = [];
    for ($mes = 1; $mes <= 12; $mes++) {
      $totals[$mes] = ['presupuesto' => 0.0, 'resultado' => 0.0];
    }
    foreach ($rows as $row) {
      $mes = (int)($row['mes'] ?? 0);
      if ($mes < 1 || $mes > 12) {
        continue;
      }
      $totals[$mes] = [
        'presupuesto' => (float)($row['presupuesto'] ?? 0),
        'resultado' => (float)($row['resultado'] ?? 0),
      ];
    }

    return $totals;
  }

  public function annualByAccount(int $areaId, int $year, string $prefix, int $limit = 200): array
  {
    if ($areaId <= 0 || $year <= 0) {
      return [];
    }

    $limit = max(1, min(1000, $limit));
    $prefix = $this->normalizePrefix($prefix);

    $sql = "SELECT c.cuenta_mayor, c.cuenta_aux, c.nombre,
                   SUM(m.presupuesto) AS presupuesto,
                   SUM(m.resultado) AS resultado
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id = ? AND m.anio = ?";
    if ($prefix !== '') {
      $sql .= " AND c.cuenta_aux LIKE CONCAT(?, '%')";
    }
    $sql .= " GROUP BY c.cuenta_mayor, c.cuenta_aux, c.nombre
              ORDER BY c.cuenta_aux ASC
              LIMIT " . $limit;

    $stmt = $this->db->prepare($sql);
    if ($prefix !== '') {
      $stmt->bind_param('iis', $areaId, $year, $prefix);
    } else {
      $stmt->bind_param('ii', $areaId, $year);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $accounts = [];
    foreach ($rows as $row) {
      $presupuesto = (float)($row['presupuesto'] ?? 0);
      $resultado = (float)($row['resultado'] ?? 0);
      $accounts[] = [
        'cuenta_mayor' => (string)($row['cuenta_mayor'] ?? ''),
        'cuenta_aux' => (string)($row['cuenta_aux'] ?? ''),
        'nombre' => trim((string)($row['nombre'] ?? '')),
        'presupuesto' => $presupuesto,
        'resultado' => $resultado,
        'desviacion' => $resultado - $presupuesto,
      ];
    }

    return $accounts;
  }

  public function accountsByYear(int $areaId, string $prefix, int $limit = 3000): array
  {
    if ($areaId <= 0) {
      return [];
    }

    $limit = max(1, min(10000, $limit));
    $prefix = $this->normalizePrefix($prefix);

    $sql = "SELECT m.anio, c.cuenta_mayor, c.cuenta_aux, c.nombre,
                   SUM(m.presupuesto) AS presupuesto,
                   SUM(m.resultado) AS resultado
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id = ?";
    if ($prefix !== '') {
      $sql .= " AND c.cuenta_aux LIKE CONCAT(?, '%')";
    }
    $sql .= " GROUP BY m.anio, c.cuenta_mayor, c.cuenta_aux, c.nombre
              ORDER BY m.anio DESC, c.cuenta_aux ASC
              LIMIT " . $limit;

    $stmt = $this->db->prepare($sql);
    if ($prefix !== '') {
      $stmt->bind_param('is', $areaId, $prefix);
    } else {
      $stmt->bind_param('i', $areaId);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $accounts = [];
    foreach ($rows as $row) {
      $presupuesto = (float)($row['presupuesto'] ?? 0);
      $resultado = (float)($row['resultado'] ?? 0);
      $accounts[] = [
        'anio' => (int)($row['anio'] ?? 0),
        'cuenta_mayor' => (string)($row['cuenta_mayor'] ?? ''),
        'cuenta_aux' => (string)($row['cuenta_aux'] ?? ''),
        'nombre' => trim((string)($row['nombre'] ?? '')),
        'presupuesto' => $presupuesto,
        'resultado' => $resultado,
        'desviacion' => $resultado - $presupuesto,
      ];
    }

    return $accounts;
  }

  public function incomeAnnualByAccountYear(int $areaId, string $prefix, int $limit = 5000): array
  {
    if ($areaId <= 0) {
      return [];
    }

    $limit = max(1, min(20000, $limit));
    $prefix = $this->normalizePrefix($prefix);

    $sql = "SELECT m.anio, c.cuenta_mayor, c.cuenta_aux, c.nombre,
                   SUM(m.presupuesto) AS presupuesto,
                   SUM(m.resultado) AS resultado
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id = ?
              AND (c.cuenta_mayor LIKE '41%' OR c.cuenta_mayor LIKE '42%')";
    if ($prefix !== '') {
      $sql .= " AND c.cuenta_aux LIKE CONCAT(?, '%')";
    }
    $sql .= " GROUP BY m.anio, c.cuenta_mayor, c.cuenta_aux, c.nombre
              ORDER BY m.anio DESC, c.cuenta_aux ASC
              LIMIT " . $limit;

    $stmt = $this->db->prepare($sql);
    if ($prefix !== '') {
      $stmt->bind_param('is', $areaId, $prefix);
    } else {
      $stmt->bind_param('i', $areaId);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $presupuesto = (float)($row['presupuesto'] ?? 0.0);
      $resultado = (float)($row['resultado'] ?? 0.0);
      $out[] = [
        'anio' => (int)($row['anio'] ?? 0),
        'cuenta_mayor' => (string)($row['cuenta_mayor'] ?? ''),
        'cuenta_aux' => (string)($row['cuenta_aux'] ?? ''),
        'nombre' => trim((string)($row['nombre'] ?? '')),
        'presupuesto' => $presupuesto,
        'resultado' => $resultado,
        'desviacion' => $resultado - $presupuesto,
      ];
    }
    return $out;
  }

  public function incomeMonthlyByAccountYear(int $areaId, string $prefix, int $limit = 200000): array
  {
    if ($areaId <= 0) {
      return [];
    }

    $limit = max(1, min(500000, $limit));
    $prefix = $this->normalizePrefix($prefix);

    $sql = "SELECT m.anio, m.mes, c.cuenta_mayor, c.cuenta_aux, c.nombre,
                   SUM(m.presupuesto) AS presupuesto,
                   SUM(m.resultado) AS resultado
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id = ?
              AND (c.cuenta_mayor LIKE '41%' OR c.cuenta_mayor LIKE '42%')";
    if ($prefix !== '') {
      $sql .= " AND c.cuenta_aux LIKE CONCAT(?, '%')";
    }
    $sql .= " GROUP BY m.anio, m.mes, c.cuenta_mayor, c.cuenta_aux, c.nombre
              ORDER BY c.cuenta_aux ASC, m.anio ASC, m.mes ASC
              LIMIT " . $limit;

    $stmt = $this->db->prepare($sql);
    if ($prefix !== '') {
      $stmt->bind_param('is', $areaId, $prefix);
    } else {
      $stmt->bind_param('i', $areaId);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $out[] = [
        'anio' => (int)($row['anio'] ?? 0),
        'mes' => (int)($row['mes'] ?? 0),
        'cuenta_mayor' => (string)($row['cuenta_mayor'] ?? ''),
        'cuenta_aux' => (string)($row['cuenta_aux'] ?? ''),
        'nombre' => trim((string)($row['nombre'] ?? '')),
        'presupuesto' => (float)($row['presupuesto'] ?? 0.0),
        'resultado' => (float)($row['resultado'] ?? 0.0),
      ];
    }
    return $out;
  }

  public function upsertIncomeForecastDecision(
    int $areaId,
    int $targetYear,
    string $cuentaAux,
    string $cuentaMayor,
    string $nombreCuenta,
    string $forecastMethod,
    float $adjustPct,
    int $approved,
    string $notes
  ): void {
    if ($areaId <= 0 || $targetYear <= 0 || $cuentaAux === '') {
      return;
    }

    $approved = $approved === 1 ? 1 : 0;
    $stmt = $this->db->prepare(
      "INSERT INTO proyecciones_ingresos_decisiones
        (area_id, anio_objetivo, cuenta_aux, cuenta_mayor, nombre_cuenta, metodo_pronostico, ajuste_pct, aprobado, notas)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE
         cuenta_mayor = VALUES(cuenta_mayor),
         nombre_cuenta = VALUES(nombre_cuenta),
         metodo_pronostico = VALUES(metodo_pronostico),
         ajuste_pct = VALUES(ajuste_pct),
         aprobado = VALUES(aprobado),
         notas = VALUES(notas)"
    );
    if (!$stmt) {
      return;
    }
    $stmt->bind_param(
      'iissssdis',
      $areaId,
      $targetYear,
      $cuentaAux,
      $cuentaMayor,
      $nombreCuenta,
      $forecastMethod,
      $adjustPct,
      $approved,
      $notes
    );
    $stmt->execute();
    $stmt->close();
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  public function listIncomeForecastDecisions(int $areaId, int $targetYear, string $prefix = ''): array
  {
    if ($areaId <= 0 || $targetYear <= 0) {
      return [];
    }

    $prefix = $this->normalizePrefix($prefix);
    $sql = "SELECT id, area_id, anio_objetivo, cuenta_aux, cuenta_mayor, nombre_cuenta,
                   metodo_pronostico, ajuste_pct, aprobado, notas, created_at, updated_at
            FROM proyecciones_ingresos_decisiones
            WHERE area_id = ? AND anio_objetivo = ?";
    if ($prefix !== '') {
      $sql .= " AND cuenta_aux LIKE CONCAT(?, '%')";
    }
    $sql .= " ORDER BY cuenta_aux ASC";

    $stmt = $this->db->prepare($sql);
    if (!$stmt) {
      return [];
    }
    if ($prefix !== '') {
      $stmt->bind_param('iis', $areaId, $targetYear, $prefix);
    } else {
      $stmt->bind_param('ii', $areaId, $targetYear);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $out[] = [
        'id' => (int)($row['id'] ?? 0),
        'area_id' => (int)($row['area_id'] ?? 0),
        'anio_objetivo' => (int)($row['anio_objetivo'] ?? 0),
        'cuenta_aux' => (string)($row['cuenta_aux'] ?? ''),
        'cuenta_mayor' => (string)($row['cuenta_mayor'] ?? ''),
        'nombre_cuenta' => trim((string)($row['nombre_cuenta'] ?? '')),
        'metodo_pronostico' => (string)($row['metodo_pronostico'] ?? 'auto'),
        'ajuste_pct' => (float)($row['ajuste_pct'] ?? 0.0),
        'aprobado' => ((int)($row['aprobado'] ?? 0)) === 1 ? 1 : 0,
        'notas' => trim((string)($row['notas'] ?? '')),
        'created_at' => (string)($row['created_at'] ?? ''),
        'updated_at' => (string)($row['updated_at'] ?? ''),
      ];
    }
    return $out;
  }

  public function upsertGlobalIncomeDecision(
    int $areaId,
    int $validationYear,
    int $projectionYear,
    string $prefix,
    string $forecastMethod,
    float $growthPct,
    string $notes
  ): void {
    if ($areaId <= 0 || $validationYear <= 0 || $projectionYear <= 0) {
      return;
    }
    $prefix = $this->normalizePrefix($prefix);
    $stmt = $this->db->prepare(
      "INSERT INTO proyecciones_ingresos_decision_global
        (area_id, anio_validacion, projection_year, prefijo_cuenta, metodo_pronostico, crecimiento_pct, notas)
       VALUES (?, ?, ?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE
         metodo_pronostico = VALUES(metodo_pronostico),
         crecimiento_pct = VALUES(crecimiento_pct),
         notas = VALUES(notas)"
    );
    if (!$stmt) {
      return;
    }
    $stmt->bind_param(
      'iiissds',
      $areaId,
      $validationYear,
      $projectionYear,
      $prefix,
      $forecastMethod,
      $growthPct,
      $notes
    );
    $stmt->execute();
    $stmt->close();
  }

  /**
   * @return array<string, mixed>|null
   */
  public function findGlobalIncomeDecision(int $areaId, int $validationYear, int $projectionYear, string $prefix): ?array
  {
    if ($areaId <= 0 || $validationYear <= 0 || $projectionYear <= 0) {
      return null;
    }
    $prefix = $this->normalizePrefix($prefix);
    $stmt = $this->db->prepare(
      "SELECT id, area_id, anio_validacion, projection_year, prefijo_cuenta, metodo_pronostico, crecimiento_pct, notas, created_at, updated_at
       FROM proyecciones_ingresos_decision_global
       WHERE area_id = ? AND anio_validacion = ? AND projection_year = ? AND prefijo_cuenta = ?
       LIMIT 1"
    );
    if (!$stmt) {
      return null;
    }
    $stmt->bind_param('iiis', $areaId, $validationYear, $projectionYear, $prefix);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return is_array($row) ? $row : null;
  }

  private function ensureGlobalDecisionProjectionYearColumn(): void
  {
    $result = $this->db->query("SHOW COLUMNS FROM proyecciones_ingresos_decision_global LIKE 'projection_year'");
    if ($result instanceof mysqli_result && $result->num_rows > 0) {
      return;
    }
    $this->db->query(
      "ALTER TABLE proyecciones_ingresos_decision_global
       ADD COLUMN projection_year SMALLINT NOT NULL DEFAULT 0 AFTER anio_validacion"
    );
    $this->db->query(
      "UPDATE proyecciones_ingresos_decision_global
       SET projection_year = anio_validacion + 1
       WHERE projection_year = 0"
    );
  }

  private function ensureGlobalDecisionUniqueKey(): void
  {
    $expected = ['area_id', 'anio_validacion', 'projection_year', 'prefijo_cuenta'];
    $current = [];

    $result = $this->db->query("SHOW INDEX FROM proyecciones_ingresos_decision_global WHERE Key_name = 'uq_ingreso_decision_global'");
    if ($result instanceof mysqli_result) {
      while ($row = $result->fetch_assoc()) {
        $seq = (int)($row['Seq_in_index'] ?? 0);
        if ($seq > 0) {
          $current[$seq] = strtolower((string)($row['Column_name'] ?? ''));
        }
      }
    }
    ksort($current, SORT_NUMERIC);
    $currentColumns = array_values($current);

    if ($currentColumns === $expected) {
      return;
    }

    if ($currentColumns !== []) {
      $this->db->query("ALTER TABLE proyecciones_ingresos_decision_global DROP INDEX uq_ingreso_decision_global");
    }
    $this->db->query(
      "ALTER TABLE proyecciones_ingresos_decision_global
       ADD UNIQUE KEY uq_ingreso_decision_global (area_id, anio_validacion, projection_year, prefijo_cuenta)"
    );
  }

  private function normalizePrefix(string $prefix): string
  {
    $clean = preg_replace('/\D+/', '', $prefix) ?? '';
    return substr($clean, 0, 4);
  }
}
