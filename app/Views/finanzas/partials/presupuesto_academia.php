<?php
declare(strict_types=1);
use App\Services\{BudgetAccountAcademy,BudgetAccountAnalysisService};
$methodAcademy=BudgetAccountAcademy::methods();
$boardAccount=BudgetAccountAcademy::isBoard((string)$accountCode,(string)$accountAnalysis['name']);
?>
<?php if (BudgetAccountAcademy::isLegalAdvice((string)$accountCode,(string)$accountAnalysis['name'])) require __DIR__.'/presupuesto_academia_juridica.php'; ?>
<?php if ($boardAccount): ?>
<details class="border rounded p-3 mb-3" id="board-fees-academy"><summary><strong>Academia · honorarios de junta directiva y modelo de acta</strong></summary>
  <div class="mt-3"><h3 class="h5">¿Qué fundamento necesita este presupuesto?</h3>
    <p>Identifica a los miembros válidamente designados y la decisión del órgano competente que fija sus honorarios. Si se va a aprobar o modificar la remuneración, documenta la decisión en un acta; si ya existe una decisión vigente, cita y conserva ese soporte. Registrar nombres y valores aquí no aprueba honorarios.</p>
    <p>Comprueba primero los estatutos, especialmente si la empresa es una sociedad por acciones simplificada (SAS). Puede haber miembros que no sean accionistas y accionistas que no integren la junta.</p>
    <h4 class="h6">Qué dice cada fundamento</h4>
    <?php foreach (BudgetAccountAcademy::boardRules() as $rule): ?><div class="mb-3"><strong><?php echo $h($rule['title']); ?></strong><p class="mb-1"><?php echo $h($rule['text']); ?></p><details class="small"><summary>Consultar fuente oficial</summary><a href="<?php echo $h($rule['url']); ?>" target="_blank" rel="noopener"><?php echo $h($rule['title']); ?></a></details></div><?php endforeach; ?>
    <h4 class="h6">Cómo llevar la decisión al presupuesto</h4>
    <p><strong>Honorario mensual:</strong> tres miembros con $1.000.000 cada uno al mes representan $3.000.000 mensuales y $36.000.000 al año. Crea una fila por miembro con método «Mensual con incremento», referencia $1.000.000, incremento 0 % y doce meses. Si los $3.000.000 son el total de junta, no los repitas por cada persona.</p>
    <p><strong>Honorario por sesión:</strong> tres miembros, cuatro sesiones al año y $250.000 por miembro y sesión representan $3.000.000 anuales. Una fila por miembro con «Cantidad × tarifa del año», cantidad 4, tarifa $250.000 y meses de las sesiones, si se distribuyen por igual. Para cantidades desiguales por mes, separa filas.</p>
    <p><strong>Pago trimestral de un honorario mensual:</strong> la periodicidad es informativa. No multiplica de nuevo el gasto ni desplaza automáticamente los meses presupuestados. Define en el acta cuándo se causa y cuándo se paga.</p>
    <p><strong>Fundamento sugerido para diligenciar:</strong> «Honorarios de los miembros designados según acta [número/fecha], aprobados por [órgano] en acta [número/fecha], con tarifa bruta [mensual/por sesión], vigencia [fechas] y condiciones [detalle]. Calendario y tope: [detalle]. Observaciones: [campo libre]».</p>
    <details class="border rounded p-3 mt-3"><summary><strong>Modelo de acta para adaptar · presupuesto <?php echo $budgetYear; ?></strong></summary>
      <p class="small text-secondary mt-3">Borrador para asamblea presencial. Completa los campos y verifica competencia, estatutos, quórum y conflictos antes de someterlo a aprobación. No se diligencian personas, tarifas ni decisiones automáticamente.</p>
      <?php $boardTemplate=BudgetAccountAcademy::boardTemplate($budgetYear); ?>
      <label for="board-minutes-model" class="form-label">Texto completo del modelo</label><textarea id="board-minutes-model" class="form-control mb-3" rows="15" readonly style="font-family:monospace;font-size:13px"><?php echo $h($boardTemplate); ?></textarea>
      <button type="button" class="btn btn-outline-primary" id="copy-board-minutes">Copiar modelo</button>
      <a class="btn btn-outline-primary" download="modelo-acta-honorarios-junta-<?php echo $budgetYear; ?>.txt" href="data:text/plain;charset=utf-8,<?php echo rawurlencode($boardTemplate); ?>">Descargar modelo</a><span class="small ms-2" id="board-model-status" role="status"></span>
    </details>
    <p class="small text-secondary mt-3 mb-0">Revisión documental: <?php echo BudgetAccountAcademy::REVIEWED; ?>. La academia explica normas y criterios; los estatutos, decisiones y soportes de la empresa deben diligenciarse en fundamento y observaciones.</p>
  </div>
</details>
<?php endif; ?>
<?php if (!$analysisIsPayroll): ?>
<details class="border rounded p-3 mb-3" id="budget-methods-academy"><summary><strong>Academia · definiciones, alcance y ejemplos de los métodos de cálculo</strong></summary>
  <p class="mt-3">Elige el método por la unidad del valor de referencia: mes, año, unidades, porcentaje o activo. Todos alimentan los meses y el total anual de la cuenta. Cada concepto conserva soporte y observaciones.</p>
  <?php foreach ($methodAcademy as $key=>$lesson): ?><details class="border-bottom py-2" data-method-academy="<?php echo $h($key); ?>"><summary><?php echo $h(BudgetAccountAnalysisService::METHODS[$key]); ?></summary><dl class="small mt-3 mb-2"><?php foreach (['definition'=>'Definición','use'=>'Cuándo usarlo','formula'=>'Fórmula','fields'=>'Qué significan los campos','example'=>'Ejemplo','scope'=>'Alcance y límites'] as $field=>$label): ?><dt><?php echo $label; ?></dt><dd><?php echo $h($lesson[$field]); ?></dd><?php endforeach; ?></dl></details><?php endforeach; ?>
  <h3 class="h6 mt-3">Reglas comunes a todos los métodos</h3>
  <ul class="small"><li><strong>Meses:</strong> los no seleccionados quedan en cero en ese concepto. Las filas de la misma cuenta se suman; evita duplicar un mismo gasto.</li><li><strong>Participación:</strong> 100 % reconoce todo el importe; 10 % reconoce su décima parte. No es el porcentaje de incremento.</li><li><strong>Periodicidad de pago:</strong> es informativa; no multiplica el gasto ni construye un flujo de caja separado.</li><li><strong>Valores:</strong> diligencia el importe que deba afectar la cuenta según su tratamiento; el formulario no calcula automáticamente impuestos, retenciones o IVA adicional.</li><li><strong>Vacío y cero:</strong> vacío indica dato pendiente; cero es un valor definido. «Sin presupuesto para este año» registra cero en todos los meses y exige fundamento.</li><li><strong>Vínculos a ingresos:</strong> usan el presupuesto vigente guardado del mismo año. Si cambia, los conceptos vinculados se recalculan; un importe manual no se vincula solo.</li><li><strong>Nombre de variable y observaciones:</strong> identifican y explican el concepto; no son fórmulas ejecutables ni modifican el cálculo.</li><li><strong>Guardar:</strong> el recálculo en pantalla es una propuesta. El resumen de cuentas toma los valores guardados. La nómina se calcula en su propio módulo para evitar duplicarla.</li></ul>
</details>
<?php endif; ?>
