<?php $h=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); ?>
<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Oportunidades actuales</title><style>body{max-width:820px;margin:4% auto;padding:20px;font:17px/1.55 system-ui;color:#173954}article{padding:15px 22px;background:#e6f6f3;border-radius:12px}a{color:#075f9d}</style>
<a href="?view=month&amp;advisor=<?= $id ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?>#desarrollo">Volver al informe</a>
<h1><?= $h($personName) ?> · Oportunidades al <?= $h($p['date']) ?></h1>
<p>Escenario con la brecha al cierre de <?= $h($period) ?>. Descuenta las entregas posteriores antes de fijar un nuevo objetivo.</p>
<article>Faltaban <?= $remaining ?> entregas y $<?= number_format($amount,0,',','.') ?>. De <?= $p['available'] ?> inmuebles disponibles de la empresa, <?= $p['eligible'] ?> tienen un canon de al menos $<?= number_format($p['minimum'],0,',','.') ?>.</article>
<h2><?= $p['active'] ?> búsquedas en gestión</h2>
<?php foreach([$p['states'],$p['types']] as $items):?><p><?php foreach($items as $label=>$n):?><?= $h($label) ?> (<?= $n ?>) · <?php endforeach ?></p><?php endforeach ?>
<p>Con barrio pedido · <?= $p['asked'] ?>. Con tope registrado · <?= $p['priced'] ?>. Con tope suficiente para el promedio · <?= $p['budget'] ?>.</p>
<p>Con oferta compatible por tipo, barrio y tope · <?= $p['matched'] ?>. De ellas, con opción que alcanza el canon promedio necesario · <?= $p['high'] ?>.</p>
<p>Solo búsquedas creadas este año. Última tarea por búsqueda, sin postergadas, cerradas ni entregadas. Un inmueble puede servir a varias búsquedas. Los campos ausentes impiden confirmar compatibilidad. Verifica disponibilidad, condiciones y fecha con ambas partes.</p></html>