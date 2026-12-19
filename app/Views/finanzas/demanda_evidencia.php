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
<section id="q2"><h2>2. ¿Por qué no se concretaron los negocios?</h2>
<p>Solo desistimientos y rechazos, sin entregas vinculadas. Las tareas abiertas, postergadas y por aclarar quedan fuera. Cada búsqueda aparece una vez.</p>
<div class="cards"><?php foreach(['lost','declarada','inferida','desconocida'] as $k): ?><div><?= $summary[$k] ?><b><?= $num($stats[$k]) ?></b></div><?php endforeach ?></div>
<?php if(!$id): ?>
<div class="scroll"><table><thead><tr><th>Consultor</th><?php foreach($summary as $caption): ?><th><?= $caption ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach($ev['team'] as $employee=>$agent): ?><tr><td><?php if($employee): ?><a href="<?= $h($url.'?'.http_build_query(['view'=>'demanda','year'=>$year,'month'=>$month,'advisor'=>$employee]).'#q2') ?>"><?= $h($agent['name']) ?></a><?php else: ?>Sin asignar<?php endif ?></td>
<?php foreach($summary as $k=>$caption): ?><td><?= $num($agent[$k]) ?></td><?php endforeach ?></tr><?php endforeach ?>
<tr><td><strong>Empresa</strong></td><?php foreach($summary as $k=>$caption): ?><td><b><?= $num($stats[$k]) ?></b></td><?php endforeach ?></tr></tbody></table></div>
<?php endif ?>
<p>Se usa el responsable del último ticket de cada búsqueda. Casos aparte por entrega vinculada · <?= $num($stats['linked']) ?>.</p>
<?php foreach(['declarada'=>'Causas declaradas','inferida'=>'Causas inferidas · validar con el historial'] as $kind=>$title): ?>
<details ><summary><?= $title ?> · <?= $stats[$kind] ?></summary>
<?php if($stats[$kind]): $bars($ev['reasons'][$kind],$stats['lost']);else: ?><p>Sin causas de esta clase.</p><?php endif ?></details>
<?php endforeach ?>
<details><summary>Motivos por etapa del embudo</summary><p>También incluyen trámites y esperas. No se suman a los cierres.</p>
<?php foreach(['sin_estudio'=>'Sin estudio','sin_aprobado'=>'Sin aprobación','sin_colocar'=>'Sin entrega vinculada'] as $key=>$stage):
$reasons=$model['motives'][$key]??[]; ?>
<details><summary><?= $stage ?> · <?= $num(array_sum($reasons)) ?></summary><?php $bars($reasons,array_sum($reasons)); ?></details><?php endforeach ?></details>
</section>
<section><h2>Barrios y presupuestos en las búsquedas no concretadas</h2>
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
</section>
<section><h2>Perfil de todas las búsquedas</h2>
<p><?= $num($stats['total']) ?> búsquedas · <?= $num($stats['text']) ?> con datos extraídos del texto por Reportes. Consulta las menciones y su fuente en el detalle si tienes acceso.</p>
<?php foreach(['tipo'=>['q3','3. Tipo de inmueble'],'zona'=>['q4','4. Barrios solicitados'],'canon'=>['q5','5. Presupuesto mensual']] as $metric=>[$anchor,$title]):
$known=$j['coverage'][$metric]??0; ?>
<details id="<?= $anchor ?>"><summary><?= $title ?></summary>
<?php if($metric==='zona'): ?>
<p>Menciones en texto · <?= $num($ev['mentions']['all']['areas']??0) ?> búsquedas. Cada zona cuenta una vez por búsqueda.</p>
<?php $bars($ev['mentions']['all']['districts']??[],$stats['total']); ?>
<?php elseif($metric==='canon'): ?>
<p>Con monto en texto · <?= $num($ev['mentions']['all']['prices']??0) ?>. Mediana de montos únicos · <?= $money($ev['mentions']['all']['median']) ?>.</p>
<?php endif ?>
<h3>Campo del sistema · <?= $num($known) ?> con dato</h3>
<p><?= $num($stats['total']-$known) ?> sin dato. <?= $metric==='zona'?'Una búsqueda puede solicitar varios barrios. Se excluyen las zonas solo ofrecidas o consultadas.':($metric==='canon'?'El canon cotizado no sustituye el presupuesto.':'') ?></p>
<?php $bars($metric==='zona'?$ev['zones']:($j['counts'][$metric]??[]),$stats['total']); ?></details>
<?php endforeach ?>
<?php if(!empty($ev['findings'])): ?>
<details id="evidencia"><summary>Ver evidencia por ticket · <?= count($ev['findings']) ?></summary>
<p>Casos con tope, barrio, extracción de texto o pérdida. Revisa la fecha, el origen y la confianza antes de usar una inferencia.</p>
<label>Buscar ticket, motivo, consultor o barrio<input type="search" id="findCase"></label><p id="matches" aria-live="polite"></p>
<div class="scroll cases evidence"><table><thead><tr><th>Ticket</th><th>Consultor</th><th>Estado</th><th>Barrio pedido</th><th>Tope</th><th>Motivo y evidencia</th></tr></thead><tbody>
<?php foreach($ev['findings'] as $item): ?>
<tr><td><a href="<?= $h($linkCase($item['id'])) ?>">#<?= $item['id'] ?></a></td><td><?= $h($item['name']) ?></td><td><?= $h($item['state']) ?></td><td><?= $h($item['areas']?:'—') ?></td><td><?= $money($item['limit']) ?><small><?= $h($item['origin']) ?></small></td>
<td><?= $h($item['why']) ?><small><?= $h($item['type']) ?></small><?php if($item['stage']): ?><small>Embudo · <?= $h($item['stage']) ?></small><?php endif ?>
<?php foreach($item['notes'] as $line): ?><small><?= $h($line) ?></small><?php endforeach ?></td></tr>
<?php endforeach ?></tbody></table></div></details><?php endif ?></section>
