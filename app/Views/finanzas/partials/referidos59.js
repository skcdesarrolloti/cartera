;(()=>{
 const root=document.getElementById('redSKC'),q=s=>root.querySelector(s)
 const tabs=[...root.querySelectorAll('[data-tab59]')],pages=[...root.querySelectorAll('[data-page59]')]
 const summary=q('[data-summary59]'),allies=q('[data-allies59]'),cases=q('[data-cases59]'),actor=q('[data-actor59]')
 const topic=root.dataset.topic,topics=['Captacion',topic],label=t=>t==='Captacion'?'Captaciones · ambas líneas':t==='Venta'?'Ventas':'Entregas de arriendo'
 tabs.forEach((b,i)=>b.onclick=()=>tabs.forEach((x,j)=>{pages[j].hidden=i!==j;x.setAttribute('aria-pressed',String(i===j))}))
 function text(p,s){const e=document.createElement('p');e.textContent=s;p.append(e)}
 function table(p,heads,rows){
  const div=document.createElement('div');div.className='scroll';p.append(div)
  const t=document.createElement('table');div.append(t)
  const tr=t.createTHead().insertRow(),body=t.createTBody()
  for(const h of heads){const th=document.createElement('th');th.textContent=h;tr.append(th)}
  for(const row of rows){const r=body.insertRow();for(const v of row)r.insertCell().textContent=v}
 }
 let report
 function render(){
  for(const p of [summary,allies,cases])p.replaceChildren()
  if(!report||report.future){for(const p of [summary,allies,cases])text(p,report?'Período futuro.':'Esperando orígenes del período…');return}
  const rows=[],links=[],missing=[]
  for(const t of topics){
   const item=report.items?.[t],r=item?.rows?.find(x=>x[0]?.trim().toLowerCase()==='referido')
   const n=r?.[1],d=r?.[2],valid=Number.isInteger(n)&&Number.isInteger(d)&&n>=d&&d>=0
   const list=item?.links59
   const ok=valid&&Array.isArray(list)&&new Set(list.map(x=>x.caso)).size===list.length&&list.filter(x=>x.resultado).length<=d&&list.filter(x=>!x.resultado).length<=n-d
   if(ok)for(const x of list)links.push({...x,t})
   else missing.push(label(t))
   rows.push([label(t),n??'S/D',d??'S/D',valid&&n?(100*d/n).toLocaleString('es-CO',{maximumFractionDigits:1})+' %':'—',ok?list.length+' de '+n:'Pendiente'])
  }
  table(summary,['Resultado por referido','Casos','Resultados','Conversión','Casos con aliado verificado'],rows)
  text(summary,'Conversión = resultados ÷ casos del mismo origen. Las captaciones incluyen recaptaciones y se muestran en ambas operaciones. Evite sumarlas dos veces.')
  if(missing.length)for(const p of [summary,allies,cases])text(p,'Pendiente de conciliación con la API · '+missing.join(' y ')+'. El medio Referido por sí solo no identifica a la persona que recomendó.')
  if(!links.length){if(!missing.length)for(const p of [allies,cases])text(p,'Sin vínculos verificados en este corte.');return}
  const by=new Map(),people=links.filter(x=>!actor.value||x.actor===Number(actor.value))
  for(const x of people){if(!by.has(x.aliado))by.set(x.aliado,[]);by.get(x.aliado).push(x)}
  text(allies,'Aliados verificados en la selección · '+by.size+' · Con dos o más casos · '+[...by.values()].filter(v=>v.length>=2).length)
  const role=x=>actor.options[x.actor].text
  if(by.size)table(allies,['Aliado','Actor al recomendar','Casos','Captaciones',label(topic)],[...by].sort((a,b)=>b[1].length-a[1].length).map(([id,v])=>['#'+id,[...new Set(v.map(role))].join(', '),v.length,...topics.map(t=>missing.includes(label(t))?'Pendiente':v.filter(x=>x.t===t&&x.resultado).length)]))
  text(cases,'Actor seleccionado · '+actor.selectedOptions[0].text+' · El resultado registrado acredita el vínculo comercial. El ingreso en pesos requiere conciliación financiera.')
  if(people.length)table(cases,['Aliado','Actor','Caso','Inmueble','Resultado esperado','Registrado'],people.map(x=>['#'+x.aliado,role(x),'#'+x.caso,x.inmueble?'#'+x.inmueble:'Pendiente',label(x.t),x.resultado?'Sí':'Sin resultado al corte']))
 }
 actor.onchange=render
 q('[data-network-source="origenes"]').addEventListener('networkReport',e=>{report=e.detail;render()})
 render()
})()
