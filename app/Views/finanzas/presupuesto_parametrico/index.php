<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$componentes = (array)($detalle['componentes'] ?? []);
$variablesByComponent = (array)($detalle['variables_by_component'] ?? []);
$subtotalByComponent = (array)($detalle['subtotal_by_component'] ?? []);
$totalPresupuesto = (float)($detalle['total_presupuesto'] ?? 0);
$comparativoRows = (array)(($comparativo['rows'] ?? []));
$comparativoSummary = (array)(($comparativo['summary'] ?? []));
$catalogoCuentas = (array)($catalogoCuentas ?? []);
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Presupuesto parametrico</title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
</head>

<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <h1 class="h4 m-0">Presupuesto parametrico de gastos</h1>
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
                <?php $id = (int)($area['id'] ?? 0); ?>
                <option value="<?php echo $id; ?>" <?php echo $id === $selectedAreaId ? 'selected' : ''; ?>>
                  <?php echo $h((string)($area['nombre'] ?? '')); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-5">
            <label class="form-label">Presupuesto</label>
            <select class="form-select" name="presupuesto_id">
              <option value="0">Selecciona</option>
              <?php foreach ($presupuestos as $presupuesto): ?>
                <?php $pid = (int)($presupuesto['id'] ?? 0); ?>
                <option value="<?php echo $pid; ?>" <?php echo $pid === $selectedPresupuestoId ? 'selected' : ''; ?>>
                  <?php echo $h((string)($presupuesto['nombre'] ?? '')); ?> - <?php echo (int)($presupuesto['periodo_anio'] ?? 0); ?> v<?php echo (int)($presupuesto['version'] ?? 1); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <button class="btn btn-primary w-100">Cargar</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <div class="small text-muted">Plantillas para preparar carga manual o masiva</div>
        <div class="d-flex flex-wrap gap-2">
          <a class="btn btn-outline-secondary btn-sm" href="?area_id=<?php echo (int)$selectedAreaId; ?>&presupuesto_id=<?php echo (int)$selectedPresupuestoId; ?>&download_template=componentes_csv">Plantilla componentes CSV</a>
          <a class="btn btn-outline-secondary btn-sm" href="?area_id=<?php echo (int)$selectedAreaId; ?>&presupuesto_id=<?php echo (int)$selectedPresupuestoId; ?>&download_template=variables_csv">Plantilla variables CSV</a>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6">Crear presupuesto</h2>
        <form method="post" class="row g-2">
          <input type="hidden" name="action" value="crear_presupuesto">
          <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
          <div class="col-md-4">
            <label class="form-label">Nombre</label>
            <input type="text" name="nombre" class="form-control" maxlength="180" required>
          </div>
          <div class="col-md-2">
            <label class="form-label">Anio</label>
            <input type="number" name="periodo_anio" class="form-control" min="2000" max="2100" value="<?php echo (int)date('Y'); ?>" required>
          </div>
          <div class="col-md-2">
            <label class="form-label">Version</label>
            <input type="number" name="version" class="form-control" min="1" value="1" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Observaciones</label>
            <input type="text" name="observaciones" class="form-control" maxlength="500">
          </div>
          <div class="col-12">
            <button class="btn btn-success">Crear presupuesto</button>
          </div>
        </form>
      </div>
    </div>

    <?php if ($selectedPresupuesto !== null): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-semibold"><?php echo $h((string)($selectedPresupuesto['nombre'] ?? '')); ?></div>
            <div class="text-muted small">Anio <?php echo (int)($selectedPresupuesto['periodo_anio'] ?? 0); ?> - Version <?php echo (int)($selectedPresupuesto['version'] ?? 1); ?></div>
          </div>
          <div class="text-end">
            <div class="text-muted small">Total presupuesto</div>
            <div class="h5 mb-0"><?php echo number_format($totalPresupuesto, 2, ',', '.'); ?></div>
          </div>
          <form method="post" onsubmit="return confirm('¿Eliminar presupuesto completo?');">
            <input type="hidden" name="action" value="eliminar_presupuesto">
            <input type="hidden" name="presupuesto_id" value="<?php echo (int)$selectedPresupuestoId; ?>">
            <button class="btn btn-outline-danger btn-sm">Eliminar presupuesto</button>
          </form>
        </div>
      </div>

      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h2 class="h6 m-0">Reporte comparativo presupuesto vs resultado</h2>
            <div class="small text-muted">Por componente y cuenta (anio del presupuesto)</div>
          </div>
          <form method="get" class="row g-2 align-items-end mb-3">
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
            <input type="hidden" name="presupuesto_id" value="<?php echo (int)$selectedPresupuestoId; ?>">
            <div class="col-md-6">
              <label class="form-label">Componente</label>
              <select class="form-select" name="componente_id">
                <option value="0">Todos los componentes</option>
                <?php foreach ($componentes as $componente): ?>
                  <?php $compId = (int)($componente['id'] ?? 0); ?>
                  <option value="<?php echo $compId; ?>" <?php echo $compId === (int)$selectedComponenteId ? 'selected' : ''; ?>>
                    <?php echo $h((string)($componente['nombre_componente'] ?? '')); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3 d-grid">
              <button class="btn btn-outline-primary">Aplicar filtro</button>
            </div>
            <div class="col-md-3 d-grid">
              <button class="btn btn-outline-success" name="download" value="1">Descargar CSV</button>
            </div>
          </form>
          <div class="row g-2 mb-3">
            <div class="col-md-2">
              <div class="border rounded p-2 bg-light h-100">
                <div class="text-muted small">Parametrico</div>
                <div class="fw-semibold"><?php echo number_format((float)($comparativoSummary['presupuesto_parametrico'] ?? 0), 2, ',', '.'); ?></div>
              </div>
            </div>
            <div class="col-md-2">
              <div class="border rounded p-2 bg-light h-100">
                <div class="text-muted small">Presupuesto registrado</div>
                <div class="fw-semibold"><?php echo number_format((float)($comparativoSummary['presupuesto_registrado'] ?? 0), 2, ',', '.'); ?></div>
              </div>
            </div>
            <div class="col-md-2">
              <div class="border rounded p-2 bg-light h-100">
                <div class="text-muted small">Resultado real</div>
                <div class="fw-semibold"><?php echo number_format((float)($comparativoSummary['resultado_real'] ?? 0), 2, ',', '.'); ?></div>
              </div>
            </div>
            <div class="col-md-2">
              <div class="border rounded p-2 bg-light h-100">
                <div class="text-muted small">Desv. vs parametrico</div>
                <div class="fw-semibold"><?php echo number_format((float)($comparativoSummary['desviacion_vs_parametrico'] ?? 0), 2, ',', '.'); ?></div>
              </div>
            </div>
            <div class="col-md-2">
              <div class="border rounded p-2 bg-light h-100">
                <div class="text-muted small">Desv. vs registrado</div>
                <div class="fw-semibold"><?php echo number_format((float)($comparativoSummary['desviacion_vs_registrado'] ?? 0), 2, ',', '.'); ?></div>
              </div>
            </div>
            <div class="col-md-2">
              <div class="border rounded p-2 bg-light h-100">
                <div class="text-muted small">Cumplimiento</div>
                <div class="fw-semibold">
                  <?php $cumplimiento = $comparativoSummary['cumplimiento_pct'] ?? null; ?>
                  <?php echo $cumplimiento !== null ? number_format((float)$cumplimiento, 2, ',', '.') . '%' : 'N/A'; ?>
                </div>
              </div>
            </div>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle mb-0">
              <thead>
                <tr>
                  <th>Componente</th>
                  <th>Cuenta</th>
                  <th class="text-end">Parametrico</th>
                  <th class="text-end">Presupuesto registrado</th>
                  <th class="text-end">Resultado real</th>
                  <th class="text-end">Desv. vs parametrico</th>
                  <th class="text-end">Desv. vs registrado</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($comparativoRows as $row): ?>
                  <?php
                  $cuentaMayor = trim((string)($row['cuenta_mayor'] ?? ''));
                  $cuentaAux = trim((string)($row['cuenta_aux'] ?? ''));
                  $cuentaNombre = trim((string)($row['cuenta_nombre'] ?? ''));
                  $cuentaLabel = $cuentaMayor;
                  if ($cuentaAux !== '') {
                    $cuentaLabel .= ($cuentaLabel !== '' ? '-' : '') . $cuentaAux;
                  }
                  if ($cuentaNombre !== '') {
                    $cuentaLabel .= ' ' . $cuentaNombre;
                  }
                  ?>
                  <tr>
                    <td><?php echo $h((string)($row['componente_nombre'] ?? '')); ?></td>
                    <td><?php echo $h($cuentaLabel !== '' ? $cuentaLabel : 'Sin cuenta'); ?></td>
                    <td class="text-end"><?php echo number_format((float)($row['presupuesto_parametrico'] ?? 0), 2, ',', '.'); ?></td>
                    <td class="text-end"><?php echo number_format((float)($row['presupuesto_registrado'] ?? 0), 2, ',', '.'); ?></td>
                    <td class="text-end"><?php echo number_format((float)($row['resultado_real'] ?? 0), 2, ',', '.'); ?></td>
                    <td class="text-end"><?php echo number_format((float)($row['desviacion_vs_parametrico'] ?? 0), 2, ',', '.'); ?></td>
                    <td class="text-end"><?php echo number_format((float)($row['desviacion_vs_registrado'] ?? 0), 2, ',', '.'); ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if ($comparativoRows === []): ?>
                  <tr>
                    <td colspan="7" class="text-muted">No hay filas comparativas. Asigna cuenta a variables y carga resultados mensuales en el anio del presupuesto.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6">Agregar componente</h2>
          <form method="post" class="row g-2">
            <input type="hidden" name="action" value="crear_componente">
            <input type="hidden" name="presupuesto_id" value="<?php echo (int)$selectedPresupuestoId; ?>">
            <div class="col-md-4">
              <input class="form-control" type="text" name="nombre_componente" maxlength="180" placeholder="Ej: Mano de obra" required>
            </div>
            <div class="col-md-2">
              <input class="form-control" type="number" name="orden" min="1" value="1">
            </div>
            <div class="col-md-4">
              <input class="form-control" type="text" name="observaciones" maxlength="500" placeholder="Observaciones">
            </div>
            <div class="col-md-2">
              <button class="btn btn-primary w-100">Agregar</button>
            </div>
          </form>
        </div>
      </div>

      <?php foreach ($componentes as $componente): ?>
        <?php $componenteId = (int)($componente['id'] ?? 0); ?>
        <?php $variables = (array)($variablesByComponent[$componenteId] ?? []); ?>
        <div class="card shadow-sm mb-3">
          <div class="card-body">
            <div class="row g-2 align-items-end mb-3">
              <form method="post" class="col-md-10 row g-2 align-items-end">
                <input type="hidden" name="action" value="actualizar_componente">
                <input type="hidden" name="presupuesto_id" value="<?php echo (int)$selectedPresupuestoId; ?>">
                <input type="hidden" name="componente_id" value="<?php echo $componenteId; ?>">
                <div class="col-md-4">
                  <label class="form-label">Componente</label>
                  <input class="form-control" type="text" name="nombre_componente" value="<?php echo $h((string)($componente['nombre_componente'] ?? '')); ?>" required>
                </div>
                <div class="col-md-1">
                  <label class="form-label">Orden</label>
                  <input class="form-control" type="number" name="orden" min="1" value="<?php echo (int)($componente['orden'] ?? 1); ?>">
                </div>
                <div class="col-md-2">
                  <label class="form-label">Estado</label>
                  <select class="form-select" name="estado">
                    <?php $estadoComponente = (string)($componente['estado'] ?? 'activo'); ?>
                    <option value="activo" <?php echo $estadoComponente === 'activo' ? 'selected' : ''; ?>>Activo</option>
                    <option value="inactivo" <?php echo $estadoComponente === 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                  </select>
                </div>
                <div class="col-md-3">
                  <label class="form-label">Observaciones</label>
                  <input class="form-control" type="text" name="observaciones" value="<?php echo $h((string)($componente['observaciones'] ?? '')); ?>">
                </div>
                <div class="col-md-2">
                  <button class="btn btn-outline-primary w-100">Guardar</button>
                </div>
              </form>
              <form method="post" class="col-md-2" onsubmit="return confirm('¿Eliminar componente y sus variables?');">
                <input type="hidden" name="action" value="eliminar_componente">
                <input type="hidden" name="presupuesto_id" value="<?php echo (int)$selectedPresupuestoId; ?>">
                <input type="hidden" name="componente_id" value="<?php echo $componenteId; ?>">
                <button class="btn btn-outline-danger w-100">Eliminar</button>
              </form>
            </div>

            <div class="table-responsive mb-3">
              <table class="table table-sm table-striped">
                <thead>
                  <tr>
                    <th>Item</th>
                    <th>Variable</th>
                    <th>Unidad</th>
                    <th>Cantidad</th>
                    <th>Base</th>
                    <th>Tasa</th>
                    <th>Valor unitario</th>
                    <th>Total linea</th>
                    <th>Cuenta</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($variables as $variable): ?>
                    <?php
                    $variableId = (int)($variable['id'] ?? 0);
                    $cantidad = (float)($variable['cantidad'] ?? 0);
                    $base = (float)($variable['base'] ?? 0);
                    $tasa = (float)($variable['tasa'] ?? 0);
                    $valorUnitario = (float)($variable['valor_unitario'] ?? ($base * $tasa));
                    $totalLinea = (float)($variable['total_linea'] ?? ($cantidad * $valorUnitario));
                    $catalogoId = (int)($variable['catalogo_id'] ?? 0);
                    $cuentaLabel = trim((string)($variable['cuenta_aux'] ?? ''));
                    $cuentaMayor = trim((string)($variable['cuenta_mayor'] ?? ''));
                    $cuentaNombre = trim((string)($variable['catalogo_nombre'] ?? ''));
                    if ($cuentaMayor !== '') {
                      $cuentaLabel = $cuentaMayor . ($cuentaLabel !== '' ? '-' . $cuentaLabel : '');
                    }
                    if ($cuentaNombre !== '') {
                      $cuentaLabel .= ' ' . $cuentaNombre;
                    }
                    ?>
                    <tr>
                      <td><?php echo (int)($variable['item'] ?? 1); ?></td>
                      <td><?php echo $h((string)($variable['nombre_variable'] ?? '')); ?></td>
                      <td><?php echo $h((string)($variable['unidad'] ?? '')); ?></td>
                      <td><?php echo number_format($cantidad, 4, ',', '.'); ?></td>
                      <td><?php echo number_format($base, 4, ',', '.'); ?></td>
                      <td><?php echo number_format($tasa, 6, ',', '.'); ?></td>
                      <td><?php echo number_format($valorUnitario, 2, ',', '.'); ?></td>
                      <td><?php echo number_format($totalLinea, 2, ',', '.'); ?></td>
                      <td><?php echo $h($cuentaLabel !== '' ? $cuentaLabel : 'Sin cuenta'); ?></td>
                      <td><?php echo $h((string)($variable['estado'] ?? 'activo')); ?></td>
                      <td>
                        <form method="post" onsubmit="return confirm('¿Eliminar variable?');">
                          <input type="hidden" name="action" value="eliminar_variable">
                          <input type="hidden" name="presupuesto_id" value="<?php echo (int)$selectedPresupuestoId; ?>">
                          <input type="hidden" name="variable_id" value="<?php echo $variableId; ?>">
                          <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                        </form>
                      </td>
                    </tr>
                    <tr>
                      <td colspan="11">
                        <form method="post" class="row g-2 align-items-end">
                          <input type="hidden" name="action" value="actualizar_variable">
                          <input type="hidden" name="presupuesto_id" value="<?php echo (int)$selectedPresupuestoId; ?>">
                          <input type="hidden" name="variable_id" value="<?php echo $variableId; ?>">
                          <div class="col-md-1">
                            <label class="form-label form-label-sm mb-0">Item</label>
                            <input class="form-control form-control-sm" type="number" name="item" min="1" value="<?php echo (int)($variable['item'] ?? 1); ?>">
                          </div>
                          <div class="col-md-2">
                            <label class="form-label form-label-sm mb-0">Variable</label>
                            <input class="form-control form-control-sm" type="text" name="nombre_variable" value="<?php echo $h((string)($variable['nombre_variable'] ?? '')); ?>" required>
                          </div>
                          <div class="col-md-1">
                            <label class="form-label form-label-sm mb-0">Unidad</label>
                            <input class="form-control form-control-sm" type="text" name="unidad" value="<?php echo $h((string)($variable['unidad'] ?? '')); ?>" required>
                          </div>
                          <div class="col-md-2">
                            <label class="form-label form-label-sm mb-0">Cantidad</label>
                            <input class="form-control form-control-sm js-cantidad" type="number" name="cantidad" step="0.0001" min="0" value="<?php echo $h((string)number_format($cantidad, 4, '.', '')); ?>">
                          </div>
                          <div class="col-md-2">
                            <label class="form-label form-label-sm mb-0">Base</label>
                            <input class="form-control form-control-sm js-base" type="number" name="base" step="0.0001" min="0" value="<?php echo $h((string)number_format($base, 4, '.', '')); ?>">
                          </div>
                          <div class="col-md-2">
                            <label class="form-label form-label-sm mb-0">Tasa</label>
                            <input class="form-control form-control-sm js-tasa" type="number" name="tasa" step="0.000001" min="0" value="<?php echo $h((string)number_format($tasa, 6, '.', '')); ?>">
                          </div>
                          <div class="col-md-2">
                            <label class="form-label form-label-sm mb-0">Estado</label>
                            <?php $estadoVariable = (string)($variable['estado'] ?? 'activo'); ?>
                            <select class="form-select form-select-sm" name="estado">
                              <option value="activo" <?php echo $estadoVariable === 'activo' ? 'selected' : ''; ?>>Activo</option>
                              <option value="inactivo" <?php echo $estadoVariable === 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                            </select>
                          </div>
                          <div class="col-md-4">
                            <label class="form-label form-label-sm mb-0">Cuenta</label>
                            <select class="form-select form-select-sm" name="catalogo_id">
                              <option value="0">Sin cuenta</option>
                              <?php foreach ($catalogoCuentas as $cuenta): ?>
                                <?php $cuentaId = (int)($cuenta['id'] ?? 0); ?>
                                <?php $labelCuenta = trim((string)($cuenta['cuenta_mayor'] ?? '')) . '-' . trim((string)($cuenta['cuenta_aux'] ?? '')) . ' ' . trim((string)($cuenta['nombre'] ?? '')); ?>
                                <option value="<?php echo $cuentaId; ?>" <?php echo $cuentaId === $catalogoId ? 'selected' : ''; ?>>
                                  <?php echo $h(trim($labelCuenta)); ?>
                                </option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="col-md-2">
                            <label class="form-label form-label-sm mb-0">Orden</label>
                            <input class="form-control form-control-sm" type="number" name="orden" min="1" value="<?php echo (int)($variable['orden'] ?? 1); ?>">
                          </div>
                          <div class="col-md-6">
                            <label class="form-label form-label-sm mb-0">Observaciones</label>
                            <input class="form-control form-control-sm" type="text" name="observaciones" value="<?php echo $h((string)($variable['observaciones'] ?? '')); ?>">
                          </div>
                          <div class="col-md-2 d-grid">
                            <button class="btn btn-sm btn-outline-primary">Guardar cambios</button>
                          </div>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($variables === []): ?>
                    <tr>
                      <td colspan="11" class="text-muted">No hay variables para este componente.</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
                <tfoot>
                  <tr>
                    <th colspan="7" class="text-end">Subtotal componente</th>
                    <th><?php echo number_format((float)($subtotalByComponent[$componenteId] ?? 0), 2, ',', '.'); ?></th>
                    <th colspan="2"></th>
                  </tr>
                </tfoot>
              </table>
            </div>

            <form method="post" class="row g-2">
              <input type="hidden" name="action" value="crear_variable">
              <input type="hidden" name="presupuesto_id" value="<?php echo (int)$selectedPresupuestoId; ?>">
              <input type="hidden" name="componente_id" value="<?php echo $componenteId; ?>">
              <div class="col-md-1">
                <input class="form-control form-control-sm" type="number" name="item" min="1" value="1" required>
              </div>
              <div class="col-md-2">
                <input class="form-control form-control-sm" type="text" name="nombre_variable" placeholder="Variable" required>
              </div>
              <div class="col-md-1">
                <input class="form-control form-control-sm" type="text" name="unidad" placeholder="Unidad" required>
              </div>
              <div class="col-md-2">
                <input class="form-control form-control-sm" type="number" name="cantidad" min="0" step="0.0001" value="0" required>
              </div>
              <div class="col-md-2">
                <input class="form-control form-control-sm" type="number" name="base" min="0" step="0.0001" value="0" required>
              </div>
              <div class="col-md-2">
                <input class="form-control form-control-sm" type="number" name="tasa" min="0" step="0.000001" value="0" required>
              </div>
              <div class="col-md-3">
                <select class="form-select form-select-sm" name="catalogo_id">
                  <option value="0">Sin cuenta</option>
                  <?php foreach ($catalogoCuentas as $cuenta): ?>
                    <?php $cuentaId = (int)($cuenta['id'] ?? 0); ?>
                    <?php $labelCuenta = trim((string)($cuenta['cuenta_mayor'] ?? '')) . '-' . trim((string)($cuenta['cuenta_aux'] ?? '')) . ' ' . trim((string)($cuenta['nombre'] ?? '')); ?>
                    <option value="<?php echo $cuentaId; ?>"><?php echo $h(trim($labelCuenta)); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-1">
                <input class="form-control form-control-sm" type="number" name="orden" min="1" value="1">
              </div>
              <div class="col-md-1 d-grid">
                <button class="btn btn-sm btn-success">Agregar</button>
              </div>
              <div class="col-12">
                <input class="form-control form-control-sm" type="text" name="observaciones" placeholder="Observaciones">
              </div>
            </form>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if ($componentes === []): ?>
        <div class="alert alert-info">Todavia no hay componentes en este presupuesto.</div>
      <?php endif; ?>
    <?php endif; ?>
  </main>

</body>

</html>
