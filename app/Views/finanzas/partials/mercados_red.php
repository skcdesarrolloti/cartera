<?php
$redActors=[
['Interesados en compra o arriendo','Llamadas y búsquedas','Solicitar un inmueble','Interés declarado'],
['Futuros propietarios','Captación y precaptación','Ofrecer un inmueble','Titularidad pendiente'],
['Usuarios voluntarios','Inscripción voluntaria','Referir','Inscripción pendiente'],
['Propietarios activos','Mandatos y propiedad','Ofrecer o referir','Vínculo vigente'],
['Arrendatarios activos','Contratos','Referir','Ocupación vigente'],
['Codeudores activos','Garantías','Solo con permiso independiente','Garantía sin influencia presumida'],
['Copropiedades activas','Convenios','Alianza','Representante vigente'],
['Expropietarios','Historial de mandatos','Recuperar oferta','Vínculo anterior'],
['Exarrendatarios','Historial contractual','Referir','Ocupación anterior'],
['Excodeudores','Historial de garantías','Solo con permiso independiente','Garantía terminada'],
['Excopropiedades','Historial de convenios','Recuperar alianza','Representación por validar'],
['Nuevos propietarios','Primera alta de mandato','Ofrecer o referir','Alta del período'],
['Nuevos arrendatarios','Primera alta de contrato','Referir','Alta del período'],
['Nuevos codeudores','Primera alta de garantía','Solo con permiso independiente','Alta del período'],
['Nuevas copropiedades','Primera alta de convenio','Alianza','Alta del período'],
['Porteros','Club PPH · cargo Portero','Referir','Lugar de trabajo'],
['Asesores frecuentes','Llamadas y referidos','Alianza externa','Rol y frecuencia por validar']];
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
<nav aria-label="Red de relaciones"><?php foreach($redTabs as $iRed=>$nameRed): ?><button type="button" data-red-tab="<?= $iRed ?>" aria-pressed="<?= $iRed?'false':'true' ?>"><?= ($iRed+1).'. '.$nameRed ?></button><?php endforeach ?></nav>
<div data-report-market="red" data-network-source="red">Consultando Llamadas y Club PPH…</div>
<div data-report-market="origenes" data-network-source="origenes">Consultando orígenes…</div>
<div data-panel>
<div class="box"><b>¿Quién puede ayudarnos a resolver una necesidad comercial?</b>
<p>Empiece por la necesidad de SKC. Para captar un apartamento en Parque Heredia, distinga a quien busca allí de quien conoce el conjunto o tiene una propiedad. Compruebe el vínculo antes de proponer una campaña.</p>
<b>Cómo interpretar el alcance</b>
<p>Una persona puede llamar varias veces y tener varios roles. Las afiliaciones son de toda la empresa. Las llamadas se muestran por motivo y los casos por origen. Las cifras no se suman.</p>
<details><summary>¿Cómo usar las siete consultas?</summary>Elija los actores, revise el territorio y prepare un segmento. Consulte las señales de reactivación y valide permisos y cobertura. Las campañas se gestionan en Acciones de Mercadeo. Aquí no se envían mensajes.</details></div>
<div class="gridRed" data-totals></div>
</div>
<div data-panel hidden>
<h3>17 segmentos de Mercadeo</h3>
<p>El origen indica dónde verificar el vínculo. «Nuevo» es la primera alta del período. Las copropiedades se cuentan separadamente de sus representantes. Los conteos únicos por actor esperan el cruce de la API.</p>
<?php $pt(['Actor','Fuente de referencia','Posible colaboración','Evidencia a revisar'],array_map(static fn($i,$r)=>[($i+1).'. '.$r[0],...array_slice($r,1)],array_keys($redActors),$redActors)); ?>
</div>
<div data-panel hidden>
<h3>¿Dónde tenemos presencia a través del Club PPH?</h3>
<p>Afiliaciones del período en ambas líneas. El barrio del aliado orienta la búsqueda. Su cargo, la vigencia de su relación y sus permisos requieren validación individual.</p>
<label>Buscar barrio del Club <input type="search" data-find placeholder="Ej. Manga"></label>
<div data-geo></div><p class="pending">Pendiente el cruce con rutas, edificios, barrios solicitados, contratos actuales e históricos y referidos.</p>
</div>
<div data-panel hidden>
<h3>Preparar un segmento</h3>
<p>Combine actores y condiciones. Se admite cualquiera de los actores marcados y se exigen todos los filtros elegidos. La selección de personas queda pendiente de la API.</p>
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
<h3>¿Qué fuentes aportan oportunidades?</h3><p>Casos por primer origen registrado. Los cierres corresponden a entregas en Arriendos, ventas en Ventas y captaciones en la consulta de propietarios. Un caso sin cierre puede seguir en gestión.</p>
<div data-sources></div>
<p class="pending">Pendientes la identidad del referidor, la necesidad vigente, los casos recuperables y el cruce sin duplicados. Un aliado y el cliente referido son personas distintas.</p>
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
<script><?php require __DIR__.'/redSKC.js'; ?></script>
