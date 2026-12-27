<?php $panel=$data['score'];$flow=$panel['totals']; ?>
<h2>Evaluación integral · <?= $h($data['period']) ?></h2>
<?php if(isset($qualityUrl)&&empty($supervision)): ?><p><a href="<?= $h($qualityUrl) ?>">KPI de calidad de la información · 2027</a></p><?php endif ?>
<?php if(empty($panel['company'])): ?>
<p>Compensación · 9 indicadores. Las dos conversiones acumuladas se muestran sin peso en el pago.</p>
<div class="scroll"><table>
<thead><tr><th>Indicador</th><th>Peso</th><th>Meta o referencia</th><th>Resultado</th><th>Cumplimiento</th></tr></thead>
<tbody>
<?php foreach($panel['rows'] as [$title,$weight,$goal,$result,$rate,$fraction]): ?>
<tr><th scope="row"><?= $h($title) ?></th><td><?= $h($weight) ?></td><td><?= $h($goal) ?></td>
<td class="<?= $result==='—'?'warn':'' ?>"><?= $h($result) ?></td>
<td><?php if($fraction!==null):?><meter aria-label="<?= $h($title) ?>" min="0" max="1" value="<?= min(1,max(0,$fraction)) ?>"></meter> <?php endif ?><?= $h($rate) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php endif ?>
<?php require __DIR__.'/asesor_precaptacion.php'; ?>
<?php if(empty($panel['company'])): ?>
<?php if($panel['hints']||$panel['breakdown']):?><details open><summary>Conciliación con la actividad propia de Arriendos</summary>
<?php foreach($panel['hints'] as $note):?><p class="warn"><?= $h($note) ?></p><?php endforeach ?>
<?php foreach($panel['breakdown'] as $note):?><p><?= $h($note) ?></p><?php endforeach ?></details><?php endif ?>
<details><summary>¿De dónde salen las cifras?</summary>
<?php foreach($panel['notes'] as $note):?><p><?= $h($note) ?></p><?php endforeach ?></details>
<?php endif ?>
