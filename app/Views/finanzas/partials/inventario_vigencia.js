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
function publicRows31(line){
 const rows=[]
 for(const [ref,r] of Object.entries(strategy.publicNow||{})){
  if(line!=='all'&&r.mode!==line&&r.mode!=='mixta')continue
  const [status,label]=quote31(r,line)
  rows.push({...r,ref,status,label,code:strategy.codesByRef?.[ref]})
 }
 return rows
}
function bridge31(rows,units,line){
 const pub=new Set(rows.map(r=>r.ref)),base=new Set(units.map(r=>r.ref))
 const extra=rows.filter(r=>!base.has(r.ref)).map(r=>({...r,reason:r.conflict?'Datos contradictorios':r.leased&&(line==='arriendo'||r.mode==='arriendo')?'Contrato vigente':r.stock!=='disponible'?'Disponibilidad sin confirmar':'Revisar correspondencia'}))
 return extra.concat(units.filter(r=>!pub.has(r.ref)).map(r=>({...r,reason:'Solo en caracterización'})))
}
function overview31(){
 const box=$('overview31'),date=strategy.referenceDate
 const rows=publicRows31(line31),base=inventoryLine(planningStock,line31)
 const n=k=>rows.filter(r=>r.status===k).length
 const comparable=date&&date===mixConfig31.date&&rows.length&&base.length
 box.replaceChildren()
 const add=(tag,t)=>{const el=node318(tag,t);box.append(el);return el}
 add('h3',lineNames31[line31]+' · Situación operativa al '+(date||'corte pendiente'))
 if(rows.length){
  add('strong',fmt(n('on'))+' de '+fmt(rows.length)+' públicos se pueden cotizar ('+(100*n('on')/rows.length).toLocaleString('es-CO',{maximumFractionDigits:1})+' %)')
  add('p',fmt(n('off'))+' bloqueados · '+fmt(n('check'))+' por confirmar · '+fmt(rows.filter(r=>r.state==='alerta').length)+' por vencer. El vencimiento se revisa aparte y puede coincidir con otros estados.')
 }else add('p','Sin base pública verificable para esta línea.')
 add('p',base.length?'Caracterización al '+mixConfig31.date+' · '+fmt(base.length)+' inmuebles únicos. '+(line31==='all'?fmt(base.filter(r=>r.rent&&r.sale).length)+' participan en ambas líneas y cuentan una vez.':'Incluye los mixtos habilitados para esta operación.'):'Sin base de caracterización verificable.')
 if(!comparable){add('small','Para conciliar se requieren ambas bases con la misma fecha.');return}
 const diff=bridge31(rows,base,line31)
 if(!diff.length){add('small','Las referencias públicas y caracterizadas coinciden.');return}
 const detail=add('details'),table=node318('table'),head=table.createTHead().insertRow()
 detail.append(node318('summary','¿Por qué difieren las bases? · '+diff.length+' referencias'))
 detail.append(node318('p','Públicos incluye los anuncios visibles. Caracterización usa la disponibilidad al corte y excluye del arriendo los contratos vigentes. Cotizable exige además confirmación comercial en 3.1.3.'))
 for(const title of ['Código','Barrio','Modalidad','Base','Motivo o revisión'])head.append(node318('th',title))
 const body=table.createTBody()
 for(const r of diff){
  const tr=body.insertRow(),code=strategy.codesByRef?.[r.ref]
  for(const v of [code?'#'+code:'—',r.zone,r.mode,r.status?'Solo pública':'Solo caracterización',r.reason])tr.insertCell().textContent=v
 }
 const scroll=node318('div');scroll.className='scroll';scroll.append(table);detail.append(scroll)
}
function availability31(){
 const reportLink=new URL($('reports313').href)
 reportLink.searchParams.set('line',line31==='venta'?'venta':'arriendo')
 $('reports313').href=reportLink
 const rows=publicRows31(line31)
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
