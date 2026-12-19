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
<section id="q1"><h2>1. ¿Cómo evoluciona la gestión comercial?</h2>
<p>Mismos meses de creación en ambos años. Los tickets recientes han tenido menos tiempo para llegar a entrega.</p>
<div class="scroll"><table><tr><th>Indicador</th><th><?= $year-1 ?></th><th><?= $year ?></th><th>Cambio</th></tr>
<?php $past=$prior['total']??[];
foreach(['tasks'=>'Tareas','study'=>'Con estudio','approved'=>'Con aprobación','delivered'=>'Entregadas'] as $k=>$title): ?>
<tr><td><?= $title ?></td><td><?= $num($past[$k]??null) ?></td><td><?= $num($t[$k]) ?></td><td><?= !empty($past['tasks'])?$num($t[$k]-$past[$k]):'—' ?></td></tr>
<?php endforeach ?>
<tr><td>Conversión a entrega</td><td><?= $pct($past['delivered']??0,$past['tasks']??0) ?></td><td><?= $pct($t['delivered'],$t['tasks']) ?></td><td><?= !empty($past['tasks'])?number_format(100*($t['delivered']/$t['tasks']-$past['delivered']/$past['tasks']),2,',','.').' pp':'—' ?></td></tr></table></div></section>
<?php if(!empty($j['months'])): ?>
<section><h2>Recorrido de las tareas por mes de creación</h2><p>Una cuenta por ticket en cada etapa con fecha registrada. Una visita requiere evidencia de realización. La última columna compara entregas por estado con tareas.</p>
<div class="scroll"><table><tr><th>Mes</th><th>Tareas</th><th>Cotización</th><th>Visita</th><th>Estudio</th><th>Aprobación</th><th>Entrega</th><th>Conversión</th></tr>
<?php $peak=max(0.001,...array_values(array_map(static fn($x)=>$x['delivered']/$x['tasks'],$j['months'])));
foreach($j['months'] as $m=>$r): ?>
<tr><td><?= $h($months[$m]??'Sin fecha') ?></td><?php foreach($r as $field=>$n): ?><td><?= !$n&&!in_array($field,['tasks','delivered'],true)?'—':$num($n) ?></td><?php endforeach ?>
<td><meter min="0" max="<?= $peak ?>" value="<?= $r['delivered']/$r['tasks'] ?>"></meter> <?= $pct($r['delivered'],$r['tasks']) ?></td></tr>
<?php endforeach ?></table></div><small>Barras relativas al mejor mes. — · Sin hitos fechados. Los meses sin tareas no se grafican. Los estudios sin fecha pueden aparecer en el total anual y faltar en el recorrido mensual. pp · puntos porcentuales.</small></section>
<?php endif;
elseif($tab==='tiempos'&&!empty($j['intervals'])):
$hours=static fn($n)=>is_numeric($n)?number_format($n,1,',','.').' h':'—'; ?>
<section><h2>Atención en horas hábiles</h2><p>La mediana marca el tiempo de la mitad de los casos medibles. El 90 % se atendió dentro del P90. Compara el mismo tramo y revisa cuántos casos tienen fecha. Una respuesta efectiva puede registrarse mucho después del primer intento. Verifica los tiempos extremos antes de evaluar al consultor.</p>
<div class="scroll"><table><tr><th>Tramo</th><th>Medibles / aplican</th><th>Mediana</th><th>P90</th><th>Mediana equipo</th><th>Mediana <?= $year-1 ?></th><th>Vencidos</th></tr>
<?php foreach($j['intervals'] as $tramo=>$r): $x=$r['seleccion']??[]; ?>
<tr><td><?= $h($fmt($r['desde']??null).' → '.$fmt($r['hasta']??$tramo)) ?></td><td><?= $num($x['con_dato']??null) ?> / <?= $num($x['aplican']??null) ?></td>
<td><?= $hours($x['mediana_horas']??null) ?></td><td><?= $hours($x['p90_horas']??null) ?></td><td><?= $hours($r['equipo']['mediana_horas']??null) ?></td><td><?= $hours($r['anio_anterior']['mediana_horas']??null) ?></td><td><?= $num($x['vencidos']??null) ?></td></tr>
<?php endforeach ?></table></div></section>
<?php elseif($tab==='demanda'): ?>
<section id="q2"><h2>2. ¿Qué revelan los motivos y las observaciones?</h2>
<p>La API entrega categorías y eventos. Las notas libres quedan fuera de la consulta. Abre cada etapa para distinguir los motivos documentados de los casos sin explicación.</p>
<?php foreach(['sin_estudio'=>'Sin estudio','sin_aprobado'=>'Sin aprobación','sin_colocar'=>'Aprobados sin entrega vinculada'] as $key=>$stage):
$reasons=$model['motives'][$key]??[]; ?>
<details><summary><?= $stage ?> · <?= $reasons?$num(array_sum($reasons)):'Sin detalle' ?></summary>
<?php $bars($reasons,array_sum($reasons)); ?></details>
<?php endforeach ?>
<?php if(isset($j['unique'])): ?>
<p>El campo de cierre se registra por separado. Los motivos del embudo y los del cierre pueden referirse a las mismas búsquedas.</p>
<?php foreach(['causa'=>'Causa registrada','subcausa'=>'Detalle de la causa'] as $metric=>$title): ?>
<details><summary><?= $title ?> · <?= $num($j['coverage'][$metric]??0) ?> identificadas · <?= $num($j['unknown'][$metric]??0) ?> sin determinar</summary>
<?php if(!empty($j['counts'][$metric])): $bars($j['counts'][$metric],$j['unique']);else: ?><p>Sin clasificación específica.</p><?php endif ?></details>
<?php endforeach; endif ?></section>
<section><h2>Perfil de las búsquedas</h2><p>Se cuenta cada búsqueda de origen una vez por opción. Puede haber varios barrios por búsqueda. La base de cada porcentaje es el total de búsquedas, incluidas las que carecen del dato.</p>
<?php foreach(['tipo'=>['q3','3. ¿Qué inmuebles buscan?','Confirma el tipo solicitado al abrir la tarea.'],
'zona'=>['q4','4. ¿En qué barrios buscan?','Registra los barrios aceptados por el cliente. El barrio de un inmueble ofrecido no demuestra preferencia.'],
'canon'=>['q5','5. ¿Cuánto están dispuestos a pagar?','Registra el tope mensual y si incluye administración. El precio cotizado no sustituye el tope.']] as $metric=>[$anchor,$title,$advice]):
$known=$j['coverage'][$metric]??0; ?>
<details id="<?= $anchor ?>" <?= $metric==='tipo'?'open':'' ?>><summary><?= $title ?></summary>
<?php if(isset($j['unique'])): ?>
<p><strong><?= $num($known) ?> de <?= $num($j['unique']) ?></strong> con dato · <?= $pct($known,$j['unique']) ?> de cobertura</p>
<?php if($known)$bars($j['counts'][$metric],$j['unique']); ?>
<?php if($known<$j['unique']): ?><div class="note"><?= $num($j['unique']-$known) ?> sin dato. <?= $advice ?></div><?php endif ?>
<?php else: ?><p>Detalle pendiente para este período.</p><?php endif ?></details>
<?php endforeach ?></section>
<?php elseif($tab==='cierres'&&isset($j['events'])): ?>
<section id="historial"><a href="<?= $h($linkCase(0)) ?>">← Volver al listado</a><h2>Historial del ticket #<?= $j['ticket'] ?></h2>
<p>Eventos registrados en Reportes. Las notas privadas y los datos de contacto quedan fuera.</p>
<?php if(!$j['events']): ?><p>Sin eventos para este filtro.</p><?php else: ?>
<div class="scroll"><table><tr><th>Fecha</th><th>Evento</th><th>Actor</th><th>Canal</th><th>Automático</th></tr>
<?php foreach($j['events'] as $e): ?><tr><td><?= $h($stamp($e['fecha']??null)) ?></td><td><?= $h($fmt($e['tipo']??null)) ?></td><td><?= $h($fmt($e['actor']['tipo']??null)) ?></td><td><?= $h($fmt($e['canal']??null)) ?></td><td><?= !isset($e['automatico'])?'—':($e['automatico']?'Sí':'No') ?></td></tr><?php endforeach ?></table></div><?php endif ?></section>
<?php elseif($tab==='cierres'): ?>
<section id="q7"><h2>7. ¿Hay oportunidades sin atender?</h2>
<p><?= $num($t['open']) ?> en gestión · <?= $num($t['review']) ?> por aclarar · <?= $num($t['paused']) ?> postergadas</p>
<?php if(isset($j['followUp'])): ?>
<div class="cards" style="grid-template-columns:1fr 1fr"><div>En gestión con tarea cerrada<b><?= $num($j['followUp']['closed']??0) ?></b></div><div>En gestión sin fecha de próxima acción y sin cierre<b><?= $num($j['followUp']['undated']??0) ?></b></div></div>
<p>Confirma el desenlace de las tareas cerradas antes de llamar. En las abiertas acuerda responsable, próxima acción y fecha. La ausencia de registro no prueba desatención.</p>
<?php endif ?>
<details><summary>Distribución de tareas</summary>
<?php $bars(['Entregadas'=>$t['delivered'],'Desistidas o rechazadas'=>$t['loss'],'Postergadas'=>$t['paused'],'En gestión'=>$t['open'],'Por aclarar'=>$t['review']],$t['tasks']); ?></details></section>
<section id="q8"><h2>8. ¿Cómo puede ayudar la IA en la auditoría?</h2>
<p>Revisa primero las alertas de actualización y los compromisos sin fecha. Contrasta cada señal con el historial y documenta el acuerdo en Comercial. Son sugerencias de Reportes. No hay un agente automático que contacte al cliente o cierre tickets.</p>
<?php if(!empty($j['reviewReasons'])): ?>
<details><summary>Señales para la reunión · un ticket puede tener varias</summary>
<?php $bars($j['reviewReasons'],$j['valid']); ?></details>
<?php endif ?>
<?php if(isset($j['cases'])): ?>
<div class="scroll"><table><thead><tr><th>Prioridad de revisión</th><th>Casos</th><th>Acción sugerida</th></tr></thead><tbody>
<?php
$priorities=['late'=>['Actualización vencida','Confirmar último contacto y responsable'],
    'link'=>['Entrega por conciliar','Cruzar estudio y contrato'],
    'closed'=>['Gestión con tarea cerrada','Documentar el desenlace'],
    'next'=>['Gestión sin compromiso','Acordar fecha y próximo paso']];
$byPriority=[];
foreach($j['cases'] as $caseId=>$case){
    $state=$case['estado'];
    $priority=match(true){
        ($model['active'][$caseId]['status']??'')==='atrasado'=>'late',
        in_array($state['conciliacion']??'',['entregado_sin_vinculo','vinculado_otro_estado'],true)=>'link',
        $state['grupo']==='en_gestion'&&($state['tarea']??'')==='Cerrado'=>'closed',
        $state['grupo']==='en_gestion'&&empty($case['proxima_accion']['fecha_compromiso'])=>'next',
        default=>null
    };
    if($priority)$byPriority[$priority][]=$caseId;
}
foreach($priorities as $code=>[$reason,$action]): $items=$byPriority[$code]??[]; ?>
<tr><td><?= $reason ?></td><td><?= count($items) ?></td><td><?= $action ?></td></tr>
<?php if($items): ?><tr><td colspan="3" style="white-space:normal"><details><summary>Consultar tickets</summary>
<?php foreach($items as $caseId): ?><a href="<?= $h($linkCase($caseId)) ?>">#<?= (int)$caseId ?></a> &nbsp;<?php endforeach ?></details></td></tr><?php endif ?>
<?php endforeach ?></tbody></table></div>
<small>Cada ticket aparece una sola vez, en la primera prioridad que le corresponde. Si el compromiso está pendiente y la actualización está vencida, se cuenta en la primera fila. Las señales requieren verificación.</small>
<?php endif ?>
<p><strong>Preguntas para el consultor</strong> · ¿Qué pidió el cliente? ¿Qué opción se cotizó antes de la visita? ¿Qué impide avanzar y cuándo se retomará?</p></section>
<?php if(isset($j['cases'])): ?>
<section id="historial"><h2>Revisión por ticket</h2><p>Selecciona el número para ver la cronología. Las señales sirven para conversar con el consultor. No modifican la tarea.</p>
<label>Buscar por ticket, consultor o señal<input type="search" id="findCase" placeholder="Número, nombre o motivo"></label><p id="matches" aria-live="polite"></p>
<?php $lists=[];
foreach($j['cases'] as $key=>$r){
    $group=match($r['estado']['grupo']){'en_gestion'=>'En gestión','por_aclarar'=>'Por aclarar',default=>'Otras señales de revisión'};
    $lists[$group][$key]=$r;
}
foreach(['En gestión','Por aclarar','Otras señales de revisión'] as $caption): $list=$lists[$caption]??[]; ?>
<details class="cases"><summary><?= $caption ?> · <?= count($list) ?></summary><div class="scroll"><table><tr><th>Ticket</th><th>Responsable</th><th>Comercial / tarea</th><th>Último contacto</th><th>Próximo compromiso</th><th>Revisar</th></tr>
<?php foreach($list as $key=>$r):
$alerts=array_column($r['revision_sugerida']??[],'motivo');
if(in_array($r['estado']['conciliacion']??'',['entregado_sin_vinculo','vinculado_otro_estado'],true))$alerts[]=$r['estado']['conciliacion']; ?>
<tr><td><a href="<?= $h($linkCase($key)) ?>">#<?= $key ?></a></td><td><?= $h($r['responsable']['nombre']??'Sin asignar') ?></td><td><?= $h(($r['estado']['comercial']??'—').' / '.($r['estado']['tarea']??'—')) ?></td>
<td><?= $h($stamp($r['ultimo_contacto_efectivo']['fecha']??null)) ?></td><td><?= $h($stamp($r['proxima_accion']['fecha_compromiso']??null)) ?></td><td style="white-space:normal;min-width:180px"><?= $h($fmt(implode(' · ',$alerts)?:($r['cierre']['causa']??(empty($r['proxima_accion']['fecha_compromiso'])?'Confirmar desenlace o fecha':'Revisar compromiso')))) ?></td></tr>
<?php endforeach ?></table></div></details><?php endforeach ?></section>
<?php endif; endif ?>
