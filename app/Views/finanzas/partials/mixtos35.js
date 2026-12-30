// Lectura y preparación local. Los envíos y las aprobaciones permanecen en Comercial.
function budget35(data,labels,sale,month,cut){
 const end=month?Math.min(month,cut):cut, rows=[]
 for(const k of sale?[19,21,23,25,26]:[3,5,7,9]){
   let plan=0,actual=0
   for(let m=1;m<=12;m++){
     const r=data[m]?.[k]||{}
     if(m<=end){
       plan=plan==null||r.plan==null?null:plan+Number(r.plan)
       actual=actual==null||r.actual==null?null:actual+Number(r.actual)
     }
     if(month&&month!==m)continue
     const append=(period,p,a)=>rows.push([labels[k],period,p,a,a!=null&&p!=null?a-p:null,p>0&&a!=null?(100*a/p).toFixed(1)+' %':null,p==null?'Validar meta':a==null?'Sin ejecución confirmada':p===0?'Meta cero · Revisar':a<p?'Revisar déficit':'En meta'])
     append(m,r.plan,m<=cut?r.actual:null)
     if(m===(month||12)&&end)append('Ene–'+end,plan,actual)
   }
 }
 return rows
}
function slots35(slots){
 const num=x=>x!=null&&x!==''&&Number.isFinite(+x)?+x:null
 return Object.values(slots).map(s=>{
   const n=num(s.contratados),u=num(s.consumidos),a=num(s.asignados),unit=String(s.unidad||'').replaceAll('_',' ')
   const action=n==null||u==null?'Confirmar con portal':u>n?'Conciliar exceso':u===n?'Revisar rendimiento':unit.includes('ascenso')?'Programar ascensos':'Reubicar cupos libres'
   return [s.portal,s.producto,unit,n,a,u,n>0&&u!=null?(100*u/n).toFixed(1)+' %':null,n!=null&&u!=null?n-u:null,action]
 })
}
function profiles35(report,ln,band){
 return report.rows.filter(p=>p.op===ln).map(p=>[p.zone,p.type,p.stratum,band(p),p.goal,p.ready==null?null:Math.min(p.ready,p.goal),p.renewCount,p.check,p.first,p.ready==null?'Validar stock':p.check?'Comprobar disponibilidad':p.first?'Revisar captación':'Cubierto'])
}
function prepare35(detail,id,ln,actual,add){
 const fields=['URL pública de SuCasa','Origen o red','Campaña','Código de '+(id==='32'?'pieza o ubicación':'publicación')]
 const inputs=fields.map(t=>{const l=add(detail,'label',t+' '),i=add(l,'input','');i.style.margin='6px';return i})
 const out=add(detail,'textarea','')
 out.readOnly=true;out.style.width='98%';out.setAttribute('aria-label','Enlace para validar')
 for(const i of inputs)i.oninput=()=>{
   try{
     const [url,source,campaign,piece]=inputs.map(x=>x.value.trim())
     const u=new URL(url)
     if(u.protocol!=='https:'||u.username||u.password||!source||!campaign||!piece)throw Error()
     for(const [k,v] of Object.entries({source,medium:id==='32'?'impreso':'digital',campaign:actual+'-'+ln+'-'+campaign,content:piece}))u.searchParams.set('utm_'+k,v)
     out.value=u.href
   }catch{out.value='Complete los cuatro campos con una URL https válida.'}
 }
}
function inventory35(inv,publish){
 if(!inv?.rows.length)return
 const prefix='Inventario operativo '+inv.date+' · '
 const basic=['Código','Barrio','Tipo'],key=r=>[r.code||'Sin código',r.zone,r.type]
 const alerts=r=>[...r.issues,...(r.status==='on'?[]:[r.reason]),...(r.band==='En rango'?[]:[r.band])]
 publish('13',prefix+'3.1.9 y 3.4 · Auxiliar. Verifique faltantes, vigencia y precio por m² con comparables de área similar. Una muestra insuficiente exige revisión.',[...basic,'Campos por revisar','Cotización','Precio'],inv.rows.filter(r=>alerts(r).length).map(r=>[...key(r),r.issues.join(', '),r.reason,r.band]))
 publish('18',prefix+'3.4 · Control previo. Confirme autorización y condiciones con Comercial antes de publicar. No se modifica la ficha.',[...basic,'Comprobaciones pendientes','Siguiente paso'],inv.rows.map(r=>[...key(r),alerts(r).join(' · ')||'Sin alertas visibles',alerts(r).length?'Validar con Comercial':'Comprobar autorización']))
 const rows=inv.rows.filter(r=>r.code).map(r=>{
   const a=r.activity||{}
   const action=!r.activity?'Conciliar actividad en 3.1.6':a.quotes>0&&a.visits===0?'Acordar visita o documentar rechazo':a.queries===0?'Revisar promoción y precio':'Confirmar seguimiento comercial'
   const text='Borrador interno · '+lnLabel(a.mode||'Modalidad por validar')+' · '+r.code+' · '+r.zone+' · '+(inv.period||'Período pendiente')+'\nConsultas registradas '+(a.queries??'por validar')+'. Cotizaciones '+(a.quotes??'por validar')+'. Visitas reportadas '+(a.visits??'por validar')+'. '+action+'.'
   return [...key(r),a.queries,a.quotes,a.visits,action,{text}]
 })
 if(rows.length)publish('28','5.2.4 · '+(inv.period||'Período por validar')+' · '+inv.rows.filter(r=>r.code&&r.activity).length+' de '+inv.rows.length+' fichas con actividad vinculada. Las mixtas comparten actividad. Verifique visitas realizadas, autorización y período antes de comunicar.',[...basic,'Consultas','Cotizaciones','Visitas registradas','Acción','Informe'],rows)
 else publish('28','5.2.4 · Sin actividad vinculada por código al corte. Consulte productividad en 3.1.6.')
 function lnLabel(mode){return mode==='mixta'?'Actividad compartida':mode}
}
async function mixed35({root,ln,publish,get}){
 const year=+root.dataset.actual,month=+root.dataset.period,cut=+root.dataset.cut,sale=ln==='venta'
 const meta=JSON.parse(document.getElementById('sources35').textContent)
 const period=year+' · '+(month?'mes '+month:'año seleccionado')+' · '
 const safe=async(ids,fn)=>{
   try{await fn()}catch{for(const id of ids)publish(id,'No se pudo leer la fuente. Revise el informe original.')}
 }
 await safe(['13','18','28'],()=>inventory35(window.inventoryMixed35?.(ln),publish))
 if(!Object.keys(meta.slots||{}).length)Object.assign(meta,await get({mixed35:'slots',year,month}))
 const slots=slots35(meta.slots||[])
 if(slots.length)publish('03','1.3 · Capacidad compartida de empresa al '+(meta.date||'último reporte')+'. No sume líneas. Valide vigencia y revise resultados en 02. El contrato es anual independientemente del calendario de pagos.',['Portal','Producto','Unidad','Contratados','Asignados','Consumidos','Uso','Saldo','Acción'],slots)
 await safe(['02','21','32'],async()=>{
   const data=(await get({marketSync:'origenes',year,month}))?.items
   const op=data?.[sale?'Venta':'Arriendo'],owners=data?.Captacion
   const rows=op?.rows||[]
   const h=['Origen','Casos',sale?'Ventas':'Entregas','Conversión']
   const results=rows.map(([name,n,d])=>[name,n,d,n>0&&d!=null?(100*d/n).toFixed(1)+' %':null])
   if(slots.length&&op?.total){
     const names=s=>String(s).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]/g,'')
     const matches=results.filter(r=>slots.some(s=>names(s[0])===names(r[0])))
     const summary=matches.map(r=>r[0]+' '+r[1]+' casos / '+(r[2]??'—')+' '+h[2].toLowerCase()).join(' · ')
     publish('03','1.3 · Capacidad de empresa al '+(meta.date||'último reporte')+'. No sumar las dos líneas. '+period+(summary||'Sin resultados por portal vinculados')+'. Valide anuncios vigentes y gestione cupos libres. Compare el costo anual al renovar, independientemente de los pagos.',['Portal','Producto','Unidad','Contratados','Asignados','Consumidos','Uso','Saldo','Acción'],slots)
   }
   if(op?.total){
     const t=op.total
     publish('02',period+t.casos+' casos · Sin origen '+(t.con_origen==null?'pendiente':t.casos-t.con_origen)+' · Por primer contacto '+(t.por_primer_contacto??'pendiente')+' · Referidos verificados '+(op.links59?.length??'sin conciliar')+'. Propietarios compartidos entre líneas, con '+(owners?.total?.casos??'dato pendiente')+' casos. Consulte 5.3.1 para verificar actores.',h,results)
   }
   for(const [id,re] of [['21',/facebook|instagram|linkedin|redes|youtube|tiktok|web|digital|google|whatsapp/i],['32',/valla|revista|esencia|impreso|volante|folleto/i]]){
     publish(id,period+'Prepare el enlace para el generador de campañas. Use códigos sin datos personales. '+(op?.total?'Resultados por medio declarado. Falta validar la atribución individual por pieza.':'Origen pendiente de consulta. Solo preparación local.'),h,results.filter(r=>re.test(r[0])))
   }
 })
 await safe(['01'],async()=>{
   const data=meta.months||await get({year,month:0,mixed35:'budget'})
   if(data&&Object.keys(data).length)publish('01','1.4.1 · '+year+' · Mercadeo y Supervisión. Acumulado solo con meses cerrados. Diferencia = real menos presupuesto. La meta cero se conserva.',['Indicador','Mes','Presupuesto','Real','Diferencia','Avance','Control'],budget35(data,meta.labels,sale,month,cut))
 })
 await safe(['17'],async()=>{
   const sources=await get({year,month,mixed35:'sources'})
   if(!sources?.[sale?'sale':'rent']&&!sources?.mixed)return
   const rows=[sale?'sale':'rent','mixed'].flatMap(k=>Object.entries(sources[k]||{}).map(([name,r])=>{
     const d=r[sale?3:2]
     return [name,k==='mixed'?'Mixta':'Exclusiva',r[0],r[1],d,d!=null&&r[0]?(100*d/r[0]).toFixed(1)+' %':null]
   }))
   publish('17',period+'3.3.2 · Captaciones nuevas y estado actual, no cierres por fecha de ejecución. Mixtas aparte. Para margen use costos e ingresos conciliados de 3.3.3.', ['Fuente','Modalidad','Captadas','Año anterior',sale?'Vendidas':'Arrendadas','Proporción'],rows)
 })
 await safe(['09'],async()=>{
   const m=month||cut
   if(!m)return
   const rows=[],causes=[]
   for(const [portal,name] of Object.entries(meta.portals)){
     const t=await get({year,month:m,discardReview:'month',portal})
     for(const c of t?.causes||[])causes.push(name+' · '+c.name+' ('+c.validated+' validados, '+c.pending+' pendientes)')
     if(!t?.people?.length)rows.push([name,'Sin desglose',t?.calls,t?.discard,t?.validated,t?.pending,'Conciliar'])
     else for(const p of t.people)rows.push([name,p.name,p.calls,p.discard,p.validated,p.pending,p.pending>0?'Gestionar':p.discard==null||p.validated==null||p.validated<p.discard?'Revisar soporte':'Sin alerta'])
   }
   if(rows.some(r=>r[2]!=null))publish('09','1.7 · '+year+' mes '+m+' · '+(m>cut?'Corte parcial. ':'')+'Supervisión. Constancia en 1.7. '+(causes.join(' · ')||'Motivos pendientes de conciliar en Llamadas.'),['Portal','Responsable','Solicitudes','Descartes','Validados','Pendientes','Acción'],rows)
 })
}
