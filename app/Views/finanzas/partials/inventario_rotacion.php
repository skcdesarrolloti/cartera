<div data-panel31="5" class="stock-box" hidden>
<h3>3.1.5 · Antigüedad y rotación</h3>
<details><summary>Generalidades · ¿Cuánto llevan los activos y cuánto tardaron los que salieron?</summary>
<p>La antigüedad cuenta días desde el inicio de la publicación abierta hasta el corte. La duración de salida mide el intervalo terminado como Arrendado o Vendido. Se toma la última salida por inmueble y línea en el período, incluso si la gestión fue de un tercero. Una republicación inicia otro intervalo. Un inmueble puede aparecer en ambos grupos.</p>
<p>La mediana indica el plazo central. Si el promedio es mucho mayor, algunos plazos largos lo elevan. El estrato y el barrio corresponden a la ficha disponible. Los casos sin inicio quedan fuera de los cálculos de tiempo. Una salida registrada no acredita una transacción de SKC.</p>
<p>Para Mercadeo, una oferta antigua junto con salidas rápidas en el mismo segmento justifica revisar las diferencias de precio, estado y exposición antes de captar más. Compare perfiles semejantes en 3.1.4.</p></details>
<p id="stock-period315"></p>
<div id="stock-view315">
<div class="nav31" id="stock-group315">
<?php foreach(['type'=>'Por tipo','zone'=>'Por barrio','level'=>'Por estrato'] as $key315=>$label315): ?>
<button type="button" data-group315="<?= $key315 ?>"><?= $label315 ?></button>
<?php endforeach ?>
</div>
<div class="nav31" id="stock-fields315">
<label>Oferta activa <select id="stock-base315"><option value="all">Toda la oferta del corte</option><option value="on">Solo cotizables</option></select></label>
<label>Tipo <select id="stock-type315"></select></label>
<label>Barrio <select id="stock-zone315"></select></label>
<label>Estrato <select id="stock-level315"></select></label>
<button type="button" id="stock-reset315">Limpiar filtros</button>
</div>
<p id="stock-goal315"></p>
<div id="stock-table315"></div>
<details><summary>¿Cómo leer las metas y las bases?</summary><p>Medibles / total indica la cobertura de fechas. El porcentaje de oferta antigua usa solo activos medibles. El reto de plazo se aplica al promedio de salidas medibles. Cada meta exige su propia muestra mínima. El guion indica que falta base. Cambiar a cotizables solo afecta los activos. En consolidado se muestran las líneas por separado porque un mixto puede participar en ambas.</p></details>
</div>
</div>
