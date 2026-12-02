<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$fmtMoney = static fn(float $v): string => number_format($v, 2, ',', '.');
$monthNames = [1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'];
$monthLabel = (string)($monthNames[(int)$selectedMonth] ?? (string)$selectedMonth);

$kpi = is_array($report['kpi'] ?? null) ? (array)$report['kpi'] : [];
$hallazgos = is_array($report['hallazgos_resumen'] ?? null) ? (array)$report['hallazgos_resumen'] : [];
$acciones = array_values(array_filter((array)($report['acciones_simi'] ?? []), static fn($r): bool => is_array($r)));
$topConc = array_slice(array_values(array_filter((array)($report['conciliation_by_inmueble'] ?? []), static fn($r): bool => is_array($r))), 0, 25);
$sourceFieldDocs = is_array($sourceFieldDocs ?? null) ? (array)$sourceFieldDocs : [];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h((string)$title); ?></title>
  <style>
    :root { --ink:#123459; --muted:#5a6b7b; --line:#d9e1ea; --bg:#f6f8fb; --danger:#9f1f1f; --warn:#9c6200; }
    body { margin: 0; font-family: Arial, sans-serif; color: var(--ink); background: #fff; }
    .page { max-width: 980px; margin: 0 auto; padding: 20px 24px 28px; }
    h1 { margin: 0 0 6px; font-size: 22px; }
    h2 { margin: 20px 0 8px; font-size: 16px; border-bottom: 1px solid var(--line); padding-bottom: 5px; }
    h3 { margin: 14px 0 6px; font-size: 13px; }
    .meta { color: var(--muted); font-size: 12px; }
    .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-top: 10px; }
    .kpi { border: 1px solid var(--line); border-radius: 6px; padding: 8px; background: var(--bg); }
    .kpi .l { font-size: 10px; color: var(--muted); text-transform: uppercase; }
    .kpi .v { font-size: 18px; font-weight: 700; margin-top: 2px; }
    table { width: 100%; border-collapse: collapse; font-size: 11px; }
    th, td { border: 1px solid var(--line); padding: 5px 6px; vertical-align: top; }
    th { background: #f0f4f8; text-align: left; }
    .small { font-size: 11px; color: var(--muted); }
    .badge { display: inline-block; font-size: 10px; border: 1px solid var(--line); border-radius: 999px; padding: 1px 6px; color: #2b4b69; }
    .high { color: var(--danger); font-weight: 700; }
    .med { color: var(--warn); font-weight: 700; }
    ol, ul { margin: 6px 0 0 18px; padding: 0; }
    .print-only { display: none; }
    @media print {
      @page { size: A4 portrait; margin: 10mm; }
      .no-print { display: none !important; }
      .print-only { display: block; }
      .page { padding: 0; max-width: none; }
      .kpis { grid-template-columns: repeat(4, 1fr); }
    }
  </style>
</head>
<body>
  <div class="page">
    <div class="no-print" style="display:flex;justify-content:flex-end;margin-bottom:8px;">
      <button onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>

    <h1>Informe mensual de auditoria de facturacion</h1>
    <div class="meta">
      Area: <?php echo $h((string)$selectedAreaName); ?> |
      Periodo: <?php echo $h($monthLabel . ' ' . (string)$selectedYear); ?> |
      Fecha emision: <?php echo $h(date('Y-m-d H:i')); ?>
    </div>

    <div class="kpis">
      <div class="kpi"><div class="l">Inmuebles auditados</div><div class="v"><?php echo (int)($kpi['inmuebles_total'] ?? 0); ?></div></div>
      <div class="kpi"><div class="l">Descuadrados</div><div class="v"><?php echo (int)($kpi['inmuebles_descuadrados'] ?? 0); ?></div></div>
      <div class="kpi"><div class="l">Facturas duplicadas</div><div class="v"><?php echo (int)($hallazgos['facturas_duplicadas'] ?? 0); ?></div></div>
      <div class="kpi"><div class="l">Anulaciones parciales</div><div class="v"><?php echo (int)($hallazgos['anulaciones_parciales'] ?? 0); ?></div></div>
    </div>

    <h2>1. Actividad mensual estandar</h2>
    <ol class="small">
      <li>Exportar desde SIMI las 7 fuentes del mes y validar que cada archivo tenga la columna <strong>inmueble</strong> y <strong>valor</strong>.</li>
      <li>Validar que <strong>No. Inm</strong> tenga 5 digitos. Registros con 1-4 digitos se excluyen de la conciliacion.</li>
      <li>Cargar archivos en el modulo de auditoria de facturacion.</li>
      <li>Revisar primero hallazgos de prioridad alta (duplicados, anulaciones parciales, seguros repetidos).</li>
      <li>Corregir en SIMI y volver a cargar solo las fuentes ajustadas.</li>
      <li>Cuando los descuadres esten en cero, emitir este informe y archivarlo como evidencia del cierre mensual.</li>
    </ol>

    <h3>Codigos Tipo considerados</h3>
    <table>
      <thead>
        <tr>
          <th>Tipo</th>
          <th>Concepto</th>
          <th>Participa en auditoria</th>
        </tr>
      </thead>
      <tbody>
        <tr><td>F</td><td>Factura Canon</td><td>Si</td></tr>
        <tr><td>AD</td><td>Reversion Factura</td><td>Si</td></tr>
        <tr><td>E</td><td>Egreso</td><td>Si</td></tr>
        <tr><td>TB</td><td>Egreso (transferencia bancaria)</td><td>Si</td></tr>
        <tr><td>NN</td><td>Nota de Contabilidad</td><td>Si</td></tr>
        <tr><td>NC</td><td>Recaudo Bancario</td><td>No (informativo)</td></tr>
        <tr><td>I</td><td>Ingreso</td><td>No (informativo)</td></tr>
      </tbody>
    </table>

    <h2>2. Archivos requeridos y campos esperados</h2>
    <table>
      <thead>
        <tr>
          <th>Fuente</th>
          <th>Rol</th>
          <th>Campos esperados</th>
          <th>Notas</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($sourceFieldDocs as $doc): ?>
          <?php if (!is_array($doc)) continue; ?>
          <?php $cols = array_values(array_filter((array)($doc['columns'] ?? []), static fn($c): bool => is_array($c))); ?>
          <tr>
            <td><?php echo $h((string)($doc['label'] ?? '')); ?></td>
            <td><?php echo $h((string)($doc['role'] ?? '')); ?></td>
            <td>
              <?php foreach ($cols as $idx => $col): ?>
                <?php if ($idx > 0) echo ', '; ?>
                <span><?php echo $h((string)($col['field'] ?? '')); ?><?php echo !empty($col['required']) ? '*' : ''; ?></span>
              <?php endforeach; ?>
            </td>
            <td><?php echo $h((string)($doc['hint'] ?? '')); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="small">(*) Campos obligatorios minimos para conciliar por inmueble.</div>

    <h2>3. Hallazgos para corregir en SIMI</h2>
    <table>
      <thead>
        <tr>
          <th>Prioridad</th>
          <th>Tipo</th>
          <th>Inmueble</th>
          <th>Factura</th>
          <th>Que revisar</th>
          <th>Accion en SIMI</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($acciones === []): ?>
          <tr>
            <td colspan="6">Sin hallazgos accionables para este periodo con la data cargada.</td>
          </tr>
        <?php endif; ?>
        <?php foreach ($acciones as $acc): ?>
          <?php $prio = (string)($acc['prioridad'] ?? ''); ?>
          <tr>
            <td class="<?php echo $prio === 'ALTA' ? 'high' : 'med'; ?>"><?php echo $h($prio); ?></td>
            <td><?php echo $h((string)($acc['tipo'] ?? '')); ?></td>
            <td><?php echo $h((string)($acc['inmueble_key'] ?? '')); ?></td>
            <td><?php echo $h((string)($acc['factura_ref'] ?? '')); ?></td>
            <td><?php echo $h((string)($acc['mensaje'] ?? '')); ?></td>
            <td><?php echo $h((string)($acc['accion'] ?? '')); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h2>4. Top inmuebles con mayor descuadre</h2>
    <table>
      <thead>
        <tr>
          <th>Inmueble</th>
          <th style="text-align:right;">Arrendatario</th>
          <th style="text-align:right;">Esperado (Prop+Seguro+Admon)</th>
          <th style="text-align:right;">Diferencia</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($topConc === []): ?>
          <tr><td colspan="4">Sin datos de conciliacion.</td></tr>
        <?php endif; ?>
        <?php foreach ($topConc as $row): ?>
          <?php $diff = (float)($row['diff'] ?? 0); ?>
          <tr>
            <td><?php echo $h((string)($row['inmueble_key'] ?? '')); ?></td>
            <td style="text-align:right;"><?php echo $h($fmtMoney((float)($row['arrendatario'] ?? 0))); ?></td>
            <td style="text-align:right;"><?php echo $h($fmtMoney((float)($row['expected'] ?? 0))); ?></td>
            <td style="text-align:right;" class="<?php echo abs($diff) > 1 ? 'high' : ''; ?>"><?php echo $h($fmtMoney($diff)); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h2>5. Cierre y responsabilidad</h2>
    <ul class="small">
      <li>Este informe se considera <strong>cerrado</strong> cuando no existan hallazgos de prioridad alta y el descuadre por inmueble sea cero o tolerancia definida por contabilidad.</li>
      <li>Conservar este PDF junto con los archivos fuente del periodo para trazabilidad de auditoria.</li>
      <li>Si los hallazgos persisten, abrir ticket interno y registrar causa raiz en observaciones de cierre mensual.</li>
    </ul>
  </div>

  <script>
    if (window.location.search.indexOf('autoprint=1') !== -1) {
      setTimeout(function(){ window.print(); }, 150);
    }
  </script>
</body>
</html>
