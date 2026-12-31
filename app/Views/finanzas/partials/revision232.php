<?php
$groups232=['quote'=>'Cotización sin visita','visit'=>'Con visita','none'=>'Sin ambas','check'=>'Datos incompletos'];
$by232=[];
$tot232=array_fill_keys(array_keys($groups232),0);
$records232=$loss['review232'];
usort($records232,static fn($a,$b)=>$b[2]<=>$a[2]);
foreach($records232 as [$staff232,$category232]){
    $by232[$staff232]??=array_fill_keys(array_keys($groups232),0);
    ++$by232[$staff232][$category232];
    ++$tot232[$category232];
}
uasort($by232,static fn($a,$b)=>$b['quote']<=>$a['quote']?:array_sum($b)<=>array_sum($a));
?>
<div id="cause23-audit" hidden>
<h3>Sin causa clara · <?= $sales?'Ventas':'Arriendos' ?> · <?= $h($range) ?> <?= (int)$year ?></h3>
<p>Una búsqueda por fila de detalle. Se agrupa por responsable de la última tarea del período. El autor del cierre debe verificarse en Comercial. Los volúmenes sirven para distribuir revisiones, sin efecto en Compensaciones.</p>
<?php if(count($records232)!==$counts['pendiente']): ?>
<p class="warn">Revisión pendiente de conciliación. El detalle difiere del total por causa.</p>
<?php else: ?>
<div class="scroll23"><table id="staff232"><thead><tr><th>Responsable</th><th>Sin causa</th><?php foreach($groups232 as $title232): ?><th><?= $title232 ?></th><?php endforeach ?></tr></thead>
<tbody><?php foreach($by232 as $staff232=>$values232): ?><tr><td><?= $h((string)$staff232) ?></td><td><?= array_sum($values232) ?></td><?php foreach($values232 as $n232): ?><td><?= $n232 ?></td><?php endforeach ?></tr><?php endforeach ?></tbody>
<tfoot><tr><th>Total</th><th><?= count($records232) ?></th><?php foreach($tot232 as $n232): ?><th><?= $n232 ?></th><?php endforeach ?></tr></tfoot></table></div>
<p><b>Supervisión.</b> Priorice cotizaciones sin visita registrada. Compruebe si hubo conversación, propuesta de cita, rechazo documentado o visita sin registrar. Sin ambas indica cero cotizaciones y cero visitas registradas. Revise la primera gestión. Si faltan conteos, concilie la actividad antes de evaluar.</p>
<p><b>Recuperación.</b> En casos con visita registrada, confirme asistencia, objeción y vigencia. Revise primero las tareas recientes. Antes de contactar verifique autorización, otras búsquedas, cierres posteriores y responsable vigente. Gestione en la tarea original.</p>
<div style="display:flex;gap:12px;flex-wrap:wrap">
<label>Responsable<select id="owner232"><option value="">Todos</option><?php foreach(array_keys($by232) as $staff232): ?><option><?= $h((string)$staff232) ?></option><?php endforeach ?></select></label>
<label>Actividad registrada<select id="group232"><option value="">Todas</option><?php foreach($groups232 as $key232=>$title232): ?><option value="<?= $key232 ?>"><?= $title232 ?></option><?php endforeach ?></select></label>
<label>Mes de última tarea<select id="month232"><option value="">Todos</option><?php foreach(range($m?:1,$m?:$cut) as $mo232): ?><option value="<?= $mo232 ?>"><?= $h($months[$mo232]) ?></option><?php endforeach ?></select></label></div>
<p id="count232" role="status"></p>
<div class="scroll23"><table><thead><tr><th>Tareas en Comercial</th><th>Última tarea</th><th>Responsable</th><th>Actividad</th><th>Medio</th><th>Barrio / alternativas</th><th>Tipo</th><th>Fuente del motivo</th></tr></thead><tbody id="cases232"></tbody></table></div>
<script>
(()=>{
 const data=<?= json_encode($records232,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>,labels=<?= json_encode($groups232) ?>;
 const [owner,group,month,body,count]=['owner','group','month','cases','count'].map(k=>document.getElementById(k+'232'))
 function historyLinks(tasks,ids){
   for(const id of ids){
     if(!Number.isSafeInteger(id)||id<=0)continue
     const a=document.createElement('a')
     a.href='https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php?tab=todas&ticket_id='+id+'&abrir_tarea='+id
     a.textContent='#'+id
     a.target='_blank';a.rel='noopener'
     tasks.append(a,' ')
   }
   if(!tasks.childElementCount)tasks.textContent='Sin tarea vinculada'
 }
 document.addEventListener('initRecovery234',()=>{
 <?php require __DIR__.'/potencial234.js'; ?>
 },{once:true})
 function render(){
   body.replaceChildren()
   for(const [name,key,date,ids,medium,area,type,source] of data){
     if(owner.value&&owner.value!==name||group.value&&group.value!==key||month.value&&+month.value!==+date.slice(5,7))continue
     const row=body.insertRow(),tasks=row.insertCell()
     historyLinks(tasks,ids)
     for(const value of [date,name,labels[key],medium,area,type,source])row.insertCell().textContent=value
   }
   count.textContent=body.rows.length+' de '+data.length+' búsquedas · De más reciente a más antigua'
 }
 for(const control of [owner,group,month])control.onchange=render
 document.querySelector('[data-cause23="audit"]').addEventListener('click',()=>{if(!count.textContent)render()})
 if(new URL(location.href).searchParams.get('cause23')==='audit')render()
})()
</script>
<?php endif ?>
</div>
