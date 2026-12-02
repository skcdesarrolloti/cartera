<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class CapitalOptimoRepository
{
  public function __construct(private mysqli $db) {}

  public function ensureSchema(): void
  {
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_capital_optimo_inputs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        acciones DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        flujos_anuales DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        tasa_banco_base_pct DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
        spread_ibr_pct DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
        ibr_pct DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
        usar_ibr TINYINT(1) NOT NULL DEFAULT 1,
        beta_u DECIMAL(12,6) NOT NULL DEFAULT 0.000000,
        beta_l_ref DECIMAL(12,6) NOT NULL DEFAULT 0.000000,
        rf_pct DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
        rm_pct DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
        impuesto_pct DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
        deuda_valor DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        patrimonio_valor DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        mercado_fecha_corte VARCHAR(80) NOT NULL DEFAULT '',
        mercado_fuente VARCHAR(255) NOT NULL DEFAULT '',
        notas VARCHAR(500) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_capital_optimo_inputs_area_anio (area_id, anio),
        KEY idx_capital_optimo_inputs_area (area_id),
        KEY idx_capital_optimo_inputs_anio (anio)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $this->ensureInputColumns();

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_capital_optimo_escenarios (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        orden TINYINT UNSIGNED NOT NULL,
        wd_pct DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
        kd_pct DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_capital_optimo_escenario (area_id, anio, orden),
        KEY idx_capital_optimo_escenario_area_anio (area_id, anio)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
  }

  /**
   * @return array<string,mixed>|null
   */
  public function getInputs(int $areaId, int $anio): ?array
  {
    $this->ensureSchema();
    if ($areaId <= 0 || $anio <= 0) {
      return null;
    }
    $stmt = $this->db->prepare($this->buildSelectInputsSql());
    if ($stmt === false) {
      return null;
    }
    $stmt->bind_param('ii', $areaId, $anio);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!is_array($row)) {
      return null;
    }
    $row = $this->normalizeInputRow($row);
    if ($row === null) {
      return null;
    }
    return $row;
  }

  /**
   * @return array<string,mixed>|null
   */
  private function normalizeInputRow(array $row): ?array
  {
    if (!is_array($row)) {
      return null;
    }
    return [
      'area_id' => (int)($row['area_id'] ?? 0),
      'anio' => (int)($row['anio'] ?? 0),
      'acciones' => (float)($row['acciones'] ?? 0.0),
      'flujos_anuales' => (float)($row['flujos_anuales'] ?? 0.0),
      'tasa_banco_base_pct' => (float)($row['tasa_banco_base_pct'] ?? 0.0),
      'spread_ibr_pct' => (float)($row['spread_ibr_pct'] ?? 0.0),
      'ibr_pct' => (float)($row['ibr_pct'] ?? 0.0),
      'usar_ibr' => (int)($row['usar_ibr'] ?? 1),
      'beta_u' => (float)($row['beta_u'] ?? 0.0),
      'beta_l_ref' => (float)($row['beta_l_ref'] ?? 0.0),
      'rf_pct' => (float)($row['rf_pct'] ?? 0.0),
      'rm_pct' => (float)($row['rm_pct'] ?? 0.0),
      'impuesto_pct' => (float)($row['impuesto_pct'] ?? 0.0),
      'deuda_valor' => (float)($row['deuda_valor'] ?? 0.0),
      'patrimonio_valor' => (float)($row['patrimonio_valor'] ?? 0.0),
      'mercado_fecha_corte' => trim((string)($row['mercado_fecha_corte'] ?? '')),
      'mercado_fuente' => trim((string)($row['mercado_fuente'] ?? '')),
      'notas' => trim((string)($row['notas'] ?? '')),
      'updated_at' => trim((string)($row['updated_at'] ?? '')),
    ];
  }

  /**
   * @param array<string,mixed> $data
   */
  public function saveInputs(int $areaId, int $anio, array $data): void
  {
    $this->ensureSchema();
    if ($areaId <= 0 || $anio <= 0) {
      return;
    }
    $acciones = (float)($data['acciones'] ?? 0.0);
    $flujosAnuales = (float)($data['flujos_anuales'] ?? 0.0);
    $tasaBancoBasePct = (float)($data['tasa_banco_base_pct'] ?? 0.0);
    $spreadIbrPct = (float)($data['spread_ibr_pct'] ?? 0.0);
    $ibrPct = (float)($data['ibr_pct'] ?? 0.0);
    $usarIbr = (int)($data['usar_ibr'] ?? 1) === 1 ? 1 : 0;
    $betaU = (float)($data['beta_u'] ?? 0.0);
    $betaLRef = (float)($data['beta_l_ref'] ?? 0.0);
    $rfPct = (float)($data['rf_pct'] ?? 0.0);
    $rmPct = (float)($data['rm_pct'] ?? 0.0);
    $impuestoPct = (float)($data['impuesto_pct'] ?? 0.0);
    $deudaValor = (float)($data['deuda_valor'] ?? 0.0);
    $patrimonioValor = (float)($data['patrimonio_valor'] ?? 0.0);
    $mercadoFechaCorte = trim((string)($data['mercado_fecha_corte'] ?? ''));
    $mercadoFuente = trim((string)($data['mercado_fuente'] ?? ''));
    $notas = trim((string)($data['notas'] ?? ''));

    $stmt = $this->db->prepare($this->buildUpsertInputsSql());
    if ($stmt === false) {
      return;
    }
    $types = '';
    $values = [];
    $this->appendBind($types, $values, 'i', $areaId);
    $this->appendBind($types, $values, 'i', $anio);
    $this->appendBind($types, $values, 'd', $acciones);
    $this->appendBind($types, $values, 'd', $flujosAnuales);
    $this->appendBind($types, $values, 'd', $tasaBancoBasePct);
    $this->appendBind($types, $values, 'd', $spreadIbrPct);
    $this->appendBind($types, $values, 'd', $ibrPct);
    $this->appendBind($types, $values, 'i', $usarIbr);
    $this->appendBind($types, $values, 'd', $betaU);
    if ($this->tableHasColumn('finanzas_capital_optimo_inputs', 'beta_l_ref')) {
      $this->appendBind($types, $values, 'd', $betaLRef);
    }
    $this->appendBind($types, $values, 'd', $rfPct);
    $this->appendBind($types, $values, 'd', $rmPct);
    $this->appendBind($types, $values, 'd', $impuestoPct);
    $this->appendBind($types, $values, 'd', $deudaValor);
    $this->appendBind($types, $values, 'd', $patrimonioValor);
    if ($this->tableHasColumn('finanzas_capital_optimo_inputs', 'mercado_fecha_corte')) {
      $this->appendBind($types, $values, 's', $mercadoFechaCorte);
    }
    if ($this->tableHasColumn('finanzas_capital_optimo_inputs', 'mercado_fuente')) {
      $this->appendBind($types, $values, 's', $mercadoFuente);
    }
    $this->appendBind($types, $values, 's', $notas);
    $stmt->bind_param($types, ...$values);
    $stmt->execute();
    $stmt->close();
  }

  private function appendBind(string &$types, array &$values, string $type, mixed $value): void
  {
    $types .= $type;
    $values[] = $value;
  }

  private function buildSelectInputsSql(): string
  {
    $select = [
      'area_id',
      'anio',
      'acciones',
      'flujos_anuales',
      'tasa_banco_base_pct',
      'spread_ibr_pct',
      'ibr_pct',
      'usar_ibr',
      'beta_u',
    ];
    $select[] = $this->tableHasColumn('finanzas_capital_optimo_inputs', 'beta_l_ref') ? 'beta_l_ref' : '0.0 AS beta_l_ref';
    $select[] = 'rf_pct';
    $select[] = 'rm_pct';
    $select[] = 'impuesto_pct';
    $select[] = 'deuda_valor';
    $select[] = 'patrimonio_valor';
    $select[] = $this->tableHasColumn('finanzas_capital_optimo_inputs', 'mercado_fecha_corte') ? 'mercado_fecha_corte' : "'' AS mercado_fecha_corte";
    $select[] = $this->tableHasColumn('finanzas_capital_optimo_inputs', 'mercado_fuente') ? 'mercado_fuente' : "'' AS mercado_fuente";
    $select[] = 'notas';
    $select[] = $this->tableHasColumn('finanzas_capital_optimo_inputs', 'updated_at') ? 'updated_at' : "'' AS updated_at";
    return "SELECT " . implode(', ', $select)
      . " FROM finanzas_capital_optimo_inputs WHERE area_id = ? AND anio = ? LIMIT 1";
  }

  private function buildUpsertInputsSql(): string
  {
    $cols = [
      'area_id',
      'anio',
      'acciones',
      'flujos_anuales',
      'tasa_banco_base_pct',
      'spread_ibr_pct',
      'ibr_pct',
      'usar_ibr',
      'beta_u',
    ];
    if ($this->tableHasColumn('finanzas_capital_optimo_inputs', 'beta_l_ref')) {
      $cols[] = 'beta_l_ref';
    }
    $cols = array_merge($cols, [
      'rf_pct',
      'rm_pct',
      'impuesto_pct',
      'deuda_valor',
      'patrimonio_valor',
    ]);
    if ($this->tableHasColumn('finanzas_capital_optimo_inputs', 'mercado_fecha_corte')) {
      $cols[] = 'mercado_fecha_corte';
    }
    if ($this->tableHasColumn('finanzas_capital_optimo_inputs', 'mercado_fuente')) {
      $cols[] = 'mercado_fuente';
    }
    $cols[] = 'notas';

    $values = implode(', ', array_fill(0, count($cols), '?'));
    $updates = [];
    foreach ($cols as $col) {
      if ($col === 'area_id' || $col === 'anio') {
        continue;
      }
      $updates[] = "{$col} = VALUES({$col})";
    }
    if ($this->tableHasColumn('finanzas_capital_optimo_inputs', 'updated_at')) {
      $updates[] = "updated_at = CURRENT_TIMESTAMP";
    }
    return "INSERT INTO finanzas_capital_optimo_inputs (" . implode(', ', $cols) . ") "
      . "VALUES ({$values}) ON DUPLICATE KEY UPDATE " . implode(', ', $updates);
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function listEscenarios(int $areaId, int $anio): array
  {
    $this->ensureSchema();
    if ($areaId <= 0 || $anio <= 0) {
      return [];
    }
    $stmt = $this->db->prepare(
      "SELECT orden, wd_pct, kd_pct
       FROM finanzas_capital_optimo_escenarios
       WHERE area_id = ? AND anio = ?
       ORDER BY orden ASC"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('ii', $areaId, $anio);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $out = [];
    foreach ($rows as $row) {
      $out[] = [
        'orden' => (int)($row['orden'] ?? 0),
        'wd_pct' => (float)($row['wd_pct'] ?? 0.0),
        'kd_pct' => (float)($row['kd_pct'] ?? 0.0),
      ];
    }
    return $out;
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   */
  public function saveEscenarios(int $areaId, int $anio, array $rows): void
  {
    $this->ensureSchema();
    if ($areaId <= 0 || $anio <= 0) {
      return;
    }

    $this->db->begin_transaction();
    try {
      $deleteStmt = $this->db->prepare("DELETE FROM finanzas_capital_optimo_escenarios WHERE area_id = ? AND anio = ?");
      if ($deleteStmt !== false) {
        $deleteStmt->bind_param('ii', $areaId, $anio);
        $deleteStmt->execute();
        $deleteStmt->close();
      }

      $stmt = $this->db->prepare(
        "INSERT INTO finanzas_capital_optimo_escenarios (area_id, anio, orden, wd_pct, kd_pct)
         VALUES (?, ?, ?, ?, ?)"
      );
      if ($stmt !== false) {
        foreach ($rows as $row) {
          $orden = (int)($row['orden'] ?? 0);
          $wdPct = (float)($row['wd_pct'] ?? 0.0);
          $kdPct = (float)($row['kd_pct'] ?? 0.0);
          $stmt->bind_param('iiidd', $areaId, $anio, $orden, $wdPct, $kdPct);
          $stmt->execute();
        }
        $stmt->close();
      }
      $this->db->commit();
    } catch (\Throwable $e) {
      $this->db->rollback();
    }
  }

  private function ensureInputColumns(): void
  {
    $columns = [
      'created_at' => "TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER notas",
      'updated_at' => "TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at",
      'beta_l_ref' => "DECIMAL(12,6) NOT NULL DEFAULT 0.000000 AFTER beta_u",
      'mercado_fecha_corte' => "VARCHAR(80) NOT NULL DEFAULT '' AFTER patrimonio_valor",
      'mercado_fuente' => "VARCHAR(255) NOT NULL DEFAULT '' AFTER mercado_fecha_corte",
    ];
    foreach ($columns as $name => $ddl) {
      if ($this->tableHasColumn('finanzas_capital_optimo_inputs', $name)) {
        continue;
      }
      $this->db->query("ALTER TABLE finanzas_capital_optimo_inputs ADD COLUMN {$name} {$ddl}");
    }
  }

  private function tableHasColumn(string $table, string $column): bool
  {
    $escapedTable = $this->db->real_escape_string($table);
    $escapedColumn = $this->db->real_escape_string($column);
    $result = $this->db->query("SHOW COLUMNS FROM `{$escapedTable}` LIKE '{$escapedColumn}'");
    if ($result === false) {
      return false;
    }
    $found = $result->num_rows > 0;
    $result->free();
    return $found;
  }
}
