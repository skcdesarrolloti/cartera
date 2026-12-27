const rulesQuality316=[
 ['Disponibilidad',25,'Confirmación del propietario, autorización de promoción y condiciones para cotizar y visitar.'],
 ['Precio sustentado',25,''],
 ['Ficha verificable',20,'Barrio, tipo, uso, estrato cuando aplica, área comprobada, amoblamiento y atributos esenciales del tipo.'],
 ['Demanda o estrategia',15,'Al menos dos búsquedas únicas compatibles en los 90 días previos por línea, zona, tipo y presupuesto, o piloto estratégico aprobado antes de captar.'],
 ['Material de promoción',15,'Fotos actuales y representativas, descripción coherente y datos de publicación completos.']
]
const targetsQuality316=typeof document==="undefined"?{arriendo:85,venta:80}:JSON.parse(document.getElementById('stock-quality316').dataset.goals)
function scoreQuality316(values){
 const pending=rulesQuality316.filter((r,i)=>!['yes','no'].includes(values[i])).length
 const points=rulesQuality316.reduce((s,r,i)=>s+(values[i]==='yes'?r[1]:0),0)
 return {points,pending,pass:!pending&&points>=85}
}
function monthQuality316(base,passed,line){
 if(!Number.isSafeInteger(base)||base<0||!Number.isSafeInteger(passed)||passed<0||passed>base)return 'Ingrese dos cantidades enteras. Las aprobadas no pueden superar el total.'
 if(!base)return 'Sin base para calcular el indicador.'
 const required=Math.ceil(base*Math.round(targetsQuality316[line]*100)/10000)
 return (100*passed/base).toLocaleString('es-CO',{maximumFractionDigits:2})+' % · Mínimo '+required+' aprobadas · '+(passed>=required?'Cumple':(required-passed===1?'Falta ':'Faltan ')+(required-passed)+' para la meta mensual')+'. Simulación sin guardar.'
}
function drawQuality316(){
 const all=line31==='all',target=$('targetQuality316')
 target.replaceChildren()
 for(const op of all?['arriendo','venta']:[line31]){
  const title=document.createElement('strong')
  title.textContent=lineNames31[op]+' · Meta mínima '+targetsQuality316[op]+' % de captaciones aprobadas'
  const text=document.createElement('p')
  text.append(title,document.createTextNode(op==='arriendo'?' · Revisar canon y administración por separado.':' · Validar precio de venta y condiciones de negociación.'))
  target.append(text)
 }
 $('simQuality316').hidden=all
 if(all)return
 $('opQuality316').textContent=lineNames31[line31]
 const body=$('rulesQuality316')
 if(body.dataset.line===line31)return
 const base=$('baseQuality316'),passed=$('passQuality316'),month=$('monthQuality316')
 base.value=passed.value=''
 month.textContent='Incluya en el total las captaciones pendientes de evaluación.'
 base.oninput=passed.oninput=()=>{month.textContent=monthQuality316(base.valueAsNumber,passed.valueAsNumber,line31)}
 body.dataset.line=line31
 body.replaceChildren()
 const selects=[]
 function update(){
  const {pending,points,pass}=scoreQuality316(selects.map(s=>s.value))
  $('resultQuality316').textContent=points+' / 100 puntos comprobados · '+(pending?'Evaluación pendiente ('+pending+' de 5 sin verificar)':pass?'Cumple el umbral comercial':'Revisar antes de promover')+'.'
 }
 for(const [i,[label,weight,rule]] of rulesQuality316.entries()){
  const tr=body.insertRow(),desc=tr.insertCell()
  desc.textContent=label
  const help=tr.insertCell()
  help.style.cssText='white-space:normal;min-width:210px'
  help.textContent=rule||(line31==='arriendo'?'Canon mensual sin administración':'Precio pedido de venta')+' por m² hasta 15 % sobre la mediana de cinco o más comparables del 3.1.5. Con muestra insuficiente o prima superior, exigir soporte alternativo revisado y aprobado.'
  tr.insertCell().textContent=weight
  const select=document.createElement('select')
  select.setAttribute('aria-label',label+' · evaluación')
  for(const [v,name] of [['','Pendiente'],['yes','Cumple'],['no','No cumple']])select.add(new Option(name,v))
  select.onchange=update
  tr.insertCell().append(select)
  selects.push(select)
 }
 $('clearQuality316').onclick=()=>{for(const s of selects)s.value='';update()}
 update()
}
