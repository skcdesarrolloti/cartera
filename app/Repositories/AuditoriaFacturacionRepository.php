<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class AuditoriaFacturacionRepository
{
  public function __construct(private mysqli $db) {}

  public function ensureSchema(): void
  {
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_auditoria_facturacion_uploads (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        mes TINYINT NOT NULL,
        source_code VARCHAR(32) NOT NULL,
        source_role VARCHAR(24) NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        total_rows INT NOT NULL DEFAULT 0,
        total_valid_rows INT NOT NULL DEFAULT 0,
        total_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        notes VARCHAR(255) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_area_period (area_id, anio, mes),
        KEY idx_source (source_code)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_auditoria_facturacion_detalle (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        upload_id BIGINT UNSIGNED NOT NULL,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        mes TINYINT NOT NULL,
        source_code VARCHAR(32) NOT NULL,
        source_role VARCHAR(24) NOT NULL,
        row_num INT NOT NULL DEFAULT 0,
        inmueble_ref VARCHAR(120) NOT NULL,
        inmueble_key VARCHAR(120) NOT NULL,
        factura_ref VARCHAR(120) NOT NULL DEFAULT '',
        tercero_nombre VARCHAR(220) NOT NULL DEFAULT '',
        tercero_nit VARCHAR(40) NOT NULL DEFAULT '',
        concepto VARCHAR(220) NOT NULL DEFAULT '',
        estado_tag VARCHAR(24) NOT NULL DEFAULT 'activo',
        valor DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        valor_signed DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        raw_json LONGTEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_area_period (area_id, anio, mes),
        KEY idx_source (source_code, source_role),
        KEY idx_inmueble (inmueble_key),
        KEY idx_factura (factura_ref),
        KEY idx_estado (estado_tag),
        KEY idx_upload (upload_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_auditoria_facturacion_rechazados (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        mes TINYINT NOT NULL,
        source_code VARCHAR(32) NOT NULL,
        row_num INT NOT NULL DEFAULT 0,
        motivo VARCHAR(120) NOT NULL,
        inmueble_ref VARCHAR(120) NOT NULL DEFAULT '',
        factura_ref VARCHAR(120) NOT NULL DEFAULT '',
        valor DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        row_json LONGTEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_area_period (area_id, anio, mes),
        KEY idx_source (source_code)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
  }

  public function createUploadBatch(
    int $areaId,
    int $anio,
    int $mes,
    string $sourceCode,
    string $sourceRole,
    string $fileName,
    int $totalRows,
    int $validRows,
    float $totalAmount,
    string $notes = ''
  ): int {
    $this->ensureSchema();
    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_auditoria_facturacion_uploads
      (area_id, anio, mes, source_code, source_role, file_name, total_rows, total_valid_rows, total_amount, notes)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if ($stmt === false) {
      return 0;
    }
    $safeSourceCode = substr(trim($sourceCode), 0, 32);
    $safeSourceRole = substr(trim($sourceRole), 0, 24);
    $safeFileName = substr(trim($fileName), 0, 255);
    $safeNotes = substr(trim($notes), 0, 255);
    $safeTotalRows = max(0, $totalRows);
    $safeValidRows = max(0, $validRows);
    $stmt->bind_param(
      'iiisssiids',
      $areaId,
      $anio,
      $mes,
      $safeSourceCode,
      $safeSourceRole,
      $safeFileName,
      $safeTotalRows,
      $safeValidRows,
      $totalAmount,
      $safeNotes
    );
    $stmt->execute();
    $insertId = (int)$stmt->insert_id;
    $stmt->close();
    return $insertId;
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   */
  public function replaceDetailRows(
    int $areaId,
    int $anio,
    int $mes,
    string $sourceCode,
    string $sourceRole,
    int $uploadId,
    array $rows
  ): int {
    $this->ensureSchema();
    $safeSourceCode = substr(trim($sourceCode), 0, 32);
    $safeSourceRole = substr(trim($sourceRole), 0, 24);
    $deleteStmt = $this->db->prepare(
      "DELETE FROM finanzas_auditoria_facturacion_detalle
      WHERE area_id = ? AND anio = ? AND mes = ? AND source_code = ?"
    );
    if ($deleteStmt !== false) {
      $deleteStmt->bind_param('iiis', $areaId, $anio, $mes, $safeSourceCode);
      $deleteStmt->execute();
      $deleteStmt->close();
    }
    if ($rows === []) {
      return 0;
    }

    $insertStmt = $this->db->prepare(
      "INSERT INTO finanzas_auditoria_facturacion_detalle
      (upload_id, area_id, anio, mes, source_code, source_role, row_num, inmueble_ref, inmueble_key, factura_ref,
      tercero_nombre, tercero_nit, concepto, estado_tag, valor, valor_signed, raw_json)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if ($insertStmt === false) {
      return 0;
    }

    $inserted = 0;
    foreach ($rows as $row) {
      $rowNum = max(0, (int)($row['row_num'] ?? 0));
      $inmuebleRef = substr(trim((string)($row['inmueble_ref'] ?? '')), 0, 120);
      $inmuebleKey = substr(trim((string)($row['inmueble_key'] ?? '')), 0, 120);
      if ($inmuebleKey === '') {
        continue;
      }
      $facturaRef = substr(trim((string)($row['factura_ref'] ?? '')), 0, 120);
      $terceroNombre = substr(trim((string)($row['tercero_nombre'] ?? '')), 0, 220);
      $terceroNit = substr(trim((string)($row['tercero_nit'] ?? '')), 0, 40);
      $concepto = substr(trim((string)($row['concepto'] ?? '')), 0, 220);
      $estadoTag = substr(trim((string)($row['estado_tag'] ?? 'activo')), 0, 24);
      if ($estadoTag === '') {
        $estadoTag = 'activo';
      }
      $valor = round((float)($row['valor'] ?? 0.0), 2);
      $valorSigned = round((float)($row['valor_signed'] ?? $valor), 2);
      $rawJson = json_encode((array)($row['raw'] ?? []), JSON_UNESCAPED_UNICODE);
      if (!is_string($rawJson)) {
        $rawJson = '{}';
      }

      $insertStmt->bind_param(
        'iiiississsssssdds',
        $uploadId,
        $areaId,
        $anio,
        $mes,
        $safeSourceCode,
        $safeSourceRole,
        $rowNum,
        $inmuebleRef,
        $inmuebleKey,
        $facturaRef,
        $terceroNombre,
        $terceroNit,
        $concepto,
        $estadoTag,
        $valor,
        $valorSigned,
        $rawJson
      );
      $insertStmt->execute();
      $inserted++;
    }

    $insertStmt->close();
    return $inserted;
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   */
  public function replaceRejectedRows(
    int $areaId,
    int $anio,
    int $mes,
    string $sourceCode,
    array $rows
  ): int {
    $this->ensureSchema();
    $safeSourceCode = substr(trim($sourceCode), 0, 32);
    $deleteStmt = $this->db->prepare(
      "DELETE FROM finanzas_auditoria_facturacion_rechazados
      WHERE area_id = ? AND anio = ? AND mes = ? AND source_code = ?"
    );
    if ($deleteStmt !== false) {
      $deleteStmt->bind_param('iiis', $areaId, $anio, $mes, $safeSourceCode);
      $deleteStmt->execute();
      $deleteStmt->close();
    }
    if ($rows === []) {
      return 0;
    }

    $insertStmt = $this->db->prepare(
      "INSERT INTO finanzas_auditoria_facturacion_rechazados
      (area_id, anio, mes, source_code, row_num, motivo, inmueble_ref, factura_ref, valor, row_json)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if ($insertStmt === false) {
      return 0;
    }

    $inserted = 0;
    foreach ($rows as $row) {
      $rowNum = max(0, (int)($row['row_num'] ?? 0));
      $motivo = substr(trim((string)($row['motivo'] ?? 'RECHAZADO')), 0, 120);
      $inmuebleRef = substr(trim((string)($row['inmueble_ref'] ?? '')), 0, 120);
      $facturaRef = substr(trim((string)($row['factura_ref'] ?? '')), 0, 120);
      $valor = round((float)($row['valor'] ?? 0.0), 2);
      $rowJson = json_encode((array)($row['row_data'] ?? []), JSON_UNESCAPED_UNICODE);
      if (!is_string($rowJson)) {
        $rowJson = '{}';
      }

      $insertStmt->bind_param(
        'iiisisssds',
        $areaId,
        $anio,
        $mes,
        $safeSourceCode,
        $rowNum,
        $motivo,
        $inmuebleRef,
        $facturaRef,
        $valor,
        $rowJson
      );
      $insertStmt->execute();
      $inserted++;
    }

    $insertStmt->close();
    return $inserted;
  }

  /**
   * @return array{detail:int,rejected:int,uploads:int}
   */
  public function clearSourcePeriod(int $areaId, int $anio, int $mes, string $sourceCode): array
  {
    $this->ensureSchema();
    $safeSourceCode = substr(trim($sourceCode), 0, 32);
    $detail = 0;
    $rejected = 0;
    $uploads = 0;

    $stmt = $this->db->prepare(
      "DELETE FROM finanzas_auditoria_facturacion_detalle
      WHERE area_id = ? AND anio = ? AND mes = ? AND source_code = ?"
    );
    if ($stmt !== false) {
      $stmt->bind_param('iiis', $areaId, $anio, $mes, $safeSourceCode);
      $stmt->execute();
      $detail = (int)$stmt->affected_rows;
      $stmt->close();
    }

    $stmt = $this->db->prepare(
      "DELETE FROM finanzas_auditoria_facturacion_rechazados
      WHERE area_id = ? AND anio = ? AND mes = ? AND source_code = ?"
    );
    if ($stmt !== false) {
      $stmt->bind_param('iiis', $areaId, $anio, $mes, $safeSourceCode);
      $stmt->execute();
      $rejected = (int)$stmt->affected_rows;
      $stmt->close();
    }

    $stmt = $this->db->prepare(
      "DELETE FROM finanzas_auditoria_facturacion_uploads
      WHERE area_id = ? AND anio = ? AND mes = ? AND source_code = ?"
    );
    if ($stmt !== false) {
      $stmt->bind_param('iiis', $areaId, $anio, $mes, $safeSourceCode);
      $stmt->execute();
      $uploads = (int)$stmt->affected_rows;
      $stmt->close();
    }

    return [
      'detail' => $detail,
      'rejected' => $rejected,
      'uploads' => $uploads,
    ];
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function detailRowsByPeriod(int $areaId, int $anio, int $mes): array
  {
    $this->ensureSchema();
    $stmt = $this->db->prepare(
      "SELECT source_code, source_role, row_num, inmueble_ref, inmueble_key, factura_ref, tercero_nombre, tercero_nit,
              concepto, estado_tag, valor, valor_signed, raw_json
       FROM finanzas_auditoria_facturacion_detalle
       WHERE area_id = ? AND anio = ? AND mes = ?
       ORDER BY source_role ASC, source_code ASC, inmueble_key ASC, row_num ASC"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iii', $areaId, $anio, $mes);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return is_array($rows) ? $rows : [];
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function uploadsByPeriod(int $areaId, int $anio, int $mes): array
  {
    $this->ensureSchema();
    $stmt = $this->db->prepare(
      "SELECT source_code, source_role, file_name, total_rows, total_valid_rows, total_amount, notes, created_at
       FROM finanzas_auditoria_facturacion_uploads
       WHERE area_id = ? AND anio = ? AND mes = ?
       ORDER BY id DESC"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iii', $areaId, $anio, $mes);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return is_array($rows) ? $rows : [];
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function rejectedRowsByPeriod(int $areaId, int $anio, int $mes, int $limit = 300): array
  {
    $this->ensureSchema();
    $safeLimit = max(20, min(5000, $limit));
    $stmt = $this->db->prepare(
      "SELECT source_code, row_num, motivo, inmueble_ref, factura_ref, valor, created_at
       FROM finanzas_auditoria_facturacion_rechazados
       WHERE area_id = ? AND anio = ? AND mes = ?
       ORDER BY id DESC
       LIMIT {$safeLimit}"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iii', $areaId, $anio, $mes);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return is_array($rows) ? $rows : [];
  }
}
