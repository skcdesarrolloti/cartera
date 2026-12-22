<?php
use App\Services\AdvisorReview as PortalReview;
$periodExpense=static function(array $values)use($m){
    if($m)return $values[$m]??null;
    return count($values)===12&&!in_array(null,$values,true)?array_sum($values):null;
};
$expenseText=static fn($value)=>$value===null?'Pendiente':'$ '.$fmtGoal($value);
$adBudget=$periodExpense($channelAds['months']??[]);
?>
<h3 id="presupuesto-portales" style="scroll-margin-top:var(--bar-height,190px);margin-top:22px">Portales y canales digitales · <?= $h($goalPeriod) ?></h3>
<p>Publicidad de la empresa · <b><?= $expenseText($adBudget) ?></b> · Cuenta 51951505. La distribución del gasto y de los cupos entre líneas está pendiente.</p>
<?php if($scope!=='arriendo'):?>
<p>Ventas · <?= $fmtGoal($totals['marketing']) ?> compradores previstos de Mercadeo. Falta acordar la distribución por canal.</p>
<?php endif ?>
<div class="scroll"><table class="growth-board" aria-label="Plan de portales y publicidad">
<thead><tr><th>Canal</th><?php if($scope!=='venta'):?><th>Tareas de arriendo previstas</th><?php endif ?><th>Publicidad de la empresa · COP</th></tr></thead>
<tbody>
<?php foreach(PortalReview::CHANNELS as $i=>$channel):
$series=$model['plan'][$i]??[];
$expected=$m?($series[$m-1]??null):(count($series)===12?array_sum($series):null);
?>
<tr><td><?= $h($channel) ?></td><?php if($scope!=='venta'):?><td><?= $fmtGoal($expected) ?></td><?php endif ?>
<td><?= $expenseText($periodExpense($channelAds['by'][$i]??[])) ?></td></tr>
<?php endforeach ?>
<?php if(isset($channelAds['by'][5])):?><tr><td>Sin asignar a un canal</td><?php if($scope!=='venta'):?><td>—</td><?php endif ?><td><?= $expenseText($periodExpense($channelAds['by'][5])) ?></td></tr><?php endif ?>
</tbody>
<tfoot><tr><th>Total</th><?php if($scope!=='venta'):?><th><?= $fmtGoal($digital) ?></th><?php endif ?><th><?= $expenseText($adBudget) ?></th></tr></tfoot>
</table></div>
<?php require __DIR__.'/mercados_capacidad.php'; ?>
<?php if($scope!=='venta'&&$year>=2027)require __DIR__.'/mercados_canales_plan.php'; ?>
