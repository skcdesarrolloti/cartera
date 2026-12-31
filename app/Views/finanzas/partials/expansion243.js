function segments243(zones,signals,units,month,cap,few,norm){
 const names=new Map(zones.map(z=>[z.key,z.name])),all=new Map()
 function segment(zone,type){
   const name=names.get(zone)
   if(!name||!type||['','—','sin dato','por confirmar','sin confirmar'].includes(norm(type)))return
   const key=norm(name)+'|'+norm(type)
   if(!all.has(key))all.set(key,{key,name,type,n:0,direct:0,single:0,available:0,uncertain:0})
   return all.get(key)
 }
 for(const s of signals){
   if(s.month!==month)continue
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
   if(r.available>cap&&r.n>few)r.kind='defend'
   if(r.available<=cap&&r.n>few)groups.capture.push(r)
   else if(r.available>cap&&r.n<=few)groups.demand.push(r)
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
const proof=q243('proof'),details=new Map(),leaders=new Map()
let confirmed=false,external='',requested=false,missing=false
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
function simulate(r){
 currentKey=r.key
 const initial=scenarios.get(r.key)||{qty:1,canon:median((details.get(r.key)||[]).map(d=>d[3]).filter(n=>Number.isFinite(n)&&n>0))}
 for(const el of form.querySelectorAll('input'))el.value=initial[el.name]??''
 q243('title').textContent='Simulación anual · '+r.name+' · '+r.type+' · Solo en esta consulta'
 form.hidden=false;preview();form.scrollIntoView({block:'center'})
}
form.oninput=preview
form.onsubmit=e=>{
 e.preventDefault()
 if(!preview())return
 scenarios.set(currentKey,inputs());form.hidden=true;paint()
}
q243('reset').onclick=()=>{scenarios.delete(currentKey);form.hidden=true;paint()}
q243('close').onclick=()=>{form.hidden=true}
function paint(){
 const mode=root243.dataset.mode
 if(mode==='intro'||root243.hidden)return
 const cap=Math.max(0,Math.floor(+get('#low24').value)),few=Math.max(0,Math.floor(+get('#few24').value))
 const groups=segments243(zones,signals,units,month,cap,few,norm)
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
   status[mode]+' Límites del 2.4.1.2 · hasta '+cap+' disponible(s) y '+few+' búsquedas.'
 const head=q243('heads'),body=q243('rows')
 head.replaceChildren();body.replaceChildren()
 const tr=head.insertRow()
 for(const title of ['Barrio · tipo',...(ranked?['Puntos / evaluables','Decisión']:[]),'Búsquedas','Barrio declarado','Disponibles','Cierres propios',...(leadership?['Líder / externas','COP/m² mediano','Días en vitrina (n)','Contribución COP']:[]),...(ranked?[]:['Qué revisar'])]){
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
   cell(r.n);cell(r.direct);cell(r.available+(r.uncertain?' (+'+r.uncertain+' inciertos)':''))
   cell(confirmed?(deals.length||(missing?'—':0)):'—')
   if(leadership){
     cell(leader?leader.names+' · '+leader.peak+' / '+leader.total:'—')
     cell(fmt(median(deals.map(d=>d[9]).filter(Number.isFinite))))
     cell(fmt(r.days)+' ('+r.sample+')');cell(r.sim?cash(r.sim.margin):'Pendiente')
   }
   if(!ranked)cell(task[r.kind]+' · '+(r.kind==='demand'?'Revisar visibilidad':r.direct?'Confirmar condiciones':'Validar barrio con el cliente'))
 }
}
async function loadLeader(){
 if(requested)return
 requested=true;external='Consultando competencia…'
 try{
   const res=await fetch(location.pathname+'?view=markets&competition41=1',{signal:AbortSignal.timeout(20000)})
   if(!res.ok)throw Error()
   const cut=(await res.json()).filter(c=>c.date.slice(0,7)===month).sort((a,b)=>b.date.localeCompare(a.date))[0]
   external=cut?'Muestra parcial del '+cut.date+'.':'Sin corte de competencia del mes.'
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
 }catch{requested=false;external='Competencia pendiente. Vuelva a abrir la pestaña para reintentar.'}
 paint()
}
function refresh243(){
 if(root243.hidden)return
 if(['leader','top'].includes(root243.dataset.mode))loadLeader()
 paint()
}
proof.addEventListener('deals242',e=>{
 const detail=e.detail.item?.detail
 confirmed=!!detail?.complete
 missing=!!detail?.unconfirmed||!!detail?.reconciliation?.pendientes
 details.clear()
 let total=0
 if(confirmed)for(const d of detail.rows){
   if(+d[6]!==Number(month.slice(-2)))continue
   const key=keyOf(d[0],d[1])
   if(!details.has(key))details.set(key,[])
   details.get(key).push(d);total++
 }
 proof.textContent=confirmed?total+' cierres propios confirmados del mes en la línea · 2.4.2.'+(missing?' Conciliación pendiente. El guion indica evidencia insuficiente.':''):'Sin cierres conciliados. Verifique el 2.4.2.'
 paint()
})
window.addEventListener('market-panel',refresh243)
root243.addEventListener('change243',refresh243)
refresh243()
