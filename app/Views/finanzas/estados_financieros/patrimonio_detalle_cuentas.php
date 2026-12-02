<section class="card shadow-sm mb-3" id="patrimonio-detalle-cuentas">
  <div class="card-body">
    <h2 class="h6">Detalle por cuenta de cada componente</h2>
    <p class="small text-muted">Abre un componente para ver los auxiliares que forman sus saldos. Se excluyen las cuentas padre para no duplicar importes. «Sin registro» se distingue de un saldo cero; al comparar un alta o una baja se usa cero solo como base matemática de la variación, no como saldo cargado.</p>
    <?php foreach ($patrimonioRows as $component): ?>
      <details class="border rounded mb-2" data-patrimonio-detalle>
        <summary class="p-3 fw-semibold"><span aria-hidden="true">＋ </span><?php echo $h((string)$component['label']); ?> · Cierre: <?php echo $formatPatrimonioMoney($component['saldo_final'] ?? null); ?> · <?php echo count($component['accounts'] ?? []); ?> cuentas</summary>
        <div class="px-3 pb-3">
          <?php if (empty($component['accounts'])): ?><p class="small mb-0">Sin cuentas de detalle registradas para este componente en los cortes comparados.</p>
          <?php else: ?><div class="table-responsive"><table class="table table-sm small align-middle mb-1"><thead><tr><th>Cuenta</th><th>Nombre registrado</th><th class="text-end">Dic <?php echo (int)$selectedYear-1; ?></th><th class="text-end"><?php echo $h((string)($monthLabels[$selectedMonth] ?? 'Mes')); ?> <?php echo (int)$selectedYear; ?></th><th class="text-end">Variación neta</th><th>Registros disponibles</th></tr></thead><tbody>
            <?php foreach ($component['accounts'] as $account): ?><tr>
              <td><?php echo $h((string)$account['cuenta_aux']); ?></td><td><?php echo $h((string)$account['nombre']); ?></td>
              <td class="text-end"><?php echo $account['present_initial'] ? $formatPatrimonioMoney($account['saldo_inicial']) : 'Sin registro'; ?></td>
              <td class="text-end"><?php echo $account['present_final'] ? $formatPatrimonioMoney($account['saldo_final']) : 'Sin registro'; ?></td>
              <td class="text-end"><?php echo $formatPatrimonioMoney($account['variacion_abs']); ?></td>
              <td><?php echo $account['present_initial'] && $account['present_final'] ? 'Ambos cortes' : ($account['present_final'] ? 'Solo cierre' : 'Solo apertura'); ?></td>
            </tr><?php endforeach; ?>
            <tr class="fw-semibold table-light"><td colspan="2">Total del componente</td><td class="text-end"><?php echo $formatPatrimonioMoney($component['saldo_inicial']); ?></td><td class="text-end"><?php echo $formatPatrimonioMoney($component['saldo_final']); ?></td><td class="text-end"><?php echo $formatPatrimonioMoney($component['variacion_abs']); ?></td><td></td></tr>
          </tbody></table></div><?php endif; ?>
        </div>
      </details>
    <?php endforeach; ?>
  </div>
</section>
