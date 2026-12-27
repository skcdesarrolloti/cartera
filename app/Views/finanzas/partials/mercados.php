<?php
use App\Services\AdvisorReview as Review;
if(!empty($portalOnly)){require __DIR__.'/mercados_portales.php';return;}
if(!empty($demandOnly)){require __DIR__.'/mercados_demanda.php';return;}
$portfolio=$marketData['offer']['portfolio']??null;
$coverage=$marketData['offer']['coverage']??null;
$portals=$marketData['channels']??[];
$periodLabel=$m?$months[$m].' '.$year:($cut?'Enero a '.mb_strtolower($months[$cut]).' de '.$year:'Año '.$year);
if(!empty($marketData['through']))$periodLabel.=' · parcial al '.date('d/m/Y',strtotime($marketData['through']));
$demandUrl=static fn($key)=>$base.\App\Controllers\RentalDemandController::PATH.'?'.http_build_query(['view'=>$key,'year'=>$year,'month'=>$m,'advisor'=>0,'origin'=>'markets','backAdvisor'=>$selectedAdvisor,'backLine'=>$line]);
$insight=$marketData['market']??[];
if(!empty($inventoryOnly)){
    $insight+=['current'=>[],'stock'=>[]];
    require __DIR__.'/mercados_inventario.php';
    return;
}
if(!empty($growthOnly)){
    require __DIR__.'/mercados_objetivos.php';
    return;
}
require __DIR__.'/oferta_objetivo.php';
require __DIR__.'/mercados_invisible.php';
?>
<section id="estrategia">
<h2>Solicitudes y cobertura · Arriendos · <?= $h($periodLabel) ?></h2>
<?php if($message):?><p class="warn"><?= $h($message) ?></p><?php endif ?>
<div class="cards">
<div class="card">Búsquedas únicas<b><?= $coverage['n']??'Pendiente' ?></b></div>
<div class="card">Fichas completas<b><?= $coverage?Review::pct($coverage['full'],$coverage['n']):'Pendiente' ?></b></div>
<div class="card">Sin oferta por zona y tipo<b><?= $coverage&&$coverage['measured']?$coverage['gap'].' de '.$coverage['measured']:'Pendiente' ?></b></div>
<div class="card">Publicados hoy · arriendo y mixtos<b><?= $portfolio['count']??'Pendiente' ?></b></div>
</div>
<?php if(!$coverage||!$coverage['n']):?><p class="warn">Sin demanda conciliada para este corte. La oferta publicada hoy se consulta por separado.</p>
<?php else:?>
<p>Por completar · <?= $coverage['unknown']['Barrio pedido']??0 ?> sin barrio, <?= $coverage['unknown']['Tipo solicitado']??0 ?> sin tipo y <?= $coverage['unknown']['Presupuesto']??0 ?> sin presupuesto. Una búsqueda puede tener varios faltantes.</p>
<?php endif ?>
<?php require __DIR__.'/mercados_prioridades.php'; ?>
<?php if(!empty($portfolio['mix']['barrio'])):?><p><b>Mayor oferta actual</b> · <?php foreach(array_slice($portfolio['mix']['barrio'],0,4,true) as $zone=>$n):?><?= $h($zone) ?> (<?= $n ?>)  <?php endforeach ?></p><?php endif ?>
<nav><a href="#inventario">Ver inventario</a><?php if(empty($marketData['through'])):?><a href="<?= $h($demandUrl('barrios')) ?>">Cobertura por barrio</a><?php endif ?></nav>
</section>
<?php require __DIR__.'/mercados_origenes.php'; if($insight):require __DIR__.'/mercados_inventario.php'; else: ?>
<section id="inventario"><p class="warn">Inventario pendiente para este período.</p></section>
<?php endif ?>
<?php if($insight):?>
<section id="historico-demanda">
<h2>Cobertura histórica de la oferta</h2>
<?php if($insight['signals']):?>
<h3 style="margin-top:22px">Dónde validar captaciones · <?= $h($periodLabel) ?></h3>
<p>Consultas vinculadas a anuncios del período frente a las opciones de hoy. Se incluyen anuncios retirados y se excluyen mixtos del conteo de consultas porque falta identificar la operación. El barrio del anuncio no acredita la preferencia del cliente.</p>
<div class="scroll" style="max-height:340px"><table><tr><th>Zona</th><th>Negocio</th><th>Tipo</th><th>Tareas vinculadas</th><th>Anuncios consultados</th><th>Opciones hoy</th><th>Desde COP</th><th>Hasta COP</th><th>Acción sugerida</th></tr>
<?php foreach($insight['signals'] as [$op,$zone,$type,$hits,$listings,$count,$low,$high]):?>
<tr><td><?= $h($zone) ?></td><td><?= $h(ucfirst($op)) ?></td><td><?= $h($type) ?></td><td><?= $hits ?></td><td><?= $listings ?></td><td><?= $count??'—' ?></td><td><?= $money($low) ?></td><td><?= $money($high) ?></td><td><?= $count===null?'Verificar oferta':($hits>=3&&$count<=2?'Confirmar demanda y captar':($count?'Revisar precio y exposición':'Validar preferencia')) ?></td></tr>
<?php endforeach ?></table></div>
<p class="muted">Criterio inicial de revisión · tres o más tareas y máximo dos opciones actuales. No equivale a clientes únicos ni a demanda perdida.</p>
<?php endif ?>
<h3 style="margin-top:22px">Demanda por mes · <?= $h($periodLabel) ?></h3>
<?php if(!$insight['byMonth']):?><p class="warn">Sin meses cerrados conciliados para este filtro.</p><?php else:?>
<div class="scroll"><table><tr><th>Mes</th><th>Búsquedas de arriendo</th><th>Con zona y tipo medibles</th><th>Sin publicación</th><th>Tickets de venta</th></tr>
<?php foreach($insight['byMonth'] as $n=>$row):$measured=($row['listed']??0)+($row['gap']??0);?>
<tr><td><a href="?view=markets&amp;line=<?= $sales?'venta':'arriendo' ?>&amp;advisor=<?= $selectedAdvisor ?>&amp;year=<?= $year ?>&amp;month=<?= (int)$n ?>#historico-demanda"><?= $h($months[$n]) ?></a></td><td><?= $row['rent']??'—' ?></td><td><?= isset($row['rent'])?$measured:'—' ?></td><td><?= $measured?($row['gap']??0):'—' ?></td><td><?= $row['sales']??'—' ?></td></tr><?php endforeach ?></table></div>
<p>En arriendo cada búsqueda cuenta una vez. Si pidió varios barrios, basta una publicación del tipo solicitado en uno de ellos el día del pedido. El precio se contrasta por separado. Ventas muestra tickets, sin afirmar preferencias de compra.</p>
<a class="btn" href="#estrategia">Ver qué solicitudes podemos atender hoy</a>
<?php endif ?>
</section>
<?php else:?><section id="historico-demanda">Demanda histórica pendiente.</section><?php endif ?>
<section id="mercado-canales"><h2>Mercado y publicidad · <?= $h($periodLabel) ?></h2>
<p><?= !empty($canDiagnose)?'Revisa las conversiones y los cupos antes de aumentar la pauta.':'El diagnóstico de portales requiere permisos de Mercadeo o Supervisión.' ?></p>
<?php if($year===2027):?><a class="btn" href="<?= $h($to('marketing')) ?>">Ver publicidad presupuestada</a><?php endif ?></section>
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
<?php endif ?>
<section id="seguimiento"><h2>Plan y seguimiento · <?= $h($periodLabel) ?></h2>
<a class="btn" href="<?= $h($to('markets').'&focus=demand#acciones-mercadeo') ?>">Acciones de Mercadeo</a>
<a class="btn" href="?view=markets&amp;focus=review&amp;year=<?= $year ?>&amp;periodo=<?= $m ?>#revision-mercadeo">Resultados y valoración de Mercadeo</a>
<p>Revisa los compromisos vigentes antes de registrar una nueva solicitud.<?= $year===2026?' El plan de mercadeo se consulta en 2027.':'' ?></p></section>
<?php require __DIR__.'/mercados_necesidades.php';require __DIR__.'/mercados_acuerdos.php'; ?>
