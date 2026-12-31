<div id="market-loading" role="status" aria-atomic="true">
 <span>Sin consultas en curso</span>
 <progress aria-label="Carga de Inteligencia de Mercados" value="1" max="1"></progress>
</div>
<style>
#market-loading{display:flex;align-items:center;gap:16px;margin:7px 0;padding:6px 12px;border-radius:7px;background:#edf7f6;color:#006961;font-size:14px;font-weight:600}
#market-loading.busy{background:#123955;color:white}
#market-loading progress{display:block;flex:1;min-width:20%;width:0;margin:0;accent-color:#00766d;height:12px;border:0;border-radius:8px;overflow:hidden;appearance:none}
#market-loading progress::-webkit-progress-bar{background:#d2e5e9}
#market-loading progress::-webkit-progress-value{background:#01877c}
#market-loading.busy progress::-webkit-progress-value{background:#41d7ba}
#market-loading progress:indeterminate{appearance:none;border:0;border-radius:8px;background:linear-gradient(90deg,#44657c 25%,#41d7ba 50%,#44657c 75%) 0 0/200% 100%;animation:market-load 1.6s linear infinite}
#market-loading progress:indeterminate::-webkit-progress-bar{background:transparent}
@keyframes market-load{to{background-position:-200% 0}}
@media(prefers-reduced-motion:reduce){#market-loading progress:indeterminate{animation:none}}
</style>
<script>
(()=>{
 const box=document.getElementById('market-loading'),bar=box.querySelector('progress'),label=box.querySelector('span')
 const pending=new Map()
 let nav=false,expiry
 function sync(){
  box.classList.toggle('busy',nav||pending.size>0)
  if(!nav&&!pending.size){
   label.textContent='Sin consultas en curso'
   bar.max=1;bar.value=1;return
  }
  const [text,done,total]=nav?['Abriendo el informe…']:[...pending.values()].at(-1)
  label.textContent=text
  if(total){bar.max=total;bar.value=done}else bar.removeAttribute('value')
 }
 // Los paneles secundarios también consultan datos sin recargar la página.
 // Dejar capacidad para la navegación del analista cuando varios paneles cargan a la vez.
 let reading=0
 const readQueue=[]
 window.marketFetch=async(input,options)=>{
  const id=Symbol()
  pending.set(id,['Consultando datos…']);sync()
  const read=(options?.method||input?.method||'GET').toUpperCase()==='GET'
  if(read){
    if(reading>=2)await new Promise(resolve=>readQueue.push(resolve))
    else reading++
  }
  try{return await fetch(input,options)}
  finally{
    if(read){
      if(readQueue.length)readQueue.shift()()
      else reading--
    }
    pending.delete(id);sync()
  }
 }
 document.addEventListener('market-loading',e=>{
  const {id,text,done,total}=e.detail
  if(text)pending.set(id,[text,done,total]);else pending.delete(id)
  sync()
 })
 function opening(){
  nav=true;sync();clearTimeout(expiry)
  expiry=setTimeout(()=>{nav=false;sync()},90000)
 }
 if(window.navigation)window.navigation.addEventListener('navigate',event=>{
  const dest=new URL(event.destination.url)
  if(event.hashChange||event.destination.sameDocument||event.downloadRequest!=null||dest.origin!==location.origin)return
  opening()
  event.signal.addEventListener('abort',()=>{nav=false;sync()},{once:true})
 })
 else window.addEventListener('beforeunload',opening)
 window.addEventListener('pageshow',()=>{nav=false;sync()})
})()
</script>
<div id="market-progress" role="status" hidden style="padding:6px 0;color:#105570"></div>
<style>
.market-wait{display:flex;align-items:center;gap:10px;flex-wrap:wrap;color:#164765;padding:9px 0}
.market-wait progress{width: min(230px,100%)!important;accent-color:#00766d;margin:0!important;height:12px}
[data-report-market] details{padding:10px 12px;background:#f1f7fa;margin:8px 0;border-radius:7px}
[data-report-market] summary{font-weight:600;cursor:pointer;color:#006961}
[data-report-market] .scroll{max-height:340px;overflow:auto}
[data-report-market] svg{background:#fff;display:block;width:100%;height:400px}
[data-report-market] path:hover{fill:#fcba47}
#geo222-map .area-layout{display:grid;grid-template-columns:minmax(260px,1fr) minmax(290px,1fr);gap:18px;align-items:start;margin:12px 0}
#geo222-map .area-layout svg{height:480px;border:1px solid #d1e2e9;border-radius:10px;background:#f4f9fc}
#geo222-map .area-layout button{cursor:pointer;background:white;border:1px solid #c2dce6;border-radius:6px;color:#13486a;padding:7px}
#geo222-map .area-layout button[aria-pressed=true]{background:#006961;color:white}
#geo222-map .district-card{background:#eaf6f4;border-left:4px solid #00766c;padding:12px;margin:8px 0}
@media(max-width:820px){#geo222-map .area-layout{grid-template-columns:1fr}#geo222-map .area-layout svg{height:330px}}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const form=document.getElementById('advisor-year'),btn=document.getElementById('market-update'),status=document.getElementById('market-progress')
 const initial=<?= json_encode([(int)$year,(int)$period,$line]) ?>;
 const names={red:'Red de relaciones',fachadas:'Avisos en fachada',objetivos:'Metas aprobadas',origenes:'Origen de oportunidades',fichas:'Ficha del cliente',seguimiento:'Oferta y atención',cierres:'Cierres y retomas',mapa:'Mapa oficial de barrios',negocios:'Valor contratado por m²',promocion:'Renovación y respuestas',portales:'Resultados de portales',anuncios:'Cupos y anuncios',cobertura:'Inventario de hoy'}
 const groups=<?= json_encode(\App\Services\MarketRefresh::GROUPS) ?>;
 const storage='skc.market.status.'+initial.slice(0,2).join('-')
 function notify(s){status.textContent=s;status.hidden=false}
 try{const last=sessionStorage.getItem(storage);if(last){notify(last);sessionStorage.removeItem(storage)}}catch{}
 const progress=(id,text,done,total)=>document.dispatchEvent(new CustomEvent('market-loading',{detail:{id,text,done,total}}))
 const requests=new Map()
 async function get(k,y,m,force=false,previous=false){
   const url=new URL(location.pathname,location.origin)
   url.search=new URLSearchParams({view:'markets',marketSync:k,year:y,month:m,force:force?1:0})
   if(previous)url.searchParams.set('previous','1')
   const loadingId=Symbol()
   if(!force)progress(loadingId,previous?'Comparando con '+(Number(y)-1)+'…':'Consultando '+names[k]+'…')
   const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),32000)
   try{
     const r=await fetch(url,{cache:'no-store',signal:controller.signal})
     if(!r.ok)throw Error()
     const v=await r.json()
     if(!v.items)throw Error()
     return v
   }catch{return {failed:[k],items:{}}}finally{clearTimeout(timer);progress(loadingId)}
 }
 function waiting(host,text){
   const box=add(host,'div');box.className='market-wait';box.setAttribute('role','status')
   const bar=add(box,'progress');bar.setAttribute('aria-label',text)
   add(box,'span',text)
   return box
 }
 let busy=false
 form.addEventListener('submit',async e=>{
   e.preventDefault()
   if(busy)return
   const opened=document.getElementById('owner-form')
   if(opened&&!opened.hidden&&!confirm('La actualización recargará el informe abierto sin guardar los cambios. ¿Continuar?'))return
   busy=true;btn.disabled=true
   const y=form.elements.year.value,m=form.elements.periodo.value
   if(document.getElementById('programas-metas')?.hidden===false){
     const flag=add(form,'input')
     flag.type='hidden';flag.name='panel16';flag.value='1'
     form.action=location.pathname+(document.querySelector('[data-sub16][aria-current]')?.hash||'#programas-metas')
     progress('update','Consultando programas…')
     HTMLFormElement.prototype.submit.call(form)
     return
   }
   if(document.getElementById('gestion-metas')?.hidden===false){
     const flag=add(form,'input')
     flag.type='hidden';flag.name='panel15';flag.value='1'
     form.action=location.pathname+(document.querySelector('[data-sub15][aria-current]')?.hash||'#gestion-metas')
     progress('update','Consultando valoración mensual…')
     HTMLFormElement.prototype.submit.call(form)
     return
   }
   const pending=[],future=[],partial=[]
   progress('update','Preparando la actualización…')
   notify('Preparando la actualización…')
   waiting(status,'Esperando informes en curso')
   await Promise.allSettled([...requests.values()])
   for(const [i,k] of groups.entries()){
     notify('Actualizando '+(i+1)+' de '+groups.length+' · '+names[k])
     const bar=add(status,'progress');bar.max=groups.length;bar.value=i;bar.setAttribute('aria-label','Bloques consultados')
     progress('update','Actualizando '+(i+1)+' de '+groups.length+' · '+names[k],i,groups.length)
     const v=await get(k,y,m,true)
     bar.value=i+1
     if(v.future)future.push(k)
     if(v.failed.length)pending.push(names[k]+' ('+v.failed.join(', ')+')')
     if(v.pending?.length)partial.push(names[k])
   }
   const msg='Consulta '+y+' · '+(m==='0'?'año':form.elements.periodo.selectedOptions[0].text)+' · '+(groups.length-pending.length-future.length)+' de '+groups.length+' bloques consultados.'+
       (pending.length?' Pendientes · '+pending.join(' / ')+'.':'')+(partial.length?' Con datos incompletos · '+partial.join(', ')+'.':'')+(future.length?' Sin período transcurrido · '+future.length+'.':'')
   progress('update')
   notify(msg)
   try{sessionStorage.setItem('skc.market.status.'+[y,m].join('-'),msg)}catch{}
   HTMLFormElement.prototype.submit.call(form)
 })
 const txt=v=>v==null?'Pendiente':typeof v==='number'?v.toLocaleString('es-CO',{maximumFractionDigits:2}):String(v).replaceAll('_',' ')
 function add(root,tag,value){const a=document.createElement(tag);root.append(a);if(arguments.length>2)a.textContent=txt(value);return a}
 function table(root,cols,rows){
   if(!rows?.length)return
   const div=add(root,'div');div.className='scroll'
   const t=add(div,'table'),head=t.createTHead().insertRow(),body=t.createTBody()
   for(const col of cols)add(head,'th',col)
   for(const row of rows){const tr=body.insertRow();for(const value of row)add(tr,'td',value)}
 }
 function map(root,item,counts=null){
   const key=name=>String(name).trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/\s+/g,' ').replace(/^castillo grande$/,'castillogrande')
   const facade=root.hasAttribute('data-facade-map'),unit=facade?'avisos':'búsquedas'
   const scale=['#e1e8ed','#95d9d1','#289997','#075576']
   const total=Object.values(counts||{}).reduce((a,b)=>a+b,0)
   const mapped=new Map(),resolved=new Set(),controls=[],features=[]
   const interactive=!!root.closest('#geo222-map')&&counts
   const sources=new Map()
   let result,options,showList
   if(counts){
     const official=new Map(),aliases=new Map(),matched=[]
     for(const [name,,names=[]] of item.rows){
       const target=key(name)
       official.set(target,name)
       for(const alias of names){
         const source=key(alias)
         if(!aliases.has(source))aliases.set(source,new Set())
         aliases.get(source).add(target)
       }
     }
     for(const [original,n] of Object.entries(counts)){
       const source=key(original),candidates=aliases.get(source)
       const target=official.has(source)?source:candidates?.size===1?[...candidates][0]:null
       if(!target)continue
       resolved.add(original)
       if(interactive){if(!sources.has(target))sources.set(target,[]);sources.get(target).push(source)}
       mapped.set(target,(mapped.get(target)||0)+n)
       if(target!==source)matched.push(original+' → '+official.get(target)+' ('+txt(n)+')')
     }
     const located=[...mapped.values()].reduce((a,b)=>a+b,0)
     add(root,'strong',txt(located)+' de '+txt(total)+(facade?' avisos ubicados · ':' búsquedas de zona única ubicadas · ')+txt(total-located)+' sin coincidencia cartográfica')
     if(matched.length){
       const details=add(root,'details')
       add(details,'summary','Equivalencias aplicadas de Reportes ('+matched.length+')')
       add(details,'p',matched.join(' · '))
     }
     const legend=add(root,'p')
     ;['Sin coincidencia','Menos del 1 %','Del 1 % a menos del 3 %','3 % o más','Todos'].forEach((s,i)=>{
       const tag=add(legend,'button',s)
       tag.type='button'
       tag.style.cssText='padding:7px 10px;border-radius:5px;margin:4px;cursor:pointer;border:1px solid #b0cad6;background:'+(scale[i]||'#fff')+';color:'+(i===3?'white':'#123450')
       tag.onclick=()=>filter(i,true)
       controls.push(tag)
     })
     result=add(root,'p');result.setAttribute('role','status')
     options=add(root,'div');options.style.cssText='max-height:145px;overflow:auto'
     add(root,'small',facade?'Participación sobre los códigos de la línea. Selecciona un rango y toca un barrio.':'Participación sobre todas las búsquedas con una sola zona. Pasa el cursor o toca el mapa para ver la cantidad.')
   }
   const ns='http://www.w3.org/2000/svg',svg=document.createElementNS(ns,'svg')
   const points=item.rows.flatMap(r=>r[1])
   const min=a=>a.reduce((x,y)=>Math.min(x,y),Infinity),max=a=>a.reduce((x,y)=>Math.max(x,y),-Infinity)
   function fit(data){
     const x=data.map(p=>p[0]),y=data.map(p=>p[1]),w=max(x)-min(x),h=max(y)-min(y)
     if(w&&h)svg.setAttribute('viewBox',[min(x)-w*.03,-max(y)-h*.03,w*1.06,h*1.06].join(' '))
   }
   fit(points)
   const label=add(root,'p','Pasa el cursor o toca un barrio para identificarlo.')
   for(const [name,pts] of item.rows){
     const path=document.createElementNS(ns,'path')
     path.setAttribute('d','M'+pts.map(([x,y])=>x+','+(-y)).join('L')+'Z')
     path.setAttribute('stroke','#fff');path.setAttribute('stroke-width','0.7');path.setAttribute('vector-effect','non-scaling-stroke')
     const count=mapped.get(key(name)),pct=count*100/total
     const text=counts?name+' · '+(count?txt(count)+(count===1?(facade?' aviso · ':' búsqueda · '):' '+unit+' · ')+pct.toLocaleString('es-CO',{maximumFractionDigits:1})+' %':'Sin coincidencia'):name
     const band=!count?0:pct<1?1:pct<3?2:3
     path.setAttribute('fill',counts?scale[band]:'#19887c')
     if(counts)features.push({path,band,name,pts,count})
     path.onclick=path.onmouseenter=()=>label.textContent=text
     if(count){path.setAttribute('tabindex','0');path.setAttribute('aria-label',text);path.onfocus=path.onclick}
     svg.append(path)
   }
   root.append(svg);add(root,'small',item.source)
   if(interactive){
     const layout=add(root,'div');layout.className='area-layout'
     const side=add(layout,'div'),canvas=add(layout,'div')
     const input=add(side,'input');input.type='search';input.placeholder='Buscar barrio o zona';input.setAttribute('aria-label',input.placeholder);input.style.width='100%'
     const card=add(side,'div');card.className='district-card';card.setAttribute('aria-live','polite')
     const countLine=add(side,'small')
     side.append(options);options.style.maxHeight='320px'
     const reset=add(canvas,'button','Ver todas las zonas del rango');reset.type='button'
     canvas.append(label,svg)
     root.insertBefore(layout,layout.previousElementSibling)
     const ahead=document.getElementById('ahead221')
     let stock,chosen='',list=[],band=4
     function detail(){
       card.replaceChildren()
       if(!chosen){card.textContent='Selecciona un barrio para ver su participación y consultar la oferta de SuCasa.';return}
       const [name,n]=chosen
       add(card,'strong',name+' · '+txt(n)+(n===1?' búsqueda':' búsquedas')+' · '+(100*n/total).toLocaleString('es-CO',{maximumFractionDigits:1})+' %')
       if(!ahead)return
       const zones=band===0?[key(name)]:sources.get(key(name))||[]
       if(!stock?.inventory||!stock.zones){
         const ask=add(card,'button','Consultar unidades de SuCasa');ask.type='button';ask.style.display='block'
         ask.onclick=()=>{ask.textContent='Consultando oferta…';ask.disabled=true;ahead.dispatchEvent(new Event('requestForecast'))}
         return
       }
       let available=0,renew=0
       const types=[]
       for(const [profile,values] of Object.entries(stock.zones)){
         const [zone,kind]=profile.split('|')
         if(!zones.includes(zone)&&zone!==key(name))continue
         available+=values.ready||0;renew+=values.renew||0
         if(values.ready)types.push(kind+' '+values.ready)
       }
       add(card,'p','SuCasa al '+stock.inventory.date+' · '+available+' cotizables · '+renew+' por renovar')
       add(card,'small',types.join(' · ')||'Sin unidades cotizables bajo estos nombres. Verifica equivalencias.')
     }
     function receive(e){if(!root.isConnected)return;stock=e.detail.data;detail()}
     ahead?.addEventListener('stockReady',receive)
     ahead?.addEventListener('forecast',receive)
     ahead?.addEventListener('forecastFailed',()=>{if(root.isConnected){detail();add(card,'small','Oferta pendiente. Intenta de nuevo.')}})
     function select(name,zoom){
       chosen=list.find(r=>key(r[0])===key(name))||''
       const pts=[]
       for(const f of features){
         const on=chosen&&key(f.name)===key(name)
         f.path.setAttribute('fill',on?'#f6ad40':scale[f.band])
         if(on)pts.push(...f.pts)
       }
       if(zoom&&pts.length)fit(pts)
       for(const b of options.querySelectorAll('button'))b.setAttribute('aria-pressed',String(b.dataset.zone===name))
       detail()
     }
     function draw(){
       options.replaceChildren()
       const filtered=list.filter(([name])=>key(name).includes(key(input.value)))
       countLine.textContent=filtered.length+' zonas · Búsquedas en orden descendente'
       for(const [name,n] of filtered){
         const b=add(options,'button',name);b.type='button';b.dataset.zone=name
         b.style.cssText='display:flex;justify-content:space-between;width:100%;margin:3px 0;align-items:center'
         b.setAttribute('aria-pressed',String(chosen?.[0]===name))
         add(b,'strong',n)
         b.onclick=()=>select(name,true)
       }
     }
     for(const f of features)if(f.count){
       f.path.onclick=()=>{select(f.name,false);label.textContent=f.path.getAttribute('aria-label')}
       f.path.onkeydown=e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();f.path.onclick()}}
     }
     input.oninput=draw
     reset.onclick=()=>filter(band)
     showList=(rows,i)=>{list=rows;band=i;input.value='';draw();select('',false);reset.hidden=i===0}
   }
   const ranges=['unmatched','lt1','1to3','gte3','all']
   function filter(i,save=false){
     const links=document.querySelectorAll('#coverage222,#comportamiento nav a[href*="trend=1"]')
     for(const a of links){
       const url=new URL(a.href)
       url.searchParams.set('geoRange',ranges[i])
       a.href=url.href
     }
     if(save){
       const url=new URL(location.href)
       url.searchParams.set('geoRange',ranges[i])
       history.replaceState(history.state,'',url)
     }
     controls.forEach((btn,j)=>{
       btn.setAttribute('aria-pressed',String(i===j))
       btn.style.outline=i===j?'2px solid #173954':'none'
     })
     options.replaceChildren()
     const matches=new Map(),focus=[]
     for(const f of features){
       const visible=i===4||i===f.band
       f.path.style.opacity=visible?'1':'0.09'
       f.path.style.pointerEvents=visible?'auto':'none'
       f.path.setAttribute('tabindex',visible&&f.count?'0':'-1')
       if(f.count&&visible){matches.set(key(f.name),[f.name,f.count]);focus.push(f.pts)}
     }
     const list=i===0?Object.entries(counts).filter(([k])=>!resolved.has(k)):[...matches.values()]
     list.sort((a,b)=>b[1]-a[1])
     const n=list.reduce((sum,r)=>sum+r[1],0)
     result.textContent=(i===0?'Pendientes de ubicación':i===4?'Todas las zonas ubicadas':controls[i].textContent)+' · '+list.length+(list.length===1?' zona · ':' zonas · ')+txt(n)+(n===1?(facade?' aviso':' búsqueda'):' '+unit)
     if(showList)showList(list,i)
     else if(i!==4)for(const [name,value] of list){
       const entry=add(options,'span',name+' ('+txt(value)+')')
       entry.style.cssText='display:inline-block;background:#eff5fa;padding:4px 8px;margin:2px;border-radius:4px'
     }
     label.textContent=i===0&&facade?'Los avisos sin polígono permanecen en el listado.':i===0?'Estas búsquedas se conservan en la tabla. Falta un polígono compatible para dibujarlas.':!n?'Sin registros ubicados en este rango.':'Pasa el cursor o toca un barrio para identificarlo.'
     svg.style.display=i===0||!n?'none':'block'
     if(n&&i!==0)fit(focus.flat())
   }
   if(counts){
     const selected=ranges.indexOf(new URL(location.href).searchParams.get('geoRange'))
     filter(selected<0?4:selected)
   }
 }
 function readControl16(result,op,index){
   if(result.future)return 'Período futuro'
   const line=result.items?.cierres?.[op],loss=index===2
   const row=line?.[['cierres','postergaciones','perdidas'][index]]
   if(!row||result.failed?.length)return 'Lectura pendiente'
   const n=loss?row.sin_causa_sustentada:row.cumplen
   const base=loss?row.perdidas:row.total
   const count=v=>Number.isSafeInteger(v)&&v>=0
   if(!count(n)||!count(base)||n>base)return 'Por conciliar'
   if(!base)return 'Sin casos'
   if(!loss&&(!count(row.no_cumplen)||!count(row.por_comprobar)||n+row.no_cumplen+row.por_comprobar!==base))return 'Por conciliar'
   const detail=n+' de '+base+' · '+(100*n/base).toLocaleString('es-CO',{maximumFractionDigits:2})+' %'
   if(row.por_comprobar||row.estado!=='conciliado')return detail+' · Provisional'
   const limit=loss?5:100,remaining=loss?limit-100*n/base:100*n/base-limit
   return detail+' · '+(remaining===0?'En meta':(remaining>0?'Margen ':loss?'Exceso ':'Faltan ')+Math.abs(remaining).toLocaleString('es-CO',{maximumFractionDigits:2})+' pp')+(remaining>=0?' · Cumple':' · Revisar')
 }
 function show(root,k,result){
   const [y,m,op]=initial,topic=op==='venta'?'Venta':'Arriendo'
   const all=result.items
   if(root.dataset.networkSource){
     root.dispatchEvent(new CustomEvent('networkReport',{detail:result}))
     return
   }
   if(k==='negocios'&&['closed242','proof243'].includes(root.id)){
     root.dispatchEvent(new CustomEvent('deals242',{detail:{item:all.negocios?.[op],future:result.future,time:result.time}}))
     return
   }
   if(k==='fachadas'){
     root.replaceChildren()
     const f=all?.fachadas
     add(root,'strong','Promoción · Avisos en fachada · Empresa · Corte operativo actual · '+result.time+' Bogotá')
     if(!f){add(root,'p','Lectura pendiente. No se puede confirmar la asignación de los avisos.');return}
     const missing=f.total-f.assigned
     const gap=add(root,'p','Catálogo del '+f.date+' · '+f.unmapped+' registros sin ruta en ese corte · Avisos actuales en barrios sin ruta '+(f['Barrio sin ruta en catálogo']||0)+' · Ruta distinta '+f.conflicts+' · Por verificar '+((f['Barrio por verificar']||0)+(f['Formato de ruta por verificar']||0)))
     gap.style.color='#ab1826'
     const alert=add(root,'p',missing+' códigos con asignación incompleta · Sin ruta del aviso '+(f['Sin ruta del aviso']||0)+' · Sin funcionario '+(f['Sin funcionario']||0))
     if(missing)alert.style.color='#ab1826'
     add(root,'p','Con ruta y funcionario registrados '+f.assigned+' de '+f.total+' ('+txt(100*f.assigned/f.total)+' %) · Meta de control 100 % · Retoques vencidos '+(f.Vencido||0)+' de '+(f.Retoque||0)+' · Nuevos '+(f.Nuevo||0))
     const box=add(root,'details')
     add(box,'summary','Revisar códigos y cálculo · '+f.issues.length+' casos')
     add(box,'p','Se cuenta cada código una vez. Puede tener varias alertas. Revisar primero los casos de asignación y catálogo y después los vencidos y nuevos. El funcionario registrado requiere confirmación como responsable. Control diario sin puntaje ni filtro mensual.')
     const priority=row=>/sin |catálogo|verificar/i.test(row[2])?0:row[2].includes('Vencido')?1:2
     table(box,['Código','Barrio','Revisar'],f.issues.sort((a,b)=>priority(a)-priority(b)))
     add(root,'small','El catálogo de referencia es manual. Pendientes en la API la ruta maestra vigente, inmuebles que requieren aviso sin registro y contactos únicos por fachada. Una ruta en el aviso no garantiza que el barrio esté asignado.')
     return
   }
   if(k==='cierres'&&root.hasAttribute('data-control16')){
     for(const cell of root.querySelectorAll('[data-metric16]')){
       const value=readControl16(result,cell.dataset.op16,Number(cell.dataset.metric16))
       cell.textContent=value
       const badge=document.createElement('span');badge.className='gr-pill '+(value.endsWith('Cumple')?'ok16':value.endsWith('Revisar')?'bad16':'');badge.textContent=value;cell.replaceChildren(badge)
     }
     return
   }
   if(k==='cierres'&&root.hasAttribute('data-recovery23')){
     for(const row of root.querySelectorAll('[data-op23]')){
       const rec=all.cierres?.[row.dataset.op23]?.recuperacion_mercadeo
       if(result.future||result.failed?.length||!rec)continue
       row.cells[2].textContent=txt(rec.negocios)
       row.cells[3].textContent='$ '+Number(rec.ingreso_cop).toLocaleString('es-CO',{maximumFractionDigits:2})
     }
     return
   }
   if(k==='mapa'&&root.dataset.zones222){
     root.replaceChildren()
     if(!all.mapa?.rows?.length){add(root,'p','Cartografía pendiente. Consulta los barrios en Concentración geográfica.');return}
     map(root,all.mapa,JSON.parse(root.dataset.zones222))
     return
   }
   const box=add(root,'details'),summary=add(box,'summary',names[k])
   if(result.future){summary.append(' · Período futuro');return}
   const item=all[topic]??all[k]?.[op]??all[k]??all.metas
   if((!item&&k!=='origenes')||!Object.keys(all).length){summary.append(' · Pendiente de verificación');return}
   const n=txt
   if(result.failed?.length)add(box,'p','Lectura parcial · '+result.failed.join(', '))
   if(k==='objetivos'){
     summary.append(' · '+item.filter(a=>a[2]!=null).length+' con valor aprobado')
     table(box,['Meta de empresa','Unidad','Aprobado','Estado','Versión'],item)
     add(box,'p','Un cambio pendiente mantiene la última cifra aprobada. El presupuesto cargado se consulta por separado.')
   }
   if(k==='origenes'){
     box.open=true
     const menu=add(box,'div');menu.className='goal-nav'
     const groups=[]
     const y=Number(initial[0])
     const previous=get(k,y,initial[1],false,true)
     for(const [key,v] of Object.entries(all)){
       const audience={Captacion:'Propietarios',Arriendo:'Futuros arrendatarios',Venta:'Clientes compradores'}[key]||key
       const button=add(menu,'button',audience)
       button.type='button'
       const panel=add(box,'div');panel.dataset.originGroup=key
       groups.push({button,panel})
       button.onclick=()=>groups.forEach(g=>{
         g.panel.hidden=g.panel!==panel
         g.button.setAttribute('aria-pressed',String(g.panel===panel))
       })
       add(panel,'h4',key==='Captacion'?'Propietarios que ofrecen un inmueble':audience)
       add(panel,'p',key==='Captacion'?'Cada caso es una oferta de inmueble para captación o recaptación en arriendo o venta. Una persona puede aportar varios casos. En el 5.1.2 la clasificamos como futuro propietario de la cartera cuando se confirma que ofrece un inmueble y no tiene contrato vigente con SuCasa. Este resumen no distingue la vigencia contractual. Si un vecino le recomendó SuCasa, el propietario aporta la oferta y el vecino es quien recomienda. «Referido» identifica el origen, sin acreditar quién recomendó.':key==='Venta'?'Personas interesadas en comprar. Compare los casos por medio de origen y las ventas vinculadas a esos casos.':'Personas interesadas en arrendar. Compare las búsquedas por medio de origen y las entregas vinculadas a esas búsquedas.')
       if(Number.isFinite(v.total.casos)&&Number.isFinite(v.total.con_origen)&&v.total.casos>v.total.con_origen)
         add(panel,'p',n(v.total.casos-v.total.con_origen)+' casos sin origen. Verificar el primer contacto con Comercial antes de reasignar inversión.','growth-alerts')
       add(panel,'p',n(v.total.casos)+' casos · '+n(v.total.con_origen)+' con origen · '+n(v.total.por_primer_contacto)+' por primer contacto')
       const unit=key==='Captacion'?'Captaciones':key==='Venta'?'Ventas':'Entregas'
       const report=add(panel,'div')
       table(report,['Origen','Casos '+y,unit+' '+y],v.rows)
       const note=add(panel,'small','Consultando el mismo período de '+(y-1)+'…')
       const wait=waiting(panel,'Comparando resultados con '+(y-1)+'…')
       note.hidden=true
       previous.then(data=>{
         wait.remove();note.hidden=false
         const before=data.items?.[key]
         if(!before?.rows?.length||data.failed?.includes(key)){
           note.textContent='Sin base comparable para '+(y-1)
           return
         }
         const old=new Map(before.rows.map(r=>[r[0],r]))
         const now=new Map(v.rows.map(r=>[r[0],r]))
         const rate=r=>r?.[1]&&r[2]!=null?(100*r[2]/r[1]).toLocaleString('es-CO',{maximumFractionDigits:1})+' %':'—'
         const build=(name,a,b)=>[name,a?.[1]??'—',a?.[2]??'—',rate(a),b?.[1]??'—',b?.[2]??'—',rate(b),a?.[2]!=null&&b?.[2]!=null?b[2]-a[2]:'—']
         const rows=[...new Set([...now.keys(),...old.keys()])].map(name=>build(name,old.get(name),now.get(name)))
         const total=d=>[null,d.total.casos,d.rows.every(r=>r[2]!=null)?d.rows.reduce((sum,r)=>sum+Number(r[2]),0):null]
         rows.push(build('Total',total(before),total(v)))
         report.replaceChildren()
         table(report,['Origen',... [y-1,y].flatMap(year=>['Casos '+year,unit+' '+year,'Conversión '+year]),'Cambio en '+unit.toLowerCase()],rows)
         if(root.closest('[data-goal-panel="origen-metas"]')&&key==='Captacion'){
           const ranked=rows.slice(0,-1).filter(r=>Number.isFinite(r[5])&&r[5]>0&&!/por confirmar|sin (dato|origen|identificar)/i.test(r[0]))
           const lead=ranked.slice().sort((a,b)=>b[5]-a[5])[0]
           const loss=rows.slice(0,-1).filter(r=>r[0]!==lead?.[0]&&!/por confirmar|sin (dato|origen|identificar)/i.test(r[0])&&Number.isFinite(r[7])&&r[7]<0).sort((a,b)=>a[7]-b[7])[0]
           const plan=add(report,'details');plan.open=true
           add(plan,'summary','Cómo aumentar la oferta · Prioridades por origen')
           add(plan,'p','Mercadeo revisa el principal aporte y la mayor caída entre los demás medios identificados. Antes de asignar una tarea, confirme el origen con Comercial y seleccione el perfil faltante en 3.2. Los casos de propietarios incluyen recaptaciones y ambas operaciones.')
           for(const [row,goal] of [[lead,'Fortalecer'],[loss,'Recuperar']]){
             if(!row)continue
             const source=String(row[0])
             const how=/ruta/i.test(source)?'Comprobar el registro de rutas con Comercial. Priorizar recorridos donde cae el inventario en 1.4 y hay demanda sin cubrir en 3.2.':goal==='Recuperar'?'Comparar el registro de origen y los casos sin publicación. Revisar con Comercial los motivos y reactivar solo con permiso.':
               /referid|club/i.test(source)?'Identificar quién recomendó en 5.3.1. Pedir a los aliados autorizados presentaciones de propietarios en barrios con faltantes.':
               /ruta|aviso/i.test(source)?'Dirigir las rutas a barrios con faltantes. Instalar avisos solo si el propietario los solicita.':
               'Preparar una campaña para propietarios del perfil faltante. Usar un enlace por canal y verificar las captaciones en Comercial.'
             const evidence=goal==='Recuperar'?(-row[7])+' captaciones menos que en '+(y-1):row[5]+' captaciones en '+y+(row[7]<0?' · '+(-row[7])+' menos que en '+(y-1):'')
             add(plan,'h4',goal+' · '+source+' · '+evidence)
             add(plan,'p',how+' Medir inmuebles nuevos cotizables del perfil y sus colocaciones.')
             <?php if(!empty($manager)&&!empty($mayUpdate)): ?>
             for(const op of ['arriendo','venta']){
               const url=new URL(location.href)
               const template=document.getElementById('origen12-form')
               if(!template)continue
               url.search=new URLSearchParams({view:'markets',focus:'growth',year:y,month:initial[1],line:op})
               url.hash='origen-metas'
               const panel=add(plan,'details')
               add(panel,'summary','Preparar tarea de '+op)
               const form=template.content.firstElementChild.cloneNode(true)
               form.action=url.href
               form.querySelector('textarea').value=goal+' '+source+'. '+how+' Indicador · nuevas fichas cotizables del perfil. Barrio y meta por definir.'
               panel.append(form)
             }
             <?php endif ?>
           }
           if(!lead&&!loss)add(plan,'p','Faltan resultados comparables para priorizar un origen.')
         }
         note.textContent='Mismo período de ambos años. Conversión = '+unit.toLowerCase()+' ÷ casos del medio. La raya indica falta de registro o de base. El cambio se expresa en unidades. Solo se muestran los resultados vinculados a estos casos.'
       })
     }
     groups[0]?.button.click()
     add(box,'small','Son casos por origen. Para adjudicar un negocio a una campaña hace falta el vínculo comprobado.')
   }
   if(k==='fichas'){
     summary.append(' · '+n(item.fichas)+' con ficha de '+n(item.n)+' búsquedas')
     table(box,['Campo','Declarado','Indicio','Anuncio','Sin dato'],item.rows)
   }
   if(k==='seguimiento'){
     summary.append(' · '+n(item.con_oferta)+' con oferta de '+n(item.busquedas)+' búsquedas')
     table(box,['Sin oferta','Por verificar','Cotizadas','A tiempo','Por seguir','Con seguimiento','En plazo'],[[item.sin_oferta,item.por_verificar,item.cotizadas,item.cotizadas_a_tiempo,item.por_seguir,item.con_seguimiento,item.seguidas_a_tiempo]])
   }
   if(k==='cierres'){
     const a=item.cierres,b=item.postergaciones,c=item.perdidas
     summary.append(' · Control operativo de Reportes')
     add(box,'p','Este control de cierres usa una consulta distinta del resumen de búsquedas únicas. Los resultados aún están por conciliar. Para contar oportunidades perdidas use 2.3.1.2 y para evaluar sus motivos use 2.3.1.3.')
     if(c.sin_causa_sustentada!=null)add(box,'p','Pérdidas sin causa sustentada según el control operativo · '+n(c.sin_causa_sustentada))
     table(box,['Control','Total','Cumplen','Por comprobar','Estado','Brecha frente al control'],[['Cierres con motivo',a.total,a.cumplen,a.por_comprobar,a.estado,readControl16(result,op,0)],['Postergaciones con fecha',b.total,b.cumplen,b.por_comprobar,b.estado,readControl16(result,op,1)]])
     add(box,'p','Separa la fecha acordada de la pausa interna justificada. Un intento sin respuesta no acredita acuerdo. La causa se confirma con el cliente o, para el aseguramiento, con la aseguradora. Las hipótesis quedan por verificar.')
   }
   if(k==='negocios'){
     const t=item.total
     summary.append(' · '+n(t.negocios)+' negocios · '+(t.mediana_m2==null?'Mediana pendiente':'Mediana $'+n(t.mediana_m2)+'/m²'))
     add(box,'p','Observaciones para el cálculo · '+n(t.observaciones)+'. Los segmentos sin muestra suficiente quedan pendientes.')
     for(const [field,label] of [['por_tipo','Tipo'],['por_barrio','Barrio']])table(box,[label,'Negocios','Observaciones','Mediana COP/m²'],item[field])
   }
   if(k==='mapa'){summary.append(' · '+n(item.n)+' polígonos');box.addEventListener('toggle',()=>{if(box.open&&!box.querySelector('svg'))map(box,item)})}
   if(k==='promocion'){
     summary.append(' · '+n(item.a_tiempo)+' a tiempo de '+n(item.vencimientos)+' vencimientos')
     table(box,['Tarde','Sin renovar','Retirados','Avisos','Respondieron','Renovados'],[[item.tarde,item.sin_renovar,item.retirado,item.mensajes,item.respondieron,item.renovados]])
   }
   add(box,'small','Reportes · '+(k==='mapa'?'Cartografía de referencia':y+' · '+(m?'mes '+m:'año al corte'))+' · Consulta '+result.time+' Bogotá. Los datos del mes abierto son provisionales.')
 }
 const observer=new ResizeObserver(entries=>{
   for(const {target} of entries)if(!busy&&target.getClientRects().length&&!target.dataset.loaded){
     target.dataset.loaded='1'
     const k=target.dataset.reportMarket
     if(!requests.has(k))requests.set(k,get(k,initial[0],initial[1]))
     const wait=waiting(target,'Consultando '+names[k]+'…')
     target.setAttribute('aria-busy','true')
     requests.get(k).then(result=>{wait.remove();show(target,k,result)}).catch(()=>{wait.remove();add(target,'p','Fuente pendiente de validación')}).finally(()=>target.removeAttribute('aria-busy'))
   }
 })
 document.querySelectorAll('[data-report-market]').forEach(el=>observer.observe(el))
})
</script>
