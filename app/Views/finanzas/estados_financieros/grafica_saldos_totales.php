<?php declare(strict_types=1); ?>
<div class="col-12">
<div class="accordion-item mb-2">
  <h2 class="accordion-header" id="balanceChartHeadingTotals">
    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#balanceChartTotals" aria-expanded="true" aria-controls="balanceChartTotals">
      2. Comparativo anual — diciembre y corte actual
    </button>
  </h2>
  <div id="balanceChartTotals" class="accordion-collapse collapse show" aria-labelledby="balanceChartHeadingTotals">
    <div class="accordion-body">
      <p><strong>Una barra por anio para el rubro seleccionado.</strong> Se toma diciembre de cada anio anterior y, para <?php echo (int)$selectedYear; ?>, el saldo de <?php echo $h($monthLabels[$selectedMonth]); ?>. El anio en curso no se presenta como cierre de diciembre.</p>
      <p class="small">Esta vista compara cierres anuales con el avance del anio seleccionado; los cortes pueden ser distintos. Para comparar el mismo mes utiliza la primera grafica. No se suman saldos entre meses ni se ajusta el patrimonio.</p>
      <p class="small text-muted">Ultimos cinco anios: <?php echo (int)($selectedYear - 4); ?>–<?php echo (int)$selectedYear; ?>. Si no existe diciembre de un anio anterior, queda indicado como sin datos, sin tomar otro mes en su lugar.</p>
      <?php if ($balanceClosingTotals['rows'] === []): ?>
        <div class="alert alert-info">No hay saldos disponibles para esta ventana y gestion.</div>
      <?php else: ?>
        <div class="form-label">Variable de saldos al cierre</div>
        <div class="d-flex flex-wrap gap-2 mb-2" id="balance-closing-buttons">
          <button type="button" class="btn btn-sm btn-outline-primary" data-balance-closing-key="resumen" aria-pressed="false">Resumen: activo, pasivo y patrimonio</button>
          <?php foreach ($balanceMetricOptions as $metricKey => $metricLabel): ?>
            <button type="button" class="btn btn-sm <?php echo $metricKey === 'activo_total' ? 'btn-primary' : 'btn-outline-primary'; ?>" data-balance-closing-key="<?php echo $h($metricKey); ?>" aria-pressed="<?php echo $metricKey === 'activo_total' ? 'true' : 'false'; ?>"><?php echo $h($metricLabel); ?></button>
          <?php endforeach; ?>
        </div>
        <p class="small text-muted" id="balance-closing-description" role="status">Activo total: diciembre de anios anteriores y corte seleccionado actual.</p>
        <div style="position:relative;height:380px"><canvas id="balance-closing-totals-chart" role="img" aria-label="Comparativo anual de saldos al cierre del corte indicado. Los importes estan disponibles en la tabla de cortes."></canvas></div>
        <p class="small mt-2">Utilidad: comparar los recursos con las obligaciones y el patrimonio, detectar cambios de estructura y revisar la evolucion entre cierres. Son saldos cargados; su representacion no certifica que el balance cuadre.</p>
        <details class="mt-2">
          <summary>Ver los 11 rubros y el control de cuadre por corte</summary>
          <div class="table-responsive"><table class="table table-sm table-striped">
            <thead><tr><th>Corte</th><?php foreach ($balanceMetricOptions as $metricLabel): ?><th><?php echo $h($metricLabel); ?></th><?php endforeach; ?><th>Activo − Pasivo − Patrimonio</th></tr></thead>
            <tbody><?php foreach ($balanceClosingTotals['rows'] as $row): ?><tr>
              <td><?php echo $h($row['label']); ?><?php echo $row['source'] === 'anual' ? ' (cierre anual)' : ''; ?></td>
              <?php foreach ([...array_keys($balanceMetricOptions), 'difference'] as $key): ?><td class="text-nowrap"><?php echo $row[$key] === null ? 'Sin datos' : $formatMoney($row[$key]); ?></td><?php endforeach; ?>
            </tr><?php endforeach; ?></tbody>
          </table></div>
        </details>
      <?php endif; ?>
    </div>
  </div>
</div>

</div>
