<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
$money = static fn(float $v): string => number_format($v, 2, ',', '.');
$pct = static fn(float $v): string => number_format($v, 2, ',', '.') . '%';
$num = static fn(float $v): string => number_format($v, 4, ',', '.');
$tip = static fn(string $text): string => '<span class="ms-1 text-primary" style="cursor:help;" title="' . $h($text) . '">?</span>';
$fmt = static function (float $v, string $unit) use ($money, $pct, $num): string {
  if ($unit === 'pct') {
    return $pct($v);
  }
  if ($unit === 'pp') {
    return number_format($v, 2, ',', '.') . ' pp';
  }
  if ($unit === 'cop') {
    return $money($v);
  }
  if ($unit === 'score') {
    return number_format($v, 2, ',', '.');
  }
  return $num($v);
};
$badge = static function (string $state): string {
  $s = strtolower(trim($state));
  if ($s === 'verde') {
    return 'success';
  }
  if ($s === 'amarillo') {
    return 'warning text-dark';
  }
  if ($s === 'rojo') {
    return 'danger';
  }
  return 'secondary';
};
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h($title); ?></title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
  <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('chart-444-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
  <style>
    .field-help {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 18px;
      height: 18px;
      border-radius: 50%;
      border: 1px solid #0d6efd;
      font-size: 12px;
      font-weight: 700;
      line-height: 1;
      color: #0d6efd;
      margin-left: 4px;
      cursor: help;
      background: #f8fbff;
    }
  </style>
</head>

<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h3 m-0">Capital Optimo</h1>
      <div class="d-flex gap-2">
        <a class="btn btn-outline-dark btn-sm" target="_blank" href="<?php echo $h($url('finanzas/analisis/capital-optimo')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&anio_comparar=<?php echo (int)$selectedCompareYear; ?>&print_decision=1">Informe ejecutivo (imprimir/PDF)</a>
        <a class="btn btn-outline-primary btn-sm" href="<?php echo $h($url('finanzas/analisis')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>">Panel analisis</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h(\App\Navigation\DashboardNavigationContext::href($url('finanzas/dashboard'), $_GET, isset($selectedYear) ? (int)$selectedYear : null, isset($selectedMonth) ? (int)$selectedMonth : null, isset($selectedAreaId) ? (int)$selectedAreaId : null)); ?>">Dashboard</a>
      </div>
    </div>

    <?php foreach ((array)$messages as $message): ?>
      <div class="alert alert-success py-2"><?php echo $h((string)$message); ?></div>
    <?php endforeach; ?>
    <?php foreach ((array)$errors as $error): ?>
      <div class="alert alert-danger py-2"><?php echo $h((string)$error); ?></div>
    <?php endforeach; ?>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <form method="post" class="row g-2">
          <input type="hidden" name="action" value="save_inputs">
          <input type="hidden" name="anio_comparar" id="anioCompararHidden" value="<?php echo (int)$selectedCompareYear; ?>">
          <div class="col-md-3">
            <label class="form-label mb-1">Area</label>
            <select class="form-select" name="area_id">
              <?php foreach ((array)$areas as $area): ?>
                <option value="<?php echo (int)($area['id'] ?? 0); ?>" <?php echo (int)($area['id'] ?? 0) === (int)$selectedAreaId ? 'selected' : ''; ?>>
                  <?php echo $h((string)($area['nombre'] ?? '')); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1">Anio</label>
            <select class="form-select" name="anio" id="anioSelect">
              <?php foreach ((array)$availableYears as $year): ?>
                <option value="<?php echo (int)$year; ?>" <?php echo (int)$year === (int)$selectedYear ? 'selected' : ''; ?>><?php echo (int)$year; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1">Anio a comparar</label>
            <input class="form-control" id="anioCompararInput" value="<?php echo (int)$selectedCompareYear; ?>" readonly>
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1"># acciones</label>
            <input class="form-control" name="acciones" value="<?php echo $h(number_format((float)$inputs['acciones'], 2, ',', '.')); ?>">
            <div class="form-text">Total actual definido: 18.000 acciones.</div>
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1">Flujos anuales</label>
            <input class="form-control" name="flujos_anuales" value="<?php echo $h(number_format((float)$inputs['flujos_anuales'], 2, ',', '.')); ?>" <?php echo (int)$selectedYear >= 2026 ? 'readonly' : ''; ?>>
            <div class="form-text">
              <?php if ((int)$selectedYear >= 2026): ?>
                Regla activa 2026+: se toma del ultimo balance disponible (patrimonio).
              <?php else: ?>
                Referencia: flujo/NOPAT anual disponible del anio base.
              <?php endif; ?>
            </div>
          </div>
          <div class="col-md-3 d-grid">
            <label class="form-label mb-1">&nbsp;</label>
            <button class="btn btn-primary">Guardar supuestos</button>
          </div>

          <div class="col-md-2">
            <label class="form-label mb-1">Tasa banco base % <span class="field-help" title="Tasa nominal ofrecida por el banco, antes de sumar IBR o spread. Ejemplo: 5,00%.">?</span></label>
            <input class="form-control" name="tasa_banco_base_pct" value="<?php echo $h(number_format((float)$inputs['tasa_banco_base_pct'], 4, ',', '.')); ?>">
            <div class="form-text">Oferta nominal del banco (ejemplo inicial: 5,0000%).</div>
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1">IBR % <span class="field-help" title="IBR (Indicador Bancario de Referencia): tasa de referencia del mercado colombiano. Suele usarse como base en créditos variables.">?</span></label>
            <input class="form-control" name="ibr_pct" value="<?php echo $h(number_format((float)$inputs['ibr_pct'], 4, ',', '.')); ?>">
            <div class="form-text">Se actualiza desde BanRep.</div>
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1">Tasa total cobrada (Banco + IBR) % <span class="field-help" title="Este campo se calcula automaticamente: Tasa banco base + IBR (si usar IBR = Si).">?</span></label>
            <input class="form-control" name="spread_ibr_pct" value="<?php echo $h(number_format((float)$inputs['spread_ibr_pct'], 4, ',', '.')); ?>" readonly>
            <div class="form-text">Calculada automaticamente, no editable.</div>
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1">Usar IBR</label>
            <select class="form-select" name="usar_ibr">
              <option value="1" <?php echo (int)$inputs['usar_ibr'] === 1 ? 'selected' : ''; ?>>Si</option>
              <option value="0" <?php echo (int)$inputs['usar_ibr'] !== 1 ? 'selected' : ''; ?>>No</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1">Beta U (no apalancado) <span class="field-help" title="Sensibilidad del negocio al mercado sin efecto de deuda financiera. Se usa como base para calcular Beta L.">?</span></label>
            <input class="form-control" name="beta_u" value="<?php echo $h(number_format((float)$inputs['beta_u'], 4, ',', '.')); ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1">Beta L (apalancado) <span class="field-help" title="Beta ajustado por endeudamiento. A mayor deuda relativa, mayor riesgo para el accionista y mayor Ke.">?</span></label>
            <input class="form-control" name="beta_l_ref" value="<?php echo $h(number_format((float)$inputs['beta_l_ref'], 4, ',', '.')); ?>" readonly>
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1">Impuesto %</label>
            <input class="form-control" name="impuesto_pct" value="<?php echo $h(number_format((float)$inputs['impuesto_pct'], 4, ',', '.')); ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1">Rf % <span class="field-help" title="Rf = Tasa libre de riesgo. En este modelo se aproxima con IBR/BanRep para actualizar condiciones de mercado.">?</span></label>
            <input class="form-control" name="rf_pct" value="<?php echo $h(number_format((float)$inputs['rf_pct'], 4, ',', '.')); ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1">Rm % <span class="field-help" title="Rm = Retorno esperado del mercado. Se usa en CAPM para calcular el costo del patrimonio (Ke).">?</span></label>
            <input class="form-control" name="rm_pct" value="<?php echo $h(number_format((float)$inputs['rm_pct'], 4, ',', '.')); ?>">
            <div class="form-text">Prima de mercado: Rm - Rf.</div>
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1">Deuda actual</label>
            <input class="form-control" name="deuda_valor" value="<?php echo $h(number_format((float)$inputs['deuda_valor'], 2, ',', '.')); ?>">
            <div class="form-text">Fuente: cuentas de deuda financiera en balance (anio <?php echo (int)($inputs['balance_source_year'] ?? $selectedYear); ?>).</div>
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1">Patrimonio actual</label>
            <input class="form-control" name="patrimonio_valor" value="<?php echo $h(number_format((float)$inputs['patrimonio_valor'], 2, ',', '.')); ?>">
            <div class="form-text">Fuente: balance (patrimonio) anio <?php echo (int)($inputs['balance_source_year'] ?? $selectedYear); ?>.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label mb-1">Notas</label>
            <input class="form-control" name="notas" value="<?php echo $h((string)$inputs['notas']); ?>">
          </div>
        </form>
        <form method="get" class="mt-2">
          <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
          <input type="hidden" name="anio" id="anioGet" value="<?php echo (int)$selectedYear; ?>">
          <input type="hidden" name="anio_comparar" id="anioCompararGet" value="<?php echo (int)$selectedCompareYear; ?>">
          <button class="btn btn-outline-dark btn-sm">Actualizar comparativo</button>
        </form>
        <form method="post" class="mt-2">
          <input type="hidden" name="action" value="sync_supuestos_api">
          <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
          <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
          <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">
          <button class="btn btn-outline-success btn-sm" <?php echo $apiConfigured ? '' : 'disabled'; ?>>Sincronizar supuestos desde API WACC</button>
          <?php if (!$apiConfigured): ?><span class="small text-muted ms-2">API no configurada.</span><?php endif; ?>
        </form>
        <form method="post" class="mt-2">
          <input type="hidden" name="action" value="sync_market_rates">
          <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
          <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
          <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">
          <button class="btn btn-outline-primary btn-sm">Actualizar IBR/Rf/Rm (BanRep + Damodaran)</button>
        </form>
        <div class="small text-muted mt-2">
          Ultimo corte mercado: <?php echo $h((string)($inputs['mercado_fecha_corte'] ?? 'N/D')); ?>
          | Fuente: <?php echo $h((string)($inputs['mercado_fuente'] ?? 'N/D')); ?>
          <?php if (trim((string)($inputs['balance_updated_at'] ?? '')) !== ''): ?>
            | Balance actualizado: <?php echo $h((string)$inputs['balance_updated_at']); ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h5">Malla de simulacion (estructura deuda/patrimonio)</h2>
        <form method="post">
          <input type="hidden" name="action" value="save_escenarios">
          <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
          <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
          <input type="hidden" name="anio_comparar" value="<?php echo (int)$selectedCompareYear; ?>">
          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr>
                  <th>Esc</th>
                  <th>% Deuda (Wd)</th>
                  <th>Kd % (auto)</th>
                  <th>% Patrimonio</th>
                  <th>Kd after tax</th>
                  <th>Beta L</th>
                  <th>Ke</th>
                <th>WACC <span class="field-help" title="Costo promedio ponderado de capital. Es la tasa mínima que debe rendir la operación para crear valor.">?</span></th>
                  <th>Valor empresa</th>
                  <th>Precio accion</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ((array)$simulation['rows'] as $i => $row): ?>
                  <tr>
                    <td><?php echo (int)($row['orden'] ?? ($i + 1)); ?></td>
                    <td><input class="form-control form-control-sm" name="wd_pct[]" value="<?php echo $h(number_format((float)($row['wd_pct'] ?? 0.0), 2, ',', '.')); ?>"></td>
                    <td><input class="form-control form-control-sm" name="kd_pct[]" value="<?php echo $h(number_format((float)($row['kd_pct'] ?? 0.0), 4, ',', '.')); ?>" readonly></td>
                    <td><?php echo $pct((float)($row['we_pct'] ?? 0.0)); ?></td>
                    <td><?php echo $pct((float)($row['kd_after_tax_pct'] ?? 0.0)); ?></td>
                    <td><?php echo $num((float)($row['beta_l'] ?? 0.0)); ?></td>
                    <td><?php echo $pct((float)($row['ke_pct'] ?? 0.0)); ?></td>
                    <td><?php echo $pct((float)($row['wacc_pct'] ?? 0.0)); ?></td>
                    <td><?php echo $money((float)($row['valor_empresa'] ?? 0.0)); ?></td>
                    <td><?php echo $money((float)($row['precio_accion'] ?? 0.0)); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <button class="btn btn-primary btn-sm">Guardar malla y recalcular</button>
        </form>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h5">Panoramica del Modelo (referencia Excel)</h2>
        <div class="small text-muted mb-2">Curvas de Ke CAPM, WACC y Valor de la Empresa frente al porcentaje de deuda.</div>
        <div class="row g-3">
          <div class="col-md-4"><canvas id="chartKeVsWd"></canvas></div>
          <div class="col-md-4"><canvas id="chartWaccVsWd"></canvas></div>
          <div class="col-md-4"><canvas id="chartValorVsWd"></canvas></div>
        </div>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-12">
        <div class="card shadow-sm">
          <div class="card-body">
            <h2 class="h5 mb-3">Panel de Decision Financiera</h2>
            <?php
            $dp = is_array($decisionPanel ?? null) ? (array)$decisionPanel : [];
            $signal = strtolower(trim((string)($dp['signal'] ?? 'amarillo')));
            $signalClass = $signal === 'verde' ? 'success' : ($signal === 'rojo' ? 'danger' : 'warning text-dark');
            $ea = (array)($dp['estructura_actual'] ?? []);
            $eo = (array)($dp['estructura_objetivo'] ?? []);
            ?>
            <div class="mb-2">
              <span class="badge bg-<?php echo $h($signalClass); ?>">Semaforo: <?php echo $h(ucfirst($signal)); ?></span>
            </div>
            <div class="row g-3">
              <div class="col-md-3">
                <div class="small text-muted">Estructura actual</div>
                <div>Wd <?php echo $pct((float)($ea['wd_pct'] ?? 0.0)); ?> / We <?php echo $pct((float)($ea['we_pct'] ?? 0.0)); ?></div>
                <div>WACC: <?php echo $pct((float)($ea['wacc_pct'] ?? 0.0)); ?></div>
              </div>
              <div class="col-md-3">
                <div class="small text-muted">Estructura objetivo</div>
                <div>Wd <?php echo $pct((float)($eo['wd_pct'] ?? 0.0)); ?> / We <?php echo $pct((float)($eo['we_pct'] ?? 0.0)); ?></div>
                <div>WACC: <?php echo $pct((float)($eo['wacc_pct'] ?? 0.0)); ?></div>
              </div>
              <div class="col-md-3">
                <div class="small text-muted">Tasas para negociar</div>
                <div>Oferta actual: <?php echo $pct((float)($dp['tasa_oferta_actual_pct'] ?? 0.0)); ?></div>
                <div>Tasa objetivo: <?php echo $pct((float)($dp['tasa_objetivo_pct'] ?? 0.0)); ?></div>
                <div>Tasa maxima: <?php echo $pct((float)($dp['tasa_maxima_pct'] ?? 0.0)); ?></div>
              </div>
              <div class="col-md-3">
                <div class="small text-muted">Cupo sugerido</div>
                <div>Adicional recomendado: <?php echo $money((float)($dp['monto_adicional_recomendado'] ?? 0.0)); ?></div>
                <div>Maximo a comprometer: <?php echo $money((float)($dp['monto_maximo_comprometer'] ?? 0.0)); ?></div>
              </div>
            </div>
            <hr>
            <div><strong>Accion recomendada:</strong> <?php echo $h((string)($dp['action'] ?? '')); ?></div>
            <div class="small text-muted">Valor empresa objetivo: <?php echo $money((float)($dp['valor_empresa_objetivo'] ?? 0.0)); ?> | Precio accion objetivo: <?php echo $money((float)($dp['precio_accion_objetivo'] ?? 0.0)); ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h2 class="h6">Resultado objetivo por valor empresa</h2>
            <?php $bestValue = (array)($simulation['best_by_value'] ?? []); ?>
            <div class="small text-muted">Estructura optima: Deuda <?php echo $pct((float)($bestValue['wd_pct'] ?? 0.0)); ?> / Patrimonio <?php echo $pct((float)($bestValue['we_pct'] ?? 0.0)); ?></div>
            <div><strong>Valor maximo de la empresa:</strong> <?php echo $money((float)($bestValue['valor_empresa'] ?? 0.0)); ?></div>
            <div><strong>Precio por accion:</strong> <?php echo $money((float)($bestValue['precio_accion'] ?? 0.0)); ?></div>
            <div><strong>WACC en punto optimo:</strong> <?php echo $pct((float)($bestValue['wacc_pct'] ?? 0.0)); ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h2 class="h6">Resultado objetivo por precio accion</h2>
            <?php $bestPrice = (array)($simulation['best_by_price'] ?? []); ?>
            <div class="small text-muted">Estructura optima: Deuda <?php echo $pct((float)($bestPrice['wd_pct'] ?? 0.0)); ?> / Patrimonio <?php echo $pct((float)($bestPrice['we_pct'] ?? 0.0)); ?></div>
            <div><strong>Precio maximo por accion:</strong> <?php echo $money((float)($bestPrice['precio_accion'] ?? 0.0)); ?></div>
            <div><strong>Valor empresa en ese punto:</strong> <?php echo $money((float)($bestPrice['valor_empresa'] ?? 0.0)); ?></div>
            <div><strong>WACC:</strong> <?php echo $pct((float)($bestPrice['wacc_pct'] ?? 0.0)); ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h5">Comparativo historico por anio</h2>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle mb-0">
            <thead>
              <tr>
                <th>Anio</th>
                <th>Wd optimo</th>
                <th>We optimo</th>
                <th>WACC optimo</th>
                <th>Valor empresa max</th>
                <th>Precio accion max</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ((array)$historical as $row): ?>
                <tr>
                  <td><?php echo (int)($row['anio'] ?? 0); ?></td>
                  <td><?php echo $pct((float)($row['wd_optimo_pct'] ?? 0.0)); ?></td>
                  <td><?php echo $pct((float)($row['we_optimo_pct'] ?? 0.0)); ?></td>
                  <td><?php echo $pct((float)($row['wacc_optimo_pct'] ?? 0.0)); ?></td>
                  <td><?php echo $money((float)($row['valor_empresa_max'] ?? 0.0)); ?></td>
                  <td><?php echo $money((float)($row['precio_accion_max'] ?? 0.0)); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mt-3">
      <div class="card-body">
        <h2 class="h5">Comparativo grafico anio seleccionado vs anio anterior</h2>
        <?php if ((bool)($chartCompare['has_compare_data'] ?? false) !== true): ?>
          <div class="alert alert-warning py-2">
            No hay datos para el anio comparativo <?php echo (int)($chartCompare['compare_year'] ?? ((int)$selectedYear - 1)); ?>.
            Se muestran valores en cero para referencia visual.
          </div>
        <?php endif; ?>
        <?php if ((bool)($chartCompare['has_selected_data'] ?? false) !== true): ?>
          <div class="alert alert-danger py-2">
            No hay datos para el anio seleccionado <?php echo (int)($chartCompare['selected_year'] ?? (int)$selectedYear); ?>.
            Guarda supuestos o sincroniza informacion para activar el comparativo.
          </div>
        <?php endif; ?>
        <div class="row g-3">
          <div class="col-md-4"><canvas id="chartWacc"></canvas></div>
          <div class="col-md-4"><canvas id="chartValor"></canvas></div>
          <div class="col-md-4"><canvas id="chartPrecio"></canvas></div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mt-3">
      <div class="card-body">
        <h2 class="h5">Formulas de referencia (Excel base)</h2>
        <div class="small text-muted mb-2">Estas formulas se usan como trazabilidad para revision del analista.</div>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle mb-0">
            <thead>
              <tr>
                <th>Celda</th>
                <th>Concepto</th>
                <th>Formula</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ((array)$excelFormulaRows as $f): ?>
                <tr>
                  <td><?php echo $h((string)($f['celda'] ?? '')); ?></td>
                  <td><?php echo $h((string)($f['concepto'] ?? '')); ?></td>
                  <td><code><?php echo $h((string)($f['formula'] ?? '')); ?></code></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mt-3">
      <div class="card-body">
        <h2 class="h5">Cuadro de Variables de Juicio</h2>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle mb-0">
            <thead>
              <tr>
                <th>Variable</th>
                <th>Actual</th>
                <th>Simulada</th>
                <th>Meta / Rango</th>
                <th>Semaforo</th>
                <th>Lectura real</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ((array)$judgementMatrix as $row): ?>
                <tr>
                  <td><?php echo $h((string)($row['variable'] ?? '')); ?></td>
                  <td><?php echo $h($fmt((float)($row['actual'] ?? 0.0), (string)($row['unidad'] ?? ''))); ?></td>
                  <td><?php echo $h($fmt((float)($row['simulada'] ?? 0.0), (string)($row['unidad'] ?? ''))); ?></td>
                  <td><?php echo $h((string)($row['meta'] ?? '')); ?></td>
                  <td><span class="badge bg-<?php echo $h($badge((string)($row['semaforo'] ?? ''))); ?>"><?php echo $h(ucfirst((string)($row['semaforo'] ?? ''))); ?></span></td>
                  <td><?php echo $h((string)($row['lectura'] ?? '')); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mt-3 mb-4">
      <div class="card-body">
        <h2 class="h5">Leyenda para Entender los Factores</h2>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead>
              <tr>
                <th>Factor</th>
                <th>Que es</th>
                <th>Como leerlo en decisiones reales</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ((array)$legendRows as $item): ?>
                <tr>
                  <td><strong><?php echo $h((string)($item['factor'] ?? '')); ?></strong></td>
                  <td><?php echo $h((string)($item['definicion'] ?? '')); ?></td>
                  <td><?php echo $h((string)($item['lectura'] ?? '')); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
  <script>
    (() => {
      const anioSelect = document.getElementById('anioSelect');
      const anioCmpInput = document.getElementById('anioCompararInput');
      const anioCmpHidden = document.getElementById('anioCompararHidden');
      const anioGet = document.getElementById('anioGet');
      const anioCmpGet = document.getElementById('anioCompararGet');
      if (anioSelect) {
        const syncCompare = () => {
          const y = parseInt(anioSelect.value || '0', 10);
          const prev = isNaN(y) ? 0 : y - 1;
          if (anioCmpInput) anioCmpInput.value = String(prev);
          if (anioCmpHidden) anioCmpHidden.value = String(prev);
          if (anioGet) anioGet.value = String(y);
          if (anioCmpGet) anioCmpGet.value = String(prev);
        };
        anioSelect.addEventListener('change', syncCompare);
        syncCompare();
      }

      const data = <?php echo json_encode($chartCompare, JSON_UNESCAPED_UNICODE); ?>;
      const labels = Array.isArray(data.labels) ? data.labels : [];
      const buildBar = (id, label, values, color) => {
        const el = document.getElementById(id);
        if (!el || typeof Chart === 'undefined') return;
        new Chart(el, {
          type: 'bar',
          data: {
            labels,
            datasets: [{ label, data: values, backgroundColor: color }]
          },
          options: {
            responsive: true,
            plugins: { legend: { display: true } },
            scales: { y: { beginAtZero: true } }
          }
        });
      };
      buildBar('chartWacc', 'WACC %', data.wacc || [], '#0d6efd');
      buildBar('chartValor', 'Valor Empresa', data.valor || [], '#198754');
      buildBar('chartPrecio', 'Precio Accion', data.precio || [], '#fd7e14');

      const simRows = <?php echo json_encode((array)($simulation['rows'] ?? []), JSON_UNESCAPED_UNICODE); ?>;
      const wdLabels = simRows.map(r => (Number(r.wd_pct || 0)).toFixed(0) + '%');
      const keData = simRows.map(r => Number(r.ke_pct || 0));
      const waccData = simRows.map(r => Number(r.wacc_pct || 0));
      const valueData = simRows.map(r => Number(r.valor_empresa || 0));

      const buildLine = (id, label, values, color) => {
        const el = document.getElementById(id);
        if (!el || typeof Chart === 'undefined') return;
        new Chart(el, {
          type: 'line',
          data: {
            labels: wdLabels,
            datasets: [{
              label,
              data: values,
              borderColor: color,
              backgroundColor: color,
              tension: 0.25,
              pointRadius: 3
            }]
          },
          options: {
            responsive: true,
            plugins: { legend: { display: true } },
            scales: { y: { beginAtZero: false } }
          }
        });
      };
      buildLine('chartKeVsWd', 'Ke CAPM (%)', keData, '#0d6efd');
      buildLine('chartWaccVsWd', 'WACC (%)', waccData, '#6f42c1');
      buildLine('chartValorVsWd', 'Valor de la Empresa', valueData, '#198754');
    })();
  </script>
</body>

</html>
