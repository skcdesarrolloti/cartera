<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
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
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($url('finanzas/recaudos/prestamos-propietarios')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>">Analisis: Prestamos a Propietarios</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h(\App\Navigation\DashboardNavigationContext::href($url('finanzas/dashboard'), $_GET, isset($selectedYear) ? (int)$selectedYear : null, isset($selectedMonth) ? (int)$selectedMonth : null, isset($selectedAreaId) ? (int)$selectedAreaId : null)); ?>">Dashboard</a>
      </div>
    </div>

    <?php foreach ((array)$messages as $message): ?>
      <div class="alert alert-success"><?php echo $h((string)$message); ?></div>
    <?php endforeach; ?>
    <?php foreach ((array)$errors as $error): ?>
      <div class="alert alert-danger" role="alert" style="white-space:pre-wrap"><?php echo $h((string)$error); ?></div>
    <?php endforeach; ?>

    <div class="alert alert-info mb-3"><strong>Área de trabajo: <?php echo $h((string)($areas[0]['nombre'] ?? 'Gestión Financiera')); ?></strong>. El destino es fijo; un área escrita en el archivo no cambia esta gestión.</div>
    <div class="alert alert-warning mb-3"><strong>Validación obligatoria de recaudos:</strong> Primera fecha + Segunda fecha + Tercera fecha + Cuarta fecha debe ser igual a Recaudos Totales, <strong>al centavo</strong>, por año, mes y funcionario (consolidado por separado). Se comprueban tanto <strong>resultado real como presupuesto</strong>. Si hay una diferencia, faltan indicadores o hay duplicados de recaudo, se rechaza todo el archivo: no se guarda parcialmente ni se elimina el año anterior. El mensaje indica período, total, suma y diferencia.<br>Para corregir una sola fecha se compara con los demás importes ya guardados. Si marcas «Reemplazar los años», los cinco indicadores deben venir completos en el archivo para cada período de recaudo incluido. Los reales vacíos no se importan; los ceros deben ser explícitos. Esta validación no corrige históricos ni cambia el presupuesto calculado.</div>
    <div class="alert alert-info mb-3">
      <strong>Flujo recomendado:</strong>
      1) Sube primero los anios anteriores en Excel.
      2) Cuando termines historicos, continua con la carga mes a mes.
    </div>
    <div class="alert alert-secondary mb-3">
      Para reportar <strong>Prestamos a Propietarios</strong>, usa en la columna <strong>indicador</strong> nombres como:
      <code>Prestamos a Propietarios</code> o <code>Creditos a Propietarios</code>.
      Esta carga se visualiza en <strong>ANALISIS DE OTROS INDICADORES &gt; Prestamos a Propietarios</strong>.
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <form method="post" enctype="multipart/form-data" class="row g-3">
          <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
          <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
          <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
          <div class="col-md-8">
            <label class="form-label">Archivo de otros indicadores (Excel)</label>
            <input class="form-control" type="file" name="archivo" accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" required>
            <div class="form-text">Columnas obligatorias: anio, mes, indicador, presupuesto, resultado. Presupuesto se carga para todos los indicadores. Tambien reconoce alias (presupuesto_mes, presupuesto_mensual, ppto) y campos opcionales: area_id, funcionario_id, unidad, peso, observaciones. Solo Excel (.xlsx o .xls).</div>
          </div>
          <div class="col-md-8">
            <div class="form-check mt-1">
              <input class="form-check-input" type="checkbox" value="1" id="replace_years" name="replace_years" <?php echo !empty($replaceYearsMode) ? 'checked' : ''; ?>>
              <label class="form-check-label" for="replace_years">Reemplazar los anios detectados del archivo para el area seleccionada</label>
            </div>
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Subir</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6">Plantillas de Gestión Financiera</h2><p>La plantilla mensual trae el año y mes consultados, con importes vacíos para diligenciar. Un resultado vacío no se importa; escribe 0 solo cuando confirmes que el valor real es cero. La plantilla histórica conserva los datos y años 2022–2025. El área de todas las filas es Gestión Financiera.</p>
        <p>Después de una carga válida, <a href="<?php echo $h($url(\App\Controllers\RoleCollectionBudgetController::PATH)); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&presupuesto_anio=<?php echo (int)$selectedYear+1; ?>">abrir el calculador de recaudo y KPI de <?php echo (int)$selectedYear+1; ?></a> para revisar la estadística actualizada y guardar una nueva versión. La carga no reemplaza automáticamente el presupuesto guardado ni modifica compensación.</p>
        <div class="d-flex flex-wrap gap-2">
          <a class="btn btn-outline-success btn-sm" href="<?php echo $h($url('finanzas/subidas/otros-indicadores-mensual')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&download_template=anual_excel">Plantilla histórica Gestión Financiera</a>
          <a class="btn btn-outline-primary btn-sm" href="<?php echo $h($url('finanzas/subidas/otros-indicadores-mensual')); ?>?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&mes=<?php echo (int)$selectedMonth; ?>&download_template=mensual_excel">Plantilla mensual Gestión Financiera</a>
        </div>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h6">Anios cargados en otros indicadores</h2>
        <div class="d-flex flex-wrap gap-2">
          <?php foreach ($availableYears as $year): ?>
            <span class="badge text-bg-light border"><?php echo (int)$year; ?></span>
          <?php endforeach; ?>
          <?php if ($availableYears === []): ?>
            <span class="text-muted">No hay anios cargados todavia.</span>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>
</body>

</html>
