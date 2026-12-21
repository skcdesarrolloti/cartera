<?php
$growth=$marketData['growth']??[];
$goalPeriod=($m?$months[$m]:'Todo el año').' '.$year;
$hasCut=$cut>0&&$m<=$cut;
$fmtGoal=static fn($n)=>$n===null?'—':number_format($n,0,',','.');
?>
<section id="objetivos-mercadeo">
<style>
#objetivos-mercadeo .actions{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,265px),1fr));gap:14px;margin:16px 0}
#objetivos-mercadeo article{background:#eef6fa;border-radius:10px;padding:16px;line-height:1.55}
#objetivos-mercadeo article p{margin:6px 0 10px}
#objetivos-mercadeo .scroll{overflow-x:auto}
#objetivos-mercadeo progress{accent-color:#00786c;width:7rem;display:block;margin:4px 0 0 auto}
#objetivos-mercadeo details{margin:14px 0;padding:12px;border:1px solid #d6e4ee;border-radius:8px}
#objetivos-mercadeo summary{cursor:pointer;font-weight:600}
#objetivos-mercadeo .why{display:inline-grid;place-items:center;width:26px;height:26px;padding:0;margin-left:5px;border:1px solid #57839e;background:white;color:#104f77;border-radius:50%;font-weight:bold;cursor:pointer}
#objetivos-mercadeo .why[aria-expanded=true]{background:#104f77;color:white}
#objetivos-mercadeo .explanation{background:#e8f6f3;padding:14px;line-height:1.55;border-radius:8px;margin:10px 0;max-width:85ch}
#objetivos-mercadeo .growth-board small,#objetivos-mercadeo article small{display:block;color:#45657c;font-size:.85em;margin:3px 0}
#objetivos-mercadeo .growth-state{display:inline-block;border-radius:12px;background:#edf3f8;color:#35526c;font-size:.9em;padding:3px 10px}
#objetivos-mercadeo .growth-state.attention{background:#fff0d6;color:#894600}
#objetivos-mercadeo .growth-state.ok{background:#dcf6ee;color:#075c50}
#objetivos-mercadeo .growth-alerts{padding:14px 18px;background:#fff8e9;color:#69450a;margin:18px 0;border-left:4px solid #dfa326;border-radius:8px}
#objetivos-mercadeo .growth-alerts h3{margin:0;color:inherit}
#objetivos-mercadeo ul{line-height:1.55;padding-left:20px;margin:8px 0 0}
#objetivos-mercadeo article{display:flex;flex-direction:column}
#objetivos-mercadeo article a{margin-top:auto}
#objetivos-mercadeo .growth-board td{vertical-align:middle}
</style>
<small>ARRENDAMIENTOS · <?= $h($goalPeriod) ?></small>
<h2>1.1 Crecimiento y fortalecimiento comercial</h2>
<?php
$board=\App\Services\MarketGrowth::dashboard($growth,$owners??[],$ownerActual??[],$model??[],$actualChannels??[],$m,$cut);
$todayGrowth=$marketToday??date('Y-m-d');
$weekStart=\App\Services\MarketGrowth::weekFor($year,$m,$todayGrowth);
$firstDay=sprintf('%04d-%02d-01',$year,$m?:1);
$lastDay=$m?date('Y-m-t',strtotime($firstDay)):"$year-12-31";
$weekEnd=date('Y-m-d',strtotime($weekStart.' +6 days'));
$future=$firstDay>$todayGrowth;
$weekLog=(!$future&&($weeklyNeeds['start']??null)===$weekStart)?$weeklyNeeds:[];
$weekLink=($markets??'').($weekLog?'&needsWeek='.$weekStart:'').'#necesidades';
$weekDate=static fn($v)=>date('d/m/Y',strtotime($v));
$pendingGrowth=$lateGrowth=$missingGrowth=[];
foreach($weekLog['rows']??[] as $task){
    if($task['publish'])continue;
    $pendingGrowth[]=$task;
    if(!$task['due'])$missingGrowth[]=$task;
    elseif($task['due']<$weekLog['end'])$lateGrowth[]=$task;
}
usort($pendingGrowth,static fn($a,$b)=>[$a['due']?:'9999',$a['rank'],$a['id']]<=>[$b['due']?:'9999',$b['rank'],$b['id']]);
$shortGrowth=array_filter($board,static fn($r)=>$r['gap']>0);
$hasDataIssue=!empty($ownerActual['n'])&&$ownerActual['n']===$ownerActual['cap'];
?>
<p class="growth-note"><?= $hasCut?'Resultados de '.$h($periodLabel).'. Los faltantes se calculan contra la meta al corte.':($future?'Planeación · los resultados y faltantes se habilitan al cierre.':'Período sin cierre · los resultados todavía están pendientes.') ?></p>
<?php if(empty($growth['rows'])):?><p class="warn">Presupuesto no disponible. Reintenta la consulta antes de fijar prioridades.</p><?php endif ?>
<div class="scroll"><table class="growth-board">
<thead><tr><th>Indicador</th><th><?= $m?'Meta mensual':'Meta anual' ?></th>
<?php if(!$m&&$hasCut):?><th>Meta al corte</th><?php endif ?>
<th>Resultado</th><th>Faltan / exceso</th><th>Estado</th></tr></thead>
<tbody>
<?php foreach($board as $item):
$gap=$item['gap'];$actualValue=$item['result'];
$state= !isset($item['target'])?'Sin meta':(!$hasCut?'Por cerrar':($gap===null?'Sin datos':($gap?($item['limit']?'Exceso':'Por completar'):($item['limit']?'Dentro del límite':'Cumplida'))));
?>
<tr><td><strong><?= $h($item['label']) ?></strong><small><?= $h($item['source']) ?></small></td>
<td><?= $fmtGoal($item['target']) ?></td>
<?php if(!$m&&$hasCut):?><td><?= $fmtGoal($item['plan']) ?></td><?php endif ?>
<td><strong><?= $fmtGoal($actualValue) ?></strong>
<?php if(!$item['limit']&&$item['plan']>0&&$actualValue!==null):?>
<progress aria-label="<?= $h($item['label']) ?> frente al plan" value="<?= min($actualValue,$item['plan']) ?>" max="<?= $item['plan'] ?>"></progress>
<?php endif ?></td><td><?= $fmtGoal($gap) ?></td>
<td><span class="growth-state <?= $gap===null?'':($gap?'attention':'ok') ?>"><?= $state ?></span></td></tr>
<?php endforeach ?>
</tbody></table></div>
<?php if(isset($growth['rows'][9]['target'],$growth['rows'][50]['target'])):?>
<p>Si se cumple el plan de entregas y se alcanza el máximo de salidas, la cartera crecería en <b><?= $fmtGoal($growth['rows'][9]['target']-$growth['rows'][50]['target']) ?> contratos</b>.</p>
<?php endif ?>
<div class="growth-alerts"><h3>Alertas para Mercadeo</h3>
<ul>
<?php if($lateGrowth):?><li><b><?= count($lateGrowth) ?> solicitudes vencidas.</b> Revisar con cada responsable antes de abrir otra solicitud.</li><?php endif ?>
<?php if($missingGrowth):?><li><?= count($missingGrowth) ?> solicitudes sin fecha de revisión. Asignar un plazo en Plan y seguimiento.</li><?php endif ?>
<?php if($shortGrowth):?><li><?= $h(implode(' · ',array_map(static fn($r)=>$r['label'].' · '.$r['gap'].($r['limit']?' sobre el máximo':' pendientes'),$shortGrowth))) ?>.</li><?php endif ?>
<?php if($hasDataIssue):?><li>El filtro de arriendo solo devolvió tareas captadas. Confirmar la modalidad de las demás antes de evaluar la conversión.</li><?php endif ?>
<?php if($hasCut&&empty($ownerActual)):?><li>Falta verificar la serie de propietarios. El guion indica un dato pendiente.</li><?php endif ?>
<li>Falta aprobar las metas de calificación y publicación. Validar campaña y área de origen antes de atribuir resultados a Mercadeo.</li>
</ul></div>
<h3>Actividades semanales de Mercadeo</h3>
<p><?= $future?'Semana de inicio propuesta':($weekEnd<$todayGrowth?'Última semana del período':'Semana en curso') ?> · <?= $weekDate($weekStart) ?> al <?= $weekDate($weekEnd) ?></p>
<?php if($weekLog):?>
<p>Bitácora al <?= $weekDate($weekLog['end']) ?> · <b><?= $weekLog['managed'] ?></b> solicitudes gestionadas esta semana · <b><?= $weekLog['captured'] ?></b> captaciones esta semana · <b><?= $weekLog['pending'] ?></b> pendientes de captar al corte.</p>
<?php elseif(!$future):?><p>Sin bitácora semanal disponible para este corte.</p><?php endif ?>
<div class="actions">
<article><small>Inicio de semana · Mercadeo</small><strong>Confirmar qué falta</strong><p>Contrastar búsquedas con disponibilidad por barrio, tipo y precio. Entregar a Captación una lista sin duplicados.</p><a href="<?= $h($markets??'') ?>#objetivo-oferta">Comparar demanda y oferta →</a></article>
<article><small>Mitad de semana · Mercadeo y Captación</small><strong>Contactar propietarios</strong><p>Registrar canal, campaña y próximo contacto. Confirmar con Captación qué inmuebles ya se pueden publicar.</p><a href="<?= $h($markets??'') ?>#origenes">Revisar captaciones →</a></article>
<article><small>Cierre semanal · Mercadeo y Comercial</small><strong>Revisar la pauta</strong><p>Comparar tareas y estudios por canal. Acordar qué anuncios ajustar y registrar quién revisará el resultado.</p><a href="<?= $h($markets??'') ?>#mercado-canales">Comparar canales →</a></article>
</div>
<?php if($pendingGrowth):?>
<h4>Próximas acciones · <?= min(3,count($pendingGrowth)) ?> de <?= count($pendingGrowth) ?></h4>
<div class="scroll"><table><thead><tr><th>Solicitud</th><th>Responsable</th><th>Revisión</th><th>Acción</th></tr></thead><tbody>
<?php foreach(array_slice($pendingGrowth,0,3) as $task):?>
<tr><td>#<?= (int)$task['id'] ?> · <?= $h($task['type'].' en '.$task['zone']) ?></td><td><?= $h($task['owner']) ?></td><td><?= $task['due']?$weekDate($task['due']):'Por definir' ?></td><td><?= $task['capture']?'Confirmar publicación':($task['due']?'Verificar contacto':'Acordar fecha') ?></td></tr>
<?php endforeach ?>
</tbody></table></div>
<?php endif ?>
<a class="btn active" href="<?= $h($weekLink) ?>"><?= $future?'Consultar bitácora vigente':'Ver solicitudes y seguimiento' ?> →</a>
<details id="growth-history"><summary>Histórico y metodología</summary>
<p>Fuente · Reportes Gerenciales. Presupuesto por funcionario y ejecución de Arrendamientos. Para todo el año, la meta anual incluye doce meses y el resultado acumula meses cerrados. Faltan las unidades necesarias para llegar a la meta al corte. En desocupaciones solo aparece el exceso sobre el máximo.</p>
<p>Las tareas de propietarios se agrupan por creación e incluyen recaptaciones y mixtas. Se cuentan tareas con publicación, no inmuebles únicos. Las captaciones presupuestadas se miden por ejecución. Los tres escenarios son referencias para planear. El detalle semanal corresponde a la bitácora de solicitudes de la semana completa y se lleva por separado.</p>
<?php if($year>=2027){
    require __DIR__.'/mercados_propietarios.php';
    require __DIR__.'/mercados_canales_plan.php';
} ?>
<?php if(!empty($growth['scenarios'])):?>
<h3>Oportunidades · escenarios anuales <?= $year ?></h3>
<p>Propuesta pendiente de validación para todo el año. Pulsa cada <strong>?</strong> para ver su cálculo. El mínimo y el superior usan un margen propuesto del 10 %.</p>
<div class="scroll"><table><thead><tr><th>Oportunidades</th><th>Mínimo</th><th>Objetivo</th><th>Superior</th></tr></thead><tbody>
<?php $explanations=[];
foreach($growth['scenarios'] as $segment=>$scenario):?>
<tr><td><?= $h($segment) ?></td>
<?php foreach($scenario['levels'] as $i=>$level):
    $label=$segment.' · '.['Mínimo','Objetivo','Superior'][$i];
    $reason=$scenario['help'];
    if($i!==1&&$level!==null){
        $percentage=$i===0?90:110;
        $reason='Tomamos el '.$percentage.' % del objetivo anual. '.$fmtGoal($scenario['levels'][1]).' × '.$percentage.' % = '.number_format($scenario['levels'][1]*$percentage/100,1,',','.').'. Redondeamos hacia arriba a '.$fmtGoal($level).' oportunidades. El margen es una decisión de planeación pendiente de aprobación.';
    }
    $helpId='growth-help-'.count($explanations);
    $explanations[$helpId]=[$label,$reason];?>
<td><?= $fmtGoal($level) ?><button class="why" type="button" aria-label="<?= $h('Ver cálculo de '.$label) ?>" aria-controls="<?= $helpId ?>" aria-expanded="false">?</button></td>
<?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
<?php foreach($explanations as $helpId=>[$label,$reason]):?>
<div class="explanation" id="<?= $helpId ?>" hidden><strong><?= $h($label) ?></strong><br><?= $h($reason) ?></div>
<?php endforeach ?>
<script>
{
 const buttons=document.querySelectorAll('#objetivos-mercadeo .why');
 for(const button of buttons)button.addEventListener('click',()=>{
   const show=button.getAttribute('aria-expanded')!=='true';
   for(const item of buttons){
     const open=show&&item===button;
     item.setAttribute('aria-expanded',String(open));
     document.getElementById(item.getAttribute('aria-controls')).hidden=!open;
   }
 });
}
</script>
<p>Propietarios · una oportunidad por tarea de captación o recaptación. Arrendatarios · una búsqueda puede abarcar varios barrios.</p>
<?php endif ?>
</details>
</section>
