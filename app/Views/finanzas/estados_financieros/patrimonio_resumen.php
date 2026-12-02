<?php
$executiveChanges = array_values(array_filter($patrimonioRows, static fn(array $row): bool =>
  $row['variacion_abs'] !== null && abs((float)$row['variacion_abs']) > 0.009));
usort($executiveChanges, static fn(array $a,array $b): int => abs((float)$b['variacion_abs']) <=> abs((float)$a['variacion_abs']));
$executiveDelta = $patrimonioSummary['variacion_abs'] ?? null;
$executiveGap = $patrimonioReport['controls']['profit_difference'] ?? null;
?>
<section class="card shadow-sm mb-3" id="patrimonio-resumen-ejecutivo">
  <div class="card-body">
    <h2 class="h5">Resumen ejecutivo del patrimonio</h2>
    <p class="small text-muted">Gestión: <?php echo $h($selectedAreaName); ?> · Perfil <?php echo $h(strtoupper($selectedIncomeProfile)); ?> · Dic <?php echo (int)$selectedYear-1; ?> a <?php echo $h((string)($monthLabels[$selectedMonth] ?? 'Mes')); ?> <?php echo (int)$selectedYear; ?>.</p>
    <div class="row g-3 mb-3">
      <?php foreach (['saldo_inicial'=>'Patrimonio al inicio','saldo_final'=>'Patrimonio al cierre','variacion_abs'=>'Cambio neto'] as $key=>$title): ?>
        <div class="col-md-4"><div class="border rounded p-3 h-100"><div class="small text-muted"><?php echo $h($title); ?></div><div class="h5 mt-1 mb-0"><?php echo $formatPatrimonioMoney($patrimonioSummary[$key] ?? null); ?></div></div></div>
      <?php endforeach; ?>
    </div>
    <?php if ($executiveDelta !== null): ?>
      <p>El patrimonio <?php echo abs((float)$executiveDelta)<0.01 ? 'no presenta cambio neto' : ($executiveDelta>0 ? 'aumenta' : 'disminuye'); ?>
        <?php if (abs((float)$executiveDelta)>=0.01): ?><strong><?php echo $formatPatrimonioMoney(abs((float)$executiveDelta)); ?></strong><?php endif; ?>.
        <?php if (($patrimonioSummary['variacion_pct'] ?? null)!==null): ?>Variación frente al saldo inicial: <strong><?php echo number_format((float)$patrimonioSummary['variacion_pct'],2,',','.'); ?> %</strong>.<?php endif; ?></p>
      <div class="table-responsive"><table class="table table-sm mb-2"><thead><tr><th>Componentes que explican el cambio</th><th class="text-end">Variación neta</th></tr></thead><tbody>
        <?php foreach ($executiveChanges as $change): ?><tr><td><?php echo $h((string)$change['label']); ?></td><td class="text-end"><?php echo $formatPatrimonioMoney($change['variacion_abs']); ?></td></tr><?php endforeach; ?>
        <tr class="fw-semibold table-light"><td>Cambio total del patrimonio</td><td class="text-end"><?php echo $formatPatrimonioMoney($executiveDelta); ?></td></tr>
      </tbody></table></div>
    <?php else: ?><p>No hay ambos cortes para calcular el cambio. Consulta un período con saldos de apertura y cierre.</p><?php endif; ?>
    <p class="small mb-2">Estos son cambios netos de saldos. El cambio de la cuenta 36 compara dos resultados acumulados de períodos distintos; no equivale por sí solo a la utilidad generada en el año actual. Los traslados entre reservas y resultados anteriores requieren sus comprobantes para explicar su origen.</p>
    <p class="small text-muted mb-2">Un saldo sin variación no demuestra ausencia de aportes, pagos o traslados durante el período. El patrimonio no representa efectivo disponible para repartir.</p>
    <?php if ($executiveGap !== null && abs((float)$executiveGap)>0.01): ?>
      <div class="alert alert-warning small py-2 mb-0">Diferencia pendiente entre PYG y cuentas 36: <strong><?php echo $formatPatrimonioMoney($executiveGap); ?></strong>. Se conserva identificada, sin incorporarla como ajuste al patrimonio. <a href="#patrimonio-conciliacion">Ver controles de conciliación</a>.</div>
    <?php endif; ?>
  </div>
</section>
