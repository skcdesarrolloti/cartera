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
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('cuentas_catalogo_admin.php')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>">Administrar catalogo</a>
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
          <div class="col-md-4">
            <label class="form-label">Área de trabajo</label>
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
            <input class="form-control fw-semibold" aria-label="Área de trabajo" value="<?php echo $h((string)($areas[0]['nombre'] ?? 'Gestión Financiera')); ?>" readonly>
            <div class="form-text">Área de trabajo fija para la información financiera. Los registros existentes no se trasladan.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label">CSV de variables por cuenta</label>
            <input class="form-control" type="file" name="csv_file" accept=".csv,text/csv" required>
            <div class="form-text">Formato: cuenta_aux;nombre;cuenta_mayor;orden_vis;activo</div>
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Subir</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h6">Vista actual del area</h2>
        <div class="table-responsive">
          <table class="table table-sm table-striped">
            <thead><tr><th>Mayor</th><th>Auxiliar</th><th>Nombre</th><th>Activo</th></tr></thead>
            <tbody>
              <?php foreach (array_slice((array)$rows, 0, 120) as $row): ?>
                <tr>
                  <td><?php echo $h((string)($row['cuenta_mayor'] ?? '')); ?></td>
                  <td><?php echo $h((string)($row['cuenta_aux'] ?? '')); ?></td>
                  <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                  <td><?php echo (int)($row['activo'] ?? 0) === 1 ? 'Si' : 'No'; ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if ($rows === []): ?>
                <tr><td colspan="4" class="text-muted">No hay registros para el area seleccionada.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</body>
</html>
