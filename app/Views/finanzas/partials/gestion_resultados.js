const root=document.getElementById('gestion-resultados'),q=s=>root.querySelector(s)
const form=q('form'),field=k=>form.elements.namedItem('marketTask['+k+']'),out=q('[data-gr-out]'),op=q('[data-gr-line]')
const compact=document.createElement('details')
compact.className='gr-compact'
const summary=document.createElement('summary')
const caption=document.createElement('span'),badges=document.createElement('span')
badges.dataset.qualityStatus=''
summary.append(caption,badges)
compact.append(summary)
const fmt=(n,u)=>n==null?'—':(u==='COP'?'$ ':'')+n.toLocaleString('es-CO',{maximumFractionDigits:2})+(u==='%'?' %':'')
const panels={
 'objetivos-mercadeo':['1.1','','Compare el plan con la ejecución de 1.4.1. Las proyecciones no son resultados.'],
 'origen-metas':['1.2','','Valide los casos sin origen antes de atribuir captaciones o cierres.'],
 'presupuesto-portales':['1.3','sign social','Revise solicitudes y vigencia antes de reasignar cupos.'],
 'revision-mercadeo':['1.4','','Revise primero las brechas que persisten en el acumulado.'],
 'gestion-metas':['1.5','','Priorice indicadores con brecha en el mes y el acumulado.'],
 'kpi-descartes':['1.7','','Verifique los motivos de descarte y las oportunidades sin gestión.'],
 caracterizacion:['2.1','quality','Complete la información de las solicitudes antes de priorizar.'],
 comportamiento:['2.2','quality','Valide si el cambio en búsquedas coincide con un cambio de cobertura.'],
 insatisfecha:['2.3','close income','Revise casos sin siguiente contacto y documente la recuperación.'],
 invisible24:['2.4','pilot','Confirme la campaña de origen y el perfil solicitado.'],
 demostrado24:['2.4','pilot income','Valide las oportunidades que llegaron a negocio.'],
 inventario:['3.1','ready reports','Confirme disponibilidad y contacte a propietarios autorizados.'],
 'objetivo-oferta':['3.2','ready quality','Cruce las necesidades con la oferta vigente antes de captar.'],
 origenes:['3.3','club sign','Revise referidos y avisos solicitados pendientes.'],
 'valor-oferta':['3.4','rotation','Contraste comparables y acuerde ajustes con el propietario.'],
 'competition-scope':['4','ready rotation','Contraste la oferta propia con el corte externo. La desaparición de un anuncio no acredita un negocio.'],
 relacionamiento:['5','club reports alerts','Revise autorizaciones, referidos y alertas sin atender.'],
 'mercado-canales':['Publicidad','social sign','Confirme la atribución de contactos y el uso de cupos.'],
 'acciones-mercadeo':['Acciones','alerts pilot','Asigne un responsable y verifique la evidencia al cierre.'],
 seguimiento:['Plan','alerts','Revise los compromisos vencidos y documente el próximo control.'],
 automatizaciones:['Plan','','Revise entregas vencidas y solicite evidencia de las pruebas.'],
 acuerdos:['Plan','','Verifique las tareas vencidas antes de asignar otras.']
}
const cache=new Map(),drafts=new Map()
let active='',competition=initial,serial=0,context='',key='',origin='',line=initial,month=selected||cut||1
const put=(p,tag,text,cls='')=>{const a=document.createElement(tag);a.textContent=text;a.className=cls;p.append(a);return a}
function prepare(text,owner=''){
 if(active==='comportamiento'&&document.getElementById('geoActions222')){
   const label=document.querySelector('#comportamiento [data-trend][aria-pressed=true]')?.textContent||'2.2'
   const target=['acciones-mercadeo',initial,month,year].join('/')
   if(!drafts.has(target)&&line===initial)drafts.set(target,[label+' · '+text,owner,''])
   document.getElementById('geoActions222').click()
   return
 }
 form.hidden=false
 if(!field('action').value||field('action').value===field('action').dataset.suggested){field('action').value=text;field('action').dataset.suggested=text;field('owner').value=owner}
 field('action').focus()
}
q('[data-gr-add]').onclick=()=>{
 if(active==='comportamiento'&&document.getElementById('geoActions222'))document.getElementById('geoActions222').click()
 else prepare(panels[active][2])
}
q('[data-gr-close]').onclick=()=>{form.reset();field('origin').value=origin;form.hidden=true;drafts.delete(key)}
q('[data-gr-copy]')?.addEventListener('click',()=>{
 if(!form.reportValidity())return
 const a=document.createElement('a')
 a.href=URL.createObjectURL(new Blob([[context,field('action').value,field('owner').value,field('due').value].join('\n')],{type:'text/plain;charset=utf-8'}))
 a.download='Accion-'+origin+'.txt';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000)
})
function draw(api,d,ids,pending=0){
 out.replaceChildren()
 const rows=ids.map(id=>{
  const [,name,u,owner,desc,action]=programs[id],values=Array.from({length:month},(_,i)=>api.point(id,i+1))
  const pair=[[values.at(-1)],values].map(seq=>api.roll16(seq,u==='%',d.amber))
  const risk=Math.max(...pair.map(v=>({bad16:3,warn16:2,ok16:0}[v.color]??1)))
  return {id,name,u,owner,desc,action,pair,risk}
 }).sort((a,b)=>b.risk-a.risk)
 if(root.parentElement.matches('details')){
   const status=root.parentElement.querySelector('[data-quality-status]')
   if(status){
     status.replaceChildren()
     if(active!=='comportamiento')status.append(' · '+rows[0].name+' ')
     rows[0].pair.forEach((v,i)=>{
       const waiting=pending&&(i||pending>=month)
       const period=i?'Acumulado':new Intl.DateTimeFormat('es-CO',{month:'short'}).format(new Date(year,month-1,1))
       const result=v.actual==null?v.label:fmt(v.actual,rows[0].u)+(v.goal!=null?' / meta '+fmt(v.goal,rows[0].u):'')+' · '+v.label
       put(status,'span',period+' · '+(waiting?'Consultando…':result),'gr-pill '+(waiting?'':v.color))
     })
     if(rows.length>1)status.append(' · Ver los '+rows.length+' indicadores')
   }
 }
 const empty=rows.filter(r=>r.pair.every(v=>!v.color&&v.actual==null))
 let detail
 for(const {id,name,u,owner,desc,action,pair,risk} of rows){
  const omitEmpty=!pending&&empty.length>1&&pair.every(v=>!v.color&&v.actual==null)
  if(omitEmpty)continue
  const row=put(out,'div','','gr-item'),title=put(row,'div','')
  put(title,'strong',name)
  put(title,'small',d.rows[id]?.[month]?.owner||owner)
  const how=put(title,'details','');put(how,'summary','Cómo se mide');put(how,'small',desc)
  let gap=''
  pair.forEach((v,i)=>{
   const c=put(row,'div',''),label=i?'Acumulado':'Mes'
   put(c,'small',label+' · real / meta')
   put(c,'b',fmt(v.actual,u)+' / '+fmt(v.goal,u)+(v.reference&&v.goal?' *':''))
   if(pending&&(i||pending>=month)){put(c,'small','Consultando…');return}
   const distance=v.color?api.distance1(v.actual,v.goal,u):''
   put(put(c,'div',''),'span',v.label+(distance?' · '+distance:''),'gr-pill '+v.color)
   if(v.color!=='ok16')gap+=label+' · '+(distance||v.label)+'. '
  })
  const c=put(row,'div',''),text=pending?'Verificando la ejecución…':risk>1?action:risk?'Verificar la base, la meta y el cierre del período.':'Mantener seguimiento.'
  put(c,'small',d.rows[id]?.[month]?.action||text)
  if(pending)continue
  const b=put(c,'button',d.rows[id]?.[month]?.action?'Consultar gestión':active==='comportamiento'?'Revisar en Acciones':'Preparar acción','btn')
  b.type='button'
  b.onclick=()=>{if(d.rows[id]?.[month]?.action)location.assign('?'+new URLSearchParams({view:'markets',focus:'review',panel16:1,year,month,line})+'#programas-metas')
    else prepare(name+'. '+gap+text,d.rows[id]?.[month]?.owner||owner)}
 }
 if(!pending&&empty.length>1){
  detail=put(out,'details','')
  put(detail,'summary','Sin evaluación · '+empty.map(r=>r.name).join(' · '))
  for(const r of empty){
   const [a,b]=r.pair
   put(detail,'small',r.name+' · '+r.owner+' · Mes '+a.label+' / meta '+fmt(a.goal,r.u)+' · Acumulado '+b.label+' / meta '+fmt(b.goal,r.u))
   put(detail,'small',r.desc)
   const check=put(detail,'button','Revisar '+r.name,'btn');check.type='button'
   check.onclick=()=>prepare('Verificar soporte mensual de '+r.name+'. '+r.desc,r.owner)
  }
 }
 if(empty.length===rows.length&&!pending)return
 put(out,'small','* Referencia del 1.8. Verde desde el 100 % de la meta, amarillo desde el '+d.amber+' %, rojo por debajo. Gris sin evaluación. Las tasas ponderan las bases mensuales. pp = puntos porcentuales.')
}
async function refresh(){
 const holder=document.querySelector('main > section:not([hidden]) [data-goal-panel]:not([hidden])')||[...document.querySelectorAll('main > section[id]:not([hidden])')].find(el=>panels[el.id])
 const id=holder?.dataset.goalPanel||holder?.id
 const choice=panels[id]
 const dc=id==='kpi-descartes'?holder.querySelector('[data-month]')?.value:null
 const y=dc?+dc.slice(0,4):year
 const n=dc?+dc.slice(5):id==='gestion-metas'?+holder.querySelector('#month15')?.value||1:selected||cut||1
 const fixed=['caracterizacion','insatisfecha','invisible24','demostrado24','comportamiento','gestion-metas','relacionamiento','mercado-canales','acciones-mercadeo'].includes(id)
 const ln=fixed?initial:id==='competition-scope'?competition:id==='kpi-descartes'?holder.querySelector('[data-op]')?.value||initial:op.value
 const next=[id,ln,n,y].join('/')
 if(next===key&&holder?.contains(root))return
 if(key&&!form.hidden)drafts.set(key,['action','owner','due'].map(k=>field(k).value))
 const turn=++serial
 key=next;root.hidden=!choice
 if(!choice)return
 q('[data-gr-add]').textContent=id==='comportamiento'?'Ir a Acciones de Mercadeo':'Preparar acción'
 active=id;line=ln;month=n;origin=choice[0]
 op.value=line;op.disabled=fixed||id==='competition-scope'||id==='kpi-descartes'
 const date=String(month).padStart(2,'0')+'/'+y
 context=origin+' · '+op.selectedOptions[0]?.text+' · '+date
 form.reset();form.hidden=!drafts.has(key)
 if(!form.hidden)drafts.get(key).forEach((v,i)=>field(['action','owner','due'][i]).value=v)
 field('origin').value=origin
 form.action=location.pathname+'?'+new URLSearchParams({view:'markets',focus:'demand',year:y<2026?year:y,month,line})
 q('[data-gr-context]').textContent=context+' · Se registra en el mes de vencimiento.'
 q('[data-gr-info]').textContent=choice[2]+' '+(choice[1]?'Indicadores relacionados de SuCasa · '+date+' · línea independiente de los filtros de detalle.':'Acción para '+date+'.')
 const quality=id==='comportamiento'?holder.querySelector('#trend-quality'):compact
 if(quality===compact){
   if(compact.parentElement!==holder)compact.open=!form.hidden
   caption.textContent=(choice[1]?'Indicadores':'Preparar acción')+' · '+op.selectedOptions[0].text+' · '+date
   holder.prepend(compact)
 }else compact.remove()
 const status=quality&&quality.querySelector('[data-quality-status]')
 if(quality){
   quality.hidden=false
   quality.append(root)
   status.textContent=choice[1]?' · Consultando…':''
   if(op.disabled)q('[data-gr-info]').textContent=choice[2]+' '+date+' · '+op.selectedOptions[0].text
 }else holder.prepend(root)
 out.replaceChildren()
 if(!choice[1])return
 const ids=choice[1].split(' ')
 put(out,'small','Consultando resultados…')
 try{
  if(!cache.has(line)){
   const api=series1(line)
   cache.set(line,{api,promise:api.load(),seen:new Map()})
  }
  const entry=cache.get(line),{api,seen}=entry,d=await entry.promise
  if(turn!==serial)return
  const scope=ids.includes('quality')?'quality':'close'
  const count=ids.some(k=>['quality','close','income'].includes(k))?Math.min(month,cut):0
  draw(api,d,ids,count)
  if(count){
   let msg=put(out,'small','Consultando resultados mensuales…')
   let failed=false
   const readMonth=async i=>{
    const code=scope+i
    if(!seen.has(code))seen.set(code,api.sources(i,false,scope))
    const task=seen.get(code)
    if(await task){
     if(seen.get(code)===task)seen.delete(code)
     failed=true
    }
   }
   // Priorizar el mes seleccionado. Verificar el resto de dos en dos.
   for(let i=count;i>0;){
    const batch=[readMonth(i)]
    if(i<count&&i>1)batch.push(readMonth(i-1))
    await Promise.all(batch)
    if(turn!==serial)return
    if(i===count&&i>1){draw(api,d,ids,i-1);msg=put(out,'small','')}
    i-=batch.length
    msg.textContent='Verificando meses pendientes · '+i
   }
   draw(api,d,ids)
   if(failed&&status)status.append(' · Consulta parcial')
   if(failed)put(out,'small','Consulta parcial. Verifique los soportes antes de intervenir.')
  }
 }catch{if(turn===serial){cache.delete(line);if(status)status.textContent=' · Consulta pendiente';out.textContent='Consulta pendiente. Use Actualizar todo para reintentar.'}}
}
op.value=initial
let frame
const schedule=()=>{cancelAnimationFrame(frame);frame=requestAnimationFrame(refresh)}
window.addEventListener('market-panel',schedule)
window.addEventListener('market-competition',e=>{competition=e.detail;schedule()})
window.addEventListener('hashchange',schedule)
document.addEventListener('DOMContentLoaded',schedule)
document.addEventListener('change',e=>{if(e.target.matches('[data-gr-line],#month15,[data-month],[data-op]'))schedule()})
