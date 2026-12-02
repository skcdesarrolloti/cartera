<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');

$policy = isset($policy) && is_array($policy) ? $policy : [];
$defaultProfile = (string)($policy['default_profile'] ?? 'gerencial');
if (!in_array($defaultProfile, ['niif', 'gerencial'], true)) {
  $defaultProfile = 'gerencial';
}
$selectedProfile = (string)($policy['selected_profile'] ?? $defaultProfile);
$isLocked = !empty($policy['is_locked']);
$updatedBy = trim((string)($policy['updated_by'] ?? ''));
$updatedAt = trim((string)($policy['updated_at'] ?? ''));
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
      <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&modulo=balance">Balance</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/estados-financieros')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&modulo=resultado">Estado de resultados</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/indicadores')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&view=panel">Indicadores</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/config/cuentas-perfil')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>">Matriz cuentas</a>
      </div>
    </div>
    <div class="mb-3">
      <a class="btn btn-primary btn-sm" href="<?php echo $h($url('finanzas/config/cuentas-perfil')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>">Abrir matriz unica de cuentas</a>
    </div>

    <?php foreach ((array)$messages as $message): ?>
      <div class="alert alert-success"><?php echo $h((string)$message); ?></div>
    <?php endforeach; ?>
    <?php foreach ((array)$errors as $error): ?>
      <div class="alert alert-danger"><?php echo $h((string)$error); ?></div>
    <?php endforeach; ?>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
          <div class="col-md-5">
            <label class="form-label">Area</label>
            <select class="form-select" name="area_id" required>
              <?php foreach ($areas as $area): ?>
                <?php $areaId = (int)($area['id'] ?? 0); ?>
                <option value="<?php echo $areaId; ?>" <?php echo $areaId === (int)$selectedAreaId ? 'selected' : ''; ?>>
                  <?php echo $h((string)($area['nombre'] ?? '')); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Anio referencia</label>
            <input class="form-control" type="number" min="1900" max="3000" name="anio" value="<?php echo (int)$selectedYear; ?>">
            <div class="form-text">
              El anio es solo de referencia visual para navegar reportes.
            </div>
          </div>
          <div class="col-md-2">
            <button class="btn btn-outline-primary w-100">Cargar</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6 mb-2">Politica de perfil financiero por area</h2>
        <div class="small text-muted mb-3">
          Esta configuracion gobierna los reportes de <strong>Indicadores</strong> y <strong>Estados Financieros (Balance y Resultado)</strong>.
          Si activas bloqueo estricto, nadie podra cambiar el perfil desde esas pantallas.
          La politica se guarda por <strong>area</strong> y aplica a todos los anios de esa area.
        </div>

        <form method="post" class="row g-3">
          <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
          <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">

          <div class="col-md-6">
            <label class="form-label d-block">Perfil por defecto</label>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="default_profile" id="profile_gerencial" value="gerencial" <?php echo $defaultProfile === 'gerencial' ? 'checked' : ''; ?>>
              <label class="form-check-label" for="profile_gerencial">Gerencial</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="default_profile" id="profile_niif" value="niif" <?php echo $defaultProfile === 'niif' ? 'checked' : ''; ?>>
              <label class="form-check-label" for="profile_niif">NIIF</label>
            </div>
          </div>

          <div class="col-md-6">
            <label class="form-label d-block">Control de riesgo operativo</label>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="lock_profile" name="lock_profile" value="1" <?php echo $isLocked ? 'checked' : ''; ?>>
              <label class="form-check-label" for="lock_profile">
                Bloquear cambio de perfil en las pantallas operativas
              </label>
            </div>
            <div class="form-text">
              Recomendado para evitar errores de lectura entre Gerencial y NIIF.
            </div>
          </div>

          <div class="col-12 d-flex justify-content-end">
            <button class="btn btn-primary">Guardar configuracion</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h6 mb-2">Estado actual</h2>
        <div class="small">
          Perfil activo: <strong><?php echo $h($selectedProfile === 'gerencial' ? 'Gerencial' : 'NIIF'); ?></strong><br>
          Bloqueo estricto: <strong><?php echo $isLocked ? 'Activo' : 'Inactivo'; ?></strong><br>
          Alcance: <strong>todo el historial del area (no por anio)</strong><br>
          Ultima actualizacion: <strong><?php echo $h($updatedAt !== '' ? $updatedAt : 'N/A'); ?></strong>
          <?php if ($updatedBy !== ''): ?>
            <span class="text-muted">(por <?php echo $h($updatedBy); ?>)</span>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>
</body>
</html>
