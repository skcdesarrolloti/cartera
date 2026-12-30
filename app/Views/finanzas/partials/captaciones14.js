function scenario14(v,scenario,verified,elapsed=0){
 const expansion=elapsed===12?0:scenario===0||scenario===1&&verified||scenario===3&&verified&&v.deals>=3&&v.requests>=v.gap?v.gap:0
 const monthly=Array.from({length:12},(_,i)=>i<elapsed?0:(v.exits?.[i]||0)+Math.ceil(expansion*(i+1-elapsed)/(12-elapsed))-Math.ceil(expansion*(i-elapsed)/(12-elapsed)))
 return {expansion,monthly,total:monthly.reduce((a,b)=>a+b,0),ref:[]}
}
function allocate14(plans,rate){
 let units=0
 for(let i=0;i<12;i++)for(const p of plans){
   const prior=Math.round(units*rate/100)
   units+=p.monthly[i]
   p.ref.push(Math.round(units*rate/100)-prior)
 }
}
function capture14({rows,groups,op,year,rates,demand,validDeals,base,elapsed=0,money,settings,unplaced,add,out,mode,norm,aliases}){
 const [scenario,rate,channel]=settings
 if(elapsed===12){add(out,'p','Vigencia cerrada. Revise el siguiente plan.');return}
 const sum=a=>a.reduce((a,b)=>a+b,0)
 const verified=v=>!!(validDeals&&demand?.rows&&v.requests&&v.deals)
 const plan=new Map([...groups.values()].sort((a,b)=>a.k.localeCompare(b.k,'es')).map(v=>[v.k,scenario14({...v,...projection14(v.base,v.counts,rates)},scenario,verified(v),elapsed)]))
 allocate14([...plan.values()],rate)
 const club=new Map()
 for(const [z,n] of base.club||[]){const k=norm(aliases.get(z)||z);club.set(k,(club.get(k)||0)+n)}
 const map=f=>sum(rows.map(v=>f(v,plan.get(v.k))))
 const total=map((v,p)=>p.total),expanded=map((v,p)=>p.expansion),ref=map((v,p)=>sum(p.ref))
 const commercial=map(v=>v.requests&&verified(v)?v.gap:0)
 const strong=v=>verified(v)&&v.deals>=3&&v.requests>=v.gap&&v.gap>0
 const candidates=rows.filter(strong).sort((a,b)=>b.deals-a.deals||b.requests-a.requests)
 if(validDeals&&demand?.rows){
   add(out,'p',commercial+' fichas con búsquedas y cierres propios. De ellas, '+sum(candidates.map(v=>v.gap))+' pasan el filtro prioritario de inversión. Confirme el margen antes de comprometer recursos.')
   if(candidates.length){
     const list=add(out,'details')
     add(list,'summary','Barrios prioritarios · '+candidates.length)
     add(list,'p',candidates.map(v=>v.z+' +'+v.gap).join(' · '))
   }
 }else add(out,'p','Expansión pendiente de conciliación. Los escenarios selectivos solo incluyen reposición mientras falta respaldo comercial.')

 add(out,'b','Escenario · '+expanded+' de crecimiento + '+(total-expanded)+' de reposición = '+total+' captaciones brutas · '+(total/Math.max(1,12-elapsed)).toLocaleString('es-CO',{maximumFractionDigits:1})+' al mes en promedio.')
 add(out,'p','Referidos '+ref+' · Gestión directa '+(total-ref)+' · Salidas en ambas fuentes contadas una vez '+map(v=>v.overlap||0)+' · Fuera del plan por ubicación pendiente en toda la línea '+unplaced+'.')
 const guide=add(out,'details')
 add(guide,'summary','Cómo se calcula y cómo decidir la inversión')
 add(guide,'p','Se repite el mes de la última salida anual por ficha y operación hasta '+base.end+'. Se unen retiros del 1.4 con salidas por arriendo o venta del 3.2.4, incluidas las de terceros. Se toma la fecha posterior si aparece en ambas fuentes. Es una aproximación. Falta de actividad histórica no equivale a ausencia de rotación futura.')
 add(guide,'p','Cada mes suma salidas previstas y aumento del inventario objetivo respecto al mes anterior. Las recaptaciones válidas cubren parte de esa cuota. No vuelva a sumar los cupos del 3.2. La columna de expansión exige al menos una búsqueda y un cierre propio en el barrio para el escenario selectivo. Confirme el perfil en 3.2 antes de invertir.')
 add(guide,'p','El escenario prioritario usa un criterio piloto de tres cierres propios como mínimo y tantas búsquedas como fichas adicionales o más en el barrio. No estima una conversión del 100 %. Verifique el segmento, la vigencia de la solicitud y que los cierres adicionales cubran los costos adicionales de campaña y captación.')
 add(guide,'p','El reparto aplica el porcentaje al acumulado por mes y barrio en orden alfabético, redondeando una vez y distribuyendo las diferencias. La proporción local puede variar. Cada captación se atribuye a un único canal. La simulación de margen se completa en Demanda y rentabilidad y corresponde al objetivo pleno del barrio.')
 const months='Ene Feb Mar Abr May Jun Jul Ago Sep Oct Nov Dic'.split(' ')
 const headers=mode===4?['Búsquedas','Cierres','Brecha','Reponer','Captar','Criterio para crecer']:mode===5?[...months,'Año']:['Afiliaciones PPH','Referidos verificados','Meta por referidos','Gestión directa','Preparación']
 if(mode===6)add(out,'p','Las afiliaciones del Club PPH son una pista territorial de '+(year-1)+' compartida por ambas líneas. Revise también propietarios, arrendatarios, copropiedades y aliados con influencia verificada. Sin envíos automáticos.')
 const table=add(add(out,'div','','grid14'),'table'),head=table.createTHead().insertRow(),body=table.createTBody()
 for(const title of ['Barrio',...headers])add(head,'th',title)
 const totals=months.map(()=>0)
 rows.sort((a,b)=>plan.get(b.k).total-plan.get(a.k).total||b.requests-a.requests)
 for(const v of rows){
   const p=plan.get(v.k),r=sum(p.ref),row=body.insertRow(),cell=(s,c)=>add(row,'td',s,c)
   cell(v.z)
   if(mode===4){
     const costs=money.get(op+v.k)
     const margin=costs?.every(x=>x!==''&&Number.isFinite(+x)&&+x>=0)?(costs[0]-costs[1])*v.goal-costs[2]:null
     cell(demand?.rows?v.requests:'S/D');cell(validDeals?v.deals:'S/D');cell(v.gap);cell(p.total-p.expansion);cell(p.total,'skc14')
     cell(!v.gap?'Conservar y revisar salidas':!v.requests?'Validar demanda':!validDeals?'Conciliar cierres':!v.deals?'Piloto sin pauta':!strong(v)?'Piloto limitado':margin===null?'Priorizar evaluación de margen':margin>0?'Validar inversión incremental':'Revisar costos')
   }else if(mode===5){
     const a=p.monthly.map((n,i)=>channel===1?p.ref[i]:channel===2?n-p.ref[i]:n)
     a.forEach((n,i)=>{cell(i<elapsed?'—':n);totals[i]+=n});cell(sum(a),'skc14')
   }else{
     cell(club.get(v.k)??'S/D');cell(v.refs||'S/D');cell(r,'skc14');cell(p.total-r)
     if(!r){cell('Sin cuota');continue}
     const link=add(cell(''),'a','Preparar en 5.3.1')
     link.href='?'+new URLSearchParams({view:'markets',focus:'relaciones',rel:9,line:op,year,month:0,zone14:v.z,quota14:r,total14:p.total})+'#relacionamiento'
   }
 }
 if(mode===5){
   const tr=table.createTHead().insertRow()
   for(const n of ['Total filtrado',...totals.map((x,i)=>i<elapsed?'—':x),sum(totals)])add(tr,'td',n,'skc14')
 }
}
