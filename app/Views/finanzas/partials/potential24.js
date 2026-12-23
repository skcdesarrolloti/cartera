const getAll=s=>getRoot.querySelectorAll(s),getRoot=document.querySelector('#invisible24')
const typeField=get('#type24'),strField=get('#stratum24'),furField=get('#furniture24')
const distinct=new Map()
const extra=[...getAll('[data-filter24]')]
for(const field of extra){
 const key=field.dataset.filter24,labels=new Map()
 for(const label of [...units.map(u=>u[key]),...signals.flatMap(s=>s[key]||[])])if(label)labels.set(norm(label),label)
 for(const [v,label] of [...labels].sort(([a],[b])=>a.localeCompare(b,'es',{numeric:true})))field.add(new Option(label,v))
}
function fits(row){
 return extra.every(field=>{
  const value=row[field.dataset.filter24]
  return !field.value||[value].flat().some(v=>v&&norm(v)===field.value)
 })
}
for(const label of [...units.map(u=>u.type),...signals.flatMap(s=>s.type)])distinct.set(norm(label),label)
for(const [value,label] of [...distinct].sort())typeField.add(new Option(label,value))
for(const b of getAll('[data-view24]'))b.onclick=()=>{
 for(const other of getAll('[data-view24]'))other.setAttribute('aria-pressed',String(b===other))
 get('#map24').hidden=b.dataset.view24!=='map'
 get('#value24').hidden=b.dataset.view24!=='value'
}
get('#reset24').onclick=()=>{
 for(const field of getAll('.options24 input,.options24 select'))field.value=field.defaultValue||''
 selected=0;render()
}
function median(values){
 if(!values.length)return null
 const v=[...values].sort((a,b)=>a-b),i=Math.floor(v.length/2)
 return (v[i]+v[v.length-1-i])/2
}
const pct=n=>n.toLocaleString('es-CO',{maximumFractionDigits:1})+' %'
function calculate(query){
 const map=new Map(zones.filter(z=>norm(z.name).includes(query)).map(z=>[z.key,{
  name:z.name,available:0,uncertain:0,count:0,direct:0,note:0,ad:0,types:new Map(),months:new Set()
 }]))
 const types=typeField.value,levels=strField.value.split(' y '),fur=furField.value
 const matchLevel=v=>!strField.value||levels.includes(v)
 let count=0,available=0
 for(const s of signals){
  const labels=s.type.filter(v=>!types||norm(v)===types)
  if(!fits(s)||!labels.length||!s.stratum.map(v=>v==='—'?'Sin dato':v).some(matchLevel)||
    (fur&&(s.furniture==='—'?'Sin confirmar':s.furniture)!==fur))continue
  const keys=s.zones.filter(k=>map.has(k))
  if(!keys.length)continue
  count+=s.n
  for(const key of keys){
   const z=map.get(key)
   z.count+=s.n;z[s.source]+=s.n;z.months.add(s.month)
   for(const label of labels){
    const k=norm(label),t=z.types.get(k)||{label,n:0,months:new Set(),specific:false}
    t.n+=s.n;t.months.add(s.month);t.specific ||=s.single||s.source==='direct'
    z.types.set(k,t)
   }
  }
 }
 for(const z of map.values()){
  const ts=[...z.types.values()].sort((a,b)=>b.n-a.n||b.months.size-a.months.size)
  z.type=ts.filter(t=>t.n===ts[0].n).map(t=>t.label).join(' / ')||'—'
  z.rank=ts.some(t=>t.label!=='Sin dato'&&t.months.size>=2&&t.specific)?3:Math.min(2,z.count)
 }
 const groups=new Map()
 for(const u of units){
  if(!fits(u)||!map.has(u.zone)||(types&&norm(u.type)!==types)||(fur&&fur!==u.furniture))continue
  if(matchLevel(u.stratum)){
   map.get(u.zone)[u.available?'available':'uncertain']++
   if(u.available)available++
  }
  if(!u.available)continue
  const key=JSON.stringify([norm(u.type),u.furniture,u.area_m2,u.destinacion])
  const group=groups.get(key)||{type:u.type,fur:u.furniture,area:u.area_m2,use:u.destinacion,n:0,base:[],levels:new Map()}
  const segment=group.levels.get(u.stratum)||{n:0,values:[]}
  segment.n++;group.n++
  if(u.rate>0){
   segment.values.push(u.rate)
   if(['3','4'].includes(u.stratum))group.base.push(u.rate)
  }
  group.levels.set(u.stratum,segment);groups.set(key,group)
 }
 get('#scope24').textContent=count+' búsquedas únicas · '+available+' disponibles con estos filtros.'
 const body=get('#value24 tbody');body.replaceChildren()
 for(const g of [...groups.values()].sort((a,b)=>b.n-a.n)){
  const base=median(g.base)
  for(const [level,v] of [...g.levels].sort(([a],[b])=>a.localeCompare(b))){
   if(!matchLevel(level))continue
   const m=median(v.values),delta=base&&g.base.length>=3&&v.values.length>=3&&level!=='Sin dato'&&g.fur!=='Sin confirmar'&&g.type!=='Sin dato'&&g.use!=='Sin dato'&&g.area!=='Sin dato'?pct(100*(m/base-1)):'—'
   const tr=body.insertRow()
   for(const cell of [g.type,g.use,g.fur,g.area,level,v.n,pct(100*v.n/g.n),v.values.length,m?'$ '+Math.round(m).toLocaleString('es-CO'):'—',delta])tr.insertCell().textContent=cell
  }
 }
 get('#mix24').textContent=body.rows.length?'Cada fila representa un rango de área. La participación se calcula dentro del mismo tipo, destino, amoblamiento y rango. El guion indica datos insuficientes.':'Sin oferta disponible para esta combinación.'
 return map.values()
}
