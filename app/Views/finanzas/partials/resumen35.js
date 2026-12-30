function unitOne35(r){
 return r.source.split('·').some(s=>s.trim().startsWith('1.'))||['10','11','12','13','19','27','30','31','34'].includes(r.id)
}
function executiveRows35(processes,records,delivered,mixed,roadmap,level,today){
 return processes.map(([id,source,name,why,when,start,role,action,goal])=>{
   const internal=delivered.has(id),at=roadmap.findIndex(r=>r[0]===id)
   const [,,needs,delivery,test]=roadmap[at]||[]
   const saved=records[id]
   const {owner,value,due,actual,blocked,note,updated,version}=saved||{owner:internal?role:'Ingeniería',value:internal?100:0,version:0}
   const days=due?(Date.parse(due)-Date.parse(today))/86400000:null
   const flag=value===100?'Completado':blocked?'Bloqueado':days<0?'Vencido':days===null?'Sin fecha':days<=7?'Por vencer':'En plazo'
   return {id,source,name,role,action:delivery||action,goal:test||goal,order:at+1,needs,
     group:internal?'Internos':mixed.has(id)?'Mixtos':'Ingeniería',priority:level(id),owner,value,due,actual,blocked,note,updated,version,flag,days}
 }).sort((a,b)=>{
   const flags=['Bloqueado','Vencido','Por vencer','Sin fecha','En plazo','Completado']
   return flags.indexOf(a.flag)-flags.indexOf(b.flag)||a.priority.localeCompare(b.priority)||(a.due||'').localeCompare(b.due||'')||(a.order||99)-(b.order||99)||a.id.localeCompare(b.id)
 })
}
function executiveStats35(rows){
 const tech=rows.filter(r=>r.group!=='Internos')
 const closed=a=>a.filter(r=>r.value===100).length
 const pct=n=>n.toLocaleString('es-CO',{maximumFractionDigits:1})+' %'
 return [
   ['Procesos completos',closed(rows)+' / '+rows.length,pct(100*closed(rows)/rows.length)+' del plan'],
   ['Pendientes técnicos',tech.length-closed(tech), 'De '+tech.length+' mixtos y de Ingeniería'],
   ['Avance técnico',pct(tech.reduce((s,r)=>s+r.value,0)/tech.length),tech.filter(r=>r.version).length+' con reporte de avance'],
   ['Requieren atención',rows.filter(r=>r.blocked||r.days<0&&r.value<100).length,'Bloqueados o vencidos'],
   ['Sin fecha acordada',rows.filter(r=>r.flag==='Sin fecha'||r.blocked&&!r.due).length,'Procesos abiertos']
 ]
}
function installExecutive35({root,catalog,panels,results,run,load,engineering,processes,delivered,mixed,roadmap,level,add,norm}){
 const tab=add(catalog.parentElement,'button','Resumen ejecutivo')
 tab.type='button';catalog.before(tab)
 const box=add(root,'div','');box.className='summary35'
 const top=add(box,'div','');top.className='aflow'
 const message=add(top,'span','');message.setAttribute('role','status')
 const btn=(p,label,fn)=>{const b=add(p,'button',label);b.type='button';b.onclick=fn;return b}
 const weekly=btn(tab.parentElement,'Reunión semanal',()=>openView(true))
 tab.after(weekly)
 const reload=btn(top,'Actualizar avance',()=>read())
 const cards=add(box,'div','');cards.className='cards35'
 const info=add(box,'details','')
 add(info,'summary','Cómo se calculan el avance y los semáforos')
 add(info,'p','El cierre general cuenta procesos al 100 % sobre 35. Los ocho internos parten como operativos. El avance técnico promedia los porcentajes de los 14 de Ingeniería y las 13 integraciones mixtas, con el mismo peso. Sin reporte técnico se computa 0 % y se indica Sin reporte. El análisis disponible en Financiera se conserva.')
 add(info,'p','Rojo indica bloqueo o fecha vencida. Amarillo indica fecha pendiente o entrega en los próximos siete días, incluido hoy. Azul indica plazo mayor. Verde indica proceso completo. El resumen corresponde al proyecto completo y se comparte entre años y operaciones. Los filtros solo cambian la tabla.')
 const filters=add(box,'div','');filters.className='aflow'
 const choice=(title,opts)=>{
   const select=add(add(filters,'label',title),'select','')
   for(const [i,t] of opts.entries())select.add(new Option(t,i?t:''))
   select.onchange=draw
   return select
 }
 const scope=choice('Alcance',['Todo el proyecto','Unidad 1 y apoyos'])
 const family=choice('Procesos',['Todos','Pendientes técnicos','Ingeniería','Mixtos','Internos'])
 const flag=choice('Semáforo',['Todos','Bloqueado','Vencido','Por vencer','Sin fecha','En plazo','Completado'])
 const priority=choice('Prioridad',['Todas','Alta','Media'])
 const query=add(add(filters,'label','Proceso o responsable'),'input','');query.type='search';query.placeholder='Ej. visitas';query.oninput=draw
 btn(filters,'Limpiar',()=>{for(const f of [family,flag,priority,query,scope])f.value='';draw()})
 const count=add(box,'small','')
 const wrap=add(box,'div','');wrap.className='atable'
 const table=add(wrap,'table',''),head=table.createTHead().insertRow(),body=table.createTBody()
 const titles=['Proceso y origen','Responsable','Fecha acordada','Entrega real','Avance','Semáforo','Seguimiento']
 const endpoint=location.pathname+'?view=markets&progress35=1'
 let data,rows=[],busy=false
 const date=s=>s?s.split('-').reverse().join('/'):'—'
 const format=(r)=>r.value===100?'green':r.blocked||r.days<0?'red':r.days>7?'blue':'amber'
 const build=(records,day)=>executiveRows35(processes,records,delivered,mixed,roadmap,level,day)
 const meetings=meeting35({box,top,add,btn,date,read,getData:()=>data,getRows:()=>rows,build,draw,filters:[family,flag,priority,query,scope]})
 function draw(){
   body.replaceChildren()
   const session=meetings.view()
   head.replaceChildren()
   for(const h of session?[...titles.slice(0,-1),'Compromiso y cambio','Detalle']:titles)add(head,'th',h).scope='col'
   const list=(session?.rows||rows).filter(r=>(!scope.value||unitOne35(r))&&(!family.value||(family.value==='Pendientes técnicos'?r.group!=='Internos'&&r.value<100:r.group===family.value))&&(!flag.value||flag.value===r.flag)&&(!priority.value||priority.value===r.priority)&&norm([r.name,r.source,r.owner,r.role,r.id].join(' ')).includes(norm(query.value.trim())))
   const area=scope.value?(session?.rows||rows).filter(unitOne35):(session?.rows||rows)
   count.textContent=list.length+' de '+area.length+' procesos · '+area.filter(r=>r.value<100).length+' pendientes en el alcance elegido · Indicadores superiores de todo el proyecto'
   for(const r of list){
     const tr=body.insertRow(),name=tr.insertCell(),owner=tr.insertCell()
     add(name,'b',r.id+' · '+r.name)
     add(name,'small',r.source+' · '+r.group+' · '+r.priority)
     add(owner,'span',r.owner);add(owner,'small','Valida · '+r.role)
     tr.insertCell().textContent=r.due?date(r.due):r.value===100?'—':'Por acordar'
     tr.insertCell().textContent=r.actual?date(r.actual):r.value===100?'Sin fecha histórica':'—'
     const advance=tr.insertCell()
     add(advance,'b',r.value+' %')
     const progress=add(advance,'progress','');progress.max=100;progress.value=r.value
     if(!r.version)add(advance,'small',r.group==='Internos'?'Operativo':'Sin reporte')
     const light=tr.insertCell()
     add(light,'span',r.flag).className='badge35 '+format(r)
     if(r.days<0&&r.value<100)add(light,'small',-r.days+' días de atraso')
     if(r.due&&r.actual>r.due)add(light,'small','Entrega tardía')
     if(session){
       const old=session.before.get(r.id),status=tr.insertCell()
       add(status,'span',r.note||(r.value===100?'Operativo':'Por acordar'))
       if(old){
         const delta=r.value-old.value
         add(status,'small',(delta>0?'+':'')+delta+' puntos desde el acta anterior')
         if(old.due!==r.due)add(status,'small','Fecha anterior · '+date(old.due))
         if(old.owner!==r.owner)add(status,'small','Antes · '+old.owner)
       }
       if(r.due>data.launch&&r.value<100)add(status,'b',' Después del lanzamiento').className='urgent'
     }
     const edit=data.token&&!session?.entry
     const cell=tr.insertCell()
     const toggle=btn(cell,edit?'Revisar y editar':'Detalle',()=>{
       if(tr.nextElementSibling?.classList.contains('entry35')){
         tr.nextElementSibling.remove();toggle.setAttribute('aria-expanded','false');return
       }
       const panel=body.insertRow(tr.sectionRowIndex+1);panel.className='entry35'
       const d=panel.insertCell();d.colSpan=7
       toggle.setAttribute('aria-expanded','true')
       add(d,'b',r.id+' · '+r.name+(r.order?' · Orden '+r.order+' de Ingeniería':''))
       if(r.needs?.length)add(d,'p','Requiere '+r.needs.map(id=>id+' · '+rows.find(x=>x.id===id).name).join(', '))
       add(d,'p',r.action);add(d,'p','Validación · '+r.goal)
       if(r.updated)add(d,'small','Último registro '+r.updated+' · Bogotá')
       if(edit)editor(d,r)
       else add(d,'p',r.note||'Sin observaciones.')
     })
     toggle.setAttribute('aria-expanded','false')
   }
 }
 function editor(d,r){
   const fields=add(d,'div','');fields.className='aflow'
   function input(label,type,v){
     const el=add(add(fields,'label',label),'input','')
     el.type=type;el.value=v??'';return el
   }
   const owner=input('Responsable de entrega','text',r.owner);owner.maxLength=80;owner.required=true
   const due=input('Fecha acordada','date',r.due)
   const actual=input('Entrega real','date',r.actual);actual.max=data.today
   const value=input('Avance %','number',r.value);value.min=0;value.max=100;value.required=true
   const blocked=input('Bloqueado','checkbox','');blocked.checked=!!r.blocked
   const note=add(add(d,'label','Próximo paso, motivo del bloqueo o evidencia de aceptación'),'textarea','')
   note.maxLength=500;note.value=r.note||'';note.rows=2
   add(d,'small','El 100 % requiere entrega real y evidencia. Registre solo compromisos confirmados. Guarde antes de cambiar de vista o filtro.')
   const warning=add(d,'p','');warning.setAttribute('role','status')
   btn(d,'Guardar avance',()=>{
     if([owner,due,actual,value].every(i=>i.reportValidity()))read(new URLSearchParams({csrf:data.token,id:r.id,version:r.version,owner:owner.value,due:due.value,actual:actual.value,value:value.value,blocked:blocked.checked?'1':'0',note:note.value}),warning)
   })
 }
 async function read(payload,warning){
   if(busy)return
   busy=true;reload.disabled=true
   message.textContent=payload?'Guardando avance…':'Consultando seguimiento…'
   if(warning)warning.textContent=message.textContent
   try{
     const res=await (window.marketFetch||fetch)(endpoint,{method:payload?'POST':'GET',body:payload,cache:'no-store'})
     if(res.status===409)throw Error('El tablero cambió. Copie sus notas y pulse Actualizar avance antes de confirmar.')
     if(res.status===422)throw Error((await res.json()).message)
     if(!res.ok)throw Error('Revise los permisos o la sesión y vuelva a consultar.')
     const next=await res.json()
     if(!next.today||!next.rows)throw Error('Respuesta incompleta.')
     data=next
     rows=build(data.rows,data.today)
     const closed=payload?.get('action')==='meeting'
     meetings.refresh(closed)
     message.textContent=(closed?'Acta guardada · ':payload?'Avance guardado · ':'')+'Proyecto al '+date(data.today)+' · '+(data.token?'Edición habilitada':'Solo consulta')
     cards.replaceChildren()
     for(const [title,value,help] of executiveStats35(rows)){
       const tile=add(cards,'div','');add(tile,'span',title);add(tile,'strong',value);add(tile,'small',help)
     }
     draw()
   }catch(e){
     message.textContent=(payload?'No se confirmó el guardado. ':'Consulta fallida. ')+e.message+(data?' Se conserva la lectura anterior.':'')
     if(warning)warning.textContent=message.textContent
   }finally{busy=false;reload.disabled=false}
 }
 const check=()=>{
   if(!root.hidden&&!box.hidden&&!busy&&(!data||data.today!==new Intl.DateTimeFormat('sv-SE',{timeZone:'America/Bogota'}).format(new Date())))read()
 }
 new MutationObserver(check).observe(root,{attributes:true,attributeFilter:['hidden']})
 function openView(on){
   for(const b of [catalog,load,engineering,run])b.setAttribute('aria-pressed','false')
   for(const el of [...panels,results])el.hidden=true
   tab.setAttribute('aria-pressed',String(!on));weekly.setAttribute('aria-pressed',String(on))
   meetings.show(on);cards.hidden=info.hidden=on;box.hidden=false;draw();check()
 }
 tab.onclick=()=>openView(false)
 tab.onclick()
 return ()=>{weekly.setAttribute('aria-pressed','false');tab.setAttribute('aria-pressed','false');box.hidden=true}
}
