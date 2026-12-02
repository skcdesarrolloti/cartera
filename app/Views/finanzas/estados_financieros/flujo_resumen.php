<?php
$flowRead = static function (string $key) use ($flujoCajaSummary): ?float {
  $value = $flujoCajaSummary[$key] ?? null;
  return is_numeric($value) && is_finite((float)$value) ? (float)$value : null;
};
$flowInitial = $flowRead('efectivo_inicial');
$flowFinal = $flowRead('efectivo_final');
$flowChange = $flowRead('variacion_efectivo');
$flowOperation = $flowRead('flujo_operacion_indirecto');
$flowInvestment = $flowRead('flujo_inversion');
$flowFinancing = $flowRead('flujo_financiacion');
$flowExplained = $flowOperation !== null && $flowInvestment !== null && $flowFinancing !== null ? round($flowOperation + $flowInvestment + $flowFinancing, 2) : null;
$flowUnexplained = $flowChange !== null && $flowExplained !== null ? round($flowChange - $flowExplained, 2) : null;
$flowExpectedFinal = $flowInitial !== null && $flowExplained !== null ? round($flowInitial + $flowExplained, 2) : null;
$flowShow = static fn(?float $value): string => $value === null ? 'Sin información' : '$' . number_format(abs($value) < 0.005 ? 0.0 : $value, 2, ',', '.');
?>
<style>
.fc-operation{--fc-color:#1d4ed8;--fc-bg:#eff6ff}.fc-investment{--fc-color:#7e22ce;--fc-bg:#faf5ff}.fc-financing{--fc-color:#0f766e;--fc-bg:#f0fdfa}.fc-reconciliation{--fc-color:#475569;--fc-bg:#f1f5f9}
.fc-category>th,.fc-category>td{background:var(--fc-bg)!important;color:#182b42}.fc-category>th:first-child{border-left:5px solid var(--fc-color)}
.fc-section-title th{background:var(--fc-color)!important;color:white!important;padding:.65rem}
.fc-key{display:inline-block;border-left:5px solid var(--fc-color);background:var(--fc-bg);color:#182b42;padding:.45rem .7rem;margin:.2rem;font-weight:600}
@media print{.fc-category>th:first-child{border-left:5px solid var(--fc-color)!important}.fc-section-title th{color:#182b42!important;border-left:5px solid var(--fc-color)}}
</style>
<div class="card shadow-sm mb-3 screen-only" id="flujo-resumen-claro">
  <div class="card-body">
    <h2 class="h5">El flujo de caja, en pocas cifras</h2>
    <p class="mb-2">Compara <strong><?php echo $h($flujoPeriodoCompararLabel); ?></strong> con <strong><?php echo $h($flujoPeriodoActualLabel); ?></strong>. Primero revisa los saldos usados por el informe y después su explicación del cambio.</p>
    <div class="row g-3 mb-3">
      <div class="col-md-4"><div class="border rounded p-3 h-100"><div class="small text-muted">Efectivo al inicio · <?php echo $h($flujoPeriodoCompararLabel); ?></div><div class="h5 mb-0 mt-1"><?php echo $flowShow($flowInitial); ?></div></div></div>
      <div class="col-md-4"><div class="border rounded p-3 h-100"><div class="small text-muted">Efectivo al corte · <?php echo $h($flujoPeriodoActualLabel); ?></div><div class="h5 mb-0 mt-1"><?php echo $flowShow($flowFinal); ?></div></div></div>
      <div class="col-md-4"><div class="border rounded p-3 h-100"><div class="small text-muted">Cambio entre los cortes</div><div class="h5 mb-0 mt-1"><?php echo $flowShow($flowChange); ?></div><div class="small"><?php echo $flowChange === null ? 'Sin información suficiente.' : ($flowChange > 0 ? 'El saldo de efectivo aumentó.' : ($flowChange < 0 ? 'El saldo de efectivo disminuyó.' : 'El saldo de efectivo no cambió.')); ?></div></div></div>
    </div>
    <h3 class="h6">¿Cómo explica el modelo ese cambio?</h3>
    <p class="small"><span class="fc-key fc-operation">Operación · actividad habitual</span><span class="fc-key fc-investment">Inversión · activos e inversiones</span><span class="fc-key fc-financing">Financiación · deuda y capital</span></p>
    <div class="table-responsive"><table class="table table-sm align-middle mb-2">
      <thead><tr><th>Concepto</th><th>Qué representa</th><th class="text-end">Importe calculado</th></tr></thead>
      <tbody>
        <tr class="fc-category fc-operation"><th>Operación</th><td>Actividad habitual del negocio, reconstruida con resultados y cambios en cuentas por cobrar, inventarios y cuentas por pagar.</td><td class="text-end"><?php echo $flowShow($flowOperation); ?></td></tr>
        <tr class="fc-category fc-investment"><th>Inversión</th><td>Estimación: menos la variación de activos de los grupos 15–19, excluyendo la depreciación acumulada 1592. Los pagos, ventas y otros movimientos sin efectivo requieren verificación.</td><td class="text-end"><?php echo $flowShow($flowInvestment); ?></td></tr>
        <tr class="fc-category fc-financing"><th>Financiación</th><td>Estimación de cambios de deuda, aportes y dividendos; requiere verificar desembolsos y pagos efectivos.</td><td class="text-end"><?php echo $flowShow($flowFinancing); ?></td></tr>
        <tr class="table-light"><th colspan="2">Suma de los tres componentes</th><td class="text-end fw-semibold"><?php echo $flowShow($flowExplained); ?></td></tr>
        <tr><th colspan="2">Cambio de efectivo usado por el informe</th><td class="text-end"><?php echo $flowShow($flowChange); ?></td></tr>
        <tr class="<?php echo $flowUnexplained !== null && abs($flowUnexplained) > 0.01 ? 'table-warning' : ''; ?>"><th colspan="2">Diferencia pendiente de explicar · cambio de efectivo menos suma de componentes</th><td class="text-end fw-semibold"><?php echo $flowShow($flowUnexplained); ?></td></tr>
      </tbody>
    </table></div>
    <h3 class="h6 mt-3">Saldo de caja y flujo: no son la misma cifra</h3>
    <p class="small">El efectivo al corte es lo que muestra el balance en esa fecha. El flujo neto es cuánto explican Operación + Inversión + Financiación del cambio ocurrido entre los cortes. Para compararlos, primero se suma el efectivo inicial al flujo neto.</p>
    <div class="table-responsive"><table class="table table-sm small"><tbody>
      <tr><th>Efectivo inicial</th><td class="text-end"><?php echo $flowShow($flowInitial); ?></td></tr>
      <tr><th>+ Flujo neto calculado · tres componentes</th><td class="text-end"><?php echo $flowShow($flowExplained); ?></td></tr>
      <tr><th>= Efectivo final explicado por el modelo</th><td class="text-end"><?php echo $flowShow($flowExpectedFinal); ?></td></tr>
      <tr><th>Efectivo final observado en el balance</th><td class="text-end"><?php echo $flowShow($flowFinal); ?></td></tr>
      <tr><th>Diferencia pendiente · observado menos explicado</th><td class="text-end fw-semibold"><?php echo $flowShow($flowUnexplained); ?></td></tr>
    </tbody></table></div>
    <p class="small"><strong>El signo se interpreta según la fila:</strong> en el total de un componente, positivo indica generación neta y negativo uso neto de efectivo estimado. En la diferencia de conciliación, positivo o negativo solo indica qué lado de la comparación es mayor. El tamaño de la diferencia sin signo es su valor absoluto; no indica entrada ni salida.</p>
    <div class="alert <?php echo $flowUnexplained !== null && abs($flowUnexplained) <= 0.01 ? 'alert-light border' : 'alert-warning'; ?> small mb-2">
      <?php if ($flowUnexplained === null): ?>
        <strong>No hay información suficiente para conciliar.</strong>
      <?php elseif (abs($flowUnexplained) > 0.01): ?>
        <strong>La explicación todavía no concilia.</strong> Diferencia con signo: <?php echo $flowShow($flowUnexplained); ?>.
        <?php if ($flowUnexplained > 0): ?>El cambio observado del efectivo es mayor que el explicado por los tres componentes.<?php else: ?>Los tres componentes calculados explican un cambio mayor que el observado en efectivo.<?php endif; ?>
        Esto indica qué lado de la comparación es mayor; no demuestra por sí solo una pérdida, un pago de más ni dinero disponible. No se convierte en ajuste automático.
      <?php else: ?>
        <strong>La suma coincide aritméticamente con el cambio de efectivo.</strong> Aun así, deben verificarse fuentes, clasificación y movimientos sin efectivo.
      <?php endif; ?>
    </div>
    <p class="small text-muted mb-0">Es una reconstrucción a partir de saldos y resultados. No equivale a un detalle bancario de cobros y pagos ni certifica caja disponible para repartir. Un saldo contable puede incluir recursos de terceros o restringidos. Las fuentes y los movimientos sin efectivo deben verificarse antes de usarlo para decisiones de pago. El lector vigente puede recurrir al presupuesto cuando un resultado mensual es cero: comprueba el origen de los cortes.</p>
    <?php if (array_key_exists('pago_impuesto_verificado', $flujoCajaSummary) && !$flujoCajaSummary['pago_impuesto_verificado']): ?>
      <p class="small text-danger mt-2 mb-0"><strong>Pago de impuestos pendiente de verificar:</strong> la referencia del PYG es <?php echo $flowShow($flowRead('impuesto_usado')); ?>. Se conserva el cero registrado y no se estima un porcentaje sobre la utilidad. Este dato no certifica el pago efectivo.</p>
    <?php endif; ?>
  </div>
</div>
