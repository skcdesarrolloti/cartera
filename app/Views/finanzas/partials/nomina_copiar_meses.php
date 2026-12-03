<?php
declare(strict_types=1);
$moneyCopy = static fn(?float $value): string => $value === null ? 'Pendiente' : '$ ' . number_format($value, 2, ',', '.');
?>
<?php if (!$readOnly): ?>
<section class="panel screen-only" id="copy-payroll-panel" aria-labelledby="copy-payroll-heading">
  <h2 class="h5" id="copy-payroll-heading">Copiar esta nómina a otros meses de <?php echo $year; ?></h2>
  <p><strong><?php echo count($populatedMonths); ?> de 12 meses tienen funcionarios guardados.</strong> Revisa los importes y pendientes en el resumen anual para comprobar que el presupuesto está completo.</p>
  <div class="d-flex gap-2 flex-wrap mb-3"><a class="btn btn-outline-primary" href="<?php echo $h($annualSummary); ?>">Ver presupuesto anual →</a><a class="btn btn-outline-secondary" href="<?php echo $h($back); ?>">Volver a componentes</a></div>
  <?php if (isset($copyPreview)): ?><div class="alert alert-warning"><strong>Paso 2 de 2 · Falta confirmar.</strong> Revisa la tabla y pulsa «Confirmar copia y guardar los meses revisados». Hasta entonces los destinos no cambian.</div><?php elseif ($copyCompleted): ?><div class="alert alert-success"><strong>Copia terminada.</strong> El siguiente paso es revisar el presupuesto anual.</div><?php else: ?><p class="help"><strong>Paso 1 de 2:</strong> elige los meses y revisa la propuesta. Después confirma para guardarla.</p><?php endif; ?>
  <details <?php if (!isset($copyPreview) && !$copyCompleted) echo 'open'; ?>><summary>Seleccionar o cambiar meses de la copia</summary>
  <p class="help">Primero guarda el mes origen. La copia conserva funcionarios, salario base, aumento individual, ARL, exoneración, parámetros, dotación y cuentas. Cada destino recalcula sus componentes y fechas de entrega.</p>
  <?php if ($expected <= 0 || !$plan['people']): ?><p class="alert alert-light border">Guarda una nómina con al menos un funcionario para habilitar la copia.</p><?php endif; ?>
  <form method="post" action="<?php echo $h($link()); ?>" id="copy-payroll-form">
    <?php foreach ($context as $key => $value): ?><input type="hidden" name="<?php echo $h($key); ?>" value="<?php echo $h($value); ?>"><?php endforeach; ?>
    <input type="hidden" name="action" value="preview_copy"><input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>"><input type="hidden" name="expected" value="<?php echo $expected; ?>"><input type="hidden" name="payload">
    <fieldset <?php if ($expected <= 0 || !$plan['people']) echo 'disabled'; ?>>
      <legend class="h6">Meses destino</legend><div class="copy-months">
      <?php $postedMonths = $reviewInput['copy_months'] ?? $this->request->post('copy_months'); foreach ($months as $target => $label): if ($target === $month) continue; $targetVersion = (int)($copyDestinations[$target]['id'] ?? 0); $selected = is_array($postedMonths) ? in_array((string)$target, array_map('strval', $postedMonths), true) : $targetVersion === 0; ?>
        <label class="copy-month"><input class="form-check-input me-2" type="checkbox" name="copy_months[]" value="<?php echo $target; ?>" <?php if ($selected) echo 'checked'; ?>><?php echo $h($label); ?><span class="help d-block ms-4"><?php echo $targetVersion ? 'Tiene versión ' . $targetVersion : 'Sin guardados'; ?></span></label>
      <?php endforeach; ?></div>
      <div class="form-check my-3"><input class="form-check-input" type="checkbox" name="copy_novelties" id="copy-novelties" value="1" <?php if (($reviewInput['copy_novelties'] ?? $this->request->post('copy_novelties')) === '1') echo 'checked'; ?>><label class="form-check-label" for="copy-novelties">Copiar también las novedades y bases manuales del mes origen</label></div>
      <p class="help">Al dejarla desmarcada, se reinician otros pagos, retención, descuentos y bases manuales. Los días parten de 30 y se ajustan por ingreso/retiro con base presupuestal 30/360; puedes revisar luego cada mes. La tarifa individual de solidaridad y la de ARL se conservan.</p>
      <label class="form-label" for="copy-reason">Motivo de la copia</label><input class="form-control mb-3" id="copy-reason" name="copy_reason" minlength="8" maxlength="1500" required value="<?php echo $h(is_string($reviewInput['copy_reason'] ?? $this->request->post('copy_reason')) ? ($reviewInput['copy_reason'] ?? $this->request->post('copy_reason')) : ''); ?>" placeholder="Ejemplo: extender la planta y los aumentos acordados para <?php echo $year; ?>">
      <button class="btn btn-outline-primary" type="submit">Revisar copia a los meses seleccionados</button>
    </fieldset>
  </form>
  </details>
  <?php if (isset($copyPreview)): ?>
    <div class="border rounded p-3 mt-4" id="copy-review"><h3 class="h6">Revisión de la copia desde <?php echo $h($months[$month]); ?> · versión <?php echo $expected; ?></h3>
      <div class="scroll-table"><table class="table"><thead><tr><th>Mes destino</th><th>Acción</th><th>Funcionarios</th><th class="num">Costo base con provisiones</th><th class="num">Dotación del mes</th></tr></thead><tbody>
      <?php foreach ($copyPreview['rows'] as $target => $row): ?><tr><td><?php echo $h($months[$target]); ?></td><td><?php echo $row['expected'] ? 'Nueva revisión; conserva versión ' . $row['expected'] : 'Crear nómina del mes'; ?></td><td><?php echo $row['people']; ?></td><td class="num"><?php echo $moneyCopy($row['cost']); ?></td><td class="num"><?php echo $moneyCopy($row['uniform']); ?></td></tr><?php endforeach; ?>
      </tbody></table></div><p class="help"><?php echo $copyPreview['novelties'] ? 'Incluye las novedades y bases manuales del origen.' : 'Se copian las variables recurrentes, con novedades reiniciadas.'; ?> Los valores pendientes requieren revisar los parámetros de cada período.</p>
      <form method="post" action="<?php echo $h($link()); ?>" id="confirm-payroll-copy">
        <?php foreach ($context as $key => $value): ?><input type="hidden" name="<?php echo $h($key); ?>" value="<?php echo $h($value); ?>"><?php endforeach; ?>
        <input type="hidden" name="action" value="confirm_copy"><input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>"><input type="hidden" name="copy_token" value="<?php echo $h($copyPreview['token']); ?>">
        <?php if ($copyPreview['replace']): ?><div class="form-check mb-3"><input type="checkbox" class="form-check-input" id="replace-existing" name="replace_existing" value="1" required><label class="form-check-label" for="replace-existing">Confirmo crear una nueva revisión en los meses que ya tienen nómina. Sus versiones anteriores se conservarán.</label></div><?php endif; ?>
        <button class="btn btn-primary" type="submit">Confirmar copia y guardar los meses revisados</button>
        <a class="btn btn-outline-secondary" href="<?php echo $h($link()); ?>">Cancelar y volver a la nómina</a>
      </form>
    </div>
  <?php endif; ?>
</section>
<?php endif; ?>
