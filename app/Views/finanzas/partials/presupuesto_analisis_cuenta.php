<?php
declare(strict_types=1);
use App\Support\BudgetWorkspace;
if ($accountAnalysis===null) return;
$analysisIsPayroll=$analysisReadOnly?($analysisPlan['source']??'')==='payroll':$payrollAccount;
$analysisFlags=JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE;
?>
<section class="panel" id="account-analysis" aria-labelledby="account-analysis-title">
  <h2 class="h4" id="account-analysis-title">Análisis de cuenta <?php echo $h($accountCode); ?> · <?php echo $h($accountAnalysis['name']); ?></h2>
  <?php if (!$analysisReadOnly): ?><button type="submit" form="account-analysis-form" class="btn btn-primary mb-3" data-save-account>Guardar cuenta</button><?php endif; ?>
  <p>Presupuesto <?php echo $budgetYear; ?> · <?php echo $analysisReadOnly?'Versión histórica de consulta':($analysisExpected?'Base: versión '.$analysisExpected:'Sin análisis guardado'); ?></p>
  <?php if ($analysisError!==''): ?><div class="alert alert-warning" role="alert"><strong>No se guardó la cuenta.</strong> <?php echo $h($analysisError); ?> La propuesta se conserva para corregirla.</div><?php endif; ?>
  <?php if ($analysisError==='' && !$analysisReadOnly && (string)$this->request->query('analisis_guardado','')===(string)$analysisExpected && $analysisExpected>0): ?><div class="alert alert-success" role="status" id="account-saved-confirmation"><strong>Presupuesto guardado</strong>. Cuenta <?php echo $h($accountCode); ?> · año <?php echo $budgetYear; ?> · versión <?php echo $analysisExpected; ?>, confirmada en el servidor. <?php echo $analysisIsPayroll?'Se guardaron el fundamento y las observaciones; los importes se guardan desde nómina.':'Se guardaron los valores, el fundamento y las observaciones. El resumen anual ya toma esta versión.'; ?> <a href="<?php echo $h($link(BudgetWorkspace::PATH.($selectedCategory?'/'.$selectedCategory:''),['vista'=>'resumen','cuenta'=>''])); ?>">Ver resumen de cuentas</a></div><?php endif; ?>
  <p class="small text-secondary">Identifica personas, terceros, servicios o actividades según la cuenta, con el soporte del importe y las observaciones que permitan revisar su presupuesto.</p>
  <?php require __DIR__.'/presupuesto_guia_cuenta.php'; ?>
  <?php require __DIR__.'/presupuesto_academia.php'; ?>
  <?php if ($analysisIsPayroll): ?><div class="alert alert-info">Esta cuenta se alimenta desde nómina. Puedes documentar fundamento y observaciones aquí; los importes se editan en nómina y no se vuelven a sumar como detalle manual.</div><?php endif; ?>
  <form method="post" id="account-analysis-form" novalidate>
    <?php foreach ($context as $key=>$value): ?><input type="hidden" name="<?php echo $h($key); ?>" value="<?php echo $h($value); ?>"><?php endforeach; ?>
    <input type="hidden" name="cuenta" value="<?php echo $h($accountCode); ?>"><input type="hidden" name="action" value="save_account_analysis"><input type="hidden" name="csrf" value="<?php echo $h($analysisCsrf); ?>"><input type="hidden" name="expected" value="<?php echo $analysisExpected; ?>"><input type="hidden" name="payload" id="account-analysis-payload">
    <fieldset <?php if ($analysisReadOnly) echo 'disabled'; ?>>
    <label for="account-foundation" class="form-label">Fundamento y criterio para presupuestar</label><textarea class="form-control mb-3" id="account-foundation" maxlength="10000" rows="3" required minlength="8" placeholder="Alcance, soporte, base de referencia, método, incremento, vigencia y criterio de imputación de esta cuenta."></textarea>
    <?php if (!$analysisIsPayroll): ?>
      <label class="form-check mb-3"><input class="form-check-input" id="account-no-budget" type="checkbox"> Sin presupuesto para este año · se registran $0 en los doce meses, con fundamento</label>
      <div id="account-analysis-detail"><button type="button" class="btn btn-outline-primary mb-3" id="add-account-line">+ Agregar nombre / concepto</button>
      <div id="account-analysis-lines"></div></div>
      <p class="small text-secondary">Elige el método de cada concepto. Los costos mensuales, los pagos anuales y las cantidades se calculan sobre bases diferentes. La periodicidad de pago es informativa y no multiplica otra vez el gasto presupuestado.</p>
    <?php endif; ?>
    <label for="account-observations" class="form-label">Observaciones libres</label><textarea class="form-control mb-3" id="account-observations" maxlength="10000" rows="4" placeholder="Supuestos, cambios, soportes, responsables y comentarios de seguimiento."></textarea>
    <?php if (!$analysisReadOnly): ?><button type="submit" class="btn btn-primary" id="save-account-analysis" data-save-account>Guardar cuenta</button><span id="account-analysis-status" class="small ms-2" role="status"></span><p class="small text-secondary mt-2 mb-0">Los cambios quedan guardados cuando aparezca «Presupuesto guardado». Calcular en pantalla no guarda la cuenta.</p><?php endif; ?>
    </fieldset>
  </form>
  <h3 class="h6 mt-4">Resultado del componente por mes y total del año (COP)</h3><div class="table-responsive"><table class="table"><thead><tr><?php foreach ([1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'] as $label): ?><th><?php echo $label; ?></th><?php endforeach; ?><th>Total año</th></tr></thead><tbody><tr id="account-analysis-months"></tr></tbody></table></div>
  <details class="mt-3"><summary>Historial de análisis de esta cuenta</summary><p class="small text-secondary">Las versiones conservan sus criterios y observaciones. Las bases vinculadas a ingresos consultan el presupuesto vigente del año.</p><ul><?php foreach ($analysisVersions as $entry): ?><li><a href="<?php echo $h($link(BudgetWorkspace::PATH.($selectedCategory?'/'.$selectedCategory:''),['cuenta'=>$accountCode,'analisis_version'=>$entry['id']])); ?>#account-analysis">Versión <?php echo (int)$entry['id']; ?> · <?php echo $h($entry['created_at']); ?></a></li><?php endforeach; ?><?php if (!$analysisVersions): ?><li>Sin versiones guardadas.</li><?php endif; ?></ul><?php if ($analysisReadOnly): ?><a href="<?php echo $h($link(BudgetWorkspace::PATH.($selectedCategory?'/'.$selectedCategory:''),['cuenta'=>$accountCode])); ?>#account-analysis">Volver al análisis vigente</a><?php endif; ?></details>
  <script type="application/json" id="account-analysis-data"><?php echo json_encode(['plan'=>$analysisPlan,'payroll'=>$analysisIsPayroll,'readOnly'=>$analysisReadOnly,'months'=>$accountAnalysis['months'],'total'=>$accountAnalysis['total'],'methods'=>\App\Services\BudgetAccountAnalysisService::METHODS,'methodAcademy'=>$methodAcademy,'incomeAccounts'=>array_values(array_filter($matrix['groups']['ingresos']['rows'],static fn($row)=>!$row['parent'])),'calculation'=>$analysisError===''?\App\Services\BudgetAccountAnalysisService::calculate($analysisPlan,\App\Services\BudgetAccountMatrixService::basesFromMatrix($matrix)):null],$analysisFlags); ?></script>
  <script><?php readfile(dirname(__DIR__,3).'/Assets/vendor/budget-account-analysis.js'); ?></script>
</section>
