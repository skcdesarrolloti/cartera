<?php
declare(strict_types=1);
// Integraciones › Documentación de APIs. Diseño copiado de «Documentación API externas» del panel inmobiliario
// (control-servicios-inmobiliarios: MetricsApiDocsView.php y public/assets/css/api-docs.css): encabezado .scm-cm,
// pestañas, tarjetas y tablas. Íconos en SVG local (cartera no carga fuentes externas). Nunca muestra claves.
use App\Controllers\ReportesApiController as Own;
use App\Services\{BusinessMetricsApiService as Metrics,ReportesApi};
$h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$paths=[
    'link'=>'M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z',
    'lock'=>'M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z',
    'check'=>'M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z',
    'warning'=>'M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z',
    'copy'=>'M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z',
    'open'=>'M19 19H5V5h7V3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2v-7h-2v7zM14 3v2h3.59l-9.83 9.83 1.41 1.41L19 6.41V10h2V3h-7z',
    'refresh'=>'M17.65 6.35C16.2 4.9 14.21 4 12 4c-4.42 0-7.99 3.58-7.99 8s3.57 8 7.99 8c3.73 0 6.84-2.55 7.73-6h-2.08c-.82 2.33-3.04 4-5.65 4-3.31 0-6-2.69-6-6s2.69-6 6-6c1.66 0 3.14.69 4.22 1.78L13 11h7V4l-2.35 2.35z',
    'history'=>'M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z',
    'reportes'=>'M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z',
    'cartera'=>'M4 10v7h3v-7H4zm6 0v7h3v-7h-3zM2 22h19v-3H2v3zm14-12v7h3v-7h-3zm-4.5-9L2 6v2h19V6l-9.5-5z',
    'metricas'=>'M17 11V3H7v4H3v14h8v-4h2v4h8V11h-4zM7 19H5v-2h2v2zm0-4H5v-2h2v2zm0-4H5V9h2v2zm4 4H9v-2h2v2zm0-4H9V9h2v2zm0-4H9V5h2v2zm4 8h-2v-2h2v2zm0-4h-2V9h2v2zm0-4h-2V5h2v2zm4 12h-2v-2h2v2zm0-4h-2v-2h2v2z',
    'key'=>'M12.65 10C11.83 7.67 9.61 6 7 6c-3.31 0-6 2.69-6 6s2.69 6 6 6c2.61 0 4.83-1.67 5.65-4H17v4h4v-4h2v-4H12.65zM7 14c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2z',
    'list'=>'M3 13h2v-2H3v2zm0 4h2v-2H3v2zm0-8h2V7H3v2zm4 4h14v-2H7v2zm0 4h14v-2H7v2zM7 7v2h14V7H7z',
    'hub'=>'M8.4 18.2c.38.5.6 1.12.6 1.8 0 1.66-1.34 3-3 3s-3-1.34-3-3 1.34-3 3-3c.44 0 .85.09 1.23.26l1.41-1.77c-.92-1.03-1.29-2.39-1.09-3.69l-2.03-.68c-.54.83-1.46 1.38-2.52 1.38-1.66 0-3-1.34-3-3s1.34-3 3-3 3 1.34 3 3c0 .07 0 .14-.01.21l2.03.68c.64-1.21 1.82-2.09 3.22-2.32V5.91C9.96 5.57 9 4.4 9 3c0-1.66 1.34-3 3-3s3 1.34 3 3c0 1.4-.96 2.57-2.25 2.91v2.16c1.4.23 2.58 1.11 3.22 2.32l2.03-.68c-.01-.07-.01-.14-.01-.21 0-1.66 1.34-3 3-3s3 1.34 3 3-1.34 3-3 3c-1.06 0-1.98-.55-2.52-1.37l-2.03.68c.2 1.29-.16 2.65-1.09 3.69l1.41 1.77c.38-.17.79-.26 1.23-.26 1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3c0-.68.22-1.3.6-1.8l-1.41-1.77c-1.35.75-3.01.76-4.37 0L8.4 18.2z',
    'back'=>'M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z',
];
$icon=static fn(string $name,string $class='ic')=>'<svg class="'.$class.'" viewBox="0 0 24 24" aria-hidden="true"><path d="'.($paths[$name]??'').'"/></svg>';
$copy=static fn(string $text,string $title='Copiar')=>'<button type="button" class="apd-copy" data-copy="'.$h($text).'" title="'.$h($title).'" aria-label="'.$h($title).'">'.$icon('copy').'</button>';
$estado=$reportes['estado']??null;
$problemas=count(array_filter($check,static fn($c)=>$c['estado']!=='ok'));
$etiqueta=['ok'=>['Disponible','is-ok'],'falta'=>['No existe en reportes','is-bad'],'metodo'=>['Método distinto','is-bad']];
$metricasUso=['contratos'=>'Negocios: espejo y proyección de ocupaciones','crecimiento'=>'Negocios: aumentos de canon','costo_entrega_recibo'=>'Negocios: costo de entrega y recibo'];
$tabs=[
    'reportes'=>['Reportes gerenciales','Cartera la consulta','reportes'],
    'cartera'=>['API de cartera','La consulta Reportes','cartera'],
    'metricas'=>['Métricas inmobiliario','Cartera la consulta','metricas'],
];
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Documentación de APIs · Gestión Financiera</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f1f5f9;color:#0b1c30;font:14px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.scm-cm{--cm-navy:#0f1e36;--cm-muted:#64748b;--cm-line:#e2e8f0;--cm-soft:#f8fafc;display:flex;flex-direction:column;gap:18px;max-width:1240px;margin:0 auto;padding:24px 20px 48px}
.ic{width:18px;height:18px;fill:currentColor;flex:none}
.scm-cm-back{display:inline-flex;align-items:center;gap:6px;color:var(--cm-muted);font-size:12px;font-weight:600;text-decoration:none}
.scm-cm-back:hover{color:var(--cm-navy)}
.scm-cm-head{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:12px;padding-bottom:14px;border-bottom:1px solid var(--cm-line)}
.scm-cm-kicker{margin:0 0 2px;font-size:11px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:var(--cm-muted)}
.scm-cm-head h1{margin:0;font-size:24px;font-weight:700;letter-spacing:-.01em;color:#0f172a}
.scm-cm-subtitle{margin:4px 0 0;max-width:720px;font-size:13px;color:var(--cm-muted)}
.scm-cm-head-actions{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.scm-cm-btn{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border:1px solid var(--cm-line);border-radius:12px;background:#fff;color:#334155;font-size:12px;font-weight:600;text-decoration:none;cursor:pointer}
.scm-cm-btn .ic{color:var(--cm-muted)}
.scm-cm-btn:hover{background:var(--cm-soft);border-color:#cbd5e1}
.apd-status{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;border-radius:999px;font-size:12px;font-weight:600}
.apd-status.is-on{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
.apd-status.is-off{background:#fff7ed;color:#c2410c;border:1px solid #fed7aa}
.apd-tabs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;padding:6px;border:1px solid var(--cm-line);border-radius:18px;background:#fff}
.apd-tab{display:flex;align-items:center;gap:10px;min-width:0;padding:10px 12px;border:0;border-radius:12px;background:transparent;text-align:left;cursor:pointer;font:inherit}
.apd-tab .ic{width:20px;height:20px;color:var(--cm-muted)}
.apd-tab>span{display:grid;min-width:0}
.apd-tab strong{font-size:13px;font-weight:600;color:#0f172a}
.apd-tab small{overflow:hidden;font-size:11px;color:var(--cm-muted);text-overflow:ellipsis;white-space:nowrap}
.apd-tab:hover{background:var(--cm-soft)}
.apd-tab[aria-selected="true"]{background:var(--cm-navy)}
.apd-tab[aria-selected="true"] strong,.apd-tab[aria-selected="true"] .ic{color:#fff}
.apd-tab[aria-selected="true"] small{color:#cbd5e1}
.apd-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
.apd-view{display:flex;flex-direction:column;gap:18px}
.apd-view[hidden]{display:none}
.apd-card{min-width:0;padding:20px 22px;border:1px solid var(--cm-line);border-radius:18px;background:#fff;box-shadow:0 1px 2px rgba(15,30,54,.04)}
.apd-card h2{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0 0 14px;font-size:15px;font-weight:700;color:#0f172a}
.apd-card h2 .ic{width:30px;height:30px;padding:6px;border-radius:10px;background:#eef2ff;color:var(--cm-navy)}
.apd-card h2 small{font-family:ui-monospace,Consolas,monospace;font-size:11px;font-weight:500;color:var(--cm-muted)}
.scm-cm code{padding:1px 6px;border-radius:6px;background:#f1f5f9;color:#0f1e36;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:11.5px;word-break:break-word}
.apd-facts{display:grid;gap:10px;margin:0}
.apd-facts>div{display:grid;grid-template-columns:90px minmax(0,1fr);align-items:center;gap:10px}
.apd-facts dt{font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--cm-muted)}
.apd-facts dd{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin:0;font-size:13px}
.apd-facts small{color:var(--cm-muted);font-size:11px}
.apd-copy{display:inline-flex;padding:4px;border:1px solid var(--cm-line);border-radius:8px;background:#fff;cursor:pointer}
.apd-copy .ic{width:16px;height:16px;color:var(--cm-muted)}
.apd-copy:hover{background:var(--cm-soft)}
.apd-copy.is-copied .ic{color:#047857}
.apd-note{display:flex;align-items:flex-start;gap:8px;margin:14px 0 0;padding:10px 12px;border-radius:12px;background:var(--cm-soft);font-size:12px;color:#475569}
.apd-note .ic{color:var(--cm-muted)}
.apd-note.is-warn{background:#fff7ed;color:#9a3412}.apd-note.is-warn .ic{color:#c2410c}
.apd-note.is-ok{background:#ecfdf5;color:#065f46}.apd-note.is-ok .ic{color:#047857}
.apd-lead{margin:-6px 0 14px;font-size:13px;color:var(--cm-muted)}
.apd-steps{display:grid;gap:10px;margin:0;padding-left:20px;font-size:13px;color:#334155}
.apd-flow{display:grid;gap:8px;margin:0;padding:0;list-style:none;font-size:13px}
.apd-flow li{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:9px 12px;border:1px solid #f1f5f9;border-radius:12px}
.apd-flow b{color:#0f172a}.apd-flow span{color:var(--cm-muted)}
.apd-table-wrap{overflow-x:auto;border:1px solid var(--cm-line);border-radius:12px}
.apd-table{width:100%;border-collapse:collapse;font-size:12.5px}
.apd-table th{padding:9px 12px;background:var(--cm-soft);border-bottom:1px solid var(--cm-line);text-align:left;font-size:11px;font-weight:600;color:#475569;white-space:nowrap}
.apd-table td{padding:9px 12px;border-bottom:1px solid #f1f5f9;vertical-align:top;color:#334155}
.apd-table tbody tr:last-child td{border-bottom:0}
.apd-table tbody tr:hover td{background:#fafcff}
.apd-table td small{display:block;margin-top:3px;color:var(--cm-muted)}
.apd-pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap}
.apd-pill.get{background:#eef2ff;color:#1e3a8a}.apd-pill.post{background:#ecfdf5;color:#047857}
.apd-pill.is-ok{background:#ecfdf5;color:#047857}.apd-pill.is-bad{background:#fef2f2;color:#b91c1c}.apd-pill.is-wait{background:#f1f5f9;color:#475569}
.apd-changes{display:grid;gap:10px;margin:0;padding:0;list-style:none}
.apd-changes li{padding:10px 12px;border:1px solid #f1f5f9;border-radius:12px;font-size:13px;color:#334155}
.apd-changes b{color:#0f172a}
@media (max-width:960px){.apd-grid,.apd-tabs{grid-template-columns:minmax(0,1fr)}}
</style></head><body>
<main class="scm-cm" data-api-docs>
<a class="scm-cm-back" href="<?= $h(dirname($url,2).'/dashboard') ?>"><?= $icon('back') ?>Resumen ejecutivo</a>
<header class="scm-cm-head">
  <div>
    <p class="scm-cm-kicker">Integraciones</p>
    <h1>Documentación de APIs</h1>
    <p class="scm-cm-subtitle">Cómo se conecta Gestión Financiera con Reportes gerenciales y con el panel inmobiliario: qué consulta, quién la consulta y si cada conexión está configurada. Ninguna clave se muestra aquí.</p>
  </div>
  <div class="scm-cm-head-actions">
    <span class="apd-status <?= $reportesToken?'is-on':'is-off' ?>"><?= $icon($reportesToken?'check':'warning') ?><?= $reportesToken?'Token configurado':'Sin token configurado' ?></span>
    <a class="scm-cm-btn" href="<?= $h($url.'?actualizar=1') ?>"><?= $icon('refresh') ?>Volver a consultar</a>
  </div>
</header>

<div class="apd-grid">
  <article class="apd-card">
    <h2><?= $icon('key') ?>Un solo token</h2>
    <p class="apd-lead">El mismo valor en los cuatro sistemas, mínimo 32 caracteres. Sirve en los dos sentidos.</p>
    <dl class="apd-facts">
      <div><dt>Reportes</dt><dd><code>define('REPORTES_API_TOKEN', '…');</code> <small>config.php</small></dd></div>
      <div><dt>Cartera</dt><dd><code>reportes_token = …</code> <small>db.md · o variable CARTERA_REPORTES_TOKEN</small></dd></div>
      <div><dt>Paneles</dt><dd><code>REPORTES_API_TOKEN=…</code> <small>.env del comercial y del inmobiliario</small></dd></div>
      <div><dt>Métricas</dt><dd><code>METRICS_API_TOKENS=…,TOKEN</code> <small>.env del inmobiliario · y en Negocios › Conexión API</small></dd></div>
    </dl>
    <p class="apd-note"><?= $icon('lock') ?>El token lo entrega Desarrollo TI por un canal privado. No va en la URL ni en páginas públicas.</p>
  </article>
  <article class="apd-card">
    <h2><?= $icon('hub') ?>Cómo se conectan</h2>
    <ul class="apd-flow">
      <li><b>Reportes → Cartera</b><span>metas, resultados e informes de asesores y objetivos</span></li>
      <li><b>Cartera → Reportes</b><span>presupuesto y resultado de cartera para Compensación y el informe financiero</span></li>
      <li><b>Métricas → Cartera</b><span>contratos, aumentos y costos para Negocios (no pasan por Reportes)</span></li>
      <li><b>Reportes → Paneles</b><span>presupuestos y ejecución del comercial y del inmobiliario</span></li>
    </ul>
    <?php if($reportes): ?><p class="apd-note"><?= $icon('lock') ?><?= $h($reportes['convenciones']['autenticacion']??'') ?></p><?php endif ?>
  </article>
</div>

<nav class="apd-tabs" role="tablist" aria-label="APIs">
<?php foreach($tabs as $key=>[$title,$sub,$ic]): ?>
  <button type="button" role="tab" class="apd-tab" data-tab="<?= $key ?>" aria-selected="<?= $key==='reportes'?'true':'false' ?>"><?= $icon($ic) ?><span><strong><?= $h($title) ?></strong><small><?= $h($sub) ?></small></span></button>
<?php endforeach ?>
</nav>

<section class="apd-view" data-panel="reportes" id="reportes">
  <div class="apd-grid">
    <article class="apd-card">
      <h2><?= $icon('link') ?>Acceso</h2>
      <dl class="apd-facts">
        <div><dt>URL</dt><dd><code><?= $h(ReportesApi::URL) ?>?route=…</code><?= $copy(ReportesApi::URL.'?route=','Copiar URL') ?></dd></div>
        <div><dt>Cabecera</dt><dd><code>X-Reportes-Token: &lt;token&gt;</code> <small>y X-Reportes-Cliente: cartera</small></dd></div>
        <div><dt>Token</dt><dd><?= $reportesToken?'Configurado en cartera':'Sin configurar: funciona mientras reportes no exija token' ?></dd></div>
        <div><dt>Docs</dt><dd><a class="scm-cm-btn" href="<?= $h(ReportesApi::DOCS) ?>" target="_blank" rel="noopener"><?= $icon('open') ?>Documentación completa de reportes</a></dd></div>
      </dl>
    </article>
    <article class="apd-card">
      <h2><?= $icon('check') ?>Contrato con reportes</h2>
      <?php if(!$reportes): ?>
        <p class="apd-note is-warn"><?= $icon('warning') ?>Reportes todavía no publica su documentación (api/catalogo) o no respondió. Las consultas de cartera siguen funcionando; solo no se puede verificar el contrato.</p>
      <?php else: ?>
        <dl class="apd-facts">
          <div><dt>Versión</dt><dd>Versión <strong><?= $h($estado['version']??'—') ?></strong> · huella <code><?= $h($estado['huella']??'—') ?></code></dd></div>
          <div><dt>Rutas</dt><dd><?= (int)($estado['total_rutas']??0) ?> en reportes · <?= count(ReportesApi::RUTAS) ?> usa cartera</dd></div>
          <div><dt>Consultado</dt><dd><?= $h($reportes['consultado']??'') ?></dd></div>
        </dl>
        <?php if($problemas): ?>
          <p class="apd-note is-warn"><?= $icon('warning') ?><?= $problemas ?> rutas que usa cartera cambiaron en reportes: revisar antes de que fallen.</p>
        <?php else: ?>
          <p class="apd-note is-ok"><?= $icon('check') ?>Todas las rutas que usa cartera existen con su método.<?= ($estado['al_dia']??true)?'':' Reportes tiene cambios sin registrar en su documentación.' ?></p>
        <?php endif ?>
      <?php endif ?>
    </article>
  </div>
  <article class="apd-card">
    <h2><?= $icon('list') ?>Rutas que consulta cartera</h2>
    <div class="apd-table-wrap"><table class="apd-table">
      <thead><tr><th>Ruta</th><th>Para qué la usa cartera</th><th>Qué devuelve</th><th>Estado</th></tr></thead>
      <tbody>
      <?php foreach(ReportesApi::RUTAS as $route=>$method):$c=$check[$route]??null;$doc=$c['doc']??null;[$txt,$cls]=$c?$etiqueta[$c['estado']]:['Sin verificar','is-wait']; ?>
        <tr><td><span class="apd-pill <?= strtolower($method) ?>"><?= $h($method) ?></span> <code><?= $h($route) ?></code></td>
          <td><?= $h(ReportesApi::USOS[$route]??'') ?></td>
          <td><?= $h($doc['descripcion']??'') ?><?php if(!empty($doc['parametros'])): ?><small>Parámetros: <?= $h(implode(', ',array_column($doc['parametros'],'nombre'))) ?></small><?php endif ?></td>
          <td><span class="apd-pill <?= $cls ?>"><?= $h($txt) ?></span></td></tr>
      <?php endforeach ?>
      </tbody>
    </table></div>
  </article>
  <?php if(!empty($reportes['historial'])): ?>
  <article class="apd-card">
    <h2><?= $icon('history') ?>Historial de cambios de reportes</h2>
    <ul class="apd-changes"><?php foreach(array_slice($reportes['historial'],0,8) as $v): ?><li><b>v<?= $h($v['version']) ?></b> · <?= $h($v['fecha']) ?> · <?= $h($v['resumen']) ?></li><?php endforeach ?></ul>
  </article>
  <?php endif ?>
</section>

<section class="apd-view" data-panel="cartera" id="cartera" hidden>
  <div class="apd-grid">
    <article class="apd-card">
      <h2><?= $icon('link') ?>Acceso</h2>
      <dl class="apd-facts">
        <div><dt>URL</dt><dd><code><?= $h($carteraUrl) ?>?ruta=…</code><?= $copy($carteraUrl.'?ruta=','Copiar URL') ?></dd></div>
        <div><dt>Método</dt><dd><code>GET</code> · solo lectura</dd></div>
        <div><dt>Cabecera</dt><dd><code>X-Reportes-Clave: &lt;token&gt;</code> <small><code>catalogo</code> no la pide</small></dd></div>
        <div><dt>Versión</dt><dd>v<?= $h(Own::VERSION) ?> · huella <code><?= $h(Own::huella()) ?></code></dd></div>
      </dl>
      <p class="apd-note <?= $reportesToken?'is-ok':'is-warn' ?>"><?= $icon($reportesToken?'check':'warning') ?><?= $reportesToken?'Con el token configurado, Reportes lee de aquí Compensación y su informe financiero.':'Sin configurar: reportes lee la base de datos de cartera, como antes.' ?></p>
    </article>
    <article class="apd-card">
      <h2><?= $icon('reportes') ?>Quién la usa</h2>
      <p class="apd-lead">Reportes gerenciales, de servidor a servidor. Si esta API falla o no hay token, reportes lee la base de datos de cartera.</p>
      <ul class="apd-flow">
        <li><b>Compensación</b><span>servicios al arrendatario: facturación, recaudo, saldo de cartera e incumplimientos</span></li>
        <li><b>Informe financiero</b><span>créditos a propietarios, intereses e incumplimiento de contratos</span></li>
      </ul>
    </article>
  </div>
  <article class="apd-card">
    <h2><?= $icon('list') ?>Rutas <small>?ruta=</small></h2>
    <div class="apd-table-wrap"><table class="apd-table">
      <thead><tr><th>Ruta</th><th>Qué devuelve</th><th>Parámetros</th></tr></thead>
      <tbody><?php foreach(Own::RUTAS as $route=>$r): ?>
        <tr><td><span class="apd-pill get">GET</span> <code><?= $h($route) ?></code></td><td><?= $h($r['descripcion']) ?></td>
          <td><?php foreach($r['parametros'] as $p=>$d): ?><code><?= $h($p) ?></code> <?= $h($d) ?><br><?php endforeach ?><?= $r['parametros']?'':'—' ?></td></tr>
      <?php endforeach ?></tbody>
    </table></div>
  </article>
  <article class="apd-card">
    <h2><?= $icon('history') ?>Historial de cambios</h2>
    <ul class="apd-changes"><?php foreach(Own::CAMBIOS as $v): ?><li><b>v<?= $h($v['version']) ?></b> · <?= $h($v['fecha']) ?> · <?= $h($v['resumen']) ?></li><?php endforeach ?></ul>
  </article>
</section>

<section class="apd-view" data-panel="metricas" id="metricas" hidden>
  <div class="apd-grid">
    <article class="apd-card">
      <h2><?= $icon('link') ?>Acceso</h2>
      <dl class="apd-facts">
        <div><dt>URL</dt><dd><code><?= $h(Metrics::URL) ?></code><?= $copy(Metrics::URL,'Copiar URL') ?></dd></div>
        <div><dt>Método</dt><dd><code>GET</code> · el reporte va en <code>reporte=</code></dd></div>
        <div><dt>Cabecera</dt><dd><code>X-Api-Key: &lt;token&gt;</code></dd></div>
        <div><dt>Docs</dt><dd>En el panel inmobiliario: Métricas › Documentación API externas</dd></div>
      </dl>
      <p class="apd-note <?= $metricsToken?'is-ok':'is-warn' ?>"><?= $icon($metricsToken?'check':'warning') ?><?= $metricsToken?'Token configurado en cartera.':'Sin token: Negocios no puede actualizar su historial.' ?></p>
    </article>
    <article class="apd-card">
      <h2><?= $icon('key') ?>Cambiar al token único sin cortar la conexión</h2>
      <ol class="apd-steps">
        <li>Agregar el token a <code>METRICS_API_TOKENS</code> en el <code>.env</code> del panel inmobiliario (lista separada por comas; no quitar los de otras aplicaciones).</li>
        <li>Guardarlo en cartera desde Negocios › Conexión API (o la variable <code>CARTERA_BUSINESS_METRICS_TOKEN</code>).</li>
        <li>Quitar el token anterior de la lista si nadie más lo usa.</li>
      </ol>
    </article>
  </div>
  <article class="apd-card">
    <h2><?= $icon('metricas') ?>Reportes que consulta cartera</h2>
    <p class="apd-lead">Los calcula el panel inmobiliario con sus propios datos (contratos, cartas de aumento y pagos); no pasan por Reportes gerenciales.</p>
    <div class="apd-table-wrap"><table class="apd-table">
      <thead><tr><th>Reporte</th><th>Para qué lo usa cartera</th></tr></thead>
      <tbody><?php foreach(Metrics::REPORTS as $report): ?><tr><td><code>reporte=<?= $h($report) ?></code></td><td><?= $h($metricasUso[$report]??'') ?></td></tr><?php endforeach ?></tbody>
    </table></div>
  </article>
</section>
</main>
<script>
(function(){
  var tabs=document.querySelectorAll('[data-tab]'),panels=document.querySelectorAll('[data-panel]');
  function show(key){
    tabs.forEach(function(t){t.setAttribute('aria-selected',t.dataset.tab===key?'true':'false');});
    panels.forEach(function(p){p.hidden=p.dataset.panel!==key;});
  }
  tabs.forEach(function(t){t.addEventListener('click',function(){show(t.dataset.tab);history.replaceState(null,'','#'+t.dataset.tab);});});
  var hash=location.hash.slice(1);if(document.querySelector('[data-panel="'+hash+'"]'))show(hash);
  document.querySelectorAll('[data-copy]').forEach(function(b){b.addEventListener('click',function(){
    if(!navigator.clipboard)return;navigator.clipboard.writeText(b.dataset.copy).then(function(){b.classList.add('is-copied');setTimeout(function(){b.classList.remove('is-copied');},1500);});
  });});
})();
</script>
</body></html>
