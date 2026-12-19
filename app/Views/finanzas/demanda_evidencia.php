<?php
$ev=$j['evidence']??null;
$money=static fn($n)=>$n===null?'—':'$ '.$num($n);
if(!$ev): ?>
<p class="note">El detalle de búsqueda no está disponible para este filtro.</p>
<?php return; endif;
$stats=$ev['stats'];
$summary=['total'=>'Búsquedas','zones'=>'Con barrio','limit'=>'Con tope','lost'=>'No concretadas','declarada'=>'Declaradas','inferida'=>'Inferidas','desconocida'=>'Sin causa'];
if($pricing): ?>
<section>
<?php if($tab==='precios'): ?>
<h2>Presupuesto de los interesados</h2>
<div class="cards"><div>Búsquedas<b><?= $num($stats['total']) ?></b></div><div>Con tope<b><?= $num($stats['limit']) ?></b></div><div>Mediana del tope<b><?= $money($ev['median']) ?></b></div><div>Cobertura<b><?= $pct($stats['limit'],$stats['total']) ?></b></div></div>
<p>Solo se consideran topes positivos. La mediana describe las búsquedas con dato y no determina el precio de mercado.</p>
<p>Referencia separada de las notas · <?= $num($ev['mentions']['all']['prices']??0) ?> con monto. Mediana de importes únicos · <?= $money($ev['mentions']['all']['median']) ?>. Pendiente de validación.</p>
<?php $bars($j['counts']['canon']??[],$stats['total']); ?>
<details><summary>Origen de los topes</summary><?php $bars($ev['sources'],$stats['limit']); ?></details>
<?php else: ?>
<h2>¿El menor canon cotizado superó el presupuesto?</h2>
<p>Se contrasta el tope de cada búsqueda con la alternativa de menor canon cotizado que tiene precio registrado.</p>
<?php if($ev['paired']): $bars(['Por encima del tope'=>$ev['above'],'Dentro del tope'=>$ev['paired']-$ev['above']],$ev['paired']);else: ?><p>No hay pares comparables en la selección.</p><?php endif ?>
<div class="note"><?= $num($stats['total']-$ev['paired']) ?> búsquedas sin ambos valores. Antes de renegociar, confirma si incluyen administración y si el inmueble cumple los requisitos. Esta comparación es preliminar.</div>
<?php endif ?></section>
<?php return; endif ?>
<?php if($tab==='motivos'): ?>
<section id="q2"><h2>Motivos de pérdida</h2>
<p>Solo desistimientos y rechazos, sin entregas vinculadas. Las tareas abiertas, postergadas y por aclarar quedan fuera. Cada búsqueda aparece una vez.</p>
<div class="cards"><?php foreach(['lost','declarada','inferida','desconocida'] as $k): ?><div><?= $summary[$k] ?><b><?= $num($stats[$k]) ?></b></div><?php endforeach ?></div>
<?php if(!$id): ?>
<div class="scroll"><table><thead><tr><th>Consultor</th><?php foreach($summary as $caption): ?><th><?= $caption ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach($ev['team'] as $employee=>$agent): ?><tr><td><?php if($employee): ?><a href="<?= $h($url.'?'.http_build_query(['view'=>'motivos','year'=>$year,'month'=>$month,'advisor'=>$employee]).'#q2') ?>"><?= $h($agent['name']) ?></a><?php else: ?>Sin asignar<?php endif ?></td>
<?php foreach($summary as $k=>$caption): ?><td><?= $num($agent[$k]) ?></td><?php endforeach ?></tr><?php endforeach ?>
<tr><td><strong>Empresa</strong></td><?php foreach($summary as $k=>$caption): ?><td><b><?= $num($stats[$k]) ?></b></td><?php endforeach ?></tr></tbody></table></div>
<?php endif ?>
<p>Se usa el responsable del último ticket de cada búsqueda. Casos aparte por entrega vinculada · <?= $num($stats['linked']) ?>.</p>
<?php foreach(['declarada'=>'Causas declaradas','inferida'=>'Causas inferidas · validar con el historial'] as $kind=>$title): ?>
<details open><summary><?= $title ?> · <?= $stats[$kind] ?></summary>
<?php if($stats[$kind]): $bars($ev['reasons'][$kind],$stats['lost']);else: ?><p>Sin causas de esta clase.</p><?php endif ?></details>
<?php endforeach ?>
<details><summary>Motivos por etapa del embudo</summary><p>También incluyen trámites y esperas. No se suman a los cierres.</p>
<?php foreach(['sin_estudio'=>'Sin estudio','sin_aprobado'=>'Sin aprobación','sin_colocar'=>'Sin entrega vinculada'] as $key=>$stage):
$reasons=$model['motives'][$key]??[]; ?>
<details><summary><?= $stage ?> · <?= $num(array_sum($reasons)) ?></summary><?php $bars($reasons,array_sum($reasons)); ?></details><?php endforeach ?></details>
</section>
<?php elseif($tab==='demanda'): ?>
<details><summary>Barrios y montos en notas de búsquedas no concretadas</summary>
<p>Son menciones detectadas en descripciones y asuntos. Una zona puede corresponder a la oferta y un precio al inmueble anunciado. Valida el ticket antes de orientar una campaña.</p>
<?php $lostNotes=$ev['mentions']['lost']; ?>
<div class="scroll"><table><thead><tr><th>Consultor</th><th>Sin negocio</th><th>Con barrio</th><th>Con monto</th><th>Con ambos</th><th>Monto único</th><th>Mediana COP</th></tr></thead><tbody>
<?php foreach(($id?[]:$ev['team'])+['total'=>['name'=>$who,'median'=>$lostNotes['median']]+$stats] as $agent): if(!$agent['lost'])continue; ?>
<tr><td><?= $h($agent['name']) ?></td><?php foreach(['lost','areaNotes','priceNotes','bothNotes','singlePrice'] as $k): ?><td><?= $num($agent[$k]) ?></td><?php endforeach ?><td><?= $money($agent['median']) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<small>Mediana de menciones con un solo monto por búsqueda. Se excluyen los importes contradictorios. Los conteos de texto y los de campos del sistema pueden solaparse.</small>
<?php if(!empty($lostNotes['districts'])): ?>
<h3>Barrios más mencionados en negocios no concretados</h3>
<?php $bars(array_slice($lostNotes['districts'],0,5,true),$stats['lost']); endif ?>
</details>
<?php elseif($tab==='barrios'): ?>
<section id="q4"><h2>Barrios solicitados</h2>
<?php $districts=$ev['zones'];$mentions=$ev['mentions']['all']['districts']??[]; ?>
<p><?= $num($stats['zones']) ?> de <?= $num($stats['total']) ?> búsquedas con barrio registrado. Una búsqueda puede incluir varias zonas.</p>
<?php if($districts): ?>
<div class="scroll"><table><thead><tr><th>Barrio</th><th>Búsquedas</th><th>Sin negocio</th><th>% sin negocio</th></tr></thead><tbody>
<?php foreach($districts as $district=>$n): $lostCount=$ev['lostZones'][$district]??0; ?>
<tr><td><?= $h($district) ?></td><td><?= $num($n) ?></td><td><?= $num($lostCount) ?></td><td><?= $pct($lostCount,$n) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php endif ?>
<p class="next-step"><?php if($ev['lostZones']): ?>Revisar primero <?= $h(array_key_first($ev['lostZones'])) ?> · <?= $num(max($ev['lostZones'])) ?> búsquedas sin negocio. Verifica el motivo y el canon antes de pedir nuevas captaciones.
<?php else: ?>Confirmar el barrio solicitado en los tickets sin dato antes de priorizar una zona.<?php endif ?></p>
<?php if($mentions): ?><details <?= !$districts?'open':'' ?>><summary>Barrios mencionados en las notas · por confirmar</summary>
<p>La nota puede describir el inmueble ofrecido. Estas menciones no se suman a los barrios solicitados.</p>
<?php $bars(array_slice($mentions,0,5,true),$stats['total']); ?>
<?php if(count($mentions)>5): ?><details><summary>Ver más barrios</summary><?php $bars(array_slice($mentions,5,null,true),$stats['total']); ?></details><?php endif ?></details><?php endif ?>
</section>
<?php elseif($tab==='inmuebles'): ?>
<section id="q3"><h2>Tipo de inmueble solicitado</h2>
<?php $known=$j['coverage']['tipo']??0;$types=$j['counts']['tipo']??[]; ?>
<p><?= $num($known) ?> de <?= $num($stats['total']) ?> búsquedas con tipo registrado.</p>
<?php $bars($types,$stats['total']); ?>
<p class="next-step"><?php if($types): ?>Contrasta la disponibilidad de «<?= $h(array_key_first($types)) ?>» con los barrios y presupuestos solicitados.<?php else: ?>Completa el tipo de inmueble en las tareas antes de orientar la captación.<?php endif ?></p></section>
<?php elseif($tab==='presupuestos'): ?>
<section id="q5"><h2>Presupuesto mensual del cliente</h2>
<p><?= $num($stats['limit']) ?> de <?= $num($stats['total']) ?> búsquedas con tope · Mediana <?= $money($ev['median']) ?></p>
<?php $bars($j['counts']['canon']??[],$stats['total']); ?>
<p class="next-step"><?php if($ev['paired']): ?>En <?= $num($ev['above']) ?> de <?= $num($ev['paired']) ?> búsquedas comparables, incluso la oferta más económica superó el tope. Verifica si incluye administración.<?php else: ?>Confirma el tope y el canon cotizado para comparar ofertas.<?php endif ?></p>
<details><summary>Montos en observaciones · por confirmar</summary><p><?= $num($ev['mentions']['all']['prices']??0) ?> con monto. Mediana de importes únicos · <?= $money($ev['mentions']['all']['median']) ?>.</p></details></section>
<?php endif ?>
<?php if(!empty($ev['findings'])): ?>
<details id="evidencia"><summary>Ver evidencia por ticket · <?= count($ev['findings']) ?></summary>
<p>Casos con tope, barrio, extracción de texto o pérdida. Revisa la fecha, el origen y la confianza antes de usar una inferencia.</p>
<label>Buscar ticket, motivo, consultor o barrio<input type="search" id="findCase"></label><p id="matches" aria-live="polite"></p>
<div class="scroll cases evidence"><table><thead><tr><th>Ticket</th><th>Consultor</th><th>Estado</th><th>Barrio pedido</th><th>Tope</th><th>Motivo y evidencia</th></tr></thead><tbody>
<?php foreach($ev['findings'] as $item): ?>
<tr><td><a href="<?= $h($linkCase($item['id'])) ?>">#<?= $item['id'] ?></a></td><td><?= $h($item['name']) ?></td><td><?= $h($item['state']) ?></td><td><?= $h($item['areas']?:'—') ?></td><td><?= $money($item['limit']) ?><small><?= $h($item['origin']) ?></small></td>
<td><?= $h($item['why']) ?><small><?= $h($item['type']) ?></small><?php if($item['stage']): ?><small>Embudo · <?= $h($item['stage']) ?></small><?php endif ?>
<?php foreach($item['notes'] as $line): ?><small><?= $h($line) ?></small><?php endforeach ?></td></tr>
<?php endforeach ?></tbody></table></div></details><?php endif ?>
