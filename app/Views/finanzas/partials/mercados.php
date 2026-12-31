<?php
use App\Services\AdvisorReview as Review;
require __DIR__.'/gestion_resultados.php';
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
?>
<?php require __DIR__.'/mercados_origenes.php'; if($insight):require __DIR__.'/mercados_inventario.php'; else: ?>
<section id="inventario"><p class="warn">Inventario pendiente para este período.</p></section>
<?php endif ?>
<section id="mercado-canales"><h2 class="market-period"><span class="market-heading-only">Mercado y publicidad</span><?= $h($periodLabel) ?></h2>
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
<?php require __DIR__.'/mercados_automatizaciones.php'; ?>
<section id="seguimiento"><h2 class="market-period"><span class="market-heading-only">Plan y seguimiento</span><?= $h($periodLabel) ?></h2>
<?php if(empty($marketError)&&!empty($mayUpdate)):
$dueMonth=$m?:($cut?:1);
$duePeriod=$year*100+$dueMonth;
$dueToday=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d'); ?>
<h3>Compromisos de empresa · estado actual por mes de vencimiento</h3>
<p>Objetivo operativo de cero tareas vencidas. Revise las pendientes antes de abrir una nueva. El estado es el de hoy, incluso al consultar otro año.</p>
<div class="scroll"><table><thead><tr><th>Vencimiento</th><th>Con evidencia de cierre</th><th>Abiertos</th><th>Brecha · vencidos</th></tr></thead><tbody>
<?php foreach(['Mes '.$dueMonth=>$duePeriod,'Desde enero'=>$year*100+1] as $dueTitle=>$fromDue):
$dueRows=array_filter($annualTasks??$marketRows??[],static fn($r)=>$r['periodo']>=$fromDue&&$r['periodo']<=$duePeriod);
$openDue=array_filter($dueRows,static fn($r)=>$r['estado']!=='Cumplido');
$lateDue=count(array_filter($openDue,static fn($r)=>$r['plazo']<$dueToday)); ?>
<tr><td><?= $dueTitle ?></td><td><?= count($dueRows)-count($openDue) ?> / <?= count($dueRows) ?></td><td><?= count($openDue) ?></td><td><span class="gr-pill <?= !$dueRows?'':($lateDue?'bad16':($openDue?'warn16':'ok16')) ?>"><?= !$dueRows?'Sin base':($lateDue?'Intervenir · '.$lateDue:($openDue?'En plazo · 0':'Cumple · 0')) ?></span></td></tr>
<?php endforeach ?></tbody></table></div>
<a class="btn" href="#acuerdos">Revisar responsables y actualizar avances</a>
<?php endif ?>
<a class="btn" href="<?= $h($to('markets').'&focus=demand#acciones-mercadeo') ?>">Acciones de Mercadeo</a>
<a class="btn" href="?view=markets&amp;focus=review&amp;year=<?= $year ?>&amp;periodo=<?= $m ?>#revision-mercadeo">Resultados y valoración de Mercadeo</a>
<p>Revisa los compromisos vigentes antes de registrar una nueva solicitud.<?= $year===2026?' El plan de mercadeo se consulta en 2027.':'' ?></p></section>
<?php require __DIR__.'/mercados_necesidades.php';require __DIR__.'/mercados_acuerdos.php'; ?>
