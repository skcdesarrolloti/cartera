<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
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
        <a class="btn btn-outline-secondary btn-sm" href="/admin/areas">Areas</a>
        <a class="btn btn-outline-secondary btn-sm" href="/finanzas/config/cuentas-perfil?area_id=<?php echo (int)$selectedAreaId; ?>">Matriz NIIF/Gerencial</a>
        <a class="btn btn-outline-secondary btn-sm" href="/finanzas/config/matriz-maestra?area_id=<?php echo (int)$selectedAreaId; ?>">Matriz Maestra</a>
        <a class="btn btn-outline-secondary btn-sm" href="/finanzas/dashboard">Dashboard</a>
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
          <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Consultar</button>
          </div>
        </form>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-lg-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h2 class="h6">Agregar o actualizar cuenta</h2>
            <form method="post" class="row g-2">
              <input type="hidden" name="action" value="save_single">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <div class="col-md-4">
                <label class="form-label">Cuenta auxiliar</label>
                <input class="form-control" name="cuenta_aux" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Cuenta mayor</label>
                <input class="form-control" name="cuenta_mayor" placeholder="opcional">
              </div>
              <div class="col-md-4">
                <label class="form-label">Tipo de cuenta</label>
                <select class="form-select" name="tipo_cuenta">
                  <option value="ingresos">Ingresos (41/42)</option>
                  <option value="gastos">Gastos (5)</option>
                  <option value="balance">Balance (1/2/3)</option>
                </select>
              </div>
              <div class="col-md-12">
                <label class="form-label">Nombre</label>
                <input class="form-control" name="nombre" required>
              </div>
              <div class="col-md-12 text-muted small">Para balance usa cuenta mayor iniciando en 1, 2 o 3.</div>
              <div class="col-md-4">
                <button class="btn btn-success w-100">Guardar</button>
              </div>
            </form>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h2 class="h6">Importar CSV</h2>
            <form method="post" enctype="multipart/form-data" class="row g-2">
              <input type="hidden" name="action" value="import_csv">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <div class="col-md-12">
                <label class="form-label">Archivo CSV (separador ;)</label>
                <input class="form-control" type="file" name="csv_file" accept=".csv,text/csv" required>
              </div>
              <div class="col-md-12 text-muted small">Columnas: cuenta_aux;nombre;cuenta_mayor;orden_vis;activo</div>
              <div class="col-md-4">
                <button class="btn btn-primary w-100">Importar</button>
              </div>
              <div class="col-md-8 d-flex align-items-end justify-content-end">
                <a class="btn btn-outline-secondary" href="?area_id=<?php echo (int)$selectedAreaId; ?>&download_template=1">Descargar plantilla CSV</a>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h6">Catalogo del area</h2>
        <div class="table-responsive">
          <table class="table table-sm table-striped">
            <thead>
              <tr>
                <th>ID</th>
                <th>Mayor</th>
                <th>Auxiliar</th>
                <th>Nombre</th>
                <th>Orden</th>
                <th>Activo</th>
                <th>Accion</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $row): ?>
                <?php $isActive = (int)($row['activo'] ?? 0) === 1; ?>
                <tr>
                  <td><?php echo (int)($row['id'] ?? 0); ?></td>
                  <td><?php echo $h((string)($row['cuenta_mayor'] ?? '')); ?></td>
                  <td><?php echo $h((string)($row['cuenta_aux'] ?? '')); ?></td>
                  <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                  <td><?php echo (int)($row['orden_vis'] ?? 0); ?></td>
                  <td><?php echo $isActive ? 'Si' : 'No'; ?></td>
                  <td>
                    <form method="post" class="m-0">
                      <input type="hidden" name="action" value="toggle">
                      <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                      <input type="hidden" name="id" value="<?php echo (int)($row['id'] ?? 0); ?>">
                      <input type="hidden" name="active" value="<?php echo $isActive ? '0' : '1'; ?>">
                      <button class="btn btn-outline-secondary btn-sm"><?php echo $isActive ? 'Desactivar' : 'Activar'; ?></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if ($rows === []): ?>
                <tr>
                  <td colspan="7" class="text-muted">No hay cuentas cargadas para esta area.</td>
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
