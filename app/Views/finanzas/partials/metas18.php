<?php
use App\Services\Goals18;
use App\Services\Registry18;
use App\Services\GoalEditor18;
use App\Services\PromotionWatch;
use App\Services\CompetitionNeeds;
$month18=$m?:max(1,$cut);
$path18=static fn($op,$hash='config18',$extra=[])=>'?'.http_build_query($extra+['view'=>'markets','focus'=>'review','panel16'=>1,'year'=>$year,'month'=>$month18,'line'=>$op,'scope'=>$op]+($hash==='config18'?['config18'=>1]:[])).'#'.$hash;
$block18=(string)$r->query('block18','');
?>
<div data-goal-panel="config18" id="config18" hidden>
<style>
#config18 .fields18{display:flex;gap:12px;align-items:end;flex-wrap:wrap;margin:12px 0}
#config18 :is(input,select){display:block;border:1px solid #acc8da;padding:8px;border-radius:6px;font:inherit;color:#133651;background:white;max-width:100%;box-sizing:border-box}
#config18 label{font-weight:600}
#config18 .cards18{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(235px,100%),1fr));gap:12px;margin:14px 0}
#config18 .cards18 label{background:#eef6f8;padding:12px;border-radius:8px;display:flex;flex-direction:column;justify-content:space-between}
#config18 input[type=number]{width:120px;margin-top:5px}
#config18 td,#config18 th{white-space:normal;text-align:left;vertical-align:middle}
#config18 .light18{color:#005e58;background:#ecf7f5;padding:12px;border-radius:7px}
#config18 .scroll{max-height:55vh}
#config18 th{position:sticky;top:0;background:#e7f2f7;z-index:1}
#config18 button{cursor:pointer}
#config18 #edit18{padding:16px;background:#f1f8f7;border:1px solid #b1d8d4;border-radius:10px;margin:12px 0;scroll-margin-top:calc(var(--bar-height,180px) + 8px)}
#config18 #edit18 h3{margin:0 0 8px}
#config18 #edit18 .cards18 label{background:white}
#config18 #edit18 .cards18 label:first-child{border-left:4px solid #007971}
#config18 .tools18{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
#config18 [hidden]{display:none!important}
</style>
<h2 class="market-period"><span class="market-heading-only">1.8 Configuración de metas</span><?= (int)$year ?></h2>
<nav class="goal-nav" aria-label="Operación de metas"><?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op18=>$label18): ?>
<a href="<?= $h($path18($op18)) ?>" <?= $op18===$line?'aria-current="page"':'' ?>><?= $label18 ?></a>
<?php endforeach ?></nav>
<?php if(!isset($pilotBoard)): ?><p role="alert">No fue posible leer las metas guardadas. Actualice antes de editar.</p>
<?php else:
$rows18=Goals18::catalog($pilotBoard,$year,$line,$month18);
$editRows18=Goals18::catalog($pilotBoard,$year,$line,$month18,true);
$sets18=GoalEditor18::groups($pilotBoard,$year,$line,$month18,$editRows18);
$weekly18=CompetitionNeeds::settings($pilotBoard,$line);
$light18=Goals18::lights($pilotBoard,$year,$line);
$can18=!empty($manager)&&!empty($actor);
$tabs18=['commercial'=>'1.8.1 Metas comerciales y de Mercadeo','program'=>'1.8.2 Metas por programa y canal','limits'=>'1.8.3 Límites, tolerancias y semáforos','weights'=>'1.8.4 Ponderaciones y criterios de priorización','history'=>'1.8.5 Historial de modificaciones y aprobaciones'];
$sections18=['lights'=>'Semáforos de cumplimiento','alerts'=>'Alertas y plazos','weekly'=>'Cupos y pesos del 4.7'];
?>
<nav class="goal-nav" aria-label="Configuraciones"><?php foreach($tabs18 as $key18=>$name18): ?>
<button type="button" data-show18="<?= $key18 ?>"><?= $name18 ?></button>
<?php endforeach ?></nav>
<?php if($r->query('status18')==='saved'): ?><p role="status">Configuración guardada. Vuelva a consultar el informe para ver el cambio.</p>
<?php elseif($r->query('status18')==='failed'): ?><p role="alert">No se guardaron los cambios. Revise los límites, la suma de los pesos y la versión vigente.</p><?php endif ?>
<section data-box18="list">
<div class="light18">
<b><?= $sales?'Ventas':'Arriendos' ?> · <?= sprintf('%02d/%04d',$month18,$year) ?></b> · Se respeta la meta guardada. Abra una fila para ver cómo se calcula y ajustar su meta aquí. Las reglas fijas son de consulta.
<p data-note18="commercial">Revise el inventario antes de captar. <?php if($year===2027): ?><?= $sales?'Disponibilidad trimestral de referencia del 65, 70, 75 y 80 %. Locales en venta, 6 % del inventario.':'Disponibilidad del 97 %. Apartamentos por trimestre, 40, 43, 45 y 47 %. La participación de oficinas se ajusta para conservar el 100 %.' ?><?php endif ?></p>
<p data-note18="program">Compare los once programas con la meta mensual. Los objetivos anuales de redes se distribuyen en 1.6. Los controles conjuntos se cuentan una sola vez. Para campañas de arriendo use el mínimo como hito inicial y el objetivo como referencia de cierre.</p>
<p data-note18="limits">La visita se gestiona desde la primera cotización. El umbral de alerta compartido es <?= (int)($pilotBoard['rules']['quoteLimit']??1) ?>. El hito de Proppit del 85 % mide avance inicial y no da cumplimiento al límite anual. Verifique que aumenten las visitas realizadas.</p>
<p data-note18="weights">En 2.4.3.5 configure juntos los cinco pesos de liderazgo rentable. El mes que se planifica determina la vigencia. La selección mensual de barrios del 1.4.3 es independiente de los perfiles semanales del 4.7. Cuando falte evidencia, compruebe el peso disponible antes de decidir.</p>
<button class="btn" type="button" data-note18="limits" data-show18="lights">Auditoría de Supervisión, semáforos y contacto</button>
<button class="btn" type="button" data-note18="limits" data-show18="alerts">Editar alertas y plazos</button>
<button class="btn" type="button" data-note18="weights" data-show18="weekly">Editar cupos y pesos del 4.7</button>
</div>
<?php if(!empty($manager)&&!empty($actor)): ?>
<div data-note18="limits"><?php $auditStatic17=true;require __DIR__.'/avance_auditoria17.php';unset($auditStatic17); ?></div>
<?php endif ?>
<p>Elija el mes en el encabezado. Al consultar todo el año, el catálogo usa el último mes cerrado o enero si todavía no hay cierre. Buscar o filtrar incluye las cuatro secciones de esta operación.</p>
<p class="light18"><b>≥ Mínimo</b> · Cumple si iguala o supera la meta. &nbsp; <b>≤ Máximo</b> · Cumple si no excede el límite. &nbsp; <b>Objetivo</b> · Se mide la distancia frente al valor deseado. En alertas el signo indica cuándo intervenir.</p>
<div class="fields18">
<label>Buscar en todo el 1.8<input autocomplete="off" id="search18" type="search" placeholder="Ej. 6 %, visitas, vigencia"></label>
<label>Tema<select id="group18"><option value="">Todos los temas</option>
<?php foreach(array_unique(array_column($rows18,0)) as $group18): ?><option><?= $h($group18) ?></option><?php endforeach ?></select></label>
<label>Criterio<select id="sign18"><option value="">Todos</option>
<?php foreach(array_unique(array_column($rows18,2)) as $sign18): ?><option><?= $h($sign18) ?></option><?php endforeach ?></select></label>
<button type="button" id="clear18" class="btn">Limpiar</button>
</div>
<p id="count18" role="status"></p>
<section id="edit18" hidden aria-labelledby="titleEdit18">
<h3 id="titleEdit18" tabindex="-1"></h3>
<p id="guide18"></p><p id="scope18"></p>
<form method="post" action="<?= $h($path18($line)) ?>" id="form18">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="block18" value="edit">
<input type="hidden" name="fields18[version]" id="versionEdit18"><input type="hidden" name="fields18[set]" id="set18">
<div id="items18" class="cards18"></div>
<div class="tools18"><button class="btn" id="saveEdit18" type="submit">Guardar cambios</button>
<button class="btn" id="back18" type="button">Volver al listado</button></div>
</form></section>
<div class="scroll"><table style="width:100%"><thead><tr><th>Origen</th><th>Indicador</th><th>Criterio y valor</th><th>Estado</th><th>Configuración</th></tr></thead><tbody id="body18">
<?php foreach($rows18 as $index18=>[$group18,$title18,$sign18,$val18,$unit18,$to18,$state18]):
$display18=$val18===null?'Por definir':rtrim(rtrim(number_format((float)$val18,2,',','.'),'0'),',').' '.$unit18;
?>
<tr data-category="<?= Registry18::section([$group18,$title18,$sign18,$val18,$unit18,$to18]) ?>" data-number="<?= $h((string)$val18) ?>" data-unit="<?= $h($unit18) ?>" data-sign="<?= $h($sign18) ?>"><td><?= $h($group18) ?></td><td><?= $h($title18) ?></td><td><b><?= $h($sign18.' '.$display18) ?></b></td><td><?= $h($state18) ?></td>
<td><button class="btn" type="button" data-open18="<?= $index18 ?>" aria-controls="edit18" aria-expanded="false"><?= $can18&&($editRows18[$index18][7]!==''||isset($sections18[$to18])&&$state18!=='Regla')?'Configurar':'Cómo se calcula' ?></button></td></tr>
<?php endforeach ?></tbody></table></div>
<p>Los once programas muestran la meta del mes elegido. Las metas anuales y los pilotos indican su propio período. Seleccione otra operación para buscar sus valores. Una propuesta aún requiere confirmación. El cero puede ser un máximo obligatorio.</p>
<details><summary>¿Cómo se interpreta la composición del inventario?</summary>
<p>En Ventas, la propuesta inicial de locales es 6 de cada 100 fichas. Si representan 4 %, faltan dos puntos porcentuales frente a esa mezcla. Una diferencia de hasta 2 puntos queda en verde, hasta 5 en amarillo y más de 5 en rojo. Cada grupo de composición debe sumar 100 %.</p></details>
<p>Presupuesto y Compensación conservan su aprobación independiente. Los escenarios de simulación no cuentan como metas.</p>
</section>
<section data-box18="history" hidden>
<?php $stampReview18=Registry18::stamp($rows18);
$review18=$pilotBoard['approval18'][$year][$line][$month18]??[];
$done18=($review18['hash']??'')===$stampReview18;
$events18=array_filter(array_reverse($pilotBoard['history18']??[]),static fn($event)=>in_array($event['line'],[$line,'ambas'],true)&&(!$event['year']||$event['year']==$year));
?>
<h3>Revisión de <?= $sales?'ventas':'arriendos' ?> · <?= sprintf('%02d/%04d',$month18,$year) ?></h3>
<p class="light18"><?= $done18?'Revisión aprobada · versión '.(int)$review18['version'].' · usuario '.(int)$review18['actor'].' · '.$h($review18['updated']):($review18?'Cambió la configuración. Se requiere otra revisión.':'Pendiente de revisión por Gerencia.') ?></p>
<p>La aprobación deja constancia de la revisión del mes y la operación. No modifica Presupuesto, Compensaciones, metas pendientes ni permisos de envío. Los cambios compartidos se muestran en ambas operaciones.</p>
<?php if($can18&&!$done18): ?><form method="post" action="<?= $h($path18($line)) ?>">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="stamp18" value="<?= $stampReview18 ?>">
<button type="submit" class="btn" name="block18" value="approve">Aprobar revisión del mes</button></form><?php endif ?>
<h3>Cambios a partir de la activación del historial</h3>
<?php if(!$events18): ?><p>No hay cambios registrados para esta operación y año. Se conservan los valores anteriores sin reconstruir aprobaciones.</p>
<?php else: ?><div class="scroll"><table style="width:100%"><thead><tr><th>Fecha</th><th>Configuración</th><th>Usuario</th><th>Versión</th><th>Cambio</th></tr></thead><tbody>
<?php foreach($events18 as $e18):
$keyLog18=$e18['key'];$pathLog18=$e18['path'];
if($keyLog18==='discardGoal')$pathLog18=\App\Services\PortalReview::MEDIA[(int)$pathLog18]??$pathLog18;
if($keyLog18==='approval18')$pathLog18='mes '.$pathLog18;
if($keyLog18==='programs16'){[$idLog18,$moLog18]=explode(' ',$pathLog18);$pathLog18=(\App\Services\Programs16::LIST[$idLog18][1]??$idLog18).' · mes '.$moLog18;}
?>
<tr><td><?= $h($e18['at']) ?></td><td><?= $h(Registry18::SOURCES[$keyLog18].' '.$pathLog18.' · '.$e18['line']) ?></td><td><?= (int)$e18['actor'] ?></td><td><?= (int)$e18['version']?:'—' ?></td>
<td style="overflow-wrap:anywhere"><?php if($keyLog18==='approval18'): ?>Aprobación de revisión<?php else: ?>
<details><summary>Antes y después</summary><?php foreach(['from'=>'Anterior','to'=>'Nuevo'] as $side18=>$labelLog18): ?><b><?= $labelLog18 ?></b>
<p><?= $e18[$side18]?$h(json_encode($e18[$side18],JSON_UNESCAPED_UNICODE)):'Sin ajuste guardado' ?></p><?php endforeach ?></details><?php endif ?></td></tr>
<?php endforeach ?></tbody></table></div><?php endif ?>
</section>
<?php foreach(['lights','alerts','weekly'] as $type18): ?>
<section data-box18="<?= $type18 ?>" hidden>
<button type="button" class="btn" data-show18="<?= $type18==='weekly'?'weights':'limits' ?>">Volver al listado</button>
<form method="post" action="<?= $h($path18($line)) ?>">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="block18" value="<?= $type18 ?>">
<fieldset style="border:0;padding:0" <?= $can18?'':'disabled' ?>>
<?php if($type18==='lights'): ?>
<h3>Cumplimiento de metas · <?= $sales?'Ventas':'Arriendos' ?> · <?= $year ?></h3>
<p>El mismo umbral se usa en el presupuesto de 1.4.1, la valoración de 1.5, los programas de 1.6 y sus resúmenes en los demás módulos. Se aplica a los meses de esta vigencia, incluidos los ya evaluados. No cambia las metas ni los puntos de Compensación. Los descartes del 1.7 tienen su propio criterio.</p>
<input type="hidden" name="fields18[version]" value="<?= (int)$light18['version'] ?>">
<label>Amarillo desde este porcentaje de cumplimiento<input id="amber18" type="number" name="fields18[amber]" required min="1" max="99" value="<?= (int)$light18['amber'] ?>"></label>
<p class="light18" id="hint18"></p>
<h4>Auditoría de Supervisión · Metas mensuales de la operación</h4>
<p>Exija revisión completa de las visitas y los casos sin soporte. Use la muestra para comprobar el resto. Estas metas se aplican a todos los meses del año elegido.</p>
<?php foreach(\App\Services\SupervisionGoals17::RULES as $key17=>[$default17,$title17,$help17]): ?>
<label style="display:block;margin-bottom:12px"><?= $h($title17) ?> · <?= $key17==='hoursAudit'?'Máximo en horas hábiles':'Mínimo (%)' ?>
<input type="number" required min="1" max="<?= $key17==='hoursAudit'?720:100 ?>" name="fields18[<?= $key17 ?>]" value="<?= (int)$light18[$key17] ?>"><br><small><?= $h($help17) ?></small></label>
<?php endforeach ?>
<h4>Consultores · Calidad de los descartes auditados</h4>
<label>Peso simulado del incentivo variable (%) <input type="number" name="fields18[auditWeight]" required min="0" max="100" value="<?= (int)$light18['auditWeight'] ?>"></label>
<p>Propuesta de prueba del 5 %. Con 9 casos favorables y 1 falla confirmada se conservaría 99,5 % del incentivo. Para elegir el peso, revise la muestra y evite penalizar el mismo caso en otra variable. No modifica pagos.</p>
<h4>1.7 y 2.1.5 · Descartes por consultor · Todos los medios</h4>
<label>Descartes justificados · Mínimo mensual (%)<input name="fields18[justified17]" type="number" min="1" max="100" required value="<?= (int)$light18['justified17'] ?>"></label>
<label>Solicitudes de visita descartadas sin revisión de Supervisión · Máximo mensual (%)<input name="fields18[unreviewed17]" type="number" min="0" max="100" required value="<?= (int)$light18['unreviewed17'] ?>"></label>
<p>Exija causa y soporte en cada descarte y revisión documentada antes de descartar una visita. Los porcentajes se calculan sobre los descartes evaluables y sobre las visitas descartadas, respectivamente. Sin visitas descartadas se muestra «Sin base». Estos controles de todos los medios se distinguen del desglose por portal.</p>
<label>2.1.5 · Gestión de solicitudes pendientes de confirmación · Mínimo mensual (%)
<input type="number" required name="fields18[follow21]" min="1" max="100" value="<?= (int)$light18['follow21'] ?>"></label>
<label>2.1.5 · Conversaciones efectivas sobre intentos (%)
<input type="number" required name="fields18[talk21]" min="1" max="100" value="<?= (int)$light18['talk21'] ?>"></label>
<label>2.1.5 · Presupuestos confirmados sobre conversaciones (%)
<input type="number" required name="fields18[budget21]" min="1" max="100" value="<?= (int)$light18['budget21'] ?>"></label>
<p>Metas piloto por línea. Proponemos que 7 de cada 10 solicitudes con intento tengan respuesta efectiva y que en 9 de cada 10 conversaciones se documente el presupuesto. El cliente puede aplazar su decisión. Revise estos dos porcentajes después de tres meses con registros completos. Cada solicitud cuenta una vez en cada etapa.</p>
<p>La meta inicial del 100 % busca que cada solicitud por confirmar reciba atención humana. Divida las solicitudes con intento documentado en el mes entre el total por confirmar y multiplique por 100. El cliente puede no responder. Supervisión ve cada caso sin soporte, incluso si se alcanza la meta.</p>
<?php elseif($type18==='alerts'): ?>
<h3>Alertas de promoción · Todo el equipo y ambas operaciones</h3>
<p>Estos límites activan revisiones. La gestión de visita se exige desde la primera cotización. El umbral de alerta agrupa casos para supervisión. Los plazos compartidos se aplican en la próxima revisión del inventario.</p>
<input type="hidden" name="stamp18" value="<?= Goals18::stamp($pilotBoard['rules']) ?>">
<div class="cards18"><?php foreach(PromotionWatch::RULES as $k18=>[$label18]): ?>
<label><?= $h($label18.' · '.(Goals18::SIGNS[$k18]??'Plazo')) ?><input name="fields18[<?= $k18 ?>]" required type="number" min="1" max="<?= $k18==='period'?180:730 ?>" value="<?= (int)$pilotBoard['rules'][$k18] ?>"></label>
<?php endforeach ?></div>
<p>La revisión debe ocurrir antes del acuerdo de plan. Los días sin consultas y la ventana de búsquedas deben caber en el período del informe. Las búsquedas sin estudio no pueden superar el límite de búsquedas sin cierre.</p>
<?php else: ?>
<h3>4.7 Prioridades semanales · <?= $sales?'Ventas':'Arriendos' ?></h3>
<p>Los cambios afectan a todo el equipo para esta operación y todos los períodos. Un cupo de cero pausa la selección. Los pesos suman 100 %. Cuando falta evidencia, el cálculo divide por el peso disponible.</p>
<input type="hidden" name="fields18[version]" value="<?= (int)$weekly18['version'] ?>">
<label>Perfiles por semana<input type="number" required min="0" name="fields18[capacity]" value="<?= (int)$weekly18['capacity'] ?>"></label>
<div class="cards18"><?php foreach(Goals18::WEIGHTS as $k18=>$label18): ?>
<label><?= $h($label18) ?> (%)<input data-weight18 type="number" required min="0" max="100" step="0.01" name="fields18[<?= $k18 ?>]" value="<?= (float)$weekly18['weights'][$k18] ?>"></label>
<?php endforeach ?></div><p role="status" id="sum18"></p>
<?php endif ?>
<?php if($can18): ?><button class="btn" type="submit">Guardar · <?= $sections18[$type18] ?></button> <button type="reset" class="btn">Deshacer</button><?php endif ?>
</fieldset></form></section>
<?php endforeach ?>
<?php if(!$can18): ?><p>Solo Gerencia puede guardar los parámetros.</p><?php endif ?>
<script>
(()=>{
const root=document.getElementById('config18'),id=k=>root.querySelector('#'+k)
const values18=<?= json_encode($editRows18,JSON_HEX_TAG|JSON_THROW_ON_ERROR) ?>,
 guides18=<?= json_encode(array_map([GoalEditor18::class,'guide'],$editRows18),JSON_HEX_TAG|JSON_THROW_ON_ERROR) ?>,
 sets18=<?= json_encode($sets18,JSON_HEX_TAG|JSON_THROW_ON_ERROR) ?>,
 canEdit18=<?= json_encode($can18) ?>, context18=<?= json_encode(($sales?'Ventas':'Arriendos').' · '.$year) ?>;
<?php require __DIR__.'/editor18.js' ?>
let category='commercial'
function show(k){
 closeEditor18(false)
 category=({weekly:'weights',alerts:'limits',lights:'limits',approve:'history'})[k]||k
 const box=['weekly','alerts','lights'].includes(k)?k:category==='history'?'history':'list'
 root.querySelectorAll('[data-box18]').forEach(x=>x.hidden=x.dataset.box18!==box)
 root.querySelectorAll('[data-note18]').forEach(x=>x.hidden=x.dataset.note18!==category)
 root.querySelectorAll('nav [data-show18]').forEach(x=>x.setAttribute('aria-pressed',String(x.dataset.show18===category)))
 root.querySelectorAll('nav a').forEach(x=>{let u=new URL(x.href);u.searchParams.set('block18',category);x.href=u})
 q.value=group.value=sign.value='';filter()
}
root.querySelectorAll('[data-show18]').forEach(b=>b.onclick=()=>{show(b.dataset.show18);root.scrollIntoView()})

const norm=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim()
const q=id('search18'),group=id('group18'),sign=id('sign18')
function filter(){
 const term=norm(q.value),num=term.match(/^(\d+(?:[,.]\d+)?)\s*(%)?$/)
 let n=0
 for(const tr of id('body18').rows){
  const d=tr.dataset,found=num?d.number!==''&&Number(d.number)===Number(num[1].replace(',','.'))&&(!num[2]||d.unit.includes('%')||tr.cells[1].textContent.includes('(%)')):norm(tr.textContent).includes(term)
  tr.hidden=(!term&&!group.value&&!sign.value&&d.category!==category)||!found||!!group.value&&group.value!==tr.cells[0].textContent||!!sign.value&&sign.value!==d.sign
  if(!tr.hidden)n++
 }
 id('count18').textContent=(term||group.value||sign.value?'Todas las secciones · ':'Esta sección · ')+n+(n===1?' indicador visible · ':' indicadores visibles · ')+id('body18').rows.length+' en esta operación'
}
q.oninput=group.onchange=sign.onchange=()=>{closeEditor18(false);filter()}
id('clear18').onclick=()=>{closeEditor18(false);q.value=group.value=sign.value='';filter()}
show(<?= json_encode(array_key_exists($block18,$tabs18+$sections18+['approve'=>''])?$block18:'commercial') ?>)
restore18()
function refresh(){
 const a=id('amber18').value
 id('hint18').textContent='Rojo por debajo de '+a+' % · Amarillo desde '+a+' % y por debajo del 100 % · Verde desde el 100 % · Gris sin base evaluable.'
 const weights=[...root.querySelectorAll('[data-weight18]')],sum=weights.reduce((s,x)=>s+Math.round(100*x.value),0)
 id('sum18').textContent='Total de pesos · '+sum/100+' %'+(sum===10000?'':' · Ajuste a 100 %')
 weights[0].setCustomValidity(sum===10000?'':'Los pesos deben sumar 100 %')
}
root.addEventListener('input',refresh);root.addEventListener('reset',()=>setTimeout(refresh));refresh()
})()
</script>
<?php endif ?>
</div>
