<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require __DIR__ . '/includes/db.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function qv(string $key): string
{
    return trim((string)($_GET[$key] ?? ''));
}

function pv(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

function parseFloatLoose(string $value): ?float
{
    $value = trim($value);
    if ($value === '') return null;
    $value = str_replace(["\xc2\xa0", ' '], '', $value);
    $value = preg_replace('/[^0-9,\.\-]/', '', $value) ?? '';
    if ($value === '' || $value === '-' || $value === ',' || $value === '.') return null;
    $lastComma = strrpos($value, ',');
    $lastDot = strrpos($value, '.');
    if ($lastComma !== false && $lastDot !== false) {
        if ($lastComma > $lastDot) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } else {
            $value = str_replace(',', '', $value);
        }
    } elseif ($lastComma !== false) {
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);
    } else {
        $parts = explode('.', $value);
        if (count($parts) > 2) {
            $dec = array_pop($parts);
            $value = implode('', $parts) . '.' . $dec;
        }
    }
    return is_numeric($value) ? (float)$value : null;
}

function tableExists(mysqli $db, string $tableName): bool
{
    $tableName = trim($tableName);
    if ($tableName === '') return false;
    $safe = $db->real_escape_string($tableName);
    $rs = $db->query("SHOW TABLES LIKE '{$safe}'");
    if (!$rs) return false;
    $ok = $rs->num_rows > 0;
    $rs->close();
    return $ok;
}

function buildUrlDash(string $path, array $params = []): string
{
    $clean = [];
    foreach ($params as $k => $v) {
        if ($v === null || $v === '') continue;
        $clean[(string)$k] = (string)$v;
    }
    $qs = http_build_query($clean);
    return $path . ($qs !== '' ? ('?' . $qs) : '');
}

function ensureShortStayTables(mysqli $db): void
{
    try {
        $db->query(
            "CREATE TABLE IF NOT EXISTS macro_estancias_cortas_plantilla (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                area_id INT UNSIGNED NOT NULL,
                segmento_nombre VARCHAR(120) NOT NULL,
                barrio VARCHAR(120) NOT NULL DEFAULT '',
                estrato TINYINT UNSIGNED NOT NULL DEFAULT 0,
                tipo_inmueble VARCHAR(60) NOT NULL DEFAULT 'Apartamento',
                habitaciones TINYINT UNSIGNED NOT NULL DEFAULT 0,
                temporada ENUM('alta','media','baja') NOT NULL DEFAULT 'media',
                tarifa_neta_noche DECIMAL(14,2) NOT NULL DEFAULT 0,
                ocupacion_esperada_pct DECIMAL(6,2) NOT NULL DEFAULT 0,
                costo_fijo_mensual DECIMAL(14,2) NOT NULL DEFAULT 0,
                costo_variable_pct DECIMAL(6,2) NOT NULL DEFAULT 0,
                comision_plataforma_pct DECIMAL(6,2) NOT NULL DEFAULT 0,
                noches_mes_base TINYINT UNSIGNED NOT NULL DEFAULT 30,
                orden_vis INT NOT NULL DEFAULT 100,
                notas VARCHAR(255) NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY idx_macro_stay_area (area_id, activo, orden_vis),
                CONSTRAINT fk_macro_stay_area_nn FOREIGN KEY (area_id) REFERENCES areas(id) ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=InnoDB"
        );
    } catch (Throwable $e) {
        // Shared hosting fallback.
    }

    try {
        $db->query(
            "CREATE TABLE IF NOT EXISTS macro_estancias_cortas_politica (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                area_id INT UNSIGNED NOT NULL,
                margen_entrar_min_pct DECIMAL(6,2) NOT NULL DEFAULT 20.00,
                margen_piloto_min_pct DECIMAL(6,2) NOT NULL DEFAULT 8.00,
                equilibrio_entrar_max_pct DECIMAL(6,2) NOT NULL DEFAULT 60.00,
                equilibrio_piloto_max_pct DECIMAL(6,2) NOT NULL DEFAULT 75.00,
                buffer_entrar_min_pp DECIMAL(6,2) NOT NULL DEFAULT 8.00,
                buffer_piloto_min_pp DECIMAL(6,2) NOT NULL DEFAULT 8.00,
                stress_tarifa_drop_pct DECIMAL(6,2) NOT NULL DEFAULT 10.00,
                stress_ocupacion_drop_pp DECIMAL(6,2) NOT NULL DEFAULT 10.00,
                stress_margen_min_pct DECIMAL(6,2) NOT NULL DEFAULT 0.00,
                notas VARCHAR(255) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_macro_stay_policy_area (area_id),
                CONSTRAINT fk_macro_stay_policy_area_nn FOREIGN KEY (area_id) REFERENCES areas(id) ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=InnoDB"
        );
    } catch (Throwable $e) {
        // Shared hosting fallback.
    }
}

function shortStayPolicyDefaults(): array
{
    return [
        'margen_entrar_min_pct' => 20.0,
        'margen_piloto_min_pct' => 8.0,
        'equilibrio_entrar_max_pct' => 60.0,
        'equilibrio_piloto_max_pct' => 75.0,
        'buffer_entrar_min_pp' => 8.0,
        'buffer_piloto_min_pp' => 8.0,
        'stress_tarifa_drop_pct' => 10.0,
        'stress_ocupacion_drop_pp' => 10.0,
        'stress_margen_min_pct' => 0.0,
        'notas' => '',
    ];
}

function shortStayPolicyProfiles(): array
{
    return [
        'conservador' => [
            'label' => 'Conservador',
            'description' => 'Maximiza proteccion de caja y resistencia en temporada baja.',
            'recommended' => false,
            'policy' => [
                'margen_entrar_min_pct' => 25.0,
                'margen_piloto_min_pct' => 12.0,
                'equilibrio_entrar_max_pct' => 55.0,
                'equilibrio_piloto_max_pct' => 70.0,
                'buffer_entrar_min_pp' => 12.0,
                'buffer_piloto_min_pp' => 12.0,
                'stress_tarifa_drop_pct' => 15.0,
                'stress_ocupacion_drop_pp' => 12.0,
                'stress_margen_min_pct' => 5.0,
                'notas' => 'Perfil conservador preconfigurado.',
            ],
        ],
        'moderado' => [
            'label' => 'Moderado',
            'description' => 'Balancea retorno y riesgo para arranque de linea de negocio.',
            'recommended' => true,
            'policy' => [
                'margen_entrar_min_pct' => 20.0,
                'margen_piloto_min_pct' => 8.0,
                'equilibrio_entrar_max_pct' => 60.0,
                'equilibrio_piloto_max_pct' => 75.0,
                'buffer_entrar_min_pp' => 8.0,
                'buffer_piloto_min_pp' => 8.0,
                'stress_tarifa_drop_pct' => 10.0,
                'stress_ocupacion_drop_pp' => 10.0,
                'stress_margen_min_pct' => 0.0,
                'notas' => 'Perfil moderado preconfigurado.',
            ],
        ],
        'agresivo' => [
            'label' => 'Agresivo',
            'description' => 'Prioriza crecimiento y acepta mayor volatilidad operativa.',
            'recommended' => false,
            'policy' => [
                'margen_entrar_min_pct' => 15.0,
                'margen_piloto_min_pct' => 5.0,
                'equilibrio_entrar_max_pct' => 68.0,
                'equilibrio_piloto_max_pct' => 80.0,
                'buffer_entrar_min_pp' => 5.0,
                'buffer_piloto_min_pp' => 5.0,
                'stress_tarifa_drop_pct' => 8.0,
                'stress_ocupacion_drop_pp' => 8.0,
                'stress_margen_min_pct' => -3.0,
                'notas' => 'Perfil agresivo preconfigurado.',
            ],
        ],
    ];
}

function normalizeShortStayPolicy(array $raw): array
{
    $d = shortStayPolicyDefaults();
    $margenEntrar = max(0.0, min(100.0, (float)($raw['margen_entrar_min_pct'] ?? $d['margen_entrar_min_pct'])));
    $margenPiloto = max(0.0, min(100.0, (float)($raw['margen_piloto_min_pct'] ?? $d['margen_piloto_min_pct'])));
    if ($margenPiloto > $margenEntrar) $margenPiloto = $margenEntrar;

    $equilibrioEntrar = max(0.0, min(100.0, (float)($raw['equilibrio_entrar_max_pct'] ?? $d['equilibrio_entrar_max_pct'])));
    $equilibrioPiloto = max(0.0, min(100.0, (float)($raw['equilibrio_piloto_max_pct'] ?? $d['equilibrio_piloto_max_pct'])));
    if ($equilibrioPiloto < $equilibrioEntrar) $equilibrioPiloto = $equilibrioEntrar;

    $bufferEntrar = max(-100.0, min(100.0, (float)($raw['buffer_entrar_min_pp'] ?? $d['buffer_entrar_min_pp'])));
    $bufferPiloto = max(-100.0, min(100.0, (float)($raw['buffer_piloto_min_pp'] ?? $d['buffer_piloto_min_pp'])));
    if ($bufferPiloto > $bufferEntrar) $bufferPiloto = $bufferEntrar;

    $stressTarifaDrop = max(0.0, min(90.0, (float)($raw['stress_tarifa_drop_pct'] ?? $d['stress_tarifa_drop_pct'])));
    $stressOccDrop = max(0.0, min(100.0, (float)($raw['stress_ocupacion_drop_pp'] ?? $d['stress_ocupacion_drop_pp'])));
    $stressMargenMin = max(-100.0, min(100.0, (float)($raw['stress_margen_min_pct'] ?? $d['stress_margen_min_pct'])));
    $notas = trim((string)($raw['notas'] ?? ''));

    return [
        'margen_entrar_min_pct' => $margenEntrar,
        'margen_piloto_min_pct' => $margenPiloto,
        'equilibrio_entrar_max_pct' => $equilibrioEntrar,
        'equilibrio_piloto_max_pct' => $equilibrioPiloto,
        'buffer_entrar_min_pp' => $bufferEntrar,
        'buffer_piloto_min_pp' => $bufferPiloto,
        'stress_tarifa_drop_pct' => $stressTarifaDrop,
        'stress_ocupacion_drop_pp' => $stressOccDrop,
        'stress_margen_min_pct' => $stressMargenMin,
        'notas' => $notas,
    ];
}

function policyMatchesProfile(array $policy, array $profile): bool
{
    $policy = normalizeShortStayPolicy($policy);
    $profile = normalizeShortStayPolicy($profile);
    $keys = [
        'margen_entrar_min_pct',
        'margen_piloto_min_pct',
        'equilibrio_entrar_max_pct',
        'equilibrio_piloto_max_pct',
        'buffer_entrar_min_pp',
        'buffer_piloto_min_pp',
        'stress_tarifa_drop_pct',
        'stress_ocupacion_drop_pp',
        'stress_margen_min_pct',
    ];
    foreach ($keys as $key) {
        if (abs((float)$policy[$key] - (float)$profile[$key]) > 0.0001) return false;
    }
    return true;
}

function fetchShortStayPolicy(mysqli $db, int $areaId): array
{
    $defaults = shortStayPolicyDefaults();
    if ($areaId <= 0 || !tableExists($db, 'macro_estancias_cortas_politica')) {
        return $defaults;
    }
    $st = $db->prepare('SELECT * FROM macro_estancias_cortas_politica WHERE area_id=? LIMIT 1');
    if (!$st) return $defaults;
    $st->bind_param('i', $areaId);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $st->close();
    if (!is_array($row)) return $defaults;
    return normalizeShortStayPolicy($row);
}

function saveShortStayPolicy(mysqli $db, int $areaId, array $policy): void
{
    $policy = normalizeShortStayPolicy($policy);
    $st = $db->prepare(
        'INSERT INTO macro_estancias_cortas_politica
         (area_id,margen_entrar_min_pct,margen_piloto_min_pct,equilibrio_entrar_max_pct,equilibrio_piloto_max_pct,buffer_entrar_min_pp,buffer_piloto_min_pp,stress_tarifa_drop_pct,stress_ocupacion_drop_pp,stress_margen_min_pct,notas)
         VALUES (?,?,?,?,?,?,?,?,?,?,?)
         ON DUPLICATE KEY UPDATE
           margen_entrar_min_pct=VALUES(margen_entrar_min_pct),
           margen_piloto_min_pct=VALUES(margen_piloto_min_pct),
           equilibrio_entrar_max_pct=VALUES(equilibrio_entrar_max_pct),
           equilibrio_piloto_max_pct=VALUES(equilibrio_piloto_max_pct),
           buffer_entrar_min_pp=VALUES(buffer_entrar_min_pp),
           buffer_piloto_min_pp=VALUES(buffer_piloto_min_pp),
           stress_tarifa_drop_pct=VALUES(stress_tarifa_drop_pct),
           stress_ocupacion_drop_pp=VALUES(stress_ocupacion_drop_pp),
           stress_margen_min_pct=VALUES(stress_margen_min_pct),
           notas=VALUES(notas)'
    );
    if (!$st) throw new RuntimeException('No se pudo preparar la actualizacion de politica.');
    $st->bind_param(
        'iddddddddds',
        $areaId,
        $policy['margen_entrar_min_pct'],
        $policy['margen_piloto_min_pct'],
        $policy['equilibrio_entrar_max_pct'],
        $policy['equilibrio_piloto_max_pct'],
        $policy['buffer_entrar_min_pp'],
        $policy['buffer_piloto_min_pp'],
        $policy['stress_tarifa_drop_pct'],
        $policy['stress_ocupacion_drop_pp'],
        $policy['stress_margen_min_pct'],
        $policy['notas']
    );
    $st->execute();
    $st->close();
}

function shortStayTemplateMetrics(array $row, array $policy): array
{
    $policy = normalizeShortStayPolicy($policy);
    $tarifaNetaNoche = max(0.0, (float)($row['tarifa_neta_noche'] ?? 0.0));
    $ocupacionPct = max(0.0, min(100.0, (float)($row['ocupacion_esperada_pct'] ?? 0.0)));
    $costoFijoMensual = max(0.0, (float)($row['costo_fijo_mensual'] ?? 0.0));
    $costoVariablePct = max(0.0, min(100.0, (float)($row['costo_variable_pct'] ?? 0.0)));
    $comisionPct = max(0.0, min(100.0, (float)($row['comision_plataforma_pct'] ?? 0.0)));
    $nochesMes = max(1, min(31, (int)($row['noches_mes_base'] ?? 30)));

    $ocupadas = ($ocupacionPct / 100.0) * $nochesMes;
    $ingresoBruto = $tarifaNetaNoche * $ocupadas;
    $variableTotalPct = min(100.0, $costoVariablePct + $comisionPct);
    $costoVariable = $ingresoBruto * ($variableTotalPct / 100.0);
    $costoTotal = $costoFijoMensual + $costoVariable;
    $margenNeto = $ingresoBruto - $costoTotal;
    $margenNetoPct = $ingresoBruto > 0.000001 ? (($margenNeto / $ingresoBruto) * 100.0) : null;

    $contribucionNetaNoche = $tarifaNetaNoche * (1.0 - ($variableTotalPct / 100.0));
    $ocupacionEquilibrioPct = null;
    if ($contribucionNetaNoche > 0.000001 && $nochesMes > 0) {
        $ocupacionEquilibrioPct = ($costoFijoMensual / ($contribucionNetaNoche * $nochesMes)) * 100.0;
    }
    $bufferVsEquilibrio = $ocupacionEquilibrioPct !== null ? ($ocupacionPct - $ocupacionEquilibrioPct) : null;
    $nochesEquilibrio = $ocupacionEquilibrioPct !== null ? (($ocupacionEquilibrioPct / 100.0) * $nochesMes) : null;

    $stressTarifaNoche = $tarifaNetaNoche * (1.0 - ($policy['stress_tarifa_drop_pct'] / 100.0));
    if (!is_finite($stressTarifaNoche) || $stressTarifaNoche < 0.0) $stressTarifaNoche = 0.0;
    $stressOcupacionPct = max(0.0, $ocupacionPct - $policy['stress_ocupacion_drop_pp']);
    $stressNochesOcupadas = ($stressOcupacionPct / 100.0) * $nochesMes;
    $stressIngresoBruto = $stressTarifaNoche * $stressNochesOcupadas;
    $stressCostoVariable = $stressIngresoBruto * ($variableTotalPct / 100.0);
    $stressMargenNeto = $stressIngresoBruto - $costoFijoMensual - $stressCostoVariable;
    $stressMargenNetoPct = $stressIngresoBruto > 0.000001 ? (($stressMargenNeto / $stressIngresoBruto) * 100.0) : null;

    $decision = 'No entrar';
    $decisionTone = 'danger';
    $decisionRule = 'No cumple umbrales de politica de riesgo.';
    if (
        $margenNetoPct !== null
        && $ocupacionEquilibrioPct !== null
        && $bufferVsEquilibrio !== null
        && $stressMargenNetoPct !== null
        && $margenNeto > 0.0
    ) {
        $passStress = $stressMargenNetoPct >= $policy['stress_margen_min_pct'];
        $passEnter = $margenNetoPct >= $policy['margen_entrar_min_pct']
            && $ocupacionEquilibrioPct <= $policy['equilibrio_entrar_max_pct']
            && $bufferVsEquilibrio >= $policy['buffer_entrar_min_pp']
            && $passStress;
        $passPilot = $margenNetoPct >= $policy['margen_piloto_min_pct']
            && $ocupacionEquilibrioPct <= $policy['equilibrio_piloto_max_pct']
            && $bufferVsEquilibrio >= $policy['buffer_piloto_min_pp']
            && $passStress;

        if ($passEnter) {
            $decision = 'Entrar';
            $decisionTone = 'success';
            $decisionRule = 'Cumple umbrales de margen, equilibrio, buffer y estres.';
        } elseif ($passPilot) {
            $decision = 'Piloto';
            $decisionTone = 'warning';
            $decisionRule = 'Cumple umbral minimo para piloto y validacion operativa.';
        } else {
            $failReasons = [];
            if ($margenNetoPct < $policy['margen_piloto_min_pct']) $failReasons[] = 'margen neto bajo';
            if ($ocupacionEquilibrioPct > $policy['equilibrio_piloto_max_pct']) $failReasons[] = 'equilibrio exigente';
            if ($bufferVsEquilibrio < $policy['buffer_piloto_min_pp']) $failReasons[] = 'buffer comercial corto';
            if (!$passStress) $failReasons[] = 'estres no resistente';
            if (count($failReasons) > 0) {
                $decisionRule = 'No cumple: ' . implode(', ', $failReasons) . '.';
            }
        }
    }

    return [
        'noches_ocupadas' => $ocupadas,
        'ingreso_bruto_mensual' => $ingresoBruto,
        'costo_variable_mensual' => $costoVariable,
        'costo_total_mensual' => $costoTotal,
        'margen_neto_mensual' => $margenNeto,
        'margen_neto_pct' => $margenNetoPct,
        'ocupacion_equilibrio_pct' => $ocupacionEquilibrioPct,
        'noches_equilibrio' => $nochesEquilibrio,
        'buffer_vs_equilibrio_pp' => $bufferVsEquilibrio,
        'stress_ingreso_bruto_mensual' => $stressIngresoBruto,
        'stress_margen_neto_mensual' => $stressMargenNeto,
        'stress_margen_neto_pct' => $stressMargenNetoPct,
        'stress_ocupacion_pct' => $stressOcupacionPct,
        'decision' => $decision,
        'decision_tone' => $decisionTone,
        'decision_rule' => $decisionRule,
        'variable_total_pct' => $variableTotalPct,
    ];
}

function fetchShortStayTemplateRows(mysqli $db, int $areaId, array $policy): array
{
    if (!tableExists($db, 'macro_estancias_cortas_plantilla')) return [];
    $st = $db->prepare(
        'SELECT * FROM macro_estancias_cortas_plantilla
         WHERE area_id=? AND activo=1
         ORDER BY orden_vis ASC, id DESC
         LIMIT 500'
    );
    if (!$st) return [];
    $st->bind_param('i', $areaId);
    $st->execute();
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
    foreach ($rows as &$row) {
        $row['_metrics'] = shortStayTemplateMetrics($row, $policy);
    }
    unset($row);
    return $rows;
}

function summarizeShortStayRows(array $rows): array
{
    $summary = [
        'count' => 0,
        'enter' => 0,
        'pilot' => 0,
        'no' => 0,
        'avg_margin_pct' => null,
        'avg_break_even_pct' => null,
        'avg_buffer_pp' => null,
        'avg_stress_margin_pct' => null,
        'avg_break_even_days' => null,
    ];
    $sumMarginPct = 0.0;
    $sumBreakEven = 0.0;
    $sumBuffer = 0.0;
    $sumStressMargin = 0.0;
    $sumBreakEvenDays = 0.0;
    $nMargin = 0;
    $nBreakEven = 0;
    $nBuffer = 0;
    $nStress = 0;
    $nBreakEvenDays = 0;

    foreach ($rows as $row) {
        $m = (array)($row['_metrics'] ?? []);
        $summary['count']++;
        $d = (string)($m['decision'] ?? '');
        if ($d === 'Entrar') $summary['enter']++;
        elseif ($d === 'Piloto') $summary['pilot']++;
        else $summary['no']++;
        $mPct = isset($m['margen_neto_pct']) ? (float)$m['margen_neto_pct'] : null;
        if ($mPct !== null && is_finite($mPct)) {
            $sumMarginPct += $mPct;
            $nMargin++;
        }
        $be = isset($m['ocupacion_equilibrio_pct']) ? (float)$m['ocupacion_equilibrio_pct'] : null;
        if ($be !== null && is_finite($be)) {
            $sumBreakEven += $be;
            $nBreakEven++;
        }
        $bf = isset($m['buffer_vs_equilibrio_pp']) ? (float)$m['buffer_vs_equilibrio_pp'] : null;
        if ($bf !== null && is_finite($bf)) {
            $sumBuffer += $bf;
            $nBuffer++;
        }
        $sm = isset($m['stress_margen_neto_pct']) ? (float)$m['stress_margen_neto_pct'] : null;
        if ($sm !== null && is_finite($sm)) {
            $sumStressMargin += $sm;
            $nStress++;
        }
        $beDays = isset($m['noches_equilibrio']) ? (float)$m['noches_equilibrio'] : null;
        if ($beDays !== null && is_finite($beDays)) {
            $sumBreakEvenDays += $beDays;
            $nBreakEvenDays++;
        }
    }

    if ($nMargin > 0) $summary['avg_margin_pct'] = $sumMarginPct / $nMargin;
    if ($nBreakEven > 0) $summary['avg_break_even_pct'] = $sumBreakEven / $nBreakEven;
    if ($nBuffer > 0) $summary['avg_buffer_pp'] = $sumBuffer / $nBuffer;
    if ($nStress > 0) $summary['avg_stress_margin_pct'] = $sumStressMargin / $nStress;
    if ($nBreakEvenDays > 0) $summary['avg_break_even_days'] = $sumBreakEvenDays / $nBreakEvenDays;
    return $summary;
}

ensureShortStayTables($mysqli);

$areas = $mysqli->query('SELECT id,nombre FROM areas ORDER BY nombre')->fetch_all(MYSQLI_ASSOC);
$areasById = [];
foreach ($areas as $a) {
    $areasById[(int)$a['id']] = (string)$a['nombre'];
}

if (qv('unlock_area') === '1') unset($_SESSION['locked_area_id']);
$requestedAreaId = (int)(pv('area_id') !== '' ? pv('area_id') : (qv('area_id') !== '' ? qv('area_id') : 0));
$lockAreaRequested = qv('lock_area') === '1' || pv('lock_area') === '1';
if ($lockAreaRequested && $requestedAreaId > 0 && isset($areasById[$requestedAreaId])) {
    $_SESSION['locked_area_id'] = $requestedAreaId;
}
$lockedAreaId = (int)($_SESSION['locked_area_id'] ?? 0);
$isAreaLocked = $lockedAreaId > 0 && isset($areasById[$lockedAreaId]);

$defaultAreaId = 0;
if ($isAreaLocked) $defaultAreaId = $lockedAreaId;
elseif (isset($areasById[2])) $defaultAreaId = 2;
elseif (count($areas) > 0) $defaultAreaId = (int)$areas[0]['id'];

$areaId = $requestedAreaId > 0 ? $requestedAreaId : $defaultAreaId;
if ($isAreaLocked) $areaId = $lockedAreaId;
if ($areaId <= 0 || !isset($areasById[$areaId])) {
    http_response_code(400);
    exit('No hay area valida para gestionar nuevos negocios.');
}
if ($isAreaLocked) {
    $areas = array_values(array_filter(
        $areas,
        static fn(array $row): bool => (int)($row['id'] ?? 0) === $lockedAreaId
    ));
}
$areaName = (string)$areasById[$areaId];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = pv('action');
        if ($action === 'apply_policy_profile') {
            $profiles = shortStayPolicyProfiles();
            $profileKey = strtolower(pv('policy_profile_key'));
            if (!isset($profiles[$profileKey])) {
                throw new RuntimeException('Perfil de politica invalido.');
            }
            $profile = (array)($profiles[$profileKey]['policy'] ?? []);
            $profile['notas'] = (string)($profile['notas'] ?? '');
            saveShortStayPolicy($mysqli, $areaId, $profile);
            $_SESSION['nuevos_negocios_flash'] = [
                'type' => 'success',
                'text' => 'Perfil ' . (string)$profiles[$profileKey]['label'] . ' aplicado.',
            ];
        } elseif ($action === 'save_shortstay_policy') {
            $policy = normalizeShortStayPolicy([
                'margen_entrar_min_pct' => parseFloatLoose(pv('policy_margen_entrar_min_pct')),
                'margen_piloto_min_pct' => parseFloatLoose(pv('policy_margen_piloto_min_pct')),
                'equilibrio_entrar_max_pct' => parseFloatLoose(pv('policy_equilibrio_entrar_max_pct')),
                'equilibrio_piloto_max_pct' => parseFloatLoose(pv('policy_equilibrio_piloto_max_pct')),
                'buffer_entrar_min_pp' => parseFloatLoose(pv('policy_buffer_entrar_min_pp')),
                'buffer_piloto_min_pp' => parseFloatLoose(pv('policy_buffer_piloto_min_pp')),
                'stress_tarifa_drop_pct' => parseFloatLoose(pv('policy_stress_tarifa_drop_pct')),
                'stress_ocupacion_drop_pp' => parseFloatLoose(pv('policy_stress_ocupacion_drop_pp')),
                'stress_margen_min_pct' => parseFloatLoose(pv('policy_stress_margen_min_pct')),
                'notas' => pv('policy_notas'),
            ]);
            saveShortStayPolicy($mysqli, $areaId, $policy);
            $_SESSION['nuevos_negocios_flash'] = ['type' => 'success', 'text' => 'Politica de riesgo actualizada.'];
        } elseif ($action === 'save_shortstay_template') {
            $rowId = (int)pv('stay_row_id');
            $segmento = trim(pv('stay_segmento_nombre'));
            $barrio = trim(pv('stay_barrio'));
            $estrato = (int)pv('stay_estrato');
            $tipo = trim(pv('stay_tipo_inmueble'));
            $habitaciones = (int)pv('stay_habitaciones');
            $temporada = strtolower(trim(pv('stay_temporada')));
            $tarifaNeta = parseFloatLoose(pv('stay_tarifa_neta_noche'));
            $ocupacionEsperada = parseFloatLoose(pv('stay_ocupacion_esperada_pct'));
            $costoFijo = parseFloatLoose(pv('stay_costo_fijo_mensual'));
            $costoVariablePct = parseFloatLoose(pv('stay_costo_variable_pct'));
            $comisionPct = parseFloatLoose(pv('stay_comision_plataforma_pct'));
            $nochesMesBase = (int)pv('stay_noches_mes_base');
            $ordenVisStay = (int)pv('stay_orden_vis');
            $notasStay = trim(pv('stay_notas'));
            $activoStay = pv('stay_activo') === '0' ? 0 : 1;

            if ($segmento === '') throw new RuntimeException('Define un nombre de segmento para guardar el escenario.');
            if ($tipo === '') $tipo = 'Apartamento';
            if (!in_array($temporada, ['alta', 'media', 'baja'], true)) $temporada = 'media';
            if ($estrato < 0 || $estrato > 6) $estrato = 0;
            if ($habitaciones < 0 || $habitaciones > 20) $habitaciones = 0;
            if ($tarifaNeta === null || $tarifaNeta < 0.0) throw new RuntimeException('Tarifa neta por noche invalida.');
            if ($ocupacionEsperada === null || $ocupacionEsperada < 0.0 || $ocupacionEsperada > 100.0) throw new RuntimeException('Ocupacion esperada invalida (0 a 100).');
            if ($costoFijo === null || $costoFijo < 0.0) throw new RuntimeException('Costo fijo mensual invalido.');
            if ($costoVariablePct === null || $costoVariablePct < 0.0 || $costoVariablePct > 100.0) throw new RuntimeException('Costo variable (%) invalido.');
            if ($comisionPct === null || $comisionPct < 0.0 || $comisionPct > 100.0) throw new RuntimeException('Comision de plataforma (%) invalida.');
            if ($nochesMesBase < 1 || $nochesMesBase > 31) $nochesMesBase = 30;
            if ($ordenVisStay <= 0) $ordenVisStay = 100;

            if ($rowId > 0) {
                $st = $mysqli->prepare(
                    'UPDATE macro_estancias_cortas_plantilla
                     SET segmento_nombre=?, barrio=?, estrato=?, tipo_inmueble=?, habitaciones=?, temporada=?, tarifa_neta_noche=?, ocupacion_esperada_pct=?, costo_fijo_mensual=?, costo_variable_pct=?, comision_plataforma_pct=?, noches_mes_base=?, orden_vis=?, notas=?, activo=?
                     WHERE id=? AND area_id=?'
                );
                $st->bind_param(
                    'ssisisdddddiisiii',
                    $segmento,
                    $barrio,
                    $estrato,
                    $tipo,
                    $habitaciones,
                    $temporada,
                    $tarifaNeta,
                    $ocupacionEsperada,
                    $costoFijo,
                    $costoVariablePct,
                    $comisionPct,
                    $nochesMesBase,
                    $ordenVisStay,
                    $notasStay,
                    $activoStay,
                    $rowId,
                    $areaId
                );
                $st->execute();
                $st->close();
                $_SESSION['nuevos_negocios_flash'] = ['type' => 'success', 'text' => 'Escenario actualizado.'];
            } else {
                $st = $mysqli->prepare(
                    'INSERT INTO macro_estancias_cortas_plantilla
                     (area_id,segmento_nombre,barrio,estrato,tipo_inmueble,habitaciones,temporada,tarifa_neta_noche,ocupacion_esperada_pct,costo_fijo_mensual,costo_variable_pct,comision_plataforma_pct,noches_mes_base,orden_vis,notas,activo)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
                );
                $st->bind_param(
                    'issisisdddddiisi',
                    $areaId,
                    $segmento,
                    $barrio,
                    $estrato,
                    $tipo,
                    $habitaciones,
                    $temporada,
                    $tarifaNeta,
                    $ocupacionEsperada,
                    $costoFijo,
                    $costoVariablePct,
                    $comisionPct,
                    $nochesMesBase,
                    $ordenVisStay,
                    $notasStay,
                    $activoStay
                );
                $st->execute();
                $st->close();
                $_SESSION['nuevos_negocios_flash'] = ['type' => 'success', 'text' => 'Escenario guardado.'];
            }
        } elseif ($action === 'delete_shortstay_template') {
            $rowId = (int)pv('stay_row_id');
            if ($rowId <= 0) throw new RuntimeException('Escenario invalido.');
            $st = $mysqli->prepare('DELETE FROM macro_estancias_cortas_plantilla WHERE id=? AND area_id=?');
            $st->bind_param('ii', $rowId, $areaId);
            $st->execute();
            $st->close();
            $_SESSION['nuevos_negocios_flash'] = ['type' => 'success', 'text' => 'Escenario eliminado.'];
        } else {
            throw new RuntimeException('Accion no soportada en este modulo.');
        }
    } catch (Throwable $e) {
        $_SESSION['nuevos_negocios_flash'] = ['type' => 'danger', 'text' => $e->getMessage()];
    }

    $redirectParams = ['area_id' => $areaId];
    if ($isAreaLocked) $redirectParams['lock_area'] = '1';
    if (qv('debug') === '1') $redirectParams['debug'] = '1';
    header('Location: ' . buildUrlDash('gestion_nuevos_negocios.php', $redirectParams));
    exit;
}

$flash = $_SESSION['nuevos_negocios_flash'] ?? null;
unset($_SESSION['nuevos_negocios_flash']);

$shortStayPolicy = fetchShortStayPolicy($mysqli, $areaId);
$shortStayRows = fetchShortStayTemplateRows($mysqli, $areaId, $shortStayPolicy);
$shortStaySummary = summarizeShortStayRows($shortStayRows);
$policyProfiles = shortStayPolicyProfiles();
$activeProfileKey = '';
foreach ($policyProfiles as $key => $config) {
    if (policyMatchesProfile($shortStayPolicy, (array)($config['policy'] ?? []))) {
        $activeProfileKey = (string)$key;
        break;
    }
}

$ctx = ['area_id' => $areaId];
if ($isAreaLocked) $ctx['lock_area'] = '1';
$urlDashboard = buildUrlDash('dashboard_gerencial.php', $ctx);
$urlMacro = buildUrlDash('macro_contexto.php', $ctx);
$urlInsumos = buildUrlDash('gestion_nuevos_negocios_insumos.php', $ctx);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gestion Nuevos Negocios - Analisis Economico</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root { --ink:#0f2342; --line:#d8e2f0; --bg:#eef3fa; --hero:#123e72; --hero2:#0f2f56; }
    body { background: radial-gradient(900px 400px at 0% -10%, #e6efff 0%, transparent 50%), var(--bg); color:var(--ink); }
    .wrap { max-width: 1320px; margin: 22px auto; padding: 0 14px; }
    .hero { background: linear-gradient(140deg, var(--hero), var(--hero2)); color:#eff6ff; border-radius: 18px; border:1px solid #215185; padding: 20px; box-shadow:0 14px 30px rgba(9,25,46,.18); }
    .hero p { margin: .15rem 0 0; color: #cfe0f5; }
    .panel { border:1px solid var(--line); border-radius:16px; background:#fff; padding:14px; box-shadow:0 8px 18px rgba(17,34,61,.07); }
    .small-note { font-size: .85rem; color:#5d708f; }
    .exec-kpi { border:1px solid var(--line); border-radius:12px; background:#f9fcff; padding:10px 12px; height: 100%; }
    .exec-kpi .t { font-size:.74rem; text-transform:uppercase; color:#617898; font-weight:700; }
    .exec-kpi .v { font-size:1.3rem; font-weight:800; line-height:1.15; }
    .profile-card { border:1px solid var(--line); border-radius:14px; background:#fff; padding:12px; height:100%; }
    .profile-card.active { border-color:#2d6cbe; box-shadow:0 0 0 2px rgba(45,108,190,.13); }
    .profile-card h6 { margin-bottom:6px; }
    .profile-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:2px 10px; font-size:.82rem; color:#425b7f; }
    .decision-badge { display:inline-block; border-radius:999px; padding:3px 9px; font-size:.74rem; font-weight:800; text-transform:uppercase; letter-spacing:.02em; }
    .decision-badge.success { background:#e8f7ee; color:#116e3a; border:1px solid #bfe8ce; }
    .decision-badge.warning { background:#fff7df; color:#7d5a00; border:1px solid #f0df9e; }
    .decision-badge.danger { background:#fff0f0; color:#9d2424; border:1px solid #f2c3c3; }
    .study-form-grid .form-label { font-size:.78rem; color:#5d708f; font-weight:700; margin-bottom:3px; }
    .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
    .table td, .table th { white-space: nowrap; }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="hero mb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
          <h1 class="h4 mb-1">Gestion Nuevos Negocios - Analisis Economico</h1>
          <p>Evaluacion de estancias cortas con criterio de margen neto. Area activa: <strong><?php echo h($areaName); ?></strong>.</p>
        </div>
        <div class="d-flex gap-2">
          <a class="btn btn-light btn-sm" href="<?php echo h($urlDashboard); ?>">Volver a dashboard</a>
          <a class="btn btn-outline-light btn-sm" href="<?php echo h($urlInsumos); ?>">Ir a insumos</a>
          <a class="btn btn-outline-light btn-sm" href="<?php echo h($urlMacro); ?>">Contexto macro</a>
        </div>
      </div>
      <div class="small-note mt-2 text-light">Regla ejecutiva: la vacancia sirve para contexto, pero la decision final se toma por margen neto, equilibrio, buffer y estres.</div>
    </div>

    <?php if (is_array($flash)): ?>
      <div class="alert alert-<?php echo h((string)($flash['type'] ?? 'info')); ?> py-2"><?php echo h((string)($flash['text'] ?? '')); ?></div>
    <?php endif; ?>

    <div class="panel mb-3">
      <form method="get" class="row g-2 align-items-end">
        <?php if ($isAreaLocked): ?>
          <input type="hidden" name="lock_area" value="1">
        <?php endif; ?>
        <div class="col-md-4">
          <label class="form-label">Area</label>
          <select class="form-select" name="area_id" <?php echo $isAreaLocked ? 'disabled' : ''; ?>>
            <?php foreach ($areas as $area): ?>
              <?php $aId = (int)($area['id'] ?? 0); ?>
              <option value="<?php echo $aId; ?>" <?php echo $aId === $areaId ? 'selected' : ''; ?>>
                <?php echo h((string)($area['nombre'] ?? '')); ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if ($isAreaLocked): ?>
            <div class="small-note mt-1">Area bloqueada por navegacion del dashboard.</div>
          <?php endif; ?>
        </div>
        <?php if (!$isAreaLocked): ?>
          <div class="col-md-2 d-grid">
            <button class="btn btn-outline-primary">Cambiar area</button>
          </div>
        <?php endif; ?>
      </form>
    </div>

    <div class="panel mb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h2 class="h6 mb-0">Perfiles preconfigurados de politica de riesgo</h2>
        <div class="small-note">Perfil activo: <strong><?php echo $activeProfileKey !== '' ? h((string)$policyProfiles[$activeProfileKey]['label']) : 'Personalizado'; ?></strong></div>
      </div>
      <div class="row g-2">
        <?php foreach ($policyProfiles as $profileKey => $profile): ?>
          <?php
            $profilePolicy = normalizeShortStayPolicy((array)($profile['policy'] ?? []));
            $isActive = $activeProfileKey === $profileKey;
          ?>
          <div class="col-lg-4">
            <div class="profile-card <?php echo $isActive ? 'active' : ''; ?>">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <h6 class="mb-1"><?php echo h((string)($profile['label'] ?? 'Perfil')); ?></h6>
                <?php if ((bool)($profile['recommended'] ?? false)): ?>
                  <span class="badge text-bg-primary">Recomendado</span>
                <?php elseif ($isActive): ?>
                  <span class="badge text-bg-secondary">Activo</span>
                <?php endif; ?>
              </div>
              <div class="small-note mb-2"><?php echo h((string)($profile['description'] ?? '')); ?></div>
              <div class="profile-grid mb-2">
                <div>Margen entrar: <strong><?php echo number_format((float)$profilePolicy['margen_entrar_min_pct'], 2, ',', '.'); ?>%</strong></div>
                <div>Margen piloto: <strong><?php echo number_format((float)$profilePolicy['margen_piloto_min_pct'], 2, ',', '.'); ?>%</strong></div>
                <div>Eq. entrar max: <strong><?php echo number_format((float)$profilePolicy['equilibrio_entrar_max_pct'], 2, ',', '.'); ?>%</strong></div>
                <div>Eq. piloto max: <strong><?php echo number_format((float)$profilePolicy['equilibrio_piloto_max_pct'], 2, ',', '.'); ?>%</strong></div>
                <div>Buffer entrar: <strong><?php echo number_format((float)$profilePolicy['buffer_entrar_min_pp'], 2, ',', '.'); ?>pp</strong></div>
                <div>Buffer piloto: <strong><?php echo number_format((float)$profilePolicy['buffer_piloto_min_pp'], 2, ',', '.'); ?>pp</strong></div>
                <div>Stress tarifa: <strong>-<?php echo number_format((float)$profilePolicy['stress_tarifa_drop_pct'], 2, ',', '.'); ?>%</strong></div>
                <div>Stress ocupacion: <strong>-<?php echo number_format((float)$profilePolicy['stress_ocupacion_drop_pp'], 2, ',', '.'); ?>pp</strong></div>
              </div>
              <form method="post" class="d-grid">
                <input type="hidden" name="action" value="apply_policy_profile">
                <input type="hidden" name="policy_profile_key" value="<?php echo h((string)$profileKey); ?>">
                <input type="hidden" name="area_id" value="<?php echo (int)$areaId; ?>">
                <?php if ($isAreaLocked): ?>
                  <input type="hidden" name="lock_area" value="1">
                <?php endif; ?>
                <button class="btn btn-outline-primary btn-sm">Aplicar perfil</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="panel mb-3" style="background:#f9fcff;">
      <h3 class="h6 mb-2">Politica de riesgo (editable por analista)</h3>
      <form method="post" class="row g-2 align-items-end study-form-grid">
        <input type="hidden" name="action" value="save_shortstay_policy">
        <input type="hidden" name="area_id" value="<?php echo (int)$areaId; ?>">
        <?php if ($isAreaLocked): ?>
          <input type="hidden" name="lock_area" value="1">
        <?php endif; ?>
        <div class="col-md-2"><label class="form-label">Margen entrar min (%)</label><input class="form-control" type="number" step="0.01" name="policy_margen_entrar_min_pct" value="<?php echo number_format((float)$shortStayPolicy['margen_entrar_min_pct'], 2, '.', ''); ?>"></div>
        <div class="col-md-2"><label class="form-label">Margen piloto min (%)</label><input class="form-control" type="number" step="0.01" name="policy_margen_piloto_min_pct" value="<?php echo number_format((float)$shortStayPolicy['margen_piloto_min_pct'], 2, '.', ''); ?>"></div>
        <div class="col-md-2"><label class="form-label">Equilibrio entrar max (%)</label><input class="form-control" type="number" step="0.01" name="policy_equilibrio_entrar_max_pct" value="<?php echo number_format((float)$shortStayPolicy['equilibrio_entrar_max_pct'], 2, '.', ''); ?>"></div>
        <div class="col-md-2"><label class="form-label">Equilibrio piloto max (%)</label><input class="form-control" type="number" step="0.01" name="policy_equilibrio_piloto_max_pct" value="<?php echo number_format((float)$shortStayPolicy['equilibrio_piloto_max_pct'], 2, '.', ''); ?>"></div>
        <div class="col-md-2"><label class="form-label">Buffer entrar min (pp)</label><input class="form-control" type="number" step="0.01" name="policy_buffer_entrar_min_pp" value="<?php echo number_format((float)$shortStayPolicy['buffer_entrar_min_pp'], 2, '.', ''); ?>"></div>
        <div class="col-md-2"><label class="form-label">Buffer piloto min (pp)</label><input class="form-control" type="number" step="0.01" name="policy_buffer_piloto_min_pp" value="<?php echo number_format((float)$shortStayPolicy['buffer_piloto_min_pp'], 2, '.', ''); ?>"></div>
        <div class="col-md-2"><label class="form-label">Stress tarifa (-%)</label><input class="form-control" type="number" step="0.01" name="policy_stress_tarifa_drop_pct" value="<?php echo number_format((float)$shortStayPolicy['stress_tarifa_drop_pct'], 2, '.', ''); ?>"></div>
        <div class="col-md-2"><label class="form-label">Stress ocupacion (-pp)</label><input class="form-control" type="number" step="0.01" name="policy_stress_ocupacion_drop_pp" value="<?php echo number_format((float)$shortStayPolicy['stress_ocupacion_drop_pp'], 2, '.', ''); ?>"></div>
        <div class="col-md-2"><label class="form-label">Margen stress min (%)</label><input class="form-control" type="number" step="0.01" name="policy_stress_margen_min_pct" value="<?php echo number_format((float)$shortStayPolicy['stress_margen_min_pct'], 2, '.', ''); ?>"></div>
        <div class="col-md-4"><label class="form-label">Notas de politica</label><input class="form-control" name="policy_notas" value="<?php echo h((string)($shortStayPolicy['notas'] ?? '')); ?>" placeholder="Ej: criterios para temporada baja."></div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Guardar politica</button></div>
      </form>
      <div class="small-note mt-2">
        Stress aplicado: <span class="mono">tarifa * (1 - stress_tarifa%)</span> y <span class="mono">ocupacion - stress_ocupacion_pp</span>.
        El semaforo exige que el margen en stress supere el minimo.
      </div>
    </div>

    <div class="row g-2 mb-3">
      <div class="col-md-2">
        <div class="exec-kpi">
          <div class="t">Escenarios</div>
          <div class="v"><?php echo (int)$shortStaySummary['count']; ?></div>
        </div>
      </div>
      <div class="col-md-2">
        <div class="exec-kpi">
          <div class="t">Entrar</div>
          <div class="v"><?php echo (int)$shortStaySummary['enter']; ?></div>
        </div>
      </div>
      <div class="col-md-2">
        <div class="exec-kpi">
          <div class="t">Piloto</div>
          <div class="v"><?php echo (int)$shortStaySummary['pilot']; ?></div>
        </div>
      </div>
      <div class="col-md-2">
        <div class="exec-kpi">
          <div class="t">No entrar</div>
          <div class="v"><?php echo (int)$shortStaySummary['no']; ?></div>
        </div>
      </div>
      <div class="col-md-2">
        <div class="exec-kpi">
          <div class="t">Margen neto prom.</div>
          <div class="v"><?php echo $shortStaySummary['avg_margin_pct'] !== null ? number_format((float)$shortStaySummary['avg_margin_pct'], 2, ',', '.') . '%' : 'N/D'; ?></div>
        </div>
      </div>
      <div class="col-md-2">
        <div class="exec-kpi">
          <div class="t">Eq. prom. (dias)</div>
          <div class="v"><?php echo $shortStaySummary['avg_break_even_days'] !== null ? number_format((float)$shortStaySummary['avg_break_even_days'], 2, ',', '.') : 'N/D'; ?></div>
        </div>
      </div>
    </div>

    <div class="panel mb-3">
      <h3 class="h6 mb-2">Plantilla de estudio por segmento</h3>
      <form method="post" id="stayTemplateForm" class="row g-2 study-form-grid align-items-end mb-3">
        <input type="hidden" name="action" value="save_shortstay_template">
        <input type="hidden" name="area_id" value="<?php echo (int)$areaId; ?>">
        <?php if ($isAreaLocked): ?>
          <input type="hidden" name="lock_area" value="1">
        <?php endif; ?>
        <input type="hidden" name="stay_row_id" id="stay_row_id" value="">
        <input type="hidden" name="stay_activo" id="stay_activo" value="1">
        <div class="col-md-3"><label class="form-label">Segmento</label><input class="form-control" name="stay_segmento_nombre" id="stay_segmento_nombre" placeholder="Ej: Apto 2H Bocagrande" required></div>
        <div class="col-md-2"><label class="form-label">Barrio/Zona</label><input class="form-control" name="stay_barrio" id="stay_barrio" placeholder="Bocagrande"></div>
        <div class="col-md-1"><label class="form-label">Estrato</label><input class="form-control" name="stay_estrato" id="stay_estrato" type="number" min="0" max="6" value="0"></div>
        <div class="col-md-2"><label class="form-label">Tipo inmueble</label><input class="form-control" name="stay_tipo_inmueble" id="stay_tipo_inmueble" value="Apartamento"></div>
        <div class="col-md-1"><label class="form-label">Habit.</label><input class="form-control" name="stay_habitaciones" id="stay_habitaciones" type="number" min="0" max="20" value="2"></div>
        <div class="col-md-1">
          <label class="form-label">Temporada</label>
          <select class="form-select" name="stay_temporada" id="stay_temporada">
            <option value="alta">Alta</option>
            <option value="media" selected>Media</option>
            <option value="baja">Baja</option>
          </select>
        </div>
        <div class="col-md-2"><label class="form-label">Orden</label><input class="form-control" name="stay_orden_vis" id="stay_orden_vis" type="number" min="1" value="100"></div>
        <div class="col-md-2"><label class="form-label">Tarifa neta/noche</label><input class="form-control" name="stay_tarifa_neta_noche" id="stay_tarifa_neta_noche" placeholder="250000" required></div>
        <div class="col-md-2"><label class="form-label">Ocupacion esperada (%)</label><input class="form-control" name="stay_ocupacion_esperada_pct" id="stay_ocupacion_esperada_pct" placeholder="55" required></div>
        <div class="col-md-2"><label class="form-label">Costo fijo mensual</label><input class="form-control" name="stay_costo_fijo_mensual" id="stay_costo_fijo_mensual" placeholder="1800000" required></div>
        <div class="col-md-2"><label class="form-label">Costo variable (%)</label><input class="form-control" name="stay_costo_variable_pct" id="stay_costo_variable_pct" placeholder="18" required></div>
        <div class="col-md-2"><label class="form-label">Comision plataforma (%)</label><input class="form-control" name="stay_comision_plataforma_pct" id="stay_comision_plataforma_pct" placeholder="15" required></div>
        <div class="col-md-2"><label class="form-label">Noches base/mes</label><input class="form-control" name="stay_noches_mes_base" id="stay_noches_mes_base" type="number" min="1" max="31" value="30"></div>
        <div class="col-md-8"><label class="form-label">Notas</label><input class="form-control" name="stay_notas" id="stay_notas" placeholder="Fuente de precio, supuestos de costos, observaciones."></div>
        <div class="col-md-4 d-flex gap-2">
          <button class="btn btn-primary flex-fill" id="stay_submit_btn">Guardar escenario</button>
          <button type="button" class="btn btn-outline-secondary" id="stay_reset_btn">Nuevo</button>
        </div>
      </form>
      <div class="small-note mb-2">
        Formulas:
        <span class="mono">Ingreso = Tarifa x (Ocupacion% x Noches)</span> |
        <span class="mono">Costo variable = Ingreso x (Costo variable% + Comision%)</span> |
        <span class="mono">Margen neto = Ingreso - Costo fijo - Costo variable</span> |
        <span class="mono">Ocupacion equilibrio = Costo fijo / (Tarifa neta x (1 - %variable total) x Noches)</span> |
        <span class="mono">Dias equilibrio = Ocupacion equilibrio x Noches / 100</span>.
      </div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead>
            <tr>
              <th>Segmento</th>
              <th>Ubicacion</th>
              <th>Perfil inmueble</th>
              <th class="text-end">Tarifa neta/noche</th>
              <th class="text-end">Ocupacion</th>
              <th class="text-end">Ingreso mes</th>
              <th class="text-end">Margen %</th>
              <th class="text-end">Eq. %</th>
              <th class="text-end">Eq. dias</th>
              <th class="text-end">Buffer (pp)</th>
              <th class="text-end">Margen stress %</th>
              <th>Decision</th>
              <th class="text-end">Accion</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($shortStayRows) === 0): ?>
              <tr><td colspan="13" class="text-muted">Sin escenarios cargados. Registra el primer segmento para iniciar el estudio.</td></tr>
            <?php endif; ?>
            <?php foreach ($shortStayRows as $row): ?>
              <?php $m = (array)($row['_metrics'] ?? []); ?>
              <tr>
                <td>
                  <div class="fw-semibold"><?php echo h((string)($row['segmento_nombre'] ?? '')); ?></div>
                  <?php if (trim((string)($row['notas'] ?? '')) !== ''): ?>
                    <div class="small text-muted"><?php echo h((string)$row['notas']); ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <?php echo h((string)($row['barrio'] ?? '')); ?>
                  <?php if ((int)($row['estrato'] ?? 0) > 0): ?>
                    <span class="small text-muted">| E<?php echo (int)$row['estrato']; ?></span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php echo h((string)($row['tipo_inmueble'] ?? '')); ?>
                  <?php if ((int)($row['habitaciones'] ?? 0) > 0): ?>
                    <span class="small text-muted">| <?php echo (int)$row['habitaciones']; ?>H</span>
                  <?php endif; ?>
                  <span class="small text-muted">| <?php echo h(ucfirst((string)($row['temporada'] ?? 'media'))); ?></span>
                </td>
                <td class="text-end"><?php echo number_format((float)($row['tarifa_neta_noche'] ?? 0.0), 0, ',', '.'); ?></td>
                <td class="text-end"><?php echo number_format((float)($row['ocupacion_esperada_pct'] ?? 0.0), 2, ',', '.'); ?>%</td>
                <td class="text-end"><?php echo number_format((float)($m['ingreso_bruto_mensual'] ?? 0.0), 0, ',', '.'); ?></td>
                <td class="text-end"><?php echo isset($m['margen_neto_pct']) && $m['margen_neto_pct'] !== null ? number_format((float)$m['margen_neto_pct'], 2, ',', '.') . '%' : 'N/D'; ?></td>
                <td class="text-end"><?php echo isset($m['ocupacion_equilibrio_pct']) && $m['ocupacion_equilibrio_pct'] !== null ? number_format((float)$m['ocupacion_equilibrio_pct'], 2, ',', '.') . '%' : 'N/D'; ?></td>
                <td class="text-end"><?php echo isset($m['noches_equilibrio']) && $m['noches_equilibrio'] !== null ? number_format((float)$m['noches_equilibrio'], 2, ',', '.') : 'N/D'; ?></td>
                <td class="text-end"><?php echo isset($m['buffer_vs_equilibrio_pp']) && $m['buffer_vs_equilibrio_pp'] !== null ? number_format((float)$m['buffer_vs_equilibrio_pp'], 2, ',', '.') : 'N/D'; ?></td>
                <td class="text-end"><?php echo isset($m['stress_margen_neto_pct']) && $m['stress_margen_neto_pct'] !== null ? number_format((float)$m['stress_margen_neto_pct'], 2, ',', '.') . '%' : 'N/D'; ?></td>
                <td>
                  <span class="decision-badge <?php echo h((string)($m['decision_tone'] ?? 'danger')); ?>" title="<?php echo h((string)($m['decision_rule'] ?? '')); ?>">
                    <?php echo h((string)($m['decision'] ?? 'No entrar')); ?>
                  </span>
                </td>
                <td class="text-end">
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-primary js-edit-stay"
                    data-id="<?php echo (int)($row['id'] ?? 0); ?>"
                    data-segmento="<?php echo h((string)($row['segmento_nombre'] ?? '')); ?>"
                    data-barrio="<?php echo h((string)($row['barrio'] ?? '')); ?>"
                    data-estrato="<?php echo (int)($row['estrato'] ?? 0); ?>"
                    data-tipo="<?php echo h((string)($row['tipo_inmueble'] ?? '')); ?>"
                    data-habitaciones="<?php echo (int)($row['habitaciones'] ?? 0); ?>"
                    data-temporada="<?php echo h((string)($row['temporada'] ?? 'media')); ?>"
                    data-tarifa="<?php echo number_format((float)($row['tarifa_neta_noche'] ?? 0.0), 2, '.', ''); ?>"
                    data-ocupacion="<?php echo number_format((float)($row['ocupacion_esperada_pct'] ?? 0.0), 2, '.', ''); ?>"
                    data-costo-fijo="<?php echo number_format((float)($row['costo_fijo_mensual'] ?? 0.0), 2, '.', ''); ?>"
                    data-costo-variable="<?php echo number_format((float)($row['costo_variable_pct'] ?? 0.0), 2, '.', ''); ?>"
                    data-comision="<?php echo number_format((float)($row['comision_plataforma_pct'] ?? 0.0), 2, '.', ''); ?>"
                    data-noches="<?php echo (int)($row['noches_mes_base'] ?? 30); ?>"
                    data-orden="<?php echo (int)($row['orden_vis'] ?? 100); ?>"
                    data-notas="<?php echo h((string)($row['notas'] ?? '')); ?>"
                  >Editar</button>
                  <form method="post" class="d-inline">
                    <input type="hidden" name="action" value="delete_shortstay_template">
                    <input type="hidden" name="area_id" value="<?php echo (int)$areaId; ?>">
                    <?php if ($isAreaLocked): ?>
                      <input type="hidden" name="lock_area" value="1">
                    <?php endif; ?>
                    <input type="hidden" name="stay_row_id" value="<?php echo (int)($row['id'] ?? 0); ?>">
                    <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Eliminar este escenario?');">Eliminar</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <script>
    const stayForm = document.getElementById('stayTemplateForm');
    const stayResetBtn = document.getElementById('stay_reset_btn');
    const staySubmitBtn = document.getElementById('stay_submit_btn');
    const stayMap = {
      rowId: document.getElementById('stay_row_id'),
      segmento: document.getElementById('stay_segmento_nombre'),
      barrio: document.getElementById('stay_barrio'),
      estrato: document.getElementById('stay_estrato'),
      tipo: document.getElementById('stay_tipo_inmueble'),
      habitaciones: document.getElementById('stay_habitaciones'),
      temporada: document.getElementById('stay_temporada'),
      orden: document.getElementById('stay_orden_vis'),
      tarifa: document.getElementById('stay_tarifa_neta_noche'),
      ocupacion: document.getElementById('stay_ocupacion_esperada_pct'),
      costoFijo: document.getElementById('stay_costo_fijo_mensual'),
      costoVariable: document.getElementById('stay_costo_variable_pct'),
      comision: document.getElementById('stay_comision_plataforma_pct'),
      noches: document.getElementById('stay_noches_mes_base'),
      notas: document.getElementById('stay_notas')
    };

    function resetStayForm() {
      if (!stayForm) return;
      stayForm.reset();
      if (stayMap.rowId) stayMap.rowId.value = '';
      if (stayMap.estrato) stayMap.estrato.value = '0';
      if (stayMap.habitaciones) stayMap.habitaciones.value = '2';
      if (stayMap.temporada) stayMap.temporada.value = 'media';
      if (stayMap.tipo) stayMap.tipo.value = 'Apartamento';
      if (stayMap.orden) stayMap.orden.value = '100';
      if (stayMap.noches) stayMap.noches.value = '30';
      if (staySubmitBtn) staySubmitBtn.textContent = 'Guardar escenario';
      if (stayMap.segmento) stayMap.segmento.focus();
    }

    document.querySelectorAll('.js-edit-stay').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (!stayForm) return;
        if (stayMap.rowId) stayMap.rowId.value = btn.getAttribute('data-id') || '';
        if (stayMap.segmento) stayMap.segmento.value = btn.getAttribute('data-segmento') || '';
        if (stayMap.barrio) stayMap.barrio.value = btn.getAttribute('data-barrio') || '';
        if (stayMap.estrato) stayMap.estrato.value = btn.getAttribute('data-estrato') || '0';
        if (stayMap.tipo) stayMap.tipo.value = btn.getAttribute('data-tipo') || 'Apartamento';
        if (stayMap.habitaciones) stayMap.habitaciones.value = btn.getAttribute('data-habitaciones') || '0';
        if (stayMap.temporada) stayMap.temporada.value = btn.getAttribute('data-temporada') || 'media';
        if (stayMap.tarifa) stayMap.tarifa.value = btn.getAttribute('data-tarifa') || '';
        if (stayMap.ocupacion) stayMap.ocupacion.value = btn.getAttribute('data-ocupacion') || '';
        if (stayMap.costoFijo) stayMap.costoFijo.value = btn.getAttribute('data-costo-fijo') || '';
        if (stayMap.costoVariable) stayMap.costoVariable.value = btn.getAttribute('data-costo-variable') || '';
        if (stayMap.comision) stayMap.comision.value = btn.getAttribute('data-comision') || '';
        if (stayMap.noches) stayMap.noches.value = btn.getAttribute('data-noches') || '30';
        if (stayMap.orden) stayMap.orden.value = btn.getAttribute('data-orden') || '100';
        if (stayMap.notas) stayMap.notas.value = btn.getAttribute('data-notas') || '';
        if (staySubmitBtn) staySubmitBtn.textContent = 'Actualizar escenario';
        if (stayMap.segmento) stayMap.segmento.focus();
        stayForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
      });
    });

    if (stayResetBtn) {
      stayResetBtn.addEventListener('click', resetStayForm);
    }
  </script>
</body>
</html>
