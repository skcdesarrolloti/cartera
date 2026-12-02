<?php

declare(strict_types=1);

namespace App\Services;

use mysqli;
use Throwable;

final class CuentasCatalogoService
{
  public static function digits(string $value): string
  {
    return preg_replace('/\D+/', '', $value) ?? '';
  }

  public static function normalizeSpaces(string $value): string
  {
    return trim((string)(preg_replace('/\s+/u', ' ', $value) ?? $value));
  }

  public static function majorNameMap(mysqli $db, int $areaId = 0): array
  {
    static $cache = [];

    $cacheKey = (string)$areaId;
    if (isset($cache[$cacheKey])) {
      return $cache[$cacheKey];
    }

    $rows = [];
    try {
      if ($areaId > 0) {
        $query = $db->prepare(
          'SELECT cuenta_mayor, cuenta_aux, nombre
                     FROM cuentas_catalogo
                     WHERE area_id=? AND activo=1
                     ORDER BY id DESC'
        );
        if ($query !== false) {
          $query->bind_param('i', $areaId);
          $query->execute();
          $rows = $query->get_result()->fetch_all(MYSQLI_ASSOC);
          $query->close();
        }
      } else {
        $result = $db->query(
          'SELECT cuenta_mayor, cuenta_aux, nombre
                     FROM cuentas_catalogo
                     WHERE activo=1
                     ORDER BY id DESC'
        );
        if ($result !== false) {
          $rows = $result->fetch_all(MYSQLI_ASSOC);
        }
      }
    } catch (Throwable $e) {
      $rows = [];
    }

    $map = [];
    foreach ($rows as $row) {
      $majorRaw = self::digits((string)($row['cuenta_mayor'] ?? ''));
      $auxRaw = self::digits((string)($row['cuenta_aux'] ?? ''));
      $major = strlen($majorRaw) >= 4 ? substr($majorRaw, 0, 4) : substr($auxRaw, 0, 4);
      $name = self::normalizeSpaces((string)($row['nombre'] ?? ''));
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

  public static function majorName(mysqli $db, int $areaId, string $cuentaMayor): string
  {
    $cuentaMayor = substr(self::digits($cuentaMayor), 0, 4);
    if ($cuentaMayor === '') {
      return '';
    }

    $map = self::majorNameMap($db, $areaId);
    return (string)($map[$cuentaMayor] ?? '');
  }

  public static function majorLabel(mysqli $db, int $areaId, string $cuentaMayor): string
  {
    $cuentaMayor = substr(self::digits($cuentaMayor), 0, 4);
    if ($cuentaMayor === '') {
      return '';
    }

    $name = self::majorName($db, $areaId, $cuentaMayor);
    return $name !== '' ? ($cuentaMayor . ' - ' . $name) : $cuentaMayor;
  }
}
