<?php
use App\Services\MarketUnmet;
$loss=$search['unmet']??[];
$lost=$loss['states']['lost']??0;
$causes=MarketUnmet::CAUSES;
$counts=[];
foreach($causes as $code23=>$unused)$counts[$code23]=array_sum($loss['months'][$code23]??[]);
arsort($counts);
$bySource23=[];
foreach($loss['pivot']??[] as $entry23){
    [$label23,$origin23]=$entry23['cells'];
    $bySource23[$label23][$origin23]=($bySource23[$label23][$origin23]??0)+$entry23['n'];
}
$explainer=static fn($text)=>'<button type="button" class="question23" aria-controls="help23" aria-expanded="false" aria-label="Ayuda. '.$h($text).'" title="'.$h($text).'">?</button>';
$stateHelp23=[
 'lost'=>'Reportes identifica la pérdida o, si falta el desenlace, la última tarea figura como perdida sin negocio vinculado ni silencio como único motivo. Incluye pérdidas sin causa clara.',
 'later'=>'La última tarea está postergada. La necesidad puede seguir vigente. No se suma como pérdida.',
 'pending'=>'Búsquedas por aclarar o sin respuesta que no constan como pérdidas. El silencio del cliente no demuestra falta de atención del equipo.',
 'won'=>'Al menos una tarea figura como vendida o entregada según la línea, o tiene entrega de arriendo vinculada. Cuenta una búsqueda aunque existan varias tareas. No equivale a contratos ejecutados en el mes.',
 'other'=>'Búsquedas restantes, entre ellas gestiones abiertas o pendientes de aclaración. No se consideran pérdidas.'
];
?>
<section id="insatisfecha" hidden>
<style>
#insatisfecha [hidden]{display:none!important}
#insatisfecha nav,#insatisfecha .axes23{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0}
#insatisfecha [data-summary23],#insatisfecha [data-cause23],#insatisfecha [data-impact23],#insatisfecha [data-pivot23]{background:#f2f7fa;color:#184777;border:0;padding:8px 12px;cursor:pointer}
#insatisfecha [data-unmet]{background:#edf4f8;color:#184777;border:0;padding:9px 14px}
#insatisfecha [aria-pressed=true]{background:#006d66;color:white}
#insatisfecha .question23{padding:0;border-radius:50%;width:24px;height:24px;background:white;color:#125685;border:1px solid;cursor:pointer}
#insatisfecha #help23{background:#edf4f8;border-left:4px solid #006d66;padding:10px}
#insatisfecha .cards23{display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:10px}
#insatisfecha article{padding:14px;background:#edf4f8;border-radius:10px}
#insatisfecha article:first-child{background:#d9f5ed}
#insatisfecha article strong{display:block;font-size:1.5rem}
#insatisfecha .scroll23{overflow:auto;max-height:55vh}
#insatisfecha th{white-space:nowrap;position:sticky;top:0;background:#eaf3f9}
#insatisfecha td:not(:first-child){text-align:right}
#insatisfecha progress{accent-color:#00756b;width:75px}
</style>
<nav class="market-operation" aria-label="Operación de demanda insatisfecha">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op23=>$title23): ?>
<a class="btn <?= $line===$op23?'active':'' ?>" href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','line'=>$op23,'year'=>$year,'month'=>$m])) ?>#insatisfecha"><?= $title23 ?></a>
<?php endforeach ?>
<strong><?= $h($range) ?> <?= $year ?></strong>
</nav>
<h2 class="market-heading-only">2.3 Demanda insatisfecha</h2>
<div data-report-market="cierres"></div>
<p><b>Objetivo</b> · Identificar qué búsquedas se perdieron, cuáles pueden retomarse y qué evidencia hay para revisar la oferta, el precio o la atención.</p>
<nav aria-label="Apartados de demanda insatisfecha">
<?php foreach(['resumen'=>'2.3.1 Resumen','causas'=>'2.3.2 Causas de pérdida','impacto'=>'2.3.3 Impacto económico','tabla'=>'2.3.4 Tabla dinámica'] as $key23=>$title23): ?>
<button type="button" data-unmet="<?= $key23 ?>"><?= $title23 ?></button>
<?php endforeach ?>
</nav>
<p>La falta de opciones se verifica en la fecha de la solicitud. Para dimensionar el faltante actual, consulte <a href="?view=markets&amp;line=<?= $line ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?>#objetivo-oferta">3.2 Necesidades de captación</a>.</p>
<p id="help23" role="status" hidden></p>
<?php if(!$closed): ?><p>El período aún no tiene meses cerrados.</p>
<?php elseif(!$loss): ?><p>Sin base conciliada de búsquedas. Actualiza los datos antes de interpretar las pérdidas.</p>
<?php else:
$base23=array_sum($loss['states']);
$money23=$loss['money']??[];
$n23=array_sum(array_column($money23,'n'));
$sum23=array_sum(array_column($money23,'sum'));
$confirmed23=($loss['sources']['Cliente']??0)+($loss['sources']['Aseguradora']??0);
?>
<div data-section23="resumen">
<nav aria-label="Detalle del resumen de demanda insatisfecha">
<?php foreach(['guia'=>'2.3.1.1 Generalidades','estados'=>'2.3.1.2 Resultados','evidencia'=>'2.3.1.3 Evidencia de las pérdidas'] as $sub23=>$title23): ?>
<button type="button" data-summary23="<?= $sub23 ?>" aria-controls="summary23-<?= $sub23 ?>" aria-pressed="<?= $sub23==='estados'?'true':'false' ?>"><?= $title23 ?></button>
<?php endforeach ?>
</nav>
<div id="summary23-guia" hidden>
<div style="padding:12px 14px;background:#f1f7fa;border-radius:8px;margin:12px 0">
<strong>Generalidades · ¿Qué necesidades quedaron sin resolver en SKC?</strong>
<p><b>Objetivo de SKC.</b> Distinguir las oportunidades perdidas de las que todavía pueden retomarse y saber qué evidencia respalda cada explicación.</p>

<p><b>Definición.</b> Estudiamos las necesidades registradas de <?= $sales?'compradores':'arrendatarios' ?> que SKC no logró concretar. El resumen incluye también las búsquedas con negocio y las abiertas para poder comparar los resultados.</p>
<p><b>Alcance.</b> Cada búsqueda cuenta una sola vez en la línea y período, aunque tenga varias tareas. Si hay un negocio vinculado, prevalece sobre un cierre anterior. El desenlace puede actualizarse después del corte.</p>
<p><b>Cómo interpretar los datos.</b> Los porcentajes de los cinco estados se calculan sobre todas las búsquedas únicas. Para conocer el peso de una causa, la base cambia a las pérdidas registradas. Separe los motivos confirmados de los indicios del equipo.</p>
<p><b>Ejemplo ilustrativo.</b> De 100 búsquedas, 20 figuran como perdidas y en 5 se confirmó que el precio superaba el presupuesto. Esas 5 representan el 25 % de las pérdidas y el 5 % de la demanda total.</p>
<p><b>Utilidad para Mercadeo.</b> Una postergación puede retomarse. Si el cliente dejó de responder y se desconoce el motivo, el caso queda por confirmar. Antes de atribuir una pérdida al precio o al inventario, compruebe qué pidió el cliente y qué se le ofreció.</p>

</div>

<p><b>Qué le corresponde a Mercadeo.</b> Contrastar las necesidades con la oferta disponible y los anuncios vigentes. Comercial verifica la atención, el seguimiento y el motivo de cierre. Las intervenciones acordadas se registran en Acciones de Mercadeo y sus compromisos en Plan y seguimiento.</p>
</div>
<div id="summary23-estados">
<?php if(!empty($loss['resolved'])): ?>
<small>Resultado actualizado de <?= $number($loss['resolved']) ?> búsquedas del período. Puede incluir desenlaces posteriores al corte. En las demás se usa el historial del período.</small>
<?php endif ?>
<h3>¿Qué pasó con las <?= $number($base23) ?> búsquedas únicas? <?= $explainer('Se agrupan todas las tareas del mismo id de búsqueda dentro de la línea y período. Un negocio vinculado prevalece sobre un cierre anterior. Se usa el desenlace de Reportes cuando existe y la última tarea como respaldo.') ?></h3>
<div class="cards23">
<?php foreach(MarketUnmet::STATES as $id23=>$name23): ?>
<article><?= $name23 ?> <?= $explainer($stateHelp23[$id23]) ?><strong><?= $number($loss['states'][$id23]??0) ?></strong>
<progress max="<?= max(1,$base23) ?>" value="<?= $loss['states'][$id23]??0 ?>"></progress> <?= $base23?number_format(100*($loss['states'][$id23]??0)/$base23,1,',','.').' %':'—' ?></article>
<?php endforeach ?>
</div>
<p><b>Por confirmar</b> significa que falta conocer el desenlace. <b>Causa sin confirmar</b> significa que se registró la pérdida y falta saber por qué.</p>

<p>Cada búsqueda cuenta una vez. Las postergadas y las que están por confirmar quedan fuera de las pérdidas. Revise la evidencia antes de atribuirlas a una causa.</p>
</div>
<div id="summary23-evidencia" hidden>
<?php if($lost): ?>
<p><b>Causa confirmada por cliente o aseguradora · <?= $number($confirmed23) ?> de <?= $number($lost) ?> pérdidas</b>. Las hipótesis del equipo se analizan aparte.</p>
<p><b>Motivo identificado en <?= $number($lost-$counts['pendiente']) ?> de <?= $number($lost) ?> pérdidas</b> · <?= $number($counts['pendiente']) ?> sin causa clara. <?= $explainer('Incluye motivos registrados o inferidos. Cuando el motivo falta, es ambiguo o no corresponde a una categoría, queda sin confirmar. Consulta el origen en Resumen.') ?>
<?php if($counts['pendiente']>$lost/2): ?>Se desconoce el motivo de la mayoría. Evita generalizar a partir de los casos clasificados.<?php endif ?></p>
<h3>Origen de los registros de pérdida <?= $explainer('Solo se atribuye al cliente una confirmación explícita. Una causa inferida es una hipótesis. La ausencia de confirmación puede deberse a falta de integración.') ?></h3>
<p>Esta distribución incluye las <?= $number($lost) ?> pérdidas, incluso las que carecen de un motivo claro. Una inferencia puede quedar sin clasificar si admite varias explicaciones.</p>
<?php foreach($loss['sources']??[] as $src23=>$num23): ?><span style="margin-right:18px"><?= $h($src23) ?> · <b><?= $number($num23) ?></b></span><?php endforeach ?>
<?php if(empty($loss['sources']['Cliente'])): ?><p>Sin confirmaciones del cliente identificadas en el detalle recibido.</p><?php endif ?>

<p>Una causa confirmada también cuenta entre las identificadas. Los dos indicadores se superponen. Consulte el desglose por motivo en 2.3.2 Causas de pérdida.</p>
<?php else: ?><p>No hay pérdidas registradas en este período para analizar sus motivos.</p><?php endif ?>
</div>
</div>
<div data-section23="causas" hidden>
<?php require __DIR__.'/mercados_causas232.php'; ?>
</div>
<div data-section23="impacto" hidden>
<?php require __DIR__.'/mercados_impacto233.php'; ?>
</div>
<div data-section23="tabla" hidden>
<nav aria-label="Detalle de tabla dinámica">
<?php foreach(['guia'=>'2.3.4.1 Generalidades','cruces'=>'2.3.4.2 Cruces de pérdidas','lectura'=>'2.3.4.3 Guía de interpretación','recuperacion'=>'2.3.4.4 Potencial de recuperación'] as $code234=>$name234): ?>
<button type="button" data-pivot23="<?= $code234 ?>" aria-controls="pivot23-<?= $code234 ?>" aria-pressed="<?= $code234==='cruces'?'true':'false' ?>"><?= $name234 ?></button>
<?php endforeach ?></nav>
<?php require __DIR__.'/potencial234.php'; ?>
<div id="pivot23-guia" hidden>
<h3>¿Dónde se repiten las pérdidas de <?= $sales?'ventas':'arriendos' ?>?</h3>
<p><b>Definición.</b> La tabla dinámica agrupa las búsquedas perdidas según dos características elegidas. Su objetivo es localizar patrones que Mercadeo y Comercial puedan verificar antes de intervenir.</p>
<p><b>Alcance.</b> Se cuenta una vez cada búsqueda perdida de la línea y período elegidos. Las alternativas de barrio se conservan juntas. Se excluyen casos abiertos, sin desenlace, postergados y con negocio. La columna Total incluye las causas sin confirmar.</p>
<p><b>Fuente.</b> Reportes Gerenciales aporta el detalle de conversión de tickets. El mes corresponde a la creación de la última tarea. El medio y el consultor corresponden a esa tarea. Estos datos por sí solos no prueban quién originó el contacto ni quién causó la pérdida.</p>
<p><b>Utilidad.</b> Compare los resultados con la demanda del 2.1 y los motivos del 2.3.2. Para estimar montos consulte el 2.3.3. El KPI de recuperación requiere negocio y recaudo verificados.</p>
</div>
<div id="pivot23-cruces">
<h3>¿Dónde se concentran las pérdidas? <?= $explainer('Cada celda cuenta búsquedas únicas. Los barrios alternativos se mantienen juntos. El consultor y el medio corresponden a la última tarea, sin atribuir responsabilidad por la pérdida.') ?></h3>
<p>Barrio, tipo, estrato y presupuesto pueden incluir indicios del 2.1. El impacto económico utiliza solo topes declarados.</p>
<p>Prueba con <b>Causa</b> en filas y <b>Barrio o alternativas</b> en columnas para localizar las pérdidas. Filtra por origen para separar los indicios de los motivos registrados.</p>
<div class="axes23"><label>Filas <?= $explainer('Elija qué grupos desea comparar, por ejemplo las causas o los tipos de inmueble.') ?><select id="row23"></select></label><label>Columnas <?= $explainer('Elija una segunda variable. Cada celda cuenta las pérdidas que coinciden en ambas categorías.') ?><select id="col23"></select></label><label>Origen de la causa<select id="source23"><option value="">Todos</option></select></label><?= $explainer('El origen indica quién informó el motivo o si fue inferido. El medio indica por dónde llegó la tarea. El total cambia al filtrar por origen.') ?></div>
<p id="total234" role="status"></p>
<div class="scroll23"><table id="pivot23" aria-label="Búsquedas perdidas por cruce seleccionado"></table></div>
</div>
<div id="pivot23-lectura" hidden>
<h3>¿Cómo interpretar un cruce?</h3>
<p><b>1. Empiece por la evidencia.</b> Cruce Causa con Origen de la causa. Una inferencia es una hipótesis. Filtrar por Cliente muestra solo lo que esa fuente permite identificar.</p>
<p><b>2. Localice la necesidad.</b> Cruce Tipo con Presupuesto. <?= $sales?'Revise los rangos del precio de compra y contraste la financiación antes de atribuir la pérdida al valor del inmueble.':'Verifique si el tope mensual incluye la administración antes de compararlo con el canon.' ?> El presupuesto puede incluir referencias inferidas. En 2.3.3 solo cuentan montos declarados.</p>
<p><b>3. Compare proporciones.</b> Ejemplo ilustrativo con 10 pérdidas de 100 búsquedas en un barrio y 5 de 20 en otro. El primero tiene más pérdidas y el segundo una mayor tasa, 25 % frente al 10 %. Esta tabla cuenta pérdidas. Para obtener la tasa necesita las búsquedas totales del mismo segmento y período.</p>
<p><b>4. Valide el total.</b> Sin filtro de origen debe coincidir con las pérdidas del 2.3.1. Un cero indica ausencia de casos registrados en ese cruce. Revise la cobertura antes de sacar conclusiones.</p>
</div>
<p><small>Fuente · Reportes Gerenciales SKC · Detalle de conversión de tickets · Meses cerrados. Consulta el año completo para evitar duplicados entre meses.</small></p>
<?php endif ?>
<script>
(()=>{
 const rows=<?= json_encode(array_values($loss['pivot']??[]),JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
<?php require __DIR__.'/unmet.js'; ?>
})();
</script>
</section>
