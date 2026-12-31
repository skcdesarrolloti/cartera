function projection14(base,counts,rates,elapsed=0){
 const external=counts.reduce((a,b)=>a+b,0),lead=Math.max(...counts)
 const extra=external<=30?rates.small:external<=100?rates.medium:rates.large
 const target=lead?Math.max(base,lead+1,Math.ceil(lead*(100+Number(extra))/100)):base
 const gap=target-base
 return {external,lead,extra,target,gap,months:Array.from({length:12},(_,i)=>i<elapsed?null:base+Math.ceil(gap*(i+1-elapsed)/(12-elapsed))),goal:Math.ceil(target*rates.close/100)}
}
function references14(rows,op){
 const seen=new Set()
 return rows.filter(([firm,line,code])=>{
   if(op!=='total')return line.toLowerCase()===op
   if(code==null||!String(code).trim())return true
   const k=firm+'|'+String(code).trim().toLowerCase()
   if(seen.has(k))return false
   seen.add(k)
   return true
 })
}
function priorities14(rows,valid,[d,c,g]=[50,30,20]){
 const pool=rows.filter(v=>v.requests>0&&v.gap>0&&v.lead>0)
 const searches=Math.max(1,...pool.map(v=>v.requests)),deals=Math.max(0,...pool.map(v=>v.deals))
 const use=Boolean(valid&&deals)
 for(const v of pool){
   v.score=(d*v.requests/searches+(use?c*v.deals/deals:0)+g*v.gap/v.target)*100/(use?100:d+g)
   v.formula=d+' × '+v.requests+'/'+searches+(use?' + '+c+' × '+v.deals+'/'+deals:'')+' + '+g+' × '+v.gap+'/'+v.target
   if(!use)v.formula='('+v.formula+') × 100/'+(d+g)
 }
 pool.sort((a,b)=>b.score-a.score||b.requests-a.requests||b.gap-a.gap||a.z.localeCompare(b.z,'es'))
 pool.forEach((v,i)=>v.rank=i+1)
 return use
}
function territorio14({firms,aliases,unresolved,norm,openArea}){
 const root=document.getElementById('plan14')
 if(!root)return
 const q=s=>root.querySelector(s),out=q('[data-output]'),status=q('[role=status]'),zone14=q('[data-zone14]'),filter14=q('[data-filter14]')
 let year=+root.dataset.year,prior=year-1
 let op=new URLSearchParams(location.search).get('line')==='venta'?'venta':'arriendo',mode=0,token=0,report
 const cache=new Map(),money=new Map()
 const add=(p,t,v='',css='')=>{const e=document.createElement(t);e.textContent=v;e.className=css;p.append(e);return e}
 const share=(v,n)=>n?(100*v/n).toLocaleString('es-CO',{maximumFractionDigits:1})+' %':'—'
 async function read(params){
   const url=location.pathname+'?'+new URLSearchParams({view:'markets',year,month:0,...params})
   if(!cache.has(url))cache.set(url,(async()=>{
     for(let i=0;i<40;i++){
       const r=await (window.marketFetch||fetch)(url,{cache:'no-store'})
       if(!r.ok)throw Error()
       const data=await r.json()
       if(!data?.step)return data
     }
     throw Error()
   })().catch(()=>null))
   return cache.get(url)
 }
 function buttons(){
   root.querySelectorAll('[data-op],[data-mode]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.op===op||Number(b.dataset.mode)===mode)))
 }
 async function load(){
   const t=++token,ln=op,month=+q('[data-eval14]').value,elapsed=month%12
   year=Number(root.dataset.year)+(month===12?1:0);prior=year-1
   root.querySelector('h3').textContent='Penetración por barrio · SuCasa y las 16 inmobiliarias · Metas mensuales '+year
   zone14.disabled=true
   if(ln==='total'&&mode>1)mode=0
   if(ln!=='total'&&filter14.querySelector('[value=five]').disabled&&!zone14.value&&!q('input').value)filter14.value='five'
   root.querySelectorAll('[data-mode]').forEach(b=>b.hidden=ln==='total'&&+b.dataset.mode>1)
   for(const option of filter14.options)option.disabled=ln==='total'&&['five','gap','validate','signal'].includes(option.value)
   if(filter14.selectedOptions[0].disabled)filter14.value=''
   const gapSort=q('[data-sort14] option[value=gap]')
   gapSort.disabled=ln==='total'
   if(ln==='total'&&gapSort.selected)q('[data-sort14]').value='leader'
   buttons();report=null;out.replaceChildren();q('progress').hidden=false
   status.textContent='Consultando base de SuCasa, firmas y metas…'
   try{
     const [cuts,settings,initial,review]=await Promise.all([read({competition41:1}),ln==='total'?null:read({priority47:1,line:ln}),read({territory14:1}),elapsed?read({territory14:1,evaluation14:elapsed}):null])
     if(t!==token)return
     const base=elapsed?review:initial
     if(elapsed&&!base?.counts)throw Error('No se confirmó el cierre de SuCasa del mes seleccionado. Revise el plan inicial.')
     const original=cuts?.filter(c=>c.date<=initial?.end).sort((a,b)=>b.date.localeCompare(a.date))[0]
     const cut=cuts?.filter(c=>c.date<=base?.end).sort((a,b)=>b.date.localeCompare(a.date))[0],rates=ln==='total'?{}:settings?.territory?.[ln]?.values
     if(!base?.counts?.[ln]||!cut||!rates)throw Error(!base?.counts?'Falta la base anual de SuCasa.':!cut?'Falta un corte de competencia anterior al plan.':'Faltan las metas de 3.1.7.7.')
     const {groups,at,excluded}=groupTerritory14({base,initial,original,cut,elapsed,ln,firms,aliases,unresolved,norm})
     report={base,initial,original,elapsed,cut,rates,groups,excluded,loading:ln!=='total'}
     render()
     if(ln==='total')return
     const period=elapsed?year:prior
     const [demand,stock,hist]=await Promise.all([read({balance47:'demand',year:period,through14:elapsed||12,line:ln}),read({balance47:'stock'}),read({year:period,month:elapsed,line:ln,focus:'inventory',compare318:1,territory42:1})])
     if(t!==token)return
     const closed=hist?.years?.[period]
     activity14(at,demand,stock,closed,ln)
     Object.assign(report,{loading:false,demand,stock,closed,at})
     render()
   }catch(e){if(t===token){status.textContent=e.message+' Pulse Actualizar para reintentar.';report=null;out.replaceChildren()}}
   finally{if(t===token)q('progress').hidden=!!(!report||!report.pending&&!report.checking)}
 }
 const settings14={arriendo:[0,50,0],venta:[0,50,0]}
 window.refRate35=op=>settings14[op][1]
 const controls=[q('[data-scenario]'),q('[data-percent]'),q('[data-channel]')]
 controls.forEach((el,i)=>el.onchange=()=>{
   if(!el.checkValidity()||el.value===''){el.value=settings14[op][i];return}
   settings14[op][i]=i===1?Number(el.value):el.selectedIndex;render()
 })
 async function loadExits(snapshot){
   snapshot.pending=true;q('progress').hidden=false
   const data=await read({focus:'review',returns14:1,line:'arriendo'})
   if(snapshot!==report)return
   const exits=data?.withdrawals?.[op]?.replacement
   snapshot.history=data
   snapshot.pending=false;snapshot.done=true;q('progress').hidden=true
   applyExits14(snapshot,exits,data?.end)
   render()
 }
 async function recover(snapshot){
   snapshot.checking=true;q('progress').hidden=false
   const data=snapshot.elapsed?await read({focus:'review',returns14:1,history14:1,year,month:snapshot.elapsed,line:op}):snapshot.history
   if(snapshot!==report)return
   snapshot.candidates=data?.end===snapshot.base.end?data?.withdrawals?.[op]:null
   snapshot.checked=true;snapshot.checking=false;q('progress').hidden=true
   render()
 }
 function render(){
   buttons();q('[data-options]').hidden=mode<4
   if(op!=='total')controls.forEach((el,i)=>{if(i===1)el.value=settings14[op][i];else el.selectedIndex=settings14[op][i]})
   controls[2].parentElement.hidden=mode!==5
   if(!report)return
   const {base,initial,original,elapsed,cut,rates,groups,loading,demand,stock,closed,excluded}=report
   const salesHold=op==='venta'&&(!closed?.rows?.length||closed?.stats?.pending||closed?.stats?.unsigned)
   const validDeals=closed?.complete&&!salesHold
   if(mode>=4&&!loading&&!report.done&&!report.pending)loadExits(report)
   const filter=filter14.value,query=norm(q('input').value)
   const combined=op==='total',sort=q('[data-sort14]').value
   const next='Enero Febrero Marzo Abril Mayo Junio Julio Agosto Septiembre Octubre Noviembre Diciembre'.split(' ')[elapsed]+' '+year
   const universe=[...groups.values()].map(v=>combined?{...v,lead:Math.max(...v.counts),external:v.counts.reduce((a,b)=>a+b,0)}:{...v,...projection14(v.base,v.counts,rates,elapsed)})
   const use=priorities14(universe,validDeals,root.dataset.weights?.split(',').map(Number))
   const keys=universe.slice().sort((a,b)=>a.z.localeCompare(b.z,'es'))
   if(report.zoneCount!==keys.length){
     const old=zone14.value
     zone14.replaceChildren(new Option('Todos',''),...keys.map(v=>new Option(v.z,v.k)))
     if(groups.has(old))zone14.value=old
     else if(old&&loading)zone14.add(new Option(old,old,true,true))
     report.zoneCount=keys.length
   }
   zone14.disabled=false
   const rows=universe.filter(v=>(!zone14.value||v.k===zone14.value)&&v.k.includes(query)&&(!filter||(filter==='five'?v.rank<=5:filter==='gap'?v.gap:filter==='validate'?demand?.rows&&v.gap&&!v.requests:filter==='signal'?demand?.rows&&v.gap&&v.requests:!v.lead)))
    .sort((a,b)=>(filter==='five'?a.rank-b.rank:sort==='leader'?b.lead-a.lead:sort==='total'?b.base+b.external-a.base-a.external:sort==='gap'?b.gap-a.gap:0)||a.z.localeCompare(b.z,'es'))
   status.textContent='SuCasa '+base.end+' · Competencia '+cut.date+' · '+rows.length+' barrios · Muestra parcial · '+excluded+' fichas de SuCasa fuera de la matriz por ubicación sin validar. '+(loading?'Consultando demanda, cotizables y cierres…':'')
   out.replaceChildren()
   const sum=k=>rows.reduce((a,v)=>a+v[k],0)
   add(out,'p','Líder / total = fichas de la primera firma externa / todas las fichas observadas del barrio, incluida SuCasa. En empate se muestra la cifra de una firma. Un inmueble anunciado por varias firmas puede repetirse.')
   if(cut.date.slice(0,7)!==base.end.slice(0,7))add(out,'p','Sin corte externo del mes. Se mantiene la última referencia disponible. Valide el liderazgo antes de cambiar la gestión.','warn')
   if(elapsed&&!combined)add(out,'p','Revisión a '+base.end+' · '+(12-elapsed)+' meses por gestionar. Los meses cerrados quedan fuera del reparto. Las salidas y referidos de referencia corresponden a '+prior+'.')
   if(combined)add(out,'b','Consolidado · SuCasa '+sum('base')+' · Competencia '+sum('external')+' · Total '+(sum('base')+sum('external'))+'. Mixtos una vez por referencia en SuCasa y por código dentro de cada firma. Consulte las metas por operación.')
   else if(mode===0){
     if(filter==='five'&&loading){add(out,'p','Calculando prioridades de '+next+'…');return}
     const net=rows.reduce((s,v)=>s+v.months[elapsed]-v.base,0)
     add(out,'b',next+' · '+(filter==='five'?'Prioridades':'Referencia para la selección')+' · Base '+sum('base')+' · Meta '+(sum('base')+net)+' · Aumento neto +'+net)
     if(Object.keys(cut.blocked||{}).some(k=>k.endsWith('|'+(op==='venta'?'Venta':'Arriendo'))))add(out,'small',' · Propuesta provisional por cobertura parcial de las firmas.')
     add(out,'p','★ Hasta cinco barrios por operación con búsquedas, líder observado y brecha positiva. La selección se calcula antes de filtrar. '+(loading?'Consultando actividad…':'Actividad de enero a mes '+(demand?.to||'sin dato')+' de '+(elapsed?year:prior)+'. '+(use?'':'Prioridad provisional sin componente de cierres.')))
     const guide=add(out,'details')
     add(guide,'summary','Cómo elegimos los cinco barrios y calculamos la meta')
     add(guide,'p','50 puntos por búsquedas y 30 por volumen de cierres propios, cada uno dividido por el máximo entre candidatos. Los 20 restantes miden la brecha anual dividida por la meta anual. Si faltan cierres conciliados o todos son cero, se reescala el puntaje sobre 70. Desempate por búsquedas, brecha y nombre. El volumen de cierres indica actividad, no rentabilidad.')
     add(guide,'p','Meta de '+next+' = base + aumento neto. Se divide el faltante de liderazgo entre '+(12-elapsed)+' meses y se redondea hacia arriba. El resto de los barrios sigue visible en Todos los barrios. El puntaje orienta la gestión y no cambia el presupuesto.')
     if(!loading&&!demand?.rows)add(out,'p','Demanda sin validar. Consulte Todos los barrios para revisar el inventario.','warn')
   }else add(out,'b','Base '+sum('base')+' · Objetivo anual '+sum('target')+' · Aumento neto anual +'+sum('gap'))
   if(mode===7&&!loading&&report.ok){
     if(!report.checked){
       add(out,'p','Cruzando los desistimientos de SuCasa con la meta del mes…')
       if(!report.checking)recover(report)
       return
     }
     if(!report.candidates||!demand?.rows){add(out,'p','Falta conciliar los retiros o la demanda al corte. Pulse Actualizar.','warn');return}
   }
   if(mode!==0&&demand?.rows){
     const missing=rows.filter(v=>!v.requests).reduce((a,v)=>a+v.gap,0)
     add(out,'p','De las '+sum('gap')+' fichas adicionales, '+(sum('gap')-missing)+' corresponden a barrios con búsquedas y '+missing+' requieren validar demanda. Una búsqueda por sí sola no justifica la cuota.')
   }
   if(!loading&&salesHold){
     const s=closed?.stats||{}
     add(out,'p','Ventas propias pendientes de conciliación · Confirmadas '+(s.confirmed??'S/D')+' · Sin confirmar '+(s.unsigned??'S/D')+' · Por conciliar '+(s.pending??'S/D')+' · Terceros excluidos '+(s.outside??'S/D')+'.','warn')
   }
   if(mode>=4){
     if(loading||report.pending){add(out,'p','Conciliando demanda, retiros y salidas comerciales por inmueble…');return}
     if(!report.ok){add(out,'p','Reposición pendiente. Pulse Actualizar para reintentar.');return}
     return capture14({candidates:report.candidates,next,rows,groups,op,year,rates,demand,validDeals,base:initial,elapsed,money,settings:settings14[op],unplaced:report.unplaced,add,out,mode,norm,aliases})
   }
   if(!combined||mode===1)add(out,'p',[
    'Hasta 30 referencias externas +'+rates.small+' %, de 31 a 100 +'+rates.medium+' %, más de 100 +'+rates.large+' %. La meta cubre todas las firmas observadas.',
    'Cada celda muestra fichas y participación. Verde identifica a SuCasa y dorado al líder externo, incluidos los empates. Desplace la tabla hacia la derecha.',
    'Inventario objetivo al cierre de cada mes de '+year+'. No sume los meses. La última columna estima cierres propios anuales con la tasa de '+rates.close+' %.',
    'Búsquedas y cierres de '+(elapsed?year:prior)+' hasta mes '+(demand?.to||'pendiente')+' · '+(validDeals?'Cierres conciliados':'Cierres parciales o pendientes')+' · Cotizables '+(stock?.day||'pendientes')+' · '+(initial?.matched?'Referidos verificados de 5.3.1':'5.3.1 sin vínculos territoriales confirmados')+'. Simule el aporte por barrio en COP.'
   ][mode])
   const table=add(add(out,'div','','grid14'),'table'),head=table.createTHead().insertRow(),body=table.createTBody()
   const labels=[['Líder externo','Líder / total','SuCasa base','Cuota SKC','Meta '+next,'Cuota meta','Aumento neto','Prioridad / 100'],['SuCasa',...firms],['Base',...'Ene Feb Mar Abr May Jun Jul Ago Sep Oct Nov Dic'.split(' '),'Cierres año'],['Búsquedas','Cotizables hoy','Brecha del plan','Referidos','Cierres propios','Meta cierres','Margen proyectado','Gestión sugerida']][mode]
   if(combined&&mode===0)labels.splice(4)
   if(elapsed&&mode===0&&!combined)labels[2]='SuCasa al cierre'
   if(mode===2&&elapsed)labels.push('Plan al mes','Dic. inicial')
   for(const title of ['Barrio',...labels])add(head,'th',title)
   for(const v of rows){
     const row=body.insertRow(),n=v.base+v.external
     const cell=(s,c)=>add(row,'td',s,c)
     const district=cell((v.rank<=5?'★ '+v.rank+' · ':'')+v.z)
     if(n&&mode<=1){
       const go=add(district,'button','Ver fichas · 4.2','go42')
       go.type='button'
       go.setAttribute('aria-label','Ver fichas de '+v.z+' en 4.2')
       go.onclick=()=>openArea({v,base,cut,op})
     }
     if(mode===0){
       cell(v.lead?firms.filter((_,i)=>v.counts[i]===v.lead).join(' / '):'Sin observar')
       cell((v.lead||'—')+' / '+(n||'—'));cell(v.base,'skc14');cell(v.lead?share(v.base,n):'—')
       if(combined)continue
       const goal=v.months[elapsed],increase=goal-v.base
       cell(v.lead?goal:'—');cell(v.lead?share(goal,v.external+goal):'—');cell(v.lead?increase:'Validar',increase?'lead14':'')
       const score=cell('')
       if(v.rank){
         const info=add(score,'details')
         add(info,'summary',v.score.toFixed(1).replace('.',',')+' · Ver cálculo')
         add(info,'p',v.requests+' búsquedas · '+(use?v.deals+' cierres':'cierres sin puntuar'))
         add(info,'p',v.formula)
         add(info,'p','Meta del mes = '+v.base+' + redondeo superior de '+v.gap+' / '+(12-elapsed))
       }else score.textContent=loading?'Consultando…':!v.lead?'Validar líder':!v.gap?'Cubierto':!demand?.rows?'Sin base':'Sin búsquedas'
     }else if(mode===1){
       cell(v.base+(v.lead?' · '+share(v.base,n):''),'skc14')
       v.counts.forEach(x=>cell(x?x+' · '+share(x,n):'—',x&&x===v.lead?'lead14':''))
     }else if(mode===2){
       cell(v.base);v.months.forEach(x=>cell(x??'—'));cell(v.goal,'skc14')
       if(elapsed){
         const ref=original&&projection14(v.start,v.startCounts,rates)
         cell(ref?.months[elapsed-1]??'—');cell(ref?.target??'—')
       }
     }else{
       cell(demand?.rows?v.requests:'S/D');cell(stock?.stock?v.ready:'S/D');cell(v.lead?v.gap:'Validar')
       cell(v.refs||'S/D');cell(closed?.rows&&(validDeals||v.deals)?v.deals:'S/D');cell(v.goal)
       const box=add(cell(''),'details'),summary=add(box,'summary','Simular'),key=op+v.k
       const decision=cell('')
       if(loading){summary.textContent='Consultando…';continue}
       const values=money.get(key)||['','','']
       const update=()=>{
         const ok=values.every(x=>x!==''&&Number.isFinite(+x)&&+x>=0)
         const margin=(values[0]-values[1])*v.goal-values[2]
         summary.textContent=ok?'$ '+margin.toLocaleString('es-CO'):'Simular'
         decision.textContent=!v.lead?'Validar presencia':!v.gap?'Defender posición':!v.requests?'Validar demanda':ok&&margin<=0?'Revisar costos':!validDeals?'Conciliar cierres':!v.deals?'Probar demanda':!ok?'Simular margen':v.refs?'Activar referidos 5.3.1':'Validar aliados 5.3.1'
       }
       ;['Ingreso SKC por cierre','Costo por cierre','Captación y promoción anual'].forEach((s,i)=>{
         const field=add(add(box,'label',s),'input');field.type='number';field.min=0;field.value=values[i];add(box,'br')
         field.oninput=()=>{values[i]=field.value;money.set(key,values);update()}
       })
       add(box,'small','(Ingreso − costo) × meta de cierres − inversión anual');update()
     }
   }
   if(!rows.length)add(out,'p',filter==='five'?'Sin prioridades verificables. Seleccione Todos los barrios para revisar la oferta.':'Sin barrios para esta selección.')
 }
 document.querySelectorAll('[data-recover]').forEach(a=>a.onclick=()=>{
   op=a.dataset.recover;mode=7;zone14.value='';q('input').value='';filter14.value='five'
   cache.clear();load()
 })
 root.addEventListener('show14',()=>{if(!token)load()})
 if(!root.hidden&&!token)load()
 q('[data-eval14]').onchange=load
 q('[data-update]').onclick=()=>{cache.clear();load()}
 zone14.onchange=()=>{q('input').value='';filter14.value='';render()}
 q('input').oninput=()=>{zone14.value='';filter14.value='';render()}
 filter14.onchange=()=>{zone14.value='';q('input').value='';render()}
 q('[data-sort14]').onchange=()=>{if(filter14.value==='five')filter14.value='';render()}
 root.querySelectorAll('[data-op]').forEach(b=>b.onclick=()=>{if(op!==b.dataset.op){op=b.dataset.op;load()}})
 root.querySelectorAll('[data-mode]').forEach(b=>b.onclick=()=>{mode=+b.dataset.mode;render()})
 buttons()
}

function groupTerritory14({base,initial,original,cut,elapsed,ln,firms,aliases,unresolved,norm}){
     const groups=new Map(),at=z=>{
       z=aliases.get(z)||z
       if(!z||unresolved.has(z)||/^(sin barrio|sin dato|sin preferencia|ubicación por validar|sin precisar)$/i.test(z))return
       const k=norm(z)
       if(!groups.has(k))groups.set(k,{z,k,base:0,start:0,startCounts:firms.map(()=>0),counts:firms.map(()=>0),requests:0,ready:0,deals:0,refs:0})
       return groups.get(k)
     }
     for(const [z,[n,r]] of Object.entries(base.counts[ln])){
       const v=at(z);if(v){v.base+=n;v.refs+=r}
     }
     for(const [i,l,,z] of references14(cut.rows,ln))if(firms[i]){
       const v=at(z);if(v)v.counts[i]++
     }
     if(elapsed&&original&&initial?.counts?.[ln]){
       for(const [z,[n,r]] of Object.entries(initial.counts[ln])){
         const v=at(z);if(v){v.start+=n;v.refs=r}
       }
       for(const [i,,,z] of references14(original.rows,ln))if(firms[i]){
         const v=at(z);if(v)v.startCounts[i]++
       }
     }
     const excluded=Object.values(base.counts[ln]).reduce((a,b)=>a+b[0],0)-[...groups.values()].reduce((a,b)=>a+b.base,0)
 return {groups,at,excluded}
}
function activity14(at,demand,stock,closed,ln){
     for(const p of demand?.rows||[])for(const v of new Set(p.zones.map(at)))if(v)v.requests+=p.count
     for(const [state,l,,z] of stock?.stock||[])if(l.toLowerCase()===ln&&state==='ready'){const v=at(z);if(v)v.ready++}
     for(const r of closed?.rows||[]){const v=at(r[0]);if(v)v.deals++}
}
function applyExits14(snapshot,exits,end){
   if(exits&&end===snapshot.initial?.end){
     snapshot.unplaced=0
     for(const [z,r] of Object.entries(exits)){
       const v=snapshot.at(z)
       if(!v){snapshot.unplaced+=r.retiro+r.comercial+r.ambas;continue}
       v.exits??=Array(12).fill(0)
       r.months.forEach((n,i)=>v.exits[i]+=n)
       v.overlap=(v.overlap||0)+r.ambas
     }
     snapshot.ok=true
   }
}
