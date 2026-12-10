<section class="panel" data-billing-panel="forecasts" id="billing-forecasts" role="tabpanel" aria-labelledby="billing-tab-forecasts" hidden>
<h2 class="h5">Preparar el presupuesto de <?php echo $subject??'facturación'; ?> <?php echo $targetYear; ?></h2>
<section class="border rounded p-3 mb-3" aria-label="Meta del analista"><div class="row g-3 align-items-end">    <div class="col-md-6"><label for="billing-growth" class="form-label">Crecimiento del analista · %</label><div class="d-flex gap-2"><input class="form-control" type="text" inputmode="decimal" id="billing-growth" required aria-describedby="billing-growth-hint"><?php if(!$readOnly): ?><button type="button" class="btn btn-outline-primary" id="billing-apply-growth">Aplicar porcentaje</button><?php endif; ?></div><small id="billing-growth-hint" class="text-muted">Meta nominal de esta cuenta. No se suma nuevamente la inflación. Aplica el porcentaje y guarda la meta.</small></div>
<div class="col-md-6"><?php if(!$readOnly): ?><button class="btn btn-primary" type="submit" name="action" value="save" data-billing-save data-return-tab="forecasts">Guardar meta del analista</button><?php endif; ?></div></div></section>
<details class="border rounded p-3 mb-3"><summary>Calcular el porcentaje desde una meta anual en pesos</summary>
<p class="help mt-2">Ingresa el ingreso anual que necesita esta cuenta. Porcentaje = (meta anual ÷ ingreso del año base − 1) × 100. El botón lleva ese porcentaje a la meta del analista; revisa y guarda el presupuesto en el paso 4.</p>
<label for="billing-annual-goal" class="form-label">Meta anual de ingresos · COP</label><div class="d-flex gap-2"><input id="billing-annual-goal" class="form-control" type="text" inputmode="decimal" aria-describedby="billing-annual-goal-help"><button type="button" id="billing-apply-annual-goal" class="btn btn-outline-primary">Usar valor anual</button></div>
<small id="billing-annual-goal-help" class="text-muted">Para cubrir un funcionario, toma de nómina su costo completo de los doce meses: salario, auxilio, aportes patronales, prestaciones, capacitación y dotación. Los descuentos del trabajador no son un costo adicional. Esta ayuda no vincula ni modifica la nómina. Un aumento del 500 % equivale a seis veces el ingreso del año base.</small></details>
<p id="billing-adjustment-notice" class="alert alert-info" hidden></p>
<p class="help">Sigue los cuatro pasos. Puedes volver a cualquiera para revisar la propuesta.</p>
<nav class="d-flex flex-wrap gap-2 mb-4" role="tablist" aria-label="Pasos del presupuesto" id="billing-forecast-steps"><?php foreach(['base'=>'1. Base y supuestos','models'=>'2. Comparar modelos','target'=>'3. Meta y plan comercial','review'=>'4. Estacionalidad y guardado']as$key=>$label): ?><button type="button" role="tab" class="btn btn-outline-primary" id="forecast-step-<?php echo $key; ?>" data-forecast-step="<?php echo $key; ?>" aria-controls="forecast-panel-<?php echo $key; ?>" aria-selected="false"><?php echo $label; ?></button><?php endforeach; ?></nav>
<section class="forecast-flow-panel" id="forecast-panel-base" data-forecast-step-panel="base" role="tabpanel" aria-labelledby="forecast-step-base"><?php require __DIR__.'/facturacion_presupuesto_base.php'; ?></section>
<section class="forecast-flow-panel" id="forecast-panel-models" data-forecast-step-panel="models" role="tabpanel" aria-labelledby="forecast-step-models" hidden>
<h3 class="h5" tabindex="-1">2. Comparar modelos y revisar el pronóstico</h3>
<div id="billing-comparison-accordion"><?php require __DIR__.'/facturacion_modelos_avanzados.php'; ?></div>
<?php require __DIR__.'/facturacion_modelos_anteriores.php'; ?>
<div class="d-flex gap-2 mt-4"><button type="button" class="btn btn-outline-primary" data-forecast-go-to="base" data-help-control="true">← Base y supuestos</button><button type="button" class="btn btn-primary" data-forecast-go-to="target" data-help-control="true">Siguiente: definir la meta →</button></div>
</section>
<section class="forecast-flow-panel" id="forecast-panel-target" data-forecast-step-panel="target" role="tabpanel" aria-labelledby="forecast-step-target" hidden>
<h3 class="h5" tabindex="-1">3. Definir la meta y el plan comercial</h3><p id="billing-growth-summary" class="mb-3"></p>
  <div id="billing-target-gap" class="border rounded p-3 mb-4" aria-live="polite"></div>
  <div id="billing-scenarios" class="table-responsive"></div>
<div class="d-flex gap-2 mt-4"><button type="button" class="btn btn-outline-primary" data-forecast-go-to="models" data-help-control="true">← Comparar modelos</button><button type="button" class="btn btn-primary" data-forecast-go-to="review" data-help-control="true">Siguiente: estacionalidad y guardado →</button></div>
</section>
<section class="forecast-flow-panel" id="forecast-panel-review" data-forecast-step-panel="review" role="tabpanel" aria-labelledby="forecast-step-review" hidden><?php require __DIR__.'/facturacion_presupuesto_revision.php'; ?></section>
</section>