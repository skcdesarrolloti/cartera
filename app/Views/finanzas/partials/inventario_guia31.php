<?php
$guide31=[
 1=>['Generalidades','¿Qué oferta puede atender a nuestros clientes?','Una referencia identifica un inmueble. La modalidad indica si se ofrece en arriendo, venta o ambos. La destinación describe su uso, por ejemplo vivienda o comercio.'],
 2=>['Composición','¿Qué tipo de inventario predomina?','La participación se calcula sobre las referencias de la selección. Compare estratos dentro del mismo tipo y separe vivienda, comercio y uso mixto.'],
 3=>['Disponibilidad y vigencia','¿Qué parte del inventario necesita verificación?','La fecha de edición no acredita una validación. Por vencer aún permite cotizar si Comercial lo confirma. Revise las referencias vencidas antes de ofrecerlas. Este control usa la consulta operativa de hoy, independiente del período histórico.'],
 4=>['Valor del inventario','¿Cuánto se pide por inmuebles similares?','El promedio suma los valores y divide por los casos con precio. La mediana es el valor central. Para comparar por m² revise la base medible, el rango de área, el uso y el amoblamiento. Son valores anunciados.'],
 5=>['Antigüedad y rotación','¿Qué inmuebles permanecen más tiempo en vitrina?','El porcentaje usa las fichas con inicio conocido. La antigüedad de los activos no es el tiempo que toma cerrar un negocio. Los retiros del período anterior ayudan a interpretar los plazos. Para medir la absorción de SKC faltan cierres propios conciliados y una base de inventario comparable para cada mes.'],
 6=>['Productividad','¿Cuántos inmuebles generan consultas?','Una tarea vinculada indica actividad. Cada inmueble cuenta una vez aunque tenga varias tareas. Las consultas sin desglose por operación de los mixtos se incluyen solo en el consolidado.'],
 7=>['Metas del inventario','¿Cómo se interpretan las metas del inventario?','Las metas de composición, valor y rotación se guardan por línea para 2027. Los cambios del escenario comercial solo duran esta consulta. Una diferencia de participación se mide en puntos porcentuales. Los retiros históricos no representan todo el inventario de aquel año.'],
 8=>['Tabla dinámica del inventario','¿Cómo combinar características sin duplicar inmuebles?','Seleccione filas y columnas. Cada celda cuenta inmuebles únicos. El porcentaje usa toda la selección filtrada. Los datos pendientes se conservan para que los totales cuadren.'],
 9=>['Calidad de la información','¿Qué datos impiden comparar o interpretar una ficha?','El diagnóstico cuenta una ficha por su primera incidencia. Cobertura por campo muestra todos los datos pendientes y permite consultar los códigos. Los KPI de Consultores miden la gestión del registro por separado.']
];
?>
<style>
#inventario [hidden]{display:none!important}
#inventario .nav31{display:flex;flex-wrap:wrap;gap:6px;margin:12px 0}
#inventario .nav31 button{font:inherit;font-size:.93em;font-weight:600;color:#154669;background:#edf4f8;border:1px solid transparent;border-radius:7px;padding:9px 12px;cursor:pointer}
#inventario .nav31 button[aria-pressed=true]{background:#006d65;color:#fff}
#inventario #stock-lines button[aria-pressed=true]{background:#145e98}
#inventario .guide31{padding:12px 16px;background:#f0f7fa;border-radius:9px;margin:12px 0}
#inventario .guide31 summary{font-weight:600;cursor:pointer}
#inventario .guide31 summary span{color:#145e98;border:1px solid;border-radius:50%;padding:0 6px;margin-left:5px}
#inventario #stock-controls{display:flex;flex-wrap:wrap;gap:10px;align-items:end}
#inventario #stock-controls select{max-width:230px}
#inventario #stock-pivot th{position:sticky;top:0;background:#e7f1f6}
</style>
<nav id="stock-lines" class="nav31" aria-label="Línea del inventario">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas','all'=>'Consolidado'] as $op31=>$name31): ?>
<button type="button" data-line31="<?= $op31 ?>"><?= $name31 ?></button>
<?php endforeach ?>
</nav>
<nav id="stock-sections" class="nav31" aria-label="Apartados de inventario">
<?php foreach($guide31 as $i31=>[$title31]): ?>
<button type="button" data-part31="<?= $i31 ?>">3.1.<?= $i31 ?> <?= $h($title31) ?></button>
<?php endforeach ?>
</nav>
<?php foreach($guide31 as $i31=>[$title31,$question31,$hint31]): ?>
<details class="guide31" data-panel31="<?= $i31 ?>" hidden><summary><?= $h($question31) ?> <span aria-label="Ayuda">?</span></summary><p><?= $h($hint31) ?></p></details>
<?php endforeach ?>
<div data-panel31="1" hidden>
<div class="stock-box" id="stock-overview31" aria-live="polite"></div>
<h3>Objetivo de SKC</h3>
<p>Determinar qué inmuebles podemos ofrecer, dónde se concentra el inventario y cuáles necesitan revisión antes de invertir en promoción o captar más.</p>
<p><b>Alcance.</b> La síntesis muestra la situación operativa de toda la línea, independiente del período y de los filtros de detalle. Las consultas históricas conservan el corte seleccionado. Arriendos incorpora los mixtos sin contrato vigente. Ventas incluye los mixtos ofrecidos en venta. El consolidado cuenta cada referencia una sola vez.</p>
<p><b>Cómo usarlo.</b> Compare la composición con las preferencias del 2.1. Si abundan inmuebles antiguos sin consultas, revise primero la vigencia y la exposición. Si faltan opciones compatibles, dimensione la captación en el 3.2.</p>
<p>Las fichas, publicaciones y validaciones se administran en el Dashboard Comercial. Las intervenciones se registran en Acciones de Mercadeo y los compromisos en Plan y seguimiento.</p>
</div>
