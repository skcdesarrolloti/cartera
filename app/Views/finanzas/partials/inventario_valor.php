<?php
use App\Services\InventoryValue as Value314;
$edit314=!empty($manager)&&!empty($mayUpdate)&&empty($personalLine)&&isset($valueRecords);
?>
<style>
#inventario .value314 tfoot td{font-weight:bold}
#inventario .value314 table{width:100%}
#inventario .value314 th,#inventario .value314 td{text-align:right}
#inventario .value314 :is(th,td):first-child{text-align:left}
#inventario .value314 input[type=number]{width:145px}
#inventario .value314 .future314{color:#006a62;font-weight:700}
#inventario .value314 select{padding:8px;max-width:100%}
#inventario .value314 .guide31{margin:10px 0}
</style>
<div data-panel31="4" hidden>
<nav class="nav31" aria-label="Vistas de valor del inventario">
<button type="button" id="stock-plan314" aria-pressed="true">Referencia y metas 2027</button>
<button type="button" id="stock-cross314" aria-pressed="false">Comparables y rotación</button>
<button type="button" id="stock-detail314" aria-pressed="false" <?= $selectedUnits===null?'disabled':'' ?>>Detalle por tipo de inmueble</button>
</nav>
<div id="stock-comps314" hidden class="stock-box value314">
<h3>3.1.4 · Valor por m² y tiempo en vitrina</h3>
<p id="stock-scope314"></p>
<div id="stock-select314">
<label>Mercado<select id="stock-market314"><option value="high">Vivienda · estratos 5 y 6</option><option value="Comercio">Comercio</option><option value="Vivienda">Toda la vivienda</option><option value="Mixto">Uso mixto</option></select></label>
<?php foreach(['type'=>'Tipo','zone'=>'Barrio','level'=>'Estrato','range'=>'Área m²','furnished'=>'Amoblamiento'] as $dimension314=>$caption314): ?>
<label><?= $caption314 ?><select id="stock-cmp-<?= $dimension314 ?>"><option value="">Todos</option></select></label>
<?php endforeach ?>
<label>Agrupar por<select id="stock-group314"><option value="exact">Perfil completo</option><option value="type">Tipo</option><option value="zone">Barrio</option><option value="level">Estrato</option><option value="range">Rango de área</option></select></label>
<button type="button" class="btn" id="stock-reset314">Limpiar filtros</button>
</div>
<details class="guide31"><summary>¿Qué indica una oportunidad de captación?</summary>
<p>Busque una mediana alta por m² y revise si hay salidas recientes de ese perfil y cuántos días tardaron. Las fichas aún activas pueden llevar muchos días publicadas. La antigüedad de las activas y el plazo de los negocios cerrados miden cosas distintas.</p>
<p>Perfil completo separa tipo, barrio, estrato, área y amoblamiento. Las demás agrupaciones mezclan perfiles y sirven para explorar. Pulse el CV para ver códigos, superficies y atípicos. Menos de cinco precios o tres plazos de salida dan una señal preliminar. El guion significa que falta información.</p>
<p>Las salidas corresponden al último fin de publicación por referencia y línea con motivo Arrendado o Vendido en el período. Se usan los atributos disponibles de la ficha. Una salida no acredita la intervención de SKC ni el importe final. Las áreas pendientes se excluyen del cálculo por m².</p></details>
<div id="stock-groups314" aria-live="polite"></div>
</div>
<div id="stock-analysis314" class="stock-box value314">
<h3>3.1.4 · ¿Dónde estamos y a dónde queremos llegar?</h3>
<p>Comparamos la oferta cotizable del 27 de diciembre de 2026 con la composición de precios que buscamos al cierre de 2027. Valores anunciados en COP. En arriendo se usa el canon mensual sin sumar administración. En ventas se usa el precio pedido.</p>
<label>Segmento<select id="stock-segment314">
<?php foreach(Value314::SEGMENTS as $key314=>[$use314,$fur314]): ?>
<option value="<?= $key314 ?>"><?= $h($use314.' · '.$fur314) ?></option>
<?php endforeach ?>
</select></label>
<div id="stock-result314"></div>
<details class="guide31"><summary>¿De dónde salen las propuestas? · Ayuda</summary>
<p>En arriendos proponemos aumentar 5 % la mediana del canon y la mediana por m². En vivienda aplicamos el mismo reto al promedio. En comercio mantenemos el promedio como referencia porque los locales, oficinas, hoteles y bodegas tienen tamaños y precios muy distintos.</p>
<p>En ventas conservamos el promedio y la mediana por inmueble como referencias. El reto es ganar 3 % por m² con propiedades de área adecuada. Para los 22 cierres previstos por $6.242 millones se necesitan $283,7 millones por negocio en promedio. Un precio anunciado más alto por sí solo no acerca a SKC a esa meta.</p>
<p>El CV es la desviación estándar poblacional de los precios por m² dividida por su media. Proponemos reducirlo un 10 % relativo. Si hoy es 40 %, el límite propuesto es 36 %. Revise áreas y compare inmuebles semejantes antes de interpretar la dispersión. No descarte atípicos automáticamente ni suba precios para cumplir la meta.</p>
<p>Son hipótesis de planeación y se pueden editar en 3.1.7. Para fijar metas pedimos al menos diez valores por m² en la referencia. De diez a diecinueve son exploratorias. Compruebe la rotación y las colocaciones junto con los precios.</p></details>
<details><summary>¿Qué entra en la muestra?</summary>
<p>Una referencia por línea. Un mixto de arriendo y venta puede participar en ambas. La destinación mixta se sigue por separado en el detalle. De 409 arriendos quedaron fuera de estos cuatro segmentos 14 de uso mixto y uno de comercio sin amoblamiento confirmado. De 347 ventas quedaron fuera 58 de uso mixto y dos de comercio sin confirmar.</p>
<p>El promedio y la mediana del importe usan precios positivos. La mediana por m² y el CV requieren además área válida. En la base de vivienda sin amoblar conservamos el canon del #32302 y apartamos sus 29 m² mientras se contrastan con los 153 m² publicados. La lista del detalle conserva la ficha original.</p>
<p>La referencia es fija. Los filtros de barrio, estrato y tipo se aplican solo al detalle. El avance se muestra cuando el corte seleccionado de 2027 tiene una verificación operativa de cotización del mismo día.</p></details>
<button type="button" id="stock-edit314" class="btn">Ver metas de valor en 3.1.7</button>
</div>
</div>
<div data-panel31="7" hidden class="stock-box value314" id="stock-editor314">
<details id="stock-config314" <?= !empty($valueNotice)?'open':'' ?>><summary>3.1.4 · Metas de valor del inventario 2027</summary>
<p>Edite los importes en pesos enteros y el CV máximo en porcentaje. Los cambios afectan únicamente la línea seleccionada. No modifican los precios de las fichas, la composición del 3.1.2 ni el presupuesto.</p>
<?php if(!isset($valueRecords)): ?><p class="warn">No se pudieron consultar las metas. Vuelva a cargar la página.</p><?php endif ?>
<?php if(($valueNotice??'')==='failed'): ?><p class="warn">No se guardó. Revise los valores y la versión vigente.</p><?php elseif(($valueNotice??'')==='saved'): ?><p role="status">Metas de valor guardadas.</p><?php endif ?>
<p id="stock-both314">Seleccione Arriendos o Ventas para consultar las metas.</p>
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op314=>$label314):
$rec314=$valueRecords[$op314]??[];
$goals314=$rec314['values']??Value314::proposal($op314); ?>
<form method="post" data-value314="<?= $op314 ?>" hidden action="?view=markets&amp;focus=inventory&amp;line=<?= $op314 ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>#inventario">
<p data-status314><?= $label314 ?> · <?= !isset($valueRecords)?'Sin verificar':($rec314?'Guardado · versión '.(int)$rec314['version']:'Propuesta sin aprobar') ?></p>
<div class="scroll"><table><thead><tr><th>Segmento</th><th>Promedio</th><th>Mediana</th><th>Mediana por m²</th><th>CV máximo %</th></tr></thead><tbody>
<?php foreach(Value314::SEGMENTS as $key314=>$pair314): $name314=implode(' · ',$pair314); ?>
<tr><td><?= $h($name314) ?></td>
<?php if(!isset($goals314[$key314])): ?><td colspan="4">En observación · cinco muestras</td>
<?php else: foreach($goals314[$key314] as $i314=>$v314): ?>
<td><input data-key314="<?= $key314 ?>" type="number" aria-label="<?= $h($name314.' · '.Value314::METRICS[$i314]) ?>" name="value314[<?= $key314 ?>][<?= $i314 ?>]" value="<?= $h((string)$v314) ?>" <?= $i314===3?'min="0" max="999.9" step="0.1"':'min="1" max="9999999999999" step="1"' ?> required <?= $edit314?'':'readonly' ?>></td>
<?php endforeach;endif ?></tr>
<?php endforeach ?></tbody></table></div>
<?php if($edit314): ?>
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="saveValue314" value="1"><input type="hidden" name="version314" value="<?= (int)($rec314['version']??0) ?>">
<button class="btn" type="submit">Guardar metas de valor · <?= $label314 ?></button> <button class="btn" type="reset">Deshacer cambios</button>
<?php endif ?></form>
<?php endforeach ?>
<button type="button" id="stock-back314" class="btn">Volver al 3.1.4</button></details></div>
