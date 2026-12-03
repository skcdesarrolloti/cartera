<?php
declare(strict_types=1);
if($selectedCategory!==null&&$selectedCategory!=='costos-gastos')return;
$coverageNames=[1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
$coverageSaved=[];foreach($coverageNames as$m=>$label)if(!empty($payrollSnapshots[$m]['plan']['people']))$coverageSaved[$m]=$payrollSnapshots[$m];
$coverageMissing=array_diff_key($coverageNames,$coverageSaved);$coverageSource=isset($coverageSaved[1])?1:(array_key_first($coverageSaved)??1);
?>
<section class="alert <?php echo $coverageMissing?'alert-warning':'alert-success'; ?> mb-4" id="payroll-month-coverage" aria-labelledby="payroll-coverage-title">
  <h2 class="h6" id="payroll-coverage-title">Nómina <?php echo $budgetYear; ?> · <?php echo count($coverageSaved); ?>/12 meses con funcionarios guardados</h2>
  <?php if($coverageMissing): ?><p class="mb-2"><strong>Meses sin nómina con funcionarios: <?php echo $h(implode(', ',$coverageMissing)); ?>.</strong> Guardar enero no replica automáticamente el año. Abre la copia, revisa los destinos y confirma para guardarlos; una vista previa todavía no alimenta estos meses.</p>
  <?php else: ?><p class="mb-2">Los doce meses ya tienen nómina guardada y alimentan sus cuentas. Los componentes por definir, como comisiones o dotación, pueden seguir parciales; eso es distinto de un mes sin guardar.</p><?php endif; ?>
  <a class="btn btn-sm btn-outline-primary" href="<?php echo $h($link(\App\Support\BudgetWorkspace::PATH.'/costos-gastos/nomina',['anio'=>$budgetYear,'mes'=>$coverageSource,'workspace'=>'copy'])); ?>">Revisar copia y meses de nómina</a>
  <details class="mt-2"><summary>Ver guardados por mes</summary><ul class="small mt-2 mb-0"><?php foreach($coverageNames as$m=>$label): ?><li><?php echo $h($label); ?>: <?php echo isset($coverageSaved[$m])?'versión '.(int)$coverageSaved[$m]['id'].' · '.count($coverageSaved[$m]['plan']['people']).' funcionarios':'sin nómina con funcionarios'; ?> · <a href="<?php echo $h($link(\App\Support\BudgetWorkspace::PATH.'/costos-gastos/nomina',['anio'=>$budgetYear,'mes'=>$m])); ?>">Revisar mes</a></li><?php endforeach; ?></ul></details>
</section>
