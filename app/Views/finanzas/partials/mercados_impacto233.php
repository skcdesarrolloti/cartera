<nav aria-label="Detalle del impacto económico">
<?php foreach(['guia'=>'2.3.3.1 Generalidades','datos'=>'2.3.3.2 Valor por causa','simular'=>'2.3.3.3 Recuperación potencial'] as $sub23=>$title23): ?>
<button type="button" data-impact23="<?= $sub23 ?>" aria-controls="impact23-<?= $sub23 ?>" aria-pressed="<?= $sub23==='datos'?'true':'false' ?>"><?= $title23 ?></button>
<?php endforeach ?>
</nav>
<div id="impact23-guia" hidden>
<h3>¿Cuánto valor representan las búsquedas perdidas?</h3>
<p><b>Objetivo de SKC.</b> Estimar la magnitud económica de las necesidades sin atender y evaluar qué ingreso podría generar una mejora en la conversión.</p>
<p><b>Alcance.</b> Cada búsqueda perdida aporta un único tope declarado en pesos. Se excluyen precios de anuncios, montos inferidos y registros sin un máximo válido. La cobertura indica cuántos casos tienen valor frente al total de pérdidas de la misma causa.</p>
<p><b>Cómo interpretar el informe.</b> <?= $sales?'El precio máximo de compra expresa la capacidad indicada por el comprador. La comisión depende del valor de cierre y del acuerdo de intermediación.':'El canon máximo es mensual. Hay que aclarar si incluye administración del edificio. Para estimar los honorarios de SKC se requiere el canon pactado, la tarifa y los meses efectivos de administración.' ?></p>
<p><b>Ejemplo ilustrativo.</b> Si 2 de 20 pérdidas tienen presupuesto, la cobertura es del 10 %. El promedio describe esos dos casos. Aplicarlo a los otros 18 supondría que son comparables sin haberlo verificado.</p>
<p><b>Utilidad para Mercadeo.</b> Compare frecuencia, evidencia y valor disponible. Valide con Comercial si la necesidad sigue vigente y con Financiera el ingreso por negocio. La simulación no modifica metas ni recupera automáticamente clientes.</p>
</div>
<div id="impact23-datos">
<h3><?= $sales?'Precio máximo de compra':'Canon máximo mensual' ?> · COP <?= $explainer('Suma de los topes declarados en las búsquedas perdidas. Excluye montos inferidos de notas o anuncios. No representa ingresos, comisiones ni negocios garantizados.') ?></h3>
<p><strong><?= $n23?'$ '.$number($sum23):'Sin base monetaria' ?></strong> · <?= $n23 ?> de <?= $lost ?> pérdidas con tope registrado. Quedan <?= $lost-$n23 ?> sin valorar.</p>
<p>El presupuesto del cliente es una referencia. Falta determinar el ingreso de SKC. Un guion indica que no hay valor declarado utilizable.</p>
<div class="scroll23"><table><thead><tr><th>Causa</th><th>Con tope / pérdidas <?= $explainer('Búsquedas perdidas con presupuesto máximo declarado en pesos frente a todas las pérdidas de esa causa.') ?></th><th>Suma de topes <?= $explainer('Suma un máximo por búsqueda con dato. El guion indica que falta el valor.') ?></th><th>Promedio con dato <?= $explainer('Suma de topes dividida entre búsquedas con tope. Sirve para orientar el rango de precios solo de este grupo.') ?></th></tr></thead><tbody>
<?php foreach($counts as $k23=>$qty23):$v23=$money23[$k23]??null; ?>
<tr><td><?= $causes[$k23] ?></td><td><?= $v23['n']??0 ?> / <?= $qty23 ?></td><td><?= $v23?'$ '.$number($v23['sum']):'—' ?></td><td><?= $v23?'$ '.$number($v23['sum']/$v23['n']):'—' ?></td></tr>
<?php endforeach ?></tbody></table></div>
</div>

<div id="impact23-simular" hidden>
<h3>Escenario para <?= $year+1 ?> · <?= $sales?'Ventas':'Arriendos' ?></h3>
<?php $pending233=$counts['pendiente']; $reported233=$money23['pendiente']['n']??0; ?>
<p class="card"><strong>Sin causa clara · <?= $number($pending233) ?> búsquedas</strong> · <?= $number($reported233) ?> con tope declarado y <?= $number($pending233-$reported233) ?> sin valorar. Un presupuesto expresa la necesidad del cliente. Para valorar un cierre use el ingreso propio de SuCasa.</p>
<p>Si en un período equivalente a <?= $h($range) ?> de <?= $year ?> se repitiera el volumen de pérdidas, ¿qué ocurriría si evitáramos una parte? Esta simulación supone negocios adicionales. No acredita que los clientes anteriores sigan buscando.</p>
<div class="axes23">
<label>Causa de referencia<select id="scope233">
<?php if($pending233): ?><option value="<?= $pending233 ?>">Sin causa clara (<?= $number($pending233) ?>)</option><?php endif ?>
<option value="<?= $lost-$counts['pendiente'] ?>">Todas las causas identificadas (<?= $number($lost-$counts['pendiente']) ?>)</option>
<?php foreach($counts as $code23=>$qty23): if($code23==='pendiente'||!$qty23)continue; ?>
<option value="<?= $qty23 ?>"><?= $h($causes[$code23]) ?> (<?= $number($qty23) ?>)</option>
<?php endforeach ?>
</select></label>
<label>Calcular por<select id="mode233"><option value="rate">Porcentaje de recuperación</option><option value="units">Número de negocios</option></select></label>
<label id="rateLabel233">Pérdidas evitadas (%) <input id="rate233" type="number" min="0" max="100" step="any" placeholder="Ingrese un supuesto"></label>
<label id="unitsLabel233" hidden>Negocios recuperados<input id="units233" type="number" min="0" step="1"></label>
<label>Ingreso de SKC por <?= $sales?'venta (COP)':'contrato al mes (COP)' ?> <input id="fee233" type="number" min="0" step="any" placeholder="Según Financiera"></label>
<?php if(!$sales): ?><label>Meses cobrados en <?= $year+1 ?> por contrato <input id="months233" type="number" min="1" max="12" step="1" placeholder="1 a 12"></label>
<label>Derechos por contrato (COP, una vez)<input id="rights233" type="number" min="0" step="any" value="0"></label><?php endif ?>
</div>
<p class="card" id="estimate233" role="status"></p>
<p><b>Método.</b> Pérdidas del grupo seleccionado × porcentaje supuesto = negocios esperados. Para una meta entera elija número de negocios. Multiplique los negocios por <?= $sales?'la comisión efectiva de SKC por venta.':'el honorario mensual de SKC y los meses efectivamente cobrados en el año. Sume los derechos una sola vez por contrato si aplican.' ?> Ingrese ingresos brutos de SKC antes de gastos. Los valores se usan solo en esta vista.</p>
<p>Los grupos con y sin causa identificada son independientes. En 2.3.2.4 verifique vigencia, duplicados y cierres posteriores antes de retomar una búsqueda. Cuente cada negocio una vez y concilie el recaudo con Financiera. Evite sumar recuperaciones ya incluidas en el presupuesto.</p>
</div>
