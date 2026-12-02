<?php
$fcIndirectGap=$flowRead('conciliacion_indirecta');$fcDirectGap=$flowRead('conciliacion_directa');
$fcReconciled=$fcIndirectGap!==null&&$fcDirectGap!==null&&abs($fcIndirectGap)<=0.01&&abs($fcDirectGap)<=0.01;
?>
<section class="card shadow-sm mb-3" id="fc-reparto" data-conciliado="<?php echo $fcReconciled?'1':'0'; ?>"><div class="card-body">
<h2 class="h5">Lectura final: qué cifra podemos estudiar para dividendos</h2>
<p>El saldo de efectivo del corte es <strong><?php echo $flowShow($flowFinal); ?></strong>. No se presenta como dinero disponible para socios: primero deben separarse recursos de terceros y restringidos, obligaciones, inversiones, deuda y un margen de liquidez.</p>
<div class="alert <?php echo $fcReconciled?'alert-info':'alert-warning'; ?> small">
<?php if(!$fcReconciled): ?><strong>Con este informe todavía no se propone un importe de reparto.</strong> Hay conciliaciones pendientes o información insuficiente. Diferencia indirecta: <?php echo $flowShow($fcIndirectGap); ?>; directa: <?php echo $flowShow($fcDirectGap); ?>. Estas diferencias no se convierten en caja ni en ajustes.
<?php else: ?><strong>Los dos métodos coinciden aritméticamente con el efectivo.</strong> Falta verificar propiedad y disponibilidad del dinero, movimientos efectivos y compromisos futuros antes de estudiar un reparto.<?php endif; ?>
</div>
<ol class="small"><li><strong>Conciliar:</strong> verificar efectivo, métodos, períodos y clasificación; distinguir estimación de pago real.</li><li><strong>Proyectar:</strong> próximos 12 meses sin el nuevo dividendo, después de cobros, pagos, impuestos, CAPEX y capital de deuda; identificar el menor cierre y fechas críticas.</li><li><strong>Reservar:</strong> conservar el mínimo acordado y excluir efectivo ajeno o restringido.</li><li><strong>Limitar:</strong> comparar el techo de caja con utilidades legalmente distribuibles verificadas y restricciones contractuales; evaluar escenarios adversos y aprobación.</li></ol>
<details class="border rounded p-3"><summary class="fw-semibold">Ejercicio opcional de liquidez · pago único inmediato, sin guardar</summary>
<p class="small mt-3">Ingresa supuestos verificados o ficticios. No se rellenan con el saldo contable del informe ni se guardan. Es una comprobación numérica para estudiar un pago único hoy; un calendario de cuotas requiere comprobar sus pagos mes a mes. La proyección debe considerar la destinación de la deuda y escenarios adversos.</p>
<form id="fc-liquidez-form" novalidate><div class="row g-3">
<?php foreach (['own'=>['Caja propia libre hoy','Conciliación bancaria: excluye terceros y restricciones.'], 'lowest'=>['Menor cierre proyectado sin nuevo dividendo','Mínimo de los próximos 12 cierres, con inversiones, deuda y obligaciones ya incluidas. Puede ser negativo.'], 'minimum'=>['Caja mínima a conservar','Margen de seguridad acordado; no es una tasa fija del aplicativo.'], 'profit'=>['Utilidad legalmente distribuible verificada','No es la utilidad de un mes ni todo el patrimonio. Requiere revisión contable y societaria.']] as $key=>$info): ?><div class="col-md-6"><label class="form-label small" for="fc-liq-<?php echo $key; ?>"><?php echo $h($info[0]); ?> (COP)</label><input type="number" class="form-control" id="fc-liq-<?php echo $key; ?>" min="<?php echo $key==='lowest'?'-1000000000000':'0'; ?>" max="1000000000000" step="0.01" required><div class="form-text"><?php echo $h($info[1]); ?></div></div><?php endforeach; ?>
</div></form>
<p class="small mt-3">Techo de caja = máximo(0, menor(caja propia libre hoy, menor cierre proyectado) − caja mínima). Importe ilustrativo a estudiar = menor(techo, utilidad distribuible). No se vuelven a restar las inversiones o la deuda que ya están dentro de la proyección.</p>
<div class="alert alert-light border small mb-0" id="fc-liq-result" role="status" aria-live="polite">Completa los cuatro supuestos para ver la operación. Vacío no equivale a cero.</div>
<p class="small text-muted mt-2 mb-0">El resultado nunca es una aprobación ni una garantía de liquidez. No elige una política de dividendos, no comprueba vencimientos intrames y no reemplaza las validaciones pendientes del informe.</p>
</details>
</div></section>
<script><?php readfile(__DIR__.'/flujo_liquidez.js'); ?></script>
