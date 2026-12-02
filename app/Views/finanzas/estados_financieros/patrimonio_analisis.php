<?php
$analysisControls = (array)(($patrimonioReport ?? [])['controls'] ?? []);
$analysisProfitGap = $analysisControls['profit_difference'] ?? null;
$analysisBalanceGap = $patrimonioSummary['balance_difference'] ?? null;
$analysisOpeningGap = $patrimonioSummary['opening_balance_difference'] ?? null;
$analysisReady = $analysisProfitGap !== null && abs((float)$analysisProfitGap) <= 0.01
  && $analysisBalanceGap !== null && abs((float)$analysisBalanceGap) <= 0.01
  && $analysisOpeningGap !== null && abs((float)$analysisOpeningGap) <= 0.01;
?>
<div class="card shadow-sm mb-3">
  <div class="card-body">
    <h2 class="h5">Análisis del patrimonio y distribución de utilidades</h2>
    <p class="mb-2">Aprende a decidir qué parte de las utilidades conservar, para qué reinvertirla y qué parte proponer a los socios. El objetivo es remunerar al socio y sostener una operación con recursos suficientes y rentables.</p>
    <div class="small text-muted mb-3">Gestión: <?php echo $h($selectedAreaName); ?> · Perfil: <?php echo $h(strtoupper($selectedIncomeProfile)); ?> · Corte consultado: <?php echo $h((string)($monthLabels[(int)$selectedMonth] ?? 'Mes')); ?> <?php echo (int)$selectedYear; ?>.</div>
    <div class="alert <?php echo $analysisReady ? 'alert-info' : 'alert-warning'; ?> mb-2" role="status">
      <strong>Monto distribuible: pendiente de determinar.</strong>
      <?php if (!$analysisReady): ?>
        Primero deben conciliarse los saldos de balance y resultados con los soportes de la carga.
        <?php if ($analysisProfitGap !== null): ?>
          La diferencia entre la utilidad acumulada de resultados y las cuentas 36 del balance es <strong>$<?php echo $formatPatrimonioMoney($analysisProfitGap); ?></strong>.
        <?php endif; ?>
      <?php else: ?>
        Los controles del corte coinciden; todavía deben verificarse las utilidades legalmente distribuibles, la caja propia, los estatutos y la información tributaria de los socios.
      <?php endif; ?>
      Las simulaciones de caja usan supuestos independientes en Distribución de utilidades. No registran dividendos ni modifican el patrimonio.
    </div>
    <div class="d-flex flex-wrap gap-2"><button type="button" class="btn btn-sm btn-outline-primary" data-patrimonio-volver>Ver la conciliación de cifras</button><a class="btn btn-sm btn-outline-primary" href="<?php echo $h($dividendosFlowUrl); ?>">Comparar políticas y efecto en caja</a></div>
  </div>
</div>

<div class="card shadow-sm mb-3" id="patrimonio-utilidades-academia">
  <div class="card-body">
    <h3 class="h6">1. Academia: tres cifras que debemos distinguir</h3>
    <div class="row g-3">
      <div class="col-lg-4"><div class="border rounded p-3 h-100"><h4 class="h6">Utilidad contable</h4><p class="small mb-0">Es el resultado de ingresos menos costos, gastos e impuestos del período. Puede incluir ventas a crédito, ingresos extraordinarios y partidas sin movimiento de efectivo.</p></div></div>
      <div class="col-lg-4"><div class="border rounded p-3 h-100"><h4 class="h6">Utilidad distribuible</h4><p class="small mb-0">Es la parte de las utilidades que puede someterse a reparto después de revisar pérdidas, reservas aplicables, restricciones, estatutos y estados financieros aprobados. No se obtiene simplemente del total del patrimonio.</p></div></div>
      <div class="col-lg-4"><div class="border rounded p-3 h-100"><h4 class="h6">Caja propia disponible</h4><p class="small mb-0">Es el efectivo de la empresa que puede destinarse al pago, después de cubrir operación, impuestos, deuda, inversiones y un margen de seguridad. Excluye dinero de propietarios, arrendatarios u otros terceros.</p></div></div>
    </div>
    <p class="small mt-3 mb-0"><strong>Ejemplo ilustrativo:</strong> tener $100 de utilidad y $30 de caja propia disponible no permite pagar $100 de inmediato. Aun si las utilidades fueran legalmente distribuibles, hay que definir un pago compatible con la caja y las obligaciones de la empresa.</p>
  </div>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <h3 class="h6">2. Alternativas de política de dividendos</h3>
    <div class="table-responsive"><table class="table table-sm align-middle">
      <thead><tr><th>Alternativa</th><th>Cómo funciona</th><th>Qué debe revisar el analista</th></tr></thead>
      <tbody>
        <tr><th>Porcentaje de utilidades</th><td>Propone repartir una proporción de la utilidad distribuible de cada ejercicio.</td><td>La caja puede no alcanzar aunque exista utilidad; el pago varía con los resultados.</td></tr>
        <tr><th>Dividendo estable</th><td>Busca mantener un pago relativamente previsible para los socios.</td><td>Si caen los resultados, puede presionar la liquidez. No constituye una promesa de pago sin condiciones.</td></tr>
        <tr><th>Residual</th><td>Reserva recursos para la operación e inversiones justificadas y propone distribuir el excedente.</td><td>Cada inversión retenida debe tener finalidad, presupuesto, plazo y retorno esperado.</td></tr>
        <tr><th>Mixta</th><td>Combina un dividendo base prudente y uno extraordinario cuando existe excedente.</td><td>El componente estable debe apoyarse en generación recurrente de caja; lo extraordinario se evalúa por separado.</td></tr>
      </tbody>
    </table></div>
    <p class="small mb-2"><strong>Comparación para el consenso:</strong> evaluar las cuatro políticas con las mismas inversiones, financiación, caja mínima y calendario. Ninguna viene recomendada. Separar las utilidades recurrentes de las operaciones extraordinarias antes de proponer pagos.</p>
    <p class="small mb-0"><strong>Capitalización de utilidades:</strong> puede conservar recursos en la empresa y cambiar la composición del patrimonio; no entrega efectivo al socio. No debe asumirse que elimina impuestos ni que mejora la eficiencia operativa.</p>
  </div>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <h3 class="h6">3. Conservar recursos con un propósito y medir su rendimiento</h3>
    <p class="small">Retener utilidades puede ser adecuado para financiar crecimiento rentable, reducir deuda o afrontar contingencias. Para cada destino conviene documentar cuánto se necesita, cuándo se usará y qué beneficio se espera. Los recursos sin una utilización productiva también tienen un costo de oportunidad.</p>
    <div class="table-responsive"><table class="table table-sm small">
      <thead><tr><th>Indicador</th><th>Cómo se interpreta</th><th>Qué puede cambiar al repartir</th></tr></thead>
      <tbody>
        <tr><th>ROE</th><td>Utilidad neta / patrimonio promedio × 100. Mide el rendimiento contable para los socios.</td><td>Al reducirse el patrimonio puede subir matemáticamente, sin que haya mejorado la operación.</td></tr>
        <tr><th>Rentabilidad operativa del capital</th><td>Relaciona el resultado operativo después de impuestos con el capital operativo promedio invertido.</td><td>Permite evaluar el uso productivo del capital; se debe definir la base y separar recursos ajenos a la operación.</td></tr>
        <tr><th>Liquidez y cobertura de deuda</th><td>Evalúan la capacidad para atender pagos y compromisos financieros.</td><td>El pago del dividendo reduce efectivo. Decretarlo puede crear una obligación antes de pagarlo.</td></tr>
      </tbody>
    </table></div>
    <p class="small mb-0">La propuesta debe mostrar el escenario antes del reparto, al decretarlo y al pagarlo. Un mejor porcentaje de ROE no basta para concluir que la decisión creó valor.</p>
  </div>
</div>

<?php require __DIR__ . '/academia_dividendos.php'; ?>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <h3 class="h6">5. Información para preparar una propuesta de reparto</h3>
    <ol class="small mb-3">
      <li>Conciliar balance, resultado del ejercicio y cargas originales; identificar el origen de cualquier diferencia.</li>
      <li>Confirmar utilidades acumuladas por año, pérdidas, reservas, restricciones y clasificación fiscal.</li>
      <li>Preparar la proyección de caja propia, obligaciones, inversiones justificadas y margen de seguridad.</li>
      <li>Identificar beneficiarios, participaciones y condiciones tributarias.</li>
      <li>Comparar políticas y mostrar importe retenido, destino, pago bruto, retención, neto a socios y efecto sobre liquidez, endeudamiento y rentabilidad.</li>
      <li>Someter la propuesta y el calendario a la aprobación correspondiente, con revisión contable y tributaria.</li>
    </ol>
    <div class="border rounded p-3 bg-light small"><strong>Ejercicio de comparación en Distribución de utilidades.</strong> Puedes cambiar supuestos y observar las cuatro políticas al mismo tiempo. Los resultados son ilustrativos y no usan automáticamente las cifras pendientes de conciliación. La propuesta real requiere disponibilidad legal, capacidad de pago y aprobación.</div>
  </div>
</div>
