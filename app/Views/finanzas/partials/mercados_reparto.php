<?php if($split): ?>
<details id="ad-split"><summary>Publicidad por línea, portal y mes · Propuesta en COP</summary>
<p>Los pagos conservan su fecha y proveedor. Cada portal se distribuye según las oportunidades anuales previstas en ese canal. Los conceptos compartidos siguen la proporción global de compradores y arrendatarios. La reserva permanece como contingencia.</p>
<div class="scroll"><table aria-label="Publicidad por concepto"><thead><tr><th>Concepto · <?= $h($goalPeriod) ?></th><th>Arriendos</th><th>Ventas</th><th>Empresa</th><th>% Ventas</th></tr></thead><tbody>
<?php foreach($split['groups'] as $group): ?>
<tr><td><?= $h($group['name']) ?></td>
<?php foreach($group['rows'][$m] as $value): ?><td><?= $expenseText($value) ?></td><?php endforeach ?>
<td><?= number_format(100*$group['ratio'],2,',','.') ?> %</td></tr>
<?php endforeach ?>
</tbody><tfoot><tr><th>Total</th><?php foreach($split['periods'][$m] as $value): ?><th><?= $expenseText($value) ?></th><?php endforeach ?></tr></tfoot></table></div>
<?php if(!$m): ?>
<div class="scroll"><table aria-label="Pagos por mes y línea"><thead><tr><th>Mes</th><th>Arriendos</th><th>Ventas</th><th>Empresa</th></tr></thead><tbody>
<?php foreach($months as $n=>$name): ?>
<tr><td><details style="margin:0;padding:4px 8px"><summary><?= $h($name) ?></summary>
<table><thead><tr><th>Concepto</th><th>Arriendos</th><th>Ventas</th></tr></thead><tbody>
<?php foreach($split['groups'] as $group): $amount=$group['rows'][$n];if(!$amount['total'])continue; ?>
<tr><td><?= $h($group['name']) ?></td><td><?= $expenseText($amount['rent']) ?></td><td><?= $expenseText($amount['sale']) ?></td></tr>
<?php endforeach ?></tbody></table></details></td>
<?php foreach($split['periods'][$n] as $value): ?><td><?= $expenseText($value) ?></td><?php endforeach ?></tr>
<?php endforeach ?></tbody></table></div>
<?php endif ?>
<p>Al actualizar metas se recalculan los aportes de Mercadeo y el reparto propuesto con las personas presupuestadas. Si a una alianza le falta historial, se usa como referencia el equipo de Ventas con presupuesto. El gasto aprobado y los pesos de Compensación se conservan. Pagar una renovación en un mes no limita a ese mes la actividad del portal.</p>
</details>
<?php else: ?>
<?php if($referenceOnly): ?>
<p>Para consultar el reparto propuesto entre arriendos y ventas, seleccione <?= $adYear ?> en Año y pulse «Actualizar todo».</p>
<?php elseif(!$shownAds): ?>
<p>Sin desglose por proveedor disponible en la cuenta 51951505 para <?= $year ?>.</p>
<?php elseif(!isset($shownAds['annual'])): ?>
<p>Hay partidas sin valor anual completo. Se muestran los importes disponibles por canal.</p>
<?php else: ?>
<p>El presupuesto está registrado. Para calcular el reparto estimado, revise las metas de arriendos y ventas por canal y la distribución mensual.</p>
<?php endif ?>
<?php endif ?>
