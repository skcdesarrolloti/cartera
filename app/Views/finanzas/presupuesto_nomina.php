<?php

declare(strict_types=1);

use App\Services\MonthlyPayrollService;
use App\Support\BudgetWorkspace;

$h = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$months = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
$back = $base . BudgetWorkspace::PATH . '/costos-gastos?' . http_build_query($context, '', '&', PHP_QUERY_RFC3986);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Nómina · <?php echo $h($months[$month] . ' ' . $year); ?> · Variables del presupuesto</title>
  <link rel="icon" href="data:,"><link rel="stylesheet" href="<?php echo $h(\App\Support\LocalFinancialAssets::url('bootstrap-css')); ?>">
  <style>
    body{background:#eef3f8;color:#143454}.shell{display:grid;grid-template-columns:270px minmax(0,1fr);min-height:100vh}.side{background:#214f7b;color:white;padding:24px 18px}.brand{font-size:28px;font-weight:800}
    .menu-section-title{font-size:11px;font-weight:800;letter-spacing:.08em;margin:24px 0 10px}.menu-link{display:block;color:#fff;text-decoration:none;padding:9px 10px;margin:3px 0;border-radius:7px;font-size:14px;font-weight:600}.menu-link:hover,.menu-link:focus-visible{background:#ffffff20;color:#fff}.menu-link.config-essential{border-left:4px solid #86d8ca;background:#ffffff20}
    main{padding:28px;min-width:0;max-width:1700px;width:100%;margin:0 auto}.panel{background:#fff;border:1px solid #dbe4ed;border-radius:14px;padding:24px;margin-bottom:20px}.eyebrow{font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#566c82}
    .tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px}.tabs button[aria-selected="true"]{background:#1769cf;color:white}.scroll-table{overflow-x:auto}.people-table{min-width:1460px}.people-table td{min-width:110px;vertical-align:top}.people-table td:first-child{min-width:190px}.people-table td:nth-child(2){min-width:170px}.people-table td:nth-child(3){min-width:150px}.people-table .person-details td{padding:16px;background:#f7f9fc}.people-table textarea{min-height:70px}
    .table{font-size:13px}.table th{color:#35546f;white-space:nowrap}.table select,.table input{font-size:13px}.num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}.summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.summary-card{background:#f7f9fc;border:1px solid #dbe4ed;border-radius:10px;padding:16px}.summary-card strong{display:block;font-size:20px;margin-top:8px;overflow-wrap:anywhere}.muted,.help{color:#566c82}.help{font-size:13px}.badge-soft{display:inline-block;border-radius:6px;padding:4px 8px;background:#fff3d7;color:#795100;font-size:12px}.savebar{border-top:3px solid #1769cf}.copy-months{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:12px}.copy-month{padding:12px;border:1px solid #dbe4ed;border-radius:8px}.rate-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.field label{display:block;font-size:13px;font-weight:600;margin-bottom:6px}fieldset{min-width:0}fieldset:disabled{opacity:.85}summary{cursor:pointer}.health-table{max-width:700px}.status-pill{font-size:12px;color:#795100}.status-ok{color:#166c53}
    [hidden]{display:none!important}.error-box{white-space:pre-line}.tab-panel{scroll-margin-top:20px}@media(max-width:1100px){.summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.rate-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:760px){.shell{display:block}.side{padding:16px}.side nav{max-height:220px;overflow:auto}main{padding:14px}.panel{padding:16px}.summary-grid,.rate-grid{grid-template-columns:1fr}.savebar{position:static}}@media print{.side,.screen-only{display:none}.shell{display:block}main{padding:0}.tab-panel[hidden]{display:block!important}.scroll-table{overflow:visible}.panel{break-inside:avoid}}
  </style>
</head>
<body><div class="shell">
<aside class="side"><div class="brand">SKC</div><div class="small">Gestión financiera</div><nav aria-label="Menú principal financiero"><?php require dirname(__DIR__) . '/dashboard/partials/legacy_sidebar_menu.php'; ?></nav></aside>
<main>
  <header class="panel"><a class="small" href="<?php echo $h($back); ?>">← Presupuestos de Costos y Gastos</a><div class="eyebrow mt-3">Variables del presupuesto · Nómina mensual</div>
    <h1 class="h3 mt-2">Nómina · <?php echo $h($months[$month] . ' ' . $year); ?></h1>
    <p>Define los funcionarios y revisa cómo cada componente alimentará sus cuentas de costos y gastos.</p>
    <div class="help">Salario ordinario, mes presupuestal de 30 días, aportes, prestaciones y dotación. El neto en dinero se presenta separado del costo de la empresa. Retención y otras deducciones se informan por funcionario.</div>
  </header>
  <form method="get" class="panel screen-only" id="payroll-period"><div class="row g-3 align-items-end">
    <input type="hidden" name="income_profile" value="<?php echo $h($profile); ?>"><input type="hidden" name="recaudos_area_id" value="<?php echo $context['recaudos_area_id']; ?>">
    <div class="col-md-3"><label for="payroll-year" class="form-label">Año a presupuestar</label><input type="number" class="form-control" id="payroll-year" name="anio" min="1900" max="2199" value="<?php echo $year; ?>" required></div>
    <div class="col-md-3"><label for="payroll-month" class="form-label">Mes a presupuestar</label><select class="form-select" name="mes" id="payroll-month"><?php foreach ($months as $number => $label): ?><option value="<?php echo $number; ?>" <?php if ($month === $number) echo 'selected'; ?>><?php echo $label; ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><button class="btn btn-outline-primary">Consultar período</button></div>
    <div class="col-md-3 help">Gestión Financiera<br>Una nómina mensual común a NIIF y Gerencial.</div>
  </div></form>
  <?php foreach ($errors as $error): ?><div class="alert alert-danger error-box" role="alert"><?php echo $h($error); ?></div><?php endforeach; ?>
  <?php if ($message !== ''): ?><div class="alert alert-success" role="status"><?php echo $h($message); ?></div><?php endif; ?>
  <?php if ($readOnly): ?><div class="alert alert-secondary"><?php echo $h($versionLabel); ?> · Consulta del historial. <a href="<?php echo $h($link()); ?>">Volver a la versión actual</a></div><?php endif; ?>
  <form method="post" action="<?php echo $h($link()); ?>" id="monthly-payroll-form">
    <?php foreach ($context as $key => $value): ?><input type="hidden" name="<?php echo $h($key); ?>" value="<?php echo $h($value); ?>"><?php endforeach; ?>
    <input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>"><input type="hidden" name="expected" value="<?php echo $expected; ?>"><input type="hidden" name="payload" id="payroll-payload">
    <nav class="tabs screen-only" aria-label="Secciones de nómina" role="tablist">
      <?php foreach (['people'=>'1. Funcionarios', 'accounts'=>'2. Componentes y cuentas', 'parameters'=>'3. Parámetros y salud', 'history'=>'4. Historial'] as $key => $label): ?>
        <button class="btn btn-outline-primary" type="button" role="tab" id="tab-<?php echo $key; ?>" aria-controls="panel-<?php echo $key; ?>" aria-selected="<?php echo $key === 'people' ? 'true' : 'false'; ?>" data-tab="<?php echo $key; ?>"><?php echo $label; ?></button>
      <?php endforeach; ?>
    </nav>
    <div id="calculation-status" class="alert alert-light border" role="status"><?php echo $expected ? 'Base: versión ' . $expected . '.' : 'Período sin guardados.'; ?> Los cambios se calculan automáticamente y se guardan con el botón al final.</div>
    <section class="panel tab-panel" id="panel-people" role="tabpanel" aria-labelledby="tab-people">
      <div class="d-flex justify-content-between gap-3 mb-3 flex-wrap"><div><h2 class="h5">Funcionarios del mes</h2><div class="help">Nombre, cargo y salario. En “Dotación y datos” define fecha de ingreso, referencia y costo individual si corresponde.</div></div><?php if (!$readOnly): ?><button type="button" id="add-person" class="btn btn-primary screen-only">+ Agregar funcionario</button><?php endif; ?></div>
      <p class="help">Salario proyectado = salario del año anterior × (1 + aumento individual / 100). Define el porcentaje para cada funcionario y su motivo; el incremento del gobierno se diligenciará cuando se conozca. La tarifa ARL se configura individualmente.</p>
      <datalist id="payroll-arl-rates"><option value="0.522">Riesgo I</option><option value="1.044">Riesgo II</option><option value="2.436">Riesgo III</option><option value="4.350">Riesgo IV</option><option value="6.960">Riesgo V</option></datalist>
      <div class="scroll-table"><table class="table people-table"><thead><tr><th>Funcionario</th><th>Cargo</th><th>Salario base y aumento individual</th><th>Días / 30</th><th>Auxilio</th><th>Exoneración patronal</th><th>ARL individual · %</th><th>Comisión desde ingresos</th><th class="screen-only">Acciones</th></tr></thead><tbody id="payroll-people"></tbody></table></div>
      <p class="help mb-0">“Exonerado” requiere validar los requisitos del empleador y del funcionario. El sistema revisa el umbral salarial con la base fija del mes. Una comisión futura puede cambiar esa condición.</p>
    </section>
    <section class="panel tab-panel" id="panel-accounts" role="tabpanel" aria-labelledby="tab-accounts" hidden>
      <h2 class="h5">Tabla de componentes y cuentas contables</h2><p class="help">Selecciona cuentas de detalle creadas en la matriz. Costos y gastos usan clases 5, 6 o 7; los descuentos usan pasivos de clase 2. Los descuentos del trabajador se muestran aparte del costo empresarial.</p>
      <div class="scroll-table"><table class="table align-middle"><thead><tr><th>Componente</th><th>Tratamiento</th><th style="min-width:300px">Cuenta que afecta</th><th class="num">Valor del mes · COP</th><th>Estado</th></tr></thead><tbody id="payroll-accounts"></tbody></table></div>
      <h3 class="h6 mt-4">Cuentas de nómina del catálogo que aún no tienen componente asociado</h3><p class="help">Se identifican por los grupos de personal y por su nombre. Revisa cuáles corresponden a esta nómina; una cuenta sin relación no significa que necesariamente deba tener valor.</p><div id="unlinked-accounts"></div>
    </section>
    <section class="panel tab-panel" id="panel-parameters" role="tabpanel" aria-labelledby="tab-parameters" hidden>
      <h2 class="h5">Parámetros del período</h2><p class="help">Se guardan con la versión de este mes. Para otros años, define SMMLV y auxilio antes de usar los cálculos.</p>
      <fieldset <?php if ($readOnly) echo 'disabled'; ?>>
      <h3 class="h6">Costo por entrega de dotación · vestido y calzado</h3><div class="rate-grid mb-3">
        <div class="field"><label for="uniform-man">Referencia hombre · COP por entrega</label><input class="form-control" type="number" min="0" max="1000000000" step="0.01" id="uniform-man" data-path="parameters.uniform.hombre"></div>
        <div class="field"><label for="uniform-woman">Referencia mujer · COP por entrega</label><input class="form-control" type="number" min="0" max="1000000000" step="0.01" id="uniform-woman" data-path="parameters.uniform.mujer"></div>
      </div><p class="help">Se presupuesta el suministro en abril, agosto y diciembre, según salario, antigüedad y vínculo en la fecha de entrega. Puedes configurar dotación como beneficio voluntario de empresa y un costo individual. El costo no se suma al neto en dinero ni al IBC. Los precios vacíos quedan pendientes. <a href="https://apps.procuraduria.gov.co/normograma/compilacion/docs/codigo_sustantivo_trabajo.htm" target="_blank" rel="noopener">CST, artículos 230 a 234</a>.</p>
      <h3 class="h6 mt-4">Bases y tasas de cálculo</h3><div class="rate-grid">
        <div class="field"><label for="parameter-minimum">Salario mínimo mensual · COP</label><input class="form-control" id="parameter-minimum" type="number" min="1" step="0.01" data-path="parameters.minimum"></div>
        <div class="field"><label for="parameter-transport">Auxilio mensual de transporte · COP</label><input class="form-control" id="parameter-transport" type="number" min="0" step="0.01" data-path="parameters.transport"></div>
        <?php foreach (MonthlyPayrollService::RATES as $key => [$label]): ?><div class="field"><label for="rate-<?php echo $key; ?>"><?php echo $h($label); ?> · %</label><input class="form-control" id="rate-<?php echo $key; ?>" type="number" min="0" max="100" step="any" data-path="parameters.rates.<?php echo $key; ?>"></div><?php endforeach; ?>
      </div><label for="parameter-source" class="form-label mt-3">Soporte y observaciones de los parámetros</label><textarea class="form-control" id="parameter-source" maxlength="2000" data-path="parameters.source"></textarea>
      <div class="help mt-3">IBC automático: pagos salariales más el exceso de pagos no salariales sobre el 40 % de la remuneración, con piso y tope de 1 y 25 SMMLV proporcionales a los días. Las bases se pueden ajustar por funcionario para revisar novedades. Parafiscales: base salarial. Prima y cesantías: base salarial más auxilio; vacaciones: base salarial. Intereses: provisión presupuestal mensual del 1 % de la base de prestaciones, no una liquidación definitiva de intereses al retiro.</div>
      <details class="mt-3"><summary>Salud por rangos salariales · configuración para reforma o escenarios</summary><div class="border rounded p-3 mt-3">
        <p>La escala queda desactivada al iniciar. Mientras lo esté, se usa la tarifa general de salud del trabajador. Activarla aplica una <strong>simulación</strong> con los rangos documentados aquí, dentro de la vigencia seleccionada.</p>
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="health-enabled" data-path="parameters.health.enabled"><label class="form-check-label" for="health-enabled">Aplicar escala de salud en este escenario</label></div>
        <div class="rate-grid"><div class="field"><label for="health-from">Desde el mes</label><input class="form-control" type="month" id="health-from" data-path="parameters.health.from"></div><div class="field"><label for="health-to">Hasta el mes · opcional</label><input class="form-control" type="month" id="health-to" data-path="parameters.health.to"></div><div class="field"><label for="health-mode">Forma de aplicar las tarifas</label><select class="form-select" id="health-mode" data-path="parameters.health.mode"><option value="marginal">Marginal: cada porción del IBC</option><option value="total">Por rango: tarifa sobre todo el IBC</option></select></div></div>
        <p class="help mt-3">Los límites superiores son inclusivos y se expresan en SMMLV. Cada tramo comienza donde termina el anterior; deja vacío el límite del último tramo.</p>
        <table class="table health-table"><thead><tr><th>Hasta · SMMLV</th><th>Tarifa · %</th><th></th></tr></thead><tbody id="health-bands"></tbody></table><?php if (!$readOnly): ?><button type="button" id="add-health-band" class="btn btn-sm btn-outline-primary">Agregar tramo</button><?php endif; ?>
        <label for="health-source" class="form-label mt-3">Proyecto o norma de referencia y criterio adoptado</label><textarea class="form-control" id="health-source" maxlength="2000" data-path="parameters.health.source" placeholder="Documento, artículo, versión y fecha de revisión"></textarea>
        <p class="help mt-3 mb-0">Las tarifas del proyecto no se precargan como legislación vigente. Guarda la referencia revisada al definir cada escala.</p>
      </div></details>
      </fieldset>
      <details class="mt-4"><summary>Referencias y alcance del cálculo</summary><ul class="help mt-3">
        <li><a target="_blank" rel="noopener" href="https://www2.minsalud.gov.co/Lists/FAQ/DispForm.aspx?ID=15">MinSalud · aportes de salud</a> y <a target="_blank" rel="noopener" href="https://www.vue.gov.co/tramites-y-consultas/orientacion-empleadores-liquidacion-aportes-al-sps">orientación de aportes al sistema de protección social</a>.</li>
        <li><a target="_blank" rel="noopener" href="https://cancilleria.gov.co/normograma/compilacion/docs/decreto_0159_2026.htm">SMMLV de 2026</a> y <a target="_blank" rel="noopener" href="https://cancilleria.gov.co/normograma/compilacion/docs/decreto_1470_2025.htm">auxilio de transporte de 2026</a>.</li>
        <li><a target="_blank" rel="noopener" href="https://normograma.sena.edu.co/compilacion/docs/concepto_sena_0058973_2025.htm">Exoneración patronal · artículo 114-1</a>. La condición se configura por funcionario.</li>
        <li>Solidaridad: escala de referencia de Ley 100 / Ley 797, desde 4 SMMLV; 1 % hasta menos de 16 SMMLV y entre 1,2 % y 2 % desde 16 SMMLV. Desde abril de 2027 se exige revisar el régimen y definir la tarifa individual, en atención a la <a target="_blank" rel="noopener" href="https://www.corteconstitucional.gov.co/relatoria/2026/C-264-26.htm">vigencia diferida de la reforma pensional</a>.</li>
        <li>Esta base presupuestal cubre salario ordinario. Salario integral, incapacidades, licencias y modalidades especiales requieren definir sus bases antes de presupuestarlas. El resultado no reemplaza la liquidación laboral ni la PILA.</li>
        <li><a target="_blank" rel="noopener" href="https://www.camara.gov.co/wp-content/uploads/2026/11/proyectos-ley/publicaciones/proyecto-36548/P.L.477-2026C-Rescate-Economico.pdf">Proyecto de Ley 477 de 2026 Cámara</a>: referencia para preparar la configuración futura de salud.</li>
      </ul></details>
    </section>
    <section class="panel tab-panel" id="panel-history" role="tabpanel" aria-labelledby="tab-history" hidden><h2 class="h5">Historial de <?php echo $h($months[$month] . ' ' . $year); ?></h2><p class="help">Cada guardado conserva funcionarios, parámetros y cuentas del mes. Las versiones anteriores son de consulta.</p><div class="scroll-table"><table class="table"><thead><tr><th>Versión</th><th>Fecha de servidor</th><th>Motivo</th><th></th></tr></thead><tbody><?php foreach ($versions as $row): ?><tr><td><?php echo (int)$row['id']; ?></td><td><?php echo $h($row['created_at']); ?></td><td><?php echo $h($row['motivo']); ?></td><td><a href="<?php echo $h($link(['version' => $row['id']])); ?>">Consultar</a></td></tr><?php endforeach; ?><?php if (!$versions): ?><tr><td colspan="4">Este período aún no tiene guardados.</td></tr><?php endif; ?></tbody></table></div></section>
    <section class="panel" id="payroll-results" aria-labelledby="results-heading">
      <div class="d-flex justify-content-between gap-2 flex-wrap mb-3"><h2 class="h5" id="results-heading">Cálculo del mes y detalle por funcionario</h2><span id="simulation-label" class="badge-soft" hidden>Escenario con escala de salud simulada</span></div>
      <div class="summary-grid" id="payroll-summary"></div><p class="help mt-3">Costo con provisiones = devengado + aportes empresa + provisiones + dotación del mes. Pagos base sin provisiones = devengado + aportes empresa + dotación; sus fechas efectivas de pago se gestionan aparte. La dotación se suministra en especie. Las comisiones pendientes y sus efectos siguen pendientes.</p>
      <div class="scroll-table"><table class="table"><thead><tr><th>Funcionario / cargo</th><th class="num">Días</th><th class="num">Devengado fijo</th><th class="num">Descuentos</th><th class="num">Neto en dinero</th><th class="num">Aportes empresa</th><th class="num">Provisiones</th><th class="num">Dotación</th><th class="num">Costo con provisiones</th><th>Revisión</th></tr></thead><tbody id="payroll-calculation"></tbody></table></div>
      <label for="detail-person" class="form-label mt-3">Detalle de componentes y cuentas por funcionario</label><select class="form-select mb-3" id="detail-person"></select><div id="person-components"></div>
    </section>
    <?php if (!$readOnly): ?><section class="panel savebar screen-only"><label for="payroll-reason" class="form-label">Motivo del guardado</label><input id="payroll-reason" class="form-control mb-3" name="reason" maxlength="2000" value="<?php echo $h(is_string($this->request->post('reason')) ? $this->request->post('reason') : ''); ?>" placeholder="Ejemplo: estructura inicial de nómina de enero"><button type="submit" name="action" value="save" class="btn btn-primary">Guardar nómina de <?php echo $h($months[$month]); ?></button> <button type="submit" name="action" value="calculate" class="btn btn-outline-primary" formnovalidate>Recalcular sin guardar</button><div class="help mt-2">Guarda las variables de este período con historial. La planeación anterior sigue en pausa; su integración se construirá después.</div></section><?php endif; ?>
  </form>
  <?php require __DIR__ . '/partials/nomina_copiar_meses.php'; ?>
  <noscript><div class="alert alert-warning">Activa JavaScript para ingresar funcionarios y calcular la nómina.</div></noscript>
  <script type="application/json" id="monthly-payroll-data"><?php echo json_encode(['plan' => $rejectedPayload ?? $plan, 'calculation' => $calculation, 'catalog' => $catalog, 'components' => MonthlyPayrollService::COMPONENTS, 'readOnly' => $readOnly, 'rejected' => isset($rejectedPayload), 'year' => $year], $flags); ?></script>
  <script><?php readfile(dirname(__DIR__, 2) . '/Assets/vendor/monthly-payroll.js'); ?></script>
</main></div></body></html>
