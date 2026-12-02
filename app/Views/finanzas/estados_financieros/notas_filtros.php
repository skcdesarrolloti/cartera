<style>
  .notes-query {position:sticky;top:0;z-index:1020;border-top:3px solid #0d6efd;}
  @media(max-width:767px){.notes-query{position:static;}}
</style>
<section class="card shadow-sm mb-3 screen-only notes-query" aria-label="Seleccionar año y trimestre de notas">
  <div class="card-body">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
      <h2 class="h5 mb-0">¿Qué trimestre quieres analizar?</h2>
      <span class="small text-muted"><?php echo $h($selectedAreaName ?? 'Gestión Financiera'); ?></span>
    </div>
    <form method="get" action="<?php echo $h($url('finanzas/estados-financieros')); ?>" class="row g-2 align-items-end" id="notes-query-form">
      <input type="hidden" name="modulo" value="notas">
      <input type="hidden" name="mes_contexto" value="<?php echo (int)$selectedNavigationMonth; ?>">
      <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
      <input type="hidden" name="recaudos_area_id" value="<?php echo (int)($selectedCollectionAreaId ?? $selectedAreaId); ?>">
      <input type="hidden" name="anio_comparar" id="ef-anio-comparar" value="<?php echo (int)$selectedCompareYear; ?>">
      <input type="hidden" name="periodo_vista" value="trimestral">
      <input type="hidden" name="vista" value="<?php echo $h((string)$selectedVisualView); ?>">
      <?php if($isFinancialAnalysisNav): ?><input type="hidden" name="nav" value="analisis"><?php endif; ?>
      <div class="col-md-2">
        <label for="ef-anio" class="form-label">Año</label>
        <select id="ef-anio" name="anio" class="form-select">
          <?php foreach(array_unique(array_merge((array)$availableYears,[(int)$selectedYear]))as$noteYear): ?>
            <option value="<?php echo (int)$noteYear; ?>" <?php echo (int)$noteYear===(int)$selectedYear?'selected':''; ?>><?php echo (int)$noteYear; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-5">
        <label for="notes-quarter" class="form-label">Trimestre / cierre</label>
        <select id="notes-quarter" name="notas_trimestre" class="form-select">
          <?php foreach([1=>'T1 · Marzo — acumulado enero a marzo',2=>'T2 · Junio — acumulado enero a junio',3=>'T3 · Septiembre — acumulado enero a septiembre',4=>'T4 · Diciembre — cierre anual']as$noteQ=>$noteLabel): ?>
            <option value="<?php echo $noteQ; ?>" <?php echo $noteQ===(int)$selectedQuarter?'selected':''; ?>><?php echo $h($noteLabel); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label for="notes-profile" class="form-label">Perfil del informe</label>
        <select id="notes-profile" class="form-select" name="income_profile">
          <option value="niif" <?php echo $selectedIncomeProfile==='niif'?'selected':''; ?>>NIIF · presentación externa</option>
          <option value="gerencial" <?php echo $selectedIncomeProfile==='gerencial'?'selected':''; ?>>Gerencial · socios</option>
        </select>
        <?php require dirname(__DIR__).'/partials/perfil_consulta.php'; ?>
      </div>
      <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Analizar trimestre</button></div>
    </form>
  </div>
</section>
