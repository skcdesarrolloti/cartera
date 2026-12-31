(()=>{
 const el=id=>document.getElementById(id), dialog=el('competition-scope')
 const firms=['Asesorar','Grupo Arenas','Inmobiliaria Cartagena Ltda.','Segrera Mutis','Vélez Palomino','Araújo & Segovia','B&G Inmobiliarios','Saher','Brisas del Mar','Ortega Ortega y Asociados','Habitar Caribe','Inmobiliaria Viviendas','Cartagena Inmuebles SAS','Bustamante','OG Realty Partners','Díaz Castro']
 const aliases=new Map(Object.entries({
   'Blasdelezo':'Blas De Lezo','4 Vientos':'Cuatro Vientos','Escallonvilla':'Escallon Villa',
   'Av Pedro De Heredia':'Avenida Pedro De Heredia','Avenida Pedro Heredia':'Avenida Pedro De Heredia',
   'Manzanilllo Del Mar':'Manzanillo Del Mar','Boquilla':'La Boquilla','Espinal':'El Espinal',
   'Pasacaballo':'Pasacaballos','La Concepcion (Cartagena)':'La Concepcion','Santa Lucia (Cartagena)':'Santa Lucia',
   'Daniel Lemetre':'Daniel Lemaitre','Variante Mamonla Gambote':'Variante Mamonal Gambote',
   'Recreo':'El Recreo','Plazuela':'La Plazuela','Rodeo':'El Rodeo','Delicias':'Las Delicias'
 }))
 const unresolved=new Set(['Sin Precisar','Por conciliar','Arjona; Bolivar','Clemencia','Santa Marta','Santa Rosa','Santa Rosa De Lima','Ambere','El Cobrero','Manga Y Pie De La Popa','Norte','Sur','Norte Cartagena'])
 const district41=name=>unresolved.has(name)?'Ubicación por validar':(aliases.get(name)||name)
 window.districtSKC41=district41
 const cut=el('cut41'),zone=el('zone41'),type=el('type41'),firm=el('firm41'),table=el('table41')
 let cuts=[],tab=1,op=new URLSearchParams(location.search).get('line')==='venta'?1:0,loading=false
 const line=()=>op?'Venta':'Arriendo', date=x=>x.split('-').reverse().join('/')
 const fmt=n=>n.toLocaleString('es-CO'),pct=n=>n.toLocaleString('es-CO',{maximumFractionDigits:2})+' %'
 const group=(rows,index)=>{
   const map=new Map()
   for(const row of rows){
     if(!map.has(row[index]))map.set(row[index],[])
     map.get(row[index]).push(row)
   }
   return map
 }
 function options(sel,items,first){
   const old=sel.value
   sel.replaceChildren(...(first?[new Option(first,'')]:[]),...items.map(([key,name])=>new Option(name,key)))
   if([...sel.options].some(x=>x.value===old))sel.value=old
 }
 const text=(value,note)=>{
   const node=document.createElement('span')
   node.textContent=value
   if(note){const small=document.createElement('small');small.textContent=note;node.append(small)}
   return node
 }
 function row(section,items){
   const tr=section.insertRow()
   for(const item of items){
     const cell=document.createElement(section.tagName==='THEAD'?'th':'td')
     cell.append(item);tr.append(cell)
   }
 }
 function price(rows){
   const v=rows.filter(r=>r[6]>0&&r[7]>0).map(r=>r[6]/r[7]).sort((a,b)=>a-b)
   const n=v.length,k=n===0?0:n<3?1:n<5?2:3
   const badge=text(['Sin dato','Escasa','Limitada','Mayor base'][k])
   badge.className='light41 l'+k
   return [n?'$ '+fmt(Math.round((v[Math.floor(n/2)]+v[Math.floor((n-1)/2)])/2)):'—',fmt(n),badge]
 }
 const priority=el('priority41'),gaps=el('gaps41')
 gaps.onclick=()=>{gaps.setAttribute('aria-pressed',String(gaps.getAttribute('aria-pressed')!=='true'));render()}
 function diagnosis(p,sorted){
   const valid=sorted.filter(x=>x.r[6]>0).map(x=>x.r)
   const firmsN=new Set(valid.map(r=>r[0])).size
   const below=valid.filter(r=>r[6]<p.low).at(-1),above=valid.find(r=>p.high!=null&&r[6]>=p.high)
   const pending=sorted.length-valid.length
   let label='Validar en campo'
   if(!valid.length)label=pending?'Confirmar precio':'Explorar oferta local'
   else if(below&&above)label='Explorar segmento intermedio'
   else if(below)label='Revisar opción más económica'
   else if(valid.length>=5&&firmsN>=2)label='Revisar presupuesto'
   const notes=[]
   if(below)notes.push('Por debajo '+money(below[6]))
   if(above)notes.push('Desde '+money(above[6])+' (+'+money(above[6]-p.high)+')')
   if(valid.length)notes.push('Precios '+valid.length+' · Firmas '+firmsN)
   if(pending)notes.push('Sin precio '+pending)
   return text(label,notes.join(' · '))
 }
 let report=null,pending=false,autoPriority47=false
 const norm=v=>String(v).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f\s]/g,'')
 const money=v=>'$'+fmt(Number(v))
 const band=p=>p.high==null?'Desde '+money(p.low):(p.low?money(p.low)+' a ':'')+'menos de '+money(p.high)
 async function loadNeeds(){
   if(pending)return
   pending=true
   try{
     const inline=el('needsData41')
     if(inline)report=JSON.parse(inline.textContent)
     else{
       const url=new URL(location.href)
       const params=new URLSearchParams({view:'markets',needs41:'1'})
       for(const [key,val] of url.searchParams){
         if(['year','month','periodo','line'].includes(key)||key.startsWith('projection['))params.append(key,val)
       }
       url.search=params.toString()
       for(let i=0;i<18;i++){
         const res=await fetch(url,{cache:'no-store'})
         if(!res.ok)throw Error()
         const data=await res.json()
         if(!data.step){report=data;break}
         if(needsTabs47.includes(tab))el('summary41').textContent='Consultando el 3.2 · Etapa '+data.step+'…'
       }
     }
     if(!Array.isArray(report?.rows))throw Error()
     if(needsTabs47.includes(tab))render()
   }catch{
     report=null
     if(needsTabs47.includes(tab))el('summary41').textContent='No se pudo consultar el 3.2. Vuelva a elegir Necesidades de captación para reintentar.'
   }finally{pending=false}
 }
 const historyBtn=el('rentHistory41')
 let historyData=null,reading=false
 const med=values=>{
   const a=values.map(Number).sort((x,y)=>x-y),i=Math.floor(a.length/2)
   return a.length?(a[i]+a[Math.floor((a.length-1)/2)])/2:null
 }
 const areaLabel=n=>n?n.toLocaleString('es-CO',{maximumFractionDigits:2})+' m²':'Sin área'
 const historicMode=()=>tab===5&&!op&&historyBtn.getAttribute('aria-pressed')==='true'
 historyBtn.onclick=()=>{
   historyBtn.setAttribute('aria-pressed',String(!historicMode()))
   if(historicMode())gaps.setAttribute('aria-pressed','true')
   render()
 }
 async function readHistory(){
   if(reading)return
   reading=true
   try{
     const res=await fetch(location.pathname+'?view=markets&focus=inventory&line=arriendo&year=2026&month=0&compare318=1&prior41=1',{cache:'no-store'})
     if(!res.ok)throw Error()
     const result=await res.json()
     if(!result.through||!Object.keys(result.years||{}).length)throw Error()
     historyData=result
     if(historicMode())render()
   }catch{
     if(historicMode()){
       historyBtn.setAttribute('aria-pressed','false')
       el('hint41').textContent='Cierres pendientes. Seleccione Colocaciones SuCasa para reintentar.'
     }
   }finally{reading=false}
 }
 function historicGaps(items){
   const hint=el('hint41')
   if(!historyData){hint.textContent='Consultando los contratos de arriendo ejecutados en 2025 y 2026…';readHistory();return}
   const years=[2025,2026],data=historyData.years
   const complete=years.every(y=>data[y]?.complete)
   hint.textContent=years.map(y=>y+' · '+(data[y]?'enero a '+new Intl.DateTimeFormat('es-CO',{month:'long'}).format(new Date(y,(data[y].through||historyData.through)-1,1))+(data[y].complete?'':' (parcial)'):'sin datos')).join(' / ')+'. Área de referencia ±20 %. Cada año muestra contratos comparables y mediana del canon. Abra el detalle para revisar las exclusiones.'
   row(table.createTHead(),['Barrio y tipo','Estrato o uso','Canon del 3.2','Cupos','Área de referencia',...years.map(String),'Lectura','Contratos'])
   const body=table.createTBody()
   for(const {p,sorted} of items){
     const area=med(p.areas||[])
     const match=x=>norm(x[0])===norm(p.zone)&&norm(x[1])===norm(p.type)
     const same=x=>norm(x[2])===norm(p.stratum)||norm(p.stratum)==='comercial'&&norm(x[7])==='comercial'&&['sindato','comercial'].includes(norm(x[2]))
     const reason=x=>!same(x)?'Otro estrato o uso':!area||!x[4]?'Falta área':x[4]<area*.8||x[4]>area*1.2?'Otra área':!x[3]?'Sin canon':null
     const detail=document.createElement('details'),head=document.createElement('summary')
     detail.append(head)
     const contracts=[],cells=[],annual=[]
     let qty=0,recent=0
     const other=[]
     for(const y of years){
       const base=(data[y]?.rows||[]).filter(match)
       const valid=base.filter(x=>!reason(x))
       other.push(...base.filter(x=>same(x)&&x[4]&&x[3]>0&&x[3]>=p.low&&(p.high==null||x[3]<p.high)&&reason(x)))
       contracts.push(...valid)
       annual.push(valid.map(x=>['contract','Arriendo','',x[0],x[1],'',x[3],x[4],{level:x[2],origin47:'Contrato SuCasa · '+x[6]+'/'+y}]))
       if(y===2026)recent=valid.length
       cells.push(data[y]?text(String(valid.length),valid.length?money(Math.round(med(valid.map(x=>x[3])))):'—'):'—')
       qty+=base.length
       for(const x of base){
         const item=document.createElement('p')
         item.textContent=[y+'/'+String(x[6]).padStart(2,'0'),x[2],areaLabel(x[4]),x[3]?money(x[3]):'—',reason(x)||(x[3]<p.low?'Inferior':p.high!=null&&x[3]>=p.high?'Superior':'En rango')].join(' · ')
         detail.append(item)
       }
     }
     head.textContent='Ver '+qty
     const inRange=contracts.filter(x=>x[3]>=p.low&&(p.high==null||x[3]<p.high))
     const high=contracts.filter(x=>p.high!=null&&x[3]>=p.high)
     let action='Validar en campo'
     if(!complete)action='Datos parciales'
     else if(!area)action='Validar área'
     else if(inRange.length)action='Captar en rango'
     else if(other.length)action='Explorar otra área'
     else if(contracts.length>=3&&recent&&high.length===contracts.length)action='Revisar al alza'
     else if(contracts.length&&contracts.every(x=>x[3]<p.low))action='Explorar menor canon'
     else if(!contracts.length)action='Sin comparables'
     const note=(contracts.length?inRange.length+' en rango de '+contracts.length:'Sin base comparable')+(other.length?' · En presupuesto a '+[...new Set(other.map(x=>areaLabel(x[4])))].join(', '):'')
     row(body,[text(p.zone,p.type),String(p.stratum),band(p),String(p[priority.value]),text(areaLabel(area),(p.areas||[]).length+' de '+p.ads+' fichas'),...cells,text(action,note),qty?detail:'—'])
     const tr=body.rows[body.rows.length-1]
     annual.forEach((samples,i)=>{
       if(samples.length)inventory41(tr,samples,'Contratos comparables · '+years[i],5+i)
     })
     if(sorted.length)inventory41(tr,sorted.map(x=>x.r),'Anuncios del mismo barrio y tipo',0,'Ver competencia')
   }
   if(!items.length)row(body,['Sin cupos para esta selección.'])
   table.parentElement.scrollTop=0
 }
 function cross(current,data,stock){
   const hint=el('hint41'),summary=el('summary41')
   table.replaceChildren()
   hint.textContent='Los cupos son necesidades de SuCasa. Las referencias son anuncios de terceros. Abra el detalle para consultar firma, código y precio. El estrato o uso sigue por confirmar.'
   if(!report){
     summary.textContent='Consultando los perfiles del 3.2…'
     loadNeeds();return
   }
   if(tab===12&&autoPriority47){
     const hasFirst=report.rows.some(p=>p.op===line().toLowerCase()&&p.first>0)
     priority.value=hasFirst?'first':'check'
     autoPriority47=false
   }
   const field=priority.value
   const all=report.rows.filter(p=>p.op===line().toLowerCase()&&p[field]>0)
   for(const [sel,k] of [[zone,'zone'],[type,'type']]){
     const keys=[...new Set(all.map(p=>p[k]))].sort((a,b)=>a.localeCompare(b,'es'))
     options(sel,keys.map(k=>[k,k]),'Todos')
   }
   const profiles=all.filter(p=>(!zone.value||p.zone===zone.value)&&(!type.value||p.type===type.value))
   const period=(report.month?'Mes '+report.month:'Año')+' '+report.year
   const context='3.2 · '+period+' · '+line()+' · Publicaciones del '+date(current.date)
   if(!profiles.length){
     summary.textContent=context+' · '+(!report.available?'Sin base de perfiles estimables.':(zone.value||type.value)?'Sin perfiles para estos filtros.':'Sin cupos en esta categoría. Revise la otra opción de Necesidad del 3.2.')
     return
   }
   const pool=data.filter(r=>r[3]!=='Ubicación por validar')
   const matches=new Set(),companies=new Set()
   let total=0,found=0,covered=0
   const list=profiles.map(p=>{
     const nearby=pool.filter(r=>norm(r[3])===norm(p.zone)&&norm(r[4])===norm(p.type))
     const status=r=>!r[6]?2:r[6]>=p.low&&(p.high==null||r[6]<p.high)?3:1
     const sorted=nearby.map(r=>({r,s:status(r)})).sort((a,b)=>b.s-a.s||a.r[6]-b.r[6])
     const good=sorted.filter(x=>x.s===3)
     total+=p[field]
     if(good.length){found++;covered+=p[field]}
     good.forEach(({r})=>{matches.add(r);companies.add(r[0])})
     return {p,sorted,n:good.length,level:sorted[0]?.s||0}
   })
   summary.textContent=context+' · '+found+' de '+profiles.length+' perfiles con coincidencia · '+covered+' de '+total+' cupos pertenecen a esos perfiles · '+matches.size+(matches.size===1?' referencia en ':' referencias en ')+companies.size+(companies.size===1?' firma.':' firmas.')
   if(report.base)hint.textContent='Base del 3.2 · '+(report.month?'Mes '+report.month:'Meses 1 a '+report.end)+' de '+report.base+(report.stock?' · Inventario al '+report.stock:'')+'. '+hint.textContent
   prospects47(list,stock,current,summary,hint,tab===12)
   if(tab===12)return
   const only=gaps.getAttribute('aria-pressed')==='true'
   if(only){
     summary.textContent=context+' · Sin coincidencia en la muestra · '+(profiles.length-found)+' perfiles · '+(total-covered)+' cupos'
     hint.textContent='Se compara con el límite superior excluido. El importe entre paréntesis es la diferencia frente a ese límite. Revise área, estrato, administración y amoblamiento antes de cambiar el presupuesto.'
   }
   if(only&&historicMode()){historicGaps(list.filter(x=>!x.n));return}
   const skc=stock.stock?.filter(r=>r[1]===line())
   hint.textContent+=' SuCasa '+(skc?date(stock.day):'sin dato')+' · Cotizables y renovables por barrio, tipo, precio y estrato numérico cuando aplica. Verifique el uso. El semáforo externo también revisa estrato o uso.'
   row(table.createTHead(),['Barrio y tipo','Estrato o uso',op?'Precio de venta':'Canon mensual','Cupos','Cotizables','Renovar','Validar SuCasa',...(only?[op?'Diagnóstico y precios de referencia':'Diagnóstico y cánones de referencia']:['En rango','Señal']),'Inmobiliarias y avisos'])
   const body=table.createTBody()
   const labels=['Sin observar','Fuera de rango','Sin precio','En rango']
   for(const {p,sorted,n,level,own,light,ext} of list.sort((a,b)=>b.level-a.level||b.p[field]-a.p[field]||b.n-a.n)){
     if(only&&n)continue
     const badge=signal47(light,labels[level])
     const external=sorted.map(({r,s})=>{
       const fit=ext.external.includes(r)?signals47[3]:ext.partial.includes(r)?signals47[2]:ext.alternative.includes(r)?signals47[4]:s===3?'Revisar estrato o uso':labels[s]
       return [...r.slice(0,8),{...r[8],origin47:firms[r[0]]+' · '+fit}]
     })
     const g=own
     row(body,[text(p.zone,p.type),String(p.stratum??'Pendiente'),band(p),String(p[field]),...[g.ready,g.renew,g.pending].map(a=>skc?fmt(a.length):'Sin dato'),...(only?[diagnosis(p,sorted)]:[String(n),badge]),fmt(sorted.length)])
     show47(body,[...detail47(g),...external])
   }
   table.parentElement.scrollTop=0
 }
 function outbound(label,url){
   const a=document.createElement('a')
   a.textContent=label;a.href=url;a.target='_blank';a.rel='noopener noreferrer'
   return a
 }
 function property41(r){
   const [,mode,code,place,kind,url,amount,area,m={}]=r
   const card=document.createElement('article')
   card.className='property41'
   const title=document.createElement('strong')
   title.textContent=((m.origin47||firms[r[0]]||'SuCasa')+' · ')+kind+' · '+place+(code?' · #'+code:'')
   if(studioConflict47(r))card.append(text('Revisar tipo · El enlace indica apartaestudio.'))
   const value=amount?money(amount)+(mode==='Arriendo'?' al mes':''):'Precio por confirmar'
   if(m.rotation)card.append(text(m.rotation))
   card.append(title,text(value+(amount&&area?' · '+money(Math.round(amount/area))+'/m²':'')))
   if(!(amount>0&&area>0))card.append(text('','Fuera del cálculo por m² · '+[!(amount>0)&&'sin precio',!(area>0)&&(m.terrainView?'sin terreno declarado':'sin área base')].filter(Boolean).join(' y ')))
   const fields=[['Área'+(m.basis?' '+m.basis.toLowerCase():''),area?areaLabel(area):null],
     ['Habitaciones',m.hab],['Baños',m.bath],['Parqueaderos',m.park],['Estrato',m.level],['Piso',m.floor],
     ['Lote',m.lot&&m.lot!==area?areaLabel(m.lot):null],['Administración',m.admin?money(m.admin):null],
     ['Construcción',m.year],['Estado',m.state],['Uso',m.use],['Amoblado',m.furnished]]
   card.append(text(fields.filter(x=>x[1]!=null).map(([k,v])=>k+' '+v).join(' · ')||'Sin características adicionales'))
   const links=document.createElement('div')
   if(/^https:\/\//i.test(url))links.append(outbound('Ver anuncio original',url))
   if(m.lat&&m.lng){
     const pin=m.lat+','+m.lng
     links.append(outbound('Waze · punto publicado','https://www.waze.com/ul?ll='+encodeURIComponent(pin)+'&navigate=yes'),text(pin))
   }else if(place!=='Ubicación por validar'){
     links.append(outbound('Waze · buscar sector','https://www.waze.com/ul?q='+encodeURIComponent(place+', Cartagena, Bolívar, Colombia')))
   }else links.append(text('Ubicación pendiente'))
   card.append(links)
   return card
 }
 const source41=r=>typeof r[0]==='string'?'SuCasa':'Competencia'
 function metrics41(items){
   const areas=items.map(r=>r[7]).filter(n=>n>0),prices=items.map(r=>r[6]).filter(n=>n>0)
   const units=items.filter(r=>r[6]>0&&r[7]>0).map(r=>r[6]/r[7])
   const avg=a=>a.reduce((s,v)=>s+Number(v),0)/a.length
   const mean=avg(units),n=units.length
   const cv=n>1?100*Math.sqrt(avg(units.map(x=>(x-mean)**2)))/mean:null
   return [fmt(items.length),areas.length?areaLabel(avg(areas))+' ('+areas.length+')':'—',prices.length?money(Math.round(avg(prices)))+' ('+prices.length+')':'—',String(n),n?money(Math.round(mean)):'—',price(items)[0],cv==null?'—':pct(cv)]
 }
 function ranges41(panel,rows,choose){
   panel.replaceChildren()
   if(!rows.length)return
   const groups=new Map()
   for(const r of rows){
     const a=r[7],i=size44(r)
     const kind=source41(r)+' · '+r[4]+' · '+(a>0?r[8]?.basis||'Área sin clasificar':r[8]?.terrainView?'Sin terreno declarado':'Sin área base')
     const range=a>0?range44(i):'Pendiente'
     const key=kind+' · '+range
     if(!groups.has(key))groups.set(key,{kind,i,key,items:[]})
     groups.get(key).items.push(r)
   }
   const grid=document.createElement('table'),body=grid.createTBody()
   row(grid.createTHead(),['Tipo y rango (m²)','Fichas','Área media (n)',op?'Venta media (n)':'Canon medio mensual (n)','Pares','Media/m²','Mediana/m²','CV/m²'])
   for(const src of new Set(rows.map(source41))){
     const subset=rows.filter(r=>source41(r)===src)
     row(body,[src+' · Resumen',...metrics41(subset)])
   }
   for(const {key,items} of [...groups.values()].sort((x,y)=>x.kind.localeCompare(y.kind,'es')||x.i-y.i)){
     const button=document.createElement('button')
     button.type='button';button.textContent=key;button.onclick=()=>choose(items)
     row(body,[button,...metrics41(items)])
   }
   panel.append(grid)
 }
 function inventory41(tr,list,name,cell=0,label='Ver inmuebles'){
   const btn=document.createElement('button')
   btn.type='button';btn.className='expand41';btn.setAttribute('aria-expanded','false')
   btn.textContent=label
   tr.cells[cell].append(btn)
   let extra
   btn.onclick=()=>{
     if(extra){extra.remove();extra=null;btn.setAttribute('aria-expanded','false');btn.textContent=label;return}
     extra=document.createElement('tr');extra.className='extra41'
     const box=extra.insertCell();box.colSpan=tr.cells.length
     const types=[...group(list,4)].sort((a,b)=>b[1].length-a[1].length)
     const heading=document.createElement('strong')
     heading.textContent=name+' · '+types.map(([t,items])=>t+' ('+items.length+')').join(' · ')
     const cards=document.createElement('div');cards.className='cards41'
     const tools=document.createElement('div');tools.className='bar41'
     const search=document.createElement('input');search.type='search';search.placeholder='Código, barrio, tipo o firma'
     search.setAttribute('aria-label','Buscar inmueble de '+name)
     const result=text(''),prev=document.createElement('button'),next=document.createElement('button')
     prev.type=next.type='button';prev.textContent='Anterior';next.textContent='Siguiente'
     const panel=document.createElement('div');panel.className='ranges41'
     const help=document.createElement('details'),guide=document.createElement('summary')
     guide.textContent='Cómo leer los rangos, promedios y el CV'
     help.append(guide,text('Cada promedio usa los valores positivos de su columna (n). Un par tiene precio y área base. Dividimos el precio de cada ficha por su área y calculamos la media y la mediana de esos valores. El CV es la desviación estándar poblacional dividida por la media × 100. Con menos de dos pares se omite. Un CV alto indica dispersión, no una probabilidad de error. Compare el mismo barrio, tipo y superficie. Los rangos incluyen el límite inferior y excluyen el superior. Para lotes, Usar terreno declarado limita el detalle a lotes y recalcula solo con superficie de terreno explícita. La fila original conserva el área base.'))
     const reset=document.createElement('button');reset.type='button';reset.textContent='Todos los rangos'
     const terrain=document.createElement('button')
     terrain.type='button';terrain.textContent='Usar terreno declarado'
     terrain.hidden=!list.some(r=>norm(r[4])==='lote'&&r[8]?.lot>0)
     terrain.setAttribute('aria-pressed','false')
     terrain.onclick=()=>{
       const active=terrain.getAttribute('aria-pressed')!=='true'
       terrain.setAttribute('aria-pressed',String(active))
       terrain.textContent=active?'Terreno declarado · Volver al área base':'Usar terreno declarado'
       choose(null)
     }
     let page=0,subset=null
     function choose(items){subset=items;page=0;show()}
     reset.onclick=()=>choose(null)
     function show(){
       const q=norm(search.value.replace(/^#/,''))
       const base=terrain.getAttribute('aria-pressed')==='true'?list.filter(r=>norm(r[4])==='lote').map(r=>[
         ...r.slice(0,7),r[8]?.lot||(r[8]?.basis==='Terreno'?r[7]:null),{...r[8],basis:'Terreno',terrainView:true}
       ]):list
       const rows=subset||base.filter(r=>[r[2],r[3],r[4],firms[r[0]]||'SuCasa'].some(v=>norm(v).includes(q)))
       reset.hidden=!subset
       ranges41(panel,rows,choose)
       const start=page*8
       cards.replaceChildren(...rows.slice(start,start+8).map(property41))
       result.textContent=rows.length?(start+1)+'–'+Math.min(start+8,rows.length)+' de '+rows.length:'Sin coincidencias'
       prev.hidden=next.hidden=rows.length<=8
       prev.disabled=page===0;next.disabled=start+8>=rows.length
     }
     search.oninput=()=>choose(null)
     prev.onclick=()=>{page--;show()};next.onclick=()=>{page++;show()}
     tools.append(search,terrain,reset,result,prev,next)
     const stats=document.createElement('details'),caption=document.createElement('summary')
     caption.textContent='Rangos de área, promedios y CV'
     stats.append(caption,help,panel)
     if(!tabs47.includes(tab))stats.open=true
     const back=document.createElement('button')
     back.type='button';back.textContent='Volver a la fila'
     back.onclick=()=>{btn.click();btn.focus();btn.scrollIntoView({block:"center"})}
     box.append(heading,back,text('','Seleccione un rango para ver sus fichas. Solo se muestran datos disponibles. El punto publicado puede corresponder al conjunto o al sector. Confirme la dirección y la disponibilidad con la firma antes de desplazarse.'),tools,stats,cards)
     tr.after(extra);btn.setAttribute('aria-expanded','true');btn.textContent='Ocultar inmuebles';show()
     const grid=tr.closest('.grid41')
     if(grid){
       grid.scrollLeft=0
       grid.scrollTop+=extra.getBoundingClientRect().top-grid.getBoundingClientRect().top-(table.tHead?.offsetHeight||0)-8
       if(grid.getBoundingClientRect().bottom>window.innerHeight||grid.getBoundingClientRect().top<140)
         grid.scrollIntoView({block:'center'})
     }
   }
 }
 const nav41=id=>el(id).querySelectorAll('button:not(.scope41)')
 const scopeNote41=el('scopeNote41')
 let openScope41=null
 function closeScope41(restore=false){
   if(!openScope41)return
   openScope41.setAttribute('aria-expanded','false')
   scopeNote41.hidden=true
   if(restore)openScope41.focus()
   openScope41=null
 }
 for(const button of el('modules47').querySelectorAll('.scope41')){
   button.onclick=()=>{
     const toggle=button===openScope41
     closeScope41()
     if(toggle)return
     openScope41=button
     button.setAttribute('aria-expanded','true')
     scopeNote41.hidden=false
     scopeNote41.querySelector('span').textContent=button.previousElementSibling.textContent+' · '+button.dataset.scope
   }
 }
 scopeNote41.querySelector('button').onclick=()=>closeScope41(true)
 el('panel41').addEventListener('keydown',e=>{if(e.key==='Escape'&&openScope41){e.stopPropagation();closeScope41(true)}})
 const modules47=[1,2,3,4,9,10,13,11], tabs47=[8,13,6,5,12,7,14,15], cache47=new Map(), custom47=el('custom47')
 const fields47=[...custom47.querySelectorAll('input,select')]
 const params47=new URLSearchParams(location.search)
 if(params47.get('tab47')==='2')tab=13
 const year47=params47.get('year')||el('report-year')?.value
 const month47=params47.get('month')??params47.get('periodo')??el('report-year')?.form?.elements.periodo?.value??0
 function source47(mode){
   const key=mode==='stock'?mode:mode+op
   if(cache47.has(key))return cache47.get(key)
   cache47.set(key,null)
   const query=new URLSearchParams({view:'markets',balance47:mode,line:line().toLowerCase(),year:year47,month:month47})
   ;(async()=>{
     try{
       for(let i=0;i<18;i++){
         const res=await fetch(location.pathname+'?'+query,{cache:'no-store'})
         if(!res.ok)break
         const data=await res.json()
         if(data?.step)continue
         cache47.set(key,data||{});return
       }
     }catch{}
     finally{
       if(!cache47.get(key))cache47.set(key,{})
       if(areasMode42()||tabs47.includes(tab)&&tab!==8)render()
     }
   })()
   return null
 }
 const district47=s=>norm(aliases.get(s)||s)
 document.addEventListener('DOMContentLoaded',()=>territorio14({firms,aliases,unresolved,norm,openArea}))
 function leave14(){
   el('panel41').classList.remove('from14')
   el('detail14').hidden=true
 }
 window.addEventListener('hashchange',()=>{if(location.hash!=='#competition-scope')leave14()})
 function openArea({v,base,cut:source,op:operation}){
   tab=2
   op=operation==='venta'?1:0
   map41=timeline41=audit42=opportunity42=profit42=false
   const panel=el('detail14')
   panel.replaceChildren()
   el('panel41').classList.add('from14')
   panel.hidden=false
   const add=(p,t,s='')=>{const node=document.createElement(t);node.textContent=s;p.append(node);return node}
   const matches=z=>district47(z)===v.k&&!unresolved.has(z)
   const all=source.rows.filter(r=>firms[r[0]]&&matches(r[3])&&(operation==='total'||r[1].toLowerCase()===operation))
   const external=references14(all,operation)
   const dual=new Set(all.filter(r=>r[1]==='Venta').map(r=>JSON.stringify([r[0],r[2]])))
   const both=new Set(all.filter(r=>r[1]==='Arriendo'&&dual.has(JSON.stringify([r[0],r[2]]))).map(r=>JSON.stringify([r[0],r[2]])))
   const own=(base.list14||[]).filter(([z,lines])=>matches(z)&&(operation==='total'||lines.includes(operation))).map(([z,lines,code,kind,area,rent,sale,level])=>{
     const rentView=operation==='arriendo'||operation==='total'&&lines.includes('arriendo')
     const mixed=operation==='total'&&lines.length===2
     return ['SKC',rentView?'Arriendo':'Venta',code,z,kind,'',rentView?rent:sale,area,{level,rotation:mixed?'Mixta · Venta '+(sale?money(sale):'por confirmar'):''}]
   })
   const list=[...external,...own]
   const bar=add(panel,'div');bar.className='bar41'
   const back=add(bar,'a','Volver a 1.4.3 · Liderazgo');back.href='#plan14';back.className='btn'
   const view=add(bar,'button','Explorar en 4.2 solo competencia');view.type='button'
   view.onclick=()=>{
     leave14()
     const index=cuts.findIndex(c=>c.date===source.date)
     if(index>=0)cut.value=String(index)
     type.value=firm.value=''
     render()
     const key=[...zone.options].find(x=>district47(x.value)===v.k)
     if(!key)zone.add(new Option(v.z,v.z))
     zone.value=key?.value||v.z
     render()
   }
   add(panel,'h3','4.2 Inventario por barrio · '+v.z+' · '+(operation==='total'?'Consolidado':line()))
   add(panel,'p','SuCasa '+date(base.end)+' · Competencia '+date(source.date)+' · '+list.length+' fichas observadas. Waze abre el punto publicado cuando existe, o busca el sector. Confirme la dirección y la disponibilidad antes de iniciar la ruta.')
   const filters=add(panel,'div');filters.className='bar41'
   const search=add(filters,'input');search.type='search';search.placeholder='Buscar tipo, código o firma';search.setAttribute('aria-label',search.placeholder)
   const select=add(filters,'select');select.setAttribute('aria-label','Origen de las fichas')
   select.add(new Option('Todas las fichas ('+list.length+')',''))
   select.add(new Option('SuCasa ('+own.length+')','SKC'))
   for(const [id,items] of [...group(external,0)].sort((a,b)=>b[1].length-a[1].length))select.add(new Option(firms[id]+' ('+items.length+')',String(id)))
   const prev=add(filters,'button','Anterior'),next=add(filters,'button','Siguiente'),status=add(filters,'span')
   prev.type=next.type='button'
   const cards=add(panel,'div');cards.className='cards41'
   let start=0
   function draw(){
     const items=list.filter(r=>(!select.value||select.value===String(r[0]))&&[r[2],r[4],firms[r[0]]||'SuCasa'].some(x=>norm(x).includes(norm(search.value))))
     cards.replaceChildren()
     for(const r of items.slice(start,start+8)){
       const card=property41(r)
       if(operation==='total'){
         const mixed=both.has(JSON.stringify([r[0],r[2]]))
         if(mixed){
           const second=all.find(x=>x[0]===r[0]&&x[2]===r[2]&&x[1]!==r[1])
           if(second)add(card,'p',second[1]+' · '+(second[6]?money(second[6]):'Precio por confirmar'))
         }
         card.prepend(text(r[1]))
       }
       cards.append(card)
     }
     prev.disabled=start===0;next.disabled=start+8>=items.length
     status.textContent=items.length?(start+1)+'–'+Math.min(start+8,items.length)+' de '+items.length:'Sin coincidencias'
   }
   prev.onclick=()=>{start-=8;draw()};next.onclick=()=>{start+=8;draw()}
   search.oninput=select.onchange=()=>{start=0;draw()}
   draw()
   location.hash='competition-scope'
 }

 const level47=v=>String(v??'').match(/[1-6]/g)||[]
 const studioConflict47=r=>norm(r[4])==='apartamento'&&/aparta-?estudio/i.test(r[5]||'')
 function checks47(q,items,g){
   if(!q.high)return ''
   const pool=matches47({...q,low:0,high:null},items,true).external
   const apartments=norm(q.types[0])==='apartamento'
   if(apartments&&g.external.length&&g.external.every(r=>Number(r[8]?.hab)===1)){
     const family=pool.filter(r=>r[8]?.hab>=2)
     return 'Solo 1 alcoba en las completas. Confirmar mínimo y presupuesto.'+(family.length?' Desde '+money(Math.min(...family.map(r=>r[6])))+' con 2 o más ('+family.length+' anuncios).':'')
   }
   if(!g.external.length&&pool.length>=3&&pool.every(r=>r[6]>=q.high))
     return 'Presupuesto bajo. Desde '+money(Math.min(...pool.map(r=>r[6])))+' en '+pool.length+' anuncios comparables. Confirmar tope o sector.'
   return ''
 }
 function matches47(p,rows,exclusive=false){
   const groups={ready:[],renew:[],pending:[],external:[],partial:[],alternative:[]}
   const margin=Number(el('margin47').value)/100
   const zones=p.zones.map(district47),types=p.types.map(norm),levels=level47(p.level)
   for(const r of rows){
     if(zones.length&&!zones.includes(district47(r[3]))||types.length&&!types.includes(norm(r[4])))continue
     const m=r[8]||{},own=typeof r[0]==='string'
     let unknown=studioConflict47(r),over=false
     if(!(r[6]>0))unknown=true
     else if(r[6]<(p.low||0))continue
     else if(p.high!=null&&(exclusive?r[6]>=p.high:r[6]>p.high)){
       if(!margin||r[6]>p.high*(1+margin))continue
       over=true
     }
     if(p.use){
       if(!m.use||/sin confirmar|sin dato/i.test(m.use))unknown=true
       else if(norm(m.use)!==norm(p.use))continue
     }
     if(p.minA||p.maxA){
       if(!(r[7]>0))unknown=true
       else if(r[7]<(p.minA||0)||p.maxA&&r[7]>p.maxA)continue
     }
     if(levels.length){
       if(!level47(m.level).length)unknown=true
       else if(!levels.includes(level47(m.level)[0]))continue
     }
     if(p.furnished){
       const f=({'si':'Amoblado',no:'Sin amoblar'})[norm(m.furnished)]||m.furnished
       if(!['Amoblado','Sin amoblar','Parcial'].includes(f))unknown=true
       else if(p.furnished!==f)continue
     }
     let reject=false
     for(const k of ['hab','bath','park']){
       if(!p[k])continue
       if(m[k]==null||m[k]===''||!Number.isFinite(+m[k])||!Number.isFinite(+p[k]))unknown=true
       else if(+m[k]<+p[k])reject=true
     }
     if(reject)continue
     if(over){
       if(!unknown&&(!own||r[0]==='ready'))groups.alternative.push(r)
       continue
     }
     const key=own?(unknown||r[0]==='check'?'pending':r[0]):unknown?'partial':'external'
     groups[key].push(r)
   }
   return groups
 }
 const detail47=(g,keys=Object.keys(g))=>keys.flatMap(k=>g[k].map(r=>[...r.slice(0,8),{...r[8],origin47:({ready:'SuCasa · Cotizable',renew:'SuCasa · Renovar',pending:'SuCasa · Validar',external:firms[r[0]]+' · Coincidencia completa',partial:firms[r[0]]+' · Validar datos',alternative:(firms[r[0]]||'SuCasa')+' · Negociar precio'})[k]}]))
 function show47(body,list,name='Detalle del cruce'){
   if(list.length)inventory41(body.rows[body.rows.length-1],list,name)
 }
 const signals47=['Información insuficiente','Necesidad de captación','Coincidencia parcial','Coincidencia completa','Alternativa negociable']
 function signal47(code,why){
   const badge=text(signals47[code],why)
   badge.className='light41 l'+code
   return badge
 }
 function need47(p){
   const level=String(p.stratum??'')
   return {zones:[p.zone],types:[p.type],low:p.low,high:p.high,level,
     use:!level47(level).length&&level?level:null}
 }
 function prospects47(items,stock,current,summary,hint,opportunities,operation=line()){
   const skc=stock.stock?.filter(r=>r[1]===operation)
   let complete=0,partial=0,near=0
   const unique=new Set()
   for(const item of items){
     const q=need47(item.p)
     item.own=matches47(q,skc||[],true)
     const g=item.ext=matches47(q,item.sorted.map(x=>x.r),true)
     item.review=checks47(q,item.sorted.map(x=>x.r),g)
     const known=q.level&&!/sin|pendiente|confirmar|^0$|^—$/i.test(q.level)
     item.light=!known?0:g.external.length?3:g.partial.length?2:g.alternative.length?4:1
     for(const r of [...g.external,...g.partial,...g.alternative])unique.add(r)
     if(item.light===3)complete++
     if(item.light===2)partial++
     if(item.light===4)near++
   }
   if(!opportunities)return
   summary.textContent=line()+' · '+priority.selectedOptions[0].text+' · 3.2 '+report.year+(report.month?' mes '+report.month:'')+' · '+date(current.date)+' · '+items.length+' perfiles · '+complete+' con coincidencia completa · '+partial+' parciales · '+near+' negociables · '+unique.size+' referencias distintas por firma para revisar'
   hint.textContent='SuCasa '+(skc?date(stock.day):'sin dato')+'. Los cupos ya descuentan cobertura y recuperación. Se agrupan por perfil, sin sumar otra vez los anuncios repetidos. Abra «Ver inmuebles» para revisar los códigos externos. Confirme administración, área y vigencia. El margen solo se aplica al precio superior.'
   row(table.createTHead(),['Barrio y tipo','Estrato o uso','Rango del 3.2','Cupos','Cotizables','Renovar','Completas','Parciales','Negociables','Semáforo externo'])
   const body=table.createTBody()
   const order=[3,2,4,1,0]
   for(const {p,ext:g,own,light,n,review} of items.sort((a,b)=>order.indexOf(a.light)-order.indexOf(b.light)||b.p[priority.value]-a.p[priority.value])){
     const why=light===1?(n?'Revise el estrato o uso':'Sin opción compatible'):light===2?'Validar datos del anuncio':light===0?'Completar el perfil':''
     row(body,[text(p.zone,p.type),String(p.stratum??'Pendiente'),band(p),String(p[priority.value]),skc?fmt(own.ready.length):'Sin dato',skc?fmt(own.renew.length):'Sin dato',fmt(g.external.length),fmt(g.partial.length),fmt(g.alternative.length),signal47(light,review||why)])
     show47(body,[...detail47(own,['ready','renew']),...detail47(g,['external','partial','alternative'])])
   }
   table.parentElement.scrollTop=0
 }
 function budgetAudit47(d){
   if(!d.budget)return
   const panel=el('budget47'),b=d.budget
   panel.hidden=false
   const a=d.audit42,f=a?.fields,lines=[]
   if(f&&d.sources){
     const value=s=>s?fmt(s):'0'
     lines.push((a.calls?'Llamadas · '+fmt(a.calls[0])+' registros y '+fmt(a.calls[1])+' tareas creadas. ':'Llamadas sin total conciliado. ')+'Conversión · '+fmt(a.tasks)+' tareas por fecha de creación. Agrupamos por búsqueda y tomamos la última tarea válida. Una llamada puede quedar sin tarea. Las fechas y los universos pueden diferir.')
     for(const [k,label] of [['area','Barrio'],['type','Tipo'],['price','Presupuesto']]){
       const r=d.sources[k]
       lines.push(label+' · Directo '+value(r.direct)+(k==='area'?' (incluye '+f.noPreference+' sin preferencia)':'')+' · Nota '+value(r.note)+' · Anuncio '+value(r.ad)+' · Sin dato utilizable '+value(r.missing)+'.')
     }
     lines.push('Sin clave en la respuesta · Tipo '+f.typeAbsent+' · Barrio '+f.areaAbsent+'. Con valor anterior por revisar · Tipo '+f.typePrior+' · Barrio '+f.areaPrior+'.')
     lines.push('Barrio y tipo directos '+f.struct+' · Con los tres datos directos '+f.full+' · Adicionales por confirmar con notas '+(f.noteOnly-f.full)+' · Con apoyo de anuncios '+(f.recover-f.noteOnly)+'. Son búsquedas únicas del período. Un anuncio puede orientar la ubicación o el tipo. Confirme la preferencia con el cliente.')
   }
   panel.querySelector('div').replaceChildren(...[...lines,
     'Última tarea de cada búsqueda del período, antes de filtros · '+fmt(d.count)+' búsquedas · Campo '+(op?'precio_compra_maximo':'canon_tope')+' en la respuesta de la API.',
     'Topes directos válidos '+fmt(b.direct)+' · Campo ausente '+fmt(b.absent)+' · Campo vacío '+fmt(b.empty)+' · Inválido o descartado '+fmt(b.invalid)+'.',
     'Sin tope directo válido, se detectan '+fmt(b.note)+' con un importe inferido de notas, '+fmt(b.conflict)+' con importes contradictorios, '+fmt(b.previous)+' con un tope anterior y '+fmt(b.generic)+' con monto genérico. Estos grupos pueden coincidir.',
     'Respuesta explícita a «¿Tiene presupuesto?» en la API · Sí '+fmt(b.yes)+' (sin tope válido '+fmt(b.yesMissing)+') · No '+fmt(b.no)+' · Sin respuesta identificable '+fmt(d.count-b.yes-b.no)+'. Para determinar el origen de cada vacío hay que conciliar la llamada con su tarea. El precio del anuncio no sustituye al presupuesto.'
   ].map(s=>{const p=document.createElement('p');p.textContent=s;return p}))
 }
 function balance47(current,data,stock,demand){
   const own=stock.stock?.filter(r=>r[1]===line()),custom=tab===7
   const summary=el('summary41'),hint=el('hint41')
   table.replaceChildren()
   hint.textContent=''
   if(!custom&&!demand.rows){
     summary.textContent=demand.closed===false?'Período sin cierre. Seleccione un período cerrado para consultar el 2.1.':'Demanda sin dato. Vuelva a elegir la pestaña para reintentar.'
     return
   }
   if(!custom)budgetAudit47(demand)
   const profiles=custom?[]:demand.rows
   for(const [sel,i,k] of [[zone,3,'zones'],[type,4,'types']]){
     const values=custom?[...data,...own||[]].map(r=>r[i]):profiles.flatMap(p=>p[k])
     const keys=new Map()
     for(const v of values)if(v&&!['Sin preferencia','Ubicación por validar','Sin barrio','Sin tipo'].includes(v))keys.set(district47(v),v)
     options(sel,[...keys.values()].sort((a,b)=>a.localeCompare(b,'es')).map(v=>[v,v]),'Todos')
   }
   const z=zone.value,t=type.value
   const period=custom?'Simulación':'2.1 · '+demand.year+' · Meses '+demand.from+' a '+demand.to
   summary.textContent=line()+' · '+period+' · SuCasa '+(own?date(stock.day):'sin dato')+' · Competencia '+date(current.date)+' (muestra parcial)'
   hint.textContent='Valores en COP'+(op?' de venta.':' mensuales de arriendo.')+' Los extremos se incluyen. Las habitaciones, baños y parqueaderos se evalúan como mínimos. Abra cada fila para revisar las fichas. Una referencia puede servir a varias búsquedas.'
   let list
   if(custom){
     const p={zones:z?[z]:[],types:t?[t]:[]}
     for(const f of fields47)if(f.value!=='')p[f.name]=f.type==='number'?+f.value:f.value
     if(fields47.some(f=>!f.validity.valid)||p.high!=null&&p.low>p.high||p.maxA!=null&&p.minA>p.maxA||p.high===0||p.maxA===0){
       hint.textContent='Revise los límites. El máximo debe ser positivo y mayor o igual al mínimo.';return
     }
     list=[p]
   }else{
     const scoped=profiles.filter(p=>(!z||p.zones.some(v=>district47(v)===district47(z))||p.zones.includes('Sin preferencia'))&&(!t||p.types.some(v=>norm(v)===norm(t))))
     const count=rows=>rows.reduce((a,p)=>a+p.count,0)
     list=scoped.filter(p=>p.types.length&&p.zones.length&&(z||!p.zones.includes('Sin preferencia'))).sort((a,b)=>b.count-a.count)
     summary.textContent+=' · '+fmt(count(list))+' búsquedas comparadas de '+fmt(demand.count)+' del período · '+fmt(count(scoped)-count(list))+' sin barrio definido o tipo en la selección.'
   }
   row(table.createTHead(),['Barrio y tipo',...(custom?[]:['Búsquedas']),'Requisitos','Cotizables','Renovar','Validar SuCasa','Competencia','Validar anuncio','Negociables SKC / externas','Semáforo SuCasa'])
   const body=table.createTBody()
   const pool=[...own||[],...data.filter(r=>r[3]!=='Ubicación por validar')]
   for(const p of list){
     const g=matches47({...p,zones:z?[z]:p.zones,types:t?[t]:p.types},pool)
     const {ready,renew,pending,external,partial}=g
     const inferred=!custom&&Object.values(p.sources).some(s=>s!=='direct')
     const ownNear=g.alternative.filter(r=>r[0]==='ready').length
     const incomplete=!own||(!custom&&!p.high)||(custom&&!z&&!t)
     const code=incomplete?0:inferred?2:ready.length?3:renew.length||pending.length?2:ownNear?4:1
     const badge=signal47(code,!own?'Sin base propia':!custom&&!p.high?'Falta presupuesto':inferred?'Validar origen':code===0?'Defina barrio o tipo':code===2?'Renovar o verificar':code===1&&external.length?'Solo competencia':'')
     const notes=['level','minA','maxA','hab','bath','park','furnished'].map((k,i)=>p[k]!=null?['Estrato ','m² desde ','m² hasta ','Hab. ','Baños ','Parq. ',''][i]+p[k]:'').filter(Boolean)
     const price=[p.low?'Desde '+money(p.low):'',p.high?'Hasta '+money(p.high):''].filter(Boolean).join(' ')||(custom?'Precio libre':'Sin tope registrado')
     row(body,[text(p.zones.join(' o ')||'Todos los barrios',p.types.join(' o ')||'Todos los tipos'),...(custom?[]:[fmt(p.count)]),text(price,notes.join(' · ')),...[ready,renew,pending].map(a=>own?fmt(a.length):'Sin dato'),fmt(external.length),fmt(partial.length),(own?ownNear:'—')+' / '+(g.alternative.length-ownNear),badge])
     show47(body,detail47(g))
   }
   if(!list.length)row(body,['Sin perfiles comparables. Pruebe otros filtros o una consulta personalizada.'])
   table.parentElement.scrollTop=0
 }
 const rules47={
   demand:['Demanda registrada','100 × consultas del perfil ÷ máximo de consultas de la línea en el 3.2. Mide interés histórico. No confirma clientes vigentes.'],
   gap:['Insuficiencia de oferta','100 × (cupos por captar + cupos por validar) ÷ oferta objetivo del 3.2.'],
   loss:['Pérdidas por falta de oferta','100 × pérdidas confirmadas por inventario ÷ consultas, hasta 100. Pendiente mientras no exista atribución por perfil.'],
   competition:['Competencia','100 si hay coincidencia completa, 50 si solo hay parciales, 25 si solo hay alternativas negociables y 0 sin coincidencias en el corte. Cobertura parcial.'],
   value:['Valor por m²','100 × mediana de precios publicados por m² ÷ mayor mediana del mismo tipo. Exige tres fichas válidas por perfil y dos perfiles comparables. Es una referencia de valor, no mide margen neto.'],
   speed:['Velocidad de colocación','100 × menor mediana de días de la línea ÷ mediana del perfil. Mínimo un día en el cálculo. Solo se admiten cierres propios del segmento con muestra suficiente para el 3.2.'],
   strategy:['Interés estratégico','100 para uso comercial o estrato 5 o 6, 0 en otros perfiles identificados.']
 }
 const keys47=Object.keys(rules47),weekTabs47=[13,15],needsTabs47=[5,12,...weekTabs47]
 let settings47=null,waiting47=false,settingsError47=false,edited47='',saving47=false
 const settingUrl47=ln=>location.pathname+'?view=markets&priority47=1&line='+ln+(new URLSearchParams(location.search).has('year')?'&year='+encodeURIComponent(new URLSearchParams(location.search).get('year')):'')
 const op47=()=>line().toLowerCase()
 async function loadSettings47(){
   if(waiting47||settings47||settingsError47)return
   waiting47=true
   try{
     const res=await fetch(settingUrl47(op47()),{cache:'no-store'})
     if(!res.ok)throw Error()
     const data=await res.json()
     if(!data?.venta?.weights||!data?.arriendo?.weights)throw Error()
     settings47=data
   }catch{settingsError47=true}
   finally{waiting47=false;if(tabs47.includes(tab)||areasMode42())render()}
 }
 const settingsForm47=el('weights47')
 function total47(){
   const sum=keys47.reduce((v,k)=>v+Number(settingsForm47.elements[k].value),0)
   el('sum47').textContent='Total · '+pct(sum)
   el('save47').disabled=saving47||Math.abs(sum-100)>1e-6
 }
 function config47(){
   const ln=op47(),cfg=settings47[ln]
   if(edited47===ln)return
   edited47=ln
   const box=el('entries47');box.replaceChildren()
   for(const k of ['capacity',...keys47]){
     const label=document.createElement('label'),field=document.createElement('input')
     const cap=k==='capacity'
     label.textContent=cap?'Perfiles semanales':rules47[k][0]+' (%)'
     field.name=k;field.type='number';field.min='0';field.required=true
     field.step=cap?'1':'0.01';if(!cap)field.max='100'
     field.value=cap?cfg.capacity:cfg.weights[k];field.disabled=true
     label.append(field);box.append(label)
   }
   el('save47').hidden=el('reset47').hidden=true
   const link=document.createElement('a')
   link.href='?view=markets&focus=review&panel16=1&config18=1&year='+Math.max(2027,Number(new URLSearchParams(location.search).get('year'))||2027)+'&line='+ln+'&block18=weekly#config18'
   link.textContent='Editar cupos y ponderaciones en 1.8 Configuración de metas'
   el('notice47').replaceChildren(link)
   total47()
 }
 settingsForm47.onsubmit=e=>e.preventDefault()
 const amount47=(n,singular,plural)=>n+' '+(n===1?singular:plural)
 const partial47=(n,a)=>amount47(n,'parcial','parciales')+' · '+amount47(a,'negociable','negociables')
 function rank47(list,cfg){
   const maxHits=Math.max(0,...list.map(q=>q.p.hits||0))
   const days=list.map(q=>q.p.days).filter(v=>v!=null&&v>=0).map(n=>Math.max(1,n))
   const fastest=days.length?Math.min(...days):null
   const byType=new Map()
   for(const {p} of list)if(p.valueM2>0){
     const k=norm(p.type);if(!byType.has(k))byType.set(k,[])
     byType.get(k).push(p.valueM2)
   }
   for(const q of list){
     const {p,ext:g}=q,peers=byType.get(norm(p.type))||[]
     const complete=g.external.length,partial=g.partial.length,near=g.alternative.length
     q.net=p.first+p.check
     q.notes={
       demand:maxHits&&p.hits!=null?100*p.hits/maxHits:null,
       gap:p.goal&&p.ready!=null?100*q.net/p.goal:null,
       loss:p.lost!=null&&p.hits?Math.min(100,100*p.lost/p.hits):null,
       competition:q.light===0?null:complete?100:partial?50:near?25:0,
       value:p.valueM2&&peers.length>=2?100*p.valueM2/Math.max(...peers):null,
       speed:p.days!=null&&p.days>=0&&fastest?100*fastest/Math.max(1,p.days):null,
       strategy:p.stratum==null?null:['5','6','comercial'].includes(norm(p.stratum))?100:0
     }
     const used=keys47.filter(k=>q.notes[k]!=null&&cfg.weights[k]>0)
     q.weight=used.reduce((n,k)=>n+cfg.weights[k],0)
     q.sum=used.reduce((n,k)=>n+q.notes[k]*cfg.weights[k],0)
     q.index=q.weight&&p.ready!=null&&p.hits>0?Math.round(q.sum/q.weight*100)/100:null
     q.action=p.first&&!q.review?'Captar':'Validar'
     q.urgency=q.index==null?'Sin evidencia':q.index>=85?'Inmediata':q.index>=70?'Alta':q.index>=50?'Media':'Baja'
     q.evidence={demand:p.hits+' / '+maxHits,gap:q.net+' / '+p.goal,competition:amount47(complete,'completa','completas')+' · '+partial47(partial,near),value:money(Math.round(p.valueM2||0))+' / '+money(Math.round(Math.max(0,...peers))),speed:fastest+' / '+Math.max(1,p.days)+' días',strategy:String(p.stratum),loss:p.lost+' / '+p.hits}
   }
   list.sort((a,b)=>Number(a.index==null)-Number(b.index==null)||Number(!a.p.first)-Number(!b.p.first)||b.index-a.index||b.net-a.net||b.p.hits-a.p.hits||[a.p.zone,a.p.type,a.p.stratum,a.p.low].join('|').localeCompare([b.p.zone,b.p.type,b.p.stratum,b.p.low].join('|'),'es',{numeric:true}))
   list.forEach((q,i)=>{q.rank=i+1;q.week=q.index!=null&&i<cfg.capacity})
 }
 function score47(q,cfg){
   const details=document.createElement('details'),head=document.createElement('summary')
   details.className='score47'
   head.textContent=(q.index==null?'Sin índice':fmt(q.index)+' / 100')+' · Ver cálculo'
   details.append(head,text('Respaldo '+pct(q.weight)+(q.weight<100?' · Provisional':'')))
   for(const k of keys47){
     const n=q.notes[k],w=cfg.weights[k],p=document.createElement('p')
     p.append(text(rules47[k][0]+' · '+pct(w),n==null?'Sin dato · excluido':q.evidence[k]+' · Nota '+fmt(n)+' × '+fmt(w)+' = '+fmt(n*w)))
     details.append(p)
   }
   if(q.index!=null)details.append(text(fmt(q.sum)+' ÷ '+fmt(q.weight)+' = '+fmt(q.index)+' puntos'))
   return details
 }
 const dims47={zone:'Barrio',type:'Tipo',stratum:'Estrato o uso',range:'Precio',action:'Gestión',urgency:'Prioridad',queue:'Lista'}
 for(const id of ['rows47','cols47'])options(el(id),Object.entries(dims47))
 el('cols47').value='action'
 function pivot47(list){
   const a=el('rows47').value,b=el('cols47').value,m=el('metric47').value
   const dimension=(q,k)=>String(({range:band(q.p),action:q.action,urgency:q.urgency,queue:q.week?'Esta semana':'En espera'})[k]??q.p[k]??'Pendiente')
   const values=k=>[...new Set(list.map(q=>dimension(q,k)))].sort((x,y)=>x.localeCompare(y,'es',{numeric:true}))
   const calc=items=>{
     if(m==='profiles')return fmt(items.length)
     const nums=items.map(q=>m==='index'?q.index:q.p[m]).filter(n=>n!=null)
     return nums.length?fmt(nums.reduce((s,n)=>s+n,0)/(m==='index'?nums.length:1)):'—'
   }
   const cols=values(b)
   row(table.createTHead(),[dims47[a],...cols,'Total'])
   const body=table.createTBody()
   for(const label of [...values(a),null]){
     const sub=label===null?list:list.filter(q=>dimension(q,a)===label)
     row(body,[label??'Total',...cols.map(v=>calc(sub.filter(q=>dimension(q,b)===v))),calc(sub)])
     const unique=new Set(sub.flatMap(q=>[...Object.values(q.own),...Object.values(q.ext)].flat()))
     if(unique.size)inventory41(body.rows[body.rows.length-1],[...unique],'Fichas distintas asociadas a los perfiles de la fila')

   }
 }
 function weeklyItems47(profiles,data,stock,cfg,operation){
   const items=profiles.map(p=>({p,sorted:data.filter(r=>district47(r[3])===district47(p.zone)&&norm(r[4])===norm(p.type)).map(r=>({r}))}))
   prospects47(items,stock,null,null,null,false,operation)
   rank47(items,cfg)
   return items
 }
 function work47(current,data,stock){
   const summary=el('summary41'),hint=el('hint41'),cfg=settings47[op47()]
   table.replaceChildren();hint.textContent=''
   if(!report){summary.textContent='Consultando las necesidades del 3.2…';loadNeeds();return}
   const profiles=report.rows.filter(p=>p.op===op47()&&(p.first||p.check))
   for(const [sel,k] of [[zone,'zone'],[type,'type']]){
     const keys=[...new Set(profiles.map(p=>p[k]))].sort((a,b)=>a.localeCompare(b,'es'))
     options(sel,keys.map(k=>[k,k]),'Todos')
   }
   const items=weeklyItems47(profiles,data,stock,cfg,line())
   const used=items.filter(q=>q.week),now=new Date().toLocaleDateString('sv-SE',{timeZone:'America/Bogota'})
   const monday=new Date(now+'T00:00:00Z')
   monday.setUTCDate(monday.getUTCDate()-(monday.getUTCDay()+6)%7)
   const queue=el('queue47').value
   const shown=items.filter(q=>(!zone.value||q.p.zone===zone.value)&&(!type.value||q.p.type===type.value)&&(queue==='all'||q.week===(queue==='week')))
   const context='3.2 · '+report.year+(report.month?' mes '+report.month:'')+' · Base '+(report.base||report.year)+(report.end&&!report.month?' hasta mes '+report.end:'')+' · Oferta '+(report.stock||'sin fecha')+' · Competencia '+date(current.date)
   summary.textContent=line()+' · Semana del '+date(monday.toISOString().slice(0,10))+' · '+used.length+' de '+cfg.capacity+' perfiles esta semana · '+used.filter(q=>q.action==='Captar').length+' para captar · '+used.filter(q=>q.action==='Validar').length+' para validar · '+(items.length-used.length)+' en espera · '+amount47(cfg.capacity-used.length,'cupo libre','cupos libres')
   hint.textContent=context+'. '+shown.length+' perfiles visibles. '+(tab===15?'El índice promedio se calcula sobre perfiles con nota.':'Abra el puntaje para ver el cálculo y «Ver inmuebles» para consultar SuCasa y la competencia.')+' Filtrar no cambia los puestos. '+(shown.some(q=>q.weight<100)?'Índices provisionales. Revise el respaldo de cada cálculo. ':'')+(stock.stock?'':'Detalle de SuCasa sin dato. ')
   if(!report.available&&!items.length){summary.textContent=line()+' · Sin base estimable del 3.2 para este período.';return}
   if(!shown.length){hint.textContent+=' No hay perfiles para esta selección. Revise la lista de espera y los filtros.';return}
   if(tab===15){pivot47(shown);return}
   row(table.createTHead(),['Puesto','Barrio y tipo','Estrato o uso',op?'Precio de venta':'Canon mensual','Consultas','SuCasa','Competencia','Gestión','Prioridad','Índice'])
   const body=table.createTBody()
   for(const q of shown){
     const {p,ext:g,own}=q
     const urgency=text(q.urgency)
     urgency.className='light41 '+({Inmediata:'l1',Alta:'priorityHigh47',Media:'l2',Baja:'l3'}[q.urgency]||'l0')
     const task=q.index==null?'Revisar evidencia':q.review?text('Validar antes de captar',q.review):[p.first?'Captar '+p.first:'',p.check?'Validar '+p.check:''].filter(Boolean).join(' · ')
     row(body,[text(String(q.rank),q.week?'Semana':'Espera'),text(p.zone,p.type),String(p.stratum),band(p),String(p.hits??'—'),text(amount47(p.ready??'—','cotizable','cotizables'),p.renewCount+' por renovar'),text(amount47(g.external.length,'completa','completas'),partial47(g.partial.length,g.alternative.length)),task,urgency,score47(q,cfg)])
     const detail=[...detail47(own),...detail47(g)]
     if(!detail.length){
       const refs=q.sorted.map(x=>x.r).filter(r=>r[6]>0).sort((a,b)=>Math.abs(a[6]-(p.high||p.low))-Math.abs(b[6]-(p.high||p.low)))
       if(refs.length)inventory41(body.rows[body.rows.length-1],refs.map(r=>[...r.slice(0,8),{...r[8],origin47:firms[r[0]]+' · Fuera del perfil'}]),'Mismo barrio y tipo · Fuera del perfil',0,'Ver referencias fuera del perfil')
       else body.rows[body.rows.length-1].cells[0].append(text('Sin fichas para mostrar'))
     }
     show47(body,detail,p.zone+' · '+p.type+' · '+band(p))
   }
   table.parentElement.scrollTop=0
 }
 const limits44=[50,80,120,200,500,1000,2000,5000,10000,20000]
 const range44=i=>i>limits44.length?'Sin área':i===0?'< 50':i===limits44.length?'≥ 20.000':fmt(limits44[i-1])+' a < '+fmt(limits44[i])
 const size44=r=>r[7]>0?limits44.filter(x=>x<=r[7]).length:limits44.length+1
 const view44=el('view44'),by44=el('by44'),area44=el('area44')
 options(area44,Array.from({length:limits44.length+2},(_,i)=>[i,range44(i)]),'Todos')
 function rotation44(history,filtered,selected){
   const key=r=>JSON.stringify([r[0],r[1],String(r[2]).toLowerCase()])
   const month=c=>Number(c.date.slice(0,4))*12+Number(c.date.slice(5,7))
   const now=history[0],prev=history[1],paired=prev&&month(now)-month(prev)===1
   const snapshots=history.map(c=>new Map(c.rows.filter(r=>r[1]===line()).map(r=>[key(r),r])))
   const observed=snapshots.slice(0,2).map(m=>new Set(Array.from(m.values(),r=>r[0])))
   // Una muestra parcial o una fuente sin entrega no mide movimientos: 32 controles del cierre mensual.
   const stopped=(c,r)=>Boolean(c?.blocked?.[r[0]+'|'+r[1]])
   const comparable=r=>paired&&observed.every(s=>s.has(r[0]))&&!stopped(now,r)&&!stopped(prev,r)
   let skipped=0
   const mode=by44.value,changes=view44.value==='change'
   const groups=new Map()
   function bucket(r){
     const fields={firm:firms[r[0]],zone:r[3],type:r[4],size:range44(size44(r))}
     const name=mode==='all'?Object.values(fields).join(' · '):fields[mode]
     if(!groups.has(name))groups.set(name,{name,size:size44(r),active:[],measured:0,prior:0,missing:[],days:[],first:0,back:0,up:0,down:0})
     return groups.get(name)
   }
   const annotate=(r,note)=>[...r.slice(0,8),{...r[8],rotation:note}]
   const include=r=>filtered(r)&&selected(r)
   if(paired)for(const [id,r] of snapshots[1]){
     if(!include(r))continue
     const b=bucket(r)
     if(!comparable(r)){skipped++;continue}
     b.prior++
     if(!snapshots[0].has(id))b.missing.push(annotate(r,'Ausente en el corte actual · Última observación '+date(prev.date)))
   }
   for(const [id,r] of snapshots[0]){
     if(!include(r))continue
     const b=bucket(r)
     if(comparable(r))b.measured++
     else if(paired)skipped++
     let i=0,note=paired?'Firma sin base en el mes anterior':'Sin historial consecutivo'
     while(history[i+1]&&!stopped(history[i],r)&&!stopped(history[i+1],r)&&month(history[i])-month(history[i+1])===1&&snapshots[i+1].has(id))i++
     if(i){
       const days=(Date.parse(now.date)-Date.parse(history[i].date))/86400000
       b.days.push(days)
       note=days+' días observados · '+date(history[i].date)+' a '+date(now.date)
       const before=snapshots[1].get(id)[6]
       if(before>0&&r[6]>0&&r[6]!==before){
         b[r[6]>before?'up':'down']++
         note+=(r[6]>before?' · Subió desde ':' · Bajó desde ')+money(before)
       }
     }else if(comparable(r)){
       const back=snapshots.slice(2).some(s=>s.has(id))
       b[back?'back':'first']++
       note=back?'Reaparece':'Primera observación'
     }
     b.active.push(annotate(r,note))
   }
   table.replaceChildren()
   const columns=changes?['Primera vez','Reaparecen','Continúan','Bajan precio','Suben precio','Ausentes']:['Con días','Mediana días','Promedio días','≥ 90 días','Continuidad']
   row(table.createTHead(),[by44.selectedOptions[0].textContent,'Visibles',...columns])
   const body=table.createTBody()
   const sorted=[...groups.values()].sort((a,b)=>mode==='size'?a.size-b.size:b.active.length-a.active.length||a.name.localeCompare(b.name,'es'))
   for(const b of sorted){
     const n=b.days.length
     const cells=changes?[b.first,b.back,n,b.down,b.up,b.missing.length].map(fmt):[
       fmt(n),n?fmt(med(b.days)):'—',n?fmt(Math.round(b.days.reduce((a,v)=>a+v,0)/n*10)/10):'—',
       n?fmt(b.days.filter(d=>d>=90).length):'—',b.prior?pct(100*(b.prior-b.missing.length)/b.prior):'—']
     row(body,[b.name,fmt(b.active.length),...(b.measured||b.prior?cells:columns.map(()=> '—'))])
     const tr=body.rows[body.rows.length-1]
     if(b.active.length)inventory41(tr,b.active,b.name)
     if(changes&&b.missing.length)inventory41(tr,b.missing,b.name+' · Corte anterior',tr.cells.length-1,'Ver ausentes')
   }
   if(!sorted.length)row(body,['Sin referencias observadas para estos filtros.'])
   el('hint41').textContent=paired?'Comparación con '+date(prev.date)+' · '+fmt(sorted.reduce((a,b)=>a+b.days.length,0))+' referencias con días observados. Los plazos corresponden a publicaciones todavía visibles.':'Sin historial consecutivo · '+(prev?'Falta el mes inmediatamente anterior.':'Este corte es la línea base.')+' Para medir días se requieren dos cortes mensuales consecutivos. El guion indica que aún no se puede medir.'
   if(skipped)el('hint41').textContent+=' Se excluyen de la comparación '+fmt(skipped)+' fichas de firmas sin muestra o con cobertura parcial en uno de los dos meses.'
   table.parentElement.scrollTop=0
 }
 const examples45=[
   [["El listado destaca amoblamiento y cercanía a servicios.","Incluir el atributo diferencial en el título cuando se confirme.","https://asesorarinmobiliaria.com/inmuebles/g/arriendo/?pagina=3&precioMax=4.500.000"],["En Pie de la Popa separa la administración y permite compartir.","Compartir la ficha con precio y código actualizados.","https://asesorarinmobiliaria.com/inmueble/apartamento-en-venta-pie-de-la-popa-cartagena_7503324/"]],
   [["En Pie de la Popa identifica vista interior, distribución y comercio cercano.","Explicar la orientación y el entorno antes de la visita.","https://arenasinmobiliaria.co/inmuebles/apartamento-en-arriendo-en-pie-de-la-popa-95693/"],["En Crespo identifica edificio, amoblamiento y administración.","Detallar qué mobiliario incluye el precio.","https://arenasinmobiliaria.co/inmuebles/apartamento-en-venta-en-crespo-95648/"]],
   [["La ficha de Manga en FincaRaíz señala administración incluida.","Mostrar junto al canon si la cuota se suma o ya está incluida.","https://www.fincaraiz.com.co/apartamento-en-arriendo-en-manga-cartagena/194429816"],["En Crespo, FincaRaíz presenta la cuota de administración junto al precio.","Mantener separados pago único y gasto mensual.","https://www.fincaraiz.com.co/apartamento-en-venta-en-crespo-cartagena/193741865"]],
   [["En Crespo ofrece acceso a la vista de calle y datos físicos.","Facilitar la revisión del entorno con ubicación autorizada.","https://segreramutis.co/apartamento-alquiler-crespo-cartagena-de-indias/10386530"],["En Bocagrande se pueden consultar superficie construida y administración.","Identificar la base del precio por m².","https://segreramutis.co/apartamento-venta-bocagrande-cartagena-de-indias/7323695"]],
   [["En Manga la misma ficha muestra las dos modalidades y sus precios.","Evitar duplicar fichas mixtas y resaltar la operación consultada.","https://velezpalomino.com/apartamento-venta-manga-cartagena-de-indias/8950565"],["En Cielo Mar destaca el uso turístico y el área privada.","Verificar el uso permitido antes de anunciarlo.","https://velezpalomino.com/apartamento-venta-cielo-mar-cartagena-de-indias/7088935"]],
   [["La página de apartamentos orienta sobre sectores y antigüedad de edificios.","Acompañar los resultados por barrio con una guía corta.","https://www.araujoysegovia.com/arriendos/cartagena/apartamentos/"],["En Pie de la Popa reúne fotos, video, mapa y vista de calle.","Reunir en una misma vista el inmueble y el entorno.","https://www.araujoysegovia.com/inmuebles/apartamento-en-venta-pie-de-la-popa-cartagena-c62955/"]],
   [["En Crespo figura canon mensual con un título de venta.","Validar que título, operación y precio sean coherentes.","https://byginmobiliarios.com/apartamento-arriendo-crespo-cartagena-de-indias/10216410"],["En Alameda la Victoria desglosa administración y facilita compartir.","Comprobar que se comparta la operación correcta.","https://byginmobiliarios.com/apartamento-venta-alameda-la-victoria-cartagena-de-indias/8486457"]],
   [["El sitio ofrece recibir inmuebles para alquiler. Sin ficha comparable de arriendo en el corte.","Evaluar esta propuesta al propietario en 4.6. Dejar pendiente el anuncio.","https://www.inmobiliariasaher.com/"],["La ficha permite estimar la cuota con monto inicial y plazo.","Evaluar si el simulador existente sirve al comprador y mostrar los supuestos.","https://inmobiliariasaher.com/propiedad/59ceb4f5-88c3-461d-b049-932768cd05f4"]],
   [["En Manga describe el amoblamiento y la distribución de los ambientes.","Diferenciar habitación independiente de ambiente único.","https://brisasdelmar.inmo.co/apartaestudio-alquiler-manga-cartagena-de-indias/9790596"],["En Ciudad Jardín distingue área privada y construida.","Conservar ambas superficies y etiquetar la usada en el cálculo.","https://brisasdelmar.inmo.co/apartamento-venta-ciudad-jardin-cartagena-de-indias/7987087"]],
   [["El catálogo destaca edificio y condición de amoblado en El Cabrero.","Indicar conjunto y equipamiento cuando esté autorizado.","https://ortegayasociados.inmo.co/"],["Destaca en el título el proyecto Baia Kristal y el mobiliario.","Precisar el equipamiento incluido y el valor de administración.","https://ortegayasociados.inmo.co/apartamento-venta-zona-norte-cartagena-de-indias/9613471"]],
   [["En Cielo Mar contrasta $4.000.000 sin muebles y $4.700.000 amoblado, más administración.","Mostrar ambas opciones juntas y su total mensual.","https://habitarcaribe.com/apartamento-alquiler-cielo-mar-cartagena-de-indias/10546725"],["En Puerta de las Américas identifica el sector y la cuota de administración.","Facilitar comparaciones del gasto de sostenimiento.","https://habitarcaribe.com/apartamento-venta-puerta-de-las-americas-cartagena-de-indias/5615420"]],
   [["En Ciencuadras se presenta el área privada y el sector en Veinte de Julio Sur.","Conciliar nombres del barrio y sector entre portal y ficha.","https://www.ciencuadras.com/inmueble/apartamento-en-arriendo-en-veinte-de-julio-sur-cartagena-3964540"],["La descripción en Ciencuadras anticipa piso y ausencia de ascensor.","Informar accesibilidad antes de coordinar la visita.","https://www.ciencuadras.com/inmueble/apartamento-en-venta-en-el-bosque-cartagena-3276062"]],
   [["El catálogo identifica amoblamiento. Sin ficha de arriendo en el corte.","Validar el catálogo de alquiler antes de comparar.","https://cartagenainmuebles.com.co/inmuebles/"],["En Crespo describe la distribución y propone uso para rentas cortas.","Separar uso autorizado de expectativas de rentabilidad.","https://cartagenainmuebles.com.co/inmuebles/142-apartamento-para-venta-en-crespo-cartagena-1-alcoba/"]],
   [["La ficha destaca vista a la muralla y al mar, área y parqueadero.","Usar una foto que respalde el atributo del título.","https://www.ibustamante.com/es/inmueble/22"],["La ficha distingue el metraje privado y número de habitaciones.","Mostrar el tipo de superficie junto a cada cifra.","https://ibustamante.com/es/inmueble/90"]],
   [["En Bocagrande explica la distribución del espacio abierto.","Aclarar la disposición de los ambientes con fotos ordenadas.","https://ogpropiedades.inmo.co/apartamento-alquiler-bocagrande-cartagena-de-indias/10004841"],["En Centro detalla la composición del edificio y la administración.","Explicar cómo funciona la copropiedad con información verificable.","https://ogpropiedades.inmo.co/apartamento-venta-centro-cartagena-de-indias/6160696"]],
   [["En Los Alpes el importe de la cabecera difiere del canon en la descripción de Ciencuadras.","Revisar diferencias y conceptos incluidos antes de publicar.","https://www.ciencuadras.com/inmueble/apartamento-en-arriendo-en-los-alpes-cartagena-3405215"],["En Ciencuadras describe mobiliario, iluminación y administración aproximada.","Distinguir valores estimados de cuotas confirmadas.","https://www.ciencuadras.com/inmueble/apartamento-en-venta-en-cartagena-cartagena-3596233"]]
 ]
// Corte manual. Índice de la firma, perfil, seguidores visibles, piezas del período,
// última fecha visible, enfoque y dos ejemplos con sus me gusta al momento de revisión.
 const instagram454=[
 [-1,'scinmobiliaria','1.814',0,'12/11/26','Oferta general y administración para propietarios. Ejemplos anteriores al período.',['p/DfpOI8Rikcg',6],['p/DfnnINZETV0',5]],
 [1,'arenasinmobiliaria','≈35.600',12,'28/12/26','Cuenta regional. Reels de marca y temporada. Incluye otras ciudades.',['reel/DhgPkHFs_VZ',37],['reel/DhVXje1MjMU',45]],
 [5,'araujoysegovia','9.947',12,'29/12/26','Costo de tener un inmueble vacío y video del entorno de Cartagena.',['p/DhjB6V6mcOG',10],['reel/DhgRZPeB5TN',4]],
 [2,'inmobiliariacartagena','7.207',12,'29/12/26','Orientación al comprador y apartamento en venta en La Boquilla.',['p/DhiWWNRP2SP',3],['p/DhgueTBjeFk',3]],
 [6,'byginmobiliarios','803',10,'28/12/26','Apartamentos en venta con área, sector y atributos destacados.',['p/DhgCtsVH8WC',2],['p/DhTKvMzh4PG',2]],
 [4,'velezpalomino','≈12.600',6,'28/12/26','Ventas identificadas por edificio y sector. Comentarios visibles.',['p/DhfypqnEVHJ',1],['p/DhG_svEkQt5',5]],
 [10,'habitarcaribeinmobiliaria','5.590',3,'06/12/26','Venta por proyecto y palabra clave para pedir información por mensaje.',['p/Dgm5f80jJZs',7],['p/DghnSuLDQBg',10]],
 [14,'ogrealtypartners','3.324',1,'24/12/26','Saludo de temporada. El segundo ejemplo es de noviembre y trata de inversión.',['reel/DhWcbFHim6D',2],['reel/Df8ZbBOiU6L',4]],
 [13,'inmobustamante','434',0,'31/12/25','Perfil de empresa familiar. Sin muestra reciente para evaluar interacción.'],
 [12,'cartagenainmuebles','320',0,'25/07/25','Perfil orientado a compra, venta e inversión.'],
 [0,'asesorar_inmobiliaria','1.084',0,'31/12/24','Perfil de arriendos, ventas, avalúos y proyectos.'],
 [3,'inmobiliariasegreramutis','1.410',0,'04/09/24','Destacados de ventas, servicios, avalúos y proyectos.'],
 [9,null,null,null,null,'El enlace a Instagram del sitio de la firma figuraba como no disponible.'],
 [7,null,null,null,null,'Pendiente confirmar el perfil oficial de Cartagena.'],
 [8,null,null,null,null,'El perfil encontrado en directorio no estaba disponible. Validar identidad.'],
 [11,null,null,null,null,'Pendiente validar el perfil de la inmobiliaria local.'],
 [15,null,null,null,null,'Confirmar el nombre de la cuenta para evitar homónimos.']
 ]
 // Corte manual. Cada cuenta se identifica por el índice del catálogo de 4.1.
 const peers454={
   '-1':{fb:['1.998'],yt:['162','sucasainmobiliariaskc'],tt:['454','skcsucasainmobiliaria'],clips:[
     ['t','7688862703959461140','Guardián · 3.529 vistas'],['t','7676594043962264853','El Laguito · 246'],['y','QvfCkcAOQyo','Canapote · 54'],['y','PzTZtpKHB6c','Territorio Mío · 292']],
     idea:['Guardián explica el costo del primer mes. Pedir barrio y presupuesto por privado.','Probar un título con presupuesto, sector y área antes del código.']},
   0:{yt:['Canal','asesorarinmobiliariadecolo9377'],clips:[['y','ftgCrtl0e4o','Bodega en Pie de la Popa · 25 vistas'],['y','gWNR7XPLbOY','Amoblado en Crespo · 242']],
     idea:['Filmar acceso de carga, altura y área útil de una bodega.','Mostrar qué muebles quedan incluidos en el precio.']},
   1:{tt:['4.164','arenasinmobiliaria'],clips:[['t','7555635551840324876','Humor de oficina · ≈2,8 millones de vistas'],['t','7509162367775673605','Apodos del equipo · ≈1,1 millones']],
     note:'Cuenta regional. Videos fijados de humor. Dos canales de YouTube con nombres similares, sin consolidar.',
     idea:['Escenificar el error de olvidar la administración al presupuestar.','Mostrar con humor qué cambia al comparar área privada y construida.']},
   2:{fb:['≈3.600','inmobiliaria.c.ltda'],tt:['51','inmobiliaria_cartagena'],clips:[['t','7434272621971148087','Arriendo en El Cabrero · 284 vistas'],['t','7441308622300122423','Venta en Manzanillo · 321']],
     idea:['Abrir con operación y barrio y cerrar con el costo mensual total.','Probar una serie por barrio con una ficha de decisión por inmueble.']},
   3:{fb:['≈5.300','inmobiliariasegreramutis'],yt:['688','Segreramutis'],tt:['70','inmobiliariasegreramutis'],clips:[['y','GANLMJBnqbI','Géminis · ≈3.400 vistas'],['y','naoNDI__GSQ','Recorrido de zonas comunes · 787'],['t','7269087660008918277','Local y oficina en Manga y Bocagrande']],
     note:'Los dos videos de YouTube tienen más de nueve años.',
     idea:['Separar el recorrido del local y el flujo de acceso de clientes.','Dedicar un segundo video a lo que cubre la administración.']},
   4:{fb:['≈1.700','velezpalomino'],tt:['514','velezpalomino'],clips:[['t','7632070086752210196','Claro de Luna · 6.219 vistas'],['t','7632753391101299988','H2 · 2.171'],['t','7634553788954610965','Karibana · 1.425']],
     note:'Claro de Luna identifica edificio, 343,84 m², 3 alcobas, 4 baños, 3 garajes, estrato 6 y código. Venta de $4.800 millones y canon de $24 millones.',
     idea:['Mostrar canon, área y parqueaderos desde el inicio. Invitar a pedir el costo total.','Probar una ficha de estrato 5 o 6 con precio y área, seguida de dos comparables.']},
   5:{fb:['≈21.000','araujoysegovia'],tt:['553','araujoysegovia'],yt:['362','araujoysegovia'],clips:[['s','N8d36tA4_Pw','Captación para arriendo · 42 vistas'],['s','k6ESJhVEMv0','Captación para venta · 73'],['t','7704065659885325575','Venta en El Cabrero · 679'],['t','7710009287434620166','Servicio al vendedor · 214']],
     idea:['Dirigir una pieza al propietario con un ejemplo del informe de promoción.','Explicar cómo se prepara el rango de venta y ofrecer una revisión.']},
   6:{fb:['8','byginmobiliarios'],tt:['765','byginmobiliarios'],clips:[['t','7383445480006683910','Video visible · 379 vistas']],
     note:'Solo una pieza visible en esta lectura de TikTok. Muestra insuficiente para inferir regularidad.',
     idea:['Ensayar una ficha de arriendo con disponibilidad fechada.','Usar una foto por atributo y especificar el área que se vende.']},
   7:{note:'Sin perfil social local verificado. Referencia web de 4.5.2.',idea:['Invitar al propietario a solicitar la revisión de su canon.','Explicar una cuota estimada con monto inicial y plazo explícitos.']},
   8:{tt:['497','inmo_brisasdelmar'],clips:[['t','7698877350334827777','Comprar o arrendar en El Laguito · 238 vistas'],['t','7702112883965988117','Venta de dos habitaciones · 316']],
     idea:['Probar la pregunta ¿arrendar o comprar? con respuesta separada por interés.','Contrastar dos alternativas del mismo sector con gastos verificados.']},
   9:{fb:['284','ortegayasociadosrealestate'],yt:['20','inmobiliariaortegaortega'],clips:[['y','lv8us_YduQc','Terra Nova · 850 m², 5 habitaciones, amoblada · 690 vistas'],['y','u4WmvjJsD-E','Baia Kristal · 145']],
     idea:['Usar un título con área, habitaciones y amoblamiento.','Poner zona y características identificables antes del código interno.']},
   10:{fb:['≈3.200','HabitarCaribe'],yt:['≈2.040','habitarcaribeinmobiliaria5858'],tt:['510','habitarcaribe'],clips:[['y','xk7dPebQXxo','Seminario Baltique · ≈4.600 vistas'],['y','oDGlL-Tf4Fc','Seminario Sunno · 92'],['y','0OX8DoL3aJ4','Cinco propiedades de Cartagena · 666'],['t','7530991688676805944','Orientación al comprador · 162']],
     note:'Ambos seminarios aparecían con unos dos años de antigüedad. El formato por sí solo no explica la diferencia.',
     idea:['Comparar amoblado y sin muebles con el costo mensual desglosado.','Probar una sesión de preguntas por proyecto y ofrecer ficha comparativa.']},
   11:{note:'Sin perfil social inequívoco. Referencia de portal en 4.5.2.',idea:['Distinguir los tipos de área en una ficha explicativa.','Mostrar piso y acceso antes de solicitar la visita.']},
   12:{yt:['Canal','cartagenainmuebles4052'],clips:[['y','ME2lbsC0WTY','Venta Zona Norte · 7 vistas'],['y','BZTc6_6Mjn4','Penthouse dúplex · 6']],
     note:'Muestra histórica de hace siete años. Sin cifra de suscriptores verificable.',
     idea:['Incluir sector y canon para evitar títulos genéricos.','Probar un título que distinga un dúplex por ubicación y área.']},
   13:{fb:['≈1.000','inmobustamante'],note:'Su presentación en Facebook destaca la historia familiar desde 1977 y el cuidado del patrimonio.',
     idea:['Presentar al responsable del seguimiento del inmueble.','Explicar cómo se acompaña al vendedor desde la valoración hasta la entrega.']},
   14:{fb:['687','ogrealtypartners'],tt:['101','ogrealtypartners'],clips:[['t','7720443798236548373','Casa en arriendo de cuatro niveles · 567 vistas'],['t','7702492624283929876','Transformación de Getsemaní · 758'],['t','7723110718173629717','Saludo de temporada · 192']],
     idea:['Mostrar nivel por nivel para que el interesado evalúe la distribución.','Explicar qué cambió en el sector con evidencia y sin prometer valorización.']},
   15:{yt:['265','inmobiliariadiazcastro3026'],clips:[['y','8kfPtTuZBH4','Institucional nacional · 448.457 vistas'],['y','wpQYDb0M3Xc','Apartamento en Troncal, Cartagena']],
     note:'La pieza institucional tiene unos cinco años. No se conoce la pauta ni qué fracción corresponde a Cartagena.',
     idea:['Separar contenidos institucionales y solicitudes de visita por barrio.','Mantener una lista de reproducción específica para Cartagena.']}
 }
 const linkedin454={
   '-1':['sucasainmobiliaria','SKC · Esencia Inmobiliaria y dos vacantes visibles. Convertir un estudio de la revista en una invitación a reunión.'],
   0:['asesorar-inmobiliaria-de-colombia','Directorio con enlace al sitio. No se identificó una campaña empresarial.'],
   1:['arenasinmobiliaria','Distingue vivienda, industria y comercio en dos ciudades. Segmentar por actividad de la empresa.'],
   2:['inmobiliaria-cartagena','Trayectoria local y discreción. Documentar un caso de propietario sin identificarlo.'],
   3:['inmobiliaria-segrera-mutis','Destaca ubicación, avalúos y gerencia de proyectos. Mostrar qué datos sustentan una valoración.'],
   5:['araujo-y-segovia','Compara vender y arrendar y presenta Pásaje Dager a inversionistas. Probar dos escenarios con datos propios.']
 }
 function peerTable454(){
   const body=el('peerBody454'),filter=el('peerFilter454').value
   body.replaceChildren()
   for(const id of [-1,...firms.keys()]){
     const p=peers454[id],ig=instagram454.find(x=>x[0]===id)
     if(id!==-1&&filter!==''&&Number(filter)!==id)continue
     const profile=(data,base)=>data?.[1]?outbound(data[0],base+data[1]):data?.[0]||'N/D'
     const detail=document.createElement('details'),summary=document.createElement('summary')
     summary.textContent=p.clips?'Ver ejemplos ('+p.clips.length+')':'Ver referencia'
     detail.append(summary)
     for(const [kind,key,label] of p.clips||[]){
       const url=kind==='t'?'https://www.tiktok.com/@'+p.tt[1]+'/video/'+key:kind==='s'?'https://www.youtube.com/shorts/'+key:'https://www.youtube.com/watch?v='+key
       detail.append(outbound((kind==='t'?'TikTok · ':'YouTube · ')+label,url),document.createElement('br'))
     }
     if(linkedin454[id])detail.append(text('LinkedIn · '+linkedin454[id][1]))
     if(p.note)detail.append(text(p.note))
     if(!p.clips&&!p.fb)detail.append(document.createElement('br'),outbound('Fuente de 4.5.2',examples45[id][op][2]))
     row(body,[firms[id]||'SuCasa',profile(p.yt,'https://www.youtube.com/@'),profile(p.tt,'https://www.tiktok.com/@'),profile([ig[2],ig[1]],'https://www.instagram.com/'),profile(p.fb,'https://www.facebook.com/'),linkedin454[id]?outbound('Página','https://co.linkedin.com/company/'+linkedin454[id][0]):'N/D',detail,p.idea[op]])
   }
   el('idea454').textContent='Prueba para SuCasa · '+line()
 }
 options(el('peerFilter454'),firms.map((name,i)=>[i,name]).sort((a,b)=>a[1].localeCompare(b[1],'es')),'Las 16 firmas')
 el('peerFilter454').onchange=peerTable454
 const cuts454=JSON.parse(el('igHistory454').textContent)
 const dates454=Object.keys(cuts454).sort().reverse()
 options(el('month454'),dates454.map(d=>[d,date(d)]))
 const number454=v=>v==null?'N/D':fmt(v)

 const plans454=JSON.parse(el('plan454').textContent)
 function goals454(){
   const mode=op?'venta':'arriendo',plan=plans454?.[mode]

   el('planBox454').hidden=!plan
   el('planTitle454').textContent=plan?line()+' · Metas anuales '+plan.year+' · '+(plan.version?'Versión '+plan.version:plan.year===2027?'Propuesta piloto':'Por definir'):'Metas no disponibles'
   if(!plan)return
   const body=el('targets454')
   body.replaceChildren()
   for(const [name,v] of Object.entries(plan.values)){
     row(body,[name,number454(v.contacts),number454(v.listings),v.conversion==null?'—':pct(v.conversion),v.quality==null?'—':pct(v.quality)])
   }
   if(plan.business){
     const t=plan.business
     el('business162').textContent='LinkedIn · Primer trimestre · '+(t.posts??'—')+' publicaciones/mes · '+(t.talks??'—')+' conversaciones calificadas y '+(t.meetings??'—')+' reuniones en el trimestre.'
   }
   el('edit454').href='?view=markets&focus=review&panel16=1&year='+plan.year+'&month=0&line='+mode+'&scope='+mode+'&config18=1&block18=program#config18'
 }
 let socialTab=0,request454=0
 const lessons454=[
   ['¿Las publicaciones generan oportunidades para SuCasa?', 'Compare la presencia pública en 4.5.4.2 y 4.5.4.3. En 4.5.4.4 y 4.5.4.5 contraste demanda, propietarios y cierres. Antes de decidir dónde invertir, revise costos y calidad del registro.'],
   ['¿Nuestra audiencia crece frente a las otras inmobiliarias?', 'Instagram por cuenta completa, compartido entre operaciones. Verde si crece frente al corte anterior, amarillo si permanece igual y rojo si baja. Gris si falta una base positiva comparable. Revise el redondeo antes de interpretar cambios pequeños.'],
   ['¿Quién publica y qué reacción obtiene?', 'Muestra fija de Instagram. Verde indica actividad visible en 30 días, amarillo ninguna en las piezas revisadas y gris perfil pendiente. Compare contenidos con antigüedad similar. La interacción pública no permite asignar clientes a una operación.'],
   ['¿Qué medios traen interesados y cuáles aportan inmuebles?', 'Las búsquedas miden solicitudes y las captaciones miden fichas nuevas. Los contactos únicos y oportunidades calificadas por pieza siguen pendientes de Comercial. Verde si hay actividad en ambos frentes, amarillo en uno y rojo en ninguno. Gris si falta información.'],
   ['¿Cuántas búsquedas llegaron a negocio?', 'Conversión = búsquedas con negocio ÷ búsquedas de la misma fila. Verde con cierres, amarillo con visitas sin cierre, rojo sin visitas ni cierre y gris sin búsquedas o datos suficientes. Revise el volumen y el tiempo de maduración antes de comparar.'],
   ['¿Cuánto cuesta conseguir un resultado?', 'Divida el gasto conciliado de la pieza por sus contactos, visitas o negocios únicos. Retorno = (margen antes de pauta − gasto) ÷ gasto × 100. Si falta atribución o el divisor es cero, muestre N/D. El precio del inmueble no equivale al ingreso de SuCasa.'],
   ['¿Podemos identificar el origen de cada búsqueda?', 'Cobertura = búsquedas con un primer medio inequívoco ÷ total de búsquedas. Verde si todas tienen origen, amarillo si solo algunas, rojo si ninguna y gris sin base. Active otros medios para ver Sin dato y Por conciliar. Identificar el medio todavía no identifica la publicación.']
 ]
 function light454(i,label){
   const node=text(label)
   node.className='light41 l'+i
   return node
 }
 const pending454=()=>light454(0,'Sin base')
 nav41('tabs454').forEach((btn,i)=>{
   btn.title=lessons454[i][0]
   btn.onclick=()=>{socialTab=i;render454()}
 })
 function history454(){
   const d=el('month454').value,idx=dates454.indexOf(d)
   const older=dates454[idx+1]
   const body=el('growth454')
   body.replaceChildren()
   const now=cuts454[d]||{},prior=cuts454[older]||{}
   const delta=id=>now[id]?.followers!=null&&prior[id]?.followers>0&&now[id].user===prior[id].user?100*(now[id].followers/prior[id].followers-1):null
   const skc=delta(-1)
   el('base454').textContent=older?'Comparación con '+date(older)+' · Diferencia en puntos porcentuales frente a SuCasa.':'Línea base. La variación requiere un corte anterior de la misma cuenta.'
   for(const id of [-1,...firms.keys()]){
     const item=now[id],v=delta(id)
     row(body,[firms[id]||'SuCasa',number454(prior[id]?.followers),(item?.rounded?'≈ ':'')+number454(item?.followers),v==null?'—':pct(v),v==null||skc==null||id===-1?'—':fmt(Math.round((v-skc)*100)/100)+' pp',number454(item?.visible),v==null?pending454():v>0?light454(3,"Crece"):v<0?light454(1,"Baja"):light454(2,"Estable")])
   }
 }
 el('month454').onchange=history454
 const loaded454=new Map()
 const today454=new Date()
 const recent454=today454.getFullYear()-(today454.getMonth()===0?1:0)
 options(el('annual454'),Array.from({length:Math.max(1,recent454-2023)},(_,i)=>[recent454-i,(recent454-i-1)+' y '+(recent454-i)]))
 async function results454(){
   const seq=++request454
   const columns={
     3:['Búsquedas','Captaciones solo de la línea','Mixtas','Actividad'],
     4:['Búsquedas','Visitas registradas','Búsquedas con negocio','Conversión','Avance'],
     6:['Búsquedas','Primer medio identificado','Por revisar','Cobertura','Registro']
   }[socialTab]
   if(!columns)return
   const head=el('heading454')
   head.replaceChildren()
   const year=+el('annual454').value,mode=op?'venta':'arriendo',key=year+mode
   const goal=plans454?.[mode]
   const compare=goal&&[year,year-1].includes(goal.year)
   row(head,['Medio','Año',...columns,...(compare?[socialTab===3?'Meta anual de captaciones':'Meta anual (%)']:[])])
   const info=el('resultNote454'),body=el('commercial454')
   body.replaceChildren()
   info.textContent='Consultando '+line()+' en 2.2.3 y 3.3.2…'
   if(!loaded454.has(key))loaded454.set(key,Promise.all([year-1,year].map(async y=>{
     const params=new URLSearchParams({view:'markets',line:mode,social454:1,baseYear:year,sampleYear:y})
     try{
       const res=await fetch(location.pathname+'?'+params)
       if(res.ok){const data=await res.json();if(data.year===y&&data.rows)return data}
     }catch{}
     return null
   })))
   const pair=await loaded454.get(key)
   if(seq!==request454||key!==el('annual454').value+(op?'venta':'arriendo'))return
   body.replaceChildren()
   const sample=pair.find(Boolean)
   if(pair.some(x=>!x||x.rows.Instagram.some(n=>n==null)))loaded454.delete(key)
   if(!sample){info.textContent='Datos no disponibles. Vuelva a consultar.';return}
   const until=new Date(2000,sample.cut-1,1).toLocaleString('es-CO',{month:'long'})
   info.textContent=line()+' · Enero a '+until+' en ambos años. N/D indica información pendiente. Cero indica que no se registraron casos bajo esa etiqueta.'
   for(const name of Object.keys(sample.rows)){
     if(!el('other454').checked&&!['Instagram','Facebook','YouTube','TikTok','LinkedIn'].includes(name))continue
     pair.forEach((x,j)=>{
       const [search,capt,mix,visits,wins,first]=x?.rows[name]||[]
       let cells
       const ratio=n=>search>0&&n!=null?pct(100*n/search):'N/D'
       if(socialTab===3){
         const active=capt+mix>0
         cells=[number454(search),number454(capt),number454(mix),
           [search,capt,mix].some(n=>n==null)?pending454():search&&active?light454(3,'Ambos'):search||active?light454(2,search?'Solo demanda':'Solo captación'):light454(1,'Sin actividad')]
       }else if(socialTab===4){
         cells=[number454(search),number454(visits),number454(wins),ratio(wins),
           !search||wins==null?pending454():wins?light454(3,'Con negocio'):visits==null?pending454():visits?light454(2,'Sin cierre'):light454(1,'Sin visita')]
       }else{
         cells=[number454(search),number454(first),number454(search==null||first==null?null:search-first),ratio(first),
           !search||first==null?pending454():first===search?light454(3,'Completo'):first?light454(2,'Parcial'):light454(1,'Sin origen')]
       }
       if(compare){
         const target=goal.year===year-1+j?goal.values[name]:null
         const value=target?.[{3:'listings',4:'conversion',6:'quality'}[socialTab]]
         const actual=socialTab===3?capt:search>0&&wins!=null&&first!=null?100*(socialTab===4?wins:first)/search:null
         if(value==null)cells.push('—')
         else if(value===0)cells.push('Sin cuota')
         else{
           const label=socialTab===3?fmt(value):pct(value)
           const note=actual==null?'Sin base':!goal.version?'Propuesta':actual>=value?'Alcanzada':sample.cut<12?'En curso':'Por debajo'
           cells.push(text(label,note))
         }
       }
       row(body,[name,String(year-1+j),...cells])
     })
   }
 }
 el('annual454').onchange=el('other454').onchange=results454
 el('refresh454').onclick=()=>{loaded454.clear();results454()}
 function render454(){
   nav41('tabs454').forEach((btn,i)=>btn.setAttribute('aria-pressed',String(i===socialTab)))
   el('title454').textContent=line()+' · '+lessons454[socialTab][0]
   el('guide454').textContent=lessons454[socialTab][1]
   const panel=['intro','presence','posts','commercialBox','commercialBox','cost','commercialBox'][socialTab]
   for(const id of ['intro','presence','posts','commercialBox','cost'])el(id+'454').hidden=id!==panel
   ++request454
   const path454='?view=markets&focus=demand&trend=1&year=2027&month=0&actions=content&line='+(op?'venta':'arriendo')
   el('strategy454').href=path454+'#acciones-mercadeo'
   el('series454').href=path454+'&series=guardian#acciones-mercadeo'
   el('videoSale454').hidden=!op
   el('videoRent454').hidden=!!op
   if(panel==='intro')return goals454()
   if(panel==='commercialBox')return results454()
   if(panel==='presence')return history454()
   if(panel!=='posts')return
   peerTable454()
   const body=el('ig454')
   body.replaceChildren()
   for(const [id,user,followers,n,last,note,...posts] of instagram454){
     if(el('filter454').value==='active'&&id!==-1&&!n)continue
     if(el('filter454').value==='pending'&&user)continue
     const source='https://www.instagram.com/'+user+'/'
     const name=id===-1?'SuCasa':firms[id]
     const linked=document.createElement('span')
     for(const [slug,likes] of posts)linked.append(outbound(likes+' ♥',source+slug+'/'))
     row(body,[user?outbound(name,source):name,followers||'N/D',n===null?'N/D':n?('≥ '+n):'0 visibles',last||'—',note,posts.length?linked:'N/D',n==null?pending454():n?light454(3,'Visible'):light454(2,'Revisar')])
   }
 }
 el('filter454').onchange=render454
 let view45=0
 function promotion45(){
   el('promotion45').hidden=tab!==9
   if(tab!==9)return
   nav41('tabs45').forEach((b,i)=>b.setAttribute('aria-pressed',String(i===view45)))
   el('compare45').hidden=view45!==1
   el('trial45').hidden=view45!==2
   el('social454').hidden=view45!==3
   if(view45===3){
     render454()
     el('focus454').textContent=op?'Ventas · Probar títulos con barrio, área y precio, y una palabra clave por proyecto. En diciembre, 56 vistas por video de venta identificado.':'Arriendos · Probar recorridos con canon total y sector. Para captar, explicar al propietario el costo de tener el inmueble vacío. En diciembre, 76,5 vistas por video de arriendo identificado.'
     el('focus454').textContent+=' Promedios de YouTube del 1 al 29. La tabla de Instagram incluye ambas operaciones.'
   }
   for(const child of el('trial45').querySelectorAll('[data-mode]'))child.hidden=Number(child.dataset.mode)!==op
   if(view45!==1)return
   const body=el('sample45')
   body.replaceChildren()
   examples45.forEach((pair,i)=>{
     if(el('exampleFirm45').value!==''&&Number(el('exampleFirm45').value)!==i)return
     const [finding,idea,url]=pair[op]
     row(body,[firms[i],finding,idea,outbound([2,11,15].includes(i)?'Portal':'Sitio de la firma',url)])
   })
 }
 options(el('exampleFirm45'),firms.map((name,i)=>[i,name]).sort((a,b)=>a[1].localeCompare(b[1],'es')),'Las 16 inmobiliarias')
 el('exampleFirm45').onchange=promotion45
 nav41('tabs45').forEach((b,i)=>b.onclick=()=>{view45=i;render()})
 const lessons41={
   1:['¿Quién publica más en el segmento elegido?','La participación divide las referencias de la firma entre todas las observadas con esos filtros. Revise las fichas para identificar competidores del mismo producto. Un inmueble puede aparecer en varias firmas.'],
   2:['¿Quién tiene mayor presencia en cada barrio?','La base incluye todas las firmas del barrio. La participación y el precio por m² corresponden a la firma de la fila. Si dos empatan, compare sus fichas por separado.'],
   3:['¿Cuánto se pide por m² en inmuebles similares?','La fila muestra la mediana de los precios por m² anunciados. Abra Ver inmuebles y elija un rango para comparar tamaños similares. Revise si el área es de terreno o construida y si el precio incluye administración. Un precio publicado puede diferir del cierre.'],
   4:['Rotación visible mide cómo cambia la oferta publicada entre cortes.','Elija una firma y compare su participación mensual. Pasar del 12 % al 9 % equivale a perder 3 puntos porcentuales. Revise códigos entre cortes similares. Una baja puede deberse a retiros o a menor cobertura. Con un corte no se puede estimar permanencia ni confirmar negocios.'],
   9:['¿Cómo presenta la competencia sus inmuebles y qué puede probar SuCasa?','El corte mide barrio, precio y área. La revisión cualitativa compara ejemplos publicados y las pruebas proponen cómo medir mejoras en SuCasa. Abra las fichas y contraste fotos, video y descripción en la fuente. En Redes sociales consulte la muestra pública y los datos internos de SuCasa. La exposición por sí sola no demuestra ventas.'],
   10:['¿Qué ofrece cada firma para que un propietario le confíe su inmueble?','Use esta guía para comparar servicios y condiciones comerciales. Todavía no hay una base verificada por firma ni un formulario para guardar la comparación.'],
   11:['¿Cómo convertir una necesidad descubierta en una gestión de captación?','Parta del perfil priorizado y confirme su vigencia. Una publicación externa es una pista. Para ofrecerla hay que validar la autorización correspondiente.'],
   13:['¿Qué perfiles atender primero esta semana?','El cupo semanal limita los perfiles seleccionados. Abra el cálculo y contraste las fichas con la necesidad antes de asignar gestiones. Un perfil puede requerir varios inmuebles.'],
   6:['¿Qué pidieron los clientes y qué opciones encontramos?','Las solicitudes muestran interés registrado. Revise presupuesto y requisitos faltantes antes de interpretar una coincidencia. Una ficha puede servir a varias solicitudes.'],
   5:['¿Cuántas opciones faltan para cubrir la necesidad del 3.2?','Separe cotizables de pendientes. Los anuncios externos del barrio y tipo pueden quedar fuera del presupuesto. Lea la etiqueta de cada ficha y contraste el estrato o uso.'],
   12:['¿Dónde hay una oportunidad de captación concreta?','Priorice las coincidencias completas y valide disponibilidad. En las parciales faltan datos. Una alternativa negociable supera el presupuesto dentro del margen elegido.'],
   7:['¿Existe oferta para una búsqueda específica?','Elija las condiciones del cliente. Pruebe cambiar un requisito a la vez para identificar la restricción. Una alternativa fuera de presupuesto exige confirmación.'],
   14:['¿Qué factores determinan el orden de atención?','Los pesos distribuyen 100 puntos. El cupo define la capacidad semanal de la operación seleccionada. Ajustarlos cambia la prioridad de las filas, sin alterar la demanda original.'],
   15:['¿Cómo se distribuyen las necesidades?','Elija filas, columnas y medida. Ver inmuebles reúne las fichas distintas vinculadas a los perfiles de la fila. El número de perfiles, cupos o consultas puede diferir de la cantidad de fichas.']
 }
 let profit42=params47.get('tab42')==='profit',opportunity42=profit42,audit42=false
 if(profit42)tab=2
 const history42=new Map()
 function deals42(){
   const key=op47()
   if(history42.has(key))return history42.get(key)
   history42.set(key,null)
   const q=new URLSearchParams({view:'markets',focus:'inventory',line:key,year:year47,month:month47,compare318:1,territory42:1})
   fetch(location.pathname+'?'+q,{cache:'no-store'}).then(res=>res.ok?res.json():null).then(data=>{
     const end=data?.through,y=Number(year47),a=data?.years?.[y],b=data?.years?.[y-1]
     if(!end||!a||end<12&&!b)throw Error()
     history42.set(key,{end,periods:end===12?[[y,a]]:[[y-1,b],[y,a]],complete:a.complete&&(end===12||b.complete),rows:[...a.rows,...(end===12?[]:b.rows.filter(r=>r[6]>end))]})
   }).catch(()=>history42.set(key,{})).finally(()=>{if(areasMode42()&&profit42&&key===op47())render()})
   return null
 }
 function medianDays42(values){
   const sorted=values.filter(Number.isFinite).sort((a,b)=>a-b),n=sorted.length
   return n>=3?(sorted[(n-1)>>1]+sorted[n>>1])/2:null
 }
 function rentSignal42(v,target,count,days,reference,complete,margin){
   const missing=[]
   if(!v.n)missing.push('Sin líder observado')
   else if(!Number.isFinite(target))missing.push('Meta pendiente')
   if(!v.verified)missing.push('Validar solicitudes')
   if(!complete)missing.push('Histórico pendiente')
   else if(days===null||reference===null)missing.push('Faltan plazos')
   if(margin<0)return ['l1','Limitar','Contribución negativa']
   if(margin===null&&Number.isFinite(target))missing.push('Margen pendiente')
   const review=[]
   if(v.total<3)review.push('Menos de 3 búsquedas')
   if(v.verified&&!v.gap)review.push('Demanda directa cubierta')
   if(days!==null&&reference!==null&&days>reference)review.push('Rotación más lenta')
   if(complete&&count<target)review.push('Meta superior al histórico')
   if(margin===0)review.push('En equilibrio')
   if(missing.length){
     const first=complete&&days!==null&&reference!==null&&days<=reference&&v.total>=3&&v.n>=5&&count>=target&&!v.verified
     return ['l0',first?'Validar primero':'Por validar',[...missing,...review].join(' · ')]
   }
   if(review.length)return ['l2','Revisar',review.join(' · ')]
   if(v.n<5)return ['blue42','Explorar','Confirmar la muestra externa']
   return ['l3','Liderar',v.ready>v.lead?'Proteger la ventaja':'Priorizar la brecha']
 }
 function rentCell42(v,target,count,days,reference,complete){
   const host=document.createElement('div'),badge=document.createElement('span'),reason=document.createElement('small')
   host.append(badge,reason)
   function show(amount){
     const [color,label,why]=rentSignal42(v,target,count,days,reference,complete,amount)
     badge.className='light41 '+color;badge.textContent=label;reason.textContent=why
   }
   show(null)
   if(Number.isFinite(target))host.append(estimate42(target,show))
   return host
 }
 function estimate42(target,show=()=>{}){
   const box=document.createElement('details'),title=document.createElement('summary'),result=document.createElement('p')
   title.textContent='Simular margen';box.append(title)
   const inputs=['Ingreso SKC por cierre','Costo directo por cierre','Captación y promoción anual'].map(name=>{
     const field=document.createElement('input'),label=document.createElement('label')
     field.type='number';field.min='0';field.placeholder='COP';field.style.width='145px'
     label.append(name,field);box.append(label,document.createElement('br'));return field
   })
   function update(){
     if(inputs.some(i=>!i.value||!i.validity.valid)){show(null);result.textContent='Complete los tres valores en pesos. Use 0 solo si está confirmado.';return}
     const [income,cost,annual]=inputs.map(i=>+i.value),unit=income-cost,total=unit*target-annual
     show(total)
     result.textContent=target+' cierres · Contribución estimada $ '+fmt(total)+(unit>0?' · Cierres para equilibrio · '+Math.ceil(annual/unit)+'.':' · Sin aporte positivo por negocio.')
   }
   inputs.forEach(i=>i.oninput=update);box.append(result);update();return box
 }
 el('profit42').onclick=()=>{profit42=true;opportunity42=true;map41=false;if(history42.get(op47())&&!history42.get(op47()).rows)history42.delete(op47());resetCache42();render()}
 const areasMode42=()=>tab===2&&opportunity42
 el('strategy42').onclick=()=>{profit42=false;map41=true;opportunity42=true;resetCache42();render()}
 el('decision42').onchange=render
 el('lens42').onchange=render
 function resetCache42(){
   for(const [k,v] of cache47)if(v&&!v.rows&&!v.stock)cache47.delete(k)
 }
 // Recuento puntual por posición del directorio. No extrapolar a otros cortes.
 const auditDec42=[[316, 801], [263, 367], [215, 352, "https://www.aptologia.com/inmobiliarias/cartagena/inmobiliaria-cartagena-ltda"], [134, 421], [13, 309], [186, 153], [13, 234], [12, 321, "https://www.aptologia.com/inmobiliarias/cartagena/inmobiliaria-saher"], [178, 223], [1, 83], [12, 191], [118, 134, "https://www.aptologia.com/inmobiliarias/cartagena/inmobiliaria-viviendas-sas"], [null, 88, "https://cartagenainmuebles.com.co/inmuebles/"], [18, 11, "https://ibustamante.com/es/inmuebles"], [154, 330], [48, 91, "https://www.aptologia.com/inmobiliarias/cartagena/organizacion-inmobiliaria-diaz-castro"]]
 function sources42(current,data){
   const checked=current.date==='2026-12-29'

   table.replaceChildren()
   el('hint41').textContent='Fuentes del corte. Abra una ficha de ejemplo o el detalle de cada firma. S/O significa sin observación. '+(checked?'Origen cuenta códigos visibles en las páginas revisadas. Aptología es una referencia anterior y no permite medir recuperación. Valide ciudad y duplicados antes de incorporar diferencias.':'Conciliación de origen pendiente para este corte.')
   row(table.createTHead(),['Firma','Fuente y ejemplo','En SuCasa','Origen visible','Sin precio','Sin área','Ubicación por validar','Control'])
   const body=table.createTBody()
   firms.forEach((name,id)=>{
     const list=data.filter(r=>r[0]===id),sources=new Map(),box=document.createElement('div')
     for(const r of list.length?list:current.rows.filter(r=>r[0]===id)){
       try{const u=new URL(r[5]);if(u.protocol==='https:')sources.set(u.hostname,u.href)}catch{}
     }
     for(const [host,link] of sources)box.append(outbound(host,link),document.createElement('br'))
     const state=current.date!=='2026-12-29'?'Conciliar origen':({2:'Muestra de portal',7:'Muestra parcial',11:'Muestra de portal',12:'Primera página',13:'Revisar paginación',15:'Muestra de portal',3:'Conciliar dos dominios'})[id]||'Validar total'
     const [a,b,link]=auditDec42[id],base=op47()==='arriendo'?a:b,portal=[2,7,11,15].includes(id)
     if(checked&&link)box.append(outbound(portal?'Aptología':'Catálogo',link))
     const note=portal?'Aptología · 26/11/26':id===12||id===13?'Catálogo · 30/12/26':'Páginas del 29/12/26'
     const control=portal?'Validar con catálogo':id===12?'89 enlaces · 1 operación por validar':id===13?'28 fichas · 1 mixta':base===list.length?'Coincide en páginas revisadas':(base-list.length)+' códigos por revisar'
     row(body,[name,box,list.length||'S/O',checked?text(base??'Por validar',note):'—',...[(r)=>!r[6],r=>!r[7],r=>r[3]==='Ubicación por validar'].map(f=>list.length?list.filter(f).length:'—'),checked?control:list.length?state:'Fuente de otra operación'])
     if(list.length)inventory41(body.rows[body.rows.length-1],list,name)
   })
   table.parentElement.scrollTop=0
 }
 function goal42(v,cfg,economy=false){
   if(!cfg)return settingsError47?'Metas sin verificar':'Consultando metas…'
   if(!v.lead)return 'Validar presencia'
   const rates=cfg.values,extra=v.n<=30?rates.small:v.n<=100?rates.medium:rates.large
   const target=Math.ceil(v.lead*(100+extra)/100),gap=Math.max(0,target-v.ready)
   const renew=Math.min(gap,v.renew),base=Math.max(v.ready,target)
   if(economy)return Math.ceil(base*rates.close/100)
   const box=document.createElement('details'),title=document.createElement('summary')
   title.textContent=target+' cotizables · '+(gap?'faltan '+gap:'mantener')
   box.append(title,text(v.lead+' + '+extra+' % · '+v.n+' externas',renew+' por renovar · '+(gap-renew)+' por captar si se recuperan · '+gap+' si ninguna se recupera.'),
    text(Math.ceil(base*rates.close/100)+' cierres propios en 12 meses',rates.close+' por cada 100 sobre '+base+' fichas. '+(v.n<5?'Base pequeña. ':'')+(!v.verified?'Validar solicitud. ':'')+'Cobertura parcial.'))
   return box
 }
 function opportunities42(current,stock,demand){
   loadSettings47()
   const plan=settings47?.territory,cfg=plan?.[op47()]
   el('rates42').textContent=cfg?plan.year+' · '+(cfg.version?'Versión '+cfg.version:'Piloto')+' · Hasta 30 referencias externas, +'+cfg.values.small+' %. De 31 a 100, +'+cfg.values.medium+' %. Más de 100, +'+cfg.values.large+' %. Cierres por cada 100 fichas objetivo en 12 meses, '+cfg.values.close+'.':'Parámetros pendientes de lectura.'

   const own=stock.stock.filter(r=>r[1]===line()),ext=current.rows.filter(r=>r[1]===line())
   const links=new Map()
   for(const [name,,others=[]] of geometry41?.rows||[]){
     for(const a of others){
       if(!links.has(norm(a)))links.set(norm(a),new Set())
       links.get(norm(a)).add(norm(name))
     }
   }
   const official=new Map((geometry41?.rows||[]).map(([name])=>[norm(name),name]))
   function district(z){
     const key=district47(z),ids=links.get(key)
     return official.get(key)||(ids?.size===1?official.get([...ids][0]):aliases.get(z)||z)
   }
   const signal=profit42||el('lens42').value==='signal'
   el('legendSignal42').hidden=!signal
   el('legendAction42').hidden=signal
   el('topLabel41').textContent=signal?'Búsquedas del segmento':'Sin opción propia'
   const groups=new Map(),areas=new Map(),kinds=new Map()
   const sum=(a,f)=>a.reduce((n,r)=>n+f(r),0)
   let excluded=0
   for(const p of demand.rows){
     const zs=new Map(),ts=new Map()
     for(const z of p.zones)if(z&&!/^(sin barrio|sin preferencia|ubicación por validar|sin precisar|sin dato)$/i.test(z))zs.set(norm(district(z)),district(z))
     for(const t of p.types)if(t&&!/^(sin tipo|sin preferencia|sin dato)$/i.test(t))ts.set(norm(t),t)
     if(!zs.size||!ts.size){excluded+=p.count;continue}
     for(const [k,z] of zs)for(const [j,t] of ts){
       areas.set(k,z);kinds.set(j,t)
       const id=k+'|'+j
       if(!groups.has(id))groups.set(id,{z,t,requests:[],own:[],ext:[]})
       groups.get(id).requests.push(p)
     }
   }
   const choices=m=>[...m.values()].sort((a,b)=>a.localeCompare(b,'es')).map(v=>[v,v])
   options(zone,choices(areas),'Todos');options(type,choices(kinds),'Todos')
   for(const r of [...own,...ext]){
     const group=groups.get(norm(district(r[3]))+'|'+norm(r[4]))
     if(group)group[typeof r[0]==='string'?'own':'ext'].push(r)
   }
   const prev=monthly41()[1],month=c=>Number(c.date.slice(0,4))*12+Number(c.date.slice(5,7)),past=new Map()
   if(prev&&month(current)-month(prev)===1)for(const r of prev.rows)if(r[1]===line()){
     const id=norm(district(r[3]))+'|'+norm(r[4])
     past.set(id,(past.get(id)||0)+1)
   }
   const list=[]
   for(const [id,v] of groups){
     if(zone.value&&zone.value!==v.z||type.value&&type.value!==v.t)continue
     const ready=v.own.filter(r=>r[0]==='ready').length,renew=v.own.filter(r=>r[0]==='renew').length
     const n=v.ext.length,rank=[...group(v.ext,0)].sort((a,b)=>b[1].length-a[1].length)
     const lead=rank[0]?.[1].length||0,leaders=rank.filter(x=>x[1].length===lead).map(x=>firms[x[0]]).join(' / ')
     const total=sum(v.requests,p=>p.count)
     let verified=0,gap=0,rival=0,recover=0
     for(const p of v.requests){
       if(!p.high||['area','type','price'].some(k=>p.sources?.[k]!=='direct'))continue
       verified+=p.count
       const g=matches47({...p,zones:[],types:[]},[...v.own,...v.ext])
       if(!g.ready.length){
         gap+=p.count
         if(g.renew.length||g.pending.length)recover+=p.count
         else if(g.external.length)rival+=p.count
       }
     }
     const action=!verified?'Validar':!gap?'Atender':recover?'Recuperar':rival?'Competir':!n?'Explorar':'Ajustar perfil'
     if(el('decision42').value&&el('decision42').value!==action)continue
     const presence=!n?'Sin observar':!ready?'Solo externas':n>=5&&lead/n>=.5?'Líder ≥ 50 %':'Compartida'
     list.push({...v,presence,signal,action,total,verified,gap,rival,recover,ready,renew,n,leaders,lead,delta:n&&past.has(id)?(n-past.get(id)).toLocaleString('es-CO',{signDisplay:'exceptZero'}):'—'})
   }
   list.sort((a,b)=>(signal?0:b.gap-a.gap)||b.total-a.total||b.n-a.n)
   el('summary41').textContent=line()+' · Demanda '+demand.from+'–'+demand.to+' de '+demand.year+' · SuCasa '+date(stock.day)+' · Competencia '+date(current.date)+' · '+list.length+' segmentos · '+excluded+' búsquedas del período sin barrio o tipo utilizable.'
   el('hint41').textContent=(signal?'Primero los segmentos más consultados. ':'Primero las búsquedas con barrio, tipo y presupuesto directos sin ficha cotizable compatible. ')+'Una búsqueda con alternativas puede aparecer en varias filas. No sume filas. En Ver inmuebles se muestra todo el segmento. Confirme el caso concreto en 4.7 antes de actuar.'
   table.replaceChildren()
   const hist=profit42?deals42():null,closed=new Map(),byType42=new Map(),rent42=profit42&&op47()==='arriendo'
   el('rulesRent42').hidden=!rent42
   if(profit42){
     el('hint41').textContent=hist===null?'Consultando cierres propios…':!hist.rows?'Histórico pendiente. Seleccione un período cerrado o vuelva a pulsar Liderazgo rentable.':'12 meses hasta '+hist.end+'/'+year47+' · '+(hist.complete?'Detalle conciliado':'Detalle parcial, no extrapolar')+' · Búsquedas del período seleccionado. Valide presupuestos en 4.7. Metas editables en 3.1.7.7.'
     for(const r of hist?.rows||[]){
       const id=norm(district(r[0]))+'|'+norm(r[1])
       if(!closed.has(id))closed.set(id,[])
       closed.get(id).push(r)
       if(rent42&&Number.isFinite(r[5])){
         const k=norm(r[1])
         if(!byType42.has(k))byType42.set(k,[])
         byType42.get(k).push(r[5])
       }
     }
   }
   el('auditSales42').hidden=op47()!=='venta'||!profit42
   const detail=el('detailSales42')
   detail.replaceChildren()
   if(profit42&&op47()==='venta'){
     if(!hist?.periods)detail.textContent=hist===null?'Consultando…':'Sin conciliación disponible.'
     for(const [y,a] of hist?.periods||[]){
       const s=a.stats||{},p=document.createElement('p')
       p.textContent=y+' · Mes '+a.from+' a '+a.through+' · Propias confirmadas '+(s.confirmed??'—')+' · Incluidas '+a.rows.length+' · Propias sin confirmar '+(s.unsigned??'—')+' · Terceros '+(s.outside??'—')+' · Por conciliar '+(s.pending??'—')+(a.codes?.length?' · Fichas pendientes con fecha y código · #'+a.codes.join(', #'):'')
       detail.append(p)
     }
   }
   const noProof=profit42&&hist?.rows&&list.length&&!list.some(v=>closed.has(norm(v.z)+'|'+norm(v.t)))
   if(noProof)el('hint41').textContent=(op47()==='venta'&&hist.complete&&!hist.rows.length?'Comercial no reporta ventas propias confirmadas en los 12 meses. Revise la conciliación antes de exigir captaciones. ':'Sin cierres propios identificados en estos segmentos. Verifique la clasificación del negocio y los nombres de barrio y tipo antes de fijar metas. ')+el('hint41').textContent.replace('Detalle conciliado','Registros recibidos conciliados')
   row(table.createTHead(),profit42?['Barrio y tipo','Búsquedas','Líder observado','SKC hoy','Meta de penetración','Cierres propios','Días en vitrina','Meta de cierres',rent42?'Semáforo y margen':'Resultado estimado']:['Barrio y tipo','Búsquedas','Datos directos','Sin opción SKC','SKC cotizables','Por renovar','Externas','Líder externo','Meta de penetración','Peso SKC','Cambio externo mensual','Gestión'])
   const body=table.createTBody()
   for(const v of list){
     const badge=text(v.action,!v.verified?'Confirmar barrio, tipo y tope':v.recover?v.recover+' por revisar':v.rival?v.rival+' con alternativa externa':'')
     badge.className='light41 '+({Competir:'l1',Explorar:'l4',Recuperar:'l2',Atender:'l3'}[v.action]||'l0')
     if(profit42){
       const deals=closed.get(norm(v.z)+'|'+norm(v.t))||[],days=deals.map(r=>r[5]).filter(Number.isFinite).sort((a,b)=>a-b),n=days.length
       const target=goal42(v,cfg,true),valid=Number.isFinite(target)
       const reference=medianDays42(byType42.get(norm(v.t))||[])
       const comparison=reference===null?'':' · Tipo SKC '+fmt(reference)+' días'
       const requested=text(v.total,v.verified+' con datos directos')
       if(rent42&&v.total>v.verified){
         const why=document.createElement('details'),title=document.createElement('summary')
         title.textContent='Qué validar';why.append(title)
         for(const [key,label] of [['area','Barrio'],['type','Tipo'],['price','Presupuesto']]){
           const missing=sum(v.requests,p=>p.sources?.[key]!=='direct'||key==='price'&&!p.high?p.count:0)
           if(missing)why.append(document.createElement('br'),label+' · '+missing)
         }
         requested.append(why)
       }
       row(body,[text(v.z,v.t),requested,v.n?text(v.leaders,v.lead+' de '+v.n):'Sin observar',text(v.ready,v.renew+' por renovar'),goal42(v,cfg),
         hist?.rows?text(hist.complete&&!noProof?deals.length:deals.length||'—',noProof?'Sin confirmar':hist.complete?'12 meses':'Parcial'):'—',
         n?text(fmt((days[(n-1)>>1]+days[n>>1])/2),n+' plazos'+(n<3?' · Base pequeña':'')+comparison):text('—',comparison),
         valid?text(target,!hist?.complete||noProof?'Validar histórico':target>deals.length?'Exige '+(target-deals.length)+' más':'Dentro del histórico'):'—',rent42?rentCell42(v,target,deals.length,medianDays42(days),reference,hist?.complete):valid&&hist!==null?estimate42(target):'Validar meta'])
     }else row(body,[text(v.z,v.t),v.total,v.verified,v.verified?v.gap:'—',v.ready,v.renew,text(v.n||'S/O',v.presence),v.n?text(v.leaders,pct(100*v.lead/v.n)+' · '+v.lead+' de '+v.n+(v.n<5?' · Base pequeña':'')):'—',goal42(v,cfg),v.n?pct(100*v.ready/(v.ready+v.n)):'—',v.delta,badge])
     const items=v.own.map(r=>[...r.slice(0,8),{...r[8],origin47:'SuCasa · '+({ready:'Cotizable',renew:'Renovar',check:'Verificar'})[r[0]]}])
     if(items.length+v.n)inventory41(body.rows[body.rows.length-1],[...items,...v.ext],v.z+' · '+v.t)
   }
   if(!list.length)row(body,['Sin segmentos para estos filtros.'])
   table.parentElement.scrollTop=0
   return list
 }

 let timeline41=false,map41=false,geometry41,getting41=false
 const monthly41=()=>cuts.slice(+cut.value).filter((c,i,a)=>!i||a[i-1].date.slice(0,7)!==c.date.slice(0,7))
 el('listArea41').onclick=()=>{map41=false;opportunity42=false;render()}
 el('mapArea41').onclick=()=>{map41=true;opportunity42=false;render()}
 function trend41(history,filtered){
   table.replaceChildren()
   el('hint41').textContent='Último corte disponible por mes hasta la fecha elegida. La variación compara referencias de meses consecutivos con datos en ambos. Revise cambios de cobertura antes de interpretar el crecimiento. Sin observar indica falta de evidencia.'+(history.length===1?' Hace falta otro mes para medir tendencia.':'')
   row(table.createTHead(),['Inmobiliaria','Corte','Referencias','Cambio mensual','Participación','Barrios identificados','Con precio y área',op?'Mediana venta/m²':'Mediana canon/m²'])
   const body=table.createTBody()
   const months=history.map(c=>{
     const rows=c.rows.filter(filtered)
     return {date:c.date,blocked:c.blocked||{},month:Number(c.date.slice(0,4))*12+Number(c.date.slice(5,7)),groups:group(rows,0),n:rows.length}
   })
   firms.forEach((name,i)=>{
     if(firm.value!==''&&+firm.value!==i)return
     months.forEach((m,j)=>{
       const list=m.groups.get(i)||[],prev=months[j+1],prior=prev?.groups.get(i)?.length
       const delta=list.length&&prior&&m.month===prev.month+1&&!m.blocked[i+'|'+line()]&&!prev.blocked[i+'|'+line()]?(list.length-prior).toLocaleString('es-CO',{signDisplay:'exceptZero'}):'—'
       const [median,n]=price(list)
       row(body,[name,date(m.date),list.length?fmt(list.length):'Sin observar',delta,list.length?pct(100*list.length/m.n):'—',list.length?new Set(list.map(r=>r[3]).filter(z=>z!=='Ubicación por validar')).size:'—',n,median])
       if(list.length)inventory41(body.rows[body.rows.length-1],list,name+' · '+date(m.date))
     })
   })
   table.parentElement.scrollTop=0
 }
 async function territory41(base,selected,plans=null){
   const canvas=el('geo41'),caption=el('place41')
   canvas.replaceChildren()
   el('coverage41').textContent=el('missing41').textContent=''
   caption.textContent='Consultando la cartografía de barrios…'
   if(!geometry41){
     if(getting41)return
     getting41=true
     try{
       const resp=await fetch(location.pathname+'?view=markets&marketSync=mapa',{cache:'no-store'})
       if(!resp.ok)throw Error()
       const map=(await resp.json()).items?.mapa
       if(!map?.rows?.length)throw Error()
       geometry41=map
     }catch{
       caption.textContent='Cartografía sin respuesta. Pulse Mapa de penetración para reintentar. La tabla sigue disponible.'
     }finally{getting41=false}
     if(geometry41&&(map41||opportunity42)&&tab===2)render()
     return
   }
   const names=new Map(),links=new Map(),zones=new Map(),missing=[]
   for(const [name,,aliases=[]] of geometry41.rows){
     names.set(norm(name),name)
     for(const a of aliases){
       if(!links.has(norm(a)))links.set(norm(a),new Set())
       links.get(norm(a)).add(norm(name))
     }
   }
   for(const r of base){
     const k=norm(r[3]),ids=links.get(k),id=names.has(k)?k:ids?.size===1?[...ids][0]:null
     if(!id||r[3]==='Ubicación por validar'){missing.push(r);continue}
     if(!zones.has(id))zones.set(id,[])
     zones.get(id).push(r)
   }
   const ns='http://www.w3.org/2000/svg'
   function svg(tag,attrs,parent){
     const e=document.createElementNS(ns,tag)
     for(const [k,v] of Object.entries(attrs))e.setAttribute(k,v)
     parent.append(e);return e
   }
   const chart=svg('svg',{width:'100%',height:440,'aria-label':'Participación por barrio de Cartagena',style:'background:#f3f8fa'},canvas)
   const pattern=svg('pattern',{id:'small41',width:6,height:6,patternUnits:'userSpaceOnUse'},svg('defs',{},chart))
   svg('path',{d:'M0 6L6 0',stroke:'#ffffff','stroke-width':1.6},pattern)
   const features=geometry41.rows.filter(r=>r[1]?.length)
   const decisions=new Map()
   for(const v of plans||[])if(!decisions.has(norm(v.z)))decisions.set(norm(v.z),v)
   const active=features.filter(([name])=>plans?decisions.has(norm(name)):zones.get(norm(name))?.some(selected))
   let x1=Infinity,x2=-Infinity,y1=Infinity,y2=-Infinity
   for(const [,pts] of active.length?active:features)for(const [x,y] of pts){
     x1=Math.min(x1,x);x2=Math.max(x2,x);y1=Math.min(y1,-y);y2=Math.max(y2,-y)
   }
   const scale=100000
   chart.setAttribute('viewBox',[(x1-.002)*scale,(y1-.002)*scale,(x2-x1+.004)*scale,(y2-y1+.004)*scale].join(' '))
   const original=chart.getAttribute('viewBox')
   let zoom=1
   function focus(x,y,amount){
     zoom=Math.max(1,Math.min(12,amount))
     const [a,b,w,h]=original.split(' ').map(Number)
     chart.setAttribute('viewBox',[Math.min(a+w-w/zoom,Math.max(a,x-w/zoom/2)),Math.min(b+h-h/zoom,Math.max(b,y-h/zoom/2)),w/zoom,h/zoom].join(' '))
   }
   el('resetMap41').onclick=()=>focus(0,0,1)
   chart.onwheel=e=>{
     if(!e.ctrlKey)return
     e.preventDefault()
     const pt=new DOMPoint(e.clientX,e.clientY).matrixTransform(chart.getScreenCTM().inverse())
     focus(pt.x,pt.y,zoom*(e.deltaY<0?1.5:1/1.5))
   }
   pattern.setAttribute('patternTransform','scale('+Math.max(1,(y2-y1)*scale/440)+')')
   const stats=[]
   for(const [name,pts] of features){
     const list=zones.get(norm(name))||[],ranked=[...group(list.filter(selected),0)].sort((a,b)=>b[1].length-a[1].length)
     const n=ranked[0]?.[1].length||0,share=n?100*n/list.length:0
     const lead=ranked.filter(x=>x[1].length===n).map(x=>firms[x[0]]).join(' / ')
     let msg=name+' · '+(n?lead+' · '+n+' de '+list.length+' · '+pct(share)+(list.length<5?' · Base pequeña':''):'Sin observar · '+list.length+' en la muestra')
     const plan=decisions.get(norm(name))
     if(plans)msg=plan?name+' · '+plan.t+' · '+(plan.signal?plan.presence+' · ':'')+plan.action+' · '+amount47(plan.total,'búsqueda','búsquedas')+' · '+amount47(plan.ready,'cotizable','cotizables')+' · '+amount47(plan.n,'externa','externas'):name+' · Sin segmento en esta selección'
     if((plans?plan:n)&&!stats.some(v=>v.name===name))stats.push({name,n:plan?(plan.signal?plan.total:plan.gap):n,msg})
     const d='M'+pts.map(([x,y])=>Math.round(x*scale)+','+Math.round(-y*scale)).join('L')+'Z'
     const fill=plan?.signal?({'Sin observar':'#e7812e','Solo externas':'#a03231','Líder ≥ 50 %':'#7460ad',Compartida:'#00786a'}[plan.presence]):plans?({Competir:'#a03231',Explorar:'#e7812e',Recuperar:'#d7b324',Atender:'#00786a','Ajustar perfil':'#7460ad'}[plan?.action]||'#dbe4e9'):!n?'#dbe4e9':share<10?'#ccefe6':share<25?'#65cdc0':share<50?'#147b85':'#10385b'
     const path=svg('path',{d,fill,stroke:'white','stroke-width':.65,'vector-effect':'non-scaling-stroke'},chart)
     svg('title',{},path).textContent=msg
     if(plans?plan&&plan.n<5:n&&list.length<5)svg('path',{d,fill:'url(#small41)','pointer-events':'none'},chart)
     path.onmouseenter=path.onfocus=()=>{caption.textContent=msg}
     if(plans?plan:list.length){
       path.setAttribute('tabindex','0');path.setAttribute('role','button');path.setAttribute('aria-label',msg)
       path.style.cursor='pointer'
       path.onclick=()=>{
         const matches=new Set(list.map(r=>r[3]))
         if(plan){zone.value=plan.z;render()}
         else if(matches.size===1){zone.value=list[0][3];render()}
         else caption.textContent=msg+' · En la tabla consulte '+[...matches].join(', ')
         el('results41').scrollIntoView({block:'center'})
       }
       path.onkeydown=e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();path.onclick()}}
     }
   }
   caption.textContent=stats.length?(plans?el('lens42').value==='signal'?'Mayor demanda observada · ':'Prioridad por brecha · ':'Mayor volumen observado · ')+stats.sort((a,b)=>b.n-a.n)[0].msg:'Sin coincidencias ubicables para estos filtros.'
   if(plans){
     const without=plans.filter(v=>!names.has(norm(v.z)))
     el('coverage41').textContent=stats.length+' barrios en mapa · '+without.length+' segmentos sin polígono en la tabla · '+(geometry41?.source||'Cartografía pendiente')
     el('missing41').textContent=[...new Set(without.map(v=>v.z))].join(' · ')||'Sin pendientes'
     return
   }
   const count=base.filter(selected).length,rest=missing.filter(selected)
   if(plans&&el('lens42').value==='action'&&!stats.some(v=>v.n))caption.textContent='Sin brechas demostradas en el mapa. Revise la columna Datos directos y valide las solicitudes incompletas.'
   const top=el('top41')
   top.replaceChildren()
   for(const v of stats.filter(v=>v.n).slice(0,5)){
     const b=document.createElement('button')
     b.type='button';b.textContent=v.name+' · '+v.n
     b.onclick=()=>{
       const pts=features.find(r=>r[0]===v.name)[1]
       const x=pts.map(p=>p[0]),y=pts.map(p=>-p[1])
       focus((Math.min(...x)+Math.max(...x))*scale/2,(Math.min(...y)+Math.max(...y))*scale/2,4)
       caption.textContent=v.msg
     }
     top.append(b)
   }
   el('coverage41').textContent=(count-rest.length)+' de '+count+' referencias seleccionadas ubicadas · '+stats.length+' barrios con presencia · '+geometry41.source+'. Se agrupan nombres y equivalencias oficiales inequívocas. El porcentaje se calcula sobre la muestra, sin inferir ventas.'
   el('missing41').textContent=[...group(rest,3)].sort((a,b)=>b[1].length-a[1].length).map(([z,l])=>z+' ('+l.length+')').join(' · ')||'Ninguna referencia pendiente.'
 }

 function render(){
   if(typeof window!=='undefined'&&typeof CustomEvent!=='undefined')window.dispatchEvent(new CustomEvent('market-competition',{detail:line().toLowerCase()}))
   el('territory41').hidden=tab!==2||!map41||!cuts.length
   el('areas41').hidden=tab!==2
   el('info42').hidden=!areasMode42()
   el('key42').hidden=!areasMode42()
   el('key41').hidden=areasMode42()
   el('topLabel41').textContent=areasMode42()?'Sin opción propia':'Mayor volumen'
   el('guide42').hidden=tab!==1
   el('profit42').setAttribute('aria-pressed',String(areasMode42()&&profit42))
   el('economy42').hidden=!profit42
   el('lens42').closest('label').hidden=profit42
   el('strategy42').setAttribute('aria-pressed',String(areasMode42()&&!profit42))
   el('listArea41').setAttribute('aria-pressed',String(!map41&&!opportunity42))
   el('mapArea41').setAttribute('aria-pressed',String(map41&&!opportunity42))
   el('sync41').hidden=!cuts.length||tab===10||tab===11||tab===9&&view45!==0
   if(cuts.length){
     const today=new Date().toLocaleDateString('sv-SE',{timeZone:'America/Bogota'})
     el('stamp41').textContent='Última actualización de datos · '+date(cuts[0].date)+' · '+cuts.length+' '+(cuts.length===1?'corte':'cortes')+' · '+(today.slice(0,7)>cuts[0].date.slice(0,7)?'Pendiente el corte del mes':'Corte del mes disponible')
   }

   promotion45()
   el('rotation44').hidden=tab!==4||!cuts.length
   by44.closest('label').hidden=view44.value==='series'
   const lesson=audit42?['¿Qué tan completa es la información de cada firma?', 'Compruebe el catálogo original, el número de páginas, las fichas con precio y área y las ubicaciones. Una muestra indexada puede ser parcial.']:areasMode42()&&profit42?['¿Qué barrios justifican crecer?', 'Compare cierres, días y contribución estimada por tipo. Si el histórico está incompleto, valide las fichas antes de asignar una meta.']:areasMode42()?['¿Dónde conviene explorar y dónde competir?', 'La demanda orienta el análisis. El mapa propone la primera gestión por barrio. La tabla separa tipos de inmueble y permite examinar tanto SuCasa como la competencia.']:timeline41?['¿Qué firmas crecen mes a mes?', 'Compare el mismo tipo, barrio y operación. El cambio se calcula restando las referencias del mes anterior a las del actual. La participación usa toda la muestra filtrada, incluso al elegir una firma. Un cambio de cobertura puede alterar ambos resultados.']:lessons41[tab]
   el('academy41').hidden=!lesson
   if(lesson){
     el('question41').textContent=lesson[0]
     el('lesson41').textContent=lesson[1]
     if(tabs47.includes(tab))el('tabs47').after(el('academy41'))
     else el('tabs41').after(el('academy41'))
   }
   const in47=tabs47.includes(tab)
   const section=in47?6:modules47.indexOf(tab||1)
   el('service46').hidden=tab!==10
   el('plan48').hidden=tab!==11
   el('criteria46').textContent=op?'Ventas · Avalúo orientativo, comisión, exclusividad, acompañamiento documental e informe de visitas.':'Arriendos · Estudio del canon, administración, garantías de pago, mantenimiento e informes al propietario.'
   el('tabs41').hidden=section!==0
   el('tabs47').hidden=!in47
   el('guide47').hidden=tab!==8
   el('budget47').hidden=true
   const weekly=weekTabs47.includes(tab)
   const rules=weekly||tab===14||tab===8
   el('methodPriority47').hidden=!rules
   el('marginLabel47').hidden=!in47||tab===8||tab===14
   el('config47').hidden=tab!==14||!settings47
   el('pivot47').hidden=tab!==15
   el('queueLabel47').hidden=!weekly
   if(rules&&settings47){
     const body=el('rules47');body.replaceChildren()
     for(const k of keys47)row(body,[rules47[k][0],pct(settings47[op47()].weights[k]),rules47[k][1]])
   }
   custom47.hidden=tab!==7||!cuts.length

   firm.closest('label').hidden=tab===1&&!timeline41||in47||areasMode42()
   zone.closest('label').hidden=type.closest('label').hidden=audit42
   const general=(tab===9&&view45!==0)||tab===0||tab===8||tab===14||tab===10||tab===11
   el('guide41').hidden=tab!==0
   el('filters41').hidden=el('results41').hidden=general||!cuts.length
   for(const [id,index] of [['op41',op],['tabs41',audit42?3:timeline41?2:tab],['tabs47',tabs47.indexOf(tab)],['modules47',section]]){
     nav41(id).forEach((b,i)=>b.setAttribute('aria-pressed',String(i===index)))
   }
   el('summary41').hidden=tab===9&&view45!==0
   if(!cuts.length||el('summary41').hidden)return
   const current=cuts[+cut.value], data=current.rows.filter(x=>x[1]===line())
   historyBtn.hidden=tab!==5||op!==0
   if(gaps.getAttribute('aria-pressed')!=='true')historyBtn.setAttribute('aria-pressed','false')
   el('helpRent41').hidden=!historicMode()
   gaps.hidden=tab!==5
   el('priorityLabel41').hidden=el('method41').hidden=tab!==5&&tab!==12
   el('metrics41').hidden=in47||tab>=9
   if(tab===10||tab===11){el('summary41').textContent=line()+' · '+(tab===10?'Criterios por verificar':'Alcance previsto');return}
   if(in47){

     if(rules&&!settings47){
       table.replaceChildren();el('hint41').textContent=''
       el('summary41').textContent=settingsError47?'No se pudieron leer los parámetros. Seleccione la pestaña para reintentar.':'Consultando parámetros…'
       loadSettings47();return
     }
     if(tab===14||tab===8){
       const cfg=settings47[op47()]
       el('summary41').textContent=line()+' · '+cfg.capacity+' perfiles por semana · '+(cfg.version?'Versión '+cfg.version:'Parámetros iniciales')
       if(tab===14)config47()
       return
     }
     const stock=source47('stock'),demand=tab===6?source47('demand'):{}
     if(!stock||!demand){
       table.replaceChildren();el('hint41').textContent=''
       el('summary41').textContent=line()+' · Consultando '+(!stock?'inventario del 3.1':'demanda del 2.1')+'…';return
     }
     if(weekly)work47(current,data,stock)
     else if(tab===5||tab===12)cross(current,data,stock)
     else balance47(current,data,stock,demand)
     return
   }
   if(audit42){
     el('summary41').textContent=line()+' · '+date(current.date)+' · '+data.length+' referencias · 16 firmas revisadas'
     return sources42(current,data)
   }
   if(areasMode42()){
     const stock=source47('stock'),demand=source47('demand')
     table.replaceChildren();el('hint41').textContent=''
     el('territory41').hidden=profit42||!stock?.stock||!demand?.rows
     if(!stock?.stock||!demand?.rows){
       el('summary41').textContent=!stock||!demand?'Consultando inventario y demanda…':demand.closed===false?'Seleccione un período cerrado para consultar demanda.':'Datos incompletos. Pulse Oportunidades territoriales para reintentar.'
       return
     }
     if(profit42&&!geometry41)territory41([],()=>true)
     if(profit42&&!op)budgetAudit47(demand)
     const plans=opportunities42(current,stock,demand)
     return profit42?undefined:territory41([],()=>true,plans)
   }
   const history=tab===4||timeline41?monthly41():[]
   const pool44=tab===4||timeline41?history.flatMap(c=>c.rows.filter(r=>r[1]===line())):data
   for(const [sel,i] of [[zone,3],[type,4]]){
     const keys=[...group(pool44,i).keys()].filter(k=>k!=='Ubicación por validar').sort((a,b)=>a.localeCompare(b,'es'))
     options(sel,keys.map(k=>[k,k]),'Todos')
   }
   const filtered=r=>(tab!==4||!area44.value||size44(r)===+area44.value)&&r[1]===line()&&(!zone.value||zone.value===r[3])&&(!type.value||type.value===r[4])
   const selected=r=>tab===1||firm.value===''||String(r[0])===firm.value
   const base=data.filter(filtered),shown=base.filter(selected)
   const summary=el('summary41')
   summary.textContent=line()+' · '+date(current.date)+' · '+(general?fmt(data.length)+' referencias observadas':fmt(shown.length)+' de '+fmt(base.length)+(base.length===1?' referencia · ':' referencias · ')+fmt(shown.filter(r=>r[6]&&r[7]).length)+' con precio y área')+' · Cobertura parcial del mercado.'
   if(tab===1&&!timeline41&&data.length){
     const observed=new Set(data.map(r=>r[0]))
     const missing=firms.filter((_,i)=>!observed.has(i))
     const signal=document.createElement('span')
     signal.className='gr-pill '+(missing.length?'warn16':'ok16')
     signal.textContent=(firms.length-missing.length)+' de '+firms.length+' firmas con referencias en la línea · '+(missing.length?'Validar fuentes de '+missing.join(', '):'Todas representadas')
     summary.append(document.createElement('br'),signal)
   }
   if(general)return
   if(timeline41){
     summary.textContent=line()+' · '+history.length+' meses disponibles hasta '+date(current.date)+' · Cobertura parcial'
     return trend41(history,filtered)
   }
   if(tab===2&&map41)territory41(base,selected)
   if(tab===4&&view44.value!=='series')return rotation44(history,filtered,selected)
   const metric=op?'Venta/m²':'Canon/m² al mes'
   if(tab===9){
     const complete=shown.filter(r=>r[3]!=='Ubicación por validar'&&r[6]>0&&r[7]>0).length
     const coverage=shown.length?fmt(complete)+' de '+fmt(shown.length)+' anuncios con barrio, precio y área ('+pct(100*complete/shown.length)+'). ':''
     el('hint41').textContent=coverage+'Calidad de los datos observados por firma. Revise los anuncios originales para confirmar fotos, videos y visibilidad. Un campo ausente en el corte puede estar publicado en el portal.'
     table.replaceChildren()
     row(table.createTHead(),['Inmobiliaria','Anuncios','Con barrio','Con precio','Con área','Con enlace','Barrio, precio y área'])
     const body=table.createTBody()
     for(const [id,items] of [...group(shown,0)].sort((a,b)=>b[1].length-a[1].length)){
       const n=fn=>items.filter(fn).length
       const located=r=>r[3]!=='Ubicación por validar'
       row(body,[firms[id],fmt(items.length),fmt(n(located)),fmt(n(r=>r[6]>0)),fmt(n(r=>r[7]>0)),fmt(n(r=>/^https:\/\//i.test(r[5]))),pct(100*n(r=>located(r)&&r[6]>0&&r[7]>0)/items.length)])
       inventory41(body.rows[body.rows.length-1],items,firms[id])
     }
     if(!zone.value&&!type.value){
       const observed=new Set(shown.map(r=>r[0]))
       firms.forEach((name,i)=>{
         if((!firm.value||String(i)===firm.value)&&!observed.has(i))row(body,[name,'Sin observar','—','—','—','—','—'])
       })
     }
     if(!body.rows.length)row(body,['Sin anuncios observados.'])
     table.parentElement.scrollTop=0
     return
   }
   const labels=[[],['Inmobiliaria','Referencias','Participación'],['Barrio','Base del barrio',firm.value?'Firma':'Mayor presencia','Referencias','Participación'],['Barrio','Tipo','Referencias'],['Corte','Base','Referencias','Participación','Cambio mensual']]
   el('hint41').textContent=[
     '', 'Despliegue una firma para ver sus inmuebles. Al filtrar por barrio o tipo solo aparecen las firmas con referencias observadas.',
     'Elija una inmobiliaria para ver su participación dentro de cada barrio. En empate se informa la cantidad por firma.',
     'Precios de oferta por barrio y tipo. El semáforo mide el tamaño de la muestra, no la exactitud del precio.',
     'Histórico mensual de publicaciones. Una disminución no prueba un cierre. Seleccione una firma para medir cambios en puntos porcentuales entre meses consecutivos. '+(cuts.length===1?'Con un solo corte aún no se mide la rotación.':'La cobertura puede cambiar entre cortes.')
   ][tab]
   table.replaceChildren()
   row(table.createTHead(),[...labels[tab],metric,'Con precio y área','Muestra'])
   const body=table.createTBody()
   if(tab===1){
     const byFirm=group(base,0)
     const items=firms.map((name,i)=>[name,i,byFirm.get(i)||[]]).filter(x=>!zone.value&&!type.value||x[2].length).sort((a,b)=>b[2].length-a[2].length)
     for(const [name,i,list] of items){
       const source=current.date==='2026-12-29'?([2,7,11,15].includes(i)?'Muestra indexada':i===12?'Primera página':'Catálogo observado'):''
       row(body,[text(name,source),list.length?fmt(list.length):'Sin observar',list.length?pct(100*list.length/base.length):'—',...price(list)])
       if(list.length)inventory41(body.rows[body.rows.length-1],list,name)
     }
   }
   if(tab===2||tab===3){
     const missing=shown.filter(r=>r[3]==='Ubicación por validar').length
     if(missing)el('hint41').textContent+=' Se excluyen '+fmt(missing)+' referencias con ubicación por validar del desglose geográfico. El resumen las conserva.'
     const sorted=groups=>[...groups].sort((a,b)=>b[1].length-a[1].length)
     for(const [name,list] of sorted(group((tab===2?base:shown).filter(r=>r[3]!=='Ubicación por validar'),3))){
       if(tab===3){
         for(const [kind,rows] of sorted(group(list,4))){
           row(body,[name,kind,fmt(rows.length),...price(rows)])
           inventory41(body.rows[body.rows.length-1],rows,name+' · '+kind)
         }
       }else{
         const ranked=sorted(group(list.filter(selected),0))
         const best=ranked[0]?.[1].length
         const leaders=ranked.filter(x=>x[1].length===best)
         const start=body.rows.length
         if(!best)row(body,[name,fmt(list.length),firms[+firm.value],'Sin observar','—',...price([])])
         for(const [id,rows] of leaders){
           row(body,[name,fmt(list.length),firms[id],fmt(best),pct(100*best/list.length),...price(rows)])
           inventory41(body.rows[body.rows.length-1],rows,name+' · '+firms[id],2)
         }
         if(best!==list.length)inventory41(body.rows[start],list,name+' · Todo el barrio',0,'Ver barrio completo')
       }
     }
   }
   if(tab===4){
     const series=history.map(c=>{
       const all=c.rows.filter(filtered),rows=all.filter(selected)
       const month=Number(c.date.slice(0,4))*12+Number(c.date.slice(5,7))
       return {month,d:c.date,blocked:c.blocked||{},all,n:all.length,rows,share:rows.length?100*rows.length/all.length:null}
     })
     series.forEach(({month,d,blocked,all,n,rows,share},i)=>{
       const prev=series[i+1]
       const comparable=firm.value&&share!==null&&prev&&prev.month===month-1&&prev.share!==null&&!blocked[firm.value+'|'+line()]&&!prev.blocked[firm.value+'|'+line()]
       row(body,[date(d),n?fmt(n):'—',rows.length?fmt(rows.length):'Sin observar',firm.value&&share!==null?pct(share):'—',comparable?(share-prev.share).toLocaleString('es-CO',{maximumFractionDigits:2,signDisplay:'exceptZero'})+' pp':'—',...price(rows)])
       const tr=body.rows[body.rows.length-1]
       if(rows.length)inventory41(tr,rows,date(d))
       if(n>rows.length)inventory41(tr,all,date(d)+' · Base completa',1,'Ver base')
     })
   }
   if(!body.rows.length)row(body,['Sin referencias observadas para estos filtros.'])
   table.parentElement.scrollTop=0
 }
 const reset47=()=>{for(const f of fields47)f.value=''}
 for(const f of fields47)f.oninput=render
 for(const id of ['op41','tabs41','modules47','tabs47']){
   nav41(id).forEach((b,i)=>b.onclick=()=>{
     leave14();closeScope41()
     if(id==='op41'){if(op!==i)reset47();op=i}
     else{
       audit42=id==='tabs41'&&i===3
       timeline41=id==='tabs41'&&i===2
       tab=timeline41||audit42?1:id==='modules47'?modules47[i]:id==='tabs47'?tabs47[i]:i
     }
     for(const [k,v] of cache47)if(v&&!v.stock&&!v.rows&&v.closed!==false)cache47.delete(k)
     settingsError47=false
     if(tab===13||tab===15){
       zone.value=type.value=''
       el('queue47').value=tab===13?'week':'all'
     }
     autoPriority47=tab===12
     render()
   })
 }
 for(const field of [cut,zone,type,firm,view44,by44,area44,priority,el('margin47'),el('queue47'),el('rows47'),el('cols47'),el('metric47')])field.onchange=()=>{
   if(el('rows47').value===el('cols47').value)el(field===el('rows47')?'cols47':'rows47').value=field.value==='zone'?'type':'zone'
   render()
 }
 el('clear41').onclick=()=>{el('decision42').value='';el('lens42').value='signal';reset47();area44.value='';el('queue47').value=tab===15?'all':'week';el('margin47').value='5';zone.value=type.value=firm.value='';autoPriority47=tab===12;priority.value='first';gaps.setAttribute('aria-pressed','false');render()}
 options(firm,firms.map((name,i)=>[i,name]).sort((a,b)=>a[1].localeCompare(b[1],'es')),'Todas')
 const open41=async()=>{
   if(location.hash!=='#competition-scope')return
   const legacy=dialog.dataset.from32==='1'
   delete dialog.dataset.from32
   el('close-competition').hidden=!legacy
   if(legacy)return
   el('legacy41').hidden=true
   el('panel41').hidden=false
   render()
   if(loading||cuts.length)return
   refreshCuts41()
 }
 el('read41').onclick=refreshCuts41
 async function refreshCuts41(){
   if(loading)return
   if(cuts.length)for(const [k,v] of cache47)if(v)cache47.delete(k)
   el('read41').disabled=true
   loading=true
   el('summary41').textContent='Cargando cortes…'
   try{
     const response=await fetch(location.pathname+'?view=markets&competition41=1')
     if(!response.ok)throw Error()
     const data=await response.json()
     if(!Array.isArray(data)||!data.length)throw Error()
     for(const c of data)for(const r of c.rows)r[3]=district41(r[3])
   cuts=data.sort((a,b)=>b.date.localeCompare(a.date))
     el('readStatus41').textContent='Consulta '+new Date().toLocaleString('es-CO',{timeZone:'America/Bogota'})+' Bogotá · Lee cortes publicados en Financiera. La consulta no descarga nuevos anuncios.'
     cut.value='0'
     options(cut,cuts.map((c,i)=>[i,date(c.date)]))
     render()
   }catch{
     el('summary41').textContent='No se pudo leer el histórico. '+(cuts.length?'Se conserva la última consulta.':'Seleccione Competencia de nuevo para reintentar.')
     el('readStatus41').textContent='Actualización pendiente.'
   }finally{loading=false;el('read41').disabled=false}
 }
 window.addEventListener('hashchange',open41)
 document.addEventListener('DOMContentLoaded',open41)
 document.addEventListener('DOMContentLoaded',()=>{
   if(document.getElementById('runSKC35'))runSKC35({firms,aliases,unresolved,norm,weeklyItems47,metrics41,size44,range44,band})
 })
 el('open-competition').addEventListener('click',()=>{if(location.hash==='#competition-scope')open41()})
})()
