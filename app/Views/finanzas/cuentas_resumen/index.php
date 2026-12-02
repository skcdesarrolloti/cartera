<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$summary = (array)($report['summary'] ?? []);
$monthly = (array)($report['monthly'] ?? []);
$majorRows = (array)($report['major_rows'] ?? []);
$auxRows = (array)($report['aux_rows'] ?? []);
$isBalanceComparative = (bool)($isBalanceComparative ?? false);
$selectedCompareYear = (int)($selectedCompareYear ?? 0);
$availableCompareYears = (array)($availableCompareYears ?? []);
$tableRows = (array)($tableRows ?? $auxRows);
$tableLimit = (int)($tableLimit ?? 50);
$tablePage = (int)($tablePage ?? 1);
$tableTotal = (int)($tableTotal ?? count($auxRows));
$tablePages = (int)($tablePages ?? max(1, (int)ceil($tableTotal / max(1, $tableLimit))));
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
      <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h(\App\Navigation\DashboardNavigationContext::href($url('finanzas/dashboard'), $_GET, isset($selectedYear) ? (int)$selectedYear : null, isset($selectedMonth) ? (int)$selectedMonth : null, isset($selectedAreaId) ? (int)$selectedAreaId : null)); ?>">Volver al dashboard</a>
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
            <select class="form-select" id="cb-anio" name="anio">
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
          <?php if ($isBalanceComparative): ?>
            <div class="col-md-2">
              <label class="form-label">Anio comparar</label>
              <input class="form-control" id="cb-anio-comparar" type="number" name="anio_comparar" min="1900" max="3000" value="<?php echo (int)$selectedCompareYear; ?>" readonly>
            </div>
          <?php endif; ?>
          <div class="col-md-2">
            <label class="form-label">Filas</label>
            <input class="form-control" type="number" min="10" max="500" name="limit" value="<?php echo $tableLimit; ?>">
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Consultar</button>
          </div>
        </form>
      </div>
    </div>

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
                <?php if (isset($summary['variacion_relativa_pct']) && $summary['variacion_relativa_pct'] !== null): ?>
                  <?php echo number_format((float)$summary['variacion_relativa_pct'], 2, ',', '.'); ?>%
                <?php else: ?>
                  N/A
                <?php endif; ?>
              <?php else: ?>
                <?php if (isset($summary['cumplimiento_pct']) && $summary['cumplimiento_pct'] !== null): ?>
                  <?php echo number_format((float)$summary['cumplimiento_pct'], 2, ',', '.'); ?>%
                <?php else: ?>
                  N/A
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>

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
                <?php $presAcum = 0.0; ?>
                <?php $resAcum = 0.0; ?>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                  <?php $row = (array)($monthly[$m] ?? ['presupuesto' => 0.0, 'resultado' => 0.0]); ?>
                  <?php $pres = (float)($row['presupuesto'] ?? 0.0); ?>
                  <?php $res = (float)($row['resultado'] ?? 0.0); ?>
                  <?php $presAcum += $pres; ?>
                  <?php $resAcum += $res; ?>
                  <?php $cumplimientoAcum = $presAcum != 0.0 ? ($resAcum / $presAcum) * 100.0 : null; ?>
                  <tr>
                    <td><?php echo $m; ?></td>
                    <td><?php echo number_format($pres, 2, ',', '.'); ?></td>
                    <td><?php echo number_format($res, 2, ',', '.'); ?></td>
                    <td><?php echo number_format($res - $pres, 2, ',', '.'); ?></td>
                    <td><?php echo number_format($presAcum, 2, ',', '.'); ?></td>
                    <td><?php echo number_format($resAcum, 2, ',', '.'); ?></td>
                    <td><?php echo $cumplimientoAcum !== null ? number_format($cumplimientoAcum, 2, ',', '.') . '%' : 'N/A'; ?></td>
                  </tr>
                <?php endfor; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif; ?>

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
        <h2 class="h6">Detalle por cuenta auxiliar</h2>
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="small text-muted">Mostrando <?php echo count($tableRows); ?> de <?php echo $tableTotal; ?> registros (pagina <?php echo $tablePage; ?> de <?php echo $tablePages; ?>)</span>
        </div>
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
              <?php foreach ($tableRows as $row): ?>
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
              <?php if ($tableRows === []): ?>
                <tr>
                  <td colspan="<?php echo $isBalanceComparative ? '7' : '6'; ?>" class="text-muted">No hay registros disponibles.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if ($tablePages > 1): ?>
          <nav aria-label="Paginacion detalle auxiliar">
            <ul class="pagination pagination-sm mb-0 justify-content-center">
              <li class="page-item <?php echo $tablePage <= 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&page=<?php echo $tablePage - 1; ?>&limit=<?php echo $tableLimit; ?>">Anterior</a>
              </li>
              <li class="page-item disabled"><span class="page-link"><?php echo $tablePage; ?> / <?php echo $tablePages; ?></span></li>
              <li class="page-item <?php echo $tablePage >= $tablePages ? 'disabled' : ''; ?>">
                <a class="page-link" href="?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&page=<?php echo $tablePage + 1; ?>&limit=<?php echo $tableLimit; ?>">Siguiente</a>
              </li>
            </ul>
          </nav>
        <?php endif; ?>
      </div>
    </div>
  </main>
  <script>
    (function () {
      const yearInput = document.getElementById('cb-anio');
      const compareInput = document.getElementById('cb-anio-comparar');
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
