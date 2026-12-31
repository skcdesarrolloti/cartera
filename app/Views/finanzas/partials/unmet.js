const root=document.getElementById('insatisfecha'),tabs=root.querySelectorAll('[data-unmet]')
const note=root.querySelector('#help23')
const aids=root.querySelectorAll('.question23')
function closeAid(){
  note.hidden=true
  for(const b of aids)b.setAttribute('aria-expanded','false')
}
function subnav23(selector,param){
const summaries=root.querySelectorAll(selector)
function openSummary(active){
  closeAid()
  for(const button of summaries){
    button.setAttribute('aria-pressed',String(button===active))
    root.querySelector('#'+button.getAttribute('aria-controls')).hidden=button!==active
  }
  for(const link of root.querySelectorAll('nav a')){
    const url=new URL(link.href)
    url.searchParams.set(param,active.dataset[param])
    link.href=url
  }
}
for(const b of summaries)b.onclick=()=>{
  openSummary(b)
  const url=new URL(location.href)
  url.searchParams.set(param,b.dataset[param])
  history.replaceState(history.state,'',url)
}
const initialSummary=[...summaries].find(b=>b.dataset[param]===new URL(location.href).searchParams.get(param))
if(initialSummary)openSummary(initialSummary)
}
subnav23('[data-summary23]','summary23')
subnav23('[data-cause23]','cause23')
subnav23('[data-impact23]','impact23')
subnav23('[data-pivot23]','pivot23')
if(root.querySelector('#filters234'))document.dispatchEvent(new Event('initRecovery234'))
const scenario=root.querySelector('#impact23-simular')
if(scenario){
  const field233=id=>scenario.querySelector('#'+id+'233')
  const scope=field233('scope'),rate=field233('rate'),fee=field233('fee'),months=field233('months')
  const mode=field233('mode'),units=field233('units'),rights=field233('rights'),result=field233('estimate')
  const fmt233=n=>n.toLocaleString('es-CO',{maximumFractionDigits:3})
  function estimate(){
    const base=Number(scope.value),byCount=mode.value==='units'
    field233('rateLabel').hidden=byCount
    field233('unitsLabel').hidden=!byCount
    units.max=String(base)
    if(!base){result.textContent='Sin pérdidas en este grupo para simular.';return}
    const value=byCount?units:rate
    if(!value.value||!value.validity.valid){
      result.textContent=byCount?'Ingrese negocios enteros entre 0 y '+base+'.':'Ingrese una tasa entre 0 y 100 para simular.'
      return
    }
    const expected=byCount?Number(units.value):base*Number(rate.value)/100
    const text=fmt233(expected)+(expected===1?' negocio sobre ':' negocios sobre ')+base+(base===1?' pérdida · ':' pérdidas · ')+fmt233(100*expected/base)+' % de recuperación. '
    if([fee,months,rights].some(f=>f&&(!f.value||!f.validity.valid))){
      result.textContent=text+'Complete los supuestos de ingreso.';return
    }
    const amount=expected*(Number(fee.value)*(months?Number(months.value):1)+Number(rights?.value||0))
    result.textContent=text+'Ingreso bruto estimado de SKC en COP · $ '+amount.toLocaleString('es-CO',{maximumFractionDigits:0})
  }
  scenario.addEventListener('input',estimate)
  scenario.addEventListener('change',estimate)
  estimate()
}
const reason=root.querySelector('#reason232')
if(reason){
  const choose=()=>{
    for(const panel of root.querySelectorAll('[data-reason232]'))panel.hidden=panel.dataset.reason232!==reason.value
  }
  reason.addEventListener('change',choose)
  choose()
}
function show(tab){
  for(const b of tabs)b.setAttribute('aria-pressed',String(b===tab))
  for(const panel of root.querySelectorAll('[data-section23]'))panel.hidden=panel.dataset.section23!==tab.dataset.unmet
  for(const link of root.querySelectorAll('nav a')){
    const url=new URL(link.href)
    url.searchParams.set('tab23',tab.dataset.unmet)
    link.href=url
  }
  closeAid()
}
for(const b of tabs)b.onclick=()=>{
  show(b)
  const url=new URL(location.href)
  url.searchParams.set('tab23',b.dataset.unmet)
  history.replaceState(history.state,'',url)
}
show([...tabs].find(b=>b.dataset.unmet===new URL(location.href).searchParams.get('tab23'))||tabs[0])
root.addEventListener('keydown',e=>{if(e.key==='Escape')closeAid()})
for(const b of aids)b.onclick=()=>{
  const open=b.getAttribute('aria-expanded')==='true'
  closeAid()
  if(open)return
  b.setAttribute('aria-expanded','true')
  note.hidden=false
  note.textContent=b.title
  if(note.getBoundingClientRect().top<0)note.scrollIntoView({block:'center'})
}
const x=root.querySelector('#row23'),y=root.querySelector('#col23'),filter=root.querySelector('#source23')
if(!x)return
const labels=['Causa','Origen de la causa','Mes','Barrio o alternativas','Tipo','Estrato','Presupuesto','Consultor','Medio']
for(const select of [x,y])labels.forEach((name,i)=>select.add(new Option(name,i)))
y.value='2'
for(const source of new Set(rows.map(r=>r.cells[1])))filter.add(new Option(source,source))
function render(){
 const table=root.querySelector('#pivot23'),groups=new Map(),totals=new Map()
 table.replaceChildren()
 let n=0
 for(const row of rows){
   if(filter.value&&filter.value!==row.cells[1])continue
   const a=row.cells[x.value],b=row.cells[y.value]
   if(!groups.has(a))groups.set(a,new Map())
   const group=groups.get(a)
   group.set(b,(group.get(b)||0)+row.n)
   totals.set(b,(totals.get(b)||0)+row.n)
   n+=row.n
 }
 root.querySelector('#total234').textContent=n.toLocaleString('es-CO')+' de '+rows.reduce((sum,r)=>sum+r.n,0).toLocaleString('es-CO')+' pérdidas · '+(filter.value||'Todos los orígenes')
 const cols=[...totals.keys()].sort((a,b)=>String(a).localeCompare(String(b),'es',{numeric:true}))
 function line(parent,values,tag='td'){
   const tr=parent.insertRow()
   for(const val of values){
     const cell=document.createElement(tag)
     cell.textContent=val
     tr.append(cell)
   }
 }
 line(table.createTHead(),[labels[x.value],...cols,'Total'],'th')
 const body=table.createTBody()
 for(const [name,group] of groups)line(body,[name,...cols.map(k=>group.get(k)||0),[...group.values()].reduce((a,b)=>a+b,0)])
 line(table.createTFoot(),['Total',...cols.map(k=>totals.get(k)),n])
}
for(const select of [x,y,filter])select.onchange=()=>{
 if(x.value===y.value)(select===x?y:x).value=x.value==='0'?'1':'0'
 render()
}
render()
