<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$rows = (array)($report['rows'] ?? []);
$auditRows = (array)($report['audit_rows'] ?? []);
$corporateTraffic = isset($report['corporate_traffic']) && is_array($report['corporate_traffic']) ? (array)$report['corporate_traffic'] : [];
$trafficSummary = isset($corporateTraffic['summary']) && is_array($corporateTraffic['summary']) ? (array)$corporateTraffic['summary'] : [];
$trafficRuleDescription = trim((string)($trafficSummary['rule_description'] ?? 'Semaforo corporativo por doble validacion: desempeno y calidad de dato.'));
$trafficPerformanceCounter = isset($trafficSummary['performance']) && is_array($trafficSummary['performance']) ? (array)$trafficSummary['performance'] : ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
$trafficQualityCounter = isset($trafficSummary['quality']) && is_array($trafficSummary['quality']) ? (array)$trafficSummary['quality'] : ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
$trafficCorporateCounter = isset($trafficSummary['corporate']) && is_array($trafficSummary['corporate']) ? (array)$trafficSummary['corporate'] : ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
$messages = isset($messages) && is_array($messages) ? $messages : [];
$errors = isset($errors) && is_array($errors) ? $errors : [];
$selectedIncomeProfile = isset($selectedIncomeProfile) ? strtolower(trim((string)$selectedIncomeProfile)) : (string)($report['income_profile'] ?? 'niif');
if (!in_array($selectedIncomeProfile, ['niif', 'gerencial'], true)) {
  $selectedIncomeProfile = 'niif';
}
$incomeProfilePolicy = isset($incomeProfilePolicy) && is_array($incomeProfilePolicy) ? $incomeProfilePolicy : [];
$profileLocked = !empty($incomeProfilePolicy['is_locked']);
$auditSummary = ['total' => 0, 'critico' => 0, 'medio' => 0, 'ok' => 0];
foreach ($auditRows as $item) {
  $state = strtolower(trim((string)($item['estado'] ?? 'ok')));
  $auditSummary['total']++;
  if (isset($auditSummary[$state])) {
    $auditSummary[$state]++;
  }
}
$auditByCategory = [];
foreach ($auditRows as $item) {
  $category = trim((string)($item['categoria'] ?? 'General'));
  if ($category === '') {
    $category = 'General';
  }
  if (!isset($auditByCategory[$category])) {
    $auditByCategory[$category] = [
      'items' => [],
      'summary' => ['total' => 0, 'critico' => 0, 'medio' => 0, 'ok' => 0],
    ];
  }
  $state = strtolower(trim((string)($item['estado'] ?? 'ok')));
  $auditByCategory[$category]['items'][] = $item;
  $auditByCategory[$category]['summary']['total']++;
  if (isset($auditByCategory[$category]['summary'][$state])) {
    $auditByCategory[$category]['summary'][$state]++;
  }
}
if ($auditByCategory !== []) {
  ksort($auditByCategory, SORT_NATURAL | SORT_FLAG_CASE);
}
$buildTag = 'IND-20260408-3';

$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
$stepQuery = 'area_id=' . (int)$selectedAreaId
  . '&anio=' . (int)$selectedYear
  . '&mode=' . urlencode((string)$selectedMode)
  . '&income_profile=' . urlencode($selectedIncomeProfile)
  . '&codigo=' . urlencode((string)$selectedCode)
  . '&limit=' . (int)$tableLimit;

$stateClass = static function (string $state): string {
  return match ($state) {
    'critico' => 'danger',
    'medio' => 'warning',
    default => 'success',
  };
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
      <a class="btn btn-primary btn-sm step-link" href="<?php echo $h($url('finanzas/indicadores') . '?' . $stepQuery . '&view=auditoria'); ?>">2) Analisis tecnico</a>
      <a class="btn btn-outline-primary btn-sm step-link" href="<?php echo $h($url('finanzas/indicadores') . '?' . $stepQuery . '&view=analisis'); ?>">3) Lectura ejecutiva</a>
      <a class="btn btn-outline-success btn-sm step-link" href="<?php echo $h($url('finanzas/indicadores') . '?' . $stepQuery . '&view=auditoria&download=auditoria_csv'); ?>">Exportar CSV (perfil actual)</a>
      <a class="btn btn-success btn-sm step-link" href="<?php echo $h($url('finanzas/indicadores') . '?' . $stepQuery . '&view=auditoria&download=auditoria_csv_both'); ?>">Exportar CSV (NIIF + Gerencial)</a>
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
          <input type="hidden" name="view" value="auditoria">
          <div class="col-md-3">
            <label class="form-label">Area</label>
            <select class="form-select" name="area_id" required>
              <?php foreach ($areas as $area): ?>
                <?php $areaId = (int)($area['id'] ?? 0); ?>
                <option value="<?php echo $areaId; ?>" <?php echo $areaId === (int)$selectedAreaId ? 'selected' : ''; ?>><?php echo $h((string)($area['nombre'] ?? '')); ?></option>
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
          <div class="col-md-1">
            <label class="form-label">Limite</label>
            <input class="form-control" type="number" name="limit" min="25" max="250" step="25" value="<?php echo (int)$tableLimit; ?>">
          </div>
          <div class="col-md-12 d-flex justify-content-end">
            <button class="btn btn-primary">Actualizar auditoria</button>
          </div>
        </form>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Indicadores auditados</div><div class="h5 mb-0"><?php echo (int)$auditSummary['total']; ?></div></div></div></div>
      <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Criticos</div><div class="h5 mb-0 text-danger"><?php echo (int)$auditSummary['critico']; ?></div></div></div></div>
      <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">En observacion</div><div class="h5 mb-0 text-warning"><?php echo (int)$auditSummary['medio']; ?></div></div></div></div>
      <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">OK</div><div class="h5 mb-0 text-success"><?php echo (int)$auditSummary['ok']; ?></div></div></div></div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-2">Listado de indicadores por categoria</h2>
        <div class="small text-muted mb-2">
          Esta vista asegura trazabilidad completa por bloque funcional sin perder indicadores para seguimiento.
        </div>
        <div class="accordion" id="accordionAuditoriaCategorias">
          <?php $categoryIndex = 0; ?>
          <?php foreach ($auditByCategory as $category => $payload): ?>
            <?php
            $categoryIndex++;
            $items = isset($payload['items']) && is_array($payload['items']) ? (array)$payload['items'] : [];
            $catSummary = isset($payload['summary']) && is_array($payload['summary']) ? (array)$payload['summary'] : ['total' => 0, 'critico' => 0, 'medio' => 0, 'ok' => 0];
            $headingId = 'auditCategoryHeading' . $categoryIndex;
            $collapseId = 'auditCategoryCollapse' . $categoryIndex;
            ?>
            <div class="accordion-item">
              <h2 class="accordion-header" id="<?php echo $h($headingId); ?>">
                <button
                  class="accordion-button <?php echo $categoryIndex === 1 ? '' : 'collapsed'; ?>"
                  type="button"
                  data-bs-toggle="collapse"
                  data-bs-target="#<?php echo $h($collapseId); ?>"
                  aria-expanded="<?php echo $categoryIndex === 1 ? 'true' : 'false'; ?>"
                  aria-controls="<?php echo $h($collapseId); ?>">
                  <strong><?php echo $h((string)$category); ?></strong>&nbsp;
                  <span class="text-muted">
                    (<?php echo (int)($catSummary['total'] ?? 0); ?> indicadores |
                    C: <?php echo (int)($catSummary['critico'] ?? 0); ?> |
                    O: <?php echo (int)($catSummary['medio'] ?? 0); ?> |
                    OK: <?php echo (int)($catSummary['ok'] ?? 0); ?>)
                  </span>
                </button>
              </h2>
              <div
                id="<?php echo $h($collapseId); ?>"
                class="accordion-collapse collapse <?php echo $categoryIndex === 1 ? 'show' : ''; ?>"
                aria-labelledby="<?php echo $h($headingId); ?>"
                data-bs-parent="#accordionAuditoriaCategorias">
                <div class="accordion-body">
                  <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle mb-0">
                      <thead>
                        <tr>
                          <th>Codigo</th>
                          <th>Indicador</th>
                          <th>Estado</th>
                          <th>Valor anual</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($items as $item): ?>
                          <?php $itemState = strtolower(trim((string)($item['estado'] ?? 'ok'))); ?>
                          <tr>
                            <td class="fw-semibold"><?php echo $h((string)($item['codigo'] ?? '')); ?></td>
                            <td><?php echo $h((string)($item['nombre'] ?? '')); ?></td>
                            <td><span class="badge text-bg-<?php echo $h($stateClass($itemState)); ?>"><?php echo $h($itemState); ?></span></td>
                            <td><?php echo ($item['anual'] ?? null) !== null ? number_format((float)$item['anual'], 2, ',', '.') : 'N/A'; ?></td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
          <?php if ($auditByCategory === []): ?>
            <div class="text-muted small">No hay categorias para listar con los filtros actuales.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-2">Semaforo corporativo v2 (aplicado en auditoria)</h2>
        <div class="small text-muted mb-2"><?php echo $h($trafficRuleDescription); ?></div>
        <div class="row g-2">
          <div class="col-md-4"><div class="border rounded p-2 bg-light small"><strong>Desempeno</strong><div>V <?php echo (int)($trafficPerformanceCounter['verde'] ?? 0); ?> | A <?php echo (int)($trafficPerformanceCounter['amarillo'] ?? 0); ?> | R <?php echo (int)($trafficPerformanceCounter['rojo'] ?? 0); ?> | G <?php echo (int)($trafficPerformanceCounter['gris'] ?? 0); ?></div></div></div>
          <div class="col-md-4"><div class="border rounded p-2 bg-light small"><strong>Calidad</strong><div>V <?php echo (int)($trafficQualityCounter['verde'] ?? 0); ?> | A <?php echo (int)($trafficQualityCounter['amarillo'] ?? 0); ?> | R <?php echo (int)($trafficQualityCounter['rojo'] ?? 0); ?> | G <?php echo (int)($trafficQualityCounter['gris'] ?? 0); ?></div></div></div>
          <div class="col-md-4"><div class="border rounded p-2 bg-light small"><strong>Corporativo</strong><div>V <?php echo (int)($trafficCorporateCounter['verde'] ?? 0); ?> | A <?php echo (int)($trafficCorporateCounter['amarillo'] ?? 0); ?> | R <?php echo (int)($trafficCorporateCounter['rojo'] ?? 0); ?> | G <?php echo (int)($trafficCorporateCounter['gris'] ?? 0); ?></div></div></div>
        </div>
      </div>
    </div>

    <div class="alert alert-info py-2 small mb-3">
      Hoja 2: valida indicador por indicador la formula, valor anual y calidad de variables base antes de cerrar metas o decisiones.
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle mb-0">
            <thead>
              <tr>
                <th>Estado</th>
                <th>Desempeno</th>
                <th>Calidad</th>
                <th>Corporativo</th>
                <th>Codigo</th>
                <th>Indicador</th>
                <th>Categoria</th>
                <th>Valor anual</th>
                <th>Variables base</th>
                <th>Alertas base</th>
                <th>Formula</th>
                <th>Error calculo</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($auditRows as $item): ?>
                <?php
                $state = strtolower(trim((string)($item['estado'] ?? 'ok')));
                $badge = $stateClass($state);
                $components = isset($item['componentes']) && is_array($item['componentes']) ? $item['componentes'] : [];
                $componentsDetail = isset($item['componentes_detalle']) && is_array($item['componentes_detalle']) ? $item['componentes_detalle'] : [];
                $performanceLevel = strtolower(trim((string)($item['_traffic_performance_level'] ?? 'gris')));
                $performanceLabel = trim((string)($item['_traffic_performance_label'] ?? 'Gris'));
                $qualityLevel = strtolower(trim((string)($item['_traffic_quality_level'] ?? 'gris')));
                $qualityLabel = trim((string)($item['_traffic_quality_label'] ?? 'Gris'));
                $corporateLevel = strtolower(trim((string)($item['_traffic_corporate_level'] ?? 'gris')));
                $corporateLabel = trim((string)($item['_traffic_corporate_label'] ?? 'Gris'));
                $corporateReason = trim((string)($item['_traffic_corporate_reason'] ?? ''));
                ?>
                <tr>
                  <td><span class="badge text-bg-<?php echo $h($badge); ?>"><?php echo $h($state); ?></span></td>
                  <td><span class="badge text-bg-<?php echo $h($trafficBadgeClass($performanceLevel)); ?>"><?php echo $h($performanceLabel); ?></span></td>
                  <td><span class="badge text-bg-<?php echo $h($trafficBadgeClass($qualityLevel)); ?>"><?php echo $h($qualityLabel); ?></span></td>
                  <td><span class="badge text-bg-<?php echo $h($trafficBadgeClass($corporateLevel)); ?>" title="<?php echo $h($corporateReason); ?>"><?php echo $h($corporateLabel); ?></span></td>
                  <td class="fw-semibold"><?php echo $h((string)($item['codigo'] ?? '')); ?></td>
                  <td><?php echo $h((string)($item['nombre'] ?? '')); ?></td>
                  <td><?php echo $h((string)($item['categoria'] ?? '')); ?></td>
                  <td><?php echo ($item['anual'] ?? null) !== null ? number_format((float)$item['anual'], 2, ',', '.') : 'N/A'; ?></td>
                  <td><?php echo (int)($item['variables_total'] ?? 0); ?></td>
                  <td>
                    <?php echo (int)($item['variables_alerta'] ?? 0); ?>
                    <div class="small text-muted">
                      faltante: <?php echo (int)($item['faltante'] ?? 0); ?> |
                      sin_mapeo: <?php echo (int)($item['sin_mapeo'] ?? 0); ?> |
                      sin_valor: <?php echo (int)($item['sin_valor'] ?? 0); ?>
                    </div>
                  </td>
                  <td class="small">
                    <?php echo $h((string)($item['formula'] ?? '')); ?>
                    <?php if ($components !== []): ?>
                      <div class="small text-muted mt-1">Componentes: <?php echo $h(implode(', ', $components)); ?></div>
                    <?php endif; ?>
                    <?php if ($componentsDetail !== []): ?>
                      <div class="mt-2 border rounded p-2 bg-light">
                        <?php foreach ($componentsDetail as $componentTrace): ?>
                          <?php
                          $componentCode = (string)($componentTrace['codigo'] ?? '');
                          $componentName = (string)($componentTrace['nombre'] ?? '');
                          $componentAnnual = array_key_exists('anual', $componentTrace) && $componentTrace['anual'] !== null
                            ? number_format((float)$componentTrace['anual'], 2, ',', '.')
                            : 'N/A';
                          $componentFormula = trim((string)($componentTrace['formula_text'] ?? ''));
                          $componentMappings = isset($componentTrace['mapeos_detalle']) && is_array($componentTrace['mapeos_detalle']) ? (array)$componentTrace['mapeos_detalle'] : [];
                          ?>
                          <div class="mb-2 pb-2 border-bottom">
                            <div><strong><?php echo $h($componentCode); ?></strong> - <?php echo $h($componentName); ?></div>
                            <div class="text-muted">Valor componente: <?php echo $h($componentAnnual); ?></div>
                            <?php if ($componentFormula !== ''): ?>
                              <div class="text-muted">Formula componente: <?php echo $h($componentFormula); ?></div>
                            <?php endif; ?>
                            <?php if ($componentMappings !== []): ?>
                              <div class="mt-1">
                                <?php foreach ($componentMappings as $map): ?>
                                  <?php
                                  $mapSource = (string)($map['fuente'] ?? '');
                                  $mapCode = (string)($map['cuenta_codigo'] ?? '');
                                  $mapMode = (string)($map['match_mode'] ?? '');
                                  $mapSign = ((int)($map['signo'] ?? 1)) < 0 ? '-' : '+';
                                  $mapBase = number_format((float)($map['valor_base'] ?? 0), 2, ',', '.');
                                  $mapApplied = number_format((float)($map['valor_aplicado'] ?? 0), 2, ',', '.');
                                  ?>
                                  <div class="small">
                                    <?php echo $h($mapSource); ?> | <?php echo $h($mapSign . $mapCode); ?> (<?php echo $h($mapMode); ?>):
                                    base <?php echo $h($mapBase); ?> -> aplicado <?php echo $h($mapApplied); ?>
                                  </div>
                                <?php endforeach; ?>
                              </div>
                            <?php endif; ?>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td class="small"><?php echo $h((string)($item['error'] ?? '')); ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if ($auditRows === []): ?>
                <tr><td colspan="12" class="text-muted">No hay indicadores para auditar con los filtros actuales.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
  <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
</body>
</html>
