<h2>De las tareas a los negocios · <?= $m?$months[$m]:'Acumulado' ?></h2>
<p class="muted"><b style="color:#007e73">Verde · <?= !$m&&$year===2027&&!$through?'Referencia enero–noviembre de 2026':$h($data['period']) ?></b>
 &nbsp; <b style="color:#23548a">Azul · Plan <?= $m?$months[$m]:($year===2027&&$through?'a '.$months[$through]:'anual') ?> 2027</b>.
 La brecha se expresa en puntos porcentuales.</p>
<?php
$stageRows=$data['funnel'];
if(isset($data['funnelTotal']))$stageRows['company']=$data['funnelTotal'];
require __DIR__.'/asesor_etapas.php';
?>
<details open><summary><?= !$m&&!$through?'Referencia de enero a noviembre de 2026 y esfuerzo de cierre':'Resultados y esfuerzo de cierre' ?></summary>
<div class="scroll"><table><thead><tr><th>Asesor</th><th>Tareas</th><th>Con estudio</th><th>Estudios</th><th>Aprobados</th><th>Entregados de aprobados</th><th>Entregas adicionales*</th></tr></thead><tbody>
<?php foreach($stageRows as $coach):$baseRow=$coach['actual'];?>
<tr><td><?= $h($coach['name']) ?></td>
<?php foreach(['tasks','linked','total','aprobados','entregados'] as $metric):?>
<td><?= $baseRow[$metric]??'—' ?><?= $metric==='linked'&&isset($baseRow['linked'],$baseRow['tasks'])?' ('.\App\Services\AdvisorReview::pct($baseRow['linked'],$baseRow['tasks']).')':'' ?></td>
<?php endforeach ?><td><?= $coach['extra']??'—' ?></td></tr>
<?php endforeach ?></tbody></table></div>
<small>*Entregas adicionales necesarias para alcanzar la tasa de estudios a entregas con el mismo volumen observado.</small></details>
<details><summary>Cómo explicar la conversión al asesor</summary>
<p>Una tarea puede originar varias solicitudes. La eficiencia cuenta las tareas con al menos un estudio una sola vez. Para dimensionar el trabajo dividimos todos los estudios entre las tareas. En la columna de estudios a entregas comparamos las entregas de estudios aprobados con los estudios solicitados frente a la relación de negocios y estudios del plan. Una entrega de otro período puede cambiar el número de ocupaciones.</p>
<p>El plan operativo de mercadeo distribuye 3.091 tareas anuales, incluidas 1.824 de mercadeo. En 2026 se usa como referencia el acuerdo comercial de 2027. En la consulta de 2027 se priorizan las metas individuales del dashboard. Los porcentajes se calculan sobre los totales de cada período. Una tasa suficiente por sí sola no garantiza el volumen de negocios.</p></details>
