function offset243(month,n){
 const [y,m]=month.split('-').map(Number)
 return new Date(Date.UTC(y,m-1-n,1)).toISOString().slice(0,7)
}
function segments243(zones,signals,units,month,cap,few,norm,width=1){
 const start=offset243(month,width-1)
 const names=new Map(zones.map(z=>[z.key,z.name])),all=new Map()
 function segment(zone,type){
   const name=names.get(zone)
   if(!name||!type||['','—','sin dato','por confirmar','sin confirmar'].includes(norm(type)))return
   const key=norm(name)+'|'+norm(type)
   if(!all.has(key))all.set(key,{key,name,type,n:0,direct:0,single:0,available:0,uncertain:0})
   return all.get(key)
 }
 for(const s of signals){
   if(!s.month||s.month<start||s.month>month)continue
   const seen=new Set()
   for(const zone of s.zones)for(const type of s.type){
     const r=segment(zone,type)
     if(!r||seen.has(r.key))continue
     seen.add(r.key)
     r.n+=s.n
     if(s.source==='direct')r.direct+=s.n
     if(s.single)r.single+=s.n
   }
 }
 for(const u of units){
   const r=segment(u.zone,u.type)
   if(r)r[u.available?'available':'uncertain']++
 }
 const groups={capture:[],demand:[],test:[],pending:[]}
 for(const r of all.values()){
   if(r.available<=cap&&r.available+r.uncertain>cap){groups.pending.push(r);continue}
   if(r.available>cap&&r.n>few*width)r.kind='defend'
   if(r.available<=cap&&r.n>few*width)groups.capture.push(r)
   else if(r.available>cap&&r.n<=few*width)groups.demand.push(r)
   else if(r.available<=cap&&r.n>0)groups.test.push(r)
 }
 const score={capture:r=>r.n/Math.max(1,r.available),demand:r=>r.available/Math.max(1,r.n),test:r=>r.n}

 for(const k of Object.keys(score)){
   for(const r of groups[k])r.kind=k
   groups[k].sort((a,b)=>score[k](b)-score[k](a)||b.direct-a.direct||b.single-a.single||a.key.localeCompare(b.key,'es'))
 }
 return {...groups,all}
}
function estimate243(s,sale){
 if(s?.basis==='history'){
   const revenue=+s.income,margin=revenue-s.expense
   if(!(revenue>0)||!String(s.expense??'').trim()||!(s.expense>=0)||!Number.isFinite(margin))return null
   return {revenue,margin,profit:Math.max(0,margin/revenue)}
 }
 const fields=sale?['qty','fee','cost','spend']:['qty','canon','rate','months','cost','spend']
 if(!s||!fields.every(k=>s[k]!=null&&String(s[k]).trim()!==''&&Number.isFinite(+s[k])&&+s[k]>=0)
    ||!Number.isInteger(+s.qty)||+s.qty<1||(!sale&&(+s.rate>100||+s.months>12||!Number.isInteger(+s.months))))return null
 const revenue=s.qty*(sale?+s.fee:s.canon*s.rate/100*s.months)
 const margin=revenue-s.qty*s.cost-s.spend
 return Number.isFinite(margin)?{revenue,margin,profit:revenue?Math.max(0,margin/revenue):0}:null
}
function rank243(groups,weights,details,leaders,scenarios,sale,median){
 const rows=[...groups.all.values()].filter(r=>r.n||r.available)
 const max=rows.reduce((n,r)=>Math.max(n,r.n),1)
 const days=deals=>deals.map(d=>d[5]).filter(v=>Number.isFinite(v)&&v>=0)
 const base=median(days([...details.values()].flat()))
 for(const r of rows){
   const deals=details.get(r.key)||[],times=days(deals),leader=leaders.get(r.key)
   r.days=median(times);r.sample=times.length
   r.sim=estimate243(scenarios.get(r.key),sale)
   const factors={
     demand:r.n/max,profit:r.sim?.profit,
     speed:times.length>=3?(base+1)/(base+1+r.days):null,
     gap:r.n?Math.max(0,1-r.available/r.n):0,
     leader:leader?Math.min(1,r.available/leader.peak):null
   }
   r.points=0;r.coverage=0;r.explain=[]
   for(const [k,w] of Object.entries(weights)){
     const v=factors[k]
     r.explain.push(v==null?null:w*v)
     if(v==null)continue
     r.points+=w*v;r.coverage+=w
   }
   r.blocked=!r.kind||r.sim?.margin<=0||!r.coverage
 }
 rows.sort((a,b)=>Number(a.blocked)-Number(b.blocked)||b.points-a.points||b.direct-a.direct||b.single-a.single||a.key.localeCompare(b.key,'es'))
 groups.top=rows.filter(r=>!r.blocked).slice(0,5)
 return rows
}
const root243=document.getElementById('expansion243')
if(!root243?.querySelector('#result243'))return
const q243=id=>root243.querySelector('#'+id+'243')
const {month,line}=root243.dataset
const norm=v=>v.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').trim()
function median(values){
 if(!values.length)return null
 const v=[...values].sort((a,b)=>a-b),i=Math.floor(v.length/2)
 return (v[i]+v[v.length-1-i])/2
}
let current=null,previous=null,loading=false
const details=new Map(),leaders=new Map()
let confirmed=false,external='',missing=false
const task={defend:'Defender',capture:'Captar',demand:'Promover',test:'Explorar'}
const fmt=n=>n==null?'—':n.toLocaleString('es-CO',{maximumFractionDigits:1})
const keyOf=(area,type)=>norm(String(area))+'|'+norm(String(type))
const weights=JSON.parse(root243.dataset.weights),firms=JSON.parse(root243.dataset.firms)
const scenarios=new Map(),form=q243('sim'),sale=line==='venta'
let currentKey
const cash=n=>'$ '+Math.round(n).toLocaleString('es-CO')
const inputs=()=>Object.fromEntries(new FormData(form))
function preview(){
 const x=estimate243(inputs(),sale)
 form.querySelector('output').textContent=x?'Ingreso propio '+cash(x.revenue)+' · Contribución '+cash(x.margin)+(x.margin<=0?' · Revisar costos':''):'Complete todos los campos para calcular el margen.'
 return x
}
function setBasis(){
 const history=q243('basis').value==='history'
 for(const id of ['plan','history']){
   const box=q243(id)
   box.hidden=(id==='history')!==history
   for(const el of box.querySelectorAll('input'))el.disabled=box.hidden
 }
 preview()
}
q243('basis').onchange=setBasis
function simulate(r){
 currentKey=r.key
 const initial=scenarios.get(r.key)||{qty:details.get(r.key)?.length||1,canon:median((details.get(r.key)||[]).map(d=>d[3]).filter(n=>Number.isFinite(n)&&n>0))}
 for(const el of form.querySelectorAll('input'))el.value=initial[el.name]??''
 q243('title').textContent='Evaluación · '+r.name+' · '+r.type+' · Solo en esta consulta'
 form.hidden=false;q243('basis').value=initial.basis||'plan';setBasis();form.scrollIntoView({block:'center'})
}
form.oninput=preview
form.onsubmit=e=>{
 e.preventDefault()
 if(!preview())return
 scenarios.set(currentKey,inputs());form.hidden=true;paint()
}
q243('reset').onclick=()=>{scenarios.delete(currentKey);form.hidden=true;paint()}
q243('close').onclick=()=>{form.hidden=true}
const changes243=new Map()
function delta243(r){
 if(!previous)return '—'
 const prior=previous.get(r.key)?.n??0
 return prior+' · '+(r.n>prior?'+':'')+(r.n-prior)
}
function paint(){
 const mode=root243.dataset.mode
 if(mode==='intro'||root243.hidden)return
 const cap=Math.max(0,Math.floor(document.querySelector('#low24')?.value??1)),few=Math.max(0,Math.floor(document.querySelector('#few24')?.value??3))
 const groups=segments243(current.zones,current.signals,current.units,month,cap,few,norm,3)
 const leadership=mode==='leader',ranked=leadership||mode==='top'
 const matrix=rank243(groups,weights,details,leaders,scenarios,sale,median)
 const items=leadership?matrix:groups[mode]
 const last=groups.all.get(currentKey)
 if(last&&scenarios.has(currentKey)){
   const pos=groups.top.indexOf(last)
   q243('feedback').textContent=last.name+' · '+last.type+' · Contribución simulada '+cash(last.sim.margin)+' · '+(pos>=0?'Prioridad '+(pos+1):last.sim.margin<=0?'Revisar costos antes de invertir':'Fuera de los cinco')
 }else q243('feedback').textContent=''
 q243('rank').hidden=!ranked
 if(!leadership)form.hidden=true
 const status={
   capture:'Revise primero retiros y renovaciones. Confirme presupuesto antes de buscar propietarios.',
   demand:'Hay oferta con pocas consultas. Revise precio y exposición antes de ampliar inventario.',
   test:'Compruebe el interés con formularios y referidos antes de invertir en pauta.'
 }
 q243('status').textContent=ranked?groups.top.length+' de 5 prioridades del próximo mes · '+groups.pending.length+' por verificar · '+external+
   (scenarios.size?' Escenario local aplicado.':' Sin simulaciones aplicadas.')+
   (leadership?' Simule ingresos y costos por segmento.':' Revise los supuestos en 2.4.3.5.')+' Una prioridad provisional requiere validación antes de invertir.':
   status[mode]+' Límites del 2.4.1.2 · hasta '+cap+' disponible(s) y '+few+' búsquedas al mes.'
 const head=q243('heads'),body=q243('rows')
 head.replaceChildren();body.replaceChildren();changes243.clear()
 const tr=head.insertRow()
 for(const title of ['Barrio · tipo',...(ranked?['Puntos / evaluables','Decisión']:[]),'Búsquedas 3 meses','Año anterior · variación','Barrio declarado','Disponibles','Cierres 12 meses',...(leadership?['Líder / externas','COP/m² mediano','Días en vitrina (n)','Contribución COP']:[]),...(ranked?[]:['Qué revisar'])]){
   const th=document.createElement('th');th.textContent=title;tr.append(th)
 }
 if(!items.length){
   const td=body.insertRow().insertCell();td.colSpan=tr.cells.length;td.textContent='Sin segmentos elegibles en este corte.'
 }
 for(const r of items){
   const deals=details.get(r.key)||[],leader=leaders.get(r.key),pos=groups.top.indexOf(r)
   const row=body.insertRow()
   const cell=x=>{const td=row.insertCell();td.textContent=x;return td}
   cell((ranked&&pos>=0?(pos+1)+'. ':'')+r.name+' · '+r.type)
   if(ranked){
     const points=cell(fmt(r.points)+' / '+fmt(r.coverage))
     const info=document.createElement('details'),label=document.createElement('summary')
     label.textContent='Ver cálculo';info.append(label)
     r.explain.forEach((v,i)=>info.append(['Demanda','Margen','Velocidad','Faltante','Liderazgo'][i]+' '+fmt(v),document.createElement('br')))
     points.append(info)
     const decision=cell(!r.kind?'Verificar disponibilidad':r.sim?.margin<=0?'Revisar costos':!r.coverage?'Sin evidencia':task[r.kind]+(r.coverage<99.999||!confirmed||!deals.length||missing?' · Provisional':' · Escenario'))
     if(leadership){
       const button=document.createElement('button');button.type='button';button.className='btn'
       button.textContent=r.sim?'Editar escenario':'Simular';button.onclick=()=>simulate(r)
       decision.append(document.createElement('br'),button)
     }
   }
   cell(r.n);changes243.set(r,cell(delta243(r)));cell(r.direct);cell(r.available+(r.uncertain?' (+'+r.uncertain+' inciertos)':''))
   cell(confirmed?(deals.length||(missing?'—':0)):'—')
   if(leadership){
     cell(leader?leader.names+' · '+leader.peak+' / '+leader.total:'—')
     cell(fmt(median(deals.map(d=>d[9]).filter(Number.isFinite))))
     cell(fmt(r.days)+' ('+r.sample+')');cell(r.sim?cash(r.sim.margin):'Pendiente')
   }
   if(!ranked)cell(task[r.kind]+' · '+(r.kind==='demand'?'Revisar visibilidad':r.direct?'Confirmar condiciones':'Validar barrio con el cliente'))
 }
}
function cut243(cuts,date,line){
 return cuts.filter(c=>c.date<=date&&c.rows?.some(r=>r[1]?.toLowerCase()===line))
   .sort((a,b)=>b.date.localeCompare(a.date))[0]
}
async function fetch243(part){
 const url=new URL(location.href);url.hash=''
 url.search=new URLSearchParams({view:'markets',line,year:month.slice(0,4),month:month.slice(-2),window243:part})
 const res=await fetch(url,{signal:AbortSignal.timeout(part==='prior'?125000:65000)})
 if(!res.ok)throw Error()
 return res.json()
}
async function refresh243(){
 if(root243.hidden||root243.dataset.mode==='intro')return
 if(current){paint();return}
 if(loading)return
 loading=true
 const status=q243('status')
 status.textContent='Consultando demanda, inventario, competencia y cierres…'
 const progress=document.createElement('progress')
 progress.max=3;progress.value=0;status.append(' ',progress)
 try{
   const requests=['current','deals'].map(fetch243)
   const historyRequest=fetch243('prior').catch(()=>null)
   requests.push(fetch(location.pathname+'?view=markets&competition41=1',{signal:AbortSignal.timeout(30000)}).then(res=>res.json()))
   const [now,deals,cuts]=await Promise.all(requests.map(p=>p.catch(()=>null).finally(()=>progress.value++)))
   if(!now?.date||now.date.slice(0,7)!==month)throw Error()
   if(Array.isArray(deals?.rows)){
     confirmed=true;missing=deals.pending
     for(const d of deals.rows){
       const key=keyOf(d[0],d[1])
       if(!details.has(key))details.set(key,[])
       details.get(key).push(d)
     }
   }
   const cut=cut243(Array.isArray(cuts)?cuts:[],now.date,line)
   const age=cut?Math.round((Date.parse(now.date)-Date.parse(cut.date))/86400000):0
   external=cut?'Competencia del '+cut.date+' · '+age+' días de antigüedad · muestra parcial.':'Sin corte externo válido hasta esta fecha.'
   const counts=new Map()
   for(const [firm,op,,district,type] of cut?.rows||[]){
     if(op.toLowerCase()!==line)continue
     const key=keyOf(window.districtSKC41?.(district)??district,type)
     if(!counts.has(key))counts.set(key,new Map())
     const group=counts.get(key)
     group.set(firm,(group.get(firm)||0)+1)
   }
   for(const [key,group] of counts){
     const peak=Math.max(...group.values())
     const names=[...group].filter(([,n])=>n===peak).map(([id])=>firms[id]||'Firma '+id).join(', ')
     leaders.set(key,{peak,names,total:[...group.values()].reduce((a,b)=>a+b,0)})
   }
   q243('dates').textContent='Demanda desde '+offset243(month,2)+' · Oferta al '+now.date+(now.partial?' (parcial)':'')+
    ' · Cierres desde '+offset243(month,11)+' · '+(confirmed?deals.rows.length+' propios confirmados'+(missing?' · Conciliación pendiente':''):'Sin cierres conciliados')+
    ' · Búsquedas de la línea '+now.count
   current=now
   paint()
   // La tendencia solo aporta contexto. Conservar el orden, el foco y las simulaciones.
   const comparison=document.createElement('span')
   comparison.setAttribute('role','status')
   comparison.append(' · Comparando con el año anterior… ',document.createElement('progress'))
   q243('dates').append(comparison)
   const prior=await historyRequest
   if(prior?.date){
     const baseline=segments243(prior.zones,prior.signals,[],prior.date.slice(0,7),1,3,norm,3).all
     if(baseline.size)previous=baseline
   }
   comparison.textContent=prior?.date?' frente a '+prior.count+' un año antes'+(previous?'':' · Sin desglose comparable de barrio y tipo'):' · Comparativo pendiente de respuesta'
   for(const [r,td] of changes243)td.textContent=delta243(r)
 }catch{
   current=null
   status.textContent='No se pudo conciliar el trimestre y la oferta al corte. '
   const retry=document.createElement('button')
   retry.type='button';retry.textContent='Reintentar';retry.onclick=refresh243;status.append(retry)
 }finally{loading=false}
}
window.addEventListener('market-panel',refresh243)
root243.addEventListener('change243',refresh243)
refresh243()
