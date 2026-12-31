<?php
$reportUrl=static fn(int $person,int $number)=>'?'.http_build_query(['view'=>$supervision?'supervision':'month','line'=>'venta','advisor'=>$person,'year'=>$year,'month'=>$number]);
$plan=$salesReport['schedule'];
$hasResults=$salesReport['cut']&&$m<=$salesReport['cut'];
$visible=$salesReport['assigned'];
if($hasResults)foreach($salesReport['byCode'] as $code=>$row){
    if($row[2]!=='Pendiente')$visible[$code]=$row[0];
}
?>
<section id="resumen">
<?php if(!empty($supervision)&&!empty($manager)&&empty($personalLine)):?><a class="btn" href="#control-diario">Control diario · Tickets, presupuestos y descartes</a><?php endif ?>
<h2><?= $supervision?'Revisión de ventas':'Ventas' ?> · <?= $h($team[$id]['name']??'Equipo consolidado') ?> · <?= $h($salesReport['caption']) ?></h2>
<?php if(!$id):?>
<nav aria-label="Ver informe individual"><?php foreach($team as $key=>$person):?>
<a class="btn" href="<?= $h($reportUrl($key,$m)) ?>"><?= $h($person['name']) ?> →</a>
<?php endforeach ?></nav>
<?php endif ?>
<?php if(!$salesReport['available']):?><p class="warn">No se pudo consultar el presupuesto. Vuelve a actualizar.</p>
<?php elseif(!$salesReport['assigned']):?><p class="warn">Sin metas asignadas en este período. Cuando se guarden en el dashboard comercial aparecerán al consultar.</p>
<?php else:?><p class="muted">Presupuesto del dashboard comercial · <?= count($salesReport['assigned']) ?> indicadores con meta. <?= $hasResults?'Resultados de meses cerrados.':'El período aún no ha cerrado.' ?></p>
<?php endif ?>
<?php if(isset(\App\Services\SalesReview::EXTERNAL[$id])):?>
<p><?= $h(\App\Services\SalesReview::SUPPORT) ?></p>
<?php elseif($year===2027):?>
<p><?= $h(\App\Services\SalesReview::servicePilot()) ?></p>
<p>Validar metas propias de Ventas para eficacia, eficiencia, efectividad, productividad y cumplimiento de plazos.</p>
<?php endif ?>
<?php if($visible):?>
<div class="scroll"><table>
<thead><tr><th>Actividad</th><th>Meta</th><?php if($hasResults):?><th>Resultado</th><th>Cumplimiento</th><th>Faltan</th><?php endif ?></tr></thead>
<tbody><?php foreach($visible as $code=>$label):?>
<tr><?php foreach(array_slice($salesReport['byCode'][$code],0,$hasResults?5:2) as $j=>$cell):?>
<td class="<?= in_array($cell,['Pendiente','Sin asignar'],true)?'warn':'' ?>"><?= $h($cell) ?><?php if(!$j&&!$m&&isset($plan[$code])&&count($plan[$code])<12):?> · <?= count($plan[$code]) ?>/12 meses<?php endif ?></td>
<?php endforeach ?></tr><?php endforeach ?></tbody></table></div>
<?php endif ?>
<?php $panel=$salesReport['flow'];require __DIR__.'/asesor_precaptacion.php'; ?>
<?php if(isset($plan[57])):?><p>La efectividad mide el paso de precaptación a tarea. Se muestra el porcentaje del último mes del período.</p><?php endif ?>
<?php if($hasResults):?><p class="muted">Las tareas son tickets de Venta. Solo se cuentan precaptaciones y captaciones clasificadas como Venta. Los resultados sin detalle verificable quedan pendientes.</p><?php endif ?>
<?php if($salesReport['available']&&$salesReport['missing']):?><details><summary>Sin asignar en el período (<?= count($salesReport['missing']) ?>)</summary><p><?= $h(implode(' · ',$salesReport['missing'])) ?></p></details><?php endif ?>
<?php if(!$id):?><p>El consolidado incluye la ejecución de toda la línea, incluso de antiguos colaboradores. Las metas corresponden a las asignaciones publicadas. Selecciona un consultor para revisar su gestión.</p><?php endif ?>
<?php if($supervision):?><p>Revisa las brechas de captación y cierre. Acuerda con el consultor una acción medible, fecha y evidencia de cumplimiento.</p><?php endif ?>
<?php if($id):$own=$salesReport['portfolio']; ?>
<h3 id="oferta">Mi oferta actual y acciones de mejora</h3>
<?php if(isset($own['sale'])):?><p>Solo venta · <?= $own['sale'] ?> anuncios a tu cargo. Sin precio · <?= $own['missing'] ?>. <?= $own['missing']?'Completa los precios antes de enviar propuestas.':'Verifica disponibilidad antes de agendar visitas.' ?></p><?php else:?><p>Sin inventario propio conciliado.</p><?php endif ?>
<?php foreach(['saleZones'=>'Venta','mixedZones'=>'Mixtos'] as $key=>$label):if(empty($own[$key]))continue;?>
<p><?= $label ?> · Principales barrios · <?= $h(implode(', ',array_map(static fn($r)=>$r['categoria'].' ('.$r['total'].')',$own[$key]))) ?></p>
<?php endforeach ?>
<?php if($hasResults):?><p>Revisa las tareas abiertas, confirma presupuesto y forma de pago, registra la última oferta y acuerda la fecha del siguiente contacto.</p><?php endif ?>
<?php endif ?>
<?php if($id&&!$supervision):$originCompany=false;$originMonth=$m;require __DIR__.'/captaciones_panel.php';?><a class="btn active sales-download" href="<?= $h($reportUrl($id,$m).'&salesPdf=1') ?>">Descargar informe <?= $m?'mensual':'anual' ?> · PDF</a>
<?php else:?><button type="button" onclick="window.print()">Imprimir informe / Guardar PDF</button><?php endif ?>
</section>
<?php if($plan):?>
<section id="presupuesto">
<h2>Presupuesto mensual · <?= $year ?></h2>
<p>Selecciona un mes para ver su informe. El guion indica que no hay meta registrada.</p>
<div class="scroll"><table>
<thead><tr><th>Período</th><?php foreach($plan as $code=>$targets):?><th><?= $h($salesReport['labels'][$code]) ?></th><?php endforeach ?></tr></thead>
<tbody><?php foreach($months as $n=>$name):?><tr <?= $m===$n?'style="background:#e1f5f0"':'' ?>>
<td><a href="<?= $h($reportUrl($id,$n)) ?>"><?= $h($name) ?></a></td>
<?php foreach($plan as $targets):?><td><?= $h($targets[$n]??'—') ?></td><?php endforeach ?>
</tr><?php endforeach ?></tbody></table></div>
<?php if($m):?><a href="<?= $h($reportUrl($id,0)) ?>">Ver todo el año</a><?php endif ?>
</section>
<?php endif ?>
