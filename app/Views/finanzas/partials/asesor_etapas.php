<?php
use App\Services\AdvisorReview as Steps;
$showPast=$view==='month'||!$selectedPlan;
?>
<style>
.steps td,.steps th{padding:10px;vertical-align:top;white-space:normal;min-width:106px}
.steps td:first-child,.steps th:first-child{position:sticky;left:0;background:#f1f6fa;min-width:130px}
.steps .company td{background:#e2f3ef;font-weight:700}
.steps b,.steps small{display:block}.steps b{font-size:17px}
.steps .target{color:#16558b;font-weight:650}
.steps .rail{height:6px;background:#e4ecf3;display:block;border-radius:3px;margin:4px 0}
.steps .rail i{height:100%;display:block;background:#2166a0;border-radius:3px}
.steps .prior{color:#006f65}.steps .prior i{background:#008273}
</style>
<div class="scroll"><table class="steps"><thead><tr><th>Asesor</th><th>Tareas</th><th>Tarea → Estudio</th><th>Estudio → Aprobado*</th><th>Aprobado → Entrega</th><th>Estudio → Entrega</th><th>Tarea → Entrega</th></tr></thead>
<tbody>
<?php foreach($stageRows as $sid=>$stageRow):?>
<tr class="<?= $sid==='company'?'company':'' ?>"><td><?= $h($stageRow['name']) ?></td>
<td><b><?= number_format($stageRow['tasks'],0,',','.') ?></b><?php if(isset($stageRow['actual']['tasks'])):?><small>Base <?= $stageRow['actual']['tasks'] ?></small><?php endif ?></td>
<?php foreach($stageRow['stages'] as $idx=>[$past,$future]):?>
<td><?php if($idx<3):$quantity=$stageRow[['studies','approved','deals'][$idx]];?>
<b><?= $quantity??'—' ?></b><?php endif ?>
<span class="target"><?= isset($future)?Steps::format(0,$future):'—' ?></span>
<span class="rail"><i style="width:<?= min(100,round($future??0,2)) ?>%"></i></span>
<?php if($showPast&&isset($past)):?>
<small class="prior">Base <?= Steps::format(0,$past) ?><span class="rail"><i style="width:<?= min(100,round($past,2)) ?>%"></i></span></small>
<?php if(isset($future)&&round($future-$past,2)>0):?><small style="color:#924613">Subir <?= number_format($future-$past,2,',','.') ?> pp</small><?php endif ?>
<?php endif ?></td><?php endforeach ?></tr>
<?php endforeach ?></tbody></table></div>
<p class="muted">Azul · Meta 2027. <?= $showPast?'Verde · Base disponible. «pp» indica puntos porcentuales.':'' ?> *Aprobaciones propuestas. Las dos últimas columnas resumen el recorrido. Una tarea puede originar varios estudios. El guion indica que falta una base o que no hay meta activa.</p>
