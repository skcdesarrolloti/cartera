<?php
$states21=['pending'=>'Por confirmar','other'=>'Otras o abiertas','later'=>'Postergadas','lost'=>'Pérdidas','won'=>'Con negocio'];
$rows21=$search['review21'];
$counts21=static fn($items)=>array_count_values(array_column($items,'state'))+array_fill_keys(array_keys($states21),0);
$queue21=static fn($c)=>$c['pending']+$c['other']+$c['later'];
uasort($rows21,static fn($a,$b)=>$queue21($counts21($b))<=>$queue21($counts21($a))?:count($b)<=>count($a));
$all21=array_merge(...array_values($rows21));
?>
<h3>Perfiles parciales por consultor · <?= $h($label) ?> · <?= count($all21) ?> búsquedas</h3>
<p>Cinco características físicas y sin máximo utilizable en ficha o notas. El responsable corresponde a la última tarea del período. Puede diferir de quien registró la solicitud. Verifique la vigencia y la autorización antes de contactar.</p>
<div class="scroll"><table><thead><tr><th>Consultor</th><th>Total</th><?php foreach($states21 as $title21): ?><th><?= $title21 ?></th><?php endforeach ?><th>Para revisar</th></tr></thead><tbody>
<?php foreach($rows21 as $owner21=>$items21): $count21=$counts21($items21); ?>
<tr><td><?= $h($owner21) ?></td><td><?= count($items21) ?></td><?php foreach($states21 as $k21=>$_title21): ?><td><?= $count21[$k21] ?></td><?php endforeach ?><td><strong><?= $queue21($count21) ?></strong></td></tr>
<?php endforeach;$count21=$counts21($all21); ?>
</tbody><tfoot><tr><th>Total parcial</th><td><?= count($all21) ?></td><?php foreach($states21 as $k21=>$_title21): ?><td><?= $count21[$k21] ?></td><?php endforeach ?><td><?= $queue21($count21) ?></td></tr></tfoot></table></div>
<p>Para revisar incluye casos por confirmar, otras o abiertas y postergadas. Verifique el estado actual en Comercial y respete la fecha de retoma. Audite pérdidas aparte y excluya negocios de la reactivación.</p>
<details><summary>Ver tareas por consultor y estado</summary>
<p><?= $sales?'Confirmar precio total de compra.':'Confirmar canon mensual y si incluye administración.' ?> Barrio y tipo pueden proceder del anuncio. No tome su precio como presupuesto.</p>
<?php foreach($rows21 as $owner21=>$items21): ?>
<h4><?= $h($owner21) ?> · <?= count($items21) ?></h4>
<div class="scroll"><table><thead><tr><th>Tarea</th><th>Creada</th><th>Estado</th><th>Barrio</th><th>Tipo</th><th>¿Tiene presupuesto?</th><th>Causa de pérdida</th></tr></thead><tbody>
<?php foreach($states21 as $k21=>$title21)foreach($items21 as $item21): if($item21['state']!==$k21)continue; ?>
<tr><td><?= $item21['task']?:'Pendiente' ?></td><td><?= $h($item21['date']) ?></td><td><?= $title21 ?></td><td class="wrap"><?= $h($item21['area']) ?></td><td><?= $h($item21['type']) ?></td><td><?= $item21['conflict']?'Revisar montos':match($item21['answer']){true=>'Sí, validar monto',false=>'No',null=>'Sin confirmar'} ?></td><td><?= $h($item21['reason']) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php endforeach ?>
</details>
