<?php
declare(strict_types=1);
use App\Controllers\ReportesApiController as Own;
use App\Services\{BusinessMetricsApiService as Metrics,ReportesApi};
$h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$estado=$reportes['estado']??null;
$problemas=count(array_filter($check,static fn($c)=>$c['estado']!=='ok'));
$etiqueta=['ok'=>'Disponible','falta'=>'No existe en reportes','metodo'=>'Método distinto'];
$metricasUso=['contratos'=>'Negocios: espejo y proyección de ocupaciones','crecimiento'=>'Negocios: aumentos de canon','costo_entrega_recibo'=>'Negocios: costo de entrega y recibo'];
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Documentación de APIs · Gestión Financiera</title>
<link rel="stylesheet" href="<?= $h(\App\Support\LocalFinancialAssets::url('bootstrap-css')) ?>">
<style>body{background:#eef3f8;color:#153550}main{max-width:1250px;margin:24px auto;padding:16px}.panel{background:white;border:1px solid #dbe4ed;border-radius:12px;padding:24px;margin-bottom:18px}.pending{background:#fff3cd;padding:12px;border-radius:8px}.ok{background:#def0e5;padding:12px;border-radius:8px}.scroll{overflow:auto}th,td{vertical-align:top}code{color:#0b4f7a}.chip{display:inline-block;font-size:12px;font-weight:600;padding:1px 8px;border-radius:999px;border:1px solid currentColor;white-space:nowrap}.get{color:#1d4ed8}.post{color:#047857}.bad{color:#b91c1c}summary{cursor:pointer}</style>
</head><body><main>
<header class="panel"><a href="<?= $h(dirname($url,2).'/dashboard') ?>">← Resumen ejecutivo</a>
<h1 class="h3 mt-3">Documentación de APIs</h1>
<p class="mb-0">Cartera se conecta con otros sistemas de servidor a servidor. Esta página muestra qué consulta, quién la consulta y si cada conexión está configurada. Ninguna clave se muestra aquí.</p></header>

<section class="panel" id="claves"><h2 class="h5">Claves y tokens</h2>
<div class="scroll"><table class="table"><thead><tr><th>Conexión</th><th>Dónde se configura</th><th>Estado</th></tr></thead><tbody>
<tr><td>Cartera → Reportes gerenciales</td><td>Cartera: <code>reportes_token = …</code> en <code>db.md</code> (o variable <code>CARTERA_REPORTES_TOKEN</code>). Reportes: el mismo valor como <code>cartera=…</code> dentro de <code>REPORTES_API_TOKENS</code> en su <code>config.php</code>. Mínimo 32 caracteres.<?php if($reportes): ?><br><span class="text-muted"><?= $h($reportes['convenciones']['autenticacion']??'') ?></span><?php endif ?></td>
<td class="<?= $reportesToken?'ok':'pending' ?>"><?= $reportesToken?'Configurado en cartera':'Sin configurar: funciona mientras reportes no exija token' ?></td></tr>
<tr><td>Reportes gerenciales → Cartera</td><td>Cartera: <code>reportes_clave = …</code> en <code>db.md</code> del servidor (o variable <code>CARTERA_API_CLAVE</code>). Reportes: <code>define('CARTERA_API_CLAVE', '…')</code> en su <code>config.php</code>. La misma clave en los dos, mínimo 24 caracteres.</td>
<td class="<?= $carteraKey?'ok':'pending' ?>"><?= $carteraKey?'Configurada en cartera':'Sin configurar: reportes lee la base de datos de cartera, como antes' ?></td></tr>
<tr><td>Cartera → Métricas del panel inmobiliario</td><td>Token del panel (<code>METRICS_API_TOKENS</code> en su <code>.env</code>), guardado en cartera desde Negocios › Conexión API o en la variable <code>CARTERA_BUSINESS_METRICS_TOKEN</code>.</td>
<td class="<?= $metricsToken?'ok':'pending' ?>"><?= $metricsToken?'Configurado':'Sin configurar' ?></td></tr>
</tbody></table></div></section>

<section class="panel" id="reportes"><h2 class="h5">1 · API de Reportes gerenciales (cartera la consulta)</h2>
<p>Origen fijo <code><?= $h(ReportesApi::URL) ?></code>. Documentación completa: <a href="<?= $h(ReportesApi::DOCS) ?>" target="_blank" rel="noopener">abrir la documentación de reportes</a>.</p>
<?php if(!$reportes): ?>
<p class="pending">Reportes todavía no publica su documentación (<code>api/catalogo</code>) o no respondió. Las consultas de cartera siguen funcionando; solo no se puede verificar el contrato.</p>
<?php else: ?>
<p class="<?= $problemas||!($estado['al_dia']??true)?'pending':'ok' ?>">Versión <strong><?= $h($estado['version']??'—') ?></strong> · huella <code><?= $h($estado['huella']??'—') ?></code> · <?= (int)($estado['total_rutas']??0) ?> rutas · consultado <?= $h($reportes['consultado']??'') ?>.
<?= $problemas?" $problemas rutas que usa cartera cambiaron: revisar antes de que fallen.":' Todas las rutas que usa cartera existen con su método.' ?>
<?= ($estado['al_dia']??true)?'':' Reportes tiene cambios sin registrar en su documentación.' ?>
<a href="<?= $h($url.'?actualizar=1#reportes') ?>">Volver a consultar</a></p>
<?php endif ?>
<div class="scroll"><table class="table"><thead><tr><th>Ruta</th><th>Para qué la usa cartera</th><th>Qué devuelve</th><th>Estado</th></tr></thead><tbody>
<?php foreach(ReportesApi::RUTAS as $route=>$method):$c=$check[$route]??null;$doc=$c['doc']??null; ?>
<tr><td><span class="chip <?= strtolower($method) ?>"><?= $h($method) ?></span> <code><?= $h($route) ?></code></td><td><?= $h(ReportesApi::USOS[$route]??'') ?></td>
<td class="small"><?= $h($doc['descripcion']??'') ?><?php if(!empty($doc['parametros'])): ?><br><span class="text-muted">Parámetros: <?= $h(implode(', ',array_column($doc['parametros'],'nombre'))) ?></span><?php endif ?></td>
<td class="<?= $c&&$c['estado']!=='ok'?'bad':'' ?>"><?= $c?$h($etiqueta[$c['estado']]):'Sin verificar' ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php if(!empty($reportes['historial'])): ?><details><summary>Historial de cambios de la API de reportes</summary><ul class="mt-2">
<?php foreach(array_slice($reportes['historial'],0,10) as $v): ?><li><strong>v<?= $h($v['version']) ?></strong> · <?= $h($v['fecha']) ?>: <?= $h($v['resumen']) ?></li><?php endforeach ?></ul></details><?php endif ?>
</section>

<section class="panel" id="cartera"><h2 class="h5">2 · API de cartera (Reportes gerenciales la consulta)</h2>
<p>URL <code><?= $h($carteraUrl) ?>?ruta=…</code> · versión <strong><?= $h(Own::VERSION) ?></strong> · huella <code><?= $h(Own::huella()) ?></code>. Solo lectura. Las rutas con datos piden la cabecera <code>X-Reportes-Clave</code>; <code>catalogo</code> es pública.</p>
<p>Reportes la usa para Compensación (servicios al arrendatario) y su informe financiero. Si falla o no hay clave, reportes lee la base de datos de cartera como antes.</p>
<div class="scroll"><table class="table"><thead><tr><th>Ruta</th><th>Qué devuelve</th><th>Parámetros</th></tr></thead><tbody>
<?php foreach(Own::RUTAS as $route=>$r): ?><tr><td><span class="chip get">GET</span> <code><?= $h($route) ?></code></td><td><?= $h($r['descripcion']) ?></td>
<td class="small"><?php foreach($r['parametros'] as $p=>$d): ?><code><?= $h($p) ?></code>: <?= $h($d) ?><br><?php endforeach ?></td></tr><?php endforeach ?>
</tbody></table></div>
<details><summary>Historial de cambios de la API de cartera</summary><ul class="mt-2"><?php foreach(Own::CAMBIOS as $v): ?><li><strong>v<?= $h($v['version']) ?></strong> · <?= $h($v['fecha']) ?>: <?= $h($v['resumen']) ?></li><?php endforeach ?></ul></details>
</section>

<section class="panel" id="metricas"><h2 class="h5">3 · API de Métricas del panel inmobiliario (cartera la consulta)</h2>
<p>URL <code><?= $h(Metrics::URL) ?></code> · token en la cabecera <code>X-Api-Key</code>. Su documentación está dentro del panel inmobiliario: Métricas › Documentación API externas.</p>
<p>Estas cifras las calcula el panel inmobiliario con sus propios datos (contratos, cartas de aumento y pagos); no vienen de Reportes gerenciales.</p>
<div class="scroll"><table class="table"><thead><tr><th>Reporte</th><th>Para qué lo usa cartera</th></tr></thead><tbody>
<?php foreach(Metrics::REPORTS as $report): ?><tr><td><code>?reporte=<?= $h($report) ?></code></td><td><?= $h($metricasUso[$report]??'') ?></td></tr><?php endforeach ?>
</tbody></table></div></section>

<section class="panel"><h2 class="h5">Si una API cambia</h2>
<ul class="mb-0"><li>Reportes genera su documentación del código y la versiona; si quita o cambia una ruta que usa cartera, su prueba falla y esta página la marca en rojo.</li>
<li>En el servidor de cartera, <code>php tools/verificar_api_reportes.php</code> revisa el contrato completo.</li>
<li>Detalle técnico: <code>docs/api-reportes.md</code>.</li></ul></section>
</main></body></html>
