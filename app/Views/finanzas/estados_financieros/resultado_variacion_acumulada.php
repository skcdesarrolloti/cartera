<?php
$resultCutPoint=$resultadoMonthlyGrowthMap['ingresos_operacionales']['points'][$resultadoCutoffMonth-1]['accumulated']??['actual'=>null,'previous'=>null,'difference'=>null,'pct'=>null,'status'=>'Sin información'];
$resultCutMoney=static fn($v)=>$v===null?'Sin información':'$'.number_format((float)$v,2,',','.');
?>
<div class="border border-primary rounded p-3 mt-3" data-epyg-cut-summary role="status" aria-live="polite">
 <h3 class="h6">Variación total acumulada al corte · enero–<?php echo $h($resultadoCutoffLabel).' '.(int)$selectedYear; ?></h3>
 <p class="small mb-2" data-cut-field="label"><?php echo $h($resultadoMetricOptions['ingresos_operacionales']); ?></p>
 <div class="row g-2">
  <div class="col-md-3"><span class="small">Acumulado <?php echo (int)$selectedYear; ?></span><div class="fw-bold" data-cut-field="actual"><?php echo $resultCutMoney($resultCutPoint['actual']); ?></div></div>
  <div class="col-md-3"><span class="small">Acumulado <?php echo (int)($selectedYear-1); ?> · mismo periodo</span><div class="fw-bold" data-cut-field="previous"><?php echo $resultCutMoney($resultCutPoint['previous']); ?></div></div>
  <div class="col-md-3"><span class="small">Variación acumulada COP</span><div class="fw-bold" data-cut-field="difference"><?php echo $resultCutMoney($resultCutPoint['difference']); ?></div></div>
  <div class="col-md-3"><span class="small">Variación acumulada %</span><div class="fw-bold" data-cut-field="pct"><?php echo $resultCutPoint['pct']===null?'N/A':number_format($resultCutPoint['pct'],2,',','.').'%'; ?></div></div>
 </div>
 <p class="small mb-1 mt-2" data-cut-field="status"><?php echo $h($resultCutPoint['status']); ?></p>
 <details class="small"><summary>Cómo se calcula este cierre acumulado</summary><p class="mb-0">Se suman los importes de enero al mes elegido en cada año. Variación en pesos = acumulado actual − acumulado anterior. Variación % = diferencia / ABS(acumulado anterior) × 100. No se suman ni se promedian porcentajes mensuales. Si faltan meses, no se estima un total completo; con base cero, el porcentaje es N/A. Con base negativa se conserva la indicación para interpretar el signo.</p></details>
</div>
