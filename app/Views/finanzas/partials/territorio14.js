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
function territorio14({firms,aliases,unresolved,norm,openArea}){
 const root=document.getElementById('plan14')
 if(!root)return
 const q=s=>root.querySelector(s),out=q('[data-output]'),status=q('[role=status]'),year=+root.dataset.year,prior=year-1
 let op=new URLSearchParams(location.search).get('line')==='venta'?'venta':'arriendo',mode=0,token=0,report
 const cache=new Map(),money=new Map(),five=['zonanorte','manga','bosque','santalucia','ternera']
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
   const t=++token,ln=op,elapsed=+q('[data-eval14]').value
   if(ln==='total'&&mode>1)mode=0
   root.querySelectorAll('[data-mode]').forEach(b=>b.hidden=ln==='total'&&+b.dataset.mode>1)
   for(const option of q('select').options)option.disabled=ln==='total'&&['gap','validate','signal'].includes(option.value)
   if(q('select').selectedOptions[0].disabled)q('select').value=''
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
     report={base,initial,original,elapsed,cut,rates,groups,excluded,loading:ln!=='total'}
     render()
     if(ln==='total')return
     const [demand,stock,hist]=await Promise.all([read({balance47:'demand',year:prior,line:ln}),read({balance47:'stock'}),read({year:prior,line:ln,focus:'inventory',compare318:1,territory42:1})])
     if(t!==token)return
     const closed=hist?.years?.[prior]
     for(const p of demand?.rows||[])for(const v of new Set(p.zones.map(at)))if(v)v.requests+=p.count
     for(const [state,l,,z] of stock?.stock||[])if(l.toLowerCase()===ln&&state==='ready'){const v=at(z);if(v)v.ready++}
     for(const r of closed?.rows||[]){const v=at(r[0]);if(v)v.deals++}
     Object.assign(report,{loading:false,demand,stock,closed,at})
     render()
   }catch(e){if(t===token){status.textContent=e.message+' Pulse Actualizar para reintentar.';report=null;out.replaceChildren()}}
   finally{if(t===token)q('progress').hidden=!!(!report||!report.pending)}
 }
 const settings14={arriendo:[0,50,0],venta:[0,50,0]}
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
   snapshot.pending=false;snapshot.done=true;q('progress').hidden=true
   if(exits&&data.end===snapshot.initial?.end){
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
   const filter=q('select').value,query=norm(q('input').value)
   const combined=op==='total',sort=q('[data-sort14]').value
   const rows=[...groups.values()].map(v=>combined?{...v,lead:Math.max(...v.counts),external:v.counts.reduce((a,b)=>a+b,0)}:{...v,...projection14(v.base,v.counts,rates,elapsed)})
    .filter(v=>v.k.includes(query)&&(!filter||(filter==='five'?five.includes(v.k):filter==='gap'?v.gap:filter==='validate'?demand?.rows&&v.gap&&!v.requests:filter==='signal'?demand?.rows&&v.gap&&v.requests:!v.lead)))
    .sort((a,b)=>(sort==='leader'?b.lead-a.lead:sort==='total'?b.base+b.external-a.base-a.external:sort==='gap'?b.gap-a.gap:0)||a.z.localeCompare(b.z,'es'))
   status.textContent='SuCasa '+base.end+' · Competencia '+cut.date+' · '+rows.length+' barrios · Muestra parcial · '+excluded+' fichas de SuCasa fuera de la matriz por ubicación sin validar. '+(loading?'Consultando demanda, cotizables y cierres…':'')
   out.replaceChildren()
   const sum=k=>rows.reduce((a,v)=>a+v[k],0)
   add(out,'p','Líder / total = fichas de la primera firma externa / todas las fichas observadas del barrio, incluida SuCasa. En empate se muestra la cifra de una firma. Un inmueble anunciado por varias firmas puede repetirse.')
   if(cut.date.slice(0,7)!==base.end.slice(0,7))add(out,'p','Sin corte externo del mes. Se mantiene la última referencia disponible. Valide el liderazgo antes de cambiar la gestión.','warn')
   if(elapsed&&!combined)add(out,'p',elapsed===12?'Cierre anual. La brecha queda para revisión del siguiente plan.':'Revisión a '+base.end+' · '+(12-elapsed)+' meses por gestionar. Los meses cerrados quedan fuera del reparto. La demanda, salidas y referidos de referencia corresponden a '+prior+'.')
   if(combined)add(out,'b','Consolidado · SuCasa '+sum('base')+' · Competencia '+sum('external')+' · Total '+(sum('base')+sum('external'))+'. Mixtos una vez por referencia en SuCasa y por código dentro de cada firma. Consulte las metas por operación.')
   else add(out,'b','Base '+sum('base')+' · Diciembre '+sum('target')+' · Aumento neto propuesto +'+sum('gap')+' · '+rows.filter(v=>!v.lead).length+' barrios sin referencia externa')
   if(demand?.rows){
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
     return capture14({rows,groups,op,year,rates,demand,validDeals,base:initial,elapsed,money,settings:settings14[op],unplaced:report.unplaced,add,out,mode,norm,aliases})
   }
   if(!combined||mode===1)add(out,'p',[
    'Hasta 30 referencias externas +'+rates.small+' %, de 31 a 100 +'+rates.medium+' %, más de 100 +'+rates.large+' %. La meta cubre todas las firmas observadas. ★ Cinco barrios en seguimiento.',
    'Cada celda muestra fichas y participación. Verde identifica a SuCasa y dorado al líder externo, incluidos los empates. Desplace la tabla hacia la derecha.',
    'Inventario objetivo al cierre de cada mes de '+year+'. No sume los meses. La última columna estima cierres propios anuales con la tasa de '+rates.close+' %.',
    'Búsquedas y cierres de '+prior+' hasta mes '+(demand?.to||'pendiente')+' · '+(validDeals?'Cierres conciliados':'Cierres parciales o pendientes')+' · Cotizables '+(stock?.day||'pendientes')+' · '+(base.matched?'Referidos verificados de 5.3.1':'5.3.1 sin vínculos territoriales confirmados')+'. Simule el aporte por barrio en COP.'
   ][mode])
   const table=add(add(out,'div','','grid14'),'table'),head=table.createTHead().insertRow(),body=table.createTBody()
   const labels=[['Líder externo','Líder / total','SuCasa base','Cuota SKC','Meta dic.','Cuota meta','Faltan'],['SuCasa',...firms],['Base',...'Ene Feb Mar Abr May Jun Jul Ago Sep Oct Nov Dic'.split(' '),'Cierres año'],['Búsquedas','Cotizables hoy','Brecha del plan','Referidos','Cierres propios','Meta cierres','Margen proyectado','Gestión sugerida']][mode]
   if(combined&&mode===0)labels.splice(4)
   if(elapsed&&mode===0&&!combined){
     labels[2]='SuCasa al cierre'
     labels.splice(4,0,'Plan al mes','Dic. inicial')
     labels[6]='Dic. revisado'
   }
   for(const title of ['Barrio',...labels])add(head,'th',title)
   for(const v of rows){
     const row=body.insertRow(),n=v.base+v.external
     const cell=(s,c)=>add(row,'td',s,c)
     const district=cell((five.includes(v.k)?'★ ':'')+v.z)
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
       if(elapsed){
         const ref=original&&projection14(v.start,v.startCounts,rates)
         cell(ref?.months[elapsed-1]??'—');cell(ref?.target??'—')
       }
       cell(v.target);cell(v.lead?share(v.target,v.external+v.target):'—');cell(v.lead?v.gap:'Validar',v.gap?'lead14':'')
     }else if(mode===1){
       cell(v.base+(v.lead?' · '+share(v.base,n):''),'skc14')
       v.counts.forEach(x=>cell(x?x+' · '+share(x,n):'—',x&&x===v.lead?'lead14':''))
     }else if(mode===2){
       cell(v.base);v.months.forEach(x=>cell(x??'—'));cell(v.goal,'skc14')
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
   if(!rows.length)add(out,'p','Sin barrios para esta selección.')
 }
 root.addEventListener('show14',()=>{if(!token)load()})
 if(!root.hidden&&!token)load()
 q('[data-eval14]').onchange=load
 q('[data-update]').onclick=()=>{cache.clear();load()}
 q('input').oninput=q('select').onchange=q('[data-sort14]').onchange=render
 root.querySelectorAll('[data-op]').forEach(b=>b.onclick=()=>{if(op!==b.dataset.op){op=b.dataset.op;load()}})
 root.querySelectorAll('[data-mode]').forEach(b=>b.onclick=()=>{mode=+b.dataset.mode;render()})
 buttons()
}
