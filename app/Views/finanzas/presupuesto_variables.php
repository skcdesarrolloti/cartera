<?php

declare(strict_types=1);

use App\Support\BudgetWorkspace;

$h = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$base = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
if ($base === '.') $base = '';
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
    .budget-matrix-scroll{overflow:auto;max-height:650px}.budget-matrix{font-size:12px;min-width:1800px;margin:0}.budget-matrix th,.budget-matrix td{padding:12px 10px;white-space:nowrap}.budget-matrix thead th{position:sticky;top:0;background:#eaf1f8;z-index:1}.budget-matrix tfoot{font-weight:700;background:#eaf1f8}.budget-amount{text-align:right;font-variant-numeric:tabular-nums}.budget-account-name{min-width:280px;max-width:360px;white-space:normal!important}.budget-parent>*{background:#f1f5f9!important;font-weight:700}.budget-pending{font-size:11px;color:#8a6200}.budget-partial{color:#8a6200}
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
      <div class="eyebrow">Presupuesto y gestión · Primer paso</div>
      <h1 class="h3 mt-2"><?php echo $h($title); ?></h1>
      <p class="mb-3"><?php echo $selectedCategory === null ? 'Comenzamos por definir las variables que alimentarán el presupuesto de la empresa.' : $h(BudgetWorkspace::CATEGORIES[$selectedCategory]['description']); ?></p>
      <div class="context">Gestión Financiera · Presupuesto <?php echo $budgetYear; ?> · Perfil <?php echo $profile === 'niif' ? 'NIIF' : 'Gerencial'; ?></div>
    </header>
    <?php if ($selectedCategory === null): ?>
      <div class="budget-categories">
        <?php foreach (BudgetWorkspace::CATEGORIES as $key => $category): ?>
          <a class="category" href="<?php echo $h($link(BudgetWorkspace::PATH . '/' . $key)); ?>">
            <h2><?php echo $h($category['title']); ?></h2><p><?php echo $h($category['description']); ?></p><span class="category-open">Abrir apartado →</span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <section class="panel" aria-labelledby="variables-heading">
        <h2 class="h5 mb-3" id="variables-heading">Variables del presupuesto</h2>
        <?php if ($selectedCategory === 'costos-gastos'): ?>
          <a class="category" href="<?php echo $h($link(BudgetWorkspace::PATH . '/costos-gastos/nomina', ['anio' => $budgetYear])); ?>"><h3 class="h5">Nómina por mes y año</h3><p>Funcionarios, cargos, salarios, aportes, provisiones y sus cuentas contables.</p><span class="category-open">Configurar nómina <?php echo $budgetYear; ?> →</span></a>
        <?php else: ?>
          <div class="empty-state"><h3 class="h6">Este apartado está listo para comenzar</h3><p class="mb-0">El siguiente paso es definir las variables de <?php echo $selectedCategory === 'ingresos' ? 'ingresos' : 'presupuesto financiero'; ?>, una a una.</p></div>
        <?php endif; ?>
        <a class="btn btn-outline-primary mt-4" href="<?php echo $h($link(BudgetWorkspace::PATH)); ?>">Ver los tres apartados</a>
      </section>
    <?php endif; ?>
    <?php require __DIR__ . '/partials/presupuesto_analisis_cuenta.php'; ?>
    <?php require __DIR__ . '/partials/presupuesto_matriz.php'; ?>
    <p class="pause-note"><strong>Planeación anterior en pausa.</strong> El trabajo realizado y sus datos se conservan para adaptarlos cuando estén definidas las nuevas variables del presupuesto.</p>
  </main>
</div>
</body>
</html>
