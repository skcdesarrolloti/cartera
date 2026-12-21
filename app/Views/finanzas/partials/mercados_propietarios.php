<?php
use App\Services\MarketOwners;
$ownerLevels=$owners['levels']??[null,null,null];
$channelName=static fn($key)=>ucfirst(str_replace('_',' ',(string)$key));
$growth['scenarios']['Propietarios']=['levels'=>$ownerLevels,'help'=>'Proyección anual de la empresa. Se anualizan las tareas de captación y recaptación del año anterior a partir de meses cerrados. Se conserva la mezcla por canal. El margen de ±10 % es una propuesta. Falta atribuir cada campaña a Mercadeo.'];
?>
<details id="plan-propietarios"><summary>Propietarios · histórico, conversión y tres niveles por canal y mes</summary>
<?php if(empty($owners)):?>
<?php if(!empty($ownerNotice)):?><p><?=$h($ownerNotice)?></p><?php endif;?>
<p class="warn">Pendiente de conciliación de la API. Se requieren al menos once meses cerrados y un total verificable. No se aplica la estimación anterior.</p>
<?php else:
$priorOwners=$owners['prior'];$ownerCut=$owners['cut'];$allOwners=$owners['total'];
$rateOwners=static fn($row,$d)=>empty($row['n'.$d])?'—':$row['w'.$d].' / '.$row['n'.$d].' · '.number_format($row['w'.$d]*100/$row['n'.$d],1,',','.').' %';
$ownerRange=$m?[$m]:range(1,12);
$ownerTable=static function($name,$nums)use($owners,$fmtGoal,$h,$ownerCut,$rateOwners){
    $values=[];$counts=[];$hasBase=false;
    $names=$name===null?array_keys($owners['totals']):[$name];
    foreach($names as $channel)foreach($nums as $n){
        if($n<=$ownerCut)$hasBase=true;
        foreach($owners['channels'][$channel][$n]??[] as $k=>$v)$counts[$k]=($counts[$k]??0)+$v;
        foreach($owners['plans'] as $i=>$dist)$values[$i]=($values[$i]??0)+$dist[$channel][$n];
    }
    foreach(['n','q','cap','pub','lost'] as $k)echo '<td>'.$fmtGoal($hasBase?($counts[$k]??0):null).'</td>';
    foreach([30,60] as $d)echo '<td>'.$rateOwners($counts,$d).'</td>';
    foreach($values as $i=>$num)echo '<td>'.($i===1?'<strong>'.$fmtGoal($num).'</strong>':$fmtGoal($num)).'</td>';
};
$ownerHead='<th>Tareas</th><th>Calificadas</th><th>Captadas</th><th>Publicadas</th><th>Perdidas</th><th>A 30 días</th><th>A 60 días</th><th>Mínimo</th><th>Objetivo</th><th>Superior</th>';
?>
<p><b>Empresa · arriendos y mixtos</b> · Enero a <?= $h(mb_strtolower($months[$ownerCut])) ?> de <?= $priorOwners ?>. Se cuenta una oportunidad por tarea de captación o recaptación creada, incluso si se perdió. Un propietario puede tener varias tareas.</p>
<p><strong><?= $fmtGoal($allOwners['n']) ?> tareas en <?= $ownerCut ?> meses</strong> · <?= $fmtGoal($allOwners['cap']) ?> con captación y <?= $fmtGoal($allOwners['pub']) ?> con publicación. Las columnas de resultado corresponden a esas mismas tareas. No se suman entre sí.</p>
<?php if($allOwners['cap']===$allOwners['n']):?>
<p class="warn">Todas las tareas de esta selección figuran captadas. Verifica cómo se asigna la línea a las tareas sin inmueble antes de evaluar la conversión o fijar cuotas.</p>
<?php endif ?>
<?php if(isset($owners['control'])): $check=$owners['control'];?>
<p>Control de todas las líneas en el mismo período · <?= $fmtGoal($check['n']) ?> tareas, <?= $fmtGoal($check['cap']) ?> captadas y <?= $fmtGoal($check['lost']) ?> perdidas. Incluye arriendo. No sumar ambos cuadros.</p>
<?php if(!empty($manager)&&$check['n']>$check['cap']):?>
<details><summary>Sin captación · todas las líneas · <?= $check['n']-$check['cap'] ?> en el histórico</summary>
<?php if(empty($owners['review'])):?>
<p>El detalle de estados está pendiente de conciliación con el total.</p>
<?php else:?>
<p>La modalidad corresponde al registro de origen. Revisa la solicitud inicial si falta el dato. Una tarea pendiente no equivale a una pérdida.</p>
<?php foreach(array_count_values(array_column($owners['review'],1)) as $status=>$qty):?>
<strong><?= $h($channelName($status)) ?> · <?= $qty ?></strong> &nbsp;
<?php endforeach ?>
<div class="scroll" style="max-height:24rem"><table><thead><tr><th>Tarea</th><th>Creación</th><th>Estado</th><th>Estado comercial</th><th>Modalidad</th><th>Categoría</th><th>Motivo</th></tr></thead><tbody>
<?php foreach($owners['review'] as $ticket=>$fields):?>
<tr><td><?= (int)$ticket ?></td><?php foreach($fields as $field):?><td><?= $h($field!==''?$channelName($field):'—') ?></td><?php endforeach ?></tr>
<?php endforeach ?>
</tbody></table></div>
<?php endif ?>
</details>
<?php endif ?>
<?php endif ?>
<?php if($year===2027):?>
<p><strong>Referencia anterior de 973</strong> · Requiere 81,1 al mes frente a <?= number_format($allOwners['n']/$ownerCut,1,',','.') ?> del equipo y un máximo mensual observado de <?= max(array_column($owners['months'],'n')) ?>. La diferencia frente al objetivo anual de referencia es de <?= abs(973-$ownerLevels[1]) ?> tareas. Estos escenarios describen el ritmo registrado de la empresa. El aporte de Mercadeo sigue por confirmar.</p>
<?php endif ?>
<h3><?= $h($m?$months[$m]:'Todo el año') ?> · resultados de <?= $priorOwners ?> y escenarios de <?= $year ?></h3>
<p>Las conversiones muestran captaciones dentro del plazo sobre tareas que ya pudieron cumplirlo. El guion indica ausencia de base. Abre cada canal para revisar su distribución.</p>
<div class="scroll"><table><thead><tr><th>Canal de la tarea</th><?= $ownerHead ?></tr></thead><tbody>
<?php foreach($owners['totals'] as $origin=>$stats):?>
<tr><td><?= $h($channelName($origin)) ?></td><?php $ownerTable($origin,$ownerRange) ?></tr>
<?php endforeach ?></tbody><tfoot><tr><td>Empresa</td><?php $ownerTable(null,$ownerRange) ?></tr></tfoot></table></div>
<?php foreach([null,...array_keys($owners['totals'])] as $origin):?>
<details><summary><?= $h($channelName($origin??'Empresa')) ?> · detalle mensual</summary>
<div class="scroll"><table><thead><tr><th>Mes</th><?= $ownerHead ?></tr></thead><tbody>
<?php foreach($ownerRange as $n):?><tr><td><?= $h($months[$n]) ?></td><?php $ownerTable($origin,[$n]); ?></tr><?php endforeach ?>
</tbody></table></div></details>
<?php endforeach ?>
<details><summary>¿Cómo se calcula y qué falta confirmar?</summary>
<p>Fuente · API de Reportes, oportunidades de propietarios por fecha de creación. El objetivo de referencia es <?= $allOwners['n'] ?> × 12 ÷ <?= $ownerCut ?>, redondeado hacia arriba. Mínimo y superior aplican 90 % y 110 %. Cada nivel se reparte por participación de canal y después por mes, conservando el total. Si falta diciembre, se usa el promedio mensual de cada canal.</p>
<p>La calificación es provisional. Confirmar la campaña y el área generadora antes de reconocer el aporte de Mercadeo.</p>
<?php foreach($owners['reliable'] as $field=>[$valid,$since]):?>
<p><?= $h($field) ?> · <?= $valid ?> registros con dato · <?= $since?'fiable desde '.$h($since):'sin fecha fiable' ?></p>
<?php endforeach ?>
</details>
<?php endif ?>
</details>
