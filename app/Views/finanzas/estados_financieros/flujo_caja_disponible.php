<?php
$caSource = (new \App\Services\CashAvailableSourceService())->build((array)$flujoCajaReport);
$caMoney = static fn(?float $value): string => $value === null ? 'Pendiente de identificar' : '$'.number_format($value, 2, ',', '.');
$caCut = (int)$selectedMonth >= 1 && (int)$selectedMonth <= 12 ? sprintf('%04d-%02d', (int)$selectedYear, (int)$selectedMonth) : '';
?>
<section id="flujo-disponible-panel" role="tabpanel" aria-labelledby="flujo-disponible-tab" tabindex="0" hidden>
<div class="card shadow-sm mb-3"><div class="card-body">
<h2 class="h4">Caja disponible · ¿qué dinero podemos utilizar?</h2>
<p><strong><?php echo $h($flujoPeriodoActualLabel); ?> · Perfil <?php echo $h(strtoupper((string)$selectedIncomeProfile)); ?></strong>. Se consulta el cierre, aunque el flujo histórico esté en modo mensual o acumulado. Todos los importes están en COP.</p>
<div class="alert alert-warning small"><strong>Revisión provisional.</strong> El saldo contable no acredita caja propia libre. La separación de terceros, restricciones y vencimientos sigue pendiente de soportes. Diferencia del método indirecto: <strong><?php echo $caMoney($caSource['gap']); ?></strong>. Esa diferencia se investiga por separado; no se resta de bancos ni se usa para ajustar el patrimonio.</div>
<div class="row g-3 mb-3">
<?php foreach (['own'=>'Caja propia identificada', 'commitments'=>'Compromisos propios próximos', 'margin'=>'Margen después de compromisos y reserva'] as $key=>$title): ?>
<div class="col-md-4"><div class="border rounded p-3 h-100"><div class="small text-muted"><?php echo $h($title); ?></div><div class="h5 mt-2" id="ca-card-<?php echo $key; ?>">Pendiente de identificar</div><div class="small" data-ca-card-note>Faltan soportes y revisión.</div></div></div>
<?php endforeach; ?>
</div>
<p class="mb-0">Efectivo contable del informe: <strong><?php echo $caMoney($caSource['cash']); ?></strong>. No se han deducido las cuentas 28 ni se ha añadido la cartera como si estuviera cobrada.</p>
</div></div>

<details class="card shadow-sm mb-3"><summary class="card-header fw-semibold">1. Ver las cuentas y los soportes que faltan</summary><div class="card-body">
<h3 class="h6">Caja y bancos · detalle utilizado por el flujo</h3>
<p class="small">Fuente: trazabilidad del grupo 11 del informe y perfil consultados. Conserva los importes y la selección del lector actual; no reconstruye el catálogo ni certifica conciliación bancaria. Si NIIF y Gerencial muestran alcances distintos, deben revisarse sus cuentas antes de concluir cuánto dinero pertenece a la empresa.</p>
<div class="table-responsive"><table class="table table-sm small"><thead><tr><th>Cuenta</th><th>Descripción</th><th class="text-end">Saldo al corte</th></tr></thead><tbody>
<?php foreach ($caSource['rows'] as $row): ?><tr><td><?php echo $h((string)($row['cuenta_aux']??'')); ?></td><td><?php echo $h((string)($row['nombre']??'')); ?></td><td class="text-end"><?php echo $caMoney(is_numeric($row['saldo_actual']??null)?(float)$row['saldo_actual']:null); ?></td></tr><?php endforeach; ?>
<?php if ($caSource['rows'] === []): ?><tr><td colspan="3">Sin detalle disponible. No equivale a cero.</td></tr><?php endif; ?>
<tr class="fw-semibold"><th colspan="2">Suma del detalle disponible</th><td class="text-end"><?php echo $caMoney($caSource['detail_sum']); ?></td></tr>
</tbody></table></div>
<?php if (!$caSource['can_review']): ?><p class="text-danger small"><strong>No se habilita el ejercicio:</strong> falta el saldo o su detalle, el saldo es negativo o la suma difiere del total. Diferencia total menos detalle: <?php echo $caMoney($caSource['detail_difference']); ?>. Revisa fuentes, alcance y selección de cuentas; no se completa con un ajuste.</p><?php endif; ?>
<h3 class="h6 mt-3">Referencias para investigar · no se suman ni se restan de bancos</h3>
<div class="table-responsive"><table class="table table-sm small"><thead><tr><th>Cuenta</th><th>Saldo en el detalle del corte</th><th>Qué debemos aclarar</th></tr></thead><tbody>
<?php foreach (['13802001'=>'Separar anticipos propios pagados a propietarios pendientes de recobro y cartera administrada. Se necesitan contrato, propietario, afianzadora, pago y recuperación. No es efectivo disponible.', '28150501'=>'Relacionar la obligación con propietarios y los fondos que la respaldan. No se deduce su saldo completo de bancos.', '28150504'=>'Referencia para cortes posteriores: consultar su auxiliar cuando esté cargado; no se trasladan movimientos históricos automáticamente.'] as $code=>$explanation): ?>
<tr><th><?php echo $h((string)$code); ?></th><td><?php echo isset($caSource['references'][$code])?$caMoney($caSource['references'][$code]['value']):'No aparece en este detalle; verificar fuente y corte.'; ?></td><td><?php echo $h($explanation); ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<h3 class="h6 mt-3">Qué debe entregar Contabilidad / Tesorería</h3>
<ul class="small mb-0"><li>Auxiliares de caja y bancos, extractos y conciliaciones al mismo corte, identificando partidas pendientes.</li><li>Relación del dinero de terceros contenido en esos saldos: banco, propietario o contrato, obligación y soporte. Identificar aparte obligaciones con terceros sin fondos suficientes.</li><li>Restricciones sobre dinero propio y sus soportes; evitar volver a descontar fondos ya separados como de terceros.</li><li>Calendario de pagos propios: vencimiento, beneficiario, concepto, importe y estado. Excluir pagos ya realizados y obligaciones de terceros ya separadas.</li><li>Gerencia debe definir y respaldar la reserva mínima. No se presume un porcentaje ni se toma de las reservas contables.</li></ul>
</div></details>

<details class="card shadow-sm mb-3"><summary class="card-header fw-semibold">2. Revisar disponibilidad con datos declarados · sin guardar</summary><div class="card-body">
<p class="small">Esta hoja permite revisar la separación mientras llegan los soportes. Empieza vacía: un campo vacío significa pendiente, no cero. No cambia saldos, matriz, metas ni patrimonio. Los valores se pierden al recargar o consultar otro corte. No sustituye una conciliación ni autoriza pagos.</p>
<form id="ca-review-form" data-cash="<?php echo $caSource['can_review']?$h((string)$caSource['cash']):''; ?>" data-cut="<?php echo $h($caCut); ?>" autocomplete="off">
<fieldset <?php echo $caSource['can_review']?'':'disabled'; ?>>
<div class="row g-3">
<div class="col-md-6"><label class="form-label" for="ca-third">Parte del efectivo contable que pertenece a terceros (COP)</label><input type="number" id="ca-third" class="form-control" min="0" max="1000000000000" step="0.01"><div class="form-text">Solo fondos identificados dentro del saldo de bancos/caja; no el total de obligaciones de la cuenta 28.</div></div>
<div class="col-md-6"><label class="form-label" for="ca-third-source">Soporte y fecha de la separación y conciliación bancaria</label><input id="ca-third-source" class="form-control" maxlength="300" placeholder="Referencia del auxiliar, conciliación y fecha"></div>
<div class="col-md-6"><label class="form-label" for="ca-restricted">Restricciones sobre la caja propia (COP)</label><input type="number" id="ca-restricted" class="form-control" min="0" max="1000000000000" step="0.01"><div class="form-text">No incluir de nuevo fondos de terceros ni los pagos que registrarás abajo.</div></div>
<div class="col-md-6"><label class="form-label" for="ca-restricted-source">Soporte y fecha de las restricciones</label><input id="ca-restricted-source" class="form-control" maxlength="300" placeholder="Documento o revisión que respalda el importe, incluso si es cero"></div>
<div class="col-md-6"><label class="form-label" for="ca-days">Pagos próximos desde el cierre consultado</label><select id="ca-days" class="form-select"><option value="7">Próximos 7 días</option><option value="15">Próximos 15 días</option><option value="30" selected>Próximos 30 días</option></select><div id="ca-horizon" class="form-text"></div></div>
<div class="col-md-6"><label class="form-label" for="ca-commitments">Pagos propios pendientes dentro del intervalo (COP)</label><input type="number" id="ca-commitments" class="form-control" min="0" max="1000000000000" step="0.01"><div class="form-text">No se descuenta todo el pasivo corriente. No se incluyen entradas esperadas; se revisan en Caja proyectada.</div></div>
<div class="col-md-6"><label class="form-label" for="ca-commitments-source">Soporte del calendario y sus vencimientos</label><input id="ca-commitments-source" class="form-control" maxlength="300" placeholder="Relación completa de pagos propios del intervalo y fecha"></div>
<div class="col-md-6"><label class="form-label" for="ca-minimum">Reserva mínima de liquidez definida por Gerencia (COP)</label><input type="number" id="ca-minimum" class="form-control" min="0" max="1000000000000" step="0.01"></div>
<div class="col-md-6"><label class="form-label" for="ca-minimum-source">Soporte de la política de reserva</label><input id="ca-minimum-source" class="form-control" maxlength="300" placeholder="Responsable, decisión y fecha; no es una reserva del patrimonio"></div>
</div>
<label class="d-block small mt-3"><input type="checkbox" id="ca-confirm"> Declaro que revisé el saldo y la separación completa al corte, y que restricciones y pagos no duplican las deducciones. Las referencias de soporte se declaran; el aplicativo no ha validado esos documentos.</label>
<button type="reset" class="btn btn-outline-secondary btn-sm mt-3">Limpiar ejercicio</button>
</fieldset></form>
<div id="ca-diagnosis" class="alert alert-light border small mt-3 mb-0" role="status" aria-live="polite">Pendiente: completa los importes, sus soportes y la revisión. Los resultados serán provisionales y no se guardarán.</div>
<div id="ca-bridge" class="small mt-3" hidden></div>
</div></details>

<details class="card shadow-sm mb-3"><summary class="card-header fw-semibold">3. Cómo interpretar la caja disponible</summary><div class="card-body small">
<p><strong>Caja propia identificada = efectivo contable − fondos de terceros contenidos en ese efectivo.</strong> Caja propia sin restricciones = caja propia identificada − restricciones sobre fondos propios.</p>
<p><strong>Margen = caja propia sin restricciones − compromisos propios del intervalo − reserva mínima.</strong> Positivo significa margen aritmético en esta revisión; negativo significa que el dinero identificado no alcanza para cubrir compromisos y reserva conjuntamente. El desglose indica si falta para pagos o solo para conservar la reserva. No demuestra una pérdida contable.</p>
<p>El saldo para una proyección futura será la caja propia sin restricciones. Los compromisos se programarán como pagos; no se restarán antes y después. La reserva se contrastará con el saldo restante una sola vez.</p>
<p class="mb-0">La propiedad del dinero no cambia por elegir NIIF o Gerencial. Esta pantalla toma las fuentes del perfil consultado y deja pendientes las verificaciones. La cartera asegurada pendiente de recobro y las diferencias de conciliación no se convierten en efectivo. Un eventual faltante de respaldo de terceros debe revisarse por separado, aunque esta hoja muestre margen.</p>
</div></details>
<details class="card shadow-sm mb-3"><summary class="card-header fw-semibold">Consulta opcional · conservar liquidez antes de estudiar dividendos</summary><div class="card-body">
<?php require __DIR__.'/flujo_liquidez_reparto.php'; ?>
</div></details>
</section>
<script><?php readfile(__DIR__.'/flujo_caja_disponible.js'); ?></script>
