<?php
$growth=$marketData['growth']??[];
$sales??=false;
$line??=$sales?'venta':'arriendo';
$goalPeriod=($m?$months[$m]:'Todo el año').' '.$year;
$hasCut=$cut>0&&$m<=$cut;
$fmtGoal=static fn($n)=>$n===null?'—':number_format($n,0,',','.');
?>
<section id="objetivos-mercadeo">
<style>
#objetivos-mercadeo .scroll{overflow-x:auto}
#objetivos-mercadeo progress{accent-color:#00786c;width:7rem;display:block;margin:4px 0 0 auto}
#objetivos-mercadeo details{margin:14px 0;padding:12px;border:1px solid #d6e4ee;border-radius:8px}
#objetivos-mercadeo summary{cursor:pointer;font-weight:600}
#objetivos-mercadeo .growth-board small{display:block;color:#45657c;font-size:.85em;margin:3px 0}
#objetivos-mercadeo .growth-state{display:inline-block;border-radius:12px;background:#edf3f8;color:#35526c;font-size:.9em;padding:3px 10px}
#objetivos-mercadeo .growth-state.attention{background:#fff0d6;color:#894600}
#objetivos-mercadeo .growth-state.ok{background:#dcf6ee;color:#075c50}
#objetivos-mercadeo .growth-alerts{padding:14px 18px;background:#fff8e9;color:#69450a;margin:18px 0;border-left:4px solid #dfa326;border-radius:8px}
#objetivos-mercadeo .growth-alerts h3{margin:0;color:inherit}
#objetivos-mercadeo ul{line-height:1.55;padding-left:20px;margin:8px 0 0}
#objetivos-mercadeo .growth-board td{vertical-align:middle}
</style>
<?php require __DIR__.'/mercados_matriz.php'; ?>
<nav id="detalle-objetivos" aria-label="Línea de objetivos" style="display:flex;gap:8px;margin-bottom:16px;scroll-margin-top:var(--bar-height,180px)">
<?php foreach(['arriendo'=>'Arrendamientos','venta'=>'Ventas'] as $codeLine=>$titleLine):?>
<a class="btn <?= $line===$codeLine?'active':'' ?>" <?= $line===$codeLine?'aria-current="page"':'' ?> href="?view=markets&amp;focus=growth&amp;line=<?= $codeLine ?>&amp;year=<?= $year ?>&amp;periodo=<?= $m ?>&amp;advisor=0#detalle-objetivos"><?= $titleLine ?></a>
<?php endforeach ?></nav>
<?php if($sales){require __DIR__.'/mercados_metas_ventas.php';echo '</section>';return;} ?>
<small>ARRENDAMIENTOS · <?= $h($goalPeriod) ?></small>
<?php
$board=\App\Services\MarketGrowth::dashboard($growth,$owners??[],$ownerActual??[],$model??[],$actualChannels??[],$m,$cut);
?>
<?php
$promotion=\App\Services\PromotionScore::build($promotionData??[],$year,$m,$cut,$growth['monthlyGoals']??[]);
$pilot=$promotion['pilot'];
$kpiNumber=static fn($v,$unit)=>$v===null?'—':match($unit){
    '%'=>number_format($v,1,',','.').' %',
    '$'=>'$ '.number_format($v,0,',','.'),
    default=>number_format($v,0,',','.')
};
$firstDay=sprintf('%04d-%02d-01',$year,$m?:1);
$future=$firstDay>($marketToday??date('Y-m-d'));
?>
<p>Valoración de Mercadeo · <b>Propuesta sin efecto en Compensación</b></p>
<?php if(!$hasCut):?>
<p><?= $future?'Planeación':'Período abierto' ?> · Los resultados se calculan al consultar un período cerrado.</p>
<?php else:?>
<p>Al <?= date('d/m/Y',strtotime($promotion['date'])) ?> ·
<?php if($promotion['covered']):?>
<b><?= number_format($promotion['points'],1,',','.') ?> puntos de <?= $promotion['covered'] ?> evaluables</b>
<?php endif ?>
<?php if($promotion['covered']<100):?> · <?= 100-$promotion['covered'] ?> de 100 aún sin evaluar. No se descuentan.<?php endif ?></p>
<?php endif ?>
<div class="scroll"><table class="growth-board"><thead><tr><th>Indicador</th><th>Peso propuesto</th><th>Meta<?= !$m&&$hasCut?' al corte':'' ?></th><th>Resultado</th><th>Faltante</th><th>Puntos</th></tr></thead>
<tbody>
<?php foreach($promotion['rows'] as $kpi):
$gap=$kpi['status']===''?max(0,$kpi['target']-$kpi['actual']):null;
?>
<tr><td><strong><?= $h($kpi['name']) ?></strong>
<?php if($kpi['provisional']):?><small>Meta piloto · <a href="#growth-method" onclick="document.getElementById('growth-method').open=true">Ver cálculo</a></small><?php endif ?></td>
<td><?= $kpi['weight'] ?> %</td><td><?= $kpiNumber($kpi['target'],$kpi['unit']) ?></td>
<td><?= $kpiNumber($kpi['actual'],$kpi['unit']) ?>
<?php if($kpi['base']):?><small><?= $h($kpi['base']) ?></small><?php endif ?>
<?php if($gap!==null):?><progress aria-label="<?= $h($kpi['name']) ?>" value="<?= min($kpi['actual'],$kpi['target']) ?>" max="<?= $kpi['target'] ?>"></progress><?php endif ?>
</td><td><?= $kpi['unit']==='%'&&$gap!==null?number_format($gap,1,',','.').' pp':$kpiNumber($gap,$kpi['unit']) ?></td>
<td><span class="growth-state <?= $gap===null?'':($gap?'attention':'ok') ?>"><?= $kpi['status']!==''?$h($kpi['status']):number_format($kpi['points'],1,',','.').' / '.$kpi['weight'] ?></span></td></tr>
<?php endforeach ?>
</tbody></table></div>
<small>Los porcentajes de avisos y tickets corresponden al equipo de Promoción. «pp» significa puntos porcentuales. El guion indica que falta una meta o un dato verificable.</small>
<?php if($hasCut):?>
<div class="growth-alerts"><h3>Qué revisar</h3><ul>
<?php foreach($promotion['rows'] as $kpi):?>
<?php if($kpi['status']===''&&$kpi['actual']<$kpi['target']):?>
<li><?= $h($kpi['name']) ?> · <?= $kpi['name']==='Tickets al día'?'Revisar tickets vencidos con el equipo.':($kpi['unit']==='%'?'Priorizar los avisos fuera de plazo.':($kpi['unit']==='$'?'Revisar con Comercial las entregas y el canon.':'Revisar las tareas pendientes de asignar.')) ?></li>
<?php endif ?>
<?php endforeach ?>
<li>Para evaluar los dos indicadores de 15 puntos, vincular la oportunidad y la primera publicación a la campaña o solicitud de Mercadeo.</li>
</ul></div>
<?php endif ?>
<h3>Portales y canales digitales · <?= $h($goalPeriod) ?></h3>
<small>Apoyo a Comercial · Sin puntos adicionales. Las tareas se agrupan por medio registrado. Un estudio o una entrega puede ocurrir después del mes de la tarea.</small>
<?php
$channelTotal=static function($series,$end)use($m){
    if($m)return $series[$m-1]??null;
    return $end&&count($series)>=$end?array_sum(array_slice($series,0,$end)):null;
};
?>
<div class="scroll"><table class="growth-board"><thead><tr><th>Medio</th><th>Tareas previstas<?= !$m&&$hasCut?' al corte':'' ?></th><th>Tareas</th><th>Con estudio</th><th>Colocadas</th></tr></thead><tbody>
<?php foreach(\App\Services\AdvisorReview::CHANNELS as $i=>$channel):?>
<tr><td><?= $h($channel) ?><?= $i===4?'<small>Incluye Mercado Libre y redes</small>':'' ?></td>
<td><?= $fmtGoal($channelTotal($model['plan'][$i]??[],$cut?:12)) ?></td>
<?php foreach(['tasks','studies','wins'] as $metric):?>
<td><?= $fmtGoal($hasCut?$channelTotal($actualChannels[$metric][$i]??[],$cut):null) ?></td>
<?php endforeach ?></tr>
<?php endforeach ?>
</tbody></table></div>
<p><b>Cupos de portales · último reporte disponible.</b> Meta propuesta de uso del 100 % de los cupos simultáneos contratados con inmuebles vigentes. La asignación interna requiere confirmación del portal.</p>
<?php $slots=$promotionData['slots']??[]; if(!empty($slots['productos'])):?>
<details><summary>Ver capacidad por portal y producto · <?= $h(substr((string)($slots['generado']??''),0,10)) ?></summary>
<div class="scroll"><table><thead><tr><th>Portal</th><th>Producto</th><th>Unidad</th><th>Asignados internamente</th><th>Contratados</th><th>Consumidos</th></tr></thead><tbody>
<?php foreach($slots['productos'] as $slot):?>
<tr><td><?= $h($slot['portal']) ?></td><td><?= $h($slot['producto']) ?></td><td><?= $h(str_replace('_',' ',$slot['unidad'])) ?></td>
<?php foreach(['asignados','contratados','consumidos'] as $field):?>
<td><?= is_numeric($slot[$field]??null)?$fmtGoal($slot[$field]):'Pendiente' ?></td>
<?php endforeach ?></tr>
<?php endforeach ?></tbody></table></div>
<small>El corte vigente es independiente del período seleccionado. Los ascensos se consumen por uso y se controlan aparte.</small></details>
<?php else:?><small>Capacidad pendiente de reporte del proveedor.</small><?php endif ?>
<h3>Resultados de empresa · <?= $h($goalPeriod) ?></h3>
<p>Los resultados compartidos dan contexto a la gestión. Las proyecciones de canales no son cuotas individuales.</p>
<?php if(empty($growth['rows'])):?><p class="warn">Presupuesto no disponible. Reintenta la consulta antes de fijar prioridades.</p><?php endif ?>
<div class="scroll"><table class="growth-board">
<thead><tr><th>Indicador</th><th><?= $m?'Meta mensual':'Meta anual' ?></th>
<?php if(!$m&&$hasCut):?><th>Meta al corte</th><?php endif ?>
<th>Resultado</th><th>Faltan / exceso</th><th>Estado</th></tr></thead>
<tbody>
<?php foreach($board as $item):
$gap=$item['gap'];$actualValue=$item['result'];
$state= !isset($item['target'])?(in_array($item['label'],['Oportunidades calificadas','Tareas con publicación'],true)?'Solo seguimiento':'Sin meta'):(!$hasCut?'Por cerrar':($gap===null?'Sin datos':($gap?($item['limit']?'Exceso':'Por completar'):($item['limit']?'Dentro del límite':'Cumplida'))));
?>
<tr><td><strong><?= $h($item['label']) ?></strong><small><?= $h($item['source']) ?></small></td>
<td><?= $fmtGoal($item['target']) ?></td>
<?php if(!$m&&$hasCut):?><td><?= $fmtGoal($item['plan']) ?></td><?php endif ?>
<td><strong><?= $fmtGoal($actualValue) ?></strong>
<?php if(!$item['limit']&&$item['plan']>0&&$actualValue!==null):?>
<progress aria-label="<?= $h($item['label']) ?> frente al plan" value="<?= min($actualValue,$item['plan']) ?>" max="<?= $item['plan'] ?>"></progress>
<?php endif ?></td><td><?= $fmtGoal($gap) ?></td>
<td><span class="growth-state <?= $gap===null?'':($gap?'attention':'ok') ?>"><?= $state ?></span></td></tr>
<?php endforeach ?>
</tbody></table></div>
<?php if(isset($growth['rows'][9]['target'],$growth['rows'][50]['target'])):?>
<p>Si se cumple el plan de entregas y se alcanza el máximo de salidas, la cartera crecería en <b><?= $fmtGoal($growth['rows'][9]['target']-$growth['rows'][50]['target']) ?> contratos</b>.</p>
<?php endif ?>
<?php if(!empty($manager)&&!empty($mayUpdate)):?>
<details><summary>Conciliar llamadas con publicaciones · Todas las modalidades</summary>
<p>Selecciona en Llamadas el período que deseas comprobar. Se buscan las tareas creadas en <?= $year ?> y sus publicaciones hasta hoy. Las tareas de otros años quedarán sin cruce.</p>
<form method="post" action="?view=markets&amp;focus=growth&amp;year=<?= (int)$year ?>&amp;periodo=<?= (int)$m ?>">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
<label>Tickets de captación <textarea name="publicationTickets" rows="4" maxlength="150000" required style="display:block;width:100%" placeholder="ID | Medio de llamada | Estado (opcional)"></textarea></label>
<p>Una fila por tarea. Admite tabulaciones o |. Usa el primer medio comprobado. Omite datos personales.</p>
<button type="submit">Verificar publicaciones</button></form></details>
<?php endif ?>
<details id="growth-method"><summary>¿Cómo se calcula? · <?= $year ?></summary>
<p><b>Valoración.</b> Puntos = peso × resultado ÷ meta, hasta el peso máximo. Sin meta positiva, atribución comprobada o cierre, el indicador queda pendiente. Los puntos pendientes no se reparten.</p>
<p><b>Promoción.</b> Retoques al día ÷ retoques totales, avisos colocados ÷ deseados y tickets al día ÷ tickets de Arriendo y Venta al último cierre. Se suman las cantidades del grupo vigente antes de dividir. Los umbrales provienen de Compensación → Promoción.</p>
<p><b>Ejecución.</b> Tareas asignadas y valor de negocios provienen de la ejecución mensual de Arrendamientos. En todo el año se suman los meses cerrados. Un mes sin presupuesto válido impide calificar el acumulado.</p>
<?php if($year>=2027):?><p><b>Tareas asignadas.</b> Si falta presupuesto se propone mantener el volumen ejecutado en el mismo período del año anterior por todos los medios. Si solo falta cerrar diciembre, se estima con el promedio de los once meses. Esta referencia no puntúa. Las tareas digitales pueden estar incluidas y no se suman aparte.</p><?php endif ?>
<?php if($pilot):?>
<p><b>Publicaciones adicionales.</b> Presupuesto de captaciones de <?= $year ?> (<?= $pilot['budget'] ?>) frente a ejecución de <?= $year-1 ?> (<?= $pilot['reference'] ?>). Sumamos solo las diferencias mensuales positivas y proponemos <?= $pilot['published'] ?> primeras publicaciones adicionales. Suponemos que se mantiene el volumen histórico de todos los canales. Puede incluir aportes previos de Mercadeo. <?= $pilot['estimated']?'Diciembre se estima con el promedio de enero a noviembre.':'' ?></p>
<p><b>Oportunidades calificadas.</b> Cada mes dividimos las publicaciones adicionales entre <?= $pilot['rate'] ?> % y redondeamos hacia arriba. Resultado del período · <?= $pilot['qualified'] ?>. Es una tasa piloto por validar con campañas reales. Requiere aceptación de Captación, inmueble identificado y origen comprobado.</p>
<?php else:?><p>Las metas piloto necesitan presupuesto y ejecución comparable. Se aplican desde 2027 sin recalificar años anteriores.</p><?php endif ?>
<p><b>Portales.</b> Repartimos las tareas previstas según el peso histórico de cada medio. Uso de cupos = publicaciones visibles y vigentes ÷ cupos simultáneos contratados. Sin confirmación externa queda pendiente. La meta del 100 % busca aprovechar toda la capacidad pagada.</p>
<?php foreach($owners['reliable']??[] as $field=>$coverage):if(!in_array($field,['area_generadora','id_campana','id_solicitud_mercadeo'],true))continue;?>
<p><?= ['area_generadora'=>'Área de origen','id_campana'=>'Campaña','id_solicitud_mercadeo'=>'Solicitud de Mercadeo'][$field] ?> · <?= $coverage[0] ?> de <?= $owners['total']['n'] ?> oportunidades con dato en el histórico de <?= $year-1 ?>.</p>
<?php endforeach ?>
<?php if(!empty($owners)):?>
<p><b>Referencia empresarial de propietarios.</b> <?= $owners['total']['n'] ?> tareas de <?= $year-1 ?> × 12 ÷ <?= $owners['cut'] ?> meses = <?= $owners['levels'][1] ?> al redondear hacia arriba. Se reparte según el peso de cada canal y mes. Para diciembre sin cierre se usa el promedio mensual. Incluye recaptaciones. El resultado depende de la modalidad registrada.</p>
<?php endif ?>
<?php if(!empty($model)):?>
<p><b>Demanda de arriendo.</b> Para cada consultor se multiplican sus estudios presupuestados por la relación entre tareas de cinco canales y estudios de <?= $year-1 ?>. Si falta historial propio se usa el equipo. Se redondea hacia arriba por consultor y se distribuye según el presupuesto mensual. Proyección anual de <?= $fmtGoal(array_sum($model['months'])) ?> tareas.</p>
<?php endif ?>
<p><b>Fuente.</b> Reportes Gerenciales · presupuesto, ejecución mensual, oportunidades y corte de avisos y tickets. En desocupaciones se indica el exceso sobre el máximo permitido.</p>
</details>
</section>
