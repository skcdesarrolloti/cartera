<details id="acciones315" style="scroll-margin-top:var(--bar-height,180px)">
<summary>3.1.5 · Calendario de comunicación con propietarios · 3.2.2 Prevención · <?= $sales?'Ventas':'Arriendos' ?> · <?= (int)$year313 ?></summary>
<p><strong>Objetivo.</strong> Mantener la oferta vigente y acordar con el propietario qué mejorar antes de que su inmueble deje de estar disponible para cotizar.</p>
<nav><?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op315=>$label315): ?>
<a class="btn <?= $line===$op315?'active':'' ?>" href="<?= $h($link313('demand',$op315,'acciones315')) ?>"><?= $label315 ?></a>
<?php endforeach ?></nav>
<p>Mercadeo revisa cada día los plazos desde el inicio de la publicación vigente. Si falta la fecha, confírmela en Comercial. En cada contacto registre respuesta, disponibilidad, condiciones y próxima revisión. El consultor atiende las negociaciones y los casos sin resolver.</p>
<div class="scroll"><table><thead><tr><th>Momento</th><th>Qué comunica Mercadeo</th><th>Acuerdo que debe quedar registrado</th></tr></thead>
<tbody>
<tr><td>30 días</td><td class="wrap">Primer informe de exposición, portales, consultas y cotizaciones disponibles.</td><td class="wrap">Confirmar datos, disponibilidad y canal autorizado.</td></tr>
<tr><td>60 días</td><td class="wrap">Contrastar visitas e interés con el informe anterior. Revisar fotos, descripción y visibilidad.</td><td class="wrap">Acordar qué cambiar en la publicación y cuándo comprobarlo.</td></tr>
<tr><td>90 días</td><td class="wrap">Revisar <?= $sales?'precio de venta y condiciones de pago':'canon, administración y condiciones de arriendo' ?> con inmuebles comparables del 3.1.4.</td><td class="wrap">Documentar si mantiene o modifica las condiciones. Todo ajuste requiere autorización.</td></tr>
<tr><td>150 días</td><td class="wrap">Presentar un plan de recuperación según consultas, cotizaciones, visitas y obstáculos.</td><td class="wrap">Definir intervención, responsable y fecha para medir el resultado.</td></tr>
<tr><td>180 días</td><td class="wrap">Revisar continuidad, ajustes o retiro. Desde el día 181 consultar también el diagnóstico del 3.1.5.</td><td class="wrap">Registrar decisión y siguiente control. El silencio nunca autoriza retirar.</td></tr>
<tr><td>Antes de vencer</td><td class="wrap">Usar la alerta vigente del 3.1.3 en cualquier etapa. Solicitar confirmación antes del plazo de Comercial.</td><td class="wrap">Comprobar nueva validación y habilitación. Escalar al consultor si no responde.</td></tr>
</tbody></table></div>
<p><strong>Una sola comunicación.</strong> Agrupe los hitos coincidentes y ambas modalidades de un mixto. Revise el historial antes de contactar. Respete permisos y bajas. Detenga la gestión al retirar o cerrar la oferta correspondiente. Financiera prepara el informe y solo Comercial gestiona el envío autorizado. Este calendario es una guía operativa sin envíos automáticos.</p>
<a href="<?= $h(str_replace('#acciones-mercadeo','&actions=reports#acciones-mercadeo',$link313('demand',$line,'acciones-mercadeo'))) ?>">Informes a propietarios · PDF</a> ·
<a href="<?= $h($link313('review',$line,'kpi313')) ?>">Metas de comunicación</a> ·
<a href="<?= $h(str_replace('#inventario','&tab31=5#inventario',$link313('inventory',$line,'inventario'))) ?>">Consultar antigüedad y rotación</a>
<?php $rules322=($pilotBoard['rules']??[])+\App\Services\PromotionWatch::rules(); ?>
<h4 id="acciones322" style="scroll-margin-top:var(--bar-height,180px)">3.2.2 · Controles preventivos · <?= $sales?'Ventas':'Arriendos' ?> · <?= (int)$year313 ?></h4>
<p>Mercadeo revisa las alertas a diario y documenta la causa comprobada, el soporte y el próximo paso en <?= (int)$rules322['sla'] ?> día(s) desde la detección. Si la venta la hizo un tercero, verifique la fecha y el motivo con el propietario antes de atribuir la pérdida.</p>
<div class="scroll"><table><thead><tr><th>Señal</th><th>Cuándo revisar</th><th>Gestión y responsable</th></tr></thead><tbody>
<?php $triggers322=['exposure'=>'Desde '.$rules322['quiet'].' días en vitrina sin evidencia de portales.','silent'=>'Desde '.$rules322['quiet'].' días en vitrina y actividad confirmada en cero.','interest'=>'Al menos un interesado sin cotización ni visita.','quotes'=>$rules322['quoteLimit'].' o más cotizaciones y ninguna visita.'];
foreach(\App\Services\PromotionWatch::PREVENTION as $k322=>[$label322,,$task322]): ?>
<tr><td><?= $h($label322) ?></td><td class="wrap"><?= $h($triggers322[$k322]) ?></td><td class="wrap"><?= $h($task322) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<p>Se revisan hasta <?= (int)$rules322['period'] ?> días del ciclo vigente. Una fuente incompleta queda por verificar. En mixtos solo se controla la exposición compartida mientras falte el desglose de actividad por línea.</p>
<p><strong>Comunicación con el propietario.</strong> Integre los hallazgos al informe del calendario. Confirme disponibilidad, <?= $sales?'precio y forma de pago':'canon y administración' ?> y horarios. Registre el acuerdo y la fecha de revisión. Compruebe autorización, envíos previos y vigencia antes de contactar desde Comercial. Detenga el contacto si se retira, vende o arrienda.</p>
<nav><a href="<?= $h($link313('promotion',$line,'')) ?>">Abrir revisión diaria y parámetros</a> · <a href="<?= $h($link313('review',$line,'kpi322')) ?>">Metas preventivas del área</a></nav>
</details>
