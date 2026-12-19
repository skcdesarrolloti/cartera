<?php
use App\Services\{AdvisorGrowth,ConversionTiming};
$rates=$j['conversion']??[];
if(!$rates)return;
foreach($rates as $person=>$g){
    $expected=$person==='all'?$t:($f['people'][$person]??null);
    if($g['total'][0]!==[$expected['delivered']??null,$expected['tasks']??null]){
        echo '<p class="note">El detalle y el embudo no coinciden. Actualiza antes de comparar.</p>';
        return;
    }
}
$names=['all'=>$who];
foreach($f['people'] as $person=>$item)$names[$person]=$item['name'];
$cell=static function($pair,$context)use($pct,$num,$help){
    [$w,$n]=$pair??[0,0];
    if(!$n)return '— '.$help($context.' · No hay tareas en esta franja. No se puede calcular una tasa.');
    return '<b>'.$pct($w,$n).'</b><small style="display:block">'.$num($w).' / '.$num($n).' '.$help($context.' · De '.$n.' tareas en este grupo, '.$w.' figuran como Entregado. '.$w.' ÷ '.$n.' × 100 = '.$pct($w,$n).'. Fuente: Reportes, cronología y estado comercial de los tickets de arriendo creados en el período.').'</small>';
};
?>
<section><h2>¿Cómo cambia la conversión con el tiempo?</h2>
<p>Cada celda muestra entregas por estado comercial entre tareas de la franja. Lee cada tabla por separado. Las mismas tareas pasan por varias etapas.</p>
<p>Horas hábiles de Bogotá · lunes a viernes de 8 a 12 y de 14 a 18, sábado de 8 a 12. Se excluyen domingos y festivos nacionales. No se descuentan pausas internas.</p>
<?php foreach(['first'=>'Primera gestión desde la creación','quote'=>'Primera cotización desde la creación','after'=>'Seguimiento después de cotizar'] as $stage=>$caption): ?>
<h3><?= $caption ?> <?= $help(match($stage){
'first'=>'Desde la creación del ticket hasta el primer intento humano registrado. Sin tiempo significa que falta una hora válida o las fechas están invertidas.',
'quote'=>'Desde la creación hasta la primera cotización registrada. Sin tiempo no demuestra que no se cotizó.',
'after'=>'Desde la primera cotización hasta el siguiente intento humano antes del estudio o entrega. Sin retoma indica que falta ese intento y no consta avance en ocho horas. Avance previo es un estudio o entrega anterior a la cotización. Sin base significa que falta una cotización con tiempo válido.'}) ?></h3>
<div class="scroll"><table><thead><tr><th>Consultor</th><?php foreach(ConversionTiming::BANDS[$stage] as $band): ?><th><?= $band ?></th><?php endforeach ?><th>Total</th></tr></thead><tbody>
<?php foreach($rates as $person=>$g): if($id&&$person!=='all')continue; ?>
<tr><td><?= $h($names[$person]) ?></td>
<?php foreach(ConversionTiming::BANDS[$stage] as $i=>$unused): ?><td><?= $cell($g[$stage][$i]??null,$names[$person].' · '.$label.' · '.$caption.' · '.$unused) ?></td><?php endforeach ?><td><?= $cell($g['total'][0],$names[$person].' · '.$label.' · Total de todas las franjas, incluidas las tareas sin hora') ?></td></tr>
<?php endforeach ?></tbody></table></div><br>
<?php endforeach ?>
<details><summary>Cómo interpretar los tiempos</summary>
<p>La primera gestión puede coincidir con la cotización. Solo se usan fechas reales y ordenadas. Sin tiempo incluye eventos ausentes o sin hora válida. Una tarea sin entrega registrada puede seguir abierta.</p>
<p>La retoma es el primer intento humano o llamada saliente después de cotizar y antes del estudio o, a falta de este, de la entrega. Si la tarea avanzó en ocho horas sin retoma, se separa. Avance previo indica que el estudio o la entrega anteceden a la oferta registrada. Sin base indica que falta el tiempo de cotización.</p>
<p>Hay diferencias de canal, inventario, antigüedad y registro. Un cliente interesado puede avanzar sin otro contacto. No se puede atribuir el resultado únicamente al tiempo ni sumar los efectos de las tres tablas.</p></details></section>
<?php if($year!==2026||$month||$id)return;
if(!isset($rates[5],$rates[1508],$rates[2837])){echo '<p class="note">Falta histórico de una consultora para simular la distribución.</p>';return;}
$loads=AdvisorGrowth::TASKS;
$goal=292;
$volume=array_sum($loads);
$baseline=$volume*$t['delivered']/$t['tasks'];
$scenarioNames=['Ritmo histórico','Mitad de las tardías a ≤ 4 h','Todas las tardías a ≤ 4 h','Mitad de las tardías a ≤ 2 h','Todas las tardías a ≤ 2 h'];
$scenarios=[[4,0],[4,0.5],[4,1],[2,0.5],[2,1]];
$newTotals=$totals=array_fill(0,count($scenarios),0);
?>
<section><h2>Escenarios de 2027 · <?= $goal ?> entregas en <?= $num($volume) ?> tareas</h2>
<p>La meta exige <?= $pct($goal,$volume) ?>. Con el promedio general del período se obtendrían <?= $num($baseline) ?> entregas. Esta tabla aplica el reparto de tareas previsto para cada consultor.</p>
<div class="scroll"><table><thead><tr><th>Plan de tareas</th><th>Tareas</th><?php foreach($scenarioNames as $heading): ?><th><?= $heading ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach($loads as $person=>$load):
$source=$rates[$person]??$rates['all']; ?>
<tr><td><?= $h($names[$person]??('Nueva consultora '.substr((string)$person,-1))) ?></td><td><?= $load ?></td>
<?php foreach($scenarios as $i=>[$hours,$fraction]):
$estimate=$load*ConversionTiming::scenario($source,$hours,$fraction);
$totals[$i]+=$estimate;
if(!isset($rates[$person]))$newTotals[$i]+=$estimate; ?>
<td><?= number_format($estimate,1,',','.') ?></td><?php endforeach ?></tr>
<?php endforeach ?>
<tr><td>Entregas estimadas</td><td><?= $num($volume) ?></td><?php foreach($totals as $estimate): ?><td><b><?= number_format($estimate,1,',','.') ?></b></td><?php endforeach ?></tr>
<tr><td>Conversión</td><td>—</td><?php foreach($totals as $estimate): ?><td><?= $pct($estimate,$volume) ?></td><?php endforeach ?></tr>
<tr><td>Diferencia frente a <?= $goal ?></td><td>—</td><?php foreach($totals as $estimate): ?><td><?= number_format($estimate-$goal,1,',','.') ?></td><?php endforeach ?></tr></tbody></table></div>
<p>En cada escenario se adelanta una fracción de las cotizaciones que superan el límite y se les asigna la tasa observada dentro del límite para cada asesor. Las tareas sin tiempo de oferta conservan su resultado. Para las dos nuevas se usa la empresa como referencia provisional, sin ajuste por aprendizaje.</p>
<?php
$gain=$totals[4]-$totals[0];
$needed=$gain>0?($goal-$totals[0])/$gain:null;
?>
<h3>¿Cuántas cotizaciones habría que adelantar?</h3>
<?php if($needed!==null&&$needed>0&&$needed<=1): ?>
<p>Con una mejora proporcional en todo el equipo, haría falta adelantar el <strong><?= $pct($needed,1) ?></strong> de las cotizaciones que hoy tardarían más de dos horas y enviarlas dentro de las dos primeras horas hábiles. La meta de empresa puede cumplirse aunque algún asesor quede por debajo de su meta.</p>
<?php elseif($totals[0]>=$goal): ?><p>La referencia histórica alcanza la meta de empresa.</p>
<?php else: ?><p>Adelantar las cotizaciones por sí solo no cubre la meta en este escenario.</p><?php endif ?>
<div class="scroll"><table><thead><tr><th>Ofertas tardías adelantadas a ≤ 2 h</th><th>Rendimiento previsto</th><th>Nuevas con 20 % menos de conversión</th></tr></thead><tbody>
<?php foreach([0,0.5,0.7,0.8,1] as $fraction):
$forecast=$totals[0]+$fraction*$gain;
$newForecast=$newTotals[0]+$fraction*($newTotals[4]-$newTotals[0]); ?>
<tr><td><?= $pct($fraction,1) ?></td>
<?php foreach([$forecast,$forecast-0.2*$newForecast] as $value): ?><td><?= number_format($value,1,',','.') ?> · <?= $pct($value,$volume) ?></td><?php endforeach ?>
</tr><?php endforeach ?></tbody></table></div>
<p>El descuento relativo del 20 % sobre la conversión anual de las dos nuevas es una prueba de sensibilidad elegida para evaluar el riesgo de aprendizaje. No es un dato observado.</p>
<p>Ejercicio de sensibilidad, no una probabilidad de cumplimiento. Cada columna es independiente. Las cifras no cambian el presupuesto.</p></section>
