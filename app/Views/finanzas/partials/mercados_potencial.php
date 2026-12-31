<?php $potential24=$profile['potential']??[]; ?>
<?php require_once __DIR__.'/inventario_muestra.php';
if(empty($manager)||!empty($personalLine))foreach($potential24['units']??[] as $i31=>$v31)unset($potential24['units'][$i31]['code']); ?>
<section id="invisible24" hidden>
<style>
:is(#invisible24,#demostrado24,#oferta-segmentos) nav,:is(#invisible24,#demostrado24,#oferta-segmentos) .options24{display:flex;flex-wrap:wrap;gap:12px;margin:14px 0}
:is(#invisible24,#demostrado24,#oferta-segmentos) .options24 input{max-width:150px;display:block}
:is(#invisible24,#demostrado24,#oferta-segmentos) .heat24{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:8px}
:is(#invisible24,#demostrado24,#oferta-segmentos) button{background:#edf4fa;color:#14395a;border:1px solid #c6dbe9;border-radius:8px;text-align:left;padding:12px}
:is(#invisible24,#demostrado24,#oferta-segmentos) button[aria-pressed=true]{outline:2px solid #12578a}
:is(#invisible24,#demostrado24,#oferta-segmentos) button small{display:block;margin-top:6px}
:is(#invisible24,#demostrado24,#oferta-segmentos) .heat24 button:nth-child(1){background:#ffebce}
:is(#invisible24,#demostrado24,#oferta-segmentos) .heat24 button:nth-child(2){background:#d8f4ef}
:is(#invisible24,#demostrado24,#oferta-segmentos) .scroll{max-height:42vh;overflow:auto}
:is(#invisible24,#demostrado24,#oferta-segmentos) th{position:sticky;top:0;background:#e9f3fa}
:is(#invisible24,#demostrado24,#oferta-segmentos) summary{cursor:pointer;color:#165680}
#invisible24 [hidden]{display:none!important}
#invisible24 [data-view24][aria-pressed=true]{background:#006d66;color:#fff;outline:none}
:is(#invisible24,#oferta-segmentos) .ask241{border-radius:50%;padding:0;text-align:center;width:23px;height:23px;color:#155483;background:white;cursor:pointer}
:is(#invisible24,#oferta-segmentos) .help241{max-width:min(430px,90vw);border:1px solid #abc8de;border-radius:10px;padding:16px;color:#173858}
:is(#invisible24,#oferta-segmentos) .help241 button{display:block;padding:5px 12px;margin-top:10px}
</style>
<nav class="market-operation" aria-label="Operación de demanda invisible">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op24=>$label24): ?>
<a class="btn <?= $line===$op24?'active':'' ?>" href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','line'=>$op24,'year'=>$year,'month'=>$m,'routes241'=>!empty($withRoutes241)?1:0])) ?>#invisible24"><?= $label24 ?></a>
<?php endforeach ?>
<strong><?= $h($range) ?> <?= $year ?></strong>
</nav>
<h2 class="market-heading-only">2.4.1 Demanda invisible</h2>
<p><b>¿Dónde podría haber interés que SKC aún no alcanza a observar?</b> Esta consulta localiza zonas para investigar. Las búsquedas y los inmuebles son registros de SKC. La demanda que queda fuera de esos registros sigue sin cuantificar.</p>
<nav aria-label="Apartados de demanda invisible">
<?php foreach(['guide'=>'2.4.1.1 Generalidades','map'=>'2.4.1.2 Presencia por barrio','coverage'=>'2.4.1.3 Cobertura y fuentes','strategy'=>'2.4.1.4 Mercados de interés estratégico'] as $v241=>$t241): ?>
<button type="button" data-view24="<?= $v241 ?>" aria-controls="<?= $v241 ?>24" aria-pressed="<?= $v241==='map'?'true':'false' ?>"><?= $h($t241) ?></button>
<?php endforeach ?></nav>
<?php require __DIR__.'/mercados_estrategicos241.php'; ?>
<div id="guide24" hidden>
<h3>¿Qué significa demanda invisible para SKC?</h3>
<p><b>Definición.</b> Son necesidades de <?= $sales?'compradores':'arrendatarios' ?> que podrían existir sin generar una consulta en nuestros canales. Una causa posible es que el cliente no encuentre anuncios de SKC que coincidan con su necesidad.</p>
<p><b>Objetivo.</b> Distinguir los barrios donde tenemos poca oferta y pocas señales de aquellos donde ya se observa interés. En el 2.3 se estudian búsquedas registradas que se perdieron. El 2.4.2 utiliza evidencia de negocios concretados.</p>
<p><b>Alcance.</b> Se comparan las búsquedas del período con el inventario disponible al corte. Esa fotografía puede diferir de lo que vio cada cliente. La duración de la consulta afecta los conteos. Compare períodos de igual extensión y use los mismos límites.</p>
<p><b>Ejemplo ilustrativo.</b> Si dos barrios tienen un <?= $sales?'inmueble en venta':'inmueble en arriendo' ?> cada uno y en uno aparecen tres búsquedas de apartamentos en meses distintos, revise si el barrio fue pedido expresamente. En el barrio sin búsquedas todavía falta evidencia para valorar el interés.</p>
<p><b>Utilidad para Mercadeo.</b> Una zona con señales repetidas permite formular una hipótesis. Antes de recomendar captaciones, contraste exposición, consultas calificadas y disponibilidad con una zona comparable. La prioridad expresa qué conviene investigar primero.</p>
<a href="?view=markets&amp;focus=demand&amp;line=<?= $line ?>&amp;year=<?= max($year,\App\Services\MarketPilot::YEAR) ?>&amp;month=<?= $m ?>&amp;trend=1#campaigns24">Ver campañas piloto en Acciones de Mercadeo →</a>
</div>
<script>
(()=>{
 const root=document.getElementById('invisible24')
 document.addEventListener('DOMContentLoaded',()=>{
  const tabs=[...root.querySelectorAll('[data-view24]')]
  function select(tab,save){
   const key=tab.dataset.view24
   for(const b of tabs){
    b.setAttribute('aria-pressed',String(b===tab))
    document.getElementById(b.getAttribute('aria-controls')).hidden=b!==tab
   }
   for(const el of root.querySelectorAll('[data-analysis241]'))el.hidden=key!=='map'
   for(const link of root.querySelectorAll('nav a, a[data-history241]')){
    const u=new URL(link.href);u.searchParams.set('tab241',key);link.href=u
   }
   if(save){const u=new URL(location.href);u.searchParams.set('tab241',key);history.replaceState(history.state,'',u)}
  }
  tabs.forEach(b=>b.onclick=()=>select(b,true))
  select(tabs.find(b=>b.dataset.view24===new URL(location.href).searchParams.get('tab241'))||tabs[1],false)
 })
})()
</script>
<?php if(!$closed||!$potential24): ?>
<?php if(!$closed): ?><p>Sin meses cerrados para esta selección. <a data-history241 class="btn" href="?<?= $h(http_build_query($refQuery+['routes241'=>!empty($canRoutes241)?1:0])) ?>#invisible24">Ver <?= $h($refLabel) ?> <?= $refYear ?><?= !empty($canRoutes241)?' con rutas y avisos actuales':'' ?></a></p>
<?php else: ?><p>Falta conciliar el directorio, el inventario al corte o las búsquedas. Usa Actualizar todo. No se estiman ceros.</p>
<?php endif ?>
<div id="map24"></div><div id="value24" hidden></div><div id="coverage24" hidden></div>
<?php else: ?>
<p><b><?= $number($potential24['linked']) ?> de <?= $number($search['count']) ?> búsquedas únicas</b> asociadas al directorio de Cartagena · <?= $number(count($potential24['zones'])) ?> zonas · Oferta al <?= $h($potential24['date']) ?>.</p>
<div id="coverage24" hidden>
<h3>¿Cuánta información se pudo asociar al directorio?</h3>
<p><?= $number($search['count']-$potential24['linked']) ?> búsquedas sin vínculo con el directorio. Quedaron fuera <?= $number($potential24['outside']) ?> referencias disponibles o inciertas sin coincidencia. <?= $potential24['partial']?'La cobertura histórica completa está pendiente de validación.':'' ?></p>
<p>Una búsqueda puede aceptar varios barrios y figura una vez en cada uno. El total de búsquedas únicas la cuenta una sola vez. Una ficha mixta participa una vez por línea. Evite sumar barrios o modalidades.</p>
<p>El barrio se toma primero de la solicitud, luego de las notas y por último del anuncio consultado. El directorio identifica zonas por nombre. El mapa oficial es una referencia geográfica independiente. Sus polígonos pueden agrupar varios nombres.</p>
<div data-report-market="mapa"></div>
</div>
<div data-analysis241>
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
</div>
<div id="map24">
<p><a href="#oferta-segmentos">3.1 Comparar los precios de la oferta con estos filtros</a> · <a href="?view=markets&amp;line=<?= $line ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?>#objetivo-oferta">3.2 Necesidades de captación</a></p>
<details><summary>? ¿Cómo se asigna la prioridad de prueba?</summary>
<p>Prioridad para probar interés en zonas de poca oferta. Alta con señales de un mismo tipo en dos o más meses y al menos una búsqueda de barrio único o un pedido explícito. Media con dos o más búsquedas. Inicial con una. Sin evidencia cuando no hay búsquedas. Si la oferta incierta puede cambiar el grupo, primero se debe confirmar. Es una hipótesis comercial, no una proyección de negocios.</p>
<p>El mes es el de la tarea más reciente. Los filtros excluyen los datos desconocidos cuando se elige una característica concreta. La ausencia de coincidencias puede deberse a fichas incompletas. El estrato proviene de la búsqueda, nota o ficha asociada, nunca del nombre del barrio.</p></details>
<div class="options24">
<label>Poca oferta · inmuebles hasta<input id="low24" type="number" min="0" value="1"></label>
<label>Pocas búsquedas · total hasta<input id="few24" type="number" min="0" value="3"></label>
</div>
<?php if(!empty($canRoutes241)): ?>
<?php if(empty($withRoutes241)): ?>
<a class="btn" href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','year'=>$year,'month'=>$m,'line'=>$line,'routes241'=>1])) ?>#invisible24">Cruzar con rutas y avisos actuales</a>
<?php elseif(empty($routes241)): ?>
<p class="warn">Falta conciliar los avisos o su modalidad. Se muestra la consulta de barrios sin filtro de rutas.</p>
<?php else: ?>
<div class="options24"><label>Barrios sin aviso registrado · <?= $h($date241) ?><select id="route241"></select></label></div>
<p id="summary241" aria-live="polite"></p>
<small>La ruta corresponde al catálogo de avisos. Se excluyen barrios sin asignación o sin coincidencia. Los avisos son de la línea completa al día de consulta. Los filtros físicos y el período se aplican a la oferta y las búsquedas.</small>
<?php endif;endif ?>
<div class="heat24" aria-label="Mapa de calor por zonas"></div>
<p id="split241"></p>
<h3 id="selection24" aria-live="polite"></h3>
<div class="scroll"><table><thead><tr><th>Barrio</th><th>Prioridad de prueba</th><th>Tipo más frecuente</th><th>Disponibles</th><th>Inciertos</th><th>Búsquedas</th><th>Meses</th><th>Pedido</th><th>Nota</th><th>Anuncio</th></tr></thead><tbody></tbody></table></div>
</div>
<div id="value24" hidden>
<h3><?= $sales?'Precio de venta':'Canon mensual' ?> por m² de la oferta disponible · COP</h3>
<p id="mix24"></p>
<details><summary>? Cómo comparar segmentos y decidir dónde crecer</summary>
<p>Compara el mismo tipo, destino, rango de área y amoblamiento. Se divide el <?= $sales?'precio de oferta':'canon de ficha' ?> entre el área en m² de cada inmueble con ambos valores positivos. La mediana es el valor central. La variación compara contra la mediana de estratos 3 y 4 del mismo tipo, destino, rango de área y amoblamiento en las zonas seleccionadas, antes del filtro de estrato. Exige tres valores por grupo. Los datos sin confirmar quedan separados.</p>
<p>La participación usa todos los disponibles del tipo, destino, rango de área y amoblamiento en las zonas seleccionadas, incluidos los de estrato desconocido. Los valores de ficha pueden haber cambiado desde el corte. <?= $sales?'El precio final de venta':'El canon efectivamente contratado por m²' ?> está pendiente de conciliación. Un precio anunciado mayor por sí solo no garantiza mejor colocación.</p></details>
<div class="scroll"><table><thead><tr><th>Tipo</th><th>Destino</th><th>Amoblamiento</th><th>Área m²</th><th>Estrato</th><th>Disponibles</th><th>Participación</th><th>Con valor/m²</th><th>Mediana/m²</th><th>Vs. 3 y 4</th><th>CV · atípicos</th></tr></thead><tbody></tbody></table></div>
</div>
<p><small>Reportes Gerenciales · Directorio de barrios, cobertura de oferta y detalle de conversión de tickets.</small></p>
<script>
(()=>{
const zones=<?= json_encode($potential24['zones'],JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const signals=<?= json_encode($potential24['signals'],JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const units=<?= json_encode($potential24['units'],JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const get=s=>document.querySelector('#invisible24 '+s)||document.querySelector('#oferta-segmentos '+s)
const titles=['Poca oferta y pocas búsquedas','Poca oferta con interés','Oferta por confirmar','Mayor oferta y pocas búsquedas','Mayor oferta con interés']
const notes=['Potencial por explorar. Sin evidencia suficiente para fijar captaciones.','Hay interés observable. Revisa cuántos pidieron la zona expresamente.','La disponibilidad incierta puede cambiar la clasificación.','Conviene distinguir falta de exposición de falta de interés.','Referencia para comparar con zonas de menor presencia.']
let selected=0
const norm=v=>v.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').trim()
const buttons=titles.map((name,i)=>{
 const b=document.createElement('button');b.type='button';b.append(name,document.createElement('small'))
 b.onclick=()=>{selected=i;render()};get('.heat24').append(b);return b
})
<?php require __DIR__.'/potential24.js'; ?>
<?php require __DIR__.'/strategy241.js'; ?>
const catalog241=<?= json_encode($routes241??[],JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const route241=get('#route241'),areas241=new Map(),routeNames=new Set()
for(const [name,r,ads] of catalog241){
 const k=norm(name)
 routeNames.add(r)
 areas241.set(k,areas241.has(k)?null:{r,ads})
}
if(route241){
 route241.add(new Option('Todas las rutas',''))
 for(const r of [...routeNames].sort((a,b)=>a.localeCompare(b,'es',{numeric:true})))route241.add(new Option(r,r))
}
function render(){
 const cap=Math.max(0,Math.floor(+get('#low24').value)),few=Math.max(0,Math.floor(+get('#few24').value))
 const groups=titles.map(()=>[]),query=norm(get('#find24').value)
 for(const z of calculate(query)){
  if(route241){
   const match=areas241.get(norm(z.name))
   if(!match||match.ads||(route241.value&&match.r!==route241.value))continue
   z.route=match.r
  }
  const i=z.available<=cap?(z.available+z.uncertain>cap?2:((z.count||0)<=few?0:1)):((z.count||0)<=few?3:4)
  groups[i].push(z)
 }
 buttons.forEach((b,i)=>{b.lastChild.textContent=groups[i].length+' zonas';b.setAttribute('aria-pressed',String(i===selected))})
 if(query&&!groups[selected].length&&groups.some(g=>g.length)){selected=groups.findIndex(g=>g.length);return render()}
 const silent=groups[0].filter(z=>!z.count).length
 get('#split241').textContent='Dentro de poca oferta y pocas búsquedas · '+silent+' zonas sin búsquedas asociadas y '+(groups[0].length-silent)+' con alguna señal. Los límites se aplican a todo el período.'
 if(route241)get('#summary241').textContent=groups.flat().length+' barrios sin aviso · '+groups[0].length+' con poca oferta y pocas búsquedas · '+groups[0].filter(z=>z.months.size>=2).length+' de estos con señales en dos o más meses.'
 const list=groups[selected].sort((a,b)=>b.rank-a.rank||b.direct-a.direct||b.count-a.count||a.name.localeCompare(b.name,'es'))
 get('#selection24').textContent=list.length?notes[selected]:'Sin barrios en este grupo y filtro.'
 const body=get('#map24 tbody');body.replaceChildren()
 for(const z of list){
  const tr=body.insertRow()
  for(const value of [z.route?z.route+' · '+z.name:z.name,selected===2?'Validar':selected>2?'Referencia':['Sin evidencia','Inicial','Media','Alta'][z.rank],z.type,z.available,z.uncertain,z.count,z.months.size,z.direct,z.note,z.ad])tr.insertCell().textContent=value
 }
}
for(const field of getAll('.options24 input,.options24 select'))field.oninput=render
const hints=[
 ['Zona del directorio de Cartagena. Una búsqueda puede aparecer en varias zonas.','Alta si un tipo conocido se repite en dos o más meses y hay un pedido directo o una búsqueda de zona única para ese tipo. Media con dos o más búsquedas restantes, inicial con una.','Tipo más consultado. Los empates se muestran juntos. Puede provenir de un anuncio.','Inmuebles únicos disponibles al corte para la línea y filtros.','Fichas de disponibilidad incierta que podrían cambiar el grupo.','Búsquedas distintas que incluyen esta zona.','Meses distintos con señal según la última tarea de cada búsqueda.','Barrio registrado directamente en la solicitud.','Ubicación inferida de las observaciones.','Ubicación de la ficha consultada. Es una señal indirecta.'],
 ['Tipo de inmueble de la oferta.','Uso registrado en la ficha.','Se separan amoblados, parciales y sin confirmar.','Rango de superficie de la ficha en metros cuadrados.','Nivel de la ficha, sin deducirlo del barrio.','Oferta disponible del segmento.','Porcentaje del estrato dentro del mismo tipo, destino, área y amoblamiento antes de filtrar el estrato.','Fichas con importe y área positivos.','Valor central de los importes anunciados por m². No equivale al valor de cierre.','Variación de la mediana frente a estratos 3 y 4 del mismo segmento. Requiere tres observaciones por grupo y datos comparables.','Pulse para ver la muestra. El coeficiente de variación mide dispersión relativa. Menor dispersión indica más homogeneidad.']
]
;['map24','value24'].forEach((id,i)=>getAll('#'+id+' th').forEach((th,j)=>{
 const b=document.createElement('button'),p=document.createElement('div'),c=document.createElement('button')
 p.id='help241-'+i+'-'+j;p.className='help241';p.popover='auto';p.textContent=hints[i][j]
 b.type=c.type='button';b.className='ask241';b.textContent='?';b.setAttribute('aria-label','Explicar '+th.textContent)
 b.popoverTargetElement=c.popoverTargetElement=p;c.popoverTargetAction='hide';c.textContent='Cerrar'
 p.append(c);(i?document.getElementById('value24'):getRoot).append(p);th.append(' ',b)
}))
render()
document.addEventListener('DOMContentLoaded',()=>{
 <?php require __DIR__.'/expansion243.js'; ?>
})
})()
</script>
<?php endif ?>
</section>
<?php require __DIR__.'/mercados_demostrado.php'; require __DIR__.'/expansion243.php'; ?>
