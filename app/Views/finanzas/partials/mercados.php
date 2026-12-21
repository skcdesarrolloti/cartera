<?php
use App\Services\AdvisorReview as Review;
$portfolio=$marketData['offer']['portfolio']??null;
$coverage=$marketData['offer']['coverage']??null;
$portals=$marketData['channels']??[];
$periodLabel=$m?$months[$m].' '.$year:($cut?'Enero a '.mb_strtolower($months[$cut]).' de '.$year:'Año '.$year);
$demandUrl=static fn($key)=>$base.\App\Controllers\RentalDemandController::PATH.'?'.http_build_query(['view'=>$key,'year'=>$year,'month'=>$m,'advisor'=>0,'origin'=>'markets','backAdvisor'=>$selectedAdvisor,'backLine'=>$line]);
?>
<section id="estrategia">
<h2>Demanda y oferta de Arriendos · <?= $h($periodLabel) ?></h2>
<?php if($message):?><p class="warn"><?= $h($message) ?></p><?php endif ?>
<div class="cards">
<div class="card">Búsquedas únicas<b><?= $coverage['n']??'Pendiente' ?></b></div>
<div class="card">Fichas completas<b><?= $coverage?Review::pct($coverage['full'],$coverage['n']):'Pendiente' ?></b></div>
<div class="card">Sin oferta por zona y tipo<b><?= $coverage&&$coverage['measured']?$coverage['gap'].' de '.$coverage['measured']:'Pendiente' ?></b></div>
<div class="card">Publicados hoy · arriendo y mixtos<b><?= $portfolio['count']??'Pendiente' ?></b></div>
</div>
<?php if(!$coverage||!$coverage['n']):?><p class="warn">Sin demanda conciliada para este corte. La oferta publicada hoy se consulta por separado.</p>
<?php else:?>
<?php if($coverage['priority']):?><h3>Dirigir captación a estas búsquedas sin publicación</h3>
<?php foreach(array_slice($coverage['priority'],0,6,true) as $group=>$n):?><p><b><?= $h($group) ?></b> · <?= $n ?> búsquedas. Confirmar tope, área y fecha de mudanza antes de contactar propietarios.</p><?php endforeach ?>
<?php elseif(!$coverage['measured']):?><p class="warn">No hay base para priorizar barrios. Antes de pautar, confirmar zona, tipo y presupuesto. Las menciones de anuncios no acreditan preferencias.</p>
<?php else:?><p>Sin brechas de barrio y tipo en las búsquedas medibles. Verificar precio y características.</p><?php endif ?>
<p>Por completar · <?= $coverage['unknown']['Barrio pedido']??0 ?> sin barrio, <?= $coverage['unknown']['Tipo solicitado']??0 ?> sin tipo y <?= $coverage['unknown']['Presupuesto']??0 ?> sin presupuesto. Una búsqueda puede tener varios faltantes.</p>
<?php endif ?>
<?php if(!empty($portfolio['mix']['barrio'])):?><p><b>Mayor oferta actual</b> · <?php foreach(array_slice($portfolio['mix']['barrio'],0,4,true) as $zone=>$n):?><?= $h($zone) ?> (<?= $n ?>)  <?php endforeach ?></p><?php endif ?>
<nav><a class="btn" href="<?= $h($demandUrl('oferta')) ?>">Oferta consolidada</a><a class="btn" href="<?= $h($demandUrl('barrios')) ?>">Cobertura por barrio</a><a class="btn" href="<?= $h($demandUrl('precios')) ?>">Precios</a></nav>
</section>
<?php $insight=$marketData['market']??[]; if($insight):require __DIR__.'/mercados_inventario.php'; else: ?>
<section id="inventario"><p class="warn">Inventario pendiente para este período.</p></section>
<?php endif ?>
<?php if(!empty($canDiagnose)):?>
<section id="portales">
<h2>Diagnóstico y acciones · <?= $h($periodLabel) ?></h2>
<?php if($portals||$insight):?>
<a class="btn active" href="?view=markets&amp;line=<?= $line ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?>&amp;advisor=<?= $selectedAdvisor ?>&amp;portalPdf=1">Informe de portales y acciones · PDF</a>
<p class="muted">El diagnóstico orienta la revisión. Las diferencias entre etapas no prueban una pérdida ni una falla del consultor. Los umbrales son referencias de gestión.</p>
<?php foreach(\App\Services\MarketIntelligence::diagnosis($portals,$insight) as $topic=>$diagnostic):?>
<p><b><?= $h($topic) ?></b> · <?= $h($diagnostic) ?></p>
<?php endforeach;endif ?>
<?php if(!empty($insight['media'])):?><h2>Ventas · Tickets por medio · <?= $h($periodLabel) ?></h2>
<div class="scroll"><table><tr><th>Medio</th><th>Tickets</th><th>Participación</th></tr>
<?php foreach($insight['media'] as $origin=>$quantity):?><tr><td><?= $h($origin) ?></td><td><?= $quantity ?></td><td><?= Review::pct($quantity,array_sum($insight['media'])) ?></td></tr><?php endforeach ?></table></div><?php endif ?>
<h2>Arriendos · Informe de portales · <?= $h($periodLabel) ?></h2>
<?php if(!$portals):?><p class="warn">Faltan resultados cerrados o el detalle por medio no coincide con el total de tareas y tareas con estudio. No se calculan conversiones.</p>
<?php else:?>
<p>Las tareas se agrupan según su origen y mes de creación. Una tarea con varios estudios se cuenta una vez en «Con estudio». La colocación corresponde al embudo del medio y puede ocurrir después.</p>
<?php foreach($portals as $kind=>$items):?>
<h3><?= $kind ?></h3><div class="scroll"><table>
<thead><tr><th>Origen</th><th>Tareas</th><th>Con estudio</th><th>% a estudio</th><th>Con aprobación</th><th>Colocadas</th><th>% colocadas</th><th>Canon COP</th></tr></thead>
<tbody><?php foreach($items as $name=>$item):?>
<tr><td><?= $h($name) ?></td><td><?= $item['tareas'] ?></td><td><?= $item['con_estudio'] ?></td><td><?= Review::pct($item['con_estudio'],$item['tareas']) ?></td><td><?= $item['con_aprobado'] ?></td><td><?= $item['colocadas'] ?></td><td><?= Review::pct($item['colocadas'],$item['tareas']) ?></td><td><?= $money($item['canon']) ?></td></tr>
<?php endforeach ?></tbody>
<?php $sum=static fn($key)=>array_sum(array_column($items,$key));?>
<tfoot><tr><td>Total <?= mb_strtolower($kind) ?></td><td><?= $sum('tareas') ?></td><td><?= $sum('con_estudio') ?></td><td><?= Review::pct($sum('con_estudio'),$sum('tareas')) ?></td><td><?= $sum('con_aprobado') ?></td><td><?= $sum('colocadas') ?></td><td><?= Review::pct($sum('colocadas'),$sum('tareas')) ?></td><td><?= $money($sum('canon')) ?></td></tr></tfoot>
</table></div>
<?php if($kind==='Portales'):foreach($items as $name=>$item):?><p><b><?= $h($name) ?></b> · <?= $h($item['action']) ?> <?= $item['tareas']<10?'Muestra pequeña. Evitar decisiones de pauta con este corte aislado.':'' ?></p><?php endforeach;endif ?>
<?php endforeach ?>
<p class="muted">Una ficha incompleta limita la selección de zonas. Compara cada portal con las solicitudes que puede atender el inventario antes de aumentar la pauta.</p>
<p class="muted">El canon es el valor reportado de las colocaciones. El costo por negocio queda pendiente hasta conciliar gasto ejecutado por proveedor. No se distribuye publicidad compartida.</p>

<?php endif ?>
</section>
<?php if($insight)require __DIR__.'/mercados_cupos.php'; ?>
<?php endif;require __DIR__.'/mercados_acuerdos.php'; ?>