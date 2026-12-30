<?php
use App\Services\AdvisorReview as PortalReview;
$periodExpense=static function(array $values)use($m){
    if($m)return $values[$m]??null;
    return count($values)===12&&!in_array(null,$values,true)?array_sum($values):null;
};
$expenseText=static fn($value)=>$value===null?'Pendiente':'$ '.$fmtGoal($value);
$referenceOnly=empty($channelAds)&&!empty($nextChannelAds);
$shownAds=$referenceOnly?$nextChannelAds:($channelAds??[]);
$adYear=$referenceOnly?$year+1:$year;
$adBudget=$periodExpense($shownAds['months']??[]);
$adText=static fn($i)=>isset($shownAds['by'][$i])?$expenseText($periodExpense($shownAds['by'][$i])):'Sin partida propia';
$withRent=$scope!=='venta';
$withSale=$scope!=='arriendo';
$portals=$withSale?\App\Services\MarketSalesTargets::portals($salesTargets??[],$m):[];
$baseline=array_sum($portals['history']??[]);
$baseMonths=!empty($salesTargets)?reset($salesTargets)['cut']??0:0;
$multiple=$baseline&&$baseMonths&&$totals['marketing']!==null?$totals['marketing']*$baseMonths/($baseline*($m?1:12)):null;
$combined=static fn($a,$b)=>isset($a,$b)?$a+$b:null;
$actions=[
    ['Rotar portadas de inmuebles sin consultas y medir solicitudes por anuncio a 14 días.','Destacar inmuebles con precio confirmado. Comparar visitas y ofertas por ficha antes de renovar.'],
    ['Crear páginas por barrio y canon. Contar búsquedas únicas desde formularios y WhatsApp.','Separar compra de arriendo en el formulario. Registrar zona, presupuesto y financiación antes de asignar.'],
    ['Usar destacados en segmentos con oferta disponible. Medir solicitudes que pasan a estudio.','Reservar ascensos para fichas con consultas y sin visitas. Medir visitas y ofertas por ascenso.'],
    ['Corregir duplicados y avisos desactualizados. Medir contactos por anuncio visible.','Verificar precio y enlace en cada destino. Atribuir al primer origen comprobado y medir visitas por comprador.'],
    ['Reactivar con autorización las búsquedas con nueva oferta y medir estudios obtenidos.','Separar Mercado Libre, redes y pauta por campaña. Medir compradores únicos, ofertas y costo por comprador.']
];
?>
<h3 id="presupuesto-portales" style="scroll-margin-top:var(--bar-height,190px);margin-top:22px">Portales y canales digitales · <?= $h($goalPeriod) ?></h3>
<details><summary>Seguimiento del 1.3 · 5 pendientes de cierre · Prioridad alta en visitas</summary>
<div class="scroll"><table class="growth-board"><thead><tr><th>Frente</th><th>Responsable propuesto</th><th>Evidencia para cerrar</th></tr></thead><tbody>
<tr><td>Cotizaciones y visitas · requerimiento preparado</td><td>Ingeniería y Supervisión Comercial</td><td>Probar la obligación automática de gestionar visita tras cotizar, revisar rechazos con evidencia y contar solo visitas realizadas. Reasignar pendientes de personal retirado.</td></tr>
<tr><td>Vallas · medir resultados</td><td>Mercadeo</td><td>Identificar la ubicación y vincular contactos, visitas y cierres con el costo de cada valla.</td></tr>
<tr><td>Impresos y revista Esencia · rediseñar</td><td>Mercadeo y Gerencia</td><td>Aprobar el nuevo formato y medir contactos por edición mediante QR propio.</td></tr>
<tr><td>Publicidad digital · completar atribución</td><td>Mercadeo e Ingeniería</td><td>Seguir una campaña desde su enlace hasta Llamadas, visita y negocio. Cuantificar registros sin origen.</td></tr>
<tr><td>Rentabilidad por medio · conciliar</td><td>Contabilidad y Mercadeo</td><td>Conciliar facturas y ejecución por canal frente al presupuesto. Separar arriendos y ventas sin duplicar costos compartidos.</td></tr>
</tbody></table></div></details>
<p>Publicidad de la empresa · Presupuesto <?= $adYear ?> · <b><?= $expenseText($adBudget) ?></b> · Cuenta 51951505. Los importes siguen el calendario de pagos.</p>
<?php if($referenceOnly): ?><p>Sin desglose por proveedor para <?= $year ?>. La columna de costos muestra el presupuesto <?= $adYear ?> como referencia para el mismo período. No representa gasto ejecutado en <?= $year ?>.</p><?php endif ?>
<?php if($withSale):?>
<p><b>Ventas · <?= $fmtGoal($totals['marketing']) ?> compradores y <?= $fmtGoal($totals['digitalOffers']) ?> ofertas de compra.</b>
<?php if($multiple!==null):?>
Ritmo mensual necesario de <?= number_format($totals['marketing']/($m?1:12),1,',','.') ?> frente a <?= number_format($baseline/$baseMonths,1,',','.') ?> en la base histórica (<?= number_format($multiple,2,',','.') ?> veces).
<?php else:?>Distribución pendiente de historial por canal y metas verificables.<?php endif ?></p>
<?php endif ?>
<div class="scroll"><table class="growth-board" aria-label="Plan de portales y publicidad">
<thead><tr><th>Canal</th><?php if($withRent):?><th>Arriendo · tareas</th><?php endif ?>
<?php if($withSale):?><th>Venta · compradores</th><th>Venta · ofertas</th><?php endif ?>
<?php if($scope==='total'):?><th>Oportunidades</th><?php endif ?><th>Presupuesto empresa <?= $adYear ?> · COP</th></tr></thead>
<tbody>
<?php foreach(PortalReview::CHANNELS as $i=>$channel):
$series=$model['plan'][$i]??[];
$expected=$m?($series[$m-1]??null):(count($series)===12?array_sum($series):null);
$buyers=$portals['marketing'][$i]??null;
?>
<tr><td><?= $h($channel) ?></td><?php if($withRent):?><td><?= $fmtGoal($expected) ?></td><?php endif ?>
<?php if($withSale):?><td><?= $fmtGoal($buyers) ?></td><td><?= $fmtGoal($portals['digitalOffers'][$i]??null) ?></td><?php endif ?>
<?php if($scope==='total'):?><td><b><?= $fmtGoal($combined($expected,$buyers)) ?></b></td><?php endif ?>
<td><?= $adText($i) ?></td></tr>
<?php endforeach ?>
<?php if(isset($shownAds['by'][5])):?><tr><td>Publicidad compartida y reserva</td><td colspan="<?= $scope==='total'?4:($withSale?2:1) ?>">—</td><td><?= $adText(5) ?></td></tr><?php endif ?>
</tbody>
<tfoot><tr><th>Total</th><?php if($withRent):?><th><?= $fmtGoal($digital) ?></th><?php endif ?>
<?php if($withSale):?><th><?= $fmtGoal($totals['marketing']) ?></th><th><?= $fmtGoal($totals['digitalOffers']) ?></th><?php endif ?>
<?php if($scope==='total'):?><th><?= $fmtGoal($combined($digital,$totals['marketing'])) ?></th><?php endif ?>
<th><?= $expenseText($adBudget) ?></th></tr></tfoot>
</table></div>
<?php require __DIR__.'/mercados_reparto.php'; ?>
<?php if($withSale):?>
<small>Propuesta según el origen de los tickets de venta. Las ofertas son un avance de los compradores y no se suman como oportunidades.</small>
<?php endif ?>
<details><summary>Acciones de Mercadeo por canal · <?= $h($goalPeriod) ?></summary>
<div class="scroll"><table><thead><tr><th>Canal</th><?php if($withRent):?><th>Arriendos</th><?php endif ?><?php if($withSale):?><th>Ventas</th><?php endif ?></tr></thead>
<tbody><?php foreach(PortalReview::CHANNELS as $i=>$channel):?>
<tr><td><?= $h($channel) ?></td><?php if($withRent):?><td class="wrap"><?= $h($actions[$i][0]) ?></td><?php endif ?>
<?php if($withSale):?><td class="wrap"><?= $h($actions[$i][1]) ?></td><?php endif ?></tr>
<?php endforeach ?></tbody></table></div></details>
<?php if($withSale&&$baseline):?>
<details><summary>¿Alcanzan los cupos y la pauta para Ventas?</summary>
<p>Fuente · Tickets de venta de enero a <?= $h($months[$baseMonths]??$baseMonths) ?> de <?= $year-1 ?>.
<?php foreach(PortalReview::CHANNELS as $i=>$channel):?><?= $h($channel) ?> (<?= $portals['history'][$i] ?>) · <?php endforeach ?> Total <?= $baseline ?>.</p>
<p>Se usa la participación de cada canal por consultor para distribuir sus compradores y ofertas. Se mantienen los totales anuales al repartirlos por mes. El historial mide el origen registrado, sin demostrar la capacidad futura.</p>
<p><b>Viabilidad pendiente de confirmar.</b> Validar con el proveedor los cupos activos para venta y medir compradores únicos por anuncio. Para comprobar el presupuesto, dividir la pauta asignada a Ventas por su costo real por comprador y sumar los contactos orgánicos sin duplicarlos. Comparar el resultado con la meta del período.</p>
</details>
<?php endif ?>
<?php require __DIR__.'/mercados_capacidad.php'; ?>
<?php if($scope!=='venta'&&$year>=2027)require __DIR__.'/mercados_canales_plan.php'; ?>
