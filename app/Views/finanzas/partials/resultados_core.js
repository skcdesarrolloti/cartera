function roll16(series,pct,amber=80){
 const n=series.length,known=series.filter(x=>x.actual!=null),base=known.reduce((a,x)=>a+x.base,0)
 const valid=known.length===n,hasGoal=series.every(x=>x.goal>0||(pct&&x.base===0))
 const goal=hasGoal?(pct?valid&&base?series.reduce((a,x)=>a+x.goal*x.base,0)/base:series.every(x=>x.goal===series[0].goal)?series[0].goal:null:series.reduce((a,x)=>a+x.goal,0)):null
 const actual=valid&&(!pct||base)?known.reduce((a,x)=>a+x.actual,0)*(pct?100/base:1):null
 const ratio=actual!=null&&goal>0?actual/goal:null
 const future=series.some(x=>x.future),partial=series.some(x=>x.partial)
 const label=future?'Por iniciar':!valid?n===1?'Sin dato':known.length+' de '+n+' meses':actual==null?'Sin base':!goal?'Sin meta':partial?'En curso':ratio>=1?'Cumple':ratio>=amber/100?'En riesgo':'Intervenir'
 const color={'Cumple':'ok16','En riesgo':'warn16','Intervenir':'bad16'}[label]||''
 return {actual,goal,label,color,reference:series.some(x=>x.reference&&x.goal),ratio}
}
const period=m=>year+'-'+String(m).padStart(2,'0')
const record=(id,m)=>d.rows[id]?.[m]||{}
function point(id,m){
 const r=record(id,m),auto=external[id]?.[m]||d.auto[id]?.[m]
 const goal=r.goal??(id==='social'?d.social[m]||null:d.monthly?.[m]?.[id]??d.defaults[id]??null)
 const future=period(m)>d.today.slice(0,7)
 return {goal,reference:r.goal==null,actual:future?null:auto?auto[0]:r.actual??null,base:auto?auto[1]:r.base??null,source:auto?.[2]||(r.actual!=null?'Con soporte':'Pendiente'),future,partial:!future&&m>cut,auto}
}
async function request(params,options={}){
 const url=location.pathname+'?'+new URLSearchParams({view:'markets',year,line,...params})
 for(let step=0;step<20;step++){
  const res=await (window.marketFetch||fetch)(url,{cache:'no-store',...options})
  const data=await res.json()
  if(!res.ok)throw Error(data.message||'Consulta no disponible')
  if(!data.step)return data
 }
 throw Error('Consulta incompleta')
}

async function sources(m,force,scope='both'){
 const put=(id,v)=>{external[id]??={};external[id][m]=v}
 const valid=v=>Number.isSafeInteger(v)&&v>=0
 const results=await Promise.allSettled([
  scope==='quality'?null:request({marketSync:'cierres',month:m,force:force?1:0}).then(r=>{
   const c=r.items?.cierres?.[line]
   if(!c||r.failed?.length)throw Error()
   const rec=c.recuperacion_mercadeo
   if(rec&&rec.ingreso_cop!=null&&rec.ingreso_cop!==''&&Number.isFinite(Number(rec.ingreso_cop)))put('income',[Number(rec.ingreso_cop),null,'Recaudos conciliados'])
   const events=[c.cierres,c.postergaciones]
   if(events.every(e=>e?.estado==='conciliado'&&valid(e.total)&&valid(e.cumplen)&&valid(e.no_cumplen)&&e.por_comprobar===0&&e.cumplen+e.no_cumplen===e.total))
    put('close',[events[0].cumplen+events[1].cumplen,events[0].total+events[1].total,'Reportes · 2.3'])
  }),
  scope==='close'?null:request({focus:'demand',summary21:1,month:0,historyYear:year,from21:m,to21:m}).then(r=>{
   const q=r.quality
   if(q&&valid(q.total)&&q.total===r.summary?.counts?.[0]&&(q.pct!=null||!q.total)&&valid(q.complete)&&q.complete<=q.total)
    put('quality',[q.complete,q.total,'Calidad · 2.1'])
  })
 ])
 return results.some(r=>r.status==='rejected')
}

function distance1(actual,goal,unit){
 const n=actual-goal
 return Math.abs(n)<1e-8?'En meta':(n>0?'Supera por ':'Faltan ')+fmt(Math.abs(n),unit==='%'?'':unit)+(unit==='%'?' pp':'')
}
