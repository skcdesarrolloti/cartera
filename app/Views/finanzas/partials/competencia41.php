<style>
#competition-scope [hidden]{display:none!important}
#competition-scope{white-space:normal;text-align:left;font-weight:400;line-height:1.45;overflow:auto}
#competition-scope h2{margin:0}
#panel41 .bar41{display:flex;flex-wrap:wrap;align-items:end;gap:8px;margin:12px 0}
#panel41 label{font-weight:600;font-size:.9rem;flex:1 1 145px;min-width:0}
#panel41 select,#panel41 button:not(.row-guide){display:block;width:100%;font:inherit;border:1px solid #bfd6e3;background:white;color:#123d5c;border-radius:7px;padding:9px;cursor:pointer}
#panel41 button:not(.row-guide){width:auto;background:#edf5f8;font-weight:600}
#panel41 button[aria-pressed=true]{background:#006f68;color:white}
#panel41 .grid41{overflow:auto;max-height:65vh}
#panel41 thead th{position:sticky;top:0}
#panel41 td:nth-child(n+2),#panel41 th:nth-child(n+2){text-align:right;font-variant-numeric:tabular-nums}
#panel41 small{display:block;color:#48637b}
#panel41 .light41{display:inline-block;padding:3px 8px;border-radius:6px;font-size:.87rem;font-weight:600}
#panel41 .l0{background:#edf0f4;color:#455466}
#panel41 .l1{background:#fce4e2;color:#902520}
#panel41 .l2{background:#fff0c4;color:#704900}
#panel41 .l3{background:#d5f4ea;color:#075747}
#panel41 [role=status]{padding:10px;background:#edf7f7;border-left:3px solid #008479}
#panel41 #table41 summary{padding:3px 0;color:#075e84}
#panel41 #table41 details{min-width:135px;text-align:left}
#panel41 #table41 details[open]{min-width:240px}
#panel41 #table41 a{color:#005a8b;text-decoration:underline}
#panel41 #table41 details p{margin:6px 0;border-top:1px solid #e5eef2}
#panel41 button.row-guide{display:inline-flex;align-items:center;justify-content:center;vertical-align:middle;padding:0;width:20px;height:20px;min-height:0}
#panel41 #table41 button.expand41{display:inline-block;font-size:.88rem;padding:5px 10px;margin-top:4px;color:#006f68}
#panel41 #table41 .extra41>td{background:#f2f7fa;padding:14px;text-align:left;white-space:normal}
#panel41 .cards41{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,355px),1fr));gap:10px}
#panel41 .property41{display:grid;align-content:start;gap:6px;padding:12px;border:1px solid #c6dce5;border-radius:9px;background:#fff;overflow-wrap:anywhere}
#panel41 .property41>span:first-of-type{color:#006e65;font-weight:600}
#panel41 .property41>div{display:flex;gap:6px 15px;flex-wrap:wrap;font-size:.9em}
#panel41 .extra41 input{width:min(100%,265px);padding:8px;border:1px solid #bfd6e3;border-radius:7px}
#panel41 .extra41 .bar41{align-items:center}
#panel41 #table41 details[open] .property41{min-width:280px}
</style>
<div id="panel41">
<h3>4.1 Presencia inmobiliaria en Cartagena</h3>
<div class="bar41" id="op41">
<button type="button">Arriendos</button><button type="button">Ventas</button>
</div>
<div class="bar41" id="tabs41">
<button type="button">Generalidades</button><button type="button">Por inmobiliaria</button>
<button type="button">Por barrio</button><button type="button">Precios por m²</button>
<button type="button">Histórico mensual</button><button type="button">Cruce con 3.2</button>
</div>
<div id="guide41" hidden>
<p><b>Objetivo.</b> Ubicar quién ofrece el tipo de inmueble que SuCasa necesita en cada barrio. Use los perfiles del 3.2 para elegir barrio, tipo y operación. Confirme la vigencia antes de decidir una captación.</p>
<p><b>Selección.</b> Seguimos 15 firmas y una adicional por el empate de Cartagena Inmuebles SAS y OG Realty Partners en 263 anuncios en el directorio de Aptología. La selección inicial es independiente de los códigos observados en cada corte.</p>
<p><b>Alcance.</b> Son publicaciones observadas en catálogos y muestras indexadas. Una propiedad anunciada por dos firmas puede aparecer en ambas. Una ficha mixta cuenta una vez en cada línea. Sin observar significa que la muestra no permite confirmar existencias.</p>
<p><b>Seguimiento.</b> Cada mes se incorpora un corte fechado de fuentes públicas o autorizadas. El selector es independiente del período contable. No se suman meses ni se reconstruyen meses sin evidencia. Revise si cambió la cobertura antes de interpretar una variación.</p>
</div>
<div id="filters41" class="bar41">
<label>Corte de Competencia<select id="cut41"></select></label>
<label>Barrio<select id="zone41"></select></label>
<label>Tipo de inmueble<select id="type41"></select></label>
<label>Inmobiliaria<select id="firm41"></select></label>
<label id="priorityLabel41" hidden>Necesidad del 3.2<select id="priority41"><option value="first">Captar primero</option><option value="check">Por validar</option></select></label>
<button type="button" id="gaps41" aria-pressed="false" hidden>Solo sin coincidencia</button>
<button type="button" id="rentHistory41" aria-pressed="false" hidden>Colocaciones SuCasa</button>
<button type="button" id="clear41">Limpiar filtros</button>
</div>
<p role="status" id="summary41">Cargando cortes…</p>
<div id="results41">
<p id="hint41"></p>
<div class="grid41"><table id="table41"></table></div>
<details id="helpRent41" hidden><summary>¿Cómo comparamos los contratos y qué decisión sugieren?</summary>
<p>Los cupos provienen del 3.2. El intervalo describe los cánones de las fichas consultadas y puede diferir del presupuesto declarado. Tomamos la mediana de las áreas positivas de esas fichas como referencia, una vez por ficha. No equivale al metraje pedido por el cliente.</p>
<p>Contamos contratos ejecutados con el mismo barrio, tipo y estrato o uso registrado, con canon mensual positivo sin administración y área del 80 % al 120 % de la referencia. Se muestran cantidad y mediana del canon por año. El detalle permite ver también las áreas fuera del intervalo. Un contrato puede servir como referencia en más de un perfil. No sume las filas.</p>
<p>Si hay cierres en rango, busque oferta similar y confirme las condiciones actuales. Si solo hay cierres dentro del precio con otra superficie, confirme si el cliente acepta ese metraje. Para sugerir revisar al alza exigimos tres comparables como mínimo, al menos uno en 2026 y todos por encima o en el límite superior excluido. Si todos están por debajo, explore opciones más económicas. Con datos parciales o dispersos, valide antes de cambiar. Verifique amoblamiento, administración y vigencia de los atributos al cierre. Las sugerencias no modifican metas ni precios.</p></details>
<details id="method41" hidden><summary>¿Qué significa una coincidencia?</summary>
<p>Tomamos los cupos del 3.2 después de descontar la cobertura y la posible recuperación. La selección del encabezado define la necesidad y el corte de Competencia define los anuncios. Una referencia puede aparecer en varios estratos. El resumen la cuenta una sola vez por firma y modalidad.</p>
<p>Verde indica coincidencia de barrio, tipo y precio publicado en COP, con límite inferior incluido y superior excluido. Amarillo indica precio pendiente y rojo, precios fuera del rango. Gris indica que no observamos el mismo barrio y tipo. Cuando hay varias situaciones se muestra la mejor coincidencia y el detalle conserva las demás.</p>
<p>Confirme área, estrato o uso, administración, vigencia y posibilidad de colaboración. Un aviso puede estar en varias firmas y no reduce los cupos del 3.2.</p>
<p>En «Solo sin coincidencia», el diagnóstico contrasta los extremos publicados con el presupuesto. Con cinco o más precios de al menos dos firmas por encima del rango se recomienda revisar el presupuesto. Con oferta a ambos lados se investiga el segmento intermedio. Una muestra escasa requiere verificación local. No se cambian precios automáticamente.</p></details>
<details id="metrics41"><summary>¿Cómo se calculan la participación, el precio y el semáforo?</summary>
<p>Participación observada = códigos distintos de la firma ÷ códigos de todas las firmas para el mismo corte, operación, barrio y tipo. Al filtrar una firma se conserva la base. En «Por barrio» la base es cada barrio. Sin firma seleccionada se muestra quién lidera, incluidos empates.</p>
<p>El precio es la mediana de los precios publicados en COP divididos individualmente por su área en m². En arriendos corresponde al canon anunciado mensual. Faltantes, moneda no verificable y datos en revisión quedan fuera del precio. No se ajusta por administración, amoblamiento o estado. El precio publicado no demuestra un cierre.</p>
<p>El semáforo indica cantidad de referencias con precio y área dentro de cada grupo. Gris sin datos, rojo 1–2, amarillo 3–4 y verde desde 5. Es un criterio orientativo de muestra. Incluso en verde, contraste las características antes de valorar.</p>
</details>
</div>
</div>
