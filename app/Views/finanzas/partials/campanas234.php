<?php
$pending234=$campaign234['pending']??[];
$stages234=['visit'=>'Con visita','quote'=>'Cotización sin visita','none'=>'Sin ambas','check'=>'Verificar datos'];
$caseTable234=static function(array $entries,bool $editable)use($h,$stages234){ ?>
<div class="scroll" style="max-height:45vh;overflow:auto">
<table><thead><tr><th>Tareas originales</th><th>Última tarea</th><th>Gestión</th><th>Consultor</th><th>Barrio o alternativas</th><th>Tipo</th><th>Medio</th><th>Corte de origen</th><?php if($editable): ?><th>Incluir</th><?php endif ?></tr></thead>
<tbody><?php foreach($entries as $key=>$item):
    [$staff,$stage,$date,$tickets,$medium,$zone,$kind]=$item['row']; ?>
<tr><td><?php foreach($tickets as $ticket): if($ticket>0): ?>
<a target="_blank" rel="noopener" href="https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php?tab=todas&amp;ticket_id=<?= (int)$ticket ?>&amp;abrir_tarea=<?= (int)$ticket ?>">#<?= (int)$ticket ?></a>
<?php endif;endforeach ?></td>
<?php foreach([$date,$stages234[$stage]??'Verificar',$staff,$zone,$kind,$medium,$item['period']] as $value): ?><td><?= $h((string)$value) ?></td><?php endforeach ?>
<?php if($editable): ?><td><input type="checkbox" data-case234="<?= $h($key) ?>" aria-label="Incluir tareas <?= $h(implode(', ',$tickets)) ?>"></td><?php endif ?></tr>
<?php endforeach ?></tbody></table></div>
<?php }; ?>
<div id="recovery-plan" hidden>
<h3>Campañas de recuperación · <?= $sales?'Ventas':'Arriendos' ?></h3>
<nav class="owner-tabs" aria-label="Operación de recuperación">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op=>$name): ?>
<a aria-pressed="<?= $line===$op?'true':'false' ?>" href="?view=markets&amp;focus=demand&amp;trend=1&amp;actions=recovery&amp;line=<?= $op ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>#acciones-mercadeo"><?= $name ?></a>
<?php endforeach ?>
<a href="?view=markets&amp;focus=demand&amp;trend=1&amp;line=<?= $line ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>&amp;tab23=tabla&amp;pivot23=recuperacion#insatisfecha">Seleccionar casos en 2.3.4.4</a>
<a href="<?= $h($to('markets','#acuerdos')) ?>">Plan y seguimiento</a>
</nav>
<?php if($notice234): ?><p class="warn" role="status"><?= $h($notice234) ?></p><?php endif ?>
<p><strong>Borrador compartido · <?= count($pending234) ?> pendientes de todos los cortes.</strong> Cada búsqueda se incluye una sola vez por operación, aunque tenga varias tareas. Los datos corresponden al momento del traslado.</p>
<p>Revise en Comercial la necesidad, autorización de contacto, cierres posteriores y posibles clientes repetidos. Marque los casos que trabajará el equipo. Registrar la campaña crea un compromiso de Mercadeo. El contacto y la evidencia quedan en las tareas originales. No se envían mensajes automáticos.</p>
<?php if($pending234): ?>
<form id="draft234" method="post" action="?view=markets&amp;focus=demand&amp;line=<?= $line ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
<input type="hidden" name="line234" value="<?= $line ?>">
<input type="hidden" name="selected234">
<label><input type="checkbox" id="checkAll234"> Marcar todo el borrador</label>
<strong id="draftCount234" role="status"></strong>
<?php $caseTable234($pending234,true); ?>
<div class="board-form">
<label>Nombre de campaña<input name="name234" required maxlength="120"></label>
<label>Responsable<input name="owner234" required maxlength="100"></label>
<label>Fecha límite<input type="date" name="due234" required min="<?= min($marketYears) ?>-01-01" max="<?= max($marketYears) ?>-12-31"></label>
<button type="submit" name="op234" value="campaign" disabled>Registrar campaña y tarea</button>
<button type="submit" name="op234" value="remove" disabled formnovalidate>Retirar del borrador</button>
</div>
</form>
<script>
(()=>{
 const form=document.getElementById('draft234'),all=document.getElementById('checkAll234')
 const boxes=[...form.querySelectorAll('[data-case234]')]
 function update(){
   const ids=boxes.filter(b=>b.checked).map(b=>b.dataset.case234)
   form.elements.selected234.value=JSON.stringify(ids)
   document.getElementById('draftCount234').textContent='Seleccionados · '+ids.length
   all.checked=ids.length===boxes.length
   all.indeterminate=!!ids.length&&!all.checked
   for(const b of form.querySelectorAll('[name=op234]'))b.disabled=!ids.length
 }
 all.onchange=()=>{for(const box of boxes)box.checked=all.checked}
 form.addEventListener('change',update)
 form.onsubmit=e=>e.submitter?.value!=='remove'||confirm('¿Retirar la selección del borrador compartido? Se conservan las tareas originales.')
 update()
})()
</script>
<?php endif ?>
<h4>Campañas registradas · todos los cortes</h4>
<?php if(empty($campaign234['campaigns'])): ?><p>Aún no hay campañas registradas para esta operación.</p><?php endif ?>
<?php foreach(array_reverse($campaign234['campaigns']??[],true) as $taskId234=>$batch234):
 $match234=$campaignTasks234[$taskId234]??null; ?>
<details><summary>Compromiso #<?= (int)$taskId234 ?> · <?= count($batch234) ?> casos · <?= $match234?$h($match234['estado'].' · '.$match234['responsable'].' · '.$match234['plazo']):'Consultar en Plan y seguimiento' ?></summary>
<?php if($match234): ?><p><?= $h($match234['accion']) ?></p><?php endif ?>
<?php $caseTable234($batch234,false); ?></details>
<?php endforeach ?>
</div>
