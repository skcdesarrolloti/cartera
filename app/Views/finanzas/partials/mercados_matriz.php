<?php
use App\Services\{AdvisorReview,MarketSalesTargets,SalesReview,PromotionScore};
$totals=MarketSalesTargets::totals($salesTargets??[],$m);
$rentPlan=$growth['rows']??[];
$rentAmount=null;
try{
    $rentByMonth=AdvisorReview::yearGoals($growth['budgets']??[],0);
    $amounts=array_column($rentByMonth,'entryCop');
    $rentAmount=$m?($rentByMonth[$m]['entryCop']??null):(count($amounts)===12?array_sum($amounts):null);
}catch(\RuntimeException){error_log('Valores de arriendo por conciliar');}
$proposal=PromotionScore::ownerPlan($year,$growth['monthlyGoals']??[],$m);
$digital=$model['months']??[];
$digital=$m?($digital[$m-1]??null):(count($digital)===12?array_sum($digital):null);
$goalText=static fn($v,$tag='Presupuesto',$cop=false)=>$v===null?'Pendiente':($cop?'$ ':'').$fmtGoal($v).'<small>'.$tag.'</small>';
$budgetOrPilot=static fn($key,$estimate)=>isset($totals[$key])?$goalText($totals[$key]):$goalText($totals[$estimate],'Estimación');
$pending='<span class="growth-state attention">Por definir</span>';
$scope=$budgetScope??'total';
$sumGoal=static fn($a,$b,$label)=>$a===null||$b===null?'Pendiente':$goalText($a+$b,$label);
$offersCell=$goalText($totals['offers'],'Propuesta · total');
if(isset($totals['digitalOffers']))$offersCell.='<small>De Mercadeo · '.$fmtGoal($totals['digitalOffers']).'</small>';
$split=\App\Services\MarketAdSplit::build($channelAds??[],$model??[],$salesTargets??[]);
$allocation=$split['periods'][$m]??[];
$matrix=[
    ['Precaptaciones',$goalText($rentPlan[3]['target']??null),$goalText($totals['pre']),$sumGoal($rentPlan[3]['target']??null,$totals['pre'],'Presupuesto')],
    ['Captaciones',$goalText($rentPlan[5]['target']??null),!isset($totals['captureGoal'])&&isset($totals['captureReference'])?$goalText($totals['captureReference'],'Cuota homologada'):$budgetOrPilot('captureGoal','captures'),$sumGoal($rentPlan[5]['target']??null,$totals['captureGoal']??$totals['captureReference']??$totals['captures'],isset($totals['captureGoal'])?'Presupuesto':(isset($totals['captureReference'])?'Incluye cuota homologada':'Incluye estimación'))],
    ['Oportunidades de propietarios de Mercadeo',$goalText($proposal['qualified']??null,'Propuesta · calificadas'),$goalText($totals['owners'],'Propuesta · calificadas'),$sumGoal($proposal['qualified']??null,$totals['owners'],'Propuesta')],
    ['Captaciones originadas por Mercadeo',$goalText($proposal['captures']??null,'Propuesta · incluidas en el total'),$goalText($totals['attributed'],'Propuesta · incluidas en el total'),$sumGoal($proposal['captures']??null,$totals['attributed'],'Propuesta')],
    ['Oportunidades digitales de clientes',$goalText($digital,'Proyección · arrendatarios'),$goalText($totals['marketing'],'Estimación · compradores'),$sumGoal($digital,$totals['marketing'],'Proyección')],
    ['Estudios',$goalText($rentPlan[14]['target']??null),'No aplica',$goalText($rentPlan[14]['target']??null,'Solo arriendos')],
    ['Ofertas de compra','No aplica',$offersCell,$goalText($totals['offers'],'Solo ventas')],
    ['Negocios concretados',$goalText($rentPlan[9]['target']??null),$budgetOrPilot('closeGoal','sales'),$sumGoal($rentPlan[9]['target']??null,$totals['closeGoal']??$totals['sales'],isset($totals['closeGoal'])?'Presupuesto':'Incluye estimación')],
    ['Valor de negocios',$goalText($rentAmount,'Cánones presupuestados',true),$goalText($totals['budget'],'Ventas presupuestadas',true),'Ver por línea'],
    ['Inventario necesario',$pending,$pending,$pending],
    ['Participación en portales',$pending,$pending,'100 % de uso<small>Propuesta · cupos simultáneos</small>'],
    ['Inversión publicitaria por línea',$goalText($allocation['rent']??null,'Propuesta',true),$goalText($allocation['sale']??null,'Propuesta',true),$goalText($allocation['total']??null,'Presupuesto',true)],
];
?>
<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
<h2 style="margin:0">1.1 Crecimiento y fortalecimiento comercial · <?= $h($goalPeriod) ?></h2>
<a class="btn" href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'review','year'=>$year,'month'=>$m,'line'=>$line??'arriendo','scope'=>$scope])) ?>#control14">Comparar mes y acumulado · 1.4.1</a>

</div>
<nav aria-label="Presupuesto por línea" style="display:flex;gap:8px;flex-wrap:wrap;margin:16px 0">
<?php foreach(['total'=>'Consolidado','arriendo'=>'Arrendamientos','venta'=>'Ventas'] as $key=>$name):
$query=['view'=>'markets','focus'=>'growth','scope'=>$key,'line'=>$key==='venta'?'venta':'arriendo','year'=>$year,'periodo'=>$m];
if(!empty($salesScenario))$query['scenario']=$salesScenario;
?>
<a class="btn <?= $scope===$key?'active':'' ?>" <?= $scope===$key?'aria-current="page" style="background:#006d65;color:white"':'' ?> href="?<?= $h(http_build_query($query)) ?>#objetivos-mercadeo"><?= $name ?></a>
<?php endforeach ?>
</nav>
<div data-report-market="objetivos"></div>

<details><summary>¿Qué cuenta como oportunidad calificada?</summary>
<p>Contacto válido, intención confirmada, operación y siguiente gestión. Para propietarios, verificar autorización y propiedad identificable. Para arrendatarios y compradores, registrar zona o flexibilidad, presupuesto y plazo. Una nueva llamada sobre la misma necesidad no crea otra oportunidad.</p>
<p>El primer medio comprobable recibe el origen. Quien la atiende puede ser diferente de quien la generó. Las proyecciones comerciales se mantienen separadas de las metas aprobadas por versión.</p></details>
<?php if($scope==='total'):?>
<p>Se suman metas por línea. Un inmueble mixto puede atender ambas, por lo que la suma de captaciones no representa inmuebles únicos. Los cánones mensuales y los precios de venta se muestran por separado.</p>
<?php endif ?>
<?php if($scope!=='arriendo'):?>
<?php if(!isset($salesTargets)):?><p class="warn">No se pudo verificar el presupuesto de Ventas. Vuelve a actualizar.</p>
<?php else:?>
<p><b>Ventas · <?= $year ?></b> · <?= $h(implode(' · ',array_column($salesTargets,'name'))?:'Sin asignación') ?>
<?php foreach(array_diff_key(SalesReview::EXTERNAL,$salesTargets) as $allyName):?> · <?= $h($allyName) ?> (sin presupuesto en pesos)<?php endforeach ?></p>
<?php endif ?>
<?php endif ?>
<div class="scroll"><table class="growth-board" aria-label="Presupuesto comercial">
<thead><tr><th>Indicador</th>
<?php if($scope!=='venta'):?><th>Arriendos</th><?php endif ?>
<?php if($scope!=='arriendo'):?><th>Ventas</th><?php endif ?>
<?php if($scope==='total'):?><th>Consolidado</th><?php endif ?></tr></thead>
<tbody><?php foreach($matrix as [$indicator,$rentalCell,$saleCell,$totalCell]):
if(($scope==='venta'&&$saleCell==='No aplica')||($scope==='arriendo'&&$rentalCell==='No aplica'))continue;?>
<tr><td><?= $h($indicator) ?></td>
<?php if($scope!=='venta'):?><td><?= $rentalCell ?></td><?php endif ?>
<?php if($scope!=='arriendo'):?><td><?= $saleCell ?></td><?php endif ?>
<?php if($scope==='total'):?><td style="background:#e9f6f3;font-weight:600"><?= $totalCell ?></td><?php endif ?></tr>
<?php endforeach ?></tbody></table></div>
<details><summary>¿De dónde salen las metas y qué falta definir?</summary>
<p>Reportes Gerenciales aporta los presupuestos del período. Las proyecciones y propuestas son referencias de trabajo. El aporte de Mercadeo forma parte del total de la empresa.</p>
<?php if($scope!=='venta'&&$proposal):?><p>Arriendos · Propuesta anual de <?= $year ?>. Obtener <?= $proposal['annual']['captures'] ?> captaciones de <?= $proposal['annual']['qualified'] ?> oportunidades calificadas exige convertir el <?= number_format(100*$proposal['annual']['captures']/$proposal['annual']['qualified'],2,',','.') ?> %. Se distribuyen según el peso mensual del presupuesto de captaciones, conservando los totales anuales. La atribución requiere comprobar el origen. La publicación se mide aparte.</p><?php endif ?>
<?php if($scope!=='arriendo'):?>
<p>Ventas · El detalle por persona permite ajustar el precio, la conversión y el inventario disponible. La cuota de captación se aplica a las captaciones necesarias. Se divide ese aporte por la conversión de propietarios para estimar oportunidades. Los cierres se dividen por la conversión de ofertas. Se aplica la participación digital de compradores a las ofertas para estimar el aporte de Mercadeo.</p>
<?php foreach($salesTargets??[] as $person):
$endMonth=$m?:12;
$pre=array_intersect_key($person['pre']??[],array_flip(range(1,$endMonth)));
$rate=$person['taskRate'][$endMonth]??null;
if(count($pre)!==$endMonth||$rate===null)continue;?>
<p><?= $h($person['name']) ?> · Hasta <?= $h($months[$endMonth]??$endMonth) ?>, <?= $fmtGoal(array_sum($pre)) ?> precaptaciones × <?= $h($rate) ?> % de efectividad acumulada requieren <?= $fmtGoal(ceil(array_sum($pre)*$rate/100)) ?> precaptaciones con tarea. Falta medir cuántas se captan.</p>
<?php endforeach;endif ?>
<p>Por definir · Para el inventario se requiere rotación y disponibilidad por línea. Falta confirmar el reparto de cupos por línea y aprobar la distribución de la pauta.</p>
</details>
