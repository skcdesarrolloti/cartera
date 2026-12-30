<?php
$quota14=\App\Services\MarketSalesTargets::rentalQuota($growth['budgets']??[],$year);
$refs14=[];
foreach(range(1,12) as $n14){
    $t14=\App\Services\MarketSalesTargets::totals($salesTargets??[],$n14);
    $refs14[$n14]=[21=>$t14['captureReference'],25=>$t14['sales']];
}
$ref14=static function($key,$index)use($monthly14,$refs14,$limit14){
    $months=$index===13?range(1,12):($index?[$index]:range(1,$limit14));
    $sum=0;
    foreach($months as $n){
        $v=$monthly14[$n][$key]['plan']??$refs14[$n][$key]??null;
        if(!isset($v))return null;
        $sum+=$v;
    }
    return $sum;
};
?>
<details><summary>Ventas · ¿De dónde salen las metas de captaciones y negocios?</summary>
<p>Reportes Gerenciales registra por separado captaciones (21), número de negocios (25) y pesos de venta (26). Cuando falta una cantidad, la tabla muestra debajo una referencia de planificación. El cumplimiento oficial solo usa el presupuesto registrado.</p>
<p><b>Captaciones.</b> Se toma la cuota mensual individual de arriendos cuando coincide entre los consultores con meta positiva. Se aplica una vez por consultor interno con presupuesto en pesos de venta. Si las cuotas difieren, se requiere definir cuál corresponde.</p>
<p><b>Negocios.</b> Se reutiliza la estimación del 1.1. Por consultor se divide el presupuesto acumulado en pesos por el precio medio de referencia, se redondea hacia arriba y se restan los negocios previstos hasta el mes anterior. El precio histórico requiere validar las ventas propias.</p>
<?php foreach($salesTargets??[] as $plan14): ?>
<p><?= $h($plan14['name']) ?> · Precio de referencia <?= isset($plan14['price'])?'$ '.$fmtGoal($plan14['price']):'pendiente' ?> · Rotación supuesta <?= $fmtGoal($plan14['rotation']) ?> %.</p>
<?php endforeach ?>
<div class="scroll"><table class="growth-board"><thead><tr><th>Mes</th><th>Consultores de arriendo con cuota</th><th>Cuota individual</th><th>Captaciones de venta previstas</th><th>Negocios previstos</th></tr></thead><tbody>
<?php foreach($m?[$m]:range(1,12) as $n14): ?>
<tr><td><?= $h($months[$n14]) ?></td><td><?= $fmtGoal($quota14[$n14]['people']??null) ?></td><td><?= $fmtGoal($quota14[$n14]['value']??null) ?></td><td><?= $fmtGoal($ref14(21,$n14)) ?></td><td><?= $fmtGoal($ref14(25,$n14)) ?></td></tr>
<?php endforeach ?></tbody></table></div>
</details>
