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
      <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h(\App\Navigation\DashboardNavigationContext::href($url('finanzas/dashboard'), $_GET, isset($selectedYear) ? (int)$selectedYear : null, isset($selectedMonth) ? (int)$selectedMonth : null, isset($selectedAreaId) ? (int)$selectedAreaId : null)); ?>">Dashboard</a>
    </div>

    <?php if ($errorMessage !== ''): ?>
      <div class="alert alert-danger"><?php echo $h($errorMessage); ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <form method="get" class="row g-3">
          <div class="col-md-6">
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
            <div class="form-text">Area financiera bloqueada para evitar confusiones.</div>
          </div>
          <div class="col-md-2">
            <label class="form-label">Formato</label>
            <select class="form-select" name="formato">
              <option value="todos" <?php echo ($selectedFormat ?? 'todos') === 'todos' ? 'selected' : ''; ?>>Todos</option>
              <option value="xlsx" <?php echo ($selectedFormat ?? 'todos') === 'xlsx' ? 'selected' : ''; ?>>XLSX</option>
              <option value="csv" <?php echo ($selectedFormat ?? 'todos') === 'csv' ? 'selected' : ''; ?>>CSV</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Scope</label>
            <select class="form-select" name="scope">
              <option value="todos" <?php echo ($selectedScope ?? 'todos') === 'todos' ? 'selected' : ''; ?>>Todos</option>
              <option value="area" <?php echo ($selectedScope ?? 'todos') === 'area' ? 'selected' : ''; ?>>Area</option>
              <option value="global" <?php echo ($selectedScope ?? 'todos') === 'global' ? 'selected' : ''; ?>>Global</option>
            </select>
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Aplicar filtros</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <div class="row g-3 text-center">
          <div class="col-md-3">
            <div class="border rounded p-2">
              <div class="small text-muted">Area seleccionada</div>
              <div class="fw-semibold"><?php echo (int)$selectedAreaId; ?></div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="border rounded p-2">
              <div class="small text-muted">Modulos de carga</div>
              <div class="fw-semibold"><?php echo count((array)$uploadModules); ?></div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="border rounded p-2">
              <div class="small text-muted">XLSX / CSV</div>
              <div class="fw-semibold"><?php echo (int)(($moduleStats['xlsx'] ?? 0)); ?> / <?php echo (int)(($moduleStats['csv'] ?? 0)); ?></div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="border rounded p-2">
              <div class="small text-muted">Estado</div>
              <div class="fw-semibold text-success">Operativo</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-3">
      <?php foreach ((array)$uploadModules as $module): ?>
        <div class="col-lg-4">
          <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <h2 class="h6 mb-0"><?php echo $h((string)($module['title'] ?? 'Modulo')); ?></h2>
                <span class="badge text-bg-light"><?php echo $h((string)($module['status'] ?? 'Activo')); ?></span>
              </div>
              <p class="text-muted small mb-3"><?php echo $h((string)($module['description'] ?? '')); ?></p>
              <div class="d-flex gap-2 mb-3 flex-wrap">
                <span class="badge text-bg-secondary">Formato: <?php echo $h((string)($module['format_label'] ?? 'N/A')); ?></span>
                <span class="badge text-bg-secondary">Scope: <?php echo $h((string)($module['scope_label'] ?? 'N/A')); ?></span>
              </div>
              <a class="btn btn-outline-primary btn-sm mt-auto" href="<?php echo $h((string)($module['href'] ?? '#')); ?>">Abrir modulo</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if ($uploadModules === []): ?>
        <div class="col-12">
          <div class="alert alert-warning mb-0">No hay modulos para el filtro seleccionado.</div>
        </div>
      <?php endif; ?>
    </div>

    <div class="card shadow-sm mt-3">
      <div class="card-body">
        <h2 class="h6">Anios detectados para el area</h2>
        <div class="d-flex flex-wrap gap-2">
          <?php foreach ($availableYears as $year): ?>
            <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/proyecciones')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$year; ?>"><?php echo (int)$year; ?></a>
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
