<?php if (!empty($resultadoReplacementError)): ?>
  <div class="alert alert-warning"><strong>El PYG aún no está listo para guardar:</strong> <?php echo $h((string)$resultadoReplacementError); ?></div>
<?php endif; ?>
<?php if (is_array($resultadoReplacement ?? null)): ?>
  <section class="card border-primary shadow-sm mb-3" id="confirmar-carga-pyg">
    <div class="card-body">
      <h2 class="h5">Paso 2 · Confirmar y reemplazar PYG <?php echo (int)$resultadoReplacement['year']; ?></h2>
      <p><strong>Gestión:</strong> <?php echo $h((string)($areas[0]['nombre'] ?? 'Gestion Financiera')); ?>.
        <strong>Archivo:</strong> <?php echo $h((string)$resultadoReplacement['file_name']); ?>.</p>
      <p>Se reemplazarán los <strong>resultados de todo el año <?php echo (int)$resultadoReplacement['year']; ?></strong> de las clases 4, 5, 6 y 7.
        Se retirarán los resultados anteriores de cuentas y meses ausentes del archivo. No se acumulan con los nuevos.</p>
      <p>Se conservarán los presupuestos, los demás años, las otras gestiones, las cuentas del balance y la parametrización NIIF/Gerencial.
        Se creará un respaldo de los resultados anteriores. Esta validación todavía no guarda datos.</p>
      <div class="table-responsive"><table class="table table-sm table-bordered">
        <thead><tr><th>Mes</th><th>Cuentas</th><th>Ingresos · clase 4</th><th>Gastos y costos · 5–7</th><th>Resultado contable del archivo</th></tr></thead>
        <tbody><?php foreach ($resultadoReplacement['months'] as $month): ?><tr>
          <td><?php echo $h((string)($manualMonthNames[$month['month']] ?? $month['month'])); ?></td>
          <td><?php echo (int)$month['accounts']; ?></td>
          <?php foreach (['income','expenses','net'] as $field): ?><td class="text-end"><?php echo number_format((float)$month[$field],2,',','.'); ?></td><?php endforeach; ?>
        </tr><?php endforeach; ?></tbody>
      </table></div>
      <p class="small text-muted">Este resumen usa las clases contables del archivo. La clasificación NIIF/Gerencial se aplica en los informes. Los ceros escritos se guardan como cero; las celdas vacías no se cargan como resultados.</p>
      <form method="post">
        <input type="hidden" name="action" value="confirm_replace_resultado_year">
        <input type="hidden" name="resultado_csrf" value="<?php echo $h((string)$resultadoCsrf); ?>">
        <input type="hidden" name="resultado_token" value="<?php echo $h((string)($resultadoPending['token'] ?? '')); ?>">
        <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
        <input type="hidden" name="years" value="<?php echo (int)$resultadoReplacement['year']; ?>">
        <input type="hidden" name="prefixes" value="4,5,6,7"><input type="hidden" name="target_field" value="resultado">
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="confirm-pyg-year" name="resultado_understood" value="1" required>
          <label class="form-check-label" for="confirm-pyg-year">Confirmo reemplazar los resultados PYG de todo <?php echo (int)$resultadoReplacement['year']; ?>, incluidos los meses y cuentas anteriores que no estén en el archivo.</label></div>
        <button class="btn btn-primary" type="submit">Confirmar y reemplazar PYG <?php echo (int)$resultadoReplacement['year']; ?></button>
        <span class="small text-muted ms-2">No necesitas volver a seleccionar el archivo. La validación vence en 30 minutos.</span>
      </form>
    </div>
  </section>
<?php endif; ?>
<?php if (is_array($resultadoReceipt ?? null)): ?>
  <div class="alert alert-success">
    <strong>PYG <?php echo (int)$resultadoReceipt['year']; ?> reemplazado.</strong>
    <?php echo (int)$resultadoReceipt['accounts']; ?> cuentas y <?php echo (int)$resultadoReceipt['cells']; ?> valores mensuales guardados.
    Respaldo #<?php echo (int)$resultadoReceipt['load_id']; ?>.
    <div class="mt-2"><a class="btn btn-outline-primary" href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&amp;anio=<?php echo (int)$resultadoReceipt['year']; ?>&amp;anio_comparar=<?php echo (int)$resultadoReceipt['year']-1; ?>&amp;mes=<?php echo max(array_map('intval',$resultadoReceipt['months'])); ?>&amp;periodo_vista=mensual&amp;modulo=patrimonio">Revisar Estado de cambios en el patrimonio</a></div>
  </div>
<?php endif; ?>
