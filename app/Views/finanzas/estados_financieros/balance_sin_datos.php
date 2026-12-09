<?php
declare(strict_types=1);
$balanceMissingCurrent=$balanceSourceYear==='sin_datos';
$balanceMissingPrevious=$balanceSourceCompareYear==='sin_datos';
$lastBalanceMonth=0;
foreach (($balanceChartSnapshots[$selectedYear]??[]) as $cutMonth=>$snapshot) {
    if ((int)$cutMonth<=$selectedMonth && ($snapshot['values']??[])!==[]) $lastBalanceMonth=max($lastBalanceMonth,(int)$cutMonth);
}
?>
<section class="card shadow-sm mb-3" id="balance-missing-cut" aria-labelledby="balance-missing-heading">
  <div class="card-body">
    <h2 class="h5" id="balance-missing-heading">Balance pendiente de información</h2>
    <p>No hay saldos confirmados disponibles para <?php echo $h($balanceMissingCurrent?($monthLabels[$selectedMonth].' '.$selectedYear):($monthLabels[$balanceSourceMonthCompareYear].' '.$selectedCompareYear)); ?> en este informe. Los ceros de meses posteriores al último corte cargado no se interpretan como un balance real.</p>
    <div class="row g-3">
      <div class="col-md-3"><div class="small text-muted">Total activo <?php echo $h($monthLabels[$selectedMonth].' '.$selectedYear); ?></div><strong><?php echo $balanceMissingCurrent?'Sin datos':number_format((float)$balanceSummary['total_year'],2,',','.'); ?></strong></div>
      <div class="col-md-3"><div class="small text-muted">Total activo <?php echo $h($monthLabels[$balanceSourceMonthCompareYear].' '.$selectedCompareYear); ?></div><strong><?php echo $balanceMissingPrevious?'Sin datos':number_format((float)$balanceSummary['total_compare_year'],2,',','.'); ?></strong></div>
      <div class="col-md-3"><div class="small text-muted">Variación absoluta</div><strong>No calculable</strong></div>
      <div class="col-md-3"><div class="small text-muted">Variación relativa</div><strong>No calculable</strong></div>
    </div>
    <p class="mt-3 mb-2">No se emite diagnóstico de caída, rentabilidad ni cuadre contable sin ambos cortes disponibles. La facturación de noviembre y su presupuesto se cargan por separado y no completan los activos, pasivos y patrimonio.</p>
    <?php if ($lastBalanceMonth>0 && $lastBalanceMonth<$selectedMonth): ?>
      <p>Último corte con saldos disponibles: <strong><?php echo $h($monthLabels[$lastBalanceMonth].' '.$selectedYear); ?></strong>. No se sustituye silenciosamente el mes seleccionado.</p>
      <a class="btn btn-outline-primary" href="<?php echo $h($url('finanzas/estados-financieros').'?'.http_build_query(['area_id'=>$selectedAreaId,'anio'=>$selectedYear,'anio_comparar'=>$selectedCompareYear,'mes'=>$lastBalanceMonth,'income_profile'=>$selectedIncomeProfile,'modulo'=>'balance'])); ?>">Consultar <?php echo $h($monthLabels[$lastBalanceMonth].' '.$selectedYear); ?></a>
    <?php endif; ?>
    <a class="btn btn-outline-primary" href="<?php echo $h($monthlyBalanceUrl); ?>">Revisar carga del balance mensual</a>
    <details class="mt-3"><summary>Academia: dato faltante y saldo cero</summary><p>Un saldo cero confirmado es un valor válido. Un mes sin carga confirmada no demuestra que los activos o las obligaciones hayan desaparecido. La variación se calcula como saldo actual menos saldo comparativo, y su porcentaje requiere una base distinta de cero; si falta un corte, no se informa una caída del 100 %. El control Activo = Pasivo + Patrimonio solo se evalúa con un balance disponible.</p></details>
  </div>
</section>
