<?php foreach($mixNames as $op31=>$label31):
if(!empty($central163)&&$op31!==$line)continue;
$record31=$mixRecords[$op31]??[];
$values31=$record31['values']??\App\Services\InventoryMix::proposal($op31,(int)($m??0)); ?>
<form data-target31="<?= $op31 ?>" method="post" action="?view=markets&amp;focus=inventory&amp;line=<?= $op31 ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?><?= !empty($central163)?'&amp;central163=1':'' ?>#inventario" <?= empty($central163)?'hidden':'' ?>>
<p><b><?= $label31 ?></b> · <?= !isset($mixRecords)?'Sin verificar':($record31?'Guardado · versión '.(int)$record31['version']:'Propuesta inicial sin aprobar') ?></p>
<?php foreach(\App\Services\InventoryMix::GROUPS as $key31=>$labels31): ?>
<details><summary><?= $mixLabels[$key31] ?> · <strong data-sum31="<?= $key31 ?>"></strong></summary>
<div class="mix31-fields"><?php foreach($labels31 as $index31=>$item31): ?>
<label><?= $h($item31) ?> (%)<input data-field31="<?= $key31 ?>" type="number" required min="0" max="100" step="0.01" name="mix31[<?= $key31 ?>][<?= $index31 ?>]" value="<?= $h((string)$values31[$key31][$index31]) ?>" <?= $mixCanEdit?'':'readonly' ?>></label>
<?php endforeach ?></div></details>
<?php endforeach ?>
<?php if($mixCanEdit): ?>
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="saveMix31" value="1"><input type="hidden" name="version31" value="<?= (int)($record31['version']??0) ?>">
<?php if($op31==='arriendo'): ?><p>Guardar esta composición reemplaza la referencia trimestral en toda la vigencia.</p><?php endif ?><p role="status"></p><button class="btn" type="submit">Guardar metas de <?= $label31 ?> 2027</button> <button type="reset" class="btn">Deshacer cambios</button>
<?php endif ?>
</form>
<?php endforeach ?>
