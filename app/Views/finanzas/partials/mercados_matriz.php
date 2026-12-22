<?php
use App\Services\{AdvisorReview,MarketSalesTargets,SalesReview,PromotionScore,StrategicObjectivesService};
$totals=MarketSalesTargets::totals($salesTargets??[],$m);
$rentPlan=$growth['rows']??[];
$rentAmount=null;
try{
    $rentByMonth=AdvisorReview::yearGoals($growth['budgets']??[],0);
    $amounts=array_column($rentByMonth,'entryCop');
    $rentAmount=$m?($rentByMonth[$m]['entryCop']??null):(count($amounts)===12?array_sum($amounts):null);
}catch(\RuntimeException){error_log('Valores de arriendo por conciliar');}
$proposal=$year>=2027?PromotionScore::pilot($growth['monthlyGoals']??[],$promotionData['priorCaptures']['items']??[],StrategicObjectivesService::closedMonth($year-1),$m,12):[];
$digital=$model['months']??[];
$digital=$m?($digital[$m-1]??null):(count($digital)===12?array_sum($digital):null);
$goalText=static fn($v,$tag='Presupuesto',$cop=false)=>$v===null?'Pendiente':($cop?'$ ':'').$fmtGoal($v).'<small>'.$tag.'</small>';
$budgetOrPilot=static fn($key,$estimate)=>isset($totals[$key])?$goalText($totals[$key]):$goalText($totals[$estimate],'Estimación');
$pending='<span class="growth-state attention">Por definir</span>';
$matrix=[
    ['Precaptaciones',$goalText($rentPlan[3]['target']??null),$goalText($totals['pre'])],
    ['Captaciones',$goalText($rentPlan[5]['target']??null),$budgetOrPilot('captureGoal','captures')],
    ['Oportunidades de propietarios de Mercadeo',$goalText($proposal['qualified']??null,'Propuesta · calificadas'),$pending],
    ['Captaciones originadas por Mercadeo',$goalText($proposal['published']??null,'Propuesta · con primera publicación'),$pending],
    ['Oportunidades digitales de clientes',$goalText($digital,'Proyección · arrendatarios'),$goalText($totals['marketing'],'Estimación · compradores')],
    ['Estudios',$goalText($rentPlan[14]['target']??null),'No aplica'],
    ['Ofertas de compra','No aplica',$pending],
    ['Negocios concretados',$goalText($rentPlan[9]['target']??null),$budgetOrPilot('closeGoal','sales')],
    ['Valor de negocios',$goalText($rentAmount,'Cánones presupuestados',true),$goalText($totals['budget'],'Ventas presupuestadas',true)],
    ['Inventario necesario',$pending,$pending],
    ['Participación en portales',$pending,$pending],
    ['Inversión publicitaria por línea',$pending,$pending],
];
?>
<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
<h2 style="margin:0">1.1 Crecimiento y fortalecimiento comercial · <?= $h($goalPeriod) ?></h2>
<button form="advisor-year" type="submit" style="background:#006d65;color:white;padding:12px 18px;border:0;border-radius:8px;font-weight:700;cursor:pointer">↻ Actualizar metas</button>
</div>
<p>Vuelve a consultar los presupuestos de ambas líneas. Las alianzas se incorporan cuando tienen presupuesto de ventas en pesos.</p>
<?php if(!isset($salesTargets)):?><p class="warn">No se pudo verificar el presupuesto de Ventas. Vuelve a actualizar.</p>
<?php else:?>
<p><b>Ventas · <?= $year ?></b> · <?= $h(implode(' · ',array_column($salesTargets,'name'))?:'Sin asignación') ?>
<?php foreach(array_diff_key(SalesReview::EXTERNAL,$salesTargets) as $allyName):?> · <?= $h($allyName) ?> (sin presupuesto en pesos)<?php endforeach ?></p>
<?php endif ?>
<div class="scroll"><table class="growth-board" aria-label="Metas de Arriendos y Ventas">
<thead><tr><th>Indicador</th><th>Arriendos</th><th>Ventas</th></tr></thead>
<tbody><?php foreach($matrix as [$indicator,$rentalCell,$saleCell]):?>
<tr><td><?= $h($indicator) ?></td><td><?= $rentalCell ?></td><td><?= $saleCell ?></td></tr>
<?php endforeach ?></tbody></table></div>
<details><summary>¿De dónde salen las metas y qué falta definir?</summary>
<p>Reportes Gerenciales aporta los presupuestos del período. Las proyecciones y propuestas son referencias de trabajo. El aporte de Mercadeo forma parte del total de la empresa.</p>
<?php if($proposal):?><p>Arriendos · La diferencia positiva de cada mes entre el presupuesto y las captaciones del año previo se usa como propuesta de primeras publicaciones adicionales. Se divide cada diferencia por el <?= $proposal['rate'] ?> % y se redondea hacia arriba para estimar oportunidades. <?= $proposal['estimated']?'Se estimó diciembre con el promedio de los once meses anteriores.':'' ?> La atribución a Mercadeo requiere comprobar el origen.</p><?php endif ?>
<p>Ventas · El detalle por persona permite ajustar el precio, la conversión y el inventario disponible. La proporción digital de compradores no determina el aporte de propietarios de Mercadeo.</p>
<?php foreach($salesTargets??[] as $person):
$endMonth=$m?:12;
$pre=array_intersect_key($person['pre']??[],array_flip(range(1,$endMonth)));
$rate=$person['taskRate'][$endMonth]??null;
if(count($pre)!==$endMonth||$rate===null)continue;?>
<p><?= $h($person['name']) ?> · Hasta <?= $h($months[$endMonth]??$endMonth) ?>, <?= $fmtGoal(array_sum($pre)) ?> precaptaciones × <?= $h($rate) ?> % de efectividad acumulada requieren <?= $fmtGoal(ceil(array_sum($pre)*$rate/100)) ?> precaptaciones con tarea. Falta medir cuántas se captan.</p>
<?php endforeach ?>
<p>Por definir · Acordar la cuota de propietarios de Ventas y la conversión de ofertas a cierres. Para el inventario se requiere rotación y disponibilidad por línea. Para los portales y la pauta se requiere distribuir los cupos y el gasto compartido.</p>
</details>
<h3>Detalle por línea</h3>
