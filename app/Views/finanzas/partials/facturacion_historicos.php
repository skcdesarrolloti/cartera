<section class="panel" data-billing-panel="history" id="billing-history" role="tabpanel" aria-labelledby="billing-tab-history">
  <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <h2 class="h5 mb-0">Históricos mensuales · COP</h2>
    <a href="<?php echo $h($base.($isIncome?'/finanzas/analisis/cuentas?':'/finanzas/subidas/otros-indicadores-mensual?').http_build_query(['area_id'=>$area,'anio'=>$baseYear]+($isIncome?['tipo'=>'ingresos']:[]))); ?>">Ir a carga de datos de Gestión Financiera</a>
  </div>
  <p class="help" id="billing-source-notice"></p>
  <?php if(!$readOnly): ?><button type="button" id="billing-monthly-source" class="btn btn-outline-primary mb-3">Actualizar desde los datos cargados</button><div id="billing-monthly-preview" class="mb-3" hidden></div><?php endif; ?>
  <?php if(!$readOnly&&($plan['records'][sprintf('%04d-12',$baseYear)]['value']===null||$plan['records'][sprintf('%04d-12',$baseYear)]['kind']==='estimate')): ?><div class="d-flex align-items-center gap-3 flex-wrap mb-3"><button type="button" class="btn btn-primary" data-billing-enter-december>Ingresar diciembre estimado de <?php echo $baseYear; ?></button><span class="help" id="billing-december-help">Digita tu estimación y su observación; luego pulsa Guardar históricos y supuestos.</span></div><?php endif; ?>
  <p class="help">Cada mes conserva un solo valor: al actualizar desde los datos cargados, el real de diciembre sustituye el estimado; no se suman. Revisa la propuesta y guarda los históricos. Repetir la misma carga no agrega otro diciembre. El presupuesto ya adoptado conserva su versión hasta recalcularlo y guardarlo expresamente.</p>
  <div class="year-cards mb-3" id="billing-coverage"></div>
  <label class="form-label" for="billing-history-year">Año histórico a consultar</label><select class="form-select mb-3" id="billing-history-year"><?php for($y=$baseYear-4;$y<=$baseYear;$y++): ?><option value="<?php echo $y; ?>" <?php if($y===$baseYear)echo 'selected'; ?>><?php echo $y; ?></option><?php endfor; ?></select>
  <div class="table-responsive"><table class="table forecast-table"><thead><tr><th>Mes</th><th id="billing-value-heading">Facturación del mes · COP</th><th>Tipo de dato</th><th>Origen / observaciones</th></tr></thead><tbody id="billing-history-rows"></tbody></table></div>
<?php if(!$readOnly): ?><button class="btn btn-primary mt-3" type="submit" name="action" value="save" data-billing-save data-return-tab="history">Guardar históricos y supuestos</button><?php endif; ?>
</section>
