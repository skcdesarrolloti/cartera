const el=k=>document.getElementById(k+'234')
const stages={visit:'1 · Con visita',quote:'2 · Cotización sin visita',none:'3 · Sin cotización ni visita',check:'Verificar datos'}
const ages=['Últimos 3 meses','4.º a 6.º mes','Más de 6 meses','Fecha por verificar']
const end=Number(el('filters').dataset.end)
for(const [key,title] of Object.entries(stages))el('stage').add(new Option(title,key))
ages.forEach((title,i)=>el('age').add(new Option(title,String(i))))
const axes=['staff','area','type','channel']
const cases=data.map(([owner,stage,date,ids,channel,area,type,source,key])=>{
 const delta=end-Number(date.slice(0,4))*12-Number(date.slice(5,7))
 const age=!(delta>=0)?3:delta<3?0:delta<6?1:2
 return {key,stage,age,date,ids,source,values:[owner,area,type,channel].map(v=>v||'Por confirmar')}
})
axes.forEach((key,i)=>{
 const field=el(key)
 field.add(new Option('Todos',''))
 for(const v of [...new Set(cases.map(c=>c.values[i]))].sort((a,b)=>a.localeCompare(b,'es')))field.add(new Option(v,v))
})
const transfer=el('transfer'),selected=new Set()
let visible=[],checks=[]
function syncSelection(){
 if(!transfer)return
 for(const [box,keys] of checks){
   const n=keys.filter(k=>selected.has(k)).length
   box.checked=n>0&&n===keys.length
   box.indeterminate=n>0&&n<keys.length
 }
 const outside=selected.size-visible.filter(c=>selected.has(c.key)).length
 el('summary').textContent='Seleccionados · '+selected.size+(outside?' · Fuera del filtro · '+outside:'')
 el('send').disabled=!selected.size
 el('selected').value=JSON.stringify([...selected])
}
function mark(tr,group){
 if(!transfer)return
 const keys=group.filter(c=>c.key&&c.ids.some(n=>n>0)).map(c=>c.key)
 const cell=tr.insertCell()
 if(!keys.length){cell.textContent='Sin referencia';return}
 const box=document.createElement('input')
 box.type='checkbox'
 box.setAttribute('aria-label','Seleccionar '+keys.length+' · '+group[0].values.join(' · ')+' · '+group[0].date)
 box.onchange=()=>{
   for(const key of keys)box.checked?selected.add(key):selected.delete(key)
   syncSelection()
 }
 checks.push([box,keys])
 cell.append(box)
}
if(transfer){
 el('all').onclick=()=>{
   for(const c of visible)if(c.key&&c.ids.some(n=>n>0))selected.add(c.key)
   syncSelection()
 }
 el('reset').onclick=()=>{selected.clear();syncSelection()}
 transfer.onsubmit=()=>{
   if(!selected.size)return false
   el('send').disabled=true
   el('summary').textContent='Trasladando '+selected.size+' a Acciones de Mercadeo…'
 }
 window.addEventListener('pageshow',syncSelection)
}
let last
function detail(group,button){
 last=button
 const first=group[0]
 el('title').textContent=[stages[first.stage],ages[first.age],...first.values].join(' · ')
 checks=checks.filter(([box])=>!el('tasks').contains(box))
 el('tasks').replaceChildren()
 for(const c of group){
   const tr=el('tasks').insertRow()
   historyLinks(tr.insertCell(),c.ids)
   for(const v of [c.date,labels[c.stage],c.source])tr.insertCell().textContent=v
   mark(tr,[c])
 }
 syncSelection()
 el('list').hidden=true
 el('history').hidden=false
 el('close').focus({preventScroll:true})
}
el('close').onclick=()=>{
 el('history').hidden=true
 el('list').hidden=false
 last.focus()
}
function refresh(){
 el('history').hidden=true
 el('list').hidden=false
 visible=[];checks=[]
 const groups=new Map(),counts={visit:0,quote:0,none:0,check:0}
 const filters=axes.map(k=>el(k).value)
 let total=0,recent=0
 for(const c of cases){
   if(el('stage').value&&c.stage!==el('stage').value||el('age').value&&String(c.age)!==el('age').value)continue
   if(filters.some((v,i)=>v&&v!==c.values[i]))continue
   const key=JSON.stringify([c.stage,c.age,...c.values])
   if(!groups.has(key))groups.set(key,[])
   visible.push(c)
   groups.get(key).push(c)
   counts[c.stage]++
   total++
   if(c.age===0)recent++
 }
 el('cards').replaceChildren()
 for(const [k,title] of Object.entries(stages)){
   if(k==='check'&&!counts[k])continue
   const card=document.createElement('article'),n=document.createElement('strong')
   n.textContent=counts[k]
   card.append(title,n)
   el('cards').append(card)
 }
 el('status').textContent=total+' de '+cases.length+' búsquedas · '+recent+' en los últimos 3 meses · '+groups.size+(groups.size===1?' cruce':' cruces')
 const order=Object.keys(stages)
 const list=[...groups.values()].sort(([a],[b])=>order.indexOf(a.stage)-order.indexOf(b.stage)||a.age-b.age||b.date.localeCompare(a.date))
 el('cross').replaceChildren()
 el('list').hidden=!total
 for(const group of list){
   const c=group[0],tr=el('cross').insertRow()
   for(const v of [stages[c.stage],ages[c.age],...c.values,c.date])tr.insertCell().textContent=v
   const button=document.createElement('button')
   button.type='button';button.className='btn'
   button.textContent=group.length+' · Ver historial'
   button.onclick=()=>detail(group,button)
   tr.insertCell().append(button)
   mark(tr,group)
 }
 syncSelection()
}
el('filters').onchange=refresh
el('clear').onclick=()=>{
 for(const field of el('filters').querySelectorAll('select'))field.selectedIndex=0
 refresh()
}
const trigger=document.querySelector('[data-pivot23="recuperacion"]')
if(trigger.getAttribute('aria-pressed')==='true')refresh()
else trigger.addEventListener('click',refresh,{once:true})
