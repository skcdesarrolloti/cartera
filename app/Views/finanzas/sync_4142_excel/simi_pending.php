<?php
declare(strict_types=1);
$h=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$money=static fn($v):string=>$v===null?'Sin dato':'$'.number_format((float)$v,2,',','.');
$context=$this->request->allQuery();unset($context['simi_id'],$context['simi_saved'],$context['legacy_upload']);$context['simi_pending']='1';
$back=$context;unset($back['simi_pending']);$back['legacy_upload']='1';
$fileLabel=$saved['archivo']??$pending['file']??'';
$isPyg=($draft['kind']??'balance')==='pyg';
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Originales SIMI · Balance, P&amp;G y conciliación</title>
<link href="<?php echo $h(\App\Support\LocalFinancialAssets::url('bootstrap-css')); ?>" rel="stylesheet">
<style>.simi-scroll{max-height:540px;overflow:auto}.simi-scroll thead{position:sticky;top:0;background:#fff;z-index:1}.simi-card{border-left:4px solid #234a6d}.simi-num{white-space:nowrap;text-align:right}</style>
</head><body class="bg-light"><main class="container py-4">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><div class="text-primary small">Gestión Financiera · una ruta de recepción</div><h1 class="h4 mb-0">Originales SIMI · Balance y P&amp;G</h1></div><a class="btn btn-outline-secondary btn-sm" href="?<?php echo $h(http_build_query($back)); ?>">Carga anterior · opciones avanzadas</a></div>
<?php foreach($errors as$error): ?><div class="alert alert-danger" role="alert"><?php echo $h($error); ?></div><?php endforeach; ?>
<?php if($message!==''): ?><div class="alert alert-success" role="status"><?php echo $h($message); ?></div><?php endif; ?>
<div class="alert alert-info small"><strong>Una ruta: recibir, revisar y aplicar originales SIMI.</strong> Guardar una recepción conserva el archivo aparte. Para actualizar informes y gráficas usa «Aplicar originales a informes» después del cruce y los criterios. No se crean partidas para eliminar diferencias.</div>
<?php require __DIR__.'/simi_reconciliation.php'; ?>
<?php require __DIR__.'/simi_equity_review.php'; ?>
<?php require __DIR__.'/simi_application.php'; ?>
<div class="card shadow-sm mb-3"><div class="card-body">
<h2 class="h5">1. Adjuntar el original</h2>
<form method="post" enctype="multipart/form-data" action="?<?php echo $h(http_build_query($context)); ?>" class="row g-3">
<input type="hidden" name="action" value="simi_preview"><input type="hidden" name="simi_pending" value="1"><input type="hidden" name="simi_csrf" value="<?php echo $h($csrf); ?>">
<div class="col-md-4"><label class="form-label" for="simi-kind-upload">Qué archivo vas a recibir</label><select id="simi-kind-upload" name="simi_kind" class="form-select"><option value="balance" <?php echo $selectedKind==='balance'?'selected':''; ?>>Balance original SIMI</option><option value="pyg" <?php echo $selectedKind==='pyg'?'selected':''; ?>>P&amp;G · saldos por mes SIMI</option></select></div>
<div class="col-md-8"><label class="form-label" for="simi-file">Original SIMI · XLS o XLSX, máximo 4 MB</label><input class="form-control" type="file" id="simi-file" name="simi_file" accept=".xls,.xlsx" required><div class="form-text">Un archivo por recepción. Solo se reciben los meses presentes: el nombre del archivo no crea noviembre ni diciembre. Los balances pueden venir en archivos de dos meses.</div></div>
<div class="col-md-5"><label class="form-label" for="simi-sheet">Hoja (solo si el archivo tiene varias)</label><input class="form-control" id="simi-sheet" name="simi_sheet" value="<?php echo $h($sheet); ?>" maxlength="150" placeholder="Vacío si tiene una sola hoja"></div>
<div class="col-12" id="simi-pyg-options"><div class="row g-3 border rounded p-2 bg-light">
<div class="col-md-3"><label for="simi-pyg-year" class="form-label">Año del P&amp;G</label><input type="number" min="2000" max="2100" id="simi-pyg-year" name="pyg_year" class="form-control" value="<?php echo (int)$pygYear; ?>"><div class="form-text">Confírmalo si el encabezado solo dice Enero, Febrero…</div></div>
<div class="col-md-4"><label for="simi-pyg-mode" class="form-label">Qué representa cada columna</label><select id="simi-pyg-mode" name="pyg_mode" class="form-select"><option value="monthly" <?php echo $pygMode==='monthly'?'selected':''; ?>>Movimiento de cada mes</option><option value="accumulated" <?php echo $pygMode==='accumulated'?'selected':''; ?>>Acumulado enero–mes</option></select><div class="form-text">Si ya es acumulado, no se vuelven a sumar las columnas.</div></div>
<div class="col-md-5"><label for="simi-pyg-signs" class="form-label">Signos de los saldos exportados</label><select id="simi-pyg-signs" name="pyg_signs" class="form-select"><option value="natural" <?php echo $pygSigns==='natural'?'selected':''; ?>>Ingresos y gastos positivos; reversos con su signo</option><option value="accounting" <?php echo $pygSigns==='accounting'?'selected':''; ?>>Ingresos acreedores negativos; gastos positivos</option></select><div class="form-text">El archivo revisado de 2026 usa movimientos mensuales y la primera convención.</div></div>
</div></div>
<div class="col-12"><button class="btn btn-primary" type="submit">Ver cuentas y meses · sin guardar</button></div>
</form></div></div>
<?php if($draft!==null): ?>
<div class="card shadow-sm mb-3 simi-card"><div class="card-body">
<h2 class="h5">2. Revisar <?php echo $h($fileLabel); ?></h2>
<div class="d-flex flex-wrap gap-2 mb-3"><span class="badge bg-warning text-dark"><?php echo $isPyg?'P&G pendiente de cruzar con balance':'Balance pendiente de conciliar con P&G'; ?></span><span class="badge bg-secondary">Hoja: <?php echo $h($draft['sheet']); ?></span><span class="badge bg-secondary"><?php echo count($draft['accounts']); ?> cuentas, incluidos padres</span>
<?php if($saved!==null): ?><span class="badge bg-success">Recepción #<?php echo (int)$saved['id']; ?> guardada</span><?php else: ?><span class="badge bg-secondary">Vista previa · aún no guardada</span><?php endif; ?></div>
<?php if(!$isPyg): ?>
<div class="table-responsive"><table class="table table-sm small align-middle"><thead><tr><th>Mes de cierre</th><th class="simi-num">Activo</th><th class="simi-num">Pasivo</th><th class="simi-num">Patrimonio original</th><th class="simi-num">A − P − patrimonio</th><th>Control del original</th></tr></thead><tbody>
<?php foreach($draft['periods'] as$key=>$cut): ?><tr><th><?php echo $h($key); ?></th><td class="simi-num"><?php echo $money($cut['assets']); ?></td><td class="simi-num"><?php echo $money($cut['liabilities']); ?></td><td class="simi-num"><?php echo $money($cut['equity']); ?></td><td class="simi-num fw-semibold"><?php echo $money($cut['difference']); ?></td><td><?php echo (int)$cut['details']; ?> detalles; <?php echo (int)$cut['missing']; ?> saldos vacíos.<?php if($cut['parent_differences']!==[]): ?> <strong class="text-danger">Difiere del encabezado en clases <?php echo $h(implode(', ',array_keys($cut['parent_differences']))); ?>.</strong><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<p class="small mb-2">Totales calculados solo con los detalles presentes en este original. No se suman cuentas padre ni códigos que existan únicamente en cargas anteriores. Los vacíos siguen pendientes y pueden hacer incompleto el total.</p>
<div class="alert alert-warning small mb-0"><strong>La diferencia no es una utilidad calculada.</strong> Se contrastará con el P&amp;G acumulado del mismo corte y con los resultados que ya contenga el patrimonio. La 36050501 se conserva tal como aparece; no se suma, sustituye ni traslada automáticamente.</div>
<?php else: ?>
<p class="small">Año <?php echo (int)$draft['year']; ?> · columnas <?php echo $draft['mode']==='monthly'?'mensuales':'acumuladas enero–mes'; ?> · signos <?php echo $draft['signs']==='natural'?'ingresos y gastos positivos, respetando reversos':'ingresos acreedores negativos y gastos positivos'; ?>. Se calcula desde las cuentas, no desde las filas de resumen del Excel.</p>
<div class="table-responsive"><table class="table table-sm small"><thead><tr><th>Mes</th><th class="simi-num">Ingresos</th><th class="simi-num">Gastos y costos</th><th class="simi-num">Resultado de la columna</th><th>Control</th></tr></thead><tbody>
<?php foreach($draft['periods']as$key=>$cut): ?><tr><th><?php echo $h($key); ?></th><td class="simi-num"><?php echo $money($cut['income']); ?></td><td class="simi-num"><?php echo $money($cut['expense']); ?></td><td class="simi-num"><?php echo $money($cut['earnings']); ?></td><td><?php echo (int)$cut['missing']; ?> vacíos. <?php echo !empty($cut['review_class7'])?'Revisar clase 7 para no duplicar costos.':''; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<p class="small mb-0">Fórmula con signos naturales: ingresos clase 4 − gastos clase 5 − costos clase 6/7. La clase 7 con valores requiere revisión antes de declarar coincidencia. Los vacíos y meses ausentes no se completan.</p>
<?php if(!empty($draft['ignored_rows'])): ?><details class="small mt-2"><summary><?php echo count($draft['ignored_rows']); ?> filas sin cuenta fuera del cálculo</summary><p class="mb-0"><?php foreach($draft['ignored_rows']as$ignored)echo $h('Fila '.$ignored['row'].': '.$ignored['label']).'<br>'; ?>Los resúmenes, patrimonio e indicadores del pie no se suman otra vez como ingresos o gastos.</p></details><?php endif; ?>
<?php endif; ?>
<?php if($canSave): ?>
<form method="post" action="?<?php echo $h(http_build_query($context)); ?>" class="mt-3">
<input type="hidden" name="action" value="simi_save_pending"><input type="hidden" name="simi_pending" value="1"><input type="hidden" name="simi_csrf" value="<?php echo $h($csrf); ?>"><input type="hidden" name="simi_token" value="<?php echo $h($pending['token']); ?>">
<button type="submit" class="btn btn-success">Guardar recepción pendiente · conservar original</button><div class="form-text">Guarda este archivo y sus meses en un registro separado. No reemplaza los datos actuales ni aprueba el balance. La vista previa vence en 30 minutos.</div>
</form>
<?php elseif($saved!==null): ?><p class="small text-muted mt-3 mb-0">Original conservado con huella SHA-256: <?php echo $h($saved['sha256']); ?>. La comparación de abajo consulta los datos actuales al abrir esta recepción.</p><?php endif; ?>
</div></div>
<details class="card shadow-sm mb-3" open><summary class="card-header fw-semibold">Vista previa por cuenta y mes</summary><div class="card-body">
<div class="row g-3 mb-3"><div class="col-md-3"><label for="simi-period" class="form-label">Mes</label><select id="simi-period" class="form-select"><option value="">Todos los meses</option><?php foreach($draft['periods'] as$key=>$cut): ?><option><?php echo $h($key); ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label for="simi-search" class="form-label">Cuenta o descripción</label><input id="simi-search" class="form-control" placeholder="Ej. 11 o 36050501"></div>
<div class="col-md-3"><label for="simi-kind" class="form-label">Tipo</label><select id="simi-kind" class="form-select"><option value="Detalle">Detalles del original</option><option value="">Todas</option><option value="Padre">Padres · no suman</option><option value="Fuera del original">Solo en datos actuales</option></select></div>
<div class="col-md-3"><label for="simi-state" class="form-label">Comparación</label><select id="simi-state" class="form-select"><option value="">Todas</option><?php foreach(['Valor distinto','Coincide','Sin dato en original','Sin dato actual','Solo en actual'] as$state): ?><option><?php echo $h($state); ?></option><?php endforeach; ?></select></div></div>
<p class="small" id="simi-count" role="status"></p>
<div class="simi-scroll"><table class="table table-sm small align-middle"><thead><tr><th>Mes</th><th>Cuenta</th><th>Descripción</th><th>Tipo</th><th class="simi-num">Original SIMI</th><th class="simi-num">Guardado actualmente</th><th class="simi-num">Original − actual</th><th>Estado</th></tr></thead><tbody id="simi-rows">
<?php foreach($comparison as$row): ?><tr data-period="<?php echo $h($row['period']); ?>" data-kind="<?php echo $h($row['kind']); ?>" data-state="<?php echo $h($row['state']); ?>"><td><?php echo $h($row['period']); ?></td><td><?php echo $h($row['code']); ?></td><td><?php echo $h($row['name']); ?></td><td><?php echo $h($row['kind']); ?></td><td class="simi-num"><?php echo $money($row['value']); ?></td><td class="simi-num"><?php echo $money($row['before']); ?></td><td class="simi-num <?php echo $row['delta']!==null&&abs($row['delta'])>0.01?'text-danger fw-semibold':''; ?>"><?php echo $money($row['delta']); ?></td><td><?php echo $h($row['state']); ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<p class="small text-muted mt-2 mb-0">Filtrar no guarda. Los padres son controles informativos. «Solo en actual» no equivale automáticamente a duplicidad: requiere revisar su origen. Si el mes está vacío en el original, no se sustituye por cero.</p>
</div></details>
<?php endif; ?>
<details class="card shadow-sm mb-3" <?php echo $draft===null?'open':''; ?>><summary class="card-header fw-semibold">Recepciones guardadas · pendientes de conciliar</summary><div class="card-body">
<?php if($history===[]): ?><p class="mb-0">Todavía no hay recepciones guardadas. Adjunta un original, revisa y pulsa Guardar recepción pendiente.</p><?php else: ?><div class="table-responsive"><table class="table table-sm small"><thead><tr><th>#</th><th>Archivo</th><th>Meses recibidos</th><th>Estado</th><th>Consultar</th></tr></thead><tbody>
<?php foreach($history as$item): ?><tr><td><?php echo (int)$item['id']; ?></td><td><?php echo ($item['tipo']??'balance')==='pyg'?'P&G · ':'Balance · '; ?><?php echo $h($item['archivo']); ?></td><td><?php echo $h($item['periodos']); ?></td><td><?php echo $h($item['estado']); ?></td><td><a href="?<?php echo $h(http_build_query(array_merge($context,['simi_id'=>(int)$item['id']]))); ?>">Abrir recepción</a></td></tr><?php endforeach; ?></tbody></table></div><p class="small mb-0">Últimas 100 recepciones. El mismo original, hoja y criterio de lectura no se guardan dos veces. Ninguna recepción se incorpora automáticamente a los informes.</p><?php endif; ?>
</div></details>
</main>
<script>
document.addEventListener('DOMContentLoaded',function(){
const uploadKind=document.getElementById('simi-kind-upload'),pygOptions=document.getElementById('simi-pyg-options');
function showPyg(){pygOptions.hidden=uploadKind.value!=='pyg';}uploadKind.addEventListener('change',showPyg);showPyg();
const body=document.getElementById('simi-rows');if(!body)return;
const controls=['period','search','kind','state'].map(k=>document.getElementById('simi-'+k));
function filter(){const [period,search,kind,state]=controls.map(e=>e.value.trim().toLowerCase());let visible=0;
Array.from(body.rows).forEach(row=>{const show=(!period||row.dataset.period.toLowerCase()===period)&&(!kind||row.dataset.kind.toLowerCase()===kind)&&(!state||row.dataset.state.toLowerCase()===state)&&(!search||(row.cells[1].textContent+' '+row.cells[2].textContent).toLowerCase().includes(search));row.hidden=!show;if(show)visible++;});
document.getElementById('simi-count').textContent=visible+' filas visibles de '+body.rows.length+'. Se revisa el original; no se actualizan saldos.';}
controls.forEach(el=>el.addEventListener('input',filter));filter();
});
</script></body></html>
