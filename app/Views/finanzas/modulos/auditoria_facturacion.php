<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
$fmtMoney = static fn(float $v): string => number_format($v, 2, ',', '.');

$kpi = is_array($report['kpi'] ?? null) ? (array)$report['kpi'] : [];
$duplicateInvoices = (array)($report['duplicate_invoices'] ?? []);
$conciliationRows = (array)($report['conciliation_by_inmueble'] ?? []);
$segurosDuplicados = (array)($report['seguros_duplicados'] ?? []);
$coproDuplicadas = (array)($report['copropiedades_duplicadas'] ?? []);
$anulacionesParciales = (array)($report['anulaciones_parciales'] ?? []);
$accionesSimi = (array)($report['acciones_simi'] ?? []);
$hallazgosResumen = (array)($report['hallazgos_resumen'] ?? []);
$sourceFieldDocs = is_array($sourceFieldDocs ?? null) ? (array)$sourceFieldDocs : [];

$uploadsBySource = [];
foreach ((array)$uploads as $upload) {
  if (!is_array($upload)) {
    continue;
  }
  $sourceCode = trim((string)($upload['source_code'] ?? ''));
  if ($sourceCode === '' || isset($uploadsBySource[$sourceCode])) {
    continue;
  }
  $uploadsBySource[$sourceCode] = $upload;
}
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h((string)$title); ?></title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
  <style>
    .kpi {
      border: 1px solid #dee2e6;
      border-radius: .65rem;
      padding: .8rem;
      background: #fff;
      height: 100%;
    }
    .kpi .label {
      font-size: .78rem;
      color: #6c757d;
      text-transform: uppercase;
      letter-spacing: .04em;
      font-weight: 700;
    }
    .kpi .value {
      font-size: 1.35rem;
      font-weight: 700;
      color: #12395f;
    }
    .table-wrap {
      max-height: 420px;
      overflow: auto;
    }
    .sticky-head thead th {
      position: sticky;
      top: 0;
      background: #f8f9fa;
      z-index: 2;
    }
  </style>
</head>

<body class="bg-light">
  <main class="container-fluid py-3 px-3 px-lg-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h1 class="h4 m-0"><?php echo $h((string)$title); ?></h1>
        <div class="text-muted small">Cruce inteligente por # de inmueble para conciliar facturacion y auxiliares contables.</div>
      </div>
      <div class="d-flex gap-2">
        <a class="btn btn-outline-primary btn-sm" href="<?php echo $h(\App\Navigation\DashboardNavigationContext::href($url('finanzas/dashboard'), $_GET, isset($selectedYear) ? (int)$selectedYear : null, isset($selectedMonth) ? (int)$selectedMonth : null, isset($selectedAreaId) ? (int)$selectedAreaId : null)); ?>">Dashboard</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/recaudos/facturado-mes')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>">Valor facturado</a>
        <a class="btn btn-success btn-sm" href="<?php echo $h($url('finanzas/servicios-arrendatario/auditoria-facturacion')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&download=pdf" target="_blank">Generar informe PDF</a>
      </div>
    </div>

    <?php foreach ((array)$messages as $msg): ?>
      <div class="alert alert-success py-2 mb-2"><?php echo $h((string)$msg); ?></div>
    <?php endforeach; ?>
    <?php foreach ((array)$errors as $err): ?>
      <div class="alert alert-danger py-2 mb-2"><?php echo $h((string)$err); ?></div>
    <?php endforeach; ?>

    <section class="card shadow-sm mb-3">
      <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
          <div class="col-12 col-md-4 col-lg-3">
            <label class="form-label mb-1">Area</label>
            <select class="form-select" name="area_id" required>
              <?php foreach ((array)$areas as $area): ?>
                <?php $id = (int)($area['id'] ?? 0); ?>
                <option value="<?php echo $id; ?>" <?php echo $id === (int)$selectedAreaId ? 'selected' : ''; ?>>
                  <?php echo $h((string)($area['nombre'] ?? '')); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6 col-md-2 col-lg-2">
            <label class="form-label mb-1">Anio</label>
            <input class="form-control" type="number" name="anio" min="2000" max="2100" value="<?php echo (int)$selectedYear; ?>">
          </div>
          <div class="col-6 col-md-2 col-lg-2">
            <label class="form-label mb-1">Mes</label>
            <input class="form-control" type="number" name="mes" min="1" max="12" value="<?php echo (int)$selectedMonth; ?>">
          </div>
          <div class="col-12 col-md-4 col-lg-2">
            <button class="btn btn-primary w-100">Actualizar periodo</button>
          </div>
        </form>
      </div>
    </section>

    <section class="card shadow-sm mb-3">
      <div class="card-header bg-white">
        <strong>Actividad mensual recomendada</strong>
      </div>
      <div class="card-body">
        <div class="alert alert-info py-2 small">
          Usa la plantilla <strong>SIMI (.xls)</strong>, abre tu auxiliar en SIMI y copia/pega directo respetando encabezados.
          La auditoria ya reconoce columnas como <code>No. Inm</code>, <code>No. Transaccion</code>, <code>Detalle</code>, <code>Debito</code> y <code>Credito</code>.
          Solo se auditan inmuebles con <strong>5 digitos</strong>. Registros con <code>No. Inm</code> de 1-4 digitos quedan rechazados para evitar falsos positivos.
        </div>
        <div class="row g-3">
          <div class="col-12 col-lg-6">
            <div class="border rounded p-3 h-100">
              <div class="fw-semibold mb-2">Opcion 1: Cierre rapido (30-45 min)</div>
              <ol class="small mb-0">
                <li>Cargar 7 fuentes del mes.</li>
                <li>Corregir solo alertas prioridad alta.</li>
                <li>Recargar fuentes corregidas.</li>
                <li>Emitir PDF y enviar a control interno.</li>
              </ol>
            </div>
          </div>
          <div class="col-12 col-lg-6">
            <div class="border rounded p-3 h-100">
              <div class="fw-semibold mb-2">Opcion 2: Cierre completo (60-120 min)</div>
              <ol class="small mb-0">
                <li>Cargar 7 fuentes y revisar todos los hallazgos.</li>
                <li>Corregir en SIMI: duplicados, anulaciones parciales y descuadres.</li>
                <li>Recargar archivos corregidos para validar descuadre 0 por inmueble.</li>
                <li>Emitir PDF final mensual y archivar evidencia.</li>
              </ol>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="card shadow-sm mb-3">
      <div class="card-header bg-white">
        <strong>Centro de Cargue (7 fuentes)</strong>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <?php foreach ($sourceConfig as $sourceCode => $cfg): ?>
            <?php $lastUpload = is_array($uploadsBySource[$sourceCode] ?? null) ? (array)$uploadsBySource[$sourceCode] : []; ?>
            <div class="col-12 col-xl-6">
              <div class="border rounded p-3 bg-white h-100">
                <div class="d-flex justify-content-between align-items-start mb-2">
                  <div>
                    <div class="fw-semibold"><?php echo $h((string)$cfg['label']); ?></div>
                    <div class="small text-muted"><?php echo $h((string)$cfg['hint']); ?></div>
                  </div>
                  <span class="badge text-bg-secondary"><?php echo $h((string)$cfg['role']); ?></span>
                </div>

                <?php if ($lastUpload !== []): ?>
                  <div class="small mb-2">
                    <div><strong>Ultimo archivo:</strong> <?php echo $h((string)($lastUpload['file_name'] ?? '')); ?></div>
                    <div><strong>Validas:</strong> <?php echo (int)($lastUpload['total_valid_rows'] ?? 0); ?> / <?php echo (int)($lastUpload['total_rows'] ?? 0); ?></div>
                    <div><strong>Total firmado:</strong> <?php echo $h($fmtMoney((float)($lastUpload['total_amount'] ?? 0))); ?></div>
                  </div>
                <?php else: ?>
                  <div class="small text-muted mb-2">Sin cargue para este periodo.</div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data" class="row g-2">
                  <input type="hidden" name="action" value="upload_source">
                  <input type="hidden" name="source_code" value="<?php echo $h($sourceCode); ?>">
                  <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                  <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                  <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                  <div class="col-12">
                    <input class="form-control form-control-sm" type="file" name="audit_file" accept=".csv,.xlsx,.xls,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" required>
                  </div>
                  <div class="col-12 col-md-6">
                    <button class="btn btn-sm btn-primary w-100">Cargar fuente</button>
                  </div>
                </form>

                <div class="d-flex gap-2 mt-2">
                  <a class="btn btn-sm btn-outline-primary" href="<?php echo $h($url('finanzas/servicios-arrendatario/auditoria-facturacion')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&download=template&source_code=<?php echo $h($sourceCode); ?>">Descargar plantilla SIMI (.xls)</a>
                </div>

                <form method="post" class="mt-2">
                  <input type="hidden" name="action" value="clear_source">
                  <input type="hidden" name="source_code" value="<?php echo $h($sourceCode); ?>">
                  <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
                  <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
                  <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
                  <button class="btn btn-sm btn-outline-danger">Borrar esta fuente del periodo</button>
                </form>

                <?php $doc = is_array($sourceFieldDocs[$sourceCode] ?? null) ? (array)$sourceFieldDocs[$sourceCode] : []; ?>
                <?php $docCols = (array)($doc['columns'] ?? []); ?>
                <?php if ($docCols !== []): ?>
                  <div class="mt-2 small">
                    <div class="fw-semibold">Campos esperados SIMI (copiar/pegar):</div>
                    <ul class="mb-0">
                      <?php foreach ($docCols as $col): ?>
                        <?php if (!is_array($col)) continue; ?>
                        <li>
                          <code><?php echo $h((string)($col['field'] ?? '')); ?></code>
                          <?php echo !empty($col['required']) ? '<span class="text-danger">*</span>' : ''; ?>
                          - <?php echo $h((string)($col['label'] ?? '')); ?>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section class="mb-3">
      <div class="row g-2">
        <div class="col-6 col-lg-3">
          <div class="kpi">
            <div class="label">Inmuebles con datos</div>
            <div class="value"><?php echo (int)($kpi['inmuebles_total'] ?? 0); ?></div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="kpi">
            <div class="label">Inmuebles descuadrados</div>
            <div class="value text-danger"><?php echo (int)($kpi['inmuebles_descuadrados'] ?? 0); ?></div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="kpi">
            <div class="label">Arrendatario (firmado)</div>
            <div class="value"><?php echo $h($fmtMoney((float)($kpi['sum_arrendatario'] ?? 0))); ?></div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="kpi">
            <div class="label">Descuadre acumulado abs</div>
            <div class="value text-danger"><?php echo $h($fmtMoney((float)($kpi['sum_descuadre_abs'] ?? 0))); ?></div>
          </div>
        </div>
      </div>
    </section>

    <section class="card shadow-sm mb-3">
      <div class="card-header bg-white"><strong>Plan de accion para SIMI</strong></div>
      <div class="card-body table-wrap p-0">
        <table class="table table-sm table-striped mb-0 sticky-head">
          <thead>
            <tr>
              <th>Prioridad</th>
              <th>Tipo</th>
              <th>Inmueble</th>
              <th>Factura</th>
              <th>Que revisar en SIMI</th>
              <th>Accion sugerida</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($accionesSimi === []): ?>
              <tr><td colspan="6" class="text-center text-muted py-3">Sin acciones pendientes con la data actual.</td></tr>
            <?php endif; ?>
            <?php foreach ($accionesSimi as $acc): ?>
              <?php if (!is_array($acc)) continue; ?>
              <tr>
                <td class="<?php echo (string)($acc['prioridad'] ?? '') === 'ALTA' ? 'text-danger fw-semibold' : 'text-warning'; ?>">
                  <?php echo $h((string)($acc['prioridad'] ?? '')); ?>
                </td>
                <td><?php echo $h((string)($acc['tipo'] ?? '')); ?></td>
                <td><?php echo $h((string)($acc['inmueble_key'] ?? '')); ?></td>
                <td><?php echo $h((string)($acc['factura_ref'] ?? '')); ?></td>
                <td><?php echo $h((string)($acc['mensaje'] ?? '')); ?></td>
                <td><?php echo $h((string)($acc['accion'] ?? '')); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="card shadow-sm mb-3">
      <div class="card-header bg-white"><strong>1) Conciliacion por Inmueble</strong></div>
      <div class="card-body table-wrap p-0">
        <table class="table table-sm table-striped mb-0 sticky-head">
          <thead>
            <tr>
              <th>Inmueble</th>
              <th class="text-end">Arrendatario</th>
              <th class="text-end">Propietarios</th>
              <th class="text-end">Copropiedad</th>
              <th class="text-end">Seguros</th>
              <th class="text-end">Esperado</th>
              <th class="text-end">Diferencia</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($conciliationRows === []): ?>
              <tr><td colspan="7" class="text-center text-muted py-3">Sin datos para conciliar.</td></tr>
            <?php endif; ?>
            <?php foreach ($conciliationRows as $row): ?>
              <?php if (!is_array($row)) continue; ?>
              <?php $diff = (float)($row['diff'] ?? 0); ?>
              <tr>
                <td><?php echo $h((string)($row['inmueble_key'] ?? '')); ?></td>
                <td class="text-end"><?php echo $h($fmtMoney((float)($row['arrendatario'] ?? 0))); ?></td>
                <td class="text-end"><?php echo $h($fmtMoney((float)($row['propietario'] ?? 0))); ?></td>
                <td class="text-end"><?php echo $h($fmtMoney((float)($row['copropiedad'] ?? 0))); ?></td>
                <td class="text-end"><?php echo $h($fmtMoney((float)($row['seguro'] ?? 0))); ?></td>
                <td class="text-end"><?php echo $h($fmtMoney((float)($row['expected'] ?? 0))); ?></td>
                <td class="text-end <?php echo abs($diff) > 1 ? 'text-danger fw-semibold' : 'text-success'; ?>">
                  <?php echo $h($fmtMoney($diff)); ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="row g-3 mb-3">
      <div class="col-12 col-xl-6">
        <div class="card shadow-sm h-100">
          <div class="card-header bg-white"><strong>2) Facturas Potencialmente Duplicadas</strong></div>
          <div class="card-body table-wrap p-0">
            <table class="table table-sm table-striped mb-0 sticky-head">
              <thead>
                <tr>
                  <th>Inmueble</th>
                  <th>Factura</th>
                  <th>Concepto</th>
                  <th class="text-end">Valor</th>
                  <th class="text-end">Veces</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($duplicateInvoices === []): ?>
                  <tr><td colspan="5" class="text-center text-muted py-3">Sin duplicados detectados.</td></tr>
                <?php endif; ?>
                <?php foreach ($duplicateInvoices as $row): ?>
                  <?php if (!is_array($row)) continue; ?>
                  <tr>
                    <td><?php echo $h((string)($row['inmueble_key'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['factura_ref'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['concepto'] ?? '')); ?></td>
                    <td class="text-end"><?php echo $h($fmtMoney((float)($row['valor'] ?? 0))); ?></td>
                    <td class="text-end text-danger fw-semibold"><?php echo (int)($row['count'] ?? 0); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <div class="col-12 col-xl-6">
        <div class="card shadow-sm h-100">
          <div class="card-header bg-white"><strong>3) Anulaciones Parciales en Propietarios</strong></div>
          <div class="card-body table-wrap p-0">
            <table class="table table-sm table-striped mb-0 sticky-head">
              <thead>
                <tr>
                  <th>Inmueble</th>
                  <th>Factura</th>
                  <th class="text-end">Prop. Totales</th>
                  <th class="text-end">Cancelados</th>
                  <th>Faltantes</th>
                  <th class="text-end">Neto pendiente</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($anulacionesParciales === []): ?>
                  <tr><td colspan="6" class="text-center text-muted py-3">Sin anulaciones parciales detectadas.</td></tr>
                <?php endif; ?>
                <?php foreach ($anulacionesParciales as $row): ?>
                  <?php if (!is_array($row)) continue; ?>
                  <tr>
                    <td><?php echo $h((string)($row['inmueble_key'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['factura_ref'] ?? '')); ?></td>
                    <td class="text-end"><?php echo (int)($row['owners_total'] ?? 0); ?></td>
                    <td class="text-end"><?php echo (int)($row['owners_cancelados'] ?? 0); ?></td>
                    <td><?php echo $h((string)($row['owners_faltantes'] ?? '')); ?></td>
                    <td class="text-end text-danger"><?php echo $h($fmtMoney((float)($row['neto_pendiente'] ?? 0))); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </section>

    <section class="row g-3 mb-3">
      <div class="col-12 col-xl-6">
        <div class="card shadow-sm h-100">
          <div class="card-header bg-white"><strong>4) Seguros Duplicados por Inmueble</strong></div>
          <div class="card-body table-wrap p-0">
            <table class="table table-sm table-striped mb-0 sticky-head">
              <thead>
                <tr>
                  <th>Inmueble</th>
                  <th>Fuentes</th>
                  <th class="text-end">Registros</th>
                  <th class="text-end">Total</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($segurosDuplicados === []): ?>
                  <tr><td colspan="4" class="text-center text-muted py-3">Sin duplicados de seguro detectados.</td></tr>
                <?php endif; ?>
                <?php foreach ($segurosDuplicados as $row): ?>
                  <?php if (!is_array($row)) continue; ?>
                  <tr>
                    <td><?php echo $h((string)($row['inmueble_key'] ?? '')); ?></td>
                    <td><?php echo $h(implode(', ', (array)($row['fuentes'] ?? []))); ?></td>
                    <td class="text-end"><?php echo (int)($row['count_total'] ?? 0); ?></td>
                    <td class="text-end"><?php echo $h($fmtMoney((float)($row['total'] ?? 0))); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <div class="col-12 col-xl-6">
        <div class="card shadow-sm h-100">
          <div class="card-header bg-white"><strong>5) Copropiedades Duplicadas por Inmueble</strong></div>
          <div class="card-body table-wrap p-0">
            <table class="table table-sm table-striped mb-0 sticky-head">
              <thead>
                <tr>
                  <th>Inmueble</th>
                  <th>Factura</th>
                  <th class="text-end">Registros</th>
                  <th class="text-end">Total</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($coproDuplicadas === []): ?>
                  <tr><td colspan="4" class="text-center text-muted py-3">Sin duplicados de copropiedad detectados.</td></tr>
                <?php endif; ?>
                <?php foreach ($coproDuplicadas as $row): ?>
                  <?php if (!is_array($row)) continue; ?>
                  <tr>
                    <td><?php echo $h((string)($row['inmueble_key'] ?? '')); ?></td>
                    <td><?php echo $h((string)($row['factura_ref'] ?? '')); ?></td>
                    <td class="text-end"><?php echo (int)($row['count'] ?? 0); ?></td>
                    <td class="text-end"><?php echo $h($fmtMoney((float)($row['total'] ?? 0))); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </section>

    <section class="card shadow-sm mb-4">
      <div class="card-header bg-white"><strong>Filas Rechazadas (control de calidad de cargue)</strong></div>
      <div class="card-body table-wrap p-0">
        <table class="table table-sm table-striped mb-0 sticky-head">
          <thead>
            <tr>
              <th>Fuente</th>
              <th>Fila</th>
              <th>Motivo</th>
              <th>Inmueble</th>
              <th>Factura</th>
              <th class="text-end">Valor</th>
              <th>Fecha</th>
            </tr>
          </thead>
          <tbody>
            <?php if ((array)$rejected === []): ?>
              <tr><td colspan="7" class="text-center text-muted py-3">Sin rechazados.</td></tr>
            <?php endif; ?>
            <?php foreach ((array)$rejected as $row): ?>
              <?php if (!is_array($row)) continue; ?>
              <tr>
                <td><?php echo $h((string)($row['source_code'] ?? '')); ?></td>
                <td><?php echo (int)($row['row_num'] ?? 0); ?></td>
                <td><?php echo $h((string)($row['motivo'] ?? '')); ?></td>
                <td><?php echo $h((string)($row['inmueble_ref'] ?? '')); ?></td>
                <td><?php echo $h((string)($row['factura_ref'] ?? '')); ?></td>
                <td class="text-end"><?php echo $h($fmtMoney((float)($row['valor'] ?? 0))); ?></td>
                <td><?php echo $h((string)($row['created_at'] ?? '')); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>

</html>
