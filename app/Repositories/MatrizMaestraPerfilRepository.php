<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class MatrizMaestraPerfilRepository
{
  public function __construct(private mysqli $db) {}

  public function ensureSchema(): void
  {
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_perfil_matriz_maestra (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        item_tipo VARCHAR(20) NOT NULL,
        item_subtipo VARCHAR(20) NOT NULL DEFAULT 'otro',
        item_codigo VARCHAR(30) NOT NULL,
        item_nombre VARCHAR(180) NOT NULL DEFAULT '',
        aplica_niif TINYINT NOT NULL DEFAULT 2,
        aplica_gerencial TINYINT NOT NULL DEFAULT 2,
        niif_resultado_grupo VARCHAR(10) NULL,
        gerencial_resultado_grupo VARCHAR(10) NULL,
        niif_balance_clase VARCHAR(30) NULL,
        gerencial_balance_clase VARCHAR(30) NULL,
        participacion_formula VARCHAR(255) NOT NULL DEFAULT '',
        revisado TINYINT NOT NULL DEFAULT 0,
        updated_by VARCHAR(80) NOT NULL DEFAULT 'sistema',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_finanzas_matriz_maestra (area_id, item_tipo, item_codigo),
        KEY idx_finanzas_matriz_area (area_id, item_tipo, item_subtipo)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $this->ensureColumn('participacion_formula', "ALTER TABLE finanzas_perfil_matriz_maestra ADD COLUMN participacion_formula VARCHAR(255) NOT NULL DEFAULT '' AFTER gerencial_balance_clase");
    $this->ensureColumn('revisado', "ALTER TABLE finanzas_perfil_matriz_maestra ADD COLUMN revisado TINYINT NOT NULL DEFAULT 0 AFTER participacion_formula");
  }

  /**
   * @return array{cuentas_agregadas:int, indicadores_agregados:int}
   */
  public function syncMissing(int $areaId): array
  {
    $this->ensureSchema();
    $addedAccounts = $this->syncMissingAccounts($areaId);
    $addedIndicators = $this->syncMissingIndicators($areaId);
    return [
      'cuentas_agregadas' => $addedAccounts,
      'indicadores_agregados' => $addedIndicators,
    ];
  }

  public function backfillParticipationFormula(int $areaId, string $updatedBy = 'sistema'): int
  {
    $this->ensureSchema();
    if ($areaId <= 0) {
      return 0;
    }

    $rows = $this->listByArea($areaId);
    $updated = 0;
    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $current = trim((string)($row['participacion_formula'] ?? ''));
      if ($current !== '') {
        continue;
      }
      $ok = $this->upsert(
        $areaId,
        (string)($row['item_tipo'] ?? 'cuenta'),
        (string)($row['item_codigo'] ?? ''),
        (string)($row['item_nombre'] ?? ''),
        (int)($row['aplica_niif'] ?? 2),
        (int)($row['aplica_gerencial'] ?? 2),
        (string)($row['niif_resultado_grupo'] ?? ''),
        (string)($row['gerencial_resultado_grupo'] ?? ''),
        (string)($row['niif_balance_clase'] ?? ''),
        (string)($row['gerencial_balance_clase'] ?? ''),
        '',
        (int)($row['revisado'] ?? 0),
        $updatedBy
      );
      if ($ok) {
        $updated++;
      }
    }
    return $updated;
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  public function listByArea(int $areaId): array
  {
    $this->ensureSchema();
    if ($areaId <= 0) {
      return [];
    }

    $stmt = $this->db->prepare(
      "SELECT id, item_tipo, item_subtipo, item_codigo, item_nombre,
              aplica_niif, aplica_gerencial,
              niif_resultado_grupo, gerencial_resultado_grupo,
              niif_balance_clase, gerencial_balance_clase,
              participacion_formula, revisado,
              updated_by, updated_at
       FROM finanzas_perfil_matriz_maestra
       WHERE area_id = ?
       ORDER BY item_tipo ASC, item_subtipo ASC, item_codigo ASC, id ASC"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $type = $this->normalizeItemType((string)($row['item_tipo'] ?? ''));
      $code = $this->normalizeItemCode($type, (string)($row['item_codigo'] ?? ''));
      if ($code === '') {
        continue;
      }
      $subtype = $this->normalizeItemSubtype((string)($row['item_subtipo'] ?? ''), $type, $code);
      $niif = $this->normalizeFlag((int)($row['aplica_niif'] ?? 2));
      $gerencial = $this->normalizeFlag((int)($row['aplica_gerencial'] ?? 2));
      $niifResult = $this->normalizeResultGroup((string)($row['niif_resultado_grupo'] ?? ''));
      $gerResult = $this->normalizeResultGroup((string)($row['gerencial_resultado_grupo'] ?? ''));
      $niifBalance = $this->normalizeBalanceClass((string)($row['niif_balance_clase'] ?? ''));
      $gerBalance = $this->normalizeBalanceClass((string)($row['gerencial_balance_clase'] ?? ''));
      $participacionFormula = substr(trim((string)($row['participacion_formula'] ?? '')), 0, 255);
      $revisado = $this->normalizeReviewed((int)($row['revisado'] ?? 0));

      if ($type === 'cuenta') {
        if ($niifResult === '') {
          $niifResult = $this->defaultResultGroupForAccount($code);
        }
        if ($gerResult === '') {
          $gerResult = $this->defaultResultGroupForAccount($code);
        }
        if ($niifBalance === '') {
          $niifBalance = $this->defaultBalanceClassForAccount($code);
        }
        if ($gerBalance === '') {
          $gerBalance = $this->defaultBalanceClassForAccount($code);
        }
      }
      if ($participacionFormula === '') {
        $participacionFormula = $this->suggestParticipationFormula(
          $type,
          $subtype,
          $code,
          $niifResult,
          $gerResult,
          $niifBalance,
          $gerBalance
        );
      }

      $out[] = [
        'id' => (int)($row['id'] ?? 0),
        'item_tipo' => $type,
        'item_subtipo' => $subtype,
        'item_codigo' => $code,
        'item_nombre' => trim((string)($row['item_nombre'] ?? '')),
        'aplica_niif' => $niif,
        'aplica_gerencial' => $gerencial,
        'niif_resultado_grupo' => $niifResult,
        'gerencial_resultado_grupo' => $gerResult,
        'niif_balance_clase' => $niifBalance,
        'gerencial_balance_clase' => $gerBalance,
        'participacion_formula' => $participacionFormula,
        'revisado' => $revisado,
        'updated_by' => trim((string)($row['updated_by'] ?? '')),
        'updated_at' => trim((string)($row['updated_at'] ?? '')),
      ];
    }

    return $out;
  }

  public function upsert(
    int $areaId,
    string $itemType,
    string $itemCode,
    string $itemName,
    int $aplicaNiif,
    int $aplicaGerencial,
    string $niifResultGroup = '',
    string $gerencialResultGroup = '',
    string $niifBalanceClass = '',
    string $gerencialBalanceClass = '',
    string $participacionFormula = '',
    int $revisado = 0,
    string $updatedBy = 'usuario'
  ): bool {
    $this->ensureSchema();
    if ($areaId <= 0) {
      return false;
    }

    $type = $this->normalizeItemType($itemType);
    $code = $this->normalizeItemCode($type, $itemCode);
    if ($code === '') {
      return false;
    }
    $subtype = $this->normalizeItemSubtype('', $type, $code);
    $name = substr(trim($itemName), 0, 180);
    $niif = $this->normalizeFlag($aplicaNiif);
    $gerencial = $this->normalizeFlag($aplicaGerencial);
    $niifResult = $this->normalizeResultGroup($niifResultGroup);
    $gerResult = $this->normalizeResultGroup($gerencialResultGroup);
    $niifBalance = $this->normalizeBalanceClass($niifBalanceClass);
    $gerBalance = $this->normalizeBalanceClass($gerencialBalanceClass);
    $participacion = substr(trim($participacionFormula), 0, 255);
    $reviewed = $this->normalizeReviewed($revisado);
    $safeBy = substr(trim($updatedBy), 0, 80);
    if ($safeBy === '') {
      $safeBy = 'usuario';
    }

    if ($type === 'cuenta') {
      if ($niifResult === '') {
        $niifResult = $this->defaultResultGroupForAccount($code);
      }
      if ($gerResult === '') {
        $gerResult = $this->defaultResultGroupForAccount($code);
      }
      if ($niifBalance === '') {
        $niifBalance = $this->defaultBalanceClassForAccount($code);
      }
      if ($gerBalance === '') {
        $gerBalance = $this->defaultBalanceClassForAccount($code);
      }
    }
    if ($participacion === '') {
      $participacion = $this->suggestParticipationFormula(
        $type,
        $subtype,
        $code,
        $niifResult,
        $gerResult,
        $niifBalance,
        $gerBalance
      );
    }

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_perfil_matriz_maestra
        (area_id, item_tipo, item_subtipo, item_codigo, item_nombre,
         aplica_niif, aplica_gerencial,
         niif_resultado_grupo, gerencial_resultado_grupo,
         niif_balance_clase, gerencial_balance_clase,
         participacion_formula, revisado, updated_by)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE
         item_nombre = IF(VALUES(item_nombre) <> '', VALUES(item_nombre), item_nombre),
         item_subtipo = VALUES(item_subtipo),
         aplica_niif = VALUES(aplica_niif),
         aplica_gerencial = VALUES(aplica_gerencial),
         niif_resultado_grupo = VALUES(niif_resultado_grupo),
         gerencial_resultado_grupo = VALUES(gerencial_resultado_grupo),
         niif_balance_clase = VALUES(niif_balance_clase),
         gerencial_balance_clase = VALUES(gerencial_balance_clase),
         participacion_formula = VALUES(participacion_formula),
         revisado = VALUES(revisado),
         updated_by = VALUES(updated_by),
         updated_at = CURRENT_TIMESTAMP"
    );
    if ($stmt === false) {
      return false;
    }
    $stmt->bind_param(
      'issssiisssssis',
      $areaId,
      $type,
      $subtype,
      $code,
      $name,
      $niif,
      $gerencial,
      $niifResult,
      $gerResult,
      $niifBalance,
      $gerBalance,
      $participacion,
      $reviewed,
      $safeBy
    );
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok && $type === 'cuenta') {
      $this->syncLegacyAccountFlags($areaId, $code, $name, $niif, $gerencial, $safeBy);
    }

    return $ok;
  }

  private function syncMissingAccounts(int $areaId): int
  {
    if ($areaId <= 0) {
      return 0;
    }

    $stmt = $this->db->prepare(
      "SELECT cuenta_aux, nombre
       FROM cuentas_catalogo
       WHERE area_id = ? AND activo = 1
       ORDER BY cuenta_aux ASC"
    );
    if ($stmt === false) {
      return 0;
    }
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if ($rows === []) {
      return 0;
    }

    $existingCodes = $this->existingCodesByType($areaId, 'cuenta');
    $legacyFlags = $this->legacyAccountFlagsByArea($areaId);
    $added = 0;
    foreach ($rows as $row) {
      $code = $this->normalizeItemCode('cuenta', (string)($row['cuenta_aux'] ?? ''));
      if ($code === '' || isset($existingCodes[$code])) {
        continue;
      }
      $name = trim((string)($row['nombre'] ?? ''));
      $legacy = $legacyFlags[$code] ?? null;
      $niif = is_array($legacy) ? $this->normalizeFlag((int)($legacy['aplica_niif'] ?? 2)) : 1;
      $ger = is_array($legacy) ? $this->normalizeFlag((int)($legacy['aplica_gerencial'] ?? 2)) : 2;
      $ok = $this->upsert(
        $areaId,
        'cuenta',
        $code,
        $name,
        $niif,
        $ger,
        $this->defaultResultGroupForAccount($code),
        $this->defaultResultGroupForAccount($code),
        $this->defaultBalanceClassForAccount($code),
        $this->defaultBalanceClassForAccount($code),
        '',
        0,
        'sistema'
      );
      if ($ok) {
        $added++;
      }
    }

    return $added;
  }

  private function syncMissingIndicators(int $areaId): int
  {
    if ($areaId <= 0 || !$this->tableExists('finanzas_indicadores_catalogo')) {
      return 0;
    }

    $existingCodes = $this->existingCodesByType($areaId, 'indicador');
    $catalogRows = $this->listActiveIndicatorsByArea($areaId);
    $added = 0;
    foreach ($catalogRows as $row) {
      $code = $this->normalizeItemCode('indicador', (string)($row['codigo'] ?? ''));
      if ($code === '' || isset($existingCodes[$code])) {
        continue;
      }
      $name = trim((string)($row['nombre'] ?? ''));
      $ok = $this->upsert(
        $areaId,
        'indicador',
        $code,
        $name,
        1,
        1,
        '',
        '',
        '',
        '',
        'sistema'
      );
      if ($ok) {
        $added++;
      }
    }

    return $added;
  }

  /**
   * @return array<string, bool>
   */
  private function existingCodesByType(int $areaId, string $itemType): array
  {
    $type = $this->normalizeItemType($itemType);
    $stmt = $this->db->prepare(
      "SELECT item_codigo
       FROM finanzas_perfil_matriz_maestra
       WHERE area_id = ? AND item_tipo = ?"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('is', $areaId, $type);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $map = [];
    foreach ($rows as $row) {
      $code = $this->normalizeItemCode($type, (string)($row['item_codigo'] ?? ''));
      if ($code !== '') {
        $map[$code] = true;
      }
    }
    return $map;
  }

  /**
   * @return array<string, array{aplica_niif:int, aplica_gerencial:int}>
   */
  private function legacyAccountFlagsByArea(int $areaId): array
  {
    if (!$this->tableExists('finanzas_cuenta_perfil_config')) {
      return [];
    }
    if (!$this->hasColumn('finanzas_cuenta_perfil_config', 'cuenta_aux')) {
      return [];
    }
    if (!$this->hasColumn('finanzas_cuenta_perfil_config', 'aplica_niif')) {
      return [];
    }
    if (!$this->hasColumn('finanzas_cuenta_perfil_config', 'aplica_gerencial')) {
      return [];
    }

    $stmt = $this->db->prepare(
      "SELECT cuenta_aux, aplica_niif, aplica_gerencial
       FROM finanzas_cuenta_perfil_config
       WHERE area_id = ?"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $map = [];
    foreach ($rows as $row) {
      $code = $this->normalizeItemCode('cuenta', (string)($row['cuenta_aux'] ?? ''));
      if ($code === '') {
        continue;
      }
      $map[$code] = [
        'aplica_niif' => $this->normalizeFlag((int)($row['aplica_niif'] ?? 2)),
        'aplica_gerencial' => $this->normalizeFlag((int)($row['aplica_gerencial'] ?? 2)),
      ];
    }
    return $map;
  }

  /**
   * @return array<int, array{codigo:string,nombre:string}>
   */
  private function listActiveIndicatorsByArea(int $areaId): array
  {
    $hasScope = $this->hasColumn('finanzas_indicadores_catalogo', 'area_scope_id');
    $hasActive = $this->hasColumn('finanzas_indicadores_catalogo', 'activo');
    $hasId = $this->hasColumn('finanzas_indicadores_catalogo', 'id');

    if ($hasScope) {
      $sql = "SELECT codigo, nombre, area_scope_id
              FROM finanzas_indicadores_catalogo
              WHERE area_scope_id IN (0, ?)";
      if ($hasActive) {
        $sql .= " AND activo = 1";
      }
      $sql .= " ORDER BY codigo ASC, area_scope_id DESC";
      if ($hasId) {
        $sql .= ", id DESC";
      }

      $stmt = $this->db->prepare($sql);
      if ($stmt === false) {
        return [];
      }
      $stmt->bind_param('i', $areaId);
      $stmt->execute();
      $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
      $stmt->close();
    } else {
      $sql = "SELECT codigo, nombre
              FROM finanzas_indicadores_catalogo";
      if ($hasActive) {
        $sql .= " WHERE activo = 1";
      }
      $sql .= " ORDER BY codigo ASC";
      if ($hasId) {
        $sql .= ", id DESC";
      }

      $result = $this->db->query($sql);
      if (!$result instanceof \mysqli_result) {
        return [];
      }
      $rows = $result->fetch_all(MYSQLI_ASSOC);
      $result->free();
    }

    $out = [];
    foreach ($rows as $row) {
      $code = $this->normalizeItemCode('indicador', (string)($row['codigo'] ?? ''));
      if ($code === '' || isset($out[$code])) {
        continue;
      }
      $name = trim((string)($row['nombre'] ?? ''));
      $out[$code] = [
        'codigo' => $code,
        'nombre' => $name,
      ];
    }
    return array_values($out);
  }

  private function syncLegacyAccountFlags(
    int $areaId,
    string $accountCode,
    string $name,
    int $niif,
    int $gerencial,
    string $updatedBy
  ): void {
    if (!$this->tableExists('finanzas_cuenta_perfil_config')) {
      return;
    }
    if (!$this->hasColumn('finanzas_cuenta_perfil_config', 'cuenta_aux')) {
      return;
    }
    if (!$this->hasColumn('finanzas_cuenta_perfil_config', 'aplica_niif')) {
      return;
    }
    if (!$this->hasColumn('finanzas_cuenta_perfil_config', 'aplica_gerencial')) {
      return;
    }

    $safeName = substr(trim($name), 0, 180);
    $safeBy = substr(trim($updatedBy), 0, 80);
    if ($safeBy === '') {
      $safeBy = 'usuario';
    }

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_cuenta_perfil_config
        (area_id, cuenta_aux, nombre, aplica_niif, aplica_gerencial, updated_by)
       VALUES (?, ?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE
         nombre = IF(VALUES(nombre) <> '', VALUES(nombre), nombre),
         aplica_niif = VALUES(aplica_niif),
         aplica_gerencial = VALUES(aplica_gerencial),
         updated_by = VALUES(updated_by),
         updated_at = CURRENT_TIMESTAMP"
    );
    if ($stmt === false) {
      return;
    }
    $stmt->bind_param('issiis', $areaId, $accountCode, $safeName, $niif, $gerencial, $safeBy);
    $stmt->execute();
    $stmt->close();
  }

  private function normalizeItemType(string $value): string
  {
    $normalized = strtolower(trim($value));
    return $normalized === 'indicador' ? 'indicador' : 'cuenta';
  }

  private function normalizeItemSubtype(string $value, string $itemType, string $itemCode): string
  {
    $normalized = strtolower(trim($value));
    if ($itemType === 'indicador') {
      return 'indicador';
    }
    if (in_array($normalized, ['resultado', 'balance', 'otro'], true)) {
      return $normalized;
    }

    $first = substr($itemCode, 0, 1);
    if ($first === '1' || $first === '2' || $first === '3') {
      return 'balance';
    }
    if ($first === '4' || $first === '5' || $first === '6' || $first === '7') {
      return 'resultado';
    }
    return 'otro';
  }

  private function normalizeItemCode(string $itemType, string $value): string
  {
    if ($itemType === 'indicador') {
      $clean = strtoupper(trim($value));
      $clean = preg_replace('/[^A-Z0-9_]/', '', $clean) ?? '';
      return substr($clean, 0, 30);
    }
    $clean = preg_replace('/\D+/', '', $value) ?? '';
    return substr($clean, 0, 20);
  }

  private function normalizeFlag(int $value): int
  {
    if ($value === 0 || $value === 1 || $value === 2) {
      return $value;
    }
    return 2;
  }

  private function normalizeReviewed(int $value): int
  {
    return $value === 1 ? 1 : 0;
  }

  private function suggestParticipationFormula(
    string $itemType,
    string $itemSubtype,
    string $itemCode,
    string $niifResult,
    string $gerResult,
    string $niifBalance,
    string $gerBalance
  ): string {
    if ($itemType === 'indicador') {
      return 'Indicador/KPI base de analisis financiero';
    }

    if ($itemSubtype === 'balance') {
      $flow = 'Operacion';
      $prefix2 = substr($itemCode, 0, 2);
      if (in_array($prefix2, ['15', '16', '17', '18', '19'], true)) {
        $flow = 'Inversion';
      } elseif (in_array($prefix2, ['25', '26', '27', '28', '29'], true) || substr($itemCode, 0, 1) === '3') {
        $flow = 'Financiacion';
      }
      $balanceRef = $niifBalance !== '' ? $niifBalance : ($gerBalance !== '' ? $gerBalance : 'N/A');
      return 'Flujo=' . $flow . '; IndicadorBalance=' . $balanceRef;
    }

    if ($itemSubtype === 'resultado') {
      $resRef = $niifResult !== '' ? $niifResult : ($gerResult !== '' ? $gerResult : substr($itemCode, 0, 1));
      $naturaleza = in_array(substr($resRef, 0, 1), ['4'], true) ? 'Ingreso' : 'Costo/Gasto';
      return 'Resultado=' . $resRef . '; Naturaleza=' . $naturaleza;
    }

    return 'Revision manual requerida';
  }

  private function normalizeResultGroup(string $value): string
  {
    $clean = preg_replace('/\D+/', '', trim($value)) ?? '';
    return substr($clean, 0, 10);
  }

  private function normalizeBalanceClass(string $value): string
  {
    $normalized = strtoupper(trim($value));
    if ($normalized === '') {
      return '';
    }
    $aliases = [
      'AC' => 'AC',
      'ACTIVOCORRIENTE' => 'AC',
      'ANC' => 'ANC',
      'ACTIVONO CORRIENTE' => 'ANC',
      'ACTIVONOCORRIENTE' => 'ANC',
      'PC' => 'PC',
      'PASIVOCORRIENTE' => 'PC',
      'PNC' => 'PNC',
      'PASIVONO CORRIENTE' => 'PNC',
      'PASIVONOCORRIENTE' => 'PNC',
      'PAT' => 'PAT',
      'PATRIMONIO' => 'PAT',
    ];
    $key = preg_replace('/[^A-Z]+/', '', $normalized) ?? '';
    return $aliases[$key] ?? '';
  }

  private function defaultResultGroupForAccount(string $accountCode): string
  {
    $prefix2 = substr($accountCode, 0, 2);
    if ($prefix2 === '41' || $prefix2 === '42') {
      return $prefix2;
    }
    $prefix1 = substr($accountCode, 0, 1);
    if (in_array($prefix1, ['4', '5', '6', '7'], true)) {
      return $prefix1;
    }
    return '';
  }

  private function defaultBalanceClassForAccount(string $accountCode): string
  {
    $prefix1 = substr($accountCode, 0, 1);
    $prefix2 = substr($accountCode, 0, 2);
    if (in_array($prefix2, ['11', '12', '13', '14'], true)) {
      return 'AC';
    }
    if (in_array($prefix2, ['15', '16', '17', '18', '19'], true)) {
      return 'ANC';
    }
    if (in_array($prefix2, ['21', '22', '23', '24', '25', '28'], true)) {
      return 'PC';
    }
    if (in_array($prefix2, ['25', '26', '27', '28', '29'], true)) {
      return 'PNC';
    }
    if ($prefix1 === '3') {
      return 'PAT';
    }
    return '';
  }

  private function tableExists(string $table): bool
  {
    $safeTable = $this->db->real_escape_string($table);
    $result = $this->db->query("SHOW TABLES LIKE '{$safeTable}'");
    if (!$result instanceof \mysqli_result) {
      return false;
    }
    $exists = $result->num_rows > 0;
    $result->free();
    return $exists;
  }

  private function hasColumn(string $table, string $column): bool
  {
    $safeTable = preg_replace('/[^a-zA-Z0-9_]+/', '', $table) ?? '';
    $safeColumn = preg_replace('/[^a-zA-Z0-9_]+/', '', $column) ?? '';
    if ($safeTable === '' || $safeColumn === '') {
      return false;
    }
    $result = $this->db->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeColumn}'");
    if (!$result instanceof \mysqli_result) {
      return false;
    }
    $exists = $result->num_rows > 0;
    $result->free();
    return $exists;
  }

  private function ensureColumn(string $column, string $alterSql): void
  {
    if (!$this->hasColumn('finanzas_perfil_matriz_maestra', $column)) {
      $this->db->query($alterSql);
    }
  }
}
