<div class="stock-box" data-panel31="9" id="stock-view319" hidden>
<style>
#stock-view319 .fields319{display:flex;flex-wrap:wrap;align-items:end;gap:10px}
#stock-view319 .fields319 :is(select,input){width:100%;min-width:130px;max-width:255px}
#stock-view319 .scroll{max-height:52vh}
#stock-view319 th{position:sticky;top:0;background:#e6f1f7}
#stock-view319 td:last-child{white-space:normal;text-align:left;min-width:200px}
#stock-view319 .link319{background:transparent;color:#075a83;text-decoration:underline;padding:4px;font:inherit}
#stock-view319 .matrix319 td:nth-child(4){white-space:normal;min-width:215px;text-align:left}
</style>
<h3>3.1.9 Calidad de la información</h3>
<p id="stock-cut319"></p>
<nav class="nav31" id="stock-nav319" aria-label="Calidad del inventario">
<button type="button" data-q="1">3.1.9.1 Generalidades</button>
<button type="button" data-q="2">3.1.9.2 Diagnóstico</button>
<button type="button" data-q="3">3.1.9.3 Cobertura por campo</button>
<button type="button" data-q="4">3.1.9.4 Fichas por revisar</button>
<button type="button" data-q="5">3.1.9.5 Matriz de campos obligatorios</button>
</nav>
<div id="stock-guide319" hidden>
<h4>¿Cuándo podemos usar una ficha para tomar decisiones?</h4>
<p><b>Objetivo.</b> Identificar qué datos faltan o requieren verificación antes de comparar precios por m², segmentar la oferta o interpretar los días en vitrina.</p>
<p><b>Alcance.</b> Se revisa el inventario disponible al corte. Un inmueble mixto puede aparecer en ambas líneas. En Consolidado cuenta una vez y se revisan los importes de las operaciones habilitadas. Una ficha completa puede estar bloqueada para cotizar.</p>
<p><b>Lectura.</b> El diagnóstico asigna la primera incidencia en orden de revisión. La cobertura cuenta cada campo y el detalle muestra todas las incidencias de cada ficha. Un dato ausente puede deberse al origen o a la API. Un valor inválido incumple una regla del campo. Una alerta de área exige cotejar el soporte antes de cambiar el valor. Los campos que no aplican a la ficha se excluyen del porcentaje.</p>
<p><b>Para Mercadeo.</b> Antes de segmentar por barrio, área o amoblamiento, revise la cobertura del grupo. Un dato actual no acredita la condición de un contrato anterior. La vigencia se analiza en 3.1.3, el precio en 3.1.4 y la rotación en 3.1.5.</p>
<p>La matriz aplica controles adicionales por tipo y línea. Los KPI de Consultores evalúan los intentos de publicación y las correcciones. Esta vista no asigna errores a personas ni administra metas.</p>
</div>
<div id="stock-query319">
<div class="fields319">
<label>Tipo<select id="stock-type319"></select></label>
<label>Barrio<select id="stock-zone319"></select></label>
<label>Estrato o uso<select id="stock-stratum319"></select></label>
<label id="stock-filter319">Revisar<select id="stock-issue319"></select></label>
<?php if(!empty($manager)&&empty($personalLine)): ?><label id="stock-search319">Código<input id="stock-code319" type="search" placeholder="Ej. 32302"></label><?php endif ?>
<button type="button" id="stock-reset319">Limpiar filtros</button>
</div>
<p id="stock-status319" role="status"></p>
<div id="stock-results319"></div>
</div>
</div>
