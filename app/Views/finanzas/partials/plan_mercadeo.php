<?php
use App\Services\AdvisorReview as R;
$sum=static fn($rows)=>array_map('array_sum',array_map(null,...array_values($rows)));
$annual=array_values($team);
foreach([3,5,9,14] as $k)$goals[$k]=$sum(array_map(static fn($p)=>$p['targets'][$k],$annual));
foreach($annual as $j=>$p){
    $allocation[$j]=R::spread(\App\Services\MarketGrowth::RENTAL_PLAN_2027[$j],$p['targets'][14]);
    $activity[$j]=R::spread(\App\Services\AdvisorGrowth::TASKS[array_keys($team)[$j]]??0,$p['targets'][14]);
}
$mk=$sum($allocation);$all=$sum($activity);$channel=R::channels($mk);$volume=$sum($channel);
$teamGoals=$goals;$teamMk=$mk;$teamTasks=$all;$teamDeals=$goals[9];
if($id){
    $position=array_search($id,array_keys($team),true);
    $all=$activity[$position];$mk=$allocation[$position];$goals=$team[$id]['targets'];
}
$portion=static fn($values)=>$period?$values[$period-1]:array_sum($values);
$planned=$portion($all);$marketingTasks=$portion($mk);$deals=$portion($goals[9]);$studies=$portion($goals[14]);
$expense=$period?($ads['months'][$period]??null):($ads['annual']??null);
if($period)$volume=$channel[$period-1];
$other=$portion($teamTasks)-$portion($teamMk);
$caption=($months[$period]??'Todo el año').' 2027';
$indicative=R::spread($portion($teamDeals),[...$volume,$other]);
$annualCost=static fn($row)=>$period?($row[$period]??null):(!$row||in_array(null,$row,true)?null:round(array_sum($row),2));
?>
<section id="plan"><h2>Plan de mercadeo · <?= $h($caption.' · '.($id?$team[$id]['name']:'Empresa')) ?></h2>
<div class="cards"><?php foreach([...($id?[]:['Publicidad de la empresa'=>$money($expense)]),'Tareas de Mercadeo'=>$marketingTasks.' de '.$planned,'Estudios'=>$studies,'Negocios'=>$deals]as$l=>$x):?><div class="card"><?= $l ?><b><?= $x ?></b></div><?php endforeach ?></div>
<?php if(!$id):?><p>Metas de la ficha anual. El gasto se consulta en <a href="<?= $h($base) ?>/finanzas/presupuesto-gestion/variables/costos-gastos?area_id=<?= $area ?>&amp;presupuesto_anio=2027&amp;cuenta=51951505">Publicidad</a> · versión <?= $ads['id']??'pendiente' ?>. <a href="?annual=operativo">Descargar plan mensual y academia · PDF del 17/12/2026</a>.</p><?php endif ?>
<h3>Conversiones de referencia para la gestión</h3>
<div class="cards"><?php foreach(['Captaciones ÷ precaptaciones'=>[$portion($goals[5]),$portion($goals[3])],'Estudios ÷ tareas'=>[$studies,$planned],'Negocios ÷ estudios'=>[$deals,$studies],'Negocios ÷ tareas'=>[$deals,$planned],'Participación de Mercadeo'=>[$marketingTasks,$planned]]as$l=>[$n,$d]):?><div class="card"><?= $l ?><b><?= R::pct($n,$d) ?></b><?= number_format($n,0,',','.') ?> ÷ <?= number_format($d,0,',','.') ?></div><?php endforeach ?></div>
<p>Son proporciones de planeación. Puede haber varias solicitudes por tarea. Para medir la conversión real de un canal, seguir durante 30 y 60 días las mismas tareas con identificador de origen y contar una sola vez cada contrato entregado.</p></section>
<?php if($id):?>
<section id="canales"><h2>Origen de las tareas · <?= $h($caption) ?></h2>
<div class="cards"><div class="card">Mercadeo<b><?= $marketingTasks ?></b></div><div class="card">Otros orígenes<b><?= $planned-$marketingTasks ?></b></div></div>
<p class="muted">El presupuesto por portal y los gastos compartidos se consultan en Consolidado.</p></section>
<section id="calendario"><h2>Calendario · <?= $h($team[$id]['name'].' · '.$caption) ?></h2>
<div class="scroll"><table><thead><tr><th>Mes</th><th>Mercadeo</th><th>Tareas totales</th><th>Estudios</th><th>Negocios</th></tr></thead><tbody>
<?php foreach($months as $num=>$label):if($period&&$num!==$period)continue;$ix=$num-1;?>
<tr><td><a href="?<?= $h(http_build_query(['periodo'=>$num]+$navigation['marketing'])) ?>#actividad"><?= $label ?></a></td>
<td><?= $mk[$ix] ?></td><td><?= $all[$ix] ?></td><td><?= $goals[14][$ix] ?></td><td><?= $goals[9][$ix] ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php else:?>
<section id="canales"><h2>Canales de toda la empresa · <?= $h($caption) ?></h2>
<div class="scroll"><table><tr><th>Origen</th><th>Tareas</th><th>Negocios orientativos</th><th>Presupuesto COP</th><th>COP por tarea</th></tr>
<?php foreach(R::CHANNELS as $j=>$l):$cost=$annualCost($ads['by'][$j]??[]);?>
<tr><td><?= $l ?></td><td><?= $volume[$j] ?></td><td><?= $indicative[$j] ?></td><td><?= $money($cost) ?></td><td><?= $money($cost===null||!$volume[$j]?null:$cost/$volume[$j]) ?></td></tr>
<?php endforeach ?>
<tr><td>Otros orígenes comerciales</td><td><?= $other ?></td><td><?= $indicative[5] ?></td><td>—</td><td>—</td></tr>
<tr><td>Partidas sin atribución directa</td><td>—</td><td>—</td><td><?= $money($annualCost($ads['by'][5]??[])) ?></td><td>—</td></tr>
<tfoot><tr><td>Total empresa</td><td><?= $portion($teamTasks) ?></td><td><?= $portion($teamDeals) ?></td><td><?= $money($expense) ?></td><td>—</td></tr></tfoot></table></div>
<p class="warn">Los negocios por canal son una hipótesis proporcional al volumen de tareas, sin historial de conversión individual por canal validado. Ya están dentro de los 292. Pendiente significa que no hay gasto directamente identificado. No repartir vallas, avisos, diseño ni campañas compartidas sin soporte.</p>
<details><summary>Academia · origen de las metas y costo presupuestado</summary><p>Base de enero a noviembre de 2026 de las tres asesoras. De 1.548 tareas, 883 provenían de Finca Raíz (590), web (107), Ciencuadras (73), Proppit (70) y otros digitales (43). Por asesora se multiplican los estudios propuestos por sus tareas por estudio históricas, redondeando hacia arriba. Para las nuevas se usa la relación conjunta. Se distribuye por meses según estudios y se conserva la mezcla anual de canales.</p><p>El costo por tarea es el gasto presupuestado del portal dividido entre sus tareas anuales. El mes de pago de una suscripción no determina los meses en que genera tareas. Para la eficiencia observada se requiere gasto ejecutado y tareas válidas del mismo período. No se atribuye automáticamente un contrato por cada solicitud.</p></details></section>
<section id="calendario"><h2>Calendario de la empresa · <?= $h($caption) ?></h2>
<p>El calendario muestra el total del equipo. El detalle de cada mes muestra las metas del asesor seleccionado. La matriz muestra tareas de arrendatarios. La captación de propietarios se controla aparte.</p>
<div class="scroll"><table><tr><th>Mes</th><?php foreach(R::CHANNELS as $l):?><th><?= $l ?></th><?php endforeach ?><th>Mercadeo</th><th>Equipo</th><th>Estudios</th><th>Negocios</th><th>Publicidad COP</th></tr>
<?php foreach($months as $j=>$l):if($period&&$j!==$period)continue;$ix=$j-1;?><tr><td><a href="?<?= $h(http_build_query(['periodo'=>$j]+$navigation['marketing'])) ?>#actividad"><?= $l ?></a></td>
<?php foreach([...$channel[$ix],$teamMk[$ix],$teamTasks[$ix],$teamGoals[14][$ix],$teamDeals[$ix],$money($ads['months'][$j]??null)] as $v):?><td><?= $v ?></td><?php endforeach ?></tr><?php endforeach ?>
<?php if(!$period):?><tfoot><tr><td>Año</td><?php foreach([...$volume,1824,3091,575,292,$money($ads['annual']??null)]as$v):?><td><?= $v ?></td><?php endforeach ?></tr></tfoot><?php endif ?></table></div>
<?php endif ?>
<?php foreach(R::EVENTS as $j=>[$name,$owner,$brief,$measure]):if($period&&$period!==$j+1)continue;?><details <?= $j+1===$m?'open id="actividad"':'' ?>><summary><?= $months[$j+1].' · '.$name ?></summary>
<?php if($id):?><p><?= $goals[14][$j]?$h($brief):'Sin meta activa este mes.' ?></p></details><?php continue;endif ?>
<p><b><?= $owner ?></b> · <?= $brief ?></p><p><b>Control</b> · <?= $measure ?>. Meta del equipo de propietarios, <?= $teamGoals[3][$j] ?> precaptaciones y <?= $teamGoals[5][$j] ?> captaciones.</p>
<div class="scroll"><table><tr><th>Asesora</th><th>Tareas de Mercadeo</th><th>Tareas totales</th><th>Estudios</th><th>Negocios</th><th>Conversión requerida</th></tr>
<?php foreach($annual as $i=>$p):$t=$p['targets'];if(($id&&$i!==$position)||(!$id&&!$t[14][$j]))continue;?><tr><td><?= $h($p['name']) ?></td><td><?= $allocation[$i][$j] ?></td><td><?= $activity[$i][$j] ?></td><td><?= $t[14][$j] ?></td><td><?= $t[9][$j] ?></td><td><?= R::pct($t[9][$j],$t[14][$j]) ?></td></tr><?php endforeach ?></table></div>
<p><b>Pagos previstos · <?= $money($ads['months'][$j+1]??null) ?></b></p>
<?php foreach($ads['lines']??[] as $line):$v=$line['months_values'][$j+1];if($v===0.0||$v===0)continue;?><div><?= $h($line['name'].' · '.($line['calculator']['description']??$line['category'])) ?> · <?= $money($v) ?></div><?php endforeach ?></details><?php endforeach ?></section>
