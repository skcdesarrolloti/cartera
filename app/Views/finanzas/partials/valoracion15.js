const el=id=>document.getElementById(id)
const fmt=(x,u='')=>x==null?'—':(u==='$'?'$ ':'')+x.toLocaleString('es-CO',{maximumFractionDigits:2})+(u==='%'?' %':'')
const table=(headers,body)=>'<div class="scroll"><table><thead><tr>'+headers.map(h=>'<th>'+h+'</th>').join('')+'</tr></thead><tbody>'+body.map(r=>'<tr>'+r.map(v=>'<td>'+v+'</td>').join('')+'</tr>').join('')+'</tbody></table></div>'
let data={},busy=false,started=false
const sum=a=>a.reduce((s,x)=>s+x,0)
const range=(m,acc)=>acc?Array.from({length:m},(_,i)=>i+1):[m]
function score(m,acc){
 const span=range(m,acc)
 return rows[m].map((r,i)=>{
  const series=span.map(n=>rows[n][i])
  const provisional=series.some(x=>x.provisional)
  const pct=r.unit==='%'
  const target=series.every(x=>x.target>0)?(pct?r.target:sum(series.map(x=>x.target))):null
  let actual=null,base='',reason=''
  if(m>cut)reason='Por cerrar'
  else if(pct){
   const pairs=span.map(n=>data.photos?.[n]?.[i]||(rows[n][i].base?rows[n][i].base.split(' de ').map(Number):null)).filter(Boolean)
   if(pairs.length===span.length){
    const a=sum(pairs.map(x=>x[0])),b=sum(pairs.map(x=>x[1]))
    actual=100*a/b
    base=a+' de '+b
   }else reason=(!acc&&data.issues?.[m]?.[i])||pairs.length+' de '+span.length+' cierres con base'
  }else if(series.every(x=>x.actual!=null))actual=sum(series.map(x=>x.actual))
  else reason=series.find(x=>x.actual==null)?.status||'Sin base completa'
  if(!reason&&provisional)reason='Por aprobar'
  if(!reason&&!target)reason='Sin meta'
  const rate=reason?null:100*actual/target
  return {...r,base,target,actual,provisional,reason,rate,points:rate==null?null:r.weight*Math.min(1,rate/100)}
 })
}
function total(list){
 const valid=list.filter(r=>r.points!=null)
 return valid.length?fmt(sum(valid.map(r=>r.points)))+' de '+sum(valid.map(r=>r.weight))+' puntos evaluables':'Sin puntaje'
}
function cells(r){
 const label=r.rate==null?r.reason:(r.rate>=100?'Cumple':r.rate>=amber15?'En riesgo':'Intervenir')+' · '+fmt(r.rate,'%')
 const color=r.rate==null?'':r.rate>=100?'ok16':r.rate>=amber15?'warn16':'bad16'
 const detail=r.points==null?'':'<br><small>'+fmt(r.points)+' pts · '+(r.actual>r.target?'Supera por ':'Faltan ')+fmt(Math.abs(r.target-r.actual),r.unit==='%'?'':r.unit)+(r.unit==='%'?' pp':'')+'</small>'
 return [fmt(r.target,r.unit)+(r.provisional?' *':''),fmt(r.actual,r.unit)+(r.base?'<br><small>'+r.base+'</small>':''),'<strong class="gr-pill '+color+'">'+label+'</strong>'+detail]
}
function render15(){
 const m=Number(el('month15').value),a=score(m,false),b=score(m,true)
 const missing=['Revisar cortes y equipo de retoques','Verificar autorizaciones y cortes de avisos','Conciliar tickets del equipo','Acreditar origen en Mercadeo y validar meta','Aprobar meta y vincular cada publicación','Conciliar asignaciones y presupuesto','Conciliar colocaciones con Comercial']
 const actions=['Reprogramar retoques vencidos','Revisar instalaciones solicitadas por el propietario','Resolver tickets vencidos','Verificar fuente y calificación','Vincular la ficha con su origen','Revisar asignaciones con Comercial','Revisar cierres y canon con Comercial']
 const gaps=a.map((r,i)=>r.points==null&&m<=cut?missing[i]:null).filter(Boolean)
 el('score15').innerHTML='<p><b>'+months[m]+' · '+total(a)+'</b> &nbsp; Acumulado desde enero · '+total(b)+'</p>'+
 (gaps.length?'<div class="growth-alerts"><b>Evaluación parcial · '+gaps.length+' de '+a.length+' indicadores sin puntaje mensual</b><p>Los puntos pendientes no son incumplimientos. Revise las causas en la tabla antes de evaluar al equipo.</p></div>':'')+
 table(['Indicador','Peso','Meta mes','Real mes','Cumpl. mes','Meta acum.','Real acum.','Cumpl. acum.'],a.map((r,i)=>[r.name+(r.rate==null&&m<=cut?'<br><small>'+missing[i]+'</small>':(r.rate!=null&&r.rate<100||b[i].rate!=null&&b[i].rate<100)?'<br><small>'+actions[i]+'</small>':''),r.weight,...cells(r),...cells(b[i])]))+
 (b.some(r=>r.provisional)?'<p>* Propuesta pendiente de aprobación. La meta de tareas usa el año anterior cuando falta presupuesto.</p>':'')
 const history=range(m,true).map(n=>score(n,false))
 el('track15').innerHTML=table(['Indicador','Meses cumplidos','Meses evaluables','Constancia'],a.map((r,i)=>{
  const v=history.map(h=>h[i].rate).filter(x=>x!=null),hit=v.filter(x=>x>=100).length
  return [r.name,hit,v.length,v.length?fmt(100*hit/v.length,'%'):'—']
 })) + table(['Mes','Puntaje mensual','Puntaje acumulado','Metas logradas / evaluables'],history.map((list,i)=>[months[i+1],total(list),total(score(i+1,true)),list.filter(x=>x.rate>=100).length+' / '+list.filter(x=>x.rate!=null).length]))
 if(data.issues)el('track15').innerHTML+='<h4>Respaldo de cada cierre · casos cumplidos de evaluados</h4>'+table(['Mes',...a.slice(0,3).map(r=>r.name)],history.map((list,i)=>[months[i+1],...list.slice(0,3).map(r=>r.base||r.reason)]))
 const owner=data.owners?.[el('line15').value]
 function ratio(k,acc){
  if(m>cut)return 'Por cerrar'
  const span=range(m,acc),v=span.map(n=>owner?.[n]).filter(Boolean)
  if(v.length!==span.length)return v.length+' de '+span.length+' meses con datos'
  const n=sum(v.map(x=>x.oportunidades)),p=sum(v.map(x=>x[k]))
  return n?p+' de '+n+' · '+fmt(100*p/n,'%'):'Sin oportunidades'
 }
 const note=data.notes?.[el('line15').value]
 if(note){el('quality15').textContent=note+' Los resultados quedan pendientes de validación.';return}
 el('quality15').innerHTML=table(['Sobre oportunidades creadas',months[m],'Acumulado desde enero','Qué revisar'],[['calificadas','Calificadas','Necesidad y datos de contacto'],['captadas','Con captación','Seguimiento y propuesta al propietario'],['publicadas','Con publicación','Disponibilidad y calidad de la ficha']].map(([k,name,help])=>[name,ratio(k,false),ratio(k,true),help]))
}
async function load15(){
 if(busy||started)return
 started=true
 render15()
 const state=el('state15')
 if(!cut||!allowed){state.textContent=cut?'Histórico ampliado restringido.':'Vigencia sin meses cerrados. Solo se muestran metas.';return}
 busy=true
 el('retry15').hidden=true
 try{
  const retry=data.retryKeys||[]
  for(let i=0;i<30;i++){
   state.textContent='Consultando cierres y oportunidades… Paso '+(i+1)
   const response=await (window.marketFetch||fetch)(location.pathname+'?view=markets&score15=1&year='+year+(retry.length?'&retry15='+encodeURIComponent(retry.join(',')):''),{cache:'no-store'})
   if(!response.ok)throw Error()
   const d=await response.json()
   if(d.step)continue
   if(!d.photos||!d.owners)throw Error()
   if(retry.length){
    for(let j=1;j<=cut;j++)for(let k=0;k<3;k++){
     if(!retry.includes((k===2?'tickets':'avisos')+j)){
      d.photos[j][k]=data.photos[j][k]
      d.issues[j][k]=data.issues[j][k]
     }
    }
    for(const line of ['arriendo','venta'])if(!retry.includes(line)){
     d.owners[line]=data.owners[line]
     if(data.notes[line])d.notes[line]=data.notes[line]
     else delete d.notes[line]
    }
   }
   data=d
   const pending=d.retryKeys?.length||0
   el('retry15').hidden=!pending
   state.textContent='Último mes cerrado · '+months[cut]+(pending?' · Fuentes sin respuesta válida ('+pending+'). Reintente solo las pendientes.':'. Los datos faltantes se indican en cada fila.')
   render15()
   return
  }
  throw Error()
 }catch{
  state.textContent='Histórico incompleto. Se conservan los datos disponibles.'
  el('retry15').hidden=false
 }finally{busy=false}
}
el('retry15').onclick=()=>{started=false;load15()}
el('month15').onchange=el('line15').onchange=render15
el('gestion-metas').addEventListener('show15',load15)
