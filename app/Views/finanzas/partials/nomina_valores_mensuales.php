<?php
declare(strict_types=1);
if ($readOnly) return;
$monthlyReady = $expected > 0 && count($plan['people']) > 0;
$versionsForInputs = isset($monthlyExpected) && is_array($monthlyExpected) ? $monthlyExpected : array_replace(array_fill(1, 12, 0), $monthlyInputs['versions']);
?>
<section class="panel" id="monthly-inputs-panel" aria-labelledby="monthly-inputs-heading">
  <?php if($groupUniformPlan!==null): ?><p class="alert alert-info">La dotación se presupuesta en un solo cuadro por número de empleados. <a href="<?php echo $h($base . \App\Controllers\PayrollUniformBudgetController::PATH . '?' . http_build_query($context)); ?>">Abrir presupuesto de dotaciones</a>. Aquí solo se diligencian comisiones.</p><?php endif; ?><h2 class="h5" id="monthly-inputs-heading">Comisiones y dotación por mes · <?php echo $year; ?></h2>
  <?php if ($monthlyInputsSaved): ?><div class="alert alert-success" role="status"><?php echo $h($message); ?></div><?php endif; ?>
  <p class="help">Asigna los valores de cada funcionario en un solo cuadro. Vacío = pendiente; 0 = sin presupuesto. Dotación: abril, agosto y diciembre, con un valor diferente por entrega si lo necesitas.</p>
  <?php if (!$monthlyReady): ?><p class="alert alert-light border">Agrega y guarda los funcionarios del mes consultado para habilitar este cuadro.</p><?php endif; ?>
  <form method="post" action="<?php echo $h($link()); ?>" id="payroll-monthly-inputs-form">
    <?php foreach ($context as $key => $value): ?><input type="hidden" name="<?php echo $h($key); ?>" value="<?php echo $h($value); ?>"><?php endforeach; ?>
    <input type="hidden" name="action" value="save_monthly_inputs"><input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>"><input type="hidden" name="expected" value="<?php echo $expected; ?>">
    <input type="hidden" name="payload"><input type="hidden" name="monthly_changes"><input type="hidden" name="monthly_expected" value="<?php echo $h(json_encode($versionsForInputs, JSON_THROW_ON_ERROR)); ?>">
    <fieldset <?php if (!$monthlyReady) echo 'disabled'; ?>>
      <div class="scroll-table annual-values-wrap"><table class="table annual-values-table"><thead><tr><th class="annual-name">Funcionario</th><th>Concepto · COP</th><?php foreach ($months as $number => $label): ?><th><?php echo $h($label); ?><small class="d-block fw-normal"><?php echo isset($monthlyInputs['versions'][$number]) ? 'Guardado' : 'Mes por crear'; ?></small></th><?php endforeach; ?><th>Total asignado</th></tr></thead><tbody>
      <?php foreach ($monthlyInputs['people'] as $row): foreach (($groupUniformPlan!==null?['commission'=>'Comisiones']:['commission' => 'Comisiones', 'uniform' => 'Dotación por entrega']) as $field => $label): ?>
        <tr data-monthly-row>
          <th class="annual-name" scope="row"><?php echo $h($row['name']); ?><div class="help fw-normal"><?php echo $h($row['role']); ?></div></th><td><?php echo $h($label); ?></td>
          <?php foreach ($months as $number => $monthLabel): $cell = $row['months'][$number]; $initial = $cell[$field]; $value = $initial;
            if (isset($monthlyChanges[$number][$row['id']]) && is_array($monthlyChanges[$number][$row['id']]) && array_key_exists($field, $monthlyChanges[$number][$row['id']])) {
                $postedValue = $monthlyChanges[$number][$row['id']][$field]; if ($postedValue === null || is_int($postedValue) || is_float($postedValue)) $value = $postedValue;
            }
            $scheduled = $field !== 'uniform' || isset(\App\Services\PayrollUniformService::DELIVERIES[$number]); ?>
            <td><?php if (!$scheduled): ?><span class="help">—</span><?php elseif (!$cell['enabled']): ?><span class="help" title="El funcionario no figura en la nómina guardada de este mes; copia primero su nómina.">Sin funcionario</span><?php elseif($field==='commission'&&($cell['commission_sales']??false)): ?><span data-monthly-auto="<?php echo $h($initial); ?>"><?php echo $initial===null?'Pendiente':$h(number_format((float)$initial,2,',','.')); ?></span><small class="d-block help"><?php echo ($cell['commission_rental']??false)?'Fuente automática de arriendos':'Comisiones de venta'; ?></small><?php elseif($field==='uniform'&&($cell['uniform_auto']??false)): ?><span data-monthly-auto="<?php echo $h($initial); ?>" title="Referencia por entrega; nómina verifica el derecho"><?php echo $h(number_format((float)$initial,2,',','.')); ?></span><small class="d-block help">Fórmula anual / 3</small><?php else: ?>
              <input class="form-control" type="number" min="0" max="<?php echo $field === 'uniform' ? '1000000000' : '10000000000'; ?>" step="0.01" placeholder="Pendiente" value="<?php echo $h($value ?? ''); ?>" aria-label="<?php echo $h($label . ' · ' . $row['name'] . ' · ' . $monthLabel); ?>" data-monthly-person="<?php echo $h($row['id']); ?>" data-monthly-field="<?php echo $field; ?>" data-monthly-month="<?php echo $number; ?>" data-initial="<?php echo $h($initial ?? ''); ?>">
            <?php endif; ?></td>
          <?php endforeach; ?><td class="num" data-monthly-total></td>
        </tr>
      <?php endforeach; endforeach; ?>
      <?php if (!$monthlyInputs['people']): ?><tr><td colspan="15" class="help py-4">Los funcionarios aparecerán aquí después de guardar la nómina.</td></tr><?php endif; ?>
      </tbody></table></div>
      <p class="help mt-3">El total suma los importes asignados e indica cuántos están pendientes. La nómina verifica el derecho a dotación y calcula su costo; un valor asignado no certifica una entrega. Los meses por crear tomarán salarios, aumentos, ARL y cuentas del mes consultado, con novedades reiniciadas y comisiones pendientes para quienes aún no tengan valor.</p>
      <button class="btn btn-primary" type="submit">Guardar valores mensuales</button> <button class="btn btn-outline-secondary" type="button" id="reset-monthly-inputs">Deshacer cambios del cuadro</button>
      <p class="help mt-2 mb-0" id="monthly-inputs-status" role="status">Solo se guardan los meses que modifiques. Si también editaste la nómina del mes consultado, sus cambios se guardarán en la misma operación. Se conserva el historial.</p>
    </fieldset>
  </form>
</section>
