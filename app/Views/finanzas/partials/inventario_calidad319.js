function audit319(r){
 const present=v=>v!=null&&!['','—','sin dato','sin confirmar','sin barrio','sin tipo','sin identificar','null'].includes(String(v).trim().toLowerCase())
 const flags=[]
 if(!present(r.type))flags.push('Tipo')
 if(!present(r.zone))flags.push('Barrio')
 if(!present(r.stratum)||String(r.stratum)==='0')flags.push('Estrato o uso')
 if(!present(r.use))flags.push('Destinación')
 if(r.rent&&!(r.canon>0))flags.push('Canon')
 if(r.sale&&!(r.price>0))flags.push('Precio de venta')
 if(!(r.area>0))flags.push('Área total')
 else if(r.areaReview||+r.privateArea>+r.area)flags.push('Área por verificar')
 if(!present(r.furnished))flags.push('Amoblamiento')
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
 'Área total':'Metros cuadrados positivos para calcular el valor unitario.',
 'Área por verificar':'Área señalada para revisión o área privada superior a la total. Base con área positiva.',
 'Amoblamiento':'Distingue amoblado, parcial y sin amoblar. Sin confirmar no equivale a sin amoblar.',
 'Inicio de vitrina':'Antigüedad calculable, incluso si es de cero días.'
}
const extras319={privateArea:'Área privada',rooms:'Habitaciones',route:'Ruta',validated:'Fecha de validación',stale:'Fecha de edición',admin:'Administración',administracion_incluida:'Administración incluida',parqueaderos:'Parqueaderos',banos:'Baños',piso:'Piso',ascensor:'Ascensor',vista:'Vista',estado_fisico:'Estado físico',anio_construccion:'Año de construcción',fotos_vigentes:'Fotos vigentes',frente_m:'Frente',altura_m:'Altura',acceso_carga:'Acceso de carga',potencia_kva:'Potencia eléctrica'}
let line319='',page319='2',data319=[]
const filters319=['type','zone','stratum']
function base319(r,k){
 if(k==='Canon'||k==='Administración'||k==='Administración incluida')return r.rent
 if(k==='Precio de venta')return r.sale
 return k!=='Área por verificar'||r.area>0
}
function clear319(){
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
    const v=r[key]??r.features?.[key]
    if(base319(r,title)&&(v==null||String(v).trim()===''||(key==='privateArea'&&!(v>0))))absent.push(title)
   }
   return {...r,flags:audit319(r),absent,code:strategy.codesByRef?.[r.ref]}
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
 const extras=Object.values(extras319).filter(k=>data319.some(r=>base319(r,k)))
 issue.replaceChildren(new Option('Cualquier incidencia básica',''))
 for(const k of [...fields,...extras])issue.add(new Option(k,k))
 if([...issue.options].some(o=>o.value===saved))issue.value=saved
 const pct=(a,b)=>b?(100*a/b).toLocaleString('es-CO',{maximumFractionDigits:1})+' %':'—'
 const pending=rows.filter(r=>r.flags.length).length
 status.textContent=rows.length?fmt(rows.length)+' fichas · '+(rows.length-pending)+' sin incidencias básicas ('+pct(rows.length-pending,rows.length)+') · '+pending+' por revisar.':data319.length?'Sin coincidencias para estos filtros.':'Sin inventario verificable para este corte.'
 if(!rows.length)return
 const table=node318('table'),head=table.createTHead().insertRow(),body=table.createTBody()
 const add=values=>{const tr=body.insertRow();for(const v of values)tr.insertCell().append(v??'—')}
 function drill(k,n){
  if(!n)return '0'
  const b=node318('button',fmt(n));b.type='button';b.className='link319';b.title='Ver fichas · '+k
  b.onclick=()=>{page319='4';issue.value=k;if($('code319'))$('code319').value='';draw319()}
  return b
 }
 const titles=detail?['Código','Tipo','Barrio','Estrato o uso','Área m²','Dato por revisar']:coverage?['Campo','Base','Con dato¹','Por revisar','Cobertura','Interpretación']:['Primera incidencia','Fichas','% del grupo','Qué significa']
 for(const title of titles)head.append(node318('th',title))
 if(detail){
  const code=$('code319')?.value.trim().replace(/^#/,'')||'',k=issue.value
  const list=rows.filter(r=>(!code||String(r.code)===code)&&(k?r.flags.includes(k)||r.absent.includes(k):r.flags.length)).sort((a,b)=>b.flags.length-a.flags.length||Number(a.code)-Number(b.code))
  status.textContent+=' Selección de detalle · '+list.length+' fichas.'
  for(const r of list)add([r.code?'#'+r.code:'—',r.type,r.zone,r.stratum,r.area>0?fmt(+r.area):'—',[...r.flags,...(r.absent.includes(k)?[k+' sin dato']:[])].join(' · ')])
  if(!list.length)return
 }else if(coverage){
  box.append(node318('p','¹ Se verifica presencia y consistencia básica. Los campos complementarios solo informan cobertura. Pueden no aplicar o estar pendientes de la API. Pulse un faltante para ver los códigos.'))
  for(const k of [...fields,...extras]){
   const base=rows.filter(r=>base319(r,k)),n=base.filter(r=>r.flags.includes(k)||r.absent.includes(k)).length
   add([k,base.length,base.length-n,drill(k,n),pct(base.length-n,base.length),core319[k]||'Complementario · presencia del campo'])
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
for(const b of $('nav319').children)b.onclick=()=>{page319=b.dataset.q;draw319()}
for(const k of [...filters319,'issue'])$(k+'319').onchange=draw319
if($('code319'))$('code319').oninput=draw319
$('reset319').onclick=()=>{clear319();draw319()}
