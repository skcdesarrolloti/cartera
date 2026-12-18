<?php
use App\Services\AdvisorWeekly as W;
use App\Repositories\AdvisorActionRepository as Action;
$stamp=static fn($date)=>implode('/',array_reverse(explode('-',$date)));
$link=static fn($change)=>'?'.http_build_query($change+$params);
$labels=W::LABELS+['deals'=>'Negocios'];
$focus=$weekly['rows'][$id];$goal=$focus['plan']['annual']['deals']??null;
$done=$focus['ytd']['deals'];$expected=$focus['plan']['ytd']['deals']??null;
$gap=isset($done,$expected)?$done-$expected:null;
$future=$from>$today;
$remaining=isset($done,$goal)?max(0,$goal-$done):null;
$cutDay=min($today,$until);
$activeWeeks=0;
foreach($weeks as $start=>$end){
    if($end<=$cutDay)continue;
    foreach($plan as $who=>$lim){
        if($id&&$who!==$id)continue;
        for($j=(int)substr(max($cutDay,$start),5,2);$j<=(int)substr($end,5,2);$j++)
            if(($lim['deals'][$j]??0)>0){$activeWeeks++;break 2;}
    }
}
?>
<style>
.weekly .cards{align-items:stretch}.weekly .behind{background:#fff1d1;color:#764300}.weekly .good{color:#00695d;background:#e7f8f2}
.weekly td,.weekly th{white-space:normal}.weekly td:first-child,.weekly th:first-child{min-width:150px}
.weekly td{min-width:110px}.weekly table{font-variant-numeric:tabular-nums}
.weekly input{display:block;font:inherit;width:100%;padding:9px;border-radius:7px;border:1px solid #b5cadb}
.weekly .fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin:12px 0}
.weekly .wrap{overflow-wrap:anywhere}.weekly .selected td{font-weight:bold;border-top:2px solid #00786e}
</style>
<div class="weekly">
<section>
<form method="get" class="flex"><input type="hidden" name="view" value="weekly">
<label>Asesor o empresa<select name="advisor"><?php foreach([0=>['name'=>'Empresa consolidada']]+$team as $pid=>$p):?>
<option value="<?= $pid ?>" <?= $id===$pid?'selected':'' ?>><?= $h($p['name']) ?></option><?php endforeach ?></select></label>
<label>Año<select name="year" onchange="this.form.week.disabled=true;this.form.requestSubmit()"><?php foreach([2026,2027] as $yr):?><option <?= $yr===$year?'selected':'' ?>><?= $yr ?></option><?php endforeach ?></select></label>
<label>Semana<select name="week"><?php foreach($weeks as $start=>$end):?>
<option value="<?= $start ?>" <?= $start===$from?'selected':'' ?>><?= $stamp($start) ?> – <?= $stamp($end) ?></option><?php endforeach ?></select></label>
<button>Consultar</button></form>
<p class="muted"><?= $h($focus['name']) ?> · <?= $future?'Semana futura. Resultados pendientes.':($until>=$today?'Semana en curso. Corte parcial al '.$stamp($today):'Acumulado al '.$stamp($until)) ?></p>
<?php if($message):?><p class="warn"><?= $h($message) ?></p><?php endif ?>
<div class="cards">
<div class="card">Meta anual de negocios<b><?= $goal??'—' ?></b></div>
<div class="card">Entregas acumuladas<b><?= $done??'—' ?></b><?= $future?'Plan al cierre':'Meta al corte' ?> · <?= $expected??'—' ?></div>
<div class="card <?= $gap<0?'behind':'' ?>">Frente al plan<b><?= $gap===null?'Pendiente':($gap===0?'Al día':($gap>0?'+':'').$gap.' negocios') ?></b></div>
<div class="card">Faltan para la meta<b><?= $remaining??'—' ?></b>
<?php if(isset($remaining)&&$activeWeeks):?><?= number_format($remaining/$activeWeeks,2,',','.') ?> por semana activa restante (<?= $activeWeeks ?>)<?php endif ?></div>
</div>
<?php if($year===2027):$limits=$focus['plan']['annual'];?>
<p><b>Plan de prevención anual</b> · <?= $limits['studies'] ?> estudios · <?= $limits['approved'] ?> aprobaciones propuestas · Máximo de <?= $limits['reject'] ?> rechazos, <?= $limits['early'] ?> desistimientos iniciales y <?= $limits['late'] ?> tras aprobar.</p>
<?php endif ?>
<?php if(isset($goal,$done,$expected)&&$expected>0):?>
<p>Si se mantiene el cumplimiento acumulado de <?= \App\Services\AdvisorReview::pct($done,$expected) ?>, el cierre orientativo sería de <b><?= round($goal*$done/$expected) ?> negocios</b>. Esta proyección conserva la distribución del plan y puede variar mucho al inicio del año.</p>
<?php endif ?>
<p><a href="#acciones">Revisar acciones correctivas</a> · <a href="?view=annual">Consultar acuerdo 2027</a></p>
</section>
<?php foreach(['week'=>'Semana del '.$stamp($from).' al '.$stamp($until),'ytd'=>($future?'Plan acumulado al '.$stamp($until):'Acumulado a '.$stamp($cutDay))] as $scope=>$heading):?>
<section><h2><?= $heading ?></h2>
<p class="muted">Resultado / meta. En las tres primeras columnas la meta es un máximo propuesto. En negocios es el mínimo previsto. <?= $year===2026?'En 2026 solo hay presupuesto de negocios.':'' ?></p>
<div class="scroll"><table><thead><tr><th>Asesor</th><?php foreach($labels as $label):?><th><?= $label ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach($weekly['rows'] as $pid=>$record):
if($id&&$pid!==$id)continue;
if($year===2026&&$pid&&!isset($record['plan']['annual']['deals'])&&!array_sum($record['ytd'])&&$pid!==$id)continue;?>
<tr class="<?= !$pid?'selected':'' ?>"><td>
<?php if(!$id&&isset($team[$pid])):?><a href="<?= $h($link(['advisor'=>$pid])) ?>"><?= $h($record['name']) ?></a><?php else:?><?= $h($record['name']) ?><?php endif ?></td>
<?php foreach($labels as $k=>$label):
$res=$record[$scope][$k];$lim=$record['plan'][$scope][$k]??null;
$flag=isset($res,$lim)&&!($scope==='week'&&$until>=$today&&$k==='deals')?(($k==='deals'?$res<$lim:$res>$lim)?'behind':'good'):'';
?>
<td class="<?= $flag ?>"><strong><?= $res??'—' ?></strong> / <?= $lim??'—' ?><?php if($flag==='behind'):?><br><?= $k==='deals'?'Faltan ':'Exceso ' ?><?= abs($res-$lim) ?><?php endif ?></td>
<?php endforeach ?></tr><?php endforeach ?></tbody></table></div>
</section><?php endforeach ?>
<section><h2>Causas de la semana</h2>
<?php $found=false;foreach($weekly['losses'] as $pid=>$byStage):
if($id&&$pid!==$id)continue;
foreach($byStage as $key=>$categories):
if(!isset($weekly['rows'][$pid]['week'][$key]))continue;$found=true;?>
<p><strong><?= $h($weekly['rows'][$pid]['name']) ?> · <?= W::LABELS[$key] ?></strong>
<?php foreach($categories as $category=>$qty):?> · <?= $h($category) ?> (<?= $qty ?>)<?php endforeach ?>
<?php if(isset($team[$pid])):?><br><a href="<?= $h($link(['person'=>$pid,'stage'=>$key])) ?>#acciones">Registrar o revisar acción</a><?php endif ?></p>
<?php endforeach;endforeach ?>
<?php if(!$found):?><p><?= $future?'Aún no hay resultados.':(in_array(null,array_slice($focus['week'],0,3),true)?'Detalle pendiente de conciliación.':'Sin pérdidas registradas en la semana.') ?></p><?php endif ?>
<details><summary>Cómo interpretar los resultados</summary>
<p>Las semanas van de lunes a domingo y se recortan en los límites del año. Los motivos provienen de Estudios de aseguradora y se agrupan por fecha de solicitud en Bogotá. El estado puede cambiar posteriormente. Se omiten aplazados, casos en espera y aprobados por entregar. Los negocios usan la fecha de entrega del contrato. Un guion indica datos futuros, incompletos o sin meta.</p>
<p>El acuerdo 2027 distribuye los límites de rechazos y desistimientos iniciales según los estudios previstos, y los posteriores según las aprobaciones propuestas. Cada semana recibe la diferencia entre las metas acumuladas por día, redondeadas por asesor. Un límite semanal de cero es una referencia de seguimiento. Revise el acumulado antes de evaluar. Los negocios incluyen todos los responsables de la empresa y las pérdidas no se vuelven a restar.</p></details></section>
<section id="acciones"><h2>Acciones correctivas</h2>
<?php if($saved):?><p class="good">Acción guardada.</p><?php endif ?>
<?php if($error):?><p class="warn"><?= $h($error) ?></p><?php endif ?>
<p class="muted">Acciones de la semana y pendientes anteriores. Se conserva una ficha por asesor, semana y etapa. Registra la causa sin incluir datos de clientes.</p>
<?php foreach($actions as $action):$pid=$action['asesor'];if($id&&$pid!==$id)continue;?>
<div class="wrap"><b><?= $stamp($action['inicio']) ?> · <?= $h($team[$pid]['name']??$pid) ?> · <?= W::LABELS[$action['etapa']] ?></b>
<p><?= $h($action['causa']) ?> → <?= $h($action['accion']) ?><br><?= $h($action['responsable']) ?> · <?= $stamp($action['plazo']) ?> ·
<strong class="<?= $action['estado']!=='Cerrada'&&$action['plazo']<$today?'behind':'' ?>"><?= $h($action['estado']) ?><?= $action['estado']!=='Cerrada'&&$action['plazo']<$today?' · Vencida':'' ?></strong>
<?= $h($action['evidencia']) ?> · <a href="<?= $h($link(['year'=>substr($action['inicio'],0,4),'week'=>$action['inicio'],'person'=>$pid,'stage'=>$action['etapa']])) ?>#acciones">Editar</a></p></div>
<?php endforeach ?>
<form method="get" class="flex" id="pick-action" action="#acciones">
<?php foreach($params as $key=>$value):?><input type="hidden" name="<?= $key ?>" value="<?= $value ?>"><?php endforeach ?>
<label>Asesor<select name="person"><?php foreach($team as $pid=>$p):if($id&&$pid!==$id)continue;?><option value="<?= $pid ?>" <?= $selected===$pid?'selected':'' ?>><?= $h($p['name']) ?></option><?php endforeach ?></select></label>
<label>Etapa<select name="stage"><?php foreach(W::LABELS as $key=>$name):?><option value="<?= $key ?>" <?= $stage===$key?'selected':'' ?>><?= $name ?></option><?php endforeach ?></select></label><button>Abrir ficha</button></form>
<h3 style="margin-top:20px"><?= $h($team[$selected]['name']) ?> · <?= W::LABELS[$stage] ?> · <?= $stamp($from) ?></h3>
<p>Sugerencia · <?= W::ACTIONS[$stage] ?></p>
<form method="post" id="correction" action="<?= $h($link(['person'=>$selected,'stage'=>$stage])) ?>#acciones">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="version" value="<?= (int)($weeklyEntry['version']??0) ?>"><input type="hidden" name="scope" value="<?= "$from-$selected-$stage" ?>">
<label>Causa revisada<input required name="causa" maxlength="250" value="<?= $h($weeklyEntry['causa']??'') ?>"></label>
<label>Acción acordada<textarea required name="accion" maxlength="1000"><?= $h($weeklyEntry['accion']??'') ?></textarea></label>
<div class="fields">
<label>Responsable<input required name="responsable" maxlength="100" value="<?= $h($weeklyEntry['responsable']??$team[$selected]['name']) ?>"></label>
<label>Fecha límite<input type="date" required name="plazo" min="<?= $from ?>" value="<?= $h($weeklyEntry['plazo']??$until) ?>"></label>
<label>Estado<select name="estado"><?php foreach(Action::STATES as $state):?><option <?= ($weeklyEntry['estado']??'')===$state?'selected':'' ?>><?= $state ?></option><?php endforeach ?></select></label></div>
<label>Resultado y evidencia · obligatorio al cerrar<textarea name="evidencia" maxlength="1000"><?= $h($weeklyEntry['evidencia']??'') ?></textarea></label>
<button>Guardar acción correctiva</button></form>
<script>
const corrective=document.getElementById('correction');let edited=false;
document.getElementById('pick-action').addEventListener('change',()=>{
    corrective.querySelector('button').disabled=true;
    corrective.querySelector('button').textContent='Pulsa Abrir ficha para cambiar de asesor o etapa';
});
corrective.oninput=()=>edited=true;corrective.onsubmit=()=>edited=false;
window.addEventListener('beforeunload',e=>{if(edited){e.preventDefault();e.returnValue=''}});
</script></section></div>
