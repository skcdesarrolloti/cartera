function classify315(r,status,n,delta){
 const q=r.queries,p=r.exposure,ports=p?.portales
 const activity=p?.cotizaciones>0||p?.visitas>0
 const noActivity=p?.cotizaciones===0&&p?.visitas===0&&r.longWindow
 if(status!=='on'){
  if(status==='off'&&r.state==='vencido'&&r.age>=365&&q===0&&ports>0&&noActivity)return ['Evaluar retiro','Verificar continuidad con propietario']
  return ['Recuperar','Confirmar disponibilidad y condiciones']
 }
 if(n>=5&&delta>15+1e-9)return ['Ajustar precio','Validar diferencia con propietario']
 if(ports===0||q===0&&!activity)return ['Ajustar promoción',ports===0?'Verificar publicación':'Revisar visibilidad y anuncio']
 return ['Recuperar',q>0||activity?'Retomar consultas y revisar seguimiento':'Verificar atribución del interés']
}
function profileReview315(r,line,live){
 const op=live[r.ref]
 const [status,label]=op?quote31(op,line):['check','Sin validar']
 const amount=line==='arriendo'?r.canon:r.price
 const rate=amount>0&&r.area>0&&!r.areaReview?amount/r.area:null
 const valid=rate&&r.furnished!=='Sin confirmar'&&r.use!=='Sin confirmar'&&r.zone!=='Sin barrio'&&r.type!=='Sin tipo'&&/^(?:[1-6]|Comercial|Rural)$/.test(r.stratum)
 return {...r,status,label,state:op?.state,due:op?.due,rate,key:valid?JSON.stringify([r.zone,r.type,r.use,String(r.stratum),r.furnished]):null}
}
function review315(box,line,filtered,pool){
 const profiles=pool.map(r=>profileReview315(r,line,strategy.publicNow||{}))
 const included=new Set(filtered.map(r=>r.ref))
 const items=profiles.filter(r=>included.has(r.ref)&&r.age>180).map(r=>{
  const peers=r.key?profiles.filter(x=>x.status==='on'&&x.ref!==r.ref&&x.key===r.key&&x.area>=.8*r.area&&x.area<=1.2*r.area):[]
  const median=center314(peers.map(x=>x.rate))
  const delta=median?(r.rate/median-1)*100:null
  const period=strategy.comparison314
  const start=[r.exposure?.from,period.queryStart||period.start].sort().at(-1)
  r.longWindow=(Date.parse(period.end)-Date.parse(start))>=179*86400000
  const [action,reason]=classify315(r,r.status,peers.length,delta)
  return {...r,action,reason,median,delta,n:peers.length,code:strategy.codesByRef?.[r.ref]}
 }).sort((a,b)=>b.age-a.age)
 const count=fn=>items.filter(fn).length
 const choice=$('choice315').value,code=$('code315').value.trim().replace(/^#/,'')
 const rows=items.filter(r=>(!choice||r.action===choice)&&(!code||String(r.code||'')===code))
 const info=document.createElement('p')
 info.textContent=items.length+' fichas · '+[...$('choice315').options].slice(1).map(o=>o.value+': '+count(r=>r.action===o.value)).join(' · ')+'. Se muestran '+rows.length+'.'
 const detail=document.createElement('p')
 detail.textContent='Vencidas: '+count(r=>r.state==='vencido')+' · Con tareas: '+count(r=>r.queries>0)+' · Cero: '+count(r=>r.queries===0)+' · Sin atribución: '+count(r=>r.queries==null)+' · Cero tareas con cotizaciones o visitas: '+count(r=>r.queries===0&&(r.exposure?.cotizaciones>0||r.exposure?.visitas>0))+' · Con m² medible: '+count(r=>r.rate!=null)+' · Con 5 o más comparables: '+count(r=>r.n>=5)+' · Con portales registrados: '+count(r=>r.exposure?.portales>0)+' · Sin dato de portales: '+count(r=>r.exposure?.portales==null)
 box.append(info,detail)
 if(!rows.length)return
 const scroll=document.createElement('div'),table=document.createElement('table')
 scroll.className='scroll';scroll.append(table);box.append(scroll)
 function add(values,head=false){
  const tr=table.insertRow()
  for(const value of values){
   const td=document.createElement(head?'th':'td')
   td.textContent=value??'—';tr.append(td)
  }
 }
 add(['Código','Diagnóstico','Días','Tareas','COP/m²','Portales','Vigencia','Barrio','Tipo','Revisión sugerida','Comparables','Mediana/m²','Diferencia','Revisión vence','Promoción desde','Destacados','Cotizaciones','Visitas'],true)
 for(const r of rows){
  const p=r.exposure
  add([r.code?'#'+r.code:'—',r.action,r.age,r.queries??(r.mode==='mixta'?'Mixto':'—'),r.rate?money(Math.round(r.rate)):null,p?.portales,r.label,r.zone,r.type,r.reason,r.n,r.n>=5?money(Math.round(r.median)):null,r.n>=5?r.delta.toFixed(1)+' %':null,r.due,p?.from,p?.destacados,p?.cotizaciones,p?.visitas])
 }
}
