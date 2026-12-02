<?php
if(!isset($balanceStructuralDiagnostic)){
    $diagnosticActual=$diagnosticPrevious=[];
    $hasActual=$hasPrevious=false;
    foreach($balanceAccountRows as$r){if(!preg_match('/^[123]/',(string)($r['cuenta_aux']??'')))continue;$hasActual=$hasActual||($r['present_year']??true);$hasPrevious=$hasPrevious||($r['present_compare_year']??true);}
    foreach($balanceCoreMetricOptions as$key=>$label){$sourceKey=match($key){'activo_total'=>'total_activo','pasivo_total'=>'total_pasivo',default=>$key};
        if($hasActual&&isset($esfActual[$sourceKey]))$diagnosticActual[$key]=$esfActual[$sourceKey];
        if($hasPrevious&&isset($esfComparar[$sourceKey]))$diagnosticPrevious[$key]=$esfComparar[$sourceKey];
    }
    $balanceStructuralDiagnostic=(new \App\Services\BalanceDiagnosticService())->build($diagnosticActual,$diagnosticPrevious,$balanceAccountRows);
}
$diagnosticKind=$balanceDiagnosticKind==='horizontal'?'horizontal':'vertical';
$diagnosticMoney=static fn($v)=>$v===null?'Sin dato':'$'.number_format((float)$v,2,',','.');
?>
<section class="card shadow-sm mb-3 screen-only border-primary" aria-label="Diagnóstico del análisis <?php echo $h($diagnosticKind); ?>">
 <div class="card-body">
  <h3 class="h5">Diagnóstico financiero · análisis <?php echo $h($diagnosticKind); ?></h3>
  <p class="small text-muted"><strong><?php echo $h($profileLabelDynamic); ?></strong> · <?php echo $h((string)($monthLabels[$balanceSourceMonthYear]??'Sin corte')); ?> <?php echo (int)$selectedYear; ?> frente a <?php echo $h((string)($monthLabels[$balanceSourceMonthCompareYear]??'Sin corte')); ?> <?php echo (int)$selectedCompareYear; ?>. Interpretación de las cifras y la clasificación del perfil consultado.</p>
  <?php if(!$balanceStructuralDiagnostic['reconciled']): ?><div class="alert alert-warning py-2"><strong>Lectura condicionada a conciliación.</strong> Control Activo − Pasivo − Patrimonio: actual <?php echo $diagnosticMoney($balanceStructuralDiagnostic['actual_control']); ?>; base <?php echo $diagnosticMoney($balanceStructuralDiagnostic['previous_control']); ?>. Revisar los faltantes o diferencias antes de concluir.</div><?php endif; ?>
  <?php if($balanceSourceMonthYear!==$balanceSourceMonthCompareYear): ?><p class="small">Se comparan cortes de meses distintos. El cambio de saldos corresponde al intervalo mostrado; no es una comparación del mismo mes ni una tasa anualizada.</p><?php endif; ?>
  <div class="row g-3">
  <?php foreach($balanceStructuralDiagnostic[$diagnosticKind]as$finding): ?><article class="col-lg-6"><div class="border rounded p-3 h-100"><h4 class="h6 text-primary"><?php echo $h($finding['title']); ?></h4><p class="small fw-semibold mb-2"><?php echo $h($finding['evidence']); ?></p><p class="small mb-2"><?php echo $h($finding['meaning']); ?></p><details class="small"><summary class="fw-semibold">Qué debe comprobar el analista</summary><p class="mt-2 mb-0"><?php echo $h($finding['action']); ?></p></details></div></article><?php endforeach; ?>
  <?php if(!$balanceStructuralDiagnostic[$diagnosticKind]): ?><p>Faltan saldos comparables para elaborar este diagnóstico. No se reemplazan ausencias por cero.</p><?php endif; ?>
  </div>
  <?php if($diagnosticKind==='horizontal'): ?>
  <details class="mt-3"><summary class="fw-semibold">Cuentas que más cambiaron · hasta cinco movimientos comparables</summary><p class="small">Se ordenan por cambio absoluto, conservando su signo. La selección no se suma como un total del Balance. Solo se calcula variación cuando la cuenta tiene dato en ambos cortes.</p><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Cuenta</th><th>Descripción</th><th>Base COP</th><th>Actual COP</th><th>Variación COP</th></tr></thead><tbody><?php foreach($balanceStructuralDiagnostic['drivers']as$driver): ?><tr><td><?php echo $h($driver['code']); ?></td><td><?php echo $h($driver['name']); ?></td><td><?php echo $diagnosticMoney($driver['previous']); ?></td><td><?php echo $diagnosticMoney($driver['actual']); ?></td><td><?php echo $diagnosticMoney($driver['change']); ?></td></tr><?php endforeach; ?><?php if(!$balanceStructuralDiagnostic['drivers']): ?><tr><td colspan="5">Sin movimientos comparables registrados.</td></tr><?php endif; ?></tbody></table></div><p class="small">Cuentas sin dato en uno de los cortes, excluidas de esta clasificación: <?php echo (int)$balanceStructuralDiagnostic['not_comparable']; ?>. Se conservan visibles en el detalle contable.</p></details>
  <?php endif; ?>
  <details class="small mt-3"><summary class="fw-semibold">Fórmulas y límites de esta lectura</summary><p>Participación vertical = saldo / activo total del mismo corte × 100. La concentración de vencimientos usa pasivo corriente / pasivo total × 100. Capital de trabajo = activo corriente − pasivo corriente.</p><p>Variación horizontal = actual − base; porcentaje = variación / base × 100, solo con base positiva. Cambio de participación = porcentaje actual − porcentaje base, en puntos porcentuales. Control del puente Δ Activo − Δ Pasivo − Δ Patrimonio: <?php echo $diagnosticMoney($balanceStructuralDiagnostic['bridge']); ?>.</p><p>El cuadre verifica una igualdad contable, no la calidad de los activos ni la disponibilidad de efectivo. No se asignan metas o límites universales ni se recomienda un dividendo con estos saldos.</p><p>Referencia de presentación: <a href="https://www.ifrs.org/content/dam/ifrs/supporting-implementation/smes/module-04.pdf" target="_blank" rel="noopener">IFRS Foundation · estado de situación financiera</a>. La lectura gerencial aplica la clasificación definida en su matriz; no acredita por sí sola cumplimiento NIIF.</p></details>
 </div>
</section>

