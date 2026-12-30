<details id="returns14"><summary>Historial de retiros y regresos · Base para <?= (int)$year ?></summary>
<p>Se revisan los dos años previos al año de planificación, independientemente del mes seleccionado. Cada referencia cuenta una vez por año de retiro y línea. Solo se cuenta el primer regreso publicado en fecha posterior. Una reactivación del mismo ciclo no acredita recaptación.</p>
<button class="btn" type="button">Consultar historial de retiros</button>
<p role="status"></p>
<div class="scroll"></div>
<script>
(()=>{
 const panel=document.getElementById('returns14'),button=panel.querySelector('button'),msg=panel.querySelector('[role=status]'),box=panel.querySelector('.scroll')
 button.onclick=async()=>{
   button.disabled=true;box.replaceChildren()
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
     for(const text of ['Retiros','Línea','Inmuebles retirados','Regresaron','Mediana en días','Ciclo distinto','Negocios vinculados']){
       const th=document.createElement('th');th.textContent=text;head.append(th)
     }
     box.append(table)
     const summary=obj=>Object.entries(obj).map(([label,n])=>label+' '+n).join(', ')||'sin registros'
     for(const [y,a] of Object.entries(d.audit)){
       for(const op of ['arriendo','venta']){
         const row=body.insertRow(),values=d.rows[y]?.[op]||Array(5).fill(null)
         if(!values[1])values.fill(null,1)
         if(!a.linked[op])values[4]=null
         for(const item of [y,op,...values])row.insertCell().textContent=item??'—'
       }
       const p=document.createElement('p')
       p.textContent=y+' · Eventos de origen · '+summary(a.events)+' · Operaciones · '+summary(a.lines)+' · Cierres con referencia · '+summary(a.linked)+' · Eventos sin referencia o ciclo '+(a.missing||0)
       box.append(p)
     }
   }catch{msg.textContent='Historial incompleto. Vuelva a consultar antes de definir las metas.'}
   finally{button.disabled=false}
 }
})()
</script></details>
<details><summary>Recaptaciones · Cómo fijar la meta mensual por línea</summary>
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
</script></details>
