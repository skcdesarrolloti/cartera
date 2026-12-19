<?php
if(empty($j['groups']['all'][1])): ?>
<p>Sin casos medibles de esta categoría para los filtros seleccionados.</p>
<?php return; endif;
$median=static function($values){
    sort($values);
    $n=count($values);
    return $n?($values[intdiv($n-1,2)]+$values[intdiv($n,2)])/2:null;
};
$duration=static fn($n)=>$n===null?'—':number_format($n,1,',','.').' h';
$timing=static fn($v)=>$duration($median($v)).' · '.count($v);
?>
<section><h2>Cuando el cliente dejó de responder</h2>
<p>Casos inferidos por Reportes entre desistimientos y rechazos sin entrega vinculada. Comparamos con los demás cierres sin éxito del mismo período. La comparación es descriptiva.</p>
<?php foreach([1=>'Sin respuesta',0=>'Otros cierres sin éxito'] as $group=>$labelGroup): ?>
<h3><?= $labelGroup ?></h3>
<div class="scroll"><table><thead><tr><th>Responsable</th><th>Casos</th><th>Primer intento</th><th>Más de 24 h</th><th>Primera cotización</th><th>Más de 24 h</th><th>Sin cotización</th><th>Nuevo intento otro día</th><th>Con historial</th></tr></thead><tbody>
<?php foreach($j['groups'] as $who=>$g): if(!isset($g[$group])||($id&&$who!=='all'))continue;$x=$g[$group]; ?>
<tr><td><?= $h($id?$model['people'][$id]??'Selección':$g['name']) ?></td><td><?= count($x['n']) ?></td>
<td><?= $timing($x['first']) ?></td><td><?= array_sum($x['lateFirst']) ?></td>
<td><?= $timing($x['quote']) ?></td><td><?= array_sum($x['lateQuote']) ?></td>
<td><?= array_sum($x['noQuote']) ?></td><td><?= $timing($x['second']) ?></td><td><?= array_sum($x['history']) ?></td></tr>
<?php endforeach ?></tbody></table></div><br>
<?php endforeach ?>
<small>Mediana en horas corridas · casos medibles. Primer intento y cotización desde la creación. Seguimiento desde el primer intento hasta otro día en Bogotá. Las 24 horas son una referencia de revisión, sin descontar noches ni festivos. No se imputan horas inferidas ni se cuentan mensajes automáticos.</small>
</section>
<section><h2>Continuidad del contacto</h2>
<div class="scroll"><table><thead><tr><th>Responsable</th><th>Grupo</th><th>Dos intentos o más</th><th>Con 24 h hasta cierre</th><th>De ellos, sin otro día</th><th>Retoma tras 48 h</th></tr></thead><tbody>
<?php foreach($j['groups'] as $who=>$g): if($id&&$who!=='all')continue;foreach([1,0] as $group):if(!isset($g[$group]))continue;$x=$g[$group]; ?>
<tr><td><?= $h($id?'Selección':$g['name']) ?></td><td><?= $group?'Sin respuesta':'Otros' ?></td>
<?php foreach(['repeat','eligible','noNext','over48'] as $key): ?><td><?= array_sum($x[$key]) ?></td><?php endforeach ?></tr>
<?php endforeach;endforeach ?></tbody></table></div>
<p>Un cierre administrativo tardío puede ampliar la ventana disponible. Revisar el historial antes de atribuir responsabilidad.</p>
<details><summary>Cobertura por tipo de evento y precisión</summary>
<?php foreach($j['quality'] as $tag=>$counts): ?><p><?= $h($fmt($tag)) ?> · <?php foreach($counts as $name=>$n): ?><?= $h($name) ?> <?= $n ?> · <?php endforeach ?></p><?php endforeach ?>
<?php $bars($j['types'],count($j['tickets'])); ?></details></section>
<section id="historial"><h2>Revisión de <?= count($j['tickets']) ?> tareas</h2>
<label>Buscar ticket, consultor o señal<input id="findCase" type="search"></label><p id="matches" aria-live="polite"></p>
<div class="scroll cases"><table><thead><tr><th>Ticket</th><th>Responsable</th><th>Creación</th><th>Intento</th><th>Cotización</th><th>Intentos</th><th>Retoma</th><th>Señales</th></tr></thead>
<tbody><?php foreach($j['tickets'] as $key=>$case):
$flags=[];
if($case['lateFirst'])$flags[]='Intento >24 h';
if($case['lateQuote'])$flags[]='Oferta >24 h';
if($case['noQuote'])$flags[]='Sin cotización registrada';
if($case['noNext'])$flags[]='Sin otro día';
if($case['over48'])$flags[]='Retoma >48 h';
?>
<tr><td><a href="<?= $h($linkCase($key)) ?>">#<?= $key ?></a></td><td><?= $h($case['name']) ?></td><td><?= $h($case['date']) ?></td>
<td><?= $duration($case['first']) ?></td><td><?= $duration($case['quote']) ?></td><td><?= $case['attempts'] ?></td><td><?= $duration($case['second']) ?></td><td><?= $h(implode(' · ',$flags)?:'—') ?></td></tr>
<?php endforeach ?></tbody></table></div></section>
