// Cada panel conserva sus formularios, eventos y datos originales.
function organize22(panel,code,title,items){
 if(!panel)return
 const available=items.filter(([selector])=>panel.querySelector(selector))
 if(!available.length)return
 const menu=document.createElement('nav')
 menu.className='trend-detail'
 menu.setAttribute('aria-label','Detalle de '+code)
 const overview=document.createElement('div')
 overview.append(...panel.childNodes)
 const sections=[[overview,'1',title]]
 for(const [selector,n,label] of available){
   const element=overview.querySelector(selector)
   if(element.tagName==='DETAILS'){
     element.open=true
     const summary=element.querySelector('summary')
     const heading=document.createElement('h3')
     heading.textContent=summary.textContent
     summary.after(heading)
     summary.hidden=true
   }
   sections.push([element,n,label])
 }
 panel.append(menu)
 for(const [element,n,label] of sections){
   if(!element.id)element.id=panel.id+'-'+n
   const button=document.createElement('button')
   button.type='button'
   button.textContent=code+'.'+n+' '+label
   button.setAttribute('aria-controls',element.id)
   button.setAttribute('aria-pressed',String(element===overview))
   element.hidden=element!==overview
   menu.append(button)
   panel.append(element)
   button.onclick=()=>{
     for(const tab of menu.children)tab.setAttribute('aria-pressed',String(tab===button))
     for(const [section] of sections)section.hidden=section!==element
   }
 }
}
const history22=root.querySelector('#trend-history')
const balance22=history22?.querySelector('[data-balance221]')
if(balance22)history22.prepend(balance22)
organize22(history22,'2.2.1','Balance y evolución',[
 ['[data-conversion221]','2','Conversión y pérdidas'],
 ['[data-pattern221]','3','Patrones mensuales'],
 ['#tiempos-escenario','4','Simulación de negocios'],
 ['#ahead221','5','Anticipación 30, 60 y 90 días'],
 ['[data-values221]','6','Valores de negocios']
])
organize22(root.querySelector('#trend-clients'),'2.2.4','Frecuencia y cobertura',[
 ['#memory224','2','Historial por cliente'],
 ['#recurrentes-gerencia','3','Detalle por tarea']
])
const memory=root.querySelector('#memory224')
if(memory){
 const picker=memory.querySelector('select'),cards=memory.querySelector('[data-cards224]')
 const closedTable=root.querySelector('#recurrentes-gerencia table')
 const task=memory.querySelector('input')
 const summary=memory.querySelector('[data-result224]')
 const source=memory.querySelector('[data-source224]')
 let groups=new Map()
 function field(box,name,value){
   const p=document.createElement('p'),strong=document.createElement('strong')
   strong.textContent=name+' · '
   p.append(strong,String(value))
   box.append(p)
 }
 function draw(){
   cards.replaceChildren()
   const rows=groups.get(picker.value)
   if(!rows)return
   const last=rows.at(-1),prior=rows.at(-2)
   const advice=document.createElement('div')
   advice.className='card'
   field(advice,'Último resultado',last[5]+' · '+last[1]+' (inicio de la búsqueda)')
   if(prior)field(advice,'Perfil frente a la búsqueda anterior',last[7]===prior[7]?'Mismos datos registrados. Confirme si sigue siendo la misma necesidad.':'Los registros difieren. Confirme qué cambió o qué dato se completó.')
   const next={
    'Negocio':'Verifique si existe una necesidad nueva antes de retomar la gestión.',
    'Abierta':'Revise la tarea activa con el consultor y acuerde el siguiente paso sin duplicarla.',
    'Postergada':'Compruebe la fecha acordada para retomar y respete la pausa.',
    'Perdida':'Valide con el cliente si el obstáculo se resolvió y si aún necesita alternativas.',
    'Sin respuesta':'Compruebe intentos y autorización de contacto antes de insistir.'
   }[last[5]]
   field(advice,'Qué verificar',next||'Confirme el estado con Comercial antes de clasificar la oportunidad.')
   cards.append(advice)
   rows.forEach((r,i)=>{
     const article=document.createElement('article'),h=document.createElement('h4')
     h.textContent=(i?'Regreso '+i:'Primera búsqueda del corte')+' · '+r[1]+' · Tareas '+r[2]
     article.append(h)
     field(article,'Necesidad registrada',r[7])
     field(article,'Anuncio consultado',r[3])
     field(article,'Inmuebles cotizados',r[8])
     field(article,'Visitas registradas',r[9]==='—'?'Sin evidencia suficiente':r[9])
     field(article,'Resultado',r[5]+' · Última tarea '+r[6])
     if(r[5]!=='Negocio')field(article,'Motivo y fuente',r[10]==='—'?'Sin confirmar':r[10])
     cards.append(article)
   })
 }
 function filter(){
   const q=task.value.trim().replace(/^#/,'')
   picker.replaceChildren()
   for(const [id,rows] of groups){
     const ids=rows.flatMap(r=>r[2].split(/,\s*/))
     if(q&&!ids.includes(q))continue
     picker.add(new Option(id+' · '+rows.length+' búsquedas · Tareas '+ids.join(', '),id))
   }
   picker.disabled=!picker.length
   summary.textContent=picker.length?picker.length+' de '+groups.size+' casos recurrentes':q?'Sin coincidencia exacta en este corte.':'Sin búsquedas recurrentes vinculadas en este corte.'
   draw()
 }
 function load(){
   const live=source.value==='live'
   const table=live?root.querySelector('#current224 table'):closedTable
   groups.clear()
   for(const row of table?.tBodies[0]?.rows||[]){
     const r=Array.from(row.cells,c=>c.textContent.trim())
     if(!groups.has(r[0]))groups.set(r[0],[])
     groups.get(r[0]).push(r)
   }
   task.value=''
   filter()
 }
 task.oninput=filter
 picker.onchange=draw
 source.onchange=load
 load()
 const current=root.querySelector('#current224')
 if(current)new MutationObserver(()=>{
   const ready=!!current.querySelector('table')
   source.options[1].disabled=!ready
   if(!ready&&source.value==='live')source.value='closed'
   if(source.value==='live'||!ready)load()
 }).observe(current,{childList:true})
}
