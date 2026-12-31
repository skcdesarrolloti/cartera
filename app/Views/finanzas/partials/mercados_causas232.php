<?php
$guide232=[
 'inventario'=>['Faltó una opción disponible que cumpliera los requisitos indispensables. Revise la oferta a la fecha de la solicitud.', 'Identificar qué combinaciones de barrio, tipo y presupuesto faltan para orientar la captación.', 'Cuando aparezca una opción compatible y Comercial confirme que la búsqueda sigue vigente.'],
 'precio'=>['El costo excedió el presupuesto. Compare '.($sales?'el valor de venta con los recursos y la financiación disponibles.':'el canon más administración con el tope mensual aceptado.'), 'Revisar precios de inmuebles comparables por zona, área y características. Validar el costo anunciado.', 'Si cambia el precio, aparece una alternativa dentro del tope o el cliente confirma flexibilidad.'],
 'ubicacion'=>['La zona ofrecida no cumplió la necesidad. Verifique barrios aceptados y restricciones de desplazamiento.', 'Contrastar las zonas solicitadas con las anunciadas y las alternativas autorizadas.', 'Si aparece oferta en una zona aceptada. La cercanía por sí sola no demuestra aceptación.'],
 'caracteristicas'=>['Faltó un atributo indispensable, como área mínima, accesibilidad o parqueadero.', 'Distinguir requisitos indispensables de preferencias y verificar atributos y fotografías en la ficha.', 'Con una ficha verificada que cumpla el requisito o un cambio de preferencia confirmado.'],
 'desactualizado'=>['El anuncio ofrecía disponibilidad o condiciones que ya habían cambiado. Verifique fechas de publicación y validación.', 'Comprobar vigencia, precio y disponibilidad en cada portal con el equipo de inventario.', 'Tras corregir la información y confirmar una opción disponible con el consultor.'],
 'demora'=>['El cliente atribuyó la pérdida a la espera o hay indicios que deben contrastarse con la hora de ingreso y la primera gestión.', 'Medir demoras entre la entrada por el canal y la asignación. Comercial verifica la atención posterior.', 'Si la necesidad sigue abierta y Comercial puede responder oportunamente.'],
 'seguimiento'=>['Se interrumpió la gestión después del contacto. Contraste las fechas de cotización y el siguiente compromiso.', 'Detectar interrupciones por canal y contrastar con Comercial si hubo contacto o una pausa acordada.', 'Si el cliente sigue buscando y acepta retomar la conversación. El consultor coordina el contacto.'],
 'competencia'=>['Otra inmobiliaria atendió la necesidad. Confirme si hubo cierre y qué ventaja señaló el cliente.', 'Comparar la oferta, el precio y el servicio cuando haya evidencia de la diferencia.', 'Solo si el cliente sigue evaluando alternativas. Un contrato con otra empresa cierra esa oportunidad.'],
 'directa'=>['El interesado acordó el negocio directamente con el propietario. Distinga este caso de un cierre con un competidor.', 'Explicar el acompañamiento de SKC y verificar con Comercial en qué momento se perdió la intermediación.', 'Si aún no existe acuerdo definitivo y ambas partes desean acompañamiento. Una necesidad futura se registra aparte.'],
 'requisitos'=>['Una condición de contratación impidió avanzar. Revise '.($sales?'la financiación y los documentos exigidos.':'los requisitos informados y la respuesta del estudio.'), 'Comunicar las condiciones antes de iniciar trámites. Comercial valida cada caso con la entidad correspondiente.', 'Si se subsana el requisito o se confirma una alternativa admisible, sin prometer aprobación.'],
 'desistimiento'=>['El cliente indicó que dejó de buscar. Una solicitud de aplazamiento corresponde a una postergación.', 'Distinguir el cambio definitivo de planes de una necesidad futura y respetar las preferencias de contacto.', 'Únicamente si el cliente reactiva la necesidad. Evitar insistir ante un desistimiento definitivo.'],
 'pendiente'=>['La pérdida está registrada y la evidencia no permite asignarle un motivo específico.', 'Medir los vacíos de información por canal y solicitar a Comercial que contraste el cierre con el historial.', 'Primero verificar el motivo y la vigencia de la necesidad. La falta de datos impide estimar la recuperación.']
];
?>
<?php $can232=isset($loss['review232'])&&\App\Services\MarketRecurring::allowed($_SESSION['cartera_auth']??[]); ?>
<nav aria-label="Detalle de causas de pérdida">

<?php foreach(['guia'=>'2.3.2.1 Generalidades','datos'=>'2.3.2.2 Resultados por causa','revision'=>'2.3.2.3 Prevención y recuperación'] as $sub23=>$title23): ?>
<button type="button" data-cause23="<?= $sub23 ?>" aria-controls="cause23-<?= $sub23 ?>" aria-pressed="<?= $sub23==='datos'?'true':'false' ?>"><?= $title23 ?></button>
<?php endforeach ?>
<?php if($can232): ?><button type="button" data-cause23="audit" aria-controls="cause23-audit" aria-pressed="false">2.3.2.4 Revisión por consultor</button><?php endif ?>
</nav>
<?php if($can232)require __DIR__.'/revision232.php'; ?>
<div id="cause23-guia" hidden>
<h3>¿Qué impidió concretar <?= $sales?'la venta':'el arriendo' ?>?</h3>
<p><b>Objetivo de SKC.</b> Distinguir problemas de oferta, atención y competencia de las decisiones del cliente. Así Mercadeo puede identificar qué conviene prevenir y Comercial puede verificar si aún hay una oportunidad.</p>
<p><b>Alcance.</b> Se asigna un motivo principal por búsqueda perdida. Se excluyen las postergadas y las que siguen por aclarar. Una pérdida sin motivo claro permanece en «Causa sin confirmar».</p>
<p><b>Cómo leer el resultado.</b> La participación divide los casos de cada motivo entre todas las pérdidas de la línea y el período. Si se identifican 8 casos de precio entre 100 pérdidas, representan el 8 %, aunque solo se conozcan 20 motivos.</p>
<p><b>Evidencia.</b> Distinga la confirmación del cliente o la aseguradora del registro del equipo y de las inferencias. Si una ficha estaba vencida, compruebe que afectó esa búsqueda antes de atribuirle la pérdida.</p>
<p><b>Uso para Mercadeo.</b> Prevenir significa reducir la posibilidad de repetir la pérdida. Recuperar exige comprobar que la necesidad sigue vigente y que el cliente acepta el contacto. Una pérdida registrada no equivale a una oportunidad recuperable.</p>
</div>
<div id="cause23-datos">
<p><b><?= $number($lost-$counts['pendiente']) ?> con motivo identificado · <?= $number($counts['pendiente']) ?> sin causa clara · <?= $number($confirmed23) ?> con confirmación del cliente o aseguradora.</b> Las confirmaciones están incluidas en los motivos identificados.</p>
<?php if($counts['pendiente']>$lost/2): ?><p class="warn">Se desconoce la causa de la mayoría de las pérdidas. Los motivos identificados solo describen los casos clasificados.</p><?php endif ?>
<h3>¿Qué causas concentran las <?= $number($lost) ?> pérdidas registradas? <?= $explainer('Compara motivos para detectar dónde investigar. Un negocio con otra inmobiliaria se clasifica como competencia. Un acuerdo con el propietario se clasifica como contratación directa. Una demora registrada por sí sola no prueba que se perdió el negocio por ese motivo.') ?></h3>
<p>El mes corresponde a la creación de la última tarea del período. Un cero indica que no se identificaron casos con esa causa. Puede faltar información.</p>
<div class="scroll23"><table><thead><tr><th>Causa principal <?= $explainer('Una por búsqueda. Las causas ambiguas o sin evidencia suficiente quedan sin confirmar.') ?></th><th>Total <?= $explainer('Suma de los meses visibles para esta causa, contando una vez cada búsqueda perdida.') ?></th><th>Participación <?= $explainer('Porcentaje de todas las pérdidas registradas, incluidas las de causa desconocida.') ?></th>
<?php $span23=range($m?:1,$m?:$cut);foreach($span23 as $mo23): ?><th><?= $h($months[$mo23]) ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach($counts as $k23=>$qty23): ?><tr><td><?= $causes[$k23] ?>
<?php foreach($bySource23[$causes[$k23]]??[] as $origin23=>$nSource23): ?>
<small style="display:block;color:#365574"><?= $h($origin23) ?> · <?= $number($nSource23) ?></small>
<?php endforeach ?></td><td><?= $qty23 ?></td><td><?php if($lost): ?><progress max="<?= $lost ?>" value="<?= $qty23 ?>"></progress> <?= number_format(100*$qty23/$lost,1,',','.') ?> %<?php else: ?>—<?php endif ?></td>
<?php foreach($span23 as $mo23): ?><td><?= $loss['months'][$k23][$mo23]??0 ?></td><?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
</div>

<div id="cause23-revision" hidden>
<label for="reason232"><b>Seleccione una causa para revisar</b></label>
<select id="reason232" style="max-width:100%;padding:8px">
<?php foreach($causes as $code23=>$name23): ?><option value="<?= $code23 ?>"><?= $h($name23) ?> (<?= $number($counts[$code23]) ?>)</option><?php endforeach ?>
</select>
<?php foreach($guide232 as $code23=>[$meaning23,$role23,$when23]): ?>
<div data-reason232="<?= $code23 ?>" <?= $code23===array_key_first($causes)?'':'hidden' ?>>
<h3><?= $h($causes[$code23]) ?> · <?= $number($counts[$code23]) ?> de <?= $number($lost) ?> pérdidas</h3>
<p><?php foreach($bySource23[$causes[$code23]]??[] as $origin23=>$qty23): ?><span style="margin-right:15px"><?= $h($origin23) ?> · <?= $number($qty23) ?></span><?php endforeach ?>
<?php if(!$counts[$code23]): ?>Sin casos identificados. La cobertura de los motivos puede ser incompleta.<?php endif ?></p>
<p><b>Qué verificar.</b> <?= $h($meaning23) ?></p>
<p><b>Prevención desde Mercadeo.</b> <?= $h($role23) ?></p>
<p><b>Cuándo evaluar una recuperación.</b> <?= $h($when23) ?></p>
</div>
<?php endforeach ?>
<small>Las estrategias acordadas se registran en Acciones de Mercadeo. Los responsables y las fechas se asignan en Plan y seguimiento.</small>
</div>
