<?php
$ppRows=json_decode(file_get_contents(dirname(__DIR__,3).'/Data/proppit-2026-12-30.json'),true,512,JSON_THROW_ON_ERROR)[$line];
?>
<details id="discard-review">
<summary>Descartes por consultor · seguimiento mensual y metas</summary>
<p>Configure los límites en 1.8.3. Seleccione el portal y el mes. La meta anual se aplica a cada mes de la operación elegida. El histórico de Comercial y la consulta actual a Reportes se presentan por separado.</p>
<div class="pr-inputs">
<label>Portal<select><option value="2">Proppit</option><option value="0">Finca Raíz</option><option value="1">Ciencuadras</option></select></label>
<label>Mes de revisión<input type="month" min="2024-01" max="<?= $nowPortal ?>" value="<?= $nowPortal ?>"></label>
<button type="button" class="btn">Consultar mes</button>
</div>
<div class="pr-inputs" style="margin-top:10px">
<label>Año de meta<input type="number" min="2024" max="2100" value="<?= max(2027,(int)$nowPortal) ?>"></label>
<label>Descarte máximo (%)<input type="number" min="0" max="100" step="0.01" disabled></label>
<button type="button" class="btn" hidden disabled>Guardar meta</button>
<small role="status"></small>
</div>
<p>Descarte = solicitudes clasificadas sin tarea ÷ recibidas. Con menos de 10 solicitudes se muestra base pequeña. Meta de documentación del motivo <span data-evidence>por consultar</span>. Exigir causa y evidencia antes de cerrar. Evite crear tareas innecesarias para mejorar la tasa.</p>
<div class="live-discard"></div>
<div class="history-discard"></div>
<details><summary>¿Cómo separar problemas del portal y de gestión?</summary>
<p><b>Portal.</b> Validar contactos inválidos en origen, duplicados con ID original y mensajes ajenos al anuncio. <b>Comercial.</b> Verificar asignación, intentos de respuesta y solicitudes de visita sin seguimiento. <b>Oferta.</b> Revisar disponibilidad, precio y condiciones. Dejar sin clasificar cuando falte evidencia.</p>
<p>El campo «Motivo» de Llamadas identifica arriendo o venta. La causa la registra Comercial desde el módulo de descartes, que está en prueba. Los descartes anteriores quedan sin causa. Los conteos por referencia orientan la revisión y no prueban una pérdida. El responsable registrado puede diferir de quien decidió el descarte.</p>
</details>
</details>
<script>
(()=>{
const box=document.getElementById('discard-review'),[portal,month,year,rate]=box.querySelectorAll('select,input'),[load,save]=box.querySelectorAll('button'),msg=box.querySelector('[role=status]'),live=box.querySelector('.live-discard'),hist=box.querySelector('.history-discard');
const line=<?= json_encode($line) ?>, rows=<?= json_encode($ppRows,JSON_HEX_TAG|JSON_THROW_ON_ERROR) ?>;
let goal=null,seq=0,run=0,loaded=false,latest=null;
const esc=x=>String(x??'—').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;');
const table=(headers,body)=>'<div class="scroll"><table><thead><tr>'+headers.map(h=>'<th>'+h+'</th>').join('')+'</tr></thead><tbody>'+body.map(row=>'<tr>'+row.map(v=>'<td>'+esc(v)+'</td>').join('')+'</tr>').join('')+'</tbody></table></div>';
const pct=(n,d)=>n&&Number.isFinite(d)?(d*100/n).toFixed(1).replace('.',',')+' %':'—';
function signal(n,d){
 if(!goal||!n||!Number.isFinite(d)||!rate.value||!rate.validity.valid)return 'Pendiente';
 if(n<10)return 'Base pequeña';
 return d*100/n<=rate.valueAsNumber?'🟢 Cumple':'🔴 Revisar';
}
function render(){
 const target=goal?' · referencia '+year.value+' ('+rate.value+' %)':'';
 if(latest){
   const row=t=>[t.name,t.calls,t.tasks,t.discard,t.validated,t.pending,pct(t.calls,t.discard),signal(t.calls,t.discard)];
   live.innerHTML='<h3>API · '+esc(month.value)+esc(target)+'</h3>'+table(['Responsable','Solicitudes','Con tarea','Descartes','Con motivo validado','Pendientes','Tasa','Control'],[row({...latest,name:'Total'}),...latest.people.map(row)])+
   (latest.causes?.length?'<h3>Motivos registrados</h3>'+table(['Motivo','Cierra la búsqueda','Validados','Pendientes'],latest.causes.map(c=>[c.code+' · '+c.name,c.closes?'Sí':'No: es un obstáculo',c.validated,c.pending])):'')+
   (!latest.people.length&&latest.calls?'<p>Desglose por conciliar con el total de Reportes.</p>':'')+'<small>El mes en curso es parcial. Las causas individuales requieren revisión en Llamadas.</small>';
 }
 hist.innerHTML='';
 if(portal.value!=='2')return;
 const m=month.value.startsWith('2026-')?Number(month.value.slice(5)):0;
 const sum=(x,a)=>x.map((n,i)=>n+a[i+1]);
 const monthly=Array.from({length:12},(_,i)=>rows.flatMap(r=>r[1]).filter(a=>a[0]===i+1).reduce(sum,[0,0,0,0]));
 const people=k=>rows.map(([name,data])=>[name,...data.filter(r=>!k||r[0]===k).reduce(sum,[0,0,0,0])]).filter(a=>a[1]).sort((a,b)=>b[2]-a[2]);
 const heads=['Responsable','Recibidas','Descartes','Tasa','Sin código','Con código sin otra tarea','Con otra tarea','Control'];
 const person=([name,n,d,missing,other])=>[name,n,d,pct(n,d),missing,d-missing-other,other,signal(n,d)];
 hist.innerHTML='<h3>Proppit · Comercial al 30/12/2026'+esc(target)+'</h3><p>La comparación con una meta posterior es orientativa. Diciembre está abierto.</p>'+
 table(['Mes','Recibidas','Con tarea','Descartes','Tasa','Control'],monthly.map(([n,d],i)=>[String(i+1).padStart(2,'0')+'/2026',n,n-d,d,pct(n,d),signal(n,d)]))+
 '<h3>Responsables de 2026</h3>'+table(heads,people(0).map(person))+
 (m?'<details><summary>Responsables de '+esc(month.value)+'</summary>'+table(heads,people(m).map(person))+'</details>':'')+
 '<small>Las tres columnas de código separan los descartes. «Con otra tarea» indica que otra solicitud de Proppit para el mismo inmueble y operación tuvo tarea en 2026. Puede corresponder a otro interesado.</small>';
}
function url(op){return '?'+new URLSearchParams({view:'markets',line,portal:portal.value,discardReview:op,year:op==='month'?month.value.slice(0,4):year.value,month:op==='month'?Number(month.value.slice(5)):0})}
async function goals(post=false){
 const id=++seq,prev=goal;
 goal=null;box.querySelector('[data-evidence]').textContent='por consultar';rate.disabled=save.disabled=true;msg.textContent='Consultando meta…';
 try{
  if(!year.value||!year.validity.valid)throw Error();
  const res=await (window.marketFetch || fetch)(url('goal'),post?{method:'POST',body:new URLSearchParams({csrf:prev.token,line,rate:rate.value,version:prev.version})}:{cache:'no-store'});
  if(!res.ok)throw Error();
  const data=await res.json();if(id!==seq)return;
  goal=data;box.querySelector('[data-evidence]').textContent=data.values.evidence+' %';rate.value=data.rate;rate.disabled=save.disabled=true;msg.textContent=data.version?'Meta guardada':'Propuesta inicial sin guardar';
 }catch{if(id!==seq)return;rate.value='';msg.textContent='Meta pendiente. Actualice antes de reintentar.'}
 render();
}
async function query(){
 const id=++run;latest=null;live.textContent='Consultando el mes…';render();
 try{
  if(!month.value||!month.validity.valid)throw Error();
  const res=await (window.marketFetch || fetch)(url('month'),{cache:'no-store'}),data=await res.json();
  if(id!==run)return;
  if(!res.ok||!Array.isArray(data.people))throw Error();
  latest=data;render();
 }catch{if(id===run)live.textContent='Mes sin información validada. Verifique el período y vuelva a consultar.'}
}
box.addEventListener('toggle',()=>{if(box.open&&!loaded){loaded=true;goals();query()}});
portal.onchange=()=>{goals();query()};month.onchange=()=>{if(month.value&&month.validity.valid){year.value=Math.max(2027,Number(month.value.slice(0,4)));goals()}query()};
year.onchange=()=>goals();rate.oninput=()=>{msg.textContent='Simulación sin guardar';render()};
save.onclick=()=>{if(rate.value&&rate.reportValidity())goals(true)};load.onclick=query;
})();
</script>
