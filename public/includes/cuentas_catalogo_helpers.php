<?php
declare(strict_types=1);

if (defined('CUENTAS_CATALOGO_HELPERS_LOADED')) {
    return;
}
define('CUENTAS_CATALOGO_HELPERS_LOADED', true);

function cuentasCatalogoDigits(string $value): string
{
    return preg_replace('/\D+/', '', $value) ?? '';
}

function cuentasCatalogoNormSpaces(string $value): string
{
    $value = trim((string)(preg_replace('/\s+/u', ' ', $value) ?? $value));
    return $value;
}

function cuentasCatalogoMajorNameMap(mysqli $db, int $areaId = 0): array
{
    static $cache = [];

    $cacheKey = (string)$areaId;
    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }

    $rows = [];
    try {
        if ($areaId > 0) {
            $q = $db->prepare(
                'SELECT cuenta_mayor, cuenta_aux, nombre
                 FROM cuentas_catalogo
                 WHERE area_id=? AND activo=1
                 ORDER BY id DESC'
            );
            $q->bind_param('i', $areaId);
            $q->execute();
            $rows = $q->get_result()->fetch_all(MYSQLI_ASSOC);
            $q->close();
        } else {
            $rows = $db->query(
                'SELECT cuenta_mayor, cuenta_aux, nombre
                 FROM cuentas_catalogo
                 WHERE activo=1
                 ORDER BY id DESC'
            )->fetch_all(MYSQLI_ASSOC);
        }
    } catch (Throwable $e) {
        $rows = [];
    }

    $map = [];
    foreach ($rows as $row) {
        $majorRaw = cuentasCatalogoDigits((string)($row['cuenta_mayor'] ?? ''));
        $auxRaw = cuentasCatalogoDigits((string)($row['cuenta_aux'] ?? ''));
        $major = strlen($majorRaw) >= 4 ? substr($majorRaw, 0, 4) : substr($auxRaw, 0, 4);
        $name = cuentasCatalogoNormSpaces((string)($row['nombre'] ?? ''));
        if ($major === '' || $name === '') {
            continue;
        }

        if ($auxRaw === $major || strlen($auxRaw) <= 4) {
            $map[$major] = mb_strtoupper($name, 'UTF-8');
        }
    }

    $cache[$cacheKey] = $map;
    return $map;
}

function cuentasCatalogoMajorName(mysqli $db, int $areaId, string $cuentaMayor): string
{
    $cuentaMayor = substr(cuentasCatalogoDigits($cuentaMayor), 0, 4);
    if ($cuentaMayor === '') {
        return '';
    }

    $map = cuentasCatalogoMajorNameMap($db, $areaId);
    return (string)($map[$cuentaMayor] ?? '');
}

function cuentasCatalogoMajorLabel(mysqli $db, int $areaId, string $cuentaMayor): string
{
    $cuentaMayor = substr(cuentasCatalogoDigits($cuentaMayor), 0, 4);
    if ($cuentaMayor === '') {
        return '';
    }

    $name = cuentasCatalogoMajorName($db, $areaId, $cuentaMayor);
    return $name !== '' ? ($cuentaMayor . ' - ' . $name) : $cuentaMayor;
}
