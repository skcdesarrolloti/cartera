<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
$formatMoney = static fn(float $value): string => number_format($value, 2, ',', '.');
$formatPct = static fn(?float $value): string => $value === null ? 'N/A' : number_format($value, 2, ',', '.') . '%';
$formatRatio = static fn(?float $value): string => $value === null ? 'N/A' : number_format($value, 4, ',', '.');
$formatInput = static fn(float $value, int $decimals = 2): string => number_format($value, $decimals, ',', '.');
$tip = static function (string $text) use ($h): string {
  return '<span class="help-tip" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="' . $h($text) . '">?</span>';
};

$selectedTab = in_array((string)$selectedTab, ['wacc', 'mm', 'creditos'], true) ? (string)$selectedTab : 'wacc';
$tabBaseParams = 'area_id=' . urlencode((string)(int)$selectedAreaId)
  . '&anio=' . urlencode((string)(int)$selectedYear)
  . '&mes=' . urlencode((string)(int)$selectedMonth)
  . '&income_profile=' . urlencode($selectedIncomeProfile);
$waccTabHref = $url('finanzas/analisis/wacc-capm') . '?' . $tabBaseParams . '&tab=wacc';
$mmTabHref = $url('finanzas/analisis/wacc-capm') . '?' . $tabBaseParams . '&tab=mm';
$creditTabHref = $url('finanzas/analisis/wacc-capm') . '?' . $tabBaseParams . '&tab=creditos';
$selectedAreaName = 'Gestion Financiera';
foreach ((array)$areas as $area) {
  if ((int)($area['id'] ?? 0) === (int)$selectedAreaId) {
    $selectedAreaName = trim((string)($area['nombre'] ?? 'Gestion Financiera'));
    break;
  }
}
$apiSyncState = is_array($apiSyncState ?? null) ? (array)$apiSyncState : [];
$apiConfigured = (bool)($apiSyncState['configured'] ?? false);
$apiAutoSync = (bool)($apiSyncState['auto_sync'] ?? false);
$apiSource = trim((string)($apiSyncState['source'] ?? 'No configurada'));
$apiLastMode = trim((string)($apiSyncState['last_mode'] ?? ''));
$apiLastMessage = trim((string)($apiSyncState['last_message'] ?? ''));
$apiSourceValues = is_array($apiSourceValues ?? null) ? (array)$apiSourceValues : [];
$selectedIncomeProfile = strtolower(trim((string)($selectedIncomeProfile ?? 'niif'))) === 'gerencial' ? 'gerencial' : 'niif';
$apiSourceName = trim((string)($apiSourceValues['fuente'] ?? 'manual'));
$apiSourceUpdated = trim((string)($apiSourceValues['updated_at'] ?? ''));
$apiSourceNormalized = strtolower($apiSourceName);
$apiHistoricalCutApplied = str_contains($apiSourceNormalized, 'corte historico interno');
$betaSourceUrl = trim((string)($supuestos['beta_fuente_url'] ?? 'https://pages.stern.nyu.edu/~adamodar/New_Home_Page/datafile/Betas.html'));
$betaSourceLabel = trim((string)($supuestos['beta_fuente_nombre'] ?? 'Damodaran - Betas by Sector | Sector base: Real Estate (Operations & Services)'));
$betaSourceDate = trim((string)($supuestos['beta_fuente_fecha'] ?? ''));
if ($betaSourceUrl === '') {
  $betaSourceUrl = 'https://pages.stern.nyu.edu/~adamodar/New_Home_Page/datafile/Betas.html';
}
if ($betaSourceLabel === '') {
  $betaSourceLabel = 'Damodaran - Betas by Sector | Sector base: Real Estate (Operations & Services)';
}
$apiCoreSourceLabel = $apiSourceName !== '' ? $apiSourceName : 'manual';
$apiCoreSourceText = 'API interna /api/wacc/supuestos';
if (!$apiConfigured) {
  $apiCoreSourceText = 'Carga manual del analista';
}
$apiCoreSourceText .= ' | origen actual: ' . $apiCoreSourceLabel;
if ($apiSourceUpdated !== '') {
  $apiCoreSourceText .= ' | actualizado: ' . $apiSourceUpdated;
}
$apiEmbiPct = isset($apiSourceValues['embi_pct']) ? (float)$apiSourceValues['embi_pct'] : 0.0;
$apiCdsPct = isset($apiSourceValues['cds_pct']) ? (float)$apiSourceValues['cds_pct'] : 0.0;
$apiEmbiFuente = trim((string)($apiSourceValues['embi_fuente'] ?? ''));
$apiCdsFuente = trim((string)($apiSourceValues['cds_fuente'] ?? ''));
$apiEmbiUpdatedAt = trim((string)($apiSourceValues['embi_updated_at'] ?? ''));
$apiCdsUpdatedAt = trim((string)($apiSourceValues['cds_updated_at'] ?? ''));
$creditContext = is_array($creditContext ?? null) ? (array)$creditContext : [];
$canCopyPreviousCredits = (bool)($creditContext['can_copy_previous_year'] ?? false);
$latestPreviousCreditYear = (int)($creditContext['latest_previous_credit_year'] ?? 0);
$indicatorSnapshot = is_array($indicatorSnapshot ?? null) ? (array)$indicatorSnapshot : [];
$directriz = is_array($directriz ?? null) ? (array)$directriz : [];
$strategicRoute = is_array($strategicRoute ?? null) ? (array)$strategicRoute : [];
$capitalCapacity = is_array($capitalCapacity ?? null) ? (array)$capitalCapacity : [];
$metrics = is_array($metrics ?? null) ? (array)$metrics : [];
$practicalErpGlobalPct = isset($practicalErpGlobalPct) ? (float)$practicalErpGlobalPct : 4.67;
$betaUCalc = isset($metrics['beta_u']) && $metrics['beta_u'] !== null ? (float)$metrics['beta_u'] : null;
$betaLCalc = isset($metrics['beta_l']) && $metrics['beta_l'] !== null ? (float)$metrics['beta_l'] : null;
$impuestoPctCalc = isset($metrics['impuesto_pct']) && $metrics['impuesto_pct'] !== null ? (float)$metrics['impuesto_pct'] : null;
$impuestoRateCalc = $impuestoPctCalc !== null ? ($impuestoPctCalc / 100.0) : null;
$deudaCalc = isset($metrics['deuda_valor']) && $metrics['deuda_valor'] !== null ? (float)$metrics['deuda_valor'] : null;
$patrimonioCalc = isset($metrics['patrimonio_valor']) && $metrics['patrimonio_valor'] !== null ? (float)$metrics['patrimonio_valor'] : null;
$deRatioCalc = isset($metrics['de_ratio']) && $metrics['de_ratio'] !== null ? (float)$metrics['de_ratio'] : null;
$betaLSubstitucion = 'N/A';
if ($betaUCalc !== null && $impuestoRateCalc !== null && $deRatioCalc !== null) {
  $betaLSubstitucion = 'BetaL = '
    . number_format($betaUCalc, 4, ',', '.')
    . ' x (1 + (1 - ' . number_format($impuestoRateCalc, 4, ',', '.') . ') x '
    . number_format($deRatioCalc, 4, ',', '.') . ') = '
    . ($betaLCalc !== null ? number_format($betaLCalc, 4, ',', '.') : 'N/A');
}
$usarBalanceEstadosCalc = (bool)($metrics['usar_balance_estados'] ?? ((int)($supuestos['usar_balance_estados'] ?? 1) === 1));
$usarSaldoCreditosCalc = (bool)($metrics['usar_saldo_creditos'] ?? false);
$balanceDisponibleCalc = (bool)($metrics['balance_disponible'] ?? false);
$balanceSourceYearCalc = isset($metrics['balance_source_year']) ? (int)$metrics['balance_source_year'] : 0;
$balanceSourceKindCalc = trim((string)($metrics['balance_source_kind'] ?? 'annual'));
$balanceSourceMonthCalc = isset($metrics['balance_source_month']) ? (int)$metrics['balance_source_month'] : 0;
$balanceSourceLabelCalc = trim((string)($metrics['balance_source_label'] ?? ''));
$balanceSourceCutLabelCalc = trim((string)($metrics['balance_source_cut_label'] ?? ''));
$balanceCompareYearCalc = isset($metrics['balance_compare_year']) ? (int)$metrics['balance_compare_year'] : 0;
$balanceUpdatedAtCalc = trim((string)($metrics['balance_updated_at'] ?? ''));
$balanceTendenciaEstadoCalc = trim((string)($metrics['balance_tendencia_estado'] ?? 'sin_dato'));
$balanceTendenciaDetalleCalc = trim((string)($metrics['balance_tendencia_detalle'] ?? ''));
$saldoCreditosCalc = isset($metrics['saldo_creditos']) ? (float)$metrics['saldo_creditos'] : 0.0;
$deudaManualCalc = isset($metrics['deuda_valor_manual']) ? (float)$metrics['deuda_valor_manual'] : 0.0;
$deudaBalanceCalc = isset($metrics['deuda_valor_balance']) ? (float)$metrics['deuda_valor_balance'] : 0.0;
$deudaAplicadaCalc = isset($metrics['deuda_valor']) ? (float)$metrics['deuda_valor'] : $deudaManualCalc;
$patrimonioManualCalc = isset($metrics['patrimonio_valor_manual']) ? (float)$metrics['patrimonio_valor_manual'] : (float)($supuestos['patrimonio_valor'] ?? 0.0);
$patrimonioBalanceCalc = isset($metrics['patrimonio_valor_balance']) ? (float)$metrics['patrimonio_valor_balance'] : 0.0;
$patrimonioAplicadoCalc = isset($metrics['patrimonio_valor']) ? (float)$metrics['patrimonio_valor'] : $patrimonioManualCalc;
$deudaFuenteTexto = trim((string)($metrics['deuda_fuente'] ?? ''));
$patrimonioFuenteTexto = trim((string)($metrics['patrimonio_fuente'] ?? ''));
$deudaFuenteFechaCalc = trim((string)($metrics['deuda_fuente_fecha'] ?? ''));
$patrimonioFuenteFechaCalc = trim((string)($metrics['patrimonio_fuente_fecha'] ?? ''));
if ($deudaFuenteTexto === '') {
  $deudaFuenteTexto = 'finanzas_wacc_supuestos.deuda_valor (manual / base precargada desde wacc version 0.xlsx)';
}
if ($patrimonioFuenteTexto === '') {
  $patrimonioFuenteTexto = 'finanzas_wacc_supuestos.patrimonio_valor (manual / base precargada desde wacc version 0.xlsx)';
}
if ($balanceSourceLabelCalc === '' && $balanceSourceYearCalc > 0) {
  $balanceSourceLabelCalc = $balanceSourceKindCalc === 'monthly' && $balanceSourceCutLabelCalc !== ''
    ? 'cuentas_proyeccion_mensual (corte ' . $balanceSourceCutLabelCalc . ')'
    : 'finanzas_balance_detalle (anio ' . $balanceSourceYearCalc . ')';
}
$supuestosUpdatedAt = trim((string)($supuestos['updated_at'] ?? ''));
$creditosUpdatedAt = trim((string)($metrics['creditos_updated_at'] ?? ''));
$fechaCapmBase = $apiSourceUpdated !== '' ? $apiSourceUpdated : ($supuestosUpdatedAt !== '' ? $supuestosUpdatedAt : 'N/D');
$fechaRfReferencia = $apiSourceUpdated !== '' ? $apiSourceUpdated : ($supuestosUpdatedAt !== '' ? $supuestosUpdatedAt : 'N/D');
$fechaBetaReferencia = $betaSourceDate !== '' ? $betaSourceDate : ($supuestosUpdatedAt !== '' ? $supuestosUpdatedAt : 'N/D');
$fechaApiInterna = $apiSourceUpdated !== '' ? $apiSourceUpdated : 'N/D';
$fechaSupuestosModelo = $supuestosUpdatedAt !== '' ? $supuestosUpdatedAt : 'N/D';
$fechaDeudaFuente = $deudaFuenteFechaCalc !== '' ? $deudaFuenteFechaCalc : ($usarSaldoCreditosCalc && $saldoCreditosCalc > 0.000001
  ? ($creditosUpdatedAt !== '' ? $creditosUpdatedAt : 'N/D')
  : ($supuestosUpdatedAt !== '' ? $supuestosUpdatedAt : 'N/D'));
$fechaPatrimonioFuente = $patrimonioFuenteFechaCalc !== '' ? $patrimonioFuenteFechaCalc : ($supuestosUpdatedAt !== '' ? $supuestosUpdatedAt : 'N/D');
$fuenteDeudaTabla = $deudaFuenteTexto;
$fuentePatrimonioTabla = $patrimonioFuenteTexto;
$monthLabelMapEarly = [
  1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun',
  7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
];
$selectedCutDate = \DateTimeImmutable::createFromFormat('Y-n-j H:i:s', $selectedYear . '-' . $selectedMonth . '-01 00:00:00', new \DateTimeZone('America/Bogota'));
$selectedCutLabel = ($monthLabelMapEarly[(int)$selectedMonth] ?? ('Mes ' . (int)$selectedMonth)) . ' ' . (int)$selectedYear;
$apiIsFutureVsCut = false;
if ($apiSourceUpdated !== '' && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $apiSourceUpdated, $m) === 1) {
  $apiYear = (int)($m[1] ?? 0);
  $apiMonth = (int)($m[2] ?? 0);
  if ($apiYear > (int)$selectedYear || ($apiYear === (int)$selectedYear && $apiMonth > (int)$selectedMonth)) {
    $apiIsFutureVsCut = true;
  }
}
$apiJsonHref = '/api/wacc/supuestos/?area_id=' . urlencode((string)(int)$selectedAreaId)
  . '&anio=' . urlencode((string)(int)$selectedYear)
  . '&mes=' . urlencode((string)(int)$selectedMonth);
$capmKePct = isset($metrics['ke_capm_pct']) && $metrics['ke_capm_pct'] !== null ? (float)$metrics['ke_capm_pct'] : null;
$capmMarketPremiumPct = isset($metrics['market_premium_pct']) && $metrics['market_premium_pct'] !== null ? (float)$metrics['market_premium_pct'] : null;
$capmPrimasPct = isset($metrics['ke_primas_pct']) && $metrics['ke_primas_pct'] !== null ? (float)$metrics['ke_primas_pct'] : null;
$capmBetaApplied = isset($metrics['beta_aplicado']) && $metrics['beta_aplicado'] !== null ? (float)$metrics['beta_aplicado'] : null;
$betaTipoNegocioCalc = isset($metrics['beta_tipo_negocio']) ? (float)$metrics['beta_tipo_negocio'] : (float)($supuestos['beta_tipo_negocio'] ?? 0.0);
$betaTipoActivoCalc = isset($metrics['beta_tipo_activo']) ? (float)$metrics['beta_tipo_activo'] : (float)($supuestos['beta_tipo_activo'] ?? 0.0);
$betaCandidatesPresent = [];
if ($betaLCalc !== null && $betaLCalc > 0.000001) {
  $betaCandidatesPresent[] = 'Beta L';
}
if ($betaTipoNegocioCalc > 0.000001) {
  $betaCandidatesPresent[] = 'Beta negocio';
}
if ($betaTipoActivoCalc > 0.000001) {
  $betaCandidatesPresent[] = 'Beta activo';
}
$betaCandidatesMissing = [];
if (!in_array('Beta L', $betaCandidatesPresent, true)) {
  $betaCandidatesMissing[] = 'Beta L';
}
if (!in_array('Beta negocio', $betaCandidatesPresent, true)) {
  $betaCandidatesMissing[] = 'Beta negocio';
}
if (!in_array('Beta activo', $betaCandidatesPresent, true)) {
  $betaCandidatesMissing[] = 'Beta activo';
}
$betaCandidateCount = count($betaCandidatesPresent);
$capmCutState = 'manual';
$capmCutLabel = 'Sin trazabilidad de corte';
$capmCutReading = 'El modulo todavia no confirma si la lectura usada corresponde exactamente al mes seleccionado.';
if ($apiHistoricalCutApplied) {
  $hasExactCut = str_contains($apiSourceNormalized, 'dato mensual exacto');
  $hasPreviousCut = str_contains($apiSourceNormalized, 'ultimo dato disponible <= corte');
  if ($hasExactCut && $hasPreviousCut) {
    $capmCutState = 'mixto';
    $capmCutLabel = 'Corte mixto';
    $capmCutReading = 'El corte ' . $selectedCutLabel . ' combina datos exactos del mes con al menos una variable tomada del ultimo dato anterior disponible.';
  } elseif ($hasPreviousCut) {
    $capmCutState = 'anterior';
    $capmCutLabel = 'Usa dato anterior';
    $capmCutReading = 'El corte ' . $selectedCutLabel . ' no tiene todas las variables en el mes exacto; el modulo toma el ultimo dato menor o igual al corte.';
  } else {
    $capmCutState = 'exacto';
    $capmCutLabel = 'Dato exacto del mes';
    $capmCutReading = 'El corte ' . $selectedCutLabel . ' se esta leyendo con datos mensuales exactos para las variables historicas disponibles.';
  }
} elseif ($apiIsFutureVsCut) {
  $capmCutState = 'vigente';
  $capmCutLabel = 'Dato vigente posterior';
  $capmCutReading = 'La fuente guardada fue consultada despues del corte seleccionado; conviene resincronizar para evitar mezclar meses.';
}
$capmState = 'sin_dato';
$capmStateLabel = 'Sin dato';
$capmStateReason = 'Completa Rf, Rm y una beta valida para calcular Ke.';
if ($capmKePct !== null && $capmMarketPremiumPct !== null && $capmBetaApplied !== null) {
  if ($capmMarketPremiumPct <= 0.0 || $capmBetaApplied <= 0.0) {
    $capmState = 'rojo';
    $capmStateLabel = 'Revisar base';
    $capmStateReason = 'La prima de mercado o la beta aplicada no son consistentes para soportar el CAPM.';
  } elseif ($capmKePct > 18.0 || $capmBetaApplied > 1.60) {
    $capmState = 'rojo';
    $capmStateLabel = 'Ke alto';
    $capmStateReason = 'El costo exigido por accionistas ya es alto o la sensibilidad al mercado esta muy elevada.';
  } elseif ($betaCandidateCount <= 1 || $capmCutState === 'mixto' || $capmCutState === 'anterior' || $capmCutState === 'vigente') {
    $capmState = 'amarillo';
    $capmStateLabel = 'Base parcial';
    $capmStateReason = 'El resultado sirve como referencia, pero la base de beta o del corte mensual todavia no esta completamente robusta.';
  } elseif ($capmKePct <= 14.0 && $capmBetaApplied <= 1.20) {
    $capmState = 'verde';
    $capmStateLabel = 'Ke controlado';
    $capmStateReason = 'La exigencia del equity luce razonable y la base del CAPM se ve consistente para el corte seleccionado.';
  } elseif ($capmKePct <= 18.0 && $capmBetaApplied <= 1.60) {
    $capmState = 'amarillo';
    $capmStateLabel = 'Ke exigente';
    $capmStateReason = 'El equity exige una rentabilidad importante; conviene vigilar beta aplicada, prima pais y calidad del corte.';
  } else {
    $capmState = 'rojo';
    $capmStateLabel = 'Ke alto';
    $capmStateReason = 'El costo exigido por accionistas ya es alto o la sensibilidad al mercado esta muy elevada.';
  }
}
$capmReading = 'El Bloque A convierte riesgo de mercado en una tasa minima exigida por accionistas (Ke).';
if ($capmKePct !== null) {
  $capmReading = 'Ke actual ' . $formatPct($capmKePct)
    . ': es la rentabilidad minima que un proyecto deberia superar para compensar a los accionistas.';
}
$capmImplication = 'Si Ke sube, el equity se vuelve mas exigente y proyectos con retornos moderados dejan de crear valor.';
if ($capmState === 'verde') {
  $capmImplication = 'La exigencia del equity luce razonable para el perfil actual; la prioridad es sostener prima mercado y beta bajo control.';
} elseif ($capmState === 'amarillo') {
  $capmImplication = 'El equity ya exige una rentabilidad importante; conviene vigilar beta aplicada y prima pais para no encarecer decisiones.';
} elseif ($capmState === 'rojo') {
  $capmImplication = 'El costo del equity es alto o la base esta inconsistente; revisar beta, prima pais y retorno esperado del mercado antes de decidir.';
}
$betaSupportReading = 'Beta aplicada con ' . $betaCandidateCount . ' referencia(s): '
  . ($betaCandidatesPresent !== [] ? implode(', ', $betaCandidatesPresent) : 'ninguna') . '.';
if ($betaCandidatesMissing !== []) {
  $betaSupportReading .= ' Faltan: ' . implode(', ', $betaCandidatesMissing) . '.';
}
$betaDidacticReading = 'Beta L sale de apalancar Beta U con deuda/patrimonio e impuesto. '
  . 'Las betas de negocio y activo son complementos opcionales para contrastar o afinar la sensibilidad final.';
if ($betaCandidateCount <= 1) {
  $betaDidacticReading .= ' Hoy el CAPM depende de muy pocas referencias de beta, por eso la lectura se marca con mayor cautela.';
}
$capmSimpleCause = 'El Ke sube principalmente por tres palancas: beta, prima de mercado (Rm - Rf) y primas adicionales.';
if ($capmBetaApplied !== null && $capmBetaApplied > 1.60) {
  $capmSimpleCause = 'Hoy el Ke esta siendo empujado sobre todo por la beta aplicada alta. Aunque bajes un poco la prima pais, el efecto sera pequeno si la beta sigue elevada.';
} elseif ($capmMarketPremiumPct !== null && $capmMarketPremiumPct > 5.50) {
  $capmSimpleCause = 'Hoy el Ke esta siendo empujado sobre todo por una prima de mercado alta. Aunque bajes un poco la prima pais, el efecto total seguira siendo limitado.';
} elseif ($capmPrimasPct !== null && $capmPrimasPct > 2.50) {
  $capmSimpleCause = 'Hoy el Ke esta siendo empujado sobre todo por las primas adicionales. Alli si un ajuste manual puede mover mas el resultado.';
}
$capmWhatToDo = [
  'Revisa primero la estructura deuda/patrimonio aplicada, porque una palanca alta dispara Beta L y casi siempre explica el Ke elevado.',
  'Usa Damodaran como Beta U de referencia sectorial, pero no tomes Beta L extrema como verdad final si no representa la estructura objetivo del negocio.',
  'Si el Ke queda imposible para decidir, trabaja con una referencia gerencial de Rm y con una estructura objetivo, no solo con la foto puntual del corte.',
];
$capmRfPct = isset($metrics['rf_pct']) && $metrics['rf_pct'] !== null ? (float)$metrics['rf_pct'] : null;
$capmRmPct = isset($metrics['rm_pct']) && $metrics['rm_pct'] !== null ? (float)$metrics['rm_pct'] : null;
$capmKeBasePct = isset($metrics['ke_capm_base_pct']) && $metrics['ke_capm_base_pct'] !== null ? (float)$metrics['ke_capm_base_pct'] : null;
$capmBetaComponents = [];
if ($betaLCalc !== null && $betaLCalc > 0.000001) {
  $capmBetaComponents[] = 'Beta L ' . $formatRatio($betaLCalc);
}
if ($betaTipoNegocioCalc > 0.000001) {
  $capmBetaComponents[] = 'Beta negocio ' . $formatRatio($betaTipoNegocioCalc);
}
if ($betaTipoActivoCalc > 0.000001) {
  $capmBetaComponents[] = 'Beta activo ' . $formatRatio($betaTipoActivoCalc);
}
$capmMarketTrace = 'Prima de mercado = Rm - Rf';
if ($capmRmPct !== null && $capmRfPct !== null && $capmMarketPremiumPct !== null) {
  $capmMarketTrace .= ' = ' . $formatPct($capmRmPct) . ' - ' . $formatPct($capmRfPct) . ' = ' . $formatPct($capmMarketPremiumPct);
}
$capmAppliedBetaTrace = 'Beta aplicado = promedio de las betas disponibles.';
if ($capmBetaComponents !== [] && $capmBetaApplied !== null) {
  $capmAppliedBetaTrace = 'Beta aplicado = promedio de ' . implode(', ', $capmBetaComponents) . ' = ' . $formatRatio($capmBetaApplied);
}
$capmKeTrace = 'Ke = Rf + Beta aplicado x (Rm - Rf) + primas';
if ($capmRfPct !== null && $capmBetaApplied !== null && $capmMarketPremiumPct !== null && $capmPrimasPct !== null && $capmKePct !== null) {
  $capmKeTrace = 'Ke = ' . $formatPct($capmRfPct)
    . ' + ' . $formatRatio($capmBetaApplied)
    . ' x ' . $formatPct($capmMarketPremiumPct)
    . ' + ' . $formatPct($capmPrimasPct)
    . ' = ' . $formatPct($capmKePct);
}
$betaRealUsedLabel = $betaUCalc !== null ? $formatRatio($betaUCalc) : 'N/A';
$betaRealUsedReading = 'Hoy el BetaU realmente usado en el calculo es ' . $betaRealUsedLabel . '.';
if ($betaSourceLabel !== '') {
  $betaRealUsedReading .= ' La referencia documental visible es "' . $betaSourceLabel . '", pero solo manda en el calculo si ese valor fue cargado o sincronizado en el campo beta_u.';
}
$variableCadenceRows = [
  ['label' => 'Rf', 'cadence' => 'Mensual', 'detail' => 'Cambia por mes al consultar/sincronizar el corte historico.'],
  ['label' => 'Rm', 'cadence' => 'Mensual/parcial', 'detail' => 'Se recalcula en cada corte, pero depende de ERP de mercado y no de una serie propia del modulo.'],
  ['label' => 'Beta u', 'cadence' => 'Anual o manual', 'detail' => 'Hoy no cambia por mes. Solo cambia si actualizas o sincronizas el supuesto beta_u.'],
  ['label' => 'Impuesto', 'cadence' => 'Anual o manual', 'detail' => 'Hoy no cambia por mes.'],
  ['label' => 'Prima pais', 'cadence' => 'Manual/parcial', 'detail' => 'Puede variar si reaplicas EMBI/CDS al corte; de lo contrario queda como supuesto guardado.'],
  ['label' => 'Prima tamano', 'cadence' => 'Manual', 'detail' => 'No cambia por mes salvo edicion manual.'],
  ['label' => 'Prima especifica', 'cadence' => 'Manual', 'detail' => 'No cambia por mes salvo edicion manual.'],
  ['label' => 'Deuda (D)', 'cadence' => 'Mensual', 'detail' => 'Ya toma el corte mensual cuando existe informacion 2026 en cuentas_proyeccion_mensual o creditos.'],
  ['label' => 'Patrimonio (E)', 'cadence' => 'Mensual', 'detail' => 'Ya toma el corte mensual cuando existe informacion 2026 en cuentas_proyeccion_mensual.'],
  ['label' => 'Kd', 'cadence' => 'Anual/parcial', 'detail' => 'Hoy sale de creditos del anio o de dato manual; no tiene corte mensual independiente.'],
  ['label' => 'Beta L', 'cadence' => 'Mensual derivado', 'detail' => 'Cambia cuando cambian D/E o impuesto.'],
  ['label' => 'Beta aplicado', 'cadence' => 'Mixto', 'detail' => 'Cambia segun BetaL y segun las betas adicionales cargadas.'],
  ['label' => 'Ke y WACC', 'cadence' => 'Mensual derivado', 'detail' => 'Cambian segun el corte y segun los supuestos activos en ese momento.'],
];
$balanceActivoCalc = isset($metrics['balance_activo_valor']) ? (float)$metrics['balance_activo_valor'] : 0.0;
$balancePasivoCalc = isset($metrics['balance_pasivo_valor']) ? (float)$metrics['balance_pasivo_valor'] : 0.0;
$balancePatrimonioCalc = isset($metrics['balance_patrimonio_valor']) ? (float)$metrics['balance_patrimonio_valor'] : 0.0;
$balanceActivoVarPctCalc = isset($metrics['balance_activo_var_pct']) ? (float)$metrics['balance_activo_var_pct'] : null;
$balancePasivoVarPctCalc = isset($metrics['balance_pasivo_var_pct']) ? (float)$metrics['balance_pasivo_var_pct'] : null;
$balancePatrimonioVarPctCalc = isset($metrics['balance_patrimonio_var_pct']) ? (float)$metrics['balance_patrimonio_var_pct'] : null;
$balanceRatioPasivoActivoPctCalc = isset($metrics['balance_ratio_pasivo_activo_pct']) ? (float)$metrics['balance_ratio_pasivo_activo_pct'] : null;
$balanceRatioPasivoActivoComparePctCalc = isset($metrics['balance_ratio_pasivo_activo_compare_pct']) ? (float)$metrics['balance_ratio_pasivo_activo_compare_pct'] : null;
$balanceRatioPasivoActivoDeltaPpCalc = isset($metrics['balance_ratio_pasivo_activo_delta_pp']) ? (float)$metrics['balance_ratio_pasivo_activo_delta_pp'] : null;
$decisionState = strtolower(trim((string)($metrics['decision_estado'] ?? 'sin_dato')));
$goalStateClass = static function (string $state): string {
  $normalized = strtolower(trim($state));
  if ($normalized === 'verde') {
    return 'success';
  }
  if ($normalized === 'amarillo') {
    return 'warning text-dark';
  }
  if ($normalized === 'rojo') {
    return 'danger';
  }
  return 'secondary';
};
$formatGoalValue = static function ($value, string $unit) use ($formatPct, $formatMoney): string {
  if ($value === null || $value === '') {
    return 'N/A';
  }
  $num = (float)$value;
  $normalizedUnit = strtolower(trim($unit));
  if ($normalizedUnit === 'pct') {
    return $formatPct($num);
  }
  if ($normalizedUnit === 'pp') {
    return number_format($num, 2, ',', '.') . ' pp';
  }
  if ($normalizedUnit === 'cop') {
    return $formatMoney($num);
  }
  if ($normalizedUnit === 'count') {
    return (string)(int)round($num);
  }
  return number_format($num, 2, ',', '.');
};
$decisionBadgeClass = static function (string $state): string {
  $normalized = strtolower(trim($state));
  if ($normalized === 'crea_valor') {
    return 'success';
  }
  if ($normalized === 'apenas_cubre') {
    return 'warning text-dark';
  }
  if ($normalized === 'destruye_valor') {
    return 'danger';
  }
  return 'secondary';
};
$decisionLabel = static function (string $state): string {
  $normalized = strtolower(trim($state));
  if ($normalized === 'crea_valor') {
    return 'Crea valor';
  }
  if ($normalized === 'apenas_cubre') {
    return 'Apenas cubre';
  }
  if ($normalized === 'destruye_valor') {
    return 'Destruye valor';
  }
  return 'Sin dato';
};
$decisionHeadline = 'Sin dato';
if ($decisionState === 'crea_valor') {
  $decisionHeadline = 'Crea valor';
} elseif ($decisionState === 'apenas_cubre') {
  $decisionHeadline = 'En riesgo (apenas cubre)';
} elseif ($decisionState === 'destruye_valor') {
  $decisionHeadline = 'Destruye valor';
}
$waccPctExec = isset($metrics['wacc_pct']) && $metrics['wacc_pct'] !== null ? (float)$metrics['wacc_pct'] : null;
$roaPctExec = isset($metrics['roa_pct']) && $metrics['roa_pct'] !== null ? (float)$metrics['roa_pct'] : null;
$tirPctExec = isset($metrics['tir_pct']) && $metrics['tir_pct'] !== null ? (float)$metrics['tir_pct'] : null;
$evaExec = isset($metrics['eva']) && $metrics['eva'] !== null ? (float)$metrics['eva'] : null;
$execLineRoa = ($roaPctExec !== null && $waccPctExec !== null)
  ? ('ROA vs WACC: ' . $formatPct($roaPctExec) . ' - ' . $formatPct($waccPctExec) . ' = ' . number_format($roaPctExec - $waccPctExec, 2, ',', '.') . ' pp')
  : 'ROA vs WACC: N/D';
$execLineTir = ($tirPctExec !== null && $waccPctExec !== null)
  ? ('TIR vs WACC: ' . $formatPct($tirPctExec) . ' - ' . $formatPct($waccPctExec) . ' = ' . number_format($tirPctExec - $waccPctExec, 2, ',', '.') . ' pp')
  : 'TIR vs WACC: N/D';
$execLineEva = $evaExec !== null ? ('EVA: ' . $formatMoney($evaExec) . ' COP') : 'EVA: N/D';
$execCutDate = $supuestosUpdatedAt !== '' ? $supuestosUpdatedAt : $fechaCapmBase;
$execSource = $apiSourceName !== '' ? $apiSourceName : 'manual';
$execDataYear = $balanceSourceYearCalc > 0 ? $balanceSourceYearCalc : (int)$selectedYear;
$execDataDate = $balanceUpdatedAtCalc !== '' ? $balanceUpdatedAtCalc : $execCutDate;
$execDataDetail = 'Balance/indicadores: ' . ($balanceUpdatedAtCalc !== '' ? $balanceUpdatedAtCalc : 'N/D')
  . ' | Supuestos CAPM: ' . ($supuestosUpdatedAt !== '' ? $supuestosUpdatedAt : 'N/D');
$spreadRoaWaccExec = ($roaPctExec !== null && $waccPctExec !== null) ? ($roaPctExec - $waccPctExec) : null;
$spreadTirWaccExec = ($tirPctExec !== null && $waccPctExec !== null) ? ($tirPctExec - $waccPctExec) : null;
$cardStatusBadge = static function (string $level): string {
  $normalized = strtolower(trim($level));
  if ($normalized === 'bueno') {
    return '<span class="badge text-bg-success">Bueno</span>';
  }
  if ($normalized === 'regular') {
    return '<span class="badge text-bg-warning text-dark">Regular</span>';
  }
  if ($normalized === 'riesgo') {
    return '<span class="badge text-bg-danger">Riesgo</span>';
  }
  return '<span class="badge text-bg-secondary">Sin dato</span>';
};
$betaAplicadoCard = isset($metrics['beta_aplicado']) && $metrics['beta_aplicado'] !== null ? (float)$metrics['beta_aplicado'] : null;
$keAjustadoCard = isset($metrics['ke_capm_pct']) && $metrics['ke_capm_pct'] !== null ? (float)$metrics['ke_capm_pct'] : null;
$kdCard = isset($metrics['kd_pre_tax_pct']) && $metrics['kd_pre_tax_pct'] !== null ? (float)$metrics['kd_pre_tax_pct'] : null;
$ahorroFiscalCard = isset($metrics['ahorro_fiscal_anual_estimado']) && $metrics['ahorro_fiscal_anual_estimado'] !== null ? (float)$metrics['ahorro_fiscal_anual_estimado'] : null;
$betaCardState = $betaAplicadoCard === null ? 'sin_dato' : ($betaAplicadoCard <= 1.00 ? 'bueno' : ($betaAplicadoCard <= 1.30 ? 'regular' : 'riesgo'));
$keCardState = $keAjustadoCard === null ? 'sin_dato' : ($keAjustadoCard <= 12.0 ? 'bueno' : ($keAjustadoCard <= 16.0 ? 'regular' : 'riesgo'));
$kdCardState = $kdCard === null ? 'sin_dato' : ($kdCard <= 12.0 ? 'bueno' : ($kdCard <= 16.0 ? 'regular' : 'riesgo'));
$waccCardState = 'sin_dato';
if ($waccPctExec !== null) {
  $isRisk = ($roaPctExec !== null && $waccPctExec >= $roaPctExec) || ($tirPctExec !== null && $waccPctExec >= $tirPctExec);
  if ($isRisk) {
    $waccCardState = 'riesgo';
  } else {
    $nearRoa = $roaPctExec !== null ? abs($waccPctExec - $roaPctExec) <= 1.0 : false;
    $nearTir = $tirPctExec !== null ? abs($waccPctExec - $tirPctExec) <= 1.0 : false;
    $waccCardState = ($nearRoa || $nearTir) ? 'regular' : 'bueno';
  }
}
$ahorroCardState = $ahorroFiscalCard === null ? 'sin_dato' : ($ahorroFiscalCard > 0 ? 'bueno' : ($ahorroFiscalCard == 0.0 ? 'regular' : 'riesgo'));
$waccAlerts = [];
if ($waccPctExec !== null && $waccPctExec >= 16.0) {
  $waccAlerts[] = ['level' => 'critica', 'title' => 'WACC alto', 'detail' => 'Costo de capital elevado; revisar deuda, tasas y primas de riesgo.'];
}
if ($spreadRoaWaccExec !== null && $spreadRoaWaccExec < 0) {
  $waccAlerts[] = ['level' => 'critica', 'title' => 'ROA por debajo de WACC', 'detail' => 'La operacion no cubre costo de capital.'];
}
if ($spreadTirWaccExec !== null && $spreadTirWaccExec < 0) {
  $waccAlerts[] = ['level' => 'media', 'title' => 'TIR por debajo de WACC', 'detail' => 'Proyectos con rentabilidad insuficiente frente al costo exigido.'];
}
if ($evaExec !== null && $evaExec < 0) {
  $waccAlerts[] = ['level' => 'critica', 'title' => 'EVA negativo', 'detail' => 'Se destruye valor economico en el corte actual.'];
}
if ($waccAlerts === []) {
  $waccAlerts[] = ['level' => 'fortaleza', 'title' => 'Sin alertas criticas', 'detail' => 'El corte actual mantiene equilibrio entre rentabilidad y costo de capital.'];
}
$waccActionPlan = [
  ['horizon' => '30 dias', 'front' => 'Costo de deuda (Kd)', 'owner' => 'Tesoreria', 'action' => 'Renegociar tasa/costos y limpiar creditos caros de corto plazo.'],
  ['horizon' => '60 dias', 'front' => 'Estructura D/E', 'owner' => 'Gerencia financiera', 'action' => 'Ajustar mezcla deuda/patrimonio para reducir WACC sin tension de liquidez.'],
  ['horizon' => '90 dias', 'front' => 'Rentabilidad (ROA/EVA)', 'owner' => 'Operacion + Finanzas', 'action' => 'Priorizar proyectos con TIR > WACC y cerrar brechas de margen operativo.'],
];
$waccTrendRows = isset($waccTrendRows) && is_array($waccTrendRows) ? (array)$waccTrendRows : [];
$waccTrendSummary = isset($waccTrendSummary) && is_array($waccTrendSummary) ? (array)$waccTrendSummary : [];
$monthlyMetricRows = isset($monthlyMetricRows) && is_array($monthlyMetricRows) ? (array)$monthlyMetricRows : [];
$monthlyMetricSummary = isset($monthlyMetricSummary) && is_array($monthlyMetricSummary) ? (array)$monthlyMetricSummary : [];
$trendDebtSourceLabel = static function (string $source, ?int $balanceYear = null): string {
  $normalized = strtolower(trim($source));
  if ($normalized === 'creditos') {
    return 'Creditos';
  }
  if ($normalized === 'balance_pasivo') {
    return 'Balance (Pasivo' . ($balanceYear !== null && $balanceYear > 0 ? ' ' . $balanceYear : '') . ')';
  }
  if ($normalized === 'config_balance') {
    return 'Balance (configurado)';
  }
  return 'Manual';
};
$trendStateBadgeClass = static function (string $state): string {
  $normalized = strtolower(trim($state));
  if ($normalized === 'mejoro') {
    return 'success';
  }
  if ($normalized === 'desmejoro') {
    return 'danger';
  }
  if ($normalized === 'estable') {
    return 'warning text-dark';
  }
  return 'secondary';
};
$monthName = static function (int $month): string {
  $map = [
    1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun',
    7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
  ];
  return $map[$month] ?? ('Mes ' . $month);
};
$extractMonthlySeries = static function (array $rows, string $key): array {
  $out = [];
  foreach ($rows as $row) {
    if (!is_array($row) || !array_key_exists($key, $row) || $row[$key] === null) {
      $out[] = null;
      continue;
    }
    $out[] = (float)$row[$key];
  }
  return $out;
};
$parseInputPct = static function (string $value): float {
  $normalized = str_replace(['.', ','], ['', '.'], trim($value));
  return is_numeric($normalized) ? (float)$normalized : 0.0;
};
$countryRiskEmbiInput = array_key_exists('embi_pct', $_POST)
  ? $parseInputPct((string)$_POST['embi_pct'])
  : (float)$apiEmbiPct;
$countryRiskCdsInput = array_key_exists('cds_pct', $_POST)
  ? $parseInputPct((string)$_POST['cds_pct'])
  : (float)$apiCdsPct;
$countryRiskMethodInput = strtolower(trim((string)($_POST['country_risk_method'] ?? 'promedio')));
if (!in_array($countryRiskMethodInput, ['promedio', 'max', 'embi', 'cds'], true)) {
  $countryRiskMethodInput = 'promedio';
}
$buildSparklineSvg = static function (array $seriesList, array $colors, array $xLabels = [], array $seriesNames = [], int $width = 560, int $height = 220): string {
  $paddingTop = 20;
  $paddingLeft = 44;
  $paddingRight = 12;
  $paddingBottom = 20;
  $all = [];
  foreach ($seriesList as $series) {
    foreach ((array)$series as $value) {
      if ($value === null) {
        continue;
      }
      $all[] = (float)$value;
    }
  }
  if ($all === []) {
    return '<svg viewBox="0 0 ' . $width . ' ' . $height . '" width="100%" height="100%" role="img" aria-label="Sin datos"><text x="10" y="24" fill="#6c757d" font-size="14">Sin datos</text></svg>';
  }
  $min = min($all);
  $max = max($all);
  if (abs($max - $min) < 0.000001) {
    $max = $min + 1.0;
  }
  $len = 0;
  foreach ($seriesList as $series) {
    $len = max($len, count((array)$series));
  }
  if ($len < 2) {
    $len = 2;
  }
  $innerW = max(10, $width - $paddingLeft - $paddingRight);
  $innerH = max(10, $height - $paddingTop - $paddingBottom);
  $mid = $min + (($max - $min) / 2.0);
  $formatLabel = static function (float $value): string {
    $abs = abs($value);
    if ($abs >= 1000000) {
      return number_format($value / 1000000, 1, ',', '.') . 'M';
    }
    if ($abs >= 1000) {
      return number_format($value / 1000, 1, ',', '.') . 'k';
    }
    return number_format($value, 2, ',', '.');
  };
  $svg = '<svg viewBox="0 0 ' . $width . ' ' . $height . '" width="100%" height="100%" role="img" aria-label="Tendencia">';
  $x1 = $paddingLeft;
  $x2 = $width - $paddingRight;
  $yTop = $paddingTop;
  $yMid = $paddingTop + ($innerH / 2.0);
  $yBottom = $height - $paddingBottom;
  $svg .= '<line x1="' . $x1 . '" y1="' . $yBottom . '" x2="' . $x2 . '" y2="' . $yBottom . '" stroke="#dee2e6" stroke-width="1"/>';
  $svg .= '<line x1="' . $x1 . '" y1="' . $yTop . '" x2="' . $x1 . '" y2="' . $yBottom . '" stroke="#dee2e6" stroke-width="1"/>';
  $svg .= '<line x1="' . $x1 . '" y1="' . $yTop . '" x2="' . $x2 . '" y2="' . $yTop . '" stroke="#eef2f7" stroke-width="1"/>';
  $svg .= '<line x1="' . $x1 . '" y1="' . $yMid . '" x2="' . $x2 . '" y2="' . $yMid . '" stroke="#eef2f7" stroke-width="1"/>';
  $svg .= '<text x="2" y="' . ($yTop + 4) . '" fill="#6c757d" font-size="10">' . $formatLabel($max) . '</text>';
  $svg .= '<text x="2" y="' . ($yMid + 4) . '" fill="#6c757d" font-size="10">' . $formatLabel($mid) . '</text>';
  $svg .= '<text x="2" y="' . ($yBottom + 4) . '" fill="#6c757d" font-size="10">' . $formatLabel($min) . '</text>';
  $labelCount = count($xLabels);
  if ($labelCount > 0) {
    $step = $labelCount <= 6 ? 1 : (int)ceil($labelCount / 6);
    for ($i = 0; $i < $labelCount; $i++) {
      if ($i % $step !== 0 && $i !== ($labelCount - 1)) {
        continue;
      }
      $x = $paddingLeft + ($i / max(1, $len - 1)) * $innerW;
      $svg .= '<line x1="' . number_format($x, 2, '.', '') . '" y1="' . ($yBottom - 3) . '" x2="' . number_format($x, 2, '.', '') . '" y2="' . ($yBottom + 3) . '" stroke="#ced4da" stroke-width="1"/>';
      $svg .= '<text x="' . number_format($x - 10, 2, '.', '') . '" y="' . ($yBottom + 14) . '" fill="#6c757d" font-size="10">' . htmlspecialchars((string)$xLabels[$i], ENT_QUOTES, 'UTF-8') . '</text>';
    }
  }
  foreach ($seriesList as $idx => $series) {
    $points = [];
    $lastPoint = null;
    $pointMeta = [];
    foreach ((array)$series as $i => $value) {
      if ($value === null) {
        continue;
      }
      $x = $paddingLeft + ($i / max(1, $len - 1)) * $innerW;
      $y = $paddingTop + (($max - (float)$value) / ($max - $min)) * $innerH;
      $points[] = number_format($x, 2, '.', '') . ',' . number_format($y, 2, '.', '');
      $lastPoint = [$x, $y, (float)$value];
      $pointMeta[] = [$x, $y, (float)$value, $i];
    }
    $color = $colors[$idx] ?? '#0d6efd';
    if (count($points) >= 2) {
      $svg .= '<polyline fill="none" stroke="' . $color . '" stroke-width="2" points="' . implode(' ', $points) . '"/>';
    } elseif (count($points) === 1) {
      [$cx, $cy] = explode(',', $points[0]);
      $svg .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="3.5" fill="' . $color . '"/>';
    }
    foreach ($pointMeta as $meta) {
      [$mx, $my, $mv, $mi] = $meta;
      $seriesLabel = trim((string)($seriesNames[$idx] ?? ('Serie ' . ($idx + 1))));
      $monthLabel = isset($xLabels[$mi]) ? (string)$xLabels[$mi] : ('Mes ' . ((int)$mi + 1));
      $tooltip = $monthLabel . ' | ' . $seriesLabel . ': ' . $formatLabel((float)$mv);
      $svg .= '<circle cx="' . number_format((float)$mx, 2, '.', '') . '" cy="' . number_format((float)$my, 2, '.', '') . '" r="4" fill="' . $color . '" fill-opacity="0.001" stroke="transparent"><title>'
        . htmlspecialchars($tooltip, ENT_QUOTES, 'UTF-8') . '</title></circle>';
    }
    if (is_array($lastPoint) && isset($seriesNames[$idx]) && trim((string)$seriesNames[$idx]) !== '') {
      $labelX = min($x2 - 36, (float)$lastPoint[0] + 6.0);
      $labelY = max($yTop + 10, min($yBottom - 4, (float)$lastPoint[1] - 4.0));
      $svg .= '<text x="' . number_format($labelX, 2, '.', '') . '" y="' . number_format($labelY, 2, '.', '') . '" fill="' . $color . '" font-size="10" font-weight="600">' . htmlspecialchars((string)$seriesNames[$idx], ENT_QUOTES, 'UTF-8') . '</text>';
    }
  }
  $svg .= '</svg>';
  return $svg;
};
$quickSeriesRf = $extractMonthlySeries($monthlyMetricRows, 'rf_pct');
$quickSeriesRm = $extractMonthlySeries($monthlyMetricRows, 'rm_pct');
$quickSeriesWacc = $extractMonthlySeries($monthlyMetricRows, 'wacc_pct');
$quickSeriesDv = $extractMonthlySeries($monthlyMetricRows, 'wd_pct');
$quickSeriesKd = $extractMonthlySeries($monthlyMetricRows, 'kd_pre_tax_pct');
$quickSeriesMarketPremium = $extractMonthlySeries($monthlyMetricRows, 'market_premium_pct');
$quickSeriesBetaU = $extractMonthlySeries($monthlyMetricRows, 'beta_u');
$quickSeriesBetaL = $extractMonthlySeries($monthlyMetricRows, 'beta_l');
$quickSeriesBetaApplied = $extractMonthlySeries($monthlyMetricRows, 'beta_aplicado');
$quickSeriesKe = $extractMonthlySeries($monthlyMetricRows, 'ke_capm_pct');
$quickSeriesKePrimas = $extractMonthlySeries($monthlyMetricRows, 'ke_primas_pct');
$quickSeriesWe = $extractMonthlySeries($monthlyMetricRows, 'we_pct');
$quickSeriesDeRatio = $extractMonthlySeries($monthlyMetricRows, 'de_ratio');
$quickSeriesRoa = $extractMonthlySeries($monthlyMetricRows, 'roa_pct');
$quickSeriesSpreadRoaWacc = $extractMonthlySeries($monthlyMetricRows, 'spread_roa_wacc_pp');
$quickSeriesSpreadTirWacc = $extractMonthlySeries($monthlyMetricRows, 'spread_tir_wacc_pp');
$quickSeriesTir = $extractMonthlySeries($monthlyMetricRows, 'tir_pct');
$quickSeriesEva = $extractMonthlySeries($monthlyMetricRows, 'eva_cop');
$quickSeriesAhorroFiscal = $extractMonthlySeries($monthlyMetricRows, 'ahorro_fiscal_cop');
$quickSeriesDeudaCop = $extractMonthlySeries($monthlyMetricRows, 'deuda_valor_cop');
$quickSeriesPatrimonioCop = $extractMonthlySeries($monthlyMetricRows, 'patrimonio_valor_cop');
$quickSeriesSaldoCreditosCop = $extractMonthlySeries($monthlyMetricRows, 'saldo_creditos_cop');
$quickSeriesRiskCount = $extractMonthlySeries($monthlyMetricRows, 'risk_count');
$quickMonthLabels = [];
foreach ($monthlyMetricRows as $row) {
  $quickMonthLabels[] = $monthName((int)($row['mes'] ?? 0));
}
$quickChartMainSvg = $buildSparklineSvg([$quickSeriesRf, $quickSeriesRm, $quickSeriesWacc], ['#0d6efd', '#198754', '#dc3545'], $quickMonthLabels, ['Rf','Rm','WACC']);
$quickChartDebtSvg = $buildSparklineSvg([$quickSeriesDv, $quickSeriesKd], ['#6f42c1', '#fd7e14'], $quickMonthLabels, ['D/V','Kd']);
$quickChartMarketSvg = $buildSparklineSvg([$quickSeriesRf, $quickSeriesRm, $quickSeriesMarketPremium], ['#0d6efd', '#198754', '#20c997'], $quickMonthLabels, ['Rf','Rm','MRP']);
$quickChartBetaSvg = $buildSparklineSvg([$quickSeriesBetaU, $quickSeriesBetaL, $quickSeriesBetaApplied], ['#6f42c1', '#0dcaf0', '#fd7e14'], $quickMonthLabels, ['BetaU','BetaL','Beta*']);
$quickChartCostSvg = $buildSparklineSvg([$quickSeriesKe, $quickSeriesKd, $quickSeriesWacc, $quickSeriesKePrimas], ['#198754', '#fd7e14', '#dc3545', '#0dcaf0'], $quickMonthLabels, ['Ke','Kd','WACC','Primas']);
$quickChartStructureSvg = $buildSparklineSvg([$quickSeriesDv, $quickSeriesWe, $quickSeriesDeRatio], ['#6f42c1', '#495057', '#ffc107'], $quickMonthLabels, ['D/V','E/V','D/E']);
$quickChartValueSvg = $buildSparklineSvg([$quickSeriesTir, $quickSeriesSpreadRoaWacc, $quickSeriesSpreadTirWacc, $quickSeriesRoa], ['#0d6efd', '#198754', '#dc3545', '#6f42c1'], $quickMonthLabels, ['TIR','ROA-WACC','TIR-WACC','ROA']);
$quickChartCopSvg = $buildSparklineSvg([$quickSeriesDeudaCop, $quickSeriesPatrimonioCop, $quickSeriesSaldoCreditosCop, $quickSeriesEva, $quickSeriesAhorroFiscal], ['#0d6efd', '#198754', '#fd7e14', '#dc3545', '#20c997'], $quickMonthLabels, ['Deuda','Patr.','Creditos','EVA','Escudo']);
$quickChartRiskSvg = $buildSparklineSvg([$quickSeriesRiskCount], ['#dc3545'], $quickMonthLabels, ['Riesgos']);
$sensitivityRows = isset($metrics['sensitivities']) && is_array($metrics['sensitivities']) ? (array)$metrics['sensitivities'] : [];
$stateBadgeClass = static function (string $state): string {
  $normalized = strtolower(trim($state));
  if ($normalized === 'fortaleza') {
    return 'success';
  }
  if ($normalized === 'riesgo') {
    return 'danger';
  }
  return 'warning text-dark';
};
$formatDiagnosticValue = static function (array $item) use ($formatMoney): string {
  $value = isset($item['valor']) ? (float)$item['valor'] : 0.0;
  $unit = strtolower(trim((string)($item['unidad'] ?? '')));
  if ($unit === 'cop') {
    return $formatMoney($value);
  }
  if ($unit === '%') {
    return number_format($value, 2, ',', '.') . '%';
  }
  if ($unit === 'veces') {
    return number_format($value, 2, ',', '.') . 'x';
  }
  if ($unit === 'dias') {
    return number_format($value, 1, ',', '.') . ' dias';
  }
  return number_format($value, 2, ',', '.');
};
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h($title); ?></title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
  <style>
    .formula {
      font-family: Consolas, Monaco, monospace;
      background: #f8f9fa;
      border: 1px solid #e9ecef;
      border-radius: .5rem;
      padding: .5rem .75rem;
      margin: 0;
      font-size: .9rem;
    }

    .metric-label {
      font-size: .85rem;
      color: #6c757d;
    }

    .metric-value {
      font-size: 1.35rem;
      font-weight: 700;
      line-height: 1.2;
    }

    .academy-box {
      border-left: .25rem solid #0d6efd;
      background: #f8fbff;
      padding: .85rem 1rem;
      border-radius: .35rem;
    }

    .help-tip {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 1rem;
      height: 1rem;
      margin-left: .35rem;
      border-radius: 999px;
      background: #0d6efd;
      color: #fff;
      font-size: .7rem;
      font-weight: 700;
      line-height: 1;
      cursor: help;
      vertical-align: middle;
    }

    .chart-wrap {
      position: relative;
      height: 260px;
    }
    .compact-card-header {
      width: 100%;
      border: 0;
      background: #f8f9fa;
      padding: .55rem .75rem;
      text-align: left;
      font-weight: 600;
      border-radius: .375rem;
    }
    .compact-card-header:hover {
      background: #eef2f7;
    }
  </style>
</head>

<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h4 m-0"><?php echo $h($title); ?></h1>
      <div class="d-flex gap-2">
        <a class="btn btn-outline-primary btn-sm" href="<?php echo $h($url('finanzas/analisis')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&income_profile=<?php echo $h($selectedIncomeProfile); ?>">Panel analisis</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/dashboard')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&income_profile=<?php echo $h($selectedIncomeProfile); ?>">Dashboard</a>
      </div>
    </div>

    

    <?php foreach ((array)$messages as $message): ?>
      <div class="alert alert-success"><?php echo $h((string)$message); ?></div>
    <?php endforeach; ?>
    <?php foreach ((array)$errors as $error): ?>
      <div class="alert alert-danger"><?php echo $h((string)$error); ?></div>
    <?php endforeach; ?>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
          <div class="col-md-4">
            <label class="form-label">Area</label>
            <input class="form-control" value="<?php echo $h($selectedAreaName); ?>" disabled>
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
            <div class="form-text">Este modulo queda fijo en Gestion Financiera para mantener trazabilidad consistente.</div>
          </div>
          <div class="col-md-2">
            <label class="form-label">Anio</label>
            <select class="form-select" name="anio">
              <?php foreach ((array)$yearOptions as $year): ?>
                <?php $yearInt = (int)$year; ?>
                <option value="<?php echo $yearInt; ?>" <?php echo $yearInt === (int)$selectedYear ? 'selected' : ''; ?>><?php echo $yearInt; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Mes analisis</label>
            <select class="form-select" name="mes">
              <?php foreach ((array)$monthOptions as $m): ?>
                <option value="<?php echo (int)$m; ?>" <?php echo (int)$m === (int)$selectedMonth ? 'selected' : ''; ?>><?php echo $h($monthName((int)$m)); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Perfil</label>
            <select class="form-select" name="income_profile">
              <option value="niif" <?php echo $selectedIncomeProfile === 'niif' ? 'selected' : ''; ?>>NIIF</option>
              <option value="gerencial" <?php echo $selectedIncomeProfile === 'gerencial' ? 'selected' : ''; ?>>Gerencial</option>
            </select>
            <?php require dirname(__DIR__).'/partials/perfil_consulta.php'; ?>
          </div>
          <div class="col-md-2">
            <input type="hidden" name="tab" value="<?php echo $h($selectedTab); ?>">
            <div class="form-text">Base inicial precargada desde tu archivo <code>wacc version 0.xlsx</code>.</div>
          </div>
          <div class="col-md-2">
            <button class="btn btn-primary w-100">Actualizar</button>
          </div>
        </form>
      </div>
    </div>

    <ul class="nav nav-tabs mb-3">
      <li class="nav-item"><a class="nav-link <?php echo $selectedTab === 'wacc' ? 'active' : ''; ?>" href="<?php echo $h($waccTabHref); ?>">CAPM + WACC</a></li>
      <li class="nav-item"><a class="nav-link <?php echo $selectedTab === 'mm' ? 'active' : ''; ?>" href="<?php echo $h($mmTabHref); ?>">Miller-Modigliani</a></li>
      <li class="nav-item"><a class="nav-link <?php echo $selectedTab === 'creditos' ? 'active' : ''; ?>" href="<?php echo $h($creditTabHref); ?>">Control de creditos</a></li>
    </ul>

    <?php if ($selectedTab === 'wacc'): ?>
      <div class="d-flex justify-content-end mb-2">
        <button id="toggle-compact-wacc" type="button" class="btn btn-outline-secondary btn-sm">Vista compacta: ON</button>
      </div>
      <ul class="nav nav-pills nav-fill mb-3" id="wacc-section-tabs">
        <li class="nav-item"><a class="nav-link active" href="#wacc-sec-contexto" data-tab-target="wacc-sec-contexto">Contexto</a></li>
        <li class="nav-item"><a class="nav-link" href="#wacc-sec-supuestos" data-tab-target="wacc-sec-supuestos">Supuestos CAPM</a></li>
        <li class="nav-item"><a class="nav-link" href="#wacc-sec-supuestos" data-tab-target="wacc-sec-supuestos" data-focus-id="wacc-sec-graficas">Graficas</a></li>
        <li class="nav-item"><a class="nav-link" href="#wacc-sec-diagnostico" data-tab-target="wacc-sec-diagnostico">Diagnostico</a></li>
        <li class="nav-item"><a class="nav-link" href="#wacc-sec-estrategia" data-tab-target="wacc-sec-estrategia">Estrategia</a></li>
        <li class="nav-item"><a class="nav-link" href="#wacc-sec-trazabilidad" data-tab-target="wacc-sec-trazabilidad">Trazabilidad</a></li>
      </ul>
      <div class="alert alert-light border mb-3 small">
        <strong>Que busca cada bloque:</strong>
        Contexto valida definiciones/fuentes/fechas;
        Supuestos CAPM captura y calcula Ke-WACC;
        Graficas muestra tendencia mensual del corte;
        Diagnostico resume riesgos y prioridades;
        Estrategia define ruta 30/60/90 y metas;
        Trazabilidad audita formulas y consistencia.
      </div>
      <div id="wacc-cards-container">
      <div id="wacc-sec-contexto" class="card shadow-sm mb-3">
        <div class="card-body">
          <div class="accordion" id="accordion-teoria-superior">
            <div class="accordion-item">
              <h2 class="accordion-header" id="teoria-superior-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#teoria-superior-body" aria-expanded="false" aria-controls="teoria-superior-body">
                  Teoria y trazabilidad de datos (formula, fuente y fecha)
                </button>
              </h2>
              <div id="teoria-superior-body" class="accordion-collapse collapse" aria-labelledby="teoria-superior-heading" data-bs-parent="#accordion-teoria-superior">
                <div class="accordion-body">
                  <div class="small text-muted mb-2">
                    Esta tabla explica en lenguaje simple: que significa cada variable, como se calcula, de donde sale y cuando se actualizo.
                  </div>
                  <div class="table-responsive">
                    <table class="table table-sm align-middle mb-2">
                      <thead>
                        <tr>
                          <th>Variable</th>
                          <th>Definicion simple</th>
                          <th>Formula</th>
                          <th>Valor actual</th>
                          <th>Fuente</th>
                          <th>Fecha actualizacion</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr>
                          <td>Rf</td>
                          <td>Tasa libre de riesgo.</td>
                          <td>Dato de entrada</td>
                          <td><?php echo $formatPct((float)($supuestos['rf_pct'] ?? 0.0)); ?></td>
                          <td><?php echo $h($apiCoreSourceText); ?></td>
                          <td><?php echo $h($fechaCapmBase); ?></td>
                        </tr>
                        <tr>
                          <td>Rm</td>
                          <td>Rendimiento esperado del mercado.</td>
                          <td>Dato de entrada</td>
                          <td><?php echo $formatPct((float)($supuestos['rm_pct'] ?? 0.0)); ?></td>
                          <td><?php echo $h($apiCoreSourceText); ?></td>
                          <td><?php echo $h($fechaCapmBase); ?></td>
                        </tr>
                        <tr>
                          <td>Beta u</td>
                          <td>Sensibilidad del negocio al mercado sin deuda.</td>
                          <td>Dato de entrada</td>
                          <td><?php echo $formatRatio((float)($supuestos['beta_u'] ?? 0.0)); ?></td>
                          <td>
                            <?php echo $h($apiCoreSourceText); ?> / criterio analista |
                            <a href="<?php echo $h($betaSourceUrl); ?>" target="_blank" rel="noopener"><?php echo $h($betaSourceLabel); ?></a>
                          </td>
                          <td><?php echo $h($betaSourceDate !== '' ? $betaSourceDate : $fechaCapmBase); ?></td>
                        </tr>
                        <tr>
                          <td>Prima mercado</td>
                          <td>Diferencia entre mercado y tasa libre de riesgo.</td>
                          <td><code>Rm - Rf</code></td>
                          <td><?php echo $formatPct(isset($metrics['market_premium_pct']) ? (float)$metrics['market_premium_pct'] : null); ?></td>
                          <td>Calculado por el modulo</td>
                          <td><?php echo $h($fechaCapmBase); ?></td>
                        </tr>
                        <tr>
                          <td>Primas CAPM (total)</td>
                          <td>Suma de ajustes por riesgo pais, tamano y riesgo especifico.</td>
                          <td><code>Prima_pais + Prima_tamano + Prima_especifica</code></td>
                          <td>
                            <?php echo $formatPct(isset($metrics['ke_primas_pct']) ? (float)$metrics['ke_primas_pct'] : null); ?>
                            <div class="small text-muted">
                              Pais: <?php echo $formatPct((float)($supuestos['prima_pais_pct'] ?? 0.0)); ?> |
                              Tamano: <?php echo $formatPct((float)($supuestos['prima_tamano_pct'] ?? 0.0)); ?> |
                              Especifica: <?php echo $formatPct((float)($supuestos['prima_especifica_pct'] ?? 0.0)); ?>
                            </div>
                          </td>
                          <td>
                            Prima pais: finanzas_wacc_supuestos.prima_pais_pct (si aplicas EMBI/CDS, sale de ese calculo).<br>
                            Prima tamano: finanzas_wacc_supuestos.prima_tamano_pct (criterio analista).<br>
                            Prima especifica: finanzas_wacc_supuestos.prima_especifica_pct (criterio analista).
                          </td>
                          <td><?php echo $h($fechaSupuestosModelo); ?></td>
                        </tr>
                        <tr>
                          <td>Ke CAPM</td>
                          <td>Costo del patrimonio exigido por accionistas.</td>
                          <td><code>Ke = Rf + Beta x (Rm - Rf) + primas</code></td>
                          <td><?php echo $formatPct(isset($metrics['ke_capm_pct']) ? (float)$metrics['ke_capm_pct'] : null); ?></td>
                          <td>Calculado por el modulo</td>
                          <td><?php echo $h($fechaCapmBase); ?></td>
                        </tr>
                        <tr>
                          <td>Kd</td>
                          <td>Costo de la deuda antes de impuestos.</td>
                          <td><?php echo $usarSaldoCreditosCalc ? 'Promedio ponderado de creditos' : 'Dato de entrada manual'; ?></td>
                          <td><?php echo $formatPct(isset($metrics['kd_pre_tax_pct']) ? (float)$metrics['kd_pre_tax_pct'] : null); ?></td>
                          <td><?php echo $usarSaldoCreditosCalc ? 'finanzas_wacc_creditos (saldos y tasas)' : 'finanzas_wacc_supuestos.kd_manual_pct'; ?></td>
                          <td><?php echo $h($usarSaldoCreditosCalc ? ($creditosUpdatedAt !== '' ? $creditosUpdatedAt : 'N/D') : $fechaSupuestosModelo); ?></td>
                        </tr>
                        <tr>
                          <td>Deuda (D)</td>
                          <td>Monto de deuda usado en WACC.</td>
                          <td>Dato de entrada / suma creditos</td>
                          <td><?php echo $h($formatMoney($deudaAplicadaCalc)); ?> COP</td>
                          <td><?php echo $h($fuenteDeudaTabla); ?></td>
                          <td><?php echo $h($fechaDeudaFuente); ?></td>
                        </tr>
                        <tr>
                          <td>Patrimonio (E)</td>
                          <td>Valor base de equity.</td>
                          <td>Dato de entrada</td>
                          <td><?php echo $h($formatMoney($patrimonioAplicadoCalc)); ?> COP</td>
                          <td><?php echo $h($fuentePatrimonioTabla); ?></td>
                          <td><?php echo $h($fechaPatrimonioFuente); ?></td>
                        </tr>
                        <tr>
                          <td>Balance enlazado</td>
                          <td>Activo, Pasivo y Patrimonio para empresa en marcha.</td>
                          <td>Lectura de estados por anio</td>
                          <td>
                            <?php if ($balanceDisponibleCalc): ?>
                              <?php echo 'Activo ' . $h($formatMoney($balanceActivoCalc)) . ' | Pasivo ' . $h($formatMoney($balancePasivoCalc)) . ' | Patrimonio ' . $h($formatMoney($balancePatrimonioCalc)); ?>
                            <?php else: ?>
                              No disponible para este corte.
                            <?php endif; ?>
                          </td>
                          <td>
                            <?php if ($balanceDisponibleCalc): ?>
                              <?php echo $h($balanceSourceLabelCalc !== '' ? $balanceSourceLabelCalc : 'Sin etiqueta de fuente'); ?>
                            <?php else: ?>
                              Sin enlace activo
                            <?php endif; ?>
                          </td>
                          <td><?php echo $h($balanceUpdatedAtCalc !== '' ? $balanceUpdatedAtCalc : 'N/D'); ?></td>
                        </tr>
                        <tr>
                          <td>WACC</td>
                          <td>Costo promedio ponderado de financiar la empresa.</td>
                          <td><code>(E/V x Ke) + (D/V x Kd x (1 - T))</code></td>
                          <td><?php echo $formatPct(isset($metrics['wacc_pct']) ? (float)$metrics['wacc_pct'] : null); ?></td>
                          <td>Calculado por el modulo</td>
                          <td><?php echo $h($supuestosUpdatedAt !== '' ? $supuestosUpdatedAt : $fechaCapmBase); ?></td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                  <div class="small text-muted">
                    Referencias metodologicas: Sharpe (1964), Lintner (1965), Modigliani y Miller (1958, 1963), Damodaran.
                  </div>
                  <div class="mt-3">
                    <h3 class="h6 mb-2">Matriz oficial de fuentes (que sale de BD/API/manual)</h3>
                    <div class="table-responsive">
                      <table class="table table-sm align-middle mb-2">
                        <thead>
                          <tr>
                            <th>Dato</th>
                            <th>Valor actual</th>
                            <th>Fuente operativa</th>
                            <th>Manual permitido</th>
                            <th>Politica</th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr>
                            <td>Rf</td>
                            <td><?php echo $formatPct((float)($supuestos['rf_pct'] ?? 0.0)); ?></td>
                            <td><?php echo $h($apiCoreSourceText); ?></td>
                            <td>Si (respaldo)</td>
                            <td>Preferir API; usar manual solo como respaldo temporal.</td>
                          </tr>
                          <tr>
                            <td>Rm</td>
                            <td><?php echo $formatPct((float)($supuestos['rm_pct'] ?? 0.0)); ?></td>
                            <td><?php echo $h($apiCoreSourceText); ?></td>
                            <td>Si (respaldo)</td>
                            <td>Preferir API/mercado; validar relacion con ERP.</td>
                          </tr>
                          <tr>
                            <td>Beta u</td>
                            <td><?php echo $formatRatio((float)($supuestos['beta_u'] ?? 0.0)); ?></td>
                            <td><?php echo $h($apiCoreSourceText); ?> + <?php echo $h($betaSourceLabel); ?></td>
                            <td>Si (respaldo)</td>
                            <td>Preferir Damodaran/sector via API; documentar fecha del corte.</td>
                          </tr>
                          <tr>
                            <td>Kd</td>
                            <td><?php echo $formatPct(isset($metrics['kd_pre_tax_pct']) ? (float)$metrics['kd_pre_tax_pct'] : null); ?></td>
                            <td><?php echo $usarSaldoCreditosCalc ? 'finanzas_wacc_creditos (ponderado por saldo)' : 'finanzas_wacc_supuestos.kd_manual_pct'; ?></td>
                            <td>Si (si no hay creditos)</td>
                            <td>Priorizar creditos reales; manual solo si no hay cartera de deuda cargada.</td>
                          </tr>
                          <tr>
                            <td>Deuda y Patrimonio</td>
                            <td>D: <?php echo $h($formatMoney($deudaAplicadaCalc)); ?> | E: <?php echo $h($formatMoney($patrimonioAplicadoCalc)); ?></td>
                            <td><?php echo $h($deudaFuenteTexto); ?> / <?php echo $h($patrimonioFuenteTexto); ?></td>
                            <td>Si (respaldo)</td>
                            <td>Priorizar estados financieros enlazados del corte seleccionado.</td>
                          </tr>
                          <tr>
                            <td>WACC</td>
                            <td><?php echo $formatPct(isset($metrics['wacc_pct']) ? (float)$metrics['wacc_pct'] : null); ?></td>
                            <td>Calculado por el modulo</td>
                            <td>No aplica</td>
                            <td>Resultado derivado, depende de consistencia de todas las fuentes anteriores.</td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  </div>
                  <div class="mt-3">
                    <h3 class="h6 mb-2">Comportamiento mensual 2026</h3>
                    <div class="small text-muted mb-2">
                      <strong>Beta real usado hoy:</strong> <?php echo $h($betaRealUsedReading); ?>
                    </div>
                    <div class="table-responsive">
                      <table class="table table-sm align-middle mb-0">
                        <thead>
                          <tr>
                            <th>Variable</th>
                            <th>Como se comporta en 2026</th>
                            <th>Lectura practica</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($variableCadenceRows as $cadenceRow): ?>
                            <tr>
                              <td><?php echo $h((string)$cadenceRow['label']); ?></td>
                              <td><?php echo $h((string)$cadenceRow['cadence']); ?></td>
                              <td><?php echo $h((string)$cadenceRow['detail']); ?></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                  <div class="accordion mt-3" id="accordion-academia">
                    <div class="accordion-item">
                      <h2 class="accordion-header" id="academia-heading">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#academia-body" aria-expanded="false" aria-controls="academia-body">
                          Academia: diccionario tecnico del analista (Sigla | English | Que mide | Donde se usa)
                        </button>
                      </h2>
                      <div id="academia-body" class="accordion-collapse collapse" aria-labelledby="academia-heading" data-bs-parent="#accordion-academia">
                        <div class="accordion-body">
                          <div class="table-responsive">
                            <table class="table table-sm align-middle mb-2">
                              <thead>
                                <tr>
                                  <th>Sigla</th>
                                  <th>English</th>
                                  <th>Que mide (definicion practica)</th>
                                  <th>Donde se usa</th>
                                </tr>
                              </thead>
                              <tbody>
                                <tr><td>Rf</td><td>Risk-free Rate</td><td>Tasa base sin riesgo de default (referencia minima exigida).</td><td>CAPM: <code>Ke = Rf + Beta x (Rm - Rf) + primas</code></td></tr>
                                <tr><td>Rm</td><td>Expected Market Return</td><td>Retorno esperado del mercado accionario.</td><td>CAPM: termino <code>(Rm - Rf)</code> (market risk premium).</td></tr>
                                <tr><td>ERP</td><td>Equity Risk Premium</td><td>Prima exigida por invertir en acciones sobre Rf.</td><td>Practica: <code>Rm = Rf + ERP</code>.</td></tr>
                                <tr><td>BetaU</td><td>Unlevered Beta</td><td>Riesgo del negocio sin efecto de deuda (riesgo operativo puro).</td><td>Reapalancamiento: base para calcular <code>BetaL</code>.</td></tr>
                                <tr><td>BetaL</td><td>Levered Beta</td><td>Beta con estructura de capital; incorpora deuda.</td><td><code>BetaL = BetaU x (1 + (1-T) x D/E)</code>.</td></tr>
                                <tr><td>Ke</td><td>Cost of Equity</td><td>Costo del patrimonio; retorno minimo exigido por accionistas.</td><td>Componente de WACC: <code>WACC = Ke x E/V + Kd x (1-T) x D/V</code>.</td></tr>
                                <tr><td>Kd</td><td>Cost of Debt</td><td>Costo financiero promedio de la deuda.</td><td>WACC: entra ajustado por impuestos <code>Kd x (1-T)</code>.</td></tr>
                                <tr><td>D/V</td><td>Debt to Value</td><td>Peso de la deuda dentro del valor total.</td><td>Ponderador del costo de deuda en WACC.</td></tr>
                                <tr><td>E/V</td><td>Equity to Value</td><td>Peso del patrimonio dentro del valor total.</td><td>Ponderador del costo de equity en WACC.</td></tr>
                                <tr><td>WACC</td><td>Weighted Average Cost of Capital</td><td>Tasa minima integral que debe superar un proyecto para crear valor.</td><td>Tasa de descuento para evaluar EVA, TIR, VPN y spread de rentabilidad.</td></tr>
                                <tr><td>EMBI</td><td>Emerging Markets Bond Index</td><td>Spread soberano vs U.S. Treasuries; proxy de riesgo pais por bonos.</td><td>Country Risk Premium (CRP) en CAPM/WACC.</td></tr>
                                <tr><td>CDS</td><td>Credit Default Swap</td><td>Costo de asegurar incumplimiento soberano.</td><td>Alternativa o validacion de CRP frente a EMBI.</td></tr>
                                <tr><td>ROA</td><td>Return on Assets</td><td>Rentabilidad operativa/contable sobre activos.</td><td>Comparacion ejecutiva: <code>ROA - WACC</code>.</td></tr>
                                <tr><td>TIR</td><td>Internal Rate of Return (IRR)</td><td>Tasa de retorno esperada del proyecto/cartera.</td><td>Decision: <code>TIR &gt; WACC</code> para crear valor.</td></tr>
                                <tr><td>EVA</td><td>Economic Value Added</td><td>Utilidad economica despues de cubrir costo de capital.</td><td>Lectura: <code>EVA = NOPAT - (WACC x Capital invertido)</code>.</td></tr>
                              </tbody>
                            </table>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
            <div>
              <h2 class="h6 mb-1">Supuestos del modelo (area/anio)</h2>
              <div class="small text-muted">
                API: <?php echo $h($apiSource); ?> | Auto-sync: <?php echo $apiAutoSync ? 'Activo' : 'Inactivo'; ?>
              </div>
              <?php if ($apiLastMessage !== ''): ?>
                <div class="small text-muted">
                  <?php echo $h($apiLastMode === 'auto' ? 'Ultima sincronizacion automatica: ' : 'Ultima sincronizacion manual: '); ?>
                  <?php echo $h($apiLastMessage); ?>
                </div>
              <?php endif; ?>
            </div>
            <form method="post" class="d-inline" data-ajax-submit="wacc-api" data-ajax-label="Actualizar desde API">
              <input type="hidden" name="action" value="sync_supuestos_api">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
              <input type="hidden" name="tab" value="wacc">
              <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
              <button class="btn btn-outline-success btn-sm" <?php echo !$apiConfigured ? 'disabled' : ''; ?>>
                Actualizar desde API
              </button>
            </form>
          </div>
          <?php if ($canCopyPreviousCredits): ?>
            <div class="alert alert-info d-flex justify-content-between align-items-center mb-3">
              <div class="small">
                Este anio no tiene creditos cargados. Puedes copiar base desde <?php echo (int)$latestPreviousCreditYear; ?> para usar saldos reales en WACC.
              </div>
              <form method="post" class="m-0">
                <input type="hidden" name="action" value="copy_creditos_prev_year">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="tab" value="wacc">
              <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
                <button class="btn btn-outline-primary btn-sm">Copiar creditos</button>
              </form>
            </div>
          <?php endif; ?>

          <div class="border rounded p-3 mb-3 bg-light">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
              <div>
                <div class="fw-semibold small mb-1">Actualizacion practica de Rf y Rm (fuentes y significado)</div>
                <div class="small text-muted">
                  1) Actualiza <strong>Rf</strong> con TES cero cupon COP 10 anios (BanRep).
                  2) Define <strong>ERP</strong> global (Equity Risk Premium).
                  3) Boton aplica: <code>Rm = Rf + ERP</code>.
                </div>
                <div class="small mt-2">
                  <strong>Damodaran:</strong> Aswath Damodaran (NYU Stern), referente global en valoracion. Sus tablas se usan para ERP y betas sectoriales.
                </div>
                <div class="small">
                  <strong>ERP (Equity Risk Premium):</strong> prima exigida por invertir en acciones sobre la tasa libre de riesgo. En este modulo, aproxima el componente <code>(Rm - Rf)</code> del CAPM.
                </div>
                <div class="small">
                  <strong>Lectura rapida:</strong> si sube ERP, sube Rm, sube Ke y normalmente sube WACC.
                </div>
                <div class="d-flex flex-wrap gap-2 mt-2">
                  <a class="btn btn-outline-secondary btn-sm" href="https://totoro.banrep.gov.co/estadisticas-economicas/" target="_blank" rel="noopener">BanRep TES (Rf)</a>
                  <a class="btn btn-outline-secondary btn-sm" href="https://pages.stern.nyu.edu/~adamodar/New_Home_Page/home.htm" target="_blank" rel="noopener">Damodaran ERP (Equity Risk Premium)</a>
                  <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($betaSourceUrl); ?>" target="_blank" rel="noopener">Damodaran Betas by Sector</a>
                  <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($apiJsonHref); ?>" target="_blank" rel="noopener">Ver JSON API interna</a>
                </div>
                <div class="small text-muted mt-2">
                  Si no tienes TES 10Y a mano, usa sincronizacion rapida desde BanRep (IBR overnight) como referencia temporal de Rf.
                </div>
                <div class="small mt-2">
                  <strong>Trazabilidad de fechas:</strong>
                  Rf/mercado: <?php echo $h($fechaRfReferencia); ?> |
                  Beta (Damodaran): <?php echo $h($fechaBetaReferencia); ?> |
                  API interna: <?php echo $h($fechaApiInterna); ?> |
                  Supuestos modelo: <?php echo $h($fechaSupuestosModelo); ?>
                </div>
                <?php if ($apiHistoricalCutApplied): ?>
                  <div class="small text-success mt-2">
                    Corte historico activo: el modulo ya esta leyendo el corte <strong><?php echo $h($selectedCutLabel); ?></strong> con historico interno cuando existe dato mensual o, si falta el mes exacto, con el ultimo dato disponible menor o igual al corte.
                  </div>
                <?php elseif ($apiIsFutureVsCut): ?>
                  <div class="small text-warning mt-2">
                    Nota didactica: el corte seleccionado es <strong><?php echo $h($selectedCutLabel); ?></strong>, pero la fuente sincronizada guardada corresponde a una consulta vigente registrada en <strong><?php echo $h($apiSourceUpdated); ?></strong>. Si quieres evitar mezclar cortes, usa <strong>Traer variables desde API</strong> y el sistema tomara el historico mensual interno para el mes seleccionado cuando exista.
                  </div>
                <?php endif; ?>
              </div>
              <div class="d-flex flex-column align-items-end gap-2">
                <form method="post" class="d-inline" data-ajax-submit="wacc-api" data-ajax-label="Traer Rf BanRep">
                  <input type="hidden" name="action" value="sync_rf_banrep_ibr">
                  <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                  <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                  <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                  <input type="hidden" name="tab" value="wacc">
              <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
                  <button class="btn btn-outline-success btn-sm">Traer Rf BanRep (IBR)</button>
                </form>
                <form method="post" class="d-inline" data-ajax-submit="wacc-api" data-ajax-label="Traer variables desde API">
                  <input type="hidden" name="action" value="sync_supuestos_api">
                  <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                  <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                  <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                  <input type="hidden" name="tab" value="wacc">
                  <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
                  <button class="btn btn-outline-primary btn-sm" <?php echo !$apiConfigured ? 'disabled' : ''; ?>>Traer variables desde API</button>
                </form>
                <form method="post" class="d-flex align-items-end gap-2" data-ajax-submit="wacc-api" data-ajax-label="Aplicar prima país">
                  <input type="hidden" name="action" value="apply_practical_rf_rm">
                  <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                  <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                  <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                  <input type="hidden" name="tab" value="wacc">
              <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
                  <div>
                    <label class="form-label form-label-sm mb-1">
                      ERP global (%)
                      <?php echo $tip('Referencia sugerida: ERP implicito de Damodaran (Trailing 12m). Puedes ajustarlo segun politica interna.'); ?>
                    </label>
                    <input class="form-control form-control-sm" style="width:120px" type="text" name="erp_global_ref_pct" value="<?php echo $h($formatInput($practicalErpGlobalPct, 2)); ?>">
                  </div>
                  <button class="btn btn-outline-primary btn-sm">Aplicar referencia</button>
                </form>
                <form method="post" class="d-flex align-items-end gap-2">
                  <input type="hidden" name="action" value="apply_country_risk">
                  <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                  <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                  <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                  <input type="hidden" name="tab" value="wacc">
                  <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
                  <div>
                    <label class="form-label form-label-sm mb-1">EMBI (%)</label>
                    <input class="form-control form-control-sm" style="width:90px" type="text" name="embi_pct" value="<?php echo $h($formatInput($countryRiskEmbiInput, 2)); ?>">
                  </div>
                  <div>
                    <label class="form-label form-label-sm mb-1">CDS (%)</label>
                    <input class="form-control form-control-sm" style="width:90px" type="text" name="cds_pct" value="<?php echo $h($formatInput($countryRiskCdsInput, 2)); ?>">
                  </div>
                  <div>
                    <label class="form-label form-label-sm mb-1">Metodo CRP</label>
                    <select class="form-select form-select-sm" name="country_risk_method" style="width:130px">
                      <option value="promedio" <?php echo $countryRiskMethodInput === 'promedio' ? 'selected' : ''; ?>>Promedio</option>
                      <option value="max" <?php echo $countryRiskMethodInput === 'max' ? 'selected' : ''; ?>>Maximo</option>
                      <option value="embi" <?php echo $countryRiskMethodInput === 'embi' ? 'selected' : ''; ?>>Solo EMBI</option>
                      <option value="cds" <?php echo $countryRiskMethodInput === 'cds' ? 'selected' : ''; ?>>Solo CDS</option>
                    </select>
                  </div>
                  <button class="btn btn-outline-warning btn-sm">Aplicar a prima pais</button>
                </form>
                <div class="small text-muted text-end">
                  EMBI API: <span data-sync-field="api_embi_pct_display"><?php echo $apiEmbiPct > 0 ? $formatPct($apiEmbiPct) : 'N/D'; ?></span>
                  <?php if ($apiEmbiFuente !== ''): ?> | fuente: <?php echo $h($apiEmbiFuente); ?><?php endif; ?>
                  <?php if ($apiEmbiUpdatedAt !== ''): ?> | fecha: <?php echo $h($apiEmbiUpdatedAt); ?><?php endif; ?>
                  <br>
                  CDS API: <span data-sync-field="api_cds_pct_display"><?php echo $apiCdsPct > 0 ? $formatPct($apiCdsPct) : 'N/D'; ?></span>
                  <?php if ($apiCdsFuente !== ''): ?> | fuente: <?php echo $h($apiCdsFuente); ?><?php endif; ?>
                  <?php if ($apiCdsUpdatedAt !== ''): ?> | fecha: <?php echo $h($apiCdsUpdatedAt); ?><?php endif; ?>
                </div>
                <div class="small text-muted text-end">
                  Prima pais actual en CAPM: <span data-sync-field="prima_pais_pct_display"><?php echo $formatPct((float)($supuestos['prima_pais_pct'] ?? 0.0)); ?></span><br>
                  Beta actual (API/BD): <span data-sync-field="beta_u_display"><?php echo $formatRatio((float)($supuestos['beta_u'] ?? 0.0)); ?></span> |
                  Fecha beta: <?php echo $h($betaSourceDate !== '' ? $betaSourceDate : 'N/D'); ?>
                </div>
              </div>
            </div>
          </div>

          <div class="border rounded p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <div id="wacc-sec-graficas" class="fw-semibold small">Graficas rapidas (tendencia mensual)</div>
              <span class="small text-muted">Corte: <?php echo $h($monthName((int)$selectedMonth)); ?> <?php echo (int)$selectedYear; ?> | Lectura visual sin scroll largo</span>
            </div>
            <div class="row g-3">
              <div class="col-md-6">
                <div class="small text-muted mb-1">Rf, Rm y WACC</div>
                <div class="chart-wrap"><?php echo $quickChartMainSvg; ?></div>
                <div class="small text-muted mt-1">
                  <span style="display:inline-block;width:10px;height:10px;background:#16a34a;border-radius:2px;margin-right:4px;"></span> Rf (Risk-free rate)
                  |
                  <span style="display:inline-block;width:10px;height:10px;background:#2563eb;border-radius:2px;margin-right:4px;"></span> Rm (Market return)
                  |
                  <span style="display:inline-block;width:10px;height:10px;background:#e11d48;border-radius:2px;margin-right:4px;"></span> WACC
                </div>
              </div>
              <div class="col-md-6">
                <div class="small text-muted mb-1">D/V y Kd</div>
                <div class="chart-wrap"><?php echo $quickChartDebtSvg; ?></div>
                <div class="small text-muted mt-1">
                  <span style="display:inline-block;width:10px;height:10px;background:#7c3aed;border-radius:2px;margin-right:4px;"></span> D/V (Debt to Value)
                  |
                  <span style="display:inline-block;width:10px;height:10px;background:#f97316;border-radius:2px;margin-right:4px;"></span> Kd (Cost of debt)
                </div>
              </div>
            </div>
          </div>

          <div class="accordion mb-3" id="accordion-graficas-completas">
            <div class="accordion-item">
              <h2 class="accordion-header" id="graficas-completas-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#graficas-completas-body" aria-expanded="false" aria-controls="graficas-completas-body">
                  Comportamiento completo por consultas (todos los indicadores conectados)
                </button>
              </h2>
              <div id="graficas-completas-body" class="accordion-collapse collapse" aria-labelledby="graficas-completas-heading" data-bs-parent="#accordion-graficas-completas">
                <div class="accordion-body">
                  <?php if ($monthlyMetricRows === []): ?>
                    <div class="small text-muted">Sin datos mensuales aun para construir comportamiento completo.</div>
                  <?php else: ?>
                    <div class="row g-3">
                      <div class="col-md-6">
                        <div class="small text-muted mb-1">Mercado: Rf, Rm, prima de mercado</div>
                        <div class="chart-wrap"><?php echo $quickChartMarketSvg; ?></div>
                        <div class="small text-muted mt-1">Rf = base sin riesgo | Rm = retorno de mercado | Prima mercado = <code>Rm - Rf</code></div>
                      </div>
                      <div class="col-md-6">
                        <div class="small text-muted mb-1">Riesgo: BetaU, BetaL, beta aplicado</div>
                        <div class="chart-wrap"><?php echo $quickChartBetaSvg; ?></div>
                        <div class="small text-muted mt-1">BetaU = operativo puro | BetaL = con deuda | Beta aplicado = beta final para CAPM</div>
                      </div>
                      <div class="col-md-6">
                        <div class="small text-muted mb-1">Costo de capital: Ke, Kd, WACC y primas</div>
                        <div class="chart-wrap"><?php echo $quickChartCostSvg; ?></div>
                      </div>
                      <div class="col-md-6">
                        <div class="small text-muted mb-1">Estructura: D/V, E/V, D/E</div>
                        <div class="chart-wrap"><?php echo $quickChartStructureSvg; ?></div>
                      </div>
                      <div class="col-md-6">
                        <div class="small text-muted mb-1">Valor: TIR, ROA, spreads</div>
                        <div class="chart-wrap"><?php echo $quickChartValueSvg; ?></div>
                      </div>
                      <div class="col-md-6">
                        <div class="small text-muted mb-1">Montos: Deuda, Patrimonio, Saldo creditos, EVA, Ahorro fiscal</div>
                        <div class="chart-wrap"><?php echo $quickChartCopSvg; ?></div>
                      </div>
                      <div class="col-md-6">
                        <div class="small text-muted mb-1">Riesgos del diagnostico (conteo mensual)</div>
                        <div class="chart-wrap"><?php echo $quickChartRiskSvg; ?></div>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>

            <form method="post" class="row g-3" data-ajax-submit="wacc-api" data-ajax-label="Guardar supuestos">
            <input type="hidden" name="action" value="save_supuestos">
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
            <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
            <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
            <input type="hidden" name="tab" value="wacc">
              <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">

            <div class="col-12">
              <div class="academy-box small mb-1">
                <strong>Objetivo practico:</strong> usa estos supuestos para estimar costo de capital, decidir si un proyecto crea valor y cuantificar el beneficio del escudo fiscal.
              </div>
              <div class="small text-muted mt-2">
                No sabes por donde empezar? Sigue esto: 1) Rf, Rm, Beta u e Impuesto. 2) Deuda y Patrimonio. 3) Guardar supuestos. 4) Revisar WACC, semaforo y metas 2026-2028.
              </div>
            </div>

            <div class="col-12">
              <div class="accordion" id="accordion-utilidad-practica">
                <div class="accordion-item">
                  <h2 class="accordion-header" id="utilidad-practica-heading">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#utilidad-practica-body" aria-expanded="false" aria-controls="utilidad-practica-body">
                      Utilidad practica: que haces con esta informacion?
                    </button>
                  </h2>
                  <div id="utilidad-practica-body" class="accordion-collapse collapse" aria-labelledby="utilidad-practica-heading" data-bs-parent="#accordion-utilidad-practica">
                    <div class="accordion-body small">
                      <div class="mb-2"><strong>1) Definir costo de capital real:</strong> con Rf, Rm, Beta, deuda y patrimonio obtienes Ke y WACC.</div>
                      <div class="mb-2"><strong>2) Tomar decisiones de gestion:</strong> compara ROA y EVA contra WACC para saber si la empresa crea valor economico.</div>
                      <div class="mb-2"><strong>3) Alinear metas de accionistas:</strong> ajusta metas 2026-2028 y revisa semaforos para priorizar acciones de Finanzas, Tesoreria y Gerencia.</div>
                      <div><strong>4) Ruta mensual:</strong> actualiza supuestos, guarda, revisa semaforo y ejecuta acciones sobre costo de deuda, estructura de capital y rentabilidad.</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-12">
              <ul class="nav nav-tabs mb-3" id="tabs-bloques-modelo" role="tablist">
                <li class="nav-item" role="presentation">
                  <button class="nav-link active" id="tab-bloque-capm" data-bs-toggle="tab" data-bs-target="#pane-bloque-capm" type="button" role="tab" aria-controls="pane-bloque-capm" aria-selected="true">A. Bloque CAPM (Ke)</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="tab-bloque-wacc" data-bs-toggle="tab" data-bs-target="#pane-bloque-wacc" type="button" role="tab" aria-controls="pane-bloque-wacc" aria-selected="false">B. Bloque WACC</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="tab-bloque-decision" data-bs-toggle="tab" data-bs-target="#pane-bloque-decision" type="button" role="tab" aria-controls="pane-bloque-decision" aria-selected="false">C. Motor decision</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="tab-bloque-sens" data-bs-toggle="tab" data-bs-target="#pane-bloque-sens" type="button" role="tab" aria-controls="pane-bloque-sens" aria-selected="false">D. Sensibilidades</button>
                </li>
              </ul>
              <div class="tab-content border rounded p-3">
                <div class="tab-pane fade show active" id="pane-bloque-capm" role="tabpanel" aria-labelledby="tab-bloque-capm">
                  <div class="small text-muted mb-3">
                    <strong>Lectura simple:</strong> aqui solo respondemos una pregunta: <strong>que rentabilidad minima deberia exigir el accionista</strong>. La explicacion detallada queda abajo, en el bloque A, para no mezclar conceptos.
                  </div>
                  <div class="row g-3">
                    <div class="col-md-3">
                      <div class="border rounded p-3 h-100">
                        <div class="small text-muted">Resultado principal</div>
                        <div class="h5 mb-1" data-capm-field="ke_capm_pct"><?php echo $formatPct($capmKePct); ?></div>
                        <span class="badge text-bg-<?php echo $h($goalStateClass($capmState)); ?>" data-capm-field="state_badge"><?php echo $h($capmStateLabel); ?></span>
                      </div>
                    </div>
                    <div class="col-md-3">
                      <div class="border rounded p-3 h-100">
                        <div class="small text-muted">Mercado</div>
                        <div class="h5 mb-1" data-capm-field="market_premium_pct"><?php echo $formatPct($capmMarketPremiumPct); ?></div>
                        <div class="small text-muted">Diferencia entre <code>Rm</code> y <code>Rf</code></div>
                      </div>
                    </div>
                    <div class="col-md-3">
                      <div class="border rounded p-3 h-100">
                        <div class="small text-muted">Riesgo por beta</div>
                        <div class="h5 mb-1" data-capm-field="beta_aplicado"><?php echo $formatRatio($capmBetaApplied); ?></div>
                        <div class="small text-muted">Entre mas alta, mas sube el Ke</div>
                      </div>
                    </div>
                    <div class="col-md-3">
                      <div class="border rounded p-3 h-100">
                        <div class="small text-muted">Primas extra</div>
                        <div class="h5 mb-1" data-capm-field="ke_primas_pct"><?php echo $formatPct($capmPrimasPct); ?></div>
                        <div class="small text-muted">Pais + tamano + especifica</div>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="border rounded p-3 h-100">
                        <div class="small text-muted">Que dato mensual esta usando</div>
                        <div class="h5 mb-1" data-capm-field="cut_label"><?php echo $h($capmCutLabel); ?></div>
                        <div class="small text-muted" data-capm-field="selected_cut_label"><?php echo $h($selectedCutLabel); ?></div>
                        <div class="small text-muted mt-2" data-capm-field="cut_reading"><?php echo $h($capmCutReading); ?></div>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="border rounded p-3 h-100">
                        <div class="small text-muted">Que tan confiable luce la beta</div>
                        <div class="h5 mb-1" data-capm-field="beta_candidate_count"><?php echo (int)$betaCandidateCount; ?> referencia(s)</div>
                        <div class="small text-muted" data-capm-field="beta_support_reading"><?php echo $h($betaSupportReading); ?></div>
                      </div>
                    </div>
                  </div>
                  <div class="alert alert-light border mt-3">
                    <div><strong>En una linea:</strong> <span data-capm-field="reading"><?php echo $h($capmReading); ?></span></div>
                    <div class="mt-2"><strong>Por que esta saliendo asi:</strong> <span data-capm-field="state_reason"><?php echo $h($capmSimpleCause); ?></span></div>
                    <div class="mt-2"><strong>Que hacer con esto:</strong> <span data-capm-field="implication"><?php echo $h($capmImplication); ?></span></div>
                  </div>
                  <div class="alert alert-warning border mb-0">
                    <div class="fw-semibold mb-2">Que mover primero</div>
                    <?php foreach ($capmWhatToDo as $todo): ?>
                      <div class="small mb-1"><?php echo $h($todo); ?></div>
                    <?php endforeach; ?>
                  </div>
                </div>
                <div class="tab-pane fade" id="pane-bloque-wacc" role="tabpanel" aria-labelledby="tab-bloque-wacc">
                  <div class="small text-muted mb-2">
                    <strong>Contexto academico WACC:</strong> integra costo de equity y costo de deuda con sus ponderaciones y efecto fiscal.
                    <br>Uso: tasa de corte para TIR, VPN y EVA; si la rentabilidad del negocio no supera WACC, se destruye valor.
                  </div>
                </div>
                <div class="tab-pane fade" id="pane-bloque-decision" role="tabpanel" aria-labelledby="tab-bloque-decision">
                  <div class="small text-muted mb-2">
                    <strong>Contexto motor de decision:</strong> convierte supuestos financieros en decisiones concretas via VPN, TIR, spread y EVA.
                  </div>
                </div>
                <div class="tab-pane fade" id="pane-bloque-sens" role="tabpanel" aria-labelledby="tab-bloque-sens">
                  <div class="small text-muted mb-2">
                    <strong>Contexto sensibilidades:</strong> prueba escenarios para medir robustez de la decision frente a cambios en riesgo, tasas y estructura.
                  </div>
                </div>
              </div>
            </div>

            <div class="col-12" data-block-start="capm">
              <h3 id="bloque-capm-form" class="h6 mb-1">A. Bloque CAPM (Ke)</h3>
              <div class="small text-muted">Orden sugerido de lectura: 1) resultado, 2) trazabilidad del calculo, 3) campos editables.</div>
            </div>

            <div class="col-12">
              <div class="row g-3">
                <div class="col-lg-4">
                  <div class="border rounded p-3 h-100">
                    <div class="small text-muted mb-1">1. Resultado final</div>
                    <div class="h4 mb-1" data-capm-field="ke_capm_pct"><?php echo $formatPct($capmKePct); ?></div>
                    <div class="small text-muted">Este es el costo del equity que luego pasa al WACC.</div>
                    <div class="small mt-2"><strong>Interpretacion corta:</strong> <span data-capm-field="reading"><?php echo $h($capmReading); ?></span></div>
                  </div>
                </div>
                <div class="col-lg-4">
                  <div class="border rounded p-3 h-100">
                    <div class="small text-muted mb-1">2. De donde sale la beta</div>
                    <div class="small"><strong>Paso 1:</strong> <span data-capm-field="beta_l_substitucion"><?php echo $h($betaLSubstitucion); ?></span></div>
                    <div class="small mt-2"><strong>Paso 2:</strong> <span data-capm-field="beta_applied_trace"><?php echo $h($capmAppliedBetaTrace); ?></span></div>
                    <div class="small text-muted mt-2" data-capm-field="beta_support_current"><?php echo $h($betaSupportReading); ?></div>
                  </div>
                </div>
                <div class="col-lg-4">
                  <div class="border rounded p-3 h-100">
                    <div class="small text-muted mb-1">3. Formula completa</div>
                    <div class="small"><strong>Mercado:</strong> <span data-capm-field="market_trace"><?php echo $h($capmMarketTrace); ?></span></div>
                    <div class="small mt-2"><strong>Ke:</strong> <span data-capm-field="ke_trace"><?php echo $h($capmKeTrace); ?></span></div>
                    <div class="small mt-2"><strong>Lectura:</strong> <span data-capm-field="implication"><?php echo $h($capmImplication); ?></span></div>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-12">
              <div class="accordion" id="accordion-fuente-capm">
                <div class="accordion-item">
                  <h2 class="accordion-header" id="fuente-capm-heading">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#fuente-capm-body" aria-expanded="false" aria-controls="fuente-capm-body">
                      Ver detalle metodologico y fuentes
                    </button>
                  </h2>
                  <div id="fuente-capm-body" class="accordion-collapse collapse" aria-labelledby="fuente-capm-heading" data-bs-parent="#accordion-fuente-capm">
                    <div class="accordion-body">
                      <div class="table-responsive">
                        <table class="table table-sm align-middle mb-2">
                          <thead>
                            <tr>
                              <th>Variable</th>
                              <th>Como se calcula</th>
                              <th>De donde se obtiene</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr>
                              <td>Rf</td>
                              <td>Valor de entrada del modelo (tasa libre de riesgo).</td>
                              <td><?php echo $h($apiCoreSourceText); ?></td>
                            </tr>
                            <tr>
                              <td>Rm</td>
                              <td>Valor de entrada del modelo (retorno esperado del mercado).</td>
                              <td><?php echo $h($apiCoreSourceText); ?></td>
                            </tr>
                            <tr>
                              <td>Beta u</td>
                              <td>Valor de entrada (beta desapalancada). Hoy se maneja como supuesto anual del modelo, no como serie mensual.</td>
                              <td>
                                <?php echo $h($apiCoreSourceText); ?> |
                                <a href="<?php echo $h($betaSourceUrl); ?>" target="_blank" rel="noopener"><?php echo $h($betaSourceLabel); ?></a>
                                <?php if ($betaSourceDate !== ''): ?>
                                  | actualizado: <?php echo $h($betaSourceDate); ?>
                                <?php endif; ?>
                              </td>
                            </tr>
                            <tr>
                              <td>Beta L</td>
                              <td><code>BetaL = BetaU x (1 + (1 - T) x (D/E))</code></td>
                              <td>Calculado automaticamente por el modulo.</td>
                            </tr>
                            <tr>
                              <td>Beta aplicado</td>
                              <td>Promedio de betas disponibles: <code>BetaL</code>, <code>beta tipo negocio</code>, <code>beta tipo activo</code>.</td>
                              <td>Calculado automaticamente + entradas manuales del analista.</td>
                            </tr>
                            <tr>
                              <td>Prima pais / tamano / especifica</td>
                              <td>Se suman al Ke base: <code>Ke total = Ke base + primas</code>.</td>
                              <td>Definidas por el analista segun criterio de riesgo.</td>
                            </tr>
                            <tr>
                              <td>Ke CAPM</td>
                              <td><code>Ke = Rf + Beta_aplicado x (Rm - Rf) + primas</code></td>
                              <td>Calculado automaticamente por el modulo.</td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                      <div class="small text-muted">
                        Fuentes metodologicas de referencia: Sharpe (1964), Lintner (1965), Modigliani y Miller (1958, 1963), Damodaran (costo de capital).
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-12">
              <div class="small fw-semibold mb-1">3. Campos editables del CAPM</div>
              <div class="small text-muted">Aqui si editas los insumos. Lo de arriba solo explica como el modulo transformo esos datos en el resultado final.</div>
            </div>

            <div class="col-md-2">
              <label class="form-label">Rf (%) <?php echo $tip('Usa TES cero cupon COP a 10 anios (BanRep). Actualizacion sugerida: mensual (ultimo dato habil o promedio mensual).'); ?></label>
              <input class="form-control" type="text" name="rf_pct" value="<?php echo $h($formatInput((float)($supuestos['rf_pct'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Rm (%) <?php echo $tip('Practico: Rm = Rf + ERP global. ERP sugerido desde Damodaran (implied ERP, trailing 12m), con revision mensual.'); ?></label>
              <input class="form-control" type="text" name="rm_pct" value="<?php echo $h($formatInput((float)($supuestos['rm_pct'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Beta u <?php echo $tip('Beta desapalancada: sensibilidad del negocio al mercado sin efecto de deuda. En este modulo se usa como supuesto anual; no cambia por mes a menos que lo actualices o lo sincronices.'); ?></label>
              <input class="form-control" type="text" name="beta_u" value="<?php echo $h($formatInput((float)($supuestos['beta_u'] ?? 0), 4)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Prima pais (%) <?php echo $tip('Ajuste adicional por riesgo pais (entorno macro, regulatorio y soberano).'); ?></label>
              <input class="form-control" type="text" name="prima_pais_pct" value="<?php echo $h($formatInput((float)($supuestos['prima_pais_pct'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Prima tamano (%) <?php echo $tip('Ajuste por tamano de empresa: negocios pequenos suelen exigir mayor retorno.'); ?></label>
              <input class="form-control" type="text" name="prima_tamano_pct" value="<?php echo $h($formatInput((float)($supuestos['prima_tamano_pct'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Prima especifica (%) <?php echo $tip('Riesgo propio del proyecto o del negocio que no captura CAPM base.'); ?></label>
              <input class="form-control" type="text" name="prima_especifica_pct" value="<?php echo $h($formatInput((float)($supuestos['prima_especifica_pct'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Beta tipo negocio <?php echo $tip('Beta de comparables por linea de negocio. Opcional para afinar Ke.'); ?></label>
              <input class="form-control" type="text" name="beta_tipo_negocio" value="<?php echo $h($formatInput((float)($supuestos['beta_tipo_negocio'] ?? 0), 4)); ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Beta tipo activo <?php echo $tip('Beta por tipo de activo/operacion. Opcional para complementar beta u.'); ?></label>
              <input class="form-control" type="text" name="beta_tipo_activo" value="<?php echo $h($formatInput((float)($supuestos['beta_tipo_activo'] ?? 0), 4)); ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Fuente beta / sector Damodaran (nombre)</label>
              <input class="form-control" type="text" name="beta_fuente_nombre" placeholder="Ej: Damodaran Betas by Sector | Sector: Real Estate (Operations & Services)" value="<?php echo $h((string)($supuestos['beta_fuente_nombre'] ?? $betaSourceLabel)); ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Fuente beta (URL)</label>
              <input class="form-control" type="text" name="beta_fuente_url" value="<?php echo $h((string)($supuestos['beta_fuente_url'] ?? $betaSourceUrl)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Fecha fuente beta</label>
              <input class="form-control" type="date" name="beta_fuente_fecha" value="<?php echo $h((string)($supuestos['beta_fuente_fecha'] ?? '')); ?>">
            </div>
            <div class="col-12">
              <div class="small text-muted">
                Vinculo de referencia para beta: <a href="<?php echo $h($betaSourceUrl); ?>" target="_blank" rel="noopener"><?php echo $h($betaSourceLabel); ?></a>
                <?php if ($betaSourceDate !== ''): ?>
                  | fecha actualizacion: <?php echo $h($betaSourceDate); ?>
                <?php endif; ?>
              </div>
              <div class="small text-muted">
                Recomendacion de registro: documenta el sector exacto usado (nombre de industria en Damodaran), para trazabilidad del analista.
              </div>
              <div class="small text-muted mt-2">
                <strong>Lectura didactica de beta:</strong> <span data-capm-field="beta_didactic_reading"><?php echo $h($betaDidacticReading); ?></span>
              </div>
              <div class="small text-muted">
                <strong>Estado actual:</strong> <span data-capm-field="beta_support_current"><?php echo $h($betaSupportReading); ?></span>
              </div>
              <?php if ($betaCandidatesMissing !== []): ?>
                <div class="small text-warning" data-capm-field="beta_missing_warning">
                  Campos vacios o en cero: <?php echo $h(implode(', ', $betaCandidatesMissing)); ?>. El modulo puede seguir calculando, pero con menor robustez analitica.
                </div>
              <?php else: ?>
                <div class="small text-warning d-none" data-capm-field="beta_missing_warning"></div>
              <?php endif; ?>
              <div class="small text-muted" data-capm-field="beta_l_substitucion">
                <?php echo $h($betaLSubstitucion); ?>
              </div>
            </div>

            <div class="col-12 pt-2" data-block-start="wacc">
              <h3 id="bloque-wacc-form" class="h6 mb-1">B. Bloque WACC</h3>
              <div class="small text-muted">WACC = (E/V x Ke) + (D/V x Kd x (1 - T)).</div>
            </div>
            <div class="col-12">
              <div class="accordion" id="accordion-wacc-contexto">
                <div class="accordion-item">
                  <h2 class="accordion-header" id="wacc-contexto-heading">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#wacc-contexto-body" aria-expanded="false" aria-controls="wacc-contexto-body">
                      Contexto academico del Bloque B (WACC): que significa y como se usa
                    </button>
                  </h2>
                  <div id="wacc-contexto-body" class="accordion-collapse collapse" aria-labelledby="wacc-contexto-heading" data-bs-parent="#accordion-wacc-contexto">
                    <div class="accordion-body small">
                      <div><strong>Que mide:</strong> costo total de financiar la empresa combinando patrimonio y deuda.</div>
                      <div><strong>Para que sirve:</strong> tasa de corte para VPN/TIR/EVA y para validar si el negocio crea valor.</div>
                      <div><strong>Lectura clave:</strong> si ROA o TIR quedan por debajo de WACC, hay destruccion de valor economico.</div>
                      <div><strong>Formula:</strong> <code>WACC = (E/V x Ke) + (D/V x Kd x (1 - T))</code>.</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-md-2">
              <label class="form-label">Impuesto (%) <?php echo $tip('Tasa fiscal efectiva usada en el escudo: Kd x (1 - T).'); ?></label>
              <input class="form-control" type="text" name="impuesto_pct" value="<?php echo $h($formatInput((float)($supuestos['impuesto_pct'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Kd manual (%) <?php echo $tip('Costo de deuda antes de impuestos. Si hay creditos cargados, puede calcularse automaticamente por saldo.'); ?></label>
              <input class="form-control" type="text" name="kd_manual_pct" value="<?php echo $h($formatInput((float)($supuestos['kd_manual_pct'] ?? 0), 4)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Vu (MM)</label>
              <input class="form-control" type="text" name="vu_valor" value="<?php echo $h($formatInput((float)($supuestos['vu_valor'] ?? 0), 2)); ?>">
            </div>

            <div class="col-md-4">
              <label class="form-label">Deuda (valor base COP) <?php echo $tip('Monto total de deuda financiera usado para pesos de estructura (D/V).'); ?></label>
              <input class="form-control" type="text" name="deuda_valor" value="<?php echo $h($formatInput((float)($supuestos['deuda_valor'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Patrimonio (valor base COP) <?php echo $tip('Valor de equity usado para pesos de estructura (E/V).'); ?></label>
              <input class="form-control" type="text" name="patrimonio_valor" value="<?php echo $h($formatInput((float)($supuestos['patrimonio_valor'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-4 d-flex align-items-end">
              <div class="w-100 mb-2">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="usar_balance_estados" name="usar_balance_estados" value="1" <?php echo (int)($supuestos['usar_balance_estados'] ?? 1) === 1 ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="usar_balance_estados">Usar Pasivo y Patrimonio desde estados financieros</label>
                </div>
                <div class="form-check mt-1">
                  <input class="form-check-input" type="checkbox" id="usar_saldo_creditos" name="usar_saldo_creditos" value="1" <?php echo (int)($supuestos['usar_saldo_creditos'] ?? 0) === 1 ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="usar_saldo_creditos">Usar saldo de creditos como deuda (si existe)</label>
                </div>
              </div>
            </div>
            <div class="col-12">
              <div class="small text-muted">
                <?php echo $h($deudaFuenteTexto); ?>
                Valor aplicado actual: <strong><?php echo $h($formatMoney($deudaAplicadaCalc)); ?> COP</strong>.
                Valor manual guardado: <?php echo $h($formatMoney($deudaManualCalc)); ?> COP.
                Base balance (pasivo): <?php echo $h($formatMoney($deudaBalanceCalc)); ?> COP.
                Saldo creditos: <?php echo $h($formatMoney($saldoCreditosCalc)); ?> COP.
              </div>
              <div class="small text-muted">
                <?php echo $h($patrimonioFuenteTexto); ?>
                Patrimonio aplicado actual: <strong><?php echo $h($formatMoney($patrimonioAplicadoCalc)); ?> COP</strong>.
                Valor manual guardado: <?php echo $h($formatMoney($patrimonioManualCalc)); ?> COP.
                Base balance (patrimonio): <?php echo $h($formatMoney($patrimonioBalanceCalc)); ?> COP.
              </div>
            </div>
            <?php if ($balanceDisponibleCalc): ?>
              <div class="col-12">
                <div class="border rounded p-2 small bg-light">
                  <div>
                    <strong>Estados financieros enlazados:</strong>
                    <?php echo $h($balanceSourceLabelCalc !== '' ? $balanceSourceLabelCalc : ('anio fuente ' . (int)$balanceSourceYearCalc)); ?>
                    <?php if ($balanceCompareYearCalc > 0): ?>
                      vs anio comparar <?php echo (int)$balanceCompareYearCalc; ?>
                    <?php endif; ?>.
                    Activo: <?php echo $h($formatMoney($balanceActivoCalc)); ?> COP |
                    Pasivo: <?php echo $h($formatMoney($balancePasivoCalc)); ?> COP |
                    Patrimonio: <?php echo $h($formatMoney($balancePatrimonioCalc)); ?> COP.
                  </div>
                  <div class="text-muted">
                    Variacion Activo: <?php echo $formatPct($balanceActivoVarPctCalc); ?> |
                    Variacion Pasivo: <?php echo $formatPct($balancePasivoVarPctCalc); ?> |
                    Variacion Patrimonio: <?php echo $formatPct($balancePatrimonioVarPctCalc); ?>.
                  </div>
                  <div class="text-muted">
                    Ratio Pasivo/Activo: <?php echo $formatPct($balanceRatioPasivoActivoPctCalc); ?>
                    <?php if ($balanceRatioPasivoActivoComparePctCalc !== null): ?>
                      (antes: <?php echo $formatPct($balanceRatioPasivoActivoComparePctCalc); ?>, delta: <?php echo ($balanceRatioPasivoActivoDeltaPpCalc !== null ? number_format($balanceRatioPasivoActivoDeltaPpCalc, 2, ',', '.') . ' pp' : 'N/A'); ?>)
                    <?php endif; ?>.
                    Lectura: <?php echo $h($balanceTendenciaEstadoCalc); ?>.
                    <?php echo $h($balanceTendenciaDetalleCalc); ?>
                  </div>
                  <div class="text-muted">
                    Ultima actualizacion estados: <?php echo $h($balanceUpdatedAtCalc !== '' ? $balanceUpdatedAtCalc : 'N/D'); ?>
                  </div>
                </div>
              </div>
            <?php endif; ?>

            <div class="col-12 pt-2" data-block-start="decision">
              <h3 id="bloque-decision-form" class="h6 mb-1">C. Motor de decision (proyecto)</h3>
              <div class="small text-muted">Ingresa inversion, flujos y utilidad operativa para obtener VPN, TIR, spread y EVA.</div>
            </div>
            <div class="col-12">
              <div class="accordion" id="accordion-decision-contexto">
                <div class="accordion-item">
                  <h2 class="accordion-header" id="decision-contexto-heading">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#decision-contexto-body" aria-expanded="false" aria-controls="decision-contexto-body">
                      Contexto academico del Bloque C (Motor de decision): como interpretar resultados
                    </button>
                  </h2>
                  <div id="decision-contexto-body" class="accordion-collapse collapse" aria-labelledby="decision-contexto-heading" data-bs-parent="#accordion-decision-contexto">
                    <div class="accordion-body small">
                      <div><strong>VPN:</strong> valor neto creado hoy; regla base: aceptar si <code>VPN &gt; 0</code>.</div>
                      <div><strong>TIR:</strong> retorno esperado del proyecto; debe superar WACC.</div>
                      <div><strong>Spread TIR-WACC:</strong> margen de seguridad de rentabilidad.</div>
                      <div><strong>EVA:</strong> utilidad economica despues del costo de capital; positivo implica creacion de valor.</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-md-3">
              <label class="form-label">Inversion inicial (COP)</label>
              <input class="form-control" type="text" name="inversion_inicial" value="<?php echo $h($formatInput((float)($supuestos['inversion_inicial'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">NOPAT anual (COP)</label>
              <input class="form-control" type="text" name="nopat_anual" value="<?php echo $h($formatInput((float)($supuestos['nopat_anual'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Capital invertido (COP)</label>
              <input class="form-control" type="text" name="capital_invertido" value="<?php echo $h($formatInput((float)($supuestos['capital_invertido'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Formato de flujos</label>
              <input class="form-control" value="Uno por linea o separados por coma" disabled>
            </div>
            <div class="col-12">
              <label class="form-label">Flujos del proyecto (COP, t1..tn)</label>
              <textarea class="form-control" name="flujos_proyecto_text" rows="3" placeholder="Ejemplo: 1500000, 1800000, 2200000"><?php echo $h((string)($supuestos['flujos_proyecto_text'] ?? '')); ?></textarea>
            </div>

            <div class="col-12 pt-2" data-block-start="sens">
              <h3 id="bloque-sens-form" class="h6 mb-1">D. Sensibilidades</h3>
              <div class="small text-muted">Escenarios base, conservador y optimista sobre Rf, prima de mercado, beta, Kd y estructura deuda/patrimonio.</div>
            </div>
            <div class="col-12">
              <div class="accordion" id="accordion-sens-contexto">
                <div class="accordion-item">
                  <h2 class="accordion-header" id="sens-contexto-heading">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sens-contexto-body" aria-expanded="false" aria-controls="sens-contexto-body">
                      Contexto academico del Bloque D (Sensibilidades): prueba de robustez
                    </button>
                  </h2>
                  <div id="sens-contexto-body" class="accordion-collapse collapse" aria-labelledby="sens-contexto-heading" data-bs-parent="#accordion-sens-contexto">
                    <div class="accordion-body small">
                      <div><strong>Objetivo:</strong> no depender de un solo escenario puntual.</div>
                      <div><strong>Uso:</strong> medir que tan estable es la decision si cambian tasas, riesgo y estructura de capital.</div>
                      <div><strong>Lectura:</strong> si en escenario conservador se destruye valor, se recomienda plan de mitigacion.</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-md-2">
              <label class="form-label">Delta Rf (pp)</label>
              <input class="form-control" type="text" name="sens_rf_pp" value="<?php echo $h($formatInput((float)($supuestos['sens_rf_pp'] ?? 1), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Delta prima mercado (pp)</label>
              <input class="form-control" type="text" name="sens_mrp_pp" value="<?php echo $h($formatInput((float)($supuestos['sens_mrp_pp'] ?? 1), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Delta beta</label>
              <input class="form-control" type="text" name="sens_beta" value="<?php echo $h($formatInput((float)($supuestos['sens_beta'] ?? 0.1), 3)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Delta Kd (pp)</label>
              <input class="form-control" type="text" name="sens_kd_pp" value="<?php echo $h($formatInput((float)($supuestos['sens_kd_pp'] ?? 1), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Delta deuda (pp)</label>
              <input class="form-control" type="text" name="sens_deuda_pp" value="<?php echo $h($formatInput((float)($supuestos['sens_deuda_pp'] ?? 5), 2)); ?>">
            </div>

            <div class="col-12 pt-2">
              <h3 class="h6 mb-1">Parametros de metas accionistas (editable)</h3>
              <div class="small text-muted">Ajusta la ruta 2026-2028 sin tocar codigo. Se usa directamente en tabla de metas y semaforos.</div>
              <div class="small text-muted">Si dejas EVA 2027/2028 en 0, el sistema usa guia automatica basada en capital invertido.</div>
            </div>
            <div class="col-md-2">
              <label class="form-label">Spread meta 2026 (pp)</label>
              <input class="form-control" type="text" name="meta_spread_2026_pp" value="<?php echo $h($formatInput((float)($supuestos['meta_spread_2026_pp'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Spread meta 2027 (pp)</label>
              <input class="form-control" type="text" name="meta_spread_2027_pp" value="<?php echo $h($formatInput((float)($supuestos['meta_spread_2027_pp'] ?? 1), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Spread meta 2028 (pp)</label>
              <input class="form-control" type="text" name="meta_spread_2028_pp" value="<?php echo $h($formatInput((float)($supuestos['meta_spread_2028_pp'] ?? 2), 2)); ?>">
            </div>

            <div class="col-md-2">
              <label class="form-label">Reduccion WACC 2026 (pp)</label>
              <input class="form-control" type="text" name="meta_wacc_delta_2026_pp" value="<?php echo $h($formatInput((float)($supuestos['meta_wacc_delta_2026_pp'] ?? 0.30), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Reduccion WACC 2027 (pp)</label>
              <input class="form-control" type="text" name="meta_wacc_delta_2027_pp" value="<?php echo $h($formatInput((float)($supuestos['meta_wacc_delta_2027_pp'] ?? 0.70), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Reduccion WACC 2028 (pp)</label>
              <input class="form-control" type="text" name="meta_wacc_delta_2028_pp" value="<?php echo $h($formatInput((float)($supuestos['meta_wacc_delta_2028_pp'] ?? 1.00), 2)); ?>">
            </div>

            <div class="col-md-2">
              <label class="form-label">Reduccion Kd 2026 (pp)</label>
              <input class="form-control" type="text" name="meta_kd_delta_2026_pp" value="<?php echo $h($formatInput((float)($supuestos['meta_kd_delta_2026_pp'] ?? 0.30), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Reduccion Kd 2027 (pp)</label>
              <input class="form-control" type="text" name="meta_kd_delta_2027_pp" value="<?php echo $h($formatInput((float)($supuestos['meta_kd_delta_2027_pp'] ?? 0.70), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Reduccion Kd 2028 (pp)</label>
              <input class="form-control" type="text" name="meta_kd_delta_2028_pp" value="<?php echo $h($formatInput((float)($supuestos['meta_kd_delta_2028_pp'] ?? 1.00), 2)); ?>">
            </div>

            <div class="col-md-2">
              <label class="form-label">Meta EVA 2026 (COP)</label>
              <input class="form-control" type="text" name="meta_eva_2026_cop" value="<?php echo $h($formatInput((float)($supuestos['meta_eva_2026_cop'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Meta EVA 2027 (COP)</label>
              <input class="form-control" type="text" name="meta_eva_2027_cop" value="<?php echo $h($formatInput((float)($supuestos['meta_eva_2027_cop'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Meta EVA 2028 (COP)</label>
              <input class="form-control" type="text" name="meta_eva_2028_cop" value="<?php echo $h($formatInput((float)($supuestos['meta_eva_2028_cop'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Deuda min D/V (%)</label>
              <input class="form-control" type="text" name="meta_deuda_min_pct" value="<?php echo $h($formatInput((float)($supuestos['meta_deuda_min_pct'] ?? 30), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Deuda max D/V (%)</label>
              <input class="form-control" type="text" name="meta_deuda_max_pct" value="<?php echo $h($formatInput((float)($supuestos['meta_deuda_max_pct'] ?? 45), 2)); ?>">
            </div>

            <div class="col-12">
              <label class="form-label">Notas</label>
              <textarea class="form-control" name="notas" rows="2"><?php echo $h((string)($supuestos['notas'] ?? '')); ?></textarea>
            </div>
            <div class="col-12">
              <button class="btn btn-primary">Guardar supuestos</button>
            </div>
          </form>
        </div>
      </div>

      <div class="card shadow-sm mb-3" id="wacc-sec-trazabilidad">
        <div class="card-body">
          <div class="accordion" id="accordion-api-interna">
            <div class="accordion-item">
              <h2 class="accordion-header" id="api-interna-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#api-interna-body" aria-expanded="false" aria-controls="api-interna-body">
                  Fuente API interna (staging de respaldo)
                </button>
              </h2>
              <div id="api-interna-body" class="accordion-collapse collapse" aria-labelledby="api-interna-heading" data-bs-parent="#accordion-api-interna">
                <div class="accordion-body">
                  <div class="small text-muted mb-3">
                    Esta seccion es una base de respaldo local para la API interna. Si no hay proveedor externo conectado, puede quedar con origen manual.
                    Area fuente: <?php echo (int)($apiSourceValues['area_id'] ?? 0); ?> |
                    Anio fuente: <?php echo (int)($apiSourceValues['anio'] ?? 0); ?> |
                    Actualizado: <?php echo $h((string)($apiSourceValues['updated_at'] ?? '')); ?>
                  </div>
          <form method="post" class="row g-3" data-ajax-submit="wacc-api" data-ajax-label="Guardar fuente API">
            <input type="hidden" name="action" value="save_api_source">
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
            <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
            <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
            <input type="hidden" name="tab" value="wacc">
              <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">

            <div class="col-md-2">
              <label class="form-label">Rf API (%)</label>
              <input class="form-control" type="text" name="api_rf_pct" value="<?php echo $h($formatInput((float)($apiSourceValues['rf_pct'] ?? $supuestos['rf_pct'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Rm API (%)</label>
              <input class="form-control" type="text" name="api_rm_pct" value="<?php echo $h($formatInput((float)($apiSourceValues['rm_pct'] ?? $supuestos['rm_pct'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Beta_u API</label>
              <input class="form-control" type="text" name="api_beta_u" value="<?php echo $h($formatInput((float)($apiSourceValues['beta_u'] ?? $supuestos['beta_u'] ?? 0), 4)); ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Impuesto API (%)</label>
              <input class="form-control" type="text" name="api_impuesto_pct" value="<?php echo $h($formatInput((float)($apiSourceValues['impuesto_pct'] ?? $supuestos['impuesto_pct'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-1">
              <label class="form-label">EMBI (%)</label>
              <input class="form-control" type="text" name="api_embi_pct" value="<?php echo $h($formatInput((float)($apiSourceValues['embi_pct'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-1">
              <label class="form-label">CDS (%)</label>
              <input class="form-control" type="text" name="api_cds_pct" value="<?php echo $h($formatInput((float)($apiSourceValues['cds_pct'] ?? 0), 2)); ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Fuente</label>
              <input class="form-control" type="text" name="api_fuente" value="<?php echo $h((string)($apiSourceValues['fuente'] ?? 'manual')); ?>">
            </div>
            <input type="hidden" name="api_embi_fuente" value="<?php echo $h((string)($apiSourceValues['embi_fuente'] ?? '')); ?>">
            <input type="hidden" name="api_cds_fuente" value="<?php echo $h((string)($apiSourceValues['cds_fuente'] ?? '')); ?>">
            <input type="hidden" name="api_embi_updated_at" value="<?php echo $h((string)($apiSourceValues['embi_updated_at'] ?? '')); ?>">
            <input type="hidden" name="api_cds_updated_at" value="<?php echo $h((string)($apiSourceValues['cds_updated_at'] ?? '')); ?>">
            <div class="col-md-1 d-flex align-items-end">
              <button class="btn btn-outline-primary w-100">Guardar</button>
            </div>
          </form>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="metric-label">Beta apalancado</div>
              <div class="metric-value"><?php echo $formatRatio(isset($metrics['beta_l']) ? (float)$metrics['beta_l'] : null); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="metric-label">Beta aplicado</div>
              <div class="metric-value"><?php echo $formatRatio(isset($metrics['beta_aplicado']) ? (float)$metrics['beta_aplicado'] : null); ?></div>
              <div class="small mt-1"><?php echo $cardStatusBadge($betaCardState); ?></div>
              <div class="small text-muted mt-1">Lectura: riesgo sistematico del equity con deuda.</div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="metric-label">Ke CAPM base</div>
              <div class="metric-value"><?php echo $formatPct(isset($metrics['ke_capm_base_pct']) ? (float)$metrics['ke_capm_base_pct'] : null); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="metric-label">Primas agregadas</div>
              <div class="metric-value"><?php echo $formatPct(isset($metrics['ke_primas_pct']) ? (float)$metrics['ke_primas_pct'] : null); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="metric-label">Ke ajustado total</div>
              <div class="metric-value"><?php echo $formatPct(isset($metrics['ke_capm_pct']) ? (float)$metrics['ke_capm_pct'] : null); ?></div>
              <div class="small mt-1"><?php echo $cardStatusBadge($keCardState); ?></div>
              <div class="small text-muted mt-1">Lectura: retorno minimo exigido por accionistas.</div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="metric-label">Kd antes de impuestos</div>
              <div class="metric-value"><?php echo $formatPct(isset($metrics['kd_pre_tax_pct']) ? (float)$metrics['kd_pre_tax_pct'] : null); ?></div>
              <div class="small mt-1"><?php echo $cardStatusBadge($kdCardState); ?></div>
              <div class="small text-muted mt-1">Lectura: costo financiero bruto de la deuda.</div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="metric-label">WACC</div>
              <div class="metric-value"><?php echo $formatPct(isset($metrics['wacc_pct']) ? (float)$metrics['wacc_pct'] : null); ?></div>
              <div class="small mt-1"><?php echo $cardStatusBadge($waccCardState); ?></div>
              <div class="small text-muted mt-1">Lectura: tasa de corte integral para invertir.</div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="metric-label">WACC sin escudo</div>
              <div class="metric-value"><?php echo $formatPct(isset($metrics['wacc_sin_escudo_pct']) ? (float)$metrics['wacc_sin_escudo_pct'] : null); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="metric-label">Impacto escudo en WACC</div>
              <div class="metric-value"><?php echo isset($metrics['impacto_escudo_wacc_pp']) && $metrics['impacto_escudo_wacc_pp'] !== null ? '-' . number_format((float)$metrics['impacto_escudo_wacc_pp'], 2, ',', '.') . ' pp' : 'N/A'; ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="metric-label">Ahorro fiscal anual estimado (COP)</div>
              <div class="metric-value"><?php echo $formatMoney((float)($metrics['ahorro_fiscal_anual_estimado'] ?? 0.0)); ?></div>
              <div class="small mt-1"><?php echo $cardStatusBadge($ahorroCardState); ?></div>
              <div class="small text-muted mt-1">Lectura: beneficio tributario por uso de deuda.</div>
            </div>
          </div>
        </div>
      </div>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-2">Como interpretar estas tarjetas (lectura del analista)</h2>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead>
                <tr>
                  <th>Tarjeta</th>
                  <th>Que significa</th>
                  <th>Formula base</th>
                  <th>Escala semaforo sugerida</th>
                  <th>Uso de decision</th>
                </tr>
              </thead>
              <tbody>
                <tr><td>Beta apalancado / Beta aplicado</td><td>Riesgo sistematico del equity con estructura de deuda.</td><td><code>BetaL = BetaU x (1 + (1-T) x D/E)</code></td><td>Bueno: &lt;= 1,00 | Regular: 1,00 a 1,30 | Riesgo: &gt; 1,30</td><td>Si sube, normalmente sube Ke y exigencia de retorno.</td></tr>
                <tr><td>Ke CAPM base / Ke ajustado</td><td>Retorno minimo exigido por accionistas (sin y con primas).</td><td><code>Ke = Rf + Beta x (Rm - Rf) + primas</code></td><td>Bueno: &lt;= 12% | Regular: 12% a 16% | Riesgo: &gt; 16%</td><td>Tasa de corte del patrimonio para evaluar rentabilidad.</td></tr>
                <tr><td>Kd antes de impuestos</td><td>Costo financiero bruto de la deuda.</td><td>Promedio de tasas por saldo o dato manual</td><td>Bueno: &lt;= 12% | Regular: 12% a 16% | Riesgo: &gt; 16%</td><td>Palanca principal para bajar WACC via tesoreria.</td></tr>
                <tr><td>WACC / WACC sin escudo</td><td>Costo total de capital con y sin beneficio fiscal.</td><td><code>WACC = (E/V x Ke) + (D/V x Kd x (1-T))</code></td><td>Bueno: WACC &lt; ROA y &lt; TIR | Regular: cerca (+/-1 pp) | Riesgo: WACC &gt;= ROA o &gt;= TIR</td><td>Tasa de descuento para EVA, TIR y VPN.</td></tr>
                <tr><td>Impacto escudo / Ahorro fiscal</td><td>Beneficio economico por deducibilidad fiscal de intereses.</td><td><code>Escudo = D x Kd x T</code> (aprox.)</td><td>Bueno: ahorro positivo y estable | Regular: ahorro bajo/volatil | Riesgo: cero o negativo</td><td>Evaluar si la deuda realmente agrega valor neto.</td></tr>
              </tbody>
            </table>
          </div>
          <div class="small text-muted mt-2">
            Nota: estos rangos son guia inicial para lectura ejecutiva. Puedes afinarlos por sector, perfil (NIIF/Gerencial) y politica interna.
          </div>
        </div>
      </div>

      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
            <div>
              <h2 class="h6 mb-1">Tendencia historica WACC (anio a anio)</h2>
              <div class="small text-muted">Lectura para empresa en marcha: si WACC baja de forma sostenible, normalmente mejora eficiencia financiera.</div>
            </div>
            <?php if ((bool)($waccTrendSummary['available'] ?? false) === true): ?>
              <?php $trendState = (string)($waccTrendSummary['estado'] ?? 'sin_dato'); ?>
              <span class="badge text-bg-<?php echo $h($trendStateBadgeClass($trendState)); ?>">
                <?php echo $h($trendState); ?>
              </span>
            <?php endif; ?>
          </div>

          <?php if ((bool)($waccTrendSummary['available'] ?? false) === true): ?>
            <div class="small text-muted mb-2">
              <?php echo $h((string)($waccTrendSummary['detalle'] ?? '')); ?>
              Inicio: <?php echo (int)($waccTrendSummary['inicio_year'] ?? 0); ?> (<?php echo $formatPct(isset($waccTrendSummary['inicio_wacc_pct']) ? (float)$waccTrendSummary['inicio_wacc_pct'] : null); ?>)
              | Fin: <?php echo (int)($waccTrendSummary['fin_year'] ?? 0); ?> (<?php echo $formatPct(isset($waccTrendSummary['fin_wacc_pct']) ? (float)$waccTrendSummary['fin_wacc_pct'] : null); ?>)
              | Delta total: <?php echo isset($waccTrendSummary['delta_total_pp']) && $waccTrendSummary['delta_total_pp'] !== null ? number_format((float)$waccTrendSummary['delta_total_pp'], 2, ',', '.') . ' pp' : 'N/A'; ?>.
            </div>
          <?php else: ?>
            <div class="small text-muted mb-2"><?php echo $h((string)($waccTrendSummary['detalle'] ?? 'No hay historial suficiente para tendencia.')); ?></div>
          <?php endif; ?>

          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr>
                  <th>Anio</th>
                  <th>WACC</th>
                  <th>Ke</th>
                  <th>Kd</th>
                  <th>D/V</th>
                  <th>E/V</th>
                  <th>Rf</th>
                  <th>Beta aplicado</th>
                  <th>Fuente deuda</th>
                  <th>Delta WACC vs ant.</th>
                  <th>Estado</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($waccTrendRows as $trendRow): ?>
                  <?php $row = is_array($trendRow) ? (array)$trendRow : []; ?>
                  <?php $debtSource = (string)($row['deuda_fuente'] ?? 'manual'); ?>
                  <?php $balanceYear = isset($row['balance_source_year']) ? (int)$row['balance_source_year'] : 0; ?>
                  <?php $state = (string)($row['estado_vs_prev'] ?? 'sin_dato'); ?>
                  <tr>
                    <td><strong><?php echo (int)($row['anio'] ?? 0); ?></strong></td>
                    <td><?php echo $formatPct(isset($row['wacc_pct']) ? (float)$row['wacc_pct'] : null); ?></td>
                    <td><?php echo $formatPct(isset($row['ke_pct']) ? (float)$row['ke_pct'] : null); ?></td>
                    <td><?php echo $formatPct(isset($row['kd_pct']) ? (float)$row['kd_pct'] : null); ?></td>
                    <td><?php echo $formatPct(isset($row['wd_pct']) ? (float)$row['wd_pct'] : null); ?></td>
                    <td><?php echo $formatPct(isset($row['we_pct']) ? (float)$row['we_pct'] : null); ?></td>
                    <td><?php echo $formatPct(isset($row['rf_pct']) ? (float)$row['rf_pct'] : null); ?></td>
                    <td><?php echo $formatRatio(isset($row['beta_aplicado']) ? (float)$row['beta_aplicado'] : null); ?></td>
                    <td><?php echo $h($trendDebtSourceLabel($debtSource, $balanceYear > 0 ? $balanceYear : null)); ?></td>
                    <td><?php echo isset($row['delta_wacc_pp_vs_prev']) && $row['delta_wacc_pp_vs_prev'] !== null ? number_format((float)$row['delta_wacc_pp_vs_prev'], 2, ',', '.') . ' pp' : 'N/A'; ?></td>
                    <td><span class="badge text-bg-<?php echo $h($trendStateBadgeClass($state)); ?>"><?php echo $h($state); ?></span></td>
                  </tr>
                <?php endforeach; ?>
                <?php if ($waccTrendRows === []): ?>
                  <tr>
                    <td colspan="11" class="text-muted">No hay datos historicos de supuestos WACC para esta area.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div id="wacc-sec-supuestos" class="card shadow-sm mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
              <h2 class="h6 mb-1">Motor de decision</h2>
              <div class="small text-muted"><?php echo $h((string)($metrics['decision_detalle'] ?? '')); ?></div>
            </div>
            <span class="badge text-bg-<?php echo $h($decisionBadgeClass($decisionState)); ?> fs-6"><?php echo $h($decisionLabel($decisionState)); ?></span>
          </div>
          <div class="row g-3">
            <div class="col-md-3">
              <div class="border rounded p-3 h-100">
                <div class="metric-label">VPN descontado al WACC (COP)</div>
                <div class="metric-value"><?php echo isset($metrics['vpn_wacc']) && $metrics['vpn_wacc'] !== null ? $formatMoney((float)$metrics['vpn_wacc']) : 'N/A'; ?></div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="border rounded p-3 h-100">
                <div class="metric-label">TIR del proyecto</div>
                <div class="metric-value"><?php echo $formatPct(isset($metrics['tir_pct']) ? (float)$metrics['tir_pct'] : null); ?></div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="border rounded p-3 h-100">
                <div class="metric-label">Spread TIR - WACC (pp)</div>
                <div class="metric-value"><?php echo isset($metrics['spread_tir_wacc_pp']) && $metrics['spread_tir_wacc_pp'] !== null ? number_format((float)$metrics['spread_tir_wacc_pp'], 2, ',', '.') . ' pp' : 'N/A'; ?></div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="border rounded p-3 h-100">
                <div class="metric-label">EVA (COP)</div>
                <div class="metric-value"><?php echo isset($metrics['eva']) && $metrics['eva'] !== null ? $formatMoney((float)$metrics['eva']) : 'N/A'; ?></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <?php $capitalItems = isset($capitalCapacity['items']) && is_array($capitalCapacity['items']) ? (array)$capitalCapacity['items'] : []; ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
            <div>
              <h2 class="h6 mb-1">Semaforo ejecutivo de capacidad de capital</h2>
              <div class="small text-muted"><?php echo $h((string)($capitalCapacity['note'] ?? 'Lectura consolidada de inversion, financiacion y operacion.')); ?></div>
            </div>
            <span class="badge text-bg-<?php echo $h($goalStateClass((string)($capitalCapacity['overall_state'] ?? 'sin_dato'))); ?> fs-6">
              <?php echo $h((string)($capitalCapacity['overall_label'] ?? 'Sin dato')); ?>
            </span>
          </div>
          <div class="small text-muted mb-3"><?php echo $h((string)($capitalCapacity['overall_detail'] ?? 'Sin detalle consolidado para este corte.')); ?></div>

          <div class="row g-3">
            <?php foreach ($capitalItems as $capitalItem): ?>
              <?php $ci = is_array($capitalItem) ? (array)$capitalItem : []; ?>
              <?php $ciSources = isset($ci['sources']) && is_array($ci['sources']) ? (array)$ci['sources'] : []; ?>
              <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small"><?php echo $h((string)($ci['dimension'] ?? 'Dimension')); ?></strong>
                    <span class="badge text-bg-<?php echo $h($goalStateClass((string)($ci['state'] ?? 'sin_dato'))); ?>">
                      <?php echo $h((string)($ci['state_label'] ?? 'Sin dato')); ?>
                    </span>
                  </div>
                  <div class="small text-muted mb-1">Formula aplicada</div>
                  <p class="formula mb-2"><?php echo $h((string)($ci['formula'] ?? 'N/A')); ?></p>
                  <div class="small text-muted mb-1">Fuentes de valores</div>
                  <ul class="small mb-2">
                    <?php foreach ($ciSources as $src): ?>
                      <li><?php echo $h((string)$src); ?></li>
                    <?php endforeach; ?>
                  </ul>
                  <div class="small text-muted mb-1">Resultado actual</div>
                  <div class="small mb-2"><?php echo $h((string)($ci['resultado'] ?? 'N/A')); ?></div>
                  <div class="small text-muted mb-1">Interpretacion</div>
                  <div class="small mb-2"><?php echo $h((string)($ci['interpretacion'] ?? '')); ?></div>
                  <div class="small text-muted mb-1">Alerta al analista</div>
                  <div class="small"><?php echo $h((string)($ci['alerta'] ?? '')); ?></div>
                </div>
              </div>
            <?php endforeach; ?>
            <?php if ($capitalItems === []): ?>
              <div class="col-12">
                <div class="small text-muted">No hay datos suficientes para construir el semaforo ejecutivo de capacidad de capital.</div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
            <div>
              <h2 class="h6 mb-1">Tendencia mensual automatica (indicadores WACC) <?php echo $tip('Se guarda automaticamente por mes para esta area/anio. El panel resume ultimo valor, promedio, minimo, maximo y delta contra el mes anterior.'); ?></h2>
              <div class="small text-muted">
                Guardado automatico por mes con actualizacion sobre el mismo corte mensual. Incluye estadisticos para ver tendencia.
              </div>
            </div>
            <?php if ((bool)($monthlyMetricSummary['available'] ?? false) === true): ?>
              <?php $latestMonthValue = (int)($monthlyMetricSummary['latest_month'] ?? 0); ?>
              <?php $latestYearValue = (int)($monthlyMetricSummary['latest_year'] ?? 0); ?>
              <span class="badge text-bg-secondary">Corte: <?php echo $h($monthName($latestMonthValue)); ?> <?php echo $latestYearValue; ?></span>
            <?php endif; ?>
          </div>

          <?php $monthlyStats = isset($monthlyMetricSummary['stats']) && is_array($monthlyMetricSummary['stats']) ? (array)$monthlyMetricSummary['stats'] : []; ?>
          <?php $monthlyStatConfig = [
            ['key' => 'wacc_pct', 'label' => 'WACC', 'unit' => 'pct'],
            ['key' => 'rf_pct', 'label' => 'Rf', 'unit' => 'pct'],
            ['key' => 'rm_pct', 'label' => 'Rm', 'unit' => 'pct'],
            ['key' => 'kd_pre_tax_pct', 'label' => 'Kd', 'unit' => 'pct'],
            ['key' => 'wd_pct', 'label' => 'D/V', 'unit' => 'pct'],
            ['key' => 'spread_roa_wacc_pp', 'label' => 'Spread ROA-WACC', 'unit' => 'pp'],
            ['key' => 'eva_cop', 'label' => 'EVA', 'unit' => 'cop'],
            ['key' => 'risk_count', 'label' => 'Riesgos', 'unit' => 'int'],
          ]; ?>
          <?php
            $formatMonthlyMetric = static function ($value, string $unit) use ($formatPct, $formatMoney): string {
              if ($value === null) {
                return 'N/A';
              }
              $num = (float)$value;
              if ($unit === 'pct') {
                return $formatPct($num);
              }
              if ($unit === 'pp') {
                return number_format($num, 2, ',', '.') . ' pp';
              }
              if ($unit === 'cop') {
                return $formatMoney($num) . ' COP';
              }
              if ($unit === 'int') {
                return number_format($num, 0, ',', '.');
              }
              return number_format($num, 2, ',', '.');
            };
          ?>

          <?php if ((bool)($monthlyMetricSummary['available'] ?? false) === true): ?>
            <div class="row g-3 mb-3">
              <?php foreach ($monthlyStatConfig as $cfg): ?>
                <?php $k = (string)($cfg['key'] ?? ''); ?>
                <?php $unit = (string)($cfg['unit'] ?? 'pct'); ?>
                <?php $s = isset($monthlyStats[$k]) && is_array($monthlyStats[$k]) ? (array)$monthlyStats[$k] : []; ?>
                <div class="col-md-4 col-lg-3">
                  <div class="border rounded p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <div class="small fw-semibold"><?php echo $h((string)($cfg['label'] ?? $k)); ?></div>
                      <span class="badge text-bg-<?php echo $h($trendStateBadgeClass((string)($s['state'] ?? 'sin_dato'))); ?>">
                        <?php echo $h((string)($s['state'] ?? 'sin_dato')); ?>
                      </span>
                    </div>
                    <div class="small text-muted">Ultimo: <strong><?php echo $h($formatMonthlyMetric($s['latest'] ?? null, $unit)); ?></strong></div>
                    <div class="small text-muted">Delta: <?php echo $h($formatMonthlyMetric($s['delta'] ?? null, $unit)); ?></div>
                    <div class="small text-muted">Promedio: <?php echo $h($formatMonthlyMetric($s['avg'] ?? null, $unit)); ?></div>
                    <div class="small text-muted">Min/Max: <?php echo $h($formatMonthlyMetric($s['min'] ?? null, $unit)); ?> / <?php echo $h($formatMonthlyMetric($s['max'] ?? null, $unit)); ?></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <div class="border rounded p-2">
                  <div class="small text-muted mb-1">Tendencia Rf, Rm y WACC</div>
                  <div class="chart-wrap"><canvas id="chart-rf-rm-wacc"></canvas></div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="border rounded p-2">
                  <div class="small text-muted mb-1">Tendencia D/V y Kd</div>
                  <div class="chart-wrap"><canvas id="chart-dv-kd"></canvas></div>
                </div>
              </div>
            </div>
          <?php else: ?>
            <div class="small text-muted mb-3">Aun no hay historial mensual para esta area y anio.</div>
          <?php endif; ?>

          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr>
                  <th>Mes</th>
                  <th>Rf</th>
                  <th>Rm</th>
                  <th>BetaU</th>
                  <th>Kd</th>
                  <th>WACC</th>
                  <th>D/V</th>
                  <th>Spread ROA-WACC</th>
                  <th>EVA (COP)</th>
                  <th>Riesgos</th>
                  <th>Decision</th>
                  <th>Actualizado</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($monthlyMetricRows as $mRow): ?>
                  <?php $mr = is_array($mRow) ? (array)$mRow : []; ?>
                  <tr>
                    <td><strong><?php echo $h($monthName((int)($mr['mes'] ?? 0))); ?></strong></td>
                    <td><?php echo $formatPct(isset($mr['rf_pct']) ? (float)$mr['rf_pct'] : null); ?></td>
                    <td><?php echo $formatPct(isset($mr['rm_pct']) ? (float)$mr['rm_pct'] : null); ?></td>
                    <td><?php echo $formatRatio(isset($mr['beta_u']) ? (float)$mr['beta_u'] : null); ?></td>
                    <td><?php echo $formatPct(isset($mr['kd_pre_tax_pct']) ? (float)$mr['kd_pre_tax_pct'] : null); ?></td>
                    <td><?php echo $formatPct(isset($mr['wacc_pct']) ? (float)$mr['wacc_pct'] : null); ?></td>
                    <td><?php echo $formatPct(isset($mr['wd_pct']) ? (float)$mr['wd_pct'] : null); ?></td>
                    <td><?php echo isset($mr['spread_roa_wacc_pp']) && $mr['spread_roa_wacc_pp'] !== null ? number_format((float)$mr['spread_roa_wacc_pp'], 2, ',', '.') . ' pp' : 'N/A'; ?></td>
                    <td><?php echo isset($mr['eva_cop']) && $mr['eva_cop'] !== null ? $formatMoney((float)$mr['eva_cop']) : 'N/A'; ?></td>
                    <td><?php echo (int)($mr['risk_count'] ?? 0); ?></td>
                    <td><?php echo $h((string)($mr['decision_estado'] ?? 'sin_dato')); ?></td>
                    <td><?php echo $h((string)($mr['updated_at'] ?? '')); ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if ($monthlyMetricRows === []): ?>
                  <tr>
                    <td colspan="12" class="text-muted">Sin historial mensual para este anio.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-2">Sensibilidades (Damodaran)</h2>
          <div class="small text-muted mb-3">Compara WACC y creacion de valor en escenarios base, conservador y optimista.</div>
          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr>
                  <th>Escenario</th>
                  <th>Ke</th>
                  <th>Kd</th>
                  <th>Wd</th>
                  <th>We</th>
                  <th>WACC</th>
                  <th>VPN (COP)</th>
                  <th>EVA (COP)</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($sensitivityRows as $scenario): ?>
                  <?php $scenarioData = is_array($scenario) ? $scenario : []; ?>
                  <tr>
                    <td><?php echo $h((string)($scenarioData['label'] ?? 'Escenario')); ?></td>
                    <td><?php echo $formatPct(isset($scenarioData['ke_pct']) ? (float)$scenarioData['ke_pct'] : null); ?></td>
                    <td><?php echo $formatPct(isset($scenarioData['kd_pct']) ? (float)$scenarioData['kd_pct'] : null); ?></td>
                    <td><?php echo $formatPct(isset($scenarioData['wd_pct']) ? (float)$scenarioData['wd_pct'] : null); ?></td>
                    <td><?php echo $formatPct(isset($scenarioData['we_pct']) ? (float)$scenarioData['we_pct'] : null); ?></td>
                    <td><strong><?php echo $formatPct(isset($scenarioData['wacc_pct']) ? (float)$scenarioData['wacc_pct'] : null); ?></strong></td>
                    <td><?php echo isset($scenarioData['vpn']) && $scenarioData['vpn'] !== null ? $formatMoney((float)$scenarioData['vpn']) : 'N/A'; ?></td>
                    <td><?php echo isset($scenarioData['eva']) && $scenarioData['eva'] !== null ? $formatMoney((float)$scenarioData['eva']) : 'N/A'; ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if ($sensitivityRows === []): ?>
                  <tr>
                    <td colspan="8" class="text-muted">Sin datos de sensibilidad para este corte.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div id="wacc-sec-diagnostico" class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-2">Indicadores actuales (corte <?php echo (int)($indicatorSnapshot['source_year'] ?? (int)$selectedYear); ?>)</h2>
          <div class="small text-muted mb-3">
            <?php echo $h((string)($indicatorSnapshot['headline'] ?? 'Sin lectura de indicadores para el corte seleccionado.')); ?>
          </div>
          <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge text-bg-success">Fortalezas: <?php echo (int)($indicatorSnapshot['strengths_count'] ?? 0); ?></span>
            <span class="badge text-bg-danger">Riesgos: <?php echo (int)($indicatorSnapshot['risks_count'] ?? 0); ?></span>
            <span class="badge text-bg-warning text-dark">Observaciones: <?php echo (int)($indicatorSnapshot['observations_count'] ?? 0); ?></span>
            <span class="badge text-bg-secondary">Score: <?php echo (int)($indicatorSnapshot['score'] ?? 0); ?></span>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr>
                  <th>Indicador</th>
                  <th>Valor</th>
                  <th>Estado</th>
                  <th>Lectura</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ((array)($indicatorSnapshot['diagnostics'] ?? []) as $diag): ?>
                  <tr>
                    <td><?php echo $h((string)($diag['nombre'] ?? '')); ?></td>
                    <td><?php echo $h($formatDiagnosticValue((array)$diag)); ?></td>
                    <td><span class="badge text-bg-<?php echo $h($stateBadgeClass((string)($diag['estado'] ?? 'observacion'))); ?>"><?php echo $h((string)($diag['estado'] ?? 'observacion')); ?></span></td>
                    <td class="small"><?php echo $h((string)($diag['lectura'] ?? '')); ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if ((array)($indicatorSnapshot['diagnostics'] ?? []) === []): ?>
                  <tr>
                    <td colspan="4" class="text-muted">No hay indicadores calculados para este corte.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <?php if ((array)($indicatorSnapshot['priorities'] ?? []) !== []): ?>
            <div class="mt-3">
              <div class="small text-muted mb-1">Prioridades sugeridas</div>
              <ul class="mb-0">
                <?php foreach ((array)($indicatorSnapshot['priorities'] ?? []) as $priority): ?>
                  <li>
                    <strong><?php echo $h((string)($priority['titulo'] ?? 'Prioridad')); ?>:</strong>
                    <?php echo $h((string)($priority['detalle'] ?? '')); ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-2">Directriz rentable y saludable</h2>
          <div class="small text-muted mb-3"><?php echo $h((string)($directriz['mensaje'] ?? '')); ?></div>
          <div class="row g-3">
            <?php foreach ((array)($directriz['items'] ?? []) as $item): ?>
              <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small"><?php echo $h((string)($item['titulo'] ?? 'Directriz')); ?></strong>
                    <span class="badge text-bg-<?php echo $h($stateBadgeClass((string)($item['estado'] ?? 'observacion'))); ?>"><?php echo $h((string)($item['estado'] ?? 'observacion')); ?></span>
                  </div>
                  <div class="small text-muted"><?php echo $h((string)($item['detalle'] ?? '')); ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div id="wacc-sec-estrategia" class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-2">Ruta de valor para empresa en marcha</h2>
          <div class="small text-muted mb-1"><?php echo $h((string)($strategicRoute['headline'] ?? 'Ruta de ejecucion financiera basada en indicadores y costo de capital.')); ?></div>
          <div class="small text-muted mb-2"><?php echo $h((string)($strategicRoute['contexto'] ?? '')); ?></div>
          <div class="academy-box small mb-3">
            <strong>Foco de accionistas:</strong>
            <?php echo $h((string)($strategicRoute['shareholders_focus'] ?? 'Alinear rentabilidad operativa y costo de capital en cada horizonte.')); ?>
          </div>

          <?php $kpisBase = isset($strategicRoute['kpis_base']) && is_array($strategicRoute['kpis_base']) ? (array)$strategicRoute['kpis_base'] : []; ?>
          <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge text-bg-primary">WACC: <?php echo $formatPct(isset($kpisBase['wacc_pct']) ? (float)$kpisBase['wacc_pct'] : null); ?></span>
            <span class="badge text-bg-secondary">ROA: <?php echo $formatPct(isset($kpisBase['roa_pct']) ? (float)$kpisBase['roa_pct'] : null); ?></span>
            <span class="badge text-bg-info">Spread ROA-WACC: <?php echo isset($kpisBase['spread_roa_wacc_pp']) && $kpisBase['spread_roa_wacc_pp'] !== null ? number_format((float)$kpisBase['spread_roa_wacc_pp'], 2, ',', '.') . ' pp' : 'N/A'; ?></span>
            <span class="badge text-bg-success">Fortalezas: <?php echo (int)($kpisBase['fortalezas'] ?? 0); ?></span>
            <span class="badge text-bg-danger">Riesgos: <?php echo (int)($kpisBase['riesgos'] ?? 0); ?></span>
            <span class="badge text-bg-dark">Score: <?php echo (int)($kpisBase['score'] ?? 0); ?></span>
          </div>

          <?php $horizontes = isset($strategicRoute['horizontes']) && is_array($strategicRoute['horizontes']) ? (array)$strategicRoute['horizontes'] : []; ?>
          <div class="row g-3">
            <?php foreach ($horizontes as $horizonte): ?>
              <?php $hData = is_array($horizonte) ? (array)$horizonte : []; ?>
              <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                  <div class="fw-semibold small"><?php echo $h((string)($hData['plazo'] ?? 'Plazo')); ?></div>
                  <div class="small text-muted mb-2"><?php echo $h((string)($hData['objetivo'] ?? '')); ?></div>
                  <?php $metas = isset($hData['metas']) && is_array($hData['metas']) ? (array)$hData['metas'] : []; ?>
                  <ol class="small mb-0">
                    <?php foreach ($metas as $meta): ?>
                      <li><?php echo $h((string)$meta); ?></li>
                    <?php endforeach; ?>
                  </ol>
                </div>
              </div>
            <?php endforeach; ?>
            <?php if ($horizontes === []): ?>
              <div class="col-12">
                <div class="small text-muted">No hay ruta estrategica definida para este corte.</div>
              </div>
            <?php endif; ?>
          </div>

          <?php $metasAccionistas = isset($strategicRoute['metas_accionistas']) && is_array($strategicRoute['metas_accionistas']) ? (array)$strategicRoute['metas_accionistas'] : []; ?>
          <?php $metasRows = isset($metasAccionistas['rows']) && is_array($metasAccionistas['rows']) ? (array)$metasAccionistas['rows'] : []; ?>
          <div class="mt-4">
            <h3 class="h6 mb-2">Metas accionistas 2026-2028 con fundamento</h3>
            <div class="small text-muted mb-2">
              <?php echo $h((string)($metasAccionistas['nota'] ?? 'Metas de referencia para alinear estrategia financiera con expectativas de accionistas.')); ?>
            </div>
            <div class="table-responsive">
              <table class="table table-sm align-middle">
                <thead>
                  <tr>
                    <th>Indicador</th>
                    <th>Base</th>
                    <th>Meta 2026</th>
                    <th>Meta 2027</th>
                    <th>Meta 2028</th>
                    <th>Semaforo actual</th>
                    <th>Responsable</th>
                    <th>Fundamento</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($metasRows as $goalRow): ?>
                    <?php $g = is_array($goalRow) ? (array)$goalRow : []; ?>
                    <?php $unit = (string)($g['unidad'] ?? ''); ?>
                    <?php $target2026Label = trim((string)($g['target_2026_label'] ?? '')); ?>
                    <?php $target2027Label = trim((string)($g['target_2027_label'] ?? '')); ?>
                    <?php $target2028Label = trim((string)($g['target_2028_label'] ?? '')); ?>
                    <tr>
                      <td><?php echo $h((string)($g['indicador'] ?? 'Indicador')); ?></td>
                      <td><?php echo $h($formatGoalValue($g['base'] ?? null, $unit)); ?></td>
                      <td><?php echo $h($target2026Label !== '' ? $target2026Label : $formatGoalValue($g['target_2026'] ?? null, $unit)); ?></td>
                      <td><?php echo $h($target2027Label !== '' ? $target2027Label : $formatGoalValue($g['target_2027'] ?? null, $unit)); ?></td>
                      <td><?php echo $h($target2028Label !== '' ? $target2028Label : $formatGoalValue($g['target_2028'] ?? null, $unit)); ?></td>
                      <td>
                        <span class="badge text-bg-<?php echo $h($goalStateClass((string)($g['semaforo_estado'] ?? 'sin_dato'))); ?>">
                          <?php echo $h((string)($g['semaforo_label'] ?? 'Sin dato')); ?>
                        </span>
                      </td>
                      <td class="small"><?php echo $h((string)($g['responsable'] ?? '')); ?></td>
                      <td class="small"><?php echo $h((string)($g['fundamento'] ?? '')); ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($metasRows === []): ?>
                    <tr>
                      <td colspan="8" class="text-muted">No hay metas accionistas configuradas para este corte.</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <div id="wacc-sec-trazabilidad" class="card shadow-sm">
        <div class="card-body">
          <h2 class="h6 mb-3">Trazabilidad de formulas (alineado a tu Excel)</h2>
          <div class="row g-3">
            <div class="col-md-6">
              <div class="small text-muted mb-1">Beta apalancado</div>
              <p class="formula mb-2">BetaL = BetaU * (1 + (1 - T) * (D / E))</p>
              <div class="small text-muted">Resultado: <?php echo $formatRatio(isset($metrics['beta_l']) ? (float)$metrics['beta_l'] : null); ?></div>
            </div>
            <div class="col-md-6">
              <div class="small text-muted mb-1">Ke por CAPM ajustado</div>
              <p class="formula mb-2">Ke = Rf + Beta_aplicado * (Rm - Rf) + Prima_pais + Prima_tamano + Prima_especifica</p>
              <div class="small text-muted">Resultado: <?php echo $formatPct(isset($metrics['ke_capm_pct']) ? (float)$metrics['ke_capm_pct'] : null); ?></div>
            </div>
            <div class="col-md-6">
              <div class="small text-muted mb-1">Pesos de estructura</div>
              <p class="formula mb-2">Wd = D / (D + E) | We = E / (D + E)</p>
              <div class="small text-muted">Wd: <?php echo $formatPct(isset($metrics['wd_pct']) ? (float)$metrics['wd_pct'] : null); ?> | We: <?php echo $formatPct(isset($metrics['we_pct']) ? (float)$metrics['we_pct'] : null); ?></div>
            </div>
            <div class="col-md-6">
              <div class="small text-muted mb-1">WACC</div>
              <p class="formula mb-2">WACC = (We * Ke) + (Wd * Kd * (1 - T))</p>
              <div class="small text-muted">Resultado: <?php echo $formatPct(isset($metrics['wacc_pct']) ? (float)$metrics['wacc_pct'] : null); ?></div>
            </div>
            <div class="col-md-6">
              <div class="small text-muted mb-1">Escudo fiscal anual</div>
              <p class="formula mb-2">Ahorro fiscal = Interes anual estimado * T</p>
              <div class="small text-muted">Resultado: <?php echo $formatMoney((float)($metrics['ahorro_fiscal_anual_estimado'] ?? 0.0)); ?> COP</div>
            </div>
            <div class="col-md-6">
              <div class="small text-muted mb-1">EVA</div>
              <p class="formula mb-2">EVA = NOPAT - (Capital invertido * WACC)</p>
              <div class="small text-muted">Resultado: <?php echo isset($metrics['eva']) && $metrics['eva'] !== null ? $formatMoney((float)$metrics['eva']) . ' COP' : 'N/A'; ?></div>
            </div>
          </div>

          <hr class="my-4">
          <h3 class="h6 mb-2">Glosario de variables (para analista)</h3>
          <div class="table-responsive mb-3">
            <table class="table table-sm align-middle">
              <thead>
                <tr>
                  <th>Variable</th>
                  <th>Que significa</th>
                  <th>Fuente de dato en el modulo</th>
                  <th>Valor actual</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td><code>BetaU</code></td>
                  <td>Beta desapalancada del sector (sin deuda).</td>
                  <td>Campo <code>beta_u</code> (tomado de Damodaran por sector).</td>
                  <td><?php echo $betaUCalc !== null ? number_format($betaUCalc, 4, ',', '.') : 'N/A'; ?></td>
                </tr>
                <tr>
                  <td><code>T</code></td>
                  <td>Tasa efectiva de impuesto corporativo.</td>
                  <td>Campo <code>impuesto_pct</code>.</td>
                  <td><?php echo $impuestoRateCalc !== null ? number_format($impuestoRateCalc, 4, ',', '.') . ' (' . number_format((float)$impuestoPctCalc, 2, ',', '.') . '%)' : 'N/A'; ?></td>
                </tr>
                <tr>
                  <td><code>D</code></td>
                  <td>Deuda financiera aplicada al calculo.</td>
                  <td><?php echo $h($fuenteDeudaTabla); ?></td>
                  <td><?php echo $deudaCalc !== null ? $formatMoney($deudaCalc) . ' COP' : 'N/A'; ?></td>
                </tr>
                <tr>
                  <td><code>E</code></td>
                  <td>Patrimonio (equity) aplicado al calculo.</td>
                  <td><?php echo $h($fuentePatrimonioTabla); ?></td>
                  <td><?php echo $patrimonioCalc !== null ? $formatMoney($patrimonioCalc) . ' COP' : 'N/A'; ?></td>
                </tr>
                <tr>
                  <td><code>D/E</code></td>
                  <td>Relacion deuda/patrimonio usada para reapalancar beta.</td>
                  <td>Derivado de <code>D</code> y <code>E</code>.</td>
                  <td><?php echo $deRatioCalc !== null ? number_format($deRatioCalc, 4, ',', '.') : 'N/A'; ?></td>
                </tr>
                <tr>
                  <td><code>BetaL</code></td>
                  <td>Beta apalancada (con efecto de deuda).</td>
                  <td>Calculada por motor CAPM del modulo.</td>
                  <td><?php echo $betaLCalc !== null ? number_format($betaLCalc, 4, ',', '.') : 'N/A'; ?></td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="small text-muted mb-1">Sustitucion numerica de la formula de beta apalancada</div>
          <p class="formula mb-0">BetaL = BetaU * (1 + (1 - T) * (D / E))</p>
          <div class="small text-muted mt-2"><?php echo $h($betaLSubstitucion); ?></div>
        </div>
      </div>
      </div>
    <?php endif; ?>

    <?php if ($selectedTab === 'mm'): ?>
      <div class="row g-3 mb-3">
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="small text-muted">Ku (sin deuda)</div>
              <div class="h5 mb-0"><?php echo $formatPct(isset($metrics['ku_pct']) ? (float)$metrics['ku_pct'] : null); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="small text-muted">Ke MM (con impuestos)</div>
              <div class="h5 mb-0"><?php echo $formatPct(isset($metrics['ke_mm_pct']) ? (float)$metrics['ke_mm_pct'] : null); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="small text-muted">Escudo fiscal</div>
              <div class="h5 mb-0"><?php echo $formatMoney((float)($metrics['tax_shield_valor'] ?? 0.0)); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="small text-muted">Vl MM (si Vu > 0)</div>
              <div class="h5 mb-0"><?php echo isset($metrics['vl_mm_valor']) && $metrics['vl_mm_valor'] !== null ? $formatMoney((float)$metrics['vl_mm_valor']) : 'N/A'; ?></div>
            </div>
          </div>
        </div>
      </div>

      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-3">Modelo MM integrado</h2>
          <div class="row g-3">
            <div class="col-md-6">
              <div class="small text-muted mb-1">Proposicion II con impuestos</div>
              <p class="formula mb-2">Ke_MM = Ku + (Ku - Kd) * (1 - T) * (D / E)</p>
              <div class="small text-muted">Ke_MM: <?php echo $formatPct(isset($metrics['ke_mm_pct']) ? (float)$metrics['ke_mm_pct'] : null); ?></div>
            </div>
            <div class="col-md-6">
              <div class="small text-muted mb-1">Valor de la firma apalancada</div>
              <p class="formula mb-2">Vl = Vu + (T * D)</p>
              <div class="small text-muted">Vu: <?php echo $formatMoney((float)($metrics['vu_valor'] ?? 0.0)); ?> | Vl: <?php echo isset($metrics['vl_mm_valor']) && $metrics['vl_mm_valor'] !== null ? $formatMoney((float)$metrics['vl_mm_valor']) : 'N/A'; ?></div>
            </div>
          </div>
        </div>
      </div>

      <div class="card shadow-sm">
        <div class="card-body">
          <h2 class="h6">Notas</h2>
          <ul class="mb-0">
            <li>Si quieres recalcular MM con otro nivel de deuda, cambia el valor de deuda en la pestaña CAPM + WACC.</li>
            <li>Si cargas creditos y activas el uso de saldos, la deuda se toma automaticamente desde el control de creditos.</li>
            <li>El campo Vu es opcional y permite valorar Vl por escudo fiscal.</li>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($selectedTab === 'creditos'): ?>
      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="small text-muted">Creditos activos</div>
              <div class="h5 mb-0"><?php echo (int)($metrics['credito_rows_count'] ?? 0); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="small text-muted">Saldo total creditos</div>
              <div class="h5 mb-0"><?php echo $formatMoney((float)($metrics['saldo_creditos'] ?? 0.0)); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <div class="small text-muted">Kd promedio por saldo</div>
              <div class="h5 mb-0"><?php echo $formatPct(isset($metrics['kd_creditos_pct']) ? (float)$metrics['kd_creditos_pct'] : null); ?></div>
            </div>
          </div>
        </div>
      </div>

      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6 mb-3">Creditos cargados</h2>
          <div class="table-responsive">
            <table class="table table-sm table-striped">
              <thead>
                <tr>
                  <th>Codigo</th>
                  <th>Entidad</th>
                  <th>Producto</th>
                  <th>Saldo actual</th>
                  <th>Tasa EA</th>
                  <th>Cuota</th>
                  <th>Inicio</th>
                  <th>Fin</th>
                  <th>Fuente</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ((array)$creditRows as $credit): ?>
                  <tr>
                    <td><?php echo $h((string)($credit['codigo_credito'] ?? '')); ?></td>
                    <td><?php echo $h((string)($credit['entidad'] ?? '')); ?></td>
                    <td><?php echo $h((string)($credit['producto'] ?? '')); ?></td>
                    <td><?php echo $formatMoney((float)($credit['saldo_actual'] ?? 0.0)); ?></td>
                    <td><?php echo $formatPct((float)($credit['tasa_efectiva_anual_pct'] ?? 0.0)); ?></td>
                    <td><?php echo $formatMoney((float)($credit['cuota_mensual'] ?? 0.0)); ?></td>
                    <td><?php echo $h((string)($credit['fecha_inicio'] ?? '')); ?></td>
                    <td><?php echo $h((string)($credit['fecha_fin'] ?? '')); ?></td>
                    <td><?php echo $h((string)($credit['fuente_documento'] ?? '')); ?></td>
                    <td>
                      <form method="post" onsubmit="return confirm('Eliminar este credito del control?');">
                        <input type="hidden" name="action" value="delete_credito">
                        <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                        <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                        <input type="hidden" name="tab" value="creditos">
              <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
                        <input type="hidden" name="credit_id" value="<?php echo (int)($credit['id'] ?? 0); ?>">
                        <button class="btn btn-outline-danger btn-sm">Quitar</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if ((array)$creditRows === []): ?>
                  <tr>
                    <td colspan="10" class="text-muted">
                      No hay creditos registrados para esta area/anio.
                      <?php if ($canCopyPreviousCredits): ?>
                        <form method="post" class="d-inline ms-2">
                          <input type="hidden" name="action" value="copy_creditos_prev_year">
                          <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                          <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                          <input type="hidden" name="tab" value="creditos">
              <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
                          <button class="btn btn-outline-primary btn-sm">Copiar desde <?php echo (int)$latestPreviousCreditYear; ?></button>
                        </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card shadow-sm">
        <div class="card-body">
          <h2 class="h6 mb-3">Agregar credito</h2>
          <form method="post" class="row g-3">
            <input type="hidden" name="action" value="add_credito">
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
            <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
            <input type="hidden" name="tab" value="creditos">
              <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">

            <div class="col-md-2">
              <label class="form-label">Codigo</label>
              <input class="form-control" name="codigo_credito" maxlength="40" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Entidad</label>
              <input class="form-control" name="entidad" maxlength="120">
            </div>
            <div class="col-md-3">
              <label class="form-label">Producto</label>
              <input class="form-control" name="producto" maxlength="120">
            </div>
            <div class="col-md-2">
              <label class="form-label">Fecha inicio</label>
              <input class="form-control" type="date" name="fecha_inicio">
            </div>
            <div class="col-md-2">
              <label class="form-label">Fecha fin</label>
              <input class="form-control" type="date" name="fecha_fin">
            </div>

            <div class="col-md-3">
              <label class="form-label">Saldo inicial</label>
              <input class="form-control" name="saldo_inicial" value="0">
            </div>
            <div class="col-md-3">
              <label class="form-label">Saldo actual</label>
              <input class="form-control" name="saldo_actual" value="0">
            </div>
            <div class="col-md-2">
              <label class="form-label">Cuota mensual</label>
              <input class="form-control" name="cuota_mensual" value="0">
            </div>
            <div class="col-md-2">
              <label class="form-label">Tasa EA (%)</label>
              <input class="form-control" name="tasa_efectiva_anual_pct" value="0">
            </div>
            <div class="col-md-2">
              <label class="form-label">Fuente</label>
              <select class="form-select" name="fuente_documento">
                <option value="">Seleccionar</option>
                <?php foreach ((array)$documentSources as $source): ?>
                  <option value="<?php echo $h((string)$source); ?>"><?php echo $h((string)$source); ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-10">
              <label class="form-label">Observaciones</label>
              <input class="form-control" name="observaciones" maxlength="255">
            </div>
            <div class="col-md-2 d-flex align-items-end">
              <button class="btn btn-primary w-100">Agregar</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>
  </main>
  <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('chart-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
  <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('sweetalert-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
  <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
  <script>
    (function () {
      const formatNumber = (value, decimals = 2) => {
        const num = Number(value);
        if (!Number.isFinite(num)) return 'N/D';
        return num.toLocaleString('es-CO', {
          minimumFractionDigits: decimals,
          maximumFractionDigits: decimals
        });
      };

      const formatPct = (value, decimals = 2) => {
        const num = Number(value);
        if (!Number.isFinite(num)) return 'N/D';
        return formatNumber(num, decimals) + '%';
      };

      const formatRatio = (value, decimals = 4) => {
        const num = Number(value);
        if (!Number.isFinite(num)) return 'N/D';
        return formatNumber(num, decimals);
      };

      const updateInputNumber = (name, value, decimals = 2) => {
        const input = document.querySelector(`[name="${name}"]`);
        if (!input) return;
        const num = Number(value);
        input.value = Number.isFinite(num) ? formatNumber(num, decimals) : '';
      };

      const setCapmText = (field, value) => {
        const nodes = document.querySelectorAll(`[data-capm-field="${field}"]`);
        if (!nodes.length) return;
        nodes.forEach((el) => {
          el.textContent = value;
        });
      };

      const setCapmHtml = (field, value, hidden = false) => {
        const nodes = document.querySelectorAll(`[data-capm-field="${field}"]`);
        if (!nodes.length) return;
        nodes.forEach((el) => {
          el.textContent = value;
          el.classList.toggle('d-none', !!hidden);
        });
      };

      const monthMap = {
        1: 'Ene', 2: 'Feb', 3: 'Mar', 4: 'Abr', 5: 'May', 6: 'Jun',
        7: 'Jul', 8: 'Ago', 9: 'Sep', 10: 'Oct', 11: 'Nov', 12: 'Dic'
      };

      const currentCutLabel = () => {
        const yearInput = document.querySelector('input[name="anio"], select[name="anio"]');
        const monthInput = document.querySelector('input[name="mes"], select[name="mes"]');
        const year = Number(yearInput ? yearInput.value : 0);
        const month = Number(monthInput ? monthInput.value : 0);
        return `${monthMap[month] || ('Mes ' + month)} ${year || ''}`.trim();
      };

      const deriveCapmState = (supuestos, apiSource) => {
        const rfPct = Number(supuestos.rf_pct || 0);
        const rmPct = Number(supuestos.rm_pct || 0);
        const betaU = Number(supuestos.beta_u || 0);
        const primaPais = Number(supuestos.prima_pais_pct || 0);
        const primaTamano = Number(supuestos.prima_tamano_pct || 0);
        const primaEspecifica = Number(supuestos.prima_especifica_pct || 0);
        const impuestoPct = Number(supuestos.impuesto_pct || 0);
        const deuda = Number(supuestos.deuda_valor || 0);
        const patrimonio = Number(supuestos.patrimonio_valor || 0);
        const betaNegocio = Number(supuestos.beta_tipo_negocio || 0);
        const betaActivo = Number(supuestos.beta_tipo_activo || 0);
        const deRatio = patrimonio !== 0 ? (deuda / patrimonio) : null;
        const impuestoRate = impuestoPct / 100;
        const betaL = deRatio !== null ? (betaU * (1 + ((1 - impuestoRate) * deRatio))) : null;
        const betaCandidatesPresent = [];
        if (betaL !== null && Number.isFinite(betaL) && betaL > 0.000001) betaCandidatesPresent.push('Beta L');
        if (betaNegocio > 0.000001) betaCandidatesPresent.push('Beta negocio');
        if (betaActivo > 0.000001) betaCandidatesPresent.push('Beta activo');
        const betaCandidatesMissing = ['Beta L', 'Beta negocio', 'Beta activo'].filter((label) => !betaCandidatesPresent.includes(label));
        const betaCandidateCount = betaCandidatesPresent.length;
        const betaValues = [];
        if (betaL !== null && Number.isFinite(betaL) && betaL > 0.000001) betaValues.push(betaL);
        if (betaNegocio > 0.000001) betaValues.push(betaNegocio);
        if (betaActivo > 0.000001) betaValues.push(betaActivo);
        const betaAplicado = betaValues.length ? (betaValues.reduce((acc, val) => acc + val, 0) / betaValues.length) : null;
        const marketPremium = rmPct - rfPct;
        const keBase = betaAplicado !== null ? (rfPct + (betaAplicado * marketPremium)) : null;
        const kePrimas = primaPais + primaTamano + primaEspecifica;
        const keCapm = keBase !== null ? (keBase + kePrimas) : null;
        const fuente = String(apiSource.fuente || '').toLowerCase();
        const selectedCut = currentCutLabel();
        let cutLabel = 'Sin trazabilidad de corte';
        let cutReading = 'El modulo todavia no confirma si la lectura usada corresponde exactamente al mes seleccionado.';
        let cutState = 'manual';
        if (fuente.includes('corte historico interno')) {
          const hasExact = fuente.includes('dato mensual exacto');
          const hasPrevious = fuente.includes('ultimo dato disponible <= corte');
          if (hasExact && hasPrevious) {
            cutState = 'mixto';
            cutLabel = 'Corte mixto';
            cutReading = `El corte ${selectedCut} combina datos exactos del mes con al menos una variable tomada del ultimo dato anterior disponible.`;
          } else if (hasPrevious) {
            cutState = 'anterior';
            cutLabel = 'Usa dato anterior';
            cutReading = `El corte ${selectedCut} no tiene todas las variables en el mes exacto; el modulo toma el ultimo dato menor o igual al corte.`;
          } else {
            cutState = 'exacto';
            cutLabel = 'Dato exacto del mes';
            cutReading = `El corte ${selectedCut} se esta leyendo con datos mensuales exactos para las variables historicas disponibles.`;
          }
        } else if (String(apiSource.updated_at || '') !== '') {
          cutState = 'vigente';
          cutLabel = 'Dato vigente posterior';
          cutReading = 'La fuente guardada fue consultada despues del corte seleccionado; conviene resincronizar para evitar mezclar meses.';
        }

        let stateLabel = 'Sin dato';
        let stateClass = 'secondary';
        let stateReason = 'Completa Rf, Rm y una beta valida para calcular Ke.';
        if (keCapm !== null && Number.isFinite(keCapm) && marketPremium !== null && betaAplicado !== null) {
          if (marketPremium <= 0 || betaAplicado <= 0) {
            stateLabel = 'Revisar base';
            stateClass = 'danger';
            stateReason = 'La prima de mercado o la beta aplicada no son consistentes para soportar el CAPM.';
          } else if (keCapm > 18 || betaAplicado > 1.60) {
            stateLabel = 'Ke alto';
            stateClass = 'danger';
            stateReason = 'El costo exigido por accionistas ya es alto o la sensibilidad al mercado esta muy elevada.';
          } else if (betaCandidateCount <= 1 || ['mixto', 'anterior', 'vigente'].includes(cutState)) {
            stateLabel = 'Base parcial';
            stateClass = 'warning text-dark';
            stateReason = 'El resultado sirve como referencia, pero la base de beta o del corte mensual todavia no esta completamente robusta.';
          } else if (keCapm <= 14 && betaAplicado <= 1.20) {
            stateLabel = 'Ke controlado';
            stateClass = 'success';
            stateReason = 'La exigencia del equity luce razonable y la base del CAPM se ve consistente para el corte seleccionado.';
          } else if (keCapm <= 18 && betaAplicado <= 1.60) {
            stateLabel = 'Ke exigente';
            stateClass = 'warning text-dark';
            stateReason = 'El equity exige una rentabilidad importante; conviene vigilar beta aplicada, prima pais y calidad del corte.';
          } else {
            stateLabel = 'Ke alto';
            stateClass = 'danger';
            stateReason = 'El costo exigido por accionistas ya es alto o la sensibilidad al mercado esta muy elevada.';
          }
        }

        let reading = 'El Bloque A convierte riesgo de mercado en una tasa minima exigida por accionistas (Ke).';
        if (keCapm !== null && Number.isFinite(keCapm)) {
          reading = `Ke actual ${formatPct(keCapm, 2)}: es la rentabilidad minima que un proyecto deberia superar para compensar a los accionistas.`;
        }
        let implication = 'Si Ke sube, el equity se vuelve mas exigente y proyectos con retornos moderados dejan de crear valor.';
        if (stateLabel === 'Ke controlado') {
          implication = 'La exigencia del equity luce razonable para el perfil actual; la prioridad es sostener prima mercado y beta bajo control.';
        } else if (stateLabel === 'Ke exigente' || stateLabel === 'Base parcial') {
          implication = 'El equity ya exige una rentabilidad importante; conviene vigilar beta aplicada, prima pais y calidad del corte antes de usarlo para decidir.';
        } else if (stateClass === 'danger') {
          implication = 'El costo del equity es alto o la base esta inconsistente; revisar beta, prima pais y retorno esperado del mercado antes de decidir.';
        }
        let simpleCause = 'El Ke sube principalmente por tres palancas: beta, prima de mercado (Rm - Rf) y primas adicionales.';
        if (betaAplicado !== null && betaAplicado > 1.60) {
          simpleCause = 'Hoy el Ke esta siendo empujado sobre todo por la beta aplicada alta. Aunque bajes un poco la prima pais, el efecto sera pequeno si la beta sigue elevada.';
        } else if (marketPremium > 5.50) {
          simpleCause = 'Hoy el Ke esta siendo empujado sobre todo por una prima de mercado alta. Aunque bajes un poco la prima pais, el efecto total seguira siendo limitado.';
        } else if (kePrimas > 2.50) {
          simpleCause = 'Hoy el Ke esta siendo empujado sobre todo por las primas adicionales. Alli si un ajuste manual puede mover mas el resultado.';
        }

        let betaLText = 'N/A';
        if (betaL !== null && Number.isFinite(betaL) && deRatio !== null) {
          betaLText = `BetaL = ${formatRatio(betaU, 4)} x (1 + (1 - ${formatRatio(impuestoRate, 4)}) x ${formatRatio(deRatio, 4)}) = ${formatRatio(betaL, 4)}`;
        }
        let betaSupportReading = `Beta aplicada con ${betaCandidateCount} referencia(s): ${betaCandidatesPresent.length ? betaCandidatesPresent.join(', ') : 'ninguna'}.`;
        if (betaCandidatesMissing.length) {
          betaSupportReading += ` Faltan: ${betaCandidatesMissing.join(', ')}.`;
        }
        let betaDidacticReading = 'Beta L sale de apalancar Beta U con deuda/patrimonio e impuesto. Las betas de negocio y activo son complementos opcionales para contrastar o afinar la sensibilidad final.';
        if (betaCandidateCount <= 1) {
          betaDidacticReading += ' Hoy el CAPM depende de muy pocas referencias de beta, por eso la lectura se marca con mayor cautela.';
        }
        const betaComponentTexts = [];
        if (betaL !== null && Number.isFinite(betaL) && betaL > 0.000001) betaComponentTexts.push(`Beta L ${formatRatio(betaL, 4)}`);
        if (betaNegocio > 0.000001) betaComponentTexts.push(`Beta negocio ${formatRatio(betaNegocio, 4)}`);
        if (betaActivo > 0.000001) betaComponentTexts.push(`Beta activo ${formatRatio(betaActivo, 4)}`);
        let marketTrace = 'Prima de mercado = Rm - Rf';
        if (Number.isFinite(rmPct) && Number.isFinite(rfPct) && Number.isFinite(marketPremium)) {
          marketTrace = `Prima de mercado = Rm - Rf = ${formatPct(rmPct, 2)} - ${formatPct(rfPct, 2)} = ${formatPct(marketPremium, 2)}`;
        }
        let betaAppliedTrace = 'Beta aplicado = promedio de las betas disponibles.';
        if (betaComponentTexts.length && betaAplicado !== null && Number.isFinite(betaAplicado)) {
          betaAppliedTrace = `Beta aplicado = promedio de ${betaComponentTexts.join(', ')} = ${formatRatio(betaAplicado, 4)}`;
        }
        let keTrace = 'Ke = Rf + Beta aplicado x (Rm - Rf) + primas';
        if (betaAplicado !== null && Number.isFinite(betaAplicado) && Number.isFinite(keCapm) && Number.isFinite(kePrimas)) {
          keTrace = `Ke = ${formatPct(rfPct, 2)} + ${formatRatio(betaAplicado, 4)} x ${formatPct(marketPremium, 2)} + ${formatPct(kePrimas, 2)} = ${formatPct(keCapm, 2)}`;
        }

        return {
          keCapm,
          marketPremium,
          betaAplicado,
          kePrimas,
          cutLabel,
          cutReading,
          selectedCut,
          betaCandidateCount,
          betaSupportReading,
          betaDidacticReading,
          betaMissingWarning: betaCandidatesMissing.length ? `Campos vacios o en cero: ${betaCandidatesMissing.join(', ')}. El modulo puede seguir calculando, pero con menor robustez analitica.` : '',
          betaLText,
          betaAppliedTrace,
          marketTrace,
          keTrace,
          stateLabel,
          stateClass,
          stateReason,
          simpleCause,
          reading,
          implication
        };
      };

      const updateWaccApiUi = (payload) => {
        if (!payload || typeof payload !== 'object') return;
        const supuestos = payload.supuestos || {};
        const apiSource = payload.api_source || {};

        updateInputNumber('rf_pct', supuestos.rf_pct, 2);
        updateInputNumber('rm_pct', supuestos.rm_pct, 2);
        updateInputNumber('beta_u', supuestos.beta_u, 4);
        updateInputNumber('prima_pais_pct', supuestos.prima_pais_pct, 2);
        updateInputNumber('prima_tamano_pct', supuestos.prima_tamano_pct, 2);
        updateInputNumber('prima_especifica_pct', supuestos.prima_especifica_pct, 2);
        updateInputNumber('impuesto_pct', supuestos.impuesto_pct, 2);

        updateInputNumber('api_rf_pct', apiSource.rf_pct, 2);
        updateInputNumber('api_rm_pct', apiSource.rm_pct, 2);
        updateInputNumber('api_beta_u', apiSource.beta_u, 4);
        updateInputNumber('api_impuesto_pct', apiSource.impuesto_pct, 2);
        updateInputNumber('api_embi_pct', apiSource.embi_pct, 2);
        updateInputNumber('api_cds_pct', apiSource.cds_pct, 2);
        updateInputNumber('embi_pct', apiSource.embi_pct, 2);
        updateInputNumber('cds_pct', apiSource.cds_pct, 2);

        const betaDisplay = document.querySelector('[data-sync-field="beta_u_display"]');
        if (betaDisplay) betaDisplay.textContent = formatRatio(supuestos.beta_u, 4);

        const primaDisplay = document.querySelector('[data-sync-field="prima_pais_pct_display"]');
        if (primaDisplay) primaDisplay.textContent = formatPct(supuestos.prima_pais_pct, 2);

        const embiDisplay = document.querySelector('[data-sync-field="api_embi_pct_display"]');
        if (embiDisplay) embiDisplay.textContent = Number(apiSource.embi_pct || 0) > 0 ? formatPct(apiSource.embi_pct, 2) : 'N/D';

        const cdsDisplay = document.querySelector('[data-sync-field="api_cds_pct_display"]');
        if (cdsDisplay) cdsDisplay.textContent = Number(apiSource.cds_pct || 0) > 0 ? formatPct(apiSource.cds_pct, 2) : 'N/D';

        const capm = deriveCapmState(supuestos, apiSource);
        setCapmText('ke_capm_pct', capm.keCapm !== null ? formatPct(capm.keCapm, 2) : 'N/D');
        setCapmText('market_premium_pct', Number.isFinite(capm.marketPremium) ? formatPct(capm.marketPremium, 2) : 'N/D');
        setCapmText('beta_aplicado', capm.betaAplicado !== null ? formatRatio(capm.betaAplicado, 4) : 'N/D');
        setCapmText('ke_primas_pct', Number.isFinite(capm.kePrimas) ? formatPct(capm.kePrimas, 2) : 'N/D');
        setCapmText('cut_label', capm.cutLabel);
        setCapmText('selected_cut_label', capm.selectedCut);
        setCapmText('cut_reading', capm.cutReading);
        setCapmText('beta_candidate_count', `${capm.betaCandidateCount} referencia(s)`);
        setCapmText('beta_support_reading', capm.betaSupportReading);
        setCapmText('reading', capm.reading);
        setCapmText('state_reason', capm.simpleCause);
        setCapmText('implication', capm.implication);
        setCapmText('beta_didactic_reading', capm.betaDidacticReading);
        setCapmText('beta_support_current', capm.betaSupportReading);
        setCapmHtml('beta_missing_warning', capm.betaMissingWarning, capm.betaMissingWarning === '');
        setCapmText('beta_l_substitucion', capm.betaLText);
        setCapmText('beta_applied_trace', capm.betaAppliedTrace);
        setCapmText('market_trace', capm.marketTrace);
        setCapmText('ke_trace', capm.keTrace);

        const stateBadge = document.querySelector('[data-capm-field="state_badge"]');
        if (stateBadge) {
          stateBadge.className = `badge text-bg-${capm.stateClass}`;
          stateBadge.textContent = capm.stateLabel;
        }
      };

      const forms = Array.from(document.querySelectorAll('form[data-ajax-submit="wacc-api"]'));
      forms.forEach((form) => {
        form.addEventListener('submit', async (event) => {
          event.preventDefault();
          const label = String(form.dataset.ajaxLabel || 'Procesando');
          const submitButton = form.querySelector('button[type="submit"], button:not([type])');
          if (submitButton) submitButton.disabled = true;

          try {
            const response = await fetch(window.location.href, {
              method: 'POST',
              body: new FormData(form),
              headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
              }
            });

            const payload = await response.json();
            if (!response.ok || !payload || payload.ok !== true) {
              const errorText = Array.isArray(payload?.errors) && payload.errors.length > 0
                ? payload.errors.join(' | ')
                : 'No fue posible completar la solicitud.';
              throw new Error(errorText);
            }

            updateWaccApiUi(payload.data || {});
            await Swal.fire({
              icon: 'success',
              title: label,
              text: Array.isArray(payload.messages) && payload.messages.length > 0
                ? payload.messages.join(' | ')
                : 'Actualización completada.',
              confirmButtonText: 'Aceptar'
            });
          } catch (error) {
            await Swal.fire({
              icon: 'error',
              title: label,
              text: error instanceof Error ? error.message : 'Ocurrió un error inesperado.',
              confirmButtonText: 'Entendido'
            });
          } finally {
            if (submitButton) submitButton.disabled = false;
          }
        });
      });
    })();

    (function () {
      const triggers = document.querySelectorAll('[data-bs-toggle="tooltip"]');
      triggers.forEach((el) => new bootstrap.Tooltip(el));
    })();

    (function () {
      const rows = <?php echo json_encode(array_values($monthlyMetricRows), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      if (!Array.isArray(rows) || rows.length < 2 || typeof Chart === 'undefined') {
        return;
      }

      const monthMap = {
        1: 'Ene', 2: 'Feb', 3: 'Mar', 4: 'Abr', 5: 'May', 6: 'Jun',
        7: 'Jul', 8: 'Ago', 9: 'Sep', 10: 'Oct', 11: 'Nov', 12: 'Dic'
      };
      const labels = rows.map((r) => {
        const m = Number(r.mes || 0);
        const y = Number(r.anio || 0);
        return (monthMap[m] || ('Mes ' + m)) + ' ' + y;
      });
      const toNumberOrNull = (v) => {
        if (v === null || v === undefined || v === '') return null;
        const n = Number(v);
        return Number.isFinite(n) ? n : null;
      };

      const rf = rows.map((r) => toNumberOrNull(r.rf_pct));
      const rm = rows.map((r) => toNumberOrNull(r.rm_pct));
      const wacc = rows.map((r) => toNumberOrNull(r.wacc_pct));
      const dv = rows.map((r) => toNumberOrNull(r.wd_pct));
      const kd = rows.map((r) => toNumberOrNull(r.kd_pre_tax_pct));
      const makeLineDataset = (label, data, color) => ({
        label,
        data,
        borderColor: color,
        backgroundColor: color,
        tension: 0.25,
        pointRadius: 4,
        pointHoverRadius: 6,
        pointHitRadius: 12,
        pointBorderWidth: 2,
        pointBackgroundColor: '#ffffff',
        pointBorderColor: color
      });
      const verticalHoverLinePlugin = {
        id: 'verticalHoverLinePlugin',
        afterDatasetsDraw(chart) {
          const active = chart.tooltip && Array.isArray(chart.tooltip.getActiveElements())
            ? chart.tooltip.getActiveElements()
            : [];
          if (!active.length) return;
          const ctx = chart.ctx;
          const x = active[0].element.x;
          const topY = chart.chartArea.top;
          const bottomY = chart.chartArea.bottom;
          ctx.save();
          ctx.beginPath();
          ctx.moveTo(x, topY);
          ctx.lineTo(x, bottomY);
          ctx.lineWidth = 1;
          ctx.setLineDash([4, 4]);
          ctx.strokeStyle = 'rgba(100, 116, 139, 0.8)';
          ctx.stroke();
          ctx.restore();
        }
      };

      const ctxMain = document.getElementById('chart-rf-rm-wacc');
      if (ctxMain) {
        new Chart(ctxMain, {
          plugins: [verticalHoverLinePlugin],
          type: 'line',
          data: {
            labels,
            datasets: [
              makeLineDataset('Rf', rf, '#0d6efd'),
              makeLineDataset('Rm', rm, '#198754'),
              makeLineDataset('WACC', wacc, '#dc3545')
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
              mode: 'nearest',
              axis: 'x',
              intersect: false
            },
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { ticks: { callback: (v) => v + '%' } } }
          }
        });
      }

      const ctxDebt = document.getElementById('chart-dv-kd');
      if (ctxDebt) {
        new Chart(ctxDebt, {
          plugins: [verticalHoverLinePlugin],
          type: 'line',
          data: {
            labels,
            datasets: [
              makeLineDataset('D/V', dv, '#6f42c1'),
              makeLineDataset('Kd', kd, '#fd7e14')
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
              mode: 'nearest',
              axis: 'x',
              intersect: false
            },
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { ticks: { callback: (v) => v + '%' } } }
          }
        });
      }
    })();

    (function () {
      const toggle = document.getElementById('toggle-compact-wacc');
      const container = document.getElementById('wacc-cards-container');
      if (!toggle || !container) return;

      const STORAGE_KEY = 'wacc_compact_mode';
      const cards = Array.from(container.querySelectorAll(':scope > .card'));
      if (cards.length === 0) return;

      const detailCards = cards.filter((_, idx) => idx >= 2);
      const state = { compact: localStorage.getItem(STORAGE_KEY) !== 'off' };

      const findCardTitle = (card, idx) => {
        const h2 = card.querySelector('.card-body h2.h6');
        if (h2 && h2.textContent) return h2.textContent.trim();
        const strong = card.querySelector('.card-body .fw-semibold');
        if (strong && strong.textContent) return strong.textContent.trim();
        return 'Bloque ' + (idx + 1);
      };

      detailCards.forEach((card, idx) => {
        const body = card.querySelector(':scope > .card-body');
        if (!body) return;
        body.dataset.compactManaged = '1';
        const title = findCardTitle(card, idx + 2);
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'compact-card-header mb-2';
        btn.textContent = title + ' (expandir)';
        btn.addEventListener('click', () => {
          const hidden = body.style.display === 'none';
          body.style.display = hidden ? '' : 'none';
          btn.textContent = title + (hidden ? ' (colapsar)' : ' (expandir)');
        });
        card.insertBefore(btn, body);
      });

      const applyState = () => {
        toggle.textContent = state.compact ? 'Vista compacta: ON' : 'Vista compacta: OFF';
        detailCards.forEach((card, idx) => {
          const body = card.querySelector(':scope > .card-body[data-compact-managed=\"1\"]');
          const btn = card.querySelector(':scope > .compact-card-header');
          if (!body || !btn) return;
          const title = findCardTitle(card, idx + 2);
          if (state.compact) {
            body.style.display = 'none';
            btn.textContent = title + ' (expandir)';
          } else {
            body.style.display = '';
            btn.textContent = title + ' (colapsar)';
          }
        });
      };

      toggle.addEventListener('click', () => {
        state.compact = !state.compact;
        localStorage.setItem(STORAGE_KEY, state.compact ? 'on' : 'off');
        applyState();
      });

      applyState();
    })();

    (function () {
      const nav = document.querySelector('#wacc-section-tabs');
      if (!nav) return;
      const links = Array.from(nav.querySelectorAll('a.nav-link[data-tab-target]'));
      if (links.length === 0) return;
      const sectionIds = ['wacc-sec-contexto', 'wacc-sec-supuestos', 'wacc-sec-diagnostico', 'wacc-sec-estrategia', 'wacc-sec-trazabilidad'];
      const sections = sectionIds
        .map((id) => document.getElementById(id))
        .filter((el) => !!el);

      const showSection = (targetId, focusId = '') => {
        sections.forEach((sec) => {
          sec.style.display = (sec.id === targetId) ? '' : 'none';
        });
        links.forEach((l) => l.classList.remove('active'));
        const activeLink = links.find((l) => String(l.dataset.tabTarget || '') === targetId && (focusId ? String(l.dataset.focusId || '') === focusId : true)) || links.find((l) => String(l.dataset.tabTarget || '') === targetId);
        if (activeLink) activeLink.classList.add('active');
        const focusEl = focusId ? document.getElementById(focusId) : document.getElementById(targetId);
        if (focusEl) {
          focusEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      };

      links.forEach((link) => {
        link.addEventListener('click', (ev) => {
          ev.preventDefault();
          const targetId = String(link.dataset.tabTarget || '');
          const focusId = String(link.dataset.focusId || '');
          if (!targetId) return;
          showSection(targetId, focusId);
        });
      });

      showSection('wacc-sec-contexto');
    })();

    (function () {
      const form = document.querySelector('form[action=""], form[data-ajax-submit="wacc-api"]');
      const starts = Array.from(document.querySelectorAll('[data-block-start]'));
      if (!form || starts.length === 0) return;

      const blockOrder = starts.map((el) => ({
        key: String(el.getAttribute('data-block-start') || ''),
        el
      })).filter((item) => item.key !== '');

      const groups = {};
      for (let i = 0; i < blockOrder.length; i++) {
        const current = blockOrder[i];
        const next = blockOrder[i + 1] ? blockOrder[i + 1].el : null;
        const items = [];
        let cursor = current.el;
        while (cursor && cursor !== next) {
          items.push(cursor);
          cursor = cursor.nextElementSibling;
        }
        groups[current.key] = items;
      }

      const tabToGroup = {
        'tab-bloque-capm': 'capm',
        'tab-bloque-wacc': 'wacc',
        'tab-bloque-decision': 'decision',
        'tab-bloque-sens': 'sens'
      };

      const showGroup = (groupKey) => {
        Object.keys(groups).forEach((key) => {
          const visible = key === groupKey;
          groups[key].forEach((node) => {
            node.style.display = visible ? '' : 'none';
          });
        });
      };

      Object.keys(tabToGroup).forEach((tabId) => {
        const btn = document.getElementById(tabId);
        const groupKey = tabToGroup[tabId];
        if (!btn || !groupKey) return;
        btn.addEventListener('shown.bs.tab', () => {
          showGroup(groupKey);
        });
      });

      showGroup('capm');
    })();
  </script>
</body>

</html>



