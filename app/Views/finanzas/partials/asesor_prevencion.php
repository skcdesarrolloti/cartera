<?php
$prevention=\App\Services\AdvisorGrowth::prevention($team,$id?[$id=>$agreed[$id]]:$agreed);
$baseTotals=$reductions=$observedTotals=[0,0,0];
foreach($prevention as $item)foreach($item['expected'] as $i=>$num){
    $baseTotals[$i]+=$num;
    $reductions[$i]+=$item['reduce'][$i];
    if(!$item['pooled'])$observedTotals[$i]+=$item['reference'][$i];
}
?>
<section id="prevencion">
<h2>Rechazos y desistimientos · Plan de acción 2027</h2>
<p>Para alcanzar <?= $shownPlan['approved'] ?> aprobaciones se propone recuperar <b><?= array_sum(array_column($prevention,'before')) ?> solicitudes</b>. Con ese volumen aprobado, se necesitan <b><?= array_sum(array_column($prevention,'after')) ?> entregas más</b> que las esperadas con las tasas históricas.</p>
<p class="muted">Cada celda muestra los casos esperados al ritmo de 2026 → límite propuesto para 2027. En verde se indica cuántos casos evitar.</p>
<div class="scroll"><table><thead><tr><th>Asesor</th><th>Rechazos</th><th>Desistimientos iniciales</th><th>Desistimientos tras aprobar</th></tr></thead><tbody>
<?php foreach($id?array_values($prevention):[...array_values($prevention),['name'=>$id?'Total seleccionado':'Empresa','expected'=>$baseTotals,'reduce'=>$reductions]] as $item):?>
<tr><td><?= $h($item['name']) ?><?= !empty($item['pooled'])?' *':'' ?></td>
<?php foreach($item['expected'] as $i=>$baseCount):?>
<td><?= $baseCount ?> → <b><?= $baseCount-$item['reduce'][$i] ?></b><br><small style="color:#006c60">Evitar <?= $item['reduce'][$i] ?></small></td>
<?php endforeach ?></tr><?php endforeach ?></tbody></table></div>
<?php if($id<900000000):?><details><summary>Histórico de enero a noviembre de 2026 y método de cálculo</summary>
<div class="scroll"><table><tr><th>Asesor</th><th>Rechazos</th><th>Desistimientos iniciales</th><th>Tras aprobar</th></tr>
<?php foreach($id?array_values($prevention):[...array_values($prevention),['name'=>$id?'Total propio':'Tres asesoras','reference'=>$observedTotals]] as $item):if(!empty($item['pooled']))continue;?>
<tr><td><?= $h($item['name']) ?></td><?php foreach($item['reference'] as $count):?><td><?= $count ?></td><?php endforeach ?></tr><?php endforeach ?></table></div>
<p>Fuente · Estudios de aseguradora del acuerdo anual. Se aplican las tasas de cada asesora al volumen de estudios y aprobaciones de 2027. Se redondean los casos por asesora. La brecha de aprobación se reparte en proporción a los rechazos y desistimientos iniciales. La de cierre se asigna a desistimientos tras aprobar. Se supone que cada caso recuperado avanza de etapa.</p>
<p>Los aplazados, en espera y aprobados pendientes de entrega quedan separados de las pérdidas. Un caso rescatado en una etapa puede necesitar seguimiento en la siguiente. Las dos brechas no se suman como negocios adicionales.</p></details><?php endif ?>
<p class="muted">* Las nuevas usan las tasas conjuntas de las tres asesoras. Los límites son propuestas de gestión. La aseguradora decide la aprobación.</p>
<h3>Rutina de seguimiento propuesta</h3>
<ul>
<?php if(!$id||$id===5):?><li><b>Jocabeth</b> · Antes de radicar, comprobar codeudor, biometría y soportes. Revisar cada miércoles los aplazados y asignar fecha de subsanación. Registrar motivo en el 100 % de los rechazos.</li><?php endif ?>
<?php if(!$id||$id===1508):?><li><b>Kellys</b> · Confirmar disponibilidad, canon y requisitos con ambas partes antes del estudio. Contactar al aprobado en 24 horas. Entregar a coordinación cada caso abierto con responsable y próxima cita al finalizar abril.</li><?php endif ?>
<?php if(!$id||$id===2837):?><li><b>Mónica</b> · Antes del estudio validar capacidad y documentos con la lista de la aseguradora. Al aprobar, agendar firma y entrega en 24 horas. Revisar dos veces por semana los aprobados sin fecha.</li><?php endif ?>
<?php if(!$id||$id>=900000000):?><li><b>Nuevas consultoras</b> · Desde febrero, validar con una tutora los primeros seis expedientes de cada una. Revisar semanalmente cada rechazo y preparar dos alternativas si se pierde el inmueble.</li><?php endif ?>
<?php if(!$id||false):?><li><b>Coordinación</b> · Cada viernes revisar solicitudes por estado, causa y siguiente acción. Distinguir casos pendientes, rechazados y desistidos. Verificar que cada aprobación tenga responsable.</li><?php endif ?>
</ul></section>
