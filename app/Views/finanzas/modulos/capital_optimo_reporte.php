<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$money = static fn(float $v): string => number_format($v, 2, ',', '.');
$pct = static fn(float $v): string => number_format($v, 2, ',', '.') . '%';
$dp = is_array($decisionPanel ?? null) ? (array)$decisionPanel : [];
$ea = (array)($dp['estructura_actual'] ?? []);
$eo = (array)($dp['estructura_objetivo'] ?? []);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Informe Ejecutivo - Capital Optimo</title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
  <style>
    @media print { .no-print { display:none !important; } }
    body { background:#fff; }
  </style>
</head>
<body>
  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h4 m-0">Informe Ejecutivo - Capital Optimo</h1>
      <button class="btn btn-dark btn-sm no-print" onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>
    <div class="small text-muted mb-3">Area ID: <?php echo (int)$selectedAreaId; ?> | Anio: <?php echo (int)$selectedYear; ?> | Comparativo: <?php echo (int)$selectedCompareYear; ?></div>

    <div class="card mb-3">
      <div class="card-body">
        <h2 class="h6">Decision recomendada</h2>
        <p class="mb-2"><strong>Semaforo:</strong> <?php echo $h(ucfirst((string)($dp['signal'] ?? 'amarillo'))); ?></p>
        <p class="mb-0"><?php echo $h((string)($dp['action'] ?? '')); ?></p>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <h2 class="h6">Resumen financiero clave</h2>
        <ul class="mb-0">
          <li>Estructura actual: Wd <?php echo $pct((float)($ea['wd_pct'] ?? 0.0)); ?> / We <?php echo $pct((float)($ea['we_pct'] ?? 0.0)); ?> | WACC <?php echo $pct((float)($ea['wacc_pct'] ?? 0.0)); ?></li>
          <li>Estructura objetivo: Wd <?php echo $pct((float)($eo['wd_pct'] ?? 0.0)); ?> / We <?php echo $pct((float)($eo['we_pct'] ?? 0.0)); ?> | WACC <?php echo $pct((float)($eo['wacc_pct'] ?? 0.0)); ?></li>
          <li>Tasa oferta actual: <?php echo $pct((float)($dp['tasa_oferta_actual_pct'] ?? 0.0)); ?> | Tasa objetivo: <?php echo $pct((float)($dp['tasa_objetivo_pct'] ?? 0.0)); ?> | Tasa maxima: <?php echo $pct((float)($dp['tasa_maxima_pct'] ?? 0.0)); ?></li>
          <li>Valor empresa objetivo: <?php echo $money((float)($dp['valor_empresa_objetivo'] ?? 0.0)); ?> | Precio accion objetivo: <?php echo $money((float)($dp['precio_accion_objetivo'] ?? 0.0)); ?></li>
          <li>Monto adicional recomendado: <?php echo $money((float)($dp['monto_adicional_recomendado'] ?? 0.0)); ?> | Monto maximo a comprometer: <?php echo $money((float)($dp['monto_maximo_comprometer'] ?? 0.0)); ?></li>
        </ul>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <h2 class="h6">Riesgos y control</h2>
        <ul class="mb-0">
          <?php foreach ((array)$judgementMatrix as $row): ?>
            <?php if (strtolower((string)($row['semaforo'] ?? '')) === 'rojo'): ?>
              <li><strong><?php echo $h((string)($row['variable'] ?? '')); ?>:</strong> <?php echo $h((string)($row['lectura'] ?? '')); ?></li>
            <?php endif; ?>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <h2 class="h6">Plan de ejecucion</h2>
        <ol class="mb-0">
          <?php foreach ((array)$executionPlan as $step): ?>
            <li><?php echo $h((string)$step); ?></li>
          <?php endforeach; ?>
        </ol>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <h2 class="h6">Formulas empleadas (trazabilidad tecnica)</h2>
        <div class="small text-muted mb-2">Incluye formulas de origen Excel y formulas de valoracion empresarial con crecimiento y perpetuidad.</div>

        <h3 class="h6 mt-2">A. Formulas base del Excel (motor de simulacion)</h3>
        <div class="table-responsive mb-3">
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

        <h3 class="h6">B. Formulas de valoracion empresarial (con crecimiento y perpetuidad)</h3>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle mb-0">
            <thead>
              <tr>
                <th>Grupo</th>
                <th>Formula</th>
                <th>Definicion</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ((array)$valuationFormulaRows as $f): ?>
                <tr>
                  <td><?php echo $h((string)($f['grupo'] ?? '')); ?></td>
                  <td><code><?php echo $h((string)($f['formula'] ?? '')); ?></code></td>
                  <td><?php echo $h((string)($f['nota'] ?? '')); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="small text-muted mt-2">
          Nota metodologica: para modelos con crecimiento estable se exige <strong>g &lt; WACC</strong>; si no se cumple, la perpetuidad no es valida.
        </div>
      </div>
    </div>

    <div class="small text-muted">Documento generado por modulo Capital Optimo para soporte de comite financiero.</div>
  </main>
</body>
</html>
