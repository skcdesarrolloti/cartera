<?php
declare(strict_types=1);
$replacementMoney = static fn($value): string => number_format((float)$value, 2, ',', '.');
?>
<section class="card shadow-sm mb-3" id="balance-month-replacement">
  <div class="card-body">
    <h2 class="h5">Reemplazar un corte completo de balance mensual</h2>
    <p>Primero valida el archivo. Solo la confirmacion posterior reemplaza los resultados de las cuentas de activo, pasivo y patrimonio de la gestion y del mes indicados. No suma valores a lo anterior ni ajusta el patrimonio para cuadrar.</p>
    <div class="alert alert-warning">En este modo, las cuentas ausentes o vacias en el corte nuevo se retiran del corte anterior. Un cero explicito si se conserva como saldo informado. Otros meses, ingresos y gastos quedan fuera del reemplazo.</div>
    <form method="post" enctype="multipart/form-data" class="row g-3">
      <input type="hidden" name="action" value="preview_replace_month">
      <input type="hidden" name="target_field" value="resultado">
      <input type="hidden" name="replacement_csrf" value="<?php echo $h($replacementCsrf); ?>">
      <div class="col-md-3"><label class="form-label" for="replace-gestion">Gestion de destino</label><input id="replace-gestion" class="form-control" value="<?php echo $h((string)($areas[0]['nombre'] ?? 'Gestion Financiera')); ?>" disabled></div>
      <div class="col-md-2"><label class="form-label" for="replace-year">Anio del corte</label><input id="replace-year" class="form-control" type="number" name="replacement_year" value="<?php echo (int)$replacementYear; ?>" min="2000" max="2100" required></div>
      <div class="col-md-2"><label class="form-label" for="replace-month">Mes del corte</label><select id="replace-month" name="replacement_month" class="form-select"><?php foreach ($manualMonthNames as $month=>$label): ?><option value="<?php echo (int)$month; ?>" <?php echo (int)$month === $replacementMonth ? 'selected' : ''; ?>><?php echo $h($label); ?></option><?php endforeach; ?></select></div>
      <div class="col-md-5"><label class="form-label" for="replace-file">Balance completo XLSX/XLS</label><input id="replace-file" type="file" name="xlsx_file" accept=".xlsx,.xls" class="form-control" required></div>
      <div class="col-md-6"><label class="form-label" for="replace-sheet">Nombre exacto de la hoja (opcional)</label><input id="replace-sheet" name="sheet_name" value="<?php echo $h($selectedSheet); ?>" class="form-control" maxlength="150"></div>
      <div class="col-12"><button type="submit" class="btn btn-primary">Validar reemplazo completo sin guardar</button></div>
    </form>
    <?php if (is_array($replacement ?? null)): ?>
      <div class="border rounded p-3 mt-3">
        <h3 class="h6">Revision del reemplazo: <?php echo $h($manualMonthNames[$replacement['month']]); ?> <?php echo (int)$replacement['year']; ?></h3>
        <p>Gestion ID <?php echo (int)$replacement['area_id']; ?> · Archivo: <?php echo $h($replacement['file_name']); ?> · Hoja: <?php echo $h($replacement['sheet_name']); ?></p>
        <p>Solo lectura hasta este punto. Se sustituiran <?php echo (int)$replacement['previous_count']; ?> registros anteriores por <?php echo count($replacement['values']); ?> cuentas de detalle. Se guardara un respaldo del corte anterior al confirmar.</p>
        <div class="table-responsive"><table class="table table-sm table-bordered"><thead><tr><th>Activo</th><th>Pasivo</th><th>Patrimonio</th><th>Diferencia</th></tr></thead><tbody><tr>
          <?php foreach (['activo_total','pasivo_total','patrimonio'] as $key): ?><td><?php echo $replacementMoney($replacement['metrics'][$key]); ?></td><?php endforeach; ?><td><?php echo $replacementMoney($replacement['difference']); ?></td>
        </tr></tbody></table></div>
        <details class="mb-3"><summary>Registros anteriores que se retiraran: <?php echo count($replacement['removed']); ?> (primeros 200; incluye padres y ceros antiguos)</summary>
          <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Cuenta</th><th>Nombre</th><th>Resultado anterior</th></tr></thead><tbody><?php foreach (array_slice($replacement['removed'],0,200) as $row): ?><tr><td><?php echo $h($row['code']); ?></td><td><?php echo $h($row['name']); ?></td><td><?php echo $replacementMoney($row['value']); ?></td></tr><?php endforeach; ?></tbody></table></div>
        </details>
        <details class="mb-3"><summary>Ver saldos nuevos (primeros 200)</summary><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Cuenta</th><th>Nombre</th><th>Resultado del archivo</th></tr></thead><tbody><?php foreach (array_slice($replacement['values'],0,200,true) as $code=>$value): ?><tr><td><?php echo $h((string)$code); ?></td><td><?php echo $h($replacement['names'][$code]); ?></td><td><?php echo $replacementMoney($value); ?></td></tr><?php endforeach; ?></tbody></table></div></details>
        <form method="post">
          <input type="hidden" name="action" value="confirm_replace_month">
          <input type="hidden" name="target_field" value="resultado">
          <input type="hidden" name="replacement_csrf" value="<?php echo $h($replacementCsrf); ?>">
          <input type="hidden" name="replacement_token" value="<?php echo $h($replacement['request_key']); ?>">
          <label class="d-block mb-2"><input type="checkbox" name="replacement_understood" value="1" required> Revise el corte y entiendo que se retiraran las cuentas anteriores ausentes del archivo nuevo, exclusivamente en este mes y gestion.</label>
          <button class="btn btn-danger" type="submit">Confirmar y reemplazar <?php echo $h($manualMonthNames[$replacement['month']]); ?> <?php echo (int)$replacement['year']; ?></button>
          <p class="small text-muted mt-2">Confirmacion valida por 15 minutos. Si el corte cambia mientras lo revisas, se pedira validar de nuevo. Reenviar la confirmacion no duplica la carga.</p>
        </form>
      </div>
    <?php endif; ?>
    <?php if (is_array($replacementReceipt ?? null)): ?>
      <div class="alert alert-success mt-3">Corte <?php echo (int)$replacementReceipt['month']; ?>/<?php echo (int)$replacementReceipt['year']; ?> reemplazado: <?php echo (int)$replacementReceipt['accounts']; ?> cuentas verificadas. Respaldo #<?php echo (int)$replacementReceipt['load_id']; ?>. No se acumularon saldos ni se ajusto el patrimonio.</div>
    <?php endif; ?>
  </div>
</section>
