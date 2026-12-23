<?php
$plan221=$year+1;
$back221='?'.http_build_query(['view'=>'markets','focus'=>'demand','trend'=>1,'year'=>$year-1,'line'=>$line,'month'=>0]).'#acciones-mercadeo';
$full221='?'.http_build_query(['view'=>'markets','focus'=>'demand','trend'=>1,'year'=>$year,'line'=>$line,'month'=>0]).'#acciones-mercadeo';
?>
<details id="acciones221" <?= empty($trend)||$m?'':'open' ?>>
<summary>2.2.1 · Calendario de Mercadeo · <?= $h($label) ?> · <?= empty($trend)||$m?$year:$plan221 ?></summary>
<p><a href="<?= $h($back221) ?>">Ver preparación de <?= $year ?> con el histórico anterior</a></p>
<?php if(empty($trend)||$m||count($trend['series'])<2): ?>
<p>La estacionalidad requiere varios meses cerrados. <?php if($cut>1): ?><a href="<?= $h($full221) ?>">Comparar los meses cerrados de <?= $year ?></a><?php endif ?></p>
<?php else:
$groups221=\App\Services\MarketDemandTrend::patterns($comparison??[],$trendDeals??[],$year);
if(empty($comparison)){
    foreach($trend['series'] as $i221=>$r221)if($r221['n']>$trend['mean'])$groups221['new'][]=$i221;
}
$tasks221=[
'high'=>['Preparar oferta antes del pico',$sales?
'Validar precio, disponibilidad y documentación. Segmentar compradores por presupuesto y forma de pago, y reservar visitas con los consultores.':
'Cruzar barrios, tipo y canon en el 2.1. Confirmar disponibilidad, activar captación de faltantes y reservar visitas con Comercial antes del pico.',
$sales?'Compradores calificados, visitas y ofertas':'Opciones compatibles, visitas y estudios'],
'new'=>['Probar el repunte',$sales?
'Probar anuncios diferenciados por finalidad de compra y financiación. Comparar compradores calificados y ofertas con un grupo similar antes de ampliar la pauta.':
'Probar anuncios con precio total y fecha de disponibilidad. Comparar citas y estudios con inmuebles similares antes de ampliar la pauta.',
$sales?'Costo por comprador calificado y ofertas':'Costo por cita y estudios por búsqueda'],
'low'=>['Sostener la demanda','Reactivar búsquedas vigentes con autorización. Ofrecer alternativas compatibles y comprobar presupuesto antes de contratar más exposición.','Citas obtenidas por contacto reactivado'],
'fall'=>['Recuperar interés','Verificar primero que los canales hayan reportado el mes completo. Probar una campaña para el segmento que más cayó y comparar oportunidades calificadas con el mismo mes anterior.','Oportunidades calificadas y costo por oportunidad'],
'review'=>['Más búsquedas y menos cierres','Revisar con Comercial las mismas búsquedas a 30 y 60 días. Separar falta de oferta verificada, cotización tardía y falta de retoma antes de aumentar la inversión.','Cierres vinculados a 60 días y casos por verificar']
];
?>
<p>Base de <?= $h($range) ?> de <?= !empty($comparison)?($year-1).' y ':'' ?><?= $year ?>. Preparar cada intervención el mes anterior. Una búsqueda puede orientar varias acciones y se cuenta una sola vez. Estas propuestas no crean cuotas ni tareas automáticas.</p>
<div class="scroll"><table><thead><tr><th>Estrategia</th><th>Meses objetivo</th><th>Acción de Mercadeo</th><th>Indicador de seguimiento</th></tr></thead><tbody>
<?php foreach($tasks221 as $k221=>[$strategy221,$action221,$metric221]):if(!$groups221[$k221])continue; ?>
<tr><th><?= $h($strategy221) ?></th><td class="wrap"><?= $h(implode(', ',array_intersect_key($months,array_flip($groups221[$k221])))) ?></td>
<td class="wrap"><?= $h($action221) ?></td><td class="wrap"><?= $h($metric221) ?></td></tr>
<?php endforeach ?>
</tbody></table></div>
<details><summary>Fechas de preparación y segmentos por validar</summary>
<p>El tipo y la zona más frecuentes se calculan por separado. Verificar su coincidencia en la tabla dinámica del 2.1.</p>
<div class="scroll"><table><thead><tr><th>Preparar en</th><th>Mes objetivo</th><th>Búsquedas de <?= $year ?></th><th>Tipo más frecuente</th><th>Zona más frecuente</th></tr></thead><tbody>
<?php foreach($trend['series'] as $i221=>$r221): ?>
<tr><td><?= $h($i221===1?'Diciembre '.$year:$months[$i221-1].' '.$plan221) ?></td><td><?= $h($months[$i221].' '.$plan221) ?></td><td><?= $r221['n'] ?></td><td><?= $h($r221['type']) ?></td><td><?= $h($r221['area']) ?></td></tr>
<?php endforeach ?>
</tbody></table></div></details>
<?php endif ?>
</details>
