<?php
declare(strict_types=1);
use App\Services\BillingForecastService as Forecast;
?>
<section class="panel" data-billing-panel="forecasts" id="billing-forecasts" role="tabpanel" aria-labelledby="billing-tab-forecasts" hidden>
  <h2 class="h5">Presupuesto de facturación <?php echo $targetYear; ?></h2>
  <div class="row g-3 align-items-end mb-3">
    <div class="col-md-4"><label for="billing-growth" class="form-label">Meta de crecimiento nominal · %</label><div class="d-flex gap-2"><input class="form-control" type="text" inputmode="decimal" id="billing-growth" required aria-describedby="billing-growth-hint"><?php if(!$readOnly): ?><button type="button" class="btn btn-outline-primary" id="billing-apply-growth">Aplicar porcentaje</button><?php endif; ?></div><small id="billing-growth-hint" class="text-muted">Escribe el porcentaje y pulsa Aplicar. Guardar conserva el cambio.</small></div>
    <div class="col-md-8"><p id="billing-growth-summary" class="mb-0"></p></div>
  </div>
  <div id="billing-target-gap" class="border rounded p-3 mb-4" aria-live="polite"></div>
  <h3 class="h6">Distribución mensual elegida</h3>
  <p id="billing-allocation-summary" class="help"></p>
  <div class="table-responsive"><table class="table"><thead><tr><?php foreach($months as$label): ?><th><?php echo substr($label,0,3); ?></th><?php endforeach; ?><th data-billing-total>Total anual</th></tr></thead><tbody><tr id="billing-projection-months"></tr></tbody></table></div>

  <details class="border rounded p-3 mb-3" id="billing-comparison-accordion">
    <summary class="fw-semibold">Comparar los cuatro modelos frente a la meta</summary>
    <?php require __DIR__.'/facturacion_modelos_avanzados.php'; ?>
    <details class="mt-3"><summary>Métodos anteriores y selección histórica</summary>
    <p id="billing-recommendation" class="help mt-3"></p>
    <div class="d-flex gap-2 flex-wrap mb-3" role="tablist" aria-label="Modelos de pronóstico" id="billing-model-tabs"></div>
    <div id="billing-model-detail" role="tabpanel" class="border rounded p-3 mb-3"></div>
    <details><summary>Resumen comparativo de todos los modelos</summary>
    <div class="table-responsive"><table class="table comparison"><thead><tr><th>Método</th><th>Error típico (RMSE) · COP</th><th>Desviación promedio (MAE) · COP</th><th>Error relativo (WAPE) · %</th><th>Meses probados</th><th data-billing-total>Total proyectado</th><th>Crecimiento nominal vs <?php echo $baseYear; ?> · %</th><th>Crecimiento real · %</th><th>Aumento anual · COP</th><th id="billing-gap-heading">Meta menos modelo · COP</th><th>Distancia · puntos porcentuales</th><th>Seleccionar</th></tr></thead><tbody id="billing-comparison"></tbody></table></div>
    <label class="form-label" for="billing-selected">Método seleccionado para el presupuesto</label><select class="form-select mb-3" id="billing-selected"><?php foreach(Forecast::METHODS as$key=>$label): ?><option value="<?php echo $key; ?>"><?php echo $h($label); ?></option><?php endforeach; ?></select>
    </details>
    </details>
  </details>

  <details class="border rounded p-3 mb-3"><summary class="fw-semibold">Históricos anuales y otros escenarios</summary><div id="billing-yearly" class="table-responsive mt-3"></div><div id="billing-scenarios" class="table-responsive"></div></details>
  <details class="border rounded p-3" id="billing-assumptions-accordion"><summary class="fw-semibold">Parámetros, inflación y cierre del año base</summary>
    <div class="row g-3 my-2">
      <div class="col-md-4"><label class="form-label" for="billing-close-mode">Cómo completar los datos del año base</label><select class="form-select" id="billing-close-mode"><option value="manual">Manual: no estimar meses del año base</option><option value="december_only">Solo diciembre, después de diligenciar noviembre</option><option value="last_two">Noviembre y diciembre, desde los meses disponibles del año base</option></select></div>
      <div class="col-md-4"><label for="billing-close-method" class="form-label">Método para estimar el cierre de <?php echo $baseYear; ?></label><select class="form-select" id="billing-close-method"><?php foreach(Forecast::METHODS as$key=>$label):if($key==='analyst')continue; ?><option value="<?php echo $key; ?>"><?php echo $h($label); ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label for="billing-alpha" class="form-label">Alfa del suavizamiento · 0,01 a 1</label><input class="form-control" type="number" id="billing-alpha" step="0.01" min="0.01" max="1" required></div>
    </div>
    <h3 class="h6 mt-4">Inflación de referencia</h3>
    <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Año</th><th>Inflación · %</th><th>Tipo de referencia</th><th>Fuente y observaciones</th></tr></thead><tbody id="billing-inflation-rows"></tbody></table></div>
    <?php if(!$readOnly): ?><button type="submit" name="action" value="save" class="btn btn-primary" id="billing-save-inflation" data-billing-save data-return-tab="forecasts">Guardar</button><?php endif; ?><span id="billing-inflation-save-status" class="small ms-2" role="status"><?php echo $expected?'Datos guardados.':'Sin guardar.'; ?></span>
    <p id="billing-inflation-summary" class="help mt-3"></p>
    <p id="billing-close-summary" class="help"></p>
    <?php if(!$readOnly): ?><button type="button" class="btn btn-outline-primary mb-3" id="billing-enter-december">Diligenciar diciembre de <?php echo $baseYear; ?></button><?php endif; ?>
    <div id="billing-closing-details" class="table-responsive"></div>
  </details>
</section>
