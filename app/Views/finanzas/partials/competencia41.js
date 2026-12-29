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
         if(tab===5||tab===12)el('summary41').textContent='Consultando el 3.2 · Etapa '+data.step+'…'
       }
     }
     if(!Array.isArray(report?.rows))throw Error()
     if(tab===5||tab===12)render()
   }catch{
     report=null
     if(tab===5||tab===12)el('summary41').textContent='No se pudo consultar el 3.2. Vuelva a elegir Necesidades de captación para reintentar.'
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
     const contracts=[],cells=[]
     let qty=0,recent=0
     const other=[]
     for(const y of years){
       const base=(data[y]?.rows||[]).filter(match)
       const valid=base.filter(x=>!reason(x))
       other.push(...base.filter(x=>same(x)&&x[4]&&x[3]>0&&x[3]>=p.low&&(p.high==null||x[3]<p.high)&&reason(x)))
       contracts.push(...valid)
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
     const detail=document.createElement('details'),head=document.createElement('summary')
     head.textContent='Ver '+sorted.length+(sorted.length===1?' aviso':' avisos')
     detail.append(head)
     for(const {r,s} of sorted){
       const item=document.createElement('details'),summary=document.createElement('summary')
       const fit=ext.external.includes(r)?signals47[3]:ext.partial.includes(r)?signals47[2]:ext.alternative.includes(r)?signals47[4]:s===3?'Revisar estrato o uso':labels[s]
       summary.textContent=firms[r[0]]+' #'+r[2]+' · '+fit+(r[6]?' · '+money(r[6]):'')
       item.append(summary,property41(r))
       detail.append(item)
     }
     const g=own
     row(body,[text(p.zone,p.type),String(p.stratum??'Pendiente'),band(p),String(p[field]),...[g.ready,g.renew,g.pending].map(a=>skc?fmt(a.length):'Sin dato'),...(only?[diagnosis(p,sorted)]:[String(n),badge]),sorted.length?detail:'0'])
     show47(body,detail47(g))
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
   title.textContent=(m.origin47?m.origin47+' · ':'')+kind+' · '+place+(code?' · #'+code:'')
   const value=amount?money(amount)+(mode==='Arriendo'?' al mes':''):'Precio por confirmar'
   card.append(title,text(value+(amount&&area?' · '+money(Math.round(amount/area))+'/m²':'')))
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
 function inventory41(tr,list,name){
   const btn=document.createElement('button')
   btn.type='button';btn.className='expand41';btn.setAttribute('aria-expanded','false')
   btn.textContent='Ver inmuebles'
   tr.cells[0].append(btn)
   let extra
   btn.onclick=()=>{
     if(extra){extra.remove();extra=null;btn.setAttribute('aria-expanded','false');btn.textContent='Ver inmuebles';return}
     extra=document.createElement('tr');extra.className='extra41'
     const box=extra.insertCell();box.colSpan=tr.cells.length
     const types=[...group(list,4)].sort((a,b)=>b[1].length-a[1].length)
     const heading=document.createElement('strong')
     heading.textContent=name+' · '+types.map(([t,items])=>t+' ('+items.length+')').join(' · ')
     const cards=document.createElement('div');cards.className='cards41'
     const tools=document.createElement('div');tools.className='bar41'
     const search=document.createElement('input');search.type='search';search.placeholder='Código, barrio o tipo'
     search.setAttribute('aria-label','Buscar inmueble de '+name)
     const result=text(''),prev=document.createElement('button'),next=document.createElement('button')
     prev.type=next.type='button';prev.textContent='Anterior';next.textContent='Siguiente'
     let page=0
     function show(){
       const q=norm(search.value.replace(/^#/,''))
       const rows=list.filter(r=>[r[2],r[3],r[4]].some(v=>norm(v).includes(q)))
       const start=page*8
       cards.replaceChildren(...rows.slice(start,start+8).map(property41))
       result.textContent=rows.length?(start+1)+'–'+Math.min(start+8,rows.length)+' de '+rows.length:'Sin coincidencias'
       prev.hidden=next.hidden=rows.length<=8
       prev.disabled=page===0;next.disabled=start+8>=rows.length
     }
     search.oninput=()=>{page=0;show()}
     prev.onclick=()=>{page--;show()};next.onclick=()=>{page++;show()}
     tools.append(search,result,prev,next)
     box.append(heading,text('','Solo se muestran datos disponibles. El punto publicado puede corresponder al conjunto o al sector. Confirme la dirección y la disponibilidad con la firma antes de desplazarse.'),tools,cards)
     tr.after(extra);btn.setAttribute('aria-expanded','true');btn.textContent='Ocultar inmuebles';show()
   }
 }
 const modules47=[1,2,3,4,9,10,8,11], tabs47=[8,6,5,7,12], cache47=new Map(), custom47=el('custom47')
 const fields47=[...custom47.querySelectorAll('input,select')]
 const params47=new URLSearchParams(location.search)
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
       if(tabs47.includes(tab)&&tab!==8)render()
     }
   })()
   return null
 }
 const district47=s=>norm(aliases.get(s)||s)
 const level47=v=>String(v??'').match(/[1-6]/g)||[]
 function matches47(p,rows,exclusive=false){
   const groups={ready:[],renew:[],pending:[],external:[],partial:[],alternative:[]}
   const margin=Number(el('margin47').value)/100
   const zones=p.zones.map(district47),types=p.types.map(norm),levels=level47(p.level)
   for(const r of rows){
     if(zones.length&&!zones.includes(district47(r[3]))||types.length&&!types.includes(norm(r[4])))continue
     const m=r[8]||{},own=typeof r[0]==='string'
     let unknown=false,over=false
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
 function show47(body,list){
   if(list.length)inventory41(body.rows[body.rows.length-1],list,'Detalle del cruce')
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
 function prospects47(items,stock,current,summary,hint,opportunities){
   const skc=stock.stock?.filter(r=>r[1]===line())
   let complete=0,partial=0,near=0
   const unique=new Set()
   for(const item of items){
     const q=need47(item.p)
     item.own=matches47(q,skc||[],true)
     const g=item.ext=matches47(q,item.sorted.map(x=>x.r),true)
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
   for(const {p,ext:g,own,light,n} of items.sort((a,b)=>order.indexOf(a.light)-order.indexOf(b.light)||b.p[priority.value]-a.p[priority.value])){
     const why=light===1?(n?'Revise el estrato o uso':'Sin opción compatible'):light===2?'Validar datos del anuncio':light===0?'Completar el perfil':''
     row(body,[text(p.zone,p.type),String(p.stratum??'Pendiente'),band(p),String(p[priority.value]),skc?fmt(own.ready.length):'Sin dato',skc?fmt(own.renew.length):'Sin dato',fmt(g.external.length),fmt(g.partial.length),fmt(g.alternative.length),signal47(light,why)])
     show47(body,detail47(g,['external','partial','alternative']))
   }
   table.parentElement.scrollTop=0
 }
 function budgetAudit47(d){
   if(!d.budget)return
   const panel=el('budget47'),b=d.budget
   panel.hidden=false
   panel.querySelector('div').replaceChildren(...[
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
 function render(){
   const in47=tabs47.includes(tab)
   const section=in47?6:modules47.indexOf(tab||1)
   el('service46').hidden=tab!==10
   el('plan48').hidden=tab!==11
   el('criteria46').textContent=op?'Ventas · Avalúo orientativo, comisión, exclusividad, acompañamiento documental e informe de visitas.':'Arriendos · Estudio del canon, administración, garantías de pago, mantenimiento e informes al propietario.'
   el('tabs41').hidden=section!==0
   el('tabs47').hidden=!in47
   el('guide47').hidden=tab!==8
   el('budget47').hidden=true
   el('marginLabel47').hidden=!in47||tab===8
   custom47.hidden=tab!==7||!cuts.length

   firm.closest('label').hidden=tab===1||in47
   const general=tab===0||tab===8||tab===10||tab===11
   el('guide41').hidden=tab!==0
   el('filters41').hidden=el('results41').hidden=general||!cuts.length
   for(const [id,index] of [['op41',op],['tabs41',tab],['tabs47',tabs47.indexOf(tab)],['modules47',section]]){
     Array.from(el(id).children).forEach((b,i)=>b.setAttribute('aria-pressed',String(i===index)))
   }
   if(!cuts.length)return
   const current=cuts[+cut.value], data=current.rows.filter(x=>x[1]===line())
   historyBtn.hidden=tab!==5||op!==0
   if(gaps.getAttribute('aria-pressed')!=='true')historyBtn.setAttribute('aria-pressed','false')
   el('helpRent41').hidden=!historicMode()
   gaps.hidden=tab!==5
   el('priorityLabel41').hidden=el('method41').hidden=tab!==5&&tab!==12
   el('metrics41').hidden=in47||tab>=9
   if(tab===10||tab===11){el('summary41').textContent=line()+' · '+(tab===10?'Criterios por verificar':'Alcance previsto');return}
   if(in47){
     if(tab===8){el('summary41').textContent=line()+' · Elija una de las tres consultas para comenzar.';return}
     const stock=source47('stock'),demand=tab===6?source47('demand'):{}
     if(!stock||!demand){
       table.replaceChildren();el('hint41').textContent=''
       el('summary41').textContent=line()+' · Consultando '+(!stock?'inventario del 3.1':'demanda del 2.1')+'…';return
     }
     if(tab===5||tab===12)cross(current,data,stock)
     else balance47(current,data,stock,demand)
     return
   }
   for(const [sel,i] of [[zone,3],[type,4]]){
     const keys=[...group(data,i).keys()].filter(k=>k!=='Ubicación por validar').sort((a,b)=>a.localeCompare(b,'es'))
     options(sel,keys.map(k=>[k,k]),'Todos')
   }
   const filtered=r=>r[1]===line()&&(!zone.value||zone.value===r[3])&&(!type.value||type.value===r[4])
   const selected=r=>tab===1||firm.value===''||String(r[0])===firm.value
   const base=data.filter(filtered),shown=base.filter(selected)
   const summary=el('summary41')
   summary.textContent=line()+' · '+date(current.date)+' · '+(general?fmt(data.length)+' referencias observadas':fmt(shown.length)+' de '+fmt(base.length)+(base.length===1?' referencia · ':' referencias · ')+fmt(shown.filter(r=>r[6]&&r[7]).length)+' con precio y área')+' · Cobertura parcial del mercado.'
   if(general)return
   const metric=op?'Venta/m²':'Canon/m² al mes'
   if(tab===9){
     el('hint41').textContent='Calidad de los datos observados por firma. Revise los anuncios originales para confirmar fotos, videos y visibilidad. Un campo ausente en el corte puede estar publicado en el portal.'
     table.replaceChildren()
     row(table.createTHead(),['Inmobiliaria','Anuncios','Con barrio','Con precio','Con área','Con enlace','Barrio, precio y área'])
     const body=table.createTBody()
     for(const [id,items] of [...group(shown,0)].sort((a,b)=>b[1].length-a[1].length)){
       const n=fn=>items.filter(fn).length
       const located=r=>r[3]!=='Ubicación por validar'
       row(body,[firms[id],fmt(items.length),fmt(n(located)),fmt(n(r=>r[6]>0)),fmt(n(r=>r[7]>0)),fmt(n(r=>/^https:\/\//i.test(r[5]))),pct(100*n(r=>located(r)&&r[6]>0&&r[7]>0)/items.length)])
       inventory41(body.rows[body.rows.length-1],items,firms[id])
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
         for(const [kind,rows] of sorted(group(list,4)))row(body,[name,kind,fmt(rows.length),...price(rows)])
       }else{
         const ranked=sorted(group(list.filter(selected),0))
         const best=ranked[0]?.[1].length
         const leaders=ranked.filter(x=>x[1].length===best)
         const start=body.rows.length
         if(!best)row(body,[name,fmt(list.length),firms[+firm.value],'Sin observar','—',...price([])])
         for(const [id,rows] of leaders)row(body,[name,fmt(list.length),firms[id],fmt(best),pct(100*best/list.length),...price(rows)])
         if(list.length)inventory41(body.rows[start],list.map(r=>[...r.slice(0,8),{...r[8],origin47:firms[r[0]]}]),name+' · Todas las referencias del filtro')
       }
     }
   }
   if(tab===4){
     const series=cuts.slice(+cut.value).map(c=>{
       const all=c.rows.filter(filtered),rows=all.filter(selected)
       const month=Number(c.date.slice(0,4))*12+Number(c.date.slice(5,7))
       return {month,d:c.date,n:all.length,rows,share:rows.length?100*rows.length/all.length:null}
     })
     series.forEach(({month,d,n,rows,share},i)=>{
       const prev=series[i+1]
       const comparable=firm.value&&share!==null&&prev&&prev.month===month-1&&prev.share!==null
       row(body,[date(d),n?fmt(n):'—',rows.length?fmt(rows.length):'Sin observar',firm.value&&share!==null?pct(share):'—',comparable?(share-prev.share).toLocaleString('es-CO',{maximumFractionDigits:2,signDisplay:'exceptZero'})+' pp':'—',...price(rows)])
     })
   }
   if(!body.rows.length)row(body,['Sin referencias observadas para estos filtros.'])
   table.parentElement.scrollTop=0
 }
 const reset47=()=>{for(const f of fields47)f.value=''}
 for(const f of fields47)f.oninput=render
 for(const id of ['op41','tabs41','modules47','tabs47']){
   Array.from(el(id).children).forEach((b,i)=>b.onclick=()=>{
     if(id==='op41'){if(op!==i)reset47();op=i}
     else tab=id==='modules47'?modules47[i]:id==='tabs47'?tabs47[i]:i
     for(const [k,v] of cache47)if(v&&!v.stock&&!v.rows&&v.closed!==false)cache47.delete(k)
     autoPriority47=tab===12
     render()
   })
 }
 for(const field of [cut,zone,type,firm,priority,el('margin47')])field.onchange=render
 el('clear41').onclick=()=>{reset47();el('margin47').value='5';zone.value=type.value=firm.value='';autoPriority47=tab===12;priority.value='first';gaps.setAttribute('aria-pressed','false');render()}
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
   loading=true
   el('summary41').textContent='Cargando cortes…'
   try{
     const response=await fetch(location.pathname+'?view=markets&competition41=1')
     if(!response.ok)throw Error()
     const data=await response.json()
     if(!Array.isArray(data)||!data.length)throw Error()
     for(const c of data)for(const r of c.rows)r[3]=unresolved.has(r[3])?'Ubicación por validar':(aliases.get(r[3])||r[3])
   cuts=data
     options(cut,cuts.map((c,i)=>[i,date(c.date)]))
     render()
   }catch{
     cuts=[]
     el('summary41').textContent='No se pudo leer el histórico. Seleccione Competencia de nuevo para reintentar.'
   }finally{loading=false}
 }
 window.addEventListener('hashchange',open41)
 document.addEventListener('DOMContentLoaded',open41)
 el('open-competition').addEventListener('click',()=>{if(location.hash==='#competition-scope')open41()})
})()
