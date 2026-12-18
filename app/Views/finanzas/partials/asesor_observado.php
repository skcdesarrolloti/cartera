<?php use App\Services\AdvisorReview as Observed; ?>
<h2>De las tareas a las entregas · <?= $h($data['period']) ?></h2>
<p class="muted">Verde · Resultados del período. Cada porcentaje usa los totales de su propia fila. Un guion indica que falta una base comparable.</p>
<div class="scroll"><table class="team-bars"><thead><tr><th>Asesor</th><th>Tareas</th><th>Estudios<br>por tarea</th><th>Aprobados<br>por estudio</th><th>Entregados<br>por aprobado</th><th>Entregas<br>por estudio</th><th>Entregas<br>por tarea</th></tr></thead>
<tbody>
<?php foreach($data['observations'] as $i=>$observedRow):
$measured=$observedRow['actual']; ?>
<tr class="<?= $company&&$i===count($data['observations'])-1?'chosen':'' ?>"><td><?= $h($observedRow['name']) ?></td>
<td><?= isset($measured['tasks'])?number_format($measured['tasks'],0,',','.'):'—' ?>
<?php if(isset($measured['linked'])):?><br><small><?= $measured['linked'] ?> con estudio</small><?php endif ?></td>
<?php foreach($observedRow['rates'] as $idx=>$rate):?>
<td><?php if($idx<3):?><strong><?= $measured[['total','aprobados','entregados'][$idx]]??'—' ?></strong><br><?php endif ?>
<?= isset($rate)?Observed::format(0,$rate):'—' ?>
<?php if(isset($rate)):?><span class="track"><i style="background:#007e73;width:<?= min(100,round($rate,2)) ?>%"></i></span><?php endif ?></td>
<?php endforeach ?></tr><?php endforeach ?></tbody></table></div>
<p class="muted">Las solicitudes se agrupan por el mes del estudio. Una tarea puede generar varios estudios. Las entregas de aprobados pueden diferir de los contratos que iniciaron en el período. <?= $view==='month'?'Las metas del año elegido están en Actividad del período.':'' ?></p>
