<div id="billing-advanced" class="mt-3">
  <p class="help">Comparar no cambia el presupuesto seleccionado. La meta del analista se conserva hasta guardar explícitamente una decisión diferente.</p>
  <p id="billing-advanced-sample" class="help"></p>
  <p id="billing-advanced-winner" class="fw-semibold"></p>
  <p id="billing-advanced-benchmark" class="help"></p>
  <div class="table-responsive"><table class="table table-sm comparison"><thead><tr><th>Modelo</th><th>Pronóstico anual · COP</th><th>Crecimiento nominal</th><th>Crecimiento real</th><th>Brecha a la meta · COP</th><th>Error típico del total de 12 meses · COP</th><th>Error típico de un mes · COP</th><th>Sesgo histórico anual · COP (real − pronóstico)</th></tr></thead><tbody id="billing-advanced-comparison"></tbody></table></div>
  <p class="help" id="billing-advanced-target-explanation"></p>
  <p class="help">Sesgo positivo: el modelo subestimó los ingresos en esas pruebas. Sesgo negativo: los sobrestimó. El sesgo no se aplica como ajuste automático al pronóstico.</p>
  <p class="help"><strong>Probabilidad de alcanzar la meta: no validada con la historia disponible.</strong> El menor error histórico no implica una mayor probabilidad de cumplimiento. En cada modelo puedes abrir «Sensibilidad a errores históricos»: sus casos favorables dependen del sesgo de ese modelo y no son una probabilidad de éxito.</p>
  <div id="billing-advanced-tabs" class="d-flex flex-wrap gap-2 mb-3" role="tablist" aria-label="Cuatro modelos evaluados"></div>
  <div id="billing-advanced-detail" role="tabpanel" class="border rounded p-3 mb-3"></div>
  <button type="button" class="btn btn-link" id="billing-advanced-academy">Consultar fórmulas, alcance y probabilidad en Academia</button>
</div>
