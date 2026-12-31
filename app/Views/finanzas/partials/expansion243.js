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
   if(r.available<=cap&&r.n>few)groups.capture.push(r)
   else if(r.available>cap&&r.n<=few)groups.demand.push(r)
   else if(r.available<=cap&&r.n>0)groups.test.push(r)
 }
 const score={capture:r=>r.n/Math.max(1,r.available),demand:r=>r.available/Math.max(1,r.n),test:r=>r.n}
 const top=[]
 for(const k of Object.keys(score)){
   for(const r of groups[k])r.kind=k
   groups[k].sort((a,b)=>score[k](b)-score[k](a)||b.direct-a.direct||b.single-a.single||a.key.localeCompare(b.key,'es'))
   top.push(...groups[k].slice(0,k==='capture'?3:1))
 }
 for(const r of [...groups.capture,...groups.demand,...groups.test]){
   if(top.length===5)break
   if(!top.includes(r))top.push(r)
 }
 return {...groups,top,all}
}
const root243=document.getElementById('expansion243')
if(!root243?.querySelector('#result243'))return
const q243=id=>root243.querySelector('#'+id+'243')
const {month,line}=root243.dataset
const proof=q243('proof'),details=new Map(),leaders=new Map()
let confirmed=false,external='',requested=false,missing=false
const task={capture:'Captar',demand:'Promover',test:'Explorar'}
const fmt=n=>n==null?'—':n.toLocaleString('es-CO',{maximumFractionDigits:1})
const keyOf=(area,type)=>norm(String(area))+'|'+norm(String(type))
function paint(){
 const mode=root243.dataset.mode
 if(mode==='intro'||root243.hidden)return
 const cap=Math.max(0,Math.floor(+get('#low24').value)),few=Math.max(0,Math.floor(+get('#few24').value))
 const groups=segments243(zones,signals,units,month,cap,few,norm)
 const leadership=mode==='leader'
 const items=leadership?[...groups.all.values()].filter(r=>r.n||r.available).sort((a,b)=>(details.get(b.key)?.length||0)-(details.get(a.key)?.length||0)||b.n-a.n):groups[mode]
 const status={
   top:items.length+' de 5 prioridades para el próximo mes. '+groups.pending.length+' segmentos por verificar por disponibilidad incierta.',
   capture:'Revise primero retiros y renovaciones. Confirme presupuesto antes de buscar propietarios.',
   demand:'Hay oferta con pocas consultas. Revise precio y exposición antes de ampliar inventario.',
   test:'Compruebe el interés con formularios y referidos antes de invertir en pauta.',
   leader:'Compare cierres propios y fichas del líder externo observado. '+external+' El margen requiere ingresos y costos conciliados.'
 }
 q243('status').textContent=status[mode]+' Límites del 2.4.1.2 · hasta '+cap+' disponible(s) y '+few+' búsquedas.'
 const head=q243('heads'),body=q243('rows')
 head.replaceChildren();body.replaceChildren()
 const tr=head.insertRow()
 for(const title of ['Barrio · tipo','Búsquedas','Barrio declarado','Disponibles','Cierres propios',...(leadership?['Líder · fichas','COP/m² mediano','Días en vitrina']:[]),'Qué revisar']){
   const th=document.createElement('th');th.textContent=title;tr.append(th)
 }
 if(!items.length){
   const td=body.insertRow().insertCell();td.colSpan=tr.cells.length;td.textContent='Sin segmentos elegibles en este corte.'
 }
 for(const [i,r] of items.entries()){
   const deals=details.get(r.key)||[],days=deals.map(d=>d[5]).filter(Number.isFinite),rates=deals.map(d=>d[9]).filter(Number.isFinite)
   const leader=leaders.get(r.key)
   const check=leadership?(!confirmed||!deals.length?'Validar cierres':days.length<3||rates.length<3?'Muestra pequeña':'Contrastar margen y rotación'):
    task[r.kind]+' · '+(r.kind==='demand'?'Revisar visibilidad':r.direct?'Confirmar condiciones':'Validar barrio con el cliente')
   const row=body.insertRow()
   for(const cell of [(mode==='top'?(i+1)+'. ':'')+r.name+' · '+r.type,r.n,r.direct,r.available+(r.uncertain?' (+'+r.uncertain+' inciertos)':''),confirmed?(deals.length|| (missing?'—':0)):'—',
      ...(leadership?[leader||'—',fmt(median(rates)),fmt(median(days))]:[]),check])row.insertCell().textContent=cell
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
     const key=keyOf(district,type)
     if(!counts.has(key))counts.set(key,new Map())
     const group=counts.get(key)
     group.set(firm,(group.get(firm)||0)+1)
   }
   for(const [key,group] of counts)leaders.set(key,Math.max(...group.values()))
 }catch{external='Competencia pendiente de consulta.'}
 paint()
}
function refresh243(){
 if(root243.hidden)return
 if(root243.dataset.mode==='leader')loadLeader()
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
