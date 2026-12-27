<div class="stock-box" data-panel31="8" id="stock-view318" hidden>
<style>
#stock-view318 .fields318{display:flex;flex-wrap:wrap;gap:10px;align-items:end;margin:12px 0}
#stock-view318 .fields318 label{display:grid;gap:4px;font-weight:600;max-width:100%}
#stock-view318 select{max-width:100%;font-weight:400}
#stock-view318 .cell318{color:#075a83;background:transparent;padding:4px 6px;text-decoration:underline;text-underline-offset:3px}
#stock-view318 .cell318:is(:hover,:focus){background:#dbefef}
#stock-view318 .scroll{max-height:52vh}
#stock-view318 thead th{position:sticky;top:0;z-index:1}
#stock-view318 tr>:first-child{position:sticky;left:0;background:#f1f7fa}
#stock-view318 thead tr>:first-child{z-index:2}
#stock-view318 tfoot td{font-weight:bold}
#stock-view318 dialog{margin:auto;width:min(1100px,94vw);max-height:88vh;border:1px solid #cddfe9;border-radius:12px;color:#153957}
#stock-view318 dialog::backdrop{background:#102b4580}
#stock-view318 fieldset{border:1px solid #c5dae5;border-radius:8px;max-width:100%}
#stock-view318 .choices318{max-height:145px;overflow:auto;display:flex;flex-wrap:wrap;gap:6px 14px}
#stock-view318 .choices318 input{width:auto}
</style>
<h3>3.1.8 Tabla dinámica del inventario</h3>
<p id="stock-source318"></p>
<nav class="nav31" id="stock-nav318" aria-label="Tabla dinámica del inventario">
<button type="button" data-tab318="1">3.1.8.1 Generalidades</button>
<button type="button" data-tab318="2">3.1.8.2 Consulta dinámica</button>
<button type="button" data-tab318="3">3.1.8.3 Cruces sugeridos</button>
</nav>
<div data-page318="1">
<h4>¿Qué decisión permite tomar?</h4>
<p>Identificar qué tipo de oferta se concentra en cada barrio y qué segmentos conviene revisar por precio, disponibilidad o tiempo en vitrina. Para el valor por m² del inventario se exige importe positivo, uso y amoblamiento identificados y superficie válida. En lotes solo se usa terreno ofrecido validado y no se exige amoblamiento. Las superficies en revisión quedan fuera del cálculo. Cada referencia aporta una sola ficha al cruce. Los inmuebles mixtos aparecen en las líneas habilitadas y una vez en Consolidado.</p>
<p>Elija una o dos características en cada eje y una medida. Por ejemplo, cruce barrio y tipo con estrato y amoblamiento. Puede seleccionar varios valores por filtro. Dentro de un filtro se acepta cualquiera de los marcados y entre filtros se deben cumplir todos.</p>
<p>Pulse una cifra para conocer las fichas que la componen. Los porcentajes usan el total filtrado. Las medianas y el CV se recalculan desde las fichas originales. Un guion indica que no hay base y un cero representa una medición conocida.</p>
<p>Para estudiar precios, seleccione Arriendos o Ventas y compare superficies y usos semejantes. La antigüedad mide días activos. La ausencia de consultas no demuestra sobreprecio. Las metas y brechas están en 3.1.7. Para contrastar los precios pedidos con los pactados, elija «Comparar con cierres» en Medida. El cruce usa grupos equivalentes y cada negocio se cuenta una vez.</p>
</div>
<div data-page318="2" hidden>
<details id="stock-filter318"><summary>Filtros múltiples <span id="stock-count318"></span></summary>
<div class="fields318"><label>Agregar filtro<select id="stock-add318"></select></label><button type="button" id="stock-clear318">Limpiar filtros</button></div>
<div id="stock-choices318"></div></details>
<p id="stock-applied318"></p>
<div class="fields318" id="stock-controls318">
<label>Filas<select id="stock-rows"></select></label>
<label>Segunda fila<select id="stock-row2318"></select></label>
<label>Columnas<select id="stock-columns"></select></label>
<label>Segunda columna<select id="stock-col2318"></select></label>
<label>Medida<select id="stock-measure">
<option value="n">Inmuebles únicos</option><option value="pct">% del total filtrado</option>
<option value="amount">Mediana del valor (COP)</option><option value="rate">Mediana por m² (COP)</option>
<option value="cv">CV del valor por m²</option><option value="out">Atípicos por m²</option>
<option value="age">Mediana de días en vitrina</option><option value="old">Con 180 días o más</option>
<option value="area">Mediana del área (m²)</option><option value="queries">Fichas con consultas</option>
<option value="none">Fichas sin consultas</option><option value="ready">Cotizables confirmados</option>
<option value="compare">Comparar con cierres 2025 y 2026</option>
</select></label>
<button type="button" id="stock-flip318">Intercambiar ejes</button><button type="button" id="stock-reset318">Restablecer</button>
</div>
<details><summary>¿Cómo se calcula la medida seleccionada? <span aria-label="Ayuda">?</span></summary><p id="stock-help318"></p></details>
<p role="status" id="stock-status318"></p>
<div id="stock-pivot"></div>
<button type="button" id="stock-export318">Descargar tabla CSV</button>
</div>
<div data-page318="3" hidden>
<p>Seleccione una pregunta para cargar el cruce. Se reemplazarán los filtros de esta consulta. Puede modificar los ejes o la medida después.</p>
<details><summary>Consultas frecuentes y comparación con cierres</summary><div id="stock-presets318" class="nav31"></div></details>
</div>
<dialog id="stock-detail318" aria-labelledby="stock-title318">
<form method="dialog"><button>Volver al cruce</button></form>
<h3 id="stock-title318"></h3><p id="stock-info318"></p>
<div class="scroll" id="stock-list318"></div>
</dialog>
</div>
