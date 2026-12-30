<div hidden data-panel14 id="returns14"><h3>Historial de retiros y regresos · Base para <?= (int)$year ?></h3>
<p>Se toma el primer retiro de cada inmueble por año y línea, aunque se filtre un mes. Se cuenta la primera publicación o reactivación posterior y anterior al próximo retiro. Las fichas mixtas cuentan en ambas líneas y una vez en el total. La modalidad actual es una aproximación cuando falta la histórica. Un cambio de ciclo requiere comprobar autorización.</p>
<p>Los días corresponden a quienes volvieron hasta el corte. La tasa a 90 días considera únicamente retiros con 90 días completos de seguimiento. Un negocio exige un cierre posterior al regreso y previo o simultáneo al siguiente retiro.</p>
<button class="btn" type="button">Consultar historial de retiros</button>
<p role="status"></p>
<div class="scroll"></div>
<div hidden data-target14><label>Meta piloto de regreso en 90 días (% por línea) <input type="number" style="width:6rem" min="0" max="100" step="0.1" value="6"></label>
<p aria-live="polite"></p><small>Escenario sin guardar. Se aplica el porcentaje a los retiros únicos de cada línea del último año observado y se redondea hacia arriba. Revisar cada mes los retiros que completan los 90 días. La autorización y el retorno a estado cotizable deben verificarse antes de reconocer una recaptación.</small></div>
<script>
(()=>{
 const panel=document.getElementById('returns14'),button=panel.querySelector('button'),msg=panel.querySelector('[role=status]'),box=panel.querySelector('.scroll')
 button.onclick=async()=>{
   const pilot=panel.querySelector('[data-target14]')
   button.disabled=true;box.replaceChildren();pilot.hidden=true
   const url=new URL(location.href)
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
     msg.textContent='Corte '+d.end+' · El guion indica evidencia insuficiente. Los negocios se cruzan por referencia, línea y fecha posterior al regreso. En venta solo cuentan cierres propios confirmados.'
     const table=document.createElement('table');table.className='growth-board'
     const head=table.createTHead().insertRow(), body=table.createTBody()
     for(const text of ['Retiros','Línea','Inmuebles retirados','Regresaron','Mediana en días','Ciclo distinto','Negocios vinculados','Promedio en días','Regreso a 90 días / base']){
       const th=document.createElement('th');th.textContent=text;head.append(th)
     }
     box.append(table)
     const summary=obj=>Object.entries(obj).map(([label,n])=>label+' '+n).join(', ')||'sin registros'
     for(const [y,a] of Object.entries(d.audit)){
       for(const op of ['arriendo','venta','total']){
         const row=body.insertRow(),values=d.rows[y]?.[op]||Array(8).fill(null)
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
     const year=Math.max(...Object.keys(d.audit)),input=pilot.querySelector('input')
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
           const search=add(zones,'input','');search.placeholder='Buscar barrio';search.type='search';search.setAttribute('aria-label','Buscar barrio en '+line)
           const grid=add(zones,'table','');grid.className='growth-board'
           const header=grid.createTHead().insertRow(),body=grid.createTBody()
           for(const t of ['Barrio','Retiros '+(year-1),'Retiros '+year,'Cambio retiros','Captadas '+(year-1),'Captadas '+year,'Disponibles '+(year-1),'Disponibles '+year,'Cambio oferta'])add(header,'th',t)
           const norm=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase()
           const draw=()=>{
             body.replaceChildren()
             const matches=g.comparison.filter(r=>norm(r[0]).includes(norm(search.value.trim())))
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
           search.oninput=draw;draw()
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
     if(d.rows[year]?.arriendo&&d.rows[year]?.venta){
       pilot.hidden=false
       input.oninput=()=>{
         const target=op=>Math.ceil(d.rows[year][op][0]*input.valueAsNumber/100)
         pilot.querySelector('p').textContent=input.value&&input.validity.valid?
           'Con el volumen de '+year+' se necesitarían '+target('arriendo')+' regresos en arriendos y '+target('venta')+' en ventas. Las dos líneas pueden compartir inmuebles.':'Ingrese un porcentaje válido.'
       }
       input.oninput()
     }
   }catch{msg.textContent='Historial incompleto. Vuelva a consultar antes de definir las metas.'}
   finally{button.disabled=false}
 }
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
