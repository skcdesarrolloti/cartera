<?php
$planRows=$m?[$m=>$demandPlan[$m]]:$demandPlan;
$planTotals=array_map(static fn($idx)=>array_sum(array_column($planRows,$idx)),range(0,5));
?>
<p>Para <?= $number($planTotals[0]) ?> entregas, el escenario requiere <strong><?= $number($planTotals[3]) ?> búsquedas distintas</strong>. De ellas, <?= $number($planTotals[4]) ?> corresponderían a Mercadeo. Una búsqueda puede generar varias tareas.</p>
<div class="scroll"><table data-guide="plan">
<thead><tr><th>Mes</th><th>Entregas meta</th><th>Tareas del plan</th><th>De ellas, Mercadeo</th><th>Búsquedas estimadas</th><th>De ellas, Mercadeo</th><th>Otros orígenes</th></tr></thead>
<tbody><?php foreach($planRows as $i=>$values):?>
<tr><td><?= $months[$i] ?></td><?php foreach($values as $j=>$v):?><td <?= $j===4?'style="background:#e1f4ef;font-weight:700"':'' ?>><?= $number($v) ?></td><?php endforeach ?></tr>
<?php endforeach ?></tbody>
<?php if(!$m):?><tfoot><tr><th>Total</th><?php foreach($planTotals as $v):?><th><?= $number($v) ?></th><?php endforeach ?></tr></tfoot><?php endif ?>
</table></div>
<p><strong>Cómo leerlo</strong> · Las dos columnas de Mercadeo están incluidas en sus totales. Si faltan búsquedas, revisa la generación de demanda. Si se alcanza el volumen y faltan entregas, revisa conversión y plazos de cierre.</p>
<details><summary>¿De dónde salen las cifras?</summary>
<p>El plan de Arriendos reparte las tareas de cada consultor según sus estudios presupuestados. El 9,45 % es la relación redondeada entre entregas y tareas anuales. Aplicarlo a búsquedas únicas es un supuesto de planificación. Repetir una tarea no genera otra búsqueda.</p>
<p>Dividimos las entregas anuales por 0,0945 y redondeamos hacia arriba. La parte de Mercadeo conserva su participación anual en tareas. Distribuimos las búsquedas según las entregas de cada mes y ajustamos el redondeo al total anual. Puede haber cierres de meses anteriores. Este escenario no modifica las cuotas.</p>
</details>
