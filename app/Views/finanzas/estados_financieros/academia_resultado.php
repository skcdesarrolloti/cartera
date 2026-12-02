<?php
declare(strict_types=1);
$academicCurrentIncome = 0.0; $academicPreviousIncome = 0.0;
$academicCurrentPresent = false; $academicPreviousPresent = false;
$academicIncomeMonths = [];
foreach (range(1, $resultadoCutoffMonth) as $m) {
  $currentValue = $resultadoChartService->value($resultadoMonthlyByMes[$m] ?? [], 'ingresos_operacionales');
  $previousValue = $resultadoChartService->value($resultadoCompareMonthlyByMes[$m] ?? [], 'ingresos_operacionales');
  if ($currentValue !== null) { $academicCurrentIncome += $currentValue; $academicCurrentPresent = true; }
  if ($previousValue !== null) { $academicPreviousIncome += $previousValue; $academicPreviousPresent = true; }
  $academicIncomeMonths[] = ['month'=>$m, 'actual'=>$currentValue, 'previous'=>$previousValue,
    'accum'=>$academicCurrentPresent ? $academicCurrentIncome : null];
}
$academicTotalIncome = (float)($resultadoByCode['ING_TOTAL']['acum_resultado'] ?? 0.0);
$academicParticipation = $academicCurrentPresent && abs($academicTotalIncome) > 0.000001 ? $academicCurrentIncome / $academicTotalIncome * 100 : null;
$academicMoney = static fn($value): string => $value === null ? 'Sin informacion' : $formatMoney($value);
$academicPercent = static fn($value): string => $value === null ? 'N/A' : number_format($value, 2, ',', '.') . '%';
$academicGrowth = $resultadoMonthlyGrowthMap['ingresos_operacionales']['points'][$resultadoCutoffMonth - 1];
?>
<details class="mb-3 screen-only" id="academia-resultado" open>
  <summary class="fw-semibold">Academia: mes, acumulado y porcentajes del estado de resultados</summary>
  <div class="card shadow-sm mt-2"><div class="card-body">
    <h3 class="h6">Como leer las nuevas lineas de crecimiento (%)</h3>
    <p>La linea del mes compara cada mes de <?php echo (int)$selectedYear; ?> con el mismo mes de <?php echo (int)($selectedYear - 1); ?>. La linea acumulada compara enero hasta ese mes de ambos anios. Las graficas usan siempre el anio inmediatamente anterior; las tablas conservan el anio que elegiste en el filtro de comparacion.</p>
    <div class="row g-3 mb-3">
      <div class="col-lg-6">
        <p><code>Crecimiento del mes (%) = (mes actual − mismo mes anterior) / ABS(mismo mes anterior) × 100</code></p>
        <p>Ingresos operacionales de <?php echo $h($resultadoCutoffLabel); ?>:
          <?php echo $academicMoney($academicGrowth['monthly']['actual']); ?> frente a <?php echo $academicMoney($academicGrowth['monthly']['previous']); ?>;
          crecimiento <strong><?php echo $academicPercent($academicGrowth['monthly']['pct']); ?></strong>.</p>
      </div>
      <div class="col-lg-6">
        <p><code>Crecimiento acumulado (%) = (suma enero–mes actual − suma enero–mes anterior) / ABS(suma enero–mes anterior) × 100</code></p>
        <p>Acumulado enero–<?php echo $h($resultadoCutoffLabel); ?>:
          <?php echo $academicMoney($academicGrowth['accumulated']['actual']); ?> frente a <?php echo $academicMoney($academicGrowth['accumulated']['previous']); ?>;
          crecimiento <strong><?php echo $academicPercent($academicGrowth['accumulated']['pct']); ?></strong>.</p>
      </div>
    </div>
    <p><strong>No se suman ni se promedian porcentajes mensuales.</strong> Primero se suman los importes de cada anio y despues se calcula el porcentaje. Un mes puede caer y el acumulado seguir creciendo. La distancia entre ambas lineas se expresa en puntos porcentuales.</p>
    <p>La grafica anual compara enero–diciembre con enero–diciembre del anio anterior. El ultimo anio compara enero–<?php echo $h($resultadoCutoffLabel); ?> con ese mismo periodo anterior. Se consultan seis anios fuente para mostrar cinco tasas; el anio base adicional no se dibuja.</p>
    <ul class="small">
      <li>Base anterior cero: porcentaje N/A; el cambio en pesos sigue disponible cuando existen ambos importes.</li>
      <li>Mes faltante: no se inventa un cero ni se une la linea a traves del dato ausente. El acumulado queda sin porcentaje si falta cualquier mes del periodo en alguno de los dos anios.</li>
      <li>Un importe actual cero con base anterior positiva representa una caida del 100 %. Una base negativa usa ABS(base); revisa los importes y el paso de perdida a utilidad.</li>
      <li>Crecimiento positivo de gastos no equivale necesariamente a mejora. Estas tasas no se componen como rendimientos financieros ni proyectan el cierre anual.</li>
      <li>Tener registros en todos los meses no certifica que se hayan cargado todas las cuentas. El perfil y la clasificacion configurada se aplican a ambos periodos.</li>
    </ul>
    <hr>
    <p><strong>Periodos de las tablas:</strong> mes de <?php echo $h($resultadoCutoffLabel); ?> y acumulado enero–<?php echo $h($resultadoCutoffLabel); ?> de <?php echo (int)$selectedYear; ?>, frente a los mismos periodos de <?php echo (int)$selectedCompareYear; ?>. El historico de cinco anios se presenta aparte.</p>
    <div class="row g-3">
      <div class="col-lg-6">
        <h3 class="h6">Ingresos operacionales: de donde salen</h3>
        <p>Se suman los resultados mensuales de las cuentas clasificadas como ingresos operacionales, segun la gestion y el perfil del informe. Por defecto corresponde al grupo 41; una reclasificacion configurada puede trasladar una cuenta a ingresos no operacionales sin cambiar su codigo ni su saldo. Se usan cuentas de detalle para evitar sumar un subtotal y sus auxiliares dos veces.</p>
        <p><code>Acumulado enero–corte = suma de los resultados de cada mes cargado hasta el corte</code></p>
        <p>En <?php echo $h($resultadoCutoffLabel); ?>: <strong><?php echo $academicMoney($resultadoChartService->value($resultadoCutoffRow, 'ingresos_operacionales')); ?></strong>.
          Acumulado registrado enero–<?php echo $h($resultadoCutoffLabel); ?>: <strong><?php echo $academicMoney($academicCurrentPresent ? $academicCurrentIncome : null); ?></strong>.</p>
        <p class="small">La carga debe contener resultados individuales de cada mes. Si enero es $100 y febrero $130, el acumulado es $230. Si febrero ya contiene $230 acumulados, no debe sumarse otra vez: hay que revisar el origen antes de cargar. El aplicativo no puede deducir ese significado solo a partir de los importes.</p>
      </div>
      <div class="col-lg-6">
        <h3 class="h6">Vertical: cuanto representa cada rubro</h3>
        <p><code>Participacion (%) = valor del rubro / ingresos totales del mismo periodo × 100</code></p>
        <p>Los ingresos totales corresponden a operacionales mas no operacionales. Ejemplo del acumulado: <?php echo $academicMoney($academicCurrentPresent ? $academicCurrentIncome : null); ?> / <?php echo $formatMoney($academicTotalIncome); ?> × 100 = <strong><?php echo $academicPercent($academicParticipation); ?></strong>.</p>
        <p>La utilidad operacional es un importe en pesos. Su margen operacional (%) se calcula sobre <strong>ingresos operacionales</strong>; no equivale a la participacion sobre ingresos totales que muestran estas tablas.</p>
      </div>
      <div class="col-lg-6">
        <h3 class="h6">Horizontal: cuanto cambio</h3>
        <p><code>Variacion en pesos = actual − anterior</code><br><code>Variacion (%) = (actual − anterior) / ABS(anterior) × 100</code></p>
        <p>Compara mes con el mismo mes, o enero–corte con enero–corte. No compara un mes con un acumulado. Si falta el periodo anterior, la comparacion no esta disponible. Si la base es cero, el porcentaje es N/A; el cambio en pesos puede calcularse si existen ambos datos. ABS es la convencion del aplicativo para bases negativas.</p>
      </div>
      <div class="col-lg-6">
        <h3 class="h6">Utilidad y controles de lectura</h3>
        <p>Utilidad operacional = ingresos operacionales − costos y gastos operacionales. Resultado antes de impuestos = utilidad operacional + otros ingresos − gastos no operacionales. Utilidad neta = resultado antes de impuestos − impuesto registrado.</p>
        <p class="small">Depreciacion, intereses y ganancias extraordinarias pueden estar incluidos en otros rubros: no deben restarse o sumarse otra vez al leer el resumen. Un impuesto sin registrar no demuestra que no exista obligacion. Los semaforos son orientaciones del aplicativo, no una certificacion NIIF. Un ingreso contable no equivale necesariamente a dinero recaudado.</p>
      </div>
    </div>
    <details class="mt-2"><summary>Comprobar ingresos operacionales: mes y acumulado</summary>
      <div class="table-responsive"><table class="table table-sm table-striped"><thead><tr><th>Mes</th><th>Resultado <?php echo (int)$selectedYear; ?></th><th>Resultado <?php echo (int)$selectedCompareYear; ?></th><th>Acumulado registrado <?php echo (int)$selectedYear; ?></th></tr></thead>
        <tbody><?php foreach ($academicIncomeMonths as $row): ?><tr><td><?php echo $h($monthLabels[$row['month']]); ?></td><td><?php echo $academicMoney($row['actual']); ?></td><td><?php echo $academicMoney($row['previous']); ?></td><td><?php echo $academicMoney($row['accum']); ?></td></tr><?php endforeach; ?></tbody>
      </table></div>
      <p class="small">El acumulado suma los meses registrados; no confirma por si solo que el periodo este completo. Sin informacion no significa cero.</p>
    </details>
  </div></div>
</details>
