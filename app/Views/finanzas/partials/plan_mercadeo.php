<?php
use App\Services\AdvisorReview as R;
$sum=static fn($rows)=>array_map('array_sum',array_map(null,...array_values($rows)));
$annual=array_values($team);
foreach([3,5,9,14] as $k)$goals[$k]=$sum(array_map(static fn($p)=>$p['targets'][$k],$annual));
foreach($annual as $j=>$p){
    $allocation[$j]=R::spread([604,107,573,270,270][$j],$p['targets'][14]);
    $activity[$j]=R::spread(\App\Services\AdvisorGrowth::TASKS[array_keys($team)[$j]]??0,$p['targets'][14]);
}
$mk=$sum($allocation);$all=$sum($activity);$channel=R::channels($mk);$volume=$sum($channel);
$other=array_sum($all)-array_sum($mk);
$indicative=R::spread(array_sum($goals[9]),[...$volume,$other]);
$annualCost=static fn($row)=>!$row||in_array(null,$row,true)?null:round(array_sum($row),2);
?>
<section id="plan"><h2>Plan de mercadeo 2027 · metas de gestión propuestas</h2>
<div class="cards"><?php foreach(['Publicidad · 51951505'=>$money($ads['annual']??null),'Tareas de Mercadeo'=>'1.824 de 3.091','Estudios'=>'575','Negocios'=>'292']as$l=>$x):?><div class="card"><?= $l ?><b><?= $x ?></b></div><?php endforeach ?></div>
<p>Metas de la ficha anual. El gasto se consulta en <a href="<?= $h($base) ?>/finanzas/presupuesto-gestion/variables/costos-gastos?area_id=<?= $area ?>&amp;presupuesto_anio=2027&amp;cuenta=51951505">Publicidad</a> · versión <?= $ads['id']??'pendiente' ?>. <a href="?annual=operativo">Descargar plan mensual y academia · PDF del 17/12/2026</a>.</p>
<h3>Conversiones de referencia para la gestión</h3>
<div class="cards"><?php foreach(['Captaciones ÷ precaptaciones'=>[1000,1250],'Estudios ÷ tareas'=>[575,3091],'Negocios ÷ estudios'=>[292,575],'Negocios ÷ tareas'=>[292,3091],'Participación de Mercadeo'=>[1824,3091]]as$l=>[$n,$d]):?><div class="card"><?= $l ?><b><?= R::pct($n,$d) ?></b><?= number_format($n,0,',','.') ?> ÷ <?= number_format($d,0,',','.') ?></div><?php endforeach ?></div>
<p>Son proporciones de planeación. Puede haber varias solicitudes por tarea. Para medir la conversión real de un canal, seguir durante 30 y 60 días las mismas tareas con identificador de origen y contar una sola vez cada contrato entregado.</p></section>
<section id="canales"><h2>¿Qué debe aportar cada canal?</h2>
<div class="scroll"><table><tr><th>Origen</th><th>Tareas</th><th>Negocios orientativos</th><th>Presupuesto COP</th><th>COP por tarea</th></tr>
<?php foreach(R::CHANNELS as $j=>$l):$cost=$annualCost($ads['by'][$j]??[]);?>
<tr><td><?= $l ?></td><td><?= $volume[$j] ?></td><td><?= $indicative[$j] ?></td><td><?= $money($cost) ?></td><td><?= $money($cost===null?null:$cost/$volume[$j]) ?></td></tr>
<?php endforeach ?>
<tr><td>Otros orígenes comerciales</td><td><?= $other ?></td><td><?= $indicative[5] ?></td><td>—</td><td>—</td></tr>
<tr><td>Partidas sin atribución directa</td><td>—</td><td>—</td><td><?= $money($annualCost($ads['by'][5]??[])) ?></td><td>—</td></tr>
<tfoot><tr><td>Total empresa</td><td>3.091</td><td>292</td><td><?= $money($ads['annual']??null) ?></td><td>—</td></tr></tfoot></table></div>
<p class="warn">Los negocios por canal son una hipótesis proporcional al volumen de tareas, sin historial de conversión individual por canal validado. Ya están dentro de los 292. Pendiente significa que no hay gasto directamente identificado. No repartir vallas, avisos, diseño ni campañas compartidas sin soporte.</p>
<details><summary>Academia · origen de las metas y costo presupuestado</summary><p>Base de enero a noviembre de 2026 de las tres asesoras. De 1.548 tareas, 883 provenían de Finca Raíz (590), web (107), Ciencuadras (73), Proppit (70) y otros digitales (43). Por asesora se multiplican los estudios propuestos por sus tareas por estudio históricas, redondeando hacia arriba. Para las nuevas se usa la relación conjunta. Se distribuye por meses según estudios y se conserva la mezcla anual de canales.</p><p>El costo por tarea es el gasto presupuestado del portal dividido entre sus tareas anuales. El mes de pago de una suscripción no determina los meses en que genera tareas. Para la eficiencia observada se requiere gasto ejecutado y tareas válidas del mismo período. No se atribuye automáticamente un contrato por cada solicitud.</p></details></section>
<section id="calendario"><h2>Calendario de actividades y metas por canal</h2>
<p>Selecciona un mes para ver el encargo, las metas por asesora y los conceptos pagaderos. La matriz muestra tareas de arrendatarios. La captación de propietarios se controla aparte.</p>
<div class="scroll"><table><tr><th>Mes</th><?php foreach(R::CHANNELS as $l):?><th><?= $l ?></th><?php endforeach ?><th>Mercadeo</th><th>Equipo</th><th>Estudios</th><th>Negocios</th><th>Publicidad COP</th></tr>
<?php foreach($months as $j=>$l):$ix=$j-1;?><tr><td><a href="?view=marketing&amp;month=<?= $j ?>#actividad"><?= $l ?></a></td>
<?php foreach([...$channel[$ix],$mk[$ix],$all[$ix],$goals[14][$ix],$goals[9][$ix],$money($ads['months'][$j]??null)] as $v):?><td><?= $v ?></td><?php endforeach ?></tr><?php endforeach ?>
<tfoot><tr><td>Año</td><?php foreach([...$volume,1824,3091,575,292,$money($ads['annual']??null)]as$v):?><td><?= $v ?></td><?php endforeach ?></tr></tfoot></table></div>
<?php foreach(R::EVENTS as $j=>[$name,$owner,$brief,$measure]):?><details <?= $j+1===$m?'open id="actividad"':'' ?>><summary><?= $months[$j+1].' · '.$name ?></summary>
<p><b><?= $owner ?></b> · <?= $brief ?></p><p><b>Control</b> · <?= $measure ?>. Meta del equipo de propietarios, <?= $goals[3][$j] ?> precaptaciones y <?= $goals[5][$j] ?> captaciones.</p>
<div class="scroll"><table><tr><th>Asesora</th><th>Tareas de Mercadeo</th><th>Tareas totales</th><th>Estudios</th><th>Negocios</th><th>Conversión requerida</th></tr>
<?php foreach($annual as $i=>$p):$t=$p['targets'];if(!$t[14][$j])continue;?><tr><td><?= $h($p['name']) ?></td><td><?= $allocation[$i][$j] ?></td><td><?= $activity[$i][$j] ?></td><td><?= $t[14][$j] ?></td><td><?= $t[9][$j] ?></td><td><?= R::pct($t[9][$j],$t[14][$j]) ?></td></tr><?php endforeach ?></table></div>
<p><b>Pagos previstos · <?= $money($ads['months'][$j+1]??null) ?></b></p>
<?php foreach($ads['lines']??[] as $line):$v=$line['months_values'][$j+1];if($v===0.0||$v===0)continue;?><div><?= $h($line['name'].' · '.($line['calculator']['description']??$line['category'])) ?> · <?= $money($v) ?></div><?php endforeach ?></details><?php endforeach ?></section>
