<?php
declare(strict_types=1);

if ($billingBudget === null) return;
$billingPlan = $billingBudget['plan'];
$billingResult = $billingBudget['calculation'];
$billingSelected = $billingResult['selected'];
$billingMonths = $billingSelected['budget_months'];
$billingMonthNames = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
?>
<section class="panel" aria-labelledby="billing-budget-summary-heading" id="billing-budget-summary">
  <div class="eyebrow">Gestión Financiera · Versión adoptada <?php echo (int)$billingBudget['id']; ?></div>
  <h2 class="h5 mt-2" id="billing-budget-summary-heading">Presupuesto anual de facturación <?php echo $budgetYear; ?> · 13802001</h2>
  <div class="h4">$ <?php echo number_format($billingSelected['annual'],2,',','.'); ?></div>
  <p><?php echo $h($billingSelected['label']); ?> · Crecimiento nominal <?php echo number_format($billingSelected['growth_pct'],2,',','.'); ?> % frente al cierre de referencia <?php echo $budgetYear-1; ?>.</p>
  <p class="small">Presupuesto guardado el <?php echo $h($billingBudget['created_at']); ?>. Se muestra la última versión adoptada y sus doce valores guardados; recalcular una propuesta no reemplaza este presupuesto.</p>
  <div class="budget-matrix-scroll" role="region" aria-label="Facturación presupuestada por mes" tabindex="0">
    <table class="table budget-matrix">
      <thead><tr><?php foreach ($billingMonthNames as $name): ?><th scope="col"><?php echo $name; ?></th><?php endforeach; ?><th scope="col">Total presupuesto <?php echo $budgetYear; ?></th></tr></thead>
      <tbody><tr><?php for ($month=1;$month<=12;$month++): ?><td class="budget-amount"><?php echo number_format($billingMonths[$month],2,',','.'); ?></td><?php endfor; ?><th scope="row" class="budget-amount"><?php echo number_format($billingSelected['annual'],2,',','.'); ?></th></tr></tbody>
    </table>
  </div>
  <details class="mt-3"><summary>Academia y fundamento de la facturación presupuestada</summary>
    <?php if (($billingPlan['allocation_mode']??'model')==='seasonal'): ?>
      <p class="mt-2">Distribución por estacionalidad histórica: se calcula el porcentaje de cada mes sobre el total de cada año completo elegible, y se promedian esos porcentajes dando el mismo peso a cada año. Se usaron los años <?php echo $h(implode(', ', array_keys($billingResult['seasonality']['years']))); ?>. Cada porcentaje se multiplica por el presupuesto anual; el ajuste de centavos conserva exactamente el total.</p>
    <?php else: ?><p class="mt-2">Se conservan los importes mensuales del método seleccionado, sin redistribución histórica.</p><?php endif; ?>
    <?php if(array_filter($billingResult['seasonality']['years']??[],static fn($year)=>!empty($year['provisional']))): ?><p>Promedio estacional provisional: incluye diciembre estimado del año base. Su participación y el promedio cambiarán si se modifica ese dato.</p><?php endif; ?>
    <?php if (($billingResult['base_estimated_months']??0)>0): ?><p>El cierre de referencia incluye <?php echo (int)$billingResult['base_estimated_months']; ?> mes(es) estimado(s). Al recibir los reales se puede recalcular una propuesta; para cambiar el presupuesto adoptado hay que guardarlo nuevamente como presupuesto seleccionado.</p><?php endif; ?>
    <p>La facturación es una base comercial separada de las cuentas de ingresos propios de clase 4. No se suma al total de esas cuentas para evitar duplicar importes o tratar toda la facturación como ingreso de la empresa. El presupuesto del año base permanece intacto.</p>
    <p style="white-space:pre-wrap"><?php echo $h($billingPlan['foundation']); ?></p>
    <p style="white-space:pre-wrap"><?php echo $h($billingPlan['observations']); ?></p>
  </details>
  <a class="btn btn-outline-primary mt-3" href="<?php echo $h($link(\App\Controllers\BillingForecastController::PATH,['base_year'=>$budgetYear-1])); ?>">Revisar facturación y pronósticos</a>
</section>
