<?php

declare(strict_types=1);

namespace App\Services;

final class FinancialAreaScopeService
{
  /**
   * @param array<int, array<string, mixed>> $areas
   * @return array<int, array<string, mixed>>
   */
  public static function onlyFinancialArea(array $areas): array
  {
    if ($areas === []) {
      return [];
    }

    foreach ($areas as $area) {
      $name = self::normalize((string)($area['nombre'] ?? ''));
      if ($name !== '' && str_contains($name, 'gestion') && str_contains($name, 'financ')) {
        return [$area];
      }
    }

    foreach ($areas as $area) {
      if ((int)($area['id'] ?? 0) === 1) {
        return [$area];
      }
    }

    return [reset($areas)];
  }

  /**
   * @param array<int, array<string, mixed>> $areas
   */
  public static function forcedAreaId(array $areas): int
  {
    $only = self::onlyFinancialArea($areas);
    if ($only === []) {
      return 1;
    }
    return max(1, (int)($only[0]['id'] ?? 1));
  }

  /** Impide aplicar un formulario antiguo de otra gestión al destino financiero. */
  public static function assertDestination(mixed $requestedAreaId, int $financialAreaId): void
  {
    if (!is_scalar($requestedAreaId) || (string)$requestedAreaId !== (string)$financialAreaId) {
      throw new \InvalidArgumentException('El formulario corresponde a otra área. No se guardó nada. Vuelve a abrir esta pantalla en Gestión Financiera y revisa el archivo antes de cargarlo.');
    }
  }

  private static function normalize(string $value): string
  {
    $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    if (!is_string($ascii) || $ascii === '') {
      $ascii = $value;
    }
    $ascii = strtolower($ascii);
    return trim((string)(preg_replace('/[^a-z0-9]+/', ' ', $ascii) ?? $ascii));
  }
}

