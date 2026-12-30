<?php
$relTitles=[1=>'Generalidades y propuesta de valor','Clientes y aliados','Calidad y autorizaciones','Segmentación inteligente','Beneficios por actor','Ciclo de vida','Automatización del relacionamiento','Informes personalizados','Referidos y oportunidades','Experiencia y satisfacción','Retención y reactivación','Resultados del relacionamiento'];
$relPath=static fn($options,$hash)=>'?'.http_build_query($options+['view'=>'markets','year'=>$year,'month'=>$m,'line'=>$line]).'#'.$hash;
?>
<section id="relacionamiento">
<style>
#relacionamiento [hidden]{display:none!important}
#relacionamiento .relNav{display:flex;flex-wrap:wrap;gap:6px;margin:12px 0}
#relacionamiento .relNav :is(a,button){font:inherit;font-size:14px;font-weight:600;border:1px solid #c2d9e6;border-radius:8px;color:#174465;background:#fff;text-decoration:none;padding:10px;cursor:pointer}
#relacionamiento .relNav [aria-pressed=true]{background:#006d66;color:white}
#relacionamiento .relNote{background:#edf7f6;padding:14px;border-left:4px solid #00776d;margin:12px 0;line-height:1.55}
#relacionamiento .pending{color:#874400}
#relacionamiento .scroll{max-height:55vh}
</style>
<h2>5. Relacionamiento y fidelización</h2>
<strong>Construimos confianza, protegemos su patrimonio</strong>
<nav class="relNav" aria-label="Línea de relacionamiento">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $key5=>$name5): ?>
<a data-line5 href="<?= $h($relPath(['focus'=>'relaciones','line'=>$key5],'relacionamiento')) ?>" aria-pressed="<?= $line===$key5?'true':'false' ?>"><?= $name5 ?></a>
<?php endforeach ?>
</nav>
<nav class="relNav" aria-label="Etapas de relacionamiento">
<?php foreach([1=>'5.1–5.4 · Conocer al cliente',5=>'5.5–5.8 · Acompañar',9=>'5.9–5.12 · Fidelizar y medir'] as $i5=>$group5): ?>
<button type="button" data-group5="<?= $i5 ?>"><?= $group5 ?></button>
<?php endforeach ?>
</nav>
<nav class="relNav" aria-label="Componentes de relacionamiento">
<?php foreach($relTitles as $i5=>$title5): ?>
<button type="button" data-rel5="<?= $i5 ?>">5.<?= $i5 ?> <?= $title5 ?></button>
<?php endforeach ?>
</nav>
<div data-info5="1" class="relNote"><b>¿Qué valor recibe la persona antes de pedirle una recomendación?</b>
<p>Identifique qué necesita, qué relación tiene con SuCasa y qué podemos resolverle. A un propietario le sirve conocer el resultado de su promoción. A un arrendatario, recibir ayuda durante su mudanza y una respuesta a sus solicitudes.</p>
<p>Elija el actor en 5.2, compruebe permisos en 5.3 y prepare el segmento en 5.4. Ofrezca únicamente beneficios vigentes. Registre la respuesta en Comercial y mida si la relación continúa.</p></div>
<div data-info5="3"><a href="<?= $h($relPath(['focus'=>'demand','trend'=>1,'actions'=>'club','year'=>2027,'month'=>0],'acciones-mercadeo')) ?>">Abrir campaña de actualización del Club PPH en Acciones de Mercadeo</a></div>
<div data-info5="4" id="need5" class="relNote" hidden></div>
<div data-info5="6"><h3>¿En qué momento acompañamos al cliente?</h3>
<table><thead><tr><th>Etapa</th><th>Qué necesita</th><th>Cómo comprobarlo</th></tr></thead><tbody>
<tr><td>Ingreso</td><td>Conocer su responsable, los canales y el siguiente paso.</td><td>Verificar datos y preferencias en Comercial.</td></tr>
<tr><td>Durante el servicio</td><td>Entender avances y resolver dificultades.</td><td>Revisar informes, solicitudes abiertas y acuerdos.</td></tr>
<tr><td>Renovación o retiro</td><td>Decidir con información actualizada.</td><td>Registrar continuidad, cambios o motivo de retiro.</td></tr>
<tr><td>Después del servicio</td><td>Recibir apoyo si aparece otra necesidad.</td><td>Confirmar interés y permiso antes de reactivar.</td></tr></tbody></table>
<p class="pending">Pendiente la historia unificada por persona y contrato.</p></div>
<div data-info5="7"><h3>¿Qué seguimiento necesita cada propietario?</h3>
<details><summary>Recuperación de retiros del 1.4 · Protocolo propuesto, envíos inactivos</summary>
<p>Mercadeo revisa en 5.11 los desistimientos con causa corregible. Validar en 5.3 titular, canal, finalidad y permiso vigente. Ante veto, baja, negativa, contrato, venta, ocupación, nueva publicación o datos dudosos, suspender el contacto.</p>
<p>Programar tareas internas desde el último retiro. A 30 días, comprobar interés y disponibilidad. A 60, preparar comparables del 3.4 y demanda del 3.2. A 90, proponer la reactivación si existe interés. A 180, revisar únicamente si hay una fecha acordada. No acumular avisos vencidos.</p>
<p>El Dashboard Comercial centraliza una gestión por propietario y agrupa fichas mixtas. Detener al responder, reasignar a Comercial y medir en 5.12 autorizaciones, publicaciones cotizables y cierres propios. La falta de respuesta no renueva el permiso.</p></details>
<p>Revise vencimientos, última respuesta y próxima actuación. Antes de repetir un aviso compruebe si el inmueble se retiró, se arrendó o se vendió. Derive al responsable los cambios y los casos sin respuesta.</p>
<nav class="relNav"><a href="<?= $h($relPath(['focus'=>'demand','trend'=>1],'acciones315')) ?>">Calendario de comunicación</a>
<a href="<?= $h($relPath(['focus'=>'promotion'],'')) ?>">Revisión diaria</a></nav>
<p>El Dashboard Comercial conserva los envíos. Pendiente validar con Ingeniería el historial de avisos, respuestas, bajas y acuerdos antes de automatizar.</p></div>
<div data-info5="8"><p>Revise el PDF de promoción antes de compartirlo desde Comercial. La valoración orientativa y el informe de rentabilidad siguen en planificación.</p></div>
<div data-info5="9"><p>Identifique el origen y facilite una presentación voluntaria. Pida al aliado que comparta la invitación para que el interesado decida si quiere contactar a SuCasa.</p></div>
<div data-info5="10"><h3>¿Quedó resuelta la necesidad?</h3>
<p>Consulte las encuestas de calidad en Actividades comerciales del Dashboard Comercial. Ante una inconformidad, asigne responsable y fecha, confirme la solución con el cliente y posponga la solicitud de referidos.</p>
<p class="pending">Pendiente integrar encuestas, motivos, tiempos de solución y confirmación del cliente.</p></div>
<div data-info5="11"><h3>¿A quién conviene volver a acompañar?</h3>
<p>Distinga renovaciones próximas, antiguos clientes con una nueva necesidad y retiros con causas corregibles. Revise el motivo, la última gestión y las restricciones antes de proponer un beneficio.</p>
<nav class="relNav"><button type="button" data-next5="3">Comprobar permisos</button><button type="button" data-next5="4">Preparar segmento</button><button type="button" data-next5="5">Consultar beneficios</button></nav>
<p class="pending">Pendiente validar renovaciones y retiros por cliente único.</p></div>
<div data-info5="12"><p>Revise la cobertura antes de interpretar resultados. Para medir fidelización se necesitan renovaciones sobre contratos elegibles y captaciones vinculadas a referidos únicos. Estas métricas siguen pendientes de trazabilidad.</p>
<a href="<?= $h($relPath(['focus'=>'review','scope'=>$line,'year'=>max(2027,$year)],'kpi-club')) ?>">Consultar los KPI de actualización en Mercadeo</a></div>
<?php require __DIR__.'/mercados_red.php'; ?>
<div id="benefit-plan" hidden><?php require __DIR__.'/mercados_beneficios.php'; ?></div>
<?php require __DIR__.'/mercados_informes_propietarios.php'; ?>
<script>
<?php require __DIR__.'/relaciones5.js'; ?>
</script>
</section>
