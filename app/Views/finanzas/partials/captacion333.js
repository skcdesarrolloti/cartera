// Todas las entradas son simulaciones en memoria. El mayor solo sirve de control.
function costRow333(n,x){
 const sum=(...a)=>a.some(v=>v==null)?null:a.reduce((s,v)=>s+v,0)
 const ratio=(a,b)=>a!=null&&b>0?a/b:null
 const l1=sum(x.other,x.transport,x.bonus),total=sum(l1,x.l2,x.l3,x.l4)
 const contribution=x.fee==null||total==null?null:x.fee-total
 return {...x,n,l1,total,contribution,unit:ratio(l1,n),perDeal:ratio(total,x.deals),
   efficiency:ratio(x.deals,total/1e6),margin:ratio(contribution,x.fee),roi:ratio(contribution,total)}
}
function scale333(rows,pct){
 if(!Array.isArray(rows)||pct==null)return null
 const r=rows.find(x=>pct>=Number(x.desde)&&pct<=Number(x.hasta))
 return r&&r.valor_unitario!=null&&Number.isFinite(+r.valor_unitario)?+r.valor_unitario:null
}
function aux333(data,key,globalRate,units){
 const cfg=data?.config, threshold=Number(cfg?.['umbral_'+key])
 if(!(threshold>0)||globalRate==null||units==null)return null
 const compliance=Math.floor(globalRate*10000/threshold+1e-8)/100
 const rows=data[key], value=scale333(rows,compliance)
 if(value==null)return null
 const row=rows.find(x=>compliance>=+x.desde&&compliance<=+x.hasta)
 // La escala publicada redondea a centavos. Use cuatro decimales solo si concuerda con la tarifa.
 const divisor=cfg.factor_seguridad-Number(row.ajuste)
 const precise=Number((cfg['valor_transporte_'+key]/divisor*cfg.factor_prestacional).toFixed(4))
 const rate=value>0&&Math.abs(precise-value)<0.005?precise:value
 return {threshold,compliance,rate,total:Math.round(units*rate*100)/100}
}
function pilot333(p){
 const factor=1+p.burden/100
 const fixed=p.fixed+p.ops+p.pay*factor-p.saved
 const bonus=p.base*p.rate/100*p.extra/100*factor
 const rent=p.rentn*p.rc/100,sale=p.salen*p.sc/100
 const monthly=p.fee*p.keep/100
 const annual=monthly*p.y1-bonus
 const rentNet=annual*rent,saleNet=p.saleprofit*sale
 const minimum=(v,other)=>other>=fixed?0:v>0?Math.ceil((fixed-other)/v-1e-10):null
 const flow=[]
 let rents=0,sales=0,costs=0,active=0
 for(let m=1;m<=36;m++){
   const age=m-p.lr
   if(age>0)active+=rent*p['y'+Math.ceil(age/12)]/12
   rents+=active*monthly
   if(m>p.ls)sales+=sale*p.saleprofit
   costs+=fixed+(age>0?rent*bonus:0)
   flow.push({m,rents,sales,costs,net:rents+sales-costs})
 }
 const recovery=flow.find((v,i)=>v.net>=0&&flow.slice(i).every(x=>x.net>=0))?.m
 return {rent,sale,annual,bonus,fixed,rentNet,saleNet,net:rentNet+saleNet-fixed,flow,recovery,
   minRent:minimum(annual*p.rc/100,saleNet),minSale:minimum(p.saleprofit*p.sc/100,rentNet)}
}
const functions333=[
 ['Disponibilidad vencida','Mercadeo contacta al propietario y confirma la disponibilidad. Cuente solo diligencias de campo solicitadas por la analista.'],
 ['Oferta directa del propietario','Compruebe la autorización y el canal de contacto antes de invertir en publicidad. Si el interesado negocia directamente con el dueño, registre el riesgo de pérdida. La detección no equivale a una captación.'],
 ['Club PPH','Relacionamiento dirige el programa. El auxiliar puede entregar material o documentos. Valore solo la mensajería que se deje de contratar.'],
 ['Avisos y publicaciones','La funcionaria actual programa los avisos en Comercial. Cuente únicamente verificaciones extraordinarias con evidencia. Los retoques de Francisco ya se descuentan en el escenario.'],
 ['Captación dirigida por referidos','Captación gestiona los referidos según el perfil del 3.2. El auxiliar solo verifica datos o condiciones en campo. El negocio conserva su fuente original.'],
 ['Oportunidades de la competencia','El numeral 4 identifica ofertas compatibles con el 3.2. Registre únicamente verificaciones de campo autorizadas, sin atribuir al auxiliar la investigación o el cierre.'],
 ['Apoyo contractual · propuesta','Contractual conserva la revisión y aprobación. Evalúe entregas, recogida de documentos y radicaciones con constancia. Compare el gasto externo evitado con el costo adicional del recorrido.']
]
function supportRow333(p,key){
 const [goal,unit,count,price]=['goal','unit','count','price'].map(k=>Object.hasOwn(p,key+'_'+k)?p[key+'_'+k]:0)
 if(![goal,unit,count,price].every(n=>Number.isSafeInteger(n)&&n>=0)||count>goal||(count>0&&!price))return null
 const cost=goal*unit,saving=count*price
 return {goal,cost,saving,net:saving-cost}
}
function support333(p){
 const lines={}
 let cost=0,saving=0
 for(const line of ['rent','sale']){
   const rows=functions333.map((_,i)=>supportRow333(p,'support_'+line+i))
   const sum=k=>rows.reduce((n,r)=>n+r[k],0)
   lines[line]=rows.includes(null)?null:{rows,cost:sum('cost'),saving:sum('saving'),net:sum('net')}
   if(lines[line]){cost+=lines[line].cost;saving+=lines[line].saving}
 }
 return lines.rent&&lines.sale?{lines,cost,saving,net:saving-cost}:null
}
function scenario333(kind,p,data,capPay){
 const external=kind==='external',cap=kind==='cap'
 const assigned=external||cap?0:kind==='aux'?p.volume:p.part
 if(p.volume==null||p.price==null||assigned==null||assigned>p.volume||assigned<0||
    (kind==='mixed'&&(assigned===0||assigned===p.volume)))return null
 const baseline=p.volume*p.price, vendor=(p.volume-assigned)*p.price
 if(external)return {baseline,vendor,assigned,pay:0,total:baseline}
 let pay=capPay,x,y
 if(!cap){
   x=aux333(data,'avisos',p.ar,assigned)
   y=aux333(data,'precaptaciones',p.pr,p.pre)
   if(!x||!y)return null
   pay=x.total+y.total
 }
 if(pay==null)return null
 const support=cap?{cost:0,saving:0,net:0}:support333(p)
 if(!support)return null
 const params={...p,pay,ops:p.ops+support.cost,saved:baseline-vendor+support.saving}
 const r=pilot333(params)
 const unit=pilot333({...params,rentn:1,salen:0})
 const breakEven=[11,23,35].map(i=>{
   const gain=unit.flow[i].net+(i+1)*unit.fixed
   const gap=(i+1)*r.fixed-r.flow[i].sales
   return gap<=0?0:gain>0?Math.ceil(gap/gain-1e-10):null
 })
 return {...r,support,baseline,vendor,assigned,pay,x,y,breakEven,total:baseline+r.fixed+r.bonus*r.rent}
}
// La distribución se aplica solo al resumen. Sin escritura en la contabilidad.
function allocate333(accounts,chosen,counts){
 const lines=['rent','sale','mixed']
 const sums=Object.fromEntries(lines.map(k=>[k,{income:null,cost:null}]))
 const errors=new Map(),portions=new Map()
 for(const [code,allocation] of chosen){
   const a=accounts[code],shares=lines.map(k=>allocation[k]??0)
   if(a?.amount==null){errors.set(code,'Saldo incompleto');continue}
   if(shares.some(v=>!Number.isFinite(v)||v<0||v>100)||shares.reduce((s,v)=>s+Math.round(v*100),0)>10000){
     errors.set(code,'Revise los porcentajes. Máximo 100 % en total.');continue
   }
   if(!shares.some(Boolean)){errors.set(code,'Indique la parte a incluir.');continue}
   const kind=code.startsWith('4')?'income':'cost'
   let share=0,allocated=0
   lines.forEach((k,i)=>{
     if(!shares[i])return
     share+=Math.round(shares[i]*100)
     const next=Math.round(a.amount*share/100)
     sums[k][kind]=(sums[k][kind]??0)+next-allocated
     allocated=next
   })
   portions.set(code,allocated/100)
 }
 if(errors.size)return {errors,portions,totals:null}
 const totals=lines.map(k=>{
   const {income,cost}=sums[k],n=counts[k]
   return {n,cost:cost==null?null:cost/100,income:income==null?null:income/100,
     unit:cost==null||!n?null:cost/100/n,net:income==null||cost==null?null:(income-cost)/100}
 })
 return {errors,portions,totals}
}
const econ333=root.querySelector('[data-page331=economics]')
const find333=s=>econ333.querySelector('[data-'+s+'333]')
const cop333=n=>n==null?'Pendiente':n.toLocaleString('es-CO',{style:'currency',currency:'COP',maximumFractionDigits:0})
const add333=(el,tag,text)=>{const e=document.createElement(tag);if(text!=null)e.textContent=text;el.append(e);return e}
const inputs333=(parent,spec,values,prefix='')=>{
 parent.replaceChildren()
 for(const [key,label,initial,max=1e10] of spec){
   const k=prefix+key,l=add333(parent,'label',label),el=add333(l,'input')
   el.type='number';el.step=max===100?'0.01':'1';el.min=0;el.max=max;el.placeholder='Pendiente'
   el.value=values[k]??initial??'';values[k]=el.value===''?null:el.valueAsNumber
   el.oninput=()=>{
     if(key==='deals')el.setCustomValidity(el.validity.rangeOverflow?'Los primeros cierres no pueden superar las fichas.':'')
     if(key==='deals'&&el.validity.rangeOverflow)el.reportValidity()
     values[k]=el.value===''||!el.validity.valid?null:el.valueAsNumber}
 }
}
const fmt333=(k,v)=>v==null?'Pendiente':['margin','roi'].includes(k)?v.toLocaleString('es-CO',{style:'percent',maximumFractionDigits:1}):['n','deals','efficiency'].includes(k)?v.toLocaleString('es-CO',{maximumFractionDigits:2}):cop333(v)
const entries333={rent:new Map(),sale:new Map(),mixed:new Map()}
const columns333={
 n:['Fichas','Nuevas publicaciones del 3.3.2. Incluye las que no cerraron.'],
 l1:['Captación','Otros costos de captar más transporte e incentivo separados.'],
 l2:['Promoción','Anuncios y difusión del inmueble.'],
 l3:['Cierre','Costos directos de la operación.'],
 l4:['Servicio','Atención posterior al negocio.'],
 unit:['Costo por ficha','Costo del nivel 1 dividido entre todas las captaciones.'],
 deals:['Cierres propios','Contratos únicos atribuibles al grupo. No se infieren del estado actual.'],
 efficiency:['Cierres por millón','Cierres propios por millón de pesos de los cuatro niveles.'],
 perDeal:['Costo por cierre','Suma de los cuatro niveles dividida entre cierres propios.'],
 total:['Costo total','Suma de los cuatro niveles.'],
 fee:['Ingreso SKC','Honorarios propios del grupo sin IVA ni valores del propietario.'],
 contribution:['Contribución','Ingreso menos los cuatro costos. No equivale a utilidad neta.'],
 margin:['Margen','Contribución dividida entre ingreso SKC.'],
 roi:['Retorno','Contribución dividida entre los cuatro costos.']
}
function tab333(parent,headers,data){
 const help=add333(parent,'p');help.hidden=true;help.className='intro331'
 const wrap=add333(parent,'div');wrap.className='scroll'
 const table=add333(wrap,'table'),tr=add333(add333(table,'thead'),'tr')
 for(const [label,info] of headers){
   const th=add333(tr,'th',label)
   if(info){
     const b=add333(th,'button','?');b.type='button';b.dataset.help332='';b.setAttribute('aria-label','Ayuda · '+label)
     b.onclick=()=>{help.hidden=!help.hidden&&help.textContent===info;help.textContent=info}
   }
 }
 const body=add333(table,'tbody')
 for(const row of data){const r=add333(body,'tr');row.forEach((v,i)=>add333(r,i?'td':'th',v))}
}
const chosen333=new Map()
const detail333=find333('detail')
detail333.onchange=()=>{view332='econ-'+detail333.value;render333()}
function summary333(block){
 const box=find333('pyg'),period=find333('period')
 box.replaceChildren()
 period.textContent=block?.closest('[data-comparison331]')?.querySelector('h3')?.textContent||''
 if(!block){period.textContent=root.querySelector('[data-output331]').textContent||'Consultando el período…';return}
 const year=Number(block.dataset.year332),groups=JSON.parse(block.dataset.base332)
 const accounts=JSON.parse(block.dataset.controls333||'{}')
 const heading=block.closest('[data-comparison331]').querySelector('h3')?.textContent||''
 period.textContent=heading.split(' · ')[0]+' · '+year+' · Empresa consolidada'
 const fallback=block.closest('[data-comparison331]').querySelector('.warn')
 if(fallback)period.textContent+=' · '+fallback.textContent
 const codes=Object.keys(accounts)
 if(!codes.length){add333(box,'p','Cuentas del P&G sin datos disponibles o restringidas a Gerencia. Puede consultar Por fuente.');return}
 const counts={},modes={rent:'Arriendos',sale:'Ventas',mixed:'Mixtos'}
 for(const line of Object.keys(modes))counts[line]=rows332(groups,year,line,'items').base.b.n
 const toolbar=add333(box,'div');toolbar.className='grid333'
 const search=add333(add333(toolbar,'label','Buscar por código o nombre'),'input')
 search.type='search';search.placeholder='Ej. 51955505 o publicidad'
 const options=add333(add333(toolbar,'label','Cuenta del P&G'),'select')
 const include=add333(toolbar,'button','Incluir cuenta');include.type='button'
 const note=add333(box,'small')
 const list=add333(box,'div'),result=add333(box,'div')
 result.setAttribute('aria-live','polite')
 const name=k=>k+' · '+(accounts[k].name||'Sin descripción')
 const plain=v=>v.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase()
 function choices(){
   const match=plain(search.value.trim())
   options.replaceChildren(new Option('Seleccione una cuenta',''))
   for(const k of codes)if(!chosen333.has(k)&&plain(name(k)).includes(match)){
     const a=accounts[k]
     const opt=new Option(name(k)+' · '+(a.amount==null?'Faltan meses '+a.missing.join(', '):cop333(a.amount)),k)
     opt.disabled=a.amount==null;options.add(opt)
   }
   if(options.length===2&&!options.options[1].disabled)options.selectedIndex=1
   include.disabled=!options.value
   note.textContent=options.length===1?'Sin otras cuentas para esta búsqueda.':'Las cuentas con meses sin dato quedan pendientes. Puede quitar una cuenta sin modificar los registros.'
 }
 search.oninput=choices
 options.onchange=()=>{include.disabled=!options.value}
 include.onclick=()=>{
   const k=options.value
   if(!k||chosen333.has(k)||accounts[k].amount==null)return
   chosen333.set(k,{});search.value='';draw()
   list.querySelectorAll('tr:last-child input')[0]?.focus()
 }
 function draw(){
   choices();list.replaceChildren();result.replaceChildren()
   if(!chosen333.size){add333(list,'p','Incluya una cuenta para distribuir su saldo entre arriendos, ventas y mixtos.');return}
   const wrap=add333(list,'div');wrap.className='scroll'
   const table=add333(wrap,'table'),head=table.createTHead().insertRow(),body=table.createTBody()
   for(const label of ['Cuenta','Saldo real',...Object.values(modes).map(m=>m+' %'),'Incluido',''])add333(head,'th',label)
   const outputs=new Map()
   for(const [k,allocation] of chosen333){
     const row=body.insertRow()
     row.insertCell().textContent=name(k);row.insertCell().textContent=cop333(accounts[k].amount)
     const inputs=[]
     for(const [line,label] of Object.entries(modes)){
       const input=add333(row.insertCell(),'input')
       input.type='number';input.min=0;input.max=100;input.step='0.01';input.placeholder='0'
       input.setAttribute('aria-label',k+' · '+label+' %')
       input.value=Number.isFinite(allocation[line])?allocation[line]:''
       input.oninput=()=>{
         allocation[line]=!input.validity.valid?NaN:input.value===''?0:input.valueAsNumber
         calculate()
       }
       inputs.push(input)
     }
     outputs.set(k,{cell:row.insertCell(),inputs})
     const remove=add333(row.insertCell(),'button','Quitar');remove.type='button'
     remove.setAttribute('aria-label','Quitar '+k)
     remove.onclick=()=>{chosen333.delete(k);draw()}
   }
   function calculate(){
     result.replaceChildren()
     const {errors,portions,totals}=allocate333(accounts,chosen333,counts)
     for(const [k,{cell,inputs}] of outputs){
       cell.textContent=errors.get(k)||cop333(portions.get(k))
       cell.className=errors.has(k)?'warn':''
       for(const i of inputs)i.setAttribute('aria-invalid',String(errors.has(k)))
     }
     if(chosen333.has('51955505'))add333(result,'p','51955505 incluye transporte y el 2 % informado. Cuente cada pago una sola vez.').className='intro331'
     if(!totals){add333(result,'p','Complete la distribución para ver los resultados.');return}
     const money=v=>v==null?'—':cop333(v)
     const names=[...Object.values(modes),'Total asignado']
     const sum=k=>totals.some(t=>t[k]!=null)?totals.reduce((s,t)=>s+(t[k]??0),0):null
     const cost=sum('cost'),income=sum('income')
     const n=totals.some(t=>t.n==null)?null:sum('n')
     const complete=totals.every(t=>(t.income==null)===(t.cost==null))
     totals.push({n,cost,income,unit:n&&cost!=null?cost/n:null,net:complete&&cost!=null?income-cost:null})
     add333(result,'h4','Resultado estimado de las cuentas elegidas · COP')
     tab333(result,[['Línea'],['Fichas','Publicaciones nuevas del período. Los mixtos se cuentan aparte.'],['Gastos'],['Por ficha','Gastos seleccionados entre fichas nuevas.'],['Ingresos'],['Resultado','Ingresos menos gastos seleccionados. Requiere ambas partes.']],
       totals.map(({n,cost,unit,income,net},i)=>[names[i],n??'—',money(cost),money(unit),money(income),money(net)]))
     add333(result,'small','— indica falta de asignación o de base. El total por ficha usa todas las publicaciones. El resultado total requiere ingresos y gastos en cada línea con asignación. El reparto se conserva hasta recargar.')
   }
   calculate()
 }
 draw()
}
function render333(){
 if(!view332.startsWith('econ-'))return
 if(view332==='econ-pilot')loadAux333()
 const page=view332.slice(5)
 for(const el of all('[data-econ333]'))el.hidden=el.dataset.econ333!==page
 const history=find333('history')
 history.hidden=['guide','pilot'].includes(page)
 if(page==='guide')summary333(root.querySelector('[data-base332]'))
 if(history.hidden)return
 detail333.value=page
 const block=root.querySelector('[data-base332]'),status=find333('status'),report=find333('report')
 report.replaceChildren()
 const structure=econ333.querySelector('[data-econ333=structure]'),pivot=econ333.querySelector('[data-econ333=pivot]')
 const modal={rent:'Arriendos',sale:'Ventas',mixed:'Mixtos'}[mode]
 if(!block){
   structure.hidden=pivot.hidden=true
   status.textContent=root.querySelector('[data-output331]').textContent||'Consultando los períodos cerrados…';return
 }
 const year=Number(block.dataset.year332),groups=JSON.parse(block.dataset.base332)
 const {rows,base}=rows332(groups,year,mode,'items')
 const control=JSON.parse(block.dataset.controls333||'{}')
 status.textContent=block.closest('[data-comparison331]').querySelector('h3').textContent+' · '+modal+' · '+(base.b.n??'Pendiente')+' fichas en '+year+'. '+(base.b.n==null?'Sin conciliación.':'Las cifras por fuente se refieren al año más reciente de la comparación.')
 const fallback=block.closest('[data-comparison331]').querySelector('.warn')
 if(fallback)status.textContent+=' '+fallback.textContent
 if(base.b.n==null){structure.hidden=pivot.hidden=true;return}
 const book=entries333[mode]
 for(const r of rows)if(!book.has(r.id))book.set(r.id,{bonus:mode==='sale'?0:null})
 const src=find333('source'),fields=find333('fields'),check=find333('check')
 const selected=src.value
 src.replaceChildren();fields.replaceChildren()
 for(const r of rows)src.add(new Option(r.label+' · '+r.b.n+' fichas',r.id))
 if(rows.some(r=>r.id===selected))src.value=selected
 const specs=[['other','1 · Captación sin transporte ni 2 %'],['transport','1 · Transporte de captación en 51955505'],...(mode==='sale'?[]:[['bonus','1 · Incentivo de primer arriendo en 51955505']]),['l2','2 · Promoción y avisos'],['l3','3 · Cierre'],['l4','4 · Servicio posterior'],['fee','Ingreso propio de SuCasa'],['deals','Primeros cierres propios únicos',null,100000]]
 function reconcile(){
   let amount=0
   for(const line of Object.values(entries333))for(const v of line.values())amount+=(v.transport??0)+(v.bonus??0)
   const bound=control['51955505']?.amount
   const excess=bound!=null&&amount>bound
   if(excess)check.parentElement.open=true
   check.className=excess?'warn':'intro331'
   check.textContent='Estimación parcial de 51955505 entre todas las modalidades · '+cop333(amount)+'. '+(excess?'Supera el saldo. Revise duplicidades y cortes antes de utilizar el resultado.':bound==null?'Control pendiente.':'Saldo por conciliar · '+cop333(bound-amount)+'.')+' Ingrese totales del grupo en COP, incluidos intentos sin cierre. Cero requiere confirmación. No incluya otra vez el 2 % en los demás rubros.'
   return excess
 }
 function fill(){
   if(book.has(src.value)){
     const maxDeals=rows.find(r=>r.id===src.value).b.n
     inputs333(fields,specs,book.get(src.value))
     const count=fields.querySelector('label:last-child input')
     count.max=maxDeals
     if(!count.validity.valid)count.oninput()
   }
   reconcile()
 }
 src.onchange=fill;fields.oninput=reconcile;fill()
 if(page==='structure'||!rows.length){if(!rows.length)add333(report,'p','Sin fuentes en este corte.');return}
 if(reconcile()){add333(report,'p',check.textContent).className='warn';return}
 const dim=find333('dim'),metric=find333('metric'),order=find333('order'),select=find333('select')
 const previous=metric.value
 metric.replaceChildren()
 for(const [k,v] of Object.entries(columns333))metric.add(new Option(v[0],k))
 metric.value=previous||'unit'
 if(select.dataset.line!==mode){
   select.dataset.line=mode;select.replaceChildren()
   for(const r of rows){const l=add333(select,'label'),b=add333(l,'input');b.type='checkbox';b.value=r.id;l.append(' '+r.label)}
 }
 function draw(){
   report.replaceChildren()
   const keys={unit:['n','l1','unit'],productivity:['n','deals','efficiency','perDeal'],profit:['fee','total','contribution','margin','roi']}[page]||[metric.value]
   const chosen=Array.from(select.querySelectorAll('input:checked'),b=>b.value)
   const list=rows.filter(r=>page!=='pivot'||!chosen.length||chosen.includes(r.id)).map(r=>({label:r.label,...costRow333(r.b.n,book.get(r.id))}))
   add333(report,'p','Real · fichas publicadas. Estimado · importes y cierres de Estructura de costos. No se suman al resumen del P&G. Pendiente · falta soporte. El estado de una ficha no prueba un cierre propio.')
   const stage=page==='pivot'&&dim.value==='stage'
   metric.disabled=stage
   const comparison=(k)=>(a,b)=>order.value==='name'?a.label.localeCompare(b.label,'es'):a[k]==null?1:b[k]==null?-1:(a[k]-b[k])*(order.value==='desc'?-1:1)
   if(stage){
     const levels=['l1','l2','l3','l4'].map(k=>({label:columns333[k][0],amount:list.some(r=>r[k]==null)?null:list.reduce((s,r)=>s+r[k],0)})).sort(comparison('amount'))
     tab333(report,[['Nivel'],['Costo estimado','Suma de las fuentes seleccionadas. Exige todos los valores.']],levels.map(r=>[r.label,cop333(r.amount)]))
   }else{
     if(page==='pivot')list.sort(comparison(metric.value))
     tab333(report,[['Fuente','Origen del inmueble, independiente del medio del comprador.'],...keys.map(k=>columns333[k])],list.map(r=>[r.label,...keys.map(k=>({unit:r.n,perDeal:r.deals,margin:r.fee,roi:r.total,efficiency:r.total}[k]===0?'—':fmt333(k,r[k])))]))
   }
 }
 dim.onchange=metric.onchange=order.onchange=select.onchange=draw;draw()
}

function setup333(){
 const sim=econ333.querySelector('[data-sim6]'),q=s=>sim.querySelector(s)
 const p={},specs={},fields=k=>q('[data-fields6="'+k+'"]')
 const profile=q('[data-profile6]'),retry=q('[data-retry6]')
 const year=Number(sim.dataset.year6)
 const scenario=q('[data-case6]'),summary=q('[data-summary6]')
 const cases={external:'Proveedor externo',aux:'Auxiliar de planta',cap:'Captador y proveedor',mixed:'Combinado'}
 let current='aux'
 const settings={aux:{},cap:{rentn:20,salen:4,due:20,timely:19,extra:100},mixed:{}}
 const selected=()=>current==='cap'?profile.value:'aux'

 const out=[...sim.querySelectorAll('[data-result6]')]
 const profiles={
   cap:[['Precaptaciones',4],['Captaciones',52],['Oferta inmobiliaria',9],['Colocaciones en pesos',5],['Número de negocios',5],['Vinculados Club PPH',5],['Actualizaciones · umbral 85 %',10],['Tareas · umbral 85 %',5],['Avisos nuevos · umbral 90 %',5]],
   promo:[['Tareas arriendo',10],['Tareas venta',5],['Oferta inmobiliaria',10],['Desocupaciones en pesos',6],['Desocupaciones en número',7],['Colocaciones en pesos',15],['Número de negocios',12],['Avisos nuevos',8],['Retoques',23],['Tareas',4]]
 }
 const addFields=(k,rows)=>{
   specs[k]=rows
   inputs333(fields(k),rows,p)
   fields(k).querySelectorAll('input').forEach((el,i)=>{
     const [id,label,,max,tip]=rows[i]
     el.name='sim333_'+id
     if(max===12||max===500)el.step='0.01'
     if(id==='year')el.min=2023
     const b=document.createElement('button')
     b.type='button';b.dataset.help332='';b.textContent='?';b.setAttribute('aria-label','Ayuda · '+label)
     const box=document.createElement('small')
     box.hidden=true;box.textContent=tip||'Cumplimiento de esta variable en porcentaje. El peso indicado proviene del perfil de Comercial.'
     b.onclick=e=>{e.preventDefault();box.hidden=!box.hidden}
     const head=document.createElement('span');head.append(el.parentElement.firstChild,b);el.before(head,box)
   })
 }
 addFields('vendor',[
 ['volume','Retoques mensuales del servicio',200,10000,'Misma carga para todos. Referencia aproximada de 2026.'],
 ['price','Tarifa externa por retoque',3000,1e8,'Tarifa actual del proveedor. Valide la tarifa histórica por fecha.']])
 addFields('split',[['part','Retoques asumidos por el auxiliar',100,10000,'Entre uno y el volumen total menos uno. El proveedor atiende el resto.']])
 addFields('rent',[
 ['fee','Honorario mensual sin IVA',156500,1e10,'Mediana del honorario calculado por contrato. Excluye el dinero del propietario.'],
 ['keep','Margen retenido (%)',60,100,'Supuesto de contribución después del servicio, antes de contratar.'],
 ...[11.27,7.64,0].map((x,i)=>['y'+(i+1),'Meses efectivos · año '+(i+1),x,12,'Meses promedio aportados en este año, entre 0 y 12. Incluya los contratos que ya terminaron con cero meses.'])])
 addFields('sale',[['saleprofit','Aporte por venta propia',0,1e11,'Valor adicional que conserva SuCasa por venta. El escenario inicial no anticipa ventas.']])
 addFields('activity',[
 ['rentn','Captaciones de arriendo',8,10000,'Por mes, con ficha validada y disponible.'],
 ['rc','Conversión arriendo (%)',25,100,'Proporción de captaciones que produce un arriendo adicional.'],
 ['salen','Captaciones de venta',0,10000,'Por mes, excluya las fichas mixtas ya registradas.'],
 ['sc','Conversión venta (%)',0,100,'Proporción que culmina en venta propia.'],
 ['due','Avisos nuevos exigibles',0,10000,'Total asignado del mes, incluidos los pendientes.'],
 ['timely','Instalados en plazo',0,10000,'Con fecha y evidencia de instalación.'],
 ['target','Meta operativa (%)',95,100,'Meta propuesta de puntualidad, independiente de los umbrales del perfil.']])
 addFields('cost',[
 ['fixed','Costo laboral fijo mensual',3000000,1e10,'Incluya cargas fijas. Ejemplo sin aprobación presupuestal.'],
 ['ops','Operación mensual adicional',200000,1e10,'Supuesto editable de campo. Incluya solo los desplazamientos adicionales del empleado. Sustituya por su presupuesto.'],
 ['burden','Cargas sobre variables (%)',52,100,'Supuesto sobre el incentivo y la compensación antes de cargas. Valide con Nómina.'],
 ['base','Base del primer arriendo',1600000,1e10,'Canon más administración sin IVA.'],
 ['rate','Incentivo primer arriendo (%)',2,100,'Solo si aplica al nuevo cargo. Cero lo desactiva.'],
 ['extra','Arriendos con pago adicional (%)',0,100,'Fracción de cierres con incentivo nuevo. Excluya el ya cubierto por otra partida.'],
 ])
 addFields('calendar',[
 ['year','Año inicial',year,2100,'Proyección desde enero de este año.'],
 ['lr','Demora arriendo (meses)',1,36,'Meses completos entre captación y comienzo del ingreso.'],
 ['ls','Demora venta (meses)',6,36,'Meses completos hasta el ingreso por la venta.']])
 addFields('aux',[

 ['ar','Resultado global avisos (%)',90,500,'Porcentaje de empresa usado en la escala.'],
 ['pre','Precaptaciones reconocidas',40,10000,'Registros del auxiliar validados en Comercial.'],
 ['pr','Resultado global precaptaciones (%)',100,500,'Porcentaje de empresa usado en la escala.']])
 const supportGroups=[]
 const panels={}
 for(const line of ['rent','sale']){
   const pane=panels[line]=add333(q('[data-support-editor]'),'div')
   pane.hidden=line==='sale'
   add333(pane,'h4',(line==='rent'?'Arriendos':'Ventas')+' · Metas mensuales y costos en COP')
   functions333.forEach(([name,guide],i)=>{
     const key='support_'+line+i
     supportGroups.push(key)
     const box=add333(pane,'details')
     const title=add333(box,'summary',(i===6?'':(i+1)+'. ')+name)
     const status=add333(title,'span')
     status.dataset.supportStatus=key
     add333(box,'p',guide)
     const grid=add333(box,'div')
     grid.className='grid333';grid.dataset.fields6=key
     addFields(key,[
       ['goal','Meta de gestiones',10000,'Cantidad de diligencias adicionales que asumirá el auxiliar cada mes.'],
       ['unit','Costo extra por gestión',1e9,'Solo gastos nuevos por gestión, incluso cuando no sustituya un servicio externo.'],
       ['count','Servicios externos evitados',10000,'Parte de la meta que reemplaza servicios pagados distintos de los retoques. No puede superar la meta.'],
       ['price','Tarifa evitada por servicio',1e9,'Costo unitario que dejará de facturarse. Si falta soporte, deje los servicios evitados en cero.']
     ].map(([id,label,max,tip])=>[key+'_'+id,label,0,max,tip]))
   })
 }
 for(const b of sim.querySelectorAll('[data-support-mode]'))b.onclick=()=>{
   for(const t of sim.querySelectorAll('[data-support-mode]')){
     t.setAttribute('aria-pressed',String(b===t))
     panels[t.dataset.supportMode].hidden=t!==b
   }
 }
 function showSupport(){
   const enabled=current==='aux'||current==='mixed'
   q('[data-support-note]').hidden=enabled
   q('[data-support-panel]').hidden=!enabled
   if(!enabled)return true
   const box=q('[data-support-totals]')
   box.replaceChildren()
   const support=support333(p)
   for(const key of supportGroups){
     const line=key.startsWith('support_rent')?'rent':'sale'
     const i=Number(key.slice(-1))
     const row=supportRow333(p,key)
     const status=q('[data-support-status="'+key+'"]')
     status.textContent=!row?' · Revisar datos':row.goal?' · '+row.goal+' gestiones · Neto '+cop333(row.net):' · Sin asignar'
     if(!row)signal(box,'wait',(line==='rent'?'Arriendos':'Ventas')+' · '+functions333[i][0]+'. Complete los campos. Los servicios evitados requieren tarifa positiva y no pueden superar la meta.')
   }
   if(!support)return false
   const {rent,sale}=support.lines
   tab333(box,[['Línea'],['Gasto evitado','Servicios sustituidos por tarifa.'],['Costo extra','Meta mensual por costo de cada gestión.'],['Aporte mensual','Gasto evitado menos costo extra. Un valor negativo aumenta el costo del cargo.']],
     [rent,sale,support].map((x,i)=>[['Arriendos','Ventas','Total'][i],cop333(x.saving),cop333(x.cost),cop333(x.net)]))
   return true
 }
 let scales=null,loading=false
 async function load(){
   if(scales||loading)return
   loading=true;retry.hidden=true
   try{
     const url=new URL(root.querySelector('[data-service]').dataset.service,location.href)
     url.search=new URLSearchParams({view:'origins',compare331:1,scales333:1,advisor:0,year:Math.min(year,new Date().getFullYear()),month:0})
     const res=await fetch(url,{cache:'no-store'})
     const data=await res.json()
     if(!res.ok||!data.avisos?.length||!data.precaptaciones?.length)throw Error()
     scales=data
   }catch{retry.hidden=false}
   loading=false;update()
 }
 retry.onclick=load
 const signal=(el,kind,msg)=>{add333(el,'p',msg).className='signal6 '+kind+'6'}
 const pct=n=>n.toLocaleString('es-CO',{maximumFractionDigits:2})+' %'
 const fmt=n=>n.toLocaleString('es-CO',{maximumFractionDigits:2})
 function update(){
   const [v,a,e,h,f]=out
   for(const el of out)el.replaceChildren()
   const k=selected()
   summary.replaceChildren()
   const validSupport=showSupport()
   const compare=q('[data-compare6]')
   compare.replaceChildren()
   if(readyCompare()){
     const rows=Object.entries(cases).map(([kind,name])=>{
       const input=kind===current||kind==='external'?p:{...p,...settings[kind]}
       const missing=kind!=='external'&&(['rentn','salen','rc','sc','ops','extra','rate','due','timely','target'].some(key=>input[key]==null)||input.timely>input.due||!input.target)
       const alt=missing?null:scenario333(kind,input,scales,p[profile.value+'Pay'])
       if(!alt)return [name,'Pendiente','—','—','—','—']
       return [name,cop333(alt.total),kind==='external'?'Base':fmt(alt.rent)+' / '+fmt(alt.sale),...[11,23,35].map(i=>cop333(alt.flow?.[i].net??0))]
     })
     tab333(compare,[['Alternativa'],['Costo neto mensual','Incluye servicio residual, cargo, incentivos y costo extra menos gastos evitados.'],['Arriendos / ventas','Cierres adicionales esperados al mes.'],['Saldo 12 meses'],['Saldo 24 meses'],['Saldo 36 meses']],rows)
   }else add333(compare,'p','Complete los parámetros comunes de valor, costo y demora.')
   function readyCompare(){
     return ['price','volume','fixed','burden','fee','keep','y1','y2','y3','lr','ls','year','saleprofit','base'].every(key=>p[key]!=null)&&p.fixed>0&&p.y1>=p.y2&&p.y2>=p.y3
   }
   const external=current==='external'
   q('[data-nav6]').hidden=external
   fields('split').hidden=current!=='mixed'
   const assigned=current==='aux'?p.volume:current==='mixed'?p.part:0
   if(p.volume==null||p.price==null||assigned==null||(current==='mixed'&&(assigned<=0||assigned>=p.volume))){
     signal(summary,'wait','Revise el volumen y la tarifa. El escenario combinado requiere al menos un retoque para cada responsable.');return
   }
   const baseline=p.volume*p.price, retained=(p.volume-assigned)*p.price
   add333(summary,'b',cases[current]+' · '+(p.volume-assigned)+' retoques externos y '+assigned+' internos')
   add333(summary,'p','Proveedor al mes '+cop333(retained)+' · Gasto externo sustituido '+cop333(baseline-retained)+'. El saldo de cada alternativa se mide frente al servicio actual.')
   if(external){
     add333(summary,'p','Solo servicio de fachada. Sin salario, compensación de empleado ni cierres adicionales atribuidos.')
     tab333(summary,[['Horizonte'],['Servicio externo'],['Costo adicional frente a hoy']],[12,24,36].map(n=>[n+' meses',cop333(baseline*n),cop333(0)]));return
   }
   const ready=(...groups)=>groups.every(g=>specs[g].every(([id])=>p[id]!=null))
   if(!ready('rent','sale')||p.y2>p.y1||p.y3>p.y2){
     out.forEach(el=>signal(el,'wait','Revise el valor económico. Los meses de cada año deben estar entre 0 y 12 y no aumentar.'));return
   }
   let months=0
   tab333(v,[['Horizonte'],['Meses acumulados'],['Honorarios'],['Aporte arriendo','Antes del incentivo de primer arriendo y del costo del cargo.'],['Aporte venta','Una operación en todo el horizonte.']], [p.y1,p.y2,p.y3].map((x,i)=>{
     months+=x
     return [(i+1)*12+' meses',fmt(months),cop333(p.fee*months),cop333(p.fee*months*p.keep/100),cop333(p.saleprofit)]
   }))
   signal(v,'wait',p.y3?'Margen y permanencia futura sujetos a validación.':'Año 3 sin aporte adicional por contrato. Use una estimación solo si puede sustentarla.')
   let pay=null
   if(k==='aux'){
     const x=aux333(scales,'avisos',p.ar,assigned),y=aux333(scales,'precaptaciones',p.pr,p.pre)
     if(scales?.config)add333(a,'p','Umbrales de Comercial · Avisos '+pct(scales.config.umbral_avisos*1)+' · Precaptaciones '+pct(scales.config.umbral_precaptaciones*1))
     if(x&&y){
       pay=x.total+y.total
       tab333(a,[['Actividad'],['Unidades'],['Cumplimiento','Resultado global dividido por el umbral.'],['Tarifa COP'],['Subtotal COP']],[
         ['Retoques',assigned,pct(x.compliance),fmt(x.rate),fmt(x.total)],
         ['Precaptaciones',p.pre,pct(y.compliance),fmt(y.rate),fmt(y.total)]])
       add333(a,'p','Compensación estimada mensual · $ '+fmt(pay)+' antes de cargas. La liquidación definitiva corresponde a Comercial.')
     }else signal(a,'wait','Complete las dos actividades con los resultados globales y las unidades. La escala debe estar disponible.')
   }else{
     const signId=k+(k==='cap'?8:7)
     if(p.due>0&&p.timely!=null&&p.timely<=p.due){
       const value=Number((100*p.timely/p.due).toFixed(2))
       const signInput=fields('weights').querySelector('[name=sim333_'+signId+']')
       signInput.value=value;signInput.readOnly=true
       p[signId]=value
     }else{
       const el=fields('weights').querySelector('[name=sim333_'+signId+']')
       if(el.readOnly){el.readOnly=false;el.value='';p[signId]=null}
     }
     if(ready('weights')){
       const score=profiles[k].reduce((s,[,w],i)=>s+p[k+i]*w/100,0)
       signal(a,score>=100?'ok':'loss','Cumplimiento ponderado de referencia · '+pct(score)+'. El pago se valida en Comercial.')
       pay=p[k+'Pay']
     }
   }
   if(ready('activity')&&p.timely<=p.due&&p.target>0){
     const goal=Math.ceil(p.due*p.target/100)
     signal(a,!p.due?'wait':p.timely>=goal?'ok':'loss',p.due?'Avisos en plazo · '+pct(100*p.timely/p.due)+' · Se requieren '+goal+' de '+p.due+'.':'Sin avisos exigibles.')
     add333(a,'p','Cierres mensuales esperados · Arriendos '+fmt(p.rentn*p.rc/100)+' · Ventas '+fmt(p.salen*p.sc/100)+'. Las fracciones representan promedios de varios meses.')
   }else{signal(a,'loss','Revise metas y actividad. Los avisos puntuales no pueden superar los exigibles.');pay=null}
   const pending=msg=>[e,h,f].forEach(el=>signal(el,'wait',msg))
   if(pay==null){signal(a,'wait','Falta confirmar la compensación del perfil. Use cero solo para simular sin incentivo por cumplimiento.');pending('Complete Productividad del captador para calcular el costo mensual.');return}
   if(!ready('cost')||!p.fixed){pending('Revise los costos y ahorros en Punto de equilibrio. El costo laboral fijo debe ser positivo.');return}
   if(!validSupport){pending('Revise las metas y costos en 3.3.3.6.5.');return}
   const r=scenario333(current,p,scales,pay)
   if(!r)return
   add333(summary,'p','Costo mensual neto con la actividad esperada '+cop333(r.total)+' · Variación frente al proveedor '+cop333(r.total-baseline)+'. Incluye los incentivos previstos una vez iniciados los cierres.')

   if(k==='aux'){
     if(r.support.cost||r.support.saving)add333(summary,'p','Funciones complementarias · Aporte mensual incluido '+cop333(r.support.net)+'.')
     if(!ready('calendar'))signal(f,'wait','Complete las demoras y el año en Recuperación de la inversión.')
     else{
       add333(f,'h4','¿Alcanza para cubrir el cargo frente al proveedor actual?')
       tab333(f,[['Plazo'],['Saldo sin apoyo','Resultado ordinario, incluidos los retoques.'],['Aporte de apoyo','Ahorro neto mensual por el plazo.'],['Saldo con apoyo','Mismo saldo que en Recuperación de la inversión.'],['Ahorro mensual faltante','Ahorro adicional constante requerido para cubrir el déficit en este plazo.']],
         [12,24,36].map(m=>{
           const net=r.flow[m-1].net,change=m*r.support.net
           return [m+' meses',cop333(net-change),cop333(change),cop333(net),cop333(Math.ceil(Math.max(0,-net)/m))]
         }))
       const saldo=r.flow[35].net
       signal(f,saldo<0?'loss':'ok',saldo<0?'Queda un déficit a 36 meses. Revise costos y servicios realmente sustituibles.':'El saldo a 36 meses cubre el cargo bajo estos supuestos. Valide la capacidad y los soportes.')
     }
   }
   const min=n=>n==null?'Sin aporte suficiente':fmt(n)
   add333(e,'p','Costo mensual adicional antes del primer arriendo '+cop333(r.fixed)+' · Incluye compensación de '+cop333(pay)+' antes de cargas. Incentivo adicional por arriendo, con cargas '+cop333(r.bonus)+'.')
   tab333(e,[['Línea'],['Cierres esperados'],['Aporte por cierre','Después del incentivo de primer arriendo.'],['Aporte de los cierres'],['Captaciones mínimas','Total por mes manteniendo la otra línea constante. No sume los dos mínimos.']],[
     ['Arriendos',fmt(r.rent),cop333(r.annual),cop333(r.rentNet),min(r.minRent)],
     ['Ventas',fmt(r.sale),cop333(p.saleprofit),cop333(r.saleNet),min(r.minSale)]])
   signal(e,r.net>=0?'ok':'loss',(r.net>=0?'Excedente':'Déficit')+' por grupo mensual tras su primer año · '+cop333(Math.abs(r.net)))
   if(!ready('calendar')){signal(h,'wait','Revise el año y las demoras de 0 a 36 meses.');return}
   const row=x=>[x.m,cop333(x.rents),cop333(x.sales),cop333(x.costs),cop333(x.net)]
   const headers=[['Mes'],['Arriendos','Aporte acumulado de todas las generaciones de contratos.'],['Ventas','Solo operaciones propias cerradas.'],['Costos','Un cargo más incentivos y operación, descontando ahorros.'],['Saldo acumulado']]
   tab333(h,[['Cierre'],...headers.slice(1),['Estado']],r.flow.filter(x=>x.m%12===0).map(x=>[x.m+' meses · '+(p.year+x.m/12-1),...row(x).slice(1),x.net>=0?'🟢 Cubierto':'🔴 Déficit']))
   signal(h,r.recovery?'ok':'loss',r.recovery?'Recuperación sostenida hasta el mes 36 desde el mes '+r.recovery+' · '+new Date(p.year,r.recovery-1,1).toLocaleDateString('es-CO',{month:'long',year:'numeric'}):'Sin recuperación sostenida en los 36 meses.')
   add333(h,'p','Captaciones de arriendo al mes para cubrir el costo acumulado, manteniendo las ventas esperadas · '+r.breakEven.map((n,i)=>(i+1)*12+' meses: '+min(n)).join(' · '))
   const details=add333(h,'details');add333(details,'summary','Ver acumulados mes a mes');tab333(details,headers,r.flow.map(row))
 }
 function choose(){
   const k=selected()
   q('[data-capprofiles6]').hidden=current!=='cap'
   q('[data-aux6]').hidden=k!=='aux';q('[data-weights6]').hidden=k==='aux'
   if(k==='aux'){if(view332==='econ-pilot')load()}
   else{
     addFields('weights',profiles[k].map(([label,w],i)=>[k+i,label+' · peso '+w+' %',100,500,label.startsWith('Avisos nuevos')?'Se calcula con los avisos en plazo sobre los exigibles. Si no hay exigibles, indique el porcentaje reconocido por Comercial.':undefined]))
     addFields('pay',[[k+'Pay','Compensación mensual bruta (COP)',null,1e10,'Ingrese el importe según el cumplimiento del escenario. Excluya cargas y el incentivo de primer arriendo si ya se calcula aparte.']])
   }
   update()
 }
 sim.oninput=ev=>{
   if(ev.target===profile||ev.target===scenario)return
   if(current==='cap'&&fields('activity').contains(ev.target)){
     p.capPay=p.promoPay=null
     if(current==='cap')fields('pay').querySelector('input').value=''
   }
   if(fields('weights').contains(ev.target)){
     fields('pay').querySelector('input').value=''
     p[profile.value+'Pay']=null
   }
   update()
 }
 const local=['activity','aux',...supportGroups].flatMap(g=>specs[g]).concat(specs.cost.filter(([key])=>['extra','ops','rate'].includes(key)))
 for(const values of Object.values(settings))for(const [key,,fallback] of local)values[key]??=fallback
 scenario.onchange=()=>{
   if(current!=='external')for(const [key] of local)settings[current][key]=p[key]
   current=scenario.value
   for(const section of sim.querySelectorAll('[data-stage6]'))section.hidden=current==='external'||section.dataset.stage6!==q('[data-step6][aria-pressed=true]').dataset.step6
   if(current==='external'){update();return}
   for(const [key,,fallback] of local){
     const el=q('[name=sim333_'+key+']')
     el.value=Object.hasOwn(settings[current],key)?settings[current][key]??'':fallback
     el.oninput()
   }
   choose()
 }
 profile.onchange=choose
 for(const b of sim.querySelectorAll('[data-step6]'))b.onclick=()=>{
   for(const t of sim.querySelectorAll('[data-step6]'))t.setAttribute('aria-pressed',String(b===t))
   for(const section of sim.querySelectorAll('[data-stage6]'))section.hidden=section.dataset.stage6!==b.dataset.step6
 }
 choose()
 return ()=>{if(current!=='external'&&selected()==='aux')load()}
}
const loadAux333=setup333()
