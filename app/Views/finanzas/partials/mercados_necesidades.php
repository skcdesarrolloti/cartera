<?php
use App\Services\PropertyNeeds as Needs;
$nr=$needsReport??[];
$ratio=static fn($a,$b)=>$b?number_format(100*$a/$b,1,',','.').' %':'—';
$nd=static fn($day)=>date('d/m/Y',strtotime($day));
?>
<section id="necesidades">
<h2>Gestión de necesidades inmobiliarias · Arriendos</h2>
<?php if(!empty($needsError)):?><p class="warn"><?= $h($needsError) ?></p><?php endif ?>
<?php if($nr):
$editable=$nr['start']===Needs::week($needsDay);
$mayWrite=$editable&&$actor>0;
$saveId=$needsSaved??0;
?>
<style>
#necesidades .work-row{display:flex;flex-wrap:wrap;align-items:end;gap:12px;margin:12px 0}
#necesidades .work-row label{flex:1 1 165px;min-width:0}
#necesidades :is(input:not([type=checkbox]),textarea,select){padding:9px;border-radius:7px;border:1px solid #a9c5d9;display:block;width:100%;box-sizing:border-box;font:inherit;color:inherit}
#necesidades details{margin:14px 0}#necesidades [hidden]{display:none!important}
#necesidades summary{cursor:pointer;color:#075875;font-weight:bold}
#necesidades .work-edit{background:#f2f7fb;padding:15px;border-radius:10px}
#necesidades .work-edit textarea{min-height:72px}
#necesidades .work-list td{vertical-align:top}#necesidades .work-list td[colspan]{text-align:left;white-space:normal;overflow-wrap:anywhere}#necesidades .work-list small{display:block;white-space:normal}
</style>
<p>Plan inicial del 21/12/2026 · Una unidad por solicitud. La semana de gestión se elige aquí y es independiente del período de análisis de demanda.</p>
<div class="work-row">
<label style="max-width:340px">Semana de gestión
<select onchange="location.assign(this.value)">
<?php foreach(array_reverse($nr['weeks'],true) as $monday=>$sunday):?>
<option value="<?= $h($to('markets').'&needsWeek='.$monday.'#necesidades') ?>" <?= $monday===$nr['start']?'selected':'' ?>><?= $nd($monday) ?> – <?= $nd($sunday) ?><?= $sunday===$needsDay?' · al día':'' ?></option>
<?php endforeach ?>
</select></label>
<b><?= $editable?'Semana en curso':'Histórico · solo lectura' ?></b>
</div>
<?php if($saveId&&isset($nr['rows'][$saveId])&&!$needsError&&!empty($nr['rows'][$saveId]['history'])):?><p role="status">Registro guardado · N.º <?= $saveId ?></p><?php endif ?>
<div class="cards">
<div class="card">Pendientes al inicio<b><?= $nr['initial'] ?></b></div>
<div class="card">Con gestión esta semana<b><?= $nr['managed'] ?></b></div>
<div class="card">Captadas esta semana<b><?= $nr['captured'] ?></b></div>
<div class="card">Pendientes al corte<b><?= $nr['pending'] ?></b></div>
</div>
<p><b>Avance acumulado · <?= $nr['total'] ?> de <?= count($nr['rows']) ?></b> <progress max="<?= count($nr['rows']) ?>" value="<?= $nr['total'] ?>"></progress>
 · <?= $nr['published'] ?> publicadas · <?= $nr['placed'] ?> colocadas · <?= $nr['searches'] ?> búsquedas vinculadas</p>
<p class="muted">Gestión acreditada en las fichas. Las coincidencias de inventario se revisan aparte y no se suman a estos resultados.</p>
<?php $comparison=null;
if(isset($insight['searchStats'],$insight['weekly']['lines']['arriendo'])&&$insight['searchStats']['linked']):
$comparison=\App\Services\MarketReconciliation::compare($nr['rows'],$insight['weekly']['lines']['arriendo']['rows']);?>
<details><summary>Proyección de arriendo · <?= $comparison['keep'] ?> se mantienen · <?= $comparison['review'] ?> para validar · <?= $comparison['new'] ?> adicionales</summary>
<p><?= $h($insight['weekly']['base']) ?> de <?= $insight['baseYear'] ?> · Oferta al <?= $insight['weekly']['date'] ?>. Comparación por barrio, tipo, estrato y rango exacto. Las propuestas no generan fichas ni cambian los compromisos.</p>
<?php if($comparison['extra']):?>
<div class="scroll"><table><tr><th>Prioridad</th><th>Barrio</th><th>Tipo</th><th>Estrato</th><th>Canon COP</th><th>Adicionales</th></tr>
<?php foreach($comparison['extra'] as $newUnit):?>
<tr><td>P<?= $newUnit['rank'] ?></td><td><?= $h($newUnit['zone']) ?></td><td><?= $h($newUnit['type']) ?></td><td><?= $h($newUnit['stratum']) ?></td><td><?= $h($newUnit['price']) ?></td><td><?= $newUnit['qty'] ?></td></tr>
<?php endforeach ?></table></div><?php endif ?></details>
<?php endif ?>
<div id="market-reconciliation" aria-live="polite">Consultando captaciones, publicaciones y arriendos…</div>
<script>
(()=>{
 const box=document.getElementById('market-reconciliation');
 const observer=new IntersectionObserver(entries=>{
   if(!entries.some(entry=>entry.isIntersecting))return;
   observer.disconnect();
   const url=new URL(location.href);
   url.searchParams.set('needsCheck','1');
   url.searchParams.set('needsWeek','<?= $nr['start'] ?>');
   void (window.marketFetch || fetch)(url,{cache:'no-store'}).then(async r=>{
     if(!r.ok||r.redirected)throw Error();
     const html=await r.text();
     if(!html.trim().startsWith('<article')&&!html.startsWith('Conciliación pendiente'))throw Error();
     box.innerHTML=html;
   }).catch(()=>box.textContent='Consulta pendiente. Actualiza para intentar de nuevo.');
 },{rootMargin:'500px'});
 observer.observe(box);
})();
</script>
<details><summary>Indicadores de Mercadeo · semana y acumulado</summary>
<div class="scroll"><table><tr><th>Indicador</th><th>Base de cálculo</th><th>Resultado</th></tr>
<tr><td>Eficacia semanal</td><td>Captadas ÷ pendientes iniciales</td><td><?= $ratio($nr['captured'],$nr['initial']) ?></td></tr>
<tr><td>Eficiencia semanal</td><td>Captadas por cada 100 propietarios distintos contactados en la semana</td><td><?= $nr['owners']?number_format(100*$nr['captured']/$nr['owners'],1,',','.'):'—' ?></td></tr>
<tr><td>Productividad semanal</td><td>Inmuebles captados por el equipo</td><td><?= $nr['captured'] ?></td></tr>
<tr><td>Efectividad acumulada</td><td>Colocados en 60 días ÷ publicados hace al menos 60 días · <?= $nr['won'] ?> de <?= $nr['mature'] ?></td><td><?= $ratio($nr['won'],$nr['mature']) ?></td></tr>
<tr><td>Costo semanal por captación</td><td>Gasto incremental declarado ÷ captaciones</td><td><?= $nr['captured']&&$nr['spend']?$money($nr['spend']/$nr['captured']):'—' ?></td></tr>
<tr><td>Avance del plan</td><td>Captadas acumuladas ÷ solicitudes iniciales</td><td><?= $ratio($nr['total'],count($nr['rows'])) ?></td></tr>
</table></div>
<p>Los contactos y las captaciones pueden provenir de semanas distintas. Una raya indica falta de base. Las campañas compartidas se registran una sola vez. Los gastos son informativos.</p></details>
<details><summary>Evolución semana a semana</summary>
<div class="scroll"><table><thead><tr><th>Desde</th><th>Saldo inicial</th><th>Con gestión</th><th>Captadas</th><th>Saldo final</th><th>Eficacia</th></tr></thead>
<tbody><?php foreach(array_reverse($nr['trend'],true) as $day=>$entry):?>
<tr><td><?= $nd($day) ?></td><td><?= $entry['initial'] ?></td><td><?= count($entry['active']) ?></td><td><?= $entry['done'] ?></td><td><?= $entry['pending'] ?></td><td><?= $ratio($entry['done'],$entry['initial']) ?></td></tr>
<?php endforeach ?></tbody></table></div></details>
<details><summary>¿Qué ocurre si el cliente acepta varios barrios?</summary>
<p>Vincula su ticket una vez a la solicitud principal y escribe las demás zonas aceptadas, aunque no sean vecinas. Una búsqueda puede tener varias alternativas. Si se atiende en otra zona, registra la captación en la ficha del inmueble que realmente cumple las condiciones. El ticket por sí solo no cierra la necesidad del barrio original.</p></details>
<label style="max-width:270px">Mostrar<select id="need-filter"><option value="">Todas las solicitudes</option><option value="open">Pendientes de captar</option><option value="idle">Pendientes sin gestión semanal</option><option value="done">Captadas acumuladas</option></select></label>
<div class="scroll"><table class="work-list">
<thead><tr><th>N.º</th><th>Barrio y tipo</th><th>Canon sin administración</th><th>Responsable y plazo</th><th>Estado</th><th>Semana</th><th>Ficha</th></tr></thead>
<tbody>
<?php foreach($nr['rows'] as $slot=>$item):$busy=isset($nr['worked'][$slot]);?>
<tr data-show="<?= $item['capture']?'done':($busy?'open':'open idle') ?>">
<td><?= sprintf('%03d',$slot) ?><small><?= $h($comparison['status'][$slot]??('P'.$item['rank'])) ?></small></td>
<td><b><?= $h($item['zone']) ?></b><small><?= $item['type'] ?> · Estrato <?= $item['stratum'] ?></small></td>
<td><?= $item['low']?$money($item['low']).' a ':'' ?>&lt; <?= $money($item['high']) ?></td>
<td><?= $h($item['owner']) ?><small><?= $item['due']?$nd($item['due']):'Plazo por acordar' ?><?= !$item['capture']&&$item['due']&&$item['due']<$nr['end']?' · Vencido':'' ?></small></td>
<td><?= $item['state'] ?><?= $item['capture']?'<small>Ref. '.$h($item['property']).'</small>':'' ?></td>
<td><?= $busy?'Gestionada':($item['capture']?'—':'Sin gestión') ?></td>
<td><button type="button" aria-expanded="false" aria-controls="need-<?= $slot ?>">Abrir</button></td></tr>
<tr id="need-<?= $slot ?>" hidden><td colspan="7"><div class="work-edit">
<b><?= $h($item['zone']) ?> · Historial de la solicitud <?= $slot ?></b>
<?php if(!$item['history']):?><p>Sin registros de gestión.</p><?php endif ?>
<?php foreach($item['history'] as $event):?>
<p><?= $nd($event['day']) ?> · <?= $h($event['owner']) ?> · <b><?= $h(Needs::ACTIONS[$event['kind']]) ?></b>
<?= $h($event['ticket']??$event['property_ref']??$event['contact_ref']??'') ?> · <?= $h($event['extra']) ?> <?= $h($event['note']) ?> <?= $event['cost']?$money($event['cost']):'' ?></p>
<?php endforeach ?>
<?php if($mayWrite&&!$item['close']):?>
<form method="post" action="#necesidades">
<input type="hidden" name="csrf" value="<?= $h($boardCsrf) ?>">
<input type="hidden" name="context" value="<?= $h("$year-$m-$selectedAdvisor-$requested") ?>">
<input type="hidden" name="need[slot]" value="<?= $slot ?>"><input type="hidden" name="need[seq]" value="<?= $item['version'] ?>">
<input type="hidden" name="need[week]" value="<?= $nr['start'] ?>">
<div class="work-row">
<label>Actividad<select name="need[kind]">
<?php foreach(Needs::ACTIONS as $kind=>$label):
if($kind!=='owner'&&($item['capture']?$kind!==($item['publish']?'close':'publish'):in_array($kind,['publish','close'],true)))continue;?>
<option value="<?= $kind ?>"><?= $label ?></option><?php endforeach ?>
</select></label>
<label>Responsable<input name="need[owner]" required maxlength="100" value="<?= $h($item['owner']) ?>"></label>
<label>Fecha de actividad<input required type="date" name="need[day]" min="<?= $nr['start'] ?>" max="<?= $needsDay ?>" value="<?= $needsDay ?>"></label>
<label>Plazo de captación<input type="date" name="need[due]" min="<?= Needs::START ?>" required value="<?= $item['due'] ?>"></label>
</div>
<div class="work-row">
<label data-kind="contact ticket capture" hidden><span>Código</span><input name="need[ref]" maxlength="64" disabled required></label>
<label data-kind="ticket" hidden>Otros barrios aceptados, separados por coma<input name="need[zones]" maxlength="480" disabled></label>
<label data-kind="outreach" hidden>Gasto adicional COP<input type="number" name="need[cost]" value="0" min="0" disabled></label>
<label data-kind="capture" hidden>Canon COP<input type="number" name="need[price]" min="<?= max(1,$item['low']) ?>" max="<?= $item['high']-1 ?>" required disabled></label>
<label data-kind="capture" hidden><input type="checkbox" name="need[match]" required disabled> Verifiqué barrio, tipo y estrato</label>
</div>
<label>Gestión, evidencia y siguiente paso<textarea name="need[note]" required maxlength="500" placeholder="Registra el resultado sin incluir datos personales."></textarea></label>
<button>Guardar actividad</button>
</form>
<?php endif ?>
</div></td></tr>
<?php endforeach ?></tbody></table></div>
<script>
(()=>{
 const root=document.getElementById('necesidades');
 const buttons=root.querySelectorAll('button[aria-controls]');
 function show(btn,open){
   document.getElementById(btn.getAttribute('aria-controls')).hidden=!open;
   btn.setAttribute('aria-expanded',String(open));btn.textContent=open?'Cerrar':'Abrir';
 }
 buttons.forEach(btn=>btn.onclick=()=>show(btn,btn.getAttribute('aria-expanded')!=='true'));
 root.querySelector('#need-filter').onchange=function(){
   buttons.forEach(btn=>{const r=btn.closest('tr');r.hidden=!r.dataset.show.includes(this.value);if(r.hidden)show(btn,false)});
 };
 root.querySelectorAll('form').forEach(form=>{
   const kind=form.querySelector('select');
   kind.onchange=()=>{
     for(const label of form.querySelectorAll('[data-kind]')){
       label.hidden=!label.dataset.kind.split(' ').includes(kind.value);
       label.querySelector('input').disabled=label.hidden;
       const text=label.querySelector('span');
       if(text)text.textContent=({contact:'Código del propietario',ticket:'Número de ticket',capture:'Referencia única del inmueble'})[kind.value]||'Código';
     }
   };
   kind.onchange();
 });
})();
</script>
<?php endif ?>
</section>
