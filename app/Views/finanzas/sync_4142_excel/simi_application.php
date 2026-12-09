<details class="card shadow-sm mb-3" open><summary class="card-header fw-semibold">Aplicar originales a informes y gráficas</summary><div class="card-body">
<p>Actualiza los saldos del período elegido y conserva los presupuestos. Las diferencias permanecen visibles.</p>
<form method="get" class="d-flex gap-2 align-items-end mb-3">
<?php foreach($context as$key=>$value):if($key==='apply_period')continue; ?><input type="hidden" name="<?php echo $h($key); ?>" value="<?php echo $h($value); ?>"><?php endforeach; ?>
<div><label class="form-label" for="simi-apply-period">Período a aplicar</label><select class="form-select" id="simi-apply-period" name="apply_period"><option value="all">Todos los meses recibidos del año</option><?php foreach($reconciliation as$row):if((int)substr($row['period'],0,4)!==$reviewYear)continue; ?><option value="<?php echo $h($row['period']); ?>" <?php echo $applicationPeriod===$row['period']?'selected':''; ?>><?php echo $h($row['period']); ?></option><?php endforeach; ?></select></div><button class="btn btn-outline-primary">Revisar período</button></form>
<?php if(!$applicationPlan): ?><div class="alert alert-warning mb-0"><?php echo $h($applicationError?:'Primero guarda los criterios del cierre anterior y completa la recepción del balance y P&G.'); ?></div>
<?php else: ?>
<div class="table-responsive"><table class="table table-sm small"><thead><tr><th>Mes a actualizar</th><th class="simi-num">Activo original</th><th class="simi-num">Pasivo original</th><th class="simi-num">Patrimonio con criterio confirmado</th><th class="simi-num">Diferencia que se conserva</th></tr></thead><tbody>
<?php foreach($applicationPlan['cuts']as$period=>$cut): ?><tr><th><?php echo $h($period); ?></th><td class="simi-num"><?php echo $money($cut['assets']); ?></td><td class="simi-num"><?php echo $money($cut['liabilities']); ?></td><td class="simi-num"><?php echo $money($cut['equity']); ?></td><td class="simi-num text-danger"><?php echo $money($cut['difference']); ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<form method="post" action="?<?php echo $h(http_build_query($context)); ?>">
<input type="hidden" name="action" value="simi_apply"><input type="hidden" name="simi_pending" value="1"><input type="hidden" name="simi_csrf" value="<?php echo $h($csrf); ?>"><input type="hidden" name="application_token" value="<?php echo $h($applicationToken); ?>">
<label class="d-block mb-3"><input type="checkbox" name="accept_difference" value="1" required> Aplicar estos originales y criterios, conservando las diferencias mostradas sin compensarlas contra otra cuenta.</label>
<button class="btn btn-success" type="submit">Aplicar originales a informes · con respaldo</button>
<details class="small mt-3"><summary>Control y respaldo</summary><p>Se verifican de nuevo los originales, criterios y saldos antes de guardar. La aplicación conserva un respaldo y comprueba que no cambien los presupuestos ni otros meses.</p></details>
</form>
<?php endif; ?>
<?php if($applicationHistory): ?><hr><h2 class="h6">Aplicaciones guardadas · respaldo disponible</h2><ul class="small mb-0"><?php foreach($applicationHistory as$application):$ap=json_decode($application['plan_json'],true); ?><li>Respaldo #<?php echo (int)$application['id']; ?> · <?php echo $h($application['created_at']); ?> · meses: <?php echo $h(implode(', ',array_keys($ap['cuts']))); ?></li><?php endforeach; ?></ul><?php endif; ?>
</div></details>
