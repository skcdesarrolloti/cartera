<details class="border rounded p-3 mb-3" id="billing-adjustments-section" <?php if(!empty($plan['budget_adjustments']))echo 'open'; ?>>
<summary class="fw-semibold">Ajustes de datos atípicos para el presupuesto</summary>
<p class="help mt-3">Conserva el dato real y define un valor alternativo solo para la base presupuestal, el ajuste de modelos y la estacionalidad. El mes ajustado no se evalúa como resultado real en las pruebas de error. No modifica la contabilidad.</p>
<?php if(!$readOnly): ?><div class="d-flex gap-2 align-items-end mb-3"><div><label for="billing-adjustment-date" class="form-label">Mes real a ajustar</label><select id="billing-adjustment-date" class="form-select"><?php foreach($plan['records']as$date=>$row):if($row['value']===null||$row['kind']!=='real')continue; ?><option value="<?php echo $h($date); ?>"><?php echo $h($date); ?></option><?php endforeach; ?></select></div><button type="button" class="btn btn-outline-primary" id="billing-add-adjustment">Agregar ajuste</button></div><?php endif; ?>
<div id="billing-adjustment-rows"></div>
<?php if(!$readOnly): ?><button type="submit" name="action" value="save" class="btn btn-primary" data-billing-save data-return-tab="forecasts">Guardar ajustes y supuestos</button><?php endif; ?>
<button type="button" class="btn btn-link" data-billing-adjustment-academy data-help-control="true">Academia del ajuste presupuestal</button>
</details>
