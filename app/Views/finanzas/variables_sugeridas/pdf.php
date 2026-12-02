<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$summary = (array)($report['summary'] ?? []);
$rows = (array)($report['rows'] ?? []);
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
$autoPrintView = ((int)($_GET['auto_print'] ?? 0)) === 1;
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h($title); ?></title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
  <?php if ($isPrintView): ?>
    <style>
      .screen-only {
        display: none !important;
      }

      @media print {
        .screen-only {
          display: none !important;
        }

        body {
          background: #fff !important;
        }
      }
    </style>
  <?php endif; ?>
</head>

<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 screen-only">
      <h1 class="h4 m-0"><?php echo $h($title); ?></h1>
      <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h(\App\Navigation\DashboardNavigationContext::href($url('finanzas/dashboard'), $_GET, isset($selectedYear) ? (int)$selectedYear : null, isset($selectedMonth) ? (int)$selectedMonth : null, isset($selectedAreaId) ? (int)$selectedAreaId : null)); ?>">Dashboard</a>
        <a class="btn btn-outline-primary btn-sm" href="<?php echo $h($url('finanzas/variables/sugeridas-pdf')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&format=csv">Descargar CSV</a>
        <a class="btn btn-primary btn-sm" href="<?php echo $h($url('finanzas/variables/sugeridas-pdf')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&print=1" target="_blank">Vista para PDF</a>
        <a class="btn btn-success btn-sm" href="<?php echo $h($url('finanzas/variables/sugeridas-pdf')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&print=1&auto_print=1" target="_blank">Descargar/Imprimir PDF</a>
      </div>
    </div>

    <div class="card shadow-sm mb-3 screen-only">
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
            <select class="form-select" name="anio">
              <?php foreach ($availableYears as $year): ?>
                <option value="<?php echo (int)$year; ?>" <?php echo (int)$year === $selectedYear ? 'selected' : ''; ?>><?php echo (int)$year; ?></option>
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

    <?php if ($errorMessage !== ''): ?>
      <div class="alert alert-danger"><?php echo $h($errorMessage); ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-3">
      <div class="col-md-3">
        <div class="card shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Total cuentas</div>
            <div class="h5 mb-0"><?php echo (int)($summary['total_cuentas'] ?? 0); ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Alto impacto</div>
            <div class="h5 mb-0"><?php echo (int)($summary['alto_impacto'] ?? 0); ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Impacto medio</div>
            <div class="h5 mb-0"><?php echo (int)($summary['impacto_medio'] ?? 0); ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card shadow-sm">
          <div class="card-body">
            <div class="text-muted small">Sin alerta</div>
            <div class="h5 mb-0"><?php echo (int)($summary['sin_alerta'] ?? 0); ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h6">Variables sugeridas por desviacion</h2>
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
                <th>Impacto %</th>
                <th>Accion sugerida</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $row): ?>
                <tr>
                  <td><?php echo $h((string)($row['cuenta_mayor'] ?? '')); ?></td>
                  <td><?php echo $h((string)($row['cuenta_aux'] ?? '')); ?></td>
                  <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                  <td><?php echo number_format((float)($row['presupuesto'] ?? 0), 2, ',', '.'); ?></td>
                  <td><?php echo number_format((float)($row['resultado'] ?? 0), 2, ',', '.'); ?></td>
                  <td><?php echo number_format((float)($row['desviacion'] ?? 0), 2, ',', '.'); ?></td>
                  <td><?php echo number_format((float)($row['impacto_pct'] ?? 0), 2, ',', '.') . '%'; ?></td>
                  <td><?php echo $h((string)($row['accion_sugerida'] ?? '')); ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if ($rows === []): ?>
                <tr>
                  <td colspan="8" class="text-muted">No hay datos suficientes para generar sugerencias.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
  <?php if ($isPrintView): ?>
    <script>
      (function () {
        const autoPrint = <?php echo $autoPrintView ? 'true' : 'false'; ?>;
        if (autoPrint) {
          window.addEventListener('load', function () {
            window.print();
          });
        }
      })();
    </script>
  <?php endif; ?>
</body>

</html>
