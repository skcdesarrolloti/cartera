<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');

$formatMoney = static fn(float $value): string => number_format($value, 2, ',', '.');
$commercialMode = (bool)($isCommercialMode ?? false);
$badgeClass = static function (string $state): string {
  return match ($state) {
    'alerta_alza' => 'danger',
    'revision' => 'warning text-dark',
    'alerta_baja' => 'info text-dark',
    'estable' => 'success',
    default => 'secondary',
  };
};
$stateLabel = static function (string $state): string {
  return match ($state) {
    'alerta_alza' => 'Alza alta',
    'revision' => 'Revisar',
    'alerta_baja' => 'Baja alta',
    'estable' => 'Estable',
    default => 'Sin base',
  };
};

$activeTab = trim((string)($_REQUEST['tab'] ?? 'principal'));
$viewMode = trim((string)($_REQUEST['view_mode'] ?? ''));
if ($activeTab === '') {
  $activeTab = 'principal';
}
if ($commercialMode && $activeTab !== 'anticipos') {
  $activeTab = 'anticipos';
}

$jsonOrEmpty = static fn($value): string => is_string($value) && trim($value) !== '' ? $value : '[]';
$monthlyLabelsSafe = $jsonOrEmpty($monthlyLabelsJson ?? null);
$monthlyTotalsSafe = $jsonOrEmpty($monthlyTotalsJson ?? null);
$monthlyCoproCountsSafe = $jsonOrEmpty($monthlyCoproCountsJson ?? null);
$monthlyPaidSafe = $jsonOrEmpty($monthlyPaidJson ?? null);
$topChartLabelsSafe = $jsonOrEmpty($topChartLabelsJson ?? null);
$topChartValuesSafe = $jsonOrEmpty($topChartValuesJson ?? null);
$historyChartLabelsSafe = $jsonOrEmpty($historyChartLabelsJson ?? null);
$historyChartValuesSafe = $jsonOrEmpty($historyChartValuesJson ?? null);
$historyAnnualLabelsSafe = $jsonOrEmpty($historyAnnualLabelsJson ?? null);
$historyAnnualDatasetsSafe = $jsonOrEmpty($historyAnnualDatasetsJson ?? null);
$anticiposChartLabelsSafe = $jsonOrEmpty($anticiposChartLabelsJson ?? null);
$anticiposChartValuesSafe = $jsonOrEmpty($anticiposChartValuesJson ?? null);
$anticiposRiskValuesSafe = $jsonOrEmpty($anticiposRiskValuesJson ?? null);
$isExactCoproScope = trim((string)($selectedCoproNombre ?? '')) !== '' || count((array)($summaryRows ?? [])) === 1;
$isYearScope = (int)($selectedMonth ?? 0) === 0;
$principalIsCoproTrace = (bool)($principalIsCoproTrace ?? false);
$principalDataSource = trim((string)($principalDataSource ?? 'simi'));
$principalSummaryRows = (array)($principalSummaryRows ?? $summaryRows ?? []);

$yearTotalTransfer = 0.0;
foreach (($monthlyControlRows ?? []) as $row) {
  $yearTotalTransfer += (float)($row['total_transfer'] ?? 0.0);
}
$principalScopeLabel = 'Area completa';
if (trim((string)($selectedCoproNombre ?? '')) !== '') {
  $principalScopeLabel = 'Copropiedad: ' . trim((string)$selectedCoproNombre);
} elseif (count((array)($summaryRows ?? [])) === 1) {
  $onlyRow = (array)($summaryRows[0] ?? []);
  $onlyName = trim((string)($onlyRow['copropiedad_nombre'] ?? ''));
  if ($onlyName !== '') {
    $principalScopeLabel = 'Copropiedad: ' . $onlyName;
  }
}
if ($isYearScope) {
  $principalScopeLabel .= ' | Periodo: Todo el año';
}
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h($title); ?></title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
  <style>
    .kpi-card {
      border-left: 4px solid #0d6efd;
    }

    .tab-card {
      border-top: 0;
      border-radius: 0 0 .75rem .75rem;
    }

    .chart-box {
      height: 300px;
    }

    .sticky-head thead th {
      position: sticky;
      top: 0;
      background: #fff;
      z-index: 1;
    }

    .inm-nuevos-header {
      background: #fff3cd !important;
    }

    .inm-nuevos-cell {
      background: #fff9e6;
    }

    .inm-nuevos-cell input {
      border-color: #f0ad4e;
      box-shadow: inset 0 0 0 1px rgba(240, 173, 78, .15);
    }

    .table-quick-guide {
      background: #eef6ff;
      border: 1px solid #cfe2ff;
      border-radius: .5rem;
      padding: .6rem .75rem;
      font-size: .9rem;
    }

    .admin-name-cell {
      min-width: 260px;
      font-weight: 600;
    }

    .mini-pill {
      border: 1px solid #dee2e6;
      background: #fff;
      border-radius: 999px;
      padding: .1rem .45rem;
      font-size: .75rem;
      line-height: 1.2;
      cursor: pointer;
    }
  </style>
</head>

<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h4 m-0"><?php echo $h($title); ?></h1>
      <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h(\App\Navigation\DashboardNavigationContext::href($url('finanzas/dashboard'), $_GET, isset($selectedYear) ? (int)$selectedYear : null, isset($selectedMonth) ? (int)$selectedMonth : null, isset($selectedAreaId) ? (int)$selectedAreaId : null)); ?>">Dashboard</a>
      </div>
    </div>

    <?php foreach (($messages ?? []) as $message): ?>
      <div class="alert alert-success py-2"><?php echo $h((string)$message); ?></div>
    <?php endforeach; ?>
    <?php foreach (($errors ?? []) as $error): ?>
      <div class="alert alert-danger py-2"><?php echo $h((string)$error); ?></div>
    <?php endforeach; ?>
    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <div class="small text-muted mb-2">
          Flujo: subes SIMI, consolidas por copropiedad, generas archivo de banco, programas notificaciones y sigues el historico.
        </div>
        <form method="get" class="row g-3 align-items-end" id="top-filter-form">
          <input type="hidden" name="tab" id="top-filter-tab" value="<?php echo $h($activeTab); ?>">
          <?php if ($viewMode !== ''): ?><input type="hidden" name="view_mode" value="<?php echo $h($viewMode); ?>"><?php endif; ?>
          <div class="col-md-3">
            <label class="form-label">Area</label>
            <select class="form-select" name="area_id" required>
              <?php foreach (($areas ?? []) as $area): ?>
                <?php $areaId = (int)($area['id'] ?? 0); ?>
                <option value="<?php echo $areaId; ?>" <?php echo $areaId === (int)$selectedAreaId ? 'selected' : ''; ?>>
                  <?php echo $h((string)($area['nombre'] ?? '')); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Ano</label>
            <select class="form-select" name="anio">
              <?php foreach (($yearOptions ?? []) as $year): ?>
                <option value="<?php echo (int)$year; ?>" <?php echo (int)$year === (int)$selectedYear ? 'selected' : ''; ?>><?php echo (int)$year; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Mes</label>
            <select class="form-select" name="mes">
              <?php foreach (($monthOptions ?? []) as $monthNumber => $monthName): ?>
                <option value="<?php echo (int)$monthNumber; ?>" <?php echo (int)$monthNumber === (int)$selectedMonth ? 'selected' : ''; ?>>
                  <?php echo $h((string)$monthName); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Tipo busqueda</label>
            <?php $searchFieldView = (string)($searchField ?? 'nombre'); ?>
            <select class="form-select" name="search_field" id="search-field-select">
              <option value="nit" <?php echo $searchFieldView === 'nit' ? 'selected' : ''; ?>>NIT</option>
              <option value="nombre" <?php echo $searchFieldView === 'nombre' ? 'selected' : ''; ?>>Nombre</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Buscar</label>
            <?php
            $searchPlaceholder = match ($searchFieldView) {
              'nit' => 'Ej: 900123456',
              'nombre' => 'Ej: Bosques del Norte',
              default => 'Escribe NIT o nombre',
            };
            $searchListAttr = ($searchFieldView === 'nombre' && ($coproNameMatches ?? []) !== []) ? 'copro-name-suggest' : '';
            ?>
            <input
              class="form-control"
              type="text"
              id="search-query-input"
              name="q"
              value="<?php echo $h((string)($searchQuery ?? '')); ?>"
              placeholder="<?php echo $h($searchPlaceholder); ?>"
              autocomplete="off"
              spellcheck="false"
              <?php echo $searchListAttr !== '' ? 'list="' . $h($searchListAttr) . '"' : ''; ?>
            >
            <?php if ($searchListAttr !== ''): ?>
              <datalist id="copro-name-suggest">
                <?php foreach ((array)($coproNameMatches ?? []) as $nameMatch): ?>
                  <option value="<?php echo $h((string)$nameMatch); ?>"><?php echo $h((string)$nameMatch); ?></option>
                <?php endforeach; ?>
              </datalist>
            <?php endif; ?>
          </div>
          <div class="col-md-2">
            <button class="btn btn-primary w-100">Actualizar vista</button>
          </div>
          <?php if ((string)($searchFieldView ?? 'nombre') === 'nombre' && trim((string)($searchQuery ?? '')) !== ''): ?>
            <div class="col-12" id="search-name-matches-block">
              <label class="form-label mb-1">Coincidencias de copropiedad (selecciona una exacta)</label>
              <select class="form-select" name="copro_nombre" id="search-copro-nombre">
                <option value="">Todas las coincidencias</option>
                <?php foreach (($coproNameMatches ?? []) as $nameMatch): ?>
                  <option value="<?php echo $h((string)$nameMatch); ?>" <?php echo (string)$nameMatch === (string)($selectedCoproNombre ?? '') ? 'selected' : ''; ?>>
                    <?php echo $h((string)$nameMatch); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="form-text">
                <?php if (($coproNameMatches ?? []) !== []): ?>
                  Se encontraron <?php echo (int)count((array)$coproNameMatches); ?> coincidencias para “<?php echo $h((string)($searchQuery ?? '')); ?>”.
                <?php else: ?>
                  No se encontraron coincidencias por nombre para “<?php echo $h((string)($searchQuery ?? '')); ?>”.
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>
        </form>
      </div>
    </div>

    <ul class="nav nav-tabs" role="tablist">
      <?php if (!$commercialMode): ?>
        <li class="nav-item"><button class="nav-link <?php echo $activeTab === 'principal' ? 'active' : ''; ?>" data-bs-toggle="tab" data-bs-target="#tab-principal" type="button">Hoja principal</button></li>
        <li class="nav-item"><button class="nav-link <?php echo $activeTab === 'simi' ? 'active' : ''; ?>" data-bs-toggle="tab" data-bs-target="#tab-simi" type="button">Cargue SIMI</button></li>
        <li class="nav-item"><button class="nav-link <?php echo $activeTab === 'admin_master' ? 'active' : ''; ?>" data-bs-toggle="tab" data-bs-target="#tab-admin-master" type="button">Admin maestras</button></li>
      <?php endif; ?>
      <li class="nav-item"><button class="nav-link <?php echo $activeTab === 'anticipos' ? 'active' : ''; ?>" data-bs-toggle="tab" data-bs-target="#tab-anticipos" type="button">Anticipos</button></li>
      <?php if (!$commercialMode): ?>
        <li class="nav-item"><button class="nav-link <?php echo $activeTab === 'banco' ? 'active' : ''; ?>" data-bs-toggle="tab" data-bs-target="#tab-banco" type="button">Archivo banco</button></li>
        <li class="nav-item"><button class="nav-link <?php echo $activeTab === 'notificaciones' ? 'active' : ''; ?>" data-bs-toggle="tab" data-bs-target="#tab-notificaciones" type="button">Notificaciones</button></li>
        <li class="nav-item"><button class="nav-link <?php echo $activeTab === 'smtp' ? 'active' : ''; ?>" data-bs-toggle="tab" data-bs-target="#tab-smtp" type="button">SMTP</button></li>
        <li class="nav-item"><button class="nav-link <?php echo $activeTab === 'detalle' ? 'active' : ''; ?>" data-bs-toggle="tab" data-bs-target="#tab-detalle" type="button">Detalle</button></li>
        <li class="nav-item"><button class="nav-link <?php echo $activeTab === 'rechazadas' ? 'active' : ''; ?>" data-bs-toggle="tab" data-bs-target="#tab-rechazadas" type="button">Rechazadas</button></li>
        <li class="nav-item"><button class="nav-link <?php echo $activeTab === 'historial' ? 'active' : ''; ?>" data-bs-toggle="tab" data-bs-target="#tab-historial" type="button">Historial</button></li>
      <?php endif; ?>
    </ul>

    <div class="tab-content card shadow-sm tab-card mb-3">
      <?php if (!$commercialMode): ?>
      <div class="tab-pane fade <?php echo $activeTab === 'principal' ? 'show active' : ''; ?>" id="tab-principal">
        <div class="card-body">
          <h2 class="h6 mb-3">Tablero ejecutivo y gerencial</h2>
          <?php if ($principalDataSource === 'banco'): ?>
            <div class="alert alert-warning py-2">
              <strong>Fuente actual:</strong> Banco (archivo cargado). No hay causacion SIMI para este periodo.
            </div>
          <?php endif; ?>
          <div class="row g-3 mb-3">
            <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted"><?php echo $principalDataSource === 'banco' ? ($isYearScope ? 'Total pagado banco año' : 'Total pagado banco mes') : ($isYearScope ? 'Total traslado año' : 'Total traslado mes'); ?></div><div class="h5 mb-0"><?php echo $formatMoney((float)($summaryCards['total_transfer'] ?? 0.0)); ?></div></div></div></div>
            <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted"><?php echo $isYearScope ? 'Copropiedades año' : 'Copropiedades mes'; ?></div><div class="h5 mb-0"><?php echo (int)($summaryCards['total_copropiedades'] ?? 0); ?></div></div></div></div>
            <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted"><?php echo $principalDataSource === 'banco' ? ($isYearScope ? 'Transacciones banco año' : 'Transacciones banco mes') : ($isYearScope ? 'Inmuebles año' : 'Inmuebles mes'); ?></div><div class="h5 mb-0"><?php echo (int)($summaryCards['total_inmuebles'] ?? 0); ?></div></div></div></div>
            <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted"><?php echo $principalDataSource === 'banco' ? 'Total anual banco' : 'Total anual acumulado'; ?></div><div class="h5 mb-0"><?php echo $formatMoney($yearTotalTransfer); ?></div></div></div></div>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-lg-2 col-md-4"><div class="card h-100"><div class="card-body"><div class="small text-muted">Copropiedades activas</div><div class="h5 mb-0"><?php echo (int)($principalStats['count_active'] ?? 0); ?></div></div></div></div>
            <div class="col-lg-2 col-md-4"><div class="card h-100"><div class="card-body"><div class="small text-muted">Total pagado</div><div class="h5 mb-0"><?php echo $formatMoney((float)($principalStats['total_paid'] ?? 0.0)); ?></div></div></div></div>
            <div class="col-lg-2 col-md-4"><div class="card h-100"><div class="card-body"><div class="small text-muted">Promedio pagado</div><div class="h5 mb-0"><?php echo $formatMoney((float)($principalStats['avg_paid'] ?? 0.0)); ?></div></div></div></div>
            <div class="col-lg-2 col-md-4"><div class="card h-100"><div class="card-body"><div class="small text-muted">Mediana</div><div class="h5 mb-0"><?php echo $formatMoney((float)($principalStats['median_paid'] ?? 0.0)); ?></div></div></div></div>
            <div class="col-lg-2 col-md-4"><div class="card h-100"><div class="card-body"><div class="small text-muted">Desv. estandar</div><div class="h5 mb-0"><?php echo $formatMoney((float)($principalStats['stddev_paid'] ?? 0.0)); ?></div></div></div></div>
            <div class="col-lg-2 col-md-4"><div class="card h-100"><div class="card-body"><div class="small text-muted">Rangos sigma (b/n/a)</div><div class="h6 mb-0"><?php echo (int)($principalStats['sigma_low'] ?? 0); ?> / <?php echo (int)($principalStats['sigma_normal'] ?? 0); ?> / <?php echo (int)($principalStats['sigma_high'] ?? 0); ?></div></div></div></div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-12">
              <div class="alert alert-info py-2 mb-0">
                <strong>Vista actual de graficas:</strong> <?php echo $h($principalScopeLabel); ?>
              </div>
            </div>
            <?php if ((bool)($coproAccountState['has_data'] ?? false) === true): ?>
              <div class="col-12">
                <div class="card border-primary-subtle">
                  <div class="card-body">
                    <h3 class="h6 mb-3">Estado de cuenta de la copropiedad (<?php echo (int)($coproAccountState['anio'] ?? 0); ?>)</h3>
                    <div class="row g-3">
                      <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted">Causado anual</div><div class="h5 mb-0"><?php echo $formatMoney((float)($coproAccountState['causado'] ?? 0.0)); ?></div></div></div></div>
                      <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted">Pagado exitoso anual</div><div class="h5 mb-0"><?php echo $formatMoney((float)($coproAccountState['pagado_exitoso'] ?? 0.0)); ?></div></div></div></div>
                      <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted">Saldo anual</div><div class="h5 mb-0"><?php echo $formatMoney((float)($coproAccountState['saldo'] ?? 0.0)); ?></div></div></div></div>
                      <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted">% conciliación</div><div class="h5 mb-0"><?php echo $h(number_format((float)($coproAccountState['pct_conciliacion'] ?? 0.0), 2, ',', '.')); ?>%</div></div></div></div>
                    </div>
                  </div>
                </div>
              </div>
            <?php endif; ?>
            <div class="<?php echo $isExactCoproScope ? 'col-12' : 'col-lg-8'; ?>"><div class="card h-100"><div class="card-body"><h3 class="h6"><?php echo $isExactCoproScope ? 'Control mensual de giros (copropiedad)' : 'Control mensual de giros'; ?></h3><div class="chart-box"><canvas id="chartMonthly"></canvas></div></div></div></div>
            <?php if (!$isExactCoproScope): ?>
            <div class="col-lg-4"><div class="card h-100"><div class="card-body"><h3 class="h6">Ranking copropiedades (<?php echo $isYearScope ? 'año' : 'mes'; ?>)</h3><div class="small text-muted mb-1">Vista general (copropiedades con mayor giro)</div><div class="chart-box" id="chartTopBox"><canvas id="chartTop"></canvas></div></div></div></div>
            <?php endif; ?>
          </div>

          <div class="card mb-3">
            <div class="card-body">
              <h3 class="h6 mb-2">Historico por copropiedad</h3>
              <form method="get" class="row g-2 align-items-end mb-3">
                <input type="hidden" name="tab" value="principal">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                <input type="hidden" name="q" value="<?php echo $h((string)($searchQuery ?? '')); ?>">
                <div class="col-lg-9">
                  <label class="form-label">Copropiedad</label>
                  <select class="form-select" name="hist_copro_key">
                    <?php foreach (($principalSummaryRows ?? []) as $row): ?>
                      <?php $key = (string)($row['copro_key'] ?? ''); ?>
                      <option value="<?php echo $h($key); ?>" <?php echo $key === (string)($histCoproKey ?? '') ? 'selected' : ''; ?>>
                        <?php echo $h((string)($row['copropiedad_nombre'] ?? '')); ?> - <?php echo $h((string)($row['nit'] ?? '')); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-lg-3 d-grid"><button class="btn btn-outline-primary">Ver historico</button></div>
              </form>
              <div class="chart-box mb-3"><canvas id="chartHistory"></canvas></div>
              <div class="chart-box mb-3"><canvas id="chartHistoryAnnual"></canvas></div>
              <div class="table-responsive sticky-head" style="max-height:280px;">
                <table class="table table-sm table-striped align-middle mb-0">
                  <thead><tr><th>Ano</th><th>Mes</th><th>Total giro</th><th>Inmuebles</th><th>Promedio inmueble</th></tr></thead>
                  <tbody>
                    <?php foreach (($copropiedadHistoryRows ?? []) as $row): ?>
                      <tr>
                        <td><?php echo (int)($row['anio'] ?? 0); ?></td>
                        <td><?php echo $h((string)($monthOptions[(int)($row['mes'] ?? 0)] ?? ('Mes ' . (int)($row['mes'] ?? 0)))); ?></td>
                        <td><?php echo $formatMoney((float)($row['total_giro'] ?? 0.0)); ?></td>
                        <td><?php echo (int)($row['inmuebles_count'] ?? 0); ?></td>
                        <td><?php echo $formatMoney((float)($row['promedio_inmueble'] ?? 0.0)); ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if (($copropiedadHistoryRows ?? []) === []): ?><tr><td colspan="5" class="text-muted">Sin historico para la copropiedad seleccionada.</td></tr><?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-body">
              <h3 class="h6">Control mensual <?php echo (int)$selectedYear; ?></h3>
              <div class="table-responsive">
                <table class="table table-sm table-striped align-middle mb-0">
                  <?php if ($principalIsCoproTrace): ?>
                    <thead><tr><th>Mes</th><th>Causado SIMI</th><th>Pagado exitoso banco</th><th>Saldo</th><th>Tx exitosas / total</th><th>Estado</th></tr></thead>
                  <?php else: ?>
                    <thead><tr><th>Mes</th><th>Total traslado</th><th>Copropiedades</th><th>Inmuebles</th><th>Estado</th></tr></thead>
                  <?php endif; ?>
                  <tbody>
                    <?php foreach (($monthlyControlRows ?? []) as $row): ?>
                      <?php $m = (int)($row['mes'] ?? 0); ?>
                      <?php if ($principalIsCoproTrace): ?>
                        <?php $causado = (float)($row['causado'] ?? 0.0); ?>
                        <?php $pagado = (float)($row['pagado_exitoso'] ?? 0.0); ?>
                        <?php $saldo = (float)($row['saldo'] ?? 0.0); ?>
                        <tr>
                          <td><?php echo $h((string)($monthOptions[$m] ?? ('Mes ' . $m))); ?></td>
                          <td><?php echo $formatMoney($causado); ?></td>
                          <td><?php echo $formatMoney($pagado); ?></td>
                          <td><?php echo $formatMoney($saldo); ?></td>
                          <td><?php echo (int)($row['tx_exitosas'] ?? 0); ?> / <?php echo (int)($row['tx_total'] ?? 0); ?></td>
                          <td><?php echo $h((string)($row['estado'] ?? 'SIN MOVIMIENTO')); ?></td>
                        </tr>
                      <?php else: ?>
                        <?php $t = (float)($row['total_transfer'] ?? 0.0); ?>
                        <tr>
                          <td><?php echo $h((string)($monthOptions[$m] ?? ('Mes ' . $m))); ?></td>
                          <td><?php echo $formatMoney($t); ?></td>
                          <td><?php echo (int)($row['total_copropiedades'] ?? 0); ?></td>
                          <td><?php echo (int)($row['total_inmuebles'] ?? 0); ?></td>
                          <td><?php echo $t > 0 ? '<span class="badge text-bg-success">Con movimiento</span>' : '<span class="badge text-bg-secondary">Sin movimiento</span>'; ?></td>
                        </tr>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <?php if (trim((string)($selectedCoproNombre ?? '')) !== '' || trim((string)($searchQuery ?? '')) !== ''): ?>
            <div class="card mt-3">
              <div class="card-body">
                <h3 class="h6 mb-2">Trazabilidad anual de la copropiedad (Causación vs Pago banco)</h3>
                <div class="table-responsive">
                  <table class="table table-sm table-striped align-middle mb-0">
                    <thead>
                      <tr>
                        <th>Año</th>
                        <th>Causado SIMI</th>
                        <th>Girado banco</th>
                        <th>Pagado exitoso</th>
                        <th>Saldo</th>
                        <th>Tx exitosas / total</th>
                        <th>Estado</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ((array)($coproYearTraceRows ?? []) as $tr): ?>
                        <tr>
                          <td><?php echo (int)($tr['anio'] ?? 0); ?></td>
                          <td><?php echo $formatMoney((float)($tr['causado'] ?? 0.0)); ?></td>
                          <td><?php echo $formatMoney((float)($tr['girado'] ?? 0.0)); ?></td>
                          <td><?php echo $formatMoney((float)($tr['pagado_exitoso'] ?? 0.0)); ?></td>
                          <td><?php echo $formatMoney((float)($tr['saldo'] ?? 0.0)); ?></td>
                          <td><?php echo (int)($tr['tx_exitosas'] ?? 0); ?> / <?php echo (int)($tr['tx_total'] ?? 0); ?></td>
                          <td><?php echo $h((string)($tr['estado'] ?? '')); ?></td>
                        </tr>
                      <?php endforeach; ?>
                      <?php if ((array)($coproYearTraceRows ?? []) === []): ?><tr><td colspan="7" class="text-muted">Sin trazabilidad anual para la copropiedad seleccionada.</td></tr><?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <?php if (($bankAuditRows ?? []) !== []): ?>
            <div class="card mt-3">
              <div class="card-body">
                <h3 class="h6 mb-2">Pagos banco por copropiedad (<?php echo $isYearScope ? 'año seleccionado' : 'mes seleccionado'; ?>)</h3>
                <div class="table-responsive sticky-head" style="max-height:280px;">
                  <table class="table table-sm table-striped align-middle mb-0">
                    <thead><tr><th>Copropiedad</th><th>NIT</th><th>Girado banco</th><th>Pagado exitoso</th><th>Estado</th></tr></thead>
                    <tbody>
                      <?php foreach (($bankAuditRows ?? []) as $bRow): ?>
                        <tr>
                          <td><?php echo $h((string)($bRow['copropiedad_nombre'] ?? '')); ?></td>
                          <td><?php echo $h((string)($bRow['nit'] ?? '')); ?></td>
                          <td><?php echo $formatMoney((float)($bRow['girado_banco'] ?? 0.0)); ?></td>
                          <td><?php echo $formatMoney((float)($bRow['pagado_exitoso'] ?? 0.0)); ?></td>
                          <td><?php echo $h((string)($bRow['estado'] ?? '')); ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="tab-pane fade <?php echo $activeTab === 'simi' ? 'show active' : ''; ?>" id="tab-simi">
        <div class="card-body">
          <h2 class="h6 mb-2">Cargue SIMI</h2>
          <div class="small text-muted mb-3">Columnas sugeridas: Administracion, Inmueble, Vr. Giro, NIT, Cuenta, Banco, Correo.</div>
          <div class="row g-2 align-items-end mb-3">
            <div class="col-md-8">
              <form method="post" enctype="multipart/form-data" class="row g-2 align-items-end">
                <input type="hidden" name="action" value="upload_admones">
                <input type="hidden" name="tab" value="simi">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                <div class="col-12"><label class="form-label">Archivo XLS/XLSX/CSV</label><input class="form-control" type="file" name="admones_file" accept=".xls,.xlsx,.csv" required></div>
                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="clear_previous" id="clear_previous" value="1" checked><label class="form-check-label" for="clear_previous">Borrar informacion anterior del periodo</label></div></div>
                <div class="col-12 d-grid"><button class="btn btn-success">Subir SIMI y procesar</button></div>
              </form>
            </div>
            <div class="col-md-4">
              <form method="post" class="mb-2">
                <input type="hidden" name="action" value="rebuild_summary">
                <input type="hidden" name="tab" value="simi">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                <button class="btn btn-outline-secondary w-100">Recalcular resumen</button>
              </form>
              <a class="btn btn-outline-primary w-100 mb-2" href="<?php echo $h($url('finanzas/recaudos/copropiedades')); ?>?tab=simi&area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&download=plantilla_simi_xlsx">Descargar plantilla SIMI (Excel)</a>
              <a class="btn btn-outline-primary w-100" href="<?php echo $h($url('finanzas/recaudos/copropiedades')); ?>?tab=simi&area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&download=plantilla_complementaria_xlsx">Descargar plantilla complementaria</a>
            </div>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle mb-0">
              <thead><tr><th>Copropiedad</th><th>NIT</th><th>Inmuebles</th><th>Total giro</th><th>Promedio inmueble</th><th>Semaforo</th></tr></thead>
              <tbody>
                <?php foreach (($summaryRows ?? []) as $row): ?>
                  <?php $incState = (string)($row['incremento_estado'] ?? 'sin_base'); ?>
                  <tr>
                    <td><?php echo $h((string)($row['copropiedad_nombre'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['nit'] ?? '')); ?></td>
                    <td><?php echo (int)($row['inmuebles_count'] ?? 0); ?></td>
                    <td><?php echo $formatMoney((float)($row['total_giro'] ?? 0.0)); ?></td>
                    <td><?php echo $formatMoney((float)($row['promedio_inmueble'] ?? 0.0)); ?></td>
                    <td><span class="badge text-bg-<?php echo $h($badgeClass($incState)); ?>"><?php echo $h($stateLabel($incState)); ?></span></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (($summaryRows ?? []) === []): ?><tr><td colspan="6" class="text-muted">No hay resumen consolidado para este periodo.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="tab-pane fade <?php echo $activeTab === 'admin_master' ? 'show active' : ''; ?>" id="tab-admin-master">
        <div class="card-body">
          <h2 class="h6 mb-2">Catalogo maestro de administraciones</h2>
          <div class="small text-muted mb-3">Subelo una sola vez y reutiliza informacion sin repetir carga mensual.</div>
          <div class="row g-2 align-items-end mb-3">
            <div class="col-lg-8">
              <form method="post" enctype="multipart/form-data" class="row g-2 align-items-end">
                <input type="hidden" name="action" value="upload_admin_master">
                <input type="hidden" name="tab" value="admin_master">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                <div class="col-12"><label class="form-label">Archivo administraciones (XLS/XLSX/CSV)</label><input class="form-control" type="file" name="admin_master_file" accept=".xls,.xlsx,.csv" required></div>
                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="clear_admin_master" name="clear_admin_master" value="1" checked><label class="form-check-label" for="clear_admin_master">Reemplazar catalogo maestro actual</label></div></div>
                <div class="col-12 d-grid"><button class="btn btn-success">Subir catalogo maestro</button></div>
              </form>
            </div>
            <div class="col-lg-4">
              <a class="btn btn-outline-primary w-100" href="<?php echo $h($url('finanzas/recaudos/copropiedades')); ?>?tab=admin_master&area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&download=plantilla_admin_master">Descargar plantilla admin maestras (CSV)</a>
            </div>
          </div>
          <div class="table-responsive sticky-head" style="max-height:430px;">
            <table class="table table-sm table-striped align-middle mb-0">
              <thead><tr><th>ID Admon</th><th>NIT</th><th>Copropiedad</th><th>Telefono</th><th>Correo</th><th>Banco</th><th>Ciudad</th><th>Administrador</th><th>Tipo cuenta</th></tr></thead>
              <tbody>
                <?php foreach (($administracionesMasterRows ?? []) as $row): ?>
                  <tr>
                    <td><?php echo $h((string)($row['id_admon'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['nit_admin'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['nom_admin'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['tel_admin'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['correo_ad'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['nom_banco'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['nom_ciudad'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['nom_administrador'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['tipo_cuenta_admi'] ?? '')); ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (($administracionesMasterRows ?? []) === []): ?><tr><td colspan="9" class="text-muted">No hay administraciones maestras cargadas.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <div class="tab-pane fade <?php echo $activeTab === 'anticipos' ? 'show active' : ''; ?>" id="tab-anticipos">
        <div class="card-body">
          <h2 class="h6 mb-2">Motor de cupo automatico y score de riesgo</h2>
          <div class="small text-muted mb-3">Modelo gerencial para fidelizacion: propone cupo de anticipo por administracion segun propiedades, historial, tendencia y riesgo.</div>
          <div class="alert alert-info py-2 mb-3">
            <?php
            $coproBannerLabel = 'Todas';
            if (trim((string)($selectedCoproNombre ?? '')) !== '') {
              $coproBannerLabel = (string)$selectedCoproNombre;
            } else {
              $coproNamesFromSummary = [];
              foreach ((array)($summaryRows ?? []) as $summaryRow) {
                $name = trim((string)($summaryRow['copropiedad_nombre'] ?? ''));
                if ($name !== '') {
                  $coproNamesFromSummary[$name] = true;
                }
              }
              $coproNamesList = array_keys($coproNamesFromSummary);
              if ($coproNamesList !== []) {
                if (count($coproNamesList) === 1) {
                  $coproBannerLabel = (string)$coproNamesList[0];
                } else {
                  $preview = array_slice($coproNamesList, 0, 3);
                  $coproBannerLabel = implode(', ', $preview);
                  if (count($coproNamesList) > 3) {
                    $coproBannerLabel .= ' +' . (count($coproNamesList) - 3);
                  }
                }
              }
            }
            ?>
            <strong>Copropiedad seleccionada:</strong>
            <?php echo $h($coproBannerLabel); ?>
          </div>

          <div class="card mb-3">
            <div class="card-body">
              <h3 class="h6 mb-2">Academia del modelo (reglas y formulas)</h3>
              <div class="small">
                <div class="mb-1"><strong>Promedio oficial usado = promedio del historial del mes seleccionado.</strong></div>
                <div><strong>Operacion:</strong> en esta pantalla solo debes diligenciar <code>Inm. nuevos</code>. El resto de campos se calculan automaticamente con datos de BD.</div>
                <div><strong>1. Cupo modelo:</strong> se calcula con historico, crecimiento, propiedades y descuento por riesgo.</div>
                <div><strong>2. Regla de negocio promedio:</strong> <code>cupo_final = MIN(cupo_modelo, promedio_ingresado x 3)</code>.</div>
                <div><strong>3. Plazo:</strong> para administracion es fijo en <code>3 meses</code> (solo si la vigencia restante del contrato es mayor a 3 meses y no hay siniestro).</div>
                <div><strong>4. Siniestro:</strong> si hay siniestro y la administracion tiene <strong>1 solo inmueble</strong>, queda no elegible. Si tiene varios, se mantiene elegible pero con <code>ajuste por siniestro</code> (se descuenta valor afectado).</div>
                <div><strong>5. Valores por defecto:</strong> si no registras promedio ingresado, el sistema usa el <code>promedio 3M</code> como referencia inicial.</div>
                <div><strong>6. Campos requeridos nuevos:</strong> <code>promedio ingresado</code>, <code>inmuebles nuevos</code>, <code>fecha inicio</code>, <code>fecha fin</code>, <code>siniestro</code>, <code>inmuebles siniestro</code>, <code>valor afectado siniestro</code>, <code>notas</code>. Los puede diligenciar comercial o cartera.</div>
                <div class="mt-2"><strong>Como funcionan los bonos (incentivo):</strong></div>
                <div><strong>Bono crecimiento por nuevas propiedades:</strong> se aplica por tramos sobre <code>promedio ingresado</code>: 1 nueva, 2 nuevas, 3 nuevas, 4 o mas nuevas.</div>
                <div><strong>Formula bono crecimiento:</strong> <code>bono_crecimiento = (promedio_ingresado x 3) x (% tramo / 100)</code>.</div>
                <div><strong>Bono propiedad:</strong> si hay al menos 1 nueva propiedad, se adiciona <code>promedio_ingresado x (% bono propiedad / 100)</code>.</div>
                <div><strong>Condiciones tramos:</strong> 0 nuevas = 0%; 1 nueva = tramo 1; 2 nuevas = tramo 2; 3 nuevas = tramo 3; 4+ nuevas = tramo 4.</div>
                <div><strong>Lectura comercial:</strong> si la administracion crece y trae mas inmuebles, mejora su cupo sugerido de anticipo.</div>
                <div><strong>Importante:</strong> los bonos <strong>no</strong> son un pago directo; son un factor para calcular el cupo sugerido.</div>
                <div><strong>Anticipo en curso:</strong> si ya existe anticipo aprobado, el sistema propone solo la <code>diferencia</code> como giro adicional inmediato.</div>
              </div>
            </div>
          </div>

          <form method="get" class="row g-2 align-items-end mb-3">
            <input type="hidden" name="tab" value="anticipos">
            <?php if ($viewMode !== ''): ?><input type="hidden" name="view_mode" value="<?php echo $h($viewMode); ?>"><?php endif; ?>
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
            <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
            <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
            <input type="hidden" name="q" value="<?php echo $h((string)($searchQuery ?? '')); ?>">
            <input type="hidden" name="search_field" value="<?php echo $h((string)($searchField ?? 'nombre')); ?>">
            <input type="hidden" name="copro_nombre" value="<?php echo $h((string)($selectedCoproNombre ?? '')); ?>">
            <input type="hidden" name="anticipo_base_pct" value="<?php echo $h((string)($anticipoBasePct ?? 25)); ?>">
            <input type="hidden" name="anticipo_risk_weight_pct" value="<?php echo $h((string)($anticipoRiskWeightPct ?? 60)); ?>">
            <div class="col-lg-2">
              <label class="form-label" data-bs-toggle="tooltip" data-bs-placement="top" title="Cantidad de meses usados para calcular tendencia, cobertura y promedio.">Meses historico</label>
              <input class="form-control" type="number" min="3" max="24" name="anticipo_lookback" value="<?php echo $h((string)($anticipoLookbackMonths ?? 6)); ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="Rango recomendado: 6 a 12 meses para mayor estabilidad.">
            </div>
            <div class="col-lg-2">
              <label class="form-label" data-bs-toggle="tooltip" data-bs-placement="top" title="Regla fija de la campana para calcular base de anticipo.">Base fija</label>
              <input class="form-control" type="text" value="Promedio ingresado x 3" readonly>
            </div>
            <div class="col-lg-2">
              <label class="form-label" data-bs-toggle="tooltip" data-bs-placement="top" title="Porcentaje del tramo para 1 nueva propiedad.">% crec 1 nueva</label>
              <input class="form-control" type="number" min="0" max="100" step="0.5" name="anticipo_growth_tier1_pct" value="<?php echo $h((string)($anticipoGrowthTier1Pct ?? 15)); ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="Tramo 1: se aplica cuando ingresan 1 nueva propiedad.">
            </div>
            <div class="col-lg-2">
              <label class="form-label" data-bs-toggle="tooltip" data-bs-placement="top" title="Porcentaje del tramo para 2 nuevas propiedades.">% crec 2 nuevas</label>
              <input class="form-control" type="number" min="0" max="100" step="0.5" name="anticipo_growth_tier2_pct" value="<?php echo $h((string)($anticipoGrowthTier2Pct ?? 20)); ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="Tramo 2: se aplica cuando ingresan 2 nuevas propiedades.">
            </div>
            <div class="col-lg-2">
              <label class="form-label" data-bs-toggle="tooltip" data-bs-placement="top" title="Porcentaje del tramo para 3 nuevas propiedades.">% crec 3 nuevas</label>
              <input class="form-control" type="number" min="0" max="100" step="0.5" name="anticipo_growth_tier3_pct" value="<?php echo $h((string)($anticipoGrowthTier3Pct ?? 25)); ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="Tramo 3: se aplica cuando ingresan 3 nuevas propiedades.">
            </div>
            <div class="col-lg-2 d-grid">
              <button class="btn btn-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Recalcula todo el motor con los parametros actuales.">Simular cupos</button>
            </div>
            <div class="col-lg-2">
              <label class="form-label" data-bs-toggle="tooltip" data-bs-placement="top" title="Porcentaje del tramo para 4 o mas nuevas propiedades.">% crec 4+ nuevas</label>
              <input class="form-control" type="number" min="0" max="100" step="0.5" name="anticipo_growth_tier4_pct" value="<?php echo $h((string)($anticipoGrowthTier4Pct ?? 30)); ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="Tramo 4: se aplica cuando ingresan 4 o mas nuevas propiedades.">
            </div>
            <div class="col-lg-2">
              <label class="form-label" data-bs-toggle="tooltip" data-bs-placement="top" title="Si hay nuevas propiedades, agrega este porcentaje del promedio ingresado como bono fijo de propiedad.">% bono propiedad</label>
              <input class="form-control" type="number" min="0" max="200" step="0.5" name="anticipo_property_bonus_pct" value="<?php echo $h((string)($anticipoPropertyBonusPct ?? 100)); ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="100% = un promedio ingresado completo como bono propiedad.">
            </div>
            <div class="col-lg-2">
              <label class="form-label" data-bs-toggle="tooltip" data-bs-placement="top" title="Valor informativo del riesgo para analisis comercial.">Riesgo</label>
              <input class="form-control" type="text" value="No modifica el valor a anticipar" readonly>
            </div>
            <div class="col-12">
              <div class="small text-muted">
                Simulacion: en la tabla de abajo edita <strong>Inm. nuevos</strong> de la copropiedad/administracion y luego pulsa <strong>Simular cupos</strong>.
              </div>
            </div>
          </form>

          <div class="row g-3 mb-3">
            <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100" data-bs-toggle="tooltip" data-bs-placement="top" title="Cantidad total de administraciones incluidas en la simulacion actual."><div class="card-body"><div class="small text-muted">Administraciones evaluadas</div><div class="h5 mb-0"><?php echo (int)($anticiposCards['total_admins'] ?? 0); ?></div></div></div></div>
            <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100" data-bs-toggle="tooltip" data-bs-placement="top" title="Administraciones que cumplen condiciones para anticipo segun plazo, siniestro y cupo disponible."><div class="card-body"><div class="small text-muted">Elegibles para anticipo</div><div class="h5 mb-0"><?php echo (int)($anticiposCards['eligible_admins'] ?? 0); ?></div></div></div></div>
            <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100" data-bs-toggle="tooltip" data-bs-placement="top" title="Promedio usado por el motor en el alcance actual del calculo (puede mezclar varias copropiedades si no filtras una exacta)."><div class="card-body"><div class="small text-muted">Promedio base motor</div><div class="h5 mb-0"><?php echo $formatMoney((float)($anticiposCards['avg_promedio_ingresado'] ?? 0.0)); ?></div></div></div></div>
            <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100" data-bs-toggle="tooltip" data-bs-placement="top" title="Suma de cupos sugeridos finales despues de aplicar tope 3x y ajustes de siniestro."><div class="card-body"><div class="small text-muted">Cupo total sugerido</div><div class="h5 mb-0"><?php echo $formatMoney((float)($anticiposCards['total_cupo'] ?? 0.0)); ?></div></div></div></div>
            <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100" data-bs-toggle="tooltip" data-bs-placement="top" title="Valor total recomendado para girar hoy por diferencia, considerando anticipos en curso."><div class="card-body"><div class="small text-muted">Giro adicional sugerido</div><div class="h5 mb-0"><?php echo $formatMoney((float)($anticiposCards['total_giro_adicional'] ?? 0.0)); ?></div></div></div></div>
            <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100" data-bs-toggle="tooltip" data-bs-placement="top" title="Promedio de la copropiedad seleccionada para el periodo (se toma del historial mensual)."><div class="card-body"><div class="small text-muted">Promedio copro seleccionada</div><div class="h5 mb-0"><?php echo $formatMoney((float)($anticiposCards['selected_copro_promedio'] ?? 0.0)); ?></div></div></div></div>
          </div>

          <div class="card mb-3">
            <div class="card-body">
              <h3 class="h6 mb-2">Trazabilidad de promedios (datos usados)</h3>
              <div class="small text-muted mb-2">Alcance actual del calculo: <?php echo (int)($anticiposCards['scope_copropiedades'] ?? 0); ?> copropiedad(es).</div>
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Concepto</th>
                      <th>Formula</th>
                      <th>Valor</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>Promedio copro seleccionada (historial)</td>
                      <td><code>valor_pagado_mes / #inmuebles_mes</code></td>
                      <td>
                        <?php echo $formatMoney((float)($anticiposCards['selected_copro_total'] ?? 0.0)); ?>
                        /
                        <?php echo (int)($anticiposCards['selected_copro_inmuebles'] ?? 0); ?>
                        =
                        <strong><?php echo $formatMoney((float)($anticiposCards['selected_copro_promedio'] ?? 0.0)); ?></strong>
                      </td>
                    </tr>
                    <tr>
                      <td>Promedio fila motor (administracion en tabla)</td>
                      <td><code>total_mes_fila / inmuebles_fila</code></td>
                      <td>
                        <?php echo $h((string)($anticiposCards['row_admin_nombre'] ?? 'N/D')); ?>:
                        <?php echo $formatMoney((float)($anticiposCards['row_total_mes'] ?? 0.0)); ?>
                        /
                        <?php echo (int)($anticiposCards['row_inmuebles'] ?? 0); ?>
                        =
                        <strong><?php echo $formatMoney((float)($anticiposCards['row_promedio_ingresado'] ?? 0.0)); ?></strong>
                      </td>
                    </tr>
                    <tr>
                      <td>Promedio base motor (KPI)</td>
                      <td><code>promedio simple de promedios de filas evaluadas</code></td>
                      <td><strong><?php echo $formatMoney((float)($anticiposCards['avg_promedio_ingresado'] ?? 0.0)); ?></strong></td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="card mb-3">
            <div class="card-body">
              <h3 class="h6 mb-2">Historial mensual de propiedades y valor pagado</h3>
              <div class="table-responsive" style="max-height:240px;">
                <table class="table table-sm table-striped align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Mes</th>
                      <th># Inmuebles</th>
                      <th>Valor pagado</th>
                      <th>Promedio</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ((array)($copropiedadHistoryRows ?? []) as $mRow): ?>
                      <?php
                      $mNum = (int)($mRow['mes'] ?? 0);
                      $mYear = (int)($mRow['anio'] ?? 0);
                      $mName = (string)(($monthOptions[$mNum] ?? ('Mes ' . $mNum)));
                      $mInm = max(0, (int)($mRow['inmuebles_count'] ?? 0));
                      $mVal = round((float)($mRow['total_giro'] ?? 0.0), 2);
                      $mProm = round((float)($mRow['promedio_inmueble'] ?? 0.0), 2);
                      ?>
                      <tr>
                        <td><?php echo $h($mName . ($mYear > 0 ? ' ' . $mYear : '')); ?></td>
                        <td><?php echo $mInm; ?></td>
                        <td><?php echo $formatMoney($mVal); ?></td>
                        <td><?php echo $formatMoney($mProm); ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if ((array)($copropiedadHistoryRows ?? []) === []): ?><tr><td colspan="4" class="text-muted">Sin historial mensual para la copropiedad seleccionada.</td></tr><?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-lg-8"><div class="card h-100"><div class="card-body"><h3 class="h6">Top cupos sugeridos</h3><div class="chart-box"><canvas id="chartAnticipos"></canvas></div></div></div></div>
            <div class="col-lg-4"><div class="card h-100"><div class="card-body"><h3 class="h6">Riesgo (mismo top)</h3><div class="chart-box"><canvas id="chartAnticiposRisk"></canvas></div></div></div></div>
          </div>

          <div class="table-quick-guide mb-2">
            Simulacion rapida: 1) ajusta <strong>Inm. nuevos</strong> en la fila, 2) pulsa <strong>Guardar y simular</strong> en esa misma fila, 3) revisa <strong>Cupo sugerido</strong> y <strong>Giro adicional</strong>.
          </div>

          <?php if ($commercialMode): ?>
            <?php
            $preAprobadoAlto = 0;
            $preAprobadoMedio = 0;
            $preAprobadoRevision = 0;
            foreach (($anticiposRows ?? []) as $r) {
              $rRisk = (float)($r['score_riesgo'] ?? 0.0);
              $rEleg = (int)($r['es_elegible'] ?? 0) === 1;
              if ($rEleg && $rRisk <= 45) {
                $preAprobadoAlto++;
              } elseif ($rEleg && $rRisk <= 65) {
                $preAprobadoMedio++;
              } else {
                $preAprobadoRevision++;
              }
            }
            ?>
            <div class="row g-2 mb-2">
              <div class="col-md-4"><div class="card border-success h-100"><div class="card-body py-2"><div class="small text-muted">Preaprobado alto</div><div class="h5 mb-0 text-success"><?php echo $preAprobadoAlto; ?></div></div></div></div>
              <div class="col-md-4"><div class="card border-warning h-100"><div class="card-body py-2"><div class="small text-muted">Preaprobado sujeto a validacion</div><div class="h5 mb-0 text-warning"><?php echo $preAprobadoMedio; ?></div></div></div></div>
              <div class="col-md-4"><div class="card border-secondary h-100"><div class="card-body py-2"><div class="small text-muted">Requiere revision</div><div class="h5 mb-0 text-secondary"><?php echo $preAprobadoRevision; ?></div></div></div></div>
            </div>
            <div class="table-responsive">
              <table class="table table-sm table-striped align-middle mb-0">
                <thead>
                  <tr>
                    <th>Administracion</th>
                    <th>NIT</th>
                    <th>Inm. actuales</th>
                    <th>Promedio oficial</th>
                    <th class="inm-nuevos-header">Inm. nuevos</th>
                    <th>Total proyectado</th>
                    <th>% crec.</th>
                    <th>Cupo sugerido</th>
                    <th>Giro adicional</th>
                    <th>Preaprobado</th>
                    <th>Accion</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach (($anticiposRows ?? []) as $row): ?>
                    <?php
                    $risk = (float)($row['score_riesgo'] ?? 0.0);
                    $isElegible = (int)($row['es_elegible'] ?? 0) === 1;
                    $estadoLabel = 'Revision';
                    $estadoBadge = 'secondary';
                    if ($isElegible && $risk <= 45) {
                      $estadoLabel = 'Preaprobado alto';
                      $estadoBadge = 'success';
                    } elseif ($isElegible && $risk <= 65) {
                      $estadoLabel = 'Preaprobado validable';
                      $estadoBadge = 'warning text-dark';
                    }
                    ?>
                    <tr>
                      <td class="admin-name-cell"><?php echo $h((string)($row['admin_nombre'] ?? '')); ?></td>
                      <td><?php echo $h((string)($row['nit_admin'] ?? '')); ?></td>
                      <td><?php echo (int)($row['inmuebles_count'] ?? 0); ?></td>
                      <td><strong><?php echo $formatMoney((float)($row['promedio_ingresado'] ?? 0.0)); ?></strong></td>
                      <td class="inm-nuevos-cell" style="min-width:220px">
                        <form method="post" class="d-flex flex-column gap-1">
                          <?php if ($viewMode !== ''): ?><input type="hidden" name="view_mode" value="<?php echo $h($viewMode); ?>"><?php endif; ?>
                          <input type="hidden" name="tab" value="anticipos">
                          <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                          <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                          <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                          <input type="hidden" name="q" value="<?php echo $h((string)($searchQuery ?? '')); ?>">
                          <input type="hidden" name="search_field" value="<?php echo $h((string)($searchField ?? 'nombre')); ?>">
                          <input type="hidden" name="copro_nombre" value="<?php echo $h((string)($selectedCoproNombre ?? '')); ?>">
                          <input type="hidden" name="anticipo_lookback" value="<?php echo $h((string)($anticipoLookbackMonths ?? 6)); ?>">
                          <input type="hidden" name="anticipo_base_pct" value="<?php echo $h((string)($anticipoBasePct ?? 25)); ?>">
                          <input type="hidden" name="anticipo_growth_bonus_pct" value="<?php echo $h((string)($anticipoGrowthBonusPct ?? 8)); ?>">
                          <input type="hidden" name="anticipo_property_bonus_pct" value="<?php echo $h((string)($anticipoPropertyBonusPct ?? 100)); ?>">
                          <input type="hidden" name="anticipo_risk_weight_pct" value="<?php echo $h((string)($anticipoRiskWeightPct ?? 60)); ?>">
                          <input type="hidden" name="anticipo_growth_tier1_pct" value="<?php echo $h((string)($anticipoGrowthTier1Pct ?? 15)); ?>">
                          <input type="hidden" name="anticipo_growth_tier2_pct" value="<?php echo $h((string)($anticipoGrowthTier2Pct ?? 20)); ?>">
                          <input type="hidden" name="anticipo_growth_tier3_pct" value="<?php echo $h((string)($anticipoGrowthTier3Pct ?? 25)); ?>">
                          <input type="hidden" name="anticipo_growth_tier4_pct" value="<?php echo $h((string)($anticipoGrowthTier4Pct ?? 30)); ?>">
                          <input type="hidden" name="canon_mensual" value="<?php echo $h((string)($row['promedio_ingresado'] ?? $row['canon_mensual'] ?? $row['canon_default'] ?? 0)); ?>">
                          <input type="hidden" name="fecha_inicio" value="<?php echo $h((string)($row['fecha_inicio'] ?? '')); ?>">
                          <input type="hidden" name="fecha_fin" value="<?php echo $h((string)($row['fecha_fin'] ?? '')); ?>">
                          <input type="hidden" name="tiene_siniestro" value="<?php echo ((int)($row['tiene_siniestro'] ?? 0)) === 1 ? '1' : '0'; ?>">
                          <input type="hidden" name="inmuebles_siniestro" value="<?php echo $h((string)($row['inmuebles_siniestro'] ?? 0)); ?>">
                          <input type="hidden" name="valor_afectado_siniestro" value="<?php echo $h((string)($row['valor_afectado_siniestro'] ?? 0)); ?>">
                          <input type="hidden" name="anticipo_notas" value="<?php echo $h((string)($row['notas_insumo'] ?? '')); ?>">
                          <input type="hidden" name="anticipo_admin_key" value="<?php echo $h((string)($row['admin_key'] ?? '')); ?>">
                          <input type="hidden" name="anticipo_admin_nombre" value="<?php echo $h((string)($row['admin_nombre'] ?? '')); ?>">
                          <input type="hidden" name="anticipo_nit_admin" value="<?php echo $h((string)($row['nit_admin'] ?? '')); ?>">
                          <input type="hidden" name="anticipo_score_riesgo" value="<?php echo $h((string)($row['score_riesgo'] ?? 0)); ?>">
                          <input type="hidden" name="anticipo_score_fidelidad" value="<?php echo $h((string)($row['score_fidelidad'] ?? 0)); ?>">
                          <input type="hidden" name="anticipo_cupo_sugerido" value="<?php echo $h((string)($row['cupo_sugerido'] ?? 0)); ?>">
                          <input type="hidden" name="anticipo_ventana" value="<?php echo $h((string)($row['ventana_anticipo'] ?? '')); ?>">
                          <div class="input-group input-group-sm">
                            <button class="btn btn-outline-secondary js-dec-nuevos" type="button">-</button>
                            <input class="form-control js-inm-nuevos-input" type="number" min="0" step="1" name="inmuebles_nuevos" value="<?php echo $h((string)($row['inmuebles_nuevos'] ?? 0)); ?>">
                            <button class="btn btn-outline-secondary js-inc-nuevos" type="button">+</button>
                          </div>
                          <div class="d-flex gap-1">
                            <button class="mini-pill js-set-nuevos" type="button" data-value="1">+1</button>
                            <button class="mini-pill js-set-nuevos" type="button" data-value="2">+2</button>
                            <button class="mini-pill js-set-nuevos" type="button" data-value="3">+3</button>
                            <button class="mini-pill js-set-nuevos" type="button" data-value="4">+4</button>
                          </div>
                      </td>
                      <td><strong><?php echo (int)($row['inmuebles_totales_proyectados'] ?? 0); ?></strong></td>
                      <td><?php echo number_format((float)($row['crecimiento_pct'] ?? 0.0), 2, ',', '.') . '%'; ?></td>
                      <td><strong><?php echo $formatMoney((float)($row['cupo_sugerido'] ?? 0.0)); ?></strong></td>
                      <td><strong><?php echo $formatMoney((float)($row['giro_adicional_sugerido'] ?? 0.0)); ?></strong></td>
                      <td><span class="badge text-bg-<?php echo $h($estadoBadge); ?>"><?php echo $h($estadoLabel); ?></span></td>
                      <td><button class="btn btn-sm btn-warning w-100" name="action" value="save_anticipo_insumos">Guardar y simular</button></td>
                        </form>
                    </tr>
                    <tr class="table-light small">
                      <td colspan="11">
                        Cobertura: <?php echo number_format((float)($row['cobertura_pct'] ?? 0.0), 2, ',', '.'); ?>% |
                        Riesgo: <?php echo number_format((float)($row['score_riesgo'] ?? 0.0), 2, ',', '.'); ?> |
                        Fidelidad: <?php echo number_format((float)($row['score_fidelidad'] ?? 0.0), 2, ',', '.'); ?> |
                        Tope 3x: <?php echo $formatMoney((float)($row['tope_por_promedio'] ?? 0.0)); ?> |
                        Anticipo en curso: <?php echo $formatMoney((float)($row['anticipo_en_curso'] ?? 0.0)); ?> |
                        <a class="link-secondary" target="_blank"
                           href="<?php echo $h($url('finanzas/recaudos/copropiedades')); ?>?tab=anticipos&view_mode=<?php echo urlencode((string)($viewMode ?? '')); ?>&area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&q=<?php echo urlencode((string)($searchQuery ?? '')); ?>&search_field=<?php echo urlencode((string)($searchField ?? 'nombre')); ?>&copro_nombre=<?php echo urlencode((string)($selectedCoproNombre ?? '')); ?>&anticipo_lookback=<?php echo urlencode((string)($anticipoLookbackMonths ?? 6)); ?>&anticipo_base_pct=<?php echo urlencode((string)($anticipoBasePct ?? 25)); ?>&anticipo_growth_bonus_pct=<?php echo urlencode((string)($anticipoGrowthBonusPct ?? 8)); ?>&anticipo_property_bonus_pct=<?php echo urlencode((string)($anticipoPropertyBonusPct ?? 100)); ?>&anticipo_risk_weight_pct=<?php echo urlencode((string)($anticipoRiskWeightPct ?? 60)); ?>&anticipo_growth_tier1_pct=<?php echo urlencode((string)($anticipoGrowthTier1Pct ?? 15)); ?>&anticipo_growth_tier2_pct=<?php echo urlencode((string)($anticipoGrowthTier2Pct ?? 20)); ?>&anticipo_growth_tier3_pct=<?php echo urlencode((string)($anticipoGrowthTier3Pct ?? 25)); ?>&anticipo_growth_tier4_pct=<?php echo urlencode((string)($anticipoGrowthTier4Pct ?? 30)); ?>&print_comercial=1&print_admin_key=<?php echo urlencode((string)($row['admin_key'] ?? '')); ?>">
                          Ver ficha comercial
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if (($anticiposRows ?? []) === []): ?><tr><td colspan="11" class="text-muted">Sin datos para calcular anticipos. Carga SIMI y/o administraciones maestras.</td></tr><?php endif; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
          <div class="table-responsive sticky-head" style="max-height:560px;">
            <table class="table table-sm table-striped align-middle mb-0">
              <thead>
                <tr>
                  <th>Administracion</th>
                  <th>NIT</th>
                  <th>Coprop.</th>
                  <th>Inmuebles</th>
                  <th>Promedio 3M</th>
                  <th>Promedio ingresado</th>
                  <th class="inm-nuevos-header" title="Aqui haces la simulacion: cambia este numero y pulsa Simular cupos.">Inm. nuevos</th>
                  <th>Total inm. proyectado</th>
                  <th>Tope 3x promedio</th>
                  <th>% crec. aplicado</th>
                  <th>Cobertura</th>
                  <?php if (!$commercialMode): ?>
                    <th>Riesgo</th>
                    <th>Fidelidad</th>
                  <?php endif; ?>
                  <?php if (!$commercialMode): ?>
                    <th>Cupo base</th>
                    <th title="Bono por tramos de nuevas propiedades">Bono crec. (tramo)</th>
                    <th title="Bono fijo de propiedad cuando hay nuevas unidades">Bono props. (fijo)</th>
                  <?php endif; ?>
                  <?php if (!$commercialMode): ?><th>Cupo modelo</th><?php endif; ?>
                  <th>Cupo sugerido</th>
                  <th>Dia pago</th>
                  <th>Ventana anticipo</th>
                  <th>Fecha inicio</th>
                  <th>Fecha fin</th>
                  <th>Siniestro</th>
                  <th>Inm. siniestro</th>
                  <th>Vr afectado siniestro</th>
                  <th>Ajuste siniestro</th>
                  <th>Anticipo en curso</th>
                  <th>Giro adicional</th>
                  <th>Meses rest.</th>
                  <th>Plazo sug.</th>
                  <th>Elegib.</th>
                  <?php if (!$commercialMode): ?>
                    <th>Decision</th>
                    <th>Monto aprobado</th>
                    <th>Motivo</th>
                  <?php endif; ?>
                  <th>Notas analisis</th>
                  <?php if (!$commercialMode): ?><th>Ultima decision</th><?php endif; ?>
                  <th>Guardar insumos</th>
                  <th>Ficha</th>
                  <?php if (!$commercialMode): ?><th>Guardar decision</th><?php endif; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach (($anticiposRows ?? []) as $row): ?>
                  <?php $risk = (float)($row['score_riesgo'] ?? 0.0); ?>
                  <?php $riskBadge = $risk >= 70 ? 'danger' : ($risk >= 45 ? 'warning text-dark' : 'success'); ?>
                  <tr>
                    <td class="admin-name-cell"><?php echo $h((string)($row['admin_nombre'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['nit_admin'] ?? '')); ?></td>
                    <td><?php echo (int)($row['copropiedades_count'] ?? 0); ?></td>
                    <td><?php echo (int)($row['inmuebles_count'] ?? 0); ?></td>
                    <td><?php echo $formatMoney((float)($row['promedio_3m'] ?? 0.0)); ?></td>
                    <td style="min-width:170px">
                      <form method="post" class="d-flex gap-1">
                        <?php if ($viewMode !== ''): ?><input type="hidden" name="view_mode" value="<?php echo $h($viewMode); ?>"><?php endif; ?>
                        <input type="hidden" name="tab" value="anticipos">
                        <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                        <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                        <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                        <input type="hidden" name="q" value="<?php echo $h((string)($searchQuery ?? '')); ?>">
                        <input type="hidden" name="search_field" value="<?php echo $h((string)($searchField ?? 'nombre')); ?>">
                        <input type="hidden" name="copro_nombre" value="<?php echo $h((string)($selectedCoproNombre ?? '')); ?>">
                        <input type="hidden" name="anticipo_lookback" value="<?php echo $h((string)($anticipoLookbackMonths ?? 6)); ?>">
                        <input type="hidden" name="anticipo_base_pct" value="<?php echo $h((string)($anticipoBasePct ?? 25)); ?>">
                        <input type="hidden" name="anticipo_growth_bonus_pct" value="<?php echo $h((string)($anticipoGrowthBonusPct ?? 8)); ?>">
                        <input type="hidden" name="anticipo_property_bonus_pct" value="<?php echo $h((string)($anticipoPropertyBonusPct ?? 100)); ?>">
                        <input type="hidden" name="anticipo_risk_weight_pct" value="<?php echo $h((string)($anticipoRiskWeightPct ?? 60)); ?>">
                        <input type="hidden" name="anticipo_growth_tier1_pct" value="<?php echo $h((string)($anticipoGrowthTier1Pct ?? 15)); ?>">
                        <input type="hidden" name="anticipo_growth_tier2_pct" value="<?php echo $h((string)($anticipoGrowthTier2Pct ?? 20)); ?>">
                        <input type="hidden" name="anticipo_growth_tier3_pct" value="<?php echo $h((string)($anticipoGrowthTier3Pct ?? 25)); ?>">
                        <input type="hidden" name="anticipo_growth_tier4_pct" value="<?php echo $h((string)($anticipoGrowthTier4Pct ?? 30)); ?>">
                        <input type="hidden" name="canon_mensual" value="<?php echo $h((string)($row['promedio_ingresado'] ?? $row['canon_mensual'] ?? $row['canon_default'] ?? 0)); ?>">
                        <input type="hidden" name="fecha_inicio" value="<?php echo $h((string)($row['fecha_inicio'] ?? '')); ?>">
                        <input type="hidden" name="fecha_fin" value="<?php echo $h((string)($row['fecha_fin'] ?? '')); ?>">
                        <input type="hidden" name="tiene_siniestro" value="<?php echo ((int)($row['tiene_siniestro'] ?? 0)) === 1 ? '1' : '0'; ?>">
                        <input type="hidden" name="inmuebles_siniestro" value="<?php echo $h((string)($row['inmuebles_siniestro'] ?? 0)); ?>">
                        <input type="hidden" name="valor_afectado_siniestro" value="<?php echo $h((string)($row['valor_afectado_siniestro'] ?? 0)); ?>">
                        <input type="hidden" name="anticipo_notas" value="<?php echo $h((string)($row['notas_insumo'] ?? '')); ?>">

                        <input type="hidden" name="anticipo_admin_key" value="<?php echo $h((string)($row['admin_key'] ?? '')); ?>">
                        <input type="hidden" name="anticipo_admin_nombre" value="<?php echo $h((string)($row['admin_nombre'] ?? '')); ?>">
                        <input type="hidden" name="anticipo_nit_admin" value="<?php echo $h((string)($row['nit_admin'] ?? '')); ?>">
                        <input type="hidden" name="anticipo_score_riesgo" value="<?php echo $h((string)($row['score_riesgo'] ?? 0)); ?>">
                        <input type="hidden" name="anticipo_score_fidelidad" value="<?php echo $h((string)($row['score_fidelidad'] ?? 0)); ?>">
                        <input type="hidden" name="anticipo_cupo_sugerido" value="<?php echo $h((string)($row['cupo_sugerido'] ?? 0)); ?>">
                        <input type="hidden" name="anticipo_ventana" value="<?php echo $h((string)($row['ventana_anticipo'] ?? '')); ?>">

                        <?php echo $formatMoney((float)($row['promedio_ingresado'] ?? $row['canon_mensual'] ?? $row['canon_default'] ?? 0)); ?>
                    </td>
                    <td class="inm-nuevos-cell" style="min-width:210px">
                      <div class="input-group input-group-sm mb-1">
                        <button class="btn btn-outline-secondary js-dec-nuevos" type="button" title="Restar 1">-</button>
                        <input class="form-control form-control-sm js-inm-nuevos-input" type="number" min="0" step="1" name="inmuebles_nuevos" value="<?php echo $h((string)($row['inmuebles_nuevos'] ?? 0)); ?>">
                        <button class="btn btn-outline-secondary js-inc-nuevos" type="button" title="Sumar 1">+</button>
                      </div>
                      <div class="d-flex gap-1 mb-1">
                        <button class="mini-pill js-set-nuevos" type="button" data-value="1">+1</button>
                        <button class="mini-pill js-set-nuevos" type="button" data-value="2">+2</button>
                        <button class="mini-pill js-set-nuevos" type="button" data-value="3">+3</button>
                        <button class="mini-pill js-set-nuevos" type="button" data-value="4">+4</button>
                      </div>
                      <button class="btn btn-sm btn-warning w-100" name="action" value="save_anticipo_insumos">Guardar y simular</button>
                    </td>
                    <td><strong><?php echo (int)($row['inmuebles_totales_proyectados'] ?? 0); ?></strong></td>
                    <td><?php echo $formatMoney((float)($row['tope_por_promedio'] ?? $row['tope_por_canon'] ?? 0.0)); ?></td>
                    <td><?php echo number_format((float)($row['crecimiento_pct'] ?? 0.0), 2, ',', '.') . '%'; ?></td>
                    <td><?php echo number_format((float)($row['cobertura_pct'] ?? 0.0), 2, ',', '.') . '%'; ?></td>
                    <?php if (!$commercialMode): ?>
                      <td><span class="badge text-bg-<?php echo $h($riskBadge); ?>"><?php echo number_format($risk, 2, ',', '.'); ?></span></td>
                      <td><?php echo number_format((float)($row['score_fidelidad'] ?? 0.0), 2, ',', '.'); ?></td>
                    <?php endif; ?>
                    <?php if (!$commercialMode): ?>
                      <td><?php echo $formatMoney((float)($row['cupo_base'] ?? 0.0)); ?></td>
                      <td><?php echo $formatMoney((float)($row['bono_crecimiento'] ?? 0.0)); ?></td>
                      <td><?php echo $formatMoney((float)($row['bono_propiedades'] ?? 0.0)); ?></td>
                    <?php endif; ?>
                    <?php if (!$commercialMode): ?><td><?php echo $formatMoney((float)($row['cupo_sugerido_modelo'] ?? 0.0)); ?></td><?php endif; ?>
                    <td><strong><?php echo $formatMoney((float)($row['cupo_sugerido'] ?? 0.0)); ?></strong></td>
                    <td><?php echo $h((string)($row['dia_pago_adm'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['ventana_anticipo'] ?? 'No definida')); ?></td>
                    <td><?php echo $h((string)($row['fecha_inicio'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['fecha_fin'] ?? '')); ?></td>
                    <td><?php echo ((int)($row['tiene_siniestro'] ?? 0)) === 1 ? 'Si' : 'No'; ?></td>
                    <td><?php echo (int)($row['inmuebles_siniestro'] ?? 0); ?></td>
                    <td><?php echo $formatMoney((float)($row['valor_afectado_siniestro'] ?? 0.0)); ?></td>
                    <td><?php echo $formatMoney((float)($row['ajuste_siniestro'] ?? 0.0)); ?></td>
                    <td><?php echo $formatMoney((float)($row['anticipo_en_curso'] ?? 0.0)); ?></td>
                    <td><strong><?php echo $formatMoney((float)($row['giro_adicional_sugerido'] ?? 0.0)); ?></strong></td>
                    <td><?php echo (int)($row['meses_restantes'] ?? 0); ?></td>
                    <td><?php echo (int)($row['plazo_sugerido'] ?? 0); ?></td>
                    <td><?php echo (int)($row['es_elegible'] ?? 0) === 1 ? '<span class="badge text-bg-success">Elegible</span>' : '<span class="badge text-bg-secondary">Revisar</span>'; ?></td>
                    <?php if (!$commercialMode): ?>
                    <td>
                        <select class="form-select form-select-sm" name="anticipo_estado" style="min-width:130px">
                          <?php $estadoDecision = (string)($row['estado_decision'] ?? 'pendiente'); ?>
                          <option value="pendiente" <?php echo $estadoDecision === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                          <option value="aprobado" <?php echo $estadoDecision === 'aprobado' ? 'selected' : ''; ?>>Aprobado</option>
                          <option value="rechazado" <?php echo $estadoDecision === 'rechazado' ? 'selected' : ''; ?>>Rechazado</option>
                        </select>
                    </td>
                    <td style="min-width:140px">
                        <input class="form-control form-control-sm" type="number" step="0.01" min="0" name="anticipo_monto_aprobado" value="<?php echo $h((string)((float)($row['monto_aprobado'] ?? 0) > 0 ? ($row['monto_aprobado'] ?? 0) : ($row['giro_adicional_sugerido'] ?? $row['cupo_sugerido'] ?? 0))); ?>">
                    </td>
                    <td style="min-width:180px">
                        <input class="form-control form-control-sm" type="text" maxlength="255" name="anticipo_motivo" value="<?php echo $h((string)($row['motivo_decision'] ?? '')); ?>" placeholder="Motivo (obligatorio si rechaza)">
                    </td>
                    <?php endif; ?>
                    <td style="min-width:180px"><?php echo $h((string)($row['notas_insumo'] ?? '')); ?></td>
                    <?php if (!$commercialMode): ?>
                      <td class="small text-muted" style="min-width:180px">
                        <?php echo $h((string)($row['decided_by'] ?? 'N/D')); ?><br>
                        <?php echo $h((string)($row['decided_at'] ?? '')); ?>
                      </td>
                    <?php endif; ?>
                    <td>
                        <button class="btn btn-sm btn-outline-secondary" name="action" value="save_anticipo_insumos">Guardar insumos</button>
                    </td>
                    <td>
                      <a class="btn btn-sm btn-outline-dark" target="_blank"
                         href="<?php echo $h($url('finanzas/recaudos/copropiedades')); ?>?tab=anticipos&view_mode=<?php echo urlencode((string)($viewMode ?? '')); ?>&area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&q=<?php echo urlencode((string)($searchQuery ?? '')); ?>&search_field=<?php echo urlencode((string)($searchField ?? 'nombre')); ?>&copro_nombre=<?php echo urlencode((string)($selectedCoproNombre ?? '')); ?>&anticipo_lookback=<?php echo urlencode((string)($anticipoLookbackMonths ?? 6)); ?>&anticipo_base_pct=<?php echo urlencode((string)($anticipoBasePct ?? 25)); ?>&anticipo_growth_bonus_pct=<?php echo urlencode((string)($anticipoGrowthBonusPct ?? 8)); ?>&anticipo_property_bonus_pct=<?php echo urlencode((string)($anticipoPropertyBonusPct ?? 100)); ?>&anticipo_risk_weight_pct=<?php echo urlencode((string)($anticipoRiskWeightPct ?? 60)); ?>&anticipo_growth_tier1_pct=<?php echo urlencode((string)($anticipoGrowthTier1Pct ?? 15)); ?>&anticipo_growth_tier2_pct=<?php echo urlencode((string)($anticipoGrowthTier2Pct ?? 20)); ?>&anticipo_growth_tier3_pct=<?php echo urlencode((string)($anticipoGrowthTier3Pct ?? 25)); ?>&anticipo_growth_tier4_pct=<?php echo urlencode((string)($anticipoGrowthTier4Pct ?? 30)); ?>&print_comercial=1&print_admin_key=<?php echo urlencode((string)($row['admin_key'] ?? '')); ?>">
                        Ficha comercial
                      </a>
                    </td>
                    <?php if (!$commercialMode): ?>
                      <td>
                          <button class="btn btn-sm btn-outline-primary" name="action" value="save_anticipo_decision">Guardar decision</button>
                        </form>
                      </td>
                    <?php else: ?>
                      </form>
                    <?php endif; ?>
                  </tr>
                <?php endforeach; ?>
                <?php if (($anticiposRows ?? []) === []): ?><tr><td colspan="<?php echo $commercialMode ? '30' : '39'; ?>" class="text-muted">Sin datos para calcular anticipos. Carga SIMI y/o administraciones maestras.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>

          <?php if (!$commercialMode): ?>
            <div class="card mt-3">
              <div class="card-body">
                <h3 class="h6 mb-2">Bitacora de decisiones de anticipos</h3>
                <div class="table-responsive" style="max-height:280px;">
                  <table class="table table-sm table-striped align-middle mb-0">
                    <thead>
                      <tr>
                        <th>Fecha</th>
                        <th>Administracion</th>
                        <th>Accion</th>
                        <th>Estado</th>
                        <th>Monto</th>
                        <th>Motivo</th>
                        <th>Actor</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach (($anticiposLogRows ?? []) as $log): ?>
                        <tr>
                          <td><?php echo $h((string)($log['created_at'] ?? '')); ?></td>
                          <td><?php echo $h((string)($log['admin_nombre'] ?? '')); ?></td>
                          <td><?php echo $h((string)($log['accion'] ?? '')); ?></td>
                          <td><?php echo $h((string)($log['estado'] ?? '')); ?></td>
                          <td><?php echo $formatMoney((float)($log['monto_aprobado'] ?? 0.0)); ?></td>
                          <td><?php echo $h((string)($log['motivo'] ?? '')); ?></td>
                          <td><?php echo $h((string)($log['actor'] ?? '')); ?></td>
                        </tr>
                      <?php endforeach; ?>
                      <?php if (($anticiposLogRows ?? []) === []): ?><tr><td colspan="7" class="text-muted">Sin decisiones registradas para este periodo.</td></tr><?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
      <?php if (!$commercialMode): ?>

      <div class="tab-pane fade <?php echo $activeTab === 'banco' ? 'show active' : ''; ?>" id="tab-banco">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h6 mb-0">Archivo banco (formato inamovible)</h2>
            <form method="post" class="d-inline">
              <input type="hidden" name="action" value="export_jelpit">
              <input type="hidden" name="tab" value="banco">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
              <button class="btn btn-primary btn-sm" <?php echo ($jelpitPreviewRows ?? []) === [] ? 'disabled' : ''; ?>>Descargar archivo banco (CSV)</button>
            </form>
          </div>

          <div class="card mb-3">
            <div class="card-body">
              <h3 class="h6 mb-2">Cargue historico banco Caja Social (auditoria)</h3>
              <div class="small text-muted mb-2">Sube el archivo plano/Excel del banco. El sistema conciliara solo transacciones con estado <strong>EXITOSA</strong>.</div>
              <form method="post" enctype="multipart/form-data" class="row g-2 align-items-end">
                <input type="hidden" name="action" value="upload_bank_cajasocial">
                <input type="hidden" name="tab" value="banco">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                <div class="col-lg-8">
                  <label class="form-label">Archivo banco (XLS/XLSX/CSV)</label>
                  <input class="form-control" type="file" name="bank_file" accept=".xls,.xlsx,.csv" required>
                </div>
                <div class="col-lg-4">
                  <label class="form-label"># Cuenta origen banco</label>
                  <input class="form-control" type="text" name="bank_source_account" placeholder="Ej: 1234567890" required>
                </div>
                <div class="col-lg-4">
                  <div class="form-check mt-4">
                    <input class="form-check-input" type="checkbox" name="clear_bank_previous" id="clear_bank_previous" value="1" checked>
                    <label class="form-check-label" for="clear_bank_previous">Reemplazar solo este # cuenta en este periodo</label>
                  </div>
                </div>
                <div class="col-lg-3 d-grid">
                  <button class="btn btn-success">Subir archivo banco</button>
                </div>
              </form>
              <hr class="my-3">
              <h3 class="h6 mb-2">Borrado rapido de historico banco</h3>
              <div class="small text-muted mb-2">Si quieres recargar desde cero, primero borra y luego subes de nuevo los archivos del banco.</div>
              <div class="row g-2">
                <div class="col-lg-3 d-grid">
                  <form method="post" onsubmit="return confirm('Se borrara el historico banco del mes seleccionado. Deseas continuar?');">
                    <input type="hidden" name="action" value="clear_bank_period">
                    <input type="hidden" name="tab" value="banco">
                    <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                    <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                    <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                    <button class="btn btn-outline-danger w-100">Borrar banco de este mes</button>
                  </form>
                </div>
                <div class="col-lg-3 d-grid">
                  <form method="post" onsubmit="return confirm('Se borrara TODO el historico banco del anio seleccionado. Deseas continuar?');">
                    <input type="hidden" name="action" value="clear_bank_year">
                    <input type="hidden" name="tab" value="banco">
                    <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                    <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                    <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                    <button class="btn btn-outline-danger w-100">Borrar banco del anio</button>
                  </form>
                </div>
              </div>
            </div>
          </div>

          <div class="card mb-3">
            <div class="card-body">
              <h3 class="h6 mb-2">Clasificacion de terceros (Copropiedad / Propietario / Tercero)</h3>
              <div class="small text-muted mb-2">Registra identificadores para clasificar pagos no identificados. Formato masivo por línea: <code>tipo;nit;cuenta;referencia;nombre</code>.</div>
              <form method="post" class="row g-2 align-items-end mb-3">
                <input type="hidden" name="action" value="save_terceros_catalogo">
                <input type="hidden" name="tab" value="banco">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                <div class="col-lg-2"><label class="form-label">Tipo</label><select class="form-select" name="tercero_tipo"><option value="copropiedad">Copropiedad</option><option value="propietario">Propietario</option><option value="tercero" selected>Tercero</option></select></div>
                <div class="col-lg-2"><label class="form-label">NIT</label><input class="form-control" type="text" name="tercero_nit"></div>
                <div class="col-lg-2"><label class="form-label">Cuenta</label><input class="form-control" type="text" name="tercero_cuenta"></div>
                <div class="col-lg-2"><label class="form-label">Referencia</label><input class="form-control" type="text" name="tercero_referencia"></div>
                <div class="col-lg-4"><label class="form-label">Nombre</label><input class="form-control" type="text" name="tercero_nombre"></div>
                <div class="col-12"><label class="form-label">Carga masiva (opcional)</label><textarea class="form-control" name="terceros_bulk" rows="3" placeholder="propietario;900123456;12345;REF001;JUAN PEREZ"></textarea></div>
                <div class="col-lg-3 d-grid"><button class="btn btn-outline-primary">Guardar catalogo terceros</button></div>
              </form>

              <div class="row g-3">
                <div class="col-lg-6">
                  <h4 class="h6 mb-2">Pendientes por identificar (mes seleccionado)</h4>
                  <div class="table-responsive sticky-head" style="max-height:220px;">
                    <table class="table table-sm table-striped align-middle mb-0">
                      <thead><tr><th>Key</th><th>Nombre/Ref</th><th>NIT</th><th>Cuenta</th><th>Valor</th></tr></thead>
                      <tbody>
                        <?php foreach (array_slice((array)($bankUnclassifiedRows ?? []), 0, 300) as $uRow): ?>
                          <tr>
                            <td><?php echo $h((string)($uRow['tercero_key'] ?? '')); ?></td>
                            <td><?php echo $h((string)($uRow['copropiedad_nombre'] ?? '')); ?></td>
                            <td><?php echo $h((string)($uRow['nit'] ?? '')); ?></td>
                            <td><?php echo $h((string)($uRow['cuenta'] ?? '')); ?></td>
                            <td><?php echo $formatMoney((float)($uRow['valor'] ?? 0.0)); ?></td>
                          </tr>
                        <?php endforeach; ?>
                        <?php if ((array)($bankUnclassifiedRows ?? []) === []): ?><tr><td colspan="5" class="text-muted">Sin pendientes para este mes.</td></tr><?php endif; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
                <div class="col-lg-6">
                  <h4 class="h6 mb-2">Pendientes por mes (año <?php echo (int)$selectedYear; ?>)</h4>
                  <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle mb-0">
                      <thead><tr><th>Mes</th><th>Pendientes sin clasificar</th></tr></thead>
                      <tbody>
                        <?php foreach ((array)($bankUnclassifiedByMonth ?? []) as $pRow): ?>
                          <tr>
                            <td><?php echo $h((string)($monthOptions[(int)($pRow['mes'] ?? 0)] ?? ('Mes ' . (int)($pRow['mes'] ?? 0)))); ?></td>
                            <td><?php echo (int)($pRow['pendientes'] ?? 0); ?></td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted">Causado SIMI</div><div class="h5 mb-0"><?php echo $formatMoney((float)($bankAuditCards['total_causado'] ?? 0.0)); ?></div></div></div></div>
            <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted">Girado banco (archivo)</div><div class="h5 mb-0"><?php echo $formatMoney((float)($bankAuditCards['total_girado_banco'] ?? 0.0)); ?></div></div></div></div>
            <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted">Pagado exitoso</div><div class="h5 mb-0"><?php echo $formatMoney((float)($bankAuditCards['total_pagado_exitoso'] ?? 0.0)); ?></div></div></div></div>
            <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted">Diferencia (causado - exitoso)</div><div class="h5 mb-0"><?php echo $formatMoney((float)($bankAuditCards['total_diferencia'] ?? 0.0)); ?></div></div></div></div>
          </div>

          <div class="card mb-3">
            <div class="card-body">
              <h3 class="h6 mb-2">Panoramica rapida por mes (Causacion vs Pagos)</h3>
              <div class="small text-muted mb-2">Vista corta para validar que meses ya tienen causacion SIMI y/o pagos banco exitosos.</div>
              <div class="table-responsive">
                <table class="table table-sm table-striped align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Mes</th>
                      <th>Causado SIMI</th>
                      <th>Pagado exitoso banco</th>
                      <th>Diferencia</th>
                      <th>Lectura</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $bankOverviewQuickRows = [];
                    foreach ((array)($bankMonthlyOverviewRows ?? []) as $rowQuick) {
                      $causadoQuick = (float)($rowQuick['causado'] ?? 0.0);
                      $pagadoQuick = (float)($rowQuick['pagado_exitoso'] ?? 0.0);
                      $txTotalQuick = (int)($rowQuick['tx_total'] ?? 0);
                      if ($causadoQuick > 0.0 || $pagadoQuick > 0.0 || $txTotalQuick > 0) {
                        $bankOverviewQuickRows[] = $rowQuick;
                      }
                    }
                    ?>
                    <?php foreach ($bankOverviewQuickRows as $qRow): ?>
                      <?php
                      $qCausado = (float)($qRow['causado'] ?? 0.0);
                      $qPagado = (float)($qRow['pagado_exitoso'] ?? 0.0);
                      $qDiff = round($qCausado - $qPagado, 2);
                      $qTxTotal = (int)($qRow['tx_total'] ?? 0);
                      $qTxOk = (int)($qRow['tx_exitosas'] ?? 0);
                      $qStatus = 'Sin movimiento';
                      if ($qCausado > 0.0 && $qPagado <= 0.0 && $qTxTotal <= 0) {
                        $qStatus = 'Solo causacion';
                      } elseif ($qCausado <= 0.0 && $qTxTotal > 0 && $qPagado > 0.0) {
                        $qStatus = 'Solo banco';
                      } elseif ($qCausado > 0.0 && $qPagado > 0.0 && abs($qDiff) < 0.01) {
                        $qStatus = 'Conciliado';
                      } elseif ($qCausado > 0.0 && $qPagado > 0.0) {
                        $qStatus = 'Con diferencia';
                      } elseif ($qTxTotal > 0 && $qTxOk <= 0) {
                        $qStatus = 'Banco sin exito';
                      }
                      ?>
                      <tr>
                        <td><?php echo $h((string)($monthOptions[(int)($qRow['mes'] ?? 0)] ?? ('Mes ' . (int)($qRow['mes'] ?? 0)))); ?></td>
                        <td><?php echo $formatMoney($qCausado); ?></td>
                        <td><?php echo $formatMoney($qPagado); ?></td>
                        <td><?php echo $formatMoney($qDiff); ?></td>
                        <td class="small"><?php echo $h($qStatus); ?> (<?php echo (int)$qTxOk; ?>/<?php echo (int)$qTxTotal; ?>)</td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if ($bankOverviewQuickRows === []): ?><tr><td colspan="5" class="text-muted">Aun no hay meses con causacion o pagos cargados para <?php echo (int)$selectedYear; ?>.</td></tr><?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="card mb-3">
            <div class="card-body">
              <h3 class="h6 mb-2">Analisis mensual banco <?php echo (int)$selectedYear; ?> (enero a diciembre)</h3>
              <div class="small text-muted mb-2">Selecciona arriba el mes para ver el detalle; aquí ves el resumen de todos los meses del año.</div>
              <div class="table-responsive sticky-head" style="max-height:260px;">
                <table class="table table-sm table-striped align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Mes</th>
                      <th>Archivo banco</th>
                      <th>Causado SIMI</th>
                      <th>Girado banco</th>
                      <th>Pagado exitoso</th>
                      <th>Diferencia</th>
                      <th>Tx exitosas / total</th>
                      <th>Copropiedades</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ((array)($bankMonthlyOverviewRows ?? []) as $mRow): ?>
                      <tr>
                        <td><?php echo $h((string)($monthOptions[(int)($mRow['mes'] ?? 0)] ?? ('Mes ' . (int)($mRow['mes'] ?? 0)))); ?></td>
                        <td><?php echo (int)($mRow['archivo_subido'] ?? 0) === 1 ? '<span class="badge text-bg-success">Cargado</span>' : '<span class="badge text-bg-secondary">Sin archivo</span>'; ?></td>
                        <td><?php echo $formatMoney((float)($mRow['causado'] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($mRow['girado_banco'] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($mRow['pagado_exitoso'] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($mRow['diferencia'] ?? 0.0)); ?></td>
                        <td><?php echo (int)($mRow['tx_exitosas'] ?? 0); ?> / <?php echo (int)($mRow['tx_total'] ?? 0); ?></td>
                        <td><?php echo (int)($mRow['copropiedades'] ?? 0); ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if ((array)($bankMonthlyOverviewRows ?? []) === []): ?><tr><td colspan="8" class="text-muted">Sin datos mensuales de banco.</td></tr><?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="card mb-3">
            <div class="card-body">
              <h3 class="h6 mb-2">Cuadro gerencial de trazabilidad anual por copropiedad</h3>
              <div class="small text-muted mb-3">Seguimiento anual por copropiedad con causado SIMI, pagado exitoso banco, saldo y estado de conciliación.</div>
              <div class="row g-3 mb-3">
                <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted">Copropiedades con movimiento</div><div class="h5 mb-0"><?php echo (int)($bankGerencialCards['copropiedades'] ?? 0); ?></div></div></div></div>
                <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted">Total causado año</div><div class="h5 mb-0"><?php echo $formatMoney((float)($bankGerencialCards['total_causado_anual'] ?? 0.0)); ?></div></div></div></div>
                <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted">Total pagado exitoso año</div><div class="h5 mb-0"><?php echo $formatMoney((float)($bankGerencialCards['total_pagado_exitoso_anual'] ?? 0.0)); ?></div></div></div></div>
                <div class="col-lg-3 col-md-6"><div class="card kpi-card h-100"><div class="card-body"><div class="small text-muted">Saldo anual (causado - pagado)</div><div class="h5 mb-0"><?php echo $formatMoney((float)($bankGerencialCards['total_saldo_anual'] ?? 0.0)); ?></div></div></div></div>
              </div>
              <div class="table-responsive sticky-head" style="max-height:360px;">
                <table class="table table-sm table-striped align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Copropiedad</th>
                      <th>NIT</th>
                      <th>Ene</th>
                      <th>Feb</th>
                      <th>Mar</th>
                      <th>Abr</th>
                      <th>May</th>
                      <th>Jun</th>
                      <th>Jul</th>
                      <th>Ago</th>
                      <th>Sep</th>
                      <th>Oct</th>
                      <th>Nov</th>
                      <th>Dic</th>
                      <th>Total año</th>
                      <th>Causado año</th>
                      <th>Pagado exitoso año</th>
                      <th>Saldo año</th>
                      <th>Estado conciliación</th>
                      <th>Tx exitosas / total</th>
                      <th>Ult. fecha pago</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ((array)($bankGerencialRows ?? []) as $gRow): ?>
                      <?php $m = (array)($gRow['meses'] ?? []); ?>
                      <tr>
                        <td><?php echo $h((string)($gRow['copropiedad_nombre'] ?? '')); ?></td>
                        <td><?php echo $h((string)($gRow['nit'] ?? '')); ?></td>
                        <td><?php echo $formatMoney((float)($m[1] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($m[2] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($m[3] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($m[4] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($m[5] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($m[6] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($m[7] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($m[8] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($m[9] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($m[10] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($m[11] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($m[12] ?? 0.0)); ?></td>
                        <td><strong><?php echo $formatMoney((float)($gRow['total_anual'] ?? 0.0)); ?></strong></td>
                        <td><?php echo $formatMoney((float)($gRow['causado_anual'] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($gRow['pagado_exitoso_anual'] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($gRow['saldo_anual'] ?? 0.0)); ?></td>
                        <td><?php echo $h((string)($gRow['estado_conciliacion'] ?? '')); ?></td>
                        <td><?php echo (int)($gRow['tx_exitosas'] ?? 0); ?> / <?php echo (int)($gRow['tx_total'] ?? 0); ?></td>
                        <td><?php echo $h((string)($gRow['ultima_fecha_pago'] ?? '')); ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if ((array)($bankGerencialRows ?? []) === []): ?><tr><td colspan="21" class="text-muted">Sin trazabilidad anual. Carga archivos banco por mes.</td></tr><?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="card mb-3">
            <div class="card-body">
              <h3 class="h6 mb-2">Conciliacion por copropiedad (SIMI vs Banco)</h3>
              <div class="table-responsive sticky-head" style="max-height:320px;">
                <table class="table table-sm table-striped align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Copropiedad</th>
                      <th>NIT</th>
                      <th>Causado SIMI</th>
                      <th>Girado banco</th>
                      <th>Pagado exitoso</th>
                      <th>Diferencia</th>
                      <th>Tx exitosas / total</th>
                      <th>Ult. fecha pago</th>
                      <th>Estado</th>
                      <th>Lectura</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ((array)($bankAuditRows ?? []) as $row): ?>
                      <?php
                      $estado = strtoupper(trim((string)($row['estado'] ?? 'PENDIENTE')));
                      $badge = match ($estado) {
                        'CONCILIADO' => 'success',
                        'PARCIAL' => 'warning text-dark',
                        'SOBREGIRO' => 'danger',
                        'PENDIENTE BANCO' => 'secondary',
                        'NO EXITOSA' => 'danger',
                        'BANCO SIN CAUSACION' => 'info text-dark',
                        'SIN CRUCE' => 'dark',
                        default => 'secondary',
                      };
                      ?>
                      <tr>
                        <td><?php echo $h((string)($row['copropiedad_nombre'] ?? '')); ?></td>
                        <td><?php echo $h((string)($row['nit'] ?? '')); ?></td>
                        <td><?php echo $formatMoney((float)($row['causado'] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($row['girado_banco'] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($row['pagado_exitoso'] ?? 0.0)); ?></td>
                        <td><?php echo $formatMoney((float)($row['diferencia'] ?? 0.0)); ?></td>
                        <td><?php echo (int)($row['tx_exitosas'] ?? 0); ?> / <?php echo (int)($row['tx_total'] ?? 0); ?></td>
                        <td><?php echo $h((string)($row['ultima_fecha_pago'] ?? '')); ?></td>
                        <td><span class="badge text-bg-<?php echo $h($badge); ?>"><?php echo $h($estado); ?></span></td>
                        <td class="small text-muted"><?php echo $h((string)($row['observacion'] ?? '')); ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if ((array)($bankAuditRows ?? []) === []): ?><tr><td colspan="10" class="text-muted">Sin conciliacion. Carga archivo banco del periodo.</td></tr><?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="table-responsive sticky-head" style="max-height:520px;">
            <table class="table table-sm align-middle mb-0">
              <thead><tr><?php foreach (($jelpitHeaders ?? []) as $header): ?><th><?php echo $h((string)$header); ?></th><?php endforeach; ?></tr></thead>
              <tbody>
                <?php foreach (array_slice((array)($jelpitPreviewRows ?? []), 0, 200) as $row): ?><tr><?php foreach ((array)$row as $cell): ?><td><?php echo $h((string)$cell); ?></td><?php endforeach; ?></tr><?php endforeach; ?>
                <?php if (($jelpitPreviewRows ?? []) === []): ?><tr><td colspan="10" class="text-muted">Sin vista previa. Primero carga y consolida SIMI.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="tab-pane fade <?php echo $activeTab === 'notificaciones' ? 'show active' : ''; ?>" id="tab-notificaciones">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
              <h2 class="h6 mb-1">Notificaciones programadas</h2>
              <div class="small text-muted">
                <span class="badge text-bg-secondary">Pendientes: <?php echo (int)($emailQueueStats['pending'] ?? 0); ?></span>
                <span class="badge text-bg-success">Enviados: <?php echo (int)($emailQueueStats['sent'] ?? 0); ?></span>
                <span class="badge text-bg-danger">Errores: <?php echo (int)($emailQueueStats['error'] ?? 0); ?></span>
              </div>
            </div>
            <form method="post" class="d-inline">
              <input type="hidden" name="action" value="export_notifications">
              <input type="hidden" name="tab" value="notificaciones">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
              <button class="btn btn-outline-primary btn-sm" <?php echo ($notificationPreviewRows ?? []) === [] ? 'disabled' : ''; ?>>Descargar notificaciones (CSV)</button>
            </form>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-lg-8">
              <form method="post" class="row g-2 align-items-end">
                <input type="hidden" name="action" value="queue_email_notifications">
                <input type="hidden" name="tab" value="notificaciones">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                <div class="col-md-4"><label class="form-label">Intervalo (minutos)</label><input class="form-control" type="number" name="interval_minutes" min="1" max="240" value="5"></div>
                <div class="col-md-4"><div class="form-check mt-4"><input class="form-check-input" type="checkbox" name="clear_queue" id="clear_queue" value="1" checked><label class="form-check-label" for="clear_queue">Reiniciar cola del periodo</label></div></div>
                <div class="col-md-4 d-grid"><button class="btn btn-outline-dark">Programar envios</button></div>
              </form>
            </div>
            <div class="col-lg-4">
              <form method="post" class="row g-2 align-items-end">
                <input type="hidden" name="action" value="process_email_batch">
                <input type="hidden" name="tab" value="notificaciones">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                <div class="col-7"><label class="form-label">Tamano lote</label><input class="form-control" type="number" name="batch_limit" min="1" max="100" value="10"></div>
                <div class="col-5 d-grid"><button class="btn btn-success">Procesar lote</button></div>
              </form>
            </div>
          </div>
          <div class="card mb-3">
            <div class="card-body">
              <h3 class="h6 mb-2">Procesamiento automatico cada X minutos</h3>
              <form method="post" class="row g-2 align-items-end">
                <input type="hidden" name="action" value="save_auto_send_config">
                <input type="hidden" name="tab" value="notificaciones">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                <div class="col-lg-3">
                  <div class="form-check mt-4">
                    <input class="form-check-input" type="checkbox" name="auto_enabled" id="auto_enabled" value="1" <?php echo ((int)($smtpConfig['auto_enabled'] ?? 0)) === 1 ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="auto_enabled">Activar automatico</label>
                  </div>
                </div>
                <div class="col-lg-3">
                  <label class="form-label">Intervalo (minutos)</label>
                  <input class="form-control" type="number" name="auto_interval_minutes" min="1" max="240" value="<?php echo (int)($smtpConfig['auto_interval_minutes'] ?? 5); ?>">
                </div>
                <div class="col-lg-3">
                  <label class="form-label">Lote por corrida</label>
                  <input class="form-control" type="number" name="auto_batch_limit" min="1" max="100" value="<?php echo (int)($smtpConfig['auto_batch_limit'] ?? 10); ?>">
                </div>
                <div class="col-lg-3 d-grid">
                  <button class="btn btn-outline-primary">Guardar auto-proceso</button>
                </div>
              </form>
              <div class="d-flex flex-wrap gap-3 small text-muted mt-2">
                <div>Ultima corrida: <?php echo $h((string)($smtpConfig['auto_last_run'] ?? 'N/D')); ?></div>
                <div>Proxima corrida: <?php echo $h((string)($smtpConfig['auto_next_run'] ?? 'N/D')); ?></div>
              </div>
              <form method="post" class="mt-2">
                <input type="hidden" name="action" value="run_auto_scheduler_now">
                <input type="hidden" name="tab" value="notificaciones">
                <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                <button class="btn btn-sm btn-outline-success">Ejecutar ahora (prueba)</button>
              </form>
            </div>
          </div>
          <div class="table-responsive sticky-head mb-3" style="max-height:280px;">
            <table class="table table-sm align-middle mb-0">
              <thead><tr><?php foreach (($notificationHeaders ?? []) as $header): ?><th><?php echo $h((string)$header); ?></th><?php endforeach; ?></tr></thead>
              <tbody>
                <?php foreach (array_slice((array)($notificationPreviewRows ?? []), 0, 120) as $row): ?><tr><?php foreach ((array)$row as $cell): ?><td><?php echo $h((string)$cell); ?></td><?php endforeach; ?></tr><?php endforeach; ?>
                <?php if (($notificationPreviewRows ?? []) === []): ?><tr><td colspan="10" class="text-muted">Sin notificaciones para este corte.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
          <div class="table-responsive sticky-head" style="max-height:280px;">
            <table class="table table-sm table-striped align-middle mb-0">
              <thead><tr><th>Copropiedad</th><th>Correo</th><th>Programado</th><th>Estado</th><th>Intentos</th><th>Error</th></tr></thead>
              <tbody>
                <?php foreach (array_slice((array)($emailQueueRows ?? []), 0, 200) as $q): ?>
                  <tr><td><?php echo $h((string)($q['copropiedad_nombre'] ?? '')); ?></td><td><?php echo $h((string)($q['to_email'] ?? '')); ?></td><td><?php echo $h((string)($q['scheduled_at'] ?? '')); ?></td><td><?php echo $h((string)($q['status'] ?? '')); ?></td><td><?php echo (int)($q['attempts'] ?? 0); ?></td><td><?php echo $h((string)($q['last_error'] ?? '')); ?></td></tr>
                <?php endforeach; ?>
                <?php if (($emailQueueRows ?? []) === []): ?><tr><td colspan="6" class="text-muted">Sin correos en cola.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="tab-pane fade <?php echo $activeTab === 'smtp' ? 'show active' : ''; ?>" id="tab-smtp">
        <div class="card-body">
          <h2 class="h6 mb-2">Configuracion SMTP</h2>
          <form method="post" class="row g-3">
            <input type="hidden" name="action" value="save_smtp_config">
            <input type="hidden" name="tab" value="smtp">
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
            <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
            <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
            <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="smtp_enabled" id="smtp_enabled" value="1" <?php echo ((int)($smtpConfig['enabled'] ?? 0)) === 1 ? 'checked' : ''; ?>><label class="form-check-label" for="smtp_enabled">Habilitar SMTP</label></div></div>
            <div class="col-md-4"><label class="form-label">Host SMTP</label><input class="form-control" type="text" name="smtp_host" value="<?php echo $h((string)($smtpConfig['smtp_host'] ?? '')); ?>"></div>
            <div class="col-md-2"><label class="form-label">Puerto</label><input class="form-control" type="number" name="smtp_port" min="1" max="65535" value="<?php echo (int)($smtpConfig['smtp_port'] ?? 587); ?>"></div>
            <div class="col-md-2">
              <label class="form-label">Seguridad</label>
              <?php $smtpEnc = (string)($smtpConfig['smtp_encryption'] ?? 'tls'); ?>
              <select class="form-select" name="smtp_encryption"><option value="tls" <?php echo $smtpEnc === 'tls' ? 'selected' : ''; ?>>TLS</option><option value="ssl" <?php echo $smtpEnc === 'ssl' ? 'selected' : ''; ?>>SSL</option><option value="none" <?php echo $smtpEnc === 'none' ? 'selected' : ''; ?>>Ninguna</option></select>
            </div>
            <div class="col-md-4"><label class="form-label">Usuario SMTP</label><input class="form-control" type="text" name="smtp_username" value="<?php echo $h((string)($smtpConfig['smtp_username'] ?? '')); ?>"></div>
            <div class="col-md-4"><label class="form-label">Password SMTP</label><input class="form-control" type="password" name="smtp_password" value="" placeholder="Dejar vacio para conservar la actual"></div>
            <div class="col-md-4"><label class="form-label">Nombre remitente</label><input class="form-control" type="text" name="smtp_from_name" value="<?php echo $h((string)($smtpConfig['from_name'] ?? '')); ?>"></div>
            <div class="col-md-4"><label class="form-label">Correo remitente</label><input class="form-control" type="email" name="smtp_from_email" value="<?php echo $h((string)($smtpConfig['from_email'] ?? '')); ?>"></div>
            <div class="col-12 d-flex justify-content-between align-items-center"><div class="small text-muted">Ultima actualizacion: <?php echo $h((string)($smtpConfig['updated_at'] ?? 'N/D')); ?></div><button class="btn btn-outline-primary btn-sm">Guardar configuracion SMTP</button></div>
          </form>
        </div>
      </div>

      <div class="tab-pane fade <?php echo $activeTab === 'detalle' ? 'show active' : ''; ?>" id="tab-detalle">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div><h2 class="h6 mb-1">Detalle por inmueble</h2><div class="small text-muted">Campos detectados en SIMI: <?php echo (int)count((array)($rawFieldNames ?? [])); ?></div></div>
            <form method="post" class="d-inline">
              <input type="hidden" name="action" value="export_full_detail">
              <input type="hidden" name="tab" value="detalle">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
              <button class="btn btn-outline-secondary btn-sm" <?php echo ($detailRows ?? []) === [] ? 'disabled' : ''; ?>>Descargar detalle completo (CSV)</button>
            </form>
          </div>
          <div class="table-responsive sticky-head" style="max-height:520px;">
            <table class="table table-sm table-striped align-middle mb-0">
              <thead><tr><th>Inmueble</th><th>Copropiedad</th><th>NIT</th><th>Valor</th><th>Cuenta</th><th>Tipo cuenta</th><th>Banco</th><th>Telefono</th><th>Correo</th><th>Direccion</th></tr></thead>
              <tbody>
                <?php foreach (array_slice((array)($detailRows ?? []), 0, 800) as $row): ?>
                  <?php $raw = json_decode((string)($row['raw_json'] ?? ''), true); $raw = is_array($raw) ? $raw : []; ?>
                  <tr><td><?php echo $h((string)($row['inmueble_ref'] ?? '')); ?></td><td><?php echo $h((string)($row['copropiedad_nombre'] ?? '')); ?></td><td><?php echo $h((string)($row['nit'] ?? '')); ?></td><td><?php echo $formatMoney((float)($row['valor'] ?? 0.0)); ?></td><td><?php echo $h((string)($row['cuenta'] ?? '')); ?></td><td><?php echo $h((string)($row['tipo_cuenta'] ?? '')); ?></td><td><?php echo $h((string)($row['banco'] ?? '')); ?></td><td><?php echo $h((string)($raw['telefono_admin'] ?? '')); ?></td><td><?php echo $h((string)($raw['correo'] ?? '')); ?></td><td><?php echo $h((string)($raw['direccion'] ?? '')); ?></td></tr>
                <?php endforeach; ?>
                <?php if (($detailRows ?? []) === []): ?><tr><td colspan="10" class="text-muted">Sin detalle para este periodo.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="tab-pane fade <?php echo $activeTab === 'rechazadas' ? 'show active' : ''; ?>" id="tab-rechazadas">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div><h2 class="h6 mb-1">Filas rechazadas SIMI</h2><div class="small text-muted">Filas no procesadas y motivo de rechazo para corregir el origen.</div></div>
            <form method="post" class="d-inline">
              <input type="hidden" name="action" value="export_rejected_rows">
              <input type="hidden" name="tab" value="rechazadas">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
              <button class="btn btn-outline-danger btn-sm" <?php echo ($rejectedRows ?? []) === [] ? 'disabled' : ''; ?>>Descargar rechazados (CSV)</button>
            </form>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle mb-0">
              <thead><tr><th>Fila</th><th>Motivo</th><th>Inmueble</th><th>Copropiedad</th><th>NIT</th><th>Valor</th></tr></thead>
              <tbody>
                <?php foreach ((array)($rejectedRows ?? []) as $row): ?><tr><td><?php echo (int)($row['fila_num'] ?? 0); ?></td><td><?php echo $h((string)($row['motivo'] ?? '')); ?></td><td><?php echo $h((string)($row['inmueble_ref'] ?? '')); ?></td><td><?php echo $h((string)($row['copropiedad_nombre'] ?? '')); ?></td><td><?php echo $h((string)($row['nit'] ?? '')); ?></td><td><?php echo $formatMoney((float)($row['valor'] ?? 0.0)); ?></td></tr><?php endforeach; ?>
                <?php if (($rejectedRows ?? []) === []): ?><tr><td colspan="6" class="text-muted">Sin filas rechazadas para este periodo.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="tab-pane fade <?php echo $activeTab === 'historial' ? 'show active' : ''; ?>" id="tab-historial">
        <div class="card-body">
          <h2 class="h6 mb-2">Historial de cargas del periodo</h2>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead><tr><th>ID</th><th>Fuente</th><th>Archivo</th><th>Filas leidas</th><th>Filas validas</th><th>Total</th><th>Fecha</th></tr></thead>
              <tbody>
                <?php foreach ((array)($uploadHistory ?? []) as $row): ?><tr><td><?php echo (int)($row['id'] ?? 0); ?></td><td><?php echo $h((string)($row['source_type'] ?? '')); ?></td><td><?php echo $h((string)($row['file_name'] ?? '')); ?></td><td><?php echo (int)($row['total_rows'] ?? 0); ?></td><td><?php echo (int)($row['total_valid_rows'] ?? 0); ?></td><td><?php echo $formatMoney((float)($row['total_amount'] ?? 0.0)); ?></td><td><?php echo $h((string)($row['created_at'] ?? '')); ?></td></tr><?php endforeach; ?>
                <?php if (($uploadHistory ?? []) === []): ?><tr><td colspan="7" class="text-muted">Aun no hay cargas para este corte.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </main>

  <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
  <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('chart-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
  <script>
    const monthlyLabels = <?php echo $monthlyLabelsSafe; ?>;
    const monthlyTotals = <?php echo $monthlyTotalsSafe; ?>;
    const monthlyCoproCounts = <?php echo $monthlyCoproCountsSafe; ?>;
    const monthlyPaid = <?php echo $monthlyPaidSafe; ?>;
    const exactCoproScope = <?php echo $isExactCoproScope ? 'true' : 'false'; ?>;
    const principalIsCoproTrace = <?php echo $principalIsCoproTrace ? 'true' : 'false'; ?>;
    const topLabels = <?php echo $topChartLabelsSafe; ?>;
    const topValues = <?php echo $topChartValuesSafe; ?>;
    const historyLabels = <?php echo $historyChartLabelsSafe; ?>;
    const historyValues = <?php echo $historyChartValuesSafe; ?>;
    const historyAnnualLabels = <?php echo $historyAnnualLabelsSafe; ?>;
    const historyAnnualDatasets = <?php echo $historyAnnualDatasetsSafe; ?>;
    const anticiposLabels = <?php echo $anticiposChartLabelsSafe; ?>;
    const anticiposValues = <?php echo $anticiposChartValuesSafe; ?>;
    const anticiposRiskValues = <?php echo $anticiposRiskValuesSafe; ?>;

    if (document.getElementById('chartMonthly')) {
      const monthlyDatasets = [];
      if (principalIsCoproTrace) {
        monthlyDatasets.push(
          { label: 'Causado SIMI', data: monthlyTotals, borderColor: '#0d6efd', backgroundColor: 'rgba(13,110,253,.15)', tension: .25, yAxisID: 'y' },
          { label: 'Pagado exitoso banco', data: monthlyPaid, borderColor: '#198754', backgroundColor: 'rgba(25,135,84,.15)', tension: .25, yAxisID: 'y' }
        );
      } else {
        monthlyDatasets.push(
          { label: 'Total traslado', data: monthlyTotals, borderColor: '#0d6efd', backgroundColor: 'rgba(13,110,253,.15)', tension: .25, yAxisID: 'y' }
        );
      }
      if (!exactCoproScope && !principalIsCoproTrace) {
        monthlyDatasets.push(
          { label: 'Copropiedades', data: monthlyCoproCounts, borderColor: '#198754', backgroundColor: 'rgba(25,135,84,.15)', tension: .25, yAxisID: 'y1' }
        );
      }
      new Chart(document.getElementById('chartMonthly'), {
        type: 'line',
        data: {
          labels: monthlyLabels,
          datasets: monthlyDatasets
        },
        options: {
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          scales: (exactCoproScope || principalIsCoproTrace)
            ? { y: { beginAtZero: true } }
            : { y: { beginAtZero: true }, y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } } }
        }
      });
    }

    if (document.getElementById('chartTop')) {
      const chartTopBox = document.getElementById('chartTopBox');
      if (chartTopBox) {
        const dynamicHeight = Math.max(300, topLabels.length * 24);
        chartTopBox.style.height = String(dynamicHeight) + 'px';
      }
      new Chart(document.getElementById('chartTop'), {
        type: 'bar',
        data: { labels: topLabels, datasets: [{ label: 'Total giro', data: topValues, backgroundColor: '#0dcaf0' }] },
        options: { maintainAspectRatio: false, indexAxis: 'y', plugins: { legend: { display: false } } }
      });
    }

    if (document.getElementById('chartHistory')) {
      new Chart(document.getElementById('chartHistory'), {
        type: 'line',
        data: { labels: historyLabels, datasets: [{ label: 'Historico total giro', data: historyValues, borderColor: '#6f42c1', backgroundColor: 'rgba(111,66,193,.15)', tension: .3 }] },
        options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
      });
    }

    if (document.getElementById('chartHistoryAnnual')) {
      new Chart(document.getElementById('chartHistoryAnnual'), {
        type: 'line',
        data: { labels: historyAnnualLabels, datasets: historyAnnualDatasets },
        options: {
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          scales: { y: { beginAtZero: true } }
        }
      });
    }

    if (document.getElementById('chartAnticipos')) {
      new Chart(document.getElementById('chartAnticipos'), {
        type: 'bar',
        data: { labels: anticiposLabels, datasets: [{ label: 'Cupo sugerido', data: anticiposValues, backgroundColor: '#198754' }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } } }
      });
    }

    if (document.getElementById('chartAnticiposRisk')) {
      new Chart(document.getElementById('chartAnticiposRisk'), {
        type: 'bar',
        data: { labels: anticiposLabels, datasets: [{ label: 'Score riesgo', data: anticiposRiskValues, backgroundColor: '#dc3545' }] },
        options: { maintainAspectRatio: false, indexAxis: 'y', scales: { x: { beginAtZero: true, max: 100 } }, plugins: { legend: { display: false } } }
      });
    }

    const activeTab = '<?php echo $h($activeTab); ?>';
    const trigger = document.querySelector('[data-bs-target="#tab-' + activeTab.replace('_', '-') + '"]');
    if (trigger) {
      bootstrap.Tab.getOrCreateInstance(trigger).show();
    }

    const updateUrlByActiveTab = () => {
      const activeNav = document.querySelector('.nav-tabs .nav-link.active[data-bs-target]');
      if (!activeNav) {
        return;
      }
      const target = String(activeNav.getAttribute('data-bs-target') || '').trim();
      if (!target.startsWith('#tab-')) {
        return;
      }
      const tabName = target.slice(5).replace(/-/g, '_');
      const url = new URL(window.location.href);
      if (tabName === '' || tabName === 'principal') {
        url.searchParams.delete('tab');
      } else {
        url.searchParams.set('tab', tabName);
      }
      window.history.replaceState({}, '', url.toString());
    };
    updateUrlByActiveTab();
    document.querySelectorAll('.nav-tabs .nav-link[data-bs-toggle="tab"]').forEach((tabBtn) => {
      tabBtn.addEventListener('shown.bs.tab', () => {
        updateUrlByActiveTab();
      });
    });

    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    [...tooltipTriggerList].forEach((el) => {
      bootstrap.Tooltip.getOrCreateInstance(el, { container: 'body' });
    });

    const searchFieldSelect = document.getElementById('search-field-select');
    const searchQueryInput = document.getElementById('search-query-input');
    const topFilterForm = document.getElementById('top-filter-form');
    const topFilterTab = document.getElementById('top-filter-tab');
    const syncTopFilterTab = () => {
      if (!topFilterTab) {
        return;
      }
      const activeNav = document.querySelector('.nav-tabs .nav-link.active[data-bs-target]');
      if (!activeNav) {
        return;
      }
      const target = String(activeNav.getAttribute('data-bs-target') || '').trim();
      if (!target.startsWith('#tab-')) {
        return;
      }
      const rawName = target.slice(5);
      if (rawName === '') {
        return;
      }
      topFilterTab.value = rawName.replace(/-/g, '_');
    };
    if (topFilterForm) {
      topFilterForm.addEventListener('submit', () => {
        syncTopFilterTab();
      });
    }
    document.querySelectorAll('.nav-tabs .nav-link[data-bs-toggle="tab"]').forEach((tabBtn) => {
      tabBtn.addEventListener('shown.bs.tab', () => {
        syncTopFilterTab();
      });
    });

    if (searchFieldSelect && searchQueryInput) {
      const searchForm = searchFieldSelect.closest('form');
      const matchesBlock = document.getElementById('search-name-matches-block');
      const coproNombreSelect = document.getElementById('search-copro-nombre');
      const placeholderByType = {
        nit: 'Ej: 900123456',
        nombre: 'Ej: Bosques del Norte'
      };
      searchFieldSelect.addEventListener('change', () => {
        const type = String(searchFieldSelect.value || 'nombre').toLowerCase();
        searchQueryInput.value = '';
        searchQueryInput.placeholder = placeholderByType[type] || 'Escribe NIT o nombre';
        if (type === 'nombre') {
          searchQueryInput.setAttribute('list', 'copro-name-suggest');
          if (matchesBlock) {
            matchesBlock.style.display = '';
          }
        } else {
          searchQueryInput.removeAttribute('list');
          if (matchesBlock) {
            matchesBlock.style.display = 'none';
          }
          if (coproNombreSelect) {
            coproNombreSelect.value = '';
          }
        }
      });

      if (coproNombreSelect && searchForm) {
        coproNombreSelect.addEventListener('change', () => {
          syncTopFilterTab();
          searchForm.submit();
        });
      }
    }

    document.addEventListener('click', (event) => {
      const decBtn = event.target.closest('.js-dec-nuevos');
      if (decBtn) {
        const cell = decBtn.closest('.inm-nuevos-cell');
        const input = cell ? cell.querySelector('.js-inm-nuevos-input') : null;
        if (input) {
          const current = Math.max(0, parseInt(String(input.value || '0'), 10) || 0);
          input.value = String(Math.max(0, current - 1));
        }
      }

      const incBtn = event.target.closest('.js-inc-nuevos');
      if (incBtn) {
        const cell = incBtn.closest('.inm-nuevos-cell');
        const input = cell ? cell.querySelector('.js-inm-nuevos-input') : null;
        if (input) {
          const current = Math.max(0, parseInt(String(input.value || '0'), 10) || 0);
          input.value = String(current + 1);
        }
      }

      const setBtn = event.target.closest('.js-set-nuevos');
      if (setBtn) {
        const cell = setBtn.closest('.inm-nuevos-cell');
        const input = cell ? cell.querySelector('.js-inm-nuevos-input') : null;
        if (input) {
          const value = Math.max(0, parseInt(String(setBtn.getAttribute('data-value') || '0'), 10) || 0);
          input.value = String(value);
        }
      }
    });
  </script>
</body>

</html>
