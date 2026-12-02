<?php
$fcMetric=static function(string $key)use($flujoCajaMetrics):?float{$v=$flujoCajaMetrics[$key]??null;return is_numeric($v)&&is_finite((float)$v)?(float)$v:null;};
$fcSection=static function(string $label):array{
 if(str_contains($label,'Flujo neto del periodo')||str_contains($label,'Variacion real')||str_contains($label,'Diferencia'))return ['reconciliation','Comprobación del flujo y el efectivo'];
 if(str_contains($label,'deuda financiera')||str_contains($label,'Aportes')||str_contains($label,'Dividendos')||str_contains($label,'financiacion'))return ['financing','Financiación'];
 if(str_contains($label,'activos (15-19')||str_contains($label,'inversion'))return ['investment','Inversión'];
 return ['operation','Operación'];
};
$fcSource=static function(string $label):string{
 if(str_contains($label,'Utilidad neta'))return 'PYG: resultado del período seleccionado.';
 if(str_starts_with($label,'Mas: depreciacion'))return 'PYG: depreciación del período, partida sin pago.';
 if(str_contains($label,'cuentas por cobrar'))return 'Balance: variación del grupo 13; aquí se resta.';
 if(str_contains($label,'inventarios'))return 'Balance: variación del grupo 14; aquí se resta.';
 if(str_contains($label,'cuentas por pagar'))return 'Balance: variación de 22/23/24/25/26/28; aquí se suma una sola vez.';
 if(str_contains($label,'Cobros'))return 'Estimación: ingresos operacionales y no operacionales menos variación de cartera.';
 if(str_contains($label,'Pagos operativos'))return 'Pagos estimados = gastos operacionales + no operacionales − depreciación + variación de inventarios − variación de cuentas por pagar. La fila muestra su efecto en caja con signo contrario; no son pagos bancarios verificados.';
 if(str_contains($label,'impuesto'))return 'Impuesto registrado en el PYG, incluido cero. No se estima el 35 % ni se certifica el pago: falta verificar bancos y obligaciones tributarias.';
 if(str_contains($label,'inversion')||str_contains($label,'activos'))return 'Estimación por cambio de activos 15–19, excluyendo 1592; requiere soportes de pago/venta.';
 if(str_contains($label,'deuda financiera'))return 'Balance: cambio del grupo 21; no sustituye el detalle de desembolsos y amortización.';
 if(str_contains($label,'Aportes'))return 'Balance: cambio de 31/32; verificar que corresponda a aportes cobrados.';
 if(str_contains($label,'Dividendos'))return 'Aumento positivo del grupo 35, como salida estimada; decretado no equivale a pagado.';
 if(str_contains($label,'Variacion real'))return 'Efectivo de cierre menos efectivo de apertura del grupo 11.';
 if(str_contains($label,'Diferencia'))return 'Cambio de efectivo menos suma de operación, inversión y financiación; no es un ajuste.';
 return 'Suma algebraica de los componentes correspondientes; abre el cálculo para ver sus valores.';
};
?>
<div class="card shadow-sm mb-3"><div class="card-body">
<h2 class="h5">Resultado por método: cómo se forma cada cifra</h2>
<p class="small">Cortes usados: <?php echo $h($flujoPeriodoCompararLabel); ?> → <?php echo $h($flujoPeriodoActualLabel); ?>. Perfil <?php echo $h(strtoupper($selectedIncomeProfile)); ?>. Modo: <?php echo $h($flujoCompareModeLabel); ?>. El directo se presenta como diagnóstico estimado; mostrar ambos no cambia la parametrización ni certifica un estado formal.</p>
<p class="small"><strong>Los balances se consultan, no se cambian.</strong> Sus saldos permiten estimar el cambio en cartera y obligaciones. Las correcciones de este método actúan sobre la fórmula del flujo; no alteran saldos, patrimonio, categorías ni el cierre aprobado.</p>
<?php if (array_key_exists('pago_impuesto_verificado', $flujoCajaSummary) && !$flujoCajaSummary['pago_impuesto_verificado']): ?>
<div class="alert alert-warning small"><strong>Pago de impuestos pendiente de verificar.</strong> El modelo usa como referencia el impuesto del PYG: <?php echo $flowShow($flowRead('impuesto_usado')); ?>. Si aparece cero, no significa que no hubo pagos. Se requiere contrastar bancos y obligaciones tributarias. No se calcula un impuesto supuesto del 35 %.</div>
<?php endif; ?>
<?php foreach (['indirecto'=>'Método indirecto · utilidad y ajustes','directo'=>'Método directo aproximado · cobros y pagos reconstruidos'] as $fcMethod=>$fcTitle): ?>
<details class="border rounded p-3 mb-3">
<summary class="fw-semibold"><?php echo $h($fcTitle); ?></summary>
<div class="table-responsive mt-3"><table class="table table-sm small align-middle"><thead><tr><th>Concepto</th><th class="text-end">Importe</th><th>Origen y cálculo</th></tr></thead><tbody>
<?php $fcPreviousSection=null; foreach (($fcMethod==='directo'?$flujoCajaDirectoRows:$flujoCajaIndirectoRows) as $fcRow):
$fcLabel=(string)($fcRow['linea']??'');
if(str_starts_with($fcLabel,'Ajuste de conciliacion')||str_starts_with($fcLabel,'Flujo neto conciliado'))continue;
$fcValue=isset($fcRow['valor'])&&is_numeric($fcRow['valor'])?(float)$fcRow['valor']:null;
[$fcSectionCode,$fcSectionTitle]=$fcSection($fcLabel);
if($fcPreviousSection!==$fcSectionCode): $fcPreviousSection=$fcSectionCode; ?>
<tr class="fc-section-title fc-<?php echo $fcSectionCode; ?>"><th colspan="3"><?php echo $h($fcSectionTitle); ?></th></tr>
<?php endif; ?>
<tr class="fc-category fc-<?php echo $fcSectionCode; ?> <?php echo !empty($fcRow['strong'])?'fw-semibold':''; ?>"><th><?php echo $h($fcLabel==='Variacion real de efectivo (segun balance)'?'Cambio del efectivo entre cortes · no es el saldo de caja':($fcLabel==='Diferencia de conciliacion'?'Diferencia pendiente de explicar · con signo':$fcLabel)); ?></th><td class="text-end"><?php echo $flowShow($fcValue); ?></td><td><?php echo $h($fcSource($fcLabel)); ?><?php require __DIR__ . '/flujo_trazabilidad_linea.php'; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php
$fcMethodTotal=$flowRead('flujo_neto_'.$fcMethod);
$fcMethodGap=$flowRead('conciliacion_'.($fcMethod==='directo'?'directa':'indirecta'));
?>
<div class="alert alert-light border small">
<strong>Cómo leer esta conciliación</strong>
<p class="mb-1">El efectivo cambió <?php echo $flowShow($flowChange); ?> entre los cortes. Este método explica <?php echo $flowShow($fcMethodTotal); ?> mediante Operación + Inversión + Financiación. Son cambios del período; ninguno de esos dos importes es el saldo final de caja.</p>
<p class="mb-1"><strong>Diferencia pendiente = cambio observado − flujo calculado:</strong> <?php echo $flowShow($flowChange); ?> − (<?php echo $flowShow($fcMethodTotal); ?>) = <strong><?php echo $flowShow($fcMethodGap); ?></strong>.</p>
<p class="mb-1"><?php if($fcMethodGap===null): ?>Faltan datos para interpretar la diferencia.<?php elseif(abs($fcMethodGap)<=0.01): ?>Las cifras coinciden aritméticamente; aún deben verificarse los soportes.<?php elseif($fcMethodGap>0): ?>El balance muestra un cambio de efectivo mayor que el explicado por este método. Falta identificar qué partidas explican esa diferencia.<?php else: ?>Este método calcula un cambio de efectivo mayor que el observado en el balance. Falta identificar qué partidas explican esa diferencia.<?php endif; ?> El signo de la diferencia no demuestra una pérdida ni un pago de más.</p>
<p class="mb-0">En los totales de Operación, Inversión y Financiación, <strong>positivo = generación neta estimada; negativo = uso neto estimado</strong>. Los colores identifican la actividad, no si el resultado es bueno o malo. Los ajustes del método indirecto no son cobros o pagos individuales.</p>
</div>
<p class="small mb-0">Se conserva la diferencia pendiente. No se añade una partida para hacer coincidir artificialmente el flujo con el efectivo.</p>
</details>
<?php endforeach; ?>
</div></div>
<details class="card shadow-sm mb-3"><summary class="p-3 fw-semibold">Composición del corte · gráficas de ambos métodos</summary><div class="card-body">
<p class="small">Cada gráfica compara operación, inversión y financiación con el cambio observado del efectivo. Son importes del intervalo consultado, no saldos acumulados entre meses. La tabla conserva la referencia si no carga la gráfica.</p>
<?php foreach (['indirecto'=>'Método indirecto','directo'=>'Método directo aproximado'] as $method=>$title): ?><h3 class="h6 mt-3"><?php echo $h($title); ?></h3><div style="position:relative;height:300px;min-height:300px"><canvas id="fc-<?php echo $method; ?>-chart" aria-label="<?php echo $h($title); ?>" role="img"></canvas></div><?php endforeach; ?>
<div class="table-responsive mt-3"><table class="table table-sm small"><thead><tr><th>Comprobación</th><th class="text-end">Indirecto</th><th class="text-end">Directo aproximado</th></tr></thead><tbody>
<?php foreach (['flujo_operacion_'=>'Operación','flujo_neto_'=>'Suma de los tres componentes','conciliacion_'=>'Diferencia pendiente'] as $prefix=>$label): ?><tr><th><?php echo $h($label); ?></th><?php foreach(['indirecto','directo'] as $method): ?><td class="text-end"><?php echo $flowShow($flowRead($prefix.($prefix==='conciliacion_'?($method==='directo'?'directa':'indirecta'):$method))); ?></td><?php endforeach; ?></tr><?php endforeach; ?>
<tr><th>Cambio observado del efectivo</th><td class="text-end" colspan="2"><?php echo $flowShow($flowChange); ?></td></tr></tbody></table></div>
</div></details>
<?php if (array_key_exists('control_balance_comparar', $flujoCajaSummary)): ?>
<details class="card shadow-sm mb-3" open><summary class="p-3 fw-semibold">Diferencias de origen que siguen pendientes · sin ajustar cuentas</summary><div class="card-body pt-0">
<p class="small">Estas comprobaciones describen las fuentes que usa este lector del flujo. Una diferencia requiere contrastar el cierre y sus auxiliares; no es una instrucción para cambiar el balance ni demuestra que se haya dañado el cierre aprobado.</p>
<div class="table-responsive"><table class="table table-sm small"><thead><tr><th>Comprobación</th><th class="text-end">Diferencia con signo</th></tr></thead><tbody>
<?php foreach(['control_balance_comparar'=>'Activo − Pasivo − Patrimonio · apertura usada por el flujo','control_balance_actual'=>'Activo − Pasivo − Patrimonio · cierre usado por el flujo','diferencia_patrimonio_resultado'=>'Cambio del patrimonio menos resultado del PYG del intervalo','diferencia_depreciacion_fuentes'=>'Cambio de depreciación acumulada en magnitud menos depreciación del PYG'] as $key=>$label): ?>
<tr><th><?php echo $h($label); ?></th><td class="text-end"><?php echo $flowShow($flowRead($key)); ?></td></tr>
<?php endforeach; ?>
</tbody></table></div><p class="small mb-0">No sumar estas comprobaciones como nuevas entradas o salidas. Se mantienen como pendientes para revisar contra soportes. No se crea ningún ajuste de conciliación.</p></div></details>
<?php endif; ?>
<details class="card shadow-sm mb-3"><summary class="p-3 fw-semibold">Ver saldos y cuentas que originan las variaciones</summary><div class="card-body pt-0">
<p class="small">Variación = cierre − apertura. El efecto de esa variación en caja depende de la fórmula: subir cartera resta; subir cuentas por pagar suma en la reconstrucción. Estos son los auxiliares usados por el modelo, no movimientos bancarios certificados.</p>
<?php foreach ($flujoVariacionesAuditoria as $fcGroup): ?><details class="border rounded p-3 mb-2"><summary class="fw-semibold small"><?php echo $h((string)($fcGroup['factor']??'Concepto')); ?> · Variación <?php echo $flowShow(isset($fcGroup['variacion'])?(float)$fcGroup['variacion']:null); ?></summary><p class="small mt-2"><?php echo $h((string)($fcGroup['criterio']??'')); ?></p>
<div class="table-responsive"><table class="table table-sm small"><thead><tr><th>Cuenta</th><th>Nombre</th><th class="text-end"><?php echo $h($flujoPeriodoCompararLabel); ?></th><th class="text-end"><?php echo $h($flujoPeriodoActualLabel); ?></th><th class="text-end">Cambio</th></tr></thead><tbody>
<?php foreach((array)($fcGroup['rows']??[]) as $r): ?><tr><td><?php echo $h((string)($r['cuenta_aux']??'')); ?></td><td><?php echo $h((string)($r['nombre']??'')); ?></td><?php foreach(['saldo_comparar','saldo_actual','variacion'] as $key): ?><td class="text-end"><?php echo $flowShow(isset($r[$key])?(float)$r[$key]:null); ?></td><?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table></div></details><?php endforeach; ?>
</div></details>
<script>
document.addEventListener('DOMContentLoaded',function(){if(typeof Chart==='undefined')return;
const amounts=<?php echo json_encode(['investment'=>$flowInvestment,'financing'=>$flowFinancing,'change'=>$flowChange,'directo'=>$flowRead('flujo_operacion_directo'),'indirecto'=>$flowOperation],JSON_THROW_ON_ERROR); ?>;
['indirecto','directo'].forEach(function(method){const canvas=document.getElementById('fc-'+method+'-chart');if(!canvas)return;const values=[amounts[method],amounts.investment,amounts.financing,amounts.change];new Chart(canvas,{type:'bar',data:{labels:['Operación','Inversión','Financiación','Cambio del efectivo'],datasets:[{label:'Importes del intervalo (COP)',data:values,backgroundColor:['#1d4ed8','#7e22ce','#0f766e','#475569']}]},options:{responsive:true,maintainAspectRatio:false,animation:false,plugins:{legend:{display:false}},scales:{y:{ticks:{callback:v=>new Intl.NumberFormat('es-CO',{notation:'compact'}).format(v)}}}}});});});
</script>
