<?php

declare(strict_types=1);

$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$rows = isset($report['rows']) && is_array($report['rows']) ? $report['rows'] : [];
$messages = isset($messages) && is_array($messages) ? $messages : [];
$errors = isset($errors) && is_array($errors) ? $errors : [];
$summary = isset($report['summary']) && is_array($report['summary']) ? $report['summary'] : [];
$analysis = isset($report['analysis']) && is_array($report['analysis']) ? $report['analysis'] : [];
$diagnostics = isset($analysis['diagnostics']) && is_array($analysis['diagnostics']) ? $analysis['diagnostics'] : [];
$strengths = isset($analysis['strengths']) && is_array($analysis['strengths']) ? $analysis['strengths'] : [];
$risks = isset($analysis['risks']) && is_array($analysis['risks']) ? $analysis['risks'] : [];
$observations = isset($analysis['observations']) && is_array($analysis['observations']) ? $analysis['observations'] : [];
$priorities = isset($analysis['priorities']) && is_array($analysis['priorities']) ? $analysis['priorities'] : [];
$corporateTraffic = isset($report['corporate_traffic']) && is_array($report['corporate_traffic']) ? (array)$report['corporate_traffic'] : [];
$trafficSummary = isset($corporateTraffic['summary']) && is_array($corporateTraffic['summary']) ? (array)$corporateTraffic['summary'] : [];
$trafficByCategory = isset($corporateTraffic['by_category']) && is_array($corporateTraffic['by_category']) ? (array)$corporateTraffic['by_category'] : [];
$trafficByCode = isset($corporateTraffic['by_code']) && is_array($corporateTraffic['by_code']) ? (array)$corporateTraffic['by_code'] : [];
$trafficRuleDescription = trim((string)($trafficSummary['rule_description'] ?? 'Semaforo corporativo por doble validacion: desempeno y calidad de dato.'));
$trafficPerformanceCounter = isset($trafficSummary['performance']) && is_array($trafficSummary['performance']) ? (array)$trafficSummary['performance'] : ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
$trafficQualityCounter = isset($trafficSummary['quality']) && is_array($trafficSummary['quality']) ? (array)$trafficSummary['quality'] : ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
$trafficCorporateCounter = isset($trafficSummary['corporate']) && is_array($trafficSummary['corporate']) ? (array)$trafficSummary['corporate'] : ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
$trafficWorstLabel = trim((string)($trafficSummary['worst_label'] ?? 'Gris'));
$analysisHeadline = trim((string)($analysis['headline'] ?? 'Panorama financiero sin lectura disponible.'));
$analysisScore = (int)($analysis['score'] ?? 0);
$auditCritical = (int)($analysis['audit_critical'] ?? 0);
$auditMedium = (int)($analysis['audit_medium'] ?? 0);
$buildTag = 'IND-20260408-3';

$selectedIncomeProfile = isset($selectedIncomeProfile) ? strtolower(trim((string)$selectedIncomeProfile)) : (string)($report['income_profile'] ?? 'niif');
if (!in_array($selectedIncomeProfile, ['niif', 'gerencial'], true)) {
  $selectedIncomeProfile = 'niif';
}
$incomeProfilePolicy = isset($incomeProfilePolicy) && is_array($incomeProfilePolicy) ? $incomeProfilePolicy : [];
$profileLocked = !empty($incomeProfilePolicy['is_locked']);

$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn($path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim((string)$path, '/');
$stepQuery = 'area_id=' . (int)$selectedAreaId
  . '&anio=' . (int)$selectedYear
  . '&mode=' . urlencode((string)$selectedMode)
  . '&income_profile=' . urlencode($selectedIncomeProfile)
  . '&codigo=' . urlencode((string)$selectedCode)
  . '&limit=' . (int)$tableLimit;

$componentRows = isset($report['component_checklist']['rows']) && is_array($report['component_checklist']['rows'])
  ? $report['component_checklist']['rows']
  : [];
$componentByCode = [];
foreach ($componentRows as $componentRow) {
  $componentCode = strtoupper(trim((string)($componentRow['codigo'] ?? '')));
  if ($componentCode !== '') {
    $componentByCode[$componentCode] = $componentRow;
  }
}

$impactByIndicator = [];
foreach ($componentRows as $componentRow) {
  $state = strtolower(trim((string)($componentRow['estado'] ?? 'ok')));
  $indicators = isset($componentRow['indicadores']) && is_array($componentRow['indicadores'])
    ? (array)$componentRow['indicadores']
    : [];
  foreach ($indicators as $indicatorCodeRaw) {
    $indicatorCode = strtoupper(trim((string)$indicatorCodeRaw));
    if ($indicatorCode === '') {
      continue;
    }
    if (!isset($impactByIndicator[$indicatorCode])) {
      $impactByIndicator[$indicatorCode] = [
        'codigo' => $indicatorCode,
        'variables' => 0,
        'con_alerta' => 0,
      ];
    }
    $impactByIndicator[$indicatorCode]['variables']++;
    if (in_array($state, ['faltante', 'sin_mapeo', 'sin_valor'], true)) {
      $impactByIndicator[$indicatorCode]['con_alerta']++;
    }
  }
}
ksort($impactByIndicator);

$rowByCode = [];
foreach ($rows as $row) {
  $code = strtoupper(trim((string)($row['codigo'] ?? '')));
  if ($code !== '') {
    $rowByCode[$code] = $row;
  }
}

$formatNumber = static function ($value, int $decimals = 2): string {
  if ($value === null || $value === '' || !is_numeric($value)) {
    return 'Sin dato';
  }
  return number_format((float)$value, $decimals, ',', '.');
};

$formatWithUnit = static function ($value, string $unit) use ($formatNumber): string {
  if ($value === null || $value === '' || !is_numeric($value)) {
    return 'Sin dato';
  }
  $normalizedUnit = strtolower(trim($unit));
  $formatted = $formatNumber((float)$value, 2);
  if ($normalizedUnit === '%') {
    return $formatted . '%';
  }
  if ($normalizedUnit === 'dias') {
    return $formatted . ' dias';
  }
  if ($normalizedUnit === 'veces') {
    return $formatted . 'x';
  }
  if ($normalizedUnit === 'cop') {
    return '$' . $formatted;
  }
  return $formatted;
};

$trafficBadgeClass = static function (string $level): string {
  $normalized = strtolower(trim($level));
  return match ($normalized) {
    'verde' => 'success',
    'amarillo' => 'warning',
    'rojo' => 'danger',
    default => 'secondary',
  };
};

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

$groupPriority = static function (string $category): int {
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

$groups = [];
foreach ($rows as $row) {
  $category = trim((string)($row['categoria'] ?? ''));
  if ($category === '') {
    $category = 'General';
  }
  if (!isset($groups[$category])) {
    $groups[$category] = [];
  }
  $groups[$category][] = $row;
}

uksort($groups, static function (string $a, string $b) use ($groupPriority): int {
  $pa = $groupPriority($a);
  $pb = $groupPriority($b);
  if ($pa !== $pb) {
    return $pa <=> $pb;
  }
  return strcasecmp($a, $b);
});

foreach ($groups as &$groupRows) {
  usort($groupRows, static function (array $a, array $b): int {
    return strcasecmp((string)($a['codigo'] ?? ''), (string)($b['codigo'] ?? ''));
  });
  foreach ($groupRows as &$indicatorRow) {
    $formula = strtoupper(trim((string)($indicatorRow['formula'] ?? '')));
    $tokens = $extractFormulaTokens($formula);
    $variables = [];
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
        $componentRow = (array)$componentByCode[$token];
        $variables[] = [
          'codigo' => $token,
          'nombre' => trim((string)($componentRow['nombre'] ?? $token)),
          'valor' => $componentRow['anual'] ?? null,
          'origen' => 'Componente',
        ];
        continue;
      }

      if (isset($rowByCode[$token])) {
        $indicatorBaseRow = (array)$rowByCode[$token];
        $variables[] = [
          'codigo' => $token,
          'nombre' => trim((string)($indicatorBaseRow['nombre'] ?? $token)),
          'valor' => $indicatorBaseRow['anual'] ?? null,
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

    $objective = array_key_exists('meta', $indicatorRow) ? $indicatorRow['meta'] : null;
    $objectiveSource = 'Meta configurada';
    if ($objective === null && array_key_exists('meta_recomendada', $indicatorRow) && $indicatorRow['meta_recomendada'] !== null) {
      $objective = $indicatorRow['meta_recomendada'];
      $objectiveSource = 'Meta sugerida';
    }
    $result = array_key_exists('anual', $indicatorRow) ? $indicatorRow['anual'] : null;
    $compliance = null;
    if ($objective !== null && is_numeric($objective) && abs((float)$objective) > 0.000001 && $result !== null && is_numeric($result)) {
      $compliance = (((float)$result) / ((float)$objective)) * 100.0;
    }

    $indicatorRow['_variables'] = $variables;
    $indicatorRow['_objective'] = $objective;
    $indicatorRow['_objective_source'] = $objectiveSource;
    $indicatorRow['_compliance'] = $compliance;
  }
  unset($indicatorRow);
}
unset($groupRows);

$diagnosticDefinitionMap = [
  'RAZON_CORRIENTE' => 'Mide la capacidad de cubrir pasivos corrientes con activos corrientes.',
  'CAPITAL_TRABAJO_VALOR' => 'Cuantifica el excedente de recursos de corto plazo para operar.',
  'ENDEUDAMIENTO_TOTAL' => 'Indica que porcentaje del activo se financia con deuda.',
  'INDICE_ENDEUDAMIENTO' => 'Relaciona pasivo total frente al total de activos.',
  'MARGEN_UTILIDAD_NETA' => 'Mide cuanto de cada peso de ingreso queda como utilidad neta.',
  'ROA' => 'Mide retorno generado por los activos totales.',
  'DIAS_CARTERA' => 'Estima el tiempo promedio de recuperacion de cartera.',
  'EFECTIVIDAD_RECAUDO_PCT' => 'Compara recaudo frente a facturacion del periodo.',
  'COBERTURA_RECAUDO_CARTERA_PCT' => 'Mide recuperacion mensual respecto al saldo de cartera.',
  'SALDO_CARTERA_SOBRE_FACTURACION_PCT' => 'Relaciona cartera pendiente frente a facturacion.',
  'DIAS_PROVEEDORES' => 'Mide plazo promedio de pago a proveedores.',
];

$actionSuggestion = static function (string $state): string {
  $normalized = strtolower(trim($state));
  if ($normalized === 'fortaleza') {
    return 'Mantener politica actual y monitoreo mensual.';
  }
  if ($normalized === 'observacion') {
    return 'Definir plan preventivo con responsable y fecha.';
  }
  if ($normalized === 'riesgo') {
    return 'Activar plan correctivo prioritario y seguimiento semanal.';
  }
  return 'Completar informacion y validar formula.';
};

$executiveMessages = [];
$executiveMessages[] = 'El corte registra ' . count($strengths) . ' fortalezas, ' . count($observations) . ' observaciones y ' . count($risks) . ' riesgos relevantes.';
$executiveMessages[] = 'El puntaje integrado del tablero es ' . $analysisScore . '.';
if ($auditCritical > 0 || $auditMedium > 0) {
  $executiveMessages[] = 'La auditoria tecnica reporta ' . $auditCritical . ' hallazgos criticos y ' . $auditMedium . ' medios, por lo que la calidad de base debe cerrarse antes de decisiones estructurales.';
}
$executiveMessages[] = $selectedIncomeProfile === 'gerencial'
  ? 'La lectura se hace en perfil gerencial para focos de operacion core (arriendos y administracion).'
  : 'La lectura se hace en perfil NIIF para comparabilidad contable, con uso gerencial como complemento interno.';
$executiveConclusion = implode(' ', $executiveMessages);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h((string)$title); ?></title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
  <style>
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
      <a class="btn btn-outline-primary btn-sm step-link" href="<?php echo $h($url('finanzas/indicadores') . '?' . $stepQuery . '&view=hoja'); ?>">1) Academia y objetivos</a>
      <a class="btn btn-outline-primary btn-sm step-link" href="<?php echo $h($url('finanzas/indicadores') . '?' . $stepQuery . '&view=auditoria'); ?>">2) Analisis tecnico</a>
      <a class="btn btn-primary btn-sm step-link" href="<?php echo $h($url('finanzas/indicadores') . '?' . $stepQuery . '&view=analisis'); ?>">3) Lectura ejecutiva</a>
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
          <input type="hidden" name="view" value="analisis">
          <div class="col-md-3">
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
          <div class="col-md-2">
            <label class="form-label">Anio</label>
            <select class="form-select" name="anio">
              <?php foreach ($availableYears as $year): ?>
                <option value="<?php echo (int)$year; ?>" <?php echo (int)$year === (int)$selectedYear ? 'selected' : ''; ?>><?php echo (int)$year; ?></option>
              <?php endforeach; ?>
              <?php if ($availableYears === []): ?>
                <option value="<?php echo (int)$selectedYear; ?>"><?php echo (int)$selectedYear; ?></option>
              <?php endif; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Modo</label>
            <select class="form-select" name="mode">
              <option value="resultado" <?php echo (string)$selectedMode === 'resultado' ? 'selected' : ''; ?>>Resultado</option>
              <option value="presupuesto" <?php echo (string)$selectedMode === 'presupuesto' ? 'selected' : ''; ?>>Presupuesto</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Perfil</label>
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
                <option value="<?php echo $h($code); ?>" <?php echo $code === (string)$selectedCode ? 'selected' : ''; ?>>
                  <?php echo $h($code . ' - ' . (string)($row['nombre'] ?? '')); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-1 d-flex align-items-end">
            <button class="btn btn-primary w-100">Consultar</button>
          </div>
        </form>
      </div>
    </div>

    <div class="alert alert-info mb-3">
      <strong><?php echo $h($analysisHeadline); ?></strong>
      <div class="small mt-1">Semaforo ejecutivo con politica interna (meta configurada o sugerida) y soporte tecnico de formulas y variables.</div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Indicadores</div><div class="h5 mb-0"><?php echo (int)($summary['indicadores'] ?? count($rows)); ?></div></div></div></div>
      <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Puntaje</div><div class="h5 mb-0"><?php echo $analysisScore; ?></div></div></div></div>
      <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Fortalezas</div><div class="h5 mb-0 text-success"><?php echo count($strengths); ?></div></div></div></div>
      <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Observacion</div><div class="h5 mb-0 text-warning"><?php echo count($observations); ?></div></div></div></div>
      <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Riesgos</div><div class="h5 mb-0 text-danger"><?php echo count($risks); ?></div></div></div></div>
      <div class="col-md-2"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Auditoria critica</div><div class="h5 mb-0"><?php echo $auditCritical; ?></div></div></div></div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-2">Semaforo corporativo v2 consolidado</h2>
        <div class="small text-muted mb-2"><?php echo $h($trafficRuleDescription); ?></div>
        <div class="small mb-2"><strong>Estado corporativo dominante:</strong> <?php echo $h($trafficWorstLabel); ?>.</div>
        <div class="row g-2">
          <div class="col-md-4"><div class="border rounded p-2 bg-light small"><strong>Desempeno</strong><div>V <?php echo (int)($trafficPerformanceCounter['verde'] ?? 0); ?> | A <?php echo (int)($trafficPerformanceCounter['amarillo'] ?? 0); ?> | R <?php echo (int)($trafficPerformanceCounter['rojo'] ?? 0); ?> | G <?php echo (int)($trafficPerformanceCounter['gris'] ?? 0); ?></div></div></div>
          <div class="col-md-4"><div class="border rounded p-2 bg-light small"><strong>Calidad</strong><div>V <?php echo (int)($trafficQualityCounter['verde'] ?? 0); ?> | A <?php echo (int)($trafficQualityCounter['amarillo'] ?? 0); ?> | R <?php echo (int)($trafficQualityCounter['rojo'] ?? 0); ?> | G <?php echo (int)($trafficQualityCounter['gris'] ?? 0); ?></div></div></div>
          <div class="col-md-4"><div class="border rounded p-2 bg-light small"><strong>Corporativo</strong><div>V <?php echo (int)($trafficCorporateCounter['verde'] ?? 0); ?> | A <?php echo (int)($trafficCorporateCounter['amarillo'] ?? 0); ?> | R <?php echo (int)($trafficCorporateCounter['rojo'] ?? 0); ?> | G <?php echo (int)($trafficCorporateCounter['gris'] ?? 0); ?></div></div></div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-2">Preparado para escala por categoria</h2>
        <div class="small text-muted mb-2">Esta tabla deja lista la base para la siguiente fase (semaforo global por categoria) sin rehacer el modelo.</div>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle mb-0">
            <thead>
              <tr>
                <th>Categoria</th>
                <th>Desempeno (V/A/R/G)</th>
                <th>Calidad (V/A/R/G)</th>
                <th>Corporativo (V/A/R/G)</th>
                <th>Estado categoria</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($trafficByCategory as $category => $bucket): ?>
                <?php
                $performanceBucket = isset($bucket['performance']) && is_array($bucket['performance']) ? (array)$bucket['performance'] : ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
                $qualityBucket = isset($bucket['quality']) && is_array($bucket['quality']) ? (array)$bucket['quality'] : ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
                $corporateBucket = isset($bucket['corporate']) && is_array($bucket['corporate']) ? (array)$bucket['corporate'] : ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
                $categoryWorstLevel = strtolower(trim((string)($bucket['worst_level'] ?? 'gris')));
                $categoryWorstLabel = trim((string)($bucket['worst_label'] ?? 'Gris'));
                ?>
                <tr>
                  <td class="fw-semibold"><?php echo $h((string)$category); ?></td>
                  <td><?php echo (int)($performanceBucket['verde'] ?? 0); ?> / <?php echo (int)($performanceBucket['amarillo'] ?? 0); ?> / <?php echo (int)($performanceBucket['rojo'] ?? 0); ?> / <?php echo (int)($performanceBucket['gris'] ?? 0); ?></td>
                  <td><?php echo (int)($qualityBucket['verde'] ?? 0); ?> / <?php echo (int)($qualityBucket['amarillo'] ?? 0); ?> / <?php echo (int)($qualityBucket['rojo'] ?? 0); ?> / <?php echo (int)($qualityBucket['gris'] ?? 0); ?></td>
                  <td><?php echo (int)($corporateBucket['verde'] ?? 0); ?> / <?php echo (int)($corporateBucket['amarillo'] ?? 0); ?> / <?php echo (int)($corporateBucket['rojo'] ?? 0); ?> / <?php echo (int)($corporateBucket['gris'] ?? 0); ?></td>
                  <td><span class="badge text-bg-<?php echo $h($trafficBadgeClass($categoryWorstLevel)); ?>"><?php echo $h($categoryWorstLabel); ?></span></td>
                </tr>
              <?php endforeach; ?>
              <?php if ($trafficByCategory === []): ?>
                <tr><td colspan="5" class="text-muted">No hay categorias calculadas para el corte.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-2">Lectura ejecutiva integrada</h2>
        <p class="mb-2"><?php echo $h($executiveConclusion); ?></p>
        <div class="row g-3">
          <div class="col-md-6">
            <div class="border rounded p-3 h-100 bg-light">
              <div class="fw-semibold mb-2">Politica y seguimiento</div>
              <ul class="small mb-0">
                <li>Meta por indicador: se define en Hoja 1 y gobierna el semaforo de desempeno.</li>
                <li>Calidad de dato: se valida en Hoja 2 (critico, medio, ok).</li>
                <li>Semaforo corporativo v2: integra desempeno + calidad con regla bloqueante por calidad roja.</li>
                <li>Gobierno de dato: antes de cerrar decisiones, depurar alertas de formula, mapeo y faltantes en Hoja 2.</li>
              </ul>
            </div>
          </div>
          <div class="col-md-6">
            <div class="border rounded p-3 h-100 bg-light">
              <div class="fw-semibold mb-2">Prioridades sugeridas</div>
              <ol class="small mb-0">
                <?php foreach ($priorities as $priority): ?>
                  <li>
                    <strong><?php echo $h((string)($priority['titulo'] ?? 'Prioridad')); ?>:</strong>
                    <?php echo $h((string)($priority['detalle'] ?? '')); ?>
                  </li>
                <?php endforeach; ?>
                <?php if ($priorities === []): ?>
                  <li>Sin prioridades registradas para este corte.</li>
                <?php endif; ?>
              </ol>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-2">Consideraciones por factor</h2>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle mb-0">
            <thead>
              <tr>
                <th>Desempeno</th>
                <th>Calidad</th>
                <th>Corporativo</th>
                <th>Indicador</th>
                <th>Valor</th>
                <th>Que mide</th>
                <th>Interpretacion del corte</th>
                <th>Accion sugerida</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($diagnostics as $diag): ?>
                <?php
                $diagCode = strtoupper(trim((string)($diag['codigo'] ?? '')));
                $diagState = strtolower(trim((string)($diag['estado'] ?? 'observacion')));
                $diagValue = $diag['valor'] ?? null;
                $diagUnit = (string)($diag['unidad'] ?? '');
                $definition = $diagnosticDefinitionMap[$diagCode] ?? 'Mide desempeno financiero del factor segun formula del indicador.';
                $trafficRow = isset($trafficByCode[$diagCode]) && is_array($trafficByCode[$diagCode]) ? (array)$trafficByCode[$diagCode] : [];
                $performance = isset($trafficRow['performance']) && is_array($trafficRow['performance']) ? (array)$trafficRow['performance'] : ['label' => strtoupper($diagState), 'level' => $diagState];
                $quality = isset($trafficRow['quality']) && is_array($trafficRow['quality']) ? (array)$trafficRow['quality'] : ['label' => 'Gris', 'level' => 'gris'];
                $corporate = isset($trafficRow['corporate']) && is_array($trafficRow['corporate']) ? (array)$trafficRow['corporate'] : ['label' => 'Gris', 'level' => 'gris'];
                ?>
                <tr>
                  <td><span class="badge text-bg-<?php echo $h($trafficBadgeClass((string)($performance['level'] ?? 'gris'))); ?>"><?php echo $h((string)($performance['label'] ?? 'Gris')); ?></span></td>
                  <td><span class="badge text-bg-<?php echo $h($trafficBadgeClass((string)($quality['level'] ?? 'gris'))); ?>"><?php echo $h((string)($quality['label'] ?? 'Gris')); ?></span></td>
                  <td><span class="badge text-bg-<?php echo $h($trafficBadgeClass((string)($corporate['level'] ?? 'gris'))); ?>" title="<?php echo $h((string)($corporate['reason'] ?? '')); ?>"><?php echo $h((string)($corporate['label'] ?? 'Gris')); ?></span></td>
                  <td class="fw-semibold"><?php echo $h((string)($diag['nombre'] ?? $diagCode)); ?></td>
                  <td><?php echo $h($formatWithUnit($diagValue, $diagUnit)); ?></td>
                  <td class="small"><?php echo $h($definition); ?></td>
                  <td class="small"><?php echo $h((string)($diag['lectura'] ?? 'Sin lectura')); ?></td>
                  <td class="small"><?php echo $h($actionSuggestion($diagState)); ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if ($diagnostics === []): ?>
                <tr><td colspan="8" class="text-muted">No hay diagnosticos disponibles para los filtros seleccionados.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-2">Resumen de soporte por indicador (trasladado desde hoja 1)</h2>
        <div class="small text-muted mb-2">
          Este resumen muestra la base tecnica de cada indicador: cuantas variables lo alimentan, cuantas tienen alerta y su estado corporativo actual.
        </div>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle mb-0">
            <thead>
              <tr>
                <th>Indicador</th>
                <th>Variables base</th>
                <th>Variables con alerta</th>
                <th>Estado base</th>
                <th>Calidad v2</th>
                <th>Corporativo v2</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($impactByIndicator as $impact): ?>
                <?php
                $impactCode = strtoupper(trim((string)($impact['codigo'] ?? '')));
                $impactAlerts = (int)($impact['con_alerta'] ?? 0);
                $impactVariables = (int)($impact['variables'] ?? 0);
                $impactStateText = $impactAlerts > 0 ? 'Revisar fuentes' : 'OK';
                $impactTraffic = isset($trafficByCode[$impactCode]) && is_array($trafficByCode[$impactCode]) ? (array)$trafficByCode[$impactCode] : [];
                $impactQuality = isset($impactTraffic['quality']) && is_array($impactTraffic['quality']) ? (array)$impactTraffic['quality'] : ['level' => 'gris', 'label' => 'Gris'];
                $impactCorporate = isset($impactTraffic['corporate']) && is_array($impactTraffic['corporate']) ? (array)$impactTraffic['corporate'] : ['level' => 'gris', 'label' => 'Gris'];
                ?>
                <tr>
                  <td class="fw-semibold"><?php echo $h($impactCode); ?></td>
                  <td><?php echo $impactVariables; ?></td>
                  <td><?php echo $impactAlerts; ?></td>
                  <td><?php echo $h($impactStateText); ?></td>
                  <td><span class="badge text-bg-<?php echo $h($trafficBadgeClass((string)($impactQuality['level'] ?? 'gris'))); ?>"><?php echo $h((string)($impactQuality['label'] ?? 'Gris')); ?></span></td>
                  <td><span class="badge text-bg-<?php echo $h($trafficBadgeClass((string)($impactCorporate['level'] ?? 'gris'))); ?>"><?php echo $h((string)($impactCorporate['label'] ?? 'Gris')); ?></span></td>
                </tr>
              <?php endforeach; ?>
              <?php if ($impactByIndicator === []): ?>
                <tr><td colspan="6" class="text-muted">No hay soporte tecnico por indicador para este corte.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-2">
      <div class="card-body">
        <h2 class="h6 mb-2">Anexo tecnico: formulas, variables y cumplimiento por categoria</h2>
        <div class="small text-muted mb-2">
          Formula de cumplimiento: <strong>(resultado / objetivo) x 100</strong>. Si no existe meta configurada, se usa meta sugerida.
        </div>
      </div>
    </div>

    <?php if ($groups === []): ?>
      <div class="alert alert-warning">No hay indicadores disponibles para los filtros seleccionados.</div>
    <?php endif; ?>

    <div class="accordion" id="accordionIndicadores">
      <?php $groupIndex = 0; ?>
      <?php foreach ($groups as $category => $groupRows): ?>
        <?php
        $groupIndex++;
        $headingId = 'headingGroup' . $groupIndex;
        $collapseId = 'collapseGroup' . $groupIndex;
        ?>
        <div class="accordion-item mb-2 shadow-sm">
          <h2 class="accordion-header" id="<?php echo $h($headingId); ?>">
            <button class="accordion-button <?php echo $groupIndex === 1 ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo $h($collapseId); ?>" aria-expanded="<?php echo $groupIndex === 1 ? 'true' : 'false'; ?>" aria-controls="<?php echo $h($collapseId); ?>">
              <strong><?php echo $h($category); ?></strong>&nbsp;<span class="text-muted">(<?php echo (int)count($groupRows); ?> indicadores)</span>
            </button>
          </h2>
          <div id="<?php echo $h($collapseId); ?>" class="accordion-collapse collapse <?php echo $groupIndex === 1 ? 'show' : ''; ?>" aria-labelledby="<?php echo $h($headingId); ?>" data-bs-parent="#accordionIndicadores">
            <div class="accordion-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle">
                  <thead class="table-light">
                    <tr>
                      <th style="min-width: 220px;">Indicador</th>
                      <th style="min-width: 240px;">Formula</th>
                      <th style="min-width: 340px;">Variables y valor asumido</th>
                      <th style="min-width: 140px;">Resultado</th>
                      <th style="min-width: 160px;">Objetivo</th>
                      <th style="min-width: 130px;">Cumplimiento</th>
                      <th style="min-width: 120px;">Desempeno</th>
                      <th style="min-width: 120px;">Calidad</th>
                      <th style="min-width: 120px;">Corporativo</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($groupRows as $indicatorRow): ?>
                      <?php
                      $code = strtoupper(trim((string)($indicatorRow['codigo'] ?? '')));
                      $name = trim((string)($indicatorRow['nombre'] ?? $code));
                      $formula = trim((string)($indicatorRow['formula'] ?? ''));
                      $unit = (string)($indicatorRow['unidad'] ?? '');
                      $result = $indicatorRow['anual'] ?? null;
                      $objective = $indicatorRow['_objective'] ?? null;
                      $objectiveSource = (string)($indicatorRow['_objective_source'] ?? '');
                      $compliance = $indicatorRow['_compliance'] ?? null;
                      $variables = isset($indicatorRow['_variables']) && is_array($indicatorRow['_variables']) ? $indicatorRow['_variables'] : [];
                      $performanceLevel = strtolower(trim((string)($indicatorRow['_traffic_performance_level'] ?? 'gris')));
                      $performanceLabel = trim((string)($indicatorRow['_traffic_performance_label'] ?? 'Gris'));
                      $qualityLevel = strtolower(trim((string)($indicatorRow['_traffic_quality_level'] ?? 'gris')));
                      $qualityLabel = trim((string)($indicatorRow['_traffic_quality_label'] ?? 'Gris'));
                      $corporateLevel = strtolower(trim((string)($indicatorRow['_traffic_corporate_level'] ?? 'gris')));
                      $corporateLabel = trim((string)($indicatorRow['_traffic_corporate_label'] ?? 'Gris'));
                      $corporateReason = trim((string)($indicatorRow['_traffic_corporate_reason'] ?? ''));
                      ?>
                      <tr>
                        <td>
                          <div class="fw-semibold"><?php echo $h($name); ?></div>
                          <div><code><?php echo $h($code); ?></code></div>
                        </td>
                        <td><code><?php echo $h($formula !== '' ? $formula : 'Sin formula'); ?></code></td>
                        <td>
                          <?php if ($variables === []): ?>
                            <span class="text-muted">Sin variables detectadas</span>
                          <?php else: ?>
                            <?php foreach ($variables as $variable): ?>
                              <div class="small mb-1">
                                <code><?php echo $h((string)($variable['codigo'] ?? '')); ?></code>
                                =
                                <strong><?php echo $h($formatNumber($variable['valor'] ?? null)); ?></strong>
                                <span class="text-muted">(<?php echo $h((string)($variable['origen'] ?? '')); ?>)</span>
                              </div>
                            <?php endforeach; ?>
                          <?php endif; ?>
                        </td>
                        <td class="fw-semibold"><?php echo $h($formatWithUnit($result, $unit)); ?></td>
                        <td>
                          <div class="fw-semibold"><?php echo $h($formatWithUnit($objective, $unit)); ?></div>
                          <?php if ($objective !== null): ?>
                            <span class="badge text-bg-light border"><?php echo $h($objectiveSource); ?></span>
                          <?php endif; ?>
                        </td>
                        <td class="fw-semibold">
                          <?php echo $h($compliance !== null ? number_format((float)$compliance, 2, ',', '.') . '%' : 'N/A'); ?>
                        </td>
                        <td>
                          <span class="badge text-bg-<?php echo $h($trafficBadgeClass($performanceLevel)); ?>"><?php echo $h($performanceLabel); ?></span>
                        </td>
                        <td>
                          <span class="badge text-bg-<?php echo $h($trafficBadgeClass($qualityLevel)); ?>"><?php echo $h($qualityLabel); ?></span>
                        </td>
                        <td>
                          <span class="badge text-bg-<?php echo $h($trafficBadgeClass($corporateLevel)); ?>" title="<?php echo $h($corporateReason); ?>"><?php echo $h($corporateLabel); ?></span>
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
  </main>

  <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
</body>
</html>
