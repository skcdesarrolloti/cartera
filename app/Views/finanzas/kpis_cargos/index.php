<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$summary = (array)($report['summary'] ?? []);
$topAccounts = (array)($report['top_accounts'] ?? []);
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
          <div class="col-md-6">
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
          <div class="col-md-4">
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
            <div class="text-muted small">Ingresos resultado</div>
            <div class="h5 mb-0"><?php echo number_format((float)($summary['ingresos_resultado'] ?? 0), 2, ',', '.'); ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Gastos resultado</div>
            <div class="h5 mb-0"><?php echo number_format((float)($summary['gastos_resultado'] ?? 0), 2, ',', '.'); ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Margen resultado</div>
            <div class="h5 mb-0"><?php echo number_format((float)($summary['margen_resultado'] ?? 0), 2, ',', '.'); ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Cumplimiento margen</div>
            <div class="h5 mb-0"><?php echo isset($summary['cumplimiento_margen_pct']) && $summary['cumplimiento_margen_pct'] !== null ? number_format((float)$summary['cumplimiento_margen_pct'], 2, ',', '.') . '%' : 'N/A'; ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h6">Top cuentas por impacto anual</h2>
        <div class="table-responsive">
          <table class="table table-sm table-striped">
            <thead>
              <tr>
                <th>Mayor</th>
                <th>Auxiliar</th>
                <th>Nombre</th>
                <th>Presupuesto</th>
                <th>Resultado</th>
                <th>Desviacion</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($topAccounts as $row): ?>
                <tr>
                  <td><?php echo $h((string)($row['cuenta_mayor'] ?? '')); ?></td>
                  <td><?php echo $h((string)($row['cuenta_aux'] ?? '')); ?></td>
                  <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                  <td><?php echo number_format((float)($row['presupuesto'] ?? 0), 2, ',', '.'); ?></td>
                  <td><?php echo number_format((float)($row['resultado'] ?? 0), 2, ',', '.'); ?></td>
                  <td><?php echo number_format((float)($row['desviacion'] ?? 0), 2, ',', '.'); ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if ($topAccounts === []): ?>
                <tr>
                  <td colspan="6" class="text-muted">No hay datos para los filtros seleccionados.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</body>

</html>