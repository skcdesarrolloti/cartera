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
<?php if($tab==='embudo'): ?>
<div class="two"><section><h2>De las tareas a las entregas</h2><p>Porcentaje sobre las tareas de colocación seleccionadas.</p>
<?php $bars(['Tareas'=>$t['tasks'],'Con estudio'=>$t['study'],'Con aprobación'=>$t['approved'],'Entrega vinculada al estudio'=>$t['linked']],$t['tasks']); ?>
<?php if($t['linked']!==$t['delivered']): ?><div class="note"><?= $num($t['delivered']) ?> figuran como entregadas y <?= $num($t['linked']) ?> tienen entrega vinculada al estudio. Son dos conteos del mismo proceso. No se suman.</div><?php endif ?>
</section><section><h2>Conversión entre etapas</h2>
<?php foreach([['Tarea → estudio','study','tasks'],['Estudio → aprobación','approved','study'],['Aprobación → entrega vinculada','linked','approved']] as [$name,$a,$b]): ?>
<p><?= $name ?> <strong style="float:right"><?= $pct($t[$a],$t[$b]) ?></strong></p>
<?php endforeach ?><hr style="border:0;border-top:1px solid #dbe5ed;margin:16px 0"><h3>Cotizaciones emitidas en el período</h3><p><strong><?= $num($model['quotes']) ?></strong> cotizaciones · Tickets únicos <strong><?= $num($model['unique']) ?></strong></p>
<small>Pueden corresponder a solicitudes anteriores. Para el año en curso no se suman tickets únicos de varios meses, porque podrían repetirse.</small></section></div>
<?php if(!$id): ?><section><h2>Comparativo por consultor</h2><div class="scroll"><table><thead><tr><th>Consultor/a</th><th>Tareas</th><th>Con estudio</th><th>Con aprobación</th><th>Entregadas</th><th>Conversión</th><th>Postergadas</th></tr></thead><tbody>
<?php foreach($f['people'] as $key=>$row): if(!$row['tasks'])continue; ?><tr><td><?php if($key): ?><a href="<?= $h($url.'?'.http_build_query(['year'=>$year,'month'=>$month,'advisor'=>$key])) ?>"><?= $h($row['name']) ?></a><?php else: ?>Sin asignar<?php endif ?></td><?php foreach(['tasks','study','approved','delivered'] as $field): ?><td><?= $num($row[$field]) ?></td><?php endforeach ?><td><strong><?= $pct($row['delivered'],$row['tasks']) ?></strong></td><td><?= $num($row['paused']) ?></td></tr><?php endforeach ?>
</tbody></table></div></section><?php endif ?>
<?php elseif($tab==='tiempos'): ?>
<section><h2>Duración de los negocios entregados</h2><p>Promedios en días de contratos entregados durante el período. La búsqueda pudo empezar antes.</p>
<div class="scroll"><table><thead><tr><th>Tramo</th><th>Casos medibles</th><th>Promedio</th></tr></thead><tbody>
<?php foreach(['tarea'=>'Tarea → entrega','aprob'=>'Aprobación → entrega','vitrina'=>'Tiempo en vitrina'] as $key=>$labelTime): $sample=$model['times'][$key]??null; ?>
<tr><td><?= $labelTime ?></td><td><?= $num($sample['n']??null) ?></td><td><?= $sample?number_format($sample['sum']/$sample['n'],1,',','.').' días':'Pendiente' ?></td></tr>
<?php endforeach ?></tbody></table></div>
<div class="note"><b>Pendientes de integrar por ticket</b><br>Llamada → asignación → primera respuesta → cotización → cita → visita realizada. La API consultada no entrega la secuencia completa con fecha y hora. Una cita programada no acredita una visita.</div></section>
<?php elseif($tab==='demanda'): ?>
<div class="two"><section><h2>Sin oferta para el presupuesto</h2>
<div class="cards" style="grid-template-columns:1fr 1fr"><div>Casos antes del estudio<b><?= $num($model['gap']) ?></b></div><div>Sobre las tareas<b><?= $model['gap']===null?'Pendiente':$pct($model['gap'],$t['tasks']) ?></b></div></div>
<p style="margin-top:15px">Reportes clasifica estos casos como «No se encontró inmueble para su presupuesto». La falta de respuesta y los aplazamientos no entran en este indicador.</p>
<div class="note">Barrio deseado, canon máximo e inventario disponible en la fecha de búsqueda quedan pendientes de vincular.</div></section>
<section><h2>Inmuebles en desistimientos</h2><p>Incluye todos los motivos de desistimiento. Es una referencia distinta del indicador de presupuesto.</p>
<?php if($model['types']): $bars($model['types'],array_sum($model['types']));else: ?><div class="note">Sin desglose conciliado para este filtro.</div><?php endif ?></section></div>
<?php else: ?>
<div class="two"><section><h2>Situación de cada tarea</h2>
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
