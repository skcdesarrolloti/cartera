<?php use App\Services\AdvisorReview as History; ?>
<section id="historico">
<h2>Resultados de <?= $h($who.' · '.$historicalPeriod) ?></h2>
<?php if($message):?><p class="warn"><?= $h($message) ?></p><?php endif ?>
<div class="cards">
<?php foreach(['tasks'=>'Tareas de arriendo','linked'=>'Tareas con estudio','total'=>'Estudios',9=>'Negocios entregados'] as $code=>$label):?>
<div class="card"><?= $label ?><b><?= isset($actual[$code])?number_format($actual[$code],0,',','.'):'—' ?></b></div>
<?php endforeach ?></div>
<p class="muted">Dashboard comercial · Meses cerrados con información disponible. El acuerdo y el plan de mercadeo de 2027 se consultan al elegir ese año.</p></section>
<?php if($view==='annual'):?>
<section id="conversiones"><?php require __DIR__.'/asesor_observado.php'; ?></section>
<section id="fichas"><h2>Evaluación y PDF de <?= $year ?></h2>
<nav><?php foreach([0=>['name'=>'Empresa consolidada']]+$team as $personId=>$person):if(($id&&$id!==$personId)||$personId>=900000000)continue;?>
<a class="btn" href="?<?= $h(http_build_query(['advisor'=>$personId]+$navigation['month'])) ?>"><?= $h($person['name']) ?></a>
<?php endforeach ?></nav></section>
<?php else:?>
<section id="canales"><h2>Tareas por canal · <?= $h($historicalPeriod) ?></h2>
<?php if(!$channels):?><p class="warn">Desglose pendiente de consulta o conciliación con el total de tareas.</p><?php else:?>
<div class="scroll"><table><thead><tr><th>Canal</th><th>Tareas</th><th>Con estudio</th><th>Conversión</th></tr></thead>
<tbody><?php foreach($channels as $channel=>$row):?><tr><td><?= $h($channel) ?></td><td><?= $row['tareas'] ?></td><td><?= $row['con_estudio'] ?></td><td><?= History::pct($row['con_estudio'],$row['tareas']) ?></td></tr><?php endforeach ?></tbody></table></div>
<?php endif ?></section>
<section id="publicidad"><h2>Publicidad de la empresa · <?= $year ?></h2>
<a href="<?= $h($base) ?>/finanzas/presupuesto-gestion/variables/costos-gastos?area_id=<?= (int)$area ?>&amp;presupuesto_anio=<?= $year ?>&amp;cuenta=51951505">Consultar cuenta 51951505</a></section>
<?php endif ?>
