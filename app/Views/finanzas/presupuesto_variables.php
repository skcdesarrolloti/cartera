<?php

declare(strict_types=1);

use App\Support\BudgetWorkspace;

$h = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$base = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
if ($base === '.') $base = '';
$budgetView = in_array($this->request->query('vista'),['resumen','academia','resultado','comparacion'],true) ? $this->request->query('vista') : 'componentes';
$budgetPath = BudgetWorkspace::PATH . ($selectedCategory ? '/' . $selectedCategory : '');
$componentRows=[]; foreach ($matrix['groups'] as $key=>$group) if ($selectedCategory===null || $selectedCategory===$key) foreach ($group['rows'] as $row) if (!$row['parent']) $componentRows[]=$row;
$componentRows=array_values(array_filter($componentRows,static fn($r)=>\App\Services\BudgetReviewService::matches($r,$budgetPrefix,$budgetStatus)));
$accountEditorPath=static fn(string $code,string $fallback):string=>match(true){in_array($code,[\App\Services\SalesCommissionBudgetService::ACCOUNT,\App\Services\SalesCommissionBudgetService::EXTERNAL_ACCOUNT],true)=>\App\Controllers\SalesCommissionBudgetController::PATH,$code===\App\Services\TravelBudgetService::ACCOUNT=>\App\Controllers\TravelBudgetController::PATH,$code===\App\Services\InterestBudgetService::ACCOUNT=>\App\Controllers\InterestBudgetController::PATH,str_starts_with($code,'4')=>\App\Controllers\BillingForecastController::PATH,default=>$fallback};
$link = static fn(string $path, array $extra = []): string => $base . $path . '?' . http_build_query(array_replace($context, $extra), '', '&', PHP_QUERY_RFC3986);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h($title); ?> · Presupuesto y gestión</title>
  <link rel="icon" href="data:,">
  <link rel="stylesheet" href="<?php echo $h(\App\Support\LocalFinancialAssets::url('bootstrap-css')); ?>">
  <style>
    body{background:#eef3f8;color:#143454}.budget-shell{display:grid;grid-template-columns:280px minmax(0,1fr);min-height:100vh}
    .side{background:#214f7b;color:#fff;padding:24px 18px}.brand{font-size:28px;font-weight:800}.menu-section-title{font-size:11px;font-weight:800;letter-spacing:.08em;margin:24px 0 10px}
    .menu-link{display:block;color:#fff;text-decoration:none;padding:9px 10px;margin:3px 0;border-radius:7px;font-size:14px;font-weight:600}.menu-link:hover,.menu-link:focus-visible{background:#ffffff20;color:#fff}.menu-link.config-essential{border-left:4px solid #86d8ca;background:#ffffff20}
    .content{padding:36px;min-width:0;max-width:1400px;width:100%;margin:0 auto}.panel{background:white;border:1px solid #dbe4ed;border-radius:14px;padding:28px;margin-bottom:22px}
    .eyebrow{font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#566c82}.budget-categories{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}
    .category{display:flex;flex-direction:column;gap:16px;color:#143454;text-decoration:none;background:white;border:1px solid #dbe4ed;border-radius:14px;padding:24px}.category:hover,.category:focus-visible{border-color:#1769cf;box-shadow:0 4px 18px #214f7b12}.category h2{font-size:19px;line-height:1.4;margin:0}.category p{color:#566c82;margin:0}.category .category-open{margin-top:auto;color:#1769cf;font-weight:600}
    .empty-state{padding:40px 20px;text-align:center;background:#f7f9fc;border:1px dashed #c1cfdd;border-radius:10px}.context{color:#566c82;font-size:14px}.pause-note{margin-top:24px;padding:18px 22px;border-left:3px solid #8094a9;color:#566c82}
    .account-line summary{cursor:pointer;font-weight:600}.account-fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px}.account-line{border:1px solid #dbe4ed;border-radius:10px;padding:16px;margin-bottom:12px}.account-result{font-size:14px;color:#214f7b}.nav-tabs .nav-link{font-weight:600} [hidden]{display:none!important}.budget-matrix-scroll{overflow:auto;max-height:650px}.budget-matrix{font-size:12px;min-width:1800px;margin:0}.budget-matrix th,.budget-matrix td{padding:12px 10px;white-space:nowrap}.budget-matrix thead th{position:sticky;top:0;background:#eaf1f8;z-index:1}.budget-matrix tfoot{font-weight:700;background:#eaf1f8}.budget-amount{text-align:right;font-variant-numeric:tabular-nums}.budget-account-name{min-width:280px;max-width:360px;white-space:normal!important}.budget-parent>*{background:#f1f5f9!important;font-weight:700}.budget-pending{font-size:11px;color:#8a6200}.budget-partial{color:#8a6200}
    .budget-state{display:inline-block;padding:3px 7px;border-radius:5px;font-size:11px;font-weight:700;white-space:normal}.budget-state-missing{background:#fce1e4;color:#842029}.budget-state-partial{background:#fff0bd;color:#664d03}.budget-state-excluded{background:#e9ecef;color:#495057}.budget-excluded>*{background:#f1f3f5!important;color:#495057}.budget-state-ready{background:#e1efe9;color:#14543d}.budget-matrix .budget-unfunded>th,.budget-matrix .budget-unfunded>.budget-account-name{background:#fce8eb;color:#842029}.budget-matrix .budget-incomplete>th,.budget-matrix .budget-incomplete>.budget-account-name{background:#fff3cd;color:#664d03}.budget-matrix td.budget-cell-missing{background:#fff0f1}.budget-matrix td.budget-cell-partial{background:#fff8e0}
    .budget-result-value{font-size:1.65rem;font-weight:750;line-height:1.25}.budget-result-hero{font-size:2rem;font-weight:750;line-height:1.3}.budget-result-row>th,.budget-result-row>td{font-size:1.18rem!important;font-weight:750;padding-top:14px;padding-bottom:14px}.budget-result-row>td{min-width:170px}.budget-indicator-value{font-size:1.55rem;font-weight:750}.budget-comparison-table td,.budget-comparison-table th{vertical-align:top}.budget-comparison-table .budget-result-value{white-space:nowrap;font-size:1.35rem}.budget-comparison-table th{min-width:200px}.budget-comparison-table td{min-width:160px}
    @media(max-width:1100px){.budget-categories{grid-template-columns:1fr}.content{padding:24px}}@media(max-width:760px){.budget-shell{display:block}.side{padding:16px}.side nav{max-height:260px;overflow:auto}.content{padding:16px}.panel{padding:20px}}
  </style>
</head>
<body>
<div class="budget-shell">
  <aside class="side"><div class="brand">SKC</div><div class="small">Gestión financiera</div><nav aria-label="Menú principal financiero"><?php require dirname(__DIR__) . '/dashboard/partials/legacy_sidebar_menu.php'; ?></nav></aside>
  <main class="content">
    <nav aria-label="Ubicación" class="mb-4"><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?php echo $h($link('/finanzas/presupuesto-gestion')); ?>">Presupuesto y gestión</a></li>
      <?php if ($selectedCategory !== null): ?>
        <li class="breadcrumb-item"><a href="<?php echo $h($link(BudgetWorkspace::PATH)); ?>">Variables del presupuesto</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?php echo $h($title); ?></li>
      <?php else: ?><li class="breadcrumb-item active" aria-current="page">Variables del presupuesto</li><?php endif; ?>
    </ol></nav>
    <header class="panel">
      <div class="eyebrow">Presupuesto y gestión</div>
      <h1 class="h3 mt-2"><?php echo $h($title); ?></h1>
      <p class="mb-3"><?php echo $selectedCategory === null ? 'Define los componentes del presupuesto y consulta sus valores en el resumen de cuentas.' : $h(BudgetWorkspace::CATEGORIES[$selectedCategory]['description']); ?></p>
      <div class="context">Gestión Financiera · Presupuesto <?php echo $budgetYear; ?> · Perfil <?php echo $profile === 'niif' ? 'NIIF' : 'Gerencial'; ?></div>
    </header>
    <?php if($budgetYear===2027): ?><section class="panel"><h2 class="h5">Actualizar dashboards</h2><p>Publica presupuestos aprobados de 2027 en comercial y administrativo. Reemplaza las mismas metas, conserva las comisiones y muestra la última actualización verificada.</p><a class="btn btn-primary" href="<?= $h($link(\App\Controllers\DashboardBudgetSyncController::PATH)) ?>">Actualizar dashboard comercial, administrativo y otros habilitados</a></section><?php endif ?>
    <form method="get" class="panel row g-3 align-items-end">
      <?php foreach ($context as $key=>$value): if ($key==='presupuesto_anio') continue; ?><input type="hidden" name="<?php echo $h($key); ?>" value="<?php echo $h($value); ?>"><?php endforeach; ?>
      <input type="hidden" name="grupo4" value="<?php echo $h($budgetPrefix); ?>"><input type="hidden" name="estado" value="<?php echo $h($budgetStatus); ?>"><input type="hidden" name="vista" value="<?php echo $budgetView; ?>"><?php if ($accountCode!==''): ?><input type="hidden" name="cuenta" value="<?php echo $h($accountCode); ?>"><?php endif; ?>
      <div class="col-sm-4"><label class="form-label" for="budget-year">Año del presupuesto</label><input class="form-control" id="budget-year" name="presupuesto_anio" type="number" min="1900" max="2199" value="<?php echo $budgetYear; ?>" required></div><div class="col-sm-4"><button class="btn btn-outline-primary">Consultar año</button></div>
    </form>
    <nav class="nav nav-tabs mb-4" aria-label="Vistas del presupuesto">
      <a class="nav-link <?php if ($budgetView==='componentes') echo 'active'; ?>" aria-current="<?php echo $budgetView==='componentes'?'page':'false'; ?>" href="<?php echo $h($link($budgetPath,['vista'=>'componentes','cuenta'=>$accountCode,'grupo4'=>$budgetPrefix,'estado'=>$budgetStatus])); ?>">Componentes</a>
      <a class="nav-link <?php if ($budgetView==='resumen') echo 'active'; ?>" aria-current="<?php echo $budgetView==='resumen'?'page':'false'; ?>" href="<?php echo $h($link($budgetPath,['vista'=>'resumen','grupo4'=>$budgetPrefix,'estado'=>$budgetStatus])); ?>">Resumen de cuentas</a>
      <a class="nav-link <?php if ($budgetView==='academia') echo 'active'; ?>" aria-current="<?php echo $budgetView==='academia'?'page':'false'; ?>" href="<?php echo $h($link($budgetPath,['vista'=>'academia','cuenta'=>''])); ?>">Academia de todas las cuentas</a>
      <a class="nav-link <?php if($budgetView==='resultado')echo 'active'; ?>" href="<?php echo $h($link(BudgetWorkspace::PATH,['vista'=>'resultado'])); ?>">Resultado proyectado e indicadores</a>
      <a class="nav-link <?php if($budgetView==='comparacion')echo 'active'; ?>" href="<?php echo $h($link(BudgetWorkspace::PATH,['vista'=>'comparacion','grupo4'=>$budgetPrefix,'estado'=>$budgetStatus])); ?>">Ejecución y pendientes</a>
    </nav>
    <?php if(($selectedCategory===null||$selectedCategory==='ingresos')&&$budgetView==='componentes'): ?><section class="panel"><h2 class="h5">Facturación · 13802001</h2><p>Históricos mensuales, cierre estimado, comparación de pronósticos, estacionalidad y crecimiento del analista.</p><a class="btn btn-primary" href="<?php echo $h($link(\App\Controllers\BillingForecastController::PATH,['base_year'=>$budgetYear-1])); ?>">Abrir históricos y pronósticos de facturación</a></section><?php endif; ?>
    <?php if(($selectedCategory===null||in_array($selectedCategory,['ingresos','financieros'],true))&&$budgetView==='componentes'): ?><section class="panel" id="collection-kpi-entry"><h2 class="h5">Presupuesto de cartera y recaudo</h2><p>Recaudo proyectado desde la 1380 y los históricos. Metas KPI mensuales; cartera y bases por conciliar se identifican en amarillo.</p><a class="btn btn-primary" href="<?= $h($link(\App\Controllers\RoleCollectionBudgetController::PATH,['presupuesto_anio'=>$budgetYear])) ?>">Abrir presupuesto de cartera y recaudo</a></section><?php endif; ?>
    <?php if(($selectedCategory===null||in_array($selectedCategory,['ingresos','costos-gastos'],true))&&$budgetView==='componentes'): ?><section class="panel"><h2 class="h5">Comisiones de venta · asesores y consultores</h2><p>Metas mensuales por asesor, ingresos 41559503, comisiones laborales con sus cargas y consultores externos 51950505.</p><a class="btn btn-primary" href="<?php echo $h($link(\App\Controllers\SalesCommissionBudgetController::PATH)); ?>">Presupuestar comisiones de venta por asesor</a></section><?php endif; ?>
    <?php if(($selectedCategory===null||$selectedCategory==='ingresos')&&$budgetView==='componentes'): ?><section class="panel" id="business-mirror-entry"><h2 class="h5">Negocios · Servicios Inmobiliarios</h2><p>Análisis por funcionario y mes, cánones, derechos y comisiones; históricos, gráficas, pronósticos y metas del analista.</p><?php $businessScope='';$businessCompanyUrl=$link(\App\Controllers\BusinessMovementBudgetController::PATH,['base_year'=>$budgetYear-1,'tab'=>'overview']);$businessAdvisorsUrl=$link(\App\Controllers\BusinessAdvisorAllocationController::PATH,['base_year'=>$budgetYear-1]);require __DIR__.'/partials/negocios_ambitos.php'; ?><a class="btn btn-outline-primary" href="<?php echo $h($link(\App\Controllers\BusinessMirrorController::PATH)); ?>">Abrir espejo de negocios</a></section><?php endif; ?>
    <?php if($selectedCategory==='costos-gastos'&&$budgetView==='componentes'): ?><section class="panel"><h2 class="h5">ICA de Cartagena · 51150505</h2><p>Ingresos propios gravados, ICA, bomberil, avisos y proyección bimestral de autorretención.</p><a class="btn btn-outline-primary" href="<?php echo $h($link(\App\Controllers\CartagenaIcaController::PATH)); ?>">Calcular ICA y RETEICA</a></section><?php endif; ?>
    <?php if(($selectedCategory===null||$selectedCategory==='financieros')&&$budgetView==='componentes'): ?><section class="panel"><h2 class="h5">Intereses · 53052005</h2><p>Créditos vigentes, traslados a propietarios y comparación del nuevo préstamo. P&G y pagos de caja separados.</p><a class="btn btn-primary" href="<?php echo $h($link(\App\Controllers\InterestBudgetController::PATH)); ?>">Abrir presupuesto de intereses</a> <a class="btn btn-outline-primary" href="<?php echo $h($link(\App\Controllers\InterestBudgetController::PATH,['tab'=>'owners'])); ?>">Intereses a propietarios</a></section><?php endif; ?>
    <?php if(in_array($budgetView,['componentes','resumen','comparacion'],true))require __DIR__.'/partials/presupuesto_filtros_grupo.php'; ?>
    <?php if ($budgetView==='componentes'): ?>
      <section class="panel" aria-labelledby="variables-heading"><h2 class="h5" id="variables-heading">Elegir componente a presupuestar</h2>
        <div class="d-flex gap-2 flex-wrap mb-3"><?php foreach (BudgetWorkspace::CATEGORIES as $key=>$category): ?><a class="btn btn-sm <?php echo $selectedCategory===$key?'btn-primary':'btn-outline-primary'; ?>" href="<?php echo $h($link(BudgetWorkspace::PATH.'/'.$key)); ?>"><?php echo $h($category['title']); ?></a><?php endforeach; ?></div>
        <label class="form-label" for="budget-account-filter">Buscar cuenta por código o nombre</label><input id="budget-account-filter" class="form-control mb-2" type="search" placeholder="Ejemplo: junta, arrendamiento, seguros...">
        <label class="form-label" for="budget-account-picker">Cuenta de detalle</label><select id="budget-account-picker" class="form-select"><option value="">Selecciona la cuenta que quieres trabajar</option><?php foreach ($componentRows as $row): ?><option value="<?php echo $h($link($accountEditorPath((string)$row['code'],$budgetPath),['cuenta'=>$row['code'],'base_year'=>$budgetYear-1])); ?>#account-analysis" <?php if ($accountCode===$row['code']) echo 'selected'; ?>><?php echo $h($row['code'].' - '.$row['name']); ?><?php echo isset($incomeForecasts[$row['code']])?' (presupuesto guardado)':(isset($incomeWorkStatus[$row['code']])?' (borrador guardado)':(isset($analyses[$row['code']])?' (análisis guardado)':'')); ?></option><?php endforeach; ?></select>
        <?php if (($accountAnalysis===null && ($selectedCategory===null || $selectedCategory==='costos-gastos')) || ($payrollAccount??false)): ?><a class="btn btn-outline-primary mt-3" href="<?php echo $h($link(BudgetWorkspace::PATH.'/costos-gastos/nomina',['anio'=>$budgetYear,'mes'=>1])); ?>">Abrir nómina de enero <?php echo $budgetYear; ?></a><?php endif; ?>
        <p class="small text-secondary mt-3 mb-0">Cada cuenta conserva su fundamento, conceptos, observaciones y versiones. El resumen reúne sus valores sin repetir las cuentas agrupadoras.</p>
      </section>
      <?php require __DIR__.'/partials/presupuesto_analisis_cuenta.php'; ?>
    <?php elseif ($budgetView==='comparacion'): ?>
      <?php require __DIR__.'/partials/presupuesto_comparacion_anual.php'; ?>
    <?php elseif ($budgetView==='resultado'): ?>
      <?php require __DIR__.'/partials/presupuesto_resultado_proyectado.php'; ?>
    <?php elseif ($budgetView==='academia'): ?>
      <?php require __DIR__.'/partials/presupuesto_academia_catalogo.php'; ?>
    <?php else: ?>
      <?php if($budgetPrefix===''&&$budgetStatus==='todos'): require __DIR__.'/partials/presupuesto_resumen_facturacion.php'; ?>
      <?php require __DIR__.'/partials/presupuesto_resumen_negocios.php'; ?>
      <?php require __DIR__.'/partials/presupuesto_cobertura_nomina.php'; endif; ?>
      <section class="panel"><h2 class="h5"><?php echo $budgetPrefix!==''||$budgetStatus!=='todos'?'Valor de la selección de cuentas':'Valor del presupuesto'; ?> <?php echo $budgetYear; ?></h2><div class="row g-3"><?php foreach ($displayMatrix['groups'] as $key=>$group): if ($selectedCategory!==null && $selectedCategory!==$key) continue; if(!$group['count']&&($budgetPrefix!==''||$budgetStatus!=='todos'))continue; $complete=$group['total']['value']!==null; ?><div class="col-md-4"><strong><?php echo $h(BudgetWorkspace::CATEGORIES[$key]['title']); ?></strong><div class="budget-result-hero mt-2">$ <?php echo number_format($group['total']['known'],2,',','.'); ?></div><div class="small text-secondary"><?php echo $complete?'Total anual calculado':'Valor conocido; faltan cuentas o meses'; ?></div></div><?php endforeach; ?></div></section>
      <?php require __DIR__.'/partials/presupuesto_matriz.php'; ?>
    <?php endif; ?>
    <script>
    (()=>{const filter=document.getElementById('budget-account-filter'),picker=document.getElementById('budget-account-picker'); if(!picker)return;
      filter.addEventListener('input',()=>{const q=filter.value.toLocaleLowerCase('es');for(const option of picker.options)if(option.value)option.hidden=!option.text.toLocaleLowerCase('es').includes(q);});
      picker.addEventListener('change',()=>{if(picker.value)window.location.assign(picker.value);});
    })();
    </script>
    <details class="pause-note"><summary>Planeación anterior conservada</summary><p>El trabajo anterior y sus datos se conservan para adaptarlos a las nuevas variables del presupuesto.</p></details>
  </main>
</div>
</body>
</html>
