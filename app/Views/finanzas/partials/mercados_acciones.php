<section id="acciones-mercadeo" hidden>
<style>
#acciones-mercadeo .owner-tabs{display:flex;flex-wrap:wrap;gap:6px;border-bottom:1px solid #ccddea;padding-bottom:12px;margin-bottom:16px}
#acciones-mercadeo .owner-tabs :is(button,a){background:#eaf2f8;color:#17456a;border:none;border-radius:7px;padding:10px 15px;font:inherit;cursor:pointer;text-decoration:none}
#acciones-mercadeo .owner-tabs [aria-pressed=true]{background:#00746a;color:white}
</style>
<h2 class="market-heading-only">Acciones de Mercadeo</h2>
<nav class="owner-tabs" aria-label="Apartados de Acciones de Mercadeo">
<button type="button" id="action-strategy" aria-pressed="true">Estrategias y tareas</button>
<?php if(isset($campaign234)): ?><button type="button" id="action-recovery" aria-pressed="false" aria-controls="recovery-plan">Campañas de recuperación · <?= count($campaign234['pending']??[]) ?> pendientes</button><?php endif ?>
<button type="button" id="action-expansion" aria-pressed="false" aria-controls="expansion-plan">Expansión por segmento · 2.4.3.6</button>
<button type="button" id="action-channels" aria-pressed="false" aria-controls="channel-plan">Portales y canales digitales</button>
<button type="button" id="action-content" aria-pressed="false" aria-controls="content-plan">Redes sociales · Plan 2027</button>
<a href="?view=markets&amp;focus=promotion&amp;year=<?= $year ?>&amp;month=<?= $m ?>&amp;line=<?= $line ?>">Revisión diaria</a>
<button type="button" id="action-club" aria-pressed="false" aria-controls="club-plan">Club PPH · Actualización de datos</button>
</nav>
<?php if(isset($campaign234))require __DIR__.'/campanas234.php'; ?>
<?php require __DIR__.'/campanas243.php'; ?>
<div id="channel-plan"  hidden><?php require __DIR__.'/mercados_canales_acciones.php'; ?></div>
<div id="content-plan" hidden><?php require __DIR__.'/contenidos454.php'; ?></div>
<div id="club-plan" hidden><?php require __DIR__.'/mercados_club.php'; ?></div>
<script>
(()=>{
 const content=document.getElementById('content-plan')
 const modes=content.querySelectorAll('[data-content454]')
 const showLine=mode=>{
   document.getElementById('content-operation454').value=mode
   for(const b of modes)b.setAttribute('aria-pressed',String(b.dataset.content454===mode))
   for(const node of content.querySelectorAll('[data-plan454]'))node.hidden=node.dataset.plan454!==mode
 }
 for(const b of modes)b.onclick=()=>{
   showLine(b.dataset.content454)
   const url=new URL(location.href)
   url.searchParams.set('contentLine',b.dataset.content454)
   history.replaceState(history.state,'',url)
 }
 const keys=['strategy','club','content','channels','expansion']
 const recovery=document.getElementById('recovery-plan')
 if(recovery)keys.push('recovery')
 const select=id=>{
   const expansion=document.getElementById('expansion-plan')
   expansion.hidden=id!=='expansion'
   if(!expansion.hidden)expansion.dispatchEvent(new Event('load243'))
   if(recovery)recovery.hidden=id!=='recovery'
   const club=id==='club'
   document.getElementById('channel-plan').hidden=id!=='channels'
   document.getElementById('club-plan').hidden=!club
   document.getElementById('content-operation454').disabled=id!=='content'
   content.hidden=id!=='content'
   document.getElementById('action-strategies').hidden=id!=='strategy'
   document.getElementById('reports-action454').hidden=id==='expansion'||id==='content'||id==='channels'||id==='recovery'
   for(const key of keys)document.getElementById('action-'+key).setAttribute('aria-pressed',String(id===key))
   const field=document.getElementById('club-action')
   field.disabled=id==='strategy';field.value=id
 }
 const field=document.createElement('input');field.type='hidden';field.id='club-action';field.name='actions';field.value='club';document.getElementById('advisor-year').append(field)
 const operation=document.createElement('input')
 operation.type='hidden';operation.id='content-operation454';operation.name='contentLine'
 document.getElementById('advisor-year').append(operation)
 function loadAction(){
   const url=new URL(location.href),id=url.searchParams.get('actions')
   if(['reports','benefits'].includes(id)&&['','#acciones-mercadeo'].includes(url.hash)){
     url.search=new URLSearchParams({view:'markets',focus:'relaciones',rel:id==='reports'?8:5,line:'<?= $line ?>',year:<?= (int)$year ?>,month:<?= (int)$m ?>})
     url.hash='relacionamiento';location.replace(url);return
   }
   const mode=url.searchParams.get('contentLine')
   showLine(['arriendo','venta'].includes(mode)?mode:'<?= $line ?>')
   if(id==='content'&&url.searchParams.get('series')==='guardian'&&url.hash==='#acciones-mercadeo'){
     const title=document.getElementById('guardian454')
     document.getElementById('scripts454').open=true
     requestAnimationFrame(()=>title.scrollIntoView({block:'start'}))
   }
   select(keys.includes(id)&&['','#acciones-mercadeo'].includes(url.hash)?id:'strategy')
 }
 for(const key of keys)document.getElementById('action-'+key).onclick=()=>{
   const url=new URL(location.href)
   if(key!=='strategy')url.searchParams.set('actions',key);else url.searchParams.delete('actions')
   url.hash='acciones-mercadeo';history.replaceState(history.state,'',url);select(key)
 }
 document.addEventListener('DOMContentLoaded',loadAction)
 window.addEventListener('hashchange',loadAction)
})()
</script>
<a id="reports-action454" href="?view=markets&amp;focus=relaciones&amp;rel=8&amp;year=<?= $year ?>&amp;month=<?= $m ?>&amp;line=<?= $line ?>#relacionamiento">5.2.4 Informes a propietarios · PDF</a>
<div id="action-strategies">
<h3><?= $label ?> · <?= $h($range) ?> <?= $year ?></h3>
<nav aria-label="Línea de acciones">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $key=>$name):?>
<a class="btn <?= $line===$key?'active':'' ?>" href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','trend'=>1,'line'=>$key,'year'=>$year,'month'=>$m])) ?>#acciones-mercadeo"><?= $name ?></a>
<?php endforeach ?>
<a href="#caracterizacion">Volver al 2.1</a>
<a href="#comportamiento">Ver el 2.2</a>
<a href="#insatisfecha">Ver el 2.3</a>
<a href="#invisible24">2.4.1 Demanda invisible</a>
<a href="#demostrado24">2.4.2 Potencial demostrado</a>
<a href="#expansion243">2.4.3 Expansión comercial</a>
<a href="<?= $h($to('markets','#acuerdos')) ?>">Seguimiento de compromisos</a>
</nav>

<?php
$notice=['saved'=>'Tarea registrada para el mes de vencimiento.','existing'=>'Ya existe una tarea pendiente con este texto y origen.','error'=>'No se pudo registrar. Verifica acción, responsable y fecha.','unavailable'=>'No se pudo consultar el registro de compromisos.'];
if(isset($notice[$taskStatus??''])):?><p role="status" class="warn"><?= $notice[$taskStatus] ?></p><?php endif ?>
<?php
$controlYear=max($year,\App\Services\MarketUnmet::CONTROL_START);
?>
<?php require __DIR__.'/mercados_vigencia313.php';if($year313===2027)require __DIR__.'/mercados_prioridades314.php';require __DIR__.'/mercados_acciones221.php'; ?>
<?php if(!empty($now223)): ?>
<details id="acciones223"><summary>2.2.3 · Estrategias por medio · <?= $h($label) ?> · <?= $year+1 ?></summary>
<p>Referencia de <?= $h($range) ?> <?= $year ?>. Los medios provisionales requieren validación antes de asignar presupuesto.</p>
<div class="scroll"><table><thead><tr><th>Estrategia</th><th>Acción de Mercadeo</th><th>Indicador</th></tr></thead><tbody>
<tr><td>Convertir el volumen</td><td class="wrap">En el medio con más búsquedas, <?= $h($leader223($now223,0)) ?>, probar dos versiones de las fichas con <?= $sales?'precio de venta y opciones de financiación verificadas':'canon total, administración y disponibilidad confirmada' ?>.</td><td><?= $sales?'Ofertas y ventas':'Estudios y entregas' ?> por 100 búsquedas en cada versión</td></tr>
<tr><td>Repetir lo que funciona</td><td class="wrap">Revisar el medio con más negocios, <?= $h($leader223($now223,1)) ?>. Identificar qué perfiles cerraron y probar el mismo segmento en otro medio con un grupo comparable.</td><td>Conversión y costo por cierre con origen confirmado</td></tr>
<tr><td>Validar la procedencia</td><td class="wrap">Conciliar con Llamadas el primer contacto de los negocios provisionales. Conservar los demás portales como contactos secundarios.</td><td>Porcentaje de búsquedas con primer contacto identificado</td></tr>
</tbody></table></div></details>
<?php endif ?>
<details id="intervenciones23"><summary>2.3 · Intervenciones de control desde <?= \App\Services\MarketUnmet::CONTROL_START ?> · <?= $sales?'Ventas':'Arriendos' ?></summary>
<p>Mercadeo revisa las excepciones con Comercial. Usar la tarea de origen y dejar evidencia allí para evitar duplicarla. La detección automática está pendiente de validar con la API.</p>
<div class="scroll"><table><thead><tr><th>Control</th><th>Intervención de Mercadeo</th><th>Meta</th></tr></thead><tbody>
<?php foreach(\App\Services\MarketUnmet::CONTROLS as [$metric23,$goal23,,$action23]): ?>
<tr><td><?= $h($metric23) ?></td><td class="wrap"><?= $h($action23) ?></td><td><?= $h($goal23) ?></td></tr>
<?php endforeach ?>
</tbody></table></div>
<a href="?view=markets&amp;focus=review&amp;line=<?= $line ?>&amp;year=<?= $controlYear ?>&amp;month=<?= $m ?>#control23">Ver indicadores y fórmulas · <?= $controlYear ?></a>
</details>
<?php require __DIR__.'/mercados_piloto24.php'; ?>
<?php
$proposals=[];
if(!empty($comparison)):?>
<h3>2.2 · Demanda y negocios · <?= $label ?> · <?= $year+1 ?></h3>
<div class="scroll"><table><thead><tr><th>Prioridad</th><th>Acción de Mercadeo</th><th>Indicador</th></tr></thead><tbody>
<tr><td>Cobertura</td><td class="wrap">Cruzar las búsquedas sin cierre con la disponibilidad en la fecha de consulta, el barrio y el presupuesto. Pedir captaciones donde falten opciones compatibles.</td><td>Búsquedas sin oferta compatible entre las verificables</td></tr>
<tr><td>Seguimiento</td><td class="wrap">Cuando había oferta, revisar con Comercial el primer contacto, las alternativas enviadas y la retoma. Separar solicitudes sin respuesta de las que carecen de gestión.</td><td><?= $sales?'Visitas, ofertas y ventas vinculadas':'Cotizaciones, estudios y entregas vinculadas' ?></td></tr>
</tbody></table></div>
<?php endif;
$pilotPlan=\App\Services\PromotionScore::demandPilot($year) ?: \App\Services\PromotionScore::demandPilot($year+1);
if($pilotPlan):
$planYear=$pilotPlan['year'];
$priorities=$sales?[
    ['Fortalecer Ventas','Diferenciar apartamentos en Manga, Crespo y Pie de la Popa de casas en Las Gaviotas. Equilibrar opciones de volumen con propiedades de mayor valor. Para 22 cierres por $6.242 millones se requieren en promedio $283,7 millones por negocio.','Compradores, ofertas, cierres y valor vendido por barrio y tipo'],
    ['Expansión territorial','Probar apartamentos en Turbaco. Comparar consultas calificadas y costo con otras zonas antes de extender la campaña.','Compradores calificados y costo por oportunidad']
]:[
    ['Incrementar el canon promedio','Priorizar estrato 5 y explorar apartamentos de $3 a $4 millones en Manga y Crespo. Comparar por área, estrato y amoblamiento antes de fijar el canon.','Canon promedio y canon por m² de captaciones y colocaciones'],
    ['Fortalecer el volumen','Captar apartamentos de estratos 3 y 4 con dos y tres habitaciones en El Campestre, Torices, Parque Heredia y Bosque.','Oportunidades calificadas, captaciones, entregas y conversión por zona'],
    ...($planYear===2027?[]:[['Posicionar vivienda de estrato 6','Explorar Bocagrande, Castillogrande, Manga, Crespo y otras zonas con vivienda de estrato 6. Medir el interés antes de ampliar el inventario.','Entregas, canon efectivo por m² y días en vitrina del estrato 6']]),
    ['Diversificar el portafolio','Buscar bodegas en Bosque y locales y oficinas en Bosque, Manga y Pie de la Popa. Segmentar por actividad económica y reactivar las fichas con demanda comprobada.','Captaciones calificadas, colocaciones comerciales, rotación y valor de negocios'],
    ['Recuperar demanda','En Blas de Lezo, contrastar disponibilidad, precio y seguimiento antes de ampliar la pauta. Probar alternativas con interesados vigentes.','Búsquedas recuperadas y conversión a entrega']
];
$priorities[]=['Reactivar inventario envejecido','Revisar con el propietario precio, exposición y condiciones de las fichas con 180 días o más. Para oficinas y bodegas, aplicar la revisión del 3.1.4 en esta misma gestión. Verificar disponibilidad y separar cierres de retiros.','Porcentaje con 180 días o más por tipo, destinación y estrato y negocios concretados'];
$priorities[]=['Replicar inmuebles atractivos','Revisar precio, área y características de los anuncios líderes. Probar el interés por fichas similares antes de solicitar nuevas captaciones.','Inmuebles similares captados y '.($sales?'vendidos':'arrendados')];
$priorities[]=['Mejorar la información','Confirmar barrio principal, alternativas aceptadas y flexibilidad de ubicación, además de preferencias, presupuesto y urgencia.','Porcentaje con ubicación declarada y caracterización completa'];
?>
<h2 style="margin-top:22px">7. ¿Qué debe hacer Mercadeo?</h2>
<h3 id="acciones222">2.2.2 · Estrategias por zona · <?= $h($label) ?> · <?= $planYear ?></h3>
<p>Propuestas del 2.1, 2.2.2 y 3.1.2 integradas por objetivo. Validar con la oferta y la demanda del período antes de invertir.</p>
<div class="scroll"><table><thead><tr><th>Estrategia</th><th>Acción de Mercadeo</th><th>Indicador de seguimiento</th></tr></thead>
<tbody><?php foreach($priorities as [$goal,$action,$metric]):?>
<tr><td class="wrap"><strong><?= $h($goal) ?></strong></td><td class="wrap"><?= $h($action) ?></td><td class="wrap"><?= $h($metric) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php if(!$sales): ?>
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
<?php foreach($priorities as [$goal,$action,$metric]):?>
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
