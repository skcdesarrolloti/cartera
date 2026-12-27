function metric318(rows,k,total){
 const field=({old:'age',none:'queries',cv:'rate',out:'rate'})[k]||k
 const a=rows.map(r=>r[field]).filter(Number.isFinite).sort((a,b)=>a-b),n=a.length
 const stats=['rate','cv','out'].includes(k)?sampleStats31(a.map(rate=>({rate}))):null
 let v=null
 if(k==='n')v=rows.length
 else if(k==='pct')v=total?100*rows.length/total:null
 else if(n){
  if(stats)v=k==='cv'?stats.cv:k==='out'?stats.count:stats.median
  else if(['queries','none','old','ready'].includes(k))v=a.filter(x=>k==='none'?x===0:k==='old'?x>=180:x>0).length
  else v=(a[Math.floor((n-1)/2)]+a[Math.floor(n/2)])/2
 }
 return {v,n:['n','pct'].includes(k)?rows.length:n,field,stats}
}
function group318(rows,keys){
 const map=new Map()
 for(const r of rows){
  const key=keys.map(k=>r.labels[k]).join(' · ')
  if(!map.has(key))map.set(key,[])
  map.get(key).push(r)
 }
 return map
}
const axes318=['rows','row2318','columns','col2318'].map($)
const filters318=new Map(),measure318=$('measure')
let data318=[],line318='',csv318=[]
const help318={
 compare:'Cada fila muestra medianas y el CV de precios por m². Compare por barrio, tipo, estrato, área, destinación o amoblamiento. Oferta cuenta fichas y cierres cuenta negocios ejecutados, no necesariamente los mismos inmuebles. Los valores son nominales. Un grupo con pocos casos solo orienta. El guion indica falta de información.',
 n:'Una ficha por referencia dentro de la selección.',
 pct:'Fichas de la celda divididas por todas las fichas filtradas.',
 amount:'Valor central del canon mensual en arriendo o del precio pedido en venta. Solo valores positivos.',
 rate:'Mediana de los valores individuales por m². Excluye área sin validar, precio ausente y uso o amoblamiento sin confirmar.',
 cv:'Desviación estándar poblacional dividida por el promedio por m², en porcentaje. Requiere dos valores. Mide dispersión, no probabilidad de acierto.',
 out:'Con cuatro o más valores por m², cuenta los que quedan a más de 1,5 rangos intercuartílicos de los cuartiles. Cada total usa sus propios límites. Revise los comparables antes de ajustar.',
 age:'Valor central de los días en vitrina conocidos, incluidos los de hoy.',
 old:'Número de fichas con al menos 180 días en vitrina.',
 area:'Valor central de las áreas positivas sin alerta de revisión.',
 queries:'Fichas con una o más consultas registradas. Los mixtos sin desglose solo se evalúan en Consolidado.',
 none:'Solo fichas con cero consultas comprobadas. No equivale al diagnóstico del 3.1.6, que también exige cero cotizaciones.',
 ready:'Fichas confirmadas para cotizar en la línea al corte. Sin cruce vigente se muestra un guion.'
}
function prepare318(r){
 const known=x=>Number.isFinite(x)&&x>=0?x:null
 const area=r.area>0&&!r.areaReview?+r.area:null
 const price=line31==='all'?null:line31==='venta'?r.price:r.canon
 const amount=price>0?+price:null
 const rate=area&&amount&&r.use!=='Sin confirmar'&&r.furnished!=='Sin confirmar'?amount/area:null
 const live=strategy.referenceDate===(mixConfig31.preview?mixConfig31.date:mixConfig31.cut)&&strategy.publicNow?.[r.ref]
 const status=live&&line31!=='all'?quote31(live,line31)[0]:'check'
 const labels={},missing='Sin dato'
 for(const k of Object.keys(dims31))labels[k]=String(r[k]?.name??r[k]??'').trim()||missing
 const band=(x,edges,names)=>known(x)==null?missing:names[edges.filter(t=>x>=t).length]
 labels.area=band(area,[50,80,120],['<50 m²','50 a <80 m²','80 a <120 m²','≥120 m²'])
 labels.age=band(r.age,[31,61,91,180],['0–30 días','31–60 días','61–90 días','91–179 días','≥180 días'])
 labels.stale=band(r.stale,[31,61,91],['0–30 días','31–60 días','61–90 días','≥91 días'])
 labels.queries=band(r.queries,[1,2,5],['0','1','2–4','5 o más'])
 labels.priceBand=line31==='venta'?band(amount,[200e6,400e6,800e6],['<200 millones','200 a <400 millones','400 a <800 millones','≥800 millones']):band(amount,[2e6,3e6,4e6],['<2 millones','2 a <3 millones','3 a <4 millones','≥4 millones'])
 labels.ready=({on:'Cotizable',off:'Bloqueado'})[status]||'Por confirmar'
 return {labels,amount,rate,area,age:known(r.age),queries:known(r.queries),ready:status==='on'?1:status==='off'?0:null,code:strategy.codesByRef?.[r.ref]}
}
function node318(tag,label){
 const el=document.createElement(tag)
 if(label!=null)el.textContent=label
 return el
}
function format318(v,k){
 if(v==null)return '—'
 return ['rate','amount'].includes(k)?money(Math.round(v)):v.toLocaleString('es-CO',{maximumFractionDigits:2})+(['pct','cv'].includes(k)?' %':'')
}
function detail318(rows,m,title,k){
 $('title318').textContent=title+' · '+measure318.selectedOptions[0].textContent
 $('info318').textContent=rows.length+' fichas · '+m.n+' medibles · '+(rows.length-m.n)+' sin dato · Resultado '+format318(m.v,k)
 const table=node318('table'),head=table.createTHead().insertRow(),body=table.createTBody()
 for(const t of ['Código','Barrio','Tipo','Modalidad',({age:'Días',rate:'COP/m²',amount:'COP',queries:'Consultas',area:'m²',ready:'Disponibilidad'})[m.field]||'Ficha'])head.append(node318('th',t))
 for(const r of rows){
  const tr=body.insertRow(),v=r[m.field]
  const value=k==='ready'?r.labels.ready:['n','pct'].includes(k)?'Incluida':format318(v,m.field)+(m.stats?.odd(v)?' · Atípico':'')
  for(const t of [r.code?'#'+r.code:'—',r.labels.zone,r.labels.type,r.labels.mode,value])tr.insertCell().textContent=t
 }
 $('list318').replaceChildren(table)
 $('detail318').showModal()
 $('list318').scrollTop=0
}
function draw318(){
 const box=$('pivot'),status=$('status318'),k=measure318.value
 box.replaceChildren()
 $('export318').disabled=true
 $('help318').textContent=help318[k]+(['cv','out'].includes(k)?' '+help318.rate:'')
 const active=[...filters318].filter(([,s])=>s.size)
 $('count318').textContent='('+active.length+')'
 $('applied318').textContent=active.map(([key,s])=>dims31[key]+' · '+[...s].join(', ')).join(' / ')
 const rows=data318.filter(r=>active.every(([key,s])=>s.has(r.labels[key])))
 const keys=axes318.map(a=>a.value),x=keys.slice(0,2).filter(Boolean),y=keys.slice(2).filter(Boolean)
 if(new Set([...x,...y]).size!==x.length+y.length){status.textContent='Elija características distintas para cada eje.';return}
 if(k==='compare'){compare318(rows,[...x,...y],active);return}
 if(!rows.length){status.textContent=data318.length?'No hay fichas con estos filtros.':'Sin inventario disponible para este corte.';return}
 const groups=group318(rows,x),cols=group318(rows,y)
 const sorted=map=>[...map.keys()].sort((a,b)=>a.localeCompare(b,'es',{numeric:true}))
 if(groups.size*cols.size>5000){status.textContent='El cruce es muy amplio. Filtre barrios o retire una característica.';return}
 status.textContent=fmt(rows.length)+' de '+fmt(data318.length)+' fichas · '+metric318(rows,k,rows.length).n+' medibles. Pulse una cifra para ver los códigos.'
 const table=node318('table'),head=table.createTHead().insertRow(),body=table.createTBody(),foot=table.createTFoot()
 const names=keys=>keys.map(key=>dims31[key]).join(' · ')
 const cs=sorted(cols)
 csv318=[[names(x)+' / '+names(y),...cs,'Total']]
 for(const label of csv318[0])head.append(node318('th',label))
 function row(name,items,isTotal){
  const tr=(isTotal?foot:body).insertRow(),cells=isTotal?cols:group318(items,y),line=[name]
  tr.insertCell().textContent=name
  function cell(col,list){
   const td=tr.insertCell(),m=metric318(list,k,rows.length),label=format318(m.v,k)
   line.push(m.v==null?'':String(+m.v.toFixed(3)).replace('.',','))
   if(!list.length){td.textContent=label;return}
   const b=node318('button',label)
   b.className='cell318';b.type='button';b.title='Ver '+list.length+' fichas · '+m.n+' medibles'
   b.onclick=()=>detail318(list,m,name+' / '+col,k)
   td.append(b)
  }
  for(const col of cs)cell(col,cells.get(col)||[])
  cell('Total',items);csv318.push(line)
 }
 for(const name of sorted(groups))row(name,groups.get(name),false)
 row('Total',rows,true)
 const scroll=node318('div');scroll.className='scroll';scroll.append(table);box.append(scroll)
 $('export318').disabled=false
}

function page318(id){
 for(const el of $('view318').querySelectorAll('[data-page318]'))el.hidden=el.dataset.page318!==id
 for(const b of $('nav318').children)b.setAttribute('aria-pressed',String(b.dataset.tab318===id))
}
for(const b of $('nav318').children)b.onclick=()=>page318(b.dataset.tab318)
page318('2')
function clear318(){
 filters318.clear();$('choices318').replaceChildren();$('add318').value=''
}
function set318(keys=['type','','stratum',''],metric='n'){
 clear318()
 axes318.forEach((a,i)=>a.value=keys[i])
 measure318.value=metric
 page318('2');draw318()
}
$('add318').onchange=e=>{
 const key=e.target.value;e.target.value=''
 if(!key||filters318.has(key))return
 const values=new Set(),group=node318('fieldset'),list=node318('div')
 filters318.set(key,values)
 group.append(node318('legend',dims31[key]))
 list.className='choices318'
 for(const v of [...new Set(data318.map(r=>r.labels[key]))].sort((a,b)=>a.localeCompare(b,'es',{numeric:true}))){
  const l=node318('label'),c=node318('input')
  c.type='checkbox';c.onchange=()=>{if(c.checked)values.add(v);else values.delete(v);draw318()}
  l.append(c,' '+v);list.append(l)
 }
 group.append(list);$('choices318').append(group)
}
$('clear318').onclick=()=>{clear318();draw318()}
$('reset318').onclick=()=>set318()
$('flip318').onclick=()=>{
 const keys=axes318.map(a=>a.value)
 axes318.forEach((a,i)=>a.value=keys[(i+2)%4]);draw318()
}
for(const a of [...axes318,measure318])a.onchange=draw318
$('export318').onclick=()=>{
 const quote=s=>'"'+(/^\s*[=+@-]/.test(s)?"'":'')+s.replaceAll('"','""')+'"'
 const csv=csv318.map(row=>row.map(quote).join(';')).join('\r\n')
 const a=node318('a')
 a.href=URL.createObjectURL(new Blob(['\ufeff',csv],{type:'text/csv;charset=utf-8'}))
 a.download=['inventario',line31,mixConfig31.preview?mixConfig31.date:mixConfig31.cut,measure318.value].join('-')+'.csv'
 a.click();setTimeout(()=>URL.revokeObjectURL(a.href),2000)
}
function open318(){
 if(line318===line31)return
 line318=line31
 const all=line31==='all',ref=mixConfig31.preview
 data318=inventoryLine((ref?planningStock:catalog)||[],line31).map(prepare318)
 $('source318').textContent=lineNames31[line31]+' · '+(ref?'Referencia de planeación al '+mixConfig31.date+' · Sin cierre de 2027':mixConfig31.cut?'Corte al '+mixConfig31.cut:'Sin corte')+(all?' · Seleccione una línea para precios y disponibilidad.':'')+' Al cambiar de línea se restablece la consulta.'
 const dims={...dims31,stale:'Días desde edición',ready:'Disponibilidad'}
 if(all){delete dims.priceBand;delete dims.ready}
 for(const [i,a] of [...axes318,$('add318')].entries()){
  a.replaceChildren()
  if(i%2||i===4)a.add(new Option(i===4?'Elegir característica':'Ninguna',''))
  for(const [key,name] of Object.entries(dims))a.add(new Option(name,key))
 }
 for(const o of measure318.options)o.disabled=all&&['compare','rate','amount','cv','out','ready'].includes(o.value)
 $('presets318').replaceChildren()
 function preset(name,keys,k){
  const b=node318('button',name);b.type='button';b.onclick=()=>set318(keys,k);$('presets318').append(b)
 }
 preset('¿Dónde se concentra la oferta?',['zone','type','stratum','furnished'],'n')
 preset('¿Qué lleva 180 días o más?',['zone','','type',''],'old')
 preset('¿Qué no recibe consultas?',['type','','age',''],'none')
 if(!all){
  const compare=node318('button','Apartamentos de estrato 5 · Oferta y cierres 2025–2026')
  compare.type='button'
  compare.onclick=()=>{
   clear318()
   for(const [key,val] of [['type','Apartamento'],['stratum','5']]){
    const select=$('add318');select.value=key;select.dispatchEvent(new Event('change'))
    filters318.get(key).add(val)
    for(const c of $('choices318').lastElementChild.querySelectorAll('input'))c.checked=c.parentElement.textContent.trim()===val
   }
   axes318.forEach((a,i)=>a.value=['zone','','area',''][i])
   measure318.value='compare';page318('2');draw318()
  }
  $('presets318').append(compare)
  preset('¿Cómo varía el m² por área y uso?',['type','use','area',''],'rate')
  preset('¿Dónde podemos cotizar?',['zone','','type',''],'ready')
 }
 set318()
}

const comparisons318=new Map()
function key318(v){
 return String(v).trim().normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/\s+/g,' ')
}
function historic318([zone,type,stratum,amount,area,age,month,use,furnished,rate]){
 const labels={zone,type,stratum,use,furnished,area:prepare318({area}).labels.area}
 for(const key of Object.keys(labels)){
  const match=data318.find(r=>key318(r.labels[key])===key318(labels[key]))
  if(match)labels[key]=match.labels[key]
 }
 return {labels,amount,area,age,month,rate:area&&amount?(rate||amount/area):null}
}
async function compare318(rows,keys,active){
 const box=$('pivot'),status=$('status318'),line=line31
 const supported=['zone','type','stratum','area','use','furnished']
 const unsupported=[...new Set([...keys,...active.map(([k])=>k)])].filter(k=>!supported.includes(k))
 if(unsupported.length){status.textContent='Retire los campos sin equivalente al cierre · '+unsupported.map(k=>dims31[k]).join(', ');return}
 if(!comparisons318.has(line)){
  status.textContent='Consultando los negocios cerrados de ambos años…'
  const url=new URL(location.href)
  url.search=new URLSearchParams({view:'markets',focus:'inventory',line,year:'2026',month:'0',compare318:'1'})
  comparisons318.set(line,fetch(url,{cache:'no-store'}).then(r=>r.ok?r.json():null).catch(()=>null))
  await comparisons318.get(line)
  if(line===line31&&measure318.value==='compare')draw318()
  return
 }
 const req=comparisons318.get(line)
 const result=await req
 if(req!==comparisons318.get(line)||line!==line31||measure318.value!=='compare'||box.childElementCount)return
 if(!result?.through||!Object.keys(result.years||{}).length){
  comparisons318.delete(line)
  status.textContent='Cierres pendientes de consulta. '
  const retry=node318('button','Reintentar');retry.type='button';retry.onclick=draw318;status.append(retry);return
 }
 const periods=['Oferta','2025','2026'],sets=[rows],notes=[]
 for(const y of periods.slice(1)){
  const source=result.years[y]
  if(!source?.complete)notes.push(y+(source?' parcial':' sin datos'))
  const furnishingFilter=active.some(([k])=>k==='furnished')
  if(source&&source.rows.length&&(furnishingFilter||keys.includes('furnished'))&&source.rows.every(d=>d[8]==='Sin confirmar')){
   notes.push(y+' sin amoblamiento confirmado')
   if(furnishingFilter){sets.push(null);continue}
  }
  sets.push(source?source.rows.map(historic318).filter(r=>active.every(([k,s])=>s.has(r.labels[k]))):null)
 }
 const groups=sets.map(a=>group318(a||[],keys))
 const names=[...new Set(groups.flatMap(g=>[...g.keys()]))].sort((a,b)=>a.localeCompare(b,'es',{numeric:true}))
 status.textContent='Oferta al corte y cierres de enero a '+['','enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'][result.through]+' de cada año · '+sets.map((a,i)=>periods[i]+' '+(a?.length??'—')).join(' · ')+(notes.length?' · '+notes.join(' · '):'')+'. El tiempo de la oferta sigue corriendo. En cierres mide días desde publicación hasta ejecución.'
 const unknown=sets.slice(1).reduce((n,list)=>n+(list?.filter(r=>r.labels.furnished==='Sin confirmar').length||0),0)
 if(unknown)status.textContent+=' '+unknown+' cierres sin amoblamiento confirmado. Evite atribuir la diferencia de precio al mobiliario.'
 const head=[keys.map(k=>dims31[k]).join(' / '),'Base','Cantidad','Área m²',line==='venta'?'Precio COP':'Canon COP','Con $/m²','COP/m²','CV %','Con días','Días']
 const table=node318('table'),tr=table.createTHead().insertRow(),body=table.createTBody()
 for(const h of head)tr.append(node318('th',h))
 csv318=[head]
 function add(name,a,i){
  const row=body.insertRow(),cells=[name,periods[i]]
  if(a){
   const rate=metric318(a,'rate'),days=metric318(a,'age')
   cells.push(a.length,metric318(a,'area').v,metric318(a,'amount').v,rate.n,rate.v,rate.stats.cv,days.n,days.v)
  }else cells.push(...Array(8).fill(null))
  csv318.push(cells.map(v=>v==null?'':typeof v==='number'?String(+v.toFixed(2)).replace('.',','):v))
  cells.forEach((v,j)=>{
   const cell=row.insertCell()
   if(j===2&&i===0&&a.length){
    const b=node318('button',v);b.type='button';b.className='cell318';b.onclick=()=>detail318(a,metric318(a,'rate'),name,'rate');cell.append(b)
   }else cell.textContent=j<2?v:format318(v,({4:'amount',6:'rate',7:'cv'})[j])
  })
 }
 for(let i=0;i<3;i++)add('Total',sets[i],i)
 for(const name of names)groups.forEach((g,i)=>add(name,g.get(name)??(sets[i]&&(!i||(result.years[periods[i]].complete&&!(keys.includes('furnished')&&sets[i].some(r=>r.labels.furnished==='Sin confirmar'))))?[]:null),i))
 const scroll=node318('div');scroll.className='scroll';scroll.append(table);box.replaceChildren(scroll)
 $('export318').disabled=false
}
