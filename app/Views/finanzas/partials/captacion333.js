// Todas las entradas son simulaciones en memoria. El mayor solo sirve de control.
function costRow333(n,x){
 const sum=(...a)=>a.some(v=>v==null)?null:a.reduce((s,v)=>s+v,0)
 const ratio=(a,b)=>a!=null&&b>0?a/b:null
 const l1=sum(x.other,x.transport,x.bonus),total=sum(l1,x.l2,x.l3,x.l4)
 const contribution=x.fee==null||total==null?null:x.fee-total
 return {...x,n,l1,total,contribution,unit:ratio(l1,n),perDeal:ratio(total,x.deals),
   efficiency:ratio(x.deals,total/1e6),margin:ratio(contribution,x.fee),roi:ratio(contribution,total)}
}
function pilot333(p){
 const factor=1+p.burden/100
 const fixed=p.fixed+p.ops
 const bonus=p.base*p.rate/100
 function line(k,n){
   const deals=Math.floor(n*p[k+'conversion']/100)
   const commission=k==='rent'?Math.round(deals*bonus):0
   const awards=n*p[k+'pay']+p[k+'installed']*p.sign
   const variable=(commission+awards)*factor-commission*p.replaced/100
   const receipts=deals*p[k+'profit']
   return {n,deals,commission,awards,variable,net:receipts-variable,
     required:Math.ceil(p[k+'due']*p.target/100),timely:p[k+'timely']}
 }
 const rent=line('rent',p.rentn),sale=line('sale',p.salen)
 const minimum=(k,other)=>{
   if(other.net+line(k,0).net>=fixed)return 0
   const unit=p[k+'profit']-(k==='rent'?bonus*(factor-p.replaced/100):0)
   if(unit*p[k+'conversion']/100<=factor*p[k+'pay'])return null
   // Buscar el primer entero viable incluso si los cierres producen saltos.
   for(let n=1;n<=10000;n++)if(line(k,n).net+other.net>=fixed)return n
   return Infinity
 }
 return {rent,sale,net:rent.net+sale.net-fixed,total:fixed+rent.variable+sale.variable,
   minRent:minimum('rent',sale),minSale:minimum('sale',rent)}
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
function render333(){
 if(!view332.startsWith('econ-'))return
 const page=view332.slice(5)
 for(const el of all('[data-econ333]'))el.hidden=el.dataset.econ333!==page
 const history=find333('history')
 history.hidden=['guide','pilot'].includes(page)
 if(history.hidden)return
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
 const controls=find333('controls-view')
 controls.replaceChildren()
 const labels={'51955505':'Taxis y buses · incluye el 2 % informado','51951505':'Publicidad','51051805':'Comisiones de personal','51950505':'Corretaje externo','41559501':'Comisión de administración','41559503':'Comisión de venta'}
 const codes=Object.keys(labels).filter(k=>control[k])
 if(codes.length)tab333(controls,[['Cuenta'],['Concepto'],['Real consolidado · COP','Sin reparto automático por línea o por fuente. Un corte incompleto queda pendiente.']],codes.map(k=>[k,labels[k],control[k].amount==null?'Pendiente · meses '+control[k].missing.join(', '):cop333(control[k].amount)]))
 else add333(controls,'p','Saldos de empresa pendientes o restringidos a Gerencia.')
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
   add333(report,'p','Real · fichas publicadas. Estimado · costos, cierres, ingresos y ratios ingresados en Estructura de costos. Pendiente · falta soporte. El estado de una ficha no prueba un cierre propio.')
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
 const data={},box=find333('scenario'),out=find333('answer'),enable=find333('enable')
 inputs333(find333('fixed'),[
   ['fixed','Costo laboral fijo mensual con cargas'],['ops','Transporte y operación adicionales al mes'],
   ['burden','Cargas sobre incentivos (%)',null,100],['sign','Pago por instalación verificada (COP)'],
   ['target','Meta de instalación en plazo (%)',95,100],['rate','Primer arriendo (%)',2,100],
   ['base','Canon más administración sin IVA'],['replaced','% del incentivo que sustituye pago existente',0,100]
 ],data)
 for(const k of ['rent','sale']){
   inputs333(econ333.querySelector('[data-pilot-line333='+k+']'),[
     ['n','Captaciones nuevas cotizables',null,10000],['pay','Pago por captación validada'],
     ['conversion',k==='rent'?'Conversión a primer arriendo (%)':'Conversión a venta propia (%)',null,100],
     ['profit','Contribución por cierre adicional (COP)'],
     ['due','Avisos exigibles del mes',null,10000],['installed','De esos, instalaciones verificadas',null,10000],
     ['timely','De esas, instalaciones en plazo',null,10000]
   ],data,k)
 }
 function update(){
   box.hidden=!enable.checked
   if(box.hidden)return
   out.replaceChildren()
   const missing=Object.values(data).filter(x=>x==null).length
   for(const k of ['rent','sale']){
     const d=data[k+'due'],i=data[k+'installed'],t=data[k+'timely']
     if((d!=null&&i>d)||(i!=null&&t>i)){out.textContent='Revise los avisos. Los instalados no pueden superar los exigibles y los puntuales no pueden superar los instalados.';return}
     if(d!=null&&data.target!=null){
       const target=Math.ceil(d*data.target/100)
       add333(out,'p',(k==='rent'?'Arriendo':'Venta')+' · '+(d?target+' de '+d+' avisos deben quedar en plazo. '+(t==null?'':t>=target?'Meta alcanzada.':'Brecha de '+(target-t)+' avisos.'):'Sin avisos exigibles.'))
     }
   }
   if(missing){add333(out,'p','Complete los '+missing+' campos pendientes. Use cero solo cuando esté confirmado o la línea no participe. Los pagos son COP por evento.');return}
   if(!data.fixed||!data.target){add333(out,'p','Indique un costo laboral positivo y una meta de puntualidad mayor que cero.');return}
   const r=pilot333(data)
   const fmt=n=>n===null?'Sin margen suficiente':n===Infinity?'Más de 10.000':n
   add333(out,'b','Estimación mensual · Costo incremental '+cop333(r.total)+' · '+(r.net<0?'Faltante ':'Excedente ')+cop333(Math.abs(r.net)))
   tab333(out,[['Línea'],['Cierres estimados','Se redondea hacia abajo la cantidad de captaciones por la conversión.'],['Captación y avisos'],['Incentivo bruto'],['Costo variable incremental','Incluye cargas y descuenta el pago sustituido.'],['Mínimo de fichas','Total mensual necesario en esta línea si la otra cumple el volumen previsto. No sume ambos mínimos.']],['rent','sale'].map(k=>{
     const v=r[k]
     return [k==='rent'?'Arriendo':'Venta',v.deals,cop333(v.awards),cop333(v.commission),cop333(v.variable),fmt(k==='rent'?r.minRent:r.minSale)]
   }))
   const timely=['rent','sale'].every(k=>r[k].timely>=r[k].required)
   add333(out,'p',r.net<0?'El aporte adicional no cubre el cargo.':!timely?'El costo está cubierto, pero falta puntualidad en fachada.':!data.rentdue&&!data.saledue?'Costo cubierto. Falta evaluar una carga real de avisos.':'Se cubren ambos criterios del escenario. Valide la capacidad en campo antes de contratar.')
   add333(out,'small','Los mínimos son alternativas. No se suman. El cargo se paga una sola vez. La simulación supone que cada cierre de arriendo es elegible y que los avisos verificados se pagan incluso si son tardíos.')
 }
 enable.onchange=box.oninput=update;update()
}
setup333()
