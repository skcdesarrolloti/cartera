<section class="card shadow-sm mb-3 screen-only" id="patrimonio-graficas-verticales">
  <div class="card-body">
    <h2 class="h6">Gráficas del patrimonio</h2>
    <p class="small text-muted">Cada gráfica tiene su propio selector. Los importes representan saldos o cambios netos del componente elegido. El histórico muestra los últimos cinco años: diciembre de los anteriores y el corte seleccionado del actual. Los meses sin información quedan sin punto.</p>
    <?php foreach ([
      ['title'=>'1. Comparativo de saldos y variaciones','label'=>'Variable del comparativo','select'=>'patrimonio-current-series-top','canvas'=>'patrimonio-current-chart-top'],
      ['title'=>'2. Histórico por años: diciembre y corte actual','label'=>'Variable del histórico','select'=>'patrimonio-yearly-series-top','canvas'=>'patrimonio-yearly-chart-top'],
      ['title'=>'3. Componente mes a mes: mismo mes de ambos años','label'=>'Componente mensual','select'=>'patrimonio-component-monthly-series-top','canvas'=>'patrimonio-component-monthly-chart-top'],
      ['title'=>'4. Componente por año: diciembre y corte actual','label'=>'Componente del histórico anual','select'=>'patrimonio-component-yearly-series-top','canvas'=>'patrimonio-component-yearly-chart-top'],
    ] as $chartIndex=>$chart): ?>
      <div class="<?php echo $chartIndex>0 ? 'border-top pt-3 mt-4' : 'mt-3'; ?>" data-patrimonio-grafica>
        <h3 class="h6"><?php echo $h($chart['title']); ?></h3>
        <label class="form-label small" for="<?php echo $h($chart['select']); ?>"><?php echo $h($chart['label']); ?></label>
        <select id="<?php echo $h($chart['select']); ?>" class="form-select form-select-sm mb-3">
          <?php foreach ($chartIndex<2 ? $patrimonioChartOptions : $patrimonioComponentOptions as $key=>$label): ?>
            <option value="<?php echo $h((string)$key); ?>" <?php echo $key===($chartIndex<2 ? 'saldo_final' : $patrimonioDefaultComponentKey) ? 'selected' : ''; ?>><?php echo $h((string)$label); ?></option>
          <?php endforeach; ?>
        </select>
        <div style="position:relative;height:340px;min-height:340px;overflow:hidden"><canvas id="<?php echo $h($chart['canvas']); ?>"></canvas></div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
