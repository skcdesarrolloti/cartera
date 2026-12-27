function stats316(rows,key){
 const values=rows.map(r=>r[key]).filter(Number.isFinite)
 return {n:values.length,total:values.reduce((a,b)=>a+b,0),yes:values.filter(x=>x>0).length}
}
function goal316(s){
 return s.n>=30?Math.min(100,Math.ceil(100*s.yes/s.n+5)):null
}
let part316='summary'
const measures316={queries:'Consultas (tareas)',quotes:'Cotizaciones',visits:'Visitas',contracts:'Contratos vinculados',closed:'Negocios conciliados'}
function draw316(){
 const p=strategy.productivity,box=$('results316'),scope=$('scope316'),all=line31==='all',goal=part316==='goals'
 box.replaceChildren()
 const ref=new URL($('ref316').href)
 ref.searchParams.set('line',line31==='venta'?'venta':'arriendo')
 ref.searchParams.set('line31',line31)
 $('ref316').href=ref.href
 $('ref316').hidden=!!p?.rows&&p.from==='2026-01-01'&&p.end>='2026-12-01'
 $('body316').hidden=!p?.rows
 scope.textContent='Sin corte de productividad. Consulte el histórico 2026 para planear 2027.'
 if(!p?.rows)return
 for(const b of $('nav316').querySelectorAll('button'))b.setAttribute('aria-pressed',String(b.dataset.part316===part316))
 $('filters316').hidden=goal
 $('mode316').disabled=all
 if(all&&!$('mode316').querySelector('[value="all"]'))$('mode316').add(new Option('Todas sin duplicar','all'))
 if(all)$('mode316').value='all'
 else $('mode316').querySelector('[value="all"]')?.remove()
 const mixed=!all&&$('mode316').value==='mixed'
 const base=p.rows.filter(r=>all||r.mode===(mixed?'mixta':line31))
 for(const k of ['type','zone'])options(k+'316',[...new Set(base.map(r=>r[k]))].sort((a,b)=>a.localeCompare(b,'es')))
 const code=$('code316')?.value.trim().replace(/^#/,'')||'',state=$('state316').value
 const ops=all?['arriendo','venta']:[line31]
 const rows=base.filter(r=>(!code||r.code===code)&&(!state||r.active===(state==='on'))&&['type','zone'].every(k=>!$(k+'316').value||$(k+'316').value===r[k])).map(r=>{
  const lines=ops.filter(k=>r.mode===k||r.mode==='mixta')
  const count=lines.reduce((s,k)=>s+(r.deals[k]||0),0)
  return {...r,closed:count|| (lines.every(k=>p.summary[k]?.complete)?0:null)}
 })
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
 note(rows.length+' fichas seleccionadas de '+base.length+(mixed?' · Las tareas, cotizaciones, visitas y contratos corresponden al inmueble completo.':''))
 if(!rows.length){note('Sin coincidencias. Revise también la modalidad mixta o el consolidado.');return}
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
  rows.sort((a,b)=>(b.queries??-1)-(a.queries??-1)||(b.quotes??-1)-(a.quotes??-1))
  table(['Código','Tipo','Barrio','Modalidad','Tareas','Cotizaciones','Visitas','Negocios','Contratos','Días publicados','Período de promoción'],rows.map(r=>[r.code?'#'+r.code:'—',r.type,r.zone,r.mode,r.queries,r.quotes,r.visits,r.closed,r.contracts,r.days,r.period]))
 }
}
for(const b of $('nav316').querySelectorAll('button'))b.onclick=()=>{part316=b.dataset.part316;draw316()}
$('filters316').onchange=draw316
if($('code316'))$('code316').oninput=()=>{part316='detail';draw316()}
$('reset316').onclick=()=>{for(const s of $('filters316').querySelectorAll('select'))s.selectedIndex=0;if($('code316'))$('code316').value='';draw316()}
$('prior316').ontoggle=()=>{if(part31==='6')select31(false)}
