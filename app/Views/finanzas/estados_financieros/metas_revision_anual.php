<section class="panel" aria-label="Metas vigentes y propuestas del año siguiente">
<h2 class="h5">Metas <?php echo (int)$annualGoalReview['base_year']; ?> y propuestas <?php echo (int)$annualGoalReview['proposal_year']; ?></h2>
<p>Las metas guardadas del año base se conservan. Las propuestas del siguiente año son de consulta: <strong>no se han adoptado ni guardado</strong>. Usa el editor existente para definir responsable, vigencia e hitos cuando se apruebe el objetivo.</p>
<p class="small">Porcentaje orientado: en mínimos, real / meta × 100; en máximos, meta / real × 100. Un valor igual o mayor a 100 % alcanza la referencia en el sentido esperado; no obliga a igualar un máximo. No se promedian estos porcentajes entre indicadores. Con metas cero, rangos por definir o referencias de unidad dudosa no se inventa un porcentaje.</p>
<p class="small text-warning">Las cifras corresponden al corte consultado, no a un cierre de diciembre estimado. Para acumulados y retornos parciales, el porcentaje es solo un avance aritmético frente a la referencia; el cumplimiento del hito se consulta en el seguimiento del plan.</p>
<div class="scroll"><table class="table table-sm"><thead><tr><th>Indicador / unidad</th><th>Sentido</th><th>Meta guardada <?php echo (int)$year; ?></th><th>Real al corte</th><th>Avance orientado</th><th>Lectura</th><th>Propuesta <?php echo (int)$year+1; ?> · sin adoptar</th></tr></thead><tbody>
<?php foreach($annualGoalReview['rows']as$row): ?><tr>
<td><?php echo $h($row['name']); ?><?php $indicatorTerminology=\App\Services\IndicatorTerminologyService::describe($row['code'],$row['unit']);require __DIR__.'/indicator_terminology.php'; ?><br><small><?php echo $h($row['unit']); ?></small></td>
<td><?php echo $h(match($row['type']){'max'=>'Máximo · menor es mejor','min'=>'Mínimo · mayor es mejor',default=>'Dirección o rango por definir'}); ?></td>
<td><?php echo $money($row['saved']); ?><br><small><?php echo $h($row['source']); ?></small></td>
<td><?php echo $money($row['value']); ?></td><td><?php echo $row['percentage']===null?'No comparable':$money($row['percentage']).' %'; ?></td>
<td><?php echo $h($row['state']); ?><?php foreach($row['notes']as$note): ?><p class="small mb-1"><?php echo $h($note); ?></p><?php endforeach; ?></td>
<td><?php echo $money($row['proposal']); ?><details><summary class="small">Fundamento y pendientes</summary><p class="small"><?php echo $h($row['reason']); ?></p></details></td></tr><?php endforeach; ?>
</tbody></table></div>
</section>
