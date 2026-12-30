;(()=>{
const root=document.getElementById('redSKC'),q=s=>root.querySelector(s),all=s=>[...root.querySelectorAll(s)]
const topic=root.dataset.topic,fmt=n=>Number.isFinite(n)?n.toLocaleString('es-CO'):'Pendiente'
const el=(p,t,s)=>{const a=document.createElement(t);if(s!=null)a.textContent=s;p.append(a);return a}
const tabs=all('[data-red-tab]'),panels=all('[data-panel]')
function openTab(i){
 tabs.forEach((b,j)=>{b.setAttribute('aria-pressed',String(i===j));panels[j].hidden=i!==j})
}
tabs.forEach((b,i)=>b.onclick=()=>openTab(i))
function table(p,title,heads,rows){
 el(p,'h4',title)
 if(!rows.length){el(p,'p','Sin desglose verificable en el corte.');return}
 const box=el(p,'div');box.className='scroll'
 const t=el(box,'table'),tr=t.createTHead().insertRow(),body=t.createTBody()
 heads.forEach(h=>el(tr,'th',h))
 for(const row of rows){const r=body.insertRow();for(const v of row)r.insertCell().textContent=typeof v==='string'?v:fmt(v)}
}
function select(p,name,values){
 const s=el(el(p,'label',name),'select')
 values.forEach(v=>s.add(new Option(v,v)))
 return s
}
const form=q('[data-segment]'),actors=all('[name=actorRed]'),fields={},places=['Parque Heredia','Manga','Castillogrande','Crespo','Bocagrande','Ternera','Los Alpes','Canapote','Villa Rosita']
const schema={
 'Finalidad':['Captar','Solicitar referidos','Reactivar búsqueda','Recuperar inmueble','Promover inversión','Fidelizar','Alianza territorial'],
 'Barrio':places,'Barrio objetivo del inmueble':[...places],'Vínculo territorial':['Propiedad','Residencia actual','Residencia anterior','Lugar de trabajo','Administración','Barrio solicitado','Anuncio consultado','Referido previo'],
 'Evidencia':['Confirmada','Declarada','Inferida','Por verificar'],
 'Tipo':['Apartamento','Casa','Apartaestudio','Local','Oficina','Bodega','Lote'],
 'Destinación':['Vivienda','Comercio'],'Estrato':['1','2','3','4','5','6','Sin clasificación'],
 'Área en m²':['Menos de 10','10 a menos de 50','50 a menos de 80','80 a menos de 120','120 a menos de 200','200 o más'],
 [topic==='Venta'?'Precio en millones COP':'Canon en millones COP']:topic==='Venta'?['Menos de 200','200 a menos de 400','400 a menos de 700','700 o más']:['Menos de 1','1 a menos de 2','2 a menos de 3','3 a menos de 4','4 o más'],
 'Interés':['Ofrecer inmueble','Buscar inmueble','Invertir','Referir','Administrar'],
 'Historial':['Ha referido','Ha contratado','Necesidad futura','Sin cierre confirmado'],
 'Último contacto':['Hasta 30 días','31 a 90 días','Más de 90 días'],
 'Canal solicitado':['WhatsApp','Correo','Llamada','SMS']
}
for(const [k,v] of Object.entries(schema))fields[k]=select(q('[data-fields]'),k,['Cualquiera',...v])
let red={},orig={},saved=[],key='skc.red.v1.'+root.dataset.scope
const capture=()=>({actors:actors.filter(c=>c.checked).map(c=>c.value),values:Object.fromEntries(Object.entries(fields).filter(([,s])=>s.selectedIndex>0).map(([k,s])=>[k,s.value]))})
const label=r=>[...r.actors.map(i=>actors[+i-1]?.parentElement.textContent.trim()),...Object.entries(r.values).map(([k,v])=>k+' · '+v)].join(' / ')||'Todos'
function preview(){
 const r=capture(),p=q('[data-preview]');p.replaceChildren()
 q('[data-selected]').textContent='Actores · '+(r.actors.length||'Todos')
 el(p,'b',topic+' · '+label(r))
 const cats=r.actors.length?r.actors:actors.map(c=>c.value),info=[]
 if(r.actors.includes('18'))info.push('Captadores externos · Falta vincular al aliado con cada ficha. No sumar afiliaciones del Club PPH ni funcionarios internos.')
 if(cats.includes('1')){
  const s=red[topic],a=r.values.Tipo?s?.tipos.find(x=>x[0].toLowerCase()===r.values.Tipo.toLowerCase())?.[1]:s?.n
  info.push('Llamadas de '+topic+(r.values.Tipo?' · '+r.values.Tipo:'')+' · '+fmt(a))
 }
 if(cats.includes('2'))info.push('Llamadas de captación, ambas líneas · '+fmt(red.Captacion?.n))
 if(cats.includes('16')||cats.includes('7')){
  const zone=r.values.Barrio
  if(zone)info.push('Afiliaciones PPH de todos los cargos en '+zone+' · '+fmt(red.club?.barrios.find(x=>x[0]===zone)?.[1]))
 }
 el(p,'p','Referencias independientes, sin aplicar el cruce completo. '+info.join(' / '))
 el(p,'strong','Personas únicas y habilitadas · Pendiente de API. Sin envíos.')
}
function save(){
 try{localStorage.setItem(key,JSON.stringify(saved))}catch{el(q('[data-saved]'),'p','No se pudo guardar en este navegador.');return}
 list()
}
function list(){
 const p=q('[data-saved]');p.replaceChildren();el(p,'h4','Segmentos guardados · '+saved.length)
 saved.forEach((r,i)=>{
 const d=el(p,'div');d.className='box';el(d,'b',(r.paused?'En pausa · ':'Borrador · ')+label(r))
 const box=el(d,'div');box.className='flow'
 const button=(t,f)=>{const b=el(box,'button',t);b.type='button';b.onclick=f}
 if(!r.paused)button('Consultar',()=>{actors.forEach(c=>c.checked=r.actors.includes(c.value));for(const [k,s] of Object.entries(fields)){s.selectedIndex=0;if(r.values[k]){if(![...s.options].some(o=>o.value===r.values[k]))s.add(new Option(r.values[k]));s.value=r.values[k]}}preview();form.scrollIntoView({block:'center'})})
 button(r.paused?'Volver a borrador':'Pausar segmento',()=>{r.paused=!r.paused;save()})
 button('Eliminar criterios',()=>{if(confirm('¿Eliminar este segmento guardado en el navegador?')){saved.splice(i,1);save()}})
 })
}
try{saved=JSON.parse(localStorage.getItem(key)||'[]').filter(r=>Array.isArray(r.actors)&&r.values&&typeof r.values==='object')}catch{}
form.oninput=preview;form.onreset=()=>queueMicrotask(preview)
form.onsubmit=e=>{e.preventDefault();const r=capture();if(label(r)==='Todos'||saved.some(x=>label(x)===label(r))){el(q('[data-preview]'),'p','Seleccione al menos un criterio o consulte el segmento ya guardado.');return}saved.push(r);save()}
const rules={
 'No desea mensajes comerciales':'Excluir de inmediato de toda promoción según su solicitud. Sin reactivación automática.',
 'Revocación de autorización':'Excluir del alcance revocado en todos los registros vinculados. Conservar la evidencia de la solicitud.',
 'Canal inválido o número equivocado':'Desactivar el destino incorrecto hasta verificar la corrección. No intentar por otra vía sin permiso.',
 'Sin respuesta':'Tras dos intentos fallidos, proponer una pausa de 90 días. No equivale a revocación. Revisar permisos antes de retomar.',
 'No interesado por ahora':'Pausar la finalidad y respetar la fecha acordada, sin programar envíos automáticos.',
 'Falta autorización o evidencia':'Excluir hasta verificar finalidad y canal. Un contrato o llamada no acredita permiso para campañas.',
 'Restricción RNE':'Excluir el canal restringido. Si no se pudo verificar, mantener la campaña suspendida.',
 'Duplicado o destino compartido':'Retener y conciliar identidad y restricciones. No fusionar solo por teléfono o correo.',
 'Fallecimiento confirmado':'Excluir a la persona de campañas y solicitar la revisión del registro.',
 'Solicitud de supresión':'Suspender publicidad y remitir al procedimiento de protección de datos. Registrar respuesta y obligaciones de conservación.',
 'Restricción especial':'Suspender hasta revisión del responsable de protección de datos.'
}
const reason=select(q('[data-policy]'),'Motivo',Object.keys(rules)),scope=select(q('[data-policy]'),'Alcance solicitado',['Persona','Canal','Finalidad','Campaña'])
function policy(){q('[data-decision]').textContent=scope.value+' · '+rules[reason.value]+' Siempre prevalece la restricción más amplia vigente. Simulación, sin efecto en Comercial.'}
reason.onchange=scope.onchange=policy;policy()
function geo(){
 const p=q('[data-geo]'),s=q('[data-find]').value.trim().toLowerCase();p.replaceChildren()
 table(p,'Club PPH · todos los cargos',['Barrio','Afiliaciones'],(red.club?.barrios||[]).filter(a=>a[0].toLowerCase().includes(s)))
}
q('[data-find]').oninput=geo
function draw(){
 const p=q('[data-totals]'),c=q('[data-check]'),o=q('[data-sources]');[p,c,o].forEach(a=>a.replaceChildren())
 for(const [k,v] of [['Llamadas · '+topic,red[topic]?.n],['Tareas creadas según Llamadas',red[topic]?.tickets],['Casos de '+topic+' por origen',orig[topic]?.total.casos],['Personas únicas autorizadas',null]]){
 const card=el(p,'div',k);card.className='box';el(card,'h3',fmt(v))}
 table(c,'Llamadas del período · empresa por motivo',['Motivo','Registros','Tareas creadas'],[topic,'Arriendo o venta','Captacion','Recaptacion'].map(t=>[t,red[t]?.n,red[t]?.tickets]))
 table(c,'Club PPH · ambas líneas',['Estado reportado','Afiliaciones'],red.club?.estados||[])
 for(const t of [topic,'Captacion'])table(o,t+(t==='Captacion'?' · ambas líneas':''),['Origen','Casos','Cierres'],orig[t]?.rows||[])
 table(o,'Llamadas de '+topic,['Medio','Llamadas'],red[topic]?.medios||[])
 geo();preview()
}
for(const a of all('[data-network-source]'))a.addEventListener('networkReport',e=>{
 const d=e.detail,club=a.dataset.networkSource==='red'
 if(club){
 red=d.items||{}
 for(const [name] of red.club?.barrios||[])if(![...fields.Barrio.options].some(o=>o.value===name))fields.Barrio.add(new Option(name))
 }else orig=d.items||{}
 const missing=(d.failed||[]).filter(t=>!['Venta','Arriendo'].includes(t)||t===topic).map(t=>t==='club'?'Club PPH':t)
 a.textContent=(club?'Llamadas y Club PPH':'Orígenes')+' · '+(d.future?'Período futuro':(d.time||'Corte pendiente')+(missing.length?' · Pendiente '+missing.join(', '):''))
 draw()
})
const profile=new URL(location.href).searchParams
if(profile.get('zone14')&&/^[1-9]\d{0,5}$/.test(profile.get('quota14'))){
 const zone=profile.get('zone14').slice(0,100),campaign=q('[data-campaign14]')
 campaign.hidden=false
 const planner=q('#area59')
 if(planner){
   planner.prepend(campaign)
   campaign.querySelector('label').hidden=true
   campaign.querySelector('button').hidden=true
   const cleanZone=z=>z.normalize('NFD').replace(/[\u0300-\u036f]/g,'').trim().toLowerCase()
   const checkZone=()=>campaign.hidden=cleanZone(planner.querySelector('select').value)!==cleanZone(zone)
   planner.querySelector('select').addEventListener('change',checkZone)
   checkZone()
 }
 const quota=Number(profile.get('quota14')),total=Number(profile.get('total14'))
 campaign.querySelector('b').textContent='Plan 1.4 · '+topic+' · '+zone+' · '+(Number.isSafeInteger(total)&&total>=quota?quota+' de '+total:quota)+' captaciones anuales por referidos · Borrador'
 const period=profile.get('recover14')
 if(/^\d{4}-(0[1-9]|1[012])$/.test(period)&&Number.isSafeInteger(total)&&total>=quota){
   campaign.querySelector('b').textContent='1.4.3 · '+period+' · '+topic+' · '+zone+' · Borrador para '+quota+' de '+total+' captaciones mensuales por cubrir'
   campaign.querySelector('p').textContent='Antes de difundir, descuente las recuperaciones ya cotizables del objetivo mensual y revise las campañas abiertas. Valide aliados, vínculo territorial y permisos en Comercial. Las fichas retiradas no son destinatarios de esta campaña.'
 }
 campaign.querySelector('button').onclick=()=>{
   const influence=campaign.querySelector('input').value.trim()||zone
   for(const field of Object.values(fields))field.selectedIndex=0
   fields.Finalidad.value='Solicitar referidos'
   if(![...fields.Barrio.options].some(o=>o.value===influence))fields.Barrio.add(new Option(influence,influence))
   fields.Barrio.value=influence
   document.querySelector('[data-rel5="4"]').click()
   preview()
 }
}
if(profile.get('zone32')&&profile.get('type32')){
 const level=profile.get('level32')||'',purpose=level.toLowerCase()==='comercial'?'Comercio':''
 for(const [k,value] of Object.entries({'Finalidad':'Captar',Barrio:profile.get('zone32'),Tipo:profile.get('type32'),Estrato:/^[1-6]$/.test(level)?level:'',Destinación:purpose,[topic==='Venta'?'Precio en millones COP':'Canon en millones COP']:profile.get('price32')})){
   if(!value)continue
   const select=fields[k],v=value.slice(0,160)
   if(![...select.options].some(o=>o.value===v))select.add(new Option(v,v))
   select.value=v
 }
}
list();draw()
})()
