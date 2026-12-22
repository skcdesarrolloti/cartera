<section id="acciones-mercadeo" hidden>
<h2>Acciones de Mercadeo</h2>
<nav class="owner-tabs" aria-label="Apartados de Acciones de Mercadeo">
<button type="button" id="action-strategy" aria-pressed="true">Estrategias y tareas</button>
<a href="?view=markets&amp;focus=promotion&amp;year=<?= $year ?>&amp;month=<?= $m ?>&amp;line=<?= $line ?>">Revisión diaria</a>
<button type="button" id="action-reports" aria-pressed="false">Informes a propietarios · PDF</button>
</nav>
<?php require __DIR__.'/mercados_informes_propietarios.php'; ?>
<div id="action-strategies">
<h3><?= $label ?> · <?= $h($range) ?> <?= $year ?></h3>
<nav aria-label="Línea de acciones">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $key=>$name):?>
<a class="btn <?= $line===$key?'active':'' ?>" href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','trend'=>1,'line'=>$key,'year'=>$year,'month'=>$m])) ?>#acciones-mercadeo"><?= $name ?></a>
<?php endforeach ?>
<a href="#caracterizacion">Volver al 2.1</a>
<a href="#comportamiento">Ver el 2.2</a>
<a href="#insatisfecha">Ver el 2.3</a>
<a href="#potencial">Ver el 2.4</a>
<a href="<?= $h($to('markets','#acuerdos')) ?>">Seguimiento de compromisos</a>
</nav>

<?php
$notice=['saved'=>'Tarea registrada para el mes de vencimiento.','existing'=>'Ya existe una tarea pendiente con este texto y origen.','error'=>'No se pudo registrar. Verifica acción, responsable y fecha.','unavailable'=>'No se pudo consultar el registro de compromisos.'];
if(isset($notice[$taskStatus??''])):?><p role="status" class="warn"><?= $notice[$taskStatus] ?></p><?php endif ?>
<?php
$controlYear=max($year,\App\Services\MarketUnmet::CONTROL_START);
?>
<details id="intervenciones23"><summary>2.3 · Intervenciones de control desde <?= \App\Services\MarketUnmet::CONTROL_START ?> · <?= $sales?'Ventas':'Arriendos' ?></summary>
<p>Mercadeo revisa las excepciones con Comercial. Usar la tarea de origen y dejar evidencia allí para evitar duplicarla. La detección automática está pendiente de validar con la API.</p>
<div class="scroll"><table><thead><tr><th>Control</th><th>Intervención de Mercadeo</th><th>Meta</th></tr></thead><tbody>
<?php foreach(\App\Services\MarketUnmet::CONTROLS as [$metric23,$goal23,,$action23]): ?>
<tr><td><?= $h($metric23) ?></td><td class="wrap"><?= $h($action23) ?></td><td><?= $h($goal23) ?></td></tr>
<?php endforeach ?>
</tbody></table></div>
<a href="?view=markets&amp;focus=review&amp;line=<?= $line ?>&amp;year=<?= $controlYear ?>&amp;month=<?= $m ?>#control23">Ver indicadores y fórmulas · <?= $controlYear ?></a>
</details>
<details><summary>2.4 · Validar zonas con poca presencia</summary>
<p>Escoger un barrio del mapa con poca oferta y pocas búsquedas. Probar durante 14 días un formulario de interés sin anunciar inmuebles inexistentes. Registrar exposición, búsquedas únicas, barrios alternativos y presupuesto. Comparar con una zona similar con oferta y el mismo tiempo de exposición.</p>
<p>Si ya hay consultas, confirmar primero la preferencia. Si la oferta es incierta, validar disponibilidad. No convertir un barrio sin consultas en cuota de captación.</p></details>
<?php
$proposals=[];$calendar=[];
foreach($trend['series']??[] as $i=>$entry){
    $n=$entry['n'];
if($compare&&$n>$trend['mean']){
    $priority=!$comparison?'':($comparison[$i]['signal']==='Alta en ambos años'?'Prioridad recurrente. ':'Probar con pauta limitada. ');
    $calendar[]=[($i===1?'Diciembre '.$year:$months[$i-1].' '.($year+1)),$months[$i].' '.($year+1),
        $priority.($sales?'Confirmar precio y disponibilidad con propietarios. Registrar presupuesto y forma de pago, precalificar compradores y agendar visitas.':'Confirmar tope de canon con el cliente y verificar disponibilidad. Preparar anuncios y reservar horarios de visita con los consultores.').
        ' Verificar en la tabla dinámica si coinciden '.$entry['type'].' y '.$entry['area'].' en '.$months[$i].' ('.$n.' búsquedas).',
        $sales?'Compradores calificados, visitas y ofertas':'Visitas, estudios y entregas'];
}
}
if(!empty($comparison)):?>
<h3>2.2 · Demanda y negocios · <?= $label ?> · <?= $year+1 ?></h3>
<div class="scroll"><table><thead><tr><th>Prioridad</th><th>Acción de Mercadeo</th><th>Indicador</th></tr></thead><tbody>
<?php if($dealTotals[$year][0]<$dealTotals[$year-1][0]):?>
<tr><td>Recuperar demanda</td><td class="wrap">Reactivar interesados en los meses con caída interanual. Separar los contactos calificados por canal antes de ampliar la pauta.</td><td>Contactos calificados y costo por oportunidad</td></tr>
<?php endif ?>
<tr><td>Cobertura</td><td class="wrap">Cruzar las búsquedas sin cierre con la disponibilidad en la fecha de consulta, el barrio y el presupuesto. Pedir captaciones donde falten opciones compatibles.</td><td>Búsquedas sin oferta compatible entre las verificables</td></tr>
<tr><td>Seguimiento</td><td class="wrap">Cuando había oferta, revisar con Comercial el primer contacto, las alternativas enviadas y la retoma. Separar solicitudes sin respuesta de las que carecen de gestión.</td><td><?= $sales?'Visitas, ofertas y ventas vinculadas':'Cotizaciones, estudios y entregas vinculadas' ?></td></tr>
</tbody></table></div>
<?php endif;
if(!empty($calendar)):?>
<h3>2.2 · Preparar la demanda de <?= $year+1 ?> · <?= $label ?></h3>
<p>Propuesta según <?= $h($range) ?> de <?= $year ?>. Confirma la tendencia con las consultas recientes antes de ampliar la pauta.</p>
<div class="scroll"><table><thead><tr><th>Cuándo preparar</th><th>Mes objetivo</th><th>Acción de Mercadeo</th><th>Indicador</th></tr></thead><tbody>
<?php foreach($calendar as $step):?>
<tr><?php foreach($step as $text):?><td class="wrap"><?= $h($text) ?></td><?php endforeach ?></tr>
<?php endforeach ?>
</tbody></table></div>
<?php endif;
$pilotPlan=\App\Services\PromotionScore::demandPilot($year) ?: \App\Services\PromotionScore::demandPilot($year+1);
if($pilotPlan):
$planYear=$pilotPlan['year'];
$priorities=[
    ['Incrementar el canon promedio','Campañas de propietarios en Manga y Crespo, explorando apartamentos de $3 a $4 millones.','Canon promedio de captaciones y colocaciones'],
    ['Fortalecer el volumen','Campañas para apartamentos de dos y tres habitaciones en Bosque, Torices y Parque Heredia.','Oportunidades calificadas y negocios'],
    ['Penetrar estratos altos','Explorar Bocagrande, Castillogrande, Manga, Crespo y otras zonas de estratos 5 y 6.','Participación de nuevas captaciones de estratos altos'],
    ['Fortalecer Ventas','Campañas diferenciadas de apartamentos en Manga y casas en Las Gaviotas.','Compradores calificados, ofertas y cierres'],
    ['Diversificar el portafolio','Campañas especializadas para propietarios de locales, oficinas y bodegas.','Captaciones comerciales calificadas'],
    ['Mejorar la información','Formularios que identifiquen preferencias, presupuesto y urgencia.','Porcentaje de caracterización completa']
];
?>
<h2 style="margin-top:22px">7. ¿Qué debe hacer Mercadeo?</h2>
<p>Con estos resultados propongo seis líneas de actuación para <?= $planYear ?>.</p>
<div class="scroll"><table><thead><tr><th>Estrategia</th><th>Acción de Mercadeo</th><th>Indicador de seguimiento</th></tr></thead>
<tbody><?php foreach($priorities as [$goal,$action,$metric]):?>
<tr><td class="wrap"><strong><?= $h($goal) ?></strong></td><td class="wrap"><?= $h($action) ?></td><td class="wrap"><?= $h($metric) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<h3>4. Piloto de 90 días · Arriendos · <?= $planYear ?></h3>
<p>Metas propuestas para tres períodos de 30 días. Las oportunidades de propietarios se cuentan una sola vez según la estrategia principal.</p>
<div class="scroll"><table><thead><tr><th>Estrategia</th><th>Foco del piloto</th><th>Mes 1</th><th>Mes 2</th><th>Mes 3</th><th>90 días</th></tr></thead>
<tbody>
<?php foreach($pilotPlan['lines'] as [$strategy,$focus,$qty]):?>
<tr><td><?= $h($strategy) ?></td><td class="wrap"><?= $h($focus) ?></td>
<?php for($i=0;$i<$pilotPlan['cycles'];$i++):?><td><?= $qty ?></td><?php endfor ?><td><?= $qty*$pilotPlan['cycles'] ?></td></tr>
<?php endforeach ?>
<tr><td>Calidad de datos</td><td class="wrap">Fichas con los seis datos confirmados ÷ búsquedas únicas del piloto</td>
<?php for($i=0;$i<=$pilotPlan['cycles'];$i++):?><td>≥ <?= $pilotPlan['quality'] ?> %</td><?php endfor ?></tr>
</tbody><tfoot>
<?php foreach(['monthly'=>'Oportunidades calificadas','captures'=>'Captaciones de Mercadeo'] as $key=>$caption):?>
<tr><th colspan="2"><?= $caption ?></th><?php for($i=0;$i<$pilotPlan['cycles'];$i++):?><th><?= $pilotPlan[$key] ?></th><?php endfor ?><th><?= $pilotPlan[$key]*$pilotPlan['cycles'] ?></th></tr>
<?php endforeach ?>
</tfoot></table></div>
<p><strong>Incluido en el 1.1</strong> · El piloto aporta <?= $pilotPlan['monthly']*$pilotPlan['cycles'] ?> de las <?= $pilotPlan['annual']['qualified'] ?> oportunidades y <?= $pilotPlan['captures']*$pilotPlan['cycles'] ?> de las <?= $pilotPlan['annual']['captures'] ?> captaciones anuales propuestas para Mercadeo. Ventas mantiene sus propias metas.</p>
<p class="muted">El porcentaje de fichas completas se calcula sobre el conjunto de búsquedas del período. La prueba de volumen se concentra en Blas de Lezo dentro de la estrategia general.</p>
<a class="btn" style="display:inline-block" href="?view=markets&amp;focus=review&amp;scope=arriendo&amp;line=arriendo&amp;year=<?= $planYear ?>&amp;month=0#kpi-piloto">5. Ver los cuatro indicadores en los KPI del cargo →</a>
<?php endif ?>
<h3 style="margin-top:22px">Propuestas por barrio · <?= $label ?> · <?= $h($range) ?> <?= $year ?></h3>
<?php if($closed&&!empty($search['count'])):
foreach($search['districts'] as $district){
    $top=$district['types'][0];
    $band=$top['bands'][0];
    $zone=$district['name'];
    $evidence=$top['count'].' de '.$district['count'].' búsquedas asociadas a '.$top['name'];
    if(!$district['note']&&!$district['direct'])$action='Confirmar si el cliente acepta otros inmuebles en la zona.';
    elseif($top['missing'])$action='Validar el tipo con Comercial antes de segmentar.';
    elseif(!$top['priced'])$action='Solicitar el tope de '.mb_strtolower($budget).' y la fecha prevista.';
    else{
        $evidence.=' · '.$band['count'].' de '.$top['priced'].' topes en '.$band['name'];
        $action='Validar barrio, tipo y rango con un formulario antes de pautar.';
    }
    $proposals[]=[$zone,$evidence,$action];
}
?>
<details><summary>Acciones por barrio · <?= count($proposals) ?> zonas</summary>
<div class="scroll" style="max-height:340px"><table><tr><th>Barrio</th><th>Señal del período</th><th>Acción</th></tr>
<?php foreach($proposals as [$zone,$evidence,$action]):?><tr><td><?= $h($zone) ?></td><td class="wrap"><?= $h($evidence) ?></td><td class="wrap"><?= $h($action) ?></td></tr><?php endforeach ?>
</table></div></details>
<?php else:?><p>Sin base cerrada para generar recomendaciones del 2.1.</p><?php endif ?>
<?php if(!empty($manager)&&!empty($mayUpdate)&&($taskStatus??'')!=='unavailable'):?>
<details><summary>Registrar tarea de Mercadeo · origen 2.1</summary>
<form method="post" action="#acciones-mercadeo">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
<?php if(isset($priorities)):?>
<label>Partir de una propuesta<select id="task-template"><option value="">Escribir otra acción</option>
<?php foreach($priorities as [$goal,$action,$metric]):if(!$sales&&$goal==='Ventas')continue;?>
<option value="<?= $h($action.' Indicador · '.$metric.'.') ?>"><?= $goal ?></option>
<?php endforeach ?>
<?php foreach($proposals as [$zone,$evidence,$action]):?>
<option value="<?= $h($zone.' · '.$action) ?>"><?= $h($zone) ?></option>
<?php endforeach ?>
</select></label>
<?php endif ?>
<label>Acción, zona, indicador y meta<textarea id="task-action" name="marketTask[action]" maxlength="440" required></textarea></label>
<script>document.getElementById('task-template')?.addEventListener('change',event=>{
 const field=document.getElementById('task-action');
 if(!field.value||window.confirm('¿Reemplazar el borrador de la tarea?'))field.value=event.target.value;
});</script>
<div class="board-form"><label>Responsable<input name="marketTask[owner]" required maxlength="100"></label>
<label>Fecha límite<input type="date" name="marketTask[due]" required min="<?= min($marketYears) ?>-01-01" max="<?= max($marketYears) ?>-12-31"></label>
<button>Guardar tarea</button></div>
<small>Se registra en el mes de vencimiento con la línea y el período de origen.</small>
</form></details>
<?php endif ?>
<details><summary>Tareas del período y pendientes anteriores</summary>
<?php if(empty($actionRows)):?><p>Sin tareas visibles para este filtro.</p><?php endif ?>
<?php foreach($actionRows??[] as $entry):?>
<p><strong><?= $h($entry['estado']) ?></strong> · <?= $h($entry['responsable']) ?> · <?= $h($entry['plazo']) ?><br><?= $h($entry['accion']) ?></p>
<?php endforeach ?>
</details>
</div>
</section>
