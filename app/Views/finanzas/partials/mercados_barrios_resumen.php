<?php
$districts=$search['districts'];
$topLabel=$sales?'precio de compra':'canon mensual';
?>
<h3>Barrios más solicitados · <?= $label ?> · <?= $h($range) ?> <?= $year ?></h3>
<?php if(!$districts):?>
<p>No hay barrios identificables para este período.</p>
<?php else:?>
<p>Ordenados por búsquedas con barrio declarado o inferido. Los anuncios sirven como señal adicional. Abre un barrio para ver todos los tipos y rangos.</p>
<?php if(!$search['located']):?><p class="warn">Ningún barrio declarado en este período. Confirma las zonas con Comercial antes de invertir en campañas.</p><?php endif ?>
<?php foreach([array_slice($districts,0,8),array_slice($districts,8)] as $more=>$list):if(!$list)continue;?>
<?php if($more):?><details><summary>Ver los demás barrios (<?= count($list) ?>)</summary><?php endif ?>
<div class="scroll">
<table>
<thead><tr><th>Barrio</th><th>Declarado</th><th>Inferido</th><th>Solo anuncio</th><th>Tipo más frecuente</th><th>Tope más frecuente · COP</th><th>Acción de Mercadeo</th></tr></thead>
<tbody>
<?php foreach($list as $district):
    $top=$district['types'][0];
    $band=$top['bands'][0];
    $known=$top['priced'];
    if(!$district['direct']&&!$district['note'])$action='Pregunta si aceptarían otras opciones en este barrio.';
    elseif($top['missing'])$action='Confirma el tipo de inmueble antes de segmentar.';
    elseif(!$known)$action='Solicita el '.$topLabel.' máximo en el formulario de contacto.';
    elseif(!$district['direct'] || $top['ad'] || $top['note'] || $band['note'])$action='Prueba un formulario que confirme barrio, tipo y '.$topLabel.'.';
    else $action='Prueba una campaña para este perfil y mide solicitudes calificadas.';
?>
<tr>
<td><strong><?= $h($district['name']) ?></strong><br><small><?= $number($district['count']) ?> búsquedas</small></td>
<td><?= $district['direct'] ?></td><td><?= $district['note'] ?></td><td><?= $district['ad'] ?></td>
<td><?= $h($top['name']) ?> · <?= $top['count'] ?><br><small><?= $top['ad'] ?> por anuncio</small></td>
<td><?= $h($band['name']) ?><br><small><?= $known?$band['count'].' de '.$known.' con tope':'Sin tope registrado' ?> · <?= $top['count']-$known ?> pendientes</small></td>
<td class="wrap"><?= $h($action) ?></td>
</tr>
<tr><td colspan="7" style="padding:0 8px">
<details style="margin:0 0 6px"><summary>Ver detalle de <?= $h($district['name']) ?></summary>
<div class="scroll"><table><thead><tr><th>Tipo · búsquedas</th><th>Tipo declarado / inferido / observado</th><th>Tope de <?= $topLabel ?> en COP</th><th>Búsquedas del rango</th><th>Tope declarado</th><th>Tope inferido</th></tr></thead>
<tbody>
<?php foreach($district['types'] as $group):foreach($group['bands'] as $i=>$item):?>
<tr>
<?php if(!$i):?><td rowspan="<?= count($group['bands']) ?>"><?= $h($group['name']) ?> · <?= $group['count'] ?></td>
<td rowspan="<?= count($group['bands']) ?>"><?= $group['missing']?'Sin dato':implode(' / ',[$group['direct'],$group['note'],$group['ad']]) ?></td><?php endif ?>
<td style="text-align:right"><?= $h($item['name']) ?></td><td><?= $item['count'] ?></td><td><?= $item['direct'] ?></td><td><?= $item['note'] ?></td>
</tr>
<?php endforeach;endforeach ?>
</tbody></table></div></details></td></tr>
<?php endforeach ?>
</tbody></table></div>
<?php if($more):?></details><?php endif ?>
<?php endforeach ?>
<p class="muted">Cada búsqueda cuenta una vez en cada barrio alternativo. Los barrios se superponen y no se suman. El rango corresponde al tope del tipo más frecuente, en pesos. Los casos sin presupuesto quedan aparte. En caso de empate se muestra una de las opciones.</p>
<?php endif ?>
