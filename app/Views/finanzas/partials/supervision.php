<section id="equipo"><h2>Reuniones individuales · <?= $h($months[$m]??'Todo el año') ?> <?= $year ?></h2>
<p>Elige a quién vas a acompañar. Para revisar un informe selecciona un mes cerrado. Los acuerdos con Mercadeo se registran por separado.</p>
<?php if(!empty($manager)&&empty($personalLine)):?><p><a class="btn" href="#control-diario">Control diario · Tickets, presupuestos y descartes</a></p><?php endif ?>
<nav><a class="btn" href="?view=supervision&amp;year=<?= $year ?>&amp;month=<?= $m ?>&amp;advisor=0" <?= !$id?'aria-current="true"':'' ?>>Equipo completo</a>
<?php foreach($team as $pid=>$member):?><a class="btn" <?= $pid===$id?'aria-current="true"':'' ?> href="?view=supervision&amp;advisor=<?= $pid ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?>#desarrollo"><?= $h($member['name']) ?></a><?php endforeach ?></nav></section>
<?php require __DIR__.'/mercados_acuerdos.php'; ?>
<?php if($id&&$m)require __DIR__.'/asesor_desarrollo.php'; ?>