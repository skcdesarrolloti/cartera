<?php

declare(strict_types=1);

$previewMeta = (array)($preview['meta'] ?? []);
$previewMoney = static fn($value): string => number_format((float)$value, 2, ',', '.');
$previewStateLabels = ['new' => 'No existe', 'same' => 'Coincide', 'different' => 'Difiere'];
?>
<section class="card shadow-sm mb-3" id="balance-preview">
  <div class="card-body">
    <h2 class="h5">Validacion previa del archivo</h2>
    <div class="alert alert-info">Solo lectura. No se guardaron cuentas, valores ni ajustes de patrimonio.</div>
    <dl class="row mb-2">
      <dt class="col-sm-3">Archivo</dt><dd class="col-sm-9"><?php echo $h((string)$preview['file_name']); ?></dd>
      <dt class="col-sm-3">Gestion de destino</dt><dd class="col-sm-9"><?php echo $h((string)$preview['area_name']); ?> (ID <?php echo (int)$preview['area_id']; ?>)</dd>
      <dt class="col-sm-3">Gestiones indicadas en archivo</dt><dd class="col-sm-9"><?php echo $h(implode(', ', (array)($previewMeta['areas_in_file'] ?? [])) ?: 'Sin columna de gestion reconocida; se usa el destino de pantalla'); ?></dd>
      <dt class="col-sm-3">Hoja seleccionada</dt><dd class="col-sm-9"><?php echo $h((string)($previewMeta['sheet_name'] ?? '')); ?></dd>
      <dt class="col-sm-3">Formato reconocido</dt><dd class="col-sm-9"><?php echo $h((string)($previewMeta['source_format']['format'] ?? 'Plantilla mensual')); ?></dd>
      <?php if (!empty($previewMeta['source_format']['cutoff'])): ?>
        <?php $sourceCutoff = $previewMeta['source_format']['cutoff']; ?>
        <dt class="col-sm-3">Fecha final del movimiento</dt><dd class="col-sm-9"><?php echo sprintf('%02d/%02d/%04d', $sourceCutoff['day'], $sourceCutoff['month'], $sourceCutoff['year']); ?>. Se usa el Saldo Actual de este corte, sin distribuirlo entre meses.</dd>
      <?php endif; ?>
      <dt class="col-sm-3">Hojas del archivo</dt><dd class="col-sm-9"><?php echo $h(implode(', ', (array)($previewMeta['sheets'] ?? []))); ?></dd>
      <dt class="col-sm-3">Tipo identificado</dt><dd class="col-sm-9"><?php echo $h((string)$preview['type']); ?></dd>
      <dt class="col-sm-3">Campo revisado</dt><dd class="col-sm-9"><?php echo $h($preview['field'] === 'resultado' ? 'Resultado' : 'Presupuesto'); ?></dd>
      <dt class="col-sm-3">Anios en el archivo</dt><dd class="col-sm-9"><?php echo $h(implode(', ', (array)($previewMeta['years_in_file'] ?? [])) ?: 'No identificados sin el filtro de pantalla'); ?></dd>
      <dt class="col-sm-3">Anios tras aplicar filtros</dt><dd class="col-sm-9"><?php echo $h(implode(', ', $preview['years']) ?: 'Ninguno'); ?></dd>
      <dt class="col-sm-3">Lectura de filas</dt><dd class="col-sm-9"><?php echo (int)($previewMeta['rows_parsed'] ?? 0); ?> filas leidas; <?php echo (int)($previewMeta['rows_accepted'] ?? 0); ?> con datos reconocidos tras filtros; <?php echo (int)$preview['accounts']; ?> cuentas por anio utilizadas en el detalle mensual.</dd>
    </dl>
    <?php foreach (['errors' => 'danger', 'warnings' => 'warning'] as $list => $color): ?>
      <?php if ($preview[$list] !== []): ?>
        <div class="alert alert-<?php echo $color; ?>">
          <strong><?php echo $list === 'errors' ? 'Observaciones que requieren correccion' : 'Advertencias para revisar'; ?></strong>
          <ul class="mb-0"><?php foreach ($preview[$list] as $message): ?>
            <?php
              if ($preview['type'] !== 'Balance mensual' && str_starts_with((string)$message,'El archivo no contiene clases 1, 2 o 3.')) continue;
              if (is_array($resultadoReplacement ?? null) && str_contains((string)$message,'no deben reemplazar lo guardado')) {
                $message='Hay celdas sin información. En el reemplazo anual, al confirmar se retirarán los resultados anteriores ausentes del archivo. No se modificarán los presupuestos.';
              }
            ?>
            <li><?php echo $h((string)$message); ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($preview['type'] === 'Balance mensual'): ?>
    <h3 class="h6 mt-3">Cuadre por anio y mes</h3>
    <p class="small text-muted">Se suman las cuentas de detalle presentes en cada mes, sin sumar otra vez sus cuentas padre. Diferencia = Activo − Pasivo − Patrimonio. Tolerancia: 0,01. No se trasladan diferencias al patrimonio.</p>
    <div class="table-responsive">
      <table class="table table-sm table-bordered align-middle">
        <thead><tr><th>Anio</th><th>Mes</th><th>Activo</th><th>Pasivo</th><th>Patrimonio</th><th>Diferencia</th><th>Estado</th><th>Cuentas</th><th>Padres excluidos</th></tr></thead>
        <tbody>
          <?php foreach ($preview['monthly'] as $row): ?>
            <tr>
              <td><?php echo (int)$row['year']; ?></td><td><?php echo $h((string)($manualMonthNames[$row['month']] ?? $row['month'])); ?></td>
              <?php foreach (['assets', 'liabilities', 'equity', 'difference'] as $key): ?><td class="text-end"><?php echo $previewMoney($row[$key]); ?></td><?php endforeach; ?>
              <td><?php echo $h((string)$row['status']); ?><?php if ($row['missing_classes'] !== [] && $row['status'] !== 'No aplica'): ?><br><small>Faltan clases <?php echo $h(implode(', ', $row['missing_classes'])); ?></small><?php endif; ?></td>
              <td><?php echo (int)$row['accounts']; ?></td><td><?php echo (int)$row['excluded_parents']; ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if ($preview['monthly'] === []): ?><tr><td colspan="9">No se reconocieron periodos para validar.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <p class="small text-muted">Para el PYG se revisan los ingresos, costos y gastos por mes; la igualdad Activo = Pasivo + Patrimonio corresponde al balance. El resumen para confirmar la carga anual aparece arriba cuando la validación permite guardar.</p>
    <?php endif; ?>
    <?php foreach ($preview['missing_months'] as $year => $months): ?>
      <?php if ($months !== []): ?>
        <p class="small"><strong><?php echo (int)$year; ?>: meses sin dato en el archivo:</strong> <?php echo $h(implode(', ', array_map(static fn($month) => $manualMonthNames[$month], $months))); ?>. No se interpretan como saldo cero.</p>
      <?php endif; ?>
    <?php endforeach; ?>
    <h3 class="h6 mt-3">Comparacion con lo guardado en esta gestion</h3>
    <p class="small">Un cero escrito en el archivo es un saldo informado. Una celda vacia es <strong>Sin informacion</strong>.
      <?php if (is_array($resultadoReplacement ?? null)): ?>Al confirmar el reemplazo anual se retirarán los resultados anteriores que estén ausentes; se conservarán los presupuestos.
      <?php else: ?>Esta validación no convierte las celdas vacías en cero ni reemplaza el saldo guardado.<?php endif; ?></p>
    <?php if (!empty($preview['missing_values'])): ?>
      <details class="mb-3">
        <summary>Saldos sin informacion: <?php echo (int)$preview['missing_value_count']; ?> (primeros 200)</summary>
        <div class="table-responsive mt-2"><table class="table table-sm table-striped">
          <thead><tr><th>Anio</th><th>Mes</th><th>Cuenta</th><th>Nombre</th><th>Guardado</th><th>Archivo</th></tr></thead>
          <tbody><?php foreach ($preview['missing_values'] as $missing): ?><tr>
            <td><?php echo (int)$missing['year']; ?></td><td><?php echo $h($manualMonthNames[$missing['month']]); ?></td>
            <td><?php echo $h($missing['code']); ?></td><td><?php echo $h($missing['name']); ?></td>
            <td><?php echo $missing['before'] === null ? 'Sin registro' : $previewMoney($missing['before']); ?></td><td><?php echo is_array($resultadoReplacement ?? null) ? 'Sin informacion — retirar resultado al confirmar' : 'Sin informacion — conservar guardado'; ?></td>
          </tr><?php endforeach; ?></tbody>
        </table></div>
      </details>
    <?php endif; ?>
    <p>Valores nuevos: <strong><?php echo (int)$preview['counts']['new']; ?></strong> · Coinciden: <strong><?php echo (int)$preview['counts']['same']; ?></strong> · Difieren: <strong><?php echo (int)$preview['counts']['different']; ?></strong>.</p>
    <details>
      <summary>Ver detalle de valores (primeras 200 coincidencias o cuentas nuevas)</summary>
      <div class="table-responsive mt-2"><table class="table table-sm table-striped">
        <thead><tr><th>Anio</th><th>Mes</th><th>Cuenta</th><th>Nombre</th><th>Guardado</th><th>Archivo</th><th>Comparacion</th></tr></thead>
        <tbody><?php foreach ($preview['changes'] as $change): ?><tr>
          <td><?php echo (int)$change['year']; ?></td><td><?php echo $h($manualMonthNames[$change['month']]); ?></td><td><?php echo $h($change['code']); ?></td><td><?php echo $h($change['name']); ?></td>
          <td><?php echo $change['before'] === null ? 'Sin registro' : $previewMoney($change['before']); ?></td><td><?php echo $previewMoney($change['file']); ?></td><td><?php echo $h($previewStateLabels[$change['state']]); ?></td>
        </tr><?php endforeach; ?></tbody>
      </table></div>
    </details>
    <?php if (!empty($previewMeta['issues'])): ?>
      <details class="mt-3" open>
        <summary>Filas descartadas y observaciones de lectura (<?php echo count($previewMeta['issues']); ?>)</summary>
        <p class="small text-muted">Las filas se numeran segun la lectura de la hoja, omitiendo filas totalmente vacias. Se muestran hasta 200 observaciones.</p>
        <ul><?php foreach (array_slice($previewMeta['issues'], 0, 200) as $issue): ?><li>Fila <?php echo (int)$issue['row']; ?>: <?php echo $h($issue['reason']); ?></li><?php endforeach; ?></ul>
      </details>
    <?php endif; ?>
    <p class="small text-muted mt-3 mb-0">Puedes cambiar los filtros y volver a seleccionar el archivo para repetir la validacion. No hay guardado automatico.</p>
  </div>
</section>
