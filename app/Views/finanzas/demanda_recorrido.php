<?php
$j=$journey??[];
$linkCase=static fn($ticket)=>$url.'?'.http_build_query(['view'=>'cierres','year'=>$year,'month'=>$month,'advisor'=>$id,'ticket'=>$ticket]).'#historial';
$fmt=static fn($s)=>is_string($s)&&$s!==''?str_replace('_',' ',$s):'—';
$stamp=static fn($s)=>is_string($s)?str_replace('T',' ',substr($s,0,16)):'—';
if(isset($j['warning'])): ?><div class="note"><?= $h($j['warning']) ?></div><?php endif;
if(isset($j['valid'])&&$j['valid']!==$t['tasks']): ?>
<div class="note">El detalle devuelve <?= $num($j['valid']) ?> tareas válidas y el embudo <?= $num($t['tasks']) ?>. Actualiza antes de comparar.</div>
<?php endif;
if($tab==='evolucion'): ?>
<section><h2>¿Cómo ha cambiado la gestión?</h2>
<p>Mismos meses de creación en ambos años. Los tickets recientes han tenido menos tiempo para llegar a entrega.</p>
<div class="scroll"><table><tr><th>Indicador</th><th><?= $year-1 ?></th><th><?= $year ?></th><th>Cambio</th></tr>
<?php $past=$prior['total']??[];
foreach(['tasks'=>'Tareas','study'=>'Con estudio','approved'=>'Con aprobación','delivered'=>'Entregadas'] as $k=>$title): ?>
<tr><td><?= $title ?></td><td><?= $num($past[$k]??null) ?></td><td><?= $num($t[$k]) ?></td><td><?= !empty($past['tasks'])?$num($t[$k]-$past[$k]):'—' ?></td></tr>
<?php endforeach ?>
<tr><td>Conversión a entrega</td><td><?= $pct($past['delivered']??0,$past['tasks']??0) ?></td><td><?= $pct($t['delivered'],$t['tasks']) ?></td><td><?= !empty($past['tasks'])?number_format(100*($t['delivered']/$t['tasks']-$past['delivered']/$past['tasks']),2,',','.').' pp':'—' ?></td></tr></table></div></section>
<?php if(isset($j['months'])): ?>
<section><h2>Recorrido de las tareas por mes de creación</h2><p>Una cuenta por ticket en cada etapa con fecha registrada. Una visita requiere evidencia de realización. La última columna compara entregas por estado con tareas.</p>
<div class="scroll"><table><tr><th>Mes</th><th>Tareas</th><th>Cotización</th><th>Visita</th><th>Estudio</th><th>Aprobación</th><th>Entrega</th><th>Conversión</th></tr>
<?php foreach($j['months'] as $m=>$r): ?>
<tr><td><?= $h($months[$m]??'Sin fecha') ?></td><?php foreach($r as $field=>$n): ?><td><?= !$n&&!in_array($field,['tasks','delivered'],true)?'—':$num($n) ?></td><?php endforeach ?>
<td><meter min="0" max="1" value="<?= $r['delivered']/$r['tasks'] ?>"></meter> <?= $pct($r['delivered'],$r['tasks']) ?></td></tr>
<?php endforeach ?></table></div><small>— · Sin hitos fechados. Los meses sin tareas no se grafican. Los estudios sin fecha pueden aparecer en el total anual y faltar en el recorrido mensual. pp · puntos porcentuales.</small></section>
<?php endif;
elseif($tab==='tiempos'&&!empty($j['intervals'])):
$hours=static fn($n)=>is_numeric($n)?number_format($n,1,',','.').' h':'—'; ?>
<section><h2>Atención en horas hábiles</h2><p>La mediana marca el tiempo de la mitad de los casos medibles. El 90 % se atendió dentro del P90. Compara el mismo tramo y revisa cuántos casos tienen fecha. Una respuesta efectiva puede registrarse mucho después del primer intento. Verifica los tiempos extremos antes de evaluar al consultor.</p>
<div class="scroll"><table><tr><th>Tramo</th><th>Medibles / aplican</th><th>Mediana</th><th>P90</th><th>Mediana equipo</th><th>Mediana <?= $year-1 ?></th><th>Vencidos</th></tr>
<?php foreach($j['intervals'] as $tramo=>$r): $x=$r['seleccion']??[]; ?>
<tr><td><?= $h($fmt($r['desde']??null).' → '.$fmt($r['hasta']??$tramo)) ?></td><td><?= $num($x['con_dato']??null) ?> / <?= $num($x['aplican']??null) ?></td>
<td><?= $hours($x['mediana_horas']??null) ?></td><td><?= $hours($x['p90_horas']??null) ?></td><td><?= $hours($r['equipo']['mediana_horas']??null) ?></td><td><?= $hours($r['anio_anterior']['mediana_horas']??null) ?></td><td><?= $num($x['vencidos']??null) ?></td></tr>
<?php endforeach ?></table></div></section>
<?php elseif($tab==='demanda'&&isset($j['unique'])): ?>
<section><h2>¿Qué buscan los arrendatarios?</h2>
<p><?= $num($j['unique']) ?> búsquedas distintas por identificador de origen. Cada búsqueda cuenta una vez por opción. Puede incluir varios barrios. Las causas se toman del campo de cierre. Más abajo, el embudo clasifica motivos por etapa con otras reglas. No se suman.</p>
<?php foreach(['tipo'=>'Tipo de inmueble','zona'=>'Barrios solicitados','canon'=>'Canon máximo declarado','causa'=>'Causa de cierre identificada','subcausa'=>'Detalle del motivo'] as $key=>$title): ?>
<details <?= $key==='tipo'?'open':'' ?>><summary><?= $title ?> · <?= $num($j['coverage'][$key]??0) ?> de <?= $num($j['unique']) ?> con dato<?php if(isset($j['unknown'][$key])): ?> · <?= $num($j['unknown'][$key]) ?> sin determinar<?php endif ?></summary>
<?php if(!empty($j['counts'][$key])): $bars($j['counts'][$key],$j['unique']);else: ?><p>Sin información registrada para el período.</p><?php endif ?></details>
<?php endforeach ?></section>
<?php elseif($tab==='cierres'&&isset($j['events'])): ?>
<section id="historial"><a href="<?= $h($linkCase(0)) ?>">← Volver al listado</a><h2>Historial del ticket #<?= $j['ticket'] ?></h2>
<p>Eventos registrados en Reportes. Las notas privadas y los datos de contacto quedan fuera.</p>
<?php if(!$j['events']): ?><p>Sin eventos para este filtro.</p><?php else: ?>
<div class="scroll"><table><tr><th>Fecha</th><th>Evento</th><th>Actor</th><th>Canal</th><th>Automático</th></tr>
<?php foreach($j['events'] as $e): ?><tr><td><?= $h($stamp($e['fecha']??null)) ?></td><td><?= $h($fmt($e['tipo']??null)) ?></td><td><?= $h($fmt($e['actor']['tipo']??null)) ?></td><td><?= $h($fmt($e['canal']??null)) ?></td><td><?= !isset($e['automatico'])?'—':($e['automatico']?'Sí':'No') ?></td></tr><?php endforeach ?></table></div><?php endif ?></section>
<?php elseif($tab==='cierres'&&isset($j['cases'])): ?>
<section id="historial"><h2>Revisión por ticket</h2><p>Selecciona el número para ver la cronología. Las señales sirven para conversar con el consultor. No modifican la tarea.</p>
<?php $lists=[];
foreach($j['cases'] as $key=>$r){
    $group=match($r['estado']['grupo']){'en_gestion'=>'En gestión','por_aclarar'=>'Por aclarar',default=>'Otras alertas'};
    $lists[$group][$key]=$r;
}
foreach(['En gestión','Por aclarar','Otras alertas'] as $caption): $list=$lists[$caption]??[]; ?>
<details><summary><?= $caption ?> · <?= count($list) ?></summary><div class="scroll"><table><tr><th>Ticket</th><th>Responsable</th><th>Comercial / tarea</th><th>Último contacto</th><th>Próximo compromiso</th><th>Revisar</th></tr>
<?php foreach($list as $key=>$r):
$alerts=array_column($r['revision_sugerida']??[],'motivo');
if(in_array($r['estado']['conciliacion']??'',['entregado_sin_vinculo','vinculado_otro_estado'],true))$alerts[]=$r['estado']['conciliacion']; ?>
<tr><td><a href="<?= $h($linkCase($key)) ?>">#<?= $key ?></a></td><td><?= $h($r['responsable']['nombre']??'Sin asignar') ?></td><td><?= $h(($r['estado']['comercial']??'—').' / '.($r['estado']['tarea']??'—')) ?></td>
<td><?= $h($stamp($r['ultimo_contacto_efectivo']['fecha']??null)) ?></td><td><?= $h($stamp($r['proxima_accion']['fecha_compromiso']??null)) ?></td><td style="white-space:normal;min-width:180px"><?= $h($fmt(implode(' · ',$alerts)?:($r['cierre']['causa']??null))) ?></td></tr>
<?php endforeach ?></table></div></details><?php endforeach ?></section>
<?php endif ?>
