<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$meta = is_array($result) ? (array)($result['meta'] ?? []) : [];
$persist = is_array($result) ? (array)($result['persist'] ?? []) : [];
$dashboard = is_array($result) ? (array)($result['dashboard'] ?? []) : [];
$normalize = is_array($result) ? (array)($result['normalize'] ?? []) : [];
$auditPresupuesto = is_array($result) ? (array)($result['audit_presupuesto'] ?? []) : [];
$auditResultado = is_array($result) ? (array)($result['audit_resultado'] ?? []) : [];
$accumValidation = is_array($result) ? (array)($result['accum_validation'] ?? []) : [];
$accumSummary = is_array($accumValidation['summary'] ?? null) ? (array)$accumValidation['summary'] : [];
$accumRows = is_array($accumValidation['rows'] ?? null) ? (array)$accumValidation['rows'] : [];
$variationAlerts = is_array($result) ? (array)($result['variation_alerts'] ?? []) : [];
$variationSummary = is_array($variationAlerts['summary'] ?? null) ? (array)$variationAlerts['summary'] : [];
$variationRows = is_array($variationAlerts['rows'] ?? null) ? (array)$variationAlerts['rows'] : [];
$prevalidation = is_array($result) ? (array)($result['prevalidation'] ?? []) : [];
$prevalidationWarnings = is_array($prevalidation['warnings'] ?? null) ? (array)$prevalidation['warnings'] : [];
$lengthConflicts = is_array($result) ? (array)($result['length_conflicts'] ?? []) : [];
$resultPayloadEncoded = $result !== null ? base64_encode((string)json_encode($result, JSON_UNESCAPED_UNICODE)) : '';
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
$targetFieldLabel = $targetField === 'resultado' ? 'Resultado' : 'Presupuesto';
$pageTitle = 'Validacion previa de archivos financieros mensuales';
$manualYearDefault = (int)date('Y');
if (preg_match('/(20\d{2}|21\d{2})/', (string)$yearsRaw, $manualYearMatch) === 1) {
  $manualYearDefault = (int)$manualYearMatch[1];
}
$analysisYear = $manualYearDefault;
$manualMonthNames = [
  1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun',
  7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
];

?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h($pageTitle); ?></title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
</head>

<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h4 m-0"><?php echo $h($pageTitle); ?></h1>
      <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h(\App\Navigation\DashboardNavigationContext::href($url('finanzas/dashboard'), $_GET, isset($selectedYear) ? (int)$selectedYear : null, isset($selectedMonth) ? (int)$selectedMonth : null, isset($selectedAreaId) ? (int)$selectedAreaId : null)); ?>">Volver al dashboard</a>
    </div>

    <?php foreach ($messages as $message): ?>
      <div class="alert alert-success py-2"><?php echo $h((string)$message); ?></div>
    <?php endforeach; ?>
    <?php foreach ($errors as $error): ?>
      <div class="alert alert-danger py-2"><?php echo $h((string)$error); ?></div>
    <?php endforeach; ?>

    <div class="alert alert-primary d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div><strong>Balances originales de SIMI</strong><br>Recibe y conserva originales pendientes de conciliar con P&amp;G, sin reemplazar los saldos actuales.</div>
      <a class="btn btn-primary" href="<?php echo $h('?'.http_build_query(array_merge($_GET,['simi_pending'=>'1']))); ?>">Abrir recepción SIMI pendiente</a>
    </div>
    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <form method="post" enctype="multipart/form-data" class="row g-3">
          <input type="hidden" name="action" value="preview_upload">
          <input type="hidden" name="resultado_csrf" value="<?php echo $h((string)($resultadoCsrf ?? '')); ?>">
          <div class="col-md-4">
            <label class="form-label">Gestion de destino</label>
            <select class="form-select" disabled>
              <?php foreach ($areas as $area): ?>
                <?php $areaId = (int)$area['id']; ?>
                <option value="<?php echo $areaId; ?>" <?php echo $areaId === $selectedAreaId ? 'selected' : ''; ?>>
                  <?php echo $h((string)$area['nombre']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
            <div class="form-text">Destino fijo: Gestión Financiera. La validación y la carga usan esta misma gestión; no trasladan registros de otras áreas.</div>
          </div>
          <div class="col-md-4">
            <label class="form-label">Anios (opcional)</label>
            <input class="form-control" type="text" name="years" value="<?php echo $h($yearsRaw); ?>" placeholder="2025,2026">
            <div class="form-text">Filtra los anios del archivo. Si no contiene anio, un unico anio escrito aqui puede usarse como referencia; la vista previa lo advertira.</div>
          </div>
          <div class="col-md-4">
            <label class="form-label">Prefijos cuenta</label>
            <input class="form-control" type="text" name="prefixes" value="<?php echo $h($prefixesRaw); ?>" placeholder="1,2,3,4,5,6,7">
          </div>
          <div class="col-md-12">
            <label class="form-label">Archivo XLSX/XLS</label>
            <input class="form-control" type="file" name="xlsx_file" accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="sheet-name">Hoja del archivo (opcional)</label>
            <input class="form-control" id="sheet-name" name="sheet_name" list="workbook-sheets" value="<?php echo $h((string)($selectedSheet ?? '')); ?>" placeholder="Automatico, o escribe el nombre exacto de la hoja">
            <datalist id="workbook-sheets">
              <?php foreach ((array)($preview['meta']['sheets'] ?? []) as $sheetName): ?>
                <option value="<?php echo $h((string)$sheetName); ?>"></option>
              <?php endforeach; ?>
            </datalist>
            <div class="form-text">Tras validar veras las hojas disponibles. Para revisar otra hoja, selecciona su nombre y vuelve a adjuntar el archivo aqui.</div>
          </div>
          <div class="col-md-12 d-flex flex-wrap justify-content-between gap-2">
            <div class="d-flex flex-wrap gap-2">
              <a class="btn btn-outline-secondary btn-sm" href="?area_id=<?php echo (int)$selectedAreaId; ?>&target_field=presupuesto&download_template=1">Plantilla base presupuesto</a>
              <a class="btn btn-outline-secondary btn-sm" href="?area_id=<?php echo (int)$selectedAreaId; ?>&target_field=resultado&download_template=1">Plantilla base resultado</a>
              <a class="btn btn-outline-primary btn-sm" href="?area_id=<?php echo (int)$selectedAreaId; ?>&target_field=<?php echo $h($targetField); ?>&download_template=niif">Plantilla NIIF</a>
              <a class="btn btn-outline-success btn-sm" href="?area_id=<?php echo (int)$selectedAreaId; ?>&target_field=<?php echo $h($targetField); ?>&download_template=gerencial">Plantilla Gerencial</a>
            </div>
            <div class="d-flex flex-wrap gap-2">
              <button class="btn btn-primary" type="submit" name="target_field" value="presupuesto">Validar presupuesto sin guardar</button>
              <button class="btn btn-success" type="submit" name="target_field" value="resultado">Validar resultado sin guardar</button>
            </div>
          </div>
          <div class="col-md-12 text-muted small">Selecciona el archivo y el campo que deseas revisar. Solo se leera el contenido para mostrar anios, meses, cuadre y coincidencias con los datos existentes. Esta validacion no importa cuentas ni guarda valores. Los meses vacios se distinguen de los ceros.</div>
        </form>
      </div>
    </div>

    <?php require __DIR__ . '/resultado_replacement.php'; ?>

    <?php if (isset($replacementCsrf)): ?>
      <?php require __DIR__ . '/replacement.php'; ?>
    <?php endif; ?>

    <?php if ($preview !== null): ?>
      <?php require __DIR__ . '/preview.php'; ?>
    <?php endif; ?>

    <div class="alert alert-info py-2">
      La validacion no guarda datos. Para reemplazar el PYG de un año, valida Resultado con un unico año y prefijos 4,5,6,7; después usa el botón de confirmación del resumen. El balance mensual tiene su propio reemplazo por corte. No hay guardado automatico.
    </div>
    <div class="mb-3">
      <a
        class="btn btn-outline-primary btn-sm"
        href="<?php echo $h($url('finanzas/analisis/cuentas')); ?>?tipo=balance_mensual&area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$analysisYear; ?>"
      >
        Ver validaciones en Analisis
      </a>
    </div>

    <?php if (false): ?>
      <?php if (false): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6">Carga manual por cuenta (sin Excel)</h2>
          <form method="post" class="row g-3">
            <input type="hidden" name="action" value="manual_upsert">
            <div class="col-md-2">
              <label class="form-label">Area</label>
              <input class="form-control" type="number" name="area_id" value="<?php echo (int)$selectedAreaId; ?>" min="1" required>
            </div>
            <div class="col-md-2">
              <label class="form-label">Anio</label>
              <input class="form-control" type="number" name="manual_year" value="<?php echo $manualYearDefault; ?>" min="2000" max="2100" required>
            </div>
            <div class="col-md-2">
              <label class="form-label">Cuenta mayor</label>
              <input class="form-control" type="text" name="manual_cuenta_mayor" value="5405" maxlength="4" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Cuenta auxiliar</label>
              <input class="form-control" type="text" name="manual_cuenta_aux" value="540505" maxlength="20" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Campo</label>
              <select class="form-select" name="target_field">
                <option value="resultado" <?php echo $targetField === 'resultado' ? 'selected' : ''; ?>>Resultado</option>
                <option value="presupuesto" <?php echo $targetField === 'presupuesto' ? 'selected' : ''; ?>>Presupuesto</option>
              </select>
            </div>
            <div class="col-md-12">
              <label class="form-label">Nombre cuenta</label>
              <input class="form-control" type="text" name="manual_nombre" value="IMPUESTO DE RENTA Y COMPLEMENTARIOS" maxlength="180">
            </div>
            <?php foreach ($manualMonthNames as $month => $monthLabel): ?>
              <div class="col-md-1 col-6">
                <label class="form-label"><?php echo $h($monthLabel); ?></label>
                <input class="form-control" type="text" name="manual_mes_<?php echo $month; ?>" value="0">
              </div>
            <?php endforeach; ?>
            <div class="col-md-12 d-flex flex-wrap align-items-center gap-3">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="manual_overwrite" value="1" id="manual-overwrite">
                <label class="form-check-label" for="manual-overwrite">Sobrescribir valores existentes</label>
              </div>
              <button class="btn btn-primary" type="submit">Guardar carga manual</button>
            </div>
            <div class="col-md-12 text-muted small">
              Si no marcas "Sobrescribir", solo llena meses que hoy esten en cero. Recomendado para ajustar una cuenta puntual como 5405.
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($result !== null): ?>
      <?php if ($prevalidationWarnings !== []): ?>
        <div class="alert alert-warning py-2">
          <div class="fw-semibold mb-1">Alertas de validacion</div>
          <ul class="mb-0">
            <?php foreach ($prevalidationWarnings as $warning): ?>
              <li><?php echo $h((string)$warning); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if ($lengthConflicts !== []): ?>
        <div class="card shadow-sm mb-3">
          <div class="card-body">
            <h2 class="h6">Alertas de longitud de cuenta (revisar antes de confirmar)</h2>
            <div class="table-responsive">
              <table class="table table-sm table-striped">
                <thead>
                  <tr>
                    <th>Anio</th>
                    <th>Mayor</th>
                    <th>Cuenta recibida</th>
                    <th>Cuenta sugerida</th>
                    <th>Nombre</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($lengthConflicts as $conflict): ?>
                    <tr>
                      <td><?php echo (int)($conflict['anio'] ?? 0); ?></td>
                      <td><?php echo $h((string)($conflict['cuenta_mayor'] ?? '')); ?></td>
                      <td><?php echo $h((string)($conflict['cuenta_aux_original'] ?? '')); ?></td>
                      <td><strong><?php echo $h((string)($conflict['cuenta_aux_sugerida'] ?? '')); ?></strong></td>
                      <td><?php echo $h((string)($conflict['nombre'] ?? '')); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6">Resumen</h2>
          <div class="row">
            <div class="col-md-3"><strong>Campo actualizado:</strong> <?php echo $h($targetFieldLabel); ?></div>
            <div class="col-md-3"><strong>Filas parseadas:</strong> <?php echo (int)($meta['rows_parsed'] ?? 0); ?></div>
            <div class="col-md-3"><strong>Catalogo upserts:</strong> <?php echo (int)($persist['catalog_upserts'] ?? 0); ?></div>
            <div class="col-md-3"><strong>Mensual upserts:</strong> <?php echo (int)($persist['monthly_upserts'] ?? 0); ?></div>
            <div class="col-md-3"><strong>Dashboard upserts:</strong> <?php echo (int)($dashboard['upserts'] ?? 0); ?></div>
          </div>
          <div class="row mt-2">
            <div class="col-md-3"><strong>Duplicados dashboard:</strong> <?php echo (int)($dashboard['duplicates_deleted'] ?? 0); ?></div>
            <div class="col-md-3"><strong>Nombres normalizados:</strong> <?php echo (int)($normalize['names_updated'] ?? 0); ?></div>
            <div class="col-md-3"><strong>Duplicados normalizados:</strong> <?php echo (int)($normalize['duplicates_deleted'] ?? 0); ?></div>
          </div>
        </div>
      </div>

      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h2 class="h6">Auditoria por cuenta mayor (Presupuesto)</h2>
          <div class="table-responsive">
            <table class="table table-sm table-striped">
              <thead>
                  <tr>
                    <th>Anio</th>
                    <th>Cuenta mayor</th>
                    <th>Mes corte</th>
                    <th>Excel</th>
                    <th>BD antes</th>
                    <th>Dif antes</th>
                  <th>BD despues</th>
                  <th>Dif despues</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($auditPresupuesto as $row): ?>
                  <tr>
                    <td><?php echo (int)($row['anio'] ?? 0); ?></td>
                    <td><?php echo $h((string)($row['cuenta_mayor'] ?? '')); ?></td>
                    <td><?php echo (int)($row['mes_corte'] ?? 0) > 0 ? (int)$row['mes_corte'] : '-'; ?></td>
                    <td><?php echo number_format((float)($row['excel'] ?? 0), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($row['db_before'] ?? 0), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($row['diff_before'] ?? 0), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($row['db_after'] ?? 0), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($row['diff_after'] ?? 0), 2, ',', '.'); ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if ($auditPresupuesto === []): ?>
                  <tr>
                    <td colspan="8" class="text-muted">Sin datos de auditoria.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card shadow-sm">
        <div class="card-body">
          <h2 class="h6">Auditoria por cuenta mayor (Resultado)</h2>
          <div class="table-responsive">
            <table class="table table-sm table-striped">
              <thead>
                  <tr>
                    <th>Anio</th>
                    <th>Cuenta mayor</th>
                    <th>Mes corte</th>
                    <th>Excel</th>
                    <th>BD antes</th>
                    <th>Dif antes</th>
                  <th>BD despues</th>
                  <th>Dif despues</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($auditResultado as $row): ?>
                  <tr>
                    <td><?php echo (int)($row['anio'] ?? 0); ?></td>
                    <td><?php echo $h((string)($row['cuenta_mayor'] ?? '')); ?></td>
                    <td><?php echo (int)($row['mes_corte'] ?? 0) > 0 ? (int)$row['mes_corte'] : '-'; ?></td>
                    <td><?php echo number_format((float)($row['excel'] ?? 0), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($row['db_before'] ?? 0), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($row['diff_before'] ?? 0), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($row['db_after'] ?? 0), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($row['diff_after'] ?? 0), 2, ',', '.'); ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if ($auditResultado === []): ?>
                  <tr>
                    <td colspan="8" class="text-muted">Sin datos de auditoria.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card shadow-sm mt-3">
        <div class="card-body">
          <h2 class="h6">Conciliacion de acumulados (archivo vs suma mensual en BD)</h2>
          <div class="row mb-2">
            <div class="col-md-3"><strong>Registros validados:</strong> <?php echo (int)($accumSummary['checked'] ?? 0); ?></div>
            <div class="col-md-3 text-success"><strong>Cuadrados:</strong> <?php echo (int)($accumSummary['ok'] ?? 0); ?></div>
            <div class="col-md-3 text-danger"><strong>Con diferencia:</strong> <?php echo (int)($accumSummary['diff'] ?? 0); ?></div>
          </div>
          <div class="table-responsive">
            <table class="table table-sm">
              <thead>
                <tr>
                  <th>Anio</th>
                  <th>Mes</th>
                  <th>Cuenta mayor</th>
                  <th>Cuenta aux</th>
                  <th>Nombre</th>
                  <th>Acum archivo</th>
                  <th>Acum calculado BD</th>
                  <th>Diferencia</th>
                  <th>Estado</th>
                  <th>Accion</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($accumRows as $row): ?>
                  <?php
                    $status = (string)($row['status'] ?? 'diff');
                    $isOk = $status === 'ok';
                    $isAccepted = $status === 'accepted';
                    $isWarning = $status === 'warning';
                    $rowClass = 'table-danger';
                    if ($isOk || $isAccepted) {
                      $rowClass = 'table-success';
                    } elseif ($isWarning) {
                      $rowClass = 'table-warning';
                    }
                  ?>
                  <tr class="<?php echo $rowClass; ?>">
                    <td><?php echo (int)($row['anio'] ?? 0); ?></td>
                    <td><?php echo (int)($row['mes'] ?? 0); ?></td>
                    <td><?php echo $h((string)($row['cuenta_mayor'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['cuenta_aux'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                    <td><?php echo number_format((float)($row['acumulado_archivo'] ?? 0), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($row['acumulado_calculado'] ?? 0), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($row['diferencia'] ?? 0), 2, ',', '.'); ?></td>
                    <td>
                      <strong>
                        <?php
                          if ($isOk) {
                            echo 'Cuadrado';
                          } elseif ($isAccepted) {
                            echo 'Diferencia aceptada';
                          } elseif ($isWarning) {
                            echo 'Cuenta nueva (revisar)';
                          } else {
                            echo 'Diferencia';
                          }
                        ?>
                      </strong>
                    </td>
                    <td>
                      <?php if (!$isOk && !$isAccepted): ?>
                        <form method="post" class="d-flex gap-1">
                          <input type="hidden" name="action" value="accept_accum_diff">
                          <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                          <input type="hidden" name="target_field" value="<?php echo $h($targetField); ?>">
                          <input type="hidden" name="accept_anio" value="<?php echo (int)($row['anio'] ?? 0); ?>">
                          <input type="hidden" name="accept_mes" value="<?php echo (int)($row['mes'] ?? 0); ?>">
                          <input type="hidden" name="accept_cuenta_aux" value="<?php echo $h((string)($row['cuenta_aux'] ?? '')); ?>">
                          <input type="hidden" name="accept_acumulado_archivo" value="<?php echo (float)($row['acumulado_archivo'] ?? 0); ?>">
                          <input type="hidden" name="accept_acumulado_calculado" value="<?php echo (float)($row['acumulado_calculado'] ?? 0); ?>">
                          <input type="hidden" name="accept_diferencia" value="<?php echo (float)($row['diferencia'] ?? 0); ?>">
                          <input type="hidden" name="accept_observacion" value="<?php echo $h($isWarning ? 'Aceptada por cuenta nueva en el mes' : 'Aceptada manualmente por conciliacion'); ?>">
                          <input type="hidden" name="result_payload" value="<?php echo $h($resultPayloadEncoded); ?>">
                          <button class="btn btn-sm btn-outline-secondary" type="submit">Aceptar diferencia</button>
                        </form>
                      <?php else: ?>
                        <span class="text-muted small">-</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if ($accumRows === []): ?>
                  <tr>
                    <td colspan="10" class="text-muted">No se detectaron columnas de acumulado en el archivo para validar.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <div class="small text-muted">Regla: suma de meses 1..N en BD vs acumulado reportado para el mes N en el archivo cargado.</div>
        </div>
      </div>

      <div class="card shadow-sm mt-3">
        <div class="card-body">
          <h2 class="h6">Alertas de variacion mensual significativa (amarillo)</h2>
          <div class="row mb-2">
            <div class="col-md-3"><strong>Comparaciones evaluadas:</strong> <?php echo (int)($variationSummary['checked'] ?? 0); ?></div>
            <div class="col-md-3 text-warning"><strong>Alertas:</strong> <?php echo (int)($variationSummary['warning'] ?? 0); ?></div>
          </div>
          <div class="table-responsive">
            <table class="table table-sm">
              <thead>
                <tr>
                  <th>Anio</th>
                  <th>Mes</th>
                  <th>Cuenta mayor</th>
                  <th>Cuenta aux</th>
                  <th>Nombre</th>
                  <th>Mes anterior</th>
                  <th>Mes actual</th>
                  <th>Diferencia</th>
                  <th>Variacion %</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($variationRows as $row): ?>
                  <tr class="table-warning">
                    <td><?php echo (int)($row['anio'] ?? 0); ?></td>
                    <td><?php echo (int)($row['mes'] ?? 0); ?></td>
                    <td><?php echo $h((string)($row['cuenta_mayor'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['cuenta_aux'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['nombre'] ?? '')); ?></td>
                    <td><?php echo number_format((float)($row['valor_anterior'] ?? 0), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($row['valor_actual'] ?? 0), 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)($row['diferencia'] ?? 0), 2, ',', '.'); ?></td>
                    <td>
                      <?php
                        $pct = $row['variacion_pct'] ?? null;
                        echo $pct === null ? 'N/A' : number_format((float)$pct, 2, ',', '.') . '%';
                      ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if ($variationRows === []): ?>
                  <tr>
                    <td colspan="9" class="text-muted">Sin alertas de variacion significativa para los registros cargados.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <div class="small text-muted">Se marca en amarillo cuando la variacion mensual supera umbral de monto y porcentaje (control de comportamiento).</div>
        </div>
      </div>
      <?php endif; ?>
    <?php endif; ?>
  </main>
</body>

</html>
