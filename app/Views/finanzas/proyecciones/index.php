<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$messages = isset($messages) && is_array($messages) ? $messages : [];
$errors = isset($errors) && is_array($errors) ? $errors : [];
$incomeSimple = (array)($report['income_simple'] ?? []);
$incomeYearSummary = (array)($report['income_year_summary'] ?? []);
$methodKeys = (array)($incomeSimple['method_keys'] ?? []);
$methodLabels = (array)($incomeSimple['method_labels'] ?? []);
$decisionOptions = (array)($incomeSimple['decision_method_options'] ?? []);
$rows = (array)($incomeSimple['rows'] ?? []);
$summary = (array)($incomeSimple['summary'] ?? []);
$validationYear = (int)($incomeSimple['validation_year'] ?? $selectedYear);
$projectionYear = (int)($incomeSimple['projection_year'] ?? (isset($selectedProjectionYear) ? (int)$selectedProjectionYear : ($selectedYear + 1)));
$selectedQuarter = (int)($incomeSimple['selected_quarter'] ?? ($selectedQuarter ?? 4));
$quarterLabels = [1 => 'Trimestre 1', 2 => 'Trimestre 2', 3 => 'Trimestre 3', 4 => 'Trimestre 4'];
$quarterCutoffMonth = (int)($incomeSimple['cutoff_month'] ?? ($selectedQuarter * 3));
$historicalYears = (array)($incomeSimple['historical_years'] ?? []);
$selectedDecisionMethod = (string)($incomeSimple['decision_selected_method'] ?? 'best_global');
$globalRecommendedMethod = (string)($incomeSimple['global_recommended_method'] ?? '');
$globalAppliedMethod = (string)($incomeSimple['global_applied_method'] ?? '');
$growthPct = (float)($incomeSimple['growth_pct'] ?? 0.0);
$selectedAccount = (string)($incomeSimple['selected_account'] ?? '');
$globalDecision = (array)($report['global_decision'] ?? []);
$decisionNotes = isset($selectedDecisionNotes) ? (string)$selectedDecisionNotes : (string)($globalDecision['notas'] ?? '');
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
$methodLabel = static function (string $key) use ($methodLabels, $decisionOptions): string {
  return (string)($methodLabels[$key] ?? $decisionOptions[$key] ?? $key);
};
$monthNames = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];

if ($selectedAccount === '' && $rows !== []) {
  $selectedAccount = (string)($rows[0]['cuenta_aux'] ?? '');
}
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Proyecciones financieras</title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
</head>

<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h4 m-0">Proyecciones financieras</h1>
      <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h(\App\Navigation\DashboardNavigationContext::href($url('finanzas/dashboard'), $_GET, isset($selectedYear) ? (int)$selectedYear : null, isset($selectedMonth) ? (int)$selectedMonth : null, isset($selectedAreaId) ? (int)$selectedAreaId : null)); ?>">Volver al dashboard</a>
    </div>

    <?php if ($messages !== []): ?>
      <div class="alert alert-success">
        <?php foreach ($messages as $message): ?>
          <div><?php echo $h((string)$message); ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if ($errors !== []): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
          <div><?php echo $h((string)$error); ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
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
          <div class="col-md-2">
            <label class="form-label">Anio validacion</label>
            <select class="form-select" name="anio">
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
            <label class="form-label">Trimestre</label>
            <select class="form-select" name="trimestre">
              <?php for ($q = 1; $q <= 4; $q++): ?>
                <option value="<?php echo $q; ?>" <?php echo $q === (int)$selectedQuarter ? 'selected' : ''; ?>>
                  <?php echo $h((string)($quarterLabels[$q] ?? ('Trimestre ' . $q))); ?>
                </option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Anio proyeccion</label>
            <input class="form-control" type="number" min="2000" max="2100" name="projection_year" value="<?php echo (int)$projectionYear; ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">Prefijo cuenta</label>
            <input class="form-control" type="text" maxlength="4" name="prefix" value="<?php echo $h((string)$selectedPrefix); ?>" placeholder="41 o 42">
          </div>
          <div class="col-md-2 d-grid">
            <input type="hidden" name="forecast_method" value="<?php echo $h($selectedDecisionMethod); ?>">
            <input type="hidden" name="ajuste_pct" value="<?php echo $h(number_format($growthPct, 2, '.', '')); ?>">
            <input type="hidden" name="cuenta_aux_detalle" value="<?php echo $h($selectedAccount); ?>">
            <button class="btn btn-primary">Cargar</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h2 class="h6 m-0">Decision global para proyectar <?php echo (int)$projectionYear; ?></h2>
          <div class="small">
            Recomendado cientificamente:
            <span class="badge text-bg-success"><?php echo $h($methodLabel($globalRecommendedMethod)); ?></span>
          </div>
        </div>
        <form method="post" class="row g-2 align-items-end">
          <input type="hidden" name="action" value="guardar_decision_global">
          <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
          <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
          <input type="hidden" name="trimestre" value="<?php echo (int)$selectedQuarter; ?>">
          <input type="hidden" name="projection_year" value="<?php echo (int)$projectionYear; ?>">
          <input type="hidden" name="prefix" value="<?php echo $h((string)$selectedPrefix); ?>">
          <input type="hidden" name="cuenta_aux_detalle" value="<?php echo $h($selectedAccount); ?>">
          <div class="col-md-4">
            <label class="form-label">Metodo unico a aplicar</label>
            <select class="form-select" name="forecast_method">
              <?php foreach ($decisionOptions as $key => $label): ?>
                <option value="<?php echo $h((string)$key); ?>" <?php echo (string)$key === $selectedDecisionMethod ? 'selected' : ''; ?>>
                  <?php echo $h((string)$label); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Crecimiento analista %</label>
            <input class="form-control" type="number" step="0.01" min="-90" max="300" name="ajuste_pct" value="<?php echo $h(number_format($growthPct, 2, '.', '')); ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Notas</label>
            <input class="form-control" type="text" maxlength="500" name="decision_notas" value="<?php echo $h($decisionNotes); ?>" placeholder="Justificacion de la decision global">
          </div>
          <div class="col-md-2 d-grid">
            <button class="btn btn-success">Guardar decision</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6">Historico de ingresos por corte trimestral (cuentas filtradas)</h2>
        <div class="small text-muted mb-2">
          Corte aplicado: <?php echo $h((string)($quarterLabels[(int)$selectedQuarter] ?? 'Trimestre')); ?> (meses 1 a <?php echo (int)$quarterCutoffMonth; ?>) del anio de validacion <?php echo (int)$validationYear; ?>.
        </div>
        <div class="table-responsive">
          <table class="table table-sm table-striped">
            <thead>
              <tr>
                <th>Anio</th>
                <th>Presupuesto</th>
                <th>Resultado</th>
                <th>Desviacion</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($incomeYearSummary as $row): ?>
                <tr>
                  <td><?php echo (int)($row['anio'] ?? 0); ?></td>
                  <td><?php echo number_format((float)($row['presupuesto'] ?? 0), 2, ',', '.'); ?></td>
                  <td><?php echo number_format((float)($row['resultado'] ?? 0), 2, ',', '.'); ?></td>
                  <td><?php echo number_format((float)($row['desviacion'] ?? 0), 2, ',', '.'); ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if ($incomeYearSummary === []): ?>
                <tr>
                  <td colspan="4" class="text-muted">No hay historico anual para estos filtros.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6">Cuadro de metodos de pronostico por cuenta (validacion <?php echo (int)$validationYear; ?> - <?php echo $h((string)($quarterLabels[(int)$selectedQuarter] ?? 'Trimestre')); ?>)</h2>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle">
            <thead>
              <tr>
                <th>Cuenta</th>
                <th>Nombre</th>
                <th>Real <?php echo (int)$validationYear; ?> (acum)</th>
                <?php foreach ($methodKeys as $methodKey): ?>
                  <th><?php echo $h($methodLabel((string)$methodKey)); ?></th>
                  <th>Error %</th>
                <?php endforeach; ?>
                <th>Mejor metodo</th>
                <th>Proy <?php echo (int)$projectionYear; ?> (acum decision)</th>
                <th>Proy <?php echo (int)$projectionYear; ?> (acum + crecimiento)</th>
                <th>Acordeon</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $row): ?>
                <?php
                $bestMethod = (string)($row['best_method'] ?? '');
                $methodData = (array)($row['methods'] ?? []);
                $cuentaAux = (string)($row['cuenta_aux'] ?? '');
                ?>
                <tr>
                  <td><?php echo $h((string)($row['cuenta_mayor'] ?? '') . '-' . $cuentaAux); ?></td>
                  <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                  <td><?php echo number_format((float)($row['actual_validation_total'] ?? 0), 2, ',', '.'); ?></td>
                  <?php foreach ($methodKeys as $methodKey): ?>
                    <?php
                    $current = (array)($methodData[$methodKey] ?? []);
                    $isBest = (string)$methodKey === $bestMethod;
                    ?>
                    <td class="<?php echo $isBest ? 'table-success' : ''; ?>">
                      <?php echo number_format((float)($current['validation_total'] ?? 0), 2, ',', '.'); ?>
                    </td>
                    <td class="<?php echo $isBest ? 'table-success' : ''; ?>">
                      <?php if (isset($current['validation_error_pct_total']) && $current['validation_error_pct_total'] !== null): ?>
                        <?php echo number_format((float)$current['validation_error_pct_total'], 2, ',', '.'); ?>%
                      <?php else: ?>
                        N/A
                      <?php endif; ?>
                    </td>
                  <?php endforeach; ?>
                  <td><span class="badge text-bg-success"><?php echo $h($methodLabel($bestMethod)); ?></span></td>
                  <td><?php echo number_format((float)($row['global_projection_base_total'] ?? 0), 2, ',', '.'); ?></td>
                  <td><?php echo number_format((float)($row['global_projection_adjusted_total'] ?? 0), 2, ',', '.'); ?></td>
                  <td>
                    <form method="get" class="d-inline">
                      <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                      <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                      <input type="hidden" name="trimestre" value="<?php echo (int)$selectedQuarter; ?>">
                      <input type="hidden" name="projection_year" value="<?php echo (int)$projectionYear; ?>">
                      <input type="hidden" name="prefix" value="<?php echo $h((string)$selectedPrefix); ?>">
                      <input type="hidden" name="forecast_method" value="<?php echo $h($selectedDecisionMethod); ?>">
                      <input type="hidden" name="ajuste_pct" value="<?php echo $h(number_format($growthPct, 2, '.', '')); ?>">
                      <input type="hidden" name="cuenta_aux_detalle" value="<?php echo $h($cuentaAux); ?>">
                      <button class="btn btn-outline-primary btn-sm">Abrir</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if ($rows === []): ?>
                <tr>
                  <td colspan="<?php echo 9 + (count($methodKeys) * 2); ?>" class="text-muted">No hay cuentas para calcular metodos con estos filtros.</td>
                </tr>
              <?php endif; ?>
            </tbody>
            <tfoot>
              <tr>
                <th colspan="2">Total</th>
                <th><?php echo number_format((float)($summary['actual_validation_total'] ?? 0), 2, ',', '.'); ?></th>
                <?php foreach ($methodKeys as $methodKey): ?>
                  <th><?php echo number_format((float)($summary['validation_total_' . $methodKey] ?? 0), 2, ',', '.'); ?></th>
                  <th></th>
                <?php endforeach; ?>
                <th><?php echo $h($methodLabel($globalAppliedMethod)); ?></th>
                <th><?php echo number_format((float)($summary['projection_global_base_total'] ?? 0), 2, ',', '.'); ?></th>
                <th><?php echo number_format((float)($summary['projection_global_adjusted_total'] ?? 0), 2, ',', '.'); ?></th>
                <th></th>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6">Acordeon por cuenta: historico mensual + metodos</h2>
        <div class="accordion" id="acordeonCuentas">
          <?php foreach ($rows as $index => $row): ?>
            <?php
            $cuentaAux = (string)($row['cuenta_aux'] ?? '');
            $cuentaCode = (string)($row['cuenta_mayor'] ?? '') . '-' . $cuentaAux;
            $itemId = 'acc_' . preg_replace('/\D+/', '', $cuentaAux) . '_' . $index;
            $isOpen = $selectedAccount !== '' ? $selectedAccount === $cuentaAux : $index === 0;
            $historyByYear = (array)($row['history_monthly_by_year'] ?? []);
            $historyYearsForRow = array_map('intval', array_keys($historyByYear));
            sort($historyYearsForRow, SORT_NUMERIC);
            $methodData = (array)($row['methods'] ?? []);
            ?>
            <div class="accordion-item">
              <h2 class="accordion-header" id="h_<?php echo $h($itemId); ?>">
                <button class="accordion-button <?php echo $isOpen ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#c_<?php echo $h($itemId); ?>" aria-expanded="<?php echo $isOpen ? 'true' : 'false'; ?>" aria-controls="c_<?php echo $h($itemId); ?>">
                  <?php echo $h($cuentaCode . ' ' . (string)($row['nombre'] ?? '')); ?>
                  <span class="badge text-bg-success ms-2"><?php echo $h($methodLabel((string)($row['best_method'] ?? ''))); ?></span>
                </button>
              </h2>
              <div id="c_<?php echo $h($itemId); ?>" class="accordion-collapse collapse <?php echo $isOpen ? 'show' : ''; ?>" aria-labelledby="h_<?php echo $h($itemId); ?>" data-bs-parent="#acordeonCuentas">
                <div class="accordion-body">
                  <div class="table-responsive mb-3">
                    <table class="table table-sm table-striped">
                      <thead>
                        <tr>
                          <th>Mes</th>
                          <?php foreach ($historyYearsForRow as $year): ?>
                            <th><?php echo (int)$year; ?></th>
                          <?php endforeach; ?>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($monthNames as $month => $name): ?>
                          <tr>
                            <td><?php echo $h($name); ?></td>
                            <?php foreach ($historyYearsForRow as $year): ?>
                              <td><?php echo number_format((float)($historyByYear[$year][$month] ?? 0.0), 2, ',', '.'); ?></td>
                            <?php endforeach; ?>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                      <tfoot>
                        <tr>
                          <th>Total</th>
                          <?php foreach ($historyYearsForRow as $year): ?>
                            <th><?php echo number_format((float)($row['history_totals_by_year'][$year] ?? 0.0), 2, ',', '.'); ?></th>
                          <?php endforeach; ?>
                        </tr>
                      </tfoot>
                    </table>
                  </div>

                  <div class="table-responsive">
                    <table class="table table-sm table-striped">
                      <thead>
                        <tr>
                          <th>Mes</th>
                          <?php foreach ($methodKeys as $methodKey): ?>
                            <th class="<?php echo (string)$methodKey === (string)($row['best_method'] ?? '') ? 'table-success' : ''; ?>">
                              <?php echo $h($methodLabel((string)$methodKey)); ?>
                            </th>
                          <?php endforeach; ?>
                          <th>Metodo decision</th>
                          <th>Metodo decision + crecimiento</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($monthNames as $month => $name): ?>
                          <tr>
                            <td><?php echo $h($name); ?></td>
                            <?php foreach ($methodKeys as $methodKey): ?>
                              <td class="<?php echo (string)$methodKey === (string)($row['best_method'] ?? '') ? 'table-success' : ''; ?>">
                                <?php echo number_format((float)($methodData[$methodKey]['projection_monthly'][$month] ?? 0.0), 2, ',', '.'); ?>
                              </td>
                            <?php endforeach; ?>
                            <td><?php echo number_format((float)($row['global_projection_base_monthly'][$month] ?? 0.0), 2, ',', '.'); ?></td>
                            <td><?php echo number_format((float)($row['global_projection_adjusted_monthly'][$month] ?? 0.0), 2, ',', '.'); ?></td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                      <tfoot>
                        <tr>
                          <th>Total</th>
                          <?php foreach ($methodKeys as $methodKey): ?>
                            <th class="<?php echo (string)$methodKey === (string)($row['best_method'] ?? '') ? 'table-success' : ''; ?>">
                              <?php echo number_format((float)($methodData[$methodKey]['projection_total'] ?? 0.0), 2, ',', '.'); ?>
                            </th>
                          <?php endforeach; ?>
                          <th><?php echo number_format((float)($row['global_projection_base_total'] ?? 0.0), 2, ',', '.'); ?></th>
                          <th><?php echo number_format((float)($row['global_projection_adjusted_total'] ?? 0.0), 2, ',', '.'); ?></th>
                        </tr>
                      </tfoot>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
          <?php if ($rows === []): ?>
            <div class="text-muted">No hay cuentas para mostrar en el acordeon con estos filtros.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>

  <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
</body>

</html>
