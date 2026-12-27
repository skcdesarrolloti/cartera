function progress314(units,live,line,segment){
 const key=line==='arriendo'?'canon':'price'
 const rows=units.filter(r=>r.use===segment[0]&&r.furnished===segment[1]&&live[r.ref]&&quote31(live[r.ref],line)[0]==='on'&&(line==='arriendo'?r.rent:r.sale)&&r[key]>0)
 const amounts=rows.map(r=>Number(r[key]))
 const prices=sampleStats31(rows.map(r=>({rate:r.area>0&&!r.areaReview?r[key]/r.area:null})))
 return {n:rows.length,valid:prices.n,values:[rows.length?amounts.reduce((a,b)=>a+b,0)/rows.length:null,sampleStats31(amounts.map(rate=>({rate}))).median,prices.median,prices.cv]}
}
const valueForms314=[...inventory31.querySelectorAll('form[data-value314]')]
let overview314=params31.get('valueView')==='compare'?'compare':'plan'
function draw314(){
 const host=$('result314'),key=$('segment314').value
 host.replaceChildren()
 const current=valueInfo314.cut?.startsWith('2027-')&&strategy.referenceDate===valueInfo314.cut&&!!strategy.publicNow
 for(const form of valueForms314){
  const line=form.dataset.value314
  if(line31!=='all'&&line!==line31)continue
  const [n,valid,...base]=valueInfo314.base[line][key]
  const goals=[...form.querySelectorAll('[data-key314="'+key+'"]')]
  const changed=goals.some(e=>e.value!==e.defaultValue)
  const progress=current?progress314(catalog,strategy.publicNow,line,valueInfo314.segments[key]):null
  const title=document.createElement('h4'),table=document.createElement('table'),box=document.createElement('div')
  title.textContent=form.querySelector('[data-status314]').textContent+' · '+n+' importes · '+valid+' con área válida'+(changed?' · Simulación sin guardar':'')
  box.className='scroll';box.append(table);host.append(title,box)
  const row=table.createTHead().insertRow()
  const headers=['Indicador','27 dic 2026','Meta dic 2027',...(progress?['Corte '+valueInfo314.cut]:[]),'Cambio propuesto']
  for(const text of headers){
    const th=document.createElement('th');th.textContent=text;row.append(th)
  }
  const body=table.createTBody()
  base.forEach((val,i)=>{
    const cv=i===3
    const show=v=>v==null?'—':cv?v.toLocaleString('es-CO',{maximumFractionDigits:1})+' %':money(Math.round(v))
    const target=valueInfo314.readable&&goals[i]?.validity.valid?goals[i].valueAsNumber:null
    const delta=target==null?null:cv?target-val:100*(target/val-1)
    const gap=delta==null?'—':Math.abs(delta)<.05?'Mantener':(delta>0?'+':'')+delta.toLocaleString('es-CO',{maximumFractionDigits:1})+(cv?' pp':' %')
    const cells=[valueInfo314.metrics[i],show(val),(cv&&target!=null?'≤ ':'')+show(target),...(progress?[show(progress.values[i])]:[]),gap]
    const tr=body.insertRow()
    cells.forEach((text,j)=>{const td=tr.insertCell();td.textContent=text;if(j===2)td.className='future314'})
  })
  const notes=[]
  if(!valueInfo314.readable)notes.push('Metas pendientes de lectura.')
  if(valid<10)notes.push('En observación. Faltan '+(10-valid)+' casos con área válida para revisar una primera meta.')
  else if(valid<20)notes.push('Muestra pequeña. Meta exploratoria.')
  if(base[3]>=100)notes.push('Dispersión alta. Separe locales, oficinas y bodegas en el detalle antes de recomendar precios.')
  if(line==='arriendo'&&key==='home')notes.push('El #32302 aporta su canon al promedio y la mediana. Su área está en revisión.')
  if(progress)notes.push('Avance de 2027 · '+progress.n+' importes, '+progress.valid+' con área válida.'+(progress.valid<10?' Muestra insuficiente para evaluar cumplimiento.':''))
  if(notes.length){const p=document.createElement('p');p.textContent=notes.join(' ');host.append(p)}
 }
 const hint=document.createElement('small')
 hint.textContent='pp = puntos porcentuales. El CV se calcula sobre los importes por m².'+(!current?' Sin corte cotizable de 2027 para la selección. La referencia permanece fija.':'')
 host.append(hint)
}
function valuePanel314(){
 for(const form of valueForms314)form.hidden=form.dataset.value314!==line31
 $('both314').hidden=line31!=='all'
 if(part31!=='4')return
 const grouped=overview314==='compare',plan=overview314==='plan'
 $('plan314').setAttribute('aria-pressed',String(plan))
 $('cross314').setAttribute('aria-pressed',String(grouped))
 $('comps314').hidden=!grouped
 $('detail314').setAttribute('aria-pressed',String(!overview314))
 $('analysis314').hidden=!plan
 $('list314').hidden=overview314
 if(overview314){
  for(const id of ['filterbox','tabs','balance','summary'])$(id).hidden=true
  if(grouped)drawComps314();else draw314()
 }
}
$('segment314').onchange=draw314
function switch314(value){
 overview314=value
 const u=new URL(location.href)
 if(value==='compare')u.searchParams.set('valueView','compare')
 else u.searchParams.delete('valueView')
 history.replaceState(history.state,'',u)
 select31(false)
}
periodForm31?.addEventListener('formdata',e=>{if(!inventory31.hidden&&part31==='4'&&overview314==='compare')e.formData.set('valueView','compare')})
$('cross314').onclick=()=>switch314('compare')
$('plan314').onclick=()=>switch314('plan')
$('detail314').onclick=()=>switch314(false)
$('edit314').onclick=()=>{
 page317='7';parts31[6].click()
 $('config314').open=true
 $('editor314').scrollIntoView({block:'center'})
}
$('back314').onclick=()=>{
 overview314='plan'
 parts31[3].click()
 $('sections').scrollIntoView({block:'center'})
}
