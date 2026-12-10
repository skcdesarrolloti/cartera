<?php

declare(strict_types=1);

$matrixMonths = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
$matrixGroups = $selectedCategory === null ? array_keys(\App\Support\BudgetWorkspace::CATEGORIES) : [$selectedCategory];
$renderBudgetCell = static function (array $cell) use ($h): void {
    $description = $cell['status'] === 'sin_fuente' ? 'Sin variable guardada para este mes' : implode(' · ', $cell['sources']);
    if ($cell['value'] === null && $cell['status'] !== 'sin_fuente') $description .= ' · Presupuesto parcial: faltan componentes o meses por definir.';
    ?>
    <td class="budget-amount <?php echo $cell['status'] === 'sin_fuente' ? 'budget-cell-missing' : ($cell['value'] === null ? 'budget-cell-partial' : ''); ?>" title="<?php echo $h($description); ?>">
      <?php if($cell['status']==='excluido'): ?><span class="text-secondary">No aplica</span><?php elseif ($cell['value'] !== null): ?><?php echo number_format($cell['value'], 2, ',', '.'); ?>
      <?php elseif ($cell['status'] === 'sin_fuente'): ?><span class="text-muted" aria-label="Sin alimentar">—</span>
      <?php else: ?><span class="budget-partial"><?php echo number_format($cell['known'], 2, ',', '.'); ?></span><span class="budget-pending"> + pendiente</span><?php endif; ?>
    </td>
    <?php
};
?>
<p class="small text-secondary">Valores guardados por mes. “—” significa sin alimentar y “+ pendiente” identifica un cálculo incompleto.</p>
<div class="d-flex gap-3 flex-wrap mb-3 small" aria-label="Colores del presupuesto"><span class="budget-state budget-state-missing">Rojo: cuenta sin presupuestar</span><span class="budget-state budget-state-partial">Amarillo: cuenta incompleta, faltan meses o componentes</span><span class="budget-state budget-state-excluded">Gris: decisión de no presupuestar</span><span>Los valores cero guardados cuentan como presupuestados.</span></div>
<?php if ($matrix['warnings']): ?><details class="mb-3"><summary>Advertencias de cuentas y componentes · <?php echo count($matrix['warnings']); ?></summary><?php foreach ($matrix['warnings'] as $warning): ?><div class="alert alert-warning small mt-2"><?php echo $h($warning); ?></div><?php endforeach; ?></details><?php endif; ?>
<?php foreach ($matrixGroups as $groupKey): $group = $matrix['groups'][$groupKey]; ?>
<section class="panel" aria-labelledby="matrix-<?php echo $h($groupKey); ?>">
  <div class="d-flex justify-content-between gap-3 flex-wrap mb-3"><div><div class="eyebrow">Presupuesto <?php echo $budgetYear; ?> · <?php echo $group['count']; ?> cuentas de detalle</div><h2 class="h5 mt-2" id="matrix-<?php echo $h($groupKey); ?>"><?php echo $h(\App\Support\BudgetWorkspace::CATEGORIES[$groupKey]['title']); ?> · Cuentas y meses</h2></div><?php if ($groupKey === 'costos-gastos'): ?><a class="btn btn-outline-primary align-self-start" href="<?php echo $h($link(\App\Support\BudgetWorkspace::PATH . '/costos-gastos/nomina', ['anio' => $budgetYear])); ?>">Alimentar desde nómina</a><?php endif; ?></div>
  <div class="budget-matrix-scroll" tabindex="0" role="region" aria-label="<?php echo $h('Cuentas y meses de ' . \App\Support\BudgetWorkspace::CATEGORIES[$groupKey]['title']); ?>">
    <table class="table table-sm budget-matrix"><thead><tr><th scope="col">Cuenta #</th><th scope="col">Nombre de la cuenta</th><?php foreach ($matrixMonths as $name): ?><th scope="col" class="text-end"><?php echo $name; ?></th><?php endforeach; ?><th scope="col" class="text-end">Total presupuesto <?php echo $budgetYear; ?></th></tr></thead><tbody>
    <?php foreach ($group['rows'] as $row): $rowState=$row['total']['status']; ?><tr data-budget-state="<?php echo $h($rowState); ?>" class="<?php echo $row['parent'] ? 'budget-parent' : ($rowState === 'sin_fuente' ? 'budget-unfunded' : ($rowState === 'parcial' ? 'budget-incomplete' : ($rowState==='excluido'?'budget-excluded':'budget-ready'))); ?>"><th scope="row"><?php echo $h($row['code']); ?></th><td class="budget-account-name"><?php echo $h($row['name']); ?><?php if (!$row['parent']): ?> <span class="budget-state <?php echo $rowState === 'sin_fuente' ? 'budget-state-missing' : ($rowState === 'parcial' ? 'budget-state-partial' : ($rowState==='excluido'?'budget-state-excluded':'budget-state-ready')); ?>"><?php echo $rowState === 'sin_fuente' ? 'Sin presupuestar' : ($rowState === 'parcial' ? 'Presupuesto incompleto' : ($rowState==='excluido'?'No se presupuesta':'Presupuestada')); ?></span> <a class="d-block small" href="<?php echo $h($link(str_starts_with((string)$row['code'],'4')?\App\Controllers\BillingForecastController::PATH:\App\Support\BudgetWorkspace::PATH . '/' . $groupKey, ['cuenta' => $row['code'],'base_year'=>$budgetYear-1])); ?>#account-analysis">Analizar cuenta y observaciones</a><span class="small text-secondary"><?php echo isset($incomeForecasts[$row['code']])?'Pronóstico guardado · v'.(int)$incomeForecasts[$row['code']]['id']:(isset($incomeWorkStatus[$row['code']])?'Borrador guardado · v'.(int)$incomeWorkStatus[$row['code']]['id']:(isset($analyses[$row['code']]) ? 'Análisis guardado · v' . (int)$analyses[$row['code']]['id'] : 'Sin análisis guardado')); ?></span><?php if(isset($incomeForecasts[$row['code']],$incomeWorkStatus[$row['code']])&&(int)$incomeWorkStatus[$row['code']]['id']!==(int)$incomeForecasts[$row['code']]['id']): ?><span class="d-block small text-secondary">Borrador posterior · v<?php echo (int)$incomeWorkStatus[$row['code']]['id']; ?></span><?php endif; ?><?php endif; ?><?php if ($row['parent']): ?><span class="budget-pending"> · Subtotal del grupo</span><?php endif; ?></td><?php foreach ($row['months'] as $cell) $renderBudgetCell($cell); ?><?php $renderBudgetCell($row['total']); ?></tr><?php endforeach; ?>
    <?php if (!$group['rows']): ?><tr><td colspan="15" class="text-secondary py-4">No hay cuentas de este grupo en el catálogo financiero.</td></tr><?php endif; ?>
    </tbody><tfoot><tr><th colspan="2">Total del grupo · solo detalle</th><?php foreach ($group['months'] as $cell) $renderBudgetCell($cell); ?><?php $renderBudgetCell($group['total']); ?></tr></tfoot></table>
  </div>
  <?php if ($groupKey === 'financieros'): ?><p class="small text-secondary mt-3 mb-0">Aquí se presentan los gastos del grupo 5305 y otras cuentas de gasto identificadas como financieras por su nombre. Los ingresos, incluidos los financieros, se presentan en Ingresos. Se conserva el código original de cada cuenta.</p><?php endif; ?>
  <p class="small text-secondary mt-3 mb-0">Valores en COP. Se utiliza la última versión guardada de cada mes; las revisiones anteriores no duplican el presupuesto.</p>
</section>
<?php endforeach; ?>
