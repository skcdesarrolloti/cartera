<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op317=>$title317):
if(!empty($central163)&&$op317!==$line)continue;
$record317=$rotationRecords[$op317]??[];
$can317=!empty($central163)&&!empty($manager)&&!empty($mayUpdate)&&empty($personalLine)&&isset($rotationRecords);
?>
<?php if(empty($central163)||$year===2027): ?>
<form <?= empty($central163)?'hidden':'' ?> data-rotation317="<?= $op317 ?>" method="post" action="?view=markets&amp;focus=inventory&amp;line=<?= $op317 ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?><?= !empty($central163)?'&amp;central163=1':'' ?>#inventario">
<h4>Rotación · <?= $title317 ?> · <?= !isset($rotationRecords)?'Sin verificar':($record317?'Versión '.(int)$record317['version']:'Propuesta inicial') ?></h4>
<?php foreach(['speed'=>['Reducción del plazo medio de salida',10],'reduce'=>['Reducción de la proporción envejecida',20]] as $key317=>[$label317,$v317]): ?>
<label><?= $label317 ?> (%) <input type="number" data-rate317="<?= $key317 ?>" name="rotation317[<?= $key317 ?>]" required min="0" max="100" step="0.01" style="width:85px" value="<?= (float)($record317['values'][$key317]??$v317) ?>" <?= $can317?'':'readonly' ?>></label>
<?php endforeach ?>
<p>Ejemplo · Si el 50 % de las fichas tiene 180 días o más, reducir esa proporción un 20 % significa llegar al 40 %.</p>
<?php if($can317): ?>
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="saveRotation" value="1"><input type="hidden" name="rotationVersion" value="<?= (int)($record317['version']??0) ?>">
<button type="submit" class="btn">Guardar rotación · <?= $title317 ?></button> <button type="reset" class="btn">Deshacer cambios</button>
<?php endif ?></form>
<?php endif ?>
<?php if(isset($rates42[$op317])): $goal42=$rates42[$op317]; ?>
<form <?= empty($central163)?'hidden':'' ?> data-territory="<?= $op317 ?>" method="post" action="?view=markets&amp;focus=inventory&amp;line=<?= $op317 ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?><?= !empty($central163)?'&amp;central163=1':'' ?>#inventario">
<h4>Penetración por barrio y tipo · <?= $title317 ?> · <?= max(2027,(int)$year) ?> · <?= $goal42['version']?'Versión '.(int)$goal42['version']:'Propuesta piloto' ?></h4>
<p>Elija cuánto superar al líder según el número de referencias externas del segmento. Con 10 del líder y un margen del 30 % buscamos 13 cotizables. Consulte el resultado en 4.2 → Oportunidades territoriales.</p>
<?php foreach(['small'=>'Hasta 30 referencias','medium'=>'31 a 100','large'=>'Más de 100','close'=>'Cierres propios en 12 meses por cada 100 cotizables objetivo'] as $k42=>$label42): ?>
<label><?= $label42 ?> (%) <input type="number" required min="1" max="100" step="1" name="territory[<?= $k42 ?>]" value="<?= (int)$goal42['values'][$k42] ?>" <?= $can317?'':'readonly' ?>></label>
<?php endforeach ?>
<p>Calibre los cierres con negocios propios del mismo segmento. El piloto es una hipótesis hasta validarlo. Guardar actualiza los parámetros de esta operación sin generar órdenes de captación.</p>
<?php if($can317): ?><input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="saveTerritory" value="1"><input type="hidden" name="territoryVersion" value="<?= (int)$goal42['version'] ?>"><button type="submit" class="btn">Guardar penetración · <?= $title317 ?></button><?php endif ?>
</form>
<?php endif ?>
<?php endforeach ?>
