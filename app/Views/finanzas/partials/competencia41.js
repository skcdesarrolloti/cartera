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
 function render(){
   const general=tab===0
   el('guide41').hidden=!general
   el('filters41').hidden=el('results41').hidden=general||!cuts.length
   for(const [id,index] of [['op41',op],['tabs41',tab]]){
     Array.from(el(id).children).forEach((b,i)=>b.setAttribute('aria-pressed',String(i===index)))
   }
   if(!cuts.length)return
   const current=cuts[+cut.value], data=current.rows.filter(x=>x[1]===line())
   for(const [sel,i] of [[zone,3],[type,4]]){
     const keys=[...group(data,i).keys()].filter(k=>k!=='Ubicación por validar').sort((a,b)=>a.localeCompare(b,'es'))
     options(sel,keys.map(k=>[k,k]),'Todos')
   }
   const filtered=r=>r[1]===line()&&(!zone.value||zone.value===r[3])&&(!type.value||type.value===r[4])
   const selected=r=>firm.value===''||String(r[0])===firm.value
   const base=data.filter(filtered),shown=base.filter(selected)
   const summary=el('summary41')
   summary.textContent=line()+' · '+date(current.date)+' · '+(general?fmt(data.length)+' referencias observadas':fmt(shown.length)+' de '+fmt(base.length)+' referencias · '+fmt(shown.filter(r=>r[6]&&r[7]).length)+' con precio y área')+' · Cobertura parcial del mercado.'
   if(general)return
   const metric=op?'Venta/m²':'Canon/m² al mes'
   const labels=[[],['Inmobiliaria','Referencias','Participación'],['Barrio','Base del barrio',firm.value?'Firma':'Mayor presencia','Referencias','Participación'],['Barrio','Tipo','Referencias'],['Corte','Base','Referencias','Participación','Cambio mensual']]
   el('hint41').textContent=[
     '', 'Cada código cuenta una vez por firma y operación. La mediana general mezcla segmentos. Filtre por barrio y tipo para comparar.',
     'Elija una inmobiliaria para ver su participación dentro de cada barrio. En empate se informa la cantidad por firma.',
     'Precios de oferta por barrio y tipo. El semáforo mide el tamaño de la muestra, no la exactitud del precio.',
     'Desde el corte elegido hacia atrás. Seleccione una firma para medir cambios en puntos porcentuales entre meses consecutivos. '+(cuts.length===1?'Solo hay un corte disponible.':'La cobertura puede cambiar entre cortes.')
   ][tab]
   table.replaceChildren()
   row(table.createTHead(),[...labels[tab],metric,'Con precio y área','Muestra'])
   const body=table.createTBody()
   if(tab===1){
     const byFirm=group(base,0)
     const items=firms.map((name,i)=>[name,i,byFirm.get(i)||[]]).filter(x=>selected([x[1]])).sort((a,b)=>b[2].length-a[2].length)
     for(const [name,i,list] of items){
       const source=current.date==='2026-12-29'?([2,7,11,15].includes(i)?'Muestra indexada':i===12?'Primera página':'Catálogo observado'):''
       row(body,[text(name,source),list.length?fmt(list.length):'Sin observar',list.length?pct(100*list.length/base.length):'—',...price(list)])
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
         if(!best)row(body,[name,fmt(list.length),firms[+firm.value],'Sin observar','—',...price([])])
         for(const [id,rows] of leaders)row(body,[name,fmt(list.length),firms[id],fmt(best),pct(100*best/list.length),...price(rows)])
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
 for(const id of ['op41','tabs41']){
   Array.from(el(id).children).forEach((b,i)=>b.onclick=()=>{if(id==='op41')op=i;else tab=i;render()})
 }
 for(const field of [cut,zone,type,firm])field.onchange=render
 el('clear41').onclick=()=>{zone.value=type.value=firm.value='';render()}
 options(firm,firms.map((name,i)=>[i,name]).sort((a,b)=>a[1].localeCompare(b[1],'es')),'Todas')
 el('open-competition').onclick=async()=>{
   el('legacy41').hidden=true
   el('panel41').hidden=false
   dialog.showModal();dialog.scrollTop=0;render()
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
     el('summary41').textContent='No se pudo leer el histórico. Cierre y vuelva a abrir Competencia para reintentar.'
   }finally{loading=false}
 }
 el('close-competition').onclick=()=>dialog.close()
})()
