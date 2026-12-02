<?php
// Lectura complementaria sin meta inventada: no cambia la cobertura ni su semáforo.
$financialBurdenFormat=static fn($v)=>number_format((float)$v,2,',','.');
$financialBurdenWeight=$financialBurdenCut['financial_weight_pct']??null;
$financialBurdenRevenue=$financialBurdenCut['financial_revenue']??null;
$financialBurdenCost=$financialBurdenCut['financial_costs_with_tax']??null;
?>
<div class="border rounded bg-light p-2 mt-2 small" aria-label="Impacto de la carga financiera">
  <div class="fw-semibold">Impacto de la carga financiera</div>
  <div>Sobre ingresos totales · incluye gravamen financiero.</div>
  <div class="fs-5 fw-bold text-primary"><?php echo $financialBurdenWeight!==null?$h($financialBurdenFormat($financialBurdenWeight)).' %':'Sin base comparable'; ?></div>
  <div>Gastos: <?php echo $financialBurdenCost!==null?$h($financialBurdenFormat($financialBurdenCost)).' COP':'Sin dato'; ?></div>
  <div>Ingresos totales: <?php echo $financialBurdenRevenue!==null?$h($financialBurdenFormat($financialBurdenRevenue)).' COP':'Sin dato'; ?></div>
  <div class="text-muted">Acumulados enero–corte del perfil consultado. Fórmula: gastos / ingresos totales × 100.</div>
  <?php if($financialBurdenWeight!==null): ?>
    <div>Por cada $100 de ingresos, $<?php echo $h($financialBurdenFormat($financialBurdenWeight)); ?> corresponden a gastos financieros y gravamen.</div>
  <?php else: ?>
    <div>Requiere los meses del P&amp;G y un ingreso total positivo; no se sustituye por cero.</div>
  <?php endif; ?>
  <div class="text-muted">Incluye intereses, gastos bancarios, comisiones y gravamen. Los intereses ya están dentro del total; no se vuelven a sumar. Sin meta asignada para este porcentaje.</div>
</div>
