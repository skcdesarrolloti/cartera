<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Request;

final class RequestContextService
{
  public static function resolveAreaId(Request $request, array $areas): int
  {
    $validIds = [];
    foreach ($areas as $area) {
      $id = (int)($area['id'] ?? 0);
      if ($id > 0) {
        $validIds[$id] = true;
      }
    }
    $fallback = $areas !== [] ? (int)($areas[0]['id'] ?? 0) : 0;
    foreach (['area_id', 'default_area_id', 'auto_area_id'] as $key) {
      $candidate = (int)$request->input($key, 0);
      if ($candidate > 0 && isset($validIds[$candidate])) {
        return $candidate;
      }
    }
    return $fallback > 0 && isset($validIds[$fallback]) ? $fallback : 0;
  }

  public static function resolveYear(Request $request, array $availableYears, int $minYear = 1900, int $maxYear = 3000): int
  {
    $safeMinYear = min($minYear, $maxYear);
    $safeMaxYear = max($minYear, $maxYear);
    $validYears = array_values(array_unique(array_filter(
      array_map('intval', $availableYears),
      static fn(int $year): bool => $year >= $safeMinYear && $year <= $safeMaxYear
    )));
    rsort($validYears, SORT_NUMERIC);

    foreach (['anio', 'year'] as $key) {
      $candidate = (int)$request->input($key, 0);
      if ($candidate >= $safeMinYear && $candidate <= $safeMaxYear) {
        return $candidate;
      }
    }
    if ($validYears !== []) {
      return (int)$validYears[0];
    }
    $currentYear = (int)date('Y');
    return self::normalizeIntRange($currentYear, $safeMinYear, $safeMaxYear);
  }

  /**
   * @return array<int,int>
   */
  public static function buildYearOptions(
    array $availableYears,
    int $selectedYear,
    int $pastWindow = 6,
    int $futureWindow = 3,
    int $minYear = 1900,
    int $maxYear = 3000
  ): array {
    $safeMinYear = min($minYear, $maxYear);
    $safeMaxYear = max($minYear, $maxYear);
    $safePastWindow = self::normalizeIntRange($pastWindow, 0, 50);
    $safeFutureWindow = self::normalizeIntRange($futureWindow, 0, 50);
    $currentYear = self::normalizeIntRange((int)date('Y'), $safeMinYear, $safeMaxYear);

    $yearsMap = [];
    foreach ($availableYears as $year) {
      $y = (int)$year;
      if ($y >= $safeMinYear && $y <= $safeMaxYear) {
        $yearsMap[$y] = true;
      }
    }

    for ($offset = -$safePastWindow; $offset <= $safeFutureWindow; $offset++) {
      $candidate = $currentYear + $offset;
      if ($candidate >= $safeMinYear && $candidate <= $safeMaxYear) {
        $yearsMap[$candidate] = true;
      }
    }

    if ($selectedYear >= $safeMinYear && $selectedYear <= $safeMaxYear) {
      $yearsMap[$selectedYear] = true;
    }

    if ($yearsMap === []) {
      $yearsMap[$currentYear] = true;
    }

    $years = array_keys($yearsMap);
    rsort($years, SORT_NUMERIC);
    return array_values(array_map('intval', $years));
  }

  public static function resolveMode(Request $request, string $default = 'resultado'): string
  {
    return self::resolveEnum($request, 'mode', ['resultado', 'presupuesto'], $default);
  }

  public static function resolveIncomeProfile(Request $request, string $default = 'niif'): string
  {
    return self::resolveEnum($request, 'income_profile', ['niif', 'gerencial'], $default);
  }

  public static function resolveTipo(Request $request, string $default = 'ingresos'): string
  {
    return self::resolveEnum($request, 'tipo', ['ingresos', 'gastos', 'balance', 'balance_mensual'], $default);
  }

  public static function resolveGrupo(Request $request, string $default = '41'): string
  {
    $normalizedDefault = preg_replace('/\D+/', '', $default) ?? '';
    return self::resolvePrefix($request, 'grupo', $normalizedDefault, 4);
  }

  public static function resolveTargetField(Request $request, string $default = 'presupuesto'): string
  {
    return self::resolveEnum($request, 'target_field', ['presupuesto', 'resultado'], $default);
  }

  public static function resolveInputEnum(Request $request, string $key, array $allowed, string $default = ''): string
  {
    $fallback = $default !== '' ? $default : (string)($allowed[0] ?? '');
    return self::resolveEnum($request, $key, $allowed, $fallback);
  }

  public static function resolvePrefix(Request $request, string $key = 'prefix', string $default = '', int $maxLength = 4): string
  {
    $safeLength = self::normalizeMaxLength($maxLength, 4, 12);
    $normalizedDefault = preg_replace('/\D+/', '', $default) ?? '';
    $raw = trim((string)$request->input($key, $normalizedDefault));
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if ($digits === '') {
      return substr($normalizedDefault, 0, $safeLength);
    }
    return substr($digits, 0, $safeLength);
  }

  public static function resolveCodigo(Request $request, string $default = '', int $maxLength = 12): string
  {
    $safeLength = self::normalizeMaxLength($maxLength, 12, 24);
    $normalizedDefault = strtoupper(trim($default));
    $raw = strtoupper(trim((string)$request->input('codigo', $normalizedDefault)));
    $clean = preg_replace('/[^A-Z0-9]/', '', $raw) ?? '';
    return substr($clean, 0, $safeLength);
  }

  public static function resolveText(Request $request, string $key, string $default = '', int $maxLength = 200): string
  {
    $safeLength = self::normalizeMaxLength($maxLength, 200, 1000);
    $raw = trim((string)$request->input($key, $default));
    return substr($raw, 0, $safeLength);
  }

  public static function resolvePositiveInt(Request $request, string $key, int $default, int $min = 1, int $max = 1000): int
  {
    $safeDefault = self::normalizeIntRange($default, $min, $max);
    $value = (int)$request->input($key, $safeDefault);
    return self::normalizeIntRange($value, $min, $max);
  }

  private static function resolveEnum(Request $request, string $key, array $allowed, string $default): string
  {
    $candidate = strtolower(trim((string)$request->input($key, $default)));
    $candidate = substr($candidate, 0, 32);
    $normalizedAllowed = [];
    foreach ($allowed as $item) {
      $normalizedAllowed[strtolower(trim((string)$item))] = true;
    }
    $normalizedDefault = strtolower(trim($default));
    if (isset($normalizedAllowed[$candidate])) {
      return $candidate;
    }
    if (isset($normalizedAllowed[$normalizedDefault])) {
      return $normalizedDefault;
    }
    return strtolower(trim((string)($allowed[0] ?? '')));
  }

  private static function normalizeMaxLength(int $length, int $fallback, int $maxAllowed): int
  {
    if ($length <= 0) {
      return $fallback;
    }
    if ($length > $maxAllowed) {
      return $maxAllowed;
    }
    return $length;
  }

  private static function normalizeIntRange(int $value, int $min, int $max): int
  {
    if ($min > $max) {
      return $value;
    }
    if ($value < $min) {
      return $min;
    }
    if ($value > $max) {
      return $max;
    }
    return $value;
  }
}
