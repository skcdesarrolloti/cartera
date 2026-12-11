<?php
declare(strict_types=1);
$creditGroup=$calculation['groups']['loans'];
if($config['loans_status']==='included' && $creditGroup['lines']): ?>
<details id="interest-reconciliation">
  <summary>Conciliar créditos vigentes: gasto del año y pagos al banco</summary>
  <p class="note">La cuenta 53052005 suma los intereses causados en <?php echo $year; ?>. Los pagos de las cuotas pueden corresponder parcialmente al año anterior o al siguiente. El capital no forma parte del gasto de intereses.</p>
  <div class="scroll"><table class="table table-sm"><thead><tr><th>Crédito</th><th>Gasto causado · <?php echo $year; ?></th><th>Intereses a pagar · <?php echo $year; ?></th><th>Pagos menos gasto</th></tr></thead><tbody>
  <?php foreach($creditGroup['lines'] as $credit): $expense=$total($credit['expense']);$paid=$total($credit['paid']); ?>
    <tr><th><?php echo $h($credit['name']); ?></th><td class="amount"><?php echo $money($expense); ?></td><td class="amount"><?php echo $money($paid); ?></td><td class="amount"><?php echo $money($expense===null||$paid===null?null:round($paid-$expense,2)); ?></td></tr>
  <?php endforeach; $expense=$total($creditGroup['months']);$paid=$total($creditGroup['paid']); ?>
  </tbody><tfoot><tr><th>Total créditos vigentes</th><td class="amount"><?php echo $money($expense); ?></td><td class="amount"><?php echo $money($paid); ?></td><td class="amount"><?php echo $money($expense===null||$paid===null?null:round($paid-$expense,2)); ?></td></tr></tfoot></table></div>
  <p class="note">En Academia → «Conciliación entre gasto y pagos» se explica el reparto por fechas. Guardar borrador conserva la propuesta; Guardar cuenta y aplicar al P&amp;G actualiza el resumen anual con créditos más propietarios y, cuando se elija, el nuevo préstamo.</p>
</details>
<?php endif; ?>
