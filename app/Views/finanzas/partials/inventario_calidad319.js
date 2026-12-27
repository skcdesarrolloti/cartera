function profile319(r){
 const type=String(r.type).trim().toLowerCase()
 const lot=type==='lote',home=['apartamento','apartaestudio','casa','casa lote','finca'].includes(type)&&r.use!=='Comercio'
 const land=lot||['casa lote','finca'].includes(type)
 const extra=[]
 if(!lot)extra.push('Baños','Parqueaderos')
 if(home||type==='hotel')extra.push('Habitaciones')
 if(['apartamento','apartaestudio','oficina','consultorio'].includes(type))extra.push('Piso','Ascensor')
 if(lot||type==='local'||type==='bodega')extra.push('Frente')
 if(type==='bodega')extra.push('Altura','Acceso de carga')
 if(r.rent&&r.admin>0)extra.push('Administración incluida')
 if(land)extra.push('Terreno ofrecido')
 return {lot,home,land,extra}
}
function area319(r){
 return profile319(r).lot?(r.land>0?r.land:null):r.area
}
function raw319(r,key){
 const map={'Tipo':'type','Barrio':'zone','Estrato o uso':'stratum','Destinación':'use','Canon':'canon','Precio de venta':'price','Inicio de vitrina':'age','Área total':'area','Amoblamiento':'furnished','Lote sin superficie':'land'}
 const prop=map[key]||Object.keys(extras319).find(k=>extras319[k]===key)
 return r[prop]??r.features?.[prop]
}
function state319(r,key){
 if(!base319(r,key))return 'No aplica'
 if(key==='Área por verificar')return r.flags.includes(key)?'Por verificar':'Con dato'
 if(key==='Lote sin superficie'&&!r.flags.includes(key))return 'Con dato'
 const v=raw319(r,key)
 if(v==null||['','—','sin dato','sin confirmar','sin barrio','sin tipo','sin identificar','null','no aplica'].includes(String(v).trim().toLowerCase()))return 'Sin dato'
 if(r.flags.includes(key)||r.absent.includes(key))return 'Inválido'
 return 'Con dato'
}
function missing319(r,key){
 if(key==='Terreno ofrecido')return !(r.land>0)
 const v=raw319(r,key)
 if(v==null||['','—','sin confirmar','sin dato','no aplica','null'].includes(String(v).trim().toLowerCase()))return true
 if(['Altura','Frente','Habitaciones','Baños','Parqueaderos','Área privada','Administración','Fecha de edición','Potencia eléctrica','Año de construcción'].includes(key)&&(!Number.isFinite(+v)||typeof v==='boolean'))return true
 if(['Administración','Fecha de edición','Potencia eléctrica'].includes(key))return +v<0
 if(['Frente','Altura','Área privada','Año de construcción'].includes(key))return !(+v>0)
 if(['Habitaciones','Baños','Parqueaderos'].includes(key))return !Number.isInteger(+v)||+v<0
 return false
}
function audit319(r){
 const present=v=>v!=null&&!['','—','sin dato','sin confirmar','sin barrio','sin tipo','sin identificar','null'].includes(String(v).trim().toLowerCase())
 const flags=[]
 if(!present(r.type))flags.push('Tipo')
 if(!present(r.zone))flags.push('Barrio')
 if(!present(r.stratum)||String(r.stratum)==='0')flags.push('Estrato o uso')
 if(!present(r.use))flags.push('Destinación')
 if(r.rent&&!(r.canon>0))flags.push('Canon')
 if(r.sale&&!(r.price>0))flags.push('Precio de venta')
 if(profile319(r).lot){if(!(r.land>0)&&!(r.area>0))flags.push('Lote sin superficie')}
 else if(!(r.area>0))flags.push('Área total')
 else if(r.areaReview||+r.privateArea>+r.area)flags.push('Área por verificar')
 if(profile319(r).home&&!present(r.furnished))flags.push('Amoblamiento')
 if(!Number.isFinite(r.age))flags.push('Inicio de vitrina')
 return flags
}
const core319={
 'Tipo':'Identifica la clase de inmueble para construir grupos comparables.',
 'Barrio':'Permite ubicar la oferta. El texto registrado no acredita una coincidencia en el mapa.',
 'Estrato o uso':'Incluye categorías comerciales y rurales. No exige estrato residencial a un local.',
 'Destinación':'Distingue vivienda y comercio para segmentar.',
 'Canon':'Canon mensual positivo en fichas habilitadas para arriendo.',
 'Precio de venta':'Precio positivo en fichas habilitadas para venta.',
 'Lote sin superficie':'Sin terreno validado ni superficie positiva de referencia. El área construida no sustituye al terreno.',
 'Área total':'Metros cuadrados positivos para calcular el valor unitario.',
 'Área por verificar':'Área señalada para revisión o área privada superior a la total. Base con área positiva.',
 'Amoblamiento':'Distingue amoblado, parcial y sin amoblar. Sin confirmar no equivale a sin amoblar.',
 'Inicio de vitrina':'Antigüedad calculable, incluso si es de cero días.'
}
const extras319={land:'Terreno ofrecido',privateArea:'Área privada',rooms:'Habitaciones',route:'Ruta',validated:'Fecha de validación',stale:'Fecha de edición',admin:'Administración',administracion_incluida:'Administración incluida',parqueaderos:'Parqueaderos',banos:'Baños',piso:'Piso',ascensor:'Ascensor',vista:'Vista',estado_fisico:'Estado físico',anio_construccion:'Año de construcción',fotos_vigentes:'Fotos vigentes',frente_m:'Frente',altura_m:'Altura',acceso_carga:'Acceso de carga',potencia_kva:'Potencia eléctrica'}
let line319='',page319='2',data319=[],detailState319=''
const filters319=['type','zone','stratum']
function base319(r,k){
 if(k==='Lote sin superficie')return profile319(r).lot
 if(k==='Terreno ofrecido')return profile319(r).land
 if(k==='Amoblamiento')return profile319(r).home
 if(profile319(r).lot&&['Área total','Área por verificar','Área privada','Habitaciones','Parqueaderos','Baños','Piso','Ascensor'].includes(k))return false
 if(['Habitaciones','Piso','Ascensor','Altura','Frente','Acceso de carga','Administración incluida'].includes(k))return profile319(r).extra.includes(k)
 if(k==='Canon'||k==='Administración')return r.rent
 if(k==='Precio de venta')return r.sale
 return k!=='Área por verificar'||r.area>0
}
function clear319(){
 detailState319=''
 for(const k of filters319)$(k+'319').value=''
 $('issue319').value=''
 if($('code319'))$('code319').value=''
}
function open319(){
 if(line319!==line31){
  line319=line31
  const preview=mixConfig31.preview,cut=preview?mixConfig31.date:mixConfig31.cut
  $('cut319').textContent=lineNames31[line31]+' · '+(preview?'Referencia de planeación al '+cut+' · Sin cierre de 2027':cut?'Inventario al '+cut:'Sin corte disponible')
  data319=inventoryLine((preview?planningStock:catalog)||[],line31).map(r=>{
   const absent=[]
   for(const [key,title] of Object.entries(extras319)){
    if(base319(r,title)&&missing319(r,title))absent.push(title)
   }
   const flags=audit319(r)
   const matrix=[...flags.filter(k=>k!=='Lote sin superficie'),...profile319(r).extra.filter(k=>missing319(r,k))]
   return {...r,flags,matrix,absent,code:strategy.codesByRef?.[r.ref]}
  })
  for(const k of filters319){
   const select=$(k+'319')
   select.replaceChildren(new Option('Todos',''))
   for(const v of [...new Set(data319.map(r=>String(r[k]??'Sin dato')))].sort((a,b)=>a.localeCompare(b,'es',{numeric:true})))select.add(new Option(v,v))
  }
  clear319()
 }
 draw319()
}
function draw319(){
 const guide=page319==='1',detail=page319==='4',coverage=page319==='3'
 for(const b of $('nav319').children)b.setAttribute('aria-pressed',String(b.dataset.q===page319))
 $('guide319').hidden=!guide;$('query319').hidden=guide
 $('filter319').hidden=!detail
 if($('search319'))$('search319').hidden=!detail
 if(guide)return
 const rows=data319.filter(r=>filters319.every(k=>!$(k+'319').value||String(r[k]??'Sin dato')===$(k+'319').value))
 const box=$('results319'),status=$('status319'),issue=$('issue319'),saved=issue.value
 box.replaceChildren()
 const fields=Object.keys(core319).filter(k=>data319.some(r=>base319(r,k)))
 const extras=Object.values(extras319).filter(k=>line31!=='venta'||!['Administración','Administración incluida'].includes(k))
 issue.replaceChildren(new Option('Cualquier incidencia básica',''),new Option('Pendientes de la matriz','matrix'))
 for(const k of [...fields,...extras])issue.add(new Option(k,k))
 if([...issue.options].some(o=>o.value===saved))issue.value=saved
 const pct=(a,b)=>b?(100*a/b).toLocaleString('es-CO',{maximumFractionDigits:1})+' %':'—'
 const pending=rows.filter(r=>r.flags.length).length
 status.textContent=rows.length?fmt(rows.length)+' fichas · '+(rows.length-pending)+' sin incidencias básicas ('+pct(rows.length-pending,rows.length)+') · '+pending+' por revisar.':data319.length?'Sin coincidencias para estos filtros.':'Sin inventario verificable para este corte.'
 if(!rows.length)return
 const table=node318('table'),head=table.createTHead().insertRow(),body=table.createTBody()
 const add=values=>{const tr=body.insertRow();for(const v of values)tr.insertCell().append(v??'—')}
 function drill(k,n,state=''){
  if(!n)return '0'
  const b=node318('button',fmt(n));b.type='button';b.className='link319';b.title='Ver fichas · '+k
  b.onclick=()=>{page319='4';issue.value=k;detailState319=state;if($('code319'))$('code319').value='';draw319()}
  return b
 }
 if(page319==='5')return matrix319(rows,box,status,table,head,add)
 const titles=detail?['Código','Tipo','Barrio','Estrato o uso','Área m²','Dato por revisar']:coverage?['Campo','Aplica','Con dato¹','Sin dato','Inválido','Por verificar','No aplica','Cobertura','Interpretación']:['Primera incidencia','Fichas','% del grupo','Qué significa']
 for(const title of titles)head.append(node318('th',title))
 if(detail){
  const code=$('code319')?.value.trim().replace(/^#/,'')||'',k=issue.value
  const list=rows.filter(r=>(!detailState319||state319(r,k)===detailState319)&&(!code||String(r.code)===code)&&(k==='matrix'?r.matrix.length:k?r.flags.includes(k)||r.absent.includes(k):r.flags.length)).sort((a,b)=>b.flags.length-a.flags.length||Number(a.code)-Number(b.code))
  status.textContent+=(detailState319?' '+detailState319+' · ':' Selección de detalle · ')+list.length+' fichas.'
  for(const r of list)add([r.code?'#'+r.code:'—',r.type,r.zone,r.stratum,area319(r)>0?fmt(+area319(r)):'—',(k==='matrix'?r.matrix:[...r.flags,...(r.absent.includes(k)?[k]:[])]).map(field=>field+' ('+state319(r,field)+')').join(' · ')])
  if(!list.length)return
 }else if(coverage){
  box.append(node318('p','¹ Sin dato indica que falta información verificable en la fuente o la API. Inválido indica un valor incompatible con la regla. Por verificar exige revisión. No aplica queda fuera del porcentaje. Pulse una incidencia para consultar los códigos.'))
  for(const k of [...fields,...extras]){
   const counts={}
   for(const r of rows){const state=state319(r,k);counts[state]=(counts[state]||0)+1}
   const na=counts['No aplica']||0,n=rows.length-na,good=counts['Con dato']||0
   const label=({'Lote sin superficie':'Superficie registrada del lote','Área por verificar':'Consistencia del área','Terreno ofrecido':'Terreno ofrecido validado'})[k]||k
   add([label,n,good,...['Sin dato','Inválido','Por verificar'].map(label=>drill(k,counts[label]||0,label)),na,pct(good,n),k==='Lote sin superficie'?'Una superficie positiva de referencia no basta para calcular el m² del lote.':core319[k]||(k==='Terreno ofrecido'?'Lotes, casas lote y fincas. Solo se acepta la superficie validada de la porción ofrecida.':'Complementario · presencia del campo')])
  }
 }else{
  box.append(node318('p','Cada ficha cuenta una vez. En Cobertura por campo puede consultar todos los faltantes.'))
  for(const k of fields){
   const n=rows.filter(r=>r.flags[0]===k).length
   if(n)add([k,fmt(n),pct(n,rows.length),core319[k]])
  }
  add(['Sin incidencias básicas',fmt(rows.length-pending),pct(rows.length-pending,rows.length),'No acredita disponibilidad ni exactitud documental.'])
 }
 const scroll=node318('div');scroll.className='scroll';scroll.append(table);box.append(scroll)
}
for(const b of $('nav319').children)b.onclick=()=>{detailState319='';page319=b.dataset.q;draw319()}
for(const k of [...filters319,'issue'])$(k+'319').onchange=()=>{detailState319='';draw319()}
if($('code319'))$('code319').oninput=draw319
$('reset319').onclick=()=>{clear319();draw319()}

function matrix319(rows,box,status,table,head,add){
 const required=['Tipo','Barrio','Estrato o uso','Destinación','Inicio de vitrina']
 const unique=a=>[...new Set(a)]
 const basic=r=>[...required,...(r.rent?['Canon']:[]),...(r.sale?['Precio de venta']:[]),...(!profile319(r).lot?['Área total']:[]),...(profile319(r).home?['Amoblamiento']:[])]
 const measure=(r,k)=>k==='Área total'?r.area>0&&!r.areaReview&&!(+r.privateArea>+r.area):core319[k]?!r.flags.includes(k):!missing319(r,k)
 const allKeys=r=>[...basic(r),...profile319(r).extra]
 const available=new Set(data319.flatMap(r=>allKeys(r).filter(k=>measure(r,k))))
 const classify=r=>r.matrix
 const missing=rows.filter(r=>classify(r).length)
 status.textContent=rows.length+' fichas · '+(rows.length-missing.length)+' con todos los datos de la matriz · '+missing.length+' pendientes de verificación.'
 box.append(node318('p','Obligatorios comunes · '+required.join(', ')+'. Los mixtos requieren los importes de cada línea habilitada. Si se cobra administración en arriendo, se debe indicar si está incluida.'))
 const help=node318('details')
 help.append(node318('summary','¿Cómo interpreto la matriz?'),node318('p','Reglas propuestas para análisis. Sin cobertura significa que ninguna ficha aplicable de la línea aporta el campo. No demuestra un error del consultor. Un cero explícito en baños o parqueaderos sí cuenta. En lotes se requiere el terreno de la porción ofrecida y su precio correspondiente. La columna de pendientes cuenta cada ficha una vez, aunque falten varios datos. Pulse el número para consultar los códigos.'))
 box.append(help)
 for(const t of ['Tipo','Fichas','Importe','Otros obligatorios','Pendientes','Sin cobertura en la línea'])head.append(node318('th',t))
 for(const type of unique(rows.map(r=>r.type)).sort()){
  const group=rows.filter(r=>r.type===type)
  const keys=unique(group.flatMap(allKeys))
  const extra=keys.filter(k=>![...required,'Canon','Precio de venta','Administración incluida'].includes(k))
  const pending=group.filter(r=>classify(r).length)
  let button='0'
  if(pending.length){
   button=node318('button',pending.length);button.type='button';button.className='link319'
   button.title='Ver pendientes de '+type
   button.onclick=()=>{
    $('type319').value=type
    if($('code319'))$('code319').value=''
    $('issue319').value='matrix'
    detailState319='';page319='4';draw319()
   }
  }
  add([type,group.length,keys.filter(k=>['Canon','Precio de venta'].includes(k)).join(' / '),extra.join(' · '),button,keys.filter(k=>!available.has(k)).join(' · ')||'—'])
 }
 const scroll=node318('div');scroll.className='scroll matrix319';scroll.append(table);box.append(scroll)
}
