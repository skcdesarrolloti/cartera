<?php declare(strict_types=1);
$resultChartPanels = [
  ['key'=>'monthly-money','title'=>'1A. Valores absolutos del mes: '.$selectedYear.' vs '.($selectedYear - 1),'canvas'=>'epyg-combo-chart','select'=>'epyg-money-monthly-series','buttons'=>'epyg-money-monthly-buttons','description'=>'epyg-monthly-money-description'],
  ['key'=>'monthly-growth','title'=>'1B. Variación relativa del mes y del acumulado (%)','canvas'=>'epyg-monthly-growth-chart','select'=>'epyg-series-a','buttons'=>'epyg-monthly-buttons','description'=>'epyg-monthly-description'],
  ['key'=>'yearly-money','title'=>'2A. Valores absolutos por año — últimos cinco años','canvas'=>'epyg-yearly-chart','select'=>'epyg-money-yearly-series','buttons'=>'epyg-money-yearly-buttons','description'=>'epyg-yearly-money-description'],
  ['key'=>'yearly-growth','title'=>'2B. Variación relativa por año (%)','canvas'=>'epyg-yearly-growth-chart','select'=>'epyg-yearly-series','buttons'=>'epyg-yearly-buttons','description'=>'epyg-yearly-description'],
];
?>
<details class="mb-3 screen-only" id="epyg-charts" open>
  <summary class="fw-semibold">Graficas del estado de resultados</summary>
  <div class="card shadow-sm mt-2"><div class="card-body">
    <p>Cada comparativo tiene dos gráficas lineales, una en pesos y otra en porcentaje, una debajo de otra. Al elegir un rubro se actualizan todas para consultar el mismo concepto. Al final de cada par se muestra el cambio acumulado al corte.</p>
    <?php foreach ($resultChartPanels as $panelIndex => $panel): ?>
      <?php if ($panelIndex > 0): ?><hr class="my-4"><?php endif; ?>
      <section data-epyg-panel="<?php echo $h($panel['key']); ?>">
        <h2 class="h6"><?php echo $h($panel['title']); ?></h2>
        <?php if ($panel['key'] === 'monthly-money'): ?>
          <p>Enero a diciembre: dos líneas, una por año, cuando hay registros. Cada punto muestra el resultado de ese mes en pesos, no el acumulado. El anio elegido se muestra hasta <?php echo $h($resultadoCutoffLabel); ?>.</p>
        <?php elseif ($panel['key'] === 'yearly-money'): ?>
          <p>De cada anio anterior se muestra el acumulado enero–diciembre; de <?php echo (int)$selectedYear; ?>, enero–<?php echo $h($resultadoCutoffLabel); ?>. Cada punto indica el periodo. Un periodo parcial no equivale a un cierre anual completo.</p>
        <?php elseif ($panel['key'] === 'monthly-growth'): ?>
          <p>Dos lineas: crecimiento de cada mes frente al mismo mes anterior y crecimiento acumulado enero–mes frente a igual periodo del anio anterior. El acumulado se calcula con los importes, sin sumar ni promediar porcentajes.</p>
        <?php else: ?>
          <p>Cada punto compara un anio completo con el anterior. Para <?php echo (int)$selectedYear; ?> se compara <strong>enero–<?php echo $h($resultadoCutoffLabel); ?> de <?php echo (int)$selectedYear; ?> con enero–<?php echo $h($resultadoCutoffLabel); ?> de <?php echo (int)($selectedYear - 1); ?></strong>.</p>
        <?php endif; ?>
        <div class="form-label">Rubro a consultar — <?php echo str_ends_with($panel['key'],'money') ? 'valores en pesos' : 'crecimiento en porcentaje'; ?></div>
        <div class="d-flex flex-wrap gap-2 mb-2" id="<?php echo $h($panel['buttons']); ?>">
          <?php foreach ($resultadoMetricOptions as $key => $label): $active = $key === 'ingresos_operacionales'; ?>
            <button type="button" class="btn btn-sm <?php echo $active ? 'btn-primary' : 'btn-outline-primary'; ?>" data-epyg-key="<?php echo $h($key); ?>" aria-pressed="<?php echo $active ? 'true' : 'false'; ?>"><?php echo $h($label); ?></button>
          <?php endforeach; ?>
        </div>
        <select id="<?php echo $h($panel['select']); ?>" class="d-none" aria-label="Rubro de <?php echo $h($panel['title']); ?>">
          <?php foreach ($resultadoMetricOptions as $key => $label): ?><option value="<?php echo $h($key); ?>" <?php echo $key === 'ingresos_operacionales' ? 'selected' : ''; ?>><?php echo $h($label); ?></option><?php endforeach; ?>
        </select>
        <p class="small text-muted" id="<?php echo $h($panel['description']); ?>" role="status"></p>
        <div style="position:relative;height:360px"><canvas id="<?php echo $h($panel['canvas']); ?>" role="img" aria-label="<?php echo $h($panel['title']); ?>"></canvas></div>
        <?php if (str_ends_with($panel['key'],'growth')): ?>
          <details class="mt-2"><summary>Ver importes base, porcentajes y motivos de puntos sin informacion</summary>
            <div class="table-responsive"><table class="table table-sm table-striped" id="epyg-<?php echo $panel['key'] === 'monthly-growth' ? 'monthly' : 'yearly'; ?>-growth-values"></table></div>
          </details>
          <p class="small mt-2">Si falta informacion o la base anterior es cero, no se dibuja un porcentaje. Una interrupcion no equivale a 0 %. El acumulado exige todos los meses del periodo en ambos anios. Un crecimiento de gastos no equivale necesariamente a mejora.</p>
        <?php elseif ($panel['key'] === 'yearly-money'): ?>
          <details class="small mt-2"><summary>Ver meses con registros para el rubro elegido</summary><p id="epyg-yearly-coverage"></p></details>
        <?php else: ?>
          <p class="small mt-2">Un mes sin registros interrumpe la línea; un cero informado y un resultado negativo se conservan. Cada mes debe contener su resultado individual, no un acumulado repetido.</p>
        <?php endif; ?>
        <?php if (str_ends_with($panel['key'],'growth')) require __DIR__.'/resultado_variacion_acumulada.php'; ?>
      </section>
    <?php endforeach; ?>
  </div></div>
</details>

