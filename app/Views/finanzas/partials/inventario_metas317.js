function gap317(now,target,maximum=false){
 if(!Number.isFinite(now)||!Number.isFinite(target))return null
 const delta=target-now,remaining=maximum?-delta:delta
 return [delta,remaining<=0?'ok':remaining<=target*.05?'near':'far']
}
function rotation317(rows,days,limit,min,reduce,speed){
 const valid=n=>Number.isFinite(n)&&n>=0
 const ages=rows.map(r=>r.age).filter(valid),durations=days.filter(valid)
 const old=ages.length?100*ages.filter(n=>n>=limit).length/ages.length:null
 const mean=durations.length?durations.reduce((a,b)=>a+b,0)/durations.length:null
 return [[ages.length,old,ages.length>=min?old*(1-reduce/100):null],[durations.length,mean,durations.length>=min?mean*(1-speed/100):null]]
}
let page317=/^[1-7]$/.test(params31.get('goalTab'))?params31.get('goalTab'):'1'
const nav317=[...$('nav317').querySelectorAll('button')]
const forms317=[...inventory31.querySelectorAll('[data-rotation317]')]
function syncRates317(){
 for(const f of inventory31.querySelectorAll('[data-territory]'))f.hidden=f.dataset.territory!==line31
 for(const f of forms317)f.hidden=f.dataset.rotation317!==line31
 const current=forms317.find(f=>!f.hidden)
 for(const k of ['speed','reduce']){
  const input=current?.querySelector('[data-rate317="'+k+'"]')
  $(k).value=input?.validity.valid?input.value:input?.defaultValue??$(k).defaultValue
 }
}
function switch317(save){
 const shown=part31==='7'
 for(const b of nav317)b.setAttribute('aria-pressed',String(b.dataset.goal317===page317))
 for(const el of inventory31.querySelectorAll('[data-page317]'))el.hidden=!shown||el.dataset.page317!==page317
 for(const el of [$('editor314'),mixEl31('editor')])el.hidden=!shown||page317!=='7'
 if(shown)draw317()
 if(save){
  const u=new URL(location.href)
  u.searchParams.set('goalTab',page317);history.replaceState(history.state,'',u)
 }
}
for(const b of nav317)b.onclick=()=>{page317=b.dataset.goal317;switch317(true)}
periodForm31?.addEventListener('formdata',e=>{if(part31==='7')e.formData.set('goalTab',page317)})
for(const f of forms317){
 f.onchange=()=>render()
 f.onreset=()=>queueMicrotask(()=>render())
}
function draw317(){
 const host=$('report317')
 host.replaceChildren()
 const add=(tag,t)=>{const e=document.createElement(tag);e.textContent=t;host.append(e);return e}
 const note=t=>add('p',t)
 const table=(cols,rows)=>{
  const t=document.createElement('table'),box=add('div','')
  box.className='scroll';box.append(t)
  for(const [i,cells] of [cols,...rows].entries()){
   const tr=t.insertRow()
   for(const value of cells){
    const c=document.createElement(i?'td':'th')
    c.append(value??'—');tr.append(c)
   }
  }
 }
 const signal=k=>{
  const e=document.createElement('span')
  e.className='mix31-status mix31-'+(k||'none')
  e.textContent=({ok:'Verde · en rango',near:'Amarillo · revisar',far:'Rojo · priorizar'})[k]||'Sin evaluar'
  return e
 }
 const signed=n=>Number.isFinite(n)?(n>0?'+':'')+mixFmt31(n):'—'
 const pc=n=>Number.isFinite(n)?mixFmt31(n)+' %':'—'
 const op=line31
 if(op==='all'){
  note('Seleccione Arriendos o Ventas para comparar y editar las metas de cada línea. Los mixtos pueden figurar en ambas. El escenario consolidado es orientativo.')
  return
 }
 if(page317==='1'||page317==='7')return
 if(page317==='6'){
  note(op==='venta'?'El presupuesto se compara con una mezcla hipotética de cierres, no con el valor de todo el inventario.':'Las participaciones de entregas y las de inventario tienen denominadores distintos. No reste inmuebles disponibles de entregas anuales para calcular captaciones.')
  return
 }
 const overview=page317==='2',cut=mixConfig31.cut,preview=mixConfig31.preview
 const rows=inventoryLine(preview?planningStock:catalog,op)
 const form=mixForms31.find(f=>f.dataset.target31===op),mix=form?mixRead31(form):null
 const readable=mix?.valid&&mixConfig31.readable
 const source=preview?'Referencia de planeación al '+mixConfig31.date+' · sin resultados de 2027':cut?'Corte '+cut:'Sin corte de inventario verificable'
 add('h4',lineNames31[op]+' · '+source)
 if(page317==='3'||overview){
  note((rows.length?fmt(rows.length)+' referencias de la línea completa. ':'')+(readable?(mix.dirty?'Vista previa sin guardar.':form.querySelector('p').textContent):'Revise la lectura de metas y los totales de 100 %.'))
  const data=mixRows317(rows,mix,readable,mixGroups31).map(({key,name,n,base,target,gap})=>
    [Math.abs(gap?.[0]??0),({type:'Tipo',use:'Destinación',stratum:'Estrato residencial'})[key],name,base?n+' / '+base:'—',pc(base?100*n/base:null),pc(target),signed(gap?.[0]),signal(gap?.[1])])
  if(overview)data.sort((a,b)=>b[0]-a[0])
  add('h4',overview?'Tres mayores brechas de composición':'Participación por grupo')
  table(['Grupo','Segmento','Fichas / base','Participación','Meta 2027','Brecha (pp)','Semáforo'],(overview?data.slice(0,3):data).map(r=>r.slice(1)))
  note('Brecha = meta menos participación. Positiva indica peso por ganar. Verde hasta 2 puntos porcentuales de distancia, amarillo hasta 5 y rojo por encima de 5. Es distancia a la meta, no cumplimiento anual.')
  if(!overview&&rows.length){
   const groups=new Map()
   for(const r of rows){
    const key=(r.use||'Sin confirmar')+' · '+(r.furnished||'Sin confirmar')
    groups.set(key,(groups.get(key)||0)+1)
   }
   add('h4','Amoblamiento · distribución observada')
   table(['Destinación y amoblamiento','Inmuebles','Participación en la línea'],[...groups].map(([k,n])=>[k,n,pc(100*n/rows.length)]))
  }
 }
 if(page317==='4'||overview){
  const f=valueForms314.find(f=>f.dataset.value314===op)
  const current=cut?.startsWith('2027-')&&strategy.referenceDate===cut&&strategy.publicNow
  const data=[]
  add('h4',overview?'Vivienda sin amoblar · valor por m²':'Valor de la oferta cotizable · COP')
  const changed=[...f.querySelectorAll('[data-key314]')].some(e=>e.value!==e.defaultValue)
  note(f.querySelector('[data-status314]').textContent+(changed?' · Vista previa sin guardar':'')+' · Referencia fija del 27/12/2026.')
  for(const [key,segment] of Object.entries(valueInfo314.segments)){
   if(overview&&key!=='home')continue
   const [n,valid,...base]=valueInfo314.base[op][key],inputs=f.querySelectorAll('[data-key314="'+key+'"]')
   const actual=current?progress314(catalog,strategy.publicNow,op,segment):null
   base.forEach((v,i)=>{
    if(overview&&i!==2)return
    const cv=i===3,show=x=>!Number.isFinite(x)?'—':cv?pc(x):money(Math.round(x))
    const target=valueInfo314.readable&&inputs[i]?.validity.valid?inputs[i].valueAsNumber:null
    const result=actual?.values[i],compare=actual?result:v
    const gap=gap317(compare,target,cv)
    const count=i<2?n:valid,liveCount=i<2?actual?.n:actual?.valid
    data.push([segment.join(' · '),valueInfo314.metrics[i],actual?count+' / '+liveCount:count,show(v),show(target),show(result),gap?(cv?signed(gap[0])+' pp':(gap[0]>0?'+':'')+show(gap[0])):'—',signal((actual?liveCount:count)>=10?gap?.[1]:null)])
   })
  }
  table(['Segmento','Indicador',current?'N base / corte':'N base','Base 2026','Meta 2027','Corte 2027','Brecha','Semáforo'],data)
  note('Meta menos '+(current?'corte':'base de planeación, sin avance comprobado')+'. Verde al alcanzar la referencia o respetar el máximo de CV. Amarillo si falta hasta 5 % de la meta, rojo si falta más. Menos de 10 casos o sin meta queda sin evaluar. El color no recomienda subir precios.')
 }
 if(page317==='5'||overview){
  const p=strategy.comparison314
  const limit=Number($('limit').value),min=Number($('sample').value)
  const exits=p?.exits?.filter(x=>x.line===op).map(x=>x.duration)||[]
  const series=rotation317(rows,exits,limit,min,Number($('reduce').value),Number($('speed').value))
  const editor=forms317.find(f=>!f.hidden)
  const changed=[...editor.querySelectorAll('[data-rate317]')].some(input=>input.value!==input.defaultValue)
  add('h4',changed?'Rotación · Vista previa sin guardar':editor.querySelector('h4').textContent)
  if(editor.querySelector('input:invalid'))note('Corrija los porcentajes de rotación. Para los campos inválidos se conserva la última referencia.')
  const annual=p?.start==='2026-01-01'&&p.end?.startsWith('2026-12')&&(preview||cut===p.end)
  table(['Indicador','Medibles','Referencia',annual?'Reto 2027':'Simulación','Cambio'],series.map(([n,v,t],i)=>[i?'Media de días hasta salida':'Oferta con '+limit+' días o más',n,i?v==null?'—':mixFmt31(v):pc(v),i?t==null?'—':mixFmt31(t):pc(t),t==null?'—':signed(t-v)+(i?' días':' pp')]))
  note((p?'Salidas del '+p.start+' al '+p.end+'. ':'')+'Mínimo '+min+' casos. La reducción se aplica a la referencia mostrada. Sin un corte posterior comparable no se califica cumplimiento.')
 }
 if(overview){
  const a=add('a','Consultar KPI de disponibilidad, comunicación y calidad comercial')
  a.href='?view=markets&focus=review&year=2027&month=0&line='+op+'&scope='+op+'&panel16=1&config18=1#config18'
 }
}

function mixRows317(rows,mix,readable,mixGroups31){
  const data=[]
  for(const [key,names] of Object.entries(mixGroups31)){
   const pool=key==='stratum'?rows.filter(r=>r.use==='Vivienda'):rows
   const group=r=>names.includes(String(r[key]))?String(r[key]):key==='use'?'Sin confirmar':names.at(-1)
   for(const [i,name] of [...names,...(key==='use'&&pool.some(r=>group(r)==='Sin confirmar')?['Sin confirmar']:[])].entries()){
    const n=pool.filter(r=>group(r)===name).length
    const target=readable?mix.values[key][i]:null,gap=mixGap31(n,pool.length,target)
    data.push({key,name,n,base:pool.length,target,gap})
   }
  }
  return data
}
