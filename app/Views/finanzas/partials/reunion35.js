function launch35(rows,today,launch){
 const open=rows.filter(r=>r.value<100)
 return {days:(Date.parse(launch)-Date.parse(today))/86400000,open:open.length,
   missing:open.filter(r=>!r.due).length,late:open.filter(r=>r.due>launch).length,
   urgent:open.filter(r=>r.blocked||r.days<0).length,
   unreported:open.filter(r=>!r.version).length}
}
function meeting35({box,top,add,btn,date,read,getData,getRows,build,draw,filters}){
 const banner=add(box,'div','');top.after(banner);banner.className='apane'
 const panel=add(box,'div','');banner.after(panel)
 const history=add(panel,'div','');history.className='aflow'
 const choose=add(add(history,'label','Reunión e historial'),'select','')
 const heading=add(panel,'p','')
 const memo=add(panel,'div','');memo.className='apane'
 const form=add(panel,'div','')
 const fields=add(form,'div','');fields.className='aflow'
 const people=add(add(fields,'label','Participantes'),'input','');people.maxLength=250;people.required=true
 const next=add(add(fields,'label','Próxima reunión'),'input','');next.type='date'
 const decisions=add(add(form,'label','Decisiones, bloqueos y acuerdos generales'),'textarea','')
 decisions.maxLength=2500;decisions.rows=3;decisions.required=true
 const row=add(form,'div','');row.className='aflow'
 const checkbox=add(add(row,'label','Confirmo el cierre del acta de hoy'),'input','');checkbox.type='checkbox'
 const warning=add(form,'p','');warning.setAttribute('role','status')
 let active=false,readyDay=''
 const saved=()=>getData()?.meetings.find(x=>x.day===choose.value)
 const previous=()=>{
   const data=getData(),i=data?.meetings.findIndex(x=>x.day===choose.value)
   return data?.meetings[i+1]
 }
 const shift=(d,n)=>new Date(Date.parse(d)+n*86400000).toISOString().slice(0,10)
 const close=btn(row,'Cerrar acta y guardar historial',()=>{
   const data=getData()
   if(!data?.token||saved()||!checkbox.checked)return
   if(box.querySelector('.entry35')){warning.textContent='Guarde los cambios o cierre la fila de edición antes de cerrar el acta.';return}
   if(![people,decisions,next].every(f=>f.reportValidity()))return
   read(new URLSearchParams({action:'meeting',csrf:data.token,revision:data.revision,day:data.today,people:people.value,decisions:decisions.value,next:next.value}),warning)
 })
 checkbox.onchange=()=>{close.disabled=!checkbox.checked}
 add(form,'small','Un acta por día de Bogotá. Guarde cada compromiso en su proceso antes de cerrar. El acta conserva todos los procesos, incluso si filtra la tabla. Los participantes y las decisiones privadas solo se muestran a quienes tienen permiso de edición.')
 function resetFilters(){for(const f of filters)f.value=''}
 choose.onchange=()=>{resetFilters();refresh();draw()}
 function refresh(closed=false){
   const data=getData()
   const current=getRows()
   panel.hidden=!active||!data
   if(!data)return
   const {today,launch,meetings,token}=data
   const info=launch35(current,today,launch)
   banner.replaceChildren()
   add(banner,'b','Lanzamiento · '+date(launch)+' · '+(info.days>0?'Faltan '+info.days+' días':info.days===0?'Hoy':'Fecha objetivo transcurrida'))
   add(banner,'div',info.open+' abiertos · '+info.missing+' sin fecha · '+info.late+' con entrega posterior al lanzamiento · '+info.urgent+' bloqueados o vencidos')
   if(today<=launch&&active)add(banner,'small','Plan propuesto · 6 de enero, probar las conexiones con casos reales. 13 de enero, validar los 35 procesos. 14 de enero, corregir pendientes y decidir la salida. Todos los procesos están incluidos.')
   if(info.unreported)add(banner,'small',info.unreported+' sin reporte. El 0 % inicial no mide el trabajo ya realizado. Primero comprueben qué funciona y registren solo la conexión o prueba faltante.')
   const selected=closed?today:choose.value
   choose.replaceChildren(new Option('Seguimiento actual',''))
   for(const m of meetings)choose.add(new Option('Acta del '+date(m.day),m.day))
   choose.value=selected
   const entry=saved(),last=previous()
   const sealed=meetings[0]?.day===today
   if(readyDay!==today||closed){
     readyDay=today
     people.value=decisions.value=''
     next.min=shift(today,1)
     const week=shift(today,7)
     next.value=today<launch&&week>=launch?(next.min<launch?shift(launch,-1):launch):week
     warning.textContent=''
   }
   checkbox.checked=false;close.disabled=true
   form.hidden=!token||!!entry||sealed
   memo.hidden=!entry
   memo.replaceChildren()
   if(entry){
     add(memo,'b','Acta cerrada · '+date(entry.day)+' · '+entry.time+' Bogotá')
     if(entry.people)add(memo,'p','Participantes · '+entry.people)
     if(entry.decisions)add(memo,'p',entry.decisions).style.whiteSpace='pre-wrap'
     add(memo,'p','Próxima reunión · '+(entry.next?date(entry.next):'Por acordar'))
     const at=launch35(build(entry.rows,entry.day),entry.day,launch)
     add(memo,'small','Al cierre de esta reunión · '+at.open+' abiertos · '+at.missing+' sin fecha · '+at.urgent+' bloqueados o vencidos. Las cifras de lanzamiento de arriba corresponden a hoy.')
   }
   const when=last?.next
   heading.textContent=entry?'Historial de solo lectura. Los vencimientos se calculan a la fecha del acta.':
     (last?'Última reunión · '+date(last.day)+' · '+(when?(when<today?'Reunión pendiente desde ':'Próxima reunión acordada · ')+date(when):'Sin próxima fecha acordada'):'Primera reunión pendiente. La próxima fecha es sugerida hasta cerrar el acta.')+
     (sealed?' · Acta de hoy cerrada. Los nuevos avances quedan para la siguiente reunión.':' · Revise las filas y guarde responsable, fecha, porcentaje y próximo paso antes del cierre.')
 }
 return {
   refresh,
   show(on){active=on;choose.value='';resetFilters();refresh()},
   view(){
     if(!active)return null
     const entry=saved(),last=previous()
     return {entry,rows:entry?build(entry.rows,entry.day):getRows(),before:new Map((last?build(last.rows,last.day):[]).map(r=>[r.id,r]))}
   }
 }
}
