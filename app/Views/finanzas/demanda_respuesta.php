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
<div class="scroll"><table><thead><tr><th>Responsable</th><th>Casos</th><th>Primera gestión</th><th>Más de 24 h</th><th>Primera cotización</th><th>Más de 24 h</th><th>Sin cotización</th><th>Retoma otro día</th><th>Con historial</th></tr></thead><tbody>
<?php foreach($j['groups'] as $who=>$g): if(!isset($g[$group])||($id&&$who!=='all'))continue;$x=$g[$group]; ?>
<tr><td><?= $h($id?$model['people'][$id]??'Selección':$g['name']) ?></td><td><?= count($x['n']) ?></td>
<td><?= $timing($x['first']) ?></td><td><?= array_sum($x['lateFirst']) ?></td>
<td><?= $timing($x['quote']) ?></td><td><?= array_sum($x['lateQuote']) ?></td>
<td><?= array_sum($x['noQuote']) ?></td><td><?= $timing($x['second']) ?></td><td><?= array_sum($x['history']) ?></td></tr>
<?php endforeach ?></tbody></table></div><br>
<?php endforeach ?>
<small>Mediana en horas corridas · casos medibles. Primera gestión y cotización desde la creación. La primera gestión de la API puede ser la cotización. Retoma desde esa gestión hasta el siguiente intento humano o llamada saliente en otra fecha de Bogotá. Las 24 horas son una referencia de revisión, sin descontar noches ni festivos. No se imputan horas inferidas ni se cuentan mensajes automáticos.</small>
</section>
<section><h2>Seguimiento después de cotizar</h2>
<p>Primer intento humano o llamada saliente registrada en una fecha posterior a la cotización. Las tres categorías de tiempo y ausencia de registro suman los casos medibles. Más de 7 y 30 días son subconjuntos de más de 48 h.</p>
<div class="scroll"><table><thead><tr><th>Responsable</th><th>Grupo</th><th>Cotizadas</th><th>Hasta 48 h</th><th>Más de 48 h</th><th>Sin otro día</th><th>Más de 7 días</th><th>Más de 30 días</th><th>Visita sin cotización</th><th>Gestión y oferta simultáneas</th></tr></thead><tbody>
<?php foreach($j['groups'] as $who=>$g): if($id&&$who!=='all')continue;foreach([1,0] as $group):if(!isset($g[$group]))continue;$x=$g[$group]; ?>
<tr><td><?= $h($id?'Selección':$g['name']) ?></td><td><?= $group?'Sin respuesta':'Otros' ?></td>
<td><?= count($x['quote']) ?></td><?php foreach(['within','over48','noNext','week','month','visitGap','same'] as $key): ?><td><?= array_sum($x[$key]) ?></td><?php endforeach ?></tr>
<?php endforeach;endforeach ?></tbody></table></div>
<p>La fecha de cierre no siempre está disponible. Una anotación tardía puede ser depuración y el silencio del registro no demuestra abandono. La atribución corresponde al asesor del ticket, no necesariamente al autor de cada evento.</p>
<details><summary>Cobertura por tipo de evento y precisión</summary>
<?php foreach($j['quality'] as $tag=>$counts): ?><p><?= $h($fmt($tag)) ?> · <?php foreach($counts as $name=>$n): ?><?= $h($name) ?> <?= $n ?> · <?php endforeach ?></p><?php endforeach ?>
<?php $bars($j['types'],count($j['tickets'])); ?></details></section>
<section id="historial"><h2>Revisión de <?= count($j['tickets']) ?> tareas</h2>
<label>Buscar ticket, consultor o señal<input id="findCase" type="search"></label><p id="matches" aria-live="polite"></p>
<div class="scroll cases"><table><thead><tr><th>Ticket</th><th>Responsable</th><th>Creación</th><th>Gestión</th><th>Cotización</th><th>Intentos</th><th>Tras oferta</th><th>Señales</th></tr></thead>
<tbody><?php foreach($j['tickets'] as $key=>$case):
$flags=[];
if($case['lateFirst'])$flags[]='Gestión >24 h';
if($case['lateQuote'])$flags[]='Oferta >24 h';
if($case['noQuote'])$flags[]='Sin cotización registrada';
if($case['noNext'])$flags[]='Sin otro día';
if($case['visitGap'])$flags[]='Visita sin cotización';
if($case['over48'])$flags[]='Retoma >48 h';
?>
<tr><td><a href="<?= $h($linkCase($key)) ?>">#<?= $key ?></a></td><td><?= $h($case['name']) ?></td><td><?= $h($case['date']) ?></td>
<td><?= $duration($case['first']) ?></td><td><?= $duration($case['quote']) ?></td><td><?= $case['attempts'] ?></td><td><?= $duration($case['after']) ?></td><td><?= $h(implode(' · ',$flags)?:'—') ?></td></tr>
<?php endforeach ?></tbody></table></div></section>
