<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$summary = (array)($report['summary'] ?? []);
$rows = (array)($report['rows'] ?? []);
// Evita duplicados funcionales en esta hoja de configuracion.
$rowsByCodeTmp = [];
foreach ($rows as $rowTmp) {
  if (!is_array($rowTmp)) {
    continue;
  }
  $rowCodeTmp = strtoupper(trim((string)($rowTmp['codigo'] ?? '')));
  if ($rowCodeTmp === '') {
    $rowsByCodeTmp[] = $rowTmp;
    continue;
  }
  $rowsByCodeTmp[$rowCodeTmp] = $rowTmp;
}
// 1) mantenemos ROTACION_CARTERA (veces) y ocultamos ROTACION_CARTERA_DIAS.
if (isset($rowsByCodeTmp['ROTACION_CARTERA']) && isset($rowsByCodeTmp['ROTACION_CARTERA_DIAS'])) {
  unset($rowsByCodeTmp['ROTACION_CARTERA_DIAS']);
}
// 2) mantenemos ENDEUDAMIENTO_TOTAL y ocultamos INDICE_ENDEUDAMIENTO.
if (isset($rowsByCodeTmp['ENDEUDAMIENTO_TOTAL']) && isset($rowsByCodeTmp['INDICE_ENDEUDAMIENTO'])) {
  unset($rowsByCodeTmp['INDICE_ENDEUDAMIENTO']);
}
$rows = array_values($rowsByCodeTmp);
$componentChecklist = (array)($report['component_checklist'] ?? []);
$componentChecklistRows = isset($componentChecklist['rows']) && is_array($componentChecklist['rows']) ? $componentChecklist['rows'] : [];
$componentChecklistSummary = isset($componentChecklist['summary']) && is_array($componentChecklist['summary']) ? $componentChecklist['summary'] : [];
$messages = isset($messages) && is_array($messages) ? $messages : [];
$errors = isset($errors) && is_array($errors) ? $errors : [];
$selectedTarget = (array)($report['selected_target'] ?? []);
$corporateTraffic = isset($report['corporate_traffic']) && is_array($report['corporate_traffic']) ? (array)$report['corporate_traffic'] : [];
$trafficSummary = isset($corporateTraffic['summary']) && is_array($corporateTraffic['summary']) ? (array)$corporateTraffic['summary'] : [];
$trafficByCode = isset($corporateTraffic['by_code']) && is_array($corporateTraffic['by_code']) ? (array)$corporateTraffic['by_code'] : [];
$trafficRuleDescription = trim((string)($trafficSummary['rule_description'] ?? 'Semaforo corporativo por doble validacion: desempeno y calidad de dato.'));
$trafficPerformanceCounter = isset($trafficSummary['performance']) && is_array($trafficSummary['performance']) ? (array)$trafficSummary['performance'] : ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
$trafficQualityCounter = isset($trafficSummary['quality']) && is_array($trafficSummary['quality']) ? (array)$trafficSummary['quality'] : ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
$trafficCorporateCounter = isset($trafficSummary['corporate']) && is_array($trafficSummary['corporate']) ? (array)$trafficSummary['corporate'] : ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
$selectedIncomeProfile = isset($selectedIncomeProfile) ? strtolower(trim((string)$selectedIncomeProfile)) : (string)($report['income_profile'] ?? 'niif');
if (!in_array($selectedIncomeProfile, ['niif', 'gerencial'], true)) {
  $selectedIncomeProfile = 'niif';
}
$incomeProfilePolicy = isset($incomeProfilePolicy) && is_array($incomeProfilePolicy) ? $incomeProfilePolicy : [];
$profileLocked = !empty($incomeProfilePolicy['is_locked']);
$buildTag = 'IND-20260408-3';

$formatDateTime = static function (string $value): string {
  $trimmed = trim($value);
  if ($trimmed === '') {
    return 'N/A';
  }
  $timestamp = strtotime($trimmed);
  if ($timestamp === false) {
    return $trimmed;
  }
  return date('Y-m-d H:i', $timestamp);
};

$targetSourceLabel = static function (string $source): string {
  $normalized = strtolower(trim($source));
  return match ($normalized) {
    'usuario' => 'Meta configurada (modificada por usuario)',
    'sugerida_perfil' => 'Meta sugerida aplicada',
    default => 'Meta configurada',
  };
};

$targetTrendLabel = static function (string $trend): string {
  $normalized = strtolower(trim($trend));
  return match ($normalized) {
    'mejor' => 'Mejor',
    'peor' => 'Peor',
    'igual' => 'Igual',
    'sin_dato' => 'Sin dato',
    default => 'Sin base',
  };
};

$selectedTargetValue = array_key_exists('meta', $selectedTarget) && $selectedTarget['meta'] !== null ? (float)$selectedTarget['meta'] : null;
$selectedTargetThresholdPct = array_key_exists('umbral_pct', $selectedTarget) && $selectedTarget['umbral_pct'] !== null ? (float)$selectedTarget['umbral_pct'] : null;
$selectedTargetNotes = trim((string)($selectedTarget['observacion'] ?? ''));
$selectedTargetSourceRaw = trim((string)($selectedTarget['source'] ?? ''));
$selectedTargetSourceLabel = $targetSourceLabel($selectedTargetSourceRaw);
$selectedTargetModifiedBy = trim((string)($selectedTarget['modified_by'] ?? ''));
$selectedTargetUpdatedAt = $formatDateTime((string)($selectedTarget['updated_at'] ?? ''));
$selectedTargetResultTrendRaw = trim((string)($selectedTarget['result_trend'] ?? 'sin_base'));
$selectedTargetResultTrendLabel = $targetTrendLabel($selectedTargetResultTrendRaw);
$selectedTargetSnapshot = array_key_exists('result_snapshot', $selectedTarget) && $selectedTarget['result_snapshot'] !== null ? (float)$selectedTarget['result_snapshot'] : null;
$selectedTargetTrendUpdatedAt = $formatDateTime((string)($selectedTarget['trend_updated_at'] ?? ''));
$selectedPlanOwner = trim((string)($selectedTarget['plan_responsable'] ?? ''));
$selectedPlanDueDate = trim((string)($selectedTarget['plan_fecha_compromiso'] ?? ''));
$selectedPlanProgressPct = array_key_exists('plan_avance_pct', $selectedTarget) && $selectedTarget['plan_avance_pct'] !== null
  ? (float)$selectedTarget['plan_avance_pct']
  : 0.0;
$selectedPlanUpdatedAtRaw = (string)($selectedTarget['plan_updated_at'] ?? '');
$selectedPlanUpdatedAt = $formatDateTime($selectedPlanUpdatedAtRaw);
$selectedRecommendedTargetValue = array_key_exists('meta_recomendada', $selectedTarget) && $selectedTarget['meta_recomendada'] !== null ? (float)$selectedTarget['meta_recomendada'] : null;
$selectedRecommendedTargetNotes = trim((string)($selectedTarget['observacion_recomendada'] ?? ''));
$selectedRecommendedTargetJustification = trim((string)($selectedTarget['justificacion_recomendada'] ?? ''));
$selectedRecommendedTargetAlternatives = trim((string)($selectedTarget['alternativas_recomendada'] ?? ''));
$selectedRecommendedTargetAlternativesRationale = trim((string)($selectedTarget['alternativas_justificacion_recomendada'] ?? ''));
$selectedRecommendedTargetPriority = trim((string)($selectedTarget['prioridad_recomendada'] ?? ''));
$selectedRecommendedTargetHorizonDays = array_key_exists('horizonte_dias_recomendada', $selectedTarget) && $selectedTarget['horizonte_dias_recomendada'] !== null
  ? (int)$selectedTarget['horizonte_dias_recomendada']
  : null;
$defaultTargetValue = $selectedTargetValue ?? $selectedRecommendedTargetValue;
$defaultTargetThresholdPct = $selectedTargetThresholdPct;
$defaultTargetNotes = $selectedTargetNotes !== '' ? $selectedTargetNotes : $selectedRecommendedTargetNotes;
$defaultPlanOwner = $selectedPlanOwner !== '' ? $selectedPlanOwner : 'Pendiente definir';
$defaultPlanDueDate = $selectedPlanDueDate;
$defaultPlanProgressPct = number_format(max(0.0, min(100.0, $selectedPlanProgressPct)), 2, '.', '');

$selectedRow = null;
foreach ($rows as $row) {
  if ((string)($row['codigo'] ?? '') === (string)$selectedCode) {
    $selectedRow = $row;
    break;
  }
}
$selectedAnnualValue = isset($selectedRow['anual']) && $selectedRow['anual'] !== null ? (float)$selectedRow['anual'] : null;
$selectedUnit = strtolower(trim((string)($selectedRow['unidad'] ?? '')));
$selectedTargetGap = ($selectedAnnualValue !== null && $selectedTargetValue !== null) ? ($selectedAnnualValue - $selectedTargetValue) : null;
$selectedTargetCompliance = ($selectedAnnualValue !== null && $selectedTargetValue !== null && abs($selectedTargetValue) > 0.000001)
  ? (($selectedAnnualValue / $selectedTargetValue) * 100.0)
  : null;
$selectedTrafficRow = isset($trafficByCode[strtoupper((string)$selectedCode)]) && is_array($trafficByCode[strtoupper((string)$selectedCode)])
  ? (array)$trafficByCode[strtoupper((string)$selectedCode)]
  : [];

$selectedVariableMap = [];
$selectedVariablesRaw = isset($selectedRow['variables_actual']) && is_array($selectedRow['variables_actual']) ? (array)$selectedRow['variables_actual'] : [];
foreach ($selectedVariablesRaw as $selectedVarRow) {
  if (!is_array($selectedVarRow)) {
    continue;
  }
  $selectedVarCode = strtoupper(trim((string)($selectedVarRow['codigo'] ?? '')));
  $selectedVarValue = $selectedVarRow['valor'] ?? null;
  if ($selectedVarCode === '' || $selectedVarValue === null || !is_numeric((string)$selectedVarValue)) {
    continue;
  }
  $selectedVariableMap[$selectedVarCode] = (float)$selectedVarValue;
}

$selectedComponentTargets = [];
if (in_array(strtoupper(trim((string)$selectedCode)), ['APALANCAMIENTO'], true) && $selectedTargetValue !== null && abs($selectedTargetValue) > 0.000001) {
  $pasivoActual = $selectedVariableMap['PASIVO_TOTAL'] ?? ($selectedVariableMap['C_PASIVOS_TOTALES'] ?? null);
  $patrimonioActual = $selectedVariableMap['PATRIMONIO'] ?? ($selectedVariableMap['C_PATRIMONIO_TOTAL'] ?? null);
  if ($pasivoActual !== null && $patrimonioActual !== null) {
    $patrimonioObjetivo = $pasivoActual / $selectedTargetValue;
    $pasivoObjetivo = $patrimonioActual * $selectedTargetValue;
    $deltaPatrimonio = $patrimonioObjetivo - $patrimonioActual;
    $deltaPasivo = $pasivoActual - $pasivoObjetivo;
    $selectedComponentTargets = [
      'pasivo_actual' => $pasivoActual,
      'patrimonio_actual' => $patrimonioActual,
      'patrimonio_objetivo' => $patrimonioObjetivo,
      'pasivo_objetivo' => $pasivoObjetivo,
      'delta_patrimonio' => $deltaPatrimonio,
      'delta_pasivo' => $deltaPasivo,
    ];
  }
}
$recommendedTargetsProfiles = isset($report['recommended_targets_profiles']) && is_array($report['recommended_targets_profiles'])
  ? (array)$report['recommended_targets_profiles']
  : [];
$recommendedTargetsNiif = isset($recommendedTargetsProfiles['niif']) && is_array($recommendedTargetsProfiles['niif'])
  ? (array)$recommendedTargetsProfiles['niif']
  : [];
$recommendedTargetsGerencial = isset($recommendedTargetsProfiles['gerencial']) && is_array($recommendedTargetsProfiles['gerencial'])
  ? (array)$recommendedTargetsProfiles['gerencial']
  : [];
$thresholdMatrixByCode = isset($thresholdMatrixByCode) && is_array($thresholdMatrixByCode) ? $thresholdMatrixByCode : [];

$thresholdConfiguredCount = 0;
$thresholdIncompleteCount = 0;
foreach ($rows as $rowForThresholdCount) {
  if (!is_array($rowForThresholdCount)) {
    continue;
  }
  $codeForThresholdCount = strtoupper(trim((string)($rowForThresholdCount['codigo'] ?? '')));
  if ($codeForThresholdCount === '') {
    continue;
  }
  $savedThresholdRow = isset($thresholdMatrixByCode[$codeForThresholdCount]) && is_array($thresholdMatrixByCode[$codeForThresholdCount])
    ? (array)$thresholdMatrixByCode[$codeForThresholdCount]
    : [];
  $isConfiguredThreshold = trim((string)($savedThresholdRow['naturaleza'] ?? '')) !== ''
    && array_key_exists('umbral_rojo', $savedThresholdRow) && $savedThresholdRow['umbral_rojo'] !== null
    && array_key_exists('umbral_amarillo', $savedThresholdRow) && $savedThresholdRow['umbral_amarillo'] !== null
    && array_key_exists('umbral_verde', $savedThresholdRow) && $savedThresholdRow['umbral_verde'] !== null
    && array_key_exists('umbral_exceso', $savedThresholdRow) && $savedThresholdRow['umbral_exceso'] !== null;
  if ($isConfiguredThreshold) {
    $thresholdConfiguredCount++;
  } else {
    $thresholdIncompleteCount++;
  }
}

$formatByUnit = static function ($value, string $unit): string {
  if ($value === null || $value === '' || !is_numeric($value)) {
    return 'Sin dato';
  }
  $number = number_format((float)$value, 2, ',', '.');
  $normalized = strtolower(trim($unit));
  if ($normalized === '%') {
    return $number . '%';
  }
  if ($normalized === 'dias') {
    return $number . ' dias';
  }
  if ($normalized === 'veces') {
    return $number . 'x';
  }
  if ($normalized === 'cop') {
    return '$' . $number;
  }
  return $number;
};

$formatHorizon = static function ($days): string {
  if ($days === null || $days === '' || !is_numeric((string)$days)) {
    return 'Sin horizonte sugerido';
  }
  $value = (int)$days;
  if ($value <= 0) {
    return 'Sin horizonte sugerido';
  }
  if ($value <= 30) {
    return $value . ' dias (corto plazo)';
  }
  if ($value <= 90) {
    return $value . ' dias (corto-mediano)';
  }
  return $value . ' dias (mediano plazo)';
};

$inferSourceFromFormula = static function (string $formula): string {
  $f = strtoupper(trim($formula));
  if ($f === '') {
    return 'Ambos';
  }
  $hasEsf = str_contains($f, 'ACTIVO')
    || str_contains($f, 'PASIVO')
    || str_contains($f, 'PATRIMONIO')
    || str_contains($f, 'CARTERA')
    || str_contains($f, 'CUENTAS_POR_COBRAR')
    || str_contains($f, 'CUENTAS_POR_PAGAR')
    || str_contains($f, 'INVENTARIO');
  $hasEpyg = str_contains($f, 'INGRESOS')
    || str_contains($f, 'GASTOS')
    || str_contains($f, 'UTILIDAD')
    || str_contains($f, 'EBIT')
    || str_contains($f, 'EBITDA')
    || str_contains($f, 'GANANCIA')
    || str_contains($f, 'COSTOS');
  if ($hasEsf && $hasEpyg) {
    return 'Ambos';
  }
  if ($hasEsf) {
    return 'ESF';
  }
  if ($hasEpyg) {
    return 'EPYG';
  }
  return 'Ambos';
};

$resolveRangeColor = static function (?float $value, string $nature, ?float $red, ?float $yellow, ?float $green, ?float $excess): array {
  if ($value === null) {
    return ['label' => 'Sin base', 'class' => 'secondary'];
  }
  $n = strtolower(trim($nature));
  if ($n === 'mayor_es_mejor') {
    if ($red !== null && $value < $red) return ['label' => 'Rojo', 'class' => 'danger'];
    if ($yellow !== null && $value < $yellow) return ['label' => 'Amarillo', 'class' => 'warning'];
    if ($green !== null && $value < $green) return ['label' => 'Verde basico', 'class' => 'success'];
    if ($excess !== null && $value >= $excess) return ['label' => 'Exceso', 'class' => 'info'];
    return ['label' => 'Verde', 'class' => 'success'];
  }
  if ($n === 'menor_es_mejor') {
    if ($red !== null && $value > $red) return ['label' => 'Rojo', 'class' => 'danger'];
    if ($yellow !== null && $value > $yellow) return ['label' => 'Amarillo', 'class' => 'warning'];
    if ($green !== null && $value > $green) return ['label' => 'Verde basico', 'class' => 'success'];
    if ($excess !== null && $value < $excess) return ['label' => 'Exceso', 'class' => 'info'];
    return ['label' => 'Verde', 'class' => 'success'];
  }
  // rango_optimo
  if ($red !== null && $value < $red) return ['label' => 'Rojo', 'class' => 'danger'];
  if ($yellow !== null && $value < $yellow) return ['label' => 'Amarillo', 'class' => 'warning'];
  if ($green !== null && $value <= $green) return ['label' => 'Verde', 'class' => 'success'];
  if ($excess !== null && $value > $excess) return ['label' => 'Exceso', 'class' => 'info'];
  return ['label' => 'Revisar', 'class' => 'warning'];
};

$defaultNatureByCode = [
  'ROE' => 'mayor_es_mejor',
  'ROA' => 'mayor_es_mejor',
  'ROIC' => 'mayor_es_mejor',
  'ROCE' => 'mayor_es_mejor',
  'ROI' => 'mayor_es_mejor',
  'MARGEN_BRUTO' => 'mayor_es_mejor',
  'MARGEN_EBITDA' => 'mayor_es_mejor',
  'MARGEN_NETO' => 'mayor_es_mejor',
  'MARGEN_OPERACIONAL' => 'mayor_es_mejor',
  'RAZON_CORRIENTE' => 'rango_optimo',
  'CAPITAL_TRABAJO_VALOR' => 'mayor_es_mejor',
  'DIAS_CARTERA' => 'menor_es_mejor',
  'DIAS_PROVEEDORES' => 'menor_es_mejor',
  'ROTACION_CARTERA' => 'mayor_es_mejor',
  'ROTACION_CARTERA_DIAS' => 'mayor_es_mejor',
  'ROTACION_ACTIVOS' => 'mayor_es_mejor',
  'EFECTIVIDAD_RECAUDO_PCT' => 'mayor_es_mejor',
  'COBERTURA_RECAUDO_CARTERA_PCT' => 'mayor_es_mejor',
  'SALDO_CARTERA_SOBRE_FACTURACION_PCT' => 'menor_es_mejor',
  'APALANCAMIENTO' => 'menor_es_mejor',
  'ENDEUDAMIENTO_TOTAL' => 'menor_es_mejor',
  'INDICE_ENDEUDAMIENTO' => 'menor_es_mejor',
  'COBERTURA_INTERESES' => 'mayor_es_mejor',
];

$planTrackingState = static function (string $owner, string $dueDate, $progress): array {
  $ownerClean = trim($owner);
  $progressValue = is_numeric((string)$progress) ? (float)$progress : 0.0;
  if ($progressValue < 0) {
    $progressValue = 0.0;
  } elseif ($progressValue > 100) {
    $progressValue = 100.0;
  }
  $today = date('Y-m-d');
  if ($ownerClean === '' && trim($dueDate) === '' && $progressValue <= 0.000001) {
    return ['label' => 'Sin plan', 'level' => 'secondary'];
  }
  if ($progressValue >= 99.995) {
    return ['label' => 'Cumplido', 'level' => 'success'];
  }
  if (trim($dueDate) !== '' && $dueDate < $today && $progressValue < 99.995) {
    return ['label' => 'Atrasado', 'level' => 'danger'];
  }
  if ($progressValue >= 60) {
    return ['label' => 'En curso', 'level' => 'primary'];
  }
  return ['label' => 'Iniciado', 'level' => 'warning'];
};

$monthlyLoadCutoffDay = 5;
$monthlyDisciplineState = static function (string $updatedAt, int $cutoffDay = 5): array {
  $cutoff = max(1, min(28, $cutoffDay));
  $trimmed = trim($updatedAt);
  if ($trimmed === '') {
    return ['key' => 'pendiente_mes', 'label' => 'Pendiente mes', 'level' => 'secondary'];
  }
  $timestamp = strtotime($trimmed);
  if ($timestamp === false) {
    return ['key' => 'pendiente_mes', 'label' => 'Pendiente mes', 'level' => 'secondary'];
  }

  $currentYear = (int)date('Y');
  $currentMonth = (int)date('n');
  $updateYear = (int)date('Y', $timestamp);
  $updateMonth = (int)date('n', $timestamp);
  $updateDay = (int)date('j', $timestamp);

  if ($updateYear > $currentYear || ($updateYear === $currentYear && $updateMonth > $currentMonth)) {
    return ['key' => 'al_dia', 'label' => 'Al dia', 'level' => 'success'];
  }
  if ($updateYear === $currentYear && $updateMonth === $currentMonth) {
    if ($updateDay <= $cutoff) {
      return ['key' => 'al_dia', 'label' => 'Al dia', 'level' => 'success'];
    }
    return ['key' => 'fuera_ventana', 'label' => 'Fuera ventana', 'level' => 'danger'];
  }
  return ['key' => 'pendiente_mes', 'label' => 'Pendiente mes', 'level' => 'warning'];
};
$selectedPlanState = $planTrackingState($selectedPlanOwner, $selectedPlanDueDate, $selectedPlanProgressPct);
$selectedMonthlyDiscipline = $monthlyDisciplineState($selectedPlanUpdatedAtRaw, $monthlyLoadCutoffDay);

$trafficBadgeClass = static function (string $level): string {
  $normalized = strtolower(trim($level));
  return match ($normalized) {
    'verde' => 'success',
    'amarillo' => 'warning',
    'rojo' => 'danger',
    default => 'secondary',
  };
};

$normalizeCategoryLabel = static function (string $category): string {
  $normalized = strtolower(trim($category));
  $normalized = preg_replace('/\s+/', ' ', $normalized) ?? '';
  if ($normalized === '') {
    return 'General';
  }

  $canonical = [
    'liquidez' => 'Liquidez',
    'endeudamiento' => 'Endeudamiento',
    'rentabilidad' => 'Rentabilidad',
    'eficiencia' => 'Eficiencia',
    'eficiencia cartera' => 'Eficiencia cartera',
    'eficiencia recaudos' => 'Eficiencia recaudos',
  ];
  if (isset($canonical[$normalized])) {
    return $canonical[$normalized];
  }

  return ucfirst($normalized);
};

$categorySummary = [];
foreach ($rows as $row) {
  $rawCategory = trim((string)($row['categoria'] ?? 'General'));
  $category = $normalizeCategoryLabel($rawCategory);
  if (!isset($categorySummary[$category])) {
    $categorySummary[$category] = 0;
  }
  $categorySummary[$category]++;
}
ksort($categorySummary, SORT_NATURAL | SORT_FLAG_CASE);
$categoryTotalIndicators = max(0, array_sum($categorySummary));

$componentCodes = [];
foreach ($componentChecklistRows as $item) {
  $code = strtoupper(trim((string)($item['codigo'] ?? '')));
  if ($code !== '') {
    $componentCodes[$code] = true;
  }
}

$aliasByTarget = [];
$displayChecklistRows = [];
$aliasHiddenCount = 0;
foreach ($componentChecklistRows as $item) {
  $code = strtoupper(trim((string)($item['codigo'] ?? '')));
  $origin = strtolower(trim((string)($item['origen'] ?? '')));
  $criteriaCompact = strtoupper(preg_replace('/\s+/', '', (string)($item['criterio'] ?? '')) ?? '');

  $isAliasProxy = $code !== ''
    && !str_starts_with($code, 'C_')
    && $origin === 'formula'
    && preg_match('/^C_[A-Z0-9_]+$/', $criteriaCompact) === 1
    && isset($componentCodes[$criteriaCompact]);

  if ($isAliasProxy) {
    if (!isset($aliasByTarget[$criteriaCompact])) {
      $aliasByTarget[$criteriaCompact] = [];
    }
    $aliasByTarget[$criteriaCompact][] = $code;
    $aliasHiddenCount++;
    continue;
  }
  $displayChecklistRows[] = $item;
}
foreach ($aliasByTarget as $targetCode => $aliases) {
  $normalized = [];
  foreach ((array)$aliases as $aliasCode) {
    $alias = strtoupper(trim((string)$aliasCode));
    if ($alias !== '') {
      $normalized[$alias] = $alias;
    }
  }
  $finalAliases = array_values($normalized);
  sort($finalAliases, SORT_STRING);
  $aliasByTarget[$targetCode] = $finalAliases;
}

$rowByCode = [];
foreach ($rows as $row) {
  $code = strtoupper(trim((string)($row['codigo'] ?? '')));
  if ($code !== '') {
    $rowByCode[$code] = $row;
  }
}

$componentByCode = [];
foreach ($componentChecklistRows as $item) {
  $code = strtoupper(trim((string)($item['codigo'] ?? '')));
  if ($code !== '') {
    $componentByCode[$code] = $item;
  }
}

$extractFormulaTokens = static function (string $formula): array {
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
  foreach ($matches[0] ?? [] as $token) {
    $token = strtoupper(trim((string)$token));
    if ($token === '' || isset($seen[$token])) {
      continue;
    }
    if (!preg_match('/^[0-9]+(?:\.[0-9]+)?$/', $token) && in_array($token, $reserved, true)) {
      continue;
    }
    $seen[$token] = true;
    $tokens[] = $token;
  }
  return $tokens;
};

$resolveDirection = static function (array $indicatorRow): string {
  $category = strtolower(trim((string)($indicatorRow['categoria'] ?? '')));
  $code = strtoupper(trim((string)($indicatorRow['codigo'] ?? '')));
  $name = strtolower(trim((string)($indicatorRow['nombre'] ?? '')));
  $scope = $category . ' ' . $code . ' ' . $name;
  if (
    str_contains($scope, 'endeud')
    || str_contains($scope, 'dias')
    || str_contains($scope, 'cartera')
    || str_contains($scope, 'mora')
    || str_contains($scope, 'saldo cartera')
  ) {
    return 'lower_is_better';
  }
  return 'higher_is_better';
};

$resolveTolerancePct = static function (string $code, string $direction): float {
  $normalizedCode = strtoupper(trim($code));
  $byCode = [
    'RAZON_CORRIENTE' => 5.0,
    'INDICE_ENDEUDAMIENTO' => 5.0,
    'ENDEUDAMIENTO_TOTAL' => 5.0,
    'MARGEN_UTILIDAD_NETA' => 10.0,
    'ROA' => 10.0,
    'ROI' => 10.0,
    'ROI_INV' => 10.0,
    'ROIC' => 8.0,
    'RETORNO_CAPITAL_INVERTIDO' => 8.0,
    'ROE' => 10.0,
    'RETORNO_PATRIMONIO' => 10.0,
    'ROCE' => 8.0,
    'DIAS_CARTERA' => 5.0,
    'EFECTIVIDAD_RECAUDO_PCT' => 3.0,
    'COBERTURA_RECAUDO_CARTERA_PCT' => 5.0,
    'SALDO_CARTERA_SOBRE_FACTURACION_PCT' => 5.0,
    'DIAS_PROVEEDORES' => 8.0,
    'NOPAT' => 0.0,
    'C_NOPAT' => 0.0,
  ];
  if (isset($byCode[$normalizedCode])) {
    return (float)$byCode[$normalizedCode];
  }
  return $direction === 'lower_is_better' ? 8.0 : 10.0;
};

$indicatorTheoryByCode = [
  'RAZON_CORRIENTE' => 'Liquidez inmediata para cubrir obligaciones de corto plazo.',
  'CAPITAL_TRABAJO' => 'Colchon operativo disponible para sostener la operacion.',
  'CAPITAL_TRABAJO_VALOR' => 'Colchon operativo disponible para sostener la operacion.',
  'INDICE_ENDEUDAMIENTO' => 'Porcentaje del activo financiado con pasivos.',
  'ENDEUDAMIENTO_TOTAL' => 'Nivel de apalancamiento total frente a activos.',
  'MARGEN_UTILIDAD_NETA' => 'Rentabilidad neta obtenida por cada peso de ingreso.',
  'ROA' => 'Retorno que generan los activos sobre la utilidad.',
  'ROI' => 'Retorno de la inversion sobre la base comprometida.',
  'ROI_INV' => 'Retorno de inversion del bloque operativo.',
  'ROIC' => 'Retorno sobre el capital efectivamente invertido en la operacion.',
  'RETORNO_CAPITAL_INVERTIDO' => 'Retorno del capital invertido para evaluar creacion de valor.',
  'ROE' => 'Retorno para el patrimonio o capital propio.',
  'RETORNO_PATRIMONIO' => 'Rentabilidad del patrimonio para los accionistas.',
  'ROCE' => 'Retorno sobre el capital empleado en el negocio.',
  'DIAS_CARTERA' => 'Tiempo promedio estimado para convertir cartera en caja.',
  'EFECTIVIDAD_RECAUDO_PCT' => 'Porcentaje facturado que efectivamente se recauda.',
  'COBERTURA_RECAUDO_CARTERA_PCT' => 'Capacidad de recuperar cartera en el periodo.',
  'SALDO_CARTERA_SOBRE_FACTURACION_PCT' => 'Proporcion de cartera pendiente frente a la facturacion.',
  'DIAS_PROVEEDORES' => 'Plazo promedio de pago a proveedores.',
  'NOPAT' => 'Utilidad operativa despues de impuestos, base de valor economico.',
  'C_NOPAT' => 'Variable operativa equivalente a NOPAT para modelacion.',
];

$categoryTheory = [
  'liquidez' => 'Mide capacidad de la empresa para atender compromisos de corto plazo.',
  'endeudamiento' => 'Mide nivel de apalancamiento y riesgo financiero.',
  'rentabilidad' => 'Mide creacion de utilidad sobre ingresos, activos y capital.',
  'eficiencia cartera' => 'Mide velocidad y calidad de conversion de cartera a caja.',
  'eficiencia recaudos' => 'Mide efectividad del recaudo frente a facturacion y saldo.',
  'eficiencia' => 'Mide productividad operativa en uso de recursos.',
];

$resolveTheory = static function (string $code, string $category) use ($indicatorTheoryByCode, $categoryTheory): string {
  $safeCode = strtoupper(trim($code));
  if ($safeCode !== '' && isset($indicatorTheoryByCode[$safeCode])) {
    return (string)$indicatorTheoryByCode[$safeCode];
  }
  $safeCategory = strtolower(trim($category));
  if ($safeCategory !== '' && isset($categoryTheory[$safeCategory])) {
    return (string)$categoryTheory[$safeCategory];
  }
  return 'Indicador de gestion financiera para monitoreo del desempeno del negocio.';
};

$indicatorWhyByCode = [
  'RAZON_CORRIENTE' => 'Porque anticipa riesgo de caja y de incumplimiento de corto plazo.',
  'CAPITAL_TRABAJO' => 'Porque permite anticipar tensiones de caja y capacidad de pago.',
  'CAPITAL_TRABAJO_VALOR' => 'Porque permite anticipar tensiones de caja y capacidad de pago.',
  'ENDEUDAMIENTO_TOTAL' => 'Porque define el nivel de riesgo financiero y presion de deuda.',
  'ROA' => 'Porque muestra si los activos estan generando retorno suficiente.',
  'ROI' => 'Porque valida si la inversion realmente crea retorno financiero.',
  'ROI_INV' => 'Porque valida si la inversion realmente crea retorno financiero.',
  'ROIC' => 'Porque compara rentabilidad operativa contra capital comprometido.',
  'RETORNO_CAPITAL_INVERTIDO' => 'Porque compara rentabilidad operativa contra capital comprometido.',
  'ROE' => 'Porque refleja el valor generado para los accionistas.',
  'RETORNO_PATRIMONIO' => 'Porque refleja el valor generado para los accionistas.',
  'ROCE' => 'Porque mide eficiencia del capital empleado en la operacion.',
  'NOPAT' => 'Porque es la base para medir creacion o destruccion de valor economico.',
  'C_NOPAT' => 'Porque es la base para medir creacion o destruccion de valor economico.',
  'DIAS_CARTERA' => 'Porque impacta liquidez, mora y necesidad de financiacion.',
  'FLUJO_CAJA_OPERATIVO' => 'Porque determina sostenibilidad de la operacion en caja real.',
];
$categoryWhy = [
  'liquidez' => 'Porque permite anticipar tensiones de caja y capacidad de pago.',
  'endeudamiento' => 'Porque evidencia el riesgo de apalancamiento y de costo financiero.',
  'rentabilidad' => 'Porque confirma si la operacion genera valor suficiente.',
  'eficiencia cartera' => 'Porque acelera conversion de ventas a caja y reduce mora.',
  'eficiencia recaudos' => 'Porque conecta gestion de cobranza con liquidez operativa.',
  'eficiencia' => 'Porque mejora productividad y uso de recursos.',
];
$resolveWhy = static function (string $code, string $category) use ($indicatorWhyByCode, $categoryWhy): string {
  $safeCode = strtoupper(trim($code));
  if ($safeCode !== '' && isset($indicatorWhyByCode[$safeCode])) {
    return (string)$indicatorWhyByCode[$safeCode];
  }
  $safeCategory = strtolower(trim($category));
  if ($safeCategory !== '' && isset($categoryWhy[$safeCategory])) {
    return (string)$categoryWhy[$safeCategory];
  }
  return 'Porque permite tomar decisiones de gestion financiera con base tecnica.';
};

$indicatorForWhatByCode = [
  'RAZON_CORRIENTE' => 'Para ajustar capital de trabajo, pagos y politicas de recaudo.',
  'CAPITAL_TRABAJO' => 'Para sostener operacion y cumplir obligaciones oportunamente.',
  'CAPITAL_TRABAJO_VALOR' => 'Para sostener operacion y cumplir obligaciones oportunamente.',
  'ENDEUDAMIENTO_TOTAL' => 'Para definir limites de deuda y estrategia de financiacion.',
  'ROA' => 'Para priorizar activos mas productivos y desinvertir activos ineficientes.',
  'ROI' => 'Para decidir continuidad, ajuste o descarte de inversiones.',
  'ROI_INV' => 'Para decidir continuidad, ajuste o descarte de inversiones.',
  'ROIC' => 'Para comparar rendimiento operativo contra costo de capital.',
  'RETORNO_CAPITAL_INVERTIDO' => 'Para comparar rendimiento operativo contra costo de capital.',
  'ROE' => 'Para orientar decisiones de rentabilidad al accionista.',
  'RETORNO_PATRIMONIO' => 'Para orientar decisiones de rentabilidad al accionista.',
  'ROCE' => 'Para optimizar asignacion de capital en unidades de negocio.',
  'NOPAT' => 'Para alimentar EVA/valor economico y decisiones de estrategia.',
  'C_NOPAT' => 'Para alimentar EVA/valor economico y decisiones de estrategia.',
  'DIAS_CARTERA' => 'Para fijar metas de cobranza y acciones comerciales por riesgo.',
  'FLUJO_CAJA_OPERATIVO' => 'Para asegurar continuidad operativa sin tension de tesoreria.',
];
$categoryForWhat = [
  'liquidez' => 'Para sostener operacion y cumplir obligaciones oportunamente.',
  'endeudamiento' => 'Para balancear crecimiento con riesgo financiero aceptable.',
  'rentabilidad' => 'Para medir valor generado y mejorar decisiones de inversion.',
  'eficiencia cartera' => 'Para elevar recaudo y bajar deterioro de cartera.',
  'eficiencia recaudos' => 'Para fortalecer conversion de facturacion en caja.',
  'eficiencia' => 'Para incrementar productividad y control operativo.',
];
$resolveForWhat = static function (string $code, string $category) use ($indicatorForWhatByCode, $categoryForWhat): string {
  $safeCode = strtoupper(trim($code));
  if ($safeCode !== '' && isset($indicatorForWhatByCode[$safeCode])) {
    return (string)$indicatorForWhatByCode[$safeCode];
  }
  $safeCategory = strtolower(trim($category));
  if ($safeCategory !== '' && isset($categoryForWhat[$safeCategory])) {
    return (string)$categoryForWhat[$safeCategory];
  }
  return 'Para seguimiento de gestion, metas y toma de decisiones financieras.';
};

$categoryPriority = static function (string $category): int {
  $key = strtolower(trim($category));
  return match ($key) {
    'liquidez' => 1,
    'endeudamiento' => 2,
    'rentabilidad' => 3,
    'eficiencia cartera' => 4,
    'eficiencia recaudos' => 5,
    'eficiencia' => 6,
    default => 99,
  };
};

$academyGroups = [];
foreach ($rows as $row) {
  $code = strtoupper(trim((string)($row['codigo'] ?? '')));
  if ($code === '') {
    continue;
  }
  $category = $normalizeCategoryLabel(trim((string)($row['categoria'] ?? 'General')));
  $unit = strtolower(trim((string)($row['unidad'] ?? '')));
  $formula = trim((string)($row['formula'] ?? ''));
  $result = isset($row['anual']) && $row['anual'] !== null ? (float)$row['anual'] : null;
  $configuredTarget = isset($row['meta']) && $row['meta'] !== null ? (float)$row['meta'] : null;
  $suggestedTarget = isset($row['meta_recomendada']) && $row['meta_recomendada'] !== null ? (float)$row['meta_recomendada'] : null;
  $target = $configuredTarget ?? $suggestedTarget;
  $targetSource = $configuredTarget !== null ? 'Meta configurada' : ($suggestedTarget !== null ? 'Meta sugerida' : 'Sin meta');
  $direction = $resolveDirection($row);
  $tolerancePct = $resolveTolerancePct($code, $direction);
  $warningThreshold = null;
  if ($target !== null && abs($target) > 0.000001) {
    $targetAbs = abs($target);
    if ($direction === 'higher_is_better') {
      $warningThreshold = $target - ($targetAbs * ($tolerancePct / 100.0));
    } else {
      $warningThreshold = $target + ($targetAbs * ($tolerancePct / 100.0));
    }
  }

  $tokens = $extractFormulaTokens($formula);
  $variables = [];
  $missingVariablesCount = 0;
  foreach ($tokens as $token) {
    $isNumeric = preg_match('/^[0-9]+(?:\.[0-9]+)?$/', $token) === 1;
    if ($isNumeric) {
      $variables[] = [
        'codigo' => $token,
        'nombre' => 'Constante numerica',
        'valor' => (float)$token,
        'origen' => 'Constante',
      ];
      continue;
    }
    if (isset($componentByCode[$token])) {
      $component = (array)$componentByCode[$token];
      $variables[] = [
        'codigo' => $token,
        'nombre' => trim((string)($component['nombre'] ?? $token)),
        'valor' => $component['anual'] ?? null,
        'origen' => 'Variable base',
      ];
      continue;
    }
    if (isset($rowByCode[$token])) {
      $baseIndicator = (array)$rowByCode[$token];
      $variables[] = [
        'codigo' => $token,
        'nombre' => trim((string)($baseIndicator['nombre'] ?? $token)),
        'valor' => $baseIndicator['anual'] ?? null,
        'origen' => 'Indicador derivado',
      ];
      continue;
    }
    $variables[] = [
      'codigo' => $token,
      'nombre' => 'Variable no encontrada',
      'valor' => null,
      'origen' => 'Sin fuente',
    ];
    $missingVariablesCount++;
  }

  $trafficRow = isset($trafficByCode[$code]) && is_array($trafficByCode[$code]) ? (array)$trafficByCode[$code] : [];
  $performance = isset($trafficRow['performance']) && is_array($trafficRow['performance']) ? (array)$trafficRow['performance'] : ['label' => 'Gris', 'level' => 'gris', 'reason' => 'Sin evaluacion'];
  $quality = isset($trafficRow['quality']) && is_array($trafficRow['quality']) ? (array)$trafficRow['quality'] : ['label' => 'Gris', 'level' => 'gris', 'reason' => 'Sin evaluacion'];
  $corporate = isset($trafficRow['corporate']) && is_array($trafficRow['corporate']) ? (array)$trafficRow['corporate'] : ['label' => 'Gris', 'level' => 'gris', 'reason' => 'Sin evaluacion'];

  $academyGroups[$category][] = [
    'codigo' => $code,
    'nombre' => trim((string)($row['nombre'] ?? $code)),
    'categoria' => $category,
    'unidad' => $unit,
    'formula' => $formula,
    'resultado' => $result,
    'meta' => $target,
    'meta_source' => $targetSource,
    'direction' => $direction,
    'tolerance_pct' => $tolerancePct,
    'warning_threshold' => $warningThreshold,
    'teoria' => $resolveTheory($code, $category),
    'por_que' => $resolveWhy($code, $category),
    'para_que' => $resolveForWhat($code, $category),
    'variables' => $variables,
    'missing_variables_count' => $missingVariablesCount,
    'performance' => $performance,
    'quality' => $quality,
    'corporate' => $corporate,
  ];
}

uksort($academyGroups, static function (string $a, string $b) use ($categoryPriority): int {
  $pa = $categoryPriority($a);
  $pb = $categoryPriority($b);
  if ($pa !== $pb) {
    return $pa <=> $pb;
  }
  return strcasecmp($a, $b);
});

foreach ($academyGroups as &$groupRows) {
  usort($groupRows, static function (array $a, array $b): int {
    return strcasecmp((string)($a['codigo'] ?? ''), (string)($b['codigo'] ?? ''));
  });
}
unset($groupRows);

$academyByCode = [];
foreach ($academyGroups as $academyRows) {
  foreach ($academyRows as $academyRow) {
    $academyCode = strtoupper(trim((string)($academyRow['codigo'] ?? '')));
    if ($academyCode === '') {
      continue;
    }
    $academyByCode[$academyCode] = $academyRow;
  }
}

$targetAdvisoryByCode = [];
foreach ($rows as $row) {
  $code = strtoupper(trim((string)($row['codigo'] ?? '')));
  if ($code === '') {
    continue;
  }
  $name = trim((string)($row['nombre'] ?? $code));
  $unit = strtolower(trim((string)($row['unidad'] ?? '')));
  $result = isset($row['anual']) && $row['anual'] !== null && is_numeric($row['anual']) ? (float)$row['anual'] : null;
  $configuredMeta = isset($row['meta']) && $row['meta'] !== null && is_numeric($row['meta']) ? (float)$row['meta'] : null;
  $configuredThresholdPct = array_key_exists('umbral_pct', $row) && $row['umbral_pct'] !== null && is_numeric((string)$row['umbral_pct'])
    ? (float)$row['umbral_pct']
    : null;
  $configuredObs = trim((string)($row['meta_observacion'] ?? ''));
  $configuredSource = trim((string)($row['meta_source'] ?? ''));
  $configuredBy = trim((string)($row['meta_modified_by'] ?? ''));
  $configuredUpdatedAt = $formatDateTime((string)($row['meta_updated_at'] ?? ''));
  $configuredResultSnapshot = isset($row['meta_result_snapshot']) && $row['meta_result_snapshot'] !== null && is_numeric((string)$row['meta_result_snapshot'])
    ? (float)$row['meta_result_snapshot']
    : null;
  $configuredTrend = trim((string)($row['meta_result_trend'] ?? 'sin_base'));
  $configuredPlanOwner = trim((string)($row['plan_responsable'] ?? ''));
  $configuredPlanDueDate = trim((string)($row['plan_fecha_compromiso'] ?? ''));
  $configuredPlanProgress = array_key_exists('plan_avance_pct', $row) && $row['plan_avance_pct'] !== null && is_numeric((string)$row['plan_avance_pct'])
    ? (float)$row['plan_avance_pct']
    : 0.0;
  $configuredPlanUpdatedAt = $formatDateTime((string)($row['plan_updated_at'] ?? ''));
  $activeSuggestedMeta = isset($row['meta_recomendada']) && $row['meta_recomendada'] !== null && is_numeric($row['meta_recomendada']) ? (float)$row['meta_recomendada'] : null;
  $activeSuggestedObs = trim((string)($row['meta_recomendada_observacion'] ?? ''));
  $activeSuggestedJustification = trim((string)($row['meta_recomendada_justificacion'] ?? ''));
  $activeSuggestedAlternatives = trim((string)($row['meta_recomendada_alternativas'] ?? ''));
  $activeSuggestedAlternativesRationale = trim((string)($row['meta_recomendada_alternativas_justificacion'] ?? ''));
  $activeSuggestedPriority = trim((string)($row['meta_recomendada_prioridad'] ?? ''));
  $activeSuggestedHorizonDays = array_key_exists('meta_recomendada_horizonte_dias', $row) && $row['meta_recomendada_horizonte_dias'] !== null
    ? (int)$row['meta_recomendada_horizonte_dias']
    : null;
  $niifMeta = isset($recommendedTargetsNiif[$code]['meta']) && is_numeric($recommendedTargetsNiif[$code]['meta']) ? (float)$recommendedTargetsNiif[$code]['meta'] : null;
  $niifObs = isset($recommendedTargetsNiif[$code]['observacion']) ? trim((string)$recommendedTargetsNiif[$code]['observacion']) : '';
  $niifJustification = isset($recommendedTargetsNiif[$code]['justificacion']) ? trim((string)$recommendedTargetsNiif[$code]['justificacion']) : '';
  $niifAlternatives = isset($recommendedTargetsNiif[$code]['alternativas']) ? trim((string)$recommendedTargetsNiif[$code]['alternativas']) : '';
  $niifAlternativesRationale = isset($recommendedTargetsNiif[$code]['alternativas_justificacion']) ? trim((string)$recommendedTargetsNiif[$code]['alternativas_justificacion']) : '';
  $niifPriority = isset($recommendedTargetsNiif[$code]['prioridad']) ? trim((string)$recommendedTargetsNiif[$code]['prioridad']) : '';
  $niifHorizonDays = isset($recommendedTargetsNiif[$code]['horizonte_dias']) ? (int)$recommendedTargetsNiif[$code]['horizonte_dias'] : null;
  $gerencialMeta = isset($recommendedTargetsGerencial[$code]['meta']) && is_numeric($recommendedTargetsGerencial[$code]['meta']) ? (float)$recommendedTargetsGerencial[$code]['meta'] : null;
  $gerencialObs = isset($recommendedTargetsGerencial[$code]['observacion']) ? trim((string)$recommendedTargetsGerencial[$code]['observacion']) : '';
  $gerencialJustification = isset($recommendedTargetsGerencial[$code]['justificacion']) ? trim((string)$recommendedTargetsGerencial[$code]['justificacion']) : '';
  $gerencialAlternatives = isset($recommendedTargetsGerencial[$code]['alternativas']) ? trim((string)$recommendedTargetsGerencial[$code]['alternativas']) : '';
  $gerencialAlternativesRationale = isset($recommendedTargetsGerencial[$code]['alternativas_justificacion']) ? trim((string)$recommendedTargetsGerencial[$code]['alternativas_justificacion']) : '';
  $gerencialPriority = isset($recommendedTargetsGerencial[$code]['prioridad']) ? trim((string)$recommendedTargetsGerencial[$code]['prioridad']) : '';
  $gerencialHorizonDays = isset($recommendedTargetsGerencial[$code]['horizonte_dias']) ? (int)$recommendedTargetsGerencial[$code]['horizonte_dias'] : null;
  $direction = $resolveDirection($row);
  $tolerancePct = $resolveTolerancePct($code, $direction);
  $trafficRow = isset($trafficByCode[$code]) && is_array($trafficByCode[$code]) ? (array)$trafficByCode[$code] : [];
  $performance = isset($trafficRow['performance']) && is_array($trafficRow['performance']) ? (array)$trafficRow['performance'] : ['label' => 'Gris', 'level' => 'gris'];
  $quality = isset($trafficRow['quality']) && is_array($trafficRow['quality']) ? (array)$trafficRow['quality'] : ['label' => 'Gris', 'level' => 'gris'];
  $corporate = isset($trafficRow['corporate']) && is_array($trafficRow['corporate']) ? (array)$trafficRow['corporate'] : ['label' => 'Gris', 'level' => 'gris'];

  $targetAdvisoryByCode[$code] = [
    'code' => $code,
    'name' => $name,
    'unit' => $unit,
    'result' => $result,
    'configured_meta' => $configuredMeta,
    'configured_umbral_pct' => $configuredThresholdPct,
    'configured_obs' => $configuredObs,
    'configured_source' => $configuredSource,
    'configured_source_label' => $targetSourceLabel($configuredSource),
    'configured_by' => $configuredBy !== '' ? $configuredBy : 'N/A',
    'configured_updated_at' => $configuredUpdatedAt,
    'configured_result_snapshot' => $configuredResultSnapshot,
    'configured_result_trend' => $configuredTrend,
    'configured_result_trend_label' => $targetTrendLabel($configuredTrend),
    'configured_plan_owner' => $configuredPlanOwner,
    'configured_plan_due_date' => $configuredPlanDueDate,
    'configured_plan_progress_pct' => $configuredPlanProgress,
    'configured_plan_updated_at' => $configuredPlanUpdatedAt,
    'active_suggested_meta' => $activeSuggestedMeta,
    'active_suggested_obs' => $activeSuggestedObs,
    'active_suggested_justificacion' => $activeSuggestedJustification,
    'active_suggested_alternativas' => $activeSuggestedAlternatives,
    'active_suggested_alternativas_justificacion' => $activeSuggestedAlternativesRationale,
    'active_suggested_prioridad' => $activeSuggestedPriority,
    'active_suggested_horizonte_dias' => $activeSuggestedHorizonDays,
    'niif_meta' => $niifMeta,
    'niif_obs' => $niifObs,
    'niif_justificacion' => $niifJustification,
    'niif_alternativas' => $niifAlternatives,
    'niif_alternativas_justificacion' => $niifAlternativesRationale,
    'niif_prioridad' => $niifPriority,
    'niif_horizonte_dias' => $niifHorizonDays,
    'gerencial_meta' => $gerencialMeta,
    'gerencial_obs' => $gerencialObs,
    'gerencial_justificacion' => $gerencialJustification,
    'gerencial_alternativas' => $gerencialAlternatives,
    'gerencial_alternativas_justificacion' => $gerencialAlternativesRationale,
    'gerencial_prioridad' => $gerencialPriority,
    'gerencial_horizonte_dias' => $gerencialHorizonDays,
    'direction' => $direction,
    'tolerance_pct' => $tolerancePct,
    'performance_label' => (string)($performance['label'] ?? 'Gris'),
    'performance_level' => (string)($performance['level'] ?? 'gris'),
    'quality_label' => (string)($quality['label'] ?? 'Gris'),
    'quality_level' => (string)($quality['level'] ?? 'gris'),
    'corporate_label' => (string)($corporate['label'] ?? 'Gris'),
    'corporate_level' => (string)($corporate['level'] ?? 'gris'),
  ];
}

$priorityRank = static function (string $priority): int {
  $normalized = strtolower(trim($priority));
  return match ($normalized) {
    'alta' => 1,
    'media' => 2,
    'baja' => 3,
    default => 4,
  };
};

$executionMatrixRows = [];
$executionStateCounter = [
  'sin_plan' => 0,
  'iniciado' => 0,
  'en_curso' => 0,
  'atrasado' => 0,
  'cumplido' => 0,
];
$executionMonthlyCounter = [
  'al_dia' => 0,
  'fuera_ventana' => 0,
  'pendiente_mes' => 0,
];
foreach ($rows as $row) {
  $code = strtoupper(trim((string)($row['codigo'] ?? '')));
  if ($code === '') {
    continue;
  }
  $name = trim((string)($row['nombre'] ?? $code));
  $category = $normalizeCategoryLabel((string)($row['categoria'] ?? 'General'));
  $unit = strtolower(trim((string)($row['unidad'] ?? '')));
  $result = array_key_exists('anual', $row) && $row['anual'] !== null && is_numeric((string)$row['anual']) ? (float)$row['anual'] : null;
  $meta = array_key_exists('meta', $row) && $row['meta'] !== null && is_numeric((string)$row['meta']) ? (float)$row['meta'] : null;
  $owner = trim((string)($row['plan_responsable'] ?? ''));
  $dueDate = trim((string)($row['plan_fecha_compromiso'] ?? ''));
  $progress = array_key_exists('plan_avance_pct', $row) && $row['plan_avance_pct'] !== null && is_numeric((string)$row['plan_avance_pct'])
    ? (float)$row['plan_avance_pct']
    : 0.0;
  if ($progress < 0) {
    $progress = 0.0;
  } elseif ($progress > 100) {
    $progress = 100.0;
  }
  $priority = trim((string)($row['meta_recomendada_prioridad'] ?? ''));
  $horizonDays = array_key_exists('meta_recomendada_horizonte_dias', $row) && $row['meta_recomendada_horizonte_dias'] !== null && is_numeric((string)$row['meta_recomendada_horizonte_dias'])
    ? (int)$row['meta_recomendada_horizonte_dias']
    : null;
  $state = $planTrackingState($owner, $dueDate, $progress);
  $planUpdatedAtRaw = trim((string)($row['plan_updated_at'] ?? ''));
  $monthlyState = $monthlyDisciplineState($planUpdatedAtRaw, $monthlyLoadCutoffDay);
  $monthlyKey = (string)($monthlyState['key'] ?? 'pendiente_mes');
  if (!array_key_exists($monthlyKey, $executionMonthlyCounter)) {
    $monthlyKey = 'pendiente_mes';
  }
  $executionMonthlyCounter[$monthlyKey]++;
  $stateLabel = strtolower(trim((string)($state['label'] ?? 'sin plan')));
  if ($stateLabel === 'sin plan') {
    $executionStateCounter['sin_plan']++;
  } elseif ($stateLabel === 'iniciado') {
    $executionStateCounter['iniciado']++;
  } elseif ($stateLabel === 'en curso') {
    $executionStateCounter['en_curso']++;
  } elseif ($stateLabel === 'atrasado') {
    $executionStateCounter['atrasado']++;
  } elseif ($stateLabel === 'cumplido') {
    $executionStateCounter['cumplido']++;
  }
  $trafficRow = isset($trafficByCode[$code]) && is_array($trafficByCode[$code]) ? (array)$trafficByCode[$code] : [];
  $corporate = isset($trafficRow['corporate']) && is_array($trafficRow['corporate']) ? (array)$trafficRow['corporate'] : ['label' => 'Gris', 'level' => 'gris'];

  $executionMatrixRows[] = [
    'codigo' => $code,
    'nombre' => $name,
    'categoria' => $category,
    'unidad' => $unit,
    'resultado' => $result,
    'meta' => $meta,
    'responsable' => $owner !== '' ? $owner : 'Pendiente definir',
    'fecha_compromiso' => $dueDate !== '' ? $dueDate : '',
    'avance_pct' => $progress,
    'estado_plan' => $state,
    'disciplina_corte' => $monthlyState,
    'plan_updated_at' => $planUpdatedAtRaw,
    'prioridad' => $priority !== '' ? $priority : 'Sin prioridad sugerida',
    'horizonte_dias' => $horizonDays,
    'corporativo_label' => (string)($corporate['label'] ?? 'Gris'),
    'corporativo_level' => (string)($corporate['level'] ?? 'gris'),
  ];
}
usort($executionMatrixRows, static function (array $a, array $b) use ($priorityRank): int {
  $priorityDiff = $priorityRank((string)($a['prioridad'] ?? '')) <=> $priorityRank((string)($b['prioridad'] ?? ''));
  if ($priorityDiff !== 0) {
    return $priorityDiff;
  }
  $dueA = trim((string)($a['fecha_compromiso'] ?? ''));
  $dueB = trim((string)($b['fecha_compromiso'] ?? ''));
  if ($dueA === '' && $dueB !== '') {
    return 1;
  }
  if ($dueA !== '' && $dueB === '') {
    return -1;
  }
  if ($dueA !== $dueB) {
    return strcmp($dueA, $dueB);
  }
  return strcmp((string)($a['codigo'] ?? ''), (string)($b['codigo'] ?? ''));
});

$visibleVariablesCount = count($displayChecklistRows);

$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
$stepQuery = 'area_id=' . (int)$selectedAreaId
  . '&anio=' . (int)$selectedYear
  . '&mode=' . urlencode((string)$selectedMode)
  . '&income_profile=' . urlencode($selectedIncomeProfile)
  . '&codigo=' . urlencode((string)$selectedCode)
  . '&limit=' . (int)$tableLimit;
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h((string)$title); ?></title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
  <style>
    .state-ok { background: #ecfdf3; }
    .state-warn { background: #fff8e6; }
    .state-danger { background: #ffecec; }
    .step-link { min-width: 180px; text-align: center; }
  </style>
</head>
<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h4 m-0"><?php echo $h((string)$title); ?> <span class="badge text-bg-light border align-middle"><?php echo $h($buildTag); ?></span></h1>
      <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h(\App\Navigation\DashboardNavigationContext::href($url('finanzas/dashboard'), $_GET, isset($selectedYear) ? (int)$selectedYear : null, isset($selectedMonth) ? (int)$selectedMonth : null, isset($selectedAreaId) ? (int)$selectedAreaId : null)); ?>">Volver al dashboard</a>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
      <a class="btn btn-primary btn-sm step-link" href="<?php echo $h($url('finanzas/indicadores') . '?' . $stepQuery . '&view=hoja'); ?>">1) Academia y objetivos</a>
      <a class="btn btn-outline-primary btn-sm step-link" href="<?php echo $h($url('finanzas/indicadores') . '?' . $stepQuery . '&view=auditoria'); ?>">2) Analisis tecnico</a>
      <a class="btn btn-outline-primary btn-sm step-link" href="<?php echo $h($url('finanzas/indicadores') . '?' . $stepQuery . '&view=analisis'); ?>">3) Lectura ejecutiva</a>
      <a class="btn btn-outline-secondary btn-sm step-link" href="<?php echo $h($url('finanzas/indicadores') . '?' . $stepQuery . '&view=presupuesto_pdf'); ?>" target="_blank">Informe presupuestos</a>
    </div>

    <?php foreach ($messages as $message): ?>
      <div class="alert alert-success"><?php echo $h((string)$message); ?></div>
    <?php endforeach; ?>
    <?php foreach ($errors as $error): ?>
      <div class="alert alert-danger"><?php echo $h((string)$error); ?></div>
    <?php endforeach; ?>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <form method="get" class="row g-3">
          <input type="hidden" name="view" value="hoja">
          <div class="col-md-3">
            <label class="form-label">Area</label>
            <select class="form-select" name="area_id" required>
              <?php foreach ($areas as $area): ?>
                <?php $areaId = (int)($area['id'] ?? 0); ?>
                <option value="<?php echo $areaId; ?>" <?php echo $areaId === $selectedAreaId ? 'selected' : ''; ?>><?php echo $h((string)($area['nombre'] ?? '')); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Anio</label>
            <select class="form-select" name="anio">
              <?php foreach ($availableYears as $year): ?>
                <option value="<?php echo (int)$year; ?>" <?php echo (int)$year === $selectedYear ? 'selected' : ''; ?>><?php echo (int)$year; ?></option>
              <?php endforeach; ?>
              <?php if ($availableYears === []): ?>
                <option value="<?php echo $selectedYear; ?>"><?php echo $selectedYear; ?></option>
              <?php endif; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Modo</label>
            <select class="form-select" name="mode">
              <option value="resultado" <?php echo $selectedMode === 'resultado' ? 'selected' : ''; ?>>Resultado</option>
              <option value="presupuesto" <?php echo $selectedMode === 'presupuesto' ? 'selected' : ''; ?>>Presupuesto</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Perfil ingresos</label>
            <select class="form-select" name="income_profile" <?php echo $profileLocked ? 'disabled' : ''; ?>>
              <option value="niif" <?php echo $selectedIncomeProfile === 'niif' ? 'selected' : ''; ?>>NIIF</option>
              <option value="gerencial" <?php echo $selectedIncomeProfile === 'gerencial' ? 'selected' : ''; ?>>Gerencial</option>
            </select>
            <?php if ($profileLocked): ?>
              <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
            <?php endif; ?>
            <?php require dirname(__DIR__).'/partials/perfil_consulta.php'; ?>
          </div>
          <div class="col-md-2">
            <label class="form-label">Indicador foco</label>
            <select class="form-select" name="codigo">
              <option value="">Auto</option>
              <?php foreach ($rows as $row): ?>
                <?php $code = (string)($row['codigo'] ?? ''); ?>
                <option value="<?php echo $h($code); ?>" <?php echo $code === (string)$selectedCode ? 'selected' : ''; ?>><?php echo $h($code . ' - ' . (string)($row['nombre'] ?? '')); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-1 d-flex align-items-end">
            <button class="btn btn-primary w-100">Actualizar</button>
          </div>
        </form>
      </div>
    </div>

      <div class="row g-3 mb-3">
        <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Indicadores</div><div class="h5 mb-0"><?php echo (int)($summary['indicadores'] ?? count($rows)); ?></div></div></div></div>
        <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Con valor anual</div><div class="h5 mb-0"><?php echo (int)($summary['con_valor'] ?? 0); ?></div></div></div></div>
        <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Sin valor anual</div><div class="h5 mb-0"><?php echo (int)($summary['sin_valor'] ?? 0); ?></div></div></div></div>
        <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Con meta configurada</div><div class="h5 mb-0"><?php echo (int)($summary['con_meta'] ?? 0); ?></div></div></div></div>
        <div class="col-md-2"><div class="card shadow-sm border-success"><div class="card-body"><div class="text-muted small">Umbral configurado</div><div class="h5 mb-0 text-success"><?php echo (int)$thresholdConfiguredCount; ?></div></div></div></div>
        <div class="col-md-2"><div class="card shadow-sm border-secondary"><div class="card-body"><div class="text-muted small">Umbral incompleto</div><div class="h5 mb-0 text-secondary"><?php echo (int)$thresholdIncompleteCount; ?></div></div></div></div>
      </div>

    <div class="card shadow-sm mb-3" id="semaforo-v2">
      <div class="card-body">
        <h2 class="h6 mb-2">Semaforo corporativo v2 (doble validacion)</h2>
        <div class="alert alert-info py-2 small mb-2">
          <strong>Lectura unica del Semaforo v2:</strong>
          <br>1) <strong>Desempeno</strong> = compara resultado vs meta.
          <br>2) <strong>Calidad</strong> = confianza del dato (auditoria tecnica).
          <br>3) <strong>Corporativo</strong> = decision final combinada.
          <br><strong>Regla clave:</strong> si calidad es <strong>Rojo</strong>, corporativo queda <strong>Rojo</strong>.
          Si calidad es <strong>Amarillo</strong> y desempeno <strong>Verde</strong>, corporativo queda <strong>Amarillo</strong>.
          Si desempeno esta <strong>Gris</strong> (sin meta), el corporativo no puede quedar verde.
          <br><span class="text-muted">Criterio tecnico aplicado: <?php echo $h($trafficRuleDescription); ?></span>
        </div>
        <div class="row g-2">
          <div class="col-md-4">
            <div class="border rounded p-2 bg-light small">
              <div class="fw-semibold mb-1">Desempeno vs meta</div>
              <div>Verde: <?php echo (int)($trafficPerformanceCounter['verde'] ?? 0); ?> | Amarillo: <?php echo (int)($trafficPerformanceCounter['amarillo'] ?? 0); ?> | Rojo: <?php echo (int)($trafficPerformanceCounter['rojo'] ?? 0); ?> | Gris: <?php echo (int)($trafficPerformanceCounter['gris'] ?? 0); ?></div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="border rounded p-2 bg-light small">
              <div class="fw-semibold mb-1">Calidad de dato</div>
              <div>Verde: <?php echo (int)($trafficQualityCounter['verde'] ?? 0); ?> | Amarillo: <?php echo (int)($trafficQualityCounter['amarillo'] ?? 0); ?> | Rojo: <?php echo (int)($trafficQualityCounter['rojo'] ?? 0); ?> | Gris: <?php echo (int)($trafficQualityCounter['gris'] ?? 0); ?></div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="border rounded p-2 bg-light small">
              <div class="fw-semibold mb-1">Corporativo final</div>
              <div>Verde: <?php echo (int)($trafficCorporateCounter['verde'] ?? 0); ?> | Amarillo: <?php echo (int)($trafficCorporateCounter['amarillo'] ?? 0); ?> | Rojo: <?php echo (int)($trafficCorporateCounter['rojo'] ?? 0); ?> | Gris: <?php echo (int)($trafficCorporateCounter['gris'] ?? 0); ?></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
          <h2 class="h6 mb-0">Objetivos por indicador (configuracion directa)</h2>
          <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/indicadores') . '?' . $stepQuery . '&view=presupuesto_pdf'); ?>" target="_blank">Tabla sugeridas y presupuesto</a>
            <form method="post" class="m-0">
              <input type="hidden" name="action" value="apply_recommended_targets">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="mode" value="<?php echo $h((string)$selectedMode); ?>">
              <input type="hidden" name="codigo" value="<?php echo $h((string)$selectedCode); ?>">
              <input type="hidden" name="view" value="hoja">
              <input type="hidden" name="income_profile" id="apply_income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
              <button class="btn btn-outline-success btn-sm" type="submit">Aplicar sugeridas perfil activo</button>
            </form>
            <form method="post" class="m-0">
              <input type="hidden" name="action" value="apply_recommended_targets_all_profiles">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="mode" value="<?php echo $h((string)$selectedMode); ?>">
              <input type="hidden" name="codigo" value="<?php echo $h((string)$selectedCode); ?>">
              <input type="hidden" name="view" value="hoja">
              <button class="btn btn-outline-primary btn-sm" type="submit">Aplicar sugeridas NIIF + Gerencial</button>
            </form>
            <form method="post" class="m-0">
              <input type="hidden" name="action" value="apply_default_thresholds">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="mode" value="<?php echo $h((string)$selectedMode); ?>">
              <input type="hidden" name="codigo" value="<?php echo $h((string)$selectedCode); ?>">
              <input type="hidden" name="view" value="hoja">
              <button class="btn btn-outline-dark btn-sm" type="submit">Aplicar umbrales sugeridos</button>
            </form>
          </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
          <div class="card-body">
            <h2 class="h6 mb-2">Matriz practica de umbrales por indicador</h2>
            <p class="small text-muted mb-3">
              Define indicador por indicador: naturaleza, unidad, umbrales rojo/amarillo/verde/exceso, frecuencia y accion correctiva.
              Esta matriz se guarda en perfil <strong>Gerencial</strong> como politica <strong>universal por area</strong> (no depende del anio seleccionado).
            </p>
            <div class="table-responsive">
              <table class="table table-sm align-middle">
                <thead class="table-light">
                  <tr>
                    <th>Codigo</th>
                    <th>Formula</th>
                    <th>Fuente</th>
                    <th>Naturaleza</th>
                    <th>Unidad</th>
                    <th>Meta anual</th>
                    <th>Umbral (%) meta</th>
                    <th>Rangos (editable)</th>
                    <th>Color hoy</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($rows as $matrixRow): ?>
                    <?php
                    $mCode = strtoupper(trim((string)($matrixRow['codigo'] ?? '')));
                    if ($mCode === '') {
                      continue;
                    }
                    $mSaved = isset($thresholdMatrixByCode[$mCode]) && is_array($thresholdMatrixByCode[$mCode]) ? (array)$thresholdMatrixByCode[$mCode] : [];
                    $mFormula = trim((string)($matrixRow['formula'] ?? ''));
                    $mFuenteDefault = $inferSourceFromFormula($mFormula);
                    $mNaturaleza = trim((string)($mSaved['naturaleza'] ?? ''));
                    if ($mNaturaleza === '' && isset($defaultNatureByCode[$mCode])) {
                      $mNaturaleza = (string)$defaultNatureByCode[$mCode];
                    }
                    $mUnidad = trim((string)($mSaved['unidad'] ?? (string)($matrixRow['unidad'] ?? '')));
                    $mFuente = trim((string)($mSaved['fuente'] ?? $mFuenteDefault));
                    $mFrecuencia = trim((string)($mSaved['frecuencia'] ?? 'mensual'));
                    $mAccion = trim((string)($mSaved['accion_correctiva'] ?? ''));
                    $mRojo = $mSaved['umbral_rojo'] ?? null;
                    $mAmarillo = $mSaved['umbral_amarillo'] ?? null;
                    $mVerde = $mSaved['umbral_verde'] ?? null;
                    $mExceso = $mSaved['umbral_exceso'] ?? null;
                    $mMetaActual = isset($matrixRow['meta']) && $matrixRow['meta'] !== null && is_numeric((string)$matrixRow['meta'])
                      ? (float)$matrixRow['meta']
                      : (isset($matrixRow['meta_recomendada']) && $matrixRow['meta_recomendada'] !== null && is_numeric((string)$matrixRow['meta_recomendada'])
                        ? (float)$matrixRow['meta_recomendada']
                        : null);
                    $mUmbralMetaActual = isset($matrixRow['umbral_pct']) && $matrixRow['umbral_pct'] !== null && is_numeric((string)$matrixRow['umbral_pct'])
                      ? (float)$matrixRow['umbral_pct']
                      : null;
                    $mResult = isset($matrixRow['anual']) && is_numeric((string)$matrixRow['anual']) ? (float)$matrixRow['anual'] : null;
                    $mColor = $resolveRangeColor(
                      $mResult,
                      $mNaturaleza,
                      $mRojo !== null ? (float)$mRojo : null,
                      $mAmarillo !== null ? (float)$mAmarillo : null,
                      $mVerde !== null ? (float)$mVerde : null,
                      $mExceso !== null ? (float)$mExceso : null
                    );
                    $mConfigComplete = $mNaturaleza !== ''
                      && $mRojo !== null
                      && $mAmarillo !== null
                      && $mVerde !== null
                      && $mExceso !== null;
                    $mConfigBadgeClass = $mConfigComplete ? 'success' : 'secondary';
                    $mConfigBadgeLabel = $mConfigComplete ? 'Configurado' : 'Incompleto';
                    $mMetaConfigured = $mMetaActual !== null && is_finite((float)$mMetaActual);
                    $mMetaBadgeClass = $mMetaConfigured ? 'success' : 'secondary';
                    $mMetaBadgeLabel = $mMetaConfigured ? 'Meta guardada' : 'Meta pendiente';
                    if (!$mConfigComplete) {
                      $mColor = ['label' => 'Sin configurar', 'class' => 'secondary'];
                    }
                    $mColorCellClass = match ((string)($mColor['class'] ?? 'secondary')) {
                      'danger' => 'table-danger',
                      'warning' => 'table-warning',
                      'success' => 'table-success',
                      'info' => 'table-info',
                      default => 'table-secondary',
                    };
                    $mRojoN = $mRojo !== null ? (float)$mRojo : null;
                    $mAmarilloN = $mAmarillo !== null ? (float)$mAmarillo : null;
                    $mVerdeN = $mVerde !== null ? (float)$mVerde : null;
                    $mExcesoN = $mExceso !== null ? (float)$mExceso : null;
                    $rangeHelp = 'Define los cuatro cortes.';
                    if ($mNaturaleza === 'mayor_es_mejor') {
                      $rangeHelp = 'Rojo: < ' . ($mRojoN !== null ? number_format($mRojoN, 2, ',', '.') : 'N/A')
                        . ' | Amarillo: >= ' . ($mRojoN !== null ? number_format($mRojoN, 2, ',', '.') : 'N/A')
                        . ' y < ' . ($mAmarilloN !== null ? number_format($mAmarilloN, 2, ',', '.') : 'N/A')
                        . ' | Verde: >= ' . ($mAmarilloN !== null ? number_format($mAmarilloN, 2, ',', '.') : 'N/A')
                        . ' y < ' . ($mExcesoN !== null ? number_format($mExcesoN, 2, ',', '.') : 'N/A')
                        . ' | Exceso: >= ' . ($mExcesoN !== null ? number_format($mExcesoN, 2, ',', '.') : 'N/A');
                    } elseif ($mNaturaleza === 'menor_es_mejor') {
                      $rangeHelp = 'Exceso: < ' . ($mExcesoN !== null ? number_format($mExcesoN, 2, ',', '.') : 'N/A')
                        . ' | Verde: >= ' . ($mExcesoN !== null ? number_format($mExcesoN, 2, ',', '.') : 'N/A')
                        . ' y <= ' . ($mVerdeN !== null ? number_format($mVerdeN, 2, ',', '.') : 'N/A')
                        . ' | Amarillo: > ' . ($mVerdeN !== null ? number_format($mVerdeN, 2, ',', '.') : 'N/A')
                        . ' y <= ' . ($mAmarilloN !== null ? number_format($mAmarilloN, 2, ',', '.') : 'N/A')
                        . ' | Rojo: > ' . ($mAmarilloN !== null ? number_format($mAmarilloN, 2, ',', '.') : 'N/A');
                    } elseif ($mNaturaleza === 'rango_optimo') {
                      $rangeHelp = 'Rojo: < ' . ($mRojoN !== null ? number_format($mRojoN, 2, ',', '.') : 'N/A')
                        . ' | Amarillo: >= ' . ($mRojoN !== null ? number_format($mRojoN, 2, ',', '.') : 'N/A')
                        . ' y < ' . ($mAmarilloN !== null ? number_format($mAmarilloN, 2, ',', '.') : 'N/A')
                        . ' | Verde: >= ' . ($mAmarilloN !== null ? number_format($mAmarilloN, 2, ',', '.') : 'N/A')
                        . ' y <= ' . ($mVerdeN !== null ? number_format($mVerdeN, 2, ',', '.') : 'N/A')
                        . ' | Exceso: > ' . ($mExcesoN !== null ? number_format($mExcesoN, 2, ',', '.') : 'N/A');
                    }
                    ?>
                    <tr id="row-<?php echo $h($mCode); ?>">
                      <form method="post">
                        <input type="hidden" name="action" value="save_target_threshold_unified">
                        <input type="hidden" name="matrix_codigo" value="<?php echo $h($mCode); ?>">
                        <input type="hidden" name="matrix_target_observacion" value="<?php echo $h((string)($matrixRow['observacion'] ?? '')); ?>">
                        <input type="hidden" name="matrix_target_responsable" value="<?php echo $h((string)($matrixRow['plan_responsable'] ?? '')); ?>">
                        <input type="hidden" name="matrix_target_fecha_compromiso" value="<?php echo $h((string)($matrixRow['plan_fecha_compromiso'] ?? '')); ?>">
                        <input type="hidden" name="matrix_target_avance_pct" value="<?php echo $h((string)($matrixRow['plan_avance_pct'] ?? '0')); ?>">
                        <td><code><?php echo $h($mCode); ?></code></td>
                        <td class="small"><code><?php echo $h($mFormula !== '' ? $mFormula : 'Sin formula'); ?></code></td>
                        <td>
                          <select class="form-select form-select-sm" name="matrix_fuente">
                            <?php $srcOptions = ['ESF', 'EPYG', 'Ambos', 'Recaudos', 'Externo']; ?>
                            <?php foreach ($srcOptions as $srcOpt): ?>
                              <option value="<?php echo $h($srcOpt); ?>" <?php echo strtoupper($mFuente) === strtoupper($srcOpt) ? 'selected' : ''; ?>><?php echo $h($srcOpt); ?></option>
                            <?php endforeach; ?>
                          </select>
                        </td>
                        <td>
                          <select class="form-select form-select-sm" name="matrix_naturaleza">
                            <option value="" <?php echo $mNaturaleza === '' ? 'selected' : ''; ?>>Seleccionar</option>
                            <option value="mayor_es_mejor" <?php echo $mNaturaleza === 'mayor_es_mejor' ? 'selected' : ''; ?>>Mayor es mejor</option>
                            <option value="menor_es_mejor" <?php echo $mNaturaleza === 'menor_es_mejor' ? 'selected' : ''; ?>>Menor es mejor</option>
                            <option value="rango_optimo" <?php echo $mNaturaleza === 'rango_optimo' ? 'selected' : ''; ?>>Rango optimo</option>
                          </select>
                        </td>
                        <td><input class="form-control form-control-sm" name="matrix_unidad" value="<?php echo $h($mUnidad); ?>" placeholder="COP / % / dias / veces"></td>
                        <td>
                          <input
                            class="form-control form-control-sm"
                            type="text"
                            inputmode="decimal"
                            name="matrix_target_valor"
                            value="<?php echo $mMetaActual !== null ? $h(number_format((float)$mMetaActual, 4, '.', '')) : ''; ?>"
                            placeholder="Meta objetivo"
                          >
                        </td>
                        <td>
                          <input
                            class="form-control form-control-sm"
                            type="text"
                            inputmode="decimal"
                            name="matrix_target_umbral_pct"
                            value="<?php echo $mUmbralMetaActual !== null ? $h(number_format((float)$mUmbralMetaActual, 2, '.', '')) : ''; ?>"
                            placeholder="Tolerancia %"
                          >
                        </td>
                        <td style="min-width:300px;">
                          <div class="row g-1">
                            <div class="col-6">
                              <label class="small text-muted">Rojo</label>
                              <input
                                class="form-control form-control-sm"
                                type="text"
                                inputmode="decimal"
                                name="matrix_umbral_rojo"
                                placeholder="ej: <1,20 o 1,20"
                                value="<?php echo $mRojo !== null ? $h(number_format((float)$mRojo, 4, '.', '')) : ''; ?>"
                              >
                            </div>
                            <div class="col-6">
                              <label class="small text-muted">Amarillo</label>
                              <input
                                class="form-control form-control-sm"
                                type="text"
                                inputmode="decimal"
                                name="matrix_umbral_amarillo"
                                placeholder="ej: <=1,50 o 1,50"
                                value="<?php echo $mAmarillo !== null ? $h(number_format((float)$mAmarillo, 4, '.', '')) : ''; ?>"
                              >
                            </div>
                            <div class="col-6">
                              <label class="small text-muted">Verde</label>
                              <input
                                class="form-control form-control-sm"
                                type="text"
                                inputmode="decimal"
                                name="matrix_umbral_verde"
                                placeholder="ej: 2,50"
                                value="<?php echo $mVerde !== null ? $h(number_format((float)$mVerde, 4, '.', '')) : ''; ?>"
                              >
                            </div>
                            <div class="col-6">
                              <label class="small text-muted">Exceso</label>
                              <input
                                class="form-control form-control-sm"
                                type="text"
                                inputmode="decimal"
                                name="matrix_umbral_exceso"
                                placeholder="ej: >3,00 o 3,00"
                                value="<?php echo $mExceso !== null ? $h(number_format((float)$mExceso, 4, '.', '')) : ''; ?>"
                              >
                            </div>
                          </div>
                          <div class="small text-muted mt-1">
                            <details>
                              <summary>Ver criterio de lectura del rango</summary>
                              <?php echo $h($rangeHelp); ?>
                              Puedes escribir con simbolos (<, >, <=, >=) y coma decimal; el sistema interpreta el valor numerico.
                            </details>
                            <?php if ($mVerde !== null): ?>
                              <?php
                              $toGreen = null;
                              if ($mResult !== null) {
                                if ($mNaturaleza === 'menor_es_mejor') {
                                  $toGreen = (float)$mResult - (float)$mVerde;
                                } else {
                                  $toGreen = (float)$mVerde - (float)$mResult;
                                }
                              }
                              ?>
                              <br>Objetivo verde: <?php echo $h($formatByUnit($mVerde, $mUnidad)); ?>
                              <?php if ($toGreen !== null): ?>
                                | Brecha actual: <?php echo $h($formatByUnit(abs($toGreen), $mUnidad)); ?>
                              <?php endif; ?>
                            <?php endif; ?>
                          </div>
                        </td>
                        <td class="<?php echo $h($mColorCellClass); ?>" style="min-width:150px;">
                          <div class="d-flex flex-column gap-1">
                            <span class="badge text-bg-<?php echo $h((string)$mColor['class']); ?>">
                              <?php echo $h((string)$mColor['label']); ?>
                            </span>
                            <span class="badge text-bg-<?php echo $h($mConfigBadgeClass); ?>">
                              <?php echo $h($mConfigBadgeLabel); ?>
                            </span>
                            <span class="badge text-bg-<?php echo $h($mMetaBadgeClass); ?>">
                              <?php echo $h($mMetaBadgeLabel); ?>
                            </span>
                            <select class="form-select form-select-sm mt-1" name="matrix_frecuencia">
                              <option value="mensual" <?php echo $mFrecuencia === 'mensual' ? 'selected' : ''; ?>>Mensual</option>
                              <option value="trimestral" <?php echo $mFrecuencia === 'trimestral' ? 'selected' : ''; ?>>Trimestral</option>
                              <option value="anual" <?php echo $mFrecuencia === 'anual' ? 'selected' : ''; ?>>Anual</option>
                            </select>
                            <button class="btn btn-sm btn-outline-primary mt-1" type="submit">Guardar meta + umbral</button>
                          </div>
                        </td>
                      </form>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div class="small text-muted mt-2">
              Nota: la accion correctiva se gestiona en el bloque ejecutivo del indicador foco para evitar duplicidad.
            </div>
          </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
              <h2 class="h6 mb-0">Tabla ejecutiva por indicador (lectura accionable)</h2>
              <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#bloque-tabla-ejecutiva-indicadores" aria-expanded="true" aria-controls="bloque-tabla-ejecutiva-indicadores">
                Ver/Ocultar detalle
              </button>
            </div>
            <div class="small text-muted mb-3">
              Consolidado tecnico no repetitivo: fuente, calidad del dato, brecha, accion puntual e impacto esperado por indicador.
            </div>
            <div class="collapse show" id="bloque-tabla-ejecutiva-indicadores">
              <div class="table-responsive">
                <table class="table table-sm table-striped align-middle">
                  <thead class="table-light">
                    <tr>
                      <th>Indicador</th>
                      <th>Brecha meta</th>
                      <th>Palanca requerida</th>
                      <th>Accion puntual</th>
                      <th>Impacto esperado</th>
                      <th>Responsable / plazo</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($rows as $rowExec): ?>
                      <?php
                      $eCode = strtoupper(trim((string)($rowExec['codigo'] ?? '')));
                      if ($eCode === '') {
                        continue;
                      }
                      $eName = trim((string)($rowExec['nombre'] ?? $eCode));
                      $eUnit = strtolower(trim((string)($rowExec['unidad'] ?? '')));
                      $eFormula = trim((string)($rowExec['formula'] ?? ''));
                      $eResult = isset($rowExec['anual']) && $rowExec['anual'] !== null && is_numeric((string)$rowExec['anual']) ? (float)$rowExec['anual'] : null;
                      $eMetaCfg = isset($rowExec['meta']) && $rowExec['meta'] !== null && is_numeric((string)$rowExec['meta']) ? (float)$rowExec['meta'] : null;
                      $eMetaSug = isset($rowExec['meta_recomendada']) && $rowExec['meta_recomendada'] !== null && is_numeric((string)$rowExec['meta_recomendada']) ? (float)$rowExec['meta_recomendada'] : null;
                      $eMeta = $eMetaCfg ?? $eMetaSug;
                      $eGap = ($eResult !== null && $eMeta !== null) ? ($eResult - $eMeta) : null;

                      $eAdvisory = isset($targetAdvisoryByCode[$eCode]) && is_array($targetAdvisoryByCode[$eCode]) ? (array)$targetAdvisoryByCode[$eCode] : [];
                      $eAcademy = isset($academyByCode[$eCode]) && is_array($academyByCode[$eCode]) ? (array)$academyByCode[$eCode] : [];
                      $eVariables = isset($eAcademy['variables']) && is_array($eAcademy['variables']) ? (array)$eAcademy['variables'] : [];
                      $eMissingVars = isset($eAcademy['missing_variables_count']) && is_numeric((string)$eAcademy['missing_variables_count']) ? (int)$eAcademy['missing_variables_count'] : 0;
                      $eQuality = isset($eAdvisory['quality_label']) ? (string)$eAdvisory['quality_label'] : 'Sin base';
                      $eTrend = isset($eAdvisory['configured_result_trend_label']) ? (string)$eAdvisory['configured_result_trend_label'] : 'Sin base';

                      $eSaved = isset($thresholdMatrixByCode[$eCode]) && is_array($thresholdMatrixByCode[$eCode]) ? (array)$thresholdMatrixByCode[$eCode] : [];
                      $eSource = trim((string)($eSaved['fuente'] ?? ''));
                      if ($eSource === '') {
                        $eSource = $inferSourceFromFormula($eFormula);
                      }

                      $eDriverText = 'Revisar variables base de la formula.';
                      foreach ($eVariables as $eVar) {
                        $eVarCode = trim((string)($eVar['codigo'] ?? ''));
                        $eVarVal = $eVar['valor'] ?? null;
                        if ($eVarCode !== '' && !is_numeric($eVarCode)) {
                          $eDriverText = $eVarCode . ' (' . $formatByUnit($eVarVal, '') . ')';
                          break;
                        }
                      }

                      $eRisk = trim((string)($eAcademy['por_que'] ?? ''));
                      if ($eRisk === '') {
                        $eRisk = 'Validar consistencia de fuente y periodicidad.';
                      }

                      $eAction = trim((string)($eAdvisory['active_suggested_alternativas'] ?? ''));
                      if ($eAction === '') {
                        $eAction = trim((string)($eAdvisory['configured_obs'] ?? ''));
                      }
                      if ($eAction === '') {
                        $eAction = 'Definir accion correctiva puntual por responsable del indicador.';
                      }

                      $eImpact = trim((string)($eAdvisory['active_suggested_alternativas_justificacion'] ?? ''));
                      if ($eImpact === '') {
                        $eImpact = trim((string)($eAdvisory['active_suggested_justificacion'] ?? ''));
                      }
                      if ($eImpact === '') {
                        $eImpact = 'Mejora esperada: cierre de brecha contra meta y mayor estabilidad del semaforo.';
                      }

                      $eOwner = trim((string)($rowExec['plan_responsable'] ?? ''));
                      if ($eOwner === '') {
                        $eOwner = 'Pendiente definir';
                      }
                      $eHorizonDays = isset($rowExec['meta_recomendada_horizonte_dias']) && is_numeric((string)$rowExec['meta_recomendada_horizonte_dias'])
                        ? (int)$rowExec['meta_recomendada_horizonte_dias']
                        : null;

                      $ePalanca = 'N/A';
                      if (in_array($eCode, ['APALANCAMIENTO'], true)) {
                        $vByCode = [];
                        foreach ($eVariables as $eVar) {
                          if (!is_array($eVar)) {
                            continue;
                          }
                          $vCode = strtoupper(trim((string)($eVar['codigo'] ?? '')));
                          $vVal = $eVar['valor'] ?? null;
                          if ($vCode !== '' && $vVal !== null && is_numeric((string)$vVal)) {
                            $vByCode[$vCode] = (float)$vVal;
                          }
                        }
                        $pasivo = $vByCode['PASIVO_TOTAL'] ?? ($vByCode['C_PASIVOS_TOTALES'] ?? null);
                        $patrimonio = $vByCode['PATRIMONIO'] ?? ($vByCode['C_PATRIMONIO_TOTAL'] ?? null);
                        if ($pasivo !== null && $patrimonio !== null && $eMeta !== null && abs($eMeta) > 0.000001) {
                          $patrimonioObjetivo = $pasivo / $eMeta;
                          $deltaPatrimonio = $patrimonioObjetivo - $patrimonio;
                          $pasivoObjetivo = $patrimonio * $eMeta;
                          $deltaPasivo = $pasivo - $pasivoObjetivo;
                          if ($eResult !== null && $eResult > $eMeta) {
                            $ePalanca = 'Subir patrimonio en ' . $formatByUnit($deltaPatrimonio > 0 ? $deltaPatrimonio : 0.0, 'cop')
                              . ' (objetivo: ' . $formatByUnit($patrimonioObjetivo, 'cop') . ')'
                              . ' o bajar pasivo en ' . $formatByUnit($deltaPasivo > 0 ? $deltaPasivo : 0.0, 'cop')
                              . ' (objetivo: ' . $formatByUnit($pasivoObjetivo, 'cop') . ').';
                          } elseif ($eResult !== null && $eResult < $eMeta) {
                            $ePalanca = 'Relacion por debajo de meta. Mantener disciplina de deuda y patrimonio.';
                          } else {
                            $ePalanca = 'En meta. Sostener estructura de pasivo/patrimonio.';
                          }
                        } else {
                          $ePalanca = 'Faltan variables base o meta para calcular palanca.';
                        }
                      }
                      ?>
                      <tr>
                        <td>
                          <strong><?php echo $h($eCode); ?></strong>
                          <div class="text-muted"><?php echo $h($eName); ?></div>
                        </td>
                        <td>
                          <strong><?php echo $h($eCode); ?></strong>
                          <div class="text-muted"><?php echo $h($eName); ?></div>
                          <div class="small text-muted">
                            Fuente: <?php echo $h($eSource); ?> |
                            Calidad: <?php echo $h($eQuality); ?> |
                            Tendencia: <?php echo $h($eTrend); ?>
                          </div>
                        </td>
                        <td>
                          <strong><?php echo $h($eGap !== null ? $formatByUnit($eGap, $eUnit) : 'N/A'); ?></strong>
                          <div class="small text-muted">Res: <?php echo $h($formatByUnit($eResult, $eUnit)); ?> | Meta: <?php echo $h($formatByUnit($eMeta, $eUnit)); ?></div>
                        </td>
                        <td class="small"><?php echo $h($ePalanca); ?></td>
                        <td class="small"><?php echo $h($eAction); ?></td>
                        <td class="small"><?php echo $h($eImpact); ?></td>
                        <td>
                          <?php echo $h($eOwner); ?>
                          <div class="small text-muted"><?php echo $h($formatHorizon($eHorizonDays)); ?></div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if ($rows === []): ?>
                      <tr><td colspan="6" class="text-muted">Sin indicadores para construir tabla ejecutiva.</td></tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-3">
          <div class="col-lg-7">
            <form method="post" class="row g-3" id="target-form">
              <input type="hidden" name="action" value="save_target">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="mode" value="<?php echo $h((string)$selectedMode); ?>">
              <input type="hidden" name="codigo" value="<?php echo $h((string)$selectedCode); ?>">
              <input type="hidden" name="view" value="hoja">
              <div class="col-md-5">
                <label class="form-label">Indicador</label>
                <select class="form-select" name="target_codigo" id="target_codigo" required>
                  <?php foreach ($rows as $row): ?>
                    <?php $code = (string)($row['codigo'] ?? ''); ?>
                    <option value="<?php echo $h($code); ?>" <?php echo $code === (string)$selectedCode ? 'selected' : ''; ?>>
                      <?php echo $h($code . ' - ' . (string)($row['nombre'] ?? '')); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-2">
                <label class="form-label">Meta anual</label>
                <input
                  class="form-control"
                  type="text"
                  id="target_valor"
                  name="target_valor"
                  placeholder="Ej: 8.50"
                  value="<?php echo $defaultTargetValue !== null ? $h(number_format($defaultTargetValue, 2, '.', '')) : ''; ?>"
                  required
                >
              </div>
              <div class="col-md-2">
                <label class="form-label">Umbral (%)</label>
                <input
                  class="form-control"
                  type="number"
                  id="target_umbral_pct"
                  name="target_umbral_pct"
                  min="0"
                  max="100"
                  step="0.01"
                  placeholder="Ej: 5.00"
                  value="<?php echo $defaultTargetThresholdPct !== null ? $h(number_format($defaultTargetThresholdPct, 2, '.', '')) : ''; ?>"
                >
              </div>
              <div class="col-md-3">
                <label class="form-label">Perfil meta</label>
                <select class="form-select" id="target_income_profile" name="income_profile" <?php echo $profileLocked ? 'disabled' : ''; ?>>
                  <option value="niif" <?php echo $selectedIncomeProfile === 'niif' ? 'selected' : ''; ?>>NIIF</option>
                  <option value="gerencial" <?php echo $selectedIncomeProfile === 'gerencial' ? 'selected' : ''; ?>>Gerencial</option>
                </select>
                <?php if ($profileLocked): ?>
                  <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
  <?php endif; ?>
</div>
<?php if (!empty($lastSavedMatrixCode ?? '')): ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var el = document.getElementById('row-<?php echo $h((string)$lastSavedMatrixCode); ?>');
    if (el) {
      el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });
</script>
<?php endif; ?>
              <div class="col-md-2">
                <label class="form-label">Fuente</label>
                <input class="form-control" id="target_source" type="text" value="<?php echo $h($selectedTargetValue !== null ? $selectedTargetSourceLabel : ($selectedRecommendedTargetValue !== null ? 'Meta sugerida perfil ' . ($selectedIncomeProfile === 'gerencial' ? 'Gerencial' : 'NIIF') : 'Nueva meta')); ?>" readonly>
              </div>
              <div class="col-12">
                <div class="small text-muted" id="target_profile_hint">
                  Perfil activo: <strong><?php echo $h($selectedIncomeProfile === 'gerencial' ? 'Gerencial' : 'NIIF'); ?></strong>.
                  Esta meta se guarda por Area + Anio + Modo + Perfil y aplica como directriz corporativa.
                </div>
                <div class="small text-muted mt-1" id="target_reference_hint">
                  Documento gerencial interno: la meta debe quedar sustentada con justificacion tecnica y criterio de seleccion de alternativas.
                </div>
              </div>
              <div class="col-12">
                <div class="row g-2">
                  <div class="col-md-6">
                    <label class="form-label">Justificacion sugerida (perfil activo)</label>
                    <textarea class="form-control" id="target_suggested_justificacion" rows="3" readonly><?php echo $h($selectedRecommendedTargetJustification !== '' ? $selectedRecommendedTargetJustification : 'Sin justificacion sugerida para este indicador/perfil.'); ?></textarea>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label">Alternativas de solucion (perfil activo)</label>
                    <textarea class="form-control" id="target_suggested_alternativas" rows="3" readonly><?php echo $h($selectedRecommendedTargetAlternatives !== '' ? $selectedRecommendedTargetAlternatives : 'Sin alternativas sugeridas para este indicador/perfil.'); ?></textarea>
                  </div>
                </div>
                <div class="row g-2 mt-1">
                  <div class="col-md-6">
                    <label class="form-label">Prioridad sugerida</label>
                    <input class="form-control" id="target_suggested_prioridad" type="text" value="<?php echo $h($selectedRecommendedTargetPriority !== '' ? $selectedRecommendedTargetPriority : 'Sin prioridad sugerida'); ?>" readonly>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label">Horizonte recomendado</label>
                    <input class="form-control" id="target_suggested_horizonte" type="text" value="<?php echo $h($formatHorizon($selectedRecommendedTargetHorizonDays)); ?>" readonly>
                  </div>
                </div>
                <div class="mt-2">
                  <label class="form-label">Criterio de decision de alternativas (por que / cuando / riesgo)</label>
                  <textarea class="form-control" id="target_suggested_alternativas_rationale" rows="3" readonly><?php echo $h($selectedRecommendedTargetAlternativesRationale !== '' ? $selectedRecommendedTargetAlternativesRationale : 'Sin criterio de decision sugerido para este indicador/perfil.'); ?></textarea>
                </div>
              </div>
              <div class="col-12">
                <div class="border rounded p-2 bg-light">
                  <div class="fw-semibold small mb-2">Matriz de ejecucion del indicador foco (seguimiento)</div>
                  <div class="row g-2">
                    <div class="col-md-5">
                      <label class="form-label">Responsable</label>
                      <input class="form-control" type="text" id="target_responsable" name="target_responsable" maxlength="120" value="<?php echo $h($defaultPlanOwner); ?>" placeholder="Ej: Director financiero">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">Fecha compromiso</label>
                      <input class="form-control" type="date" id="target_fecha_compromiso" name="target_fecha_compromiso" value="<?php echo $h($defaultPlanDueDate); ?>">
                    </div>
                    <div class="col-md-3">
                      <label class="form-label">Avance %</label>
                      <input class="form-control" type="number" id="target_avance_pct" name="target_avance_pct" min="0" max="100" step="0.01" value="<?php echo $h($defaultPlanProgressPct); ?>">
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-12">
                <label class="form-label">Observacion de politica</label>
                <textarea class="form-control" id="target_observacion" name="target_observacion" rows="2" placeholder="Criterio interno, responsable o vigencia"><?php echo $h($defaultTargetNotes); ?></textarea>
              </div>
              <div class="col-12">
                <div class="alert alert-warning py-2 small d-none" id="target_guardrail">
                  <div id="target_guardrail_text"></div>
                  <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="target_guardrail_confirm">
                    <label class="form-check-label" for="target_guardrail_confirm">
                      Confirmo que esta meta fue revisada contra criterios Gerencial y NIIF, y tiene sustento tecnico.
                    </label>
                  </div>
                </div>
              </div>
              <div class="col-12 d-flex justify-content-end">
                <button class="btn btn-primary" type="submit">Guardar meta</button>
              </div>
            </form>
          </div>

          <div class="col-lg-5">
            <div class="border rounded p-3 h-100 bg-light">
              <div class="fw-semibold mb-2">Lectura rapida del indicador foco</div>
              <div class="small text-muted mb-2">Indicador: <strong id="quick_indicator_code"><?php echo $h((string)$selectedCode); ?></strong></div>
              <div class="small mb-1">Resultado anual: <strong id="quick_resultado"><?php echo $h($formatByUnit($selectedAnnualValue, $selectedUnit)); ?></strong></div>
              <div class="small mb-1">Meta actual: <strong id="quick_meta_actual"><?php echo $h($selectedTargetValue !== null ? $formatByUnit($selectedTargetValue, $selectedUnit) : 'Sin meta'); ?></strong></div>
              <div class="small mb-1">Umbral actual: <strong id="quick_umbral"><?php echo $h($selectedTargetThresholdPct !== null ? number_format($selectedTargetThresholdPct, 2, ',', '.') . '%' : 'Default'); ?></strong></div>
              <div class="small mb-1">Meta sugerida: <strong id="quick_meta_sugerida"><?php echo $h($selectedRecommendedTargetValue !== null ? $formatByUnit($selectedRecommendedTargetValue, $selectedUnit) : 'N/A'); ?></strong></div>
              <div class="small mb-1">Prioridad sugerida: <strong id="quick_prioridad"><?php echo $h($selectedRecommendedTargetPriority !== '' ? $selectedRecommendedTargetPriority : 'Sin prioridad sugerida'); ?></strong></div>
              <div class="small mb-1">Horizonte recomendado: <strong id="quick_horizonte"><?php echo $h($formatHorizon($selectedRecommendedTargetHorizonDays)); ?></strong></div>
              <div class="small mb-1">Responsable plan: <strong id="quick_plan_owner"><?php echo $h($selectedPlanOwner !== '' ? $selectedPlanOwner : 'Pendiente definir'); ?></strong></div>
              <div class="small mb-1">Fecha compromiso: <strong id="quick_plan_due"><?php echo $h($selectedPlanDueDate !== '' ? $selectedPlanDueDate : 'Sin fecha'); ?></strong></div>
              <div class="small mb-1">Avance plan: <strong id="quick_plan_progress"><?php echo $h(number_format(max(0.0, min(100.0, $selectedPlanProgressPct)), 2, ',', '.') . '%'); ?></strong></div>
              <div class="small mb-2">Estado seguimiento:
                <span class="badge text-bg-<?php echo $h((string)$selectedPlanState['level']); ?>" id="quick_plan_state"><?php echo $h((string)$selectedPlanState['label']); ?></span>
                <span class="text-muted" id="quick_plan_updated">(act. <?php echo $h($selectedPlanUpdatedAt); ?>)</span>
              </div>
              <div class="small mb-2">
                Disciplina corte 1-<?php echo (int)$monthlyLoadCutoffDay; ?>:
                <span class="badge text-bg-<?php echo $h((string)$selectedMonthlyDiscipline['level']); ?>" id="quick_monthly_state"><?php echo $h((string)$selectedMonthlyDiscipline['label']); ?></span>
                <span class="text-muted" id="quick_monthly_policy">Actualizacion mensual de la matriz (primeros <?php echo (int)$monthlyLoadCutoffDay; ?> dias).</span>
              </div>
              <details class="small mb-2">
                <summary class="fw-semibold">Ver soporte sugerido (resumen no repetitivo)</summary>
                <div class="mt-2">
                  <div class="small mb-1">Justificacion sugerida:</div>
                  <div class="small text-muted mb-2" id="quick_justificacion"><?php echo $h($selectedRecommendedTargetJustification !== '' ? $selectedRecommendedTargetJustification : 'Sin justificacion sugerida para este indicador/perfil.'); ?></div>
                  <div class="small mb-1">Alternativas de solucion:</div>
                  <div class="small text-muted mb-2" id="quick_alternativas"><?php echo $h($selectedRecommendedTargetAlternatives !== '' ? $selectedRecommendedTargetAlternatives : 'Sin alternativas sugeridas para este indicador/perfil.'); ?></div>
                  <div class="small mb-1">Criterio de alternativas:</div>
                  <div class="small text-muted mb-2" id="quick_alternativas_rationale"><?php echo $h($selectedRecommendedTargetAlternativesRationale !== '' ? $selectedRecommendedTargetAlternativesRationale : 'Sin criterio de decision sugerido para este indicador/perfil.'); ?></div>
                </div>
              </details>
              <div class="small mb-1">Brecha resultado-meta: <strong id="quick_brecha"><?php echo $h($selectedTargetGap !== null ? $formatByUnit($selectedTargetGap, $selectedUnit) : 'N/A'); ?></strong></div>
              <div class="small mb-2">% cumplimiento meta: <strong id="quick_cumplimiento"><?php echo $h($selectedTargetCompliance !== null ? number_format((float)$selectedTargetCompliance, 2, ',', '.') . '%' : 'N/A'); ?></strong></div>
              <div class="small mb-1">Fuente meta: <strong id="quick_fuente"><?php echo $h($selectedTargetValue !== null ? $selectedTargetSourceLabel : ($selectedRecommendedTargetValue !== null ? 'Meta sugerida perfil ' . ($selectedIncomeProfile === 'gerencial' ? 'Gerencial' : 'NIIF') : 'Sin meta')); ?></strong></div>
              <div class="small mb-1">Modificada por: <strong id="quick_modificada_por"><?php echo $h($selectedTargetModifiedBy !== '' ? $selectedTargetModifiedBy : 'N/A'); ?></strong></div>
              <div class="small mb-1">Fecha modificacion: <strong id="quick_fecha_mod"><?php echo $h($selectedTargetUpdatedAt); ?></strong></div>
              <div class="small mb-1">Evolucion resultado: <strong id="quick_tendencia"><?php echo $h($selectedTargetResultTrendLabel); ?></strong></div>
              <div class="small mb-2">Resultado de referencia: <strong id="quick_resultado_ref"><?php echo $h($selectedTargetSnapshot !== null ? $formatByUnit($selectedTargetSnapshot, $selectedUnit) : 'N/A'); ?></strong></div>
              <?php if ($selectedComponentTargets !== []): ?>
                <hr class="my-2">
                <div class="small fw-semibold mb-1">Cifras objetivo con componentes</div>
                <div class="small mb-1">Pasivo actual: <strong><?php echo $h($formatByUnit($selectedComponentTargets['pasivo_actual'] ?? null, 'cop')); ?></strong></div>
                <div class="small mb-1">Patrimonio actual: <strong><?php echo $h($formatByUnit($selectedComponentTargets['patrimonio_actual'] ?? null, 'cop')); ?></strong></div>
                <div class="small mb-1">Patrimonio objetivo (si pasivo no cambia): <strong><?php echo $h($formatByUnit($selectedComponentTargets['patrimonio_objetivo'] ?? null, 'cop')); ?></strong></div>
                <div class="small mb-1">Delta patrimonio requerido: <strong><?php echo $h($formatByUnit($selectedComponentTargets['delta_patrimonio'] ?? null, 'cop')); ?></strong></div>
                <div class="small mb-1">Pasivo objetivo (si patrimonio no cambia): <strong><?php echo $h($formatByUnit($selectedComponentTargets['pasivo_objetivo'] ?? null, 'cop')); ?></strong></div>
                <div class="small mb-2">Delta pasivo requerido: <strong><?php echo $h($formatByUnit($selectedComponentTargets['delta_pasivo'] ?? null, 'cop')); ?></strong></div>
              <?php endif; ?>
              <?php
              $selectedPerformance = isset($selectedTrafficRow['performance']) && is_array($selectedTrafficRow['performance']) ? (array)$selectedTrafficRow['performance'] : ['label' => 'Gris', 'level' => 'gris'];
              $selectedQuality = isset($selectedTrafficRow['quality']) && is_array($selectedTrafficRow['quality']) ? (array)$selectedTrafficRow['quality'] : ['label' => 'Gris', 'level' => 'gris'];
              $selectedCorporate = isset($selectedTrafficRow['corporate']) && is_array($selectedTrafficRow['corporate']) ? (array)$selectedTrafficRow['corporate'] : ['label' => 'Gris', 'level' => 'gris'];
              ?>
              <div class="small mb-2">
                Desempeno: <span class="badge text-bg-<?php echo $h($trafficBadgeClass((string)($selectedPerformance['level'] ?? 'gris'))); ?>" id="quick_badge_desempeno"><?php echo $h((string)($selectedPerformance['label'] ?? 'Gris')); ?></span>
                Calidad: <span class="badge text-bg-<?php echo $h($trafficBadgeClass((string)($selectedQuality['level'] ?? 'gris'))); ?>" id="quick_badge_calidad"><?php echo $h((string)($selectedQuality['label'] ?? 'Gris')); ?></span>
                Corporativo: <span class="badge text-bg-<?php echo $h($trafficBadgeClass((string)($selectedCorporate['level'] ?? 'gris'))); ?>" id="quick_badge_corporativo"><?php echo $h((string)($selectedCorporate['label'] ?? 'Gris')); ?></span>
              </div>
              <div class="small text-muted">La meta se guarda por Area + Anio + Modo + Perfil.</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
          <h2 class="h6 mb-0">Matriz de ejecucion corporativa por indicador</h2>
          <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#bloque-ejecucion-corporativa" aria-expanded="false" aria-controls="bloque-ejecucion-corporativa">
            Ver/Ocultar detalle
          </button>
        </div>
        <div class="small text-muted mb-2">
          Seguimiento directivo: responsable, fecha compromiso, avance y estado del plan por indicador.
          Regla operativa: actualizar esta matriz dentro de los primeros <strong><?php echo (int)$monthlyLoadCutoffDay; ?> dias</strong> de cada mes para actuar de inmediato.
          Esta matriz se guarda por <strong>Area + Anio + Modo + Perfil</strong>.
        </div>
        <div class="row g-2 mb-2">
          <div class="col-md-2"><div class="border rounded p-2 bg-light small"><strong>Sin plan</strong><div><?php echo (int)$executionStateCounter['sin_plan']; ?></div></div></div>
          <div class="col-md-2"><div class="border rounded p-2 bg-light small"><strong>Iniciado</strong><div><?php echo (int)$executionStateCounter['iniciado']; ?></div></div></div>
          <div class="col-md-2"><div class="border rounded p-2 bg-light small"><strong>En curso</strong><div><?php echo (int)$executionStateCounter['en_curso']; ?></div></div></div>
          <div class="col-md-2"><div class="border rounded p-2 bg-light small"><strong>Atrasado</strong><div><?php echo (int)$executionStateCounter['atrasado']; ?></div></div></div>
          <div class="col-md-2"><div class="border rounded p-2 bg-light small"><strong>Cumplido</strong><div><?php echo (int)$executionStateCounter['cumplido']; ?></div></div></div>
          <div class="col-md-2"><div class="border rounded p-2 bg-light small"><strong>Total</strong><div><?php echo count($executionMatrixRows); ?></div></div></div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-md-3"><div class="border rounded p-2 bg-light small"><strong>Disciplina 1-<?php echo (int)$monthlyLoadCutoffDay; ?>: Al dia</strong><div><?php echo (int)$executionMonthlyCounter['al_dia']; ?></div></div></div>
          <div class="col-md-3"><div class="border rounded p-2 bg-light small"><strong>Disciplina 1-<?php echo (int)$monthlyLoadCutoffDay; ?>: Fuera ventana</strong><div><?php echo (int)$executionMonthlyCounter['fuera_ventana']; ?></div></div></div>
          <div class="col-md-3"><div class="border rounded p-2 bg-light small"><strong>Disciplina 1-<?php echo (int)$monthlyLoadCutoffDay; ?>: Pendiente mes</strong><div><?php echo (int)$executionMonthlyCounter['pendiente_mes']; ?></div></div></div>
          <div class="col-md-3"><div class="border rounded p-2 bg-light small"><strong>Politica mensual</strong><div>Actualizar y cerrar acciones del corte dentro de ventana.</div></div></div>
        </div>
        <?php if (($executionMonthlyCounter['fuera_ventana'] ?? 0) > 0 || ($executionMonthlyCounter['pendiente_mes'] ?? 0) > 0): ?>
          <div class="alert alert-warning py-2 small mb-2">
            Accion inmediata: <?php echo (int)($executionMonthlyCounter['fuera_ventana'] ?? 0); ?> indicador(es) estan fuera de ventana y
            <?php echo (int)($executionMonthlyCounter['pendiente_mes'] ?? 0); ?> siguen pendientes del mes.
          </div>
        <?php else: ?>
          <div class="alert alert-success py-2 small mb-2">
            Disciplina mensual en control: todos los indicadores estan actualizados dentro de la ventana 1-<?php echo (int)$monthlyLoadCutoffDay; ?>.
          </div>
        <?php endif; ?>
        <div class="collapse" id="bloque-ejecucion-corporativa">
          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle mb-0">
              <thead>
                <tr>
                  <th>Indicador</th>
                  <th>Categoria</th>
                  <th>Responsable</th>
                  <th>Fecha compromiso</th>
                  <th>Avance %</th>
                  <th>Estado plan</th>
                  <th>Disciplina 1-<?php echo (int)$monthlyLoadCutoffDay; ?></th>
                  <th>Ult. act. plan</th>
                  <th>Prioridad sugerida</th>
                  <th>Horizonte sugerido</th>
                  <th>Resultado</th>
                  <th>Meta</th>
                  <th>Semaforo corporativo</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($executionMatrixRows as $matrixRow): ?>
                  <?php
                  $planState = isset($matrixRow['estado_plan']) && is_array($matrixRow['estado_plan']) ? (array)$matrixRow['estado_plan'] : ['label' => 'Sin plan', 'level' => 'secondary'];
                  $planBadgeClass = 'text-bg-' . trim((string)($planState['level'] ?? 'secondary'));
                  $monthlyState = isset($matrixRow['disciplina_corte']) && is_array($matrixRow['disciplina_corte']) ? (array)$matrixRow['disciplina_corte'] : ['label' => 'Pendiente mes', 'level' => 'secondary'];
                  $monthlyBadgeClass = 'text-bg-' . trim((string)($monthlyState['level'] ?? 'secondary'));
                  $corporateBadgeClass = 'text-bg-' . $trafficBadgeClass((string)($matrixRow['corporativo_level'] ?? 'gris'));
                  ?>
                  <tr>
                    <td><strong><?php echo $h((string)($matrixRow['codigo'] ?? '')); ?></strong><div class="text-muted"><?php echo $h((string)($matrixRow['nombre'] ?? '')); ?></div></td>
                    <td><?php echo $h((string)($matrixRow['categoria'] ?? 'General')); ?></td>
                    <td><?php echo $h((string)($matrixRow['responsable'] ?? 'Pendiente definir')); ?></td>
                    <td><?php echo $h(trim((string)($matrixRow['fecha_compromiso'] ?? '')) !== '' ? (string)$matrixRow['fecha_compromiso'] : 'Sin fecha'); ?></td>
                    <td><?php echo $h(number_format((float)($matrixRow['avance_pct'] ?? 0.0), 2, ',', '.') . '%'); ?></td>
                    <td><span class="badge <?php echo $h($planBadgeClass); ?>"><?php echo $h((string)($planState['label'] ?? 'Sin plan')); ?></span></td>
                    <td><span class="badge <?php echo $h($monthlyBadgeClass); ?>"><?php echo $h((string)($monthlyState['label'] ?? 'Pendiente mes')); ?></span></td>
                    <td><?php echo $h($formatDateTime((string)($matrixRow['plan_updated_at'] ?? ''))); ?></td>
                    <td><?php echo $h((string)($matrixRow['prioridad'] ?? 'Sin prioridad sugerida')); ?></td>
                    <td><?php echo $h($formatHorizon($matrixRow['horizonte_dias'] ?? null)); ?></td>
                    <td><?php echo $h($formatByUnit($matrixRow['resultado'] ?? null, (string)($matrixRow['unidad'] ?? ''))); ?></td>
                    <td><?php echo $h($formatByUnit($matrixRow['meta'] ?? null, (string)($matrixRow['unidad'] ?? ''))); ?></td>
                    <td><span class="badge <?php echo $h($corporateBadgeClass); ?>"><?php echo $h((string)($matrixRow['corporativo_label'] ?? 'Gris')); ?></span></td>
                  </tr>
                <?php endforeach; ?>
                <?php if ($executionMatrixRows === []): ?>
                  <tr><td colspan="13" class="text-muted">No hay indicadores para construir la matriz de ejecucion con estos filtros.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-1">Categorias activas del corte</h2>
        <div class="small text-muted mb-2">
          Este bloque muestra la <strong>composicion</strong> de indicadores por categoria.
          Las tarjetas superiores muestran la <strong>cobertura</strong> global del corte.
        </div>
        <div class="row g-2">
          <?php foreach ($categorySummary as $category => $count): ?>
            <?php
            $share = $categoryTotalIndicators > 0
              ? (($count / $categoryTotalIndicators) * 100.0)
              : 0.0;
            ?>
            <div class="col-md-3">
              <div class="border rounded p-2 bg-light small">
                <strong><?php echo $h((string)$category); ?></strong>
                <div class="text-muted"><?php echo (int)$count; ?> indicadores (<?php echo $h(number_format($share, 1, ',', '.')); ?>%)</div>
              </div>
            </div>
          <?php endforeach; ?>
          <?php if ($categorySummary === []): ?>
            <div class="col-12"><div class="text-muted small">No hay categorias para los filtros actuales.</div></div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
          <h2 class="h6 mb-0">Ficha academica por indicador (contexto del analista)</h2>
          <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#bloque-ficha-academica" aria-expanded="false" aria-controls="bloque-ficha-academica">
            Ver/Ocultar detalle
          </button>
        </div>
        <div class="small text-muted mb-2">
          Cada indicador incluye: que mide, como se calcula, que valores revisar, como interpretarlo y semaforo contra meta.
        </div>
        <div class="small text-muted mb-3">
          La explicacion oficial del Semaforo v2 esta unificada en
          <a href="#semaforo-v2">Semaforo corporativo v2 (doble validacion)</a>.
        </div>
        <div class="collapse" id="bloque-ficha-academica">
        <div class="accordion" id="accordionAcademiaIndicadores">
          <?php $academyGroupIndex = 0; ?>
          <?php foreach ($academyGroups as $academyCategory => $academyRows): ?>
            <?php
            $academyGroupIndex++;
            $academyHeadingId = 'academyHeading' . $academyGroupIndex;
            $academyCollapseId = 'academyCollapse' . $academyGroupIndex;
            ?>
            <div class="accordion-item mb-2">
              <h2 class="accordion-header" id="<?php echo $h($academyHeadingId); ?>">
                <button class="accordion-button <?php echo $academyGroupIndex === 1 ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo $h($academyCollapseId); ?>" aria-expanded="<?php echo $academyGroupIndex === 1 ? 'true' : 'false'; ?>" aria-controls="<?php echo $h($academyCollapseId); ?>">
                  <strong><?php echo $h($academyCategory); ?></strong>&nbsp;<span class="text-muted">(<?php echo count($academyRows); ?> indicadores)</span>
                </button>
              </h2>
              <div id="<?php echo $h($academyCollapseId); ?>" class="accordion-collapse collapse <?php echo $academyGroupIndex === 1 ? 'show' : ''; ?>" aria-labelledby="<?php echo $h($academyHeadingId); ?>" data-bs-parent="#accordionAcademiaIndicadores">
                <div class="accordion-body">
                  <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle mb-0">
                      <thead>
                        <tr>
                          <th style="min-width: 210px;">Indicador</th>
                          <th style="min-width: 220px;">Que mide</th>
                          <th style="min-width: 320px;">Como se mide</th>
                          <th style="min-width: 260px;">Que valores tomar</th>
                          <th style="min-width: 180px;">Resultado y meta</th>
                          <th style="min-width: 280px;">Semaforo v2 (estado + razon)</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($academyRows as $academyRow): ?>
                          <?php
                          $indicatorCode = (string)($academyRow['codigo'] ?? '');
                          $indicatorName = (string)($academyRow['nombre'] ?? $indicatorCode);
                          $indicatorFormula = (string)($academyRow['formula'] ?? '');
                          $indicatorUnit = (string)($academyRow['unidad'] ?? '');
                          $indicatorResult = $academyRow['resultado'] ?? null;
                          $indicatorTarget = $academyRow['meta'] ?? null;
                          $indicatorTargetSource = (string)($academyRow['meta_source'] ?? 'Sin meta');
                          $indicatorDirection = (string)($academyRow['direction'] ?? 'higher_is_better');
                          $indicatorTolerance = isset($academyRow['tolerance_pct']) && is_numeric($academyRow['tolerance_pct']) ? (float)$academyRow['tolerance_pct'] : 10.0;
                          $indicatorWarning = isset($academyRow['warning_threshold']) && is_numeric($academyRow['warning_threshold']) ? (float)$academyRow['warning_threshold'] : null;
                          $indicatorTheory = (string)($academyRow['teoria'] ?? '');
                          $indicatorWhy = (string)($academyRow['por_que'] ?? '');
                          $indicatorForWhat = (string)($academyRow['para_que'] ?? '');
                          $indicatorVariables = isset($academyRow['variables']) && is_array($academyRow['variables']) ? (array)$academyRow['variables'] : [];
                          $indicatorMissingVariables = isset($academyRow['missing_variables_count']) && is_numeric((string)$academyRow['missing_variables_count'])
                            ? (int)$academyRow['missing_variables_count']
                            : 0;
                          $indicatorPerformance = isset($academyRow['performance']) && is_array($academyRow['performance']) ? (array)$academyRow['performance'] : ['label' => 'Gris', 'level' => 'gris', 'reason' => 'Sin evaluacion'];
                          $indicatorQuality = isset($academyRow['quality']) && is_array($academyRow['quality']) ? (array)$academyRow['quality'] : ['label' => 'Gris', 'level' => 'gris', 'reason' => 'Sin evaluacion'];
                          $indicatorCorporate = isset($academyRow['corporate']) && is_array($academyRow['corporate']) ? (array)$academyRow['corporate'] : ['label' => 'Gris', 'level' => 'gris', 'reason' => 'Sin evaluacion'];
                          $directionLabel = $indicatorDirection === 'lower_is_better' ? 'Menor es mejor' : 'Mayor es mejor';
                          ?>
                          <tr>
                            <td>
                              <div class="fw-semibold"><?php echo $h($indicatorName); ?></div>
                              <div><code><?php echo $h($indicatorCode); ?></code></div>
                            </td>
                            <td class="small">
                              <div><strong>Que mide:</strong> <?php echo $h($indicatorTheory !== '' ? $indicatorTheory : 'Sin teoria registrada.'); ?></div>
                              <div class="mt-1"><strong>Por que importa:</strong> <?php echo $h($indicatorWhy !== '' ? $indicatorWhy : 'Sin contexto.'); ?></div>
                              <div class="mt-1"><strong>Para que sirve:</strong> <?php echo $h($indicatorForWhat !== '' ? $indicatorForWhat : 'Sin aplicacion definida.'); ?></div>
                            </td>
                            <td class="small">
                              <div class="mb-1"><strong>Formula:</strong> <code><?php echo $h($indicatorFormula !== '' ? $indicatorFormula : 'Sin formula'); ?></code></div>
                              <?php if ($indicatorVariables !== []): ?>
                                <div><strong>Variables:</strong></div>
                                <?php foreach ($indicatorVariables as $variable): ?>
                                  <div>
                                    <code><?php echo $h((string)($variable['codigo'] ?? '')); ?></code>
                                    = <?php echo $h($formatByUnit($variable['valor'] ?? null, '')); ?>
                                    <span class="text-muted">(<?php echo $h((string)($variable['origen'] ?? '')); ?>)</span>
                                  </div>
                                <?php endforeach; ?>
                              <?php else: ?>
                                <div class="text-muted">Sin variables identificadas en la formula.</div>
                              <?php endif; ?>
                            </td>
                            <td class="small">
                              <div><strong>Regla:</strong> <?php echo $h($directionLabel); ?></div>
                              <?php if ($indicatorTarget !== null): ?>
                                <div><strong>Meta:</strong> <?php echo $h($formatByUnit($indicatorTarget, $indicatorUnit)); ?> (<?php echo $h($indicatorTargetSource); ?>)</div>
                                <?php if ($indicatorWarning !== null): ?>
                                  <div><strong>Banda alerta:</strong> <?php echo $h($formatByUnit($indicatorWarning, $indicatorUnit)); ?> (tolerancia <?php echo $h(number_format($indicatorTolerance, 2, ',', '.') . '%'); ?>)</div>
                                <?php endif; ?>
                                <?php if ($indicatorDirection === 'higher_is_better'): ?>
                                  <div class="text-muted">Verde >= meta; Amarillo entre banda y meta; Rojo < banda.</div>
                                <?php else: ?>
                                  <div class="text-muted">Verde <= meta; Amarillo entre meta y banda; Rojo > banda.</div>
                                <?php endif; ?>
                              <?php else: ?>
                                <div class="text-muted">Definir meta para activar lectura de umbrales y semaforo de desempeno.</div>
                              <?php endif; ?>
                            </td>
                            <td class="small">
                              <div><strong>Resultado:</strong> <?php echo $h($formatByUnit($indicatorResult, $indicatorUnit)); ?></div>
                              <div><strong>Meta:</strong> <?php echo $h($indicatorTarget !== null ? $formatByUnit($indicatorTarget, $indicatorUnit) : 'Sin meta'); ?></div>
                              <div class="text-muted"><?php echo $h($indicatorTargetSource); ?></div>
                              <?php if ($indicatorResult === null && $indicatorMissingVariables > 0): ?>
                                <div class="text-danger">No calculable: faltan <?php echo (int)$indicatorMissingVariables; ?> variable(s) de la formula.</div>
                              <?php elseif ($indicatorResult === null): ?>
                                <div class="text-warning">Sin resultado anual para el corte seleccionado.</div>
                              <?php endif; ?>
                            </td>
                            <td class="small">
                              <div class="mb-1">
                                Desempeno:
                                <span class="badge text-bg-<?php echo $h($trafficBadgeClass((string)($indicatorPerformance['level'] ?? 'gris'))); ?>">
                                  <?php echo $h((string)($indicatorPerformance['label'] ?? 'Gris')); ?>
                                </span>
                                <div class="text-muted"><?php echo $h((string)($indicatorPerformance['reason'] ?? 'Sin explicacion de desempeno.')); ?></div>
                              </div>
                              <div class="mb-1">
                                Calidad:
                                <span class="badge text-bg-<?php echo $h($trafficBadgeClass((string)($indicatorQuality['level'] ?? 'gris'))); ?>">
                                  <?php echo $h((string)($indicatorQuality['label'] ?? 'Gris')); ?>
                                </span>
                                <div class="text-muted"><?php echo $h((string)($indicatorQuality['reason'] ?? 'Sin explicacion de calidad.')); ?></div>
                              </div>
                              <div>
                                Corporativo:
                                <span class="badge text-bg-<?php echo $h($trafficBadgeClass((string)($indicatorCorporate['level'] ?? 'gris'))); ?>">
                                  <?php echo $h((string)($indicatorCorporate['label'] ?? 'Gris')); ?>
                                </span>
                                <div class="text-muted"><?php echo $h((string)($indicatorCorporate['reason'] ?? 'Sin explicacion corporativa.')); ?></div>
                              </div>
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
          <?php if ($academyGroups === []): ?>
            <div class="alert alert-warning mb-0">No hay indicadores para construir fichas academicas en este corte.</div>
          <?php endif; ?>
        </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-2">Anexo tecnico: mapa variable -> indicador</h2>
        <div class="accordion" id="accordionAnexoTecnico">
          <div class="accordion-item">
            <h2 class="accordion-header" id="anexoTecnicoHeading">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#anexoTecnicoCollapse" aria-expanded="false" aria-controls="anexoTecnicoCollapse">
                Asignacion variable -> indicador (detalle tecnico)
              </button>
            </h2>
            <div id="anexoTecnicoCollapse" class="accordion-collapse collapse" aria-labelledby="anexoTecnicoHeading" data-bs-parent="#accordionAnexoTecnico">
              <div class="accordion-body">
                <div class="alert alert-info py-2 small mb-2">
                  Esta hoja responde tres preguntas: 1) de donde sale cada variable, 2) que regla de calculo usa, 3) que indicadores se afectan si falta.
                </div>
                <div class="alert alert-secondary py-2 small mb-2">
                  Perfil activo: <strong><?php echo $h($selectedIncomeProfile === 'gerencial' ? 'Gerencial' : 'NIIF'); ?></strong>.
                </div>
                <?php if ($aliasHiddenCount > 0): ?>
                  <div class="alert alert-secondary py-2 small mb-2">
                    Se ocultaron <?php echo (int)$aliasHiddenCount; ?> alias repetidos para una vista mas limpia. Los alias quedaron registrados en observaciones.
                  </div>
                <?php endif; ?>
                <div class="row g-3 mb-3">
                  <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Variables (visibles)</div><div class="h5 mb-0"><?php echo (int)$visibleVariablesCount; ?></div></div></div></div>
                  <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">OK</div><div class="h5 mb-0 text-success"><?php echo (int)($componentChecklistSummary['ok'] ?? 0); ?></div></div></div></div>
                  <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Sin mapeo</div><div class="h5 mb-0 text-warning"><?php echo (int)($componentChecklistSummary['sin_mapeo'] ?? 0); ?></div></div></div></div>
                  <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Sin valor</div><div class="h5 mb-0 text-warning"><?php echo (int)($componentChecklistSummary['sin_valor'] ?? 0); ?></div></div></div></div>
                  <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Faltante</div><div class="h5 mb-0 text-danger"><?php echo (int)($componentChecklistSummary['faltante'] ?? 0); ?></div></div></div></div>
                  <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Indicadores</div><div class="h5 mb-0"><?php echo count($rows); ?></div></div></div></div>
                </div>
                <div class="table-responsive">
                  <table class="table table-sm table-striped align-middle">
                    <thead>
                      <tr>
                        <th>Semaforo</th>
                        <th>Variable</th>
                        <th>Nombre</th>
                        <th>Origen</th>
                        <th>Regla / Fuente</th>
                        <th>Valor anual</th>
                        <th>Indicadores afectados</th>
                        <th>Observaciones</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($displayChecklistRows as $item): ?>
                        <?php
                        $status = strtolower(trim((string)($item['estado'] ?? '')));
                        $rowClass = 'state-ok';
                        if (in_array($status, ['sin_mapeo', 'sin_valor'], true)) {
                          $rowClass = 'state-warn';
                        } elseif ($status === 'faltante') {
                          $rowClass = 'state-danger';
                        }
                        $indicators = isset($item['indicadores']) && is_array($item['indicadores']) ? $item['indicadores'] : [];
                        $indicatorCount = count($indicators);
                        $indicatorPreview = 'Ninguno';
                        if ($indicatorCount > 0) {
                          $indicatorSlice = array_slice($indicators, 0, 3);
                          $indicatorPreview = implode(', ', $indicatorSlice);
                          if ($indicatorCount > 3) {
                            $indicatorPreview .= ' +' . ($indicatorCount - 3) . ' mas';
                          }
                        }
                        $code = strtoupper(trim((string)($item['codigo'] ?? '')));
                        $notes = [];
                        if ($indicatorCount > 1) {
                          $notes[] = 'Usada por ' . $indicatorCount . ' indicadores.';
                        }
                        if ($code !== '' && isset($aliasByTarget[$code]) && (array)$aliasByTarget[$code] !== []) {
                          $notes[] = 'Alias ocultos: ' . implode(', ', (array)$aliasByTarget[$code]) . '.';
                        }
                        if ($status === 'sin_mapeo') {
                          $notes[] = 'Revisar mapeo de cuentas.';
                        } elseif ($status === 'sin_valor') {
                          $notes[] = 'Tiene mapeo pero sin dato en el periodo.';
                        } elseif ($status === 'faltante') {
                          $notes[] = 'Variable critica faltante.';
                        }
                        $observation = $notes !== [] ? implode(' ', $notes) : 'Base simple';
                        ?>
                        <tr class="<?php echo $h($rowClass); ?>">
                          <td><strong><?php echo $h($status !== '' ? strtoupper($status) : 'N/A'); ?></strong></td>
                          <td class="fw-semibold"><?php echo $h((string)($item['codigo'] ?? '')); ?></td>
                          <td><?php echo $h((string)($item['nombre'] ?? '')); ?></td>
                          <td><?php echo $h((string)($item['origen'] ?? '')); ?></td>
                          <td class="small"><?php echo $h((string)($item['criterio'] ?? '')); ?></td>
                          <td><?php echo ($item['anual'] ?? null) !== null ? number_format((float)$item['anual'], 2, ',', '.') : 'N/A'; ?></td>
                          <td class="small"><?php echo $h($indicatorPreview); ?></td>
                          <td class="small"><?php echo $h($observation); ?></td>
                        </tr>
                      <?php endforeach; ?>
                      <?php if ($displayChecklistRows === []): ?>
                        <tr><td colspan="8" class="text-muted">No se detectaron variables para el filtro actual.</td></tr>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="alert alert-secondary small mb-0">
      El resumen detallado de soporte por indicador (variables base y alertas) se visualiza en la hoja 3, junto a la lectura ejecutiva y el semaforo corporativo.
    </div>
  </main>
  <script>
    (() => {
      const targetMap = <?php echo json_encode($targetAdvisoryByCode, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const defaultProfile = <?php echo json_encode($selectedIncomeProfile, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

      const form = document.getElementById('target-form');
      const select = document.getElementById('target_codigo');
      const inputMeta = document.getElementById('target_valor');
      const inputUmbral = document.getElementById('target_umbral_pct');
      const inputSource = document.getElementById('target_source');
      const inputObs = document.getElementById('target_observacion');
      const inputPlanOwner = document.getElementById('target_responsable');
      const inputPlanDueDate = document.getElementById('target_fecha_compromiso');
      const inputPlanProgress = document.getElementById('target_avance_pct');
      const inputSuggestedJustificacion = document.getElementById('target_suggested_justificacion');
      const inputSuggestedAlternativas = document.getElementById('target_suggested_alternativas');
      const inputSuggestedPrioridad = document.getElementById('target_suggested_prioridad');
      const inputSuggestedHorizonte = document.getElementById('target_suggested_horizonte');
      const inputSuggestedAlternativasRationale = document.getElementById('target_suggested_alternativas_rationale');
      const profileSelect = document.getElementById('target_income_profile');
      const applyProfileInput = document.getElementById('apply_income_profile');
      const profileHint = document.getElementById('target_profile_hint');
      const refHint = document.getElementById('target_reference_hint');
      const guardrail = document.getElementById('target_guardrail');
      const guardrailText = document.getElementById('target_guardrail_text');
      const guardrailConfirm = document.getElementById('target_guardrail_confirm');

      const quickIndicator = document.getElementById('quick_indicator_code');
      const quickResultado = document.getElementById('quick_resultado');
      const quickMetaActual = document.getElementById('quick_meta_actual');
      const quickUmbral = document.getElementById('quick_umbral');
      const quickMetaSugerida = document.getElementById('quick_meta_sugerida');
      const quickPrioridad = document.getElementById('quick_prioridad');
      const quickHorizonte = document.getElementById('quick_horizonte');
      const quickPlanOwner = document.getElementById('quick_plan_owner');
      const quickPlanDue = document.getElementById('quick_plan_due');
      const quickPlanProgress = document.getElementById('quick_plan_progress');
      const quickPlanState = document.getElementById('quick_plan_state');
      const quickPlanUpdated = document.getElementById('quick_plan_updated');
      const quickMonthlyState = document.getElementById('quick_monthly_state');
      const quickMonthlyPolicy = document.getElementById('quick_monthly_policy');
      const quickJustificacion = document.getElementById('quick_justificacion');
      const quickAlternativas = document.getElementById('quick_alternativas');
      const quickAlternativasRationale = document.getElementById('quick_alternativas_rationale');
      const quickBrecha = document.getElementById('quick_brecha');
      const quickCumplimiento = document.getElementById('quick_cumplimiento');
      const quickFuente = document.getElementById('quick_fuente');
      const quickModificadaPor = document.getElementById('quick_modificada_por');
      const quickFechaMod = document.getElementById('quick_fecha_mod');
      const quickTendencia = document.getElementById('quick_tendencia');
      const quickResultadoRef = document.getElementById('quick_resultado_ref');
      const quickBadgeDesempeno = document.getElementById('quick_badge_desempeno');
      const quickBadgeCalidad = document.getElementById('quick_badge_calidad');
      const quickBadgeCorporativo = document.getElementById('quick_badge_corporativo');
      const monthlyCutoffDay = <?php echo (int)$monthlyLoadCutoffDay; ?>;

      if (!form || !select || !inputMeta || !inputSource || !inputObs) {
        return;
      }

      const badgeClassByLevel = {
        verde: 'text-bg-success',
        amarillo: 'text-bg-warning',
        rojo: 'text-bg-danger',
        gris: 'text-bg-secondary'
      };

      const normalizeProfile = (value) => {
        return String(value || '').trim().toLowerCase() === 'gerencial' ? 'gerencial' : 'niif';
      };

      const profileLabel = (profile) => {
        return normalizeProfile(profile) === 'gerencial' ? 'Gerencial' : 'NIIF';
      };

      const getSelectedProfile = () => {
        if (profileSelect) {
          return normalizeProfile(profileSelect.value);
        }
        return normalizeProfile(defaultProfile);
      };

      const normalizeLevel = (value) => {
        const v = String(value || '').trim().toLowerCase();
        if (v === 'verde' || v === 'amarillo' || v === 'rojo' || v === 'gris') {
          return v;
        }
        return 'gris';
      };

      const parseLocaleNumber = (raw) => {
        const value = String(raw || '').trim();
        if (value === '') {
          return null;
        }
        let normalized = value.replace(/\s+/g, '');
        const lastComma = normalized.lastIndexOf(',');
        const lastDot = normalized.lastIndexOf('.');
        if (lastComma !== -1 && lastDot !== -1) {
          if (lastComma > lastDot) {
            normalized = normalized.replace(/\./g, '');
            normalized = normalized.replace(',', '.');
          } else {
            normalized = normalized.replace(/,/g, '');
          }
        } else if (lastComma !== -1) {
          normalized = normalized.replace(',', '.');
        }
        normalized = normalized.replace(/[^0-9.\-]/g, '');
        if (normalized === '' || Number.isNaN(Number(normalized))) {
          return null;
        }
        return Number(normalized);
      };

      const formatNumber = (value) => {
        if (value === null || value === undefined || Number.isNaN(Number(value))) {
          return 'Sin dato';
        }
        return Number(value).toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      };

      const formatWithUnit = (value, unit) => {
        if (value === null || value === undefined || Number.isNaN(Number(value))) {
          return 'Sin dato';
        }
        const normalizedUnit = String(unit || '').trim().toLowerCase();
        const number = formatNumber(value);
        if (normalizedUnit === '%') {
          return number + '%';
        }
        if (normalizedUnit === 'dias') {
          return number + ' dias';
        }
        if (normalizedUnit === 'veces') {
          return number + 'x';
        }
        if (normalizedUnit === 'cop') {
          return '$' + number;
        }
        return number;
      };

      const toInputValue = (value) => {
        if (value === null || value === undefined || Number.isNaN(Number(value))) {
          return '';
        }
        return Number(value).toFixed(2);
      };

      const setBadge = (element, level, label) => {
        if (!element) {
          return;
        }
        const normalizedLevel = normalizeLevel(level);
        element.className = 'badge ' + (badgeClassByLevel[normalizedLevel] || badgeClassByLevel.gris);
        element.textContent = label || 'Gris';
      };

      const getProfileSuggestedMeta = (info, profile) => {
        if (!info || !profile) {
          return null;
        }
        if (profile === 'gerencial') {
          return info.gerencial_meta !== null && info.gerencial_meta !== undefined ? Number(info.gerencial_meta) : null;
        }
        return info.niif_meta !== null && info.niif_meta !== undefined ? Number(info.niif_meta) : null;
      };

      const getProfileSuggestedObs = (info, profile) => {
        if (!info || !profile) {
          return '';
        }
        if (profile === 'gerencial') {
          return String(info.gerencial_obs || '');
        }
        return String(info.niif_obs || '');
      };

      const getProfileSuggestedJustificacion = (info, profile) => {
        if (!info || !profile) {
          return '';
        }
        if (profile === 'gerencial') {
          return String(info.gerencial_justificacion || '');
        }
        return String(info.niif_justificacion || '');
      };

      const getProfileSuggestedAlternativas = (info, profile) => {
        if (!info || !profile) {
          return '';
        }
        if (profile === 'gerencial') {
          return String(info.gerencial_alternativas || '');
        }
        return String(info.niif_alternativas || '');
      };

      const getProfileSuggestedAlternativasRationale = (info, profile) => {
        if (!info || !profile) {
          return '';
        }
        if (profile === 'gerencial') {
          return String(info.gerencial_alternativas_justificacion || '');
        }
        return String(info.niif_alternativas_justificacion || '');
      };

      const getProfileSuggestedPrioridad = (info, profile) => {
        if (!info || !profile) {
          return '';
        }
        if (profile === 'gerencial') {
          return String(info.gerencial_prioridad || '');
        }
        return String(info.niif_prioridad || '');
      };

      const getProfileSuggestedHorizonteDays = (info, profile) => {
        if (!info || !profile) {
          return null;
        }
        const raw = profile === 'gerencial' ? info.gerencial_horizonte_dias : info.niif_horizonte_dias;
        if (raw === null || raw === undefined || raw === '' || Number.isNaN(Number(raw))) {
          return null;
        }
        const value = Number(raw);
        if (!Number.isFinite(value) || value <= 0) {
          return null;
        }
        return Math.trunc(value);
      };

      const formatHorizon = (days) => {
        if (days === null || days === undefined || Number.isNaN(Number(days))) {
          return 'Sin horizonte sugerido';
        }
        const value = Math.trunc(Number(days));
        if (value <= 0) {
          return 'Sin horizonte sugerido';
        }
        if (value <= 30) {
          return value + ' dias (corto plazo)';
        }
        if (value <= 90) {
          return value + ' dias (corto-mediano)';
        }
        return value + ' dias (mediano plazo)';
      };

      const normalizeProgressPct = (value) => {
        const parsed = parseLocaleNumber(String(value ?? ''));
        if (parsed === null) {
          return 0;
        }
        if (parsed < 0) {
          return 0;
        }
        if (parsed > 100) {
          return 100;
        }
        return Number(parsed);
      };

      const computeSuggestedDueDate = (days) => {
        if (days === null || days === undefined || Number.isNaN(Number(days))) {
          return '';
        }
        const intDays = Math.trunc(Number(days));
        if (intDays <= 0) {
          return '';
        }
        const base = new Date();
        if (Number.isNaN(base.getTime())) {
          return '';
        }
        base.setDate(base.getDate() + intDays);
        const y = base.getFullYear();
        const m = String(base.getMonth() + 1).padStart(2, '0');
        const d = String(base.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
      };

      const evaluatePlanState = (owner, dueDate, progress) => {
        const safeOwner = String(owner || '').trim();
        const safeDueDate = String(dueDate || '').trim();
        const safeProgress = normalizeProgressPct(progress);
        if (safeOwner === '' && safeDueDate === '' && safeProgress <= 0.000001) {
          return { label: 'Sin plan', badgeClass: 'text-bg-secondary' };
        }
        if (safeProgress >= 99.995) {
          return { label: 'Cumplido', badgeClass: 'text-bg-success' };
        }
        const now = new Date();
        const today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
        if (safeDueDate !== '' && safeDueDate < today && safeProgress < 99.995) {
          return { label: 'Atrasado', badgeClass: 'text-bg-danger' };
        }
        if (safeProgress >= 60) {
          return { label: 'En curso', badgeClass: 'text-bg-primary' };
        }
        return { label: 'Iniciado', badgeClass: 'text-bg-warning' };
      };

      const evaluateMonthlyDiscipline = (updatedAt, cutoffDay) => {
        const safeCutoff = Math.min(28, Math.max(1, Number(cutoffDay) || 5));
        const raw = String(updatedAt || '').trim();
        if (raw === '') {
          return {
            label: 'Pendiente mes',
            badgeClass: 'text-bg-secondary',
            note: `Sin actualizacion registrada para el mes actual (ventana 1-${safeCutoff}).`
          };
        }
        const parsed = new Date(raw.replace(' ', 'T'));
        if (Number.isNaN(parsed.getTime())) {
          return {
            label: 'Pendiente mes',
            badgeClass: 'text-bg-secondary',
            note: `Sin fecha valida de actualizacion (ventana 1-${safeCutoff}).`
          };
        }
        const now = new Date();
        const currentYear = now.getFullYear();
        const currentMonth = now.getMonth();
        const updateYear = parsed.getFullYear();
        const updateMonth = parsed.getMonth();
        const updateDay = parsed.getDate();
        if (updateYear > currentYear || (updateYear === currentYear && updateMonth > currentMonth)) {
          return {
            label: 'Al dia',
            badgeClass: 'text-bg-success',
            note: `Actualizado dentro de la ventana 1-${safeCutoff} del mes de trabajo.`
          };
        }
        if (updateYear === currentYear && updateMonth === currentMonth) {
          if (updateDay <= safeCutoff) {
            return {
              label: 'Al dia',
              badgeClass: 'text-bg-success',
              note: `Actualizado dentro de la ventana 1-${safeCutoff} del mes actual.`
            };
          }
          return {
            label: 'Fuera ventana',
            badgeClass: 'text-bg-danger',
            note: `Actualizado despues del dia ${safeCutoff}. Requiere accion inmediata.`
          };
        }
        return {
          label: 'Pendiente mes',
          badgeClass: 'text-bg-warning',
          note: `No hay actualizacion del mes actual (ventana 1-${safeCutoff}).`
        };
      };

      const updateQuickPanel = (info, enteredMeta, currentProfile) => {
        if (!info) {
          return;
        }
        const result = info.result !== null && info.result !== undefined ? Number(info.result) : null;
        const configuredMeta = info.configured_meta !== null && info.configured_meta !== undefined ? Number(info.configured_meta) : null;
        const configuredUmbralPct = info.configured_umbral_pct !== null && info.configured_umbral_pct !== undefined ? Number(info.configured_umbral_pct) : null;
        const suggestedActive = getProfileSuggestedMeta(info, currentProfile);
        const suggestedPrioridad = String(getProfileSuggestedPrioridad(info, currentProfile) || '').trim();
        const suggestedHorizonteDays = getProfileSuggestedHorizonteDays(info, currentProfile);
        const suggestedJustificacion = String(getProfileSuggestedJustificacion(info, currentProfile) || '').trim();
        const suggestedAlternativas = String(getProfileSuggestedAlternativas(info, currentProfile) || '').trim();
        const suggestedAlternativasRationale = String(getProfileSuggestedAlternativasRationale(info, currentProfile) || '').trim();
        const currentMeta = enteredMeta !== null ? enteredMeta : configuredMeta;
        const fallbackPlanOwner = String(info.configured_plan_owner || '').trim();
        const fallbackPlanDueDate = String(info.configured_plan_due_date || '').trim();
        const fallbackPlanProgress = info.configured_plan_progress_pct !== null && info.configured_plan_progress_pct !== undefined
          ? Number(info.configured_plan_progress_pct)
          : 0;
        const planOwner = inputPlanOwner ? String(inputPlanOwner.value || '').trim() : fallbackPlanOwner;
        const planDueDate = inputPlanDueDate ? String(inputPlanDueDate.value || '').trim() : fallbackPlanDueDate;
        const planProgress = inputPlanProgress ? normalizeProgressPct(inputPlanProgress.value) : normalizeProgressPct(fallbackPlanProgress);
        const planState = evaluatePlanState(planOwner, planDueDate, planProgress);

        if (quickIndicator) quickIndicator.textContent = String(info.code || '');
        if (quickResultado) quickResultado.textContent = formatWithUnit(result, info.unit || '');
        if (quickMetaActual) quickMetaActual.textContent = currentMeta !== null ? formatWithUnit(currentMeta, info.unit || '') : 'Sin meta';
        if (quickUmbral) quickUmbral.textContent = configuredUmbralPct !== null ? formatNumber(configuredUmbralPct) + '%' : 'Default';
        if (quickMetaSugerida) quickMetaSugerida.textContent = suggestedActive !== null ? formatWithUnit(suggestedActive, info.unit || '') : 'N/A';
        if (quickPrioridad) quickPrioridad.textContent = suggestedPrioridad !== '' ? suggestedPrioridad : 'Sin prioridad sugerida';
        if (quickHorizonte) quickHorizonte.textContent = formatHorizon(suggestedHorizonteDays);
        if (quickPlanOwner) quickPlanOwner.textContent = planOwner !== '' ? planOwner : 'Pendiente definir';
        if (quickPlanDue) quickPlanDue.textContent = planDueDate !== '' ? planDueDate : 'Sin fecha';
        if (quickPlanProgress) quickPlanProgress.textContent = formatNumber(planProgress) + '%';
        if (quickPlanState) {
          quickPlanState.className = 'badge ' + planState.badgeClass;
          quickPlanState.textContent = planState.label;
        }
        const planUpdatedRaw = String(info.configured_plan_updated_at || '');
        if (quickPlanUpdated) quickPlanUpdated.textContent = '(act. ' + (planUpdatedRaw !== '' ? planUpdatedRaw : 'N/A') + ')';
        const monthlyState = evaluateMonthlyDiscipline(planUpdatedRaw, monthlyCutoffDay);
        if (quickMonthlyState) {
          quickMonthlyState.className = 'badge ' + monthlyState.badgeClass;
          quickMonthlyState.textContent = monthlyState.label;
        }
        if (quickMonthlyPolicy) {
          quickMonthlyPolicy.textContent = monthlyState.note;
        }
        if (quickJustificacion) quickJustificacion.textContent = suggestedJustificacion !== '' ? suggestedJustificacion : 'Sin justificacion sugerida para este indicador/perfil.';
        if (quickAlternativas) quickAlternativas.textContent = suggestedAlternativas !== '' ? suggestedAlternativas : 'Sin alternativas sugeridas para este indicador/perfil.';
        if (quickAlternativasRationale) quickAlternativasRationale.textContent = suggestedAlternativasRationale !== '' ? suggestedAlternativasRationale : 'Sin criterio de decision sugerido para este indicador/perfil.';

        const gap = (result !== null && currentMeta !== null) ? (result - currentMeta) : null;
        const compliance = (result !== null && currentMeta !== null && Math.abs(currentMeta) > 0.000001)
          ? (result / currentMeta) * 100.0
          : null;
        if (quickBrecha) quickBrecha.textContent = gap !== null ? formatWithUnit(gap, info.unit || '') : 'N/A';
        if (quickCumplimiento) quickCumplimiento.textContent = compliance !== null ? formatNumber(compliance) + '%' : 'N/A';
        if (quickFuente) {
          if (configuredMeta !== null) {
            quickFuente.textContent = String(info.configured_source_label || 'Meta configurada');
          } else if (suggestedActive !== null) {
            quickFuente.textContent = 'Meta sugerida perfil ' + profileLabel(currentProfile);
          } else {
            quickFuente.textContent = 'Sin meta';
          }
        }
        if (quickModificadaPor) quickModificadaPor.textContent = configuredMeta !== null ? String(info.configured_by || 'N/A') : 'N/A';
        if (quickFechaMod) quickFechaMod.textContent = configuredMeta !== null ? String(info.configured_updated_at || 'N/A') : 'N/A';
        if (quickTendencia) quickTendencia.textContent = configuredMeta !== null ? String(info.configured_result_trend_label || 'Sin base') : 'N/A';
        if (quickResultadoRef) {
          const snapshot = info.configured_result_snapshot !== null && info.configured_result_snapshot !== undefined
            ? Number(info.configured_result_snapshot)
            : null;
          quickResultadoRef.textContent = configuredMeta !== null ? formatWithUnit(snapshot, info.unit || '') : 'N/A';
        }

        setBadge(quickBadgeDesempeno, info.performance_level, info.performance_label);
        setBadge(quickBadgeCalidad, info.quality_level, info.quality_label);
        setBadge(quickBadgeCorporativo, info.corporate_level, info.corporate_label);
      };

      const updateGuardrail = (info) => {
        if (!info || !guardrail || !guardrailText || !guardrailConfirm) {
          return;
        }
        const currentProfile = getSelectedProfile();
        const currentProfileLabel = profileLabel(currentProfile);
        const altProfile = currentProfile === 'gerencial' ? 'niif' : 'gerencial';
        const altProfileLabel = profileLabel(altProfile);
        if (applyProfileInput) {
          applyProfileInput.value = currentProfile;
        }
        const entered = parseLocaleNumber(inputMeta.value);
        const suggestedActive = getProfileSuggestedMeta(info, currentProfile);
        const suggestedAlt = getProfileSuggestedMeta(info, altProfile);
        const suggestedPriority = String(getProfileSuggestedPrioridad(info, currentProfile) || '').trim();
        const suggestedHorizon = formatHorizon(getProfileSuggestedHorizonteDays(info, currentProfile));
        const refs = [];
        if (suggestedActive !== null) refs.push(suggestedActive);
        if (suggestedAlt !== null) refs.push(suggestedAlt);

        let helper = `Perfil activo ${currentProfileLabel}: ${suggestedActive !== null ? formatWithUnit(suggestedActive, info.unit || '') : 'sin sugerida'} | ${altProfileLabel}: ${suggestedAlt !== null ? formatWithUnit(suggestedAlt, info.unit || '') : 'sin sugerida'}.`;
        if (suggestedPriority !== '') {
          helper += ` Prioridad recomendada: ${suggestedPriority}.`;
        }
        helper += ` Horizonte recomendado: ${suggestedHorizon}.`;
        helper += ' La meta guardada define direccion financiera corporativa (aplica al tablero).';
        if (refHint) {
          refHint.textContent = helper;
        }

        if (entered === null || refs.length === 0) {
          guardrail.classList.add('d-none');
          guardrailConfirm.required = false;
          guardrailConfirm.checked = false;
          updateQuickPanel(info, entered, currentProfile);
          return;
        }

        const minRef = Math.min(...refs);
        const maxRef = Math.max(...refs);
        let low = minRef;
        let high = maxRef;
        if (Math.abs(maxRef - minRef) <= 0.000001) {
          const delta = Math.max(Math.abs(maxRef) * 0.20, 0.000001);
          low = minRef - delta;
          high = maxRef + delta;
        } else {
          low = minRef * 0.85;
          high = maxRef * 1.15;
        }

        const outside = entered < Math.min(low, high) || entered > Math.max(low, high);
        if (outside) {
          guardrail.classList.remove('d-none');
          guardrailText.innerHTML =
            '<strong>Advertencia de gobierno de meta:</strong> valor digitado fuera de rango prudente entre perfiles. '
            + 'Rango recomendado: <strong>' + formatWithUnit(Math.min(low, high), info.unit || '') + '</strong> a <strong>' + formatWithUnit(Math.max(low, high), info.unit || '') + '</strong>. '
            + 'Meta digitada: <strong>' + formatWithUnit(entered, info.unit || '') + '</strong>.';
          guardrailConfirm.required = true;
        } else {
          guardrail.classList.add('d-none');
          guardrailConfirm.required = false;
          guardrailConfirm.checked = false;
        }

        updateQuickPanel(info, entered, currentProfile);
      };

      const updateForSelectedIndicator = () => {
        const code = String(select.value || '').trim().toUpperCase();
        const info = Object.prototype.hasOwnProperty.call(targetMap, code) ? targetMap[code] : null;
        if (!info) {
          return;
        }
        const currentProfile = getSelectedProfile();
        const currentProfileLabel = profileLabel(currentProfile);
        if (applyProfileInput) {
          applyProfileInput.value = currentProfile;
        }

        const configuredMeta = info.configured_meta !== null && info.configured_meta !== undefined ? Number(info.configured_meta) : null;
        const configuredUmbralPct = info.configured_umbral_pct !== null && info.configured_umbral_pct !== undefined ? Number(info.configured_umbral_pct) : null;
        const suggestedActive = getProfileSuggestedMeta(info, currentProfile);
        const nextMeta = configuredMeta !== null ? configuredMeta : suggestedActive;
        inputMeta.value = toInputValue(nextMeta);
        if (inputUmbral) {
          const fallbackTolerance = info.tolerance_pct !== null && info.tolerance_pct !== undefined ? Number(info.tolerance_pct) : null;
          const nextUmbral = configuredUmbralPct !== null ? configuredUmbralPct : fallbackTolerance;
          inputUmbral.value = toInputValue(nextUmbral);
        }

        if (configuredMeta !== null) {
          inputSource.value = String(info.configured_source_label || 'Meta configurada');
        } else if (suggestedActive !== null) {
          inputSource.value = 'Meta sugerida perfil ' + currentProfileLabel;
        } else {
          inputSource.value = 'Nueva meta';
        }

        const configuredObs = String(info.configured_obs || '').trim();
        const suggestedObs = String(getProfileSuggestedObs(info, currentProfile) || '').trim();
        inputObs.value = configuredObs !== '' ? configuredObs : suggestedObs;
        const configuredPlanOwner = String(info.configured_plan_owner || '').trim();
        const configuredPlanDueDate = String(info.configured_plan_due_date || '').trim();
        const configuredPlanProgress = info.configured_plan_progress_pct !== null && info.configured_plan_progress_pct !== undefined
          ? Number(info.configured_plan_progress_pct)
          : 0;
        const suggestedHorizonteDays = getProfileSuggestedHorizonteDays(info, currentProfile);
        const suggestedDueDate = computeSuggestedDueDate(suggestedHorizonteDays);
        if (inputPlanOwner) {
          inputPlanOwner.value = configuredPlanOwner !== '' ? configuredPlanOwner : 'Pendiente definir';
        }
        if (inputPlanDueDate) {
          inputPlanDueDate.value = configuredPlanDueDate !== '' ? configuredPlanDueDate : suggestedDueDate;
        }
        if (inputPlanProgress) {
          inputPlanProgress.value = normalizeProgressPct(configuredPlanProgress).toFixed(2);
        }
        const suggestedPrioridad = String(getProfileSuggestedPrioridad(info, currentProfile) || '').trim();
        const suggestedJustificacion = String(getProfileSuggestedJustificacion(info, currentProfile) || '').trim();
        const suggestedAlternativas = String(getProfileSuggestedAlternativas(info, currentProfile) || '').trim();
        const suggestedAlternativasRationale = String(getProfileSuggestedAlternativasRationale(info, currentProfile) || '').trim();
        if (inputSuggestedPrioridad) {
          inputSuggestedPrioridad.value = suggestedPrioridad !== '' ? suggestedPrioridad : 'Sin prioridad sugerida';
        }
        if (inputSuggestedHorizonte) {
          inputSuggestedHorizonte.value = formatHorizon(suggestedHorizonteDays);
        }
        if (inputSuggestedJustificacion) {
          inputSuggestedJustificacion.value = suggestedJustificacion !== '' ? suggestedJustificacion : 'Sin justificacion sugerida para este indicador/perfil.';
        }
        if (inputSuggestedAlternativas) {
          inputSuggestedAlternativas.value = suggestedAlternativas !== '' ? suggestedAlternativas : 'Sin alternativas sugeridas para este indicador/perfil.';
        }
        if (inputSuggestedAlternativasRationale) {
          inputSuggestedAlternativasRationale.value = suggestedAlternativasRationale !== '' ? suggestedAlternativasRationale : 'Sin criterio de decision sugerido para este indicador/perfil.';
        }

        if (profileHint) {
          profileHint.innerHTML = 'Perfil activo: <strong>' + currentProfileLabel + '</strong>. '
            + 'Esta meta se guarda por Area + Anio + Modo + Perfil y aplica como directriz corporativa.';
        }

        updateGuardrail(info);
      };

      select.addEventListener('change', updateForSelectedIndicator);
      if (profileSelect) {
        profileSelect.addEventListener('change', () => {
          const nextProfile = getSelectedProfile();
          const nextCode = String(select.value || '').trim();
          const targetUrl = new URL(window.location.href);
          targetUrl.searchParams.set('income_profile', nextProfile);
          targetUrl.searchParams.set('view', 'hoja');
          if (nextCode !== '') {
            targetUrl.searchParams.set('codigo', nextCode);
          }
          window.location.href = targetUrl.toString();
        });
      }
      inputMeta.addEventListener('input', () => {
        const code = String(select.value || '').trim().toUpperCase();
        const info = Object.prototype.hasOwnProperty.call(targetMap, code) ? targetMap[code] : null;
        if (!info) {
          return;
        }
        updateGuardrail(info);
      });
      const refreshIndicatorQuickRead = () => {
        const code = String(select.value || '').trim().toUpperCase();
        const info = Object.prototype.hasOwnProperty.call(targetMap, code) ? targetMap[code] : null;
        if (!info) {
          return;
        }
        updateGuardrail(info);
      };
      if (inputPlanOwner) {
        inputPlanOwner.addEventListener('input', refreshIndicatorQuickRead);
      }
      if (inputPlanDueDate) {
        inputPlanDueDate.addEventListener('change', refreshIndicatorQuickRead);
      }
      if (inputPlanProgress) {
        inputPlanProgress.addEventListener('input', refreshIndicatorQuickRead);
      }

      form.addEventListener('submit', (event) => {
        if (!guardrail || guardrail.classList.contains('d-none')) {
          return;
        }
        if (guardrailConfirm && guardrailConfirm.required && !guardrailConfirm.checked) {
          event.preventDefault();
          guardrail.scrollIntoView({ behavior: 'smooth', block: 'center' });
          guardrail.classList.remove('d-none');
        }
      });

      updateForSelectedIndicator();
    })();
  </script>
  <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
</body>
</html>
