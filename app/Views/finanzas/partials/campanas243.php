<?php
$nowPlan243=new DateTimeImmutable('today',new DateTimeZone('America/Bogota'));
$periodPlan243=$year>=2027&&$m?sprintf('%04d-%02d',$year,$m):max('2027-01',$nowPlan243->format('Y-m'));
?>
<div id="expansion-plan" hidden>
<h3>Campañas de expansión · 2.4.3.6</h3>
<label>Mes de ejecución <input type="month" min="2027-01" value="<?= $periodPlan243 ?>"></label>
<nav class="owner-tabs" aria-label="Línea de campaña">
<button type="button" data-line="arriendo">Arriendos</button>
<button type="button" data-line="venta">Ventas</button>
</nav>
<p role="status"></p>
<div class="batches"></div>
<details><summary>Academia AIIM · Cómo trabajar estas prioridades</summary>
<p>El mes de ejecución sigue al corte de Demanda. Se toman hasta cinco combinaciones de barrio y tipo por línea con las ponderaciones de 1.8.4. El último día del mes puede consultar un avance del siguiente. Al cierre se conserva el resultado oficial. Los ensayos del simulador no se trasladan.</p>
<p>Con oferta escasa, valide disponibilidad y busque propietarios mediante referidos del numeral 5. Si hay inventario y pocas búsquedas, revise las fichas y promuévalas. Al defender un segmento, reponga primero las salidas. Mida captaciones, referidos válidos, búsquedas y visitas según la campaña.</p>
<p>Revise margen, permisos de contacto y fichas activas. Gerencia asigna una tarea por segmento en Plan y seguimiento. Registre allí el resultado con evidencia. Este traslado no envía mensajes ni autoriza gastos.</p></details>
</div>
<script>
(()=>{
 const box=document.getElementById('expansion-plan'),month=box.querySelector('input'),status=box.querySelector('p'),list=box.querySelector('.batches')
 const lines={arriendo:'Arriendos',venta:'Ventas'},manager=<?= !empty($manager)?'true':'false' ?>;
 let line='<?= $line ?>',seq=0
 const add=(parent,tag,text)=>{const el=document.createElement(tag);el.textContent=text;parent.append(el);return el}
 async function load(extra={}){
   const id=++seq,period=month.value
   list.replaceChildren()
   for(const b of box.querySelectorAll('[data-line]'))b.setAttribute('aria-pressed',String(b.dataset.line===line))
   if(!period||period<'2027-01'){status.textContent='Seleccione un mes desde enero de 2027.';return}
   status.textContent=lines[line]+' · '+period+' · Consultando campañas… '
   status.append(document.createElement('progress'))
   try{
     const res=await fetch(location.pathname+'?view=markets&campaigns243=1&line='+line,{method:'POST',body:new URLSearchParams({period,csrf:<?= json_encode($csrf??'') ?>,...extra})})
     if(!res.ok)throw Error()
     const batch=await res.json()
     if(id!==seq)return
     const prefix=lines[line]+' · '+period+' · '
     if(!batch.rows){status.textContent=prefix+'Sin traslado registrado. El avance se habilita el último día del mes anterior.';return}
     status.textContent=prefix+(batch.preview?'Vista previa hasta el cierre':'Traslado mensual')+' · '+batch.rows.length+' de 5 segmentos · Corte '+batch.date+(batch.partial?' (oferta parcial)':'')+' · Competencia '+(batch.external||'sin corte')+(batch.pending?' · Cierres por conciliar':'')
     const wrap=add(list,'div','');wrap.style.overflowX='auto'
     const table=add(wrap,'table','');table.style.width='100%'
     const head=table.createTHead().insertRow()
     for(const t of ['Prioridad','Barrio y tipo','Puntos','Búsquedas · trimestre','Disponibles','Campaña','Seguimiento'])add(head,'th',t)
     const body=table.createTBody()
     for(const [i,r] of batch.rows.entries()){
       const tr=body.insertRow()
       for(const t of [i+1,r.name+' · '+r.type,r.points.toLocaleString('es-CO',{maximumFractionDigits:1}),r.n,r.available,r.action])tr.insertCell().textContent=t
       const td=tr.insertCell()
       if(batch.preview||r.task||!manager){td.textContent=r.status|| (batch.preview?'Por cerrar':'Por asignar');continue}
       const panel=add(td,'details','');add(panel,'summary','Asignar tarea')
       const owner=add(panel,'input','');owner.placeholder='Responsable';owner.maxLength=100
       const due=add(panel,'input','');due.type='date';due.min=period+'-01';due.max=new Date(Date.UTC(+period.slice(0,4),+period.slice(5),0)).toISOString().slice(0,10)
       owner.required=due.required=true
       const save=add(panel,'button','Guardar en Plan');save.type='button'
       save.onclick=()=>{if(owner.reportValidity()&&due.reportValidity())load({assign:r.key,owner:owner.value,due:due.value})}
     }
     add(list,'a','Plan y seguimiento').href='?view=markets&year='+period.slice(0,4)+'&month='+period.slice(5)+'&line='+line+'#acuerdos'
   }catch{
     if(id!==seq)return
     status.textContent='No se pudo confirmar el traslado o la asignación. Revise el corte y la sesión. '
     const retry=add(status,'button','Volver a consultar');retry.type='button';retry.onclick=()=>load()
   }
 }
 for(const b of box.querySelectorAll('[data-line]'))b.onclick=()=>{line=b.dataset.line;load()}
 month.onchange=()=>load()
 box.addEventListener('load243',()=>load())
})()
</script>
