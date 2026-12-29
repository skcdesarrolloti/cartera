// 3.4 usa el corte operativo y las reglas comunes de 3.1. No modifica el panel comercial.
function pricing34(items,line,strategy){
 const rent=line==='arriendo',groups=new Map(),unique=new Map()
 for(const r of inventoryLine(items,line)){
   if(!r.ref||unique.has(r.ref))continue
   const code=String(strategy.codesByRef?.[r.ref]??'')
   const pub=strategy.publicNow?.[r.ref]
   const [status,reason]=pub?quote31(pub,line):['check','Falta conciliación con la ficha pública']
   const amount=Number(rent?r.canon:r.price)
   const area=surface31(r).area,rate=rate31(r,amount)
   const level=String(r.stratum||'Sin dato'),lot=r.type?.toLowerCase()==='lote'
   const inclusion=r.features?.administracion_incluida
   const adminClass=!rent?'':inclusion===true?'Incluida':inclusion===false?'Separada':'Por confirmar'
   const group=JSON.stringify([r.zoneKey||r.zone,r.type,level,r.use,lot?'':r.furnished,adminClass])
   const valid=rate&&r.zone&&r.zone!=='Sin barrio'&&r.type&&r.type!=='Sin tipo'&&level!=='Sin dato'
   const row={...r,code:/^\d+$/.test(code)?code:'',amount:amount>0?amount:null,area,rate,status,reason,level,adminClass,
     range:bin314(area),group,valid,due:pub?.due,peers:[]}
   unique.set(r.ref,row)
   if(valid&&status==='on'){
     if(!groups.has(group))groups.set(group,[])
     groups.get(group).push(row)
   }
 }
 const rows=[...unique.values()]
 for(const r of rows){
   if(r.valid)r.peers=(groups.get(r.group)||[]).filter(x=>x!==r&&(!r.code||r.code!==x.code)&&x.area*10>=8*r.area&&x.area*10<=12*r.area)
   const stats=sampleStats31(r.peers)
   r.median=stats.median;r.cv=stats.cv
   r.delta=stats.n>=3?100*(r.rate/r.median-1):null
   r.band=!r.valid?'Perfil incompleto':stats.n<3?'Muestra insuficiente':
     r.delta>15.000001?'Sobre el rango':r.delta< -15.000001?'Bajo el rango':'En rango'
 }
 return rows
}
function pivot34(rows,x,y,metric){
 const grid=new Map(),cols=new Set()
 for(const r of rows){
   const a=r[x],b=y?r[y]:'Total'
   if(!grid.has(a))grid.set(a,new Map())
   const g=grid.get(a)
   if(!g.has(b))g.set(b,[])
   g.get(b).push(r);cols.add(b)
 }
 const value=l=>metric==='price'?sampleStats31(l).median:metric==='ready'?l.filter(r=>r.status==='on').length:
   metric==='check'?l.filter(r=>r.delta!==null&&Math.abs(r.delta)>15.000001).length:l.length
 const columns=[...cols].sort()
 return {columns,rows:[...grid].map(([k,g])=>[k,...columns.map(c=>value(g.get(c)||[]))])}
}
function setup34(){
 const root=document.getElementById('panel34'),q=s=>root.querySelector(s),all=s=>[...root.querySelectorAll(s)]
 const result=q('[data-results34]'),search=q('[data-code34]'),filters=all('[data-filter34]')
 const initial=new URL(location.href).searchParams
 let line=defaultLine31,tab=Number(initial.get('tab34'))||1,selected=null,rows=[],page=0
 if(!Number.isInteger(tab)||tab<1||tab>8)tab=1
 const labels={zone:'Barrio',type:'Tipo',level:'Estrato',use:'Destinación',furnished:'Amoblamiento',range:'Área',status:'Cotización',band:'Competitividad'}
 const x=q('[data-x34]'),y=q('[data-y34]'),metric=q('[data-metric34]')
 const format=n=>n==null?'—':n.toLocaleString('es-CO',{maximumFractionDigits:2})
 const cop=n=>n==null?'—':money(Math.round(n))
 const pct=n=>n==null?'—':format(n)+' %'
 const status={on:'Cotizable',off:'Bloqueado',check:'Por confirmar'}
 const add=(el,tag,text)=>{const child=document.createElement(tag);if(text!=null)child.textContent=text;el.append(child);return child}
 const button=(el,t,fn)=>{const b=add(el,'button',t);b.type='button';b.onclick=fn;return b}
 const badge=(text,kind='check')=>{const el=document.createElement('span');el.className='badge34 '+(kind==='on'?'ok34':kind==='off'?'off34':'');el.textContent=text;return el}
 const hints={
 'Código':'Código comercial conciliado. Si falta, revise el vínculo en Comercial. No se muestra la referencia interna.',
 'COP/m²':'Precio publicado dividido entre área válida. Para lotes se exige terreno ofrecido validado. Se omiten perfiles sin uso o amoblamiento requerido.',
 'Área m²':'Área de la ficha o terreno ofrecido validado para lotes. Un área en revisión se excluye del cálculo.',
 'Muestra':'Otros inmuebles cotizables del mismo perfil, entre el 80 % y el 120 % del área evaluada. Se excluye la propia referencia.',
 'Mediana/m²':'Valor central de los precios anunciados de la muestra, en pesos por m². No equivale a un precio de cierre.',
 'CV':'Desviación estándar poblacional dividida por la media. Un CV mayor indica más dispersión. No es una probabilidad.',
 'Diferencia':'Precio por m² dividido entre la mediana de la muestra, menos uno. Desde tres referencias. En arriendo confirme si la administración está incluida.',
 'Señal':'Referencia orientativa de ±15 % sobre la mediana. No cambia el precio ni bloquea la ficha.',
 'Cotización':'Habilitación en Comercial y disponibilidad al corte. Estar publicado no garantiza que se pueda cotizar.',
 'Fotos':'Vigencia informada por Comercial. Un valor pendiente no demuestra que falten fotografías.',
 'Vitrina':'Días de exposición reportados para el inmueble. Sin dato cuando el período es incierto.',
 'Administración':'Importe informado aparte. No se suma ni resta del canon sin confirmar las condiciones.'
 }
 function table(headers,data){
   const wrap=add(result,'div');wrap.className='scroll'
   const t=add(wrap,'table'),head=t.createTHead().insertRow(),body=t.createTBody()
   for(const text of headers){
     const th=add(head,'th',text)
     if(hints[text]){
       const b=button(th,'?',()=>{const box=q('[data-help34]');box.hidden=!box.hidden&&box.textContent===hints[text];box.textContent=hints[text]})
       b.className='help34';b.setAttribute('aria-label','Ayuda · '+text)
     }
   }
   for(const cells of data){
     const tr=body.insertRow()
     for(const v of cells){const td=tr.insertCell();if(v instanceof Node)td.append(v);else td.textContent=v??'—'}
   }
 }
 const modeName=l=>l==='arriendo'?'Arriendos':'Ventas'
 const titles=[
 ['¿Está listo el inmueble para salir al mercado?','Valoramos la oferta publicada y revisamos si la ficha permite promocionarla con información verificable. Mercadeo identifica riesgos y Comercial confirma los datos con el propietario.'],
 ['¿Qué precio estamos anunciando?','Revise el importe y el valor por m² antes de recomendar un ajuste. Compare inmuebles del mismo segmento. Un precio anunciado no es un cierre ni un avalúo certificado.'],
 ['¿Con qué se compara cada ficha?','Mismo barrio, tipo, estrato, destinación y amoblamiento aplicable. Se usa la misma condición informada de administración en arriendo y un área del 80 % al 120 % en prueba. Los filtros eligen la ficha, sin recortar su muestra.'],
 ['¿Qué precios requieren revisión?','Señal orientativa desde tres comparables cotizables. Revise diferencias mayores al 15 % en ambos sentidos y confirme atributos, defectos y estado con Comercial. La señal no autoriza cambios.'],
 ['¿Qué falta antes de promocionar?','Verifique área, uso y material visual. Revise en Comercial estado físico, fotos actuales, video, descripción y permisos. Pendiente significa que falta evidencia en el reporte.'],
 ['¿Podemos comercializarlo con respaldo del propietario?','Revise la disponibilidad y el vencimiento. Confirme autorización, exclusividad, otras inmobiliarias y contacto directo del propietario antes de invertir en publicidad.'],
 ['¿Qué debemos revisar en esta ficha?','Busque un código comercial o seleccione una ficha de la lista. El diagnóstico reúne precio, muestra, vigencia y preparación. Para retirados o cierres consulte el historial del período.'],
 ['¿Dónde se concentran las brechas?','Cruce dos características y una medida. Cada referencia cuenta una vez en la línea. Las medianas solo incluyen valores válidos. Fuera de rango excluye muestras insuficientes.']
 ]
 function reset(){
   search.value='';selected=null;page=0
   rows=pricing34(planningStock,line,strategy)
   for(const el of filters){
     const k=el.dataset.filter34
     const list=[...new Set(rows.map(r=>r[k]))].sort((a,b)=>String(a).localeCompare(String(b),'es',{numeric:true}))
     el.replaceChildren(new Option('Todos',''),...list.map(v=>new Option(k==='status'?status[v]:v,v)))
   }
 }
 function draw(save=true){
   result.replaceChildren();q('[data-help34]').hidden=true
   const rent=line==='arriendo',amount=rent?'Canon mensual':'Precio de venta'
   const tool=document.querySelector('#market-links [data-tab="valor-oferta"] a')
   if(tool)tool.hidden=!rent
   if(save&&location.hash==='#valor-oferta'){
     const url=new URL(location.href);url.searchParams.set('line',line);url.searchParams.set('tab34',tab)
     history.replaceState(history.state,'',url)
   }
   for(const el of all('[data-tab34]'))el.setAttribute('aria-pressed',String(+el.dataset.tab34===tab))
   for(const el of all('[data-line34]'))el.setAttribute('aria-pressed',String(el.dataset.line34===line))
   for(const el of all('[data-action34]')){
     el.hidden=!el.dataset.action34.split(',').includes(String(tab))
     const u=new URL(el.href)
     if(u.searchParams.has('line')){u.searchParams.set('line',line);el.href=u.href}
   }
   document.getElementById('reference34').hidden=tab!==1
   q('[data-filters34]').hidden=tab===1;q('[data-pivot34]').hidden=tab!==8
   q('[data-codebox34]').hidden=!rows.some(r=>r.code)
   q('[data-scope34]').textContent=modeName(line)+' · '+(root.dataset.date?'Inventario operativo al '+root.dataset.date+' · El año y período del encabezado se usan para el historial.':'Sin corte operativo disponible.')
   const guide=q('[data-guide34]');guide.replaceChildren()
   add(guide,'b',titles[tab-1][0]);add(guide,'p',titles[tab-1][1])
   if(rent&&[2,3,4,7,8].includes(tab))add(guide,'p','El canon se muestra tal como se publicó. Si la inclusión de administración está sin confirmar, la comparación es preliminar.')
   const code=search.value.trim().replace(/^#/,'')
   const list=tab===1?rows:rows.filter(r=>(!code||r.code===code)&&filters.every(el=>!el.value||el.value===r[el.dataset.filter34]))
   const count=state=>list.filter(r=>r.status===state).length
   const quantity=(n,label)=>n+' '+label+(n===1?'':'s')
   q('[data-info34]').textContent=[quantity(list.length,'ficha'),quantity(count('on'),'cotizable'),quantity(count('off'),'bloqueada'),count('check')+' por confirmar'].join(' · ')
   const historyLink=q('[data-history34]')
   if(historyLink){
     const u=new URL(historyLink.href)
     const id=selected?.code||code
     if(/^\d{1,12}$/.test(id))u.searchParams.set('code34',id)
     else u.searchParams.delete('code34')
     historyLink.href=u.href
   }
   if(!list.length){add(result,'p',rows.length?'Sin coincidencias. Revise el código, la línea y los filtros.':'Sin inventario conciliado para esta línea.');return}
   if(tab===1){
     table(['Control','Fichas','Qué debe revisar el analista'],[
       ['Precio por m² medible',list.filter(r=>r.rate).length,'Confirmar superficie, precio y clasificación.'],
       ['Con tres o más comparables',list.filter(r=>r.delta!==null).length,'Contrastar la mediana y la dispersión antes de negociar.'],
       ['Fuera de ±15 %',list.filter(r=>Math.abs(r.delta)>15.000001).length,'Documentar qué explica el precio.'],
       ['Cotización pendiente o bloqueada',list.length-count('on'),'Resolver la causa en el Dashboard Comercial.']
     ])
     add(result,'p','Los controles se superponen. Una ficha mixta puede aparecer en ambas líneas. No sume arriendos y ventas. La revisión es informativa y no modifica las publicaciones.')
     return
   }
   if(tab===7&&!rows.some(r=>r.code))add(result,'p','Códigos sin conciliar o restringidos en esta vista. Use los filtros para seleccionar una ficha.')
   if(tab===8){
     const b=pivot34(list,x.value,y.value,metric.value)
     table([labels[x.value],...b.columns.map(c=>y.value==='status'?status[c]:c)],b.rows.map(([k,...values])=>[x.value==='status'?status[k]:k,...values.map(metric.value==='price'?cop:format)]))
     return
   }
   const id=r=>r.code?'#'+r.code:'Sin código'
   const phys=r=>r.features?.estado_fisico||'Por confirmar'
   const photos=r=>r.features?.fotos_vigentes===true?'Vigentes':r.features?.fotos_vigentes===false?'Revisar':'Por confirmar'
   const signal=r=>badge(r.band,r.delta===null?'check':Math.abs(r.delta)>15.000001?'off':'on')
   const data=r=>[id(r),r.zone,r.type,format(r.area),cop(r.amount),cop(r.rate)]
   const basic=['Código','Barrio','Tipo','Área m²',amount,'COP/m²']
   const focus=list.find(r=>r===selected)||(tab===7&&code&&list.length===1?list[0]:null)
   if(focus&&[3,4,7].includes(tab)){
     const r=focus
     button(result,'← Volver al listado',()=>{selected=null;if(list.length===1)search.value='';draw()})
     add(result,'h3',id(r)+' · '+r.zone+' · '+r.type)
     add(result,'p',r.use+' · Estrato '+r.level+' · '+r.furnished+' · '+r.reason)
     if(tab===7||tab===4){
       table(['Control','Resultado','Lectura'],[
        [amount,cop(r.amount),rent?'Administración '+cop(r.admin)+' · '+r.adminClass:'Importe solicitado por el propietario.'],
        ['Área',format(r.area)+' m²',r.area?'Valor por m² '+cop(r.rate):'Validar superficie antes de recomendar precio.'],
        ['Precio',signal(r),r.delta===null?'Falta una muestra comparable suficiente.':'Diferencia frente a la mediana '+pct(r.delta)],
        ['Disponibilidad',badge(status[r.status],r.status),r.reason+' · Revisión '+(r.due||'sin fecha')],
        ['Preparación',phys(r),'Fotos · '+photos(r)+' · Revisar video y descripción en Comercial.'],
        ['Autorización y exclusividad','Por confirmar','Validar con el propietario y revisar oferta directa y de terceros.']
       ])
     }
     add(result,'h4','Comparables · '+quantity(r.peers.length,'ficha')+' · Mediana '+cop(r.median)+'/m² · CV '+pct(r.cv))
     if(r.peers.length)table([...basic,'Estrato','Amoblamiento',...(rent?['Administración']:[])],r.peers.map(a=>[...data(a),a.level,a.furnished,...(rent?[cop(a.admin)]:[])]))
     else add(result,'p','Sin referencias cotizables equivalentes. Solicite revisión en Comercial.')
     return
   }
   if(tab===6)add(result,'p','La fuente actual no acredita exclusividad, autorización ni contacto directo. Estos datos quedan por confirmar para cada inmueble. Un retiro no demuestra una negociación directa.')
   if(tab===5)add(result,'p','El video y la descripción se revisan en la ficha original. La ausencia de datos aquí no implica que no se hayan publicado.')
   const columns={
     2:[...basic,...(rent?['Administración','Incluida en canon']:[]),'Cotización'],
     3:['Código','Barrio','Tipo','Área m²','Muestra','Mediana/m²','CV','Detalle'],
     4:['Código','Barrio','Tipo','COP/m²','Mediana/m²','Diferencia','Señal','Detalle'],
     5:['Código','Barrio','Tipo','Área m²','Destinación','Estado físico','Fotos','Vitrina'],
     6:['Código','Barrio','Tipo','Cotización','Motivo','Última validación','Vence revisión'],
     7:['Código','Barrio','Tipo',amount,'Cotización','Señal','Detalle']
   }
   if(tab===4)list.sort((a,b)=>(b.delta==null?-1:Math.abs(b.delta))-(a.delta==null?-1:Math.abs(a.delta)))
   else list.sort((a,b)=>a.zone.localeCompare(b.zone,'es')||a.type.localeCompare(b.type,'es'))
   const size=40
   if(list.length>size){
     const bar=add(result,'nav')
     button(bar,'Anterior',()=>{page--;draw()}).disabled=!page
     add(bar,'span','Página '+(page+1)+' de '+Math.ceil(list.length/size))
     button(bar,'Siguiente',()=>{page++;draw()}).disabled=(page+1)*size>=list.length
   }
   table(columns[tab],list.slice(page*size,(page+1)*size).map(r=>{
     const start=[id(r),r.zone,r.type],state=badge(status[r.status],r.status)
     const detail=()=>button(document.createDocumentFragment(),tab===3?'Ver muestra':'Revisar',()=>{selected=r;draw()})
     switch(tab){
       case 2:return [...data(r),...(rent?[cop(r.admin),r.adminClass]:[]),state]
       case 3:return [...start,format(r.area),r.peers.length,cop(r.median),pct(r.cv),detail()]
       case 4:return [...start,cop(r.rate),cop(r.median),pct(r.delta),signal(r),detail()]
       case 5:return [...start,format(r.area),r.use,phys(r),photos(r),format(r.days)]
       case 6:return [...start,state,r.reason,r.validated?.slice(0,10)||'—',r.due||'—']
       case 7:return [...start,cop(r.amount),state,signal(r),detail()]
     }
   }))
 }
 for(const [key,label] of Object.entries(labels)){x.add(new Option(label,key));y.add(new Option(label,key))}
 y.add(new Option('Sin desglose',''));y.value='type'
 for(const b of all('[data-tab34]'))b.onclick=()=>{tab=+b.dataset.tab34;page=0;selected=null;draw()}
 for(const b of all('[data-line34]'))b.onclick=()=>{if(line!==b.dataset.line34){line=b.dataset.line34;reset();draw()}}
 for(const el of [...filters,x,y,metric])el.onchange=()=>{if(x.value===y.value)y.value='';page=0;selected=null;draw()}
 search.oninput=()=>{page=0;selected=null;draw()}
 q('[data-clear34]').onclick=()=>{reset();draw()}
 document.querySelector('.advisor-menu form')?.addEventListener('formdata',e=>{
   if(!root.closest('#valor-oferta').hidden){e.formData.set('line',line);e.formData.set('tab34',tab)}
 })
 let initialized=false
 function activate(){
   if(initialized||location.hash!=='#valor-oferta')return
   reset();draw(false);initialized=true
 }
 window.addEventListener('hashchange',activate)
 activate()
}
setup34()
