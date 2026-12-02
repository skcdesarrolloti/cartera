<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;
use RuntimeException;

final class IndicadoresFinancierosRepository
{
  public function __construct(private mysqli $db) {}

  public function availableYears(int $areaId): array
  {
    if ($areaId <= 0) {
      return [];
    }

    $yearsMap = [];
    $appendYear = static function (array &$target, int $year): void {
      if ($year > 0) {
        $target[$year] = true;
      }
    };

    // Anios con datos contables/proyecciones (sin exigir catalogo activo).
    $stmt = $this->db->prepare(
      "SELECT DISTINCT m.anio
       FROM cuentas_proyeccion_mensual m
       INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
       WHERE c.area_id = ?"
    );
    if ($stmt !== false) {
      $stmt->bind_param('i', $areaId);
      $stmt->execute();
      $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
      $stmt->close();
      foreach ($rows as $row) {
        $appendYear($yearsMap, (int)($row['anio'] ?? 0));
      }
    }

    // Anios con "otros indicadores mensual" cargados.
    if ($this->tableExists('finanzas_otros_indicadores_mensual')) {
      $stmtOtros = $this->db->prepare(
        "SELECT DISTINCT periodo_anio
         FROM finanzas_otros_indicadores_mensual
         WHERE area_id = ?"
      );
      if ($stmtOtros !== false) {
        $stmtOtros->bind_param('i', $areaId);
        $stmtOtros->execute();
        $rowsOtros = $stmtOtros->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmtOtros->close();
        foreach ($rowsOtros as $row) {
          $appendYear($yearsMap, (int)($row['periodo_anio'] ?? 0));
        }
      }
    }

    // Respaldo: si por area no se detectan anios, tomar anios globales del modulo.
    if ($yearsMap === [] && $this->tableExists('finanzas_otros_indicadores_mensual')) {
      $stmtGlobalOtros = $this->db->prepare(
        "SELECT DISTINCT periodo_anio
         FROM finanzas_otros_indicadores_mensual"
      );
      if ($stmtGlobalOtros !== false) {
        $stmtGlobalOtros->execute();
        $rowsGlobalOtros = $stmtGlobalOtros->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmtGlobalOtros->close();
        foreach ($rowsGlobalOtros as $row) {
          $appendYear($yearsMap, (int)($row['periodo_anio'] ?? 0));
        }
      }
    }

    $years = array_map('intval', array_keys($yearsMap));
    rsort($years, SORT_NUMERIC);
    return $years;
  }

  public function buildIndicatorsDataset(int $areaId, int $year, string $mode, ?array $codes = null, string $incomeProfile = 'niif'): array
  {
    if ($areaId <= 0 || $year <= 0) {
      return ['components' => [], 'mappings' => [], 'indicators' => [], 'years' => []];
    }

    $mode = $mode === 'presupuesto' ? 'presupuesto' : 'resultado';
    $incomeProfile = strtolower(trim($incomeProfile)) === 'gerencial' ? 'gerencial' : 'niif';
    $enginePath = dirname(__DIR__, 2) . '/public/includes/finanzas_indicadores_engine.php';
    require_once $enginePath;

    $validCodes = null;
    if (is_array($codes) && $codes !== []) {
      $validCodes = [];
      foreach ($codes as $code) {
        $clean = strtoupper(trim((string)$code));
        if ($clean !== '') {
          $validCodes[] = $clean;
        }
      }
      if ($validCodes === []) {
        $validCodes = null;
      }
    }

    return fi_build_indicator_dataset($this->db, $areaId, [$year], $mode, $validCodes, $incomeProfile);
  }

  /**
   * @return array{average:float|null,sum:float,months_loaded:int,missing_months:array<int,int>,series:array<int,float>}
   */
  public function monthlyPrefixStats(int $areaId, int $year, string $prefix, string $mode = 'resultado'): array
  {
    $empty = [
      'average' => null,
      'sum' => 0.0,
      'months_loaded' => 0,
      'missing_months' => [1,2,3,4,5,6,7,8,9,10,11,12],
      'series' => [],
    ];
    if ($areaId <= 0 || $year <= 0 || trim($prefix) === '') {
      return $empty;
    }

    $column = strtolower(trim($mode)) === 'presupuesto' ? 'm.presupuesto' : 'm.resultado';
    $stmt = $this->db->prepare(
      "SELECT m.mes, c.cuenta_aux, SUM($column) AS valor
       FROM cuentas_proyeccion_mensual m
       INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
       WHERE c.area_id = ? AND m.anio = ? AND c.cuenta_aux LIKE CONCAT(?, '%')
       GROUP BY m.mes, c.cuenta_aux
       ORDER BY m.mes ASC, c.cuenta_aux ASC"
    );
    if ($stmt === false) {
      return $empty;
    }
    $stmt->bind_param('iis', $areaId, $year, $prefix);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $monthAccounts = [];
    foreach ($rows as $row) {
      $month = (int)($row['mes'] ?? 0);
      if ($month < 1 || $month > 12) {
        continue;
      }
      $account = $this->normalizeAccountCode((string)($row['cuenta_aux'] ?? ''));
      if ($account === '') {
        continue;
      }
      if (!isset($monthAccounts[$month])) {
        $monthAccounts[$month] = [];
      }
      if (!isset($monthAccounts[$month][$account])) {
        $monthAccounts[$month][$account] = 0.0;
      }
      $monthAccounts[$month][$account] += (float)($row['valor'] ?? 0.0);
    }

    $monthMap = [];
    foreach ($monthAccounts as $month => $accountTotals) {
      $total = 0.0;
      foreach ($this->leafAccountTotals($accountTotals) as $entry) {
        $total += (float)($entry['value'] ?? 0.0);
      }
      $monthMap[(int)$month] = $total;
    }

    $series = [];
    for ($month = 1; $month <= 12; $month++) {
      $series[$month] = array_key_exists($month, $monthMap) ? (float)$monthMap[$month] : 0.0;
    }
    $sum = array_sum($series);
    $average = $sum / 12.0;
    $monthsLoaded = 0;
    $missingMonths = [];
    foreach ($series as $month => $value) {
      if (array_key_exists((int)$month, $monthMap)) {
        $monthsLoaded++;
      } else {
        $missingMonths[] = (int)$month;
      }
    }

    return [
      'average' => $average,
      'sum' => $sum,
      'months_loaded' => $monthsLoaded,
      'missing_months' => $missingMonths,
      'series' => $series,
    ];
  }

  /**
   * @param array<int,string> $prefixes
   * @return array{average:float|null,sum:float,months_loaded:int,missing_months:array<int,int>,series:array<int,float>}
   */
  public function monthlyPrefixesStats(int $areaId, int $year, array $prefixes, string $mode = 'resultado'): array
  {
    $normalized = [];
    foreach ($prefixes as $prefix) {
      $clean = preg_replace('/\D+/', '', (string)$prefix) ?? '';
      if ($clean !== '') {
        $normalized[$clean] = true;
      }
    }
    $codes = array_keys($normalized);
    if ($codes === []) {
      return [
        'average' => null,
        'sum' => 0.0,
        'months_loaded' => 0,
        'missing_months' => [1,2,3,4,5,6,7,8,9,10,11,12],
        'series' => array_fill(1, 12, 0.0),
      ];
    }

    $series = array_fill(1, 12, 0.0);
    $presence = array_fill(1, 12, false);
    foreach ($codes as $prefix) {
      $stats = $this->monthlyPrefixStats($areaId, $year, (string)$prefix, $mode);
      $partSeries = is_array($stats['series'] ?? null) ? (array)$stats['series'] : [];
      $partMissing = is_array($stats['missing_months'] ?? null) ? array_map('intval', (array)$stats['missing_months']) : [];
      $missingMap = array_fill_keys($partMissing, true);
      for ($month = 1; $month <= 12; $month++) {
        $series[$month] += (float)($partSeries[$month] ?? 0.0);
        if (!isset($missingMap[$month])) {
          $presence[$month] = true;
        }
      }
    }

    $sum = array_sum($series);
    $monthsLoaded = 0;
    $missingMonths = [];
    for ($month = 1; $month <= 12; $month++) {
      if (!empty($presence[$month])) {
        $monthsLoaded++;
      } else {
        $missingMonths[] = $month;
      }
    }

    return [
      'average' => $sum / 12.0,
      'sum' => $sum,
      'months_loaded' => $monthsLoaded,
      'missing_months' => $missingMonths,
      'series' => $series,
    ];
  }

  public function hasIndicatorSchema(): bool
  {
    return $this->tableExists('finanzas_componentes')
      && $this->tableExists('finanzas_indicadores_catalogo')
      && $this->tableExists('finanzas_componente_cuentas');
  }

  public function indicatorTargets(int $areaId, int $year, string $mode, string $incomeProfile = 'niif', bool $readOnly = true): array
  {
    $incomeProfile=\App\Services\IndicatorGoalPolicyService::storageProfile($incomeProfile);
    if ($areaId <= 0 || $year <= 0) {
      return [];
    }
    if ($readOnly ? !$this->tableExists('finanzas_indicadores_objetivos') : !$this->ensureIndicatorTargetsSchema()) {
      return [];
    }

    $normalizedMode = $mode === 'presupuesto' ? 'presupuesto' : 'resultado';
    $normalizedIncomeProfile = $this->normalizeIncomeProfile($incomeProfile);
    $stmt = $this->db->prepare(
      "SELECT indicador_codigo, valor_meta, umbral_pct, observaciones, meta_origen, meta_modificada_por,
              resultado_snapshot, resultado_tendencia, plan_responsable, plan_fecha_compromiso,
              plan_avance_pct, plan_updated_at, updated_at, tendencia_updated_at
       FROM finanzas_indicadores_objetivos
       WHERE area_id = ? AND anio = 0 AND modo = ? AND perfil_meta = ?"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iss', $areaId, $normalizedMode, $normalizedIncomeProfile);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $legacyRows = [];
    $legacyStmt = $this->db->prepare(
      "SELECT indicador_codigo, valor_meta, umbral_pct, observaciones, meta_origen, meta_modificada_por,
              resultado_snapshot, resultado_tendencia, plan_responsable, plan_fecha_compromiso,
              plan_avance_pct, plan_updated_at, updated_at, tendencia_updated_at
       FROM finanzas_indicadores_objetivos
       WHERE area_id = ? AND anio = ? AND modo = ? AND perfil_meta = ?"
    );
    if ($legacyStmt !== false) {
      $legacyStmt->bind_param('iiss', $areaId, $year, $normalizedMode, $normalizedIncomeProfile);
      $legacyStmt->execute();
      $legacyRows = $legacyStmt->get_result()->fetch_all(MYSQLI_ASSOC);
      $legacyStmt->close();
    }

    // Mezcla: primero universal (anio=0), luego completa faltantes con legado anual.
    $rowsByCode = [];
    foreach ($rows as $row) {
      $code = $this->sanitizeIndicatorCode((string)($row['indicador_codigo'] ?? ''));
      if ($code === '') {
        continue;
      }
      $rowsByCode[$code] = $row;
    }
    foreach ($legacyRows as $row) {
      $code = $this->sanitizeIndicatorCode((string)($row['indicador_codigo'] ?? ''));
      if ($code === '' || isset($rowsByCode[$code])) {
        continue;
      }
      $rowsByCode[$code] = $row;
    }
    $rows = array_values($rowsByCode);

    $out = [];
    foreach ($rows as $row) {
      $code = $this->sanitizeIndicatorCode((string)($row['indicador_codigo'] ?? ''));
      if ($code === '') {
        continue;
      }
      $out[$code] = [
        'meta' => (float)($row['valor_meta'] ?? 0.0),
        'umbral_pct' => array_key_exists('umbral_pct', $row) && $row['umbral_pct'] !== null ? (float)$row['umbral_pct'] : null,
        'observacion' => trim((string)($row['observaciones'] ?? '')),
        'source' => trim((string)($row['meta_origen'] ?? 'usuario')),
        'modified_by' => trim((string)($row['meta_modificada_por'] ?? 'Usuario')),
        'result_snapshot' => array_key_exists('resultado_snapshot', $row) && $row['resultado_snapshot'] !== null ? (float)$row['resultado_snapshot'] : null,
        'result_trend' => trim((string)($row['resultado_tendencia'] ?? 'sin_base')),
        'plan_owner' => trim((string)($row['plan_responsable'] ?? '')),
        'plan_due_date' => trim((string)($row['plan_fecha_compromiso'] ?? '')),
        'plan_progress_pct' => array_key_exists('plan_avance_pct', $row) && $row['plan_avance_pct'] !== null ? (float)$row['plan_avance_pct'] : 0.0,
        'plan_updated_at' => trim((string)($row['plan_updated_at'] ?? '')),
        'updated_at' => trim((string)($row['updated_at'] ?? '')),
        'trend_updated_at' => trim((string)($row['tendencia_updated_at'] ?? '')),
      ];
    }
    return $out;
  }

  public function saveIndicatorTarget(
    int $areaId,
    int $year,
    string $mode,
    string $indicatorCode,
    float $targetValue,
    string $notes = '',
    string $incomeProfile = 'niif',
    string $targetSource = 'usuario',
    string $modifiedBy = 'Usuario',
    ?float $resultSnapshot = null,
    string $resultTrend = 'sin_base',
    ?float $thresholdPct = null,
    string $planOwner = '',
    ?string $planDueDate = null,
    ?float $planProgressPct = null
  ): void
  {
    $incomeProfile=\App\Services\IndicatorGoalPolicyService::storageProfile($incomeProfile);
    if ($areaId <= 0) {
      throw new RuntimeException('Debe seleccionar un área válida.');
    }
    if ($year <= 0) {
      throw new RuntimeException('Debe seleccionar un año válido.');
    }

    $normalizedMode = $mode === 'presupuesto' ? 'presupuesto' : 'resultado';
    $normalizedIncomeProfile = $this->normalizeIncomeProfile($incomeProfile);
    $normalizedTargetSource = $this->normalizeTargetSource($targetSource);
    $normalizedResultTrend = $this->normalizeResultTrend($resultTrend);
    $normalizedModifiedBy = substr(trim($modifiedBy), 0, 120);
    if ($normalizedModifiedBy === '') {
      $normalizedModifiedBy = 'Usuario';
    }
    $normalizedPlanOwner = substr(trim($planOwner), 0, 120);
    $normalizedPlanDueDate = $this->normalizePlanDueDate($planDueDate);
    $planDueHasValue = $normalizedPlanDueDate !== null;
    $planDueValue = $planDueHasValue ? $normalizedPlanDueDate : '';
    $normalizedPlanProgress = $this->normalizePlanProgress($planProgressPct);
    $normalizedThresholdPct = $this->normalizeThresholdPct($thresholdPct);
    $thresholdHasValue = $normalizedThresholdPct !== null;
    $thresholdValue = $thresholdHasValue ? $normalizedThresholdPct : 0.0;
    $code = $this->sanitizeIndicatorCode($indicatorCode);
    if ($code === '') {
      throw new RuntimeException('Debe seleccionar un indicador válido.');
    }
    if (!is_finite($targetValue)) {
      throw new RuntimeException('La meta del indicador no es válida.');
    }
    if (!$this->ensureIndicatorTargetsSchema()) {
      throw new RuntimeException('No se pudo preparar el esquema de metas por indicador.');
    }

    $notes = substr(trim($notes), 0, 255);
    $snapshotHasValue = $resultSnapshot !== null && is_finite($resultSnapshot);
    $snapshotValue = $snapshotHasValue ? (float)$resultSnapshot : 0.0;

    $previousMeta = null;
    $universalYear = 0;
    $previousStmt = $this->db->prepare(
      "SELECT valor_meta
       FROM finanzas_indicadores_objetivos
       WHERE area_id = ? AND anio = ? AND modo = ? AND perfil_meta = ? AND indicador_codigo = ?
       LIMIT 1"
    );
    if ($previousStmt !== false) {
      $previousStmt->bind_param('iisss', $areaId, $universalYear, $normalizedMode, $normalizedIncomeProfile, $code);
      $previousStmt->execute();
      $previousRow = $previousStmt->get_result()->fetch_assoc() ?: [];
      $previousStmt->close();
      if (array_key_exists('valor_meta', $previousRow) && $previousRow['valor_meta'] !== null) {
        $previousMeta = (float)$previousRow['valor_meta'];
      }
    }
    $previousMetaHasValue = $previousMeta !== null;
    $previousMetaValue = $previousMetaHasValue ? (float)$previousMeta : 0.0;

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_indicadores_objetivos
       (area_id, anio, modo, perfil_meta, indicador_codigo, valor_meta, observaciones, meta_origen, meta_modificada_por,
        umbral_pct, resultado_snapshot, resultado_tendencia, tendencia_updated_at, plan_responsable, plan_fecha_compromiso, plan_avance_pct, plan_updated_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, IF(? = 1, ?, NULL), IF(? = 1, ?, NULL), ?, CURRENT_TIMESTAMP, ?, IF(? = 1, ?, NULL), ?, CURRENT_TIMESTAMP)
       ON DUPLICATE KEY UPDATE
         valor_meta = VALUES(valor_meta),
         observaciones = VALUES(observaciones),
         meta_origen = VALUES(meta_origen),
         meta_modificada_por = VALUES(meta_modificada_por),
         umbral_pct = VALUES(umbral_pct),
         resultado_snapshot = VALUES(resultado_snapshot),
         resultado_tendencia = VALUES(resultado_tendencia),
         plan_responsable = VALUES(plan_responsable),
         plan_fecha_compromiso = VALUES(plan_fecha_compromiso),
         plan_avance_pct = VALUES(plan_avance_pct),
         plan_updated_at = CURRENT_TIMESTAMP,
         tendencia_updated_at = CURRENT_TIMESTAMP,
         updated_at = CURRENT_TIMESTAMP"
    );
    if ($stmt === false) {
      throw new RuntimeException('No se pudo guardar la meta del indicador.');
    }
    $snapshotFlag = $snapshotHasValue ? 1 : 0;
    $planDueFlag = $planDueHasValue ? 1 : 0;
    $thresholdFlag = $thresholdHasValue ? 1 : 0;
    $stmt->bind_param(
      'iisssdsssididssisd',
      $areaId,
      $universalYear,
      $normalizedMode,
      $normalizedIncomeProfile,
      $code,
      $targetValue,
      $notes,
      $normalizedTargetSource,
      $normalizedModifiedBy,
      $thresholdFlag,
      $thresholdValue,
      $snapshotFlag,
      $snapshotValue,
      $normalizedResultTrend,
      $normalizedPlanOwner,
      $planDueFlag,
      $planDueValue,
      $normalizedPlanProgress
    );
    $stmt->execute();
    $stmt->close();

    if ($this->ensureIndicatorTargetsHistorySchema()) {
      $historyStmt = $this->db->prepare(
        "INSERT INTO finanzas_indicadores_objetivos_historial
         (area_id, anio, modo, perfil_meta, indicador_codigo, valor_meta_anterior, valor_meta_nuevo, umbral_pct_nuevo, observaciones, meta_origen, meta_modificada_por,
          resultado_snapshot, resultado_tendencia, plan_responsable, plan_fecha_compromiso, plan_avance_pct)
         VALUES (?, ?, ?, ?, ?, IF(? = 1, ?, NULL), ?, IF(? = 1, ?, NULL), ?, ?, ?, IF(? = 1, ?, NULL), ?, ?, IF(? = 1, ?, NULL), ?)"
      );
      if ($historyStmt !== false) {
        $previousMetaFlag = $previousMetaHasValue ? 1 : 0;
        $historyThresholdFlag = $thresholdHasValue ? 1 : 0;
        $historyStmt->bind_param(
          'iisssiddidsssidssisd',
          $areaId,
          $universalYear,
          $normalizedMode,
          $normalizedIncomeProfile,
          $code,
          $previousMetaFlag,
          $previousMetaValue,
          $targetValue,
          $historyThresholdFlag,
          $thresholdValue,
          $notes,
          $normalizedTargetSource,
          $normalizedModifiedBy,
          $snapshotFlag,
          $snapshotValue,
          $normalizedResultTrend,
          $normalizedPlanOwner,
          $planDueFlag,
          $planDueValue,
          $normalizedPlanProgress
        );
        $historyStmt->execute();
        $historyStmt->close();
      }
    }
  }

  /**
   * @return array<string, array<string,mixed>>
   */
  public function thresholdMatrix(int $areaId, int $year, string $mode, string $incomeProfile = 'gerencial'): array
  {
    if ($areaId <= 0 || $year <= 0) {
      return [];
    }
    if (!$this->ensureThresholdMatrixSchema()) {
      return [];
    }
    $universalYear = 0;
    $normalizedMode = $mode === 'presupuesto' ? 'presupuesto' : 'resultado';
    $normalizedIncomeProfile = $this->normalizeIncomeProfile($incomeProfile);
    // Umbrales universales por area/perfil/modo: se persisten en anio = 0.
    // Compatibilidad: se mezcla con legado anual para no perder configuracion previa.
    $stmt = $this->db->prepare(
      "SELECT indicador_codigo, naturaleza, fuente, frecuencia, accion_correctiva, unidad,
              umbral_rojo, umbral_amarillo, umbral_verde, umbral_exceso
       FROM finanzas_indicadores_umbral_matriz
       WHERE area_id = ? AND anio = 0 AND modo = ? AND perfil_meta = ?"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iss', $areaId, $normalizedMode, $normalizedIncomeProfile);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $legacyRows = [];
    $legacyStmt = $this->db->prepare(
      "SELECT indicador_codigo, naturaleza, fuente, frecuencia, accion_correctiva, unidad,
              umbral_rojo, umbral_amarillo, umbral_verde, umbral_exceso
       FROM finanzas_indicadores_umbral_matriz
       WHERE area_id = ? AND anio = ? AND modo = ? AND perfil_meta = ?"
    );
    if ($legacyStmt !== false) {
      $legacyStmt->bind_param('iiss', $areaId, $year, $normalizedMode, $normalizedIncomeProfile);
      $legacyStmt->execute();
      $legacyRows = $legacyStmt->get_result()->fetch_all(MYSQLI_ASSOC);
      $legacyStmt->close();
    }

    // Mezcla: primero universal (anio=0), luego completa faltantes con legado anual.
    $rowsByCode = [];
    foreach ($rows as $row) {
      $code = $this->sanitizeIndicatorCode((string)($row['indicador_codigo'] ?? ''));
      if ($code === '') {
        continue;
      }
      $rowsByCode[$code] = $row;
    }
    foreach ($legacyRows as $row) {
      $code = $this->sanitizeIndicatorCode((string)($row['indicador_codigo'] ?? ''));
      if ($code === '' || isset($rowsByCode[$code])) {
        continue;
      }
      $rowsByCode[$code] = $row;
    }
    $rows = array_values($rowsByCode);

    $out = [];
    foreach ($rows as $row) {
      $code = $this->sanitizeIndicatorCode((string)($row['indicador_codigo'] ?? ''));
      if ($code === '') {
        continue;
      }
      $out[$code] = [
        'naturaleza' => trim((string)($row['naturaleza'] ?? '')),
        'fuente' => trim((string)($row['fuente'] ?? '')),
        'frecuencia' => trim((string)($row['frecuencia'] ?? '')),
        'accion_correctiva' => trim((string)($row['accion_correctiva'] ?? '')),
        'unidad' => trim((string)($row['unidad'] ?? '')),
        'umbral_rojo' => $row['umbral_rojo'] !== null ? (float)$row['umbral_rojo'] : null,
        'umbral_amarillo' => $row['umbral_amarillo'] !== null ? (float)$row['umbral_amarillo'] : null,
        'umbral_verde' => $row['umbral_verde'] !== null ? (float)$row['umbral_verde'] : null,
        'umbral_exceso' => $row['umbral_exceso'] !== null ? (float)$row['umbral_exceso'] : null,
      ];
    }
    return $out;
  }

  public function saveThresholdMatrixRow(
    int $areaId,
    int $year,
    string $mode,
    string $incomeProfile,
    string $indicatorCode,
    array $payload
  ): void {
    if ($areaId <= 0 || $year <= 0) {
      throw new RuntimeException('Area o anio invalido para guardar matriz de umbrales.');
    }
    if (!$this->ensureThresholdMatrixSchema()) {
      throw new RuntimeException('No se pudo preparar la tabla de matriz de umbrales.');
    }
    $code = $this->sanitizeIndicatorCode($indicatorCode);
    if ($code === '') {
      throw new RuntimeException('Codigo de indicador invalido en matriz de umbrales.');
    }
    $normalizedMode = $mode === 'presupuesto' ? 'presupuesto' : 'resultado';
    $normalizedIncomeProfile = $this->normalizeIncomeProfile($incomeProfile);
    $naturaleza = substr(trim((string)($payload['naturaleza'] ?? '')), 0, 40);
    $fuente = substr(trim((string)($payload['fuente'] ?? '')), 0, 180);
    $frecuencia = substr(trim((string)($payload['frecuencia'] ?? '')), 0, 30);
    $accion = substr(trim((string)($payload['accion_correctiva'] ?? '')), 0, 600);
    $unidad = substr(trim((string)($payload['unidad'] ?? '')), 0, 20);
    $uRojo = $this->parseNullableNumeric($payload['umbral_rojo'] ?? null);
    $uAmarillo = $this->parseNullableNumeric($payload['umbral_amarillo'] ?? null);
    $uVerde = $this->parseNullableNumeric($payload['umbral_verde'] ?? null);
    $uExceso = $this->parseNullableNumeric($payload['umbral_exceso'] ?? null);

    // Persistencia universal: anio=0 para no duplicar por vigencia anual.
    $universalYear = 0;
    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_indicadores_umbral_matriz
       (area_id, anio, modo, perfil_meta, indicador_codigo, naturaleza, fuente, frecuencia, accion_correctiva, unidad,
        umbral_rojo, umbral_amarillo, umbral_verde, umbral_exceso)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE
         naturaleza = VALUES(naturaleza),
         fuente = VALUES(fuente),
         frecuencia = VALUES(frecuencia),
         accion_correctiva = VALUES(accion_correctiva),
         unidad = VALUES(unidad),
         umbral_rojo = VALUES(umbral_rojo),
         umbral_amarillo = VALUES(umbral_amarillo),
         umbral_verde = VALUES(umbral_verde),
         umbral_exceso = VALUES(umbral_exceso),
         updated_at = CURRENT_TIMESTAMP"
    );
    if ($stmt === false) {
      throw new RuntimeException('No se pudo preparar el guardado de matriz de umbrales.');
    }
    $stmt->bind_param(
      'iissssssssdddd',
      $areaId,
      $universalYear,
      $normalizedMode,
      $normalizedIncomeProfile,
      $code,
      $naturaleza,
      $fuente,
      $frecuencia,
      $accion,
      $unidad,
      $uRojo,
      $uAmarillo,
      $uVerde,
      $uExceso
    );
    if (!$stmt->execute()) {
      $stmt->close();
      throw new RuntimeException('No se pudo guardar la fila de matriz de umbrales.');
    }
    $stmt->close();
  }

  private function normalizeThresholdPct(?float $thresholdPct): ?float
  {
    if ($thresholdPct === null || !is_finite($thresholdPct)) {
      return null;
    }
    $value = (float)$thresholdPct;
    if ($value < 0.0) {
      $value = 0.0;
    }
    if ($value > 100.0) {
      $value = 100.0;
    }
    return $value;
  }

  public function kpiTotals(int $areaId, int $year, array $accountFilters = [], int $cutoffMonth = 0): array
  {
    if ($areaId <= 0 || $year <= 0) {
      return [
        'ingresos' => ['presupuesto' => 0.0, 'resultado' => 0.0],
        'gastos' => ['presupuesto' => 0.0, 'resultado' => 0.0],
      ];
    }

    $cutoffMonth = max(0, min(12, $cutoffMonth));
    $monthFilterSql = '';
    $monthTypes = '';
    $monthValues = [];
    if ($cutoffMonth > 0) {
      $monthFilterSql = ' AND m.mes <= ?';
      $monthTypes = 'i';
      $monthValues[] = $cutoffMonth;
    }
    $leafFilterSql = " AND NOT (
      EXISTS (
        SELECT 1
        FROM cuentas_catalogo c2
        INNER JOIN cuentas_proyeccion_mensual m2 ON m2.catalogo_id = c2.id AND m2.anio = m.anio
        WHERE c2.area_id = c.area_id
          AND c2.activo = 1
          AND c2.cuenta_aux LIKE CONCAT(c.cuenta_aux, '%')
          AND CHAR_LENGTH(c2.cuenta_aux) > CHAR_LENGTH(c.cuenta_aux)"
      . ($cutoffMonth > 0 ? " AND m2.mes <= " . (int)$cutoffMonth : "")
      . " AND (ABS(m2.presupuesto) > 0.000001 OR ABS(m2.resultado) > 0.000001)
      )
      AND ABS(m.presupuesto) <= 0.000001
      AND ABS(m.resultado) <= 0.000001
    ) AND NOT (
      CHAR_LENGTH(c.cuenta_aux) >= 8
      AND c.cuenta_aux LIKE '%00'
      AND EXISTS (
        SELECT 1
        FROM cuentas_catalogo c3
        INNER JOIN cuentas_proyeccion_mensual m3 ON m3.catalogo_id = c3.id AND m3.anio = m.anio
        WHERE c3.area_id = c.area_id
          AND c3.activo = 1
          AND c3.cuenta_aux <> c.cuenta_aux
          AND CHAR_LENGTH(c3.cuenta_aux) > CHAR_LENGTH(TRIM(TRAILING '0' FROM c.cuenta_aux))
          AND c3.cuenta_aux LIKE CONCAT(TRIM(TRAILING '0' FROM c.cuenta_aux), '%')"
      . ($cutoffMonth > 0 ? " AND m3.mes <= " . (int)$cutoffMonth : "")
      . " AND (ABS(m3.presupuesto) > 0.000001 OR ABS(m3.resultado) > 0.000001)
      )
    )";

    [$conditionSql, $types, $values] = $this->accountFilterCondition($accountFilters);
    $sql = "SELECT c.cuenta_aux,
                   SUM(m.presupuesto) AS presupuesto,
                   SUM(m.resultado) AS resultado
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ? AND CHAR_LENGTH(c.cuenta_aux) = 8
              $monthFilterSql
              AND (c.cuenta_aux LIKE '41%' OR c.cuenta_aux LIKE '42%' OR c.cuenta_aux LIKE '5%')
              $leafFilterSql
              AND ($conditionSql)
            GROUP BY c.cuenta_aux";
    $stmt = $this->db->prepare($sql);
    $bindTypes = 'ii' . $monthTypes . $types;
    $bindValues = [$areaId, $year, ...$monthValues, ...$values];
    $stmt->bind_param($bindTypes, ...$bindValues);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $totals = [
      'ingresos' => ['presupuesto' => 0.0, 'resultado' => 0.0],
      'gastos' => ['presupuesto' => 0.0, 'resultado' => 0.0],
    ];

    foreach ($rows as $row) {
      $aux = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? '')) ?? '';
      $bucket = str_starts_with($aux, '5') ? 'gastos' : 'ingresos';
      $totals[$bucket]['presupuesto'] += (float)($row['presupuesto'] ?? 0);
      $totals[$bucket]['resultado'] += (float)($row['resultado'] ?? 0);
    }

    return $totals;
  }

  public function topAccounts(int $areaId, int $year, int $limit = 20, array $accountFilters = [], int $cutoffMonth = 0): array
  {
    if ($areaId <= 0 || $year <= 0) {
      return [];
    }
    $limit = max(1, min(200, $limit));
    $cutoffMonth = max(0, min(12, $cutoffMonth));
    $monthFilterSql = '';
    $monthTypes = '';
    $monthValues = [];
    if ($cutoffMonth > 0) {
      $monthFilterSql = ' AND m.mes <= ?';
      $monthTypes = 'i';
      $monthValues[] = $cutoffMonth;
    }
    $leafFilterSql = " AND NOT (
      EXISTS (
        SELECT 1
        FROM cuentas_catalogo c2
        INNER JOIN cuentas_proyeccion_mensual m2 ON m2.catalogo_id = c2.id AND m2.anio = m.anio
        WHERE c2.area_id = c.area_id
          AND c2.activo = 1
          AND c2.cuenta_aux LIKE CONCAT(c.cuenta_aux, '%')
          AND CHAR_LENGTH(c2.cuenta_aux) > CHAR_LENGTH(c.cuenta_aux)"
      . ($cutoffMonth > 0 ? " AND m2.mes <= " . (int)$cutoffMonth : "")
      . " AND (ABS(m2.presupuesto) > 0.000001 OR ABS(m2.resultado) > 0.000001)
      )
      AND ABS(m.presupuesto) <= 0.000001
      AND ABS(m.resultado) <= 0.000001
    ) AND NOT (
      CHAR_LENGTH(c.cuenta_aux) >= 8
      AND c.cuenta_aux LIKE '%00'
      AND EXISTS (
        SELECT 1
        FROM cuentas_catalogo c3
        INNER JOIN cuentas_proyeccion_mensual m3 ON m3.catalogo_id = c3.id AND m3.anio = m.anio
        WHERE c3.area_id = c.area_id
          AND c3.activo = 1
          AND c3.cuenta_aux <> c.cuenta_aux
          AND CHAR_LENGTH(c3.cuenta_aux) > CHAR_LENGTH(TRIM(TRAILING '0' FROM c.cuenta_aux))
          AND c3.cuenta_aux LIKE CONCAT(TRIM(TRAILING '0' FROM c.cuenta_aux), '%')"
      . ($cutoffMonth > 0 ? " AND m3.mes <= " . (int)$cutoffMonth : "")
      . " AND (ABS(m3.presupuesto) > 0.000001 OR ABS(m3.resultado) > 0.000001)
      )
    )";

    [$conditionSql, $types, $values] = $this->accountFilterCondition($accountFilters);
    $sql = "SELECT c.cuenta_mayor, c.cuenta_aux, c.nombre,
                   SUM(m.presupuesto) AS presupuesto,
                   SUM(m.resultado) AS resultado
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ? AND CHAR_LENGTH(c.cuenta_aux) = 8
              $monthFilterSql
              $leafFilterSql
              AND ($conditionSql)
            GROUP BY c.cuenta_mayor, c.cuenta_aux, c.nombre
            ORDER BY ABS(SUM(m.resultado)) DESC, c.cuenta_aux ASC
            LIMIT $limit";
    $stmt = $this->db->prepare($sql);
    $bindTypes = 'ii' . $monthTypes . $types;
    $bindValues = [$areaId, $year, ...$monthValues, ...$values];
    $stmt->bind_param($bindTypes, ...$bindValues);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $presupuesto = (float)($row['presupuesto'] ?? 0);
      $resultado = (float)($row['resultado'] ?? 0);
      $out[] = [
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

  public function kpiMonthlyTotals(int $areaId, int $year, array $accountFilters = []): array
  {
    if ($areaId <= 0 || $year <= 0) {
      return [];
    }

    $leafFilterSql = " AND NOT (
      EXISTS (
        SELECT 1
        FROM cuentas_catalogo c2
        INNER JOIN cuentas_proyeccion_mensual m2 ON m2.catalogo_id = c2.id AND m2.anio = m.anio
        WHERE c2.area_id = c.area_id
          AND c2.activo = 1
          AND c2.cuenta_aux LIKE CONCAT(c.cuenta_aux, '%')
          AND CHAR_LENGTH(c2.cuenta_aux) > CHAR_LENGTH(c.cuenta_aux)
          AND (ABS(m2.presupuesto) > 0.000001 OR ABS(m2.resultado) > 0.000001)
      )
      AND ABS(m.presupuesto) <= 0.000001
      AND ABS(m.resultado) <= 0.000001
    ) AND NOT (
      CHAR_LENGTH(c.cuenta_aux) >= 8
      AND c.cuenta_aux LIKE '%00'
      AND EXISTS (
        SELECT 1
        FROM cuentas_catalogo c3
        INNER JOIN cuentas_proyeccion_mensual m3 ON m3.catalogo_id = c3.id AND m3.anio = m.anio AND m3.mes = m.mes
        WHERE c3.area_id = c.area_id
          AND c3.activo = 1
          AND c3.cuenta_aux <> c.cuenta_aux
          AND CHAR_LENGTH(c3.cuenta_aux) > CHAR_LENGTH(TRIM(TRAILING '0' FROM c.cuenta_aux))
          AND c3.cuenta_aux LIKE CONCAT(TRIM(TRAILING '0' FROM c.cuenta_aux), '%')
          AND (ABS(m3.presupuesto) > 0.000001 OR ABS(m3.resultado) > 0.000001)
      )
    )";

    [$conditionSql, $types, $values] = $this->accountFilterCondition($accountFilters);
    $sql = "SELECT m.mes,
                   SUM(CASE WHEN c.cuenta_aux LIKE '41%' OR c.cuenta_aux LIKE '42%' THEN m.presupuesto ELSE 0 END) AS ingresos_presupuesto,
                   SUM(CASE WHEN c.cuenta_aux LIKE '41%' OR c.cuenta_aux LIKE '42%' THEN m.resultado ELSE 0 END) AS ingresos_resultado,
                   SUM(CASE WHEN c.cuenta_aux LIKE '5%' THEN m.presupuesto ELSE 0 END) AS gastos_presupuesto,
                   SUM(CASE WHEN c.cuenta_aux LIKE '5%' THEN m.resultado ELSE 0 END) AS gastos_resultado
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ? AND CHAR_LENGTH(c.cuenta_aux) = 8
              $leafFilterSql
              AND ($conditionSql)
            GROUP BY m.mes";
    $stmt = $this->db->prepare($sql);
    $bindTypes = 'ii' . $types;
    $bindValues = [$areaId, $year, ...$values];
    $stmt->bind_param($bindTypes, ...$bindValues);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    for ($month = 1; $month <= 12; $month++) {
      $out[$month] = [
        'mes' => $month,
        'ingresos_presupuesto' => 0.0,
        'ingresos_resultado' => 0.0,
        'gastos_presupuesto' => 0.0,
        'gastos_resultado' => 0.0,
      ];
    }

    foreach ($rows as $row) {
      $month = (int)($row['mes'] ?? 0);
      if ($month < 1 || $month > 12) {
        continue;
      }
      $out[$month] = [
        'mes' => $month,
        'ingresos_presupuesto' => (float)($row['ingresos_presupuesto'] ?? 0),
        'ingresos_resultado' => (float)($row['ingresos_resultado'] ?? 0),
        'gastos_presupuesto' => (float)($row['gastos_presupuesto'] ?? 0),
        'gastos_resultado' => (float)($row['gastos_resultado'] ?? 0),
      ];
    }

    return array_values($out);
  }

  /**
   * @return array<int, array{
   *   mes:int,
   *   facturacion_presupuesto:float,
   *   facturacion_resultado:float,
   *   recaudos_presupuesto:float,
   *   recaudos_resultado:float,
   *   saldo_cartera_presupuesto:float,
   *   saldo_cartera_resultado:float
   * }>
   */
  /** Read-only alternatives: never merges billing from different operational areas. */
  public function tenantBillingAlternatives(int $year,int $cut): array
  {
    if(!$this->tableExists('finanzas_otros_indicadores_mensual'))return [];
    $stmt=$this->db->prepare("SELECT DISTINCT t.area_id,a.nombre FROM finanzas_otros_indicadores_mensual t INNER JOIN areas a ON a.id=t.area_id WHERE t.periodo_anio=? AND UPPER(t.indicador) LIKE '%FACTURACION%ARRENDATARIOS%' ORDER BY t.area_id");
    if(!$stmt)return [];
    $stmt->bind_param('i',$year);$stmt->execute();$areas=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();$out=[];
    foreach($areas as$a){$sum=0.;$complete=true;
      foreach($this->monthlyCollectionBase((int)$a['area_id'],$year)as$m)if($m['mes']<=max(1,min(12,$cut))){
        if(empty($m['facturacion_arrendatarios_present']))$complete=false;
        else $sum+=(float)$m['facturacion_arrendatarios_resultado'];
      }
      $out[]=['area'=>(int)$a['area_id'],'name'=>$a['nombre'],'value'=>$complete?$sum:null];
    }return $out;
  }

  public function monthlyCollectionBase(int $areaId, int $year): array
  {
    $out = [];
    for ($month = 1; $month <= 12; $month++) {
      $out[$month] = [
        'mes' => $month,
        'facturacion_presupuesto' => 0.0,
        'facturacion_resultado' => 0.0,
        'recaudos_presupuesto' => 0.0,
        'recaudos_resultado' => 0.0,
        'saldo_cartera_presupuesto' => 0.0,
        'saldo_cartera_resultado' => 0.0,
        'facturacion_present' => false, 'recaudos_present' => false, 'saldo_cartera_present' => false,
        'facturacion_arrendatarios_present' => false,
        'facturacion_arrendatarios_resultado' => null,
        'facturacion_arrendatarios_area_id' => $areaId,
      ];
    }

    if ($areaId <= 0 || $year <= 0 || !$this->tableExists('finanzas_otros_indicadores_mensual')) {
      return array_values($out);
    }

    $stmt = $this->db->prepare(
      "SELECT src.indicador, src.periodo_mes,
              SUM(src.presupuesto) AS presupuesto,
              SUM(src.resultado) AS resultado
       FROM (
         SELECT t.id, t.periodo_mes, t.indicador, t.presupuesto, t.resultado
         FROM finanzas_otros_indicadores_mensual t
         INNER JOIN (
           SELECT MAX(s.id) AS keep_id
           FROM finanzas_otros_indicadores_mensual s
           WHERE s.area_id = ? AND s.periodo_anio = ?
             AND (
               COALESCE(s.funcionario_id, 0) = 0
               OR NOT EXISTS (
                 SELECT 1
                 FROM finanzas_otros_indicadores_mensual z
                 WHERE z.area_id = s.area_id
                   AND z.periodo_anio = s.periodo_anio
                   AND z.periodo_mes = s.periodo_mes
                   AND UPPER(TRIM(z.indicador)) = UPPER(TRIM(s.indicador))
                   AND COALESCE(z.funcionario_id, 0) = 0
               )
             )
           GROUP BY s.periodo_mes, UPPER(TRIM(s.indicador)), COALESCE(s.funcionario_id, 0)
         ) latest ON latest.keep_id = t.id
       ) src
       GROUP BY src.indicador, src.periodo_mes"
    );
    if ($stmt === false) {
      return array_values($out);
    }
    $stmt->bind_param('ii', $areaId, $year);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $normalize = static function (string $value): string {
      $value = strtoupper(trim($value));
      $value = str_replace(
        ['Á', 'É', 'Í', 'Ó', 'Ú', 'Ñ', 'Ã', 'Ã‰', 'Ã', 'Ã“', 'Ãš', 'Ã‘', 'ÃƒÂ¡', 'ÃƒÂ©', 'ÃƒÂ­', 'ÃƒÂ³', 'ÃƒÂº', 'ÃƒÂ±'],
        ['A', 'E', 'I', 'O', 'U', 'N', 'A', 'E', 'I', 'O', 'U', 'N', 'A', 'E', 'I', 'O', 'U', 'N'],
        $value
      );
      $value = preg_replace('/[^A-Z0-9 ]+/', ' ', $value) ?? '';
      $value = preg_replace('/\s+/', ' ', $value) ?? '';
      return trim($value);
    };
    $normalizeTokens = static function (array $tokens) use ($normalize): array {
      $outTokens = [];
      foreach ($tokens as $token) {
        $normalized = $normalize((string)$token);
        if ($normalized !== '') {
          $outTokens[] = $normalized;
        }
      }
      return $outTokens;
    };
    $matchesAny = static function (string $haystack, array $tokens): bool {
      if ($haystack === '' || $tokens === []) {
        return false;
      }
      foreach ($tokens as $token) {
        if ($token !== '' && str_contains($haystack, $token)) {
          return true;
        }
      }
      return false;
    };

    $facturacionArrendatariosTokens = $normalizeTokens(['FACTURACION ARRENDATARIOS']);
    $facturacionNuevosTokens = $normalizeTokens(['FACTURACION NUEVOS NEGOCIOS']);
    $facturacionComponentTokens = $normalizeTokens(['FACTURACION ARRENDATARIOS', 'FACTURACION NUEVOS NEGOCIOS']);
    $facturacionTotalTokens = $normalizeTokens(['VALOR FACTURADO EN EL MES', 'FACTURADO EN EL MES', 'FACTURADO', 'FACTURACION TOTAL']);
    $recaudosTokens = $normalizeTokens(['RECAUDOS TOTALES']);
    $saldoCarteraTokens = $normalizeTokens(['SALDOS DE CARTERA', 'SALDO CARTERA']);
    $facturacionMonthly = [];
    for ($month = 1; $month <= 12; $month++) {
      $facturacionMonthly[$month] = [
        'total_presupuesto' => 0.0,
        'total_resultado' => 0.0,
        'total_found' => false,
        'arrendatarios_presupuesto' => 0.0,
        'arrendatarios_resultado' => 0.0,
        'arrendatarios_found' => false,
        'nuevos_presupuesto' => 0.0,
        'nuevos_resultado' => 0.0,
        'nuevos_found' => false,
        'components_presupuesto' => 0.0,
        'components_resultado' => 0.0,
      ];
    }

    foreach ($rows as $row) {
      $month = (int)($row['periodo_mes'] ?? 0);
      if ($month < 1 || $month > 12 || !isset($out[$month])) {
        continue;
      }

      $indicator = $normalize((string)($row['indicador'] ?? ''));
      if ($indicator === '') {
        continue;
      }
      $presupuesto = (float)($row['presupuesto'] ?? 0.0);
      $resultado = (float)($row['resultado'] ?? 0.0);

      if ($matchesAny($indicator,$facturacionTotalTokens)||$matchesAny($indicator,$facturacionComponentTokens)) $out[$month]['facturacion_present']=true;
      if ($matchesAny($indicator, $facturacionTotalTokens)) {
        $facturacionMonthly[$month]['total_presupuesto'] += $presupuesto;
        $facturacionMonthly[$month]['total_resultado'] += $resultado;
        $facturacionMonthly[$month]['total_found'] = true;
      } elseif ($matchesAny($indicator, $facturacionArrendatariosTokens)) {
        $facturacionMonthly[$month]['arrendatarios_presupuesto'] += $presupuesto;
        $facturacionMonthly[$month]['arrendatarios_resultado'] += $resultado;
        $facturacionMonthly[$month]['arrendatarios_found'] = true;
        $facturacionMonthly[$month]['components_presupuesto'] += $presupuesto;
        $facturacionMonthly[$month]['components_resultado'] += $resultado;
      } elseif ($matchesAny($indicator, $facturacionNuevosTokens)) {
        $facturacionMonthly[$month]['nuevos_presupuesto'] += $presupuesto;
        $facturacionMonthly[$month]['nuevos_resultado'] += $resultado;
        $facturacionMonthly[$month]['nuevos_found'] = true;
        $facturacionMonthly[$month]['components_presupuesto'] += $presupuesto;
        $facturacionMonthly[$month]['components_resultado'] += $resultado;
      } elseif ($matchesAny($indicator, $facturacionComponentTokens)) {
        $facturacionMonthly[$month]['components_presupuesto'] += $presupuesto;
        $facturacionMonthly[$month]['components_resultado'] += $resultado;
      }
      if ($matchesAny($indicator, $recaudosTokens)) {
        $out[$month]['recaudos_present']=true;
        $out[$month]['recaudos_presupuesto'] += $presupuesto;
        $out[$month]['recaudos_resultado'] += $resultado;
      }
      if ($matchesAny($indicator, $saldoCarteraTokens)) {
        $out[$month]['saldo_cartera_present']=true;
        $out[$month]['saldo_cartera_presupuesto'] += $presupuesto;
        $out[$month]['saldo_cartera_resultado'] += $resultado;
      }
    }

    for ($month = 1; $month <= 12; $month++) {
      $factBase = (array)($facturacionMonthly[$month] ?? []);
      // Tenant DSO must not fall back to total billing, new business or own commissions.
      $out[$month]['facturacion_arrendatarios_present']=(bool)($factBase['arrendatarios_found']??false);
      $out[$month]['facturacion_arrendatarios_resultado']=$out[$month]['facturacion_arrendatarios_present']?(float)$factBase['arrendatarios_resultado']:null;
      if ((bool)($factBase['total_found'] ?? false)) {
        $out[$month]['facturacion_presupuesto'] = (float)($factBase['total_presupuesto'] ?? 0.0);
        $out[$month]['facturacion_resultado'] = (float)($factBase['total_resultado'] ?? 0.0);
      } elseif ((bool)($factBase['arrendatarios_found'] ?? false)) {
        // Regla de negocio: arrendatarios ya incluye nuevos negocios.
        // Para evitar doble conteo, se usa arrendatarios como base total.
        $out[$month]['facturacion_presupuesto'] = (float)($factBase['arrendatarios_presupuesto'] ?? 0.0);
        $out[$month]['facturacion_resultado'] = (float)($factBase['arrendatarios_resultado'] ?? 0.0);
      } elseif ((bool)($factBase['nuevos_found'] ?? false)) {
        $out[$month]['facturacion_presupuesto'] = (float)($factBase['nuevos_presupuesto'] ?? 0.0);
        $out[$month]['facturacion_resultado'] = (float)($factBase['nuevos_resultado'] ?? 0.0);
      } else {
        $out[$month]['facturacion_presupuesto'] = (float)($factBase['components_presupuesto'] ?? 0.0);
        $out[$month]['facturacion_resultado'] = (float)($factBase['components_resultado'] ?? 0.0);
      }
    }

    return array_values($out);
  }

  /**
   * Snapshot de balance a un mes de corte para KPIs ejecutivos.
   *
   * @return array{
   *   caja_bancos:float,
   *   inversiones_12:float,
   *   cartera_neta:float,
   *   cartera_1305:float,
   *   cartera_1380:float,
   *   pasivo_total:float,
   *   activo_total:float,
   *   activo_corriente:float,
   *   pasivo_corriente:float,
   *   has_data:bool
   * }
   */
  public function balanceSnapshotTotals(int $areaId, int $year, int $month): array
  {
    $out = [
      'caja_bancos' => 0.0,
      'inversiones_12' => 0.0,
      'cartera_neta' => 0.0,
      'cartera_1305' => 0.0,
      'cartera_1380' => 0.0,
      'pasivo_total' => 0.0,
      'activo_total' => 0.0,
      'activo_corriente' => 0.0,
      'pasivo_corriente' => 0.0,
      'has_data' => false,
    ];

    $month = max(1, min(12, $month));
    if ($areaId <= 0 || $year <= 0) {
      return $out;
    }

    $stmt = $this->db->prepare(
      "SELECT c.cuenta_aux, SUM(m.resultado) AS resultado
       FROM cuentas_proyeccion_mensual m
       INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
       WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ? AND m.mes = ?
         AND c.cuenta_aux <> ''
       GROUP BY c.cuenta_aux"
    );
    if ($stmt === false) {
      return $out;
    }
    $stmt->bind_param('iii', $areaId, $year, $month);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $totalsByAccount = [];
    $balanceRowsFound = false;
    foreach ($rows as $row) {
      $account = $this->normalizeAccountCode((string)($row['cuenta_aux'] ?? ''));
      if ($account === '') {
        continue;
      }
      $value = (float)($row['resultado'] ?? 0.0);
      if (!isset($totalsByAccount[$account])) {
        $totalsByAccount[$account] = 0.0;
      }
      $totalsByAccount[$account] += $value;
      if (str_starts_with($account, '1') || str_starts_with($account, '2') || str_starts_with($account, '3')) {
        $balanceRowsFound = true;
      }
    }

    if ($balanceRowsFound) {
      $snapshot = $this->balanceSnapshotFromAccountTotals($totalsByAccount);
      if (is_array($snapshot)) {
        $snapshot['has_data'] = true;
        return $snapshot;
      }
    }

    $fallback = $this->balanceSnapshotFromBalanceDetalle($year);
    if (is_array($fallback)) {
      return [
        'caja_bancos' => (float)($fallback['caja_bancos'] ?? 0.0),
        'inversiones_12' => (float)($fallback['inversiones_12'] ?? 0.0),
        'cartera_neta' => (float)($fallback['cartera_neta'] ?? 0.0),
        'cartera_1305' => (float)($fallback['cartera_1305'] ?? 0.0),
        'cartera_1380' => (float)($fallback['cartera_1380'] ?? 0.0),
        'pasivo_total' => (float)($fallback['pasivo_total'] ?? 0.0),
        'activo_total' => (float)($fallback['activo_total'] ?? 0.0),
        'activo_corriente' => (float)($fallback['activo_corriente'] ?? 0.0),
        'pasivo_corriente' => (float)($fallback['pasivo_corriente'] ?? 0.0),
        'has_data' => true,
      ];
    }

    return $out;
  }

  /**
   * Fallback de balance anual desde finanzas_balance_detalle.
   *
   * @return array{
   *   caja_bancos:float,
   *   inversiones_12:float,
   *   cartera_neta:float,
   *   cartera_1305:float,
   *   cartera_1380:float,
   *   pasivo_total:float,
   *   activo_total:float,
   *   activo_corriente:float,
   *   pasivo_corriente:float
   * }|null
   */
  private function balanceSnapshotFromBalanceDetalle(int $year): ?array
  {
    if ($year <= 0 || !$this->tableExists('finanzas_balance_detalle')) {
      return null;
    }

    $legacyMode = $this->tableHasColumn('finanzas_balance_detalle', 'hoja')
      && $this->tableHasColumn('finanzas_balance_detalle', 'fila_excel')
      && $this->tableHasColumn('finanzas_balance_detalle', 'concepto')
      && $this->tableHasColumn('finanzas_balance_detalle', 'fuente_archivo');

    if ($legacyMode) {
      $stmt = $this->db->prepare(
        "SELECT b.cuenta_codigo, b.valor
         FROM finanzas_balance_detalle b
         INNER JOIN (
           SELECT cuenta_codigo, MAX(id) AS max_id
           FROM finanzas_balance_detalle
           WHERE periodo_anio = ? AND cuenta_codigo <> '' AND cuenta_codigo <> '0'
           GROUP BY cuenta_codigo
         ) x ON x.max_id = b.id"
      );
    } else {
      $stmt = $this->db->prepare(
        "SELECT cuenta_codigo, SUM(valor) AS valor
         FROM finanzas_balance_detalle
         WHERE periodo_anio = ? AND cuenta_codigo <> '' AND cuenta_codigo <> '0'
         GROUP BY cuenta_codigo"
      );
    }
    if ($stmt === false) {
      return null;
    }
    $stmt->bind_param('i', $year);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    if ($rows === []) {
      return null;
    }

    $totalsByAccount = [];
    foreach ($rows as $row) {
      $account = $this->normalizeAccountCode((string)($row['cuenta_codigo'] ?? ''));
      if ($account === '') {
        continue;
      }
      if (!(str_starts_with($account, '1') || str_starts_with($account, '2') || str_starts_with($account, '3'))) {
        continue;
      }
      $value = (float)($row['valor'] ?? 0.0);
      if (!isset($totalsByAccount[$account])) {
        $totalsByAccount[$account] = 0.0;
      }
      $totalsByAccount[$account] += $value;
    }

    return $this->balanceSnapshotFromAccountTotals($totalsByAccount);
  }

  private function normalizeAccountCode(string $code): string
  {
    return substr(preg_replace('/\D+/', '', $code) ?? '', 0, 12);
  }

  /**
   * @param array<string,float> $totalsByAccount
   * @return array{
   *   caja_bancos:float,
   *   inversiones_12:float,
   *   cartera_neta:float,
   *   cartera_1305:float,
   *   cartera_1380:float,
   *   pasivo_total:float,
   *   activo_total:float,
   *   activo_corriente:float,
   *   pasivo_corriente:float
   * }|null
   */
  private function balanceSnapshotFromAccountTotals(array $totalsByAccount): ?array
  {
    if ($totalsByAccount === []) {
      return null;
    }

    $leafTotals = $this->leafAccountTotals($totalsByAccount);
    if ($leafTotals === []) {
      return null;
    }

    $out = [
      'caja_bancos' => 0.0,
      'inversiones_12' => 0.0,
      'cartera_neta' => 0.0,
      'cartera_1305' => 0.0,
      'cartera_1380' => 0.0,
      'pasivo_total' => 0.0,
      'activo_total' => 0.0,
      'activo_corriente' => 0.0,
      'pasivo_corriente' => 0.0,
    ];
    $hasBalance = false;
    foreach ($leafTotals as $entry) {
      $account = (string)($entry['code'] ?? '');
      $value = (float)($entry['value'] ?? 0.0);
      if ($account === '') {
        continue;
      }
      if (!(str_starts_with($account, '1') || str_starts_with($account, '2') || str_starts_with($account, '3'))) {
        continue;
      }
      $hasBalance = true;
      $amount = $value;

      // Caja disponible separada de inversiones: 11* (caja y bancos).
      if (str_starts_with($account, '11')) {
        $out['caja_bancos'] += $amount;
      }
      // Inversiones de corto plazo: 12*.
      if (str_starts_with($account, '12')) {
        $out['inversiones_12'] += $amount;
      }
      if (str_starts_with($account, '13')) {
        $out['cartera_neta'] += $amount;
      }
      if (str_starts_with($account, '1305')) {
        $out['cartera_1305'] += $amount;
      }
      if (str_starts_with($account, '1380')) {
        $out['cartera_1380'] += $amount;
      }
      if (str_starts_with($account, '2')) {
        $out['pasivo_total'] += $amount;
      }
      if (str_starts_with($account, '1')) {
        $out['activo_total'] += $amount;
      }
      if (
        str_starts_with($account, '11')
        || str_starts_with($account, '12')
        || str_starts_with($account, '13')
        || str_starts_with($account, '14')
      ) {
        $out['activo_corriente'] += $amount;
      }
      if (
        str_starts_with($account, '21')
        || str_starts_with($account, '22')
        || str_starts_with($account, '23')
        || str_starts_with($account, '24')
      ) {
        $out['pasivo_corriente'] += $amount;
      }
    }

    return $hasBalance ? $out : null;
  }

  /**
   * @param array<string,float> $totalsByAccount
   * @return array<int,array{code:string,value:float}>
   */
  private function leafAccountTotals(array $totalsByAccount): array
  {
    $entries = [];
    foreach ($totalsByAccount as $code => $value) {
      $safeCode = (string)$code;
      if ($safeCode === '') {
        continue;
      }
      $entries[] = [
        'code' => $safeCode,
        'value' => (float)$value,
      ];
    }
    if ($entries === []) {
      return [];
    }

    usort($entries, static function (array $a, array $b): int {
      return strlen((string)($a['code'] ?? '')) <=> strlen((string)($b['code'] ?? ''));
    });
    $leaf = [];
    foreach ($entries as $entry) {
      $code = (string)($entry['code'] ?? '');
      $value = (float)($entry['value'] ?? 0.0);
      if ($code === '') {
        continue;
      }
      if ($this->hasChildAccountEntry($code, $entries)) {
        continue;
      }
      $leaf[] = [
        'code' => $code,
        'value' => $value,
      ];
    }
    return $leaf;
  }

  /**
   * @param array<int,array{code:string,value:float}> $entries
   */
  private function hasChildAccountEntry(string $code, array $entries): bool
  {
    $code = $this->normalizeAccountCode($code);
    if ($code === '') {
      return false;
    }

    $prefixes = [$code];


    foreach ($entries as $candidateEntry) {
      $candidate = $this->normalizeAccountCode((string)($candidateEntry['code'] ?? ''));
      if ($candidate === '' || $candidate === $code) {
        continue;
      }
      foreach ($prefixes as $prefix) {
        if (strlen($candidate) > strlen($prefix) && str_starts_with($candidate, $prefix)) {
          return true;
        }
      }
    }

    return false;
  }

  /**
   * Serie mensual (1..12) de indicador por tokens de nombre.
   *
   * @return array<int,float>
   */
  public function otherIndicatorSeriesByTokens(int $areaId, int $year, array $tokens): array
  {
    $out = [];
    for ($month = 1; $month <= 12; $month++) {
      $out[$month] = 0.0;
    }
    if (
      $areaId <= 0
      || $year <= 0
      || $tokens === []
      || !$this->tableExists('finanzas_otros_indicadores_mensual')
    ) {
      return $out;
    }

    $cleanTokens = [];
    foreach ($tokens as $token) {
      $safe = strtoupper(trim((string)$token));
      if ($safe !== '') {
        $cleanTokens[] = $safe;
      }
    }
    if ($cleanTokens === []) {
      return $out;
    }

    $likes = [];
    $types = 'ii';
    $params = [$areaId, $year];
    foreach ($cleanTokens as $token) {
      $likes[] = 'UPPER(src.indicador) LIKE ?';
      $types .= 's';
      $params[] = '%' . $token . '%';
    }

    $sql = "SELECT src.periodo_mes, SUM(src.resultado) AS total
            FROM (
              SELECT t.id, t.periodo_mes, t.indicador, t.resultado
              FROM finanzas_otros_indicadores_mensual t
              INNER JOIN (
                SELECT MAX(s.id) AS keep_id
                FROM finanzas_otros_indicadores_mensual s
                WHERE s.area_id = ? AND s.periodo_anio = ?
                  AND (
                    COALESCE(s.funcionario_id, 0) = 0
                    OR NOT EXISTS (
                      SELECT 1
                      FROM finanzas_otros_indicadores_mensual z
                      WHERE z.area_id = s.area_id
                        AND z.periodo_anio = s.periodo_anio
                        AND z.periodo_mes = s.periodo_mes
                        AND UPPER(TRIM(z.indicador)) = UPPER(TRIM(s.indicador))
                        AND COALESCE(z.funcionario_id, 0) = 0
                    )
                  )
                GROUP BY s.periodo_mes, UPPER(TRIM(s.indicador)), COALESCE(s.funcionario_id, 0)
              ) latest ON latest.keep_id = t.id
            ) src
            WHERE (" . implode(' OR ', $likes) . ")
            GROUP BY src.periodo_mes";
    $stmt = $this->db->prepare($sql);
    if ($stmt === false) {
      return $out;
    }
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($rows as $row) {
      $month = (int)($row['periodo_mes'] ?? 0);
      if ($month < 1 || $month > 12) {
        continue;
      }
      $out[$month] = (float)($row['total'] ?? 0.0);
    }
    return $out;
  }

  /**
   * Busca un indicador mensual por tokens del nombre.
   */
  public function otherIndicatorByTokens(int $areaId, int $year, int $month, array $tokens): ?float
  {
    $month = max(1, min(12, $month));
    if (
      $areaId <= 0
      || $year <= 0
      || $tokens === []
      || !$this->tableExists('finanzas_otros_indicadores_mensual')
    ) {
      return null;
    }

    $cleanTokens = [];
    foreach ($tokens as $token) {
      $safe = strtoupper(trim((string)$token));
      if ($safe !== '') {
        $cleanTokens[] = $safe;
      }
    }
    if ($cleanTokens === []) {
      return null;
    }

    $likes = [];
    $types = 'iii';
    $params = [$areaId, $year, $month];
    foreach ($cleanTokens as $token) {
      $likes[] = 'UPPER(src.indicador) LIKE ?';
      $types .= 's';
      $params[] = '%' . $token . '%';
    }

    $sql = "SELECT SUM(src.resultado) AS total, COUNT(*) AS cnt
            FROM (
              SELECT t.id, t.indicador, t.resultado
              FROM finanzas_otros_indicadores_mensual t
              INNER JOIN (
                SELECT MAX(s.id) AS keep_id
                FROM finanzas_otros_indicadores_mensual s
                WHERE s.area_id = ? AND s.periodo_anio = ? AND s.periodo_mes = ?
                  AND (
                    COALESCE(s.funcionario_id, 0) = 0
                    OR NOT EXISTS (
                      SELECT 1
                      FROM finanzas_otros_indicadores_mensual z
                      WHERE z.area_id = s.area_id
                        AND z.periodo_anio = s.periodo_anio
                        AND z.periodo_mes = s.periodo_mes
                        AND UPPER(TRIM(z.indicador)) = UPPER(TRIM(s.indicador))
                        AND COALESCE(z.funcionario_id, 0) = 0
                    )
                  )
                GROUP BY UPPER(TRIM(s.indicador)), COALESCE(s.funcionario_id, 0)
              ) latest ON latest.keep_id = t.id
            ) src
            WHERE (" . implode(' OR ', $likes) . ")";
    $stmt = $this->db->prepare($sql);
    if ($stmt === false) {
      return null;
    }
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();

    $count = (int)($row['cnt'] ?? 0);
    if ($count <= 0) {
      return null;
    }
    return (float)($row['total'] ?? 0.0);
  }

  public function availableAccountMajors(int $areaId, int $year): array
  {
    if ($areaId <= 0 || $year <= 0) {
      return [];
    }

    $stmt = $this->db->prepare(
      "SELECT DISTINCT c.cuenta_mayor
       FROM cuentas_proyeccion_mensual m
       INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
       WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ? AND c.cuenta_mayor <> ''
       ORDER BY c.cuenta_mayor ASC"
    );
    $stmt->bind_param('ii', $areaId, $year);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $major = substr(preg_replace('/\D+/', '', (string)($row['cuenta_mayor'] ?? '')) ?? '', 0, 4);
      if ($major === '') {
        continue;
      }
      $out[] = [
        'cuenta_mayor' => $major,
        'clasificacion' => $this->classifyAccount($major),
      ];
    }
    return $out;
  }

  public function availableAuxAccountsByMajor(int $areaId, int $year, string $major): array
  {
    if ($areaId <= 0 || $year <= 0) {
      return [];
    }
    $major = substr(preg_replace('/\D+/', '', $major) ?? '', 0, 4);
    if ($major === '') {
      return [];
    }

    $stmt = $this->db->prepare(
      "SELECT c.cuenta_mayor, c.cuenta_aux, MAX(c.nombre) AS nombre
       FROM cuentas_proyeccion_mensual m
       INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
       WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ? AND c.cuenta_mayor = ?
       GROUP BY c.cuenta_mayor, c.cuenta_aux
       ORDER BY c.cuenta_aux ASC"
    );
    $stmt->bind_param('iis', $areaId, $year, $major);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $cuentaAux = (string)($row['cuenta_aux'] ?? '');
      if ($cuentaAux === '') {
        continue;
      }
      $out[] = [
        'cuenta_mayor' => (string)($row['cuenta_mayor'] ?? $major),
        'cuenta_aux' => $cuentaAux,
        'nombre' => trim((string)($row['nombre'] ?? '')),
        'clasificacion' => $this->classifyAccount($cuentaAux),
      ];
    }
    return $out;
  }

  public function availableAuxAccounts(int $areaId, int $year): array
  {
    if ($areaId <= 0 || $year <= 0) {
      return [];
    }

    $sql = "SELECT c.cuenta_mayor, c.cuenta_aux, MAX(c.nombre) AS nombre
            FROM cuentas_catalogo c
            WHERE c.area_id = ? AND c.activo = 1 AND c.cuenta_aux <> ''
              AND (
                c.cuenta_aux LIKE '1%'
                OR c.cuenta_aux LIKE '2%'
                OR c.cuenta_aux LIKE '3%'
                OR c.cuenta_aux LIKE '41%'
                OR c.cuenta_aux LIKE '42%'
                OR c.cuenta_aux LIKE '5%'
              )
            GROUP BY c.cuenta_mayor, c.cuenta_aux
            ORDER BY c.cuenta_aux ASC";
    $stmt = $this->db->prepare($sql);
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $majorStmt = $this->db->prepare(
      "SELECT c.cuenta_mayor, MAX(c.nombre) AS nombre
       FROM cuentas_catalogo c
       WHERE c.area_id = ? AND c.activo = 1 AND c.cuenta_mayor <> ''
         AND (
           c.cuenta_mayor LIKE '1%'
           OR c.cuenta_mayor LIKE '2%'
           OR c.cuenta_mayor LIKE '3%'
           OR c.cuenta_mayor LIKE '41%'
           OR c.cuenta_mayor LIKE '42%'
           OR c.cuenta_mayor LIKE '5%'
         )
       GROUP BY c.cuenta_mayor
       ORDER BY c.cuenta_mayor ASC"
    );
    $majorRows = [];
    if ($majorStmt !== false) {
      $majorStmt->bind_param('i', $areaId);
      $majorStmt->execute();
      $majorRows = $majorStmt->get_result()->fetch_all(MYSQLI_ASSOC);
      $majorStmt->close();
    }

    $out = [];
    $seen = [];
    foreach ($rows as $row) {
      $cuentaAux = substr(preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? '')) ?? '', 0, 12);
      if ($cuentaAux === '') {
        continue;
      }
      $seen[$cuentaAux] = true;
      $out[] = [
        'cuenta_mayor' => substr(preg_replace('/\D+/', '', (string)($row['cuenta_mayor'] ?? '')) ?? '', 0, 4),
        'cuenta_aux' => $cuentaAux,
        'term_value' => 'ACC:' . $cuentaAux,
        'source_type' => 'account',
        'nombre' => trim((string)($row['nombre'] ?? '')),
        'clasificacion' => $this->classifyAccount($cuentaAux),
      ];
    }

    foreach ($majorRows as $row) {
      $major = substr(preg_replace('/\D+/', '', (string)($row['cuenta_mayor'] ?? '')) ?? '', 0, 4);
      if ($major === '' || isset($seen[$major])) {
        continue;
      }
      $seen[$major] = true;
      $majorName = trim((string)($row['nombre'] ?? ''));
      if ($majorName === '') {
        $majorName = 'Grupo mayor ' . $major . 'xx';
      } else {
        $majorName = 'Grupo ' . $major . 'xx - ' . $majorName;
      }
      $out[] = [
        'cuenta_mayor' => $major,
        'cuenta_aux' => $major,
        'term_value' => 'ACC:' . $major,
        'source_type' => 'account',
        'nombre' => $majorName,
        'clasificacion' => $this->classifyAccount($major),
      ];
    }

    usort($out, static function (array $a, array $b): int {
      return strcmp((string)($a['cuenta_aux'] ?? ''), (string)($b['cuenta_aux'] ?? ''));
    });

    return $out;
  }

  public function availableFormulaVariables(int $areaId, string $indicatorCode = ''): array
  {
    if ($areaId <= 0 || !$this->hasIndicatorSchema()) {
      return [];
    }

    $normalizedIndicator = $this->sanitizeIndicatorCode($indicatorCode);
    $excludePattern = $normalizedIndicator !== '' ? $this->generatedComponentCode($normalizedIndicator, 0) . '%' : '';
    $hasScopedComponents = $this->tableHasColumn('finanzas_componentes', 'area_scope_id');
    if ($hasScopedComponents) {
      if ($excludePattern !== '') {
        $stmt = $this->db->prepare(
          "SELECT codigo, nombre
           FROM finanzas_componentes
           WHERE area_scope_id IN (0, ?) AND activo = 1 AND codigo NOT LIKE ?
           ORDER BY codigo ASC"
        );
        if ($stmt === false) {
          return [];
        }
        $stmt->bind_param('is', $areaId, $excludePattern);
      } else {
        $stmt = $this->db->prepare(
          "SELECT codigo, nombre
           FROM finanzas_componentes
           WHERE area_scope_id IN (0, ?) AND activo = 1
           ORDER BY codigo ASC"
        );
        if ($stmt === false) {
          return [];
        }
        $stmt->bind_param('i', $areaId);
      }
    } else {
      if ($excludePattern !== '') {
        $stmt = $this->db->prepare(
          "SELECT codigo, nombre
           FROM finanzas_componentes
           WHERE activo = 1 AND codigo NOT LIKE ?
           ORDER BY codigo ASC"
        );
        if ($stmt === false) {
          return [];
        }
        $stmt->bind_param('s', $excludePattern);
      } else {
        $stmt = $this->db->prepare(
          "SELECT codigo, nombre
           FROM finanzas_componentes
           WHERE activo = 1
           ORDER BY codigo ASC"
        );
        if ($stmt === false) {
          return [];
        }
      }
    }

    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $code = $this->sanitizeIndicatorCode((string)($row['codigo'] ?? ''));
      if ($code === '') {
        continue;
      }
      $name = trim((string)($row['nombre'] ?? ''));
      $out[] = [
        'cuenta_mayor' => '',
        'cuenta_aux' => $code,
        'term_value' => 'VAR:' . $code,
        'source_type' => 'variable',
        'nombre' => $name !== '' ? $name : $code,
        'clasificacion' => 'Variable',
      ];
    }
    return $out;
  }

  public function selectedAccountMeta(int $areaId, int $year, string $major, string $aux): array
  {
    $major = substr(preg_replace('/\D+/', '', $major) ?? '', 0, 4);
    $aux = substr(preg_replace('/\D+/', '', $aux) ?? '', 0, 12);
    if ($areaId <= 0 || $year <= 0) {
      return [
        'nombre' => '',
        'clasificacion' => $this->classifyAccount($aux !== '' ? $aux : $major),
      ];
    }

    if ($aux !== '') {
      $stmt = $this->db->prepare(
        "SELECT MAX(c.nombre) AS nombre
         FROM cuentas_proyeccion_mensual m
         INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
         WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ? AND c.cuenta_aux = ?"
      );
      $stmt->bind_param('iis', $areaId, $year, $aux);
      $stmt->execute();
      $row = $stmt->get_result()->fetch_assoc();
      $stmt->close();
      return [
        'nombre' => trim((string)($row['nombre'] ?? '')),
        'clasificacion' => $this->classifyAccount($aux),
      ];
    }

    return [
      'nombre' => '',
      'clasificacion' => $this->classifyAccount($major),
    ];
  }

  public function indicatorFormulaTerms(int $areaId, string $indicatorCode): array
  {
    if ($areaId <= 0 || !$this->hasIndicatorSchema()) {
      return [];
    }

    $code = $this->sanitizeIndicatorCode($indicatorCode);
    if ($code === '') {
      return [];
    }

    $hasScopedIndicators = $this->tableHasColumn('finanzas_indicadores_catalogo', 'area_scope_id');
    if ($hasScopedIndicators) {
      $formulaStmt = $this->db->prepare(
        "SELECT formula_text
         FROM finanzas_indicadores_catalogo
         WHERE codigo = ? AND area_scope_id IN (0, ?)
         ORDER BY area_scope_id DESC
         LIMIT 1"
      );
      if ($formulaStmt === false) {
        return [];
      }
      $formulaStmt->bind_param('si', $code, $areaId);
    } else {
      $formulaStmt = $this->db->prepare(
        "SELECT formula_text
         FROM finanzas_indicadores_catalogo
         WHERE codigo = ?
         ORDER BY id DESC
         LIMIT 1"
      );
      if ($formulaStmt === false) {
        return [];
      }
      $formulaStmt->bind_param('s', $code);
    }
    $formulaStmt->execute();
    $formulaRow = $formulaStmt->get_result()->fetch_assoc() ?: [];
    $formulaStmt->close();

    $formulaText = strtoupper(trim((string)($formulaRow['formula_text'] ?? '')));
    if ($formulaText === '') {
      return [];
    }

    preg_match_all('/([+\-*\/])|([A-Z_][A-Z0-9_]*)|([0-9]+(?:\.[0-9]+)?)/', $formulaText, $matches, PREG_SET_ORDER);
    $componentCodes = [];
    $parsed = [];
    $pendingOperator = '';
    foreach ($matches as $entry) {
      $operator = trim((string)($entry[1] ?? ''));
      $identifier = trim((string)($entry[2] ?? ''));
      $numericLiteral = trim((string)($entry[3] ?? ''));
      if ($operator !== '') {
        $pendingOperator = $this->normalizeOperator($operator);
        continue;
      }
      if ($identifier === '' && $numericLiteral === '') {
        continue;
      }
      if ($identifier !== '') {
        $componentCodes[] = $identifier;
        $parsed[] = [
          'token_type' => 'component',
          'componente' => $identifier,
          'operador' => $pendingOperator,
        ];
      } else {
        $constant = $this->normalizeNumericConstant($numericLiteral);
        if ($constant === '') {
          continue;
        }
        $parsed[] = [
          'token_type' => 'constant',
          'constante' => $constant,
          'operador' => $pendingOperator,
        ];
      }
      $pendingOperator = '+';
    }

    if ($parsed === []) {
      return [];
    }

    $componentMeta = $this->componentAccountMap($areaId, $componentCodes);
    $terms = [];
    foreach ($parsed as $term) {
      if ((string)($term['token_type'] ?? '') === 'constant') {
        $constant = $this->normalizeNumericConstant((string)($term['constante'] ?? ''));
        if ($constant === '') {
          continue;
        }
        $terms[] = [
          'operador' => (string)$term['operador'],
          'cuenta_aux' => 'CONST:' . $constant,
          'source_type' => 'constant',
          'nombre' => 'Constante ' . $constant,
        ];
        continue;
      }

      $componentCode = (string)$term['componente'];
      $meta = (array)($componentMeta[$componentCode] ?? []);
      $accountCode = substr(preg_replace('/\D+/', '', (string)($meta['cuenta_codigo'] ?? '')) ?? '', 0, 12);
      $sourceType = $accountCode !== '' ? 'account' : 'variable';
      $termValue = $sourceType === 'account' ? 'ACC:' . $accountCode : 'VAR:' . $componentCode;
      if ($sourceType === 'variable' && trim((string)($meta['componente_nombre'] ?? '')) === '') {
        continue;
      }
      $terms[] = [
        'operador' => (string)$term['operador'],
        'cuenta_aux' => $termValue,
        'source_type' => $sourceType,
        'nombre' => trim((string)($meta['nombre'] ?? $meta['componente_nombre'] ?? '')),
      ];
    }

    if ($terms !== []) {
      $terms[0]['operador'] = '';
    }

    return $terms;
  }

  public function createFormulaVariable(int $areaId, string $indicatorCode, string $name): string
  {
    if ($areaId <= 0) {
      throw new RuntimeException('Debe seleccionar un área válida.');
    }
    if (!$this->hasIndicatorSchema()) {
      throw new RuntimeException('No existe el esquema de indicadores financieros.');
    }

    $name = substr(trim($name), 0, 160);
    if ($name === '') {
      throw new RuntimeException('Debe ingresar el nombre de la variable.');
    }
    $code = $this->sanitizeIndicatorCode($indicatorCode);
    if ($code === '') {
      $code = $this->indicatorCodeFromName($name);
    }
    if ($code === '') {
      throw new RuntimeException('No se pudo generar un código de variable válido.');
    }

    $hasScopedIndicators = $this->tableHasColumn('finanzas_indicadores_catalogo', 'area_scope_id');
    if ($hasScopedIndicators) {
      $check = $this->db->prepare(
        "SELECT id
         FROM finanzas_indicadores_catalogo
         WHERE area_scope_id = ? AND codigo = ?
         LIMIT 1"
      );
      if ($check === false) {
        throw new RuntimeException('No se pudo validar la variable.');
      }
      $check->bind_param('is', $areaId, $code);
    } else {
      $check = $this->db->prepare(
        "SELECT id
         FROM finanzas_indicadores_catalogo
         WHERE codigo = ?
         ORDER BY id DESC
         LIMIT 1"
      );
      if ($check === false) {
        throw new RuntimeException('No se pudo validar la variable.');
      }
      $check->bind_param('s', $code);
    }
    $check->execute();
    $existing = $check->get_result()->fetch_assoc() ?: [];
    $check->close();

    $existingId = (int)($existing['id'] ?? 0);
    if ($existingId > 0) {
      $update = $this->db->prepare(
        "UPDATE finanzas_indicadores_catalogo
         SET nombre = ?, categoria = 'Modelado', activo = 1, updated_at = CURRENT_TIMESTAMP
         WHERE id = ?"
      );
      if ($update === false) {
        throw new RuntimeException('No se pudo actualizar la variable.');
      }
      $update->bind_param('si', $name, $existingId);
      $update->execute();
      $update->close();
      return $code;
    }

    $orderVis = 0;
    if ($hasScopedIndicators) {
      $orderStmt = $this->db->prepare(
        "SELECT COALESCE(MAX(orden_vis), 0) AS max_orden
         FROM finanzas_indicadores_catalogo
         WHERE area_scope_id IN (0, ?)"
      );
      if ($orderStmt !== false) {
        $orderStmt->bind_param('i', $areaId);
        $orderStmt->execute();
        $orderRow = $orderStmt->get_result()->fetch_assoc() ?: [];
        $orderVis = (int)($orderRow['max_orden'] ?? 0);
        $orderStmt->close();
      }
    } else {
      $orderResult = $this->db->query("SELECT COALESCE(MAX(orden_vis), 0) AS max_orden FROM finanzas_indicadores_catalogo");
      if ($orderResult !== false) {
        $orderRow = $orderResult->fetch_assoc() ?: [];
        $orderVis = (int)($orderRow['max_orden'] ?? 0);
        $orderResult->free();
      }
    }
    $orderVis += 1;

    $categoria = 'Modelado';
    $formulaText = '';
    $unidad = 'veces';
    $escala = 1.0;
    $descripcion = substr('Variable de fórmula creada por usuario', 0, 255);
    $activo = 1;
    $sugerido = 0;

    if ($hasScopedIndicators) {
      $insert = $this->db->prepare(
        "INSERT INTO finanzas_indicadores_catalogo
         (area_scope_id, codigo, nombre, categoria, formula_text, unidad_medida, escala, descripcion, orden_vis, activo, sugerido)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
      );
      if ($insert === false) {
        throw new RuntimeException('No se pudo crear la variable.');
      }
      $insert->bind_param(
        'isssssdsiii',
        $areaId,
        $code,
        $name,
        $categoria,
        $formulaText,
        $unidad,
        $escala,
        $descripcion,
        $orderVis,
        $activo,
        $sugerido
      );
    } else {
      $insert = $this->db->prepare(
        "INSERT INTO finanzas_indicadores_catalogo
         (codigo, nombre, categoria, formula_text, unidad_medida, escala, descripcion, orden_vis, activo, sugerido)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
      );
      if ($insert === false) {
        throw new RuntimeException('No se pudo crear la variable.');
      }
      $insert->bind_param(
        'sssssdsiii',
        $code,
        $name,
        $categoria,
        $formulaText,
        $unidad,
        $escala,
        $descripcion,
        $orderVis,
        $activo,
        $sugerido
      );
    }
    $insert->execute();
    $insert->close();

    return $code;
  }

  public function ensureEssentialInmobiliariaIndicators(int $areaId): array
  {
    if ($areaId <= 0 || !$this->hasIndicatorSchema()) {
      return [
        'components_created' => 0,
        'components_updated' => 0,
        'indicators_created' => 0,
        'indicators_updated' => 0,
        'indicator_codes' => [],
      ];
    }

    $templates = $this->essentialIndicatorTemplates();
    $componentTemplates = isset($templates['components']) && is_array($templates['components']) ? $templates['components'] : [];
    $indicatorTemplates = isset($templates['indicators']) && is_array($templates['indicators']) ? $templates['indicators'] : [];

    $componentOrder = $this->nextComponentOrder($areaId);
    $indicatorOrder = $this->nextIndicatorOrder($areaId);
    $componentsCreated = 0;
    $componentsUpdated = 0;
    $indicatorsCreated = 0;
    $indicatorsUpdated = 0;
    $indicatorCodes = [];

    $this->db->begin_transaction();
    try {
      foreach ($componentTemplates as $componentTemplate) {
        $componentOrder += 1;
        [$componentId, $created, $updated] = $this->upsertEssentialComponent($areaId, (array)$componentTemplate, $componentOrder);
        if ($created) {
          $componentsCreated++;
        } elseif ($updated) {
          $componentsUpdated++;
        }
        $mappings = isset($componentTemplate['mappings']) && is_array($componentTemplate['mappings']) ? $componentTemplate['mappings'] : [];
        $this->replaceEssentialComponentMappings($componentId, $mappings);
      }

      foreach ($indicatorTemplates as $indicatorTemplate) {
        $indicatorOrder += 1;
        [$created, $updated] = $this->upsertEssentialIndicator($areaId, (array)$indicatorTemplate, $indicatorOrder);
        if ($created) {
          $indicatorsCreated++;
        } elseif ($updated) {
          $indicatorsUpdated++;
        }
        if ($created || $updated) {
          $indicatorCode = $this->sanitizeIndicatorCode((string)($indicatorTemplate['code'] ?? ''));
          if ($indicatorCode !== '') {
            $indicatorCodes[] = $indicatorCode;
          }
        }
      }

      $this->db->commit();
    } catch (\Throwable $e) {
      $this->db->rollback();
      throw new RuntimeException('No se pudieron incluir los indicadores esenciales: ' . $e->getMessage(), 0, $e);
    }

    return [
      'components_created' => $componentsCreated,
      'components_updated' => $componentsUpdated,
      'indicators_created' => $indicatorsCreated,
      'indicators_updated' => $indicatorsUpdated,
      'indicator_codes' => array_values(array_unique($indicatorCodes)),
    ];
  }

  public function saveIndicatorFormulaTerms(int $areaId, string $indicatorCode, array $terms): array
  {
    if ($areaId <= 0) {
      throw new RuntimeException('Debe seleccionar un área válida.');
    }
    if (!$this->hasIndicatorSchema()) {
      throw new RuntimeException('No existe el esquema de indicadores financieros.');
    }

    $normalizedCode = $this->sanitizeIndicatorCode($indicatorCode);
    if ($normalizedCode === '') {
      throw new RuntimeException('Debe seleccionar un indicador válido.');
    }

    $normalizedTerms = [];
    foreach ($terms as $term) {
      $rawTerm = strtoupper(trim((string)($term['cuenta_aux'] ?? '')));
      if ($rawTerm === '') {
        continue;
      }
      $normalizedName = substr(trim((string)($term['nombre'] ?? '')), 0, 120);
      $normalizedOperator = $this->normalizeOperator((string)($term['operador'] ?? '+'));
      if (substr($rawTerm, 0, 4) === 'VAR:') {
        $referenceCode = $this->sanitizeIndicatorCode(substr($rawTerm, 4));
        if ($referenceCode === '') {
          continue;
        }
        $normalizedTerms[] = [
          'operador' => $normalizedOperator,
          'term_type' => 'variable',
          'cuenta_aux' => $referenceCode,
          'nombre' => $normalizedName,
        ];
        continue;
      }

      if (substr($rawTerm, 0, 6) === 'CONST:') {
        $constant = $this->normalizeNumericConstant(substr($rawTerm, 6));
        if ($constant === '') {
          continue;
        }
        $normalizedTerms[] = [
          'operador' => $normalizedOperator,
          'term_type' => 'constant',
          'cuenta_aux' => $constant,
          'nombre' => $normalizedName,
        ];
        continue;
      }

      if (substr($rawTerm, 0, 4) === 'ACC:') {
        $rawTerm = substr($rawTerm, 4);
      }
      $accountCode = substr(preg_replace('/\D+/', '', $rawTerm) ?? '', 0, 12);
      if ($accountCode === '') {
        continue;
      }
      $normalizedTerms[] = [
        'operador' => $normalizedOperator,
        'term_type' => 'account',
        'cuenta_aux' => $accountCode,
        'nombre' => $normalizedName,
      ];
    }

    if ($normalizedTerms === []) {
      throw new RuntimeException('Debe agregar al menos una cuenta para construir la fórmula.');
    }
    $normalizedTerms[0]['operador'] = '';

    $this->db->begin_transaction();
    try {
      $this->deleteGeneratedComponentsByIndicator($areaId, $normalizedCode);

      $formulaParts = [];
      $components = [];
      foreach ($normalizedTerms as $index => $term) {
        $refCode = '';
        $source = 'resultado';
        if (($term['term_type'] ?? 'account') === 'variable') {
          $refCode = $this->sanitizeIndicatorCode((string)($term['cuenta_aux'] ?? ''));
          if ($refCode === '') {
            continue;
          }
        } elseif (($term['term_type'] ?? 'account') === 'constant') {
          $refCode = $this->normalizeNumericConstant((string)($term['cuenta_aux'] ?? ''));
          if ($refCode === '') {
            continue;
          }
          $source = 'constante';
        } else {
          $position = $index + 1;
          $componentCode = $this->generatedComponentCode($normalizedCode, $position);
          $source = $this->isBalanceAccount((string)($term['cuenta_aux'] ?? '')) ? 'balance' : 'resultado';
          $componentId = $this->upsertGeneratedComponent(
            $areaId,
            $componentCode,
            $normalizedCode,
            $position,
            (string)($term['cuenta_aux'] ?? ''),
            (string)($term['nombre'] ?? ''),
            $source
          );
          $this->replaceComponentMapping($componentId, (string)($term['cuenta_aux'] ?? ''), $source);
          $refCode = $componentCode;
        }

        if ($index === 0) {
          $formulaParts[] = $refCode;
        } else {
          $formulaParts[] = $term['operador'] . ' ' . $refCode;
        }

        $components[] = [
          'codigo' => $refCode,
          'cuenta_aux' => $term['cuenta_aux'],
          'term_type' => $term['term_type'] ?? 'account',
          'operador' => $term['operador'],
          'fuente' => $source,
        ];
      }

      $formulaText = implode(' ', $formulaParts);
      $this->upsertScopedIndicatorFormula($areaId, $normalizedCode, $formulaText);

      $this->db->commit();
      return [
        'formula_text' => $formulaText,
        'componentes' => $components,
      ];
    } catch (\Throwable $e) {
      $this->db->rollback();
      throw $e;
    }
  }

  private function accountFilterCondition(array $accountFilters): array
  {
    $filters = $this->normalizeAccountFilters($accountFilters);
    $conditions = [];
    $types = '';
    $values = [];

    if ($filters['cuenta_mayor'] !== '') {
      $conditions[] = 'c.cuenta_mayor LIKE ?';
      $types .= 's';
      $values[] = $filters['cuenta_mayor'] . '%';
    }

    if ($filters['cuenta_aux'] !== '') {
      $conditions[] = 'c.cuenta_aux LIKE ?';
      $types .= 's';
      $values[] = $filters['cuenta_aux'] . '%';
    }

    if ($filters['cuenta_nombre'] !== '') {
      $conditions[] = 'c.nombre LIKE ?';
      $types .= 's';
      $values[] = '%' . $filters['cuenta_nombre'] . '%';
    }

    if ($conditions === []) {
      return ['1=1', '', []];
    }

    return [implode(' AND ', $conditions), $types, $values];
  }

  private function normalizeAccountFilters(array $accountFilters): array
  {
    $cuentaMayor = preg_replace('/\D+/', '', (string)($accountFilters['cuenta_mayor'] ?? '')) ?? '';
    $cuentaAux = preg_replace('/\D+/', '', (string)($accountFilters['cuenta_aux'] ?? '')) ?? '';
    $cuentaNombre = trim((string)($accountFilters['cuenta_nombre'] ?? ''));

    return [
      'cuenta_mayor' => substr($cuentaMayor, 0, 4),
      'cuenta_aux' => substr($cuentaAux, 0, 12),
      'cuenta_nombre' => substr($cuentaNombre, 0, 120),
    ];
  }

  private function componentAccountMap(int $areaId, array $componentCodes): array
  {
    $codes = [];
    foreach ($componentCodes as $code) {
      $clean = $this->sanitizeIndicatorCode((string)$code);
      if ($clean !== '') {
        $codes[$clean] = true;
      }
    }
    $codes = array_keys($codes);
    if ($codes === []) {
      return [];
    }

    $hasScopedComponents = $this->tableHasColumn('finanzas_componentes', 'area_scope_id');
    $placeholders = implode(',', array_fill(0, count($codes), '?'));
    if ($hasScopedComponents) {
      $types = 'ii' . str_repeat('s', count($codes));
      $values = [$areaId, $areaId, ...$codes];
      $sql = "SELECT c.codigo, c.area_scope_id, c.nombre AS componente_nombre, m.cuenta_codigo, cc.nombre, m.id AS mapping_id
              FROM finanzas_componentes c
              LEFT JOIN finanzas_componente_cuentas m ON m.componente_id = c.id
              LEFT JOIN cuentas_catalogo cc ON cc.area_id = ? AND BINARY cc.cuenta_aux = BINARY m.cuenta_codigo AND cc.activo = 1
              WHERE c.area_scope_id IN (0, ?) AND c.codigo IN ($placeholders)
              ORDER BY c.codigo ASC, c.area_scope_id DESC, m.orden_vis ASC, m.id ASC";
    } else {
      $types = 'i' . str_repeat('s', count($codes));
      $values = [$areaId, ...$codes];
      $sql = "SELECT c.codigo, c.nombre AS componente_nombre, m.cuenta_codigo, cc.nombre, m.id AS mapping_id
              FROM finanzas_componentes c
              LEFT JOIN finanzas_componente_cuentas m ON m.componente_id = c.id
              LEFT JOIN cuentas_catalogo cc ON cc.area_id = ? AND BINARY cc.cuenta_aux = BINARY m.cuenta_codigo AND cc.activo = 1
              WHERE c.codigo IN ($placeholders)
              ORDER BY c.codigo ASC, m.orden_vis ASC, m.id ASC";
    }
    $stmt = $this->db->prepare($sql);
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param($types, ...$values);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $mapped = [];
    foreach ($rows as $row) {
      $componentCode = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($componentCode === '' || isset($mapped[$componentCode])) {
        continue;
      }
      $mapped[$componentCode] = [
        'cuenta_codigo' => (string)($row['cuenta_codigo'] ?? ''),
        'componente_nombre' => trim((string)($row['componente_nombre'] ?? '')),
        'nombre' => trim((string)($row['nombre'] ?? '')),
      ];
    }
    return $mapped;
  }

  private function upsertScopedIndicatorFormula(int $areaId, string $indicatorCode, string $formulaText): void
  {
    $hasScopedIndicators = $this->tableHasColumn('finanzas_indicadores_catalogo', 'area_scope_id');
    if ($hasScopedIndicators) {
      $stmt = $this->db->prepare(
        "SELECT id
         FROM finanzas_indicadores_catalogo
         WHERE area_scope_id = ? AND codigo = ?
         LIMIT 1"
      );
      if ($stmt === false) {
        throw new RuntimeException('No se pudo preparar la actualización del indicador.');
      }
      $stmt->bind_param('is', $areaId, $indicatorCode);
    } else {
      $stmt = $this->db->prepare(
        "SELECT id
         FROM finanzas_indicadores_catalogo
         WHERE codigo = ?
         ORDER BY id DESC
         LIMIT 1"
      );
      if ($stmt === false) {
        throw new RuntimeException('No se pudo preparar la actualización del indicador.');
      }
      $stmt->bind_param('s', $indicatorCode);
    }
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $currentId = (int)($row['id'] ?? 0);
    if ($currentId > 0) {
      $update = $this->db->prepare(
        "UPDATE finanzas_indicadores_catalogo
         SET formula_text = ?, activo = 1, updated_at = CURRENT_TIMESTAMP
         WHERE id = ?"
      );
      $update->bind_param('si', $formulaText, $currentId);
      $update->execute();
      $update->close();
      return;
    }

    $templateSql = $hasScopedIndicators
      ? "SELECT codigo, nombre, categoria, unidad_medida, escala, descripcion, orden_vis, activo, sugerido
         FROM finanzas_indicadores_catalogo
         WHERE codigo = ?
         ORDER BY area_scope_id ASC
         LIMIT 1"
      : "SELECT codigo, nombre, categoria, unidad_medida, escala, descripcion, orden_vis, activo, sugerido
         FROM finanzas_indicadores_catalogo
         WHERE codigo = ?
         ORDER BY id ASC
         LIMIT 1";
    $templateStmt = $this->db->prepare($templateSql);
    if ($templateStmt === false) {
      throw new RuntimeException('No se pudo preparar la plantilla del indicador.');
    }
    $templateStmt->bind_param('s', $indicatorCode);
    $templateStmt->execute();
    $template = $templateStmt->get_result()->fetch_assoc() ?: [];
    $templateStmt->close();

    if ($template === []) {
      throw new RuntimeException('No se encontró el indicador seleccionado.');
    }

    $codigo = (string)($template['codigo'] ?? $indicatorCode);
    $nombre = substr(trim((string)($template['nombre'] ?? $indicatorCode)), 0, 160);
    $categoria = substr(trim((string)($template['categoria'] ?? 'General')), 0, 40);
    $unidad = substr(trim((string)($template['unidad_medida'] ?? 'veces')), 0, 20);
    $escala = (float)($template['escala'] ?? 1.0);
    $descripcion = substr(trim((string)($template['descripcion'] ?? '')), 0, 255);
    $ordenVis = (int)($template['orden_vis'] ?? 0);
    $activo = (int)($template['activo'] ?? 1) === 1 ? 1 : 0;
    $sugerido = (int)($template['sugerido'] ?? 1) === 1 ? 1 : 0;

    if ($hasScopedIndicators) {
      $insert = $this->db->prepare(
        "INSERT INTO finanzas_indicadores_catalogo
         (area_scope_id, codigo, nombre, categoria, formula_text, unidad_medida, escala, descripcion, orden_vis, activo, sugerido)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
      );
      if ($insert === false) {
        throw new RuntimeException('No se pudo crear el indicador de área.');
      }
      $insert->bind_param(
        'isssssdsiii',
        $areaId,
        $codigo,
        $nombre,
        $categoria,
        $formulaText,
        $unidad,
        $escala,
        $descripcion,
        $ordenVis,
        $activo,
        $sugerido
      );
    } else {
      $insert = $this->db->prepare(
        "INSERT INTO finanzas_indicadores_catalogo
         (codigo, nombre, categoria, formula_text, unidad_medida, escala, descripcion, orden_vis, activo, sugerido)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
      );
      if ($insert === false) {
        throw new RuntimeException('No se pudo crear el indicador.');
      }
      $insert->bind_param(
        'sssssdsiii',
        $codigo,
        $nombre,
        $categoria,
        $formulaText,
        $unidad,
        $escala,
        $descripcion,
        $ordenVis,
        $activo,
        $sugerido
      );
    }
    $insert->execute();
    $insert->close();
  }

  private function upsertGeneratedComponent(
    int $areaId,
    string $componentCode,
    string $indicatorCode,
    int $position,
    string $accountCode,
    string $accountName,
    string $source
  ): int {
    $hasScopedComponents = $this->tableHasColumn('finanzas_componentes', 'area_scope_id');
    if ($hasScopedComponents) {
      $stmt = $this->db->prepare(
        "SELECT id
         FROM finanzas_componentes
         WHERE area_scope_id = ? AND codigo = ?
         LIMIT 1"
      );
      if ($stmt === false) {
        throw new RuntimeException('No se pudo preparar la actualización del componente.');
      }
      $stmt->bind_param('is', $areaId, $componentCode);
    } else {
      $stmt = $this->db->prepare(
        "SELECT id
         FROM finanzas_componentes
         WHERE codigo = ?
         ORDER BY id DESC
         LIMIT 1"
      );
      if ($stmt === false) {
        throw new RuntimeException('No se pudo preparar la actualización del componente.');
      }
      $stmt->bind_param('s', $componentCode);
    }
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $componentName = trim($accountName) !== ''
      ? trim($accountName)
      : ('Cuenta ' . $accountCode);
    $componentName = substr('Base ' . $indicatorCode . ' T' . $position . ' - ' . $componentName, 0, 160);
    $section = $source === 'balance' ? 'balance' : 'resultado';
    $orderVis = 9000 + $position;
    $description = substr('Componente generado para indicador ' . $indicatorCode, 0, 255);

    $componentId = (int)($row['id'] ?? 0);
    if ($componentId > 0) {
      $update = $this->db->prepare(
        "UPDATE finanzas_componentes
         SET nombre = ?, seccion = ?, origen_tipo = 'cuentas', formula_text = NULL, unidad_medida = 'COP', descripcion = ?, orden_vis = ?, activo = 1, updated_at = CURRENT_TIMESTAMP
         WHERE id = ?"
      );
      $update->bind_param('sssii', $componentName, $section, $description, $orderVis, $componentId);
      $update->execute();
      $update->close();
      return $componentId;
    }

    if ($hasScopedComponents) {
      $insert = $this->db->prepare(
        "INSERT INTO finanzas_componentes
         (area_scope_id, codigo, nombre, seccion, origen_tipo, formula_text, unidad_medida, descripcion, orden_vis, activo)
         VALUES (?, ?, ?, ?, 'cuentas', NULL, 'COP', ?, ?, 1)"
      );
      if ($insert === false) {
        throw new RuntimeException('No se pudo crear el componente.');
      }
      $insert->bind_param('issssi', $areaId, $componentCode, $componentName, $section, $description, $orderVis);
    } else {
      $insert = $this->db->prepare(
        "INSERT INTO finanzas_componentes
         (codigo, nombre, seccion, origen_tipo, formula_text, unidad_medida, descripcion, orden_vis, activo)
         VALUES (?, ?, ?, 'cuentas', NULL, 'COP', ?, ?, 1)"
      );
      if ($insert === false) {
        throw new RuntimeException('No se pudo crear el componente.');
      }
      $insert->bind_param('ssssi', $componentCode, $componentName, $section, $description, $orderVis);
    }
    $insert->execute();
    $newId = (int)$insert->insert_id;
    $insert->close();
    return $newId;
  }

  private function replaceComponentMapping(int $componentId, string $accountCode, string $source): void
  {
    $delete = $this->db->prepare('DELETE FROM finanzas_componente_cuentas WHERE componente_id = ?');
    $delete->bind_param('i', $componentId);
    $delete->execute();
    $delete->close();

    $matchMode = strlen($accountCode) <= 4 ? 'prefix' : 'exact';
    $sign = 1;
    $orderVis = 10;
    $insert = $this->db->prepare(
      "INSERT INTO finanzas_componente_cuentas
       (componente_id, fuente, cuenta_codigo, match_mode, signo, orden_vis)
       VALUES (?, ?, ?, ?, ?, ?)"
    );
    $insert->bind_param('isssii', $componentId, $source, $accountCode, $matchMode, $sign, $orderVis);
    $insert->execute();
    $insert->close();
  }

  private function deleteGeneratedComponentsByIndicator(int $areaId, string $indicatorCode): void
  {
    $prefix = $this->generatedComponentCode($indicatorCode, 0);
    $pattern = $prefix . '%';
    $hasScopedComponents = $this->tableHasColumn('finanzas_componentes', 'area_scope_id');
    if ($hasScopedComponents) {
      $stmt = $this->db->prepare(
        "SELECT id
         FROM finanzas_componentes
         WHERE area_scope_id = ? AND codigo LIKE ?"
      );
      if ($stmt === false) {
        return;
      }
      $stmt->bind_param('is', $areaId, $pattern);
    } else {
      $stmt = $this->db->prepare(
        "SELECT id
         FROM finanzas_componentes
         WHERE codigo LIKE ?"
      );
      if ($stmt === false) {
        return;
      }
      $stmt->bind_param('s', $pattern);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $ids = [];
    foreach ($rows as $row) {
      $id = (int)($row['id'] ?? 0);
      if ($id > 0) {
        $ids[] = $id;
      }
    }
    if ($ids === []) {
      return;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));

    $deleteMappings = $this->db->prepare("DELETE FROM finanzas_componente_cuentas WHERE componente_id IN ($placeholders)");
    $deleteMappings->bind_param($types, ...$ids);
    $deleteMappings->execute();
    $deleteMappings->close();

    $deleteComponents = $this->db->prepare("DELETE FROM finanzas_componentes WHERE id IN ($placeholders)");
    $deleteComponents->bind_param($types, ...$ids);
    $deleteComponents->execute();
    $deleteComponents->close();
  }

  private function essentialIndicatorTemplates(): array
  {
    return [
      'components' => [
        [
          'code' => 'C_ACTIVOS_TOTALES',
          'name' => 'Activos totales',
          'section' => 'balance',
          'origin' => 'cuentas',
          'unit' => 'COP',
          'description' => 'Suma de cuentas de activo total (prefijo 1).',
          'mappings' => [
            ['source' => 'balance', 'account_code' => '1', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 10],
          ],
        ],
        [
          'code' => 'C_PASIVOS_TOTALES',
          'name' => 'Pasivos totales',
          'section' => 'balance',
          'origin' => 'cuentas',
          'unit' => 'COP',
          'description' => 'Suma de cuentas de pasivo total (prefijo 2).',
          'mappings' => [
            ['source' => 'balance', 'account_code' => '2', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 10],
          ],
        ],
        [
          'code' => 'C_INGRESOS_TOTALES',
          'name' => 'Ingresos totales',
          'section' => 'resultado',
          'origin' => 'cuentas',
          'unit' => 'COP',
          'description' => 'Ingresos operacionales y complementarios (prefijos 41 y 42).',
          'mappings' => [
            ['source' => 'resultado', 'account_code' => '41', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 10],
            ['source' => 'resultado', 'account_code' => '42', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 20],
          ],
        ],
        [
          'code' => 'C_INGRESOS_OPERATIVOS',
          'name' => 'Ingresos operativos',
          'section' => 'resultado',
          'origin' => 'cuentas',
          'unit' => 'COP',
          'description' => 'Ingresos operativos NIIF (prefijo 41).',
          'mappings' => [
            ['source' => 'resultado', 'account_code' => '41', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 10],
          ],
        ],
        [
          'code' => 'C_INGRESOS_NO_OPERACIONALES',
          'name' => 'Ingresos no operacionales',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_INGRESOS_TOTALES - C_INGRESOS_OPERATIVOS',
          'unit' => 'COP',
          'description' => 'Ingresos no operacionales derivados.',
          'mappings' => [],
        ],
        [
          'code' => 'C_INGRESOS_OPERACIONALES_CORE',
          'name' => 'Ingresos operacionales core (gerencial)',
          'section' => 'resultado',
          'origin' => 'cuentas',
          'unit' => 'COP',
          'description' => 'Operacion recurrente base: arriendos y administracion de inmuebles.',
          'mappings' => [
            ['source' => 'resultado', 'account_code' => '41550505', 'match_mode' => 'exact', 'sign' => 1, 'order' => 10],
            ['source' => 'resultado', 'account_code' => '41559501', 'match_mode' => 'exact', 'sign' => 1, 'order' => 20],
          ],
        ],
        [
          'code' => 'C_GASTOS_OPERATIVOS',
          'name' => 'Gastos operativos',
          'section' => 'resultado',
          'origin' => 'cuentas',
          'unit' => 'COP',
          'description' => 'Gastos operativos netos sin depreciacion/amortizacion: prefijo 51 menos prefijo 5160.',
          'mappings' => [
            ['source' => 'resultado', 'account_code' => '51', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 10],
            ['source' => 'resultado', 'account_code' => '5160', 'match_mode' => 'prefix', 'sign' => -1, 'order' => 20],
          ],
        ],
        [
          'code' => 'C_GANANCIA_NETA',
          'name' => 'Ganancia neta (base modelo)',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_INGRESOS_TOTALES - C_GASTOS_OPERATIVOS',
          'unit' => 'COP',
          'description' => 'Base para ROI y margen neto. Ajustable segun politica contable.',
          'mappings' => [],
        ],
        [
          'code' => 'C_UTILIDAD_NETA',
          'name' => 'Utilidad neta (base modelo)',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_GANANCIA_NETA',
          'unit' => 'COP',
          'description' => 'Alias operativo de utilidad neta.',
          'mappings' => [],
        ],
        [
          'code' => 'C_INVERSION_TOTAL',
          'name' => 'Inversion total (base modelo)',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_ACTIVOS_TOTALES',
          'unit' => 'COP',
          'description' => 'Inversion total para ROI. Base: activos totales.',
          'mappings' => [],
        ],
        [
          'code' => 'C_CARTERA_CLIENTES',
          'name' => 'Cartera clientes',
          'section' => 'balance',
          'origin' => 'cuentas',
          'unit' => 'COP',
          'description' => 'Cartera por cobrar (prefijo 13).',
          'mappings' => [
            ['source' => 'balance', 'account_code' => '13', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 10],
          ],
        ],
        [
          'code' => 'C_ACTIVO_CORRIENTE',
          'name' => 'Activo corriente',
          'section' => 'balance',
          'origin' => 'cuentas',
          'unit' => 'COP',
          'description' => 'Activo corriente aproximado por prefijos de balance (11,12,13,14).',
          'mappings' => [
            ['source' => 'balance', 'account_code' => '11', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 10],
            ['source' => 'balance', 'account_code' => '12', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 20],
            ['source' => 'balance', 'account_code' => '13', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 30],
            ['source' => 'balance', 'account_code' => '14', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 40],
          ],
        ],
        [
          'code' => 'C_PASIVO_CORRIENTE',
          'name' => 'Pasivo corriente',
          'section' => 'balance',
          'origin' => 'cuentas',
          'unit' => 'COP',
          'description' => 'Pasivo corriente aproximado por prefijos de balance (21,22,23,24,25,28).',
          'mappings' => [
            ['source' => 'balance', 'account_code' => '21', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 10],
            ['source' => 'balance', 'account_code' => '22', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 20],
            ['source' => 'balance', 'account_code' => '23', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 30],
            ['source' => 'balance', 'account_code' => '24', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 40],
            ['source' => 'balance', 'account_code' => '25', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 50],
            ['source' => 'balance', 'account_code' => '28', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 60],
          ],
        ],
        [
          'code' => 'C_ACTIVO_NO_CORRIENTE',
          'name' => 'Activo no corriente',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_ACTIVOS_TOTALES - C_ACTIVO_CORRIENTE',
          'unit' => 'COP',
          'description' => 'Activo no corriente derivado del total menos activo corriente.',
          'mappings' => [],
        ],
        [
          'code' => 'C_PASIVO_NO_CORRIENTE',
          'name' => 'Pasivo no corriente',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_PASIVOS_TOTALES - C_PASIVO_CORRIENTE',
          'unit' => 'COP',
          'description' => 'Pasivo no corriente derivado del total menos pasivo corriente.',
          'mappings' => [],
        ],
        [
          'code' => 'C_PATRIMONIO_TOTAL',
          'name' => 'Patrimonio total',
          'section' => 'balance',
          'origin' => 'cuentas',
          'unit' => 'COP',
          'description' => 'Patrimonio neto por prefijo 3.',
          'mappings' => [
            ['source' => 'balance', 'account_code' => '3', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 10],
          ],
        ],
        [
          'code' => 'C_PASIVO_PATRIMONIO',
          'name' => 'Pasivo + patrimonio',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_PASIVOS_TOTALES + C_PATRIMONIO_TOTAL',
          'unit' => 'COP',
          'description' => 'Total de pasivo y patrimonio.',
          'mappings' => [],
        ],
        [
          'code' => 'C_COSTOS_OPERACIONALES',
          'name' => 'Costos operacionales',
          'section' => 'resultado',
          'origin' => 'cuentas',
          'unit' => 'COP',
          'description' => 'Costos operacionales (prefijo 6).',
          'mappings' => [
            ['source' => 'resultado', 'account_code' => '6', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 10],
          ],
        ],
        [
          'code' => 'C_GASTOS_FINANCIEROS',
          'name' => 'Gastos financieros',
          'section' => 'resultado',
          'origin' => 'cuentas',
          'unit' => 'COP',
          'description' => 'Gastos financieros (prefijo 53).',
          'mappings' => [
            ['source' => 'resultado', 'account_code' => '53', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 10],
          ],
        ],
        [
          'code' => 'C_DEP_AMORTIZACION',
          'name' => 'Depreciacion y amortizacion',
          'section' => 'resultado',
          'origin' => 'cuentas',
          'unit' => 'COP',
          'description' => 'Depreciacion/amortizacion (prefijo 5160) para puente EBIT a EBITDA.',
          'mappings' => [
            ['source' => 'resultado', 'account_code' => '5160', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 10],
          ],
        ],
        [
          'code' => 'C_UTILIDAD_BRUTA',
          'name' => 'Utilidad bruta',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_INGRESOS_OPERATIVOS - C_COSTOS_OPERACIONALES',
          'unit' => 'COP',
          'description' => 'Utilidad bruta aproximada.',
          'mappings' => [],
        ],
        [
          'code' => 'C_UTILIDAD_OPERACIONAL',
          'name' => 'Utilidad operacional',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_INGRESOS_OPERATIVOS - C_COSTOS_OPERACIONALES - C_GASTOS_OPERATIVOS',
          'unit' => 'COP',
          'description' => 'Utilidad operacional aproximada.',
          'mappings' => [],
        ],
        [
          'code' => 'C_EBIT',
          'name' => 'EBIT base',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_UTILIDAD_OPERACIONAL',
          'unit' => 'COP',
          'description' => 'EBIT base (equivalente a utilidad operacional en la configuracion actual).',
          'mappings' => [],
        ],
        [
          'code' => 'C_EBITDA',
          'name' => 'EBITDA base',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_EBIT + C_DEP_AMORTIZACION',
          'unit' => 'COP',
          'description' => 'EBITDA base: EBIT + depreciacion/amortizacion.',
          'mappings' => [],
        ],
        [
          'code' => 'C_TASA_IMPUESTO_EFECTIVA',
          'name' => 'Tasa impuesto efectiva (base)',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => '0.35',
          'unit' => 'ratio',
          'description' => 'Tasa base para NOPAT cuando no hay carga fiscal detallada. Ajustable por area.',
          'mappings' => [],
        ],
        [
          'code' => 'C_CUENTAS_POR_PAGAR',
          'name' => 'Cuentas por pagar',
          'section' => 'balance',
          'origin' => 'cuentas',
          'unit' => 'COP',
          'description' => 'Cuentas por pagar por prefijo 22.',
          'mappings' => [
            ['source' => 'balance', 'account_code' => '22', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 10],
          ],
        ],
        [
          'code' => 'C_INVENTARIOS',
          'name' => 'Inventarios',
          'section' => 'balance',
          'origin' => 'cuentas',
          'unit' => 'COP',
          'description' => 'Inventarios por prefijo 14.',
          'mappings' => [
            ['source' => 'balance', 'account_code' => '14', 'match_mode' => 'prefix', 'sign' => 1, 'order' => 10],
          ],
        ],
        [
          'code' => 'C_CAPITAL_TRABAJO',
          'name' => 'Capital de trabajo',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_ACTIVO_CORRIENTE - C_PASIVO_CORRIENTE',
          'unit' => 'COP',
          'description' => 'Capital de trabajo base.',
          'mappings' => [],
        ],
        [
          'code' => 'ACTIVO_TOTAL',
          'name' => 'Alias activo total',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_ACTIVOS_TOTALES',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'ACTIVO_CORRIENTE',
          'name' => 'Alias activo corriente',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_ACTIVO_CORRIENTE',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'ACTIVO_NO_CORRIENTE',
          'name' => 'Alias activo no corriente',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_ACTIVO_NO_CORRIENTE',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'PASIVO_TOTAL',
          'name' => 'Alias pasivo total',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_PASIVOS_TOTALES',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'PASIVO_CORRIENTE',
          'name' => 'Alias pasivo corriente',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_PASIVO_CORRIENTE',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'PASIVO_NO_CORRIENTE',
          'name' => 'Alias pasivo no corriente',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_PASIVO_NO_CORRIENTE',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'PATRIMONIO',
          'name' => 'Alias patrimonio',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_PATRIMONIO_TOTAL',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'PASIVO_PATRIMONIO',
          'name' => 'Alias pasivo y patrimonio',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_PASIVO_PATRIMONIO',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'CUENTAS_POR_COBRAR',
          'name' => 'Alias cuentas por cobrar',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_CARTERA_CLIENTES',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'CUENTAS_POR_PAGAR',
          'name' => 'Alias cuentas por pagar',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_CUENTAS_POR_PAGAR',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'INGRESOS_OPERACIONALES',
          'name' => 'Alias ingresos operacionales',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_INGRESOS_OPERATIVOS',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'INGRESOS_NO_OPERACIONALES',
          'name' => 'Alias ingresos no operacionales',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_INGRESOS_NO_OPERACIONALES',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'COSTOS_OPERACIONALES',
          'name' => 'Alias costos operacionales',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_COSTOS_OPERACIONALES + C_GASTOS_OPERATIVOS',
          'unit' => 'COP',
          'description' => 'Alias contable de egresos operacionales (costos + gastos) para evitar subregistro cuando no hay clase 6.',
          'mappings' => [],
        ],
        [
          'code' => 'GASTOS_FINANCIEROS',
          'name' => 'Alias gastos financieros',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_GASTOS_FINANCIEROS',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'EBITDA',
          'name' => 'Alias EBITDA',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_EBITDA',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'EBIT',
          'name' => 'Alias EBIT',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_EBIT',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'UTILIDAD_BRUTA',
          'name' => 'Alias utilidad bruta',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_UTILIDAD_BRUTA',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'UTILIDAD_OPERACIONAL',
          'name' => 'Alias utilidad operacional',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_UTILIDAD_OPERACIONAL',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'UTILIDAD_NETA',
          'name' => 'Alias utilidad neta',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_UTILIDAD_NETA',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'GANANCIA_NETA',
          'name' => 'Alias ganancia neta',
          'section' => 'resultado',
          'origin' => 'formula',
          'formula_text' => 'C_GANANCIA_NETA',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'INVENTARIOS',
          'name' => 'Alias inventarios',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_INVENTARIOS',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
        [
          'code' => 'CAPITAL_TRABAJO',
          'name' => 'Alias capital de trabajo',
          'section' => 'balance',
          'origin' => 'formula',
          'formula_text' => 'C_ACTIVO_CORRIENTE - C_PASIVO_CORRIENTE',
          'unit' => 'COP',
          'description' => 'Alias compatible con formulas externas.',
          'mappings' => [],
        ],
      ],
      'indicators' => [
        [
          'code' => 'ROI_INV',
          'name' => 'ROI - Retorno sobre la inversion',
          'category' => 'Rentabilidad',
          'formula_text' => '(C_GANANCIA_NETA / C_INVERSION_TOTAL) * 100',
          'unit' => '%',
          'scale' => 1.0,
          'description' => 'ROI base modelo inmobiliario.',
          'suggested' => 1,
        ],
        [
          'code' => 'FLUJO_CAJA_OPERATIVO',
          'name' => 'Flujo de caja operativo',
          'category' => 'Liquidez',
          'formula_text' => 'C_INGRESOS_OPERATIVOS - C_GASTOS_OPERATIVOS',
          'unit' => 'COP',
          'scale' => 1.0,
          'description' => 'Ingresos operativos menos gastos operativos.',
          'suggested' => 1,
        ],
        [
          'code' => 'INDICE_ENDEUDAMIENTO',
          'name' => 'Indice de endeudamiento',
          'category' => 'Endeudamiento',
          'formula_text' => '(C_PASIVOS_TOTALES / C_ACTIVOS_TOTALES) * 100',
          'unit' => '%',
          'scale' => 1.0,
          'description' => 'Pasivos totales sobre activos totales.',
          'suggested' => 1,
        ],
        [
          'code' => 'DIAS_CARTERA',
          'name' => 'Dias de cartera',
          'category' => 'Eficiencia cartera',
          'formula_text' => '(C_CARTERA_CLIENTES / C_INGRESOS_OPERATIVOS) * 360',
          'unit' => 'dias',
          'scale' => 1.0,
          'description' => 'Rotacion de cartera en dias con base en cuentas por cobrar e ingresos operativos.',
          'suggested' => 1,
        ],
        [
          'code' => 'ROTACION_CARTERA_DIAS',
          'name' => 'Rotacion de cartera (veces)',
          'category' => 'Eficiencia cartera',
          'formula_text' => 'C_INGRESOS_OPERATIVOS / C_CARTERA_CLIENTES',
          'unit' => 'veces',
          'scale' => 1.0,
          'description' => 'Rotacion anual de cartera en veces (ingresos operativos sobre saldo de cartera).',
          'suggested' => 1,
        ],
      ],
    ];
  }

  private function nextComponentOrder(int $areaId): int
  {
    $hasScoped = $this->tableHasColumn('finanzas_componentes', 'area_scope_id');
    if ($hasScoped) {
      $stmt = $this->db->prepare(
        "SELECT COALESCE(MAX(orden_vis), 0) AS max_orden
         FROM finanzas_componentes
         WHERE area_scope_id IN (0, ?)"
      );
      if ($stmt === false) {
        return 0;
      }
      $stmt->bind_param('i', $areaId);
      $stmt->execute();
      $row = $stmt->get_result()->fetch_assoc() ?: [];
      $stmt->close();
      return (int)($row['max_orden'] ?? 0);
    }

    $result = $this->db->query("SELECT COALESCE(MAX(orden_vis), 0) AS max_orden FROM finanzas_componentes");
    if ($result === false) {
      return 0;
    }
    $row = $result->fetch_assoc() ?: [];
    $result->free();
    return (int)($row['max_orden'] ?? 0);
  }

  private function nextIndicatorOrder(int $areaId): int
  {
    $hasScoped = $this->tableHasColumn('finanzas_indicadores_catalogo', 'area_scope_id');
    if ($hasScoped) {
      $stmt = $this->db->prepare(
        "SELECT COALESCE(MAX(orden_vis), 0) AS max_orden
         FROM finanzas_indicadores_catalogo
         WHERE area_scope_id IN (0, ?)"
      );
      if ($stmt === false) {
        return 0;
      }
      $stmt->bind_param('i', $areaId);
      $stmt->execute();
      $row = $stmt->get_result()->fetch_assoc() ?: [];
      $stmt->close();
      return (int)($row['max_orden'] ?? 0);
    }

    $result = $this->db->query("SELECT COALESCE(MAX(orden_vis), 0) AS max_orden FROM finanzas_indicadores_catalogo");
    if ($result === false) {
      return 0;
    }
    $row = $result->fetch_assoc() ?: [];
    $result->free();
    return (int)($row['max_orden'] ?? 0);
  }

  private function resolveScopedRecord(string $table, int $areaId, string $code): array
  {
    $safeTable = str_replace('`', '', $table);
    $hasScoped = $this->tableHasColumn($safeTable, 'area_scope_id');
    if ($hasScoped) {
      $stmt = $this->db->prepare(
        "SELECT id, area_scope_id
         FROM `{$safeTable}`
         WHERE codigo = ? AND area_scope_id IN (0, ?)
         ORDER BY area_scope_id DESC, id DESC
         LIMIT 1"
      );
      if ($stmt === false) {
        throw new RuntimeException('No se pudo preparar la consulta de alcance para ' . $safeTable . '.');
      }
      $stmt->bind_param('si', $code, $areaId);
      $stmt->execute();
      $row = $stmt->get_result()->fetch_assoc() ?: [];
      $stmt->close();
      return [
        'id' => (int)($row['id'] ?? 0),
        'area_scope_id' => (int)($row['area_scope_id'] ?? 0),
        'has_scope' => true,
      ];
    }

    $stmt = $this->db->prepare(
      "SELECT id
       FROM `{$safeTable}`
       WHERE codigo = ?
       ORDER BY id DESC
       LIMIT 1"
    );
    if ($stmt === false) {
      throw new RuntimeException('No se pudo preparar la consulta de codigo para ' . $safeTable . '.');
    }
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();
    return [
      'id' => (int)($row['id'] ?? 0),
      'area_scope_id' => 0,
      'has_scope' => false,
    ];
  }

  private function upsertEssentialComponent(int $areaId, array $template, int $orderVis): array
  {
    $code = $this->sanitizeIndicatorCode((string)($template['code'] ?? ''));
    if ($code === '') {
      throw new RuntimeException('Plantilla de componente sin codigo valido.');
    }
    $name = substr(trim((string)($template['name'] ?? $code)), 0, 160);
    $section = strtolower(trim((string)($template['section'] ?? 'resultado'))) === 'balance' ? 'balance' : 'resultado';
    $origin = strtolower(trim((string)($template['origin'] ?? 'cuentas'))) === 'formula' ? 'formula' : 'cuentas';
    $formulaText = strtoupper(trim((string)($template['formula_text'] ?? '')));
    $formulaDb = $formulaText !== '' ? $formulaText : null;
    $unit = substr(trim((string)($template['unit'] ?? 'COP')), 0, 20);
    if ($unit === '') {
      $unit = 'COP';
    }
    $description = substr(trim((string)($template['description'] ?? 'Componente esencial de indicadores financieros.')), 0, 255);

    $record = $this->resolveScopedRecord('finanzas_componentes', $areaId, $code);
    $currentId = (int)($record['id'] ?? 0);
    if ($currentId > 0) {
      $update = $this->db->prepare(
        "UPDATE finanzas_componentes
         SET nombre = ?, seccion = ?, origen_tipo = ?, formula_text = ?, unidad_medida = ?, descripcion = ?, activo = 1, updated_at = CURRENT_TIMESTAMP
         WHERE id = ?"
      );
      if ($update === false) {
        throw new RuntimeException('No se pudo actualizar el componente esencial ' . $code . '.');
      }
      $update->bind_param('ssssssi', $name, $section, $origin, $formulaDb, $unit, $description, $currentId);
      $update->execute();
      $affected = (int)$update->affected_rows;
      $update->close();
      return [$currentId, false, $affected > 0];
    }

    if ((bool)($record['has_scope'] ?? false)) {
      $insert = $this->db->prepare(
        "INSERT INTO finanzas_componentes
         (area_scope_id, codigo, nombre, seccion, origen_tipo, formula_text, unidad_medida, descripcion, orden_vis, activo)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
      );
      if ($insert === false) {
        throw new RuntimeException('No se pudo crear el componente esencial ' . $code . '.');
      }
      $insert->bind_param(
        'isssssssi',
        $areaId,
        $code,
        $name,
        $section,
        $origin,
        $formulaDb,
        $unit,
        $description,
        $orderVis
      );
    } else {
      $insert = $this->db->prepare(
        "INSERT INTO finanzas_componentes
         (codigo, nombre, seccion, origen_tipo, formula_text, unidad_medida, descripcion, orden_vis, activo)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)"
      );
      if ($insert === false) {
        throw new RuntimeException('No se pudo crear el componente esencial ' . $code . '.');
      }
      $insert->bind_param(
        'sssssssi',
        $code,
        $name,
        $section,
        $origin,
        $formulaDb,
        $unit,
        $description,
        $orderVis
      );
    }
    $insert->execute();
    $newId = (int)$insert->insert_id;
    $insert->close();

    return [$newId, true, false];
  }

  private function replaceEssentialComponentMappings(int $componentId, array $mappings): void
  {
    $delete = $this->db->prepare('DELETE FROM finanzas_componente_cuentas WHERE componente_id = ?');
    if ($delete === false) {
      throw new RuntimeException('No se pudo limpiar el mapeo del componente esencial.');
    }
    $delete->bind_param('i', $componentId);
    $delete->execute();
    $delete->close();

    if ($mappings === []) {
      return;
    }

    $insert = $this->db->prepare(
      "INSERT INTO finanzas_componente_cuentas
       (componente_id, fuente, cuenta_codigo, match_mode, signo, orden_vis)
       VALUES (?, ?, ?, ?, ?, ?)"
    );
    if ($insert === false) {
      throw new RuntimeException('No se pudo crear el mapeo del componente esencial.');
    }

    foreach ($mappings as $mapping) {
      $source = strtolower(trim((string)($mapping['source'] ?? 'resultado'))) === 'balance' ? 'balance' : 'resultado';
      $accountCode = substr(preg_replace('/\D+/', '', (string)($mapping['account_code'] ?? '')) ?? '', 0, 12);
      if ($accountCode === '') {
        continue;
      }
      $matchMode = strtolower(trim((string)($mapping['match_mode'] ?? 'exact'))) === 'prefix' ? 'prefix' : 'exact';
      $sign = ((int)($mapping['sign'] ?? 1)) < 0 ? -1 : 1;
      $order = (int)($mapping['order'] ?? 10);
      $insert->bind_param('isssii', $componentId, $source, $accountCode, $matchMode, $sign, $order);
      $insert->execute();
    }

    $insert->close();
  }

  private function upsertEssentialIndicator(int $areaId, array $template, int $orderVis): array
  {
    $code = $this->sanitizeIndicatorCode((string)($template['code'] ?? ''));
    if ($code === '') {
      throw new RuntimeException('Plantilla de indicador sin codigo valido.');
    }
    $name = substr(trim((string)($template['name'] ?? $code)), 0, 160);
    $category = substr(trim((string)($template['category'] ?? 'General')), 0, 40);
    $formulaText = strtoupper(trim((string)($template['formula_text'] ?? '')));
    $unit = substr(trim((string)($template['unit'] ?? 'veces')), 0, 20);
    if ($unit === '') {
      $unit = 'veces';
    }
    $scale = (float)($template['scale'] ?? 1.0);
    if ($scale == 0.0) {
      $scale = 1.0;
    }
    $description = substr(trim((string)($template['description'] ?? 'Indicador esencial de referencia.')), 0, 255);
    $suggested = (int)($template['suggested'] ?? 1) === 1 ? 1 : 0;

    $record = $this->resolveScopedRecord('finanzas_indicadores_catalogo', $areaId, $code);
    $currentId = (int)($record['id'] ?? 0);
    if ($currentId > 0) {
      $update = $this->db->prepare(
        "UPDATE finanzas_indicadores_catalogo
         SET nombre = ?, categoria = ?, formula_text = ?, unidad_medida = ?, escala = ?, descripcion = ?, activo = 1, sugerido = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ?"
      );
      if ($update === false) {
        throw new RuntimeException('No se pudo actualizar el indicador esencial ' . $code . '.');
      }
      $update->bind_param('ssssdsii', $name, $category, $formulaText, $unit, $scale, $description, $suggested, $currentId);
      $update->execute();
      $affected = (int)$update->affected_rows;
      $update->close();
      return [false, $affected > 0];
    }

    if ((bool)($record['has_scope'] ?? false)) {
      $insert = $this->db->prepare(
        "INSERT INTO finanzas_indicadores_catalogo
         (area_scope_id, codigo, nombre, categoria, formula_text, unidad_medida, escala, descripcion, orden_vis, activo, sugerido)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)"
      );
      if ($insert === false) {
        throw new RuntimeException('No se pudo crear el indicador esencial ' . $code . '.');
      }
      $insert->bind_param(
        'isssssdsii',
        $areaId,
        $code,
        $name,
        $category,
        $formulaText,
        $unit,
        $scale,
        $description,
        $orderVis,
        $suggested
      );
    } else {
      $insert = $this->db->prepare(
        "INSERT INTO finanzas_indicadores_catalogo
         (codigo, nombre, categoria, formula_text, unidad_medida, escala, descripcion, orden_vis, activo, sugerido)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)"
      );
      if ($insert === false) {
        throw new RuntimeException('No se pudo crear el indicador esencial ' . $code . '.');
      }
      $insert->bind_param(
        'sssssdsii',
        $code,
        $name,
        $category,
        $formulaText,
        $unit,
        $scale,
        $description,
        $orderVis,
        $suggested
      );
    }

    $insert->execute();
    $insert->close();
    return [true, false];
  }

  private function generatedComponentCode(string $indicatorCode, int $position): string
  {
    $base = 'IND_' . $indicatorCode . '_T';
    if ($position > 0) {
      return substr($base . $position, 0, 60);
    }
    return substr($base, 0, 60);
  }

  private function sanitizeIndicatorCode(string $code): string
  {
    $clean = strtoupper(trim($code));
    $clean = preg_replace('/[^A-Z0-9_]/', '', $clean) ?? '';
    return substr($clean, 0, 60);
  }

  private function normalizeIncomeProfile(string $incomeProfile): string
  {
    return strtolower(trim($incomeProfile)) === 'gerencial' ? 'gerencial' : 'niif';
  }

  private function normalizeTargetSource(string $source): string
  {
    $normalized = strtolower(trim($source));
    return match ($normalized) {
      'sugerida_perfil', 'sugerida', 'sistema' => 'sugerida_perfil',
      default => 'usuario',
    };
  }

  private function normalizeResultTrend(string $trend): string
  {
    $normalized = strtolower(trim($trend));
    return match ($normalized) {
      'mejor', 'peor', 'igual', 'sin_dato', 'sin_base' => $normalized,
      default => 'sin_base',
    };
  }

  private function normalizePlanDueDate(?string $date): ?string
  {
    $value = trim((string)$date);
    if ($value === '') {
      return null;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
      return null;
    }
    $parts = explode('-', $value);
    if (count($parts) !== 3) {
      return null;
    }
    $year = (int)$parts[0];
    $month = (int)$parts[1];
    $day = (int)$parts[2];
    if (!checkdate($month, $day, $year)) {
      return null;
    }
    return sprintf('%04d-%02d-%02d', $year, $month, $day);
  }

  private function normalizePlanProgress(?float $progress): float
  {
    if ($progress === null || !is_finite($progress)) {
      return 0.0;
    }
    $value = (float)$progress;
    if ($value < 0) {
      $value = 0.0;
    } elseif ($value > 100) {
      $value = 100.0;
    }
    return round($value, 2);
  }

  private function ensureIndicatorTargetsSchema(): bool
  {
    $sql = "CREATE TABLE IF NOT EXISTS finanzas_indicadores_objetivos (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      area_id INT UNSIGNED NOT NULL,
      anio SMALLINT UNSIGNED NOT NULL,
      modo VARCHAR(20) NOT NULL DEFAULT 'resultado',
      perfil_meta VARCHAR(20) NOT NULL DEFAULT 'niif',
      indicador_codigo VARCHAR(60) NOT NULL,
      valor_meta DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
      umbral_pct DECIMAL(10,4) NULL DEFAULT NULL,
      observaciones VARCHAR(255) NOT NULL DEFAULT '',
      meta_origen VARCHAR(30) NOT NULL DEFAULT 'usuario',
      meta_modificada_por VARCHAR(120) NOT NULL DEFAULT 'Usuario',
      resultado_snapshot DECIMAL(18,4) NULL DEFAULT NULL,
      resultado_tendencia VARCHAR(20) NOT NULL DEFAULT 'sin_base',
      tendencia_updated_at TIMESTAMP NULL DEFAULT NULL,
      plan_responsable VARCHAR(120) NOT NULL DEFAULT '',
      plan_fecha_compromiso DATE NULL DEFAULT NULL,
      plan_avance_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
      plan_updated_at TIMESTAMP NULL DEFAULT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY uq_finanzas_indicadores_objetivos (area_id, anio, modo, perfil_meta, indicador_codigo),
      KEY idx_finanzas_indicadores_objetivos_lookup (area_id, anio, modo, perfil_meta)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $result = $this->db->query($sql);
    if ($result === false) {
      return false;
    }

    if (!$this->tableHasColumn('finanzas_indicadores_objetivos', 'perfil_meta')) {
      $addedProfileColumn = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos
         ADD COLUMN perfil_meta VARCHAR(20) NOT NULL DEFAULT 'niif' AFTER modo"
      );
      if ($addedProfileColumn === false) {
        return false;
      }
    }

    if (!$this->tableHasColumn('finanzas_indicadores_objetivos', 'meta_origen')) {
      $addedSourceColumn = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos
         ADD COLUMN meta_origen VARCHAR(30) NOT NULL DEFAULT 'usuario' AFTER observaciones"
      );
      if ($addedSourceColumn === false) {
        return false;
      }
    }
    if (!$this->tableHasColumn('finanzas_indicadores_objetivos', 'umbral_pct')) {
      $addedThresholdColumn = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos
         ADD COLUMN umbral_pct DECIMAL(10,4) NULL DEFAULT NULL AFTER valor_meta"
      );
      if ($addedThresholdColumn === false) {
        return false;
      }
    }

    if (!$this->tableHasColumn('finanzas_indicadores_objetivos', 'meta_modificada_por')) {
      $addedModifiedByColumn = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos
         ADD COLUMN meta_modificada_por VARCHAR(120) NOT NULL DEFAULT 'Usuario' AFTER meta_origen"
      );
      if ($addedModifiedByColumn === false) {
        return false;
      }
    }

    if (!$this->tableHasColumn('finanzas_indicadores_objetivos', 'resultado_snapshot')) {
      $addedResultSnapshotColumn = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos
         ADD COLUMN resultado_snapshot DECIMAL(18,4) NULL DEFAULT NULL AFTER meta_modificada_por"
      );
      if ($addedResultSnapshotColumn === false) {
        return false;
      }
    }

    if (!$this->tableHasColumn('finanzas_indicadores_objetivos', 'resultado_tendencia')) {
      $addedResultTrendColumn = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos
         ADD COLUMN resultado_tendencia VARCHAR(20) NOT NULL DEFAULT 'sin_base' AFTER resultado_snapshot"
      );
      if ($addedResultTrendColumn === false) {
        return false;
      }
    }

    if (!$this->tableHasColumn('finanzas_indicadores_objetivos', 'tendencia_updated_at')) {
      $addedTrendDateColumn = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos
         ADD COLUMN tendencia_updated_at TIMESTAMP NULL DEFAULT NULL AFTER resultado_tendencia"
      );
      if ($addedTrendDateColumn === false) {
        return false;
      }
    }

    if (!$this->tableHasColumn('finanzas_indicadores_objetivos', 'plan_responsable')) {
      $addedPlanOwnerColumn = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos
         ADD COLUMN plan_responsable VARCHAR(120) NOT NULL DEFAULT '' AFTER tendencia_updated_at"
      );
      if ($addedPlanOwnerColumn === false) {
        return false;
      }
    }

    if (!$this->tableHasColumn('finanzas_indicadores_objetivos', 'plan_fecha_compromiso')) {
      $addedPlanDueDateColumn = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos
         ADD COLUMN plan_fecha_compromiso DATE NULL DEFAULT NULL AFTER plan_responsable"
      );
      if ($addedPlanDueDateColumn === false) {
        return false;
      }
    }

    if (!$this->tableHasColumn('finanzas_indicadores_objetivos', 'plan_avance_pct')) {
      $addedPlanProgressColumn = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos
         ADD COLUMN plan_avance_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER plan_fecha_compromiso"
      );
      if ($addedPlanProgressColumn === false) {
        return false;
      }
    }

    if (!$this->tableHasColumn('finanzas_indicadores_objetivos', 'plan_updated_at')) {
      $addedPlanUpdatedAtColumn = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos
         ADD COLUMN plan_updated_at TIMESTAMP NULL DEFAULT NULL AFTER plan_avance_pct"
      );
      if ($addedPlanUpdatedAtColumn === false) {
        return false;
      }
    }

    $this->db->query(
      "UPDATE finanzas_indicadores_objetivos
       SET perfil_meta = CASE
         WHEN LOWER(TRIM(perfil_meta)) = 'gerencial' THEN 'gerencial'
         ELSE 'niif'
       END
       WHERE perfil_meta IS NULL
         OR TRIM(perfil_meta) = ''
         OR LOWER(TRIM(perfil_meta)) NOT IN ('niif', 'gerencial')
         OR perfil_meta <> LOWER(TRIM(perfil_meta))"
    );

    $uniqueExpected = ['area_id', 'anio', 'modo', 'perfil_meta', 'indicador_codigo'];
    $uniqueCurrent = $this->indexColumns('finanzas_indicadores_objetivos', 'uq_finanzas_indicadores_objetivos');
    if ($uniqueCurrent !== $uniqueExpected) {
      if ($uniqueCurrent !== []) {
        $droppedUnique = $this->db->query(
          "ALTER TABLE finanzas_indicadores_objetivos DROP INDEX uq_finanzas_indicadores_objetivos"
        );
        if ($droppedUnique === false) {
          return false;
        }
      }
      $addedUnique = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos
         ADD UNIQUE KEY uq_finanzas_indicadores_objetivos (area_id, anio, modo, perfil_meta, indicador_codigo)"
      );
      if ($addedUnique === false) {
        return false;
      }
    }

    $lookupExpected = ['area_id', 'anio', 'modo', 'perfil_meta'];
    $lookupCurrent = $this->indexColumns('finanzas_indicadores_objetivos', 'idx_finanzas_indicadores_objetivos_lookup');
    if ($lookupCurrent !== $lookupExpected) {
      if ($lookupCurrent !== []) {
        $droppedLookup = $this->db->query(
          "ALTER TABLE finanzas_indicadores_objetivos DROP INDEX idx_finanzas_indicadores_objetivos_lookup"
        );
        if ($droppedLookup === false) {
          return false;
        }
      }
      $addedLookup = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos
         ADD KEY idx_finanzas_indicadores_objetivos_lookup (area_id, anio, modo, perfil_meta)"
      );
      if ($addedLookup === false) {
        return false;
      }
    }

    $this->db->query(
      "UPDATE finanzas_indicadores_objetivos
       SET meta_origen = CASE
         WHEN LOWER(TRIM(meta_origen)) IN ('sugerida_perfil', 'sugerida', 'sistema') THEN 'sugerida_perfil'
         ELSE 'usuario'
       END"
    );
    $this->db->query(
      "UPDATE finanzas_indicadores_objetivos
       SET resultado_tendencia = CASE
         WHEN LOWER(TRIM(resultado_tendencia)) IN ('mejor', 'peor', 'igual', 'sin_dato', 'sin_base') THEN LOWER(TRIM(resultado_tendencia))
         ELSE 'sin_base'
       END"
    );
    $this->db->query(
      "UPDATE finanzas_indicadores_objetivos
       SET plan_avance_pct = CASE
         WHEN plan_avance_pct < 0 THEN 0
         WHEN plan_avance_pct > 100 THEN 100
         ELSE plan_avance_pct
       END"
    );
    $this->ensureIndicatorTargetsHistorySchema();

    return true;
  }

  private function indicatorCodeFromName(string $name): string
  {
    $value = trim($name);
    if ($value === '') {
      return '';
    }
    if (function_exists('iconv')) {
      $folded = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
      if (is_string($folded) && $folded !== '') {
        $value = $folded;
      }
    }
    $value = strtoupper($value);
    $value = preg_replace('/[^A-Z0-9]+/', '_', $value) ?? '';
    $value = trim($value, '_');
    $value = preg_replace('/_+/', '_', $value) ?? '';
    return $this->sanitizeIndicatorCode($value);
  }

  private function normalizeOperator(string $operator): string
  {
    $operator = trim($operator);
    return in_array($operator, ['+', '-', '*', '/'], true) ? $operator : '+';
  }

  private function normalizeNumericConstant(string $value): string
  {
    $clean = trim($value);
    if ($clean === '') {
      return '';
    }
    $clean = str_replace(' ', '', $clean);
    $clean = str_replace(',', '.', $clean);
    if (!preg_match('/^-?\d+(?:\.\d+)?$/', $clean)) {
      return '';
    }
    if (str_contains($clean, '.')) {
      $clean = rtrim(rtrim($clean, '0'), '.');
    }
    if ($clean === '-0') {
      return '0';
    }
    return $clean;
  }

  private function ensureIndicatorTargetsHistorySchema(): bool
  {
    $sql = "CREATE TABLE IF NOT EXISTS finanzas_indicadores_objetivos_historial (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      area_id INT UNSIGNED NOT NULL,
      anio SMALLINT UNSIGNED NOT NULL,
      modo VARCHAR(20) NOT NULL DEFAULT 'resultado',
      perfil_meta VARCHAR(20) NOT NULL DEFAULT 'niif',
      indicador_codigo VARCHAR(60) NOT NULL,
      valor_meta_anterior DECIMAL(18,4) NULL DEFAULT NULL,
      valor_meta_nuevo DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
      umbral_pct_nuevo DECIMAL(10,4) NULL DEFAULT NULL,
      observaciones VARCHAR(255) NOT NULL DEFAULT '',
      meta_origen VARCHAR(30) NOT NULL DEFAULT 'usuario',
      meta_modificada_por VARCHAR(120) NOT NULL DEFAULT 'Usuario',
      resultado_snapshot DECIMAL(18,4) NULL DEFAULT NULL,
      resultado_tendencia VARCHAR(20) NOT NULL DEFAULT 'sin_base',
      plan_responsable VARCHAR(120) NOT NULL DEFAULT '',
      plan_fecha_compromiso DATE NULL DEFAULT NULL,
      plan_avance_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY idx_finanzas_indicadores_obj_hist_lookup (area_id, anio, modo, perfil_meta, indicador_codigo, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $result = $this->db->query($sql);
    if ($result === false) {
      return false;
    }

    if (!$this->tableHasColumn('finanzas_indicadores_objetivos_historial', 'plan_responsable')) {
      $addedPlanOwner = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos_historial
         ADD COLUMN plan_responsable VARCHAR(120) NOT NULL DEFAULT '' AFTER resultado_tendencia"
      );
      if ($addedPlanOwner === false) {
        return false;
      }
    }
    if (!$this->tableHasColumn('finanzas_indicadores_objetivos_historial', 'umbral_pct_nuevo')) {
      $addedThresholdHistory = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos_historial
         ADD COLUMN umbral_pct_nuevo DECIMAL(10,4) NULL DEFAULT NULL AFTER valor_meta_nuevo"
      );
      if ($addedThresholdHistory === false) {
        return false;
      }
    }

    if (!$this->tableHasColumn('finanzas_indicadores_objetivos_historial', 'plan_fecha_compromiso')) {
      $addedPlanDue = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos_historial
         ADD COLUMN plan_fecha_compromiso DATE NULL DEFAULT NULL AFTER plan_responsable"
      );
      if ($addedPlanDue === false) {
        return false;
      }
    }

    if (!$this->tableHasColumn('finanzas_indicadores_objetivos_historial', 'plan_avance_pct')) {
      $addedPlanProgress = $this->db->query(
        "ALTER TABLE finanzas_indicadores_objetivos_historial
         ADD COLUMN plan_avance_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER plan_fecha_compromiso"
      );
      if ($addedPlanProgress === false) {
        return false;
      }
    }

    return true;
  }

  private function ensureThresholdMatrixSchema(): bool
  {
    $sql = "CREATE TABLE IF NOT EXISTS finanzas_indicadores_umbral_matriz (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      area_id BIGINT UNSIGNED NOT NULL,
      anio SMALLINT NOT NULL,
      modo VARCHAR(20) NOT NULL DEFAULT 'resultado',
      perfil_meta VARCHAR(20) NOT NULL DEFAULT 'gerencial',
      indicador_codigo VARCHAR(60) NOT NULL,
      naturaleza VARCHAR(40) NOT NULL DEFAULT '',
      fuente VARCHAR(180) NOT NULL DEFAULT '',
      frecuencia VARCHAR(30) NOT NULL DEFAULT 'mensual',
      accion_correctiva VARCHAR(600) NOT NULL DEFAULT '',
      unidad VARCHAR(20) NOT NULL DEFAULT '',
      umbral_rojo DECIMAL(18,6) NULL DEFAULT NULL,
      umbral_amarillo DECIMAL(18,6) NULL DEFAULT NULL,
      umbral_verde DECIMAL(18,6) NULL DEFAULT NULL,
      umbral_exceso DECIMAL(18,6) NULL DEFAULT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_finanzas_indicadores_umbral_matriz (area_id, anio, modo, perfil_meta, indicador_codigo),
      KEY idx_finanzas_indicadores_umbral_matriz_lookup (area_id, anio, modo, perfil_meta)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    return (bool)$this->db->query($sql);
  }

  private function parseNullableNumeric($value): ?float
  {
    if ($value === null) {
      return null;
    }
    $raw = trim((string)$value);
    if ($raw === '') {
      return null;
    }

    // Toma solo el primer bloque numerico (evita concatenar rangos como "15 < x <= 30" => "1530").
    if (preg_match('/[-+]?\d[\d\.,]*/u', $raw, $matches) !== 1) {
      return null;
    }
    $token = trim((string)($matches[0] ?? ''));
    if ($token === '') {
      return null;
    }

    $token = str_replace(' ', '', $token);
    $lastComma = strrpos($token, ',');
    $lastDot = strrpos($token, '.');
    if ($lastComma !== false && $lastDot !== false) {
      if ($lastComma > $lastDot) {
        $token = str_replace('.', '', $token);
        $token = str_replace(',', '.', $token);
      } else {
        $token = str_replace(',', '', $token);
      }
    } elseif ($lastComma !== false) {
      $token = str_replace(',', '.', $token);
    }

    $token = preg_replace('/[^0-9\.\-+]/', '', $token) ?? '';
    if ($token === '' || !is_numeric($token)) {
      return null;
    }
    return (float)$token;
  }

  private function isBalanceAccount(string $accountCode): bool
  {
    $code = preg_replace('/\D+/', '', $accountCode) ?? '';
    return str_starts_with($code, '1') || str_starts_with($code, '2') || str_starts_with($code, '3');
  }

  private function tableExists(string $table): bool
  {
    $safeTable = $this->db->real_escape_string($table);
    $sql = "SHOW TABLES LIKE '{$safeTable}'";
    $result = $this->db->query($sql);
    if ($result === false) {
      return false;
    }
    $exists = $result->num_rows > 0;
    $result->free();
    return $exists;
  }

  private function tableHasColumn(string $table, string $column): bool
  {
    $safeTable = str_replace('`', '', $table);
    $safeColumn = $this->db->real_escape_string($column);
    $sql = "SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeColumn}'";
    $result = $this->db->query($sql);
    if ($result === false) {
      return false;
    }
    $exists = $result->num_rows > 0;
    $result->free();
    return $exists;
  }

  private function indexColumns(string $table, string $indexName): array
  {
    $safeTable = str_replace('`', '', $table);
    $safeIndexName = $this->db->real_escape_string($indexName);
    $sql = "SHOW INDEX FROM `{$safeTable}` WHERE Key_name = '{$safeIndexName}'";
    $result = $this->db->query($sql);
    if ($result === false) {
      return [];
    }
    $columns = [];
    while ($row = $result->fetch_assoc()) {
      $position = isset($row['Seq_in_index']) ? (int)$row['Seq_in_index'] : 0;
      $column = trim((string)($row['Column_name'] ?? ''));
      if ($position <= 0 || $column === '') {
        continue;
      }
      $columns[$position] = $column;
    }
    $result->free();
    if ($columns === []) {
      return [];
    }
    ksort($columns, SORT_NUMERIC);
    return array_values($columns);
  }

  private function classifyAccount(string $accountCode): string
  {
    $code = preg_replace('/\D+/', '', $accountCode) ?? '';
    if ($code === '') {
      return 'Sin clasificar';
    }
    if (str_starts_with($code, '41') || str_starts_with($code, '42')) {
      return 'Ingresos';
    }
    if (str_starts_with($code, '5')) {
      return 'Gastos';
    }
    if (str_starts_with($code, '1') || str_starts_with($code, '2') || str_starts_with($code, '3')) {
      return 'Balance';
    }
    return 'Sin clasificar';
  }
}
