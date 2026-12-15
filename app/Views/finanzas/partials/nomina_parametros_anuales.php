<section class="panel" id="annual-parameters">
<h2 class="h4">Salario mínimo y auxilio · parámetros anuales <?php echo $year; ?></h2>
<p><a href="<?php echo $h($link(['anio'=>$year+1,'presupuesto_anio'=>$year+1,'mes'=>1]).'#annual-parameters'); ?>">Preparar incrementos de <?php echo $year+1; ?> →</a></p>
<?php if($this->request->query('annual_parameters_saved')==='1'): ?><p class="alert alert-success" role="status">Bases e incrementos guardados en los doce meses; nómina y resumen anual recalculados.</p><?php endif; ?>
<details class="border rounded p-3"><summary><?php echo $year>=2028?'Ingresar los dos porcentajes del año · bases automáticas':'Editar bases e incrementos de salario mínimo y transporte para los doce meses'; ?></summary>
<form method="post" action="<?php echo $h($link()); ?>" class="mt-3">
<input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>"><input type="hidden" name="area_id" value="<?php echo $area; ?>"><input type="hidden" name="action" value="annual_parameters"><input type="hidden" name="annual_expected" value="<?php echo $h(json_encode(array_map(static fn($s)=>(int)$s['id'],$copyDestinations))); ?>">
<?php $annualValues=\App\Services\PayrollAnnualParametersService::formValues($plan,$year,$annualReference); ?>
<input type="hidden" name="annual_reference_version" value="<?php echo (int)($annualReference['version']??0); ?>">
<?php if($year>=2028): ?>
<?php if($annualReference): ?><p class="alert alert-info">Bases tomadas de diciembre de <?php echo $year-1; ?>, versión <?php echo (int)$annualReference['version']; ?>: salario mínimo <strong>$<?php echo number_format($annualReference['previous_minimum'],0,',','.'); ?></strong> y auxilio <strong>$<?php echo number_format($annualReference['previous_transport'],0,',','.'); ?></strong>. Solo diligencia los dos porcentajes; el sistema no reutiliza los del año anterior.</p>
<?php else: ?><p class="alert alert-warning">Falta guardar el mínimo y auxilio de diciembre de <?php echo $year-1; ?> para obtener las bases. No se inventan valores ni incrementos.</p><?php endif; ?>
<?php endif; ?>
<div class="rate-grid"><?php foreach(['previous_minimum'=>'Salario mínimo base '.($year-1).' · COP','ipc_pct'=>'Incremento del salario mínimo · %','previous_transport'=>'Auxilio de transporte base '.($year-1).' · COP','transport_increase_pct'=>'Incremento del auxilio de transporte · %'] as $key=>$label): ?>
<?php if($year>=2028&&!str_contains($key,'pct')): ?><input type="hidden" name="annual_parameters[<?php echo $key; ?>]" value="<?php echo $h($annualValues[$key]??''); ?>">
<?php else: ?><label><?php echo $h($label); ?><input required class="form-control" type="number" min="<?php echo $key==='previous_minimum'?'1':'0'; ?>" max="<?php echo str_contains($key,'pct')?'300':'1000000000'; ?>" step="any" aria-label="<?php echo $h($label); ?>" name="annual_parameters[<?php echo $key; ?>]" value="<?php echo $h($annualValues[$key]??''); ?>"></label><?php endif; ?>
<?php endforeach; ?></div>
<p class="help mt-3">Cada resultado = base del año anterior × (1 + su incremento / 100), redondeado al peso. El porcentaje salarial corresponde al mínimo, no al IPC ni al incremento individual de salarios superiores al mínimo. El auxilio se calcula por separado y conserva sus reglas de derecho y proporcionalidad. Se actualizan aportes, prestaciones y netos de los doce meses; las comisiones conservan sus fuentes y tasas.</p>
<?php if($year===2027): ?><p>Precarga del acuerdo anunciado el 15/12/2026: salario mínimo <strong>$1.927.746</strong>; auxilio <strong>$294.254</strong>. El 18,13 % publicado para transporte es redondeado: se precarga 18,12922780385 % para reproducir el valor anunciado. Fuente: <a href="https://caracol.com.co/2026/12/15/salario-minimo-en-colombia-para-2027-sera-de-1927746-y-auxilio-de-transporte-294254/" target="_blank" rel="noopener">anuncio del acuerdo 2027</a>. Falta incorporar el decreto como soporte definitivo.</p><?php endif; ?>
<?php $annualReady=count($copyDestinations)===12&&($year<2028||$annualReference!==null); ?>
<?php if(count($copyDestinations)<12): ?><p class="help">Los porcentajes se aplican a la nómina del año consultado. Primero prepara sus doce meses; las bases del año anterior ya quedan disponibles para evitar digitarlas nuevamente.</p><?php endif; ?>
<button class="btn btn-primary" type="submit" <?php if(!$annualReady)echo 'disabled'; ?>>Guardar mínimo y auxilio en los doce meses</button>
</form></details>
</section>
