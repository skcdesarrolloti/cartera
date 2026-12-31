<?php
$monthly14=$company14[$year]['months']??[];
$limit14=$m?min($cut,$m):$cut;
$total14=static function($key,$field,$end)use($monthly14){
    if(!$end)return null;
    $sum=0;
    for($i=1;$i<=$end;$i++){
        $v=$monthly14[$i][$key][$field]??null;
        if($v===null)return null;
        $sum+=$v;
    }
    return $sum;
};
?>
<h3>Control mensual · Presupuesto y ejecución <?= (int)$year ?></h3>
<?php if(!$monthly14): ?>
<p class="warn">No se pudo cargar el presupuesto. Actualice el informe.</p>
<?php else: ?>
<p><?= $limit14?'Acumulado de enero a '.mb_strtolower($months[$limit14]).'.':'Aún no hay meses cerrados.' ?> Al consultar todo el año se destaca primero el último mes cerrado después del acumulado. Cada celda muestra <b>presupuesto / ejecución</b>. El porcentaje compara la ejecución con el presupuesto y la brecha indica cuánto falta o sobra.</p>
<small>El guion indica dato pendiente. Los meses abiertos conservan su presupuesto y quedan fuera del cumplimiento. Los totales requieren todos los meses del período.</small>
<?php if($year>=2027)require __DIR__.'/mercados_referencias14.php'; ?>
<?php if($year>=2027): ?>
<section><h3>Qué mide cada área · Consultores y Mercadeo</h3>
<p><b>Consultores</b> · Se conserva la cuota anual de captaciones del presupuesto. Arriendos <?= $fmtGoal($total14(5,'plan',12)) ?> · Ventas <?= $fmtGoal($ref14(21,13)) ?> <?= $total14(21,'plan',12)===null?'(referencia homologada, pendiente de presupuesto)':'' ?>.</p>
<p><b>Mercadeo</b> · Compruebe por barrio, operación y mes si las captaciones de cualquier origen y las recaptaciones válidas cubren el perfil requerido. Active campañas solo por el faltante. Los excedentes de otro barrio no lo cubren.</p>
<p>Una ficha cotizable en el barrio solicitado puede contribuir a ambos indicadores. Cuéntela una sola vez en el consolidado. Los referidos identifican el origen y no aumentan la cuota del consultor. El plan territorial es una simulación, no modifica las metas individuales.</p>
</section>
<?php endif ?>
<?php foreach(['Arriendos'=>[3,5,7,9],'Ventas'=>[19,21,23,25,26]] as $line14=>$keys14): ?>
<?php $amber14=\App\Services\Goals18::lights($pilotBoard??[],$year,$line14==='Ventas'?'venta':'arriendo')['amber']; ?>
<h3><?= $line14 ?></h3>
<small>Cumple desde 100 %. En riesgo desde <?= (int)$amber14 ?> %. Por debajo, intervenir. Revise la brecha del mes frente al acumulado antes de ajustar la gestión.</small>
<div class="scroll"><table class="growth-board"><thead><tr><th>Mes</th>
<?php foreach($keys14 as $key14): ?><th><?= $h([25=>'Negocios registrados',26=>'Ventas (COP)'][$key14]??\App\Services\CompanyResults14::LABELS[$key14]) ?></th><?php endforeach ?>
</tr></thead><tbody>
<?php foreach(array_merge($limit14?[0]:[],$m?[$m]:($limit14?array_merge([$limit14],array_diff(range(1,12),[$limit14])):range(1,12)),[13]) as $i14):
$annual14=$i14===13;
$closed14=!$annual14&&$i14<=$cut; ?>
<tr <?= !$i14||$annual14?'style="background:#eaf4f6;font-weight:600"':'' ?>><td><?= $annual14?'Presupuesto anual':($i14?$h($months[$i14]):'Acumulado al corte') ?><?= $i14&&!$closed14&&!$annual14?'<small>Por cerrar</small>':'' ?></td>
<?php foreach($keys14 as $key14):
$p14=$annual14?$total14($key14,'plan',12):($i14?$monthly14[$i14][$key14]['plan']:$total14($key14,'plan',$limit14));
$a14=$i14?($monthly14[$i14][$key14]['actual']??null):$total14($key14,'actual',$limit14); ?>
<td><?= $fmtGoal($p14) ?><?php if(!$annual14): ?> / <b><?= $fmtGoal($a14) ?></b>
<?php if($closed14&&isset($a14)&&$p14>0): ?>
<small><span class="growth-state <?= $a14>=$p14?'ok':(100*$a14>=$p14*$amber14?'attention':'bad') ?>"><?= $a14>=$p14?'Cumple':(100*$a14>=$p14*$amber14?'En riesgo':'Intervenir') ?> · <?= number_format(100*$a14/$p14,1,',','.') ?> %</span> <?= $a14==$p14?'En meta':(($a14>$p14?'Exceso de ':'Faltan ').$fmtGoal(abs($a14-$p14))) ?></small>
<?php elseif($closed14): ?><small><?= !isset($p14)?'Sin presupuesto':($p14==0?'Meta en cero':'Sin ejecución informada') ?></small><?php endif; endif ?>
<?php if($year>=2027&&!isset($p14)&&in_array($key14,[21,25],true)&&($refValue14=$ref14($key14,$i14))!==null): ?>
<small><?= $key14===21?'Cuota homologada':'Estimación' ?> · <?= $fmtGoal($refValue14) ?></small>
<?php endif ?></td>
<?php endforeach ?></tr>
<?php endforeach ?></tbody></table></div>
<?php endforeach ?>
<small>Fuente · Presupuesto mensual por empleado, ejecución comercial y entregas. Los negocios registrados se contrastan con los cierres propios. Las ventas de terceros quedan fuera de ese control.</small>

<?php endif ?>
