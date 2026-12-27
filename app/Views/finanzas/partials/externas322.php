<?php $data322=\App\Services\ExternalSales322::load((int)$r->query('externas322')); ?>
<!doctype html><html lang="es"><meta charset="utf-8"><title>3.2.2 · Ventas de terceros</title>
<style>body{font:15px system-ui;color:#133756}th,td{padding:6px;border-bottom:1px solid #ddd}th{position:sticky;top:0;background:#e3f5f4}</style>
<h2>3.2.2 · Ventas de terceros · <?= (int)$r->query('externas322') ?></h2>
<p>Registros externos · <?= (int)($data322['total']??0) ?> · Cobertura <?= empty($data322['valid'])?'pendiente':'recibida' ?>. Precio de ficha en COP. Las cifras observadas pueden ser parciales. El guion indica información sin verificar.</p>
<table><thead><tr><?php foreach(['Código','Fecha','Vendedor','Motivo','Barrio','Tipo','Modalidad','Precio','Días último tramo','Tareas del período','Desde','Hasta','Interesados','Observados','Toques','Observados','Cotizaciones','Observadas','Visitas','Observadas','Ofertas','Observadas','Días del período','Inciertos','Tramos','Consultas únicas del período'] as $label): ?><th><?= $label ?></th><?php endforeach ?></tr></thead>
<tbody><?php foreach($data322['out']??[] as $row): ?><tr><?php foreach($row as $value): ?><td><?= htmlspecialchars(is_bool($value)?(string)(int)$value:(string)($value??'—'),ENT_QUOTES,'UTF-8') ?></td><?php endforeach ?></tr><?php endforeach ?></tbody></table></html>
