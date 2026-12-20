<section data-panel="desarrollo" id="desarrollo">
<h2>Desempeño y desarrollo comercial · <?= $h($data['name'].' · '.$data['period']) ?></h2>
<?php if($error):?><p class="warn"><?= $h($error) ?></p><?php endif ?>
<?php foreach($versions as $v):
    $record=json_decode($v['contenido'],true);
    if(!isset($record['reviewed']))continue; ?>
<p><a class="report-link" href="?view=month&amp;advisor=<?= $id ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?>&amp;pdf=<?= (int)$v['version'] ?>">Descargar PDF revisado · v<?= (int)$v['version'] ?></a> <?= $h($record['reviewed']) ?></p>
<?php if($canReview&&isset($record['meeting'])):?><p><a href="?view=month&amp;advisor=<?= $id ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?>&amp;pdf=<?= (int)$v['version'] ?>&amp;guide=1">Guía y acta privadas · v<?= (int)$v['version'] ?></a></p><?php endif ?>
<?php endforeach ?>
<?php if($id&&!$m&&!empty($data['actual'])):?>
<p><a class="report-link" href="?view=month&amp;advisor=<?= $id ?>&amp;year=<?= $year ?>&amp;month=0&amp;preview=<?= $h($nonce) ?>">Descargar informe completo del año · PDF</a></p>
<p>El informe cubre los meses cerrados. Incluye avance anual, resultados, demanda, atención y gráficas. Selecciona un mes para revisar los acuerdos de esa reunión.</p>
<?php elseif(empty($data['development'])):?>
<p>Selecciona un consultor y un mes cerrado con resultados para preparar el informe.</p>
<?php else: $dev=$data['development']; ?>
<p>Vista actual · <a href="?view=month&amp;advisor=<?= $id ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?>&amp;development=1&amp;preview=<?= $h($nonce) ?>">Descargar informe completo · Borrador</a> · <?= $h($data['source'].' · '.$data['date']) ?></p>
<?php if($canReview&&isset($dev['questions'])):?>
<p><a class="report-link" href="?view=month&amp;advisor=<?= $id ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?>&amp;guide=1&amp;preview=<?= $h($nonce) ?>">Guía del supervisor · PDF</a> <a href="#reunion" onclick="event.preventDefault();document.getElementById('reunion').scrollIntoView()">Preparar reunión</a></p>
<?php endif ?>
<?php if(empty($supervision)):?><nav class="consultant-links" aria-label="Explorar el mes del consultor">
<?php foreach(\App\Services\RentalDemand::GROUPS as $label=>$items):?>
<details><summary><?= $h($label) ?></summary>
<?php foreach($items as $key=>$title):if($key==='cierres')continue;?>
<a href="<?= $h($base.\App\Controllers\RentalDemandController::PATH.'?'.http_build_query(['view'=>$key,'advisor'=>$id,'year'=>$year,'month'=>$m])) ?>"><?= $h($title) ?></a>
<?php endforeach ?></details><?php endforeach ?></nav><?php endif ?>
<?php if(!empty($dev['carry'])):?><h3>Compromisos del mes anterior</h3>
<?php foreach($dev['carry'] as $g):?><p><?= $h(\App\Services\AdvisorMeeting::describe($g)) ?></p><?php endforeach;endif ?>
<?php if(isset($dev['progress'])):?>
<h3>Avance anual al cierre de <?= $h($data['period']) ?></h3>
<div class="sheet"><table><thead><tr><th>Actividad</th><th>Acumulado real</th><th>Meta al corte</th><th>Cumplimiento</th><th>Meta anual</th><th>Avance anual</th><th>Falta anual</th></tr></thead>
<tbody><?php foreach($dev['progress']['rows'] as $row):?><tr><?php foreach($row as $cell):?><td><?= $h($cell) ?></td><?php endforeach ?></tr><?php endforeach ?></tbody></table></div>
<p>El acumulado llega hasta el mes seleccionado. Las series incompletas se indican con un guion.</p>
<article class="director-letter"><h3>Mensaje de Dirección Comercial</h3>
<?php foreach($dev['progress']['letter'] as $paragraph):?><p><?= $h($paragraph) ?></p><?php endforeach ?></article>
<?php endif ?>
<?php foreach([
['Resultados',['Actividad','Mes anterior','Resultado','Meta','Ejecución','Faltan'],$dev['activity']],
['Indicadores',['Indicador','Cálculo','Resultado','Referencia'],$dev['rates']],
['Atención · metas piloto',['Plazo hábil','En plazo','Resultado','Objetivo','Casos faltantes'],$dev['service']],
['Barrios para validar',['Barrio','Pedidos','Solo notas','Sin negocio','Acción'],$dev['zones']]
] as [$title,$columns,$rows]):?>
<h3><?= $title ?></h3>
<?php if(!$rows):?><p>Sin información suficiente para priorizar barrios.</p><?php continue;endif ?>
<div class="sheet"><table><thead><tr><?php foreach($columns as $col):?><th><?= $col ?></th><?php endforeach ?></tr></thead>
<tbody><?php foreach($rows as $row):?><tr><?php foreach($row as $cell):?><td><?= $h($cell) ?></td><?php endforeach ?></tr><?php endforeach ?></tbody></table></div>
<?php endforeach ?>
<p>* El 20 % de eficiencia y los plazos son propuestas para todo el equipo de arriendos. La efectividad esperada usa las metas de entregas y estudios. El guion indica base pendiente.</p>
<details><summary>Cómo interpretar la atención y los barrios</summary>
<p>Eficiencia usa la serie completa. Atención excluye captados, recaptados, vendidos y duplicados. Gestión y cotización desde la creación, incluidos los tickets sin tiempo registrado. Retoma desde la cotización, excluidos avances previos, avances en plazo y casos sin base. Horario de Bogotá de lunes a viernes de 8 a 12 y 14 a 18, sábado de 8 a 12, salvo festivos. Verifica la actuación del asesor antes de valorar el servicio.</p>
<p>Se muestran hasta cuatro barrios del período, priorizando las brechas de oferta de la empresa. Confirma las menciones en notas antes de captar. Un cliente puede mencionar varios barrios.</p></details>
<?php foreach(['Resultados · Gestión inmobiliaria'=>'extra','Demanda'=>'demand'] as $label=>$sectionKey):?>
<h3><?= $h($label) ?></h3><div class="sheet"><table><tbody>
<?php foreach($dev[$sectionKey]??[] as $caption=>$value):?><tr><th><?= $h($caption) ?></th><td><?= $h($value) ?></td></tr><?php endforeach ?>
</tbody></table></div><?php endforeach ?>
<p>Captaciones y precaptaciones son volúmenes del período. Para verificar la conversión individual se necesita identificar el inmueble en ambas etapas.</p>
<h3>Atención y seguimiento</h3>
<?php foreach($dev['findings'] as $s):?><p><?= $h($s) ?></p><?php endforeach ?>
<?php if(!empty($dev['review'])):?><details><summary>Diagnóstico individual y acciones por sección</summary>
<?php foreach($dev['review'] as $topic=>$body):?><p><b><?= $h($topic) ?></b> · <?= $h($body) ?></p><?php endforeach ?></details><?php endif ?>
<h3>Plan sugerido para el próximo mes</h3>
<?php foreach($dev['plan'] as $owner=>$step):?><p><strong><?= $h($owner) ?></strong> · <?= $h($step) ?></p><?php endforeach ?>
<?php if($canReview):?>
<?php if($year===(int)date('Y')):?><p><a href="?view=supervision&amp;advisor=<?= $id ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?>&amp;pipeline=<?= $h($nonce) ?>">Cruzar pendientes actuales con inventario y brecha al corte</a></p><?php endif ?>
<form method="post" action="#desarrollo" id="reunion">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="nonce" value="<?= $h($nonce) ?>"><input type="hidden" name="approve" value="1">
<?php require __DIR__.'/asesor_reunion.php'; ?>
<h3>Contenido compartido con el consultor</h3>
<?php foreach($fields as $j=>$label):?><label><?= $h($label) ?><textarea name="note<?= $j ?>" maxlength="1200" required><?= $h($notes[$label]) ?></textarea></label><?php endforeach ?>
<label class="review-check"><input type="checkbox" required name="checked" value="1">Revisé las cifras, los datos pendientes y el compromiso con su responsable y fecha.</label>
<button>Guardar revisión y habilitar PDF revisado</button></form>
<?php elseif(!empty($manager)&&!$supervision):?><p><a class="btn" href="?view=supervision&amp;year=<?= $year ?>&amp;advisor=<?= $id ?>&amp;month=<?= $m ?>#reunion">Ir a Supervisión para revisar la reunión</a></p>
<?php else:?><p>El supervisor o la gerencia habilita la versión revisada al confirmar las cifras y guardar los compromisos.</p><?php endif ?>
<?php endif ?></section>
