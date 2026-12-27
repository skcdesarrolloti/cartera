function bin314(area){
 return !(area>0)?'Sin área':area<50?'< 50':area<80?'50 a < 80':area<120?'80 a < 120':area<200?'120 a < 200':'200 o más'
}
function dimensions314(row){
 return {...row,zone:row.zone||'Sin barrio',type:row.type||'Sin tipo',level:String(row.stratum||'Sin dato'),range:row.areaReview?'Área en revisión':bin314(row.area)}
}
function center314(list){
 const v=list.filter(x=>Number.isFinite(x)&&x>=0).sort((a,b)=>a-b),i=Math.floor(v.length/2)
 return v.length?(v[i]+v[Math.floor((v.length-1)/2)])/2:null
}
function group314(rows,group,keys){
 const map=new Map()
 for(const row of rows){
  const name=(group==='exact'?keys:[group]).map(k=>k==='level'?'E '+row[k]:k==='range'?row[k]+' m²':row[k]).join(' · ')
  if(!map.has(name))map.set(name,{name,live:[],exits:[]})
  map.get(name)[row.exit314?'exits':'live'].push(row)
 }
 return [...map.values()].sort((a,b)=>b.live.length-a.live.length||b.exits.length-a.exits.length||a.name.localeCompare(b.name,'es'))
}
const dims314=['type','zone','level','range','furnished']
function drawComps314(){
 const target=$('groups314'),scope=$('scope314'),period=strategy.comparison314
 target.replaceChildren()
 if(!period||(!valueInfo314.cut&&!mixConfigAvailable314())){
  scope.textContent='Sin corte para el período. Seleccione un período con inventario.';$('select314').hidden=true;return
 }
 const now=period.end===strategy.referenceDate
 $('select314').hidden=false
 scope.textContent=(valueInfo314.cut?'':'Referencia de planeación · sin resultados de 2027. ')+(now?'Cotizables':'Oferta histórica disponible, sin validación de cotización histórica')+' al '+period.end+' · Salidas de '+period.start+' a '+period.end+'. Precios anunciados en COP. Filtros exclusivos de este cruce.'
 const ops=line31==='all'?['arriendo','venta']:[line31],market=$('market314').value
 const dataset={}
 for(const line of ops){
   const rent=line==='arriendo'
   const live=(valueInfo314.cut?catalog:planningStock).filter(r=>(rent?r.rent:r.sale)&&(!now||(strategy.publicNow?.[r.ref]&&quote31(strategy.publicNow[r.ref],line)[0]==='on'))).map(r=>{
    const amount=rent?r.canon:r.price
    return {...r,amount,code:strategy.codesByRef?.[r.ref],review314:r.areaReview,rate:!r.areaReview&&r.area>0&&amount>0&&r.furnished!=='Sin confirmar'?amount/r.area:null}
   })
   const exits=period.exits.filter(r=>r.line===line).map(r=>({...r,exit314:true}))
   dataset[line]=[...live,...exits].map(dimensions314).filter(r=>market==='high'?r.use==='Vivienda'&&['5','6'].includes(r.level):r.use===market)
 }
 for(const k of dims314){
   const el=$('cmp-'+k),before=el.value
   const choices=[...new Set(Object.values(dataset).flat().map(r=>r[k]))].sort((a,b)=>a.localeCompare(b,'es',{numeric:true}))
   el.replaceChildren(new Option('Todos',''),...choices.map(x=>new Option(x,x)))
   if(choices.includes(before))el.value=before
 }
 const group=$('group314').value
 for(const line of ops){
   const matching=dataset[line].filter(r=>dims314.every(k=>!$('cmp-'+k).value||$('cmp-'+k).value===r[k]))
   const groups=group314(matching,group,dims314)
   const n=matching.filter(r=>!r.exit314).length
   const title=document.createElement('h4')
   title.textContent=lineNames31[line]+' · '+n+' en oferta · '+(matching.length-n)+' salidas registradas · '+groups.length+' grupos'
   target.append(title)
   if(!groups.length){target.append('Sin coincidencias. Revise los filtros.');continue}
   const box=document.createElement('div'),table=document.createElement('table'),head=table.createTHead().insertRow()
   box.className='scroll';box.append(table);target.append(box)
   for(const h of ['Segmento','Con m² / oferta','Mediana $/m²','CV · atípicos','Días activos¹','Salidas','Días a salida¹','Base']){
    const th=document.createElement('th');th.textContent=h;head.append(th)
   }
   const body=table.createTBody()
   for(const {name,live,exits} of groups){
    const tr=body.insertRow(),stats=sampleStats31(live)
    const dates=exits.map(r=>r.duration).filter(Number.isFinite),ages=live.map(r=>r.age).filter(Number.isFinite)
    const days=a=>a.length?fmt(center314(a))+' ('+a.length+')':'—'
    const status=stats.n<5||dates.length<3?'Preliminar':group==='exact'?'Comparar':'Desagregar'
    const cells=[name,stats.n+' / '+live.length,stats.median?money(Math.round(stats.median)):'—',live.length?window.sampleButton31(live,lineNames31[line]+' · '+name):'—',days(ages),exits.length,days(dates),status]
    for(const v of cells)tr.insertCell().append(v)
    tr.cells[0].style.whiteSpace='normal';tr.cells[0].style.minWidth='190px'
   }
 }
 if(target.querySelector('table'))target.append('¹ Mediana de días y número de fichas con fecha entre paréntesis. Una misma referencia puede haber salido y vuelto a publicarse.')
}
function mixConfigAvailable314(){return !!strategy.comparison314&&strategy.comparison314.end===strategy.referenceDate}
$('select314').onchange=drawComps314
$('reset314').onclick=()=>{
 for(const k of dims314)$('cmp-'+k).value=''
 $('group314').value='exact'
 drawComps314()
}
