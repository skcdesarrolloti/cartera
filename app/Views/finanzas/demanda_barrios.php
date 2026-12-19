<?php
use App\Services\DistrictCoverage;
$kind=$kind??'';
$supply=$supply??[];
$complete=isset($supply['stock']['rent'],$supply['stock']['both']);
$districts=DistrictCoverage::cross($supply,$ev['profiles'],$kind);
?>
<section id="q4"><h2>Cobertura y demanda · <?= $h($kind?:'Todos los tipos') ?></h2>
<p><?= $num($stats['zones']) ?> de <?= $num($stats['total']) ?> búsquedas del período con barrio solicitado en el formulario, antes de filtrar por tipo.</p>
<?php if(!$complete): ?><p class="note">Oferta sin conciliar. Una raya indica información pendiente.</p><?php endif ?>
<p>Oferta de toda la empresa al corte de <?= $months[$month?:$cut] ?> de <?= $year ?> según Reportes. Las búsquedas corresponden a <?= $h($who) ?>.</p>
<p class="next-step">Primero confirma las menciones en los tickets. Donde falte oferta, prueba una campaña de búsqueda de interesados y registra el barrio, el tipo y el tope antes de captar.</p>
<?php
$priorities=array_values(array_filter($districts,static fn($r)=>$r['action']==='Validar zona sin oferta'));
if($priorities): ?>
<h3>Sin publicaciones al corte · revisar primero</h3>
<div class="scroll"><table><thead><tr><th>Barrio</th><th>Menciones</th><th>Sin negocio</th><th>Tipo más frecuente en esos casos</th></tr></thead><tbody>
<?php foreach(array_slice($priorities,0,3) as $r): ?>
<tr><td><?= $h($r['name']) ?></td><td><?= $r['notes'] ?></td><td><?= $r['lost'] ?></td><td><?= $h(array_key_first($r['mix'])) ?> · <?= $num(max($r['mix'])) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<small>Orden por búsquedas sin negocio con mención de la zona. Verifica en el historial si el cliente pidió ese barrio y qué impidió cerrar. Una publicación anterior pudo haberse retirado.</small>
<?php endif ?>
<h3>Todos los barrios</h3>
<div class="two"><label>Buscar barrio<input id="zoneSearch" type="search" placeholder="Manga, Crespo…"></label>
<label>Acción<select id="zoneAction"><option value="">Todas las acciones</option><?php foreach(array_unique(array_column($districts,'action')) as $action): ?><option><?= $h($action) ?></option><?php endforeach ?></select></label></div>
<p id="zoneCount" aria-live="polite"></p>
<div class="scroll"><table id="zoneTable"><thead><tr>
<th>Barrio</th><th>Arriendo <?= $help('Inmuebles publicados exclusivamente para arriendo. Reportes → Oferta, con corte en el mes elegido. La API no certifica la disponibilidad exacta del día en que preguntó el cliente.') ?></th>
<th>Mixtos <?= $help('Publicados para arriendo o venta. La oferta para arrendar suma exclusivos y mixtos una vez. No incluye venta exclusiva ni contratos vigentes.') ?></th>
<th>Pedidos <?= $help('Búsquedas únicas con este barrio en el formulario del cliente. Una búsqueda puede incluir más de un barrio. No sumes las filas para contar clientes.') ?></th>
<th>Solo notas <?= $help('Menciones extraídas del texto sin ese mismo barrio en el formulario. Podrían describir un anuncio. No son solicitudes confirmadas.') ?></th>
<th>Sin negocio <?= $help('Entre pedidos y menciones, búsquedas desistidas o rechazadas sin entrega vinculada. No implica que faltara inventario.') ?></th>
<th>Tipos por validar <?= $help('Tipo registrado en las búsquedas sin negocio de la fila. Confirmar que sea el solicitado y no el del anuncio. Cada búsqueda aporta un tipo, usando el último ticket.') ?></th><th>Acción sugerida</th></tr></thead><tbody>
<?php foreach($districts as $row): ?>
<tr><td><?= $h($row['name']) ?></td><td><?= $row['rent']??'—' ?></td><td><?= $row['both']??'—' ?></td>
<td><?= $row['asked'] ?></td><td><?= $row['notes'] ?></td><td><?= $row['lost'] ?></td>
<td><?php foreach($row['mix'] as $typeName=>$n): ?><div><?= $h($typeName) ?> · <?= $n ?></div><?php endforeach ?><?= !$row['mix']?'—':'' ?></td><td><?= $h($row['action']) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<details><summary>Fuentes y límites del cruce</summary>
<p>Reportes · Directorio de barrios, oferta publicada y detalle de tareas. El directorio puede incluir zonas fuera de Cartagena. Se unen nombres sin distinguir tildes, mayúsculas ni la separación de Castillo Grande. Los nombres sin equivalencia pueden aparecer separados. Un cero indica ausencia de registros coincidentes.</p>
<p>La oferta incluye publicaciones de años anteriores devueltas al corte. No reconstruye los retiros históricos. Los contratos arrendados y las viviendas DANE del mapa no están en este cruce. Al elegir un tipo se excluyen las búsquedas sin tipo confirmado en el campo correspondiente. El detalle de tickets inferior permite revisar las evidencias de todo el período.</p></details></section>
