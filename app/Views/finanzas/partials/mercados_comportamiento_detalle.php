<?php
$areas=[];
foreach($search['crosses'] as $item){
    [$zone,$origin]=$item['area'];
    $areas[$zone]??=['direct'=>0,'note'=>0,'ad'=>0,'missing'=>0];
    $areas[$zone][$origin]+=$item['count'];
}
uasort($areas,static fn($a,$b)=>array_sum($b)<=>array_sum($a));
$behavior=$search['behavior']??[];
$shareOf=static fn($n,$total)=>$total?number_format(100*$n/$total,1,',','.').' %':'—';
?>
<div id="trend-geo" data-trend-panel hidden>
<p>¿En qué zonas se concentra el interés? Las alternativas permanecen juntas. Un anuncio aporta una pista sobre ubicación, no una preferencia confirmada.</p>
<div class="scroll"><table data-guide="geo"><thead><tr><th>Barrio o alternativas</th><th>Búsquedas</th><th>Del total</th><th>Declaradas</th><th>Por notas</th><th>Por anuncio</th><th>Sin dato</th></tr></thead><tbody>
<?php foreach($areas as $zone=>$counts):?>
<tr><td class="wrap"><?= $h($zone) ?></td><td><?= $number(array_sum($counts)) ?></td><td><?= $shareOf(array_sum($counts),$search['count']) ?></td>
<?php foreach($counts as $qty):?><td><?= $number($qty) ?></td><?php endforeach ?></tr>
<?php endforeach ?></tbody></table></div>
</div>
<div id="trend-media" data-trend-panel hidden>
<p>¿Qué medios aportan búsquedas? Cada búsqueda cuenta una vez. Si falta el origen, usamos el medio de la primera tarea del período como referencia provisional.</p>
<?php if($behavior):?>
<p>Primer contacto informado por la API en <strong><?= $number($behavior['first']) ?> de <?= $number($search['count']) ?></strong>. La columna provisional no permite atribuir inversión por portal.</p>
<div class="scroll"><table data-guide="channels"><thead><tr><th>Medio</th><th>Primer contacto</th><th>Provisionales</th><th>Búsquedas</th><th>Del total</th></tr></thead><tbody>
<?php foreach($behavior['media'] as $source=>$counts):?>
<tr><td><?= $h($source) ?></td><td><?= $number($counts['first']) ?></td><td><?= $number($counts['task']) ?></td><td><?= $number(array_sum($counts)) ?></td><td><?= $shareOf(array_sum($counts),$search['count']) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<p>La tabla dinámica usa el medio de la última tarea para analizar la gestión. Puede diferir del origen.</p>
<?php else:?><p>Medios pendientes de consulta.</p><?php endif ?>
</div>
<div id="trend-clients" data-trend-panel hidden>
<p>¿Cuántas personas registraron dos o más búsquedas distintas en esta línea y período?
<button class="deal-question" type="button" popovertarget="return-info" aria-label="Explicar cliente recurrente">?</button></p>
<div class="deal-note" id="return-info" popover>Una persona con dos búsquedas distintas cuenta como recurrente. Varias tareas, barrios o inmuebles de una sola búsqueda cuentan una vez. Para medirlo hace falta una clave anónima estable por cliente.<p><button type="button" popovertarget="return-info" popovertargetaction="hide">Cerrar</button></p></div>
<?php if(!empty($behavior['identified'])):?>
<p><strong><?= $number($behavior['repeated']) ?> de <?= $number($behavior['people']) ?> clientes identificables son recurrentes</strong> · <?= $shareOf($behavior['repeated'],$behavior['people']) ?>. Cobertura de identificación · <?= $number($behavior['identified']) ?> de <?= $number($search['count']) ?> búsquedas. Los casos sin identificación quedan fuera.</p>
<table data-guide="clients"><thead><tr><th>Frecuencia</th><th>Clientes</th><th>Búsquedas</th></tr></thead><tbody>
<?php foreach($behavior['clients'] as $group=>[$persons,$qty]):?><tr><td><?= $group ?></td><td><?= $number($persons) ?></td><td><?= $number($qty) ?></td></tr><?php endforeach ?>
</tbody></table>
<?php if(!empty($profile['recurring'])&&!$sales&&\App\Services\MarketRecurring::allowed($_SESSION['cartera_auth']??[])): ?>
<details id="recurrentes-gerencia"><summary>Solo Gerencia · Revisar <?= count($profile['recurring']) ?> búsquedas recurrentes</summary>
<p>El número de caso solo agrupa búsquedas de este corte. La referencia identifica el anuncio consultado. Una cotización adicional no acredita que el cliente haya pedido ese inmueble. El resultado de la búsqueda puede diferir del estado de su última tarea.</p>
<div class="scroll"><table><thead><tr><th>Caso</th><th>Inicio en el período</th><th>Tareas</th><th>Consultado</th><th>Otros cotizados</th><th>Resultado</th><th>Última tarea</th></tr></thead><tbody>
<?php foreach($profile['recurring'] as $caseRow): ?><tr><?php foreach($caseRow as $cell): ?><td><?= $h((string)$cell) ?></td><?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
<p>Contrastar el número de tarea en Llamadas para verificar la marca de comisionista. La recurrencia por sí sola no demuestra intermediación.</p>
</details>
<?php endif ?>
<?php else:?><p class="warn">Pendiente de API · No se recibió una clave anónima utilizable para vincular búsquedas de una misma persona. La recurrencia se desconoce.</p><?php endif ?>
</div>
<div id="trend-listings" data-trend-panel hidden>
<p>¿Qué inmuebles atrajeron al menos dos búsquedas distintas? Se excluyen anuncios únicamente cotizados. Una búsqueda puede consultar varios inmuebles.</p>
<?php if($behavior):?>
<p>De <?= $number($search['count']) ?> búsquedas, <?= $number($behavior['withAds']) ?> tienen referencia consultada y <?= $number($behavior['linked']) ?> coinciden con al menos una ficha de la línea o mixta.
<?php if($behavior['linked']):?><strong><?= count($behavior['list']) ?> de <?= $behavior['properties'] ?> referencias identificadas se repiten.</strong><?php endif ?></p>
<?php endif ?>
<?php if(empty($behavior['linked'])):?><p class="warn">Pendiente de conciliación · Faltan referencias consultadas o fichas compatibles de la API. No se puede medir repetición. <button type="button" class="deal-question" popovertarget="listing-help">?</button></p><div class="deal-note" id="listing-help" popover>Se requiere la referencia del anuncio consultado y una ficha única de la operación seleccionada o mixta. El mismo inmueble cuenta una vez por búsqueda.<p><button type="button" popovertarget="listing-help">Cerrar</button></p></div>
<?php elseif($behavior['list']):?>
<div class="scroll"><table data-guide="listings"><thead><tr><th>Referencia</th><th>Barrio</th><th>Tipo</th><th>Búsquedas distintas</th></tr></thead><tbody>
<?php foreach($behavior['list'] as $unit):?><tr><td><?= $h($unit['ref']) ?></td><td><?= $h($unit['zone']) ?></td><td><?= $h($unit['type']) ?></td><td><?= $number($unit['n']) ?></td></tr><?php endforeach ?>
</tbody></table></div>
<?php endif ?>
</div>
