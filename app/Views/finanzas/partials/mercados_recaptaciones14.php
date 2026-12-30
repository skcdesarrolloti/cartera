<div hidden data-panel14 id="returns14">
<h3>1.4.4 · ¿Cuántos inmuebles retirados vuelven a la vitrina de SuCasa?</h3>
<p><b>Fuente · Dashboard Comercial de SKC SuCasa.</b> Se cruzan captaciones, oferta y negocios propios. Las 16 inmobiliarias se analizan aparte en 4.4 Rotación visible.</p>
<div data-target14 style="background:#eff7f8;padding:1rem;border-left:4px solid #008579">
<label><b>Meta piloto de regreso en 90 días (%)</b> <input type="number" style="width:6rem" min="0" max="100" step="0.1" value="6"></label>
<small> Simulación sin guardar · Solo se evalúan retiros con 90 días completos de seguimiento.</small>
<div data-score14 aria-live="polite"></div>
</div>
<p><b>Qué hacer.</b> Identifique abajo los barrios donde cayó la oferta disponible. Revise los motivos y las fichas con demanda en 3.2.3 antes de contactar al propietario. Un retiro por cierre puede ser un buen resultado. Para reconocer una recaptación en 1.4.5, confirme autorización y disponibilidad para cotizar.</p>
<button class="btn" type="button">Actualizar historial de retiros</button>
<?php if(!empty($mayUpdate)&&empty($personalLine)): ?>
<p>Plan mensual de 1.4.3 · Usa la evaluación del plan territorial y sus cinco prioridades por línea. <a href="#plan14" data-recover="arriendo">Recuperar antes de captar · Arriendos</a> · <a href="#plan14" data-recover="venta">Ventas</a></p>
<?php endif ?>
<p role="status"></p>
<div class="scroll"></div>
<script>
(()=>{
 const panel=document.getElementById('returns14'),button=panel.querySelector('button'),msg=panel.querySelector('[role=status]'),box=panel.querySelector('.scroll')
 button.onclick=async()=>{
   const pilot=panel.querySelector('[data-target14]')
   const score=pilot.querySelector('[data-score14]'),input=pilot.querySelector('input')
   button.disabled=true;box.replaceChildren();score.replaceChildren();input.oninput=null
   const yearSelected=<?= (int)$year ?>

   const url=new URL(location.href)
   url.searchParams.set('year',yearSelected)
   url.searchParams.set('month',<?= (int)$m ?>)
   url.searchParams.set('history14','1')
   url.searchParams.set('returns14','1')
   url.searchParams.set('focus','review')
   try{
     let d
     for(let i=1;i<=18;i++){
       msg.textContent='Conciliando retiros, publicaciones y cierres · Etapa '+i
       const res=await (window.marketFetch||fetch)(url,{cache:'no-store'})
       if(!res.ok)throw Error()
       d=await res.json()
       if(!d.step)break
     }
     if(!d.audit)throw Error()
     const year=Math.max(...Object.keys(d.audit))
     msg.textContent=(year<yearSelected?'Año futuro · Últimos datos disponibles. ':'')+'Acumulado desde enero hasta '+d.end+' · Año anterior completo. Los retiros más antiguos han tenido más tiempo para volver.'+
' · El guion indica evidencia insuficiente. Los negocios se cruzan por referencia, línea y fecha posterior al regreso. En venta solo cuentan cierres propios confirmados.'
     const table=document.createElement('table');table.className='growth-board'
     const head=table.createTHead().insertRow(), body=table.createTBody()
     for(const text of ['Retiros','Línea','Inmuebles retirados','Regresaron','Mediana en días','Ciclo distinto','Negocios vinculados','Promedio en días','Regreso a 90 días / base']){
       const th=document.createElement('th');th.textContent=text;head.append(th)
     }
     const note=document.createElement('p')
     note.textContent='Primer retiro por inmueble, año y línea. Se cuenta la primera publicación o reactivación antes del siguiente retiro y los negocios posteriores al regreso hasta el próximo retiro. Los días se calculan entre quienes volvieron. Las fichas mixtas cuentan en ambas líneas y una vez en el total. Si falta la modalidad histórica se usa la actual.'
     box.append(note,table)
     const summary=obj=>Object.entries(obj).map(([label,n])=>label+' '+n).join(', ')||'sin registros'
     for(const [y,a] of Object.entries(d.audit).reverse()){
       for(const op of ['arriendo','venta','total']){
         const row=body.insertRow(),values=[...(d.rows[y]?.[op]||Array(8).fill(null))]
         const base=values.pop(),quick=values.pop()
         if(!values[1])values.fill(null,2)
         values.push(base?quick+' / '+base+' · '+(100*quick/base).toFixed(1)+' %':'—')
         if(op!=='total'&&!Object.entries(d.audit).filter(([yr])=>yr>=y).some(([,v])=>v.linked[op]))values[4]='Sin confirmar'
         for(const item of [y,op,...values])row.insertCell().textContent=item??'—'
       }
       const p=document.createElement('p')
       p.textContent=y+' · Eventos de origen · '+summary(a.events)+' · Modalidad de retiro · '+summary(a.modes||{})+' · Retiros clasificados con ficha actual '+(a.proxy||0)+' · Cierres con referencia · '+summary(a.linked)+' · Eventos sin referencia o ciclo '+(a.missing||0)
       box.append(p)
     }

     const add=(root,tag,text)=>{
       const el=document.createElement(tag);el.textContent=text;root.append(el);return el
     }
     add(box,'h3','Último retiro por inmueble · '+year)
     if(!d.withdrawals?.total)add(box,'p','Falta conciliar la oferta vigente. Vuelva a consultar.')
     else {
       add(box,'p','Cada ficha cuenta una vez en el consolidado. Para decidir a quién revisar se toma el último retiro, aunque haya regresado antes. El valor publicado es una referencia bruta. Comercial debe verificar disponibilidad y permiso antes de contactar.')
       const switches=add(box,'nav',''),pages=[]
       switches.className='goal-nav'
       for(const line of ['total','arriendo','venta']){
         const g=d.withdrawals[line];if(!g)continue
         const section=add(box,'section','')
         const choice=add(switches,'button',({total:'Consolidado',arriendo:'Arriendos',venta:'Ventas'})[line]+' · '+g.n+' inmuebles')
         choice.type='button'
         pages.push([section,choice])
         choice.onclick=()=>pages.forEach(([page,button])=>{page.hidden=page!==section;button.setAttribute('aria-pressed',String(page===section))})
         section.hidden=line!=='total';choice.setAttribute('aria-pressed',String(!section.hidden))
         add(section,'p','Motivos · '+summary(g.motivos))
         add(section,'p','Gestión · '+summary(g.estados))
         add(section,'p','Desistimientos para revisión interna · '+summary(g.activity||{})+'. Las tareas históricas de la ficha no prueban demanda vigente ni autorización de contacto.')
         const zones=add(section,'section','')
         add(zones,'h4','Todos los retiros por barrio · Comparativo anual')
         if(!g.comparison?.length){
           add(zones,'p','Falta el corte anterior para comparar. Retiros del año · '+summary(g.barrios))
         }else{
           add(zones,'p','Desde enero hasta '+g.priorEnd+' y '+d.end+' respectivamente. Cada columna cuenta referencias únicas. Captadas incluye altas registradas, independientemente de su publicación. Disponible se mide al corte y puede requerir validación. Se excluyen contratos vigentes de arriendo. Cero indica ausencia en el reporte.')
           add(zones,'p','Primero se muestran las mayores caídas de disponibles. Un retiro por cierre no supone pérdida de mercado. Contraste demanda del 3.2 y motivo antes de captar. La clasificación histórica por línea puede depender de la ficha actual.')
           const label=add(zones,'label','Barrio · ')
           const search=add(label,'select','')
           search.setAttribute('aria-label','Barrio de retiros · '+line)
           search.style.maxWidth='100%'
           search.add(new Option('Todos los barrios',''))
           for(const name of [...new Set(g.comparison.map(r=>r[0]))].sort((a,b)=>a.localeCompare(b,'es')))search.add(new Option(name,name))
           const grid=add(zones,'table','');grid.className='growth-board'
           const header=grid.createTHead().insertRow(),body=grid.createTBody()
           for(const t of ['Barrio','Retiros '+(year-1),'Retiros '+year,'Cambio retiros','Captadas '+(year-1),'Captadas '+year,'Disponibles '+(year-1),'Disponibles '+year,'Cambio oferta'])add(header,'th',t)
           const draw=()=>{
             body.replaceChildren()
             const matches=g.comparison.filter(r=>!search.value||r[0]===search.value)
             if(!matches.length){add(body.insertRow(),'td','Sin barrios coincidentes').colSpan=9;return}
             const total=['Total',0,0,0,0,0,0]
             for(const r of [...matches,total]){
               if(r!==total)for(let i=1;i<=6;i++)total[i]+=r[i]
               const [zone,a,b,c,x,y,z]=r,row=body.insertRow()
               if(r===total)row.style.fontWeight='bold'
               for(const [i,v] of [zone,a,x,x-a,b,y,c,z,z-c].entries()){
                 const cell=row.insertCell();cell.textContent=(i===3||i===8)&&v>0?'+'+v:v
                 if(i===8&&v)cell.style.color=v<0?'#ac3728':'#00695c'
               }
             }
           }
           search.onchange=draw;draw()
         }
         if(!g.revisar)continue
         const grid=add(section,'table','');grid.className='growth-board'
         const headers=grid.createTHead().insertRow(),body=grid.createTBody()
         for(const t of ['Barrio','Por revisar','Con valor',line==='arriendo'?'Canon mensual (COP)':'Precio de oferta (COP)','Con tareas'])add(headers,'th',t)
         const sum=[0,0,0,0]
         for(const [zone,vals] of [...Object.entries(g.revisar),['Total',sum]]){
           const row=body.insertRow();row.insertCell().textContent=zone
           vals.forEach((v,i)=>{if(vals!==sum)sum[i]+=v;row.insertCell().textContent=i===2&&!vals[1]?'—':v.toLocaleString('es-CO')})
         }
         const detail=add(section,'details','')
         add(detail,'summary','Ver fichas para revisión interna')
         const grid2=add(detail,'table','');grid2.className='growth-board'
         const h2=grid2.createTHead().insertRow(),b2=grid2.createTBody()
         for(const t of ['Barrio','Código','Tipo','Modalidad','Último retiro','Valor (COP)','Tareas'])add(h2,'th',t)
         for(const zone of Object.keys(g.revisar))for(const vals of g.list[zone]){
           const r=b2.insertRow();for(const [i,v] of [zone,...vals].entries())r.insertCell().textContent=v==null?'—':i===5?Number(v).toLocaleString('es-CO'):v
         }
       }
     }
     input.oninput=()=>{
       score.replaceChildren()
       if(!input.value||!input.validity.valid){score.textContent='Ingrese un porcentaje entre 0 y 100.';return}
       const pct=Math.round(input.valueAsNumber*10)
       add(score,'h4','Resultado de SuCasa al '+d.end+(year<yearSelected?' · Último corte disponible para la consulta':''))
       for(const [op,label] of [['arriendo','Arriendos'],['venta','Ventas']]){
         const data=d.rows[year]?.[op],p=add(score,'p','')
         add(p,'b',label+' · ')
         if(!data){add(p,'span','Sin retiros verificables');continue}
         const [total,,,,,,quick,base]=data
         const target=Math.ceil(base*pct/1000)
         const state=add(p,'strong',!base?'Sin base evaluable':quick>=target?'Cumple':'Faltaron '+(target-quick)+' para la meta')
         state.style.color=!base?'inherit':quick>=target?'#00695c':'#993515'
         if(base)add(p,'span',' · Volvieron en 90 días '+quick+' de '+base+' ('+(100*quick/base).toLocaleString('es-CO',{maximumFractionDigits:1})+' %) · Meta '+target)
         add(p,'span',' · En seguimiento '+(total-base)+' de '+total+' retiros')
       }
       add(score,'small','Proyección al completar el seguimiento de todos los retiros de '+year+' · '+['arriendo','venta'].map(op=>op+' '+(d.rows[year]?.[op]?Math.ceil(d.rows[year][op][0]*pct/1000):'sin base')).join(' · ')+'. No sume las líneas por las fichas mixtas.')
     }
     input.oninput()
   }catch{box.replaceChildren();score.replaceChildren();msg.textContent='Historial incompleto. Vuelva a consultar antes de definir las metas.'}
   finally{button.disabled=false}
 }
 panel.addEventListener('show14',()=>{if(!button.disabled)button.click()},{once:true})
})()
</script></div>
<div hidden data-panel14 id="recuperar14"><h3>Recaptaciones · Cómo fijar la meta mensual por línea</h3>
<p><b>Qué cuenta.</b> Un inmueble retirado que vuelve a estar cotizable con nueva autorización comprobada, precio vigente, fecha de publicación e identificador de ciclo. Contar una vez por inmueble, ciclo y línea. Una actualización de datos, una llamada o una renovación sin retiro se registran aparte.</p>
<p><b>Cómo medir.</b> Al inicio del mes, tomar del 3.2.3 las fichas retiradas recuperables que aún tengan demanda y se puedan contactar. Excluir duplicados, inmuebles activos, vendidos y casos sin posibilidad de retorno. Asignar la gestión en Comercial y comprobar el regreso a vitrina al cierre.</p>
<p><b>Meta propuesta.</b> Multiplicar los casos elegibles del mes por la tasa histórica de la misma línea y redondear hacia arriba. Usar las recaptaciones de las tres últimas cohortes mensuales cerradas dentro de su mes de asignación, divididas entre sus elegibles. Sin historial, medir un mes piloto antes de fijar una cuota.</p>
<div class="scroll"><table class="growth-board"><thead><tr><th>Línea</th><th>Elegibles del mes</th><th>Elegibles históricos</th><th>Recuperados históricos</th><th>Tasa</th><th>Meta propuesta</th></tr></thead><tbody>
<?php foreach(['Arriendos','Ventas'] as $op14): ?>
<tr data-recapture14><td><?= $op14 ?></td>
<?php foreach(['Elegibles del mes','Elegibles históricos','Recuperados históricos'] as $input14): ?>
<td><input aria-label="<?= $op14.' · '.$input14 ?>" type="number" min="0" step="1" style="width:7rem" placeholder="Sin dato"></td>
<?php endforeach ?><td><output>—</output></td><td><output aria-live="polite">Por calcular</output></td></tr>
<?php endforeach ?></tbody></table></div>
<small>Simulación de un mes. No guarda cambios. Para formalizar la meta, registrar las cantidades mensuales en Presupuesto, tipo 7 en Arriendos y 23 en Ventas. El consolidado de inmuebles mixtos requiere eliminar duplicados.</small>
<script>
document.querySelectorAll('[data-recapture14]').forEach(row=>{
 row.addEventListener('input',()=>{
  const [current,base,done]=Array.from(row.querySelectorAll('input'),el=>el.valueAsNumber)
  const [rate,goal]=row.querySelectorAll('output')
  const valid=n=>Number.isSafeInteger(n)&&n>=0
  rate.textContent='—'
  goal.textContent='Revise las cantidades'
  if(!valid(current)||!valid(base)||!valid(done)||done>base)return
  if(!base){goal.textContent='Medir piloto';return}
  rate.textContent=(done/base).toLocaleString('es-CO',{style:'percent',maximumFractionDigits:1})
  goal.textContent=String(Math.ceil(current*done/base))
 })
})
</script></div>
