<?php
use App\Services\{AdvisorReview,RentalDemand};
$h=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$num=static fn($n)=>$n===null?'Pendiente':number_format($n,0,',','.');
$pct=static fn($n,$d)=>$d?number_format(100*$n/$d,2,',','.').' %':'—';
$help=static fn(string $text)=>'<button type="button" class="explain" aria-label="Explicar cálculo" data-explain="'.$h($text).'">?</button>';
$months=[0=>'Todo el año']+AdvisorReview::MONTHS;
$label=$month?$months[$month].' '.$year:($cut===12?"Año $year":($cut?'Enero a '.mb_strtolower($months[$cut]).' '.$year:"Año $year"));
$who=$id?($model['people'][$id]??'Consultor seleccionado'):'Empresa consolidada';
$sales=$sales??false;
$pricing=isset(RentalDemand::PRICES[$tab]);
$title=$pricing?'Inteligencia de precios':'Inteligencia de demanda';
$f=$model['funnel'];$t=$f['total']??null;
$bars=static function(array $values,int $base)use($h,$pct,$num){
    foreach($values as $name=>$value){ ?>
    <div class="meter"><span><?= $h($name) ?></span><b><?= $num($value) ?></b><small><?= $pct($value,$base) ?></small><div><i style="width:<?= min(100,round(100*$value/max(1,$base),2)) ?>%"></i></div></div>
    <?php }
};
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $title ?> · SKC</title>
<style><?php require __DIR__.'/demanda.css'; ?></style></head><body><div class="shell"><aside><a class="sidebar-title" href="<?= $h($base) ?>/finanzas/dashboard">SKC · Gestión financiera</a>
<?php require dirname(__DIR__).'/dashboard/partials/legacy_sidebar_menu.php'; ?></aside><main>
<?php
$origin=$_GET['origin']??'month';
if(!in_array($origin,['markets','supervision'],true)||($origin==='supervision'&&!$manager)||($origin==='markets'&&!\App\Services\SalesReview::marketing($_SESSION['cartera_auth']??[])))$origin='month';
$backAdvisor=$origin==='markets'?max(0,(int)($_GET['backAdvisor']??0)):$id;
$backLine=$origin==='markets'?(($_GET['backLine']??'')==='venta'?'venta':'arriendo'):($sales?'venta':'arriendo');
$returnFilters=['origin'=>$origin,'backAdvisor'=>$backAdvisor,'backLine'=>$backLine];
$viewUrl=static fn($view)=>$url.'?'.http_build_query(['view'=>$view,'year'=>$year,'month'=>$month,'advisor'=>$id]+$returnFilters);
$backUrl=static fn($dest)=>$base.\App\Controllers\AdvisorReviewController::PATH.'?'.http_build_query(['view'=>$dest,'line'=>$backLine,'year'=>$year,'month'=>$month,'advisor'=>$backAdvisor]);
?>
<header>
<?php if($year>=2026):?>
<nav class="groups" aria-label="Inteligencia inmobiliaria">
<?php foreach(['month'=>'Consultores','markets'=>'Inteligencia de Mercados','supervision'=>'Supervisión'] as $dest=>$caption):
if($dest==='markets'&&!\App\Services\SalesReview::marketing($_SESSION['cartera_auth']??[]))continue;
if($dest==='supervision'&&!$manager)continue;?>
<a href="<?= $h($backUrl($dest)) ?>" <?= $dest===$origin?'aria-current="true"':'' ?>><?= $caption ?></a>
<?php endforeach ?></nav>
<?php endif ?>
<div class="head"><?php if($year>=2026):?><a class="switch-tool" href="<?= $h($backUrl($origin)) ?>">← Volver a <?= ['markets'=>'Inteligencia de Mercados','supervision'=>'Supervisión','month'=>'Consultores'][$origin] ?></a><?php else:?><div class="kicker">Inteligencia inmobiliaria / Mercadeo y demanda</div><?php endif ?>
<small>Consulta del <?= $now->format('d/m/Y H:i') ?> · Bogotá</small></div>
<div class="head"><h1><?= $title ?></h1>
<?php if(!$sales&&($origin!=='month'||$year<2026||$pricing)): ?><a class="switch-tool"  href="<?= $h($viewUrl($pricing?'demanda':'precios')) ?>"><?= $pricing?'Inteligencia de demanda':'Inteligencia de precios' ?> →</a><?php endif ?></div>
<?php if(!$pricing&&empty($personalLine)): ?><div class="lines">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $code=>$text): ?>
<a href="<?= $h($url.'?'.http_build_query(['view'=>$tab==='calidad'?'calidad':'alertas','line'=>$code,'year'=>$year,'month'=>$month,'advisor'=>($code===($sales?'venta':'arriendo')?$id:0)]+$returnFilters)) ?>" <?= ($code==='venta')===$sales?'aria-current="page"':'' ?>><?= $text ?></a>
<?php endforeach ?></div><?php endif ?>
<form method="get" action="<?= $h($url) ?>"><?php foreach($returnFilters as $key=>$value):?><input type="hidden" name="<?= $key ?>" value="<?= $h($value) ?>"><?php endforeach ?><input type="hidden" name="view" value="<?= $tab ?>"><input type="hidden" name="line" value="<?= $sales?'venta':'arriendo' ?>">
<?php foreach(['advisor'=>['Consultor/a',(!empty($personalLine)?[$id=>$who]:((($tab==='calidad'&&!$manager)?[]:[0=>'Empresa consolidada'])+$model['people'])),$id],'year'=>['Año',array_combine(range($current+1,2023),range($current+1,2023)),$year],'month'=>['Período',$months,$month]] as $key=>[$name,$choices,$active]): ?>
<label><?= $name ?><select name="<?= $key ?>"><?php foreach($choices as $value=>$choice): ?><option value="<?= $h($value) ?>" <?= (int)$value===$active?'selected':'' ?>><?= $h($choice) ?></option><?php endforeach ?></select></label>
<?php endforeach ?>
<?php if($tab==='barrios'&&!$sales): ?><label>Tipo solicitado<select name="kind"><option value="">Todos los tipos</option>
<?php foreach(\App\Services\DistrictCoverage::TYPES as $property): ?><option <?= ($kind??'')===$property?'selected':'' ?>><?= $property ?></option><?php endforeach ?></select></label><?php endif ?>
<button type="submit">Consultar</button></form>
<?php $consultorNav=$origin==='month'&&$year>=2026&&!$sales&&!$pricing; if($consultorNav):
$reviewUrl=$backUrl('month'); ?>
<nav class="topics" aria-label="Secciones de Consultores">
<a href="<?= $h($reviewUrl) ?>#resumen">Resultados</a>
<a href="<?= $h($reviewUrl) ?>#kpi"><?= $id?'9 KPI y conversiones':'Conversiones del equipo' ?></a>
<a href="<?= $h($viewUrl('inmuebles')) ?>" <?= $tab!=='oferta'?'aria-current="page"':'' ?>>Demanda y atención</a>
<a href="<?= $h($viewUrl('oferta')) ?>" <?= $tab==='oferta'?'aria-current="page"':'' ?>><?= $id?'Mi oferta':'Oferta del equipo' ?></a>
<a href="<?= $h($reviewUrl) ?>#indicadores">Indicadores</a>
<a href="<?= $h($reviewUrl) ?>#evaluacion">Evaluación y compromisos</a>
</nav>
<?php endif ?>
</header>
<div role="status" id="progress" hidden>Consultando Reportes… El año completo puede tardar unos segundos.</div>
<?php if($sales): ?>
<nav aria-label="Ventas"><a href="<?= $h($viewUrl('alertas').'&line=venta') ?>">Tareas y recuperación</a><a <?= $tab==='calidad'?'aria-current="page"':'' ?> href="<?= $h($viewUrl('calidad').'&line=venta') ?>">Calidad del servicio</a></nav>
<?php if($tab==='oferta'): require __DIR__.'/demanda_oferta.php'; elseif($tab==='calidad'): require __DIR__.'/demanda_calidad.php'; else: ?>
<nav aria-label="Detalle de ventas"><a href="#ventas">Tareas de ventas</a><a href="#meta">Recuperación</a><a href="#plazos">Plazos propuestos</a></nav>
<section id="ventas"><h2>Ventas · <?= $h($who) ?> · <?= $h($label) ?></h2>
<?php if($pending): ?><p class="note">Período sin cerrar. Resultados pendientes.</p>
<?php elseif(!$model['series']): ?><p class="note">Sin cifras conciliadas para ventas en este período.</p>
<?php else: ?><p><strong><?= $num(array_sum($model['series'])) ?> tareas de venta</strong> · Reportes por tema. No se suman a la colocación de arriendos.</p>
<div class="two"><div><?php foreach($model['byAgent'] as [$name,$n]): ?><p><?= $h($name) ?> · <b><?= $num($n) ?></b></p><?php endforeach ?></div>
<div><?php foreach($model['series'] as $m=>$n): ?><p><?= $months[$m] ?> · <b><?= $num($n) ?></b></p><?php endforeach ?></div></div>
<?php endif ?></section>
<?php require __DIR__.'/demanda_meta.php'; endif; else: ?>
<?php if($consultorNav): ?>
<?php if($tab!=='oferta'): ?>
<label class="demand-picker">Detalle de demanda y atención
<select>
<?php foreach(['Necesidades'=>RentalDemand::PROFILE,'Embudo de colocación'=>RentalDemand::PERFORMANCE,'Atención'=>RentalDemand::CARE] as $group=>$items): ?>
<optgroup label="<?= $group ?>"><?php foreach($items as $key=>$name):
if($key==='oferta'||($key==='cierres'&&!$manager&&$tab!=='cierres'))continue;?>
<option value="<?= $h($viewUrl($key)) ?>" <?= $key===$tab?'selected':'' ?>><?= $name ?></option>
<?php endforeach ?></optgroup><?php endforeach ?>
</select></label>
<?php else:?><h2>Oferta inmobiliaria</h2><?php endif ?>
<?php else: ?>
<?php if(!$pricing): ?>
<nav class="groups" aria-label="Secciones de arriendos">
<?php foreach(RentalDemand::GROUPS as $group=>$items):
    $activeGroup=isset($items[$tab]);
    if($activeGroup)$tabs=$items; ?>
<a <?= $activeGroup?'aria-current="true"':'' ?> href="<?= $h($viewUrl($activeGroup?$tab:array_key_first($items))) ?>"><?= $group ?></a>
<?php endforeach ?></nav>
<?php else: $tabs=RentalDemand::PRICES; endif ?>
<nav class="topics" aria-label="Análisis del período"><?php foreach($tabs as $key=>$name): if($key==='cierres'&&!$manager&&$tab!=='cierres')continue; ?><a <?= $key===$tab?'aria-current="page"':'' ?> href="<?= $h($viewUrl($key)) ?>"><?= $name ?></a><?php endforeach ?>
</nav>
<?php endif ?>
<?php if($tab==='oferta'): require __DIR__.'/demanda_oferta.php'; elseif($tab==='calidad'): require __DIR__.'/demanda_calidad.php'; else: ?>
<section><h2><?= $h($who) ?> · <?= $h($label) ?></h2>
<?php if($pending): ?><div class="note">Período sin cerrar. Se conserva pendiente y queda fuera del acumulado.</div>
<?php elseif(!$t): ?><div class="note">No se pudo conciliar la consulta de tareas de arriendo. Vuelve a consultar. Las cifras quedan pendientes.</div>
<?php elseif(!$t['tasks']): ?><div class="note">Sin tareas de colocación registradas para este período.</div>
<?php elseif(!$pricing&&!isset(RentalDemand::PROFILE[$tab])): ?>
<div class="cards"><?php foreach(['Tareas de arriendo'=>$num($t['tasks']),'Entregadas'=>$num($t['delivered']),'Conversión a entrega'=>$pct($t['delivered'],$t['tasks']),'Postergadas'=>$num($t['paused'])] as $title=>$v): ?><div><?= $title ?><b><?= $v ?></b></div><?php endforeach ?></div>
<small>Tickets creados en el período · Exclusiones por estado · <?= $num($f['excluded']) ?> · La conversión usa el estado comercial actual.</small>
<?php endif ?></section>
<?php if($tab==='alertas')require __DIR__.'/demanda_meta.php'; ?>
<?php if(!$pending&&!empty($t['tasks'])): ?>
<?php require __DIR__.'/demanda_recorrido.php'; ?>
<?php if($tab==='demanda'): ?>
<section id="q6"><h2>Sin oferta dentro del presupuesto</h2>
<div class="cards" style="grid-template-columns:1fr 1fr"><div>Tareas antes del estudio<b><?= $num($model['gap']) ?></b></div><div>Sobre las tareas<b><?= $model['gap']===null?'Pendiente':$pct($model['gap'],$t['tasks']) ?></b></div></div>
<p class="next-step">Confirma barrio, tope y oferta disponible en la fecha de búsqueda antes de solicitar captaciones. Un silencio o aplazamiento por sí solo no indica falta de oferta.</p>
<details><summary>Inmuebles en todos los desistimientos</summary><p>Incluye otros motivos. No se atribuye esta distribución a los casos sin oferta.</p>
<?php if($model['types']): $bars($model['types'],array_sum($model['types']));else: ?><p>Sin desglose conciliado.</p><?php endif ?></details></section>
<?php endif ?>
<?php if($pricing||isset(RentalDemand::PROFILE[$tab]))require __DIR__.'/demanda_evidencia.php'; ?>
<?php if($tab==='alertas'): require __DIR__.'/demanda_alertas.php'; ?>
<?php elseif($tab==='conversion'): require __DIR__.'/demanda_conversion.php'; ?>
<?php elseif($tab==='respuesta'): require __DIR__.'/demanda_respuesta.php'; ?>
<?php elseif($tab==='embudo'): ?>
<?php $phone=$model['calls'][$id?:'all']??null; ?>
<section><h2>Primer contacto · llamadas de arriendo</h2>
<p><strong><?= $num($phone[0]??null) ?></strong> llamadas · <strong><?= $num($phone[1]??null) ?></strong> tickets creados desde llamadas · <?= $pct($phone[1]??0,$phone[0]??0) ?></p>
<small>Por funcionario de la llamada. El responsable de la tarea puede cambiar. Las tareas también llegan por otros medios. Consulta los intervalos en Tiempos. <a href="#academia">¿Cómo se cuentan las llamadas y tareas?</a></small></section>
<div class="two"><section><h2>De las tareas a las entregas</h2><p>Porcentaje sobre las tareas de colocación seleccionadas.</p>
<?php $bars(['Tareas'=>$t['tasks'],'Con estudio'=>$t['study'],'Con aprobación'=>$t['approved'],'Entrega vinculada al estudio'=>$t['linked']],$t['tasks']); ?>
<?php if(($t['matched']??0)!==$t['delivered']||($t['matched']??0)!==$t['linked']): ?><div class="note"><?= $num($t['delivered']) ?> figuran como entregadas y <?= $num($t['linked']) ?> tienen entrega vinculada al estudio. Coinciden <?= $num($t['matched']??0) ?>. Sin vínculo · <?= $num($t['delivered']-($t['matched']??0)) ?>. Con vínculo y otro estado · <?= $num($t['linked']-($t['matched']??0)) ?>. No se suman.</div><?php endif ?>
</section><section><h2>Conversión entre etapas</h2>
<?php foreach([['Tarea → estudio','study','tasks'],['Estudio → aprobación','approved','study'],['Aprobación → entrega vinculada','linked','approved']] as [$name,$a,$b]): ?>
<p><?= $name ?> <strong style="float:right"><?= $pct($t[$a],$t[$b]) ?></strong></p>
<?php endforeach ?><hr style="border:0;border-top:1px solid #dbe5ed;margin:16px 0"><h3>Cotizaciones emitidas en el período</h3><p><strong><?= $num($model['quotes']) ?></strong> cotizaciones · Tickets únicos <strong><?= $num($model['unique']) ?></strong></p>
<small>Pueden corresponder a solicitudes anteriores. Para el año en curso no se suman tickets únicos de varios meses, porque podrían repetirse.</small></section></div>
<?php if(!$id): ?><section><h2>Comparativo por consultor</h2><div class="scroll"><table><thead><tr><th>Consultor/a</th><?php foreach(['Llamadas','Tickets de llamadas','Tareas'] as $index=>$heading): ?><th><?= $heading ?> <a class="help" href="#alcance<?= $index ?>" aria-label="Definición de <?= $heading ?>">?</a></th><?php endforeach ?><th>Con estudio</th><th>Con aprobación</th><th>Entregadas</th><th>Conversión</th><th>Postergadas</th></tr></thead><tbody>
<?php foreach($f['people'] as $key=>$row): if(!$row['tasks'])continue; ?><tr><td><?php if($key): ?><a href="<?= $h($url.'?'.http_build_query(['view'=>'embudo','year'=>$year,'month'=>$month,'advisor'=>$key])) ?>"><?= $h($row['name']) ?></a><?php else: ?>Sin asignar<?php endif ?></td><td><?= $num($key?($model['calls'][$key][0]??null):null) ?></td><td><?= $num($key?($model['calls'][$key][1]??null):null) ?></td><?php foreach(['tasks','study','approved','delivered'] as $field): ?><td><?= $num($row[$field]) ?></td><?php endforeach ?><td><strong><?= $pct($row['delivered'],$row['tasks']) ?></strong></td><td><?= $num($row['paused']) ?></td></tr><?php endforeach ?>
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
</section>
<?php elseif($tab==='cierres'&&!isset($j['events'])): ?>
<?php
$commercial='https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php';
$from=sprintf('%04d-%02d-01',$year,$month?:1);
$until=(new DateTimeImmutable(sprintf('%04d-%02d-01',$year,$month?:$cut)))->format('Y-m-t');
?>
<details><summary>Consultar en Comercial · <?= $num($t['open']) ?> en gestión y <?= $num($t['review']) ?> por aclarar</summary>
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
</details><section><h2>Control de actualización · tareas activas identificadas</h2>
<p>Es un subconjunto de las listas anteriores. La alerta corresponde a días de actualización según Comercial. No mide la primera respuesta ni prueba desatención.</p>
<?php if($model['active']): ?>
<div class="scroll"><table><thead><tr><th>Ticket</th><th>Creación</th><th>Responsable</th><th>Estado</th><th>Días / límite</th><th>Control</th></tr></thead><tbody>
<?php foreach($model['active'] as $ticket=>$row): ?>
<tr><td><a href="<?= $h(isset($j['cases'])?$linkCase($ticket):$commercial.'?tab=todas&ticket_id='.$ticket.'&abrir_tarea='.$ticket) ?>">#<?= $ticket ?></a></td><td><?= $h($row['date']) ?></td><td><?= $h($row['name']) ?></td><td><?= $h($row['state']) ?></td><td><?= $num($row['days']) ?> / <?= $num($row['limit']) ?></td><td <?= $row['status']==='atrasado'?'class="note"':'' ?>><?= $h(str_replace('_',' ',$row['status'])) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php else: ?><p>Sin detalle activo conciliado. Consulta las listas por estado.</p><?php endif ?>
<p>Registrar en Comercial la última respuesta, qué impide avanzar, quién retoma la gestión y en qué fecha. En cierres o traslados, comprobar el resultado y el ticket de destino.</p></section>
<?php endif; endif ?>
<details id="academia"><summary>Academia · Cómo interpretar los resultados</summary>
<p><b>Cómo leer las fracciones.</b> El número de arriba o antes de la barra cuenta las tareas con estado Entregado. El segundo cuenta todas las tareas de esa franja, incluso las abiertas. Por ejemplo, 3 / 28 significa que 3 de las 28 tareas terminaron en entrega. Se divide 3 entre 28 y se multiplica por 100 para obtener 10,71 %. El guion indica que no hay base. Con 0 / 14 sí hay 14 tareas y ninguna entrega.</p>
<p>En cada tabla las franjas reparten las mismas tareas por una etapa distinta. El total divide las entregas entre las tareas del período. No sumes las tres tablas ni promedies sus porcentajes. El cambio entre dos tasas se calcula en puntos porcentuales con los valores sin redondear.</p>
<p id="alcance0"><b>Llamadas</b> · Registros de llamadas con motivo arriendo, atribuidos al funcionario de la llamada. Una persona puede comunicarse varias veces. No equivale a clientes únicos.</p>
<p id="alcance1"><b>Tickets de llamadas</b> · Tickets que el informe de llamadas registra como creados a partir de esas comunicaciones. Una llamada de seguimiento puede continuar un ticket ya existente.</p>
<p id="alcance2"><b>Tareas</b> · Tickets válidos de colocación creados en el período, de todos los canales y agrupados por responsable. Incluyen solicitudes digitales y pueden cambiar de responsable. Se excluyen captaciones, recaptaciones, duplicados y ventas identificadas por estado.</p>
<p>Para Jocabeth, de enero a noviembre de 2026, Reportes registró 1.361 llamadas, 559 tickets desde llamadas y 646 tareas de colocación. Restar 559 de 646 no demuestra que 87 sean digitales. Hay que cruzar los identificadores y las reasignaciones. La conversión a entrega usa las tareas válidas como denominador.</p>
<p><b>Una búsqueda.</b> Cada ticket de arriendo se cuenta una sola vez aunque haya varias cotizaciones o estudios. Se retiran los estados Captado, Recaptado, Duplicado y Vendido. Distintas solicitudes de una persona pueden tener tickets diferentes. El conteo de clientes únicos requiere una clave de contacto.</p>
<p><b>Dos fechas.</b> El embudo parte de la creación de la tarea y muestra hasta dónde llegó. Los tiempos de colocación siguen la fecha de entrega del contrato. El acumulado llega hasta el último mes cerrado en Bogotá.</p>
<p><b>Conversión.</b> Entregadas según estado comercial ÷ tareas válidas. En los pasos intermedios solo se usan registros vinculados. La ausencia de vínculo histórico no confirma que se perdió un negocio.</p>
<p><b>Fuentes.</b> Reportes Gerenciales · conversión de tickets, cotizaciones, indicadores de colocación y tareas por estado. La hora de consulta corresponde a esta pantalla. Reportes puede reutilizar resultados en caché.</p></details>
<?php endif; endif ?>
<dialog id="explanation"><h2>Cómo se calcula</h2><p></p><button type="button">Cerrar</button></dialog>
<script><?php require __DIR__.'/demanda.js'; ?></script>
</main></div></body></html>
