<?php
use App\Services\{DemandRecovery,RentalAlertSimulation};
$policy=$sales?DemandRecovery::SALES:RentalAlertSimulation::RULES;
$simulation=$sales?null:($journey['simulation']??null);
if($simulation&&$simulation['valid']!==($t['tasks']??null))$simulation=null;
$actual=$sales?($model['recovery']??[]):($simulation['recovery']??[]);
$pool=$simulation['groups']['all']['candidate']??null;
$rate=$target===null?'Pendiente':number_format($target,2,',','.').' %';
$duration=static fn($n)=>$n===null?'—':($n<60?"$n min":($n/60).' h');
?>
<section id="meta"><h2>Recuperación · <?= $sales?'Ventas':'Arriendos' ?> · <?= $year ?></h2>
<?php if($message): ?><p class="note"><?= $h($message) ?></p><?php endif ?>
<?php if($manager): ?>
<form class="goal" method="post" action="<?= $h($url.'?'.http_build_query(['view'=>'alertas','line'=>$line,'year'=>$year,'month'=>$month,'advisor'=>$id])) ?>">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
<label>Meta del equipo (%)<input name="target" type="number" step="0.01" min="0" max="100" required value="<?= $h($target) ?>"></label>
<button type="submit">Guardar meta</button></form>
<?php endif ?>
<p>La meta anual se aplica a todos los consultores de esta línea. Se mide sobre búsquedas sin respuesta con intervención registrada.</p>
<?php if($pool!==null&&$target!==null): ?>
<p>Escenario histórico · <?= $num($pool) ?> búsquedas × <?= $rate ?> = <b><?= number_format($pool*$target/100,2,',','.') ?> entregas estimadas</b>. Para alcanzar la meta se requieren <?= $num(ceil($pool*round($target*100)/10000)) ?>.</p>
<?php endif ?>
<?php if(!$actual): ?><p class="note">Resultado real pendiente · No hay intervenciones verificables en esta consulta. Las alertas simuladas quedan fuera del avance.</p>
<?php else: ?>
<div class="scroll"><table><tr><th>Primera intervención</th><th>Intervenidas</th><th><?= $sales?'Ventas':'Entregas' ?> posteriores</th><th>Recuperación</th><th>Meta</th><th>Faltan para la meta</th></tr>
<?php foreach($actual+['Acumulado'=>[array_sum(array_column($actual,0)),array_sum(array_column($actual,1))]] as $ym=>[$n,$won]): ?>
<tr><td><?= $h($ym) ?></td><td><?= $n ?></td><td><?= $won ?></td><td><?= $pct($won,$n) ?></td><td><?= $rate ?></td><td><?= $target===null?'—':$num(max(0,ceil($n*round($target*100)/10000)-$won)) ?></td></tr>
<?php endforeach ?></table></div>
<?php endif ?>
<small>Se actualiza cada 15 minutos con la pantalla activa y al consultar los tickets creados en el período. Cada búsqueda se cuenta una vez en el mes de su primera intervención real. Un cierre exitoso posterior no demuestra que la alerta la causara.</small>
<details><summary>¿Cómo llega la información?</summary>
<p>El dashboard comercial registra la intervención por falta de respuesta. La API permite identificar las búsquedas intervenidas y los cierres posteriores. Aquí se calcula el porcentaje de <?= $sales?'ventas':'entregas' ?> sobre las búsquedas intervenidas. Se excluyen avisos simulados y cierres previos.</p>
<p>El período selecciona las tareas por su fecha de creación. Cada fila corresponde al mes de la primera intervención, aunque el cierre llegue después. El corte es el último mes cerrado.</p></details></section>
<details id="plazos" <?= $sales?'open':'' ?>><summary>Plazos en horas hábiles · <?= $sales?'Propuesta piloto de ventas':'Simulación de arriendos' ?></summary>
<div class="scroll"><table><tr><th>Etapa</th><th>Prevenir</th><th>Corregir</th><th>Supervisor</th></tr>
<?php foreach($policy as $step=>$levels): ?><tr><td><?= $h($step) ?></td><?php foreach($levels as $minutes): ?><td><?= $duration($minutes) ?></td><?php endforeach ?></tr><?php endforeach ?>
</table></div>
<?php if($sales): ?><p>Desde la creación hasta la primera gestión y la propuesta. Seguimiento desde la propuesta y estancamiento desde el último avance. Respetar citas acordadas. Para simular alertas de ventas se necesita la cronología del comprador.</p><?php endif ?></details>
