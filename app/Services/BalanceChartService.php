<?php

declare(strict_types=1);

namespace App\Services;

final class BalanceChartService
{
  public function rollingYears(int $selectedYear): array
  {
    return range($selectedYear - 4, $selectedYear);
  }

  /** Un corte por anio: mismo mes, o diciembre previo y mes seleccionado actual. */
  public function yearlyCuts(array $snapshots, int $selectedYear, int $selectedMonth, array $monthLabels, bool $annual): array
  {
    $rows = [];
    $empty = array_fill_keys(array_keys($this->metrics([])), null);
    $selectedMonth = max(1, min(12, $selectedMonth));
    foreach ($this->rollingYears($selectedYear) as $year) {
      $month = $annual && $year < $selectedYear ? 12 : $selectedMonth;
      $snapshot = (array)($snapshots[$year][$month] ?? []);
      $values = (array)($snapshot['values'] ?? []);
      $available = $values !== [];
      $metrics = $available ? $this->metrics($values,$snapshot['classes']??[]) : $empty;
      $rows[] = ['year' => $year, 'month' => $month,
        'label' => $year . ' — ' . ($monthLabels[$month] ?? (string)$month) . ($available ? '' : ' (sin datos)'),
        'source' => $snapshot['source'] ?? 'mensual', 'available' => $available,
        'difference' => $available ? round($metrics['activo_total'] - $metrics['pasivo_total'] - $metrics['patrimonio'], 2) : null] + $metrics;
    }
    $datasets = [];
    foreach (['activo_total' => 'Activo total', 'pasivo_total' => 'Pasivo total', 'patrimonio' => 'Patrimonio'] as $key => $label) {
      $datasets[] = ['label' => $label, 'values' => array_column($rows, $key)];
    }
    return ['labels' => array_column($rows, 'label'), 'rows' => $rows, 'datasets' => $datasets];
  }

  /** Totales de cada corte disponible, sin acumular saldos entre meses. */
  public function closingTotals(array $snapshots, int $selectedYear, int $selectedMonth, array $monthLabels): array
  {
    $labels = [];
    $rows = [];
    $datasets = [];
    foreach (['activo_total' => 'Activo total', 'pasivo_total' => 'Pasivo total', 'patrimonio' => 'Patrimonio'] as $key => $label) {
      $datasets[$key] = ['label' => $label, 'values' => []];
    }
    foreach ($this->rollingYears($selectedYear) as $year) {
      for ($month = 1; $month <= ($year === $selectedYear ? max(1, min(12, $selectedMonth)) : 12); $month++) {
        $snapshot = (array)($snapshots[$year][$month] ?? []);
        if ((array)($snapshot['values'] ?? []) === []) {
          continue;
        }
        $metrics = $this->metrics($snapshot['values'],$snapshot['classes']??[]);
        $label = ($monthLabels[$month] ?? (string)$month) . ' ' . $year;
        $labels[] = $label;
        foreach ($datasets as $key => &$dataset) {
          $dataset['values'][] = $metrics[$key];
        }
        unset($dataset);
        $rows[] = ['year' => $year, 'month' => $month, 'label' => $label, 'source' => $snapshot['source'] ?? 'mensual',
          'difference' => round($metrics['activo_total'] - $metrics['pasivo_total'] - $metrics['patrimonio'], 2)] + $metrics;
      }
    }
    return ['labels' => $labels, 'datasets' => array_values($datasets), 'rows' => $rows];
  }

  public function comparison(float $actual, float $previous, float $actualAssets, float $previousAssets): array
  {
    $difference = $actual - $previous;
    return ['vert_actual' => abs($actualAssets) > 0.000001 ? $actual / $actualAssets * 100.0 : null,
      'vert_prev' => abs($previousAssets) > 0.000001 ? $previous / $previousAssets * 100.0 : null,
      'var_abs' => $difference,
      'var_pct' => abs($previous) > 0.000001 ? $difference / abs($previous) * 100.0 : null];
  }

  public function monthlySeries(array $snapshots, array $years, array $monthLabels, array $metrics): array
  {
    $series = [];
    foreach ($metrics as $key => $label) {
      $datasets = [];
      foreach ($years as $year) {
        $values = [];
        $available = [];
        for ($month = 1; $month <= 12; $month++) {
          $snapshot = (array)($snapshots[$year][$month]['values'] ?? []);
          if ($snapshot === []) {
            $values[] = null;
            continue;
          }
          $available[] = $month;
            $values[] = $this->metrics($snapshot,$snapshots[$year][$month]['classes']??[])[$key] ?? null;
        }
        if ($available !== []) {
          $datasets[] = ['year' => $year, 'label' => $label . ' ' . $year . ($available === [12] ? ' (cierre Dic)' : ''), 'values' => $values];
        }
      }
      $series[$key] = ['label' => $label, 'labels' => array_values($monthLabels), 'datasets' => $datasets];
    }
    return $series;
  }

  /** Recibe las cuentas hoja de un solo corte. No ajusta patrimonio ni fuerza cuadre. */
  public function leafValues(array $values): array
  {
    $codes = array_map('strval', array_keys($values));
    sort($codes, SORT_STRING);
    $leaf = [];
    foreach ($codes as $index => $code) {
      $next = $codes[$index + 1] ?? '';
      if ($next !== '' && strlen($next) > strlen($code) && str_starts_with($next, $code)) {
        continue;
      }
      $leaf[$code] = (float)$values[$code];
    }
    return $leaf;
  }

  public function metrics(array $values,array $classes=[]): array
  {
    $values = $this->leafValues($values);
    $sum = static function (array $prefixes) use ($values): float {
      $total = 0.0;
      foreach ($values as $code => $value) {
        foreach ($prefixes as $prefix) {
          if (str_starts_with((string)$code, $prefix)) {
            $total += (float)$value;
            break;
          }
        }
      }
      return round($total, 2);
    };
    $assets = $sum(['1']);
    $bucketService=new BalanceMatrixService();$currentAssets=0.0;$currentLiabilities=0.0;
    foreach($values as$code=>$value){$bucket=$classes[$code]??$bucketService->bucket((string)$code);if($bucket==='AC')$currentAssets+=(float)$value;if($bucket==='PC')$currentLiabilities+=(float)$value;}
    $currentAssets=round($currentAssets,2);$currentLiabilities=round($currentLiabilities,2);
    $liabilities = $sum(['2']);
    return [
      'activo_total' => $assets,
      'activo_corriente' => $currentAssets,
      'activo_no_corriente' => round($assets - $currentAssets, 2),
      'pasivo_total' => $liabilities,
      'pasivo_corriente' => $currentLiabilities,
      'pasivo_no_corriente' => round($liabilities - $currentLiabilities, 2),
      'patrimonio' => $sum(['3']),
      'capital_trabajo' => round($currentAssets - $currentLiabilities, 2),
      'cartera' => $sum(['13']),
      'inventarios' => $sum(['14']),
      'cuentas_por_pagar' => $sum(['22']),
    ];
  }
}
