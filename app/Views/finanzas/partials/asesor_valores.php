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
<div class="money-report" id="valores">
<h2>Entradas, desocupaciones y saldo · <?= $h($data['period']) ?></h2>
<div class="cards">
<?php foreach(['entryCop'=>9,49=>50,'netCop'=>'net']as$key=>$units):?>
<div class="card <?= $key===49?'out':'' ?>"><?= Money::LABELS[$key] ?>
<b><?= $fmt($periodActual,$key) ?></b><?= $fmt($periodActual,$units) ?> contratos
<hr>Plan <?= $fmt($periodPlan,$key) ?> · <?= $fmt($periodPlan,$units) ?> contratos</div>
<?php endforeach ?>
</div>
<p>El saldo mide contratos y cánones mensuales incorporados menos retirados. Las cuotas de administración se muestran aparte. Este saldo no se suma a la facturación 1380.</p>
<?php if(!empty($actual[1]['undated'])):?><p class="warn">El reporte de desocupaciones señala <?= $actual[1]['undated'] ?> registros sin fecha confirmada. No se asignaron a ningún mes.</p><?php endif ?>
<?php if(!$company):?><p class="warn">Las salidas se vinculan al asesor original del contrato. Su meta es de empresa. No se evalúan como incumplimiento individual. <a href="?view=month&amp;advisor=0&amp;year=<?= $year ?>&amp;month=<?= $m ?>#valores">Ver consolidado</a></p><?php endif ?>
<?php foreach($actual as $ix=>$row)if(isset($row['reviewFee'])):?>
<p class="warn"><?= $months[$ix] ?> · Verificar en origen una cuota de administración de salida de <?= Money::number($row['reviewFee']) ?> superior al canon. El saldo de cánones no incluye esta cuota.</p>
<?php endif ?>
<div class="scroll"><table class="mini"><thead><tr><th>Variable · COP o cantidad</th><th>Resultado</th><th>Plan del período</th><th>Real − plan</th><th>Plan anual</th></tr></thead><tbody>
<?php foreach(Money::LABELS as $key=>$name):$v=$periodActual[$key]??null;$p=$periodPlan[$key]??null;?>
<tr><td><?= $name ?></td><td><?= $fmt($periodActual,$key) ?></td><td><?= $fmt($periodPlan,$key) ?></td>
<td><?= Money::number(isset($v,$p)?$v-$p:null,Money::isMoney($key)) ?></td><td><?= $fmt($values['annual'],$key) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<p class="muted">En desocupaciones una diferencia positiva indica más salidas. Los importes de estudios y captaciones son referencias comerciales, no ingresos. El guion indica falta de base completa o de presupuesto. Para comparar valores se muestra el canon sin cuota frente al presupuesto de negocios.</p>
<div class="money-print"><h2>Movimiento mensual · <?= $year ?></h2>
<div class="annual-grid">
<?php foreach(['entryCop','studyCop',50,49] as $key):
$isCop=Money::isMoney($key);$maxAmount=1;
foreach($months as $j=>$label)$maxAmount=max($maxAmount,$actual[$j][$key]??0,$plan[$j][$key]??0);
?>
<figure class="trend"><header><h3><?= Money::LABELS[$key] ?></h3><small><?= $isCop?'Millones COP':'Contratos' ?></small></header>
<div class="muted">Real <?= $fmt($cutActual,$key) ?> · Plan al corte <?= $fmt($cutPlan,$key) ?></div>
<svg viewBox="0 0 552 145" aria-label="<?= Money::LABELS[$key] ?> por mes">
<path d="M0 116H552 M0 72H552 M0 28H552" stroke="#d1dfe6" stroke-dasharray="4 3"/>
<?php foreach($months as $j=>$label):$x=23+46*($j-1);$v=$actual[$j][$key]??null;$p=$plan[$j][$key]??null;
$vh=round(88*($v??0)/$maxAmount);$ph=round(88*($p??0)/$maxAmount);$n=$v??$p;?>
<a href="<?= $h($detail($j)) ?>" class="selection">
<title><?= $label ?> · Real <?= $fmt($actual[$j],$key) ?> · Plan <?= $fmt($plan[$j],$key) ?></title>
<rect x="<?= $x-21 ?>" y="2" width="42" height="142" fill="<?= $j===$m?'#ddecfc':'transparent' ?>"/>
<?php if(isset($v)):?><rect x="<?= $x-11 ?>" y="<?= 116-$vh ?>" width="22" height="<?= $vh ?>" rx="3" fill="<?= $key===49||$key===50?'#bb5c28':'#007b70' ?>"/><?php endif ?>
<?php if(isset($p)):?><rect x="<?= $x-16 ?>" y="<?= 114-$ph ?>" width="32" height="4" fill="#234d80" stroke="white"/><?php endif ?>
<text x="<?= $x ?>" y="<?= 108-max($vh,$ph) ?>" text-anchor="middle" style="font-size:11px"><?= $n===null?'—':($isCop?number_format($n/1000000,1,',','.'):$n) ?></text>
<text x="<?= $x ?>" y="135" text-anchor="middle"><?= mb_substr($label,0,3) ?></text></a>
<?php endforeach ?></svg></figure><?php endforeach ?></div>
<p class="muted">Barras verdes para entradas y estudios, naranjas para salidas. La línea azul representa la meta. Si falta el resultado, el número indica el plan.</p></div>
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
</div>
