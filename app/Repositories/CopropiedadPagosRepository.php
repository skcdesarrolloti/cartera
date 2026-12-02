<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class CopropiedadPagosRepository
{
  public function __construct(private mysqli $db) {}

  public function ensureSchema(): void
  {
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_coprop_giros_uploads (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        mes TINYINT NOT NULL,
        source_type VARCHAR(20) NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        total_rows INT NOT NULL DEFAULT 0,
        total_valid_rows INT NOT NULL DEFAULT 0,
        total_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        notes VARCHAR(255) NULL,
        source_account VARCHAR(80) NOT NULL DEFAULT '',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_area_periodo_source (area_id, anio, mes, source_type),
        KEY idx_created_at (created_at)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_coprop_giros_detalle (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        upload_id BIGINT UNSIGNED NOT NULL,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        mes TINYINT NOT NULL,
        source_type VARCHAR(20) NOT NULL,
        inmueble_ref VARCHAR(80) NOT NULL,
        inmueble_key VARCHAR(80) NOT NULL,
        copropiedad_nombre VARCHAR(220) NOT NULL,
        tercero_nombre VARCHAR(220) NULL,
        valor DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        nit VARCHAR(32) NULL,
        cuenta VARCHAR(64) NULL,
        tipo_cuenta VARCHAR(32) NULL,
        banco VARCHAR(120) NULL,
        source_account VARCHAR(80) NOT NULL DEFAULT '',
        tercero_key VARCHAR(120) NOT NULL DEFAULT '',
        raw_json LONGTEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_area_periodo_source (area_id, anio, mes, source_type),
        KEY idx_inmueble_key (inmueble_key),
        KEY idx_upload_id (upload_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_coprop_giros_resumen (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        mes TINYINT NOT NULL,
        copro_key VARCHAR(120) NOT NULL,
        nit VARCHAR(32) NULL,
        copropiedad_nombre VARCHAR(220) NOT NULL,
        total_giro DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        inmuebles_count INT NOT NULL DEFAULT 0,
        promedio_inmueble DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        incremento_anual_pct DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
        incremento_estado VARCHAR(20) NOT NULL DEFAULT 'sin_base',
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_area_periodo_copro (area_id, anio, mes, copro_key),
        KEY idx_area_periodo (area_id, anio, mes),
        KEY idx_total_giro (total_giro)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_coprop_giros_rechazados (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        mes TINYINT NOT NULL,
        source_type VARCHAR(20) NOT NULL,
        fila_num INT NOT NULL DEFAULT 0,
        motivo VARCHAR(120) NOT NULL,
        inmueble_ref VARCHAR(80) NULL,
        copropiedad_nombre VARCHAR(220) NULL,
        nit VARCHAR(32) NULL,
        valor DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        source_account VARCHAR(80) NOT NULL DEFAULT '',
        row_json LONGTEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_area_periodo_source (area_id, anio, mes, source_type),
        KEY idx_fila_num (fila_num)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $this->ensureColumn(
      'finanzas_coprop_giros_uploads',
      'source_account',
      "VARCHAR(80) NOT NULL DEFAULT '' AFTER notes"
    );
    $this->ensureColumn(
      'finanzas_coprop_giros_detalle',
      'source_account',
      "VARCHAR(80) NOT NULL DEFAULT '' AFTER banco"
    );
    $this->ensureColumn(
      'finanzas_coprop_giros_detalle',
      'tercero_key',
      "VARCHAR(120) NOT NULL DEFAULT '' AFTER source_account"
    );
    $this->ensureColumn(
      'finanzas_coprop_giros_rechazados',
      'source_account',
      "VARCHAR(80) NOT NULL DEFAULT '' AFTER valor"
    );

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_coprop_smtp_config (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        enabled TINYINT(1) NOT NULL DEFAULT 0,
        smtp_host VARCHAR(180) NOT NULL,
        smtp_port INT NOT NULL DEFAULT 587,
        smtp_encryption VARCHAR(10) NOT NULL DEFAULT 'tls',
        smtp_username VARCHAR(180) NOT NULL,
        smtp_password VARCHAR(255) NOT NULL,
        from_name VARCHAR(180) NOT NULL,
        from_email VARCHAR(180) NOT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_area (area_id),
        KEY idx_updated_at (updated_at)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $this->ensureColumn(
      'finanzas_coprop_smtp_config',
      'auto_enabled',
      "TINYINT(1) NOT NULL DEFAULT 0 AFTER enabled"
    );
    $this->ensureColumn(
      'finanzas_coprop_smtp_config',
      'auto_interval_minutes',
      "INT NOT NULL DEFAULT 5 AFTER auto_enabled"
    );
    $this->ensureColumn(
      'finanzas_coprop_smtp_config',
      'auto_batch_limit',
      "INT NOT NULL DEFAULT 10 AFTER auto_interval_minutes"
    );
    $this->ensureColumn(
      'finanzas_coprop_smtp_config',
      'auto_last_run',
      "DATETIME NULL AFTER auto_batch_limit"
    );
    $this->ensureColumn(
      'finanzas_coprop_smtp_config',
      'auto_next_run',
      "DATETIME NULL AFTER auto_last_run"
    );

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_coprop_email_queue (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        mes TINYINT NOT NULL,
        copro_key VARCHAR(120) NOT NULL,
        copropiedad_nombre VARCHAR(220) NOT NULL,
        nit VARCHAR(32) NULL,
        to_email VARCHAR(180) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        message_text LONGTEXT NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        scheduled_at DATETIME NOT NULL,
        sent_at DATETIME NULL,
        attempts INT NOT NULL DEFAULT 0,
        last_error VARCHAR(255) NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_period_copro (area_id, anio, mes, copro_key),
        KEY idx_status_schedule (status, scheduled_at),
        KEY idx_area_period (area_id, anio, mes)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_coprop_administraciones_master (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        id_admon VARCHAR(32) NULL,
        nit_admin VARCHAR(32) NULL,
        nom_admin VARCHAR(220) NOT NULL,
        dir_admin VARCHAR(255) NULL,
        tel_admin VARCHAR(64) NULL,
        correo_ad VARCHAR(180) NULL,
        email2 VARCHAR(180) NULL,
        email3 VARCHAR(180) NULL,
        email4 VARCHAR(180) NULL,
        nom_banco VARCHAR(120) NULL,
        nom_ciudad VARCHAR(120) NULL,
        descripcion_dia VARCHAR(180) NULL,
        nom_tipo_pago VARCHAR(120) NULL,
        nom_administrador VARCHAR(180) NULL,
        tipo_pago_admon VARCHAR(32) NULL,
        dia_pago_adm VARCHAR(32) NULL,
        girara_admon VARCHAR(220) NULL,
        nitaa_admon VARCHAR(32) NULL,
        banco_code VARCHAR(32) NULL,
        tipo_cuenta_admi VARCHAR(32) NULL,
        raw_json LONGTEXT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_area (area_id),
        KEY idx_nit_admin (nit_admin),
        KEY idx_nom_admin (nom_admin)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_coprop_anticipos (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        mes TINYINT NOT NULL,
        admin_key VARCHAR(120) NOT NULL,
        admin_nombre VARCHAR(220) NOT NULL,
        nit_admin VARCHAR(32) NULL,
        score_riesgo DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        score_fidelidad DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        cupo_sugerido DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
        monto_aprobado DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        motivo VARCHAR(255) NULL,
        ventana_anticipo VARCHAR(80) NULL,
        decided_by VARCHAR(120) NULL,
        decided_at DATETIME NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_area_period_admin (area_id, anio, mes, admin_key),
        KEY idx_area_period_estado (area_id, anio, mes, estado),
        KEY idx_admin_nombre (admin_nombre)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_coprop_anticipos_log (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        mes TINYINT NOT NULL,
        admin_key VARCHAR(120) NOT NULL,
        admin_nombre VARCHAR(220) NOT NULL,
        accion VARCHAR(40) NOT NULL,
        estado VARCHAR(20) NOT NULL,
        monto_aprobado DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        motivo VARCHAR(255) NULL,
        actor VARCHAR(120) NULL,
        payload_json LONGTEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_area_period (area_id, anio, mes),
        KEY idx_admin_key (admin_key),
        KEY idx_created_at (created_at)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_coprop_anticipos_insumos (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        mes TINYINT NOT NULL,
        admin_key VARCHAR(120) NOT NULL,
        admin_nombre VARCHAR(220) NOT NULL,
        nit_admin VARCHAR(32) NULL,
        canon_mensual DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        fecha_inicio DATE NULL,
        fecha_fin DATE NULL,
        tiene_siniestro TINYINT(1) NOT NULL DEFAULT 0,
        notas VARCHAR(255) NULL,
        updated_by VARCHAR(120) NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_area_period_admin (area_id, anio, mes, admin_key),
        KEY idx_area_period (area_id, anio, mes),
        KEY idx_admin_nombre (admin_nombre)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $this->ensureColumn(
      'finanzas_coprop_anticipos_insumos',
      'inmuebles_siniestro',
      "INT NOT NULL DEFAULT 0 AFTER tiene_siniestro"
    );
    $this->ensureColumn(
      'finanzas_coprop_anticipos_insumos',
      'valor_afectado_siniestro',
      "DECIMAL(18,2) NOT NULL DEFAULT 0.00 AFTER inmuebles_siniestro"
    );
    $this->ensureColumn(
      'finanzas_coprop_anticipos_insumos',
      'inmuebles_nuevos',
      "INT NOT NULL DEFAULT 0 AFTER valor_afectado_siniestro"
    );

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_coprop_terceros_catalogo (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        tercero_key VARCHAR(120) NOT NULL,
        tipo_tercero VARCHAR(30) NOT NULL,
        nombre_referencia VARCHAR(220) NULL,
        nit VARCHAR(32) NULL,
        cuenta VARCHAR(64) NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_area_tercero (area_id, tercero_key),
        KEY idx_area_tipo (area_id, tipo_tercero)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
  }

  private function ensureColumn(string $table, string $column, string $definition): void
  {
    $safeTable = trim($table);
    $safeColumn = trim($column);
    if ($safeTable === '' || $safeColumn === '') {
      return;
    }
    $exists = $this->db->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeColumn}'");
    if ($exists instanceof \mysqli_result && $exists->num_rows > 0) {
      $exists->free();
      return;
    }
    if ($exists instanceof \mysqli_result) {
      $exists->free();
    }
    $this->db->query("ALTER TABLE `{$safeTable}` ADD COLUMN `{$safeColumn}` {$definition}");
  }

  public function createUploadBatch(
    int $areaId,
    int $anio,
    int $mes,
    string $sourceType,
    string $fileName,
    int $totalRows,
    int $validRows,
    float $totalAmount,
    string $notes = '',
    string $sourceAccount = ''
  ): int {
    $this->ensureSchema();
    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_coprop_giros_uploads
       (area_id, anio, mes, source_type, file_name, total_rows, total_valid_rows, total_amount, notes, source_account)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if ($stmt === false) {
      return 0;
    }
    $safeSource = substr(trim($sourceType), 0, 20);
    $safeFileName = substr(trim($fileName), 0, 255);
    $safeNotes = substr(trim($notes), 0, 255);
    $safeSourceAccount = substr(trim($sourceAccount), 0, 80);
    $totalRows = max(0, $totalRows);
    $validRows = max(0, $validRows);
    $stmt->bind_param(
      'iiissiidss',
      $areaId,
      $anio,
      $mes,
      $safeSource,
      $safeFileName,
      $totalRows,
      $validRows,
      $totalAmount,
      $safeNotes,
      $safeSourceAccount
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
    string $sourceType,
    int $uploadId,
    array $rows,
    string $sourceAccount = ''
  ): int {
    $this->ensureSchema();
    $safeSource = substr(trim($sourceType), 0, 20);
    $safeSourceAccount = substr(trim($sourceAccount), 0, 80);
    $deleteStmt = $this->db->prepare(
      "DELETE FROM finanzas_coprop_giros_detalle
       WHERE area_id = ? AND anio = ? AND mes = ? AND source_type = ? AND source_account = ?"
    );
    if ($deleteStmt !== false) {
      $deleteStmt->bind_param('iiiss', $areaId, $anio, $mes, $safeSource, $safeSourceAccount);
      $deleteStmt->execute();
      $deleteStmt->close();
    }

    if ($rows === []) {
      return 0;
    }

    $insertStmt = $this->db->prepare(
      "INSERT INTO finanzas_coprop_giros_detalle
       (upload_id, area_id, anio, mes, source_type, inmueble_ref, inmueble_key, copropiedad_nombre,
        tercero_nombre, valor, nit, cuenta, tipo_cuenta, banco, source_account, tercero_key, raw_json)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if ($insertStmt === false) {
      return 0;
    }

    $inserted = 0;
    foreach ($rows as $row) {
      $inmuebleRef = substr(trim((string)($row['inmueble_ref'] ?? '')), 0, 80);
      $inmuebleKey = substr(trim((string)($row['inmueble_key'] ?? '')), 0, 80);
      $copropiedad = substr(trim((string)($row['copropiedad_nombre'] ?? '')), 0, 220);
      if ($inmuebleKey === '' || $copropiedad === '') {
        continue;
      }

      $tercero = substr(trim((string)($row['tercero_nombre'] ?? '')), 0, 220);
      $nit = substr(trim((string)($row['nit'] ?? '')), 0, 32);
      $cuenta = substr(trim((string)($row['cuenta'] ?? '')), 0, 64);
      $tipoCuenta = substr(trim((string)($row['tipo_cuenta'] ?? '')), 0, 32);
      $banco = substr(trim((string)($row['banco'] ?? '')), 0, 120);
      $terceroKey = substr(trim((string)($row['tercero_key'] ?? '')), 0, 120);
      $valor = round((float)($row['valor'] ?? 0.0), 2);
      $rawJson = json_encode((array)($row['raw'] ?? []), JSON_UNESCAPED_UNICODE);
      if (!is_string($rawJson)) {
        $rawJson = '{}';
      }

      $insertStmt->bind_param(
        'iiiisssssdsssssss',
        $uploadId,
        $areaId,
        $anio,
        $mes,
        $safeSource,
        $inmuebleRef,
        $inmuebleKey,
        $copropiedad,
        $tercero,
        $valor,
        $nit,
        $cuenta,
        $tipoCuenta,
        $banco,
        $safeSourceAccount,
        $terceroKey,
        $rawJson
      );
      $insertStmt->execute();
      $inserted++;
    }
    $insertStmt->close();

    return $inserted;
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function detailRowsBySource(int $areaId, int $anio, int $mes, string $sourceType): array
  {
    $this->ensureSchema();
    $safeSource = substr(trim($sourceType), 0, 20);
    $stmt = $this->db->prepare(
      "SELECT inmueble_ref, inmueble_key, copropiedad_nombre, tercero_nombre, valor, nit, cuenta, tipo_cuenta, banco, raw_json
       , source_account, tercero_key
       FROM finanzas_coprop_giros_detalle
       WHERE area_id = ? AND anio = ? AND mes = ? AND source_type = ?
       ORDER BY copropiedad_nombre ASC, inmueble_ref ASC"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iiis', $areaId, $anio, $mes, $safeSource);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $out[] = [
        'inmueble_ref' => trim((string)($row['inmueble_ref'] ?? '')),
        'inmueble_key' => trim((string)($row['inmueble_key'] ?? '')),
        'copropiedad_nombre' => trim((string)($row['copropiedad_nombre'] ?? '')),
        'tercero_nombre' => trim((string)($row['tercero_nombre'] ?? '')),
        'valor' => (float)($row['valor'] ?? 0),
        'nit' => trim((string)($row['nit'] ?? '')),
        'cuenta' => trim((string)($row['cuenta'] ?? '')),
        'tipo_cuenta' => trim((string)($row['tipo_cuenta'] ?? '')),
        'banco' => trim((string)($row['banco'] ?? '')),
        'source_account' => trim((string)($row['source_account'] ?? '')),
        'tercero_key' => trim((string)($row['tercero_key'] ?? '')),
        'raw_json' => trim((string)($row['raw_json'] ?? '')),
      ];
    }

    return $out;
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   */
  public function replaceSummaryRows(int $areaId, int $anio, int $mes, array $rows): int
  {
    $this->ensureSchema();
    $deleteStmt = $this->db->prepare(
      "DELETE FROM finanzas_coprop_giros_resumen
       WHERE area_id = ? AND anio = ? AND mes = ?"
    );
    if ($deleteStmt !== false) {
      $deleteStmt->bind_param('iii', $areaId, $anio, $mes);
      $deleteStmt->execute();
      $deleteStmt->close();
    }

    if ($rows === []) {
      return 0;
    }

    $insertStmt = $this->db->prepare(
      "INSERT INTO finanzas_coprop_giros_resumen
       (area_id, anio, mes, copro_key, nit, copropiedad_nombre, total_giro, inmuebles_count,
        promedio_inmueble, incremento_anual_pct, incremento_estado)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if ($insertStmt === false) {
      return 0;
    }

    $inserted = 0;
    foreach ($rows as $row) {
      $coproKey = substr(trim((string)($row['copro_key'] ?? '')), 0, 120);
      $nit = substr(trim((string)($row['nit'] ?? '')), 0, 32);
      $copropiedad = substr(trim((string)($row['copropiedad_nombre'] ?? '')), 0, 220);
      if ($coproKey === '' || $copropiedad === '') {
        continue;
      }
      $totalGiro = round((float)($row['total_giro'] ?? 0.0), 2);
      $inmueblesCount = max(0, (int)($row['inmuebles_count'] ?? 0));
      $promedio = round((float)($row['promedio_inmueble'] ?? 0.0), 2);
      $incremento = round((float)($row['incremento_anual_pct'] ?? 0.0), 4);
      $incrementoEstado = substr(trim((string)($row['incremento_estado'] ?? 'sin_base')), 0, 20);

      $insertStmt->bind_param(
        'iiisssdidds',
        $areaId,
        $anio,
        $mes,
        $coproKey,
        $nit,
        $copropiedad,
        $totalGiro,
        $inmueblesCount,
        $promedio,
        $incremento,
        $incrementoEstado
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
    string $sourceType,
    array $rows,
    string $sourceAccount = ''
  ): int {
    $this->ensureSchema();
    $safeSource = substr(trim($sourceType), 0, 20);
    $safeSourceAccount = substr(trim($sourceAccount), 0, 80);
    $deleteStmt = $this->db->prepare(
      "DELETE FROM finanzas_coprop_giros_rechazados
       WHERE area_id = ? AND anio = ? AND mes = ? AND source_type = ? AND source_account = ?"
    );
    if ($deleteStmt !== false) {
      $deleteStmt->bind_param('iiiss', $areaId, $anio, $mes, $safeSource, $safeSourceAccount);
      $deleteStmt->execute();
      $deleteStmt->close();
    }

    if ($rows === []) {
      return 0;
    }

    $insertStmt = $this->db->prepare(
      "INSERT INTO finanzas_coprop_giros_rechazados
       (area_id, anio, mes, source_type, fila_num, motivo, inmueble_ref, copropiedad_nombre, nit, valor, source_account, row_json)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if ($insertStmt === false) {
      return 0;
    }

    $inserted = 0;
    foreach ($rows as $row) {
      $filaNum = max(0, (int)($row['fila_num'] ?? 0));
      $motivo = substr(trim((string)($row['motivo'] ?? 'RECHAZADA')), 0, 120);
      $inmuebleRef = substr(trim((string)($row['inmueble_ref'] ?? '')), 0, 80);
      $copropiedad = substr(trim((string)($row['copropiedad_nombre'] ?? '')), 0, 220);
      $nit = substr(trim((string)($row['nit'] ?? '')), 0, 32);
      $valor = round((float)($row['valor'] ?? 0.0), 2);
      $rowJson = json_encode((array)($row['row_data'] ?? []), JSON_UNESCAPED_UNICODE);
      if (!is_string($rowJson)) {
        $rowJson = '{}';
      }
      $insertStmt->bind_param(
        'iiisissssdss',
        $areaId,
        $anio,
        $mes,
        $safeSource,
        $filaNum,
        $motivo,
        $inmuebleRef,
        $copropiedad,
        $nit,
        $valor,
        $safeSourceAccount,
        $rowJson
      );
      $insertStmt->execute();
      $inserted++;
    }
    $insertStmt->close();
    return $inserted;
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function rejectedRows(int $areaId, int $anio, int $mes, string $sourceType, int $limit = 5000): array
  {
    $this->ensureSchema();
    $safeSource = substr(trim($sourceType), 0, 20);
    $safeLimit = max(50, min(20000, $limit));
    $stmt = $this->db->prepare(
      "SELECT fila_num, motivo, inmueble_ref, copropiedad_nombre, nit, valor, row_json, created_at
       FROM finanzas_coprop_giros_rechazados
       WHERE area_id = ? AND anio = ? AND mes = ? AND source_type = ?
       ORDER BY fila_num ASC, id ASC
       LIMIT {$safeLimit}"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iiis', $areaId, $anio, $mes, $safeSource);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $out[] = [
        'fila_num' => (int)($row['fila_num'] ?? 0),
        'motivo' => trim((string)($row['motivo'] ?? '')),
        'inmueble_ref' => trim((string)($row['inmueble_ref'] ?? '')),
        'copropiedad_nombre' => trim((string)($row['copropiedad_nombre'] ?? '')),
        'nit' => trim((string)($row['nit'] ?? '')),
        'valor' => (float)($row['valor'] ?? 0),
        'row_json' => trim((string)($row['row_json'] ?? '')),
        'created_at' => trim((string)($row['created_at'] ?? '')),
      ];
    }
    return $out;
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function summaryRows(int $areaId, int $anio, int $mes): array
  {
    $this->ensureSchema();
    $stmt = $this->db->prepare(
      "SELECT copro_key, nit, copropiedad_nombre, total_giro, inmuebles_count, promedio_inmueble,
              incremento_anual_pct, incremento_estado, updated_at
       FROM finanzas_coprop_giros_resumen
       WHERE area_id = ? AND anio = ? AND mes = ?
       ORDER BY total_giro DESC, copropiedad_nombre ASC"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iii', $areaId, $anio, $mes);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $out[] = [
        'copro_key' => trim((string)($row['copro_key'] ?? '')),
        'nit' => trim((string)($row['nit'] ?? '')),
        'copropiedad_nombre' => trim((string)($row['copropiedad_nombre'] ?? '')),
        'total_giro' => (float)($row['total_giro'] ?? 0),
        'inmuebles_count' => (int)($row['inmuebles_count'] ?? 0),
        'promedio_inmueble' => (float)($row['promedio_inmueble'] ?? 0),
        'incremento_anual_pct' => (float)($row['incremento_anual_pct'] ?? 0),
        'incremento_estado' => trim((string)($row['incremento_estado'] ?? 'sin_base')),
        'updated_at' => trim((string)($row['updated_at'] ?? '')),
      ];
    }
    return $out;
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function uploadHistory(int $areaId, int $anio, int $mes, int $limit = 20): array
  {
    $this->ensureSchema();
    $safeLimit = max(5, min(100, $limit));
    $stmt = $this->db->prepare(
      "SELECT id, source_type, file_name, total_rows, total_valid_rows, total_amount, notes, source_account, created_at
       FROM finanzas_coprop_giros_uploads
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

    $out = [];
    foreach ($rows as $row) {
      $out[] = [
        'id' => (int)($row['id'] ?? 0),
        'source_type' => trim((string)($row['source_type'] ?? '')),
        'file_name' => trim((string)($row['file_name'] ?? '')),
        'total_rows' => (int)($row['total_rows'] ?? 0),
        'total_valid_rows' => (int)($row['total_valid_rows'] ?? 0),
        'total_amount' => (float)($row['total_amount'] ?? 0),
        'notes' => trim((string)($row['notes'] ?? '')),
        'source_account' => trim((string)($row['source_account'] ?? '')),
        'created_at' => trim((string)($row['created_at'] ?? '')),
      ];
    }
    return $out;
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function detailRowsBySourceAndAccount(int $areaId, int $anio, int $mes, string $sourceType, string $sourceAccount): array
  {
    $this->ensureSchema();
    $safeSource = substr(trim($sourceType), 0, 20);
    $safeAccount = substr(trim($sourceAccount), 0, 80);
    $stmt = $this->db->prepare(
      "SELECT inmueble_ref, inmueble_key, copropiedad_nombre, tercero_nombre, valor, nit, cuenta, tipo_cuenta, banco, source_account, tercero_key, raw_json
       FROM finanzas_coprop_giros_detalle
       WHERE area_id = ? AND anio = ? AND mes = ? AND source_type = ? AND source_account = ?"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iiiss', $areaId, $anio, $mes, $safeSource, $safeAccount);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return is_array($rows) ? $rows : [];
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function tercerosCatalogo(int $areaId, int $limit = 2000): array
  {
    $this->ensureSchema();
    $safeLimit = max(50, min(10000, $limit));
    $stmt = $this->db->prepare(
      "SELECT tercero_key, tipo_tercero, nombre_referencia, nit, cuenta, updated_at
       FROM finanzas_coprop_terceros_catalogo
       WHERE area_id = ?
       ORDER BY tipo_tercero ASC, nombre_referencia ASC
       LIMIT {$safeLimit}"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return is_array($rows) ? $rows : [];
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   */
  public function upsertTercerosCatalogo(int $areaId, array $rows): int
  {
    $this->ensureSchema();
    if ($rows === []) {
      return 0;
    }
    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_coprop_terceros_catalogo
       (area_id, tercero_key, tipo_tercero, nombre_referencia, nit, cuenta)
       VALUES (?, ?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE
         tipo_tercero = VALUES(tipo_tercero),
         nombre_referencia = VALUES(nombre_referencia),
         nit = VALUES(nit),
         cuenta = VALUES(cuenta)"
    );
    if ($stmt === false) {
      return 0;
    }
    $saved = 0;
    foreach ($rows as $row) {
      $key = substr(trim((string)($row['tercero_key'] ?? '')), 0, 120);
      $tipo = substr(trim((string)($row['tipo_tercero'] ?? 'tercero')), 0, 30);
      $nombre = substr(trim((string)($row['nombre_referencia'] ?? '')), 0, 220);
      $nit = substr(trim((string)($row['nit'] ?? '')), 0, 32);
      $cuenta = substr(trim((string)($row['cuenta'] ?? '')), 0, 64);
      if ($key === '') {
        continue;
      }
      $stmt->bind_param('isssss', $areaId, $key, $tipo, $nombre, $nit, $cuenta);
      $stmt->execute();
      $saved++;
    }
    $stmt->close();
    return $saved;
  }

  /**
   * @return array<string,int>
   */
  public function clearSourcePeriod(int $areaId, int $anio, int $mes, string $sourceType): array
  {
    $this->ensureSchema();
    $safeSource = substr(trim($sourceType), 0, 20);
    $counts = [
      'uploads' => 0,
      'detail' => 0,
      'rejected' => 0,
    ];

    $deleteUploads = $this->db->prepare(
      "DELETE FROM finanzas_coprop_giros_uploads
       WHERE area_id = ? AND anio = ? AND mes = ? AND source_type = ?"
    );
    if ($deleteUploads !== false) {
      $deleteUploads->bind_param('iiis', $areaId, $anio, $mes, $safeSource);
      $deleteUploads->execute();
      $counts['uploads'] = max(0, (int)$deleteUploads->affected_rows);
      $deleteUploads->close();
    }

    $deleteDetail = $this->db->prepare(
      "DELETE FROM finanzas_coprop_giros_detalle
       WHERE area_id = ? AND anio = ? AND mes = ? AND source_type = ?"
    );
    if ($deleteDetail !== false) {
      $deleteDetail->bind_param('iiis', $areaId, $anio, $mes, $safeSource);
      $deleteDetail->execute();
      $counts['detail'] = max(0, (int)$deleteDetail->affected_rows);
      $deleteDetail->close();
    }

    $deleteRejected = $this->db->prepare(
      "DELETE FROM finanzas_coprop_giros_rechazados
       WHERE area_id = ? AND anio = ? AND mes = ? AND source_type = ?"
    );
    if ($deleteRejected !== false) {
      $deleteRejected->bind_param('iiis', $areaId, $anio, $mes, $safeSource);
      $deleteRejected->execute();
      $counts['rejected'] = max(0, (int)$deleteRejected->affected_rows);
      $deleteRejected->close();
    }

    return $counts;
  }

  /**
   * @return array<string,int>
   */
  public function clearSourceYear(int $areaId, int $anio, string $sourceType): array
  {
    $this->ensureSchema();
    $safeSource = substr(trim($sourceType), 0, 20);
    $counts = [
      'uploads' => 0,
      'detail' => 0,
      'rejected' => 0,
    ];

    $deleteUploads = $this->db->prepare(
      "DELETE FROM finanzas_coprop_giros_uploads
       WHERE area_id = ? AND anio = ? AND source_type = ?"
    );
    if ($deleteUploads !== false) {
      $deleteUploads->bind_param('iis', $areaId, $anio, $safeSource);
      $deleteUploads->execute();
      $counts['uploads'] = max(0, (int)$deleteUploads->affected_rows);
      $deleteUploads->close();
    }

    $deleteDetail = $this->db->prepare(
      "DELETE FROM finanzas_coprop_giros_detalle
       WHERE area_id = ? AND anio = ? AND source_type = ?"
    );
    if ($deleteDetail !== false) {
      $deleteDetail->bind_param('iis', $areaId, $anio, $safeSource);
      $deleteDetail->execute();
      $counts['detail'] = max(0, (int)$deleteDetail->affected_rows);
      $deleteDetail->close();
    }

    $deleteRejected = $this->db->prepare(
      "DELETE FROM finanzas_coprop_giros_rechazados
       WHERE area_id = ? AND anio = ? AND source_type = ?"
    );
    if ($deleteRejected !== false) {
      $deleteRejected->bind_param('iis', $areaId, $anio, $safeSource);
      $deleteRejected->execute();
      $counts['rejected'] = max(0, (int)$deleteRejected->affected_rows);
      $deleteRejected->close();
    }

    return $counts;
  }

  /**
   * @return array<string,float>
   */
  public function previousYearTotalsByCopro(int $areaId, int $anio, int $mes): array
  {
    $this->ensureSchema();
    $prevYear = $anio - 1;
    if ($prevYear < 1900) {
      return [];
    }
    $stmt = $this->db->prepare(
      "SELECT copro_key, total_giro
       FROM finanzas_coprop_giros_resumen
       WHERE area_id = ? AND anio = ? AND mes = ?"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iii', $areaId, $prevYear, $mes);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $map = [];
    foreach ($rows as $row) {
      $key = trim((string)($row['copro_key'] ?? ''));
      if ($key === '') {
        continue;
      }
      $map[$key] = (float)($row['total_giro'] ?? 0);
    }
    return $map;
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
      "SELECT DISTINCT anio
       FROM finanzas_coprop_giros_resumen
       WHERE area_id = ?
       ORDER BY anio DESC"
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
    if ($years === []) {
      $years[] = (int)date('Y');
    }
    rsort($years, SORT_NUMERIC);
    return array_values(array_unique($years));
  }

  /**
   * @return array<string,mixed>
   */
  public function smtpConfig(int $areaId): array
  {
    $this->ensureSchema();
    if ($areaId <= 0) {
      return [];
    }
    $stmt = $this->db->prepare(
      "SELECT enabled, smtp_host, smtp_port, smtp_encryption, smtp_username, smtp_password, from_name, from_email,
              auto_enabled, auto_interval_minutes, auto_batch_limit, auto_last_run, auto_next_run, updated_at
       FROM finanzas_coprop_smtp_config
       WHERE area_id = ?
       LIMIT 1"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!is_array($row)) {
      return [];
    }
    return [
      'enabled' => (int)($row['enabled'] ?? 0),
      'smtp_host' => trim((string)($row['smtp_host'] ?? '')),
      'smtp_port' => (int)($row['smtp_port'] ?? 587),
      'smtp_encryption' => trim((string)($row['smtp_encryption'] ?? 'tls')),
      'smtp_username' => trim((string)($row['smtp_username'] ?? '')),
      'smtp_password' => trim((string)($row['smtp_password'] ?? '')),
      'from_name' => trim((string)($row['from_name'] ?? '')),
      'from_email' => trim((string)($row['from_email'] ?? '')),
      'auto_enabled' => (int)($row['auto_enabled'] ?? 0),
      'auto_interval_minutes' => (int)($row['auto_interval_minutes'] ?? 5),
      'auto_batch_limit' => (int)($row['auto_batch_limit'] ?? 10),
      'auto_last_run' => trim((string)($row['auto_last_run'] ?? '')),
      'auto_next_run' => trim((string)($row['auto_next_run'] ?? '')),
      'updated_at' => trim((string)($row['updated_at'] ?? '')),
    ];
  }

  public function saveSmtpConfig(
    int $areaId,
    int $enabled,
    string $host,
    int $port,
    string $encryption,
    string $username,
    string $password,
    string $fromName,
    string $fromEmail
  ): bool {
    $this->ensureSchema();
    if ($areaId <= 0) {
      return false;
    }
    $safeEnabled = $enabled > 0 ? 1 : 0;
    $safeHost = substr(trim($host), 0, 180);
    $safePort = max(1, min(65535, $port));
    $safeEncryption = substr(trim($encryption), 0, 10);
    if (!in_array($safeEncryption, ['none', 'tls', 'ssl'], true)) {
      $safeEncryption = 'tls';
    }
    $safeUsername = substr(trim($username), 0, 180);
    $safePassword = substr(trim($password), 0, 255);
    $safeFromName = substr(trim($fromName), 0, 180);
    $safeFromEmail = substr(trim($fromEmail), 0, 180);

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_coprop_smtp_config
       (area_id, enabled, smtp_host, smtp_port, smtp_encryption, smtp_username, smtp_password, from_name, from_email)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE
       enabled = VALUES(enabled),
       smtp_host = VALUES(smtp_host),
       smtp_port = VALUES(smtp_port),
       smtp_encryption = VALUES(smtp_encryption),
       smtp_username = VALUES(smtp_username),
       smtp_password = VALUES(smtp_password),
       from_name = VALUES(from_name),
       from_email = VALUES(from_email)"
    );
    if ($stmt === false) {
      return false;
    }
    $stmt->bind_param(
      'isisissss',
      $areaId,
      $safeEnabled,
      $safeHost,
      $safePort,
      $safeEncryption,
      $safeUsername,
      $safePassword,
      $safeFromName,
      $safeFromEmail
    );
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
  }

  public function saveAutoSendConfig(int $areaId, int $autoEnabled, int $intervalMinutes, int $batchLimit): bool
  {
    $this->ensureSchema();
    if ($areaId <= 0) {
      return false;
    }
    $safeEnabled = $autoEnabled > 0 ? 1 : 0;
    $safeInterval = max(1, min(240, $intervalMinutes));
    $safeBatch = max(1, min(100, $batchLimit));

    $current = $this->smtpConfig($areaId);
    if ($current === []) {
      $stmtInsert = $this->db->prepare(
        "INSERT INTO finanzas_coprop_smtp_config
         (area_id, enabled, smtp_host, smtp_port, smtp_encryption, smtp_username, smtp_password, from_name, from_email,
          auto_enabled, auto_interval_minutes, auto_batch_limit, auto_last_run, auto_next_run)
         VALUES (?, 0, '', 587, 'tls', '', '', '', '', ?, ?, ?, NULL, NOW())"
      );
      if ($stmtInsert === false) {
        return false;
      }
      $stmtInsert->bind_param('iiii', $areaId, $safeEnabled, $safeInterval, $safeBatch);
      $ok = $stmtInsert->execute();
      $stmtInsert->close();
      return $ok;
    }

    $stmt = $this->db->prepare(
      "UPDATE finanzas_coprop_smtp_config
       SET auto_enabled = ?, auto_interval_minutes = ?, auto_batch_limit = ?,
           auto_next_run = IF(auto_next_run IS NULL, NOW(), auto_next_run)
       WHERE area_id = ?"
    );
    if ($stmt === false) {
      return false;
    }
    $stmt->bind_param('iiii', $safeEnabled, $safeInterval, $safeBatch, $areaId);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
  }

  public function clearEmailQueue(int $areaId, int $anio, int $mes): void
  {
    $this->ensureSchema();
    $stmt = $this->db->prepare(
      "DELETE FROM finanzas_coprop_email_queue
       WHERE area_id = ? AND anio = ? AND mes = ?"
    );
    if ($stmt === false) {
      return;
    }
    $stmt->bind_param('iii', $areaId, $anio, $mes);
    $stmt->execute();
    $stmt->close();
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   */
  public function enqueueEmailRows(int $areaId, int $anio, int $mes, array $rows): int
  {
    $this->ensureSchema();
    if ($rows === []) {
      return 0;
    }
    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_coprop_email_queue
       (area_id, anio, mes, copro_key, copropiedad_nombre, nit, to_email, subject, message_text, status, scheduled_at, attempts, last_error)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, 0, NULL)
       ON DUPLICATE KEY UPDATE
       to_email = VALUES(to_email),
       subject = VALUES(subject),
       message_text = VALUES(message_text),
       status = 'pending',
       scheduled_at = VALUES(scheduled_at),
       sent_at = NULL,
       attempts = 0,
       last_error = NULL"
    );
    if ($stmt === false) {
      return 0;
    }
    $saved = 0;
    foreach ($rows as $row) {
      $coproKey = substr(trim((string)($row['copro_key'] ?? '')), 0, 120);
      $coproName = substr(trim((string)($row['copropiedad_nombre'] ?? '')), 0, 220);
      $nit = substr(trim((string)($row['nit'] ?? '')), 0, 32);
      $toEmail = substr(trim((string)($row['to_email'] ?? '')), 0, 180);
      $subject = substr(trim((string)($row['subject'] ?? '')), 0, 255);
      $messageText = trim((string)($row['message_text'] ?? ''));
      $scheduledAt = trim((string)($row['scheduled_at'] ?? ''));
      if ($coproKey === '' || $coproName === '' || $toEmail === '' || $subject === '' || $messageText === '' || $scheduledAt === '') {
        continue;
      }
      $stmt->bind_param(
        'iiisssssss',
        $areaId,
        $anio,
        $mes,
        $coproKey,
        $coproName,
        $nit,
        $toEmail,
        $subject,
        $messageText,
        $scheduledAt
      );
      $stmt->execute();
      $saved++;
    }
    $stmt->close();
    return $saved;
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function listEmailQueue(int $areaId, int $anio, int $mes, int $limit = 100): array
  {
    $this->ensureSchema();
    $safeLimit = max(1, min(2000, $limit));
    $stmt = $this->db->prepare(
      "SELECT id, copro_key, copropiedad_nombre, nit, to_email, subject, status, scheduled_at, sent_at, attempts, last_error
       FROM finanzas_coprop_email_queue
       WHERE area_id = ? AND anio = ? AND mes = ?
       ORDER BY scheduled_at ASC, id ASC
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

  /**
   * @return array<int,array<string,mixed>>
   */
  public function dueEmailRows(int $areaId, int $anio, int $mes, int $limit = 10): array
  {
    $this->ensureSchema();
    $safeLimit = max(1, min(200, $limit));
    $stmt = $this->db->prepare(
      "SELECT id, copro_key, copropiedad_nombre, nit, to_email, subject, message_text, attempts
       FROM finanzas_coprop_email_queue
       WHERE area_id = ? AND anio = ? AND mes = ?
         AND status = 'pending'
         AND scheduled_at <= NOW()
       ORDER BY scheduled_at ASC, id ASC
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

  /**
   * @return array<int,array<string,mixed>>
   */
  public function dueEmailRowsAnyPeriod(int $areaId, int $limit = 10): array
  {
    $this->ensureSchema();
    $safeLimit = max(1, min(500, $limit));
    $stmt = $this->db->prepare(
      "SELECT id, anio, mes, copro_key, copropiedad_nombre, nit, to_email, subject, message_text, attempts
       FROM finanzas_coprop_email_queue
       WHERE area_id = ?
         AND status = 'pending'
         AND scheduled_at <= NOW()
       ORDER BY scheduled_at ASC, id ASC
       LIMIT {$safeLimit}"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return is_array($rows) ? $rows : [];
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function dueAutoSchedulerAreas(int $limit = 50): array
  {
    $this->ensureSchema();
    $safeLimit = max(1, min(500, $limit));
    $sql = "SELECT area_id, auto_enabled, auto_interval_minutes, auto_batch_limit, auto_last_run, auto_next_run
            FROM finanzas_coprop_smtp_config
            WHERE enabled = 1
              AND auto_enabled = 1
              AND (auto_next_run IS NULL OR auto_next_run <= NOW())
            ORDER BY auto_next_run ASC, area_id ASC
            LIMIT {$safeLimit}";
    $rs = $this->db->query($sql);
    if (!$rs instanceof \mysqli_result) {
      return [];
    }
    $rows = $rs->fetch_all(MYSQLI_ASSOC);
    $rs->free();
    return is_array($rows) ? $rows : [];
  }

  public function markAutoSchedulerRun(int $areaId, int $intervalMinutes): void
  {
    $this->ensureSchema();
    $safeInterval = max(1, min(240, $intervalMinutes));
    $stmt = $this->db->prepare(
      "UPDATE finanzas_coprop_smtp_config
       SET auto_last_run = NOW(), auto_next_run = DATE_ADD(NOW(), INTERVAL ? MINUTE)
       WHERE area_id = ?"
    );
    if ($stmt === false) {
      return;
    }
    $stmt->bind_param('ii', $safeInterval, $areaId);
    $stmt->execute();
    $stmt->close();
  }

  public function markEmailSent(int $id): void
  {
    $this->ensureSchema();
    $stmt = $this->db->prepare(
      "UPDATE finanzas_coprop_email_queue
       SET status = 'sent', sent_at = NOW(), attempts = attempts + 1, last_error = NULL
       WHERE id = ?"
    );
    if ($stmt === false) {
      return;
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
  }

  public function markEmailError(int $id, string $error): void
  {
    $this->ensureSchema();
    $safeError = substr(trim($error), 0, 255);
    $stmt = $this->db->prepare(
      "UPDATE finanzas_coprop_email_queue
       SET status = 'error', attempts = attempts + 1, last_error = ?
       WHERE id = ?"
    );
    if ($stmt === false) {
      return;
    }
    $stmt->bind_param('si', $safeError, $id);
    $stmt->execute();
    $stmt->close();
  }

  /**
   * @return array<string,int>
   */
  public function emailQueueStats(int $areaId, int $anio, int $mes): array
  {
    $this->ensureSchema();
    $stmt = $this->db->prepare(
      "SELECT status, COUNT(*) AS total
       FROM finanzas_coprop_email_queue
       WHERE area_id = ? AND anio = ? AND mes = ?
       GROUP BY status"
    );
    if ($stmt === false) {
      return ['pending' => 0, 'sent' => 0, 'error' => 0];
    }
    $stmt->bind_param('iii', $areaId, $anio, $mes);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $stats = ['pending' => 0, 'sent' => 0, 'error' => 0];
    foreach ($rows as $row) {
      $status = trim((string)($row['status'] ?? ''));
      $total = (int)($row['total'] ?? 0);
      if (isset($stats[$status])) {
        $stats[$status] = $total;
      }
    }
    return $stats;
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   */
  public function replaceAdministracionesMaster(int $areaId, array $rows): int
  {
    $this->ensureSchema();
    $delete = $this->db->prepare("DELETE FROM finanzas_coprop_administraciones_master WHERE area_id = ?");
    if ($delete !== false) {
      $delete->bind_param('i', $areaId);
      $delete->execute();
      $delete->close();
    }
    if ($rows === []) {
      return 0;
    }
    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_coprop_administraciones_master
       (area_id, id_admon, nit_admin, nom_admin, dir_admin, tel_admin, correo_ad, email2, email3, email4,
        nom_banco, nom_ciudad, descripcion_dia, nom_tipo_pago, nom_administrador, tipo_pago_admon, dia_pago_adm,
        girara_admon, nitaa_admon, banco_code, tipo_cuenta_admi, raw_json)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if ($stmt === false) {
      return 0;
    }
    $saved = 0;
    foreach ($rows as $r) {
      $idAdmon = substr(trim((string)($r['id_admon'] ?? '')), 0, 32);
      $nitAdmin = substr(trim((string)($r['nit_admin'] ?? '')), 0, 32);
      $nomAdmin = substr(trim((string)($r['nom_admin'] ?? '')), 0, 220);
      if ($nomAdmin === '') {
        continue;
      }
      $dirAdmin = substr(trim((string)($r['dir_admin'] ?? '')), 0, 255);
      $telAdmin = substr(trim((string)($r['tel_admin'] ?? '')), 0, 64);
      $correoAd = substr(trim((string)($r['correo_ad'] ?? '')), 0, 180);
      $email2 = substr(trim((string)($r['email2'] ?? '')), 0, 180);
      $email3 = substr(trim((string)($r['email3'] ?? '')), 0, 180);
      $email4 = substr(trim((string)($r['email4'] ?? '')), 0, 180);
      $nomBanco = substr(trim((string)($r['nom_banco'] ?? '')), 0, 120);
      $nomCiudad = substr(trim((string)($r['nom_ciudad'] ?? '')), 0, 120);
      $descripcionDia = substr(trim((string)($r['descripcion_dia'] ?? '')), 0, 180);
      $nomTipoPago = substr(trim((string)($r['nom_tipo_pago'] ?? '')), 0, 120);
      $nomAdministrador = substr(trim((string)($r['nom_administrador'] ?? '')), 0, 180);
      $tipoPagoAdmon = substr(trim((string)($r['tipo_pago_admon'] ?? '')), 0, 32);
      $diaPagoAdm = substr(trim((string)($r['dia_pago_adm'] ?? '')), 0, 32);
      $giraraAdmon = substr(trim((string)($r['girara_admon'] ?? '')), 0, 220);
      $nitaaAdmon = substr(trim((string)($r['nitaa_admon'] ?? '')), 0, 32);
      $bancoCode = substr(trim((string)($r['banco_code'] ?? '')), 0, 32);
      $tipoCuentaAdmi = substr(trim((string)($r['tipo_cuenta_admi'] ?? '')), 0, 32);
      $rawJson = json_encode((array)($r['raw'] ?? []), JSON_UNESCAPED_UNICODE);
      if (!is_string($rawJson)) {
        $rawJson = '{}';
      }
      $stmt->bind_param(
        'isssssssssssssssssssss',
        $areaId,
        $idAdmon,
        $nitAdmin,
        $nomAdmin,
        $dirAdmin,
        $telAdmin,
        $correoAd,
        $email2,
        $email3,
        $email4,
        $nomBanco,
        $nomCiudad,
        $descripcionDia,
        $nomTipoPago,
        $nomAdministrador,
        $tipoPagoAdmon,
        $diaPagoAdm,
        $giraraAdmon,
        $nitaaAdmon,
        $bancoCode,
        $tipoCuentaAdmi,
        $rawJson
      );
      $stmt->execute();
      $saved++;
    }
    $stmt->close();
    return $saved;
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function administracionesMaster(int $areaId, int $limit = 500): array
  {
    $this->ensureSchema();
    $safeLimit = max(10, min(5000, $limit));
    $stmt = $this->db->prepare(
      "SELECT id_admon, nit_admin, nom_admin, tel_admin, correo_ad, nom_banco, nom_ciudad, nom_administrador, tipo_cuenta_admi, updated_at
       FROM finanzas_coprop_administraciones_master
       WHERE area_id = ?
       ORDER BY nom_admin ASC
       LIMIT {$safeLimit}"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return is_array($rows) ? $rows : [];
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function monthlySummaryByYear(int $areaId, int $anio): array
  {
    $this->ensureSchema();
    $stmt = $this->db->prepare(
      "SELECT mes, SUM(total_giro) AS total_transfer, COUNT(*) AS total_copropiedades, SUM(inmuebles_count) AS total_inmuebles
       FROM finanzas_coprop_giros_resumen
       WHERE area_id = ? AND anio = ?
       GROUP BY mes
       ORDER BY mes ASC"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('ii', $areaId, $anio);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return is_array($rows) ? $rows : [];
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function copropiedadHistory(int $areaId, string $coproKey, int $limit = 36): array
  {
    $this->ensureSchema();
    $safeKey = substr(trim($coproKey), 0, 120);
    if ($safeKey === '') {
      return [];
    }
    $safeLimit = max(1, min(120, $limit));
    $stmt = $this->db->prepare(
      "SELECT anio, mes, total_giro, inmuebles_count, promedio_inmueble, copropiedad_nombre, nit
       FROM finanzas_coprop_giros_resumen
       WHERE area_id = ? AND copro_key = ?
       ORDER BY anio DESC, mes DESC
       LIMIT {$safeLimit}"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('is', $areaId, $safeKey);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return is_array($rows) ? $rows : [];
  }

  /**
   * @param array<string,mixed> $payload
   */
  public function upsertAnticipoDecision(int $areaId, int $anio, int $mes, string $actor, array $payload): bool
  {
    $this->ensureSchema();
    if ($areaId <= 0) {
      return false;
    }
    $adminKey = substr(trim((string)($payload['admin_key'] ?? '')), 0, 120);
    $adminNombre = substr(trim((string)($payload['admin_nombre'] ?? '')), 0, 220);
    if ($adminKey === '' || $adminNombre === '') {
      return false;
    }
    $nitAdmin = substr(trim((string)($payload['nit_admin'] ?? '')), 0, 32);
    $scoreRiesgo = round((float)($payload['score_riesgo'] ?? 0.0), 2);
    $scoreFidelidad = round((float)($payload['score_fidelidad'] ?? 0.0), 2);
    $cupoSugerido = round((float)($payload['cupo_sugerido'] ?? 0.0), 2);
    $estado = strtolower(trim((string)($payload['estado'] ?? 'pendiente')));
    if (!in_array($estado, ['pendiente', 'aprobado', 'rechazado'], true)) {
      $estado = 'pendiente';
    }
    $montoAprobado = round((float)($payload['monto_aprobado'] ?? 0.0), 2);
    if ($estado !== 'aprobado') {
      $montoAprobado = 0.0;
    }
    if ($montoAprobado < 0) {
      $montoAprobado = 0.0;
    }
    $motivo = substr(trim((string)($payload['motivo'] ?? '')), 0, 255);
    $ventanaAnticipo = substr(trim((string)($payload['ventana_anticipo'] ?? '')), 0, 80);
    $decidedBy = substr(trim($actor), 0, 120);

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_coprop_anticipos
       (area_id, anio, mes, admin_key, admin_nombre, nit_admin, score_riesgo, score_fidelidad, cupo_sugerido,
        estado, monto_aprobado, motivo, ventana_anticipo, decided_by, decided_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
       ON DUPLICATE KEY UPDATE
       admin_nombre = VALUES(admin_nombre),
       nit_admin = VALUES(nit_admin),
       score_riesgo = VALUES(score_riesgo),
       score_fidelidad = VALUES(score_fidelidad),
       cupo_sugerido = VALUES(cupo_sugerido),
       estado = VALUES(estado),
       monto_aprobado = VALUES(monto_aprobado),
       motivo = VALUES(motivo),
       ventana_anticipo = VALUES(ventana_anticipo),
       decided_by = VALUES(decided_by),
       decided_at = NOW()"
    );
    if ($stmt === false) {
      return false;
    }
    $stmt->bind_param(
      'iiisssdddssdss',
      $areaId,
      $anio,
      $mes,
      $adminKey,
      $adminNombre,
      $nitAdmin,
      $scoreRiesgo,
      $scoreFidelidad,
      $cupoSugerido,
      $estado,
      $montoAprobado,
      $motivo,
      $ventanaAnticipo,
      $decidedBy
    );
    $ok = $stmt->execute();
    $stmt->close();
    if (!$ok) {
      return false;
    }

    $logPayload = [
      'score_riesgo' => $scoreRiesgo,
      'score_fidelidad' => $scoreFidelidad,
      'cupo_sugerido' => $cupoSugerido,
      'ventana_anticipo' => $ventanaAnticipo,
    ];
    $payloadJson = json_encode($logPayload, JSON_UNESCAPED_UNICODE);
    if (!is_string($payloadJson)) {
      $payloadJson = '{}';
    }
    $this->appendAnticipoLog(
      $areaId,
      $anio,
      $mes,
      $adminKey,
      $adminNombre,
      'decision',
      $estado,
      $montoAprobado,
      $motivo,
      $decidedBy !== '' ? $decidedBy : 'sistema',
      $payloadJson
    );

    return true;
  }

  /**
   * @return array<string,array<string,mixed>>
   */
  public function anticiposDecisionMap(int $areaId, int $anio, int $mes): array
  {
    $this->ensureSchema();
    $stmt = $this->db->prepare(
      "SELECT admin_key, admin_nombre, nit_admin, score_riesgo, score_fidelidad, cupo_sugerido,
              estado, monto_aprobado, motivo, ventana_anticipo, decided_by, decided_at, updated_at
       FROM finanzas_coprop_anticipos
       WHERE area_id = ? AND anio = ? AND mes = ?"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iii', $areaId, $anio, $mes);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    if (!is_array($rows)) {
      return [];
    }
    $map = [];
    foreach ($rows as $row) {
      $key = trim((string)($row['admin_key'] ?? ''));
      if ($key === '') {
        continue;
      }
      $map[$key] = $row;
    }
    return $map;
  }

  /**
   * @return array<string,array<string,mixed>>
   */
  public function latestApprovedAnticipoMapUpToPeriod(int $areaId, int $anio, int $mes): array
  {
    $this->ensureSchema();
    if ($areaId <= 0) {
      return [];
    }
    $stmt = $this->db->prepare(
      "SELECT t.admin_key, t.monto_aprobado, t.anio, t.mes, t.decided_at
       FROM finanzas_coprop_anticipos t
       INNER JOIN (
         SELECT admin_key, MAX(id) AS max_id
         FROM finanzas_coprop_anticipos
         WHERE area_id = ? AND estado = 'aprobado' AND (anio < ? OR (anio = ? AND mes <= ?))
         GROUP BY admin_key
       ) x ON x.max_id = t.id
       WHERE t.area_id = ?"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iiiii', $areaId, $anio, $anio, $mes, $areaId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    if (!is_array($rows)) {
      return [];
    }
    $map = [];
    foreach ($rows as $row) {
      $key = trim((string)($row['admin_key'] ?? ''));
      if ($key === '') {
        continue;
      }
      $map[$key] = [
        'monto_aprobado' => round((float)($row['monto_aprobado'] ?? 0.0), 2),
        'anio' => (int)($row['anio'] ?? 0),
        'mes' => (int)($row['mes'] ?? 0),
        'decided_at' => trim((string)($row['decided_at'] ?? '')),
      ];
    }
    return $map;
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function anticiposLogRows(int $areaId, int $anio, int $mes, int $limit = 300): array
  {
    $this->ensureSchema();
    $safeLimit = max(10, min(5000, $limit));
    $stmt = $this->db->prepare(
      "SELECT admin_nombre, accion, estado, monto_aprobado, motivo, actor, created_at
       FROM finanzas_coprop_anticipos_log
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

  /**
   * @return array<string,array<string,mixed>>
   */
  public function anticipoInsumosMap(int $areaId, int $anio, int $mes): array
  {
    $this->ensureSchema();
    $stmt = $this->db->prepare(
      "SELECT admin_key, admin_nombre, nit_admin, canon_mensual, fecha_inicio, fecha_fin, tiene_siniestro,
              inmuebles_siniestro, valor_afectado_siniestro, inmuebles_nuevos, notas, updated_by, updated_at
       FROM finanzas_coprop_anticipos_insumos
       WHERE area_id = ? AND anio = ? AND mes = ?"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iii', $areaId, $anio, $mes);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    if (!is_array($rows)) {
      return [];
    }
    $map = [];
    foreach ($rows as $row) {
      $key = trim((string)($row['admin_key'] ?? ''));
      if ($key === '') {
        continue;
      }
      $map[$key] = $row;
    }
    return $map;
  }

  /**
   * @param array<string,mixed> $payload
   */
  public function upsertAnticipoInsumos(int $areaId, int $anio, int $mes, string $actor, array $payload): bool
  {
    $this->ensureSchema();
    if ($areaId <= 0) {
      return false;
    }
    $adminKey = substr(trim((string)($payload['admin_key'] ?? '')), 0, 120);
    $adminNombre = substr(trim((string)($payload['admin_nombre'] ?? '')), 0, 220);
    if ($adminKey === '' || $adminNombre === '') {
      return false;
    }
    $nitAdmin = substr(trim((string)($payload['nit_admin'] ?? '')), 0, 32);
    $canonMensual = round(max(0.0, (float)($payload['canon_mensual'] ?? 0.0)), 2);
    $fechaInicio = trim((string)($payload['fecha_inicio'] ?? ''));
    $fechaFin = trim((string)($payload['fecha_fin'] ?? ''));
    $tieneSiniestro = ((int)($payload['tiene_siniestro'] ?? 0)) === 1 ? 1 : 0;
    $inmueblesSiniestro = max(0, (int)($payload['inmuebles_siniestro'] ?? 0));
    $valorAfectadoSiniestro = round(max(0.0, (float)($payload['valor_afectado_siniestro'] ?? 0.0)), 2);
    $inmueblesNuevos = max(0, (int)($payload['inmuebles_nuevos'] ?? 0));
    $notas = substr(trim((string)($payload['notas'] ?? '')), 0, 255);
    $updatedBy = substr(trim($actor), 0, 120);

    if (!$this->isValidDateOrEmpty($fechaInicio)) {
      $fechaInicio = '';
    }
    if (!$this->isValidDateOrEmpty($fechaFin)) {
      $fechaFin = '';
    }
    $fechaInicioDb = $fechaInicio !== '' ? $fechaInicio : null;
    $fechaFinDb = $fechaFin !== '' ? $fechaFin : null;

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_coprop_anticipos_insumos
       (area_id, anio, mes, admin_key, admin_nombre, nit_admin, canon_mensual, fecha_inicio, fecha_fin, tiene_siniestro, inmuebles_siniestro, valor_afectado_siniestro, inmuebles_nuevos, notas, updated_by)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE
       admin_nombre = VALUES(admin_nombre),
       nit_admin = VALUES(nit_admin),
       canon_mensual = VALUES(canon_mensual),
       fecha_inicio = VALUES(fecha_inicio),
       fecha_fin = VALUES(fecha_fin),
       tiene_siniestro = VALUES(tiene_siniestro),
       inmuebles_siniestro = VALUES(inmuebles_siniestro),
       valor_afectado_siniestro = VALUES(valor_afectado_siniestro),
       inmuebles_nuevos = VALUES(inmuebles_nuevos),
       notas = VALUES(notas),
       updated_by = VALUES(updated_by)"
    );
    if ($stmt === false) {
      return false;
    }
    $stmt->bind_param(
      'iiisssdssiidiss',
      $areaId,
      $anio,
      $mes,
      $adminKey,
      $adminNombre,
      $nitAdmin,
      $canonMensual,
      $fechaInicioDb,
      $fechaFinDb,
      $tieneSiniestro,
      $inmueblesSiniestro,
      $valorAfectadoSiniestro,
      $inmueblesNuevos,
      $notas,
      $updatedBy
    );
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
  }

  private function isValidDateOrEmpty(string $value): bool
  {
    $trim = trim($value);
    if ($trim === '') {
      return true;
    }
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $trim) === 1;
  }

  private function appendAnticipoLog(
    int $areaId,
    int $anio,
    int $mes,
    string $adminKey,
    string $adminNombre,
    string $accion,
    string $estado,
    float $montoAprobado,
    string $motivo,
    string $actor,
    string $payloadJson
  ): void {
    $this->ensureSchema();
    $safeAdminKey = substr(trim($adminKey), 0, 120);
    $safeAdminNombre = substr(trim($adminNombre), 0, 220);
    $safeAccion = substr(trim($accion), 0, 40);
    $safeEstado = substr(trim($estado), 0, 20);
    $safeMotivo = substr(trim($motivo), 0, 255);
    $safeActor = substr(trim($actor), 0, 120);
    $safePayload = trim($payloadJson);
    if ($safePayload === '') {
      $safePayload = '{}';
    }
    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_coprop_anticipos_log
       (area_id, anio, mes, admin_key, admin_nombre, accion, estado, monto_aprobado, motivo, actor, payload_json)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if ($stmt === false) {
      return;
    }
    $stmt->bind_param(
      'iiissssdsss',
      $areaId,
      $anio,
      $mes,
      $safeAdminKey,
      $safeAdminNombre,
      $safeAccion,
      $safeEstado,
      $montoAprobado,
      $safeMotivo,
      $safeActor,
      $safePayload
    );
    $stmt->execute();
    $stmt->close();
  }
}
