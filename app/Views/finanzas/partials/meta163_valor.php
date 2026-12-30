<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op314=>$label314):
if(!empty($central163)&&$op314!==$line)continue;
$rec314=$valueRecords[$op314]??[];
$goals314=$rec314['values']??\App\Services\InventoryValue::proposal($op314); ?>
<form method="post" data-value314="<?= $op314 ?>" <?= empty($central163)?'hidden':'' ?> action="?view=markets&amp;focus=inventory&amp;line=<?= $op314 ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?><?= !empty($central163)?'&amp;central163=1':'' ?>#inventario">
<p data-status314><?= $label314 ?> · <?= !isset($valueRecords)?'Sin verificar':($rec314?'Guardado · versión '.(int)$rec314['version']:'Propuesta sin aprobar') ?></p>
<div class="scroll"><table><thead><tr><th>Segmento</th><th>Promedio</th><th>Mediana</th><th>Mediana por m²</th><th>CV máximo %</th></tr></thead><tbody>
<?php foreach(\App\Services\InventoryValue::SEGMENTS as $key314=>$pair314): $name314=implode(' · ',$pair314); ?>
<tr><td><?= $h($name314) ?></td>
<?php if(!isset($goals314[$key314])): ?><td colspan="4">En observación · cinco muestras</td>
<?php else: foreach($goals314[$key314] as $i314=>$v314): ?>
<td><input data-key314="<?= $key314 ?>" type="number" aria-label="<?= $h($name314.' · '.\App\Services\InventoryValue::METRICS[$i314]) ?>" name="value314[<?= $key314 ?>][<?= $i314 ?>]" value="<?= $h((string)$v314) ?>" <?= $i314===3?'min="0" max="999.9" step="0.1"':'min="1" max="9999999999999" step="1"' ?> required <?= $edit314?'':'readonly' ?>></td>
<?php endforeach;endif ?></tr>
<?php endforeach ?></tbody></table></div>
<?php if($edit314): ?>
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="saveValue314" value="1"><input type="hidden" name="version314" value="<?= (int)($rec314['version']??0) ?>">
<button class="btn" type="submit">Guardar metas de valor · <?= $label314 ?></button> <button class="btn" type="reset">Deshacer cambios</button>
<?php endif ?></form>
<?php endforeach ?>
