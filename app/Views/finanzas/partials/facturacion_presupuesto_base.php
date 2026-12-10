<h3 class="h5" tabindex="-1">1. Revisar la base y los supuestos</h3>
<p id="billing-base-summary" class="border rounded p-3"></p>
<p class="help">Comprueba el cierre del año base y la inflación antes de comparar los modelos.</p>
<?php require __DIR__.'/facturacion_exclusion_presupuesto.php'; ?>
<?php require __DIR__.'/facturacion_ajustes_presupuesto.php'; ?>
<details class="border rounded p-3 mb-3"><summary class="fw-semibold">Históricos anuales de referencia</summary><div id="billing-yearly" class="table-responsive mt-3"></div></details><details class="border rounded p-3" id="billing-assumptions-accordion"><summary class="fw-semibold">Revisar inflación y cierre del año base</summary>
    <div class="row g-3 my-2">
      <div class="col-md-4"><label class="form-label" for="billing-close-mode">Cómo completar los datos del año base</label><select class="form-select" id="billing-close-mode"><option value="manual">Manual: no estimar meses del año base</option><option value="december_only">Solo diciembre, después de diligenciar noviembre</option><option value="last_two">Noviembre y diciembre, desde los meses disponibles del año base</option></select></div>
      <div class="col-md-4"><label for="billing-close-method" class="form-label">Método para estimar el cierre de <?php echo $baseYear; ?></label><select class="form-select" id="billing-close-method"><?php foreach(\App\Services\BillingForecastService::METHODS as$key=>$label):if($key==='analyst')continue; ?><option value="<?php echo $key; ?>"><?php echo $h($label); ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label for="billing-alpha" class="form-label">Alfa de los métodos anteriores · 0,01 a 1</label><input class="form-control" type="number" id="billing-alpha" step="0.01" min="0.01" max="1" required></div>
    </div>
    <h3 class="h6 mt-4">Inflación común de todas las cuentas de ingresos</h3>
    <p class="help">Se utiliza la misma tasa por año en Facturación y en todas las cuentas de ingresos. Se administra una sola vez en Facturación; cada presupuesto conserva las tasas utilizadas cuando se guarda.</p>
    <?php if($isIncome??false): ?><a class="btn btn-outline-primary btn-sm mb-3" href="<?php echo $h($base.\App\Controllers\BillingForecastController::PATH.'?'.http_build_query(['area_id'=>$area,'base_year'=>$baseYear,'income_profile'=>$profile,'tab'=>'forecasts','step'=>'base'])); ?>">Editar inflación común en Facturación</a><?php endif; ?>
    <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Año</th><th>Inflación · %</th><th>Tipo de referencia</th><th>Fuente y observaciones</th></tr></thead><tbody id="billing-inflation-rows"></tbody></table></div>
    <?php if(!$readOnly): ?><button type="submit" name="action" value="save" class="btn btn-primary" id="billing-save-inflation" data-billing-save data-return-tab="forecasts"><?php echo ($isIncome??false)?'Guardar supuestos de esta cuenta':'Guardar inflación común y supuestos'; ?></button><?php endif; ?><span id="billing-inflation-save-status" class="small ms-2" role="status"><?php echo $expected?'Datos guardados.':'Sin guardar.'; ?></span>
    <p id="billing-inflation-summary" class="help mt-3"></p>
    <p id="billing-close-summary" class="help"></p>
    <?php if(!$readOnly): ?><button type="button" class="btn btn-outline-primary mb-3" id="billing-enter-december">Diligenciar diciembre de <?php echo $baseYear; ?></button><?php endif; ?>
    <div id="billing-closing-details" class="table-responsive"></div>
  </details>
<div class="d-flex flex-wrap gap-2 mt-4"><?php if(!$readOnly): ?><button type="button" class="btn btn-outline-primary" data-billing-recalculate>Recalcular y ver modelos</button><?php endif; ?><button type="button" class="btn btn-primary" data-forecast-go-to="models" data-help-control="true">Siguiente: comparar modelos →</button></div>