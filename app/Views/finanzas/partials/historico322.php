<?php if(empty($report322['years'])): ?><p>No se pudo verificar el histórico de ventas. Vuelva a consultar desde el balance.</p><?php return; endif ?>
<h3>Ventas · Histórico para la oferta objetivo de 2027</h3>
<p>2026 incluye los primeros <?= (int)$report322['last'] ?> meses cerrados. Los años anteriores son completos. Los conteos son anuales. Cada fila añade un año al cálculo, sin aumentar la demanda mensual de 2026. El guion indica información sin verificar.</p>
<div class="projection-scroll"><table class="plan-table"><thead><tr><th>Año</th><th>SKC confirmadas</th><th>SKC sin confirmar</th><th>De terceros</th><th>Por conciliar</th><th>Objetivo acumulado</th><th>Perfiles con base propia / compartida / provisional</th></tr></thead><tbody>
<?php $empty322=true; foreach($report322['years'] as $y=>$a): $z=$report322['result'][$y]??null; $empty322=$empty322&&($a['confirmed']??null)===0; ?>
<tr data-empty="<?= (int)$empty322 ?>"><th><?= (int)$y ?></th><?php foreach(['confirmed','unsigned','outside','pending'] as $k): ?><td><?= $a[$k]??'—' ?></td><?php endforeach ?>
<td><?= $z['goal']??'—' ?></td><td><?= $z?implode(' / ',[$z['own'],$z['shared'],$z['fallback']]):'—' ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php $final322=$report322['result']?array_slice($report322['result'],-1,1,true):[]; ?>
<?php if($final322): $z=reset($final322); ?>
<p><strong>Desde <?= key($final322) ?> hasta el corte de 2026 · <?= $z['profiles'] ?> perfiles · <?= $z['goal'] ?> cupos · <?= $z['linked'] ?> cierres SKC vinculados a anuncios con tareas.</strong></p>
<?php else: ?><p>No hay base conciliada para recalcular la oferta.</p><?php endif ?>
<p>Solo cuentan negocios propios confirmados con referencia vinculada a una ficha de venta con tareas. Para la mediana se exige duración conocida. Sin <?= $options322['sample'] ?> cierres fechados del perfil o del tipo, se usa una opción por cada <?= $options322['fallback'] ?> tareas mensuales, redondeando hacia arriba por perfil. Las ventas externas, anulaciones y pendientes no alimentan la conversión. No sume pendientes y registros sin confirmar.</p>
<p>Escenario del consolidado anual con los parámetros de la consulta, independiente de los filtros locales. El balance original utiliza retiros marcados como vendidos. Compare los cupos antes de fijar metas.</p>

<p><a href="?view=markets&amp;line=venta&amp;historico322=1&amp;externas322=todo">Consultar ventas de terceros por barrio, tipo, precio y gestión · 2024 a noviembre de 2026</a></p>
