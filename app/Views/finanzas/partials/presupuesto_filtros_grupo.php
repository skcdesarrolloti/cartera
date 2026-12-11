<section class="panel" id="budget-group-filter">
<h2 class="h5">Filtrar cuentas del presupuesto</h2>
<form method="get" class="row g-3 align-items-end">
<?php foreach($context as$key=>$value): ?><input type="hidden" name="<?php echo $h($key); ?>" value="<?php echo $h($value); ?>"><?php endforeach; ?>
<input type="hidden" name="vista" value="<?php echo $h($budgetView); ?>">
<div class="col-md-5"><label class="form-label" for="budget-group4">Primeros cuatro dígitos de la cuenta</label><input class="form-control" id="budget-group4" name="grupo4" inputmode="numeric" maxlength="4" pattern="[4-7][0-9]{3}" list="budget-group-options" placeholder="Ejemplo: 5105, 5110, 5305" value="<?php echo $h($budgetPrefix); ?>"><datalist id="budget-group-options"><?php foreach($budgetCoverage as$g): ?><option value="<?php echo $h($g['prefix']); ?>"><?php echo $h($g['name'].' · '.($g['missing']+$g['partial']).' pendientes'); ?></option><?php endforeach; ?></datalist></div>
<div class="col-md-4"><label class="form-label" for="budget-filter-status">Estado de las cuentas</label><select class="form-select" id="budget-filter-status" name="estado"><?php foreach(['todos'=>'Todas','pendientes'=>'Pendientes: sin presupuesto o incompletas','sin_presupuestar'=>'Sin presupuestar','incompletas'=>'Incompletas: faltan meses o componentes','completas'=>'Presupuestadas','excluidas'=>'Decisión de no presupuestar']as$key=>$label): ?><option value="<?php echo $key; ?>" <?php if($budgetStatus===$key)echo 'selected'; ?>><?php echo $label; ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><button class="btn btn-primary">Filtrar cuentas</button> <a class="btn btn-outline-primary" href="<?php echo $h($link($budgetPath,['vista'=>$budgetView])); ?>">Limpiar</a></div>
</form>
<p class="small text-secondary mt-3 mb-0">El filtro cambia la selección visible y sus subtotales. El resultado proyectado siempre consulta el presupuesto completo del año y perfil. <a href="<?php echo $h($link(\App\Support\BudgetWorkspace::PATH,['vista'=>'resumen','grupo4'=>$budgetPrefix,'estado'=>$budgetStatus])); ?>">Consultar todas las categorías</a>. Cero guardado es un valor; una cuenta sin datos no se convierte en cero.</p>
<?php $matchCount=0;foreach($displayMatrix['groups']as$key=>$group)if($selectedCategory===null||$selectedCategory===$key)$matchCount+=$group['count'];if(!$matchCount): ?><p class="alert alert-info mt-3">No hay cuentas que coincidan con estos filtros en la categoría seleccionada. Limpia el filtro o consulta todas las categorías.</p><?php endif; ?>
<details class="mt-3" id="budget-coverage"><summary>Pendientes por grupo de cuatro dígitos</summary>
<?php $shown=0;foreach($budgetCoverage as$g): $rows=array_values(array_filter($g['rows'],static fn($r)=>$selectedCategory===null||$r['category']===$selectedCategory));if(!$rows||($budgetPrefix!==''&&$g['prefix']!==$budgetPrefix))continue;$missing=array_values(array_filter($rows,static fn($r)=>in_array($r['total']['status'],['sin_fuente','parcial'],true)));$shown++; ?>
<details class="account-line mt-3"><summary><?php echo $h($g['prefix'].' · '.$g['name']); ?> · <?php echo count($missing); ?> pendientes / <?php echo count($rows); ?> cuentas</summary>
<?php if(!$missing): ?><p class="small mt-2">Todas las cuentas de este grupo tienen sus doce meses definidos o una decisión guardada de no presupuestar.</p><?php else: ?>
<ul class="mt-2"><?php foreach($missing as$row): $missingMonths=[];foreach($row['months']as$m=>$cell)if($cell['value']===null)$missingMonths[]=$m; ?>
<li class="mb-2"><a href="<?php echo $h($link($accountEditorPath($row['code'],\App\Support\BudgetWorkspace::PATH.'/'.$row['category']),['cuenta'=>$row['code'],'base_year'=>$budgetYear-1])); ?>"><?php echo $h($row['code'].' · '.$row['name']); ?></a> <span class="budget-state <?php echo $row['total']['status']==='sin_fuente'?'budget-state-missing':'budget-state-partial'; ?>"><?php echo $row['total']['status']==='sin_fuente'?'Sin presupuestar':'Incompleta'; ?></span><span class="d-block small text-secondary">Meses sin cerrar: <?php echo $h(implode(', ',$missingMonths)); ?>. Revisar datos y componentes antes de cerrar el presupuesto.</span></li>
<?php endforeach; ?></ul><?php endif; ?>
<a class="small" href="<?php echo $h($link($budgetPath,['vista'=>'resumen','grupo4'=>$g['prefix'],'estado'=>'pendientes'])); ?>">Ver cuentas pendientes de <?php echo $h($g['prefix']); ?> en el resumen mensual</a>
</details>
<?php endforeach;if(!$shown): ?><p class="small mt-3">No hay grupos que coincidan con la selección.</p><?php endif; ?>
</details>
</section>
