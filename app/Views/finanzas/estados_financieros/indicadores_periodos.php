<?php
$periodCurrent=(array)$indicadoresReport['period_indicators'];$periodPrevious=(array)($indicadoresCompareReport['period_indicators']??[]);
$periodPayload=['year'=>$selectedYear,'previous'=>$selectedYear-1,'month'=>$selectedMonth,'months'=>array_values($monthLabels),'indicators'=>[],'trace_pool'=>[]];
foreach($periodCurrent as$periodCode=>$periodMetric){
  if(!empty($periodMetric['validation_pending'])&&isset($goalData['catalog'][$periodCode])){
    $goalData['catalog'][$periodCode]['validation_pending']=true;$goalData['catalog'][$periodCode]['validation_reason']=$periodMetric['cut']['reason'];
  }
  unset($periodMetric['receivables_review']);
  $traceKeys=[];
  foreach($periodMetric['cut']['trace']??[]as$componentTrace){$traceKey=sha1(json_encode($componentTrace,JSON_THROW_ON_ERROR));$traceKeys[]=$traceKey;$periodPayload['trace_pool'][$traceKey]=$componentTrace;}
  $periodMetric['trace_keys']=$traceKeys;unset($periodMetric['cut']['trace']);
  foreach($periodMetric['cuts']as&$cut)unset($cut['trace']);unset($cut);
  $history=[];foreach(range($selectedYear-4,$selectedYear)as$historyYear){$historyMetric=$indicadoresReport['period_history'][$historyYear][$periodCode]??[];
    $stockOnly=$periodMetric['balance']&&!$periodMetric['flow'];
    $historyLabel=$stockOnly?($historyYear===$selectedYear?($monthLabels[$selectedMonth]??$selectedMonth):'Dic'):($historyYear===$selectedYear&&$selectedMonth<12?'Ene–'.($monthLabels[$selectedMonth]??$selectedMonth).' (parcial)':'Ene–Dic');
    $history[]=['label'=>$historyYear.' · '.$historyLabel,
      'value'=>$historyMetric['cut']['value']??null,'reason'=>$historyMetric['cut']['reason']??'Sin base histórica disponible.'];}
  $previous=$periodPrevious[$periodCode]??[];
  $previous['series']=$indicadoresReport['period_history'][$selectedYear-1][$periodCode]['series']??($previous['series']??[]);
  unset($previous['cut']['trace']);$previousCuts=$previous['cuts']??[];foreach($previousCuts as&$cut)unset($cut['trace']);unset($cut);$previous['cuts']=$previousCuts;
  $periodPayload['indicators'][$periodCode]=['current'=>$periodMetric,'previous'=>$previous,'history'=>$history];
}
?>
<section class="card shadow-sm mb-3" id="indicadores-periodos">
<div class="card-body">
<h2 class="h4">Indicadores: evolución mensual y últimos cinco años</h2>
<p>Elige un indicador. Ambas gráficas y el detalle usan la misma fórmula y las mismas fuentes reales, sin modificar saldos.</p>
<details class="border rounded p-3 mb-3"><summary class="fw-semibold">Academia: qué se promedia, qué se acumula y cómo comparar</summary>
<div class="table-responsive mt-2"><table class="table table-sm small"><thead><tr><th>Tipo</th><th>Tratamiento</th><th>Ejemplo</th></tr></thead><tbody>
<tr><td>Resultados y Balance</td><td>Resultados acumulados enero–mes y promedio de los cierres de Balance de esos mismos meses.</td><td>ROE: utilidad acumulada / (suma de patrimonios de enero–mes / meses) × 100.</td></tr>
<tr><td>Solo Balance</td><td>Saldos del mismo corte. No se suman entre meses ni se promedian automáticamente.</td><td>Razón corriente: activo corriente del corte / pasivo corriente del corte.</td></tr>
<tr><td>Solo resultados</td><td>Resultados acumulados del mismo intervalo; no se suman ni se promedian los porcentajes mensuales.</td><td>Margen neto: utilidad acumulada / ingresos acumulados × 100.</td></tr>
<tr><td>Días de cartera de arrendatarios</td><td>Promedio de la 13802001 / facturación acumulada de arrendatarios × días calendario. Seguros separados en caja.</td><td>Enero–octubre de 2026: × 304. Año completo 2026: × 365. No se usan comisiones propias.</td></tr>
<tr><td>Otros indicadores en días</td><td>Conservan su base configurada; revisar la fórmula y el parámetro mostrado.</td><td>La base comercial de 30 × meses no es la base calendario del indicador de arrendatarios.</td></tr>
</tbody></table></div>
<p class="small">Cada punto mensual es un indicador al corte: enero, enero–febrero, enero–marzo… La segunda línea corresponde al año inmediatamente anterior con la misma metodología. Para indicadores de Balance puro, cada punto muestra los saldos de ese mes.</p>
<p class="small">La serie anual muestra los últimos cinco años: enero–diciembre de los anteriores y enero–mes del año consultado. Un corte parcial no dura lo mismo que un año completo: no se presenta como cierre ni se proyecta con 12/mes. Si un año solo tiene Balance de diciembre, no permite obtener el promedio enero–diciembre: el indicador que lo requiera queda sin base.</p>
<p class="small mb-0">Los auxiliares se suman sin repetir sus padres; se conservan los signos y los ceros registrados. Un mes faltante no equivale a cero. Los parámetros de fórmulas, como una tasa para NOPAT, se identifican como supuestos configurados; no representan pagos verificados. Los tres indicadores de recaudos conservan identificada su fuente operativa, separada de la gestión financiera. Referencia conceptual: CFA Institute, Financial Ratio List.</p>
</details>
<label class="form-label" for="period-indicator-select">Indicador a consultar</label>
<select id="period-indicator-select" class="form-select mb-3"><?php foreach($periodCurrent as$code=>$metric): ?><option value="<?php echo $h($code); ?>" data-rubro="<?php echo $h($indicatorRubroByCode[$code]??''); ?>" <?php echo $code==='ROE'?'selected':''; ?>><?php echo $h($metric['name'].' · '.$code); ?></option><?php endforeach; ?></select>
<div id="period-indicator-operation" class="alert alert-light border small"></div>
<h3 class="h6">1. Mes a mes · <?php echo (int)$selectedYear; ?> frente a <?php echo (int)$selectedYear-1; ?></h3>
<p class="small">Enero a diciembre: <?php echo (int)$selectedYear; ?> se muestra hasta <?php echo $h($monthLabels[$selectedMonth]); ?> y el año anterior en los meses con base disponible. Un cierre de diciembre no reemplaza enero–noviembre.</p>
<div style="height:330px" class="mb-3"><canvas id="period-indicator-monthly" role="img" aria-label="Evolución mensual del indicador elegido frente al año anterior"></canvas></div>
<section id="indicator-how-going" class="border rounded p-3 mb-3" aria-label="Diagnóstico de cómo vamos" aria-live="polite"><h3 class="h5">Cómo vamos</h3><div id="indicator-how-going-cards">Consultando meta y datos comparables…</div></section>
<details class="border rounded p-3 mb-3"><summary>Ver los valores mensuales y sus bases de cálculo</summary><div id="period-indicator-month-table" class="table-responsive mt-2"></div></details>
<section class="border rounded p-3 mb-3" aria-label="Avance del indicador frente al objetivo"><div class="d-flex justify-content-between flex-wrap gap-2"><h3 class="h6">Cómo vamos frente al objetivo</h3><a id="indicator-goal-config-link" class="btn btn-outline-primary btn-sm" href="<?php echo $h($url('finanzas/indicadores').'?'.http_build_query(['view'=>'hoja','config_tab'=>'metas','area_id'=>$selectedAreaId,'anio'=>$selectedYear,'mes'=>$selectedMonth,'income_profile'=>$selectedIncomeProfile])); ?>">Ajustar en Configuración</a></div><details class="my-2"><summary>Ver el criterio y la lectura completa del objetivo</summary><div id="indicator-goal-status" class="mt-2 small" role="status">Consultando objetivos guardados…</div></details><details><summary>Ver avance mensual e historial del objetivo</summary><div id="indicator-goal-tracking-table" class="table-responsive mt-2"></div><div id="indicator-goal-tracking-history" class="small"></div></details></section>
<script id="indicator-goals-tracking-data" type="application/json"><?php echo json_encode($goalData,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE); ?></script>
<h3 class="h6">2. Serie anual · últimos cinco años</h3>
<p class="small">Para resultados y promedios, los años anteriores usan enero–diciembre y el año consultado enero–<?php echo $h($monthLabels[$selectedMonth]); ?>. Para indicadores de saldos se compara diciembre anterior con el corte seleccionado. Los puntos sin base quedan vacíos; no se unen a través de faltantes.</p>
<div style="height:310px" class="mb-3"><canvas id="period-indicator-yearly" role="img" aria-label="Serie anual del indicador elegido en los últimos cinco años"></canvas></div>
<div id="period-indicator-year-table" class="table-responsive small"></div>
<section class="border rounded p-3 my-3" aria-label="Cierre anual y avance a la meta">
<h3 class="h6">Diciembre anterior, corte actual y objetivo de cierre</h3>
<p class="small">Diciembre es un cierre completo; el corte actual puede ser parcial. La meta es un objetivo, no una proyección ni un dato realizado. Se conservan los planes guardados; las propuestas y referencias sin plan se identifican como tales.</p>
<div id="indicator-annual-goal-status" role="status"></div>
<details class="mt-3"><summary class="fw-semibold">Ver diciembre, corte y brecha de todos los indicadores del grupo</summary><div id="indicator-group-goal-table" class="table-responsive small mt-2"></div></details>
</section>
<details class="border rounded p-3"><summary class="fw-semibold">Origen de las cifras del corte actual: meses, cuentas y signos</summary><div id="period-indicator-trace" class="mt-3 small"></div></details>
</div>
<script id="period-indicator-data" type="application/json"><?php echo json_encode($periodPayload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP); ?></script>
</section>
