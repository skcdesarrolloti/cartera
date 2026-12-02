<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h($title); ?></title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
</head>

<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h4 m-0"><?php echo $h($title); ?></h1>
      <a class="btn btn-outline-secondary btn-sm" href="/finanzas/dashboard">Volver al dashboard</a>
    </div>
    <div class="card shadow-sm">
      <div class="card-body">
        <p class="mb-2"><?php echo $h($message); ?></p>
        <?php if (!empty($actions) && is_array($actions)): ?>
          <div class="d-flex flex-wrap gap-2 mt-3">
            <?php foreach ($actions as $action): ?>
              <?php $href = (string)($action['href'] ?? '#'); ?>
              <?php $label = (string)($action['label'] ?? 'Abrir'); ?>
              <a class="btn btn-primary btn-sm" href="<?php echo $h($href); ?>"><?php echo $h($label); ?></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</body>

</html>