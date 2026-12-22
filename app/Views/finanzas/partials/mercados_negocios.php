<?php
$dealRows=$dealTotals=$saleAudit=$outcomeTotals=[];
$dealYears=[$year-1,$year];
foreach([$year-1=>$previousTrend,$year=>$trend] as $y=>$annual){
    $outcomeTotals[$y]=[];
    foreach($annual['series'] as $i=>$group){
        $actual=$trendDeals[$y][$i]??null;
        $dealRows[$i][$y]=[$group['n'],$actual,$group['outcomes']['won']??0];
        if($sales)$saleAudit[$i][$y]=$trendDeals['values'][$y][$i]??null;
        foreach($group['outcomes'] as $key=>$value)$outcomeTotals[$y][$key]=($outcomeTotals[$y][$key]??0)+$value;
    }
    $monthly=array_column($dealRows,$y);
    $counts=array_column($monthly,1);
    $dealTotals[$y]=[array_sum(array_column($monthly,0)),in_array(null,$counts,true)?null:array_sum($counts),array_sum(array_column($monthly,2))];
}
$dealRate=static fn($n,$base)=>$base&&$n!==null?number_format(100*$n/$base,2,',','.').' %':'—';
$dealRows[0]=$dealTotals;
$dealName=$sales?'Ventas':'Entregas';
$dealHelp=static function(string $id,string $title,string $text)use($h){
    $target='deal-help-'.$id;
    ?>
    <button type="button" class="deal-question" popovertarget="<?= $target ?>" aria-label="Explicar <?= $h($title) ?>">?</button>
    <div id="<?= $target ?>" class="deal-note" popover aria-label="<?= $h($title) ?>">
        <strong><?= $h($title) ?></strong>
        <p><?= $h($text) ?></p>
        <button type="button" popovertarget="<?= $target ?>" popovertargetaction="hide">Cerrar</button>
    </div>
    <?php
};
?>
<style>
#comportamiento .deal-question{display:inline-grid;place-items:center;width:23px;height:23px;padding:0;border:1px solid #2773a3;border-radius:50%;background:white;color:#155b89;font:bold 14px sans-serif;cursor:pointer}
#comportamiento .deal-question:is(:hover,:focus-visible){color:white;background:#155b89}
#comportamiento .deal-note{margin:auto;width:min(390px,85vw);max-width:none;padding:20px;background:white;color:#173b56;border:1px solid #bdd5e4;border-radius:14px;box-shadow:0 8px 36px #1234;text-align:left;white-space:normal;font:normal 16px/1.5 system-ui}
#comportamiento .deal-note::backdrop{background:#1234}
#comportamiento .deal-note p{margin:10px 0 16px}
</style>
<h3>Demanda y <?= $sales?'ventas':'entregas' ?> · <?= $h($range) ?></h3>
<p>Pulsa cada <strong>?</strong> para ver el cálculo. Los negocios de un mes pueden venir de búsquedas anteriores.</p>
<div class="scroll"><table><thead><tr><th rowspan="2" scope="col">Mes<?php $dealHelp('month','Mes','Compara el mismo mes en los dos años. Cada búsqueda se asigna al mes de su última tarea del período y cada negocio al mes en que se ejecutó. El total abarca los meses consultados.') ?></th>
<?php foreach($dealYears as $y):?><th colspan="3" scope="colgroup" style="text-align:center"><?= $y ?><?php $dealHelp("year-$y","Año $y",($y===$year?'Año seleccionado.':'Año anterior de referencia.')." Se muestran los mismos meses de ambos años para comparar la demanda y los negocios de ".$label.".") ?></th><?php endforeach ?></tr>
<tr><?php foreach($dealYears as $y):
$example='';
foreach($dealRows as $monthIndex=>$pair){
    [$volume,$executed]=$pair[$y];
    if(!$monthIndex||!$volume||$executed===null)continue;
    $example=' '.$months[$monthIndex]." de $y · ".$number($executed).' ÷ '.$number($volume).' × 100 = '.number_format(100*$executed/$volume,2,',','.').'.';
    break;
}
?>
<th scope="col">Búsquedas<?php $dealHelp("search-$y","Búsquedas · $y",'Necesidades distintas registradas en los tickets de colocación de Reportes Gerenciales. Si una búsqueda tiene varias tareas o barrios con el mismo identificador, se cuenta una sola vez en el período. Un cliente puede tener varias búsquedas.') ?></th>
<th scope="col"><?= $dealName ?><?php $dealHelp("closed-$y","$dealName · $y",($sales?'Ventas concretadas':'Inmuebles entregados en arriendo').' durante el mes según la ejecución mensual de «Número de negocios» del Dashboard Comercial. Incluye negocios iniciados en otros meses. El guion indica que falta verificar la cifra.') ?></th>
<th scope="col">Por 100 búsquedas<?php $dealHelp("rate-$y","Por 100 búsquedas · $y","$dealName del mes ÷ búsquedas del mes × 100.".$example.' El total usa las sumas del período. Este dato compara volúmenes. Para saber qué porcentaje de esas búsquedas terminó en negocio, abre «Conversión de las mismas búsquedas y señales de pérdida».') ?></th>
<?php endforeach ?></tr></thead>
<tbody>
<?php foreach($dealRows as $i=>$pair):?>
<tr <?= !$i?'style="background:#dcf4ee;font-weight:700"':'' ?>><td><?= $months[$i]??'Total' ?></td>
<?php foreach($pair as [$count,$closedDeals]):?>
<td><?= $number($count) ?></td><td><?= $closedDeals===null?'—':$number($closedDeals) ?></td><td><?= $h(rtrim($dealRate($closedDeals,$count),' %')) ?></td>
<?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
<?php if($dealTotals[$year][1]===null||$dealTotals[$year-1][1]===null):?>
<p class="warn">El guion indica ejecución pendiente de conciliación o falta de base. No se suman períodos incompletos.</p>
<?php else:
$deltaDemand=$dealTotals[$year][0]-$dealTotals[$year-1][0];
$deltaBusiness=$dealTotals[$year][1]-$dealTotals[$year-1][1];
?>
<p><strong>Balance interanual</strong> · <?= sprintf('%+d',$deltaDemand) ?> búsquedas · <?= $sales?'Ventas':'Entregas' ?> <?= sprintf('%+d',$deltaBusiness) ?>. Los totales por mes no identifican la causa del cambio.</p>
<?php endif ?>
<?php if($sales):?>
<details><summary>Contraste con Valores de negocios</summary>
<p>Registros únicos con precio positivo que suman el valor ejecutado del mes. No se agregan a la columna de ventas. El guion indica falta de conciliación.</p>
<div class="scroll"><table><thead><tr><th>Mes</th><th><?= $year-1 ?></th><th><?= $year ?></th></tr></thead><tbody>
<?php foreach($saleAudit as $i=>$audit):?><tr><td><?= $months[$i] ?></td><?php foreach($audit as $qty):?><td><?= $qty??'—' ?></td><?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div></details>
<?php endif ?>
<details><summary>Conversión de las mismas búsquedas y señales de pérdida</summary>
<p>Se cuenta una vez cada búsqueda con <?= $sales?'estado Vendido':'estado Entregado o entrega vinculada' ?> en cualquiera de sus tareas del período. El resultado es el registrado a la fecha de consulta. Los casos recientes han tenido menos tiempo para cerrar.</p>
<div class="scroll"><table><thead><tr><th>Mes de búsqueda</th>
<?php foreach($dealYears as $y):?><th>Con cierre <?= $y ?></th><th>Conversión <?= $y ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach($dealRows as $i=>$pair):?><tr><td><?= $months[$i]??'Total' ?></td>
<?php foreach($pair as $y=>[$count,$closedDeals,$won]):
$noLink=!$dealTotals[$y][2]&&$dealTotals[$y][1]!==0;?>
<td><?= $noLink?'Sin vínculo verificable':$won.' de '.$count ?></td><td><?= $noLink?'—':$dealRate($won,$count) ?></td>
<?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
<p>Coincidencias de texto en motivos registrados o inferidos de la última tarea perdida o postergada sin cierre asociado. Cero coincidencias no descarta problemas. La ausencia de respuesta por sí sola no demuestra una falla de atención.</p>
<div class="scroll"><table><thead><tr><th>Señal</th><th><?= $year-1 ?></th><th><?= $year ?></th></tr></thead><tbody>
<?php foreach(['stock'=>'Falta de oferta o disponibilidad','price'=>'Precio o presupuesto','service'=>'Atención o seguimiento','silent'=>'Sin respuesta del cliente','unknown'=>'Otros motivos o sin determinar'] as $key=>$caption):?>
<tr><td><?= $caption ?></td><?php foreach($dealYears as $y):?><td><?= $number($outcomeTotals[$y][$key]??0) ?></td><?php endforeach ?></tr>
<?php endforeach ?></tbody></table></div></details>
<details><summary>Comparación de demanda y patrones mensuales</summary>
