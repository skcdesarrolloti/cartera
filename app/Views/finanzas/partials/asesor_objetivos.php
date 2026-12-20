<?php
$objectives=\App\Services\AdvisorGrowth::objectives($data);
$routePlan=$objectives['plan'];
?>
<?php if(!empty($data['coverage2027'])): ?>
<details><summary>Presupuesto 2027 · revisar metas cargadas y pendientes</summary>
<p>Registros mensuales por consultor en el dashboard, incluidos los meses con cero explícito. Las salidas se miden por responsable de empresa. La cobertura verifica presencia, no exigibilidad.</p>
<div class="scroll"><table><tr><th>Indicador</th><th>Registros / esperados</th><th>Estado</th></tr>
<?php foreach($data['coverage2027'] as $label=>[$loaded,$expected]): ?>
<tr><td><?= $h($label) ?></td><td><?= $loaded ?> / <?= $expected ?></td><td class="<?= $loaded<$expected?'warn':'' ?>"><?= $loaded===$expected?'Cargado':($loaded?'Parcial':'Sin asignar') ?></td></tr>
<?php endforeach ?></table></div></details>
<?php endif ?>
<h2>Objetivos de arriendo · <?= $h($data['period']) ?></h2>
<div class="cards">
<?php foreach($objectives['metrics'] as $label=>$value): ?>
<div class="card"><?= $h($label) ?><b><?= $h($value) ?></b></div>
<?php endforeach ?>
</div>
<p>Entregas frente a la meta · tareas con estudio sobre tareas · entregas previstas por estudio · entregas por consultor activo al mes.</p>
<?php if($objectives['gap']):?>
<p class="warn">Revisar el 20 % piloto. Exige <?= $objectives['required'] ?> tareas distintas con estudio. Con <?= $routePlan['studies'] ?> estudios faltarían al menos <?= $objectives['gap'] ?> si todos corresponden a estas tareas. La tasa de estudios por tarea cuenta solicitudes repetidas.</p>
<?php endif ?>
<div class="cards">
<?php foreach(\App\Services\AdvisorDevelopment::SERVICE as [$label,$target]):?>
<div class="card"><?= $h($label) ?><b><?= $target ?> %</b>Objetivo piloto · horas hábiles</div>
<?php endforeach ?>
</div>
<p>Primera gestión y cotización desde la creación. Retoma desde la cotización. Revisar con Supervisión tras 16 horas hábiles sin avance.</p>
