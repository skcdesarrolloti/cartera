<?php
use App\Services\AdvisorAmounts as Money;
$values=$data['amounts'];
$actual=$values['actual'];$plan=$values['plan'];
$cutActual=$values['sum'];$cutPlan=$values['budget'];
$periodActual=$m?$actual[$m]:$cutActual;
$periodPlan=$m?$plan[$m]:$cutPlan;
$fmt=static fn($row,$key)=>Money::number($row[$key]??null,Money::isMoney($key));
?>
<style>
.money-report{margin:20px 0}.money-report h2{margin-top:20px}
.money-report .cards{align-items:stretch}.money-report .card{flex-basis:185px}
.money-report .card b{font-size:19px}.money-report .card.out{background:#fcf0e5}.money-report .out b{color:#903e1e}
.money-report .chosen{background:#ddecfc}.money-report .negative{color:#a33e17}
.money-report .pending{background:#fff3d3}.money-report td:first-child,.money-report th:first-child{position:sticky;left:0;background:#eef4fa}
.money-report .mini td,.money-report .mini th{font-size:13px;padding:7px}
@media print{.money-report,.money-print,.activity-print{break-before:page}.money-report td,.money-report th,.money-report .mini td,.money-report .mini th{font-size:9px;padding:4px}.money-report .mini{break-inside:avoid}.money-report p{font-size:11px}.money-report .card b{font-size:14px}.money-report .card{padding:7px}}
</style>
<div data-panel="resumen" class="money-report" id="valores">
<div class="cards">
<?php foreach(['entryCop'=>9,49=>50,'netCop'=>'net']as$key=>$units):?>
<div class="card <?= $key===49?'out':'' ?>"><?= Money::LABELS[$key] ?>
<b><?= $fmt($periodActual,$key) ?></b><?= $fmt($periodActual,$units) ?> contratos
<hr>Plan <?= $fmt($periodPlan,$key) ?> · <?= $fmt($periodPlan,$units) ?> contratos</div>
<?php endforeach ?>
</div>
<?php if(!empty($data['funnel']))require __DIR__.'/asesor_objetivos.php'; ?>
<?php if($company)require __DIR__.'/asesor_equipo.php'; ?>
<?php if($company&&$through)require __DIR__.'/asesor_saldo.php'; ?>
<?php require __DIR__.(isset($data['observations'])?'/asesor_observado.php':'/asesor_conversion.php'); ?>
<h2>Actividad del período</h2>
<div class="scroll"><table><thead><tr><th>Actividad</th><th>Cantidad</th><th>Meta</th><th>Cumplimiento</th><th>Valor COP</th><th>Meta COP</th><th>Cumplimiento COP</th></tr></thead>
<tbody>
<?php foreach([[9,'entryCop','Negocios'],[50,49,'Desocupaciones'],['net','netCop','Saldo'],[14,'studyCop','Estudios'],[5,'captureCop','Captaciones'],[3,null,'Precaptaciones'],['tasks',null,'Tareas']] as [$code,$amount,$label]):
$n=$data['actual'][$code===14?'total':$code]??null;$target=$t[$code]??null;
if(in_array($code,[9,50,'net','tasks'],true)){$n=$periodActual[$code]??null;$target=$periodPlan[$code]??null;}
$v=$periodActual[$amount]??null;$goal=$periodPlan[$amount]??null;
?>
<tr><td><?= $label ?></td><td><?= Money::number($n,false) ?></td><td><?= Money::number($target,false) ?></td>
<td><?= $target>0?\App\Services\AdvisorReview::pct($n,$target):'—' ?></td><td><?= Money::number($v) ?></td><td><?= Money::number($goal) ?></td><td><?= $goal>0?\App\Services\AdvisorReview::pct($v,$goal):'—' ?></td></tr>
<?php endforeach ?></tbody></table></div>
<p class="muted">En desocupaciones, superar la meta implica más salidas. El saldo de cánones excluye administración y no se suma a la facturación 1380.</p>
<?php if(!empty($actual[1]['undated'])):?><p class="warn">El reporte de desocupaciones señala <?= $actual[1]['undated'] ?> registros sin fecha confirmada. No se asignaron a ningún mes.</p><?php endif ?>
<?php if(!$company):?><p class="warn">Las salidas se vinculan al asesor original del contrato. Su meta es de empresa. No se evalúan como incumplimiento individual.</p><?php endif ?>
<?php foreach($actual as $ix=>$row)if(isset($row['reviewFee'])):?>
<p class="warn"><?= $months[$ix] ?> · Verificar en origen una cuota de administración de salida de <?= Money::number($row['reviewFee']) ?> superior al canon. El saldo de cánones no incluye esta cuota.</p>
<?php endif ?>
<details><summary>Promedios, administración y diferencias frente al plan</summary>
<div class="scroll"><table class="mini"><thead><tr><th>Variable · COP o cantidad</th><th>Resultado</th><th>Plan del período</th><th>Real − plan</th><th>Plan anual</th></tr></thead><tbody>
<?php foreach(Money::LABELS as $key=>$name):$v=$periodActual[$key]??null;$p=$periodPlan[$key]??null;?>
<tr><td><?= $name ?></td><td><?= $fmt($periodActual,$key) ?></td><td><?= $fmt($periodPlan,$key) ?></td>
<td><?= Money::number(isset($v,$p)?$v-$p:null,Money::isMoney($key)) ?></td><td><?= $fmt($values['annual'],$key) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<p class="muted">En desocupaciones una diferencia positiva indica más salidas. Los importes de estudios y captaciones son referencias comerciales, no ingresos. El guion indica falta de base completa o de presupuesto. Para comparar valores se muestra el canon sin cuota frente al presupuesto de negocios.</p>
</details></div>
<div data-panel="actividad" class="money-report">
<details><summary>Cuadros mensuales de cantidades y valores en pesos</summary>
<?php foreach(['Cánones de entrada y salida · COP'=>[9=>'Altas','entryCop'=>'Canon altas',50=>'Salidas',49=>'Canon salidas','net'=>'Saldo #','netCop'=>'Saldo COP'],
'Valores comerciales · COP'=>['tasks'=>'Tareas','captureCop'=>'Captaciones','studyCop'=>'Estudios','avgIn'=>'Promedio altas','avgOut'=>'Promedio salidas','entryGross'=>'Altas con adm.','exitGross'=>'Salidas con adm.']]as$title=>$columns):?>
<div class="money-print"><h2><?= $title ?></h2><p><?= $h($data['name']) ?> · <?= $year ?> · Resultado y, debajo, plan cuando existe.</p>
<div class="scroll"><table class="mini"><thead><tr><th>Mes</th><?php foreach($columns as $name):?><th><?= $name ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach($months+[13=>'Al corte'] as $j=>$label):$row=$j===13?$cutActual:$actual[$j];$budget=$j===13?$cutPlan:$plan[$j];?>
<tr class="<?= $m===$j||$j===13?'chosen':'' ?>"><td><?= $label ?></td>
<?php foreach($columns as $key=>$name):?>
<td class="<?= !isset($row[$key])?'pending':($row[$key]<0?'negative':'') ?>">
<?= $fmt($row,$key) ?>
<?php if($key==='captureCop'&&isset($row['partialCapture'])):?><br>Parcial <?= Money::number($row['partialCapture']) ?> (<?= $row['coverage'] ?>)<?php endif ?>
<?php if(isset($budget[$key])):?><br><small>Plan <?= $fmt($budget,$key) ?></small><?php endif ?></td>
<?php endforeach ?></tr><?php endforeach ?></tbody></table></div></div>
<?php endforeach ?>
<p class="muted">Fuentes · Ocupaciones y desocupaciones por fecha del movimiento, detalle de cuotas del dashboard, estudios por solicitud y captaciones de arriendo. Amarillo indica datos pendientes o parciales. Solo se totalizan series completas al corte.</p>
</details></div>
