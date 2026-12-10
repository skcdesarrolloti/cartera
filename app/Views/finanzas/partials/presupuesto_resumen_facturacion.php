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

  <a class="btn btn-outline-primary mt-3" href="<?php echo $h($link(\App\Controllers\BillingForecastController::PATH,['base_year'=>$budgetYear-1])); ?>">Revisar facturación y pronósticos</a><a class="btn btn-link mt-3" href="<?php echo $h($link(\App\Controllers\BillingForecastController::PATH,['base_year'=>$budgetYear-1,'tab'=>'academy'])); ?>">Academia</a>
</section>
