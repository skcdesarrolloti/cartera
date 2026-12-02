<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class EstadosFinancierosNotasRepository
{
  public function __construct(private mysqli $db)
  {
  }

  public function ensureSchema(): void
  {
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_notas_estados (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT NOT NULL,
        anio SMALLINT NOT NULL,
        trimestre TINYINT NOT NULL,
        tipo VARCHAR(30) NOT NULL DEFAULT 'general',
        titulo VARCHAR(180) NOT NULL,
        detalle TEXT NOT NULL,
        origen VARCHAR(180) NOT NULL DEFAULT '',
        orden_vis INT NOT NULL DEFAULT 100,
        activo TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_notas_area_periodo (area_id, anio, trimestre),
        KEY idx_notas_tipo (tipo),
        KEY idx_notas_orden (orden_vis)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_notas_variables (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        nota_id BIGINT UNSIGNED NOT NULL,
        token VARCHAR(80) NOT NULL,
        valor VARCHAR(255) NOT NULL DEFAULT '',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_nota_token (nota_id, token),
        KEY idx_nota_id (nota_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_notas_presentacion (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT NOT NULL,
        anio SMALLINT NOT NULL,
        trimestre TINYINT NOT NULL,
        empresa VARCHAR(180) NOT NULL DEFAULT '',
        nit VARCHAR(40) NOT NULL DEFAULT '',
        rep_legal VARCHAR(180) NOT NULL DEFAULT '',
        rep_doc VARCHAR(80) NOT NULL DEFAULT '',
        contador VARCHAR(180) NOT NULL DEFAULT '',
        contador_doc VARCHAR(80) NOT NULL DEFAULT '',
        contador_tp VARCHAR(80) NOT NULL DEFAULT '',
        ciudad VARCHAR(120) NOT NULL DEFAULT '',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_presentacion_area_periodo (area_id, anio, trimestre),
        KEY idx_presentacion_area (area_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_flujo_auditoria (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT NOT NULL,
        anio SMALLINT NOT NULL,
        trimestre TINYINT NOT NULL,
        control_codigo VARCHAR(80) NOT NULL,
        estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
        responsable VARCHAR(180) NOT NULL DEFAULT '',
        observacion TEXT NOT NULL,
        evidencia VARCHAR(255) NOT NULL DEFAULT '',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_flujo_auditoria_control (area_id, anio, trimestre, control_codigo),
        KEY idx_flujo_auditoria_periodo (area_id, anio, trimestre)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_flujo_auditoria_historial (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT NOT NULL,
        anio SMALLINT NOT NULL,
        trimestre TINYINT NOT NULL,
        detalle_json LONGTEXT NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_flujo_auditoria_historial_periodo (area_id, anio, trimestre, id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
  }

  public function listByPeriod(int $areaId, int $year, int $quarter): array
  {
    if ($areaId <= 0 || $year <= 0 || $quarter < 1 || $quarter > 4) {
      return [];
    }

    $stmt = $this->db->prepare(
      "SELECT id, area_id, anio, trimestre, tipo, titulo, detalle, origen, orden_vis, activo
       FROM finanzas_notas_estados
       WHERE area_id = ? AND anio = ? AND trimestre = ? AND activo = 1
       ORDER BY orden_vis ASC, id ASC"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iii', $areaId, $year, $quarter);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $out[] = [
        'id' => (int)($row['id'] ?? 0),
        'area_id' => (int)($row['area_id'] ?? 0),
        'anio' => (int)($row['anio'] ?? 0),
        'trimestre' => (int)($row['trimestre'] ?? 0),
        'tipo' => $this->normalizeType((string)($row['tipo'] ?? 'general')),
        'titulo' => trim((string)($row['titulo'] ?? '')),
        'detalle' => trim((string)($row['detalle'] ?? '')),
        'origen' => trim((string)($row['origen'] ?? '')),
        'orden_vis' => (int)($row['orden_vis'] ?? 100),
        'activo' => (int)($row['activo'] ?? 1) === 1 ? 1 : 0,
      ];
    }
    return $out;
  }

  public function listPeriodSummaries(int $areaId, int $limit = 20): array
  {
    if ($areaId <= 0) {
      return [];
    }
    $safeLimit = max(1, min(100, $limit));
    $sql = "SELECT anio, trimestre,
                   COUNT(*) AS total_count,
                   SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END) AS active_count,
                   SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END) AS inactive_count
            FROM finanzas_notas_estados
            WHERE area_id = ?
            GROUP BY anio, trimestre
            ORDER BY anio DESC, trimestre DESC
            LIMIT {$safeLimit}";
    $stmt = $this->db->prepare($sql);
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $out[] = [
        'anio' => (int)($row['anio'] ?? 0),
        'trimestre' => (int)($row['trimestre'] ?? 0),
        'total_count' => (int)($row['total_count'] ?? 0),
        'active_count' => (int)($row['active_count'] ?? 0),
        'inactive_count' => (int)($row['inactive_count'] ?? 0),
      ];
    }
    return $out;
  }

  public function getPrintSettings(int $areaId, int $year, int $quarter): array
  {
    if ($areaId <= 0 || $year <= 0 || $quarter < 1 || $quarter > 4) {
      return [];
    }
    $stmt = $this->db->prepare(
      "SELECT empresa, nit, rep_legal, rep_doc, contador, contador_doc, contador_tp, ciudad
       FROM finanzas_notas_presentacion
       WHERE area_id = ? AND anio = ? AND trimestre = ?
       LIMIT 1"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iii', $areaId, $year, $quarter);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!is_array($row)) {
      return [];
    }

    return [
      'empresa' => trim((string)($row['empresa'] ?? '')),
      'nit' => trim((string)($row['nit'] ?? '')),
      'rep_legal' => trim((string)($row['rep_legal'] ?? '')),
      'rep_doc' => trim((string)($row['rep_doc'] ?? '')),
      'contador' => trim((string)($row['contador'] ?? '')),
      'contador_doc' => trim((string)($row['contador_doc'] ?? '')),
      'contador_tp' => trim((string)($row['contador_tp'] ?? '')),
      'ciudad' => trim((string)($row['ciudad'] ?? '')),
    ];
  }

  public function savePrintSettings(int $areaId, int $year, int $quarter, array $settings): bool
  {
    if ($areaId <= 0 || $year <= 0 || $quarter < 1 || $quarter > 4) {
      return false;
    }
    $empresa = substr(trim((string)($settings['empresa'] ?? '')), 0, 180);
    $nit = substr(trim((string)($settings['nit'] ?? '')), 0, 40);
    $repLegal = substr(trim((string)($settings['rep_legal'] ?? '')), 0, 180);
    $repDoc = substr(trim((string)($settings['rep_doc'] ?? '')), 0, 80);
    $contador = substr(trim((string)($settings['contador'] ?? '')), 0, 180);
    $contadorDoc = substr(trim((string)($settings['contador_doc'] ?? '')), 0, 80);
    $contadorTp = substr(trim((string)($settings['contador_tp'] ?? '')), 0, 80);
    $ciudad = substr(trim((string)($settings['ciudad'] ?? '')), 0, 120);

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_notas_presentacion
        (area_id, anio, trimestre, empresa, nit, rep_legal, rep_doc, contador, contador_doc, contador_tp, ciudad)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE
         empresa = VALUES(empresa),
         nit = VALUES(nit),
         rep_legal = VALUES(rep_legal),
         rep_doc = VALUES(rep_doc),
         contador = VALUES(contador),
         contador_doc = VALUES(contador_doc),
         contador_tp = VALUES(contador_tp),
         ciudad = VALUES(ciudad),
         updated_at = CURRENT_TIMESTAMP"
    );
    if ($stmt === false) {
      return false;
    }
    $stmt->bind_param(
      'iiissssssss',
      $areaId,
      $year,
      $quarter,
      $empresa,
      $nit,
      $repLegal,
      $repDoc,
      $contador,
      $contadorDoc,
      $contadorTp,
      $ciudad
    );
    $ok = $stmt->execute();
    $stmt->close();

    return (bool)$ok;
  }

  public function flowAuditStates(): array
  {
    return ['pendiente', 'ok', 'observacion', 'no_aplica'];
  }

  public function listFlowAuditByPeriod(int $areaId, int $year, int $quarter): array
  {
    if ($areaId <= 0 || $year <= 0 || $quarter < 1 || $quarter > 4) {
      return [];
    }
    $stmt = $this->db->prepare(
      "SELECT control_codigo, estado, responsable, observacion, evidencia, created_at, updated_at
       FROM finanzas_flujo_auditoria
       WHERE area_id = ? AND anio = ? AND trimestre = ?
       ORDER BY control_codigo ASC"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iii', $areaId, $year, $quarter);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $statesMap = array_fill_keys($this->flowAuditStates(), true);
    $out = [];
    foreach ($rows as $row) {
      $code = strtoupper(trim((string)($row['control_codigo'] ?? '')));
      if ($code === '') {
        continue;
      }
      $estado = strtolower(trim((string)($row['estado'] ?? 'pendiente')));
      if (!isset($statesMap[$estado])) {
        $estado = 'pendiente';
      }
      $out[] = [
        'control_codigo' => $code,
        'estado' => $estado,
        'responsable' => trim((string)($row['responsable'] ?? '')),
        'observacion' => trim((string)($row['observacion'] ?? '')),
        'evidencia' => trim((string)($row['evidencia'] ?? '')),
        'created_at' => trim((string)($row['created_at'] ?? '')),
        'updated_at' => trim((string)($row['updated_at'] ?? '')),
      ];
    }
    return $out;
  }

  public function saveFlowAuditByPeriod(int $areaId, int $year, int $quarter, array $rows): bool
  {
    if ($areaId <= 0 || $year <= 0 || $quarter < 1 || $quarter > 4) {
      return false;
    }
    $statesMap = array_fill_keys($this->flowAuditStates(), true);
    $normalized = [];
    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $codeRaw = (string)($row['control_codigo'] ?? $row['codigo'] ?? '');
      $code = strtoupper(trim((string)(preg_replace('/[^A-Z0-9_]+/i', '_', $codeRaw) ?? '')));
      $code = trim((string)(preg_replace('/_+/', '_', $code) ?? $code), '_');
      if ($code === '') {
        continue;
      }
      $estado = strtolower(trim((string)($row['estado'] ?? 'pendiente')));
      if (!isset($statesMap[$estado])) {
        $estado = 'pendiente';
      }
      $responsable = substr(trim((string)($row['responsable'] ?? '')), 0, 180);
      $observacion = substr(trim((string)($row['observacion'] ?? '')), 0, 5000);
      $evidencia = substr(trim((string)($row['evidencia'] ?? '')), 0, 255);
      $normalized[$code] = [
        'control_codigo' => $code,
        'estado' => $estado,
        'responsable' => $responsable,
        'observacion' => $observacion,
        'evidencia' => $evidencia,
      ];
    }
    if ($normalized === []) {
      return false;
    }

    $items = array_values($normalized);
    $payload = json_encode($items, JSON_UNESCAPED_UNICODE);
    if (!is_string($payload) || $payload === '') {
      $payload = '[]';
    }

    $this->db->begin_transaction();
    try {
      $deleteStmt = $this->db->prepare(
        "DELETE FROM finanzas_flujo_auditoria
         WHERE area_id = ? AND anio = ? AND trimestre = ?"
      );
      if ($deleteStmt === false) {
        throw new \RuntimeException('No se pudo limpiar auditoria previa de flujo.');
      }
      $deleteStmt->bind_param('iii', $areaId, $year, $quarter);
      $deleteStmt->execute();
      $deleteStmt->close();

      $insertStmt = $this->db->prepare(
        "INSERT INTO finanzas_flujo_auditoria
          (area_id, anio, trimestre, control_codigo, estado, responsable, observacion, evidencia)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
      );
      if ($insertStmt === false) {
        throw new \RuntimeException('No se pudo guardar auditoria de flujo.');
      }
      foreach ($items as $item) {
        $code = (string)($item['control_codigo'] ?? '');
        $estado = (string)($item['estado'] ?? 'pendiente');
        $responsable = (string)($item['responsable'] ?? '');
        $observacion = (string)($item['observacion'] ?? '');
        $evidencia = (string)($item['evidencia'] ?? '');
        $insertStmt->bind_param(
          'iiisssss',
          $areaId,
          $year,
          $quarter,
          $code,
          $estado,
          $responsable,
          $observacion,
          $evidencia
        );
        $insertStmt->execute();
      }
      $insertStmt->close();

      $historyStmt = $this->db->prepare(
        "INSERT INTO finanzas_flujo_auditoria_historial
          (area_id, anio, trimestre, detalle_json)
         VALUES (?, ?, ?, ?)"
      );
      if ($historyStmt === false) {
        throw new \RuntimeException('No se pudo registrar historial de auditoria.');
      }
      $historyStmt->bind_param('iiis', $areaId, $year, $quarter, $payload);
      $historyStmt->execute();
      $historyStmt->close();

      $this->db->commit();
      return true;
    } catch (\Throwable $e) {
      $this->db->rollback();
      return false;
    }
  }

  public function listFlowAuditHistory(int $areaId, int $year, int $quarter, int $limit = 8): array
  {
    if ($areaId <= 0 || $year <= 0 || $quarter < 1 || $quarter > 4) {
      return [];
    }
    $safeLimit = max(1, min(40, $limit));
    $sql = "SELECT id, detalle_json, created_at
            FROM finanzas_flujo_auditoria_historial
            WHERE area_id = ? AND anio = ? AND trimestre = ?
            ORDER BY id DESC
            LIMIT {$safeLimit}";
    $stmt = $this->db->prepare($sql);
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iii', $areaId, $year, $quarter);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $json = (string)($row['detalle_json'] ?? '');
      $decoded = json_decode($json, true);
      $items = is_array($decoded) ? $decoded : [];
      $out[] = [
        'id' => (int)($row['id'] ?? 0),
        'created_at' => trim((string)($row['created_at'] ?? '')),
        'items' => $items,
      ];
    }
    return $out;
  }

  public function create(
    int $areaId,
    int $year,
    int $quarter,
    string $type,
    string $title,
    string $detail,
    string $source,
    int $order
  ): int {
    $normalizedType = $this->normalizeType($type);
    $safeTitle = substr(trim($title), 0, 180);
    $safeDetail = $this->sanitizeNoteDetail($detail);
    $safeSource = substr(trim($source), 0, 180);
    $safeOrder = max(1, min(9999, $order));

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_notas_estados (area_id, anio, trimestre, tipo, titulo, detalle, origen, orden_vis, activo)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)"
    );
    if ($stmt === false) {
      return 0;
    }
    $stmt->bind_param('iiissssi', $areaId, $year, $quarter, $normalizedType, $safeTitle, $safeDetail, $safeSource, $safeOrder);
    $stmt->execute();
    $id = (int)$stmt->insert_id;
    $stmt->close();
    return $id;
  }

  public function update(
    int $noteId,
    int $areaId,
    int $year,
    int $quarter,
    string $type,
    string $title,
    string $detail,
    string $source,
    int $order
  ): bool {
    if ($noteId <= 0 || $areaId <= 0 || $year <= 0 || $quarter < 1 || $quarter > 4) {
      return false;
    }
    $normalizedType = $this->normalizeType($type);
    $safeTitle = substr(trim($title), 0, 180);
    $safeDetail = $this->sanitizeNoteDetail($detail);
    $safeSource = substr(trim($source), 0, 180);
    $safeOrder = max(1, min(9999, $order));

    $stmt = $this->db->prepare(
      "UPDATE finanzas_notas_estados
       SET tipo = ?, titulo = ?, detalle = ?, origen = ?, orden_vis = ?, activo = 1
       WHERE id = ? AND area_id = ? AND anio = ? AND trimestre = ?"
    );
    if ($stmt === false) {
      return false;
    }
    $stmt->bind_param('ssssiiiii', $normalizedType, $safeTitle, $safeDetail, $safeSource, $safeOrder, $noteId, $areaId, $year, $quarter);
    $ok = $stmt->execute();
    $stmt->close();
    return (bool)$ok;
  }

  public function softDelete(int $noteId, int $areaId): bool
  {
    if ($noteId <= 0 || $areaId <= 0) {
      return false;
    }
    $stmt = $this->db->prepare(
      "UPDATE finanzas_notas_estados
       SET activo = 0
       WHERE id = ? AND area_id = ?"
    );
    if ($stmt === false) {
      return false;
    }
    $stmt->bind_param('ii', $noteId, $areaId);
    $ok = $stmt->execute();
    $stmt->close();
    return (bool)$ok;
  }

  public function softDeleteByPeriod(int $areaId, int $year, int $quarter): int
  {
    if ($areaId <= 0 || $year <= 0 || $quarter < 1 || $quarter > 4) {
      return 0;
    }
    $stmt = $this->db->prepare(
      "UPDATE finanzas_notas_estados
       SET activo = 0
       WHERE area_id = ? AND anio = ? AND trimestre = ? AND activo = 1"
    );
    if ($stmt === false) {
      return 0;
    }
    $stmt->bind_param('iii', $areaId, $year, $quarter);
    $stmt->execute();
    $affected = (int)$stmt->affected_rows;
    $stmt->close();
    return $affected;
  }

  public function reactivateByPeriod(int $areaId, int $year, int $quarter): int
  {
    if ($areaId <= 0 || $year <= 0 || $quarter < 1 || $quarter > 4) {
      return 0;
    }
    $stmt = $this->db->prepare(
      "UPDATE finanzas_notas_estados
       SET activo = 1
       WHERE area_id = ? AND anio = ? AND trimestre = ? AND activo = 0"
    );
    if ($stmt === false) {
      return 0;
    }
    $stmt->bind_param('iii', $areaId, $year, $quarter);
    $stmt->execute();
    $affected = (int)$stmt->affected_rows;
    $stmt->close();
    return $affected;
  }

  public function reactivateByYear(int $areaId, int $year): int
  {
    if ($areaId <= 0 || $year <= 0) {
      return 0;
    }
    $stmt = $this->db->prepare(
      "UPDATE finanzas_notas_estados
       SET activo = 1
       WHERE area_id = ? AND anio = ? AND activo = 0"
    );
    if ($stmt === false) {
      return 0;
    }
    $stmt->bind_param('ii', $areaId, $year);
    $stmt->execute();
    $affected = (int)$stmt->affected_rows;
    $stmt->close();
    return $affected;
  }

  public function noteTypes(): array
  {
    return ['balance', 'resultado', 'indicadores', 'general'];
  }

  public function listOverridesByNoteIds(array $noteIds): array
  {
    $idsMap = [];
    foreach ($noteIds as $noteId) {
      $id = (int)$noteId;
      if ($id > 0) {
        $idsMap[$id] = true;
      }
    }
    $ids = array_keys($idsMap);
    if ($ids === []) {
      return [];
    }
    sort($ids, SORT_NUMERIC);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $stmt = $this->db->prepare(
      "SELECT nota_id, token, valor
       FROM finanzas_notas_variables
       WHERE nota_id IN ($placeholders)
       ORDER BY nota_id ASC, token ASC"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $noteId = (int)($row['nota_id'] ?? 0);
      $token = strtoupper(trim((string)($row['token'] ?? '')));
      $value = trim((string)($row['valor'] ?? ''));
      if ($noteId <= 0 || $token === '') {
        continue;
      }
      if (!isset($out[$noteId])) {
        $out[$noteId] = [];
      }
      $out[$noteId][$token] = $value;
    }
    return $out;
  }

  public function replaceOverrides(int $noteId, array $overrides): void
  {
    if ($noteId <= 0) {
      return;
    }
    $delete = $this->db->prepare('DELETE FROM finanzas_notas_variables WHERE nota_id = ?');
    if ($delete !== false) {
      $delete->bind_param('i', $noteId);
      $delete->execute();
      $delete->close();
    }

    if ($overrides === []) {
      return;
    }
    $insert = $this->db->prepare(
      "INSERT INTO finanzas_notas_variables (nota_id, token, valor)
       VALUES (?, ?, ?)
       ON DUPLICATE KEY UPDATE valor = VALUES(valor), updated_at = CURRENT_TIMESTAMP"
    );
    if ($insert === false) {
      return;
    }

    foreach ($overrides as $token => $value) {
      $safeToken = strtoupper(trim((string)$token));
      if (preg_match('/^\{\{[A-Z0-9_]+\}\}$/', $safeToken) !== 1) {
        continue;
      }
      $safeValue = substr(trim((string)$value), 0, 255);
      if ($safeValue === '') {
        continue;
      }
      $insert->bind_param('iss', $noteId, $safeToken, $safeValue);
      $insert->execute();
    }
    $insert->close();
  }

  private function normalizeType(string $type): string
  {
    $candidate = strtolower(trim($type));
    return in_array($candidate, $this->noteTypes(), true) ? $candidate : 'general';
  }

  private function sanitizeNoteDetail(string $detail): string
  {
    $text = str_replace(["\r\n", "\r"], "\n", trim($detail));
    $text = preg_replace('/^\h*#(?:S|[0-9]+[A-Z]?)\h*$/imu', '', $text) ?? $text;
    $text = preg_replace('/^\h*OK\h*$/imu', '', $text) ?? $text;
    $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
    return trim($text);
  }
}
