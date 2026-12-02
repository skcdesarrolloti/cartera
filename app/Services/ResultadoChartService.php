<?php
declare(strict_types=1);

namespace App\Services;

/** Presentacion de resultados mensuales registrados; nunca convierte acumulados en movimientos. */
final class ResultadoChartService
{
  public const FIELDS = [
    'ingresos_operacionales' => ['resultado_ing_oper'],
    'ingresos_no_operacionales' => ['resultado_ing_no_oper'],
    'ingresos_totales' => ['resultado_ingresos_total'],
    'margen_operativo' => ['resultado_operativo'],
    'egresos_totales' => ['resultado_egresos_oper', 'resultado_gastos_no_oper'],
    'depreciacion_anual' => ['resultado_depreciacion'],
    'financiacion' => ['resultado_intereses'],
    'ganancia_extraordinaria' => ['resultado_extraordinaria'],
    'resultado_antes_impuestos' => ['resultado_antes_impuestos'],
    'impuesto_ganancias' => ['resultado_impuesto'],
    'utilidad_final' => ['resultado_total'],
  ];

  public function value(array $row, string $key): ?float
  {
    if (empty($row['available_metrics'][$key])) return null;
    $total = 0.0;
    foreach (self::FIELDS[$key] ?? [] as $field) $total += (float)($row[$field] ?? 0.0);
    return round($total, 2);
  }

  public function monthly(array $current, array $previous, int $cutoff, array $labels, array $options): array
  {
    $index = static function (array $rows): array {
      $out = [];
      foreach ($rows as $row) $out[(int)$row['mes']] = $row;
      return $out;
    };
    $current = $index($current); $previous = $index($previous); $series = [];
    foreach ($options as $key => $label) {
      $actual = []; $compare = [];
      for ($month = 1; $month <= 12; $month++) {
        $actual[] = $month <= $cutoff ? $this->value($current[$month] ?? [], $key) : null;
        $compare[] = $this->value($previous[$month] ?? [], $key);
      }
      $series[$key] = ['label'=>$label, 'labels'=>array_values($labels), 'resultado_anio'=>$actual, 'resultado_comparar'=>$compare];
    }
    return $series;
  }

  public function yearly(array $history, int $year, int $cutoff, array $labels, array $options): array
  {
    $byYear = [];
    foreach ($history as $row) $byYear[(int)$row['anio']] = $row;
    $series = [];
    foreach ($options as $key => $label) {
      $names = []; $values = []; $coverage = [];
      foreach (range($year - 4, $year) as $y) {
        $end = $y === $year ? $cutoff : 12;
        $value = 0.0; $months = [];
        foreach ($byYear[$y]['monthly_rows'] ?? [] as $row) {
          $month = (int)$row['mes'];
          if ($month < 1 || $month > $end) continue;
          $v = $this->value($row, $key);
          if ($v === null) continue;
          $months[] = $month; $value += $v;
        }
        $names[] = $y . ' — Ene–' . ($labels[$end] ?? $end)
          . ($months === [] ? ' (sin datos)' : (count($months) < $end ? ' (parcial)' : ''));
        $values[] = $months === [] ? null : round($value, 2);
        $coverage[] = $months;
      }
      $series[$key] = ['label'=>$label, 'labels'=>$names, 'resultado'=>$values, 'months'=>$coverage];
    }
    return $series;
  }

  public function growth(?float $actual, ?float $previous): array
  {
    $difference = $actual !== null && $previous !== null ? round($actual - $previous, 2) : null;
    return ['actual'=>$actual, 'previous'=>$previous, 'difference'=>$difference,
      'pct'=>$difference !== null && abs($previous) > 0.000001 ? $difference / abs($previous) * 100.0 : null,
      'status'=>$difference === null ? 'Sin informacion suficiente' : (abs($previous) <= 0.000001 ? 'Base anterior cero: porcentaje N/A' : ($previous < 0 ? 'Base negativa: porcentaje sobre ABS(base)' : 'Comparable'))];
  }

  /** El acumulado exige todos los meses en ambos anios; nunca suma porcentajes. */
  public function monthlyGrowth(array $monthly, int $cutoff): array
  {
    $result = [];
    foreach ($monthly as $key => $series) {
      $points = []; $monthRates = []; $accumRates = [];
      $actualSum = 0.0; $previousSum = 0.0; $actualComplete = true; $previousComplete = true;
      for ($i = 0; $i < 12; $i++) {
        $actual = $i < $cutoff ? ($series['resultado_anio'][$i] ?? null) : null;
        $previous = $series['resultado_comparar'][$i] ?? null;
        $actualComplete = $actualComplete && $actual !== null;
        $previousComplete = $previousComplete && $previous !== null;
        if ($actual !== null) $actualSum += $actual;
        if ($previous !== null) $previousSum += $previous;
        $month = $this->growth($actual, $previous);
        $accum = $this->growth($actualComplete ? round($actualSum, 2) : null, $previousComplete ? round($previousSum, 2) : null);
        if ($i >= $cutoff) $month['status'] = $accum['status'] = 'Posterior al corte seleccionado';
        elseif (!$actualComplete || !$previousComplete) $accum['status'] = 'Acumulado incompleto: faltan meses en uno o ambos anios';
        $points[] = ['month'=>$i+1, 'monthly'=>$month, 'accumulated'=>$accum];
        $monthRates[] = $month['pct']; $accumRates[] = $accum['pct'];
      }
      $result[$key] = ['label'=>$series['label'], 'labels'=>$series['labels'], 'monthly'=>$monthRates, 'accumulated'=>$accumRates, 'points'=>$points];
    }
    return $result;
  }

  /** Cinco tasas anuales necesitan seis anios fuente; el anio actual usa el mismo corte en su base. */
  public function yearlyGrowth(array $history, int $year, int $cutoff, array $labels, array $options): array
  {
    $byYear = [];
    foreach ($history as $row) {
      foreach ($row['monthly_rows'] ?? [] as $month) $byYear[(int)$row['anio']][(int)$month['mes']] = $month;
    }
    $result = [];
    foreach ($options as $key => $label) {
      $names = []; $rates = []; $points = [];
      foreach (range($year - 4, $year) as $y) {
        $end = $y === $year ? $cutoff : 12;
        $actual = 0.0; $previous = 0.0; $actualMonths = []; $previousMonths = [];
        for ($m = 1; $m <= $end; $m++) {
          $a = $this->value($byYear[$y][$m] ?? [], $key);
          $p = $this->value($byYear[$y-1][$m] ?? [], $key);
          if ($a !== null) { $actual += $a; $actualMonths[] = $m; }
          if ($p !== null) { $previous += $p; $previousMonths[] = $m; }
        }
        $point = $this->growth(count($actualMonths) === $end ? round($actual, 2) : null, count($previousMonths) === $end ? round($previous, 2) : null);
        $period = 'Ene–' . ($labels[$end] ?? $end);
        $point += ['year'=>$y, 'previous_year'=>$y-1, 'actual_period'=>$period.' '.$y, 'previous_period'=>$period.' '.($y-1),
          'actual_months'=>$actualMonths, 'previous_months'=>$previousMonths, 'expected_months'=>$end];
        if (count($actualMonths) !== $end || count($previousMonths) !== $end) $point['status'] = 'Periodo incompleto: '.$y.' ('.count($actualMonths).'/'.$end.') y '.($y-1).' ('.count($previousMonths).'/'.$end.')';
        $names[] = $y . ($y === $year ? ' · '.$period : '');
        $rates[] = $point['pct']; $points[] = $point;
      }
      $result[$key] = ['label'=>$label, 'labels'=>$names, 'values'=>$rates, 'points'=>$points];
    }
    return $result;
  }
}
