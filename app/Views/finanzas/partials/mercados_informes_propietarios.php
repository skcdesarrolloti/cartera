<?php $ownerToday=(new DateTimeImmutable('today',new DateTimeZone('America/Bogota')))->format('Y-m-d'); ?>
<style>
#acciones-mercadeo .owner-tabs{display:flex;flex-wrap:wrap;gap:6px;border-bottom:1px solid #ccddea;padding-bottom:12px;margin-bottom:16px}
#acciones-mercadeo .owner-tabs :is(button,a){background:#eaf2f8;color:#17456a;border:none;border-radius:7px;padding:10px 15px;font:inherit;cursor:pointer;text-decoration:none}
#acciones-mercadeo .owner-tabs [aria-pressed=true]{background:#00746a;color:white}
#owner-report [hidden],#owner-report[hidden],#action-strategies[hidden]{display:none!important}
#owner-report :is(input,select,textarea){width:100%;min-width:0;padding:9px;border:1px solid #b1c8da;border-radius:6px;font:inherit;box-sizing:border-box}
#owner-report .fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(190px,100%),1fr));gap:12px;margin:12px 0}
#owner-report button,#owner-report a.download{cursor:pointer;border:0;border-radius:7px;background:#155d95;color:white;padding:10px 14px;font:inherit;text-decoration:none}
#owner-report .unit{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;border-bottom:1px solid #dfe8f0;padding:10px 0}
#owner-report form,#owner-report details{padding:14px;border:1px solid #d5e4ee;border-radius:10px;margin:14px 0}
#owner-report summary{cursor:pointer;font-weight:600}
#owner-report .assignment-alert{background:#fff1f1;border-left:4px solid #b42318;padding-left:10px;color:#991b1b}
#owner-report .assignment-alert small,#owner-report #owner-assignment.assignment-alert{color:#991b1b;font-weight:700}
#owner-report input[type=checkbox]{width:auto}
#owner-report iframe{width:100%;border:none;height:75vh;margin-top:16px}
#owner-report .download{display:inline-block;background:#006e63!important}
</style>
<div id="owner-report" hidden data-csrf="<?= $h($csrf??'') ?>" data-day="<?= $ownerToday ?>">
<h3>Informes a propietarios · Por vencer y vencidos</h3>
<div data-report-market="promocion"></div>
<p>Consulta del día · <?= $ownerToday ?> · Todas las modalidades. El período de estrategias se conserva al volver. No se envían mensajes ni se modifican inmuebles.</p>
<p><b>Revisión obligatoria de Mercadeo.</b> Comprueba los datos y aprueba el informe en el Panel Comercial antes del envío. Solo ese panel puede contactar al propietario y programar la revisión a los 15 días.</p>
<p><a class="download" href="https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php?tab=inmuebles&amp;property_subtab=avisos_propietario">Abrir Avisos a propietarios en Comercial</a></p>
<details><summary>¿Cómo pasar de la promoción a una ficha actualizada?</summary>
<p>Compruebe el código, el período, los portales y la actividad. Una métrica sin confirmar no equivale a cero. En Comercial, los próximos a vencer pasan a «Por aprobar». Para los vencidos, consulte «Sin avisar», revise el informe y solicite aprobación si corresponde.</p>
<p>Revise si el panel sigue en prueba y si el contacto está autorizado. Use únicamente Comercial para enviar y gestionar la respuesta. No reenvíe el PDF por otro medio. Si falta respuesta, consulte «Por llamar». Verifique en 3.1.3 que se recuperó la cotización antes de contarla.</p></details>
<button type="button" id="owner-new">Preparar por código</button>
<p role="status" id="owner-status"></p>
<details id="owner-import"><summary>Usar el listado de Actualizaciones del equipo</summary>
<p>Copia las filas de En alerta o Vencidos del Dashboard de hoy, con código, gestión, estado y días. Pega aquí el listado. Solo se toman el código, la modalidad y los plazos. Los datos se borran al recargar.</p>
<textarea id="owner-paste" aria-label="Listado del Dashboard" rows="3"></textarea>
<button type="button" id="owner-add">Incorporar al listado temporal</button></details>
<?php if(!empty($manager)):?>
<details id="owner-batch-panel"><summary>Administrar corte compartido del Dashboard</summary>
<p>Solo para Gerencia. Carga completa de fichas verificadas de hoy, sin contactos. El nuevo corte sustituye el listado provisional anterior para Mercadeo. Conserva los registros de gestión.</p>
<textarea id="owner-batch" aria-label="Corte de inmuebles sin contactos" rows="2" placeholder='{"day":"<?= $ownerToday ?>","rows":[…]}'></textarea>
<button type="button" id="owner-save">Guardar corte compartido</button><span id="owner-saved" role="status"></span></details>
<?php endif ?>
<div id="owner-list" hidden><div class="fields">
<input id="owner-find" type="search" aria-label="Buscar por código o barrio" placeholder="Código o barrio">
<select id="owner-due" aria-label="Vigencia"><option value="">Todos los plazos</option><option>Por vencer</option><option>Vencido</option></select>
<select id="owner-advisor" aria-label="Consultor asignado"><option value="">Todos los consultores</option></select>
<select id="owner-mode" aria-label="Modalidad"><option value="">Todas las modalidades</option><option value="arriendo">Arriendo</option><option value="venta">Venta</option><option value="mixta">Mixta</option></select></div>
<strong id="owner-total"></strong><div id="owner-rows"></div><button type="button" id="owner-more">Ver más</button></div>
<form id="owner-form" method="post" hidden>
<h3 id="owner-title">Revisar ficha</h3>
<input type="hidden" name="llamadas"><p id="owner-assignment"></p><input type="hidden" name="historyDay">
<p>Los registros de llamadas pueden corresponder a una misma persona. Las cotizaciones de mantenimiento se excluyen. Contrasta los datos con el Dashboard. Deja en blanco lo que no esté confirmado. Un cero indica que verificaste que no hubo actividad.</p>
<div class="fields">
<label>Código web<input name="code" inputmode="numeric" pattern="[0-9]{1,12}" required></label>
<label>Modalidad<select name="mode"><option value="arriendo">Arriendo</option><option value="venta">Venta</option><option value="mixta">Mixta</option></select></label>
<label>Tipo de inmueble<input name="tipo" maxlength="40" required></label>
<label>Barrio<input name="barrio" maxlength="40" required></label>
<label>Canon mensual COP<input name="canon" type="number" min="1"></label>
<label>Precio de venta COP<input name="venta" type="number" min="1"></label>
<label>Área en m²<input name="area" type="number" step="0.01" min="1"></label>
<label>Habitaciones<input name="habitaciones" type="number" min="0"></label>
<label>Baños<input name="banos" type="number" min="0"></label>
<label>Fecha de referencia<select name="base"><option value="actualizacion">Actualización</option><option value="publicacion">Publicación sin actualizar</option></select></label>
<label>Fecha de la tarjeta<input type="date" name="last" max="<?= $ownerToday ?>"></label>
<label>Vence la revisión<input type="date" name="due" required></label>
<label>Actividad desde<input type="date" name="desde" required max="<?= $ownerToday ?>"></label>
<label>Web de SKC<select name="web"><option value="">Por verificar</option><option value="si">Publicado</option></select></label>
<?php foreach(\App\Services\OwnerReport::METRICS as $k=>$labelMetric): if($k==="llamadas")continue; ?>
<label><?= $h($labelMetric) ?><input type="number" min="0" max="999999" name="<?= $k ?>" placeholder="Sin dato"></label>
<?php endforeach ?>
</div>
<label><input type="checkbox" name="check" value="1" required> Verifiqué el código, la vigencia y los datos con la ficha e historial del inmueble.</label>
<p><button type="submit">Generar vista previa del PDF</button> <button id="owner-close" type="button">Volver al listado</button></p>
<p role="alert" id="owner-error"></p>
</form>
<div hidden id="owner-result"><h3 id="owner-caption"></h3>
<p>Comprueba la identidad del propietario y su autorización antes de compartir el archivo.</p>
<form method="post" id="owner-download"><button type="submit" class="download">Descargar PDF</button></form>
<iframe id="owner-page" title="Vista previa del informe gráfico"></iframe></div>
</div>
<script>
<?php require __DIR__.'/owner_report.js'; ?>
</script>
