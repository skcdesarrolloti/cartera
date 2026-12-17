<section class="panel" data-investment-panel="reconciliation" hidden>
<h2 class="h4">3. Conciliación de <?php echo $historyYear; ?> · por mes y por inversión</h2>
<p>Primero conciliamos la ejecución de <?php echo $historyYear; ?>. Después comparamos alternativas para <?php echo $year; ?>. El P&amp;G se consulta directamente; los extractos y la identificación del auxiliar se conservan en un registro independiente.</p>
<p class="alert alert-warning">El auxiliar identifica fechas, terceros y comprobantes; todavía debe verificarse qué encargo corresponde a cada inversión. No se reparte automáticamente el ingreso. Una estimación de intereses no prueba su causación contable. Mes abierto, sin soporte o sin identificar queda pendiente, nunca se convierte en cero.</p>
<div id="investment-ledger-review"></div>
<h3 class="h5">Último corte documentado de cada inversión</h3><div id="investment-history-positions"></div>
<h3 class="h5 mt-4">Ingreso contable mensual y valores por identificar</h3><div id="investment-history-summary"></div>
<p class="help">«Por identificar» = ingreso del P&amp;G menos ingresos identificados mediante el auxiliar, en la misma presentación contable. Los rendimientos documentados se muestran aparte, netos de comisión interna y antes de retención. No se comparan importes netos con ingresos brutos sin identificar su comisión.</p>
<h3 class="h5">Conciliación de cada inversión y fechas de los soportes</h3>
<form id="investment-history-form" action="<?php echo $h($url); ?>" method="post">
<div id="investment-history-instruments"></div>
<?php if(!$readOnly): ?><button type="submit" class="btn btn-primary">Guardar solo conciliación de <?php echo $historyYear; ?></button><?php endif; ?>
<p id="investment-history-status" class="help" role="status">Base independiente: <?php echo $historySnapshot?'versión '.(int)$historySnapshot['id'].' · '.$h($historySnapshot['created_at']):'sin distribución por auxiliar guardada'; ?>. No guarda ni recalcula el presupuesto aprobado de <?php echo $year; ?>.</p>
</form>
<details class="border rounded p-3 mt-3"><summary>Comisiones del P&amp;G 53051505 · pendientes de identificar</summary><p>Esta cuenta contiene otras comisiones bancarias. Solo se asigna a una inversión el gasto confirmado en su auxiliar; la comisión interna del fondo no se toma automáticamente como gasto ya contabilizado.</p><div id="investment-history-fees"></div></details>
<details class="border rounded p-3 mt-3"><summary>Ayuda: causado, cobrado y acumulado</summary><p>Contabilizado: valor efectivamente identificado en el auxiliar, por período y comprobante. Documentado: rendimiento del extracto de ese período. Cobrado: intereses recibidos o disponibles fuera de la inversión; no incluye devolución del capital. Acumulado en fiducia: rendimiento que permanece en el saldo. Estimación del CDT: distribución matemática del interés certificado, pendiente de contrastar con la causación real y la convención del banco.</p><p>En el CDT, el pago de abril de 2027 incluye intereses generados en 2026 y 2027: no se reconoce de nuevo todo el cobro como ingreso de 2027. Diciembre de 2026 sigue pendiente mientras no esté cerrado y respaldado. Los saldos inicial y final de una fiducia requieren considerar aportes y retiros: su diferencia sola no demuestra el rendimiento.</p></details>
</section>
