<?php
declare(strict_types=1);
$creditGroup=$calculation['groups']['loans'];
if($config['loans_status']==='included' && $creditGroup['lines']): ?>
<details id="interest-reconciliation">
  <summary>Conciliar créditos vigentes: presupuesto y cuotas del banco</summary>
  <p class="note"><?php echo $monthly?'Criterio guardado: intereses de cada cuota en el mes de vencimiento. El presupuesto de créditos debe coincidir con las cuotas del banco del año seleccionado.':'Criterio guardado: prorrateo por días. Puede distribuir entre años y meses importes diferentes de los vencimientos bancarios.'; ?> El capital no forma parte del gasto de intereses.</p>
  <div class="scroll"><table class="table table-sm"><thead><tr><th>Crédito</th><th>Intereses presupuestados · <?php echo $year; ?></th><th>Intereses de cuotas · <?php echo $year; ?></th><th>Cuotas menos presupuesto</th></tr></thead><tbody>
  <?php foreach($creditGroup['lines'] as $credit): $expense=$total($credit['expense']);$paid=$total($credit['paid']); ?>
    <tr><th><?php echo $h($credit['name']); ?></th><td class="amount"><?php echo $money($expense); ?></td><td class="amount"><?php echo $money($paid); ?></td><td class="amount"><?php echo $money($expense===null||$paid===null?null:round($paid-$expense,2)); ?></td></tr>
  <?php endforeach; $expense=$total($creditGroup['months']);$paid=$total($creditGroup['paid']); ?>
  </tbody><tfoot><tr><th>Total créditos vigentes</th><td class="amount"><?php echo $money($expense); ?></td><td class="amount"><?php echo $money($paid); ?></td><td class="amount"><?php echo $money($expense===null||$paid===null?null:round($paid-$expense,2)); ?></td></tr></tfoot></table></div>
  <p class="note">En Academia → «Criterio mensual y conciliación» se explica cada alternativa. Guardar borrador conserva la propuesta; Guardar cuenta y aplicar al P&amp;G actualiza el resumen anual con créditos más propietarios y, cuando se elija, el nuevo préstamo.</p>
</details>
<?php endif; ?>
