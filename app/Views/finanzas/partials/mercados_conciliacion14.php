<h3>Resultados frente al presupuesto · <?= $year-1 ?> y <?= $year ?></h3>
<?php if(empty($company14)): ?>
<p class="warn"><?= $hasCut?'Comparativo pendiente de conciliación.':'El período seleccionado aún no ha cerrado.' ?></p>
<?php else:
$fmt14=static fn($v)=>$v===null?'—':number_format($v,0,',','.');
$period14=$m?$months[$m]:($cut===12?'Enero a diciembre':'Enero a '.$months[$cut]);
?>
<p><?= $h($period14) ?> en ambos años · Empresa consolidada. La brecha es el resultado menos la meta del mismo período. El guion indica información incompleta o un porcentaje sin base.</p>
<div class="scroll"><table class="growth-board"><thead><tr><th>Indicador</th>
<?php foreach($company14 as $y14=>$series14): ?><th>Real <?= $y14 ?></th><th>Meta <?= $y14 ?></th><th>Cumplimiento <?= $y14 ?></th><?php endforeach ?>
<th>Brecha <?= $year ?></th></tr></thead><tbody>
<?php foreach(\App\Services\CompanyResults14::LABELS as $key14=>$label14): ?>
<?php if($key14===3||$key14===19): ?><tr><th colspan="8" style="text-align:left"><?= $key14===3?'Arriendos':'Ventas' ?></th></tr><?php endif ?>
<tr><td><?= $h([25=>'Negocios registrados',26=>'Valor de negocios (COP)'][$key14]??$label14) ?></td>
<?php foreach($company14 as $series14):
$a14=$series14[$key14]['actual'];$p14=$series14[$key14]['plan']; ?>
<td><?= $fmt14($a14) ?></td><td><?= $fmt14($p14) ?></td><td><?= isset($a14)&&$p14>0?number_format(100*$a14/$p14,1,',','.').' %':'—' ?></td>
<?php endforeach ?>
<td><?= $fmt14(isset($a14,$p14)?$a14-$p14:null) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php foreach($company14 as $y14=>$s14): ?>
<?php if(isset($s14['own'],$s14[25]['actual'])&&$s14['own']!=$s14[25]['actual']): ?>
<p class="warn"><b><?= $y14 ?> · Ventas por conciliar.</b> Ejecución registra <?= $fmt14($s14[25]['actual']) ?> y el reporte de cierres confirma <?= $fmt14($s14['own']) ?> propias. Cumplimiento provisional. Validar identificación, fecha e intermediación antes de evaluar al equipo.</p>
<?php endif ?>
<?php endforeach ?>
<?php if(!isset($company14[$year][7]['actual'],$company14[$year][23]['actual'],$company14[$year-1][7]['actual'],$company14[$year-1][23]['actual'])): ?>
<p>Recaptaciones por validar con Ingeniería. Solicitar el ciclo, la modalidad y la fecha de reactivación. Una tarea de seguimiento por sí sola no acredita una recaptación.</p>
<?php endif ?>
<details><summary>Conciliar con publicaciones del 3.3 y ventas propias</summary>
<p>Presupuesto por empleado y mes frente a ejecución mensual y entregas de arriendo. Cada etapa tiene su propia fecha. Una recaptación recupera una ficha anterior. Las publicaciones mixtas se muestran aparte. Los negocios del presupuesto requieren contraste con la intermediación confirmada.</p>
<?php foreach($company14 as $y14=>$s14): ?>
<p><b><?= $y14 ?></b> · Nuevas por publicación en arriendo <?= $fmt14($s14['rent']) ?>, venta <?= $fmt14($s14['sale']) ?> y mixtas <?= $fmt14($s14['mixed']) ?>. Ventas propias confirmadas <?= $fmt14($s14['own']) ?>, externas <?= $fmt14($s14['external']) ?>.</p>
<?php endforeach ?></details>
<?php endif ?>
<small>Seguimiento de publicidad y visitas en 1.3 Portales y publicidad → Seguimiento del 1.3.</small>
