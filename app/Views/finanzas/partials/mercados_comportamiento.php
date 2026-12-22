<?php
$trend=$closed&&$search?\App\Services\MarketDemandTrend::summarize($search,$year,$m?:1,$m?:$cut):[];
$calendar=[];
$annualUrl='?'.http_build_query(['view'=>'markets','focus'=>'demand','trend'=>1,'line'=>$line,'year'=>$year,'month'=>0]).'#comportamiento';
?>
<section id="comportamiento" hidden>
<nav aria-label="Operación del histórico">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $key=>$name):?>
<a class="btn <?= $line===$key?'active':'' ?>" <?= $line===$key?'aria-current="page"':'' ?> href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','trend'=>1,'line'=>$key,'year'=>$year,'month'=>$m])) ?>#comportamiento"><?= $name ?></a>
<?php endforeach ?>
<?php if($m):?><a href="<?= $h($annualUrl) ?>">Comparar meses cerrados</a><?php endif ?>
</nav>
<h2>2.2 Comportamiento de la demanda · <?= $label ?> · <?= $h($range) ?> <?= $year ?></h2>
<?php if(!$closed):?><p class="warn">El período aún no tiene cierre. Selecciona un año con datos cerrados para preparar el siguiente.</p>
<?php elseif(!$trend):?><p class="warn"><?= isset($search['count'])&&$search['count']===0?'No se registraron búsquedas en este período.':'Falta conciliar la serie mensual con las búsquedas únicas del 2.1.' ?></p>
<?php else:
$series=$trend['series'];
$extreme=static fn($n)=>implode(', ',array_intersect_key($months,array_filter($series,static fn($r)=>$r['n']===$n)));
$compare=count($series)>1;
$comparison=\App\Services\MarketDemandTrend::compare($trend,$previousTrend??[]);
$priorTotal=array_sum(array_column($comparison,'before'));
$changeLabel=static fn($a,$b)=>$a?($b>$a?'+':'').number_format(100*($b-$a)/$a,1,',','.').' %':'—';
?>
<p>Reportes Gerenciales · Cada búsqueda se cuenta en el mes de su última tarea dentro del período. Solo meses cerrados.</p>
<div class="cards">
<div class="card">Búsquedas únicas<b><?= $number($search['count']) ?></b></div>
<?php if($compare):?>
<div class="card">Promedio mensual<b><?= number_format($trend['mean'],1,',','.') ?></b></div>
<?php if($trend['max']!==$trend['min']):?>
<div class="card">Mayor demanda<b><?= $h($extreme($trend['max'])) ?> · <?= $number($trend['max']) ?></b></div>
<div class="card">Menor demanda<b><?= $h($extreme($trend['min'])) ?> · <?= $number($trend['min']) ?></b></div>
<?php endif;endif ?>
</div>
<?php if($comparison):?>
<h3><?= $year-1 ?> frente a <?= $year ?> · <?= $h($range) ?></h3>
<?php if($compare):?><p>Alta y baja indican si el mes superó o quedó por debajo del promedio de su propio año en el período comparable. Promedios de <?= number_format($previousTrend['mean'],1,',','.') ?> y <?= number_format($trend['mean'],1,',','.') ?> búsquedas. Dos años dan una señal preliminar.</p><?php endif ?>
<div class="scroll"><table><thead><tr><th>Mes</th><th><?= $year-1 ?></th><th><?= $year ?></th><th>Diferencia</th><th>Cambio interanual</th><th>Patrón</th></tr></thead><tbody>
<?php foreach($comparison as $i=>$pair):?>
<tr><td><?= $months[$i] ?></td><td><?= $number($pair['before']) ?></td><td><?= $number($pair['now']) ?></td><td><?= sprintf('%+d',$pair['delta']) ?></td><td><?= $changeLabel($pair['before'],$pair['now']) ?></td>
<td <?= $pair['signal']==='Alta en ambos años'?'style="background:#dcf4ee;font-weight:700"':'' ?>><?= $h($pair['signal']) ?></td></tr>
<?php endforeach ?>
</tbody><tfoot><tr><th>Total</th><th><?= $number($priorTotal) ?></th><th><?= $number($search['count']) ?></th><th><?= sprintf('%+d',$search['count']-$priorTotal) ?></th><th><?= $changeLabel($priorTotal,$search['count']) ?></th><th></th></tr></tfoot></table></div>
<details><summary>Ver tipos, barrios y variación mensual de <?= $year ?></summary>
<?php elseif(isset($previousTrend)):?><p class="warn">No se pudo verificar la base comparable de <?= $year-1 ?>. No se interpreta como demanda cero.</p>
<?php else:?><a class="btn" href="<?= $h(str_replace('month=0','month='.$m,$annualUrl)) ?>">Comparar con <?= $year-1 ?></a><?php endif ?>
<div class="scroll"><table><thead><tr><th>Mes</th><th>Búsquedas</th><th>Variación mensual</th><th>Tipo más frecuente</th><th>Barrio o alternativas más frecuentes</th><th>Con presupuesto</th></tr></thead><tbody>
<?php foreach($series as $i=>$entry):
$n=$entry['n'];
if($compare&&$n>$trend['mean']){
    $priority=!$comparison?'':($comparison[$i]['signal']==='Alta en ambos años'?'Prioridad recurrente. ':'Probar con pauta limitada. ');
    $calendar[]=[($i===1?'Diciembre '.$year:$months[$i-1].' '.($year+1)),$months[$i].' '.($year+1),
        $priority.($sales?'Confirmar precio y disponibilidad con propietarios. Registrar presupuesto y forma de pago, precalificar compradores y agendar visitas.':'Confirmar tope de canon con el cliente y verificar disponibilidad. Preparar anuncios y reservar horarios de visita con los consultores.').
        ' Verificar en la tabla dinámica si coinciden '.$entry['type'].' y '.$entry['area'].' en '.$months[$i].' ('.$n.' búsquedas).',
        $sales?'Compradores calificados, visitas y ofertas':'Visitas, estudios y entregas'];
}
?>
<tr><td><?= $months[$i] ?></td><td><div style="display:flex;align-items:center;gap:10px;min-width:130px"><span aria-hidden="true" style="flex:1;background:#eef4f8;border-radius:4px"><span style="display:block;background:<?= $n>$trend['mean']?'#00786d':'#49799d' ?>;height:12px;border-radius:4px;width:<?= round(100*$n/$trend['max'],2) ?>%"></span></span><strong><?= $number($n) ?></strong></div></td>
<td><?= $entry['change']===null?'—':(($entry['change']>0?'+':'').number_format($entry['change'],1,',','.').' %') ?></td>
<td class="wrap"><?= $h($entry['type']) ?></td><td class="wrap"><?= $h($entry['area']) ?></td><td><?= $entry['priced'] ?> de <?= $n ?></td></tr>
<?php endforeach ?>
</tbody></table></div>
<p class="muted">Verde indica demanda superior al promedio. Tipo y barrio se calculan por separado e incluyen notas y anuncios. Las cifras entre paréntesis son búsquedas por opción. El guion indica que falta una base comparable.</p>
<?php if($comparison):?></details><?php endif ?>
<?php if($calendar):?>
<h3>Anticipar la demanda de <?= $year+1 ?></h3>
<p>Preparar en el mes anterior las campañas para <strong><?= $h(implode(', ',array_column($calendar,1))) ?></strong>. Prioriza los picos recurrentes y confirma la tendencia antes de ampliar la inversión.</p>
<a class="btn" href="#acciones-mercadeo">Ver calendario en Acciones de Mercadeo</a>
<?php endif ?>
<details><summary><?= $budget ?> · cobertura y rango más frecuente</summary>
<p>Se usa el tope declarado o un único valor inferido de las notas. El precio del anuncio queda excluido. Con pocos datos, confirmar el presupuesto antes de segmentar.</p>
<div class="scroll"><table><thead><tr><th>Mes</th><th>Declarados</th><th>Inferidos</th><th>Sin tope</th><th>Rango en COP</th></tr></thead><tbody>
<?php foreach($series as $i=>$entry):?><tr><td><?= $months[$i] ?></td><td><?= $entry['confirmed'] ?></td><td><?= $entry['priced']-$entry['confirmed'] ?></td><td><?= $entry['n']-$entry['priced'] ?></td><td><?= $h($entry['budget']) ?></td></tr><?php endforeach ?>
</tbody></table></div></details>
<details><summary>¿Cómo se calcula?</summary><p>Se agrupa por identificador de búsqueda y operación, igual que en la tabla dinámica del 2.1. Una búsqueda con varias tareas o barrios cuenta una vez. Al consultar meses aislados puede reaparecer en otro período. Usa la vista anual para comparar. La variación divide el cambio de búsquedas por las del mes anterior. Las barras se comparan con el mayor volumen del período.</p></details>
<?php endif ?>
</section>
