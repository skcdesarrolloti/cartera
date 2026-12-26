// El catálogo, la demanda y la oferta ya se leyeron para esta línea y corte.
;(()=>{
 const root=get('#strategy24'),q=s=>root.querySelector(s)
 const sale=root.dataset.line==='venta',price=sale?'Precio de venta':'Canon mensual'
 const dimensions={zone:'Barrio',type:'Tipo',stratum:'Estrato',destinacion:'Destinación',area_m2:'Área (m²)',furniture:'Amoblamiento'}
 const help={
  zone:'En la tabla dinámica los barrios alternativos permanecen juntos. Baja presencia revisa cada barrio aceptado.',
  type:'Tipo registrado, inferido o asociado al anuncio. Las alternativas se mantienen juntas.',
  stratum:'Estrato identificado en la búsqueda o ficha. No se deduce a partir del barrio.',
  destinacion:'Vivienda y comercio se identifican por destinación. Los usos mixtos y sin clasificar se consultan en la tabla dinámica.',
  area_m2:'Rango de superficie en metros cuadrados. El extremo superior se excluye.',
  furniture:'Amoblado, sin amoblar, parcial o sin confirmar.',
  searches:'Búsquedas distintas asociadas al directorio que cumplen los filtros. Una misma búsqueda puede tener alternativas.',
  share:'Búsquedas de la fila divididas por el total filtrado de búsquedas de este componente.',
  stock:'Inmuebles disponibles al corte. Cada inmueble mixto entra una sola vez en la línea seleccionada.',
  mix:'Disponibles de la fila sobre todos los disponibles filtrados.',
  pending:'Fichas de disponibilidad incierta. Se muestran aparte de la oferta disponible.',
  direct:'Búsquedas cuyo barrio procede de la solicitud explícita del cliente.',
  sample:'Disponibles con valor y área positivos. Las fichas inciertas se excluyen.',
  rate:price+' anunciado dividido por el área de cada inmueble. Se muestra la mediana en COP con tres o más fichas válidas. No es un cierre.',
  peer:'Mediana de los demás barrios del directorio con el mismo tipo, destinación, rango de área, estrato y amoblamiento. Mínimo tres fichas externas. El filtro de barrio solo limita las filas.',
  delta:'Diferencia porcentual frente a la mediana comparable. Una diferencia positiva también puede indicar sobreprecio.',
  read:'Validar si las fichas inciertas pueden superar el límite. Una solicitud directa o la repetición en meses diferentes refuerza el indicio.'
 }
 const names=new Map(zones.map(z=>[z.key,z.name]))
 function values(v){return [...new Set([v].flat().map(x=>!x||x==='—'?'Sin dato':String(x).trim()))].sort()}
 const records=[...signals.map(s=>({...s,zone:s.zones.map(k=>names.get(k)),furniture:s.furniture==='—'?'Sin confirmar':s.furniture})),...units.map(u=>({...u,zone:names.get(u.zone),n:0}))]
 const label=(r,k)=>values(r[k]).join(' / ')
 const options=(obj,title,entries)=>{
  const l=document.createElement('label'),s=document.createElement('select')
  l.append(title,s);obj.append(l)
  for(const [v,t] of entries)s.add(new Option(t,v))
  return s
 }
 const filters={}
 for(const [k,t] of Object.entries(dimensions)){
  const vals=new Set(records.flatMap(r=>values(r[k])))
  if(k==='zone')for(const name of names.values())vals.add(name)
  filters[k]=options(q('[data-fields]'),t,[['','Todos'],...[...vals].sort((a,b)=>a.localeCompare(b,'es',{numeric:true})).map(v=>[v,v])])
 }
 const axes=q('[data-axes]'),keys=Object.entries(dimensions)
 const row=options(axes,'Filas',keys),col=options(axes,'Columnas',keys)
 const metrics={searches:'Búsquedas',stock:'Disponibles',pending:'Inciertos',direct:'Barrio pedido',sample:'Con valor y área'}
 const metric=options(axes,'Medida',Object.entries(metrics))
 const titles={...dimensions,...metrics,share:'% búsquedas',mix:'% oferta',rate:price+'/m²',peer:'Referencia/m²',delta:'Diferencia',read:'Lectura'}
 const money=x=>x==null?'—':'$ '+Math.round(x).toLocaleString('es-CO')
 const group=()=>({searches:0,stock:0,pending:0,direct:0,sample:0,rates:[],months:new Set()})
 function add(g,r){
  if(r.n){g.searches+=r.n;g.months.add(r.month);if(r.source==='direct')g.direct+=r.n}
  else if(r.available){g.stock++;if(r.rate>0){g.sample++;g.rates.push(r.rate)}}
  else g.pending++
 }
 const head=q('thead'),body=q('tbody')
 function table(title,columns,rows){
  q('caption').textContent=title;head.replaceChildren();body.replaceChildren()
  const header=head.insertRow()
  columns.forEach((k,i)=>{
   const th=document.createElement('th'),b=document.createElement('button'),p=document.createElement('div')
   th.scope='col';th.textContent=Array.isArray(k)?k[0]:titles[k]
   p.id='help-market241-'+i;p.className='help241';p.popover='auto';p.textContent=help[Array.isArray(k)?k[1]:k]
   b.type='button';b.textContent='?';b.className='ask241';b.setAttribute('aria-label','Explicar '+th.textContent)
   b.popoverTargetElement=p;th.append(' ',b,p);header.append(th)
  })
  for(const cells of rows){
   const tr=body.insertRow()
   for(const cell of cells)tr.insertCell().textContent=cell
  }
  if(!rows.length)body.insertRow().insertCell().textContent='Sin coincidencias para estos filtros.'
 }
 const contexts={
  home:'¿Qué participación tiene cada estrato en vivienda? Compare su peso en las búsquedas y en la oferta. Seleccione un tipo para revisar los estratos 5 y 6 por separado.',
  business:'¿Qué tipos concentran las búsquedas de uso comercial? Compare locales, oficinas y bodegas por separado. El estrato residencial no define el uso.',
  rate:'¿Dónde se anuncia un valor por m² superior al de inmuebles similares? Se ordena por diferencia con otros barrios. La referencia mantiene el mismo estrato cuando se trata de vivienda.',
  low:'¿En qué barrios tiene SKC poca oferta y pocas búsquedas? Ajuste los dos límites para este período. Un barrio sin señal requiere validación externa.',
  pivot:'Cruce dos características y elija una medida. Las alternativas se agrupan en una misma celda para contar cada búsqueda una vez.'
 }
 function clear(){
  for(const s of Object.values(filters))s.selectedIndex=0
  row.value='zone';col.value='type';metric.value='searches'
  for(const i of root.querySelectorAll('input'))i.value=i.defaultValue
 }
 function draw(){
  const mode=q('[data-strategy][aria-pressed=true]').dataset.strategy
  if(mode==='intro')return
  const fixed={home:'Vivienda',business:'Comercio'}[mode]
  filters.destinacion.parentElement.hidden=!!fixed
  axes.hidden=mode!=='pivot';q('[data-limits]').hidden=mode!=='low'
  q('[data-context]').textContent=contexts[mode]
  const fits=(r,ignoreZone=false)=>Object.entries(filters).every(([k,s])=>{
   if(k==='destinacion'&&fixed)return norm(label(r,k))===norm(fixed)
   return (ignoreZone&&k==='zone')||!s.value||values(r[k]).includes(s.value)
  })
  const data=records.filter(r=>fits(r)),total=group()
  for(const r of data)add(total,r)
  const summary=q('[data-summary]'),foot=q('[data-foot]')
  summary.textContent=total.searches+' búsquedas únicas · '+total.stock+' disponibles · '+total.pending+' inciertos'
  foot.textContent='Las preferencias múltiples se presentan juntas. La oferta corresponde al corte y las búsquedas a todo el período. El guion indica una base insuficiente.'
  const groups=new Map()
  function bucket(k){if(!groups.has(k))groups.set(k,group());return groups.get(k)}
  if(fixed){
   const k=mode==='home'?'stratum':'type'
   if(mode==='home'&&!filters.stratum.value)for(let i=1;i<=6;i++)bucket(String(i))
   for(const r of data)add(bucket(label(r,k)),r)
   const rows=[...groups].sort(([a,x],[b,y])=>mode==='home'?a.localeCompare(b,'es',{numeric:true}):y.searches-x.searches)
   table(fixed+' · '+titles[k], [k,'searches','share','stock','mix','pending'],rows.map(([name,g])=>[name,g.searches,total.searches?pct(100*g.searches/total.searches):'—',g.stock,total.stock?pct(100*g.stock/total.stock):'—',g.pending]))
  }else if(mode==='low'){
   const cap=Math.max(0,Math.floor(+q('[data-cap]').value)),few=Math.max(0,Math.floor(+q('[data-few]').value))
   for(const z of names.values())if(!filters.zone.value||filters.zone.value===z)bucket(z)
   for(const r of data)for(const z of values(r.zone))if(groups.has(z))add(groups.get(z),r)
   const rows=[...groups].filter(([,g])=>g.stock<=cap&&g.searches<=few).sort(([,a],[,b])=>b.direct-a.direct||b.months.size-a.months.size||b.searches-a.searches)
   table(rows.length+' barrios dentro de los límites',['zone','searches','direct','stock','pending','read'],rows.map(([z,g])=>[z,g.searches,g.direct,g.stock,g.pending,g.stock+g.pending>cap?'Validar oferta':g.direct?'Pedido directo':g.months.size>=2?'Señal repetida':g.searches?'Señal inicial':'Sin señal']))
   foot.textContent='El resumen cubre el universo filtrado antes de los límites. Una búsqueda puede corresponder a varios barrios. No sume las filas. Una ficha incompleta puede quedar fuera de un filtro.'
  }else if(mode==='rate'){
   const dims=['type','destinacion','area_m2','stratum','furniture'],pool=new Map()
   for(const r of records){
    if(!r.available||!fits(r,true))continue
    const k=JSON.stringify(dims.map(d=>label(r,d)))
    if(!pool.has(k))pool.set(k,new Map())
    const byZone=pool.get(k)
    if(!byZone.has(r.zone))byZone.set(r.zone,group())
    add(byZone.get(r.zone),r)
   }
   const rows=[]
   for(const [key,peers] of pool){
    const fields=JSON.parse(key)
    const valid=fields.every((v,i)=>(i===3&&norm(fields[1])==='comercio')||!['Sin dato','Sin confirmar'].includes(v))
    for(const [z,g] of peers){
     if(filters.zone.value&&filters.zone.value!==z)continue
     const others=[...peers].filter(([name])=>name!==z).flatMap(([,v])=>v.rates)
     const m=g.sample>=3?median(g.rates):null,ref=valid&&others.length>=3?median(others):null
     rows.push({z,fields,g,m,ref,diff:m&&ref?100*(m/ref-1):null})
    }
   }
   rows.sort((a,b)=>(b.diff??-Infinity)-(a.diff??-Infinity)||b.g.sample-a.g.sample)
   table(rows.filter(r=>r.diff>0).length+' segmentos por encima de su referencia · COP',['zone',...dims,'sample','rate','peer','delta'],rows.map(r=>[r.z,...r.fields,r.g.sample,money(r.m),money(r.ref),r.diff==null?'—':pct(r.diff)]))
   foot.textContent='Se requieren tres fichas válidas por grupo y tres externas para comparar. Si falta información comparable, la diferencia queda pendiente. Los precios publicados pueden incluir atípicos.'
  }else{
   const cols=new Set()
   for(const r of data){
    const a=label(r,row.value),b=label(r,col.value)
    if(!groups.has(a))groups.set(a,new Map())
    const cells=groups.get(a)
    if(!cells.has(b))cells.set(b,group())
    add(cells.get(b),r);cols.add(b)
   }
   const k=metric.value,columns=[...cols].sort((a,b)=>a.localeCompare(b,'es',{numeric:true}))
   const rows=[...groups].map(([a,cells])=>{const nums=columns.map(b=>cells.get(b)?.[k]||0);return [a,...nums,nums.reduce((x,y)=>x+y,0)]}).sort((a,b)=>b.at(-1)-a.at(-1))
   table(metrics[k]+' · '+dimensions[row.value]+' × '+dimensions[col.value],[row.value,...columns.map(v=>[v,col.value]),['Total',k]],rows)
  }
 }
 clear()
 root.addEventListener('strategychange',draw)
 root.addEventListener('input',e=>{
  if(row.value===col.value)(e.target===row?col:row).value=keys.find(([k])=>k!==row.value)[0]
  draw()
 })
 q('[data-clear]').onclick=()=>{clear();draw()}
})()
