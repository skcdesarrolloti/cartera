<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$summary = (array)($kpi['summary'] ?? []);
$summaryCompare = (array)(($kpiCompare ?? [])['summary'] ?? []);
$quarterLabels = [1 => 'Trimestre 1', 2 => 'Trimestre 2', 3 => 'Trimestre 3', 4 => 'Trimestre 4'];
$selectedQuarter = isset($selectedQuarter) ? (int)$selectedQuarter : 4;
$selectedCompareYear = isset($selectedCompareYear) ? (int)$selectedCompareYear : max(1900, ((int)($selectedYear ?? (int)date('Y'))) - 1);
$margenResultadoActual = (float)($summary['margen_resultado'] ?? 0.0);
$margenResultadoComparar = (float)($summaryCompare['margen_resultado'] ?? 0.0);
$margenVariacion = $margenResultadoActual - $margenResultadoComparar;
$margenVariacionPct = abs($margenResultadoComparar) > 0.000001 ? (($margenVariacion / abs($margenResultadoComparar)) * 100.0) : null;
$cumplimientoDisponible = (bool)($summary['cumplimiento_disponible'] ?? false);
$ingresosPresupuesto = (float)($summary['ingresos_presupuesto'] ?? 0.0);
$gastosPresupuesto = (float)($summary['gastos_presupuesto'] ?? 0.0);
$ingresosResultado = (float)($summary['ingresos_resultado'] ?? 0.0);
$gastosResultado = (float)($summary['gastos_resultado'] ?? 0.0);
$margenPresupuesto = (float)($summary['margen_presupuesto'] ?? 0.0);
$margenResultado = (float)($summary['margen_resultado'] ?? 0.0);
$brechaMargenVsPresupuesto = $margenResultado - $margenPresupuesto;
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h($title); ?></title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
</head>

<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h4 m-0"><?php echo $h($title); ?></h1>
      <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h(\App\Navigation\DashboardNavigationContext::href($url('finanzas/dashboard'), $_GET, isset($selectedYear) ? (int)$selectedYear : null, isset($selectedMonth) ? (int)$selectedMonth : null, isset($selectedAreaId) ? (int)$selectedAreaId : null)); ?>">Dashboard</a>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <form method="get" class="row g-3">
          <div class="col-md-5">
            <label class="form-label">Area</label>
            <select class="form-select" name="area_id" required>
              <?php foreach ($areas as $area): ?>
                <?php $areaId = (int)$area['id']; ?>
                <option value="<?php echo $areaId; ?>" <?php echo $areaId === $selectedAreaId ? 'selected' : ''; ?>>
                  <?php echo $h((string)$area['nombre']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Anio</label>
            <select class="form-select" id="af-anio" name="anio">
              <?php foreach ($availableYears as $year): ?>
                <option value="<?php echo (int)$year; ?>" <?php echo (int)$year === $selectedYear ? 'selected' : ''; ?>><?php echo (int)$year; ?></option>
              <?php endforeach; ?>
              <?php if ($availableYears === []): ?>
                <option value="<?php echo $selectedYear; ?>"><?php echo $selectedYear; ?></option>
              <?php endif; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Trimestre</label>
            <select class="form-select" name="trimestre">
              <?php for ($q = 1; $q <= 4; $q++): ?>
                <option value="<?php echo $q; ?>" <?php echo $q === $selectedQuarter ? 'selected' : ''; ?>>
                  <?php echo $h((string)($quarterLabels[$q] ?? ('Trimestre ' . $q))); ?>
                </option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Anio comparar</label>
            <input class="form-control" id="af-anio-comparar" type="number" name="anio_comparar" min="1900" max="3000" value="<?php echo (int)$selectedCompareYear; ?>" readonly>
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Consultar</button>
          </div>
        </form>
      </div>
    </div>

    <?php if ($errorMessage !== ''): ?>
      <div class="alert alert-danger"><?php echo $h($errorMessage); ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-3">
      <div class="col-md-4">
        <div class="card shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Margen presupuesto (<?php echo $h((string)($quarterLabels[$selectedQuarter] ?? 'Trimestre')); ?> <?php echo (int)$selectedYear; ?>)</div>
            <div class="h5 mb-0"><?php echo number_format($margenPresupuesto, 2, ',', '.'); ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Margen resultado (<?php echo $h((string)($quarterLabels[$selectedQuarter] ?? 'Trimestre')); ?> <?php echo (int)$selectedYear; ?>)</div>
            <div class="h5 mb-0"><?php echo number_format($margenResultado, 2, ',', '.'); ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Cumplimiento margen</div>
            <div class="h5 mb-0">
              <?php if ($cumplimientoDisponible && isset($summary['cumplimiento_margen_pct']) && $summary['cumplimiento_margen_pct'] !== null): ?>
                <?php echo number_format((float)$summary['cumplimiento_margen_pct'], 2, ',', '.') . '%'; ?>
              <?php else: ?>
                N/A
              <?php endif; ?>
            </div>
            <?php if (!$cumplimientoDisponible): ?>
              <div class="small text-muted mt-1">No aplica cuando el margen presupuesto es <= 0.</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Margen resultado comparar (<?php echo $h((string)($quarterLabels[$selectedQuarter] ?? 'Trimestre')); ?> <?php echo (int)$selectedCompareYear; ?>)</div>
            <div class="h5 mb-0"><?php echo number_format($margenResultadoComparar, 2, ',', '.'); ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Variacion margen resultado (<?php echo (int)$selectedYear; ?> vs <?php echo (int)$selectedCompareYear; ?>)</div>
            <div class="h5 mb-0"><?php echo number_format($margenVariacion, 2, ',', '.'); ?></div>
            <div class="small text-muted mt-1"><?php echo $margenVariacionPct !== null ? number_format((float)$margenVariacionPct, 2, ',', '.') . '%' : 'N/A'; ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-2">Trazabilidad del margen (formula aplicada)</h2>
        <p class="text-muted small mb-2">Margen = Ingresos (41 + 42) - Gastos (5*), acumulado al trimestre seleccionado.</p>
        <div class="row g-3">
          <div class="col-md-6">
            <div class="small text-muted">Ingresos presupuesto (41+42)</div>
            <div class="fw-semibold"><?php echo number_format($ingresosPresupuesto, 2, ',', '.'); ?></div>
          </div>
          <div class="col-md-6">
            <div class="small text-muted">Gastos presupuesto (5*)</div>
            <div class="fw-semibold"><?php echo number_format($gastosPresupuesto, 2, ',', '.'); ?></div>
          </div>
          <div class="col-md-6">
            <div class="small text-muted">Ingresos resultado (41+42)</div>
            <div class="fw-semibold"><?php echo number_format($ingresosResultado, 2, ',', '.'); ?></div>
          </div>
          <div class="col-md-6">
            <div class="small text-muted">Gastos resultado (5*)</div>
            <div class="fw-semibold"><?php echo number_format($gastosResultado, 2, ',', '.'); ?></div>
          </div>
        </div>
        <?php if ($margenPresupuesto < 0.0): ?>
          <div class="alert alert-warning py-2 mt-3 mb-0">
            El margen presupuesto del periodo es negativo porque el presupuesto de gastos (5*) supera el presupuesto de ingresos (41+42).
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-2">Toplist de interpretacion del dato</h2>
        <ol class="small mb-0">
          <li>El margen presupuesto muestra lo planeado: <?php echo number_format($ingresosPresupuesto, 2, ',', '.'); ?> - <?php echo number_format($gastosPresupuesto, 2, ',', '.'); ?> = <?php echo number_format($margenPresupuesto, 2, ',', '.'); ?>.</li>
          <li>El margen resultado muestra lo ejecutado: <?php echo number_format($ingresosResultado, 2, ',', '.'); ?> - <?php echo number_format($gastosResultado, 2, ',', '.'); ?> = <?php echo number_format($margenResultado, 2, ',', '.'); ?>.</li>
          <li>La brecha margen resultado vs presupuesto del periodo es: <?php echo number_format($brechaMargenVsPresupuesto, 2, ',', '.'); ?>.</li>
          <li>Si el margen presupuesto es negativo, el plan financiero del periodo es deficitario (gastos planeados mayores que ingresos planeados).</li>
          <li>Este panel es base gerencial para indicadores; puede diferir del EPYG formal porque ese estado aplica estructura contable de presentacion completa.</li>
        </ol>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-2">Ruta de analisis financiero</h2>
        <p class="text-muted small mb-3">Secuencia sugerida para diagnostico: analisis horizontal, analisis vertical, estructura de capital e indicadores.</p>
        <div class="d-flex flex-wrap gap-2">
          <a class="btn btn-outline-primary btn-sm" href="<?php echo $h($url('finanzas/estados-financieros')); ?>?modulo=balance&area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo max(1900, (int)$selectedYear - 1); ?>&trimestre=<?php echo (int)$selectedQuarter; ?>&nav=analisis">Analisis horizontal (ESF)</a>
          <a class="btn btn-outline-primary btn-sm" href="<?php echo $h($url('finanzas/estados-financieros')); ?>?modulo=resultado&area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo max(1900, (int)$selectedYear - 1); ?>&trimestre=<?php echo (int)$selectedQuarter; ?>&nav=analisis">Analisis vertical (PYG)</a>
          <a class="btn btn-outline-primary btn-sm" href="<?php echo $h($url('finanzas/estados-financieros')); ?>?modulo=patrimonio&area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo max(1900, (int)$selectedYear - 1); ?>&trimestre=<?php echo (int)$selectedQuarter; ?>&nav=analisis">Estructura de capital</a>
          <a class="btn btn-outline-primary btn-sm" href="<?php echo $h($url('finanzas/indicadores')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mode=resultado&view=hoja">Indicadores financieros</a>
        </div>
      </div>
    </div>

    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/analisis/cuentas')); ?>?tipo=ingresos&area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>">Analisis cuentas ingresos</a>
      <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/analisis/cuentas')); ?>?tipo=gastos&area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>">Analisis cuentas gastos</a>
      <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/analisis/cuentas')); ?>?tipo=balance&area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>">Analisis cuentas balance</a>
    </div>
  </main>
  <script>
    (function () {
      const yearInput = document.getElementById('af-anio');
      const compareInput = document.getElementById('af-anio-comparar');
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
</body>

</html>
