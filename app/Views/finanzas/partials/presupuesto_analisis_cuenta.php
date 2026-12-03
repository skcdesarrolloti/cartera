<?php
declare(strict_types=1);
use App\Support\BudgetWorkspace;
if ($accountAnalysis===null) return;
$analysisIsPayroll=$analysisReadOnly?($analysisPlan['source']??'')==='payroll':$payrollAccount;
$analysisFlags=JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE;
?>
<section class="panel" id="account-analysis" aria-labelledby="account-analysis-title">
  <h2 class="h4" id="account-analysis-title">Análisis de cuenta <?php echo $h($accountCode); ?> · <?php echo $h($accountAnalysis['name']); ?></h2>
  <p>Presupuesto <?php echo $budgetYear; ?> · <?php echo $analysisReadOnly?'Versión histórica de consulta':($analysisExpected?'Base: versión '.$analysisExpected:'Sin análisis guardado'); ?></p>
  <?php if ($analysisError!==''): ?><div class="alert alert-warning" role="alert"><?php echo $h($analysisError); ?> La propuesta se conserva para corregirla.</div><?php endif; ?>
  <?php if ((string)$this->request->query('analisis_guardado','')===(string)$analysisExpected && $analysisExpected>0): ?><div class="alert alert-success" role="status">Análisis guardado. Sus valores alimentan la matriz del año.</div><?php endif; ?>
  <p class="small text-secondary">Para honorarios de junta, identifica a cada accionista o miembro, la función y el acta o criterio que sustenta los honorarios. El nombre por sí solo no acredita que exista un pago aprobado. Para otras cuentas, detalla terceros, servicios o actividades según corresponda.</p>
  <?php if ($analysisIsPayroll): ?><div class="alert alert-info">Esta cuenta se alimenta desde nómina. Puedes documentar fundamento y observaciones aquí; los importes se editan en nómina y no se vuelven a sumar como detalle manual.</div><?php endif; ?>
  <form method="post" id="account-analysis-form">
    <?php foreach ($context as $key=>$value): ?><input type="hidden" name="<?php echo $h($key); ?>" value="<?php echo $h($value); ?>"><?php endforeach; ?>
    <input type="hidden" name="cuenta" value="<?php echo $h($accountCode); ?>"><input type="hidden" name="action" value="save_account_analysis"><input type="hidden" name="csrf" value="<?php echo $h($analysisCsrf); ?>"><input type="hidden" name="expected" value="<?php echo $analysisExpected; ?>"><input type="hidden" name="payload" id="account-analysis-payload">
    <fieldset <?php if ($analysisReadOnly) echo 'disabled'; ?>>
    <label for="account-foundation" class="form-label">Fundamento y criterio para presupuestar</label><textarea class="form-control mb-3" id="account-foundation" maxlength="10000" rows="3" required minlength="8" placeholder="Ejemplo: honorarios aprobados en acta, miembros, sesiones previstas y criterio del valor."></textarea>
    <?php if (!$analysisIsPayroll): ?>
      <label class="form-check mb-3"><input class="form-check-input" id="account-no-budget" type="checkbox"> Sin presupuesto para este año · se registran $0 en los doce meses, con fundamento</label>
      <div id="account-analysis-detail"><button type="button" class="btn btn-outline-primary mb-3" id="add-account-line">+ Agregar nombre / concepto</button>
      <div class="table-responsive"><table class="table" style="min-width:1100px"><thead><tr><th>Nombre / accionista / tercero</th><th>Concepto y soporte</th><th>Valor mes <?php echo $budgetYear-1; ?></th><th>Incremento %</th><th>Valor mes <?php echo $budgetYear; ?></th><th>Meses</th><th>Valor año</th><th></th></tr></thead><tbody id="account-analysis-lines"></tbody></table></div></div>
      <p class="small text-secondary">Valor mensual proyectado = valor del año anterior × (1 + incremento / 100). Para un concepto nuevo usa el valor de referencia y 0 % de incremento. Selecciona sus meses; puedes agregar otro renglón para valores distintos en otros meses.</p>
    <?php endif; ?>
    <label for="account-observations" class="form-label">Observaciones libres</label><textarea class="form-control mb-3" id="account-observations" maxlength="10000" rows="4" placeholder="Supuestos, cambios, soportes, responsables y comentarios de seguimiento."></textarea>
    <?php if (!$analysisReadOnly): ?><button class="btn btn-primary" id="save-account-analysis">Guardar análisis de la cuenta</button><span id="account-analysis-status" class="small ms-2" role="status"></span><?php endif; ?>
    </fieldset>
  </form>
  <h3 class="h6 mt-4">Presupuesto mensual y total del año · COP</h3><div class="table-responsive"><table class="table"><thead><tr><?php foreach ([1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'] as $label): ?><th><?php echo $label; ?></th><?php endforeach; ?><th>Total año</th></tr></thead><tbody><tr id="account-analysis-months"></tr></tbody></table></div>
  <details class="mt-3"><summary>Historial de análisis de esta cuenta</summary><ul><?php foreach ($analysisVersions as $entry): ?><li><a href="<?php echo $h($link(BudgetWorkspace::PATH.($selectedCategory?'/'.$selectedCategory:''),['cuenta'=>$accountCode,'analisis_version'=>$entry['id']])); ?>#account-analysis">Versión <?php echo (int)$entry['id']; ?> · <?php echo $h($entry['created_at']); ?></a></li><?php endforeach; ?><?php if (!$analysisVersions): ?><li>Sin versiones guardadas.</li><?php endif; ?></ul><?php if ($analysisReadOnly): ?><a href="<?php echo $h($link(BudgetWorkspace::PATH.($selectedCategory?'/'.$selectedCategory:''),['cuenta'=>$accountCode])); ?>#account-analysis">Volver al análisis vigente</a><?php endif; ?></details>
  <script type="application/json" id="account-analysis-data"><?php echo json_encode(['plan'=>$analysisPlan,'payroll'=>$analysisIsPayroll,'readOnly'=>$analysisReadOnly,'months'=>$accountAnalysis['months'],'total'=>$accountAnalysis['total']],$analysisFlags); ?></script>
  <script><?php readfile(dirname(__DIR__,3).'/Assets/vendor/budget-account-analysis.js'); ?></script>
</section>
