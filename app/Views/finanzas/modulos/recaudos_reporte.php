<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
$totals = (array)($report['totals'] ?? []);
$monthlyRows = (array)($report['monthly_rows'] ?? []);
$indicatorRows = (array)($report['indicator_rows'] ?? []);
$indicatorMonthlyCharts = (array)($report['indicator_monthly_charts'] ?? []);
$indicatorYearlyCharts = (array)($report['indicator_yearly_charts'] ?? []);
$monthlyTotalsChart = (array)($report['monthly_totals_chart'] ?? []);
$selectedYearHasData = (bool)($report['selected_year_has_data'] ?? false);
$compareYearHasData = (bool)($report['compare_year_has_data'] ?? false);
$matchedIndicators = (array)($report['matched_indicators'] ?? []);
$collectionKpiRows = (array)($report['collection_kpi_rows'] ?? []);
$collectionSummaryRows = (array)($report['collection_summary_rows'] ?? []);
$collectionMonthlyRows = (array)($report['collection_monthly_rows'] ?? []);
$collectionYearlyCharts = (array)($report['collection_yearly_charts'] ?? []);
$collectionMonthlyCharts = (array)($report['collection_monthly_charts'] ?? []);
$collectionHasData = (bool)($report['collection_has_data'] ?? false);
$hasData = (bool)($report['has_data'] ?? false);
$matchingYears = array_values(array_unique(array_map('intval', (array)($report['matching_years'] ?? []))));
sort($matchingYears, SORT_NUMERIC);
$matchingIndicatorsAllYears = array_values(array_map(
  static fn($value): string => trim((string)$value),
  (array)($report['matching_indicators_all_years'] ?? [])
));
$matchingIndicatorsAllYears = array_values(array_filter($matchingIndicatorsAllYears, static fn(string $value): bool => $value !== ''));
$autoYearMessage = trim((string)($report['auto_year_message'] ?? ''));
$expectedIndicators = array_values(array_map('strval', (array)($report['expected_indicators'] ?? [])));
$uiDefaults = (array)($report['ui_defaults'] ?? []);
$uiMessage = trim((string)($report['ui_message'] ?? ''));
$selectedMonth = max(0, min(12, (int)($report['selected_month'] ?? 0)));
$selectedIndicatorFocus = trim((string)($report['selected_indicator_focus'] ?? ''));
$monthLabels = [
  1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun',
  7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
];
$weightCumpl = isset($_GET['w_cumpl']) ? (float)$_GET['w_cumpl'] : (float)($uiDefaults['w_cumpl'] ?? 50.0);
$weightCrec = isset($_GET['w_crec']) ? (float)$_GET['w_crec'] : (float)($uiDefaults['w_crec'] ?? 30.0);
$weightCob = isset($_GET['w_cob']) ? (float)$_GET['w_cob'] : (float)($uiDefaults['w_cob'] ?? 20.0);
$weightCumpl = max(0.0, min(100.0, $weightCumpl));
$weightCrec = max(0.0, min(100.0, $weightCrec));
$weightCob = max(0.0, min(100.0, $weightCob));
$weightSum = $weightCumpl + $weightCrec + $weightCob;
if ($weightSum <= 0.000001) {
  $weightCumpl = 50.0;
  $weightCrec = 30.0;
  $weightCob = 20.0;
  $weightSum = 100.0;
}
$metaEfectividad = isset($_GET['meta_efectividad']) ? (float)$_GET['meta_efectividad'] : (float)($uiDefaults['meta_efectividad'] ?? 95.0);
$metaCobertura = isset($_GET['meta_cobertura']) ? (float)$_GET['meta_cobertura'] : (float)($uiDefaults['meta_cobertura'] ?? 1.50);
$metaSaldoFact = isset($_GET['meta_saldo_fact']) ? (float)$_GET['meta_saldo_fact'] : (float)($uiDefaults['meta_saldo_fact'] ?? 50.0);
$metaEfectividad = max(0.0, min(999.0, $metaEfectividad));
$metaCobertura = max(0.0, min(999.0, $metaCobertura));
$metaSaldoFact = max(0.0, min(999.0, $metaSaldoFact));
$indicatorMonthlyChartsToShow = $indicatorMonthlyCharts;
$normalizeLabels = static function (array $values): array {
  return array_map(
    static fn($value): string => trim((string)$value),
    array_values($values)
  );
};
$normalizeNumericSeries = static function (array $values): array {
  return array_map(
    static fn($value): float => round((float)$value, 6),
    array_values($values)
  );
};
if ($monthlyTotalsChart !== [] && $collectionMonthlyCharts === [] && $indicatorMonthlyCharts !== []) {
  $indicatorMonthlyChartsToShow = array_values(array_filter(
    $indicatorMonthlyCharts,
    static function (array $chart) use ($monthlyTotalsChart, $normalizeLabels, $normalizeNumericSeries): bool {
      $sameLabels = $normalizeLabels((array)($chart['labels'] ?? [])) === $normalizeLabels((array)($monthlyTotalsChart['labels'] ?? []));
      $sameResultadoAnio = $normalizeNumericSeries((array)($chart['resultado_anio'] ?? [])) === $normalizeNumericSeries((array)($monthlyTotalsChart['resultado_anio'] ?? []));
      $samePresupuestoAnio = $normalizeNumericSeries((array)($chart['presupuesto_anio'] ?? [])) === $normalizeNumericSeries((array)($monthlyTotalsChart['presupuesto_anio'] ?? []));
      $sameResultadoComparar = $normalizeNumericSeries((array)($chart['resultado_comparar'] ?? [])) === $normalizeNumericSeries((array)($monthlyTotalsChart['resultado_comparar'] ?? []));

      $resultShare = isset($chart['participacion_resultado_pct']) ? (float)$chart['participacion_resultado_pct'] : null;
      $budgetShare = isset($chart['participacion_presupuesto_pct']) ? (float)$chart['participacion_presupuesto_pct'] : null;
      $isFullParticipation = $resultShare !== null
        && $budgetShare !== null
        && abs($resultShare - 100.0) <= 0.01
        && abs($budgetShare - 100.0) <= 0.01;

      $isDuplicate = ($sameLabels && $sameResultadoAnio && $samePresupuestoAnio && $sameResultadoComparar) || $isFullParticipation;
      return !$isDuplicate;
    }
  ));
}
$comboSeriesMap = [];
$addComboSeries = static function (array &$target, string $name, array $labels, array $resultYear, array $budgetYear, array $resultCompare, array $budgetCompare = []): void {
  $safeName = trim($name);
  if ($safeName === '' || $labels === []) {
    return;
  }
  $target[$safeName] = [
    'labels' => array_values($labels),
    'resultado_anio' => array_values($resultYear),
    'presupuesto_anio' => array_values($budgetYear),
    'resultado_comparar' => array_values($resultCompare),
    'presupuesto_comparar' => array_values($budgetCompare),
  ];
};
if ($monthlyTotalsChart !== []) {
  $addComboSeries(
    $comboSeriesMap,
    (string)($monthlyTotalsChart['title'] ?? 'Total mensual consolidado'),
    (array)($monthlyTotalsChart['labels'] ?? []),
    (array)($monthlyTotalsChart['resultado_anio'] ?? []),
    (array)($monthlyTotalsChart['presupuesto_anio'] ?? []),
    (array)($monthlyTotalsChart['resultado_comparar'] ?? []),
    (array)($monthlyTotalsChart['presupuesto_comparar'] ?? [])
  );
}
foreach ($indicatorMonthlyChartsToShow as $chart) {
  $addComboSeries(
    $comboSeriesMap,
    (string)($chart['indicador'] ?? $chart['key'] ?? 'Indicador'),
    (array)($chart['labels'] ?? []),
    (array)($chart['resultado_anio'] ?? []),
    (array)($chart['presupuesto_anio'] ?? []),
    (array)($chart['resultado_comparar'] ?? []),
    (array)($chart['presupuesto_comparar'] ?? [])
  );
}
foreach ($collectionMonthlyCharts as $chart) {
  $addComboSeries(
    $comboSeriesMap,
    (string)($chart['title'] ?? $chart['key'] ?? 'Serie'),
    (array)($chart['labels'] ?? []),
    (array)($chart['resultado_anio'] ?? []),
    (array)($chart['presupuesto_anio'] ?? []),
    (array)($chart['resultado_comparar'] ?? []),
    (array)($chart['presupuesto_comparar'] ?? [])
  );
}
$comboSeriesNames = array_keys($comboSeriesMap);
$trendSeriesNames = array_values(array_filter(
  $comboSeriesNames,
  static fn(string $name): bool => stripos($name, 'Total mensual consolidado') === false
));
if ($trendSeriesNames === []) {
  $trendSeriesNames = $comboSeriesNames;
}
$comboSeriesDefaultA = (string)($uiDefaults['combo_series_a'] ?? '');
$comboMetricDefaultA = (string)($uiDefaults['combo_metric_a'] ?? 'resultado_anio');
$comboSeriesDefaultB = (string)($uiDefaults['combo_series_b'] ?? '');
$comboMetricDefaultB = (string)($uiDefaults['combo_metric_b'] ?? 'resultado_anio');
$comboSeriesDefaultC = (string)($uiDefaults['combo_series_c'] ?? '');
$comboMetricDefaultC = (string)($uiDefaults['combo_metric_c'] ?? 'resultado_anio');
$formatMoney = static fn(float $value): string => number_format($value, 2, ',', '.');
$formatPct = static fn(?float $value): string => $value === null ? 'N/A' : number_format($value, 2, ',', '.') . '%';
$formatPp = static fn(?float $value): string => $value === null ? 'N/A' : number_format($value, 2, ',', '.') . ' p.p.';
$formatTimes = static fn(?float $value): string => $value === null ? 'N/A' : number_format($value, 2, ',', '.') . 'x';
$formatValueByUnit = static function (?float $value, string $unit) use ($formatPct, $formatTimes): string {
  $normalized = strtolower(trim($unit));
  if ($normalized === 'veces' || $normalized === 'x') {
    return $formatTimes($value);
  }
  return $formatPct($value);
};
$formatDeltaByUnit = static function (?float $value, string $unit) use ($formatPp, $formatTimes): string {
  $normalized = strtolower(trim($unit));
  if ($normalized === 'veces' || $normalized === 'x') {
    return $formatTimes($value);
  }
  return $formatPp($value);
};
$kpiTargets = [
  'EFECTIVIDAD_RECAUDO_PCT' => [
    'meta_mes' => $metaEfectividad,
    'meta_anio' => $metaEfectividad,
    'direction' => 'up',
    'label' => '>= ' . number_format($metaEfectividad, 2, ',', '.') . '%',
  ],
  'COBERTURA_RECAUDO_CARTERA_PCT' => [
    'meta_mes' => $metaCobertura,
    'meta_anio' => $metaCobertura,
    'direction' => 'up',
    'label' => '>= ' . number_format($metaCobertura, 2, ',', '.') . 'x',
  ],
  'SALDO_CARTERA_SOBRE_FACTURACION_PCT' => [
    'meta_mes' => $metaSaldoFact,
    'meta_anio' => $metaSaldoFact,
    'direction' => 'down',
    'label' => '<= ' . number_format($metaSaldoFact, 2, ',', '.') . '%',
  ],
];
$kpiGoalCompliance = static function (?float $actual, ?float $target, string $direction): ?float {
  if ($actual === null || $target === null || abs($target) <= 0.000001) {
    return null;
  }
  if ($direction === 'down') {
    if (abs($actual) <= 0.000001) {
      return 100.0;
    }
    return ($target / abs($actual)) * 100.0;
  }
  return ($actual / $target) * 100.0;
};
$kpiGoalStatusClass = static function (?float $compliance): string {
  if ($compliance === null) {
    return 'kpi-neutral';
  }
  if ($compliance >= 100.0) {
    return 'kpi-ok';
  }
  if ($compliance >= 90.0) {
    return 'kpi-warn';
  }
  return 'kpi-risk';
};
$complianceClass = static function (?float $value): string {
  if ($value === null) {
    return '';
  }
  if ($value >= 100.0) {
    return 'table-success';
  }
  if ($value >= 90.0) {
    return 'table-warning';
  }
  return 'table-danger';
};
$indicatorDisplay = static function (string $value): string {
  $normalized = strtoupper(trim($value));
  if (str_contains($normalized, 'FACTURACION NUEVOS NEGOCIOS')) {
    return 'Nuevos Negocios';
  }
  if (str_contains($normalized, 'FACTURACION ARRENDATARIOS')) {
    return 'Facturacion Arrendatarios';
  }
  return $value;
};
$summaryRowsForDisplay = $collectionSummaryRows;
if ($expectedIndicators !== [] && $indicatorRows !== [] && $indicatorMonthlyChartsToShow !== []) {
  $summaryChartByName = [];
  foreach ($indicatorMonthlyChartsToShow as $chart) {
    $rawName = trim((string)($chart['indicador'] ?? $chart['title'] ?? $chart['key'] ?? ''));
    if ($rawName === '') {
      continue;
    }
    $summaryChartByName[$rawName] = (array)$chart;
  }
  $summaryRowByName = [];
  foreach ($indicatorRows as $row) {
    $rawName = trim((string)($row['indicador'] ?? ''));
    if ($rawName === '') {
      continue;
    }
    $summaryRowByName[$rawName] = (array)$row;
  }
  $normalizeName = static function (string $value): string {
    $value = trim($value);
    if ($value === '') {
      return '';
    }
    $ascii = function_exists('iconv') ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) : false;
    if (is_string($ascii) && $ascii !== '') {
      $value = $ascii;
    }
    $value = strtoupper($value);
    $value = preg_replace('/[^A-Z0-9 ]+/', ' ', $value) ?? '';
    $value = preg_replace('/\s+/', ' ', $value) ?? '';
    return trim($value);
  };
  $summaryAliases = [
    'Recaudos Totales' => ['RECAUDOS TOTALES', 'RECAUDO TOTAL'],
    'Facturacion Arrendatarios' => ['FACTURACION ARRENDATARIOS', 'FACTURADO ARRENDATARIOS', 'FACTURACION TOTAL'],
    'Facturacion Nuevos Negocios' => ['FACTURACION NUEVOS NEGOCIOS', 'NUEVOS NEGOCIOS'],
    'Saldos de Cartera' => ['SALDOS DE CARTERA', 'SALDO CARTERA', 'CARTERA'],
    'Ingresos por Incumplimiento de Contrato' => ['INGRESOS POR INCUMPLIMIENTO DE CONTRATO', 'INCUMPLIMIENTO DE CONTRATO', 'INCUMPLIMIENTO CONTRATO'],
    'Recobros a la Aseguradora' => ['AFIANZADORA', 'AFIANZADORAS', 'RECOBRO', 'RECOBRADOS'],
    'Recaudos Primera Fecha' => ['RECAUDOS PRIMERA FECHA', 'RECAUDO PRIMERA FECHA', 'PRIMERA FECHA'],
    'Recaudos Segunda Fecha' => ['RECAUDOS SEGUNDA FECHA', 'RECAUDO SEGUNDA FECHA', 'SEGUNDA FECHA'],
    'Recaudos Tercera Fecha' => ['RECAUDOS TERCERA FECHA', 'RECAUDO TERCERA FECHA', 'TERCERA FECHA'],
    'Recaudos Cuarta Fecha' => ['RECAUDOS CUARTA FECHA', 'RECAUDO CUARTA FECHA', 'CUARTA FECHA'],
  ];
  $monthToIdx = ['ENE' => 1, 'FEB' => 2, 'MAR' => 3, 'ABR' => 4, 'MAY' => 5, 'JUN' => 6, 'JUL' => 7, 'AGO' => 8, 'SEP' => 9, 'OCT' => 10, 'NOV' => 11, 'DIC' => 12];
  $valueAt = static function (array $series, int $month): float {
    $idx = $month - 1;
    return ($idx >= 0 && $idx < count($series)) ? (float)$series[$idx] : 0.0;
  };
  $sumUntil = static function (array $series, int $month): float {
    if ($month <= 0) {
      return 0.0;
    }
    $slice = array_slice(array_values($series), 0, $month);
    return array_sum(array_map('floatval', $slice));
  };
  $safePct = static function (float $num, float $den): ?float {
    return abs($den) > 0.000001 ? (($num / $den) * 100.0) : null;
  };
  $growthPct = static function (float $current, float $previous): ?float {
    return abs($previous) > 0.000001 ? ((($current - $previous) / abs($previous)) * 100.0) : null;
  };
  $candidatePairs = [];
  foreach ($summaryRowByName as $name => $row) {
    $candidatePairs[] = ['name' => $name, 'norm' => $normalizeName((string)$name), 'row' => $row];
  }
  $candidateCharts = [];
  foreach ($summaryChartByName as $name => $chart) {
    $candidateCharts[] = ['name' => $name, 'norm' => $normalizeName((string)$name), 'chart' => $chart];
  }
  $finalRows = [];
  foreach ($expectedIndicators as $expectedName) {
    $aliases = array_map($normalizeName, (array)($summaryAliases[$expectedName] ?? [$expectedName]));
    $matchedRow = null;
    foreach ($candidatePairs as $candidate) {
      foreach ($aliases as $alias) {
        if ($alias !== '' && (str_contains($candidate['norm'], $alias) || str_contains($alias, $candidate['norm']))) {
          $matchedRow = (array)$candidate['row'];
          break 2;
        }
      }
    }
    $matchedChart = null;
    foreach ($candidateCharts as $candidate) {
      foreach ($aliases as $alias) {
        if ($alias !== '' && (str_contains($candidate['norm'], $alias) || str_contains($alias, $candidate['norm']))) {
          $matchedChart = (array)$candidate['chart'];
          break 2;
        }
      }
    }
    $monthLabel = trim((string)($matchedRow['mes_corte_label'] ?? 'N/A'));
    $monthIdx = (int)($monthToIdx[strtoupper($monthLabel)] ?? 0);
    $resultYearSeries = (array)($matchedChart['resultado_anio'] ?? []);
    $budgetYearSeries = (array)($matchedChart['presupuesto_anio'] ?? []);
    $resultCompareSeries = (array)($matchedChart['resultado_comparar'] ?? []);
    if ($monthIdx <= 0 && $resultYearSeries !== []) {
      for ($i = count($resultYearSeries) - 1; $i >= 0; $i--) {
        if (abs((float)$resultYearSeries[$i]) > 0.000001) {
          $monthIdx = $i + 1;
          break;
        }
      }
      if ($monthIdx <= 0) {
        for ($i = count($budgetYearSeries) - 1; $i >= 0; $i--) {
          if (abs((float)$budgetYearSeries[$i]) > 0.000001) {
            $monthIdx = $i + 1;
            break;
          }
        }
      }
      $labels = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];
      $monthLabel = $monthIdx > 0 ? (string)($labels[$monthIdx] ?? 'N/A') : 'N/A';
    }
    $mesAnio = $valueAt($resultYearSeries, $monthIdx);
    $mesPres = $valueAt($budgetYearSeries, $monthIdx);
    $mesComp = $valueAt($resultCompareSeries, $monthIdx);
    $acumAnio = $sumUntil($resultYearSeries, $monthIdx);
    $acumPres = $sumUntil($budgetYearSeries, $monthIdx);
    $acumComp = $sumUntil($resultCompareSeries, $monthIdx);
    $finalRows[] = [
      'nombre' => $expectedName,
      'acum_label' => 'Acum.',
      'mes_corte_label' => $monthLabel,
      'mes_anio_valor' => $mesAnio,
      'mes_anio_presupuesto' => $mesPres,
      'cumplimiento_mes_pct' => $safePct($mesAnio, $mesPres),
      'mes_comparar_valor' => $mesComp,
      'crecimiento_mes_pct' => $growthPct($mesAnio, $mesComp),
      'acum_anio_valor' => $acumAnio,
      'acum_anio_presupuesto' => $acumPres,
      'cumplimiento_acum_pct' => $safePct($acumAnio, $acumPres),
      'acum_comparar_valor' => $acumComp,
      'crecimiento_acum_pct' => $growthPct($acumAnio, $acumComp),
    ];
  }
  if ($finalRows !== []) {
    $summaryRowsForDisplay = $finalRows;
  }
}
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h($title); ?></title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
  <style>
    .chart-shell {
      height: 280px;
    }

    .chart-shell.chart-shell-sm {
      height: 240px;
    }
    .kpi-chip {
      border-radius: 999px;
      padding: 0.2rem 0.65rem;
      font-size: 0.75rem;
      font-weight: 600;
      display: inline-block;
    }
    .kpi-ok { background: #d1e7dd; color: #0f5132; }
    .kpi-warn { background: #fff3cd; color: #664d03; }
    .kpi-risk { background: #f8d7da; color: #842029; }
    .kpi-neutral { background: #e9ecef; color: #495057; }
  </style>
</head>

<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h4 m-0"><?php echo $h($title); ?></h1>
      <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/subidas/otros-indicadores-mensual')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>">Subir otros indicadores</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h(\App\Navigation\DashboardNavigationContext::href($url('finanzas/dashboard'), $_GET, isset($selectedYear) ? (int)$selectedYear : null, isset($selectedMonth) ? (int)$selectedMonth : null, isset($selectedAreaId) ? (int)$selectedAreaId : null)); ?>">Dashboard</a>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <p class="mb-2"><?php echo $h($summary); ?></p>
        <form method="get" class="row g-3 align-items-end">
          <input type="hidden" name="save_config" id="save-config-flag" value="0">
          <input type="hidden" name="combo_series_a" id="save-combo-series-a" value="">
          <input type="hidden" name="combo_metric_a" id="save-combo-metric-a" value="">
          <input type="hidden" name="combo_series_b" id="save-combo-series-b" value="">
          <input type="hidden" name="combo_metric_b" id="save-combo-metric-b" value="">
          <input type="hidden" name="combo_series_c" id="save-combo-series-c" value="">
          <input type="hidden" name="combo_metric_c" id="save-combo-metric-c" value="">
          <input type="hidden" name="indicador_focus" value="<?php echo $h($selectedIndicatorFocus); ?>">
          <div class="col-md-4">
            <label class="form-label">Area</label>
            <select class="form-select" name="area_id" required>
              <?php foreach ($areas as $area): ?>
                <?php $areaId = (int)($area['id'] ?? 0); ?>
                <option value="<?php echo $areaId; ?>" <?php echo $areaId === (int)$selectedAreaId ? 'selected' : ''; ?>>
                  <?php echo $h((string)($area['nombre'] ?? '')); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Anio actual</label>
            <select class="form-select" name="anio" id="anioActualSelect">
              <?php foreach ($yearOptions as $year): ?>
                <option value="<?php echo (int)$year; ?>" <?php echo (int)$year === (int)$selectedYear ? 'selected' : ''; ?>><?php echo (int)$year; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Anio comparar</label>
            <select class="form-select" name="anio_comparar" id="anioCompararSelect">
              <?php foreach ($yearOptions as $year): ?>
                <option value="<?php echo (int)$year; ?>" <?php echo (int)$year === (int)$selectedCompareYear ? 'selected' : ''; ?>><?php echo (int)$year; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Mes</label>
            <select class="form-select" name="mes">
              <option value="0" <?php echo $selectedMonth === 0 ? 'selected' : ''; ?>>Todos</option>
              <?php foreach ($monthLabels as $monthNum => $monthLabel): ?>
                <option value="<?php echo (int)$monthNum; ?>" <?php echo $selectedMonth === (int)$monthNum ? 'selected' : ''; ?>><?php echo $h($monthLabel); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <button class="btn btn-primary w-100">Actualizar</button>
          </div>
          <div class="col-md-2">
            <button type="button" class="btn btn-outline-success w-100" id="save-config-btn">Guardar config</button>
          </div>
          <?php if ($collectionSummaryRows !== []): ?>
            <div class="col-md-12"><hr class="my-1"></div>
            <div class="col-md-2">
              <label class="form-label">Peso cumplimiento</label>
              <input class="form-control" type="number" step="1" min="0" max="100" name="w_cumpl" value="<?php echo $h((string)$weightCumpl); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Peso crecimiento</label>
              <input class="form-control" type="number" step="1" min="0" max="100" name="w_crec" value="<?php echo $h((string)$weightCrec); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Peso cobertura</label>
              <input class="form-control" type="number" step="1" min="0" max="100" name="w_cob" value="<?php echo $h((string)$weightCob); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Meta efectividad %</label>
              <input class="form-control" type="number" step="0.01" min="0" max="999" name="meta_efectividad" value="<?php echo $h((string)$metaEfectividad); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Meta cobertura (x)</label>
              <input class="form-control" type="number" step="0.01" min="0" max="999" name="meta_cobertura" value="<?php echo $h((string)$metaCobertura); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Meta saldo/fact %</label>
              <input class="form-control" type="number" step="0.01" min="0" max="999" name="meta_saldo_fact" value="<?php echo $h((string)$metaSaldoFact); ?>">
            </div>
          <?php endif; ?>
        </form>
        <?php if ($uiMessage !== ''): ?>
          <div class="alert alert-success mt-3 mb-0"><?php echo $h($uiMessage); ?></div>
        <?php endif; ?>
        <?php if ($autoYearMessage !== ''): ?>
          <div class="alert alert-info mt-3 mb-0"><?php echo $h($autoYearMessage); ?></div>
        <?php endif; ?>
        <?php if(($saldoSource??null)!==null):$saldoMonths=[1=>'enero',2=>'febrero',3=>'marzo',4=>'abril',5=>'mayo',6=>'junio',7=>'julio',8=>'agosto',9=>'septiembre',10=>'octubre',11=>'noviembre',12=>'diciembre'];$saldoSourceUrl=$url('finanzas/recaudos/saldo-cartera').'?'.http_build_query(['area_id'=>$saldoSource['area_id'],'anio'=>$saldoSource['year'],'anio_comparar'=>$saldoSource['year']-1,'mes'=>$saldoSource['month']]); ?>
          <div class="alert <?php echo $selectedAreaId!==$saldoSource['area_id']||$selectedYear!==$saldoSource['year']?'alert-warning':'alert-info'; ?> mt-3 mb-0" id="saldo-source-context">
            <strong>La carga mensual se realiza en Gestión Financiera.</strong> Último saldo distinto de cero disponible en esa gestión: <?php echo $h($saldoMonths[$saldoSource['month']].' de '.$saldoSource['year']); ?>, <strong>$<?php echo number_format($saldoSource['result'],2,',','.'); ?></strong>.
            <?php if($selectedAreaId!==$saldoSource['area_id']||$selectedYear!==$saldoSource['year']): ?>La selección actual corresponde a otra gestión o año; no representa esa carga.<?php endif; ?>
            <a class="btn btn-sm btn-outline-primary ms-2" href="<?php echo $h($saldoSourceUrl); ?>">Ver cartera de <?php echo $h($saldoMonths[$saldoSource['month']].' '.$saldoSource['year']); ?></a>
            <div class="small mt-2">Se conservan los filtros elegidos y los datos de cada área. Un cero registrado se mantiene como cero; esta referencia identifica el último resultado diferente de cero y no certifica el cierre de meses posteriores.</div>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($collectionSummaryRows !== []): ?>
      <?php
        $statusByCompliance = static function (?float $value): string {
          if ($value === null) return 'kpi-neutral';
          if ($value >= 100.0) return 'kpi-ok';
          if ($value >= 90.0) return 'kpi-warn';
          return 'kpi-risk';
        };
        $statusByGrowth = static function (?float $value): string {
          if ($value === null) return 'kpi-neutral';
          if ($value >= 0.0) return 'kpi-ok';
          if ($value >= -5.0) return 'kpi-warn';
          return 'kpi-risk';
        };
        $normalizeCoverageText = static function (string $value): string {
          $value = trim($value);
          $ascii = function_exists('iconv') ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) : false;
          if (is_string($ascii) && $ascii !== '') {
            $value = $ascii;
          }
          $value = strtoupper($value);
          $value = preg_replace('/[^A-Z0-9 ]+/', ' ', $value) ?? '';
          $value = preg_replace('/\s+/', ' ', $value) ?? '';
          return trim($value);
        };
        $loadedIndicatorsNormalized = array_map(
          static fn(string $v): string => $normalizeCoverageText($v),
          $matchingIndicatorsAllYears
        );
        $coverageAliases = [
          'Recaudos Totales' => ['RECAUDOS TOTALES'],
          'Facturacion Arrendatarios' => ['FACTURACION ARRENDATARIOS'],
          'Facturacion Nuevos Negocios' => ['FACTURACION NUEVOS NEGOCIOS'],
          'Saldos de Cartera' => ['SALDOS DE CARTERA', 'SALDO CARTERA'],
          'Ingresos por Incumplimiento de Contrato' => ['INCUMPLIMIENTO DE CONTRATO', 'INCUMPLIMIENTO CONTRATO'],
          'Recobros a la Aseguradora' => ['AFIANZADORA', 'AFIANZADORAS', 'RECOBRO', 'RECOBRADOS'],
          'Recaudos Primera Fecha' => ['RECAUDOS PRIMERA FECHA'],
          'Recaudos Segunda Fecha' => ['RECAUDOS SEGUNDA FECHA'],
          'Recaudos Tercera Fecha' => ['RECAUDOS TERCERA FECHA'],
          'Recaudos Cuarta Fecha' => ['RECAUDOS CUARTA FECHA'],
        ];
        $expectedCoverage = [];
        foreach ($expectedIndicators as $expected) {
          $upper = $normalizeCoverageText($expected);
          $aliases = array_map(
            static fn(string $alias): string => $normalizeCoverageText($alias),
            (array)($coverageAliases[$expected] ?? [$expected])
          );
          $found = false;
          foreach ($loadedIndicatorsNormalized as $loaded) {
            if ($loaded === '') {
              continue;
            }
            foreach ($aliases as $alias) {
              if ($alias !== '' && (str_contains($loaded, $alias) || str_contains($alias, $loaded))) {
                $found = true;
                break 2;
              }
            }
          }
          $expectedCoverage[] = ['name' => $expected, 'loaded' => $found];
        }
        $cumValues = [];
        $growthValues = [];
        $executiveRows = [];
        // Usar todos los factores del grupo cuando existan (tabla comparativo por indicador).
        if ($indicatorRows !== []) {
          foreach ($indicatorRows as $item) {
            $c = isset($item['cumplimiento_acum_pct']) && $item['cumplimiento_acum_pct'] !== null
              ? (float)$item['cumplimiento_acum_pct']
              : (isset($item['cumplimiento_anio_pct']) ? (float)$item['cumplimiento_anio_pct'] : null);
            $g = isset($item['crecimiento_acum_pct']) && $item['crecimiento_acum_pct'] !== null
              ? (float)$item['crecimiento_acum_pct']
              : (isset($item['variacion_pct']) ? (float)$item['variacion_pct'] : null);
            if ($c !== null) $cumValues[] = $c;
            if ($g !== null) $growthValues[] = $g;
            $executiveRows[] = [
              'nombre' => (string)($item['indicador'] ?? 'Indicador'),
              'mes_corte_label' => (string)($item['mes_corte_label'] ?? 'N/A'),
              'cumplimiento_mes_pct' => isset($item['cumplimiento_mes_pct']) && $item['cumplimiento_mes_pct'] !== null ? (float)$item['cumplimiento_mes_pct'] : null,
              'crecimiento_mes_pct' => isset($item['crecimiento_mes_pct']) && $item['crecimiento_mes_pct'] !== null ? (float)$item['crecimiento_mes_pct'] : null,
              'cumplimiento_acum_pct' => $c,
              'crecimiento_acum_pct' => $g,
              'source' => 'indicador',
            ];
          }
        } else {
          foreach ($collectionSummaryRows as $item) {
            $cm = isset($item['cumplimiento_mes_pct']) ? (float)$item['cumplimiento_mes_pct'] : null;
            $ca = isset($item['cumplimiento_acum_pct']) ? (float)$item['cumplimiento_acum_pct'] : null;
            $gm = isset($item['crecimiento_mes_pct']) ? (float)$item['crecimiento_mes_pct'] : null;
            $ga = isset($item['crecimiento_acum_pct']) ? (float)$item['crecimiento_acum_pct'] : null;
            if ($cm !== null) $cumValues[] = $cm;
            if ($ca !== null) $cumValues[] = $ca;
            if ($gm !== null) $growthValues[] = $gm;
            if ($ga !== null) $growthValues[] = $ga;
            $executiveRows[] = [
              'nombre' => (string)($item['nombre'] ?? 'Indicador'),
              'mes_corte_label' => (string)($item['mes_corte_label'] ?? 'N/A'),
              'cumplimiento_mes_pct' => $cm,
              'crecimiento_mes_pct' => $gm,
              'cumplimiento_acum_pct' => $ca,
              'crecimiento_acum_pct' => $ga,
              'source' => 'summary',
            ];
          }
        }
        if ($expectedIndicators !== [] && $executiveRows !== []) {
          $rowByName = [];
          foreach ($executiveRows as $row) {
            $name = trim((string)($row['nombre'] ?? ''));
            if ($name === '') {
              continue;
            }
            $rowByName[] = $row;
          }
          $monthOrder = [
            'ENE' => 1, 'FEB' => 2, 'MAR' => 3, 'ABR' => 4, 'MAY' => 5, 'JUN' => 6,
            'JUL' => 7, 'AGO' => 8, 'SEP' => 9, 'OCT' => 10, 'NOV' => 11, 'DIC' => 12,
          ];
          $coverageAliasesRows = [
            'Recaudos Totales' => ['RECAUDOS TOTALES', 'RECAUDO TOTAL'],
            'Facturacion Arrendatarios' => ['FACTURACION ARRENDATARIOS', 'FACTURADO ARRENDATARIOS', 'FACTURACION TOTAL'],
            'Facturacion Nuevos Negocios' => ['FACTURACION NUEVOS NEGOCIOS', 'NUEVOS NEGOCIOS'],
            'Saldos de Cartera' => ['SALDOS DE CARTERA', 'SALDO CARTERA', 'CARTERA'],
            'Ingresos por Incumplimiento de Contrato' => ['INGRESOS POR INCUMPLIMIENTO DE CONTRATO', 'INCUMPLIMIENTO DE CONTRATO', 'INCUMPLIMIENTO CONTRATO'],
            'Recobros a la Aseguradora' => ['AFIANZADORA', 'AFIANZADORAS', 'RECOBRO', 'RECOBRADOS'],
            'Recaudos Primera Fecha' => ['RECAUDOS PRIMERA FECHA', 'RECAUDO PRIMERA FECHA', 'PRIMERA FECHA'],
            'Recaudos Segunda Fecha' => ['RECAUDOS SEGUNDA FECHA', 'RECAUDO SEGUNDA FECHA', 'SEGUNDA FECHA'],
            'Recaudos Tercera Fecha' => ['RECAUDOS TERCERA FECHA', 'RECAUDO TERCERA FECHA', 'TERCERA FECHA'],
            'Recaudos Cuarta Fecha' => ['RECAUDOS CUARTA FECHA', 'RECAUDO CUARTA FECHA', 'CUARTA FECHA'],
          ];
          $canonicalRows = [];
          foreach ($expectedIndicators as $expectedName) {
            $aliases = array_map(
              static fn(string $alias): string => $normalizeCoverageText($alias),
              (array)($coverageAliasesRows[$expectedName] ?? [$expectedName])
            );
            $matches = [];
            foreach ($rowByName as $candidate) {
              $candidateName = $normalizeCoverageText((string)($candidate['nombre'] ?? ''));
              if ($candidateName === '') {
                continue;
              }
              foreach ($aliases as $alias) {
                if ($alias !== '' && (str_contains($candidateName, $alias) || str_contains($alias, $candidateName))) {
                  $matches[] = $candidate;
                  break;
                }
              }
            }
            if ($matches === []) {
              $canonicalRows[] = [
                'nombre' => (string)$expectedName,
                'mes_corte_label' => 'N/A',
                'cumplimiento_mes_pct' => null,
                'crecimiento_mes_pct' => null,
                'cumplimiento_acum_pct' => null,
                'crecimiento_acum_pct' => null,
                'source' => 'expected',
              ];
              continue;
            }
            $bestMonthNum = 0;
            $bestMonthLabel = 'N/A';
            $avgField = static function (array $rows, string $field): ?float {
              $vals = [];
              foreach ($rows as $r) {
                $v = $r[$field] ?? null;
                if ($v !== null && is_numeric($v)) {
                  $vals[] = (float)$v;
                }
              }
              if ($vals === []) {
                return null;
              }
              return array_sum($vals) / count($vals);
            };
            foreach ($matches as $mRow) {
              $ml = strtoupper(trim((string)($mRow['mes_corte_label'] ?? 'N/A')));
              $mn = (int)($monthOrder[$ml] ?? 0);
              if ($mn >= $bestMonthNum) {
                $bestMonthNum = $mn;
                $bestMonthLabel = (string)($mRow['mes_corte_label'] ?? 'N/A');
              }
            }
            $canonicalRows[] = [
              'nombre' => (string)$expectedName,
              'mes_corte_label' => $bestMonthLabel,
              'cumplimiento_mes_pct' => $avgField($matches, 'cumplimiento_mes_pct'),
              'crecimiento_mes_pct' => $avgField($matches, 'crecimiento_mes_pct'),
              'cumplimiento_acum_pct' => $avgField($matches, 'cumplimiento_acum_pct'),
              'crecimiento_acum_pct' => $avgField($matches, 'crecimiento_acum_pct'),
              'source' => 'expected',
            ];
          }
          if ($canonicalRows !== []) {
            $executiveRows = $canonicalRows;
          }
        }
        $avgMetric = static function (array $values): ?float {
          if ($values === []) return null;
          return array_sum($values) / count($values);
        };
        $avgCum = $avgMetric($cumValues);
        $avgGrowth = $avgMetric($growthValues);
        $coverageRatio = 0.0;
        if ($expectedCoverage !== []) {
          $loadedCount = 0;
          foreach ($expectedCoverage as $cov) {
            if (!empty($cov['loaded'])) $loadedCount++;
          }
          $coverageRatio = ($loadedCount / count($expectedCoverage)) * 100.0;
        }
        $cumScore = $avgCum === null ? 0.0 : max(0.0, min(120.0, $avgCum));
        $cumScore = ($cumScore / 120.0) * 100.0;
        $growthScore = 0.0;
        if ($avgGrowth !== null) {
          if ($avgGrowth >= 15.0) $growthScore = 100.0;
          elseif ($avgGrowth >= 0.0) $growthScore = 70.0 + ($avgGrowth / 15.0) * 30.0;
          elseif ($avgGrowth >= -20.0) $growthScore = 70.0 + ($avgGrowth / 20.0) * 50.0;
          else $growthScore = 10.0;
        }
        $healthIndex = (($cumScore * $weightCumpl) + ($growthScore * $weightCrec) + ($coverageRatio * $weightCob)) / $weightSum;
        $healthLabel = $healthIndex >= 80.0 ? 'Estable' : ($healthIndex >= 60.0 ? 'En observacion' : 'Riesgo alto');
        $healthClass = $healthIndex >= 80.0 ? 'kpi-ok' : ($healthIndex >= 60.0 ? 'kpi-warn' : 'kpi-risk');
        $highComplianceCount = 0;
        $lowComplianceCount = 0;
        foreach ($cumValues as $c) {
          if ($c >= 100.0) {
            $highComplianceCount++;
          } elseif ($c < 90.0) {
            $lowComplianceCount++;
          }
        }
        $coveragePendingCount = 0;
        foreach ($expectedCoverage as $cov) {
          if (empty($cov['loaded'])) {
            $coveragePendingCount++;
          }
        }
        $fortalezaMsg = $highComplianceCount > 0
          ? 'Se observan ' . $highComplianceCount . ' indicadores con cumplimiento acumulado >= 100%, lo que respalda capacidad operativa sostenida.'
          : 'La cobertura de carga y el seguimiento mensual permiten trazabilidad clara para la toma de decisiones.';
        $alertaMsg = $lowComplianceCount > 0
          ? 'Hay ' . $lowComplianceCount . ' indicadores con cumplimiento acumulado por debajo de 90%; requieren intervención prioritaria.'
          : 'No se detectan desviaciones críticas de cumplimiento acumulado en el corte actual.';
        if ($coveragePendingCount > 0) {
          $alertaMsg .= ' Adicionalmente, hay ' . $coveragePendingCount . ' indicadores pendientes de carga del grupo.';
        }
        if ($healthIndex >= 80.0) {
          $accionMsg = 'Mantener disciplina comercial y de recaudo, reforzando controles preventivos para sostener el nivel de cumplimiento.';
        } elseif ($healthIndex >= 60.0) {
          $accionMsg = 'Activar plan de choque focalizado en los indicadores en amarillo/rojo y seguimiento semanal de cumplimiento frente a presupuesto.';
        } else {
          $accionMsg = 'Implementar plan correctivo inmediato: recuperación de recaudo, ajuste de metas mensuales y comité de seguimiento quincenal.';
        }
        $annualFactChart = null;
        foreach ((array)$collectionYearlyCharts as $chart) {
          $key = (string)($chart['key'] ?? '');
          if ($key === 'facturacion_anual') {
            $annualFactChart = $chart;
            break;
          }
        }
      ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-2">Dashboard ejecutivo rapido</h2>
          <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="kpi-chip <?php echo $h($healthClass); ?>">Indice de salud: <?php echo number_format($healthIndex, 1, ',', '.'); ?>/100 (<?php echo $h($healthLabel); ?>)</span>
            <span class="kpi-chip kpi-neutral">Peso cumplimiento: <?php echo number_format($weightCumpl, 0, ',', '.'); ?>%</span>
            <span class="kpi-chip kpi-neutral">Peso crecimiento: <?php echo number_format($weightCrec, 0, ',', '.'); ?>%</span>
            <span class="kpi-chip kpi-neutral">Peso cobertura: <?php echo number_format($weightCob, 0, ',', '.'); ?>%</span>
          </div>
          <div class="row g-3">
            <?php foreach ($executiveRows as $row): ?>
              <?php
                $nombre = (string)($row['nombre'] ?? 'Indicador');
                $cumMes = isset($row['cumplimiento_mes_pct']) ? (float)$row['cumplimiento_mes_pct'] : null;
                $cumAcum = isset($row['cumplimiento_acum_pct']) ? (float)$row['cumplimiento_acum_pct'] : null;
                $crecMes = isset($row['crecimiento_mes_pct']) ? (float)$row['crecimiento_mes_pct'] : null;
                $crecAcum = isset($row['crecimiento_acum_pct']) ? (float)$row['crecimiento_acum_pct'] : null;
              ?>
              <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                  <div class="fw-semibold mb-2"><?php echo $h($nombre); ?></div>
                  <div class="small mb-2">Mes corte: <strong><?php echo $h((string)($row['mes_corte_label'] ?? 'N/A')); ?></strong></div>
                  <div class="d-flex flex-wrap gap-2 mb-2">
                    <span class="kpi-chip <?php echo $h($statusByCompliance($cumMes)); ?>">Cumpl. mes: <?php echo $formatPct($cumMes); ?></span>
                    <span class="kpi-chip <?php echo $h($statusByGrowth($crecMes)); ?>">Crec. mes: <?php echo $formatPct($crecMes); ?></span>
                  </div>
                  <div class="d-flex flex-wrap gap-2">
                    <span class="kpi-chip <?php echo $h($statusByCompliance($cumAcum)); ?>">Cumpl. acum: <?php echo $formatPct($cumAcum); ?></span>
                    <span class="kpi-chip <?php echo $h($statusByGrowth($crecAcum)); ?>">Crec. acum: <?php echo $formatPct($crecAcum); ?></span>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <?php if ($expectedCoverage !== []): ?>
            <hr>
            <div class="fw-semibold mb-2">Cobertura de indicadores del grupo</div>
            <div class="d-flex flex-wrap gap-2">
              <?php foreach ($expectedCoverage as $cov): ?>
                <span class="kpi-chip <?php echo $cov['loaded'] ? 'kpi-ok' : 'kpi-warn'; ?>">
                  <?php echo $cov['loaded'] ? 'Cargado' : 'Pendiente'; ?>: <?php echo $h((string)$cov['name']); ?>
                </span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <?php if (is_array($annualFactChart)): ?>
            <hr>
            <div class="fw-semibold mb-2">Lectura anual ejecutiva</div>
            <div class="small text-muted">
              Comparativo anual activo para confirmar tendencia estructural y no solo foto mensual.
              Recomendacion: si cumplimiento acumulado cae por debajo de 90% y crecimiento acumulado es negativo, activar plan comercial y de recaudo inmediato.
            </div>
          <?php endif; ?>
          <hr>
          <div class="fw-semibold mb-2">Conclusion automatica del periodo</div>
          <div class="small mb-1"><strong>Fortalezas:</strong> <?php echo $h($fortalezaMsg); ?></div>
          <div class="small mb-1"><strong>Alertas:</strong> <?php echo $h($alertaMsg); ?></div>
          <div class="small"><strong>Accion recomendada:</strong> <?php echo $h($accionMsg); ?></div>
        </div>
      </div>

      <?php if ($collectionKpiRows !== []): ?>
        <div class="card shadow-sm mb-3">
          <div class="card-body">
          <h2 class="h6">KPIs clave del grupo (lectura inmediata)</h2>
          <div class="small text-muted mb-2">
            Cada KPI incluye comparativo <?php echo (int)$selectedYear; ?> vs <?php echo (int)$selectedCompareYear; ?> y meta de control por mes y por acumulado anual.
          </div>
          <div class="small text-muted mb-2">
            Nota: estos KPIs son razones operativas (numerador/denominador), por eso no son comparables 1:1 con el "% cumplimiento" de cada tarjeta individual.
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-striped mb-0">
                <thead>
                  <tr>
                    <th>Indicador</th>
                    <th>Mes corte</th>
                    <th>Meta KPI</th>
                    <th>Mes <?php echo (int)$selectedYear; ?></th>
                    <th>Mes <?php echo (int)$selectedCompareYear; ?></th>
                    <th>Var mes</th>
                    <th>Cumpl. meta mes</th>
                    <th>Acum. <?php echo (int)$selectedYear; ?></th>
                    <th>Acum. <?php echo (int)$selectedCompareYear; ?></th>
                    <th>Var acum.</th>
                    <th>Cumpl. meta acum.</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($collectionKpiRows as $row): ?>
                    <?php
                    $rowUnit = strtolower(trim((string)($row['unidad'] ?? '%')));
                    $rowDeltaUnit = strtolower(trim((string)($row['unidad_variacion'] ?? ($rowUnit === 'veces' ? 'veces' : 'p.p.'))));
                    $rowCode = (string)($row['codigo'] ?? '');
                    $targetCfg = (array)($kpiTargets[$rowCode] ?? []);
                    $targetMes = array_key_exists('meta_mes', $targetCfg) ? (float)$targetCfg['meta_mes'] : null;
                    $targetAnio = array_key_exists('meta_anio', $targetCfg) ? (float)$targetCfg['meta_anio'] : null;
                    $targetDirection = (string)($targetCfg['direction'] ?? 'up');
                    $targetLabel = (string)($targetCfg['label'] ?? 'N/A');
                    $actualMes = isset($row['mes_anio_pct']) ? (float)$row['mes_anio_pct'] : null;
                    $actualAnio = isset($row['anio_pct']) ? (float)$row['anio_pct'] : null;
                    $cumplMetaMes = $kpiGoalCompliance($actualMes, $targetMes, $targetDirection);
                    $cumplMetaAnio = $kpiGoalCompliance($actualAnio, $targetAnio, $targetDirection);
                    ?>
                    <tr>
                      <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                      <td><?php echo $h((string)($row['mes_corte_label'] ?? 'N/A')); ?></td>
                      <td><span class="kpi-chip kpi-neutral"><?php echo $h($targetLabel); ?></span></td>
                      <td><?php echo $formatValueByUnit(isset($row['mes_anio_pct']) ? (float)$row['mes_anio_pct'] : null, $rowUnit); ?></td>
                      <td><?php echo $formatValueByUnit(isset($row['mes_comparar_pct']) ? (float)$row['mes_comparar_pct'] : null, $rowUnit); ?></td>
                      <td><?php echo $formatDeltaByUnit(isset($row['variacion_mes_pp']) ? (float)$row['variacion_mes_pp'] : null, $rowDeltaUnit); ?></td>
                      <td><span class="kpi-chip <?php echo $h($kpiGoalStatusClass($cumplMetaMes)); ?>"><?php echo $formatPct($cumplMetaMes); ?></span></td>
                      <td><?php echo $formatValueByUnit(isset($row['anio_pct']) ? (float)$row['anio_pct'] : null, $rowUnit); ?></td>
                      <td><?php echo $formatValueByUnit(isset($row['comparar_pct']) ? (float)$row['comparar_pct'] : null, $rowUnit); ?></td>
                      <td><?php echo $formatDeltaByUnit(isset($row['variacion_pp']) ? (float)$row['variacion_pp'] : null, $rowDeltaUnit); ?></td>
                      <td><span class="kpi-chip <?php echo $h($kpiGoalStatusClass($cumplMetaAnio)); ?>"><?php echo $formatPct($cumplMetaAnio); ?></span></td>
                    </tr>
                    <tr>
                      <td colspan="11" class="small text-muted pt-0">
                        Base mes: <?php echo $formatMoney((float)($row['base_mes_num'] ?? 0.0)); ?> / <?php echo $formatMoney((float)($row['base_mes_den'] ?? 0.0)); ?>
                        |
                        Base acum.: <?php echo $formatMoney((float)($row['base_acum_num'] ?? 0.0)); ?> / <?php echo $formatMoney((float)($row['base_acum_den'] ?? 0.0)); ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($comboSeriesNames !== []): ?>
        <div class="card shadow-sm mb-3">
          <div class="card-body">
            <h2 class="h6 mb-1">Grafico combinable (una sola vista)</h2>
            <div class="small text-muted mb-3">
              Arma la comparacion que necesites en segundos: recaudo total vs primera/segunda fecha, facturacion vs nuevos negocios, etc.
            </div>
            <div class="row g-2 mb-3">
              <div class="col-md-4">
                <label class="form-label">Serie A</label>
                <select class="form-select form-select-sm" id="combo-series-a">
                  <?php foreach ($comboSeriesNames as $name): ?>
                    <option value="<?php echo $h($name); ?>" <?php echo $name === $comboSeriesDefaultA ? 'selected' : ''; ?>><?php echo $h($name); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-2">
                <label class="form-label">Tipo A</label>
                <select class="form-select form-select-sm" id="combo-metric-a">
                  <option value="resultado_anio" <?php echo $comboMetricDefaultA === 'resultado_anio' ? 'selected' : ''; ?>>Resultado <?php echo (int)$selectedYear; ?></option>
                  <option value="presupuesto_anio" <?php echo $comboMetricDefaultA === 'presupuesto_anio' ? 'selected' : ''; ?>>Presupuesto <?php echo (int)$selectedYear; ?></option>
                  <option value="resultado_comparar" <?php echo $comboMetricDefaultA === 'resultado_comparar' ? 'selected' : ''; ?>>Resultado <?php echo (int)$selectedCompareYear; ?></option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Serie B</label>
                <select class="form-select form-select-sm" id="combo-series-b">
                  <?php foreach ($comboSeriesNames as $idx => $name): ?>
                    <?php $selectedB = $comboSeriesDefaultB !== '' ? ($name === $comboSeriesDefaultB) : ($idx === 1); ?>
                    <option value="<?php echo $h($name); ?>" <?php echo $selectedB ? 'selected' : ''; ?>><?php echo $h($name); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-2">
                <label class="form-label">Tipo B</label>
                <select class="form-select form-select-sm" id="combo-metric-b">
                  <option value="resultado_anio" <?php echo $comboMetricDefaultB === 'resultado_anio' ? 'selected' : ''; ?>>Resultado <?php echo (int)$selectedYear; ?></option>
                  <option value="presupuesto_anio" <?php echo $comboMetricDefaultB === 'presupuesto_anio' ? 'selected' : ''; ?>>Presupuesto <?php echo (int)$selectedYear; ?></option>
                  <option value="resultado_comparar" <?php echo $comboMetricDefaultB === 'resultado_comparar' ? 'selected' : ''; ?>>Resultado <?php echo (int)$selectedCompareYear; ?></option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Serie C (opcional)</label>
                <select class="form-select form-select-sm" id="combo-series-c">
                  <option value="" <?php echo $comboSeriesDefaultC === '' ? 'selected' : ''; ?>>Sin serie C</option>
                  <?php foreach ($comboSeriesNames as $name): ?>
                    <option value="<?php echo $h($name); ?>" <?php echo $name === $comboSeriesDefaultC ? 'selected' : ''; ?>><?php echo $h($name); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-2">
                <label class="form-label">Tipo C</label>
                <select class="form-select form-select-sm" id="combo-metric-c">
                  <option value="resultado_anio" <?php echo $comboMetricDefaultC === 'resultado_anio' ? 'selected' : ''; ?>>Resultado <?php echo (int)$selectedYear; ?></option>
                  <option value="presupuesto_anio" <?php echo $comboMetricDefaultC === 'presupuesto_anio' ? 'selected' : ''; ?>>Presupuesto <?php echo (int)$selectedYear; ?></option>
                  <option value="resultado_comparar" <?php echo $comboMetricDefaultC === 'resultado_comparar' ? 'selected' : ''; ?>>Resultado <?php echo (int)$selectedCompareYear; ?></option>
                </select>
              </div>
            </div>
            <div class="chart-shell">
              <canvas id="combo-chart-main"></canvas>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($comboSeriesNames !== []): ?>
        <div class="card shadow-sm mb-3">
          <div class="card-body">
            <h2 class="h6 mb-1">Super serie de tendencias (cumplimiento y crecimiento)</h2>
            <div class="small text-muted mb-3">Selecciona un indicador y alterna vista mensual/acumulada para detectar en que mes mejoro o empeoro.</div>
            <div class="row g-2 mb-3">
              <div class="col-md-6">
                <label class="form-label">Indicador</label>
                <select class="form-select form-select-sm" id="trend-series">
                  <?php foreach ($trendSeriesNames as $name): ?>
                    <option value="<?php echo $h($name); ?>"><?php echo $h($name); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Vista</label>
                <select class="form-select form-select-sm" id="trend-scope">
                  <option value="mes">Mensual</option>
                  <option value="acum">Acumulada</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Series</label>
                <select class="form-select form-select-sm" id="trend-mode">
                  <option value="full">Valores + %</option>
                  <option value="pct">% solamente</option>
                </select>
              </div>
            </div>
            <div class="chart-shell">
              <canvas id="trend-chart-main"></canvas>
            </div>
            <div class="chart-shell mt-3">
              <canvas id="trend-yearly-chart"></canvas>
            </div>
            <div class="small text-muted mt-2" id="trend-yearly-note"></div>
            <div class="fw-semibold mt-3 mb-2">Detalle del indicador seleccionado</div>
            <div class="table-responsive">
              <table class="table table-sm table-striped mb-0">
                <thead>
                  <tr>
                    <th>Mes</th>
                    <th>Presupuesto <?php echo (int)$selectedYear; ?></th>
                    <th>Resultado <?php echo (int)$selectedYear; ?></th>
                    <th>% Cumplimiento <?php echo (int)$selectedYear; ?></th>
                    <th>Presupuesto <?php echo (int)$selectedCompareYear; ?></th>
                    <th>Resultado <?php echo (int)$selectedCompareYear; ?></th>
                    <th>% Cumplimiento <?php echo (int)$selectedCompareYear; ?></th>
                    <th>Var resultado abs</th>
                    <th>Var resultado %</th>
                  </tr>
                </thead>
                <tbody id="trend-detail-body">
                  <tr>
                    <td colspan="9" class="text-muted">Cargando detalle del indicador...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-1">Resumen operativo: mes y acumulado</h2>
          <div class="small text-muted mb-3">Vista rapida de todos los factores del grupo con cumplimiento y crecimiento frente al anio anterior.</div>
          <div class="table-responsive">
            <table class="table table-sm table-striped mb-0">
              <thead>
                <tr>
                  <th>Indicador</th>
                  <th>Mes corte</th>
                  <th>Mes <?php echo (int)$selectedYear; ?></th>
                  <th>Ppto. mes <?php echo (int)$selectedYear; ?></th>
                  <th>% cumpli. mes</th>
                  <th>Mes <?php echo (int)$selectedCompareYear; ?></th>
                  <th>% crec. mes</th>
                  <th>Acum. <?php echo (int)$selectedYear; ?></th>
                  <th>Ppto. acum <?php echo (int)$selectedYear; ?></th>
                  <th>% cumpli. acum</th>
                  <th>Acum. <?php echo (int)$selectedCompareYear; ?></th>
                  <th>% crec. acum.</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($summaryRowsForDisplay as $row): ?>
                  <?php $acumLabel = trim((string)($row['acum_label'] ?? 'Acum.')); ?>
                  <?php $cumplMes = isset($row['cumplimiento_mes_pct']) ? (float)$row['cumplimiento_mes_pct'] : null; ?>
                  <?php $cumplAcum = isset($row['cumplimiento_acum_pct']) ? (float)$row['cumplimiento_acum_pct'] : null; ?>
                  <tr>
                    <td>
                      <div class="fw-semibold"><?php echo $h((string)($row['nombre'] ?? 'Indicador')); ?></div>
                      <div class="small text-muted"><?php echo $h($acumLabel); ?></div>
                    </td>
                    <td><?php echo $h((string)($row['mes_corte_label'] ?? 'N/A')); ?></td>
                    <td><?php echo $formatMoney((float)($row['mes_anio_valor'] ?? 0.0)); ?></td>
                    <td><?php echo $formatMoney((float)($row['mes_anio_presupuesto'] ?? 0.0)); ?></td>
                    <td class="<?php echo $h($complianceClass($cumplMes)); ?>"><strong><?php echo $formatPct($cumplMes); ?></strong></td>
                    <td><?php echo $formatMoney((float)($row['mes_comparar_valor'] ?? 0.0)); ?></td>
                    <td><?php echo $formatPct(isset($row['crecimiento_mes_pct']) ? (float)$row['crecimiento_mes_pct'] : null); ?></td>
                    <td><?php echo $formatMoney((float)($row['acum_anio_valor'] ?? 0.0)); ?></td>
                    <td><?php echo $formatMoney((float)($row['acum_anio_presupuesto'] ?? 0.0)); ?></td>
                    <td class="<?php echo $h($complianceClass($cumplAcum)); ?>"><strong><?php echo $formatPct($cumplAcum); ?></strong></td>
                    <td><?php echo $formatMoney((float)($row['acum_comparar_valor'] ?? 0.0)); ?></td>
                    <td><?php echo $formatPct(isset($row['crecimiento_acum_pct']) ? (float)$row['crecimiento_acum_pct'] : null); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="row g-3 mb-3">
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="small text-muted">Resultado <?php echo (int)$selectedYear; ?></div>
              <div class="h5 mb-0"><?php echo $formatMoney((float)($totals['resultado_anio'] ?? 0.0)); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="small text-muted">Presupuesto <?php echo (int)$selectedYear; ?></div>
              <div class="h5 mb-0"><?php echo $formatMoney((float)($totals['presupuesto_anio'] ?? 0.0)); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="small text-muted">Cumplimiento vs presupuesto</div>
              <div class="h5 mb-0"><?php echo $formatPct(isset($totals['cumplimiento_anio_pct']) ? (float)$totals['cumplimiento_anio_pct'] : null); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="small text-muted">Variacion vs <?php echo (int)$selectedCompareYear; ?></div>
              <div class="h5 mb-0"><?php echo $formatPct(isset($totals['variacion_pct']) ? (float)$totals['variacion_pct'] : null); ?></div>
              <div class="small text-muted">Abs: <?php echo $formatMoney((float)($totals['variacion_abs'] ?? 0.0)); ?></div>
              <div class="small text-muted">Cumpl. <?php echo (int)$selectedCompareYear; ?>: <?php echo $formatPct(isset($totals['cumplimiento_comparar_pct']) ? (float)$totals['cumplimiento_comparar_pct'] : null); ?></div>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if (false && $selectedYearHasData && $monthlyTotalsChart !== []): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-1">Total mensual consolidado</h2>
          <div class="small text-muted mb-3">Este grafico debe cuadrar con los totales superiores del ano actual.</div>
          <div class="row g-3">
            <div class="col-12">
              <div class="border rounded p-3 h-100">
                <div class="fw-semibold"><?php echo $h((string)($monthlyTotalsChart['title'] ?? 'Total mensual consolidado')); ?></div>
                <div class="small text-muted mb-2">Resultado <?php echo (int)$selectedYear; ?> vs Presupuesto <?php echo (int)$selectedYear; ?> y Resultado <?php echo (int)$selectedCompareYear; ?>.</div>
                <div class="chart-shell">
                  <canvas id="monthly-totals-chart"></canvas>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if (false && $selectedYearHasData && $indicatorMonthlyChartsToShow !== [] && $collectionMonthlyCharts === []): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-1">Grafico mensual por variable</h2>
          <div class="small text-muted mb-3">Control mes a mes: resultado y presupuesto del ano actual frente al resultado del ano de comparacion.</div>
          <div class="row g-3">
            <?php foreach ($indicatorMonthlyChartsToShow as $chart): ?>
              <?php
              $chartKey = trim((string)(preg_replace('/[^a-z0-9_-]+/i', '-', (string)($chart['key'] ?? 'indicator')) ?? 'indicator'), '-');
              $chartId = 'indicator-monthly-' . ($chartKey !== '' ? $chartKey : 'chart');
              $chartTitle = $indicatorDisplay((string)($chart['indicador'] ?? 'Indicador'));
              $chartResultShare = isset($chart['participacion_resultado_pct']) ? (float)$chart['participacion_resultado_pct'] : null;
              $chartBudgetShare = isset($chart['participacion_presupuesto_pct']) ? (float)$chart['participacion_presupuesto_pct'] : null;
              ?>
              <div class="col-12">
                <div class="border rounded p-3 h-100">
                  <div class="fw-semibold"><?php echo $h($chartTitle); ?></div>
                  <div class="small text-muted mb-2">Resultado <?php echo (int)$selectedYear; ?> vs Presupuesto <?php echo (int)$selectedYear; ?> y Resultado <?php echo (int)$selectedCompareYear; ?>.</div>
                  <?php if ($chartResultShare !== null || $chartBudgetShare !== null): ?>
                    <div class="small text-muted mb-2">
                      <?php if ($chartResultShare !== null): ?>
                        Participacion resultado <?php echo (int)$selectedYear; ?>: <?php echo $formatPct($chartResultShare); ?>
                      <?php endif; ?>
                      <?php if ($chartResultShare !== null && $chartBudgetShare !== null): ?>
                        |
                      <?php endif; ?>
                      <?php if ($chartBudgetShare !== null): ?>
                        Participacion presupuesto <?php echo (int)$selectedYear; ?>: <?php echo $formatPct($chartBudgetShare); ?>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                  <div class="chart-shell">
                    <canvas id="<?php echo $h($chartId); ?>"></canvas>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if (false && $indicatorYearlyCharts !== [] && $collectionMonthlyCharts === []): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-1">Grafico anual por variable</h2>
          <div class="small text-muted mb-3">Comportamiento anual del resultado frente al presupuesto por indicador (ultimos 5 anos).</div>
          <div class="row g-3">
            <?php foreach ($indicatorYearlyCharts as $chart): ?>
              <?php
              $chartKey = trim((string)(preg_replace('/[^a-z0-9_-]+/i', '-', (string)($chart['key'] ?? 'indicator')) ?? 'indicator'), '-');
              $chartId = 'indicator-yearly-' . ($chartKey !== '' ? $chartKey : 'chart');
              $chartTitle = $indicatorDisplay((string)($chart['indicador'] ?? 'Indicador'));
              $chartResultShare = isset($chart['participacion_resultado_pct']) ? (float)$chart['participacion_resultado_pct'] : null;
              $chartBudgetShare = isset($chart['participacion_presupuesto_pct']) ? (float)$chart['participacion_presupuesto_pct'] : null;
              ?>
              <div class="col-12">
                <div class="border rounded p-3 h-100">
                  <div class="fw-semibold"><?php echo $h($chartTitle); ?></div>
                  <div class="small text-muted mb-2">Resultado anual vs Presupuesto anual.</div>
                  <?php if ($chartResultShare !== null || $chartBudgetShare !== null): ?>
                    <div class="small text-muted mb-2">
                      <?php if ($chartResultShare !== null): ?>
                        Participacion resultado <?php echo (int)$selectedYear; ?>: <?php echo $formatPct($chartResultShare); ?>
                      <?php endif; ?>
                      <?php if ($chartResultShare !== null && $chartBudgetShare !== null): ?>
                        |
                      <?php endif; ?>
                      <?php if ($chartBudgetShare !== null): ?>
                        Participacion presupuesto <?php echo (int)$selectedYear; ?>: <?php echo $formatPct($chartBudgetShare); ?>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                  <div class="chart-shell">
                    <canvas id="<?php echo $h($chartId); ?>"></canvas>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if (false && $selectedYearHasData && $collectionMonthlyCharts !== []): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-1">Visual mensual por variable</h2>
          <div class="small text-muted mb-3">Control mes a mes entre resultado del ano actual, presupuesto del ano actual y resultado del ano de comparacion.</div>
          <div class="row g-3">
            <?php foreach ($collectionMonthlyCharts as $chart): ?>
              <?php
              $chartKey = trim((string)(preg_replace('/[^a-z0-9_-]+/i', '-', (string)($chart['key'] ?? 'monthly')) ?? 'monthly'), '-');
              $chartId = 'collection-monthly-' . ($chartKey !== '' ? $chartKey : 'chart');
              ?>
              <div class="col-12">
                <div class="border rounded p-3 h-100">
                  <div class="fw-semibold"><?php echo $h((string)($chart['title'] ?? 'Serie mensual')); ?></div>
                  <div class="small text-muted mb-2"><?php echo $h((string)($chart['subtitle'] ?? '')); ?></div>
                  <div class="chart-shell">
                    <canvas id="<?php echo $h($chartId); ?>"></canvas>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if (false && $collectionYearlyCharts !== []): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-1">Visual anual por variable</h2>
          <div class="small text-muted mb-3">Comportamiento anual del resultado frente al presupuesto por variable.</div>
          <div class="row g-3">
            <?php foreach ($collectionYearlyCharts as $chart): ?>
              <?php
              $chartKey = trim((string)(preg_replace('/[^a-z0-9_-]+/i', '-', (string)($chart['key'] ?? 'yearly')) ?? 'yearly'), '-');
              $chartId = 'collection-yearly-' . ($chartKey !== '' ? $chartKey : 'chart');
              ?>
              <div class="col-12">
                <div class="border rounded p-3 h-100">
                  <div class="fw-semibold"><?php echo $h((string)($chart['title'] ?? 'Serie anual')); ?></div>
                  <div class="small text-muted mb-2"><?php echo $h((string)($chart['subtitle'] ?? '')); ?></div>
                  <div class="chart-shell">
                    <canvas id="<?php echo $h($chartId); ?>"></canvas>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!$selectedYearHasData && $compareYearHasData): ?>
      <div class="alert alert-info">
        No hay datos de resultado/presupuesto para el anio <?php echo (int)$selectedYear; ?>. Por eso no se muestran graficos mensuales.
      </div>
    <?php endif; ?>

    <?php if (false && $collectionKpiRows !== []): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6">Indicadores de cobranza (mes y acumulado)</h2>
          <div class="table-responsive">
            <table class="table table-sm table-striped">
              <thead>
                <tr>
                  <th>Indicador</th>
                  <th>Formula</th>
                  <th>Mes corte</th>
                  <th>Mes <?php echo (int)$selectedYear; ?></th>
                  <th>Mes <?php echo (int)$selectedCompareYear; ?></th>
                  <th>Var mes</th>
                  <th>Acum. <?php echo (int)$selectedYear; ?></th>
                  <th>Acum. <?php echo (int)$selectedCompareYear; ?></th>
                  <th>Var acum.</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($collectionKpiRows as $row): ?>
                  <?php
                  $rowUnit = strtolower(trim((string)($row['unidad'] ?? '%')));
                  $rowDeltaUnit = strtolower(trim((string)($row['unidad_variacion'] ?? ($rowUnit === 'veces' ? 'veces' : 'p.p.'))));
                  ?>
                  <tr>
                    <td>
                      <div class="fw-semibold"><?php echo $h((string)($row['nombre'] ?? '')); ?></div>
                      <div class="small text-muted"><?php echo $h((string)($row['codigo'] ?? '')); ?></div>
                    </td>
                    <td><code><?php echo $h((string)($row['formula'] ?? '')); ?></code></td>
                    <td><?php echo $h((string)($row['mes_corte_label'] ?? 'N/A')); ?></td>
                    <td><?php echo $formatValueByUnit(isset($row['mes_anio_pct']) ? (float)$row['mes_anio_pct'] : null, $rowUnit); ?></td>
                    <td><?php echo $formatValueByUnit(isset($row['mes_comparar_pct']) ? (float)$row['mes_comparar_pct'] : null, $rowUnit); ?></td>
                    <td><?php echo $formatDeltaByUnit(isset($row['variacion_mes_pp']) ? (float)$row['variacion_mes_pp'] : null, $rowDeltaUnit); ?></td>
                    <td><?php echo $formatValueByUnit(isset($row['anio_pct']) ? (float)$row['anio_pct'] : null, $rowUnit); ?></td>
                    <td><?php echo $formatValueByUnit(isset($row['comparar_pct']) ? (float)$row['comparar_pct'] : null, $rowUnit); ?></td>
                    <td><?php echo $formatDeltaByUnit(isset($row['variacion_pp']) ? (float)$row['variacion_pp'] : null, $rowDeltaUnit); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6">Indicadores de cobranza mes a mes</h2>
          <div class="table-responsive">
            <table class="table table-sm table-striped">
              <thead>
                <tr>
                  <th>Mes</th>
                  <th>Efectividad <?php echo (int)$selectedYear; ?></th>
                  <th>Cobertura <?php echo (int)$selectedYear; ?> (x)</th>
                  <th>Saldo/Fact. <?php echo (int)$selectedYear; ?></th>
                  <th>Efectividad <?php echo (int)$selectedCompareYear; ?></th>
                  <th>Cobertura <?php echo (int)$selectedCompareYear; ?> (x)</th>
                  <th>Saldo/Fact. <?php echo (int)$selectedCompareYear; ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($collectionMonthlyRows as $row): ?>
                  <tr>
                    <td><?php echo $h((string)($row['label'] ?? '')); ?></td>
                    <td><?php echo $formatPct(isset($row['efectividad_anio_pct']) ? (float)$row['efectividad_anio_pct'] : null); ?></td>
                    <td><?php echo $formatTimes(isset($row['cobertura_anio_pct']) ? (float)$row['cobertura_anio_pct'] : null); ?></td>
                    <td><?php echo $formatPct(isset($row['saldo_fact_anio_pct']) ? (float)$row['saldo_fact_anio_pct'] : null); ?></td>
                    <td><?php echo $formatPct(isset($row['efectividad_comparar_pct']) ? (float)$row['efectividad_comparar_pct'] : null); ?></td>
                    <td><?php echo $formatTimes(isset($row['cobertura_comparar_pct']) ? (float)$row['cobertura_comparar_pct'] : null); ?></td>
                    <td><?php echo $formatPct(isset($row['saldo_fact_comparar_pct']) ? (float)$row['saldo_fact_comparar_pct'] : null); ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if ($collectionMonthlyRows === []): ?>
                  <tr>
                    <td colspan="7" class="text-muted">No hay datos mensuales para construir indicadores de cobranza.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6">Indicadores tomados para esta vista</h2>
        <?php if ($matchedIndicators !== []): ?>
          <div class="d-flex flex-wrap gap-2">
            <?php
              $currentPath = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
              if ($currentPath === '') {
                $currentPath = $url('finanzas/recaudos/por-fecha');
              }
              $baseFilterUrl = $currentPath
                . '?area_id=' . urlencode((string)$selectedAreaId)
                . '&anio=' . urlencode((string)$selectedYear)
                . '&anio_comparar=' . urlencode((string)$selectedCompareYear)
                . '&mes=' . urlencode((string)$selectedMonth);
            ?>
            <a class="badge text-bg-<?php echo $selectedIndicatorFocus === '' ? 'primary' : 'light'; ?> border text-decoration-none" href="<?php echo $h($baseFilterUrl); ?>">Todos</a>
            <?php foreach ($matchedIndicators as $name): ?>
              <?php $isActiveFocus = strcasecmp((string)$name, $selectedIndicatorFocus) === 0; ?>
              <a class="badge text-bg-<?php echo $isActiveFocus ? 'primary' : 'light'; ?> border text-decoration-none" href="<?php echo $h($baseFilterUrl . '&indicador_focus=' . urlencode((string)$name)); ?>"><?php echo $h((string)$name); ?></a>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="text-muted">
            No se encontraron indicadores para esta vista en el area/anio seleccionados.
            Referencia esperada: <?php echo $h((string)$indicatorHint); ?>.
          </div>
          <?php if ($matchingYears !== []): ?>
            <div class="small text-muted mt-1">
              Anios con datos detectados para este indicador: <?php echo $h(implode(', ', array_map(static fn(int $year): string => (string)$year, $matchingYears))); ?>.
            </div>
          <?php endif; ?>
          <?php if ($matchingIndicatorsAllYears !== []): ?>
            <div class="small text-muted mt-1">
              Nombres detectados: <?php echo $h(implode(' | ', array_slice($matchingIndicatorsAllYears, 0, 6))); ?>.
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6">Comparativo mensual (resultado y presupuesto)</h2>
        <div class="table-responsive">
          <table class="table table-sm table-striped">
            <thead>
              <tr>
                <th>Mes</th>
                <th>Presupuesto <?php echo (int)$selectedYear; ?></th>
                <th>Resultado <?php echo (int)$selectedYear; ?></th>
                <th>% Cumplimiento <?php echo (int)$selectedYear; ?></th>
                <th>Presupuesto <?php echo (int)$selectedCompareYear; ?></th>
                <th>Resultado <?php echo (int)$selectedCompareYear; ?></th>
                <th>% Cumplimiento <?php echo (int)$selectedCompareYear; ?></th>
                <th>Var resultado abs</th>
                <th>Var resultado %</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($monthlyRows as $row): ?>
                <tr>
                  <td><?php echo $h((string)($row['label'] ?? '')); ?></td>
                  <td><?php echo $formatMoney((float)($row['presupuesto_anio'] ?? 0.0)); ?></td>
                  <td><?php echo $formatMoney((float)($row['resultado_anio'] ?? 0.0)); ?></td>
                  <td><?php echo $formatPct(isset($row['cumplimiento_anio_pct']) ? (float)$row['cumplimiento_anio_pct'] : null); ?></td>
                  <td><?php echo $formatMoney((float)($row['presupuesto_comparar'] ?? 0.0)); ?></td>
                  <td><?php echo $formatMoney((float)($row['resultado_comparar'] ?? 0.0)); ?></td>
                  <td><?php echo $formatPct(isset($row['cumplimiento_comparar_pct']) ? (float)$row['cumplimiento_comparar_pct'] : null); ?></td>
                  <td><?php echo $formatMoney((float)($row['variacion_abs'] ?? 0.0)); ?></td>
                  <td><?php echo $formatPct(isset($row['variacion_pct']) ? (float)$row['variacion_pct'] : null); ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if ($monthlyRows === []): ?>
                <tr>
                  <td colspan="9" class="text-muted">No hay datos mensuales para mostrar.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6">Comparativo por indicador</h2>
        <div class="table-responsive">
          <table class="table table-sm table-striped">
            <thead>
              <tr>
                <th>Indicador</th>
                <th>Presupuesto <?php echo (int)$selectedYear; ?></th>
                <th>Resultado <?php echo (int)$selectedYear; ?></th>
                <th>% Cumplimiento <?php echo (int)$selectedYear; ?></th>
                <th>Presupuesto <?php echo (int)$selectedCompareYear; ?></th>
                <th>Resultado <?php echo (int)$selectedCompareYear; ?></th>
                <th>% Cumplimiento <?php echo (int)$selectedCompareYear; ?></th>
                <th>Var resultado abs</th>
                <th>Var resultado %</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($indicatorRows as $row): ?>
                <tr>
                  <td><?php echo $h((string)($row['indicador'] ?? '')); ?></td>
                  <td><?php echo $formatMoney((float)($row['presupuesto_anio'] ?? 0.0)); ?></td>
                  <td><?php echo $formatMoney((float)($row['resultado_anio'] ?? 0.0)); ?></td>
                  <td><?php echo $formatPct(isset($row['cumplimiento_anio_pct']) ? (float)$row['cumplimiento_anio_pct'] : null); ?></td>
                  <td><?php echo $formatMoney((float)($row['presupuesto_comparar'] ?? 0.0)); ?></td>
                  <td><?php echo $formatMoney((float)($row['resultado_comparar'] ?? 0.0)); ?></td>
                  <td><?php echo $formatPct(isset($row['cumplimiento_comparar_pct']) ? (float)$row['cumplimiento_comparar_pct'] : null); ?></td>
                  <td><?php echo $formatMoney((float)($row['variacion_abs'] ?? 0.0)); ?></td>
                  <td><?php echo $formatPct(isset($row['variacion_pct']) ? (float)$row['variacion_pct'] : null); ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if ($indicatorRows === []): ?>
                <tr>
                  <td colspan="9" class="text-muted">No hay indicadores coincidentes para esta vista.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <?php if (!$hasData && !$collectionHasData): ?>
      <div class="alert alert-warning">
        Aun no hay datos para esta vista con los filtros actuales. Puedes verificar nombres de indicador en
        <a href="<?php echo $h($url('finanzas/subidas/otros-indicadores-mensual')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>">Subir otros indicadores mensual</a>.
      </div>
    <?php endif; ?>
  </main>
  <script>
    const anioActualSelect = document.getElementById('anioActualSelect');
    const anioCompararSelect = document.getElementById('anioCompararSelect');
    if (anioActualSelect && anioCompararSelect) {
      anioActualSelect.addEventListener('change', () => {
        const actual = parseInt(anioActualSelect.value || '0', 10);
        if (!Number.isFinite(actual) || actual <= 0) {
          return;
        }
        const comparar = actual - 1;
        const compararText = String(comparar);
        const existing = Array.from(anioCompararSelect.options).find((opt) => opt.value === compararText);
        if (!existing) {
          const option = document.createElement('option');
          option.value = compararText;
          option.textContent = compararText;
          anioCompararSelect.appendChild(option);
        }
        anioCompararSelect.value = compararText;
      });
    }
    const saveConfigBtn = document.getElementById('save-config-btn');
    if (saveConfigBtn) {
      saveConfigBtn.addEventListener('click', () => {
        const setHidden = (id, value) => {
          const el = document.getElementById(id);
          if (el) el.value = String(value ?? '');
        };
        const comboSeriesAEl = document.getElementById('combo-series-a');
        const comboMetricAEl = document.getElementById('combo-metric-a');
        const comboSeriesBEl = document.getElementById('combo-series-b');
        const comboMetricBEl = document.getElementById('combo-metric-b');
        const comboSeriesCEl = document.getElementById('combo-series-c');
        const comboMetricCEl = document.getElementById('combo-metric-c');
        setHidden('save-config-flag', '1');
        setHidden('save-combo-series-a', comboSeriesAEl ? comboSeriesAEl.value : '');
        setHidden('save-combo-metric-a', comboMetricAEl ? comboMetricAEl.value : 'resultado_anio');
        setHidden('save-combo-series-b', comboSeriesBEl ? comboSeriesBEl.value : '');
        setHidden('save-combo-metric-b', comboMetricBEl ? comboMetricBEl.value : 'resultado_anio');
        setHidden('save-combo-series-c', comboSeriesCEl ? comboSeriesCEl.value : '');
        setHidden('save-combo-metric-c', comboMetricCEl ? comboMetricCEl.value : 'resultado_anio');
        const form = saveConfigBtn.closest('form');
        if (form) form.submit();
      });
    }
  </script>
  <?php if ($monthlyTotalsChart !== [] || $indicatorMonthlyChartsToShow !== [] || $indicatorYearlyCharts !== [] || $collectionMonthlyCharts !== [] || $collectionYearlyCharts !== [] || $comboSeriesMap !== []): ?>
    <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('chart-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script>
      const monthlyTotalsChart = <?php echo json_encode($monthlyTotalsChart, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const recaudosIndicatorMonthlyCharts = <?php echo json_encode($indicatorMonthlyChartsToShow, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const recaudosIndicatorYearlyCharts = <?php echo json_encode($indicatorYearlyCharts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const cobranzaYearlyCharts = <?php echo json_encode($collectionYearlyCharts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const cobranzaMonthlyCharts = <?php echo json_encode($collectionMonthlyCharts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const comboSeriesMap = <?php echo json_encode($comboSeriesMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const cobranzaSelectedYear = <?php echo (int)$selectedYear; ?>;
      const cobranzaCompareYear = <?php echo (int)$selectedCompareYear; ?>;

      const normalizeKey = (value) => {
        const key = String(value || 'chart').replace(/[^a-z0-9_-]+/gi, '-').replace(/^-+|-+$/g, '');
        return key !== '' ? key : 'chart';
      };
      const normalizeSeries = (values) => Array.isArray(values)
        ? values.map((value) => (value === null || value === '' ? null : Number(value)))
        : [];
      const moneyTick = (value) => Number(value || 0).toLocaleString('es-CO', {
        maximumFractionDigits: 0
      });
      const buildMonthlyChart = (element, labels, resultYearSeries, budgetYearSeries, compareYearSeries) => {
        new Chart(element, {
          data: {
            labels,
            datasets: [{
                type: 'bar',
                label: `Resultado ${cobranzaSelectedYear}`,
                data: normalizeSeries(resultYearSeries),
                backgroundColor: 'rgba(13,110,253,.35)',
                borderColor: '#0d6efd',
                borderWidth: 1
              },
              {
                type: 'line',
                label: `Presupuesto ${cobranzaSelectedYear}`,
                data: normalizeSeries(budgetYearSeries),
                borderColor: '#198754',
                backgroundColor: '#198754',
                pointRadius: 2,
                tension: 0.2
              },
              {
                type: 'line',
                label: `Resultado ${cobranzaCompareYear}`,
                data: normalizeSeries(compareYearSeries),
                borderColor: '#6c757d',
                backgroundColor: '#6c757d',
                pointRadius: 2,
                tension: 0.2
              }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: {
                position: 'bottom'
              },
              tooltip: {
                callbacks: {
                  label: (item) => `${item.dataset.label}: ${moneyTick(item.raw)}`
                }
              }
            },
            scales: {
              y: {
                ticks: {
                  callback: moneyTick
                }
              }
            }
          }
        });
      };
      const buildYearlyChart = (element, labels, resultSeries, budgetSeries) => {
        new Chart(element, {
          data: {
            labels,
            datasets: [{
                type: 'bar',
                label: 'Resultado anual',
                data: normalizeSeries(resultSeries),
                backgroundColor: 'rgba(13,110,253,.35)',
                borderColor: '#0d6efd',
                borderWidth: 1
              },
              {
                type: 'line',
                label: 'Presupuesto anual',
                data: normalizeSeries(budgetSeries),
                borderColor: '#198754',
                backgroundColor: '#198754',
                pointRadius: 2,
                tension: 0.2
              }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: {
                position: 'bottom'
              },
              tooltip: {
                callbacks: {
                  label: (item) => `${item.dataset.label}: ${moneyTick(item.raw)}`
                }
              }
            },
            scales: {
              y: {
                ticks: {
                  callback: moneyTick
                }
              }
            }
          }
        });
      };

      // Grafico unico combinable por seleccion de usuario
      const comboCanvas = document.getElementById('combo-chart-main');
      const comboSeriesA = document.getElementById('combo-series-a');
      const comboSeriesB = document.getElementById('combo-series-b');
      const comboSeriesC = document.getElementById('combo-series-c');
      const comboMetricA = document.getElementById('combo-metric-a');
      const comboMetricB = document.getElementById('combo-metric-b');
      const comboMetricC = document.getElementById('combo-metric-c');
      const metricLabel = (metric) => {
        if (metric === 'presupuesto_anio') return `Presupuesto ${cobranzaSelectedYear}`;
        if (metric === 'resultado_comparar') return `Resultado ${cobranzaCompareYear}`;
        return `Resultado ${cobranzaSelectedYear}`;
      };
      const buildComboDataset = (seriesName, metric, color, tension = 0.25) => {
        const series = comboSeriesMap[seriesName];
        if (!series || !Array.isArray(series.labels)) {
          return null;
        }
        return {
          label: `${seriesName} - ${metricLabel(metric)}`,
          data: normalizeSeries(series[metric] || []),
          borderColor: color,
          backgroundColor: color,
          pointRadius: 2,
          tension
        };
      };
      let comboChartInstance = null;
      const renderComboChart = () => {
        if (!comboCanvas || !comboSeriesA || !comboSeriesB || !comboMetricA || !comboMetricB) {
          return;
        }
        const nameA = comboSeriesA.value;
        const nameB = comboSeriesB.value;
        const nameC = comboSeriesC ? comboSeriesC.value : '';
        const metricA = comboMetricA.value || 'resultado_anio';
        const metricB = comboMetricB.value || 'resultado_anio';
        const metricC = comboMetricC ? (comboMetricC.value || 'resultado_anio') : 'resultado_anio';
        const baseSeries = comboSeriesMap[nameA] || comboSeriesMap[nameB] || comboSeriesMap[nameC] || null;
        if (!baseSeries || !Array.isArray(baseSeries.labels) || baseSeries.labels.length === 0) {
          return;
        }
        const datasets = [];
        const dsA = buildComboDataset(nameA, metricA, '#0d6efd');
        const dsB = buildComboDataset(nameB, metricB, '#198754');
        const dsC = nameC !== '' ? buildComboDataset(nameC, metricC, '#dc3545') : null;
        if (dsA) datasets.push(dsA);
        if (dsB) datasets.push(dsB);
        if (dsC) datasets.push(dsC);
        if (datasets.length === 0) {
          return;
        }
        if (comboChartInstance) {
          comboChartInstance.destroy();
        }
        comboChartInstance = new Chart(comboCanvas, {
          type: 'line',
          data: {
            labels: baseSeries.labels,
            datasets
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { position: 'bottom' },
              tooltip: {
                callbacks: {
                  label: (item) => `${item.dataset.label}: ${moneyTick(item.raw)}`
                }
              }
            },
            scales: {
              y: {
                ticks: {
                  callback: moneyTick
                }
              }
            }
          }
        });
      };
      [comboSeriesA, comboSeriesB, comboSeriesC, comboMetricA, comboMetricB, comboMetricC].forEach((el) => {
        if (el) {
          el.addEventListener('change', renderComboChart);
        }
      });
      renderComboChart();

      // Super serie: cumplimiento y crecimiento por indicador (mensual/acumulado)
      const trendCanvas = document.getElementById('trend-chart-main');
      const trendYearlyCanvas = document.getElementById('trend-yearly-chart');
      const trendYearlyNote = document.getElementById('trend-yearly-note');
      const trendDetailBody = document.getElementById('trend-detail-body');
      const trendSeries = document.getElementById('trend-series');
      const trendScope = document.getElementById('trend-scope');
      const trendMode = document.getElementById('trend-mode');
      const normalizeName = (value) => {
        let text = String(value || '').toUpperCase();
        const map = {
          Á: 'A', À: 'A', Â: 'A', Ä: 'A',
          É: 'E', È: 'E', Ê: 'E', Ë: 'E',
          Í: 'I', Ì: 'I', Î: 'I', Ï: 'I',
          Ó: 'O', Ò: 'O', Ô: 'O', Ö: 'O',
          Ú: 'U', Ù: 'U', Û: 'U', Ü: 'U',
          Ñ: 'N'
        };
        text = text.replace(/[ÁÀÂÄÉÈÊËÍÌÎÏÓÒÔÖÚÙÛÜÑ]/g, (ch) => map[ch] || ch);
        text = text.replace(/[^A-Z0-9 ]+/g, ' ').replace(/\s+/g, ' ').trim();
        return text;
      };
      const yearlyByName = {};
      (Array.isArray(recaudosIndicatorYearlyCharts) ? recaudosIndicatorYearlyCharts : []).forEach((item) => {
        const n = normalizeName(item.indicador || item.title || item.key || '');
        if (n) yearlyByName[n] = item;
      });
      const safePercent = (num, den) => {
        const n = Number(num || 0);
        const d = Number(den || 0);
        if (!Number.isFinite(n) || !Number.isFinite(d) || Math.abs(d) <= 0.000001) {
          return null;
        }
        return (n / d) * 100;
      };
      const growthPercent = (cur, prev) => {
        const c = Number(cur || 0);
        const p = Number(prev || 0);
        if (!Number.isFinite(c) || !Number.isFinite(p) || Math.abs(p) <= 0.000001) {
          return null;
        }
        return ((c - p) / Math.abs(p)) * 100;
      };
      const cumulative = (values) => {
        let run = 0;
        return normalizeSeries(values).map((value) => {
          run += Number(value || 0);
          return run;
        });
      };
      let trendChartInstance = null;
      let trendYearlyChartInstance = null;
      const renderTrendDetailTable = (labels, budgetYear, resultYear, budgetCompare, resultCompare) => {
        if (!trendDetailBody) return;
        const html = labels.map((label, idx) => {
          const py = Number(budgetYear[idx] || 0);
          const ry = Number(resultYear[idx] || 0);
          const pc = Number(budgetCompare[idx] || 0);
          const rc = Number(resultCompare[idx] || 0);
          const cumY = safePercent(ry, py);
          const cumC = safePercent(rc, pc);
          const varAbs = ry - rc;
          const varPct = growthPercent(ry, rc);
          const pctFmt = (v) => (v === null ? 'N/A' : `${Number(v).toLocaleString('es-CO', {minimumFractionDigits: 2, maximumFractionDigits: 2})}%`);
          return `<tr>
            <td>${label}</td>
            <td>${moneyTick(py)}</td>
            <td>${moneyTick(ry)}</td>
            <td>${pctFmt(cumY)}</td>
            <td>${moneyTick(pc)}</td>
            <td>${moneyTick(rc)}</td>
            <td>${pctFmt(cumC)}</td>
            <td>${moneyTick(varAbs)}</td>
            <td>${pctFmt(varPct)}</td>
          </tr>`;
        }).join('');
        trendDetailBody.innerHTML = html;
      };
      const renderTrendYearlyChart = (seriesName) => {
        if (!trendYearlyCanvas) return;
        const key = normalizeName(seriesName);
        const y = yearlyByName[key];
        if (!y || !Array.isArray(y.labels) || y.labels.length === 0) {
          if (trendYearlyChartInstance) trendYearlyChartInstance.destroy();
          if (trendYearlyNote) trendYearlyNote.textContent = '';
          return;
        }
        const resultSeries = normalizeSeries(y.resultado || []);
        const budgetRawSeries = normalizeSeries(y.presupuesto || []);
        const budgetSeries = budgetRawSeries.map((v) => {
          const n = Number(v || 0);
          return Math.abs(n) > 0.000001 ? n : null;
        });
        const missingBudgetYears = [];
        y.labels.forEach((lbl, idx) => {
          const r = Number(resultSeries[idx] || 0);
          const b = Number(budgetSeries[idx] || 0);
          if (Math.abs(r) > 0.000001 && Math.abs(b) <= 0.000001) {
            missingBudgetYears.push(String(lbl));
          }
        });
        if (trendYearlyNote) {
          trendYearlyNote.textContent = missingBudgetYears.length > 0
            ? `Lectura: en ${missingBudgetYears.join(', ')} solo hay resultados historicos (sin presupuesto cargado), lo cual es esperado segun tu esquema de carga.`
            : 'Lectura: el presupuesto anual del indicador aparece con datos en todos los anios mostrados.';
        }
        if (trendYearlyChartInstance) trendYearlyChartInstance.destroy();
        trendYearlyChartInstance = new Chart(trendYearlyCanvas, {
          data: {
            labels: y.labels,
            datasets: [{
              type: 'bar',
              label: 'Resultado anual',
              data: resultSeries,
              backgroundColor: 'rgba(25,135,84,.30)',
              borderColor: '#198754',
              borderWidth: 1
            }, {
              type: 'line',
              label: 'Presupuesto anual',
              data: budgetSeries,
              borderColor: '#0d6efd',
              backgroundColor: '#0d6efd',
              pointRadius: 2,
              tension: 0.2,
              spanGaps: false
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { ticks: { callback: moneyTick } } }
          }
        });
      };
      const renderTrendChart = () => {
        if (!trendCanvas || !trendSeries || !trendScope) {
          return;
        }
        const seriesName = trendSeries.value;
        const scope = trendScope.value || 'mes';
        const mode = (trendMode && trendMode.value) ? trendMode.value : 'full';
        const series = comboSeriesMap[seriesName];
        if (!series || !Array.isArray(series.labels) || series.labels.length === 0) {
          return;
        }
        const labels = series.labels;
        const rYear = normalizeSeries(series.resultado_anio || []);
        const bYear = normalizeSeries(series.presupuesto_anio || []);
        const rComp = normalizeSeries(series.resultado_comparar || []);
        const baseActual = scope === 'acum' ? cumulative(rYear) : rYear;
        const baseBudget = scope === 'acum' ? cumulative(bYear) : bYear;
        const baseCompare = scope === 'acum' ? cumulative(rComp) : rComp;
        const bComp = normalizeSeries(series.presupuesto_comparar || []);
        const baseBudgetCompare = scope === 'acum' ? cumulative(bComp) : bComp;
        const cumplimiento = baseActual.map((v, i) => safePercent(v, baseBudget[i]));
        const crecimiento = baseActual.map((v, i) => growthPercent(v, baseCompare[i]));
        const datasets = [];
        if (mode === 'full') {
          datasets.push({
            type: 'bar',
            label: `Resultado ${scope === 'acum' ? 'acum.' : 'mes'} ${cobranzaSelectedYear}`,
            data: baseActual,
            yAxisID: 'yValue',
            backgroundColor: 'rgba(13,110,253,.25)',
            borderColor: '#0d6efd',
            borderWidth: 1
          });
          datasets.push({
            type: 'line',
            label: `Presupuesto ${scope === 'acum' ? 'acum.' : 'mes'} ${cobranzaSelectedYear}`,
            data: baseBudget,
            yAxisID: 'yValue',
            borderColor: '#6c757d',
            backgroundColor: '#6c757d',
            pointRadius: 2,
            tension: 0.25
          });
          datasets.push({
            type: 'line',
            label: `Resultado ${scope === 'acum' ? 'acum.' : 'mes'} ${cobranzaCompareYear}`,
            data: baseCompare,
            yAxisID: 'yValue',
            borderColor: '#198754',
            backgroundColor: '#198754',
            pointRadius: 2,
            tension: 0.25
          });
        }
        datasets.push({
          type: 'line',
          label: `Cumplimiento ${scope === 'acum' ? 'acum.' : 'mes'}`,
          data: cumplimiento,
          yAxisID: 'yPct',
          borderColor: '#fd7e14',
          backgroundColor: '#fd7e14',
          pointRadius: 2,
          tension: 0.25
        });
        datasets.push({
          type: 'line',
          label: `Crecimiento ${scope === 'acum' ? 'acum.' : 'mes'}`,
          data: crecimiento,
          yAxisID: 'yPct',
          borderColor: '#dc3545',
          backgroundColor: '#dc3545',
          pointRadius: 2,
          tension: 0.25
        });
        if (trendChartInstance) {
          trendChartInstance.destroy();
        }
        trendChartInstance = new Chart(trendCanvas, {
          type: 'bar',
          data: {
            labels,
            datasets
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { position: 'bottom' },
              tooltip: {
                callbacks: {
                  label: (item) => {
                    const raw = item.raw;
                    if (raw === null || raw === undefined) return `${item.dataset.label}: N/A`;
                    const axis = item.dataset.yAxisID || 'yPct';
                    if (axis === 'yValue') return `${item.dataset.label}: ${moneyTick(raw)}`;
                    return `${item.dataset.label}: ${Number(raw).toLocaleString('es-CO', {minimumFractionDigits: 2, maximumFractionDigits: 2})}%`;
                  }
                }
              }
            },
            scales: {
              yValue: {
                position: 'left',
                ticks: { callback: moneyTick }
              },
              yPct: {
                position: 'right',
                grid: { drawOnChartArea: false },
                ticks: {
                  callback: (value) => `${Number(value).toLocaleString('es-CO', {minimumFractionDigits: 0, maximumFractionDigits: 0})}%`
                }
              }
            }
          }
        });
        renderTrendDetailTable(labels, baseBudget, baseActual, baseBudgetCompare, baseCompare);
        renderTrendYearlyChart(seriesName);
      };
      if (trendSeries) trendSeries.addEventListener('change', renderTrendChart);
      if (trendScope) trendScope.addEventListener('change', renderTrendChart);
      if (trendMode) trendMode.addEventListener('change', renderTrendChart);
      renderTrendChart();

      const totalsElement = document.getElementById('monthly-totals-chart');
      if (totalsElement && monthlyTotalsChart && Array.isArray(monthlyTotalsChart.labels) && monthlyTotalsChart.labels.length > 0) {
        buildMonthlyChart(
          totalsElement,
          monthlyTotalsChart.labels,
          monthlyTotalsChart.resultado_anio,
          monthlyTotalsChart.presupuesto_anio,
          monthlyTotalsChart.resultado_comparar
        );
      }

      recaudosIndicatorMonthlyCharts.forEach((chart) => {
        const canvasId = `indicator-monthly-${normalizeKey(chart.key)}`;
        const element = document.getElementById(canvasId);
        if (!element) {
          return;
        }
        const labels = Array.isArray(chart.labels) ? chart.labels : [];
        if (labels.length === 0) {
          return;
        }
        buildMonthlyChart(
          element,
          labels,
          chart.resultado_anio,
          chart.presupuesto_anio,
          chart.resultado_comparar
        );
      });

      recaudosIndicatorYearlyCharts.forEach((chart) => {
        const canvasId = `indicator-yearly-${normalizeKey(chart.key)}`;
        const element = document.getElementById(canvasId);
        if (!element) {
          return;
        }
        const labels = Array.isArray(chart.labels) ? chart.labels : [];
        if (labels.length === 0) {
          return;
        }
        buildYearlyChart(
          element,
          labels,
          chart.resultado,
          chart.presupuesto
        );
      });

      cobranzaMonthlyCharts.forEach((chart) => {
        const canvasId = `collection-monthly-${normalizeKey(chart.key)}`;
        const element = document.getElementById(canvasId);
        if (!element) {
          return;
        }
        const labels = Array.isArray(chart.labels) ? chart.labels : [];
        if (labels.length === 0) {
          return;
        }
        buildMonthlyChart(
          element,
          labels,
          chart.resultado_anio,
          chart.presupuesto_anio,
          chart.resultado_comparar
        );
      });

      cobranzaYearlyCharts.forEach((chart) => {
        const canvasId = `collection-yearly-${normalizeKey(chart.key)}`;
        const element = document.getElementById(canvasId);
        if (!element) {
          return;
        }
        const labels = Array.isArray(chart.labels) ? chart.labels : [];
        if (labels.length === 0) {
          return;
        }
        buildYearlyChart(
          element,
          labels,
          chart.resultado,
          chart.presupuesto
        );
      });
    </script>
  <?php endif; ?>
</body>

</html>
