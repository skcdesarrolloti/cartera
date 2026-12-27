<?php
$sections32=[
 1=>['Generalidades','¿Qué debemos incorporar al portafolio?','Un perfil reúne barrio, tipo, estrato o uso y rango de precio. Un cupo es un inmueble de ese perfil que convendría tener disponible al mismo tiempo. Una búsqueda puede consultar varios anuncios.'],
 2=>['Balance de demanda y oferta','¿Cuánta demanda podemos atender con la oferta actual?','Para cada perfil se cubre como máximo su objetivo con fichas cotizables. El excedente de otro perfil no compensa el faltante. Las renovaciones son posibilidades sujetas a confirmación.'],
 3=>['Inventario recuperable','¿Qué fichas conviene validar primero?','Solo se incluyen fichas compatibles bloqueadas por validación vencida. Si el propietario confirma y Comercial habilita la ficha, puede cubrir el cupo. El resto queda como alternativa. Consulte el inventario completo en 3.1.3.'],
 4=>['Necesidades de reposición','¿Qué inventario ha salido de vitrina?','Se toma la última salida conocida por referencia marcada Arrendado o Vendido en el período de referencia del 3.1.5. Puede incluir negocios de terceros. Los retiros sin motivo comercial y las reposiciones ya realizadas requieren conciliación.'],
 5=>['Captación estratégica','¿Dónde interesa crecer por valor y rotación?','Revise por separado los estratos 5 y 6 y los inmuebles comerciales. Antes de priorizar compruebe el valor por m², área, amoblamiento, dispersión y días en vitrina en 3.1.4 y 3.1.5. La prioridad estratégica no aumenta por sí sola el faltante.'],
 6=>['Perfil del inmueble requerido','¿Qué inmueble debemos buscar y dónde?','Primero aparecen las necesidades respaldadas por varios anuncios y validadas contra el mapa. Los rangos excluyen el límite superior. Son características del anuncio consultado. Confirme área, habitaciones, amoblamiento y presupuesto con la solicitud del cliente.'],
 7=>['Necesidad neta de captación','¿Qué parte del faltante exige una captación nueva?','Del objetivo por perfil se descuentan los cupos cotizables. Del saldo se apartan las posibles renovaciones y los casos por validar. Lo restante se prioriza para captar. No acumule cortes semanales ni sume automáticamente reposiciones al faltante.'],
 8=>['Tabla dinámica','¿Cómo cruzar los perfiles sin volver a contarlos?','Elija dos dimensiones diferentes y una medida. La reposición corresponde a salidas sin retorno que coinciden con cupos prioritarios. La ampliación es el resto de esos cupos. El origen clasifica el perfil y la medida indica cuántos cupos contar. Los totales suman perfiles estimables de la operación y filtros seleccionados. Una celda vacía indica que no hay perfil medible. El cero es un resultado observado o calculado.']
];
$strategy32=$insight['strategy']??[];
$profile324=static fn($r)=>json_encode([\App\Services\DistrictCoverage::key($r['zone']),\App\Services\DistrictCoverage::key($r['type']),$r['stratum']??null,$r['low']??null],JSON_UNESCAPED_UNICODE);
$exit32=[];
foreach($strategy32['exits']??[] as $exit){
    $operation32=$exit['reason']==='Vendido'?'venta':'arriendo';
    $code=!empty($manager)&&empty($personalLine)?($strategy32['codesByRef'][$exit['ref']??'']??null):null;
    $exit32[$operation32][]=[$exit['zone'],$exit['type'],substr($exit['end'],0,7),$exit['stratum']??'Pendiente',
        $bandLabel($exit['low']??null,$exit['high']??null),$profile324($exit),$exit['returned']??false,
        $code?'#'.$code:'—',$exit['end'],$exit['days']??'—',
        is_numeric($exit['area']??null)&&$exit['area']>0?(float)$exit['area']:null,
        is_numeric($exit['price']??null)&&$exit['price']>0?(float)$exit['price']:null,
        $exit['use']??'',$exit['furnished']??'Sin confirmar'];
}
?>
<style>
#objetivo-oferta .nav32{display:flex;gap:6px;flex-wrap:wrap;margin:12px 0}
#objetivo-oferta .nav32 button{background:#edf4f8;color:#154669;border:1px solid transparent;font:inherit;font-weight:600;border-radius:7px;padding:9px 12px;cursor:pointer}
#objetivo-oferta .nav32 button[aria-pressed=true]{background:#006d65;color:white}
#objetivo-oferta #lines32 button[aria-pressed=true]{background:#145e98}
#objetivo-oferta .guide32{padding:12px;background:#f0f7fa;border-radius:8px;margin:12px 0}
#objetivo-oferta .guide32 summary{font-weight:600}
#objetivo-oferta .guide32 span{display:inline-block;border:1px solid;border-radius:50%;padding:0 6px;color:#145e98}
#objetivo-oferta .pivot32{max-height:55vh}
#objetivo-oferta .pivot32 th{position:sticky;top:0;background:#edf4f8}
#objetivo-oferta .pivot32 td{white-space:nowrap}
#objetivo-oferta #segment-filters{display:flex;flex-wrap:wrap;align-items:end;gap:10px}
#objetivo-oferta select{max-width:100%}
#objetivo-oferta .subnav32 button{background:white;border:1px solid #aacbdc;font-weight:500}
#objetivo-oferta .subnav32 button[aria-pressed=true]{background:#124e79;color:white}
#objetivo-oferta #type-plan th{white-space:normal;vertical-align:top}
#objetivo-oferta #type-plan th button{border-radius:50%;padding:0;min-height:21px;width:21px;background:white}
#recover32 td:last-child{white-space:normal;min-width:9rem;max-width:22rem} #recover32 th{white-space:nowrap} #recover32 button{padding:0;width:22px;border-radius:50%;background:white;color:#154669}
</style>
<nav class="nav32" id="lines32" aria-label="Operación de captación">
<button type="button" data-line32="arriendo">Arriendos</button>
<button type="button" data-line32="venta">Ventas</button>
</nav>
<nav class="nav32" aria-label="Necesidades de captación">
<?php foreach($sections32 as $num32=>[$title32]):?>
<button type="button" data-tab32="<?= $num32 ?>">3.2.<?= $num32 ?> <?= $h($title32) ?></button>
<?php endforeach ?>
</nav>
<p data-source="venta" class="explanation" hidden>Ventas se mide en tareas de anuncios. Una persona puede generar varias. La estimación es preliminar.</p>
<?php foreach($sections32 as $num32=>[, $question32,$help32]):if(in_array($num32,[3,4],true))continue;?>
<details class="guide32" data-page32="<?= $num32 ?>" hidden><summary><?= $h($question32) ?> <span aria-label="Ayuda">?</span></summary><p><?= $h($help32) ?></p></details>
<?php endforeach ?>
<div data-page32="1" hidden>
<h3>Objetivo de SKC</h3>
<p>Identificar qué inmuebles necesitamos captar después de aprovechar la oferta disponible y revisar las fichas recuperables. La necesidad inmediata mide faltantes de inventario. El presupuesto mide incorporaciones durante todo el período.</p>
<p><b>Alcance.</b> Se cruzan los anuncios consultados del período histórico con el inventario al corte operativo. Un mixto puede servir para cada operación. No sume las dos líneas.</p>
<p data-source="arriendo">Cada búsqueda de arriendo se asigna a su primer anuncio identificable. Los empates o casos sin referencia quedan pendientes de asignación.</p>
<p><b>Lectura para Mercadeo.</b> Empiece por el balance, compruebe las renovaciones y revise la reposición. Contraste los perfiles prioritarios con las solicitudes abiertas antes de encargar la captación. Las campañas se gestionan en Acciones de Mercadeo y los responsables en Plan y seguimiento.</p>
</div>
<div data-page32="3" hidden>
<section class="guide32">
<h3>3.2.3 · Inventario recuperable · <span id="line323" style="border:0;padding:0"><?= $h($line==="venta"?"Ventas":"Arriendos") ?></span></h3>
<p><strong>Objetivo de SKC.</strong> Antes de buscar nuevos propietarios, determine qué faltantes del 3.2.2 podrían cubrirse reactivando fichas que ya tenemos. La prioridad depende del faltante del perfil, no de cuántas fichas vencieron.</p>
<details><summary>Generalidades · alcance, cálculo y ejemplo <span>?</span></summary>
<p><b>Qué se incluye.</b> Fichas disponibles que Comercial bloqueó por actualización vencida y coinciden en barrio, tipo, estrato o uso y rango de precio con un perfil estimable. Se excluyen conflictos, otros bloqueos y, en arriendo, contratos vigentes. Un mixto puede aparecer en ambas líneas. No sume las líneas.</p>
<p><b>Cómo se calcula.</b> Reste los cupos cubiertos al objetivo de cada perfil. Tome el menor entre ese faltante y las vencidas compatibles. Si hacen falta dos y hay cinco vencidas, hay dos cupos potenciales y tres alternativas. Todavía no se ha recuperado ninguna.</p>
<p><b>Cómo decidir.</b> Compruebe la solicitud, área, amoblamiento y condiciones. Confirme con el propietario la disponibilidad y el precio. Solo cuente la ficha cuando Comercial vuelva a habilitarla. Si cambia de rango o se descarta, actualice el balance antes de captar. Las demás fichas se consultan en 3.1.3.</p>
</details></section>
</div>
<div data-page32="4" hidden>
<section class="guide32"><h3>3.2.4 · Necesidades de reposición · <b id="line324"></b></h3>
<p><strong>Objetivo.</strong> Identificar qué oferta conviene reemplazar sin volver a sumar los cupos de captación del 3.2.2. Salidas del <?= $h($strategy32['from']??'—') ?> al <?= $h($strategy32['to']??'—') ?>. Oferta al <?= $h($strategy32['referenceDate']??'—') ?>.</p>
<details><summary>Cómo interpretar el cruce <span>?</span></summary>
<p>Cada inmueble cuenta una vez por su última salida comercial fechada. Arrendado y vendido pueden incluir negocios de terceros. Se excluyen retiros sin motivo comercial comprobado. Una ficha que vuelve a estar disponible en la misma línea se separa antes de buscar reemplazo.</p>
<p>Se compara barrio, tipo, estrato o uso y rango de precio de ficha. El precio puede haber cambiado desde la salida. Se toma el menor entre las salidas sin retorno del perfil y sus cupos prioritarios. Por ejemplo, tres salidas y un cupo prioritario justifican una reposición ya incluida. La coincidencia no confirma cuál fue el reemplazo físico.</p>
<p>Compruebe primero las renovaciones y los pendientes del 3.2.3. Sin perfil estimable, revise solicitudes y rotación antes de proponer captaciones adicionales. El año y mes determinan el período de salidas del año anterior.</p></details></section>
<nav class="nav32 subnav32" aria-label="Reposición"><button type="button" id="summary324">Salidas de vitrina</button><button type="button" id="match324">Qué reponer</button><button type="button" id="unmatched324">Sin perfil estimable</button><button type="button" id="detail324">Detalle por código</button></nav>
<p id="status324" aria-live="polite"></p>
<label id="axis324">Desglosar por <select id="exit-axis32"><option value="1">Tipo</option><option value="0">Barrio</option><option value="2">Mes de salida</option><option value="3">Estrato o uso</option><option value="4">Rango de precio</option></select></label>
<label id="find324" hidden>Buscar código, barrio o tipo <input id="filter324" type="search"></label>
<div id="research324" hidden>
<details class="guide32"><summary>¿Cómo seleccionar una reposición piloto? <span>?</span></summary>
<p>Se excluyen retornos y perfiles ya estimados en el balance. Cada valor por m² usa el precio de ficha dividido por el área, sin lotes ni áreas en revisión. No acredita el precio de cierre. Los días corresponden al último intervalo de vitrina. Una mediana describe el grupo y no sustituye la revisión individual.</p>
<p>Propuesta de análisis. Se compara con al menos tres salidas distintas de la misma línea, segmento y tipo, con área del 80 al 120 % y amoblamiento coincidente en vivienda. La referencia incluye otros barrios. Se exige valor por m² al menos igual a la mediana y plazo igual o inferior a la mediana, con tope de 90 días en arriendo y 180 en venta. Se apartan valores superiores al doble o inferiores a la mitad de la mediana. Sin datos suficientes se revisa la ficha.</p>
<p>Antes de reponer, contraste comparables del barrio, uso, disponibilidad, valor real y solicitudes vigentes. Un candidato solo orienta la investigación y no genera una orden de captación. Una salida de terceros tampoco equivale a un negocio SKC.</p></details>
<div class="nav32"><label>Segmento <select id="segment324"><option value="">Todos</option><option>Comercio</option><option>Vivienda E5</option><option>Vivienda E6</option><option>Otros</option></select></label><label><input type="checkbox" id="pilot324"> Solo candidatos a piloto</label></div>
</div>
<div id="exits32"></div>
</div>
