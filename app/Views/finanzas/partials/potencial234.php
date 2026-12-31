<div id="pivot23-recuperacion" hidden>
<h3>¿Qué búsquedas conviene retomar? · <?= $sales?'Ventas':'Arriendos' ?> · <?= $h($range) ?> <?= (int)$year ?></h3>
<?php if(!$counts['pendiente']): ?>
<p>Sin pérdidas pendientes de aclaración en este corte.</p>
<?php elseif(empty($can232)): ?>
<p>El detalle requiere acceso autorizado al historial y datos de tareas del 2.3.2.4.</p>
<?php elseif(count($records232)!==$counts['pendiente']): ?>
<p class="warn">El detalle aún no coincide con las pérdidas sin causa clara. Revise el 2.3.2.4.</p>
<?php else: ?>
<p>De <?= (int)$lost ?> pérdidas, <?= count($records232) ?> requieren aclaración. Priorice la visita registrada y luego la cotización. Dentro de cada grupo revise primero las tareas más recientes.</p>
<div id="cards234" class="cards23"></div>
<div class="axes23" id="filters234" data-end="<?= (int)$year*12+(int)($m?:$cut) ?>">
<label>Prioridad y gestión<select id="stage234"><option value="">Todas</option></select></label>
<label>Antigüedad al corte<select id="age234"><option value="">Todas</option></select></label>
<label>Consultor<select id="staff234"></select></label>
<label>Barrio o alternativas<select id="area234"></select></label>
<label>Tipo<select id="type234"></select></label>
<label>Medio<select id="channel234"></select></label>
<button type="button" class="btn" id="clear234">Limpiar</button>
</div>
<div class="axes23"><span id="status234" role="status"></span>
<a href="?view=markets&amp;focus=review&amp;config18=1&amp;block18=program&amp;year=<?= max(2027,(int)$year) ?>&amp;month=1&amp;line=<?= $line ?>#config18">Metas en 1.8.2</a>
<a href="?view=markets&amp;focus=demand&amp;trend=1&amp;actions=recovery&amp;line=<?= $line ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>#acciones-mercadeo">Ir a Acciones de Mercadeo</a></div>
<?php if(isset($snapshot234)): ?>
<form id="transfer234" method="post" class="axes23" action="?view=markets&amp;focus=demand&amp;line=<?= $line ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
<input type="hidden" name="snapshot234" value="<?= $h($snapshot234) ?>">
<input type="hidden" name="line234" value="<?= $line ?>">
<input type="hidden" name="op234" value="transfer">
<input type="hidden" name="selected234" id="selected234">
<button class="btn" type="button" id="all234">Seleccionar resultados filtrados</button>
<button class="btn" type="button" id="reset234">Quitar selección</button>
<button class="btn active" type="submit" disabled id="send234">Trasladar a Acciones de Mercadeo</button>
<span role="status" id="summary234"></span>
</form>
<small>Marque un cruce completo o abra Ver historial para elegir casos individuales. La selección se conserva al filtrar. El traslado prepara un borrador compartido de <?= $sales?'ventas':'arriendos' ?> sin enviar mensajes.</small>
<?php endif ?>
<div id="history234" hidden>
<button type="button" class="btn" id="close234">Volver a los cruces</button>
<h4 id="title234"></h4>
<p>Abra cada tarea en Comercial para verificar qué se ofreció, la asistencia, el motivo y si ya hubo cierre. Confirme vigencia, permiso de contacto y responsable actual. Si se retiró, solicite reasignación a Supervisión.</p>
<div class="scroll23"><table><thead><tr><th>Tareas en Comercial</th><th>Última tarea</th><th>Gestión</th><th>Fuente del motivo</th><?php if(isset($snapshot234)): ?><th>Selección</th><?php endif ?></tr></thead><tbody id="tasks234"></tbody></table></div>
</div>
<div class="scroll23" id="list234"><table><thead><tr><th>Prioridad · gestión</th><th>Antigüedad</th><th>Consultor</th><th>Barrio o alternativas</th><th>Tipo</th><th>Medio</th><th>Última tarea</th><th>Búsquedas</th><?php if(isset($snapshot234)): ?><th>Selección</th><?php endif ?></tr></thead><tbody id="cross234"></tbody></table></div>
<p><b>Academia AIIM.</b> La antigüedad se mide desde el mes de creación de la última tarea hasta el corte seleccionado. Cada búsqueda cuenta una vez. Consultor y medio corresponden a esa tarea. Barrio y tipo pueden ser aproximados. Las alternativas se conservan juntas. Una visita indica interés anterior, sin garantizar recuperación. Si falta la visita, revise la gestión con Supervisión.</p>
<?php endif ?>
</div>
