<?php
$growth=$marketData['growth']??[];
$sales??=false;
$line??=$sales?'venta':'arriendo';
$goalPeriod=($m?$months[$m]:'Todo el año').' '.$year;
$hasCut=$cut>0&&$m<=$cut;
$fmtGoal=static fn($n)=>$n===null?'—':number_format($n,0,',','.');
?>
<section id="<?= !empty($reviewOnly)?'revision-mercadeo':'objetivos-mercadeo' ?>" class="market-goals">
<style>
.market-goals .scroll{overflow-x:auto}
.market-goals progress{accent-color:#00786c;width:7rem;display:block;margin:4px 0 0 auto}
.market-goals details{margin:14px 0;padding:12px;border:1px solid #d6e4ee;border-radius:8px}
.market-goals summary{cursor:pointer;font-weight:600}
.market-goals .growth-board small{display:block;color:#45657c;font-size:.85em;margin:3px 0}
.market-goals .growth-state{display:inline-block;border-radius:12px;background:#edf3f8;color:#35526c;font-size:.9em;padding:3px 10px}
.market-goals .growth-state.attention{background:#fff0d6;color:#894600}
.market-goals .growth-state.ok{background:#dcf6ee;color:#075c50}
.market-goals .growth-alerts{padding:14px 18px;background:#fff8e9;color:#69450a;margin:18px 0;border-left:4px solid #dfa326;border-radius:8px}
.market-goals .growth-alerts h3{margin:0;color:inherit}
.market-goals ul{line-height:1.55;padding-left:20px;margin:8px 0 0}
.market-goals .growth-board td{vertical-align:middle}
</style>
<?php require __DIR__.'/mercados_indice.php'; ?>
<?php if(empty($reviewOnly)): ?>
<div data-goal-panel="objetivos-mercadeo">
<?php
    require __DIR__.'/mercados_matriz.php';
    if($year===2027&&($budgetScope??'total')!=='venta'&&!empty($team)){
        $demandPlan=\App\Services\MarketDemandPlan::rental2027($team);
        if($demandPlan){
            $number=$fmtGoal;
            echo '<details><summary>Arriendos · Metas mensuales de búsquedas y tareas</summary>';
            require __DIR__.'/mercados_plan_demanda.php';
            echo '</details>';
            require __DIR__.'/mercados_ayudas_demanda.php';
        }
    }

    if(($budgetScope??'total')==='venta')require __DIR__.'/mercados_metas_ventas.php';
    ?>
</div>
<div data-goal-panel="origen-metas" id="origen-metas" hidden>
<h2 class="market-period"><span class="market-heading-only">1.2 Origen de oportunidades</span><?= $h($goalPeriod) ?></h2>
<p>Seleccione el perfil del cliente al iniciar la consulta. Los resultados muestran captaciones, entregas o ventas según el perfil.</p>
<?php if(!empty($manager)&&!empty($mayUpdate)): ?>
<?php if(isset($_GET['task'])): ?><p role="status"><?= match($_GET['task']){'saved'=>'Tarea guardada en Acciones de Mercadeo.','existing'=>'Ya existe una tarea abierta con esta acción.',default=>'No se pudo guardar la tarea. Revise los datos.'} ?></p><?php endif ?>
<template id="origen12-form">
<form method="post">
<input type="hidden" name="marketTask[origin]" value="1.2">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
<label>Acción, barrio, indicador y meta<textarea style="width:100%" rows="4" name="marketTask[action]" maxlength="440" required></textarea></label>
<div class="board-form"><label>Responsable<input name="marketTask[owner]" required maxlength="100"></label>
<label>Fecha límite<input type="date" name="marketTask[due]" required min="<?= min($marketYears) ?>-01-01" max="<?= max($marketYears) ?>-12-31"></label>
<button>Guardar tarea</button></div>
<small>Se registra en el mes de vencimiento con la línea y el período de origen.</small>
</form>
</template>
<?php endif ?>
<div data-report-market="origenes"></div>
</div>
<div data-goal-panel="presupuesto-portales" hidden>
<?php require __DIR__.'/mercados_presupuesto_portales.php'; ?>
</div></section>
<?php
    return;
endif ?>
<?php if(empty($scoreOnly)): ?>
<?php if(!empty($show18))require __DIR__.'/metas18.php'; ?>
<?php if(empty($programOnly)): ?>
<div data-goal-panel="kpi-descartes" hidden>
<?php if(!empty($mayUpdate)&&empty($personalLine))require __DIR__.'/kpi_descartes.php'; ?>
</div>
<?php endif ?>
<div data-goal-panel="programas-metas" id="programas-metas" hidden>
<h2 class="market-period"><span class="market-heading-only">1.6 Indicadores por programa</span><?= $h($goalPeriod) ?></h2>
<p>Revise qué programa necesita intervención y acuerde una acción con su responsable. Los resultados de programa no añaden puntos a la valoración del cargo.</p>
<nav class="goal-nav" aria-label="Programas de Mercadeo">
<a data-sub16 href="#todos16">Los 11 programas</a>
<a data-sub16 href="#promocion16">1.6.1 Fachadas y propietarios</a>
<a data-sub16 href="#canales16">1.6.2 Redes y aliados</a>
<a data-sub16 href="#inventario16">1.6.3 Inventario</a>
<a data-sub16 href="#demanda16">1.6.4 Demanda y campañas</a>
<a data-sub16 href="#retoma16">1.6.5 Cierres y recuperación</a>
</nav>
<nav class="goal-nav" aria-label="Operación del programa"><?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op16=>$title16): ?>
<a <?= $line===$op16?'aria-current="true"':'' ?> data-line16 href="?view=markets&amp;focus=review&amp;panel16=1&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>&amp;scope=<?= $op16 ?>&amp;line=<?= $op16 ?>#programas-metas"><?= $title16 ?></a>
<?php endforeach ?></nav>
<?php require __DIR__.'/programas16.php'; ?>
<div data-panel16 id="todos16" hidden></div>
<div data-panel16 id="promocion16"  hidden>
<p>Empresa · Revise las rutas vencidas y confirme la solicitud del propietario antes de instalar un aviso. El corte operativo es actual. El seguimiento a propietarios corresponde al período elegido.</p>
<div data-report-market="fachadas">Consultando avisos en fachada de toda la empresa…</div>
<details><summary>Promoción y propietarios · KPI de gestión · <?= $h($goalPeriod) ?></summary>
<p>Casos abiertos en el período y avance a la fecha en todas las modalidades. Indicadores de seguimiento sin peso en Compensación.</p>
<?php
if(isset($db,$area)&&$year>=2027){
    try{
        $promoData=(new \App\Repositories\PromotionBoard($db,$area))->read();
        foreach(\App\Repositories\PromotionBoard::kpi($promoData['cases'],$year,$m) as $indicator=>[$num,$den])
            echo '<b>'.$h($indicator).'</b> '.($den?"$num de $den · ".number_format(100*$num/$den,1,',','.').' %':'Sin base').' &nbsp; ';
    }catch(\Throwable){echo 'Lectura pendiente.';}
}else echo 'Control desde enero de 2027.';
?>
<p>Gestión y plazo sobre las alertas abiertas. Respuestas y acuerdos sobre los casos contactados. Validaciones sobre los casos con preaviso o vencimiento. El registro de soporte es manual.</p>
<a href="?view=markets&amp;focus=promotion&amp;year=<?= $year ?>&amp;month=<?= $m ?>&amp;line=<?= $line ?>">Abrir revisión diaria</a></details>
</div>
<div data-panel16 id="canales16" hidden>
<?php if($year<2027): ?><p>Histórico sin metas retroactivas. <a href="?view=markets&amp;focus=review&amp;panel16=1&amp;year=2027&amp;line=<?= $line ?>&amp;month=1&amp;config18=1&amp;block18=program#config18">Revisar metas de 2027</a></p><?php endif ?>
<p>Mercadeo · Compare contactos con captaciones y negocios atribuibles. Si hay alcance sin respuesta, revise el mensaje y pruebe una invitación concreta. El Club PPH tiene un plan específico de 2027.</p>
<p id="kpi454">Los objetivos anuales por red y el piloto de LinkedIn se configuran en 1.8.2.</p>
<?php if($year===2027): ?>
<details id="kpi-club" style="scroll-margin-top:var(--bar-height,180px)">
<summary>Club PPH · Actualización de 221 fichas · Cuatro indicadores del área</summary>
<?php require __DIR__.'/mercados_club.php'; ?>
</details>
<?php endif ?>
</div>
<div data-panel16 id="inventario16" hidden>
<p id="objetivos163">Metas de inventario en 1.8.1 y márgenes de penetración en 1.8.4.</p>
<p>Mercadeo y Comercial · Identifiquen las fichas vencidas o sin gestión. Confirmen disponibilidad con el propietario antes de ofrecerlas de nuevo.</p>
<?php if($year>=2027){require __DIR__.'/mercados_vigencia313.php';if($year313===2027)require __DIR__.'/mercados_prioridades314.php';} ?>
</div>
<div data-panel16 id="demanda16" hidden>
<p>Mercadeo · Compruebe la calidad de las solicitudes antes de evaluar cada campaña. Si falta presupuesto o ubicación, pida al consultor completar la ficha.</p>
<?php require __DIR__.'/mercados_calidad21.php'; ?>
<?php if($year>=\App\Services\MarketPilot::YEAR)require __DIR__.'/mercados_piloto24.php'; ?>
</div>
<div data-panel16 id="retoma16" hidden>
<p>Supervisión y Contabilidad · Revisen motivos de cierre y fechas de retoma. Atribuyan ingresos solo cuando exista evidencia de la intervención y del recaudo.</p>

<details id="recovery23"><summary>2.3.3 · Valor económico de los negocios recuperados · <?= $h($goalPeriod) ?></summary>
<p>Ingreso bruto de SKC por negocios recuperados con intervención comprobada de Mercadeo. Se mide en pesos colombianos por fecha de recaudo. La meta queda por presupuestar, sin peso en Compensación.</p>
<div class="scroll" data-report-market="cierres" data-recovery23>
<table><thead><tr><th>Línea</th><th>Meta en COP</th><th>Negocios únicos</th><th>Ingreso recuperado en COP</th><th>Cumplimiento</th></tr></thead>
<tbody><?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $opRec=>$labelRec): ?>
<tr data-op23="<?= $opRec ?>"><td><?= $labelRec ?></td><td>Por presupuestar</td><td>—</td><td>Pendiente de conciliación</td><td>Sin evaluar</td></tr>
<?php endforeach ?></tbody></table></div>
<details><summary>¿De dónde sale este valor y cómo se calcula?</summary>
<p><b>Origen.</b> Comercial debe vincular la búsqueda perdida o postergada con la intervención de Mercadeo, la reactivación y el negocio posterior. Financiera verifica el recaudo y los ajustes. Sin esa cadena el resultado queda pendiente. Un cero exige que se haya conciliado el período.</p>
<p><b>Arriendos.</b> Sume los honorarios de administración que recibió SKC en el período por los contratos recuperados. Ejemplo ilustrativo con dos contratos de $2.000.000 de canon cada uno, tarifa del 8 % y tres meses cobrados por contrato. El ingreso es 2 × $2.000.000 × 8 % × 3 = $960.000.</p>
<p><b>Ventas.</b> Sume la comisión efectivamente cobrada que corresponde a SKC. Si se vende en $300.000.000 y SKC recibe el 2 % completo, el ingreso es $6.000.000. Si solo ha cobrado la mitad, el período registra $3.000.000.</p>
<p><b>Control.</b> Cada negocio se cuenta una vez por período y cada recaudo una sola vez. Se descuentan devoluciones y se excluyen impuestos y valores de terceros. Los negocios mensuales pueden repetirse entre meses. El acumulado anual cuenta contratos distintos.</p>
<p>Las tarifas de ejemplo no son metas. El presupuesto del cliente y la simulación del 2.3.3 no se suman al KPI. Cuando se apruebe la meta, el cumplimiento será ingreso recuperado dividido entre meta positiva, multiplicado por 100.</p>
</details>
<?php if(!empty($manager))require __DIR__.'/recuperacion_cobros.php'; ?>
</details>
<details id="control23"><summary>2.3 · Control de cierres y postergaciones · <?= $h($goalPeriod) ?></summary>
<p>Control mensual compartido con Comercial, separado para Arriendos y Ventas. Mercadeo concilia las excepciones y Comercial completa los registros. Sin peso en Compensación.</p>
<div class="scroll" data-report-market="cierres" data-control16><table><thead><tr><th>Indicador</th><th>Meta</th><th>Cálculo × 100</th><th>Arriendos</th><th>Ventas</th></tr></thead><tbody>
<?php foreach(\App\Services\MarketUnmet::CONTROLS as $i23=>[$metric23,$goal23,$formula23,$action23]): ?>
<tr><td><?= $h($metric23) ?></td><td><?= $h($goal23) ?></td><td class="wrap"><?= $h($formula23) ?><br><small><?= $h($action23) ?></small></td><?php foreach(['arriendo','venta'] as $op16): ?><td data-metric16="<?= $i23 ?>" data-op16="<?= $op16 ?>">Por consultar</td><?php endforeach ?></tr>
<?php endforeach ?>
</tbody></table></div>
<p>Los dos primeros indicadores cuentan eventos únicos por su fecha. El tercero cuenta búsquedas, excluye postergaciones y silencio sin desenlace. Una inferencia sola no acredita el motivo. Las cifras provisionales sirven para revisar casos con Comercial. Solo se evalúan bases conciliadas.</p></details>
</div>
</div>
<?php endif ?>
<?php if(!empty($programOnly)){echo "</section>";return;} ?>
<div data-goal-panel="gestion-metas" id="gestion-metas" hidden>
<h2 class="market-heading-only">1.5 Valoración de Mercadeo</h2>
<?php
$board=\App\Services\MarketGrowth::dashboard($growth,$owners??[],$ownerActual??[],$model??[],$actualChannels??[],$m,$cut);
?>
<?php
$promotion=\App\Services\PromotionScore::build($promotionData??[],$year,$m,$cut,$growth['monthlyGoals']??[]);
$pilot=$promotion['pilot'];
require __DIR__.'/valoracion15.php';
?>
<div data-panel15 id="kpi-piloto" hidden>
<?php $demandPilot=\App\Services\PromotionScore::demandPilot($year);if($demandPilot):?>
<h3>Indicadores de gestión del cargo · Mercadeo</h3>
<p>Piloto de Arriendos · 90 días · <?= $year ?>. Metas mensuales en revisión, sin puntos adicionales ni cambios en Compensación.</p>
<div class="scroll"><table><thead><tr><th>Indicador</th><th>Cómo se calcula</th><th>Meta mensual</th></tr></thead>
<tbody><?php foreach($demandPilot['kpis'] as [$name,$formula,$target]):?>
<tr><td><strong><?= $h($name) ?></strong></td><td class="wrap"><?= $h($formula) ?></td><td><?= $h($target) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<p class="muted">Acumulado de tres meses · <?= $demandPilot["monthly"]*3 ?> oportunidades calificadas y <?= $demandPilot["captures"]*3 ?> captaciones. Para evaluar se necesita identificar los contactos, oportunidades y captaciones del piloto. Se seguirá el mismo grupo de oportunidades de cada mes hasta su conversión. La productividad cuenta las captaciones por fecha de captación.</p>
<a href="?view=markets&amp;focus=demand&amp;line=arriendo&amp;year=<?= $year ?>&amp;month=<?= $m ?>#acciones-mercadeo">Ver estrategias y metas del piloto</a>
<?php else: ?><p>No hay un piloto de demanda definido para esta vigencia.</p><?php endif ?>
</div></div>
<?php if(!empty($scoreOnly)){echo "</section>";return;} ?>
<div data-goal-panel="revision-mercadeo">
<h2 class="market-period"><span class="market-heading-only">1.4 Resultados de empresa</span><?= $h($goalPeriod) ?></h2>
<?php
$areas14=['control14'=>'1.4.1 Presupuesto y ejecución','comparativo14'=>'1.4.2 Comparativo anual','plan14'=>'1.4.3 Penetración por barrio','returns14'=>'1.4.4 Retiros y regresos','recuperar14'=>'1.4.5 Recaptaciones','canales14'=>'1.4.6 Canales','propietarios14'=>'1.4.7 Propietarios y metas','growth-method'=>'1.4.8 Metodología'];
if(empty($mayUpdate)||!empty($personalLine))unset($areas14['plan14']);
?>
<nav class="goal-nav" aria-label="Resultados de empresa">
<?php foreach($areas14 as $id14=>$title14): ?><a data-sub14 href="#<?= $id14 ?>"><?= $title14 ?></a><?php endforeach ?>
</nav>
<div id="control14" data-panel14>
<p>¿Qué presupuestamos y qué ejecutamos? Compare los resultados de ambas líneas con su meta al cierre de cada mes.</p>
<?php require __DIR__.'/mercados_mensual14.php'; ?>
</div>
<div id="comparativo14" data-panel14 hidden>
<p>¿Cómo cambió la operación frente al mismo período del año anterior?</p>
<?php if($hasCut): ?>
<?php if(isset($company14[$year]['own'],$company14[$year][25]['actual'])&&$company14[$year]['own']!=$company14[$year][25]['actual']): ?>
<p class="warn">Ventas por conciliar. El cumplimiento es provisional. Revise el detalle del comparativo.</p>
<?php endif ?>
<?php require __DIR__.'/mercados_conciliacion14.php'; ?>
<?php else: ?><p>Período sin cierre. Para comparar resultados reales, seleccione un año y mes cerrados.</p><?php endif ?>
</div>
<?php if(isset($areas14['plan14']))require __DIR__.'/territorio14.php'; ?>
<?php require __DIR__.'/mercados_recaptaciones14.php'; ?>
<div data-panel14 id="canales14" hidden>
<p>¿Qué canales generan tareas, estudios y colocaciones? Revise el uso de cupos junto con los resultados.</p>
<h3>Portales y canales digitales · Arriendos · <?= $h($goalPeriod) ?></h3>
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
<?php require __DIR__.'/mercados_capacidad.php'; ?>
</div><div data-panel14 id="propietarios14" hidden>
<h3>Cumplimiento de metas · Propietarios y arriendos · <?= $h($goalPeriod) ?></h3>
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
</div><div id="growth-method" data-panel14 hidden><h3>¿Cómo se calcula? · <?= $year ?></h3>
<p><b>Valoración.</b> Puntos = peso × resultado ÷ meta, hasta el peso máximo. Sin meta positiva, atribución comprobada o cierre, el indicador queda pendiente. Los puntos pendientes no se reparten.</p>
<p><b>Promoción.</b> Retoques al día ÷ retoques totales, avisos colocados ÷ deseados y tickets al día ÷ tickets de Arriendo y Venta en cada cierre. En el acumulado se suman los numeradores y denominadores de los cortes completos del equipo vigente. Un caso repetido en dos cortes aporta una observación en cada uno. Los umbrales provienen de Compensación → Promoción.</p>
<p><b>Ejecución.</b> Se consulta la ejecución mensual de cada línea. Las entregas provienen del reporte de colocaciones. En todo el año se suman los meses cerrados. Un mes sin presupuesto válido impide calificar el acumulado.</p>
<?php if($year>=2027):?><p><b>Tareas asignadas.</b> Si falta presupuesto se propone mantener el volumen ejecutado en el mismo período del año anterior por todos los medios. Si solo falta cerrar diciembre, se estima con el promedio de los once meses. Esta referencia no puntúa. Las tareas digitales pueden estar incluidas y no se suman aparte.</p><?php endif ?>
<p><b>Propietarios.</b> Se usa la propuesta de la matriz para los meses evaluados. Se requiere aceptación de Captación, inmueble identificado y origen comprobado. La primera publicación necesita su propia meta y evidencia.</p>
<?php if($pilot):?>
<p><b>Referencia histórica de la empresa.</b> Presupuesto de captaciones de <?= $year ?> (<?= $pilot['budget'] ?>) frente a ejecución de <?= $year-1 ?> (<?= $pilot['reference'] ?>). Las diferencias mensuales positivas suman <?= $pilot['published'] ?>. Esta brecha incluye todos los canales y no se asigna a Mercadeo. <?= $pilot['estimated']?'Diciembre se estima con el promedio de enero a noviembre.':'' ?></p>
<?php endif ?>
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
</div>
</div></section>
