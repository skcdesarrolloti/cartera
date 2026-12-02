<?php
$fcTrend=(array)($flujoCajaReport['trend_analysis']??[]);
$fcTrendYear=(int)($fcTrend['year']??$selectedYear??0);$fcTrendCut=(int)($fcTrend['cut']??$selectedMonth??0);
$fcTrendMonths=[1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'];
$fcTrendGet=static fn(array $point,string $key):?float=>!empty($point['available'])&&isset($point[$key])?(float)$point[$key]:null;
$fcReadingService=new \App\Services\CashFlowDiagnosticService();
$fcAnnualSameCount=count(array_filter((array)($fcTrend['annual']??[]),static fn($p)=>!empty($p['available'])));
$fcAnnualFullCount=count(array_filter((array)($fcTrend['annual_full']??[]),static fn($p)=>!empty($p['available'])));
$fcAnnualDefault=$fcAnnualSameCount<2&&$fcAnnualFullCount>=2?'annual_full':'annual';
$fcAnnualEnd=$fcAnnualDefault==='annual_full'?'Dic':($fcTrendMonths[$fcTrendCut]??'corte');
?>
<section class="card shadow-sm mb-3" id="fc-diagnostico-tendencia"><div class="card-body">
<h2 class="h4">¿Qué nos dice el flujo y qué decisiones ayuda a tomar?</h2>
<p>El objetivo es conocer si la operación sostiene los pagos y las inversiones, o si depende de financiación y obligaciones pendientes. La conciliación es el control de las cifras; no es el diagnóstico de la empresa.</p>
<div class="alert alert-warning small"><strong>Lectura provisional:</strong> este flujo se reconstruye con saldos y PYG. Aún falta separar recursos propios, de terceros y anticipos, y verificar los cobros y pagos reales. No se presenta como caja propia disponible ni como autorización de reparto.</div>
<div class="row g-3 mb-3">
<div class="col-md-4"><label for="fc-trend-method" class="form-label">Método a analizar</label><select class="form-select" id="fc-trend-method"><option value="indirecto">Indirecto · utilidad y ajustes</option><option value="directo">Directo aproximado · reconstrucción</option></select></div>
<div class="col-md-4"><label for="fc-trend-metric" class="form-label">Qué quieres seguir</label><select class="form-select" id="fc-trend-metric"><option value="operation">Operación · generación o consumo</option><option value="net">Flujo neto · operación + inversión + financiación</option><option value="investment">Inversión · usos y recuperaciones estimados</option><option value="financing">Financiación · deuda, aportes y distribuciones</option><option value="cash">Cambio del efectivo según saldos</option><option value="gap">Diferencia pendiente · control de fuentes</option></select></div>
<div class="col-md-4"><label for="fc-trend-mode" class="form-label">Serie dentro del año</label><select class="form-select" id="fc-trend-mode"><option value="monthly">Valor de cada mes</option><option value="accumulated">Acumulado enero–mes</option></select></div>
</div>
<p class="small text-muted">Estos selectores solo cambian la lectura y las gráficas; no guardan datos. El año, mes y perfil se eligen en el filtro principal. Las tendencias nuevas usan saldos reales; si falta una base o un resultado, dejan un hueco y explican el motivo. No recurren al presupuesto.</p>
<?php foreach(['indirecto','directo']as$fcReadingMethod):$fcReading=$fcReadingService->build((array)$flujoCajaReport,$fcReadingMethod); ?>
<div data-fc-reading="<?php echo $fcReadingMethod; ?>" <?php echo $fcReadingMethod==='directo'?'hidden':''; ?>>
<h3 class="h6">Diagnóstico del corte · <?php echo $fcReadingMethod==='indirecto'?'indirecto':'directo aproximado'; ?> · <?php echo $h($flujoPeriodoCompararLabel.' → '.$flujoPeriodoActualLabel); ?></h3>
<div class="row g-3 mb-3"><?php foreach($fcReading['cards']as$fcCard): ?><div class="col-lg-4"><div class="border rounded p-3 h-100"><h4 class="h6"><?php echo $h($fcCard['title']); ?></h4><p class="small mb-0"><?php echo $h($fcCard['text']); ?></p></div></div><?php endforeach; ?></div>
<details class="border rounded p-3 mb-3"><summary class="fw-semibold">Qué revisar y qué hacer ahora</summary><div class="table-responsive mt-2"><table class="table table-sm small"><thead><tr><th>Prioridad</th><th>Acción que permite avanzar</th></tr></thead><tbody><?php foreach($fcReading['actions']as$fcAction): ?><tr><th><?php echo $h($fcAction['priority']); ?></th><td><?php echo $h($fcAction['action']); ?></td></tr><?php endforeach; ?></tbody></table></div></details>
</div><?php endforeach; ?>
<details class="border rounded p-3 mb-3"><summary class="fw-semibold">Si da negativo, ¿qué significa en cada caso?</summary>
<div class="table-responsive mt-2"><table class="table table-sm small"><thead><tr><th>Resultado negativo</th><th>Qué significa</th><th>Decisión que ayuda a estudiar</th></tr></thead><tbody>
<tr><th>Operación</th><td>La reconstrucción estima que la actividad y sus movimientos de capital de trabajo consumen efectivo. Puede coexistir con utilidad contable.</td><td>Revisar cartera, recobros, anticipos y vencimientos; confirmar cómo se cubre el consumo y si se repite.</td></tr>
<tr><th>Inversión</th><td>Uso estimado de recursos en activos. No es malo por sí solo.</td><td>Verificar pago, necesidad, retorno esperado y fuente de financiación de la inversión.</td></tr>
<tr><th>Financiación</th><td>Salida neta estimada por deuda, aportes o distribuciones según las cuentas del modelo. No equivale a pérdida.</td><td>Verificar amortizaciones y otros movimientos; contrastar con calendario de pagos y liquidez propia.</td></tr>
<tr><th>Flujo neto</th><td>Los tres componentes calculados consumen efectivo en conjunto. Puede suceder con operación positiva si la inversión y los pagos de deuda son mayores.</td><td>Explicar la fuente que cubre ese uso y comprobar el saldo y los pagos próximos.</td></tr>
<tr><th>Conciliación</th><td>El flujo calculado supera el cambio observado del efectivo. Es una diferencia de comprobación, no una salida adicional ni una pérdida demostrada.</td><td>Revisar fuentes, cortes y partidas sin efectivo. No hacer un ajuste para forzar el cuadre.</td></tr>
</tbody></table></div></details>
<div class="alert alert-light border small" id="fc-trend-explanation" role="status" aria-live="polite">Operación: sigue la generación o el consumo estimado de efectivo. Un resultado positivo no prueba que todo sea dinero propio; revisa cartera, obligaciones y recursos de terceros.</div>
<h3 class="h5" id="fc-trend-monthly-title">Evolución mensual · <?php echo $fcTrendYear; ?> frente a <?php echo $fcTrendYear-1; ?></h3>
<p class="small">Mismo perfil y mismos meses hasta <?php echo $h($fcTrendMonths[$fcTrendCut]??'el corte'); ?>. Cada valor mensual compara el cierre de ese mes con el anterior. El acumulado usa diciembre previo, el cierre del mes y el PYG de enero hasta ese mes; no suma saldos contables. El modo técnico de comparación del corte no cambia estas definiciones de las gráficas.</p>
<div style="position:relative;height:340px"><canvas id="fc-trend-monthly" role="img" aria-label="Tendencia mensual del flujo frente al año anterior"></canvas></div>
<p class="small mt-2" id="fc-trend-comparison" role="status"></p>
<div class="alert alert-light border small" id="fc-trend-business-reading" role="status">La lectura de la tendencia requiere meses comparables y sus diferencias de conciliación; no basta con que una línea suba.</div>
<details class="border rounded p-3 mb-3"><summary class="fw-semibold">Valores mensuales y motivos de puntos sin información</summary><div class="table-responsive mt-2"><table class="table table-sm small"><thead><tr><th>Mes</th><th><?php echo $fcTrendYear-1; ?></th><th><?php echo $fcTrendYear; ?></th><th>Diferencia en COP</th><th>Disponibilidad</th></tr></thead><tbody id="fc-trend-monthly-rows">
<?php for($fcTM=1;$fcTM<=max(0,min(12,$fcTrendCut));$fcTM++):$fcPA=(array)($fcTrend['monthly'][$fcTrendYear][$fcTM]??[]);$fcPP=(array)($fcTrend['monthly'][$fcTrendYear-1][$fcTM]??[]);$fcVA=$fcTrendGet($fcPA,'flujo_operacion_indirecto');$fcVP=$fcTrendGet($fcPP,'flujo_operacion_indirecto'); ?>
<tr><th><?php echo $h($fcTrendMonths[$fcTM]); ?></th><td><?php echo $flowShow($fcVP); ?></td><td><?php echo $flowShow($fcVA); ?></td><td><?php echo $flowShow($fcVA!==null&&$fcVP!==null?$fcVA-$fcVP:null); ?></td><td><?php echo $h(($fcPA['reason']??'Sin datos').' / '.($fcPP['reason']??'Sin datos')); ?></td></tr>
<?php endfor; ?></tbody></table></div></details>
<h3 class="h5" id="fc-trend-annual-title">Acumulado por año · enero–<?php echo $h($fcAnnualEnd); ?></h3>
<label for="fc-trend-annual-basis" class="form-label small">Período del histórico anual</label><select class="form-select mb-2" id="fc-trend-annual-basis"><option value="annual" <?php echo $fcAnnualDefault==='annual'?'selected':''; ?>>Mismo corte · enero–<?php echo $h($fcTrendMonths[$fcTrendCut]??'corte'); ?> de cada año</option><option value="annual_full" <?php echo $fcAnnualDefault==='annual_full'?'selected':''; ?>>Ejercicios completos · enero–diciembre</option></select>
<p class="small" id="fc-trend-annual-note">Cada barra usa el mismo mes de cierre. Octubre se compara con enero–octubre de los otros años, sin enfrentar un año parcial a doce meses. Si falta el PYG de algún mes o la base del balance, ese año queda sin valor. Los balances anuales registrados pueden suministrar diciembre y se identifican en la tabla; no reemplazan un corte de octubre ausente.</p>
<div style="position:relative;height:320px"><canvas id="fc-trend-annual" role="img" aria-label="Acumulados del flujo comparables por año"></canvas></div>
<p class="small mt-2" id="fc-trend-quality">Las gráficas muestran estimaciones y conservan las diferencias de conciliación. No convierten una serie pendiente de verificar en un flujo bancario certificado.</p>
<details class="border rounded p-3"><summary class="fw-semibold">Valores de los acumulados y comparabilidad</summary><div class="table-responsive mt-2"><table class="table table-sm small"><thead><tr><th>Año</th><th>Acumulado al mismo mes</th><th>Disponibilidad</th></tr></thead><tbody id="fc-trend-annual-rows">
<?php foreach((array)($fcTrend[$fcAnnualDefault]??[])as$fcTY=>$fcPoint): ?><tr><th><?php echo (int)$fcTY; ?></th><td><?php echo $flowShow($fcTrendGet($fcPoint,'flujo_operacion_indirecto')); ?></td><td><?php echo $h($fcPoint['reason']??'Sin datos'); ?></td></tr><?php endforeach; ?>
</tbody></table></div></details>
<p class="small text-muted mt-3 mb-0">Referencia conceptual: <a href="https://www.ifrs.org/issued-standards/list-of-standards/ias-7-statement-of-cash-flows.html/" target="_blank" rel="noopener">IAS 7 · finalidad y componentes del flujo de efectivo</a>. La lectura del aplicativo es provisional y debe contrastarse con su marco contable y los soportes reales.</p>
</div></section>
<script type="application/json" id="fc-trend-data"><?php echo json_encode($fcTrend,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR); ?></script>
<script><?php readfile(__DIR__.'/flujo_tendencia.js'); ?></script>
