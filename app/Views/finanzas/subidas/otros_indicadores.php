<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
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
      <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/indicadores')); ?>">Indicadores</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h(\App\Navigation\DashboardNavigationContext::href($url('finanzas/dashboard'), $_GET, isset($selectedYear) ? (int)$selectedYear : null, isset($selectedMonth) ? (int)$selectedMonth : null, isset($selectedAreaId) ? (int)$selectedAreaId : null)); ?>">Dashboard</a>
      </div>
    </div>

    <?php foreach ((array)$messages as $message): ?>
      <div class="alert alert-success"><?php echo $h((string)$message); ?></div>
    <?php endforeach; ?>
    <?php foreach ((array)$errors as $error): ?>
      <div class="alert alert-danger"><?php echo $h((string)$error); ?></div>
    <?php endforeach; ?>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <form method="post" enctype="multipart/form-data" class="row g-3">
          <input type="hidden" name="action" value="upload">
          <div class="col-md-8">
            <label class="form-label">Archivo de balance para indicadores (CSV, XLSX o XLS)</label>
            <input class="form-control" type="file" name="csv_file" accept=".csv,.xlsx,.xls,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" required>
            <div class="form-text">Formatos soportados: anio;cuenta_codigo;valor o matriz con columnas Cuenta, Aux1..Aux5, Nombre y anios (2025, 2024...). Encabezados como "Diciembre de 2025" tambien se reconocen.</div>
          </div>
          <div class="col-md-8">
            <div class="form-check mt-1">
              <input class="form-check-input" type="checkbox" value="1" id="replace_years" name="replace_years" <?php echo !empty($replaceYearsMode) ? 'checked' : ''; ?>>
              <label class="form-check-label" for="replace_years">Reemplazar totalmente los anios detectados del archivo antes de importar</label>
              <div class="form-text">Si esta activo, borra primero los datos existentes de esos anios y luego carga el archivo.</div>
            </div>
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Subir</button>
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <a class="btn btn-outline-secondary w-100" href="<?php echo $h($url('finanzas/subidas/otros-indicadores')); ?>?download_template=balance">Plantilla balance</a>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6">Importante</h2>
        <p class="text-muted small mb-0">
          Este modulo es solo para <strong>balance comparativo</strong>. Si vas a subir archivo de
          <strong>otros indicadores mensual (recaudos/facturacion/cartera)</strong>, usa:
          <a href="<?php echo $h($url('finanzas/subidas/otros-indicadores-mensual')); ?>?area_id=<?php echo (int)($_GET['area_id'] ?? 1); ?>">Subir otros indicadores mensual</a>.
        </p>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6">Borrar balance por anio</h2>
        <form method="post" class="row g-3">
          <input type="hidden" name="action" value="delete_years">
          <div class="col-12">
            <div class="d-flex flex-wrap gap-3">
              <?php foreach ($availableYears as $year): ?>
                <?php $yearValue = (int)$year; ?>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="years_to_delete[]" value="<?php echo $yearValue; ?>" id="delete_year_<?php echo $yearValue; ?>">
                  <label class="form-check-label" for="delete_year_<?php echo $yearValue; ?>">
                    <?php echo $yearValue; ?>
                  </label>
                </div>
              <?php endforeach; ?>
              <?php if ($availableYears === []): ?>
                <span class="text-muted">No hay anios para borrar.</span>
              <?php endif; ?>
            </div>
          </div>
          <div class="col-md-4">
            <button class="btn btn-outline-danger w-100" <?php echo $availableYears === [] ? 'disabled' : ''; ?>>Borrar anios seleccionados</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h6">Anios con datos cargados en balance</h2>
        <div class="d-flex flex-wrap gap-2">
          <?php foreach ($availableYears as $year): ?>
            <a class="btn btn-outline-primary btn-sm" href="<?php echo $h($url('finanzas/indicadores')); ?>?anio=<?php echo (int)$year; ?>"><?php echo (int)$year; ?></a>
          <?php endforeach; ?>
          <?php if ($availableYears === []): ?>
            <span class="text-muted">No hay anios cargados todavia.</span>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>
</body>

</html>
