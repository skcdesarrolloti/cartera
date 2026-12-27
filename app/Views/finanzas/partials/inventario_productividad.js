function stats316(rows,key){
 const values=rows.map(r=>r[key]).filter(Number.isFinite)
 return {n:values.length,total:values.reduce((a,b)=>a+b,0),yes:values.filter(x=>x>0).length}
}
function goal316(s){
 return s.n>=30?Math.min(100,Math.ceil(100*s.yes/s.n+5)):null
}
const cases316=[
 ['Por verificar','Conciliar registros'],
 ['1. Sin consultas ni cotizaciones','Mercadeo y Oferta'],
 ['2. Cotización sin consulta','Mercadeo'],
 ['3. Consulta sin cotización','Comercial y Oferta'],
 ['4. Consulta y cotización sin visita','Oferta y Comercial'],
 ['5. Visita sin negocio vinculado','Comercial'],
 ['6. Con negocio conciliado','Todas las áreas']
]
const bands316=['0–30','31–90','91–180','Más de 180','Sin plazo']
function band316(days){
 return !Number.isFinite(days)||days<0?4:days<=30?0:days<=90?1:days<=180?2:3
}
function situation316(r){
 if(r.closed>0)return 6
 if(r.visits>0)return 5
 if(r.queries===0&&r.quotes===0)return 1
 if(r.queries===0&&r.quotes>0)return 2
 if(r.queries>0&&r.quotes===0)return 3
 if(r.queries>0&&r.quotes>0&&r.visits===0)return 4
 return 0
}
function matrix316(rows){
 const totals=Array(5).fill(0)
 const grid=cases316.map(()=>Array(5).fill(0))
 for(const r of rows){
  const b=band316(r.vitrine)
  grid[situation316(r)][b]++
  totals[b]++
 }
 return [...[1,2,3,4,5,6,0].map(i=>[cases316[i][0],grid[i].reduce((a,b)=>a+b,0),...grid[i],cases316[i][1]]),['Total',rows.length,...totals,'']]
}
let part316=new URLSearchParams(location.search).get('part316')==='silent'?'silent':'summary'
let priority316=0
const measures316={queries:'Consultas (tareas)',quotes:'Cotizaciones',visits:'Visitas',contracts:'Contratos vinculados',closed:'Negocios conciliados'}
function draw316(){
 const p=strategy.productivity,box=$('results316'),scope=$('scope316'),all=line31==='all',goal=part316==='goals'
 box.replaceChildren()
 const silent=part316==='silent'
 $('stateLabel316').hidden=silent
 const ready316=!!p?.rows&&p.end===strategy.referenceDate&&catalog.length>0
 $('leadLabel316').replaceChildren()
 $('method316').hidden=$('leadLabel316').hidden=!silent||!ready316
 const cases=part316==='cases',cross=cases||part316==='detail'
 $('guide316').hidden=$('caseLabel316').hidden=$('bandLabel316').hidden=!cross
 const ref=new URL($('ref316').href)
 ref.searchParams.set('line',line31==='venta'?'venta':'arriendo')
 ref.searchParams.set('line31',line31)
 $('ref316').href=ref.href
 $('ref316').hidden=!!p?.rows&&p.from==='2026-01-01'&&p.end>='2026-12-01'
 const quality=part316==='quality'
 $('body316').hidden=false
 $('quality316').hidden=!quality
 $('filters316').hidden=goal||quality||!p?.rows
 for(const b of $('nav316').querySelectorAll('button')){
  if(b.dataset.part316==='silent')b.textContent=p?.rows?'Diagnóstico 1–7 · Sin consultas ni cotizaciones':'Diagnóstico 1–7 · Consolidado 2026'
  b.hidden=!p?.rows&&!['quality','silent'].includes(b.dataset.part316)
  b.setAttribute('aria-pressed',String(b.dataset.part316===part316))
 }
 scope.textContent='Sin corte de productividad. Consulte el histórico 2026 para planear 2027.'
 if(quality){
  scope.textContent=lineNames31[line31]+' · Criterios de ingreso y metas propuestas para 2027'
  drawQuality316()
  return
 }
 if(!p?.rows)return
 $('mode316').disabled=all
 if(all&&!$('mode316').querySelector('[value="all"]'))$('mode316').add(new Option('Todas sin duplicar','all'))
 if(all)$('mode316').value='all'
 else $('mode316').querySelector('[value="all"]')?.remove()
 const mixed=!all&&$('mode316').value==='mixed'
 const base=p.rows.filter(r=>all||r.mode===(mixed?'mixta':line31))
 for(const k of ['type','zone'])options(k+'316',[...new Set(base.map(r=>r[k]))].sort((a,b)=>a.localeCompare(b,'es')))
 const code=$('code316')?.value.trim().replace(/^#/,'')||'',state=$('state316').value
 const ops=all?['arriendo','venta']:[line31]
 let rows=base.filter(r=>(!code||r.code===code)&&(silent||!state||r.active===(state==='on'))&&['type','zone'].every(k=>!$(k+'316').value||$(k+'316').value===r[k])).map(r=>{
  const lines=r.mode==='mixta'&&(cross||silent)?['arriendo','venta']:ops.filter(k=>r.mode===k)
  const count=lines.reduce((s,k)=>s+(r.deals[k]||0),0)
  return {...r,closed:count|| (lines.every(k=>p.summary[k]?.complete)?0:null)}
 })
 if(cross){
  const which=$('case316').value,band=$('band316').value
  rows=rows.filter(r=>(!which||situation316(r)===Number(which))&&(!band||band316(r.vitrine)===Number(band)))
 }
 scope.textContent=lineNames31[line31]+' · '+p.from+' a '+p.end+' · '+p.rows.filter(r=>r.mode==='mixta').length+' mixtos con actividad compartida. '+(p.conflicts?p.conflicts+' fichas contradictorias excluidas.':'')
 const note=t=>{const para=document.createElement('p');para.textContent=t;box.append(para)}
 const num=n=>n==null?'—':n.toLocaleString('es-CO',{maximumFractionDigits:2})
 const pct=(n,d)=>d?num(100*n/d)+' %':'—'
 function table(headers,lines){
  const wrap=document.createElement('div'),t=document.createElement('table')
  wrap.className='scroll';wrap.append(t);box.append(wrap)
  for(const [i,values] of [headers,...lines].entries()){
   const tr=t.insertRow()
   for(const value of values){const cell=document.createElement(i?'td':'th');cell.textContent=value??'—';tr.append(cell)}
  }
 }
 if(silent){
  if(p.end!==strategy.referenceDate||!catalog.length){note('Seleccione el corte actual para cruzar habilitación, precio y exposición.');return}
  silent316(rows,p,table,note)
  return
 }
 if(goal){
  note('Propuesta anual por línea sobre fichas exclusivas, sin aplicar los filtros del detalle. Elevar cinco puntos porcentuales la proporción con actividad, hasta 100 %. Se requieren al menos 30 fichas medibles, cobertura mínima del 90 % y el corte anual de referencia de 2026. Revisar al cierre. Los registros faltantes no equivalen a cero.')
  const annual=p.from==='2026-01-01'&&p.end>='2026-12-01'&&p.end<'2027'
  for(const op of ops){
   const cohort=p.rows.filter(r=>r.mode===op)
   note(lineNames31[op]+' · '+cohort.length+' fichas exclusivas. El objetivo de negocios se controla en 1.1.')
   if(!annual){note('Consulte todo el año 2026 para ver el cálculo de referencia.');continue}
   table(['Fichas con al menos una actividad','Con registro / medibles','Cobertura del dato','Base','Meta 2027'],['queries','quotes','visits'].map(k=>{
    const s=stats316(cohort,k),target=s.n>=cohort.length*.9?goal316(s):null
    return [measures316[k],s.yes+' / '+s.n,pct(s.n,cohort.length),pct(s.yes,s.n),target==null?'Medir primero ≥ 90 %':target+' %']
   }))
  }
  return
 }
 note(rows.length+' fichas seleccionadas de '+base.length+(mixed&&cross?' · Las tareas, cotizaciones, visitas y contratos corresponden al inmueble completo. El cruce de situaciones considera los negocios de ambas líneas.':''))
 if(!rows.length){note('Sin coincidencias. Revise también la modalidad mixta o el consolidado.');return}
 if(cases){
  note('Cada ficha se cuenta una vez. Consulte el consolidado para incluir los mixtos sin duplicarlos. Los tramos corresponden a días en vitrina.')
  table(['Situación','Fichas',...bands316,'Revisión inicial'],matrix316(rows))
  const open=rows.filter(r=>r.active&&r.vitrine>180)
  note(open.length+' disponibles con más de 180 días · '+open.filter(r=>[1,2].includes(situation316(r))).length+' en situaciones 1 y 2 · '+open.filter(r=>[3,4,5].includes(situation316(r))).length+' en 3 a 5 · '+open.filter(r=>situation316(r)===6).length+' con negocio vinculado · '+open.filter(r=>!situation316(r)).length+' por verificar.')
  if(ops.some(op=>!p.summary[op]?.complete))note('Conciliación de negocios incompleta. La situación 6 cuenta únicamente fichas vinculadas. Un cero indica que no hay vínculos confirmados en la selección.')
  note(rows.filter(r=>r.visits==null).length+' fichas sin dato de visitas. En 1 a 3 se clasifica solo la actividad conocida. Si un negocio sigue sin conciliar, no se interpreta como pérdida.')
  return
 }
 if(part316==='summary'){
  table(['Actividad','Total observado','Fichas medibles','Con actividad','Sin actividad','Sin dato','Por ficha medible','% con actividad'],Object.entries(measures316).map(([k,label])=>{
   const s=stats316(rows,k),partial=k==='closed'&&s.n<rows.length
   return [label,s.n?s.total:null,s.n,s.n?s.yes:null,s.n?s.n-s.yes:null,rows.length-s.n,!partial&&s.n?num(s.total/s.n):null,partial?null:pct(s.yes,s.n)]
  }))
  note('Negocios de toda la línea, sin filtros de ficha. Los conteos parciales muestran solo los vínculos comprobados.')
  for(const op of ops){
   const s=p.summary[op]
   note(lineNames31[op]+' · '+(s?s.total+' negocios en el detalle válido'+(s.reconciled?'':' (reporte parcial)')+' · '+s.matched+' vinculados a estas publicaciones, incluidos mixtos · '+(s.total-s.matched)+' sin vínculo en esta base.'+(s.excluded?' Pendientes o ajenos a SKC, sin sumar: '+s.excluded+'.':''):'Reporte pendiente.'))
  }
 }else{
  rows.sort((a,b)=>(b.vitrine??-1)-(a.vitrine??-1)||(b.queries??-1)-(a.queries??-1)||(b.quotes??-1)-(a.quotes??-1))
  table(['Código','Situación','Vitrina (días)','Estado','Revisión inicial','Tipo','Barrio','Modalidad','Tareas','Cotizaciones','Visitas','Negocios','Contratos','Días publicados','Período de promoción'],rows.map(r=>[r.code?'#'+r.code:'—',cases316[situation316(r)][0],r.vitrine,r.active?'Disponible':'Otra publicación',cases316[situation316(r)][1],r.type,r.zone,r.mode,r.queries,r.quotes,r.visits,r.closed,r.contracts,r.days,r.period]))
 }
}
for(const i of [1,2,3,4,5,6,0])$('case316').add(new Option(cases316[i][0],String(i)))
bands316.forEach((v,i)=>$('band316').add(new Option(v,String(i))))
for(const b of $('nav316').querySelectorAll('button'))b.onclick=()=>{
 if(b.dataset.part316==='silent'&&!strategy.productivity?.rows){const u=new URL($('ref316').href);u.searchParams.set('part316','silent');u.searchParams.set('line31','all');location.assign(u);return}
 part316=b.dataset.part316
 const url=new URL(location.href)
 if(part316==='silent')url.searchParams.set('part316','silent')
 else url.searchParams.delete('part316')
 history.replaceState(history.state,'',url)
 draw316()
}
$('filters316').onchange=draw316
if($('code316'))$('code316').oninput=()=>{if(part316!=='silent')part316='detail';draw316()}
$('reset316').onclick=()=>{priority316=0;for(const s of $('filters316').querySelectorAll('select'))s.selectedIndex=0;if($('code316'))$('code316').value='';draw316()}
$('prior316').ontoggle=()=>{if(part31==='6')select31(false)}

function lead316(x){
 if(x.expired)return 'Vigencia'
 if(x.high)return 'Precio'
 if(!x.ready)return 'Confirmar estado'
 if(x.badRate)return 'Producto · datos'
 if(x.media)return 'Promoción'
 if(x.physical)return 'Producto · condiciones'
 if(x.demand)return 'Promoción'
 if(x.weak)return 'Captación'
 return 'Por verificar'
}
function silent316(rows,p,table,note){
 const lines=['arriendo','venta'],groups={}
 for(const op of lines)groups[op]=inventoryLine(catalog,op).map(r=>profileReview315(r,op,strategy.publicNow||{}))
 const items=rows.filter(r=>r.active&&r.vitrine>180&&situation316(r)===1).map(r=>{
  const checks=[]
  for(const op of lines){
   const unit=groups[op].find(x=>x.ref===r.stockRef)
   if(!unit)continue
   const market=p.rows.filter(x=>x.mode===op&&x.stockRef!==r.stockRef&&x.type===r.type&&x.zone===r.zone&&Number.isFinite(x.queries))
   const peers=unit.key?groups[op].filter(x=>x.ref!==unit.ref&&x.status==='on'&&x.key===unit.key&&x.area>=unit.area*.8&&x.area<=unit.area*1.2):[]
   const median=peers.length>=5?center314(peers.map(x=>x.rate)):null
   const diff=median?(unit.rate/median-1)*100:null
   checks.push({op,unit,peers:peers.length,diff,similar:peers.filter(x=>x.queries>0).length,n:market.length,hits:market.filter(x=>x.queries>0).length})
  }
  const u=checks[0]?.unit,photos=u?.features?.fotos_vigentes
  const photo=photos===true||photos===1?'Sí':photos===false||photos===0?'No':'—'
  const signals={
   expired:checks.some(c=>c.unit.state==='vencido'),ready:checks.some(c=>c.unit.status==='on'),
   high:checks.some(c=>c.diff>15+1e-9),measured:checks.some(c=>c.diff!==null),
   badRate:checks.some(c=>!c.unit.rate),media:photo==='No'||u?.exposure?.portales===0,
   physical:checks.some(c=>c.similar>=2),demand:checks.some(c=>c.hits>=2),
   weak:checks.length>0&&checks.every(c=>c.n>=5&&c.hits===0)
  }
  const format=fn=>checks.map(c=>(c.op==='venta'?'V ':'A ')+fn(c)).join(' / ')||'—'
  return {...r,...signals,lead:lead316(signals),photo,ports:u?.exposure?.portales,stars:u?.exposure?.destacados,
    level:u?.stratum,area:u?.area,rate:format(c=>c.unit.rate?money(Math.round(c.unit.rate)):'—'),
    label:format(c=>c.unit.label),market:format(c=>c.hits+' de '+c.n),
    similar:format(c=>c.similar+' de '+c.peers),diff:format(c=>c.diff===null?'—':c.diff.toFixed(1)+' %')}
 }).sort((a,b)=>b.vitrine-a.vitrine)
 const labels=['Vigencia','Precio','Producto · datos','Producto · condiciones','Promoción','Captación','Confirmar estado','Por verificar']
 const count=fn=>items.filter(fn).length
 const sections=[
  ['¿Dónde está realmente el problema?',labels,'Cada ficha aparece una sola vez según lo primero que conviene revisar. Son señales de diagnóstico, no causas demostradas. Selecciona Consolidado para ver las tres modalidades.'],
  ['Actualización del inventario',['Vigencia'],'La validación venció. Verificar con el propietario disponibilidad, importe y condiciones antes de reactivar.'],
  ['Precio',['Precio'],'El m² supera la referencia en más de 15 %. Revisar primero área, importe y atributos diferenciales. El control previo de Consultores también revisa valores bajos.'],
  ['Producto y datos físicos',['Producto · datos','Producto · condiciones'],'Faltan datos para calcular el m² o hay interés en inmuebles similares. Contrastar uso, área, dotación y estado.'],
  ['Promoción',['Promoción'],'Revisar material y portales. Otras fichas del segmento pueden tener actividad sin que esta la reciba.'],
  ['Estrategia de captación',['Captación'],'El segmento tiene al menos cinco fichas exclusivas sin consultas. Contrastar demanda externa antes de ampliar inventario.'],
  ['Información insuficiente',['Confirmar estado','Por verificar'],'Conciliar estado, disponibilidad y evidencia faltante antes de asignar una causa.']
 ]
 const nav=$('leadLabel316')
 nav.replaceChildren()
 sections.forEach(([name],i)=>{
  const b=document.createElement('button')
  b.type='button';b.textContent=(i+1)+'. '+name;b.setAttribute('aria-pressed',String(priority316===i))
  b.onclick=()=>{priority316=i;draw316()};nav.append(b)
 })
 const [name,keys,guide]=sections[priority316]
 const selected=items.filter(x=>keys.includes(x.lead))
 note((priority316+1)+'. '+name+' · '+selected.length+' fichas con más de 180 días en vitrina. '+guide)
 if(!priority316){
  const modes=line31==='all'?['arriendo','venta','mixta']:[...new Set(rows.map(r=>r.mode))]
  const groups=sections.slice(1).map(([name,keys],i)=>[(i+2)+'. '+name,keys])
  table(['Prioridad',...modes.map(m=>m==='mixta'?'Mixtos':lineNames31[m]),'Total'],[...groups,['Total',labels]].map(([name,keys])=>[name,...modes.map(m=>count(x=>x.mode===m&&keys.includes(x.lead))),count(x=>keys.includes(x.lead))]))
 }
 if(!selected.length)return
 if(!priority316)note('Señales antes de priorizar · '+count(x=>x.measured)+' con base de precio · '+count(x=>x.high)+' por encima del umbral · '+count(x=>x.weak)+' en segmentos sin consultas · '+count(x=>x.demand)+' con interés en otras fichas · '+count(x=>x.photo==='—')+' sin información de fotos.')
 note('Detalle de '+selected.length+' fichas. A = arriendo, V = venta. Interés muestra fichas con consultas sobre el total del barrio y tipo. Similares restringe la comparación a perfiles cotizables equivalentes.')
 table(['Código','Revisar primero','Días','Modalidad','Barrio','Tipo','Estado','Interés','Similares','Diferencia m²','COP/m²','Portales','Destacados','Fotos vigentes','Estrato o uso','Área m²'],selected.map(x=>[x.code?'#'+x.code:'—',x.lead,x.vitrine,x.mode,x.zone,x.type,x.label,x.market,x.similar,x.diff,x.rate,x.ports,x.stars,x.photo,x.level,x.area]))
}
