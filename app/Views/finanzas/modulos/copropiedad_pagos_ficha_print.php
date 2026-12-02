<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$formatMoney = static fn(float $value): string => '$' . number_format($value, 2, ',', '.');
$adminNombre = trim((string)($printRow['admin_nombre'] ?? ''));
$nitAdmin = trim((string)($printRow['nit_admin'] ?? ''));
$cupo = (float)($printRow['cupo_sugerido'] ?? 0.0);
$canon = (float)($printRow['promedio_ingresado'] ?? ($printRow['canon_mensual'] ?? 0.0));
$topeCanon = (float)($printRow['tope_por_promedio'] ?? ($printRow['tope_por_canon'] ?? 0.0));
$plazo = (int)($printRow['plazo_sugerido'] ?? 0);
$ventana = trim((string)($printRow['ventana_anticipo'] ?? 'No definida'));
$siniestro = ((int)($printRow['tiene_siniestro'] ?? 0)) === 1 ? 'Si' : 'No';
$fechaFin = trim((string)($printRow['fecha_fin'] ?? ''));
$notas = trim((string)($printRow['notas_insumo'] ?? ''));
$today = date('Y-m-d');
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h($title); ?></title>
  <style>
    body { font-family: Arial, sans-serif; color:#1f2937; margin:24px; }
    .sheet { max-width: 900px; margin: 0 auto; }
    .head { border-bottom:2px solid #1d4ed8; padding-bottom:10px; margin-bottom:16px; }
    .head h1 { margin:0; font-size:24px; color:#1d4ed8; }
    .muted { color:#6b7280; font-size:12px; }
    .kpi { display:grid; grid-template-columns: repeat(3,1fr); gap:10px; margin: 16px 0; }
    .card { border:1px solid #d1d5db; border-radius:10px; padding:12px; }
    .card .label { font-size:12px; color:#6b7280; }
    .card .value { font-size:22px; font-weight:700; margin-top:6px; }
    .table { width:100%; border-collapse: collapse; margin-top:8px; }
    .table th, .table td { border:1px solid #d1d5db; padding:8px; text-align:left; font-size:13px; }
    .section { margin-top:16px; }
    .section h2 { font-size:16px; margin: 0 0 8px 0; color:#111827; }
    .pill { display:inline-block; padding:4px 8px; border-radius:999px; background:#e5e7eb; font-size:12px; }
    .ok { background:#dcfce7; color:#166534; }
    .warn { background:#fef3c7; color:#92400e; }
    @media print {
      .noprint { display:none; }
      body { margin: 0; }
      .sheet { max-width: none; padding: 12mm; }
    }
  </style>
</head>
<body>
  <div class="sheet">
    <div class="head">
      <h1>Ficha Comercial - Fidelizacion Copropiedades</h1>
      <div class="muted">Fecha de emision: <?php echo $h($today); ?> | Area: <?php echo $h((string)($selectedAreaName ?? 'Gestion Comercial Copropiedades')); ?></div>
    </div>

    <table class="table">
      <tr><th>Administracion / Copropiedad</th><td><?php echo $h($adminNombre); ?></td></tr>
      <tr><th>NIT</th><td><?php echo $h($nitAdmin); ?></td></tr>
      <tr><th>Campana</th><td>Programa de fidelizacion y crecimiento comercial</td></tr>
    </table>

    <div class="kpi">
      <div class="card">
        <div class="label">Cupo de anticipo sugerido</div>
        <div class="value"><?php echo $formatMoney($cupo); ?></div>
      </div>
      <div class="card">
        <div class="label">Promedio ingresado</div>
        <div class="value"><?php echo $formatMoney($canon); ?></div>
      </div>
      <div class="card">
        <div class="label">Tope 3x promedio</div>
        <div class="value"><?php echo $formatMoney($topeCanon); ?></div>
      </div>
    </div>

    <div class="section">
      <h2>Condiciones comerciales de referencia</h2>
      <table class="table">
        <tr>
          <th>Plazo sugerido (meses)</th>
          <td><?php echo (int)$plazo; ?></td>
          <th>Ventana de anticipo</th>
          <td><?php echo $h($ventana); ?></td>
        </tr>
        <tr>
          <th>Contrato con siniestro</th>
          <td><?php echo $h($siniestro); ?></td>
          <th>Fecha vencimiento contrato</th>
          <td><?php echo $h($fechaFin !== '' ? $fechaFin : 'No registrada'); ?></td>
        </tr>
      </table>
    </div>

    <div class="section">
      <h2>Mensaje de valor para la administracion</h2>
      <p style="font-size:13px; line-height:1.45;">
        Como parte de la iniciativa de fidelizacion, ponemos a disposicion apoyo de anticipo de expensas,
        sujeto a validacion comercial y condiciones vigentes de contratos. Nuestro objetivo es fortalecer
        la alianza operativa y potenciar la captacion de nuevos inmuebles para colocacion.
      </p>
    </div>

    <div class="section">
      <h2>Observaciones del analista</h2>
      <div class="card" style="min-height:80px; font-size:13px;"><?php echo $h($notas !== '' ? $notas : 'Sin observaciones registradas.'); ?></div>
    </div>

    <div class="section">
      <span class="pill <?php echo $cupo > 0 ? 'ok' : 'warn'; ?>">
        <?php echo $cupo > 0 ? 'Propuesta comercial disponible' : 'Requiere completar datos para propuesta'; ?>
      </span>
    </div>

    <div class="noprint" style="margin-top:16px;">
      <button onclick="window.print()">Imprimir ficha</button>
      <button onclick="window.close()">Cerrar</button>
    </div>
  </div>
  <script>
    window.addEventListener('load', () => {
      setTimeout(() => window.print(), 200);
    });
  </script>
</body>
</html>
