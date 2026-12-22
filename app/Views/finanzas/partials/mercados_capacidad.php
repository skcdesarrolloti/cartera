<p><b>Cupos de portales · último reporte disponible.</b> Meta propuesta de uso del 100 % de los cupos simultáneos contratados con inmuebles vigentes. La asignación interna requiere confirmación del portal.</p>
<?php $slots=$promotionData['slots']??[]; if(!empty($slots['productos'])):?>
<details><summary>Ver capacidad por portal y producto · <?= $h(substr((string)($slots['generado']??''),0,10)) ?></summary>
<div class="scroll"><table><thead><tr><th>Portal</th><th>Producto</th><th>Unidad</th><th>Asignados internamente</th><th>Contratados</th><th>Consumidos</th></tr></thead><tbody>
<?php foreach($slots['productos'] as $slot):?>
<tr><td><?= $h($slot['portal']) ?></td><td><?= $h($slot['producto']) ?></td><td><?= $h(str_replace('_',' ',$slot['unidad'])) ?></td>
<?php foreach(['asignados','contratados','consumidos'] as $field):?>
<td><?= is_numeric($slot[$field]??null)?$fmtGoal($slot[$field]):'Pendiente' ?></td>
<?php endforeach ?></tr>
<?php endforeach ?></tbody></table></div>
<small>El corte vigente es independiente del período seleccionado. Los ascensos se consumen por uso y se controlan aparte.</small></details>
<?php else:?><small>Capacidad pendiente de reporte del proveedor.</small><?php endif ?>
