function quote31(r,line){
 const rent=line==='arriendo'||r.mode==='arriendo'
 if(r.conflict)return ['check','Fichas contradictorias']
 const reasons=[]
 if(r.ok===false)reasons.push(({actualizacion_vencida:'Validación vencida',no_publico:'No público'})[r.why]||r.why||'Bloqueo sin motivo informado')
 if(rent&&r.leased)reasons.push('Contrato vigente')
 if(reasons.length)return ['off',reasons.join(' + ')]
 if(r.ok!==true||!['al_dia','alerta'].includes(r.state))return ['check','Habilitación sin confirmar']
 if(r.stock!=='disponible')return ['check','Disponibilidad sin confirmar']
 return ['on',r.leased&&r.mode==='mixta'?'Cotizable solo en venta':'Cotizable']
}
function availability31(){
 const reportLink=new URL($('reports313').href)
 reportLink.searchParams.set('line',line31==='venta'?'venta':'arriendo')
 $('reports313').href=reportLink
 const rows=[]
 for(const [ref,r] of Object.entries(strategy.publicNow||{})){
  if(line31!=='all'&&r.mode!==line31&&r.mode!=='mixta')continue
  const [status,label]=quote31(r,line31)
  rows.push({...r,status,label,code:strategy.codesByRef?.[ref]})
 }
 $('now').textContent=lineNames31[line31]+' · Corte operativo '+(strategy.referenceDate||'pendiente')+' · Independiente del año y los filtros históricos'
 $('directory').hidden=!rows.length
 $('ready').textContent='Sin fichas públicas verificables para esta línea.'
 $('reasons').textContent=''
 if(!rows.length)return
 const count=k=>rows.filter(r=>r.status===k||r.state===k).length
 $('ready').textContent=rows.length+' referencias públicas · '+count('on')+' cotizables · '+count('off')+' bloqueadas · '+count('check')+' por confirmar. Vigencia de revisión · '+count('al_dia')+' al día · '+count('alerta')+' por vencer · '+count('vencido')+' vencidas.'
 const totals=new Map()
 for(const r of rows)if(r.status!=='on')totals.set(r.label,(totals.get(r.label)||0)+1)
 $('reasons').textContent=Array.from(totals,([k,n])=>k+' ('+n+')').join(' · ')+(line31==='all'&&Number.isInteger(strategy.panelCount)?' · Fichas en Comercial antes de agrupar por referencia: '+strategy.panelCount:'')
 rows.sort((a,b)=>String(a.due||'9999').localeCompare(String(b.due||'9999')))
 function draw(){
  const state=$('state').value,find=$('find').value.trim().replace(/^#/,'').toLowerCase()
  const body=$('public');body.replaceChildren()
  for(const r of rows){
   if(state&&r.status!==state&&r.state!==state||!(String(r.code||'')+' '+r.zone).toLowerCase().includes(find))continue
   const tr=body.insertRow()
   for(const cell of [r.code?'#'+r.code:'Sin código',r.zone,r.type,r.mode,r.due||'—',({al_dia:'Al día',alerta:'Por vencer',vencido:'Vencida'})[r.state]||'Sin confirmar',r.label])tr.insertCell().textContent=cell
  }
  $('found').textContent=body.rows.length+' coincidencias'
 }
 $('state').onchange=draw;$('find').oninput=draw;draw()
}
