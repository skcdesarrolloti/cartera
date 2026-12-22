<?php
$trend=$closed&&$search?\App\Services\MarketDemandTrend::summarize($search,$year,$m?:1,$m?:$cut):[];

$annualUrl='?'.http_build_query(['view'=>'markets','focus'=>'demand','trend'=>1,'line'=>$line,'year'=>$year,'month'=>0]).'#comportamiento';
?>
<section id="comportamiento" hidden>
<nav aria-label="Operación del histórico">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $key=>$name):?>
<a class="btn <?= $line===$key?'active':'' ?>" <?= $line===$key?'aria-current="page"':'' ?> href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','trend'=>1,'line'=>$key,'year'=>$year,'month'=>$m])) ?>#comportamiento"><?= $name ?></a>
<?php endforeach ?>
<?php if(!$sales&&$year===2026):?><a class="btn" href="?view=markets&amp;focus=demand&amp;trend=1&amp;year=2027&amp;line=arriendo&amp;month=<?= $m ?>#comportamiento">Metas de 2027</a><?php endif ?>
<?php if($m):?><a href="<?= $h($annualUrl) ?>">Ver todo el año</a><?php endif ?>
</nav>
<h2>2.2 Comportamiento de la demanda · <?= $label ?> · <?= !$m&&$year===2027&&!$sales?"Plan anual":$h($range) ?> <?= $year ?></h2>
<?php
$demandPlan=(!$sales&&$year===2027&&!empty($team))?\App\Services\MarketDemandPlan::rental2027($team):[];
$panels=$demandPlan?['plan'=>'Metas mensuales']:[];
if($trend){
    $panels['history']='Resultados por mes';
    if(isset($search['crosses'][0]['outcome']))$panels['pivot']='Tabla dinámica';
    if(!$sales&&!empty($search['timingGroups']))$panels['timing']='Por consultor';
    if(!$sales&&!empty($search['scenario']))$panels['scenario']='Simulador';
}
?>
<?php if($panels):?>
<style>
#comportamiento [data-trend]{background:#edf4f8;color:#184777;border:0;padding:8px 12px}
#comportamiento [data-trend][aria-pressed=true]{background:#006d66;color:white}
</style>
<nav aria-label="Consultas del 2.2" style="gap:6px;flex-wrap:wrap">
<?php foreach($panels as $key=>$caption):?>
<button type="button" data-trend="<?= $key ?>" aria-controls="trend-<?= $key ?>" aria-pressed="<?= $key===array_key_first($panels)?'true':'false' ?>"><?= $caption ?></button>
<?php endforeach ?></nav>
<?php if($demandPlan):?><div id="trend-plan" data-trend-panel><?php require __DIR__.'/mercados_plan_demanda.php'; ?></div><?php endif ?>
<?php endif ?>
<div id="trend-history" data-trend-panel <?= $demandPlan&&$trend?'hidden':'' ?>>
<?php if(!$closed):?><p class="warn"><?= $demandPlan?'Proyección sin resultados cerrados para este período.':'El período aún no tiene cierre.' ?></p>
<?php elseif(!$trend):?><p class="warn"><?= isset($search['count'])&&$search['count']===0?'No se registraron búsquedas en este período.':'Falta conciliar la serie mensual con las búsquedas únicas del 2.1.' ?></p>
<?php else:
$series=$trend['series'];
$extreme=static fn($n)=>implode(', ',array_intersect_key($months,array_filter($series,static fn($r)=>$r['n']===$n)));
$compare=count($series)>1;
$comparison=\App\Services\MarketDemandTrend::compare($trend,$previousTrend??[]);
$priorTotal=array_sum(array_column($comparison,'before'));
$changeLabel=static fn($a,$b)=>$a?($b>$a?'+':'').number_format(100*($b-$a)/$a,1,',','.').' %':'—';
?>
<p>Reportes Gerenciales · Cada búsqueda se cuenta en el mes de su última tarea dentro del período. Solo meses cerrados.</p>
<div class="cards">
<div class="card">Búsquedas únicas<b><?= $number($search['count']) ?></b></div>
<?php if($compare):?>
<div class="card">Promedio mensual<b><?= number_format($trend['mean'],1,',','.') ?></b></div>
<?php if($trend['max']!==$trend['min']):?>
<div class="card">Mayor demanda<b><?= $h($extreme($trend['max'])) ?> · <?= $number($trend['max']) ?></b></div>
<div class="card">Menor demanda<b><?= $h($extreme($trend['min'])) ?> · <?= $number($trend['min']) ?></b></div>
<?php endif;endif ?>
</div>
<?php if($comparison):?>
<?php require __DIR__."/mercados_negocios.php"; ?><h3><?= $year-1 ?> frente a <?= $year ?> · <?= $h($range) ?></h3>
<?php if($compare):?><p>Alta y baja indican si el mes superó o quedó por debajo del promedio de su propio año en el período comparable. Promedios de <?= number_format($previousTrend['mean'],1,',','.') ?> y <?= number_format($trend['mean'],1,',','.') ?> búsquedas. Dos años dan una señal preliminar.</p><?php endif ?>
<div class="scroll"><table data-guide="pattern"><thead><tr><th>Mes</th><th><?= $year-1 ?></th><th><?= $year ?></th><th>Diferencia</th><th>Cambio interanual</th><th>Patrón</th></tr></thead><tbody>
<?php foreach($comparison as $i=>$pair):?>
<tr><td><?= $months[$i] ?></td><td><?= $number($pair['before']) ?></td><td><?= $number($pair['now']) ?></td><td><?= sprintf('%+d',$pair['delta']) ?></td><td><?= $changeLabel($pair['before'],$pair['now']) ?></td>
<td <?= $pair['signal']==='Alta en ambos años'?'style="background:#dcf4ee;font-weight:700"':'' ?>><?= $h($pair['signal']) ?></td></tr>
<?php endforeach ?>
</tbody><tfoot><tr><th>Total</th><th><?= $number($priorTotal) ?></th><th><?= $number($search['count']) ?></th><th><?= sprintf('%+d',$search['count']-$priorTotal) ?></th><th><?= $changeLabel($priorTotal,$search['count']) ?></th><th></th></tr></tfoot></table></div>
</details>
<?php elseif(isset($previousTrend)):?><p>Sin comparación verificada del año anterior.</p>
<?php else:?><a href="<?= $h(str_replace('month=0','month='.$m,$annualUrl)) ?>">Comparar con <?= $year-1 ?></a><?php endif ?>
<?php if(!$comparison):?><div class="scroll"><table data-guide="months"><tr><th>Mes</th><th>Búsquedas únicas</th></tr><?php foreach($series as $i=>$entry):?><tr><td><?= $months[$i] ?></td><td><?= $number($entry['n']) ?></td></tr><?php endforeach ?></table></div><?php endif ?>
<?php endif ?>
</div>
<?php if(isset($panels['pivot'])):?>
<div id="trend-pivot" data-trend-panel hidden>
<p>Compara meses y resultados. Para estudiar pérdidas, selecciona «Sin respuesta» y cruza cotización con seguimiento en Arriendos. Cada búsqueda cuenta una vez en el período.</p>
<?php $auditPivot=true;require __DIR__.'/mercados_perfiles_barrio.php';unset($auditPivot); ?>
</div>
<?php endif ?>
<?php if(isset($panels['timing'])):?>
<div id="trend-timing" data-trend-panel hidden><?php require __DIR__.'/mercados_tiempos.php'; ?></div>
<?php endif ?>
<?php if(isset($panels['scenario'])):?>
<div id="trend-scenario" data-trend-panel hidden><?php require __DIR__.'/mercados_simulacion.php'; ?></div>
<?php endif ?>
<script>
(()=>{
 const root=document.getElementById('comportamiento');
 const buttons=root.querySelectorAll('[data-trend]');
 for(const button of buttons)button.addEventListener('click',()=>{
   for(const b of buttons)b.setAttribute('aria-pressed',String(b===button));
   for(const p of root.querySelectorAll('[data-trend-panel]'))p.hidden=p.id!==button.getAttribute('aria-controls');
 });
})();
</script>
</section>
