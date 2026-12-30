<?php
$pages317=[
 1=>['Generalidades','¿Qué significa una meta de inventario?','Describe la cartera que buscamos. Un inmueble disponible hoy puede salir y ser reemplazado durante el año. Por eso una meta de 292 entregas no exige mantener 292 anuncios simultáneos.'],
 2=>['Resumen gerencial','¿Qué revisar primero?','Compare las mayores brechas absolutas de composición y la mediana por m² de vivienda sin amoblar. Un exceso de participación invita a revisar rotación. No ordena retirar inmuebles.'],
 3=>['Composición objetivo','¿Cuál es el denominador?','Tipo y destinación usan toda la línea. El estrato usa solo vivienda. El amoblamiento se desglosa por uso para interpretar el valor, sin inventar una cuota adicional.'],
 4=>['Valor objetivo','¿Qué significan las cifras?','Promedio y mediana por inmueble en COP. La mediana por m² excluye áreas en revisión. El CV es la dispersión relativa del m². Un CV menor indica más homogeneidad, no certeza del precio.'],
 5=>['Rotación objetivo','¿Qué plazo estamos midiendo?','La antigüedad de activos corresponde a fichas aún ofrecidas. El plazo de salida termina cuando el anuncio se retira por arriendo o venta. Puede incluir negocios de terceros. Las metas son reducciones relativas, no puntos porcentuales.'],
 6=>['Escenario comercial','¿Qué se puede simular?','Contraste entregas y cierres con el presupuesto. El precio pedido puede diferir del cierre. Los cambios en este escenario son temporales y no alteran las metas del inventario.'],
 7=>['Configuración de metas','¿Qué se guarda?','Gerencia guarda cada bloque por separado para la línea seleccionada. Cada grupo de composición debe sumar 100 %. Guarde los cambios de un bloque antes de enviar otro o salir. Los indicadores de gestión conservan su propia configuración.']
];
?>
<div data-panel31="7" hidden>
<h3>3.1.7 Metas del inventario · <?= $h($periodName) ?></h3>
<nav class="nav31" id="stock-nav317" aria-label="Metas del inventario">
<?php foreach($pages317 as $i317=>[$name317]): ?><button type="button" data-goal317="<?= $i317 ?>">3.1.7.<?= $i317 ?> <?= $name317 ?></button><?php endforeach ?>
</nav>
<?php foreach($pages317 as $i317=>[, $question317,$answer317]): ?>
<details data-page317="<?= $i317 ?>" hidden><summary><?= $h($question317) ?> <span aria-label="Ayuda">?</span></summary><p><?= $h($answer317) ?></p></details>
<?php endforeach ?>
<div data-page317="1" hidden class="stock-box">
<h3>¿Qué cartera necesitamos para 2027?</h3>
<p><b>Objetivo.</b> Equilibrar composición, valor y tiempo en vitrina para que la oferta responda a la demanda. Subir el precio pedido por sí solo no mejora el portafolio.</p>
<p><b>Alcance.</b> La composición usa el inventario de la línea. El valor usa fichas cotizables con precio. Los mixtos disponibles pueden entrar en ambas líneas. No sume sus totales.</p>
<p><b>Cómo leerlo.</b> Empiece por el resumen, profundice en el segmento y contraste con 3.1.5 y 3.1.6. Use el escenario comercial para comprobar si la mezcla respalda el presupuesto. La necesidad de captar se calcula en 3.2.</p>
<p>Los KPI de disponibilidad, comunicación y calidad comercial se consultan en su registro original. Las intervenciones corresponden a Acciones de Mercadeo.</p>
</div>
<div id="stock-report317"></div>
<div data-page317="5" hidden class="stock-box"><h4>Plazos de salida por tipo</h4><div id="stock-deadlines"></div></div>
<div data-page317="7" hidden class="stock-box">
<p>Metas de diciembre de 2027 · Seleccione Arriendos o Ventas para editar. Los cambios sin guardar son una vista previa.</p>
<?php if(($rNotice317=$rotationNotice??'')!==''): ?><p role="status"><?= $rNotice317==='territory'?'Metas de penetración guardadas.':($rNotice317==='saved'?'Metas de rotación guardadas.':'No se pudo guardar. Verifique porcentajes y versión.') ?></p><?php endif ?>
<?php if(!isset($rotationRecords)): ?><p class="warn">No se pudieron leer las metas de rotación.</p><?php endif ?>
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op317=>$title317):
$record317=$rotationRecords[$op317]??[];
$can317=!empty($manager)&&!empty($mayUpdate)&&empty($personalLine)&&isset($rotationRecords);
?>
<form hidden data-rotation317="<?= $op317 ?>" method="post" action="?view=markets&amp;focus=inventory&amp;line=<?= $op317 ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>#inventario">
<h4>Rotación · <?= $title317 ?> · <?= !isset($rotationRecords)?'Sin verificar':($record317?'Versión '.(int)$record317['version']:'Propuesta inicial') ?></h4>
<?php foreach(['speed'=>['Reducción del plazo medio de salida',10],'reduce'=>['Reducción de la proporción envejecida',20]] as $key317=>[$label317,$v317]): ?>
<label><?= $label317 ?> (%) <input type="number" data-rate317="<?= $key317 ?>" name="rotation317[<?= $key317 ?>]" required min="0" max="100" step="0.01" style="width:85px" value="<?= (float)($record317['values'][$key317]??$v317) ?>" <?= $can317?'':'readonly' ?>></label>
<?php endforeach ?>
<p>Ejemplo · Si el 50 % de las fichas tiene 180 días o más, reducir esa proporción un 20 % significa llegar al 40 %.</p>
<?php if($can317): ?>
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="saveRotation" value="1"><input type="hidden" name="rotationVersion" value="<?= (int)($record317['version']??0) ?>">
<button type="submit" class="btn">Guardar rotación · <?= $title317 ?></button> <button type="reset" class="btn">Deshacer cambios</button>
<?php endif ?></form>
<?php if(isset($rates42[$op317])): $goal42=$rates42[$op317]; ?>
<form hidden data-territory="<?= $op317 ?>" method="post" action="?view=markets&amp;focus=inventory&amp;line=<?= $op317 ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>#inventario">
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
</div>
</div>
