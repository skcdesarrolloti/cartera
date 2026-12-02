<?php
declare(strict_types=1);

function fi_sanitize_code(string $value): string
{
    $digits = preg_replace('/\D+/', '', $value) ?? '';
    if ($digits !== '') {
        return $digits;
    }
    $value = strtoupper(trim($value));
    return preg_replace('/\s+/', '', $value) ?? $value;
}

function fi_safe_identifier(string $value): ?string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return null;
    }
    if (preg_match('/^[A-Za-z0-9_]+$/', $trimmed) !== 1) {
        return null;
    }
    return $trimmed;
}

function fi_table_exists(mysqli $db, string $table): bool
{
    static $cache = [];

    $safeTable = fi_safe_identifier($table);
    if ($safeTable === null) {
        return false;
    }
    if (array_key_exists($safeTable, $cache)) {
        return $cache[$safeTable];
    }

    try {
        $stmt = $db->prepare(
            "SELECT 1
             FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ?
             LIMIT 1"
        );
        if ($stmt === false) {
            $cache[$safeTable] = false;
            return false;
        }
        $stmt->bind_param('s', $safeTable);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_NUM);
        $stmt->close();
        $exists = $rows !== [];
        $cache[$safeTable] = $exists;
        return $exists;
    } catch (Throwable $e) {
        error_log('fi_table_exists error [' . $safeTable . ']: ' . $e->getMessage());
        $cache[$safeTable] = false;
        return false;
    }
}

function fi_table_has_column(mysqli $db, string $table, string $column): bool
{
    static $cache = [];

    $safeTable = fi_safe_identifier($table);
    $safeColumn = fi_safe_identifier($column);
    if ($safeTable === null || $safeColumn === null) {
        return false;
    }
    $cacheKey = $safeTable . '|' . $safeColumn;
    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }

    if (!fi_table_exists($db, $safeTable)) {
        $cache[$cacheKey] = false;
        return false;
    }

    try {
        $stmt = $db->prepare(
            "SELECT 1
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = ?
               AND column_name = ?
             LIMIT 1"
        );
        if ($stmt === false) {
            $cache[$cacheKey] = false;
            return false;
        }
        $stmt->bind_param('ss', $safeTable, $safeColumn);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_NUM);
        $stmt->close();
        $exists = $rows !== [];
        $cache[$cacheKey] = $exists;
        return $exists;
    } catch (Throwable $e) {
        error_log('fi_table_has_column error [' . $safeTable . '.' . $safeColumn . ']: ' . $e->getMessage());
        $cache[$cacheKey] = false;
        return false;
    }
}

function fi_merge_scoped_rows(array $rows): array
{
    $merged = [];
    foreach ($rows as $row) {
        $code = (string)($row['codigo'] ?? '');
        if ($code === '') {
            continue;
        }
        if (!isset($merged[$code])) {
            $merged[$code] = $row;
            continue;
        }

        $current = $merged[$code];
        $currentScope = (int)($current['area_scope_id'] ?? 0);
        $candidateScope = (int)($row['area_scope_id'] ?? 0);
        if ($candidateScope > $currentScope) {
            $merged[$code] = $row;
            continue;
        }
        if ($candidateScope < $currentScope) {
            continue;
        }

        $currentUpdated = strtotime((string)($current['updated_at'] ?? '')) ?: 0;
        $candidateUpdated = strtotime((string)($row['updated_at'] ?? '')) ?: 0;
        if ($candidateUpdated > $currentUpdated) {
            $merged[$code] = $row;
            continue;
        }
        if ($candidateUpdated < $currentUpdated) {
            continue;
        }

        $currentId = (int)($current['id'] ?? 0);
        $candidateId = (int)($row['id'] ?? 0);
        if ($candidateId > $currentId) {
            $merged[$code] = $row;
        }
    }
    return $merged;
}

function fi_fetch_scoped_rows(mysqli $db, string $table, int $areaId, string $orderSql): array
{
    $safeTable = fi_safe_identifier($table);
    if ($safeTable === null || !fi_table_exists($db, $safeTable)) {
        return [];
    }

    $hasAreaScope = fi_table_has_column($db, $safeTable, 'area_scope_id');

    try {
        if ($hasAreaScope) {
            if ($areaId > 0) {
                $stmt = $db->prepare("SELECT * FROM {$safeTable} WHERE area_scope_id IN (0, ?) ORDER BY area_scope_id DESC, {$orderSql}");
                if ($stmt === false) {
                    return [];
                }
                $stmt->bind_param('i', $areaId);
            } else {
                $stmt = $db->prepare("SELECT * FROM {$safeTable} WHERE area_scope_id = 0 ORDER BY {$orderSql}");
                if ($stmt === false) {
                    return [];
                }
            }
        } else {
            $stmt = $db->prepare("SELECT * FROM {$safeTable} ORDER BY {$orderSql}");
            if ($stmt === false) {
                return [];
            }
        }

        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return fi_merge_scoped_rows($rows);
    } catch (Throwable $e) {
        error_log('fi_fetch_scoped_rows error [' . $safeTable . ']: ' . $e->getMessage());
        return [];
    }
}

function fi_fetch_mappings_by_component(mysqli $db, array $componentIds): array
{
    if (count($componentIds) === 0) {
        return [];
    }
    if (!fi_table_exists($db, 'finanzas_componente_cuentas')) {
        return [];
    }
    $ids = array_values(array_unique(array_map('intval', $componentIds)));
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    try {
        $stmt = $db->prepare(
            "SELECT id, componente_id, fuente, cuenta_codigo, match_mode, signo, orden_vis
             FROM finanzas_componente_cuentas
             WHERE componente_id IN ($ph)
             ORDER BY componente_id ASC, fuente ASC, orden_vis ASC, cuenta_codigo ASC"
        );
        if ($stmt === false) {
            return [];
        }
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } catch (Throwable $e) {
        error_log('fi_fetch_mappings_by_component error: ' . $e->getMessage());
        return [];
    }

    $grouped = [];
    foreach ($rows as $row) {
        $grouped[(int)$row['componente_id']][] = $row;
    }
    return $grouped;
}

function fi_fetch_result_source(mysqli $db, int $areaId, int $year, string $mode): array
{
    if ($areaId <= 0) {
        return ['monthly' => [], 'annual' => []];
    }
    if (!fi_table_exists($db, 'cuentas_proyeccion_mensual') || !fi_table_exists($db, 'cuentas_catalogo')) {
        return ['monthly' => [], 'annual' => []];
    }
    $column = $mode === 'presupuesto' ? 'm.presupuesto' : 'm.resultado';
    $sql = "SELECT c.cuenta_aux, m.mes, SUM($column) AS valor
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id = ? AND m.anio = ?
            GROUP BY c.cuenta_aux, m.mes
            ORDER BY c.cuenta_aux ASC, m.mes ASC";
    try {
        $stmt = $db->prepare($sql);
        if ($stmt === false) {
            return ['monthly' => [], 'annual' => []];
        }
        $stmt->bind_param('ii', $areaId, $year);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } catch (Throwable $e) {
        error_log('fi_fetch_result_source error: ' . $e->getMessage());
        return ['monthly' => [], 'annual' => []];
    }

    $monthly = [];
    $annual = [];
    foreach ($rows as $row) {
        $code = fi_sanitize_code((string)($row['cuenta_aux'] ?? ''));
        $month = (int)($row['mes'] ?? 0);
        $value = (float)($row['valor'] ?? 0);
        if ($code === '' || $month < 1 || $month > 12) {
            continue;
        }
        $monthly[$month][$code] = ($monthly[$month][$code] ?? 0.0) + $value;
        $annual[$code] = ($annual[$code] ?? 0.0) + $value;
    }

    return ['monthly' => $monthly, 'annual' => $annual];
}

function fi_balance_source_has_meaningful_values(array $values): bool
{
    foreach ($values as $value) {
        if (abs((float)$value) > 0.000001) {
            return true;
        }
    }
    return false;
}

function fi_fetch_balance_source_from_monthly(mysqli $db, int $areaId, int $year): array
{
    if (
        $areaId <= 0
        || !fi_table_exists($db, 'cuentas_proyeccion_mensual')
        || !fi_table_exists($db, 'cuentas_catalogo')
    ) {
        return [];
    }
    try {
        $stmt = $db->prepare(
            "SELECT m.mes, c.cuenta_aux, SUM(m.resultado) AS valor
             FROM cuentas_proyeccion_mensual m
             INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
             WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ?
               AND c.cuenta_aux <> '' AND c.cuenta_aux <> '0'
             GROUP BY m.mes, c.cuenta_aux
             ORDER BY m.mes ASC, c.cuenta_aux ASC"
        );
        if ($stmt === false) {
            return [];
        }
        $stmt->bind_param('ii', $areaId, $year);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } catch (Throwable $e) {
        error_log('fi_fetch_balance_source_from_monthly error: ' . $e->getMessage());
        return [];
    }

    $monthly = [];
    foreach ($rows as $row) {
        $month = (int)($row['mes'] ?? 0);
        $code = fi_sanitize_code((string)($row['cuenta_aux'] ?? ''));
        $value = (float)($row['valor'] ?? 0.0);
        if ($month < 1 || $month > 12 || $code === '') {
            continue;
        }
        $monthly[$month][$code] = ($monthly[$month][$code] ?? 0.0) + $value;
    }

    $preferredMonth = 0;
    if (isset($monthly[12]) && fi_balance_source_has_meaningful_values((array)$monthly[12])) {
        $preferredMonth = 12;
    } else {
        for ($month = 12; $month >= 1; $month--) {
            if (!isset($monthly[$month])) {
                continue;
            }
            if (fi_balance_source_has_meaningful_values((array)$monthly[$month])) {
                $preferredMonth = $month;
                break;
            }
        }
    }
    if ($preferredMonth <= 0) {
        return [];
    }

    $annual = (array)($monthly[$preferredMonth] ?? []);
    $allCodes = array_keys($annual);
    foreach ($allCodes as $code) {
        if (fi_has_child_account_code((string)$code, $allCodes)) {
            unset($annual[$code]);
        }
    }
    return $annual;
}

/**
 * Fuente mensual de balance (1..12) por cuenta auxiliar hoja.
 *
 * @return array<int,array<string,float>>
 */
function fi_fetch_balance_monthly_source(mysqli $db, int $areaId, int $year): array
{
    if (
        $areaId <= 0
        || $year <= 0
        || !fi_table_exists($db, 'cuentas_proyeccion_mensual')
        || !fi_table_exists($db, 'cuentas_catalogo')
    ) {
        return [];
    }
    try {
        $stmt = $db->prepare(
            "SELECT m.mes, c.cuenta_aux, SUM(m.resultado) AS valor
             FROM cuentas_proyeccion_mensual m
             INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
             WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ?
               AND c.cuenta_aux <> '' AND c.cuenta_aux <> '0'
             GROUP BY m.mes, c.cuenta_aux
             ORDER BY m.mes ASC, c.cuenta_aux ASC"
        );
        if ($stmt === false) {
            return [];
        }
        $stmt->bind_param('ii', $areaId, $year);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } catch (Throwable $e) {
        error_log('fi_fetch_balance_monthly_source error: ' . $e->getMessage());
        return [];
    }

    $monthly = [];
    foreach ($rows as $row) {
        $month = (int)($row['mes'] ?? 0);
        $code = fi_sanitize_code((string)($row['cuenta_aux'] ?? ''));
        $value = (float)($row['valor'] ?? 0.0);
        if ($month < 1 || $month > 12 || $code === '') {
            continue;
        }
        $monthly[$month][$code] = ($monthly[$month][$code] ?? 0.0) + $value;
    }

    // Mantener solo cuentas hoja por cada mes para evitar duplicidades padre+hijo.
    foreach ($monthly as $month => $values) {
        $cleanValues = is_array($values) ? $values : [];
        $allCodes = array_keys($cleanValues);
        foreach ($allCodes as $code) {
            if (fi_has_child_account_code((string)$code, $allCodes)) {
                unset($cleanValues[$code]);
            }
        }
        $monthly[(int)$month] = $cleanValues;
    }
    return $monthly;
}

/**
 * Serie mensual (1..12) para un prefijo de cuenta en balance mensual.
 * Retorna solo meses con valor distinto de cero para evitar sesgo por filas vacias.
 *
 * @return array<int,float>
 */
function fi_fetch_balance_prefix_monthly_series(mysqli $db, int $areaId, int $year, string $prefix): array
{
    if (
        $areaId <= 0
        || $year <= 0
        || $prefix === ''
        || !fi_table_exists($db, 'cuentas_proyeccion_mensual')
        || !fi_table_exists($db, 'cuentas_catalogo')
    ) {
        return [];
    }

    try {
        $stmt = $db->prepare(
            "SELECT m.mes, c.cuenta_aux, SUM(m.resultado) AS valor
             FROM cuentas_proyeccion_mensual m
             INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
             WHERE c.area_id = ? AND m.anio = ?
               AND c.cuenta_aux LIKE CONCAT(?, '%')
             GROUP BY m.mes, c.cuenta_aux
             ORDER BY m.mes ASC, c.cuenta_aux ASC"
        );
        if ($stmt === false) {
            return [];
        }
        $stmt->bind_param('iis', $areaId, $year, $prefix);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } catch (Throwable $e) {
        error_log('fi_fetch_balance_prefix_monthly_series error: ' . $e->getMessage());
        return [];
    }

    $byMonth = [];
    foreach ($rows as $row) {
        $month = (int)($row['mes'] ?? 0);
        $code = fi_sanitize_code((string)($row['cuenta_aux'] ?? ''));
        $value = (float)($row['valor'] ?? 0.0);
        if ($month < 1 || $month > 12 || $code === '') {
            continue;
        }
        $byMonth[$month][$code] = ($byMonth[$month][$code] ?? 0.0) + $value;
    }

    $series = [];
    foreach ($byMonth as $month => $values) {
        $cleanValues = is_array($values) ? $values : [];
        $allCodes = array_keys($cleanValues);
        foreach ($allCodes as $code) {
            if (fi_has_child_account_code((string)$code, $allCodes)) {
                unset($cleanValues[$code]);
            }
        }
        $value = array_sum(array_map('floatval', $cleanValues));
        if (abs($value) > 0.000001) {
            $series[(int)$month] = $value;
        }
    }
    ksort($series, SORT_NUMERIC);
    return $series;
}

function fi_fetch_balance_source(mysqli $db, int $year, int $areaId = 0): array
{
    $annual = [];
    if (fi_table_exists($db, 'finanzas_balance_detalle')) {
        try {
            $stmt = $db->prepare(
                "SELECT b.cuenta_codigo, b.valor
                 FROM finanzas_balance_detalle b
                 INNER JOIN (
                   SELECT cuenta_codigo, MAX(id) AS keep_id
                   FROM finanzas_balance_detalle
                   WHERE periodo_anio = ? AND cuenta_codigo <> '' AND cuenta_codigo <> '0'
                   GROUP BY cuenta_codigo
                 ) latest ON latest.keep_id = b.id
                 WHERE b.periodo_anio = ?
                 ORDER BY b.cuenta_codigo ASC"
            );
            if ($stmt !== false) {
                $stmt->bind_param('ii', $year, $year);
                $stmt->execute();
                $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();
                foreach ($rows as $row) {
                    $code = fi_sanitize_code((string)($row['cuenta_codigo'] ?? ''));
                    if ($code !== '') {
                        $annual[$code] = (float)($row['valor'] ?? 0);
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('fi_fetch_balance_source error: ' . $e->getMessage());
            $annual = [];
        }
    }

    if (fi_balance_source_has_meaningful_values($annual)) {
        // En balance_detalle pueden venir cuentas padre y subcuentas con el mismo saldo.
        // Para mapeos por prefijo se conserva solo cuenta hoja para evitar duplicado.
        $allCodes = array_keys($annual);
        foreach ($allCodes as $code) {
            if (fi_has_child_account_code((string)$code, $allCodes)) {
                unset($annual[$code]);
            }
        }
        return $annual;
    }

    // Fallback: cuando no hay balance anual consolidado, usar ultimo corte mensual disponible.
    return fi_fetch_balance_source_from_monthly($db, $areaId, $year);
}

function fi_mapping_matches(string $accountCode, string $ruleCode, string $matchMode): bool
{
    if ($accountCode === '' || $ruleCode === '') {
        return false;
    }
    return $matchMode === 'prefix' ? str_starts_with($accountCode, $ruleCode) : $accountCode === $ruleCode;
}

function fi_has_child_account_code(string $accountCode, array $sourceCodes): bool
{
    if ($accountCode === '') {
        return false;
    }
    foreach ($sourceCodes as $candidate) {
        $code = fi_sanitize_code((string)$candidate);
        if ($code === '' || $code === $accountCode) {
            continue;
        }
        if (str_starts_with($code, $accountCode)) {
            return true;
        }
    }
    return false;
}

function fi_compute_mapped_value(array $mappings, array $sourceByCode, array $matrixRules = []): float
{
    if ($mappings === [] || $sourceByCode === []) {
        return 0.0;
    }

    $normalizedMappings = [];
    foreach ($mappings as $mapping) {
        $rule = fi_sanitize_code((string)($mapping['cuenta_codigo'] ?? ''));
        if ($rule === '') {
            continue;
        }
        $mode = ((string)($mapping['match_mode'] ?? 'exact')) === 'prefix' ? 'prefix' : 'exact';
        $sign = ((int)($mapping['signo'] ?? 1)) < 0 ? -1 : 1;
        $key = $rule . '|' . $mode . '|' . $sign;
        if (isset($normalizedMappings[$key])) {
            continue;
        }
        $normalizedMappings[$key] = [
            'rule' => $rule,
            'mode' => $mode,
            'sign' => $sign,
        ];
    }
    if ($normalizedMappings === []) {
        return 0.0;
    }

    $sourceCodes = [];
    foreach (array_keys($sourceByCode) as $rawCode) {
        $code = fi_sanitize_code((string)$rawCode);
        if ($code !== '') {
            $sourceCodes[$code] = true;
        }
    }
    $sourceCodes = array_keys($sourceCodes);

    $total = 0.0;

    foreach ($sourceByCode as $rawCode => $value) {
        $accountCode = fi_sanitize_code((string)$rawCode);
        if ($accountCode === '') {
            continue;
        }

        $signSum = 0;
        $hasExactMatch = false;
        $hasPrefixMatch = false;
        foreach ($normalizedMappings as $mapping) {
            $candidate=$accountCode;
            if($mapping['mode']==='prefix' && isset($matrixRules[$accountCode]))$candidate=(new \App\Services\ResultadoClassificationService())->effectiveCode($accountCode,(string)($matrixRules[$accountCode]['clasificacion_indicador']??''));
            if (!fi_mapping_matches($candidate, (string)$mapping['rule'], (string)$mapping['mode'])) {
                continue;
            }
            $signSum += (int)$mapping['sign'];
            if ((string)$mapping['mode'] === 'exact') {
                $hasExactMatch = true;
            } else {
                $hasPrefixMatch = true;
            }
        }
        if ($signSum === 0) {
            continue;
        }

        // Regla operativa actual: tomar el total contable por prefijo tal como viene en la fuente.
        // No excluir cuentas padre por presencia de hijas, para mantener conciliacion con el estado.

        $effectiveSign = $signSum > 0 ? 1 : -1;
        $total += $effectiveSign * (float)$value;
    }
    return round($total, 2);
}

function fi_sum_prefix_in_source(array $sourceByCode, string $prefix): float
{
    $rule = fi_sanitize_code($prefix);
    if ($rule === '') {
        return 0.0;
    }
    $total = 0.0;
    foreach ($sourceByCode as $rawCode => $value) {
        $code = fi_sanitize_code((string)$rawCode);
        if ($code === '' || !str_starts_with($code, $rule)) {
            continue;
        }
        $total += (float)$value;
    }
    return round($total, 2);
}

function fi_normalize_income_profile(string $profile): string
{
    return strtolower(trim($profile)) === 'gerencial' ? 'gerencial' : 'niif';
}

function fi_apply_income_profile(array &$componentsByCode, array &$mappingsByComponent, string $incomeProfile): void
{
    $profile = fi_normalize_income_profile($incomeProfile);
    $operCode = 'C_INGRESOS_OPERATIVOS';
    if (!isset($componentsByCode[$operCode])) {
        return;
    }

    $operId = (int)($componentsByCode[$operCode]['id'] ?? 0);
    if ($operId <= 0) {
        return;
    }

    $componentsByCode[$operCode]['seccion'] = 'resultado';
    $componentsByCode[$operCode]['origen_tipo'] = 'cuentas';
    $componentsByCode[$operCode]['formula_text'] = null;
    if ($profile === 'gerencial') {
        $componentsByCode[$operCode]['nombre'] = 'Ingresos operativos core (gerencial)';
    } else {
        $componentsByCode[$operCode]['nombre'] = 'Ingresos operativos (NIIF)';
    }

    if ($profile === 'gerencial') {
        $mappingsByComponent[$operId] = [
            [
                'id' => 0,
                'componente_id' => $operId,
                'fuente' => 'resultado',
                'cuenta_codigo' => '41550505',
                'match_mode' => 'exact',
                'signo' => 1,
                'orden_vis' => 10,
            ],
            [
                'id' => 0,
                'componente_id' => $operId,
                'fuente' => 'resultado',
                'cuenta_codigo' => '41559501',
                'match_mode' => 'exact',
                'signo' => 1,
                'orden_vis' => 20,
            ],
        ];
    } else {
        $mappingsByComponent[$operId] = [
            [
                'id' => 0,
                'componente_id' => $operId,
                'fuente' => 'resultado',
                'cuenta_codigo' => '41',
                'match_mode' => 'prefix',
                'signo' => 1,
                'orden_vis' => 10,
            ],
        ];
    }

    // Siempre deriva no operacionales con diferencia: totales - operacionales.
    $noOperCode = 'C_INGRESOS_NO_OPERACIONALES';
    if (!isset($componentsByCode[$noOperCode])) {
        $maxId = 0;
        foreach ($componentsByCode as $componentRow) {
            $id = (int)($componentRow['id'] ?? 0);
            if ($id > $maxId) {
                $maxId = $id;
            }
        }
        $newId = $maxId + 100000;
        $componentsByCode[$noOperCode] = [
            'id' => $newId,
            'codigo' => $noOperCode,
            'nombre' => 'Ingresos no operacionales',
            'seccion' => 'resultado',
            'origen_tipo' => 'formula',
            'formula_text' => 'C_INGRESOS_TOTALES - C_INGRESOS_OPERATIVOS',
            'unidad_medida' => 'COP',
            'descripcion' => 'Derivado de ingresos totales menos operacionales.',
            'orden_vis' => 9998,
            'activo' => 1,
        ];
        $mappingsByComponent[$newId] = [];
        return;
    }

    $noOperId = (int)($componentsByCode[$noOperCode]['id'] ?? 0);
    $componentsByCode[$noOperCode]['seccion'] = 'resultado';
    $componentsByCode[$noOperCode]['origen_tipo'] = 'formula';
    $componentsByCode[$noOperCode]['formula_text'] = 'C_INGRESOS_TOTALES - C_INGRESOS_OPERATIVOS';
    if ($noOperId > 0) {
        $mappingsByComponent[$noOperId] = [];
    }
}

function fi_tokenize_formula(string $formula): array
{
    $formula = strtoupper(trim($formula));
    $tokens = [];
    $len = strlen($formula);
    $i = 0;
    while ($i < $len) {
        $ch = $formula[$i];
        if (ctype_space($ch)) {
            $i++;
            continue;
        }
        if (str_contains('+-*/()', $ch)) {
            $tokens[] = ['type' => $ch, 'value' => $ch];
            $i++;
            continue;
        }
        if (ctype_digit($ch) || $ch === '.') {
            $start = $i++;
            $dotSeen = $ch === '.';
            while ($i < $len) {
                $peek = $formula[$i];
                if ($peek === '.' && !$dotSeen) {
                    $dotSeen = true;
                    $i++;
                    continue;
                }
                if (!ctype_digit($peek)) {
                    break;
                }
                $i++;
            }
            $tokens[] = ['type' => 'NUM', 'value' => substr($formula, $start, $i - $start)];
            continue;
        }
        if (ctype_alpha($ch) || $ch === '_') {
            $start = $i++;
            while ($i < $len && (ctype_alnum($formula[$i]) || $formula[$i] === '_')) {
                $i++;
            }
            $tokens[] = ['type' => 'ID', 'value' => substr($formula, $start, $i - $start)];
            continue;
        }
        return [['type' => 'INVALID', 'value' => $ch]];
    }
    return $tokens;
}

function fi_parse_formula_expr(array $tokens, int &$idx, callable $resolver, string &$error): ?float
{
    $value = fi_parse_formula_term($tokens, $idx, $resolver, $error);
    while ($error === '' && isset($tokens[$idx]) && in_array($tokens[$idx]['type'], ['+', '-'], true)) {
        $op = $tokens[$idx]['type'];
        $idx++;
        $rhs = fi_parse_formula_term($tokens, $idx, $resolver, $error);
        if ($rhs === null || $value === null) {
            return null;
        }
        $value = $op === '+' ? $value + $rhs : $value - $rhs;
    }
    return $value;
}

function fi_parse_formula_term(array $tokens, int &$idx, callable $resolver, string &$error): ?float
{
    $value = fi_parse_formula_factor($tokens, $idx, $resolver, $error);
    while ($error === '' && isset($tokens[$idx]) && in_array($tokens[$idx]['type'], ['*', '/'], true)) {
        $op = $tokens[$idx]['type'];
        $idx++;
        $rhs = fi_parse_formula_factor($tokens, $idx, $resolver, $error);
        if ($rhs === null || $value === null) {
            return null;
        }
        if ($op === '*') {
            $value *= $rhs;
        } else {
            if (abs($rhs) < 0.0000001) {
                $error = 'Division por cero.';
                return null;
            }
            $value /= $rhs;
        }
    }
    return $value;
}

function fi_parse_formula_factor(array $tokens, int &$idx, callable $resolver, string &$error): ?float
{
    if (!isset($tokens[$idx])) {
        $error = 'Formula incompleta.';
        return null;
    }
    $token = $tokens[$idx];
    if ($token['type'] === '+') {
        $idx++;
        return fi_parse_formula_factor($tokens, $idx, $resolver, $error);
    }
    if ($token['type'] === '-') {
        $idx++;
        $value = fi_parse_formula_factor($tokens, $idx, $resolver, $error);
        return $value !== null ? -$value : null;
    }
    if ($token['type'] === 'NUM') {
        $idx++;
        return (float)$token['value'];
    }
    if ($token['type'] === 'ID') {
        $idx++;
        $value = $resolver((string)$token['value']);
        if ($value === null) {
            $error = 'Referencia sin valor.';
            return null;
        }
        return (float)$value;
    }
    if ($token['type'] === '(') {
        $idx++;
        $value = fi_parse_formula_expr($tokens, $idx, $resolver, $error);
        if ($error !== '') {
            return null;
        }
        if (!isset($tokens[$idx]) || $tokens[$idx]['type'] !== ')') {
            $error = 'Falta parentesis de cierre.';
            return null;
        }
        $idx++;
        return $value;
    }
    $error = 'Token invalido.';
    return null;
}

function fi_evaluate_formula(string $formula, callable $resolver): array
{
    $tokens = fi_tokenize_formula($formula);
    if (count($tokens) === 0) {
        return ['value' => null, 'error' => 'Formula vacia.'];
    }
    if (($tokens[0]['type'] ?? '') === 'INVALID') {
        return ['value' => null, 'error' => 'La formula contiene caracteres no validos.'];
    }
    $idx = 0;
    $error = '';
    $value = fi_parse_formula_expr($tokens, $idx, $resolver, $error);
    if ($error !== '' || $idx !== count($tokens)) {
        return ['value' => null, 'error' => $error !== '' ? $error : 'Formula invalida.'];
    }
    return ['value' => round((float)$value, 6), 'error' => ''];
}

function fi_result_source_has_prefix(array $sourceByCode, string $prefix): bool
{
    $rule = fi_sanitize_code($prefix);
    if ($rule === '') {
        return false;
    }
    foreach ($sourceByCode as $rawCode => $value) {
        $code = fi_sanitize_code((string)$rawCode);
        if ($code === '' || !str_starts_with($code, $rule)) {
            continue;
        }
        if (abs((float)$value) > 0.000001) {
            return true;
        }
    }
    return false;
}

function fi_apply_model_without_class6(array &$componentsByCode, array &$mappingsByComponent, array &$indicatorsByCode, array $resultAnnualSource): bool
{
    $hasClass6 = fi_result_source_has_prefix($resultAnnualSource, '6');
    $hasClass51 = fi_result_source_has_prefix($resultAnnualSource, '51');
    if ($hasClass6 || !$hasClass51) {
        return false;
    }

    // Modelo operacional sin clase 6:
    // Utilidad bruta = (41+42) - 51
    // Utilidad neta antes de impuestos = Utilidad bruta - 53
    // Utilidad neta despues de impuestos = utilidad neta antes de impuestos - impuesto (54*, fallback 59*)
    // EBITDA = EBIT + 5160
    // (sin persistir cambios en BD; solo runtime del motor)

    $gastosOpCode = 'C_GASTOS_OPERATIVOS';
    if (isset($componentsByCode[$gastosOpCode])) {
        $compId = (int)($componentsByCode[$gastosOpCode]['id'] ?? 0);
        $componentsByCode[$gastosOpCode]['seccion'] = 'resultado';
        $componentsByCode[$gastosOpCode]['origen_tipo'] = 'cuentas';
        $componentsByCode[$gastosOpCode]['formula_text'] = null;
        $componentsByCode[$gastosOpCode]['descripcion'] = 'Modelo sin clase 6: gastos operativos por prefijo 51.';
        if ($compId > 0) {
            $mappingsByComponent[$compId] = [
                [
                    'id' => 0,
                    'componente_id' => $compId,
                    'fuente' => 'resultado',
                    'cuenta_codigo' => '51',
                    'match_mode' => 'prefix',
                    'signo' => 1,
                    'orden_vis' => 10,
                ],
            ];
        }
    }

    $costosCode = 'C_COSTOS_OPERACIONALES';
    if (isset($componentsByCode[$costosCode])) {
        $compId = (int)($componentsByCode[$costosCode]['id'] ?? 0);
        $componentsByCode[$costosCode]['seccion'] = 'resultado';
        $componentsByCode[$costosCode]['origen_tipo'] = 'formula';
        $componentsByCode[$costosCode]['formula_text'] = 'C_GASTOS_OPERATIVOS';
        $componentsByCode[$costosCode]['descripcion'] = 'Modelo sin clase 6: se deriva de C_GASTOS_OPERATIVOS (51).';
        if ($compId > 0) {
            $mappingsByComponent[$compId] = [];
        }
    }

    $utilBrutaCode = 'C_UTILIDAD_BRUTA';
    if (isset($componentsByCode[$utilBrutaCode])) {
        $componentsByCode[$utilBrutaCode]['origen_tipo'] = 'formula';
        $componentsByCode[$utilBrutaCode]['formula_text'] = 'C_INGRESOS_TOTALES - C_GASTOS_OPERATIVOS';
        $componentsByCode[$utilBrutaCode]['descripcion'] = 'Modelo sin clase 6: utilidad bruta = (41+42) - 51.';
    }

    $utilOperCode = 'C_UTILIDAD_OPERACIONAL';
    if (isset($componentsByCode[$utilOperCode])) {
        $componentsByCode[$utilOperCode]['origen_tipo'] = 'formula';
        $componentsByCode[$utilOperCode]['formula_text'] = 'C_UTILIDAD_BRUTA';
        $componentsByCode[$utilOperCode]['descripcion'] = 'Modelo sin clase 6: utilidad operacional equivalente a utilidad bruta.';
    }

    $ebitCode = 'C_EBIT';
    if (isset($componentsByCode[$ebitCode])) {
        $componentsByCode[$ebitCode]['origen_tipo'] = 'formula';
        $componentsByCode[$ebitCode]['formula_text'] = 'C_UTILIDAD_OPERACIONAL';
    }

    $gananciaNetaCode = 'C_GANANCIA_NETA';
    if (isset($componentsByCode[$gananciaNetaCode])) {
        $componentsByCode[$gananciaNetaCode]['origen_tipo'] = 'formula';
        $componentsByCode[$gananciaNetaCode]['formula_text'] = 'C_UTILIDAD_BRUTA - C_GASTOS_FINANCIEROS';
        $componentsByCode[$gananciaNetaCode]['descripcion'] = 'Modelo sin clase 6: utilidad neta antes de impuestos = utilidad bruta - gastos financieros (53).';
    }

    $taxPrefix = fi_result_source_has_prefix($resultAnnualSource, '54')
        ? '54'
        : (fi_result_source_has_prefix($resultAnnualSource, '59') ? '59' : '54');

    $impuestoCode = 'C_IMPUESTO_GANANCIAS';
    if (!isset($componentsByCode[$impuestoCode])) {
        $maxId = 0;
        foreach ($componentsByCode as $componentRow) {
            $id = (int)($componentRow['id'] ?? 0);
            if ($id > $maxId) {
                $maxId = $id;
            }
        }
        $newId = $maxId + 100001;
        $componentsByCode[$impuestoCode] = [
            'id' => $newId,
            'codigo' => $impuestoCode,
            'nombre' => 'Impuesto a las ganancias',
            'seccion' => 'resultado',
            'origen_tipo' => 'cuentas',
            'formula_text' => null,
            'unidad_medida' => 'COP',
            'descripcion' => 'Impuesto pagado: prefijo ' . $taxPrefix . '* (runtime sin clase 6).',
            'orden_vis' => 9996,
            'activo' => 1,
        ];
        $mappingsByComponent[$newId] = [
            [
                'id' => 0,
                'componente_id' => $newId,
                'fuente' => 'resultado',
                'cuenta_codigo' => $taxPrefix,
                'match_mode' => 'prefix',
                'signo' => 1,
                'orden_vis' => 10,
            ],
        ];
    } else {
        $taxId = (int)($componentsByCode[$impuestoCode]['id'] ?? 0);
        $componentsByCode[$impuestoCode]['seccion'] = 'resultado';
        $componentsByCode[$impuestoCode]['origen_tipo'] = 'cuentas';
        $componentsByCode[$impuestoCode]['formula_text'] = null;
        $componentsByCode[$impuestoCode]['descripcion'] = 'Impuesto pagado: prefijo ' . $taxPrefix . '* (runtime sin clase 6).';
        if ($taxId > 0) {
            $mappingsByComponent[$taxId] = [
                [
                    'id' => 0,
                    'componente_id' => $taxId,
                    'fuente' => 'resultado',
                    'cuenta_codigo' => $taxPrefix,
                    'match_mode' => 'prefix',
                    'signo' => 1,
                    'orden_vis' => 10,
                ],
            ];
        }
    }

    $utilNetaCode = 'C_UTILIDAD_NETA';
    if (isset($componentsByCode[$utilNetaCode])) {
        $componentsByCode[$utilNetaCode]['origen_tipo'] = 'formula';
        $componentsByCode[$utilNetaCode]['formula_text'] = 'C_GANANCIA_NETA - C_IMPUESTO_GANANCIAS';
        $componentsByCode[$utilNetaCode]['descripcion'] = 'Modelo sin clase 6: utilidad neta despues de impuestos.';
    }

    $patchIndicatorFormula = static function (string $code, string $formula) use (&$indicatorsByCode): void {
        if (!isset($indicatorsByCode[$code]) || !is_array($indicatorsByCode[$code])) {
            return;
        }
        $indicatorsByCode[$code]['formula_text'] = $formula;
    };

    $patchIndicatorFormula('MARGEN_BRUTO', '(C_UTILIDAD_BRUTA / C_INGRESOS_TOTALES) * 100');
    $patchIndicatorFormula('MARGEN_OPERACIONAL', '(C_UTILIDAD_OPERACIONAL / C_INGRESOS_TOTALES) * 100');
    $patchIndicatorFormula('MARGEN_EBITDA', '(C_EBITDA / C_INGRESOS_TOTALES) * 100');
    $patchIndicatorFormula('MARGEN_UTILIDAD_NETA', '(C_UTILIDAD_NETA / C_INGRESOS_TOTALES) * 100');
    $patchIndicatorFormula('MARGEN_NETO', '(C_UTILIDAD_NETA / C_INGRESOS_TOTALES) * 100');
    // Dias de proveedores: criterio operativo de 360 dias.
    $patchIndicatorFormula('DIAS_PROVEEDORES', '(360 * CUENTAS_POR_PAGAR) / COSTOS_OPERACIONALES');
    // Evita doble conteo cuando COSTOS_OPERACIONALES es alias (C_COSTOS + C_GASTOS)
    // y en modelo sin clase 6 ya se equipara C_COSTOS a C_GASTOS.
    $patchIndicatorFormula('COSTOS_OPERACIONALES', 'C_GASTOS_OPERATIVOS');

    return true;
}


function fi_normalize_indicator_formula(array $indicator): string
{
    $formula = trim((string)($indicator['formula_text'] ?? ''));
    if ($formula === '') {
        return '';
    }

    $unit = strtolower(trim((string)($indicator['unidad_medida'] ?? '')));
    $isPercent = $unit === '%' || str_contains($unit, 'porcentaje') || str_contains($unit, 'pct');
    if (!$isPercent) {
        return $formula;
    }

    $formulaUpper = strtoupper($formula);
    $alreadyPercent = str_contains($formulaUpper, '*100')
        || str_contains($formulaUpper, '* 100')
        || str_contains($formulaUpper, '*100.0')
        || str_contains($formulaUpper, '* 100.0');
    if ($alreadyPercent) {
        return $formula;
    }

    // Si el indicador es porcentaje y la formula es una razon, convertirlo a escala 0-100.
    if (str_contains($formulaUpper, '/')) {
        return '((' . $formula . ') * 100)';
    }

    return $formula;
}

function fi_apply_global_indicator_overrides(array &$indicatorsByCode): void
{
    $patch = static function (string $code, string $formula) use (&$indicatorsByCode): void {
        $target = strtoupper(trim($code));
        if ($target === '') {
            return;
        }
        foreach ($indicatorsByCode as $key => $row) {
            if (!is_array($row)) {
                continue;
            }
            $rowCode = strtoupper(trim((string)($row['codigo'] ?? $key)));
            if ($rowCode !== $target) {
                continue;
            }
            $indicatorsByCode[$key]['formula_text'] = $formula;
        }
    };

    // Regla operativa solicitada:
    // Dias de proveedores = 360 * cuentas por pagar / costos operacionales base operativa.
    $patch('DIAS_PROVEEDORES', '(360 * CUENTAS_POR_PAGAR) / C_GASTOS_OPERATIVOS');

    // Evita doble conteo en alias de costos cuando C_COSTOS y C_GASTOS representan la misma base.
    $patch('COSTOS_OPERACIONALES', 'C_GASTOS_OPERATIVOS');
}

function fi_apply_global_component_overrides(array &$componentsByCode, array &$mappingsByComponent): void
{
    foreach ($componentsByCode as $key => $row) {
        if (!is_array($row)) {
            continue;
        }
        $code = strtoupper(trim((string)($row['codigo'] ?? $key)));
        if ($code !== 'C_COSTOS_OPERACIONALES' && $code !== 'COSTOS_OPERACIONALES') {
            continue;
        }
        $componentsByCode[$key]['origen_tipo'] = 'formula';
        $componentsByCode[$key]['formula_text'] = 'C_GASTOS_OPERATIVOS';
        $componentsByCode[$key]['descripcion'] = 'Override global: costos operacionales alineados a base operativa (C_GASTOS_OPERATIVOS).';
        $componentId = (int)($componentsByCode[$key]['id'] ?? 0);
        if ($componentId > 0) {
            $mappingsByComponent[$componentId] = [];
        }
    }
}

function fi_component_annual_value(string $code, array $components, array $mappings, array $sources, array &$memo, array &$stack): ?float
{
    if (array_key_exists($code, $memo)) {
        return $memo[$code];
    }
    if (isset($stack[$code]) || !isset($components[$code])) {
        return null;
    }
    $component = $components[$code];
    if ((int)($component['activo'] ?? 1) !== 1) {
        $memo[$code] = null;
        return null;
    }
    if(isset($sources['matrix'])){
        $seed=(new \App\Services\BalanceMatrixService())->componentSeeds($sources['balance']??[],$sources['matrix'],[$code=>$component]);
        if(array_key_exists($code,$seed))return $memo[$code]=$seed[$code];
    }
    $stack[$code] = true;
    $formula = trim((string)($component['formula_text'] ?? ''));
    $origin = (string)($component['origen_tipo'] ?? 'cuentas');
    if ($origin === 'formula' || $formula !== '') {
        $calc = fi_evaluate_formula($formula, static function (string $ref) use (&$components, &$mappings, &$sources, &$memo, &$stack): ?float {
            return fi_component_annual_value($ref, $components, $mappings, $sources, $memo, $stack);
        });
        $value = $calc['value'];
    } else {
        $sourceKey = ((string)($component['seccion'] ?? 'resultado')) === 'balance' ? 'balance' : 'resultado';
        $componentMappings = array_values(array_filter($mappings[(int)$component['id']] ?? [], static function (array $row) use ($sourceKey): bool {
            return ((string)($row['fuente'] ?? 'resultado')) === $sourceKey;
        }));
        $value = fi_compute_mapped_value($componentMappings, $sources[$sourceKey] ?? [], $sources['matrix']??[]);
    }
    unset($stack[$code]);
    $memo[$code] = $value !== null ? round((float)$value, 2) : null;
    return $memo[$code];
}

function fi_component_monthly_value(string $code, int $month, array $components, array $mappings, array $monthlySource, array &$memo, array &$stack): ?float
{
    $memoKey = $code . '@' . $month;
    if (array_key_exists($memoKey, $memo)) {
        return $memo[$memoKey];
    }
    if (isset($stack[$memoKey]) || !isset($components[$code])) {
        return null;
    }
    $component = $components[$code];
    if ((int)($component['activo'] ?? 1) !== 1) {
        $memo[$memoKey] = null;
        return null;
    }
    if(isset($monthlySource['__matrix']) && !empty($monthlySource[$month])){
        $seed=(new \App\Services\BalanceMatrixService())->componentSeeds($monthlySource[$month],$monthlySource['__matrix'],[$code=>$component]);
        if(array_key_exists($code,$seed))return $memo[$memoKey]=$seed[$code];
    }
    $stack[$memoKey] = true;
    $formula = trim((string)($component['formula_text'] ?? ''));
    $origin = (string)($component['origen_tipo'] ?? 'cuentas');
    if ($origin === 'formula' || $formula !== '') {
        $calc = fi_evaluate_formula($formula, static function (string $ref) use ($month, &$components, &$mappings, &$monthlySource, &$memo, &$stack): ?float {
            return fi_component_monthly_value($ref, $month, $components, $mappings, $monthlySource, $memo, $stack);
        });
        $value = $calc['value'];
    } else {
        if (((string)($component['seccion'] ?? 'resultado')) === 'balance') {
            $value = null;
        } else {
            $componentMappings = array_values(array_filter($mappings[(int)$component['id']] ?? [], static function (array $row): bool {
                return ((string)($row['fuente'] ?? 'resultado')) === 'resultado';
            }));
            $value = fi_compute_mapped_value($componentMappings, $monthlySource[$month] ?? [], $monthlySource['__matrix']??[]);
        }
    }
    unset($stack[$memoKey]);
    $memo[$memoKey] = $value !== null ? round((float)$value, 2) : null;
    return $memo[$memoKey];
}

function fi_build_indicator_dataset(mysqli $db, int $areaId, array $years, string $mode = 'resultado', ?array $indicatorCodes = null, string $incomeProfile = 'niif'): array
{
    $componentsByCode = fi_fetch_scoped_rows($db, 'finanzas_componentes', $areaId, 'orden_vis ASC, nombre ASC');
    $componentIds = array_map(static fn(array $row): int => (int)($row['id'] ?? 0), array_values($componentsByCode));
    $mappingsByComponent = fi_fetch_mappings_by_component($db, $componentIds);
    fi_apply_income_profile($componentsByCode, $mappingsByComponent, $incomeProfile);
    $indicatorsByCode = fi_fetch_scoped_rows($db, 'finanzas_indicadores_catalogo', $areaId, 'categoria ASC, orden_vis ASC, nombre ASC');

    if (is_array($indicatorCodes) && count($indicatorCodes) > 0) {
        $allowedCodes = [];
        foreach ($indicatorCodes as $indicatorCode) {
            $code = strtoupper(trim((string)$indicatorCode));
            if ($code !== '') {
                $allowedCodes[$code] = true;
            }
        }
        if (count($allowedCodes) > 0) {
            $indicatorsByCode = array_filter(
                $indicatorsByCode,
                static fn(array $row, string $code): bool => isset($allowedCodes[strtoupper(trim($code))]),
                ARRAY_FILTER_USE_BOTH
            );
        }
    }

    fi_apply_global_indicator_overrides($indicatorsByCode);
    fi_apply_global_component_overrides($componentsByCode, $mappingsByComponent);
    \App\Services\FinancialIndicatorBasisService::apply($componentsByCode, $mappingsByComponent, $indicatorsByCode,
        !is_array($indicatorCodes)||$indicatorCodes===[]||in_array('PESO_GASTOS_FINANCIEROS_PCT',$indicatorCodes,true));

    $normalizedYears = [];
    foreach ($years as $year) {
        $intYear = (int)$year;
        if ($intYear > 0) {
            $normalizedYears[$intYear] = true;
        }
    }

    $yearData = [];
    $runtimeModel = 'default';
    $matrixRules=(new \App\Repositories\AccountMatrixReadRepository($db))->rules($areaId,$incomeProfile);
    $matrixReader=new \App\Services\BalanceMatrixService();
    $actualSources=$mode==='presupuesto'||$normalizedYears===[]?[]:(new \App\Repositories\IndicatorPeriodSourceRepository($db))->read($areaId,min(array_keys($normalizedYears)),max(array_keys($normalizedYears)),$incomeProfile);
    foreach (array_keys($normalizedYears) as $year) {
        $resultSource = fi_fetch_result_source($db, $areaId, $year, $mode);
        $balanceMonthlySource = fi_fetch_balance_monthly_source($db, $areaId, $year);
        if($mode!=='presupuesto'){
            $resultSource=['monthly'=>[],'annual'=>[]];$balanceMonthlySource=[];
            foreach($actualSources[$year]??[]as$month=>$accounts)foreach($accounts as$code=>$account){
                if(in_array(substr((string)$code,0,1),['1','2','3'],true))$balanceMonthlySource[$month][$code]=$account['value'];
                else $resultSource['monthly'][$month][$code]=$account['value'];
            }
        }else foreach($resultSource['monthly']as&$values)$values=array_filter($values,static fn($code)=>in_array(substr((string)$code,0,1),['4','5','6','7'],true),ARRAY_FILTER_USE_KEY);unset($values);
        $resultSource['annual']=[];
        foreach($resultSource['monthly'] as &$values){$values=$matrixReader->detailValues($values,$matrixRules,$incomeProfile);foreach($values as$account=>$amount)$resultSource['annual'][$account]=($resultSource['annual'][$account]??0)+$amount;}unset($values);
        foreach($balanceMonthlySource as &$values)$values=$matrixReader->detailValues($values,$matrixRules,$incomeProfile);unset($values);
        $combinedMonthlySource = ['__matrix'=>$matrixRules];
        for ($month = 1; $month <= 12; $month++) {
            $resultMonth = isset($resultSource['monthly'][$month]) && is_array($resultSource['monthly'][$month])
                ? (array)$resultSource['monthly'][$month]
                : [];
            $balanceMonth = isset($balanceMonthlySource[$month]) && is_array($balanceMonthlySource[$month])
                ? (array)$balanceMonthlySource[$month]
                : [];
            $merged = $resultMonth;
            foreach ($balanceMonth as $code => $value) {
                $safeCode = fi_sanitize_code((string)$code);
                if ($safeCode === '') {
                    continue;
                }
                $merged[$safeCode] = ($merged[$safeCode] ?? 0.0) + (float)$value;
            }
            $combinedMonthlySource[$month] = $merged;
        }
        $resultMonthsLoaded = count((array)($resultSource['monthly'] ?? []));
        $resultMissingMonths = [];
        for ($m = 1; $m <= 12; $m++) {
            if (!array_key_exists($m, (array)($resultSource['monthly'] ?? []))) {
                $resultMissingMonths[] = $m;
            }
        }
        if (fi_apply_model_without_class6($componentsByCode, $mappingsByComponent, $indicatorsByCode, $resultSource['annual'])) {
            $runtimeModel = 'without_class6';
        }
        $balanceSource = $matrixReader->detailValues(fi_fetch_balance_source($db, $year, $areaId),$matrixRules,$incomeProfile);
        $sources = ['resultado' => $resultSource['annual'], 'balance' => $balanceSource, 'matrix'=>$matrixRules];

        $componentAnnual = [];
        $componentMonthly = [];
        foreach ($componentsByCode as $code => $row) {
            $memo = [];
            $stack = [];
            $componentAnnual[$code] = fi_component_annual_value($code, $componentsByCode, $mappingsByComponent, $sources, $memo, $stack);
            for ($month = 1; $month <= 12; $month++) {
                $memoMonth = [];
                $stackMonth = [];
                $componentMonthly[$code][$month] = fi_component_monthly_value(
                    $code,
                    $month,
                    $componentsByCode,
                    $mappingsByComponent,
                    $combinedMonthlySource,
                    $memoMonth,
                    $stackMonth
                );
            }
        }

        // Criterio anual 12M para cartera:
        // C_CARTERA_CLIENTES se toma como promedio de saldos mensuales del prefijo 13.
        $carteraMonthly13 = [];foreach($balanceMonthlySource as$matrixMonth=>$matrixValues)if($matrixValues!==[])$carteraMonthly13[$matrixMonth]=fi_sum_prefix_in_source($matrixValues,'13');
        $carteraMonthsLoaded = count($carteraMonthly13);
        $carteraMissingMonths = [];
        for ($m = 1; $m <= 12; $m++) {
            if (!array_key_exists($m, $carteraMonthly13)) {
                $carteraMissingMonths[] = $m;
            }
        }
        if ($carteraMonthsLoaded > 0) {
            $carteraAvg12 = round(array_sum($carteraMonthly13) / $carteraMonthsLoaded, 2);
            if (array_key_exists('C_CARTERA_CLIENTES', $componentAnnual)) {
                $componentAnnual['C_CARTERA_CLIENTES'] = $carteraAvg12;
            }
            if (array_key_exists('CUENTAS_POR_COBRAR', $componentAnnual)) {
                $componentAnnual['CUENTAS_POR_COBRAR'] = $carteraAvg12;
            }
        }

        // Regla NIIF: utilidad neta para indicadores se cierra sobre base acumulada anual
        // (resultado del anio) y no sobre lectura mensual aislada.
        if (fi_normalize_income_profile($incomeProfile) === 'niif') {
            $ingresosOperacionales = fi_sum_prefix_in_source($resultSource['annual'], '41');
            $ingresosNoOperacionales = fi_sum_prefix_in_source($resultSource['annual'], '42');
            $ingresosTotalesNiif = round($ingresosOperacionales + $ingresosNoOperacionales, 2);
            $gastosClase51Niif = fi_sum_prefix_in_source($resultSource['annual'], '51');
            $depreciacion5160Niif = fi_sum_prefix_in_source($resultSource['annual'], '5160');
            $gastosOperativosNiif = round($gastosClase51Niif - $depreciacion5160Niif, 2);
            // Definicion contable solicitada:
            // EBIT = (41+42) - 51
            // EBITDA = EBIT + 5160
            $utilidadBrutaNiif = round($ingresosTotalesNiif - $gastosClase51Niif, 2);
            $utilidadOperacionalNiif = $utilidadBrutaNiif;
            $ebitdaNiif = round($utilidadOperacionalNiif + $depreciacion5160Niif, 2);
            $gastosFinancierosNiif = fi_sum_prefix_in_source($resultSource['annual'], '53');
            $impuestoNiif54 = fi_sum_prefix_in_source($resultSource['annual'], '54');
            $impuestoNiif59 = fi_sum_prefix_in_source($resultSource['annual'], '59');
            $impuestoNiif = abs($impuestoNiif54) > 0.000001 ? $impuestoNiif54 : $impuestoNiif59;
            // C_UTILIDAD_OPERACIONAL ya viene como EBIT (41 + 42 - 51),
            // por lo tanto NO se debe volver a sumar 42 aqui.
            $utilidadAntesImpuestosNiif = round($utilidadOperacionalNiif - $gastosFinancierosNiif, 2);
            $utilidadNetaNiif = round($utilidadAntesImpuestosNiif - $impuestoNiif, 2);

            if (array_key_exists('C_INGRESOS_TOTALES', $componentAnnual)) {
                $componentAnnual['C_INGRESOS_TOTALES'] = $ingresosTotalesNiif;
            }
            if (array_key_exists('C_GASTOS_OPERATIVOS', $componentAnnual)) {
                $componentAnnual['C_GASTOS_OPERATIVOS'] = $gastosOperativosNiif;
            }
            if (array_key_exists('C_UTILIDAD_BRUTA', $componentAnnual)) {
                $componentAnnual['C_UTILIDAD_BRUTA'] = $utilidadBrutaNiif;
            }
            if (array_key_exists('C_UTILIDAD_OPERACIONAL', $componentAnnual)) {
                $componentAnnual['C_UTILIDAD_OPERACIONAL'] = $utilidadOperacionalNiif;
            }
            if (array_key_exists('C_EBIT', $componentAnnual)) {
                $componentAnnual['C_EBIT'] = $utilidadOperacionalNiif;
            }
            if (array_key_exists('C_EBITDA', $componentAnnual)) {
                $componentAnnual['C_EBITDA'] = $ebitdaNiif;
            }
            if (array_key_exists('C_GANANCIA_NETA', $componentAnnual)) {
                $componentAnnual['C_GANANCIA_NETA'] = $utilidadAntesImpuestosNiif;
            }
            if (array_key_exists('C_IMPUESTO_GANANCIAS', $componentAnnual)) {
                $componentAnnual['C_IMPUESTO_GANANCIAS'] = $impuestoNiif;
            }
            if (array_key_exists('C_UTILIDAD_NETA', $componentAnnual)) {
                $componentAnnual['C_UTILIDAD_NETA'] = $utilidadNetaNiif;
            }
        }

        $indicatorAnnual = [];
        $indicatorMonthly = [];
        $indicatorErrors = [];
        foreach ($indicatorsByCode as $code => $indicator) {
            if ((int)($indicator['activo'] ?? 1) !== 1) {
                continue;
            }
            $indicatorFormula = fi_normalize_indicator_formula((array)$indicator);
            $memo = [];
            $stack = [];
            $annualCalc = fi_evaluate_formula($indicatorFormula, static function (string $ref) use (&$componentsByCode, &$mappingsByComponent, &$sources, &$memo, &$stack): ?float {
                return fi_component_annual_value($ref, $componentsByCode, $mappingsByComponent, $sources, $memo, $stack);
            });
            $indicatorAnnual[$code] = $annualCalc['value'];
            if($code==='PESO_GASTOS_FINANCIEROS_PCT'&&($memo['C_INGRESOS_TOTALES']??0)<=0){
                $indicatorAnnual[$code]=null;$annualCalc['error']='Requiere ingresos totales positivos.';
            }
            $indicatorErrors[$code]['annual'] = (string)($annualCalc['error'] ?? '');
            if (
                in_array(strtoupper(trim((string)$code)), ['DIAS_CARTERA', 'ROTACION_CARTERA_DIAS'], true)
                && $carteraMonthsLoaded < 12
            ) {
                $monthNames = [
                    1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun',
                    7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
                ];
                $missingLabels = [];
                foreach ($carteraMissingMonths as $missMonth) {
                    $missingLabels[] = $monthNames[$missMonth] ?? ('Mes ' . $missMonth);
                }
                $missingText = implode(', ', $missingLabels);
                $indicatorErrors[$code]['annual'] = 'Cartera promedio 12M incompleta: meses cargados '
                    . $carteraMonthsLoaded . '/12'
                    . ($missingText !== '' ? ' | faltan: ' . $missingText : '');
            }

            if (in_array(strtoupper(trim((string)$code)), ['ROE', 'RETORNO_PATRIMONIO'], true) && $resultMonthsLoaded < 12) {
                $monthNames = [
                    1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun',
                    7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
                ];
                $missingLabels = [];
                foreach ($resultMissingMonths as $missMonth) {
                    $missingLabels[] = $monthNames[$missMonth] ?? ('Mes ' . $missMonth);
                }
                $missingText = implode(', ', $missingLabels);
                $indicatorErrors[$code]['annual'] = 'Piloto ROE (flujo/stock): utilidad neta con cobertura '
                    . $resultMonthsLoaded . '/12. Comparar ROE del corte contra base anual 2025 puede distorsionar la lectura'
                    . ($missingText !== '' ? ' | faltan: ' . $missingText : '')
                    . '. Recomendado: ventana movil 12M antes de semaforizar.';
            }

            for ($month = 1; $month <= 12; $month++) {
                $memoMonth = [];
                $stackMonth = [];
                $monthlyCalc = fi_evaluate_formula($indicatorFormula, static function (string $ref) use ($month, &$componentsByCode, &$mappingsByComponent, &$combinedMonthlySource, &$memoMonth, &$stackMonth): ?float {
                    return fi_component_monthly_value($ref, $month, $componentsByCode, $mappingsByComponent, $combinedMonthlySource, $memoMonth, $stackMonth);
                });
                $indicatorMonthly[$code][$month] = $monthlyCalc['value'];
                if($code==='PESO_GASTOS_FINANCIEROS_PCT'&&($memoMonth['C_INGRESOS_TOTALES@'.$month]??0)<=0){
                    $indicatorMonthly[$code][$month]=null;$monthlyCalc['error']='Requiere ingresos totales positivos.';
                }
                $indicatorErrors[$code]['monthly'][$month] = (string)($monthlyCalc['error'] ?? '');
            }
        }

        $yearData[$year] = [
            'component_annual' => $componentAnnual,
            'component_monthly' => $componentMonthly,
            'indicator_annual' => $indicatorAnnual,
            'indicator_monthly' => $indicatorMonthly,
            'indicator_errors' => $indicatorErrors,
            'sources_annual' => [
                'resultado' => $resultSource['annual'],
                'balance' => $balanceSource,
            ],
            'sources_monthly' => [
                'resultado' => (array)($resultSource['monthly'] ?? []),
                'balance' => $balanceMonthlySource,
                'combinada' => $combinedMonthlySource,
            ],
        ];
    }

    return [
        'components' => $componentsByCode,
        'mappings' => $mappingsByComponent,
        'indicators' => $indicatorsByCode,
        'years' => $yearData,
        'income_profile' => fi_normalize_income_profile($incomeProfile),
        'runtime_model' => $runtimeModel,
    ];
}

function fi_extract_formula_identifiers(string $formula): array
{
    preg_match_all('/[A-Z_][A-Z0-9_]*/', strtoupper($formula), $matches);
    return array_values(array_unique($matches[0] ?? []));
}
