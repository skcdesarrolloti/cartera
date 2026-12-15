<?php
$money=static fn($v)=>$v===null?'Pendiente':'$ '.number_format((float)$v,2,',','.');
$costColumns=['salary'=>'Salario','commission'=>'Comisiones','transport'=>'Transporte','provisions'=>'Prestaciones','contributions'=>'Aportes empresa','training'=>'Capacitación','total'=>'Costo total','5105'=>'Aumento 5105'];
?>
<section class="panel" id="budget-position-costs">
<h2 class="h4">Costo de los puestos presupuestados · <?php echo $year; ?></h2>
<?php if($this->request->query('position_saved')==='1'): ?><p class="alert alert-success" role="status">Puesto creado y guardado en los doce meses. Sus cuentas se incluyen en el resumen anual.</p><?php endif; ?>
<p>Valores de las últimas nóminas guardadas, con las tasas vigentes de ventas y arriendos. Estos cuadros explican costos ya incluidos; no agregan otro gasto.</p>
<?php foreach($positionCosts as $person): ?>
<details class="border rounded p-3 mb-3"><summary><strong><?php echo $h($person['name']); ?> · Año: <?php echo $money($person['annual']['total']); ?> · Aumento 5105: <?php echo $money($person['annual']['5105']); ?></strong></summary>
<div class="scroll-table mt-3"><table class="table"><thead><tr><th>Mes</th><?php foreach($costColumns as $label): ?><th class="num"><?php echo $h($label); ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach(range(1,12) as $m): ?><tr><th><?php echo $months[$m]; ?></th><?php foreach($costColumns as $key=>$label): ?><td class="num"><?php echo $money($person['months'][$m][$key]??null); ?></td><?php endforeach; ?></tr><?php endforeach; ?>
</tbody><tfoot><tr><th>Total anual</th><?php foreach($costColumns as $key=>$label): ?><th class="num"><?php echo $money($person['annual'][$key]); ?></th><?php endforeach; ?></tr></tfoot></table></div></details>
<?php endforeach; ?>
<p class="help">Prestaciones = cesantías + intereses de cesantías + prima + vacaciones. Aportes = salud patronal + pensión patronal + ARL + caja + SENA + ICBF, según parámetros y exoneración. Aumento 5105 suma únicamente los componentes de gasto asignados a cuentas 5105 de cada puesto. Los descuentos del trabajador no son un gasto adicional. La dotación global por planta se conserva aparte, sin repartirla ni sumarla de nuevo a estos costos.</p>
<details class="border rounded p-3"><summary>Agregar un puesto al presupuesto de los doce meses</summary>
<p class="help mt-3">Crea un registro provisional con salario mensual explícito y editable, sin comisiones ni novedades copiadas. La sugerencia usa el mínimo proyectado del período consultado; confirma su importe antes de guardar los doce meses. Conserva la planta y valores de los demás funcionarios. Requiere doce nóminas guardadas. La exoneración se toma de la referencia elegida; la ARL debe corresponder al trabajo previsto. Revisa la planta global de dotaciones antes de modificar su número.</p>
<form method="post" action="<?php echo $h($link()); ?>">
<input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>"><input type="hidden" name="area_id" value="<?php echo $area; ?>"><input type="hidden" name="action" value="add_budget_position">
<input type="hidden" name="position_id" value="position-<?php echo bin2hex(random_bytes(16)); ?>"><input type="hidden" name="position_expected" value="<?php echo $h(json_encode(array_map(static fn($s)=>(int)$s['id'],$copyDestinations))); ?>">
<div class="rate-grid"><label>Nombre provisional y cargo<input required class="form-control" name="position_name" maxlength="160" aria-label="Nombre provisional y cargo"></label>
<label>Fecha de ingreso del puesto<input required class="form-control" type="date" name="position_start" value="<?php echo $year; ?>-01-01" aria-label="Fecha de ingreso del puesto"></label>
<label>Salario mensual del puesto · COP<input required class="form-control" type="number" name="position_salary" min="1" max="10000000000" step="0.01" value="<?php echo $h($plan['parameters']['ipc_pct']!==null && $plan['parameters']['previous_minimum']!==null?round($plan['parameters']['previous_minimum']*(1+$plan['parameters']['ipc_pct']/100),2):$plan['parameters']['minimum']); ?>" aria-label="Salario mensual del puesto · COP"></label>
<label>Referencia de exoneración<select required class="form-select" name="position_reference" aria-label="Referencia de exoneración"><option value="">Selecciona funcionario</option><?php foreach($savedPeople as $person): ?><option value="<?php echo $h($person['id']); ?>"><?php echo $h($person['name']); ?></option><?php endforeach; ?></select></label>
<label>ARL presupuestada · %<input required class="form-control" type="number" name="position_arl" min="0" max="100" step="any" aria-label="ARL presupuestada · %"></label></div>
<button class="btn btn-primary mt-3" type="submit">Crear puesto y guardar doce meses</button></form></details>
</section>
