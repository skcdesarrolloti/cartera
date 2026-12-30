<div data-panel14 hidden id="plan14" data-year="<?= max(2027,(int)$year) ?>">
<h3>Penetración por barrio · SuCasa y las 16 inmobiliarias · Metas mensuales <?= max(2027,(int)$year) ?></h3>
<style>
#plan14 .grid14{overflow:auto;max-height:58vh}
#plan14 table{border-collapse:separate;border-spacing:0;width:100%;font-variant-numeric:tabular-nums}
#plan14 :is(td,th){white-space:nowrap;text-align:right;padding:9px;border-bottom:1px solid #dae6ef}
#plan14 tr>:first-child{position:sticky;left:0;text-align:left;background:white;z-index:1}
#plan14 thead th{position:sticky;top:0;background:#ebf4f9;z-index:2}
#plan14 thead th:first-child{z-index:3;background:#ebf4f9}
#plan14 .skc14{background:#def4ed;color:#005950;font-weight:bold}
#plan14 .lead14{background:#fff0cc;color:#764300}
#plan14 [aria-pressed=true]{background:#006f68;color:white}
#plan14 nav{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:10px 0}
</style>
<nav><button type="button" class="btn" data-op="arriendo">Arriendos</button><button type="button" class="btn" data-op="venta">Ventas</button>
<input type="search" placeholder="Buscar barrio" aria-label="Buscar barrio">
<select aria-label="Prioridad territorial"><option value="">Todos los barrios</option><option value="five">Cinco en seguimiento</option><option value="gap">Con brecha</option><option value="validate">Brecha sin búsquedas</option><option value="signal">Brecha con búsquedas</option><option value="na">Sin referencia externa</option></select>
<button type="button" class="btn" data-update>Actualizar</button></nav>
<nav><button type="button" class="btn" data-mode="0">Liderazgo</button><button type="button" class="btn" data-mode="1">Barrios × inmobiliarias</button><button type="button" class="btn" data-mode="2">Enero a diciembre</button><button type="button" class="btn" data-mode="3">Demanda y rentabilidad</button></nav>
<nav><button type="button" class="btn" data-mode="4">Inversión y reposición</button><button type="button" class="btn" data-mode="5">Captaciones mensuales</button><button type="button" class="btn" data-mode="6">Campañas de referidos</button></nav>
<div hidden data-options>
<p>Mercadeo sigue la cobertura territorial de todas las captaciones. La cuota de los consultores se conserva en el control mensual. Distribuya por origen únicamente dentro de la meta del barrio.</p>
<label>Escenario <select data-scenario><option>Todo el liderazgo</option><option>Expansión con búsquedas y cierres propios confirmados</option><option>Solo reposición</option><option>Expansión prioritaria · 3 o más cierres y búsquedas suficientes</option></select></label>
<label>Captaciones por referidos (%) <input data-percent type="number" min="0" max="100" step="1" value="50" style="width:5em"></label>
<label>Mostrar <select data-channel><option>Total</option><option>Referidos</option><option>Gestión directa</option></select></label>
<small>Simulación por línea, sin guardar. El 50 % es un supuesto editable. El consultor gestiona también las oportunidades referidas.</small>
</div>
<p role="status"></p><progress hidden aria-label="Consultando información territorial"></progress>
<div data-output></div>
<details><summary>Cómo interpretarlo y qué verificar</summary>
<p>Participación observada = fichas de la firma ÷ (disponibles de SuCasa al corte base + referencias externas del barrio). Cada código externo cuenta por firma y operación. Un inmueble puede estar en varias firmas. Un guion indica que no se observó la firma en la muestra. La cobertura es parcial.</p>
<p>La meta de diciembre toma el mayor entre la base de SuCasa y el líder externo aumentado según 3.1.7.7, redondeado hacia arriba y superando al líder al menos en una ficha. La cuota proyectada mantiene fija la competencia. Sin referencia se conserva la base como mínimo provisional. Valide primero la demanda en 3.2. El 4.2 analiza barrio y tipo, aquí se agrupan todos los tipos antes de elegir al líder.</p>
<p>Meta acumulada al mes = base + brecha × mes ÷ 12, redondeando el incremento hacia arriba. Se proyecta inventario al cierre de cada mes. Para conseguirlo hay que reponer también las salidas. Las colocaciones son metas anuales propias. El escenario usa el último corte externo anterior al plan y se recalcula al cambiar los parámetros. Se compara con cotizables actuales por separado.</p>
<p>Una búsqueda puede incluir varios barrios. Los cierres son propios del período indicado. Los referidos se vinculan por código único del inmueble y resultado verificado de 5.3.1, según modalidad de la ficha. S/D indica cruce pendiente. Las mixtas participan en ambas líneas. Los márgenes simulados son locales y no se guardan. Confirme costos, demanda y disponibilidad antes de asignar cuotas.</p></details>
</div>
