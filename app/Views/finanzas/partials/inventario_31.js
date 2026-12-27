// Una fila por referencia. Las tareas de los mixtos no están discriminadas por línea.
function inventoryLine(items,line){
 if(line==='all')return items
 const rent=line==='arriendo'
 return items.filter(r=>rent?r.rent:r.sale).map(r=>({...r,rent:rent&&r.rent,sale:!rent&&r.sale,
   queries:r.mode==='mixta'?null:r.queries}))
}
function pivot31(items,x,y){
 const rows=new Map(),cols=new Map()
 for(const item of items){
   const a=x(item),b=y(item)
   if(!rows.has(a))rows.set(a,new Map())
   const cells=rows.get(a)
   cells.set(b,(cells.get(b)||0)+1)
   cols.set(b,(cols.get(b)||0)+1)
 }
 return {rows,cols}
}
const lineNames31={arriendo:'Arriendos',venta:'Ventas',all:'Consolidado'}
const inventory31=document.getElementById('inventario'),params31=new URLSearchParams(location.search)
let line31=params31.get('line31')==='all'?'all':defaultLine31,mode='all'
let part31=/^[1-9]$/.test(params31.get('tab31'))?params31.get('tab31'):'1'
const lineBtns31=[...$('lines').querySelectorAll('button')],parts31=[...$('sections').querySelectorAll('button')]
const dims31={type:'Tipo',zone:'Barrio',stratum:'Estrato o uso',use:'Destinación',furnished:'Amoblamiento',mode:'Modalidad',route:'Ruta',area:'Área',age:'Vitrina',rooms:'Habitaciones',queries:'Consultas',stale:'Actualización',priceBand:'Rango de precio'}
for(const field of [$('rows'),$('columns')])for(const [key,name] of Object.entries(dims31))field.add(new Option(name,key))
$('columns').value='use'
function select31(save){
 for(const b of parts31)b.setAttribute('aria-pressed',String(b.dataset.part31===part31))
 for(const b of lineBtns31)b.setAttribute('aria-pressed',String(b.dataset.line31===line31))
 for(const el of inventory31.querySelectorAll('[data-panel31]'))el.hidden=el.dataset.panel31!==part31
 for(const id of ['filterbox','tabs','balance','summary'])$(id).hidden=part31==='7'||(part31==='1'&&id==='filterbox')
 if(save){
   const u=new URL(location.href)
   u.searchParams.set('tab31',part31)
   u.searchParams.set('line31',line31)
   if(line31!=='all')u.searchParams.set('line',line31)
   history.replaceState(history.state,'',u)
 }
}
for(const b of parts31)b.onclick=()=>{part31=b.dataset.part31;select31(true)}
for(const b of lineBtns31)b.onclick=()=>{
 if(line31===b.dataset.line31)return
 line31=b.dataset.line31;mode='all';$('price').selectedIndex=0
 select31(true);render()
}
const periodForm31=document.querySelector('.advisor-menu form')
periodForm31?.addEventListener('formdata',e=>{
 if(inventory31.hidden)return
 e.formData.set('tab31',part31);e.formData.set('line31',line31)
 if(line31!=='all')e.formData.set('line',line31)
})
select31(false)
function report31(rows,base,bandOf){
 const fresh=Number($('fresh').value),limit=Number($('limit').value)
 const pct=(n,d)=>d?(100*n/d).toLocaleString('es-CO',{maximumFractionDigits:1})+' %':'—'
 const count=fn=>rows.filter(fn).length
 const rates=new URL($('rates').href)
 rates.searchParams.set('line',line31==='venta'?'venta':'arriendo')
 $('rates').href=rates.href
 $('rates').textContent=line31==='all'?'Ver arriendos o ventas por estrato, área y m²':'Comparar '+lineNames31[line31].toLowerCase()+' por estrato, área y m²'
 $('filtercount').textContent=[...$('controls').querySelectorAll('select')].filter(el=>el.value).map(el=>el.value).join(' · ')
 tabs[0].firstChild.textContent=line31==='all'?'Consolidado':'Total de la línea'
 const recent=count(r=>r.stale!=null&&r.stale<fresh),old=count(r=>r.stale>=fresh)
 const yes=count(r=>r.queries>0),zero=count(r=>r.queries===0)
 function metrics(id,pairs){
   const grid=document.createElement('div');grid.className='cards'
   for(const [label,n] of pairs){
     const el=document.createElement('div'),v=document.createElement('b')
     el.className='card';v.textContent=fmt(n);el.append(label,v);grid.append(el)
   }
   $(id).replaceChildren(grid)
 }
 metrics('validity',[['Actualizadas hace menos de '+fresh+' días',recent],['Con '+fresh+' días o más desde la actualización',old],['Sin fecha verificable',rows.length-recent-old]])
 metrics('activity',[['Con consultas',yes],['Sin consultas registradas',zero],['Sin dato atribuible',rows.length-yes-zero]])
 const p=document.createElement('p')
 p.textContent='Con consultas entre las fichas medibles · '+pct(yes,yes+zero)+' ('+yes+' de '+(yes+zero)+'). Las tareas de mixtos sin línea se miden solo en Consolidado.'
 $('activity').append(p)
 const sales=line31==='venta',rent=line31==='arriendo'
 for(const id of ['useplan','rentplan','goals'])($(id).closest('details')||$(id)).hidden=sales
 if($('saleplan'))$('saleplan').closest('details').hidden=rent
 for(const id of ['saleqty','low','upper'])if($(id))$(id).closest('label').hidden=rent
 for(const id of ['commerce','high','gain'])$(id).closest('label').hidden=sales
 if(sales)$('outlook').textContent=strategy.plan?.sales?'Presupuesto de ventas · '+money(strategy.plan.sales):'Presupuesto de ventas pendiente para el período.'

 const mix=Number($('mixed').value),commerce=Number($('adshare').value)
 const evolution=$('evolution');evolution.replaceChildren()
 const caption=document.createElement('p')
 caption.textContent='Composición propuesta · '+lineNames31[line31]+'. Se usa la línea completa, sin filtros de ficha. Los porcentajes propuestos son editables.'
 evolution.append(caption)
 if(base.length){
   const t=document.createElement('table')
   for(const cells of [['Destinación','Al corte','Escenario','Brecha por cubrir (puntos)'],...Object.entries({Vivienda:100-mix-commerce,Comercio:commerce,Mixto:mix}).map(([name,goal])=>{
     const n=base.filter(r=>r.use===name).length
     return [name,pct(n,base.length),goal+' %', (goal-100*n/base.length).toLocaleString('es-CO',{maximumFractionDigits:1})]
   })]){
     const tr=t.insertRow()
     for(const cell of cells){const td=document.createElement(tr.rowIndex?'td':'th');td.textContent=cell;tr.append(td)}
   }
   const box=document.createElement('div');box.className='scroll';box.append(t);evolution.append(box)
 }
 const dim=k=>r=>{
   if(k==='area')return !(r.area>0)?'Sin área':r.area<50?'< 50 m²':r.area<80?'50 a < 80 m²':r.area<120?'80 a < 120 m²':'≥ 120 m²'
   if(k==='mode')return {arriendo:'Arriendo',venta:'Venta',mixta:'Arriendo y venta'}[r.mode]
   if(k==='stale')return r.stale==null?'Sin fecha':r.stale>=fresh?'Revisar':'Reciente'
   if(k==='age')return r.age==null?'Sin fecha':r.age>=limit?'≥ '+limit+' días':'< '+limit+' días'
   if(k==='queries')return r.queries>0?'Con consultas':r.queries===0?'Sin consultas':'Sin dato atribuible'
   if(k==='priceBand')return bandOf(r)
   return String(r[k]??'Sin dato')
 }
 const draw=()=>{
   const x=$('rows').value,y=$('columns').value,{rows:matrix,cols}=pivot31(rows,dim(x),dim(y))
   const box=$('pivot');box.replaceChildren()
   if(!rows.length){box.textContent='Sin fichas para esta selección.';return}
   const t=document.createElement('table'),scroll=document.createElement('div')
   scroll.className='scroll';scroll.append(t);box.append(scroll)
   const labels=[...cols.keys()].sort((a,b)=>a.localeCompare(b,'es',{numeric:true}))
   const row=(label,values,head=false)=>{
     const tr=t.insertRow()
     for(const [i,value] of [label,...values].entries()){
       const td=document.createElement(head||!i?'th':'td')
       td.textContent=head||!i?value:$('measure').value==='pct'?pct(value,rows.length):fmt(value)
       tr.append(td)
     }
   }
   row(dims31[x]+' / '+dims31[y],[...labels,'Total'],true)
   for(const [name,cells] of matrix)row(name,[...labels.map(k=>cells.get(k)||0),[...cells.values()].reduce((a,b)=>a+b,0)])
   row('Total',[...labels.map(k=>cols.get(k)),rows.length])
 }
 for(const field of [$('rows'),$('columns'),$('measure')])field.onchange=()=>{
   if($('rows').value===$('columns').value)(field===$('rows')?$('columns'):$('rows')).value=field.value==='type'?'use':'type'
   draw()
 }
 draw()
}
