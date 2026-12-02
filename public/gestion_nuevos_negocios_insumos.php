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
    }
    return is_numeric($value) ? (float)$value : null;
}

function normalizeDateYmdOrNull(string $value): ?string
{
    $value = trim($value);
    if ($value === '') return null;
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
        $ts = strtotime($value . ' 00:00:00');
        if ($ts !== false) return date('Y-m-d', $ts);
    }
    $ts = strtotime($value);
    if ($ts === false) return null;
    return date('Y-m-d', $ts);
}

function computeDaysElapsed(?string $fromYmd, ?string $toYmd): ?int
{
    if ($fromYmd === null || $toYmd === null) return null;
    $fromTs = strtotime($fromYmd . ' 00:00:00');
    $toTs = strtotime($toYmd . ' 00:00:00');
    if ($fromTs === false || $toTs === false) return null;
    $days = (int)floor(($toTs - $fromTs) / 86400);
    return max(0, $days);
}

function normalizeTextToken(string $value): string
{
    $value = strtolower(trim($value));
    $folded = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    if (is_string($folded) && $folded !== '') $value = strtolower(trim($folded));
    return $value;
}

function inferAreaTipo(string $tipoInmueble, ?string $provided = null): string
{
    $providedNorm = normalizeTextToken((string)$provided);
    if ($providedNorm !== '') {
        if (str_contains($providedNorm, 'priv')) return 'privada';
        if (str_contains($providedNorm, 'terr') || str_contains($providedNorm, 'lote')) return 'terreno';
        if (str_contains($providedNorm, 'cons')) return 'construida';
    }
    $tipoNorm = normalizeTextToken($tipoInmueble);
    if ($tipoNorm === '') return 'construida';
    if (str_contains($tipoNorm, 'lote') || str_contains($tipoNorm, 'terreno')) return 'terreno';
    if (str_contains($tipoNorm, 'apto') || str_contains($tipoNorm, 'apart')) return 'privada';
    return 'construida';
}

function areaTipoLabelEs(string $areaTipo): string
{
    return match (strtolower(trim($areaTipo))) {
        'privada' => 'Area privada',
        'terreno' => 'Area terreno',
        default => 'Area construida',
    };
}

function normalizeCsvHeaderKey(string $value): string
{
    $value = normalizeTextToken($value);
    $value = preg_replace('/[^a-z0-9]+/', '_', $value) ?? '';
    $value = trim($value, '_');
    if ($value === '') return '';
    $aliases = [
        'habitacion' => 'habitaciones',
        'hab' => 'habitaciones',
        'bano' => 'banos',
        'bano_s' => 'banos',
        'banos_s' => 'banos',
        'area' => 'area_m2',
        'm2' => 'area_m2',
        'area_m2' => 'area_m2',
        'area_privada' => 'area_m2',
        'area_privada_m2' => 'area_m2',
        'area_construida' => 'area_m2',
        'area_construida_m2' => 'area_m2',
        'area_terreno' => 'area_m2',
        'area_terreno_m2' => 'area_m2',
        'tipo_area' => 'area_tipo',
        'area_tipo' => 'area_tipo',
        'tipo' => 'tipo_inmueble',
        'tipo_de_inmueble' => 'tipo_inmueble',
        'tarifa_oferta' => 'tarifa_oferta_noche',
        'tarifa_neta' => 'tarifa_neta_noche',
        'canon_oferta_mensual' => 'tarifa_oferta_noche',
        'canon_cierre_referencia_mensual' => 'tarifa_neta_noche',
        'canon_neto_mensual' => 'tarifa_neta_noche',
        'precio_oferta_venta' => 'tarifa_oferta_noche',
        'precio_cierre_referencia' => 'tarifa_neta_noche',
        'ocupacion' => 'ocupacion_observada_pct',
        'ocupacion_pct' => 'ocupacion_observada_pct',
        'fecha_publicado' => 'fecha_publicacion',
        'fecha_publicacion_activa' => 'fecha_publicacion',
        'fecha_analisis' => 'fecha_analisis',
        'fecha_corte_analisis' => 'fecha_analisis',
        'fuente' => 'fuente_nombre',
        'url_fuente' => 'fuente_url',
        'fecha' => 'fecha_captura',
    ];
    return $aliases[$value] ?? $value;
}

function csvUploadErrorLabel(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El archivo CSV supera el tamano permitido.',
        UPLOAD_ERR_PARTIAL => 'El archivo CSV se subio parcialmente.',
        UPLOAD_ERR_NO_FILE => 'No seleccionaste archivo CSV.',
        UPLOAD_ERR_NO_TMP_DIR => 'No hay carpeta temporal disponible para el CSV.',
        UPLOAD_ERR_CANT_WRITE => 'No fue posible escribir el archivo CSV en disco.',
        UPLOAD_ERR_EXTENSION => 'Una extension del servidor bloqueo la carga del CSV.',
        default => 'No fue posible cargar el archivo CSV.',
    };
}

function outputInsumosCsvTemplate(string $templateType = 'estancias'): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    $templateType = strtolower(trim($templateType));
    if (!in_array($templateType, ['estancias', 'ventas', 'arriendo'], true)) $templateType = 'estancias';
    $filename = 'plantilla_insumos_' . $templateType . '.csv';
    header('Content-Disposition: attachment; filename=' . $filename);
    $out = fopen('php://output', 'wb');
    if (!is_resource($out)) exit;
    fwrite($out, "\xEF\xBB\xBF");
    if ($templateType === 'ventas') {
        $header = [
            'id',
            'zona',
            'estrato',
            'tipo_inmueble',
            'habitaciones',
            'banos',
            'area_m2',
            'amenidades',
            'precio_oferta_venta',
            'precio_cierre_referencia',
            'fecha_publicacion',
            'fecha_analisis',
            'dias_en_mercado',
            'fuente_nombre',
            'fuente_url',
            'fecha_captura',
            'notas',
        ];
        fputcsv($out, $header, ';');
        fputcsv($out, [
            '',
            'Manga',
            '5',
            'Apartamento',
            '3',
            '2',
            '110',
            'Porteria 24h; parqueadero',
            '580000000',
            '555000000',
            '2025-12-15',
            '2026-03-09',
            '',
            'Portales y referidos',
            'https://ejemplo.com/venta-1',
            '2026-03-09',
            'Muestra de venta',
        ], ';');
        fputcsv($out, [
            '',
            'Cabrero',
            '6',
            'Casa',
            '4',
            '3',
            '240',
            'Terraza; garaje',
            '1250000000',
            '1190000000',
            '2025-11-20',
            '2026-03-09',
            '',
            'Broker local',
            'https://ejemplo.com/venta-2',
            '2026-03-09',
            'Muestra de venta',
        ], ';');
    } elseif ($templateType === 'arriendo') {
        $header = [
            'id',
            'zona',
            'estrato',
            'tipo_inmueble',
            'habitaciones',
            'banos',
            'area_m2',
            'amenidades',
            'canon_oferta_mensual',
            'canon_cierre_referencia_mensual',
            'fecha_publicacion',
            'fecha_analisis',
            'vacancia_pct',
            'dias_en_mercado',
            'fuente_nombre',
            'fuente_url',
            'fecha_captura',
            'notas',
        ];
        fputcsv($out, $header, ';');
        fputcsv($out, [
            '',
            'Crespo',
            '5',
            'Apartamento',
            '2',
            '2',
            '78',
            'Ascensor; parqueadero',
            '2800000',
            '',
            '2026-01-20',
            '2026-03-09',
            '',
            '',
            'Portales + cartera propia',
            'https://ejemplo.com/arriendo-1',
            '2026-03-09',
            'Contrato >= 12 meses. Vacancia y dias calculados por sistema.',
        ], ';');
        fputcsv($out, [
            '',
            'Pie de la Popa',
            '6',
            'Casa',
            '3',
            '3',
            '155',
            'Patio; garaje',
            '4200000',
            '',
            '2026-02-01',
            '2026-03-09',
            '',
            '',
            'Red de propietarios',
            'https://ejemplo.com/arriendo-2',
            '2026-03-09',
            'Contrato >= 12 meses. Vacancia y dias calculados por sistema.',
        ], ';');
    } else {
        $header = [
            'id',
            'zona',
            'estrato',
            'tipo_inmueble',
            'habitaciones',
            'banos',
            'area_m2',
            'temporada',
            'tarifa_oferta_noche',
            'tarifa_neta_noche',
            'ocupacion_observada_pct',
            'amenidades',
            'fuente_nombre',
            'fuente_url',
            'fecha_captura',
            'notas',
        ];
        fputcsv($out, $header, ';');
        fputcsv($out, [
            '',
            'Bocagrande',
            '6',
            'Apartamento',
            '2',
            '2',
            '84',
            'alta',
            '420000',
            '360000',
            '72.5',
            'Piscina; parqueadero; balcon',
            'Muestra portales',
            'https://ejemplo.com/listado-1',
            '2026-03-09',
            'Registro de referencia',
        ], ';');
        fputcsv($out, [
            '',
            'Crespo',
            '5',
            'Apartamento',
            '3',
            '2',
            '102',
            'media',
            '350000',
            '305000',
            '64.2',
            'Porteria 24h; ascensor',
            'Muestra operador',
            'https://ejemplo.com/listado-2',
            '2026-03-09',
            'Registro de referencia',
        ], ';');
    }
    fclose($out);
    exit;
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

function columnExists(mysqli $db, string $tableName, string $columnName): bool
{
    $tableName = trim($tableName);
    $columnName = trim($columnName);
    if ($tableName === '' || $columnName === '') return false;
    $safeTable = $db->real_escape_string($tableName);
    $safeColumn = $db->real_escape_string($columnName);
    $rs = $db->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeColumn}'");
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

function ensureNuevosNegociosInsumosTable(mysqli $db): void
{
    try {
        $db->query(
            "CREATE TABLE IF NOT EXISTS nuevos_negocios_insumos (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                area_id INT UNSIGNED NOT NULL,
                zona VARCHAR(120) NOT NULL DEFAULT '',
                estrato TINYINT UNSIGNED NOT NULL DEFAULT 0,
                tipo_inmueble VARCHAR(60) NOT NULL DEFAULT 'Apartamento',
                habitaciones TINYINT UNSIGNED NOT NULL DEFAULT 0,
                banos TINYINT UNSIGNED NOT NULL DEFAULT 0,
                area_m2 DECIMAL(12,2) NULL,
                area_tipo VARCHAR(20) NULL,
                amenidades VARCHAR(255) NULL,
                temporada ENUM('alta','media','baja') NOT NULL DEFAULT 'media',
                tarifa_oferta_noche DECIMAL(14,2) NOT NULL DEFAULT 0,
                tarifa_neta_noche DECIMAL(14,2) NOT NULL DEFAULT 0,
                ocupacion_observada_pct DECIMAL(6,2) NOT NULL DEFAULT 0,
                fuente_nombre VARCHAR(150) NULL,
                fuente_url VARCHAR(255) NULL,
                fecha_captura DATE NULL,
                notas VARCHAR(255) NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY idx_nni_area (area_id, activo, fecha_captura),
                CONSTRAINT fk_nni_area FOREIGN KEY (area_id) REFERENCES areas(id) ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=InnoDB"
        );
        if (!columnExists($db, 'nuevos_negocios_insumos', 'area_m2')) {
            $db->query('ALTER TABLE nuevos_negocios_insumos ADD COLUMN area_m2 DECIMAL(12,2) NULL AFTER banos');
        }
        if (!columnExists($db, 'nuevos_negocios_insumos', 'area_tipo')) {
            $db->query("ALTER TABLE nuevos_negocios_insumos ADD COLUMN area_tipo VARCHAR(20) NULL AFTER area_m2");
        }
    } catch (Throwable $e) {
        // Shared hosting fallback.
    }
}

ensureNuevosNegociosInsumosTable($mysqli);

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
elseif (isset($areasById[5])) $defaultAreaId = 5;
elseif (count($areas) > 0) $defaultAreaId = (int)$areas[0]['id'];

$areaId = $requestedAreaId > 0 ? $requestedAreaId : $defaultAreaId;
if ($isAreaLocked) $areaId = $lockedAreaId;
if ($areaId <= 0 || !isset($areasById[$areaId])) {
    http_response_code(400);
    exit('No hay area valida para cargar insumos de nuevos negocios.');
}
if ($isAreaLocked) {
    $areas = array_values(array_filter(
        $areas,
        static fn(array $row): bool => (int)($row['id'] ?? 0) === $lockedAreaId
    ));
}
$areaName = (string)$areasById[$areaId];

if (qv('download') !== '') {
    $downloadType = strtolower(trim(qv('download')));
    if ($downloadType === 'plantilla_csv' || $downloadType === 'plantilla_csv_estancias') {
        outputInsumosCsvTemplate('estancias');
    } elseif ($downloadType === 'plantilla_csv_ventas') {
        outputInsumosCsvTemplate('ventas');
    } elseif ($downloadType === 'plantilla_csv_arriendo') {
        outputInsumosCsvTemplate('arriendo');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = pv('action');
        if ($action === 'import_csv_insumos') {
            if (!isset($_FILES['insumos_csv']) || !is_array($_FILES['insumos_csv'])) {
                throw new RuntimeException('No se recibio archivo CSV.');
            }
            $csvError = (int)($_FILES['insumos_csv']['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($csvError !== UPLOAD_ERR_OK) {
                throw new RuntimeException(csvUploadErrorLabel($csvError));
            }
            $tmpName = (string)($_FILES['insumos_csv']['tmp_name'] ?? '');
            if ($tmpName === '' || !is_uploaded_file($tmpName)) {
                throw new RuntimeException('Archivo CSV temporal invalido.');
            }
            $fh = fopen($tmpName, 'rb');
            if (!is_resource($fh)) throw new RuntimeException('No se pudo abrir el archivo CSV.');
            $firstLine = fgets($fh);
            if ($firstLine === false) {
                fclose($fh);
                throw new RuntimeException('El CSV esta vacio.');
            }
            $delimiter = (substr_count((string)$firstLine, ';') >= substr_count((string)$firstLine, ',')) ? ';' : ',';
            rewind($fh);
            $headerRaw = fgetcsv($fh, 0, $delimiter);
            if (!is_array($headerRaw) || count($headerRaw) === 0) {
                fclose($fh);
                throw new RuntimeException('El CSV no trae encabezados validos.');
            }
            $headers = [];
            foreach ($headerRaw as $idx => $rawHead) {
                $key = normalizeCsvHeaderKey((string)$rawHead);
                if ($key === '') $key = 'col_' . (string)$idx;
                $headers[(int)$idx] = $key;
            }
            if (!in_array('zona', $headers, true) || !in_array('tarifa_oferta_noche', $headers, true)) {
                fclose($fh);
                throw new RuntimeException('El CSV debe incluir como minimo: zona y tarifa_oferta_noche.');
            }

            $replaceScope = pv('csv_replace_scope') === '1';
            if ($replaceScope) {
                $stClear = $mysqli->prepare('DELETE FROM nuevos_negocios_insumos WHERE area_id=?');
                $stClear->bind_param('i', $areaId);
                $stClear->execute();
                $stClear->close();
            }

            $stInsert = $mysqli->prepare(
                'INSERT INTO nuevos_negocios_insumos
                 (area_id,zona,estrato,tipo_inmueble,habitaciones,banos,area_m2,area_tipo,amenidades,temporada,tarifa_oferta_noche,tarifa_neta_noche,ocupacion_observada_pct,fuente_nombre,fuente_url,fecha_captura,notas,activo)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)'
            );
            $stUpdate = $mysqli->prepare(
                'UPDATE nuevos_negocios_insumos
                 SET zona=?, estrato=?, tipo_inmueble=?, habitaciones=?, banos=?, area_m2=?, area_tipo=?, amenidades=?, temporada=?, tarifa_oferta_noche=?, tarifa_neta_noche=?, ocupacion_observada_pct=?, fuente_nombre=?, fuente_url=?, fecha_captura=?, notas=?
                 WHERE id=? AND area_id=?'
            );

            $okInsert = 0;
            $okUpdate = 0;
            $skipped = 0;
            while (($cells = fgetcsv($fh, 0, $delimiter)) !== false) {
                if (count($cells) === 1 && trim((string)($cells[0] ?? '')) === '') continue;
                $row = [];
                foreach ($headers as $idx => $key) {
                    $row[$key] = trim((string)($cells[$idx] ?? ''));
                }

                $insumoId = (int)($row['id'] ?? 0);
                $zona = trim((string)($row['zona'] ?? ''));
                if ($zona === '') { $skipped++; continue; }
                $estrato = (int)($row['estrato'] ?? 0);
                $tipoInmueble = trim((string)($row['tipo_inmueble'] ?? ''));
                $habitaciones = (int)($row['habitaciones'] ?? 0);
                $banos = (int)($row['banos'] ?? 0);
                $areaM2 = parseFloatLoose((string)($row['area_m2'] ?? ''));
                $areaTipoRaw = trim((string)($row['area_tipo'] ?? ''));
                $amenidades = trim((string)($row['amenidades'] ?? ''));
                $temporada = strtolower(trim((string)($row['temporada'] ?? 'media')));
                $tarifaOferta = parseFloatLoose((string)($row['tarifa_oferta_noche'] ?? ''));
                $tarifaNeta = parseFloatLoose((string)($row['tarifa_neta_noche'] ?? ''));
                $ocupacion = parseFloatLoose((string)($row['ocupacion_observada_pct'] ?? ''));
                $vacanciaPct = parseFloatLoose((string)($row['vacancia_pct'] ?? ''));
                $diasMercado = parseFloatLoose((string)($row['dias_en_mercado'] ?? ''));
                $fechaPublicacion = normalizeDateYmdOrNull((string)($row['fecha_publicacion'] ?? ''));
                $fechaAnalisis = normalizeDateYmdOrNull((string)($row['fecha_analisis'] ?? ''));
                $fuenteNombre = trim((string)($row['fuente_nombre'] ?? ''));
                $fuenteUrl = trim((string)($row['fuente_url'] ?? ''));
                $fechaCaptura = trim((string)($row['fecha_captura'] ?? ''));
                $notas = trim((string)($row['notas'] ?? ''));

                if ($tipoInmueble === '') $tipoInmueble = 'Apartamento';
                if (!in_array($temporada, ['alta', 'media', 'baja'], true)) $temporada = 'media';
                if ($estrato < 0 || $estrato > 6) $estrato = 0;
                if ($habitaciones < 0 || $habitaciones > 20) $habitaciones = 0;
                if ($banos < 0 || $banos > 20) $banos = 0;
                if ($areaM2 === null || $areaM2 < 0.0) $areaM2 = 0.0;
                $areaTipo = inferAreaTipo($tipoInmueble, $areaTipoRaw);
                if ($tarifaOferta === null || $tarifaOferta < 0.0) { $skipped++; continue; }
                if ($tarifaNeta === null || $tarifaNeta < 0.0) $tarifaNeta = $tarifaOferta;
                if ($fechaAnalisis === null && $fechaPublicacion !== null) $fechaAnalisis = date('Y-m-d');

                // Regla operativa: si hay fechas, el sistema calcula dias y vacancia (sin carga manual).
                if ($fechaPublicacion !== null && $fechaAnalisis !== null) {
                    $diasCalc = computeDaysElapsed($fechaPublicacion, $fechaAnalisis);
                    if ($diasCalc !== null) {
                        $diasMercado = (float)$diasCalc;
                        // Vacancia porcentual anualizada a partir de dias en mercado.
                        $vacanciaPct = max(0.0, min(100.0, (((float)$diasMercado) / 365.0) * 100.0));
                    }
                } elseif ($vacanciaPct === null && $diasMercado !== null && $diasMercado >= 0.0) {
                    // Fallback para historicos sin fechas.
                    $vacanciaPct = max(0.0, min(100.0, (((float)$diasMercado) / 365.0) * 100.0));
                }
                if ($ocupacion === null && $vacanciaPct !== null && $vacanciaPct >= 0.0 && $vacanciaPct <= 100.0) {
                    $ocupacion = 100.0 - $vacanciaPct;
                }
                if ($ocupacion === null || $ocupacion < 0.0 || $ocupacion > 100.0) $ocupacion = 0.0;
                if ($notas === '' && $diasMercado !== null && $diasMercado >= 0.0) {
                    $notas = 'dias_en_mercado=' . number_format((float)$diasMercado, 0, '.', '');
                } elseif ($diasMercado !== null && $diasMercado >= 0.0) {
                    $notas .= ($notas !== '' ? ' | ' : '') . 'dias_en_mercado=' . number_format((float)$diasMercado, 0, '.', '');
                }
                if ($vacanciaPct !== null && $vacanciaPct >= 0.0) {
                    $notas .= ($notas !== '' ? ' | ' : '') . 'vacancia_pct=' . number_format((float)$vacanciaPct, 2, '.', '');
                }
                if ($fechaPublicacion !== null) {
                    $notas .= ($notas !== '' ? ' | ' : '') . 'fecha_publicacion=' . $fechaPublicacion;
                }
                if ($fechaAnalisis !== null) {
                    $notas .= ($notas !== '' ? ' | ' : '') . 'fecha_analisis=' . $fechaAnalisis;
                }
                if ($areaM2 > 0.0) {
                    $notas .= ($notas !== '' ? ' | ' : '') . 'area_m2=' . number_format((float)$areaM2, 2, '.', '');
                    $notas .= ($notas !== '' ? ' | ' : '') . 'area_tipo=' . $areaTipo;
                }
                if ($fechaCaptura !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaCaptura) !== 1) $fechaCaptura = '';
                if ($fechaCaptura === '') $fechaCaptura = $fechaAnalisis !== null ? $fechaAnalisis : null;

                if ($insumoId > 0) {
                    $stUpdate->bind_param(
                        'sisiidsssdddssssii',
                        $zona,
                        $estrato,
                        $tipoInmueble,
                        $habitaciones,
                        $banos,
                        $areaM2,
                        $areaTipo,
                        $amenidades,
                        $temporada,
                        $tarifaOferta,
                        $tarifaNeta,
                        $ocupacion,
                        $fuenteNombre,
                        $fuenteUrl,
                        $fechaCaptura,
                        $notas,
                        $insumoId,
                        $areaId
                    );
                    $stUpdate->execute();
                    $okUpdate++;
                } else {
                    $stInsert->bind_param(
                        'isisiidsssdddssss',
                        $areaId,
                        $zona,
                        $estrato,
                        $tipoInmueble,
                        $habitaciones,
                        $banos,
                        $areaM2,
                        $areaTipo,
                        $amenidades,
                        $temporada,
                        $tarifaOferta,
                        $tarifaNeta,
                        $ocupacion,
                        $fuenteNombre,
                        $fuenteUrl,
                        $fechaCaptura,
                        $notas
                    );
                    $stInsert->execute();
                    $okInsert++;
                }
            }
            fclose($fh);
            $stInsert->close();
            $stUpdate->close();
            $msg = 'CSV procesado. Nuevos: ' . (string)$okInsert . '. Actualizados: ' . (string)$okUpdate . '. Omitidos: ' . (string)$skipped . '.';
            if ($replaceScope) $msg .= ' Se reemplazo el alcance del area antes de importar.';
            $_SESSION['nni_flash'] = ['type' => 'success', 'text' => $msg];
        } elseif ($action === 'save_insumo') {
            $insumoId = (int)pv('insumo_id');
            $zona = trim(pv('zona'));
            $estrato = (int)pv('estrato');
            $tipoInmueble = trim(pv('tipo_inmueble'));
            $habitaciones = (int)pv('habitaciones');
            $banos = (int)pv('banos');
            $areaM2 = parseFloatLoose(pv('area_m2'));
            $amenidades = trim(pv('amenidades'));
            $temporada = strtolower(trim(pv('temporada')));
            $tarifaOferta = parseFloatLoose(pv('tarifa_oferta_noche'));
            $tarifaNeta = parseFloatLoose(pv('tarifa_neta_noche'));
            $ocupacion = parseFloatLoose(pv('ocupacion_observada_pct'));
            $fuenteNombre = trim(pv('fuente_nombre'));
            $fuenteUrl = trim(pv('fuente_url'));
            $fechaCaptura = trim(pv('fecha_captura'));
            $notas = trim(pv('notas'));

            if ($zona === '') throw new RuntimeException('La zona/barrio es obligatoria.');
            if ($tipoInmueble === '') $tipoInmueble = 'Apartamento';
            if (!in_array($temporada, ['alta', 'media', 'baja'], true)) $temporada = 'media';
            if ($estrato < 0 || $estrato > 6) $estrato = 0;
            if ($habitaciones < 0 || $habitaciones > 20) $habitaciones = 0;
            if ($banos < 0 || $banos > 20) $banos = 0;
            if ($areaM2 === null || $areaM2 < 0.0) $areaM2 = 0.0;
            $areaTipo = inferAreaTipo($tipoInmueble);
            if ($tarifaOferta === null || $tarifaOferta < 0.0) throw new RuntimeException('Tarifa oferta por noche invalida.');
            if ($tarifaNeta === null || $tarifaNeta < 0.0) $tarifaNeta = $tarifaOferta;
            if ($ocupacion === null || $ocupacion < 0.0 || $ocupacion > 100.0) $ocupacion = 0.0;
            if ($fechaCaptura !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaCaptura) !== 1) {
                throw new RuntimeException('Fecha de captura invalida (usa YYYY-MM-DD).');
            }
            if ($fechaCaptura === '') $fechaCaptura = null;

            if ($insumoId > 0) {
                $st = $mysqli->prepare(
                    'UPDATE nuevos_negocios_insumos
                     SET zona=?, estrato=?, tipo_inmueble=?, habitaciones=?, banos=?, area_m2=?, area_tipo=?, amenidades=?, temporada=?, tarifa_oferta_noche=?, tarifa_neta_noche=?, ocupacion_observada_pct=?, fuente_nombre=?, fuente_url=?, fecha_captura=?, notas=?
                     WHERE id=? AND area_id=?'
                );
                $st->bind_param(
                    'sisiidsssdddssssii',
                    $zona,
                    $estrato,
                    $tipoInmueble,
                    $habitaciones,
                    $banos,
                    $areaM2,
                    $areaTipo,
                    $amenidades,
                    $temporada,
                    $tarifaOferta,
                    $tarifaNeta,
                    $ocupacion,
                    $fuenteNombre,
                    $fuenteUrl,
                    $fechaCaptura,
                    $notas,
                    $insumoId,
                    $areaId
                );
                $st->execute();
                $st->close();
                $_SESSION['nni_flash'] = ['type' => 'success', 'text' => 'Insumo actualizado.'];
            } else {
                $st = $mysqli->prepare(
                    'INSERT INTO nuevos_negocios_insumos
                     (area_id,zona,estrato,tipo_inmueble,habitaciones,banos,area_m2,area_tipo,amenidades,temporada,tarifa_oferta_noche,tarifa_neta_noche,ocupacion_observada_pct,fuente_nombre,fuente_url,fecha_captura,notas,activo)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)'
                );
                $st->bind_param(
                    'isisiidsssdddssss',
                    $areaId,
                    $zona,
                    $estrato,
                    $tipoInmueble,
                    $habitaciones,
                    $banos,
                    $areaM2,
                    $areaTipo,
                    $amenidades,
                    $temporada,
                    $tarifaOferta,
                    $tarifaNeta,
                    $ocupacion,
                    $fuenteNombre,
                    $fuenteUrl,
                    $fechaCaptura,
                    $notas
                );
                $st->execute();
                $st->close();
                $_SESSION['nni_flash'] = ['type' => 'success', 'text' => 'Insumo guardado.'];
            }
        } elseif ($action === 'delete_insumo') {
            $insumoId = (int)pv('insumo_id');
            if ($insumoId <= 0) throw new RuntimeException('Insumo invalido.');
            $st = $mysqli->prepare('DELETE FROM nuevos_negocios_insumos WHERE id=? AND area_id=?');
            $st->bind_param('ii', $insumoId, $areaId);
            $st->execute();
            $st->close();
            $_SESSION['nni_flash'] = ['type' => 'success', 'text' => 'Insumo eliminado.'];
        } else {
            throw new RuntimeException('Accion no soportada.');
        }
    } catch (Throwable $e) {
        $_SESSION['nni_flash'] = ['type' => 'danger', 'text' => $e->getMessage()];
    }

    $redirectParams = ['area_id' => $areaId];
    if ($isAreaLocked) $redirectParams['lock_area'] = '1';
    if (qv('debug') === '1') $redirectParams['debug'] = '1';
    header('Location: ' . buildUrlDash('gestion_nuevos_negocios_insumos.php', $redirectParams));
    exit;
}

$flash = $_SESSION['nni_flash'] ?? null;
unset($_SESSION['nni_flash']);

$rows = [];
if (tableExists($mysqli, 'nuevos_negocios_insumos')) {
    $st = $mysqli->prepare(
        'SELECT * FROM nuevos_negocios_insumos
         WHERE area_id=? AND activo=1
         ORDER BY COALESCE(fecha_captura, DATE(created_at)) DESC, id DESC
         LIMIT 1000'
    );
    $st->bind_param('i', $areaId);
    $st->execute();
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
}

$countRows = count($rows);
$sumOferta = 0.0;
$sumNeta = 0.0;
$sumOcc = 0.0;
foreach ($rows as $r) {
    $sumOferta += (float)($r['tarifa_oferta_noche'] ?? 0);
    $sumNeta += (float)($r['tarifa_neta_noche'] ?? 0);
    $sumOcc += (float)($r['ocupacion_observada_pct'] ?? 0);
}
$avgOferta = $countRows > 0 ? ($sumOferta / $countRows) : null;
$avgNeta = $countRows > 0 ? ($sumNeta / $countRows) : null;
$avgOcc = $countRows > 0 ? ($sumOcc / $countRows) : null;

$ctx = ['area_id' => $areaId];
if ($isAreaLocked) $ctx['lock_area'] = '1';
$urlDashboard = buildUrlDash('dashboard_gerencial.php', $ctx);
$urlAnalisis = buildUrlDash('gestion_nuevos_negocios.php', $ctx);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Nuevos Negocios - Insumos para Analisis</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root { --ink:#0f2342; --line:#d8e2f0; --bg:#eef3fa; --hero:#123e72; --hero2:#0f2f56; }
    body { background: radial-gradient(900px 400px at 0% -10%, #e6efff 0%, transparent 50%), var(--bg); color:var(--ink); }
    .wrap { max-width: 1320px; margin: 22px auto; padding: 0 14px; }
    .hero { background: linear-gradient(140deg, var(--hero), var(--hero2)); color:#eff6ff; border-radius: 18px; border:1px solid #215185; padding: 20px; box-shadow:0 14px 30px rgba(9,25,46,.18); }
    .hero p { margin: .15rem 0 0; color: #cfe0f5; }
    .panel { border:1px solid var(--line); border-radius:16px; background:#fff; padding:14px; box-shadow:0 8px 18px rgba(17,34,61,.07); }
    .kpi { border:1px solid var(--line); border-radius:12px; background:#f9fcff; padding:10px 12px; height:100%; }
    .kpi .t { font-size:.74rem; text-transform:uppercase; color:#617898; font-weight:700; }
    .kpi .v { font-size:1.3rem; font-weight:800; line-height:1.15; }
    .form-label { font-size:.78rem; color:#5d708f; font-weight:700; margin-bottom:3px; }
    .table td, .table th { white-space: nowrap; }
    .small-note { font-size:.85rem; color:#5d708f; }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="hero mb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
          <h1 class="h4 mb-1">Gestion Nuevos Negocios - Insumos para Analisis</h1>
          <p>Base de propiedades de oferta para medir mercado por zona, tipo, estrato, habitaciones y amenidades.</p>
        </div>
        <div class="d-flex gap-2">
          <a class="btn btn-light btn-sm" href="<?php echo h($urlDashboard); ?>">Volver a dashboard</a>
          <a class="btn btn-outline-light btn-sm" href="<?php echo h($urlAnalisis); ?>">Ir a analisis economico</a>
        </div>
      </div>
      <div class="small-note mt-2 text-light">Area activa: <strong><?php echo h($areaName); ?></strong>.</div>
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
        </div>
        <?php if (!$isAreaLocked): ?>
          <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Cambiar area</button></div>
        <?php endif; ?>
      </form>
    </div>

    <div class="row g-2 mb-3">
      <div class="col-md-3"><div class="kpi"><div class="t">Registros activos</div><div class="v"><?php echo $countRows; ?></div></div></div>
      <div class="col-md-3"><div class="kpi"><div class="t">Tarifa oferta prom.</div><div class="v"><?php echo $avgOferta !== null ? number_format($avgOferta, 0, ',', '.') : 'N/D'; ?></div></div></div>
      <div class="col-md-3"><div class="kpi"><div class="t">Tarifa neta prom.</div><div class="v"><?php echo $avgNeta !== null ? number_format($avgNeta, 0, ',', '.') : 'N/D'; ?></div></div></div>
      <div class="col-md-3"><div class="kpi"><div class="t">Ocupacion prom.</div><div class="v"><?php echo $avgOcc !== null ? number_format($avgOcc, 2, ',', '.') . '%' : 'N/D'; ?></div></div></div>
    </div>

    <div class="panel mb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h2 class="h6 mb-0">Carga masiva de inmuebles promocionados (CSV)</h2>
        <div class="d-flex gap-2 flex-wrap">
          <a class="btn btn-outline-primary btn-sm" href="<?php echo h(buildUrlDash('gestion_nuevos_negocios_insumos.php', ['area_id' => $areaId, 'lock_area' => $isAreaLocked ? '1' : null, 'download' => 'plantilla_csv_arriendo'])); ?>">Plantilla arriendo anual</a>
          <a class="btn btn-outline-primary btn-sm" href="<?php echo h(buildUrlDash('gestion_nuevos_negocios_insumos.php', ['area_id' => $areaId, 'lock_area' => $isAreaLocked ? '1' : null, 'download' => 'plantilla_csv_ventas'])); ?>">Plantilla ventas</a>
          <a class="btn btn-outline-secondary btn-sm" href="<?php echo h(buildUrlDash('gestion_nuevos_negocios_insumos.php', ['area_id' => $areaId, 'lock_area' => $isAreaLocked ? '1' : null, 'download' => 'plantilla_csv_estancias'])); ?>">Plantilla estancias cortas</a>
        </div>
      </div>
      <form method="post" enctype="multipart/form-data" class="row g-2 align-items-end">
        <input type="hidden" name="action" value="import_csv_insumos">
        <input type="hidden" name="area_id" value="<?php echo (int)$areaId; ?>">
        <?php if ($isAreaLocked): ?><input type="hidden" name="lock_area" value="1"><?php endif; ?>
        <div class="col-md-5">
          <label class="form-label">Archivo CSV</label>
          <input class="form-control" type="file" name="insumos_csv" accept=".csv,text/csv" required>
          <div class="small-note mt-1">Usa cualquiera de las 3 plantillas. Incluye `area_m2`; el sistema define tipo de area por inmueble. En arriendo anual, `dias_en_mercado` y `vacancia_pct` se calculan automaticamente con `fecha_analisis - fecha_publicacion` (vacancia anualizada).</div>
        </div>
        <div class="col-md-4">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="csv_replace_scope" name="csv_replace_scope" value="1">
            <label class="form-check-label" for="csv_replace_scope">Reemplazar base del area antes de importar</label>
          </div>
          <div class="small-note mt-1">Activalo solo si el CSV nuevo es la version completa del inventario promocionado.</div>
        </div>
        <div class="col-md-3 d-grid">
          <button class="btn btn-primary">Importar CSV</button>
        </div>
      </form>
    </div>

    <div class="panel mb-3">
      <h2 class="h6 mb-2">Registro de insumo de mercado</h2>
      <form method="post" id="insumoForm" class="row g-2 align-items-end">
        <input type="hidden" name="action" value="save_insumo">
        <input type="hidden" name="area_id" value="<?php echo (int)$areaId; ?>">
        <?php if ($isAreaLocked): ?><input type="hidden" name="lock_area" value="1"><?php endif; ?>
        <input type="hidden" name="insumo_id" id="insumo_id" value="">
        <div class="col-md-2"><label class="form-label">Zona/Barrio</label><input class="form-control" name="zona" id="zona" required></div>
        <div class="col-md-1"><label class="form-label">Estrato</label><input class="form-control" type="number" name="estrato" id="estrato" min="0" max="6" value="0"></div>
        <div class="col-md-2"><label class="form-label">Tipo inmueble</label><input class="form-control" name="tipo_inmueble" id="tipo_inmueble" value="Apartamento"></div>
        <div class="col-md-1"><label class="form-label">Hab.</label><input class="form-control" type="number" name="habitaciones" id="habitaciones" min="0" max="20" value="2"></div>
        <div class="col-md-1"><label class="form-label">Banos</label><input class="form-control" type="number" name="banos" id="banos" min="0" max="20" value="2"></div>
        <div class="col-md-2">
          <label class="form-label">Area (m2)</label>
          <input class="form-control" name="area_m2" id="area_m2" placeholder="Ej: 85">
          <div class="small-note" id="area_tipo_hint">Tipo aplicado: Area privada (si es apartamento).</div>
        </div>
        <div class="col-md-2"><label class="form-label">Temporada</label><select class="form-select" name="temporada" id="temporada"><option value="alta">Alta</option><option value="media" selected>Media</option><option value="baja">Baja</option></select></div>
        <div class="col-md-2"><label class="form-label">Tarifa oferta/noche</label><input class="form-control" name="tarifa_oferta_noche" id="tarifa_oferta_noche" required></div>
        <div class="col-md-2"><label class="form-label">Tarifa neta/noche</label><input class="form-control" name="tarifa_neta_noche" id="tarifa_neta_noche"></div>
        <div class="col-md-2"><label class="form-label">Ocupacion observada (%)</label><input class="form-control" name="ocupacion_observada_pct" id="ocupacion_observada_pct" value="0"></div>
        <div class="col-md-3"><label class="form-label">Amenidades</label><input class="form-control" name="amenidades" id="amenidades" placeholder="Piscina, vista mar, parqueadero..."></div>
        <div class="col-md-2"><label class="form-label">Fecha captura</label><input class="form-control" type="date" name="fecha_captura" id="fecha_captura"></div>
        <div class="col-md-3"><label class="form-label">Fuente</label><input class="form-control" name="fuente_nombre" id="fuente_nombre" placeholder="Portal/operador"></div>
        <div class="col-md-4"><label class="form-label">Fuente URL</label><input class="form-control" name="fuente_url" id="fuente_url" placeholder="https://..."></div>
        <div class="col-md-8"><label class="form-label">Notas</label><input class="form-control" name="notas" id="notas"></div>
        <div class="col-md-4 d-flex gap-2">
          <button class="btn btn-primary flex-fill" id="insumo_submit_btn">Guardar insumo</button>
          <button type="button" class="btn btn-outline-secondary" id="insumo_reset_btn">Nuevo</button>
        </div>
      </form>
      <div class="small-note mt-2">Tipo de area aplicado por el sistema: apartamento = area privada; casa/local/oficina = area construida; lote = area de terreno.</div>
    </div>

    <div class="panel">
      <h2 class="h6 mb-2">Historico de insumos</h2>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead>
            <tr>
              <th>Zona</th><th>Perfil</th><th>Temporada</th><th class="text-end">Oferta/noche</th><th class="text-end">Neta/noche</th><th class="text-end">Ocup.</th><th>Fuente</th><th>Fecha</th><th class="text-end">Accion</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($countRows === 0): ?>
              <tr><td colspan="9" class="text-muted">No hay insumos cargados todavia.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td>
                  <div class="fw-semibold"><?php echo h((string)$r['zona']); ?></div>
                  <?php if (trim((string)($r['amenidades'] ?? '')) !== ''): ?><div class="small text-muted"><?php echo h((string)$r['amenidades']); ?></div><?php endif; ?>
                </td>
                <td>
                  <?php echo h((string)$r['tipo_inmueble']); ?> | E<?php echo (int)$r['estrato']; ?> | <?php echo (int)$r['habitaciones']; ?>H/<?php echo (int)$r['banos']; ?>B
                  <?php $areaVal = (float)($r['area_m2'] ?? 0); ?>
                  <?php if ($areaVal > 0): ?>
                    <div class="small text-muted"><?php echo number_format($areaVal, 2, ',', '.'); ?> m2 (<?php echo h(areaTipoLabelEs((string)($r['area_tipo'] ?? ''))); ?>)</div>
                  <?php endif; ?>
                </td>
                <td><?php echo h(ucfirst((string)$r['temporada'])); ?></td>
                <td class="text-end"><?php echo number_format((float)$r['tarifa_oferta_noche'], 0, ',', '.'); ?></td>
                <td class="text-end"><?php echo number_format((float)$r['tarifa_neta_noche'], 0, ',', '.'); ?></td>
                <td class="text-end"><?php echo number_format((float)$r['ocupacion_observada_pct'], 2, ',', '.') . '%'; ?></td>
                <td>
                  <?php echo h((string)($r['fuente_nombre'] ?? '')); ?>
                  <?php if (trim((string)($r['fuente_url'] ?? '')) !== ''): ?>
                    <div><a href="<?php echo h((string)$r['fuente_url']); ?>" target="_blank" rel="noopener">Abrir</a></div>
                  <?php endif; ?>
                </td>
                <td><?php echo h((string)($r['fecha_captura'] ?? '')); ?></td>
                <td class="text-end">
                  <button type="button" class="btn btn-sm btn-outline-primary js-edit-insumo"
                    data-id="<?php echo (int)$r['id']; ?>"
                    data-zona="<?php echo h((string)$r['zona']); ?>"
                    data-estrato="<?php echo (int)$r['estrato']; ?>"
                    data-tipo="<?php echo h((string)$r['tipo_inmueble']); ?>"
                    data-habitaciones="<?php echo (int)$r['habitaciones']; ?>"
                    data-banos="<?php echo (int)$r['banos']; ?>"
                    data-area-m2="<?php echo number_format((float)($r['area_m2'] ?? 0), 2, '.', ''); ?>"
                    data-amenidades="<?php echo h((string)($r['amenidades'] ?? '')); ?>"
                    data-temporada="<?php echo h((string)$r['temporada']); ?>"
                    data-tarifa-oferta="<?php echo number_format((float)$r['tarifa_oferta_noche'], 2, '.', ''); ?>"
                    data-tarifa-neta="<?php echo number_format((float)$r['tarifa_neta_noche'], 2, '.', ''); ?>"
                    data-ocupacion="<?php echo number_format((float)$r['ocupacion_observada_pct'], 2, '.', ''); ?>"
                    data-fuente-nombre="<?php echo h((string)($r['fuente_nombre'] ?? '')); ?>"
                    data-fuente-url="<?php echo h((string)($r['fuente_url'] ?? '')); ?>"
                    data-fecha="<?php echo h((string)($r['fecha_captura'] ?? '')); ?>"
                    data-notas="<?php echo h((string)($r['notas'] ?? '')); ?>"
                  >Editar</button>
                  <form method="post" class="d-inline">
                    <input type="hidden" name="action" value="delete_insumo">
                    <input type="hidden" name="area_id" value="<?php echo (int)$areaId; ?>">
                    <?php if ($isAreaLocked): ?><input type="hidden" name="lock_area" value="1"><?php endif; ?>
                    <input type="hidden" name="insumo_id" value="<?php echo (int)$r['id']; ?>">
                    <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Eliminar este insumo?');">Eliminar</button>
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
    const form = document.getElementById('insumoForm');
    const submitBtn = document.getElementById('insumo_submit_btn');
    const resetBtn = document.getElementById('insumo_reset_btn');
    const map = {
      id: document.getElementById('insumo_id'),
      zona: document.getElementById('zona'),
      estrato: document.getElementById('estrato'),
      tipo: document.getElementById('tipo_inmueble'),
      habitaciones: document.getElementById('habitaciones'),
      banos: document.getElementById('banos'),
      areaM2: document.getElementById('area_m2'),
      amenidades: document.getElementById('amenidades'),
      temporada: document.getElementById('temporada'),
      tarifaOferta: document.getElementById('tarifa_oferta_noche'),
      tarifaNeta: document.getElementById('tarifa_neta_noche'),
      ocupacion: document.getElementById('ocupacion_observada_pct'),
      fuenteNombre: document.getElementById('fuente_nombre'),
      fuenteUrl: document.getElementById('fuente_url'),
      fecha: document.getElementById('fecha_captura'),
      notas: document.getElementById('notas')
    };

    function resetInsumoForm() {
      if (!form) return;
      form.reset();
      map.id.value = '';
      map.estrato.value = '0';
      map.tipo.value = 'Apartamento';
      map.habitaciones.value = '2';
      map.banos.value = '2';
      map.areaM2.value = '';
      map.temporada.value = 'media';
      map.ocupacion.value = '0';
      submitBtn.textContent = 'Guardar insumo';
      updateAreaTipoHint();
      map.zona.focus();
    }

    function normalizeText(v) {
      return String(v || '').toLowerCase().trim();
    }

    function getAreaTipoLabel(tipoInmueble) {
      const t = normalizeText(tipoInmueble);
      if (t.includes('lote') || t.includes('terreno')) return 'Area terreno';
      if (t.includes('apto') || t.includes('apart')) return 'Area privada';
      return 'Area construida';
    }

    function updateAreaTipoHint() {
      const hint = document.getElementById('area_tipo_hint');
      if (!hint || !map.tipo) return;
      hint.textContent = 'Tipo aplicado: ' + getAreaTipoLabel(map.tipo.value) + '.';
    }

    document.querySelectorAll('.js-edit-insumo').forEach((btn) => {
      btn.addEventListener('click', () => {
        map.id.value = btn.getAttribute('data-id') || '';
        map.zona.value = btn.getAttribute('data-zona') || '';
        map.estrato.value = btn.getAttribute('data-estrato') || '0';
        map.tipo.value = btn.getAttribute('data-tipo') || 'Apartamento';
        map.habitaciones.value = btn.getAttribute('data-habitaciones') || '0';
        map.banos.value = btn.getAttribute('data-banos') || '0';
        map.areaM2.value = btn.getAttribute('data-area-m2') || '';
        map.amenidades.value = btn.getAttribute('data-amenidades') || '';
        map.temporada.value = btn.getAttribute('data-temporada') || 'media';
        map.tarifaOferta.value = btn.getAttribute('data-tarifa-oferta') || '';
        map.tarifaNeta.value = btn.getAttribute('data-tarifa-neta') || '';
        map.ocupacion.value = btn.getAttribute('data-ocupacion') || '0';
        map.fuenteNombre.value = btn.getAttribute('data-fuente-nombre') || '';
        map.fuenteUrl.value = btn.getAttribute('data-fuente-url') || '';
        map.fecha.value = btn.getAttribute('data-fecha') || '';
        map.notas.value = btn.getAttribute('data-notas') || '';
        submitBtn.textContent = 'Actualizar insumo';
        updateAreaTipoHint();
        map.zona.focus();
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
      });
    });

    if (resetBtn) {
      resetBtn.addEventListener('click', resetInsumoForm);
    }
    if (map.tipo) {
      map.tipo.addEventListener('input', updateAreaTipoHint);
      map.tipo.addEventListener('change', updateAreaTipoHint);
    }
    updateAreaTipoHint();
  </script>
</body>
</html>
