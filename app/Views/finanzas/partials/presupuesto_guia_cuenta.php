<?php
declare(strict_types=1);
$accountGuide=\App\Services\BudgetAccountGuidance::profile((string)$accountCode,(string)$accountAnalysis['name']);
?>
<details class="border rounded p-3 mb-3" id="account-component-academy"><summary><strong>Academia del componente · <?php echo $h($accountGuide['title']); ?></strong></summary>
  <dl class="mt-3 mb-2">
    <dt>Qué incluye y cuál es su alcance</dt><dd><?php echo $h($accountGuide['scope']); ?></dd>
    <dt>Fundamento y soportes para presupuestar</dt><dd><?php echo $h($accountGuide['support']); ?></dd>
    <dt>Método recomendado según el soporte</dt><dd><?php echo isset($accountGuide['payrollLesson'])?'Fórmula del componente de nómina; confirmar mapeo vigente.':$h(\App\Services\BudgetAccountAnalysisService::METHODS[$accountGuide['method']]).'.'; ?> <?php echo $h($accountGuide['calculation']); ?></dd>
    <dt>Controles para evitar errores</dt><dd><?php echo $h($accountGuide['control']); ?></dd>
    <dt>Qué registrar en observaciones</dt><dd><?php echo $h($accountGuide['observations']); ?></dd>
  </dl>
  <?php if(isset($accountGuide['payrollLesson'])): ?><details class="mb-3"><summary>Fundamento normativo y ejemplo del componente</summary><?php foreach($accountGuide['payrollLesson']['legal']['rules']as$rule): ?><p class="small mt-2"><strong><?php echo $h($rule['title']); ?>:</strong> <?php echo $h($rule['summary']); ?> <a href="<?php echo $h($rule['source']); ?>" target="_blank" rel="noopener">Fuente oficial</a></p><?php endforeach; ?><p class="small"><strong>Ejemplo:</strong> <?php echo $h($accountGuide['payrollLesson']['legal']['example']); ?></p></details><?php endif; ?>
  <?php if ($accountGuide['key']==='accounting'): ?>
    <h3 class="h6 mt-3">Fundamento de los servicios contables · explicado</h3>
    <p><strong>Ley 43 de 1990, artículo 2:</strong> incluye entre las actividades de la ciencia contable la organización, revisión y control de contabilidades, certificaciones, dictámenes y asesorías en materia contable y tributaria. El contrato debe precisar cuáles de esas actividades se incluyen: la denominación «asesoría contable» no define por sí sola todos los entregables.</p>
    <p><strong>Ley 43 de 1990, artículo 46:</strong> los honorarios se fijan atendiendo la capacidad técnica y científica, la importancia y las circunstancias del caso, mediante acuerdo previo por escrito entre el contador público y el usuario. No establece un porcentaje único obligatorio sobre ingresos ni un aumento anual automático. Para este presupuesto conserva el acuerdo y documenta por separado el reajuste proyectado.</p>
    <p><strong>Ley 43 de 1990, artículo 37:</strong> establece principios como integridad, objetividad, independencia, responsabilidad, confidencialidad y competencia profesional. La contratación debe delimitar responsabilidades y preservar la independencia que corresponda; no se debe dar por incluida una revisoría fiscal por contratar asesoría contable.</p>
    <details class="small mb-3"><summary>Fuente oficial de los artículos explicados</summary><a href="https://cancilleria.gov.co/sites/default/files/Normograma/docs/ley_0043_1990.htm" target="_blank" rel="noopener">Ley 43 de 1990 · texto completo</a></details>
    <h3 class="h6">Ejemplo de cálculo y de diligenciamiento</h3>
    <p>Ejemplo ilustrativo, sin guardar valores: honorario de $1.000.000 al mes, incremento de 5 % desde enero, doce meses y participación de 100 %: $1.050.000 al mes y $12.600.000 al año. Si el reajuste comienza en julio, el total es $12.300.000. Agrega una fila por proveedor; un cierre especial no incluido en la iguala debe tener otra fila y soporte.</p>
    <p>El Excel sirve como estructura: proveedor, honorario anterior, incremento y valor proyectado. El total anual se obtiene de los meses ya ajustados; no se multiplica por doce el honorario anterior cuando hubo incremento. Los nombres y tarifas históricos del Excel deben confirmarse antes de usarlos en el nuevo año.</p>
  <?php endif; ?>
  <details class="border rounded p-3 mb-3"><summary>Modelo de fundamento para adaptar a esta cuenta</summary><p class="small mt-3" id="account-foundation-guide"><?php echo $h($accountGuide['foundation']); ?></p>
    <?php if (!$analysisReadOnly): ?><button type="button" class="btn btn-outline-primary btn-sm" id="use-account-foundation-guide">Llevar modelo al fundamento vacío</button><span class="small ms-2" id="account-foundation-guide-status" role="status"></span><?php endif; ?>
  </details>
  <p class="small text-secondary mb-0">Guía presupuestal por denominación y familia PUC, sujeta al catálogo y a las políticas de la empresa. No asigna automáticamente tarifas, contratos ni importes. Revisión documental: <?php echo \App\Services\BudgetAccountAcademy::REVIEWED; ?>. Abre la academia de métodos para consultar campos, fórmulas y ejemplos.</p>
</details>
<?php if ($previousActualError): ?>
<div class="alert alert-warning" id="previous-actual-reference">No se pudo consultar el resultado real de <?php echo $budgetYear-1; ?>. La referencia no se reemplazó por cero ni por presupuesto; vuelve a consultar antes de usarla.</div>
<?php elseif ($previousActual!==null): $actualMoney=static fn($value)=>$value===null?'Sin dato':number_format((float)$value,2,',','.'); ?>
<div class="border rounded p-3 mb-3" id="previous-actual-reference">
  <h3 class="h6">Referencia real del año anterior · <?php echo $previousActual['year']; ?></h3>
  <p class="mb-2"><strong>Cobertura: <?php echo $previousActual['count']; ?>/12 meses.</strong> <?php echo $previousActual['count']===12?'Total anual real:':'Suma de meses disponibles (parcial):'; ?> <strong><?php echo $h($actualMoney($previousActual['known'])); ?> COP</strong>.</p>
  <details><summary>Ver meses y cómo usar esta referencia</summary><div class="table-responsive mt-3"><table class="table table-sm"><thead><tr><?php foreach ([1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'] as $label): ?><th><?php echo $label; ?></th><?php endforeach; ?><th>Total anual real</th></tr></thead><tbody><tr><?php foreach($previousActual['months'] as $value): ?><td><?php echo $h($actualMoney($value)); ?></td><?php endforeach; ?><th><?php echo $h($actualMoney($previousActual['annual'])); ?></th></tr></tbody></table></div>
    <p class="small">Fuente: resultados reales mensuales cargados para esta cuenta exacta, área y perfil <?php echo $h($profile); ?>; excluye ausencias declaradas y cuentas agrupadoras. Un cero cargado se conserva; un mes sin dato no es cero. No usa el presupuesto del Excel ni el presupuesto anterior como gasto real, ni suma saldos acumulados como si fueran movimientos mensuales.</p>
    <p class="small mb-0">Contrasta los meses disponibles con el contrato y las facturas; identifica gastos excepcionales, cambios de alcance y nuevos proveedores. No se divide automáticamente entre doce un año incompleto. Para un honorario mensual utiliza la tarifa vigente soportada; para una estimación anual deja documentada la cobertura y el ajuste. Esta consulta es actual y no queda congelada al abrir una versión histórica del análisis; guarda la referencia utilizada, fecha y criterio en fundamento u observaciones.</p>
  </details>
</div>
<?php endif; ?>
