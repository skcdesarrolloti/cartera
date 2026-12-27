function profile315(row){
 const profile=dimensions314(row)
 if(!/^[1-6]$/.test(profile.level)&&!['Comercial','Rural','Sin dato'].includes(profile.level))profile.level='Por verificar'
 return profile
}
function stats315(group,limit,min,speed,reduce){
 const valid=x=>Number.isFinite(x)&&x>=0
 const a=group.live.map(r=>r.age).filter(valid),b=group.exits.map(r=>r.duration).filter(valid)
 const old=a.filter(x=>x>=limit).length
 const mean=v=>v.length?v.reduce((s,n)=>s+n,0)/v.length:null
 return [group.name,a.length+' / '+group.live.length,center314(a),mean(a),old,a.length?100*old/a.length:null,
  a.length>=min?(100-reduce)*old/a.length:null,b.length+' / '+group.exits.length,center314(b),mean(b),b.length>=min?mean(b)*(1-speed/100):null]
}
let group315='type'
const fields315=['type','zone','level']
function draw315(){
 const p=strategy.comparison314,now=mixConfigAvailable314(),cut=valueInfo314.cut
 const show=p&&(cut||now)
 $('view315').hidden=!show
 $('period315').textContent=show?((cut?'':'Referencia de planeación, sin resultados del año seleccionado. ')+'Activos al '+p.end+' · Salidas del '+p.start+' al '+p.end+'. Plazos en días.'):'Sin corte disponible para este período.'
 if(!show)return
 const base=$('base315')
 base.disabled=!now
 if(!now)base.value='all'
 const data={}
 for(const line of line31==='all'?['arriendo','venta']:[line31]){
  const active=inventoryLine(cut?catalog:planningStock,line).filter(r=>base.value==='all'||(strategy.publicNow?.[r.ref]&&quote31(strategy.publicNow[r.ref],line)[0]==='on'))
  data[line]=active.concat(p.exits.filter(r=>r.line===line).map(r=>({...r,exit314:true}))).map(profile315)
 }
 for(const k of fields315)options(k+'315',[...new Set(Object.values(data).flat().map(r=>r[k]))].sort((a,b)=>a.localeCompare(b,'es',{numeric:true})))
 const args=['limit','sample','speed','reduce'].map(k=>Number($(k).value)),[limit,min,speed,reduce]=args
 const annual=p.start==='2026-01-01'&&p.end>='2026-12-01'&&p.end<'2027'
 $('goal315').textContent=(annual?'Propuesta 2027':'Simulación del corte')+' · Reducir '+speed+' % el plazo promedio de salida y '+reduce+' % la proporción de oferta con '+limit+' días o más. Mínimo '+min+' casos por indicador. Metas por línea en 3.1.7. En Consolidado se muestra una simulación de referencia.'
 for(const btn of $('group315').querySelectorAll('button'))btn.setAttribute('aria-pressed',String(btn.dataset.group315===group315))
 const box=$('table315');box.replaceChildren()
 const review=group315==='review'
 $('review315').hidden=!review
 $('goal315').hidden=$('help315').hidden=review
 if(review){
  $('source315').textContent=now?'Tareas desde '+(p.queryStart||p.start)+' hasta '+p.end+' · Promoción por ficha hasta el corte. Los diagnósticos son propuestas sin cambios automáticos.':'El diagnóstico operativo requiere el corte actual. La vigencia de hoy no se aplica a cortes anteriores.'
  const link=new URL($('reports313').href)
  link.searchParams.set('line',line31==='venta'?'venta':'arriendo')
  $('owner315').href=link.href
  link.searchParams.delete('actions')
  link.searchParams.set('year',String(Math.max(2027,Number(link.searchParams.get('year')))))
  link.hash='acciones315'
  $('calendar315').href=link.href
  if(!now)return
 }
 for(const [line,list] of Object.entries(data)){
  const rows=list.filter(r=>fields315.every(k=>!$(k+'315').value||$(k+'315').value===r[k]))
  const title=document.createElement('h4');title.textContent=lineNames31[line]+(rows.length?'':' · Sin casos para estos filtros');box.append(title)
  if(!rows.length)continue
  if(review){review315(box,line,rows.filter(r=>!r.exit314),inventoryLine(cut?catalog:planningStock,line));continue}
  const groups=group314(rows,group315,fields315)
  const scroll=document.createElement('div'),table=document.createElement('table')
  scroll.className='scroll';scroll.append(table);box.append(scroll)
  const add=(values,head)=>{
   const tr=table.insertRow()
   values.forEach((v,i)=>{
    const cell=document.createElement(head||!i?'th':'td')
    cell.textContent=typeof v==='number'?v.toLocaleString('es-CO',{maximumFractionDigits:1})+([5,6].includes(i)?' %':''):v??'—'
    tr.append(cell)
   })
  }
  add([{type:'Tipo',zone:'Barrio',level:'Estrato'}[group315],'Activos medibles / total','Edad mediana','Edad promedio','≥ '+limit+' días','Peso actual','Meta de peso','Salidas medibles / total','Salida mediana','Salida promedio','Meta de plazo'],true)
  add(stats315({name:'Total filtrado',live:rows.filter(r=>!r.exit314),exits:rows.filter(r=>r.exit314)},...args),true)
  for(const g of groups){
   if(group315==='level'&&!/^E [1-6]$/.test(g.name))g.name=g.name.slice(2)
   add(stats315(g,...args),false)
  }
 }
}
for(const b of $('group315').querySelectorAll('button'))b.onclick=()=>{group315=b.dataset.group315;draw315()}
$('fields315').onchange=draw315
$('reset315').onclick=()=>{for(const s of $('fields315').querySelectorAll('select'))s.selectedIndex=0;$('code315').value=$('choice315').value='';draw315()}

$('prior315').ontoggle=()=>{if(part31==='5')select31(false)}

$('code315').oninput=$('choice315').onchange=draw315
