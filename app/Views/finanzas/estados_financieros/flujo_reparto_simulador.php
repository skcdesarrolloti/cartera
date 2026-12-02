<section id="dividendos-simulador" data-example-year="<?php echo min(2100, max(2000, (int)$selectedYear + 1)); ?>">
  <div class="card shadow-sm mb-3"><div class="card-body">
    <h2 class="h5">Capacidad de reparto — simulación de políticas</h2>
    <p>Compara las cuatro alternativas simultáneamente con los mismos supuestos. Cambia inversiones, financiación o pagos y observa cómo queda la caja de cada mes. Ninguna política viene seleccionada o recomendada.</p>
    <div class="alert alert-info small">Ejercicio independiente de la contabilidad. Ingresa supuestos o carga el ejemplo ficticio; no se utilizan automáticamente saldos de la empresa, no se guardan cambios ni se ajusta el patrimonio.</div>
    <div class="d-flex flex-wrap gap-2 mb-2">
      <button type="button" id="ds-example" class="btn btn-outline-primary">Cargar ejemplo ficticio</button>
      <button type="button" id="ds-clear" class="btn btn-outline-secondary">Limpiar supuestos</button>
    </div>
    <p class="small mb-0" id="ds-origin">Sin supuestos cargados. No hay una política predeterminada.</p>
  </div></div>

  <?php require __DIR__ . '/dividendos_guia.php'; ?>
  <form id="ds-form" novalidate>
    <div class="card shadow-sm mb-3"><div class="card-body">
      <h3 class="h6">1. Supuestos comunes del ejercicio</h3>
      <div class="row g-3">
        <div class="col-sm-6 col-lg-3"><label for="ds-year" class="form-label">Año del ejercicio</label><input id="ds-year" class="form-control" type="number" min="2000" max="2100" step="1" required><div class="form-text">Año del presupuesto que deseas evaluar.</div></div>
        <div class="col-sm-6 col-lg-3"><label for="ds-initial" class="form-label">Caja inicial propia y libre (COP)</label><input id="ds-initial" class="form-control" type="number" min="0" max="1000000000000" step="0.01" required><div class="form-text">Caja propia al inicio de enero, conciliada y sin recursos de terceros ni restricciones.</div></div>
        <div class="col-sm-6 col-lg-3"><label for="ds-profit" class="form-label">Utilidad distribuible del supuesto (COP)</label><input id="ds-profit" class="form-control" type="number" min="0" max="1000000000000" step="0.01" required><div class="form-text">Utilidad revisada para proponer reparto, después de pérdidas, reservas y restricciones; no es caja.</div></div>
        <div class="col-sm-6 col-lg-3"><label for="ds-minimum" class="form-label">Caja mínima de cada cierre (COP)</label><input id="ds-minimum" class="form-control" type="number" min="0" max="1000000000000" step="0.01" required><div class="form-text">Margen de seguridad que quieres conservar en todos los cierres mensuales.</div></div>
        <div class="col-sm-6 col-lg-4"><label for="ds-schedule" class="form-label">Calendario común para todas las políticas</label><select id="ds-schedule" class="form-select" required><option value="">Elige un calendario</option><option value="cuotas">12 cuotas, enero a diciembre</option><option value="unico">Un pago en el mes elegido</option></select></div>
        <div class="col-sm-6 col-lg-4"><label for="ds-month" class="form-label">Mes del pago único</label><select id="ds-month" class="form-select" disabled><option value="">Elige el mes</option><?php foreach ([1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'] as $simMonth => $simLabel): ?><option value="<?php echo $simMonth; ?>"><?php echo $simLabel; ?></option><?php endforeach; ?></select></div>
        <div class="col-lg-4"><label for="ds-withholding" class="form-label">Retención ilustrativa (%) — opcional</label><input id="ds-withholding" class="form-control" type="number" min="0" max="100" step="0.01" aria-describedby="ds-tax-help"></div>
      </div>
      <p class="small text-muted mt-3 mb-1">Excluye recursos de propietarios, arrendatarios y otros terceros. La utilidad distribuible es un supuesto aportado por quien analiza; el simulador no la certifica. Cada política utiliza el mismo calendario y el mismo presupuesto.</p>
      <p class="small text-muted mb-0" id="ds-tax-help">La retención opcional es un supuesto del ejercicio, no una tarifa legal ni el impuesto definitivo de cada socio. El dividendo bruto sale de la caja de la empresa: neto al socio más retención, considerada remitida en el mismo mes.</p>
    </div></div>

    <div class="card shadow-sm mb-3"><div class="card-body">
      <h3 class="h6">2. Parámetros de las políticas</h3>
      <div class="row g-3">
        <div class="col-sm-6 col-lg-3"><label for="ds-stable" class="form-label">Estable: importe anual (COP)</label><input id="ds-stable" class="form-control" type="number" min="0" max="1000000000000" step="0.01" required><div class="form-text">Total anual propuesto; el calendario define cuándo se paga.</div></div>
        <div class="col-sm-6 col-lg-3"><label for="ds-mixed-base" class="form-label">Mixta: base anual (COP)</label><input id="ds-mixed-base" class="form-control" type="number" min="0" max="1000000000000" step="0.01" required><div class="form-text">Parte fija anual de la política mixta.</div></div>
        <div class="col-sm-6 col-lg-3"><label for="ds-mixed-extra" class="form-label">Mixta: extra sobre utilidad restante (%)</label><input id="ds-mixed-extra" class="form-control" type="number" min="0" max="100" step="0.01" required><div class="form-text">Se aplica sobre la utilidad restante después de la base, no sobre toda la utilidad.</div></div>
        <div class="col-sm-6 col-lg-3"><label for="ds-percentage" class="form-label">Porcentaje de utilidades (%)</label><input id="ds-percentage" class="form-control" type="number" min="0" max="100" step="0.01" required><div class="form-text">Se aplica sobre toda la utilidad distribuible del supuesto.</div></div>
      </div>
      <details class="mt-3 small"><summary class="fw-semibold">Cómo se calcula cada alternativa</summary>
        <ul class="mt-2 mb-0"><li>Estable: importe anual indicado, distribuido según el calendario común.</li><li>Mixta: base anual + porcentaje extra × máximo(utilidad distribuible − base, 0).</li><li>Porcentaje: utilidad distribuible del supuesto × porcentaje indicado.</li><li>Residual: el menor entre utilidad distribuible y capacidad de caja compatible con todos los cierres y el calendario. Si el presupuesto ya incumple la caja mínima sin repartir, esta capacidad se considera cero.</li><li>Sin reparto: referencia para conocer la caja del mismo presupuesto antes de dividendos.</li></ul>
      </details>
    </div></div>

    <div class="card shadow-sm mb-3"><div class="card-body">
      <h3 class="h6">3. Proyección mensual en COP</h3>
      <p class="small">Flujo operativo neto: cobros menos pagos operativos, después de impuestos e intereses y del efecto de capital de trabajo. CAPEX: pagos por inversiones. Abono a capital: principal de la deuda, sin volver a descontar intereses. Escribe 0 donde efectivamente no haya movimiento; una celda vacía queda pendiente.</p>
      <p class="small">Incluye únicamente financiación confirmada y compatible con la destinación del plan. El ejercicio no supone préstamos nuevos para cubrir dividendos ni interpreta restricciones contractuales automáticamente.</p>
      <div class="table-responsive"><table class="table table-sm align-middle" id="ds-month-inputs">
        <thead><tr><th>Mes</th><th>Flujo operativo neto</th><th>CAPEX pagado</th><th>Desembolsos de financiación</th><th>Abono a capital de deuda</th></tr></thead>
        <tbody><?php foreach ([1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'] as $simMonth => $simLabel): ?>
          <tr><th scope="row"><?php echo $simLabel; ?></th><?php foreach (['operating'=>'flujo operativo neto','capex'=>'CAPEX pagado','financing'=>'financiación','principal'=>'abono a capital'] as $simField=>$simName): ?>
            <td><input class="form-control form-control-sm" style="min-width: 145px" id="ds-m-<?php echo $simMonth . '-' . $simField; ?>" type="number" <?php echo $simField === 'operating' ? 'min="-1000000000000"' : 'min="0"'; ?> max="1000000000000" step="0.01" required aria-label="<?php echo $h($simLabel . ' ' . $simName); ?>"></td>
          <?php endforeach; ?></tr>
        <?php endforeach; ?></tbody>
      </table></div>
      <p class="small mb-0">Cierre de caja = caja inicial + flujo operativo − CAPEX + financiación − abonos a capital − dividendos brutos. El control se hace al cierre mensual; para compromisos intrames se requiere una proyección de mayor detalle.</p>
    </div></div>
  </form>

  <div class="alert alert-light border" id="ds-status" role="status" aria-live="polite">Completa los supuestos o carga el ejemplo ficticio para comparar las políticas.</div>
  <div id="ds-results" hidden>
    <details class="card shadow-sm mb-3" id="ds-live-guide" open>
      <summary class="card-header fw-semibold p-3">La operación con tus supuestos · explicación en vivo</summary>
      <div class="card-body">
        <p class="small" id="ds-live-basis"></p>
        <p class="small" id="ds-live-capacity"></p>
        <div class="table-responsive"><table class="table table-sm small"><thead><tr><th>Política</th><th>Así se calcula el dividendo</th><th>Utilidad sin distribuir</th><th>Caja al final del año</th></tr></thead><tbody id="ds-live-policies"></tbody></table></div>
        <label class="form-label small" for="ds-guide-month">Mes que quieres entender</label>
        <select class="form-select form-select-sm mb-3" id="ds-guide-month"><?php foreach ([1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'] as $m=>$name): ?><option value="<?php echo $m; ?>" <?php echo $m===3?'selected':''; ?>><?php echo $name; ?></option><?php endforeach; ?></select>
        <p class="small">Apertura + flujo operativo − CAPEX + financiación − capital de deuda − dividendo bruto = cierre. La apertura de cada alternativa viene de su propio cierre del mes anterior.</p>
        <div class="table-responsive"><table class="table table-sm small"><thead><tr><th>Alternativa</th><th class="text-end">Apertura</th><th class="text-end">+ Operación</th><th class="text-end">− CAPEX</th><th class="text-end">+ Financiación</th><th class="text-end">− Capital deuda</th><th class="text-end">− Dividendo</th><th class="text-end">= Cierre</th><th>Lectura frente al mínimo</th></tr></thead><tbody id="ds-live-month"></tbody></table></div>
        <p class="small text-muted mb-0">Los importes se calculan en centavos. En 12 cuotas, diciembre recoge los centavos restantes para conservar el dividendo total. Revisa también los compromisos dentro de cada mes: aquí se controlan cierres mensuales.</p>
      </div>
    </details>
    <div class="card shadow-sm mb-3"><div class="card-body">
      <h3 class="h6">4. Comparación simultánea — sin política recomendada</h3>
      <p class="small" id="ds-capacity"></p>
      <div class="table-responsive"><table class="table table-sm align-middle">
        <thead><tr><th>Política</th><th class="text-end">Dividendo bruto</th><th class="text-end">Utilidad sin distribuir</th><th class="text-end">Caja final</th><th class="text-end">Menor caja mensual</th><th class="text-end">Faltante frente al mínimo</th><th>Control del ejercicio</th></tr></thead><tbody id="ds-comparison"></tbody>
      </table></div>
      <p class="small mb-0">Las propuestas se muestran con sus importes calculados, incluyendo las que superan caja o utilidades. “Dentro de los límites” describe únicamente estos supuestos y no constituye aprobación societaria, fiscal ni contractual.</p>
    </div></div>
    <div class="card shadow-sm mb-3"><div class="card-body">
      <h3 class="h6">5. Caja al cierre de cada mes por política</h3>
      <div style="position:relative;height:360px"><canvas id="ds-cash-chart" aria-label="Comparación de caja mensual para las cuatro políticas y sin reparto" role="img"></canvas></div>
      <p class="small text-muted mt-2" id="ds-chart-note">Todas las líneas usan los mismos supuestos. Puedes ocultar una serie desde su leyenda para facilitar la lectura.</p>
      <details class="mt-2"><summary class="fw-semibold">Ver los cierres de caja y pagos mes a mes</summary><div class="table-responsive mt-2"><table class="table table-sm small"><thead id="ds-detail-head"></thead><tbody id="ds-detail"></tbody></table></div></details>
    </div></div>
    <div class="card shadow-sm mb-3"><div class="card-body">
      <h3 class="h6">6. Efecto ilustrativo de la retención</h3>
      <p class="small">Sin tasa indicada, el efecto fiscal queda sin calcular. Este supuesto agregado no liquida el impuesto definitivo ni distingue las condiciones de cada socio.</p>
      <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Política</th><th class="text-end">Dividendo bruto</th><th class="text-end">Retención del supuesto</th><th class="text-end">Neto a socios</th></tr></thead><tbody id="ds-tax"></tbody></table></div>
    </div></div>
  </div>
  <?php require __DIR__ . '/dividendos_academia.php'; ?>
</section>
<script><?php readfile(__DIR__ . '/dividendos_simulador_motor.js'); ?></script>
<script><?php readfile(__DIR__ . '/dividendos_simulador_ui.js'); ?></script>
