<?php
use App\Services\{AdvisorReview,RentalDemand};
$h=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$num=static fn($n)=>$n===null?'Pendiente':number_format($n,0,',','.');
$pct=static fn($n,$d)=>$d?number_format(100*$n/$d,2,',','.').' %':'—';
$months=[0=>'Todo el año']+AdvisorReview::MONTHS;
$label=$month?$months[$month].' '.$year:($cut===12?"Año $year":($cut?'Enero a '.mb_strtolower($months[$cut]).' '.$year:"Año $year"));
$who=$id?($model['people'][$id]??'Consultor seleccionado'):'Empresa consolidada';
$f=$model['funnel'];$t=$f['total']??null;
$bars=static function(array $values,int $base)use($h,$pct,$num){
    foreach($values as $name=>$value){ ?>
    <div class="meter"><span><?= $h($name) ?></span><b><?= $num($value) ?></b><small><?= $pct($value,$base) ?></small><div><i style="width:<?= min(100,round(100*$value/max(1,$base),2)) ?>%"></i></div></div>
    <?php }
};
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Inteligencia de demanda · SKC</title>
<style>
*{box-sizing:border-box}body{margin:0;color:#163650;background:#eef4f8;font:15px/1.5 system-ui,sans-serif}.shell{display:grid;grid-template-columns:235px minmax(0,1fr)}aside{background:#204c72;color:white;padding:18px}.menu-link{color:white;display:block;text-decoration:none;padding:7px;font-size:14px}.menu-section-title{margin-top:18px;font-size:11px;font-weight:700}main{padding:clamp(12px,2vw,32px);min-width:0;width:100%;max-width:1500px;margin:auto}header,section,details{background:white;border:1px solid #d6e2eb;border-radius:16px;margin-bottom:14px;padding:20px}h1,h2,h3,p{margin:0 0 10px}h1{font-size:clamp(22px,2vw,30px)}h2{font-size:19px}h3{font-size:15px}small,p{color:#49647b}p{font-size:14px}.kicker{font-weight:700;letter-spacing:.08em;color:#00766c;font-size:12px;text-transform:uppercase}a{color:#115b91}form,nav,.head{display:flex;align-items:end;gap:12px;flex-wrap:wrap}.head{justify-content:space-between;align-items:center}label{font-size:13px;font-weight:600;flex:auto}select,button,nav a{font:inherit;border:1px solid #b7cadb;padding:10px 13px;border-radius:9px;background:white;color:#144465}select{display:block;margin-top:4px;width:100%;font-size:15px}button,nav a[aria-current]{background:#145989;color:white;cursor:pointer;border-color:#145989}button:disabled{opacity:.7}nav{gap:6px;margin-bottom:14px}nav a{font-size:14px;font-weight:650;text-decoration:none;flex:auto;text-align:center}nav a:hover{box-shadow:inset 0 -3px #22a397}.cards,.two{display:grid;gap:12px;grid-template-columns:repeat(4,1fr)}.two{grid-template-columns:1.25fr 1fr}.cards div{border-radius:12px;background:#e4f5f1;color:#085848;padding:14px}.cards b{display:block;font-size:25px}strong{color:#0c456b}.note{background:#fff3cf;color:#684b0a;border-radius:10px;padding:12px;font-size:14px;margin:12px 0}.meter{display:grid;grid-template-columns:1fr auto 75px;gap:6px 10px;margin:16px 0;align-items:center}.meter small{text-align:right}.meter div{grid-column:1/-1;background:#eaf0f4;border-radius:10px;height:9px}.meter i{display:block;height:100%;border-radius:10px;background:#107d76}.meter:first-of-type i{background:#206598}.scroll{overflow:auto}table{width:100%;border-collapse:collapse;font-size:14px}td,th{text-align:right;padding:11px;border-bottom:1px solid #e0e8ee;white-space:nowrap}th{background:#edf4fa}td:first-child,th:first-child{text-align:left}summary{cursor:pointer;font-weight:700;color:#125481}details p{margin-top:10px}.sidebar-title{display:block;padding:6px;color:white;font-weight:bold;text-decoration:none}
@media(max-width:1000px){.shell{display:block}aside{display:none}.two,.cards{grid-template-columns:1fr 1fr}}@media(max-width:680px){.two{display:block}.cards div{padding:10px}.cards b{font-size:21px}section,header{padding:15px}nav a{flex:1 1 45%}form>*{max-width:100%}.meter{font-size:14px}}
</style></head><body><div class="shell"><aside><a class="sidebar-title" href="<?= $h($base) ?>/finanzas/dashboard">SKC · Gestión financiera</a>
<?php require dirname(__DIR__).'/dashboard/partials/legacy_sidebar_menu.php'; ?></aside><main>
<header><div class="head"><a href="<?= $h($base) ?>/finanzas/objetivos-estrategicos">← Objetivos estratégicos</a><small>Consulta · <?= $now->format('d/m/Y H:i') ?> Bogotá</small></div>
<div style="margin:16px 0"><div class="kicker">Arrendamientos · Colocación</div><h1>Inteligencia de demanda</h1></div>
<form method="get" action="<?= $h($url) ?>"><input type="hidden" name="view" value="<?= $tab ?>">
<?php foreach(['advisor'=>['Consultor/a',[0=>'Empresa consolidada']+$model['people'],$id],'year'=>['Año',array_combine(range($current,2023),range($current,2023)),$year],'month'=>['Período',$months,$month]] as $key=>[$name,$choices,$active]): ?>
<label><?= $name ?><select name="<?= $key ?>"><?php foreach($choices as $value=>$title): ?><option value="<?= $h($value) ?>" <?= (int)$value===$active?'selected':'' ?>><?= $h($title) ?></option><?php endforeach ?></select></label>
<?php endforeach ?><button type="submit">Consultar</button></form></header>
<nav aria-label="Secciones de demanda"><?php foreach(RentalDemand::TABS as $key=>$name): ?><a <?= $key===$tab?'aria-current="page"':'' ?> href="<?= $h($url.'?'.http_build_query(['view'=>$key,'year'=>$year,'month'=>$month,'advisor'=>$id])) ?>"><?= $name ?></a><?php endforeach ?></nav>
<section><h2><?= $h($who) ?> · <?= $h($label) ?></h2>
<?php if($pending): ?><div class="note">Período sin cerrar. Se conserva pendiente y queda fuera del acumulado.</div>
<?php elseif(!$t): ?><div class="note">No se pudo conciliar la consulta de tareas de arriendo. Vuelve a consultar. Las cifras quedan pendientes.</div>
<?php elseif(!$t['tasks']): ?><div class="note">Sin tareas de colocación registradas para este período.</div>
<?php else: ?>
<div class="cards"><?php foreach(['Tareas de arriendo'=>$num($t['tasks']),'Entregadas'=>$num($t['delivered']),'Conversión a entrega'=>$pct($t['delivered'],$t['tasks']),'Postergadas'=>$num($t['paused'])] as $title=>$v): ?><div><?= $title ?><b><?= $v ?></b></div><?php endforeach ?></div>
<small>Una búsqueda por ticket creado en el período · <?= $num($f['excluded']) ?> exclusiones por estado · La conversión usa el estado comercial actual.</small>
<?php endif ?></section>
<?php if(!$pending&&!empty($t['tasks'])): ?>
<?php require __DIR__.'/demanda_recorrido.php'; ?>
<?php if($tab==='evolucion'): ?>
<?php elseif($tab==='embudo'): ?>
<?php $phone=$model['calls'][$id?:'all']??null; ?>
<section><h2>Primer contacto · llamadas de arriendo</h2>
<p><strong><?= $num($phone[0]??null) ?></strong> llamadas · <strong><?= $num($phone[1]??null) ?></strong> tickets creados desde llamadas · <?= $pct($phone[1]??0,$phone[0]??0) ?></p>
<small>Por funcionario de la llamada. El responsable de la tarea puede cambiar. Las tareas también llegan por otros medios. Falta el vínculo individual para medir asignación, primera respuesta, cotización, cita y visita efectiva.</small></section>
<div class="two"><section><h2>De las tareas a las entregas</h2><p>Porcentaje sobre las tareas de colocación seleccionadas.</p>
<?php $bars(['Tareas'=>$t['tasks'],'Con estudio'=>$t['study'],'Con aprobación'=>$t['approved'],'Entrega vinculada al estudio'=>$t['linked']],$t['tasks']); ?>
<?php if(($t['matched']??0)!==$t['delivered']||($t['matched']??0)!==$t['linked']): ?><div class="note"><?= $num($t['delivered']) ?> figuran como entregadas y <?= $num($t['linked']) ?> tienen entrega vinculada al estudio. Coinciden <?= $num($t['matched']??0) ?>. Sin vínculo · <?= $num($t['delivered']-($t['matched']??0)) ?>. Con vínculo y otro estado · <?= $num($t['linked']-($t['matched']??0)) ?>. No se suman.</div><?php endif ?>
</section><section><h2>Conversión entre etapas</h2>
<?php foreach([['Tarea → estudio','study','tasks'],['Estudio → aprobación','approved','study'],['Aprobación → entrega vinculada','linked','approved']] as [$name,$a,$b]): ?>
<p><?= $name ?> <strong style="float:right"><?= $pct($t[$a],$t[$b]) ?></strong></p>
<?php endforeach ?><hr style="border:0;border-top:1px solid #dbe5ed;margin:16px 0"><h3>Cotizaciones emitidas en el período</h3><p><strong><?= $num($model['quotes']) ?></strong> cotizaciones · Tickets únicos <strong><?= $num($model['unique']) ?></strong></p>
<small>Pueden corresponder a solicitudes anteriores. Para el año en curso no se suman tickets únicos de varios meses, porque podrían repetirse.</small></section></div>
<?php if(!$id): ?><section><h2>Comparativo por consultor</h2><div class="scroll"><table><thead><tr><th>Consultor/a</th><th>Llamadas</th><th>Tickets de llamadas</th><th>Tareas</th><th>Con estudio</th><th>Con aprobación</th><th>Entregadas</th><th>Conversión</th><th>Postergadas</th></tr></thead><tbody>
<?php foreach($f['people'] as $key=>$row): if(!$row['tasks'])continue; ?><tr><td><?php if($key): ?><a href="<?= $h($url.'?'.http_build_query(['year'=>$year,'month'=>$month,'advisor'=>$key])) ?>"><?= $h($row['name']) ?></a><?php else: ?>Sin asignar<?php endif ?></td><td><?= $num($key?($model['calls'][$key][0]??null):null) ?></td><td><?= $num($key?($model['calls'][$key][1]??null):null) ?></td><?php foreach(['tasks','study','approved','delivered'] as $field): ?><td><?= $num($row[$field]) ?></td><?php endforeach ?><td><strong><?= $pct($row['delivered'],$row['tasks']) ?></strong></td><td><?= $num($row['paused']) ?></td></tr><?php endforeach ?>
</tbody></table></div></section><?php endif ?>
<?php elseif($tab==='tiempos'): ?>
<section><h2>Duración de los negocios entregados</h2><p>Promedios en días de contratos entregados durante el período. La búsqueda pudo empezar antes.</p>
<?php
$avg=static fn($r)=>empty($r['n'])?null:$r['sum']/$r['n'];
$show=static fn($r)=>$avg($r)===null?'—':number_format($avg($r),1,',','.').' d · '.$r['n'].' casos';
$diff=static fn($r,$b)=>$avg($r)===null||$avg($b)===null?'—':(($avg($r)>$avg($b)?'+':'').number_format($avg($r)-$avg($b),1,',','.').' d');
?>
<p>Menos días significa mayor rapidez. La diferencia se calcula antes de redondear. El año anterior cubre los mismos meses. Con pocos casos conviene revisar los contratos.</p>
<?php foreach(['tarea'=>'Tarea → entrega','aprob'=>'Aprobación → entrega','vitrina'=>'Tiempo en vitrina'] as $key=>$labelTime):
$team=$model['samples'][$year]['all'][$key]??null; ?>
<h3><?= $labelTime ?> · Equipo <?= $show($team) ?></h3>
<div class="scroll"><table><thead><tr><th>Consultor</th><th><?= $year ?></th><th>Frente al equipo</th><th><?= $year-1 ?></th><th>Cambio anual</th></tr></thead><tbody>
<?php foreach($id?[$id=>$who]:['all'=>'Empresa']+$model['people'] as $k=>$name):
$r=$model['samples'][$year][$k][$key]??null;$b=$model['samples'][$year-1][$k][$key]??null;
if(!$id&&$k!=='all'&&!$r&&!$b)continue; ?>
<tr><td><?= $h($name) ?></td><td><b><?= $show($r) ?></b></td><td><?= $k==='all'?'—':$diff($r,$team) ?></td><td><?= $show($b) ?></td><td><?= $diff($r,$b) ?></td></tr>
<?php endforeach ?></tbody></table></div><br>
<?php endforeach ?>
<div class="note"><b>Pendientes de integrar por ticket</b><br>Llamada → asignación → primera respuesta → cotización → cita → visita realizada. La API consultada no entrega la secuencia completa con fecha y hora. Una cita programada no acredita una visita.</div></section>
<?php elseif($tab==='demanda'): ?>
<section><h2>¿Por qué se detuvo la búsqueda antes del estudio?</h2>
<p>Las barras muestran la distribución de motivos registrados antes del estudio. Solo la falta de oferta para el presupuesto identifica directamente un desajuste comercial.</p>
<?php $why=$model['motives']['sin_estudio']??[];if($why): $bars($why,array_sum($why));else: ?><p>Pendiente de detalle.</p><?php endif ?>
<p><b>Para la reunión</b> · Si no hubo oferta, comparar el canon máximo con la alternativa disponible más económica de la zona y las características solicitadas. Si dejó de responder, revisar el último intento y el tiempo hasta la cotización. Si eligió otro inmueble, preguntar por precio, ubicación y fecha de entrega.</p>
</section><div class="two"><section><h2>Sin oferta para el presupuesto</h2>
<div class="cards" style="grid-template-columns:1fr 1fr"><div>Casos antes del estudio<b><?= $num($model['gap']) ?></b></div><div>Sobre las tareas<b><?= $model['gap']===null?'Pendiente':$pct($model['gap'],$t['tasks']) ?></b></div></div>
<p style="margin-top:15px">Reportes clasifica estos casos como «No se encontró inmueble para su presupuesto». La falta de respuesta y los aplazamientos no entran en este indicador.</p>
<div class="note">Para explicar cada caso falta contrastar la zona, el canon y las características contra la oferta disponible en la fecha de búsqueda.</div></section>
<section><h2>Inmuebles en desistimientos</h2><p>Incluye todos los motivos de desistimiento. Es una referencia distinta del indicador de presupuesto.</p>
<?php if($model['types']): $bars($model['types'],array_sum($model['types']));else: ?><div class="note">Sin desglose conciliado para este filtro.</div><?php endif ?></section></div>
<?php else: ?>
<?php
$commercial='https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php';
$from=sprintf('%04d-%02d-01',$year,$month?:1);
$until=(new DateTimeImmutable(sprintf('%04d-%02d-01',$year,$month?:$cut)))->format('Y-m-t');
?>
<section><h2>Reunión de seguimiento · <?= $num($t['open']) ?> en gestión y <?= $num($t['review']) ?> por aclarar</h2>
<p>Abre cada estado para consultar sus tickets en Comercial con tu sesión. El estado comercial puede seguir en «Contactado» aunque la tarea esté cerrada. Verifica el cierre antes de contactar al cliente.</p>
<?php foreach(['open'=>'En gestión','review'=>'Por aclarar'] as $group=>$caption): ?>
<h3><?= $caption ?></h3>
<?php if(!$t[$group]): ?><p>Sin casos.</p><?php endif ?>
<?php foreach($f['people'] as $k=>$person):if(empty($person['cases'][$group]))continue; ?>
<p><strong><?= $h($person['name']) ?> · <?= $person[$group] ?></strong> &nbsp;
<?php foreach($person['cases'][$group] as $state=>$qty):
$link=$commercial.'?'.http_build_query(['tab'=>'todas','estado'=>$state,'tema'=>'Arriendo','fecha_desde'=>$from,'fecha_hasta'=>$until]+($k?['id_empleado'=>$k]:[])); ?>
<?php if($state!==''): ?><a href="<?= $h($link) ?>"><?= $h($state) ?> (<?= $qty ?>)<?= !$k?' · abrir equipo':'' ?></a><?php else: ?>Sin estado (<?= $qty ?>)<?php endif ?> &nbsp;
<?php endforeach ?></p><?php endforeach;endforeach ?>
<h3>Control de actualización · tareas activas identificadas</h3>
<p>Es un subconjunto de las listas anteriores. La alerta corresponde a días de actualización según Comercial. No mide la primera respuesta ni prueba desatención.</p>
<?php if($model['active']): ?>
<div class="scroll"><table><thead><tr><th>Ticket</th><th>Creación</th><th>Responsable</th><th>Estado</th><th>Días / límite</th><th>Control</th></tr></thead><tbody>
<?php foreach($model['active'] as $ticket=>$row): ?>
<tr><td><a href="<?= $h($commercial.'?tab=todas&ticket_id='.$ticket.'&abrir_tarea='.$ticket) ?>">#<?= $ticket ?></a></td><td><?= $h($row['date']) ?></td><td><?= $h($row['name']) ?></td><td><?= $h($row['state']) ?></td><td><?= $num($row['days']) ?> / <?= $num($row['limit']) ?></td><td <?= $row['status']==='atrasado'?'class="note"':'' ?>><?= $h(str_replace('_',' ',$row['status'])) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php else: ?><p>Sin detalle activo conciliado. Consulta las listas por estado.</p><?php endif ?>
<p>Registrar en Comercial la última respuesta, qué impide avanzar, quién retoma la gestión y en qué fecha. En cierres o traslados, comprobar el resultado y el ticket de destino.</p></section>
<div class="two"><section><h2>Distribución por estado comercial</h2>
<?php $bars(['Entregadas'=>$t['delivered'],'Desistidas o rechazadas'=>$t['loss'],'Postergadas'=>$t['paused'],'En gestión'=>$t['open'],'Por aclarar'=>$t['review']],$t['tasks']); ?>
<small>Los cierres genéricos, finalizados y traslados quedan por aclarar. Las postergadas no se consideran negocios perdidos.</small></section>
<section><h2>¿Dónde se detuvo la gestión?</h2><p>Los motivos incluyen esperas y trámites. Abre cada etapa para distinguirlos.</p>
<?php foreach(['sin_estudio'=>'Sin estudio','sin_aprobado'=>'Sin aprobación','sin_colocar'=>'Aprobados sin entrega vinculada'] as $key=>$stage):
$reasons=$model['motives'][$key]??[]; ?>
<details <?= $key==='sin_estudio'?'open':'' ?>><summary><?= $stage ?> · <?= $reasons?$num(array_sum($reasons)):'Sin detalle' ?></summary>
<?php $bars($reasons,array_sum($reasons)); ?></details>
<?php endforeach ?></section></div>
<?php endif; endif ?>
<details><summary>Academia · Cómo interpretar los resultados</summary>
<p><b>Una búsqueda.</b> Cada ticket de arriendo se cuenta una sola vez aunque haya varias cotizaciones o estudios. Se retiran los estados Captado, Recaptado, Duplicado y Vendido. Distintas solicitudes de una persona pueden tener tickets diferentes. El conteo de clientes únicos requiere una clave de contacto.</p>
<p><b>Dos fechas.</b> El embudo parte de la creación de la tarea y muestra hasta dónde llegó. Los tiempos de colocación siguen la fecha de entrega del contrato. El acumulado llega hasta el último mes cerrado en Bogotá.</p>
<p><b>Conversión.</b> Entregadas según estado comercial ÷ tareas válidas. En los pasos intermedios solo se usan registros vinculados. La ausencia de vínculo histórico no confirma que se perdió un negocio.</p>
<p><b>Fuentes.</b> Reportes Gerenciales · conversión de tickets, cotizaciones, indicadores de colocación y tareas por estado. La hora de consulta corresponde a esta pantalla. Reportes puede reutilizar resultados en caché.</p></details>
</main></div></body></html>
