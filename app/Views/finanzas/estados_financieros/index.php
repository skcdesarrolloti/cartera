<?php

declare(strict_types=1);

$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn($path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim((string)$path, '/');
$isPrintView = ((int)($_GET['print'] ?? 0)) === 1;
$autoPrintView = ((int)($_GET['auto_print'] ?? 0)) === 1;
$selectedIncomeProfile = strtolower(trim((string)($selectedIncomeProfile ?? 'niif')));
if (!in_array($selectedIncomeProfile, ['niif', 'gerencial'], true)) {
  $selectedIncomeProfile = 'niif';
}
$selectedMonth = max(1, min(12, (int)($selectedMonth ?? (int)date('n'))));
$selectedNavigationMonth=max(1,min(12,(int)($selectedNavigationMonth??$selectedMonth)));
$monthLabels = [
  1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun',
  7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
];
$selectedPeriodView = ($selectedModule ?? '') === 'notas' ? 'trimestral' : 'mensual';
$selectedVisualView = strtolower(trim((string)($_GET['vista'] ?? 'ejecutiva')));
if (!in_array($selectedVisualView, ['ejecutiva', 'detallada'], true)) {
  $selectedVisualView = 'ejecutiva';
}
$epygShowDetailed = $selectedVisualView === 'detallada';
$incomeProfilePolicy = isset($incomeProfilePolicy) && is_array($incomeProfilePolicy) ? $incomeProfilePolicy : [];
$profileLocked = !empty($incomeProfilePolicy['is_locked']);
$packageExportView = ((int)($_GET['package_export'] ?? 0)) === 1;
$packageExportProfile = strtolower(trim((string)($_GET['package_profile'] ?? $selectedIncomeProfile)));
if (!in_array($packageExportProfile, ['niif', 'gerencial'], true)) {
  $packageExportProfile = $selectedIncomeProfile;
}
$packageExportModules = [
  'balance' => 'Estado de situacion financiera',
  'resultado' => 'Estado de resultados',
  'patrimonio' => 'Estado de cambios en el patrimonio',
  'flujo_caja' => 'Estado de flujo de caja',
  'notas' => 'Notas a los estados financieros',
];
$monthlyBalanceUrl = $url('finanzas/analisis/cuentas')
  . '?tipo=balance_mensual&area_id=' . urlencode((string)$selectedAreaId)
  . '&anio=' . urlencode((string)$selectedYear)
  . '&mes=' . urlencode((string)$selectedMonth);
$monthlyIndicatorsUrl = $url('finanzas/estados-financieros')
  . '?modulo=indicadores&area_id=' . urlencode((string)$selectedAreaId)
  . '&recaudos_area_id=' . urlencode((string)($selectedCollectionAreaId ?? $selectedAreaId))
  . '&anio=' . urlencode((string)$selectedYear)
  . '&mes=' . urlencode((string)$selectedMonth)
  . '&income_profile=' . urlencode((string)$selectedIncomeProfile);

$balanceSummary = (array)($balanceReport['summary'] ?? []);
$balanceSourceYear = (string)($balanceSummary['source_year'] ?? '');
$balanceSourceCompareYear = (string)($balanceSummary['source_compare_year'] ?? '');
$balanceSourceMonthYear = (int)($balanceSummary['source_month_year'] ?? 0);
$balanceSourceMonthCompareYear = (int)($balanceSummary['source_month_compare_year'] ?? 0);
$balanceDataWarnings = [];
if ($selectedModule === 'balance') {
  if ($balanceSourceYear === 'sin_datos') {
    $balanceDataWarnings[] = ($monthLabels[$selectedMonth]??'Corte') . ' ' . (int)$selectedYear . ': balance pendiente de carga o aplicación.';
  } elseif ($balanceSourceYear === 'mensual_fallback') {
    $balanceDataWarnings[] = 'Fuente ' . (int)$selectedYear . ': saldos mensuales del balance.';
  }
  if ($balanceSourceCompareYear === 'sin_datos') {
    $balanceDataWarnings[] = 'Anio comparar ' . (int)$selectedCompareYear . ': sin datos en balance anual ni mensual (1/2/3).';
  } elseif ($balanceSourceCompareYear === 'mensual_fallback') {
    $balanceDataWarnings[] = 'Fuente comparativa ' . (int)$selectedCompareYear . ': saldos mensuales del balance.';
  }
  if ($balanceSourceYear === 'mensual_fallback' || $balanceSourceCompareYear === 'mensual_fallback') {
    $monthLabelYear = (string)($monthLabels[$balanceSourceMonthYear] ?? ('Mes ' . $balanceSourceMonthYear));
    $monthLabelCompare = (string)($monthLabels[$balanceSourceMonthCompareYear] ?? ('Mes ' . $balanceSourceMonthCompareYear));
    $balanceDataWarnings[] = 'Corte usado: actual ' . $monthLabelYear . ' ' . (int)$selectedYear . ' vs comparar ' . $monthLabelCompare . ' ' . (int)$selectedCompareYear . '.';
  }
}
$balancePresentations = (array)($balanceReport['presentations'] ?? []);
$balanceHorizontal = (array)(($balancePresentations['horizontal'] ?? [])['rows'] ?? []);
$balanceVertical = (array)(($balancePresentations['vertical'] ?? [])['rows'] ?? []);
$balanceMajorRows = (array)($balanceReport['major_rows'] ?? []);
$balanceStructuredRows = (array)($balanceReport['structured_rows'] ?? []);
$balanceStructureWarningRows = 0;
$balanceStructureCriticalRows = 0;
foreach ($balanceStructuredRows as $row) {
  if (!is_array($row)) {
    continue;
  }
  $level = (int)($row['nivel'] ?? 2);
  if ($level <= 1) {
    continue;
  }
  $varPctRaw = $row['variacion_relativa_pct'] ?? null;
  if ($varPctRaw === null) {
    continue;
  }
  $varPct = (float)$varPctRaw;
  if (abs($varPct) >= 100.0) {
    $balanceStructureCriticalRows++;
  } elseif (abs($varPct) >= 40.0) {
    $balanceStructureWarningRows++;
  }
}

$resultadoSummary = (array)($resultadoReport['summary'] ?? []);
$resultadoRows = (array)($resultadoReport['rows'] ?? []);
$resultadoMonthlyRows = (array)($resultadoReport['monthly_rows'] ?? []);
$resultadoPresentationLines = (array)($resultadoReport['presentation_lines'] ?? []);
$resultadoIndicatorSources = (array)($resultadoReport['indicator_sources'] ?? []);
$resultadoReportComparar = (array)($resultadoReportComparar ?? []);
$resultadoCompareSummary = (array)($resultadoReportComparar['summary'] ?? []);
$resultadoCompareRows = (array)($resultadoReportComparar['rows'] ?? []);
$resultadoCompareMonthlyRows = (array)($resultadoReportComparar['monthly_rows'] ?? []);
$resultadoComparePresentationLines = (array)($resultadoReportComparar['presentation_lines'] ?? []);
$resultadoIncomeProfile = (string)($resultadoSummary['income_profile'] ?? strtolower((string)($selectedIncomeProfile ?? 'niif')));
$resultadoIncomeProfileLabel = (string)($resultadoSummary['income_profile_label'] ?? ($resultadoIncomeProfile === 'gerencial' ? 'Gerencial' : 'NIIF'));
$resultadoCostosLabel = (string)($resultadoSummary['costos_label'] ?? '6');
$resultadoGastosLabel = (string)($resultadoSummary['gastos_label'] ?? '5');
$resultadoFallbackCostos = !empty($resultadoSummary['fallback_costos_desde_gastos']);
$resultadoFallbackImpuesto = !empty($resultadoSummary['fallback_impuesto_desde_presupuesto']);
$resultadoBuildTag = (string)($resultadoSummary['build_tag'] ?? '');
$resultadoImpuestoSource = (string)($resultadoSummary['impuesto_source'] ?? '');
$resultadoDebugGastosNoOpAcum = (float)($resultadoSummary['debug_gastos_no_op_acum'] ?? 0.0);
$resultadoDebugImpuestoAcum = (float)($resultadoSummary['debug_impuesto_acum'] ?? 0.0);
$resultadoDebugImpuesto54Acum = (float)($resultadoSummary['debug_impuesto_54_acum'] ?? 0.0);
$resultadoDebugCostos6Source = (string)($resultadoSummary['debug_costos_6_source'] ?? '');
$resultadoDebugCostos6LeafAcum = (float)($resultadoSummary['debug_costos_6_leaf_acum'] ?? 0.0);
$resultadoDebugCostos6AllAcum = (float)($resultadoSummary['debug_costos_6_all_acum'] ?? 0.0);
$resultadoDebugCostos6UsedAcum = (float)($resultadoSummary['debug_costos_6_used_acum'] ?? 0.0);
$resultadoDebugImpuesto54LeafAcum = (float)($resultadoSummary['debug_impuesto_54_leaf_acum'] ?? 0.0);
$resultadoDebugImpuesto54AllAcum = (float)($resultadoSummary['debug_impuesto_54_all_acum'] ?? 0.0);
$resultadoRepoBuild = trim((string)($resultadoSummary['repo_build'] ?? ''));
$resultadoDataWarnings = [];
if ($selectedModule === 'resultado') {
  $findAcumResultado = static function (array $rows, string $codigo): float {
    $wanted = strtoupper(trim($codigo));
    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code === $wanted) {
        return (float)($row['acum_resultado'] ?? 0.0);
      }
    }
    return 0.0;
  };
  $ingOpAcum = $findAcumResultado((array)($resultadoRows ?? []), 'ING_OP');
  $ingNoOpAcum = $findAcumResultado((array)($resultadoRows ?? []), 'ING_NO_OP');
  $egresosAcum = $findAcumResultado((array)($resultadoRows ?? []), 'EGRESOS_OP');
  $gastosNoOpAcum = $findAcumResultado((array)($resultadoRows ?? []), 'GASTOS_NO_OP');
  $impuestoAcum = (float)($resultadoSummary['debug_impuesto_acum'] ?? 0.0);
  $presupuestoAcum = 0.0;
  foreach ((array)($resultadoRows ?? []) as $rRow) {
    $presupuestoAcum += abs((float)($rRow['acum_presupuesto'] ?? 0.0));
  }
  if (abs($ingOpAcum) <= 0.000001) {
    $resultadoDataWarnings[] = 'Sin datos en ingresos operacionales (clase 41) para el corte seleccionado.';
  }
  if (abs($ingNoOpAcum) <= 0.000001) {
    $resultadoDataWarnings[] = 'Sin datos en ingresos no operacionales (clase 42) para el corte seleccionado.';
  }
  if (abs($egresosAcum) <= 0.000001) {
    $resultadoDataWarnings[] = 'Sin datos en egresos operacionales (clases 5/6) para el corte seleccionado.';
  }
  if (abs($gastosNoOpAcum) <= 0.000001) {
    $resultadoDataWarnings[] = 'Sin datos en gastos no operacionales (clase 53) para el corte seleccionado.';
  }
  if (abs($impuestoAcum) <= 0.000001) {
    $resultadoDataWarnings[] = 'Sin impuesto cargado en resultado (54/59 o fallback de presupuesto).';
  }
  if ($presupuestoAcum <= 0.000001) {
    $resultadoDataWarnings[] = 'Presupuesto acumulado en cero: no se puede calcular cumplimiento contra presupuesto.';
  }
}
$mergeResultadoPresentationLines = static function (array $current, array $compare): array {
  $compareMap = [];
  foreach ($compare as $line) {
    if (!is_array($line)) {
      continue;
    }
    $key = trim((string)($line['key'] ?? ''));
    if ($key === '') {
      continue;
    }
    $compareMap[$key] = $line;
  }

  $out = [];
  $seen = [];
  foreach ($current as $line) {
    if (!is_array($line)) {
      continue;
    }
    $key = trim((string)($line['key'] ?? ''));
    if ($key === '') {
      continue;
    }
    $seen[$key] = true;
    $cmp = (array)($compareMap[$key] ?? []);
    $actual = $line['resultado'] ?? null;
    $comparar = $cmp['resultado'] ?? null;
    $actualFloat = $actual !== null ? (float)$actual : 0.0;
    $compararFloat = $comparar !== null ? (float)$comparar : 0.0;
    $varAbs = $actual !== null || $comparar !== null ? ($actualFloat - $compararFloat) : null;
    $varPct = ($varAbs !== null && abs($compararFloat) > 0.000001) ? (($varAbs / abs($compararFloat)) * 100.0) : null;

    $line['compare_resultado'] = $comparar;
    $line['variacion_abs'] = $varAbs;
    $line['variacion_pct'] = $varPct;
    $out[] = $line;
  }

  return $out;
};
$resultadoPresentationComparative = $mergeResultadoPresentationLines($resultadoPresentationLines, $resultadoComparePresentationLines);
$resultadoByCode = [];
foreach ($resultadoRows as $resultadoRow) {
  $rowCode = strtoupper(trim((string)($resultadoRow['codigo'] ?? '')));
  if ($rowCode !== '') {
    $resultadoByCode[$rowCode] = $resultadoRow;
  }
}
$resultadoCompareByCode = [];
foreach ($resultadoCompareRows as $resultadoCompareRow) {
  $rowCode = strtoupper(trim((string)($resultadoCompareRow['codigo'] ?? '')));
  if ($rowCode !== '') {
    $resultadoCompareByCode[$rowCode] = $resultadoCompareRow;
  }
}
$resultadoResolveExecutiveRow = static function (array $rowsByCode, string $code): array {
  $safeCode = strtoupper(trim($code));
  if ($safeCode === '') {
    return [];
  }
  if ($safeCode === 'EGRESOS_OP') {
    $egresos = (array)($rowsByCode['EGRESOS_OP'] ?? []);
    $gastosNoOp = (array)($rowsByCode['GASTOS_NO_OP'] ?? []);
    if ($egresos !== [] && $gastosNoOp !== []) {
      foreach (['quarter_presupuesto', 'quarter_resultado', 'acum_presupuesto', 'acum_resultado', 'year_presupuesto', 'year_resultado'] as $fieldKey) {
        $egresos[$fieldKey] =
          (float)($egresos[$fieldKey] ?? 0.0)
          + (float)($gastosNoOp[$fieldKey] ?? 0.0);
      }
      $egresos['quarter_desviacion'] =
        (float)($egresos['quarter_resultado'] ?? 0.0)
        - (float)($egresos['quarter_presupuesto'] ?? 0.0);
      $egresos['acum_desviacion'] =
        (float)($egresos['acum_resultado'] ?? 0.0)
        - (float)($egresos['acum_presupuesto'] ?? 0.0);
      $egresos['year_desviacion'] =
        (float)($egresos['year_resultado'] ?? 0.0)
        - (float)($egresos['year_presupuesto'] ?? 0.0);
      $egresos['quarter_variacion_pct'] = abs((float)($egresos['quarter_presupuesto'] ?? 0.0)) > 0.000001
        ? (((float)$egresos['quarter_desviacion'] / abs((float)$egresos['quarter_presupuesto'])) * 100.0)
        : null;
      $egresos['acum_variacion_pct'] = abs((float)($egresos['acum_presupuesto'] ?? 0.0)) > 0.000001
        ? (((float)$egresos['acum_desviacion'] / abs((float)$egresos['acum_presupuesto'])) * 100.0)
        : null;
      $egresos['year_variacion_pct'] = abs((float)($egresos['year_presupuesto'] ?? 0.0)) > 0.000001
        ? (((float)$egresos['year_desviacion'] / abs((float)$egresos['year_presupuesto'])) * 100.0)
        : null;
    }
    return $egresos !== [] ? $egresos : (array)($rowsByCode['EGRESOS_OP'] ?? []);
  }
  return (array)($rowsByCode[$safeCode] ?? []);
};
$resultadoEjecutivoRows = [];
if ($resultadoByCode !== []) {
  $resultadoEjecutivoDef = [
    ['codigo' => 'ING_OP', 'nombre' => 'Ingresos operacionales (segun perfil)'],
    ['codigo' => 'ING_NO_OP', 'nombre' => 'Ingresos no operacionales (segun perfil)'],
    ['codigo' => 'EGRESOS_OP', 'nombre' => 'Egresos totales (operacionales + no operacionales)'],
    ['codigo' => 'UTIL_OP', 'nombre' => 'Utilidad operacional'],
  ];
  foreach ($resultadoEjecutivoDef as $execDef) {
    $execCode = strtoupper(trim((string)($execDef['codigo'] ?? '')));
    $currentExecRow = $resultadoResolveExecutiveRow($resultadoByCode, $execCode);
    $compareExecRow = $resultadoResolveExecutiveRow($resultadoCompareByCode, $execCode);
    $resultadoEjecutivoRows[] = [
      'codigo' => $execCode,
      'nombre' => (string)($execDef['nombre'] ?? $execCode),
      'row' => $currentExecRow,
      'compare_row' => $compareExecRow,
    ];
  }
}
$utilidadOperacional = (array)($resultadoSummary['utilidad_operacional'] ?? []);
$utilidadAntesImpuestos = (array)($resultadoSummary['utilidad_antes_impuestos'] ?? []);
$utilidadNetaResumen = (array)($resultadoSummary['utilidad_neta'] ?? []);
$utilidadOperacionalComparar = (array)($resultadoCompareSummary['utilidad_operacional'] ?? []);
$utilidadAntesImpuestosComparar = (array)($resultadoCompareSummary['utilidad_antes_impuestos'] ?? []);
$utilidadNetaResumenComparar = (array)($resultadoCompareSummary['utilidad_neta'] ?? []);
$resultadoBuildYoYMetric = static function (array $actualBucket, array $compareBucket, string $field): array {
  $hasActual = array_key_exists($field, $actualBucket) && is_numeric($actualBucket[$field] ?? null);
  $hasCompare = array_key_exists($field, $compareBucket) && is_numeric($compareBucket[$field] ?? null);
  $actualValue = $hasActual ? (float)$actualBucket[$field] : null;
  $compareValue = $hasCompare ? (float)$compareBucket[$field] : null;
  $varAbs = null;
  $varPct = null;
  if ($actualValue !== null || $compareValue !== null) {
    $varAbs = (float)($actualValue ?? 0.0) - (float)($compareValue ?? 0.0);
    if ($compareValue !== null && abs($compareValue) > 0.000001) {
      $varPct = ($varAbs / abs($compareValue)) * 100.0;
    }
  }
  return [
    'actual' => $actualValue,
    'compare' => $compareValue,
    'var_abs' => $varAbs,
    'var_pct' => $varPct,
  ];
};
$resultadoKpiUtilOpQuarter = $resultadoBuildYoYMetric($utilidadOperacional, $utilidadOperacionalComparar, 'quarter_resultado');
$resultadoKpiUtilOpAcum = $resultadoBuildYoYMetric($utilidadOperacional, $utilidadOperacionalComparar, 'acum_resultado');
$resultadoKpiUtilAntesQuarter = $resultadoBuildYoYMetric($utilidadAntesImpuestos, $utilidadAntesImpuestosComparar, 'quarter_resultado');
$resultadoKpiUtilAntesAcum = $resultadoBuildYoYMetric($utilidadAntesImpuestos, $utilidadAntesImpuestosComparar, 'acum_resultado');
$resultadoKpiUtilNetaQuarter = $resultadoBuildYoYMetric($utilidadNetaResumen, $utilidadNetaResumenComparar, 'quarter_resultado');
$resultadoKpiUtilNetaAcum = $resultadoBuildYoYMetric($utilidadNetaResumen, $utilidadNetaResumenComparar, 'acum_resultado');
$resultadoIsMonthlyView = $selectedPeriodView === 'mensual';
$resultadoKpiMainLabel = $resultadoIsMonthlyView ? 'Acum. corte' : 'Corte';
$resultadoKpiAuxLabel = $resultadoIsMonthlyView ? 'Mes corte' : 'Acumulado';
$resultadoKpiUtilOpMain = $resultadoIsMonthlyView ? $resultadoKpiUtilOpAcum : $resultadoKpiUtilOpQuarter;
$resultadoKpiUtilOpAux = $resultadoIsMonthlyView ? $resultadoKpiUtilOpQuarter : $resultadoKpiUtilOpAcum;
$resultadoKpiUtilAntesMain = $resultadoIsMonthlyView ? $resultadoKpiUtilAntesAcum : $resultadoKpiUtilAntesQuarter;
$resultadoKpiUtilAntesAux = $resultadoIsMonthlyView ? $resultadoKpiUtilAntesQuarter : $resultadoKpiUtilAntesAcum;
$resultadoKpiUtilNetaMain = $resultadoIsMonthlyView ? $resultadoKpiUtilNetaAcum : $resultadoKpiUtilNetaQuarter;
$resultadoKpiUtilNetaAux = $resultadoIsMonthlyView ? $resultadoKpiUtilNetaQuarter : $resultadoKpiUtilNetaAcum;
$resultadoHeadMain = 'Resultado del mes';
$resultadoHeadMainVarAbs = $resultadoIsMonthlyView ? 'Corte Var abs.' : 'T Var abs.';
$resultadoHeadMainVarPct = $resultadoIsMonthlyView ? 'Corte Var. %' : 'T Var. %';
$resultadoHeadAux = 'Acumulado enero–corte';
$resultadoHeadAuxPart = 'Acumulado';

$patrimonioSummary = (array)(($patrimonioReport ?? [])['summary'] ?? []);
$patrimonioRows = (array)(($patrimonioReport ?? [])['rows'] ?? []);
$patrimonioTopInsights = (array)(($patrimonioReport ?? [])['top_insights'] ?? []);
$patrimonioMonthlyRows = isset($patrimonioMonthlyRows) && is_array($patrimonioMonthlyRows) ? $patrimonioMonthlyRows : [];
$patrimonioChartOptions = [
  'saldo_inicial' => 'Saldo inicial',
  'aumentos' => 'Aumentos',
  'disminuciones' => 'Disminuciones',
  'saldo_final' => 'Saldo final',
  'variacion_abs' => 'Variacion absoluta',
];
$patrimonioHistoryRows = isset($patrimonioHistoryRows) && is_array($patrimonioHistoryRows) ? $patrimonioHistoryRows : [];
usort($patrimonioHistoryRows, static fn(array $a, array $b): int => ((int)($a['anio'] ?? 0)) <=> ((int)($b['anio'] ?? 0)));
$patrimonioHistoryByYear = [];
foreach ($patrimonioHistoryRows as $hRow) {
  $hYear = (int)($hRow['anio'] ?? 0);
  if ($hYear <= 0) {
    continue;
  }
  $patrimonioHistoryByYear[$hYear] = $hRow;
}
$patrimonioSelectedYear = (int)$selectedYear;
$patrimonioCurrentSeriesMap = [];
foreach ($patrimonioChartOptions as $metricKey => $metricLabel) {
  $compareYearRow = (array)($patrimonioHistoryByYear[(int)($selectedYear - 1)] ?? []);
  $patrimonioCurrentSeriesMap[$metricKey] = [
    'label' => $metricLabel,
    'labels' => ['Dic ' . (string)($selectedYear - 1), (string)($monthLabels[(int)$selectedMonth] ?? 'Mes') . ' ' . (string)$selectedYear],
    'values' => [$compareYearRow[$metricKey] ?? null, $patrimonioSummary[$metricKey] ?? null],
  ];
}
$patrimonioYearlySeriesMap = [];
foreach ($patrimonioChartOptions as $metricKey => $metricLabel) {
  $labels = [];
  $values = [];
  foreach ($patrimonioHistoryRows as $hRow) {
    $labels[] = (string)($monthLabels[(int)($hRow['mes'] ?? 12)] ?? 'Dic') . ' ' . (string)($hRow['anio'] ?? '');
    $values[] = $hRow[$metricKey] ?? null;
  }
  $patrimonioYearlySeriesMap[$metricKey] = [
    'label' => $metricLabel,
    'labels' => $labels,
    'values' => $values,
  ];
}

$patrimonioComponentOptions = [];
foreach ($patrimonioRows as $pRow) {
  if (!is_array($pRow)) {
    continue;
  }
  $code = trim((string)($pRow['codigo'] ?? ''));
  if ($code === '') {
    continue;
  }
  $patrimonioComponentOptions[$code] = trim((string)($pRow['label'] ?? $code));
}
foreach ($patrimonioMonthlyRows as $pmRow) {
  if (!is_array($pmRow)) {
    continue;
  }
  foreach ((array)($pmRow['componentes'] ?? []) as $compCode => $compRow) {
    $safeCompCode = trim((string)$compCode);
    if ($safeCompCode === '') {
      continue;
    }
    $compData = (array)$compRow;
    $compLabel = trim((string)($compData['label'] ?? ''));
    if ($compLabel === '') {
      $compLabel = trim((string)($patrimonioComponentOptions[$safeCompCode] ?? $safeCompCode));
    }
    $patrimonioComponentOptions[$safeCompCode] = $compLabel;
  }
}
foreach ($patrimonioHistoryRows as $phRow) {
  if (!is_array($phRow)) {
    continue;
  }
  foreach ((array)($phRow['componentes'] ?? []) as $compCode => $compRow) {
    $safeCompCode = trim((string)$compCode);
    if ($safeCompCode === '') {
      continue;
    }
    $compData = (array)$compRow;
    $compLabel = trim((string)($compData['label'] ?? ''));
    if ($compLabel === '') {
      $compLabel = trim((string)($patrimonioComponentOptions[$safeCompCode] ?? $safeCompCode));
    }
    $patrimonioComponentOptions[$safeCompCode] = $compLabel;
  }
}
ksort($patrimonioComponentOptions, SORT_STRING);
$patrimonioDefaultComponentKey = '';
if ($patrimonioComponentOptions !== []) {
  $firstKey = array_key_first($patrimonioComponentOptions);
  $patrimonioDefaultComponentKey = is_string($firstKey) ? $firstKey : '';
}
$patrimonioMonthlyComponentSeriesMap = [];
foreach ($patrimonioComponentOptions as $compCode => $compLabel) {
  $labels = [];
  $valuesCurrent = [];
  $valuesCompare = [];
  $valuesVariation = [];
  foreach ($patrimonioMonthlyRows as $pmRow) {
    if (!is_array($pmRow)) {
      continue;
    }
    $labels[] = (string)($pmRow['label'] ?? ('Mes ' . (string)($pmRow['mes'] ?? '')));
    $compData = (array)((array)($pmRow['componentes'] ?? [])[$compCode] ?? []);
    $valuesCurrent[] = $compData['actual_saldo_final'] ?? null;
    $valuesCompare[] = $compData['comparar_saldo'] ?? null;
    $valuesVariation[] = $compData['variacion_abs'] ?? null;
  }
  $patrimonioMonthlyComponentSeriesMap[$compCode] = [
    'label' => $compLabel,
    'labels' => $labels,
    'current_label' => (string)$selectedYear,
    'compare_label' => (string)$selectedCompareYear,
    'current_values' => $valuesCurrent,
    'compare_values' => $valuesCompare,
    'variation_values' => $valuesVariation,
  ];
}
$patrimonioYearlyComponentSeriesMap = [];
foreach ($patrimonioComponentOptions as $compCode => $compLabel) {
  $labels = [];
  $values = [];
  foreach ($patrimonioHistoryRows as $phRow) {
    if (!is_array($phRow)) {
      continue;
    }
    $historyYear = (int)($phRow['anio'] ?? 0);
    if ($historyYear <= 0) {
      continue;
    }
    $labels[] = (string)($monthLabels[(int)($phRow['mes'] ?? 12)] ?? 'Dic') . ' ' . (string)$historyYear;
    $compData = (array)((array)($phRow['componentes'] ?? [])[$compCode] ?? []);
    $value = $compData['saldo_final'] ?? null;
    $values[] = $value;
  }
  $patrimonioYearlyComponentSeriesMap[$compCode] = [
    'label' => $compLabel,
    'labels' => $labels,
    'values' => $values,
  ];
}

$flujoCajaSummary = (array)(($flujoCajaReport ?? [])['summary'] ?? []);
$flujoCajaDirectoRows = (array)(($flujoCajaReport ?? [])['directo_rows'] ?? []);
$flujoCajaIndirectoRows = (array)(($flujoCajaReport ?? [])['indirecto_rows'] ?? []);
// La diferencia se informa; no se presenta como un ajuste ni como flujo conciliado.
$flowVisibleRows = static fn(array $rows): array => array_values(array_filter($rows,
  static fn(array $row): bool => !str_starts_with((string)($row['linea'] ?? ''), 'Ajuste de conciliacion')
    && !str_starts_with((string)($row['linea'] ?? ''), 'Flujo neto conciliado')));
$flujoCajaDirectoRows = $flowVisibleRows($flujoCajaDirectoRows);
$flujoCajaIndirectoRows = $flowVisibleRows($flujoCajaIndirectoRows);
$flujoCajaSources = (array)(($flujoCajaReport ?? [])['sources'] ?? []);
$flujoCajaMetrics = (array)(($flujoCajaReport ?? [])['metrics'] ?? []);
$flujoCxCBreakdown = (array)(($flujoCajaReport ?? [])['cxc_breakdown'] ?? []);
$flujoCxCBreakdownRows = array_values(array_filter((array)($flujoCxCBreakdown['rows'] ?? []), static fn($row): bool => is_array($row)));
$flujoVariacionesAuditoria = array_values(array_filter((array)(($flujoCajaReport ?? [])['variaciones_auditoria'] ?? []), static fn($row): bool => is_array($row)));
$flujoTopDrenajes = array_values(array_filter((array)(($flujoCajaReport ?? [])['top_drenajes'] ?? []), static fn($row): bool => is_array($row)));
$flujoTopCuentasDrenaje = array_values(array_filter((array)(($flujoCajaReport ?? [])['top_cuentas_drenaje'] ?? []), static fn($row): bool => is_array($row)));
$flujoTopCuentasImpactoNegativoMostrado = (float)(($flujoCajaReport ?? [])['top_cuentas_impacto_negativo_mostrado'] ?? 0.0);
$flujoTopCuentasImpactoNegativoTotal = (float)(($flujoCajaReport ?? [])['top_cuentas_impacto_negativo_total'] ?? 0.0);
$flujoCuentasCriticas = array_values(array_filter((array)(($flujoCajaReport ?? [])['cuentas_criticas'] ?? []), static fn($row): bool => is_array($row)));
$flujoUmbralCriticoPct = (float)(($flujoCajaReport ?? [])['umbral_critico_pct'] ?? 5.0);
$flujoPeriodoActualLabel = (string)($flujoCajaSummary['periodo_actual_label'] ?? ('Dic ' . (string)$selectedYear));
$flujoPeriodoCompararLabel = (string)($flujoCajaSummary['periodo_comparar_label'] ?? ('Dic ' . (string)$selectedCompareYear));
$flujoCompareMode = (string)($flujoCajaSummary['compare_mode'] ?? 'encadenado');
$flujoCompareModeLabel = (string)($flujoCajaSummary['compare_mode_label'] ?? 'Encadenado mensual');
$flujoUmbralCriticoValor = (float)($flujoCajaSummary['umbral_critico_valor'] ?? 0.0);
$flujoUmbralCriticoBaseLabel = (string)($flujoCajaSummary['umbral_critico_base_label'] ?? 'Ingresos operacionales del periodo');
$flujoMonthlyHistory = isset($flujoCajaReport['monthly_history']) && is_array($flujoCajaReport['monthly_history']) ? $flujoCajaReport['monthly_history'] : [];
$flujoYearlyHistory = isset($flujoCajaReport['yearly_history']) && is_array($flujoCajaReport['yearly_history']) ? $flujoCajaReport['yearly_history'] : [];
$flujoSelectedMetric = 'variacion_efectivo';
$flujoMetricOptions = [
  'flujo_operacion_directo' => 'Operacion (directo)',
  'flujo_operacion_indirecto' => 'Operacion (indirecto)',
  'flujo_inversion' => 'Inversion',
  'flujo_financiacion' => 'Financiacion',
  'variacion_efectivo' => 'Variacion real de efectivo',
  'variacion_cxc' => 'Variacion CxC (13)',
  'variacion_cxp' => 'Variacion CxP (22/23/24/25/26/28)',
  'variacion_activos_no_corrientes' => 'Variacion activos no corrientes (15-19)',
  'variacion_deuda_financiera' => 'Variacion deuda financiera (21)',
  'variacion_aportes_capital' => 'Variacion aportes capital (31/32)',
  'variacion_dividendos_declarados' => 'Variacion dividendos declarados (35)',
  'conciliacion_directa' => 'Conciliacion metodo directo',
  'conciliacion_indirecta' => 'Conciliacion metodo indirecto',
  'conciliacion_max_pct' => 'Conciliacion maxima (%)',
  'caja_libre_post_inversion' => 'Caja libre post-inversion',
  'necesidad_financiamiento' => 'Necesidad de financiacion',
  'operacion_mas_financiacion' => 'Operacion + financiacion',
  'inversion_requerida' => 'Inversion requerida',
  'cobertura_inversion_pct' => 'Cobertura de inversion (%)',
];
$monthLabelsShort = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];
$flujoMonthlySeriesMap = [];
foreach ($flujoMetricOptions as $metricKey => $metricLabel) {
  $labels = [];
  $values = [];
  foreach ($flujoMonthlyHistory as $mRow) {
    $m = (int)($mRow['mes'] ?? 0);
    if ($m < 1 || $m > 12) {
      continue;
    }
    if ($m > (int)$selectedMonth) {
      continue;
    }
    $labels[] = (string)($monthLabelsShort[$m] ?? ('M' . $m));
    $values[] = (float)($mRow[$metricKey] ?? 0.0);
  }
  $flujoMonthlySeriesMap[$metricKey] = ['label' => $metricLabel, 'labels' => $labels, 'values' => $values];
}
$flujoMonthlyCoreRows = [];
foreach ($flujoMonthlyHistory as $mRow) {
  $m = (int)($mRow['mes'] ?? 0);
  if ($m < 1 || $m > 12 || $m > (int)$selectedMonth) {
    continue;
  }
  $flujoMonthlyCoreRows[] = [
    'mes' => $m,
    'label' => (string)($monthLabelsShort[$m] ?? ('Mes ' . $m)),
    'operacion_indirecta' => (float)($mRow['flujo_operacion_indirecto'] ?? 0.0),
    'inversion' => (float)($mRow['flujo_inversion'] ?? 0.0),
    'financiacion' => (float)($mRow['flujo_financiacion'] ?? 0.0),
    'ajuste_conciliacion' => (float)($mRow['conciliacion_indirecta'] ?? 0.0),
    'variacion_efectivo' => (float)($mRow['variacion_efectivo'] ?? 0.0),
  ];
}
$flujoYearlySeriesMap = [];
foreach ($flujoMetricOptions as $metricKey => $metricLabel) {
  $labels = [];
  $values = [];
  foreach ($flujoYearlyHistory as $yRow) {
    $y = (int)($yRow['anio'] ?? 0);
    if ($y <= 0) {
      continue;
    }
    $labels[] = (string)$y;
    $values[] = (float)($yRow[$metricKey] ?? 0.0);
  }
  $flujoYearlySeriesMap[$metricKey] = ['label' => $metricLabel, 'labels' => $labels, 'values' => $values];
}
$flujoSelectedMonthMetricValue = 0.0;
foreach ($flujoMonthlyHistory as $mRow) {
  if ((int)($mRow['mes'] ?? 0) === (int)$selectedMonth) {
    $flujoSelectedMonthMetricValue = (float)($mRow[$flujoSelectedMetric] ?? 0.0);
    break;
  }
}
$flowAuditRowsView = (array)($flowAuditRows ?? []);
$flowAuditSummaryView = (array)($flowAuditSummary ?? []);
$flowAuditHistoryView = (array)($flowAuditHistory ?? []);
$flowAuditStateLabels = [
  'pendiente' => 'PENDIENTE',
  'ok' => 'OK',
  'observacion' => 'OBSERVACION',
  'no_aplica' => 'NO APLICA',
];
$flowAuditStateBadges = [
  'pendiente' => 'secondary',
  'ok' => 'success',
  'observacion' => 'warning',
  'no_aplica' => 'info',
];

$indicadoresSummary = (array)(($indicadoresReport ?? [])['summary'] ?? []);
$indicadoresAnalysis = (array)($indicadoresAnalysis ?? []);
$indicadoresHeadline = (string)($indicadoresAnalysis['headline'] ?? 'Analisis de indicadores disponible.');
$indicadoresDiagnostics = isset($indicadoresAnalysis['diagnostics']) && is_array($indicadoresAnalysis['diagnostics']) ? $indicadoresAnalysis['diagnostics'] : [];
$indicadoresRisks = isset($indicadoresAnalysis['risks']) && is_array($indicadoresAnalysis['risks']) ? $indicadoresAnalysis['risks'] : [];
$indicadoresStrengths = isset($indicadoresAnalysis['strengths']) && is_array($indicadoresAnalysis['strengths']) ? $indicadoresAnalysis['strengths'] : [];
$indicadoresObservations = isset($indicadoresAnalysis['observations']) && is_array($indicadoresAnalysis['observations']) ? $indicadoresAnalysis['observations'] : [];
$indicadoresPriorities = isset($indicadoresAnalysis['priorities']) && is_array($indicadoresAnalysis['priorities']) ? $indicadoresAnalysis['priorities'] : [];
$indicadoresRows = (array)(($indicadoresReport ?? [])['rows'] ?? []);
$indicadoresCompareSummary = (array)(($indicadoresCompareReport ?? [])['summary'] ?? []);
$indicadoresCompareRows = (array)(($indicadoresCompareReport ?? [])['rows'] ?? []);
$indicadoresComponentChecklist = (array)(($indicadoresReport ?? [])['component_checklist'] ?? []);
$indicadoresCompareComponentChecklist = (array)(($indicadoresCompareReport ?? [])['component_checklist'] ?? []);
$indicadoresComponentRows = isset($indicadoresComponentChecklist['rows']) && is_array($indicadoresComponentChecklist['rows'])
  ? (array)$indicadoresComponentChecklist['rows']
  : [];
$indicadoresCompareComponentRows = isset($indicadoresCompareComponentChecklist['rows']) && is_array($indicadoresCompareComponentChecklist['rows'])
  ? (array)$indicadoresCompareComponentChecklist['rows']
  : [];
$indicadoresComponentByCode = [];
foreach ($indicadoresComponentRows as $componentRow) {
  if (!is_array($componentRow)) {
    continue;
  }
  $componentCode = strtoupper(trim((string)($componentRow['codigo'] ?? '')));
  if ($componentCode === '') {
    continue;
  }
  $indicadoresComponentByCode[$componentCode] = $componentRow;
}
$indicadoresCompareComponentByCode = [];
foreach ($indicadoresCompareComponentRows as $componentRow) {
  if (!is_array($componentRow)) {
    continue;
  }
  $componentCode = strtoupper(trim((string)($componentRow['codigo'] ?? '')));
  if ($componentCode === '') {
    continue;
  }
  $indicadoresCompareComponentByCode[$componentCode] = $componentRow;
}
$indicadoresRowsByCode = [];
foreach ($indicadoresRows as $indicatorRow) {
  $code = strtoupper(trim((string)($indicatorRow['codigo'] ?? '')));
  if ($code === '') {
    continue;
  }
  $indicadoresRowsByCode[$code] = $indicatorRow;
}
$indicadoresCompareRowsByCode = [];
foreach ($indicadoresCompareRows as $indicatorRow) {
  $code = strtoupper(trim((string)($indicatorRow['codigo'] ?? '')));
  if ($code === '') {
    continue;
  }
  $indicadoresCompareRowsByCode[$code] = $indicatorRow;
}
$resolveComponentTraceLines = static function (string $componentCode, array $componentsByCode): array {
  $safeCode = strtoupper(trim($componentCode));
  if ($safeCode === '' || !isset($componentsByCode[$safeCode]) || !is_array($componentsByCode[$safeCode])) {
    return [];
  }
  $componentRow = (array)$componentsByCode[$safeCode];
  $details = isset($componentRow['mapeos_detalle']) && is_array($componentRow['mapeos_detalle'])
    ? (array)$componentRow['mapeos_detalle']
    : [];
  $lines = [];
  foreach ($details as $detail) {
    if (!is_array($detail)) {
      continue;
    }
    $source = strtolower(trim((string)($detail['fuente'] ?? 'resultado'))) === 'balance' ? 'balance' : 'resultado';
    $account = trim((string)($detail['cuenta_codigo'] ?? ''));
    $mode = strtolower(trim((string)($detail['match_mode'] ?? 'exact'))) === 'prefix' ? 'prefijo' : 'exacta';
    $sign = ((int)($detail['signo'] ?? 1)) < 0 ? '-' : '+';
    $baseValue = array_key_exists('valor_base', $detail) && is_numeric((string)$detail['valor_base']) ? (float)$detail['valor_base'] : 0.0;
    $appliedValue = array_key_exists('valor_aplicado', $detail) && is_numeric((string)$detail['valor_aplicado']) ? (float)$detail['valor_aplicado'] : $baseValue;
    $lines[] = strtoupper($source)
      . ': ' . $sign . $account . ' (' . $mode . ')'
      . ' | base ' . number_format($baseValue, 2, ',', '.')
      . ' | aplicado ' . number_format($appliedValue, 2, ',', '.');
  }
  $componentAnnual = array_key_exists('anual', $componentRow) && is_numeric((string)($componentRow['anual'] ?? null))
    ? (float)$componentRow['anual']
    : null;
  if ($lines !== [] && $componentAnnual !== null) {
    $mappedAppliedTotal = 0.0;
    foreach ($details as $detail) {
      if (!is_array($detail)) {
        continue;
      }
      if (array_key_exists('valor_aplicado', $detail) && is_numeric((string)$detail['valor_aplicado'])) {
        $mappedAppliedTotal += (float)$detail['valor_aplicado'];
      } elseif (array_key_exists('valor_base', $detail) && is_numeric((string)$detail['valor_base'])) {
        $mappedAppliedTotal += (float)$detail['valor_base'];
      }
    }
    $traceDelta = round($mappedAppliedTotal - $componentAnnual, 2);
    if (abs($traceDelta) > 0.01) {
      $lines[] = 'Ajuste modelo aplicado: ' . number_format($mappedAppliedTotal, 2, ',', '.')
        . ' -> componente ' . number_format($componentAnnual, 2, ',', '.')
        . ' | diferencia ' . number_format($traceDelta, 2, ',', '.');
      if ($safeCode === 'C_GASTOS_OPERATIVOS') {
        $lines[] = 'Nota NIIF: este componente puede restar depreciacion/amortizacion (prefijo 5160) al bloque 51.';
      }
    }
  }
  if ($lines === []) {
    $formulaText = trim((string)($componentRow['formula_text'] ?? ''));
    if ($formulaText !== '') {
      $lines[] = 'Formula componente: ' . strtoupper($formulaText);
      preg_match_all('/[A-Z_][A-Z0-9_]*/', strtoupper($formulaText), $tokenMatches);
      $tokens = array_values(array_unique($tokenMatches[0] ?? []));
      foreach ($tokens as $token) {
        $tokenCode = strtoupper(trim((string)$token));
        if ($tokenCode === '' || !isset($componentsByCode[$tokenCode]) || !is_array($componentsByCode[$tokenCode])) {
          continue;
        }
        $child = (array)$componentsByCode[$tokenCode];
        $childCriteria = trim((string)($child['criterio'] ?? ''));
        $childAnnual = array_key_exists('anual', $child) && is_numeric((string)($child['anual'] ?? null))
          ? (float)$child['anual']
          : null;
        $childLine = $tokenCode;
        if ($childCriteria !== '') {
          $childLine .= ': ' . $childCriteria;
        }
        if ($childAnnual !== null) {
          $childLine .= ' | anual ' . number_format($childAnnual, 2, ',', '.');
        }
        $lines[] = $childLine;
      }
    }
  }
  return $lines;
};
$indicadoresCollectionBaseCurrent = isset($indicadoresReport['collection_base_monthly']) && is_array($indicadoresReport['collection_base_monthly'])
  ? (array)$indicadoresReport['collection_base_monthly']
  : [];
$indicadoresCollectionBaseCompare = isset($indicadoresCompareReport['collection_base_monthly']) && is_array($indicadoresCompareReport['collection_base_monthly'])
  ? (array)$indicadoresCompareReport['collection_base_monthly']
  : [];
$selectedMonthIntIndic = max(1, min(12, (int)$selectedMonth));
$findCollectionBaseByMonth = static function (array $rows, int $month): array {
  foreach ($rows as $row) {
    if (!is_array($row)) {
      continue;
    }
    if ((int)($row['mes'] ?? 0) === $month) {
      return $row;
    }
  }
  return [];
};
$collectionBaseMonthCurrent = $findCollectionBaseByMonth($indicadoresCollectionBaseCurrent, $selectedMonthIntIndic);
$collectionBaseMonthCompare = $findCollectionBaseByMonth($indicadoresCollectionBaseCompare, $selectedMonthIntIndic);
$collectionCutoffMonthLabels = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];
$collectionCutoffLabel = 'Ene-' . (string)($collectionCutoffMonthLabels[$selectedMonthIntIndic] ?? (string)$selectedMonthIntIndic);
$buildCollectionCutoffAnalysis = static function (array $rows, int $cutoffMonth, string $cutoffLabel): array {
  $sum = [
    'facturacion_resultado' => 0.0,
    'recaudos_resultado' => 0.0,
    'saldo_cartera_resultado' => 0.0,
  ];
  $countWithData = [
    'facturacion_resultado' => 0,
    'recaudos_resultado' => 0,
    'saldo_cartera_resultado' => 0,
  ];
  $rowsByMonth = [];
  foreach ($rows as $row) {
    if (!is_array($row)) {
      continue;
    }
    $month = (int)($row['mes'] ?? 0);
    if ($month < 1 || $month > 12) {
      continue;
    }
    $rowsByMonth[$month] = $row;
  }
  for ($month = 1; $month <= $cutoffMonth; $month++) {
    $row = (array)($rowsByMonth[$month] ?? []);
    foreach (array_keys($sum) as $key) {
      $value = (float)($row[$key] ?? 0.0);
      $sum[$key] += $value;
      if (abs($value) > 0.000001) {
        $countWithData[$key]++;
      }
    }
  }

  // Conserva la base anualizada 12M que usa la pantalla y solo limita los meses comparados.
  $facturacionAvg12 = $sum['facturacion_resultado'] / 12.0;
  $recaudosAvg12 = $sum['recaudos_resultado'] / 12.0;
  $saldoAvg12 = $sum['saldo_cartera_resultado'] / 12.0;
  $originFor = static function (string $label, int $monthsWithData) use ($cutoffMonth, $cutoffLabel): string {
    return 'Otros indicadores mensual (' . $label . ', corte ' . $cutoffLabel
      . ', meses con dato: ' . (string)$monthsWithData . '/' . (string)$cutoffMonth . ')';
  };

  $variablesByCode = [
    'RECAUDOS_TOTALES' => [
      'codigo' => 'RECAUDOS_TOTALES',
      'nombre' => 'Recaudos totales al corte',
      'valor' => $recaudosAvg12,
      'origen' => $originFor('promedio 12M con meses del corte', (int)$countWithData['recaudos_resultado']),
      'unidad' => 'COP',
    ],
    'FACTURACION_TOTAL' => [
      'codigo' => 'FACTURACION_TOTAL',
      'nombre' => 'Facturacion total al corte',
      'valor' => $facturacionAvg12,
      'origen' => $originFor('promedio 12M con meses del corte', (int)$countWithData['facturacion_resultado']),
      'unidad' => 'COP',
    ],
    'SALDO_CARTERA_FIN_MES' => [
      'codigo' => 'SALDO_CARTERA_FIN_MES',
      'nombre' => 'Saldo cartera fin de mes al corte',
      'valor' => $saldoAvg12,
      'origen' => $originFor('promedio 12M con meses del corte', (int)$countWithData['saldo_cartera_resultado']),
      'unidad' => 'COP',
    ],
  ];

  return [
    'variables_by_code' => $variablesByCode,
    'indicator_values' => [
      'EFECTIVIDAD_RECAUDO_PCT' => abs($facturacionAvg12) > 0.000001 ? (($recaudosAvg12 / $facturacionAvg12) * 100.0) : null,
      'COBERTURA_RECAUDO_CARTERA_PCT' => abs($saldoAvg12) > 0.000001 ? ($recaudosAvg12 / $saldoAvg12) : null,
      'SALDO_CARTERA_SOBRE_FACTURACION_PCT' => abs($facturacionAvg12) > 0.000001 ? (($saldoAvg12 / $facturacionAvg12) * 100.0) : null,
    ],
    'cutoff_label' => $cutoffLabel,
    'cutoff_month' => $cutoffMonth,
  ];
};
$collectionCutoffCurrent = $buildCollectionCutoffAnalysis($indicadoresCollectionBaseCurrent, $selectedMonthIntIndic, $collectionCutoffLabel);
$collectionCutoffCompare = $buildCollectionCutoffAnalysis($indicadoresCollectionBaseCompare, $selectedMonthIntIndic, $collectionCutoffLabel);
$collectionCutoffVariablesForIndicator = static function (string $indicatorCode, array $cutoffData): array {
  $variablesByCode = isset($cutoffData['variables_by_code']) && is_array($cutoffData['variables_by_code'])
    ? (array)$cutoffData['variables_by_code']
    : [];
  return match (strtoupper(trim($indicatorCode))) {
    'EFECTIVIDAD_RECAUDO_PCT' => array_values(array_filter([
      $variablesByCode['RECAUDOS_TOTALES'] ?? null,
      $variablesByCode['FACTURACION_TOTAL'] ?? null,
    ])),
    'COBERTURA_RECAUDO_CARTERA_PCT' => array_values(array_filter([
      $variablesByCode['RECAUDOS_TOTALES'] ?? null,
      $variablesByCode['SALDO_CARTERA_FIN_MES'] ?? null,
    ])),
    'SALDO_CARTERA_SOBRE_FACTURACION_PCT' => array_values(array_filter([
      $variablesByCode['SALDO_CARTERA_FIN_MES'] ?? null,
      $variablesByCode['FACTURACION_TOTAL'] ?? null,
    ])),
    default => [],
  };
};
$balanceMonthlyRowsForIndicators = isset($balanceMonthlyRows) && is_array($balanceMonthlyRows) ? (array)$balanceMonthlyRows : [];
$sumSnapshotByPrefixesForIndicators = static function (array $snapshot, array $prefixes): float {
  $codes = [];
  foreach ($snapshot as $rawCode => $_rawValue) {
    $code = preg_replace('/\D+/', '', (string)$rawCode) ?? '';
    if ($code !== '') {
      $codes[$code] = true;
    }
  }
  $isLeafCode = static function (string $code) use ($codes): bool {
    foreach ($codes as $other => $_) {
      $other = (string)$other;
      if ($other !== $code && str_starts_with($other, $code) && strlen($other) > strlen($code)) {
        return false;
      }
    }
    return true;
  };
  $sum = 0.0;
  foreach ($snapshot as $rawCode => $rawValue) {
    $code = preg_replace('/\D+/', '', (string)$rawCode) ?? '';
    if ($code === '' || !$isLeafCode($code)) {
      continue;
    }
    foreach ($prefixes as $prefix) {
      $prefixCode = preg_replace('/\D+/', '', (string)$prefix) ?? '';
      if ($prefixCode !== '' && str_starts_with($code, $prefixCode)) {
        $sum += (float)$rawValue;
        break;
      }
    }
  }
  return $sum;
};
$buildCarteraCutoffAnalysis = static function (
  array $balanceRows,
  array $resultadoRows,
  int $cutoffMonth,
  string $side,
  string $cutoffLabel,
  callable $sumSnapshotByPrefixes
): array {
  $balanceByMonth = [];
  foreach ($balanceRows as $row) {
    if (!is_array($row)) {
      continue;
    }
    $month = (int)($row['mes'] ?? 0);
    if ($month >= 1 && $month <= 12) {
      $balanceByMonth[$month] = $row;
    }
  }
  $resultadoByMonth = [];
  foreach ($resultadoRows as $row) {
    if (!is_array($row)) {
      continue;
    }
    $month = (int)($row['mes'] ?? 0);
    if ($month >= 1 && $month <= 12) {
      $resultadoByMonth[$month] = $row;
    }
  }

  $carteraSum = 0.0;
  $ingresosSum = 0.0;
  $carteraMonths = 0;
  $ingresosMonths = 0;
  $snapshotKey = $side === 'compare' ? 'comparar' : 'actual';
  for ($month = 1; $month <= $cutoffMonth; $month++) {
    $balanceRow = (array)($balanceByMonth[$month] ?? []);
    $snapshot = isset($balanceRow[$snapshotKey]) && is_array($balanceRow[$snapshotKey])
      ? (array)$balanceRow[$snapshotKey]
      : [];
    $carteraValue = $sumSnapshotByPrefixes($snapshot, ['13']);
    $carteraSum += $carteraValue;
    if (abs($carteraValue) > 0.000001) {
      $carteraMonths++;
    }

    $resultadoRow = (array)($resultadoByMonth[$month] ?? []);
    $ingresosValue = (float)($resultadoRow['resultado_ing_oper'] ?? 0.0);
    $ingresosSum += $ingresosValue;
    if (abs($ingresosValue) > 0.000001) {
      $ingresosMonths++;
    }
  }

  $carteraAvg12 = $carteraSum / 12.0;
  $ingresosAvg12 = $ingresosSum / 12.0;
  $dias = abs($ingresosAvg12) > 0.000001 ? (($carteraAvg12 / $ingresosAvg12) * 360.0) : null;
  $rotacion = abs($carteraAvg12) > 0.000001 ? ($ingresosAvg12 / $carteraAvg12) : null;
  $origin = static function (string $sourceLabel, int $monthsWithData) use ($cutoffLabel, $cutoffMonth): string {
    return $sourceLabel . ' (promedio 12M con meses del corte ' . $cutoffLabel
      . ', meses con dato: ' . (string)$monthsWithData . '/' . (string)$cutoffMonth . ')';
  };

  $variablesByCode = [
    'C_CARTERA_CLIENTES' => [
      'codigo' => 'C_CARTERA_CLIENTES',
      'nombre' => 'Cartera clientes promedio al corte',
      'valor' => $carteraAvg12,
      'origen' => $origin('Balance mensual prefijo 13', $carteraMonths),
      'unidad' => 'COP',
    ],
    'C_INGRESOS_OPERATIVOS' => [
      'codigo' => 'C_INGRESOS_OPERATIVOS',
      'nombre' => 'Ingresos operativos promedio al corte',
      'valor' => $ingresosAvg12,
      'origen' => $origin('Resultado mensual prefijo 41', $ingresosMonths),
      'unidad' => 'COP',
    ],
    '360' => [
      'codigo' => '360',
      'nombre' => 'Constante',
      'valor' => 360.0,
      'origen' => 'Constante',
      'unidad' => '',
    ],
  ];

  return [
    'variables_by_code' => $variablesByCode,
    'indicator_values' => [
      'DIAS_CARTERA' => $dias,
      'ROTACION_CARTERA_DIAS' => $rotacion,
    ],
    'cutoff_label' => $cutoffLabel,
    'cutoff_month' => $cutoffMonth,
  ];
};
$carteraCutoffCurrent = $buildCarteraCutoffAnalysis(
  $balanceMonthlyRowsForIndicators,
  $resultadoMonthlyRows,
  $selectedMonthIntIndic,
  'current',
  $collectionCutoffLabel,
  $sumSnapshotByPrefixesForIndicators
);
$carteraCutoffCompare = $buildCarteraCutoffAnalysis(
  $balanceMonthlyRowsForIndicators,
  $resultadoCompareMonthlyRows,
  $selectedMonthIntIndic,
  'compare',
  $collectionCutoffLabel,
  $sumSnapshotByPrefixesForIndicators
);
$carteraCutoffVariablesForIndicator = static function (string $indicatorCode, array $cutoffData): array {
  $variablesByCode = isset($cutoffData['variables_by_code']) && is_array($cutoffData['variables_by_code'])
    ? (array)$cutoffData['variables_by_code']
    : [];
  $base = array_values(array_filter([
    $variablesByCode['C_CARTERA_CLIENTES'] ?? null,
    $variablesByCode['C_INGRESOS_OPERATIVOS'] ?? null,
  ]));
  if (strtoupper(trim($indicatorCode)) === 'DIAS_CARTERA' && isset($variablesByCode['360'])) {
    $base[] = $variablesByCode['360'];
  }
  return $base;
};
$resolveIndicadorFormula = static function ($code, array $rowsByCode): string {
  $safeCode = strtoupper(trim((string)$code));
  if ($safeCode === '' || !isset($rowsByCode[$safeCode])) {
    return 'N/A';
  }
  $formula = trim((string)($rowsByCode[$safeCode]['formula'] ?? ''));
  return $formula !== '' ? $formula : 'N/A';
};
$resolveIndicadorMeta = static function ($code, array $rowsByCode): ?float {
  $safeCode = strtoupper(trim((string)$code));
  if ($safeCode === '' || !isset($rowsByCode[$safeCode])) {
    return null;
  }
  if (!array_key_exists('meta', $rowsByCode[$safeCode])) {
    return null;
  }
  $meta = $rowsByCode[$safeCode]['meta'];
  return $meta !== null ? (float)$meta : null;
};
$resolveIndicadorMetaRecomendada = static function ($code, array $rowsByCode): ?array {
  $safeCode = strtoupper(trim((string)$code));
  if ($safeCode === '' || !isset($rowsByCode[$safeCode])) {
    return null;
  }
  $row = (array)$rowsByCode[$safeCode];
  if (!array_key_exists('meta_recomendada', $row) || $row['meta_recomendada'] === null) {
    return null;
  }
  return [
    'meta' => (float)$row['meta_recomendada'],
    'observacion' => trim((string)($row['meta_recomendada_observacion'] ?? '')),
  ];
};
$formatIndicadorConUnidad = static function ($value, string $unit): string {
  if ($value === null || $value === '' || !is_numeric($value)) {
    return 'Sin dato';
  }
  $normalizedUnit = strtolower(trim($unit));
  $formatted = number_format((float)$value, 2, ',', '.');
  if ($normalizedUnit === '%') {
    return $formatted . '%';
  }
  if ($normalizedUnit === 'dias') {
    return $formatted . ' dias';
  }
  if ($normalizedUnit === 'veces') {
    return $formatted . 'x';
  }
  return $formatted;
};
$extractIndicadorFormulaTokens = static function (string $formula): array {
  $reserved = [
    'IF',
    'SI',
    'ABS',
    'MAX',
    'MIN',
    'ROUND',
    'REDONDEAR',
    'NULLIF',
    'AND',
    'OR',
    'NOT',
    'TRUE',
    'FALSE',
    'PI',
  ];
  preg_match_all('/[A-Z_][A-Z0-9_]*|[0-9]+(?:\.[0-9]+)?/', strtoupper($formula), $matches);
  $tokens = [];
  $seen = [];
  foreach ((array)($matches[0] ?? []) as $token) {
    $token = strtoupper(trim((string)$token));
    if ($token === '' || isset($seen[$token])) {
      continue;
    }
    if (preg_match('/^[0-9]+(?:\.[0-9]+)?$/', $token) !== 1 && in_array($token, $reserved, true)) {
      continue;
    }
    $seen[$token] = true;
    $tokens[] = $token;
  }
  return $tokens;
};
$resolveIndicadorRowByCodes = static function (array $rowsByCode, array $codes): array {
  foreach ($codes as $code) {
    $safeCode = strtoupper(trim((string)$code));
    if ($safeCode !== '' && isset($rowsByCode[$safeCode]) && is_array($rowsByCode[$safeCode])) {
      $row = (array)$rowsByCode[$safeCode];
      $row['_resolved_code'] = $safeCode;
      return $row;
    }
  }
  return [];
};
$resolveIndicadorAnnualByCodes = static function (array $rowsByCode, array $componentsByCode, array $codes): ?float {
  foreach ($codes as $code) {
    $safeCode = strtoupper(trim((string)$code));
    if ($safeCode === '') {
      continue;
    }
    if (isset($rowsByCode[$safeCode]) && is_array($rowsByCode[$safeCode])) {
      $value = $rowsByCode[$safeCode]['anual'] ?? null;
      if ($value !== null && is_numeric($value)) {
        return (float)$value;
      }
    }
    if (isset($componentsByCode[$safeCode]) && is_array($componentsByCode[$safeCode])) {
      $value = $componentsByCode[$safeCode]['anual'] ?? null;
      if ($value !== null && is_numeric($value)) {
        return (float)$value;
      }
    }
  }
  return null;
};
$normalizeIndicadorTaxRate = static function (?float $rawRate): ?float {
  if ($rawRate === null || !is_finite($rawRate)) {
    return null;
  }
  $rate = (float)$rawRate;
  if (abs($rate) > 1.0) {
    $rate /= 100.0;
  }
  if (!is_finite($rate)) {
    return null;
  }
  return max(0.0, min(1.0, $rate));
};
$resolveIndicadorFormulaVariables = static function (
  string $formula,
  array $componentsByCode,
  array $rowsByCode,
  array $variablesPreset = []
) use ($extractIndicadorFormulaTokens): array {
  $tokens = $extractIndicadorFormulaTokens($formula);
  $variables = [];
  $variablesByCode = [];
  foreach ($variablesPreset as $presetRow) {
    if (!is_array($presetRow)) {
      continue;
    }
    $presetCode = strtoupper(trim((string)($presetRow['codigo'] ?? '')));
    if ($presetCode === '') {
      continue;
    }
    $variablesByCode[$presetCode] = [
      'codigo' => $presetCode,
      'nombre' => trim((string)($presetRow['nombre'] ?? $presetCode)),
      'valor' => $presetRow['valor'] ?? null,
      'origen' => trim((string)($presetRow['origen'] ?? 'Base interna')),
      'unidad' => trim((string)($presetRow['unidad'] ?? '')),
    ];
  }
  foreach ($tokens as $token) {
    if (preg_match('/^[0-9]+(?:\.[0-9]+)?$/', $token) === 1) {
      $variables[] = [
        'codigo' => $token,
        'nombre' => 'Constante numerica',
        'valor' => (float)$token,
        'unidad' => '',
        'origen' => 'Constante',
      ];
      continue;
    }
    $safeToken = strtoupper(trim((string)$token));
    if ($safeToken !== '' && isset($variablesByCode[$safeToken])) {
      $variables[] = $variablesByCode[$safeToken];
      continue;
    }
    if (isset($componentsByCode[$token]) && is_array($componentsByCode[$token])) {
      $component = (array)$componentsByCode[$token];
      $variables[] = [
        'codigo' => $token,
        'nombre' => trim((string)($component['nombre'] ?? $token)),
        'valor' => isset($component['anual']) && is_numeric($component['anual']) ? (float)$component['anual'] : null,
        'unidad' => trim((string)($component['unidad'] ?? '')),
        'origen' => 'Componente',
      ];
      continue;
    }
    if (isset($rowsByCode[$token]) && is_array($rowsByCode[$token])) {
      $indicator = (array)$rowsByCode[$token];
      $variables[] = [
        'codigo' => $token,
        'nombre' => trim((string)($indicator['nombre'] ?? $token)),
        'valor' => isset($indicator['anual']) && is_numeric($indicator['anual']) ? (float)$indicator['anual'] : null,
        'unidad' => trim((string)($indicator['unidad'] ?? '')),
        'origen' => 'Indicador',
      ];
      continue;
    }
    $variables[] = [
      'codigo' => $token,
      'nombre' => 'Variable no encontrada',
      'valor' => null,
      'unidad' => '',
      'origen' => 'Sin fuente',
    ];
  }
  return $variables;
};
$appendIndicadorVariable = static function (array &$variables, array $variable): void {
  $code = strtoupper(trim((string)($variable['codigo'] ?? '')));
  if ($code === '') {
    $variables[] = $variable;
    return;
  }
  foreach ($variables as $existing) {
    $existingCode = strtoupper(trim((string)($existing['codigo'] ?? '')));
    if ($existingCode !== '' && $existingCode === $code) {
      return;
    }
  }
  $variables[] = $variable;
};
$computeIndicadorNopat = static function (array $rowsByCode, array $componentsByCode) use ($resolveIndicadorAnnualByCodes, $normalizeIndicadorTaxRate): array {
  $ebitValue = $resolveIndicadorAnnualByCodes(
    $rowsByCode,
    $componentsByCode,
    ['UTIL_OP', 'UTILIDAD_OPERACIONAL', 'EBIT', 'C_UTILIDAD_OPERACIONAL', 'C_EBIT']
  );
  $taxPct = $resolveIndicadorAnnualByCodes(
    $rowsByCode,
    $componentsByCode,
    ['C_TASA_IMPUESTO_EFECTIVA', 'TASA_IMPUESTO_EFECTIVA', 'IMPUESTO_EFECTIVO_PCT', 'TASA_IMPUESTO']
  );
  $taxRate = $normalizeIndicadorTaxRate($taxPct);
  $nopatValue = null;
  if ($ebitValue !== null && $taxRate !== null) {
    $nopatValue = $ebitValue * (1.0 - $taxRate);
  }
  return [
    'value' => $nopatValue,
    'ebit' => $ebitValue,
    'tax_pct' => $taxPct,
    'tax_rate' => $taxRate,
  ];
};
$safeDivPct = static function (?float $numerator, ?float $denominator): ?float {
  if ($numerator === null || $denominator === null || abs($denominator) <= 0.000001) {
    return null;
  }
  return ($numerator / $denominator) * 100.0;
};
$valorGeneracionFormulas = [
  'NOPAT' => 'C_EBIT * (1 - C_TASA_IMPUESTO_EFECTIVA)',
  'ROI' => '(C_GANANCIA_NETA / C_INVERSION_TOTAL) * 100',
  'ROIC' => '(NOPAT / C_INVERSION_TOTAL) * 100',
  'ROE' => isset($indicadoresReport['roe_cutoff']) ? '(C_UTILIDAD_NETA / C_PATRIMONIO_PROMEDIO) * 100' : '(C_UTILIDAD_NETA / C_PATRIMONIO_TOTAL) * 100',
  'ROCE' => '(C_EBIT / (C_ACTIVOS_TOTALES - C_PASIVO_CORRIENTE)) * 100',
  'ROA' => '(C_UTILIDAD_NETA / C_ACTIVOS_TOTALES) * 100',
];
foreach((array)($indicadoresReport['period_indicators']??[])as$periodCode=>$periodMetric){
  if(isset($valorGeneracionFormulas[$periodCode]))$valorGeneracionFormulas[$periodCode]=$periodMetric['cut']['formula'];
}
$valorGeneracionMeta = [
  'NOPAT' => [
    'category' => 'Rentabilidad',
    'factor_definition' => 'Utilidad operativa neta despues de impuestos, sin efecto de estructura financiera.',
    'what_measures' => 'Capacidad economica real del negocio para generar valor operativo recurrente.',
    'interpretation' => 'Creciente y positivo fortalece creacion de valor; negativo o decreciente sostenido requiere ajuste operativo.',
    'higher_is_better' => true,
    'threshold_green' => null,
    'threshold_yellow' => null,
  ],
  'ROI' => [
    'category' => 'Rentabilidad',
    'factor_definition' => 'Retorno sobre la inversion total.',
    'what_measures' => 'Eficiencia global con la que la inversion se transforma en ganancia.',
    'interpretation' => 'Mayor ROI indica mejor rendimiento del capital invertido; caidas persistentes alertan menor productividad.',
    'higher_is_better' => true,
    'threshold_green' => 6.0,
    'threshold_yellow' => 3.0,
  ],
  'ROIC' => [
    'category' => 'Rentabilidad',
    'factor_definition' => 'Retorno del capital invertido operativo (con NOPAT).',
    'what_measures' => 'Rentabilidad del capital realmente comprometido en la operacion.',
    'interpretation' => 'Debe sostenerse en crecimiento y, idealmente, por encima del costo de capital para confirmar creacion de valor.',
    'higher_is_better' => true,
    'threshold_green' => 8.0,
    'threshold_yellow' => 4.0,
  ],
  'ROE' => [
    'category' => 'Rentabilidad',
    'factor_definition' => 'Retorno sobre el patrimonio de los accionistas.',
    'what_measures' => 'Capacidad de la empresa para remunerar el capital propio.',
    'interpretation' => 'ROE alto y estable mejora atractivo para accionistas; volatilidad alta puede reflejar riesgo financiero.',
    'higher_is_better' => true,
    'threshold_green' => 10.0,
    'threshold_yellow' => 5.0,
  ],
  'ROCE' => [
    'category' => 'Rentabilidad',
    'factor_definition' => 'Retorno sobre capital empleado (EBIT / capital empleado).',
    'what_measures' => 'Eficiencia operativa del capital comprometido (activos netos operativos).',
    'interpretation' => 'ROCE robusto confirma calidad operativa; niveles bajos suelen anticipar deterioro de eficiencia.',
    'higher_is_better' => true,
    'threshold_green' => 8.0,
    'threshold_yellow' => 4.0,
  ],
  'ROA' => [
    'category' => 'Rentabilidad',
    'factor_definition' => 'Retorno sobre activos totales.',
    'what_measures' => 'Capacidad de los activos para generar utilidad neta.',
    'interpretation' => 'Mayor ROA implica mejor uso del activo; ROA bajo sugiere activos ociosos o margenes insuficientes.',
    'higher_is_better' => true,
    'threshold_green' => 4.0,
    'threshold_yellow' => 2.0,
  ],
];
$resolveValorGeneracionSemaforo = static function (
  string $metricId,
  ?float $actual,
  ?float $compare,
  ?float $variationAbs,
  array $meta,
  ?float $policyTarget,
  string $policySource,
  string $unit,
  float $warningTolerancePct = 10.0
) use ($formatIndicadorConUnidad): array {
  if ($actual === null) {
    return ['level' => 'secondary', 'label' => 'Sin base', 'warning' => 'Sin dato anual para evaluar el factor.'];
  }

  $higherIsBetter = !isset($meta['higher_is_better']) || (bool)$meta['higher_is_better'];
  if ($policyTarget !== null) {
    $safeTolerance = max(0.0, min(40.0, $warningTolerancePct)) / 100.0;
    $policyTargetAbs = max(abs($policyTarget), 0.000001);

    if ($metricId === 'NOPAT' && abs($policyTarget) <= 0.000001) {
      if ($actual > 0.0) {
        return ['level' => 'success', 'label' => 'Verde', 'warning' => $policySource . ': NOPAT positivo, cumple politica interna de no destruccion de valor.'];
      }
      if (abs($actual) <= 0.000001) {
        return ['level' => 'warning', 'label' => 'Amarillo', 'warning' => $policySource . ': NOPAT en punto de equilibrio; se requiere margen operativo adicional.'];
      }
      return ['level' => 'danger', 'label' => 'Rojo', 'warning' => $policySource . ': NOPAT negativo, no cumple politica interna.'];
    }

    if ($higherIsBetter) {
      $alertThreshold = $policyTarget - ($policyTargetAbs * $safeTolerance);
      if ($actual >= $policyTarget) {
        return ['level' => 'success', 'label' => 'Verde', 'warning' => $policySource . ': cumple meta (' . $formatIndicadorConUnidad($policyTarget, $unit) . ').'];
      }
      if ($actual >= $alertThreshold) {
        return ['level' => 'warning', 'label' => 'Amarillo', 'warning' => $policySource . ': cercano a meta (' . $formatIndicadorConUnidad($policyTarget, $unit) . ').'];
      }
      return ['level' => 'danger', 'label' => 'Rojo', 'warning' => $policySource . ': por debajo de meta (' . $formatIndicadorConUnidad($policyTarget, $unit) . ').'];
    }

    $alertThreshold = $policyTarget + ($policyTargetAbs * $safeTolerance);
    if ($actual <= $policyTarget) {
      return ['level' => 'success', 'label' => 'Verde', 'warning' => $policySource . ': cumple meta (' . $formatIndicadorConUnidad($policyTarget, $unit) . ').'];
    }
    if ($actual <= $alertThreshold) {
      return ['level' => 'warning', 'label' => 'Amarillo', 'warning' => $policySource . ': cercano a meta (' . $formatIndicadorConUnidad($policyTarget, $unit) . ').'];
    }
    return ['level' => 'danger', 'label' => 'Rojo', 'warning' => $policySource . ': por encima de meta (' . $formatIndicadorConUnidad($policyTarget, $unit) . ').'];
  }

  if ($metricId === 'NOPAT') {
    if ($actual <= 0.0) {
      return ['level' => 'danger', 'label' => 'Rojo', 'warning' => 'NOPAT no positivo: la operacion no esta generando valor economico neto.'];
    }
    if ($compare !== null && $actual < $compare) {
      return ['level' => 'warning', 'label' => 'Amarillo', 'warning' => 'NOPAT positivo, pero en deterioro frente al anio comparar.'];
    }
    return ['level' => 'success', 'label' => 'Verde', 'warning' => 'NOPAT positivo y con tendencia estable o creciente.'];
  }

  $green = isset($meta['threshold_green']) && is_numeric($meta['threshold_green']) ? (float)$meta['threshold_green'] : null;
  $yellow = isset($meta['threshold_yellow']) && is_numeric($meta['threshold_yellow']) ? (float)$meta['threshold_yellow'] : null;

  if ($actual < 0.0) {
    return ['level' => 'danger', 'label' => 'Rojo', 'warning' => 'Retorno negativo: destruye rentabilidad del capital asociado.'];
  }
  if ($green !== null && $actual >= $green) {
    if ($variationAbs !== null && $variationAbs < -0.5) {
      return ['level' => 'warning', 'label' => 'Amarillo', 'warning' => 'Nivel adecuado, pero con deterioro material frente al anio comparar.'];
    }
    return ['level' => 'success', 'label' => 'Verde', 'warning' => 'Retorno en rango robusto para lectura gerencial.'];
  }
  if ($yellow !== null && $actual >= $yellow) {
    return ['level' => 'warning', 'label' => 'Amarillo', 'warning' => 'Retorno medio: requiere seguimiento de tendencia y palancas operativas.'];
  }
  return ['level' => 'danger', 'label' => 'Rojo', 'warning' => 'Retorno bajo para estandar gerencial: priorizar plan de mejora.'];
};
$indicadoresValorGeneracionConfig = [
  ['id' => 'NOPAT', 'label' => 'NOPAT', 'codes' => ['NOPAT', 'C_NOPAT'], 'unit' => 'COP'],
  ['id' => 'ROI', 'label' => 'ROI', 'codes' => ['ROI', 'ROI_INV'], 'unit' => '%'],
  ['id' => 'ROIC', 'label' => 'ROIC', 'codes' => ['ROIC', 'RETORNO_CAPITAL_INVERTIDO'], 'unit' => '%'],
  ['id' => 'ROE', 'label' => 'ROE', 'codes' => ['ROE', 'RETORNO_PATRIMONIO'], 'unit' => '%'],
  ['id' => 'ROCE', 'label' => 'ROCE', 'codes' => ['ROCE'], 'unit' => '%'],
  ['id' => 'ROA', 'label' => 'ROA', 'codes' => ['ROA'], 'unit' => '%'],
];
$valorGeneracionPolicyToleranceByMetric = [
  'NOPAT' => 0.0,
  'ROI' => 10.0,
  'ROIC' => 8.0,
  'ROE' => 10.0,
  'ROCE' => 8.0,
  'ROA' => 10.0,
];
$indicadoresValorGeneracionRows = [];
foreach ($indicadoresValorGeneracionConfig as $metric) {
  $metricId = strtoupper(trim((string)($metric['id'] ?? '')));
  if ($metricId === '') {
    continue;
  }
  $candidateCodes = isset($metric['codes']) && is_array($metric['codes']) ? (array)$metric['codes'] : [];
  $currentRow = $resolveIndicadorRowByCodes($indicadoresRowsByCode, $candidateCodes);
  $compareRow = $resolveIndicadorRowByCodes($indicadoresCompareRowsByCode, $candidateCodes);

  $formula = trim((string)($currentRow['formula'] ?? ''));
  if ($formula === '') {
    $formula = trim((string)($compareRow['formula'] ?? ''));
  }
  if ($formula === '') {
    $formula = (string)($valorGeneracionFormulas[$metricId] ?? '');
  }

  $unit = trim((string)($currentRow['unidad'] ?? ''));
  if ($unit === '') {
    $unit = trim((string)($compareRow['unidad'] ?? ''));
  }
  if ($unit === '') {
    $unit = trim((string)($metric['unit'] ?? ''));
  }

  $currentValue = (isset($currentRow['anual']) && is_numeric($currentRow['anual'])) ? (float)$currentRow['anual'] : null;
  $compareValue = (isset($compareRow['anual']) && is_numeric($compareRow['anual'])) ? (float)$compareRow['anual'] : null;

  $currentNopat = $computeIndicadorNopat($indicadoresRowsByCode, $indicadoresComponentByCode);
  $compareNopat = $computeIndicadorNopat($indicadoresCompareRowsByCode, $indicadoresCompareComponentByCode);

  if ($metricId === 'NOPAT') {
    if ($currentValue === null) {
      $currentValue = isset($currentNopat['value']) && is_numeric($currentNopat['value']) ? (float)$currentNopat['value'] : null;
    }
    if ($compareValue === null) {
      $compareValue = isset($compareNopat['value']) && is_numeric($compareNopat['value']) ? (float)$compareNopat['value'] : null;
    }
  } elseif ($metricId === 'ROI') {
    if ($currentValue === null) {
      $num = $resolveIndicadorAnnualByCodes($indicadoresRowsByCode, $indicadoresComponentByCode, ['UTIL_NETA', 'UTILIDAD_NETA', 'GANANCIA_NETA', 'C_UTILIDAD_NETA', 'C_GANANCIA_NETA']);
      $den = $resolveIndicadorAnnualByCodes($indicadoresRowsByCode, $indicadoresComponentByCode, ['C_INVERSION_TOTAL', 'INVERSION_TOTAL', 'C_ACTIVOS_TOTALES']);
      $currentValue = $safeDivPct($num, $den);
    }
    if ($compareValue === null) {
      $num = $resolveIndicadorAnnualByCodes($indicadoresCompareRowsByCode, $indicadoresCompareComponentByCode, ['UTIL_NETA', 'UTILIDAD_NETA', 'GANANCIA_NETA', 'C_UTILIDAD_NETA', 'C_GANANCIA_NETA']);
      $den = $resolveIndicadorAnnualByCodes($indicadoresCompareRowsByCode, $indicadoresCompareComponentByCode, ['C_INVERSION_TOTAL', 'INVERSION_TOTAL', 'C_ACTIVOS_TOTALES']);
      $compareValue = $safeDivPct($num, $den);
    }
  } elseif ($metricId === 'ROIC') {
    if ($currentValue === null) {
      $num = isset($currentNopat['value']) && is_numeric($currentNopat['value']) ? (float)$currentNopat['value'] : null;
      $den = $resolveIndicadorAnnualByCodes($indicadoresRowsByCode, $indicadoresComponentByCode, ['C_INVERSION_TOTAL', 'INVERSION_TOTAL', 'C_ACTIVOS_TOTALES']);
      $currentValue = $safeDivPct($num, $den);
    }
    if ($compareValue === null) {
      $num = isset($compareNopat['value']) && is_numeric($compareNopat['value']) ? (float)$compareNopat['value'] : null;
      $den = $resolveIndicadorAnnualByCodes($indicadoresCompareRowsByCode, $indicadoresCompareComponentByCode, ['C_INVERSION_TOTAL', 'INVERSION_TOTAL', 'C_ACTIVOS_TOTALES']);
      $compareValue = $safeDivPct($num, $den);
    }
  } elseif ($metricId === 'ROE') {
    if (isset($indicadoresReport['roe_cutoff'])) {
      $currentValue=$indicadoresReport['roe_cutoff']['value'];
      $compareValue=$indicadoresCompareReport['roe_cutoff']['value']??null;
    } else {
    if ($currentValue === null) {
      $num = $resolveIndicadorAnnualByCodes($indicadoresRowsByCode, $indicadoresComponentByCode, ['UTIL_NETA', 'UTILIDAD_NETA', 'GANANCIA_NETA', 'C_UTILIDAD_NETA', 'C_GANANCIA_NETA']);
      $den = $resolveIndicadorAnnualByCodes($indicadoresRowsByCode, $indicadoresComponentByCode, ['C_PATRIMONIO_TOTAL', 'PATRIMONIO_TOTAL']);
      $currentValue = $safeDivPct($num, $den);
    }
    if ($compareValue === null) {
      $num = $resolveIndicadorAnnualByCodes($indicadoresCompareRowsByCode, $indicadoresCompareComponentByCode, ['UTIL_NETA', 'UTILIDAD_NETA', 'GANANCIA_NETA', 'C_UTILIDAD_NETA', 'C_GANANCIA_NETA']);
      $den = $resolveIndicadorAnnualByCodes($indicadoresCompareRowsByCode, $indicadoresCompareComponentByCode, ['C_PATRIMONIO_TOTAL', 'PATRIMONIO_TOTAL']);
      $compareValue = $safeDivPct($num, $den);
    }
    }
  } elseif ($metricId === 'ROCE') {
    if ($currentValue === null) {
      $num = $resolveIndicadorAnnualByCodes($indicadoresRowsByCode, $indicadoresComponentByCode, ['UTIL_OP', 'UTILIDAD_OPERACIONAL', 'EBIT', 'C_UTILIDAD_OPERACIONAL', 'C_EBIT']);
      $capitalEmpleado = $resolveIndicadorAnnualByCodes($indicadoresRowsByCode, $indicadoresComponentByCode, ['C_CAPITAL_EMPLEADO', 'CAPITAL_EMPLEADO']);
      if ($capitalEmpleado === null) {
        $activos = $resolveIndicadorAnnualByCodes($indicadoresRowsByCode, $indicadoresComponentByCode, ['C_ACTIVOS_TOTALES', 'ACTIVOS_TOTALES']);
        $pasivoCorriente = $resolveIndicadorAnnualByCodes($indicadoresRowsByCode, $indicadoresComponentByCode, ['C_PASIVO_CORRIENTE', 'PASIVO_CORRIENTE']);
        $capitalEmpleado = ($activos !== null && $pasivoCorriente !== null) ? ($activos - $pasivoCorriente) : null;
      }
      $currentValue = $safeDivPct($num, $capitalEmpleado);
    }
    if ($compareValue === null) {
      $num = $resolveIndicadorAnnualByCodes($indicadoresCompareRowsByCode, $indicadoresCompareComponentByCode, ['UTIL_OP', 'UTILIDAD_OPERACIONAL', 'EBIT', 'C_UTILIDAD_OPERACIONAL', 'C_EBIT']);
      $capitalEmpleado = $resolveIndicadorAnnualByCodes($indicadoresCompareRowsByCode, $indicadoresCompareComponentByCode, ['C_CAPITAL_EMPLEADO', 'CAPITAL_EMPLEADO']);
      if ($capitalEmpleado === null) {
        $activos = $resolveIndicadorAnnualByCodes($indicadoresCompareRowsByCode, $indicadoresCompareComponentByCode, ['C_ACTIVOS_TOTALES', 'ACTIVOS_TOTALES']);
        $pasivoCorriente = $resolveIndicadorAnnualByCodes($indicadoresCompareRowsByCode, $indicadoresCompareComponentByCode, ['C_PASIVO_CORRIENTE', 'PASIVO_CORRIENTE']);
        $capitalEmpleado = ($activos !== null && $pasivoCorriente !== null) ? ($activos - $pasivoCorriente) : null;
      }
      $compareValue = $safeDivPct($num, $capitalEmpleado);
    }
  } elseif ($metricId === 'ROA') {
    if ($currentValue === null) {
      $num = $resolveIndicadorAnnualByCodes($indicadoresRowsByCode, $indicadoresComponentByCode, ['UTIL_NETA', 'UTILIDAD_NETA', 'GANANCIA_NETA', 'C_UTILIDAD_NETA', 'C_GANANCIA_NETA']);
      $den = $resolveIndicadorAnnualByCodes($indicadoresRowsByCode, $indicadoresComponentByCode, ['C_ACTIVOS_TOTALES', 'ACTIVOS_TOTALES']);
      $currentValue = $safeDivPct($num, $den);
    }
    if ($compareValue === null) {
      $num = $resolveIndicadorAnnualByCodes($indicadoresCompareRowsByCode, $indicadoresCompareComponentByCode, ['UTIL_NETA', 'UTILIDAD_NETA', 'GANANCIA_NETA', 'C_UTILIDAD_NETA', 'C_GANANCIA_NETA']);
      $den = $resolveIndicadorAnnualByCodes($indicadoresCompareRowsByCode, $indicadoresCompareComponentByCode, ['C_ACTIVOS_TOTALES', 'ACTIVOS_TOTALES']);
      $compareValue = $safeDivPct($num, $den);
    }
  }

  if(isset($indicadoresReport['period_indicators'][$metricId])){
    $periodMetric=$indicadoresReport['period_indicators'][$metricId];
    $currentValue=$periodMetric['cut']['value'];$compareValue=$indicadoresCompareReport['period_indicators'][$metricId]['cut']['value']??null;
    $formula=$periodMetric['cut']['formula'];
  }
  $variablesActual = $resolveIndicadorFormulaVariables(
    $formula,
    $indicadoresComponentByCode,
    $indicadoresRowsByCode,
    isset($currentRow['variables_actual']) && is_array($currentRow['variables_actual']) ? (array)$currentRow['variables_actual'] : []
  );
  $variablesComparar = $resolveIndicadorFormulaVariables(
    $formula,
    $indicadoresCompareComponentByCode,
    $indicadoresCompareRowsByCode,
    isset($compareRow['variables_actual']) && is_array($compareRow['variables_actual']) ? (array)$compareRow['variables_actual'] : []
  );
  if ($metricId === 'NOPAT') {
    $appendIndicadorVariable($variablesActual, [
      'codigo' => 'C_EBIT',
      'nombre' => 'EBIT',
      'valor' => $currentNopat['ebit'] ?? null,
      'unidad' => 'COP',
      'origen' => 'Componente',
    ]);
    $appendIndicadorVariable($variablesActual, [
      'codigo' => 'C_TASA_IMPUESTO_EFECTIVA',
      'nombre' => 'Tasa impuesto efectiva',
      'valor' => $currentNopat['tax_pct'] ?? null,
      'unidad' => '%',
      'origen' => 'Componente',
    ]);
    $appendIndicadorVariable($variablesComparar, [
      'codigo' => 'C_EBIT',
      'nombre' => 'EBIT',
      'valor' => $compareNopat['ebit'] ?? null,
      'unidad' => 'COP',
      'origen' => 'Componente',
    ]);
    $appendIndicadorVariable($variablesComparar, [
      'codigo' => 'C_TASA_IMPUESTO_EFECTIVA',
      'nombre' => 'Tasa impuesto efectiva',
      'valor' => $compareNopat['tax_pct'] ?? null,
      'unidad' => '%',
      'origen' => 'Componente',
    ]);
  }

  $varAbs = null;
  $varPct = null;
  if ($currentValue !== null || $compareValue !== null) {
    $varAbs = (float)($currentValue ?? 0.0) - (float)($compareValue ?? 0.0);
    if ($compareValue !== null && abs((float)$compareValue) > 0.000001) {
      $varPct = ($varAbs / abs((float)$compareValue)) * 100.0;
    }
  }

  if (($metricId==='ROE'||isset($indicadoresReport['period_indicators'][$metricId])) && ($currentValue===null || $compareValue===null)) $varAbs=$varPct=null;
  $metricMeta = (array)($valorGeneracionMeta[$metricId] ?? []);
  $policyConfiguredTarget = array_key_exists('meta', $currentRow) && $currentRow['meta'] !== null && is_numeric($currentRow['meta'])
    ? (float)$currentRow['meta']
    : null;
  $policySuggestedTarget = array_key_exists('meta_recomendada', $currentRow) && $currentRow['meta_recomendada'] !== null && is_numeric($currentRow['meta_recomendada'])
    ? (float)$currentRow['meta_recomendada']
    : null;
  $policyTarget = $policyConfiguredTarget ?? $policySuggestedTarget;
  $policyTargetSource = $policyConfiguredTarget !== null
    ? 'Politica interna (meta configurada)'
    : ($policySuggestedTarget !== null ? 'Politica sugerida del perfil' : '');
  if ($policyTarget === null) {
    if ($metricId === 'NOPAT') {
      $policyTarget = 0.0;
      $policyTargetSource = 'Meta base academica';
    } elseif (isset($metricMeta['threshold_green']) && is_numeric($metricMeta['threshold_green'])) {
      $policyTarget = (float)$metricMeta['threshold_green'];
      $policyTargetSource = 'Meta referencial academica';
    }
  }
  $policyCompliance = null;
  if ($policyTarget !== null && $currentValue !== null && abs($policyTarget) > 0.000001) {
    $policyCompliance = ($currentValue / $policyTarget) * 100.0;
  }
  $metricWarningTolerancePct = isset($valorGeneracionPolicyToleranceByMetric[$metricId]) && is_numeric($valorGeneracionPolicyToleranceByMetric[$metricId])
    ? (float)$valorGeneracionPolicyToleranceByMetric[$metricId]
    : 10.0;

  $metricSemaforo = $resolveValorGeneracionSemaforo(
    $metricId,
    $currentValue,
    $compareValue,
    $varAbs,
    $metricMeta,
    $policyTarget,
    $policyTargetSource !== '' ? $policyTargetSource : 'Politica de control',
    $unit,
    $metricWarningTolerancePct
  );

  if ($metricId==='ROE' && isset($indicadoresReport['roe_cutoff']) && ($selectedMonth<12 || $currentValue===null)) {
    $policyCompliance=null;
    $metricSemaforo=['level'=>'secondary','label'=>'Acumulado al corte','warning'=>$indicadoresReport['roe_cutoff']['reason'].' No se compara automaticamente con una meta anual.'];
  }
  if(isset($indicadoresReport['period_indicators'][$metricId])&&(!empty($indicadoresReport['period_indicators'][$metricId]['mixed'])&&$selectedMonth<12||$currentValue===null)){
    $policyCompliance=null;$metricSemaforo=['level'=>'secondary','label'=>'Base temporal del corte','warning'=>$indicadoresReport['period_indicators'][$metricId]['cut']['reason']];
  }
  $indicadoresValorGeneracionRows[] = [
    'id' => $metricId,
    'label' => (string)($metric['label'] ?? $metricId),
    'category' => (string)($metricMeta['category'] ?? 'Rentabilidad'),
    'formula' => $formula,
    'unit' => $unit,
    'actual' => $currentValue,
    'compare' => $compareValue,
    'var_abs' => $varAbs,
    'var_pct' => $varPct,
    'policy_target' => $policyTarget,
    'policy_target_source' => $policyTargetSource,
    'policy_compliance_pct' => $policyCompliance,
    'policy_warning_tolerance_pct' => $metricWarningTolerancePct,
    'factor_definition' => (string)($metricMeta['factor_definition'] ?? ''),
    'what_measures' => (string)($metricMeta['what_measures'] ?? ''),
    'interpretation' => (string)($metricMeta['interpretation'] ?? ''),
    'semaforo_level' => (string)($metricSemaforo['level'] ?? 'secondary'),
    'semaforo_label' => (string)($metricSemaforo['label'] ?? 'Sin base'),
    'semaforo_warning' => (string)($metricSemaforo['warning'] ?? ''),
    'variables_actual' => $variablesActual,
    'variables_compare' => $variablesComparar,
    'codigo_actual' => (string)($currentRow['_resolved_code'] ?? ''),
    'codigo_compare' => (string)($compareRow['_resolved_code'] ?? ''),
  ];
}
$indicadoresValorGeneracionByCategory = [];
foreach ($indicadoresValorGeneracionRows as $valueRow) {
  if (!is_array($valueRow)) {
    continue;
  }
  $category = trim((string)($valueRow['category'] ?? 'Rentabilidad'));
  if ($category === '') {
    $category = 'Rentabilidad';
  }
  if (!isset($indicadoresValorGeneracionByCategory[$category])) {
    $indicadoresValorGeneracionByCategory[$category] = [];
  }
  $indicadoresValorGeneracionByCategory[$category][] = $valueRow;
}
$valorGeneracionSemaforoTotals = ['success' => 0, 'warning' => 0, 'danger' => 0, 'secondary' => 0];
$valorGeneracionPromedioRetornos = [];
$valorGeneracionRowsConDato = 0;
$valorGeneracionRowsConCaida = 0;
$valorGeneracionNopatActual = null;
$valorGeneracionNopatCompare = null;
foreach ($indicadoresValorGeneracionRows as $valueRow) {
  if (!is_array($valueRow)) {
    continue;
  }
  $level = strtolower(trim((string)($valueRow['semaforo_level'] ?? 'secondary')));
  if (!isset($valorGeneracionSemaforoTotals[$level])) {
    $valorGeneracionSemaforoTotals[$level] = 0;
  }
  $valorGeneracionSemaforoTotals[$level]++;

  $metricId = strtoupper(trim((string)($valueRow['id'] ?? '')));
  $actualValue = (isset($valueRow['actual']) && is_numeric($valueRow['actual'])) ? (float)$valueRow['actual'] : null;
  $varAbs = (isset($valueRow['var_abs']) && is_numeric($valueRow['var_abs'])) ? (float)$valueRow['var_abs'] : null;
  if ($actualValue !== null) {
    $valorGeneracionRowsConDato++;
  }
  if ($varAbs !== null && $varAbs < 0.0) {
    $valorGeneracionRowsConCaida++;
  }
  if ($metricId === 'NOPAT') {
    $valorGeneracionNopatActual = $actualValue;
    $valorGeneracionNopatCompare = (isset($valueRow['compare']) && is_numeric($valueRow['compare'])) ? (float)$valueRow['compare'] : null;
    continue;
  }
  if ($actualValue !== null) {
    $valorGeneracionPromedioRetornos[] = $actualValue;
  }
}
$valorGeneracionRetornoPromedioActual = null;
if ($valorGeneracionPromedioRetornos !== []) {
  $valorGeneracionRetornoPromedioActual = array_sum($valorGeneracionPromedioRetornos) / count($valorGeneracionPromedioRetornos);
}
$valorGeneracionHeadline = 'Lectura equilibrada de rentabilidad y valor.';
if (($valorGeneracionSemaforoTotals['danger'] ?? 0) > 0) {
  $valorGeneracionHeadline = 'Hay alertas de rentabilidad que pueden comprometer la creacion de valor.';
} elseif (($valorGeneracionSemaforoTotals['warning'] ?? 0) > 0) {
  $valorGeneracionHeadline = 'Rentabilidad aceptable, con factores en observacion gerencial.';
} elseif (($valorGeneracionSemaforoTotals['success'] ?? 0) > 0) {
  $valorGeneracionHeadline = 'Bloque de rentabilidad en rango favorable para creacion de valor.';
}
$valorGeneracionExecutiveSummary = [];
$valorGeneracionExecutiveSummary[] = $valorGeneracionHeadline;
$valorGeneracionExecutiveSummary[] = 'Semaforo del bloque: Verde ' . (int)($valorGeneracionSemaforoTotals['success'] ?? 0)
  . ' | Amarillo ' . (int)($valorGeneracionSemaforoTotals['warning'] ?? 0)
  . ' | Rojo ' . (int)($valorGeneracionSemaforoTotals['danger'] ?? 0) . '.';
if ($valorGeneracionRetornoPromedioActual !== null) {
  $valorGeneracionExecutiveSummary[] = 'Promedio simple de retornos (ROI, ROIC, ROE, ROCE, ROA): '
    . number_format((float)$valorGeneracionRetornoPromedioActual, 2, ',', '.') . '%.';
}
if ($valorGeneracionNopatActual !== null) {
  $nopatTrend = 'estable';
  if ($valorGeneracionNopatCompare !== null) {
    if ($valorGeneracionNopatActual > $valorGeneracionNopatCompare) {
      $nopatTrend = 'creciente';
    } elseif ($valorGeneracionNopatActual < $valorGeneracionNopatCompare) {
      $nopatTrend = 'decreciente';
    }
  }
  $valorGeneracionExecutiveSummary[] = 'NOPAT '
    . ($valorGeneracionNopatActual > 0 ? 'positivo' : 'no positivo')
    . ' y tendencia ' . $nopatTrend
    . ' (actual: ' . number_format((float)$valorGeneracionNopatActual, 2, ',', '.')
    . ($valorGeneracionNopatCompare !== null ? ' | comparar: ' . number_format((float)$valorGeneracionNopatCompare, 2, ',', '.') : '')
    . ').';
}
if ($valorGeneracionRowsConDato > 0) {
  $valorGeneracionExecutiveSummary[] = 'Indicadores con deterioro frente al anio comparar: '
    . (int)$valorGeneracionRowsConCaida . ' de ' . (int)$valorGeneracionRowsConDato
    . '. Priorizacion: enfocar primero los factores en rojo y luego los amarillos.';
}
$indicadoresPolicyV1ByCategory = [
  'liquidez' => [
    'warning_tolerance_pct' => 8.0,
    'policy_note' => 'Liquidez: alerta preventiva si se desvia mas de 8% de la meta.',
  ],
  'endeudamiento' => [
    'warning_tolerance_pct' => 6.0,
    'policy_note' => 'Endeudamiento: vigilancia estricta, tolerancia de 6% sobre meta.',
  ],
  'rentabilidad' => [
    'warning_tolerance_pct' => 10.0,
    'policy_note' => 'Rentabilidad: banda amarilla de 10% para evitar sobrerreaccion por volatilidad mensual.',
  ],
  'eficiencia cartera' => [
    'warning_tolerance_pct' => 7.0,
    'policy_note' => 'Cartera: tolerancia de 7% por estacionalidad, priorizando reaccion temprana.',
  ],
  'eficiencia' => [
    'warning_tolerance_pct' => 9.0,
    'policy_note' => 'Eficiencia operativa: tolerancia media de 9%.',
  ],
  'apalancamiento' => [
    'warning_tolerance_pct' => 6.0,
    'policy_note' => 'Apalancamiento: tolerancia de 6% para control de riesgo financiero.',
  ],
  'general' => [
    'warning_tolerance_pct' => 10.0,
    'policy_note' => 'Bloque general: tolerancia estandar de 10%.',
  ],
];
$indicadoresPolicyV1ByCode = [
  'RAZON_CORRIENTE' => ['warning_tolerance_pct' => 5.0, 'policy_note' => 'Liquidez minima critica.'],
  'INDICE_ENDEUDAMIENTO' => ['warning_tolerance_pct' => 5.0, 'policy_note' => 'Control estricto de deuda.'],
  'ENDEUDAMIENTO_TOTAL' => ['warning_tolerance_pct' => 5.0, 'policy_note' => 'Control estricto de deuda.'],
  'MARGEN_UTILIDAD_NETA' => ['warning_tolerance_pct' => 10.0, 'policy_note' => 'Margen con tolerancia estandar.'],
  'ROA' => ['warning_tolerance_pct' => 10.0, 'policy_note' => 'Retorno de activos con tolerancia estandar.'],
  'ROI' => ['warning_tolerance_pct' => 10.0, 'policy_note' => 'Retorno de inversion con tolerancia estandar.'],
  'ROI_INV' => ['warning_tolerance_pct' => 10.0, 'policy_note' => 'Retorno de inversion con tolerancia estandar.'],
  'ROIC' => ['warning_tolerance_pct' => 8.0, 'policy_note' => 'Control mas estricto por creacion de valor.'],
  'RETORNO_CAPITAL_INVERTIDO' => ['warning_tolerance_pct' => 8.0, 'policy_note' => 'Control mas estricto por creacion de valor.'],
  'ROE' => ['warning_tolerance_pct' => 10.0, 'policy_note' => 'Retorno al accionista con banda estandar.'],
  'RETORNO_PATRIMONIO' => ['warning_tolerance_pct' => 10.0, 'policy_note' => 'Retorno al accionista con banda estandar.'],
  'ROCE' => ['warning_tolerance_pct' => 8.0, 'policy_note' => 'Capital empleado con control estricto.'],
  'DIAS_CARTERA' => ['warning_tolerance_pct' => 5.0, 'policy_note' => 'Cartera: disciplina fuerte en recaudo.'],
  'EFECTIVIDAD_RECAUDO_PCT' => ['warning_tolerance_pct' => 3.0, 'policy_note' => 'Recaudo: indicador de caja de alta prioridad.'],
  'COBERTURA_RECAUDO_CARTERA_PCT' => ['warning_tolerance_pct' => 5.0, 'policy_note' => 'Cobertura mensual de cartera.'],
  'SALDO_CARTERA_SOBRE_FACTURACION_PCT' => ['warning_tolerance_pct' => 5.0, 'policy_note' => 'Saldo cartera/facturacion bajo vigilancia estricta.'],
  'DIAS_PROVEEDORES' => ['warning_tolerance_pct' => 8.0, 'policy_note' => 'Balance entre caja y relacion con proveedores.'],
  'NOPAT' => ['warning_tolerance_pct' => 0.0, 'policy_note' => 'Meta minima: NOPAT positivo.'],
  'C_NOPAT' => ['warning_tolerance_pct' => 0.0, 'policy_note' => 'Meta minima: NOPAT positivo.'],
];
$resolveIndicadorPolicyV1 = static function (array $indicatorRow, string $direction) use ($indicadoresPolicyV1ByCategory, $indicadoresPolicyV1ByCode): array {
  $category = strtolower(trim((string)($indicatorRow['categoria'] ?? 'general')));
  if ($category === '') {
    $category = 'general';
  }
  $code = strtoupper(trim((string)($indicatorRow['codigo'] ?? '')));
  $categoryPolicy = (array)($indicadoresPolicyV1ByCategory[$category] ?? $indicadoresPolicyV1ByCategory['general']);
  $codePolicy = $code !== '' ? (array)($indicadoresPolicyV1ByCode[$code] ?? []) : [];

  $tolerance = null;
  if (isset($codePolicy['warning_tolerance_pct']) && is_numeric($codePolicy['warning_tolerance_pct'])) {
    $tolerance = (float)$codePolicy['warning_tolerance_pct'];
  } elseif (isset($categoryPolicy['warning_tolerance_pct']) && is_numeric($categoryPolicy['warning_tolerance_pct'])) {
    $tolerance = (float)$categoryPolicy['warning_tolerance_pct'];
  } else {
    $tolerance = 10.0;
  }

  $policyNote = trim((string)($codePolicy['policy_note'] ?? $categoryPolicy['policy_note'] ?? ''));
  return [
    'category' => $category,
    'warning_tolerance_pct' => max(0.0, min(40.0, (float)$tolerance)),
    'policy_note' => $policyNote,
    'direction' => $direction,
  ];
};
$resolveIndicadorGoalDirection = static function (array $indicatorRow): string {
  $reading=\App\Services\IndicatorGoalReadingService::describe((string)($indicatorRow['codigo']??''),(string)($indicatorRow['unidad']??''));
  if($reading['type']==='max')return 'lower_is_better';
  if($reading['type']==='min')return 'higher_is_better';
  $category = strtolower(trim((string)($indicatorRow['categoria'] ?? '')));
  $code = strtoupper(trim((string)($indicatorRow['codigo'] ?? '')));
  if($code==='COBERTURA_INTERESES')return 'higher_is_better';
  $name = strtolower(trim((string)($indicatorRow['nombre'] ?? '')));
  $unit = strtolower(trim((string)($indicatorRow['unidad'] ?? '')));
  if (in_array($code, ['EFECTIVIDAD_RECAUDO_PCT', 'COBERTURA_RECAUDO_CARTERA_PCT'], true)) {
    return 'higher_is_better';
  }
  if ($code === 'SALDO_CARTERA_SOBRE_FACTURACION_PCT') {
    return 'lower_is_better';
  }
  if (str_contains($code, 'ROTACION_CARTERA') && $unit === 'veces') {
    return 'higher_is_better';
  }
  $scope = $category . ' ' . $code . ' ' . $name;
  if (
    str_contains($scope, 'endeud')
    || str_contains($scope, 'dias')
    || str_contains($scope, 'cartera')
    || str_contains($scope, 'mora')
    || str_contains($scope, 'apalanc')
  ) {
    return 'lower_is_better';
  }
  return 'higher_is_better';
};
$resolveIndicadorGoalStatus = static function (?float $objective, ?float $result, string $direction, float $warningTolerancePct = 10.0): array {
  if ($objective === null || $result === null) {
    return ['label' => 'Sin meta', 'class' => 'secondary'];
  }
  $safeTolerance = max(0.0, min(40.0, $warningTolerancePct)) / 100.0;
  $objectiveAbs = max(abs($objective), 0.000001);

  if ($direction === 'lower_is_better') {
    $alertThreshold = $objective + ($objectiveAbs * $safeTolerance);
    if ($result <= $objective) {
      return ['label' => 'Cumple', 'class' => 'success'];
    }
    if ($result <= $alertThreshold) {
      return ['label' => 'Alerta', 'class' => 'warning'];
    }
    return ['label' => 'No cumple', 'class' => 'danger'];
  }

  $alertThreshold = $objective - ($objectiveAbs * $safeTolerance);
  if ($result >= $objective) {
    return ['label' => 'Cumple', 'class' => 'success'];
  }
  if ($result >= $alertThreshold) {
    return ['label' => 'Alerta', 'class' => 'warning'];
  }
  return ['label' => 'No cumple', 'class' => 'danger'];
};
$indicadoresCategoryAcademia = [
  'liquidez' => [
    'factor_definition' => 'Bloque que analiza la capacidad de pago de obligaciones de corto plazo.',
    'what_measures' => 'Cobertura entre recursos corrientes y compromisos corrientes, junto con velocidad de recaudo.',
    'interpretation_base' => 'Se interpreta en tendencia y con calidad de cartera; una mejora temporal sin recaudo sostenible puede ser enganosa.',
    'semaforo_guide' => 'Verde: cobertura saludable y sostenible. Amarillo: tension moderada de caja. Rojo: riesgo de iliquidez.',
  ],
  'endeudamiento' => [
    'factor_definition' => 'Bloque que evalua la estructura de financiacion y el riesgo por apalancamiento.',
    'what_measures' => 'Peso relativo de deuda frente a activos/patrimonio y presion de obligaciones financieras.',
    'interpretation_base' => 'Debe cruzarse con rentabilidad y flujo; mas deuda solo es sana si genera retorno superior a su costo.',
    'semaforo_guide' => 'Verde: deuda bajo control. Amarillo: presion creciente. Rojo: riesgo alto de estructura financiera.',
  ],
  'rentabilidad' => [
    'factor_definition' => 'Bloque que mide la capacidad del negocio para convertir ventas y capital en utilidad.',
    'what_measures' => 'Margenes y retornos sobre activos, patrimonio e inversion operativa.',
    'interpretation_base' => 'La lectura robusta exige consistencia anual y comparacion contra costo de capital y riesgo del negocio.',
    'semaforo_guide' => 'Verde: retorno robusto. Amarillo: retorno medio en observacion. Rojo: retorno insuficiente o destructivo.',
  ],
  'eficiencia cartera' => [
    'factor_definition' => 'Bloque que evalua la calidad de conversion de cartera a caja.',
    'what_measures' => 'Dias de cartera, rotaciones y concentracion de saldos de dificil recaudo.',
    'interpretation_base' => 'Debe validarse con estructura de la cuenta 13 y politicas de credito/cobranza para evitar sobreestimacion.',
    'semaforo_guide' => 'Verde: recuperacion oportuna. Amarillo: alertas de recaudo. Rojo: deterioro de cobranza.',
  ],
  'eficiencia' => [
    'factor_definition' => 'Bloque que mide productividad operativa y uso eficiente de recursos.',
    'what_measures' => 'Relacion entre resultados logrados y recursos utilizados durante el periodo.',
    'interpretation_base' => 'Una mejora sostenible debe mantenerse en periodos consecutivos, no solo en cortes aislados.',
    'semaforo_guide' => 'Verde: productividad consistente. Amarillo: eficiencia inestable. Rojo: uso ineficiente de recursos.',
  ],
  'apalancamiento' => [
    'factor_definition' => 'Bloque que mide sensibilidad de la rentabilidad ante cambios en deuda.',
    'what_measures' => 'Impacto del componente financiero sobre retorno para accionistas.',
    'interpretation_base' => 'Un mayor apalancamiento no es positivo por si mismo; requiere utilidad operativa suficiente para sostenerlo.',
    'semaforo_guide' => 'Verde: apalancamiento controlado. Amarillo: sensibilidad elevada. Rojo: fragilidad financiera.',
  ],
  'general' => [
    'factor_definition' => 'Bloque transversal para indicadores sin clasificacion especifica.',
    'what_measures' => 'Senales de desempeno financiero que requieren lectura integrada con los demas bloques.',
    'interpretation_base' => 'Su lectura es complementaria y debe apoyarse en el contexto operativo y contable del periodo.',
    'semaforo_guide' => 'Verde: comportamiento favorable. Amarillo: atencion preventiva. Rojo: accion correctiva inmediata.',
  ],
];
$normalizeIndicadoresCategory = static function (string $category): string {
  $normalized = strtolower(trim($category));
  if ($normalized === '') {
    return 'general';
  }
  $normalized = strtr($normalized, [
    'á' => 'a',
    'é' => 'e',
    'í' => 'i',
    'ó' => 'o',
    'ú' => 'u',
    'ü' => 'u',
  ]);
  $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;
  if (str_contains($normalized, 'generacion de valor')) {
    return 'rentabilidad';
  }
  if (str_starts_with($normalized, 'liquidez')) {
    return 'liquidez';
  }
  if (str_starts_with($normalized, 'rentabilidad')) {
    return 'rentabilidad';
  }
  if (str_starts_with($normalized, 'endeud')) {
    return 'endeudamiento';
  }
  if (str_starts_with($normalized, 'apalanc')) {
    return 'apalancamiento';
  }
  if (str_starts_with($normalized, 'eficiencia')) {
    if (str_contains($normalized, 'cartera') || str_contains($normalized, 'recaud')) {
      return 'eficiencia cartera';
    }
    return 'eficiencia';
  }
  return $normalized;
};
$resolveIndicadoresCategoryLabel = static function (string $category) use ($normalizeIndicadoresCategory): string {
  $normalized = $normalizeIndicadoresCategory($category);
  return match ($normalized) {
    'liquidez' => 'Liquidez',
    'rentabilidad' => 'Rentabilidad',
    'endeudamiento' => 'Endeudamiento',
    'eficiencia cartera' => 'Eficiencia cartera',
    'eficiencia' => 'Eficiencia',
    'apalancamiento' => 'Apalancamiento',
    default => 'General',
  };
};
$resolveIndicadoresCategoryAcademic = static function (string $category) use ($indicadoresCategoryAcademia, $normalizeIndicadoresCategory): array {
  $normalized = $normalizeIndicadoresCategory($category);
  return (array)($indicadoresCategoryAcademia[$normalized] ?? $indicadoresCategoryAcademia['general']);
};
$resolveStatusSemaforo = static function (string $statusClass): array {
  $normalized = strtolower(trim($statusClass));
  return match ($normalized) {
    'success' => ['label' => 'Verde', 'warning' => 'Resultado en rango objetivo: mantener disciplina operativa.'],
    'warning' => ['label' => 'Amarillo', 'warning' => 'Resultado en observacion: ajustar palancas para evitar deterioro.'],
    'danger' => ['label' => 'Rojo', 'warning' => 'Resultado fuera de rango: ejecutar plan correctivo con responsable y fecha.'],
    default => ['label' => 'Sin base', 'warning' => 'No hay meta/base suficiente para semaforizacion concluyente.'],
  };
};
$niifAccumValue = static function (string $code) use ($resultadoByCode): float {
  $readAcum = static function (array $rowsByCode, string $targetCode): float {
    $safeTarget = strtoupper(trim($targetCode));
    if ($safeTarget === '' || !isset($rowsByCode[$safeTarget]) || !is_array($rowsByCode[$safeTarget])) {
      return 0.0;
    }
    $row = (array)$rowsByCode[$safeTarget];
    return (float)($row['acum_resultado'] ?? 0.0);
  };
  $safeCode = strtoupper(trim($code));
  if ($safeCode === 'ING_TOTAL') {
    $ingTot = $readAcum($resultadoByCode, 'ING_TOTAL');
    if (abs($ingTot) > 0.000001) {
      return $ingTot;
    }
    return $readAcum($resultadoByCode, 'ING_OP')
      + $readAcum($resultadoByCode, 'ING_NO_OP');
  }
  return $readAcum($resultadoByCode, $safeCode);
};
$isNiifProfileForIndicators = strtolower(trim((string)$selectedIncomeProfile)) === 'niif';
$indicadoresGroupPriority = static function (string $category) use ($normalizeIndicadoresCategory): int {
  $normalized = $normalizeIndicadoresCategory($category);
  return match ($normalized) {
    'liquidez' => 1,
    'rentabilidad' => 2,
    'endeudamiento' => 3,
    'eficiencia cartera' => 4,
    'eficiencia' => 5,
    'apalancamiento' => 6,
    default => 99,
  };
};
$indicadoresGroupedRows = [];
$dedupIndicatorByCode = [
  // Mismo cálculo y mismo sentido: dejamos un solo nombre visible.
  'ENDEUDAMIENTO_TOTAL' => 'INDICE_ENDEUDAMIENTO',
  'ROI_INV' => 'ROI',
];
foreach ($indicadoresRows as $indicatorRow) {
  if (!is_array($indicatorRow)) {
    continue;
  }
  $currentCode = strtoupper(trim((string)($indicatorRow['codigo'] ?? '')));
  if ($currentCode !== '' && isset($dedupIndicatorByCode[$currentCode])) {
    continue;
  }
  $category = $resolveIndicadoresCategoryLabel((string)($indicatorRow['categoria'] ?? ''));
  $formula = strtoupper(trim((string)($indicatorRow['formula'] ?? '')));
  $tokens = $extractIndicadorFormulaTokens($formula);
  $indicatorCodeSafe = strtoupper(trim((string)($indicatorRow['codigo'] ?? '')));
  $compareAliasByCode = [
    'RETORNO_PATRIMONIO' => 'ROE',
    'ROE' => 'RETORNO_PATRIMONIO',
  ];
  $compareRow = null;
  if ($indicatorCodeSafe !== '' && isset($indicadoresCompareRowsByCode[$indicatorCodeSafe]) && is_array($indicadoresCompareRowsByCode[$indicatorCodeSafe])) {
    $compareRow = (array)$indicadoresCompareRowsByCode[$indicatorCodeSafe];
  } elseif ($indicatorCodeSafe !== '') {
    $aliasCode = strtoupper(trim((string)($compareAliasByCode[$indicatorCodeSafe] ?? '')));
    if ($aliasCode !== '' && isset($indicadoresCompareRowsByCode[$aliasCode]) && is_array($indicadoresCompareRowsByCode[$aliasCode])) {
      $compareRow = (array)$indicadoresCompareRowsByCode[$aliasCode];
    }
  }
  $isInternalCollectionIndicator = in_array(
    $indicatorCodeSafe,
    ['EFECTIVIDAD_RECAUDO_PCT', 'COBERTURA_RECAUDO_CARTERA_PCT', 'SALDO_CARTERA_SOBRE_FACTURACION_PCT'],
    true
  );
  $variablesPreset = isset($indicatorRow['variables_actual']) && is_array($indicatorRow['variables_actual']) ? (array)$indicatorRow['variables_actual'] : [];
  if ($isInternalCollectionIndicator && $variablesPreset === []) {
    // Fallback de seguridad solo si no llega trazabilidad anual desde el servicio.
    $monthFactCurrent = (float)($collectionBaseMonthCurrent['facturacion_resultado'] ?? 0.0);
    $monthRecCurrent = (float)($collectionBaseMonthCurrent['recaudos_resultado'] ?? 0.0);
    $monthSaldoCurrent = (float)($collectionBaseMonthCurrent['saldo_cartera_resultado'] ?? 0.0);
    $variablesPreset = [
      [
        'codigo' => 'RECAUDOS_TOTALES',
        'nombre' => 'Recaudos del mes (fallback)',
        'valor' => $monthRecCurrent,
        'origen' => 'Otros indicadores mensual',
        'unidad' => 'COP',
      ],
      [
        'codigo' => 'FACTURACION_TOTAL',
        'nombre' => 'Facturacion del mes (fallback)',
        'valor' => $monthFactCurrent,
        'origen' => 'Otros indicadores mensual',
        'unidad' => 'COP',
      ],
      [
        'codigo' => 'SALDO_CARTERA_FIN_MES',
        'nombre' => 'Saldo cartera del mes (fallback)',
        'valor' => $monthSaldoCurrent,
        'origen' => 'Otros indicadores mensual',
        'unidad' => 'COP',
      ],
    ];
  }
  $variablesByCode = [];
  foreach ($variablesPreset as $presetRow) {
    if (!is_array($presetRow)) {
      continue;
    }
    $presetCode = strtoupper(trim((string)($presetRow['codigo'] ?? '')));
    if ($presetCode === '') {
      continue;
    }
    $variablesByCode[$presetCode] = [
      'codigo' => $presetCode,
      'nombre' => trim((string)($presetRow['nombre'] ?? $presetCode)),
      'valor' => $presetRow['valor'] ?? null,
      'origen' => trim((string)($presetRow['origen'] ?? 'Base interna')),
      'unidad' => trim((string)($presetRow['unidad'] ?? '')),
    ];
  }
  $variables = [];
  foreach ($tokens as $token) {
    if (preg_match('/^[0-9]+(?:\.[0-9]+)?$/', $token) === 1) {
      $variables[] = [
        'codigo' => $token,
        'nombre' => 'Constante numerica',
        'valor' => (float)$token,
        'origen' => 'Constante',
      ];
      continue;
    }
    $safeToken = strtoupper(trim((string)$token));
    if ($safeToken !== '' && isset($variablesByCode[$safeToken])) {
      $variables[] = $variablesByCode[$safeToken];
      continue;
    }
    if (isset($indicadoresComponentByCode[$token])) {
      $componentRow = (array)$indicadoresComponentByCode[$token];
      $componentValue = $componentRow['anual'] ?? null;
      if ($isNiifProfileForIndicators) {
        $safeToken = strtoupper(trim((string)$token));
        if ($safeToken === 'C_UTILIDAD_NETA') {
          $componentValue = $niifAccumValue('UTIL_NETA');
        } elseif ($safeToken === 'C_UTILIDAD_OPERACIONAL') {
          $componentValue = $niifAccumValue('UTIL_OP');
        } elseif ($safeToken === 'C_INGRESOS_TOTALES') {
          $componentValue = $niifAccumValue('ING_TOTAL');
        }
      }
      $variables[] = [
        'codigo' => $token,
        'nombre' => trim((string)($componentRow['nombre'] ?? $token)),
        'valor' => $componentValue,
        'origen' => 'Componente',
      ];
      continue;
    }
    if (isset($indicadoresRowsByCode[$token])) {
      $baseIndicator = (array)$indicadoresRowsByCode[$token];
      $variables[] = [
        'codigo' => $token,
        'nombre' => trim((string)($baseIndicator['nombre'] ?? $token)),
        'valor' => $baseIndicator['anual'] ?? null,
        'origen' => 'Indicador',
      ];
      continue;
    }
    $variables[] = [
      'codigo' => $token,
      'nombre' => 'Variable no encontrada',
      'valor' => null,
      'origen' => 'Sin fuente',
    ];
  }
  if ($isInternalCollectionIndicator) {
    $cutoffVariables = $collectionCutoffVariablesForIndicator($indicatorCodeSafe, $collectionCutoffCurrent);
    if ($cutoffVariables !== []) {
      $variables = $cutoffVariables;
    }
  }
  $isCarteraCutoffIndicator = in_array($indicatorCodeSafe, ['DIAS_CARTERA', 'ROTACION_CARTERA_DIAS'], true);
  if ($isCarteraCutoffIndicator) {
    $cutoffVariables = $carteraCutoffVariablesForIndicator($indicatorCodeSafe, $carteraCutoffCurrent);
    if ($cutoffVariables !== []) {
      $variables = $cutoffVariables;
    }
  }

  $variablesCompareResolved = [];
  if (in_array($indicatorCodeSafe, ['ROE', 'RETORNO_PATRIMONIO'], true)) {
    $compareFormula = strtoupper(trim((string)($compareRow['formula'] ?? $formula)));
    $comparePreset = isset($compareRow['variables_actual']) && is_array($compareRow['variables_actual'])
      ? (array)$compareRow['variables_actual']
      : [];
    $variablesCompareResolved = $resolveIndicadorFormulaVariables(
      $compareFormula,
      $indicadoresCompareComponentByCode,
      $indicadoresCompareRowsByCode,
      $comparePreset
    );
  }

  $configuredGoal = array_key_exists('meta', $indicatorRow) && $indicatorRow['meta'] !== null ? (float)$indicatorRow['meta'] : null;
  $recommendedGoal = array_key_exists('meta_recomendada', $indicatorRow) && $indicatorRow['meta_recomendada'] !== null ? (float)$indicatorRow['meta_recomendada'] : null;
  $goalValue = $configuredGoal ?? $recommendedGoal;
  $goalSource = $configuredGoal !== null ? 'Meta configurada' : ($recommendedGoal !== null ? 'Meta sugerida' : '');
  if($indicatorCodeSafe==='PESO_GASTOS_FINANCIEROS_PCT'&&$configuredGoal===null&&$recommendedGoal!==null)$goalSource='Propuesta interna · pendiente de adoptar';
  $resultValue = array_key_exists('anual', $indicatorRow) && $indicatorRow['anual'] !== null ? (float)$indicatorRow['anual'] : null;
  if ($isNiifProfileForIndicators) {
    $indicatorCode = strtoupper(trim((string)($indicatorRow['codigo'] ?? '')));
    $ingTotAcum = $niifAccumValue('ING_TOTAL');
    $utilOpAcum = $niifAccumValue('UTIL_OP');
    $utilNetaAcum = $niifAccumValue('UTIL_NETA');
    if (in_array($indicatorCode, ['MARGEN_NETO', 'MARGEN_UTILIDAD_NETA'], true)) {
      $resultValue = abs($ingTotAcum) > 0.000001 ? (($utilNetaAcum / $ingTotAcum) * 100.0) : null;
    } elseif ($indicatorCode === 'MARGEN_OPERACIONAL') {
      $resultValue = abs($ingTotAcum) > 0.000001 ? (($utilOpAcum / $ingTotAcum) * 100.0) : null;
    } elseif (in_array($indicatorCode, ['UTILIDAD_NETA', 'C_UTILIDAD_NETA'], true)) {
      $resultValue = $utilNetaAcum;
    } elseif (in_array($indicatorCode, ['UTILIDAD_OPERACIONAL', 'C_UTILIDAD_OPERACIONAL'], true)) {
      $resultValue = $utilOpAcum;
    }
  }
  if ($isInternalCollectionIndicator) {
    $cutoffValue = $collectionCutoffCurrent['indicator_values'][$indicatorCodeSafe] ?? null;
    if ($cutoffValue !== null && is_numeric((string)$cutoffValue)) {
      $resultValue = (float)$cutoffValue;
      $indicatorRow['anual'] = $resultValue;
    }
  }
  if ($isCarteraCutoffIndicator) {
    $cutoffValue = $carteraCutoffCurrent['indicator_values'][$indicatorCodeSafe] ?? null;
    if ($cutoffValue !== null && is_numeric((string)$cutoffValue)) {
      $resultValue = (float)$cutoffValue;
      $indicatorRow['anual'] = $resultValue;
    }
  }
  $compliancePct = null;
  if ($goalValue !== null && $resultValue !== null && abs($goalValue) > 0.000001) {
    $compliancePct = ($resultValue / $goalValue) * 100.0;
  }
  $direction = $resolveIndicadorGoalDirection($indicatorRow);
  $policyRule = $resolveIndicadorPolicyV1($indicatorRow, $direction);
  $warningTolerancePct = isset($policyRule['warning_tolerance_pct']) && is_numeric($policyRule['warning_tolerance_pct'])
    ? (float)$policyRule['warning_tolerance_pct']
    : 10.0;
  $statusMeta = $resolveIndicadorGoalStatus($goalValue, $resultValue, $direction, $warningTolerancePct);
  $directionLabel = $direction === 'lower_is_better' ? 'menor es mejor' : 'mayor es mejor';
  $categoryAcademic = $resolveIndicadoresCategoryAcademic((string)($indicatorRow['categoria'] ?? $category));
  $statusSemaforo = $resolveStatusSemaforo((string)($statusMeta['class'] ?? 'secondary'));
  $indicatorName = trim((string)($indicatorRow['nombre'] ?? $indicatorRow['codigo'] ?? 'Indicador'));
  $customDefinition = trim((string)($indicatorRow['definicion'] ?? ''));
  if ($customDefinition === '') {
    $customDefinition = trim((string)($indicatorRow['descripcion'] ?? ''));
  }

  $indicatorRow['_formula_clean'] = trim((string)($indicatorRow['formula'] ?? ''));
  $indicatorRow['categoria'] = $category;
  $indicatorRow['_variables'] = $variables;
  if ($isInternalCollectionIndicator) {
    $compareCutoffVars = $collectionCutoffVariablesForIndicator($indicatorCodeSafe, $collectionCutoffCompare);
    $comparePreset = isset($compareRow['variables_actual']) && is_array($compareRow['variables_actual'])
      ? (array)$compareRow['variables_actual']
      : [];
    if ($compareCutoffVars !== []) {
      $indicatorRow['_variables_compare'] = $compareCutoffVars;
    } elseif ($comparePreset !== []) {
      $indicatorRow['_variables_compare'] = $comparePreset;
    } else {
      $monthFactCompare = (float)($collectionBaseMonthCompare['facturacion_resultado'] ?? 0.0);
      $monthRecCompare = (float)($collectionBaseMonthCompare['recaudos_resultado'] ?? 0.0);
      $monthSaldoCompare = (float)($collectionBaseMonthCompare['saldo_cartera_resultado'] ?? 0.0);
      $indicatorRow['_variables_compare'] = [
        [
          'codigo' => 'RECAUDOS_TOTALES',
          'nombre' => 'Recaudos del mes (fallback)',
          'valor' => $monthRecCompare,
          'origen' => 'Otros indicadores mensual',
          'unidad' => 'COP',
        ],
        [
          'codigo' => 'FACTURACION_TOTAL',
          'nombre' => 'Facturacion del mes (fallback)',
          'valor' => $monthFactCompare,
          'origen' => 'Otros indicadores mensual',
          'unidad' => 'COP',
        ],
        [
          'codigo' => 'SALDO_CARTERA_FIN_MES',
          'nombre' => 'Saldo cartera del mes (fallback)',
          'valor' => $monthSaldoCompare,
          'origen' => 'Otros indicadores mensual',
          'unidad' => 'COP',
        ],
      ];
    }
    $compareCutoffValue = $collectionCutoffCompare['indicator_values'][$indicatorCodeSafe] ?? null;
    if ($compareCutoffValue !== null && is_numeric((string)$compareCutoffValue)) {
      $indicatorRow['_compare_value'] = (float)$compareCutoffValue;
    }
  }
  if (in_array($indicatorCodeSafe, ['ROE', 'RETORNO_PATRIMONIO'], true) && $variablesCompareResolved !== []) {
    $indicatorRow['_variables_compare'] = $variablesCompareResolved;
  }
  if ($isCarteraCutoffIndicator) {
    $compareCutoffVars = $carteraCutoffVariablesForIndicator($indicatorCodeSafe, $carteraCutoffCompare);
    if ($compareCutoffVars !== []) {
      $indicatorRow['_variables_compare'] = $compareCutoffVars;
    }
    $compareCutoffValue = $carteraCutoffCompare['indicator_values'][$indicatorCodeSafe] ?? null;
    if ($compareCutoffValue !== null && is_numeric((string)$compareCutoffValue)) {
      $indicatorRow['_compare_value'] = (float)$compareCutoffValue;
    }
  }
  $indicatorRow['_goal_value'] = $goalValue;
  $indicatorRow['_goal_source'] = $goalSource;
  $indicatorRow['_result_value'] = $resultValue;
  $indicatorRow['_compliance_pct'] = $compliancePct;
  $indicatorRow['_status_label'] = (string)($statusMeta['label'] ?? 'Sin meta');
  $indicatorRow['_status_class'] = (string)($statusMeta['class'] ?? 'secondary');
  $indicatorRow['_policy_warning_tolerance_pct'] = $warningTolerancePct;
  $indicatorRow['_policy_note'] = (string)($policyRule['policy_note'] ?? '');
  $indicatorRow['_semaforo_label'] = (string)($statusSemaforo['label'] ?? 'Sin base');
  $indicatorRow['_semaforo_warning'] = (string)($statusSemaforo['warning'] ?? '');
  $indicatorRow['_academic_factor_definition'] = $customDefinition !== ''
    ? $customDefinition
    : trim((string)($categoryAcademic['factor_definition'] ?? '')) . ' Indicador evaluado: ' . $indicatorName . '.';
  $indicatorRow['_academic_what_measures'] = (string)($categoryAcademic['what_measures'] ?? '');
  $indicatorRow['_academic_interpretation'] =
    'Criterio de lectura: ' . $directionLabel . '. Estado actual: ' . (string)($statusMeta['label'] ?? 'Sin meta') . '. '
    . (string)($categoryAcademic['interpretation_base'] ?? '')
    . ' Banda amarilla politica v1: ' . number_format((float)$warningTolerancePct, 2, ',', '.') . '%.';
  $indicatorRow['_academic_semaforo_guide'] = (string)($categoryAcademic['semaforo_guide'] ?? '');
  $indicatorRow['_monthly_adjusted'] = false;
  $indicatorRow['_monthly_adjust_label'] = '';
  $indicatorRow['_monthly_adjust_detail'] = '';
  $indicatorRow['_result_value_original'] = $resultValue;
  if ($isInternalCollectionIndicator) {
    $indicatorRow['_methodology_rows'] = isset($indicatorRow['_methodology_rows']) && is_array($indicatorRow['_methodology_rows'])
      ? (array)$indicatorRow['_methodology_rows']
      : [];
    $indicatorRow['_methodology_rows'][] = [
      'label' => 'Corte comparable',
      'value' => (string)$selectedYear . ' y ' . (string)$selectedCompareYear . ' calculados con ' . (string)$collectionCutoffLabel,
    ];
  }
  if ($isCarteraCutoffIndicator) {
    $indicatorRow['_methodology_rows'] = isset($indicatorRow['_methodology_rows']) && is_array($indicatorRow['_methodology_rows'])
      ? (array)$indicatorRow['_methodology_rows']
      : [];
    $indicatorRow['_methodology_rows'][] = [
      'label' => 'Corte comparable',
      'value' => (string)$selectedYear . ' y ' . (string)$selectedCompareYear . ' calculados con ' . (string)$collectionCutoffLabel,
    ];
  }

  $monthsElapsed = max(1, min(12, (int)$selectedMonth));
  if (!isset($indicadoresReport['period_indicators'][$indicatorCodeSafe]) && $monthsElapsed < 12 && $resultValue !== null && is_finite((float)$resultValue)) {
    $formulaUpper = strtoupper(trim((string)($indicatorRow['_formula_clean'] ?? '')));
    $variablesForAdjust = isset($indicatorRow['_variables']) && is_array($indicatorRow['_variables']) ? (array)$indicatorRow['_variables'] : [];
    $variableCodes = [];
    foreach ($variablesForAdjust as $varRow) {
      if (!is_array($varRow)) {
        continue;
      }
      $varCode = strtoupper(trim((string)($varRow['codigo'] ?? '')));
      if ($varCode !== '') {
        $variableCodes[$varCode] = true;
      }
    }
    $isExcludedMethod = in_array($indicatorCodeSafe, ['DIAS_CARTERA', 'ROTACION_CARTERA_DIAS', 'DIAS_PROVEEDORES', 'ROE', 'RETORNO_PATRIMONIO'], true);
    if (!$isExcludedMethod && str_contains($formulaUpper, '/')) {
      $stockHints = ['PATRIMONIO', 'ACTIVO', 'ACTIVOS', 'PASIVO', 'CAPITAL', 'CARTERA', 'INVENTARIO'];
      $flowHints = ['UTIL', 'INGRESO', 'GANANCIA', 'EBIT', 'NOPAT', 'RECAUDO', 'FACTURACION', 'GASTO', 'COSTO'];
      $hasStock = false;
      $hasFlow = false;
      foreach (array_keys($variableCodes) as $codeHintRaw) {
        $codeHint = (string)$codeHintRaw;
        foreach ($stockHints as $hint) {
          if (str_contains($codeHint, $hint)) {
            $hasStock = true;
            break;
          }
        }
        foreach ($flowHints as $hint) {
          if (str_contains($codeHint, $hint)) {
            $hasFlow = true;
            break;
          }
        }
        if ($hasStock && $hasFlow) {
          break;
        }
      }
      if ($hasStock && $hasFlow) {
        $adjustFactor = 12.0 / (float)$monthsElapsed;
        $adjustedResult = (float)$resultValue * $adjustFactor;
        $indicatorRow['_result_value'] = $adjustedResult;
        $resultValue = $adjustedResult;
        $indicatorRow['_monthly_adjusted'] = true;
        $indicatorRow['_monthly_adjust_label'] = 'Ajustado Mes';
        $indicatorRow['_monthly_adjust_detail'] = 'Aplicado factor 12/' . (string)$monthsElapsed . ' por mezcla flujo/stock en corte mensual.';
        $indicatorRow['_methodology_rows'] = isset($indicatorRow['_methodology_rows']) && is_array($indicatorRow['_methodology_rows'])
          ? (array)$indicatorRow['_methodology_rows']
          : [];
        $indicatorRow['_methodology_rows'][] = ['label' => 'Ajuste mensual', 'value' => 'Factor 12/' . (string)$monthsElapsed . ' (flujo/stock)'];
        if ($isInternalCollectionIndicator && isset($indicatorRow['_compare_value']) && is_numeric((string)$indicatorRow['_compare_value'])) {
          $indicatorRow['_compare_value_original'] = (float)$indicatorRow['_compare_value'];
          $indicatorRow['_compare_value'] = (float)$indicatorRow['_compare_value'] * $adjustFactor;
        }
        if ($goalValue !== null && is_finite((float)$goalValue)) {
          $statusMetaAdjusted = $resolveIndicadorGoalStatus($goalValue, $resultValue, $direction, $warningTolerancePct);
          $indicatorRow['_compliance_pct'] = abs((float)$goalValue) > 0.000001 ? (($resultValue / (float)$goalValue) * 100.0) : null;
          $indicatorRow['_status_label'] = (string)($statusMetaAdjusted['label'] ?? 'Sin meta');
          $indicatorRow['_status_class'] = (string)($statusMetaAdjusted['class'] ?? 'secondary');
          $statusSemaforoAdjusted = $resolveStatusSemaforo((string)($statusMetaAdjusted['class'] ?? 'secondary'));
          $indicatorRow['_semaforo_label'] = (string)($statusSemaforoAdjusted['label'] ?? 'Sin base');
          $indicatorRow['_semaforo_warning'] = (string)($statusSemaforoAdjusted['warning'] ?? '');
        }
      }
    }
  }
  if ($isInternalCollectionIndicator && isset($indicatorRow['_compare_value']) && is_numeric((string)$indicatorRow['_compare_value']) && $resultValue !== null && is_numeric((string)$resultValue)) {
    $compareValueForVariation = (float)$indicatorRow['_compare_value'];
    $indicatorRow['_var_abs'] = (float)$resultValue - $compareValueForVariation;
    $indicatorRow['_var_pct'] = abs($compareValueForVariation) > 0.000001
      ? (((float)$resultValue - $compareValueForVariation) / abs($compareValueForVariation)) * 100.0
      : null;
  }
  if ($isCarteraCutoffIndicator && isset($indicatorRow['_compare_value']) && is_numeric((string)$indicatorRow['_compare_value']) && $resultValue !== null && is_numeric((string)$resultValue)) {
    $compareValueForVariation = (float)$indicatorRow['_compare_value'];
    $indicatorRow['_var_abs'] = (float)$resultValue - $compareValueForVariation;
    $indicatorRow['_var_pct'] = abs($compareValueForVariation) > 0.000001
      ? (((float)$resultValue - $compareValueForVariation) / abs($compareValueForVariation)) * 100.0
      : null;
  }

  if (in_array($indicatorCodeSafe, ['ROE', 'RETORNO_PATRIMONIO'], true) && !isset($indicadoresReport['roe_cutoff'])) {
    $roeSeriesCurrentRaw = isset($indicadoresReport['monthly_by_code'][$indicatorCodeSafe]) && is_array($indicadoresReport['monthly_by_code'][$indicatorCodeSafe])
      ? (array)$indicadoresReport['monthly_by_code'][$indicatorCodeSafe]
      : [];
    if ($roeSeriesCurrentRaw === [] && $indicatorCodeSafe === 'RETORNO_PATRIMONIO' && isset($indicadoresReport['monthly_by_code']['ROE']) && is_array($indicadoresReport['monthly_by_code']['ROE'])) {
      $roeSeriesCurrentRaw = (array)$indicadoresReport['monthly_by_code']['ROE'];
    }
    if ($roeSeriesCurrentRaw === [] && $indicatorCodeSafe === 'ROE' && isset($indicadoresReport['monthly_by_code']['RETORNO_PATRIMONIO']) && is_array($indicadoresReport['monthly_by_code']['RETORNO_PATRIMONIO'])) {
      $roeSeriesCurrentRaw = (array)$indicadoresReport['monthly_by_code']['RETORNO_PATRIMONIO'];
    }
    $roeMonthsCurrent = 0;
    for ($m = 1; $m <= 12; $m++) {
      $monthKey = (string)$m;
      $monthVal = array_key_exists($m, $roeSeriesCurrentRaw) ? $roeSeriesCurrentRaw[$m] : ($roeSeriesCurrentRaw[$monthKey] ?? null);
      if ($monthVal !== null && is_numeric((string)$monthVal)) {
        $roeMonthsCurrent++;
      }
    }
    $roeSeriesCompareRaw = isset($indicadoresCompareReport['monthly_by_code'][$indicatorCodeSafe]) && is_array($indicadoresCompareReport['monthly_by_code'][$indicatorCodeSafe])
      ? (array)$indicadoresCompareReport['monthly_by_code'][$indicatorCodeSafe]
      : [];
    if ($roeSeriesCompareRaw === [] && $indicatorCodeSafe === 'RETORNO_PATRIMONIO' && isset($indicadoresCompareReport['monthly_by_code']['ROE']) && is_array($indicadoresCompareReport['monthly_by_code']['ROE'])) {
      $roeSeriesCompareRaw = (array)$indicadoresCompareReport['monthly_by_code']['ROE'];
    }
    if ($roeSeriesCompareRaw === [] && $indicatorCodeSafe === 'ROE' && isset($indicadoresCompareReport['monthly_by_code']['RETORNO_PATRIMONIO']) && is_array($indicadoresCompareReport['monthly_by_code']['RETORNO_PATRIMONIO'])) {
      $roeSeriesCompareRaw = (array)$indicadoresCompareReport['monthly_by_code']['RETORNO_PATRIMONIO'];
    }
    $roeMonthsCompare = 0;
    for ($m = 1; $m <= 12; $m++) {
      $monthKey = (string)$m;
      $monthVal = array_key_exists($m, $roeSeriesCompareRaw) ? $roeSeriesCompareRaw[$m] : ($roeSeriesCompareRaw[$monthKey] ?? null);
      if ($monthVal !== null && is_numeric((string)$monthVal)) {
        $roeMonthsCompare++;
      }
    }
    $methodRows = [
      ['label' => 'Tipo numerador', 'value' => 'Flujo (C_UTILIDAD_NETA)'],
      ['label' => 'Tipo denominador', 'value' => 'Stock (C_PATRIMONIO_TOTAL)'],
      ['label' => 'Base comparativa', 'value' => (string)$selectedCompareYear . ' anual cerrado'],
      ['label' => 'Lectura actual', 'value' => (string)$selectedYear . ' ventana movil 12M'],
      ['label' => 'Cobertura actual', 'value' => (string)$roeMonthsCurrent . '/12 meses'],
      ['label' => 'Cobertura base', 'value' => (string)$roeMonthsCompare . '/12 meses'],
      ['label' => 'Nota metodo', 'value' => 'Si cobertura actual < 12/12, el semaforo queda en precaucion metodologica.'],
    ];
    $indicatorRow['_methodology_rows'] = $methodRows;
    $indicatorRow['_is_method_proxy'] = $roeMonthsCurrent < 12;
    if ($roeMonthsCurrent < 12) {
      $indicatorRow['_status_label'] = 'Precaucion metodologica';
      $indicatorRow['_status_class'] = 'secondary';
      $indicatorRow['_semaforo_label'] = 'Sin base 12M';
      $indicatorRow['_semaforo_warning'] = 'ROE en ' . (string)$selectedYear . ' con cobertura ' . $roeMonthsCurrent . '/12: usar lectura informativa y evitar conclusion definitiva hasta completar 12 meses.';
    }
  }

  if (!isset($indicadoresGroupedRows[$category])) {
    $indicadoresGroupedRows[$category] = [];
  }
  $indicadoresGroupedRows[$category][] = $indicatorRow;
}
foreach ($indicadoresValorGeneracionRows as $valueRow) {
  if (!is_array($valueRow)) {
    continue;
  }
  $metricId = strtoupper(trim((string)($valueRow['id'] ?? '')));
  if ($metricId === '') {
    continue;
  }
  $category = $resolveIndicadoresCategoryLabel((string)($valueRow['category'] ?? 'Rentabilidad'));
  if (!isset($indicadoresGroupedRows[$category])) {
    $indicadoresGroupedRows[$category] = [];
  }

  $existingIndex = null;
  foreach ($indicadoresGroupedRows[$category] as $idx => $existingRow) {
    if (!is_array($existingRow)) {
      continue;
    }
    $existingCode = strtoupper(trim((string)($existingRow['codigo'] ?? '')));
    if ($existingCode !== '' && $existingCode === $metricId) {
      $existingIndex = $idx;
      break;
    }
  }

  $metricGoal = isset($valueRow['policy_target']) && is_numeric($valueRow['policy_target']) ? (float)$valueRow['policy_target'] : null;
  $goalSource = trim((string)($valueRow['policy_target_source'] ?? ''));
  $metricResult = isset($valueRow['actual']) && is_numeric($valueRow['actual']) ? (float)$valueRow['actual'] : null;
  $metricCompliance = isset($valueRow['policy_compliance_pct']) && is_numeric($valueRow['policy_compliance_pct']) ? (float)$valueRow['policy_compliance_pct'] : null;
  if ($metricCompliance === null && $metricGoal !== null && $metricResult !== null && abs($metricGoal) > 0.000001) {
    $metricCompliance = ($metricResult / $metricGoal) * 100.0;
  }
  $metricStatusClass = strtolower(trim((string)($valueRow['semaforo_level'] ?? 'secondary')));
  if (!in_array($metricStatusClass, ['success', 'warning', 'danger', 'secondary'], true)) {
    $metricStatusClass = 'secondary';
  }

  if ($existingIndex !== null) {
    $existingRow = (array)$indicadoresGroupedRows[$category][$existingIndex];
    $existingRow['_value_generation'] = true;
    if ((!array_key_exists('_result_value', $existingRow) || $existingRow['_result_value'] === null) && $metricResult !== null) {
      $existingRow['_result_value'] = $metricResult;
    }
    if (trim((string)($existingRow['_formula_clean'] ?? '')) === '') {
      $existingRow['_formula_clean'] = trim((string)($valueRow['formula'] ?? ''));
    }
    if (!isset($existingRow['_variables']) || !is_array($existingRow['_variables']) || $existingRow['_variables'] === []) {
      $existingRow['_variables'] = isset($valueRow['variables_actual']) && is_array($valueRow['variables_actual']) ? $valueRow['variables_actual'] : [];
    }
    $existingRow['_variables_compare'] = isset($valueRow['variables_compare']) && is_array($valueRow['variables_compare']) ? $valueRow['variables_compare'] : [];
    $existingRow['_compare_value'] = $valueRow['compare'] ?? null;
    $existingRow['_var_abs'] = $valueRow['var_abs'] ?? null;
    $existingRow['_var_pct'] = $valueRow['var_pct'] ?? null;
    if (!array_key_exists('_goal_value', $existingRow) || $existingRow['_goal_value'] === null) {
      $existingRow['_goal_value'] = $metricGoal;
      $existingRow['_goal_source'] = $goalSource;
      $existingRow['_compliance_pct'] = $metricCompliance;
    }
    $existingRow['_policy_warning_tolerance_pct'] = isset($valueRow['policy_warning_tolerance_pct']) && is_numeric($valueRow['policy_warning_tolerance_pct'])
      ? (float)$valueRow['policy_warning_tolerance_pct']
      : ($existingRow['_policy_warning_tolerance_pct'] ?? 10.0);
    $existingRow['_policy_note'] = trim((string)($existingRow['_policy_note'] ?? 'Politica interna v1 para generacion de valor.'));
    $existingRow['_status_label'] = trim((string)($valueRow['semaforo_label'] ?? ($existingRow['_status_label'] ?? 'Sin base')));
    $existingRow['_status_class'] = $metricStatusClass;
    $existingRow['_semaforo_label'] = trim((string)($valueRow['semaforo_label'] ?? 'Sin base'));
    $existingRow['_semaforo_warning'] = trim((string)($valueRow['semaforo_warning'] ?? ''));
    $existingRow['_academic_factor_definition'] = trim((string)($valueRow['factor_definition'] ?? ($existingRow['_academic_factor_definition'] ?? '')));
    $existingRow['_academic_what_measures'] = trim((string)($valueRow['what_measures'] ?? ($existingRow['_academic_what_measures'] ?? '')));
    $existingRow['_academic_interpretation'] = trim((string)($valueRow['interpretation'] ?? ($existingRow['_academic_interpretation'] ?? '')));
    $existingRow['_academic_semaforo_guide'] = 'Semaforo especifico del factor: '
      . trim((string)($valueRow['semaforo_label'] ?? 'Sin base'))
      . '. ' . trim((string)($valueRow['semaforo_warning'] ?? ''));
    $indicadoresGroupedRows[$category][$existingIndex] = $existingRow;
    continue;
  }

  $indicadoresGroupedRows[$category][] = [
    'codigo' => $metricId,
    'nombre' => trim((string)($valueRow['label'] ?? $metricId)) . ' (Generacion de valor)',
    'categoria' => $category,
    'unidad' => (string)($valueRow['unit'] ?? ''),
    '_formula_clean' => trim((string)($valueRow['formula'] ?? '')),
    '_variables' => isset($valueRow['variables_actual']) && is_array($valueRow['variables_actual']) ? $valueRow['variables_actual'] : [],
    '_variables_compare' => isset($valueRow['variables_compare']) && is_array($valueRow['variables_compare']) ? $valueRow['variables_compare'] : [],
    '_result_value' => $metricResult,
    '_compare_value' => (isset($valueRow['compare']) && is_numeric($valueRow['compare'])) ? (float)$valueRow['compare'] : null,
    '_var_abs' => (isset($valueRow['var_abs']) && is_numeric($valueRow['var_abs'])) ? (float)$valueRow['var_abs'] : null,
    '_var_pct' => (isset($valueRow['var_pct']) && is_numeric($valueRow['var_pct'])) ? (float)$valueRow['var_pct'] : null,
    '_goal_value' => $metricGoal,
    '_goal_source' => $goalSource,
    '_compliance_pct' => $metricCompliance,
    '_policy_warning_tolerance_pct' => isset($valueRow['policy_warning_tolerance_pct']) && is_numeric($valueRow['policy_warning_tolerance_pct']) ? (float)$valueRow['policy_warning_tolerance_pct'] : 10.0,
    '_policy_note' => 'Politica interna v1 para generacion de valor.',
    '_status_label' => trim((string)($valueRow['semaforo_label'] ?? 'Sin base')),
    '_status_class' => $metricStatusClass,
    '_semaforo_label' => trim((string)($valueRow['semaforo_label'] ?? 'Sin base')),
    '_semaforo_warning' => trim((string)($valueRow['semaforo_warning'] ?? '')),
    '_academic_factor_definition' => trim((string)($valueRow['factor_definition'] ?? '')),
    '_academic_what_measures' => trim((string)($valueRow['what_measures'] ?? '')),
    '_academic_interpretation' => trim((string)($valueRow['interpretation'] ?? '')),
    '_academic_semaforo_guide' => 'Semaforo especifico del factor: '
      . trim((string)($valueRow['semaforo_label'] ?? 'Sin base'))
      . '. ' . trim((string)($valueRow['semaforo_warning'] ?? '')),
    '_value_generation' => true,
  ];
}
// El ROE al corte prevalece sobre ajustes anuales y fusiones de tarjetas anteriores.
if(isset($indicadoresReport['roe_cutoff'])){
  $roeNow=$indicadoresReport['roe_cutoff'];$roePrevious=$indicadoresCompareReport['roe_cutoff']??[];
  foreach($indicadoresGroupedRows as &$roeGroupRows)foreach($roeGroupRows as &$roeRow){
    if(!in_array(strtoupper((string)($roeRow['codigo']??'')),['ROE','RETORNO_PATRIMONIO'],true))continue;
    $roeRow['_result_value']=$roeNow['value'];$roeRow['_compare_value']=$roePrevious['value']??null;
    $roeRow['_variables']=(new \App\Services\RoePeriodService())->variables($roeNow);
    $roeRow['_variables_compare']=$roePrevious!==[]?(new \App\Services\RoePeriodService())->variables($roePrevious):[];
    $roeRow['_formula_clean']='(C_UTILIDAD_NETA / C_PATRIMONIO_PROMEDIO) * 100';
    $roeRow['_monthly_adjusted']=false;$roeRow['_monthly_adjust_label']='';$roeRow['_monthly_adjust_detail']='';
    $roeRow['_var_abs']=$roeNow['value']!==null&&($roePrevious['value']??null)!==null?$roeNow['value']-$roePrevious['value']:null;
    $roeRow['_var_pct']=$roeRow['_var_abs']!==null&&abs($roePrevious['value'])>0.000001?$roeRow['_var_abs']/abs($roePrevious['value'])*100:null;
    $roeRow['_methodology_rows']=[['label'=>'Numerador','value'=>'Utilidad acumulada de enero al mes '.$selectedMonth],['label'=>'Denominador','value'=>'Suma de cierres mensuales del patrimonio / '.$selectedMonth],['label'=>'Período comparativo','value'=>'Enero al mismo mes de '.$selectedCompareYear.'; sin comparación si faltan cortes'],['label'=>'Anualización','value'=>'No aplicada'],['label'=>'Estado','value'=>$roeNow['reason']]];
    $roeRow['_is_method_proxy']=$roeNow['value']===null;
    if($selectedMonth<12||$roeNow['value']===null){$roeRow['_status_label']='Acumulado al corte';$roeRow['_status_class']='secondary';$roeRow['_semaforo_label']='Sin meta comparable';$roeRow['_semaforo_warning']=$roeNow['reason'].' No se aplica automaticamente la meta anual.';$roeRow['_compliance_pct']=null;}
  }
  unset($roeRow,$roeGroupRows);
}
// La misma operación al corte alimenta las tablas, las variables y las gráficas.
foreach($indicadoresGroupedRows as &$periodGroup)foreach($periodGroup as &$periodRow){
  $periodCode=strtoupper((string)($periodRow['codigo']??''));
  $periodMetric=$indicadoresReport['period_indicators'][$periodCode]??null;if($periodMetric===null)continue;
  $periodCut=$periodMetric['cut'];$periodCompare=$indicadoresCompareReport['period_indicators'][$periodCode]['cut']??[];
  $periodRow['_result_value']=$periodCut['value'];$periodRow['_result_value_original']=$periodCut['value'];$periodRow['_compare_value']=$periodCompare['value']??null;
  $periodRow['_variables']=$periodCut['variables'];$periodRow['_variables_compare']=$periodCompare['variables']??[];
  $periodRow['_formula_clean']=$periodCut['formula'];$periodRow['_monthly_adjusted']=false;$periodRow['_monthly_adjust_label']='';$periodRow['_monthly_adjust_detail']='';
  $periodRow['_var_abs']=$periodCut['value']!==null&&($periodCompare['value']??null)!==null?$periodCut['value']-$periodCompare['value']:null;
  $periodRow['_var_pct']=$periodRow['_var_abs']!==null&&abs($periodCompare['value'])>0.000001?$periodRow['_var_abs']/abs($periodCompare['value'])*100:null;
  $periodRow['_period_method_label']=$periodMetric['mixed']?'Promedios enero–corte':($periodMetric['balance']?'Saldos del corte':'Acumulado enero–corte');
  $periodRow['_methodology_rows']=[['label'=>'Base temporal','value'=>$periodRow['_period_method_label']],['label'=>'Operación','value'=>$periodCut['reason']],['label'=>'Comparativo','value'=>'Enero al mismo mes del año inmediatamente anterior'],['label'=>'Anualización','value'=>'No aplicada. Los días usan base comercial 30 × meses.']];
  if(in_array($periodCode,\App\Services\ReceivablesReviewService::OWN_CODES,true))$periodRow['_methodology_rows'][3]=['label'=>'Base de días','value'=>'Calendario real del intervalo: '.\App\Services\ReceivablesReviewService::calendarDays($selectedYear,$selectedMonth).' días. Sin anualizar facturación; seguros separados en caja.'];
  $periodRow['_is_method_proxy']=$periodCut['value']===null;
  $periodRow['_academic_what_measures']=$periodRow['_period_method_label'].'. Cada cifra se puede consultar en el detalle de origen.';
  $periodRow['_academic_interpretation']=$periodCut['reason'];
  if($periodCode==='COBERTURA_INTERESES'){
    $periodRow['_academic_what_measures']='Cuántas veces el EBITDA acumulado cubre los intereses del mismo período (cuenta 53052005).';
    $periodRow['_academic_interpretation']='No es cobertura de toda la deuda ni caja disponible. Gastos bancarios (53050505), gravamen (53050510) y comisiones (53051505) se muestran en el rubro ampliado, pero no en el denominador de intereses. Un gasto no operacional no se convierte por ello en financiero.';
    $periodRow['_methodology_rows'][]=['label'=>'Lectura complementaria','value'=>'Consulta la fila independiente «Impacto de la carga financiera». La cobertura usa únicamente intereses.'];
  }
  if($periodCode==='PESO_GASTOS_FINANCIEROS_PCT'){
    $periodRow['_methodology_rows'][]=['label'=>'Alcance','value'=>'Sobre ingresos totales · incluye gravamen financiero.'];
    $periodRow['_academic_factor_definition']='Gastos bancarios + gravamen + comisiones + intereses, divididos entre ingresos totales propios del mismo período, por 100.';
    $periodRow['_academic_what_measures']='Cuánto de cada $100 de ingresos corresponde al rubro financiero y gravamen. Es una proporción de gastos registrados, no una medición de pagos en efectivo.';
    $periodRow['_academic_interpretation']='Incluye las cuentas 53050505, 53050510, 53051505 y 53052005. Los intereses ya están incluidos una sola vez. Menor peso es favorable si se mantiene la actividad sostenible; distingue cambios en gastos de cambios en ingresos.';
    $periodRow['_methodology_rows'][]=['label'=>'Base financiera','value'=>'Cuatro cuentas originales exactas, sin sumar todos los gastos no operacionales. Ingresos operacionales y no operacionales propios, acumulados enero–corte. Requiere ingresos positivos.'];
  }
  $periodRow['_academic_semaforo_guide']='Usar períodos equivalentes; no evaluar un retorno parcial contra una meta anual.';
  $periodGoal=$periodRow['_goal_value']??null;
  $periodStatus=$resolveIndicadorGoalStatus($periodGoal,$periodCut['value'],$resolveIndicadorGoalDirection($periodRow),(float)($periodRow['_policy_warning_tolerance_pct']??10));
  $periodSemaforo=$resolveStatusSemaforo((string)($periodStatus['class']??'secondary'));
  $periodRow['_status_class']=$periodStatus['class'];$periodRow['_status_label']=$periodStatus['label'];
  $periodRow['_semaforo_label']=$periodSemaforo['label'];$periodRow['_semaforo_warning']=$periodSemaforo['warning'];
  $periodRow['_compliance_pct']=$periodGoal!==null&&abs($periodGoal)>0.000001&&$periodCut['value']!==null?$periodCut['value']/$periodGoal*100:null;
  if(($periodMetric['mixed']&&$selectedMonth<12)||$periodCut['value']===null){
    $periodRow['_compliance_pct']=null;$periodRow['_status_class']='secondary';$periodRow['_status_label']=$periodCut['value']===null?'Sin base':'Acumulado al corte';
    $periodRow['_semaforo_label']='Sin meta comparable';$periodRow['_semaforo_warning']=$periodCut['reason'];
  }
  if(!empty($periodMetric['validation_pending'])){
    $periodRow['nombre']=$periodMetric['name'];$periodRow['_status_label']='Base por conciliar';$periodRow['_semaforo_label']='Facturación por conciliar';
    $periodRow['_semaforo_warning']=$periodCut['reason'];$periodRow['_compliance_pct']=null;
  }
}
unset($periodRow,$periodGroup);
uksort($indicadoresGroupedRows, static function (string $a, string $b) use ($indicadoresGroupPriority): int {
  $pa = $indicadoresGroupPriority($a);
  $pb = $indicadoresGroupPriority($b);
  if ($pa !== $pb) {
    return $pa <=> $pb;
  }
  return strcasecmp($a, $b);
});
foreach ($indicadoresGroupedRows as &$groupRows) {
  usort($groupRows, static function (array $a, array $b): int {
    return strcasecmp((string)($a['codigo'] ?? ''), (string)($b['codigo'] ?? ''));
  });
}
unset($groupRows);
$indicadoresCategoryDiagnostics = [];
$indicadoresGlobalSemaforoTotals = ['success' => 0, 'warning' => 0, 'danger' => 0, 'secondary' => 0];
$indicadoresGlobalWithData = 0;
$indicadoresGlobalWithoutData = 0;
$indicadoresHealthThresholds = [
  'RAZON_CORRIENTE' => ['mode' => 'min', 'good' => 1.30, 'warn' => 1.00],
  'INDICE_ENDEUDAMIENTO' => ['mode' => 'max', 'good' => 60.0, 'warn' => 70.0],
  'ENDEUDAMIENTO_TOTAL' => ['mode' => 'max', 'good' => 60.0, 'warn' => 70.0],
  'MARGEN_UTILIDAD_NETA' => ['mode' => 'min', 'good' => 6.0, 'warn' => 3.0],
  'ROA' => ['mode' => 'min', 'good' => 4.0, 'warn' => 2.0],
  'ROE' => ['mode' => 'min', 'good' => 12.0, 'warn' => 8.0],
  'DIAS_CARTERA' => ['mode' => 'max', 'good' => 180.0, 'warn' => 240.0],
  'EFECTIVIDAD_RECAUDO_PCT' => ['mode' => 'min', 'good' => 95.0, 'warn' => 90.0],
  'SALDO_CARTERA_SOBRE_FACTURACION_PCT' => ['mode' => 'max', 'good' => 150.0, 'warn' => 180.0],
];
$classifyIndicadorHealth = static function (string $code, ?float $value, array $thresholds): string {
  if ($value === null || !isset($thresholds[$code]) || !is_array($thresholds[$code])) {
    return 'sin_base';
  }
  $rule = (array)$thresholds[$code];
  $mode = strtolower(trim((string)($rule['mode'] ?? '')));
  $good = isset($rule['good']) && is_numeric($rule['good']) ? (float)$rule['good'] : null;
  $warn = isset($rule['warn']) && is_numeric($rule['warn']) ? (float)$rule['warn'] : null;
  if ($good === null || $warn === null) {
    return 'sin_base';
  }
  if ($mode === 'min') {
    if ($value >= $good) {
      return 'bueno';
    }
    if ($value >= $warn) {
      return 'regular';
    }
    return 'malo';
  }
  if ($mode === 'max') {
    if ($value <= $good) {
      return 'bueno';
    }
    if ($value <= $warn) {
      return 'regular';
    }
    return 'malo';
  }
  return 'sin_base';
};
$classifyIndicadorTrend = static function (?float $current, ?float $compare): string {
  if ($current === null || $compare === null) {
    return 'sin_base';
  }
  $base = abs($compare) > 0.000001 ? abs($compare) : 1.0;
  $deltaPct = (($current - $compare) / $base) * 100.0;
  if ($deltaPct >= 5.0) {
    return 'mejora';
  }
  if ($deltaPct <= -5.0) {
    return 'deteriora';
  }
  return 'estable';
};
$indicadoresGlobalHealthTotals = ['bueno' => 0, 'regular' => 0, 'malo' => 0, 'sin_base' => 0];
$indicadoresGlobalTrendTotals = ['mejora' => 0, 'estable' => 0, 'deteriora' => 0, 'sin_base' => 0];
foreach ($indicadoresGroupedRows as $categoryName => $groupRows) {
  if (!is_array($groupRows)) {
    continue;
  }
  $categoryAcademic = $resolveIndicadoresCategoryAcademic((string)$categoryName);
  $catTotals = ['success' => 0, 'warning' => 0, 'danger' => 0, 'secondary' => 0];
  $catWithData = 0;
  $catWithoutData = 0;
  $catAlerts = [];
  $catHealth = ['bueno' => 0, 'regular' => 0, 'malo' => 0, 'sin_base' => 0];
  $catTrend = ['mejora' => 0, 'estable' => 0, 'deteriora' => 0, 'sin_base' => 0];
  foreach ($groupRows as $itemRow) {
    if (!is_array($itemRow)) {
      continue;
    }
    $statusClass = strtolower(trim((string)($itemRow['_status_class'] ?? 'secondary')));
    if (!isset($catTotals[$statusClass])) {
      $statusClass = 'secondary';
    }
    $catTotals[$statusClass]++;
    $indicadoresGlobalSemaforoTotals[$statusClass]++;
    $hasData = array_key_exists('_result_value', $itemRow) && $itemRow['_result_value'] !== null;
    if ($hasData) {
      $catWithData++;
      $indicadoresGlobalWithData++;
    } else {
      $catWithoutData++;
      $indicadoresGlobalWithoutData++;
    }
    if (in_array($statusClass, ['danger', 'warning'], true)) {
      $catAlerts[] = trim((string)($itemRow['nombre'] ?? $itemRow['codigo'] ?? 'Indicador'));
    }
    $itemCode = strtoupper(trim((string)($itemRow['codigo'] ?? '')));
    $itemCurrent = (array_key_exists('_result_value', $itemRow) && $itemRow['_result_value'] !== null && is_numeric((string)$itemRow['_result_value'])) ? (float)$itemRow['_result_value'] : null;
    $itemCompare = (array_key_exists('_compare_value', $itemRow) && $itemRow['_compare_value'] !== null && is_numeric((string)$itemRow['_compare_value'])) ? (float)$itemRow['_compare_value'] : null;
    $health = $selectedMonth<12&&(!empty($indicadoresReport['period_indicators'][$itemCode]['mixed'])||(in_array($itemCode,['ROE','RETORNO_PATRIMONIO'],true)&&isset($indicadoresReport['roe_cutoff']))) ? 'sin_base' : $classifyIndicadorHealth($itemCode, $itemCurrent, $indicadoresHealthThresholds);
    $trend = $classifyIndicadorTrend($itemCurrent, $itemCompare);
    if (!isset($catHealth[$health])) {
      $health = 'sin_base';
    }
    if (!isset($catTrend[$trend])) {
      $trend = 'sin_base';
    }
    $catHealth[$health]++;
    $catTrend[$trend]++;
    $indicadoresGlobalHealthTotals[$health]++;
    $indicadoresGlobalTrendTotals[$trend]++;
  }

  $worstLevel = 'secondary';
  if (($catTotals['danger'] ?? 0) > 0) {
    $worstLevel = 'danger';
  } elseif (($catTotals['warning'] ?? 0) > 0) {
    $worstLevel = 'warning';
  } elseif (($catTotals['success'] ?? 0) > 0) {
    $worstLevel = 'success';
  }

  $indicadoresCategoryDiagnostics[(string)$categoryName] = [
    'academic' => $categoryAcademic,
    'totals' => $catTotals,
    'with_data' => $catWithData,
    'without_data' => $catWithoutData,
    'worst_level' => $worstLevel,
    'alerts' => array_slice($catAlerts, 0, 5),
    'health' => $catHealth,
    'trend' => $catTrend,
  ];
}
$indicadoresRobustExecutiveSummary = [];
$indicadoresRobustExecutiveSummary[] = 'Cobertura del panel: ' . (int)$indicadoresGlobalWithData
  . ' indicadores con dato y ' . (int)$indicadoresGlobalWithoutData
  . ' sin base suficiente para cierre concluyente.';
$indicadoresRobustExecutiveSummary[] = 'Semaforo general consolidado: Verde '
  . (int)($indicadoresGlobalSemaforoTotals['success'] ?? 0)
  . ' | Amarillo ' . (int)($indicadoresGlobalSemaforoTotals['warning'] ?? 0)
  . ' | Rojo ' . (int)($indicadoresGlobalSemaforoTotals['danger'] ?? 0)
  . ' | Sin base ' . (int)($indicadoresGlobalSemaforoTotals['secondary'] ?? 0) . '.';
$indicadoresRobustExecutiveSummary[] = 'Politica interna v1 activa: tolerancias amarillas diferenciadas por categoria e indicador para priorizar decisiones sin perder control de riesgo.';
foreach ($indicadoresCategoryDiagnostics as $categoryName => $categoryDiag) {
  if (!is_array($categoryDiag)) {
    continue;
  }
  $worst = strtolower(trim((string)($categoryDiag['worst_level'] ?? 'secondary')));
  $worstLabel = match ($worst) {
    'success' => 'Verde',
    'warning' => 'Amarillo',
    'danger' => 'Rojo',
    default => 'Sin base',
  };
  $alerts = isset($categoryDiag['alerts']) && is_array($categoryDiag['alerts']) ? $categoryDiag['alerts'] : [];
  $alertText = $alerts !== [] ? ' Alertas clave: ' . implode('; ', $alerts) . '.' : '';
  $indicadoresRobustExecutiveSummary[] = 'Categoria ' . $categoryName
    . ': semaforo dominante ' . $worstLabel
    . ', con ' . (int)($categoryDiag['with_data'] ?? 0) . ' indicadores con dato.'
    . $alertText;
}
foreach ($valorGeneracionExecutiveSummary as $valueSummaryLine) {
  if (!is_string($valueSummaryLine)) {
    continue;
  }
  $cleanLine = trim($valueSummaryLine);
  if ($cleanLine === '') {
    continue;
  }
  $indicadoresRobustExecutiveSummary[] = 'Generacion de valor: ' . $cleanLine;
}
$indicadoresGroupConcepts = [];
foreach ($indicadoresCategoryDiagnostics as $categoryName => $categoryDiag) {
  if (!is_array($categoryDiag)) {
    continue;
  }
  $worst = strtolower(trim((string)($categoryDiag['worst_level'] ?? 'secondary')));
  $worstLabel = match ($worst) {
    'success' => 'Verde',
    'warning' => 'Amarillo',
    'danger' => 'Rojo',
    default => 'Sin base',
  };
  $baseConcept = match (strtolower(trim((string)$categoryName))) {
    'liquidez' => 'La liquidez define capacidad de respuesta de corto plazo y margen de maniobra operativo.',
    'rentabilidad' => 'La rentabilidad mide capacidad de convertir ingresos en utilidad sostenible.',
    'endeudamiento' => 'El endeudamiento define presion financiera y sensibilidad del flujo de caja.',
    'eficiencia cartera' => 'La eficiencia de cartera muestra velocidad de recuperacion y riesgo de mora.',
    'eficiencia' => 'La eficiencia evalua productividad operativa y uso de recursos.',
    'apalancamiento' => 'El apalancamiento mide la relacion entre estructura de capital y retorno esperado.',
    default => 'Categoria transversal para control financiero del periodo.',
  };
  $statusConcept = match ($worst) {
    'success' => 'Estado saludable en este corte.',
    'warning' => 'Estado preventivo: requiere seguimiento cercano.',
    'danger' => 'Estado critico: requiere accion correctiva prioritaria.',
    default => 'Sin base completa: requiere depuracion de datos y mapeos.',
  };
  $alerts = isset($categoryDiag['alerts']) && is_array($categoryDiag['alerts']) ? $categoryDiag['alerts'] : [];
  $topAlert = $alerts !== [] ? (string)$alerts[0] : '';
  $healthDiag = isset($categoryDiag['health']) && is_array($categoryDiag['health']) ? (array)$categoryDiag['health'] : [];
  $trendDiag = isset($categoryDiag['trend']) && is_array($categoryDiag['trend']) ? (array)$categoryDiag['trend'] : [];
  $indicadoresGroupConcepts[] = [
    'categoria' => (string)$categoryName,
    'semaforo' => $worstLabel,
    'with_data' => (int)($categoryDiag['with_data'] ?? 0),
    'without_data' => (int)($categoryDiag['without_data'] ?? 0),
    'concepto' => $baseConcept . ' ' . $statusConcept,
    'alerta_clave' => $topAlert,
    'salud' => 'Bueno ' . (int)($healthDiag['bueno'] ?? 0) . ' | Regular ' . (int)($healthDiag['regular'] ?? 0) . ' | Malo ' . (int)($healthDiag['malo'] ?? 0),
    'tendencia' => 'Mejora ' . (int)($trendDiag['mejora'] ?? 0) . ' | Estable ' . (int)($trendDiag['estable'] ?? 0) . ' | Deteriora ' . (int)($trendDiag['deteriora'] ?? 0),
  ];
}
$formatThresholdValue = static function (?float $value, string $unit): string {
  if ($value === null) {
    return 'N/A';
  }
  $normalizedUnit = strtolower(trim($unit));
  $formatted = number_format($value, 2, ',', '.');
  if ($normalizedUnit === '%') {
    return $formatted . '%';
  }
  if ($normalizedUnit === 'x' || $normalizedUnit === 'veces') {
    return $formatted . 'x';
  }
  if ($normalizedUnit === 'dias') {
    return $formatted . ' dias';
  }
  return $formatted;
};
$buildThresholdReading = static function (
  string $code,
  string $unit,
  array $thresholds,
  $formatter,
  ?float $goalValue = null,
  ?float $tolerancePct = null,
  string $direction = 'higher_is_better'
): string {
  $safeCode = strtoupper(trim($code));
  if ($safeCode === '' || !isset($thresholds[$safeCode]) || !is_array($thresholds[$safeCode])) {
    if ($goalValue !== null && $tolerancePct !== null) {
      $tol = max(0.0, min(100.0, (float)$tolerancePct));
      $eps = 0.000001;
      $base = max(abs((float)$goalValue), $eps);
      $delta = $base * ($tol / 100.0);
      if (strtolower(trim($direction)) === 'lower_is_better') {
        $good = (float)$goalValue;
        $warn = (float)$goalValue + $delta;
        return 'Bueno: <= ' . $formatter($good, $unit)
          . ' | Regular: > ' . $formatter($good, $unit) . ' y <= ' . $formatter($warn, $unit)
          . ' | Malo: > ' . $formatter($warn, $unit);
      }
      $good = (float)$goalValue;
      $warn = (float)$goalValue - $delta;
      return 'Bueno: >= ' . $formatter($good, $unit)
        . ' | Regular: < ' . $formatter($good, $unit) . ' y >= ' . $formatter($warn, $unit)
        . ' | Malo: < ' . $formatter($warn, $unit);
    }
    return 'Default corporativo por tipo de indicador (sin meta para construir umbral).';
  }
  $rule = (array)$thresholds[$safeCode];
  $mode = strtolower(trim((string)($rule['mode'] ?? '')));
  $good = isset($rule['good']) && is_numeric($rule['good']) ? (float)$rule['good'] : null;
  $warn = isset($rule['warn']) && is_numeric($rule['warn']) ? (float)$rule['warn'] : null;
  if ($good === null || $warn === null) {
    return 'Default corporativo por tipo de indicador.';
  }
  if ($mode === 'min') {
    return 'Bueno: >= ' . $formatter($good, $unit)
      . ' | Regular: >= ' . $formatter($warn, $unit) . ' y < ' . $formatter($good, $unit)
      . ' | Malo: < ' . $formatter($warn, $unit);
  }
  return 'Bueno: <= ' . $formatter($good, $unit)
    . ' | Regular: > ' . $formatter($good, $unit) . ' y <= ' . $formatter($warn, $unit)
    . ' | Malo: > ' . $formatter($warn, $unit);
};
$buildThresholdStatus = static function (
  ?float $resultValue,
  string $code,
  string $unit,
  array $thresholds,
  ?float $goalValue = null,
  ?float $tolerancePct = null,
  string $direction = 'higher_is_better'
): array {
  if ($resultValue === null || !is_finite($resultValue)) {
    return ['level' => 'secondary', 'label' => 'Sin base', 'focus' => 'Sin resultado para evaluar umbral.'];
  }
  $safeCode = strtoupper(trim($code));
  $good = null;
  $warn = null;
  $mode = '';
  if ($safeCode !== '' && isset($thresholds[$safeCode]) && is_array($thresholds[$safeCode])) {
    $rule = (array)$thresholds[$safeCode];
    $mode = strtolower(trim((string)($rule['mode'] ?? '')));
    $good = isset($rule['good']) && is_numeric($rule['good']) ? (float)$rule['good'] : null;
    $warn = isset($rule['warn']) && is_numeric($rule['warn']) ? (float)$rule['warn'] : null;
  } elseif ($goalValue !== null && $tolerancePct !== null) {
    $tol = max(0.0, min(100.0, (float)$tolerancePct));
    $eps = 0.000001;
    $base = max(abs((float)$goalValue), $eps);
    $delta = $base * ($tol / 100.0);
    $mode = strtolower(trim($direction)) === 'lower_is_better' ? 'max' : 'min';
    if ($mode === 'max') {
      $good = (float)$goalValue;
      $warn = (float)$goalValue + $delta;
    } else {
      $good = (float)$goalValue;
      $warn = (float)$goalValue - $delta;
    }
  }
  if ($good === null || $warn === null || ($mode !== 'min' && $mode !== 'max')) {
    return ['level' => 'secondary', 'label' => 'Sin base', 'focus' => 'Sin umbral suficiente para orientar objetivo.'];
  }
  $fmt = static function (float $value) use ($unit): string {
    $normalizedUnit = strtolower(trim($unit));
    $formatted = number_format($value, 2, ',', '.');
    if ($normalizedUnit === '%') return $formatted . '%';
    if ($normalizedUnit === 'x' || $normalizedUnit === 'veces') return $formatted . 'x';
    if ($normalizedUnit === 'dias') return $formatted . ' dias';
    return $formatted;
  };
  if ($mode === 'min') {
    if ($resultValue >= $good) {
      return ['level' => 'success', 'label' => 'Bueno', 'focus' => 'Sostener por encima de ' . $fmt($good) . '.'];
    }
    if ($resultValue >= $warn) {
      return ['level' => 'warning', 'label' => 'Regular', 'focus' => 'Subir y superar ' . $fmt($good) . '.'];
    }
    return ['level' => 'danger', 'label' => 'Malo', 'focus' => 'Prioridad alta: llevar al menos a ' . $fmt($warn) . ' y luego a ' . $fmt($good) . '.'];
  }
  if ($resultValue <= $good) {
    return ['level' => 'success', 'label' => 'Bueno', 'focus' => 'Sostener por debajo de ' . $fmt($good) . '.'];
  }
  if ($resultValue <= $warn) {
    return ['level' => 'warning', 'label' => 'Regular', 'focus' => 'Bajar y quedar en <= ' . $fmt($good) . '.'];
  }
  return ['level' => 'danger', 'label' => 'Malo', 'focus' => 'Prioridad alta: bajar al menos a ' . $fmt($warn) . ' y luego a ' . $fmt($good) . '.'];
};
$indicadoresGroupCardsByCategory = [];
foreach ($indicadoresGroupedRows as $groupCategory => $groupRows) {
  if (!is_array($groupRows)) {
    continue;
  }
  $cards = [];
  foreach ($groupRows as $groupRow) {
    if (!is_array($groupRow)) {
      continue;
    }
    $code = strtoupper(trim((string)($groupRow['codigo'] ?? '')));
    if ($code === '') {
      continue;
    }
    $name = trim((string)($groupRow['nombre'] ?? $code));
    $unit = trim((string)($groupRow['unidad'] ?? ''));
    $meta = array_key_exists('_goal_value', $groupRow) && $groupRow['_goal_value'] !== null && is_numeric((string)$groupRow['_goal_value'])
      ? (float)$groupRow['_goal_value']
      : null;
    $direction = $resolveIndicadorGoalDirection($groupRow);
    $policyTol = (isset($groupRow['_policy_warning_tolerance_pct']) && is_numeric($groupRow['_policy_warning_tolerance_pct']))
      ? (float)$groupRow['_policy_warning_tolerance_pct']
      : null;
    $cards[] = [
      'codigo' => $code,
      'nombre' => $name,
      'meta' => $meta,
      'meta_label' => $formatThresholdValue($meta, $unit),
      'umbral_label' => $buildThresholdReading($code, $unit, $indicadoresHealthThresholds, $formatThresholdValue, $meta, $policyTol, $direction),
    ];
  }
  $indicadoresGroupCardsByCategory[(string)$groupCategory] = $cards;
}
$readIndicadorAnnualByCodes = static function (array $rowsByCode, array $codes): ?float {
  foreach ($codes as $code) {
    $safeCode = strtoupper(trim((string)$code));
    if ($safeCode === '' || !isset($rowsByCode[$safeCode]) || !is_array($rowsByCode[$safeCode])) {
      continue;
    }
    $row = (array)$rowsByCode[$safeCode];
    if (array_key_exists('anual', $row) && $row['anual'] !== null && is_numeric((string)$row['anual'])) {
      return (float)$row['anual'];
    }
  }
  return null;
};
$indicadoresEarlyAlerts = [];
if ((int)($indicadoresGlobalSemaforoTotals['danger'] ?? 0) > 0) {
  $indicadoresEarlyAlerts[] = [
    'titulo' => 'Riesgo critico dominante',
    'detalle' => 'Hay ' . (int)($indicadoresGlobalSemaforoTotals['danger'] ?? 0) . ' indicadores en rojo; activar plan de choque de 30 dias con responsables y fecha.',
  ];
}
if ((int)$indicadoresGlobalWithoutData > 0) {
  $indicadoresEarlyAlerts[] = [
    'titulo' => 'Calidad de dato insuficiente',
    'detalle' => 'Hay ' . (int)$indicadoresGlobalWithoutData . ' indicadores sin base; cerrar mapeos y fuentes antes de tomar decisiones estructurales.',
  ];
}
$endeudamientoActual = $readIndicadorAnnualByCodes($indicadoresRowsByCode, ['INDICE_ENDEUDAMIENTO', 'ENDEUDAMIENTO_TOTAL']);
$endeudamientoMeta = $resolveIndicadorMeta('INDICE_ENDEUDAMIENTO', $indicadoresRowsByCode);
if ($endeudamientoMeta === null) {
  $endeudamientoMeta = $resolveIndicadorMeta('ENDEUDAMIENTO_TOTAL', $indicadoresRowsByCode);
}
if ($endeudamientoActual !== null && $endeudamientoMeta !== null && $endeudamientoActual > ($endeudamientoMeta * 1.05)) {
  $indicadoresEarlyAlerts[] = [
    'titulo' => 'Presion de deuda superior a meta',
    'detalle' => 'Endeudamiento en ' . number_format($endeudamientoActual, 2, ',', '.') . '% vs meta ' . number_format($endeudamientoMeta, 2, ',', '.') . '%. Revisar desapalancamiento y costo financiero.',
  ];
}
$diasCarteraActual = $readIndicadorAnnualByCodes($indicadoresRowsByCode, ['DIAS_CARTERA']);
$diasCarteraMeta = $resolveIndicadorMeta('DIAS_CARTERA', $indicadoresRowsByCode);
if ($diasCarteraActual !== null && $diasCarteraMeta !== null && $diasCarteraActual > ($diasCarteraMeta * 1.05)) {
  $indicadoresEarlyAlerts[] = [
    'titulo' => 'Riesgo de caja por cartera lenta',
    'detalle' => 'Dias de cartera en ' . number_format($diasCarteraActual, 2, ',', '.') . ' vs meta ' . number_format($diasCarteraMeta, 2, ',', '.') . '. Ajustar recaudo y segmentar moras.',
  ];
}
$efectividadRecaudoActual = $readIndicadorAnnualByCodes($indicadoresRowsByCode, ['EFECTIVIDAD_RECAUDO_PCT']);
$efectividadRecaudoMeta = $resolveIndicadorMeta('EFECTIVIDAD_RECAUDO_PCT', $indicadoresRowsByCode);
if ($efectividadRecaudoActual !== null && $efectividadRecaudoMeta !== null && $efectividadRecaudoActual < ($efectividadRecaudoMeta * 0.97)) {
  $indicadoresEarlyAlerts[] = [
    'titulo' => 'Efectividad de recaudo bajo umbral',
    'detalle' => 'Efectividad en ' . number_format($efectividadRecaudoActual, 2, ',', '.') . '% vs meta ' . number_format($efectividadRecaudoMeta, 2, ',', '.') . '%. Priorizar recuperacion de saldos de alta antiguedad.',
  ];
}
$indicadoresConsolidatedConcept = 'Panel en observacion: mantener disciplina operativa.';
if ((int)($indicadoresGlobalHealthTotals['malo'] ?? 0) > 0 || (int)($indicadoresGlobalTrendTotals['deteriora'] ?? 0) > 0) {
  $indicadoresConsolidatedConcept = 'Panel en nivel critico: priorizar liquidez, cartera y estructura de deuda en el corto plazo.';
} elseif ((int)($indicadoresGlobalHealthTotals['regular'] ?? 0) > 0 || (int)($indicadoresGlobalTrendTotals['estable'] ?? 0) > 0) {
  $indicadoresConsolidatedConcept = 'Panel en nivel preventivo: reforzar seguimiento semanal y cerrar brechas antes de deterioro.';
} elseif ((int)($indicadoresGlobalHealthTotals['bueno'] ?? 0) > 0 && (int)$indicadoresGlobalWithoutData === 0) {
  $indicadoresConsolidatedConcept = 'Panel saludable: sostener politicas actuales y monitorear tendencia mensual.';
}
$indicadoresExecutiveReading = [
  'salud' => 'Bueno ' . (int)($indicadoresGlobalHealthTotals['bueno'] ?? 0)
    . ' | Regular ' . (int)($indicadoresGlobalHealthTotals['regular'] ?? 0)
    . ' | Malo ' . (int)($indicadoresGlobalHealthTotals['malo'] ?? 0),
  'meta' => 'Cumple ' . (int)($indicadoresGlobalSemaforoTotals['success'] ?? 0)
    . ' | Preventivo ' . (int)($indicadoresGlobalSemaforoTotals['warning'] ?? 0)
    . ' | No cumple ' . (int)($indicadoresGlobalSemaforoTotals['danger'] ?? 0),
  'tendencia' => 'Mejora ' . (int)($indicadoresGlobalTrendTotals['mejora'] ?? 0)
    . ' | Estable ' . (int)($indicadoresGlobalTrendTotals['estable'] ?? 0)
    . ' | Deteriora ' . (int)($indicadoresGlobalTrendTotals['deteriora'] ?? 0),
];
$profileIsGerencial = strtolower(trim((string)$selectedIncomeProfile)) === 'gerencial';
$profileLabelDynamic = $profileIsGerencial ? 'Gerencial' : 'NIIF';
$profileReadingLabelDynamic = $profileIsGerencial ? 'Lectura gerencial' : 'Lectura NIIF';
$policyTargetDefaults = [
  'RAZON_CORRIENTE' => 1.30,
  'ENDEUDAMIENTO_TOTAL' => 60.0,
  'MARGEN_UTILIDAD_NETA' => $profileIsGerencial ? 5.0 : 6.0,
  'ROA' => $profileIsGerencial ? 3.0 : 4.0,
  'ROI' => $profileIsGerencial ? 7.0 : 8.0,
  'ROIC' => $profileIsGerencial ? 8.0 : 9.0,
  'ROE' => $profileIsGerencial ? 10.0 : 12.0,
  'ROCE' => $profileIsGerencial ? 8.0 : 10.0,
  'NOPAT' => 0.0,
  'DIAS_CARTERA' => $profileIsGerencial ? 180.0 : 120.0,
  'EFECTIVIDAD_RECAUDO_PCT' => 95.0,
  'SALDO_CARTERA_SOBRE_FACTURACION_PCT' => $profileIsGerencial ? 150.0 : 100.0,
];
$resolvePolicyTargetByCodes = static function (array $rowsByCode, array $codes, ?float $fallback): array {
  foreach ($codes as $code) {
    $safeCode = strtoupper(trim((string)$code));
    if ($safeCode === '' || !isset($rowsByCode[$safeCode]) || !is_array($rowsByCode[$safeCode])) {
      continue;
    }
    $row = (array)$rowsByCode[$safeCode];
    if (array_key_exists('meta', $row) && $row['meta'] !== null && is_numeric($row['meta'])) {
      return ['target' => (float)$row['meta'], 'source' => 'Meta configurada'];
    }
    if (array_key_exists('meta_recomendada', $row) && $row['meta_recomendada'] !== null && is_numeric($row['meta_recomendada'])) {
      return ['target' => (float)$row['meta_recomendada'], 'source' => 'Meta sugerida'];
    }
  }
  return ['target' => $fallback, 'source' => 'Propuesta politica v1'];
};
$indicadoresPolicyV1ExecutiveRows = [
  [
    'category' => 'Liquidez',
    'indicator' => 'Razon corriente',
    'codes' => ['RAZON_CORRIENTE'],
    'fallback_target' => (float)$policyTargetDefaults['RAZON_CORRIENTE'],
    'unit' => 'x',
    'direction' => 'Mayor es mejor',
    'tolerance_pct' => 5.0,
  ],
  [
    'category' => 'Endeudamiento',
    'indicator' => 'Endeudamiento total',
    'codes' => ['ENDEUDAMIENTO_TOTAL', 'INDICE_ENDEUDAMIENTO'],
    'fallback_target' => (float)$policyTargetDefaults['ENDEUDAMIENTO_TOTAL'],
    'unit' => '%',
    'direction' => 'Menor es mejor',
    'tolerance_pct' => 5.0,
  ],
  [
    'category' => 'Rentabilidad',
    'indicator' => 'Margen utilidad neta',
    'codes' => ['MARGEN_UTILIDAD_NETA'],
    'fallback_target' => (float)$policyTargetDefaults['MARGEN_UTILIDAD_NETA'],
    'unit' => '%',
    'direction' => 'Mayor es mejor',
    'tolerance_pct' => 10.0,
  ],
  [
    'category' => 'Rentabilidad',
    'indicator' => 'ROA',
    'codes' => ['ROA'],
    'fallback_target' => (float)$policyTargetDefaults['ROA'],
    'unit' => '%',
    'direction' => 'Mayor es mejor',
    'tolerance_pct' => 10.0,
  ],
  [
    'category' => 'Generacion de valor',
    'indicator' => 'ROI',
    'codes' => ['ROI', 'ROI_INV'],
    'fallback_target' => (float)$policyTargetDefaults['ROI'],
    'unit' => '%',
    'direction' => 'Mayor es mejor',
    'tolerance_pct' => 10.0,
  ],
  [
    'category' => 'Generacion de valor',
    'indicator' => 'ROIC',
    'codes' => ['ROIC', 'RETORNO_CAPITAL_INVERTIDO'],
    'fallback_target' => (float)$policyTargetDefaults['ROIC'],
    'unit' => '%',
    'direction' => 'Mayor es mejor',
    'tolerance_pct' => 8.0,
  ],
  [
    'category' => 'Generacion de valor',
    'indicator' => 'ROE',
    'codes' => ['ROE', 'RETORNO_PATRIMONIO'],
    'fallback_target' => (float)$policyTargetDefaults['ROE'],
    'unit' => '%',
    'direction' => 'Mayor es mejor',
    'tolerance_pct' => 10.0,
  ],
  [
    'category' => 'Generacion de valor',
    'indicator' => 'ROCE',
    'codes' => ['ROCE'],
    'fallback_target' => (float)$policyTargetDefaults['ROCE'],
    'unit' => '%',
    'direction' => 'Mayor es mejor',
    'tolerance_pct' => 8.0,
  ],
  [
    'category' => 'Generacion de valor',
    'indicator' => 'NOPAT',
    'codes' => ['NOPAT', 'C_NOPAT'],
    'fallback_target' => (float)$policyTargetDefaults['NOPAT'],
    'unit' => 'COP',
    'direction' => 'Mayor es mejor (meta minima > 0)',
    'tolerance_pct' => 0.0,
  ],
  [
    'category' => 'Eficiencia cartera',
    'indicator' => 'Dias de cartera',
    'codes' => ['DIAS_CARTERA'],
    'fallback_target' => (float)$policyTargetDefaults['DIAS_CARTERA'],
    'unit' => 'dias',
    'direction' => 'Menor es mejor',
    'tolerance_pct' => 5.0,
  ],
  [
    'category' => 'Eficiencia cartera',
    'indicator' => 'Efectividad de recaudo',
    'codes' => ['EFECTIVIDAD_RECAUDO_PCT'],
    'fallback_target' => (float)$policyTargetDefaults['EFECTIVIDAD_RECAUDO_PCT'],
    'unit' => '%',
    'direction' => 'Mayor es mejor',
    'tolerance_pct' => 3.0,
  ],
  [
    'category' => 'Eficiencia cartera',
    'indicator' => 'Saldo cartera / facturacion',
    'codes' => ['SALDO_CARTERA_SOBRE_FACTURACION_PCT'],
    'fallback_target' => (float)$policyTargetDefaults['SALDO_CARTERA_SOBRE_FACTURACION_PCT'],
    'unit' => '%',
    'direction' => 'Menor es mejor',
    'tolerance_pct' => 5.0,
  ],
];
foreach ($indicadoresPolicyV1ExecutiveRows as &$policyRow) {
  if (!is_array($policyRow)) {
    continue;
  }
  $codes = isset($policyRow['codes']) && is_array($policyRow['codes']) ? (array)$policyRow['codes'] : [];
  $fallbackTarget = isset($policyRow['fallback_target']) && is_numeric($policyRow['fallback_target']) ? (float)$policyRow['fallback_target'] : null;
  $resolvedTarget = $resolvePolicyTargetByCodes($indicadoresRowsByCode, $codes, $fallbackTarget);
  $policyRow['target_value'] = isset($resolvedTarget['target']) && is_numeric($resolvedTarget['target']) ? (float)$resolvedTarget['target'] : null;
  $policyRow['target_source'] = trim((string)($resolvedTarget['source'] ?? 'Propuesta politica v1'));
}
unset($policyRow);
$findSourceByCodes = static function (array $sources, array $codes): ?array {
  $wanted = [];
  foreach ($codes as $code) {
    $safe = strtoupper(trim((string)$code));
    if ($safe !== '') {
      $wanted[$safe] = true;
    }
  }
  foreach ($sources as $source) {
    if (!is_array($source)) {
      continue;
    }
    $srcCode = strtoupper(trim((string)($source['code'] ?? $source['codigo'] ?? '')));
    if ($srcCode !== '' && isset($wanted[$srcCode])) {
      return $source;
    }
  }
  return null;
};
$indicadoresCarteraSource = [];
$indicadoresIngOpSource = [];
$indicadoresCarteraBaseActual = 0.0;
$indicadoresIngOpBaseActual = 0.0;
$indicadoresDiasFormulaBase = $resolveIndicadorFormula('DIAS_CARTERA', $indicadoresRowsByCode);
$indicadoresDiasDiag = null;
foreach ($indicadoresDiagnostics as $diagRow) {
  $diagCode = strtoupper(trim((string)($diagRow['codigo'] ?? '')));
  if ($diagCode === 'DIAS_CARTERA') {
    $indicadoresDiasDiag = is_array($diagRow) ? $diagRow : null;
    break;
  }
}
$indicadoresMonthlyByCodeCurrent = isset($indicadoresReport['monthly_by_code']) && is_array($indicadoresReport['monthly_by_code'])
  ? (array)$indicadoresReport['monthly_by_code']
  : [];
$indicadoresMonthlyByCodeCompare = isset($indicadoresCompareReport['monthly_by_code']) && is_array($indicadoresCompareReport['monthly_by_code'])
  ? (array)$indicadoresCompareReport['monthly_by_code']
  : [];
$indicadoresChartCatalog = [];
foreach ($indicadoresGroupedRows as $groupCategory => $groupRows) {
  if (!is_array($groupRows)) {
    continue;
  }
  foreach ($groupRows as $groupRow) {
    if (!is_array($groupRow)) {
      continue;
    }
    $indicatorCode = strtoupper(trim((string)($groupRow['codigo'] ?? '')));
    if ($indicatorCode === '' || isset($indicadoresChartCatalog[$indicatorCode])) {
      continue;
    }
    $indicatorLabel = trim((string)($groupRow['nombre'] ?? $indicatorCode));
    $indicatorUnit = trim((string)($groupRow['unidad'] ?? ''));
    $indicatorCategory = trim((string)($groupRow['categoria'] ?? $groupCategory));
    $currentAnnual = null;
    if (array_key_exists('_result_value', $groupRow) && $groupRow['_result_value'] !== null && is_numeric((string)$groupRow['_result_value'])) {
      $currentAnnual = (float)$groupRow['_result_value'];
    } elseif (array_key_exists('anual', $groupRow) && $groupRow['anual'] !== null && is_numeric((string)$groupRow['anual'])) {
      $currentAnnual = (float)$groupRow['anual'];
    }
    $compareAnnual = null;
    if (array_key_exists('_compare_value', $groupRow) && $groupRow['_compare_value'] !== null && is_numeric((string)$groupRow['_compare_value'])) {
      $compareAnnual = (float)$groupRow['_compare_value'];
    }
    if ($compareAnnual === null && isset($indicadoresCompareRowsByCode[$indicatorCode]) && is_array($indicadoresCompareRowsByCode[$indicatorCode])) {
      $compareRow = (array)$indicadoresCompareRowsByCode[$indicatorCode];
      if (array_key_exists('anual', $compareRow) && $compareRow['anual'] !== null && is_numeric((string)$compareRow['anual'])) {
        $compareAnnual = (float)$compareRow['anual'];
      }
    }
    $goalValue = null;
    if (array_key_exists('_goal_value', $groupRow) && $groupRow['_goal_value'] !== null && is_numeric((string)$groupRow['_goal_value'])) {
      $goalValue = (float)$groupRow['_goal_value'];
    } elseif (array_key_exists('meta', $groupRow) && $groupRow['meta'] !== null && is_numeric((string)$groupRow['meta'])) {
      $goalValue = (float)$groupRow['meta'];
    } elseif (array_key_exists('meta_recomendada', $groupRow) && $groupRow['meta_recomendada'] !== null && is_numeric((string)$groupRow['meta_recomendada'])) {
      $goalValue = (float)$groupRow['meta_recomendada'];
    }
    $indicadoresChartCatalog[$indicatorCode] = [
      'code' => $indicatorCode,
      'label' => $indicatorLabel,
      'unit' => $indicatorUnit,
      'category' => $indicatorCategory,
      'formula' => trim((string)($groupRow['_formula_clean'] ?? $groupRow['formula'] ?? '')),
      'current_annual' => $currentAnnual,
      'compare_annual' => $compareAnnual,
      'goal' => $goalValue,
      'monthly_adjusted' => !empty($groupRow['_monthly_adjusted']),
      'monthly_adjust_label' => trim((string)($groupRow['_monthly_adjust_label'] ?? '')),
      'monthly_adjust_detail' => trim((string)($groupRow['_monthly_adjust_detail'] ?? '')),
    ];
  }
}
$indicadoresChartMonthLimit = max(1, min(12, (int)$selectedMonth));
$indicadoresChartMonthLabels = [];
for ($month = 1; $month <= $indicadoresChartMonthLimit; $month++) {
  $indicadoresChartMonthLabels[] = (string)($monthLabels[$month] ?? ('Mes ' . $month));
}
$indicadoresChartSeriesMap = [];
$indicadoresChartAnnualMap = [];
$indicadoresChartDefaultCode = '';
$indicadoresChartMissingMonthly = [];
$indicadoresChartMonthlyCoverage = [
  'total' => 0,
  'with_monthly' => 0,
  'without_monthly' => 0,
];
$indicadoresChartConsistencyRows = [];
$indicadoresChartConsistencySummary = [
  'checked' => 0,
  'ok' => 0,
  'diff' => 0,
];
$indicadoresPolicyTargetByCode = [];
foreach ($indicadoresPolicyV1ExecutiveRows as $policyRow) {
  if (!is_array($policyRow)) {
    continue;
  }
  $targetValue = isset($policyRow['target_value']) && is_numeric((string)$policyRow['target_value'])
    ? (float)$policyRow['target_value']
    : null;
  if ($targetValue === null) {
    continue;
  }
  $codes = isset($policyRow['codes']) && is_array($policyRow['codes']) ? (array)$policyRow['codes'] : [];
  foreach ($codes as $policyCode) {
    $safePolicyCode = strtoupper(trim((string)$policyCode));
    if ($safePolicyCode !== '' && !isset($indicadoresPolicyTargetByCode[$safePolicyCode])) {
      $indicadoresPolicyTargetByCode[$safePolicyCode] = $targetValue;
    }
  }
}
$resolveIndicatorSeries = static function (array $sourceMap, string $indicatorCode): array {
  $safeCode = strtoupper(trim($indicatorCode));
  if ($safeCode === '') {
    return [];
  }
  $candidates = [$safeCode];
  if ($safeCode === 'ROE') {
    $candidates[] = 'RETORNO_PATRIMONIO';
  } elseif ($safeCode === 'RETORNO_PATRIMONIO') {
    $candidates[] = 'ROE';
  }
  foreach ($candidates as $candidate) {
    if (isset($sourceMap[$candidate]) && is_array($sourceMap[$candidate])) {
      return (array)$sourceMap[$candidate];
    }
  }
  return [];
};
foreach ($indicadoresChartCatalog as $indicatorCode => $chartMeta) {
  $indicadoresChartMonthlyCoverage['total']++;
  $seriesCurrentRaw = $resolveIndicatorSeries($indicadoresMonthlyByCodeCurrent, (string)$indicatorCode);
  $seriesCompareRaw = $resolveIndicatorSeries($indicadoresMonthlyByCodeCompare, (string)$indicatorCode);
  $seriesCurrent = [];
  $seriesCompare = [];
  $hasMonthlyData = false;
  $hasMonthlyNonZeroData = false;
  $monthlyPoints = 0;
  $currentMonthlyPoints = 0;
  $compareMonthlyPoints = 0;
  for ($month = 1; $month <= $indicadoresChartMonthLimit; $month++) {
    $monthKey = (string)$month;
    $currentValueRaw = array_key_exists($month, $seriesCurrentRaw) ? $seriesCurrentRaw[$month] : ($seriesCurrentRaw[$monthKey] ?? null);
    $compareValueRaw = array_key_exists($month, $seriesCompareRaw) ? $seriesCompareRaw[$month] : ($seriesCompareRaw[$monthKey] ?? null);
    $currentValue = ($currentValueRaw !== null && is_numeric((string)$currentValueRaw)) ? (float)$currentValueRaw : null;
    $compareValue = ($compareValueRaw !== null && is_numeric((string)$compareValueRaw)) ? (float)$compareValueRaw : null;
    if ($currentValue !== null || $compareValue !== null) {
      $hasMonthlyData = true;
      $monthlyPoints++;
    }
    if ($currentValue !== null && abs((float)$currentValue) > 0.000001) {
      $currentMonthlyPoints++;
    }
    if ($compareValue !== null && abs((float)$compareValue) > 0.000001) {
      $compareMonthlyPoints++;
    }
    if (($currentValue !== null && abs((float)$currentValue) > 0.000001) || ($compareValue !== null && abs((float)$compareValue) > 0.000001)) {
      $hasMonthlyNonZeroData = true;
    }
    $seriesCurrent[] = $currentValue;
    $seriesCompare[] = $compareValue;
  }
  $goalValue = array_key_exists('goal', $chartMeta) && $chartMeta['goal'] !== null ? (float)$chartMeta['goal'] : null;
  if ($goalValue === null && isset($indicadoresPolicyTargetByCode[$indicatorCode])) {
    $goalValue = (float)$indicadoresPolicyTargetByCode[$indicatorCode];
  }
  if (in_array($indicatorCode, ['ROE', 'RETORNO_PATRIMONIO'], true) && isset($indicadoresReport['roe_cutoff']) && $selectedMonth < 12) {
    $goalValue = null;
  }
  // No rellenar con el anual: la tendencia mensual debe reflejar solo datos mes a mes reales.
  $seriesGoal = array_fill(0, $indicadoresChartMonthLimit, $goalValue);
  $monthlyCurrentCut = null;
  $monthlyCompareCut = null;
  if ($indicadoresChartMonthLimit > 0) {
    $lastIndex = $indicadoresChartMonthLimit - 1;
    if (array_key_exists($lastIndex, $seriesCurrent) && $seriesCurrent[$lastIndex] !== null && is_numeric((string)$seriesCurrent[$lastIndex])) {
      $monthlyCurrentCut = (float)$seriesCurrent[$lastIndex];
    }
    if (array_key_exists($lastIndex, $seriesCompare) && $seriesCompare[$lastIndex] !== null && is_numeric((string)$seriesCompare[$lastIndex])) {
      $monthlyCompareCut = (float)$seriesCompare[$lastIndex];
    }
  }
  $projectionFactor = $indicadoresChartMonthLimit > 0 ? (12.0 / (float)$indicadoresChartMonthLimit) : 1.0;
  $isMonthlyAdjusted = !empty($chartMeta['monthly_adjusted']);
  $currentProjectedAnnual = null;
  if ($monthlyCurrentCut !== null && $isMonthlyAdjusted) {
    $currentProjectedAnnual = (float)$monthlyCurrentCut * $projectionFactor;
  }
  $compareProjectedAnnual = null;
  if ($monthlyCompareCut !== null && $isMonthlyAdjusted) {
    $compareProjectedAnnual = (float)$monthlyCompareCut * $projectionFactor;
  }
  $indicadoresChartSeriesMap[$indicatorCode] = [
    'label' => (string)($chartMeta['label'] ?? $indicatorCode),
    'unit' => (string)($chartMeta['unit'] ?? ''),
    'category' => (string)($chartMeta['category'] ?? 'General'),
    'formula' => (string)($chartMeta['formula'] ?? ''),
    'labels' => $indicadoresChartMonthLabels,
    'current_values' => $seriesCurrent,
    'compare_values' => $seriesCompare,
    'goal_values' => $seriesGoal,
    'current_label' => (string)$selectedYear,
    'compare_label' => (string)$selectedCompareYear,
    'goal_label' => 'Meta',
    'has_monthly' => $hasMonthlyData,
    'has_monthly_non_zero' => $hasMonthlyNonZeroData,
    'monthly_points' => $monthlyPoints,
    'monthly_points_current' => $currentMonthlyPoints,
    'monthly_points_compare' => $compareMonthlyPoints,
    'monthly_adjusted' => !empty($chartMeta['monthly_adjusted']),
    'monthly_adjust_label' => (string)($chartMeta['monthly_adjust_label'] ?? ''),
    'monthly_adjust_detail' => (string)($chartMeta['monthly_adjust_detail'] ?? ''),
  ];
  $indicadoresChartAnnualMap[$indicatorCode] = [
    'label' => (string)($chartMeta['label'] ?? $indicatorCode),
    'unit' => (string)($chartMeta['unit'] ?? ''),
    'category' => (string)($chartMeta['category'] ?? 'General'),
    'labels' => [(string)$selectedCompareYear, (string)$selectedYear],
    'values' => [
      $isMonthlyAdjusted
        ? ($compareProjectedAnnual !== null
          ? $compareProjectedAnnual
          : ($monthlyCompareCut !== null
            ? $monthlyCompareCut
            : (array_key_exists('compare_annual', $chartMeta) && $chartMeta['compare_annual'] !== null ? (float)$chartMeta['compare_annual'] : null)))
        : ($monthlyCompareCut !== null
          ? $monthlyCompareCut
          : (array_key_exists('compare_annual', $chartMeta) && $chartMeta['compare_annual'] !== null ? (float)$chartMeta['compare_annual'] : null)),
      $isMonthlyAdjusted
        ? ($currentProjectedAnnual !== null
          ? $currentProjectedAnnual
          : ($monthlyCurrentCut !== null
            ? $monthlyCurrentCut
            : (array_key_exists('current_annual', $chartMeta) && $chartMeta['current_annual'] !== null ? (float)$chartMeta['current_annual'] : null)))
        : ($monthlyCurrentCut !== null
          ? $monthlyCurrentCut
          : (array_key_exists('current_annual', $chartMeta) && $chartMeta['current_annual'] !== null ? (float)$chartMeta['current_annual'] : null)),
    ],
    'goal' => $goalValue,
    'goal_label' => 'Meta',
    'based_on_month_cut' => ($monthlyCurrentCut !== null || $monthlyCompareCut !== null),
    'is_projected_annual' => $isMonthlyAdjusted,
    'projection_factor' => $projectionFactor,
    'current_cut_value' => $monthlyCurrentCut,
    'compare_cut_value' => $monthlyCompareCut,
  ];
  $annualDisplayedCurrent = null;
  if ($monthlyCurrentCut !== null) {
    $annualDisplayedCurrent = $isMonthlyAdjusted ? ((float)$monthlyCurrentCut * $projectionFactor) : $monthlyCurrentCut;
  } elseif (array_key_exists('current_annual', $chartMeta) && $chartMeta['current_annual'] !== null && is_numeric((string)$chartMeta['current_annual'])) {
    $annualDisplayedCurrent = (float)$chartMeta['current_annual'];
  }
  if ($annualDisplayedCurrent !== null && $monthlyCurrentCut !== null) {
    $indicadoresChartConsistencySummary['checked']++;
    $annualShown = (float)$annualDisplayedCurrent;
    $consistencyReference = $monthlyCurrentCut;
    if ($isMonthlyAdjusted) {
      $consistencyReference = (float)$monthlyCurrentCut * $projectionFactor;
    }
    $diffAbs = abs($annualShown - $consistencyReference);
    $base = max(1.0, abs($annualShown), abs($consistencyReference));
    $diffPct = ($diffAbs / $base) * 100.0;
    $isOk = $diffPct <= 0.5;
    if ($isOk) {
      $indicadoresChartConsistencySummary['ok']++;
    } else {
      $indicadoresChartConsistencySummary['diff']++;
    }
    $indicadoresChartConsistencyRows[] = [
      'code' => (string)$indicatorCode,
      'label' => (string)($chartMeta['label'] ?? $indicatorCode),
      'annual_shown' => $annualShown,
      'month_cut' => $monthlyCurrentCut,
      'diff_abs' => $diffAbs,
      'diff_pct' => $diffPct,
      'ok' => $isOk,
    ];
  }
  if ($indicadoresChartDefaultCode === '' && $hasMonthlyData) {
    $indicadoresChartDefaultCode = $indicatorCode;
  }
  if ($hasMonthlyNonZeroData) {
    $indicadoresChartMonthlyCoverage['with_monthly']++;
  } else {
    $indicadoresChartMonthlyCoverage['without_monthly']++;
    $indicadoresChartMissingMonthly[] = [
      'code' => (string)$indicatorCode,
      'label' => (string)($chartMeta['label'] ?? $indicatorCode),
    ];
  }
}
if ($indicadoresChartDefaultCode === '' && $indicadoresChartCatalog !== []) {
  $indicadoresChartDefaultCode = (string)array_key_first($indicadoresChartCatalog);
}
$indicadoresViewTab = strtolower(trim((string)($_GET['indicadores_view'] ?? 'anuales')));
if (!in_array($indicadoresViewTab, ['anuales', 'graficos'], true)) {
  $indicadoresViewTab = 'anuales';
}
$navModeRaw = strtolower(trim((string)($_GET['nav'] ?? '')));
$isFinancialAnalysisNav = in_array($navModeRaw, ['analisis', 'analisis_financiero'], true);

$moduleLabels = [
  'balance' => 'Estado de situacion financiera',
  'resultado' => 'Estado de resultados',
  'patrimonio' => 'Estado de cambios en el patrimonio',
  'flujo_caja' => 'Estado de flujo de caja',
  'notas' => 'Notas a los estados financieros',
  'indicadores' => 'Analisis de indicadores',
  'dividendos' => 'Distribución de utilidades',
];
if ($isFinancialAnalysisNav) {
  $moduleLabels = [
    'balance' => 'Analisis horizontal (ESF)',
    'resultado' => 'Analisis vertical (PYG)',
    'patrimonio' => 'Estructura de capital y patrimonio',
    'flujo_caja' => 'Analisis de flujo de caja',
    'notas' => 'Soporte de notas financieras',
    'indicadores' => 'Indicadores financieros',
    'dividendos' => 'Distribución de utilidades',
  ];
}
$moduleAcademicGuide = [
  'balance' => [
    'title' => 'Contexto academico: Balance',
    'text' => 'Mide la posicion financiera en una fecha de corte. La lectura clave es estructura de activos, nivel de pasivos y respaldo patrimonial.',
    'points' => [
      'Regla de control: Activo = Pasivo + Patrimonio.',
      'Un crecimiento sano combina liquidez, rentabilidad y solvencia.',
    ],
  ],
  'resultado' => [
    'title' => 'Contexto academico: Estado de resultados',
    'text' => 'Explica como se forma la utilidad del periodo: operacion, partidas no operacionales e impuesto.',
    'points' => [
      'Formula central: Utilidad operativa + ingresos no operacionales - gastos no operacionales - impuesto.',
      'La comparacion anual permite identificar tendencias reales de rentabilidad.',
    ],
  ],
  'patrimonio' => [
    'title' => 'Contexto academico: Cambios en patrimonio',
    'text' => 'Compara los saldos patrimoniales entre apertura y cierre. Los soportes contables permiten explicar los movimientos.',
    'points' => [
      'Saldo inicial + aumentos netos - disminuciones netas = saldo final. Esta identidad no sustituye la conciliacion con balance y resultados.',
      'Permite identificar cambios en los componentes del patrimonio y contrastarlos con los soportes contables.',
    ],
  ],
  'flujo_caja' => [
    'title' => 'Contexto academico: Flujo de caja (dos metodos)',
    'text' => 'Se presenta por metodo directo e indirecto para entender origen y uso del efectivo en operacion, inversion y financiacion.',
    'points' => [
      'Regla de oro: Variacion de efectivo = Operacion + Inversion + Financiacion.',
      'Si no concilia, revisar capital de trabajo, clasificacion de deuda y partidas no caja.',
    ],
  ],
  'notas' => [
    'title' => 'Contexto academico: Notas',
    'text' => 'Las notas interpretan las cifras y documentan criterios, riesgos y soportes tecnicos del periodo.',
    'points' => [
      'Buena practica: cada nota debe conectar cifra, explicacion y soporte.',
      'La comparabilidad anual mejora la lectura de cambios relevantes.',
    ],
  ],
  'indicadores' => [
    'title' => 'Contexto academico: Indicadores',
    'text' => 'Transforman datos contables en senales de gestion: liquidez, rentabilidad, endeudamiento y eficiencia.',
    'points' => [
      'Los indicadores deben leerse en tendencia y contra meta.',
      'Una cifra aislada no sustituye el analisis del contexto.',
    ],
  ],
];
$activeModuleLabel = (string)($moduleLabels[$selectedModule] ?? 'Estados financieros');
$activeModuleGuide = (array)($moduleAcademicGuide[$selectedModule] ?? []);

if ($isFinancialAnalysisNav) {
  $title = $activeModuleLabel;
}

$selectedMonthInt = max(1, min(12, (int)$selectedMonth));
$reportCutDate = '';
$reportCompareCutDate = '';
if ((int)$selectedYear > 0) {
  $tsCurrent = strtotime(sprintf('%04d-%02d-01', (int)$selectedYear, $selectedMonthInt));
  if ($tsCurrent !== false) {
    $reportCutDate = date('d/m/Y', (int)strtotime(date('Y-m-t', $tsCurrent)));
  }
}
if ((int)$selectedCompareYear > 0) {
  $tsCompare = strtotime(sprintf('%04d-%02d-01', (int)$selectedCompareYear, $selectedMonthInt));
  if ($tsCompare !== false) {
    $reportCompareCutDate = date('d/m/Y', (int)strtotime(date('Y-m-t', $tsCompare)));
  }
}
$selectedMonthLabel = (string)($monthLabels[$selectedMonthInt] ?? (string)$selectedMonthInt);
if ($selectedModule === 'balance') {
  $currentMonthForPrint = max(1, min(12, $balanceSourceMonthYear));
  $previousMonthForPrint = max(1, min(12, $balanceSourceMonthCompareYear));
  $reportCutDate = date('t/m/Y', strtotime(sprintf('%04d-%02d-01', $selectedYear, $currentMonthForPrint)));
  $reportCompareCutDate = date('t/m/Y', strtotime(sprintf('%04d-%02d-01', $selectedCompareYear, $previousMonthForPrint)));
  $printPeriodNarrative = 'Comparativo de cortes: ' . ($monthLabels[$currentMonthForPrint] ?? '') . ' ' . $selectedYear
    . ' vs ' . ($monthLabels[$previousMonthForPrint] ?? '') . ' ' . $selectedCompareYear . '.';
} elseif ($selectedModule === 'notas') {
  $printPeriodNarrative = ($selectedQuarter === 4 ? 'Cierre anual' : 'Informe trimestral de seguimiento') . ': T' . $selectedQuarter . ' ' . $selectedYear
    . '. Acumulado Ene–' . $selectedMonthLabel . ' ' . $selectedYear . ' frente a Ene–' . $selectedMonthLabel . ' ' . $selectedCompareYear . '.';
} else {
  $printPeriodNarrative = 'Comparativo mensual: ' . $selectedMonthLabel . ' ' . $selectedYear
    . ' vs ' . $selectedMonthLabel . ' ' . $selectedCompareYear . '.';
}
if ($reportCutDate !== '' && $reportCompareCutDate !== '') {
  $printPeriodNarrative .= ' Corte fiscal: ' . $reportCutDate . ' vs ' . $reportCompareCutDate . '.';
} elseif ($reportCutDate !== '') {
  $printPeriodNarrative .= ' Corte fiscal: ' . $reportCutDate . '.';
}
$formatMoney = static fn($value): string => number_format((float)($value ?? 0.0), 2, ',', '.');
$formatPatrimonioMoney = static fn($value): string => $value === null ? 'Sin datos' : number_format((float)$value, 2, ',', '.');
$formatDateTime = static function ($value): string {
  $raw = trim((string)$value);
  if ($raw === '') {
    return '--';
  }
  $ts = strtotime($raw);
  if ($ts === false) {
    return $raw;
  }
  return date('d/m/Y H:i', $ts);
};
$helpIcon = static function ($tooltipText): string {
  $safe = htmlspecialchars(trim((string)$tooltipText), ENT_QUOTES, 'UTF-8');
  if ($safe === '') {
    return '';
  }
  return '<span class="ms-1 d-inline-flex align-items-center justify-content-center rounded-circle border border-primary bg-primary text-white fw-bold shadow-sm align-middle" '
    . 'style="width:20px;height:20px;font-size:12px;line-height:1;cursor:help;" '
    . 'data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="' . $safe . '" '
    . 'title="' . $safe . '" aria-label="Ayuda explicativa" tabindex="0">?</span>';
};
$flowCardHelp = [
  'efectivo_inicial' => 'Origen: ESF (clase 11) del anio comparar ' . (int)$selectedCompareYear . '. Formula: SUM(cuentas prefijo 11) al corte del periodo.',
  'efectivo_final' => 'Origen: ESF (clase 11) del anio actual ' . (int)$selectedYear . '. Formula: SUM(cuentas prefijo 11) al corte del periodo.',
  'variacion_real_efectivo' => 'Origen: ESF clase 11. Formula: Efectivo final - Efectivo inicial.',
  'estado_conciliacion' => 'Origen: control automatico de conciliacion. Regla: CUADRADO si la diferencia es <= 0,01; PARCIAL si es <= 10% de la variacion real; REVISAR si supera 10%.',
  'flujo_operacion_directo' => 'Origen: EPYG + variaciones de capital de trabajo del ESF. Formula: Cobros - Pagos operativos - Pagos de impuesto.',
  'flujo_operacion_indirecto' => 'Origen: EPYG + ESF. Formula: Utilidad neta del periodo + Depreciacion/Amortizacion del periodo - Variacion CxC - Variacion inventarios + Variacion CxP.',
  'flujo_inversion' => 'Origen: ESF. Estimacion = -(variacion de activos 15-19 - variacion de depreciacion acumulada 1592). Requiere verificar pagos, ventas y otros movimientos sin efectivo.',
  'flujo_financiacion' => 'Origen: ESF (deuda 21, capital 31/32 y dividendos 35). Formula: Variacion deuda + Variacion aportes - Dividendos. Nota: las clases 25 y 28 se tratan en CxP operativa.',
  'utilidad_neta_usada' => $flujoCompareMode === 'cierre_dic'
    ? 'Origen: EPYG acumulado al cierre. Formula: codigo UTIL_NETA (acumulado).'
    : 'Origen: EPYG del periodo mensual. Formula: codigo UTIL_NETA (valor del mes).',
  'impuesto_usado' => $flujoCompareMode === 'cierre_dic'
    ? 'Origen: EPYG acumulado al cierre. Formula: codigo IMP_GANAN (acumulado).'
    : 'Origen: EPYG del periodo mensual. Formula: codigo IMP_GANAN (valor del mes).',
  'conciliacion_directa' => 'Origen: control de conciliacion del metodo directo. Formula: Variacion real de efectivo - Flujo neto del periodo (directo).',
  'conciliacion_indirecta' => 'Origen: control de conciliacion del metodo indirecto. Formula: Variacion real de efectivo - Flujo neto del periodo (indirecto).',
  'brecha_metodo_operativo' => 'Origen: comparacion entre metodos. Formula: Flujo operacion directo - Flujo operacion indirecto.',
  'cobertura_inversion' => 'Origen: operacion indirecta, financiacion e inversion. Formula: (Flujo operacion indirecto + Flujo financiacion) / ABS(Flujo inversion).',
  'caja_libre_post_inversion' => 'Origen: flujo operativo indirecto e inversion. Formula: Flujo operacion indirecto + Flujo inversion.',
  'necesidad_financiamiento' => 'Origen: caja libre post inversion. Formula: MAX(0, -Caja libre post inversion).',
];

$balanceAccountRows = (array)($balanceReport['account_rows'] ?? []);
$sumBalanceByPrefixes = static function (array $rows, array $prefixes, string $field): float {
  $total = 0.0;
  $prefixMap = [];
  foreach ($prefixes as $prefix) {
    $clean = preg_replace('/\D+/', '', (string)$prefix) ?? '';
    if ($clean !== '') {
      $prefixMap[$clean] = true;
    }
  }
  foreach ($rows as $row) {
    $code = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? '')) ?? '';
    if ($code === '') {
      continue;
    }
    $major2 = substr($code, 0, 2);
    if (!isset($prefixMap[$major2])) {
      continue;
    }
    $total += (float)($row[$field] ?? 0.0);
  }
  return $total;
};
$notesBalanceReport = (array)(($notesValidationContext ?? [])['balance'] ?? []);
$notesBalanceAccountRows = (array)($notesBalanceReport['account_rows'] ?? []);
if ($notesBalanceAccountRows === []) {
  $notesBalanceAccountRows = $balanceAccountRows;
}
$buildAutoNoteAccountTable = static function (array $rows, array $prefixes): array {
  $prefixMap = [];
  foreach ($prefixes as $prefix) {
    $cleanPrefix = preg_replace('/\D+/', '', (string)$prefix) ?? '';
    if ($cleanPrefix !== '') {
      $prefixMap[$cleanPrefix] = true;
    }
  }
  if ($prefixMap === []) {
    return ['rows' => [], 'total_actual' => 0.0, 'total_compare' => 0.0, 'total_var_abs' => 0.0, 'total_var_pct' => null];
  }

  $grouped = [];
  foreach ($rows as $row) {
    if (!is_array($row)) {
      continue;
    }
    $code = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? ($row['codigo'] ?? ''))) ?? '';
    if ($code === '') {
      continue;
    }
    $matchesPrefix = false;
    foreach ($prefixMap as $prefix => $_flag) {
      if (str_starts_with($code, (string)$prefix)) {
        $matchesPrefix = true;
        break;
      }
    }
    if (!$matchesPrefix) {
      continue;
    }
    $actual = (float)($row['total_year'] ?? 0.0);
    $comparar = (float)($row['total_compare_year'] ?? 0.0);
    if (abs($actual) <= 0.009 && abs($comparar) <= 0.009) {
      continue;
    }
    $name = trim((string)($row['nombre'] ?? ('Cuenta ' . $code)));
    $key = $code . '|' . strtoupper($name);
    if (!isset($grouped[$key])) {
      $grouped[$key] = [
        'codigo' => $code,
        'nombre' => $name !== '' ? $name : ('Cuenta ' . $code),
        'actual' => 0.0,
        'comparar' => 0.0,
      ];
    }
    $grouped[$key]['actual'] += $actual;
    $grouped[$key]['comparar'] += $comparar;
  }

  if ($grouped === []) {
    return ['rows' => [], 'total_actual' => 0.0, 'total_compare' => 0.0, 'total_var_abs' => 0.0, 'total_var_pct' => null];
  }

  $rowsOut = array_values($grouped);
  usort($rowsOut, static function (array $a, array $b): int {
    return strcmp((string)($a['codigo'] ?? ''), (string)($b['codigo'] ?? ''));
  });

  $totalActual = 0.0;
  $totalCompare = 0.0;
  foreach ($rowsOut as &$entry) {
    $entryActual = (float)($entry['actual'] ?? 0.0);
    $entryCompare = (float)($entry['comparar'] ?? 0.0);
    $entryVarAbs = $entryActual - $entryCompare;
    $entryVarPct = abs($entryCompare) > 0.000001 ? (($entryVarAbs / abs($entryCompare)) * 100.0) : null;
    $entry['var_abs'] = $entryVarAbs;
    $entry['var_pct'] = $entryVarPct;
    $totalActual += $entryActual;
    $totalCompare += $entryCompare;
  }
  unset($entry);

  $totalVarAbs = $totalActual - $totalCompare;
  $totalVarPct = abs($totalCompare) > 0.000001 ? (($totalVarAbs / abs($totalCompare)) * 100.0) : null;

  return [
    'rows' => $rowsOut,
    'total_actual' => $totalActual,
    'total_compare' => $totalCompare,
    'total_var_abs' => $totalVarAbs,
    'total_var_pct' => $totalVarPct,
  ];
};
$noteAutoTableDefinitions = [
  8 => ['prefixes' => ['11']],
  9 => ['prefixes' => ['13', '14']],
  10 => ['prefixes' => ['15']],
  11 => ['prefixes' => ['21', '22', '23']],
  12 => ['prefixes' => ['26', '27', '28', '29']],
  13 => ['prefixes' => ['24']],
  14 => ['prefixes' => ['25']],
  15 => ['prefixes' => ['31', '32', '33', '34', '35', '36', '37', '38', '39']],
];
$noteAutoTablesByNumber = [];
foreach ($noteAutoTableDefinitions as $noteNumber => $definition) {
  $prefixes = (array)($definition['prefixes'] ?? []);
  $tableData = $buildAutoNoteAccountTable($notesBalanceAccountRows, $prefixes);
  if ((array)($tableData['rows'] ?? []) !== []) {
    $noteAutoTablesByNumber[(int)$noteNumber] = $tableData;
  }
}

$esfMetricsService = new \App\Services\BalanceChartService();
$buildEsfSnapshot = static function (array $rows, string $field) use ($esfMetricsService): array {
  $values = [];$classes=[];
  foreach ($rows as $row) {
    $presenceKey = $field === 'total_year' ? 'present_year' : 'present_compare_year';
    if (array_key_exists($presenceKey, $row) && !$row[$presenceKey]) {
      continue;
    }
    $values[(string)$row['cuenta_aux']] = (float)($row[$field] ?? 0.0);
    if(isset($row['balance_class']))$classes[(string)$row['cuenta_aux']]=$row['balance_class'];
  }
  $metrics = $esfMetricsService->metrics($values,$classes);
  return $metrics + [
    'total_activo' => $metrics['activo_total'],
    'total_pasivo' => $metrics['pasivo_total'],
    'total_pasivo_patrimonio' => round($metrics['pasivo_total'] + $metrics['patrimonio'], 2),
  ];
};
$esfActual = $buildEsfSnapshot($balanceAccountRows, 'total_year');
$esfComparar = $buildEsfSnapshot($balanceAccountRows, 'total_compare_year');
$esfResidualActual = round($esfActual['total_activo'] - $esfActual['total_pasivo_patrimonio'], 2);
$esfResidualComparar = round($esfComparar['total_activo'] - $esfComparar['total_pasivo_patrimonio'], 2);

$esfRows = [
  ['label' => 'Total Activo Corriente', 'key' => 'activo_corriente'],
  ['label' => 'Total Activo no Corriente', 'key' => 'activo_no_corriente'],
  ['label' => 'Total Pasivo Corriente', 'key' => 'pasivo_corriente'],
  ['label' => 'Total Pasivo no Corriente', 'key' => 'pasivo_no_corriente'],
  ['label' => 'Total Patrimonio Neto', 'key' => 'patrimonio'],
  ['label' => 'Total Pasivo y Patrimonio Neto', 'key' => 'total_pasivo_patrimonio'],
];
$esfNoteRefByKey = [
  'activo_corriente' => '#8, #9',
  'activo_no_corriente' => '#10',
  'pasivo_corriente' => '#11, #12, #13, #14',
  'pasivo_no_corriente' => '#11, #12, #13, #14',
  'patrimonio' => '#15',
  'total_pasivo_patrimonio' => '#15',
  'total_activo' => '#8 a #15',
];
$resolveEsfNoteRef = static function ($key) use ($esfNoteRefByKey): string {
  $safeKey = trim((string)$key);
  return trim((string)($esfNoteRefByKey[$safeKey] ?? ''));
};
$esfNoteRefByMajor2 = [
  '11' => '#8',
  '12' => '#8',
  '13' => '#9',
  '14' => '#9',
  '15' => '#10',
  '16' => '#10',
  '17' => '#10',
  '18' => '#10',
  '19' => '#10',
  '21' => '#11',
  '22' => '#11',
  '23' => '#11',
  '24' => '#13',
  '25' => '#14',
  '26' => '#12',
  '27' => '#12',
  '28' => '#12',
  '29' => '#12',
  '31' => '#15',
  '32' => '#15',
  '33' => '#15',
  '34' => '#15',
  '35' => '#15',
  '36' => '#15',
  '37' => '#15',
  '38' => '#15',
  '39' => '#15',
];
$resolveEsfMajorNoteRef = static function ($majorCode) use ($esfNoteRefByMajor2): string {
  $clean = preg_replace('/\D+/', '', (string)$majorCode) ?? '';
  $major2 = substr($clean, 0, 2);
  return trim((string)($esfNoteRefByMajor2[$major2] ?? ''));
};

$balanceMajorRowsNormalized = [];
foreach ($balanceMajorRows as $majorRow) {
  if (!is_array($majorRow)) {
    continue;
  }
  $majorCode = substr((preg_replace('/\D+/', '', (string)($majorRow['cuenta_mayor'] ?? '')) ?? ''), 0, 4);
  if ($majorCode === '') {
    continue;
  }
  $majorName = trim((string)($majorRow['nombre'] ?? ''));
  if ($majorName === '') {
    $majorName = 'Cuenta mayor ' . $majorCode;
  }
  if (!isset($balanceMajorRowsNormalized[$majorCode])) {
    $balanceMajorRowsNormalized[$majorCode] = [
      'cuenta_mayor' => $majorCode,
      'nombre' => $majorName,
      'total_year' => 0.0,
      'total_compare_year' => 0.0,
    ];
  }
  $balanceMajorRowsNormalized[$majorCode]['total_year'] += (float)($majorRow['total_year'] ?? 0.0);
  $balanceMajorRowsNormalized[$majorCode]['total_compare_year'] += (float)($majorRow['total_compare_year'] ?? 0.0);
}

$collectEsfMajorDetail = static function (array $majorRowsByCode, array $prefixes): array {
  $rows = [];
  foreach ($majorRowsByCode as $majorCode => $row) {
    $matches = false;
    foreach ($prefixes as $prefix) {
      $cleanPrefix = preg_replace('/\D+/', '', (string)$prefix) ?? '';
      if ($cleanPrefix !== '' && str_starts_with((string)$majorCode, $cleanPrefix)) {
        $matches = true;
        break;
      }
    }
    if (!$matches) {
      continue;
    }
    $actual = (float)($row['total_year'] ?? 0.0);
    $compare = (float)($row['total_compare_year'] ?? 0.0);
    if (abs($actual) <= 0.009 && abs($compare) <= 0.009) {
      continue;
    }
    $rows[] = [
      'codigo' => (string)$majorCode,
      'nombre' => trim((string)($row['nombre'] ?? ('Cuenta mayor ' . $majorCode))),
      'actual' => $actual,
      'compare' => $compare,
    ];
  }
  usort($rows, static function (array $a, array $b): int {
    return strcmp((string)($a['codigo'] ?? ''), (string)($b['codigo'] ?? ''));
  });
  return $rows;
};

$esfActual['total_pasivo'] = $esfActual['pasivo_corriente'] + $esfActual['pasivo_no_corriente'];
$esfComparar['total_pasivo'] = $esfComparar['pasivo_corriente'] + $esfComparar['pasivo_no_corriente'];
$balanceTotalActivoActual = (float)($esfActual['total_activo'] ?? 0.0);
$balanceTotalActivoComparar = (float)($esfComparar['total_activo'] ?? 0.0);
$balanceTotalActivoVariacion = $balanceTotalActivoActual - $balanceTotalActivoComparar;
$balanceSummary['total_year'] = $balanceTotalActivoActual;
$balanceSummary['total_compare_year'] = $balanceTotalActivoComparar;
$balanceSummary['variacion_absoluta'] = $balanceTotalActivoVariacion;
$balanceSummary['variacion_relativa_pct'] = abs($balanceTotalActivoComparar) > 0.000001
  ? ($balanceTotalActivoVariacion / abs($balanceTotalActivoComparar)) * 100.0
  : null;

$esfBankRows = [];
$addEsfRow = static function (array &$rows, array $row): void {
  $rows[] = $row;
};

$esfSections = [
  [
    'section' => 'ACTIVOS',
    'blocks' => [
      ['label' => 'Corrientes', 'prefixes' => ['11', '12', '13', '14'], 'total_key' => 'activo_corriente', 'total_label' => 'Total Activo Corriente', 'total_note' => '#8, #9'],
      ['label' => 'No corrientes', 'prefixes' => ['15', '16', '17', '18', '19'], 'total_key' => 'activo_no_corriente', 'total_label' => 'Total Activo No Corriente', 'total_note' => '#10'],
    ],
    'section_total' => ['key' => 'total_activo', 'label' => 'TOTAL ACTIVO', 'note' => '#8 a #15'],
  ],
  [
    'section' => 'PASIVOS',
    'blocks' => [
      ['label' => 'Corrientes', 'prefixes' => ['21', '22', '23', '24', '25', '28'], 'total_key' => 'pasivo_corriente', 'total_label' => 'Total Pasivo Corriente', 'total_note' => '#11, #13'],
      ['label' => 'No corrientes', 'prefixes' => ['26', '27', '29'], 'total_key' => 'pasivo_no_corriente', 'total_label' => 'Total Pasivo No Corriente', 'total_note' => '#12, #14'],
    ],
    'section_total' => ['key' => 'total_pasivo', 'label' => 'TOTAL PASIVO', 'note' => '#11 a #14'],
  ],
  [
    'section' => 'PATRIMONIO',
    'blocks' => [
      ['label' => 'Patrimonio', 'prefixes' => ['31', '32', '33', '34', '35', '36', '37', '38', '39'], 'total_key' => 'patrimonio', 'total_label' => 'Total Patrimonio', 'total_note' => '#15'],
    ],
    'section_total' => ['key' => 'total_pasivo_patrimonio', 'label' => 'TOTAL PASIVO Y PATRIMONIO', 'note' => '#15'],
  ],
];

foreach ($esfSections as $section) {
  $addEsfRow($esfBankRows, ['type' => 'section', 'label' => (string)($section['section'] ?? '')]);
  foreach ((array)($section['blocks'] ?? []) as $block) {
    $totalKey = (string)($block['total_key'] ?? '');
    $blockActual = (float)($esfActual[$totalKey] ?? 0.0);
    $blockCompare = (float)($esfComparar[$totalKey] ?? 0.0);
    if (abs($blockActual) <= 0.009 && abs($blockCompare) <= 0.009) {
      continue;
    }
    $addEsfRow($esfBankRows, ['type' => 'subsection', 'label' => (string)($block['label'] ?? '')]);
    foreach ($collectEsfMajorDetail($balanceMajorRowsNormalized, (array)($block['prefixes'] ?? [])) as $detail) {
      $addEsfRow($esfBankRows, [
        'type' => 'detail',
        'label' => (string)($detail['nombre'] ?? ''),
        'key' => 'major_' . (string)($detail['codigo'] ?? ''),
        'actual' => (float)($detail['actual'] ?? 0.0),
        'compare' => (float)($detail['compare'] ?? 0.0),
        'note' => $resolveEsfMajorNoteRef((string)($detail['codigo'] ?? '')),
      ]);
    }
    $addEsfRow($esfBankRows, [
      'type' => 'total',
      'label' => (string)($block['total_label'] ?? 'Total'),
      'key' => $totalKey,
      'note' => (string)($block['total_note'] ?? ''),
    ]);
  }
  $sectionTotal = (array)($section['section_total'] ?? []);
  if ($sectionTotal !== []) {
    $addEsfRow($esfBankRows, [
      'type' => 'grand_total',
      'label' => (string)($sectionTotal['label'] ?? 'TOTAL'),
      'key' => (string)($sectionTotal['key'] ?? ''),
      'note' => (string)($sectionTotal['note'] ?? ''),
    ]);
  }
}

$esfIndicatorSources = [
  ['codigo' => 'C_ACTIVOS_TOTALES', 'nombre' => 'Activos totales', 'actual' => (float)($esfActual['total_activo'] ?? 0.0), 'comparar' => (float)($esfComparar['total_activo'] ?? 0.0), 'origen' => 'ESF: Total Activo (prefijos 11 a 19)'],
  ['codigo' => 'C_ACTIVO_CORRIENTE', 'nombre' => 'Activo corriente', 'actual' => (float)($esfActual['activo_corriente'] ?? 0.0), 'comparar' => (float)($esfComparar['activo_corriente'] ?? 0.0), 'origen' => 'Matriz: AC; regla por código si no hay clasificación válida'],
  ['codigo' => 'C_ACTIVO_NO_CORRIENTE', 'nombre' => 'Activo no corriente', 'actual' => (float)($esfActual['activo_no_corriente'] ?? 0.0), 'comparar' => (float)($esfComparar['activo_no_corriente'] ?? 0.0), 'origen' => 'Matriz: ANC; regla por código si no hay clasificación válida'],
  ['codigo' => 'C_PASIVOS_TOTALES', 'nombre' => 'Pasivos totales', 'actual' => (float)($esfActual['total_pasivo'] ?? 0.0), 'comparar' => (float)($esfComparar['total_pasivo'] ?? 0.0), 'origen' => 'ESF: pasivo corriente + pasivo no corriente'],
  ['codigo' => 'C_PASIVO_CORRIENTE', 'nombre' => 'Pasivo corriente', 'actual' => (float)($esfActual['pasivo_corriente'] ?? 0.0), 'comparar' => (float)($esfComparar['pasivo_corriente'] ?? 0.0), 'origen' => 'Matriz: PC; regla por código si no hay clasificación válida'],
  ['codigo' => 'C_PASIVO_NO_CORRIENTE', 'nombre' => 'Pasivo no corriente', 'actual' => (float)(($esfActual['total_pasivo'] ?? 0.0) - ($esfActual['pasivo_corriente'] ?? 0.0)), 'comparar' => (float)(($esfComparar['total_pasivo'] ?? 0.0) - ($esfComparar['pasivo_corriente'] ?? 0.0)), 'origen' => 'Formula indicadores: pasivo total - pasivo corriente'],
  ['codigo' => 'C_PATRIMONIO_TOTAL', 'nombre' => 'Patrimonio total', 'actual' => (float)($esfActual['patrimonio'] ?? 0.0), 'comparar' => (float)($esfComparar['patrimonio'] ?? 0.0), 'origen' => 'ESF: prefijos 31 a 39'],
  ['codigo' => 'C_PASIVO_PATRIMONIO', 'nombre' => 'Pasivo + patrimonio', 'actual' => (float)($esfActual['total_pasivo_patrimonio'] ?? 0.0), 'comparar' => (float)($esfComparar['total_pasivo_patrimonio'] ?? 0.0), 'origen' => 'Formula indicadores: pasivo total + patrimonio'],
  ['codigo' => 'C_CARTERA_CLIENTES', 'nombre' => 'Cartera clientes', 'actual' => (float)($sumBalanceByPrefixes($balanceAccountRows, ['13'], 'total_year') ?? 0.0), 'comparar' => (float)($sumBalanceByPrefixes($balanceAccountRows, ['13'], 'total_compare_year') ?? 0.0), 'origen' => 'Indicadores: prefijo 13'],
  ['codigo' => 'C_INVENTARIOS', 'nombre' => 'Inventarios', 'actual' => (float)($sumBalanceByPrefixes($balanceAccountRows, ['14'], 'total_year') ?? 0.0), 'comparar' => (float)($sumBalanceByPrefixes($balanceAccountRows, ['14'], 'total_compare_year') ?? 0.0), 'origen' => 'Indicadores: prefijo 14'],
  ['codigo' => 'C_CUENTAS_POR_PAGAR', 'nombre' => 'Cuentas por pagar', 'actual' => (float)($sumBalanceByPrefixes($balanceAccountRows, ['22'], 'total_year') ?? 0.0), 'comparar' => (float)($sumBalanceByPrefixes($balanceAccountRows, ['22'], 'total_compare_year') ?? 0.0), 'origen' => 'Indicadores: prefijo 22'],
  ['codigo' => 'C_CAPITAL_TRABAJO', 'nombre' => 'Capital de trabajo', 'actual' => (float)(($esfActual['activo_corriente'] ?? 0.0) - ($esfActual['pasivo_corriente'] ?? 0.0)), 'comparar' => (float)(($esfComparar['activo_corriente'] ?? 0.0) - ($esfComparar['pasivo_corriente'] ?? 0.0)), 'origen' => 'Formula indicadores: activo corriente - pasivo corriente'],
];
$componentValueByCode = static function (array $componentsByCode, string $code): ?float {
  $normalized = strtoupper(trim($code));
  if ($normalized === '') {
    return null;
  }
  $aliases = [$normalized];
  if (str_starts_with($normalized, 'C_')) {
    $aliases[] = substr($normalized, 2);
  } else {
    $aliases[] = 'C_' . $normalized;
  }
  $aliases = array_values(array_unique(array_filter($aliases, static fn($item): bool => trim((string)$item) !== '')));
  foreach ($aliases as $aliasCode) {
    $component = (array)($componentsByCode[$aliasCode] ?? []);
    foreach (['anual', 'base_value', 'valor_base', 'valor', 'actual'] as $field) {
      $raw = $component[$field] ?? null;
      if ($raw !== null && is_numeric($raw)) {
        return (float)$raw;
      }
    }
  }
  return null;
};
foreach ($esfIndicatorSources as &$sourceRow) {
  if (!is_array($sourceRow)) {
    continue;
  }
  $sourceCode = strtoupper(trim((string)($sourceRow['codigo'] ?? '')));
  if ($sourceCode === '') {
    continue;
  }
  $componentActual = $componentValueByCode($indicadoresComponentByCode, $sourceCode);
  $componentComparar = $componentValueByCode($indicadoresCompareComponentByCode, $sourceCode);
  $actualRaw = $sourceRow['actual'] ?? null;
  $compararRaw = $sourceRow['comparar'] ?? null;
  $actualValue = ($actualRaw !== null && is_numeric($actualRaw)) ? (float)$actualRaw : 0.0;
  $compararValue = ($compararRaw !== null && is_numeric($compararRaw)) ? (float)$compararRaw : 0.0;

  if (abs($actualValue) <= 0.000001 && $componentActual !== null && abs($componentActual) > 0.000001) {
    $sourceRow['actual'] = (float)$componentActual;
    $sourceRow['origen'] = trim((string)($sourceRow['origen'] ?? 'Indicadores')) . ' | Fallback componente';
  }
  if (abs($compararValue) <= 0.000001 && $componentComparar !== null && abs($componentComparar) > 0.000001) {
    $sourceRow['comparar'] = (float)$componentComparar;
    $sourceRow['origen'] = trim((string)($sourceRow['origen'] ?? 'Indicadores')) . ' | Fallback componente comparar';
  }
}
unset($sourceRow);
$indicadoresCarteraSource = (array)($findSourceByCodes($esfIndicatorSources, ['C_CARTERA_CLIENTES']) ?? []);
$indicadoresIngOpSource = (array)($findSourceByCodes($resultadoIndicatorSources, ['EPYG_ING_OP', 'C_INGRESOS_OPERATIVOS']) ?? []);
$indicatorBaseValue = static function (array $source): float {
  $raw = $source['base_value'] ?? $source['valor_base'] ?? $source['valor'] ?? $source['actual'] ?? null;
  return ($raw !== null && is_numeric($raw)) ? (float)$raw : 0.0;
};
$indicadoresCarteraBaseActual = (float)($indicadoresCarteraSource['actual'] ?? $indicadoresCarteraSource['base_value'] ?? $indicadoresCarteraSource['valor_base'] ?? 0.0);
if (abs($indicadoresCarteraBaseActual) <= 0.000001) {
  $fallbackCartera = $componentValueByCode($indicadoresComponentByCode, 'C_CARTERA_CLIENTES');
  if ($fallbackCartera !== null) {
    $indicadoresCarteraBaseActual = (float)$fallbackCartera;
  }
}
$indicadoresIngOpBaseActual = (float)($indicadoresIngOpSource['base_value'] ?? $indicadoresIngOpSource['valor_base'] ?? $indicadoresIngOpSource['valor'] ?? $indicadoresIngOpSource['actual'] ?? 0.0);
if (abs($indicadoresIngOpBaseActual) <= 0.000001) {
  $fallbackIngOp = $componentValueByCode($indicadoresComponentByCode, 'C_INGRESOS_OPERATIVOS');
  if ($fallbackIngOp !== null) {
    $indicadoresIngOpBaseActual = (float)$fallbackIngOp;
  }
}
$epygEbitSource = (array)($findSourceByCodes($resultadoIndicatorSources, ['EPYG_EBIT']) ?? []);
$epygDepAmortSource = (array)($findSourceByCodes($resultadoIndicatorSources, ['EPYG_DEP_AMORT']) ?? []);
$epygEbitdaSource = (array)($findSourceByCodes($resultadoIndicatorSources, ['EPYG_EBITDA']) ?? []);
$epygEbitBaseActual = $indicatorBaseValue($epygEbitSource);
$epygDepAmortBaseActual = $indicatorBaseValue($epygDepAmortSource);
$epygEbitdaBaseActual = $indicatorBaseValue($epygEbitdaSource);
$epygEbitdaControlCalc = $epygEbitBaseActual + $epygDepAmortBaseActual;
$epygEbitdaControlDiff = $epygEbitdaBaseActual - $epygEbitdaControlCalc;
$epygEbitdaControlOk = abs($epygEbitdaControlDiff) <= 0.01;
$esfDiffFinalActual = $esfActual['total_activo'] - $esfActual['total_pasivo_patrimonio'];
$esfDiffFinalComparar = $esfComparar['total_activo'] - $esfComparar['total_pasivo_patrimonio'];
$esfIsBalancedActual = abs($esfDiffFinalActual) <= 0.01;
$balanceMetricOptions = [
  'activo_total' => 'Activo total',
  'activo_corriente' => 'Activo corriente',
  'activo_no_corriente' => 'Activo no corriente',
  'pasivo_total' => 'Pasivo total',
  'pasivo_corriente' => 'Pasivo corriente',
  'pasivo_no_corriente' => 'Pasivo no corriente',
  'patrimonio' => 'Patrimonio',
  'capital_trabajo' => 'Capital de trabajo',
  'cartera' => 'Cartera',
  'inventarios' => 'Inventarios',
  'cuentas_por_pagar' => 'Cuentas por pagar',
];
$balanceChartService = new \App\Services\BalanceChartService();
$balanceChartYears = (array)($balanceChartYears ?? $balanceChartService->rollingYears($selectedYear));
$balanceChartSnapshots = (array)($balanceChartSnapshots ?? []);
$balanceCurrentSeriesMap = $balanceChartService->monthlySeries(
  $balanceChartSnapshots, [$selectedYear - 1, $selectedYear], $monthLabels, $balanceMetricOptions
);
$balanceClosingTotals = $balanceChartService->yearlyCuts($balanceChartSnapshots, $selectedYear, $selectedMonth, $monthLabels, true);
$balanceChartCoverage = [];
foreach ($balanceChartYears as $chartYear) {
  $balanceChartCoverage[$chartYear] = [];
  foreach ((array)($balanceChartSnapshots[$chartYear] ?? []) as $month => $snapshot) {
    if ((array)($snapshot['values'] ?? []) !== []) {
      $balanceChartCoverage[$chartYear][] = (int)$month;
    }
  }
}
$balanceHistoryRows = isset($balanceHistoryRows) && is_array($balanceHistoryRows) ? $balanceHistoryRows : [];
usort($balanceHistoryRows, static fn(array $a, array $b): int => ((int)($a['anio'] ?? 0)) <=> ((int)($b['anio'] ?? 0)));
$balanceYearlySeriesMap = [];
foreach ($balanceMetricOptions as $metricKey => $metricLabel) {
  $labels = [];
  $values = [];
  foreach ($balanceHistoryRows as $hRow) {
    $labels[] = (string)($hRow['anio'] ?? '');
    $values[] = $hRow[$metricKey] ?? null;
  }
  $balanceYearlySeriesMap[$metricKey] = [
    'label' => $metricLabel,
    'labels' => $labels,
    'values' => $values,
  ];
}
$balanceSemaforoBadge = static function (string $level): string {
  return match ($level) {
    'verde' => 'success',
    'amarillo' => 'warning',
    'rojo' => 'danger',
    default => 'secondary',
  };
};
$balanceBuildGerencialReading = static function (string $metricKey, float $varPct): array {
  $upIsGood = in_array($metricKey, ['activo_total', 'activo_corriente', 'patrimonio', 'capital_trabajo'], true);
  if (abs($varPct) <= 3.0) {
    return ['lectura' => 'Estable frente al comparativo.', 'semaforo' => 'amarillo'];
  }
  if ($upIsGood) {
    return $varPct > 0
      ? ['lectura' => 'Evolucion favorable en el rubro.', 'semaforo' => 'verde']
      : ['lectura' => 'Caida del rubro frente al comparativo.', 'semaforo' => 'rojo'];
  }
  return $varPct < 0
    ? ['lectura' => 'Reduccion saludable del rubro.', 'semaforo' => 'verde']
    : ['lectura' => 'Incremento que requiere seguimiento.', 'semaforo' => 'rojo'];
};
$balanceVerticalGerencialRows = [];
$balanceHorizontalGerencialRows = [];
$totalActivoActualBase = (float)($esfActual['total_activo'] ?? 0.0);
$totalActivoCompareBase = (float)($esfComparar['total_activo'] ?? 0.0);
// Resumen fundamental: el análisis específico de cartera, inventarios y CxP se conserva aparte.
$balanceCoreMetricOptions=array_intersect_key($balanceMetricOptions,array_fill_keys(['activo_total','activo_corriente','activo_no_corriente','pasivo_total','pasivo_corriente','pasivo_no_corriente','patrimonio'],true));
foreach ($balanceCoreMetricOptions as $metricKey => $metricLabel) {
  $actual = $metricKey === 'activo_total'
    ? $totalActivoActualBase
    : ($metricKey === 'pasivo_total'
      ? (float)($esfActual['total_pasivo'] ?? 0.0)
      : (float)($esfActual[$metricKey] ?? 0.0));
  $compare = $metricKey === 'activo_total'
    ? $totalActivoCompareBase
    : ($metricKey === 'pasivo_total'
      ? (float)($esfComparar['total_pasivo'] ?? 0.0)
      : (float)($esfComparar[$metricKey] ?? 0.0));
  $comparison = $balanceChartService->comparison($actual, $compare, $totalActivoActualBase, $totalActivoCompareBase);
  $vertPrev = $comparison['vert_prev'];
  $vertActual = $comparison['vert_actual'];
  $varAbs = $comparison['var_abs'];
  $varPct = $comparison['var_pct'];
  $trend = $varPct === null ? 'Sin base porcentual' : (abs($varPct) <= 3.0 ? 'Estable' : ($varPct > 0 ? 'Alza' : 'Baja'));
  $read = $varPct === null
    ? ['lectura' => 'Sin base anterior distinta de cero; revisar la variacion en pesos.', 'semaforo' => 'amarillo']
    : $balanceBuildGerencialReading($metricKey, $varPct);
  $balanceVerticalGerencialRows[] = [
    'cuenta' => $metricLabel,
    'prev' => $compare,
    'actual' => $actual,
    'vert_prev' => $vertPrev,
    'vert_actual' => $vertActual,
    'var_abs' => $varAbs,
    'var_pct' => $varPct,
    'lectura' => (string)($read['lectura'] ?? ''),
    'semaforo' => (string)($read['semaforo'] ?? 'amarillo'),
  ];
  $balanceHorizontalGerencialRows[] = [
    'cuenta' => $metricLabel,
    'prev' => $compare,
    'actual' => $actual,
    'var_abs' => $varAbs,
    'var_pct' => $varPct,
    'tendencia' => $trend,
    'lectura' => (string)($read['lectura'] ?? ''),
    'semaforo' => (string)($read['semaforo'] ?? 'amarillo'),
  ];
}

$resultadoMonthlyByMes = [];
foreach ($resultadoMonthlyRows as $monthlyRow) {
  $mes = (int)($monthlyRow['mes'] ?? 0);
  if ($mes >= 1 && $mes <= 12) {
    $resultadoMonthlyByMes[$mes] = $monthlyRow;
  }
}
$resultadoCompareMonthlyByMes = [];
foreach ($resultadoCompareMonthlyRows as $monthlyRow) {
  $mes = (int)($monthlyRow['mes'] ?? 0);
  if ($mes >= 1 && $mes <= 12) {
    $resultadoCompareMonthlyByMes[$mes] = $monthlyRow;
  }
}
$resultadoCutoffMonth = $resultadoIsMonthlyView
  ? max(1, min(12, (int)$selectedMonth))
  : max(1, min(12, (int)($resultadoSummary['cutoff_month'] ?? (int)$selectedMonth)));
$resultadoCutoffRow = (array)($resultadoMonthlyByMes[$resultadoCutoffMonth] ?? []);
$resultadoMonthNames = [1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'];
$resultadoCutoffLabel = (string)($resultadoMonthNames[$resultadoCutoffMonth] ?? ('Mes ' . $resultadoCutoffMonth));
$resultadoTrendLabels = [];
$resultadoTrendActual = [];
$resultadoTrendComparar = [];
if ($resultadoIsMonthlyView) {
  for ($m = 1; $m <= 12; $m++) {
    $rowActual = (array)($resultadoMonthlyByMes[$m] ?? []);
    $rowComparar = (array)($resultadoCompareMonthlyByMes[$m] ?? []);
    $resultadoTrendLabels[] = (string)($monthLabels[$m] ?? (string)$m);
    $resultadoTrendActual[] = (float)($rowActual['resultado_total'] ?? 0.0);
    $resultadoTrendComparar[] = (float)($rowComparar['resultado_total'] ?? 0.0);
  }
} else {
  foreach ([3, 6, 9, 12] as $m) {
    $rowActual = (array)($resultadoMonthlyByMes[$m] ?? []);
    $rowComparar = (array)($resultadoCompareMonthlyByMes[$m] ?? []);
    $resultadoTrendLabels[] = (string)($monthLabels[$m] ?? (string)$m);
    $resultadoTrendActual[] = (float)($rowActual['resultado_total'] ?? 0.0);
    $resultadoTrendComparar[] = (float)($rowComparar['resultado_total'] ?? 0.0);
  }
}

$resultadoMetricOptions = [
  'ingresos_operacionales' => 'Ingresos operacionales',
  'ingresos_no_operacionales' => 'Ingresos no operacionales',
  'ingresos_totales' => 'Ingresos totales',
  'margen_operativo' => 'Utilidad operacional',
  'egresos_totales' => 'Gastos y egresos',
  'depreciacion_anual' => 'Depreciacion',
  'financiacion' => 'Financiacion (intereses)',
  'ganancia_extraordinaria' => 'Ganancia (perdida) extraordinaria',
  'resultado_antes_impuestos' => 'Resultado antes de impuestos',
  'impuesto_ganancias' => 'Impuesto a las ganancias',
  'utilidad_final' => 'Utilidad final',
];
$resultadoChartService = new \App\Services\ResultadoChartService();
$resultadoHistoryRows = (array)($resultadoHistoryRows ?? []);
$resultadoChartPreviousRows = [];
foreach ($resultadoHistoryRows as $history) {
  if ((int)($history['anio'] ?? 0) === $selectedYear - 1) {
    $resultadoChartPreviousRows = (array)($history['monthly_rows'] ?? []);
    break;
  }
}
$resultadoSeriesMonthlyMap = $resultadoChartService->monthly(
  $resultadoMonthlyRows, $resultadoChartPreviousRows, $resultadoCutoffMonth, $monthLabels, $resultadoMetricOptions
);
$resultadoSeriesYearlyMap = $resultadoChartService->yearly(
  $resultadoHistoryRows, $selectedYear, $resultadoCutoffMonth, $monthLabels, $resultadoMetricOptions
);
$resultadoMetricByCode = [
  'ING_OP'=>'ingresos_operacionales', 'ING_NO_OP'=>'ingresos_no_operacionales',
  'ING_TOTAL'=>'ingresos_totales', 'EGRESOS_OP'=>'egresos_operacionales',
  'GASTOS_NO_OP'=>'gastos_no_operacionales', 'DEP_ANUAL'=>'depreciacion_anual',
  'INTERESES_DEUDA'=>'financiacion', 'GANANCIA_EXTRA'=>'ganancia_extraordinaria',
  'UTIL_OP'=>'margen_operativo', 'UTIL_ANTES_IMP'=>'resultado_antes_impuestos',
  'IMP_GANAN'=>'impuesto_ganancias', 'UTIL_NETA'=>'utilidad_final',
];
$resultadoHasPeriod = static function (string $code, array $rows, string $field) use ($resultadoMetricByCode, $resultadoCutoffMonth): bool {
  $metric = $resultadoMetricByCode[$code] ?? '';
  foreach ($rows as $row) {
    $m = (int)($row['mes'] ?? 0);
    if ($m < 1 || $m > $resultadoCutoffMonth || ($field === 'quarter_resultado' && $m !== $resultadoCutoffMonth)) continue;
    if (!empty($row['available_metrics'][$metric])) return true;
  }
  return false;
};
$resultadoMonthlyGrowthMap = $resultadoChartService->monthlyGrowth($resultadoSeriesMonthlyMap, $resultadoCutoffMonth);
$resultadoYearlyGrowthMap = $resultadoChartService->yearlyGrowth(
  $resultadoHistoryRows, $selectedYear, $resultadoCutoffMonth, $monthLabels, $resultadoMetricOptions
);
$readResultado = static function (array $rowsByCode, string $code, string $field): float {
  $row = (array)($rowsByCode[$code] ?? []);
  return (float)($row[$field] ?? 0.0);
};
$readResultadoComparar = static function (array $rowsByCode, string $code, string $field): float {
  $row = (array)($rowsByCode[$code] ?? []);
  return (float)($row[$field] ?? 0.0);
};
$resultadoNoteRefByCode = [
  'ING_OP' => '#16',
  'EGRESOS_OP' => '#17',
  'UTIL_OP' => '#16, #17',
  'ING_NO_OP' => '#18',
  'GASTOS_NO_OP' => '#19',
  'UTIL_ANTES_IMP' => '#20',
  'IMP_GANAN' => '#19',
  'UTIL_NETA' => '#20',
];
$resolveResultadoNoteRef = static function ($code) use ($resultadoNoteRefByCode): string {
  $safeCode = strtoupper(trim((string)$code));
  return trim((string)($resultadoNoteRefByCode[$safeCode] ?? ''));
};
$pAndGComparativeRows = [
  ['codigo' => 'ING_OP', 'note' => $resolveResultadoNoteRef('ING_OP'), 'label' => 'Ingresos operacionales', 'actual' => $readResultado($resultadoByCode, 'ING_OP', 'acum_resultado'), 'comparar' => $readResultadoComparar($resultadoCompareByCode, 'ING_OP', 'acum_resultado')],
  ['codigo' => 'EGRESOS_OP', 'note' => $resolveResultadoNoteRef('EGRESOS_OP'), 'label' => 'Gastos operacionales', 'actual' => $readResultado($resultadoByCode, 'EGRESOS_OP', 'acum_resultado'), 'comparar' => $readResultadoComparar($resultadoCompareByCode, 'EGRESOS_OP', 'acum_resultado')],
  ['codigo' => 'UTIL_OP', 'note' => $resolveResultadoNoteRef('UTIL_OP'), 'label' => 'Ganancia Operativa', 'actual' => $readResultado($resultadoByCode, 'UTIL_OP', 'acum_resultado'), 'comparar' => $readResultadoComparar($resultadoCompareByCode, 'UTIL_OP', 'acum_resultado')],
  ['codigo' => 'ING_NO_OP', 'note' => $resolveResultadoNoteRef('ING_NO_OP'), 'label' => 'Ingresos no operacionales', 'actual' => $readResultado($resultadoByCode, 'ING_NO_OP', 'acum_resultado'), 'comparar' => $readResultadoComparar($resultadoCompareByCode, 'ING_NO_OP', 'acum_resultado')],
  ['codigo' => 'GASTOS_NO_OP', 'note' => $resolveResultadoNoteRef('GASTOS_NO_OP'), 'label' => 'Gastos no operacionales', 'actual' => $readResultado($resultadoByCode, 'GASTOS_NO_OP', 'acum_resultado'), 'comparar' => $readResultadoComparar($resultadoCompareByCode, 'GASTOS_NO_OP', 'acum_resultado')],
  ['codigo' => 'UTIL_ANTES_IMP', 'note' => $resolveResultadoNoteRef('UTIL_ANTES_IMP'), 'label' => 'Ganancia antes de Impuestos', 'actual' => $readResultado($resultadoByCode, 'UTIL_ANTES_IMP', 'acum_resultado'), 'comparar' => $readResultadoComparar($resultadoCompareByCode, 'UTIL_ANTES_IMP', 'acum_resultado')],
  ['codigo' => 'IMP_GANAN', 'note' => $resolveResultadoNoteRef('IMP_GANAN'), 'label' => 'Impuesto a la Renta', 'actual' => $readResultado($resultadoByCode, 'IMP_GANAN', 'acum_resultado'), 'comparar' => $readResultadoComparar($resultadoCompareByCode, 'IMP_GANAN', 'acum_resultado')],
  ['codigo' => 'UTIL_NETA', 'note' => $resolveResultadoNoteRef('UTIL_NETA'), 'label' => 'Ganancia Neta', 'actual' => $readResultado($resultadoByCode, 'UTIL_NETA', 'acum_resultado'), 'comparar' => $readResultadoComparar($resultadoCompareByCode, 'UTIL_NETA', 'acum_resultado')],
];

$renderPipeTableBlock = static function ($text) use ($h, $selectedYear, $selectedCompareYear): ?string {
  $rawText = (string)$text;
  $clean = trim((string)(preg_replace('/\s+/u', ' ', $rawText) ?? $rawText));
  if ($clean === '' || substr_count($clean, '|') < 4) {
    return null;
  }

  $startPos = null;
  if (preg_match('/\b(CUENTA|CONCEPTO|RUBRO)\s*\|/iu', $clean, $m, PREG_OFFSET_CAPTURE) === 1) {
    $startPos = (int)($m[0][1] ?? 0);
  } else {
    $pipePos = strpos($clean, '|');
    if ($pipePos !== false) {
      $startPos = max(0, $pipePos - 20);
      while ($startPos > 0 && substr($clean, $startPos, 1) !== ' ') {
        $startPos--;
      }
    }
  }
  if ($startPos === null) {
    return null;
  }

  $prefixText = trim((string)substr($clean, 0, $startPos));
  $tableText = trim((string)substr($clean, $startPos));
  if ($tableText === '' || substr_count($tableText, '|') < 4) {
    return null;
  }

  $tableText = str_replace(['Variacion', 'variacion', 'VARIACION'], ['Variacion', 'variacion', 'VARIACION'], $tableText);
  $tableText = preg_replace('/(VARIACION\s*%)(\s+)([^|]{3,}\|)/iu', ' | ', $tableText) ?? $tableText;
  $tokens = array_values(array_filter(array_map('trim', explode('|', $tableText)), static fn($v): bool => (string)$v !== ''));
  if (count($tokens) < 8) {
    return null;
  }

  $colCount = 5;
  if (count($tokens) % 5 !== 0 && count($tokens) % 4 === 0) {
    $colCount = 4;
  }
  if (count($tokens) % $colCount !== 0) {
    $rowsGuess = intdiv(count($tokens), $colCount);
    if ($rowsGuess < 2) {
      return null;
    }
    $usableCount = $rowsGuess * $colCount;
    $tokens = array_slice($tokens, 0, $usableCount);
  }

  $headers = array_slice($tokens, 0, $colCount);
  $rawData = array_slice($tokens, $colCount);
  $firstHeader = strtoupper((string)($headers[0] ?? ''));
  if (
    !str_contains($firstHeader, 'CUENTA')
    && !str_contains($firstHeader, 'CONCEPTO')
    && !str_contains($firstHeader, 'RUBRO')
  ) {
    if ($colCount === 5) {
      $headers = ['Cuenta', (string)$selectedYear, (string)$selectedCompareYear, 'Variacion abs.', 'Variacion %'];
    } elseif ($colCount === 4) {
      $headers = ['Cuenta', (string)$selectedYear, (string)$selectedCompareYear, 'Variacion'];
    } else {
      $headers = ['Cuenta', 'Valor'];
      $colCount = 2;
    }
    $rawData = $tokens;
  }

  $rows = [];
  $postText = '';
  $lastRowKey = '';
  for ($index = 0; $index < count($rawData); $index += $colCount) {
    $row = array_slice($rawData, $index, $colCount);
    if (count($row) < $colCount) {
      break;
    }
    foreach ($row as $colIndex => $cell) {
      $cell = trim((string)$cell);
      $cell = preg_replace('/^\s*#(?:S|[0-9]+[A-Z]?)\s*/iu', '', $cell) ?? $cell;
      $cell = preg_replace('/^\s*(?:OK|PENDIENTE|PARCIAL|SIN\s+VARIABLES)\s*/iu', '', $cell) ?? $cell;
      $cell = trim((string)(preg_replace('/\s{2,}/u', ' ', $cell) ?? $cell));
      $row[$colIndex] = $cell;
    }
    foreach ($row as $colIndex => $cell) {
      if ($colIndex === 0) {
        if (preg_match('/^(-?[\d\.\,]+%?)(\s+.+)$/u', $cell, $m) === 1) {
          $tail = trim((string)($m[2] ?? ''));
          if ($tail !== '' && preg_match('/[A-Z]/', $tail) === 1) {
            $row[$colIndex] = $tail;
          } else {
            $row[$colIndex] = trim((string)($m[1] ?? ''));
          }
        }
        continue;
      }
      if (preg_match('/^(-?[\d\.\,]+%?)(\s+.+)$/u', $cell, $m) === 1) {
        $row[$colIndex] = trim((string)($m[1] ?? ''));
        $tail = trim((string)($m[2] ?? ''));
        if ($tail !== '') {
          $postText .= ($postText !== '' ? ' ' : '') . $tail;
        }
      }
    }
    $firstCell = trim((string)($row[0] ?? ''));
    if ($firstCell === '') {
      continue;
    }
    $firstCell = preg_replace('/^\s*#(?:S|[0-9]+[A-Z]?)\s*/iu', '', $firstCell) ?? $firstCell;
    $firstCell = trim((string)$firstCell);
    $row[0] = $firstCell;
    // Evita filas corridas/duplicadas solo con numeros.
    $firstCellCompact = str_replace(["\xC2\xA0", ' '], '', $firstCell);
    if (preg_match('/^[\-\d\.,%]+$/u', $firstCellCompact) === 1) {
      continue;
    }
    // Mantener solo filas cuyo primer campo sea una etiqueta textual.
    if (preg_match('/[A-Z]/', $firstCell) !== 1) {
      continue;
    }
    $rowKey = implode('|', array_map(static fn($cell): string => trim((string)$cell), $row));
    if ($rowKey === $lastRowKey) {
      continue;
    }
    $lastRowKey = $rowKey;
    $rows[] = $row;
  }
  if ($rows === []) {
    return null;
  }

  $html = '';
  if ($prefixText !== '') {
    $html .= '<p class="mb-2">' . $h($prefixText) . '</p>';
  }
  $html .= '<div class="table-responsive mb-2"><table class="table table-sm table-bordered align-middle mb-0 print-note-table"><thead class="table-light"><tr>';
  foreach ($headers as $headerCell) {
    $html .= '<th>' . $h((string)$headerCell) . '</th>';
  }
  $html .= '</tr></thead><tbody>';
  foreach ($rows as $row) {
    $html .= '<tr>';
    foreach ($row as $cell) {
      $html .= '<td>' . $h((string)$cell) . '</td>';
    }
    $html .= '</tr>';
  }
  $html .= '</tbody></table></div>';
  if ($postText !== '') {
    $html .= '<p class="mb-2">' . $h($postText) . '</p>';
  }

  return $html;
};
$formatNoteDetailForPrint = static function ($text) use ($h, $renderPipeTableBlock): string {
  $normalized = str_replace(["\r\n", "\r"], "\n", trim((string)$text));
  // Limpia marcadores de importacion que no deben imprimirse como contenido.
  $normalized = preg_replace('/^\s*#[A-Z0-9]+\s*(?:\n+)?/u', '', $normalized) ?? $normalized;
  $normalized = preg_replace('/^\h*#(?:S|[0-9]+[A-Z]?)\h*$/imu', '', $normalized) ?? $normalized;
  $normalized = preg_replace('/^\h*OK\h*$/imu', '', $normalized) ?? $normalized;
  $normalized = preg_replace("/\n{3,}/", "\n\n", $normalized) ?? $normalized;
  $normalized = trim($normalized);
  if ($normalized === '') {
    return '';
  }
  $blocks = preg_split("/\n{2,}/", $normalized) ?: [];
  $chunks = [];
  foreach ($blocks as $block) {
    $item = trim((string)$block);
    if ($item === '') {
      continue;
    }
    if (is_callable($renderPipeTableBlock)) {
      $tableBlock = $renderPipeTableBlock($item);
      if ($tableBlock !== null && trim($tableBlock) !== '') {
        $chunks[] = $tableBlock;
        continue;
      }
    }
    $chunks[] = '<p class="mb-2">' . nl2br($h($item)) . '</p>';
  }
  return $chunks !== [] ? implode("\n", $chunks) : '<p class="mb-2">' . nl2br($h($normalized)) . '</p>';
};
$extractVariables = static function ($text): array {
  preg_match_all('/\{\{[A-Z0-9_]+\}\}/i', strtoupper((string)$text), $matches);
  $items = array_values(array_unique($matches[0] ?? []));
  sort($items, SORT_STRING);
  return $items;
};
$extractOfficialNoteNumber = static function ($title): string {
  if (preg_match('/\bNOTA\s*(S|[0-9]+(?:\.[0-9]+)?[A-Z]?)/iu', strtoupper((string)$title), $matches) === 1) {
    return '#' . trim((string)($matches[1] ?? ''));
  }
  return '';
};
$noteStatusMeta = static function (array $validation): array {
  $tokenCount = (int)($validation['token_count'] ?? 0);
  $resolvedCount = (int)($validation['resolved_count'] ?? 0);
  $unresolvedCount = (int)($validation['unresolved_count'] ?? 0);
  $hasText = trim((string)($validation['text'] ?? '')) !== '' || (bool)($validation['has_text'] ?? false);
  if ($tokenCount <= 0) {
    return $hasText
      ? ['code' => 'ok', 'label' => 'OK', 'badge' => 'success']
      : ['code' => 'pending', 'label' => 'PENDIENTE', 'badge' => 'danger'];
  }
  if ($unresolvedCount === 0) {
    return ['code' => 'ok', 'label' => 'OK', 'badge' => 'success'];
  }
  if ($resolvedCount > 0) {
    return ['code' => 'partial', 'label' => 'PARCIAL', 'badge' => 'warning'];
  }
  return ['code' => 'pending', 'label' => 'PENDIENTE', 'badge' => 'danger'];
};

$noteStatusGlobalCounters = ['ok' => 0, 'partial' => 0, 'pending' => 0];
$noteStatusGlobalTotal = 0;
foreach ((array)($notesRows ?? []) as $noteRowGlobal) {
  $noteIdGlobal = (int)($noteRowGlobal['id'] ?? 0);
  if ($noteIdGlobal <= 0) {
    continue;
  }
  $noteStatusGlobalTotal++;
  $validationGlobal = (array)(($notesValidationById ?? [])[$noteIdGlobal] ?? []);
  $metaGlobal = $noteStatusMeta($validationGlobal);
  $statusCodeGlobal = (string)($metaGlobal['code'] ?? 'pending');
  if (!isset($noteStatusGlobalCounters[$statusCodeGlobal])) {
    $noteStatusGlobalCounters[$statusCodeGlobal] = 0;
  }
  $noteStatusGlobalCounters[$statusCodeGlobal]++;
}

$balanceHorizontalTopAbs = null;
$balanceHorizontalTopGrowth = null;
$balanceHorizontalTopDrop = null;
foreach ($balanceHorizontal as $row) {
  if (!is_array($row)) {
    continue;
  }
  $diff = (float)($row['variacion_absoluta'] ?? 0.0);
  $pctRaw = $row['variacion_relativa_pct'] ?? null;
  $pct = $pctRaw !== null ? (float)$pctRaw : null;
  if ($balanceHorizontalTopAbs === null || abs($diff) > abs((float)($balanceHorizontalTopAbs['variacion_absoluta'] ?? 0.0))) {
    $balanceHorizontalTopAbs = $row;
  }
  if ($pct !== null && ($balanceHorizontalTopGrowth === null || $pct > (float)($balanceHorizontalTopGrowth['variacion_relativa_pct'] ?? -INF))) {
    $balanceHorizontalTopGrowth = $row;
  }
  if ($pct !== null && ($balanceHorizontalTopDrop === null || $pct < (float)($balanceHorizontalTopDrop['variacion_relativa_pct'] ?? INF))) {
    $balanceHorizontalTopDrop = $row;
  }
}

$balanceVerticalTopShift = null;
$balanceVerticalTopGain = null;
$balanceVerticalTopLoss = null;
foreach ($balanceVertical as $row) {
  if (!is_array($row)) {
    continue;
  }
  $deltaRaw = $row['delta_participacion_pp'] ?? null;
  if ($deltaRaw === null) {
    continue;
  }
  $delta = (float)$deltaRaw;
  if ($balanceVerticalTopShift === null || abs($delta) > abs((float)($balanceVerticalTopShift['delta_participacion_pp'] ?? 0.0))) {
    $balanceVerticalTopShift = $row;
  }
  if ($balanceVerticalTopGain === null || $delta > (float)($balanceVerticalTopGain['delta_participacion_pp'] ?? -INF)) {
    $balanceVerticalTopGain = $row;
  }
  if ($balanceVerticalTopLoss === null || $delta < (float)($balanceVerticalTopLoss['delta_participacion_pp'] ?? INF)) {
    $balanceVerticalTopLoss = $row;
  }
}

$resultadoHorizontalTopAbs = null;
$resultadoHorizontalTopGrowth = null;
$resultadoHorizontalTopDrop = null;
foreach ($resultadoRows as $row) {
  if (!is_array($row)) {
    continue;
  }
  $acumPres = (float)($row['acum_presupuesto'] ?? 0.0);
  $acumRes = (float)($row['acum_resultado'] ?? 0.0);
  $acumDiff = $acumRes - $acumPres;
  $pctRaw = $row['acum_variacion_pct'] ?? null;
  $pct = $pctRaw !== null ? (float)$pctRaw : null;
  $rowLocal = $row;
  $rowLocal['acum_desviacion_local'] = $acumDiff;
  if ($resultadoHorizontalTopAbs === null || abs($acumDiff) > abs((float)($resultadoHorizontalTopAbs['acum_desviacion_local'] ?? 0.0))) {
    $resultadoHorizontalTopAbs = $rowLocal;
  }
  if ($pct !== null && ($resultadoHorizontalTopGrowth === null || $pct > (float)($resultadoHorizontalTopGrowth['acum_variacion_pct'] ?? -INF))) {
    $resultadoHorizontalTopGrowth = $rowLocal;
  }
  if ($pct !== null && ($resultadoHorizontalTopDrop === null || $pct < (float)($resultadoHorizontalTopDrop['acum_variacion_pct'] ?? INF))) {
    $resultadoHorizontalTopDrop = $rowLocal;
  }
}

$resultadoFindAcum = static function (array $map, array $codes): float {
  foreach ($codes as $code) {
    $key = strtoupper(trim((string)$code));
    if ($key !== '' && isset($map[$key]) && is_array($map[$key])) {
      return (float)($map[$key]['acum_resultado'] ?? 0.0);
    }
  }
  return 0.0;
};
$resultadoIngOpAcum = $resultadoFindAcum($resultadoByCode, ['ING_OP']);
$resultadoIngNoOpAcum = $resultadoFindAcum($resultadoByCode, ['ING_NO_OP']);
$resultadoIngTotAcum = $resultadoIngOpAcum + $resultadoIngNoOpAcum;
$resultadoEgresosOpAcum = $resultadoFindAcum($resultadoByCode, ['EGRESOS_OP']);
$resultadoUtilOpAcum = $resultadoFindAcum($resultadoByCode, ['UTIL_OP']);
$resultadoUtilNetaAcum = $resultadoFindAcum($resultadoByCode, ['UTIL_NETA', 'UTIL_NETA_APROX', 'UTIL_NETA_APRX']);
$resultadoShareNoOp = abs($resultadoIngTotAcum) > 0.000001 ? (($resultadoIngNoOpAcum / $resultadoIngTotAcum) * 100.0) : null;
$resultadoShareEgresos = abs($resultadoIngTotAcum) > 0.000001 ? (($resultadoEgresosOpAcum / $resultadoIngTotAcum) * 100.0) : null;
$resultadoMargenOp = abs($resultadoIngTotAcum) > 0.000001 ? (($resultadoUtilOpAcum / $resultadoIngTotAcum) * 100.0) : null;
$resultadoMargenNeto = abs($resultadoIngTotAcum) > 0.000001 ? (($resultadoUtilNetaAcum / $resultadoIngTotAcum) * 100.0) : null;
$resultadoIngTotQuarterRes = $resultadoFindAcum($resultadoByCode, ['ING_TOTAL']);
$resultadoIngTotQuarterPres = $resultadoFindAcum($resultadoByCode, ['ING_TOTAL']);
if (isset($resultadoByCode['ING_TOTAL']) && is_array($resultadoByCode['ING_TOTAL'])) {
  $resultadoIngTotQuarterRes = (float)($resultadoByCode['ING_TOTAL']['quarter_resultado'] ?? 0.0);
  $resultadoIngTotQuarterPres = (float)($resultadoByCode['ING_TOTAL']['quarter_presupuesto'] ?? 0.0);
}
if (abs($resultadoIngTotQuarterRes) <= 0.000001) {
  $resultadoIngTotQuarterRes =
    (float)($resultadoByCode['ING_OP']['quarter_resultado'] ?? 0.0)
    + (float)($resultadoByCode['ING_NO_OP']['quarter_resultado'] ?? 0.0);
}
if (abs($resultadoIngTotQuarterPres) <= 0.000001) {
  $resultadoIngTotQuarterPres =
    (float)($resultadoByCode['ING_OP']['quarter_presupuesto'] ?? 0.0)
    + (float)($resultadoByCode['ING_NO_OP']['quarter_presupuesto'] ?? 0.0);
}
$resultadoIngTotAcumPres = (float)($resultadoByCode['ING_TOTAL']['acum_presupuesto'] ?? ($resultadoIngOpAcum + $resultadoIngNoOpAcum));
$resultadoVerticalRows = [];
foreach ($resultadoRows as $row) {
  if (!is_array($row)) {
    continue;
  }
  $qRes = (float)($row['quarter_resultado'] ?? 0.0);
  $qPres = (float)($row['quarter_presupuesto'] ?? 0.0);
  $aRes = (float)($row['acum_resultado'] ?? 0.0);
  $aPres = (float)($row['acum_presupuesto'] ?? 0.0);
  $resultadoVerticalRows[] = [
    'codigo' => strtoupper(trim((string)($row['codigo'] ?? ''))),
    'nombre' => (string)($row['nombre'] ?? 'Linea'),
    'quarter_resultado' => $qRes,
    'quarter_presupuesto' => $qPres,
    'quarter_part_res' => abs($resultadoIngTotQuarterRes) > 0.000001 ? (($qRes / $resultadoIngTotQuarterRes) * 100.0) : null,
    'quarter_part_pres' => abs($resultadoIngTotQuarterPres) > 0.000001 ? (($qPres / $resultadoIngTotQuarterPres) * 100.0) : null,
    'acum_resultado' => $aRes,
    'acum_presupuesto' => $aPres,
    'acum_part_res' => abs($resultadoIngTotAcum) > 0.000001 ? (($aRes / $resultadoIngTotAcum) * 100.0) : null,
    'acum_part_pres' => abs($resultadoIngTotAcumPres) > 0.000001 ? (($aPres / $resultadoIngTotAcumPres) * 100.0) : null,
  ];
}

// En analisis vertical ejecutivo, los gastos no operacionales (53) se integran
// en la linea de gastos para lectura gerencial consolidada.
$verticalIdxEgresosOp = null;
$verticalIdxGastosNoOp = null;
foreach ($resultadoVerticalRows as $idx => $verticalRow) {
  $vCode = strtoupper(trim((string)($verticalRow['codigo'] ?? '')));
  if ($vCode === 'EGRESOS_OP') {
    $verticalIdxEgresosOp = $idx;
  } elseif ($vCode === 'GASTOS_NO_OP') {
    $verticalIdxGastosNoOp = $idx;
  }
}
if ($selectedIncomeProfile === 'gerencial' && $verticalIdxEgresosOp !== null && $verticalIdxGastosNoOp !== null) {
  $egresosBase = (array)$resultadoVerticalRows[$verticalIdxEgresosOp];
  $gastosNoOp = (array)$resultadoVerticalRows[$verticalIdxGastosNoOp];
  $egresosQRes = (float)($egresosBase['quarter_resultado'] ?? 0.0) + (float)($gastosNoOp['quarter_resultado'] ?? 0.0);
  $egresosQPres = (float)($egresosBase['quarter_presupuesto'] ?? 0.0) + (float)($gastosNoOp['quarter_presupuesto'] ?? 0.0);
  $egresosARes = (float)($egresosBase['acum_resultado'] ?? 0.0) + (float)($gastosNoOp['acum_resultado'] ?? 0.0);
  $egresosAPres = (float)($egresosBase['acum_presupuesto'] ?? 0.0) + (float)($gastosNoOp['acum_presupuesto'] ?? 0.0);

  $resultadoVerticalRows[$verticalIdxEgresosOp]['nombre'] = 'Egresos totales (operacionales + no operacionales)';
  $resultadoVerticalRows[$verticalIdxEgresosOp]['quarter_resultado'] = $egresosQRes;
  $resultadoVerticalRows[$verticalIdxEgresosOp]['quarter_presupuesto'] = $egresosQPres;
  $resultadoVerticalRows[$verticalIdxEgresosOp]['acum_resultado'] = $egresosARes;
  $resultadoVerticalRows[$verticalIdxEgresosOp]['acum_presupuesto'] = $egresosAPres;
  $resultadoVerticalRows[$verticalIdxEgresosOp]['quarter_part_res'] = abs($resultadoIngTotQuarterRes) > 0.000001 ? (($egresosQRes / $resultadoIngTotQuarterRes) * 100.0) : null;
  $resultadoVerticalRows[$verticalIdxEgresosOp]['quarter_part_pres'] = abs($resultadoIngTotQuarterPres) > 0.000001 ? (($egresosQPres / $resultadoIngTotQuarterPres) * 100.0) : null;
  $resultadoVerticalRows[$verticalIdxEgresosOp]['acum_part_res'] = abs($resultadoIngTotAcum) > 0.000001 ? (($egresosARes / $resultadoIngTotAcum) * 100.0) : null;
  $resultadoVerticalRows[$verticalIdxEgresosOp]['acum_part_pres'] = abs($resultadoIngTotAcumPres) > 0.000001 ? (($egresosAPres / $resultadoIngTotAcumPres) * 100.0) : null;

  unset($resultadoVerticalRows[$verticalIdxGastosNoOp]);
  $resultadoVerticalRows = array_values($resultadoVerticalRows);
}

// Vista homogenea en tabla trimestral/acumulada: integrar 53 dentro de gastos.
$resultadoRowsDisplay = $resultadoRows;
$rowsIdxEgresosOp = null;
$rowsIdxGastosNoOp = null;
foreach ($resultadoRowsDisplay as $idx => $displayRow) {
  $code = strtoupper(trim((string)($displayRow['codigo'] ?? '')));
  if ($code === 'EGRESOS_OP') {
    $rowsIdxEgresosOp = $idx;
  } elseif ($code === 'GASTOS_NO_OP') {
    $rowsIdxGastosNoOp = $idx;
  }
}
if ($selectedIncomeProfile === 'gerencial' && $rowsIdxEgresosOp !== null && $rowsIdxGastosNoOp !== null) {
  $egresosDisplay = (array)$resultadoRowsDisplay[$rowsIdxEgresosOp];
  $gastosNoOpDisplay = (array)$resultadoRowsDisplay[$rowsIdxGastosNoOp];
  foreach (['quarter_presupuesto', 'quarter_resultado', 'acum_presupuesto', 'acum_resultado', 'year_presupuesto', 'year_resultado'] as $fieldKey) {
    $egresosDisplay[$fieldKey] =
      (float)($egresosDisplay[$fieldKey] ?? 0.0)
      + (float)($gastosNoOpDisplay[$fieldKey] ?? 0.0);
  }
  $egresosDisplay['quarter_desviacion'] =
    (float)($egresosDisplay['quarter_resultado'] ?? 0.0)
    - (float)($egresosDisplay['quarter_presupuesto'] ?? 0.0);
  $egresosDisplay['acum_desviacion'] =
    (float)($egresosDisplay['acum_resultado'] ?? 0.0)
    - (float)($egresosDisplay['acum_presupuesto'] ?? 0.0);
  $egresosDisplay['year_desviacion'] =
    (float)($egresosDisplay['year_resultado'] ?? 0.0)
    - (float)($egresosDisplay['year_presupuesto'] ?? 0.0);
  $egresosDisplay['quarter_variacion_pct'] = abs((float)($egresosDisplay['quarter_presupuesto'] ?? 0.0)) > 0.000001
    ? (((float)$egresosDisplay['quarter_desviacion'] / abs((float)$egresosDisplay['quarter_presupuesto'])) * 100.0)
    : null;
  $egresosDisplay['acum_variacion_pct'] = abs((float)($egresosDisplay['acum_presupuesto'] ?? 0.0)) > 0.000001
    ? (((float)$egresosDisplay['acum_desviacion'] / abs((float)$egresosDisplay['acum_presupuesto'])) * 100.0)
    : null;
  $egresosDisplay['year_variacion_pct'] = abs((float)($egresosDisplay['year_presupuesto'] ?? 0.0)) > 0.000001
    ? (((float)$egresosDisplay['year_desviacion'] / abs((float)$egresosDisplay['year_presupuesto'])) * 100.0)
    : null;
  $egresosDisplay['nombre'] = 'Egresos totales (operacionales + no operacionales)';
  $resultadoRowsDisplay[$rowsIdxEgresosOp] = $egresosDisplay;
  unset($resultadoRowsDisplay[$rowsIdxGastosNoOp]);
  $resultadoRowsDisplay = array_values($resultadoRowsDisplay);
}

$resultadoComparativeTopAbs = null;
$resultadoComparativeTopGrowth = null;
$resultadoComparativeTopDrop = null;
foreach ($resultadoPresentationComparative as $line) {
  if (!is_array($line)) {
    continue;
  }
  $lineType = strtolower(trim((string)($line['type'] ?? 'detail')));
  if ($lineType === 'section') {
    continue;
  }
  $lineVarAbsRaw = $line['variacion_abs'] ?? null;
  $lineVarPctRaw = $line['variacion_pct'] ?? null;
  $lineVarAbs = $lineVarAbsRaw !== null ? (float)$lineVarAbsRaw : null;
  $lineVarPct = $lineVarPctRaw !== null ? (float)$lineVarPctRaw : null;
  if ($lineVarAbs !== null && ($resultadoComparativeTopAbs === null || abs($lineVarAbs) > abs((float)($resultadoComparativeTopAbs['variacion_abs'] ?? 0.0)))) {
    $resultadoComparativeTopAbs = $line;
  }
  if ($lineVarPct !== null && ($resultadoComparativeTopGrowth === null || $lineVarPct > (float)($resultadoComparativeTopGrowth['variacion_pct'] ?? -INF))) {
    $resultadoComparativeTopGrowth = $line;
  }
  if ($lineVarPct !== null && ($resultadoComparativeTopDrop === null || $lineVarPct < (float)($resultadoComparativeTopDrop['variacion_pct'] ?? INF))) {
    $resultadoComparativeTopDrop = $line;
  }
}

$semaforoMetaByLevel = [
  'verde' => ['label' => 'VERDE', 'badge' => 'success', 'row' => 'table-success'],
  'amarillo' => ['label' => 'AMARILLO', 'badge' => 'warning', 'row' => 'table-warning'],
  'rojo' => ['label' => 'ROJO', 'badge' => 'danger', 'row' => 'table-danger'],
];
$semaforoWorstLevel = static function (array $items): string {
  $rank = ['verde' => 1, 'amarillo' => 2, 'rojo' => 3];
  $worst = 'verde';
  $worstRank = 0;
  foreach ($items as $item) {
    if (!is_array($item)) {
      continue;
    }
    $level = strtolower(trim((string)($item['level'] ?? 'verde')));
    $currentRank = (int)($rank[$level] ?? 1);
    if ($currentRank > $worstRank) {
      $worstRank = $currentRank;
      $worst = $level;
    }
  }
  return $worst;
};
$buildModuleDiagnostic = static function (array $items, array $paragraphs) use ($semaforoWorstLevel, $semaforoMetaByLevel): array {
  $level = $semaforoWorstLevel($items);
  $meta = (array)($semaforoMetaByLevel[$level] ?? $semaforoMetaByLevel['verde']);
  return [
    'level' => $level,
    'label' => (string)($meta['label'] ?? 'VERDE'),
    'badge' => (string)($meta['badge'] ?? 'success'),
    'row' => (string)($meta['row'] ?? 'table-success'),
    'items' => $items,
    'paragraphs' => $paragraphs,
  ];
};

$balanceTotalActivoDiag = (float)($esfActual['total_activo'] ?? 0.0);
$balanceTotalPasivoDiag = (float)($esfActual['total_pasivo'] ?? 0.0);
$balancePatrimonioDiag = (float)($esfActual['patrimonio'] ?? 0.0);
$balanceDebtPctDiag = $balanceTotalActivoDiag > 0.000001 ? (($balanceTotalPasivoDiag / $balanceTotalActivoDiag) * 100.0) : null;
$balanceEquityPctDiag = $balanceTotalActivoDiag > 0.000001 ? (($balancePatrimonioDiag / $balanceTotalActivoDiag) * 100.0) : null;
$balanceItemsDiag = [];
$balanceItemsDiag[] = [
  'label' => 'Cuadre contable (Activo = Pasivo + Patrimonio)',
  'level' => abs((float)$esfDiffFinalActual) <= 0.01 ? 'verde' : 'rojo',
  'detail' => 'Diferencia final: ' . $formatMoney((float)$esfDiffFinalActual),
];
$balanceItemsDiag[] = [
  'label' => 'Cambios estructurales relevantes',
  'level' => $balanceStructureCriticalRows > 0 ? 'rojo' : ($balanceStructureWarningRows > 0 ? 'amarillo' : 'verde'),
  'detail' => 'Criticas: ' . (int)$balanceStructureCriticalRows . ' | Relevantes: ' . (int)$balanceStructureWarningRows,
];
$balanceItemsDiag[] = [
  'label' => 'Nivel de endeudamiento',
  'level' => $balanceDebtPctDiag === null ? 'amarillo' : ($balanceDebtPctDiag >= 80.0 ? 'rojo' : ($balanceDebtPctDiag >= 65.0 ? 'amarillo' : 'verde')),
  'detail' => 'Pasivo / Activo: ' . ($balanceDebtPctDiag !== null ? number_format((float)$balanceDebtPctDiag, 2, ',', '.') . '%' : 'N/A'),
];
$balanceItemsDiag[] = [
  'label' => 'Respaldo patrimonial',
  'level' => $balanceEquityPctDiag === null ? 'amarillo' : ($balanceEquityPctDiag <= 0.0 ? 'rojo' : ($balanceEquityPctDiag < 20.0 ? 'amarillo' : 'verde')),
  'detail' => 'Patrimonio / Activo: ' . ($balanceEquityPctDiag !== null ? number_format((float)$balanceEquityPctDiag, 2, ',', '.') . '%' : 'N/A'),
];
$balanceTopAbsLabelDiag = is_array($balanceHorizontalTopAbs) ? (string)($balanceHorizontalTopAbs['nombre'] ?? 'grupo principal') : 'grupo principal';
$balanceTopAbsValueDiag = is_array($balanceHorizontalTopAbs) ? (float)($balanceHorizontalTopAbs['variacion_absoluta'] ?? 0.0) : 0.0;
$balanceParagraphsDiag = [
  'En el corte actual, el total de activos asciende a ' . $formatMoney($balanceTotalActivoDiag) . ' frente a ' . $formatMoney((float)($esfComparar['total_activo'] ?? 0.0)) . ' en el anio comparado, con variacion de ' . number_format((float)($balanceSummary['variacion_relativa_pct'] ?? 0.0), 2, ',', '.') . '%.',
  'La estructura muestra un endeudamiento de ' . ($balanceDebtPctDiag !== null ? number_format((float)$balanceDebtPctDiag, 2, ',', '.') . '%' : 'N/A') . ' y un respaldo patrimonial de ' . ($balanceEquityPctDiag !== null ? number_format((float)$balanceEquityPctDiag, 2, ',', '.') . '%' : 'N/A') . '.',
  'En analisis horizontal, el mayor cambio absoluto se observa en ' . $balanceTopAbsLabelDiag . ' por ' . $formatMoney($balanceTopAbsValueDiag) . ', por lo que conviene validar su soporte y clasificacion.',
];
$balanceDiagnostic = $buildModuleDiagnostic($balanceItemsDiag, $balanceParagraphsDiag);

$resultadoUtilAntesImpAcum = $resultadoFindAcum($resultadoByCode, ['UTIL_ANTES_IMP']);
$resultadoImpuestoAcumDiag = $resultadoFindAcum($resultadoByCode, ['IMP_GANAN']);
$resultadoGastoNoOpPctDiag = abs($resultadoIngTotAcum) > 0.000001 ? (($resultadoDebugGastosNoOpAcum / $resultadoIngTotAcum) * 100.0) : null;
$resultadoItemsDiag = [];
$resultadoItemsDiag[] = [
  'label' => 'Utilidad neta acumulada',
  'level' => $resultadoUtilNetaAcum < 0.0 ? 'rojo' : ($resultadoUtilNetaAcum < 50000000.0 ? 'amarillo' : 'verde'),
  'detail' => 'Utilidad neta: ' . $formatMoney((float)$resultadoUtilNetaAcum),
];
$resultadoItemsDiag[] = [
  'label' => 'Margen neto',
  'level' => $resultadoMargenNeto === null ? 'amarillo' : ($resultadoMargenNeto < 0.0 ? 'rojo' : ($resultadoMargenNeto < 5.0 ? 'amarillo' : 'verde')),
  'detail' => 'Margen neto sobre ingresos: ' . ($resultadoMargenNeto !== null ? number_format((float)$resultadoMargenNeto, 2, ',', '.') . '%' : 'N/A'),
];
$resultadoItemsDiag[] = [
  'label' => 'Peso de gastos no operacionales',
  'level' => $resultadoGastoNoOpPctDiag === null ? 'amarillo' : ($resultadoGastoNoOpPctDiag >= 20.0 ? 'rojo' : ($resultadoGastoNoOpPctDiag >= 12.0 ? 'amarillo' : 'verde')),
  'detail' => 'Gastos no operacionales / Ingresos totales: ' . ($resultadoGastoNoOpPctDiag !== null ? number_format((float)$resultadoGastoNoOpPctDiag, 2, ',', '.') . '%' : 'N/A'),
];
$resultadoItemsDiag[] = [
  'label' => 'Aplicacion de impuesto',
  'level' => ($resultadoUtilAntesImpAcum > 0.0 && $resultadoImpuestoAcumDiag <= 0.0) ? 'amarillo' : 'verde',
  'detail' => 'Impuesto usado: ' . $formatMoney((float)$resultadoImpuestoAcumDiag),
];
$resultadoTopAbsLabelDiag = is_array($resultadoComparativeTopAbs) ? (string)($resultadoComparativeTopAbs['label'] ?? 'linea principal') : 'linea principal';
$resultadoTopAbsValueDiag = is_array($resultadoComparativeTopAbs) ? (float)($resultadoComparativeTopAbs['variacion_abs'] ?? 0.0) : 0.0;
$resultadoParagraphsDiag = [
  'El estado de resultados presenta ingresos acumulados por ' . $formatMoney((float)$resultadoIngTotAcum) . ' y utilidad neta de ' . $formatMoney((float)$resultadoUtilNetaAcum) . ' para el periodo seleccionado.',
  'La estructura operativa deja un margen operativo de ' . ($resultadoMargenOp !== null ? number_format((float)$resultadoMargenOp, 2, ',', '.') . '%' : 'N/A') . ' y un margen neto de ' . ($resultadoMargenNeto !== null ? number_format((float)$resultadoMargenNeto, 2, ',', '.') . '%' : 'N/A') . '.',
  'En comparativo anual, la mayor variacion absoluta se concentra en ' . $resultadoTopAbsLabelDiag . ' por ' . $formatMoney($resultadoTopAbsValueDiag) . '; esta linea debe ser explicada en el informe ejecutivo.',
];
$resultadoDiagnostic = $buildModuleDiagnostic($resultadoItemsDiag, $resultadoParagraphsDiag);

$patrimonioSaldoInicialDiag = (float)($patrimonioSummary['saldo_inicial'] ?? 0.0);
$patrimonioAumentosDiag = (float)($patrimonioSummary['aumentos'] ?? 0.0);
$patrimonioDisminucionesDiag = (float)($patrimonioSummary['disminuciones'] ?? 0.0);
$patrimonioSaldoFinalDiag = (float)($patrimonioSummary['saldo_final'] ?? 0.0);
$patrimonioVariacionPctDiag = $patrimonioSummary['variacion_pct'] ?? null;
$patrimonioCambioNetoDiag = $patrimonioAumentosDiag - $patrimonioDisminucionesDiag;
$patrimonioItemsDiag = [];
$patrimonioItemsDiag[] = [
  'label' => 'Saldo final de patrimonio',
  'level' => $patrimonioSaldoFinalDiag <= 0.0 ? 'rojo' : 'verde',
  'detail' => 'Saldo final: ' . $formatMoney($patrimonioSaldoFinalDiag),
];
$patrimonioItemsDiag[] = [
  'label' => 'Flujo neto de patrimonio (aumentos - disminuciones)',
  'level' => $patrimonioCambioNetoDiag < 0.0 ? (abs($patrimonioCambioNetoDiag) > ($patrimonioSaldoInicialDiag * 0.1) ? 'rojo' : 'amarillo') : 'verde',
  'detail' => 'Cambio neto del periodo: ' . $formatMoney($patrimonioCambioNetoDiag),
];
$patrimonioItemsDiag[] = [
  'label' => 'Variaciontual patrimonial',
  'level' => $patrimonioVariacionPctDiag === null ? 'amarillo' : (((float)$patrimonioVariacionPctDiag < -10.0) ? 'rojo' : (((float)$patrimonioVariacionPctDiag < 0.0) ? 'amarillo' : 'verde')),
  'detail' => 'Variacion: ' . ($patrimonioVariacionPctDiag !== null ? number_format((float)$patrimonioVariacionPctDiag, 2, ',', '.') . '%' : 'N/A'),
];
$patrimonioParagraphsDiag = [
  'El patrimonio cierra en ' . $formatMoney($patrimonioSaldoFinalDiag) . ' frente a un saldo inicial de ' . $formatMoney($patrimonioSaldoInicialDiag) . '.',
  'Durante el periodo se registran aumentos por ' . $formatMoney($patrimonioAumentosDiag) . ' y disminuciones por ' . $formatMoney($patrimonioDisminucionesDiag) . ', para un cambio neto de ' . $formatMoney($patrimonioCambioNetoDiag) . '.',
  'La variaciontual total del patrimonio es ' . ($patrimonioVariacionPctDiag !== null ? number_format((float)$patrimonioVariacionPctDiag, 2, ',', '.') . '%' : 'N/A') . '; revisar componentes con mayor impacto para sustentar la decision gerencial.',
];
$patrimonioDiagnostic = $buildModuleDiagnostic($patrimonioItemsDiag, $patrimonioParagraphsDiag);

$flujoEstadoDiag = strtoupper(trim((string)($flujoCajaSummary['estado_conciliacion'] ?? 'REVISAR')));
$flujoConcMaxPctDiag = (float)($flujoCajaSummary['conciliacion_max_pct'] ?? 0.0);
$flujoOpDirectoDiag = (float)($flujoCajaSummary['flujo_operacion_directo'] ?? 0.0);
$flujoOpIndirectoDiag = (float)($flujoCajaSummary['flujo_operacion_indirecto'] ?? 0.0);
$flujoInversionDiag = (float)($flujoCajaSummary['flujo_inversion'] ?? 0.0);
$flujoFinDiag = (float)($flujoCajaSummary['flujo_financiacion'] ?? 0.0);
$flujoVariacionDiag = (float)($flujoCajaSummary['variacion_efectivo'] ?? 0.0);
$flujoConcDirectaDiag = (float)($flujoCajaSummary['conciliacion_directa'] ?? 0.0);
$flujoConcIndirectaDiag = (float)($flujoCajaSummary['conciliacion_indirecta'] ?? 0.0);
$flujoConcDirectaPctDiag = (float)($flujoCajaSummary['conciliacion_directa_pct'] ?? (abs($flujoVariacionDiag) > 0.000001 ? (abs($flujoConcDirectaDiag) / abs($flujoVariacionDiag)) * 100.0 : 0.0));
$flujoConcIndirectaPctDiag = (float)($flujoCajaSummary['conciliacion_indirecta_pct'] ?? (abs($flujoVariacionDiag) > 0.000001 ? (abs($flujoConcIndirectaDiag) / abs($flujoVariacionDiag)) * 100.0 : 0.0));
$flujoCoberturaInvDiag = $flujoOpIndirectoDiag + $flujoFinDiag;
$flujoOperacionMasFinDiag = (float)($flujoCajaSummary['operacion_mas_financiacion'] ?? $flujoCoberturaInvDiag);
$flujoInversionRequeridaDiag = (float)($flujoCajaSummary['inversion_requerida'] ?? max(0.0, abs(min(0.0, $flujoInversionDiag))));
$flujoCoberturaInvPctDiag = $flujoCajaSummary['cobertura_inversion_pct'] ?? ($flujoInversionRequeridaDiag > 0.000001 ? ($flujoOperacionMasFinDiag / $flujoInversionRequeridaDiag) * 100.0 : null);
$flujoBrechaInversionDiag = (float)($flujoCajaSummary['brecha_inversion'] ?? max(0.0, $flujoInversionRequeridaDiag - max(0.0, $flujoOperacionMasFinDiag)));
$flujoCajaLibrePostInvDiag = (float)($flujoCajaSummary['caja_libre_post_inversion'] ?? ($flujoOpIndirectoDiag + $flujoInversionDiag));
$flujoNecesidadFinDiag = (float)($flujoCajaSummary['necesidad_financiamiento'] ?? max(0.0, -$flujoCajaLibrePostInvDiag));
$flujoGapMetodoOperativoDiag = $flujoOpDirectoDiag - $flujoOpIndirectoDiag;
$flujoNetoPeriodoDirectoDiag = $flujoOpDirectoDiag + $flujoInversionDiag + $flujoFinDiag;
$flujoNetoPeriodoIndirectoDiag = $flujoOpIndirectoDiag + $flujoInversionDiag + $flujoFinDiag;
$flujoCapacidadSoloFlujoDiag = max(0.0, $flujoOpIndirectoDiag);
$flujoPuedeInvertirSoloFlujoDiag = $flujoInversionRequeridaDiag <= 0.000001
  ? true
  : ($flujoCapacidadSoloFlujoDiag + 0.01 >= $flujoInversionRequeridaDiag);
$flujoCapacidadConFinDiag = max(0.0, $flujoOperacionMasFinDiag);
$flujoPuedeInvertirConFinDiag = $flujoInversionRequeridaDiag <= 0.000001
  ? true
  : ($flujoCapacidadConFinDiag + 0.01 >= $flujoInversionRequeridaDiag);
$flujoDeudaAdicionalMinDiag = max(0.0, $flujoInversionRequeridaDiag - $flujoCapacidadConFinDiag);
$flujoRequiereDeudaAdicionalDiag = $flujoDeudaAdicionalMinDiag > 0.01;
$flujoVarCxCDiag = (float)($flujoCajaMetrics['variacion_cxc'] ?? 0.0);
$flujoVarInventariosDiag = (float)($flujoCajaMetrics['variacion_inventarios'] ?? 0.0);
$flujoVarCxPDiag = (float)($flujoCajaMetrics['variacion_cxp'] ?? 0.0);
$flujoVarObligPropDiag = (float)($flujoCajaMetrics['variacion_obligaciones_propietarios'] ?? 0.0);
$flujoPasivoCorrienteDiag = (float)($esfActual['pasivo_corriente'] ?? 0.0);
$flujoCapitalTrabajoDiag = (float)($esfActual['activo_corriente'] ?? 0.0) - $flujoPasivoCorrienteDiag;
$flujoDriversDiag = [
  [
    'codigo' => '13',
    'cuenta' => 'Cuentas por cobrar (13)',
    'variacion' => $flujoVarCxCDiag,
    'impacto_caja' => -$flujoVarCxCDiag,
    'regla' => 'si aumenta la cartera, consume caja',
  ],
  [
    'codigo' => '14',
    'cuenta' => 'Inventarios (14)',
    'variacion' => $flujoVarInventariosDiag,
    'impacto_caja' => -$flujoVarInventariosDiag,
    'regla' => 'si aumenta inventario, consume caja',
  ],
  [
    'codigo' => '22/23/24/25/26/28',
    'cuenta' => 'Cuentas por pagar (22/23/24/25/26/28)',
    'variacion' => $flujoVarCxPDiag,
    'impacto_caja' => $flujoVarCxPDiag,
    'regla' => 'si aumenta cuentas por pagar, mejora caja temporalmente',
  ],
];
$flujoTopDriverDiag = null;
foreach ($flujoDriversDiag as $driverRow) {
  if (!is_array($driverRow)) {
    continue;
  }
  if ($flujoTopDriverDiag === null || abs((float)($driverRow['impacto_caja'] ?? 0.0)) > abs((float)($flujoTopDriverDiag['impacto_caja'] ?? 0.0))) {
    $flujoTopDriverDiag = $driverRow;
  }
}
$flujoConfiabilidadLabelDiag = $flujoEstadoDiag === 'CUADRADO' ? 'ALTA' : ($flujoEstadoDiag === 'PARCIAL' ? 'MEDIA' : 'BAJA (en flujo)');
$flujoConfiabilidadTextDiag = $flujoEstadoDiag === 'CUADRADO'
  ? 'Balance y flujo concilian. La lectura de caja es consistente.'
  : 'El balance puede estar cuadrado, pero la conciliacion del flujo no cierra todavia. Hay que depurar clasificacion y variaciones de capital de trabajo.';
$flujoTopDriverTextDiag = 'Sin driver dominante.';
if (is_array($flujoTopDriverDiag)) {
  $impactoTop = (float)($flujoTopDriverDiag['impacto_caja'] ?? 0.0);
  $direccionTop = $impactoTop < 0.0 ? 'consumio' : 'aporto';
  $flujoTopDriverTextDiag = (string)($flujoTopDriverDiag['cuenta'] ?? 'Cuenta') . ': variacion ' . $formatMoney((float)($flujoTopDriverDiag['variacion'] ?? 0.0)) . ', impacto de caja ' . $direccionTop . ' ' . $formatMoney(abs($impactoTop)) . '.';
}

$resultadoMainField = $resultadoIsMonthlyView ? 'acum_resultado' : 'quarter_resultado';
$resultadoDimensionByCode = [
  'ING_OP' => 'ingresos_operacionales',
  'UTIL_OP' => 'margen',
  'EGRESOS_OP' => 'gastos',
  'INTERESES_DEUDA' => 'financiacion',
  'UTIL_NETA' => 'utilidad_final',
];
$resultadoLabelByCode = [
  'ING_OP' => 'Ingresos operacionales',
  'UTIL_OP' => 'Utilidad operacional (pesos)',
  'EGRESOS_OP' => 'Costos y gastos operacionales',
  'INTERESES_DEUDA' => 'Financiacion (intereses)',
  'UTIL_NETA' => 'Utilidad final',
];
$resultadoSemaforoBadge = static function (string $level): string {
  return match ($level) {
    'verde' => 'success',
    'amarillo' => 'warning',
    'rojo' => 'danger',
    default => 'secondary',
  };
};
$resultadoDimensionLabel = [
  'ingresos_operacionales' => 'ingresos operacionales',
  'margen' => 'margen',
  'gastos' => 'gastos',
  'financiacion' => 'financiacion',
  'utilidad_final' => 'utilidad final',
];
$resultadoBuildGerencialReading = static function (string $dimension, float $varPct) use ($resultadoDimensionLabel): array {
  $upIsGood = in_array($dimension, ['ingresos_operacionales', 'margen', 'utilidad_final'], true);
  $dimensionText = (string)($resultadoDimensionLabel[$dimension] ?? $dimension);
  $stable = abs($varPct) <= 3.0;
  if ($stable) {
    return ['lectura' => 'Estable frente al periodo comparado.', 'semaforo' => 'amarillo'];
  }
  if ($upIsGood) {
    if ($varPct > 0) {
      return ['lectura' => 'Mejora en ' . $dimensionText . ' frente al comparativo.', 'semaforo' => 'verde'];
    }
    return ['lectura' => 'Deterioro en ' . $dimensionText . '; requiere accion correctiva.', 'semaforo' => 'rojo'];
  }
  if ($varPct < 0) {
    return ['lectura' => 'Mejora por contencion de ' . $dimensionText . '.', 'semaforo' => 'verde'];
  }
  return ['lectura' => 'Presion al alza en ' . $dimensionText . '; vigilar estructura.', 'semaforo' => 'rojo'];
};

$resultadoVerticalGerencialRows = [];
$resultadoHorizontalGerencialRows = [];
$ingActualMain = (float)($resultadoByCode['ING_TOTAL'][$resultadoMainField] ?? 0.0);
$ingCompararMain = (float)($resultadoCompareByCode['ING_TOTAL'][$resultadoMainField] ?? 0.0);
foreach (['ING_OP', 'UTIL_OP', 'EGRESOS_OP', 'INTERESES_DEUDA', 'UTIL_NETA'] as $keyCode) {
  $actualRow = (array)($resultadoByCode[$keyCode] ?? []);
  $compareRow = (array)($resultadoCompareByCode[$keyCode] ?? []);
  $actual = $resultadoHasPeriod($keyCode, $resultadoMonthlyRows, $resultadoMainField) ? (float)($actualRow[$resultadoMainField] ?? 0.0) : null;
  $compare = $resultadoHasPeriod($keyCode, $resultadoCompareMonthlyRows, $resultadoMainField) ? (float)($compareRow[$resultadoMainField] ?? 0.0) : null;
  $verticalPrev = $compare !== null && abs($ingCompararMain) > 0.000001 ? (($compare / $ingCompararMain) * 100.0) : null;
  $verticalAct = $actual !== null && abs($ingActualMain) > 0.000001 ? (($actual / $ingActualMain) * 100.0) : null;
  $varAbs = $actual !== null && $compare !== null ? $actual - $compare : null;
  $varPct = $varAbs !== null && abs($compare) > 0.000001 ? (($varAbs / abs($compare)) * 100.0) : null;
  $tendencia = $varAbs === null ? 'Sin comparativo' : (($varPct === null || abs($varPct) <= 3.0) ? 'Estable' : ($varPct > 0 ? 'Alza' : 'Baja'));
  $dimension = (string)($resultadoDimensionByCode[$keyCode] ?? 'general');
  $read = $varPct === null
    ? ['lectura'=>$varAbs === null ? 'Sin informacion suficiente para comparar estos periodos.' : 'Base anterior cero; revisar la variacion en pesos.', 'semaforo'=>'amarillo']
    : $resultadoBuildGerencialReading($dimension, $varPct);

  $resultadoVerticalGerencialRows[] = [
    'cuenta' => (string)($resultadoLabelByCode[$keyCode] ?? $keyCode),
    'prev' => $compare,
    'actual' => $actual,
    'vert_prev' => $verticalPrev,
    'vert_actual' => $verticalAct,
    'var_abs' => $varAbs,
    'var_pct' => $varPct,
    'lectura' => (string)($read['lectura'] ?? ''),
    'semaforo' => (string)($read['semaforo'] ?? 'amarillo'),
  ];
  $resultadoHorizontalGerencialRows[] = [
    'cuenta' => (string)($resultadoLabelByCode[$keyCode] ?? $keyCode),
    'prev' => $compare,
    'actual' => $actual,
    'var_abs' => $varAbs,
    'var_pct' => $varPct,
    'tendencia' => $tendencia,
    'lectura' => (string)($read['lectura'] ?? ''),
    'semaforo' => (string)($read['semaforo'] ?? 'amarillo'),
  ];
}
$flujoDriversOrdenadosDiag = $flujoDriversDiag;
usort($flujoDriversOrdenadosDiag, static function (array $a, array $b): int {
  $impactoA = abs((float)($a['impacto_caja'] ?? 0.0));
  $impactoB = abs((float)($b['impacto_caja'] ?? 0.0));
  if ($impactoA === $impactoB) {
    return 0;
  }
  return $impactoA > $impactoB ? -1 : 1;
});
$flujoDriversTop3Diag = [];
foreach ($flujoDriversOrdenadosDiag as $driverRow) {
  $impactoAbs = abs((float)($driverRow['impacto_caja'] ?? 0.0));
  if ($impactoAbs <= 0.01) {
    continue;
  }
  $codigoDriver = strtoupper(trim((string)($driverRow['codigo'] ?? '')));
  $argumento = 'Este rubro explica una parte relevante de la variacion de caja del periodo.';
  $accion = 'Validar clasificacion, soporte y tendencia trimestral.';
  $responsable = 'Direccion Financiera';
  $diasObjetivo = 30;
  if ($codigoDriver === '13') {
    $argumento = 'Cuando sube cartera, la utilidad puede verse bien pero la caja real baja porque aun no se recauda.';
    $accion = 'Acelerar recaudo, depurar cartera vencida y revisar politica de credito/cobranza.';
    $responsable = 'Lider de Cartera';
    $diasObjetivo = 30;
  } elseif ($codigoDriver === '14') {
    $argumento = 'Cuando sube inventario, se inmoviliza efectivo y se reduce liquidez operativa.';
    $accion = 'Ajustar compras a rotacion real, depurar lentos/obsoletos y controlar sobrestock.';
    $responsable = 'Jefatura de Operaciones/Compras';
    $diasObjetivo = 45;
  } elseif ($codigoDriver === '22/23/24/25/26/28') {
    $argumento = 'Cuentas por pagar alivian caja en el corto plazo, pero si bajan fuerte generan salida inmediata de efectivo.';
    $accion = 'Negociar plazos con proveedores y alinear calendario de pagos con recaudo.';
    $responsable = 'Tesoreria y Compras';
    $diasObjetivo = 30;
  }
  $driverRow['argumento'] = $argumento;
  $driverRow['accion'] = $accion;
  $driverRow['responsable'] = $responsable;
  $driverRow['dias_objetivo'] = $diasObjetivo;
  $flujoDriversTop3Diag[] = $driverRow;
  if (count($flujoDriversTop3Diag) >= 3) {
    break;
  }
}
$flujoAccionRapidaDiag = 'Accion sugerida: revisar primero el driver de mayor impacto, confirmar su clasificacion contable y volver a ejecutar el corte.';
if ($flujoEstadoDiag === 'CUADRADO') {
  $flujoAccionRapidaDiag = 'Accion sugerida: usar esta base para decision financiera y seguimiento mensual de capital de trabajo.';
}
$flujoChecklistDiag = [];
if ($flujoEstadoDiag !== 'CUADRADO') {
  $flujoChecklistDiag[] = 'Conciliacion metodo directo: diferencia ' . $formatMoney($flujoConcDirectaDiag) . ' (' . number_format((float)$flujoConcDirectaPctDiag, 2, ',', '.') . '%).';
  $flujoChecklistDiag[] = 'Conciliacion metodo indirecto: diferencia ' . $formatMoney($flujoConcIndirectaDiag) . ' (' . number_format((float)$flujoConcIndirectaPctDiag, 2, ',', '.') . '%).';
  if ($flujoVarCxCDiag > 0.0) {
    $flujoChecklistDiag[] = 'Cartera (cuentas por cobrar) aumenta ' . $formatMoney($flujoVarCxCDiag) . ': consume caja operativa.';
  }
  if ($flujoVarInventariosDiag > 0.0) {
    $flujoChecklistDiag[] = 'Inventarios aumentan ' . $formatMoney($flujoVarInventariosDiag) . ': inmoviliza efectivo.';
  }
  if ($flujoVarCxPDiag < 0.0) {
    $flujoChecklistDiag[] = 'Cuentas por pagar disminuyen ' . $formatMoney($flujoVarCxPDiag) . ': se pagaron obligaciones y sale caja.';
  }
  if (abs($flujoGapMetodoOperativoDiag) > max(1.0, abs($flujoOpIndirectoDiag) * 0.25)) {
    $flujoChecklistDiag[] = 'Brecha entre metodo directo e indirecto en operacion: ' . $formatMoney($flujoGapMetodoOperativoDiag) . '. Revisar clasificacion de partidas no caja y capital de trabajo.';
  }
  if ($flujoChecklistDiag === []) {
    $flujoChecklistDiag[] = 'Revisar detalle de capital de trabajo (13, 14, 22/23/24/25/26/28) y validacion de cuentas no caja.';
  }
}
$flujoItemsDiag = [];
$flujoItemsDiag[] = [
  'label' => 'Conciliacion del flujo de caja',
  'level' => $flujoEstadoDiag === 'CUADRADO' ? 'verde' : ($flujoEstadoDiag === 'PARCIAL' ? 'amarillo' : 'rojo'),
  'detail' => 'Estado: ' . ($flujoEstadoDiag !== '' ? $flujoEstadoDiag : 'REVISAR') . ' | Max: ' . number_format($flujoConcMaxPctDiag, 2, ',', '.') . '% | Directo: ' . number_format($flujoConcDirectaPctDiag, 2, ',', '.') . '% | Indirecto: ' . number_format($flujoConcIndirectaPctDiag, 2, ',', '.') . '%',
];
$flujoItemsDiag[] = [
  'label' => 'Capacidad operativa de caja',
  'level' => ($flujoOpDirectoDiag <= 0.0 && $flujoOpIndirectoDiag <= 0.0) ? 'rojo' : (($flujoOpDirectoDiag <= 0.0 || $flujoOpIndirectoDiag <= 0.0) ? 'amarillo' : 'verde'),
  'detail' => 'Operacion directo: ' . $formatMoney($flujoOpDirectoDiag) . ' | indirecto: ' . $formatMoney($flujoOpIndirectoDiag) . ' | Brecha: ' . $formatMoney($flujoGapMetodoOperativoDiag),
];
$flujoItemsDiag[] = [
  'label' => 'Cobertura de inversion con operacion + financiacion',
  'level' => ($flujoInversionDiag < 0.0 && $flujoOperacionMasFinDiag < $flujoInversionRequeridaDiag) ? 'rojo' : (($flujoInversionDiag < 0.0 && $flujoOperacionMasFinDiag < $flujoInversionRequeridaDiag * 1.15) ? 'amarillo' : 'verde'),
  'detail' => 'Operacion + financiacion: ' . $formatMoney($flujoOperacionMasFinDiag) . ' | Inversion requerida: ' . $formatMoney($flujoInversionRequeridaDiag) . ' | Cobertura: ' . ($flujoCoberturaInvPctDiag !== null ? number_format((float)$flujoCoberturaInvPctDiag, 2, ',', '.') . '%' : 'N/A'),
];
$flujoItemsDiag[] = [
  'label' => 'Necesidad de deuda adicional para cubrir inversion',
  'level' => $flujoRequiereDeudaAdicionalDiag ? ($flujoDeudaAdicionalMinDiag > max(1.0, abs($flujoOpIndirectoDiag) * 0.30) ? 'rojo' : 'amarillo') : 'verde',
  'detail' => 'Requiere deuda adicional: ' . ($flujoRequiereDeudaAdicionalDiag ? 'SI' : 'NO') . ' | Deuda adicional estimada: ' . $formatMoney($flujoDeudaAdicionalMinDiag) . ' | Caja libre post inversion: ' . $formatMoney($flujoCajaLibrePostInvDiag),
];
$flujoItemsDiag[] = [
  'label' => 'Variacion real de efectivo',
  'level' => $flujoVariacionDiag < 0.0 ? 'amarillo' : 'verde',
  'detail' => 'Variacion real: ' . $formatMoney($flujoVariacionDiag),
];
$flujoItemsDiag[] = [
  'label' => 'Lectura capital de trabajo vs caja de inversion',
  'level' => ($flujoCapitalTrabajoDiag > 0.0 && $flujoCajaLibrePostInvDiag < 0.0) ? 'amarillo' : 'verde',
  'detail' => 'Capital de trabajo (ESF): ' . $formatMoney($flujoCapitalTrabajoDiag)
    . ' | Caja libre post inversion (flujo): ' . $formatMoney($flujoCajaLibrePostInvDiag)
    . ' | Son metricas distintas: stock de corto plazo vs flujo real del periodo.',
];
$flujoItemsDiag[] = [
  'label' => 'Pasivo administrado de propietarios (2815)',
  'level' => 'verde',
  'detail' => 'Variacion 2815: ' . $formatMoney($flujoVarObligPropDiag) . ' | Se reporta para trazabilidad y no se usa como deuda de financiacion en capacidad de inversion.',
];
$flujoParagraphsDiag = [
  'Lectura en dos metodos: el directo explica cobros/pagos reales del periodo, y el indirecto parte de la utilidad neta y la ajusta por partidas no caja y capital de trabajo.',
  'Metodo directo (flujo neto) = Operacion directo + Inversion + Financiacion = ' . $formatMoney($flujoNetoPeriodoDirectoDiag) . '. Metodo indirecto (flujo neto) = Operacion indirecto + Inversion + Financiacion = ' . $formatMoney($flujoNetoPeriodoIndirectoDiag) . '.',
  'Capital de trabajo (ESF) y capacidad de inversion (flujo) no son lo mismo. El capital de trabajo es una foto de cierre (Activo corriente - Pasivo corriente), mientras la capacidad de inversion depende del efectivo realmente generado y disponible en el periodo.',
  'Para socios y junta: la caja libre despues de inversion es ' . $formatMoney($flujoCajaLibrePostInvDiag) . '. Si este valor es negativo, la operacion no alcanza para sostener inversion sin deuda/aportes adicionales.',
  'La 2815 (obligaciones con propietarios por recaudos administrados) se considera pasivo transitorio de terceros: se monitorea como trazabilidad, pero no se toma como fuente de financiacion propia.',
  'Capacidad de inversion con flujo propio: ' . ($flujoPuedeInvertirSoloFlujoDiag ? 'SI' : 'NO') . '. Deuda adicional estimada para cerrar inversion: ' . $formatMoney($flujoDeudaAdicionalMinDiag) . '.',
  'Variacion real de efectivo: ' . $formatMoney($flujoVariacionDiag) . '. Cobertura de inversion (operacion + financiacion / inversion requerida): ' . ($flujoCoberturaInvPctDiag !== null ? number_format((float)$flujoCoberturaInvPctDiag, 2, ',', '.') . '%' : 'N/A') . '.',
];
if ($flujoEstadoDiag !== 'CUADRADO') {
  $flujoParagraphsDiag[] = 'Estado ' . ($flujoEstadoDiag !== '' ? $flujoEstadoDiag : 'REVISAR') . ': depurar primero conciliacion de metodos, luego capital de trabajo y finalmente clasificacion de partidas no caja.';
}
$flujoDiagnostic = $buildModuleDiagnostic($flujoItemsDiag, $flujoParagraphsDiag);

$notasItemsDiag = [];
$notasItemsDiag[] = [
  'label' => 'Cobertura de notas en el periodo',
  'level' => $noteStatusGlobalTotal > 0 ? 'verde' : 'rojo',
  'detail' => 'Notas registradas: ' . (int)$noteStatusGlobalTotal,
];
$notasItemsDiag[] = [
  'label' => 'Notas pendientes',
  'level' => (int)($noteStatusGlobalCounters['pending'] ?? 0) > 0 ? 'rojo' : 'verde',
  'detail' => 'Pendientes: ' . (int)($noteStatusGlobalCounters['pending'] ?? 0),
];
$notasItemsDiag[] = [
  'label' => 'Notas parciales por variables',
  'level' => (int)($noteStatusGlobalCounters['partial'] ?? 0) > 0 ? 'amarillo' : 'verde',
  'detail' => 'Parciales: ' . (int)($noteStatusGlobalCounters['partial'] ?? 0) . ' | OK: ' . (int)($noteStatusGlobalCounters['ok'] ?? 0),
];
$notasParagraphsDiag = [
  'Las notas son el soporte narrativo y tecnico de las cifras; deben cerrar con texto validado y variables resueltas para evitar observaciones externas.',
  'En este periodo se registran ' . (int)$noteStatusGlobalTotal . ' notas: ' . (int)($noteStatusGlobalCounters['ok'] ?? 0) . ' en estado OK, ' . (int)($noteStatusGlobalCounters['partial'] ?? 0) . ' parciales y ' . (int)($noteStatusGlobalCounters['pending'] ?? 0) . ' pendientes.',
  'La prioridad de cierre debe enfocarse en notas pendientes y luego en parciales, manteniendo trazabilidad entre cuenta, variacion y explicacion.',
];
$notasDiagnostic = $buildModuleDiagnostic($notasItemsDiag, $notasParagraphsDiag);

$indicadoresTotalDiag = (int)($indicadoresSummary['indicadores'] ?? 0);
$indicadoresConValorDiag = (int)($indicadoresSummary['con_valor'] ?? 0);
$indicadoresSinValorDiag = (int)($indicadoresSummary['sin_valor'] ?? 0);
$indicadoresConMetaDiag = (int)($indicadoresSummary['con_meta'] ?? 0);
$indicadoresValorPctDiag = $indicadoresTotalDiag > 0 ? (($indicadoresConValorDiag / $indicadoresTotalDiag) * 100.0) : null;
$indicadoresMetaPctDiag = $indicadoresTotalDiag > 0 ? (($indicadoresConMetaDiag / $indicadoresTotalDiag) * 100.0) : null;
$indicadoresRiskCountDiag = count($indicadoresRisks);
$indicadoresStrengthCountDiag = count($indicadoresStrengths);
$indicadoresStateToLevel = static function ($state): string {
  $safe = strtolower(trim((string)$state));
  if ($safe === 'riesgo') {
    return 'rojo';
  }
  if ($safe === 'observacion') {
    return 'amarillo';
  }
  return 'verde';
};
$indicadoresItemsDiag = [];
$indicadoresItemsDiag[] = [
  'label' => 'Cobertura de indicadores con valor',
  'level' => $indicadoresValorPctDiag === null ? 'amarillo' : ($indicadoresValorPctDiag < 70.0 ? 'rojo' : ($indicadoresValorPctDiag < 90.0 ? 'amarillo' : 'verde')),
  'detail' => 'Cobertura: ' . ($indicadoresValorPctDiag !== null ? number_format((float)$indicadoresValorPctDiag, 2, ',', '.') . '%' : 'N/A') . ' | Sin valor: ' . $indicadoresSinValorDiag,
];
$indicadoresItemsDiag[] = [
  'label' => 'Cobertura de metas',
  'level' => $indicadoresMetaPctDiag === null ? 'amarillo' : ($indicadoresMetaPctDiag < 50.0 ? 'amarillo' : 'verde'),
  'detail' => 'Con meta: ' . $indicadoresConMetaDiag . ' de ' . $indicadoresTotalDiag,
];
$indicadoresItemsDiag[] = [
  'label' => 'Balance riesgos vs fortalezas',
  'level' => $indicadoresRiskCountDiag > max(2, $indicadoresStrengthCountDiag) ? 'rojo' : ($indicadoresRiskCountDiag > 0 ? 'amarillo' : 'verde'),
  'detail' => 'Riesgos: ' . $indicadoresRiskCountDiag . ' | Fortalezas: ' . $indicadoresStrengthCountDiag,
];
if (is_array($indicadoresDiasDiag)) {
  $diasValor = (float)($indicadoresDiasDiag['valor'] ?? 0.0);
  $diasCodigo = (string)($indicadoresDiasDiag['codigo'] ?? 'DIAS_CARTERA');
  $indicadoresItemsDiag[] = [
    'label' => 'Dias de cartera (contexto de lectura)',
    'level' => $indicadoresStateToLevel((string)($indicadoresDiasDiag['estado'] ?? 'observacion')),
    'detail' => 'Valor: ' . number_format($diasValor, 2, ',', '.') . ' dias'
      . ' | Formula: ' . $resolveIndicadorFormula($diasCodigo, $indicadoresRowsByCode)
      . ' | Base cartera: ' . $formatMoney($indicadoresCarteraBaseActual)
      . ' | Base ingresos op: ' . $formatMoney($indicadoresIngOpBaseActual),
  ];
}
$indicadoresParagraphsDiag = [
  'El modulo de indicadores traduce la base contable en senales para gestion: liquidez, rentabilidad, eficiencia y apalancamiento.',
  'Actualmente hay ' . $indicadoresConValorDiag . ' indicadores con valor sobre ' . $indicadoresTotalDiag . ', y ' . $indicadoresConMetaDiag . ' con meta definida para seguimiento.',
  'La lectura debe priorizar primero riesgos en rojo, luego amarillos, y finalmente contrastar fortalezas para definir acciones y metas del siguiente periodo.',
  'Nota de contexto: dias de cartera mide la relacion entre cartera e ingresos operativos; revisar composicion de la cuenta 13 cuando el resultado no refleje la realidad comercial.',
];
$indicadoresDiagnostic = $buildModuleDiagnostic($indicadoresItemsDiag, $indicadoresParagraphsDiag);
if($selectedModule==='indicadores'&&(string)($_GET['configuracion_metas']??'')==='1'){require __DIR__.'/configuracion_metas.php';return;}
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h($title); ?></title>
  <link href="<?php echo $h($url('finanzas/estados-financieros')); ?>?recurso=bootstrap-css&amp;v=5.3.3" rel="stylesheet">
  <?php if (!$isPrintView): ?>
    <style>
      main.container-fluid {
        max-width: none !important;
        width: 100% !important;
      }
      .flujo-top-cuentas-table {
        table-layout: fixed;
        width: 100%;
      }
      .flujo-top-cuentas-table th,
      .flujo-top-cuentas-table td {
        white-space: normal;
        word-break: break-word;
      }
    </style>
  <?php endif; ?>
  <?php if ($isPrintView): ?>
    <style>
      .screen-only {
        display: none !important;
      }

      @page {
        size: Letter;
        margin: 18mm 20mm 18mm 20mm;
      }

      body {
        font-family: "Cambria", "Times New Roman", Georgia, serif;
        color: #0f172a;
        font-size: 10.8pt;
        background: #eef2f7;
      }

      .print-report {
        border: 1px solid #d8e0ea;
        border-radius: 10px;
        box-shadow: 0 10px 24px rgba(15, 23, 42, .08);
        overflow: hidden;
      }

      .print-cover {
        border-bottom: 2px solid #0f2e59;
        padding-bottom: .75rem;
        margin-bottom: 1rem;
      }

      .print-company-name {
        font-size: 17pt;
        font-weight: 700;
        letter-spacing: .6px;
        color: #0f2e59;
      }

      .print-cover-title {
        text-transform: uppercase;
        letter-spacing: .8px;
        font-size: 13.5pt;
        color: #0f2e59;
      }

      .print-cover-subtitle {
        color: #334155;
        font-size: 9.7pt;
      }

      .print-cover-subtitle span {
        display: inline-block;
        margin: 0 .35rem;
      }

      .print-note-item {
        margin-bottom: .9rem;
        border: 1px solid #dde4ec;
        border-left: 4px solid #1d4f91;
        border-radius: 8px;
        padding: .65rem .75rem .45rem .75rem;
        page-break-inside: avoid;
      }

      .print-note-title {
        font-size: 12.2pt;
        font-weight: 700;
        margin: 0 0 .2rem 0;
        color: #0b2242;
      }

      .print-note-type {
        font-size: 8.8pt;
        text-transform: uppercase;
        letter-spacing: .25px;
        color: #64748b;
        margin-bottom: .25rem;
      }

      .print-note-item p {
        text-align: justify;
        line-height: 1.5;
        margin-bottom: .35rem;
      }

      .print-note-table th,
      .print-note-table td {
        font-size: 9.4pt;
        padding: .22rem .34rem;
      }

      .print-note-table th {
        white-space: nowrap;
      }

      .print-signatures {
        margin-top: 1.9rem;
      }

      .print-sign-line {
        border-top: 1px solid #0f172a;
        margin-top: 3.2rem;
        padding-top: .3rem;
      }

      @media print {
        body {
          background: #fff !important;
        }

        main.container {
          max-width: 100%;
          padding-top: 0 !important;
        }

        .screen-only {
          display: none !important;
        }

        .card {
          border: 0 !important;
          box-shadow: none !important;
        }

        .print-report {
          border: 0 !important;
          box-shadow: none !important;
          border-radius: 0 !important;
        }
      }
    </style>
  <?php endif; ?>
</head>

<body class="<?php echo $isPrintView ? 'bg-white' : 'bg-light'; ?>">
  <main class="<?php echo $isPrintView ? 'container py-4' : 'container-fluid px-4 py-4'; ?>">
    <?php if (!$isPrintView): ?>
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 m-0">
          <?php echo $h($title); ?>
          <?php if (!empty($buildStamp)): ?>
            <span class="badge text-bg-light border align-middle ms-2">build <?php echo $h((string)$buildStamp); ?></span>
          <?php endif; ?>
        </h1>
        <div class="d-flex gap-2 screen-only">
          <?php if ($selectedModule !== 'dividendos'): ?>
          <a
            class="btn btn-outline-primary btn-sm"
            href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&periodo_vista=<?php echo $h((string)$selectedPeriodView); ?>&vista=<?php echo $h((string)$selectedVisualView); ?>&income_profile=<?php echo $h((string)$selectedIncomeProfile); ?>&modulo=<?php echo $h((string)$selectedModule); ?><?php echo $isFinancialAnalysisNav ? '&nav=analisis' : ''; ?>&print=1"
            target="_blank"
          >Vista para PDF</a>
          <a
            class="btn btn-primary btn-sm"
            href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&periodo_vista=<?php echo $h((string)$selectedPeriodView); ?>&vista=<?php echo $h((string)$selectedVisualView); ?>&income_profile=<?php echo $h((string)$selectedIncomeProfile); ?>&modulo=<?php echo $h((string)$selectedModule); ?><?php echo $isFinancialAnalysisNav ? '&nav=analisis' : ''; ?>&print=1&auto_print=1"
            target="_blank"
          >Descargar/Imprimir PDF</a>
          <a
            class="btn btn-success btn-sm"
            id="btn-export-package-bank"
            href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&periodo_vista=<?php echo $h((string)$selectedPeriodView); ?>&vista=<?php echo $h((string)$selectedVisualView); ?>&modulo=balance&income_profile=niif&package_export=1&package_profile=niif#package-export-panel"
          >Exportar paquete PDF banco</a>
          <a
            class="btn btn-outline-success btn-sm"
            id="btn-export-package-gerencial"
            href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&periodo_vista=<?php echo $h((string)$selectedPeriodView); ?>&vista=<?php echo $h((string)$selectedVisualView); ?>&modulo=balance&income_profile=gerencial&package_export=1&package_profile=gerencial#package-export-panel"
          >Exportar paquete gerencial</a>

          <a class="btn btn-outline-primary btn-sm" href="<?php echo $h($url('finanzas/config/cuentas-perfil').'?' . http_build_query(['area_id'=>$selectedAreaId,'recaudos_area_id'=>$selectedCollectionAreaId??$selectedAreaId,'anio'=>$selectedYear,'mes'=>$selectedNavigationMonth,'income_profile'=>$selectedIncomeProfile])); ?>">Configuración de cuentas</a>
          <a
            class="btn btn-outline-dark btn-sm"
            href="<?php echo $h($url('finanzas/indicadores')); ?>?view=hoja&area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mes=<?php echo (int)$selectedNavigationMonth; ?>&mode=resultado&income_profile=<?php echo $h($selectedIncomeProfile); ?>"
          >Configurar indicadores y metas</a>
          <?php endif; ?>
          <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/dashboard') . '?' . http_build_query(['area_id' => (int)($selectedCollectionAreaId ?? $selectedAreaId), 'anio' => (int)$selectedYear, 'mes' => (int)$selectedNavigationMonth, 'income_profile' => $selectedIncomeProfile], '', '&', PHP_QUERY_RFC3986)); ?>">Volver al dashboard</a>
        </div>
      </div>
      <?php if ($packageExportView): ?>
        <div class="alert alert-info py-2 small screen-only">
          Modo paquete activo: usa el bloque <strong>Paquete PDF listo para exportar</strong> para abrir cada documento.
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <?php if ($isPrintView): ?>
      <div class="d-flex justify-content-end gap-2 mb-3 screen-only">
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Imprimir / Guardar PDF</button>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&periodo_vista=<?php echo $h((string)$selectedPeriodView); ?>&vista=<?php echo $h((string)$selectedVisualView); ?>&income_profile=<?php echo $h((string)$selectedIncomeProfile); ?>&modulo=<?php echo $h((string)$selectedModule); ?><?php echo $isFinancialAnalysisNav ? '&nav=analisis' : ''; ?>">Volver</a>
      </div>
    <?php endif; ?>

    <?php foreach ((array)($messages ?? []) as $message): ?>
      <div class="alert alert-success screen-only"><?php echo $h((string)$message); ?></div>
    <?php endforeach; ?>
    <?php foreach ((array)($errors ?? []) as $error): ?>
      <div class="alert alert-danger screen-only"><?php echo $h((string)$error); ?></div>
    <?php endforeach; ?>
    <?php if ($packageExportView && !$isPrintView): ?>
      <div class="card shadow-sm mb-3 screen-only" id="package-export-panel">
        <div class="card-body">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h2 class="h6 mb-0">Paquete PDF listo para exportar</h2>
            <span class="badge text-bg-<?php echo $packageExportProfile === 'gerencial' ? 'primary' : 'success'; ?>">
              Perfil <?php echo $h($packageExportProfile === 'gerencial' ? 'Gerencial' : 'NIIF (Banco)'); ?>
            </span>
          </div>
          <div class="small text-muted mb-2">
            Esta vista evita bloqueos por pop-ups. Paso recomendado: abre primero el balance y luego el resto de documentos.
          </div>
          <div class="mb-2">
            <a
              class="btn btn-primary btn-sm"
              href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&recaudos_area_id=<?php echo (int)($selectedCollectionAreaId ?? $selectedAreaId); ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&periodo_vista=<?php echo $h((string)$selectedPeriodView); ?>&vista=<?php echo $h((string)$selectedVisualView); ?>&income_profile=<?php echo $h((string)$packageExportProfile); ?>&modulo=balance&print=1&auto_print=1"
              target="_blank"
            >Abrir primer PDF (Balance)</a>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach ($packageExportModules as $pkgModuleCode => $pkgModuleLabel): ?>
              <a
                class="btn btn-outline-primary btn-sm"
                href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&recaudos_area_id=<?php echo (int)($selectedCollectionAreaId ?? $selectedAreaId); ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&periodo_vista=<?php echo $h((string)$selectedPeriodView); ?>&vista=<?php echo $h((string)$selectedVisualView); ?>&income_profile=<?php echo $h((string)$packageExportProfile); ?>&modulo=<?php echo $h((string)$pkgModuleCode); ?>&print=1&auto_print=1"
                target="_blank"
              ><?php echo $h((string)$pkgModuleLabel); ?></a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($selectedModule === 'notas'): ?>
      <?php require __DIR__.'/notas_filtros.php'; ?>
    <?php elseif ($selectedModule !== 'dividendos'): ?>
    <div class="card shadow-sm mb-3 screen-only">
      <div class="card-body">
        <form method="get" class="row g-3">
          <div class="col-md-3">
            <label class="form-label">Area</label>
            <select class="form-select" disabled>
              <?php foreach ($areas as $area): ?>
                <?php $areaId = (int)($area['id'] ?? 0); ?>
                <option value="<?php echo $areaId; ?>" <?php echo $areaId === (int)$selectedAreaId ? 'selected' : ''; ?>>
                  <?php echo $h((string)($area['nombre'] ?? '')); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
            <input type="hidden" name="recaudos_area_id" value="<?php echo (int)($selectedCollectionAreaId ?? $selectedAreaId); ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">Anio</label>
            <select class="form-select" name="anio" id="ef-anio">
              <?php foreach ($availableYears as $year): ?>
                <option value="<?php echo (int)$year; ?>" <?php echo (int)$year === (int)$selectedYear ? 'selected' : ''; ?>>
                  <?php echo (int)$year; ?>
                </option>
              <?php endforeach; ?>
              <?php if ($availableYears === []): ?>
                <option value="<?php echo (int)$selectedYear; ?>"><?php echo (int)$selectedYear; ?></option>
              <?php endif; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label"><?php echo $selectedModule === 'notas' ? 'Cierre trimestral' : 'Mes'; ?></label>
            <?php if ($selectedModule === 'notas'): ?>
            <select class="form-select" name="notas_trimestre">
              <?php foreach ([1=>'T1 · Marzo',2=>'T2 · Junio',3=>'T3 · Septiembre',4=>'T4 · Diciembre / cierre anual'] as $noteQ=>$noteQLabel): ?>
                <option value="<?php echo $noteQ; ?>" <?php echo $noteQ===(int)$selectedQuarter?'selected':''; ?>><?php echo $h($noteQLabel); ?></option>
              <?php endforeach; ?>
            </select>
            <?php else: ?>
            <select class="form-select" name="mes">
              <?php for ($m = 1; $m <= 12; $m++): ?>
                <option value="<?php echo $m; ?>" <?php echo $m === (int)$selectedMonth ? 'selected' : ''; ?>>
                  <?php echo $h((string)($monthLabels[$m] ?? (string)$m)); ?>
                </option>
              <?php endfor; ?>
            </select>
            <?php endif; ?>
          </div>          <div class="col-md-2">
            <label class="form-label">Anio comparar</label>
            <input class="form-control" id="ef-anio-comparar" type="number" name="anio_comparar" min="1900" max="3000" value="<?php echo (int)$selectedCompareYear; ?>" readonly>
          </div>
          <input type="hidden" name="modulo" value="<?php echo $h((string)$selectedModule); ?>">
          <input type="hidden" name="flujo_umbral_pct" value="<?php echo number_format((float)$flujoUmbralCriticoPct, 2, '.', ''); ?>">
          <input type="hidden" name="flujo_compare_mode" value="<?php echo $h($flujoCompareMode); ?>">
          <?php if ($isFinancialAnalysisNav): ?>
            <input type="hidden" name="nav" value="analisis">
          <?php endif; ?>
          <input type="hidden" name="vista" value="<?php echo $h((string)$selectedVisualView); ?>">
          <div class="col-md-2">
            <label class="form-label">Vista periodo</label>
            <input class="form-control" value="<?php echo $selectedModule === 'notas' ? 'Trimestral · notas' : 'Mensual (gestion)'; ?>" readonly>
            <input type="hidden" name="periodo_vista" value="<?php echo $selectedModule === 'notas' ? 'trimestral' : 'mensual'; ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label" for="ef-profile">Tipo de informe</label>
            <select id="ef-profile" class="form-select" name="income_profile" <?php echo $profileLocked ? 'disabled' : ''; ?>>
              <option value="gerencial" <?php echo $selectedIncomeProfile === 'gerencial' ? 'selected' : ''; ?>>Gerencial</option>
              <option value="niif" <?php echo $selectedIncomeProfile === 'niif' ? 'selected' : ''; ?>>NIIF</option>
            </select>
            <?php if ($profileLocked): ?>
              <input type="hidden" name="income_profile" value="<?php echo $h((string)$selectedIncomeProfile); ?>">
            <?php endif; ?>
            <?php require dirname(__DIR__).'/partials/perfil_consulta.php'; ?>
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Consultar</button>
          </div>
        </form>
      </div>
    </div>

    <?php endif; ?>

    <div class="btn-group mb-3 screen-only" role="group" aria-label="<?php echo $h($isFinancialAnalysisNav ? 'Submenu analisis financiero' : 'Submenu estados financieros'); ?>">
      <?php foreach ($moduleLabels as $moduleCode => $moduleLabel): ?>
        <a
          class="btn btn-sm <?php echo $selectedModule === $moduleCode ? 'btn-primary' : 'btn-outline-primary'; ?>"
          href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&recaudos_area_id=<?php echo (int)($selectedCollectionAreaId ?? $selectedAreaId); ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&mes=<?php echo (int)$selectedNavigationMonth; ?>&periodo_vista=<?php echo $h((string)$selectedPeriodView); ?>&vista=<?php echo $h((string)$selectedVisualView); ?>&income_profile=<?php echo $h((string)$selectedIncomeProfile); ?>&modulo=<?php echo $h($moduleCode); ?><?php if($moduleCode==='notas'): ?>&mes_contexto=<?php echo (int)$selectedNavigationMonth; ?><?php endif; ?><?php echo $isFinancialAnalysisNav ? '&nav=analisis' : ''; ?>"
        ><?php echo $h($moduleLabel); ?></a>
        <?php if($moduleCode==='indicadores'&&!$isFinancialAnalysisNav): ?><a class="btn btn-sm btn-outline-primary" href="<?php echo $h($url('finanzas/presupuesto-gestion').'?'.http_build_query(['area_id'=>$selectedAreaId,'anio'=>$selectedYear,'mes'=>$selectedNavigationMonth,'income_profile'=>$selectedIncomeProfile])); ?>">Presupuesto y gestión</a><?php endif; ?>
      <?php endforeach; ?>
    </div>

    <div class="alert alert-info py-2 mb-3 screen-only">
      <?php if ($selectedModule === 'dividendos'): ?>
        <strong>Simulador independiente de distribución de utilidades.</strong> Los importes del ejercicio son supuestos, sin efecto sobre los saldos contables.
      <?php else: ?>
      Vista activa: <strong><?php echo $h($activeModuleLabel); ?></strong>.
      <?php if ($selectedModule === 'notas'): ?>
      Período: T<?php echo (int)$selectedQuarter; ?> <?php echo (int)$selectedYear; ?> · cierre <?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? (string)$selectedMonth)); ?>.
      <?php else: ?>
      Periodo: anio <?php echo (int)$selectedYear; ?>, mes <?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? (string)$selectedMonth)); ?>.
      <?php endif; ?>
      <?php if ($selectedModule !== 'balance'): ?><br>Fuente internos de recaudos: area <?php echo (int)($selectedCollectionAreaId ?? $selectedAreaId); ?><?php echo !empty($selectedCollectionAreaName) ? ' - ' . $h((string)$selectedCollectionAreaName) : ''; ?>.<?php endif; ?>
      <?php if ($selectedPeriodView === 'mensual'): ?>
        <br>Modo mensual activo: para seguimiento operativo usa <a href="<?php echo $h($monthlyBalanceUrl); ?>">Balance mensual</a> y <a href="<?php echo $h($monthlyIndicatorsUrl); ?>">Indicadores mensuales</a>.
      <?php endif; ?>
      <?php endif; ?>
    </div>
    <?php if ($selectedModule === 'indicadores'): ?>
      <?php
      $indicadoresPerfilActivoTop = strtolower(trim((string)$selectedIncomeProfile)) === 'gerencial' ? 'Gerencial' : 'NIIF';
      $indicadoresAnualesUrl = $url('finanzas/estados-financieros')
        . '?area_id=' . urlencode((string)$selectedAreaId)
        . '&recaudos_area_id=' . urlencode((string)($selectedCollectionAreaId ?? $selectedAreaId))
        . '&anio=' . urlencode((string)$selectedYear)
        . '&anio_comparar=' . urlencode((string)$selectedCompareYear)
        . '&mes=' . urlencode((string)$selectedMonth)
        . '&periodo_vista=' . urlencode((string)$selectedPeriodView)
        . '&vista=' . urlencode((string)$selectedVisualView)
        . '&income_profile=' . urlencode((string)$selectedIncomeProfile)
        . '&modulo=indicadores&indicadores_view=anuales'
        . ($isFinancialAnalysisNav ? '&nav=analisis' : '');
      $indicadoresMensualUrl = $url('finanzas/estados-financieros')
        . '?modulo=indicadores&area_id=' . urlencode((string)$selectedAreaId)
        . '&recaudos_area_id=' . urlencode((string)($selectedCollectionAreaId ?? $selectedAreaId))
        . '&anio=' . urlencode((string)$selectedYear)
        . '&mes=' . urlencode((string)$selectedMonth)
        . '&income_profile=' . urlencode((string)$selectedIncomeProfile);
      $indicadoresGraficosUrl = $url('finanzas/estados-financieros')
        . '?area_id=' . urlencode((string)$selectedAreaId)
        . '&recaudos_area_id=' . urlencode((string)($selectedCollectionAreaId ?? $selectedAreaId))
        . '&anio=' . urlencode((string)$selectedYear)
        . '&anio_comparar=' . urlencode((string)$selectedCompareYear)
        . '&mes=' . urlencode((string)$selectedMonth)
        . '&periodo_vista=' . urlencode((string)$selectedPeriodView)
        . '&vista=' . urlencode((string)$selectedVisualView)
        . '&income_profile=' . urlencode((string)$selectedIncomeProfile)
        . '&modulo=indicadores&indicadores_view=graficos'
        . ($isFinancialAnalysisNav ? '&nav=analisis' : '');
      ?>
      <div class="alert alert-secondary py-2 mb-3 screen-only">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="small">
            <strong>Como deseas ver los indicadores:</strong>
            Perfil activo: <strong><?php echo $h($indicadoresPerfilActivoTop); ?></strong>.
          </div>
          <div class="btn-group" role="group" aria-label="Selector vista indicadores">
            <a class="btn btn-sm <?php echo $indicadoresViewTab === 'anuales' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="<?php echo $h($indicadoresAnualesUrl); ?>"><?php echo isset($indicadoresReport['period_indicators'])?'INDICADORES AL CORTE':'INDICADORES ANUALES'; ?></a>
            <a class="btn btn-sm <?php echo $indicadoresViewTab === 'graficos' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="<?php echo $h($indicadoresGraficosUrl); ?>">GRAFICOS DE LOS INDICADORES</a>
          </div>
        </div>
      </div>
    <?php endif; ?>
    <?php if ($selectedModule === 'patrimonio'): ?>
      <div id="patrimonio-estado-panel">
      <?php require __DIR__ . '/patrimonio_resumen.php'; ?>
      <?php require __DIR__ . '/patrimonio_conciliacion.php'; ?>
      <?php if (!$isPrintView): ?>
        <?php require __DIR__ . '/patrimonio_graficas.php'; ?>
        <div class="card shadow-sm mb-3 screen-only">
          <div class="card-body">
            <h2 class="h6 mb-2">Estado de cambios en el patrimonio</h2>
            <div class="table-responsive">
              <table class="table table-sm table-striped mb-0">
                <thead>
                  <tr>
                    <th>Componente</th>
                    <th>Saldo inicial (Dic <?php echo (int)($selectedYear - 1); ?>)</th>
                    <th>Aumentos netos</th>
                    <th>Disminuciones netas</th>
                    <th>Saldo final (<?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? 'Mes')); ?> <?php echo (int)$selectedYear; ?>)</th>
                    <th>Variacion %</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($patrimonioRows as $row): ?>
                    <tr>
                      <td class="fw-semibold"><?php echo $h((string)($row['label'] ?? 'Componente')); ?></td>
                      <td><?php echo $formatPatrimonioMoney($row['saldo_inicial'] ?? null); ?></td>
                      <td><?php echo $formatPatrimonioMoney($row['aumentos'] ?? null); ?></td>
                      <td><?php echo $formatPatrimonioMoney($row['disminuciones'] ?? null); ?></td>
                      <td><?php echo $formatPatrimonioMoney($row['saldo_final'] ?? null); ?></td>
                      <td><?php echo ($row['variacion_pct'] ?? null) !== null ? number_format((float)$row['variacion_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <?php require __DIR__ . '/patrimonio_detalle_cuentas.php'; ?>
      <?php endif; ?>
      </div>
    <?php endif; ?>
    <?php if ($selectedModule === 'dividendos') require __DIR__ . '/flujo_reparto_simulador.php'; ?>
    <?php if ($activeModuleGuide !== [] && !in_array($selectedModule, ['flujo_caja','notas'], true)): ?>
      <div class="card shadow-sm mb-3 screen-only" <?php if ($selectedModule === 'patrimonio'): ?>data-patrimonio-panel="estado"<?php elseif ($selectedModule === 'flujo_caja'): ?>data-flujo-panel="estado"<?php endif; ?>>
        <div class="card-body py-3">
          <?php if($selectedModule==='balance'): ?><details><summary class="fw-semibold">Academia del balance</summary><?php endif; ?>
          <div class="fw-semibold mb-1"><?php echo $h((string)($activeModuleGuide['title'] ?? 'Contexto academico')); ?></div>
          <div class="small text-muted mb-2"><?php echo $h((string)($activeModuleGuide['text'] ?? '')); ?></div>
          <ul class="small mb-0">
            <?php foreach ((array)($activeModuleGuide['points'] ?? []) as $point): ?>
              <li><?php echo $h((string)$point); ?></li>
            <?php endforeach; ?>
          </ul>
          <?php if($selectedModule==='balance'): ?></details><?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
    <?php if ($selectedModule === 'flujo_caja' && !$isPrintView): ?>
      <?php require __DIR__ . '/flujo_pestanas.php'; ?>
      <section id="flujo-resultados-panel" role="tabpanel" aria-labelledby="flujo-resultados-tab" tabindex="0">
      <?php require __DIR__ . '/flujo_resumen.php'; ?>
      <?php require __DIR__ . '/flujo_tendencia_diagnostico.php'; ?>
      <?php require __DIR__ . '/flujo_resultados.php'; ?>
      <details class="mb-3 screen-only" data-flujo-detalle>
        <summary class="fw-semibold border rounded p-3 bg-white">Ver gráficos, configuración y trazabilidad técnica</summary>
        <div class="mt-3">
      <?php $flowIsGerencialTop = strtolower(trim((string)$selectedIncomeProfile)) === 'gerencial'; ?>
      <div class="card shadow-sm mb-3 screen-only">
        <div class="card-body">
          <h2 class="h6 mb-2">Resumen operativo de flujo</h2>
          <div class="alert alert-info py-2 small mb-2">
            <?php if ($flowIsGerencialTop): ?>
              Perfil <strong>Gerencial</strong>: se muestran <strong>metodo directo + metodo indirecto</strong>.
            <?php else: ?>
              Perfil <strong>NIIF</strong>: se muestra <strong>solo metodo indirecto</strong>.
            <?php endif; ?>
          </div>
          <div class="row g-3">
            <?php if ($flowIsGerencialTop): ?>
              <div class="col-lg-6">
                <div class="border rounded p-2">
                  <div class="small fw-semibold mb-1">Grafica metodo directo</div>
                  <div style="position: relative; height: 260px; min-height: 260px; max-height: 260px; overflow: hidden;">
                    <canvas id="flujo-directo-chart-top"></canvas>
                  </div>
                </div>
              </div>
            <?php endif; ?>
            <div class="<?php echo $flowIsGerencialTop ? 'col-lg-6' : 'col-12'; ?>">
              <div class="border rounded p-2">
                <div class="small fw-semibold mb-1">Grafica metodo indirecto</div>
                <div style="position: relative; height: 260px; min-height: 260px; max-height: 260px; overflow: hidden;">
                  <canvas id="flujo-indirecto-chart-top"></canvas>
                </div>
              </div>
            </div>
          </div>
          <div class="small text-muted mt-2">
            Regla: variacion real de efectivo = operacion + inversion + financiacion.
          </div>
          <div class="row g-3 mt-1">
            <div class="col-lg-4">
              <label class="form-label small mb-1">Variable de seguimiento</label>
              <select id="flujo-metric-selector-top" class="form-select form-select-sm">
                <?php foreach ($flujoMetricOptions as $metricKey => $metricLabel): ?>
                  <option value="<?php echo $h($metricKey); ?>" <?php echo $metricKey === $flujoSelectedMetric ? 'selected' : ''; ?>>
                    <?php echo $h($metricLabel); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-lg-8">
              <form method="get" class="row g-2 align-items-end">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">                <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">
                <input type="hidden" name="modulo" value="flujo_caja">
                <input type="hidden" name="vista" value="<?php echo $h((string)$selectedVisualView); ?>">
                <div class="col-md-7">
                  <label class="form-label small mb-1">Modo comparacion de caja</label>
                  <select name="flujo_compare_mode" class="form-select form-select-sm">
                    <option value="encadenado" <?php echo $flujoCompareMode === 'encadenado' ? 'selected' : ''; ?>>Encadenado mensual (Ene vs Dic prev, Feb vs Ene...)</option>
                    <option value="yoy_mes" <?php echo $flujoCompareMode === 'yoy_mes' ? 'selected' : ''; ?>>Mismo mes ano anterior</option>
                    <option value="cierre_dic" <?php echo $flujoCompareMode === 'cierre_dic' ? 'selected' : ''; ?>>Desde diciembre del año comparado</option>
                  </select>
                </div>
                <div class="col-md-7">
                  <label class="form-label small mb-1">Umbral de cuenta critica</label>
                  <select name="flujo_umbral_pct" class="form-select form-select-sm">
                    <option value="3" <?php echo abs($flujoUmbralCriticoPct - 3.0) < 0.0001 ? 'selected' : ''; ?>>3% (sensible: alerta temprana)</option>
                    <option value="5" <?php echo abs($flujoUmbralCriticoPct - 5.0) < 0.0001 ? 'selected' : ''; ?>>5% (equilibrio estandar)</option>
                    <option value="8" <?php echo abs($flujoUmbralCriticoPct - 8.0) < 0.0001 ? 'selected' : ''; ?>>8% (solo impactos fuertes)</option>
                  </select>
                </div>
                <div class="col-md-5 d-grid">
                  <button class="btn btn-outline-primary btn-sm">Aplicar configuracion</button>
                </div>
                <div class="col-12">
                  <div class="small text-muted">
                    Este boton no cambia contabilidad ni saldos. Solo actualiza la forma de leer el informe (variable, comparacion y sensibilidad de alertas).
                  </div>
                </div>
              </form>
              <div class="alert alert-light border py-2 small mt-2 mb-0">
                <strong>Cuando usar cada modo de comparacion:</strong><br>
                <strong>Encadenado mensual:</strong> control de gestion mes a mes (uso diario/semanal).<br>
                <strong>Mismo mes ano anterior:</strong> analizar estacionalidad y comportamiento comercial por temporada.<br>
                <strong>Desde diciembre:</strong> compara el corte elegido con diciembre del año comparado; no implica que el año actual ya esté cerrado.
              </div>
              <div class="alert alert-light border py-2 small mt-2 mb-0">
                <strong>Cuando mover el umbral:</strong><br>
                <strong>3%:</strong> si quieres alerta temprana y mayor sensibilidad.<br>
                <strong>5%:</strong> equilibrio recomendado para operacion normal.<br>
                <strong>8%:</strong> si quieres enfocarte solo en impactos fuertes.
              </div>
              <div class="alert alert-primary py-2 small mt-2 mb-0">
                <strong>Comparacion activa:</strong>
                <?php echo $h($flujoPeriodoActualLabel); ?> vs <?php echo $h($flujoPeriodoCompararLabel); ?>
                (<?php echo $h($flujoCompareModeLabel); ?>).
              </div>
              <div class="alert alert-light border py-2 small mt-2 mb-0">
                <strong>Lectura recomendada:</strong> usa esta comparacion activa para la decision operativa (mes a mes).
                El historico anual se mantiene como contexto secundario de tendencia acumulada.
              </div>
              <div class="alert alert-light border py-2 small mt-2 mb-0">
                <strong>Ayuda:</strong> la explicacion de umbral y la lectura practica quedaron al final de esta hoja, en el bloque
                <strong>"Guia final de decision"</strong>.
              </div>
            </div>
            <div class="col-12">
              <div class="alert alert-secondary py-2 small mb-0">
                <strong>Semaforo de alertas:</strong>
                <?php
                $flujoSemaforoLiquidez = ((float)($flujoCajaSummary['caja_libre_post_inversion'] ?? 0.0)) < 0.0 ? 'ROJO' : 'VERDE';
                $flujoSemaforoConc = ((float)($flujoCajaSummary['conciliacion_max_pct'] ?? 0.0)) > 10.0 ? 'ROJO' : ((((float)($flujoCajaSummary['conciliacion_max_pct'] ?? 0.0)) > 2.0) ? 'AMARILLO' : 'VERDE');
                $flujoSemaforoFin = ((float)($flujoCajaSummary['necesidad_financiamiento'] ?? 0.0)) > 0.0 ? 'AMARILLO' : 'VERDE';
                ?>
                Liquidez post-inversion: <strong><?php echo $h($flujoSemaforoLiquidez); ?></strong> |
                Conciliacion: <strong><?php echo $h($flujoSemaforoConc); ?></strong> |
                Necesidad de financiacion: <strong><?php echo $h($flujoSemaforoFin); ?></strong>.
              </div>
              <div class="h6 mt-2 mb-2">Auditoria del modelo de flujo (trazabilidad del calculo)</div>
              <details class="mb-3" open>
                <summary class="btn btn-outline-primary btn-sm">Ver/ocultar detalle</summary>
                <div class="border rounded p-2 mt-2 small bg-light">
                  <div class="fw-semibold mb-1">De donde sale el negativo (trazabilidad del calculo)</div>
                <?php
                $fOpInd = (float)($flujoCajaSummary['flujo_operacion_indirecto'] ?? 0.0);
                $fInv = (float)($flujoCajaSummary['flujo_inversion'] ?? 0.0);
                $fFin = (float)($flujoCajaSummary['flujo_financiacion'] ?? 0.0);
                $fNetoInd = (float)($flujoCajaSummary['flujo_neto_indirecto'] ?? 0.0);
                $fVarEfe = (float)($flujoCajaSummary['variacion_efectivo'] ?? 0.0);
                $fConc = (float)($flujoCajaSummary['conciliacion_indirecta'] ?? 0.0);

                $fUtilNeta = (float)($flujoCajaSummary['utilidad_neta_usada'] ?? 0.0);
                $fUtilNetaComparar = (float)($flujoCajaSummary['utilidad_neta_comparar_usada'] ?? 0.0);
                $fVarCxC = (float)($flujoCajaMetrics['variacion_cxc'] ?? 0.0);
                $fVarInvt = (float)($flujoCajaMetrics['variacion_inventarios'] ?? 0.0);
                $fVarCxP = (float)($flujoCajaMetrics['variacion_cxp'] ?? 0.0);
                $fCxCActual = (float)($flujoCajaMetrics['cxc_saldo_actual'] ?? 0.0);
                $fCxCComparar = (float)($flujoCajaMetrics['cxc_saldo_comparar'] ?? 0.0);
                $fInvtActual = (float)($flujoCajaMetrics['inventarios_saldo_actual'] ?? 0.0);
                $fInvtComparar = (float)($flujoCajaMetrics['inventarios_saldo_comparar'] ?? 0.0);
                $fCxPActual = (float)($flujoCajaMetrics['cxp_saldo_actual'] ?? 0.0);
                $fCxPComparar = (float)($flujoCajaMetrics['cxp_saldo_comparar'] ?? 0.0);
                $fDepDerivada = (float)($flujoCajaSummary['depreciacion_usada'] ?? 0.0);
                $fDepComparar = (float)($flujoCajaSummary['depreciacion_comparar_usada'] ?? 0.0);

                $fVarDeuda = (float)($flujoCajaMetrics['variacion_deuda_financiera'] ?? 0.0);
                $fVarAportes = (float)($flujoCajaMetrics['variacion_aportes_capital'] ?? 0.0);
                $fVarDividendos = (float)($flujoCajaMetrics['variacion_dividendos_declarados'] ?? 0.0);
                $fSalidaDividendos = max(0.0, $fVarDividendos);
                ?>
                <div>Flujo neto calculado (indirecto, sin conciliacion) = Operacion <?php echo $formatMoney((float)($flujoCajaSummary['flujo_operacion_indirecto'] ?? 0.0)); ?> + Inversion <?php echo $formatMoney((float)($flujoCajaSummary['flujo_inversion'] ?? 0.0)); ?> + Financiacion <?php echo $formatMoney((float)($flujoCajaSummary['flujo_financiacion'] ?? 0.0)); ?> = <?php echo $formatMoney((float)($flujoCajaSummary['flujo_neto_indirecto'] ?? 0.0)); ?>.</div>
                <div class="mt-1">Variacion real de efectivo (balance) = Flujo neto calculado <?php echo $formatMoney((float)($flujoCajaSummary['flujo_neto_indirecto'] ?? 0.0)); ?> + Diferencia pendiente (no es ajuste) <?php echo $formatMoney((float)($flujoCajaSummary['conciliacion_indirecta'] ?? 0.0)); ?> = <?php echo $formatMoney((float)($flujoCajaSummary['variacion_efectivo'] ?? 0.0)); ?>.</div>
                <div class="mt-1"><strong>Origen de la diferencia pendiente:</strong> Diferencia = Variacion real de efectivo (balance clase 11) - Flujo neto calculado. No se modifica el balance. En este corte: <?php echo $formatMoney((float)($flujoCajaSummary['variacion_efectivo'] ?? 0.0)); ?> - <?php echo $formatMoney((float)($flujoCajaSummary['flujo_neto_indirecto'] ?? 0.0)); ?> = <?php echo $formatMoney((float)($flujoCajaSummary['conciliacion_indirecta'] ?? 0.0)); ?>.</div>
                <div class="mt-1">Operacion (indirecto) = Utilidad neta <?php echo $formatMoney((float)($flujoCajaSummary['utilidad_neta_usada'] ?? 0.0)); ?> + Depreciacion - Var. CxC(13) <?php echo $formatMoney((float)($flujoCajaMetrics['variacion_cxc'] ?? 0.0)); ?> - Var. Inventarios(14) <?php echo $formatMoney((float)($flujoCajaMetrics['variacion_inventarios'] ?? 0.0)); ?> + Var. CxP(22/23/24/25/26/28) <?php echo $formatMoney((float)($flujoCajaMetrics['variacion_cxp'] ?? 0.0)); ?>.</div>
                <div class="mt-1">Inversion estimada = -(Var. activos 15-19 - Var. depreciacion acumulada 1592): <?php echo $formatMoney((float)($flujoCajaSummary['flujo_inversion'] ?? 0.0)); ?>. Financiacion = Var. deuda (21) + aportes (31/32) - dividendos (35): <?php echo $formatMoney((float)($flujoCajaSummary['flujo_financiacion'] ?? 0.0)); ?>.</div>
                <div class="mt-1 text-muted">Regla aplicada: en metodo indirecto, <strong>Utilidad neta</strong> y <strong>Depreciacion/Amortizacion</strong> se toman del periodo; solo <strong>CxC, inventarios y CxP</strong> se toman por variacion entre periodos.</div>
                <div class="mt-1 text-muted">Base de analisis activa: <?php echo $h($flujoPeriodoActualLabel); ?> vs <?php echo $h($flujoPeriodoCompararLabel); ?> (<?php echo $h($flujoCompareModeLabel); ?>).</div>
                <div class="mt-2 fw-semibold">Cuadro de calculo - Operacion (indirecto)</div>
                <div class="table-responsive">
                  <table class="table table-sm table-striped align-middle mb-0">
                    <thead>
                      <tr><th>#</th><th>Cuenta</th><th>Periodo actual</th><th>Periodo anterior</th><th>Diferencia</th><th>Regla de signo</th><th>Recomendacion</th></tr>
                    </thead>
                    <tbody>
                      <tr><td>1</td><td>UTIL_NETA (resultado)</td><td><?php echo $formatMoney($fUtilNeta); ?></td><td class="text-muted">No aplica</td><td><?php echo $formatMoney($fUtilNeta); ?></td><td>Siempre suma</td><td>Se toma valor del periodo (no variacion).</td></tr>
                      <tr><td>2</td><td>DEP_ANUAL (no caja)</td><td><?php echo $formatMoney($fDepDerivada); ?></td><td class="text-muted">No aplica</td><td><?php echo $formatMoney($fDepDerivada); ?></td><td>Siempre suma</td><td>Se toma valor del periodo (no variacion).</td></tr>
                      <tr><td>3</td><td>13 - Var CxC (resta)</td><td><?php echo $formatMoney($fCxCActual); ?></td><td><?php echo $formatMoney($fCxCComparar); ?></td><td><?php echo $formatMoney($fVarCxC); ?></td><td>Si CxC sube, resta caja; si baja, suma caja</td><td>Acelerar cobranza y frenar venta sin recaudo.</td></tr>
                      <tr><td>4</td><td>14 - Var Inventarios (resta)</td><td><?php echo $formatMoney($fInvtActual); ?></td><td><?php echo $formatMoney($fInvtComparar); ?></td><td><?php echo $formatMoney($fVarInvt); ?></td><td>Si inventario sube, resta caja; si baja, suma caja</td><td>Optimizar rotacion y compras por demanda real.</td></tr>
                      <tr><td>5</td><td>22/23/24/25/26/28 - Var CxP (suma)</td><td><?php echo $formatMoney($fCxPActual); ?></td><td><?php echo $formatMoney($fCxPComparar); ?></td><td><?php echo $formatMoney($fVarCxP); ?></td><td>Si CxP sube, suma caja; si baja, resta caja</td><td>Negociar plazos sin afectar continuidad operativa.</td></tr>
                      <tr class="table-light fw-semibold"><td colspan="6">Total Operacion (indirecto)</td><td><?php echo $formatMoney($fOpInd); ?></td></tr>
                    </tbody>
                  </table>
                </div>
                <div class="mt-2 fw-semibold">Cuadro de calculo - Inversion</div>
                <div class="table-responsive">
                  <table class="table table-sm table-striped align-middle mb-0">
                    <thead>
                      <tr><th>#</th><th>Cuenta</th><th>Mes</th><th>Valor</th><th>Regla de signo</th><th>Recomendacion</th></tr>
                    </thead>
                    <tbody>
                      <tr><td>1</td><td>15-19 sin 1592 - Inversion estimada</td><td><?php echo $h($flujoPeriodoActualLabel . ' vs ' . $flujoPeriodoCompararLabel); ?></td><td><?php echo $formatMoney($fInv); ?></td><td>Inversion neta normalmente resta caja</td><td>Priorizar CAPEX critico y diferir lo no esencial.</td></tr>
                      <tr class="table-light fw-semibold"><td colspan="5">Total Inversion</td><td><?php echo $formatMoney($fInv); ?></td></tr>
                    </tbody>
                  </table>
                </div>
                <div class="mt-2 fw-semibold">Cuadro de calculo - Financiacion</div>
                <div class="table-responsive">
                  <table class="table table-sm table-striped align-middle mb-0">
                    <thead>
                      <tr><th>#</th><th>Cuenta</th><th>Mes</th><th>Valor</th><th>Regla de signo</th><th>Recomendacion</th></tr>
                    </thead>
                    <tbody>
                      <tr><td>1</td><td>21 - Variacion deuda financiera</td><td><?php echo $h($flujoPeriodoActualLabel . ' vs ' . $flujoPeriodoCompararLabel); ?></td><td><?php echo $formatMoney($fVarDeuda); ?></td><td>Deuda que sube suma caja; deuda que baja resta caja</td><td>Reperfilar costo y plazo para evitar presion mensual.</td></tr>
                      <tr><td>2</td><td>31/32 - Variacion aportes capital</td><td><?php echo $h($flujoPeriodoActualLabel . ' vs ' . $flujoPeriodoCompararLabel); ?></td><td><?php echo $formatMoney($fVarAportes); ?></td><td>Aportes que suben suman caja</td><td>Usar como respaldo de liquidez, no como rutina.</td></tr>
                      <tr><td>3</td><td>35 - Dividendos (salida, resta)</td><td><?php echo $h($flujoPeriodoActualLabel . ' vs ' . $flujoPeriodoCompararLabel); ?></td><td><?php echo $formatMoney(-$fSalidaDividendos); ?></td><td>Dividendos siempre restan caja cuando hay salida</td><td>Alinear repartos con caja libre positiva.</td></tr>
                      <tr class="table-light fw-semibold"><td colspan="5">Total Financiacion</td><td><?php echo $formatMoney($fFin); ?></td></tr>
                    </tbody>
                  </table>
                </div>
                <div class="mt-2 fw-semibold">Cuadro final de conciliacion</div>
                <div class="table-responsive">
                  <table class="table table-sm table-striped align-middle mb-0">
                    <thead>
                      <tr><th>#</th><th>Concepto</th><th>Mes</th><th>Valor</th></tr>
                    </thead>
                    <tbody>
                      <tr><td>1</td><td>Operacion (indirecto)</td><td><?php echo $h($flujoPeriodoActualLabel); ?></td><td><?php echo $formatMoney($fOpInd); ?></td></tr>
                      <tr><td>2</td><td>Inversion</td><td><?php echo $h($flujoPeriodoActualLabel); ?></td><td><?php echo $formatMoney($fInv); ?></td></tr>
                      <tr><td>3</td><td>Financiacion</td><td><?php echo $h($flujoPeriodoActualLabel); ?></td><td><?php echo $formatMoney($fFin); ?></td></tr>
                      <tr class="table-light fw-semibold"><td colspan="3">Flujo neto calculado (1+2+3)</td><td><?php echo $formatMoney($fNetoInd); ?></td></tr>
                      <tr><td>4</td><td>Ajuste de conciliacion</td><td><?php echo $h($flujoPeriodoActualLabel); ?></td><td><?php echo $formatMoney($fConc); ?></td></tr>
                      <tr class="table-light fw-semibold"><td colspan="3">Variacion real de efectivo (balance)</td><td><?php echo $formatMoney($fVarEfe); ?></td></tr>
                    </tbody>
                  </table>
                </div>
                <div class="h6 mt-3 mb-2">Auditoria CxC (prefijo 13 completo)</div>
                <details class="mb-3" open>
                  <summary class="btn btn-outline-primary btn-sm">Ver/ocultar detalle</summary>
                  <div class="card shadow-sm mt-2">
                    <div class="card-body">
                      <div class="small text-muted mb-1">
                        Validacion de la variacion CxC usada en flujo: saldo actual <?php echo $formatMoney((float)($flujoCxCBreakdown['saldo_actual'] ?? 0.0)); ?>
                        - saldo comparar <?php echo $formatMoney((float)($flujoCxCBreakdown['saldo_comparar'] ?? 0.0)); ?>
                        = <?php echo $formatMoney((float)($flujoCxCBreakdown['variacion'] ?? 0.0)); ?>.
                      </div>
                      <div class="table-responsive">
                        <table class="table table-sm table-striped align-middle mb-0">
                          <thead>
                            <tr><th>Cuenta 13</th><th>Nombre</th><th>Saldo actual</th><th>Saldo comparar</th><th>Variacion</th></tr>
                          </thead>
                          <tbody>
                            <?php if ($flujoCxCBreakdownRows === []): ?>
                              <tr><td colspan="5" class="text-muted">No se encontraron auxiliares activos de la clase 13 para este corte.</td></tr>
                            <?php else: ?>
                              <?php foreach ($flujoCxCBreakdownRows as $row): ?>
                                <tr>
                                  <td><?php echo $h((string)($row['cuenta_aux'] ?? '')); ?></td>
                                  <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                                  <td><?php echo $formatMoney((float)($row['saldo_actual'] ?? 0.0)); ?></td>
                                  <td><?php echo $formatMoney((float)($row['saldo_comparar'] ?? 0.0)); ?></td>
                                  <td><?php echo $formatMoney((float)($row['variacion'] ?? 0.0)); ?></td>
                                </tr>
                              <?php endforeach; ?>
                              <tr class="table-light fw-semibold">
                                <td colspan="2">Total CxC (13)</td>
                                <td><?php echo $formatMoney((float)($flujoCxCBreakdown['saldo_actual'] ?? 0.0)); ?></td>
                                <td><?php echo $formatMoney((float)($flujoCxCBreakdown['saldo_comparar'] ?? 0.0)); ?></td>
                                <td><?php echo $formatMoney((float)($flujoCxCBreakdown['variacion'] ?? 0.0)); ?></td>
                              </tr>
                            <?php endif; ?>
                          </tbody>
                        </table>
                      </div>
                    </div>
                  </div>
                </details>
                <div class="h6 mt-3 mb-2">Auditoria completa: variacion por variacion (actual vs comparar)</div>
                <div class="small text-muted mb-2">Transparencia total del modelo: cada factor muestra exactamente que cuentas entran al calculo.</div>
                <?php if ($flujoVariacionesAuditoria === []): ?>
                  <div class="alert alert-light border">No hay datos de auditoria de variaciones para este corte.</div>
                <?php else: ?>
                  <details class="mb-3" open>
                    <summary class="btn btn-outline-primary btn-sm">Ver/ocultar detalle</summary>
                    <div class="card shadow-sm mt-2">
                      <div class="card-body">
                    <?php foreach ($flujoVariacionesAuditoria as $vaIndex => $va): ?>
                      <?php
                      $vaRows = array_values(array_filter((array)($va['rows'] ?? []), static fn($row): bool => is_array($row)));
                      $vaFactor = (string)($va['factor'] ?? '');
                      $vaCriterio = (string)($va['criterio'] ?? '');
                      $vaActual = (float)($va['saldo_actual'] ?? 0.0);
                      $vaComparar = (float)($va['saldo_comparar'] ?? 0.0);
                      $vaVariacion = (float)($va['variacion'] ?? 0.0);
                      ?>
                      <details class="mb-2">
                        <summary class="btn btn-outline-primary btn-sm">
                          <?php echo $h($vaFactor); ?> | Variacion: <?php echo $formatMoney($vaVariacion); ?>
                        </summary>
                        <div class="border rounded p-2 mt-2">
                            <div class="small mb-2">
                              Actual (<?php echo $h($flujoPeriodoActualLabel); ?>): <strong><?php echo $formatMoney($vaActual); ?></strong> |
                              Comparar (<?php echo $h($flujoPeriodoCompararLabel); ?>): <strong><?php echo $formatMoney($vaComparar); ?></strong> |
                              Variacion: <strong><?php echo $formatMoney($vaVariacion); ?></strong>
                            </div>
                            <div class="table-responsive">
                              <table class="table table-sm table-striped align-middle mb-0">
                                <thead>
                                  <tr><th>Cuenta</th><th>Nombre</th><th>Saldo actual</th><th>Saldo comparar</th><th>Variacion</th></tr>
                                </thead>
                                <tbody>
                                  <?php if ($vaRows === []): ?>
                                    <tr><td colspan="5" class="text-muted">Sin cuentas para este criterio en el corte actual.</td></tr>
                                  <?php else: ?>
                                    <?php foreach ($vaRows as $r): ?>
                                      <tr>
                                        <td><?php echo $h((string)($r['cuenta_aux'] ?? '')); ?></td>
                                        <td><?php echo $h((string)($r['nombre'] ?? '')); ?></td>
                                        <td><?php echo $formatMoney((float)($r['saldo_actual'] ?? 0.0)); ?></td>
                                        <td><?php echo $formatMoney((float)($r['saldo_comparar'] ?? 0.0)); ?></td>
                                        <td><?php echo $formatMoney((float)($r['variacion'] ?? 0.0)); ?></td>
                                      </tr>
                                    <?php endforeach; ?>
                                    <tr class="table-light fw-semibold">
                                      <td colspan="2">Total <?php echo $h($vaFactor); ?></td>
                                      <td><?php echo $formatMoney($vaActual); ?></td>
                                      <td><?php echo $formatMoney($vaComparar); ?></td>
                                      <td><?php echo $formatMoney($vaVariacion); ?></td>
                                    </tr>
                                  <?php endif; ?>
                                </tbody>
                              </table>
                            </div>
                        </div>
                      </details>
                    <?php endforeach; ?>
                      </div>
                    </div>
                  </details>
                <?php endif; ?>
                <?php
                $flujoAnexoNoDosDigitos = [];
                foreach ($flujoVariacionesAuditoria as $vaRow) {
                  $factor = (string)($vaRow['factor'] ?? '');
                  foreach ((array)($vaRow['rows'] ?? []) as $detailRow) {
                    if (!is_array($detailRow)) {
                      continue;
                    }
                    $cta = preg_replace('/\D+/', '', (string)($detailRow['cuenta_aux'] ?? '')) ?? '';
                    if ($cta === '' || strlen($cta) <= 2) {
                      continue;
                    }
                    $flujoAnexoNoDosDigitos[] = [
                      'factor' => $factor,
                      'cuenta_aux' => $cta,
                      'nombre' => (string)($detailRow['nombre'] ?? ''),
                      'saldo_actual' => (float)($detailRow['saldo_actual'] ?? 0.0),
                      'saldo_comparar' => (float)($detailRow['saldo_comparar'] ?? 0.0),
                      'variacion' => (float)($detailRow['variacion'] ?? 0.0),
                    ];
                  }
                }
                ?>
                <div class="h6 mt-3 mb-2">Anexo de auditoria: cuentas usadas que no son de 2 digitos</div>
                <details class="mb-3" open>
                  <summary class="btn btn-outline-primary btn-sm">Ver/ocultar detalle</summary>
                  <div class="card shadow-sm mt-2">
                    <div class="card-body">
                      <div class="small text-muted mb-1">Incluye auxiliares clave como 2815, para validar que no se tome toda la cuenta mayor.</div>
                      <div class="table-responsive">
                        <table class="table table-sm table-striped align-middle mb-0">
                          <thead>
                            <tr><th>Factor</th><th>Cuenta</th><th>Nombre</th><th>Saldo actual</th><th>Saldo anterior</th><th>Diferencia</th></tr>
                          </thead>
                          <tbody>
                            <?php if ($flujoAnexoNoDosDigitos === []): ?>
                              <tr><td colspan="6" class="text-muted">No hay auxiliares > 2 digitos en este corte.</td></tr>
                            <?php else: ?>
                              <?php foreach ($flujoAnexoNoDosDigitos as $anx): ?>
                                <tr>
                                  <td><?php echo $h((string)($anx['factor'] ?? '')); ?></td>
                                  <td><?php echo $h((string)($anx['cuenta_aux'] ?? '')); ?></td>
                                  <td><?php echo $h((string)($anx['nombre'] ?? '')); ?></td>
                                  <td><?php echo $formatMoney((float)($anx['saldo_actual'] ?? 0.0)); ?></td>
                                  <td><?php echo $formatMoney((float)($anx['saldo_comparar'] ?? 0.0)); ?></td>
                                  <td><?php echo $formatMoney((float)($anx['variacion'] ?? 0.0)); ?></td>
                                </tr>
                              <?php endforeach; ?>
                            <?php endif; ?>
                          </tbody>
                        </table>
                      </div>
                    </div>
                  </div>
                </details>
                <div class="mt-2 p-2 border rounded bg-white">
                  <strong>Alerta ejecutiva:</strong>
                  <?php echo $h((string)($flujoCajaSummary['alerta_ejecutiva'] ?? 'Sin alerta ejecutiva disponible.')); ?>
                </div>
                <?php if ($flujoTopDrenajes !== []): ?>
                  <div class="mt-2">
                    <div class="fw-semibold">Top drenajes de caja (impacto negativo) | Corte: <?php echo $h($flujoPeriodoActualLabel); ?> vs <?php echo $h($flujoPeriodoCompararLabel); ?></div>
                    <div class="table-responsive">
                      <table class="table table-sm table-striped align-middle mb-0 flujo-top-cuentas-table">
                        <thead>
                          <tr>
                            <th>Factor</th>
                            <th>Impacto en caja</th>
                            <th>Regla</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($flujoTopDrenajes as $row): ?>
                            <tr>
                              <td><?php echo $h((string)($row['factor'] ?? '')); ?></td>
                              <td class="text-danger fw-semibold"><?php echo $formatMoney((float)($row['impacto_caja'] ?? 0.0)); ?></td>
                              <td class="text-muted"><?php echo $h((string)($row['detalle'] ?? '')); ?></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                <?php endif; ?>
                <?php if ($flujoTopCuentasDrenaje !== []): ?>
                  <div class="mt-2">
                    <div class="fw-semibold">Cuentas que explican la situacion (top impacto en caja) | <?php echo $h($flujoPeriodoActualLabel); ?> vs <?php echo $h($flujoPeriodoCompararLabel); ?></div>
                    <div class="small text-muted mb-1">Lectura: impacto en caja negativo = presion de liquidez. Variacion = saldo actual (<?php echo $h($flujoPeriodoActualLabel); ?>) - saldo comparar (<?php echo $h($flujoPeriodoCompararLabel); ?>).</div>
                    <div>
                      <table class="table table-sm table-striped align-middle mb-0">
                        <thead>
                          <tr>
                            <th>Componente</th>
                            <th>Cuenta</th>
                            <th>Nombre</th>
                            <th>Variacion</th>
                            <th>Impacto en caja</th>
                            <th>Aporte $</th>
                            <th>% del top</th>
                            <th>% del total negativo</th>
                            <th>Calculo aplicado</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php
                          $baseTopAbs = max(0.000001, abs((float)$flujoTopCuentasImpactoNegativoMostrado));
                          $baseTotalNegAbs = max(0.000001, abs((float)$flujoTopCuentasImpactoNegativoTotal));
                          $sumAporteAbsTop = 0.0;
                          $sumPctTop = 0.0;
                          $sumPctTotalNeg = 0.0;
                          ?>
                          <?php foreach ($flujoTopCuentasDrenaje as $row): ?>
                            <?php
                            $impactoRow = (float)($row['impacto_caja'] ?? 0.0);
                            $aporteAbs = abs($impactoRow);
                            $pctTop = ($aporteAbs / $baseTopAbs) * 100.0;
                            $pctTotalNeg = ($aporteAbs / $baseTotalNegAbs) * 100.0;
                            $sumAporteAbsTop += $aporteAbs;
                            $sumPctTop += $pctTop;
                            $sumPctTotalNeg += $pctTotalNeg;
                            ?>
                            <tr>
                              <td><?php echo $h((string)($row['componente'] ?? '')); ?></td>
                              <td><?php echo $h((string)($row['cuenta'] ?? '')); ?></td>
                              <td><?php echo $h((string)($row['nombre'] ?? 'Sin nombre')); ?></td>
                              <td class="text-nowrap"><?php echo $formatMoney((float)($row['variacion'] ?? 0.0)); ?></td>
                              <td class="text-danger fw-semibold text-nowrap"><?php echo $formatMoney((float)($row['impacto_caja'] ?? 0.0)); ?></td>
                              <td class="text-nowrap"><?php echo $formatMoney($aporteAbs); ?></td>
                              <td class="text-nowrap"><?php echo number_format($pctTop, 2, ',', '.'); ?>%</td>
                              <td class="text-nowrap"><?php echo number_format($pctTotalNeg, 2, ',', '.'); ?>%</td>
                              <td class="small text-muted">
                                <?php echo $formatMoney((float)($row['saldo_actual'] ?? 0.0)); ?> - <?php echo $formatMoney((float)($row['saldo_comparar'] ?? 0.0)); ?> = <?php echo $formatMoney((float)($row['variacion'] ?? 0.0)); ?>.
                                Regla: <?php echo $h((string)($row['regla'] ?? '')); ?>
                              </td>
                            </tr>
                          <?php endforeach; ?>
                          <tr class="table-light fw-semibold">
                            <td colspan="5">Cierre top mostrado</td>
                            <td class="text-nowrap"><?php echo $formatMoney($sumAporteAbsTop); ?></td>
                            <td class="text-nowrap"><?php echo number_format($sumPctTop, 2, ',', '.'); ?>%</td>
                            <td class="text-nowrap"><?php echo number_format($sumPctTotalNeg, 2, ',', '.'); ?>%</td>
                            <td class="small text-muted">El % del top debe cerrar ~100%.</td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                    <div class="small text-muted mt-2">
                      Suma impactos mostrados (top): <strong><?php echo $formatMoney((float)$flujoTopCuentasImpactoNegativoMostrado); ?></strong> |
                      Total impactos negativos (todas las cuentas): <strong><?php echo $formatMoney((float)$flujoTopCuentasImpactoNegativoTotal); ?></strong> |
                      Diferencia no mostrada en top: <strong><?php echo $formatMoney((float)($flujoTopCuentasImpactoNegativoTotal - $flujoTopCuentasImpactoNegativoMostrado)); ?></strong>.
                    </div>
                  </div>
                <?php endif; ?>
                <?php if ($flujoCuentasCriticas !== []): ?>
                  <div class="mt-2">
                    <div class="fw-semibold">3 cuentas criticas con accion sugerida</div>
                    <div class="small text-muted mb-1">Umbral critico: impacto en caja >= <?php echo number_format($flujoUmbralCriticoPct, 2, ',', '.'); ?>% de los ingresos operacionales del periodo.</div>
                    <div class="small text-muted mb-1">Valor umbral en dinero (base: <?php echo $h($flujoUmbralCriticoBaseLabel); ?>): <?php echo $formatMoney($flujoUmbralCriticoValor); ?>.</div>
                    <div class="table-responsive">
                      <table class="table table-sm mb-0">
                        <thead>
                          <tr>
                            <th>Semaforo</th>
                            <th>Cuenta</th>
                            <th>Nombre</th>
                            <th>Impacto caja</th>
                            <th>% ingresos</th>
                            <th>Accion sugerida</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($flujoCuentasCriticas as $row): ?>
                            <?php $sem = strtoupper(trim((string)($row['semaforo'] ?? 'AMARILLO'))); ?>
                            <tr>
                              <td>
                                <span class="badge <?php echo $sem === 'ROJO' ? 'bg-danger' : 'bg-warning text-dark'; ?>">
                                  <?php echo $h($sem); ?>
                                </span>
                              </td>
                              <td><?php echo $h((string)($row['cuenta'] ?? '')); ?></td>
                              <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                              <td class="text-danger fw-semibold"><?php echo $formatMoney((float)($row['impacto_caja'] ?? 0.0)); ?></td>
                              <td><?php echo number_format((float)($row['peso_ingresos_pct'] ?? 0.0), 2, ',', '.'); ?>%</td>
                              <td><?php echo $h((string)($row['accion_sugerida'] ?? '')); ?></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                <?php endif; ?>
              </details>
              </div>
            </div>
            <div class="col-lg-6">
              <div class="border rounded p-2">
                <div class="small fw-semibold mb-1">Historial mensual <?php echo (int)$selectedYear; ?> (ene-dic) | Modo: <?php echo $h($flujoCompareModeLabel); ?> | Comparacion activa: <?php echo $h($flujoPeriodoActualLabel); ?> vs <?php echo $h($flujoPeriodoCompararLabel); ?></div>
                <div style="position: relative; height: 260px; min-height: 260px; max-height: 260px; overflow: hidden;">
                  <canvas id="flujo-monthly-history-chart-top"></canvas>
                </div>
                <div class="small text-muted mt-1">
                  Dato de <?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? 'Mes')); ?> <?php echo (int)$selectedYear; ?> para la variable actual:
                  <strong><?php echo $formatMoney((float)$flujoSelectedMonthMetricValue); ?></strong>.
                  <?php if (abs((float)$flujoSelectedMonthMetricValue) <= 0.000001): ?>
                    Sin movimiento detectado en el corte mensual para esa variable.
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <div class="col-lg-6">
              <div class="border rounded p-2">
                <div class="small fw-semibold mb-1">Historico anual (corte Dic por ano) | Contexto secundario acumulado</div>
                <div style="position: relative; height: 260px; min-height: 260px; max-height: 260px; overflow: hidden;">
                  <canvas id="flujo-yearly-history-chart-top"></canvas>
                </div>
              </div>
            </div>
            <div class="col-12">
              <div class="border rounded p-2 bg-white">
                <div class="small fw-semibold mb-2">Grafico cruzado mes a mes (seleccion multiple de variables)</div>
                <div class="row g-2 align-items-end">
                  <div class="col-lg-4">
                    <label class="form-label small mb-1">Variables a cruzar (seleccion una a una)</label>
                    <div class="d-flex gap-2 mb-2">
                      <button type="button" class="btn btn-outline-secondary btn-sm" id="flujo-cross-select-all">Todas</button>
                      <button type="button" class="btn btn-outline-secondary btn-sm" id="flujo-cross-clear-all">Limpiar</button>
                      <button type="button" class="btn btn-outline-primary btn-sm" id="flujo-cross-recommended">Combo flujo</button>
                    </div>
                    <div id="flujo-metrics-multi-top" class="border rounded p-2" style="max-height: 220px; overflow: auto;">
                      <?php
                      $flujoCrossDefaults = ['flujo_operacion_indirecto', 'flujo_inversion', 'flujo_financiacion', 'variacion_efectivo'];
                      foreach ($flujoMetricOptions as $metricKey => $metricLabel):
                        $isDefaultSelected = in_array((string)$metricKey, $flujoCrossDefaults, true);
                        $safeMetricId = preg_replace('/[^a-zA-Z0-9_-]+/', '_', (string)$metricKey);
                      ?>
                        <div class="form-check form-check-sm">
                          <input
                            class="form-check-input flujo-cross-metric-check"
                            type="checkbox"
                            value="<?php echo $h($metricKey); ?>"
                            id="flujo-cross-<?php echo $h((string)$safeMetricId); ?>"
                            <?php echo $isDefaultSelected ? 'checked' : ''; ?>
                          >
                          <label class="form-check-label" for="flujo-cross-<?php echo $h((string)$safeMetricId); ?>">
                            <?php echo $h($metricLabel); ?>
                          </label>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                  <div class="col-lg-8">
                    <div style="position: relative; height: 300px; min-height: 300px; max-height: 300px; overflow: hidden;">
                      <canvas id="flujo-monthly-cross-chart-top"></canvas>
                    </div>
                  </div>
                </div>
                <div class="small text-muted mt-2">
                  Sugerencia: para resumen ejecutivo, cruza Operacion (indirecto), Inversion, Financiacion, Ajuste de conciliacion y Variacion real de efectivo.
                </div>
                </div>
            </div>
            <div class="col-12">
              <div class="border rounded p-2 bg-white">
                <div class="small fw-semibold mb-2">Informe mes a mes (corte activo)</div>
                <div class="table-responsive">
                  <table class="table table-sm table-striped mb-0">
                    <thead>
                      <tr>
                        <th>Mes</th>
                        <th>Operacion (indirecto)</th>
                        <th>Inversion</th>
                        <th>Financiacion</th>
                        <th>Ajuste conciliacion</th>
                        <th>Variacion real efectivo (balance)</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($flujoMonthlyCoreRows as $r): ?>
                        <tr class="<?php echo ((int)($r['mes'] ?? 0) === (int)$selectedMonth) ? 'table-info' : ''; ?>">
                          <td><?php echo $h((string)($r['label'] ?? 'Mes')); ?></td>
                          <td><?php echo $formatMoney((float)($r['operacion_indirecta'] ?? 0.0)); ?></td>
                          <td><?php echo $formatMoney((float)($r['inversion'] ?? 0.0)); ?></td>
                          <td><?php echo $formatMoney((float)($r['financiacion'] ?? 0.0)); ?></td>
                          <td><?php echo $formatMoney((float)($r['ajuste_conciliacion'] ?? 0.0)); ?></td>
                          <td><?php echo $formatMoney((float)($r['variacion_efectivo'] ?? 0.0)); ?></td>
                        </tr>
                      <?php endforeach; ?>
                      <?php if ($flujoMonthlyCoreRows === []): ?>
                        <tr><td colspan="6" class="text-muted">Sin base mensual para construir el informe del corte.</td></tr>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
            <div class="col-12">
              <div class="border rounded p-2 bg-light">
                <div class="small fw-semibold mb-2">Rutas de lectura sugeridas (paso a paso)</div>
                <div class="small">
                  <div><strong>Ruta 1 | Capital de trabajo:</strong> selecciona Operacion (indirecto), Variacion CxC (13), Variacion CxP (22/23/24/25/26/28), Variacion inventarios (14). Mira si CxC/inventarios suben cuando operacion cae (drenaje), y si CxP sostiene caja.</div>
                  <div class="mt-1"><strong>Ruta 2 | Dependencia financiera:</strong> selecciona Financiacion, Variacion deuda financiera (21), Variacion real de efectivo. Mira si la caja mejora por deuda y no por operacion.</div>
                  <div class="mt-1"><strong>Ruta 3 | Presion de inversion:</strong> selecciona Inversion, Variacion activos no corrientes (15-19), Caja libre post-inversion. Mira meses con CAPEX alto y caja libre negativa.</div>
                  <div class="mt-1"><strong>Ruta 4 | Calidad del dato:</strong> selecciona Conciliacion metodo indirecto, Conciliacion maxima (%), Variacion real de efectivo. Mira picos de conciliacion para detectar reclasificaciones o partidas pendientes.</div>
                  <div class="mt-1"><strong>Relevancia sugerida:</strong> 1) Operacion (indirecto), 2) Variacion real de efectivo, 3) CxC/CxP/Inventarios, 4) Financiacion y deuda, 5) Inversion/Caja libre.</div>
                </div>
              </div>
            </div>
            <div class="col-12">
              <div class="alert alert-info py-2 small mb-0" id="flujo-cross-auto-insight">
                Observacion automatica: selecciona variables para generar lectura.
              </div>
            </div>
            <div class="col-12">
              <div class="alert alert-light border small mb-0">
                <div class="fw-semibold mb-1">De donde sale este historico</div>
                <div><strong>Mensual (izquierda):</strong> sale de balance mensual del periodo y del periodo comparar segun modo activo. En encadenado: Ene vs Dic previo, Feb vs Ene, Mar vs Feb, Abr vs Mar, etc.</div>
                <div class="mt-1"><strong>Anual (derecha):</strong> sale de cierres de diciembre por anio (Dic de cada anio contra Dic del anio anterior), por eso es contexto de tendencia y no control operativo mes a mes.</div>
                <div class="mt-1"><strong>Regla usada para esta variable:</strong> variacion real de efectivo = saldo clase 11 actual - saldo clase 11 comparar.</div>
                <div class="mt-1 text-muted">Fuente: tabla de balance (cortes mensuales/anuales) y estado de resultados del mismo corte para construir operacion, inversion y financiacion.</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <?php if ($flowIsGerencialTop): ?>
        <div class="card shadow-sm mb-3 screen-only">
          <div class="card-body">
            <h2 class="h6">Método directo</h2>
            <div class="table-responsive">
              <table class="table table-sm table-striped mb-0">
                <thead><tr><th>Linea</th><th>Valor</th></tr></thead>
                <tbody>
                  <?php foreach ($flujoCajaDirectoRows as $row): ?>
                    <tr class="<?php echo !empty($row['strong']) ? 'table-light fw-semibold' : ''; ?>">
                      <td><?php echo $h((string)($row['linea'] ?? '')); ?></td>
                      <td><?php echo $formatMoney((float)($row['valor'] ?? 0.0)); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <div class="card shadow-sm mb-3 screen-only">
        <div class="card-body">
          <h2 class="h6">Método indirecto</h2>
          <div class="table-responsive">
            <table class="table table-sm table-striped mb-0">
              <thead><tr><th>Linea</th><th>Valor</th></tr></thead>
              <tbody>
                <?php foreach ($flujoCajaIndirectoRows as $row): ?>
                  <tr class="<?php echo !empty($row['strong']) ? 'table-light fw-semibold' : ''; ?>">
                    <td><?php echo $h((string)($row['linea'] ?? '')); ?></td>
                    <td><?php echo $formatMoney((float)($row['valor'] ?? 0.0)); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
        </div>
      </details>
    <?php endif; ?>
    <?php if ($selectedModule === 'balance'): ?>
      <?php if ($balanceDataWarnings !== []): ?>
        <details class="small text-muted mb-3 screen-only"><summary>Fuente y corte de los datos</summary><p>
          <?php echo $h(implode(' | ', $balanceDataWarnings)); ?>
        </p></details>
      <?php endif; ?>
      <?php if ($balanceSourceYear === 'sin_datos' || $balanceSourceCompareYear === 'sin_datos'): ?>
        <?php require __DIR__.'/balance_sin_datos.php'; ?>
      <?php elseif ($isPrintView): ?>
        <div class="card shadow-sm mb-3 print-report">
          <div class="card-body">
            <div class="print-cover text-center">
              <div class="print-company-name"><?php echo $h((string)($printCompanyName ?? 'EMPRESA')); ?></div>
              <?php if (trim((string)($printCompanyNit ?? '')) !== ''): ?>
                <div class="small">NIT: <?php echo $h((string)$printCompanyNit); ?></div>
              <?php endif; ?>
              <div class="small"><?php echo $h((string)($printCity ?? '')); ?></div>
              <h2 class="print-cover-title mt-3 mb-1">Estado de Situacion Financiera</h2>
              <div class="print-cover-subtitle"><?php echo $h($printPeriodNarrative); ?></div>
              <div class="print-cover-subtitle">Presentacion formal para terceros y entidades financieras (cifras en pesos colombianos).</div>
            </div>
            <div class="table-responsive mb-3">
              <table class="table table-sm table-bordered align-middle mb-0 print-note-table">
                <thead class="table-light">
                  <tr>
                    <th>Concepto</th>
                    <th># Nota</th>
                    <th><?php echo (int)$selectedYear; ?></th>
                    <th><?php echo (int)$selectedCompareYear; ?></th>
                    <th>Variacion abs.</th>
                    <th>Variacion %</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($esfBankRows as $line): ?>
                    <?php $type = (string)($line['type'] ?? 'line'); ?>
                    <?php if ($type === 'section' || $type === 'subsection'): ?>
                      <tr class="table-light">
                        <td colspan="6" class="fw-bold"><?php echo $h((string)($line['label'] ?? '')); ?></td>
                      </tr>
                    <?php else: ?>
                      <?php
                      $key = (string)($line['key'] ?? '');
                      $actual = array_key_exists('actual', $line)
                        ? (float)($line['actual'] ?? 0.0)
                        : (float)($esfActual[$key] ?? 0.0);
                      $comparar = array_key_exists('compare', $line)
                        ? (float)($line['compare'] ?? 0.0)
                        : (float)($esfComparar[$key] ?? 0.0);
                      $diff = $actual - $comparar;
                      $pct = abs($comparar) > 0.000001 ? (($diff / abs($comparar)) * 100.0) : null;
                      $isStrong = in_array($type, ['total', 'grand_total'], true);
                      $noteRef = trim((string)($line['note'] ?? ''));
                      if ($noteRef === '') {
                        $noteRef = $resolveEsfNoteRef($key);
                      }
                      ?>
                      <tr class="<?php echo $isStrong ? 'table-light' : ''; ?>">
                        <td class="<?php echo $isStrong ? 'fw-bold' : ($type === 'detail' ? '' : 'fw-semibold'); ?>"><?php echo $h((string)($line['label'] ?? '')); ?></td>
                        <td><?php echo $h($noteRef !== '' ? $noteRef : 'N/A'); ?></td>
                        <td><?php echo $formatMoney($actual); ?></td>
                        <td><?php echo $formatMoney($comparar); ?></td>
                        <td><?php echo $formatMoney($diff); ?></td>
                        <td><?php echo $pct !== null ? number_format($pct, 2, ',', '.') . '%' : 'N/A'; ?></td>
                      </tr>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div class="small text-muted">
              Verificacion de cuadre: Activo <?php echo $formatMoney((float)$esfActual['total_activo']); ?> vs Pasivo+Patrimonio <?php echo $formatMoney((float)$esfActual['total_pasivo_patrimonio']); ?>.
              Diferencia final: <?php echo $formatMoney((float)$esfDiffFinalActual); ?>.
            </div>
            <div class="row print-signatures">
              <div class="col-6">
                <div class="print-sign-line">
                  <div class="fw-semibold"><?php echo $h((string)($printLegalRepName !== '' ? $printLegalRepName : 'Representante Legal')); ?></div>
                  <div class="small text-muted">Representante Legal</div>
                  <?php if (trim((string)($printLegalRepDoc ?? '')) !== ''): ?>
                    <div class="small text-muted"><?php echo $h((string)$printLegalRepDoc); ?></div>
                  <?php endif; ?>
                </div>
              </div>
              <div class="col-6">
                <div class="print-sign-line">
                  <div class="fw-semibold"><?php echo $h((string)($printAccountantName !== '' ? $printAccountantName : 'Contador Publico')); ?></div>
                  <div class="small text-muted">Contador Publico</div>
                  <?php if (trim((string)($printAccountantDoc ?? '')) !== ''): ?>
                    <div class="small text-muted"><?php echo $h((string)$printAccountantDoc); ?></div>
                  <?php endif; ?>
                  <?php if (trim((string)($printAccountantCard ?? '')) !== ''): ?>
                    <div class="small text-muted">T.P. <?php echo $h((string)$printAccountantCard); ?></div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php else: ?>
        <div class="alert alert-info mb-3 screen-only">
          Cortes comparados: <?php echo $h((string)($monthLabels[$balanceSourceMonthYear] ?? 'Sin corte')); ?> <?php echo (int)$selectedYear; ?>
          vs <?php echo $h((string)($monthLabels[$balanceSourceMonthCompareYear] ?? 'Sin corte')); ?> <?php echo (int)$selectedCompareYear; ?>.
          <?php if ($balanceSourceMonthYear !== $balanceSourceMonthCompareYear): ?>
            El comparativo usa el cierre disponible del anio anterior; no es una variacion entre el mismo mes de ambos anios.
          <?php endif; ?>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Total activo <?php echo (int)$selectedYear; ?></div><div class="h5 mb-0"><?php echo number_format((float)($balanceSummary['total_year'] ?? 0), 2, ',', '.'); ?></div></div></div></div>
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Total activo <?php echo (int)$selectedCompareYear; ?></div><div class="h5 mb-0"><?php echo number_format((float)($balanceSummary['total_compare_year'] ?? 0), 2, ',', '.'); ?></div></div></div></div>
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Variacion absoluta</div><div class="h5 mb-0"><?php echo number_format((float)($balanceSummary['variacion_absoluta'] ?? 0), 2, ',', '.'); ?></div></div></div></div>
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Variacion relativa</div><div class="h5 mb-0"><?php echo ($balanceSummary['variacion_relativa_pct'] ?? null) !== null ? number_format((float)$balanceSummary['variacion_relativa_pct'], 2, ',', '.') . '%' : 'N/A'; ?></div></div></div></div>
        </div>
        <div class="row g-2 mb-3 screen-only">
          <div class="col-md-3"><div class="border rounded p-2 bg-white"><div class="small text-muted">Cartera</div><div class="fw-semibold"><?php echo $formatMoney((float)($esfActual['cartera'] ?? 0.0)); ?></div><div class="small text-muted">Comparar: <?php echo $formatMoney((float)($esfComparar['cartera'] ?? 0.0)); ?></div></div></div>
          <div class="col-md-3"><div class="border rounded p-2 bg-white"><div class="small text-muted">Capital de trabajo</div><div class="fw-semibold"><?php echo $formatMoney((float)($esfActual['capital_trabajo'] ?? 0.0)); ?></div><div class="small text-muted">Comparar: <?php echo $formatMoney((float)($esfComparar['capital_trabajo'] ?? 0.0)); ?></div></div></div>
          <div class="col-md-3"><div class="border rounded p-2 bg-white"><div class="small text-muted">Inventarios</div><div class="fw-semibold"><?php echo $formatMoney((float)($esfActual['inventarios'] ?? 0.0)); ?></div><div class="small text-muted">Comparar: <?php echo $formatMoney((float)($esfComparar['inventarios'] ?? 0.0)); ?></div></div></div>
          <div class="col-md-3"><div class="border rounded p-2 bg-white"><div class="small text-muted">Cuentas por pagar</div><div class="fw-semibold"><?php echo $formatMoney((float)($esfActual['cuentas_por_pagar'] ?? 0.0)); ?></div><div class="small text-muted">Comparar: <?php echo $formatMoney((float)($esfComparar['cuentas_por_pagar'] ?? 0.0)); ?></div></div></div>
        </div>
        <div class="alert alert-info py-2 mb-3 screen-only">
          Las graficas separan el mismo mes entre anios de los cierres anuales. Cada barra identifica su corte; un dato faltante no se convierte en cero.
        </div>
        <div class="d-flex justify-content-end mb-2 screen-only">
          <div class="btn-group btn-group-sm" role="group" aria-label="Vista ESF">
            <a class="btn <?php echo $selectedVisualView === 'ejecutiva' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&periodo_vista=<?php echo $h((string)$selectedPeriodView); ?>&vista=ejecutiva&income_profile=<?php echo $h((string)$selectedIncomeProfile); ?>&modulo=balance<?php echo $isFinancialAnalysisNav ? '&nav=analisis' : ''; ?>">Vista ejecutiva</a>
            <a class="btn <?php echo $selectedVisualView === 'detallada' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&periodo_vista=<?php echo $h((string)$selectedPeriodView); ?>&vista=detallada&income_profile=<?php echo $h((string)$selectedIncomeProfile); ?>&modulo=balance<?php echo $isFinancialAnalysisNav ? '&nav=analisis' : ''; ?>">Vista detallada</a>
          </div>
        </div>

        <details class="mb-3 screen-only" open>
          <summary class="fw-semibold">Graficas clave ESF</summary>
          <div class="card shadow-sm mt-2">
            <div class="card-body">
              <p class="small">Arriba: enero a diciembre, comparando cada mes del anio elegido con el mismo mes del anio anterior. Abajo: cierres de diciembre de los ultimos cinco anios y el corte seleccionado del anio actual.</p>
              <div class="row g-3" id="balanceChartsAccordion">
                <div class="col-12">
                <div class="accordion-item mb-2">
                  <h2 class="accordion-header" id="balanceChartHeadingCurrent">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#balanceChartCurrent" aria-expanded="true" aria-controls="balanceChartCurrent">
                      1. Comparativo mes a mes: <?php echo (int)$selectedYear; ?> vs <?php echo (int)($selectedYear - 1); ?>
                    </button>
                  </h2>
                  <div id="balanceChartCurrent" class="accordion-collapse collapse show" aria-labelledby="balanceChartHeadingCurrent">
                    <div class="accordion-body">
                      <div class="alert alert-info py-2 px-3 small mb-2">
                        Enero a diciembre en el eje horizontal: hasta dos barras por mes, una de <?php echo (int)($selectedYear - 1); ?> y otra de <?php echo (int)$selectedYear; ?>, con el saldo al cierre de ese mismo mes. El anio seleccionado se muestra hasta <?php echo $h($monthLabels[$selectedMonth]); ?>, segun los datos cargados.
                      </div>
                      <p class="small">Si de 2025 solo existe diciembre, su barra aparece unicamente en diciembre; los meses disponibles de 2026 aparecen en su posicion. En 2027 se compararan enero con enero de 2026, febrero con febrero y asi sucesivamente, a medida que se carguen los cortes. Cada barra es un saldo de cierre; no se suman meses ni se muestran movimientos debito o credito.</p>
                      <p class="small">Sin datos significa que falta ese corte: no se dibuja una barra ni se convierte en saldo cero. Un cero registrado y un saldo negativo se conservan.</p>
                      <label class="form-label">Rubro a comparar en el mismo mes</label>
                      <div class="d-flex flex-wrap gap-2 mb-2" id="balance-current-buttons">
                        <?php foreach ($balanceMetricOptions as $metricKey => $metricLabel): ?>
                          <button type="button" class="btn btn-sm <?php echo $metricKey === 'activo_total' ? 'btn-primary' : 'btn-outline-primary'; ?>" data-balance-current-key="<?php echo $h($metricKey); ?>">
                            <?php echo $h($metricLabel); ?>
                          </button>
                        <?php endforeach; ?>
                      </div>
                      <select id="balance-current-series" class="form-select form-select-sm mb-2 d-none">
                        <?php foreach ($balanceMetricOptions as $metricKey => $metricLabel): ?>
                          <option value="<?php echo $h($metricKey); ?>" <?php echo $metricKey === 'activo_total' ? 'selected' : ''; ?>><?php echo $h($metricLabel); ?></option>
                        <?php endforeach; ?>
                      </select>
                      <div style="position: relative; height: 360px; min-height: 360px; max-height: 360px; overflow: hidden;">
                        <canvas id="balance-current-chart"></canvas>
                      </div>
                    </div>
                  </div>
                </div>
                </div>
                <?php require __DIR__ . '/grafica_saldos_totales.php'; ?>
              </div>
            </div>
          </div>
        </details>

        <?php require __DIR__ . '/academia_esf.php'; ?>

        <details class="mb-3 screen-only" open>
          <summary class="fw-semibold">Analisis vertical <?php echo $h($profileLabelDynamic); ?> (estructura)</summary>
          <div class="card shadow-sm mt-2">
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                  <thead><tr><th>Cuenta</th><th>Base: <?php echo $h((string)($monthLabels[$balanceSourceMonthCompareYear] ?? 'Sin corte')); ?> <?php echo (int)$selectedCompareYear; ?></th><th>Actual: <?php echo $h((string)($monthLabels[$balanceSourceMonthYear] ?? 'Sin corte')); ?> <?php echo (int)$selectedYear; ?></th><th>Part. vertical anio anterior</th><th>Part. vertical anio actual</th><th>Variacion en pesos</th><th>Variacion porcentual</th><th><?php echo $h($profileReadingLabelDynamic); ?></th><th>Semaforo</th></tr></thead>
                  <tbody>
                    <?php foreach ($balanceVerticalGerencialRows as $vRow): ?>
                      <?php $vLevel = (string)($vRow['semaforo'] ?? 'amarillo'); ?>
                      <tr>
                        <td class="fw-semibold"><?php echo $h((string)($vRow['cuenta'] ?? '')); ?></td>
                        <td><?php echo number_format((float)($vRow['prev'] ?? 0.0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($vRow['actual'] ?? 0.0), 2, ',', '.'); ?></td>
                        <td><?php echo ($vRow['vert_prev'] ?? null) !== null ? number_format((float)$vRow['vert_prev'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                        <td><?php echo ($vRow['vert_actual'] ?? null) !== null ? number_format((float)$vRow['vert_actual'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                        <td><?php echo number_format((float)($vRow['var_abs'] ?? 0.0), 2, ',', '.'); ?></td>
                        <td><?php echo ($vRow['var_pct'] ?? null) !== null ? number_format((float)$vRow['var_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                        <td><?php echo $h((string)($vRow['lectura'] ?? '')); ?></td>
                        <td><span class="badge text-bg-<?php echo $h($balanceSemaforoBadge($vLevel)); ?>"><?php echo $h(strtoupper($vLevel)); ?></span></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </details>

        <?php $balanceDiagnosticKind='vertical'; require __DIR__.'/balance_diagnostico.php'; ?>
        <?php require __DIR__.'/balance_patrimonio_composicion.php'; ?>
        <details class="mb-3 screen-only" open>
          <summary class="fw-semibold">Analisis horizontal <?php echo $h($profileLabelDynamic); ?> (variacion)</summary>
          <div class="card shadow-sm mt-2">
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                  <thead><tr><th>Cuenta</th><th>Base: <?php echo $h((string)($monthLabels[$balanceSourceMonthCompareYear] ?? 'Sin corte')); ?> <?php echo (int)$selectedCompareYear; ?></th><th>Actual: <?php echo $h((string)($monthLabels[$balanceSourceMonthYear] ?? 'Sin corte')); ?> <?php echo (int)$selectedYear; ?></th><th>Variacion absoluta $</th><th>Variacion porcentual %</th><th>Tendencia</th><th><?php echo $h($profileReadingLabelDynamic); ?></th><th>Semaforo</th></tr></thead>
                  <tbody>
                    <?php foreach ($balanceHorizontalGerencialRows as $hRow): ?>
                      <?php $hLevel = (string)($hRow['semaforo'] ?? 'amarillo'); ?>
                      <tr>
                        <td class="fw-semibold"><?php echo $h((string)($hRow['cuenta'] ?? '')); ?></td>
                        <td><?php echo number_format((float)($hRow['prev'] ?? 0.0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($hRow['actual'] ?? 0.0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($hRow['var_abs'] ?? 0.0), 2, ',', '.'); ?></td>
                        <td><?php echo ($hRow['var_pct'] ?? null) !== null ? number_format((float)$hRow['var_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                        <td><?php echo $h((string)($hRow['tendencia'] ?? '')); ?></td>
                        <td><?php echo $h((string)($hRow['lectura'] ?? '')); ?></td>
                        <td><span class="badge text-bg-<?php echo $h($balanceSemaforoBadge($hLevel)); ?>"><?php echo $h(strtoupper($hLevel)); ?></span></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </details>

        <?php $balanceDiagnosticKind='horizontal'; require __DIR__.'/balance_diagnostico.php'; ?>
        <?php if ($selectedVisualView === 'detallada'): ?>
        <div class="card shadow-sm mb-3 screen-only">
          <div class="card-body">
            <h2 class="h6 mb-2">Toplist de lectura rapida del Balance</h2>
            <ol class="small mb-0">
              <li><strong>Total <?php echo (int)$selectedYear; ?></strong>: total de activos del corte para lectura estructural comparativa.</li>
              <li><strong>Variacion absoluta</strong>: cambio en pesos entre <?php echo (int)$selectedYear; ?> y <?php echo (int)$selectedCompareYear; ?>.</li>
              <li><strong>Variacion relativa</strong>: cambio porcentual sobre el anio comparar.</li>
              <li>Para responder "que crecio": revisar primero <strong>Presentacion horizontal</strong> (valores) y luego <strong>Presentacion vertical</strong> (participaciones).</li>
              <li>Regla de control clave: <strong>Activo = Pasivo + Patrimonio</strong> (validar en el cuadro de cuadre).</li>
            </ol>
          </div>
        </div>

        <div class="card shadow-sm mb-3 screen-only">
          <div class="card-body">
            <h2 class="h6 mb-2">Analisis descriptivo: horizontal y vertical</h2>
            <div class="row g-3">
              <div class="col-lg-6">
                <div class="small fw-semibold mb-1">Horizontal (crecimiento entre anios)</div>
                <ol class="small mb-0">
                  <li>
                    Mayor cambio absoluto:
                    <?php if (is_array($balanceHorizontalTopAbs)): ?>
                      <?php echo $h((string)($balanceHorizontalTopAbs['nombre'] ?? 'Grupo')); ?> con <?php echo $formatMoney((float)($balanceHorizontalTopAbs['variacion_absoluta'] ?? 0.0)); ?>.
                    <?php else: ?>
                      sin dato.
                    <?php endif; ?>
                  </li>
                  <li>
                    Mayor crecimiento porcentual:
                    <?php if (is_array($balanceHorizontalTopGrowth) && ($balanceHorizontalTopGrowth['variacion_relativa_pct'] ?? null) !== null): ?>
                      <?php echo $h((string)($balanceHorizontalTopGrowth['nombre'] ?? 'Grupo')); ?> (<?php echo number_format((float)$balanceHorizontalTopGrowth['variacion_relativa_pct'], 2, ',', '.'); ?>%).
                    <?php else: ?>
                      sin dato.
                    <?php endif; ?>
                  </li>
                  <li>
                    Mayor caida porcentual:
                    <?php if (is_array($balanceHorizontalTopDrop) && ($balanceHorizontalTopDrop['variacion_relativa_pct'] ?? null) !== null): ?>
                      <?php echo $h((string)($balanceHorizontalTopDrop['nombre'] ?? 'Grupo')); ?> (<?php echo number_format((float)$balanceHorizontalTopDrop['variacion_relativa_pct'], 2, ',', '.'); ?>%).
                    <?php else: ?>
                      sin dato.
                    <?php endif; ?>
                  </li>
                </ol>
              </div>
              <div class="col-lg-6">
                <div class="small fw-semibold mb-1">Vertical (cambio de estructura)</div>
                <ol class="small mb-0">
                  <li>
                    Mayor desplazamiento en participacion:
                    <?php if (is_array($balanceVerticalTopShift) && ($balanceVerticalTopShift['delta_participacion_pp'] ?? null) !== null): ?>
                      <?php echo $h((string)($balanceVerticalTopShift['nombre'] ?? 'Grupo')); ?> (<?php echo number_format((float)$balanceVerticalTopShift['delta_participacion_pp'], 2, ',', '.'); ?> pp).
                    <?php else: ?>
                      sin dato.
                    <?php endif; ?>
                  </li>
                  <li>
                    Ganancia de participacion:
                    <?php if (is_array($balanceVerticalTopGain) && ($balanceVerticalTopGain['delta_participacion_pp'] ?? null) !== null): ?>
                      <?php echo $h((string)($balanceVerticalTopGain['nombre'] ?? 'Grupo')); ?> (<?php echo number_format((float)$balanceVerticalTopGain['delta_participacion_pp'], 2, ',', '.'); ?> pp).
                    <?php else: ?>
                      sin dato.
                    <?php endif; ?>
                  </li>
                  <li>
                    Perdida de participacion:
                    <?php if (is_array($balanceVerticalTopLoss) && ($balanceVerticalTopLoss['delta_participacion_pp'] ?? null) !== null): ?>
                      <?php echo $h((string)($balanceVerticalTopLoss['nombre'] ?? 'Grupo')); ?> (<?php echo number_format((float)$balanceVerticalTopLoss['delta_participacion_pp'], 2, ',', '.'); ?> pp).
                    <?php else: ?>
                      sin dato.
                    <?php endif; ?>
                  </li>
                </ol>
              </div>
            </div>
          </div>
        </div>

        <div class="card shadow-sm mb-3 screen-only" id="verificacion-balance">
          <div class="card-body">
            <h2 class="h6 mb-2">Cuadre del balance (control)</h2>
            <details>
              <summary class="btn btn-outline-primary btn-sm">Verificar cuadre del balance</summary>
              <div class="row g-2 mt-2">
                <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Total Activo <?php echo (int)$selectedYear; ?></div><div class="fw-semibold"><?php echo $formatMoney((float)$esfActual['total_activo']); ?></div></div></div>
                <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Total Pasivo + Patrimonio <?php echo (int)$selectedYear; ?></div><div class="fw-semibold"><?php echo $formatMoney((float)$esfActual['total_pasivo_patrimonio']); ?></div></div></div>
                <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Diferencia final</div><div class="fw-semibold"><?php echo $formatMoney((float)$esfDiffFinalActual); ?></div></div></div>
                <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Estado</div><div class="fw-semibold <?php echo $esfIsBalancedActual ? 'text-success' : 'text-danger'; ?>"><?php echo $esfIsBalancedActual ? 'CUADRADO' : 'REVISAR'; ?></div></div></div>
              </div>
              <div class="small text-muted mt-2">
                Diferencia pendiente de conciliacion (sin ajuste automatico al patrimonio): <?php echo $formatMoney((float)$esfResidualActual); ?>.
              </div>
            </details>
          </div>
        </div>

        <div class="card shadow-sm mb-3 screen-only">
          <div class="card-body">
            <h2 class="h6 mb-2">Presentacion horizontal</h2>
            <div class="table-responsive mb-3">
              <table class="table table-sm table-striped mb-0">
                <thead><tr><th>Grupo</th><th>Nombre</th><th><?php echo (int)$selectedYear; ?></th><th><?php echo (int)$selectedCompareYear; ?></th><th>Var. abs.</th><th>Var. %</th></tr></thead>
                <tbody>
                  <?php foreach ($balanceHorizontal as $row): ?>
                    <tr>
                      <td><?php echo $h((string)($row['grupo'] ?? '')); ?></td>
                      <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                      <td><?php echo number_format((float)($row['total_year'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo number_format((float)($row['total_compare_year'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo number_format((float)($row['variacion_absoluta'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo ($row['variacion_relativa_pct'] ?? null) !== null ? number_format((float)$row['variacion_relativa_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($balanceHorizontal === []): ?>
                    <tr><td colspan="6" class="text-muted">No hay datos de balance para el periodo seleccionado.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <h2 class="h6 mb-2 mt-3">Presentacion vertical</h2>
            <div class="table-responsive">
              <table class="table table-sm table-striped mb-0">
                <thead><tr><th>Grupo</th><th>Nombre</th><th>Participacion <?php echo (int)$selectedYear; ?></th><th>Participacion <?php echo (int)$selectedCompareYear; ?></th><th>Delta (pp)</th></tr></thead>
                <tbody>
                  <?php foreach ($balanceVertical as $row): ?>
                    <tr>
                      <td><?php echo $h((string)($row['grupo'] ?? '')); ?></td>
                      <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                      <td><?php echo ($row['participacion_year_pct'] ?? null) !== null ? number_format((float)$row['participacion_year_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                      <td><?php echo ($row['participacion_compare_year_pct'] ?? null) !== null ? number_format((float)$row['participacion_compare_year_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                      <td><?php echo ($row['delta_participacion_pp'] ?? null) !== null ? number_format((float)$row['delta_participacion_pp'], 2, ',', '.') : 'N/A'; ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($balanceVertical === []): ?>
                    <tr><td colspan="5" class="text-muted">No hay datos de participacion para el periodo seleccionado.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="card shadow-sm mb-3 screen-only">
          <div class="card-body">
            <h2 class="h6 mb-2">Modelo formal (tipo bancario, detalle por cuenta mayor)</h2>
            <div class="table-responsive">
              <table class="table table-sm table-bordered mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Concepto</th>
                    <th># Nota</th>
                    <th><?php echo (int)$selectedYear; ?></th>
                    <th><?php echo (int)$selectedCompareYear; ?></th>
                    <th>Variacion abs.</th>
                    <th>Variacion %</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($esfBankRows as $line): ?>
                    <?php $type = (string)($line['type'] ?? 'line'); ?>
                    <?php if ($type === 'section' || $type === 'subsection'): ?>
                      <tr class="table-light">
                        <td colspan="6" class="fw-bold"><?php echo $h((string)($line['label'] ?? '')); ?></td>
                      </tr>
                    <?php else: ?>
                      <?php
                      $key = (string)($line['key'] ?? '');
                      $actual = array_key_exists('actual', $line)
                        ? (float)($line['actual'] ?? 0.0)
                        : (float)($esfActual[$key] ?? 0.0);
                      $comparar = array_key_exists('compare', $line)
                        ? (float)($line['compare'] ?? 0.0)
                        : (float)($esfComparar[$key] ?? 0.0);
                      $diff = $actual - $comparar;
                      $pct = abs($comparar) > 0.000001 ? (($diff / abs($comparar)) * 100.0) : null;
                      $isStrong = in_array($type, ['total', 'grand_total'], true);
                      $noteRef = trim((string)($line['note'] ?? ''));
                      if ($noteRef === '') {
                        $noteRef = $resolveEsfNoteRef($key);
                      }
                      ?>
                      <tr class="<?php echo $isStrong ? 'table-light' : ''; ?>">
                        <td class="<?php echo $isStrong ? 'fw-bold' : ($type === 'detail' ? '' : 'fw-semibold'); ?>"><?php echo $h((string)($line['label'] ?? '')); ?></td>
                        <td><?php echo $h($noteRef !== '' ? $noteRef : 'N/A'); ?></td>
                        <td><?php echo $formatMoney($actual); ?></td>
                        <td><?php echo $formatMoney($comparar); ?></td>
                        <td><?php echo $formatMoney($diff); ?></td>
                        <td><?php echo $pct !== null ? number_format($pct, 2, ',', '.') . '%' : 'N/A'; ?></td>
                      </tr>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="card shadow-sm mb-3 screen-only">
          <div class="card-body">
            <h2 class="h6 mb-2">Estructura del balance segun cuentas cargadas (Simi)</h2>
            <details>
              <summary class="btn btn-outline-primary btn-sm">Ver estructura cargada (acordeon)</summary>
              <div class="alert alert-secondary py-2 small mt-2 mb-2">
                Esta presentacion se arma automaticamente con las cuentas subidas. No usa una plantilla fija.
              </div>
              <div class="small mb-2">
                <strong>Toplist para analista:</strong>
                <ol class="mb-0">
                  <li>Linea gris: encabezado estructural (nivel 1).</li>
                  <li>Linea amarilla: variacion relevante (>= 40% en valor absoluto).</li>
                  <li>Linea roja: variacion critica (>= 100% en valor absoluto).</li>
                  <li>Revisar primero filas rojas y luego amarillas para explicacion ejecutiva.</li>
                </ol>
              </div>
              <div class="small text-muted mb-2">
                Alertas detectadas en este corte: <?php echo (int)$balanceStructureWarningRows; ?> relevantes y <?php echo (int)$balanceStructureCriticalRows; ?> criticas.
              </div>
              <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                  <thead><tr><th>Nivel</th><th>Codigo</th><th>Nombre</th><th><?php echo (int)$selectedYear; ?></th><th><?php echo (int)$selectedCompareYear; ?></th><th>Var. abs.</th><th>Var. %</th></tr></thead>
                  <tbody>
                    <?php foreach ($balanceStructuredRows as $row): ?>
                      <?php if((float)($row['total_year']??0)===0.0&&(float)($row['total_compare_year']??0)===0.0)continue; ?>
                      <?php
                      $level = (int)($row['nivel'] ?? 2);
                      $varPctRaw = $row['variacion_relativa_pct'] ?? null;
                      $varPct = $varPctRaw !== null ? (float)$varPctRaw : null;
                      $rowClass = '';
                      if ($level === 1) {
                        $rowClass = 'table-light';
                      } elseif ($varPct !== null && abs($varPct) >= 100.0) {
                        $rowClass = 'table-danger';
                      } elseif ($varPct !== null && abs($varPct) >= 40.0) {
                        $rowClass = 'table-warning';
                      }
                      ?>
                      <tr class="<?php echo $rowClass; ?>">
                        <td><?php echo $level; ?></td>
                        <td class="<?php echo $level === 1 ? 'fw-semibold' : ''; ?>"><?php echo $h((string)($row['codigo'] ?? '')); ?></td>
                        <td class="<?php echo $level === 1 ? 'fw-semibold' : ''; ?>"><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                        <td><?php echo number_format((float)($row['total_year'] ?? 0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($row['total_compare_year'] ?? 0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($row['variacion_absoluta'] ?? 0), 2, ',', '.'); ?></td>
                        <td><?php echo $varPct !== null ? number_format($varPct, 2, ',', '.') . '%' : 'N/A'; ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if ($balanceStructuredRows === []): ?>
                      <tr><td colspan="7" class="text-muted">No hay estructura disponible para el balance cargado.</td></tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </details>
          </div>
        </div>

        <div class="card shadow-sm mb-3 screen-only">
          <div class="card-body">
            <h2 class="h6 mb-2">Conclusion automatica del analista</h2>
            <div class="mb-2">
              <span class="badge text-bg-<?php echo $h((string)($balanceDiagnostic['badge'] ?? 'secondary')); ?>">
                Semaforo: <?php echo $h((string)($balanceDiagnostic['label'] ?? 'N/A')); ?>
              </span>
            </div>
            <div class="table-responsive mb-2">
              <table class="table table-sm table-bordered mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Control</th>
                    <th>Estado</th>
                    <th>Detalle</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ((array)($balanceDiagnostic['items'] ?? []) as $diagItem): ?>
                    <?php
                    $diagLevel = strtolower(trim((string)($diagItem['level'] ?? 'verde')));
                    $diagMeta = (array)($semaforoMetaByLevel[$diagLevel] ?? $semaforoMetaByLevel['verde']);
                    ?>
                    <tr class="<?php echo $h((string)($diagMeta['row'] ?? '')); ?>">
                      <td><?php echo $h((string)($diagItem['label'] ?? 'Control')); ?></td>
                      <td class="fw-semibold"><?php echo $h((string)($diagMeta['label'] ?? strtoupper($diagLevel))); ?></td>
                      <td><?php echo $h((string)($diagItem['detail'] ?? '')); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php foreach ((array)($balanceDiagnostic['paragraphs'] ?? []) as $paragraph): ?>
              <p class="small mb-2"><?php echo $h((string)$paragraph); ?></p>
            <?php endforeach; ?>
          </div>
        </div>

      <?php endif; ?>
    <?php endif; ?>
    <?php endif; ?>

    <?php if ($selectedModule === 'resultado'): ?>
      <?php if ($resultadoDataWarnings !== []): ?>
        <div class="alert alert-warning screen-only">
          <strong>Diagnostico de datos PYG:</strong><br>
          <?php echo $h(implode(' | ', $resultadoDataWarnings)); ?>
        </div>
      <?php endif; ?>
      <?php if ($isPrintView): ?>
        <div class="card shadow-sm mb-3 print-report">
          <div class="card-body">
            <div class="print-cover text-center">
              <div class="print-company-name"><?php echo $h((string)($printCompanyName ?? 'EMPRESA')); ?></div>
              <?php if (trim((string)($printCompanyNit ?? '')) !== ''): ?>
                <div class="small">NIT: <?php echo $h((string)$printCompanyNit); ?></div>
              <?php endif; ?>
              <div class="small"><?php echo $h((string)($printCity ?? '')); ?></div>
              <h2 class="print-cover-title mt-3 mb-1">Estado de Perdidas y Ganancias</h2>
              <div class="print-cover-subtitle">
                Comparativo mensual <?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? 'Mes')); ?> <?php echo (int)$selectedYear; ?>
                vs <?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? 'Mes')); ?> <?php echo (int)$selectedCompareYear; ?>.
                Corte fiscal: <?php echo $h($reportCutDate !== '' ? $reportCutDate : (string)$selectedYear); ?>.
              </div>
              <div class="print-cover-subtitle">Metodologia: utilidad operativa + ingresos no operacionales - gastos no operacionales - impuesto.</div>
            </div>
            <div class="table-responsive mb-3">
              <table class="table table-sm table-bordered align-middle mb-0 print-note-table">
                <thead class="table-light">
                  <tr>
                    <th>Concepto</th>
                    <th># Nota</th>
                    <th><?php echo (int)$selectedYear; ?></th>
                    <th><?php echo (int)$selectedCompareYear; ?></th>
                    <th>Variacion abs.</th>
                    <th>Variacion %</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($pAndGComparativeRows as $line): ?>
                    <?php
                    $label = (string)($line['label'] ?? '');
                    $isSummaryLine = str_contains($label, 'Ganancia');
                    $actual = (float)($line['actual'] ?? 0.0);
                    $comparar = (float)($line['comparar'] ?? 0.0);
                    $diff = $actual - $comparar;
                    $pct = abs($comparar) > 0.000001 ? (($diff / abs($comparar)) * 100.0) : null;
                    $noteRef = trim((string)($line['note'] ?? ''));
                    ?>
                    <tr class="<?php echo $isSummaryLine ? 'table-light' : ''; ?>">
                      <td class="<?php echo $isSummaryLine ? 'fw-semibold' : ''; ?>"><?php echo $h($label); ?></td>
                      <td><?php echo $h($noteRef !== '' ? $noteRef : 'N/A'); ?></td>
                      <td><?php echo $formatMoney($actual); ?></td>
                      <td><?php echo $formatMoney($comparar); ?></td>
                      <td><?php echo $formatMoney($diff); ?></td>
                      <td><?php echo $pct !== null ? number_format($pct, 2, ',', '.') . '%' : 'N/A'; ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php if ($resultadoPresentationComparative !== []): ?>
              <div class="table-responsive mb-3">
                <table class="table table-sm table-bordered align-middle mb-0 print-note-table">
                  <thead class="table-light">
                    <tr>
                      <th>Linea (perfil <?php echo $h($resultadoIncomeProfileLabel); ?>)</th>
                      <th># Nota</th>
                      <th><?php echo (int)$selectedYear; ?></th>
                      <th><?php echo (int)$selectedCompareYear; ?></th>
                      <th>Variacion abs.</th>
                      <th>Variacion %</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($resultadoPresentationComparative as $line): ?>
                      <?php
                      $lineType = trim((string)($line['type'] ?? 'detail'));
                      $lineLabel = (string)($line['label'] ?? 'Linea');
                      $lineNote = trim((string)($line['note'] ?? ''));
                      if ($lineType === 'section') {
                        ?>
                        <tr class="table-light">
                          <td colspan="6" class="fw-bold"><?php echo $h($lineLabel); ?></td>
                        </tr>
                        <?php
                        continue;
                      }
                      $lineActual = $line['resultado'] ?? null;
                      $lineCompare = $line['compare_resultado'] ?? null;
                      $lineVarAbs = $line['variacion_abs'] ?? null;
                      $lineVarPct = $line['variacion_pct'] ?? null;
                      $isStrong = !empty($line['strong']) || in_array($lineType, ['subtotal', 'metric'], true);
                      ?>
                      <tr class="<?php echo $isStrong ? 'table-light' : ''; ?>">
                        <td class="<?php echo $isStrong ? 'fw-bold' : ''; ?>"><?php echo $h($lineLabel); ?></td>
                        <td><?php echo $h($lineNote !== '' ? $lineNote : 'N/A'); ?></td>
                        <td><?php echo $lineActual !== null ? $formatMoney((float)$lineActual) : 'N/A'; ?></td>
                        <td><?php echo $lineCompare !== null ? $formatMoney((float)$lineCompare) : 'N/A'; ?></td>
                        <td><?php echo $lineVarAbs !== null ? $formatMoney((float)$lineVarAbs) : 'N/A'; ?></td>
                        <td><?php echo $lineVarPct !== null ? number_format((float)$lineVarPct, 2, ',', '.') . '%' : 'N/A'; ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
            <div class="row print-signatures">
              <div class="col-6">
                <div class="print-sign-line">
                  <div class="fw-semibold"><?php echo $h((string)($printLegalRepName !== '' ? $printLegalRepName : 'Representante Legal')); ?></div>
                  <div class="small text-muted">Representante Legal</div>
                  <?php if (trim((string)($printLegalRepDoc ?? '')) !== ''): ?>
                    <div class="small text-muted"><?php echo $h((string)$printLegalRepDoc); ?></div>
                  <?php endif; ?>
                </div>
              </div>
              <div class="col-6">
                <div class="print-sign-line">
                  <div class="fw-semibold"><?php echo $h((string)($printAccountantName !== '' ? $printAccountantName : 'Contador Publico')); ?></div>
                  <div class="small text-muted">Contador Publico</div>
                  <?php if (trim((string)($printAccountantDoc ?? '')) !== ''): ?>
                    <div class="small text-muted"><?php echo $h((string)$printAccountantDoc); ?></div>
                  <?php endif; ?>
                  <?php if (trim((string)($printAccountantCard ?? '')) !== ''): ?>
                    <div class="small text-muted">T.P. <?php echo $h((string)$printAccountantCard); ?></div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php else: ?>
        <div class="alert alert-info mb-3 screen-only">
          Politica de comparacion: corte actual acumulado al mes seleccionado (<?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? 'Mes')); ?> <?php echo (int)$selectedYear; ?>)
          vs el mismo mes del anio anterior (<?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? 'Mes')); ?> <?php echo (int)$selectedCompareYear; ?>).
        </div>
        <div class="alert alert-secondary mb-3 screen-only">
          Componentes patrimoniales cargados: <?php echo (int)count($patrimonioRows); ?>.
        </div>
        <?php if ((float)($patrimonioSummary['saldo_inicial'] ?? 0.0) == 0.0 && (float)($patrimonioSummary['saldo_final'] ?? 0.0) == 0.0): ?>
          <div class="alert alert-warning mb-3 screen-only">
            Patrimonio sin movimientos detectados para el corte seleccionado. Se muestran lineas en cero para facilitar validacion.
          </div>
        <?php endif; ?>
        <div class="row g-3 mb-3">
          <div class="col-md-3">
            <div class="card shadow-sm h-100">
              <div class="card-body">
                <div class="text-muted small">Periodo</div>
                <div class="h6 mb-0">
                  Acumulado a <?php echo $h((string)($resultadoCutoffLabel ?? 'Mes')); ?>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="card shadow-sm h-100">
              <div class="card-body">
                <div class="text-muted small">Utilidad operacional (resultado)</div>
                <div class="small mt-1"><?php echo $h($resultadoKpiMainLabel); ?> <?php echo (int)$selectedYear; ?>: <strong><?php echo $resultadoKpiUtilOpMain['actual'] !== null ? $formatMoney($resultadoKpiUtilOpMain['actual']) : 'N/A'; ?></strong></div>
                <div class="small text-muted"><?php echo $h($resultadoKpiMainLabel); ?> <?php echo (int)$selectedCompareYear; ?>: <?php echo $resultadoKpiUtilOpMain['compare'] !== null ? $formatMoney($resultadoKpiUtilOpMain['compare']) : 'N/A'; ?> | Var: <?php echo $resultadoKpiUtilOpMain['var_pct'] !== null ? number_format((float)$resultadoKpiUtilOpMain['var_pct'], 2, ',', '.') . '%' : 'N/A'; ?></div>
                <div class="small mt-1"><?php echo $h($resultadoKpiAuxLabel); ?>: <strong><?php echo $resultadoKpiUtilOpAux['actual'] !== null ? $formatMoney($resultadoKpiUtilOpAux['actual']) : 'N/A'; ?></strong> vs <?php echo $resultadoKpiUtilOpAux['compare'] !== null ? $formatMoney($resultadoKpiUtilOpAux['compare']) : 'N/A'; ?></div>
              </div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="card shadow-sm h-100">
              <div class="card-body">
                <div class="text-muted small">Resultado antes de impuestos</div>
                <div class="small mt-1"><?php echo $h($resultadoKpiMainLabel); ?> <?php echo (int)$selectedYear; ?>: <strong><?php echo $resultadoKpiUtilAntesMain['actual'] !== null ? $formatMoney($resultadoKpiUtilAntesMain['actual']) : 'N/A'; ?></strong></div>
                <div class="small text-muted"><?php echo $h($resultadoKpiMainLabel); ?> <?php echo (int)$selectedCompareYear; ?>: <?php echo $resultadoKpiUtilAntesMain['compare'] !== null ? $formatMoney($resultadoKpiUtilAntesMain['compare']) : 'N/A'; ?> | Var: <?php echo $resultadoKpiUtilAntesMain['var_pct'] !== null ? number_format((float)$resultadoKpiUtilAntesMain['var_pct'], 2, ',', '.') . '%' : 'N/A'; ?></div>
                <div class="small mt-1"><?php echo $h($resultadoKpiAuxLabel); ?>: <strong><?php echo $resultadoKpiUtilAntesAux['actual'] !== null ? $formatMoney($resultadoKpiUtilAntesAux['actual']) : 'N/A'; ?></strong> vs <?php echo $resultadoKpiUtilAntesAux['compare'] !== null ? $formatMoney($resultadoKpiUtilAntesAux['compare']) : 'N/A'; ?></div>
              </div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="card shadow-sm h-100">
              <div class="card-body">
                <div class="text-muted small">Utilidad neta (resultado)</div>
                <div class="small mt-1"><?php echo $h($resultadoKpiMainLabel); ?> <?php echo (int)$selectedYear; ?>: <strong><?php echo $resultadoKpiUtilNetaMain['actual'] !== null ? $formatMoney($resultadoKpiUtilNetaMain['actual']) : 'N/A'; ?></strong></div>
                <div class="small text-muted"><?php echo $h($resultadoKpiMainLabel); ?> <?php echo (int)$selectedCompareYear; ?>: <?php echo $resultadoKpiUtilNetaMain['compare'] !== null ? $formatMoney($resultadoKpiUtilNetaMain['compare']) : 'N/A'; ?> | Var: <?php echo $resultadoKpiUtilNetaMain['var_pct'] !== null ? number_format((float)$resultadoKpiUtilNetaMain['var_pct'], 2, ',', '.') . '%' : 'N/A'; ?></div>
                <div class="small mt-1"><?php echo $h($resultadoKpiAuxLabel); ?>: <strong><?php echo $resultadoKpiUtilNetaAux['actual'] !== null ? $formatMoney($resultadoKpiUtilNetaAux['actual']) : 'N/A'; ?></strong> vs <?php echo $resultadoKpiUtilNetaAux['compare'] !== null ? $formatMoney($resultadoKpiUtilNetaAux['compare']) : 'N/A'; ?></div>
              </div>
            </div>
          </div>
        </div>

        <div class="card shadow-sm mb-3 screen-only">
          <div class="card-body py-2 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="small text-muted">Vista del analisis</div>
            <div class="btn-group btn-group-sm" role="group" aria-label="Vista EPYG">
              <a
                class="btn <?php echo $selectedVisualView === 'ejecutiva' ? 'btn-primary' : 'btn-outline-primary'; ?>"
                href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&periodo_vista=<?php echo $h((string)$selectedPeriodView); ?>&vista=ejecutiva&income_profile=<?php echo $h((string)$selectedIncomeProfile); ?>&modulo=resultado<?php echo $isFinancialAnalysisNav ? '&nav=analisis' : ''; ?>"
              >Ejecutiva</a>
              <a
                class="btn <?php echo $selectedVisualView === 'detallada' ? 'btn-primary' : 'btn-outline-primary'; ?>"
                href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&periodo_vista=<?php echo $h((string)$selectedPeriodView); ?>&vista=detallada&income_profile=<?php echo $h((string)$selectedIncomeProfile); ?>&modulo=resultado<?php echo $isFinancialAnalysisNav ? '&nav=analisis' : ''; ?>"
              >Detallada</a>
            </div>
          </div>
        </div>

        <?php require __DIR__ . '/graficas_resultado.php'; ?>
        <?php require __DIR__ . '/academia_resultado.php'; ?>

        <?php if ($resultadoEjecutivoRows !== []): ?>
          <div class="h6 mb-2 screen-only">Estado de resultados ejecutivo (desagregado para auditoria)</div>
          <details class="mb-3 screen-only">
            <summary class="btn btn-outline-primary btn-sm">Ver/ocultar detalle</summary>
            <div class="card shadow-sm mt-2">
              <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                  <thead>
                    <tr>
                      <th>Linea</th>
                      <th># Nota</th>
                      <th><?php echo $h($resultadoHeadMain); ?> <?php echo (int)$selectedYear; ?></th>
                      <th><?php echo $h($resultadoHeadMain); ?> <?php echo (int)$selectedCompareYear; ?></th>
                      <th><?php echo $h($resultadoHeadMainVarAbs); ?></th>
                      <th><?php echo $h($resultadoHeadMainVarPct); ?></th>
                      <th><?php echo $h($resultadoHeadAux); ?> <?php echo (int)$selectedYear; ?></th>
                      <th><?php echo $h($resultadoHeadAux); ?> <?php echo (int)$selectedCompareYear; ?></th>
                      <th><?php echo $h($resultadoHeadAuxPart); ?> Var abs.</th>
                      <th><?php echo $h($resultadoHeadAuxPart); ?> Var. %</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $execField = $resultadoIsMonthlyView ? 'acum_resultado' : 'quarter_resultado';
                    $getVal = static function (array $map, string $code, string $field): float {
                      $row = (array)($map[$code] ?? []);
                      return (float)($row[$field] ?? 0.0);
                    };
                    $ingOpA = $getVal($resultadoByCode, 'ING_OP', $execField);
                    $ingNoA = $getVal($resultadoByCode, 'ING_NO_OP', $execField);
                    $ingTotA = array_key_exists('ING_TOTAL', $resultadoByCode) ? $getVal($resultadoByCode, 'ING_TOTAL', $execField) : ($ingOpA + $ingNoA);
                    $egrOpA = $getVal($resultadoByCode, 'EGRESOS_OP', $execField);
                    $egrNoA = $getVal($resultadoByCode, 'GASTOS_NO_OP', $execField);
                    $egrTotA = $egrOpA + $egrNoA;
                    $uOpA = $getVal($resultadoByCode, 'UTIL_OP', $execField);

                    $ingOpC = array_key_exists('ING_OP', $resultadoCompareByCode) ? $getVal($resultadoCompareByCode, 'ING_OP', $execField) : null;
                    $ingNoC = array_key_exists('ING_NO_OP', $resultadoCompareByCode) ? $getVal($resultadoCompareByCode, 'ING_NO_OP', $execField) : null;
                    $ingTotC = array_key_exists('ING_TOTAL', $resultadoCompareByCode)
                      ? $getVal($resultadoCompareByCode, 'ING_TOTAL', $execField)
                      : (($ingOpC !== null ? $ingOpC : 0.0) + ($ingNoC !== null ? $ingNoC : 0.0));
                    $egrOpC = array_key_exists('EGRESOS_OP', $resultadoCompareByCode) ? $getVal($resultadoCompareByCode, 'EGRESOS_OP', $execField) : null;
                    $egrNoC = array_key_exists('GASTOS_NO_OP', $resultadoCompareByCode) ? $getVal($resultadoCompareByCode, 'GASTOS_NO_OP', $execField) : null;
                    $egrTotC = ($egrOpC !== null || $egrNoC !== null) ? (($egrOpC !== null ? $egrOpC : 0.0) + ($egrNoC !== null ? $egrNoC : 0.0)) : null;
                    $uOpC = array_key_exists('UTIL_OP', $resultadoCompareByCode) ? $getVal($resultadoCompareByCode, 'UTIL_OP', $execField) : null;

                    $execAuditRows = [
                      ['codigo' => 'ING_OP', 'nombre' => 'Ingresos operacionales (segun perfil)', 'actual' => $ingOpA, 'comparar' => $ingOpC, 'fuerte' => false],
                      ['codigo' => 'ING_NO_OP', 'nombre' => 'Ingresos no operacionales (segun perfil)', 'actual' => $ingNoA, 'comparar' => $ingNoC, 'fuerte' => false],
                      ['codigo' => 'ING_TOTAL', 'nombre' => 'Ingresos totales', 'actual' => $ingTotA, 'comparar' => $ingTotC, 'fuerte' => true],
                      ['codigo' => 'EGRESOS_OP', 'nombre' => 'Egresos operacionales (5/6)', 'actual' => $egrOpA, 'comparar' => $egrOpC, 'fuerte' => false],
                      ['codigo' => 'GASTOS_NO_OP', 'nombre' => 'Egresos no operacionales (segun perfil)', 'actual' => $egrNoA, 'comparar' => $egrNoC, 'fuerte' => false],
                      ['codigo' => 'EGRESOS_TOT', 'nombre' => 'Egresos totales (operacionales + no operacionales)', 'actual' => $egrTotA, 'comparar' => $egrTotC, 'fuerte' => true],
                      ['codigo' => 'UTIL_OP', 'nombre' => 'Utilidad operacional', 'actual' => $uOpA, 'comparar' => $uOpC, 'fuerte' => true],
                    ];
                    ?>
                    <?php foreach ($execAuditRows as $execLine): ?>
                      <?php
                      $execCode = strtoupper(trim((string)($execLine['codigo'] ?? '')));
                      $execNote = $resolveResultadoNoteRef($execCode);
                      $execStrong = !empty($execLine['fuerte']);
                      $execQuarterActual = (float)($execLine['actual'] ?? 0.0);
                      $execQuarterCompare = array_key_exists('comparar', $execLine) && $execLine['comparar'] !== null ? (float)$execLine['comparar'] : null;
                      $execQuarterVarAbs = $execQuarterCompare !== null ? ($execQuarterActual - $execQuarterCompare) : null;
                      $execQuarterVarPct = ($execQuarterVarAbs !== null && abs((float)$execQuarterCompare) > 0.000001)
                        ? (($execQuarterVarAbs / abs((float)$execQuarterCompare)) * 100.0)
                        : null;
                      $execAcumActual = (float)($execLine['actual'] ?? 0.0);
                      $execAcumCompare = $execQuarterCompare;
                      $execAcumVarAbs = $execAcumCompare !== null ? ($execAcumActual - $execAcumCompare) : null;
                      $execAcumVarPct = ($execAcumVarAbs !== null && abs((float)$execAcumCompare) > 0.000001)
                        ? (($execAcumVarAbs / abs((float)$execAcumCompare)) * 100.0)
                        : null;
                      ?>
                      <tr class="<?php echo $execStrong ? 'table-light' : ''; ?>">
                        <td class="fw-semibold"><?php echo $h((string)($execLine['nombre'] ?? '')); ?></td>
                        <td><?php echo $h($execNote !== '' ? $execNote : 'N/A'); ?></td>
                        <td><?php echo number_format($execQuarterActual, 2, ',', '.'); ?></td>
                        <td><?php echo $execQuarterCompare !== null ? number_format($execQuarterCompare, 2, ',', '.') : 'N/A'; ?></td>
                        <td><?php echo $execQuarterVarAbs !== null ? number_format($execQuarterVarAbs, 2, ',', '.') : 'N/A'; ?></td>
                        <td><?php echo $execQuarterVarPct !== null ? number_format($execQuarterVarPct, 2, ',', '.') . '%' : 'N/A'; ?></td>
                        <td><?php echo number_format($execAcumActual, 2, ',', '.'); ?></td>
                        <td><?php echo $execAcumCompare !== null ? number_format($execAcumCompare, 2, ',', '.') : 'N/A'; ?></td>
                        <td><?php echo $execAcumVarAbs !== null ? number_format($execAcumVarAbs, 2, ',', '.') : 'N/A'; ?></td>
                        <td><?php echo $execAcumVarPct !== null ? number_format($execAcumVarPct, 2, ',', '.') . '%' : 'N/A'; ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
            </div>
          </details>
        <?php endif; ?>

        <?php /* Vista ejecutiva: ocultamos bloques descriptivos y debug para mantener foco */ ?>

        <details class="mb-3 screen-only" open>
          <summary class="fw-semibold">Analisis vertical EPYG (participacion sobre ingresos)</summary>
          <div class="card shadow-sm mt-2">
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                  <thead>
                    <tr>
                      <th>Linea</th>
                      <th># Nota</th>
                      <th><?php echo $h($resultadoHeadMain); ?></th>
                      <th><?php echo $h('Participacion del mes (%)'); ?></th>
                      <th><?php echo $h($resultadoHeadAux); ?></th>
                      <th><?php echo $h('Participacion acumulada (%)'); ?></th>
                      <th><?php echo $h('Presupuesto acumulado'); ?></th>
                      <th><?php echo $h('Participacion presupuesto acumulado (%)'); ?></th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($resultadoVerticalRows as $row): ?>
                      <?php
                      $rowCode = trim((string)($row['codigo'] ?? ''));
                      $rowNote = $resolveResultadoNoteRef($rowCode);
                      if (strtoupper($rowCode) === 'EGRESOS_OP' && str_contains(strtolower((string)($row['nombre'] ?? '')), 'no operacionales')) {
                        $rowNote = '#17, #19';
                      }
                      $isCoreRow = in_array($rowCode, ['ING_TOTAL', 'EGRESOS_OP', 'UTIL_OP', 'UTIL_ANTES_IMP', 'UTIL_NETA'], true);
                      $isHundredRow = false;
                      foreach (['quarter_part_res', 'acum_part_res', 'acum_part_pres'] as $partKey) {
                        $partRaw = $row[$partKey] ?? null;
                        if ($partRaw !== null && abs(abs((float)$partRaw) - 100.0) <= 0.15) {
                          $isHundredRow = true;
                          break;
                        }
                      }
                      $rowClass = trim(($isCoreRow ? 'table-light ' : '') . ($isHundredRow ? 'fw-bold' : ''));
                      $nameClass = trim(($isCoreRow ? 'fw-semibold ' : '') . ($isHundredRow ? 'fw-bold' : ''));
                      ?>
                      <tr class="<?php echo $rowClass; ?>">
                        <td class="<?php echo $nameClass; ?>"><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                        <td><?php echo $h($rowNote !== '' ? $rowNote : 'N/A'); ?></td>
                        <td><?php echo $resultadoHasPeriod($rowCode, $resultadoMonthlyRows, 'quarter_resultado') ? number_format((float)($row['quarter_resultado'] ?? 0), 2, ',', '.') : 'Sin informacion'; ?></td>
                        <td><?php echo $resultadoHasPeriod($rowCode, $resultadoMonthlyRows, 'quarter_resultado') && ($row['quarter_part_res'] ?? null) !== null ? number_format((float)$row['quarter_part_res'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                        <td><?php echo $resultadoHasPeriod($rowCode, $resultadoMonthlyRows, 'acum_resultado') ? number_format((float)($row['acum_resultado'] ?? 0), 2, ',', '.') : 'Sin informacion'; ?></td>
                        <td><?php echo $resultadoHasPeriod($rowCode, $resultadoMonthlyRows, 'acum_resultado') && ($row['acum_part_res'] ?? null) !== null ? number_format((float)$row['acum_part_res'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                        <td><?php echo number_format((float)($row['acum_presupuesto'] ?? 0), 2, ',', '.'); ?></td>
                        <td><?php echo ($row['acum_part_pres'] ?? null) !== null ? number_format((float)$row['acum_part_pres'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if ($resultadoVerticalRows === []): ?>
                      <tr><td colspan="8" class="text-muted">No hay datos para analisis vertical del EPYG.</td></tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </details>

        <details class="mb-3 screen-only" open>
          <summary class="fw-semibold">Analisis vertical <?php echo $h($profileLabelDynamic); ?> (estructura)</summary>
          <div class="card shadow-sm mt-2">
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                  <thead>
                    <tr>
                      <th>Cuenta</th>
                      <th>Ene–<?php echo $h($monthLabels[$resultadoCutoffMonth]); ?> <?php echo (int)$selectedCompareYear; ?></th>
                      <th>Ene–<?php echo $h($monthLabels[$resultadoCutoffMonth]); ?> <?php echo (int)$selectedYear; ?></th>
                      <th>Participacion vertical anio anterior</th>
                      <th>Participacion vertical anio actual</th>
                      <th>Variacion pesos</th>
                      <th>Variaciontual</th>
                      <th><?php echo $h($profileReadingLabelDynamic); ?></th>
                      <th>Semaforo</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($resultadoVerticalGerencialRows as $vRow): ?>
                      <?php $vLevel = (string)($vRow['semaforo'] ?? 'amarillo'); ?>
                      <tr>
                        <td class="fw-semibold"><?php echo $h((string)($vRow['cuenta'] ?? '')); ?></td>
                        <td><?php echo ($vRow['prev'] ?? null) === null ? 'Sin informacion' : number_format((float)$vRow['prev'], 2, ',', '.'); ?></td>
                        <td><?php echo ($vRow['actual'] ?? null) === null ? 'Sin informacion' : number_format((float)$vRow['actual'], 2, ',', '.'); ?></td>
                        <td><?php echo ($vRow['vert_prev'] ?? null) !== null ? number_format((float)$vRow['vert_prev'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                        <td><?php echo ($vRow['vert_actual'] ?? null) !== null ? number_format((float)$vRow['vert_actual'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                        <td><?php echo ($vRow['var_abs'] ?? null) === null ? 'Sin informacion' : number_format((float)$vRow['var_abs'], 2, ',', '.'); ?></td>
                        <td><?php echo ($vRow['var_pct'] ?? null) !== null ? number_format((float)$vRow['var_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                        <td><?php echo $h((string)($vRow['lectura'] ?? '')); ?></td>
                        <td><span class="badge text-bg-<?php echo $h($resultadoSemaforoBadge($vLevel)); ?>"><?php echo $h(strtoupper($vLevel)); ?></span></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </details>

        <details class="mb-3 screen-only" open>
          <summary class="fw-semibold">Analisis horizontal <?php echo $h($profileLabelDynamic); ?> (variacion)</summary>
          <div class="card shadow-sm mt-2">
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                  <thead>
                    <tr>
                      <th>Cuenta</th>
                      <th>Ene–<?php echo $h($monthLabels[$resultadoCutoffMonth]); ?> <?php echo (int)$selectedCompareYear; ?></th>
                      <th>Ene–<?php echo $h($monthLabels[$resultadoCutoffMonth]); ?> <?php echo (int)$selectedYear; ?></th>
                      <th>Variacion absoluta $</th>
                      <th>Variacion porcentual %</th>
                      <th>Tendencia</th>
                      <th><?php echo $h($profileReadingLabelDynamic); ?></th>
                      <th>Semaforo</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($resultadoHorizontalGerencialRows as $hRow): ?>
                      <?php $hLevel = (string)($hRow['semaforo'] ?? 'amarillo'); ?>
                      <tr>
                        <td class="fw-semibold"><?php echo $h((string)($hRow['cuenta'] ?? '')); ?></td>
                        <td><?php echo ($hRow['prev'] ?? null) === null ? 'Sin informacion' : number_format((float)$hRow['prev'], 2, ',', '.'); ?></td>
                        <td><?php echo ($hRow['actual'] ?? null) === null ? 'Sin informacion' : number_format((float)$hRow['actual'], 2, ',', '.'); ?></td>
                        <td><?php echo ($hRow['var_abs'] ?? null) === null ? 'Sin informacion' : number_format((float)$hRow['var_abs'], 2, ',', '.'); ?></td>
                        <td><?php echo ($hRow['var_pct'] ?? null) !== null ? number_format((float)$hRow['var_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                        <td><?php echo $h((string)($hRow['tendencia'] ?? '')); ?></td>
                        <td><?php echo $h((string)($hRow['lectura'] ?? '')); ?></td>
                        <td><span class="badge text-bg-<?php echo $h($resultadoSemaforoBadge($hLevel)); ?>"><?php echo $h(strtoupper($hLevel)); ?></span></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </details>

        <?php if ($epygShowDetailed && $resultadoPresentationComparative !== []): ?>
          <details class="mb-3 screen-only">
            <summary class="fw-semibold">Estado de resultados integral (perfil: <?php echo $h($resultadoIncomeProfileLabel); ?>)</summary>
            <div class="card shadow-sm mt-2">
              <div class="card-body">
                <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                  <thead>
                    <tr>
                      <th>Linea</th>
                      <th># Nota</th>
                      <th><?php echo (int)$selectedYear; ?></th>
                      <th><?php echo (int)$selectedCompareYear; ?></th>
                      <th>Variacion abs.</th>
                      <th>Variacion %</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($resultadoPresentationComparative as $line): ?>
                      <?php
                      $lineType = trim((string)($line['type'] ?? 'detail'));
                      $lineLabel = (string)($line['label'] ?? 'Linea');
                      $lineNote = trim((string)($line['note'] ?? ''));
                      if ($lineType === 'section') {
                        ?>
                        <tr class="table-light">
                          <td colspan="6" class="fw-bold"><?php echo $h($lineLabel); ?></td>
                        </tr>
                        <?php
                        continue;
                      }
                      $lineActual = $line['resultado'] ?? null;
                      $lineCompare = $line['compare_resultado'] ?? null;
                      $lineVarAbs = $line['variacion_abs'] ?? null;
                      $lineVarPct = $line['variacion_pct'] ?? null;
                      $isStrong = !empty($line['strong']) || in_array($lineType, ['subtotal', 'metric'], true);
                      ?>
                      <tr class="<?php echo $isStrong ? 'table-light' : ''; ?>">
                        <td class="<?php echo $isStrong ? 'fw-semibold' : ''; ?>"><?php echo $h($lineLabel); ?></td>
                        <td><?php echo $h($lineNote !== '' ? $lineNote : 'N/A'); ?></td>
                        <td><?php echo $lineActual !== null ? $formatMoney((float)$lineActual) : 'N/A'; ?></td>
                        <td><?php echo $lineCompare !== null ? $formatMoney((float)$lineCompare) : 'N/A'; ?></td>
                        <td><?php echo $lineVarAbs !== null ? $formatMoney((float)$lineVarAbs) : 'N/A'; ?></td>
                        <td><?php echo $lineVarPct !== null ? number_format((float)$lineVarPct, 2, ',', '.') . '%' : 'N/A'; ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                  </table>
                </div>
              </div>
            </div>
          </details>
        <?php endif; ?>

        <?php if ($epygShowDetailed): ?>
        <details class="mb-3 screen-only">
          <summary class="fw-semibold">Estado de resultados (corte y seguimiento)</summary>
          <div class="card shadow-sm mt-2">
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                  <thead>
                    <tr>
                      <th>Linea</th>
                      <th># Nota</th>
                      <th><?php echo $h($resultadoIsMonthlyView ? 'Corte Presupuesto' : 'T Presupuesto'); ?></th>
                      <th><?php echo $h($resultadoHeadMain); ?></th>
                      <th><?php echo $h($resultadoIsMonthlyView ? 'Corte Desviacion' : 'T Desviacion'); ?></th>
                      <th><?php echo $h($resultadoHeadMainVarPct); ?></th>
                      <th><?php echo $h('Presupuesto acumulado'); ?></th>
                      <th><?php echo $h($resultadoHeadAux); ?></th>
                      <th><?php echo $h($resultadoIsMonthlyView ? 'Movil Var. %' : 'Acum Var. %'); ?></th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($resultadoRowsDisplay as $row): ?>
                      <?php
                      $rowCode = trim((string)($row['codigo'] ?? ''));
                      $rowNote = $resolveResultadoNoteRef($rowCode);
                      if (strtoupper($rowCode) === 'EGRESOS_OP' && str_contains(strtolower((string)($row['nombre'] ?? '')), 'no operacionales')) {
                        $rowNote = '#17, #19';
                      }
                      ?>
                      <tr>
                        <td class="fw-semibold"><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                        <td><?php echo $h($rowNote !== '' ? $rowNote : 'N/A'); ?></td>
                        <td><?php echo number_format((float)($row['quarter_presupuesto'] ?? 0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($row['quarter_resultado'] ?? 0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($row['quarter_desviacion'] ?? 0), 2, ',', '.'); ?></td>
                        <td><?php echo ($row['quarter_variacion_pct'] ?? null) !== null ? number_format((float)$row['quarter_variacion_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                        <td><?php echo number_format((float)($row['acum_presupuesto'] ?? 0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($row['acum_resultado'] ?? 0), 2, ',', '.'); ?></td>
                        <td><?php echo ($row['acum_variacion_pct'] ?? null) !== null ? number_format((float)$row['acum_variacion_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if ($resultadoRowsDisplay === []): ?>
                      <tr><td colspan="9" class="text-muted">No hay datos de estado de resultados para el periodo seleccionado.</td></tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </details>
        <?php endif; ?>

        <?php if ($epygShowDetailed): ?>
        <details class="mb-3 screen-only">
          <summary class="fw-semibold">Resumen mensual (12 meses)</summary>
          <div class="card shadow-sm mt-2">
            <div class="card-body">
              <div class="alert alert-secondary py-2 small mb-2">
                Vista simplificada por mes: ingresos totales, egresos operacionales y resultado neto.
              </div>
              <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                  <thead>
                    <tr>
                      <th>Mes</th>
                      <th>Ingresos totales (R)</th>
                      <th>Egresos operacionales (R)</th>
                      <th>Resultado neto (R)</th>
                      <th>Resultado neto (P)</th>
                      <th>Desviacion</th>
                      <th>Var. %</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($resultadoMonthlyRows as $row): ?>
                      <tr class="<?php echo !empty($row['in_selected_quarter']) ? 'table-info' : ''; ?>">
                        <td><?php echo $h((string)($row['label'] ?? '')); ?></td>
                        <td><?php echo number_format((float)($row['resultado_ingresos_total'] ?? 0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($row['resultado_egresos_oper'] ?? 0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($row['resultado_total'] ?? 0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($row['presupuesto_total'] ?? 0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($row['desviacion_total'] ?? 0), 2, ',', '.'); ?></td>
                        <td><?php echo ($row['desviacion_pct'] ?? null) !== null ? number_format((float)$row['desviacion_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if ($resultadoMonthlyRows === []): ?>
                      <tr><td colspan="7" class="text-muted">Sin movimientos en el anio seleccionado.</td></tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </details>
        <?php endif; ?>

        <?php if ($epygShowDetailed): ?>
        <div class="card shadow-sm mt-3 screen-only">
          <div class="card-body">
            <h2 class="h6 mb-2">Conclusion automatica del analista</h2>
            <div class="mb-2">
              <span class="badge text-bg-<?php echo $h((string)($resultadoDiagnostic['badge'] ?? 'secondary')); ?>">
                Semaforo: <?php echo $h((string)($resultadoDiagnostic['label'] ?? 'N/A')); ?>
              </span>
            </div>
            <div class="table-responsive mb-2">
              <table class="table table-sm table-bordered mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Control</th>
                    <th>Estado</th>
                    <th>Detalle</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ((array)($resultadoDiagnostic['items'] ?? []) as $diagItem): ?>
                    <?php
                    $diagLevel = strtolower(trim((string)($diagItem['level'] ?? 'verde')));
                    $diagMeta = (array)($semaforoMetaByLevel[$diagLevel] ?? $semaforoMetaByLevel['verde']);
                    ?>
                    <tr class="<?php echo $h((string)($diagMeta['row'] ?? '')); ?>">
                      <td><?php echo $h((string)($diagItem['label'] ?? 'Control')); ?></td>
                      <td class="fw-semibold"><?php echo $h((string)($diagMeta['label'] ?? strtoupper($diagLevel))); ?></td>
                      <td><?php echo $h((string)($diagItem['detail'] ?? '')); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php foreach ((array)($resultadoDiagnostic['paragraphs'] ?? []) as $paragraph): ?>
              <p class="small mb-2"><?php echo $h((string)$paragraph); ?></p>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <?php if ($selectedModule === 'patrimonio'): ?>
      <div data-patrimonio-panel="estado">
      <?php if ($isPrintView): ?>
        <div class="card shadow-sm mb-3 print-report">
          <div class="card-body">
            <div class="print-cover text-center">
              <div class="print-company-name"><?php echo $h((string)($printCompanyName ?? 'EMPRESA')); ?></div>
              <?php if (trim((string)($printCompanyNit ?? '')) !== ''): ?>
                <div class="small">NIT: <?php echo $h((string)$printCompanyNit); ?></div>
              <?php endif; ?>
              <div class="small"><?php echo $h((string)($printCity ?? '')); ?></div>
              <h2 class="print-cover-title mt-3 mb-1">Estado de cambios en el patrimonio</h2>
              <div class="print-cover-subtitle"><?php echo $h($printPeriodNarrative); ?></div>
            </div>
            <div class="table-responsive mb-3">
              <table class="table table-sm table-bordered align-middle mb-0 print-note-table">
                <thead class="table-light">
                  <tr>
                    <th>Componente patrimonial</th>
                    <th>Saldo inicial (Dic <?php echo (int)($selectedYear - 1); ?>)</th>
                    <th>Aumentos</th>
                    <th>Disminuciones</th>
                    <th>Saldo final (<?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? 'Mes')); ?> <?php echo (int)$selectedYear; ?>)</th>
                    <th>Variacion %</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($patrimonioRows as $row): ?>
                    <tr>
                      <td><?php echo $h((string)($row['label'] ?? 'Componente')); ?></td>
                      <td><?php echo $formatMoney((float)($row['saldo_inicial'] ?? 0.0)); ?></td>
                      <td><?php echo $formatMoney((float)($row['aumentos'] ?? 0.0)); ?></td>
                      <td><?php echo $formatMoney((float)($row['disminuciones'] ?? 0.0)); ?></td>
                      <td><?php echo $formatMoney((float)($row['saldo_final'] ?? 0.0)); ?></td>
                      <td><?php echo ($row['variacion_pct'] ?? null) !== null ? number_format((float)$row['variacion_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <tr class="table-light fw-bold">
                    <td>Total patrimonio</td>
                    <td><?php echo $formatPatrimonioMoney($patrimonioSummary['saldo_inicial'] ?? null); ?></td>
                    <td><?php echo $formatPatrimonioMoney($patrimonioSummary['aumentos'] ?? null); ?></td>
                    <td><?php echo $formatPatrimonioMoney($patrimonioSummary['disminuciones'] ?? null); ?></td>
                    <td><?php echo $formatPatrimonioMoney($patrimonioSummary['saldo_final'] ?? null); ?></td>
                    <td><?php echo ($patrimonioSummary['variacion_pct'] ?? null) !== null ? number_format((float)$patrimonioSummary['variacion_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                  </tr>
                </tbody>
              </table>
            </div>
            <?php if ($patrimonioTopInsights !== []): ?>
              <div class="mb-2">
                <div class="fw-semibold">Top list explicativa del periodo</div>
                <ol class="small mb-0 mt-1">
                  <?php foreach ($patrimonioTopInsights as $insight): ?>
                    <li><?php echo $h((string)($insight['message'] ?? 'Movimiento patrimonial relevante.')); ?></li>
                  <?php endforeach; ?>
                </ol>
              </div>
            <?php endif; ?>
            <div class="row print-signatures">
              <div class="col-6">
                <div class="print-sign-line">
                  <div class="fw-semibold"><?php echo $h((string)($printLegalRepName !== '' ? $printLegalRepName : 'Representante Legal')); ?></div>
                  <div class="small text-muted">Representante Legal</div>
                  <?php if (trim((string)($printLegalRepDoc ?? '')) !== ''): ?>
                    <div class="small text-muted"><?php echo $h((string)$printLegalRepDoc); ?></div>
                  <?php endif; ?>
                </div>
              </div>
              <div class="col-6">
                <div class="print-sign-line">
                  <div class="fw-semibold"><?php echo $h((string)($printAccountantName !== '' ? $printAccountantName : 'Contador Publico')); ?></div>
                  <div class="small text-muted">Contador Publico</div>
                  <?php if (trim((string)($printAccountantDoc ?? '')) !== ''): ?>
                    <div class="small text-muted"><?php echo $h((string)$printAccountantDoc); ?></div>
                  <?php endif; ?>
                  <?php if (trim((string)($printAccountantCard ?? '')) !== ''): ?>
                    <div class="small text-muted">T.P. <?php echo $h((string)$printAccountantCard); ?></div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php else: ?>
        <div id="patrimonio-detalle-main" class="screen-only">
        <div class="row g-3 mb-3">
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Saldo inicial (Dic <?php echo (int)($selectedYear - 1); ?>)</div><div class="h6 mb-0"><?php echo $formatPatrimonioMoney($patrimonioSummary['saldo_inicial'] ?? null); ?></div></div></div></div>
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Aumentos netos por componente</div><div class="h6 mb-0 text-success"><?php echo $formatPatrimonioMoney($patrimonioSummary['aumentos'] ?? null); ?></div></div></div></div>
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Disminuciones netas por componente</div><div class="h6 mb-0 text-danger"><?php echo $formatPatrimonioMoney($patrimonioSummary['disminuciones'] ?? null); ?></div></div></div></div>
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Saldo final (<?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? 'Mes')); ?> <?php echo (int)$selectedYear; ?>)</div><div class="h6 mb-0"><?php echo $formatPatrimonioMoney($patrimonioSummary['saldo_final'] ?? null); ?></div></div></div></div>
        </div>
        <details class="mb-3 screen-only" open>
          <summary class="fw-semibold">Graficas clave patrimonio</summary>
          <div class="card shadow-sm mt-2">
            <div class="card-body">
              <div class="accordion" id="patrimonioChartsAccordion">
                <div class="accordion-item mb-2">
                  <h2 class="accordion-header" id="patrimonioChartHeadingCurrent">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#patrimonioChartCurrent" aria-expanded="true" aria-controls="patrimonioChartCurrent">
                      Comparativo actual vs anio anterior
                    </button>
                  </h2>
                  <div id="patrimonioChartCurrent" class="accordion-collapse collapse show" aria-labelledby="patrimonioChartHeadingCurrent" data-bs-parent="#patrimonioChartsAccordion">
                    <div class="accordion-body">
                      <div class="d-flex flex-wrap gap-2 mb-2" id="patrimonio-current-buttons">
                        <?php foreach ($patrimonioChartOptions as $metricKey => $metricLabel): ?>
                          <button type="button" class="btn btn-sm <?php echo $metricKey === 'saldo_final' ? 'btn-primary' : 'btn-outline-primary'; ?>" data-patrimonio-current-key="<?php echo $h($metricKey); ?>">
                            <?php echo $h($metricLabel); ?>
                          </button>
                        <?php endforeach; ?>
                      </div>
                      <select id="patrimonio-current-series" class="form-select form-select-sm mb-2 d-none">
                        <?php foreach ($patrimonioChartOptions as $metricKey => $metricLabel): ?>
                          <option value="<?php echo $h($metricKey); ?>" <?php echo $metricKey === 'saldo_final' ? 'selected' : ''; ?>><?php echo $h($metricLabel); ?></option>
                        <?php endforeach; ?>
                      </select>
                      <div style="position: relative; height: 320px; min-height: 320px; max-height: 320px; overflow: hidden;">
                        <canvas id="patrimonio-current-chart"></canvas>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="accordion-item">
                  <h2 class="accordion-header" id="patrimonioChartHeadingYearly">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#patrimonioChartYearly" aria-expanded="false" aria-controls="patrimonioChartYearly">
                      Historico por anios
                    </button>
                  </h2>
                  <div id="patrimonioChartYearly" class="accordion-collapse collapse" aria-labelledby="patrimonioChartHeadingYearly" data-bs-parent="#patrimonioChartsAccordion">
                    <div class="accordion-body">
                      <div class="d-flex flex-wrap gap-2 mb-2" id="patrimonio-yearly-buttons">
                        <?php foreach ($patrimonioChartOptions as $metricKey => $metricLabel): ?>
                          <button type="button" class="btn btn-sm <?php echo $metricKey === 'saldo_final' ? 'btn-primary' : 'btn-outline-primary'; ?>" data-patrimonio-yearly-key="<?php echo $h($metricKey); ?>">
                            <?php echo $h($metricLabel); ?>
                          </button>
                        <?php endforeach; ?>
                      </div>
                      <select id="patrimonio-yearly-series" class="form-select form-select-sm mb-2 d-none">
                        <?php foreach ($patrimonioChartOptions as $metricKey => $metricLabel): ?>
                          <option value="<?php echo $h($metricKey); ?>" <?php echo $metricKey === 'saldo_final' ? 'selected' : ''; ?>><?php echo $h($metricLabel); ?></option>
                        <?php endforeach; ?>
                      </select>
                      <div style="position: relative; height: 320px; min-height: 320px; max-height: 320px; overflow: hidden;">
                        <canvas id="patrimonio-yearly-chart"></canvas>
                      </div>
                    </div>
                  </div>
                </div>
                <?php if ($patrimonioComponentOptions !== []): ?>
                  <div class="accordion-item mt-2">
                    <h2 class="accordion-header" id="patrimonioChartHeadingComponents">
                      <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#patrimonioChartComponents" aria-expanded="false" aria-controls="patrimonioChartComponents">
                        Variables patrimoniales (mes a mes y corte anual)
                      </button>
                    </h2>
                    <div id="patrimonioChartComponents" class="accordion-collapse collapse" aria-labelledby="patrimonioChartHeadingComponents" data-bs-parent="#patrimonioChartsAccordion">
                      <div class="accordion-body">
                        <div class="row g-2 mb-2">
                          <div class="col-md-6">
                            <label class="form-label small mb-1">Comparativo mes a mes (<?php echo (int)$selectedYear; ?> vs <?php echo (int)$selectedCompareYear; ?>)</label>
                            <select id="patrimonio-component-monthly-series" class="form-select form-select-sm">
                              <?php foreach ($patrimonioComponentOptions as $componentKey => $componentLabel): ?>
                                <option value="<?php echo $h($componentKey); ?>" <?php echo $componentKey === $patrimonioDefaultComponentKey ? 'selected' : ''; ?>><?php echo $h($componentLabel); ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="col-md-6">
                            <label class="form-label small mb-1">Historico: diciembre y corte actual</label>
                            <select id="patrimonio-component-yearly-series" class="form-select form-select-sm">
                              <?php foreach ($patrimonioComponentOptions as $componentKey => $componentLabel): ?>
                                <option value="<?php echo $h($componentKey); ?>" <?php echo $componentKey === $patrimonioDefaultComponentKey ? 'selected' : ''; ?>><?php echo $h($componentLabel); ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                        </div>
                        <div class="row g-3">
                          <div class="col-lg-6">
                            <div style="position: relative; height: 320px; min-height: 320px; max-height: 320px; overflow: hidden;">
                              <canvas id="patrimonio-component-monthly-chart"></canvas>
                            </div>
                          </div>
                          <div class="col-lg-6">
                            <div style="position: relative; height: 320px; min-height: 320px; max-height: 320px; overflow: hidden;">
                              <canvas id="patrimonio-component-yearly-chart"></canvas>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </details>

        <div class="card shadow-sm mb-3 screen-only">
          <div class="card-body">
            <h2 class="h6 mb-2">
              Estado de cambios en el patrimonio
              <span class="text-muted" title="Muestra como pasa el patrimonio desde el saldo inicial al saldo final, separando aumentos y disminuciones."> (i)</span>
            </h2>
            <div class="table-responsive">
              <table class="table table-sm table-striped mb-0">
                <thead>
                  <tr>
                    <th title="Componente patrimonial NIIF que explica el cambio.">Componente</th>
                    <th title="Saldo al cierre del anio comparativo.">Saldo inicial (Dic <?php echo (int)($selectedYear - 1); ?>)</th>
                    <th title="Incrementos del componente en el periodo actual.">Aumentos</th>
                    <th title="Reducciones del componente en el periodo actual.">Disminuciones</th>
                    <th title="Saldo al cierre del anio actual.">Saldo final (<?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? 'Mes')); ?> <?php echo (int)$selectedYear; ?>)</th>
                    <th title="Variacion relativa frente al saldo inicial.">Variacion %</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($patrimonioRows as $row): ?>
                    <tr title="<?php echo $h((string)($row['tooltip'] ?? '')); ?>">
                      <td class="fw-semibold"><?php echo $h((string)($row['label'] ?? 'Componente')); ?></td>
                      <td><?php echo $formatMoney((float)($row['saldo_inicial'] ?? 0.0)); ?></td>
                      <td><?php echo $formatMoney((float)($row['aumentos'] ?? 0.0)); ?></td>
                      <td><?php echo $formatMoney((float)($row['disminuciones'] ?? 0.0)); ?></td>
                      <td><?php echo $formatMoney((float)($row['saldo_final'] ?? 0.0)); ?></td>
                      <td><?php echo ($row['variacion_pct'] ?? null) !== null ? number_format((float)$row['variacion_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($patrimonioRows === []): ?>
                    <tr><td colspan="6" class="text-muted">No hay movimientos de patrimonio para el periodo seleccionado.</td></tr>
                  <?php endif; ?>
                  <tr class="table-light fw-bold">
                    <td>Total patrimonio</td>
                    <td><?php echo $formatPatrimonioMoney($patrimonioSummary['saldo_inicial'] ?? null); ?></td>
                    <td><?php echo $formatPatrimonioMoney($patrimonioSummary['aumentos'] ?? null); ?></td>
                    <td><?php echo $formatPatrimonioMoney($patrimonioSummary['disminuciones'] ?? null); ?></td>
                    <td><?php echo $formatPatrimonioMoney($patrimonioSummary['saldo_final'] ?? null); ?></td>
                    <td><?php echo ($patrimonioSummary['variacion_pct'] ?? null) !== null ? number_format((float)$patrimonioSummary['variacion_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="card shadow-sm screen-only">
          <div class="card-body">
            <h2 class="h6 mb-2">Top list para explicar la situacion</h2>
            <ol class="mb-0">
              <?php foreach ($patrimonioTopInsights as $insight): ?>
                <li>
                  <?php echo $h((string)($insight['message'] ?? 'Movimiento patrimonial relevante.')); ?>
                  <?php if (($insight['variation_pct'] ?? null) !== null): ?>
                    (<?php echo number_format((float)$insight['variation_pct'], 2, ',', '.'); ?>%)
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
              <?php if ($patrimonioTopInsights === []): ?>
                <li>No hay variaciones patrimoniales relevantes para explicar en este corte.</li>
              <?php endif; ?>
            </ol>
          </div>
        </div>

        <div class="card shadow-sm mt-3 screen-only">
          <div class="card-body">
            <h2 class="h6 mb-2">Conclusion automatica del analista</h2>
            <div class="mb-2">
              <span class="badge text-bg-<?php echo $h((string)($patrimonioDiagnostic['badge'] ?? 'secondary')); ?>">
                Semaforo: <?php echo $h((string)($patrimonioDiagnostic['label'] ?? 'N/A')); ?>
              </span>
            </div>
            <div class="table-responsive mb-2">
              <table class="table table-sm table-bordered mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Control</th>
                    <th>Estado</th>
                    <th>Detalle</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ((array)($patrimonioDiagnostic['items'] ?? []) as $diagItem): ?>
                    <?php
                    $diagLevel = strtolower(trim((string)($diagItem['level'] ?? 'verde')));
                    $diagMeta = (array)($semaforoMetaByLevel[$diagLevel] ?? $semaforoMetaByLevel['verde']);
                    ?>
                    <tr class="<?php echo $h((string)($diagMeta['row'] ?? '')); ?>">
                      <td><?php echo $h((string)($diagItem['label'] ?? 'Control')); ?></td>
                      <td class="fw-semibold"><?php echo $h((string)($diagMeta['label'] ?? strtoupper($diagLevel))); ?></td>
                      <td><?php echo $h((string)($diagItem['detail'] ?? '')); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php foreach ((array)($patrimonioDiagnostic['paragraphs'] ?? []) as $paragraph): ?>
              <p class="small mb-2"><?php echo $h((string)$paragraph); ?></p>
            <?php endforeach; ?>
          </div>
        </div>
        </div>
      <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($selectedModule === 'flujo_caja'): ?>
      <?php if (!$isPrintView): ?><details class="mb-3 screen-only" data-flujo-detalle><summary class="fw-semibold border rounded p-3 bg-white">Ver reporte extendido y soportes del cálculo</summary><div class="mt-3"><?php endif; ?>
      <?php if ($isPrintView): ?>
        <?php $isNiifPrintProfile = strtolower(trim((string)$selectedIncomeProfile)) === 'niif'; ?>
        <div class="card shadow-sm mb-3 print-report">
          <div class="card-body">
            <div class="print-cover text-center">
              <div class="print-company-name"><?php echo $h((string)($printCompanyName ?? 'EMPRESA')); ?></div>
              <?php if (trim((string)($printCompanyNit ?? '')) !== ''): ?>
                <div class="small">NIT: <?php echo $h((string)$printCompanyNit); ?></div>
              <?php endif; ?>
              <div class="small"><?php echo $h((string)($printCity ?? '')); ?></div>
              <h2 class="print-cover-title mt-3 mb-1">Estado de Flujo de Caja</h2>
              <div class="print-cover-subtitle">
                Comparativo mensual <?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? 'Mes')); ?> <?php echo (int)$selectedYear; ?>
                vs <?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? 'Mes')); ?> <?php echo (int)$selectedCompareYear; ?>.
                Metodos directo e indirecto con conciliacion a efectivo (clase 11), preparado para analisis bancario.
              </div>
            </div>

            <div class="table-responsive mb-3">
              <table class="table table-sm table-bordered align-middle mb-0 print-note-table">
                <thead class="table-light">
                  <tr>
                    <th>Metodo directo</th>
                    <th>Valor</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($flujoCajaDirectoRows as $row): ?>
                    <tr class="<?php echo !empty($row['strong']) ? 'table-light fw-semibold' : ''; ?>">
                      <td><?php echo $h((string)($row['linea'] ?? '')); ?></td>
                      <td><?php echo $formatMoney((float)($row['valor'] ?? 0.0)); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <div class="table-responsive mb-3">
              <table class="table table-sm table-bordered align-middle mb-0 print-note-table">
                <thead class="table-light">
                  <tr>
                    <th>Metodo indirecto</th>
                    <th>Valor</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($flujoCajaIndirectoRows as $row): ?>
                    <tr class="<?php echo !empty($row['strong']) ? 'table-light fw-semibold' : ''; ?>">
                      <td><?php echo $h((string)($row['linea'] ?? '')); ?></td>
                      <td><?php echo $formatMoney((float)($row['valor'] ?? 0.0)); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <div class="small text-muted mb-2">
              Efectivo inicial: <?php echo $formatMoney((float)($flujoCajaSummary['efectivo_inicial'] ?? 0.0)); ?> |
              Efectivo final: <?php echo $formatMoney((float)($flujoCajaSummary['efectivo_final'] ?? 0.0)); ?> |
              Variacion real: <?php echo $formatMoney((float)($flujoCajaSummary['variacion_efectivo'] ?? 0.0)); ?>.
            </div>

            <?php if ($flujoCajaSources !== []): ?>
              <div class="small mb-1"><strong>Fuentes de datos:</strong></div>
              <ol class="small mb-0">
                <?php foreach ($flujoCajaSources as $source): ?>
                  <li><?php echo $h((string)($source['fuente'] ?? 'Fuente')); ?>: <?php echo $h((string)($source['detalle'] ?? '')); ?></li>
                <?php endforeach; ?>
              </ol>
            <?php endif; ?>

            <div class="row print-signatures">
              <div class="col-6">
                <div class="print-sign-line">
                  <div class="fw-semibold"><?php echo $h((string)($printLegalRepName !== '' ? $printLegalRepName : 'Representante Legal')); ?></div>
                  <div class="small text-muted">Representante Legal</div>
                  <?php if (trim((string)($printLegalRepDoc ?? '')) !== ''): ?>
                    <div class="small text-muted"><?php echo $h((string)$printLegalRepDoc); ?></div>
                  <?php endif; ?>
                </div>
              </div>
              <div class="col-6">
                <div class="print-sign-line">
                  <div class="fw-semibold"><?php echo $h((string)($printAccountantName !== '' ? $printAccountantName : 'Contador Publico')); ?></div>
                  <div class="small text-muted">Contador Publico</div>
                  <?php if (trim((string)($printAccountantDoc ?? '')) !== ''): ?>
                    <div class="small text-muted"><?php echo $h((string)$printAccountantDoc); ?></div>
                  <?php endif; ?>
                  <?php if (trim((string)($printAccountantCard ?? '')) !== ''): ?>
                    <div class="small text-muted">T.P. <?php echo $h((string)$printAccountantCard); ?></div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php else: ?>
        <?php $isGerencialFlowProfile = strtolower(trim((string)$selectedIncomeProfile)) === 'gerencial'; ?>
        <div class="alert alert-info py-2 small mb-3 screen-only">
          <?php if ($isGerencialFlowProfile): ?>
            Perfil <strong>Gerencial</strong>: se muestran <strong>metodo directo e indirecto</strong>, con conciliacion y lectura ejecutiva.
          <?php else: ?>
            Perfil <strong>NIIF</strong>: se muestra <strong>solo metodo indirecto</strong> para reporte.
          <?php endif; ?>
        </div>
        <?php if (empty($flujoCajaSummary['periodo_comparar_cash11_has_base'])): ?>
          <div class="alert alert-warning py-2 small mb-3 screen-only">
            Base comparar sin saldo de efectivo clase 11 en <?php echo $h((string)($flujoCajaSummary['periodo_comparar_label'] ?? 'periodo comparar')); ?>.
            Esto afecta Enero en modo encadenado (Ene vs Dic previo). Revisa/carga el balance mensual de ese mes.
          </div>
        <?php endif; ?>
        <div class="row g-3 mb-3">
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Efectivo inicial (<?php echo (int)$selectedCompareYear; ?>) <?php echo $helpIcon((string)($flowCardHelp['efectivo_inicial'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)($flujoCajaSummary['efectivo_inicial'] ?? 0.0)); ?></div></div></div></div>
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Efectivo final (<?php echo (int)$selectedYear; ?>) <?php echo $helpIcon((string)($flowCardHelp['efectivo_final'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)($flujoCajaSummary['efectivo_final'] ?? 0.0)); ?></div></div></div></div>
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Variacion real efectivo <?php echo $helpIcon((string)($flowCardHelp['variacion_real_efectivo'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)($flujoCajaSummary['variacion_efectivo'] ?? 0.0)); ?></div></div></div></div>
          <?php
          $estadoConciliacion = strtoupper(trim((string)($flujoCajaSummary['estado_conciliacion'] ?? 'REVISAR')));
          $estadoConciliacionClass = 'text-danger';
          if ($estadoConciliacion === 'CUADRADO') {
            $estadoConciliacionClass = 'text-success';
          } elseif ($estadoConciliacion === 'PARCIAL') {
            $estadoConciliacionClass = 'text-warning';
          }
          ?>
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Estado conciliacion <?php echo $helpIcon((string)($flowCardHelp['estado_conciliacion'] ?? '')); ?></div><div class="h6 mb-0 <?php echo $estadoConciliacionClass; ?>"><?php echo $h($estadoConciliacion); ?></div></div></div></div>
        </div>

        <div class="row g-3 mb-3">
          <?php if ($isGerencialFlowProfile): ?>
            <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Flujo operacion (directo) <?php echo $helpIcon((string)($flowCardHelp['flujo_operacion_directo'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)($flujoCajaSummary['flujo_operacion_directo'] ?? 0.0)); ?></div></div></div></div>
            <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Flujo operacion (indirecto) <?php echo $helpIcon((string)($flowCardHelp['flujo_operacion_indirecto'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)($flujoCajaSummary['flujo_operacion_indirecto'] ?? 0.0)); ?></div></div></div></div>
          <?php else: ?>
            <div class="col-md-6"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Flujo operacion (indirecto) <?php echo $helpIcon((string)($flowCardHelp['flujo_operacion_indirecto'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)($flujoCajaSummary['flujo_operacion_indirecto'] ?? 0.0)); ?></div></div></div></div>
          <?php endif; ?>
          <div class="<?php echo $isGerencialFlowProfile ? 'col-md-3' : 'col-md-3'; ?>"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Flujo inversion <?php echo $helpIcon((string)($flowCardHelp['flujo_inversion'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)($flujoCajaSummary['flujo_inversion'] ?? 0.0)); ?></div></div></div></div>
          <div class="<?php echo $isGerencialFlowProfile ? 'col-md-3' : 'col-md-3'; ?>"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Flujo financiacion <?php echo $helpIcon((string)($flowCardHelp['flujo_financiacion'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)($flujoCajaSummary['flujo_financiacion'] ?? 0.0)); ?></div></div></div></div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Utilidad neta usada (resultado) <?php echo $helpIcon((string)($flowCardHelp['utilidad_neta_usada'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)($flujoCajaSummary['utilidad_neta_usada'] ?? 0.0)); ?></div></div></div></div>
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Impuesto usado (resultado) <?php echo $helpIcon((string)($flowCardHelp['impuesto_usado'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)($flujoCajaSummary['impuesto_usado'] ?? 0.0)); ?></div></div></div></div>
          <?php if ($isGerencialFlowProfile): ?>
            <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Dif. conciliacion metodo directo <?php echo $helpIcon((string)($flowCardHelp['conciliacion_directa'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)($flujoCajaSummary['conciliacion_directa'] ?? 0.0)); ?></div></div></div></div>
            <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Dif. conciliacion metodo indirecto <?php echo $helpIcon((string)($flowCardHelp['conciliacion_indirecta'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)($flujoCajaSummary['conciliacion_indirecta'] ?? 0.0)); ?></div></div></div></div>
          <?php else: ?>
            <div class="col-md-6"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Dif. conciliacion metodo indirecto <?php echo $helpIcon((string)($flowCardHelp['conciliacion_indirecta'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)($flujoCajaSummary['conciliacion_indirecta'] ?? 0.0)); ?></div></div></div></div>
          <?php endif; ?>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Brecha metodo operativo (D - I) <?php echo $helpIcon((string)($flowCardHelp['brecha_metodo_operativo'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)$flujoGapMetodoOperativoDiag); ?></div></div></div></div>
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Cobertura inversion (Op+Fin / Inv) <?php echo $helpIcon((string)($flowCardHelp['cobertura_inversion'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $flujoCoberturaInvPctDiag !== null ? number_format((float)$flujoCoberturaInvPctDiag, 2, ',', '.') . '%' : 'N/A'; ?></div></div></div></div>
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Caja libre post inversion <?php echo $helpIcon((string)($flowCardHelp['caja_libre_post_inversion'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)$flujoCajaLibrePostInvDiag); ?></div></div></div></div>
          <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Necesidad estimada de financiacion <?php echo $helpIcon((string)($flowCardHelp['necesidad_financiamiento'] ?? '')); ?></div><div class="h6 mb-0"><?php echo $formatMoney((float)$flujoNecesidadFinDiag); ?></div></div></div></div>
        </div>

        <?php
        $flujoCapacidadSoloClass = $flujoPuedeInvertirSoloFlujoDiag ? 'text-success' : 'text-danger';
        $flujoCapacidadConFinClass = $flujoPuedeInvertirConFinDiag ? 'text-success' : 'text-danger';
        $flujoDeudaAdicionalClass = $flujoRequiereDeudaAdicionalDiag ? 'text-danger' : 'text-success';

        $flujoCapacidadSoloSemaforo = $flujoPuedeInvertirSoloFlujoDiag ? 'VERDE' : 'ROJO';
        $flujoCapacidadSoloBadgeClass = $flujoPuedeInvertirSoloFlujoDiag ? 'bg-success text-white' : 'bg-danger text-white';
        $flujoCapacidadSoloPanelClass = $flujoPuedeInvertirSoloFlujoDiag ? 'border-success border-2' : 'border-danger border-2';

        $flujoCapacidadConFinSemaforo = $flujoPuedeInvertirConFinDiag ? 'VERDE' : 'ROJO';
        $flujoCapacidadConFinBadgeClass = $flujoPuedeInvertirConFinDiag ? 'bg-success text-white' : 'bg-danger text-white';
        $flujoCapacidadConFinPanelClass = $flujoPuedeInvertirConFinDiag ? 'border-success border-2' : 'border-danger border-2';

        $flujoDeudaSemaforo = 'ROJO';
        $flujoDeudaBadgeClass = 'bg-danger text-white';
        $flujoDeudaPanelClass = 'border-danger border-2';
        if (!$flujoRequiereDeudaAdicionalDiag) {
          $flujoDeudaSemaforo = 'VERDE';
          $flujoDeudaBadgeClass = 'bg-success text-white';
          $flujoDeudaPanelClass = 'border-success border-2';
        } elseif ($flujoDeudaAdicionalMinDiag <= max(1.0, abs($flujoOpIndirectoDiag) * 0.15)) {
          $flujoDeudaSemaforo = 'AMARILLO';
          $flujoDeudaBadgeClass = 'bg-warning text-dark';
          $flujoDeudaPanelClass = 'border-warning border-2';
        }

        $flujoDecisionCompromiso = 'NO TODAVIA';
        $flujoDecisionBadgeClass = 'bg-danger text-white';
        $flujoDecisionDetalle = 'El estado de conciliacion esta en ' . ($flujoEstadoDiag !== '' ? $flujoEstadoDiag : 'REVISAR') . '. Primero depura conciliacion para decidir compromiso de recursos.';
        if ($flujoEstadoDiag === 'CUADRADO' && $flujoPuedeInvertirSoloFlujoDiag) {
          $flujoDecisionCompromiso = 'SI (con flujo propio)';
          $flujoDecisionBadgeClass = 'bg-success text-white';
          $flujoDecisionDetalle = 'La operacion cubre la inversion sin deuda adicional.';
        } elseif ($flujoEstadoDiag === 'CUADRADO' && $flujoPuedeInvertirConFinDiag) {
          $flujoDecisionCompromiso = 'SI (con financiacion actual)';
          $flujoDecisionBadgeClass = 'bg-warning text-dark';
          $flujoDecisionDetalle = 'Con operacion + financiacion actual se cubre la inversion. Vigilar servicio de deuda.';
        } elseif ($flujoEstadoDiag === 'CUADRADO' && $flujoRequiereDeudaAdicionalDiag) {
          $flujoDecisionCompromiso = 'NO (falta financiacion adicional)';
          $flujoDecisionBadgeClass = 'bg-danger text-white';
          $flujoDecisionDetalle = 'Se requiere deuda adicional para cerrar la inversion.';
        }
        $flujoMontoMaxSinDeudaNueva = max(0.0, min($flujoCapacidadConFinDiag, $flujoInversionRequeridaDiag));
        $flujoRecomendacionEjecutiva = 'Recomendacion ejecutiva: no comprometer recursos todavia. Primero cerrar conciliacion del flujo para el periodo.';
        if ($flujoEstadoDiag === 'CUADRADO' && $flujoPuedeInvertirSoloFlujoDiag) {
          $flujoRecomendacionEjecutiva = 'Recomendacion ejecutiva: SI comprometer recursos del proyecto. Monto sugerido sin deuda nueva: '
            . $formatMoney((float)$flujoMontoMaxSinDeudaNueva) . '.';
        } elseif ($flujoEstadoDiag === 'CUADRADO' && $flujoPuedeInvertirConFinDiag) {
          $flujoRecomendacionEjecutiva = 'Recomendacion ejecutiva: SI comprometer recursos con estructura mixta (operacion + financiacion actual). '
            . 'Mantener vigilancia del servicio de deuda y cronograma de pagos.';
        } elseif ($flujoEstadoDiag === 'CUADRADO' && $flujoRequiereDeudaAdicionalDiag) {
          $flujoRecomendacionEjecutiva = 'Recomendacion ejecutiva: NO comprometer el total de la inversion aun. '
            . 'Deuda adicional minima estimada: ' . $formatMoney((float)$flujoDeudaAdicionalMinDiag) . '.';
        }
        ?>
        <div class="card shadow-sm mb-3 screen-only">
          <div class="card-body">
            <h2 class="h6 mb-3">Modulo academico: como decidir inversion y deuda con flujo de caja</h2>
            <div class="accordion" id="flujoAcademiaAccordion">
              <div class="accordion-item">
                <h2 class="accordion-header" id="flujoAcademiaHeading1">
                  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flujoAcademiaCollapse1" aria-expanded="false" aria-controls="flujoAcademiaCollapse1">
                    1) Para que sirve cada metodo y cuando usarlo
                  </button>
                </h2>
                <div id="flujoAcademiaCollapse1" class="accordion-collapse collapse" aria-labelledby="flujoAcademiaHeading1" data-bs-parent="#flujoAcademiaAccordion">
                  <div class="accordion-body small">
                    <div class="mb-2"><strong>Metodo directo:</strong> muestra cobros y pagos reales. Usalo para caja diaria/mes a mes y tension de tesoreria.</div>
                    <div class="mb-2"><strong>Metodo indirecto:</strong> parte de utilidad y la transforma en caja. Usalo para explicar por que utilidad contable no siempre significa efectivo disponible.</div>
                    <div class="mb-0"><strong>Regla practica:</strong> para decidir inversion, usa ambos. Si la conciliacion esta en REVISAR, la decision es preliminar.</div>
                  </div>
                </div>
              </div>

              <div class="accordion-item">
                <h2 class="accordion-header" id="flujoAcademiaHeading2">
                  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flujoAcademiaCollapse2" aria-expanded="false" aria-controls="flujoAcademiaCollapse2">
                    2) Resultado del periodo <?php echo (int)$selectedYear; ?> - mes <?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? ('Mes ' . (int)$selectedMonth))); ?> (formulas)
                  </button>
                </h2>
                <div id="flujoAcademiaCollapse2" class="accordion-collapse collapse" aria-labelledby="flujoAcademiaHeading2" data-bs-parent="#flujoAcademiaAccordion">
                  <div class="accordion-body small">
                    <div class="row g-3">
                      <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                          <div class="fw-semibold metodo directo</div>
                          <div class="mb-1">Flujo operacion = Cobros - Pagos operativos - Impuesto.</div>
                          <div class="mb-1">Valor operacion directa: <strong><?php echo $formatMoney((float)$flujoOpDirectoDiag); ?></strong></div>
                          <div class="mb-1">Flujo neto directo = Operacion + Inversion + Financiacion.</div>
                          <div class="mb-1">Valor neto directo: <strong><?php echo $formatMoney((float)$flujoNetoPeriodoDirectoDiag); ?></strong></div>
                          <div>Diferencia vs variacion real de efectivo: <strong><?php echo $formatMoney((float)$flujoConcDirectaDiag); ?></strong></div>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                          <div class="fw-semibold metodo indirecto</div>
                          <div class="mb-1">Flujo operacion = Utilidad neta + Depreciacion - Var CxC - Var Inventarios + Var CxP.</div>
                          <div class="mb-1">Valor operacion indirecta: <strong><?php echo $formatMoney((float)$flujoOpIndirectoDiag); ?></strong></div>
                          <div class="mb-1">Flujo neto indirecto = Operacion + Inversion + Financiacion.</div>
                          <div class="mb-1">Valor neto indirecto: <strong><?php echo $formatMoney((float)$flujoNetoPeriodoIndirectoDiag); ?></strong></div>
                          <div>Diferencia vs variacion real de efectivo: <strong><?php echo $formatMoney((float)$flujoConcIndirectaDiag); ?></strong></div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="accordion-item">
                <h2 class="accordion-header" id="flujoAcademiaHeading3">
                  <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#flujoAcademiaCollapse3" aria-expanded="true" aria-controls="flujoAcademiaCollapse3">
                    3) Decision de compromiso de recursos (SI/NO)
                  </button>
                </h2>
                <div id="flujoAcademiaCollapse3" class="accordion-collapse collapse show" aria-labelledby="flujoAcademiaHeading3" data-bs-parent="#flujoAcademiaAccordion">
                  <div class="accordion-body">
                    <div class="d-flex align-items-center gap-2 mb-3">
                      <span class="badge rounded-pill <?php echo $flujoDecisionBadgeClass; ?>">Decision: <?php echo $h($flujoDecisionCompromiso); ?></span>
                      <span class="small text-muted"><?php echo $h($flujoDecisionDetalle); ?></span>
                    </div>
                    <div class="alert alert-primary py-2 small mb-3">
                      <strong>Recomendacion ejecutiva:</strong> <?php echo $h((string)$flujoRecomendacionEjecutiva); ?>
                    </div>
                    <div class="row g-3">
                      <div class="col-md-4">
                        <div class="border rounded p-3 h-100 <?php echo $flujoCapacidadSoloPanelClass; ?>">
                          <div class="mb-2"><span class="badge rounded-pill <?php echo $flujoCapacidadSoloBadgeClass; ?>">Semaforo <?php echo $flujoCapacidadSoloSemaforo; ?></span></div>
                          <div class="small text-muted mb-1">Puede invertir solo con flujo propio?</div>
                          <div class="h5 mb-2 <?php echo $flujoCapacidadSoloClass; ?>"><?php echo $flujoPuedeInvertirSoloFlujoDiag ? 'SI' : 'NO'; ?></div>
                          <div class="small mb-1">Capacidad por flujo propio: <strong><?php echo $formatMoney((float)$flujoCapacidadSoloFlujoDiag); ?></strong></div>
                          <div class="small">Brecha sin deuda: <strong><?php echo $formatMoney((float)max(0.0, $flujoInversionRequeridaDiag - $flujoCapacidadSoloFlujoDiag)); ?></strong></div>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="border rounded p-3 h-100 <?php echo $flujoCapacidadConFinPanelClass; ?>">
                          <div class="mb-2"><span class="badge rounded-pill <?php echo $flujoCapacidadConFinBadgeClass; ?>">Semaforo <?php echo $flujoCapacidadConFinSemaforo; ?></span></div>
                          <div class="small text-muted mb-1">Cubre inversion con operacion + financiacion actual?</div>
                          <div class="h5 mb-2 <?php echo $flujoCapacidadConFinClass; ?>"><?php echo $flujoPuedeInvertirConFinDiag ? 'SI' : 'NO'; ?></div>
                          <div class="small mb-1">Operacion + financiacion: <strong><?php echo $formatMoney((float)$flujoOperacionMasFinDiag); ?></strong></div>
                          <div class="small">Monto maximo a comprometer sin deuda nueva: <strong><?php echo $formatMoney((float)$flujoMontoMaxSinDeudaNueva); ?></strong></div>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="border rounded p-3 h-100 <?php echo $flujoDeudaPanelClass; ?>">
                          <div class="mb-2"><span class="badge rounded-pill <?php echo $flujoDeudaBadgeClass; ?>">Semaforo <?php echo $flujoDeudaSemaforo; ?></span></div>
                          <div class="small text-muted mb-1">Necesita nueva deuda adicional?</div>
                          <div class="h5 mb-2 <?php echo $flujoDeudaAdicionalClass; ?>"><?php echo $flujoRequiereDeudaAdicionalDiag ? 'SI' : 'NO'; ?></div>
                          <div class="small mb-1">Deuda adicional estimada: <strong><?php echo $formatMoney((float)$flujoDeudaAdicionalMinDiag); ?></strong></div>
                          <div class="small">Caja libre post inversion: <strong><?php echo $formatMoney((float)$flujoCajaLibrePostInvDiag); ?></strong></div>
                        </div>
                      </div>
                    </div>
                    <div class="alert alert-info py-2 small mt-3 mb-0">
                      Recordatorio clave: <strong>utilidad neta</strong> no es igual a <strong>caja disponible</strong>. Utilidad = devengo contable; caja = recaudo/pagos + inversion + financiacion.
                    </div>
                  </div>
                </div>
              </div>

              <div class="accordion-item">
                <h2 class="accordion-header" id="flujoAcademiaHeading4">
                  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flujoAcademiaCollapse4" aria-expanded="false" aria-controls="flujoAcademiaCollapse4">
                    4) Que significa REVISAR y que hago si no puedo modificar datos
                  </button>
                </h2>
                <div id="flujoAcademiaCollapse4" class="accordion-collapse collapse" aria-labelledby="flujoAcademiaHeading4" data-bs-parent="#flujoAcademiaAccordion">
                  <div class="accordion-body small">
                    <div class="mb-2">
                      <strong>Parametro de medicion:</strong>
                      conciliacionPct = maxConciliacion / ABS(variacion_real_efectivo) * 100
                    </div>
                    <div class="mb-2">
                      <strong>Regla del sistema:</strong>
                      CUADRADO si diferencia <= 0,01; PARCIAL si <= 10%; REVISAR si > 10%.
                    </div>
                    <div class="mb-2">
                      <strong>Tu valor actual:</strong>
                      Estado = <span class="fw-semibold"><?php echo $h((string)$flujoEstadoDiag); ?></span> |
                      Diferencia maxima = <span class="fw-semibold"><?php echo number_format((float)$flujoConcMaxPctDiag, 2, ',', '.'); ?>%</span>
                    </div>
                    <div class="alert alert-light border py-2 mb-2">
                      <div class="fw-semibold mb-1">Acciones directas (sin tocar montos)</div>
                      <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-outline-primary btn-sm" href="<?php echo $h($url('finanzas/cuentas/catalogo')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>">Catalogo de cuentas</a>
                        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/subidas/otros-indicadores-mensual')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>">Subir otros indicadores mensual</a>
                        <a class="btn btn-outline-secondary btn-sm" href="#flujo-auditoria">Trazabilidad de auditoria</a>
                      </div>
                    </div>
                    <div class="fw-semibold mb-1">Que hacer</div>
                    <ol class="mb-2">
                      <li><strong>No modifiques valores contables base</strong> (si vienen del sistema contable oficial).</li>
                      <li><strong>Si puedes ajustar clasificacion/mapeo</strong> (esto no cambia montos, solo donde se leen en el flujo).</li>
                      <li>Reglas de uso:
                        <ul class="mb-0 mt-1">
                          <li><strong>CUADRADO</strong>: si sirve para decision final de inversion/deuda.</li>
                          <li><strong>PARCIAL</strong>: sirve con cautela.</li>
                          <li><strong>REVISAR</strong>: usalo solo para diagnostico, no para decision final.</li>
                        </ul>
                      </li>
                    </ol>

                    <div class="fw-semibold mb-1">Donde si puedes ajustar sin tocar cifras</div>
                    <ol class="mb-2">
                      <li class="mb-2">
                        <div><strong>Catalogo de cuentas</strong></div>
                        <div class="small text-muted mb-1">Corrige <code>cuenta_mayor</code> o tipo (<code>balance/ingresos/gastos</code>) cuando este mal clasificada.</div>
                        <a class="btn btn-outline-primary btn-sm" href="<?php echo $h($url('finanzas/cuentas/catalogo')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>">Abrir catalogo de cuentas</a>
                      </li>
                      <li class="mb-2">
                        <div><strong>Subida de otros indicadores mensual (si el valor esta mal en origen)</strong></div>
                        <div class="small text-muted mb-1">Usa una sola ruta de carga para evitar duplicidad de fuentes.</div>
                        <div class="d-flex flex-wrap gap-2">
                          <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/subidas/otros-indicadores-mensual')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>">Subir otros indicadores mensual</a>
                        </div>
                      </li>
                      <li>
                        <div><strong>Trazabilidad de auditoria (ya en este modulo)</strong></div>
                        <div class="small text-muted mb-1">Marca observacion y deja evidencia de por que esta en <?php echo $h((string)$flujoEstadoDiag); ?>.</div>
                        <a class="btn btn-outline-secondary btn-sm" href="#flujo-auditoria">Ir a trazabilidad de auditoria</a>
                      </li>
                    </ol>

                    <div class="fw-semibold mb-1">Ejemplo practico con este corte</div>
                    <div class="alert alert-light border py-2 mb-2">
                      Estado actual: <strong><?php echo $h((string)$flujoEstadoDiag); ?></strong>.
                      Caja libre post inversion: <strong><?php echo $formatMoney((float)$flujoCajaLibrePostInvDiag); ?></strong>.
                      Deuda adicional estimada: <strong><?php echo $formatMoney((float)$flujoDeudaAdicionalMinDiag); ?></strong>.
                      <hr class="my-2">
                      <div><strong>Lectura paso a paso:</strong></div>
                      <ol class="mb-0">
                        <li>Si el estado esta en <strong>REVISAR</strong>, la decision es preliminar.</li>
                        <li>Si caja libre post inversion es negativa, ese faltante es la necesidad de deuda adicional.</li>
                        <li>Si luego de depurar pasa a <strong>CUADRADO</strong>, ya se puede usar para decision final.</li>
                      </ol>
                    </div>
                    <div class="small text-muted">
                      Conclusion operativa: si esta en <strong>REVISAR</strong>, presenta como <strong>PRELIMINAR</strong> y no comprometas deuda/inversion final hasta pasar a <strong>CUADRADO</strong>.
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="alert alert-secondary py-2 small mb-3">
          <?php echo $h((string)($flujoCajaSummary['estado_conciliacion_detalle'] ?? '')); ?>
          Diferencia maxima: <?php echo number_format((float)($flujoCajaSummary['conciliacion_max_pct'] ?? 0.0), 2, ',', '.'); ?>% de la variacion real de efectivo.
          Directo: <?php echo number_format((float)$flujoConcDirectaPctDiag, 2, ',', '.'); ?>% |
          Indirecto: <?php echo number_format((float)$flujoConcIndirectaPctDiag, 2, ',', '.'); ?>%.
          Estados posibles: <strong>CUADRADO</strong>, <strong>PARCIAL</strong> o <strong>REVISAR</strong>.
        </div>

        <div class="card shadow-sm mb-3 screen-only" id="flujo-auditoria">
          <div class="card-body">
            <h2 class="h6 mb-2">Diagnostico rapido (1 minuto)</h2>
            <div class="small mb-2">
              <strong>Confiabilidad del flujo:</strong> <?php echo $h((string)$flujoConfiabilidadLabelDiag); ?>.
              <?php echo $h((string)$flujoConfiabilidadTextDiag); ?>
            </div>
            <div class="small mb-2">
              <strong>Cuenta a revisar primero:</strong> <?php echo $h((string)$flujoTopDriverTextDiag); ?>
            </div>
            <div class="small mb-2">
              <strong>Accion inmediata:</strong> <?php echo $h((string)$flujoAccionRapidaDiag); ?>
            </div>
            <a class="btn btn-outline-primary btn-sm" href="#flujo-checklist">Ver checklist de revision</a>
          </div>
        </div>
        <?php endif; ?>

        <?php if (strtolower(trim((string)$selectedIncomeProfile)) === 'gerencial'): ?>
          <div class="card shadow-sm mb-3 screen-only">
            <div class="card-body">
              <h2 class="h6 mb-2">Que cuadrar hoy (Gerencial) con argumentos</h2>
              <div class="small text-muted mb-2">
                Este bloque no cambia cuentas del ESF. Te dice donde enfocar gestion para cerrar la brecha de conciliacion del flujo.
              </div>
              <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Prioridad</th>
                      <th>Rubro</th>
                      <th>Variacion</th>
                      <th>Impacto en caja</th>
                      <th>Responsable sugerido</th>
                      <th>Fecha objetivo</th>
                      <th>Argumento</th>
                      <th>Accion recomendada</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php $driverPriority = 1; ?>
                    <?php foreach ($flujoDriversTop3Diag as $driverRow): ?>
                      <?php
                      $driverImpact = (float)($driverRow['impacto_caja'] ?? 0.0);
                      $driverImpactLabel = $driverImpact < 0.0 ? 'Consume caja' : 'Aporta caja';
                      $driverDaysBase = max(7, (int)($driverRow['dias_objetivo'] ?? 30));
                      $driverDays = $driverDaysBase + max(0, $driverPriority - 1) * 15;
                      $driverFechaObjetivo = date('Y-m-d', strtotime('+' . $driverDays . ' days'));
                      ?>
                      <tr>
                        <td class="fw-semibold"><?php echo (int)$driverPriority; ?></td>
                        <td><?php echo $h((string)($driverRow['cuenta'] ?? 'Rubro')); ?></td>
                        <td><?php echo $formatMoney((float)($driverRow['variacion'] ?? 0.0)); ?></td>
                        <td>
                          <span class="badge text-bg-<?php echo $driverImpact < 0.0 ? 'danger' : 'success'; ?>">
                            <?php echo $h($driverImpactLabel); ?>
                          </span>
                          <div class="small"><?php echo $formatMoney(abs($driverImpact)); ?></div>
                        </td>
                        <td><?php echo $h((string)($driverRow['responsable'] ?? 'Direccion Financiera')); ?></td>
                        <td><?php echo $h((string)$driverFechaObjetivo); ?></td>
                        <td><?php echo $h((string)($driverRow['argumento'] ?? '')); ?></td>
                        <td><?php echo $h((string)($driverRow['accion'] ?? '')); ?></td>
                      </tr>
                      <?php $driverPriority++; ?>
                    <?php endforeach; ?>
                    <?php if ($flujoDriversTop3Diag === []): ?>
                      <tr><td colspan="8" class="text-muted">Sin drivers materiales en este corte.</td></tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($estadoConciliacion !== 'CUADRADO'): ?>
          <div class="alert alert-light border py-2 small mb-3" id="flujo-checklist">
            <div class="fw-semibold mb-1">Que hacer ahora (pasos practicos)</div>
            <ol class="mb-0">
              <li>Revisa primero capital de trabajo del mes: 13 (cartera), 14 (inventarios), 22/23/24/25/26/28 (cuentas por pagar).</li>
              <li>Valida clasificacion contable: partidas no caja, deuda financiera (21), patrimonio/aportes (31/32).</li>
              <li>Si la diferencia sigue alta, ajusta la reclasificacion y vuelve a correr el corte del mes.</li>
            </ol>
          </div>
        <?php endif; ?>

        <?php if ($flujoChecklistDiag !== []): ?>
          <div class="alert alert-warning py-2 small mb-3">
            <div class="fw-semibold mb-1">Que revisar exactamente (paso a paso)</div>
            <ol class="mb-0">
              <?php foreach ($flujoChecklistDiag as $itemCheck): ?>
                <li><?php echo $h((string)$itemCheck); ?></li>
              <?php endforeach; ?>
            </ol>
          </div>
        <?php endif; ?>

        <div class="h6 mb-2 screen-only">Trazabilidad para auditoria (flujo de caja)</div>
        <details class="mb-3 screen-only" open>
          <summary class="btn btn-outline-primary btn-sm">Ver/ocultar detalle</summary>
          <div class="card shadow-sm mt-2">
            <div class="card-body">
              <div class="small text-muted mb-2">
                Periodo: <?php echo (int)$selectedYear; ?> - <?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? ('Mes ' . (int)$selectedMonth))); ?>
              </div>
              <div class="small text-muted mb-2">
                Registra estado, responsable y observacion por control. Cada guardado queda en historial para soporte de auditoria.
              </div>
              <form method="post">
                <input type="hidden" name="action" value="save_flujo_auditoria">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">              <input type="hidden" name="modulo" value="flujo_caja">
                <input type="hidden" name="income_profile" value="<?php echo $h((string)$selectedIncomeProfile); ?>">
                <?php if ($isFinancialAnalysisNav): ?>
                  <input type="hidden" name="nav" value="analisis">
                <?php endif; ?>
                <div class="table-responsive">
                  <table class="table table-sm table-bordered align-middle mb-2">
                    <thead class="table-light">
                      <tr>
                        <th>Control</th>
                        <th>Estado</th>
                        <th>Responsable</th>
                        <th>Observacion de auditoria</th>
                        <th>Ultima actualizacion</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($flowAuditRowsView as $auditRow): ?>
                        <?php
                        $auditCode = strtoupper(trim((string)($auditRow['codigo'] ?? '')));
                        $auditState = strtolower(trim((string)($auditRow['estado'] ?? 'pendiente')));
                        if (!isset($flowAuditStateLabels[$auditState])) {
                          $auditState = 'pendiente';
                        }
                        ?>
                        <tr>
                          <td title="<?php echo $h((string)($auditRow['tooltip'] ?? '')); ?>">
                            <div class="fw-semibold"><?php echo $h((string)($auditRow['control'] ?? $auditCode)); ?></div>
                            <div class="small text-muted"><?php echo $h($auditCode); ?></div>
                            <input type="hidden" name="flow_audit_control[]" value="<?php echo $h($auditCode); ?>">
                          </td>
                          <td style="min-width: 170px;">
                            <select class="form-select form-select-sm" name="flow_audit_estado[]">
                              <?php foreach ($flowAuditStateLabels as $stateCode => $stateLabel): ?>
                                <option value="<?php echo $h($stateCode); ?>" <?php echo $auditState === $stateCode ? 'selected' : ''; ?>>
                                  <?php echo $h($stateLabel); ?>
                                </option>
                              <?php endforeach; ?>
                            </select>
                          </td>
                          <td style="min-width: 200px;">
                            <input class="form-control form-control-sm" type="text" name="flow_audit_responsable[]" maxlength="180" value="<?php echo $h((string)($auditRow['responsable'] ?? '')); ?>" placeholder="Nombre responsable">
                          </td>
                          <td style="min-width: 320px;">
                            <input class="form-control form-control-sm" type="text" name="flow_audit_observacion[]" maxlength="5000" value="<?php echo $h((string)($auditRow['observacion'] ?? '')); ?>" placeholder="Hallazgo, causa y accion tomada">
                          </td>
                          <td class="small text-muted"><?php echo $h($formatDateTime((string)($auditRow['updated_at'] ?? ''))); ?></td>
                        </tr>
                      <?php endforeach; ?>
                      <?php if ($flowAuditRowsView === []): ?>
                        <tr><td colspan="5" class="text-muted">No hay controles disponibles para trazabilidad.</td></tr>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                  <div class="small">
                    <span class="badge text-bg-success">OK: <?php echo (int)($flowAuditSummaryView['ok'] ?? 0); ?></span>
                    <span class="badge text-bg-warning">Observacion: <?php echo (int)($flowAuditSummaryView['observacion'] ?? 0); ?></span>
                    <span class="badge text-bg-secondary">Pendiente: <?php echo (int)($flowAuditSummaryView['pendiente'] ?? 0); ?></span>
                    <span class="badge text-bg-info">No aplica: <?php echo (int)($flowAuditSummaryView['no_aplica'] ?? 0); ?></span>
                  </div>
                  <button class="btn btn-primary btn-sm" type="submit">Guardar trazabilidad</button>
                </div>
              </form>

              <?php if ($flowAuditHistoryView !== []): ?>
                <details class="mt-3">
                  <summary class="btn btn-outline-secondary btn-sm">Ver historial guardado</summary>
                  <div class="mt-2">
                    <?php foreach ($flowAuditHistoryView as $historyRow): ?>
                      <?php
                      $historyItems = isset($historyRow['items']) && is_array($historyRow['items']) ? $historyRow['items'] : [];
                      $historySummary = isset($historyRow['summary']) && is_array($historyRow['summary']) ? $historyRow['summary'] : [];
                      ?>
                      <div class="border rounded p-2 mb-2">
                        <div class="small fw-semibold mb-1">
                          Guardado: <?php echo $h($formatDateTime((string)($historyRow['created_at'] ?? ''))); ?>
                          | OK: <?php echo (int)($historySummary['ok'] ?? 0); ?>
                          | Observacion: <?php echo (int)($historySummary['observacion'] ?? 0); ?>
                          | Pendiente: <?php echo (int)($historySummary['pendiente'] ?? 0); ?>
                          | No aplica: <?php echo (int)($historySummary['no_aplica'] ?? 0); ?>
                        </div>
                        <div class="table-responsive">
                          <table class="table table-sm table-bordered align-middle mb-0">
                            <thead class="table-light">
                              <tr>
                                <th>Control</th>
                                <th>Estado</th>
                                <th>Responsable</th>
                                <th>Observacion</th>
                              </tr>
                            </thead>
                            <tbody>
                              <?php foreach ($historyItems as $historyItem): ?>
                                <?php
                                $historyState = strtolower(trim((string)($historyItem['estado'] ?? 'pendiente')));
                                if (!isset($flowAuditStateLabels[$historyState])) {
                                  $historyState = 'pendiente';
                                }
                                $historyBadge = (string)($flowAuditStateBadges[$historyState] ?? 'secondary');
                                ?>
                                <tr>
                                  <td><?php echo $h((string)($historyItem['control'] ?? (string)($historyItem['codigo'] ?? 'Control'))); ?></td>
                                  <td><span class="badge text-bg-<?php echo $h($historyBadge); ?>"><?php echo $h((string)($flowAuditStateLabels[$historyState] ?? strtoupper($historyState))); ?></span></td>
                                  <td><?php echo $h((string)($historyItem['responsable'] ?? '')); ?></td>
                                  <td><?php echo $h((string)($historyItem['observacion'] ?? '')); ?></td>
                                </tr>
                              <?php endforeach; ?>
                              <?php if ($historyItems === []): ?>
                                <tr><td colspan="4" class="text-muted">Historial sin detalle.</td></tr>
                              <?php endif; ?>
                            </tbody>
                          </table>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </details>
              <?php endif; ?>
            </div>
          </div>
        </details>

        <div class="card shadow-sm mb-3 screen-only">
          <div class="card-body">
            <h2 class="h6 mb-2">Graficas explicativas de flujo</h2>
            <div class="small text-muted mb-2">
              Regla: variacion real de efectivo = operacion + inversion + financiacion.
              <?php if ($isGerencialFlowProfile): ?>
                Se comparan ametodos para identificar brechas de conciliacion.
              <?php else: ?>
                Se visualiza el metodo indirecto como vista oficial NIIF.
              <?php endif; ?>
            </div>
            <div class="row g-3">
              <div class="col-lg-6">
                <div class="border rounded p-2">
                  <div class="small fw-semibold metodo directo</div>
                  <div style="position: relative; height: 280px; min-height: 280px; max-height: 280px; overflow: hidden;">
                    <canvas id="flujo-directo-chart"></canvas>
                  </div>
                </div>
              </div>
              <div class="col-lg-6">
                <div class="border rounded p-2">
                  <div class="small fw-semibold metodo indirecto</div>
                  <div style="position: relative; height: 280px; min-height: 280px; max-height: 280px; overflow: hidden;">
                    <canvas id="flujo-indirecto-chart"></canvas>
                  </div>
                </div>
              </div>
              <div class="col-12">
                <div class="border rounded p-2">
                  <div class="small fw-semibold mb-1">Comparativo de operacion y brecha entre metodos</div>
                  <div class="small text-muted mb-1">Ayuda a explicar por que cambia el flujo operativo al pasar de caja directa a utilidad ajustada (indirecto).</div>
                  <div style="position: relative; height: 260px; min-height: 260px; max-height: 260px; overflow: hidden;">
                    <canvas id="flujo-gap-chart"></canvas>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <?php if ($isGerencialFlowProfile): ?>
        <div class="card shadow-sm mb-3 screen-only">
          <div class="card-body">
            <h2 class="h6">Método directo</h2>
            <div class="table-responsive">
              <table class="table table-sm table-striped mb-0">
                <thead>
                  <tr>
                    <th>Linea</th>
                    <th>Valor</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($flujoCajaDirectoRows as $row): ?>
                    <tr class="<?php echo !empty($row['strong']) ? 'table-light fw-semibold' : ''; ?>">
                      <td><?php echo $h((string)($row['linea'] ?? '')); ?></td>
                      <td><?php echo $formatMoney((float)($row['valor'] ?? 0.0)); ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($flujoCajaDirectoRows === []): ?>
                    <tr><td colspan="2" class="text-muted">No hay informacion para construir el flujo directo.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <div class="card shadow-sm mb-3 screen-only">
          <div class="card-body">
            <h2 class="h6">Método indirecto</h2>
            <div class="table-responsive">
              <table class="table table-sm table-striped mb-0">
                <thead>
                  <tr>
                    <th>Linea</th>
                    <th>Valor</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($flujoCajaIndirectoRows as $row): ?>
                    <tr class="<?php echo !empty($row['strong']) ? 'table-light fw-semibold' : ''; ?>">
                      <td><?php echo $h((string)($row['linea'] ?? '')); ?></td>
                      <td><?php echo $formatMoney((float)($row['valor'] ?? 0.0)); ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($flujoCajaIndirectoRows === []): ?>
                    <tr><td colspan="2" class="text-muted">No hay informacion para construir el flujo indirecto.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <?php if ($flujoCajaSources !== []): ?>
          <div class="card shadow-sm screen-only">
            <div class="card-body">
              <h2 class="h6 mb-2">Trazabilidad de datos</h2>
              <ol class="mb-0 small">
                <?php foreach ($flujoCajaSources as $source): ?>
                  <li><?php echo $h((string)($source['fuente'] ?? 'Fuente')); ?>: <?php echo $h((string)($source['detalle'] ?? '')); ?></li>
                <?php endforeach; ?>
              </ol>
            </div>
          </div>
        <?php endif; ?>

        <div class="card shadow-sm mt-3 screen-only">
          <div class="card-body">
            <h2 class="h6 mb-2">Conclusion automatica del analista</h2>
            <div class="mb-2">
              <span class="badge text-bg-<?php echo $h((string)($flujoDiagnostic['badge'] ?? 'secondary')); ?>">
                Semaforo: <?php echo $h((string)($flujoDiagnostic['label'] ?? 'N/A')); ?>
              </span>
            </div>
            <div class="table-responsive mb-2">
              <table class="table table-sm table-bordered mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Control</th>
                    <th>Estado</th>
                    <th>Detalle</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ((array)($flujoDiagnostic['items'] ?? []) as $diagItem): ?>
                    <?php
                    $diagLevel = strtolower(trim((string)($diagItem['level'] ?? 'verde')));
                    $diagMeta = (array)($semaforoMetaByLevel[$diagLevel] ?? $semaforoMetaByLevel['verde']);
                    ?>
                    <tr class="<?php echo $h((string)($diagMeta['row'] ?? '')); ?>">
                      <td><?php echo $h((string)($diagItem['label'] ?? 'Control')); ?></td>
                      <td class="fw-semibold"><?php echo $h((string)($diagMeta['label'] ?? strtoupper($diagLevel))); ?></td>
                      <td><?php echo $h((string)($diagItem['detail'] ?? '')); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php foreach ((array)($flujoDiagnostic['paragraphs'] ?? []) as $paragraph): ?>
              <p class="small mb-2"><?php echo $h((string)$paragraph); ?></p>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="card shadow-sm mt-3 mb-3 screen-only">
          <div class="card-body">
            <h2 class="h6 mb-2">Guia final de decision (asesoria practica)</h2>
            <?php
            $guiaOp = (float)($flujoCajaSummary['flujo_operacion_indirecto'] ?? 0.0);
            $guiaInv = (float)($flujoCajaSummary['flujo_inversion'] ?? 0.0);
            $guiaFin = (float)($flujoCajaSummary['flujo_financiacion'] ?? 0.0);
            $guiaVarEfe = (float)($flujoCajaSummary['variacion_efectivo'] ?? 0.0);
            $guiaConcPct = (float)($flujoCajaSummary['conciliacion_max_pct'] ?? 0.0);
            $guiaCxC = (float)($flujoCajaMetrics['variacion_cxc'] ?? 0.0);
            $guiaCxP = (float)($flujoCajaMetrics['variacion_cxp'] ?? 0.0);
            $guiaInvt = (float)($flujoCajaMetrics['variacion_inventarios'] ?? 0.0);
            $guiaMensajes = [];
            if ($guiaOp <= 0.0 && $guiaFin > 0.0 && $guiaVarEfe >= 0.0) {
              $guiaMensajes[] = 'La caja del periodo depende mas de financiacion que de operacion. Accion: reforzar recaudo, margenes y control de gastos para bajar dependencia de deuda.';
            }
            if ($guiaCxC > 0.0 && $guiaInvt > 0.0) {
              $guiaMensajes[] = 'Capital de trabajo tensionado: suben CxC e inventarios al mismo tiempo. Accion: acelerar cartera y ajustar compras/rotacion.';
            }
            if ($guiaCxP < 0.0) {
              $guiaMensajes[] = 'CxP a la baja: salida de caja por pagos. Accion: renegociar plazos y priorizar pagos segun impacto operativo.';
            }
            if ($guiaInv < 0.0 && ((float)($flujoCajaSummary['caja_libre_post_inversion'] ?? 0.0)) < 0.0) {
              $guiaMensajes[] = 'Inversion presionando caja libre. Accion: priorizar CAPEX critico y diferir inversiones no esenales.';
            }
            if ($guiaConcPct > 10.0) {
              $guiaMensajes[] = 'Conciliacion alta (>10%). Accion: revisar clasificacion de cuentas y partidas no caja antes de decisiones de fondo.';
            } elseif ($guiaConcPct > 2.0) {
              $guiaMensajes[] = 'Conciliacion moderada: mantener depuracion y seguimiento en el siguiente corte.';
            }
            ?>
            <div class="border rounded p-2 small bg-light mb-2">
              <div class="fw-semibold mb-1">Que cambia hoy (seccion nueva)</div>
              <div>Operacion: <strong><?php echo $formatMoney($guiaOp); ?></strong> | Inversion: <strong><?php echo $formatMoney($guiaInv); ?></strong> | Financiacion: <strong><?php echo $formatMoney($guiaFin); ?></strong> | Variacion real de efectivo: <strong><?php echo $formatMoney($guiaVarEfe); ?></strong>.</div>
              <?php if ($guiaMensajes === []): ?>
                <div class="mt-1">No se detecta una alerta dominante unica; usar el grafico cruzado en ventana de 2-3 meses para confirmar tendencia.</div>
              <?php else: ?>
                <?php foreach ($guiaMensajes as $msg): ?>
                  <div class="mt-1">- <?php echo $h((string)$msg); ?></div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
            <div class="border rounded p-2 small bg-white">
              <div class="fw-semibold mb-1">Umbral de cuenta critica (movido al final)</div>
              <div><strong>Definicion:</strong> el umbral (3%, 5%, 8%) es el porcentaje minimo de impacto en caja frente a ingresos operacionales para marcar una cuenta como critica.</div>
              <div class="mt-1"><strong>Formula:</strong> % impacto = |impacto en caja de la cuenta| / ingresos operacionales del periodo x 100.</div>
              <div class="mt-1"><strong>Base usada hoy:</strong> <?php echo $h($flujoUmbralCriticoBaseLabel); ?> = <?php echo $formatMoney((float)($flujoCajaSummary['ingresos_operacionales_base'] ?? 0.0)); ?>.</div>
              <div class="mt-1"><strong>Umbral monetario con <?php echo number_format($flujoUmbralCriticoPct, 2, ',', '.'); ?>%:</strong> <?php echo $formatMoney($flujoUmbralCriticoValor); ?>.</div>
              <div class="mt-1"><strong>Lectura practica:</strong> 3% = alerta temprana, 5% = equilibrio, 8% = filtro estricto de impactos fuertes.</div>
            </div>
          </div>
        </div>
      <?php endif; ?>
      <?php if (!$isPrintView): ?></div></details><?php endif; ?>
    <?php endif; ?>

    <?php if ($selectedModule === 'flujo_caja' && !$isPrintView): ?>
      </section>
      <?php require __DIR__ . '/flujo_caja_disponible.php'; ?>
    <?php endif; ?>

    <?php if ($selectedModule === 'notas'): ?>
      <?php
      $notesIndexReport = (new \App\Services\NotesIndexService())->build((array)$notesRows, (array)($notesIndexSources ?? []), (array)($notesValidationById ?? []), (int)$selectedYear, (int)$selectedMonth, (string)$selectedIncomeProfile, $noteAutoTableDefinitions);
      $noteSequenceById = [];
      $noteStatusById = [];
      $noteStatusCounters = ['ok' => 0, 'partial' => 0, 'pending' => 0];
      $showAdvancedNotesTools = true;
      $noteSequence = 1;
      $draftNotesCount = 0;
      foreach ($notesRows as $noteRow) {
        $noteIdRow = (int)($noteRow['id'] ?? 0);
        if ($noteIdRow <= 0) {
          continue;
        }
        $titleRow = strtolower(trim((string)($noteRow['titulo'] ?? '')));
        $originRow = strtolower(trim((string)($noteRow['origen'] ?? '')));
        if (str_contains($titleRow, 'borrador auto') || str_contains($originRow, 'borrador auto')) {
          $draftNotesCount++;
        }
        $noteSequenceById[$noteIdRow] = $noteSequence;
        $validationRow = (array)(($notesValidationById ?? [])[$noteIdRow] ?? []);
        $meta = $noteStatusMeta($validationRow);
        $noteStatusById[$noteIdRow] = $meta;
        $statusCode = (string)($meta['code'] ?? 'pending');
        if (!isset($noteStatusCounters[$statusCode])) {
          $noteStatusCounters[$statusCode] = 0;
        }
        $noteStatusCounters[$statusCode]++;
        $noteSequence++;
      }
      ?>
      <?php if ($isPrintView): ?>
        <div class="card shadow-sm mb-3 print-report">
          <div class="card-body">
            <div class="print-cover text-center">
              <div class="print-company-name"><?php echo $h((string)($printCompanyName ?? 'EMPRESA')); ?></div>
              <?php if (trim((string)($printCompanyNit ?? '')) !== ''): ?>
                <div class="small">NIT: <?php echo $h((string)$printCompanyNit); ?></div>
              <?php endif; ?>
              <div class="small"><?php echo $h((string)($printCity ?? '')); ?></div>
              <h2 class="print-cover-title mt-3 mb-1"><?php echo $selectedQuarter === 4 ? 'Estados financieros: notas de cierre anual' : 'Informe trimestral y notas a los estados financieros'; ?></h2>
              <div class="print-cover-subtitle"><?php echo $h($printPeriodNarrative); ?></div>
              <?php if (trim((string)($selectedAreaName ?? '')) !== ''): ?>
                <div class="print-cover-subtitle">Area: <?php echo $h((string)$selectedAreaName); ?>.</div>
              <?php endif; ?>
            </div>
            <?php require __DIR__ . '/notas_trimestral.php'; ?>
            <?php require __DIR__ . '/notas_indice.php'; ?>
            <?php foreach ($notesRows as $note): ?>
              <?php
              $noteIdPrint = (int)($note['id'] ?? 0);
              $noteTitle = trim((string)($note['titulo'] ?? ''));
              $noteTitlePrint = trim((string)(
                preg_replace('/^\s*(?:#\s*S\s*-?\s*)?NOTA\s*S\s*-\s*/iu', '', $noteTitle) ?? $noteTitle
              ));
              $noteBody = (string)($note['detalle'] ?? '');
              $noteValidationPrint = (array)(($notesValidationById ?? [])[$noteIdPrint] ?? []);
              $noteBodyPrint = trim((string)($noteValidationPrint['text'] ?? ''));
              if ($noteBodyPrint === '') {
                $noteBodyPrint = $noteBody;
              }
              $printType = ucfirst((string)($note['tipo'] ?? 'general'));
              $noteRefPrint = (string)$extractOfficialNoteNumber($noteTitle);
              $noteNumberPrint = 0;
              if (preg_match('/#\s*([0-9]+)/', $noteRefPrint, $matchNotePrint) === 1) {
                $noteNumberPrint = (int)($matchNotePrint[1] ?? 0);
              }
              $noteAutoTablePrint = (array)($noteAutoTablesByNumber[$noteNumberPrint] ?? []);
              $noteAutoRowsPrint = (array)($noteAutoTablePrint['rows'] ?? []);
              $noteBodyForRender = $noteBodyPrint;
              if ($noteAutoRowsPrint !== [] && substr_count($noteBodyForRender, '|') >= 4) {
                $splitNarrative = preg_split('/\bCUADRO\s+COMPARATIVO\b/iu', $noteBodyForRender, 2);
                $noteBodyForRender = trim((string)($splitNarrative[0] ?? $noteBodyForRender));
                if ($noteBodyForRender !== '') {
                  $noteBodyForRender .= '. CUADRO COMPARATIVO (ver tabla automatica).';
                } else {
                  $noteBodyForRender = 'CUADRO COMPARATIVO (ver tabla automatica).';
                }
              }
              ?>
              <div class="print-note-item">
                <h3 class="print-note-title"><?php echo $h($noteTitlePrint !== '' ? $noteTitlePrint : ($noteTitle !== '' ? $noteTitle : 'Nota')); ?></h3>
                <div class="print-note-type"><?php echo $h($printType); ?></div>
                <div class="small"><?php echo $formatNoteDetailForPrint($noteBodyForRender); ?></div>
                <?php if ($noteAutoRowsPrint !== []): ?>
                  <div class="table-responsive mt-2">
                    <table class="table table-sm table-bordered align-middle mb-0 print-note-table">
                      <thead class="table-light">
                        <tr>
                          <th>Cuenta</th>
                          <th><?php echo (int)$selectedYear; ?></th>
                          <th><?php echo (int)$selectedCompareYear; ?></th>
                          <th>Variacion abs.</th>
                          <th>Variacion %</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($noteAutoRowsPrint as $accountRow): ?>
                        <?php if(array_key_exists('total_year',$accountRow)&&(float)$accountRow['total_year']===0.0&&(float)($accountRow['total_compare_year']??0)===0.0)continue; ?>
                          <?php
                          $accountActual = (float)($accountRow['actual'] ?? 0.0);
                          $accountCompare = (float)($accountRow['comparar'] ?? 0.0);
                          $accountVarAbs = (float)($accountRow['var_abs'] ?? ($accountActual - $accountCompare));
                          $accountVarPct = $accountRow['var_pct'] ?? null;
                          ?>
                          <tr>
                            <td><?php echo $h((string)($accountRow['nombre'] ?? 'Cuenta')); ?></td>
                            <td><?php echo $formatMoney($accountActual); ?></td>
                            <td><?php echo $formatMoney($accountCompare); ?></td>
                            <td><?php echo $formatMoney($accountVarAbs); ?></td>
                            <td><?php echo $accountVarPct !== null ? number_format((float)$accountVarPct, 2, ',', '.') . '%' : 'N/A'; ?></td>
                          </tr>
                        <?php endforeach; ?>
                        <tr class="table-light fw-bold">
                          <td>Total</td>
                          <td><?php echo $formatMoney((float)($noteAutoTablePrint['total_actual'] ?? 0.0)); ?></td>
                          <td><?php echo $formatMoney((float)($noteAutoTablePrint['total_compare'] ?? 0.0)); ?></td>
                          <td><?php echo $formatMoney((float)($noteAutoTablePrint['total_var_abs'] ?? 0.0)); ?></td>
                          <td>
                            <?php
                            $totalVarPctPrint = $noteAutoTablePrint['total_var_pct'] ?? null;
                            echo $totalVarPctPrint !== null ? number_format((float)$totalVarPctPrint, 2, ',', '.') . '%' : 'N/A';
                            ?>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
            <?php if ($notesRows === []): ?>
              <div class="text-muted mb-2">No hay notas registradas para este periodo.</div>
              <?php
              $printYearPeriods = array_values(array_filter(
                (array)$notesPeriodSummaries,
                static fn(array $period): bool => (int)($period['anio'] ?? 0) === (int)$selectedYear
              ));
              ?>
              <?php if ($printYearPeriods !== []): ?>
                <div class="small text-muted mb-1">Diagnostico del anio <?php echo (int)$selectedYear; ?> en esta area:</div>
                <ul class="small text-muted mb-0">
                  <?php foreach ($printYearPeriods as $period): ?>
                    <?php
                    $quarterValue = (int)($period['trimestre'] ?? 0);
                    $activeCount = (int)($period['active_count'] ?? 0);
                    $inactiveCount = (int)($period['inactive_count'] ?? 0);
                    ?>
                    <li>
                      Mes de corte <?php echo $h((string)($monthLabels[(int)max(1, min(12, $quarterValue * 3))] ?? ('Mes ' . (int)max(1, min(12, $quarterValue * 3))))); ?>:
                      activas <?php echo $activeCount; ?>,
                      inactivas <?php echo $inactiveCount; ?>.
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php elseif ((array)$notesPeriodSummaries !== []): ?>
                <div class="small text-muted mb-0">
                  No hay periodos con notas en el anio <?php echo (int)$selectedYear; ?> para esta area.
                </div>
              <?php endif; ?>
            <?php endif; ?>
            <div class="row print-signatures">
              <div class="col-6">
                <div class="print-sign-line">
                  <div class="fw-semibold"><?php echo $h((string)($printLegalRepName !== '' ? $printLegalRepName : 'Representante Legal')); ?></div>
                  <div class="small text-muted">Representante Legal</div>
                  <?php if (trim((string)($printLegalRepDoc ?? '')) !== ''): ?>
                    <div class="small text-muted"><?php echo $h((string)$printLegalRepDoc); ?></div>
                  <?php endif; ?>
                </div>
              </div>
              <div class="col-6">
                <div class="print-sign-line">
                  <div class="fw-semibold"><?php echo $h((string)($printAccountantName !== '' ? $printAccountantName : 'Contador Publico')); ?></div>
                  <div class="small text-muted">Contador Publico</div>
                  <?php if (trim((string)($printAccountantDoc ?? '')) !== ''): ?>
                    <div class="small text-muted"><?php echo $h((string)$printAccountantDoc); ?></div>
                  <?php endif; ?>
                  <?php if (trim((string)($printAccountantCard ?? '')) !== ''): ?>
                    <div class="small text-muted">T.P. <?php echo $h((string)$printAccountantCard); ?></div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php else: ?>
      <?php require __DIR__.'/notas_pestanas.php'; ?>
      <section id="notes-panel-resumen" role="tabpanel" aria-labelledby="notes-tab-resumen">
        <?php require __DIR__.'/notas_trimestral.php'; ?>
        <details class="border rounded bg-white p-3 mb-3"><summary class="fw-semibold">Cómo leer este informe</summary>
          <p class="small mt-2">T1: enero–marzo; T2: enero–junio; T3: enero–septiembre. Los resultados se comparan con el mismo acumulado del año anterior. El Balance muestra saldos al cierre y señala la fecha de su base comparativa.</p>
          <p class="small mb-0">Diciembre corresponde al ejercicio enero–diciembre y conserva la presentación formal. Consulta el índice y abre cada nota en «Notas del período»; los encabezados, importación y demás herramientas están en «Preparar documento».</p>
        </details>
      </section>
      <section id="notes-panel-notas" role="tabpanel" aria-labelledby="notes-tab-notas" hidden>
        <?php require __DIR__.'/notas_indice.php'; ?>
      <div class="card shadow-sm">
        <div class="card-body">
          <h2 class="h6 mb-2">Notas registradas</h2>
          <?php foreach ($notesRows as $note): ?>
            <?php
            $noteVars = $extractVariables((string)($note['detalle'] ?? ''));
            $noteLockedVars = implode('|', $noteVars);
            $noteId = (int)($note['id'] ?? 0);
            $noteSeq = (int)($noteSequenceById[$noteId] ?? 0);
            $noteTitleRaw = (string)($note['titulo'] ?? '');
            $noteOfficialNumber = $extractOfficialNoteNumber($noteTitleRaw);
            if (strtoupper($noteOfficialNumber) === '#S') {
              $noteHeader = 'Nota introductoria';
            } else {
              $noteHeader = $noteOfficialNumber !== '' ? ('Nota ' . $noteOfficialNumber) : ($noteSeq > 0 ? ('Item ' . $noteSeq) : 'Nota');
            }
            $previewId = 'note-preview-' . $noteId;
            $validatedPreviewId = 'note-valid-preview-' . $noteId;
            $noteValidation = (array)(($notesValidationById ?? [])[$noteId] ?? []);
            $noteMeta = (array)($noteStatusById[$noteId] ?? $noteStatusMeta($noteValidation));
            $noteValidationText = (string)($noteValidation['text'] ?? (string)($note['detalle'] ?? ''));
            $noteValidationResolved = (int)($noteValidation['resolved_count'] ?? 0);
            $noteValidationUnresolved = (int)($noteValidation['unresolved_count'] ?? 0);
            $noteResolvedValues = isset($noteValidation['resolved_values']) && is_array($noteValidation['resolved_values'])
              ? $noteValidation['resolved_values']
              : [];
            $noteOverrides = isset($notesOverridesById[$noteId]) && is_array($notesOverridesById[$noteId])
              ? $notesOverridesById[$noteId]
              : [];
            $noteValidationUnresolvedTokens = isset($noteValidation['unresolved_tokens']) && is_array($noteValidation['unresolved_tokens'])
              ? $noteValidation['unresolved_tokens']
              : [];
            $noteNumberInt = 0;
            if (preg_match('/#\s*([0-9]+)/', (string)$noteOfficialNumber, $matchNote) === 1) {
              $noteNumberInt = (int)($matchNote[1] ?? 0);
            }
            $noteAutoTable = (array)($noteAutoTablesByNumber[$noteNumberInt] ?? []);
            $noteAutoRows = (array)($noteAutoTable['rows'] ?? []);
            ?>
            <details id="nota-<?php echo $noteId; ?>" class="border rounded p-3 mb-2 notes-note">
              <summary class="fw-semibold"><?php echo $h($noteTitleRaw !== "" ? $noteTitleRaw : $noteHeader); ?></summary>
              <div class="mt-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="fw-semibold"><?php echo $h($noteHeader); ?></div>
                <span class="badge text-bg-<?php echo $h((string)($noteMeta['badge'] ?? 'secondary')); ?>">
                  <?php echo $h((string)($noteMeta['label'] ?? 'PENDIENTE')); ?>
                </span>
              </div>
              <div class="small notes-reading mb-3"><?php echo $formatNoteDetailForPrint($noteValidationText); ?></div>
              <details class="notes-edit border-top pt-2"><summary class="text-primary">Editar y validar esta nota</summary><div class="mt-3">
              <form method="post" class="row g-2">
                <input type="hidden" name="notas_trimestre" value="<?php echo (int)$selectedQuarter; ?>">
                <input type="hidden" name="note_id" value="<?php echo (int)($note['id'] ?? 0); ?>">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">                <input type="hidden" name="modulo" value="notas">
                <input type="hidden" name="income_profile" value="<?php echo $h((string)$selectedIncomeProfile); ?>">
                <input type="hidden" name="note_locked_vars" value="<?php echo $h($noteLockedVars); ?>">
                <div class="col-md-2">
                  <label class="form-label">Tipo</label>
                  <select class="form-select form-select-sm" name="note_type">
                    <?php foreach ($noteTypes as $noteType): ?>
                      <option value="<?php echo $h((string)$noteType); ?>" <?php echo strtolower((string)($note['tipo'] ?? '')) === (string)$noteType ? 'selected' : ''; ?>>
                        <?php echo $h((string)ucfirst((string)$noteType)); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-4">
                  <label class="form-label">Titulo</label>
                  <input class="form-control form-control-sm" type="text" name="note_title" value="<?php echo $h((string)($note['titulo'] ?? '')); ?>" maxlength="180" required>
                </div>
                <div class="col-md-2">
                  <label class="form-label">Origen/Fuente</label>
                  <input class="form-control form-control-sm" type="text" name="note_source" value="<?php echo $h((string)($note['origen'] ?? '')); ?>" maxlength="180">
                </div>
                <div class="col-md-2">
                  <label class="form-label">Orden</label>
                  <input class="form-control form-control-sm" type="number" name="note_order" min="1" max="9999" value="<?php echo (int)($note['orden_vis'] ?? 100); ?>">
                </div>
                <div class="col-md-12">
                  <label class="form-label">Detalle</label>
                  <textarea
                    class="form-control form-control-sm"
                    name="note_detail"
                    rows="3"
                    data-note-editor="<?php echo (int)$noteId; ?>"
                    data-preview-target="<?php echo $h($previewId); ?>"
                    required
                  ><?php echo $h((string)($note['detalle'] ?? '')); ?></textarea>
                  <?php if ($noteVars !== []): ?>
                    <div class="small mt-2">
                      Variables bloqueadas:
                      <?php foreach ($noteVars as $token): ?>
                        <span class="badge text-bg-primary"><?php echo $h($token); ?></span>
                      <?php endforeach; ?>
                    </div>
                    <div class="table-responsive mt-2">
                      <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                          <tr>
                            <th>Variable</th>
                            <th>Valor actual</th>
                            <th>Ajuste manual (opcional)</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($noteVars as $token): ?>
                            <?php
                            $tokenKey = strtoupper((string)$token);
                            $autoValue = trim((string)($noteResolvedValues[$tokenKey] ?? ''));
                            $manualValue = trim((string)($noteOverrides[$tokenKey] ?? ''));
                            ?>
                            <tr>
                              <td>
                                <span class="badge text-bg-primary"><?php echo $h($tokenKey); ?></span>
                                <input type="hidden" name="note_override_token[]" value="<?php echo $h($tokenKey); ?>">
                              </td>
                              <td class="small"><?php echo $h($autoValue !== '' ? $autoValue : 'Sin dato'); ?></td>
                              <td>
                                <input
                                  class="form-control form-control-sm"
                                  type="text"
                                  name="note_override_value[]"
                                  value="<?php echo $h($manualValue); ?>"
                                  placeholder="Si lo dejas vacio usa valor automatico"
                                >
                              </td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  <?php endif; ?>
                  <div class="small mt-2 text-muted">Vista previa:</div>
                  <div id="<?php echo $h($previewId); ?>" class="small border rounded p-2 bg-light">Sin contenido.</div>
                  <div class="small mt-2 text-muted">Texto validado automatico:</div>
                  <div id="<?php echo $h($validatedPreviewId); ?>" class="small border rounded p-2 bg-light"><?php echo $formatNoteDetailForPrint($noteValidationText); ?></div>
                  <?php if ($noteAutoRows !== []): ?>
                    <div class="small mt-2 text-muted">Cuentas detectadas automaticamente para esta nota:</div>
                    <div class="table-responsive mt-1">
                      <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                          <tr>
                            <th>Cuenta</th>
                            <th><?php echo (int)$selectedYear; ?></th>
                            <th><?php echo (int)$selectedCompareYear; ?></th>
                            <th>Variacion abs.</th>
                            <th>Variacion %</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($noteAutoRows as $accountRow): ?>
                        <?php if(array_key_exists('total_year',$accountRow)&&(float)$accountRow['total_year']===0.0&&(float)($accountRow['total_compare_year']??0)===0.0)continue; ?>
                            <?php
                            $accountActual = (float)($accountRow['actual'] ?? 0.0);
                            $accountCompare = (float)($accountRow['comparar'] ?? 0.0);
                            $accountVarAbs = (float)($accountRow['var_abs'] ?? ($accountActual - $accountCompare));
                            $accountVarPct = $accountRow['var_pct'] ?? null;
                            ?>
                            <tr>
                              <td><?php echo $h((string)($accountRow['nombre'] ?? 'Cuenta')); ?></td>
                              <td><?php echo $formatMoney($accountActual); ?></td>
                              <td><?php echo $formatMoney($accountCompare); ?></td>
                              <td><?php echo $formatMoney($accountVarAbs); ?></td>
                              <td><?php echo $accountVarPct !== null ? number_format((float)$accountVarPct, 2, ',', '.') . '%' : 'N/A'; ?></td>
                            </tr>
                          <?php endforeach; ?>
                          <tr class="table-light fw-bold">
                            <td>Total</td>
                            <td><?php echo $formatMoney((float)($noteAutoTable['total_actual'] ?? 0.0)); ?></td>
                            <td><?php echo $formatMoney((float)($noteAutoTable['total_compare'] ?? 0.0)); ?></td>
                            <td><?php echo $formatMoney((float)($noteAutoTable['total_var_abs'] ?? 0.0)); ?></td>
                            <td>
                              <?php
                              $totalVarPct = $noteAutoTable['total_var_pct'] ?? null;
                              echo $totalVarPct !== null ? number_format((float)$totalVarPct, 2, ',', '.') . '%' : 'N/A';
                              ?>
                            </td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  <?php endif; ?>
                  <div class="small mt-2">
                    <span class="badge text-bg-success">Resueltas: <?php echo $noteValidationResolved; ?></span>
                    <span class="badge text-bg-warning">Pendientes: <?php echo $noteValidationUnresolved; ?></span>
                  </div>
                  <?php if ($noteValidationUnresolvedTokens !== []): ?>
                    <div class="small mt-2 text-muted">
                      Variables pendientes:
                      <?php foreach ($noteValidationUnresolvedTokens as $token): ?>
                        <span class="badge text-bg-secondary"><?php echo $h((string)$token); ?></span>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="col-md-12 d-flex justify-content-between">
                  <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-success" type="submit" name="action" value="update_note">Actualizar</button>
                    <button class="btn btn-sm btn-outline-primary" type="submit" name="action" value="apply_note_validation">Validar (conservar variables)</button>
                  </div>
                  <?php if (!empty($allowNoteDelete)): ?>
                    <button
                      class="btn btn-sm btn-outline-danger"
                      type="submit"
                      name="action"
                      value="delete_note"
                      onclick="return confirm('Deseas eliminar esta nota?');"
                    >Eliminar</button>
                  <?php endif; ?>
                </div>
              </form>
              </div></details>
              </div>
            </details>
          <?php endforeach; ?>
          <?php if ($notesRows === []): ?>
            <div class="text-muted">No hay notas registradas para este periodo.</div>
          <?php endif; ?>
        </div>
      </div>


      </section>
      <section id="notes-panel-documento" role="tabpanel" aria-labelledby="notes-tab-documento" hidden>
<details class="border rounded bg-white p-3 mb-3"><summary class="fw-semibold">Períodos registrados y revisión</summary><div class="mt-3">
      <?php if ((bool)($notesFallbackMeta['active'] ?? false)): ?>
        <div class="alert alert-info py-2 small mb-3">
          No existen notas activas para el periodo solicitado (<?php echo (int)($notesFallbackMeta['requested_year'] ?? $selectedYear); ?>, T<?php echo (int)$selectedQuarter; ?> · <?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? ('Mes ' . (int)$selectedMonth))); ?>).
          Se muestran notas de referencia de <?php echo (int)($notesFallbackMeta['source_year'] ?? $selectedYear); ?>, cierre trimestral de referencia (<?php echo $h((string)($monthLabels[(int)max(1, min(12, ((int)($notesFallbackMeta['source_quarter'] ?? $selectedQuarter)) * 3))] ?? 'Mes')); ?>) para mantener continuidad de lectura.
          Si deseas notas propias del periodo actual, usa <strong>Generar borrador automatico</strong> o importa notas del periodo.
        </div>
      <?php endif; ?>

      <?php if ((int)($notesSummary['total'] ?? 0) === 0): ?>
        <div class="alert alert-warning py-2 small mb-3">
          No hay notas activas en anio <?php echo (int)$selectedYear; ?>, T<?php echo (int)$selectedQuarter; ?> · <?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? ('Mes ' . (int)$selectedMonth))); ?>.
          Esto no implica borrado: puede que esten en otro periodo o inactivas por reemplazo.
        </div>
        <div class="card shadow-sm mb-3">
          <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="small text-muted">
              Si ya habias cargado notas y quedaron inactivas por reemplazo, puedes reactivarlas para este periodo o para todo el anio.
            </div>
            <div class="d-flex flex-wrap gap-2">
              <form method="post" class="m-0">
                <input type="hidden" name="notas_trimestre" value="<?php echo (int)$selectedQuarter; ?>">
                <input type="hidden" name="action" value="generate_notes_draft">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">                <input type="hidden" name="modulo" value="notas">
                <input type="hidden" name="income_profile" value="<?php echo $h((string)$selectedIncomeProfile); ?>">
                <button
                  class="btn btn-success btn-sm"
                  type="submit"
                  onclick="return confirm('Se generaran notas borrador automaticamente desde ESF + P&G + indicadores para este periodo. Continuar?');"
                >Generar borrador automatico</button>
              </form>
              <form method="post" class="m-0">
                <input type="hidden" name="notas_trimestre" value="<?php echo (int)$selectedQuarter; ?>">
                <input type="hidden" name="action" value="reactivate_notes_period">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">                <input type="hidden" name="modulo" value="notas">
                <input type="hidden" name="income_profile" value="<?php echo $h((string)$selectedIncomeProfile); ?>">
                <button
                  class="btn btn-outline-primary btn-sm"
                  type="submit"
                  onclick="return confirm('Se reactivaran las notas inactivas del periodo actual. Continuar?');"
                >Reactivar notas del periodo</button>
              </form>
              <form method="post" class="m-0">
                <input type="hidden" name="notas_trimestre" value="<?php echo (int)$selectedQuarter; ?>">
                <input type="hidden" name="action" value="reactivate_notes_year">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">                <input type="hidden" name="modulo" value="notas">
                <input type="hidden" name="income_profile" value="<?php echo $h((string)$selectedIncomeProfile); ?>">
                <button
                  class="btn btn-primary btn-sm"
                  type="submit"
                    onclick="return confirm('Se reactivaran las notas inactivas de TODO el anio seleccionado. Continuar?');"
                >Reactivar todo el anio</button>
              </form>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <?php if (($notesPeriodSummaries ?? []) !== []): ?>
        <div class="card shadow-sm mb-3">
          <div class="card-body">
            <h2 class="h6 mb-2">Periodos con notas registradas</h2>
            <div class="table-responsive">
              <table class="table table-sm table-striped align-middle mb-0">
                <thead>
                  <tr>
                    <th>Anio</th>
                    <th>Cierre trimestral</th>
                    <th>Activas</th>
                    <th>Inactivas</th>
                    <th>Accion</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ((array)$notesPeriodSummaries as $periodItem): ?>
                    <?php
                    $periodYear = (int)($periodItem['anio'] ?? 0);
                    $periodQuarter = (int)($periodItem['trimestre'] ?? 0);
                    $periodActive = (int)($periodItem['active_count'] ?? 0);
                    $periodInactive = (int)($periodItem['inactive_count'] ?? 0);
                    $isCurrentPeriod = $periodYear === (int)$selectedYear && $periodQuarter === (int)$selectedQuarter;
                    ?>
                    <tr class="<?php echo $isCurrentPeriod ? 'table-info' : ''; ?>">
                      <td><?php echo $periodYear; ?></td>
                      <td><?php echo $h((string)($monthLabels[(int)max(1, min(12, $periodQuarter * 3))] ?? ('Mes ' . (int)max(1, min(12, $periodQuarter * 3))))); ?></td>
                      <td><?php echo $periodActive; ?></td>
                      <td><?php echo $periodInactive; ?></td>
                      <td>
                        <a
                          class="btn btn-sm <?php echo $isCurrentPeriod ? 'btn-secondary' : 'btn-outline-primary'; ?>"
                          href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo $periodYear; ?>&anio_comparar=<?php echo max(1900, $periodYear - 1); ?>&mes=<?php echo (int)max(1, min(12, $periodQuarter * 3)); ?>&income_profile=<?php echo $h((string)$selectedIncomeProfile); ?>&modulo=notas"
                        ><?php echo $isCurrentPeriod ? 'Periodo actual' : 'Abrir'; ?></a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <div class="alert alert-info py-2 small mb-3">
        Validacion automatica de notas:
        <span class="badge text-bg-success">OK: <?php echo (int)($noteStatusCounters['ok'] ?? 0); ?></span>
        <span class="badge text-bg-warning">Parcial: <?php echo (int)($noteStatusCounters['partial'] ?? 0); ?></span>
        <span class="badge text-bg-secondary">Pendiente: <?php echo (int)($noteStatusCounters['pending'] ?? 0); ?></span>
        <span class="badge text-bg-info">OK sin variables: <?php echo (int)($notesValidationSummary['without_tokens'] ?? 0); ?></span>
        Variables disponibles para reemplazo: <?php echo (int)($notesValidationVariablesCount ?? 0); ?>.
      </div>
      <?php if ($draftNotesCount > 0 && $showAdvancedNotesTools): ?>
        <div class="alert alert-warning py-2 small mb-3">
          Se detectaron <?php echo (int)$draftNotesCount; ?> nota(s) de tipo borrador automatico.
          Si esperas ver las 20 notas oficiales del Excel, importa de nuevo marcando <strong>Reemplazar todas las notas del periodo</strong>.
        </div>
      <?php endif; ?>


</div></details>
<details class="border rounded bg-white p-3 mb-3"><summary class="fw-semibold">Encabezado, firmas y herramientas de notas</summary><div class="mt-3">
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-2">Presentacion formal para PDF</h2>
          <div class="small text-muted mb-2">
            Configura encabezado y firmas para generar una version lista para socios y junta.
          </div>
          <form method="post" class="row g-2">
                <input type="hidden" name="notas_trimestre" value="<?php echo (int)$selectedQuarter; ?>">
            <input type="hidden" name="action" value="save_print_settings">
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
            <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
            <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">            <input type="hidden" name="modulo" value="notas">
            <input type="hidden" name="income_profile" value="<?php echo $h((string)$selectedIncomeProfile); ?>">
            <div class="col-md-4">
              <label class="form-label">Empresa</label>
              <input class="form-control form-control-sm" type="text" name="empresa" value="<?php echo $h((string)($printCompanyName ?? '')); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">NIT</label>
              <input class="form-control form-control-sm" type="text" name="nit" value="<?php echo $h((string)($printCompanyNit ?? '')); ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Representante legal</label>
              <input class="form-control form-control-sm" type="text" name="rep_legal" value="<?php echo $h((string)($printLegalRepName ?? '')); ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Doc. representante</label>
              <input class="form-control form-control-sm" type="text" name="rep_doc" value="<?php echo $h((string)($printLegalRepDoc ?? '')); ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Contador</label>
              <input class="form-control form-control-sm" type="text" name="contador" value="<?php echo $h((string)($printAccountantName ?? '')); ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Doc. contador</label>
              <input class="form-control form-control-sm" type="text" name="contador_doc" value="<?php echo $h((string)($printAccountantDoc ?? '')); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">T.P. contador</label>
              <input class="form-control form-control-sm" type="text" name="contador_tp" value="<?php echo $h((string)($printAccountantCard ?? '')); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Ciudad</label>
              <input class="form-control form-control-sm" type="text" name="ciudad" value="<?php echo $h((string)($printCity ?? '')); ?>">
            </div>
            <div class="col-md-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
              <div class="small text-muted">Guarda primero estos datos y luego abre la vista formal. Puedes editar cuando cambien funcionarios.</div>
              <div class="d-flex gap-2">
                <button class="btn btn-primary btn-sm" type="submit">Guardar y editar</button>
                <a
                  class="btn btn-outline-primary btn-sm"
                  target="_blank"
                  href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&periodo_vista=<?php echo $h((string)$selectedPeriodView); ?>&vista=<?php echo $h((string)$selectedVisualView); ?>&income_profile=<?php echo $h((string)$selectedIncomeProfile); ?>&modulo=notas&print=1"
                >Abrir vista formal (PDF)</a>
              </div>
            </div>
          </form>
        </div>
      </div>

      <?php if ($showAdvancedNotesTools): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-semibold">Copiar notas del corte anterior</div>
            <div class="small text-muted">
              Si no hubo muchos cambios, copia desde anio <?php echo (int)$previousYear; ?>, mes de corte <?php echo $h((string)($monthLabels[(int)max(1, min(12, $previousQuarter * 3))] ?? ('Mes ' . (int)max(1, min(12, $previousQuarter * 3))))); ?>.
              Luego solo ajustas variables y texto adicional.
            </div>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <form method="post">
                <input type="hidden" name="notas_trimestre" value="<?php echo (int)$selectedQuarter; ?>">
              <input type="hidden" name="action" value="copy_notes_previous_quarter">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">              <input type="hidden" name="modulo" value="notas">
              <input type="hidden" name="income_profile" value="<?php echo $h((string)$selectedIncomeProfile); ?>">
              <button class="btn btn-outline-primary btn-sm" type="submit">Copiar corte anterior</button>
            </form>
            <form method="post">
                <input type="hidden" name="notas_trimestre" value="<?php echo (int)$selectedQuarter; ?>">
              <input type="hidden" name="action" value="renumber_notes_period">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">              <input type="hidden" name="modulo" value="notas">
              <input type="hidden" name="income_profile" value="<?php echo $h((string)$selectedIncomeProfile); ?>">
              <button
                class="btn btn-outline-secondary btn-sm"
                type="submit"
                onclick="return confirm('Se renumeraran titulos y orden de todas las notas del periodo. Continuar?');"
              >Renumerar notas (consecutivo)</button>
            </form>
            <form method="post">
                <input type="hidden" name="notas_trimestre" value="<?php echo (int)$selectedQuarter; ?>">
              <input type="hidden" name="action" value="apply_note_variables_base_all">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">              <input type="hidden" name="modulo" value="notas">
              <input type="hidden" name="income_profile" value="<?php echo $h((string)$selectedIncomeProfile); ?>">
              <button
                class="btn btn-primary btn-sm"
                type="submit"
                onclick="return confirm('Esto agregara variables base en las notas que no tengan variables. Continuar?');"
              >Aplicar variables base (masivo)</button>
            </form>
          </div>
        </div>
      </div>
      <?php endif; ?>


</div></details>
<details class="border rounded bg-white p-3 mb-3"><summary class="fw-semibold">Importar o generar notas</summary><div class="mt-3">
      <?php if ($showAdvancedNotesTools): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h2 class="h6 mb-0">Importar notas desde Excel/CSV</h2>
            <div class="d-flex flex-wrap gap-2">
              <a
                class="btn btn-outline-primary btn-sm"
                href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&income_profile=<?php echo $h((string)$selectedIncomeProfile); ?>&mes=<?php echo (int)$selectedMonth; ?>&modulo=notas&download_template=notas_actuales_csv"
              >
                Descargar con notas actuales
              </a>
              <a
                class="btn btn-outline-secondary btn-sm"
                href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&income_profile=<?php echo $h((string)$selectedIncomeProfile); ?>&mes=<?php echo (int)$selectedMonth; ?>&modulo=notas&download_template=notas_csv"
              >
                Descargar formato base
              </a>
            </div>
          </div>
          <div class="alert alert-secondary py-2 small mb-3">
            Recomendado: usar la plantilla CSV. Columnas esperadas: <code>tipo</code>, <code>titulo</code>, <code>detalle</code>, <code>origen</code>, <code>orden</code>.
            Tipos validos: <code>balance</code>, <code>resultado</code>, <code>indicadores</code>, <code>general</code>.
          </div>
          <form method="post" enctype="multipart/form-data" class="row g-3">
                <input type="hidden" name="notas_trimestre" value="<?php echo (int)$selectedQuarter; ?>">
            <input type="hidden" name="action" value="import_notes_file">
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
            <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
            <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">            <input type="hidden" name="modulo" value="notas">
            <input type="hidden" name="income_profile" value="<?php echo $h((string)$selectedIncomeProfile); ?>">
            <div class="col-md-8">
              <label class="form-label">Archivo de notas</label>
              <input class="form-control" type="file" name="notes_file" accept=".csv,.xlsx,.xls,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" required>
              <div class="form-text">Soporta CSV/XLSX estructurado. XLS antiguo puede fallar segun el servidor.</div>
            </div>
            <div class="col-md-4">
              <label class="form-label">Opciones</label>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="update_existing_notes" value="1" id="update_existing_notes" checked>
                <label class="form-check-label" for="update_existing_notes">Actualizar existentes por titulo/tipo</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="replace_notes_period" value="1" id="replace_notes_period">
                <label class="form-check-label" for="replace_notes_period">Reemplazar todas las notas del periodo</label>
              </div>
            </div>
            <div class="col-md-12 d-flex justify-content-end">
              <button class="btn btn-primary btn-sm">Importar notas</button>
            </div>
          </form>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($showAdvancedNotesTools): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-semibold">Borrador automatico de notas</div>
            <div class="small text-muted">Genera notas iniciales desde balance comparativo, estado de resultados trimestral e indicadores.</div>
          </div>
          <form method="post">
                <input type="hidden" name="notas_trimestre" value="<?php echo (int)$selectedQuarter; ?>">
            <input type="hidden" name="action" value="generate_notes_draft">
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
            <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
            <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">            <input type="hidden" name="modulo" value="notas">
            <input type="hidden" name="income_profile" value="<?php echo $h((string)$selectedIncomeProfile); ?>">
            <button class="btn btn-outline-primary btn-sm" type="submit">Generar borrador</button>
          </form>
        </div>
      </div>
      <?php endif; ?>


</div></details>
<details class="border rounded bg-white p-3 mb-3"><summary class="fw-semibold">Crear una nota</summary><div class="mt-3">
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-2">Nueva nota</h2>
          <form method="post" class="row g-2">
                <input type="hidden" name="notas_trimestre" value="<?php echo (int)$selectedQuarter; ?>">
            <input type="hidden" name="action" value="create_note">
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
            <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
            <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">            <input type="hidden" name="modulo" value="notas">
            <input type="hidden" name="income_profile" value="<?php echo $h((string)$selectedIncomeProfile); ?>">
            <div class="col-md-2">
              <label class="form-label">Tipo</label>
              <select class="form-select" name="note_type">
                <?php foreach ($noteTypes as $noteType): ?>
                  <option value="<?php echo $h((string)$noteType); ?>"><?php echo $h((string)ucfirst($noteType)); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Titulo</label>
              <input class="form-control" type="text" name="note_title" maxlength="180" required>
            </div>
            <div class="col-md-2">
              <label class="form-label">Origen/Fuente</label>
              <input class="form-control" type="text" name="note_source" maxlength="180" placeholder="Libro mayor / EEFF">
            </div>
            <div class="col-md-2">
              <label class="form-label">Orden</label>
              <input class="form-control" type="number" name="note_order" min="1" max="9999" value="100">
            </div>
            <div class="col-md-12">
              <label class="form-label">Detalle</label>
              <textarea class="form-control" name="note_detail" rows="3" data-note-editor="new" data-preview-target="note-preview-new" required></textarea>
              <div class="form-text">Variables recomendadas con formato <code>{{NOMBRE_VARIABLE}}</code> para protegerlas en ajustes futuros.</div>
              <div class="small mt-2 text-muted">Vista previa:</div>
              <div id="note-preview-new" class="small border rounded p-2 bg-light">Sin contenido.</div>
            </div>
            <div class="col-md-12 d-flex justify-content-end">
              <button class="btn btn-primary">Guardar nota</button>
            </div>
          </form>
        </div>
      </div>


</div></details>
<details class="border rounded bg-white p-3 mb-3"><summary class="fw-semibold">Controles técnicos y diagnóstico</summary><div class="mt-3">
      <div class="card shadow-sm mt-3 screen-only">
        <div class="card-body">
          <h2 class="h6 mb-2">Conclusion automatica del analista</h2>
          <div class="mb-2">
            <span class="badge text-bg-<?php echo $h((string)($notasDiagnostic['badge'] ?? 'secondary')); ?>">
              Semaforo: <?php echo $h((string)($notasDiagnostic['label'] ?? 'N/A')); ?>
            </span>
          </div>
          <div class="table-responsive mb-2">
            <table class="table table-sm table-bordered mb-0">
              <thead class="table-light">
                <tr>
                  <th>Control</th>
                  <th>Estado</th>
                  <th>Detalle</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ((array)($notasDiagnostic['items'] ?? []) as $diagItem): ?>
                  <?php
                  $diagLevel = strtolower(trim((string)($diagItem['level'] ?? 'verde')));
                  $diagMeta = (array)($semaforoMetaByLevel[$diagLevel] ?? $semaforoMetaByLevel['verde']);
                  ?>
                  <tr class="<?php echo $h((string)($diagMeta['row'] ?? '')); ?>">
                    <td><?php echo $h((string)($diagItem['label'] ?? 'Control')); ?></td>
                    <td class="fw-semibold"><?php echo $h((string)($diagMeta['label'] ?? strtoupper($diagLevel))); ?></td>
                    <td><?php echo $h((string)($diagItem['detail'] ?? '')); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php foreach ((array)($notasDiagnostic['paragraphs'] ?? []) as $paragraph): ?>
            <p class="small mb-2"><?php echo $h((string)$paragraph); ?></p>
          <?php endforeach; ?>
        </div>
      </div>
      <?php if ((int)($pendingCuentaPerfilCount ?? 0) > 0): ?>
        <div class="card shadow-sm mt-3 mb-3 screen-only">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
              <div class="fw-semibold">Cuentas pendientes en matriz NIIF/Gerencial</div>
              <a
                class="btn btn-outline-primary btn-sm"
                href="<?php echo $h($url('finanzas/config/cuentas-perfil')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>"
              >Abrir matriz cuentas</a>
            </div>
            <div class="small text-muted mb-2">
              Pendientes detectadas: <?php echo (int)$pendingCuentaPerfilCount; ?>. Muestra rapida (primeras <?php echo count((array)($pendingCuentaPerfilRows ?? [])); ?>).
            </div>
            <?php if ((array)($pendingCuentaPerfilRows ?? []) !== []): ?>
              <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                  <thead>
                    <tr>
                      <th>Cuenta mayor</th>
                      <th>Cuenta auxiliar</th>
                      <th>Nombre</th>
                      <th>NIIF</th>
                      <th>Gerencial</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ((array)$pendingCuentaPerfilRows as $pendingRow): ?>
                      <tr>
                        <td><?php echo $h((string)($pendingRow['cuenta_mayor'] ?? '')); ?></td>
                        <td><?php echo $h((string)($pendingRow['cuenta_aux'] ?? '')); ?></td>
                        <td><?php echo $h((string)($pendingRow['nombre'] ?? '')); ?></td>
                        <td><?php echo ((int)($pendingRow['aplica_niif'] ?? 2) === 2) ? 'Pendiente' : (((int)($pendingRow['aplica_niif'] ?? 0) === 1) ? 'Incluye' : 'Excluye'); ?></td>
                        <td><?php echo ((int)($pendingRow['aplica_gerencial'] ?? 2) === 2) ? 'Pendiente' : (((int)($pendingRow['aplica_gerencial'] ?? 0) === 1) ? 'Incluye' : 'Excluye'); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

</div></details>
</section>
      <?php endif; ?>
    <?php endif; ?>

    <?php if ($selectedModule === 'indicadores'): ?>
      <?php require __DIR__.'/indicadores_rubros.php'; ?>
      <?php require __DIR__.'/indicadores_metas_catalogo.php'; ?>
      <div id="indicadores-standard-content">
      <?php if(isset($indicadoresReport['period_indicators'])) require __DIR__.'/indicadores_periodos.php'; ?>
      <?php if(isset($indicadoresReport['roe_cutoff'])): ?>
        <details class="mb-3" data-indicator-rubro="rentabilidad" data-indicator-details <?php echo $isPrintView?'open':''; ?> <?php echo !$isPrintView&&$activeIndicatorRubro!=='rentabilidad'?'hidden':''; ?>><summary class="border rounded p-3 fw-semibold">ROE: resumen y detalle de conciliación de los promedios</summary>
        <?php require __DIR__.'/roe_corte.php'; ?>
        </details>
      <?php endif; ?>
      <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Indicadores</div><div class="h5 mb-0"><?php echo (int)($indicadoresSummary['indicadores'] ?? 0); ?></div></div></div></div>
        <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small"><?php echo isset($indicadoresReport['period_indicators'])?'Con valor al corte':'Con valor anual'; ?></div><div class="h5 mb-0"><?php echo (int)($indicadoresSummary['con_valor'] ?? 0); ?></div></div></div></div>
        <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Sin valor</div><div class="h5 mb-0"><?php echo (int)($indicadoresSummary['sin_valor'] ?? 0); ?></div></div></div></div>
        <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Con meta</div><div class="h5 mb-0"><?php echo (int)($indicadoresSummary['con_meta'] ?? 0); ?></div></div></div></div>
      </div>

      <div class="alert alert-info mb-3">
        <strong><?php echo $h($indicadoresHeadline); ?></strong>
      </div>

      <?php if ($indicadoresViewTab === 'graficos' && !isset($indicadoresReport['period_indicators'])): ?>
      <div id="graficos-indicadores" class="card shadow-sm mb-3 screen-only">
        <div class="card-body">
          <h2 class="h4 mb-2 text-primary fw-bold border-start border-4 border-primary ps-3 py-1 bg-light rounded-end">Graficas por indicador (mensual y anual)</h2>
          <p class="small text-muted mb-3">
            Selecciona un indicador para ver comparacion mensual (<?php echo (int)$selectedYear; ?> vs <?php echo (int)$selectedCompareYear; ?>) y comparacion anual del corte actual.
          </p>
          <?php if (($indicadoresChartConsistencySummary['checked'] ?? 0) > 0): ?>
            <div class="alert <?php echo (($indicadoresChartConsistencySummary['diff'] ?? 0) > 0) ? 'alert-warning' : 'alert-success'; ?> py-2 small">
              <strong>Control consistencia anual vs corte mensual:</strong>
              revisados <?php echo (int)$indicadoresChartConsistencySummary['checked']; ?> |
              consistentes <?php echo (int)$indicadoresChartConsistencySummary['ok']; ?> |
              con diferencia <?php echo (int)$indicadoresChartConsistencySummary['diff']; ?>.
              <?php if (($indicadoresChartConsistencySummary['diff'] ?? 0) > 0): ?>
                <div class="mt-1">
                  <?php
                  $consistencyDiffNames = [];
                  foreach ((array)$indicadoresChartConsistencyRows as $consistencyRow) {
                    if (!is_array($consistencyRow) || !empty($consistencyRow['ok'])) {
                      continue;
                    }
                    $consistencyDiffNames[] = trim((string)($consistencyRow['label'] ?? ''))
                      . ' (' . trim((string)($consistencyRow['code'] ?? '')) . ')';
                  }
                  echo $h(implode(' | ', $consistencyDiffNames));
                  ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>
          <?php if (($indicadoresChartMonthlyCoverage['without_monthly'] ?? 0) > 0): ?>
            <div class="alert alert-warning py-2 small">
              <strong>Control de serie mensual:</strong>
              Faltan datos reales en <?php echo (int)$indicadoresChartMonthlyCoverage['without_monthly']; ?> de <?php echo (int)$indicadoresChartMonthlyCoverage['total']; ?> indicadores.
              <div class="mt-1">
                <?php
                $missingNames = [];
                foreach ((array)$indicadoresChartMissingMonthly as $missingRow) {
                  if (!is_array($missingRow)) {
                    continue;
                  }
                  $missingNames[] = trim((string)($missingRow['label'] ?? '')) . ' (' . trim((string)($missingRow['code'] ?? '')) . ')';
                }
                echo $h(implode(' | ', $missingNames));
                ?>
              </div>
            </div>
          <?php endif; ?>
          <?php if ($indicadoresChartCatalog === []): ?>
            <div class="text-muted">No hay indicadores disponibles para graficar en este corte.</div>
          <?php else: ?>
            <div class="row g-3 align-items-end mb-3">
              <div class="col-lg-6">
                <label for="indicadores-chart-selector" class="form-label small mb-1">Indicador</label>
                <select id="indicadores-chart-selector" class="form-select form-select-sm">
                  <?php foreach ($indicadoresChartCatalog as $indicatorCode => $chartMeta): ?>
                    <option value="<?php echo $h((string)$indicatorCode); ?>" <?php echo ((string)$indicatorCode === (string)$indicadoresChartDefaultCode) ? 'selected' : ''; ?>>
                      <?php echo $h((string)($chartMeta['label'] ?? $indicatorCode)); ?> (<?php echo $h((string)$indicatorCode); ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-lg-6">
                <div id="indicadores-chart-context" class="small text-muted border rounded p-2 bg-light">
                  Categoria y unidad del indicador seleccionado.
                </div>
              </div>
            </div>
            <div class="row g-3">
              <div class="col-lg-8">
                <div class="border rounded p-2 h-100">
                  <div class="small fw-semibold mb-2">Comparacion mensual</div>
                  <div style="height: 320px;">
                    <canvas id="indicadores-monthly-chart"></canvas>
                  </div>
                  <div id="indicadores-monthly-values" class="small text-muted mt-2"></div>
                </div>
              </div>
              <div class="col-lg-4">
                <div class="border rounded p-2 h-100">
                  <div class="small fw-semibold mb-2">Comparacion anual (corte)</div>
                  <div style="height: 320px;">
                    <canvas id="indicadores-annual-chart"></canvas>
                  </div>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($indicadoresViewTab === 'anuales'): ?>
      <div class="card shadow-sm mb-3 screen-only">
        <div class="card-body">
          <h2 class="h4 mb-2 text-primary fw-bold border-start border-4 border-primary ps-3 py-1 bg-light rounded-end">Indicadores por grupo (validacion integral)</h2>
          <p class="small text-muted mb-3">
            Cada categoria combina resultado numerico con lectura academica: definicion, que mide, interpretacion y semaforo de advertencia.
          </p>
          <?php
          $indicadoresPerfilActivo = strtolower(trim((string)$selectedIncomeProfile)) === 'gerencial' ? 'Gerencial' : 'NIIF';
          $indicadoresFuenteUtilidadOp = 'UTIL_OP -> UTILIDAD_OPERACIONAL -> EBIT -> C_UTILIDAD_OPERACIONAL -> C_EBIT';
          $indicadoresFuenteUtilidadNeta = 'UTIL_NETA -> UTILIDAD_NETA -> GANANCIA_NETA -> C_UTILIDAD_NETA -> C_GANANCIA_NETA';
          ?>
          <details class="mb-3" data-indicator-details <?php echo $isPrintView?'open':''; ?>><summary class="small fw-semibold">Perfil y fuentes de utilidad</summary>
          <div class="alert alert-info small py-2 mt-2 mb-0">
            <div><strong>Perfil activo:</strong> <?php echo $h($indicadoresPerfilActivo); ?></div>
            <div><strong>Fuente utilidad operacional:</strong> <?php echo $h($indicadoresFuenteUtilidadOp); ?></div>
            <div><strong>Fuente utilidad neta:</strong> <?php echo $h($indicadoresFuenteUtilidadNeta); ?></div>
          </div>
          </details>
          <?php if(!isset($indicadoresReport['period_indicators'])): ?>
          <div class="row g-2 align-items-end mb-3">
            <div class="col-md-4 col-lg-3">
              <label for="indicadores-ajuste-filtro" class="form-label small mb-1">Filtro de ajuste mensual</label>
              <select id="indicadores-ajuste-filtro" class="form-select form-select-sm">
                <option value="all" selected>Todos (por defecto)</option>
                <option value="adjusted">Ajustados Mes</option>
                <option value="not_adjusted">No ajustados</option>
              </select>
            </div>
          </div>
          <?php endif; ?>
          <?php if ($indicadoresGroupedRows === []): ?>
            <div class="text-muted">No hay indicadores disponibles para los filtros actuales.</div>
          <?php else: ?>
            <div id="indicadoresGrupoAccordion">
              <?php $indicGroupIndex = 0; ?>
              <?php foreach ($indicadoresGroupedRows as $indicCategory => $groupRows): ?>
                <?php
                $indicGroupIndex++;
                $headingId = 'indicGroupHeading' . $indicGroupIndex;
                $collapseId = 'indicGroupCollapse' . $indicGroupIndex;
                $isOpen = $indicGroupIndex === 1;
                $rubroKey=$indicatorRubroKey($indicCategory);
                $categoryDiag = (array)($indicadoresCategoryDiagnostics[(string)$indicCategory] ?? []);
                $categoryAcademic = isset($categoryDiag['academic']) && is_array($categoryDiag['academic'])
                  ? (array)$categoryDiag['academic']
                  : $resolveIndicadoresCategoryAcademic((string)$indicCategory);
                $categoryTotals = isset($categoryDiag['totals']) && is_array($categoryDiag['totals']) ? (array)$categoryDiag['totals'] : ['success' => 0, 'warning' => 0, 'danger' => 0, 'secondary' => 0];
                $categoryWorstLevel = strtolower(trim((string)($categoryDiag['worst_level'] ?? 'secondary')));
                $categoryWorstLabel = match ($categoryWorstLevel) {
                  'success' => 'Verde',
                  'warning' => 'Amarillo',
                  'danger' => 'Rojo',
                  default => 'Sin base',
                };
                $categoryWorstClass = in_array($categoryWorstLevel, ['success', 'warning', 'danger', 'secondary'], true) ? $categoryWorstLevel : 'secondary';
                ?>
                <div class="border rounded mb-2 p-3" id="indic-rubro-panel-<?php echo $h($rubroKey); ?>" role="tabpanel" aria-labelledby="indic-rubro-tab-<?php echo $h($rubroKey); ?>" tabindex="0" data-indicator-rubro-panel="<?php echo $h($rubroKey); ?>" <?php echo !$isPrintView&&$activeIndicatorRubro!==$rubroKey?'hidden':''; ?>>
                  <h2 class="h5 d-flex flex-wrap align-items-center gap-2 indicator-rubro-heading" id="<?php echo $h($headingId); ?>">
                      <span class="fs-5 fw-bold text-dark"><?php echo $h((string)$indicCategory); ?></span>&nbsp;
                      <span class="text-muted me-2">(<?php echo (int)count($groupRows); ?> indicadores)</span>
                      <span class="badge text-bg-<?php echo $h($categoryWorstClass); ?>">Semaforo: <?php echo $h($categoryWorstLabel); ?></span>
                  </h2>
                  <div
                    id="<?php echo $h($collapseId); ?>"
                    aria-labelledby="<?php echo $h($headingId); ?>"
                  >
                    <div>
                      <?php if(in_array('DIAS_CARTERA',array_column($groupRows,'codigo'),true))require __DIR__.'/indicadores_cartera_revision.php'; ?>
                      <details class="mb-3" data-indicator-details <?php echo $isPrintView?'open':''; ?>><summary class="small fw-semibold">Academia del rubro: <?php echo $h((string)$indicCategory); ?></summary>
                      <div class="alert alert-light border small mt-2 mb-0">
                        <div class="mb-1"><strong>Definicion del bloque:</strong> <?php echo $h((string)($categoryAcademic['factor_definition'] ?? 'N/A')); ?></div>
                        <div class="mb-1"><strong>Que mide:</strong> <?php echo $h((string)($categoryAcademic['what_measures'] ?? 'N/A')); ?></div>
                        <div class="mb-1"><strong>Como interpretar:</strong> <?php echo $h((string)($categoryAcademic['interpretation_base'] ?? 'N/A')); ?></div>
                        <div class="mb-1"><strong>Semaforo de referencia:</strong> <?php echo $h((string)($categoryAcademic['semaforo_guide'] ?? 'N/A')); ?></div>
                        <div>
                          <strong>Conteo del bloque:</strong>
                          Verde <?php echo (int)($categoryTotals['success'] ?? 0); ?> |
                          Amarillo <?php echo (int)($categoryTotals['warning'] ?? 0); ?> |
                          Rojo <?php echo (int)($categoryTotals['danger'] ?? 0); ?> |
                          Sin base <?php echo (int)($categoryTotals['secondary'] ?? 0); ?>.
                        </div>
                      </div>
                      </details>
                      <div class="table-responsive">
                        <table class="table table-sm table-striped align-middle mb-0">
                          <thead class="table-light">
                            <tr>
                              <th style="min-width:200px;">Indicador</th>
                              <th style="min-width:200px;">Formula</th>
                              <th style="min-width:200px;">Variables (<?php echo (int)$selectedYear; ?> / <?php echo (int)$selectedCompareYear; ?>)</th>
                              <th style="min-width:150px;">Resultado (<?php echo (int)$selectedYear; ?> / <?php echo (int)$selectedCompareYear; ?>)</th>
                              <th style="min-width:150px;">Objetivo</th>
                              <th style="min-width:120px;">% Cumpl.</th>
                              <th style="min-width:130px;">Estado</th>
                              <th style="min-width:180px;">Lectura academica</th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php foreach ($groupRows as $groupRow): ?>
                              <?php
                              $gCode = strtoupper(trim((string)($groupRow['codigo'] ?? '')));
                              $gName = trim((string)($groupRow['nombre'] ?? $gCode));
                              $gFormula = trim((string)($groupRow['_formula_clean'] ?? ''));
                              $gUnit = (string)($groupRow['unidad'] ?? '');
                              $gResult = $groupRow['_result_value'] ?? null;
                              $gResultOriginal = array_key_exists('_result_value_original', $groupRow) && is_numeric((string)$groupRow['_result_value_original'])
                                ? (float)$groupRow['_result_value_original']
                                : null;
                              $gShowRawAlongside = !empty($groupRow['_monthly_adjusted'])
                                && $gResultOriginal !== null
                                && is_numeric((string)$gResult)
                                && abs(((float)$gResult) - $gResultOriginal) > 0.000001;
                              $gGoal = $groupRow['_goal_value'] ?? null;
                              $gGoalSource = trim((string)($groupRow['_goal_source'] ?? ''));
                              $gDirection = $resolveIndicadorGoalDirection($groupRow);
                              $gPolicyTolerance = (isset($groupRow['_policy_warning_tolerance_pct']) && is_numeric($groupRow['_policy_warning_tolerance_pct'])) ? (float)$groupRow['_policy_warning_tolerance_pct'] : 10.0;
                              $gThresholdStatus = $buildThresholdStatus(
                                is_numeric((string)$gResult) ? (float)$gResult : null,
                                (string)($groupRow['codigo'] ?? ''),
                                (string)$gUnit,
                                $indicadoresHealthThresholds,
                                is_numeric((string)$gGoal) ? (float)$gGoal : null,
                                $gPolicyTolerance,
                                $gDirection
                              );
                              $gCompliance = $groupRow['_compliance_pct'] ?? null;
                              $gRoeCutoff = in_array($gCode, ['ROE', 'RETORNO_PATRIMONIO'], true) && isset($indicadoresReport['roe_cutoff']);
                              $gPeriodMetric=$indicadoresReport['period_indicators'][$gCode]??null;
                              if (($gRoeCutoff || !empty($gPeriodMetric['mixed'])) && $selectedMonth < 12) {
                                $gThresholdStatus = ['level'=>'secondary','label'=>'Sin meta comparable','focus'=>'Acumulado parcial: no se califica contra una meta anual.'];
                              }
                              if(!empty($gPeriodMetric['validation_pending'])){$gThresholdStatus=['level'=>'secondary','label'=>'Pendiente de validar','focus'=>$gPeriodMetric['cut']['reason']];$gCompliance=null;$gShowRawAlongside=false;}
                              $gStatusLabel = trim((string)($groupRow['_status_label'] ?? 'Sin meta'));
                              $gStatusClass = trim((string)($groupRow['_status_class'] ?? 'secondary'));
                              $gVariables = isset($groupRow['_variables']) && is_array($groupRow['_variables']) ? $groupRow['_variables'] : [];
                              $gVariablesCompare = isset($groupRow['_variables_compare']) && is_array($groupRow['_variables_compare']) ? $groupRow['_variables_compare'] : [];
                              $gFormulaTokens = $extractIndicadorFormulaTokens(strtoupper((string)$gFormula));
                              $gAllowedVarCodes = [];
                              foreach ($gFormulaTokens as $tokenItem) {
                                $safeToken = strtoupper(trim((string)$tokenItem));
                                if ($safeToken !== '' && preg_match('/^[A-Z_][A-Z0-9_]*$/', $safeToken) === 1) {
                                  $gAllowedVarCodes[$safeToken] = true;
                                }
                              }
                              if ($gAllowedVarCodes !== []) {
                                $gVariables = array_values(array_filter($gVariables, static function ($row) use ($gAllowedVarCodes): bool {
                                  $code = strtoupper(trim((string)($row['codigo'] ?? '')));
                                  return $code !== '' && isset($gAllowedVarCodes[$code]);
                                }));
                                $gVariablesCompare = array_values(array_filter($gVariablesCompare, static function ($row) use ($gAllowedVarCodes): bool {
                                  $code = strtoupper(trim((string)($row['codigo'] ?? '')));
                                  return $code !== '' && isset($gAllowedVarCodes[$code]);
                                }));
                              }
                              $gVariablesByCode = [];
                              foreach ($gVariables as $tmpVar) {
                                $tmpCode = strtoupper(trim((string)($tmpVar['codigo'] ?? '')));
                                if ($tmpCode === '') {
                                  continue;
                                }
                                $tmpVal = $tmpVar['valor'] ?? null;
                                if (is_numeric((string)$tmpVal)) {
                                  $gVariablesByCode[$tmpCode] = (float)$tmpVal;
                                }
                              }
                              $gVariablesCompareByCode = [];
                              foreach ($gVariablesCompare as $tmpVar) {
                                $tmpCode = strtoupper(trim((string)($tmpVar['codigo'] ?? '')));
                                if ($tmpCode === '') {
                                  continue;
                                }
                                $tmpVal = $tmpVar['valor'] ?? null;
                                if (is_numeric((string)$tmpVal)) {
                                  $gVariablesCompareByCode[$tmpCode] = (float)$tmpVal;
                                }
                              }
                              $gCompareValue = array_key_exists('_compare_value', $groupRow) && is_numeric($groupRow['_compare_value']) ? (float)$groupRow['_compare_value'] : null;
                              $gVarAbs = array_key_exists('_var_abs', $groupRow) && is_numeric($groupRow['_var_abs']) ? (float)$groupRow['_var_abs'] : null;
                              $gVarPct = array_key_exists('_var_pct', $groupRow) && is_numeric($groupRow['_var_pct']) ? (float)$groupRow['_var_pct'] : null;
                              $gSemaforoLabel = trim((string)($groupRow['_semaforo_label'] ?? $gStatusLabel));
                              $gSemaforoWarning = trim((string)($groupRow['_semaforo_warning'] ?? ''));
                              $gAcademicFactorDefinition = trim((string)($groupRow['_academic_factor_definition'] ?? ''));
                              $gAcademicWhatMeasures = trim((string)($groupRow['_academic_what_measures'] ?? ''));
                              $gAcademicInterpretation = trim((string)($groupRow['_academic_interpretation'] ?? ''));
                              $gAcademicSemaforoGuide = trim((string)($groupRow['_academic_semaforo_guide'] ?? ''));
                              $gIsValueGeneration = !empty($groupRow['_value_generation']);
                              $gIsInternalCollection = in_array($gCode, ['EFECTIVIDAD_RECAUDO_PCT', 'COBERTURA_RECAUDO_CARTERA_PCT', 'SALDO_CARTERA_SOBRE_FACTURACION_PCT'], true);
                              $gMethodRows = isset($groupRow['_methodology_rows']) && is_array($groupRow['_methodology_rows']) ? (array)$groupRow['_methodology_rows'] : [];
                              $gMethodProxy = !empty($groupRow['_is_method_proxy']);
                              $gPolicyNote = trim((string)($groupRow['_policy_note'] ?? ''));
                              $gVarAbsText = 'N/A';
                              if ($gVarAbs !== null) {
                                if (strtolower($gUnit) === '%') {
                                  $gVarAbsText = number_format($gVarAbs, 2, ',', '.') . ' pp';
                                } elseif (strtolower($gUnit) === 'cop') {
                                  $gVarAbsText = $formatMoney($gVarAbs);
                                } else {
                                  $gVarAbsText = number_format($gVarAbs, 2, ',', '.');
                                }
                              }
                              ?>
                              <tr data-adjusted-month="<?php echo !empty($groupRow['_monthly_adjusted']) ? '1' : '0'; ?>">
                                <td>
                                  <div class="fw-semibold"><?php echo $h($gName); ?></div>
                                  <?php $indicatorTerminology=\App\Services\IndicatorTerminologyService::describe($gCode,$gUnit);require __DIR__.'/indicator_terminology.php'; ?>
                                  <code><?php echo $h($gCode); ?></code>
                                  <?php if ($gIsValueGeneration): ?>
                                    <span class="badge text-bg-primary ms-1">Generacion de valor</span>
                                  <?php endif; ?>
                                  <?php if ($gIsInternalCollection): ?>
                                    <span class="badge text-bg-info ms-1">Interno</span>
                                  <?php endif; ?>
                                  <?php if ($gMethodRows !== []): ?>
                                    <span class="badge text-bg-secondary ms-1"><?php echo $h($groupRow['_period_method_label']??($gRoeCutoff ? 'Método: enero–corte' : ($gMethodProxy ? 'Metodo: Proxy' : 'Metodo: 12M'))); ?></span>
                                  <?php endif; ?>
                                  <?php if (!empty($groupRow['_monthly_adjusted'])): ?>
                                    <span class="badge text-bg-primary ms-1">Ajustado Mes</span>
                                  <?php endif; ?>
                                </td>
                                <td><code><?php echo $h($gFormula !== '' ? $gFormula : 'Sin formula'); ?></code></td>
                                <td>
                                  <details data-indicator-details <?php echo $isPrintView?'open':''; ?>><summary class="small fw-semibold">Ver cifras y cálculo</summary><div class="mt-2">
                                  <div class="small mb-1"><strong><?php echo (int)$selectedYear; ?>:</strong></div>
                                  <?php if ($gVariables === []): ?>
                                    <div class="small text-muted mb-2">Sin variables detectadas</div>
                                  <?php else: ?>
                                    <?php foreach ($gVariables as $varItem): ?>
                                      <?php $varUnit = trim((string)($varItem['unidad'] ?? '')); ?>
                                      <?php
                                      $varCode = (string)($varItem['codigo'] ?? '');
                                      $varValueDisplay = $varItem['valor'] ?? null;
                                      if (
                                        $gPeriodMetric===null && $gCode === 'MARGEN_BRUTO'
                                        && strtoupper(trim($varCode)) === 'C_UTILIDAD_BRUTA'
                                        && strtolower(trim($gUnit)) === '%'
                                        && is_numeric((string)$gResult)
                                        && isset($gVariablesByCode['C_INGRESOS_TOTALES'])
                                      ) {
                                        $varValueDisplay = round(((float)$gVariablesByCode['C_INGRESOS_TOTALES'] * ((float)$gResult / 100.0)), 2);
                                      }
                                      $traceLines = $gPeriodMetric!==null ? ['Detalle de este período en Origen de las cifras del corte actual, en el selector de indicadores.'] : $resolveComponentTraceLines($varCode, $indicadoresComponentByCode);
                                      if ($gPeriodMetric===null && strtoupper(trim($varCode)) === 'C_PASIVO_CORRIENTE' && $traceLines !== []) {
                                        $traceLines = ['BALANCE prefijos 21,22,23,24,25,28 (resumen operativo)'];
                                      }
                                      ?>
                                      <div class="small mb-1">
                                        <code><?php echo $h($varCode); ?></code>
                                        =
                                        <strong><?php echo $h($formatIndicadorConUnidad($varValueDisplay, $varUnit)); ?></strong>
                                        <span class="text-muted">(<?php echo $h((string)($varItem['origen'] ?? '')); ?>)</span>
                                        <?php if ($traceLines !== []): ?>
                                          <?php foreach ($traceLines as $traceLine): ?>
                                            <div class="text-muted">Fuente: <?php echo $h($traceLine); ?></div>
                                          <?php endforeach; ?>
                                        <?php endif; ?>
                                      </div>
                                    <?php endforeach; ?>
                                  <?php endif; ?>
                                  <?php if ($gVariablesCompare !== []): ?>
                                    <hr class="my-2">
                                    <div class="small mb-1"><strong><?php echo (int)$selectedCompareYear; ?>:</strong></div>
                                    <?php foreach ($gVariablesCompare as $varItem): ?>
                                      <?php $varUnit = trim((string)($varItem['unidad'] ?? '')); ?>
                                      <?php
                                      $varCode = (string)($varItem['codigo'] ?? '');
                                      $varValueDisplay = $varItem['valor'] ?? null;
                                      if (
                                        $gPeriodMetric===null && $gCode === 'MARGEN_BRUTO'
                                        && strtoupper(trim($varCode)) === 'C_UTILIDAD_BRUTA'
                                        && strtolower(trim($gUnit)) === '%'
                                        && $gCompareValue !== null
                                        && isset($gVariablesCompareByCode['C_INGRESOS_TOTALES'])
                                      ) {
                                        $varValueDisplay = round(((float)$gVariablesCompareByCode['C_INGRESOS_TOTALES'] * ((float)$gCompareValue / 100.0)), 2);
                                      }
                                      $traceLines = $gPeriodMetric!==null ? ['Base del mismo período del año anterior; sin reemplazar meses faltantes.'] : $resolveComponentTraceLines($varCode, $indicadoresCompareComponentByCode);
                                      if ($gPeriodMetric===null && strtoupper(trim($varCode)) === 'C_PASIVO_CORRIENTE' && $traceLines !== []) {
                                        $traceLines = ['BALANCE prefijos 21,22,23,24,25,28 (resumen operativo)'];
                                      }
                                      ?>
                                      <div class="small mb-1">
                                        <code><?php echo $h($varCode); ?></code>
                                        =
                                        <strong><?php echo $h($formatIndicadorConUnidad($varValueDisplay, $varUnit)); ?></strong>
                                        <span class="text-muted">(<?php echo $h((string)($varItem['origen'] ?? '')); ?>)</span>
                                        <?php if ($traceLines !== []): ?>
                                          <?php foreach ($traceLines as $traceLine): ?>
                                            <div class="text-muted">Fuente: <?php echo $h($traceLine); ?></div>
                                          <?php endforeach; ?>
                                        <?php endif; ?>
                                      </div>
                                    <?php endforeach; ?>
                                  <?php endif; ?>
                                  <?php if ($gMethodRows !== []): ?>
                                    <hr class="my-2">
                                    <div class="small mb-1"><strong>Metodo de lectura:</strong></div>
                                    <?php foreach ($gMethodRows as $methodItem): ?>
                                      <?php if (!is_array($methodItem)) { continue; } ?>
                                      <div class="small text-muted">
                                        <strong><?php echo $h((string)($methodItem['label'] ?? '')); ?>:</strong>
                                        <?php echo $h((string)($methodItem['value'] ?? '')); ?>
                                      </div>
                                    <?php endforeach; ?>
                                  <?php endif; ?>
                                  </div></details>
                                </td>
                                <td>
                                  <div class="fw-semibold"><?php echo $h(!empty($gPeriodMetric['validation_pending'])&&$gResult===null?'Pendiente de validar':$formatIndicadorConUnidad($gResult, $gUnit)); ?></div>
                                  <?php if(!empty($gPeriodMetric['validation_pending'])&&$gResult!==null): ?><div class="small text-warning-emphasis">Referencia · facturación por conciliar</div><?php endif; ?>
                                  <?php if ($gShowRawAlongside): ?>
                                    <div class="small text-muted">Valor crudo: <?php echo $h($formatIndicadorConUnidad($gResultOriginal, $gUnit)); ?></div>
                                  <?php endif; ?>
                                  <?php if ($gCompareValue !== null): ?>
                                    <div class="small text-muted"><?php echo (int)$selectedCompareYear; ?>: <?php echo $h($formatIndicadorConUnidad($gCompareValue, $gUnit)); ?></div>
                                  <?php endif; ?>
                                  <?php if ($gVarAbs !== null || $gVarPct !== null): ?>
                                    <div class="small text-muted">Var abs.: <?php echo $h($gVarAbsText); ?> | Var %: <?php echo $h($gVarPct !== null ? number_format((float)$gVarPct, 2, ',', '.') . '%' : 'N/A'); ?></div>
                                  <?php endif; ?>
                                </td>
                                <td>
                                  <div class="fw-semibold"><?php echo $h($formatIndicadorConUnidad($gGoal, $gUnit)); ?></div>
                                  <?php $goalReading=\App\Services\IndicatorGoalReadingService::describe($gCode,$gUnit); ?>
                                  <div class="small fw-semibold text-primary"><?php echo $h(match($goalReading['type']){'max'=>'Máximo permitido · menor es mejor','min'=>'Mínimo requerido · mayor es mejor',default=>'Dirección o rango por definir en el plan'}); ?></div>
                                  <details class="small mt-1"><summary>Qué debe mejorar en la fórmula</summary><p><?php echo $h($goalReading['meaning'].' '.$goalReading['actions'].' '.$goalReading['warning']); ?></p><p>Esta cifra es la referencia existente. Consulta el plan vigente y la tendencia en «Cómo vamos frente al objetivo». Los rangos y los hitos se gestionan en el módulo de metas; no se crean ni cambian aquí.</p></details>
                                  <?php if ($gGoalSource !== ''): ?>
                                    <span class="badge text-bg-light border"><?php echo $h($gGoalSource); ?></span>
                                  <?php endif; ?>
                                  <details class="mt-1" data-indicator-details <?php echo $isPrintView?'open':''; ?>><summary class="small">Ver umbrales</summary>
                                  <div class="small text-muted">Banda amarilla: <?php echo $h(number_format((float)$gPolicyTolerance, 2, ',', '.') . '%'); ?></div>
                                  <div class="small text-muted">
                                    Umbral salud: <?php echo $h($buildThresholdReading((string)($groupRow['codigo'] ?? ''), (string)$gUnit, $indicadoresHealthThresholds, $formatThresholdValue, is_numeric((string)$gGoal) ? (float)$gGoal : null, $gPolicyTolerance, $gDirection)); ?>
                                  </div>
                                  <div class="small mt-1">
                                    Calificacion umbral:
                                    <span class="badge text-bg-<?php echo $h((string)($gThresholdStatus['level'] ?? 'secondary')); ?>">
                                      <?php echo $h((string)($gThresholdStatus['label'] ?? 'Sin base')); ?>
                                    </span>
                                  </div>
                                  <div class="small fw-semibold mt-1">
                                    Factor objetivo: <?php echo $h((string)($gThresholdStatus['focus'] ?? 'Sin objetivo definido.')); ?>
                                  </div>
                                  </details>
                                </td>
                                <td class="fw-semibold">
                                  <?php echo $h($gCompliance !== null ? number_format((float)$gCompliance, 2, ',', '.') . '%' : 'N/A'); ?>
                                </td>
                                <td>
                                  <span class="badge text-bg-<?php echo $h($gStatusClass); ?>"><?php echo $h($gStatusLabel); ?></span>
                                  <?php if ($gSemaforoLabel !== ''): ?>
                                    <div class="small mt-1">Semaforo: <strong><?php echo $h($gSemaforoLabel); ?></strong></div>
                                  <?php endif; ?>
                                </td>
                                <td class="small">
                                  <details data-indicator-details <?php echo $isPrintView?'open':''; ?>><summary class="fw-semibold">Interpretación y academia</summary><div class="mt-2">
                                  <div class="mb-1"><strong>Definicion:</strong> <?php echo $h($gAcademicFactorDefinition !== '' ? $gAcademicFactorDefinition : 'N/A'); ?></div>
                                  <div class="mb-1"><strong>Que mide:</strong> <?php echo $h($gAcademicWhatMeasures !== '' ? $gAcademicWhatMeasures : 'N/A'); ?></div>
                                  <div class="mb-1"><strong>Interpretacion:</strong> <?php echo $h($gAcademicInterpretation !== '' ? $gAcademicInterpretation : 'N/A'); ?></div>
                                  <div class="mb-1"><strong>Semaforo:</strong> <?php echo $h($gAcademicSemaforoGuide !== '' ? $gAcademicSemaforoGuide : 'N/A'); ?></div>
                                  <?php if ($gPolicyNote !== ''): ?>
                                    <div class="mb-1"><strong>Politica v1:</strong> <?php echo $h($gPolicyNote); ?></div>
                                  <?php endif; ?>
                                  <?php if ($gSemaforoWarning !== ''): ?>
                                    <div><strong>Advertencia:</strong> <?php echo $h($gSemaforoWarning); ?></div>
                                  <?php endif; ?>
                                  </div></details>
                                </td>
                              </tr>
                            <?php endforeach; ?>
                          </tbody>
                        </table>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>


      <div class="card shadow-sm mb-3 screen-only">
        <div class="card-body">
          <div class="accordion" id="diagnosticoEjecutivoAccordion">
            <div class="accordion-item border-secondary">
              <h2 class="accordion-header" id="headingDiagnosticoEjecutivo">
                <button
                  class="accordion-button collapsed bg-secondary-subtle text-dark fw-semibold"
                  type="button"
                  data-bs-toggle="collapse"
                  data-bs-target="#collapseDiagnosticoEjecutivo"
                  aria-expanded="false"
                  aria-controls="collapseDiagnosticoEjecutivo"
                >
                  Diagnostico ejecutivo: como vamos
                </button>
              </h2>
              <div
                id="collapseDiagnosticoEjecutivo"
                class="accordion-collapse collapse"
                aria-labelledby="headingDiagnosticoEjecutivo"
                data-bs-parent="#diagnosticoEjecutivoAccordion"
              >
                <div class="accordion-body">
                  <div class="row g-3">
                    <div class="col-lg-4">
                      <div class="border rounded p-3 h-100">
                        <h3 class="h6 text-danger mb-2">Riesgos prioritarios</h3>
                        <ul class="mb-0 small">
                          <?php foreach ($indicadoresRisks as $item): ?>
                            <li><?php echo $h((string)($item['nombre'] ?? '')); ?>: <?php echo $h((string)($item['lectura'] ?? '')); ?></li>
                          <?php endforeach; ?>
                          <?php if ($indicadoresRisks === []): ?>
                            <li class="text-muted">No se detectan riesgos criticos en este corte.</li>
                          <?php endif; ?>
                        </ul>
                      </div>
                    </div>
                    <div class="col-lg-4">
                      <div class="border rounded p-3 h-100">
                        <h3 class="h6 text-success mb-2">Fortalezas</h3>
                        <ul class="mb-0 small">
                          <?php foreach ($indicadoresStrengths as $item): ?>
                            <li><?php echo $h((string)($item['nombre'] ?? '')); ?>: <?php echo $h((string)($item['lectura'] ?? '')); ?></li>
                          <?php endforeach; ?>
                          <?php if ($indicadoresStrengths === []): ?>
                            <li class="text-muted">Sin fortalezas destacadas en este corte.</li>
                          <?php endif; ?>
                        </ul>
                      </div>
                    </div>
                    <div class="col-lg-4">
                      <div class="border rounded p-3 h-100">
                        <h3 class="h6 text-primary mb-2">Plan sugerido (90 dias)</h3>
                        <ul class="mb-0 small">
                          <?php foreach ($indicadoresPriorities as $priority): ?>
                            <li><strong><?php echo $h((string)($priority['titulo'] ?? '')); ?></strong>: <?php echo $h((string)($priority['detalle'] ?? '')); ?></li>
                          <?php endforeach; ?>
                          <?php if ($indicadoresPriorities === []): ?>
                            <li class="text-muted">Sin prioridades sugeridas para este corte.</li>
                          <?php endif; ?>
                        </ul>
                      </div>
                    </div>
                    <div class="col-12">
                      <div class="border rounded p-3">
                        <h3 class="h6 text-danger mb-2">Alertas tempranas</h3>
                        <ul class="mb-0 small">
                          <?php foreach ($indicadoresEarlyAlerts as $earlyAlert): ?>
                            <li>
                              <strong><?php echo $h((string)($earlyAlert['titulo'] ?? 'Alerta')); ?>:</strong>
                              <?php echo $h((string)($earlyAlert['detalle'] ?? '')); ?>
                            </li>
                          <?php endforeach; ?>
                          <?php if ($indicadoresEarlyAlerts === []): ?>
                            <li class="text-muted">Sin alertas tempranas activas en este corte.</li>
                          <?php endif; ?>
                        </ul>
                      </div>
                    </div>
                  </div>
                  <?php if ($indicadoresObservations !== []): ?>
                    <hr class="my-3">
                    <h3 class="h6 text-warning-emphasis mb-2">Observaciones</h3>
                    <ul class="mb-0 small">
                      <?php foreach ($indicadoresObservations as $obs): ?>
                        <li><?php echo $h((string)($obs['nombre'] ?? '')); ?>: <?php echo $h((string)($obs['lectura'] ?? '')); ?></li>
                      <?php endforeach; ?>
                    </ul>
                  <?php endif; ?>
                  <hr class="my-3">
                  <div class="border rounded p-3">
                    <h3 class="h6 text-dark mb-3">Concepto por grupo</h3>
                    <?php if ($indicadoresGroupConcepts !== []): ?>
                      <ul class="nav nav-tabs mb-3" role="tablist">
                        <?php foreach ($indicadoresGroupConcepts as $groupIndex => $groupConcept): ?>
                          <?php
                          $groupCategory = trim((string)($groupConcept['categoria'] ?? 'Grupo'));
                          $groupSlug = strtolower((string)preg_replace('/[^a-z0-9]+/i', '-', $groupCategory));
                          $groupSlug = trim($groupSlug, '-');
                          if ($groupSlug === '') {
                            $groupSlug = 'grupo-' . (string)$groupIndex;
                          }
                          $groupTabId = 'diag-group-tab-' . $groupSlug . '-' . (string)$groupIndex;
                          $groupPaneId = 'diag-group-pane-' . $groupSlug . '-' . (string)$groupIndex;
                          $groupIsActive = $groupIndex === 0;
                          ?>
                          <li class="nav-item" role="presentation">
                            <button class="nav-link <?php echo $groupIsActive ? 'active' : ''; ?>" id="<?php echo $h($groupTabId); ?>" data-bs-toggle="tab" data-bs-target="#<?php echo $h($groupPaneId); ?>" type="button" role="tab" aria-controls="<?php echo $h($groupPaneId); ?>" aria-selected="<?php echo $groupIsActive ? 'true' : 'false'; ?>">
                              <?php echo $h($groupCategory); ?>
                            </button>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                      <div class="tab-content">
                        <?php foreach ($indicadoresGroupConcepts as $groupIndex => $groupConcept): ?>
                          <?php
                          $groupCategory = trim((string)($groupConcept['categoria'] ?? 'Grupo'));
                          $groupSlug = strtolower((string)preg_replace('/[^a-z0-9]+/i', '-', $groupCategory));
                          $groupSlug = trim($groupSlug, '-');
                          if ($groupSlug === '') {
                            $groupSlug = 'grupo-' . (string)$groupIndex;
                          }
                          $groupTabId = 'diag-group-tab-' . $groupSlug . '-' . (string)$groupIndex;
                          $groupPaneId = 'diag-group-pane-' . $groupSlug . '-' . (string)$groupIndex;
                          $groupCards = isset($indicadoresGroupCardsByCategory[$groupCategory]) && is_array($indicadoresGroupCardsByCategory[$groupCategory])
                            ? (array)$indicadoresGroupCardsByCategory[$groupCategory]
                            : [];
                          $groupIsActive = $groupIndex === 0;
                          ?>
                          <div class="tab-pane fade <?php echo $groupIsActive ? 'show active' : ''; ?>" id="<?php echo $h($groupPaneId); ?>" role="tabpanel" aria-labelledby="<?php echo $h($groupTabId); ?>" tabindex="0">
                            <div class="small mb-2">
                              <strong><?php echo $h($groupCategory); ?></strong>
                              (<?php echo $h((string)($groupConcept['semaforo'] ?? 'Sin base')); ?>):
                              <?php echo $h((string)($groupConcept['concepto'] ?? '')); ?>
                            </div>
                            <div class="table-responsive">
                              <table class="table table-sm align-middle mb-2">
                                <thead>
                                  <tr>
                                    <th>Indicador</th>
                                    <th>Meta interna</th>
                                    <th>Umbral salud</th>
                                  </tr>
                                </thead>
                                <tbody>
                                  <?php foreach ($groupCards as $card): ?>
                                    <tr>
                                      <td><?php echo $h((string)($card['nombre'] ?? $card['codigo'] ?? 'Indicador')); ?></td>
                                      <td><?php echo $h((string)($card['meta_label'] ?? 'N/A')); ?></td>
                                      <td class="small"><?php echo $h((string)($card['umbral_label'] ?? 'Default corporativo por tipo de indicador.')); ?></td>
                                    </tr>
                                  <?php endforeach; ?>
                                  <?php if ($groupCards === []): ?>
                                    <tr><td colspan="3" class="text-muted small">Sin indicadores con lectura disponible en este grupo.</td></tr>
                                  <?php endif; ?>
                                </tbody>
                              </table>
                            </div>
                            <div class="small">
                              <strong>Comentario del grupo:</strong>
                              Salud: <?php echo $h((string)($groupConcept['salud'] ?? 'Sin base')); ?>.
                              Tendencia: <?php echo $h((string)($groupConcept['tendencia'] ?? 'Sin base')); ?>.
                              <?php if (trim((string)($groupConcept['alerta_clave'] ?? '')) !== ''): ?>
                                Alerta clave: <?php echo $h((string)$groupConcept['alerta_clave']); ?>.
                              <?php endif; ?>
                            </div>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    <?php else: ?>
                      <div class="small text-muted">No hay suficiente base para emitir concepto por grupo.</div>
                    <?php endif; ?>
                  </div>
                  <hr class="my-3">
                  <div class="border rounded p-3 mb-2">
                    <h3 class="h6 mb-2">Lectura ejecutiva (3 capas)</h3>
                    <div class="small"><strong>Salud financiera:</strong> <?php echo $h((string)($indicadoresExecutiveReading['salud'] ?? 'Sin base')); ?></div>
                    <div class="small"><strong>Disciplina de meta:</strong> <?php echo $h((string)($indicadoresExecutiveReading['meta'] ?? 'Sin base')); ?></div>
                    <div class="small"><strong>Tendencia:</strong> <?php echo $h((string)($indicadoresExecutiveReading['tendencia'] ?? 'Sin base')); ?></div>
                  </div>
                  <div class="alert alert-secondary py-2 mb-0">
                    <strong>Consolidado ejecutivo:</strong> <?php echo $h($indicadoresConsolidatedConcept); ?>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>

        </div><!-- indicadores-standard-content -->
        <?php endif; ?>

  </main>
  <script src="<?php echo $h($url('finanzas/estados-financieros')); ?>?recurso=bootstrap-js&amp;v=5.3.3"></script>
  <script src="<?php echo $h($url('finanzas/estados-financieros')); ?>?recurso=chart-js&amp;v=4.4.3"></script>
  <?php if($selectedModule==='indicadores'): ?><script src="<?php echo $h($url('finanzas/estados-financieros')); ?>?recurso=indicator-goals-js&amp;v=20261202-terminologia"></script><script src="<?php echo $h($url('finanzas/estados-financieros')); ?>?recurso=indicator-goal-tracking-js&amp;v=20261202-cartera-calendario"></script><?php endif; ?>
  <script>
    (function () {
      <?php if(isset($indicadoresReport['period_indicators'])) require __DIR__.'/indicadores_periodos_script.php'; ?>
      <?php if($selectedModule==='indicadores') require __DIR__.'/indicadores_rubros_script.php'; ?>
      const roeCanvas = document.getElementById('roe-corte-chart');
      if (roeCanvas && typeof Chart !== 'undefined') {
        const roeData = JSON.parse(roeCanvas.dataset.roeChart);
        const roeMoney = value => new Intl.NumberFormat('es-CO', {style:'currency',currency:'COP',maximumFractionDigits:2}).format(value);
        new Chart(roeCanvas, {
          type: 'line',
          data: {labels:roeData.labels, datasets:roeData.datasets.map((series,index) => ({
            ...series, borderColor:index===0?'#2563eb':'#ea580c',backgroundColor:index===0?'#2563eb':'#ea580c',
            borderWidth:2,pointRadius:3,pointHoverRadius:5,tension:0,spanGaps:false,fill:false
          }))},
          options: {responsive:true,maintainAspectRatio:false,
            scales:{y:{title:{display:true,text:'ROE acumulado (%)'},ticks:{callback:value=>value+' %'}}},
            plugins:{tooltip:{callbacks:{
              label:context=>context.dataset.label+': '+new Intl.NumberFormat('es-CO',{maximumFractionDigits:2}).format(context.parsed.y)+' %',
              afterLabel:context=>['Utilidad enero–mes: '+roeMoney(context.dataset.profits[context.dataIndex]),'Patrimonio promedio: '+roeMoney(context.dataset.equities[context.dataIndex])]
            }}}
          }
        });
      }
      document.querySelectorAll('details[data-flujo-detalle]').forEach(panel => {
        panel.addEventListener('toggle', () => { if (panel.open) requestAnimationFrame(() => window.dispatchEvent(new Event('resize'))); });
      });
      if (window.bootstrap && typeof window.bootstrap.Tooltip === 'function') {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
          new window.bootstrap.Tooltip(el);
        });
      }

      // Fallback para acordeones cuando Bootstrap JS no carga por politicas/CSP del servidor.
      if (!(window.bootstrap && typeof window.bootstrap.Collapse === 'function')) {
        const setCollapseState = function (panel, button, expanded) {
          if (!panel || !button) {
            return;
          }
          panel.classList.toggle('show', expanded);
          button.classList.toggle('collapsed', !expanded);
          button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        };

        document.querySelectorAll('.accordion .accordion-button[data-bs-target]').forEach(function (button) {
          button.addEventListener('click', function (event) {
            const target = button.getAttribute('data-bs-target');
            if (!target || target.charAt(0) !== '#') {
              return;
            }
            const panel = document.querySelector(target);
            if (!panel) {
              return;
            }

            const willExpand = !panel.classList.contains('show');
            const parentSel = panel.getAttribute('data-bs-parent');
            const parent = parentSel ? document.querySelector(parentSel) : null;

            if (parent) {
              parent.querySelectorAll('.accordion-collapse.show').forEach(function (openPanel) {
                if (openPanel === panel) {
                  return;
                }
                const openId = openPanel.getAttribute('id');
                if (!openId) {
                  return;
                }
                const openButton = parent.querySelector('.accordion-button[data-bs-target="#' + openId + '"]');
                setCollapseState(openPanel, openButton, false);
              });
            }

            setCollapseState(panel, button, willExpand);
            event.preventDefault();
          });
        });
      }

      const indicadoresFilter = document.getElementById('indicadores-ajuste-filtro');
      if (indicadoresFilter) {
        const applyIndicadoresFilter = function () {
          const mode = indicadoresFilter.value || 'all';
          document.querySelectorAll('#indicadoresGrupoAccordion table.table tbody').forEach(function (tbody) {
            let visibleCount = 0;
            const rows = tbody.querySelectorAll('tr[data-adjusted-month]');
            rows.forEach(function (row) {
              const adjusted = row.getAttribute('data-adjusted-month') === '1';
              let show = true;
              if (mode === 'adjusted') {
                show = adjusted;
              } else if (mode === 'not_adjusted') {
                show = !adjusted;
              }
              row.style.display = show ? '' : 'none';
              if (show) {
                visibleCount++;
              }
            });

            let emptyRow = tbody.querySelector('tr[data-filter-empty="1"]');
            if (visibleCount === 0) {
              if (!emptyRow) {
                emptyRow = document.createElement('tr');
                emptyRow.setAttribute('data-filter-empty', '1');
                emptyRow.innerHTML = '<td colspan="3" class="text-muted small">No hay indicadores para este filtro en el grupo.</td>';
                tbody.appendChild(emptyRow);
              }
            } else if (emptyRow) {
              emptyRow.remove();
            }
          });
        };
        indicadoresFilter.addEventListener('change', applyIndicadoresFilter);
        applyIndicadoresFilter();
      }

      const escapeHtml = function (value) {
        return String(value || '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      };

      const renderPreview = function (textarea) {
        const targetId = textarea.getAttribute('data-preview-target');
        if (!targetId) {
          return;
        }
        const target = document.getElementById(targetId);
        if (!target) {
          return;
        }
        const raw = textarea.value || '';
        if (raw.trim() === '') {
          target.innerHTML = 'Sin contenido.';
          return;
        }
        let html = escapeHtml(raw);
        html = html.replace(/(\{\{[A-Z0-9_]+\}\})/gi, '<span class="text-primary fw-semibold">$1</span>');
        html = html.replace(/\n/g, '<br>');
        target.innerHTML = html;
      };

      document.querySelectorAll('textarea[data-note-editor]').forEach(function (textarea) {
        renderPreview(textarea);
        textarea.addEventListener('input', function () {
          renderPreview(textarea);
        });
      });

      const yearInput = document.getElementById('ef-anio');
      const compareInput = document.getElementById('ef-anio-comparar');
      if (yearInput && compareInput) {
        yearInput.addEventListener('change', function () {
          const selectedYear = parseInt(yearInput.value || '0', 10);
          if (!Number.isFinite(selectedYear) || selectedYear <= 0) {
            return;
          }
          compareInput.value = String(Math.max(1900, selectedYear - 1));
        });
      }

      const drawSimpleLineChart = function (canvas) {
        if (!canvas || typeof canvas.getContext !== 'function') {
          return;
        }
        const labels = JSON.parse(canvas.getAttribute('data-labels') || '[]');
        const actual = JSON.parse(canvas.getAttribute('data-actual') || '[]');
        const comparar = JSON.parse(canvas.getAttribute('data-comparar') || '[]');
        if (!Array.isArray(labels) || !Array.isArray(actual) || !Array.isArray(comparar) || labels.length === 0) {
          return;
        }
        const ctx = canvas.getContext('2d');
        const ratio = window.devicePixelRatio || 1;
        const cssWidth = canvas.clientWidth || 800;
        const cssHeight = canvas.clientHeight || 280;
        canvas.width = Math.floor(cssWidth * ratio);
        canvas.height = Math.floor(cssHeight * ratio);
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);

        const pad = { left: 56, right: 18, top: 12, bottom: 28 };
        const w = cssWidth - pad.left - pad.right;
        const h = cssHeight - pad.top - pad.bottom;
        if (w <= 0 || h <= 0) {
          return;
        }

        const merged = actual.concat(comparar).map(function (v) { return Number(v) || 0; });
        let min = Math.min.apply(null, merged);
        let max = Math.max.apply(null, merged);
        if (!Number.isFinite(min) || !Number.isFinite(max)) {
          return;
        }
        if (Math.abs(max - min) < 0.000001) {
          max += 1;
          min -= 1;
        }

        const xAt = function (idx) {
          if (labels.length <= 1) {
            return pad.left + w / 2;
          }
          return pad.left + (idx * w) / (labels.length - 1);
        };
        const yAt = function (value) {
          return pad.top + ((max - value) * h) / (max - min);
        };

        ctx.clearRect(0, 0, cssWidth, cssHeight);
        ctx.strokeStyle = '#e5e7eb';
        ctx.lineWidth = 1;
        for (let i = 0; i <= 4; i++) {
          const y = pad.top + (i * h) / 4;
          ctx.beginPath();
          ctx.moveTo(pad.left, y);
          ctx.lineTo(pad.left + w, y);
          ctx.stroke();
        }

        const drawSeries = function (values, color) {
          ctx.strokeStyle = color;
          ctx.lineWidth = 2;
          ctx.beginPath();
          values.forEach(function (v, i) {
            const x = xAt(i);
            const y = yAt(Number(v) || 0);
            if (i === 0) {
              ctx.moveTo(x, y);
            } else {
              ctx.lineTo(x, y);
            }
          });
          ctx.stroke();
        };
        drawSeries(comparar, '#6b7280');
        drawSeries(actual, '#2563eb');

        ctx.fillStyle = '#111827';
        ctx.font = '11px system-ui, -apple-system, Segoe UI, Roboto, sans-serif';
        labels.forEach(function (label, i) {
          const x = xAt(i);
          ctx.fillText(String(label), x - 10, pad.top + h + 16);
        });
      };

      drawSimpleLineChart(document.getElementById('resultadoTrendChart'));

      const epygMonthlyGrowthMap = <?php echo json_encode($resultadoMonthlyGrowthMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const epygYearlyGrowthMap = <?php echo json_encode($resultadoYearlyGrowthMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const epygMonthlySeriesMap = <?php echo json_encode($resultadoSeriesMonthlyMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const epygYearlySeriesMap = <?php echo json_encode($resultadoSeriesYearlyMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const epygComboCanvas = document.getElementById('epyg-monthly-growth-chart');
      const epygSeriesA = document.getElementById('epyg-series-a');
      const epygYearlyCanvas = document.getElementById('epyg-yearly-growth-chart');
      const epygYearlySeries = document.getElementById('epyg-yearly-series');
      let epygComboChart = null;
      let epygYearlyChart = null;

      const numSeries = (values) => Array.isArray(values) ? values.map((v) => Number(v || 0)) : [];
      const formatChartNumberEs = (value) => {
        const num = Number(value || 0);
        return new Intl.NumberFormat('es-CO', {
          minimumFractionDigits: 0,
          maximumFractionDigits: 2,
        }).format(num);
      };
      const indicadoresMonthlySeriesMap = <?php echo json_encode($indicadoresChartSeriesMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const indicadoresAnnualSeriesMap = <?php echo json_encode($indicadoresChartAnnualMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const indicadoresChartSelector = document.getElementById('indicadores-chart-selector');
      const indicadoresMonthlyCanvas = document.getElementById('indicadores-monthly-chart');
      const indicadoresAnnualCanvas = document.getElementById('indicadores-annual-chart');
      const indicadoresChartContext = document.getElementById('indicadores-chart-context');
      const indicadoresMonthlyValues = document.getElementById('indicadores-monthly-values');
      let indicadoresMonthlyChart = null;
      let indicadoresAnnualChart = null;
      const asNullableNumberSeries = (values) => (
        Array.isArray(values)
          ? values.map((value) => (value === null || value === '' || !Number.isFinite(Number(value)) ? null : Number(value)))
          : []
      );
      const formatIndicadorTick = (value, unit) => {
        const formatted = formatChartNumberEs(value);
        const safeUnit = String(unit || '').toLowerCase().trim();
        if (safeUnit === '%') {
          return formatted + '%';
        }
        if (safeUnit === 'dias') {
          return formatted + ' dias';
        }
        if (safeUnit === 'veces' || safeUnit === 'x') {
          return formatted + 'x';
        }
        return formatted;
      };
      const renderIndicadoresCharts = () => {
        if (!indicadoresChartSelector || typeof Chart === 'undefined') return;
        const key = String(indicadoresChartSelector.value || '');
        if (key === '') return;
        const monthlySeries = indicadoresMonthlySeriesMap[key] || null;
        const annualSeries = indicadoresAnnualSeriesMap[key] || null;
        if (!monthlySeries || !annualSeries) return;
        const unit = String(monthlySeries.unit || annualSeries.unit || '');
        const category = String(monthlySeries.category || annualSeries.category || 'General');
        const adjusted = !!monthlySeries.monthly_adjusted;
        const adjustedLabel = String(monthlySeries.monthly_adjust_label || (adjusted ? 'Ajustado Mes' : 'Sin ajuste'));
        const adjustedDetail = String(monthlySeries.monthly_adjust_detail || '');
        const indicatorFormula = String(monthlySeries.formula || '');
        const hasMonthly = !!monthlySeries.has_monthly;
        const monthlyPoints = Number(monthlySeries.monthly_points || 0);
        const currentValues = asNullableNumberSeries(monthlySeries.current_values || []);
        const compareValues = asNullableNumberSeries(monthlySeries.compare_values || []);
        const goalValues = asNullableNumberSeries(monthlySeries.goal_values || []);
        const annualBasedOnCut = !!annualSeries.based_on_month_cut;
        const annualIsProjected = !!annualSeries.is_projected_annual;
        const projectionFactor = Number(annualSeries.projection_factor || 1);
        const currentPoints = currentValues.filter((v) => v !== null && Number.isFinite(v)).length;
        const comparePoints = compareValues.filter((v) => v !== null && Number.isFinite(v)).length;
        const goalPoints = goalValues.filter((v) => v !== null && Number.isFinite(v)).length;
        if (indicadoresChartContext) {
          indicadoresChartContext.innerHTML =
            '<strong>Categoria:</strong> ' + escapeHtml(category) + ' | ' +
            '<strong>Unidad:</strong> ' + escapeHtml(unit !== '' ? unit : 'N/A') + ' | ' +
            '<strong>Ajuste:</strong> ' + escapeHtml(adjusted ? adjustedLabel : 'Sin ajuste')
            + (adjustedDetail !== '' ? ' <span class="text-muted">(' + escapeHtml(adjustedDetail) + ')</span>' : '')
            + ' | <strong>Serie mensual:</strong> ' + escapeHtml(hasMonthly ? ('Disponible (' + monthlyPoints + ' meses)') : 'Sin datos cargados')
            + ' | <strong>' + escapeHtml(String(monthlySeries.current_label || '<?php echo (int)$selectedYear; ?>')) + ':</strong> ' + escapeHtml(String(currentPoints) + ' pts')
            + ' | <strong>' + escapeHtml(String(monthlySeries.compare_label || '<?php echo (int)$selectedCompareYear; ?>')) + ':</strong> ' + escapeHtml(String(comparePoints) + ' pts')
            + ' | <strong>Barra corte:</strong> ' + escapeHtml(
              annualIsProjected
                ? ('proyeccion anual inferencial (x' + formatChartNumberEs(projectionFactor) + ')')
                : (annualBasedOnCut ? 'valor del mes seleccionado' : 'valor anual')
            )
            + '<br><strong>Formula indicador:</strong> ' + escapeHtml(indicatorFormula !== '' ? indicatorFormula : 'N/A')
            + '<br><strong>Formula corte real:</strong> ' + escapeHtml('valor del mes seleccionado')
            + '<br><strong>Formula proyeccion anual:</strong> ' + escapeHtml(
              annualIsProjected
                ? ('proyeccion = corte_real * (12/' + String(Math.max(1, Math.round(Number(12 / (projectionFactor || 1))))) + ')')
                : 'No aplica'
            )
            + '<br><strong>Formula meta anual:</strong> ' + escapeHtml('meta configurada del indicador');
        }
        if (indicadoresMonthlyValues) {
          const labels = Array.isArray(monthlySeries.labels) ? monthlySeries.labels : [];
          const rows = [];
          for (let i = 0; i < labels.length; i++) {
            const lbl = String(labels[i] || ('Mes ' + (i + 1)));
            const c2026 = currentValues[i];
            const c2025 = compareValues[i];
            const meta = goalValues[i];
            rows.push(
              '<span class="me-3"><strong>' + escapeHtml(lbl) + ':</strong> '
              + escapeHtml(String(monthlySeries.current_label || '<?php echo (int)$selectedYear; ?>')) + ' ' + escapeHtml(formatIndicadorTick(c2026, unit))
              + ' | ' + escapeHtml(String(monthlySeries.compare_label || '<?php echo (int)$selectedCompareYear; ?>')) + ' ' + escapeHtml(formatIndicadorTick(c2025, unit))
              + ' | Meta ' + escapeHtml(formatIndicadorTick(meta, unit)) + '</span>'
            );
          }
          indicadoresMonthlyValues.innerHTML = rows.join('');
        }

        if (indicadoresMonthlyCanvas && Array.isArray(monthlySeries.labels) && monthlySeries.labels.length > 0) {
          if (indicadoresMonthlyChart) indicadoresMonthlyChart.destroy();
          indicadoresMonthlyChart = new Chart(indicadoresMonthlyCanvas, {
            type: 'line',
            data: {
              labels: monthlySeries.labels,
              datasets: [
                {
                  label: String(monthlySeries.compare_label || '<?php echo (int)$selectedCompareYear; ?>'),
                  data: compareValues,
                  borderColor: '#6b7280',
                  backgroundColor: 'rgba(107, 114, 128, 0.12)',
                  borderWidth: 2,
                  tension: 0.2,
                  pointRadius: 3,
                  spanGaps: true,
                },
                {
                  label: String(monthlySeries.current_label || '<?php echo (int)$selectedYear; ?>'),
                  data: currentValues,
                  borderColor: '#2563eb',
                  backgroundColor: 'rgba(37, 99, 235, 0.12)',
                  borderWidth: 2,
                  tension: 0.2,
                  pointRadius: 3,
                  spanGaps: true,
                },
                {
                  label: String(monthlySeries.goal_label || 'Meta'),
                  data: goalValues,
                  borderColor: '#f59e0b',
                  backgroundColor: 'rgba(245, 158, 11, 0.10)',
                  borderWidth: 2,
                  borderDash: [6, 4],
                  tension: 0,
                  pointRadius: 0,
                  spanGaps: true,
                },
              ],
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              interaction: { mode: 'nearest', intersect: false },
              plugins: {
                legend: { position: 'bottom' },
                tooltip: {
                  callbacks: {
                    label: (context) => {
                      const dsLabel = String(context.dataset?.label || '');
                      const y = context.parsed?.y;
                      if (y === null || y === undefined) {
                        return dsLabel + ': N/A';
                      }
                      return dsLabel + ': ' + formatIndicadorTick(y, unit);
                    },
                  },
                },
              },
              scales: {
                y: {
                  ticks: {
                    callback: (value) => formatIndicadorTick(value, unit),
                  },
                },
              },
            },
          });
        }

        if (indicadoresAnnualCanvas && Array.isArray(annualSeries.labels) && annualSeries.labels.length > 0) {
          if (indicadoresAnnualChart) indicadoresAnnualChart.destroy();
          indicadoresAnnualChart = new Chart(indicadoresAnnualCanvas, {
            type: 'bar',
            data: {
              labels: annualSeries.labels,
              datasets: [
                {
                  type: 'bar',
                  label: String(annualSeries.label || key),
                  data: asNullableNumberSeries(annualSeries.values || []),
                  backgroundColor: ['#6b7280', '#2563eb'],
                  borderColor: ['#4b5563', '#1d4ed8'],
                  borderWidth: 1,
                },
                {
                  type: 'line',
                  label: String(annualSeries.goal_label || 'Meta'),
                  data: asNullableNumberSeries([
                    annualSeries.goal !== null && annualSeries.goal !== undefined ? Number(annualSeries.goal) : null,
                    annualSeries.goal !== null && annualSeries.goal !== undefined ? Number(annualSeries.goal) : null,
                  ]),
                  borderColor: '#f59e0b',
                  backgroundColor: 'rgba(245, 158, 11, 0.10)',
                  borderWidth: 2,
                  borderDash: [6, 4],
                  pointRadius: 0,
                  spanGaps: true,
                },
              ],
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: {
                legend: { position: 'bottom' },
                tooltip: {
                  callbacks: {
                    label: (context) => {
                      const dsLabel = String(context.dataset?.label || '');
                      const y = context.parsed?.y;
                      if (y === null || y === undefined) {
                        return dsLabel + ': N/A';
                      }
                      return dsLabel + ': ' + formatIndicadorTick(y, unit);
                    },
                  },
                },
              },
              scales: {
                y: {
                  ticks: {
                    callback: (value) => formatIndicadorTick(value, unit),
                  },
                },
              },
            },
          });
        }
      };
      if (indicadoresChartSelector) {
        indicadoresChartSelector.addEventListener('change', renderIndicadoresCharts);
      }
      renderIndicadoresCharts();

      const formatGrowthPct = (value) => value === null || value === undefined ? 'N/A' : new Intl.NumberFormat('es-CO', {minimumFractionDigits: 2, maximumFractionDigits: 2, signDisplay: 'exceptZero'}).format(value) + ' %';
      const growthMoney = (value) => value === null || value === undefined ? 'Sin informacion' : new Intl.NumberFormat('es-CO', {minimumFractionDigits: 2, maximumFractionDigits: 2}).format(value);
      const renderGrowthTable = (id, headers, rows) => {
        const table = document.getElementById(id);
        if (!table) return;
        const head = document.createElement('thead'), body = document.createElement('tbody');
        const heading = document.createElement('tr');
        headers.forEach((label) => {const cell = document.createElement('th'); cell.textContent = label; heading.appendChild(cell);});
        head.appendChild(heading);
        rows.forEach((values) => {const row = document.createElement('tr'); values.forEach((value) => {const cell = document.createElement('td'); cell.textContent = String(value); row.appendChild(cell);}); body.appendChild(row);});
        table.replaceChildren(head, body);
      };
      const epygOptions = (growth, points, monthly) => ({
        responsive: true, maintainAspectRatio: false,
        interaction: {mode: 'index', intersect: false},
        plugins: {legend: {position: 'bottom'}, tooltip: {
          filter: (item) => item.raw !== null && item.raw !== undefined,
          callbacks: {
            label: (item) => `${item.dataset.label}: ${growth ? formatGrowthPct(item.raw) : formatChartNumberEs(item.raw)}`,
            footer: (items) => {
              if (!growth || !items.length) return [];
              const lines = [];
              items.forEach((item) => {
                const point = monthly ? points[item.dataIndex][item.datasetIndex === 0 ? 'monthly' : 'accumulated'] : points[item.dataIndex];
                if (monthly) lines.push(item.datasetIndex === 0 ? 'Importes del mes:' : 'Importes acumulados:');
                lines.push(`Actual: ${growthMoney(point.actual)}`, `Anterior: ${growthMoney(point.previous)}`, `Cambio en pesos: ${growthMoney(point.difference)}`);
                if (point.previous < 0) lines.push('Base negativa: se usa ABS(base)');
              });
              return lines;
            },
          },
        }},
        scales: {x: {stacked: false}, y: {beginAtZero: true, stacked: false,
          title: {display: true, text: growth ? 'Variacion frente al anio anterior (%)' : 'Pesos'},
          ticks: {callback: (value) => growth ? formatGrowthPct(value) : formatChartNumberEs(value)},
        }},
      });
      const renderEpygComboChart = () => {
        if (!epygComboCanvas || !epygSeriesA || typeof Chart === 'undefined') return;
        const series = epygMonthlySeriesMap[epygSeriesA.value];
        const rates = epygMonthlyGrowthMap[epygSeriesA.value];
        if (!series || !rates) return;
        const growth = true;
        if (epygComboChart) epygComboChart.destroy();
        const description = `${series.label}: ${growth ? 'crecimiento del mes y del acumulado en porcentaje' : 'resultados de cada mes en pesos'}.`;
        document.getElementById('epyg-monthly-description').textContent = description;
        epygComboCanvas.setAttribute('aria-label', description);
        epygComboChart = new Chart(epygComboCanvas, {
          type: growth ? 'line' : 'bar', data: {labels: series.labels, datasets: growth ? [
            {label: 'Del mes vs mismo mes anterior', data: rates.monthly, borderColor: '#2563eb', backgroundColor: '#2563eb', tension: 0, pointRadius: 3, spanGaps: false},
            {label: 'Acumulado enero–mes vs mismo periodo anterior', data: rates.accumulated, borderColor: '#ea580c', backgroundColor: '#ea580c', borderDash: [6,3], tension: 0, pointRadius: 3, spanGaps: false},
          ] : [
            {label: `${series.label} <?php echo (int)($selectedYear - 1); ?>`, data: asNullableNumberSeries(series.resultado_comparar), backgroundColor: '#ea580c'},
            {label: `${series.label} <?php echo (int)$selectedYear; ?>`, data: asNullableNumberSeries(series.resultado_anio), backgroundColor: '#2563eb'},
          ]}, options: epygOptions(growth, rates.points, true),
        });
        renderGrowthTable('epyg-monthly-growth-values', ['Mes','Actual del mes','Anterior del mes','Cambio del mes (%)','Acumulado actual','Acumulado anterior','Cambio acumulado (%)','Observaciones'], rates.points.map((point, i) => [
          series.labels[i], growthMoney(point.monthly.actual), growthMoney(point.monthly.previous), formatGrowthPct(point.monthly.pct),
          growthMoney(point.accumulated.actual), growthMoney(point.accumulated.previous), formatGrowthPct(point.accumulated.pct),
          `Mes: ${point.monthly.status}. Acumulado: ${point.accumulated.status}.`,
        ]));
      };
      const renderEpygYearlyChart = () => {
        if (!epygYearlyCanvas || !epygYearlySeries || typeof Chart === 'undefined') return;
        const series = epygYearlySeriesMap[epygYearlySeries.value];
        const rates = epygYearlyGrowthMap[epygYearlySeries.value];
        if (!series || !rates) return;
        const growth = true;
        if (epygYearlyChart) epygYearlyChart.destroy();
        const description = `${series.label}: ${growth ? 'crecimiento de cada anio frente al anterior; el anio actual compara el mismo corte' : 'acumulados registrados en pesos'}.`;
        document.getElementById('epyg-yearly-description').textContent = description;
        epygYearlyCanvas.setAttribute('aria-label', description);
        epygYearlyChart = new Chart(epygYearlyCanvas, {
          type: growth ? 'line' : 'bar', data: {labels: growth ? rates.labels : series.labels, datasets: [{label: growth ? 'Crecimiento frente al anio anterior' : series.label + ' (acumulado registrado)',
            data: asNullableNumberSeries(growth ? rates.values : series.resultado), borderColor: '#2563eb', backgroundColor: '#2563eb', tension: 0, pointRadius: 4, spanGaps: false}]},
          options: epygOptions(growth, rates.points, false),
        });
        renderGrowthTable('epyg-yearly-growth-values', ['Periodo actual','Periodo anterior','Importe actual','Importe anterior','Crecimiento (%)','Observaciones'], rates.points.map((point) => [
          point.actual_period, point.previous_period, growthMoney(point.actual), growthMoney(point.previous), formatGrowthPct(point.pct), point.status,
        ]));

      };
      const epygMoneyCharts = {monthly: null, yearly: null};
      const renderEpygMoneyChart = (kind) => {
        const canvas = document.getElementById(kind === 'monthly' ? 'epyg-combo-chart' : 'epyg-yearly-chart');
        const select = document.getElementById(`epyg-money-${kind}-series`);
        if (!canvas || !select || typeof Chart === 'undefined') return;
        const series = (kind === 'monthly' ? epygMonthlySeriesMap : epygYearlySeriesMap)[select.value];
        if (!series) return;
        if (epygMoneyCharts[kind]) epygMoneyCharts[kind].destroy();
        const description = `${series.label}: ${kind === 'monthly' ? 'resultados de cada mes' : 'acumulados registrados por anio y corte'}, en pesos.`;
        document.getElementById(`epyg-${kind}-money-description`).textContent = description;
        canvas.setAttribute('aria-label', description);
        epygMoneyCharts[kind] = new Chart(canvas, {
          type: 'line', data: {labels: series.labels, datasets: kind === 'monthly' ? [
            {label: `${series.label} <?php echo (int)($selectedYear - 1); ?>`, data: asNullableNumberSeries(series.resultado_comparar), backgroundColor: '#ea580c', borderColor: '#ea580c', tension: 0, pointRadius: 3, spanGaps: false},
            {label: `${series.label} <?php echo (int)$selectedYear; ?>`, data: asNullableNumberSeries(series.resultado_anio), backgroundColor: '#2563eb', borderColor: '#2563eb', tension: 0, pointRadius: 3, spanGaps: false},
          ] : [{label: series.label + ' (acumulado registrado)', data: asNullableNumberSeries(series.resultado), backgroundColor: '#2563eb', borderColor: '#2563eb', tension: 0, pointRadius: 3, spanGaps: false}]},
          options: epygOptions(false, [], kind === 'monthly'),
        });
        if (kind === 'yearly') {
          const coverage = document.getElementById('epyg-yearly-coverage');
          if (coverage) coverage.textContent = series.labels.map((label, i) => `${label}: ${series.months[i].length ? series.months[i].map((m) => epygMonthlySeriesMap[select.value].labels[m - 1]).join(', ') : 'sin registros'}`).join(' | ');
        }
      };
      const bindEpygButtons = (id, select, render) => {
        const wrap = document.getElementById(id);
        wrap?.querySelectorAll('button[data-epyg-key]').forEach((button) => {
          button.addEventListener('click', () => {
            select.value = button.getAttribute('data-epyg-key');
            wrap.querySelectorAll('button[data-epyg-key]').forEach((candidate) => {
              const active = candidate === button;
              candidate.classList.toggle('btn-primary', active);
              candidate.classList.toggle('btn-outline-primary', !active);
              candidate.setAttribute('aria-pressed', String(active));
            });
            render();
          });
        });
      };
      const renderEpygCutSummary = (key) => {
        const rates = epygMonthlyGrowthMap[key];
        const point = rates?.points[<?php echo (int)$resultadoCutoffMonth-1; ?>]?.accumulated;
        if (!point) return;
        const values = {label: rates.label, actual: point.actual === null ? 'Sin información' : '$' + growthMoney(point.actual),
          previous: point.previous === null ? 'Sin información' : '$' + growthMoney(point.previous),
          difference: point.difference === null ? 'Sin información' : '$' + growthMoney(point.difference),
          pct: formatGrowthPct(point.pct), status: point.status};
        document.querySelectorAll('[data-epyg-cut-summary]').forEach((summary) => {
          Object.entries(values).forEach(([field, value]) => {const cell = summary.querySelector(`[data-cut-field="${field}"]`); if (cell) cell.textContent = value;});
        });
      };
      const syncEpygSelection = (key) => {
        if (!epygMonthlySeriesMap[key]) return;
        ['epyg-money-monthly-series','epyg-series-a','epyg-money-yearly-series','epyg-yearly-series'].forEach((id) => {
          const select = document.getElementById(id); if (select) select.value = key;
        });
        document.querySelectorAll('#epyg-charts button[data-epyg-key]').forEach((button) => {
          const active = button.getAttribute('data-epyg-key') === key;
          button.classList.toggle('btn-primary', active); button.classList.toggle('btn-outline-primary', !active); button.setAttribute('aria-pressed', String(active));
        });
        renderEpygCutSummary(key);
        renderEpygMoneyChart('monthly'); renderEpygComboChart(); renderEpygMoneyChart('yearly'); renderEpygYearlyChart();
      };
      ['monthly', 'yearly'].forEach((kind) => {
        const select = document.getElementById(`epyg-money-${kind}-series`);
        bindEpygButtons(`epyg-money-${kind}-buttons`, select, () => syncEpygSelection(select.value));
        select?.addEventListener('change', () => syncEpygSelection(select.value));
      });
      bindEpygButtons('epyg-monthly-buttons', epygSeriesA, () => syncEpygSelection(epygSeriesA.value));
      bindEpygButtons('epyg-yearly-buttons', epygYearlySeries, () => syncEpygSelection(epygYearlySeries.value));
      epygSeriesA?.addEventListener('change', () => syncEpygSelection(epygSeriesA.value));
      epygYearlySeries?.addEventListener('change', () => syncEpygSelection(epygYearlySeries.value));
      document.getElementById('epyg-charts')?.addEventListener('toggle', () => syncEpygSelection(epygSeriesA?.value || 'ingresos_operacionales'));
      syncEpygSelection(epygSeriesA?.value || 'ingresos_operacionales');
      const balanceCurrentSeriesMap = <?php echo json_encode($balanceCurrentSeriesMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const balanceYearlySeriesMap = <?php echo json_encode($balanceYearlySeriesMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const balanceClosingTotals = <?php echo json_encode($balanceClosingTotals, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const balanceClosingMetricLabels = <?php echo json_encode($balanceMetricOptions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const balanceClosingCanvas = document.getElementById('balance-closing-totals-chart');
      const balanceClosingButtons = document.getElementById('balance-closing-buttons');
      const balanceClosingDescription = document.getElementById('balance-closing-description');
      let balanceClosingKey = 'activo_total';
      let balanceClosingChart = null;
      const renderBalanceClosingChart = () => {
        if (!balanceClosingCanvas || typeof Chart === 'undefined' || balanceClosingTotals.labels.length === 0) return;
        if (balanceClosingChart) balanceClosingChart.destroy();
        const colors = ['#2563eb', '#ea580c', '#15803d'];
        const datasets = balanceClosingKey === 'resumen' ? balanceClosingTotals.datasets : [{
          label: balanceClosingMetricLabels[balanceClosingKey],
          values: balanceClosingTotals.rows.map((row) => row[balanceClosingKey] ?? null),
        }];
        const description = balanceClosingKey === 'resumen'
          ? 'Resumen anual: activo, pasivo y patrimonio; diciembre de anios anteriores y corte seleccionado actual.'
          : `${balanceClosingMetricLabels[balanceClosingKey]}: diciembre de cada anio anterior y mes seleccionado del anio actual. Cada etiqueta identifica el corte; sin datos no equivale a cero.`;
        if (balanceClosingDescription) balanceClosingDescription.textContent = description;
        balanceClosingCanvas.setAttribute('aria-label', description);
        balanceClosingChart = new Chart(balanceClosingCanvas, {
          type: 'bar',
          data: {
            labels: balanceClosingTotals.labels,
            datasets: datasets.map((dataset, index) => ({
              label: dataset.label, data: asNullableNumberSeries(dataset.values),
              backgroundColor: colors[index], borderColor: colors[index], borderWidth: 1,
            })),
          },
          options: {
            responsive: true, maintainAspectRatio: false,
            interaction: {mode: 'index', intersect: false},
            plugins: {legend: {position: 'bottom'}, tooltip: {
              filter: (item) => item.raw !== null && item.raw !== undefined,
              callbacks: {label: (item) => `${item.dataset.label}: ${new Intl.NumberFormat('es-CO', {minimumFractionDigits: 2, maximumFractionDigits: 2}).format(item.raw)}`},
            }},
            scales: {x: {stacked: false, ticks: {autoSkip: true, maxTicksLimit: 18, maxRotation: 60}}, y: {beginAtZero: true, stacked: false}},
          },
        });
      };
      balanceClosingButtons?.querySelectorAll('button[data-balance-closing-key]').forEach((button) => {
        button.addEventListener('click', () => {
          balanceClosingKey = button.getAttribute('data-balance-closing-key') || 'activo_total';
          balanceClosingButtons.querySelectorAll('button[data-balance-closing-key]').forEach((candidate) => {
            const active = candidate === button;
            candidate.classList.toggle('btn-primary', active);
            candidate.classList.toggle('btn-outline-primary', !active);
            candidate.setAttribute('aria-pressed', String(active));
          });
          renderBalanceClosingChart();
        });
      });
      document.getElementById('balanceChartTotals')?.addEventListener('shown.bs.collapse', renderBalanceClosingChart);
      renderBalanceClosingChart();
      const balanceCurrentCanvas = document.getElementById('balance-current-chart');
      const balanceCurrentSeries = document.getElementById('balance-current-series');
      const balanceCurrentButtonsWrap = document.getElementById('balance-current-buttons');
      const balanceYearlyCanvas = document.getElementById('balance-yearly-chart');
      const balanceYearlySeries = document.getElementById('balance-yearly-series');
      const balanceYearlyButtonsWrap = document.getElementById('balance-yearly-buttons');
      let balanceCurrentChart = null;
      let balanceYearlyChart = null;
      const setActiveButton = (wrap, attr, key) => {
        if (!wrap) return;
        wrap.querySelectorAll(`button[${attr}]`).forEach((btn) => {
          const isActive = btn.getAttribute(attr) === key;
          btn.classList.toggle('btn-primary', isActive);
          btn.classList.toggle('btn-outline-primary', !isActive);
        });
      };

      const renderBalanceCurrentChart = () => {
        if (!balanceCurrentCanvas || !balanceCurrentSeries || typeof Chart === 'undefined') return;
        balanceCurrentCanvas.style.width = '100%';
        balanceCurrentCanvas.style.height = '100%';
        const key = balanceCurrentSeries.value || 'activo_total';
        setActiveButton(balanceCurrentButtonsWrap, 'data-balance-current-key', key);
        const series = balanceCurrentSeriesMap[key];
        if (!series || !Array.isArray(series.labels) || series.labels.length === 0) return;
        const colors = [
          { border: '#7c3aed', fill: 'rgba(124, 58, 237, 0.75)' },
          { border: '#0891b2', fill: 'rgba(8, 145, 178, 0.75)' },
          { border: '#15803d', fill: 'rgba(21, 128, 61, 0.75)' },
          { border: '#ea580c', fill: 'rgba(234, 88, 12, 0.75)' },
          { border: '#2563eb', fill: 'rgba(37, 99, 235, 0.75)' },
        ];
        const datasets = (series.datasets || []).map((dataset, index) => ({
          label: dataset.label,
          data: asNullableNumberSeries(dataset.values || []),
          type: 'bar',
          borderColor: colors[(Number(dataset.year) - <?php echo (int)($selectedYear - 4); ?> + colors.length) % colors.length].border,
          backgroundColor: colors[(Number(dataset.year) - <?php echo (int)($selectedYear - 4); ?> + colors.length) % colors.length].fill,
          borderWidth: 1,
        }));
        if (balanceCurrentChart) balanceCurrentChart.destroy();
        balanceCurrentChart = new Chart(balanceCurrentCanvas, {
          type: 'bar',
          data: {
            labels: series.labels,
            datasets,
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
              legend: { position: 'bottom' },
              tooltip: { mode: 'index', intersect: false, filter: (item) => item.raw !== null && item.raw !== undefined },
            },
            scales: { x: { stacked: false }, y: { beginAtZero: true, stacked: false } },
          },
        });
      };

      const renderBalanceYearlyChart = () => {
        if (!balanceYearlyCanvas || !balanceYearlySeries || typeof Chart === 'undefined') return;
        balanceYearlyCanvas.style.width = '100%';
        balanceYearlyCanvas.style.height = '100%';
        const key = balanceYearlySeries.value || 'activo_total';
        setActiveButton(balanceYearlyButtonsWrap, 'data-balance-yearly-key', key);
        const series = balanceYearlySeriesMap[key];
        if (!series || !Array.isArray(series.labels) || series.labels.length === 0) return;
        if (balanceYearlyChart) balanceYearlyChart.destroy();
        balanceYearlyChart = new Chart(balanceYearlyCanvas, {
          type: 'bar',
          data: {
            labels: series.labels,
            datasets: [{
              label: series.label,
              data: numSeries(series.values || []),
              borderColor: '#2563eb',
              backgroundColor: '#2563eb',
              borderWidth: 2,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'nearest', intersect: true },
            plugins: {
              legend: { position: 'bottom' },
              tooltip: { mode: 'nearest', intersect: true },
            },
            scales: { y: { beginAtZero: true } },
          },
        });
      };

      if (balanceCurrentSeries) balanceCurrentSeries.addEventListener('change', renderBalanceCurrentChart);
      if (balanceYearlySeries) balanceYearlySeries.addEventListener('change', renderBalanceYearlyChart);
      balanceCurrentButtonsWrap?.querySelectorAll('button[data-balance-current-key]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const key = btn.getAttribute('data-balance-current-key') || 'activo_total';
          if (balanceCurrentSeries) {
            balanceCurrentSeries.value = key;
          }
          renderBalanceCurrentChart();
        });
      });
      balanceYearlyButtonsWrap?.querySelectorAll('button[data-balance-yearly-key]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const key = btn.getAttribute('data-balance-yearly-key') || 'activo_total';
          if (balanceYearlySeries) {
            balanceYearlySeries.value = key;
          }
          renderBalanceYearlyChart();
        });
      });
      document.getElementById('balanceChartCurrent')?.addEventListener('shown.bs.collapse', renderBalanceCurrentChart);
      document.getElementById('balanceChartYearly')?.addEventListener('shown.bs.collapse', renderBalanceYearlyChart);
      renderBalanceCurrentChart();
      renderBalanceYearlyChart();

      const patrimonioCurrentSeriesMap = <?php echo json_encode($patrimonioCurrentSeriesMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const patrimonioYearlySeriesMap = <?php echo json_encode($patrimonioYearlySeriesMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const patrimonioMonthlyComponentSeriesMap = <?php echo json_encode($patrimonioMonthlyComponentSeriesMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const patrimonioYearlyComponentSeriesMap = <?php echo json_encode($patrimonioYearlyComponentSeriesMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const patrimonioCurrentCanvasTop = document.getElementById('patrimonio-current-chart-top');
      const patrimonioCurrentSeriesTop = document.getElementById('patrimonio-current-series-top');
      const patrimonioYearlyCanvasTop = document.getElementById('patrimonio-yearly-chart-top');
      const patrimonioYearlySeriesTop = document.getElementById('patrimonio-yearly-series-top');
      const patrimonioComponentMonthlyCanvasTop = document.getElementById('patrimonio-component-monthly-chart-top');
      const patrimonioComponentMonthlySeriesTop = document.getElementById('patrimonio-component-monthly-series-top');
      const patrimonioComponentYearlyCanvasTop = document.getElementById('patrimonio-component-yearly-chart-top');
      const patrimonioComponentYearlySeriesTop = document.getElementById('patrimonio-component-yearly-series-top');
      let patrimonioCurrentChartTop = null;
      let patrimonioYearlyChartTop = null;
      let patrimonioComponentMonthlyChartTop = null;
      let patrimonioComponentYearlyChartTop = null;

      const renderPatrimonioCurrentChartTop = () => {
        if (!patrimonioCurrentCanvasTop || !patrimonioCurrentSeriesTop || typeof Chart === 'undefined') return;
        const key = patrimonioCurrentSeriesTop.value || 'saldo_final';
        const series = patrimonioCurrentSeriesMap[key];
        if (!series || !Array.isArray(series.labels) || series.labels.length === 0) return;
        if (patrimonioCurrentChartTop) patrimonioCurrentChartTop.destroy();
        patrimonioCurrentChartTop = new Chart(patrimonioCurrentCanvasTop, {
          type: 'bar',
          data: {
            labels: series.labels,
            datasets: [{
              label: series.label,
              data: asNullableNumberSeries(series.values || []),
              backgroundColor: ['#6b7280', '#2563eb'],
              borderColor: ['#4b5563', '#1d4ed8'],
              borderWidth: 1,
            }],
          },
          options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'nearest', intersect: true }, plugins: { legend: { position: 'bottom' }, tooltip: { mode: 'nearest', intersect: true } } },
        });
      };

      const renderPatrimonioYearlyChartTop = () => {
        if (!patrimonioYearlyCanvasTop || !patrimonioYearlySeriesTop || typeof Chart === 'undefined') return;
        const key = patrimonioYearlySeriesTop.value || 'saldo_final';
        const series = patrimonioYearlySeriesMap[key];
        if (!series || !Array.isArray(series.labels) || series.labels.length === 0) return;
        if (patrimonioYearlyChartTop) patrimonioYearlyChartTop.destroy();
        patrimonioYearlyChartTop = new Chart(patrimonioYearlyCanvasTop, {
          type: 'line',
          data: {
            labels: series.labels,
            datasets: [{
              label: series.label,
              data: asNullableNumberSeries(series.values || []),
              borderColor: '#2563eb',
              backgroundColor: '#2563eb',
              borderWidth: 2,
              tension: 0, spanGaps: false,
            }],
          },
          options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'nearest', intersect: true }, plugins: { legend: { position: 'bottom' }, tooltip: { mode: 'nearest', intersect: true } } },
        });
      };

      const renderPatrimonioComponentMonthlyChart = (canvas, selector, currentChart, setChart) => {
        if (!canvas || !selector || typeof Chart === 'undefined') return;
        const key = selector.value || '';
        const series = patrimonioMonthlyComponentSeriesMap[key];
        if (!series || !Array.isArray(series.labels) || series.labels.length === 0) return;
        if (currentChart) currentChart.destroy();
        const nextChart = new Chart(canvas, {
          type: 'line',
          data: {
            labels: series.labels,
            datasets: [
              {
                label: String(series.compare_label || 'Anio comparar'),
                data: asNullableNumberSeries(series.compare_values || []),
                borderColor: '#6b7280',
                backgroundColor: '#6b7280',
                borderWidth: 2,
                tension: 0, spanGaps: false,
              },
              {
                label: String(series.current_label || 'Anio actual'),
                data: asNullableNumberSeries(series.current_values || []),
                borderColor: '#2563eb',
                backgroundColor: '#2563eb',
                borderWidth: 2,
                tension: 0, spanGaps: false,
              },
            ],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'nearest', intersect: true },
            plugins: { legend: { position: 'bottom' }, tooltip: { mode: 'nearest', intersect: true } },
            scales: { y: { beginAtZero: false } },
          },
        });
        setChart(nextChart);
      };

      const renderPatrimonioComponentYearlyChart = (canvas, selector, currentChart, setChart) => {
        if (!canvas || !selector || typeof Chart === 'undefined') return;
        const key = selector.value || '';
        const series = patrimonioYearlyComponentSeriesMap[key];
        if (!series || !Array.isArray(series.labels) || series.labels.length === 0) return;
        if (currentChart) currentChart.destroy();
        const nextChart = new Chart(canvas, {
          type: 'line',
          data: {
            labels: series.labels,
            datasets: [{
              label: String(series.label || key),
              data: asNullableNumberSeries(series.values || []),
              borderColor: '#0ea5e9',
              backgroundColor: '#0ea5e9',
              borderWidth: 2,
              tension: 0, spanGaps: false,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'nearest', intersect: true },
            plugins: { legend: { position: 'bottom' }, tooltip: { mode: 'nearest', intersect: true } },
            scales: { y: { beginAtZero: false } },
          },
        });
        setChart(nextChart);
      };

      if (patrimonioCurrentSeriesTop) patrimonioCurrentSeriesTop.addEventListener('change', renderPatrimonioCurrentChartTop);
      if (patrimonioYearlySeriesTop) patrimonioYearlySeriesTop.addEventListener('change', renderPatrimonioYearlyChartTop);
      if (patrimonioComponentMonthlySeriesTop) {
        patrimonioComponentMonthlySeriesTop.addEventListener('change', () => {
          renderPatrimonioComponentMonthlyChart(
            patrimonioComponentMonthlyCanvasTop,
            patrimonioComponentMonthlySeriesTop,
            patrimonioComponentMonthlyChartTop,
            (chart) => { patrimonioComponentMonthlyChartTop = chart; }
          );
        });
      }
      if (patrimonioComponentYearlySeriesTop) {
        patrimonioComponentYearlySeriesTop.addEventListener('change', () => {
          renderPatrimonioComponentYearlyChart(
            patrimonioComponentYearlyCanvasTop,
            patrimonioComponentYearlySeriesTop,
            patrimonioComponentYearlyChartTop,
            (chart) => { patrimonioComponentYearlyChartTop = chart; }
          );
        });
      }
      renderPatrimonioCurrentChartTop();
      renderPatrimonioYearlyChartTop();
      renderPatrimonioComponentMonthlyChart(
        patrimonioComponentMonthlyCanvasTop,
        patrimonioComponentMonthlySeriesTop,
        patrimonioComponentMonthlyChartTop,
        (chart) => { patrimonioComponentMonthlyChartTop = chart; }
      );
      renderPatrimonioComponentYearlyChart(
        patrimonioComponentYearlyCanvasTop,
        patrimonioComponentYearlySeriesTop,
        patrimonioComponentYearlyChartTop,
        (chart) => { patrimonioComponentYearlyChartTop = chart; }
      );

      const patrimonioCurrentCanvas = document.getElementById('patrimonio-current-chart');
      const patrimonioCurrentSeries = document.getElementById('patrimonio-current-series');
      const patrimonioCurrentButtonsWrap = document.getElementById('patrimonio-current-buttons');
      const patrimonioYearlyCanvas = document.getElementById('patrimonio-yearly-chart');
      const patrimonioYearlySeries = document.getElementById('patrimonio-yearly-series');
      const patrimonioYearlyButtonsWrap = document.getElementById('patrimonio-yearly-buttons');
      const patrimonioComponentMonthlyCanvas = document.getElementById('patrimonio-component-monthly-chart');
      const patrimonioComponentMonthlySeries = document.getElementById('patrimonio-component-monthly-series');
      const patrimonioComponentYearlyCanvas = document.getElementById('patrimonio-component-yearly-chart');
      const patrimonioComponentYearlySeries = document.getElementById('patrimonio-component-yearly-series');
      let patrimonioCurrentChart = null;
      let patrimonioYearlyChart = null;
      let patrimonioComponentMonthlyChart = null;
      let patrimonioComponentYearlyChart = null;

      const renderPatrimonioCurrentChart = () => {
        if (!patrimonioCurrentCanvas || !patrimonioCurrentSeries || typeof Chart === 'undefined') return;
        patrimonioCurrentCanvas.style.width = '100%';
        patrimonioCurrentCanvas.style.height = '100%';
        const key = patrimonioCurrentSeries.value || 'saldo_final';
        setActiveButton(patrimonioCurrentButtonsWrap, 'data-patrimonio-current-key', key);
        const series = patrimonioCurrentSeriesMap[key];
        if (!series || !Array.isArray(series.labels) || series.labels.length === 0) return;
        if (patrimonioCurrentChart) patrimonioCurrentChart.destroy();
        patrimonioCurrentChart = new Chart(patrimonioCurrentCanvas, {
          type: 'bar',
          data: {
            labels: series.labels,
            datasets: [{
              label: series.label,
              data: asNullableNumberSeries(series.values || []),
              backgroundColor: ['#6b7280', '#2563eb'],
              borderColor: ['#4b5563', '#1d4ed8'],
              borderWidth: 1,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'nearest', intersect: true },
            plugins: { legend: { position: 'bottom' }, tooltip: { mode: 'nearest', intersect: true } },
            scales: { y: { beginAtZero: false } },
          },
        });
      };

      const renderPatrimonioYearlyChart = () => {
        if (!patrimonioYearlyCanvas || !patrimonioYearlySeries || typeof Chart === 'undefined') return;
        patrimonioYearlyCanvas.style.width = '100%';
        patrimonioYearlyCanvas.style.height = '100%';
        const key = patrimonioYearlySeries.value || 'saldo_final';
        setActiveButton(patrimonioYearlyButtonsWrap, 'data-patrimonio-yearly-key', key);
        const series = patrimonioYearlySeriesMap[key];
        if (!series || !Array.isArray(series.labels) || series.labels.length === 0) return;
        if (patrimonioYearlyChart) patrimonioYearlyChart.destroy();
        patrimonioYearlyChart = new Chart(patrimonioYearlyCanvas, {
          type: 'line',
          data: {
            labels: series.labels,
            datasets: [{
              label: series.label,
              data: asNullableNumberSeries(series.values || []),
              borderColor: '#2563eb',
              backgroundColor: '#2563eb',
              borderWidth: 2,
              tension: 0, spanGaps: false,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'nearest', intersect: true },
            plugins: { legend: { position: 'bottom' }, tooltip: { mode: 'nearest', intersect: true } },
            scales: { y: { beginAtZero: false } },
          },
        });
      };

      if (patrimonioCurrentSeries) patrimonioCurrentSeries.addEventListener('change', renderPatrimonioCurrentChart);
      if (patrimonioYearlySeries) patrimonioYearlySeries.addEventListener('change', renderPatrimonioYearlyChart);
      if (patrimonioComponentMonthlySeries) {
        patrimonioComponentMonthlySeries.addEventListener('change', () => {
          renderPatrimonioComponentMonthlyChart(
            patrimonioComponentMonthlyCanvas,
            patrimonioComponentMonthlySeries,
            patrimonioComponentMonthlyChart,
            (chart) => { patrimonioComponentMonthlyChart = chart; }
          );
        });
      }
      if (patrimonioComponentYearlySeries) {
        patrimonioComponentYearlySeries.addEventListener('change', () => {
          renderPatrimonioComponentYearlyChart(
            patrimonioComponentYearlyCanvas,
            patrimonioComponentYearlySeries,
            patrimonioComponentYearlyChart,
            (chart) => { patrimonioComponentYearlyChart = chart; }
          );
        });
      }
      patrimonioCurrentButtonsWrap?.querySelectorAll('button[data-patrimonio-current-key]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const key = btn.getAttribute('data-patrimonio-current-key') || 'saldo_final';
          if (patrimonioCurrentSeries) patrimonioCurrentSeries.value = key;
          renderPatrimonioCurrentChart();
        });
      });
      patrimonioYearlyButtonsWrap?.querySelectorAll('button[data-patrimonio-yearly-key]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const key = btn.getAttribute('data-patrimonio-yearly-key') || 'saldo_final';
          if (patrimonioYearlySeries) patrimonioYearlySeries.value = key;
          renderPatrimonioYearlyChart();
        });
      });
      document.getElementById('patrimonioChartCurrent')?.addEventListener('shown.bs.collapse', renderPatrimonioCurrentChart);
      document.getElementById('patrimonioChartYearly')?.addEventListener('shown.bs.collapse', renderPatrimonioYearlyChart);
      document.getElementById('patrimonioChartComponents')?.addEventListener('shown.bs.collapse', () => {
        renderPatrimonioComponentMonthlyChart(
          patrimonioComponentMonthlyCanvas,
          patrimonioComponentMonthlySeries,
          patrimonioComponentMonthlyChart,
          (chart) => { patrimonioComponentMonthlyChart = chart; }
        );
        renderPatrimonioComponentYearlyChart(
          patrimonioComponentYearlyCanvas,
          patrimonioComponentYearlySeries,
          patrimonioComponentYearlyChart,
          (chart) => { patrimonioComponentYearlyChart = chart; }
        );
      });
      renderPatrimonioCurrentChart();
      renderPatrimonioYearlyChart();
      renderPatrimonioComponentMonthlyChart(
        patrimonioComponentMonthlyCanvas,
        patrimonioComponentMonthlySeries,
        patrimonioComponentMonthlyChart,
        (chart) => { patrimonioComponentMonthlyChart = chart; }
      );
      renderPatrimonioComponentYearlyChart(
        patrimonioComponentYearlyCanvas,
        patrimonioComponentYearlySeries,
        patrimonioComponentYearlyChart,
        (chart) => { patrimonioComponentYearlyChart = chart; }
      );

      const flujoDirectoCanvas = document.getElementById('flujo-directo-chart');
      const flujoIndirectoCanvas = document.getElementById('flujo-indirecto-chart');
      const flujoDirectoCanvasTop = document.getElementById('flujo-directo-chart-top');
      const flujoIndirectoCanvasTop = document.getElementById('flujo-indirecto-chart-top');
      const flujoGapCanvas = document.getElementById('flujo-gap-chart');
      const flujoMonthlyHistoryCanvasTop = document.getElementById('flujo-monthly-history-chart-top');
      const flujoYearlyHistoryCanvasTop = document.getElementById('flujo-yearly-history-chart-top');
      const flujoMonthlyCrossCanvasTop = document.getElementById('flujo-monthly-cross-chart-top');
      const flujoMetricSelectorTop = document.getElementById('flujo-metric-selector-top');
      const flujoMetricsMultiTop = document.getElementById('flujo-metrics-multi-top');
      const flujoCrossAutoInsight = document.getElementById('flujo-cross-auto-insight');
      const flujoCrossChecks = Array.from(document.querySelectorAll('.flujo-cross-metric-check'));
      const flujoCrossSelectAllBtn = document.getElementById('flujo-cross-select-all');
      const flujoCrossClearAllBtn = document.getElementById('flujo-cross-clear-all');
      const flujoCrossRecommendedBtn = document.getElementById('flujo-cross-recommended');
      const flujoMonthlySeriesMap = <?php echo json_encode($flujoMonthlySeriesMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const flujoYearlySeriesMap = <?php echo json_encode($flujoYearlySeriesMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      let flujoMonthlyHistoryChartTop = null;
      let flujoYearlyHistoryChartTop = null;
      let flujoMonthlyCrossChartTop = null;
      const flujoVariacionReal = <?php echo json_encode((float)($flujoCajaSummary['variacion_efectivo'] ?? 0.0)); ?>;
      const flujoInversion = <?php echo json_encode((float)($flujoCajaSummary['flujo_inversion'] ?? 0.0)); ?>;
      const flujoFinanciacion = <?php echo json_encode((float)($flujoCajaSummary['flujo_financiacion'] ?? 0.0)); ?>;
      const flujoOperacionDirecta = <?php echo json_encode((float)($flujoCajaSummary['flujo_operacion_directo'] ?? 0.0)); ?>;
      const flujoOperacionIndirecta = <?php echo json_encode((float)($flujoCajaSummary['flujo_operacion_indirecto'] ?? 0.0)); ?>;
      const flujoBrechaOperativa = flujoOperacionDirecta - flujoOperacionIndirecta;

      const renderFlujoChart = (canvas, titulo, opValue) => {
        if (!canvas || typeof Chart === 'undefined') return;
        new Chart(canvas, {
          type: 'bar',
          data: {
            labels: ['Operacion', 'Inversion', 'Financiacion', 'Variacion real'],
            datasets: [{
              label: titulo,
              data: [opValue, flujoInversion, flujoFinanciacion, flujoVariacionReal],
              backgroundColor: ['#2563eb', '#ef4444', '#16a34a', '#6b7280'],
              borderColor: ['#1d4ed8', '#dc2626', '#15803d', '#4b5563'],
              borderWidth: 1,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { position: 'bottom' },
              tooltip: { mode: 'nearest', intersect: true },
            },
          },
        });
      };

      renderFlujoChart(flujoDirectoCanvas, 'Metodo directo', flujoOperacionDirecta);
      renderFlujoChart(flujoIndirectoCanvas, 'Metodo indirecto', flujoOperacionIndirecta);
      renderFlujoChart(flujoDirectoCanvasTop, 'Metodo directo', flujoOperacionDirecta);
      renderFlujoChart(flujoIndirectoCanvasTop, 'Metodo indirecto', flujoOperacionIndirecta);
      if (flujoGapCanvas && typeof Chart !== 'undefined') {
        new Chart(flujoGapCanvas, {
          type: 'bar',
          data: {
            labels: ['Operacion directo', 'Operacion indirecto', 'Brecha operativa'],
            datasets: [{
              label: 'Comparativo entre metodos',
              data: [flujoOperacionDirecta, flujoOperacionIndirecta, flujoBrechaOperativa],
              backgroundColor: ['#2563eb', '#16a34a', '#f59e0b'],
              borderColor: ['#1d4ed8', '#15803d', '#d97706'],
              borderWidth: 1,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { position: 'bottom' },
              tooltip: { mode: 'nearest', intersect: true },
            },
          },
        });
      }

      const renderFlujoHistoryTop = () => {
        if (!flujoMetricSelectorTop || typeof Chart === 'undefined') return;
        const metricKey = flujoMetricSelectorTop.value || 'variacion_efectivo';
        const monthlySeries = flujoMonthlySeriesMap[metricKey];
        const yearlySeries = flujoYearlySeriesMap[metricKey];
        if (flujoMonthlyHistoryCanvasTop && monthlySeries && Array.isArray(monthlySeries.labels) && monthlySeries.labels.length > 0) {
          if (flujoMonthlyHistoryChartTop) flujoMonthlyHistoryChartTop.destroy();
          flujoMonthlyHistoryChartTop = new Chart(flujoMonthlyHistoryCanvasTop, {
            type: 'bar',
            data: {
              labels: monthlySeries.labels,
              datasets: [{
                label: monthlySeries.label,
                data: numSeries(monthlySeries.values || []),
                backgroundColor: '#2563eb',
                borderColor: '#1d4ed8',
                borderWidth: 1,
              }],
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } },
          });
        }
        if (flujoYearlyHistoryCanvasTop && yearlySeries && Array.isArray(yearlySeries.labels) && yearlySeries.labels.length > 0) {
          if (flujoYearlyHistoryChartTop) flujoYearlyHistoryChartTop.destroy();
          flujoYearlyHistoryChartTop = new Chart(flujoYearlyHistoryCanvasTop, {
            type: 'line',
            data: {
              labels: yearlySeries.labels,
              datasets: [{
                label: yearlySeries.label,
                data: numSeries(yearlySeries.values || []),
                borderColor: '#0ea5e9',
                backgroundColor: '#0ea5e9',
                borderWidth: 2,
                tension: 0.25,
              }],
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } },
          });
        }
      };
      const flujoCrossPalette = [
        { bg: 'rgba(37, 99, 235, 0.20)', border: '#2563eb' },
        { bg: 'rgba(22, 163, 74, 0.20)', border: '#16a34a' },
        { bg: 'rgba(239, 68, 68, 0.20)', border: '#ef4444' },
        { bg: 'rgba(14, 165, 233, 0.20)', border: '#0ea5e9' },
        { bg: 'rgba(168, 85, 247, 0.20)', border: '#a855f7' },
        { bg: 'rgba(245, 158, 11, 0.20)', border: '#f59e0b' },
        { bg: 'rgba(20, 184, 166, 0.20)', border: '#14b8a6' },
        { bg: 'rgba(107, 114, 128, 0.20)', border: '#6b7280' },
      ];
      const formatMoneyChartEs = (value) => {
        const num = Number(value || 0);
        return new Intl.NumberFormat('es-CO', {
          minimumFractionDigits: 0,
          maximumFractionDigits: 2,
        }).format(num);
      };
      const flujoCrossDefaultKeys = ['flujo_operacion_indirecto', 'flujo_inversion', 'flujo_financiacion', 'conciliacion_indirecta', 'variacion_efectivo'];
      const renderFlujoMonthlyCrossTop = () => {
        if (!flujoMonthlyCrossCanvasTop || !flujoMetricsMultiTop || typeof Chart === 'undefined') return;
        const selectedKeys = flujoCrossChecks
          .filter((checkbox) => checkbox.checked)
          .map((checkbox) => String(checkbox.value || ''));
        const effectiveKeys = selectedKeys.length > 0 ? selectedKeys : flujoCrossDefaultKeys;
        const firstSeries = flujoMonthlySeriesMap[effectiveKeys[0]];
        if (!firstSeries || !Array.isArray(firstSeries.labels) || firstSeries.labels.length === 0) return;
        const datasets = [];
        effectiveKeys.forEach((metricKey, index) => {
          const series = flujoMonthlySeriesMap[metricKey];
          if (!series || !Array.isArray(series.values)) return;
          const palette = flujoCrossPalette[index % flujoCrossPalette.length];
          datasets.push({
            label: String(series.label || metricKey),
            data: numSeries(series.values || []),
            borderColor: palette.border,
            backgroundColor: palette.bg,
            borderWidth: 2,
            tension: 0.2,
            fill: false,
          });
        });
        if (datasets.length === 0) return;
        if (flujoMonthlyCrossChartTop) flujoMonthlyCrossChartTop.destroy();
        flujoMonthlyCrossChartTop = new Chart(flujoMonthlyCrossCanvasTop, {
          type: 'line',
          data: {
            labels: firstSeries.labels,
            datasets,
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'nearest', intersect: true },
            plugins: {
              legend: { position: 'bottom' },
              tooltip: {
                mode: 'nearest',
                intersect: true,
                callbacks: {
                  label: (context) => {
                    const dsLabel = String(context.dataset?.label || '');
                    const y = context.parsed?.y ?? 0;
                    return dsLabel + ': ' + formatMoneyChartEs(y);
                  },
                },
              },
            },
            scales: {
              y: {
                beginAtZero: false,
                ticks: {
                  callback: (value) => formatMoneyChartEs(value),
                },
              },
            },
          },
        });
        const lastIndex = Math.max(0, (firstSeries.labels || []).length - 1);
        const prevIndex = Math.max(0, lastIndex - 1);
        const opSeries = flujoMonthlySeriesMap['flujo_operacion_indirecto'];
        const cxcSeries = flujoMonthlySeriesMap['variacion_cxc'];
        const cxpSeries = flujoMonthlySeriesMap['variacion_cxp'];
        const invtSeries = flujoMonthlySeriesMap['variacion_inventarios'];
        const selectedMap = {};
        effectiveKeys.forEach((k) => { selectedMap[k] = true; });
        const autoNotes = [];
        if (
          selectedMap['flujo_operacion_indirecto'] &&
          selectedMap['variacion_cxc'] &&
          selectedMap['variacion_cxp'] &&
          selectedMap['variacion_inventarios'] &&
          opSeries && cxcSeries && cxpSeries && invtSeries
        ) {
          const opNow = Number(opSeries.values?.[lastIndex] || 0);
          const opPrev = Number(opSeries.values?.[prevIndex] || 0);
          const cxcNow = Number(cxcSeries.values?.[lastIndex] || 0);
          const invtNow = Number(invtSeries.values?.[lastIndex] || 0);
          const cxpNow = Number(cxpSeries.values?.[lastIndex] || 0);
          if (opNow < opPrev && cxcNow > 0 && invtNow > 0) {
            autoNotes.push('Capital de trabajo presionando caja: suben CxC e inventarios mientras cae operacion.');
          }
          if (opNow < 0 && cxpNow < 0) {
            autoNotes.push('Alerta de pagos: operacion negativa y CxP bajando (salida de caja por proveedores/pasivos).');
          }
          if (opNow > 0 && cxpNow > 0) {
            autoNotes.push('Soporte de proveedores: CxP al alza esta apalancando la caja operativa.');
          }
        }
        if (selectedMap['flujo_financiacion'] && selectedMap['variacion_efectivo']) {
          const finSeries = flujoMonthlySeriesMap['flujo_financiacion'];
          const efeSeries = flujoMonthlySeriesMap['variacion_efectivo'];
          const opSeries2 = flujoMonthlySeriesMap['flujo_operacion_indirecto'];
          const finNow = Number(finSeries?.values?.[lastIndex] || 0);
          const efeNow = Number(efeSeries?.values?.[lastIndex] || 0);
          const opNow = Number(opSeries2?.values?.[lastIndex] || 0);
          if (efeNow > 0 && finNow > 0 && opNow <= 0) {
            autoNotes.push('La mejora de caja del ultimo mes parece venir de financiacion, no de operacion.');
          }
        }
        if (flujoCrossAutoInsight) {
          flujoCrossAutoInsight.textContent = autoNotes.length > 0
            ? ('Observacion automatica: ' + autoNotes.join(' | '))
            : 'Observacion automatica: sin alertas concluyentes en la combinacion actual; revisa tendencia de 2-3 meses y magnitud de picos.';
        }
      };
      if (flujoMetricSelectorTop) flujoMetricSelectorTop.addEventListener('change', renderFlujoHistoryTop);
      flujoCrossChecks.forEach((checkbox) => {
        checkbox.addEventListener('change', renderFlujoMonthlyCrossTop);
      });
      if (flujoCrossSelectAllBtn) {
        flujoCrossSelectAllBtn.addEventListener('click', () => {
          flujoCrossChecks.forEach((checkbox) => { checkbox.checked = true; });
          renderFlujoMonthlyCrossTop();
        });
      }
      if (flujoCrossClearAllBtn) {
        flujoCrossClearAllBtn.addEventListener('click', () => {
          flujoCrossChecks.forEach((checkbox) => { checkbox.checked = false; });
          renderFlujoMonthlyCrossTop();
        });
      }
      if (flujoCrossRecommendedBtn) {
        flujoCrossRecommendedBtn.addEventListener('click', () => {
          flujoCrossChecks.forEach((checkbox) => {
            checkbox.checked = flujoCrossDefaultKeys.includes(String(checkbox.value || ''));
          });
          renderFlujoMonthlyCrossTop();
        });
      }
      renderFlujoHistoryTop();
      renderFlujoMonthlyCrossTop();

      const autoPrint = <?php echo $autoPrintView ? 'true' : 'false'; ?>;
      const printView = <?php echo $isPrintView ? 'true' : 'false'; ?>;
      const packageExportView = <?php echo $packageExportView ? 'true' : 'false'; ?>;
      if (autoPrint && printView) {
        window.setTimeout(function () {
          window.print();
        }, 500);
      }
      if (packageExportView && !printView) {
        const packagePanel = document.getElementById('package-export-panel');
        if (packagePanel && typeof packagePanel.scrollIntoView === 'function') {
          packagePanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }

      // Exportacion de paquete: funciona por links directos (sin depender de JS).
    })();
  </script>
</body>

</html>

