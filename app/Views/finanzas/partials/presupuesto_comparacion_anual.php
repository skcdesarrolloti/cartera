<?php
$monthLabels=[1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'];
$comparisonMoney=static fn($value)=>$value===null?'Sin datos':'$ '.number_format($value,2,',','.');
$comparisonPercent=static fn($value)=>$value===null?'No calculable':number_format($value,2,',','.').' %';
$signalClass=static fn($level)=>match($level){'verde'=>'budget-state-ready','amarillo'=>'budget-state-partial','rojo'=>'budget-state-missing',default=>'budget-state-excluded'};
$selectedPending=0;foreach($comparisonGroups as$g)foreach($g['rows']as$r)if($r['total']['value']===null)$selectedPending++;
$comparisonCell=static function($c)use($comparisonMoney,$h){ ?>
  <div class="budget-result-value"><?php echo $h(!$c['has_data']?'Sin datos':$comparisonMoney($c['known'])); ?></div>
  <div class="mt-2"><span class="budget-state <?php echo $c['progress_pct']>=100?'budget-state-ready':($c['has_data']?'budget-state-partial':'budget-state-missing'); ?>">Avance: <?php echo number_format($c['progress_pct'],1,',','.'); ?> % · <?php echo (int)$c['complete_cells']; ?>/<?php echo (int)$c['expected_cells']; ?> valores completos</span></div>
  <div class="small text-secondary">Datos en <?php echo (int)$c['observed_months']; ?>/12 meses · <?php echo (int)$c['count']; ?> meses con todas las cuentas completas<?php if($c['value']===null): ?> · acumulado conocido, cierre pendiente<?php endif; ?></div>
<?php };
$comparisonChange=static function($c)use($comparisonMoney,$comparisonPercent,$monthLabels,$h){
  $provisional=$c['annual']['pct']===null&&$c['annual']['delta']===null&&$c['available']['cells']>0;
  $change=$provisional?$c['available']['change']:$c['annual']; ?>
  <div class="small"><?php echo $provisional?'Variación provisional · muestra comparable':'Variación anual'; ?></div>
  <div class="budget-result-value"><?php echo $h($comparisonPercent($change['pct'])); ?></div>
  <div class="small">Diferencia <?php echo $provisional?'de la muestra':'anual'; ?>: <?php echo $h($comparisonMoney($change['delta'])); ?></div>
  <?php if($provisional): ?><div class="small mt-2">Real comparable: <?php echo $h($comparisonMoney($c['available']['actual']['value'])); ?> · presupuesto comparable: <?php echo $h($comparisonMoney($c['available']['budget']['value'])); ?>.</div>
  <div class="small"><?php echo (int)$c['available']['accounts']; ?> cuentas · <?php echo (int)$c['available']['cells']; ?>/<?php echo (int)$c['available']['expected']; ?> pares cuenta/mes · <?php echo $h(implode(', ',array_map(static fn($m)=>$monthLabels[$m],$c['available']['months']))); ?>. Solo pares con ambos valores completos. No representa el grupo completo ni su crecimiento anual.</div>
  <?php elseif($change['delta']===null): ?><div class="small mt-2">Faltan importes emparejables. Completar las cuentas o meses señalados abajo.</div><?php endif; ?>
<?php };
?>
<section class="panel" id="budget-year-comparison">
  <h2 class="h4">Ejecución <?php echo $budgetYear-1; ?> frente al presupuesto <?php echo $budgetYear; ?></h2>
  <p>Gestión Financiera · Perfil <?php echo $h(strtoupper($profile)); ?> · Cuentas de detalle, sin sumar sus agrupadoras otra vez. El filtro limita esta comparación; el estado de resultados conserva el presupuesto completo.</p>
  <?php if($comparisonError): ?><p class="alert alert-warning"><?php echo $h($comparisonError); ?></p><?php endif; ?>
  <div class="d-flex flex-wrap align-items-center gap-3 mb-3"><span class="budget-result-hero"><?php echo $comparisonPendingCount; ?> cuentas pendientes</span><span>en todo el perfil · <?php echo $selectedPending; ?> en esta selección</span><a class="btn btn-outline-primary" href="<?php echo $h($link(\App\Support\BudgetWorkspace::PATH,['vista'=>'resultado'])); ?>">Revisar utilidad proyectada</a><a href="#budget-pending-by-group">Ver qué falta por cuenta</a></div>
  <details class="mb-4"><summary>Bandas de revisión de las variaciones</summary>
    <form method="get" class="row g-3 mt-1 align-items-end">
      <?php foreach($context as$key=>$value): ?><input type="hidden" name="<?php echo $h($key); ?>" value="<?php echo $h($value); ?>"><?php endforeach; ?>
      <input type="hidden" name="vista" value="comparacion"><input type="hidden" name="grupo4" value="<?php echo $h($budgetPrefix); ?>"><input type="hidden" name="estado" value="<?php echo $h($budgetStatus); ?>">
      <div class="col-md-4"><label for="comparison-notice" class="form-label">Alerta desde variación absoluta · %</label><input id="comparison-notice" class="form-control" name="alerta_pct" inputmode="decimal" value="<?php echo $h($comparisonNotice); ?>" required></div>
      <div class="col-md-4"><label for="comparison-critical" class="form-label">Revisión prioritaria desde · %</label><input id="comparison-critical" class="form-control" name="critico_pct" inputmode="decimal" value="<?php echo $h($comparisonCritical); ?>" required></div>
      <div class="col-md-4"><button class="btn btn-outline-primary">Aplicar bandas de revisión</button></div>
    </form>
    <p class="small mt-3">Referencia inicial de lectura: 20 % exige explicación y 50 % exige revisión prioritaria, tanto en aumentos como en reducciones. Son bandas operativas editables para esta consulta, no límites sectoriales, metas aprobadas ni autorización de gastos. Amarillo también identifica datos incompletos; en ese caso la variación es provisional y el color no evalúa el cumplimiento de una meta. Un ingreso que decrece se marca rojo; un gasto que baja también requiere comprobar que no se omitió una obligación. Verde solo significa dentro de la banda, no cumplimiento de la meta. Los cambios de alcance, personal, préstamos o contratos pueden justificar variaciones grandes.</p>
  </details>
  <div class="table-responsive"><table class="table budget-comparison-table" id="budget-year-comparison-table">
    <thead><tr><th>Grupo de cuatro dígitos</th><th>Ejecutado real <?php echo $budgetYear-1; ?> · COP</th><th>Presupuesto guardado <?php echo $budgetYear; ?> · COP</th><th>Crecimiento / decrecimiento nominal</th><th>Revisión</th></tr></thead>
    <tbody><?php foreach($comparisonGroups as$g):$c=$g['comparison']; ?><tr>
      <th><?php echo $h($g['prefix'].' · '.$g['name']); ?><div class="small text-secondary"><?php echo count($g['rows']); ?> cuentas · <a href="#comparison-group-<?php echo $h($g['prefix']); ?>">Ver detalle</a></div></th>
      <td><?php $comparisonCell($c['actual']); ?></td><td><?php $comparisonCell($c['budget']); ?></td><td><?php $comparisonChange($c); ?></td><td class="<?php echo $c['level']==='amarillo'?'budget-cell-partial':''; ?>"><span class="budget-state <?php echo $signalClass($c['level']); ?>"><?php echo $h($c['message']); ?></span></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
  <?php if(!$comparisonGroups): ?><p>No hay cuentas que coincidan con los filtros de este perfil.</p><?php endif; ?>
  <p class="small text-secondary">El avance es el porcentaje de pares cuenta/mes con valor completo (incluye cero guardado); no mide cumplimiento de ingresos ni ejecución del gasto. El porcentaje anual solo se calcula con doce meses reales de <?php echo $budgetYear-1; ?>, doce meses presupuestados y una base real positiva. Cuando falta parte del grupo, la variación provisional usa únicamente los pares cuenta/mes que tienen real y presupuesto completos; muestra sus dos importes y su cobertura. No compara los totales incompletos de las columnas anteriores. Los estimados de cierre de pronósticos y los presupuestos anteriores no se usan como ejecución. No se extrapolan meses ausentes. Si la base es cero o negativa se conserva la diferencia en pesos y se pide revisión.</p>
</section>
<script>
document.querySelectorAll('a[href^="#comparison-group-"]').forEach(link=>link.addEventListener('click',()=>{
  const target=document.getElementById(link.getAttribute('href').slice(1));
  if(target instanceof HTMLDetailsElement)target.open=true;
}));
</script>
<section class="panel" id="budget-pending-by-group">
  <h2 class="h4">Qué falta para completar el presupuesto</h2>
  <p>Abre cada grupo para revisar sus cuentas, meses pendientes y acción requerida. Guardar cero o una decisión de no presupuestar es diferente de dejar un valor vacío.</p>
  <?php foreach($comparisonGroups as$g):$pending=array_values(array_filter($g['rows'],static fn($r)=>$r['total']['value']===null));if(!$pending)continue; ?>
  <details class="account-line mb-3"><summary><strong><?php echo $h($g['prefix'].' · '.$g['name']); ?></strong> · <?php echo count($pending); ?> pendientes</summary>
    <?php foreach($pending as$r):$p=$r['pending_detail']; ?>
    <article class="border rounded p-3 mt-3"><h3 class="h6"><?php echo $h($r['code'].' · '.$r['name']); ?> <span class="budget-state <?php echo $r['total']['status']==='sin_fuente'?'budget-state-missing':'budget-state-partial'; ?>"><?php echo $r['total']['status']==='sin_fuente'?'Sin presupuestar':'Presupuesto incompleto'; ?></span></h3>
      <p class="mb-2"><strong>Meses por completar:</strong> <?php echo $h(implode(', ',array_map(static fn($m)=>$monthLabels[$m],$p['months']))); ?>.</p>
      <p class="mb-2"><strong>Qué falta:</strong> <?php echo $h($p['action']); ?></p>
      <?php if($p['sources']): ?><details class="small mb-2"><summary>Fuentes de los cálculos incompletos</summary><ul><?php foreach($p['sources']as$s): ?><li><?php echo $h($s); ?></li><?php endforeach; ?></ul></details><?php endif; ?>
      <a class="btn btn-sm btn-outline-primary" href="<?php echo $h($link($accountEditorPath((string)$r['code'],\App\Support\BudgetWorkspace::PATH.'/'.$r['category']),['cuenta'=>$r['code'],'base_year'=>$budgetYear-1])); ?>">Completar esta cuenta</a>
    </article><?php endforeach; ?>
  </details><?php endforeach; ?>
  <?php if(!$selectedPending): ?><p>No hay cuentas pendientes en esta selección.</p><?php endif; ?>
</section>
<section class="panel">
  <h2 class="h4">Detalle por cuenta y por mes</h2>
  <?php foreach($comparisonGroups as$g): ?>
  <details class="account-line mb-3" id="comparison-group-<?php echo $h($g['prefix']); ?>"><summary><?php echo $h($g['prefix'].' · '.$g['name']); ?> · <?php echo count($g['rows']); ?> cuentas</summary>
    <div class="table-responsive mt-3"><table class="table budget-comparison-table"><thead><tr><th>Cuenta</th><th>Real <?php echo $budgetYear-1; ?></th><th>Presupuesto <?php echo $budgetYear; ?></th><th>Variación</th><th>Revisión</th></tr></thead><tbody>
    <?php foreach($g['rows']as$r):$c=$r['comparison']; ?><tr><th><a href="<?php echo $h($link($accountEditorPath((string)$r['code'],\App\Support\BudgetWorkspace::PATH.'/'.$r['category']),['cuenta'=>$r['code'],'base_year'=>$budgetYear-1])); ?>"><?php echo $h($r['code'].' · '.$r['name']); ?></a></th><td><?php $comparisonCell($c['actual']); ?></td><td><?php $comparisonCell($c['budget']); ?></td><td><?php $comparisonChange($c); ?></td><td class="<?php echo $c['level']==='amarillo'?'budget-cell-partial':''; ?>"><span class="budget-state <?php echo $signalClass($c['level']); ?>"><?php echo $h($c['message']); ?></span></td></tr>
    <tr><td colspan="5"><details><summary>Mes a mes · <?php echo $h($r['code']); ?></summary><table class="table table-sm mt-2"><thead><tr><th>Mes</th><th>Ejecutado <?php echo $budgetYear-1; ?></th><th>Presupuesto <?php echo $budgetYear; ?></th><th>Diferencia · COP</th><th>Variación · %</th></tr></thead><tbody><?php for($m=1;$m<=12;$m++): ?><tr><th><?php echo $monthLabels[$m]; ?></th><td><?php echo $h($comparisonMoney($comparisonSource[$budgetYear-1][$m][$r['code']]['value']??null)); ?></td><td><?php echo $h($comparisonMoney($r['months'][$m]['status']==='sin_fuente'?null:$r['months'][$m]['known'])); ?><?php if($r['months'][$m]['value']===null): ?> · pendiente<?php endif; ?></td><td><?php echo $h($comparisonMoney($c['months'][$m]['delta'])); ?></td><td><?php echo $h($comparisonPercent($c['months'][$m]['pct'])); ?></td></tr><?php endfor; ?></tbody></table></details></td></tr>
    <?php endforeach; ?></tbody></table></div>
  </details><?php endforeach; ?>
  <details class="mt-3"><summary>Academia · cómo interpretar esta comparación</summary>
    <p class="small mt-3">Variación en pesos = presupuesto <?php echo $budgetYear; ?> − ejecución real <?php echo $budgetYear-1; ?>. Crecimiento nominal = (presupuesto / ejecutado real − 1) × 100. Con inflación, cantidades, tarifas, contratos y nuevas obligaciones debe explicarse el cambio; el color de esta pantalla solo prioriza la revisión, no sustituye el semáforo de metas de los indicadores. Un incremento de ingresos requiere un plan comercial; una reducción de gastos exige comprobar que la operación sigue cubierta.</p>
    <p class="small">Los grupos suman únicamente sus cuentas de detalle visibles. Una ausencia de información no equivale a un cero; tampoco se usa el presupuesto anterior ni un estimado de diciembre como dato real. La comparación de los mismos meses sirve para avanzar antes del cierre, pero no representa crecimiento anual ni utilidad definitiva. Para cerrar la utilidad deben completarse todas las cuentas aplicables y el impuesto sobre ganancias. Los soportes, criterios y observaciones se mantienen en el análisis de cada cuenta.</p>
  </details>
</section>
