<?php
use App\Services\SocialGoals454;
$target454=$plan454[$line]??null;
$href454=static fn($op)=>'?'.http_build_query(['view'=>'markets','focus'=>'review','panel16'=>1,'year'=>$year,'month'=>$m,'line'=>$op,'scope'=>$op]).'#kpi454';
$can454=!empty($manager)&&!empty($mayUpdate)&&!empty($actor)&&empty($personalLine);
?>
<details id="kpi454" style="scroll-margin-top:var(--bar-height,180px)">
<summary>1.6.2 · Metas de redes y piloto LinkedIn · <?= $sales?'Ventas':'Arriendos' ?> · <?= (int)$year ?></summary>
<?php if(!$target454): ?><p>Metas no disponibles. Vuelva a consultar.</p>
<?php else: ?>
<nav><?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $mode454=>$label454): ?>
<a class="btn <?= $mode454===$line?'active':'' ?>" href="<?= $h($href454($mode454)) ?>"><?= $label454 ?></a>
<?php endforeach ?></nav>
<p><?= $target454['version']?'Versión '.(int)$target454['version']:($year===2027?'Propuesta piloto sin confirmar':'Pendiente de definición') ?> · El cambio se aplica únicamente al año y operación seleccionados.</p>
<?php if(($status454??'')==='saved'): ?><p role="status">Metas guardadas.</p><?php elseif(($status454??'')==='failed'): ?><p class="warn">No se guardaron las metas. Revise los valores y la versión vigente.</p><?php endif ?>
<?php if($can454): ?>
<form method="post" action="<?= $h($href454($line)) ?>">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="save454" value="1">
<input type="hidden" name="operation454" value="<?= $h($line) ?>"><input type="hidden" name="version454" value="<?= (int)$target454['version'] ?>">
<?php endif ?>
<div class="scroll"><table><thead><tr><th>Red</th><?php foreach(SocialGoals454::FIELDS as $field454): ?><th><?= $h($field454) ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach($target454['values'] as $network454=>$values454): ?>
<tr><td><?= $h($network454) ?></td>
<?php foreach(SocialGoals454::FIELDS as $key454=>$field454): $rate454=in_array($key454,['conversion','quality'],true); ?>
<td><?php if($can454): ?>
<input type="number" style="width:96px" min="0" max="<?= $rate454?100:999999 ?>" step="<?= $rate454?'0.01':'1' ?>" required aria-label="<?= $h($network454.' · '.$field454) ?>" name="goals454[<?= $h($network454) ?>][<?= $key454 ?>]" value="<?= $h((string)$values454[$key454]) ?>">
<?php else: ?><?= $values454[$key454]??'—' ?><?php endif ?></td>
<?php endforeach ?></tr>
<?php endforeach ?></tbody></table></div>
<h4>LinkedIn · Piloto de enero a marzo por operación</h4>
<p>Una conversación calificada confirma necesidad, zona, presupuesto y plazo. Solo cuentan reuniones realizadas. Estos objetivos se miden aparte de los contactos de las demás redes.</p>
<?php foreach(SocialGoals454::BUSINESS as $key454=>$label454): ?>
<label><?= $h($label454) ?> <?php if($can454): ?><input type="number" min="0" max="999999" required name="goals454[LinkedIn][<?= $key454 ?>]" value="<?= $h((string)$target454['business'][$key454]) ?>"><?php else: ?><?= $target454['business'][$key454]??'—' ?><?php endif ?></label>
<?php endforeach ?>
<?php if($can454): ?><button class="btn" type="submit">Guardar metas de redes · <?= $sales?'Ventas':'Arriendos' ?></button></form><?php endif ?>
<?php require __DIR__.'/guia_metas454.php'; ?>
<?php endif ?>
</details>
