<?php
$report=$quality['report']??null;
$series=$report['monthly']??[];
$tot=$report['total']??null;
$context=$quality['context']??[];
$labels=['timely'=>'Respuesta oportuna','fit'=>'Oferta adecuada','follow'=>'Seguimiento cumplido','denied'=>'Pausa no acordada','negative'=>'Atención influyó en contra'];
$ratesQ=static function(array $r,string $k)use($pct,$num){
    [$a,$b]=match($k){
        'participation'=>[$r['answered'],$r['sent']],
        'agreement'=>[$r['match'],$r['match']+$r['diff']],
        default=>[$r[$k],$r[$k.'N']]
    };
    return $b?$pct($a,$b).'<small style="display:block">'.$num($a).' / '.$num($b).'</small>':'—';
};
$periods=$month?[$month]:range(1,12);
$qualityNotice=$quality['notice']??'Encuestas pendientes de integración.';
?>
<section id="quality">
<h2>Calidad del servicio · <?= $h($who) ?></h2>
<p><?= $sales?'Ventas':'Arriendos' ?> · <?= $h($label) ?> · Cierres y postergaciones por fecha del evento en Bogotá.</p>
<?php if($qualityNotice): ?><p class="note"><?= $h($qualityNotice) ?></p>
<?php elseif(count($series)<($month?1:$cut)): ?><p class="note">Cobertura parcial. El acumulado solo incluye meses informados por Calidad.</p><?php endif ?>
<div class="cards">
<div>Participación <?= $help('Encuestas respondidas ÷ invitaciones con entrega confirmada por el canal. Una invitación en cola todavía no cuenta.') ?><b><?= $series?$ratesQ($tot,'participation'):'Pendiente' ?></b></div>
<div>Coincidencia <?= $help('Respuestas coincidentes ÷ respuestas comparables. Una diferencia en resultado, motivo o acuerdo de pausa cuenta una sola vez. Los pares incompletos sin diferencias quedan sin base.') ?><b><?= $series?$ratesQ($tot,'agreement'):'Pendiente' ?></b></div>
<div>Con diferencias<b><?= $series?$num($tot['diff']):'Pendiente' ?></b></div>
<div>Por revisar<b><?= $series?$num($tot['todo']):'Pendiente' ?></b></div>
</div>
<small>La falta de respuesta no equivale a satisfacción. Una discrepancia requiere revisar el historial antes de atribuir responsabilidad.</small>
</section>
<section><h2>Indicadores mensuales <?= $help('Cada encuesta corresponde a un evento único. Una pausa y un cierre de la misma búsqueda son dos experiencias distintas. Cada porcentaje usa las respuestas válidas de su propia pregunta. El acumulado se recalcula con los totales.') ?></h2>
<div class="scroll"><table><thead><tr><th>Mes</th><th>Cierres</th><th>Pausas</th><th>Participación</th><th>Coincidencia</th><th>Diferencias</th><th>Sin base</th><th>Por revisar</th><?php foreach($labels as $caption): ?><th><?= $caption ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach(array_merge($periods,(!$month&&$series)?[0]:[]) as $m): $row=$m?($series[$m]??null):$tot; ?>
<tr><td><?= $m?$months[$m]:'Acumulado' ?></td>
<?php if(!$row): ?><td colspan="12" style="text-align:left"><?= $m>$cut?'Período sin cerrar':'Encuestas pendientes' ?></td>
<?php else: ?><td><?= $num($row['closed']) ?></td><td><?= $num($row['paused']) ?></td>
<td><?= $ratesQ($row,'participation') ?></td><td><?= $ratesQ($row,'agreement') ?></td>
<?php foreach(['diff','unknown','todo'] as $k): ?><td><?= $num($row[$k]) ?></td><?php endforeach ?>
<?php foreach($labels as $key=>$caption): ?><td><?= $ratesQ($row,$key) ?></td><?php endforeach;endif ?></tr>
<?php endforeach ?></tbody></table></div>
<?php if($series): ?>
<p>Invitaciones entregadas <b><?= $num($tot['sent']) ?></b> · Respondidas <b><?= $num($tot['answered']) ?></b> · Entregadas sin respuesta <b><?= $num($tot['sent']-$tot['answered']) ?></b> · Omitidas <?= $num($tot['omitted']) ?> · Vencidas <?= $num($tot['expired']) ?></p>
<p>Según el cliente · Directo con propietario <b><?= $num($tot['direct']) ?></b> · Con otra inmobiliaria <b><?= $num($tot['other']) ?></b></p>
<?php endif ?></section>
<?php if(!$id&&$manager): ?>
<section><h2>Comparativo por consultor</h2><div class="scroll"><table><thead><tr><th>Consultor</th><th>Respondidas</th><th>Coincidencia</th><th>Diferencias</th><th>Pausa no acordada</th><th>Por revisar</th></tr></thead><tbody>
<?php foreach(($model['people']??[])+(isset($report['team'][0])?[0=>'Sin asignar']:[]) as $person=>$name): $r=$report['team'][$person]??null; ?>
<tr><td><?php if($person): ?><a href="<?= $h($url.'?'.http_build_query(['view'=>'calidad','line'=>$sales?'venta':'arriendo','advisor'=>$person,'year'=>$year,'month'=>$month])) ?>"><?= $h($name) ?></a><?php else: ?>Sin asignar<?php endif ?></td>
<?php if(!$r): ?><td colspan="5" style="text-align:left"><?= $series?'Sin eventos informados':'Pendiente' ?></td>
<?php else: ?><td><?= $num($r['answered']) ?></td><td><?= $ratesQ($r,'agreement') ?></td><td><?= $num($r['diff']) ?></td><td><?= $ratesQ($r,'denied') ?></td><td><?= $num($r['todo']) ?></td><?php endif ?></tr>
<?php endforeach ?></tbody></table></div></section>
<?php endif ?>
<section><h2>Conciliación de respuestas</h2>
<?php if(!$series): ?><p>Al recibir encuestas se compararán el resultado, el motivo y, en las postergaciones, si el cliente acordó la pausa.</p>
<?php else: ?><p><?= $num($tot['match']) ?> coinciden · <?= $num($tot['diff']) ?> difieren · <?= $num($tot['unknown']) ?> sin base comparable · <?= $num($tot['reviewed']) ?> revisadas.</p>
<?php if($manager&&!empty($report['cases'])):
$terms=['skc'=>'Con SKC','directo'=>'Directo','otra'=>'Otra inmobiliaria','externo'=>'Otra vía','busca'=>'Sigue buscando','pausa'=>'Pausa','desiste'=>'Desistió','desconocido'=>'Sin confirmar','na'=>'Sin dato','si'=>'Sí','no'=>'No','precio'=>'Precio','inventario'=>'Inmueble','requisitos'=>'Requisitos','servicio'=>'Servicio','personal'=>'Personal','propietario'=>'Propietario','otro'=>'Otro'];
?>
<label>Buscar por ticket, consultor o resultado<input type="search" id="findCase"></label><p id="matches" aria-live="polite"></p>
<div class="scroll cases"><table><thead><tr><th>Ticket</th><th>Mes</th><th>Consultor</th><th>Evento</th><th>Pregunta</th><th>Consultor declaró</th><th>Cliente respondió</th><th>Conciliación</th><th>Revisión</th></tr></thead><tbody>
<?php foreach($report['cases'] as $case): $scores=$case['counts']; ?>
<tr><td>#<?= $case['ticket'] ?></td><td><?= $months[$case['month']] ?></td><td><?= $h($model['people'][$case['person']]??'Sin asignar') ?></td><td><?= $case['action']==='cierre'?'Cierre':'Postergación' ?></td>
<?php foreach(['question','internal','client','flag'] as $column): ?><td><?php foreach($case['flags'] as $field=>$flag): ?><div><?= $h(match($column){
'question'=>['resultado'=>'Resultado','motivo'=>'Motivo','pausa'=>'Pausa acordada'][$field],
'flag'=>['match'=>'Coincide','diff'=>'Difiere','unknown'=>'Sin base'][$flag],
default=>$terms[$case[$column][$field]??'na']??'Sin dato'}) ?></div><?php endforeach ?></td><?php endforeach ?>
<td><?= $scores['reviewed']?'Revisada':($scores['todo']?'Por revisar':'Sin señal') ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php endif;endif ?></section>
<?php if($context): ?><details <?= !$series?'open':'' ?>><summary>Contexto comercial · tareas por mes de creación</summary>
<p>Estado actual de los tickets de Reportes, incluidos cierres administrativos. Estas cantidades no indican cuántas encuestas se enviaron ni se usan para calcular la participación.</p>
<div class="scroll"><table><tr><th>Mes</th><th>Actualmente cerradas</th><th>Actualmente postergadas</th></tr>
<?php foreach($periods as $m): if($m>$cut)continue; ?><tr><td><?= $months[$m] ?></td><td><?= $num($context[$m]['Cerrado']??null) ?></td><td><?= $num($context[$m]['Postergado']??null) ?></td></tr><?php endforeach ?>
</table></div></details><?php endif ?>
<details><summary>Academia · Cómo leer la calidad del servicio</summary>
<p>Respuesta oportuna, oferta adecuada y seguimiento muestran respuestas afirmativas sobre quienes contestaron sí o no. Pausa no acordada mide respuestas negativas sobre pausas con respuesta válida. Influencia en contra mide opiniones negativas entre las que precisaron si el servicio influyó. Un guion indica que no hay denominador.</p>
<p>Una persona puede decir que recibió buena atención y haber arrendado por fuera. Contrasta los motivos y fechas con el historial. La encuesta es independiente de las alertas simuladas y de la meta del 7 % de recuperación.</p>
<p>Datos por mes del cierre o de la postergación, hasta el último mes cerrado. Actualización al consultar o cada 15 minutos con la pestaña activa sin cambios de filtros.</p></details>
