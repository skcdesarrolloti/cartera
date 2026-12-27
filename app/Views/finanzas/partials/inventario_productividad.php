<div class="stock-box" data-panel31="6" hidden>
<h3>3.1.6 · Productividad del inventario</h3>
<details><summary>Generalidades · ¿Qué genera cada inmueble mientras está en vitrina?</summary>
<p>El objetivo es distinguir falta de exposición, interés sin visita y visitas sin cierre. Incluye fichas disponibles al corte y otras con publicación o salida documentada en el período. Una ficha cuenta una vez. Los días publicados se limitan al período. La columna Vitrina usa la antigüedad del 3.1.5 en las fichas disponibles. Una ficha en arriendo exclusivo con contrato vigente permanece en el histórico. Los mixtos ocupados pueden seguir disponibles para venta. Disponibilidad no garantiza habilitación para cotizar.</p>
<p>Consulta significa tarea vinculada, no persona única. Comercial puede cotizar una alternativa que el cliente no consultó. La promoción puede cubrir solo parte del período. Las visitas se leen del registro de la ficha. Un contrato vinculado no prueba que SKC haya cerrado el negocio.</p>
<p>Negocios usa la fecha de ejecución y el identificador único de 2.4.2. Ventas exige intermediación propia confirmada. Solo se asigna por referencia o código inequívoco. Un guion indica un dato pendiente. Se omiten los ceros de negocios si el detalle está incompleto o existen casos sin confirmar. No se suman las etapas ni se interpretan como una conversión individual.</p></details>
<p id="stock-scope316"></p>
<a id="stock-ref316" href="?view=markets&amp;focus=inventory&amp;tab31=6&amp;year=2026&amp;month=0&amp;line=<?= $sales?'venta':'arriendo' ?>#inventario">Ver referencia anual 2026 y metas propuestas</a>
<div id="stock-body316">
<div class="nav31" id="stock-nav316">
<button type="button" data-part316="summary">Resumen</button>
<button type="button" data-part316="cases">Situaciones y días en vitrina</button>
<button type="button" data-part316="detail">Por inmueble</button>
<button type="button" data-part316="goals">Metas propuestas 2027</button>
</div>
<div id="stock-filters316" class="nav31">
<label>Fichas<select id="stock-mode316"><option value="own">Exclusivas de la línea</option><option value="mixed">Mixtas · actividad compartida</option></select></label>
<label>Estado<select id="stock-state316"><option value="">Todo el período</option><option value="on">Disponibles al corte</option><option value="off">Otras publicadas</option></select></label>
<label>Tipo<select id="stock-type316"></select></label>
<label>Barrio<select id="stock-zone316"></select></label>
<?php if(!empty($manager)&&empty($personalLine)): ?><label>Código<input id="stock-code316" type="search" placeholder="#"></label><?php endif ?>
<label id="stock-caseLabel316" hidden>Situación<select id="stock-case316"><option value="">Todas</option></select></label>
<label id="stock-bandLabel316" hidden>Días en vitrina<select id="stock-band316"><option value="">Todos</option></select></label>
<button type="button" id="stock-reset316">Limpiar filtros</button>
</div>
<details id="stock-guide316" hidden><summary>¿Cómo se clasifica una ficha y qué debe revisar cada área?</summary>
<p>Una ficha cuenta una vez. Primero se identifica el negocio conciliado y después la visita. Si ninguno consta, se cruzan consultas y cotizaciones. La situación 4 exige ambas y cero visitas explícitas. La 2 se reserva para cotizaciones sin consulta directa. Los datos insuficientes se separan. La falta de vínculo con un cierre no prueba pérdida.</p>
<p>Vitrina mide la edad de la publicación abierta al corte o la duración de la última publicación finalizada en el período. Puede empezar antes del año seleccionado. Si falta una fecha fiable se muestra «Sin plazo». La actividad corresponde al período y puede incluir otras publicaciones de la ficha.</p>
<p><strong>Mercadeo</strong> revisa visibilidad, canal y anuncio en 1 y 2. <strong>Oferta</strong> verifica disponibilidad, precio y condiciones en 3 y 4. <strong>Comercial</strong> comprueba atención, citas y objeciones en 3 a 5. En 6, las tres áreas estudian qué perfiles y canales funcionaron. Son revisiones sugeridas, sin atribuir culpas.</p>
<p>Priorice las disponibles con más de 180 días. Confirme con el propietario antes de modificar condiciones. Las demás publicaciones sirven para aprender del histórico. Para consultar códigos, filtre situación y plazo y abra «Por inmueble».</p>
</details>
<div id="stock-results316" aria-live="polite"></div>
</div>
</div>
