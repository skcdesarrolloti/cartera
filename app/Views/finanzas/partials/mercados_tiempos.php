<?php
$timings=$search['timingGroups'];
$company=$timings['all'];
uasort($timings,static fn($a,$b)=>strcasecmp($a['name'],$b['name']));
unset($timings['all']);
$timings=['all'=>$company]+$timings;
$timingRate=static fn(int $num,int $den)=>$den?$num.' de '.$den.' · '.number_format(100*$num/$den,1,',','.').' %':'—';
?>
<details open id="comparacion-tiempos">
<summary>Por consultor · <?= $company['silent']['n']??0 ?> sin respuesta y <?= $company['won']['n']??0 ?> con entrega</summary>
<p>La comparación muestra qué proporción de cada grupo recibió atención en plazo. Cada búsqueda se asigna una vez al responsable de la última tarea del período. Las gestiones pueden corresponder a varios consultores.</p>
<div class="scroll"><table data-guide="timing">
<thead><tr><th>Consultor</th><th>Grupo</th><th>Búsquedas</th><th>Cotización ≤ 2 h</th><th>Retoma ≤ 8 h</th><th>Ambos plazos cumplidos</th></tr></thead>
<tbody>
<?php foreach($timings as $key=>$person):foreach(['silent'=>'Sin respuesta','won'=>'Con entrega'] as $group=>$title):
$stats=$person[$group]??[];
?>
<tr <?= $key==='all'?'style="background:#e2f4f1;font-weight:600"':'' ?>>
<td><?= $h($person['name']) ?></td><td><?= $title ?></td><td><?= $stats['n']??0 ?></td>
<td><?= $timingRate($stats['quote']??0,$stats['n']??0) ?></td>
<td><?= $timingRate($stats['follow']??0,$stats['eligible']??0) ?></td>
<td><?= $stats['both']??0 ?></td>
</tr>
<?php endforeach;endforeach ?>
</tbody></table></div>
<p>La primera cotización se mide desde la creación de la primera tarea. La retoma es el primer intento humano o llamada saliente posterior a la cotización y anterior al estudio. Se excluyen automatismos. Los tiempos se calculan en horas hábiles de Bogotá.</p>
<details><summary>Ver casos fuera de plazo, avances y datos pendientes</summary>
<div class="scroll"><table data-guide="late"><thead><tr><th>Consultor</th><th>Grupo</th><th>Cotización tardía</th><th>Sin cotización</th><th>Sin hora</th><th>Retoma tardía</th><th>Sin retoma</th><th>Estudio previo o en plazo</th><th>Retoma sin base</th></tr></thead><tbody>
<?php foreach($timings as $key=>$person):foreach(['silent'=>'Sin respuesta','won'=>'Con entrega'] as $group=>$title):?>
<tr><td><?= $h($person['name']) ?></td><td><?= $title ?></td>
<?php foreach(['late','missing','unverified','delayed','absent','early','pending'] as $metric):?>
<td><?= $person[$group][$metric]??0 ?></td>
<?php endforeach ?></tr>
<?php endforeach;endforeach ?>
</tbody></table></div>
<p>La base de retoma suma las oportunas, las tardías y los casos sin retoma registrada. Se apartan los estudios previos o en plazo sin retoma anterior y los casos sin hora de cotización válida o historial verificable. Sin registro no demuestra ausencia de gestión.</p>
</details>
<p>Estos dos grupos excluyen otros resultados. La diferencia entre ellos no mide la conversión global ni prueba que el tiempo causara el cierre.</p>
</details>
