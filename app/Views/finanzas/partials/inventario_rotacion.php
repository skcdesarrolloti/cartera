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
<button type="button" data-group315="review">Más de 180 días · Diagnóstico</button>
</div>
<div class="nav31" id="stock-fields315">
<label>Oferta activa <select id="stock-base315"><option value="all">Toda la oferta del corte</option><option value="on">Solo cotizables</option></select></label>
<label>Tipo <select id="stock-type315"></select></label>
<label>Barrio <select id="stock-zone315"></select></label>
<label>Estrato <select id="stock-level315"></select></label>
<button type="button" id="stock-reset315">Limpiar filtros</button>
</div>
<div id="stock-review315" hidden>
<p id="stock-source315"></p>
<div class="nav31">
<label>Diagnóstico<select id="stock-choice315"><option value="">Todos</option><option>Recuperar</option><option>Ajustar precio</option><option>Ajustar promoción</option><option>Evaluar retiro</option></select></label>
<label>Código del inmueble<input id="stock-code315" type="search" placeholder="#"></label>
<a class="btn" id="stock-owner315">Informes a propietarios</a>
<a id="stock-calendar315">Calendario de comunicación</a>
</div>
<details><summary>¿Cómo se decide y qué confirmar con el propietario?</summary>
<p>Los totales corresponden a toda la selección de tipo, barrio y estrato. El código y el diagnóstico filtran el detalle. Solo se analizan publicaciones con más de 180 días. El resumen de antigüedad incluye también las de exactamente 180. Las consultas son tareas del período, no personas únicas. En mixtos el dato sin desglose no se atribuye a ninguna línea. Los portales, cotizaciones y visitas corresponden a la ficha. En mixtos pueden incluir ambas líneas. Una cotización puede existir sin una consulta directa. No se acredita exposición continua. Un guion indica información pendiente.</p>
<p>Primero verifique la disponibilidad. Con validación vencida, al menos 365 días, algún portal confirmado y cero tareas, cotizaciones y visitas en una ventana de al menos 180 días, se propone evaluar retiro con el propietario. Confirme el motivo y registre el acuerdo en Comercial. El silencio por sí solo nunca autoriza retirar.</p>
<p>En cotizables se sugiere revisar precio si el m² supera en más de 15 % la mediana de al menos cinco alternativas cotizables del mismo barrio, tipo, uso, estrato y amoblamiento, con área entre 80 % y 120 %. Se excluye la propia ficha. Son precios anunciados, no avalúos. Si hay cero tareas sin actividad adicional conocida, o se reportan cero portales, revise difusión. Para recuperar, confirme vigencia y condiciones o retome las consultas existentes.</p>
<p>Comparta el informe antes del vencimiento por el canal autorizado de Comercial. Registre disponibilidad, precio, cambios y próxima revisión. Si hay consultas, revise cotizaciones y visitas antes de proponer descuentos.</p>
</details></div>
<p id="stock-goal315"></p>
<div id="stock-table315"></div>
<details id="stock-help315"><summary>¿Cómo leer las metas y las bases?</summary><p>Medibles / total indica la cobertura de fechas. El porcentaje de oferta antigua usa solo activos medibles. El reto de plazo se aplica al promedio de salidas medibles. Cada meta exige su propia muestra mínima. El guion indica que falta base. Cambiar a cotizables solo afecta los activos. En consolidado se muestran las líneas por separado porque un mixto puede participar en ambas.</p></details>
</div>
</div>
