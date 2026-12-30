function demandQueue35(profiles,closed,key){
 const bins=new Map(),deals=new Map()
 for(const [zone,type] of closed?.rows||[]){
   const id=JSON.stringify([key(zone),key(type)])
   deals.set(id,(deals.get(id)||0)+1)
 }
 for(const p of profiles){
   const zs=[...new Map(p.zones.map(z=>[key(z),z])).values()],ts=[...new Set(p.types)]
   const known=zs.length===1&&ts.length===1
   const id=JSON.stringify([zs.map(key).sort(),ts.map(key).sort()])
   if(!bins.has(id))bins.set(id,{zone:zs.join(' / ')||'Por precisar',type:ts.join(' / ')||'Por precisar',n:0,budget:0,known,closed:known&&closed?.rows?deals.get(JSON.stringify([key(zs[0]),key(ts[0])]))||0:null})
   const b=bins.get(id)
   b.n+=p.count
   if(p.high>0)b.budget+=p.count
 }
 return [...bins.values()].sort((a,b)=>Number(b.known)-Number(a.known)||b.n-a.n).map(b=>[b.zone,b.type,b.n,b.budget,b.closed??'—',!b.known?'Precisar alternativas':!b.budget?'Aclarar presupuesto':b.closed?'Con cierres en el segmento':'Validar interés'])
}
function comparable35(list,size,range,metrics,norm){
 const groups=new Map(),seen=new Set()
 let invalid=0,repeat=0
 for(const r of list){
   if(r[3]==='Ubicación por validar'||!r[3]||!r[4]||!(r[6]>0&&r[7]>0)){invalid++;continue}
   const ref=JSON.stringify([r[0],norm(r[2])])
   if(r[2]!=null&&String(r[2]).trim()){
     if(seen.has(ref)){repeat++;continue}
     seen.add(ref)
   }
   const k=JSON.stringify([norm(r[3]),norm(r[4]),size(r)])
   if(!groups.has(k))groups.set(k,[])
   groups.get(k).push(r)
 }
 const rows=[...groups.values()].sort((a,b)=>b.length-a.length).map(g=>{
   const m=metrics(g),r=g[0]
   return [r[3],r[4],range(size(r)),g.length,m[5],m[6],g.length>=5?'Mayor base':g.length>=3?'Limitada':'Escasa']
 })
 return {rows,invalid,repeat}
}
function runSKC35(ctx){
 const {firms,aliases,unresolved,norm,weeklyItems47,metrics41,size44,range44,band}=ctx
 const root=document.getElementById('runSKC35'),q=s=>root.querySelector(s)
 const labels={'06':'Penetración','07':'Recuperables','12':'Demanda potencial','14':'Desviaciones','16':'Reposición','20':'Comparables','23':'Agenda semanal','34':'Observatorio'}
 const mixed='01 02 03 09 13 15 17 18 21 22 25 28 32'.split(' ')
 Object.assign(labels,{'01':'Presupuesto','02':'Orígenes','03':'Uso de portales','09':'Descartes','13':'Calidad','15':'Disponibilidad','17':'Productividad','18':'Prepublicación','21':'Campañas digitales','22':'Captación dirigida','25':'Referidos','28':'Informes al propietario','32':'Vallas e impresos'})
 const ids=[...mixed,'06','07','12','14','16','20','23','34'],runs={},buttons={}
 const add=(p,t,s)=>{const n=document.createElement(t);n.textContent=s;p.append(n);return n}
 const elapsed=+root.dataset.month%12,year=+root.dataset.plan+(+root.dataset.month===12?1:0),period=elapsed?year:year-1
 const next=new Intl.DateTimeFormat('es-CO',{month:'long',year:'numeric'}).format(new Date(year,elapsed,1))
 const key=z=>norm(aliases.get(z)||z)
 let line=root.dataset.line,selected='06',busy=false
 const picker=q('[data-picker]'),detail=q('[data-detail]')
 const families=['8 internos','13 mixtos'].map((title,i)=>{
   const b=add(q('[data-families]'),'button',title)
   b.type='button';b.onclick=()=>{selected=i?'01':'06';paint()}
   return b
 })
 let rendered
 for(const id of ids){
   const b=buttons[id]=add(picker,'button',id+' '+labels[id]);b.type='button'
   b.onclick=()=>{selected=id;paint()}
 }
 function paint(){
   const state=runs[line]||{},done=Object.keys(state),ok=done.filter(id=>!state[id].error).length
   for(const b of root.querySelectorAll('button[data-line]')){
     b.setAttribute('aria-pressed',String(b.dataset.line===line));b.disabled=busy
   }
   q('[data-refresh]').disabled=busy
   q('progress').value=done.length
   q('[data-state]').textContent=(line==='venta'?'Ventas':'Arriendos')+' · '+ok+' de 21 con resultado · '+(done.length-ok)+' pendientes de datos · '+(busy?'Consultando fuentes…':'Revisión terminada')+' · Plan de '+next
   for(const id of ids){
     buttons[id].hidden=mixed.includes(id)!==mixed.includes(selected)
     buttons[id].setAttribute('aria-pressed',String(selected===id))
     buttons[id].textContent=id+' '+labels[id]+(!state[id]?' …':state[id].error?' · Pendiente':' ✓')
   }
   families.forEach((b,i)=>b.setAttribute('aria-pressed',String(Boolean(i)===mixed.includes(selected))))
   const result=state[selected]
   if(result&&result===rendered)return
   rendered=result
   detail.replaceChildren()
   if(!result){add(detail,'p','Preparando '+labels[selected].toLowerCase()+'…');return}
   const {note,headers,rows,draft}=result
   add(detail,'p',note).className=result.error?'warn':'apane'
   if(result.error)return
   if(['21','32'].includes(selected))prepare35(detail,selected,line,root.dataset.actual,add)
   if(draft){
     const txt=add(detail,'textarea',draft)
     txt.style.cssText='width:100%;box-sizing:border-box;min-height:150px;font:inherit;padding:12px'
     txt.setAttribute('aria-label','Borrador para revisión editorial')
     const b=add(detail,'button','Descargar borrador');b.type='button'
     b.onclick=()=>{
       const a=document.createElement('a')
       a.download='Observatorio-SuCasa-'+line+'.txt';a.href=URL.createObjectURL(new Blob([txt.value],{type:'text/plain;charset=utf-8'}))
       a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000)
     }
   }
   if(!rows.length){add(detail,'p','Sin casos para este corte.');return}
   if(rows.length>10){
     const filter=add(detail,'input','')
     filter.placeholder='Filtrar resultados';filter.setAttribute('aria-label',filter.placeholder)
     filter.oninput=()=>{for(const r of body.rows)r.hidden=!norm(r.textContent).includes(norm(filter.value))}
   }
   const wrap=add(detail,'div','');wrap.className='atable'
   const table=add(wrap,'table',''),h=table.createTHead().insertRow(),body=table.createTBody()
   for(const title of headers)add(h,'th',title)
   for(const values of rows){
     const tr=body.insertRow()
     for(const v of values){
       const c=tr.insertCell()
       if(v?.href?.startsWith('?'))add(c,'a','Preparar en 5.3.1').href=v.href
       else if(v?.text){
         const d=add(c,'details','');add(d,'summary','Ver borrador')
         const txt=add(d,'textarea',v.text);txt.rows=7;txt.cols=36
       }else c.textContent=v??'—'
     }
   }
 }
 async function execute(){
   if(busy)return
   busy=true
   const ln=line,operation=ln==='venta'?'Venta':'Arriendo',out=runs[ln]={}
   paint()
   const publish=(id,note,headers,rows,draft)=>{out[id]={note,headers,rows,draft,error:!headers};paint()}
   const get=async params=>{
     const url=location.pathname+'?'+new URLSearchParams({view:'markets',line:ln,year,month:0,...params})
     try{
       for(let j=0;j<40;j++){
         const r=await (window.marketFetch||fetch)(url,{cache:'no-store',signal:AbortSignal.timeout(100000)})
         if(!r.ok)return null
         const data=await r.json()
         if(!data?.step)return data
       }
     }catch{}
     return null
   }
   const stage=mixed35({root,ln,publish,get}).catch(()=>{})
   try{
     let inv;try{inv=window.inventoryReview35?.(ln)}catch{}
     if(inv){
       const gaps=inv.rows.filter(x=>x.gap&&x.gap[1]!=='ok').sort((a,b)=>Math.abs(b.gap[0])-Math.abs(a.gap[0]))
       publish('14','3.1.7 · Inventario al '+inv.date+' frente a metas de composición '+inv.year+' · '+(inv.version?'Versión '+inv.version:'Propuesta sin aprobar')+'. Desviaciones superiores a 2 puntos porcentuales. Una ficha puede pertenecer a varios grupos.',['Grupo','Segmento','Fichas / base','Meta %','Brecha en puntos','Revisión'],gaps.map(x=>[({type:'Tipo',use:'Uso',stratum:'Estrato vivienda'})[x.key],x.name,x.n+' / '+x.base,x.target,x.gap[0],Math.abs(x.gap[0])>5?'Alta':'Media']))
     }else publish('14','Falta inventario o lectura de metas de 3.1.7.')
     const [cuts,cfg]=await Promise.all([get({competition41:1}),get({priority47:1})])
     const latest=Array.isArray(cuts)?cuts.slice().sort((a,b)=>b.date.localeCompare(a.date))[0]:null
     const ads=(latest?.rows||[]).filter(r=>r[1]===operation&&firms[r[0]]).map(r=>{
       const copy=r.slice();copy[3]=unresolved.has(r[3])?'Ubicación por validar':aliases.get(r[3])||r[3];return copy
     })
     if(ads.length){
       const {rows,invalid,repeat}=comparable35(ads,size44,range44,metrics41,norm)
       const headers=['Barrio','Tipo','Área m²','Fichas','Mediana COP/m²'+(ln==='arriendo'?' al mes':''),'CV','Muestra']
       publish('20','4.3 · Corte '+latest.date+' · '+invalid+' sin datos válidos y '+repeat+' códigos repetidos excluidos. Precios de oferta por firma. Una propiedad puede aparecer en varias firmas. CV mide dispersión.',headers,rows)
       const lead=rows.filter(r=>r[3]>=5).slice(0,3)
       if(lead.length){
         const text=lead.map(([z,t,a,n,m,cv])=>z+' · '+t+' · '+a+' m² · '+n+' referencias · mediana '+m+' COP/m²'+(ln==='arriendo'?' al mes':'')+' · CV '+cv).join('\n')
         const draft='Observatorio Inmobiliario SuCasa | Cartagena · '+operation+' · '+latest.date+'\n¿Qué valores se están anunciando en los segmentos con más referencias de esta muestra?\n'+text+'\nFuente: Competencia 4.3, muestra parcial de anuncios. Son precios publicados. Una propiedad puede figurar en varias firmas. No acreditan cierres ni avalúos.\n'+(ln==='venta'?'¿Quiere comparar su presupuesto con inmuebles similares?':'¿Quiere contrastar el canon de su inmueble con el de su sector?')+' Solicite un comparativo a SuCasa.'
         publish('34','4.5.4 · Borrador para LinkedIn y Esencia. Revisar vigencia, administración, amoblamiento y dispersión antes de aprobar. Mínimo provisional de cinco fichas por segmento. Sin publicación automática.',headers,lead,draft)
       }else publish('34','Sin segmentos con cinco precios y áreas verificables.')
     }else for(const i of ['20','34'])publish(i,'Falta un corte de competencia con anuncios de esta operación.')
     const report=JSON.parse(document.getElementById('needsData41')?.textContent||'null')
     if(report?.available)publish('15','3.2 · '+report.year+' · Validar antes de captar. Los candidatos por renovar todavía no cubren la meta.',['Barrio','Tipo','Estrato','Presupuesto','Objetivo','Cubiertos','Por renovar','Validar','Captar','Acción'],profiles35(report,ln,band))
     try{if(report?.available&&cfg?.[ln]&&ads.length){
       const profiles=report.rows.filter(p=>p.op===ln&&(p.first||p.check))
       const items=weeklyItems47(profiles,ads,{},cfg[ln],operation)
       const week=items.filter(x=>x.week)
       const leads=week.flatMap(x=>{
         const rows=['external','partial','alternative'].flatMap((k,i)=>(x.ext?.[k]||[]).map(r=>[x.rank,x.p.zone,x.p.type,band(x.p),firms[r[0]],r[2],r[6],['Perfil','Parcial','Negociar'][i],x.review||'Validar disponibilidad y colaboración']))
         return rows.length?rows:[[x.rank,x.p.zone,x.p.type,band(x.p),null,null,null,'Sin opción',x.review||'Validar presupuesto']]
       })
       publish('22','4.8 · '+latest.date+' · Confirmar vigencia, exclusividad, condiciones del servicio y colaboración. Registrar evidencia fechada en Comercial.',['Prioridad','Barrio','Tipo','Presupuesto','Firma','Código','COP','Afinidad','Verificar'],leads)
       publish('23','4.7.2 · Cupos '+cfg[ln].capacity+' · Base 3.2 '+(report.base||report.year)+' · Competencia '+latest.date+' · '+items.filter(x=>x.index==null).length+' perfiles sin puntaje. Verifique las condiciones y el presupuesto antes de asignar.',['Puesto','Barrio','Tipo','Presupuesto COP','Índice','Respaldo %','Gestión','Observación'],week.map(x=>[x.rank,x.p.zone,x.p.type,band(x.p),x.index,x.weight,x.action,x.review||x.urgency]))
     }else publish('23','Verifique necesidades del 3.2, parámetros del 4.7.2 y el corte externo.')
     }catch{publish('23','No se pudo conciliar el puntaje. Compruebe los perfiles de 4.7.2.')}
     // ReportReadSteps conserva dos consultas simultáneas por sesión.
     const base=await get({territory14:1,evaluation14:elapsed})
     const request={year:period,balance47:'demand',through14:elapsed||12}
     let demand=await get(request)
     const hist=await get({year:period,month:elapsed,focus:'inventory',compare318:1,territory42:1})
     if(!demand?.rows&&demand?.closed!==false)demand=await get(request)
     const closed=hist?.years?.[period]
     const valid=closed?.complete&&!(ln==='venta'&&(!closed.rows?.length||closed.stats?.pending||closed.stats?.unsigned))
     if(demand?.rows){
       const signals=demandQueue35(demand.rows,closed,key)
       publish('12','2.4 · Enero a mes '+demand.to+' de '+period+' · '+(valid?'Cierres propios conciliados':'Cierres parciales o pendientes, verificar')+'. Cada búsqueda conserva juntas sus alternativas. Un cierre en el mismo barrio y tipo indica actividad, no conversión de esa búsqueda. Los datos pueden estar inferidos.',['Barrio','Tipo','Búsquedas','Con tope','Cierres del segmento','Siguiente paso'],signals)
     }else publish('12','Sin registros conciliados de demanda para el período.')
     const cut=Array.isArray(cuts)&&cuts.filter(x=>x.date<=base?.end).sort((a,b)=>b.date.localeCompare(a.date))[0]
     const rates=cfg?.territory?.[ln]?.values
     if(!base?.counts?.[ln]||!cut?.rows?.some(r=>r[1]===operation)||!rates||!demand?.rows)return
     const {groups,at}=groupTerritory14({...ctx,ln,base,cut,elapsed})
     activity14(at,demand,null,closed,ln)
     const all=[...groups.values()].map(v=>({...v,...projection14(v.base,v.counts,rates,elapsed)}))
     priorities14(all,valid)
     const five=all.filter(v=>v.rank<=5).sort((a,b)=>a.rank-b.rank)
     const note=next+' · SuCasa '+base.end+' · Competencia '+cut.date+' · Demanda hasta mes '+demand.to+' de '+period+'. '+(cut.date.slice(0,7)!==base.end.slice(0,7)?'Falta corte externo del mes. ':'')+(valid?'':'Cierres sin conciliar, se omite su peso. ')+'Muestra parcial.'
     const stamp='skc35.'+root.dataset.key+'.'+ln+'.'+year+'.'+elapsed
     let previous=[],stored=false
     try{
       const list=JSON.parse(localStorage.getItem(stamp)||'[]')
       const rows=five.map(v=>[v.k,v.months[elapsed],v.rank,v.lead,v.base])
       const snapshot={skc:base.end,external:cut.date,rows}
       if(JSON.stringify(list.at(-1))!==JSON.stringify(snapshot))list.push(snapshot)
       localStorage.setItem(stamp,JSON.stringify(list.slice(-12)))
       previous=list.at(-2)?.rows||[];stored=true
     }catch{}
     publish('06',note+' '+(stored?'Hasta 12 versiones distintas de la meta en este navegador. Cambio frente a la anterior del mismo plan.':'Historial local no disponible.'),['Puesto','Barrio','Búsquedas','Líder','SKC','Meta del mes','Cambio','Puntos'],five.map(v=>{
       const old=previous.find(x=>x[0]===v.k)
       return [v.rank,v.z,v.requests,v.lead,v.base,v.months[elapsed],old?v.months[elapsed]-old[1]:'—',Math.round(v.score)]
     }))
     const prior=await get({focus:'review',returns14:1})
     const initial=elapsed?await get({territory14:1}):base
     const snapshot={initial,at}
     applyExits14(snapshot,prior?.withdrawals?.[ln]?.replacement,prior?.end)
     if(!snapshot.ok||!initial?.end)return
     const plans=five.map(v=>{
       const item=groups.get(v.k)
       const n=scenario14({...v,exits:item.exits},0,valid,elapsed).monthly[elapsed]
       return {v,n,net:v.months[elapsed]-v.base}
     })
     const total=plans.reduce((a,p)=>a+p.n,0)
     publish('16',note+' Escenario de liderazgo completo. '+total+' captaciones estimadas en las prioridades. Reposición según el mismo mes de '+(year-1)+'. Salidas sin barrio asignable en la base anual '+snapshot.unplaced+'.',['Barrio','Aumento neto','Reposición','Captaciones del mes'],plans.map(({v,n,net})=>[v.z,net,n-net,n]))
     const now=elapsed?await get({year,month:elapsed,focus:'review',returns14:1,history14:1}):prior
     const candidates=now?.withdrawals?.[ln]
     if(!candidates||now.end!==base.end)return
     const byZone=recoveryMatches14(candidates,demand.rows,key,norm)
     let covered=0
     const details=plans.flatMap(({v,n})=>{
       const list=byZone.get(v.k)||[]
       covered+=Math.min(n,list.filter(x=>x.match).length)
       return list.length?list.map(x=>[v.z,x.code,x.type,x.date,x.price?.toLocaleString('es-CO'),x.hits,x.reason]):[[v.z,'—','—','—','—',0,'Sin desistimientos para revisión']]
     })
     publish('07',note+' Hasta '+covered+' de '+total+' cupos con alternativas. Faltarían '+(total-covered)+' si se confirman. Verifique permisos, disponibilidad, área y estrato. Las mixtas requieren una sola gestión.',['Barrio','Código','Tipo','Retiro','COP','Búsquedas afines','Acción'],details)
     const rate=window.refRate35?.(ln)??50
     const quota=referralPlan14(groups,rates,0,()=>valid,elapsed,rate)
     publish('25',note+' Liderazgo completo · '+rate+' % para referidos según 1.4.3. Confirme los regresos y las autorizaciones antes de preparar la campaña.',['Barrio','Necesidad','Posibles regresos','Saldo provisional','Referidos','Preparación'],plans.map(({v,n})=>{
       const covered=Math.min(n,(byZone.get(v.k)||[]).filter(x=>x.match).length)
       const r=v.requests?Math.min(quota.get(v.k).ref[elapsed],n-covered):0
       return [v.z,n,covered,n-covered,r,r?{href:referralLink14(ln,year,elapsed,v,r,n)}:!v.requests?'Validar demanda':n===covered?'Sin faltante previsto':'Gestión directa']
     }))
   }catch(e){console.warn('Revisión incompleta de automatizaciones',e.name)}
   finally{
     await stage
     busy=false
     for(const id of ids)if(!out[id])out[id]={error:true,note:'Faltan datos compatibles al corte. Revise el informe de origen y vuelva a calcular la línea.'}
     paint()
   }
 }
 for(const b of root.querySelectorAll('button[data-line]'))b.onclick=()=>{line=b.dataset.line;runs[line]?paint():execute()}
 q('[data-refresh]').onclick=execute
 root.addEventListener('run35',()=>runs[line]?paint():execute())
}
