// Las renovaciones se reservan solo hasta completar el objetivo del perfil.
function profile32(r){
 const d=r.dataset,goal=+d.goal,hits=+d.hits,known=d.ready!==''
 const covered=Math.min(goal,+d.ready),restore=Math.min(goal-covered,+d.renew)
 const first=+d.rank?Math.min(+d.gap,goal-covered-restore):0
 return {hits,goal,covered,restore,first,check:goal-covered-restore-first,known}
}
function aggregate32(list){
 const a={hits:0,goal:0,covered:0,restore:0,first:0,check:0}
 for(const r of list){
  const b=profile32(r)
  for(const k of Object.keys(a))a[k]+=b[k]
 }
 return a
}
function recovery323(data,a){
 const candidates=data.filter(d=>d.known&&+d.renew>0).sort((x,y)=>y.restore-x.restore||y.hits-x.hits)
 const n=candidates.reduce((s,d)=>s+Number(d.renew),0),need=candidates.filter(d=>d.restore>0)
 return {n,need,extra:candidates.filter(d=>!d.restore),reserve:n-a.restore}
}

function replacement324(items,profiles){
 const byKey=new Map(profiles.map(r=>[r.dataset.key324,r])),groups=new Map()
 let returned=0
 for(const x of items){
  if(x[6]){returned++;continue}
  if(!groups.has(x[5]))groups.set(x[5],{x,n:0})
  groups.get(x[5]).n++
 }
 const rows=[...groups.values()].map(({x,n})=>{
  const r=byKey.get(x[5]),v=r&&profile32(r)
  const matched=v?.known?Math.min(n,v.first):0
  const state=!v?'Sin perfil estimable':!v.known?'Falta corte':matched?'Incluido en captación':v.restore?'Revisar renovación':v.check?'Validar perfil':'Objetivo cubierto'
  return {x,n,v,matched,state}
 }).sort((a,b)=>b.matched-a.matched||b.n-a.n||a.x[0].localeCompare(b.x[0],'es'))
 return {returned,rows,matched:rows.reduce((s,r)=>s+r.matched,0),total:aggregate32(profiles).first}
}
function median324(list){
 const values=list.filter(Number.isFinite).sort((a,b)=>a-b),n=values.length
 return n?(values[Math.floor(n/2)]+values[Math.floor((n-1)/2)])/2:null
}
function market325(type,level,use=''){
 const business=/^(local|bodega|oficina|consultorio|edificio comercial|hotel)$/i.test(type)
 const home=/^(apartamento|apartaestudio|casa|casa lote)$/i.test(type)
 if(/^comerc/i.test(use)||(!use&&(business||level==='Comercial')))return 'Comercio'
 if((/^vivienda|^residencial/i.test(use)||(!use&&home))&&['5','6'].includes(String(level)))return 'Vivienda E'+level
 return 'Otros'
}
function explore324(items,profiles,sale){
 const known=new Set(profiles.map(r=>r.dataset.key324))
 const pool=items.map(x=>{
  const [zone,type,,level,,key,returned,code,,days,area,price,use,furnished]=x
  const rate=area>0&&price>0&&type!=='Lote'?price/area:null
  const group=market325(type,level,use)
  return {zone,type,level,group,code,area,rate,days:Number.isFinite(days)?days:null,furnished,returned,key,use}
 })
 return pool.filter(e=>!e.returned&&!known.has(e.key)).map(e=>{
  const peers=pool.filter(p=>p!==e&&p.group===e.group&&p.type===e.type&&p.area>=e.area*.8&&p.area<=e.area*1.2&&p.rate>0&&p.days>0&&(e.group==='Comercio'||p.furnished===e.furnished))
  const base=median324(peers.map(p=>p.rate)),time=median324(peers.map(p=>p.days))
  let decision='Sin prioridad'
  if(!(e.rate>0&&e.days>0))decision='Completar datos'
  else if(e.group==='Otros')decision='Revisar demanda'
  else if(peers.length<3)decision='Poca muestra'
  else if(e.rate>base*2||e.rate<base/2)decision='Revisar precio y área'
  else if(e.rate>=base&&e.days<=Math.min(time,sale?180:90))decision=e.group!=='Comercio'&&e.furnished==='Sin confirmar'?'Confirmar amoblamiento':'Evaluar piloto'
  return {...e,decision,n:peers.length,base,time}
 }).sort((a,b)=>Number(b.decision==='Evaluar piloto')-Number(a.decision==='Evaluar piloto')||(a.days??Infinity)-(b.days??Infinity))
}
function enrich32(list,items){
 const index=new Map()
 for(const x of items)if(!x[6]){
  if(!index.has(x[5]))index.set(x[5],[])
  index.get(x[5]).push(x)
 }
 return list.map(r=>{
  const d=r.dataset,profile=profile32(r),out=index.get(d.key324)||[],replace=Math.min(profile.first,out.length)
  return {...d,...profile,replace,expand:profile.first-replace,exits:out.length,group:market325(d.type,d.stratum),
   origin:replace&&replace<profile.first?'Reposición y ampliación':replace?'Reposición':profile.first?'Ampliación':profile.restore?'Recuperación':profile.check?'Validación':'Cubierto',
   time:median324(out.map(x=>x[9])),area:median324(out.map(x=>x[10])),rate:median324(out.map(x=>x[10]>0&&x[11]>0&&x[1]!=='Lote'?x[11]/x[10]:null))}
 })
}
const q32=id=>box.querySelector('#'+id)
const url32=new URL(location.href)
let page32=/^[1-8]$/.test(url32.searchParams.get('tab32'))?url32.searchParams.get('tab32'):'1',selected32=[]
const axes32={group:'Mercado',origin:'Origen del cupo',model:'Base del cálculo',zone:'Barrio',type:'Tipo',stratum:'Estrato o uso',price:'Rango de precio'}
const measures32={first:'Captar primero',replace:'Reposición incluida',expand:'Ampliación',exits:'Salidas compatibles sin retorno',hits:'Consultas',goal:'Oferta objetivo',covered:'Cubiertos hoy',restore:'Por recuperar',check:'Por validar'}
function table32(target,heads,values){
 const div=document.createElement('div'),table=document.createElement('table')
 div.className='projection-scroll pivot32';table.className='plan-table'
 const head=table.createTHead().insertRow(),body=table.createTBody()
 for(const h of heads){const th=document.createElement('th');th.textContent=h;head.append(th)}
 for(const line of values){
  const tr=body.insertRow()
  for(const v of line)tr.insertCell().textContent=v
 }
 div.append(table);target.append(div)
}
const fmt324=n=>Number.isFinite(n)?Math.round(n).toLocaleString('es-CO'):'—'
function draw324(target,items,profiles,sale){
 const all=explore324(items,profiles,sale),filter=q32('segment324').value
 const list=all.filter(e=>!filter||e.group===filter),pilot=list.filter(e=>e.decision==='Evaluar piloto')
 const summary=[...new Set(list.map(e=>e.group))].map(g=>{
   const a=list.filter(e=>e.group===g)
   return [g,a.length,a.filter(e=>e.rate>0).length,fmt324(median324(a.map(e=>e.rate))),a.filter(e=>e.days!==null).length,fmt324(median324(a.map(e=>e.days))),a.filter(e=>e.decision==='Evaluar piloto').length]
 })
 target.textContent=profiles.length?list.length+' de '+all.length+' salidas sin perfil estimable · '+pilot.length+' candidatas para validar. Sin cupos adicionales automáticos.':'Sin balance para clasificar las salidas.'
 if(!profiles.length||!list.length)return
 table32(target,['Segmento','Salidas','Con valor/m²',sale?'Mediana COP/m²':'Mediana COP/m²/mes','Con plazo','Mediana días','Evaluar piloto'],summary)
 const visible=q32('pilot324').checked?pilot:list
 if(!visible.length){target.append('No hay fichas que superen los criterios de piloto.');return}
 table32(target,['Código','Barrio','Tipo','Estrato o uso','Revisión','COP/m²','Días','Área m²','Amoblamiento','Comparables','Mediana COP/m²','Mediana días'],visible.map(e=>[e.code,e.zone,e.type,e.level,e.decision,fmt324(e.rate),fmt324(e.days),fmt324(e.area),e.furnished,e.n,fmt324(e.base),fmt324(e.time)]))
}
function exitTable32(){
 const target=q32('exits32'),key=q32('exit-axis32').value,items=exits32[op.value]||[]
 const profiles=rows.filter(r=>r.dataset.op===op.value&&r.dataset.goal!=='')
 const result=replacement324(items,profiles)
 const sale=op.value==='venta'
 q32('line324').textContent=sale?'Ventas':'Arriendos'
 for(const id of ['summary','match','detail','unmatched']){
  const b=q32(id+'324')
  b.setAttribute('aria-pressed',String(view324===id))
  b.onclick=()=>{view324=id;display32()}
 }
 q32('axis324').hidden=view324!=='summary'
 q32('research324').hidden=view324!=='unmatched'
 q32('find324').hidden=view324!=='detail'
 q32('status324').textContent=!items.length?'Sin salidas verificables en este período.':items.length+' salidas · '+result.returned+' nuevamente disponibles · '+(items.length-result.returned)+' sin retorno confirmado. '+(profiles.length&&profiles.every(r=>profile32(r).known)?'Reposiciones incluidas en captación prioritaria · '+result.matched+' de '+result.total+'. No se agregan al total.':'Cruce con oferta y demanda pendiente.')
 target.replaceChildren()
 if(!items.length)return
 if(view324==='unmatched')return draw324(target,items,profiles,sale)
 if(view324==='summary'){
  const totals=new Map()
  for(const item of items)totals.set(item[key],(totals.get(item[key])||0)+1)
  const pairs=[...totals].sort(([x,a],[y,b])=>key==='2'?x.localeCompare(y):b-a)
  table32(target,[q32('exit-axis32').selectedOptions[0].text,'Salidas','Participación'],pairs.map(([x,n])=>[x,n,(n*100/items.length).toLocaleString('es-CO',{maximumFractionDigits:1})+' %']))
  return
 }
 const columns=['Barrio','Tipo','Estrato o uso',sale?'Precio COP':'Canon mensual COP']
 if(view324==='match'){
  target.textContent='Perfiles sin retorno confirmado. Los cupos de cada perfil ya pertenecen al balance. El guion indica que falta base para estimar.'
  table32(target,[...columns,'Salidas','Objetivo','Cubiertos','Recuperables','Por validar','Reponer dentro del plan','Decisión'],result.rows.map(({x,n,v,matched,state})=>[x[0],x[1],x[3],x[4],n,v?.goal??'—',v?.known?v.covered:'—',v?.known?v.restore:'—',v?.known?v.check:'—',v?.known?matched:'—',state]))
  return
 }
 const query=q32('filter324').value.trim().toLowerCase()
 const selected=items.filter(x=>[x[0],x[1],x[7]].some(s=>s.toLowerCase().includes(query))).sort((a,b)=>b[8].localeCompare(a[8]))
 target.textContent=selected.length+' fichas. Los días corresponden al último intervalo. El guion indica un dato sin confirmar o con acceso restringido.'
 table32(target,['Código','Salida',...columns,'Días','Estado al corte'],selected.map(x=>[x[7],x[8],x[0],x[1],x[3],x[4],x[9],x[6]?'Disponible de nuevo':'Sin retorno confirmado']))
}
let focus325='Todos'
function brief326(r){
 const d=enrich32([r],exits32[op.value]||[])[0],target=q32('brief326')
 target.hidden=false;target.replaceChildren()
 const add=(tag,s)=>{const el=document.createElement(tag);el.textContent=s;target.append(el)}
 add('strong',[d.zone,d.type,d.stratum,d.price].join(' · '))
 add('p','Captar '+d.first+' · Reposición '+d.replace+' · Ampliación '+d.expand+'. Objetivo '+d.goal+' · Cubiertos '+d.covered+' · Recuperables '+d.restore+' · Por validar '+d.check+'.')
 add('p',d.hits+(op.value==='venta'?' tareas':' búsquedas')+' en '+d.ads+' anuncios. Base del cálculo · '+d.model+'.')
 add('p',d.exits?d.exits+' salidas compatibles sin retorno. Medianas de ficha · '+fmt324(d.area)+' m² · '+fmt324(d.rate)+' COP/m² · '+fmt324(d.time)+' días. El guion indica dato pendiente.':'Sin salidas compatibles para orientar área y rotación.')
 add('p',(d.group==='Comercio'?'Confirmar uso permitido, área útil, frente y acceso.':'Confirmar área, habitaciones, amoblamiento y parqueadero.')+(op.value==='venta'?' Validar forma de pago y presupuesto.':' Validar canon, administración y fecha de ocupación.'))
 const relation=document.getElementById('relationships-link'),dialog=document.getElementById('competition-scope')
 if(relation&&dialog){
   const u=new URL(relation.href)
   for(const [k,v] of Object.entries({rel:4,line:op.value,zone32:d.zone,type32:d.type,level32:d.stratum,price32:d.price}))u.searchParams.set(k,v)
   const lookup=document.createElement('button');lookup.type='button';lookup.textContent='4. Competencia · revisar muestra'
   lookup.onclick=()=>{
     const note=dialog.querySelector('[data-need4]')
     const key=v=>String(v).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/\s/g,'')
     let count=0
     for(const row of dialog.querySelectorAll('#legacy41 tbody tr')){
       const x=row.dataset
       row.hidden=!(x.op4===op.value&&key(x.zone4)===key(d.zone)&&key(x.type4)===key(d.type)
         &&(!d.min4||+x.price4>=+d.min4)&&(!d.max4||+x.price4<+d.max4)
         &&(!x.level4||!/^([1-6])$/.test(d.stratum)||x.level4===d.stratum))
       if(!row.hidden)count++
     }
     note.hidden=false
     note.textContent=[op.value,d.zone,d.type,d.stratum,d.price].join(' · ')+'. '+
       (count?'Referencias parciales en la muestra: '+count+'. Validar estrato o uso, área, presupuesto, administración, disponibilidad y exclusividad. No descuentan cupos del 3.2.':'Sin coincidencias en la muestra limitada. El barrio puede tener oferta. Consulte el corte mensual desde 4. Competencia.')
     dialog.querySelector('#panel41').hidden=true
     dialog.querySelector('#legacy41').hidden=false
     dialog.dataset.from32='1'
     location.hash='competition-scope'
   }
   const link=document.createElement('a');link.href=u;link.className='btn';link.textContent='5.1.4 Preparar segmento'
   target.append(lookup,' ',link,' ')
 }
 const close=document.createElement('button');close.type='button';close.textContent='Cerrar detalle';close.onclick=()=>target.hidden=true;target.append(close)
 target.scrollIntoView({block:'center'})
}
function growth325(data){
 const nav=q32('groups325'),target=q32('growth32')
 nav.replaceChildren()
 for(const k of ['Todos','Comercio','Vivienda E5','Vivienda E6']){
  const b=document.createElement('button');b.type='button';b.textContent=k;b.setAttribute('aria-pressed',String(k===focus325))
  b.onclick=()=>{focus325=k;growth325(data)};nav.append(b)
 }
 const list=data.filter(d=>d.group!=='Otros'&&(focus325==='Todos'||d.group===focus325)).sort((a,b)=>b.first-a.first||b.hits-a.hits)
 const sum=k=>list.reduce((s,d)=>s+d[k],0)
 target.textContent=list.length?list.length+' perfiles · '+sum('first')+' cupos prioritarios incluidos en el plan · '+sum('restore')+' recuperables · '+sum('check')+' por validar. Las medianas de precio y días proceden de salidas del mismo perfil sin retorno confirmado.':'Sin perfiles estratégicos estimables en la selección.'
 if(list.length)table32(target,['Barrio','Tipo','Estrato o uso','Precio COP','Captar','Decisión','Por validar','Recuperar','Cubiertos','Objetivo',op.value==='venta'?'Tareas':'Búsquedas','Salidas','Mediana COP/m²','Mediana días'],list.map(d=>[d.zone,d.type,d.stratum,d.price,d.first,d.origin,d.check,d.restore,d.covered,d.goal,d.hits,d.exits,fmt324(d.rate),fmt324(d.time)]))
 q32('pilot325').onclick=()=>{page32='4';view324='unmatched';q32('segment324').value=focus325==='Todos'?'':focus325;q32('pilot324').checked=true;display32()}
}
function pivot32(){
 const target=q32('pivot32'),x=q32('row32').value,y=q32('col32').value,k=q32('metric32').value
 target.replaceChildren()
 q32('count328').textContent=''
 if(x===y){target.textContent='Elija dos dimensiones diferentes.';return}
 if(!selected32.length){target.textContent='Sin perfiles estimables para esta selección.';return}
 const groups=new Map(),cols=new Map()
 const enriched=enrich32(selected32,exits32[op.value]||[])
 const total=enriched.reduce((s,d)=>s+d[k],0)
 q32('count328').textContent=enriched.length+' perfiles · '+measures32[k]+' · '+total+(k==='hits'&&op.value==='venta'?' tareas':'')
 for(const r of enriched){
  const a=r[x],b=r[y],n=r[k]
  if(!groups.has(a))groups.set(a,new Map())
  const group=groups.get(a)
  group.set(b,(group.get(b)||0)+n);cols.set(b,(cols.get(b)||0)+n)
 }
 const order=(a,b)=>a.localeCompare(b,'es',{numeric:true}),names=[...cols.keys()].sort(order)
 const values=[...groups.keys()].sort(order).map(a=>{
  const group=groups.get(a)
  return [a,...names.map(b=>group.get(b)??'—'),[...group.values()].reduce((s,n)=>s+n,0)]
 })
 values.push(['Total',...names.map(b=>cols.get(b)),total])
 table32(target,[axes32[x]+' / '+axes32[y],...names,'Total'],values)
}
const savedView32=url32.searchParams.get('sub32')
let view324=['match','detail','unmatched'].includes(savedView32)?savedView32:'summary'
let view323=['pending','extra'].includes(savedView32)?savedView32:'need'
let balanceView32=['requests','history','method'].includes(savedView32)?savedView32:'balance'
let netView32=savedView32==='weekly'?'weekly':'net'
function current32(){return page32==='4'?view324:page32==='3'?view323:page32==='2'?balanceView32:page32==='7'?netView32:''}
function route32(){
 const hash=location.hash
 if(hash==='#invisible'){page32='7';netView32='weekly'}
 if(hash==='#estrategia'||hash==='#historico-demanda'){
  page32='2';balanceView32=hash==='#estrategia'?'requests':'history'
 }
 if(['#invisible','#estrategia','#historico-demanda'].includes(hash)){
  history.replaceState(history.state,'',location.pathname+location.search+'#objetivo-oferta')
 }
 render()
}
window.addEventListener('hashchange',()=>{
 if(['#invisible','#estrategia','#historico-demanda'].includes(location.hash))route32()
})
const history322=q32('history322')
if(history322)history322.ontoggle=async()=>{
 if(!history322.open||history322.dataset.loaded)return
 const target=history322.querySelector('div')
 history322.dataset.loaded='1'
 const url=new URL(location.pathname,location.origin)
 url.searchParams.set('view','markets')
 url.searchParams.set('line','venta')
 url.searchParams.set('historico322','1')
 for(const [key,value] of new URLSearchParams(location.search))if(key.startsWith('projection['))url.searchParams.set(key,value)
 try{
  const res=await fetch(url,{cache:'no-store'})
  const html=await res.text()
  if(!res.ok||!html.trim().startsWith('<h3>Ventas · Histórico'))throw Error()
  target.innerHTML=html
  const {count,rule,before}=history322.dataset
  const years=[...target.querySelectorAll('tr[data-empty]')]
  if(+count&&years.length&&years.every(r=>r.dataset.empty==='1')){
   for(const row of years){
    row.cells[5].textContent=rule
    row.cells[6].textContent='0 / 0 / '+count
   }
   const note=target.querySelector('table').parentElement.nextElementSibling
   note.textContent='Objetivo inicial '+before+' · Solo SKC 2026 '+rule+' · Histórico ampliado '+rule+' cupos. Los '+count+' perfiles dependen de la regla provisional. Sin cierres propios confirmados, ampliar el histórico no aporta una tasa de conversión.'
   note.className='warn'
  }
 }catch{delete history322.dataset.loaded;target.textContent='No fue posible consultar el histórico. Cierre y abra este apartado para reintentar.'}
}
function explainBalance32(list){
 const status=q32('status32'),v=aggregate32(list)
 q32('count32').firstChild.textContent=op.value==='venta'?'Tareas':'Búsquedas'
 const cases=list.map(r=>JSON.parse(r.dataset.trials||'{}'))
 for(const row of box.querySelectorAll('#trials32 tr')){
  const key=row.dataset.trial
  const results=key==='base'?list.map(r=>[+r.dataset.goal,r.dataset.model==='Segmento']):cases.map(c=>c[key]).filter(Boolean)
  const total=results.reduce((n,x)=>n+x[0],0),delta=total-v.goal
  const cells=[results.length,results.filter(x=>x[1]).length,total,delta>0?'+'+delta:delta]
  cells.forEach((x,i)=>row.cells[i+2].textContent=list.length?String(x):'—')
 }
 if(!list.length){status.textContent='';q32('models32').textContent='Sin perfiles estimables para esta selección.';return}
 const pct=v.goal?(100*v.covered/v.goal).toLocaleString('es-CO',{maximumFractionDigits:1})+' %':'—'
 const known=list.every(r=>profile32(r).known)
 const counts=new Map()
 for(const r of list){
  const n=profile32(r).check,d=r.dataset
  if(!n)continue
  const pending=+d.gap + +d.verify - profile32(r).first
  if(pending)counts.set(d.reason,(counts.get(d.reason)||0)+pending)
  if(n>pending)counts.set('Verificar habilitación comercial',(counts.get('Verificar habilitación comercial')||0)+n-pending)
 }
 status.textContent=list.length+' perfiles · '+(known?v.covered+' de '+v.goal+' cupos cubiertos hoy ('+pct+').':'Cobertura pendiente de conciliar.')+' '+(v.check?'Por validar · '+[...counts].map(([k,n])=>k+' ('+n+')').join(' · ')+'.':'Sin cupos por validar.')
 const model=q32('models32');model.textContent=''
 const sources=new Map()
 for(const r of list)sources.set(r.dataset.model,(sources.get(r.dataset.model)||0)+1)
 const own=sources.get('Segmento')||0,temporary=sources.get('Regla provisional')||0
 model.textContent=list.length+' perfiles · Verde '+own+' · Amarillo '+(list.length-own-temporary)+' · Rojo '+temporary+'.'
}
for(const b of box.querySelectorAll('[data-view32]'))b.onclick=()=>{
 if(page32==='2')balanceView32=b.dataset.view32
 else netView32=b.dataset.view32
 display32()
}
function display32(){
 q32('brief326').hidden=true
 const opName=op.value==='venta'?'Ventas':'Arriendos'
 box.querySelector('#forecast-line').textContent='· '+opName
 for(const b of box.querySelectorAll('[data-line32]'))b.setAttribute('aria-pressed',String(b.dataset.line32===op.value))
 for(const b of box.querySelectorAll('[data-tab32]'))b.setAttribute('aria-pressed',String(b.dataset.tab32===page32))
 for(const el of box.querySelectorAll('[data-page32]'))el.hidden=el.dataset.page32!==page32
 const sub=current32()
 for(const el of box.querySelectorAll('[data-sub32]'))el.hidden=el.dataset.sub32!==sub
 for(const b of box.querySelectorAll('[data-view32]'))b.setAttribute('aria-pressed',String(b.dataset.view32===sub))
 for(const el of box.querySelectorAll('[data-weekly]'))el.hidden=el.dataset.weekly!==op.value
 if(location.hash==='#objetivo-oferta'){
  const u=new URL(location.href)
  u.searchParams.set('line',op.value);u.searchParams.set('tab32',page32);u.searchParams.set('operation',op.value)
  if(sub)u.searchParams.set('sub32',sub);else u.searchParams.delete('sub32')
  history.replaceState(history.state,'',u)
 }
 if(page32==='4')exitTable32()
 if(!q32('segment-filters'))return
 q32('segment-filters').hidden=['1','4'].includes(page32)||['requests','history','weekly'].includes(sub)
 const a=aggregate32(selected32),data=selected32.map(r=>({...r.dataset,...profile32(r)}))
 const noData='Sin perfiles estimables para esta selección.'
 const warning=data.some(d=>!d.known)?' Falta el corte de disponibilidad. Los cupos sin confirmar quedan por validar.':''
 if(page32==='3'){
  const target=q32('recover32'),{n,need,extra,reserve}=recovery323(data,a)
  q32('line323').textContent=opName
  q32('tip323').hidden=true
  q32('status323').textContent=!data.length?noData:warning?warning:'Fichas vencidas compatibles · '+n+' | Cupos recuperables · '+a.restore+' | Alternativas · '+reserve+'. Cobertura actual de '+a.covered+' sobre '+a.goal+(a.restore?'. Si Comercial confirma la recuperación, subiría a '+(a.covered+a.restore)+' de '+a.goal+'.':'. Las renovaciones no aumentan la cobertura de estos perfiles.')
  const showExtra323=view323==='extra',list=showExtra323?extra:need
  for(const [id,view,label,count] of [['need323','need','Con faltante',need.length],['extra323','extra','Perfiles ya cubiertos',extra.length],['pendingTab323','pending','Validaciones pendientes',data.length?a.check:'—']]){
   const b=q32(id)
   b.setAttribute('aria-pressed',String(view323===view))
   b.textContent=label+' ('+count+')'
   b.onclick=()=>{view323=view;display32()}
  }
  q32('pending323').hidden=view323!=='pending'
  target.hidden=view323==='pending'
  if(target.hidden)return
  target.textContent=!data.length||warning?'':!list.length?'Sin coincidencias en este grupo.':showExtra323?'Estas fichas sirven de respaldo si sale una opción cotizable.':'Revise primero los perfiles con más cupos recuperables. En empate se prioriza el mayor interés histórico.'
  if(list.length){
   const labels=['Barrio','Tipo','Estrato o uso',op.value==='venta'?'Precio COP':'Canon mensual COP',op.value==='venta'?'Tareas':'Búsquedas','Objetivo','Cubiertos','Vencidas','Por recuperar','Códigos']
   const tips=['Barrio del inmueble asociado a la consulta. Confirme la ubicación solicitada.','Clase de inmueble del perfil.','Estrato individual o clasificación de uso de la ficha.','Rango en pesos. El límite superior corresponde al siguiente rango.',op.value==='venta'?'Tareas asociadas a anuncios. Una misma persona puede generar varias.':'Búsquedas asignadas al primer anuncio identificable.','Opciones simultáneas estimadas en 3.2.2.','Cotizables hasta el objetivo de este perfil.','Fichas compatibles bloqueadas por actualización vencida.','Máximo de cupos que se cubrirían si se habilitan suficientes fichas compatibles.','Fichas candidatas, incluidas alternativas. El guion indica código pendiente o acceso restringido.']
   table32(target,labels,list.map(d=>[d.zone,d.type,d.stratum,d.price,d.hits,d.goal,d.covered,d.renew,d.restore,d.codes||'—']))
   target.querySelectorAll('th').forEach((th,i)=>{
    const b=document.createElement('button')
    b.type='button';b.textContent='?';b.className='metric-help';b.setAttribute('aria-label','Ayuda de '+labels[i]);b.setAttribute('aria-controls','tip323');b.setAttribute('aria-expanded','false')
    b.onclick=()=>{
     const open=b.getAttribute('aria-expanded')==='false'
     target.querySelectorAll('button').forEach(btn=>btn.setAttribute('aria-expanded',String(btn===b&&open)))
     q32('tip323').hidden=!open;q32('tip323').textContent=labels[i]+' · '+tips[i]
    }
    th.append(' ',b)
   })
  }
 }
 if(page32==='5')growth325(enrich32(selected32,exits32[op.value]||[]))
 if(sub==='net'){
  const target=q32('net32')
  target.textContent=data.length?'Captar primero · '+a.first+' = '+a.goal+' (objetivo) − '+a.covered+' (cobertura actual) − '+a.restore+' (posible recuperación) − '+a.check+' (por validar).'+warning:noData
  if(data.length){
   const included=replacement324(exits32[op.value]||[],selected32).matched
   target.append(' De los '+a.first+' cupos, '+included+' corresponden a reposición y '+(a.first-included)+' a ampliación según las salidas observadas.')
   const byZone=new Map()
   for(const r of selected32){
    const key=r.dataset.zone
    if(!byZone.has(key))byZone.set(key,[])
    byZone.get(key).push(r)
   }
   table32(target,['Barrio','Objetivo','Cubiertos hoy','Por recuperar','Por validar','Captar primero','De ellos · reponer','De ellos · ampliar'],[...byZone].map(([z,rows])=>{
    const v=aggregate32(rows),n=replacement324(exits32[op.value]||[],rows).matched;return [z,v.goal,v.covered,v.restore,v.check,v.first,n,v.first-n]
   }).sort((a,b)=>b[5]-a[5]||b[4]-a[4]))
  }
 }
 if(page32==='8')pivot32()
}
for(const b of box.querySelectorAll('[data-line32]'))b.onclick=()=>{
 if(op.value!==b.dataset.line32){q32('filter324').value='';op.value=b.dataset.line32;render()}
}
for(const b of box.querySelectorAll('[data-tab32]'))b.onclick=()=>{page32=b.dataset.tab32;display32()}
q32('exit-axis32').onchange=exitTable32
q32('filter324').oninput=exitTable32
q32('segment324').onchange=q32('pilot324').onchange=exitTable32
if(q32('pivot32')){
 for(const id of ['row32','col32','metric32']){
  const s=q32(id)
  for(const [k,label] of Object.entries(id==='metric32'?measures32:axes32))s.add(new Option(label,k))
  s.onchange=pivot32
 }
 const row=q32('row32'),col=q32('col32'),metric=q32('metric32')
 row.value='zone';col.value='type'
 q32('swap328').onclick=()=>{const a=row.value;row.value=col.value;col.value=a;pivot32()}
 q32('reset328').onclick=()=>{row.value='zone';col.value='type';metric.value='first';render()}
}
