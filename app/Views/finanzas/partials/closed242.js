;(()=>{
 const root=document.getElementById('demostrado24'),q=s=>root.querySelector(s)
 const tabs=[...root.querySelectorAll('[data-view242]')],status=q('#closed242'),work=q('#work242')
 const sale=root.querySelector('nav a.active').textContent.trim()==='Ventas'
 const value=sale?'Precio de venta':'Canon mensual',fmt=v=>v==null?'—':v.toLocaleString('es-CO',{maximumFractionDigits:1})
 const money=v=>v==null?'—':'$ '+fmt(Math.round(v))
 const names={0:'Barrio',1:'Tipo',2:'Estrato',6:'Mes',7:'Destinación',8:'Amoblamiento',11:'Área (m²)'}
 const valid=v=>Number.isFinite(v),med=a=>{
  const b=a.filter(valid).sort((a,b)=>a-b),m=Math.floor(b.length/2)
  return b.length?(b[m]+b[b.length-1-m])/2:null
 }
 const help={
  n:'Negocios únicos ejecutados dentro del período y la línea seleccionados.',
  share:'Negocios del grupo divididos por los negocios de la selección filtrada.',
  value:value+' contratado en COP. La mediana es el valor central de los importes conocidos.',
  sum:'Suma de importes conocidos. Si faltan valores, la suma es parcial. No representa el ingreso de SKC.',
  area:'Área construida al cierre. Los rangos excluyen el extremo superior.',
  rate:'Mediana del valor contratado por m² informado por Reportes. Exige área y valor válidos. Entre paréntesis figura el número de observaciones.',
  days:'Días desde la publicación hasta la ejecución del negocio. Mediana y número de plazos disponibles. Solo incluye cierres.',
  request:'Días entre solicitud y cierre. El guion indica que no hay fechas suficientes.',
  sample:'Una muestra menor de tres observaciones de valor por m² es exploratoria. Si faltan fechas o características, valide antes de comparar.',
  ref:'Mediana de los demás barrios del mismo tipo, estrato, destinación, rango de área y amoblamiento. Se requieren tres valores en cada grupo.',
  delta:'Variación porcentual de la mediana local frente a la referencia. Un valor superior no garantiza mayor rentabilidad.',
  flags:'Con ocho o más valores comparables, señala los que se alejan más de 1,5 rangos intercuartílicos de los cuartiles. Permanecen en el análisis.',
  quality:'Cobertura sobre el total de negocios de la línea. La información pendiente no equivale a cero.'
 }
 const cols={n:'Negocios',share:'Participación',value:value+' mediano',sum:'Valor total',area:'Área mediana',rate:'COP/m² (n)',days:'Vitrina · días (n)',request:'Solicitud · días (n)',sample:'Lectura',ref:'Referencia/m²',delta:'Variación',flags:'Revisar'}
 const metrics=['n','value','sum','area','rate','days','request']
 const band=a=>!a?'Sin dato':a<10?'< 10':a<50?'10 a < 50':a<80?'50 a < 80':a<120?'80 a < 120':a<200?'120 a < 200':'200 o más'
 const cell=(r,k)=>+k===6?String(r[k]).padStart(2,'0'):r[k]
 const sort=(a,b)=>String(a).localeCompare(String(b),'es',{numeric:true})
 const select=(parent,title,entries)=>{
  const l=document.createElement('label'),s=document.createElement('select')
  l.append(title,s);parent.append(l)
  for(const [v,t] of entries)s.add(new Option(t,v))
  return s
 }
 const axes=q('[data-axes]'),fields=q('[data-filters]'),filters=new Map()
 const row=select(axes,'Filas',Object.entries(names)),col=select(axes,'Columnas',Object.entries(names))
 const measure=select(axes,'Medida',metrics.map(k=>[k,cols[k]]));col.value='1'
 let data=[],report=null,mode='intro'
 function table(title,headers,rows){
  const head=q('thead'),body=q('tbody');head.replaceChildren();body.replaceChildren()
  q('caption').textContent=title
  const tr=head.insertRow()
  headers.forEach((k,i)=>{
   const th=document.createElement('th'),b=document.createElement('button'),p=document.createElement('div')
   th.scope='col';th.textContent=Array.isArray(k)?k[0]:names[k]||cols[k]
   const key=Array.isArray(k)?k[1]:k
   b.type='button';b.textContent='?';b.className='ask242';b.setAttribute('aria-label','Explicar '+th.textContent)
   p.id='hint242-'+i;p.popover='auto';p.textContent=help[key]||({0:'Barrio del inmueble al cierre.',1:'Tipo registrado en el negocio.',2:'Estrato reportado, sin inferirlo del barrio.',6:'Mes de ejecución dentro del año elegido.',7:'Uso registrado al cierre, independiente del tipo de inmueble.',8:'Amoblamiento conocido al cierre. Sin confirmar se presenta aparte.',11:help.area})[key]
   b.popoverTargetElement=p;th.append(' ',b,p);tr.append(th)
  })
  for(const cells of rows){const tr=body.insertRow();for(const v of cells)tr.insertCell().textContent=v}
  if(!rows.length){const td=body.insertRow().insertCell();td.colSpan=headers.length;td.textContent='Sin negocios para esta combinación.'}
 }
 function stats(a){
  const vals=k=>a.map(r=>r[k]).filter(valid),amount=vals(3),rates=vals(9)
  const sample=(v,f)=>f(med(v))+' ('+v.length+')'
  return {n:a.length,value:money(med(amount)),sum:money(amount.length?amount.reduce((x,y)=>x+y,0):null),rate:sample(rates,money),area:fmt(med(vals(4))),days:sample(vals(5),fmt),request:sample(vals(10),fmt),rates}
 }
 function groups(rows,dims){
  const m=new Map()
  for(const r of rows){const k=JSON.stringify(dims.map(i=>cell(r,i)));if(!m.has(k))m.set(k,[]);m.get(k).push(r)}
  return [...m].sort((a,b)=>b[1].length-a[1].length)
 }
 function render(){
  q('[data-intro242]').hidden=mode!=='intro'
  if(q('#baseline242'))q('#baseline242').hidden=mode!=='quality'
  work.hidden=mode==='intro'||!report
  if(work.hidden)return
  const quality=mode==='quality',detail=report.detail,rec=detail?.reconciliation||{}
  fields.hidden=quality;axes.hidden=mode!=='pivot'
  const rows=quality?data:data.filter(r=>[...filters].every(([i,s])=>!s.value||cell(r,i)===s.value))
  const t=stats(rows)
  q('[data-count]').textContent=t.n+' negocios · '+value+' mediano '+t.value+' · '+t.rates.length+' con valor por m² · Vitrina en días '+t.days
  const context=q('[data-context]'),foot=q('[data-foot]')
  foot.textContent='Los importes están en COP. Entre paréntesis, cantidad de datos válidos. Con menos de tres observaciones, use el resultado solo como indicio.'
  if(!detail?.complete){
   context.textContent='El detalle no concilia con el total de Reportes. El cruce queda pendiente. Se conserva el resumen de la fuente.'
   fields.hidden=axes.hidden=true;q('[data-count]').textContent=fmt(report.total.negocios)+' en Reportes · '+fmt(detail?.received)+' filas recibidas · '+fmt(detail?.missing)+' sin identificar o fuera de corte'
   table('Resumen de la API por tipo',[1,'n',['Con valor/m²','rate'],'rate'],(report.por_tipo||[]).map(r=>[r[0],r[1],r[2],money(r[3])]))
   return
  }
  if(quality){
   context.textContent='Fuente · Reportes Gerenciales, negocios cerrados. Se cuentan contratos por identificador de negocio y fecha de ejecución. Esta vista incluye toda la línea antes de filtrar.'
   const coverage=[['Valor pactado',3],['Área al cierre',4],['Valor por m²',9],['Días en vitrina',5],['Días desde solicitud',10],['Barrio',0],['Estrato',2],['Destinación',7],['Amoblamiento',8]]
   table('Campos documentados',[['Campo','quality'],'n',['Cobertura','quality']],coverage.map(([s,i])=>{const n=rows.filter(r=>r[i]!=null&&!['Sin confirmar','Sin dato'].includes(r[i])).length;return [s,n,rows.length?fmt(n*100/rows.length)+' %':'—']}))
   foot.textContent=sale?'Propias confirmadas · '+t.n+' · Propias por confirmar · '+fmt(rec.propias_por_confirmar)+' · Externas · '+fmt(rec.externas)+' · Pendientes de conciliación · '+fmt(rec.pendientes)+' · Anuladas · '+fmt(rec.anuladas):'El canon mensual excluye administración. Los días en vitrina se miden desde publicación y no desde la solicitud.'
   return
  }
  if(mode==='pivot'){
   context.textContent='Seleccione los ejes y la medida. El total de cada fila se calcula sobre los negocios originales, incluso para las medianas.'
   const k=measure.value,columns=[...new Set(rows.map(r=>cell(r,col.value)))].sort(sort)
   table(cols[k]+' por '+names[row.value]+' y '+names[col.value],[row.value,...columns.map(c=>[c,col.value]),['Total',k]],groups(rows,[row.value]).map(([key,g])=>[JSON.parse(key)[0],...columns.map(c=>{const a=g.filter(r=>cell(r,col.value)===c);return a.length?stats(a)[k]:k==='n'?0:'—'}),stats(g)[k]]))
   return
  }
  const mix=mode==='mix',rates=mode==='rates'
  context.textContent=mix?'¿Qué peso tiene cada tipo y estrato en los negocios? Filtre la destinación para separar vivienda y comercio.':rates?'¿Qué segmentos combinan valor y rotación? Compare con otros barrios de características similares. Los días solo representan negocios cerrados.':'¿En qué barrios se repiten los cierres? Ordenados por número de negocios. Revise el rango de área y amoblamiento en Valor y rotación.'
  const dims=mix?[7,1,2]:rates?[0,1,7,2,11,8]:[0,1,7,2]
  const measures=['n','share','value','sum','area','rate','days','request',...(rates?['ref','delta','flags']:[]),'sample']
  table(mix?'Composición del portafolio colocado':rates?'Comparación por segmento':'Concentración de negocios',[...dims,...measures],groups(rows,dims).map(([key,g])=>{
   const s=stats(g),r=g[0]
   s.share=fmt(100*g.length/rows.length)+' %'
   s.sample=s.rates.length<3?'Muestra pequeña':g.filter(x=>valid(x[5])).length<3?'Revisar plazos':'Revisar comparables'
   if(rates){
    const same=data.filter(x=>[1,2,7,8,11].every(i=>x[i]===r[i])&&valid(x[9]))
    const peers=same.filter(x=>(!filters.get(6).value||cell(x,6)===filters.get(6).value)&&x[0]!==r[0]&&x[0]!=='Sin dato')
    const ok=dims.every(i=>!['Sin dato','Sin confirmar'].includes(r[i])||(i===2&&r[7]==='Comercio'))
    const ref=ok&&s.rates.length>=3&&peers.length>=3?med(peers.map(x=>x[9])):null
    s.ref=money(ref);s.delta=ref&&s.rates.length>=3?fmt(100*(med(s.rates)/ref-1))+' %':'—'
    const v=same.map(x=>x[9]).sort((a,b)=>a-b),h=Math.floor(v.length/2),lo=med(v.slice(0,h)),hi=med(v.slice(-h)),margin=1.5*(hi-lo)
    s.flags=ok&&v.length>=8&&margin>0?s.rates.filter(x=>x<lo-margin||x>hi+margin).length:'—'
    if(!ok)s.sample='Perfil incompleto'
   }
   return [...JSON.parse(key),...measures.map(k=>s[k])]
  }))
 }
 work.oninput=e=>{
  if(row.value===col.value)(e.target===row?col:row).value=Object.keys(names).find(k=>k!==row.value)
  render()
 }
 status.addEventListener('deals242',e=>{
  const {item,future,time}=e.detail
  if(future)return
  if(!item?.total){status.textContent='Cierres pendientes de consulta. Use Actualizar todo. La falta de datos no equivale a cero.';return}
  fields.replaceChildren();filters.clear();report=item;data=item.detail?.complete?item.detail.rows:[]
  for(const r of data)r[11]=band(r[4])
  for(const k of [7,1,0,2,11,8,6]){
   const values=[...new Set(data.map(r=>cell(r,k)))].sort(sort)
   filters.set(k,select(fields,names[k],[['','Todos'],...values.map(v=>[v,v])]))
  }
  const reset=document.createElement('button');reset.type='button';reset.textContent='Limpiar filtros'
  reset.onclick=()=>{for(const s of filters.values())s.value='';render()};fields.append(reset)
  status.textContent=(item.detail?.complete?data.length+(sale?' ventas propias confirmadas · '+item.detail.unconfirmed+' registros apartados':' entregas de arriendo'):'Detalle pendiente de conciliación')+' · Reportes Gerenciales · '+time+' Bogotá · Mes abierto provisional.'
  render()
 })
 function activate(b,save){
  mode=b.dataset.view242
  for(const t of tabs)t.setAttribute('aria-pressed',String(t===b))
  for(const a of root.querySelectorAll('nav a,[data-past242]')){const u=new URL(a.href);u.searchParams.set('tab242',mode);a.href=u}
  if(save){const u=new URL(location.href);u.searchParams.set('tab242',mode);history.replaceState(history.state,'',u)}
  render()
 }
 for(const b of tabs)b.onclick=()=>activate(b,true)
 activate(tabs.find(b=>b.dataset.view242===new URL(location.href).searchParams.get('tab242'))||tabs[0],false)
})()
