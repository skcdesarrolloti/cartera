<?php

declare(strict_types=1);

namespace App\Services;

/** Compara saldos registrados. No infiere asientos ni modifica el patrimonio. */
final class PatrimonioReportService
{
  public function build(array $current, array $opening, array $accountNames = []): array
  {
    $definitions = [
      '31' => 'Capital social', '32' => 'Superavit de capital',
      '33_OBL' => 'Reservas obligatorias', '33_VOL' => 'Reservas voluntarias',
      '34' => 'Revalorizacion del patrimonio', '35' => 'Dividendos o participaciones decretadas',
      '36' => 'Resultado del ejercicio', '37' => 'Resultados de ejercicios anteriores',
      '38' => 'Otros componentes patrimoniales', '39' => 'Ajustes y reclasificaciones patrimoniales',
    ];
    $service = new BalanceChartService();
    $maps = [$service->leafValues((array)($opening['values'] ?? [])), $service->leafValues((array)($current['values'] ?? []))];
    $available = [];
    $groups = [];
    foreach ($maps as $index => $map) {
      $available[$index] = false;
      $groups[$index] = array_fill_keys(array_keys($definitions), 0.0);
      foreach ($map as $code => $value) {
        $code = (string)$code;
        if (!str_starts_with($code, '3')) continue;
        $available[$index] = true;
        $key = substr($code, 0, 2);
        if ($key === '33') $key = str_starts_with($code, '3305') ? '33_OBL' : '33_VOL';
        if (!isset($groups[$index][$key])) {
          $definitions[$key] = 'Componente patrimonial ' . $key;
          $groups[0][$key] = $groups[0][$key] ?? 0.0;
          $groups[1][$key] = $groups[1][$key] ?? 0.0;
        }
        $groups[$index][$key] += (float)$value;
      }
    }
    ksort($definitions, SORT_STRING);
    $accountDetails = array_fill_keys(array_keys($definitions), []);
    $accountCodes = array_unique([...array_keys($maps[0]), ...array_keys($maps[1])]);
    sort($accountCodes, SORT_STRING);
    foreach ($accountCodes as $rawCode) {
      $code = (string)$rawCode;
      if (!str_starts_with($code, '3')) continue;
      $key = substr($code, 0, 2);
      if ($key === '33') $key = str_starts_with($code, '3305') ? '33_OBL' : '33_VOL';
      $presentInitial = array_key_exists($code, $maps[0]);
      $presentFinal = array_key_exists($code, $maps[1]);
      $a = round((float)($maps[0][$code] ?? 0), 2);
      $b = round((float)($maps[1][$code] ?? 0), 2);
      $accountDetails[$key][] = ['cuenta_aux'=>$code,
        'nombre'=>trim((string)($accountNames[$code] ?? '')) ?: 'Cuenta '.$code,
        'saldo_inicial'=>$presentInitial ? $a : null, 'saldo_final'=>$presentFinal ? $b : null,
        'present_initial'=>$presentInitial, 'present_final'=>$presentFinal,
        'variacion_abs'=>$available[0] && $available[1] ? round($b-$a,2) : null];
    }
    $rows = [];
    $initial = $final = $increases = $decreases = 0.0;
    foreach ($definitions as $code => $label) {
      $a = round($groups[0][$code] ?? 0.0, 2);
      $b = round($groups[1][$code] ?? 0.0, 2);
      $delta = round($b - $a, 2);
      $initial += $a; $final += $b;
      $increases += max($delta, 0); $decreases += max(-$delta, 0);
      $rows[] = ['codigo' => (string)$code, 'label' => $label,
        'tooltip' => 'Saldo registrado del componente. El cambio neto no identifica por si solo el tipo de movimiento.',
        'saldo_inicial' => $available[0] ? $a : null, 'saldo_final' => $available[1] ? $b : null,
        'aumentos' => $available[0] && $available[1] ? max($delta, 0) : null,
        'disminuciones' => $available[0] && $available[1] ? max(-$delta, 0) : null,
        'variacion_abs' => $available[0] && $available[1] ? $delta : null,
        'accounts' => $accountDetails[$code] ?? [],
        'variacion_pct' => $available[0] && $available[1] && abs($a) > 0.000001 ? $delta / abs($a) * 100 : null];
    }
    $both = $available[0] && $available[1];
    $equation = static function (array $map) use ($service): ?float {
      foreach (['1', '2', '3'] as $prefix) {
        if (count(array_filter(array_keys($map), static fn($c) => str_starts_with((string)$c, $prefix))) === 0) return null;
      }
      $metrics = $service->metrics($map);
      return round($metrics['activo_total'] - $metrics['pasivo_total'] - $metrics['patrimonio'], 2);
    };
    $balanceDifference = $equation($maps[1]);
    $summary = ['year' => (int)$current['year'], 'compare_year' => (int)$opening['year'],
      'month' => (int)$current['month'], 'opening_month' => (int)$opening['month'],
      'source' => $current['source'], 'opening_source' => $opening['source'],
      'has_current' => $available[1], 'has_opening' => $available[0],
      'saldo_inicial' => $available[0] ? round($initial, 2) : null,
      'saldo_final' => $available[1] ? round($final, 2) : null,
      'aumentos' => $both ? round($increases, 2) : null, 'disminuciones' => $both ? round($decreases, 2) : null,
      'variacion_abs' => $both ? round($final - $initial, 2) : null,
      'variacion_pct' => $both && abs($initial) > 0.000001 ? ($final - $initial) / abs($initial) * 100 : null,
      'resultado_ejercicio' => $available[1] ? round($groups[1]['36'], 2) : null,
      'balance_difference' => $balanceDifference,
      'opening_balance_difference' => $equation($maps[0]),
      'cuadra' => $balanceDifference !== null && abs($balanceDifference) <= 0.01];
    $insights = array_values(array_filter($rows, static fn($r) => $r['variacion_abs'] !== null && abs($r['variacion_abs']) > 0.009));
    usort($insights, static fn($a, $b) => abs($b['variacion_abs']) <=> abs($a['variacion_abs']));
    $insights = array_map(static fn($r) => ['codigo' => $r['codigo'], 'label' => $r['label'],
      'direction' => $r['variacion_abs'] >= 0 ? 'aumento' : 'disminucion', 'variation_abs' => $r['variacion_abs'],
      'variation_pct' => $r['variacion_pct'], 'message' => $r['label'] . ': cambio neto de ' . number_format($r['variacion_abs'], 2, ',', '.')], array_slice($insights, 0, 5));
    return ['summary' => $summary, 'rows' => $rows, 'top_insights' => $insights];
  }

  public function reconcile(array $report, ?float $profit): array
  {
    $s = $report['summary'];
    $balanceProfit = $s['resultado_ejercicio'];
    $report['controls'] = [
      'profit' => $profit, 'balance_profit' => $balanceProfit,
      'profit_difference' => $profit !== null && $balanceProfit !== null ? round($profit - $balanceProfit, 2) : null,
      'other_equity_change' => $s['variacion_abs'] !== null && $balanceProfit !== null ? round($s['variacion_abs'] - $balanceProfit, 2) : null,
    ];
    return $report;
  }
}
