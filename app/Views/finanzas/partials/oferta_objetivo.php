<?php
$targets=$insight['targets'];
$cop=static fn($v)=>'$'.number_format($v,0,',','.');
?>
<section id="objetivo-oferta">
<h2>Oferta objetivo · <?= $h($periodLabel) ?></h2>
<?php if($insight['needs']): ?>
<h3>Primero, validar las solicitudes registradas en 2027</h3>
<div class="scroll"><table><thead><tr><th>Barrios alternativos</th><th>Tipo</th><th>Tope</th><th>Pedidos</th><th>Opciones hasta el tope hoy</th><th>Acción</th></tr></thead><tbody>
<?php foreach($insight['needs'] as [$zones,$type,$limit,$state,$qty,$options,$unknown]):?>
<tr><td><?= $h($zones) ?></td><td><?= $h($type) ?></td><td><?= $limit?$cop($limit):'Confirmar' ?></td><td><?= $qty ?></td><td><?= $options??'Pendiente' ?></td><td><?= $options?'Validar y cotizar':($unknown||$options===null?'Confirmar precios':'Buscar una opción') ?></td></tr>
<?php endforeach ?></tbody></table></div>
<p>Una solicitud puede aceptar varias zonas. Comprueba las características y cruza opciones compartidas antes de encargar una captación.</p>
<?php else:?><p>Sin solicitudes de 2027 con barrio y tipo verificables para este período.</p><?php endif ?>
<h3>Prueba de captación · señales de <?= $m?$h($months[$m]).' 2026':'enero a '.mb_strtolower($months[$insight['reference']]??'…').' de 2026' ?></h3>
<?php if(!$targets):?><p class="warn">Sin base comparable o sin segmentos con tres consultas. No se asignan faltantes.</p>
<?php else:?>
<p>Inventario al <?= $h($live['date']) ?>. La propuesta orienta qué buscar dentro de las captaciones previstas. Valida primero el interés, el precio y el estrato.</p>
<details><summary>¿Cómo se calcula el objetivo?</summary>
<p>Contamos consultas asociadas a anuncios exclusivos, que pueden repetirse entre inmuebles. El rango aproxima el precio anunciado con la mediana de las fichas consultadas ±10 %. El estrato corresponde a la mayoría de entregas de arriendo de ese barrio y tipo en el período de referencia. Entre paréntesis figura la muestra. Una referencia histórica requiere confirmación con el cliente.</p>
<p>Hipótesis de trabajo con al menos tres consultas en el período. Una opción por cada cinco consultas mensuales promedio, redondeando hacia arriba, con máximo de tres. El faltante descuenta los inmuebles disponibles del tipo, zona y rango, incluidos los mixtos aptos. No valida estrato. No sumes meses ni líneas de negocio. Los barrios sin anuncios necesitan una prueba de demanda independiente.</p></details>
<label>Mostrar <select id="segment-filter"><option value="gap">Faltantes por validar</option><option value="all">Todos los segmentos</option></select></label>
<?php foreach(['arriendo'=>'Arriendo','venta'=>'Venta'] as $mode=>$title):?>
<h3><?= $title ?> · <?= $mode==='arriendo'?'canon mensual':'precio de venta' ?> en COP</h3>
<div class="scroll"><table><thead><tr><th>Barrio</th><th>Tipo</th><th>Estrato estimado</th><th>Rango orientativo</th><th>Consultas / anuncios</th><th>Objetivo</th><th>En rango</th><th>Buscar</th></tr></thead><tbody>
<?php foreach($targets as $seg):if($seg['op']!==$mode)continue; ?>
<tr data-segment="<?= $seg['gap']>0?'gap':'other' ?>"><td><?= $h($seg['zone']) ?></td><td><?= $h($seg['type']) ?></td><td><?= ($seg['stratum']??'Validar').($seg['cases']?' ('.$seg['cases'].')':'') ?></td><td><?= $seg['n']?$cop($seg['low']).' – '.$cop($seg['high']):'Por confirmar' ?></td><td><?= $seg['hits'].' / '.$seg['ads'] ?></td><td><?= $seg['goal'] ?></td><td><?= $seg['n']?$seg['available']:'—' ?></td><td><b><?= $seg['gap']??'Pendiente' ?></b><?= $seg['unknown']?' · validar '.$seg['unknown'].' sin precio':'' ?></td></tr>
<?php endforeach ?>
</tbody></table></div>
<?php endforeach ?>
<script>
(()=>{const select=document.getElementById('segment-filter');
const refresh=()=>document.querySelectorAll('#objetivo-oferta [data-segment]').forEach(row=>row.hidden=select.value==='gap'&&row.dataset.segment!=='gap');
select.addEventListener('change',refresh);refresh()})();
</script>
<?php endif ?>
</section>
