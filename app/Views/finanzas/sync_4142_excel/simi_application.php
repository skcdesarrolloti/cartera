<details class="card shadow-sm mb-3" open><summary class="card-header fw-semibold">Aplicar originales a informes y gráficas</summary><div class="card-body">
<p>Esta acción actualiza los resultados y saldos de los meses indicados con las cuentas de detalle de los originales guardados. Conserva presupuestos, metas, matriz, otros años y otros meses. Antes de escribir guarda el respaldo de los valores anteriores, los originales utilizados y los criterios.</p>
<?php if(!$applicationPlan): ?><div class="alert alert-warning mb-0"><?php echo $h($applicationError?:'Primero guarda los criterios del cierre anterior y completa la recepción del balance y P&G.'); ?></div>
<?php else: ?>
<div class="table-responsive"><table class="table table-sm small"><thead><tr><th>Mes a actualizar</th><th class="simi-num">Activo original</th><th class="simi-num">Pasivo original</th><th class="simi-num">Patrimonio con criterio confirmado</th><th class="simi-num">Diferencia que se conserva</th></tr></thead><tbody>
<?php foreach($applicationPlan['cuts']as$period=>$cut): ?><tr><th><?php echo $h($period); ?></th><td class="simi-num"><?php echo $money($cut['assets']); ?></td><td class="simi-num"><?php echo $money($cut['liabilities']); ?></td><td class="simi-num"><?php echo $money($cut['equity']); ?></td><td class="simi-num text-danger"><?php echo $money($cut['difference']); ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<form method="post" action="?<?php echo $h(http_build_query($context)); ?>">
<input type="hidden" name="action" value="simi_apply"><input type="hidden" name="simi_pending" value="1"><input type="hidden" name="simi_csrf" value="<?php echo $h($csrf); ?>"><input type="hidden" name="application_token" value="<?php echo $h($applicationToken); ?>">
<label class="d-block mb-3"><input type="checkbox" name="accept_difference" value="1" required> Aplicar estos originales y criterios, conservando las diferencias mostradas sin compensarlas contra otra cuenta.</label>
<button class="btn btn-success" type="submit">Aplicar originales a informes · con respaldo</button>
<p class="form-text mb-0">La comprobación se repite al aplicar. Si cambian los originales, los criterios o los saldos desde esta revisión, debes revisar de nuevo.</p>
</form>
<?php endif; ?>
<?php if($applicationHistory): ?><hr><h2 class="h6">Aplicaciones guardadas · respaldo disponible</h2><ul class="small mb-0"><?php foreach($applicationHistory as$application):$ap=json_decode($application['plan_json'],true); ?><li>Respaldo #<?php echo (int)$application['id']; ?> · <?php echo $h($application['created_at']); ?> · meses: <?php echo $h(implode(', ',array_keys($ap['cuts']))); ?></li><?php endforeach; ?></ul><?php endif; ?>
</div></details>
