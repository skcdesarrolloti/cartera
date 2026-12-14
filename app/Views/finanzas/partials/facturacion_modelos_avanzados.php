<div id="billing-advanced" class="mt-3">
  <p class="help">Comparar no cambia el presupuesto seleccionado. La meta del analista se conserva hasta guardar explícitamente una decisión diferente.</p>
  <p id="billing-advanced-winner" class="fw-semibold"></p>
  <div class="table-responsive"><table class="table table-sm comparison"><thead><tr><th>Modelo</th><th>Pronóstico anual · COP</th><th>Crecimiento nominal</th><th>Crecimiento real</th><th>Brecha actual a la meta · COP</th><th>Error típico del total de 12 meses · COP</th><th>Error típico de un mes · COP</th><th>Sesgo de pruebas pasadas · COP (real − pronóstico)</th></tr></thead><tbody id="billing-advanced-comparison"></tbody></table></div>
  <p class="help" id="billing-advanced-target-explanation"></p>
  <details class="mb-3"><summary>Base y controles de evaluación</summary><p id="billing-advanced-sample" class="help mt-2"></p><p id="billing-advanced-benchmark" class="help"></p><p class="help">Sesgo positivo: el modelo subestimó los ingresos en esas pruebas. Sesgo negativo: los sobrestimó. El sesgo no se aplica como ajuste automático al pronóstico. La brecha se revisa también en el paso 3, «Meta y plan comercial».</p></details>
  <details class="mb-3"><summary>Probabilidad teórica de SARIMA y sus límites</summary><div id="billing-sarima-conditional" class="border rounded p-3 mt-2" aria-live="polite"></div><p class="help">El menor error histórico no implica una mayor probabilidad de cumplimiento. Las sensibilidades a errores pasados y la estimación teórica son cálculos distintos.</p></details>
  <?php if(!$isIncome): ?><details class="mb-3"><summary>Comparar metas del 12 %, 13 %, 14 % y 15 % · simulación</summary><div id="billing-growth-risk" class="border rounded p-3 mt-2" aria-live="polite"></div></details><?php endif; ?>
  <div id="billing-advanced-tabs" class="d-flex flex-wrap gap-2 mb-3" role="tablist" aria-label="Cuatro modelos evaluados"></div>
  <div id="billing-advanced-detail" role="tabpanel" class="border rounded p-3 mb-3"></div>
  <button type="button" class="btn btn-link" id="billing-advanced-academy">Consultar fórmulas, alcance y probabilidad en Academia</button>
</div>
