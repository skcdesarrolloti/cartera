// Referencias de revisión, sin estados paralelos al registro de avance.
const demandReview35={
 '02':['2.2.3','Origen de oportunidades','Conciliar primera llamada, primera tarea y negocio. Una búsqueda multicanal conserva un origen principal.','Conciliación de ventas y medio de origen 2.2.3'],
 '05':['2.3.2','Cotización y visita','Probar rechazo con soporte y cita cancelada. Solo la visita efectuada suma. Mantener seguimiento de la cotización.','Control comercial 1.3.4 y auditoría preventiva'],
 '09':['2.1.5 · 2.3.2','Descartes','Distinguir autor del descarte, consultor asignado y revisor. Separar llamadas sin tarea de búsquedas perdidas.','Auditoría de Supervisión y control de descartes 1.7'],
 '10':['2.1.5','Calidad de la ficha','Noviembre de 2026, arriendos y ventas respectivamente. De 121 y 34 búsquedas, solo 3 y 1 con monto declarado. Trazar en ambas líneas intento, conversación, presupuesto confirmado y corrección desde Llamadas hasta Financiera. Un dato ausente exige verificar la fuente.','Conciliación 2.1.5 de noviembre y ficha de demanda 2.1'],
 '11':['2.2.4 · 2.2.5 · 2.3','Historial y recuperación','Noviembre de 2026. Supervisión revisa 48 de 57 pérdidas de arriendo y 4 de 6 de ventas sin causa clara. Ver historial de solicitud, opciones ofrecidas y motivo. Repetir selección en 2.3.4.4 sin duplicar caso ni tarea. Contabilidad valida recaudo propio y reversión.','Vínculo Llamadas y tareas 2.2, revisión de Demanda e ingresos recuperados 2.3B'],
 '12':['2.4.1 a 2.4.3.6','Validación interna','El análisis interno figura operativo. Contrastar 106 y 33 búsquedas ubicadas en noviembre con el directorio. Conciliar 11 entregas y cero ventas propias confirmadas con Comercial. Corregir en Financiera el aviso fijo de mes abierto del 2.4.2. Revisar los pesos 1.8.4 sin aplicar simulaciones. La prueba en servidor corresponde al 31.','Revisión 2.1 a 2.4, mapa 2.2.2 y conciliación de ventas propias'],
 '19':['2.4.3.5','Competencia','Verificar corte por línea, cobertura de las 16 firmas y antigüedad. Conservar la última fuente válida si falla una consulta.','Actualización mensual de competencia 4.4'],
 '21':['2.2.3 · 2.4.1','Atribución de campañas','En noviembre, 0 de 11 meses indica falta de información para medir captaciones únicas atribuidas a campañas del 2.4. Distinguir mes sin fuente y mes conciliado sin captaciones. Probar el vínculo de campaña a captación por línea.','Procesos mixtos, atribución digital y programa 1.6.4'],
 '24':['2.3.4.4 · 2.4.3.6','Permisos','Revalidar autorización, canal, finalidad y bajas en Difusión. Hacer las pruebas sin contactar clientes.','Permisos y red de actores, auditoría de WhatsApp'],
 '25':['2.4.3.6','Referidos','Vincular el segmento a la campaña existente, referido y resultado. Comprobar que una captación no se cuenta dos veces.','Procesos mixtos, campañas de referidos'],
 '30':['2.3.4.4 · 2.4.3.6','Agenda','Conservar responsable, plazo y evidencia al repetir el traslado. Separar recuperación de personas y expansión de segmentos.','Plan de implementación de Ingeniería, agenda de trabajo'],
 '31':['2.4.3.6','Prueba adicional en servidor','Verificar si ya se ejecuta php tools/promocion_diaria.php a las 07:00 de Bogotá. Si falta, activar una sola programación. Sin abrir Financiera, ejecutar dos veces sobre el mismo cierre. Verificar hasta cinco segmentos elegibles por línea, con las ponderaciones de 1.8.4. Probar falla y reintento por línea sin duplicar campañas ni alterar tareas asignadas. Adjuntar bitácora anonimizada de ambas ejecuciones, corte, totales por línea y errores.','Proceso 31 y automatización diaria de promoción. La ampliación a expansión mensual se documentó en el cierre de Demanda']
}
function demandScope35(row,scope){
 if(scope==='Unidad 2 · Demanda')return Object.hasOwn(demandReview35,row.id)
 return !scope||unitOne35(row)
}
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
 const scope=choice('Alcance',['Todo el proyecto','Unidad 1 y apoyos','Unidad 2 · Demanda'])
 const family=choice('Procesos',['Todos','Pendientes técnicos','Ingeniería','Mixtos','Internos'])
 const flag=choice('Semáforo',['Todos','Bloqueado','Vencido','Por vencer','Sin fecha','En plazo','Completado'])
 const priority=choice('Prioridad',['Todas','Alta','Media'])
 const query=add(add(filters,'label','Proceso o responsable'),'input','');query.type='search';query.placeholder='Ej. visitas';query.oninput=draw
 btn(filters,'Limpiar',()=>{for(const f of [family,flag,priority,query,scope])f.value='';draw()})
 const review=add(box,'div','');review.className='apane';review.hidden=true
 add(review,'b','Cierre de Demanda · Revisión del 31/12/2026')
 add(review,'p','10, 11 y 12 son los procesos principales. Otros nueve aportan controles compartidos. Cada fila conserva su avance general. Las referencias documentales no acreditan envío ni aceptación.')
 const change=add(review,'div','')
 add(change,'b','Única ampliación para Ingeniería · 31 · 2.4.3.6')
 add(change,'p',demandReview35['31'][2])
 add(review,'small','Validaciones internas de Financiera y Supervisión en 11 y 12. El 21 explica la cobertura del indicador. Abra el detalle de cada fila para ver la prueba y el antecedente.')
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
   const isDemand=scope.value==='Unidad 2 · Demanda'&&!session?.entry
   review.hidden=!isDemand
   const area=(session?.rows||rows).filter(r=>demandScope35(r,scope.value))
   const list=area.filter(r=>(!family.value||(family.value==='Pendientes técnicos'?r.group!=='Internos'&&r.value<100:r.group===family.value))&&(!flag.value||flag.value===r.flag)&&(!priority.value||priority.value===r.priority)&&norm([r.name,r.source,r.owner,r.role,r.id,...(isDemand?demandReview35[r.id]:[])].join(' ')).includes(norm(query.value.trim())))
   count.textContent=list.length+' de '+area.length+' procesos · '+area.filter(r=>r.value<100).length+' pendientes en el alcance elegido · Indicadores superiores de todo el proyecto'
   for(const r of list){
     const tr=body.insertRow(),name=tr.insertCell(),owner=tr.insertCell()
     add(name,'b',r.id+' · '+r.name)
     add(name,'small',r.source+' · '+r.group+' · '+r.priority)
     const reviewRow=isDemand?demandReview35[r.id]:null
     if(reviewRow)add(name,'small',reviewRow[0]+' · '+reviewRow[1]).className='badge35 '+(r.id==='31'?'amber':'blue')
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
       if(reviewRow){
         add(d,'b','Demanda · '+reviewRow[0]+' · '+reviewRow[1])
         if(r.id!=='31')add(d,'p',reviewRow[2])
         else add(d,'p','Ver prueba de servidor al inicio del alcance Demanda.')
         add(d,'small','Antecedente · '+reviewRow[3])
       }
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
 if(new URLSearchParams(location.search).get('scope35')==='demand'){
   scope.value='Unidad 2 · Demanda';draw()
 }
 return ()=>{weekly.setAttribute('aria-pressed','false');tab.setAttribute('aria-pressed','false');box.hidden=true}
}
