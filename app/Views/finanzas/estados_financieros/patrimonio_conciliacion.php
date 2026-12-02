<?php
$controls = (array)(($patrimonioReport ?? [])['controls'] ?? []);
$difference = $controls['profit_difference'] ?? null;
$balanceDifference = $patrimonioSummary['balance_difference'] ?? null;
$isReconciled = $difference !== null && abs((float)$difference) <= 0.01;
$cut = (string)($monthLabels[(int)$selectedMonth] ?? 'Mes') . ' ' . (int)$selectedYear;
?>
<div class="card shadow-sm mb-3" id="patrimonio-conciliacion">
  <div class="card-body">
    <h2 class="h6">Conciliacion del patrimonio con balance y resultados</h2>
    <p class="small mb-2">Gestion: <?php echo $h($selectedAreaName); ?> · Perfil: <?php echo $h(strtoupper($selectedIncomeProfile)); ?>.
      Apertura: Dic <?php echo (int)($selectedYear - 1); ?>; cierre: <?php echo $h($cut); ?>.
      Se consultan saldos reales del balance: fuente inicial <?php echo $h((string)($patrimonioSummary['opening_source'] ?? 'sin_datos')); ?>,
      fuente final <?php echo $h((string)($patrimonioSummary['source'] ?? 'sin_datos')); ?>.</p>
    <div class="alert <?php echo $isReconciled ? 'alert-success' : 'alert-warning'; ?> py-2 small">
      <strong><?php echo $isReconciled ? 'La utilidad coincide entre informes.' : 'Conciliacion pendiente con el estado de resultados.'; ?></strong>
      El cuadre Activo − Pasivo − Patrimonio es <?php echo $formatPatrimonioMoney($balanceDifference); ?>.
      Este control es independiente de la coincidencia de la utilidad. No se realizan ajustes al patrimonio.
    </div>
    <?php if (($patrimonioSummary['opening_balance_difference'] ?? null) !== null && abs((float)$patrimonioSummary['opening_balance_difference']) > 0.01): ?>
      <p class="small text-danger">Control del balance de apertura (Dic <?php echo (int)($selectedYear - 1); ?>): Activo − Pasivo − Patrimonio = <?php echo $formatPatrimonioMoney($patrimonioSummary['opening_balance_difference']); ?>. Esta diferencia pertenece al corte anterior y se conserva para revision.</p>
    <?php endif; ?>
    <div class="table-responsive">
      <table class="table table-sm mb-2">
        <tbody>
          <tr><th>Patrimonio inicial · Dic <?php echo (int)($selectedYear - 1); ?></th><td class="text-end"><?php echo $formatPatrimonioMoney($patrimonioSummary['saldo_inicial'] ?? null); ?></td></tr>
          <tr><th>Patrimonio final · <?php echo $h($cut); ?></th><td class="text-end"><?php echo $formatPatrimonioMoney($patrimonioSummary['saldo_final'] ?? null); ?></td></tr>
          <tr><th>Cambio neto del patrimonio</th><td class="text-end"><?php echo $formatPatrimonioMoney($patrimonioSummary['variacion_abs'] ?? null); ?></td></tr>
          <tr><th>Utilidad acumulada enero–corte · Estado de resultados</th><td class="text-end"><?php echo $formatPatrimonioMoney($controls['profit'] ?? null); ?></td></tr>
          <tr><th>Resultado del ejercicio · Cuentas 36 del balance</th><td class="text-end"><?php echo $formatPatrimonioMoney($controls['balance_profit'] ?? null); ?></td></tr>
          <tr class="<?php echo $isReconciled ? '' : 'table-warning'; ?>"><th>Diferencia: utilidad de resultados − cuentas 36</th><td class="text-end fw-semibold"><?php echo $formatPatrimonioMoney($difference); ?></td></tr>
          <tr><th>Cambio patrimonial menos resultado del ejercicio registrado</th><td class="text-end"><?php echo $formatPatrimonioMoney($controls['other_equity_change'] ?? null); ?></td></tr>
        </tbody>
      </table>
    </div>
    <p class="small mb-0">El ultimo renglon es un residual por explicar con soportes de aportes, dividendos, reservas, traslados y otros movimientos. No se identifica automaticamente como ajuste ni se lleva al patrimonio.</p>
    <details class="mt-3">
      <summary class="small fw-semibold">Revisar la conciliacion mes a mes</summary>
      <p class="small mt-2 mb-1">Esta tabla calcula las diferencias con los saldos que están guardados actualmente en la gestión consultada. No certifica que todos los meses hayan sido reemplazados con el último Excel. Actualizar la carpeta app cambia el programa; no vuelve a cargar los balances.</p>
      <p class="small text-muted mb-2">La última columna identifica el último reemplazo confirmado de cada mes. «Sin reemplazo verificable» no significa que el mes esté vacío: puede contener datos de cargas anteriores sin historial. La fecha y el archivo respaldan la carga registrada; no certifican por sí solos su cuadre.</p>
      <div class="table-responsive mt-2"><table class="table table-sm small">
        <thead><tr><th>Corte</th><th class="text-end">Utilidad acumulada · Resultados</th><th class="text-end">Resultado · Cuentas 36</th><th class="text-end">Diferencia entre utilidades</th><th class="text-end">Activo − Pasivo − Patrimonio</th><th>Historial de reemplazo del balance</th></tr></thead>
        <tbody>
        <?php foreach ($patrimonioMonthlyRows as $auditMonth):
          if ((int)$auditMonth['mes'] > $selectedMonth) continue;
          $pyg = $auditMonth['resultado_acumulado'] ?? null;
          $equityProfit = $auditMonth['resultado_balance'] ?? null;
          $gap = $pyg !== null && $equityProfit !== null ? round($pyg - $equityProfit, 2) : null;
        ?>
          <tr><th><?php echo $h((string)$auditMonth['label'] . ' ' . $selectedYear); ?></th>
            <td class="text-end"><?php echo $formatPatrimonioMoney($pyg); ?></td>
            <td class="text-end"><?php echo $formatPatrimonioMoney($equityProfit); ?></td>
            <td class="text-end <?php echo $gap !== null && abs($gap) > 0.01 ? 'text-danger' : ''; ?>"><?php echo $formatPatrimonioMoney($gap); ?></td>
            <td class="text-end"><?php echo $formatPatrimonioMoney($auditMonth['balance_difference'] ?? null); ?></td>
            <td><?php if (!empty($auditMonth['replacement'])): ?><span class="d-block"><?php echo $h((string)$auditMonth['replacement']['created_at']); ?></span><span class="small text-muted"><?php echo $h((string)$auditMonth['replacement']['archivo']); ?></span><?php else: ?><span class="text-muted">Sin reemplazo verificable en el historial</span><?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </details>
  </div>
</div>
<details class="mb-3" open id="patrimonio-academia">
  <summary class="fw-semibold">Academia: para que sirve este informe y como leerlo</summary>
  <div class="card shadow-sm mt-2"><div class="card-body small">
    <p><strong>Utilidad practica.</strong> Explica como cambia la participacion contable de los socios. Como analista, distingue crecimiento por utilidades, nuevos aportes, distribuciones y otros cambios; no todo aumento del patrimonio proviene de la operacion ni significa efectivo disponible.</p>
    <p><strong>Lectura de las cuentas.</strong> El grupo 36 corresponde al resultado del ejercicio y el 37 a resultados de ejercicios anteriores. Trasladar utilidades a reservas o a resultados anteriores cambia la composicion y puede dejar intacto el patrimonio total.</p>
    <p><strong>Calculos.</strong> Cambio neto = saldo final − saldo inicial. Variacion % = cambio neto / ABS(saldo inicial) × 100. Si la base es cero o falta un corte, el porcentaje es N/A. Los aumentos y disminuciones mostrados son cambios netos por componente; pueden compensar movimientos internos y no equivalen a todos los debitos y creditos del periodo.</p>
    <p><strong>Dos comprobaciones diferentes.</strong> El balance debe cumplir Activo = Pasivo + Patrimonio. Ademas, el resultado acumulado del ejercicio debe conciliarse con resultados, con la misma gestion, perfil y periodo. Que el primer control cuadre no resuelve el segundo.</p>
    <p><strong>Graficas.</strong> La comparacion mensual usa saldos al cierre del mismo mes de ambos anios; diciembre anual no se repite en otros meses. El historico usa diciembre de los cuatro anios anteriores y el corte seleccionado del actual. Sin datos queda sin punto; cero registrado conserva su valor. Los cortes parciales no son cierres anuales.</p>
    <p class="mb-0"><strong>Alcance.</strong> Esta vista compara saldos de apertura y cierre. Para explicar todos los movimientos del estado de cambios se necesitan soportes de operaciones con socios, resultado integral, reclasificaciones y correcciones.
      Referencia conceptual: material educativo IFRS, módulo 6.</p>
  </div></div>
</details>
