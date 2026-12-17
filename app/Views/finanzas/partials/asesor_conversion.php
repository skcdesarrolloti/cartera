<?php
use App\Services\AdvisorReview as Funnel;
$rateText=static fn($v)=>isset($v)?Funnel::format(0,$v):'—';
?>
<style>
.conversion-grid td{vertical-align:top;text-align:left;white-space:normal;min-width:155px}
.conversion-grid th{text-align:left}.conversion-grid .track{margin:3px 0 7px}
.conversion-grid td .track i{background:#007e73}.conversion-grid td .track.plan-rate i{background:#23548a}
.conversion-grid .gap{color:#954217;background:#fff3de;padding:2px 6px;border-radius:4px}
</style>
<h2>De las tareas a los negocios · <?= $m?$months[$m]:'Acumulado' ?></h2>
<p class="muted"><b style="color:#007e73">Verde · <?= !$m&&$year===2027&&!$through?'Referencia enero–noviembre de 2026':$h($data['period']) ?></b>
 &nbsp; <b style="color:#23548a">Azul · Plan <?= $m?$months[$m]:($year===2027&&$through?'a '.$months[$through]:'anual') ?> 2027</b>.
 La brecha se expresa en puntos porcentuales.</p>
<div class="scroll"><table class="team-bars conversion-grid"><thead><tr><th>Asesor</th><th>Tareas y solicitudes reales</th><th>Plan 2027</th><th>Estudios por 100 tareas</th><th>Entregas por 100 estudios</th></tr></thead>
<tbody>
<?php foreach($data['funnel'] as $coach):
$baseRow=$coach['actual'];$workload=$baseRow['tasks']??null;$linkedCount=$baseRow['linked']??null;
?>
<tr><td><strong><?= $h($coach['name']) ?></strong></td>
<td><?= $workload??'—' ?> tareas<br><?= $baseRow['total']??'—' ?> estudios<br><?= $baseRow['entregados']??'—' ?> entregas de aprobados
<?php if(isset($linkedCount)):?><br><small><?= $linkedCount ?> tareas con estudio (<?= Funnel::pct($linkedCount,$workload) ?>)</small><?php endif ?></td>
<td><?= $coach['tasks'] ?> tareas<br><?= $coach['studies'] ?> estudios<br><?= $coach['deals'] ?> negocios</td>
<?php foreach($coach['rates'] as $step=>[$observedRate,$expectedRate]):
$scale=max(100,$observedRate??0,$expectedRate??0);?>
<td>
<?php foreach([$observedRate,$expectedRate] as $pos=>$pct):?>
<?= $pos?'Meta':'Real' ?> <strong><?= $rateText($pct) ?></strong>
<span class="track <?= $pos?'plan-rate':'' ?>"><i style="width:<?= round(100*($pct??0)/$scale,2) ?>%"></i></span>
<?php endforeach ?>
<?php if(isset($observedRate,$expectedRate)): $gap=round($expectedRate-$observedRate,2);?>
<small class="<?= $gap>0?'gap':'' ?>"><?= $gap>0?'Subir '.number_format($gap,2,',','.').' pp':'Mantener · cubre la tasa' ?></small>
<?php elseif(!isset($expectedRate)):?><small>Sin meta activa</small><?php else:?><small>Sin base comparable</small><?php endif ?>
<?php if($step===1&&$coach['extra']>0):?><br><small>Con <?= $baseRow['total'] ?> estudios, alcanzar la tasa habría requerido <?= $coach['extra'] ?> entregas más.</small><?php endif ?>
</td>
<?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
<details><summary>Cómo explicar la conversión al asesor</summary>
<p>Una tarea puede originar varias solicitudes. La eficiencia cuenta las tareas con al menos un estudio una sola vez. Para dimensionar el trabajo dividimos todos los estudios entre las tareas. En la segunda gráfica comparamos las entregas de estudios aprobados con los estudios solicitados frente a la relación de negocios y estudios del plan. Una entrega de otro período puede cambiar el número de ocupaciones.</p>
<p>El plan operativo de mercadeo distribuye 3.091 tareas anuales, incluidas 1.824 de mercadeo. En 2026 se usa como referencia el acuerdo comercial de 2027. En la consulta de 2027 se priorizan las metas individuales del dashboard. Los porcentajes se calculan sobre los totales de cada período. Una tasa suficiente por sí sola no garantiza el volumen de negocios.</p></details>
