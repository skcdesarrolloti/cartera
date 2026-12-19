<?php
use App\Services\RentalAlertSimulation;
$sim=$j['simulation']??null;
if(!$sim)return;
if($sim['valid']!==$t['tasks']||empty($sim['groups']['all'])): ?>
<p class="note">No se conciliaron todas las tareas. Vuelve a consultar.</p>
<?php return; endif;
$tot=$sim['groups']['all'];
$allNotices=$tot['pre']+$tot['correct']+$tot['super'];
?>
<section><h2>Alertas que habría generado la política de atención</h2>
<p>Simulación histórica de solo lectura. No se enviaron avisos ni se alteraron los tickets.</p>
<div class="cards"><?php foreach(['Avisos totales'=>$allNotices,'Búsquedas con aviso'=>$tot['alerted'],'A supervisor'=>$tot['super'],'Sin respuesta escaladas'=>$tot['candidate']] as $caption=>$n): ?>
<div><?= $caption ?><b><?= $num($n) ?></b></div><?php endforeach ?></div>
<div class="scroll"><table><thead><tr><th>Responsable</th><th>Búsquedas</th><th>Con aviso</th><th>Preventivos</th><th>Correctivos</th><th>Supervisor</th><th>Total avisos</th><th>Ya entregadas entre escaladas</th><th>Sin respuesta escaladas</th></tr></thead><tbody>
<?php foreach($sim['groups'] as $person=>$g): if($id&&$person!=='all')continue; ?>
<tr><td><?= $h($person==='all'?$who:($f['people'][$person]['name']??'Sin asignar')) ?></td>
<?php foreach(['total','alerted','pre','correct','super'] as $metric): ?><td><?= $num($g[$metric]) ?></td><?php endforeach ?>
<td><strong><?= $num($g['pre']+$g['correct']+$g['super']) ?></strong></td><td><?= $num($g['delivered']) ?></td><td><?= $num($g['candidate']) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<small>Una búsqueda puede generar varios avisos. Se agrupan los simultáneos y solo se cuenta la primera intervención del supervisor por búsqueda.</small></section>
<div class="two"><section><h2>Primer motivo de intervención</h2>
<?php foreach(RentalAlertSimulation::RULES as $name=>$steps): ?>
<p><?= $h($name) ?> · <?= $steps[2]===5?'5 min':($steps[2]/60).' h' ?> <strong style="float:right"><?= $num($sim['rules'][$name]??0) ?></strong></p>
<?php endforeach ?></section>
<section><h2>Mes de la primera intervención</h2>
<div class="scroll"><table><tr><th>Mes</th><th>Casos</th></tr>
<?php foreach($sim['months'] as $ym=>$count): ?><tr><td><?= $ym ?></td><td><?= $num($count) ?></td></tr><?php endforeach ?></table></div></section></div>
<section><h2>¿Cuántas entregas adicionales serían posibles?</h2>
<p>De <?= $num($tot['silent']) ?> búsquedas con pérdida inferida por falta de respuesta, <?= $num($tot['candidate']) ?> habrían escalado. Se excluyen entregas y contratos ya vinculados. Un aviso no garantiza rescatar el negocio.</p>
<div class="scroll"><table><thead><tr><th>Responsable</th><th>Sin respuesta</th><th>Escaladas</th><th>Si se rescata 2 %</th><th>Meta · <?= $rate ?></th><th>10 %</th></tr></thead><tbody>
<?php foreach($sim['groups'] as $person=>$g): if(($id&&$person!=='all')||!$g['silent'])continue; ?>
<tr><td><?= $h($person==='all'?$who:($f['people'][$person]['name']??'Sin asignar')) ?></td><td><?= $g['silent'] ?></td><td><?= $g['candidate'] ?></td>
<?php foreach([2,$target,10] as $factor): ?><td><?= $factor===null?'—':number_format($factor*$g['candidate']/100,2,',','.') ?></td><?php endforeach ?></tr>
<?php endforeach ?></tbody></table></div>
<p>Porcentajes ilustrativos de conversión adicional entre los casos escalados sin respuesta. Sin un piloto con grupo comparable no se conoce el efecto de las alertas.</p></section>
<details><summary>Cómo se simula · cobertura y límites</summary>
<p><?= $num($tot['history']) ?> de <?= $num($tot['total']) ?> búsquedas con historial. Bogotá · lunes a viernes de 8 a 12 y 14 a 18, sábado de 8 a 12. Sin domingos ni festivos nacionales. Control cada cinco minutos. Cumplir en el límite no genera alerta.</p>
<p>Primera gestión a los 30, 60 y 120 minutos. Cotización a las 1, 2 y 4 horas. Seguimiento a las 6, 8 y 16 horas desde la primera oferta. Estancamiento a las 12 y 16 horas desde la creación o último avance. Cada nivel por regla se cuenta una vez. Empates del supervisor se resuelven en el orden de la tabla.</p>
<p>Se toma la creación como inicio del control de asignación si la solicitud es anterior. Se usan eventos con hora verificable, hasta la última evidencia, corte de meses cerrados, estudio, cierre o pausa identificable. Una cita registrada se usa como avance aproximado. No se reconstruyen reactivaciones, consentimientos, excepciones de oferta o compromisos que no constan. Puede haber alertas omitidas o aparentes, especialmente tras la depuración histórica. La atribución usa el último responsable del ticket.</p>
</details>
<section id="historial"><h2>Agenda simulada de supervisión</h2>
<label>Buscar ticket, consultor, mes, motivo o «Rescate»<input type="search" id="findCase"></label><p id="matches" aria-live="polite"></p>
<div class="scroll cases"><table><thead><tr><th>Ticket</th><th>Fecha y hora</th><th>Consultor</th><th>Primera alerta al supervisor</th><th>Estado actual</th><th>Revisión</th></tr></thead><tbody>
<?php foreach($sim['cases'] as $ticket=>$item): ?><tr><td><a href="<?= $h($linkCase($ticket)) ?>">#<?= (int)$ticket ?></a></td><td><?= $item['date'] ?></td><td><?= $h($item['name']) ?></td><td><?= $h($item['rule']) ?></td><td><?= $h($item['state']) ?></td><td><?= $item['candidate']?'Rescate potencial':'—' ?></td></tr><?php endforeach ?>
</tbody></table></div></section>
