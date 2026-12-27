<?php
use App\Services\InventoryMix;
$mixLabels=['type'=>'Tipo de inmueble','use'=>'Destinación','stratum'=>'Estrato de vivienda'];
$mixNames=['arriendo'=>'Arriendos','venta'=>'Ventas'];
$mixCanEdit=!empty($manager)&&!empty($mayUpdate)&&empty($personalLine)&&isset($mixRecords);
?>
<style>
#inventario .mix31-status{font-weight:600;border-radius:5px;padding:4px 8px;white-space:nowrap;background:#e8eef4}
#inventario .mix31-ok{color:#085e47;background:#d9f5e9}
#inventario .mix31-near{color:#805100;background:#fff0bf}
#inventario .mix31-far{color:#993627;background:#ffe6e2}
#inventario .mix31-table td,#inventario .mix31-table th{text-align:right}
#inventario .mix31-table :is(td,th):first-child{text-align:left}
#inventario .mix31-fields{display:grid;gap:8px;grid-template-columns:repeat(auto-fit,minmax(145px,1fr))}
#inventario .mix31-fields input{width:100%;box-sizing:border-box}
#inventario [data-mix31-panel] h3{margin-top:16px}
</style>
<div data-panel31="2" hidden>
<nav class="nav31" aria-label="Composición del inventario">
<?php foreach([1=>'Generalidades','Por tipo de inmueble','Por destinación','Por estrato','Composición actual frente a la deseada'] as $k31=>$name31): ?>
<button type="button" data-mix31="<?= $k31 ?>">3.1.2.<?= $k31 ?> <?= $name31 ?></button>
<?php endforeach ?>
</nav>
<p id="mix31-source"></p>
<div class="stock-box" data-mix31-panel="1">
<h3>¿Qué inventario necesitamos para cumplir las metas?</h3>
<p>Composición es la proporción de inmuebles de cada clase dentro de la oferta. Compare primero qué tenemos, luego qué se coloca y cuánto tarda. Un segmento numeroso puede reflejar acumulación de fichas antiguas.</p>
<p><b>Ejemplo de lectura · 27 de diciembre de 2026.</b> En arriendos había 157 apartamentos entre 416 opciones. El escenario 2027 prevé 185 entregas de apartamentos entre 292 negocios. Un inventario a una fecha y las entregas de un año tienen bases distintas. Restar 157 a 185 no determina cuántos apartamentos captar.</p>
<p>Revise antes la disponibilidad, la rotación y los perfiles solicitados. El 3.2 estima la necesidad de captación. Las campañas se gestionan en Acciones de Mercadeo.</p>
</div>
<?php foreach($mixLabels as $key31=>$label31): ?>
<div class="stock-box" data-mix31-panel="<?= ['type'=>2,'use'=>3,'stratum'=>4][$key31] ?>" hidden>
<h3><?= $label31 ?></h3>
<?php if($key31==='type'): ?>
<p>El tipo describe la construcción. Un apartamento puede tener uso comercial. «Otros» agrupa los tipos sin meta propia y se desglosa abajo.</p>
<?php elseif($key31==='use'): ?>
<p>La destinación describe el uso. Un inmueble de uso mixto puede servir para vivienda y comercio. La modalidad «Arriendo y venta» describe las dos operaciones posibles.</p>
<p>En diciembre de 2026, 164 de 222 opciones comerciales de arriendo acumulaban al menos 180 días en vitrina. Revise locales, oficinas y bodegas por separado antes de aumentar la oferta.</p>
<?php else: ?>
<p>La base incluye solo vivienda. El estrato se toma de la ficha del inmueble. «Otras clasificaciones» incluye viviendas sin estrato numérico.</p>
<p><b>Cómo leer el verde inicial.</b> La propuesta de partida conserva el peso residencial de cada estrato a diciembre de 2026. Una mezcla estable puede coexistir con baja rotación. Revise también la tabla de antigüedad de los estratos 5 y 6.</p>
<p><b>Ejemplo histórico.</b> Al 27/12/2026 los estratos 5 y 6 sumaban 109 de 177 viviendas en arriendo. En 2026 se registraron 11 y 5 entregas respectivamente hasta ese corte. El escenario inicial de 2027 plantea 28 y 13 entregas. Esas cifras miden colocación, no participación en el inventario.</p>
<p>Entre enero y noviembre de 2026, para apartamentos sin amoblar de 80 a menos de 120 m², los cánones medianos anunciados por m² fueron $34.483 en estrato 5 (11 casos) y $39.634 en 6 (9 casos). En venta fueron $6.503.476 (32) y $6.864.496 (8). Antes de interpretar la diferencia, confirme barrio, área y valor efectivo de cierre.</p>
<?php endif ?>
<p>En Arriendos o Ventas pulse el CV para ver los códigos y los atípicos. Un grupo amplio puede mezclar áreas y barrios muy distintos. Para comparar precios, afine los filtros.</p>
<div id="mix31-<?= $key31 ?>"></div>
<?php if($key31==='type'): ?><p id="mix31-other"></p><?php endif ?>
<?php if($key31==='use'): ?><details <?= $selectedUnits===null?'hidden':'' ?>><summary>Amoblamiento por destinación</summary><div id="stock-quality"></div></details><?php endif ?>
<?php if($key31==='stratum'): ?><div id="mix31-aging"></div>
<p>Priorice valor por m² junto con rotación. La propuesta inicial de arriendo es reducir al 50 % o menos las viviendas con 180 días o más en cada uno de estos dos estratos. Se mide sobre fichas con fecha de inicio.</p>
<details <?= $selectedUnits===null?'hidden':'' ?>><summary>Todos los usos · estrato dentro de cada tipo</summary><div id="stock-mix"></div></details><?php endif ?>
</div>
<?php endforeach ?>
<div class="stock-box" data-mix31-panel="5" hidden>
<h3>¿Qué diferencias debemos estudiar primero?</h3>
<p>Las brechas se ordenan por magnitud. Revise también los días en vitrina y la demanda del segmento. Una participación alta no justifica retirar inmuebles automáticamente.</p>
<p id="mix31-sales">En ventas, 22 cierres para $6.242 millones requieren un promedio de $283,7 millones. Contraste ese valor con los precios de los inmuebles de mayor valor y la capacidad de compra registrada.</p>
<div id="mix31-summary"></div>
</div>
<details class="guide31"><summary>¿Cómo interpretar las brechas y los semáforos? <span>?</span></summary>
<p>Brecha = meta menos participación actual, en puntos porcentuales. Si hay 38 % y se busca 47 %, faltan 9 puntos. Una cifra negativa indica peso superior al objetivo. El color mide distancia, no rentabilidad.</p>
<p>Verde hasta 2 puntos de distancia. Amarillo por encima de 2 y hasta 5. Rojo por encima de 5. Gris cuando falta base, hay filtros parciales o se consulta el consolidado. Estas tolerancias son de orientación. Los tres grupos tienen denominadores propios y sus brechas no se suman. En estratos, el escenario inicial conserva la composición histórica. El verde no acredita cumplimiento de entregas.</p>
</details>
<button class="btn" type="button" id="mix31-edit">Ver metas 2027 en el 3.1.7</button>
</div>
<div data-panel31="7" hidden class="stock-box" id="mix31-editor">
<h3>Metas de composición del inventario · 2027</h3>
<p>Distribuya el 100 % en cada grupo. Los valores iniciales de tipo y destinación son propuestas. En estratos se usa la mezcla residencial de diciembre de 2026 redondeada como referencia de partida. Gerencia puede sustituirla. Los presupuestos, entregas y metas de captación se conservan por separado.</p>
<?php if(!isset($mixRecords)): ?><p class="warn">No se pudieron leer las metas guardadas. Comparación pendiente.</p><?php endif ?>
<?php if(($mixNotice??'')==='failed'): ?><p class="warn">No se pudo guardar. Verifique los porcentajes y la versión vigente antes de reintentar.</p><?php endif ?>
<p id="mix31-all">Seleccione Arriendos o Ventas para consultar sus metas. Las dos líneas comparten inmuebles.</p>
<?php foreach($mixNames as $op31=>$label31):
$record31=$mixRecords[$op31]??[];
$values31=$record31['values']??InventoryMix::proposal($op31); ?>
<form data-target31="<?= $op31 ?>" method="post" action="?view=markets&amp;focus=inventory&amp;line=<?= $op31 ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>#inventario" hidden>
<p><b><?= $label31 ?></b> · <?= !isset($mixRecords)?'Sin verificar':($record31?'Guardado · versión '.(int)$record31['version']:'Propuesta inicial sin aprobar') ?></p>
<?php foreach(InventoryMix::GROUPS as $key31=>$labels31): ?>
<details><summary><?= $mixLabels[$key31] ?> · <strong data-sum31="<?= $key31 ?>"></strong></summary>
<div class="mix31-fields"><?php foreach($labels31 as $index31=>$item31): ?>
<label><?= $h($item31) ?> (%)<input data-field31="<?= $key31 ?>" type="number" required min="0" max="100" step="0.01" name="mix31[<?= $key31 ?>][<?= $index31 ?>]" value="<?= $h((string)$values31[$key31][$index31]) ?>" <?= $mixCanEdit?'':'readonly' ?>></label>
<?php endforeach ?></div></details>
<?php endforeach ?>
<?php if($mixCanEdit): ?>
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="saveMix31" value="1"><input type="hidden" name="version31" value="<?= (int)($record31['version']??0) ?>">
<p role="status"></p><button class="btn" type="submit">Guardar metas de <?= $label31 ?> 2027</button> <button type="reset" class="btn">Deshacer cambios</button>
<?php endif ?>
</form>
<?php endforeach ?>
<button class="btn" type="button" id="mix31-back">Comparar en el 3.1.2</button>
</div>
