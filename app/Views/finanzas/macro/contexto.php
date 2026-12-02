<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$summary = (array)($report['summary'] ?? []);
$topRows = (array)($report['top_rows'] ?? []);
$tableRows = isset($tableRows) && is_array($tableRows) ? $tableRows : (array)($report['rows'] ?? []);
$tablePage = isset($tablePage) ? (int)$tablePage : 1;
$tableLimit = isset($tableLimit) ? (int)$tableLimit : 100;
$tableTotal = isset($tableTotal) ? (int)$tableTotal : count((array)($report['rows'] ?? []));
$tablePages = isset($tablePages) ? (int)$tablePages : 1;
$pageBaseQuery = 'area_id=' . (int)$selectedAreaId . '&anio=' . (int)$selectedYear . '&mode=' . urlencode((string)$selectedMode) . '&limit=' . $tableLimit;
$categories = (array)($summary['categorias'] ?? []);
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
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/macro/auditoria-fuentes')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mode=<?php echo $h($selectedMode); ?>">Auditoria de fuentes</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/macro/descargar-csv')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mode=<?php echo $h($selectedMode); ?>">Descargar CSV</a>
      </div>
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
          <div class="col-md-2">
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
          <div class="col-md-2">
            <label class="form-label">Modo</label>
            <select class="form-select" name="mode">
              <option value="resultado" <?php echo $selectedMode === 'resultado' ? 'selected' : ''; ?>>Resultado</option>
              <option value="presupuesto" <?php echo $selectedMode === 'presupuesto' ? 'selected' : ''; ?>>Presupuesto</option>
            </select>
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Consultar</button>
          </div>
          <div class="col-md-1">
            <label class="form-label">Limite</label>
            <input class="form-control" type="number" name="limit" min="25" max="500" step="25" value="<?php echo $tableLimit; ?>">
          </div>
        </form>
      </div>
    </div>

    <?php if ($errorMessage !== ''): ?>
      <div class="alert alert-danger"><?php echo $h($errorMessage); ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-3">
      <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Indicadores activos</div><div class="h5 mb-0"><?php echo (int)($summary['total_indicadores'] ?? 0); ?></div></div></div></div>
      <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Con valor anual</div><div class="h5 mb-0"><?php echo (int)($summary['con_valor'] ?? 0); ?></div></div></div></div>
      <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Sin valor anual</div><div class="h5 mb-0"><?php echo (int)($summary['sin_valor'] ?? 0); ?></div></div></div></div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6">Distribucion por categoria</h2>
        <div class="table-responsive">
          <table class="table table-sm table-striped">
            <thead><tr><th>Categoria</th><th>Indicadores</th></tr></thead>
            <tbody>
              <?php foreach ($categories as $category => $count): ?>
                <tr><td><?php echo $h((string)$category); ?></td><td><?php echo (int)$count; ?></td></tr>
              <?php endforeach; ?>
              <?php if ($categories === []): ?>
                <tr><td colspan="2" class="text-muted">No hay categorias disponibles.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6">Top indicadores por magnitud anual</h2>
        <div class="table-responsive">
          <table class="table table-sm table-striped">
            <thead><tr><th>Codigo</th><th>Nombre</th><th>Categoria</th><th>Valor anual</th><th>Error</th></tr></thead>
            <tbody>
              <?php foreach ($topRows as $row): ?>
                <tr>
                  <td><?php echo $h((string)($row['codigo'] ?? '')); ?></td>
                  <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                  <td><?php echo $h((string)($row['categoria'] ?? '')); ?></td>
                  <td><?php echo $row['valor_anual'] !== null ? number_format((float)$row['valor_anual'], 2, ',', '.') : 'N/A'; ?></td>
                  <td><?php echo $h((string)($row['error'] ?? '')); ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if ($topRows === []): ?>
                <tr><td colspan="5" class="text-muted">No hay indicadores disponibles para el filtro seleccionado.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h6">Listado completo</h2>
        <div class="d-flex justify-content-between align-items-center mb-2">
          <div class="small text-muted">Registros: <?php echo $tableTotal; ?> | Pagina <?php echo $tablePage; ?> de <?php echo $tablePages; ?></div>
          <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary btn-sm <?php echo $tablePage <= 1 ? 'disabled' : ''; ?>" href="<?php echo $h($url('finanzas/macro/contexto')); ?>?<?php echo $pageBaseQuery; ?>&page=<?php echo max(1, $tablePage - 1); ?>">Anterior</a>
            <a class="btn btn-outline-secondary btn-sm <?php echo $tablePage >= $tablePages ? 'disabled' : ''; ?>" href="<?php echo $h($url('finanzas/macro/contexto')); ?>?<?php echo $pageBaseQuery; ?>&page=<?php echo min($tablePages, $tablePage + 1); ?>">Siguiente</a>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-sm table-striped">
            <thead><tr><th>Codigo</th><th>Nombre</th><th>Categoria</th><th>Valor anual</th></tr></thead>
            <tbody>
              <?php foreach ($tableRows as $row): ?>
                <tr>
                  <td><?php echo $h((string)($row['codigo'] ?? '')); ?></td>
                  <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                  <td><?php echo $h((string)($row['categoria'] ?? '')); ?></td>
                  <td><?php echo $row['valor_anual'] !== null ? number_format((float)$row['valor_anual'], 2, ',', '.') : 'N/A'; ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if ($tableRows === []): ?>
                <tr><td colspan="4" class="text-muted">No hay registros para mostrar.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</body>
</html>
