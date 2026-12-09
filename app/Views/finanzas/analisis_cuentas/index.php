<?php

declare(strict_types=1);

$h = static function (string $value): string {
  return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
};
$summary = (array)($report['summary'] ?? []);
$monthly = (array)($report['monthly'] ?? []);
$majorRows = (array)($report['major_rows'] ?? []);
$accountRows = (array)($report['account_rows'] ?? []);
$isBalanceComparative = (bool)($isBalanceComparative ?? false);
$selectedCompareYear = (int)($selectedCompareYear ?? 0);
$availableCompareYears = (array)($availableCompareYears ?? []);
$availableCuentaMayores = (array)($availableCuentaMayores ?? []);
$selectedCuentaMayor = (string)($selectedCuentaMayor ?? '');
$selectedPresentacionBalance = (string)($selectedPresentacionBalance ?? 'horizontal');
$applyBalanceAudit = false;
$selectedPresentacionBalance = in_array($selectedPresentacionBalance, ['horizontal', 'vertical', 'ambas'], true) ? $selectedPresentacionBalance : 'horizontal';
$presentations = (array)($report['presentations'] ?? []);
$horizontalPresentation = (array)($presentations['horizontal'] ?? []);
$verticalPresentation = (array)($presentations['vertical'] ?? []);
$horizontalRows = (array)($horizontalPresentation['rows'] ?? []);
$verticalRows = (array)($verticalPresentation['rows'] ?? []);
$balanceMonthlyAccounts = (array)($report['monthly_balance_accounts'] ?? []);
$balanceMonthlyAvailable = (array)($report['monthly_balance_available'] ?? []);
$balanceMonthlyMajor = (string)($report['monthly_balance_major'] ?? '');
$balanceMonthlyDiagnostic = (array)($report['monthly_balance_diagnostic'] ?? []);
$balanceMonthlyField = (string)($report['monthly_balance_field'] ?? 'resultado_fallback');
if (!in_array($balanceMonthlyField, ['resultado', 'presupuesto', 'resultado_fallback'], true)) {
  $balanceMonthlyField = 'resultado_fallback';
}
$balanceMonthlyFieldLabel = $balanceMonthlyField === 'presupuesto'
  ? 'Presupuesto'
  : ($balanceMonthlyField === 'resultado_fallback' ? 'Resultado (fallback a presupuesto)' : 'Resultado');
$balanceMonthlyOnly = $isBalanceComparative && !empty($report['balance_monthly_only']);
$monthNames = [
  1 => 'Ene',
  2 => 'Feb',
  3 => 'Mar',
  4 => 'Abr',
  5 => 'May',
  6 => 'Jun',
  7 => 'Jul',
  8 => 'Ago',
  9 => 'Sep',
  10 => 'Oct',
  11 => 'Nov',
  12 => 'Dic',
];
$showHorizontal = $isBalanceComparative && in_array($selectedPresentacionBalance, ['horizontal', 'ambas'], true);
$showVertical = $isBalanceComparative && in_array($selectedPresentacionBalance, ['vertical', 'ambas'], true);
$balanceMonthlyMatrix = [];
$lastUploadReport = (array)($lastUploadReport ?? []);
$lastUploadMeta = (array)($lastUploadReport['meta'] ?? []);
$lastUploadAuditPresupuesto = (array)($lastUploadReport['audit_presupuesto'] ?? []);
$lastUploadAuditResultado = (array)($lastUploadReport['audit_resultado'] ?? []);
$lastUploadAccumValidation = (array)($lastUploadReport['accum_validation'] ?? []);
$lastUploadAccumRows = (array)($lastUploadAccumValidation['rows'] ?? []);
$lastUploadVariationAlerts = (array)($lastUploadReport['variation_alerts'] ?? []);
$lastUploadVariationRows = (array)($lastUploadVariationAlerts['rows'] ?? []);
$lastUploadTargetField = (string)($lastUploadReport['target_field'] ?? '');
$lastUploadGeneratedAt = (string)($lastUploadReport['generated_at'] ?? '');
$balanceMonthlyQuadrature = [];
$balanceMonthlySelectedMajorTotals = array_fill(1, 12, 0.0);
if ($balanceMonthlyOnly) {
  try {
  $matrixMap = [];
  for ($m = 1; $m <= 12; $m++) {
    $rowsMonth = (array)($balanceMonthlyAccounts[$m] ?? []);
    foreach ($rowsMonth as $row) {
      $mayor = trim((string)($row['cuenta_mayor'] ?? ''));
      $aux = trim((string)($row['cuenta_aux'] ?? ''));
      $nombre = trim((string)($row['nombre'] ?? ''));
      if ($aux === '') {
        continue;
      }
      $key = $aux;
      if (!isset($matrixMap[$key])) {
        $matrixMap[$key] = [
          'cuenta_mayor' => $mayor,
          'cuenta_aux' => $aux,
          'nombre' => $nombre,
          'meses' => array_fill(1, 12, 0.0),
        ];
      }
      $matrixMap[$key]['meses'][$m] = (float)($row['valor'] ?? (
        $balanceMonthlyField === 'presupuesto'
          ? ($row['presupuesto'] ?? 0.0)
          : (
            $balanceMonthlyField === 'resultado_fallback'
              ? ((abs((float)($row['resultado'] ?? 0.0)) > 0.000001) ? ($row['resultado'] ?? 0.0) : ($row['presupuesto'] ?? 0.0))
              : ($row['resultado'] ?? 0.0)
          )
      ));
    }
  }
  $balanceMonthlyMatrix = array_values($matrixMap);
  usort($balanceMonthlyMatrix, static function (array $a, array $b): int {
    $majorCmp = strcmp((string)($a['cuenta_mayor'] ?? ''), (string)($b['cuenta_mayor'] ?? ''));
    if ($majorCmp !== 0) {
      return $majorCmp;
    }
    return strcmp((string)($a['cuenta_aux'] ?? ''), (string)($b['cuenta_aux'] ?? ''));
  });

  $totalsByMajor = [
    '1' => array_fill(1, 12, 0.0),
    '2' => array_fill(1, 12, 0.0),
    '3' => array_fill(1, 12, 0.0),
  ];
  if ($balanceMonthlyMajor !== '') {
    foreach ($balanceMonthlyMatrix as $row) {
      $aux = trim((string)($row['cuenta_aux'] ?? ''));
      $meses = (array)($row['meses'] ?? []);
      if ($aux === '' || !str_starts_with($aux, $balanceMonthlyMajor)) {
        continue;
      }
      for ($m = 1; $m <= 12; $m++) {
        $balanceMonthlySelectedMajorTotals[$m] += (float)($meses[$m] ?? 0.0);
      }
    }
  }

  foreach ($balanceMonthlyMatrix as $row) {
    $aux = trim((string)($row['cuenta_aux'] ?? ''));
    $meses = (array)($row['meses'] ?? []);
    $majorByPrefix = $aux !== '' ? substr($aux, 0, 1) : '';
    if (!isset($totalsByMajor[$majorByPrefix])) {
      continue;
    }
    for ($m = 1; $m <= 12; $m++) {
      $totalsByMajor[$majorByPrefix][$m] += (float)($meses[$m] ?? 0.0);
    }
  }

  $tolerance = 1.00;
  for ($m = 1; $m <= 12; $m++) {
    $activo = (float)($totalsByMajor['1'][$m] ?? 0.0);
    $pasivo = (float)($totalsByMajor['2'][$m] ?? 0.0);
    $patrimonio = (float)($totalsByMajor['3'][$m] ?? 0.0);
    $pasivoPatrimonio = $pasivo + $patrimonio;
    $diferencia = $activo - $pasivoPatrimonio;
    $estado = abs($diferencia) <= $tolerance ? 'ok' : 'diff';
    $balanceMonthlyQuadrature[$m] = [
      'activo' => $activo,
      'pasivo' => $pasivo,
      'patrimonio' => $patrimonio,
      'pasivo_patrimonio' => $pasivoPatrimonio,
      'diferencia' => $diferencia,
      'estado' => $estado,
    ];
  }

  } catch (\Throwable $e) {
    $applyBalanceAudit = false;
  }
}
$majorChartLabels = [];
$majorChartYear = [];
$majorChartCompare = [];
$variationTopLabels = [];
$variationTopValues = [];
$compareChartHeight = 320;
$variationChartHeight = 320;
if ($isBalanceComparative) {
  $majorRowsForCompare = $majorRows;
  usort($majorRowsForCompare, static function (array $a, array $b): int {
    $av = abs((float)($a['total_year'] ?? 0.0)) + abs((float)($a['total_compare_year'] ?? 0.0));
    $bv = abs((float)($b['total_year'] ?? 0.0)) + abs((float)($b['total_compare_year'] ?? 0.0));
    if ($av !== $bv) {
      return $bv <=> $av;
    }
    return strcmp((string)($a['cuenta_mayor'] ?? ''), (string)($b['cuenta_mayor'] ?? ''));
  });
  $majorRowsForCompare = array_slice($majorRowsForCompare, 0, 14);
  $majorRowsForVariation = $majorRows;
  usort($majorRowsForVariation, static function (array $a, array $b): int {
    $av = abs((float)($a['variacion_absoluta'] ?? 0.0));
    $bv = abs((float)($b['variacion_absoluta'] ?? 0.0));
    if ($av !== $bv) {
      return $bv <=> $av;
    }
    return strcmp((string)($a['cuenta_mayor'] ?? ''), (string)($b['cuenta_mayor'] ?? ''));
  });
  $majorRowsForVariation = array_slice($majorRowsForVariation, 0, 10);
  foreach ($majorRowsForCompare as $row) {
    $code = (string)($row['cuenta_mayor'] ?? '');
    $name = trim((string)($row['nombre'] ?? ''));
    $majorChartLabels[] = $name !== '' ? ($code . ' - ' . $name) : $code;
    $majorChartYear[] = (float)($row['total_year'] ?? 0.0);
    $majorChartCompare[] = (float)($row['total_compare_year'] ?? 0.0);
  }
  foreach ($majorRowsForVariation as $row) {
    $code = (string)($row['cuenta_mayor'] ?? '');
    $name = trim((string)($row['nombre'] ?? ''));
    $variationTopLabels[] = $name !== '' ? ($code . ' - ' . $name) : $code;
    $variationTopValues[] = (float)($row['variacion_absoluta'] ?? 0.0);
  }
  $compareChartHeight = max(280, min(620, count($majorChartLabels) * 30));
  $variationChartHeight = max(280, min(620, count($variationTopLabels) * 30));
}
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static function (string $path) use ($basePath): string {
  return ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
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
    .balance-monthly-grid {
      font-size: 8px;
      white-space: nowrap;
    }
    .balance-monthly-grid th,
    .balance-monthly-grid td {
      padding: 0.12rem 0.2rem;
      line-height: 1.1;
    }
    .q-chip {
      display: inline-block;
      border-radius: 999px;
      padding: 0.15rem 0.5rem;
      font-size: 0.75rem;
      font-weight: 600;
    }
  </style>
</head>

<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h4 m-0"><?php echo $h($title); ?></h1>
      <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h(\App\Navigation\DashboardNavigationContext::href($url('finanzas/dashboard'), $_GET, isset($selectedYear) ? (int)$selectedYear : null, isset($selectedMonth) ? (int)$selectedMonth : null, isset($selectedAreaId) ? (int)$selectedAreaId : null)); ?>">Volver al dashboard</a>
    </div>
    <?php if (isset($errorMessage) && trim((string)$errorMessage) !== ''): ?>
      <div class="alert alert-danger" role="alert"><?php echo $h((string)$errorMessage); ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <form method="get" class="row g-3">
          <div class="col-md-4">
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
          <div class="col-md-3">
            <label class="form-label">Anio</label>
            <select class="form-select" id="ac-anio" name="anio">
              <?php foreach ($availableYears as $year): ?>
                <option value="<?php echo (int)$year; ?>" <?php echo (int)$year === $selectedYear ? 'selected' : ''; ?>><?php echo (int)$year; ?></option>
              <?php endforeach; ?>
              <?php if ($availableYears === []): ?>
                <option value="<?php echo $selectedYear; ?>"><?php echo $selectedYear; ?></option>
              <?php endif; ?>
            </select>
          </div>
          <?php if ($isBalanceComparative && !$balanceMonthlyOnly): ?>
            <div class="col-md-3">
              <label class="form-label">Anio comparar</label>
              <input class="form-control" id="ac-anio-comparar" type="number" name="anio_comparar" min="1900" max="3000" value="<?php echo (int)$selectedCompareYear; ?>" readonly>
            </div>
          <?php endif; ?>
          <?php if ($isBalanceComparative): ?>
            <div class="col-md-3">
              <label class="form-label">Cuenta mayor</label>
              <select class="form-select" name="cuenta_mayor">
                <option value="">Todas</option>
                <?php foreach ($availableCuentaMayores as $majorRow): ?>
                  <?php $majorCode = (string)($majorRow['cuenta_mayor'] ?? ''); ?>
                  <?php if ($majorCode === ''): ?>
                    <?php continue; ?>
                  <?php endif; ?>
                  <option value="<?php echo $h($majorCode); ?>" <?php echo $majorCode === $selectedCuentaMayor ? 'selected' : ''; ?>><?php echo $h($majorCode); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php if ($balanceMonthlyOnly): ?>
              <input type="hidden" name="target_field" value="<?php echo $h($balanceMonthlyField); ?>">
            <?php endif; ?>
            <?php if (!$balanceMonthlyOnly): ?>
              <div class="col-md-3">
                <label class="form-label">Presentacion</label>
                <select class="form-select" name="presentacion_balance">
                  <option value="horizontal" <?php echo $selectedPresentacionBalance === 'horizontal' ? 'selected' : ''; ?>>Horizontal</option>
                  <option value="vertical" <?php echo $selectedPresentacionBalance === 'vertical' ? 'selected' : ''; ?>>Vertical</option>
                  <option value="ambas" <?php echo $selectedPresentacionBalance === 'ambas' ? 'selected' : ''; ?>>Ambas</option>
                </select>
              </div>
            <?php endif; ?>
          <?php endif; ?>
          <?php if ($isBalanceComparative): ?>
            <input type="hidden" name="tipo" value="<?php echo $balanceMonthlyOnly ? 'balance_mensual' : 'balance'; ?>">
          <?php else: ?>
            <div class="col-md-3">
              <label class="form-label">Tipo</label>
              <select class="form-select" name="tipo">
                <option value="ingresos" <?php echo $tipo === 'ingresos' ? 'selected' : ''; ?>>Ingresos</option>
                <option value="gastos" <?php echo $tipo === 'gastos' ? 'selected' : ''; ?>>Gastos</option>
                <option value="balance" <?php echo $tipo === 'balance' ? 'selected' : ''; ?>>Balance</option>
                <option value="balance_mensual" <?php echo $tipo === 'balance_mensual' ? 'selected' : ''; ?>>Balance mensual</option>
              </select>
            </div>
          <?php endif; ?>
          <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Consultar</button>
          </div>
        </form>
      </div>
    </div>

    <?php if (!($isBalanceComparative && $balanceMonthlyOnly)): ?>
      <div class="row g-3 mb-3">
        <div class="col-md-3">
          <div class="card shadow-sm">
            <div class="card-body">
              <div class="text-muted small"><?php echo $isBalanceComparative ? ('Total ' . (int)$selectedYear) : 'Presupuesto'; ?></div>
              <div class="h5 mb-0"><?php echo number_format((float)($isBalanceComparative ? ($summary['total_year'] ?? 0) : ($summary['presupuesto'] ?? 0)), 2, ',', '.'); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm">
            <div class="card-body">
              <div class="text-muted small"><?php echo $isBalanceComparative ? ('Total ' . (int)$selectedCompareYear) : 'Resultado'; ?></div>
              <div class="h5 mb-0"><?php echo number_format((float)($isBalanceComparative ? ($summary['total_compare_year'] ?? 0) : ($summary['resultado'] ?? 0)), 2, ',', '.'); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm">
            <div class="card-body">
              <div class="text-muted small"><?php echo $isBalanceComparative ? 'Variacion absoluta' : 'Desviacion'; ?></div>
              <div class="h5 mb-0"><?php echo number_format((float)($isBalanceComparative ? ($summary['variacion_absoluta'] ?? 0) : ($summary['desviacion'] ?? 0)), 2, ',', '.'); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm">
            <div class="card-body">
              <div class="text-muted small"><?php echo $isBalanceComparative ? 'Variacion relativa' : ('Cumplimiento acumulado mes ' . (int)($summary['mes_corte'] ?? 12)); ?></div>
              <div class="h5 mb-0">
                <?php if ($isBalanceComparative): ?>
                  <?php echo isset($summary['variacion_relativa_pct']) && $summary['variacion_relativa_pct'] !== null ? number_format((float)$summary['variacion_relativa_pct'], 2, ',', '.') . '%' : 'N/A'; ?>
                <?php else: ?>
                  <?php echo isset($summary['cumplimiento_pct']) && $summary['cumplimiento_pct'] !== null ? number_format((float)$summary['cumplimiento_pct'], 2, ',', '.') . '%' : 'N/A'; ?>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($isBalanceComparative): ?>
      <?php if ($balanceMonthlyOnly && $lastUploadReport !== []): ?>
        <div class="card shadow-sm mb-3">
          <div class="card-body">
            <h2 class="h6 mb-1">Validaciones de la ultima carga</h2>
            <div class="small text-muted mb-3">
              Campo: <strong><?php echo $h($lastUploadTargetField !== '' ? $lastUploadTargetField : 'n/d'); ?></strong> |
              Generado: <strong><?php echo $h($lastUploadGeneratedAt !== '' ? $lastUploadGeneratedAt : 'n/d'); ?></strong> |
              Filas parseadas: <strong><?php echo (int)($lastUploadMeta['rows_parsed'] ?? 0); ?></strong>
            </div>

            <h3 class="h6">Auditoria por cuenta mayor (<?php echo $h($balanceMonthlyFieldLabel); ?>)</h3>
            <div class="table-responsive mb-3">
              <table class="table table-sm table-striped">
                <thead>
                  <tr>
                    <th>Anio</th>
                    <th>Cuenta mayor</th>
                    <th>Mes corte</th>
                    <th>Excel</th>
                    <th>BD antes</th>
                    <th>Dif antes</th>
                    <th>BD despues</th>
                    <th>Dif despues</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $lastUploadAuditRows = $balanceMonthlyField === 'presupuesto' ? $lastUploadAuditPresupuesto : $lastUploadAuditResultado; ?>
                  <?php foreach ($lastUploadAuditRows as $row): ?>
                    <tr>
                      <td><?php echo (int)($row['anio'] ?? 0); ?></td>
                      <td><?php echo $h((string)($row['cuenta_mayor'] ?? '')); ?></td>
                      <td><?php echo (int)($row['mes_corte'] ?? 0) > 0 ? (int)$row['mes_corte'] : '-'; ?></td>
                      <td><?php echo number_format((float)($row['excel'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo number_format((float)($row['db_before'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo number_format((float)($row['diff_before'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo number_format((float)($row['db_after'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo number_format((float)($row['diff_after'] ?? 0), 2, ',', '.'); ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($lastUploadAuditRows === []): ?>
                    <tr><td colspan="8" class="text-muted">Sin datos.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <h3 class="h6">Conciliacion de acumulados</h3>
            <div class="table-responsive mb-3">
              <table class="table table-sm">
                <thead>
                  <tr>
                    <th>Anio</th>
                    <th>Mes</th>
                    <th>Cuenta aux</th>
                    <th>Acum archivo</th>
                    <th>Acum BD</th>
                    <th>Diferencia</th>
                    <th>Estado</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($lastUploadAccumRows as $row): ?>
                    <?php $status = (string)($row['status'] ?? 'diff'); ?>
                    <tr class="<?php echo $status === 'ok' || $status === 'accepted' ? 'table-success' : ($status === 'warning' ? 'table-warning' : 'table-danger'); ?>">
                      <td><?php echo (int)($row['anio'] ?? 0); ?></td>
                      <td><?php echo (int)($row['mes'] ?? 0); ?></td>
                      <td><?php echo $h((string)($row['cuenta_aux'] ?? '')); ?></td>
                      <td><?php echo number_format((float)($row['acumulado_archivo'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo number_format((float)($row['acumulado_calculado'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo number_format((float)($row['diferencia'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo $h($status); ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($lastUploadAccumRows === []): ?>
                    <tr><td colspan="7" class="text-muted">Sin datos.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <h3 class="h6">Alertas de variacion mensual (amarillo)</h3>
            <div class="table-responsive">
              <table class="table table-sm">
                <thead>
                  <tr>
                    <th>Anio</th>
                    <th>Mes</th>
                    <th>Cuenta aux</th>
                    <th>Mes anterior</th>
                    <th>Mes actual</th>
                    <th>Diferencia</th>
                    <th>Variacion %</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($lastUploadVariationRows as $row): ?>
                    <tr class="table-warning">
                      <td><?php echo (int)($row['anio'] ?? 0); ?></td>
                      <td><?php echo (int)($row['mes'] ?? 0); ?></td>
                      <td><?php echo $h((string)($row['cuenta_aux'] ?? '')); ?></td>
                      <td><?php echo number_format((float)($row['valor_anterior'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo number_format((float)($row['valor_actual'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo number_format((float)($row['diferencia'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo isset($row['variacion_pct']) && $row['variacion_pct'] !== null ? number_format((float)$row['variacion_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($lastUploadVariationRows === []): ?>
                    <tr><td colspan="7" class="text-muted">Sin alertas.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>
      <?php if (!$balanceMonthlyOnly): ?>
      <?php if ($showHorizontal): ?>
        <div class="card shadow-sm mb-3">
          <div class="card-body">
            <h2 class="h6">Analisis horizontal (variacion entre anios)</h2>
            <div class="table-responsive">
              <table class="table table-sm table-striped">
                <thead>
                  <tr>
                    <th>Grupo</th>
                    <th>Nombre</th>
                    <th><?php echo (int)$selectedYear; ?></th>
                    <th><?php echo (int)$selectedCompareYear; ?></th>
                    <th>Var. abs.</th>
                    <th>Var. %</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($horizontalRows as $row): ?>
                    <tr>
                      <td><?php echo $h((string)($row['grupo'] ?? '')); ?></td>
                      <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                      <td><?php echo number_format((float)($row['total_year'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo number_format((float)($row['total_compare_year'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo number_format((float)($row['variacion_absoluta'] ?? 0), 2, ',', '.'); ?></td>
                      <td><?php echo isset($row['variacion_relativa_pct']) && $row['variacion_relativa_pct'] !== null ? number_format((float)$row['variacion_relativa_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($horizontalRows === []): ?>
                    <tr>
                      <td colspan="6" class="text-muted">No hay datos para analisis horizontal con el filtro actual.</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($showVertical): ?>
        <div class="card shadow-sm mb-3">
          <div class="card-body">
            <h2 class="h6">Analisis vertical (estructura del balance)</h2>
            <div class="table-responsive">
              <table class="table table-sm table-striped">
                <thead>
                  <tr>
                    <th>Grupo</th>
                    <th>Nombre</th>
                    <th>% <?php echo (int)$selectedYear; ?></th>
                    <th>% <?php echo (int)$selectedCompareYear; ?></th>
                    <th>Delta p.p.</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($verticalRows as $row): ?>
                    <tr>
                      <td><?php echo $h((string)($row['grupo'] ?? '')); ?></td>
                      <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                      <td><?php echo isset($row['participacion_year_pct']) && $row['participacion_year_pct'] !== null ? number_format((float)$row['participacion_year_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                      <td><?php echo isset($row['participacion_compare_year_pct']) && $row['participacion_compare_year_pct'] !== null ? number_format((float)$row['participacion_compare_year_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                      <td><?php echo isset($row['delta_participacion_pp']) && $row['delta_participacion_pp'] !== null ? number_format((float)$row['delta_participacion_pp'], 2, ',', '.') : 'N/A'; ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($verticalRows === []): ?>
                    <tr>
                      <td colspan="5" class="text-muted">No hay datos para analisis vertical con el filtro actual.</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <div class="row g-3 mb-3">
        <div class="col-lg-8">
          <div class="card shadow-sm">
            <div class="card-body">
              <h2 class="h6">Comparativo por cuenta mayor</h2>
              <div style="position: relative; height: <?php echo (int)$compareChartHeight; ?>px;">
                <canvas id="balanceMajorCompareChart"></canvas>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="card shadow-sm">
            <div class="card-body">
              <h2 class="h6">Top variacion absoluta</h2>
              <div style="position: relative; height: <?php echo (int)$variationChartHeight; ?>px;">
                <canvas id="balanceVariationChart"></canvas>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($balanceMonthlyOnly): ?>
        <?php
        $diagRows123 = (int)($balanceMonthlyDiagnostic['rows_123'] ?? 0);
        $diagRows45 = (int)($balanceMonthlyDiagnostic['rows_45'] ?? 0);
        $diagHas123 = !empty($balanceMonthlyDiagnostic['has_data_123']);
        $diagHas45 = !empty($balanceMonthlyDiagnostic['has_data_45']);
        ?>
        <?php if (!$diagHas123 && $diagHas45): ?>
          <div class="alert alert-warning py-2 small mb-3">
            No hay registros activos de balance mensual en clases 1/2/3 para este anio.
            Se detectaron registros en clases 4/5 (rows: <?php echo $diagRows45; ?>), por eso el cuadre de balance sale en cero.
          </div>
        <?php endif; ?>
        <div class="card shadow-sm mb-3">
          <div class="card-body">
            <h2 class="h6 mb-2">
              <?php if ($balanceMonthlyMajor !== ''): ?>
                Total mensual por cuenta mayor (<?php echo $h($balanceMonthlyMajor); ?>)
              <?php else: ?>
                Cuadre contable por mes (Activo = Pasivo + Patrimonio)
              <?php endif; ?>
            </h2>
            <div class="table-responsive mb-3">
              <table class="table table-sm table-bordered">
                <thead>
                  <?php if ($balanceMonthlyMajor !== ''): ?>
                    <tr>
                      <th>Mes</th>
                      <th>Total <?php echo $h($balanceMonthlyMajor); ?></th>
                    </tr>
                  <?php else: ?>
                    <tr>
                      <th>Mes</th>
                      <th>Activo</th>
                      <th>Pasivo</th>
                      <th>Patrimonio</th>
                      <th>Pasivo + Patrimonio</th>
                      <th>Diferencia</th>
                      <th>Estado</th>
                    </tr>
                  <?php endif; ?>
                </thead>
                <tbody>
                  <?php if ($balanceMonthlyMajor !== ''): ?>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                      <tr>
                        <td><?php echo $h((string)($monthNames[$m] ?? (string)$m)); ?></td>
                        <td><?php echo ($balanceMonthlyAvailable[$m]??true)===false?'Sin datos':number_format((float)($balanceMonthlySelectedMajorTotals[$m] ?? 0.0), 2, ',', '.'); ?></td>
                      </tr>
                    <?php endfor; ?>
                  <?php else: ?>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                      <?php if (($balanceMonthlyAvailable[$m]??true)===false): ?><tr class="table-warning"><td><?php echo $h((string)$monthNames[$m]); ?></td><td colspan="6">Sin datos de balance confirmados; cuadre no evaluable.</td></tr><?php continue; endif; ?>
                      <?php $q = (array)($balanceMonthlyQuadrature[$m] ?? []); ?>
                      <?php $estado = (string)($q['estado'] ?? 'ok'); ?>
                      <tr class="<?php echo $estado === 'ok' ? 'table-success' : 'table-danger'; ?>">
                        <td><?php echo $h((string)($monthNames[$m] ?? (string)$m)); ?></td>
                        <td><?php echo number_format((float)($q['activo'] ?? 0.0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($q['pasivo'] ?? 0.0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($q['patrimonio'] ?? 0.0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($q['pasivo_patrimonio'] ?? 0.0), 2, ',', '.'); ?></td>
                        <td><?php echo number_format((float)($q['diferencia'] ?? 0.0), 2, ',', '.'); ?></td>
                        <td>
                          <span class="q-chip <?php echo $estado === 'ok' ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis'; ?>">
                            <?php echo $estado === 'ok' ? 'Cuadrado' : 'Revisar'; ?>
                          </span>
                        </td>
                      </tr>
                    <?php endfor; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

          </div>
        </div>

        <div class="card shadow-sm mb-3">
          <div class="card-body">
            <h2 class="h6 mb-1">Validacion mensual de balance (<?php echo (int)$selectedYear; ?>)</h2>
            <p class="text-muted small mb-3">
              Matriz mensual de auditoria, sin comparativo anual.
              Fuente detectada: <strong><?php echo $h($balanceMonthlyFieldLabel); ?></strong>.
              <?php if ($balanceMonthlyMajor !== ''): ?>
                Filtro: cuenta mayor <?php echo $h($balanceMonthlyMajor); ?>.
              <?php else: ?>
                Filtro: todas las cuentas de balance (1, 2 y 3).
              <?php endif; ?>
            </p>
            <div class="table-responsive">
              <table class="table table-bordered table-sm balance-monthly-grid">
                <thead>
                  <tr>
                    <th>Mayor</th>
                    <th>Auxiliar</th>
                    <th>Nombre</th>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                      <th><?php echo $h((string)($monthNames[$m] ?? (string)$m)); ?></th>
                    <?php endfor; ?>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($balanceMonthlyMatrix as $row): ?>
                    <?php $meses = (array)($row['meses'] ?? []); ?>
                    <tr>
                      <td><?php echo $h((string)($row['cuenta_mayor'] ?? '')); ?></td>
                      <td><?php echo $h((string)($row['cuenta_aux'] ?? '')); ?></td>
                      <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                      <?php for ($m = 1; $m <= 12; $m++): ?>
                        <td><?php echo ($balanceMonthlyAvailable[$m]??true)===false?'Sin datos':number_format((float)($meses[$m] ?? 0.0), 2, ',', '.'); ?></td>
                      <?php endfor; ?>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($balanceMonthlyMatrix === []): ?>
                    <tr>
                      <td colspan="15" class="text-muted">No hay cuentas con datos mensuales para el filtro seleccionado.</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <?php if (!$isBalanceComparative): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6">Resumen mensual</h2>
          <div class="table-responsive">
            <table class="table table-sm table-striped">
              <thead>
                <tr>
                  <th>Mes</th>
                  <th>Presupuesto</th>
                  <th>Resultado</th>
                  <th>Desviacion</th>
                  <th>Presupuesto acumulado</th>
                  <th>Resultado acumulado</th>
                  <th>Cumplimiento acumulado</th>
                </tr>
              </thead>
              <tbody>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                  <?php $row = (array)($monthly[$m] ?? ['presupuesto' => 0, 'resultado' => 0]); ?>
                  <?php $pres = (float)($row['presupuesto'] ?? 0); ?>
                  <?php $res = (float)($row['resultado'] ?? 0); ?>
                  <?php $presAcum = (float)($row['presupuesto_acumulado'] ?? 0); ?>
                  <?php $resAcum = (float)($row['resultado_acumulado'] ?? 0); ?>
                  <?php $cumplAcum = $row['cumplimiento_acumulado_pct'] ?? null; ?>
                  <tr>
                    <td><?php echo $m; ?></td>
                    <td><?php echo number_format($pres, 2, ',', '.'); ?></td>
                    <td><?php echo number_format($res, 2, ',', '.'); ?></td>
                    <td><?php echo number_format($res - $pres, 2, ',', '.'); ?></td>
                    <td><?php echo number_format($presAcum, 2, ',', '.'); ?></td>
                    <td><?php echo number_format($resAcum, 2, ',', '.'); ?></td>
                    <td><?php echo $cumplAcum !== null ? number_format((float)$cumplAcum, 2, ',', '.') . '%' : 'N/A'; ?></td>
                  </tr>
                <?php endfor; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!($isBalanceComparative && $balanceMonthlyOnly)): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6">Resumen por cuenta mayor</h2>
          <div class="table-responsive">
            <table class="table table-sm table-striped">
              <thead>
                <tr>
                  <th>Mayor</th>
                  <th>Nombre</th>
                  <th><?php echo $isBalanceComparative ? (int)$selectedYear : 'Presupuesto'; ?></th>
                  <th><?php echo $isBalanceComparative ? (int)$selectedCompareYear : 'Resultado'; ?></th>
                  <th><?php echo $isBalanceComparative ? 'Var. abs.' : 'Desviacion'; ?></th>
                  <?php if ($isBalanceComparative): ?>
                    <th>Var. %</th>
                  <?php endif; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($majorRows as $row): ?>
                  <tr>
                    <td><?php echo $h((string)($row['cuenta_mayor'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                    <td><?php echo number_format((float)($isBalanceComparative ? ($row['total_year'] ?? 0) : ($row['presupuesto'] ?? 0)), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($isBalanceComparative ? ($row['total_compare_year'] ?? 0) : ($row['resultado'] ?? 0)), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($isBalanceComparative ? ($row['variacion_absoluta'] ?? 0) : ($row['desviacion'] ?? 0)), 2, ',', '.'); ?></td>
                    <?php if ($isBalanceComparative): ?>
                      <td><?php echo isset($row['variacion_relativa_pct']) && $row['variacion_relativa_pct'] !== null ? number_format((float)$row['variacion_relativa_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                    <?php endif; ?>
                  </tr>
                <?php endforeach; ?>
                <?php if ($majorRows === []): ?>
                  <tr>
                    <td colspan="<?php echo $isBalanceComparative ? '6' : '5'; ?>" class="text-muted">No hay datos para el filtro seleccionado.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card shadow-sm">
        <div class="card-body">
          <h2 class="h6">Cuentas auxiliares</h2>
          <div class="table-responsive">
            <table class="table table-sm table-striped">
              <thead>
                <tr>
                  <th>Mayor</th>
                  <th>Auxiliar</th>
                  <th>Nombre</th>
                  <th><?php echo $isBalanceComparative ? (int)$selectedYear : 'Presupuesto'; ?></th>
                  <th><?php echo $isBalanceComparative ? (int)$selectedCompareYear : 'Resultado'; ?></th>
                  <th><?php echo $isBalanceComparative ? 'Var. abs.' : 'Desviacion'; ?></th>
                  <?php if ($isBalanceComparative): ?>
                    <th>Var. %</th>
                  <?php endif; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($accountRows as $row): ?>
                  <tr>
                    <td><?php echo $h((string)($row['cuenta_mayor'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['cuenta_aux'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                    <td><?php echo number_format((float)($isBalanceComparative ? ($row['total_year'] ?? 0) : ($row['presupuesto'] ?? 0)), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($isBalanceComparative ? ($row['total_compare_year'] ?? 0) : ($row['resultado'] ?? 0)), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($isBalanceComparative ? ($row['variacion_absoluta'] ?? 0) : ($row['desviacion'] ?? 0)), 2, ',', '.'); ?></td>
                    <?php if ($isBalanceComparative): ?>
                      <td><?php echo isset($row['variacion_relativa_pct']) && $row['variacion_relativa_pct'] !== null ? number_format((float)$row['variacion_relativa_pct'], 2, ',', '.') . '%' : 'N/A'; ?></td>
                    <?php endif; ?>
                  </tr>
                <?php endforeach; ?>
                <?php if ($accountRows === []): ?>
                  <tr>
                    <td colspan="<?php echo $isBalanceComparative ? '7' : '6'; ?>" class="text-muted">No hay registros disponibles.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </main>
  <script>
    (function () {
      const yearInput = document.getElementById('ac-anio');
      const compareInput = document.getElementById('ac-anio-comparar');
      if (yearInput && compareInput) {
        yearInput.addEventListener('change', function () {
          const selectedYear = parseInt(yearInput.value || '0', 10);
          if (!Number.isFinite(selectedYear) || selectedYear <= 0) {
            return;
          }
          compareInput.value = String(Math.max(1900, selectedYear - 1));
        });
      }
    })();
  </script>
  <?php if ($isBalanceComparative && !$balanceMonthlyOnly): ?>
    <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('chart-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script>
      const majorLabels = <?php echo json_encode($majorChartLabels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const majorYearValues = <?php echo json_encode($majorChartYear, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const majorCompareValues = <?php echo json_encode($majorChartCompare, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const variationLabels = <?php echo json_encode($variationTopLabels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const variationValues = <?php echo json_encode($variationTopValues, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

      const compareChartElement = document.getElementById('balanceMajorCompareChart');
      if (compareChartElement && majorLabels.length > 0) {
        new Chart(compareChartElement, {
          type: 'bar',
          data: {
            labels: majorLabels,
            datasets: [{
                label: '<?php echo (int)$selectedYear; ?>',
                data: majorYearValues,
                backgroundColor: '#0d6efd'
              },
              {
                label: '<?php echo (int)$selectedCompareYear; ?>',
                data: majorCompareValues,
                backgroundColor: '#6c757d'
              }
            ]
          },
          options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: {
              x: {
                ticks: {
                  callback: (value) => Number(value).toLocaleString('es-CO')
                }
              },
              y: {
                ticks: {
                  callback: (value) => {
                    const label = majorLabels[value] || '';
                    return label.length > 30 ? label.slice(0, 30) + '…' : label;
                  }
                }
              }
            },
            plugins: {
              tooltip: {
                callbacks: {
                  title: (items) => {
                    if (!items || items.length === 0) {
                      return '';
                    }
                    return majorLabels[items[0].dataIndex] || '';
                  },
                  label: (item) => `${item.dataset.label}: ${Number(item.raw).toLocaleString('es-CO')}`
                }
              }
            }
          }
        });
      }

      const variationChartElement = document.getElementById('balanceVariationChart');
      if (variationChartElement && variationLabels.length > 0) {
        new Chart(variationChartElement, {
          type: 'bar',
          data: {
            labels: variationLabels,
            datasets: [{
              label: 'Var. abs.',
              data: variationValues,
              backgroundColor: '#198754'
            }]
          },
          options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: {
              x: {
                ticks: {
                  callback: (value) => Number(value).toLocaleString('es-CO')
                }
              },
              y: {
                ticks: {
                  callback: (value) => {
                    const label = variationLabels[value] || '';
                    return label.length > 28 ? label.slice(0, 28) + '…' : label;
                  }
                }
              }
            },
            plugins: {
              tooltip: {
                callbacks: {
                  title: (items) => {
                    if (!items || items.length === 0) {
                      return '';
                    }
                    return variationLabels[items[0].dataIndex] || '';
                  },
                  label: (item) => `${item.dataset.label}: ${Number(item.raw).toLocaleString('es-CO')}`
                }
              }
            }
          }
        });
      }
    </script>
  <?php endif; ?>
</body>

</html>
