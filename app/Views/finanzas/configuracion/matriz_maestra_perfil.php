<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
$suggestResultGroup = static function (string $itemType, string $itemSubtype, string $itemCode, string $current): string {
  $currentValue = trim($current);
  if ($currentValue !== '') {
    return $currentValue;
  }
  if ($itemType !== 'cuenta') {
    return '';
  }
  $code = preg_replace('/\D+/', '', $itemCode) ?? '';
  if ($code === '') {
    return '';
  }
  $prefix2 = substr($code, 0, 2);
  if ($prefix2 === '41' || $prefix2 === '42') {
    return $prefix2;
  }
  $prefix1 = substr($code, 0, 1);
  if (in_array($prefix1, ['4', '5', '6', '7'], true)) {
    return $prefix1;
  }
  if ($itemSubtype === 'resultado' && $prefix1 !== '') {
    return $prefix1;
  }
  return '';
};
$suggestBalanceClass = static function (string $itemType, string $itemCode, string $current): string {
  $currentValue = trim($current);
  if ($currentValue !== '') {
    return $currentValue;
  }
  if ($itemType !== 'cuenta') {
    return '';
  }
  $code = preg_replace('/\D+/', '', $itemCode) ?? '';
  if ($code === '') {
    return '';
  }
  $prefix1 = substr($code, 0, 1);
  $prefix2 = substr($code, 0, 2);
  if (in_array($prefix2, ['11', '12', '13', '14'], true)) {
    return 'AC';
  }
  if (in_array($prefix2, ['15', '16', '17', '18', '19'], true)) {
    return 'ANC';
  }
  if (in_array($prefix2, ['21', '22', '23', '24', '25', '28'], true)) {
    return 'PC';
  }
  if (in_array($prefix2, ['25', '26', '27', '28', '29'], true)) {
    return 'PNC';
  }
  if ($prefix1 === '3') {
    return 'PAT';
  }
  return '';
};
$selectedConfigView = isset($selectedConfigView) ? strtolower(trim((string)$selectedConfigView)) : 'todo';
if (!in_array($selectedConfigView, ['todo', 'balan', 'res', 'indd', 'reco', 'ctrl'], true)) {
  $selectedConfigView = 'balan';
}
$selectedIndicatorFocus = isset($selectedIndicatorFocus) ? strtolower(trim((string)$selectedIndicatorFocus)) : 'todos';
if (!in_array($selectedIndicatorFocus, ['todos', 'rojo'], true)) {
  $selectedIndicatorFocus = 'todos';
}
$allRows = isset($rows) && is_array($rows) ? $rows : [];
$rows = [];
foreach ($allRows as $row) {
  if (!is_array($row)) {
    continue;
  }
  $itemTypeFilter = strtolower(trim((string)($row['item_tipo'] ?? '')));
  $itemSubtypeFilter = strtolower(trim((string)($row['item_subtipo'] ?? '')));
  if ($selectedConfigView === 'balan' && !($itemTypeFilter === 'cuenta' && $itemSubtypeFilter === 'balance')) {
    continue;
  }
  if ($selectedConfigView === 'res' && !($itemTypeFilter === 'cuenta' && $itemSubtypeFilter === 'resultado')) {
    continue;
  }
  if ($selectedConfigView === 'indd' && $itemTypeFilter !== 'indicador') {
    continue;
  }
  if ($selectedConfigView === 'reco' || $selectedConfigView === 'ctrl') {
    continue;
  }
  $rows[] = $row;
}
$indicatorSnapshot = isset($indicatorSnapshot) && is_array($indicatorSnapshot)
  ? $indicatorSnapshot
  : ['rows' => [], 'summary' => [], 'analysis' => [], 'error' => ''];
$indicatorRows = isset($indicatorSnapshot['rows']) && is_array($indicatorSnapshot['rows']) ? $indicatorSnapshot['rows'] : [];
$indicatorSummary = isset($indicatorSnapshot['summary']) && is_array($indicatorSnapshot['summary']) ? $indicatorSnapshot['summary'] : [];
$indicatorAnalysis = isset($indicatorSnapshot['analysis']) && is_array($indicatorSnapshot['analysis']) ? $indicatorSnapshot['analysis'] : [];
$indicatorCalculationRows = isset($indicatorSnapshot['calculation_rows']) && is_array($indicatorSnapshot['calculation_rows']) ? $indicatorSnapshot['calculation_rows'] : [];
$indicatorComponentChecklistRows = isset($indicatorSnapshot['component_checklist']['rows']) && is_array($indicatorSnapshot['component_checklist']['rows'])
  ? $indicatorSnapshot['component_checklist']['rows']
  : [];
$indicatorAuditRows = isset($indicatorSnapshot['audit_rows']) && is_array($indicatorSnapshot['audit_rows']) ? $indicatorSnapshot['audit_rows'] : [];
$controlCompareRows = isset($indicatorSnapshot['control_compare_rows']) && is_array($indicatorSnapshot['control_compare_rows']) ? $indicatorSnapshot['control_compare_rows'] : [];
$integralInsights = isset($indicatorSnapshot['integral_insights']) && is_array($indicatorSnapshot['integral_insights']) ? $indicatorSnapshot['integral_insights'] : ['summary' => [], 'rows' => []];
$integralSummary = isset($integralInsights['summary']) && is_array($integralInsights['summary']) ? $integralInsights['summary'] : [];
$integralRows = isset($integralInsights['rows']) && is_array($integralInsights['rows']) ? $integralInsights['rows'] : [];
$indicatorError = trim((string)($indicatorSnapshot['error'] ?? ''));
$indicatorTrend = isset($indicatorTrend) && is_array($indicatorTrend)
  ? $indicatorTrend
  : ['codes' => [], 'selected_code' => '', 'selected_name' => '', 'years' => [], 'actual' => [], 'target' => [], 'error' => ''];
$trendCodes = isset($indicatorTrend['codes']) && is_array($indicatorTrend['codes']) ? $indicatorTrend['codes'] : [];
$trendSelectedCode = trim((string)($indicatorTrend['selected_code'] ?? ''));
$trendSelectedName = trim((string)($indicatorTrend['selected_name'] ?? ''));
$trendYears = isset($indicatorTrend['years']) && is_array($indicatorTrend['years']) ? $indicatorTrend['years'] : [];
$trendActualNiif = isset($indicatorTrend['actual_niif']) && is_array($indicatorTrend['actual_niif']) ? $indicatorTrend['actual_niif'] : [];
$trendActualGerencial = isset($indicatorTrend['actual_gerencial']) && is_array($indicatorTrend['actual_gerencial']) ? $indicatorTrend['actual_gerencial'] : [];
$trendTarget = isset($indicatorTrend['target']) && is_array($indicatorTrend['target']) ? $indicatorTrend['target'] : [];
$trendUnit = strtolower(trim((string)($indicatorTrend['unit'] ?? '')));
$trendFormula = trim((string)($indicatorTrend['formula'] ?? ''));
$trendTargetSource = trim((string)($indicatorTrend['target_source'] ?? ''));
$trendComponentValues = isset($indicatorTrend['component_values']) && is_array($indicatorTrend['component_values']) ? $indicatorTrend['component_values'] : [];
$trendAccountValues = isset($indicatorTrend['account_values']) && is_array($indicatorTrend['account_values']) ? $indicatorTrend['account_values'] : [];
$trendOperativeValues = isset($indicatorTrend['operativa_values']) && is_array($indicatorTrend['operativa_values']) ? $indicatorTrend['operativa_values'] : [];
$trendOperativeSource = trim((string)($indicatorTrend['operativa_source'] ?? ''));
$gastosConc51 = null;
$gastosConc5160 = null;
$gastosConcValor = null;
foreach ($trendAccountValues as $accConcRow) {
  if (!is_array($accConcRow)) {
    continue;
  }
  $accComponents = isset($accConcRow['componentes']) && is_array($accConcRow['componentes']) ? $accConcRow['componentes'] : [];
  $accComponentsText = strtoupper(implode(',', array_map('strval', $accComponents)));
  if (!str_contains($accComponentsText, 'C_GASTOS_OPERATIVOS')) {
    continue;
  }
  $accRuleCode = preg_replace('/\D+/', '', (string)($accConcRow['cuenta_codigo'] ?? '')) ?? '';
  $accRuleValue = array_key_exists('niif', $accConcRow) && $accConcRow['niif'] !== null && is_numeric((string)$accConcRow['niif'])
    ? (float)$accConcRow['niif']
    : null;
  if ($accRuleCode === '51') {
    $gastosConc51 = $accRuleValue;
  } elseif ($accRuleCode === '5160') {
    $gastosConc5160 = $accRuleValue;
  }
}
foreach ($trendComponentValues as $compConcRow) {
  if (!is_array($compConcRow)) {
    continue;
  }
  $compCode = strtoupper(trim((string)($compConcRow['codigo'] ?? '')));
  if ($compCode !== 'C_GASTOS_OPERATIVOS') {
    continue;
  }
  $gastosConcValor = array_key_exists('niif', $compConcRow) && $compConcRow['niif'] !== null && is_numeric((string)$compConcRow['niif'])
    ? (float)$compConcRow['niif']
    : null;
  break;
}
$recaudosUploadUrl = $url('finanzas/subidas/otros-indicadores-mensual') . '?area_id=' . (int)$selectedAreaId . '&anio=' . (int)$selectedYear;
$recaudosSaldoCarteraUrl = $url('finanzas/recaudos/saldo-cartera') . '?area_id=' . (int)$selectedAreaId . '&anio=' . (int)$selectedYear;
$recaudosCobranzaUrl = $url('finanzas/recaudos/indicadores-cobranza') . '?area_id=' . (int)$selectedAreaId . '&anio=' . (int)$selectedYear;
$trendScopeUpper = strtoupper(trim($trendSelectedCode . ' ' . $trendSelectedName . ' ' . $trendFormula));
$isCarteraTrend = str_contains($trendScopeUpper, 'CARTERA')
  || str_contains($trendScopeUpper, 'RECAUDO')
  || str_contains($trendScopeUpper, 'COBRANZA')
  || str_contains($trendScopeUpper, '1305')
  || str_contains($trendScopeUpper, '1380');
$trendIsPercent = $trendUnit === '%' || str_contains($trendUnit, 'porcentaje') || str_contains($trendUnit, 'pct');
$formatTrendValue = static function (?float $value) use ($trendIsPercent): string {
  if ($value === null) {
    return 'N/A';
  }
  $formatted = number_format($value, 2, ',', '.');
  return $trendIsPercent ? ($formatted . '%') : $formatted;
};
$formatComponentValue = static function (?float $value): string {
  if ($value === null) {
    return 'N/A';
  }
  return number_format($value, 2, ',', '.');
};
$replaceFormulaWithValues = static function (string $formula, array $valueMap): string {
  $expanded = strtoupper(trim($formula));
  if ($expanded === '') {
    return '';
  }
  if ($valueMap === []) {
    return $expanded;
  }
  $keys = array_keys($valueMap);
  usort($keys, static fn(string $a, string $b): int => strlen($b) <=> strlen($a));
  foreach ($keys as $token) {
    $safeToken = strtoupper(trim($token));
    if ($safeToken === '') {
      continue;
    }
    $rawValue = $valueMap[$token];
    $label = $rawValue !== null && is_numeric((string)$rawValue)
      ? number_format((float)$rawValue, 2, ',', '.')
      : 'N/A';
    $expanded = (string)preg_replace('/\b' . preg_quote($safeToken, '/') . '\b/', $label, $expanded);
  }
  return $expanded;
};
$trendYtd = array_key_exists('ytd', $indicatorTrend) && $indicatorTrend['ytd'] !== null && is_numeric((string)$indicatorTrend['ytd']) ? (float)$indicatorTrend['ytd'] : null;
$trendMonthsLoaded = isset($indicatorTrend['months_loaded']) ? max(0, (int)$indicatorTrend['months_loaded']) : 0;
$trendProgressPct = array_key_exists('progress_pct', $indicatorTrend) && $indicatorTrend['progress_pct'] !== null && is_numeric((string)$indicatorTrend['progress_pct']) ? (float)$indicatorTrend['progress_pct'] : null;
$trendProjectionClose = array_key_exists('projection_close', $indicatorTrend) && $indicatorTrend['projection_close'] !== null && is_numeric((string)$indicatorTrend['projection_close']) ? (float)$indicatorTrend['projection_close'] : null;
$trendError = trim((string)($indicatorTrend['error'] ?? ''));
$lastNumeric = static function (array $values): ?float {
  for ($i = count($values) - 1; $i >= 0; $i--) {
    $value = $values[$i] ?? null;
    if ($value !== null && is_numeric((string)$value)) {
      return (float)$value;
    }
  }
  return null;
};
$currentNiifValue = $lastNumeric($trendActualNiif);
$currentGerencialValue = $lastNumeric($trendActualGerencial);
$targetValueNow = $lastNumeric($trendTarget);
foreach ($trendYears as $idx => $yearPoint) {
  if ((int)$yearPoint !== (int)$selectedYear) {
    continue;
  }
  $yearNiif = $trendActualNiif[$idx] ?? null;
  $yearGer = $trendActualGerencial[$idx] ?? null;
  $yearTarget = $trendTarget[$idx] ?? null;
  if ($yearNiif !== null && is_numeric((string)$yearNiif)) {
    $currentNiifValue = (float)$yearNiif;
  }
  if ($yearGer !== null && is_numeric((string)$yearGer)) {
    $currentGerencialValue = (float)$yearGer;
  }
  if ($yearTarget !== null && is_numeric((string)$yearTarget)) {
    $targetValueNow = (float)$yearTarget;
  }
  break;
}
$trendComponentMapNiif = [];
$trendComponentMapGerencial = [];
foreach ($trendComponentValues as $trendComponentRow) {
  if (!is_array($trendComponentRow)) {
    continue;
  }
  $trendComponentCode = strtoupper(trim((string)($trendComponentRow['codigo'] ?? '')));
  if ($trendComponentCode === '') {
    continue;
  }
  $trendComponentMapNiif[$trendComponentCode] = (
    array_key_exists('niif', $trendComponentRow) && $trendComponentRow['niif'] !== null && is_numeric((string)$trendComponentRow['niif'])
  ) ? (float)$trendComponentRow['niif'] : null;
  $trendComponentMapGerencial[$trendComponentCode] = (
    array_key_exists('gerencial', $trendComponentRow) && $trendComponentRow['gerencial'] !== null && is_numeric((string)$trendComponentRow['gerencial'])
  ) ? (float)$trendComponentRow['gerencial'] : null;
}
$trendFormulaExpandedNiif = $replaceFormulaWithValues($trendFormula, $trendComponentMapNiif);
$trendFormulaExpandedGerencial = $replaceFormulaWithValues($trendFormula, $trendComponentMapGerencial);
$selectedIndicatorScope = strtoupper($trendSelectedCode . ' ' . $trendSelectedName);
$isLowerBetterIndicator = str_contains($selectedIndicatorScope, 'DIAS_')
  || str_contains($selectedIndicatorScope, 'ENDEUD')
  || str_contains($selectedIndicatorScope, 'APALANC')
  || str_contains($selectedIndicatorScope, 'SALDO_CARTERA_SOBRE_FACTURACION')
  || str_contains($selectedIndicatorScope, 'INDICE_ENDEUDAMIENTO')
  || str_contains($selectedIndicatorScope, 'ENDEUDAMIENTO_TOTAL');
$trendSlopeText = 'estable';
if (count($trendActualNiif) >= 2) {
  $prev = null;
  $curr = null;
  for ($i = count($trendActualNiif) - 1; $i >= 0; $i--) {
    $v = $trendActualNiif[$i] ?? null;
    if ($v === null || !is_numeric((string)$v)) {
      continue;
    }
    if ($curr === null) {
      $curr = (float)$v;
      continue;
    }
    $prev = (float)$v;
    break;
  }
  if ($curr !== null && $prev !== null) {
    if ($curr > $prev + 0.000001) {
      $trendSlopeText = 'ascendente';
    } elseif ($curr < $prev - 0.000001) {
      $trendSlopeText = 'descendente';
    }
  }
}
$whereAreWeText = 'Sin datos suficientes del indicador seleccionado.';
if ($currentNiifValue !== null) {
  $whereAreWeText = 'NIIF actual: ' . $formatTrendValue($currentNiifValue)
    . ($currentGerencialValue !== null ? ' | Gerencial actual: ' . $formatTrendValue($currentGerencialValue) : '')
    . ($trendProgressPct !== null ? ' | Avance vs meta: ' . number_format($trendProgressPct, 2, ',', '.') . '%' : '');
}
$whereToReachText = $targetValueNow !== null
  ? 'Objetivo definido: ' . $formatTrendValue($targetValueNow)
  : 'Definir objetivo cuantitativo para el indicador y su fecha de corte.';
$expectedTrendText = 'Tendencia observada: ' . $trendSlopeText . '. '
  . ($isLowerBetterIndicator
    ? 'Esperado: tendencia descendente controlada (menor es mejor).'
    : 'Esperado: tendencia ascendente sostenida (mayor es mejor).');
$riskIfFailText = $isLowerBetterIndicator
  ? 'Si no se cumple, aumenta presion sobre caja y endeudamiento; se deteriora la estabilidad financiera.'
  : 'Si no se cumple, cae la eficiencia/rentabilidad del capital y se limita el crecimiento sostenible.';
$normalizeTrafficLevel = static function (string $level): string {
  $value = strtolower(trim($level));
  if ($value === 'rojo' || $value === 'red') {
    return 'rojo';
  }
  if ($value === 'amarillo' || $value === 'yellow') {
    return 'amarillo';
  }
  if ($value === 'verde' || $value === 'green') {
    return 'verde';
  }
  return 'gris';
};
$trafficWeight = static function (string $level): int {
  return match ($level) {
    'rojo' => 4,
    'amarillo' => 3,
    'gris' => 2,
    default => 1,
  };
};
$trafficLabel = static function (string $level): string {
  return match ($level) {
    'rojo' => 'Critico',
    'amarillo' => 'Alerta',
    'verde' => 'Estable',
    default => 'Sin dato',
  };
};
$trafficBadgeClass = static function (string $level): string {
  return match ($level) {
    'rojo' => 'text-bg-danger',
    'amarillo' => 'text-bg-warning',
    'verde' => 'text-bg-success',
    default => 'text-bg-secondary',
  };
};
$trafficRowClass = static function (string $level): string {
  return match ($level) {
    'rojo' => 'table-danger',
    'amarillo' => 'table-warning',
    'verde' => 'table-success',
    default => 'table-light',
  };
};
$niifTopRows = [];
foreach ($indicatorRows as $indicatorRow) {
  if (!is_array($indicatorRow)) {
    continue;
  }
  $annual = array_key_exists('anual', $indicatorRow) && $indicatorRow['anual'] !== null && is_numeric((string)$indicatorRow['anual'])
    ? (float)$indicatorRow['anual']
    : null;
  $meta = array_key_exists('meta', $indicatorRow) && $indicatorRow['meta'] !== null && is_numeric((string)$indicatorRow['meta'])
    ? (float)$indicatorRow['meta']
    : null;
  $metaRecommended = array_key_exists('meta_recomendada', $indicatorRow) && $indicatorRow['meta_recomendada'] !== null && is_numeric((string)$indicatorRow['meta_recomendada'])
    ? (float)$indicatorRow['meta_recomendada']
    : null;
  $recommendedHorizonDays = array_key_exists('meta_recomendada_horizonte_dias', $indicatorRow) && $indicatorRow['meta_recomendada_horizonte_dias'] !== null && is_numeric((string)$indicatorRow['meta_recomendada_horizonte_dias'])
    ? (int)$indicatorRow['meta_recomendada_horizonte_dias']
    : null;
  $compliancePct = array_key_exists('cumplimiento_meta_pct', $indicatorRow) && $indicatorRow['cumplimiento_meta_pct'] !== null && is_numeric((string)$indicatorRow['cumplimiento_meta_pct'])
    ? (float)$indicatorRow['cumplimiento_meta_pct']
    : null;
  $planOwner = trim((string)($indicatorRow['plan_responsable'] ?? ''));
  $planDueDate = trim((string)($indicatorRow['plan_fecha_compromiso'] ?? ''));
  $corporateLevel = $normalizeTrafficLevel((string)($indicatorRow['_traffic_corporate_level'] ?? 'gris'));
  $corporateReason = trim((string)($indicatorRow['_traffic_corporate_reason'] ?? ''));
  $niifTopRows[] = [
    'codigo' => trim((string)($indicatorRow['codigo'] ?? '')),
    'nombre' => trim((string)($indicatorRow['nombre'] ?? '')),
    'anual' => $annual,
    'meta' => $meta,
    'meta_recomendada' => $metaRecommended,
    'meta_objetivo' => $meta ?? $metaRecommended,
    'horizonte_dias' => $recommendedHorizonDays,
    'cumplimiento_pct' => $compliancePct,
    'plan_owner' => $planOwner,
    'plan_due_date' => $planDueDate,
    'brecha' => ($annual !== null && $meta !== null) ? ($annual - $meta) : null,
    'corporate_level' => $corporateLevel,
    'corporate_label' => $trafficLabel($corporateLevel),
    'corporate_reason' => $corporateReason !== '' ? $corporateReason : 'Sin detalle adicional.',
  ];
}
usort($niifTopRows, function (array $a, array $b) use ($trafficWeight): int {
  $aLevel = (string)($a['corporate_level'] ?? 'gris');
  $bLevel = (string)($b['corporate_level'] ?? 'gris');
  $aWeight = $trafficWeight($aLevel);
  $bWeight = $trafficWeight($bLevel);
  if ($aWeight !== $bWeight) {
    return $bWeight <=> $aWeight;
  }
  $aAnnual = $a['anual'] ?? null;
  $bAnnual = $b['anual'] ?? null;
  if ($aAnnual === null && $bAnnual === null) {
    return strcmp((string)($a['codigo'] ?? ''), (string)($b['codigo'] ?? ''));
  }
  if ($aAnnual === null) {
    return 1;
  }
  if ($bAnnual === null) {
    return -1;
  }
  return abs((float)$bAnnual) <=> abs((float)$aAnnual);
});
$niifTopRows = array_values($niifTopRows);
$criticalRows = array_values(array_filter($niifTopRows, static fn(array $row): bool => (string)($row['corporate_level'] ?? '') === 'rojo'));
$warningRows = array_values(array_filter($niifTopRows, static fn(array $row): bool => (string)($row['corporate_level'] ?? '') === 'amarillo'));
$niifDisplayRows = $selectedIndicatorFocus === 'rojo' ? $criticalRows : $niifTopRows;
$suggestResponsible = static function (string $code, string $name): string {
  $scope = strtoupper($code . ' ' . $name);
  if (str_contains($scope, 'CARTERA') || str_contains($scope, 'RECAUDO') || str_contains($scope, 'COBRANZA')) {
    return 'Lider de Cartera';
  }
  if (str_contains($scope, 'ENDEUD') || str_contains($scope, 'APALANC') || str_contains($scope, 'INTERES') || str_contains($scope, 'CAPITAL')) {
    return 'Direccion Financiera';
  }
  if (str_contains($scope, 'MARGEN') || str_contains($scope, 'INGRESO') || str_contains($scope, 'EBITDA') || str_contains($scope, 'OPERAC')) {
    return 'Gerencia Comercial';
  }
  if (str_contains($scope, 'ROA') || str_contains($scope, 'ROE') || str_contains($scope, 'ROIC') || str_contains($scope, 'ROCE') || str_contains($scope, 'ROI') || str_contains($scope, 'NOPAT')) {
    return 'Gerencia General';
  }
  return 'Direccion Financiera';
};
$isLowerBetter = static function (string $code, string $name): bool {
  $scope = strtoupper($code . ' ' . $name);
  return str_contains($scope, 'DIAS_')
    || str_contains($scope, 'ENDEUD')
    || str_contains($scope, 'APALANC')
    || str_contains($scope, 'SALDO_CARTERA_SOBRE_FACTURACION')
    || str_contains($scope, 'INDICE_ENDEUDAMIENTO')
    || str_contains($scope, 'ENDEUDAMIENTO_TOTAL');
};
$today = new DateTimeImmutable('today');
$buildActionPlanRow = function (array $row, string $priority) use ($suggestResponsible, $isLowerBetter, $today): array {
  $code = (string)($row['codigo'] ?? '');
  $name = (string)($row['nombre'] ?? '');
  $annual = isset($row['anual']) && $row['anual'] !== null ? (float)$row['anual'] : null;
  $configuredTarget = isset($row['meta']) && $row['meta'] !== null ? (float)$row['meta'] : null;
  $recommendedTarget = isset($row['meta_recomendada']) && $row['meta_recomendada'] !== null ? (float)$row['meta_recomendada'] : null;
  $targetValue = $configuredTarget ?? $recommendedTarget;
  if ($targetValue === null && $annual !== null) {
    $targetValue = $isLowerBetter($code, $name)
      ? ($annual * 0.90)
      : ($annual * 1.10);
  }
  $horizonDays = isset($row['horizonte_dias']) && (int)$row['horizonte_dias'] > 0 ? (int)$row['horizonte_dias'] : 90;
  $existingDueDate = trim((string)($row['plan_due_date'] ?? ''));
  $dueDate = $existingDueDate !== '' ? $existingDueDate : $today->modify('+' . $horizonDays . ' days')->format('Y-m-d');
  $existingOwner = trim((string)($row['plan_owner'] ?? ''));
  $responsable = $existingOwner !== '' ? $existingOwner : $suggestResponsible($code, $name);
  return [
    'priority' => $priority,
    'codigo' => $code,
    'nombre' => $name,
    'actual' => $annual,
    'target' => $targetValue,
    'due_date' => $dueDate,
    'owner' => $responsable,
    'accepted' => $configuredTarget !== null,
    'tradeoff' => $priority === 'Critico'
      ? 'Mejorar sin deteriorar liquidez ni endeudamiento.'
      : ($priority === 'Alerta'
        ? 'Ajuste progresivo manteniendo margen y caja.'
        : 'Mantener disciplina y prevenir deterioro de tendencia.'),
  ];
};
$actionPlanRows = [];
foreach ($niifTopRows as $planBaseRow) {
  $priority = trim((string)($planBaseRow['corporate_label'] ?? 'Estable'));
  if ($priority === '') {
    $priority = 'Estable';
  }
  $actionPlanRows[] = $buildActionPlanRow((array)$planBaseRow, $priority);
}
$execLine1 = 'Liquidez y capital de trabajo con foco de control operativo semanal.';
$execLine2 = 'Rentabilidad en recuperacion parcial, con brechas relevantes en indicadores criticos.';
$execLine3 = 'Endeudamiento y cobertura financiera requieren disciplina para no tensionar caja.';
$execLine4 = 'Tendencia anual mixta: hay indicadores que mejoran y otros que se deterioran.';
$execLine5 = 'Prioridad 90 dias: cerrar metas gerenciales pendientes y ejecutar plan por responsable.';
if (($integralSummary['mejoraron'] ?? 0) > ($integralSummary['deterioraron'] ?? 0)) {
  $execLine4 = 'Tendencia anual favorable: predominan indicadores en mejora frente al primer ano observado.';
} elseif (($integralSummary['deterioraron'] ?? 0) > ($integralSummary['mejoraron'] ?? 0)) {
  $execLine4 = 'Tendencia anual de alerta: predominan indicadores en deterioro frente al primer ano observado.';
}
if (($integralSummary['sin_historial'] ?? 0) > 0) {
  $execLine5 = 'Prioridad 90 dias: cerrar metas gerenciales y completar historial en indicadores sin base anual.';
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h($title); ?></title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
  <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('chart-441-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
</head>
<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h4 m-0"><?php echo $h($title); ?></h1>
      <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/config/cuentas-perfil')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>">Matriz cuentas</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&modulo=resultado">Estado de resultados</a>
      </div>
    </div>

    <?php foreach ((array)$messages as $message): ?>
      <div class="alert alert-success"><?php echo $h((string)$message); ?></div>
    <?php endforeach; ?>
    <?php foreach ((array)$errors as $error): ?>
      <div class="alert alert-danger"><?php echo $h((string)$error); ?></div>
    <?php endforeach; ?>

    <div class="card shadow-sm mb-3">
      <div class="card-body py-2">
        <div class="d-flex flex-wrap gap-2">
          <a class="btn btn-sm <?php echo $selectedConfigView === 'balan' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&vista_tipo=balan&ind_foco=todos">Balance</a>
          <a class="btn btn-sm <?php echo $selectedConfigView === 'res' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&vista_tipo=res&ind_foco=todos">Resultados</a>
          <a class="btn btn-sm <?php echo $selectedConfigView === 'indd' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&vista_tipo=indd&ind_foco=todos">Indicadores</a>
          <a class="btn btn-sm <?php echo $selectedConfigView === 'reco' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&vista_tipo=reco&ind_foco=todos">Recomendaciones</a>
          <a class="btn btn-sm <?php echo $selectedConfigView === 'ctrl' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&vista_tipo=ctrl&ind_foco=todos">Control</a>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
          <input type="hidden" name="ind_foco" value="<?php echo $h($selectedIndicatorFocus); ?>">
          <div class="col-md-5">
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
            <label class="form-label">Anio referencia</label>
            <input class="form-control" type="number" min="1900" max="3000" name="anio" value="<?php echo (int)$selectedYear; ?>">
            <div class="form-text">El anio es solo de referencia para navegar reportes.</div>
          </div>
          <input type="hidden" name="vista_tipo" value="<?php echo $h($selectedConfigView); ?>">
          <div class="col-md-2">
            <button class="btn btn-primary w-100">Cargar</button>
          </div>
        </form>
      </div>
    </div>

    <?php if ($selectedConfigView === 'indd' || $selectedConfigView === 'reco' || $selectedConfigView === 'ctrl'): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-2"><?php echo $selectedConfigView === 'reco' ? 'Recomendaciones Gerenciales (base NIIF)' : ($selectedConfigView === 'ctrl' ? 'Control Tecnico de Indicadores' : 'Operacion Actual Indicadores NIIF'); ?></h2>
          <div class="small text-muted mb-3">
            <?php if ($selectedConfigView === 'ctrl'): ?>
              Hoja de control: revision completa de formula, componentes, cuentas fuente y alertas para cada indicador.
            <?php else: ?>
              Vista de resultados calculados en NIIF para comparar contra meta gerencial y orientar la toma de decisiones.
            <?php endif; ?>
          </div>
          <?php if ($selectedConfigView === 'indd'): ?>
            <div class="d-flex gap-2 mb-3">
              <a class="btn btn-sm <?php echo $selectedIndicatorFocus === 'rojo' ? 'btn-danger' : 'btn-outline-danger'; ?>" href="?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&vista_tipo=indd&ind_foco=rojo">Solo criticos (rojo)</a>
              <a class="btn btn-sm <?php echo $selectedIndicatorFocus === 'todos' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&vista_tipo=indd&ind_foco=todos">Ver todos</a>
            </div>
          <?php endif; ?>
          <?php if ($selectedConfigView === 'ctrl'): ?>
            <div class="d-flex gap-2 mb-3">
              <a class="btn btn-sm btn-success" href="?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&vista_tipo=ctrl&ind_foco=todos&download_control_excel=1">Exportar Control a Excel</a>
            </div>
          <?php endif; ?>
          <?php if ($indicatorError !== ''): ?>
            <div class="alert alert-warning mb-0"><?php echo $h($indicatorError); ?></div>
          <?php else: ?>
            <div class="row g-3 mb-3 text-center">
              <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Indicadores</div><div class="fw-semibold"><?php echo (int)($indicatorSummary['indicadores'] ?? 0); ?></div></div></div>
              <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Con valor NIIF</div><div class="fw-semibold"><?php echo (int)($indicatorSummary['con_valor'] ?? 0); ?></div></div></div>
              <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Sin valor</div><div class="fw-semibold text-danger"><?php echo (int)($indicatorSummary['sin_valor'] ?? 0); ?></div></div></div>
              <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Con meta</div><div class="fw-semibold"><?php echo (int)($indicatorSummary['con_meta'] ?? 0); ?></div></div></div>
            </div>
            <div class="row g-3 mb-3 text-center">
              <div class="col-md-3"><div class="border rounded p-2 bg-danger-subtle"><div class="small text-muted">Critico</div><div class="fw-semibold text-danger"><?php echo (int)(($indicatorSummary['semaforo_corporativo']['rojo'] ?? 0)); ?></div></div></div>
              <div class="col-md-3"><div class="border rounded p-2 bg-warning-subtle"><div class="small text-muted">Alerta</div><div class="fw-semibold text-warning"><?php echo (int)(($indicatorSummary['semaforo_corporativo']['amarillo'] ?? 0)); ?></div></div></div>
              <div class="col-md-3"><div class="border rounded p-2 bg-success-subtle"><div class="small text-muted">Estable</div><div class="fw-semibold text-success"><?php echo (int)(($indicatorSummary['semaforo_corporativo']['verde'] ?? 0)); ?></div></div></div>
              <div class="col-md-3"><div class="border rounded p-2 bg-secondary-subtle"><div class="small text-muted">Sin dato</div><div class="fw-semibold text-secondary"><?php echo (int)(($indicatorSummary['semaforo_corporativo']['gris'] ?? 0)); ?></div></div></div>
            </div>
            <div class="small mb-2">
              Escala de colores:
              <span class="badge text-bg-danger">Rojo = falla critica</span>
              <span class="badge text-bg-warning">Amarillo = riesgo</span>
              <span class="badge text-bg-success">Verde = controlado</span>
              <span class="badge text-bg-secondary">Gris = sin dato/meta</span>
            </div>
            <?php if ($selectedConfigView === 'reco'): ?>
            <div class="card border-primary mb-3">
              <div class="card-body">
                <h3 class="h6 mb-2">Tendencia anual por indicador (NIIF)</h3>
                <form method="get" class="row g-2 align-items-end mb-3">
                  <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                  <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                  <input type="hidden" name="vista_tipo" value="reco">
                  <input type="hidden" name="ind_foco" value="todos">
                  <div class="col-md-6">
                    <label class="form-label">Indicador</label>
                    <select class="form-select" name="trend_codigo">
                      <?php foreach ($trendCodes as $trendCodeRow): ?>
                        <?php
                        $code = strtoupper(trim((string)($trendCodeRow['codigo'] ?? '')));
                        $name = trim((string)($trendCodeRow['nombre'] ?? $code));
                        ?>
                        <option value="<?php echo $h($code); ?>" <?php echo $code === $trendSelectedCode ? 'selected' : ''; ?>>
                          <?php echo $h($code . ' - ' . $name); ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-2">
                    <button class="btn btn-outline-primary w-100">Ver tendencia</button>
                  </div>
                </form>
                <?php if ($trendError !== ''): ?>
                  <div class="alert alert-warning mb-0"><?php echo $h($trendError); ?></div>
                <?php elseif ($trendYears === []): ?>
                  <div class="alert alert-secondary mb-0">No hay historial anual disponible para graficar este indicador.</div>
                <?php else: ?>
                  <div class="small text-muted mb-2">
                    Indicador seleccionado: <strong><?php echo $h($trendSelectedCode !== '' ? $trendSelectedCode . ' - ' . $trendSelectedName : 'N/A'); ?></strong>.
                    <?php if ($trendUnit !== ''): ?>Unidad: <strong><?php echo $h($trendUnit); ?></strong>.<?php endif; ?>
                    <?php if ($trendTargetSource !== ''): ?>Fuente meta actual: <strong><?php echo $h($trendTargetSource); ?></strong>.<?php endif; ?>
                    <?php if ($trendFormula !== ''): ?>Formula: <code><?php echo $h($trendFormula); ?></code>.<?php endif; ?>
                    La linea azul es el resultado NIIF anual, la morada el resultado Gerencial anual, la verde la meta objetivo (si existe), y la naranja la proyeccion referencial.
                    Puedes prender/apagar cada linea haciendo clic en la leyenda.
                  </div>
                  <div class="card border-secondary mb-2">
                    <div class="card-body py-2 small">
                      <div class="fw-semibold mb-1">Trazabilidad del calculo (con cifras)</div>
                      <div><strong>Formula base:</strong> <code><?php echo $h($trendFormula !== '' ? $trendFormula : 'N/A'); ?></code></div>
                      <div><strong>Sustitucion NIIF:</strong> <code><?php echo $h($trendFormulaExpandedNiif !== '' ? $trendFormulaExpandedNiif : 'Sin componentes trazables'); ?></code></div>
                      <div><strong>Resultado NIIF:</strong> <?php echo $h($formatTrendValue($currentNiifValue)); ?></div>
                      <div><strong>Sustitucion Gerencial:</strong> <code><?php echo $h($trendFormulaExpandedGerencial !== '' ? $trendFormulaExpandedGerencial : 'Sin componentes trazables'); ?></code></div>
                      <div><strong>Resultado Gerencial:</strong> <?php echo $h($formatTrendValue($currentGerencialValue)); ?></div>
                    </div>
                  </div>
                  <?php if ($isCarteraTrend): ?>
                    <div class="alert alert-info py-2 mb-2">
                      <div class="small mb-2">
                        Cifras de cartera/recaudos: redirigidas al modulo <strong>Ingresos y Recaudos</strong> para carga y control operativo.
                      </div>
                      <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-sm btn-outline-primary" href="<?php echo $h($recaudosUploadUrl); ?>">Subir Otros Indicadores Mensual</a>
                        <a class="btn btn-sm btn-outline-primary" href="<?php echo $h($recaudosSaldoCarteraUrl); ?>">Saldo de Cartera por Mes</a>
                        <a class="btn btn-sm btn-outline-primary" href="<?php echo $h($recaudosCobranzaUrl); ?>">Indicadores de Cobranza (MM)</a>
                      </div>
                    </div>
                  <?php endif; ?>
                  <div class="table-responsive mb-2">
                    <table class="table table-sm table-bordered align-middle mb-0">
                      <thead class="table-light">
                        <tr>
                          <th>Componente</th>
                          <th>Valor NIIF</th>
                          <th>Valor Gerencial</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($trendComponentValues as $componentRow): ?>
                          <?php
                          $componentCode = strtoupper(trim((string)($componentRow['codigo'] ?? '')));
                          $componentNiif = array_key_exists('niif', $componentRow) && $componentRow['niif'] !== null && is_numeric((string)$componentRow['niif'])
                            ? (float)$componentRow['niif']
                            : null;
                          $componentGer = array_key_exists('gerencial', $componentRow) && $componentRow['gerencial'] !== null && is_numeric((string)$componentRow['gerencial'])
                            ? (float)$componentRow['gerencial']
                            : null;
                          ?>
                          <tr>
                            <td><code><?php echo $h($componentCode !== '' ? $componentCode : 'N/A'); ?></code></td>
                            <td><?php echo $formatComponentValue($componentNiif); ?></td>
                            <td><?php echo $formatComponentValue($componentGer); ?></td>
                          </tr>
                        <?php endforeach; ?>
                        <?php if ($trendComponentValues === []): ?>
                          <tr><td colspan="3" class="text-muted">Sin componentes trazables para este indicador.</td></tr>
                        <?php endif; ?>
                      </tbody>
                    </table>
                  </div>
                  <div class="table-responsive mb-2">
                    <table class="table table-sm table-bordered align-middle mb-0">
                      <thead class="table-light">
                        <tr>
                          <th>Fuente</th>
                          <th>Regla cuenta</th>
                          <th>Modo</th>
                          <th>Signo</th>
                          <th>Valor NIIF</th>
                          <th>Valor Gerencial</th>
                          <th>Componentes</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($trendAccountValues as $accountRow): ?>
                          <?php
                          $ruleSource = strtolower(trim((string)($accountRow['fuente'] ?? 'resultado')));
                          $ruleCode = strtoupper(trim((string)($accountRow['cuenta_codigo'] ?? '')));
                          $ruleMode = strtolower(trim((string)($accountRow['match_mode'] ?? 'exact')));
                          $ruleSign = ((int)($accountRow['signo'] ?? 1)) < 0 ? -1 : 1;
                          $ruleComponents = isset($accountRow['componentes']) && is_array($accountRow['componentes']) ? $accountRow['componentes'] : [];
                          $ruleNiif = array_key_exists('niif', $accountRow) && $accountRow['niif'] !== null && is_numeric((string)$accountRow['niif']) ? (float)$accountRow['niif'] : null;
                          $ruleGer = array_key_exists('gerencial', $accountRow) && $accountRow['gerencial'] !== null && is_numeric((string)$accountRow['gerencial']) ? (float)$accountRow['gerencial'] : null;
                          ?>
                          <tr>
                            <td><?php echo $h($ruleSource === 'balance' ? 'balance' : 'resultado'); ?></td>
                            <td><code><?php echo $h($ruleCode); ?></code></td>
                            <td><?php echo $h($ruleMode === 'prefix' ? 'prefijo' : 'exacta'); ?></td>
                            <td><?php echo $h($ruleSign < 0 ? '-' : '+'); ?></td>
                            <td><?php echo $formatComponentValue($ruleNiif); ?></td>
                            <td><?php echo $formatComponentValue($ruleGer); ?></td>
                            <td><?php echo $h($ruleComponents !== [] ? implode(', ', array_map('strval', $ruleComponents)) : 'N/A'); ?></td>
                          </tr>
                        <?php endforeach; ?>
                        <?php if ($trendAccountValues === []): ?>
                          <tr><td colspan="7" class="text-muted">Sin detalle de cuentas fuente para este indicador.</td></tr>
                        <?php endif; ?>
                      </tbody>
                    </table>
                  </div>
                  <?php if ($trendOperativeValues !== []): ?>
                    <div class="small text-muted mb-1">
                      <strong>Validacion operativa (Ingresos y Recaudos):</strong>
                      <?php echo $h($trendOperativeSource !== '' ? $trendOperativeSource : 'Datos extraidos de finanzas_otros_indicadores_mensual.'); ?>
                    </div>
                    <div class="table-responsive mb-2">
                      <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                          <tr>
                            <th>Componente operativa</th>
                            <th>Tokens de busqueda</th>
                            <th>Mes corte</th>
                            <th>Valor mes corte</th>
                            <th>Acumulado anio</th>
                            <th>Meses con dato</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($trendOperativeValues as $opRow): ?>
                            <?php
                            $opComponent = strtoupper(trim((string)($opRow['componente'] ?? 'OPERATIVA')));
                            $opTokens = isset($opRow['tokens']) && is_array($opRow['tokens']) ? $opRow['tokens'] : [];
                            $opMonth = (int)($opRow['mes_corte'] ?? 0);
                            $opMonthValue = array_key_exists('valor_mes_corte', $opRow) && $opRow['valor_mes_corte'] !== null && is_numeric((string)$opRow['valor_mes_corte'])
                              ? (float)$opRow['valor_mes_corte']
                              : null;
                            $opYtdValue = array_key_exists('valor_acumulado', $opRow) && $opRow['valor_acumulado'] !== null && is_numeric((string)$opRow['valor_acumulado'])
                              ? (float)$opRow['valor_acumulado']
                              : null;
                            $opMonthsLoaded = (int)($opRow['meses_con_dato'] ?? 0);
                            ?>
                            <tr>
                              <td><code><?php echo $h($opComponent); ?></code></td>
                              <td><?php echo $h($opTokens !== [] ? implode(' | ', array_map('strval', $opTokens)) : 'N/A'); ?></td>
                              <td><?php echo $h($opMonth > 0 ? (string)$opMonth : 'N/A'); ?></td>
                              <td><?php echo $formatComponentValue($opMonthValue); ?></td>
                              <td><?php echo $formatComponentValue($opYtdValue); ?></td>
                              <td><?php echo $h((string)$opMonthsLoaded); ?></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  <?php endif; ?>
                  <?php if ($gastosConc51 !== null && $gastosConc5160 !== null && $gastosConcValor !== null): ?>
                    <?php
                    $gastosConcCalc = $gastosConc51 + $gastosConc5160;
                    $gastosConcDiff = $gastosConcCalc - $gastosConcValor;
                    ?>
                    <div class="alert alert-light border py-2 small mb-2">
                      Conciliacion <code>C_GASTOS_OPERATIVOS</code>:
                      <code>51 + 5160 (con signo)</code> =
                      <strong><?php echo $formatComponentValue($gastosConcCalc); ?></strong> |
                      Componente =
                      <strong><?php echo $formatComponentValue($gastosConcValor); ?></strong> |
                      Diferencia =
                      <strong><?php echo $formatComponentValue($gastosConcDiff); ?></strong>.
                    </div>
                  <?php endif; ?>
                  <div class="row g-2 mb-2">
                    <div class="col-md-3">
                      <div class="border rounded p-2 text-center">
                        <div class="small text-muted">YTD <?php echo (int)$selectedYear; ?></div>
                        <div class="fw-semibold"><?php echo $formatTrendValue($trendYtd); ?></div>
                      </div>
                    </div>
                    <div class="col-md-3">
                      <div class="border rounded p-2 text-center">
                        <div class="small text-muted">Meses cargados</div>
                        <div class="fw-semibold"><?php echo (int)$trendMonthsLoaded; ?>/12</div>
                      </div>
                    </div>
                    <div class="col-md-3">
                      <div class="border rounded p-2 text-center">
                        <div class="small text-muted">Avance vs meta</div>
                        <div class="fw-semibold"><?php echo $trendProgressPct !== null ? number_format($trendProgressPct, 2, ',', '.') . '%' : 'N/A'; ?></div>
                      </div>
                    </div>
                    <div class="col-md-3">
                      <div class="border rounded p-2 text-center">
                        <div class="small text-muted">Proyeccion cierre <?php echo (int)$selectedYear; ?></div>
                        <div class="fw-semibold"><?php echo $formatTrendValue($trendProjectionClose); ?></div>
                      </div>
                    </div>
                  </div>
                  <?php if ($trendMonthsLoaded > 0 && $trendMonthsLoaded < 12): ?>
                    <div class="alert alert-warning py-2 small">
                      Dato parcial del anio <?php echo (int)$selectedYear; ?>: aun no es cierre anual. La proyeccion es referencial para seguimiento, no reemplaza la meta corporativa.
                    </div>
                  <?php endif; ?>
                  <div class="card border-secondary mb-2">
                    <div class="card-body py-2">
                      <div class="fw-semibold mb-1">Lectura Ejecutiva del Indicador</div>
                      <div class="small"><strong>Donde estamos:</strong> <?php echo $h($whereAreWeText); ?></div>
                      <div class="small"><strong>Donde llegar:</strong> <?php echo $h($whereToReachText); ?></div>
                      <div class="small"><strong>Tendencia esperada:</strong> <?php echo $h($expectedTrendText); ?></div>
                      <div class="small"><strong>Riesgo si no se cumple:</strong> <?php echo $h($riskIfFailText); ?></div>
                    </div>
                  </div>
                  <canvas id="recoTrendChart" height="110"></canvas>
                <?php endif; ?>
              </div>
            </div>
            <div class="card border-dark-subtle mb-3">
              <div class="card-body">
                <h3 class="h6 mb-2">Resumen Ejecutivo Integral (5 lineas)</h3>
                <div class="small">
                  <div>1. <?php echo $h($execLine1); ?></div>
                  <div>2. <?php echo $h($execLine2); ?></div>
                  <div>3. <?php echo $h($execLine3); ?></div>
                  <div>4. <?php echo $h($execLine4); ?></div>
                  <div>5. <?php echo $h($execLine5); ?></div>
                </div>
              </div>
            </div>
            <div class="card border-info mb-3">
              <div class="card-body">
                <h3 class="h6 mb-2">Plan Recomendado (Valor, Fecha, Responsable)</h3>
                <div class="small text-muted mb-2">
                  Vista completa de todos los indicadores. Confirma cada fila con el boton <strong>Aceptar</strong> para guardar meta, fecha y responsable en Gerencial.
                </div>
                <div class="table-responsive">
                  <table class="table table-sm table-bordered align-middle mb-0">
                    <thead>
                      <tr>
                        <th>Prioridad</th>
                        <th>Indicador</th>
                        <th>Valor actual NIIF</th>
                        <th>Valor objetivo</th>
                        <th>Fecha objetivo</th>
                        <th>Responsable sugerido</th>
                        <th>Equilibrio</th>
                        <th>Accion</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($actionPlanRows as $planRow): ?>
                        <tr class="<?php echo !empty($planRow['accepted']) ? 'table-success' : ''; ?>">
                          <td>
                            <?php
                            $priorityLabel = (string)$planRow['priority'];
                            $priorityClass = match ($priorityLabel) {
                              'Critico' => 'text-bg-danger',
                              'Alerta' => 'text-bg-warning',
                              'Estable' => 'text-bg-success',
                              default => 'text-bg-secondary',
                            };
                            ?>
                            <span class="badge <?php echo $h($priorityClass); ?>">
                              <?php echo $h((string)$planRow['priority']); ?>
                            </span>
                          </td>
                          <td><?php echo $h((string)$planRow['codigo'] . ' - ' . (string)$planRow['nombre']); ?></td>
                          <td><?php echo $planRow['actual'] !== null ? number_format((float)$planRow['actual'], 2, ',', '.') : 'N/A'; ?></td>
                          <td>
                            <form method="post" class="m-0">
                              <input type="hidden" name="action" value="accept_recommendation_row">
                              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                              <input type="hidden" name="vista_tipo" value="reco">
                              <input type="hidden" name="target_codigo" value="<?php echo $h((string)$planRow['codigo']); ?>">
                              <input type="text" class="form-control form-control-sm" name="target_valor" value="<?php echo $h($planRow['target'] !== null ? number_format((float)$planRow['target'], 2, '.', '') : ''); ?>" placeholder="Meta">
                          </td>
                          <td>
                              <input type="date" class="form-control form-control-sm" name="target_fecha_compromiso" value="<?php echo $h((string)$planRow['due_date']); ?>">
                          </td>
                          <td>
                              <input type="text" class="form-control form-control-sm" name="target_responsable" value="<?php echo $h((string)$planRow['owner']); ?>" placeholder="Responsable">
                          </td>
                          <td class="small"><?php echo $h((string)$planRow['tradeoff']); ?></td>
                          <td>
                              <button class="btn btn-sm btn-primary">Aceptar</button>
                              <?php if (!empty($planRow['accepted'])): ?>
                                <div class="small text-success">Aceptada</div>
                              <?php endif; ?>
                            </form>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                      <?php if ($actionPlanRows === []): ?>
                        <tr class="<?php echo ($calcAnnualNiif !== null && $calcAnnualGer === null) ? 'table-warning' : ''; ?>">
                          <td colspan="8" class="text-muted">No hay indicadores para construir plan en este periodo.</td>
                        </tr>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
            <div class="card border-secondary mb-3">
              <div class="card-body">
                <h3 class="h6 mb-2">Analisis Integral (Anualidades + Indicadores)</h3>
                <div class="small text-muted mb-2">
                  Lectura historica NIIF por indicador para identificar si la situacion actual viene mejorando o deteriorandose frente a anos anteriores.
                </div>
                <div class="row g-2 mb-2 text-center">
                  <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Evaluados</div><div class="fw-semibold"><?php echo (int)($integralSummary['evaluados'] ?? 0); ?></div></div></div>
                  <div class="col-md-3"><div class="border rounded p-2 bg-success-subtle"><div class="small text-muted">Mejoraron</div><div class="fw-semibold text-success"><?php echo (int)($integralSummary['mejoraron'] ?? 0); ?></div></div></div>
                  <div class="col-md-3"><div class="border rounded p-2 bg-danger-subtle"><div class="small text-muted">Deterioraron</div><div class="fw-semibold text-danger"><?php echo (int)($integralSummary['deterioraron'] ?? 0); ?></div></div></div>
                  <div class="col-md-3"><div class="border rounded p-2 bg-secondary-subtle"><div class="small text-muted">Sin historial</div><div class="fw-semibold text-secondary"><?php echo (int)($integralSummary['sin_historial'] ?? 0); ?></div></div></div>
                </div>
                <div class="table-responsive">
                  <table class="table table-sm table-bordered align-middle mb-0">
                    <thead>
                      <tr>
                        <th>Indicador</th>
                        <th>Nivel actual</th>
                        <th>Evolucion</th>
                        <th>Lectura anual</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach (array_slice($integralRows, 0, 15) as $integralRow): ?>
                        <?php
                        $integralCode = (string)($integralRow['codigo'] ?? '');
                        $integralName = (string)($integralRow['nombre'] ?? '');
                        $integralLevel = strtolower(trim((string)($integralRow['nivel'] ?? 'gris')));
                        $integralStatus = strtolower(trim((string)($integralRow['status'] ?? 'sin_historial')));
                        $integralFirstYear = isset($integralRow['first_year']) ? (int)$integralRow['first_year'] : 0;
                        $integralLastYear = isset($integralRow['last_year']) ? (int)$integralRow['last_year'] : 0;
                        $integralFirstValue = array_key_exists('first_value', $integralRow) && $integralRow['first_value'] !== null ? (float)$integralRow['first_value'] : null;
                        $integralLastValue = array_key_exists('last_value', $integralRow) && $integralRow['last_value'] !== null ? (float)$integralRow['last_value'] : null;
                        $integralLevelLabel = match ($integralLevel) {
                          'rojo' => 'Critico',
                          'amarillo' => 'Alerta',
                          'verde' => 'Estable',
                          default => 'Sin dato',
                        };
                        $integralLevelClass = match ($integralLevel) {
                          'rojo' => 'text-bg-danger',
                          'amarillo' => 'text-bg-warning',
                          'verde' => 'text-bg-success',
                          default => 'text-bg-secondary',
                        };
                        $integralStatusLabel = match ($integralStatus) {
                          'mejoro' => 'Mejoro',
                          'deterioro' => 'Deterioro',
                          'estable' => 'Estable',
                          default => 'Sin historial',
                        };
                        $integralStatusClass = match ($integralStatus) {
                          'mejoro' => 'text-bg-success',
                          'deterioro' => 'text-bg-danger',
                          'estable' => 'text-bg-warning',
                          default => 'text-bg-secondary',
                        };
                        $integralNarrative = 'Sin datos historicos suficientes.';
                        if ($integralFirstValue !== null && $integralLastValue !== null && $integralFirstYear > 0 && $integralLastYear > 0) {
                          $integralNarrative = 'En ' . $integralFirstYear . ' estaba en ' . number_format($integralFirstValue, 2, ',', '.')
                            . ' y en ' . $integralLastYear . ' esta en ' . number_format($integralLastValue, 2, ',', '.')
                            . '.';
                        }
                        ?>
                        <tr>
                          <td><?php echo $h($integralCode . ' - ' . $integralName); ?></td>
                          <td><span class="badge <?php echo $h($integralLevelClass); ?>"><?php echo $h($integralLevelLabel); ?></span></td>
                          <td><span class="badge <?php echo $h($integralStatusClass); ?>"><?php echo $h($integralStatusLabel); ?></span></td>
                          <td class="small"><?php echo $h($integralNarrative); ?></td>
                        </tr>
                      <?php endforeach; ?>
                      <?php if ($integralRows === []): ?>
                        <tr>
                          <td colspan="4" class="text-muted">No hay analisis historico disponible para este periodo.</td>
                        </tr>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
            <?php endif; ?>
            <?php if ($selectedConfigView === 'ctrl'): ?>
            <div class="alert alert-info py-2 small mb-3">
              NOPAT usa tasa de impuesto efectiva base de <strong>35%</strong> (<code>C_TASA_IMPUESTO_EFECTIVA = 0.35</code>) hasta que se parametrice otra tasa.
            </div>
            <div class="card border-primary mb-3">
              <div class="card-body">
                <h3 class="h6 mb-2">Recorrido por Indicador</h3>
                <div class="small text-muted mb-2">
                  Aqui se controla por indicador: formula, componentes, cuentas de balance/resultado y estado de calculo.
                </div>
                <div class="table-responsive">
                  <table class="table table-sm table-bordered align-middle mb-0">
                    <thead>
                      <tr>
                        <th>Codigo</th>
                        <th>Indicador</th>
                        <th>Valor NIIF</th>
                        <th>Valor Gerencial</th>
                        <th>Diferencia G-N</th>
                        <th>Formula</th>
                        <th>Componentes</th>
                        <th>Valores componentes (N/G)</th>
                        <th>Ctas Res.</th>
                        <th>Ctas Bal.</th>
                        <th>Estado</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($controlCompareRows as $calcRow): ?>
                        <?php
                        $calcCode = strtoupper(trim((string)($calcRow['codigo'] ?? '')));
                        $calcName = trim((string)($calcRow['nombre'] ?? $calcCode));
                        $calcFormula = trim((string)($calcRow['formula'] ?? ''));
                        $calcComponents = isset($calcRow['componentes']) && is_array($calcRow['componentes']) ? $calcRow['componentes'] : [];
                        $calcResCount = (int)($calcRow['resultado_count'] ?? 0);
                        $calcBalCount = (int)($calcRow['balance_count'] ?? 0);
                        $calcAnnualNiif = array_key_exists('niif', $calcRow) && $calcRow['niif'] !== null && is_numeric((string)$calcRow['niif']) ? (float)$calcRow['niif'] : null;
                        $calcAnnualGer = array_key_exists('gerencial', $calcRow) && $calcRow['gerencial'] !== null && is_numeric((string)$calcRow['gerencial']) ? (float)$calcRow['gerencial'] : null;
                        $calcDelta = array_key_exists('delta', $calcRow) && $calcRow['delta'] !== null && is_numeric((string)$calcRow['delta']) ? (float)$calcRow['delta'] : null;
                        $calcStatus = trim((string)($calcRow['estado'] ?? 'Pendiente por datos/componentes'));
                        $componentValues = isset($calcRow['component_values']) && is_array($calcRow['component_values']) ? $calcRow['component_values'] : [];
                        $componentValueLabels = [];
                        foreach ($componentValues as $componentValueRow) {
                          if (!is_array($componentValueRow)) {
                            continue;
                          }
                          $componentCode = strtoupper(trim((string)($componentValueRow['codigo'] ?? '')));
                          if ($componentCode === '') {
                            continue;
                          }
                          $componentNiif = array_key_exists('niif', $componentValueRow) && $componentValueRow['niif'] !== null && is_numeric((string)$componentValueRow['niif'])
                            ? number_format((float)$componentValueRow['niif'], 2, ',', '.')
                            : 'N/A';
                          $componentGer = array_key_exists('gerencial', $componentValueRow) && $componentValueRow['gerencial'] !== null && is_numeric((string)$componentValueRow['gerencial'])
                            ? number_format((float)$componentValueRow['gerencial'], 2, ',', '.')
                            : 'N/A';
                          $componentValueLabels[] = $componentCode . ' [N:' . $componentNiif . ' | G:' . $componentGer . ']';
                        }
                        ?>
                        <tr>
                          <td><?php echo $h($calcCode); ?></td>
                          <td><?php echo $h($calcName); ?></td>
                          <td><?php echo $calcAnnualNiif !== null ? number_format($calcAnnualNiif, 2, ',', '.') : 'N/A'; ?></td>
                          <td>
                            <?php
                            if ($calcAnnualGer !== null) {
                              echo number_format($calcAnnualGer, 2, ',', '.');
                            } elseif ($calcAnnualNiif !== null) {
                              echo '<span class="text-muted">Sin config (base NIIF)</span>';
                            } else {
                              echo 'N/A';
                            }
                            ?>
                          </td>
                          <td><?php echo $calcDelta !== null ? number_format($calcDelta, 2, ',', '.') : 'N/A'; ?></td>
                          <td><code><?php echo $h($calcFormula !== '' ? $calcFormula : 'N/A'); ?></code></td>
                          <td class="small"><?php echo $h($calcComponents !== [] ? implode(', ', array_map('strval', $calcComponents)) : 'N/A'); ?></td>
                          <td class="small"><?php echo $h($componentValueLabels !== [] ? implode(' ; ', $componentValueLabels) : 'N/A'); ?></td>
                          <td><?php echo $calcResCount; ?></td>
                          <td><?php echo $calcBalCount; ?></td>
                          <td><?php echo $h($calcStatus); ?></td>
                        </tr>
                      <?php endforeach; ?>
                      <?php if ($controlCompareRows === []): ?>
                        <tr>
                          <td colspan="11" class="text-muted">No hay recorrido disponible para esta area/anio.</td>
                        </tr>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
            <div class="card border-secondary mb-3">
              <div class="card-body">
                <h3 class="h6 mb-2">Checklist de Componentes</h3>
                <div class="table-responsive">
                  <table class="table table-sm table-bordered align-middle mb-0">
                    <thead>
                      <tr>
                        <th>Componente</th>
                        <th>Nombre</th>
                        <th>Origen</th>
                        <th>Estado</th>
                        <th>Criterio</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($indicatorComponentChecklistRows as $componentRow): ?>
                        <?php
                        $componentCode = strtoupper(trim((string)($componentRow['codigo'] ?? '')));
                        $componentName = trim((string)($componentRow['nombre'] ?? ''));
                        $componentSource = trim((string)($componentRow['origen'] ?? ''));
                        $componentStatus = strtolower(trim((string)($componentRow['estado'] ?? '')));
                        $componentCriteria = trim((string)($componentRow['criterio'] ?? ''));
                        ?>
                        <tr class="<?php echo $h($componentStatus === 'ok' ? '' : 'table-warning'); ?>">
                          <td><?php echo $h($componentCode); ?></td>
                          <td><?php echo $h($componentName !== '' ? $componentName : 'N/A'); ?></td>
                          <td><?php echo $h($componentSource !== '' ? $componentSource : 'N/A'); ?></td>
                          <td><?php echo $h($componentStatus !== '' ? $componentStatus : 'N/A'); ?></td>
                          <td class="small"><?php echo $h($componentCriteria !== '' ? $componentCriteria : 'N/A'); ?></td>
                        </tr>
                      <?php endforeach; ?>
                      <?php if ($indicatorComponentChecklistRows === []): ?>
                        <tr>
                          <td colspan="5" class="text-muted">No hay checklist de componentes.</td>
                        </tr>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
            <div class="card border-info mb-3">
              <div class="card-body">
                <h3 class="h6 mb-2">Auditoria de Riesgo</h3>
                <div class="table-responsive">
                  <table class="table table-sm table-bordered align-middle mb-0">
                    <thead>
                      <tr>
                        <th>Codigo</th>
                        <th>Estado</th>
                        <th>Detalle</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($indicatorAuditRows as $auditRow): ?>
                        <?php
                        $auditCode = strtoupper(trim((string)($auditRow['codigo'] ?? '')));
                        $auditStatus = strtolower(trim((string)($auditRow['estado'] ?? '')));
                        $auditDetail = trim((string)($auditRow['detalle'] ?? ''));
                        ?>
                        <tr class="<?php echo $h($auditStatus === 'critico' ? 'table-danger' : ($auditStatus === 'alerta' ? 'table-warning' : '')); ?>">
                          <td><?php echo $h($auditCode !== '' ? $auditCode : 'N/A'); ?></td>
                          <td><?php echo $h($auditStatus !== '' ? $auditStatus : 'N/A'); ?></td>
                          <td class="small"><?php echo $h($auditDetail !== '' ? $auditDetail : 'Sin detalle'); ?></td>
                        </tr>
                      <?php endforeach; ?>
                      <?php if ($indicatorAuditRows === []): ?>
                        <tr>
                          <td colspan="3" class="text-muted">No hay resultados de auditoria para mostrar.</td>
                        </tr>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
            <?php endif; ?>
            <?php if ($selectedConfigView === 'indd'): ?>
            <div class="table-responsive mb-3">
              <table class="table table-sm table-striped align-middle">
                <thead>
                  <tr>
                    <th>Codigo</th>
                    <th>Indicador</th>
                    <th>Semaforo</th>
                    <th>Resultado NIIF</th>
                    <th>Meta Gerencial</th>
                    <th>Brecha</th>
                    <th>Observacion</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($niifDisplayRows as $indicatorTop): ?>
                    <?php $level = (string)($indicatorTop['corporate_level'] ?? 'gris'); ?>
                    <tr class="<?php echo $h($trafficRowClass($level)); ?>">
                      <td><?php echo $h((string)($indicatorTop['codigo'] ?? '')); ?></td>
                      <td><?php echo $h((string)($indicatorTop['nombre'] ?? '')); ?></td>
                      <td><span class="badge <?php echo $h($trafficBadgeClass($level)); ?>"><?php echo $h((string)($indicatorTop['corporate_label'] ?? 'Sin dato')); ?></span></td>
                      <td><?php echo $indicatorTop['anual'] !== null ? number_format((float)$indicatorTop['anual'], 2, ',', '.') : 'N/A'; ?></td>
                      <td><?php echo $indicatorTop['meta'] !== null ? number_format((float)$indicatorTop['meta'], 2, ',', '.') : 'N/A'; ?></td>
                      <td><?php echo $indicatorTop['brecha'] !== null ? number_format((float)$indicatorTop['brecha'], 2, ',', '.') : 'N/A'; ?></td>
                      <td class="small"><?php echo $h((string)($indicatorTop['corporate_reason'] ?? '')); ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($niifDisplayRows === []): ?>
                    <tr>
                      <td colspan="7" class="text-muted">
                        <?php echo $selectedIndicatorFocus === 'rojo' ? 'No hay indicadores en rojo para este periodo.' : 'No hay resultados NIIF disponibles para este periodo.'; ?>
                      </td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
            <?php endif; ?>
            <div class="alert alert-info mb-0">
              <div class="fw-semibold mb-1">Recomendacion con resultados NIIF</div>
              <div>
                <?php
                $headline = trim((string)($indicatorAnalysis['headline'] ?? ''));
                $priorities = isset($indicatorAnalysis['priorities']) && is_array($indicatorAnalysis['priorities']) ? $indicatorAnalysis['priorities'] : [];
                if ($headline !== '') {
                  echo $h($headline);
                } elseif ($criticalRows !== []) {
                  $firstCritical = (array)$criticalRows[0];
                  $targetValue = isset($firstCritical['meta_objetivo']) && $firstCritical['meta_objetivo'] !== null
                    ? number_format((float)$firstCritical['meta_objetivo'], 2, ',', '.')
                    : 'definir meta';
                  $horizonDays = isset($firstCritical['horizonte_dias']) && (int)$firstCritical['horizonte_dias'] > 0
                    ? (int)$firstCritical['horizonte_dias']
                    : 90;
                  echo 'Enfoca el plan en los indicadores en rojo. Prioridad inmediata: '
                    . $h((string)($firstCritical['codigo'] ?? 'N/A'))
                    . ' - '
                    . $h((string)($firstCritical['nombre'] ?? ''))
                    . '. Valor objetivo: '
                    . $h($targetValue)
                    . ' en '
                    . $h((string)$horizonDays)
                    . ' dias. '
                    . 'Aplica un plan de equilibrio: mejora este indicador sin deteriorar liquidez, endeudamiento ni margen neto.';
                } elseif ($warningRows !== []) {
                  echo 'Hay indicadores en alerta amarilla. Define valor objetivo y metas intermedias trimestrales con seguimiento quincenal para evitar pasar a rojo, cuidando equilibrio entre liquidez, endeudamiento y rentabilidad.';
                } elseif ($priorities !== []) {
                  echo $h(trim((string)($priorities[0]['detalle'] ?? $priorities[0]['titulo'] ?? 'Prioriza indicadores con brecha negativa frente a meta gerencial.')));
                } else {
                  echo 'Prioriza indicadores NIIF sin valor y con brecha negativa para definir meta objetivo, plazo y responsable, manteniendo equilibrio global del negocio.';
                }
                ?>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($selectedConfigView !== 'reco' && $selectedConfigView !== 'ctrl'): ?>
    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-3">Resumen de parametrizacion</h2>
        <div class="row g-3 text-center">
          <div class="col-md-2"><div class="border rounded p-2"><div class="small text-muted">Total items</div><div class="fw-semibold"><?php echo (int)($stats['total'] ?? 0); ?></div></div></div>
          <div class="col-md-2"><div class="border rounded p-2"><div class="small text-muted">Cuentas</div><div class="fw-semibold"><?php echo (int)($stats['total_cuentas'] ?? 0); ?></div></div></div>
          <div class="col-md-2"><div class="border rounded p-2"><div class="small text-muted">Indicadores</div><div class="fw-semibold"><?php echo (int)($stats['total_indicadores'] ?? 0); ?></div></div></div>
          <div class="col-md-2"><div class="border rounded p-2"><div class="small text-muted">Pendientes</div><div class="fw-semibold text-danger"><?php echo (int)($stats['pendientes'] ?? 0); ?></div></div></div>
          <div class="col-md-2"><div class="border rounded p-2"><div class="small text-muted">Pend. cuentas</div><div class="fw-semibold text-danger"><?php echo (int)($stats['pendientes_cuentas'] ?? 0); ?></div></div></div>
          <div class="col-md-2"><div class="border rounded p-2"><div class="small text-muted">Pend. indicadores</div><div class="fw-semibold text-danger"><?php echo (int)($stats['pendientes_indicadores'] ?? 0); ?></div></div></div>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($selectedConfigView !== 'reco' && $selectedConfigView !== 'ctrl'): ?>
    <div class="row g-3 mb-3">
      <div class="col-lg-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h2 class="h6">Archivo maestro unico</h2>
            <p class="text-muted small mb-2">
              Descarga un solo archivo con cuentas e indicadores. Edita solo lo necesario y vuelve a importar.
            </p>
            <div class="d-flex flex-wrap gap-2">
              <a class="btn btn-outline-primary btn-sm" href="?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&vista_tipo=<?php echo $h($selectedConfigView); ?>&ind_foco=<?php echo $h($selectedIndicatorFocus); ?>&download_master=1">Descargar matriz completa</a>
              <a class="btn btn-outline-secondary btn-sm" href="?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&vista_tipo=<?php echo $h($selectedConfigView); ?>&ind_foco=<?php echo $h($selectedIndicatorFocus); ?>&download_template=1">Descargar plantilla</a>
            </div>
            <div class="small text-muted mt-2">
              Valores de bandera: 1 = Si, 0 = No, 2 = Pendiente.
              Balance: AC, ANC, PC, PNC, PAT.
            </div>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h2 class="h6">Importacion y deteccion</h2>
            <form method="post" enctype="multipart/form-data" class="row g-2 mb-2">
              <input type="hidden" name="action" value="import_file">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="vista_tipo" value="<?php echo $h($selectedConfigView); ?>">
              <input type="hidden" name="ind_foco" value="<?php echo $h($selectedIndicatorFocus); ?>">
              <div class="col-12">
                <input class="form-control" type="file" name="config_file" accept=".csv,.xlsx,.xls,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" required>
              </div>
              <div class="col-12">
                <button class="btn btn-primary btn-sm">Importar matriz maestra</button>
              </div>
            </form>
            <form method="post">
              <input type="hidden" name="action" value="sync_missing">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="vista_tipo" value="<?php echo $h($selectedConfigView); ?>">
              <input type="hidden" name="ind_foco" value="<?php echo $h($selectedIndicatorFocus); ?>">
              <button class="btn btn-outline-primary btn-sm">Detectar cuentas/indicadores nuevos</button>
            </form>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($selectedConfigView !== 'reco' && $selectedConfigView !== 'ctrl'): ?>
    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h6">Edicion directa</h2>
        <div class="small text-muted mb-3">
          <?php if ($selectedConfigView === 'indd'): ?>
            En indicadores no necesitas marcar Si/No. Todos quedan <strong>incluidos</strong> por defecto; aqui solo consultas el catalogo.
          <?php elseif ($selectedConfigView === 'res'): ?>
            En resultados solo gestionas <strong>NIIF/Gerencial</strong> y <strong>Grupo de resultado</strong>.
          <?php elseif ($selectedConfigView === 'balan'): ?>
            En balance solo gestionas <strong>NIIF/Gerencial</strong> y <strong>Clase de balance</strong>.
          <?php else: ?>
            Sugerencia operativa: ajusta solo las excepciones relevantes antes de guardar.
          <?php endif; ?>
        </div>
        <form method="post">
          <input type="hidden" name="action" value="save_bulk">
          <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
          <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
          <input type="hidden" name="vista_tipo" value="<?php echo $h($selectedConfigView); ?>">
          <input type="hidden" name="ind_foco" value="<?php echo $h($selectedIndicatorFocus); ?>">

          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle">
              <thead>
                <tr>
                  <th title="Cuenta o indicador.">Tipo</th>
                  <th title="Balance, resultado o indicador.">Subtipo</th>
                  <th title="Codigo de cuenta auxiliar o codigo de indicador.">Codigo</th>
                  <th title="Descripcion del item.">Nombre</th>
                  <th title="Aplica para reporte NIIF: 1=Si, 0=No, 2=Pendiente.">NIIF</th>
                  <th title="Aplica para reporte Gerencial: 1=Si, 0=No, 2=Pendiente.">Gerencial</th>
                  <?php if ($selectedConfigView === 'res' || $selectedConfigView === 'todo'): ?>
                    <th title="Grupo de resultado NIIF (ej: 41, 42, 5, 6, 7).">Grupo res. NIIF</th>
                    <th title="Grupo de resultado Gerencial (ej: 41, 42, 5, 6, 7).">Grupo res. Ger.</th>
                  <?php endif; ?>
                  <?php if ($selectedConfigView === 'balan' || $selectedConfigView === 'todo'): ?>
                    <th title="Clase de balance NIIF: AC, ANC, PC, PNC o PAT.">Clase bal. NIIF</th>
                    <th title="Clase de balance Gerencial: AC, ANC, PC, PNC o PAT.">Clase bal. Ger.</th>
                  <?php endif; ?>
                  <th title="Describe como participa la cuenta en formulas/criterios (flujo o indicadores).">Participacion formula/criterio</th>
                  <th title="Control de revision/aprobacion del equipo.">Revisado</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ((array)$rows as $row): ?>
                  <?php
                  $itemType = (string)($row['item_tipo'] ?? 'cuenta');
                  $itemSubtype = (string)($row['item_subtipo'] ?? '');
                  $itemCode = (string)($row['item_codigo'] ?? '');
                  $isResultadoRow = ($itemType === 'cuenta' && $itemSubtype === 'resultado');
                  $isBalanceRow = ($itemType === 'cuenta' && $itemSubtype === 'balance');
                  $niif = (int)($row['aplica_niif'] ?? 2);
                  $ger = (int)($row['aplica_gerencial'] ?? 2);
                  $niifResultGroup = $suggestResultGroup($itemType, $itemSubtype, $itemCode, (string)($row['niif_resultado_grupo'] ?? ''));
                  $gerResultGroup = $suggestResultGroup($itemType, $itemSubtype, $itemCode, (string)($row['gerencial_resultado_grupo'] ?? ''));
                  $niifBalanceClass = $suggestBalanceClass($itemType, $itemCode, (string)($row['niif_balance_clase'] ?? ''));
                  $gerBalanceClass = $suggestBalanceClass($itemType, $itemCode, (string)($row['gerencial_balance_clase'] ?? ''));
                  $participacionFormula = trim((string)($row['participacion_formula'] ?? ''));
                  $revisado = (int)($row['revisado'] ?? 0) === 1 ? 1 : 0;
                  ?>
                  <tr>
                    <td>
                      <?php echo $h($itemType); ?>
                      <input type="hidden" name="row_item_tipo[]" value="<?php echo $h($itemType); ?>">
                    </td>
                    <td><?php echo $h($itemSubtype); ?></td>
                    <td>
                      <?php echo $h((string)($row['item_codigo'] ?? '')); ?>
                      <input type="hidden" name="row_item_codigo[]" value="<?php echo $h((string)($row['item_codigo'] ?? '')); ?>">
                    </td>
                    <td>
                      <?php echo $h((string)($row['item_nombre'] ?? '')); ?>
                      <input type="hidden" name="row_item_nombre[]" value="<?php echo $h((string)($row['item_nombre'] ?? '')); ?>">
                    </td>
                    <td>
                      <?php if ($selectedConfigView === 'indd'): ?>
                        <input class="form-control form-control-sm" value="Incluido" readonly>
                        <input type="hidden" name="row_aplica_niif[]" value="1">
                      <?php else: ?>
                        <select class="form-select form-select-sm" name="row_aplica_niif[]">
                          <option value="2" <?php echo $niif === 2 ? 'selected' : ''; ?>>Pendiente</option>
                          <option value="1" <?php echo $niif === 1 ? 'selected' : ''; ?>>Si</option>
                          <option value="0" <?php echo $niif === 0 ? 'selected' : ''; ?>>No</option>
                        </select>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($selectedConfigView === 'indd'): ?>
                        <input class="form-control form-control-sm" value="Incluido" readonly>
                        <input type="hidden" name="row_aplica_gerencial[]" value="1">
                      <?php else: ?>
                        <select class="form-select form-select-sm" name="row_aplica_gerencial[]">
                          <option value="2" <?php echo $ger === 2 ? 'selected' : ''; ?>>Pendiente</option>
                          <option value="1" <?php echo $ger === 1 ? 'selected' : ''; ?>>Si</option>
                          <option value="0" <?php echo $ger === 0 ? 'selected' : ''; ?>>No</option>
                        </select>
                      <?php endif; ?>
                    </td>
                    <?php if ($selectedConfigView === 'res' || $selectedConfigView === 'todo'): ?>
                      <td>
                        <input class="form-control form-control-sm" name="row_niif_resultado_grupo[]" value="<?php echo $h($niifResultGroup); ?>" placeholder="<?php echo $isResultadoRow ? '41 / 42 / 5 / 6 / 7' : 'N/A'; ?>" <?php echo $isResultadoRow ? '' : 'readonly'; ?>>
                      </td>
                      <td>
                        <input class="form-control form-control-sm" name="row_gerencial_resultado_grupo[]" value="<?php echo $h($gerResultGroup); ?>" placeholder="<?php echo $isResultadoRow ? '41 / 42 / 5 / 6 / 7' : 'N/A'; ?>" <?php echo $isResultadoRow ? '' : 'readonly'; ?>>
                      </td>
                    <?php else: ?>
                      <input type="hidden" name="row_niif_resultado_grupo[]" value="<?php echo $h($niifResultGroup); ?>">
                      <input type="hidden" name="row_gerencial_resultado_grupo[]" value="<?php echo $h($gerResultGroup); ?>">
                    <?php endif; ?>
                    <?php if ($selectedConfigView === 'balan' || $selectedConfigView === 'todo'): ?>
                      <td>
                        <?php if ($isBalanceRow): ?>
                          <select class="form-select form-select-sm" name="row_niif_balance_clase[]">
                            <?php $niifBal = $niifBalanceClass; ?>
                            <option value="" <?php echo $niifBal === '' ? 'selected' : ''; ?>>-</option>
                            <option value="AC" <?php echo $niifBal === 'AC' ? 'selected' : ''; ?>>AC</option>
                            <option value="ANC" <?php echo $niifBal === 'ANC' ? 'selected' : ''; ?>>ANC</option>
                            <option value="PC" <?php echo $niifBal === 'PC' ? 'selected' : ''; ?>>PC</option>
                            <option value="PNC" <?php echo $niifBal === 'PNC' ? 'selected' : ''; ?>>PNC</option>
                            <option value="PAT" <?php echo $niifBal === 'PAT' ? 'selected' : ''; ?>>PAT</option>
                          </select>
                        <?php else: ?>
                          <input class="form-control form-control-sm" name="row_niif_balance_clase[]" value="<?php echo $h($niifBalanceClass); ?>" placeholder="N/A" readonly>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php if ($isBalanceRow): ?>
                          <select class="form-select form-select-sm" name="row_gerencial_balance_clase[]">
                            <?php $gerBal = $gerBalanceClass; ?>
                            <option value="" <?php echo $gerBal === '' ? 'selected' : ''; ?>>-</option>
                            <option value="AC" <?php echo $gerBal === 'AC' ? 'selected' : ''; ?>>AC</option>
                            <option value="ANC" <?php echo $gerBal === 'ANC' ? 'selected' : ''; ?>>ANC</option>
                            <option value="PC" <?php echo $gerBal === 'PC' ? 'selected' : ''; ?>>PC</option>
                            <option value="PNC" <?php echo $gerBal === 'PNC' ? 'selected' : ''; ?>>PNC</option>
                            <option value="PAT" <?php echo $gerBal === 'PAT' ? 'selected' : ''; ?>>PAT</option>
                          </select>
                        <?php else: ?>
                          <input class="form-control form-control-sm" name="row_gerencial_balance_clase[]" value="<?php echo $h($gerBalanceClass); ?>" placeholder="N/A" readonly>
                        <?php endif; ?>
                      </td>
                    <?php else: ?>
                      <input type="hidden" name="row_niif_balance_clase[]" value="<?php echo $h($niifBalanceClass); ?>">
                      <input type="hidden" name="row_gerencial_balance_clase[]" value="<?php echo $h($gerBalanceClass); ?>">
                    <?php endif; ?>
                    <td>
                      <input
                        class="form-control form-control-sm"
                        name="row_participacion_formula[]"
                        value="<?php echo $h($participacionFormula); ?>"
                        placeholder="Ej: Flujo=Operacion; Indicador=PC"
                        maxlength="255"
                      >
                    </td>
                    <td>
                      <select class="form-select form-select-sm" name="row_revisado[]">
                        <option value="0" <?php echo $revisado === 0 ? 'selected' : ''; ?>>Pendiente</option>
                        <option value="1" <?php echo $revisado === 1 ? 'selected' : ''; ?>>Revisado/Aprobado</option>
                      </select>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if ($rows === []): ?>
                  <tr>
                    <td colspan="<?php echo $selectedConfigView === 'indd' ? '8' : ($selectedConfigView === 'res' || $selectedConfigView === 'balan' ? '10' : '12'); ?>" class="text-muted">No hay filas disponibles para esta area.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="d-flex justify-content-end">
            <button class="btn btn-success">Guardar matriz maestra</button>
          </div>
        </form>
      </div>
    </div>
    <?php endif; ?>
  </main>
  <?php if ($selectedConfigView === 'reco' && $trendError === '' && $trendYears !== []): ?>
    <script>
      (function () {
        const canvas = document.getElementById('recoTrendChart');
        if (!canvas || typeof Chart === 'undefined') {
          return;
        }
        const baseLabels = <?php echo json_encode(array_values($trendYears), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        const seriesActualNiif = <?php echo json_encode(array_values($trendActualNiif), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        const seriesActualGerencial = <?php echo json_encode(array_values($trendActualGerencial), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        const seriesTarget = <?php echo json_encode(array_values($trendTarget), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        const isPercentIndicator = <?php echo $trendIsPercent ? 'true' : 'false'; ?>;
        const toNumeric = function (value) {
          if (value === null || value === undefined || value === '') {
            return null;
          }
          const parsed = Number(value);
          return Number.isFinite(parsed) ? parsed : null;
        };
        const formatValue = function (value) {
          if (value === null || value === undefined || Number.isNaN(Number(value))) {
            return 'N/A';
          }
          const numeric = Number(value);
          const formatted = numeric.toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
          return isPercentIndicator ? (formatted + '%') : formatted;
        };
        const actualPairs = [];
        for (let i = 0; i < seriesActualNiif.length; i++) {
          const y = toNumeric(seriesActualNiif[i]);
          if (y === null) {
            continue;
          }
          actualPairs.push({ x: i, y: y });
        }
        const forecastHorizon = 2;
        const labels = baseLabels.slice();
        if (labels.length > 0) {
          const lastYear = Number(labels[labels.length - 1]);
          if (Number.isFinite(lastYear)) {
            for (let step = 1; step <= forecastHorizon; step++) {
              labels.push(String(lastYear + step));
            }
          }
        }
        const projectedSeries = new Array(labels.length).fill(null);
        if (actualPairs.length >= 2) {
          let sumX = 0;
          let sumY = 0;
          let sumXY = 0;
          let sumXX = 0;
          actualPairs.forEach(function (pair) {
            sumX += pair.x;
            sumY += pair.y;
            sumXY += pair.x * pair.y;
            sumXX += pair.x * pair.x;
          });
          const n = actualPairs.length;
          const denominator = (n * sumXX) - (sumX * sumX);
          const slope = Math.abs(denominator) > 0.0000001 ? ((n * sumXY) - (sumX * sumY)) / denominator : 0;
          const intercept = (sumY - (slope * sumX)) / n;
          const startIndex = seriesActualNiif.length;
          for (let idx = startIndex; idx < labels.length; idx++) {
            projectedSeries[idx] = Number((intercept + (slope * idx)).toFixed(4));
          }
        }
        const paddedActualNiif = seriesActualNiif.slice();
        while (paddedActualNiif.length < labels.length) {
          paddedActualNiif.push(null);
        }
        const paddedActualGerencial = seriesActualGerencial.slice();
        while (paddedActualGerencial.length < labels.length) {
          paddedActualGerencial.push(null);
        }
        const paddedTarget = seriesTarget.slice();
        while (paddedTarget.length < labels.length) {
          paddedTarget.push(null);
        }
        const hasTarget = Array.isArray(seriesTarget) && seriesTarget.some(function (value) {
          return value !== null && value !== undefined && !Number.isNaN(Number(value));
        });
        const datasets = [
          {
            label: 'Resultado NIIF',
            data: paddedActualNiif,
            borderColor: '#0d6efd',
            backgroundColor: 'rgba(13,110,253,0.15)',
            tension: 0.25,
            fill: false,
            spanGaps: true
          }
        ];
        const hasGerencial = Array.isArray(seriesActualGerencial) && seriesActualGerencial.some(function (value) {
          return value !== null && value !== undefined && !Number.isNaN(Number(value));
        });
        if (hasGerencial) {
          datasets.push({
            label: 'Resultado Gerencial',
            data: paddedActualGerencial,
            borderColor: '#6f42c1',
            backgroundColor: 'rgba(111,66,193,0.15)',
            tension: 0.25,
            fill: false,
            spanGaps: true
          });
        }
        if (hasTarget) {
          datasets.push({
            label: 'Meta objetivo',
            data: paddedTarget,
            borderColor: '#198754',
            backgroundColor: 'rgba(25,135,84,0.15)',
            tension: 0.25,
            fill: false,
            borderDash: [6, 4],
            spanGaps: true
          });
        }
        const hasProjection = projectedSeries.some(function (value) {
          return value !== null && value !== undefined;
        });
        if (hasProjection) {
          datasets.push({
            label: 'Proyeccion referencial',
            data: projectedSeries,
            borderColor: '#fd7e14',
            backgroundColor: 'rgba(253,126,20,0.15)',
            tension: 0.25,
            fill: false,
            borderDash: [2, 6],
            spanGaps: true
          });
        }
        new Chart(canvas, {
          type: 'line',
          data: {
            labels: labels,
            datasets: datasets
          },
          options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
              legend: { position: 'top' },
              tooltip: {
                callbacks: {
                  label: function (context) {
                    const label = context.dataset && context.dataset.label ? context.dataset.label : 'Serie';
                    return label + ': ' + formatValue(context.parsed && context.parsed.y !== undefined ? context.parsed.y : null);
                  }
                }
              }
            },
            scales: {
              y: {
                beginAtZero: false,
                ticks: {
                  callback: function (value) {
                    return formatValue(value);
                  }
                }
              }
            }
          }
        });
      })();
    </script>
  <?php endif; ?>
</body>
</html>
