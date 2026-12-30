<?php
if(!isset($portalReport['rows'])){echo '<p>Consulta pendiente de verificación.</p>';return;}
$fa=$portalReport;
$tabsFa=['Generalidades','Cobertura territorial','Gestión de avisos','Efectividad por ruta','Productividad','Mapa de cobertura','Tabla dinámica'];
$faCounts=[];
if($fa['live'])foreach($fa['rows'] as $fr)if($fr['ads'])$faCounts[$fr['name']]=$fr['ads'];
?>
<div id="facades">
<style>
#facades [hidden]{display:none!important}
#facades nav,#facades .filters{display:flex;flex-wrap:wrap;gap:6px;margin:12px 0}
#facades button,#facades input,#facades select{background:#eef5fa;color:#153758;border:1px solid #c8dae8;padding:9px;border-radius:7px;font:inherit}
#facades button{cursor:pointer}
#facades button[aria-pressed=true]{background:#125789;color:white}
#facades .note{background:#f1f7fa;padding:12px;border-left:4px solid #00756c;margin:12px 0}
#facades details summary{cursor:pointer;color:#006960;font-weight:bold}
#facades .scroll{max-height:52vh;overflow:auto}
#facades th{background:#e8f3f8}
</style>
<h3>Avisos en fachada y rutas operativas · <?= $opTitle ?> · <?= $m?sprintf('%02d / ',$m):'' ?><?= $year ?></h3>
<nav aria-label="Análisis de avisos"><?php foreach($tabsFa as $i=>$titleFa): ?>
<button type="button" aria-pressed="<?= !$i?'true':'false' ?>"><?= $i+1 ?>. <?= $titleFa ?></button>
<?php endforeach ?></nav>
<div class="note">
<b>Cobertura y gestión</b> · <?= $fa['live']?'Avisos al '.$h($fa['today']).'. Los mixtos se incluyen en ambas líneas.':'Sin fotografía de avisos verificable para este período.' ?>
<?php if($fa['unknown']): ?><strong class="pending"><?= $fa['unknown'] ?> códigos sin modalidad reconocida.</strong><?php endif ?>
<br><b>Llamadas</b> · <?= $fa['calls']?'Corte manual '.($m?'del mes':'acumulado').' hasta '.$h($fa['calls']).'.':'Pendientes de histórico por período.' ?>
<b>Búsquedas y cierres</b> · <?= $fa['demand']?($m?'Mes cerrado':'Meses cerrados del 01 al '.sprintf('%02d',$fa['cut'])):'Sin base verificable para este período' ?>.
</div>
<div data-fa>
<h3>¿Qué aporta la promoción en fachada?</h3>
<p>El aviso en fachada permite que quien pasa por un inmueble contacte a SKC. El recorrido agrupa barrios para instalar y retocar avisos. Aquí Mercadeo puede detectar sectores sin presencia, revisar retrasos y contrastar el interés registrado con los cierres.</p>
<div class="cards" id="faTotals"></div>
<?php if(!empty($fa['journey'])): ?>
<?php if(!empty($fa['review']))require __DIR__.'/fachadas_revision.php'; ?>
<details><summary>De la solicitud al negocio · Qué pidieron, qué ofrecimos y cómo terminó</summary>
<p>Una búsqueda por el medio de su última tarea. Las visitas y cotizaciones suman registros de todas sus tareas. Las fichas pueden repetirse. Si hay conteos incompletos, los eventos son mínimos observados. Cada barrio ofrecido cuenta una vez por búsqueda y puede haber varias alternativas.</p>
<p>Directo corresponde al registro del cliente, nota a texto interpretado y anuncio a la ficha consultada. El precio del anuncio no reemplaza al presupuesto. El cierre puede corresponder a otro inmueble. La presencia de demanda no autoriza una instalación.</p>
<?php foreach($fa['journey'] as $dimension=>$items):
uasort($items,static fn($a,$b)=>$b['Búsquedas']<=>$a['Búsquedas']); ?>
<details><summary><?= $h($dimension) ?></summary><div class="scroll"><table><thead><tr><th><?= $h($dimension) ?></th>
<?php foreach(array_keys(reset($items)) as $column): ?><th><?= $h($column) ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach($items as $key=>$values): ?><tr><td><?= $h(['direct'=>'Directo','note'=>'Nota','ad'=>'Anuncio','missing'=>'Sin dato'][$key]??(string)$key) ?></td>
<?php foreach($values as $n): ?><td><?= (int)$n ?></td><?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div></details>
<?php endforeach ?></details>
<?php endif ?>
<details data-review-fa><summary>Instalaciones, retoques y rendimiento histórico · Empresa y líneas</summary>
<div aria-live="polite" data-url="<?= $h($base.\App\Controllers\AdvisorReviewController::PATH) ?>"></div></details>
<p><b>Cómo interpretar las cifras.</b> Una llamada puede repetirse. Una búsqueda agrupa tareas de una misma necesidad. Un cierre indica que esa búsqueda terminó con entrega o venta según el registro comercial. El contrato puede corresponder a otro inmueble.</p>
<details><summary>¿De dónde salen los datos y qué actualiza el botón general?</summary>
<p>Actualizar consulta Reportes, las fichas y los avisos disponibles. El catálogo territorial del <?= $h($fa['catalog']) ?> y el histórico manual de llamadas requieren un nuevo corte hasta disponer de la API. Las rutas actuales sirven como referencia geográfica. La ruta ejecutada en la fecha del contacto queda por validar.</p>
<p>Se excluye Aviso señuelo. Los datos sin respaldo aparecen con un guion. El cero indica que no se identificaron registros en la base disponible. Cada inmueble mixto se cuenta una vez por línea. No sumes las dos vistas.</p></details>
</div>
<div data-fa hidden>
<h3>¿Qué barrios cubre cada ruta?</h3>
<p>Catálogo del <?= $h($fa['catalog']) ?>. Incluye los barrios sin avisos. Una ausencia de avisos puede deberse a falta de inventario o de autorización.</p>
<div class="filters"><select aria-label="Ruta de cobertura"></select><input placeholder="Buscar barrio" aria-label="Buscar barrio"><select aria-label="Presencia"><option>Todos</option><option>Sin avisos</option><option>Con avisos</option></select></div>
<div class="result"></div>
</div>
<div data-fa hidden>
<h3>¿Qué avisos requieren revisión?</h3>
<p><b>Nuevos por colocar · <?= $fa['live']?array_sum(array_column($fa['rows'],'new')):'Sin corte' ?></b> · <b>Retoques vencidos · <?= $fa['live']?array_sum(array_column($fa['rows'],'late')):'Sin corte' ?></b></p>
<p><b>Solo se instala un aviso si el propietario lo solicita.</b> Verifique la solicitud registrada, el responsable y la fecha. Este saldo solo cubre los avisos registrados.</p>
<p>Primero se muestran las incidencias. La ruta del aviso puede diferir de la del barrio. La instalación y el retoque se registran en el Dashboard Comercial.</p>
<div class="filters"><select aria-label="Estado del aviso"><option value="">Todos los avisos</option><option value="sin |catálogo|verificar">Asignación por revisar</option><option value="vencid">Vencidos</option><option value="nuevo">Nuevos</option><option value="alerta|vencer">Por vencer</option></select><input placeholder="Código o barrio" aria-label="Código o barrio"></div>
<div class="result"></div>
</div>
<div data-fa hidden>
<h3>¿Dónde se concentra el interés y cuántas búsquedas terminan en negocio?</h3>
<p>Las llamadas se ubican por la ficha consultada. Las búsquedas se ubican por el perfil del cliente y el medio de su última tarea, como en 2.2.6. Si las alternativas cruzan rutas, se cuentan una vez en «Varias rutas».</p>
<div class="result"></div>
<details><summary>¿Por qué puede diferir del primer contacto del 2.2.3?</summary><p>El medio inicial y el de la última tarea pueden cambiar. La tasa divide búsquedas con cierre entre búsquedas del mismo grupo. El barrio puede ser inferido. Este resultado orienta la revisión y requiere el vínculo al aviso original para atribuirle un negocio.</p></details>
</div>
<div data-fa hidden>
<h3>¿Cuánta carga de retoque acumula cada ruta?</h3>
<p>Los vencidos se comparan con todos los códigos de la línea y ruta de catálogo, incluidos los nuevos. Este porcentaje indica carga pendiente. La puntualidad requiere el historial de cada instalación y retoque.</p>
<div class="result"></div>
<p class="pending">Productividad comercial por 100 días de exposición · Pendiente de fechas de instalación y retiro y del vínculo al primer contacto.</p>
<details><summary>¿Cómo se medirá?</summary><p>Dividir las búsquedas únicas originadas en fachada entre la suma de días activos de sus avisos en el período y multiplicar por 100. Evitar contar dos veces los días de ciclos superpuestos del mismo aviso.</p></details>
</div>
<div data-fa hidden>
<h3>¿En qué barrios hay presencia de avisos?</h3>
<?php if($faCounts): ?>
<p>El color indica participación en los avisos de la línea. El gris puede indicar ausencia de avisos o una ubicación pendiente. Consulta el listado de cobertura para distinguirlas.</p>
<div data-report-market="mapa" data-facade-map data-zones222="<?= $h(json_encode($faCounts,JSON_UNESCAPED_UNICODE)) ?>">Consultando cartografía…</div>
<?php else: ?><p>Sin avisos ubicables en el corte elegido.</p><?php endif ?>
</div>
<div data-fa hidden>
<h3>¿Cómo se distribuye cada indicador?</h3>
<div class="filters"><select aria-label="Agrupar filas"><option value="route">Ruta</option><option value="name">Barrio y alternativas</option></select><select aria-label="Filtrar ruta"></select><select aria-label="Indicador"><option value="all">Todos los indicadores</option></select><input placeholder="Barrio" aria-label="Filtrar barrio"></div>
<p>El filtro de barrio incluye alternativas y conserva cada combinación una sola vez. Los totales corresponden a la selección.</p>
<div class="result"></div>
</div>
</div>
<script>
(()=>{
 const root=document.getElementById('facades'), panels=[...root.querySelectorAll('[data-fa]')], buttons=[...root.querySelectorAll('nav button')]
 const d=<?= json_encode(array_diff_key($fa,['review'=>1,'journey'=>1]),JSON_HEX_TAG|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE) ?>, labels={ads:'Avisos',new:'Nuevos por colocar',late:'Vencidos',calls:'Llamadas',search:'Búsquedas',won:'Con cierre'}
 const norm=x=>String(x).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'')
 function el(p,t,x){const a=document.createElement(t);if(x!=null)a.textContent=x;p.append(a);return a}
 function table(i,head,body){
   const box=panels[i].querySelector('.result');box.replaceChildren()
   if(!body.length){el(box,'p','Sin coincidencias o sin información disponible para el corte.');return}
   const div=el(box,'div');div.className='scroll'
   const t=el(div,'table'),tr=t.createTHead().insertRow(),b=t.createTBody()
   head.forEach(h=>el(tr,'th',h))
   for(const row of body){const r=b.insertRow();if(row[0]==='Total')r.style.fontWeight='bold';row.forEach(x=>el(r,'td',x))}
 }
 const value=(rows,k)=>(k==='calls'?d.calls:['won','search'].includes(k)?d.demand:d.live)?rows.reduce((s,r)=>s+r[k],0):'—'
 const pct=(a,b)=>b>0?(a*100/b).toLocaleString('es-CO',{maximumFractionDigits:1})+' %':'—'
 const catalog=d.rows.filter(r=>/^R\d+$|^Sin ruta$/.test(r.route)&&!r.name.includes(' o '))
 for(const k of ['ads','new','late','calls','search','won']){
   const card=el(root.querySelector('#faTotals'),'div',labels[k]);card.className='card';el(card,'b',value(d.rows,k))
 }
 const inputs=i=>[...panels[i].querySelectorAll('select,input')]
 const [r1,q1,p1]=inputs(1),[s2,q2]=inputs(2),[group,route,metric,search]=inputs(6)
 for(const [s,rows] of [[r1,catalog],[route,d.rows]]){
   s.add(new Option('Todas las rutas',''))
   for(const k of [...new Set(rows.map(x=>x.route))].sort((a,b)=>a.localeCompare(b,'es',{numeric:true})))s.add(new Option(k,k))
 }
 for(const [k,v] of Object.entries(labels))metric.add(new Option(v,k))
 p1.disabled=!d.live
 function render(){
   const list=catalog.filter(r=>(!r1.value||r.route===r1.value)&&norm(r.name).includes(norm(q1.value))&&(!p1.selectedIndex||(p1.selectedIndex===1?!r.ads:r.ads)))
   table(1,['Ruta','Barrio','Avisos'],list.map(r=>[r.route,r.name,value([r],'ads')]))
   table(2,['Código','Barrio','Aviso','Catálogo','Modalidad','Estado o alerta','Días','Plazo'],d.records.filter(r=>new RegExp(s2.value,'i').test(r[5])&&norm(r.slice(0,2).join(' ')).includes(norm(q2.value.replace('#','')))).map(r=>r.slice(0,8)))
   for(const i of [3,4,6]){
     const dim=i===6?group.value:'route',rows=i===6?d.rows.filter(r=>(!route.value||r.route===route.value)&&norm(r.name).includes(norm(search.value))):d.rows
     const keys=i===3?['calls','search','won']:i===4?['ads','new','late']:metric.value==='all'?Object.keys(labels):[metric.value]
     const head=[dim==='route'?'Ruta':'Barrio y alternativas',...keys.map(k=>labels[k])]
     if(i!==6)head.push(i===3?'Cierre / búsquedas':'Vencidos / avisos')
     const groups=new Map()
     for(const r of rows){if(!groups.has(r[dim]))groups.set(r[dim],[]);groups.get(r[dim]).push(r)}
     const body=[...groups].sort(([a],[b])=>a.localeCompare(b,'es',{numeric:true}))
     if(rows.length)body.push(['Total',rows])
     table(i,head,body.map(([n,rs])=>{const a=[n,...keys.map(k=>value(rs,k))];if(i!==6)a.push(pct(a[3],a[i===3?2:1]));return a}))
   }
 }
 for(const i of [1,2,6])inputs(i).forEach(e=>e.oninput=render)
 render()
 function open(i){
   panels.forEach((p,j)=>{p.hidden=i!==j;buttons[j].setAttribute('aria-pressed',String(i===j))})
   for(const a of document.querySelectorAll('#mercado-canales nav:first-of-type a')){const url=new URL(a.href);url.searchParams.set('facadePanel',i);a.href=url.href}
   const url=new URL(location.href);url.searchParams.set('facadePanel',i);history.replaceState(history.state,'',url)
   const f=document.querySelector('#advisor-year');if(f){let input=f.elements.facadePanel||el(f,'input');input.type='hidden';input.name='facadePanel';input.value=i}
 }
 buttons.forEach((b,i)=>b.onclick=()=>open(i))
 const review=root.querySelector('[data-review-fa]'), result=review.querySelector('[data-url]')
 review.ontoggle=async()=>{
   if(!review.open||result.dataset.loaded)return
   result.dataset.loaded='1'
   result.textContent='Consultando avisos de la empresa…'
   try{
     const params=new URLSearchParams({view:'origins',compare331:1,field331:1,facade331:1,year:<?= (int)$year ?>,month:<?= (int)$m ?>,advisor:0})
     const response=await (window.marketFetch || fetch)(result.dataset.url+'?'+params,{cache:'no-store'})
     const panel=new DOMParser().parseFromString(await response.text(),'text/html').querySelector('[data-comparison331]')
     if(!response.ok||!panel)throw Error()
     result.replaceChildren(panel)
   }catch{delete result.dataset.loaded;result.textContent='Consulta pendiente. Cierre y abra este detalle para reintentar.'}
 }
 const start=Number(new URL(location.href).searchParams.get('facadePanel'));open(panels[start]?start:0)
})()
</script>
