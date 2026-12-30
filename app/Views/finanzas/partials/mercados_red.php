<?php
$redActors=require dirname(__DIR__,3).'/Services/market_actors.php';
$redTabs=['Generalidades','Actores y segmentos','Cobertura e influencia geográfica','Segmentación y oportunidades','Red de referidos y reactivación','Autorizaciones y protección de datos','Calidad y cobertura'];
?>
<div id="redSKC" data-scope="<?= $h(hash('sha256',serialize([$area??0,$actor??0,$line]))) ?>" data-topic="<?= $sales?'Venta':'Arriendo' ?>">
<style>
#redSKC{line-height:1.5;overflow-wrap:anywhere}
#redSKC nav,#redSKC .flow{display:flex;gap:7px;flex-wrap:wrap;align-items:end;margin:12px 0}
#redSKC [hidden]{display:none!important}
#redSKC button{font-size:14px;padding:9px 12px;background:#edf4f8;color:#113b61;border:1px solid #c5dbe7;border-radius:8px;cursor:pointer}
#redSKC button[aria-pressed=true],#redSKC .primary{background:#006d66;color:white}
#redSKC .box{background:#f1f7fa;padding:15px;border-radius:10px;margin:10px 0}
#redSKC .gridRed{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(230px,100%),1fr));gap:12px}
#redSKC select{display:block;width:100%;min-width:0;max-width:100%;margin-top:5px}
#redSKC label{min-width:0;font-weight:600}
#redSKC .stop{color:#8e2730;background:#fff2ee;padding:12px;border-left:4px solid #b23934}
#redSKC .chips label{display:inline-block;margin:3px 10px 3px 0;font-weight:400}
#redSKC .chips input{width:auto}
#redSKC summary{cursor:pointer;color:#006d66;font-weight:bold}
</style>
<h3>Red de relaciones y oportunidades comerciales · <?= $opTitle ?> · <?= $m?sprintf('%02d / %d',$m,$year):$year ?></h3>
<nav aria-label="Red de relaciones"><?php foreach($redTabs as $iRed=>$nameRed): ?><button type="button" data-red-tab="<?= $iRed ?>" aria-pressed="<?= $iRed?'false':'true' ?>"><?= $nameRed ?></button><?php endforeach ?></nav>
<div data-report-market="red" data-network-source="red"></div>
<div data-report-market="origenes" data-network-source="origenes"></div>
<div data-panel>
<div class="box"><b>¿Quién puede ayudarnos a resolver una necesidad comercial?</b>
<p>Empiece por la necesidad de SKC. Para captar un apartamento en Parque Heredia, distinga a quien busca allí de quien conoce el conjunto o tiene una propiedad. Compruebe el vínculo antes de proponer una campaña.</p>
<b>Cómo interpretar el alcance</b>
<p>Una persona puede llamar varias veces y tener varios roles. Las afiliaciones son de toda la empresa. Las llamadas se muestran por motivo y los casos por origen. Las cifras no se suman.</p>
<details><summary>¿Cómo usar la red de relaciones?</summary>Elija los actores, revise el territorio y prepare un segmento. Consulte las señales de reactivación y valide permisos y cobertura. Las campañas se gestionan en Acciones de Mercadeo. Aquí no se envían mensajes.</details></div>
<div class="gridRed" data-totals></div>
</div>
<div data-panel hidden>
<h3><?= count($redActors) ?> segmentos de Mercadeo</h3>
<p>El origen indica dónde verificar el vínculo. «Nuevo» es la primera alta del período. Las copropiedades se cuentan separadamente de sus representantes. Los conteos únicos por actor esperan el cruce de la API.</p>
<details><summary>¿Cómo distinguir al captador externo?</summary><p>Es el aliado que aporta un inmueble con vínculo comprobado. Un asesor frecuente o un portero puede cumplir también ese rol. Conserve una sola persona con sus roles y una fuente principal por aporte. La afiliación al Club PPH por sí sola no demuestra una captación.</p></details>
<?php $pt(['Actor','Fuente de referencia','Posible colaboración','Evidencia a revisar'],array_map(static fn($i,$r)=>[($i+1).'. '.$r[0],...array_slice($r,1)],array_keys($redActors),$redActors)); ?>
</div>
<div data-panel hidden>
<h3>¿Dónde tenemos presencia a través del Club PPH?</h3>
<p>Afiliaciones del período en ambas líneas. El barrio del aliado orienta la búsqueda. Su cargo, la vigencia de su relación y sus permisos requieren validación individual.</p>
<label>Buscar barrio del Club <input type="search" data-find placeholder="Ej. Manga"></label>
<div data-geo></div><p class="pending">Pendiente el cruce con rutas, edificios, barrios solicitados, contratos actuales e históricos y referidos.</p>
</div>
<div data-panel hidden>
<h3>Preparar un segmento</h3><p>Barrio indica dónde actúa el aliado. Barrio objetivo indica dónde se busca el inmueble. Guarde el segmento y vuelva a 5.3.1 para revisar la campaña.</p><button type="button" data-next5="9">Volver a Referidos y oportunidades</button>
<p>Combine actores y condiciones. Se admite cualquiera de los actores marcados y se exigen todos los filtros elegidos. En Difusión de campañas del Dashboard Comercial, aplique los criterios guardados y valide destinatarios. Aquí solo prepara los filtros.</p>
<form data-segment>
<details class="box"><summary data-selected>Actores · Todos</summary><div class="chips">
<?php foreach($redActors as $iRed=>$rRed): ?><label><input type="checkbox" name="actorRed" value="<?= $iRed+1 ?>"> <?= $h($rRed[0]) ?></label><?php endforeach ?>
</div></details>
<div class="gridRed" data-fields></div>
<div class="flow"><button class="primary" type="submit">Guardar segmento</button><button type="reset">Limpiar filtros</button></div>
</form>
<div data-preview class="box" aria-live="polite"></div>
<p>Se guardan solo criterios en este navegador para el usuario y línea actuales. Al abrirlos se aplica el período seleccionado. Pausar retira el segmento del uso local. No modifica los permisos de nadie.</p>
<div data-saved></div>
</div>
<div data-panel hidden>
<h3>5.3.1 Referidos y oportunidades</h3>
<div class="relNote"><b>¿A quién pedir una recomendación y cómo saber si dio resultado?</b>
<p>Primero prepare el perfil de los aliados. La selección de personas y el envío se hacen en Difusión de campañas del Dashboard Comercial. Abajo puede revisar quién recomendó antes y qué ocurrió con cada caso identificado.</p></div>
<?php if(!empty($mayUpdate)&&empty($personalLine))require __DIR__.'/cobertura59.php'; ?>
<div class="box" data-campaign14 hidden>
<b></b>
<p>Mercadeo confirma con Comercial qué perfil falta en 3.2. Seleccione en 5.1.4 los actores con propiedad, residencia, administración, trabajo o influencia demostrada en el sector. Compruebe su permiso y canal en 5.1.3. Una afiliación por sí sola no autoriza el contacto.</p>
<p>Invite al aliado a compartir una estimación orientativa de canon o precio con el propietario interesado. El propietario inicia el contacto. Registre campaña, actor, barrio solicitado y referencia en Comercial. Reconozca una sola captación por inmueble y línea al quedar cotizable. Revise cada mes presentaciones, captaciones, colocaciones y costo en Acciones de Mercadeo.</p>
<label>Zona de influencia verificada, si es distinta del barrio objetivo <input type="text" maxlength="100" placeholder="Barrio donde actúa el aliado"></label>
<button type="button">Preparar segmento en 5.1.4</button>
</div>
<h3>Revisar resultados del período · Todos los barrios</h3><p>El aliado recomienda a SuCasa. La persona recomendada ofrece un inmueble o busca arrendar o comprar. El consultor atiende la solicitud.</p>
<nav aria-label="Análisis de referidos">
<?php foreach(['Resultados históricos','Aliados y recurrencia','Inmuebles y negocios','Cómo fortalecer la relación'] as $i59=>$name59): ?>
<button type="button" data-tab59="<?= $i59 ?>" aria-pressed="<?= $i59?'false':'true' ?>"><?= $name59 ?></button>
<?php endforeach ?></nav>
<div data-page59><div data-summary59></div>
<details><summary>Comparar con los demás medios</summary><div data-sources></div></details></div>
<div data-page59 hidden>
<p>Este filtro solo consulta recomendaciones anteriores con aliado identificado. Es independiente del barrio y de la selección para la próxima campaña.</p><label>Actor al recomendar<select data-actor59><option value="">Todos los actores</option><?php foreach($redActors as $i59=>$actor59): ?><option value="<?= $i59+1 ?>"><?= $h($actor59[0]) ?></option><?php endforeach ?></select></label>
<div data-allies59></div></div>
<div data-page59 hidden><div data-cases59></div></div>
<div data-page59 hidden>
<div class="box"><b>Primera recomendación</b><p>Compruebe el aporte y el permiso en 5.1.3. Agradezca por el canal autorizado y elija en 5.2.1 un beneficio útil, como una estimación orientativa de canon para un propietario.</p>
<b>Recomendaciones repetidas</b><p>Revise los barrios y tipos aportados. Cruce con las prioridades del 4.7 y facilite una invitación que el aliado pueda compartir voluntariamente. No revele datos del recomendado.</p>
<b>Si falta evidencia</b><p>Revise la tarea original con el consultor. Mantenga el aporte pendiente hasta identificar al aliado y confirmar el vínculo. No asigne premios ni envíe comunicaciones automáticas.</p></div>
</div>
</div>
<div data-panel hidden>
<h3>Control de habeas data y desactivaciones</h3>
<p class="stop">Contacto comercial deshabilitado. Faltan la identidad unificada, las autorizaciones verificables, las bajas sincronizadas y la validación del RNE. Esta pantalla no registra bajas individuales.</p>
<p>Ante una negativa, suspenda el contacto en el alcance solicitado y tramite la novedad con el responsable de protección de datos de SKC. Una pausa local de campaña no atiende una solicitud de baja.</p>
<div class="box"><b>Consultar la regla aplicable · Simulación sin datos personales</b><div class="gridRed" data-policy></div><p data-decision aria-live="polite"></p></div>
<details><summary>¿Qué debe validar Comercial antes de cualquier campaña?</summary>Identidad, finalidad, canal y evidencia de autorización, restricciones internas y del Registro de Números Excluidos, vigencia, horarios y frecuencia. Una solicitud de servicio se gestiona por separado. Las bajas no caducan con la campaña. Las solicitudes de supresión siguen el procedimiento de protección de datos.</details>
</div>
<div data-panel hidden>
<h3>¿Qué podemos medir con el corte elegido?</h3>
<div data-check></div>
<p class="pending">Pendiente de Ingeniería · Personas y organizaciones únicas, intersecciones entre fuentes, autorizaciones por finalidad y canal, datos inválidos, exclusiones y trazabilidad de las bajas.</p>
<details><summary>¿Por qué puede aparecer «Pendiente»?</summary>Una fuente sin respuesta, un período futuro o una categoría sin verificar carecen de cifra utilizable. Actualizar todo vuelve a consultar las fuentes conectadas. El conteo de llamadas puede incluir varias solicitudes de la misma persona.</details>
</div></div>
<script><?php require __DIR__.'/redSKC.js'; require __DIR__.'/referidos59.js'; ?></script>
