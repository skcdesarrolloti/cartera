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
const by=id=>document.getElementById(id),panel=by('programs16'),list=by('list16'),month=by('period16'),notice=by('notice16'),refresh=by('refresh16')
const tabs=['todos16','promocion16','canales16','inventario16','demanda16','retoma16']
const add=(p,tag,text='',cls='')=>{const e=document.createElement(tag);e.textContent=text;e.className=cls;p.append(e);return e}
const button=(p,label,fn)=>{const b=add(p,'button',label);b.type='button';b.onclick=fn;return b}
const fmt=(n,u)=>n==null?'—':(u==='COP'?'$ ':'')+n.toLocaleString('es-CO',{maximumFractionDigits:2})+(u==='%'?' %':'')
let group=0,d=null,open='',busy=false,external={},edited=false
const period=m=>year+'-'+String(m).padStart(2,'0')
const record=(id,m)=>d.rows[id]?.[m]||{}
function point(id,m){
 const r=record(id,m),auto=external[id]?.[m]||d.auto[id]?.[m]
 const goal=r.goal??(id==='social'?d.social[m]||null:d.monthly?.[m]?.[id]??d.defaults[id]??null)
 const future=period(m)>d.today.slice(0,7)
 return {goal,reference:r.goal==null,actual:future?null:auto?auto[0]:r.actual??null,base:auto?auto[1]:r.base??null,source:auto?.[2]||(r.actual!=null?'Con soporte':'Pendiente'),future,partial:!future&&m>cut,auto}
}
function draw(){
 if(!d)return
 document.querySelectorAll('[data-line16]').forEach(a=>{const u=new URL(a.href);u.searchParams.set('month',month.value);a.href=u.href})
 list.replaceChildren()
 const m=+month.value
 const titles=['Programa','Mes · real / meta','Acum. · real / meta','Responsable','Gestión']
 const head=add(list,'div','','row16 head16')
 titles.forEach(t=>add(head,'span',t))
 let count=0,red=0,amber=0,grey=0
 for(const [id,[g,name,u,owner,description,action]] of Object.entries(programs)){
  if(group&&group!==g)continue
  if(group===2&&channel162!==6&&id!==(channel162===5?"club":"social"))continue
  count++
  const r=record(id,m),seq=Array.from({length:m},(_,i)=>point(id,i+1)),x=seq[m-1]
  const row=add(list,'div','','row16')
  const title=add(row,'div')
  add(title,'strong',name)
  add(title,'small','1.6.'+g+' · '+(x.future?'Planificación':x.source))
  const current=roll16([x],u==='%',d.amber),acc=roll16(seq,u==='%',d.amber)
  if(current.color==='bad16')red++
  if(current.color==='warn16')amber++
  if(!current.color)grey++
  for(const [i,v] of [current,acc].entries()){
   const c=add(row,'div')
   add(c,'span',titles[i+1],'cap16')
   add(c,'span',fmt(v.actual,u)+' / '+fmt(v.goal,u)+(v.reference&&v.goal?'*':''))
   if(!i&&u==='%'&&x.actual!=null)add(c,'small',x.actual+' de '+x.base+' casos')
   else add(c,'div')
   add(c,'span',v.label+(v.ratio==null?'':' · '+fmt(100*v.ratio,'%')), 'flag16 '+v.color)
  }
  const who=add(row,'div',r.owner||owner)
  add(who,'small',r.due?(r.due<d.today?'Plazo vencido · ':'Plazo ')+r.due:r.owner?'Asignado':'Sugerido')
  const box=add(row,'div')
  const b=button(box,open===id?'Cerrar':d.token?'Ver y editar':'Ver detalle',()=>{if(!allow())return;open=open===id?'':id;draw();if(open)list.querySelector('.edit16')?.scrollIntoView({block:'nearest'})})
  b.setAttribute('aria-expanded',String(open===id));b.setAttribute('aria-label',b.textContent+' · '+name)
  add(box,'small',r.action||(!current.color?'Revisar base y meta':current.color==='ok16'?'Mantener seguimiento':action))
  if(open===id)editor(id,m,r,x,description,owner,action,u)
 }
 notice.textContent=count+' programas · '+red+' para intervenir · '+amber+' en riesgo · '+grey+' sin evaluar · '+(count-red-amber-grey)+' cumplen'
}
function allow(){if(!edited)return true;notice.textContent='Guarde o cancele la edición antes de cambiar de programa.';return false}
function lock(v){edited=v;month.disabled=v;refresh.disabled=v||busy}
function editor(id,m,r,x,description,owner,action,u){
 const form=add(list,'form','','edit16')
 add(form,'strong',programs[id][1]+' · '+month.selectedOptions[0].text+' · '+(line==='venta'?'Ventas':'Arriendos'))
 add(form,'p',description)
 if(x.auto)add(form,'p','Ejecución automática · '+x.source+' · '+(u==='%'?x.actual+' de '+x.base:fmt(x.actual,u)))
 add(form,'p','Acción sugerida · '+action)
 if(r.action)add(form,'p','Acción registrada · '+r.action+' · '+r.owner+' · '+r.due)
 if(!d.token){add(form,'p','Solo Gerencia puede guardar cambios.');return}
 const fields=add(form,'div','','bar16')
 function field(key,label,type,value,max){
  const parent=add(fields,'label',label,max>100?'wide16':'')
  const el=add(parent,'input');el.type=type;el.name=key;el.value=value??''
  if(max)el.maxLength=max
  if(max>100)el.className='wide16'
  if(type==='number'){el.min=id==='income'&&key==='actual'?'-9999999999999':'0';el.step='1'}
  return el
 }
 const goal=field('goal','Meta del mes '+(u==='n'?'(cantidad)':u),'number',r.goal)
 if(id==='social'&&year>=2027){
  goal.readOnly=true
  add(form,'p','La referencia se edita en las metas de redes del 1.6.2. Si existe una excepción mensual anterior, puede quitarla para recuperar la referencia.')
  if(r.goal!=null)button(form,'Volver al plan por red',()=>{goal.value='';lock(true)})
 }
 if(x.goal)goal.placeholder='Ref. '+x.goal
 if(u==='%'){goal.max='100';goal.min='0.01';goal.step='0.01'}else goal.min='1'
 field('owner','Responsable','text',r.owner||owner,100).required=true
 if(!x.future&&!x.auto){
  field('actual',u==='%'?'Casos cumplidos':'Ejecución '+(u==='COP'?'COP':''),'number',r.actual)
  if(u==='%')field('base','Casos evaluados','number',r.base)
  field('proof','Soporte de la ejecución manual · informe, referencia o fecha','text',r.proof,220)
 }
 const task=field('action','Acción correctiva','text',r.action,350)
 task.placeholder=action
 field('due','Fecha límite','date',r.due).min=period(m)+'-01'
 const status=add(form,'p',r.updated?'Último cambio · '+r.updated:'Los valores vacíos quedan pendientes o toman la referencia indicada.')
 status.setAttribute('role','status')
 const bar=add(form,'div','','bar16')
 const save=add(bar,'button','Guardar mes','primary16');save.type='submit'
 const cancel=button(bar,'Cancelar',()=>{lock(false);open='';draw()})
 button(bar,'Usar acción sugerida',()=>{task.value=action;lock(true)})
 form.oninput=()=>lock(true)
 form.onsubmit=async e=>{
  e.preventDefault()
  if(!x.auto&&point(id,m).auto&&form.elements.namedItem('actual')?.value){
   status.textContent='Llegó el resultado automático. Borre la ejecución manual y su soporte para guardar los demás cambios.'
   return
  }
  const body=new URLSearchParams(new FormData(form))
  if(x.future||x.auto||point(id,m).auto)for(const k of ['actual','base','proof'])body.set(k,r[k]??'')
  for(const [k,v] of Object.entries({month:m,id,csrf:d.token,version:r.version||0}))body.set(k,v)
  lock(true);for(const f of form.elements)f.disabled=true
  status.textContent='Guardando…'
  try{
   d=await request({programs16:1},{method:'POST',body})
   open='';lock(false);draw();notice.textContent='Mes guardado · '+notice.textContent
  }catch(err){status.textContent=err.message;for(const f of form.elements)f.disabled=false}
 }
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

async function sources(m,force){
 const put=(id,v)=>{external[id]??={};external[id][m]=v}
 const valid=v=>Number.isSafeInteger(v)&&v>=0
 const results=await Promise.allSettled([
  request({marketSync:'cierres',month:m,force:force?1:0}).then(r=>{
   const c=r.items?.cierres?.[line]
   if(!c||r.failed?.length)throw Error()
   const rec=c.recuperacion_mercadeo
   if(rec&&Number.isFinite(Number(rec.ingreso_cop)))put('income',[Number(rec.ingreso_cop),null,'Recaudos conciliados'])
   const events=[c.cierres,c.postergaciones]
   if(events.every(e=>e?.estado==='conciliado'&&valid(e.total)&&valid(e.cumplen)&&valid(e.no_cumplen)&&e.por_comprobar===0&&e.cumplen+e.no_cumplen===e.total))
    put('close',[events[0].cumplen+events[1].cumplen,events[0].total+events[1].total,'Reportes · 2.3'])
  }),
  request({focus:'demand',summary21:1,month:0,historyYear:year,from21:m,to21:m}).then(r=>{
   const q=r.quality
   if(q&&valid(q.total)&&q.total===r.summary?.counts?.[0]&&(q.pct!=null||!q.total)&&valid(q.complete)&&q.complete<=q.total)
    put('quality',[q.complete,q.total,'Calidad · 2.1'])
  })
 ])
 return results.some(r=>r.status==='rejected')
}
async function load(force=false){
 if(busy||!allowed||!allow())return
 busy=true;const requested=month.value;lock(false);open='';list.replaceChildren()
 notice.textContent='Consultando los 11 programas…'
 try{
  d=await request({programs16:1})
  if(force)external={}
  draw()
  const to=Math.min(cut,+month.value)
  if(!to)return
  let errors=0
  for(let i=to;i>=1;i--){
   if(!force&&external.quality?.[i]&&external.income?.[i]&&external.close?.[i])continue
   if(requested!==month.value)break
   notice.textContent='Consultando cierres y calidad · '+(to-i+1)+' de '+to+' meses'
   if(await sources(i,force))errors++
   if(!open)draw()
  }
  if(!open){draw();if(errors)notice.textContent+=' · Lectura parcial, vuelva a actualizar'}
  else notice.textContent=errors?'Lectura parcial. Se conserva su edición.':'Consulta terminada. Se conserva su edición.'
 }catch{notice.textContent='No fue posible consultar los programas. Reintente la actualización.'}
 finally{busy=false;lock(edited);if(requested!==month.value&&!edited&&!open)load()}
}
document.addEventListener('click',e=>{
 if(edited&&e.target.closest('a[data-sub16],a[data-line16],a[data-goal-link]')){e.preventDefault();e.stopPropagation();allow()}
},true)
let started=false
panel.addEventListener('program16',e=>{
 group=tabs.indexOf(e.detail)
 by("net162").hidden=group!==2
 if(group===2&&allowed){
  if(location.hash==='#kpi-club')channel162=5
  if(location.hash==='#kpi454'&&channel162===5)channel162=6
  show162()
 }
 if(!allowed){notice.textContent='Se requiere permiso de consulta de Mercadeo.';return}
 if(!started){started=true;load();return}
 if(!edited){open='';draw()}
})
month.onchange=()=>{open='';draw();load();if(group===2)show162()}
refresh.onclick=()=>{load(true);if(group===2){cache162.clear();show162()}}
