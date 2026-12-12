<section class="panel" role="tabpanel" id="pane-statistics" aria-labelledby="tab-statistics" <?php if($tab!=='statistics')echo 'hidden'; ?> data-year="<?php echo $year; ?>" data-endpoint="<?php echo $h($base.\App\Controllers\BusinessMirrorController::PATH.'?'.http_build_query($context)); ?>">
  <h2 class="h4">Analizar negocios para presupuestar <?php echo $year+1; ?></h2>
  <p>Información real de <?php echo $year; ?>, consultada en Servicios Inmobiliarios: negocios por funcionario y mes, canon promedio, porcentajes, derechos y comisiones.</p>
  <?php if($readOnly): ?><p class="alert alert-info">Estas estadísticas consultan el origen actual. Los históricos, metas y observaciones de la versión guardada se conservan en sus respectivas pestañas.</p><?php endif; ?>
  <div class="d-flex gap-3 align-items-end flex-wrap mb-3"><div><label class="form-label" for="statistics-month">Mes del año base</label><select id="statistics-month" class="form-select"><option value="">Todo el año hasta el corte disponible</option><?php foreach($months as$m=>$label): ?><option value="<?php echo $m; ?>"><?php echo $h($label); ?></option><?php endforeach; ?></select></div><button type="button" id="statistics-load" class="btn btn-primary" <?php if(!$configured)echo 'disabled'; ?>>Actualizar</button></div>
  <p id="statistics-status" role="status"><?php echo $configured?'Consulta del año base: pendiente de actualizar.':'Configura la conexión API en el espejo para consultar la fuente.'; ?></p>
  <p class="small muted" id="statistics-updated" aria-live="polite">Última actualización exitosa: pendiente de consulta.</p>
  <p class="small muted" id="statistics-period"></p>
  <p id="statistics-warning" class="alert alert-warning" hidden></p>
  <div id="statistics-results" hidden><div id="statistics-summary" class="kpis statistics-kpis mb-4"></div>
    <?php $statisticsAcademyAttributes='href="#pane-academy" data-open="academy"'; require __DIR__.'/negocios_estadisticas_tablas.php'; unset($statisticsAcademyAttributes); ?>
  </div>
  <div class="d-flex flex-wrap gap-2 mt-3"><a href="#pane-history" data-open="history" class="btn btn-outline-primary">Continuar con históricos</a><?php if($calculation): ?><a href="#pane-forecast" data-open="forecast" class="btn btn-outline-primary">Comparar pronósticos y definir la meta</a><?php endif; ?><a href="#pane-academy" data-open="academy">Academia y fórmulas</a></div>
  <p class="small muted mt-3 mb-0">Consulta actual del origen, separada del histórico y del plan comercial guardados. Para incorporar cambios a los pronósticos, actualiza y guarda históricos; después revisa la propuesta antes de guardar el plan. No se suma este análisis al presupuesto de ingresos.</p>
</section>
