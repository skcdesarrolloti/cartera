<?php

declare(strict_types=1);

namespace App\Navigation;

final class DashboardNavigationContext
{
  /** Conserva solo filtros de navegación, nunca acciones de carga o guardado. */
  public static function href(string $baseUrl, array $query, ?int $year = null, ?int $month = null, ?int $areaId = null): string
  {
    $params = [];
    foreach (['anio' => $year, 'mes' => $month, 'area_id' => $areaId] as $key => $fallback) {
      $value = $query[$key] ?? $fallback;
      if (!is_scalar($value) || filter_var($value, FILTER_VALIDATE_INT) === false) continue;
      $value = (int)$value;
      if (($key === 'anio' && $value >= 1900 && $value <= 2200)
        || ($key === 'mes' && $value >= 0 && $value <= 12)
        || ($key === 'area_id' && $value > 0)) $params[$key] = $value;
    }
    if(in_array($query['income_profile']??null,['niif','gerencial'],true))$params['income_profile']=$query['income_profile'];
    return $baseUrl . ($params !== [] ? '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986) : '');
  }
}
