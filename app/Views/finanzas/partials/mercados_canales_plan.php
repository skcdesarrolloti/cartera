<?php
use App\Services\AdvisorReview as ChannelReview;
$planMoney=static fn($x)=>$x===null?'—':'$ '.number_format($x,0,',','.');
$planPct=static fn($x,$n)=>$n?number_format(100*$x/$n,1,',','.').' %':'—';
$sumCosts=static function($row){
    return count($row)===12&&!in_array(null,$row,true)?array_sum($row):null;
};
$monthlyActions=[
    'Confirmar vigencias y cupos. Etiquetar enlaces y formularios.',
    'Revisar anuncios sin tareas y renovar portadas por segmento.',
    'Reservar destacados para los barrios con oferta disponible y mayor brecha.',
    'Recuperar búsquedas con opción agotada y ofrecer alternativas.',
    'Revisar precio y fotos de diez fichas sin visitas.',
    'Enviar requisitos al cotizar y revisar tareas que no pasan a estudio.',
    'Preparar alternativas por barrio y canon antes de pautar.',
    'Probar dos mensajes de reactivación con autorización previa.',
    'Repetir anuncios que generaron estudios y comparar con septiembre anterior.',
    'Probar páginas web por barrio y medir solicitudes válidas.',
    'Comparar conversiones a 60 días y negociar renovaciones.',
    'Revisar vigencias pagadas y trasladar pendientes sin duplicarlos.'
];
$channelActions=[
    'Revisar cupos activos cada lunes. Probar portada y precio en diez anuncios con pocas consultas y comparar tareas por aviso a 14 días.',
    'Crear páginas por barrio y canon. Marcar el origen del formulario y de WhatsApp. Medir búsquedas válidas por visita.',
    'Corregir fichas sin fotos, precio o disponibilidad. Rotar destacados y comparar tareas con estudio por anuncio activo.',
    'Verificar sincronización y duplicados. Identificar el portal de destino y medir entregas por referencia publicada.',
    'Etiquetar cada campaña. Probar dos mensajes por segmento. Mantener el que produzca más estudios por peso invertido.'
];
?>
<details id="plan-canales"><summary>Arrendatarios · plan por canal, presupuesto e historial de cálculo</summary>
<?php if(empty($model)):?>
<p class="warn">Plan pendiente. Se necesitan metas de estudios de los doce meses y datos comparables del año anterior. Revisa las versiones guardadas más abajo.</p>
<?php else:
$basePlan=$model['base'];$last=$basePlan['cut'];
$visibleMonths=$m?[$m]:range(1,12);
$comparable=$m?($m<=$last?[$m]:[]):range(1,$last);
$planSum=static function($series,$range){
    if(!$range)return null;
    $total=0;
    foreach($range as $j){
        if(!isset($series[$j-1]))return null;
        $total+=$series[$j-1];
    }
    return $total;
};
$baseCount=array_sum(array_map(static fn($s)=>$planSum($s,$comparable),$basePlan['tasks']));
$planned=$planSum($model['months'],$comparable);
?>
<h3>¿Cuántas tareas adicionales necesitamos?</h3>
<?php if($baseCount):?>
<p><?= $h($m?$months[$m]:'Enero a '.mb_strtolower($months[$last])) ?> · <?= $fmtGoal($baseCount) ?> en <?= $year-1 ?> frente a <?= $fmtGoal($planned) ?> previstas en <?= $year ?>.
<strong>Diferencia de <?= $fmtGoal($planned-$baseCount) ?> tareas (<?= $planPct($planned-$baseCount,$baseCount) ?>).</strong></p>
<?php else:?><p>Sin referencia comparable para este mes.</p><?php endif ?>
<p>Meta anual de los cinco canales <strong><?= $fmtGoal(array_sum($model['months'])) ?> tareas</strong>. Publicidad de toda la empresa <strong><?= $planMoney($model['annual']) ?></strong> en el año. Cuenta 51951505 · <?= $model['budgetId']?'versión '.(int)$model['budgetId']:'presupuesto pendiente' ?>.</p>
<div class="scroll"><table><thead><tr><th>Canal</th><th>Base <?= $year-1 ?></th><th>Plan comparable</th><th>Diferencia</th><th>Plan anual</th><th>Publicidad anual</th><th>COP por tarea prevista</th></tr></thead><tbody>
<?php foreach(ChannelReview::CHANNELS as $i=>$name):
$old=$planSum($basePlan['tasks'][$i],$comparable);$new=$planSum($model['plan'][$i],$comparable);
$cost=$sumCosts($model['cost'][$i]??[]);$qty=array_sum($model['plan'][$i]);?>
<tr><td><?= $h($name) ?></td><td><?= $fmtGoal($old) ?></td><td><?= $fmtGoal($new) ?></td><td><?= $fmtGoal($old===null?null:$new-$old) ?></td><td><?= $fmtGoal($qty) ?></td><td><?= $planMoney($cost) ?></td><td><?= $planMoney($cost!==null&&$qty?$cost/$qty:null) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<p>Partidas sin atribución directa · <?= $planMoney($sumCosts($model['cost'][5]??[])) ?>. El guion indica falta de base. Los pagos presupuestados corresponden a la empresa. Verifica la vigencia de cada suscripción y el uso compartido con Ventas antes de evaluar costos.</p>
<h3>Plan de trabajo mensual</h3>
<p>Cada celda indica tareas previstas y, entre paréntesis, la diferencia frente al mismo mes del año anterior. El pago mensual puede cubrir varios meses de servicio.</p>
<div class="scroll"><table><thead><tr><th>Mes</th><?php foreach(ChannelReview::CHANNELS as $name):?><th><?= $h($name) ?></th><?php endforeach ?><th>Total</th><th>Pago previsto</th><th>Acción prioritaria sugerida</th></tr></thead><tbody>
<?php foreach($visibleMonths as $j):?>
<tr><td><?= $h($months[$j]) ?></td><?php foreach($model['plan'] as $i=>$series):
$old=$basePlan['tasks'][$i][$j-1]??null;?>
<td><?= $series[$j-1] ?> <?= $old===null?'(—)':sprintf('(%+d)',$series[$j-1]-$old) ?></td>
<?php endforeach ?><td><b><?= $model['months'][$j-1] ?></b></td><td><?= $planMoney($model['payments'][$j]??null) ?></td>
<td class="wrap" style="min-width:225px"><?= $h($monthlyActions[$j-1]) ?><?= $j===1&&$year===2027?' Pauta desde el 11.':'' ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php foreach(ChannelReview::CHANNELS as $i=>$name):?><p><strong><?= $h($name) ?></strong> · <?= $h($channelActions[$i]) ?></p><?php endforeach ?>
<?php if(!empty($reviewOnly)):?>
<h3>¿Funcionó la gestión?</h3>
<p>Los lunes, Mercadeo revisa cupos usados y tareas válidas con Comercial. A 30 y 60 días, conciliar búsquedas, estudios y contratos por campaña. Si faltan tareas, revisar exposición. Si hay tareas sin avance, revisar disponibilidad, precio y atención antes de aumentar la pauta.</p>
<div class="scroll"><table><thead><tr><th>Canal</th><th>Conversión base</th><th>Meta al corte</th><th>Tareas</th><th>Cumplimiento</th><th>Con estudio</th><th>Entregas</th><th>Conversión</th></tr></thead><tbody>
<?php $closedRange=array_filter($visibleMonths,static fn($n)=>$n<=$cut);
foreach(ChannelReview::CHANNELS as $i=>$name):
$expected=$planSum($model['plan'][$i],$closedRange);
$done=$planSum($actualChannels['tasks'][$i]??[],$closedRange);
$studied=$planSum($actualChannels['studies'][$i]??[],$closedRange);
$won=$planSum($actualChannels['wins'][$i]??[],$closedRange);?>
<tr><td><?= $h($name) ?></td><td><?= $planPct($planSum($basePlan['wins'][$i],$comparable),$planSum($basePlan['tasks'][$i],$comparable)) ?></td>
<td><?= $fmtGoal($expected) ?></td><td><?= $fmtGoal($done) ?></td><td><?= $done===null?'—':$planPct($done,$expected) ?></td><td><?= $fmtGoal($studied) ?></td><td><?= $fmtGoal($won) ?></td><td><?= $planPct($won,$done) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<small>Solo meses cerrados. Entregas de las tareas del canal ÷ tareas. El embudo por medio aproxima la atribución. El costo real por negocio queda pendiente del gasto ejecutado y los contratos únicos atribuibles.</small>
<?php endif ?>
<?php endif ?>
<details><summary>Cómo se calcula y qué cambió cada año</summary>
<p>Desde 2028, al consultar el año, se usan los meses cerrados del año anterior (mínimo once) y el presupuesto de estudios de Arrendamientos. La base de 2027 conserva enero a noviembre de 2026. Fuente · Reportes Gerenciales, embudo por medio, estudios de aseguradoras y presupuestos.</p>
<p>Para cada cupo se multiplican los estudios previstos por las tareas de los canales por estudio histórico. Se redondea hacia arriba. Sin referencia individual se usa la del equipo. La distribución sigue los estudios de cada mes y el peso anual de los canales, conservando los totales. Otros digitales agrupa Mercado Libre, publicidad, Facebook, Mitula, Instagram y Google Ads.</p>
<?php if(!empty($historyFailed)):?><p class="warn">No se pudo confirmar el archivo de versiones.</p><?php endif ?>
<?php foreach($modelHistory??[] as $snapshot):
$saved=json_decode($snapshot['modelo'],true);
if(!$saved)continue;?>
<details><summary><?= (int)$saved['year'] ?> · <?= $fmtGoal(array_sum($saved['months'])) ?> tareas · registro <?= (int)$snapshot['id'] ?> · <?= $h($snapshot['creado']) ?> UTC</summary>
<p>Modelo <?= (int)$saved['version'] ?> · <?= $saved['base']['cut'] ?> meses de <?= $saved['year']-1 ?> · Publicidad <?= $planMoney($saved['annual']) ?> · versión <?= $saved['budgetId']??'pendiente' ?>.</p>
<div class="scroll"><table><tr><th>Base del cupo</th><th>Meta estudios</th><th>Tareas históricas</th><th>Estudios históricos</th><th>Tareas previstas</th></tr>
<?php foreach($saved['parts'] as $k=>[$goal,$n,$den,$qty,$method]):?><tr><td><?= $k+1 ?> · <?= $h($method) ?></td><td><?= $goal ?></td><td><?= $n ?></td><td><?= $den ?></td><td><?= $qty ?></td></tr><?php endforeach ?></table></div>
<div class="scroll"><table><tr><th>Canal</th><th>Peso base</th><?php foreach($months as $label):?><th><?= $h(mb_substr($label,0,3)) ?></th><?php endforeach ?></tr>
<?php foreach($saved['plan'] as $i=>$series):?><tr><td><?= $h(ChannelReview::CHANNELS[$i]) ?></td><td><?= $saved['base']['weights'][$i] ?></td><?php foreach($series as $qty):?><td><?= $qty ?></td><?php endforeach ?></tr><?php endforeach ?></table></div>
</details>
<?php endforeach ?>
</details>
</details>
