<?php

declare(strict_types=1);

$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$summary = (array)($report['summary'] ?? []);
$rows = (array)($report['rows'] ?? []);
$tableRows = isset($tableRows) && is_array($tableRows) ? $tableRows : $rows;
$tablePage = isset($tablePage) ? (int)$tablePage : 1;
$tableLimit = isset($tableLimit) ? (int)$tableLimit : 50;
$tableTotal = isset($tableTotal) ? (int)$tableTotal : count($rows);
$tablePages = isset($tablePages) ? (int)$tablePages : 1;
$selectedView = isset($selectedView) && is_string($selectedView) ? strtolower(trim($selectedView)) : 'panel';
if (!in_array($selectedView, ['panel', 'hoja', 'auditoria', 'analisis'], true)) {
  $selectedView = 'panel';
}
$selectedIncomeProfile = isset($selectedIncomeProfile) ? strtolower(trim((string)$selectedIncomeProfile)) : (string)($report['income_profile'] ?? 'niif');
if (!in_array($selectedIncomeProfile, ['niif', 'gerencial'], true)) {
  $selectedIncomeProfile = 'niif';
}
$incomeProfilePolicy = isset($incomeProfilePolicy) && is_array($incomeProfilePolicy) ? $incomeProfilePolicy : [];
$profileLocked = !empty($incomeProfilePolicy['is_locked']);
$incomeProfileLabel = (string)($report['income_profile_label'] ?? ($selectedIncomeProfile === 'gerencial' ? 'Gerencial (core + transaccional)' : 'NIIF (41 operativo / 42 no operativo)'));
$pageBaseQuery = 'area_id=' . (int)$selectedAreaId . '&anio=' . (int)$selectedYear . '&mode=' . urlencode((string)$selectedMode) . '&income_profile=' . urlencode($selectedIncomeProfile) . '&codigo=' . urlencode((string)$selectedCode) . '&limit=' . $tableLimit . '&view=' . urlencode($selectedView);
$selectedMonthly = (array)($report['selected_monthly'] ?? []);
$recommendedCalculationRows = isset($report['recommended_calculation_rows']) && is_array($report['recommended_calculation_rows']) ? $report['recommended_calculation_rows'] : [];
$inventoryRelatedCount = (int)($report['inventory_related_count'] ?? 0);
$componentChecklist = (array)($report['component_checklist'] ?? []);
$componentChecklistSummary = isset($componentChecklist['summary']) && is_array($componentChecklist['summary']) ? $componentChecklist['summary'] : [];
$selectedTarget = (array)($report['selected_target'] ?? []);
$selectedTargetValue = array_key_exists('meta', $selectedTarget) && $selectedTarget['meta'] !== null ? (float)$selectedTarget['meta'] : null;
$selectedTargetThresholdPct = array_key_exists('umbral_pct', $selectedTarget) && $selectedTarget['umbral_pct'] !== null ? (float)$selectedTarget['umbral_pct'] : null;
$selectedTargetNotes = trim((string)($selectedTarget['observacion'] ?? ''));
$selectedRecommendedTargetValue = array_key_exists('meta_recomendada', $selectedTarget) && $selectedTarget['meta_recomendada'] !== null ? (float)$selectedTarget['meta_recomendada'] : null;
$selectedRecommendedTargetNotes = trim((string)($selectedTarget['observacion_recomendada'] ?? ''));
$selectedAnnualValue = null;
foreach ($rows as $row) {
  if ((string)($row['codigo'] ?? '') !== (string)$selectedCode) {
    continue;
  }
  $selectedAnnualValue = $row['anual'] !== null ? (float)$row['anual'] : null;
  break;
}
$selectedTargetGap = ($selectedAnnualValue !== null && $selectedTargetValue !== null) ? ($selectedAnnualValue - $selectedTargetValue) : null;
$selectedTargetCompliance = ($selectedAnnualValue !== null && $selectedTargetValue !== null && abs($selectedTargetValue) > 0.000001)
  ? (($selectedAnnualValue / $selectedTargetValue) * 100.0)
  : null;
$hiddenInventoryCount = (int)($summary['ocultos_inventario'] ?? 0);
$analysis = isset($report['analysis']) && is_array($report['analysis']) ? $report['analysis'] : [];
$diagnostics = isset($analysis['diagnostics']) && is_array($analysis['diagnostics']) ? $analysis['diagnostics'] : [];
$strengths = isset($analysis['strengths']) && is_array($analysis['strengths']) ? $analysis['strengths'] : [];
$risks = isset($analysis['risks']) && is_array($analysis['risks']) ? $analysis['risks'] : [];
$observations = isset($analysis['observations']) && is_array($analysis['observations']) ? $analysis['observations'] : [];
$priorities = isset($analysis['priorities']) && is_array($analysis['priorities']) ? $analysis['priorities'] : [];
$analysisHeadline = trim((string)($analysis['headline'] ?? ''));
$analysisScore = (int)($analysis['score'] ?? 0);
$auditCritical = (int)($analysis['audit_critical'] ?? 0);
$auditMedium = (int)($analysis['audit_medium'] ?? 0);
$rowsByCode = [];
foreach ($rows as $row) {
  $rowCode = strtoupper(trim((string)($row['codigo'] ?? '')));
  if ($rowCode !== '') {
    $rowsByCode[$rowCode] = $row;
  }
}
$targetPresetLabels = [
  'ROI' => 'ROI (retorno sobre inversion)',
  'ROI_INV' => 'ROI_INV (retorno sobre inversion)',
  'ROIC' => 'ROIC (retorno sobre capital invertido)',
  'RETORNO_CAPITAL_INVERTIDO' => 'RETORNO_CAPITAL_INVERTIDO',
  'ROE' => 'ROE (retorno sobre patrimonio)',
  'RETORNO_PATRIMONIO' => 'RETORNO_PATRIMONIO',
  'ROCE' => 'ROCE (retorno sobre capital empleado)',
  'ROA' => 'ROA (retorno sobre activos)',
  'NOPAT' => 'NOPAT (utilidad operativa neta despues de impuestos)',
  'C_NOPAT' => 'C_NOPAT (alias operativo)',
];
$targetPresetMissing = [];
foreach ($targetPresetLabels as $presetCode => $presetLabel) {
  if (!isset($rowsByCode[$presetCode])) {
    $targetPresetMissing[$presetCode] = $presetLabel;
  }
}
$resolveFormula = static function ($code) use ($rowsByCode): string {
  $needle = strtoupper(trim((string)$code));
  if ($needle === '' || !isset($rowsByCode[$needle])) {
    return 'N/A';
  }
  $formula = trim((string)($rowsByCode[$needle]['formula'] ?? ''));
  return $formula !== '' ? $formula : 'N/A';
};
$resolveMeta = static function ($code) use ($rowsByCode): ?float {
  $needle = strtoupper(trim((string)$code));
  if ($needle === '' || !isset($rowsByCode[$needle])) {
    return null;
  }
  $meta = $rowsByCode[$needle]['meta'] ?? null;
  return $meta !== null ? (float)$meta : null;
};
$stateClass = static function ($state): string {
  $normalized = strtolower(trim((string)$state));
  if ($normalized === 'riesgo') {
    return 'danger';
  }
  if ($normalized === 'observacion') {
    return 'warning';
  }
  return 'success';
};
$diasCarteraDiag = null;
$diagnosticByCode = [];
foreach ($diagnostics as $diagRow) {
  $diagCode = strtoupper(trim((string)($diagRow['codigo'] ?? '')));
  if ($diagCode !== '') {
    $diagnosticByCode[$diagCode] = $diagRow;
  }
  if ($diasCarteraDiag === null && $diagCode === 'DIAS_CARTERA') {
    $diasCarteraDiag = $diagRow;
  }
}
$messages = isset($messages) && is_array($messages) ? $messages : [];
$errors = isset($errors) && is_array($errors) ? $errors : [];
$formulaBuilder = isset($formulaBuilder) && is_array($formulaBuilder) ? $formulaBuilder : [];
$builderIndicatorCode = (string)($formulaBuilder['selected_indicator_code'] ?? '');
$builderAccounts = isset($formulaBuilder['accounts']) && is_array($formulaBuilder['accounts']) ? $formulaBuilder['accounts'] : [];
$builderTerms = isset($formulaBuilder['terms']) && is_array($formulaBuilder['terms']) ? $formulaBuilder['terms'] : [];
$builderChecklistAccounts = [];
foreach ($builderAccounts as $accountRow) {
  $sourceType = strtolower(trim((string)($accountRow['source_type'] ?? 'account')));
  if ($sourceType !== 'account') {
    continue;
  }
  $accountCode = trim((string)($accountRow['cuenta_aux'] ?? ''));
  if ($accountCode === '') {
    continue;
  }
  $termValue = trim((string)($accountRow['term_value'] ?? ''));
  if ($termValue === '') {
    $termValue = 'ACC:' . $accountCode;
  }
  $key = strtoupper($termValue);
  if (isset($builderChecklistAccounts[$key])) {
    continue;
  }
  $builderChecklistAccounts[$key] = [
    'cuenta_aux' => $accountCode,
    'term_value' => $termValue,
    'nombre' => trim((string)($accountRow['nombre'] ?? '')),
    'clasificacion' => strtolower(trim((string)($accountRow['clasificacion'] ?? ''))),
  ];
}
$builderChecklistAccounts = array_values($builderChecklistAccounts);
$indicatorFormulaByCode = [];
foreach ($rows as $row) {
  $indicatorCode = (string)($row['codigo'] ?? '');
  if ($indicatorCode !== '') {
    $indicatorFormulaByCode[$indicatorCode] = (string)($row['formula'] ?? '');
  }
}
$builderCurrentFormula = (string)($indicatorFormulaByCode[$builderIndicatorCode] ?? '');
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn($path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim((string)$path, '/');
$buildTag = 'IND-20260408-1';
$selectedMonthNav = max(1, min(12, (int)($_GET['mes'] ?? date('n'))));
$selectedCompareYearNav = max(1900, (int)$selectedYear - 1);
$selectedCollectionAreaIdNav = max(1, (int)($_GET['recaudos_area_id'] ?? $selectedAreaId));
$indicadoresAnualesNavUrl = $url('finanzas/estados-financieros')
  . '?area_id=' . urlencode((string)$selectedAreaId)
  . '&recaudos_area_id=' . urlencode((string)$selectedCollectionAreaIdNav)
  . '&anio=' . urlencode((string)$selectedYear)
  . '&anio_comparar=' . urlencode((string)$selectedCompareYearNav)
  . '&mes=' . urlencode((string)$selectedMonthNav)
  . '&periodo_vista=mensual&vista=ejecutiva'
  . '&income_profile=' . urlencode((string)$selectedIncomeProfile)
  . '&modulo=indicadores&indicadores_view=anuales';
$graficosIndicadoresNavUrl = $url('finanzas/estados-financieros')
  . '?area_id=' . urlencode((string)$selectedAreaId)
  . '&recaudos_area_id=' . urlencode((string)$selectedCollectionAreaIdNav)
  . '&anio=' . urlencode((string)$selectedYear)
  . '&anio_comparar=' . urlencode((string)$selectedCompareYearNav)
  . '&mes=' . urlencode((string)$selectedMonthNav)
  . '&periodo_vista=mensual&vista=ejecutiva'
  . '&income_profile=' . urlencode((string)$selectedIncomeProfile)
  . '&modulo=indicadores&indicadores_view=graficos';
$avanceMensualNavUrl = $url('finanzas/indicadores')
  . '?area_id=' . urlencode((string)$selectedAreaId)
  . '&recaudos_area_id=' . urlencode((string)$selectedCollectionAreaIdNav)
  . '&anio=' . urlencode((string)$selectedYear)
  . '&mes=' . urlencode((string)$selectedMonthNav)
  . '&mode=' . urlencode((string)$selectedMode)
  . '&income_profile=' . urlencode((string)$selectedIncomeProfile)
  . '&view=panel';

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Indicadores financieros</title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
</head>
<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h4 m-0">Indicadores financieros <span class="badge text-bg-light border align-middle"><?php echo $h($buildTag); ?></span></h1>
      <div class="d-flex gap-2">
        <a
          class="btn btn-primary btn-sm"
          href="<?php echo $h($url('finanzas/indicadores')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mode=<?php echo $h((string)$selectedMode); ?>&income_profile=<?php echo $h($selectedIncomeProfile); ?>&codigo=<?php echo $h((string)$selectedCode); ?>&limit=<?php echo $tableLimit; ?>&view=panel"
        >Vista unificada</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h(\App\Navigation\DashboardNavigationContext::href($url('finanzas/dashboard'), $_GET, isset($selectedYear) ? (int)$selectedYear : null, isset($selectedMonth) ? (int)$selectedMonth : null, isset($selectedAreaId) ? (int)$selectedAreaId : null)); ?>">Volver al dashboard</a>
      </div>
    </div>
    <div class="card shadow-sm mb-3">
      <div class="card-body py-2">
        <div class="d-flex flex-wrap justify-content-end gap-2">
          <a class="btn btn-sm btn-outline-primary" href="<?php echo $h($indicadoresAnualesNavUrl); ?>">INDICADORES ANUALES</a>
          <a class="btn btn-sm btn-outline-primary" href="<?php echo $h($graficosIndicadoresNavUrl); ?>">GRAFICOS DE LOS INDICADORES</a>
        </div>
      </div>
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
          <input type="hidden" name="view" value="panel">
          <div class="col-md-2">
            <label class="form-label">Area</label>
            <select class="form-select" disabled>
              <?php foreach ($areas as $area): ?>
                <?php $areaId = (int)$area['id']; ?>
                <option value="<?php echo $areaId; ?>" <?php echo $areaId === $selectedAreaId ? 'selected' : ''; ?>>
                  <?php echo $h((string)$area['nombre']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">Anio</label>
            <select class="form-select" name="anio">
              <?php foreach ($availableYears as $year): ?>
                <option value="<?php echo (int)$year; ?>" <?php echo (int)$year === $selectedYear ? 'selected' : ''; ?>>
                  <?php echo (int)$year; ?>
                </option>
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
            <label class="form-label">Indicador</label>
            <select class="form-select" name="codigo">
              <option value="">Auto</option>
              <?php foreach ($rows as $row): ?>
                <?php $code = (string)($row['codigo'] ?? ''); ?>
                <option value="<?php echo $h($code); ?>" <?php echo $code === $selectedCode ? 'selected' : ''; ?>>
                  <?php echo $h($code . ' - ' . (string)($row['nombre'] ?? '')); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-1 d-flex align-items-end">
            <button class="btn btn-primary w-100">Consultar</button>
          </div>
          <div class="col-md-1">
            <label class="form-label">Limite</label>
            <input class="form-control" type="number" name="limit" min="25" max="250" step="25" value="<?php echo $tableLimit; ?>">
          </div>
        </form>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Indicadores</div><div class="h5 mb-0"><?php echo (int)($summary['indicadores'] ?? 0); ?></div></div></div></div>
      <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Con valor anual</div><div class="h5 mb-0"><?php echo (int)($summary['con_valor'] ?? 0); ?></div></div></div></div>
      <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Sin valor anual</div><div class="h5 mb-0"><?php echo (int)($summary['sin_valor'] ?? 0); ?></div></div></div></div>
      <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Con meta configurada</div><div class="h5 mb-0"><?php echo (int)($summary['con_meta'] ?? 0); ?></div></div></div></div>
    </div>
    <?php if ($hiddenInventoryCount > 0): ?>
      <div class="alert alert-secondary py-2 small mb-3">
        Se ocultaron <strong><?php echo $hiddenInventoryCount; ?></strong> indicadores ligados a inventario (incluyendo dependencias) porque esta operacion no los usa.
      </div>
    <?php endif; ?>
    <div class="alert alert-info py-2 small mb-3">
      Perfil de ingresos activo: <strong><?php echo $h($incomeProfileLabel); ?></strong>.
      En <strong>Gerencial</strong>, `C_INGRESOS_OPERATIVOS` usa solo arriendos + administracion de inmuebles.
    </div>
    <div class="card shadow-sm mb-3">
      <div class="card-body py-2">
        <div class="d-flex flex-wrap gap-2 small">
          <a class="btn btn-outline-primary btn-sm" href="#resumen-corte">Resumen corte</a>
          <a class="btn btn-outline-primary btn-sm" href="#diagnostico-ejecutivo">Diagnostico ejecutivo</a>
          <a class="btn btn-outline-primary btn-sm" href="#metas-indicadores">Metas y umbrales</a>
          <a class="btn btn-outline-primary btn-sm" href="#constructor-formulas">Constructor formulas</a>
          <a class="btn btn-outline-primary btn-sm" href="#matriz-indicadores">Matriz indicadores</a>
          <a class="btn btn-outline-primary btn-sm" href="#serie-indicador">Serie mensual</a>
        </div>
      </div>
    </div>

    <div id="resumen-corte" class="card shadow-sm mb-3">
      <div class="card-body">
        <details>
          <summary class="h6 mb-2">Academico rapido para lectura del analista</summary>
          <div class="accordion mt-2" id="indicadoresAcademicosAcordeon">
          <div class="accordion-item">
            <h2 class="accordion-header" id="indAcademiaHeading1">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#indAcademiaCollapse1" aria-expanded="false" aria-controls="indAcademiaCollapse1">
                1) Que mide cada bloque de indicadores
              </button>
            </h2>
            <div id="indAcademiaCollapse1" class="accordion-collapse collapse" aria-labelledby="indAcademiaHeading1" data-bs-parent="#indicadoresAcademicosAcordeon">
              <div class="accordion-body small">
                <ul class="mb-0">
                  <li><strong>Liquidez:</strong> capacidad de responder obligaciones de corto plazo sin tension de caja.</li>
                  <li><strong>Rentabilidad:</strong> que tanto valor genera la operacion sobre ventas y activos.</li>
                  <li><strong>Eficiencia:</strong> velocidad de cobro/pago (cartera y proveedores).</li>
                  <li><strong>Apalancamiento:</strong> nivel de deuda y margen de maniobra financiero.</li>
                </ul>
              </div>
            </div>
          </div>
          <div class="accordion-item">
            <h2 class="accordion-header" id="indAcademiaHeading2">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#indAcademiaCollapse2" aria-expanded="false" aria-controls="indAcademiaCollapse2">
                2) Caso puntual: por que Dias de cartera puede salir alto
              </button>
            </h2>
            <div id="indAcademiaCollapse2" class="accordion-collapse collapse" aria-labelledby="indAcademiaHeading2" data-bs-parent="#indicadoresAcademicosAcordeon">
              <div class="accordion-body small">
                <p class="mb-2"><strong>Formula:</strong> <code><?php echo $h($resolveFormula('DIAS_CARTERA')); ?></code></p>
                <?php if ($diasCarteraDiag !== null): ?>
                  <p class="mb-2">
                    Valor actual: <strong><?php echo number_format((float)($diasCarteraDiag['valor'] ?? 0), 2, ',', '.'); ?> dias</strong>.
                    <?php $diasMeta = $resolveMeta('DIAS_CARTERA'); ?>
                    <?php if ($diasMeta !== null): ?>
                      Meta: <strong><?php echo number_format($diasMeta, 2, ',', '.'); ?> dias</strong>.
                    <?php endif; ?>
                  </p>
                  <p class="mb-0">
                    Nota clave: este indicador se calcula con cartera e ingresos operativos.
                    Si hay subcuentas de cartera con naturaleza distinta a cartera comercial, el resultado puede inflarse y debe revisarse el mapeo contable.
                  </p>
                <?php else: ?>
                  <p class="mb-0">No hay dato de Dias de cartera para este corte.</p>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <div class="accordion-item">
            <h2 class="accordion-header" id="indAcademiaHeading3">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#indAcademiaCollapse3" aria-expanded="false" aria-controls="indAcademiaCollapse3">
                3) Como leer semaforos y decidir acciones
              </button>
            </h2>
            <div id="indAcademiaCollapse3" class="accordion-collapse collapse" aria-labelledby="indAcademiaHeading3" data-bs-parent="#indicadoresAcademicosAcordeon">
              <div class="accordion-body small">
                <ul class="mb-0">
                  <li><strong>Verde:</strong> mantener politica y monitoreo.</li>
                  <li><strong>Amarillo:</strong> plan preventivo con responsable y fecha.</li>
                  <li><strong>Rojo:</strong> accion correctiva prioritaria y seguimiento semanal.</li>
                </ul>
              </div>
            </div>
          </div>
          <div class="accordion-item">
            <h2 class="accordion-header" id="indAcademiaHeading4">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#indAcademiaCollapse4" aria-expanded="false" aria-controls="indAcademiaCollapse4">
                4) EBITDA vs EBIT en esta academia
              </button>
            </h2>
            <div id="indAcademiaCollapse4" class="accordion-collapse collapse" aria-labelledby="indAcademiaHeading4" data-bs-parent="#indicadoresAcademicosAcordeon">
              <div class="accordion-body small">
                <p class="mb-2"><strong>Utilidad operacional:</strong> <code>C_UTILIDAD_OPERACIONAL</code></p>
                <p class="mb-2"><strong>EBIT:</strong> <code>C_EBIT = C_UTILIDAD_OPERACIONAL</code></p>
                <p class="mb-2"><strong>EBITDA:</strong> <code>C_EBITDA = C_EBIT + C_DEP_AMORTIZACION</code></p>
                <p class="mb-0">
                  En la configuracion base, EBIT y utilidad operacional quedan separados como variables y EBITDA adiciona depreciacion/amortizacion.
                  El detalle de trazabilidad contable se valida en la tarjeta <strong>Base EPYG para indicadores</strong>.
                </p>
              </div>
            </div>
          </div>
          </div>
        </details>
      </div>
    </div>

    <?php if ($analysisHeadline !== ''): ?>
      <div class="alert alert-info py-2 mb-3">
        <strong><?php echo $h($analysisHeadline); ?></strong>
        <div class="small mt-1">
          Puntaje integral: <?php echo $analysisScore; ?>.
          Hallazgos de auditoria: criticos <?php echo $auditCritical; ?> / medios <?php echo $auditMedium; ?>.
        </div>
      </div>
    <?php endif; ?>

    <div id="diagnostico-ejecutivo" class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-2">Resultado del corte (indicadores clave)</h2>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle mb-0">
            <thead>
              <tr>
                <th>Estado</th>
                <th>Indicador</th>
                <th>Valor anual</th>
                <th>Meta anual</th>
                <th>Formula</th>
                <th>Lectura ejecutiva</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($diagnostics as $diagRow): ?>
                <?php
                $diagState = strtolower(trim((string)($diagRow['estado'] ?? 'observacion')));
                $diagBadge = $stateClass($diagState);
                $diagCode = strtoupper(trim((string)($diagRow['codigo'] ?? '')));
                $diagUnit = strtolower(trim((string)($diagRow['unidad'] ?? '')));
                $diagValue = (float)($diagRow['valor'] ?? 0.0);
                $diagFormatted = number_format($diagValue, 2, ',', '.');
                if ($diagUnit === '%') {
                  $diagFormatted .= '%';
                } elseif ($diagUnit === 'veces') {
                  $diagFormatted .= 'x';
                } elseif ($diagUnit === 'dias') {
                  $diagFormatted .= ' dias';
                }
                $diagMeta = $resolveMeta($diagCode);
                ?>
                <tr class="<?php echo $diagState === 'riesgo' ? 'table-danger' : ($diagState === 'observacion' ? 'table-warning' : ''); ?>">
                  <td><span class="badge text-bg-<?php echo $h($diagBadge); ?>"><?php echo $h(strtoupper($diagState)); ?></span></td>
                  <td class="fw-semibold"><?php echo $h((string)($diagRow['nombre'] ?? '')); ?></td>
                  <td><?php echo $h($diagFormatted); ?></td>
                  <td><?php echo $diagMeta !== null ? number_format($diagMeta, 2, ',', '.') : 'N/A'; ?></td>
                  <td><code><?php echo $h($resolveFormula($diagCode)); ?></code></td>
                  <td><?php echo $h((string)($diagRow['lectura'] ?? '')); ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if ($diagnostics === []): ?>
                <tr><td colspan="6" class="text-muted">No hay diagnosticos disponibles para los filtros actuales.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div id="config-tecnica" class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-3">Diagnostico ejecutivo: como vamos</h2>
        <div class="row g-3">
          <div class="col-lg-4">
            <div class="border rounded p-3 h-100">
              <h3 class="h6 text-danger mb-2">Riesgos prioritarios</h3>
              <ul class="mb-0 small">
                <?php foreach ($risks as $item): ?>
                  <li><?php echo $h((string)($item['nombre'] ?? '')); ?>: <?php echo $h((string)($item['lectura'] ?? '')); ?></li>
                <?php endforeach; ?>
                <?php if ($risks === []): ?>
                  <li class="text-muted">Sin riesgos criticos en este corte.</li>
                <?php endif; ?>
              </ul>
            </div>
          </div>
          <div class="col-lg-4">
            <div class="border rounded p-3 h-100">
              <h3 class="h6 text-success mb-2">Fortalezas</h3>
              <ul class="mb-0 small">
                <?php foreach ($strengths as $item): ?>
                  <li><?php echo $h((string)($item['nombre'] ?? '')); ?>: <?php echo $h((string)($item['lectura'] ?? '')); ?></li>
                <?php endforeach; ?>
                <?php if ($strengths === []): ?>
                  <li class="text-muted">Sin fortalezas destacadas en este corte.</li>
                <?php endif; ?>
              </ul>
            </div>
          </div>
          <div class="col-lg-4">
            <div class="border rounded p-3 h-100">
              <h3 class="h6 text-primary mb-2">Plan sugerido (90 dias)</h3>
              <ul class="mb-0 small">
                <?php foreach ($priorities as $item): ?>
                  <li><strong><?php echo $h((string)($item['titulo'] ?? '')); ?></strong>: <?php echo $h((string)($item['detalle'] ?? '')); ?></li>
                <?php endforeach; ?>
                <?php if ($priorities === []): ?>
                  <li class="text-muted">Sin prioridades sugeridas para este corte.</li>
                <?php endif; ?>
              </ul>
            </div>
          </div>
        </div>
        <?php if ($observations !== []): ?>
          <hr class="my-3">
          <h3 class="h6 text-warning-emphasis mb-2">Observaciones</h3>
          <ul class="mb-0 small">
            <?php foreach ($observations as $item): ?>
              <li><?php echo $h((string)($item['nombre'] ?? '')); ?>: <?php echo $h((string)($item['lectura'] ?? '')); ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-2">Configuracion tecnica (acordeon)</h2>
        <details>
          <summary class="btn btn-outline-primary btn-sm">Ver resumen de hojas especializadas</summary>
          <div class="mt-3">
            <div class="row g-2 mb-3">
              <div class="col-md-2 small text-muted">Variables: <strong><?php echo (int)($componentChecklistSummary['total'] ?? 0); ?></strong></div>
              <div class="col-md-2 small text-muted">OK: <strong><?php echo (int)($componentChecklistSummary['ok'] ?? 0); ?></strong></div>
              <div class="col-md-3 small text-muted">Sin mapeo: <strong><?php echo (int)($componentChecklistSummary['sin_mapeo'] ?? 0); ?></strong></div>
              <div class="col-md-3 small text-muted">Sin valor: <strong><?php echo (int)($componentChecklistSummary['sin_valor'] ?? 0); ?></strong></div>
              <div class="col-md-2 small text-muted">Faltante: <strong><?php echo (int)($componentChecklistSummary['faltante'] ?? 0); ?></strong></div>
            </div>
            <div class="alert alert-info py-2 small mb-0">
              Todo se gestiona en este mismo modulo con una sola consulta. Usa la barra de secciones para navegar sin salir de la vista unificada.
            </div>
          </div>
        </details>
      </div>
    </div>

    <div id="metas-indicadores" class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-2">Metas de indicadores (acordeon)</h2>
        <p class="small text-muted mb-2">
          Esta seccion define la <strong>politica interna</strong> por indicador. El semaforo compara resultado anual vs meta configurada; si no existe, usa meta sugerida del perfil.
        </p>
        <details>
          <summary class="btn btn-outline-primary btn-sm">Ver/editar metas anuales</summary>
          <div class="mt-3 row g-3">
            <div class="col-lg-8">
              <form method="post" class="row g-2 align-items-end">
                <input type="hidden" name="action" value="save_target">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="mode" value="<?php echo $h((string)$selectedMode); ?>">
                <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
                <input type="hidden" name="codigo" value="<?php echo $h((string)$selectedCode); ?>">
                <input type="hidden" name="limit" value="<?php echo $tableLimit; ?>">
                <div class="col-md-5">
                  <label class="form-label">Indicador</label>
                  <select class="form-select" name="target_codigo" required>
                    <?php foreach ($rows as $row): ?>
                      <?php $rowCode = (string)($row['codigo'] ?? ''); ?>
                      <option value="<?php echo $h($rowCode); ?>" <?php echo $rowCode === (string)$selectedCode ? 'selected' : ''; ?>>
                        <?php echo $h($rowCode . ' - ' . (string)($row['nombre'] ?? '')); ?>
                      </option>
                    <?php endforeach; ?>
                    <?php if ($targetPresetMissing !== []): ?>
                      <optgroup label="Presets de valor (politica interna)">
                        <?php foreach ($targetPresetMissing as $presetCode => $presetLabel): ?>
                          <option value="<?php echo $h((string)$presetCode); ?>" <?php echo strtoupper((string)$selectedCode) === strtoupper((string)$presetCode) ? 'selected' : ''; ?>>
                            <?php echo $h((string)$presetCode . ' - ' . (string)$presetLabel); ?>
                          </option>
                        <?php endforeach; ?>
                      </optgroup>
                    <?php endif; ?>
                  </select>
                  <div class="form-text">Incluye presets de valor para ROI, ROIC, ROE, ROCE, ROA y NOPAT.</div>
                </div>
                <div class="col-md-3">
                  <label class="form-label">Meta anual</label>
                  <input class="form-control" type="text" name="target_valor" value="<?php echo $selectedTargetValue !== null ? number_format($selectedTargetValue, 4, '.', '') : ''; ?>" placeholder="Ej: 1.2500" required>
                </div>
                <div class="col-md-2">
                  <label class="form-label">Umbral (%)</label>
                  <input class="form-control" type="number" name="target_umbral_pct" min="0" max="100" step="0.01" value="<?php echo $selectedTargetThresholdPct !== null ? number_format($selectedTargetThresholdPct, 2, '.', '') : ''; ?>" placeholder="Ej: 5.00">
                </div>
                <div class="col-md-2">
                  <label class="form-label">Observacion</label>
                  <input class="form-control" type="text" name="target_observacion" value="<?php echo $h($selectedTargetNotes); ?>" maxlength="255" placeholder="Opcional">
                </div>
                <div class="col-md-12 d-flex justify-content-between align-items-center">
                  <div class="small text-muted">La meta se guarda por Area + Anio + Modo + Perfil.</div>
                  <div class="d-flex gap-2">
                    <button class="btn btn-primary" type="submit">Guardar meta</button>
                  </div>
                </div>
              </form>
              <form method="post" class="mt-2">
                <input type="hidden" name="action" value="apply_recommended_targets">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="mode" value="<?php echo $h((string)$selectedMode); ?>">
                <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
                <input type="hidden" name="codigo" value="<?php echo $h((string)$selectedCode); ?>">
                <input type="hidden" name="limit" value="<?php echo $tableLimit; ?>">
                <button class="btn btn-outline-success" type="submit">Aplicar metas sugeridas del perfil (sin sobrescribir)</button>
              </form>
            </div>
            <div class="col-lg-4">
              <div class="border rounded p-3 bg-light h-100">
                <div class="small text-muted">Indicador seleccionado</div>
                <div class="fw-semibold mb-2"><?php echo $h((string)$selectedCode); ?></div>
                <div class="small text-muted">Valor anual actual</div>
                <div class="fw-semibold mb-2"><?php echo $selectedAnnualValue !== null ? number_format($selectedAnnualValue, 2, ',', '.') : 'N/A'; ?></div>
                <div class="small text-muted">Meta anual</div>
                <div class="fw-semibold mb-2"><?php echo $selectedTargetValue !== null ? number_format($selectedTargetValue, 2, ',', '.') : 'N/A'; ?></div>
                <div class="small text-muted">Umbral (%)</div>
                <div class="fw-semibold mb-2"><?php echo $selectedTargetThresholdPct !== null ? number_format($selectedTargetThresholdPct, 2, ',', '.') . '%' : 'Default'; ?></div>
                <div class="small text-muted">Brecha</div>
                <div class="fw-semibold mb-2"><?php echo $selectedTargetGap !== null ? number_format($selectedTargetGap, 2, ',', '.') : 'N/A'; ?></div>
                <div class="small text-muted">% Cumplimiento meta</div>
                <div class="fw-semibold"><?php echo $selectedTargetCompliance !== null ? number_format($selectedTargetCompliance, 2, ',', '.') . '%' : 'N/A'; ?></div>
                <hr>
                <div class="small text-muted">Meta sugerida (perfil <?php echo $h($selectedIncomeProfile === 'gerencial' ? 'gerencial' : 'niif'); ?>)</div>
                <div class="fw-semibold mb-2"><?php echo $selectedRecommendedTargetValue !== null ? number_format($selectedRecommendedTargetValue, 2, ',', '.') : 'N/A'; ?></div>
                <?php if ($selectedRecommendedTargetNotes !== ''): ?>
                  <div class="small text-muted"><?php echo $h($selectedRecommendedTargetNotes); ?></div>
                <?php endif; ?>
                <?php if ($selectedTargetNotes !== ''): ?>
                  <hr>
                  <div class="small text-muted">Observacion</div>
                  <div class="small"><?php echo $h($selectedTargetNotes); ?></div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </details>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h2 class="h6 m-0">Control de trazabilidad</h2>
          <a
            class="btn btn-outline-primary btn-sm"
            href="<?php echo $h($url('finanzas/indicadores')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mode=<?php echo $h((string)$selectedMode); ?>&income_profile=<?php echo $h($selectedIncomeProfile); ?>&codigo=<?php echo $h((string)$selectedCode); ?>&limit=<?php echo $tableLimit; ?>&view=auditoria"
          >Abrir hoja de auditoria</a>
        </div>
        <div class="alert alert-secondary py-2 small mb-0">
          Indicadores recomendados sin inventario: <strong><?php echo count($recommendedCalculationRows); ?></strong>.
          <?php if ($inventoryRelatedCount > 0): ?>
            Ocultos por politica de inventario: <strong><?php echo $inventoryRelatedCount; ?></strong>.
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <details>
              <summary id="constructor-formulas" class="h6 mb-3">Constructor de formula por indicador (avanzado)</summary>
          <div class="alert alert-info py-2 mb-3">Plantilla de modelado para indicadores: aqui puedes estructurar variables y formulas aunque el archivo base venga plano desde Simi.</div>
        <form method="post" class="row g-2 mb-3">
          <input type="hidden" name="action" value="create_variable">
          <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
          <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
          <input type="hidden" name="mode" value="<?php echo $h((string)$selectedMode); ?>">
          <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
          <input type="hidden" name="codigo" value="<?php echo $h((string)$selectedCode); ?>">
          <input type="hidden" name="limit" value="<?php echo $tableLimit; ?>">
          <div class="col-md-3">
            <label class="form-label">Codigo variable</label>
            <input class="form-control" type="text" id="new-variable-code" name="new_variable_code" placeholder="Ej: UTIL_OP (opcional)" maxlength="60">
          </div>
          <div class="col-md-6">
            <label class="form-label">Nombre variable</label>
            <input class="form-control" type="text" id="new-variable-name" name="new_variable_name" placeholder="Ej: Utilidad operacional" maxlength="160" required>
          </div>
          <div class="col-md-3 d-flex align-items-end">
            <button class="btn btn-primary w-100" type="submit">Crear variable</button>
          </div>
        </form>
        <form method="get" class="row g-2 mb-3">
          <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
          <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
          <input type="hidden" name="mode" value="<?php echo $h((string)$selectedMode); ?>">
          <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
          <input type="hidden" name="codigo" value="<?php echo $h((string)$selectedCode); ?>">
          <input type="hidden" name="limit" value="<?php echo $tableLimit; ?>">
          <div class="col-md-8">
            <label class="form-label">Indicador a configurar</label>
            <select class="form-select" name="formula_codigo" required>
              <?php foreach ($rows as $row): ?>
                <?php $rowCode = (string)($row['codigo'] ?? ''); ?>
                <option value="<?php echo $h($rowCode); ?>" <?php echo $rowCode === $builderIndicatorCode ? 'selected' : ''; ?>>
                  <?php echo $h($rowCode . ' - ' . (string)($row['nombre'] ?? '')); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4 d-flex align-items-end">
            <button class="btn btn-outline-primary w-100">Cargar indicador</button>
          </div>
        </form>
        <div class="row g-3">
          <div class="col-lg-8">
            <form method="post" id="formula-builder-form">
              <input type="hidden" name="action" value="save_formula">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="mode" value="<?php echo $h((string)$selectedMode); ?>">
              <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
              <input type="hidden" name="codigo" value="<?php echo $h((string)$selectedCode); ?>">
              <input type="hidden" name="limit" value="<?php echo $tableLimit; ?>">
              <input type="hidden" name="formula_codigo" value="<?php echo $h($builderIndicatorCode); ?>">
              <div class="row g-2 mb-2">
                <div class="col-md-6">
                  <label class="form-label">Vista de cuentas</label>
                  <select class="form-select" id="account-visibility-filter">
                    <option value="all">Plan de cuentas completo</option>
                    <option value="balance">Solo balance</option>
                    <option value="resultado">Solo resultados</option>
                  </select>
                </div>
              </div>
              <div class="border rounded p-2 mb-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <div class="fw-semibold">Checklist de cuentas para formula</div>
                  <div class="small text-muted">
                    Seleccionadas: <span id="checklist-selected-count">0</span>
                  </div>
                </div>
                <div class="row g-2 mb-2">
                  <div class="col-md-5">
                    <label class="form-label mb-1">Buscar cuenta</label>
                    <input class="form-control form-control-sm" type="text" id="checklist-search" placeholder="Codigo o nombre">
                  </div>
                  <div class="col-md-3">
                    <label class="form-label mb-1">Filtro checklist</label>
                    <select class="form-select form-select-sm" id="checklist-classification-filter">
                      <option value="all">Todas</option>
                      <option value="balance">Solo balance</option>
                      <option value="resultado">Solo resultados</option>
                    </select>
                  </div>
                  <div class="col-md-4 d-flex align-items-end gap-2">
                    <button class="btn btn-sm btn-outline-primary w-100" type="button" id="add-selected-accounts">Agregar seleccion a formula</button>
                    <button class="btn btn-sm btn-outline-secondary" type="button" id="clear-selected-accounts">Limpiar</button>
                  </div>
                </div>
                <div class="table-responsive border rounded" style="max-height: 220px;">
                  <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light" style="position: sticky; top: 0; z-index: 1;">
                      <tr>
                        <th style="width: 44px;">
                          <input class="form-check-input" type="checkbox" id="checklist-toggle-all" title="Seleccionar visibles">
                        </th>
                        <th style="width: 72px;">Op</th>
                        <th style="width: 140px;">Cuenta</th>
                        <th>Nombre</th>
                        <th style="width: 120px;">Tipo</th>
                      </tr>
                    </thead>
                    <tbody id="checklist-accounts">
                      <?php foreach ($builderChecklistAccounts as $checkAccount): ?>
                        <?php
                        $checkCode = (string)($checkAccount['cuenta_aux'] ?? '');
                        $checkTermValue = (string)($checkAccount['term_value'] ?? '');
                        $checkName = (string)($checkAccount['nombre'] ?? '');
                        $checkClass = strtolower((string)($checkAccount['clasificacion'] ?? ''));
                        $checkSearch = strtolower($checkCode . ' ' . $checkName . ' ' . $checkClass);
                        $checkBadgeClass = 'bg-light text-dark';
                        if ($checkClass === 'ingresos') {
                          $checkBadgeClass = 'bg-success-subtle text-success-emphasis';
                        } elseif ($checkClass === 'gastos') {
                          $checkBadgeClass = 'bg-warning-subtle text-dark';
                        } elseif ($checkClass === 'balance') {
                          $checkBadgeClass = 'bg-secondary-subtle text-secondary-emphasis';
                        }
                        ?>
                        <tr class="checklist-row" data-search="<?php echo $h($checkSearch); ?>" data-clasificacion="<?php echo $h($checkClass); ?>">
                          <td>
                            <input
                              class="form-check-input checklist-account"
                              type="checkbox"
                              data-term-value="<?php echo $h($checkTermValue); ?>"
                              data-name="<?php echo $h($checkName); ?>"
                            >
                          </td>
                          <td>
                            <select class="form-select form-select-sm checklist-operator" aria-label="Operador para <?php echo $h($checkCode); ?>">
                              <option value="+">+</option>
                              <option value="-">-</option>
                            </select>
                          </td>
                          <td class="fw-semibold"><?php echo $h($checkCode); ?></td>
                          <td><?php echo $h($checkName); ?></td>
                          <td><span class="badge <?php echo $h($checkBadgeClass); ?>"><?php echo $h($checkClass !== '' ? ucfirst($checkClass) : 'N/A'); ?></span></td>
                        </tr>
                      <?php endforeach; ?>
                      <?php if ($builderChecklistAccounts === []): ?>
                        <tr><td colspan="5" class="text-muted">No hay cuentas disponibles para esta area.</td></tr>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
              <div id="formula-rows" class="d-flex flex-column gap-2">
                <?php foreach ($builderTerms as $index => $term): ?>
                  <?php
                  $operator = (string)($term['operador'] ?? '');
                  $account = (string)($term['cuenta_aux'] ?? '');
                  $name = (string)($term['nombre'] ?? '');
                  ?>
                  <div class="row g-2 align-items-end formula-row">
                    <div class="col-md-2">
                      <label class="form-label">Operador</label>
                      <select class="form-select term-operator" name="term_operator[]">
                        <option value="+" <?php echo $operator === '+' ? 'selected' : ''; ?>>+</option>
                        <option value="-" <?php echo $operator === '-' ? 'selected' : ''; ?>>-</option>
                        <option value="*" <?php echo $operator === '*' ? 'selected' : ''; ?>>*</option>
                        <option value="/" <?php echo $operator === '/' ? 'selected' : ''; ?>>/</option>
                      </select>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label">Cuenta o variable</label>
                      <select class="form-select term-account" name="term_account[]" required>
                        <option value="">Seleccione cuenta o variable</option>
                        <?php foreach ($builderAccounts as $accountRow): ?>
                          <?php
                          $accountCode = (string)($accountRow['cuenta_aux'] ?? '');
                          $termValue = (string)($accountRow['term_value'] ?? ($accountCode !== '' ? 'ACC:' . $accountCode : ''));
                          $sourceType = (string)($accountRow['source_type'] ?? 'account');
                          $accountName = (string)($accountRow['nombre'] ?? '');
                          $classification = (string)($accountRow['clasificacion'] ?? '');
                          $normalizedSelected = strtoupper(trim((string)$account));
                          if (
                            $normalizedSelected !== ''
                            && strpos($normalizedSelected, 'ACC:') !== 0
                            && strpos($normalizedSelected, 'VAR:') !== 0
                            && strpos($normalizedSelected, 'CONST:') !== 0
                          ) {
                            $normalizedSelected = 'ACC:' . $normalizedSelected;
                          }
                          $isSelected = $termValue !== '' && strtoupper(trim($termValue)) === $normalizedSelected;
                          ?>
                          <option value="<?php echo $h($termValue); ?>" data-name="<?php echo $h($accountName); ?>" data-clasificacion="<?php echo $h($classification); ?>" data-source-type="<?php echo $h($sourceType); ?>" <?php echo $isSelected ? 'selected' : ''; ?>>
                            <?php echo $h($accountCode . ' - ' . $accountName . ' (' . $classification . ')'); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <div class="form-text">Si seleccionas un codigo corto (ej: 41 o 5), se toma como grupo por prefijo. Tambien puedes usar constantes (ej: 365).</div>
                    </div>
                    <div class="col-md-2">
                      <label class="form-label">Variable</label>
                      <input class="form-control term-name" name="term_name[]" value="<?php echo $h($name); ?>" placeholder="Ej: Ingresos operacionales">
                    </div>
                    <div class="col-md-2">
                      <button class="btn btn-outline-danger w-100 remove-term" type="button">Quitar</button>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="d-flex gap-2 mt-3">
                <button class="btn btn-outline-secondary" type="button" id="add-term">Agregar cuenta</button>
                <button class="btn btn-success" type="submit">Guardar formula</button>
              </div>
            </form>
          </div>
          <div class="col-lg-4">
            <div class="border rounded p-3 bg-light h-100">
              <div class="small text-muted">Formula actual</div>
              <div class="fw-semibold mb-3" id="current-formula-text"><?php echo $h($builderCurrentFormula !== '' ? $builderCurrentFormula : 'Sin formula'); ?></div>
              <div class="small text-muted">Vista previa por cuentas</div>
              <div class="fw-semibold mb-2" id="formula-preview">Sin terminos</div>
              <div class="small text-muted">Vista previa tecnica</div>
              <div class="fw-semibold mb-2" id="formula-preview-alias">Sin terminos</div>
              <div class="small text-muted" id="formula-detail"></div>
              <hr>
              <div class="small text-muted">Referencias rapidas</div>
              <div class="small">Capital de trabajo: Activo corriente - Pasivo corriente</div>
              <div class="small">Margen operacional: (Ingresos operacionales - Costos - Gastos) / Ingresos operacionales</div>
            </div>
          </div>
        </div>
        </details>
      </div>
    </div>

    <div id="matriz-indicadores" class="card shadow-sm mb-3">
      <div class="card-body">
        <details>
          <summary class="h6">Matriz de indicadores</summary>
          <div class="alert alert-warning py-2 small mb-2 mt-2">
          Si un indicador sale en N/A:
          "Division por cero" significa que falta dato en el denominador del indicador;
          "Referencia sin valor" significa que falta al menos un componente base de la formula.
        </div>
        <div class="d-flex justify-content-between align-items-center mb-2">
          <div class="small text-muted">Registros: <?php echo $tableTotal; ?> | Pagina <?php echo $tablePage; ?> de <?php echo $tablePages; ?></div>
          <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary btn-sm <?php echo $tablePage <= 1 ? 'disabled' : ''; ?>" href="<?php echo $h($url('finanzas/indicadores')); ?>?<?php echo $pageBaseQuery; ?>&page=<?php echo max(1, $tablePage - 1); ?>">Anterior</a>
            <a class="btn btn-outline-secondary btn-sm <?php echo $tablePage >= $tablePages ? 'disabled' : ''; ?>" href="<?php echo $h($url('finanzas/indicadores')); ?>?<?php echo $pageBaseQuery; ?>&page=<?php echo min($tablePages, $tablePage + 1); ?>">Siguiente</a>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-sm table-striped">
            <thead>
              <tr><th>Estado</th><th>Codigo</th><th>Nombre</th><th>Categoria</th><th>Valor anual</th><th>Meta anual</th><th>Brecha</th><th>% Cumpl. meta</th><th>Formula</th><th>Error</th></tr>
            </thead>
            <tbody>
              <?php foreach ($tableRows as $row): ?>
                <?php
                $rowCode = strtoupper(trim((string)($row['codigo'] ?? '')));
                $rowDiag = $rowCode !== '' && isset($diagnosticByCode[$rowCode]) ? (array)$diagnosticByCode[$rowCode] : [];
                $rowState = strtolower(trim((string)($rowDiag['estado'] ?? '')));
                $rowClass = $rowState === 'riesgo' ? 'table-danger' : ($rowState === 'observacion' ? 'table-warning' : '');
                $rowBadgeClass = $rowState !== '' ? $stateClass($rowState) : 'secondary';
                ?>
                <tr class="<?php echo $h($rowClass); ?>">
                  <td>
                    <?php if ($rowState !== ''): ?>
                      <span class="badge text-bg-<?php echo $h($rowBadgeClass); ?>"><?php echo $h(strtoupper($rowState)); ?></span>
                    <?php else: ?>
                      <span class="badge text-bg-secondary">N/A</span>
                    <?php endif; ?>
                  </td>
                  <td><?php echo $h((string)($row['codigo'] ?? '')); ?></td>
                  <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                  <td><?php echo $h((string)($row['categoria'] ?? '')); ?></td>
                  <td><?php echo $row['anual'] !== null ? number_format((float)$row['anual'], 2, ',', '.') : 'N/A'; ?></td>
                  <td>
                    <?php if (($row['meta'] ?? null) !== null): ?>
                      <?php echo number_format((float)$row['meta'], 2, ',', '.'); ?>
                      <?php if (trim((string)($row['meta_observacion'] ?? '')) !== ''): ?>
                        <div class="small text-muted"><?php echo $h((string)$row['meta_observacion']); ?></div>
                      <?php endif; ?>
                    <?php elseif (($row['meta_recomendada'] ?? null) !== null): ?>
                      <span class="badge text-bg-light border">Sugerida</span>
                      <?php echo number_format((float)$row['meta_recomendada'], 2, ',', '.'); ?>
                      <?php if (trim((string)($row['meta_recomendada_observacion'] ?? '')) !== ''): ?>
                        <div class="small text-muted"><?php echo $h((string)$row['meta_recomendada_observacion']); ?></div>
                      <?php endif; ?>
                    <?php else: ?>
                      N/A
                    <?php endif; ?>
                  </td>
                  <td><?php echo ($row['brecha_meta'] ?? null) !== null ? number_format((float)$row['brecha_meta'], 2, ',', '.') : 'N/A'; ?></td>
                  <td><?php echo ($row['cumplimiento_meta_pct'] ?? null) !== null ? number_format((float)$row['cumplimiento_meta_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                  <td><?php echo $h((string)($row['formula'] ?? '')); ?></td>
                  <td><?php echo $h((string)($row['error'] ?? '')); ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if ($tableRows === []): ?>
                <tr><td colspan="10" class="text-muted">No hay indicadores disponibles para los filtros seleccionados.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        </details>
      </div>
    </div>

    <div id="serie-indicador" class="card shadow-sm">
      <div class="card-body">
        <details>
          <summary class="h6">Serie mensual del indicador seleccionado</summary>
          <div class="table-responsive mt-2">
          <table class="table table-sm table-striped">
            <thead><tr><th>Mes</th><th>Valor</th></tr></thead>
            <tbody>
              <?php for ($m = 1; $m <= 12; $m++): ?>
                <tr>
                  <td><?php echo $m; ?></td>
                  <td><?php echo array_key_exists($m, $selectedMonthly) && $selectedMonthly[$m] !== null ? number_format((float)$selectedMonthly[$m], 2, ',', '.') : 'N/A'; ?></td>
                </tr>
              <?php endfor; ?>
            </tbody>
          </table>
        </div>
        </details>
      </div>
    </div>
  </main>
  <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
  <script>
    (function () {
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

      const mainContainer = document.querySelector('main.container');
      const formulaBuilderCard = Array.from(document.querySelectorAll('main.container .card.shadow-sm.mb-3')).find(function (card) {
        const heading = card.querySelector('h2');
        if (!heading || !heading.textContent) {
          return false;
        }
        return heading.textContent.toLowerCase().indexOf('constructor de') !== -1;
      });
      if (mainContainer && formulaBuilderCard) {
        mainContainer.appendChild(formulaBuilderCard);
      }

      const rowsContainer = document.getElementById('formula-rows');
      const addButton = document.getElementById('add-term');
      const preview = document.getElementById('formula-preview');
      const previewAlias = document.getElementById('formula-preview-alias');
      const detail = document.getElementById('formula-detail');
      const accountFilter = document.getElementById('account-visibility-filter');
      const checklistContainer = document.getElementById('checklist-accounts');
      const checklistSearch = document.getElementById('checklist-search');
      const checklistFilter = document.getElementById('checklist-classification-filter');
      const checklistAddButton = document.getElementById('add-selected-accounts');
      const checklistClearButton = document.getElementById('clear-selected-accounts');
      const checklistToggleAll = document.getElementById('checklist-toggle-all');
      const checklistSelectedCount = document.getElementById('checklist-selected-count');
      const newVariableNameInput = document.getElementById('new-variable-name');
      const newVariableCodeInput = document.getElementById('new-variable-code');
      if (!rowsContainer || !addButton || !preview || !previewAlias || !detail || !accountFilter) {
        return;
      }

      const applyAccountFilter = function () {
        const filter = accountFilter.value || 'all';
        const selects = rowsContainer.querySelectorAll('.term-account');
        selects.forEach(function (accountSelect) {
          const currentValue = accountSelect.value || '';
          for (let i = 0; i < accountSelect.options.length; i++) {
            const option = accountSelect.options[i];
            if (!option.value) {
              option.hidden = false;
              continue;
            }
            if (option.value === currentValue) {
              option.hidden = false;
              continue;
            }
            const sourceType = (option.dataset.sourceType || '').toLowerCase();
            if (sourceType === 'variable' || sourceType === 'constant') {
              option.hidden = false;
              continue;
            }
            const classification = (option.dataset.clasificacion || '').toLowerCase();
            const isBalance = classification === 'balance';
            const isResultado = classification === 'ingresos' || classification === 'gastos';
            const visible = filter === 'all' || (filter === 'balance' && isBalance) || (filter === 'resultado' && isResultado);
            option.hidden = !visible;
          }
        });
      };

      const checklistMatchesClassification = function (filter, classification) {
        if (filter === 'all') {
          return true;
        }
        if (filter === 'balance') {
          return classification === 'balance';
        }
        if (filter === 'resultado') {
          return classification === 'ingresos' || classification === 'gastos';
        }
        return true;
      };

      const syncChecklistSelectionMeta = function () {
        if (!checklistContainer) {
          return;
        }
        const checkboxes = checklistContainer.querySelectorAll('.checklist-account');
        let selected = 0;
        checkboxes.forEach(function (checkbox) {
          if (checkbox.checked) {
            selected++;
          }
        });
        if (checklistSelectedCount) {
          checklistSelectedCount.textContent = String(selected);
        }
        if (!checklistToggleAll) {
          return;
        }
        const visibleRows = Array.from(checklistContainer.querySelectorAll('.checklist-row')).filter(function (row) {
          return !row.hidden;
        });
        const visibleChecks = visibleRows
          .map(function (row) {
            return row.querySelector('.checklist-account');
          })
          .filter(function (checkbox) {
            return checkbox !== null;
          });
        const checkedVisible = visibleChecks.filter(function (checkbox) {
          return checkbox.checked;
        }).length;
        checklistToggleAll.checked = visibleChecks.length > 0 && checkedVisible === visibleChecks.length;
        checklistToggleAll.indeterminate = checkedVisible > 0 && checkedVisible < visibleChecks.length;
      };

      const applyChecklistFilter = function () {
        if (!checklistContainer) {
          return;
        }
        const searchText = checklistSearch ? (checklistSearch.value || '').toLowerCase().trim() : '';
        const filterValue = checklistFilter ? (checklistFilter.value || 'all') : 'all';
        const rows = checklistContainer.querySelectorAll('.checklist-row');
        rows.forEach(function (row) {
          const rowSearch = (row.dataset.search || '').toLowerCase();
          const rowClass = (row.dataset.clasificacion || '').toLowerCase();
          const textMatches = searchText === '' || rowSearch.indexOf(searchText) !== -1;
          const classMatches = checklistMatchesClassification(filterValue, rowClass);
          row.hidden = !(textMatches && classMatches);
        });
        syncChecklistSelectionMeta();
      };

      const setFormulaRowValues = function (row, operatorValue, accountValue, nameValue) {
        if (!row) {
          return;
        }
        const operator = row.querySelector('.term-operator');
        const account = row.querySelector('.term-account');
        const name = row.querySelector('.term-name');
        if (operator) {
          operator.value = operatorValue || '+';
        }
        if (account) {
          account.value = accountValue || '';
          if (accountValue && account.value !== accountValue) {
            const fallback = document.createElement('option');
            fallback.value = accountValue;
            fallback.textContent = accountValue;
            fallback.dataset.name = nameValue || accountValue;
            fallback.dataset.clasificacion = '';
            fallback.dataset.sourceType = 'account';
            account.appendChild(fallback);
            account.value = accountValue;
          }
        }
        if (name && (name.value || '').trim() === '') {
          name.value = nameValue || '';
        }
      };

      const appendSelectedChecklistAccounts = function () {
        if (!checklistContainer) {
          return;
        }
        const selectedAccounts = Array.from(checklistContainer.querySelectorAll('.checklist-account:checked'));
        if (selectedAccounts.length === 0) {
          return;
        }

        const firstRow = rowsContainer.querySelector('.formula-row');
        const firstRowAccount = firstRow ? firstRow.querySelector('.term-account') : null;
        let useFirstRow = !!(firstRow && firstRowAccount && (firstRowAccount.value || '') === '');

        selectedAccounts.forEach(function (checkbox) {
          const termValue = checkbox.dataset.termValue || '';
          if (!termValue) {
            return;
          }
          const checklistRow = checkbox.closest('.checklist-row');
          const checklistOperator = checklistRow ? checklistRow.querySelector('.checklist-operator') : null;
          const preferredOperator = checklistOperator ? (checklistOperator.value || '+') : '+';
          const displayName = checkbox.dataset.name || '';

          let targetRow = null;
          if (useFirstRow && firstRow) {
            targetRow = firstRow;
            useFirstRow = false;
          } else {
            const clone = createCleanRow();
            if (!clone) {
              return;
            }
            rowsContainer.appendChild(clone);
            targetRow = clone;
          }
          const firstFormulaRow = rowsContainer.querySelector('.formula-row');
          const operator = targetRow === firstFormulaRow ? '+' : preferredOperator;
          setFormulaRowValues(targetRow, operator, termValue, displayName);
          checkbox.checked = false;
        });

        applyAccountFilter();
        renderPreview();
        syncChecklistSelectionMeta();
      };

      const renderPreview = function () {
        const rows = rowsContainer.querySelectorAll('.formula-row');
        const parts = [];
        const aliasParts = [];
        const details = [];
        rows.forEach(function (row, index) {
          const operator = row.querySelector('.term-operator');
          const account = row.querySelector('.term-account');
          const name = row.querySelector('.term-name');
          if (!account) {
            return;
          }
          const accountCode = account.value || '';
          const selectedOption = account.options[account.selectedIndex] || null;
          const accountName = selectedOption ? (selectedOption.dataset.name || '') : '';
          if (name && (name.value || '').trim() === '') {
            name.value = accountName;
          }
          if (index === 0 && operator) {
            operator.value = '+';
            operator.disabled = true;
          } else if (operator) {
            operator.disabled = false;
          }
          if (accountCode === '') {
            return;
          }
          const symbol = index === 0 || !operator ? '' : (operator.value + ' ');
          parts.push(symbol + accountCode);
          aliasParts.push(symbol + 'C' + String(index + 1));
          details.push(accountCode + (accountName !== '' ? (' - ' + accountName) : ''));
        });

        preview.textContent = parts.length > 0 ? parts.join(' ') : 'Sin terminos';
        previewAlias.textContent = aliasParts.length > 0 ? aliasParts.join(' ') : 'Sin terminos';
        detail.textContent = details.length > 0 ? details.join(' | ') : '';
      };

      const attachRowHandlers = function (row) {
        const removeButton = row.querySelector('.remove-term');
        const account = row.querySelector('.term-account');
        const operator = row.querySelector('.term-operator');
        if (removeButton) {
          removeButton.addEventListener('click', function () {
            if (rowsContainer.querySelectorAll('.formula-row').length <= 1) {
              return;
            }
            row.remove();
            renderPreview();
          });
        }
        if (account) {
          account.addEventListener('change', renderPreview);
        }
        if (operator) {
          operator.addEventListener('change', renderPreview);
        }
      };

      const createCleanRow = function () {
        const first = rowsContainer.querySelector('.formula-row');
        if (!first) {
          return null;
        }
        const clone = first.cloneNode(true);
        const operator = clone.querySelector('.term-operator');
        const account = clone.querySelector('.term-account');
        const name = clone.querySelector('.term-name');
        if (operator) {
          operator.value = '+';
          operator.disabled = false;
        }
        if (account) {
          account.value = '';
        }
        if (name) {
          name.value = '';
        }
        attachRowHandlers(clone);
        return clone;
      };

      const normalizeVariableCode = function (value) {
        if (!value) {
          return '';
        }
        const upper = String(value).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase();
        return upper.replace(/[^A-Z0-9]+/g, '_').replace(/^_+|_+$/g, '').replace(/_+/g, '_').substring(0, 60);
      };

      const rows = rowsContainer.querySelectorAll('.formula-row');
      rows.forEach(attachRowHandlers);
      accountFilter.addEventListener('change', function () {
        applyAccountFilter();
        renderPreview();
      });

      addButton.addEventListener('click', function () {
        const clone = createCleanRow();
        if (!clone) {
          return;
        }
        rowsContainer.appendChild(clone);
        applyAccountFilter();
        renderPreview();
      });
      if (checklistContainer) {
        checklistContainer.addEventListener('change', function (event) {
          const target = event.target;
          if (target && target.classList && target.classList.contains('checklist-account')) {
            syncChecklistSelectionMeta();
          }
        });
      }
      if (checklistSearch) {
        checklistSearch.addEventListener('input', applyChecklistFilter);
      }
      if (checklistFilter) {
        checklistFilter.addEventListener('change', applyChecklistFilter);
      }
      if (checklistToggleAll && checklistContainer) {
        checklistToggleAll.addEventListener('change', function () {
          const visibleRows = Array.from(checklistContainer.querySelectorAll('.checklist-row')).filter(function (row) {
            return !row.hidden;
          });
          visibleRows.forEach(function (row) {
            const checkbox = row.querySelector('.checklist-account');
            if (checkbox) {
              checkbox.checked = checklistToggleAll.checked;
            }
          });
          syncChecklistSelectionMeta();
        });
      }
      if (checklistAddButton) {
        checklistAddButton.addEventListener('click', appendSelectedChecklistAccounts);
      }
      if (checklistClearButton && checklistContainer) {
        checklistClearButton.addEventListener('click', function () {
          const checkboxes = checklistContainer.querySelectorAll('.checklist-account');
          checkboxes.forEach(function (checkbox) {
            checkbox.checked = false;
          });
          syncChecklistSelectionMeta();
        });
      }
      if (newVariableNameInput && newVariableCodeInput) {
        let variableCodeEdited = false;
        newVariableCodeInput.addEventListener('input', function () {
          variableCodeEdited = (newVariableCodeInput.value || '').trim() !== '';
        });
        newVariableNameInput.addEventListener('input', function () {
          if (variableCodeEdited) {
            return;
          }
          newVariableCodeInput.value = normalizeVariableCode(newVariableNameInput.value || '');
        });
      }

      applyAccountFilter();
      applyChecklistFilter();
      renderPreview();
    })();
  </script>
</body>
</html>




