<details class="mt-3"><summary>Métodos anteriores y selección histórica</summary>
    <p id="billing-recommendation" class="help mt-3"></p>
    <div class="d-flex gap-2 flex-wrap mb-3" role="tablist" aria-label="Modelos de pronóstico" id="billing-model-tabs"></div>
    <div id="billing-model-detail" role="tabpanel" class="border rounded p-3 mb-3"></div>
    <details><summary>Resumen comparativo de todos los modelos</summary>
    <div class="table-responsive"><table class="table comparison"><thead><tr><th>Método</th><th>Error típico (RMSE) · COP</th><th>Desviación promedio (MAE) · COP</th><th>Error relativo (WAPE) · %</th><th>Meses probados</th><th data-billing-total>Total proyectado</th><th>Crecimiento nominal vs <?php echo $baseYear; ?> · %</th><th>Crecimiento real · %</th><th>Aumento anual · COP</th><th id="billing-gap-heading">Meta menos modelo · COP</th><th>Distancia · puntos porcentuales</th><th>Seleccionar</th></tr></thead><tbody id="billing-comparison"></tbody></table></div>
    <label class="form-label" for="billing-selected">Método seleccionado para el presupuesto</label><select class="form-select mb-3" id="billing-selected"><?php foreach(\App\Services\BillingForecastService::METHODS as$key=>$label): ?><option value="<?php echo $key; ?>"><?php echo $h($label); ?></option><?php endforeach; ?></select>
    </details>
    </details>
  