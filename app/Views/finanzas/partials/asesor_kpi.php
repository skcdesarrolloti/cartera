<?php $panel=$data['score'];$flow=$panel['totals']; ?>
<h2>Evaluación integral · <?= $h($data['period']) ?></h2>
<p>Compensación · 9 indicadores del cargo. La última fila es de desarrollo comercial y no afecta el pago.</p>
<div class="scroll"><table>
<thead><tr><th>Indicador</th><th>Peso</th><th>Meta o referencia</th><th>Resultado</th><th>Cumplimiento</th></tr></thead>
<tbody>
<?php foreach($panel['rows'] as [$title,$weight,$goal,$result,$rate,$fraction]): ?>
<tr><th scope="row"><?= $h($title) ?></th><td><?= $h($weight) ?></td><td><?= $h($goal) ?></td>
<td class="<?= $result==='—'?'warn':'' ?>"><?= $h($result) ?></td>
<td><?php if($fraction!==null):?><meter aria-label="<?= $h($title) ?>" min="0" max="1" value="<?= min(1,max(0,$fraction)) ?>"></meter> <?php endif ?><?= $h($rate) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<h3 style="margin-top:18px">De la precaptación a la publicación · enero a <?= $h(mb_strtolower($months[$panel['end']])) ?></h3>
<div class="cards"><?php foreach(['total'=>'Registradas','contactadas'=>'Contactadas','convertidas'=>'Con tarea','publicadas'=>'Publicadas'] as $key=>$caption):?>
<div class="card"><?= $caption ?><b><?= $flow[$key]??'Pendiente' ?></b></div><?php endforeach ?></div>
<p>Publicadas ÷ registradas por el consultor de origen, en todas las modalidades. Se compara con la meta acumulada del último mes. Cada etapa cuenta por separado.</p>
<details><summary>Ver evolución mensual de la efectividad</summary>
<table><tr><th>Hasta</th><th>Efectividad acumulada</th><th>Meta al corte</th></tr>
<?php foreach($panel['series'] as $n=>[$pct,$target]):?><tr><td><?= $months[$n] ?></td>
<?php foreach([$pct,$target] as $v):?><td><?= $v===null?'—':number_format($v,2,',','.').' %' ?></td><?php endforeach ?></tr><?php endforeach ?></table></details>
<?php if($panel['hints']||$panel['breakdown']):?><details open><summary>Conciliación con la actividad propia de Arriendos</summary>
<?php foreach($panel['hints'] as $note):?><p class="warn"><?= $h($note) ?></p><?php endforeach ?>
<?php foreach($panel['breakdown'] as $note):?><p><?= $h($note) ?></p><?php endforeach ?></details><?php endif ?>
<details><summary>¿De dónde salen las cifras?</summary>
<?php foreach($panel['notes'] as $note):?><p><?= $h($note) ?></p><?php endforeach ?></details>
