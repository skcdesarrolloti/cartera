<?php
$behavior=$search['behavior']??[];
?>
<div id="trend-geo" data-trend-panel hidden>
<?php require __DIR__.'/mercados_geo222.php'; ?>
</div>
<div id="trend-media" data-trend-panel hidden>
<?php require __DIR__.'/mercados_medios223.php'; ?>
</div>
<div id="trend-clients" data-trend-panel hidden>
<?php $guide22('clients',$sales); ?>
<?php if(!empty($behavior['identified'])):
$people224=(int)$behavior['people'];
$back224=(int)$behavior['repeated'];
$known224=(int)$behavior['identified'];
$extra224=$known224-$people224;
$unlinked224=(int)$search['count']-$known224;
?>
<p><strong><?= $number($back224) ?> de <?= $number($people224) ?> clientes identificables son recurrentes (<?= $shareOf($back224,$people224) ?>).</strong>
<button class="deal-question" type="button" popovertarget="return-info" aria-label="Explicar cliente recurrente">?</button>
Se cuenta una vez a cada persona con dos o más búsquedas distintas de <?= $sales?'compra':'arriendo' ?> en el período seleccionado.</p>
<div class="deal-note" id="return-info" popover>La tasa se calcula sobre personas. <?= $number($back224) ?> personas con búsquedas repetidas ÷ <?= $number($people224) ?> personas identificadas × 100 = <?= $shareOf($back224,$people224) ?>. Varias tareas, barrios o inmuebles dentro de una búsqueda cuentan una sola vez.<p><button type="button" popovertarget="return-info" popovertargetaction="hide">Cerrar</button></p></div>
<p><b>¿Por qué hay <?= $number($known224) ?> búsquedas identificadas?</b>
<?= $number($people224) ?> corresponden a la primera búsqueda de cada persona en este período y <?= $number($extra224) ?> son adicionales.
<?php if($back224): ?>El grupo recurrente reúne <?= $number($back224+$extra224) ?> búsquedas en total, incluidas las primeras.<?php endif ?></p>
<p><small>Se pudieron asociar <?= $number($known224) ?> de <?= $number($search['count']) ?> búsquedas a una persona.
<?php if($unlinked224): ?>Quedan fuera del cálculo <?= $number($unlinked224) ?> sin identificación única.<?php endif ?>
El semáforo de fichas completas evalúa la calidad del registro por separado.</small></p>
<table data-guide="clients"><thead><tr><th>Frecuencia</th><th>Clientes</th><th>Búsquedas</th></tr></thead><tbody>
<?php foreach($behavior['clients'] as $group=>[$persons,$qty]):?><tr><td><?= $group ?></td><td><?= $number($persons) ?></td><td><?= $number($qty) ?></td></tr><?php endforeach ?>
</tbody><tfoot><tr><th scope="row">Total identificado</th><td><?= $number($people224) ?></td><td><?= $number($known224) ?></td></tr></tfoot></table>
<p><b>Qué debe hacer el analista.</b>
<?php if($back224): ?>Solicite a Supervisión revisar el resultado de la primera búsqueda y el motivo de la siguiente. Si la necesidad sigue vigente, compruebe <?= $sales?'precio máximo y forma de pago':'canon máximo y fecha de mudanza' ?>, barrio y disponibilidad antes de proponer seguimiento en Acciones de Mercadeo. Si se duplicó el registro, solicite su corrección.
<?php else: ?>Contraste la cobertura y amplíe el período antes de concluir que los clientes no regresan.<?php endif ?>
La frecuencia por sí sola no demuestra fidelidad, pérdida ni cierre.</p>
<?php if(isset($profile['recurring'])&&\App\Services\MarketRecurring::allowed($_SESSION['cartera_auth']??[])): ?>
<div id="roster224">
<h3>Clientes recurrentes · <?= $sales?'Ventas':'Arriendos' ?> · Solo Gerencia</h3>
<p>Compare lo solicitado antes y ahora. Abra el historial para ver todas las búsquedas y consultar al cliente en Comercial. Los códigos de caso solo sirven dentro de este corte y la API de Demanda omite nombres y teléfonos.</p>
<div class="scroll" style="max-height:410px"><table><thead><tr><th>Cliente del corte</th><th>Primera búsqueda</th><th>Última búsqueda</th><th>Resultado más reciente</th></tr></thead><tbody></tbody></table></div>
</div>
<div id="memory224">
<h3>Historial de <?= $sales?'ventas':'arriendos' ?> · <?= $h($range) ?> <?= (int)$year ?> · Solo Gerencia</h3>
<p>Busque una tarea de Comercial para reconstruir la atención. Cada caso reúne búsquedas distintas de la misma persona en esta línea y período. El código del caso cambia entre consultas. Para ver retornos de otros meses seleccione todo el año.</p>
<div style="display:flex;gap:12px;flex-wrap:wrap;align-items:end">
<label>Buscar por tarea<input type="search" inputmode="numeric" placeholder="Número exacto" style="display:block;padding:10px;border:1px solid #b5cadb;border-radius:7px;font:inherit"></label>
<label style="flex:1 1 300px;min-width:0">Caso y tareas<select></select></label>
<?php $allowLive224=!$m&&(int)$year===(int)(new DateTimeImmutable('now',new DateTimeZone('America/Bogota')))->format('Y'); ?>
<label <?= $allowLive224?'':'style="display:none"' ?>>Corte<select data-source224><option value="closed">Meses cerrados</option><option value="live" disabled>Con mes en curso</option></select></label>
</div>
<p role="status" data-result224></p>
<small>El motivo de cierre corresponde a esa búsqueda. Confirme con el cliente por qué volvió. La ausencia de referencias no demuestra que nadie le ofreciera opciones. El perfil corresponde a la última tarea de cada búsqueda.</small>
<?php if($allowLive224): ?><p><small>Para ver el mes actual, consulte primero «Incluir el mes en curso» en 2.2.4.3 y cambie el corte aquí.</small></p><?php endif ?>
<div data-cards224></div>
<style>
#roster224 td{white-space:normal;text-align:left;min-width:145px;vertical-align:top}
#roster224 th{position:sticky;top:0;text-align:left}
#roster224 small{display:block}
#memory224 article{padding:14px;border:1px solid #d4e1ea;border-radius:9px;margin:12px 0;overflow-wrap:anywhere}
#memory224 h4{margin:0 0 8px;color:#00665f}
#memory224 article p{margin:5px 0}
#memory224 .card{margin-top:12px}
</style>
</div>
<details id="recurrentes-gerencia"><summary>Solo Gerencia · Revisar <?= count($profile['recurring']) ?> búsquedas recurrentes</summary>
<p>El número de caso solo agrupa búsquedas de este corte. El código identifica el anuncio consultado. Una cotización adicional no acredita que el cliente haya pedido ese inmueble. El resultado de la búsqueda puede diferir del estado de su última tarea.</p>
<p>La ficha refleja la última tarea. Las cotizaciones incluyen el anuncio solicitado si también se cotizó. Las visitas son registros de tareas. El motivo de cierre orienta la revisión y por sí solo no explica el regreso.</p>
<div class="scroll"><table><thead><tr><th>Caso</th><th>Inicio en el período</th><th>Tareas</th><th>Consultado</th><th>Otros cotizados</th><th>Resultado</th><th>Última tarea</th><th>Perfil registrado</th><th>Referencias cotizadas</th><th>Visitas registradas</th><th>Motivo de cierre y fuente</th><th>Requisitos registrados</th><th>Responsables por tarea</th><th>Primer medio</th></tr></thead><tbody>
<?php foreach($profile['recurring'] as $caseRow): ?><tr><?php foreach($caseRow as $cell): ?><td><?= $h((string)$cell) ?></td><?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
<p>Contrastar el número de tarea en Llamadas para verificar la marca de comisionista. La recurrencia por sí sola no demuestra intermediación.</p>
<?php if($allowLive224): ?>
<button type="button" id="live224">Incluir el mes en curso · Vista provisional</button>
<p id="notice224" role="status"></p><div class="scroll" id="current224"></div>
<script>
(()=>{
 const btn=document.getElementById('live224'),note=document.getElementById('notice224'),box=document.getElementById('current224')
 btn.onclick=async()=>{
   btn.disabled=true;box.replaceChildren()
   const url=location.pathname+'?'+new URLSearchParams({view:'markets',focus:'demand',year:<?= (int)$year ?>,line:<?= json_encode($line) ?>,month:0,current224:1})
   try{
    for(let step=1;step<=18;step++){
      note.textContent='Consultando el año con el mes en curso · Etapa '+step
      const response=await (window.marketFetch||fetch)(url,{cache:'no-store'})
      if(!response.ok)throw Error()
      const data=await response.json()
      if(data.step)continue
      const t=data.totals
      note.textContent='Provisional al '+data.date+' · '+t.repeated+' recurrentes de '+t.people+' personas · '+t.identified+' de '+data.count+' búsquedas identificadas · '+data.rows.length+' búsquedas del grupo. Consulte Historial por cliente y elija Con mes en curso. Esta vista incluye el corte anterior y no se suma.'
      const table=document.createElement('table')
      table.append(document.querySelector('#recurrentes-gerencia thead').cloneNode(true))
      const body=table.createTBody()
      for(const row of data.rows){
       const tr=body.insertRow()
       for(const cell of row)tr.insertCell().textContent=cell
      }
      box.append(table)
      return
    }
    throw Error()
   }catch{note.textContent='Consulta provisional pendiente. Se conserva el corte cerrado.'}
   finally{btn.disabled=false}
 }
})()
</script>
<?php endif ?>
</details>
<?php endif ?>
<?php else:?><p class="warn">Pendiente de API · No se recibió una clave anónima utilizable para vincular búsquedas de una misma persona. La recurrencia se desconoce.</p><?php endif ?>
</div>
<div id="trend-listings" data-trend-panel hidden>
<?php $guide22('listings',$sales); ?>
<?php if(!empty($behavior['lookup'])&&!empty($mayUpdate)&&empty($personalLine))require __DIR__.'/mercados_ficha225.php'; ?>
<p>¿Qué inmuebles atrajeron al menos dos búsquedas distintas? Se excluyen anuncios únicamente cotizados. Una búsqueda puede consultar varios inmuebles.</p>
<?php if($behavior):?>
<p>De <?= $number($search['count']) ?> búsquedas, <?= $number($behavior['withAds']) ?> tienen referencia consultada y <?= $number($behavior['linked']) ?> coinciden con al menos una ficha de la línea o mixta.
<?php if($behavior['linked']):?><strong><?= count($behavior['list']) ?> de <?= $behavior['properties'] ?> referencias identificadas se repiten.</strong><?php endif ?></p>
<?php endif ?>
<?php if(empty($behavior['linked'])):?><p class="warn">Pendiente de conciliación · Faltan referencias consultadas o fichas compatibles de la API. No se puede medir repetición. <button type="button" class="deal-question" popovertarget="listing-help">?</button></p><div class="deal-note" id="listing-help" popover>Se requiere la referencia del anuncio consultado y una ficha única de la operación seleccionada o mixta. El mismo inmueble cuenta una vez por búsqueda.<p><button type="button" popovertarget="listing-help">Cerrar</button></p></div>
<?php elseif($behavior['list']):?>
<div class="scroll"><table data-guide="listings"><thead><tr><th>Código del inmueble</th><th>Barrio</th><th>Tipo</th><th>Búsquedas distintas</th></tr></thead><tbody>
<?php foreach($behavior['list'] as $unit):?><tr><td><?php if(isset($behavior['lookup'][$unit['code']])&&!empty($mayUpdate)&&empty($personalLine)): ?><button type="button" class="btn" data-code225="<?= $h($unit['code']) ?>">#<?= $h($unit['code']) ?></button><?php else: ?><?= !empty($unit['code'])?'#'.$h($unit['code']):'Por verificar' ?><?php endif ?></td><td><?= $h($unit['zone']) ?></td><td><?= $h($unit['type']) ?></td><td><?= $number($unit['n']) ?></td></tr><?php endforeach ?>
</tbody></table></div>
<?php endif ?>
</div>
