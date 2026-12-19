<?php
if(empty($j['groups']['all'])): ?>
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
<section><h2>Sin respuesta frente a entregas · horas hábiles</h2>
<p>Tickets creados en el período. Se compara el motivo inferido «El cliente dejó de responder» con el estado comercial «Entregado». Las diferencias no demuestran causalidad.</p>
<div class="note"><b>Horario provisional de Bogotá</b> · Lunes a viernes de 8 a 12 y 14 a 18. Sábado de 8 a 12. Domingos y festivos nacionales excluidos. Las pausas internas de cada tarea no se descuentan.</div>
<p>Las columnas de tiempo muestran mediana y número de casos medibles. Las referencias de 1, 4 y 8 horas son propuestas de seguimiento.</p>
<?php
$sections=[
    'Atención y cotización'=>['first'=>'Primera gestión','lateFirst'=>'Más de 1 h','quote'=>'Primera cotización','lateQuote'=>'Más de 4 h','noQuote'=>'Sin cotización','history'=>'Con historial'],
    'Después de la primera cotización'=>['after'=>'Retoma','within'=>'Hasta 8 h','over8'=>'Más de 8 h','advanced'=>'Avance en 8 h','noNext'=>'Sin retoma','prior'=>'Avance anterior','same'=>'Gestión y oferta simultáneas']
];
foreach($sections as $heading=>$columns): ?>
<h3><?= $heading ?></h3>
<div class="scroll"><table><thead><tr><th>Consultor</th><th>Grupo</th><th>Casos</th>
<?php foreach($columns as $caption): ?><th><?= $caption ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach($j['groups'] as $who=>$g): if($id&&$who!=='all')continue;
foreach([1=>'Sin respuesta',0=>'Entregadas'] as $group=>$groupTitle): if(!isset($g[$group]))continue;$x=$g[$group]; ?>
<tr><td><?= $h($id?($model['people'][$id]??'Selección'):$g['name']) ?></td><td><?= $groupTitle ?></td><td><?= count($x['n']) ?></td>
<?php foreach($columns as $metric=>$caption): ?><td><?= in_array($metric,['first','quote','after'],true)?$timing($x[$metric]):array_sum($x[$metric]) ?></td><?php endforeach ?>
</tr><?php endforeach;endforeach ?></tbody></table></div><br>
<?php endforeach ?>
<p>Gestión y cotización se miden desde la creación de la tarea. La primera gestión registrada puede ser la cotización. No acredita que el cliente contestó.</p>
<p>Retoma es el primer intento humano o llamada saliente posterior a la oferta, incluso el mismo día, antes de estudio o, si falta esa fecha, de entrega. Avance en 8 h identifica los casos que pasaron a esa etapa sin requerir otro intento registrado. Se separan los avances anteriores a la cotización.</p>
<p>Sin retoma indica falta de otro intento documentado en esa ventana. La ausencia de registro no demuestra abandono. Una anotación tardía puede corresponder a depuración. El responsable del ticket puede ser distinto del autor del evento.</p>
<details><summary>Cobertura de sin respuesta por tipo de evento y precisión</summary>
<?php foreach($j['quality'] as $tag=>$counts): ?><p><?= $h($fmt($tag)) ?> · <?php foreach($counts as $name=>$n): ?><?= $h($name) ?> <?= $n ?> · <?php endforeach ?></p><?php endforeach ?>
<?php $bars($j['types'],count($j['groups']['all'][1]['n']??[])); ?></details></section>
<section id="historial"><h2>Revisión de <?= count($j['tickets']) ?> tareas</h2>
<label>Buscar ticket, consultor o señal<input id="findCase" type="search"></label><p id="matches" aria-live="polite"></p>
<div class="scroll cases"><table><thead><tr><th>Ticket</th><th>Grupo</th><th>Responsable</th><th>Creación</th><th>Gestión</th><th>Cotización</th><th>Intentos</th><th>Tras oferta</th><th>Señales</th></tr></thead>
<tbody><?php foreach($j['tickets'] as $key=>$case):
$flags=[];
if($case['lateFirst'])$flags[]='Gestión >1 h';
if($case['lateQuote'])$flags[]='Oferta >4 h';
if($case['noQuote'])$flags[]='Sin cotización registrada';
if($case['noNext'])$flags[]='Sin retoma';
if($case['visitGap'])$flags[]='Visita sin cotización';
if($case['over8'])$flags[]='Retoma >8 h';
if($case['advanced'])$flags[]='Avance en 8 h';
?>
<tr><td><a href="<?= $h($linkCase($key)) ?>">#<?= $key ?></a></td><td><?= $case['cohort'] ?></td><td><?= $h($case['name']) ?></td><td><?= $h($case['date']) ?></td>
<td><?= $duration($case['first']) ?></td><td><?= $duration($case['quote']) ?></td><td><?= $case['attempts'] ?></td><td><?= $duration($case['after']) ?></td><td><?= $h(implode(' · ',$flags)?:'—') ?></td></tr>
<?php endforeach ?></tbody></table></div></section>
