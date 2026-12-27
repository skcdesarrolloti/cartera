function mixGap31(n,total,goal){
 if(!total||goal==null)return null
 const gap=Math.round((goal-100*n/total)*100)/100
 return [gap,Math.abs(gap)<=2?'ok':Math.abs(gap)<=5?'near':'far']
}
const mixEl31=id=>document.getElementById('mix31-'+id)
const mixForms31=[...inventory31.querySelectorAll('[data-target31]')]
const mixViews31=[...inventory31.querySelectorAll('[data-mix31]')]
let mixPage31=/^[1-5]$/.test(params31.get('mixTab'))?params31.get('mixTab'):'1'
function mixSwitch31(save){
 for(const b of mixViews31)b.setAttribute('aria-pressed',String(b.dataset.mix31===mixPage31))
 for(const el of inventory31.querySelectorAll('[data-mix31-panel]'))el.hidden=el.dataset.mix31Panel!==mixPage31
 if(save){
   const u=new URL(location.href);u.searchParams.set('mixTab',mixPage31);history.replaceState(history.state,'',u)
 }
}
for(const b of mixViews31)b.onclick=()=>{mixPage31=b.dataset.mix31;mixSwitch31(true)}
mixSwitch31(false)
for(const [id,index] of [['edit',6],['back',1]])mixEl31(id).onclick=()=>{
 if(id==='back'){mixPage31='5';mixSwitch31(true)}
 if(id==='edit')page317='7'
 parts31[index].click();
 (id==='edit'?mixEl31('editor'):$('sections')).scrollIntoView({block:'center'})
}
const mixFmt31=n=>n.toLocaleString('es-CO',{maximumFractionDigits:2})
function mixRead31(form){
 let valid=true,dirty=false
 const values={}
 for(const k of Object.keys(mixGroups31)){
   const fields=[...form.querySelectorAll('[data-field31="'+k+'"]')]
   const numbers=fields.map(el=>el.valueAsNumber)
   const total=numbers.reduce((a,n)=>a+Math.round(n*100),0)/100
   const ok=total===100&&fields.every(el=>el.validity.valid)
   const label=form.querySelector('[data-sum31="'+k+'"]')
   label.textContent=(Number.isFinite(total)?mixFmt31(total)+' %':'Incompleto')+(ok?'':' · ajuste a 100 %')
   label.style.color=ok?'#075c4a':'#a52828'
   valid=valid&&ok
   dirty=dirty||fields.some(el=>el.value!==el.defaultValue)
   values[k]=numbers
 }
 const submit=form.querySelector('button[type=submit]')
 if(submit){
   submit.disabled=!valid||!dirty
   form.querySelector('[role=status]').textContent=!valid?'Cada grupo debe sumar 100 %.':dirty?'Vista previa · cambios sin guardar.':''
 }
 return {values,valid,dirty}
}
for(const form of mixForms31){
 form.oninput=()=>{mixRead31(form);drawMix31()}
 form.onreset=event=>{
   event.preventDefault()
   for(const el of form.querySelectorAll('[data-field31]'))el.value=el.defaultValue
   drawMix31()
 }
 form.onsubmit=()=>mixRead31(form).valid
}
function mixTable31(id,headers,rows){
 const host=mixEl31(id),box=document.createElement('div'),table=document.createElement('table')
 host.replaceChildren(box);box.className='scroll';box.append(table);table.className='mix31-table'
 for(const [index,values] of [headers,...rows].entries()){
   const tr=table.insertRow()
   for(const value of values){
     const cell=document.createElement(index?'td':'th')
     if(value instanceof Node)cell.append(value)
     else cell.textContent=value
     tr.append(cell)
   }
 }
}
let mixRows31=[]
function drawMix31(){
 const form=mixForms31.find(f=>f.dataset.target31===line31)
 for(const f of mixForms31)f.hidden=f!==form
 mixEl31('all').hidden=!!form
 mixEl31('sales').hidden=line31==='arriendo'
 const goals=form?mixRead31(form):null
 const partial=mode!=='all'||[...$('controls').querySelectorAll('select')].some(s=>s.value)
 const reference=mixConfig31.preview
 const rows=reference?inventoryLine(planningStock,line31):mixRows31
 const compared=!!(form&&goals.valid&&mixConfig31.readable&&!partial&&rows.length)
 const status=!form?'Seleccione una línea para ver metas.':partial?'Quite los filtros y seleccione Total de la línea para comparar con la meta completa.':!mixConfig31.readable?'Metas pendientes de lectura.':!goals.valid?'Porcentajes pendientes de ajuste.':goals.dirty?'Vista previa sin guardar.':form.querySelector('p').textContent
 mixEl31('source').textContent=lineNames31[line31]+' · '+(reference?'Referencia de planeación al '+mixConfig31.date+' · no corresponde a resultados de 2027. ':mixConfig31.cut?'Inventario al '+mixConfig31.cut+'. ':'Sin corte verificable. ')+fmt(rows.length)+' referencias · '+status
 const summary=[],labels={type:'Tipo',use:'Destinación',stratum:'Vivienda'}
 const housing=rows.filter(r=>r.use==='Vivienda')
 const groupName=(k,r)=>{const name=String(r[k]??'');return mixGroups31[k].includes(name)?name:k==='use'?'Sin confirmar':mixGroups31[k].at(-1)}
 const pct=(n,total)=>total?mixFmt31(100*n/total)+' %':'—'
 const header=['Inmuebles','Participación','Meta 2027','Brecha (puntos)','Semáforo']
 for(const [k,names] of Object.entries(mixGroups31)){
   const base=k==='stratum'?housing:rows,body=[]
   for(const [i,name] of [...names,...(k==='use'&&base.some(r=>groupName(k,r)==='Sin confirmar')?['Sin confirmar']:[])].entries()){
     const n=base.filter(r=>groupName(k,r)===name).length,goal=goals?.valid&&mixConfig31.readable?goals.values[k][i]:null
     const result=compared?mixGap31(n,base.length,goal):null
     const signal=document.createElement('span')
     signal.className='mix31-status mix31-'+(result?.[1]||'none')
     signal.textContent=result?{ok:'Verde · en rango',near:'Amarillo · revisar',far:'Rojo · priorizar'}[result[1]]:'Sin evaluar'
     const cells=[name,base.length?fmt(n):'—',pct(n,base.length),goal==null?'—':mixFmt31(goal)+' %',result?(result[0]>0?'+':'')+mixFmt31(result[0]):'—',signal]
     body.push([...cells,...(line31==="all"?[]:[n?priceSample31(base.filter(r=>groupName(k,r)===name),line31==="venta"?"price":"canon",lineNames31[line31]+" · "+labels[k]+" · "+name,strategy):"—"])])
     if(result)summary.push([Math.abs(result[0]),labels[k],...cells.slice(0,-1),signal.cloneNode(true)])
   }
   mixTable31(k,[labels[k],...header,...(line31==="all"?[]:["CV m² · atípicos"])],body)
 }
 if(summary.length)mixTable31('summary',['Grupo','Segmento',...header],summary.sort((a,b)=>b[0]-a[0]).map(r=>r.slice(1)))
 else mixEl31('summary').textContent=rows.length?status:'Sin inventario verificable para la comparación.'
 const other=rows.filter(r=>groupName('type',r)==='Otros'),counts=new Map()
 for(const r of other)counts.set(r.type,(counts.get(r.type)||0)+1)
 mixEl31('other').textContent=other.length?'Otros · '+[...counts].map(([name,n])=>name+' ('+n+')').join(', '):'Sin otros tipos en la selección.'
 const aging=['5','6'].map(k=>{
   const subset=housing.filter(r=>String(r.stratum)===k&&Number.isFinite(r.age))
   const old=subset.filter(r=>r.age>=180).length
   return [k,subset.length||'—',subset.length?old:'—',pct(old,subset.length)]
 })
 mixTable31('aging',['Estrato residencial','Con fecha','≥ 180 días','Peso envejecido'],aging)
}
