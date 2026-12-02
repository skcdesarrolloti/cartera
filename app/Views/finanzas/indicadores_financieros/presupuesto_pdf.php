<?php

declare(strict_types=1);

$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$summary = (array)($report['summary'] ?? []);
$rows = (array)($report['rows'] ?? []);
$messages = isset($messages) && is_array($messages) ? $messages : [];
$errors = isset($errors) && is_array($errors) ? $errors : [];
$isPrintView = isset($isPrintView) ? (bool)$isPrintView : ((string)($_GET['print'] ?? '0') === '1');
$selectedIncomeProfile = isset($selectedIncomeProfile) ? strtolower(trim((string)$selectedIncomeProfile)) : (string)($report['income_profile'] ?? 'niif');
if (!in_array($selectedIncomeProfile, ['niif', 'gerencial'], true)) {
  $selectedIncomeProfile = 'niif';
}
$incomeProfilePolicy = isset($incomeProfilePolicy) && is_array($incomeProfilePolicy) ? $incomeProfilePolicy : [];
$profileLocked = !empty($incomeProfilePolicy['is_locked']);
$incomeProfileLabel = $selectedIncomeProfile === 'gerencial' ? 'Gerencial' : 'NIIF';

$recommendedTargetsProfiles = isset($report['recommended_targets_profiles']) && is_array($report['recommended_targets_profiles'])
  ? (array)$report['recommended_targets_profiles']
  : [];
$recommendedTargetsNiif = isset($recommendedTargetsProfiles['niif']) && is_array($recommendedTargetsProfiles['niif'])
  ? (array)$recommendedTargetsProfiles['niif']
  : [];
$recommendedTargetsGerencial = isset($recommendedTargetsProfiles['gerencial']) && is_array($recommendedTargetsProfiles['gerencial'])
  ? (array)$recommendedTargetsProfiles['gerencial']
  : [];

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

$formatByUnit = static function ($value, string $unit): string {
  if ($value === null || $value === '' || !is_numeric((string)$value)) {
    return 'N/A';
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
    return 'N/A';
  }
  $value = (int)$days;
  if ($value <= 0) {
    return 'N/A';
  }
  if ($value <= 30) {
    return $value . ' dias (corto plazo)';
  }
  if ($value <= 90) {
    return $value . ' dias (corto-mediano)';
  }
  return $value . ' dias (mediano plazo)';
};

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

$matrixRows = [];
$counterSuggestedAny = 0;
$counterSuggestedActive = 0;
$counterConfigured = 0;
$counterPendingPolicy = 0;
$monthlyDisciplineCounter = [
  'al_dia' => 0,
  'fuera_ventana' => 0,
  'pendiente_mes' => 0,
];

foreach ($rows as $row) {
  if (!is_array($row)) {
    continue;
  }
  $code = strtoupper(trim((string)($row['codigo'] ?? '')));
  if ($code === '') {
    continue;
  }
  $name = trim((string)($row['nombre'] ?? $code));
  $category = trim((string)($row['categoria'] ?? 'General'));
  $unit = strtolower(trim((string)($row['unidad'] ?? '')));
  $result = array_key_exists('anual', $row) && $row['anual'] !== null ? (float)$row['anual'] : null;

  $configuredTarget = array_key_exists('meta', $row) && $row['meta'] !== null ? (float)$row['meta'] : null;
  $configuredObs = trim((string)($row['meta_observacion'] ?? ''));
  $configuredSourceRaw = trim((string)($row['meta_source'] ?? ''));
  $configuredSourceLabel = $targetSourceLabel($configuredSourceRaw);
  $configuredBy = trim((string)($row['meta_modified_by'] ?? ''));
  $configuredAt = $formatDateTime((string)($row['meta_updated_at'] ?? ''));
  $configuredTrendRaw = trim((string)($row['meta_result_trend'] ?? 'sin_base'));
  $configuredTrendLabel = $targetTrendLabel($configuredTrendRaw);
  $configuredPlanOwner = trim((string)($row['plan_responsable'] ?? ''));
  $configuredPlanDueDate = trim((string)($row['plan_fecha_compromiso'] ?? ''));
  $configuredPlanUpdatedRaw = trim((string)($row['plan_updated_at'] ?? ''));
  $configuredPlanUpdatedLabel = $formatDateTime($configuredPlanUpdatedRaw);
  $configuredPlanProgressPct = array_key_exists('plan_avance_pct', $row) && $row['plan_avance_pct'] !== null && is_numeric((string)$row['plan_avance_pct'])
    ? (float)$row['plan_avance_pct']
    : 0.0;
  if ($configuredPlanProgressPct < 0) {
    $configuredPlanProgressPct = 0.0;
  } elseif ($configuredPlanProgressPct > 100) {
    $configuredPlanProgressPct = 100.0;
  }
  $activeSuggestedTarget = array_key_exists('meta_recomendada', $row) && $row['meta_recomendada'] !== null ? (float)$row['meta_recomendada'] : null;
  $activeSuggestedObs = trim((string)($row['meta_recomendada_observacion'] ?? ''));
  $activeSuggestedJustification = trim((string)($row['meta_recomendada_justificacion'] ?? ''));
  $activeSuggestedAlternatives = trim((string)($row['meta_recomendada_alternativas'] ?? ''));
  $activeSuggestedAlternativesRationale = trim((string)($row['meta_recomendada_alternativas_justificacion'] ?? ''));
  $activeSuggestedPriority = trim((string)($row['meta_recomendada_prioridad'] ?? ''));
  $activeSuggestedHorizonDays = array_key_exists('meta_recomendada_horizonte_dias', $row) && $row['meta_recomendada_horizonte_dias'] !== null
    ? (int)$row['meta_recomendada_horizonte_dias']
    : null;

  $niifSuggested = isset($recommendedTargetsNiif[$code]['meta']) && is_numeric((string)$recommendedTargetsNiif[$code]['meta'])
    ? (float)$recommendedTargetsNiif[$code]['meta']
    : null;
  $niifObs = isset($recommendedTargetsNiif[$code]['observacion']) ? trim((string)$recommendedTargetsNiif[$code]['observacion']) : '';
  $niifJustification = isset($recommendedTargetsNiif[$code]['justificacion']) ? trim((string)$recommendedTargetsNiif[$code]['justificacion']) : '';
  $niifAlternatives = isset($recommendedTargetsNiif[$code]['alternativas']) ? trim((string)$recommendedTargetsNiif[$code]['alternativas']) : '';
  $niifAlternativesRationale = isset($recommendedTargetsNiif[$code]['alternativas_justificacion']) ? trim((string)$recommendedTargetsNiif[$code]['alternativas_justificacion']) : '';
  $niifPriority = isset($recommendedTargetsNiif[$code]['prioridad']) ? trim((string)$recommendedTargetsNiif[$code]['prioridad']) : '';
  $niifHorizonDays = isset($recommendedTargetsNiif[$code]['horizonte_dias']) ? (int)$recommendedTargetsNiif[$code]['horizonte_dias'] : null;
  $gerSuggested = isset($recommendedTargetsGerencial[$code]['meta']) && is_numeric((string)$recommendedTargetsGerencial[$code]['meta'])
    ? (float)$recommendedTargetsGerencial[$code]['meta']
    : null;
  $gerObs = isset($recommendedTargetsGerencial[$code]['observacion']) ? trim((string)$recommendedTargetsGerencial[$code]['observacion']) : '';
  $gerJustification = isset($recommendedTargetsGerencial[$code]['justificacion']) ? trim((string)$recommendedTargetsGerencial[$code]['justificacion']) : '';
  $gerAlternatives = isset($recommendedTargetsGerencial[$code]['alternativas']) ? trim((string)$recommendedTargetsGerencial[$code]['alternativas']) : '';
  $gerAlternativesRationale = isset($recommendedTargetsGerencial[$code]['alternativas_justificacion']) ? trim((string)$recommendedTargetsGerencial[$code]['alternativas_justificacion']) : '';
  $gerPriority = isset($recommendedTargetsGerencial[$code]['prioridad']) ? trim((string)$recommendedTargetsGerencial[$code]['prioridad']) : '';
  $gerHorizonDays = isset($recommendedTargetsGerencial[$code]['horizonte_dias']) ? (int)$recommendedTargetsGerencial[$code]['horizonte_dias'] : null;

  $hasAnySuggested = $niifSuggested !== null || $gerSuggested !== null;
  if ($hasAnySuggested) {
    $counterSuggestedAny++;
  }
  if ($activeSuggestedTarget !== null) {
    $counterSuggestedActive++;
  }
  if ($configuredTarget !== null) {
    $counterConfigured++;
  }

  $budgetTarget = $configuredTarget ?? $activeSuggestedTarget;
  $budgetSource = $configuredTarget !== null
    ? $configuredSourceLabel
    : ($activeSuggestedTarget !== null ? 'Sugerida perfil ' . $incomeProfileLabel : 'Sin meta');
  $gap = ($result !== null && $budgetTarget !== null) ? ($result - $budgetTarget) : null;
  $compliance = ($result !== null && $budgetTarget !== null && abs($budgetTarget) > 0.000001)
    ? (($result / $budgetTarget) * 100.0)
    : null;

  if ($budgetTarget === null) {
    $counterPendingPolicy++;
  }

  $suggestedStatus = 'Sin sugerida';
  if ($activeSuggestedTarget !== null) {
    $suggestedStatus = 'Sugerida perfil activo';
  } elseif ($hasAnySuggested) {
    $suggestedStatus = 'Sugerida solo en otro perfil';
  }

  $observation = $configuredObs !== ''
    ? $configuredObs
    : ($activeSuggestedObs !== ''
      ? $activeSuggestedObs
      : ($selectedIncomeProfile === 'gerencial' ? $gerObs : $niifObs));

  $activeJustification = $activeSuggestedJustification !== ''
    ? $activeSuggestedJustification
    : ($selectedIncomeProfile === 'gerencial' ? $gerJustification : $niifJustification);
  $activeAlternatives = $activeSuggestedAlternatives !== ''
    ? $activeSuggestedAlternatives
    : ($selectedIncomeProfile === 'gerencial' ? $gerAlternatives : $niifAlternatives);
  $activeAlternativesRationale = $activeSuggestedAlternativesRationale !== ''
    ? $activeSuggestedAlternativesRationale
    : ($selectedIncomeProfile === 'gerencial' ? $gerAlternativesRationale : $niifAlternativesRationale);
  $activePriority = $activeSuggestedPriority !== ''
    ? $activeSuggestedPriority
    : ($selectedIncomeProfile === 'gerencial' ? $gerPriority : $niifPriority);
  $activeHorizonDays = $activeSuggestedHorizonDays !== null
    ? $activeSuggestedHorizonDays
    : ($selectedIncomeProfile === 'gerencial' ? $gerHorizonDays : $niifHorizonDays);
  $planState = $planTrackingState($configuredPlanOwner, $configuredPlanDueDate, $configuredPlanProgressPct);
  $monthlyDiscipline = $monthlyDisciplineState($configuredPlanUpdatedRaw, $monthlyLoadCutoffDay);
  $monthlyDisciplineKey = (string)($monthlyDiscipline['key'] ?? 'pendiente_mes');
  if (!array_key_exists($monthlyDisciplineKey, $monthlyDisciplineCounter)) {
    $monthlyDisciplineKey = 'pendiente_mes';
  }
  $monthlyDisciplineCounter[$monthlyDisciplineKey]++;

  $matrixRows[] = [
    'codigo' => $code,
    'nombre' => $name,
    'categoria' => $category !== '' ? $category : 'General',
    'unidad' => $unit,
    'resultado' => $result,
    'meta_configurada' => $configuredTarget,
    'meta_sugerida_activa' => $activeSuggestedTarget,
    'meta_sugerida_niif' => $niifSuggested,
    'meta_sugerida_gerencial' => $gerSuggested,
    'meta_presupuesto' => $budgetTarget,
    'fuente' => $budgetSource,
    'meta_modificada_por' => $configuredBy !== '' ? $configuredBy : 'N/A',
    'meta_actualizada_en' => $configuredAt,
    'meta_tendencia' => $configuredTrendLabel,
    'plan_responsable' => $configuredPlanOwner !== '' ? $configuredPlanOwner : 'Pendiente definir',
    'plan_fecha_compromiso' => $configuredPlanDueDate,
    'plan_avance_pct' => $configuredPlanProgressPct,
    'plan_estado' => $planState,
    'plan_disciplina' => $monthlyDiscipline,
    'plan_actualizado_en' => $configuredPlanUpdatedLabel,
    'brecha' => $gap,
    'cumplimiento' => $compliance,
    'sugerida_estado' => $suggestedStatus,
    'observacion' => $observation,
    'justificacion' => $activeJustification,
    'alternativas' => $activeAlternatives,
    'alternativas_justificacion' => $activeAlternativesRationale,
    'prioridad' => $activePriority,
    'horizonte' => $activeHorizonDays,
  ];
}

usort($matrixRows, static function (array $a, array $b): int {
  $ac = strtoupper((string)($a['categoria'] ?? ''));
  $bc = strtoupper((string)($b['categoria'] ?? ''));
  if ($ac !== $bc) {
    return $ac <=> $bc;
  }
  return strtoupper((string)($a['codigo'] ?? '')) <=> strtoupper((string)($b['codigo'] ?? ''));
});

$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
$baseQuery = 'area_id=' . (int)$selectedAreaId
  . '&anio=' . (int)$selectedYear
  . '&mode=' . urlencode((string)$selectedMode)
  . '&income_profile=' . urlencode($selectedIncomeProfile)
  . '&codigo=' . urlencode((string)$selectedCode)
  . '&view=presupuesto_pdf';
$printUrl = $url('finanzas/indicadores') . '?' . $baseQuery . '&print=1';
$selfUrl = $url('finanzas/indicadores') . '?' . $baseQuery;
$backUrl = $url('finanzas/indicadores') . '?area_id=' . (int)$selectedAreaId
  . '&anio=' . (int)$selectedYear
  . '&mode=' . urlencode((string)$selectedMode)
  . '&income_profile=' . urlencode($selectedIncomeProfile)
  . '&codigo=' . urlencode((string)$selectedCode)
  . '&view=hoja';
$buildTag = 'IND-BUDGET-20260412-1';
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
    @media print {
      @page {
        size: A4 landscape;
        margin: 10mm;
      }
      body {
        background: #fff !important;
      }
      .screen-only {
        display: none !important;
      }
      .card {
        border: 1px solid #d9d9d9 !important;
        box-shadow: none !important;
      }
      .table {
        font-size: 11px;
      }
    }
  </style>
</head>
<body class="bg-light">
  <main class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 screen-only">
      <h1 class="h4 m-0"><?php echo $h((string)$title); ?> <span class="badge text-bg-light border align-middle"><?php echo $h($buildTag); ?></span></h1>
      <div class="d-flex gap-2">
        <a class="btn btn-outline-primary btn-sm" href="<?php echo $h($backUrl); ?>">Volver a hoja 1</a>
        <a class="btn btn-primary btn-sm" href="<?php echo $h($printUrl); ?>" target="_blank">Vista para PDF</a>
      </div>
    </div>

    <div class="card shadow-sm mb-3 screen-only">
      <div class="card-body">
        <form method="get" class="row g-3">
          <input type="hidden" name="view" value="presupuesto_pdf">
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
                <option value="<?php echo (int)$selectedYear; ?>"><?php echo (int)$selectedYear; ?></option>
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
          <div class="col-md-1 d-flex align-items-end">
            <button class="btn btn-primary w-100">Consultar</button>
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <a class="btn btn-outline-secondary w-100" href="<?php echo $h($selfUrl); ?>">Limpiar filtro</a>
          </div>
        </form>
      </div>
    </div>

    <?php foreach ($messages as $message): ?>
      <div class="alert alert-success screen-only"><?php echo $h((string)$message); ?></div>
    <?php endforeach; ?>
    <?php foreach ($errors as $error): ?>
      <div class="alert alert-danger screen-only"><?php echo $h((string)$error); ?></div>
    <?php endforeach; ?>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <div>
            <div class="h6 mb-1">Informe de presupuestos de indicadores</div>
            <div class="small text-muted">
              Perfil activo: <strong><?php echo $h($incomeProfileLabel); ?></strong>.
              Este informe gerencial interno muestra por indicador meta sugerida/configurada, presupuesto vigente, prioridad, horizonte, justificacion tecnica, alternativas y criterio de decision de alternativas.
            </div>
          </div>
          <?php if ($isPrintView): ?>
            <div class="small text-muted">Generado para impresion PDF</div>
          <?php endif; ?>
        </div>

        <div class="row g-2 mb-2">
          <div class="col-md-3"><div class="border rounded p-2 bg-light small"><strong>Indicadores</strong><div><?php echo count($matrixRows); ?></div></div></div>
          <div class="col-md-3"><div class="border rounded p-2 bg-light small"><strong>Con meta configurada</strong><div><?php echo $counterConfigured; ?></div></div></div>
          <div class="col-md-3"><div class="border rounded p-2 bg-light small"><strong>Con sugerida (perfil activo)</strong><div><?php echo $counterSuggestedActive; ?></div></div></div>
          <div class="col-md-3"><div class="border rounded p-2 bg-light small"><strong>Sin sugerida en ambos perfiles</strong><div><?php echo max(0, count($matrixRows) - $counterSuggestedAny); ?></div></div></div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-md-4"><div class="border rounded p-2 bg-light small"><strong>Disciplina 1-<?php echo (int)$monthlyLoadCutoffDay; ?>: Al dia</strong><div><?php echo (int)$monthlyDisciplineCounter['al_dia']; ?></div></div></div>
          <div class="col-md-4"><div class="border rounded p-2 bg-light small"><strong>Disciplina 1-<?php echo (int)$monthlyLoadCutoffDay; ?>: Fuera ventana</strong><div><?php echo (int)$monthlyDisciplineCounter['fuera_ventana']; ?></div></div></div>
          <div class="col-md-4"><div class="border rounded p-2 bg-light small"><strong>Disciplina 1-<?php echo (int)$monthlyLoadCutoffDay; ?>: Pendiente mes</strong><div><?php echo (int)$monthlyDisciplineCounter['pendiente_mes']; ?></div></div></div>
        </div>
        <div class="alert alert-secondary py-2 small mb-0">
          Pendientes de politica (sin meta configurada y sin sugerida del perfil activo): <strong><?php echo $counterPendingPolicy; ?></strong>.
          Politica mensual: cargar/actualizar indicadores en los primeros <strong><?php echo (int)$monthlyLoadCutoffDay; ?> dias</strong> y actuar de inmediato.
          Fuera ventana: <strong><?php echo (int)$monthlyDisciplineCounter['fuera_ventana']; ?></strong> | Pendiente mes: <strong><?php echo (int)$monthlyDisciplineCounter['pendiente_mes']; ?></strong>.
        </div>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle">
            <thead>
              <tr>
                <th>Categoria</th>
                <th>Indicador</th>
                <th>Resultado anual</th>
                <th>Meta configurada</th>
                <th>Sugerida perfil activo</th>
                <th>Sugerida NIIF</th>
                <th>Sugerida Gerencial</th>
                <th>Presupuesto vigente</th>
                <th>Fuente</th>
                <th>Modificada por</th>
                <th>Fecha mod.</th>
                <th>Tendencia resultado</th>
                <th>Responsable</th>
                <th>Fecha compromiso</th>
                <th>Avance plan</th>
                <th>Estado plan</th>
                <th>Disciplina 1-<?php echo (int)$monthlyLoadCutoffDay; ?></th>
                <th>Ult. act. plan</th>
                <th>Brecha</th>
                <th>% Cumpl.</th>
                <th>Estado sugerida</th>
                <th>Prioridad sugerida</th>
                <th>Horizonte sugerido</th>
                <th>Justificacion sugerida</th>
                <th>Alternativas de solucion</th>
                <th>Justificacion de alternativas</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($matrixRows as $item): ?>
                <?php
                $rowClass = 'state-ok';
                if ((string)($item['sugerida_estado'] ?? '') === 'Sin sugerida' && ($item['meta_configurada'] ?? null) === null) {
                  $rowClass = 'state-danger';
                } elseif (($item['meta_configurada'] ?? null) === null) {
                  $rowClass = 'state-warn';
                }
                ?>
                <tr class="<?php echo $h($rowClass); ?>">
                  <td><?php echo $h((string)($item['categoria'] ?? 'General')); ?></td>
                  <td><strong><?php echo $h((string)($item['codigo'] ?? '')); ?></strong><div class="text-muted"><?php echo $h((string)($item['nombre'] ?? '')); ?></div></td>
                  <td><?php echo $h($formatByUnit($item['resultado'] ?? null, (string)($item['unidad'] ?? ''))); ?></td>
                  <td><?php echo $h($formatByUnit($item['meta_configurada'] ?? null, (string)($item['unidad'] ?? ''))); ?></td>
                  <td><?php echo $h($formatByUnit($item['meta_sugerida_activa'] ?? null, (string)($item['unidad'] ?? ''))); ?></td>
                  <td><?php echo $h($formatByUnit($item['meta_sugerida_niif'] ?? null, (string)($item['unidad'] ?? ''))); ?></td>
                  <td><?php echo $h($formatByUnit($item['meta_sugerida_gerencial'] ?? null, (string)($item['unidad'] ?? ''))); ?></td>
                  <td><?php echo $h($formatByUnit($item['meta_presupuesto'] ?? null, (string)($item['unidad'] ?? ''))); ?></td>
                  <td><?php echo $h((string)($item['fuente'] ?? 'Sin meta')); ?></td>
                  <td><?php echo $h((string)($item['meta_modificada_por'] ?? 'N/A')); ?></td>
                  <td><?php echo $h((string)($item['meta_actualizada_en'] ?? 'N/A')); ?></td>
                  <td><?php echo $h((string)($item['meta_tendencia'] ?? 'N/A')); ?></td>
                  <td><?php echo $h((string)($item['plan_responsable'] ?? 'Pendiente definir')); ?></td>
                  <td><?php echo $h(trim((string)($item['plan_fecha_compromiso'] ?? '')) !== '' ? (string)$item['plan_fecha_compromiso'] : 'Sin fecha'); ?></td>
                  <td><?php echo $h(number_format((float)($item['plan_avance_pct'] ?? 0.0), 2, ',', '.') . '%'); ?></td>
                  <td>
                    <?php $planState = isset($item['plan_estado']) && is_array($item['plan_estado']) ? (array)$item['plan_estado'] : ['label' => 'Sin plan', 'level' => 'secondary']; ?>
                    <span class="badge text-bg-<?php echo $h((string)($planState['level'] ?? 'secondary')); ?>"><?php echo $h((string)($planState['label'] ?? 'Sin plan')); ?></span>
                  </td>
                  <td>
                    <?php $disciplineState = isset($item['plan_disciplina']) && is_array($item['plan_disciplina']) ? (array)$item['plan_disciplina'] : ['label' => 'Pendiente mes', 'level' => 'secondary']; ?>
                    <span class="badge text-bg-<?php echo $h((string)($disciplineState['level'] ?? 'secondary')); ?>"><?php echo $h((string)($disciplineState['label'] ?? 'Pendiente mes')); ?></span>
                  </td>
                  <td><?php echo $h((string)($item['plan_actualizado_en'] ?? 'N/A')); ?></td>
                  <td><?php echo $h($formatByUnit($item['brecha'] ?? null, (string)($item['unidad'] ?? ''))); ?></td>
                  <td><?php echo ($item['cumplimiento'] ?? null) !== null ? $h(number_format((float)$item['cumplimiento'], 2, ',', '.') . '%') : 'N/A'; ?></td>
                  <td>
                    <?php echo $h((string)($item['sugerida_estado'] ?? 'Sin sugerida')); ?>
                    <?php if (trim((string)($item['observacion'] ?? '')) !== ''): ?>
                      <div class="text-muted"><?php echo $h((string)$item['observacion']); ?></div>
                    <?php endif; ?>
                  </td>
                  <td class="small"><?php echo $h(trim((string)($item['prioridad'] ?? '')) !== '' ? (string)$item['prioridad'] : 'N/A'); ?></td>
                  <td class="small"><?php echo $h($formatHorizon($item['horizonte'] ?? null)); ?></td>
                  <td class="small"><?php echo $h(trim((string)($item['justificacion'] ?? '')) !== '' ? (string)$item['justificacion'] : 'N/A'); ?></td>
                  <td class="small"><?php echo $h(trim((string)($item['alternativas'] ?? '')) !== '' ? (string)$item['alternativas'] : 'N/A'); ?></td>
                  <td class="small"><?php echo $h(trim((string)($item['alternativas_justificacion'] ?? '')) !== '' ? (string)$item['alternativas_justificacion'] : 'N/A'); ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if ($matrixRows === []): ?>
                <tr><td colspan="26" class="text-muted">No hay indicadores para el filtro actual.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
  <?php if ($isPrintView): ?>
    <script>
      window.addEventListener('load', () => {
        window.print();
      });
    </script>
  <?php endif; ?>
</body>
</html>
