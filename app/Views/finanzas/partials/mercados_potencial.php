<?php $potential24=$profile['potential']??[]; ?>
<section id="invisible24" hidden>
<style>
:is(#invisible24,#demostrado24) nav,:is(#invisible24,#demostrado24) .options24{display:flex;flex-wrap:wrap;gap:12px;margin:14px 0}
:is(#invisible24,#demostrado24) .options24 input{max-width:150px;display:block}
:is(#invisible24,#demostrado24) .heat24{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:8px}
:is(#invisible24,#demostrado24) button{background:#edf4fa;color:#14395a;border:1px solid #c6dbe9;border-radius:8px;text-align:left;padding:12px}
:is(#invisible24,#demostrado24) button[aria-pressed=true]{outline:2px solid #12578a}
:is(#invisible24,#demostrado24) button small{display:block;margin-top:6px}
:is(#invisible24,#demostrado24) .heat24 button:nth-child(1){background:#ffebce}
:is(#invisible24,#demostrado24) .heat24 button:nth-child(2){background:#d8f4ef}
:is(#invisible24,#demostrado24) .scroll{max-height:42vh;overflow:auto}
:is(#invisible24,#demostrado24) th{position:sticky;top:0;background:#e9f3fa}
:is(#invisible24,#demostrado24) summary{cursor:pointer;color:#165680}
</style>
<nav aria-label="Operación de demanda potencial">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op24=>$label24): ?>
<a class="btn <?= $line===$op24?'active':'' ?>" href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','line'=>$op24,'year'=>$year,'month'=>$m])) ?>#invisible24"><?= $label24 ?></a>
<?php endforeach ?>
</nav>
<h2>2.4A Demanda invisible · <?= $sales?'Ventas':'Arriendos' ?> · <?= $h($range) ?> <?= $year ?></h2>
<div data-report-market="mapa"></div>
<p><b>¿Dónde tenemos poca presencia?</b> Compara la oferta al cierre con las búsquedas del período. Pocas consultas pueden reflejar poca exposición. El tamaño de la demanda aún no observada sigue por medir.</p>
<a href="?view=markets&amp;focus=demand&amp;line=<?= $line ?>&amp;year=<?= max($year,\App\Services\MarketPilot::YEAR) ?>&amp;month=<?= $m ?>&amp;trend=1#campaigns24">Ver campañas piloto en Acciones de Mercadeo →</a>
<?php if(!$closed): ?><p>Sin meses cerrados para esta selección. Elige un período cerrado.</p>
<?php elseif(!$potential24): ?><p>Falta conciliar el directorio, el inventario al corte o las búsquedas. Usa Actualizar todo. No se estiman ceros.</p>
<?php else: ?>
<p><b><?= $number($potential24['linked']) ?> de <?= $number($search['count']) ?> búsquedas únicas</b> asociadas al directorio de Cartagena · <?= $number(count($potential24['zones'])) ?> zonas · Oferta al <?= $h($potential24['date']) ?>.</p>
<details><summary>? Cómo interpretar el mapa de calor y sus límites</summary>
<p>El mapa agrupa barrios por nivel de presencia. Los polígonos geográficos están pendientes. El directorio de Reportes puede incluir sectores y municipios vecinos. Quedaron fuera <?= $number($potential24['outside']) ?> referencias disponibles o inciertas sin coincidencia en el directorio. <?= $potential24['partial']?'La cobertura histórica completa está pendiente de validación.':'' ?></p>
<p>Disponible significa que figuraba disponible al corte. Una ficha mixta participa una vez por línea. La oferta al cierre puede ser distinta a la del día de la solicitud. Los límites son exploratorios y se aplican al período seleccionado. Cambiarlos no modifica presupuestos.</p>
<p>Cada búsqueda figura una sola vez en el total y una vez en cada barrio aceptado. No sumes las filas. Se prioriza el barrio pedido, luego la nota y finalmente el anuncio. El tipo más frecuente también puede inferirse. Sin señal significa que no se pudo asociar una búsqueda al barrio.</p>
</details>
<nav aria-label="Análisis del potencial">
<button type="button" data-view24="map" aria-pressed="true">Presencia por barrio</button>
<button type="button" data-view24="value" aria-pressed="false">Estrato y <?= $sales?'precio':'canon' ?> por m²</button>
</nav>
<div class="options24">
<label>Tipo de inmueble<select id="type24"><option value="">Todos</option></select></label>
<label>Estrato<select id="stratum24"><option value="">Todos</option><option>3 y 4</option><option>5 y 6</option><?php foreach(range(1,6) as $e24): ?><option><?= $e24 ?></option><?php endforeach ?><option>Sin dato</option></select></label>
<label>Amoblamiento<select id="furniture24"><option value="">Todos</option><option>Sin amoblar</option><option>Amoblado</option><option>Parcial</option><option>Sin confirmar</option></select></label>
<label>Área (m²)<select data-filter24="area_m2"><option value="">Todas</option></select></label>
<label>Buscar barrio<input id="find24" type="search" placeholder="Nombre"></label>
<button type="button" id="reset24">Limpiar filtros</button>
</div>
<details><summary>Más filtros · Destinación, habitaciones, baños y parqueaderos</summary>
<div class="options24"><?php foreach(['destinacion'=>'Destinación','habitaciones'=>'Habitaciones','banos'=>'Baños','parqueaderos'=>'Parqueaderos'] as $key24=>$filter24): ?>
<label><?= $filter24 ?><select data-filter24="<?= $key24 ?>"><option value="">Todos</option></select></label>
<?php endforeach ?></div>
<p>Se comparan los valores registrados. Elegir un dato concreto excluye fichas sin ese dato. Las necesidades pueden incluir indicios de notas y anuncios.</p></details>
<p id="scope24" aria-live="polite"></p>
<div id="map24">
<details><summary>? ¿Cómo se estima el potencial?</summary>
<p>Prioridad para probar interés en zonas de poca oferta. Alta con señales de un mismo tipo en dos o más meses y al menos una búsqueda de barrio único o un pedido explícito. Media con dos o más búsquedas. Inicial con una. Sin evidencia cuando no hay búsquedas. Si la oferta incierta puede cambiar el grupo, primero se debe confirmar. Es una hipótesis comercial, no una proyección de negocios.</p>
<p>El mes es el de la tarea más reciente. Los filtros excluyen los datos desconocidos cuando se elige una característica concreta. La ausencia de coincidencias puede deberse a fichas incompletas. El estrato proviene de la búsqueda, nota o ficha asociada, nunca del nombre del barrio.</p></details>
<div class="options24">
<label>Poca oferta · hasta<input id="low24" type="number" min="0" value="1"></label>
<label>Pocas búsquedas · hasta<input id="few24" type="number" min="0" value="3"></label>
</div>
<div class="heat24" aria-label="Mapa de calor por zonas"></div>
<h3 id="selection24" aria-live="polite"></h3>
<div class="scroll"><table><thead><tr><th>Barrio</th><th>Prioridad de prueba</th><th>Tipo más frecuente</th><th>Disponibles</th><th>Inciertos</th><th>Búsquedas</th><th>Meses</th><th>Pedido</th><th>Nota</th><th>Anuncio</th></tr></thead><tbody></tbody></table></div>
</div>
<div id="value24" hidden>
<h3><?= $sales?'Precio de venta':'Canon mensual' ?> por m² de la oferta disponible · COP</h3>
<p id="mix24"></p>
<details><summary>? Cómo comparar segmentos y decidir dónde crecer</summary>
<p>Compara el mismo tipo, destino, rango de área y amoblamiento. Se divide el <?= $sales?'precio de oferta':'canon de ficha' ?> entre el área en m² de cada inmueble con ambos valores positivos. La mediana es el valor central. La variación compara contra la mediana de estratos 3 y 4 del mismo tipo, destino, rango de área y amoblamiento en las zonas seleccionadas, antes del filtro de estrato. Exige tres valores por grupo. Los datos sin confirmar quedan separados.</p>
<p>La participación usa todos los disponibles del tipo, destino, rango de área y amoblamiento en las zonas seleccionadas, incluidos los de estrato desconocido. Los valores de ficha pueden haber cambiado desde el corte. <?= $sales?'El precio final de venta':'El canon efectivamente contratado por m²' ?> está pendiente de conciliación. Un precio anunciado mayor por sí solo no garantiza mejor colocación.</p></details>
<div class="scroll"><table><thead><tr><th>Tipo</th><th>Destino</th><th>Amoblamiento</th><th>Área m²</th><th>Estrato</th><th>Disponibles</th><th>Participación</th><th>Con valor/m²</th><th>Mediana/m²</th><th>Vs. 3 y 4</th></tr></thead><tbody></tbody></table></div>
</div>
<p><small>Reportes Gerenciales · Directorio de barrios, cobertura de oferta y detalle de conversión de tickets.</small></p>
<script>
(()=>{
const zones=<?= json_encode($potential24['zones'],JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const signals=<?= json_encode($potential24['signals'],JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const units=<?= json_encode($potential24['units'],JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const get=s=>document.querySelector('#invisible24 '+s)
const titles=['Poca oferta y pocas búsquedas','Poca oferta con interés','Oferta por confirmar','Mayor oferta y pocas búsquedas','Mayor oferta con interés']
const notes=['Potencial por explorar. Sin evidencia suficiente para fijar captaciones.','Hay interés observable. Revisa cuántos pidieron la zona expresamente.','La disponibilidad incierta puede cambiar la clasificación.','Conviene distinguir falta de exposición de falta de interés.','Referencia para comparar con zonas de menor presencia.']
let selected=0
const norm=v=>v.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').trim()
const buttons=titles.map((name,i)=>{
 const b=document.createElement('button');b.type='button';b.append(name,document.createElement('small'))
 b.onclick=()=>{selected=i;render()};get('.heat24').append(b);return b
})
<?php require __DIR__.'/potential24.js'; ?>
function render(){
 const cap=Math.max(0,Math.floor(+get('#low24').value)),few=Math.max(0,Math.floor(+get('#few24').value))
 const groups=titles.map(()=>[]),query=norm(get('#find24').value)
 for(const z of calculate(query)){
  const i=z.available<=cap?(z.available+z.uncertain>cap?2:((z.count||0)<=few?0:1)):((z.count||0)<=few?3:4)
  groups[i].push(z)
 }
 buttons.forEach((b,i)=>{b.lastChild.textContent=groups[i].length+' zonas';b.setAttribute('aria-pressed',String(i===selected))})
 if(query&&!groups[selected].length&&groups.some(g=>g.length)){selected=groups.findIndex(g=>g.length);return render()}
 const list=groups[selected].sort((a,b)=>b.rank-a.rank||b.direct-a.direct||b.count-a.count||a.name.localeCompare(b.name,'es'))
 get('#selection24').textContent=list.length?notes[selected]:'Sin barrios en este grupo y filtro.'
 const body=get('tbody');body.replaceChildren()
 for(const z of list){
  const tr=body.insertRow()
  for(const value of [z.name,selected===2?'Validar':selected>2?'Referencia':['Sin evidencia','Inicial','Media','Alta'][z.rank],z.type,z.available,z.uncertain,z.count,z.months.size,z.direct,z.note,z.ad])tr.insertCell().textContent=value
 }
}
for(const field of getAll('.options24 input,.options24 select'))field.oninput=render
render()
})()
</script>
<?php endif ?>
</section>
<?php require __DIR__.'/mercados_demostrado.php'; ?>
