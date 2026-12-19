<?php
use App\Services\DistrictCoverage;
$kind=$kind??'';
$supply=$supply??[];
if(($j['valid']??null)!==$t['tasks']||empty($ev['profiles'])): ?>
<section id="q4"><p class="note">Falta conciliar las búsquedas del período. No se generan prioridades.</p></section>
<?php return; endif;
$districts=DistrictCoverage::cross($supply,$ev['profiles'],$kind);
$summary=$supply['tot']??null;
$pairs=[];
foreach($districts as $row)foreach($row['pairs'] as $pair)$pairs[]=$pair;
usort($pairs,static fn($a,$b)=>[$b['asked'],$b['n']]<=>[$a['asked'],$a['n']]?:strcmp($a['zone'],$b['zone']));
$selected=array_filter($ev['profiles'],static fn($profile)=>$kind===''||DistrictCoverage::key($kind)===DistrictCoverage::key($profile['type']));
$asked=count(array_filter($selected,static fn($p)=>!empty($p['asked'])));
?>
<section id="q4"><h2>Cobertura histórica · <?= $h($kind?:'Todos los tipos') ?></h2>
<p>Inventario de la empresa al <?= (new DateTimeImmutable(sprintf('%04d-%02d-01',$year,$month?:$cut)))->format('t/m/Y') ?> · Demanda de <?= $h($who) ?> en el período seleccionado.</p>
<?php if($summary): ?>
<div class="cards">
<div>Disponibles para arriendo <?= $help('Arriendo exclusivo y mixtos publicados sin contrato vigente. Se excluyen ventas exclusivas y se cuenta cada referencia una sola vez.') ?><b><?= $num($summary['rent']+$summary['both']-$summary['occupiedMix']) ?></b></div>
<div>Arrendados al corte<b><?= $num($summary['leased']) ?></b></div>
<div>Disponibilidad incierta <?= $help('Arriendos o mixtos sin contrato vigente con fechas insuficientes. Se excluyen de los disponibles.') ?><b><?= $num($summary['uncertainRent']) ?></b></div>
<div>Búsquedas con barrio pedido<b><?= $num($asked) ?> de <?= $num(count($selected)) ?></b></div>
</div>
<details><summary>Conciliar con Reportes · oferta y contratos</summary>
<p>Reportes devuelve <?= $num($supply['raw']['rent']) ?> publicaciones exclusivas y <?= $num($supply['raw']['both']) ?> mixtas. Al depurar quedan <?= $num($summary['rent']) ?> exclusivas y <?= $num($summary['both']) ?> mixtas. Se excluyen <?= $num($summary['occupiedMix']) ?> mixtas arrendadas que siguen publicadas para venta.</p>
<p>Registros inciertos de todas las modalidades antes de depurar · <?= $num($supply['raw']['uncertain']) ?>. Referencias repetidas contadas una vez · <?= $h(implode(', ',$supply['repeated'])?:'Ninguna') ?>.</p></details>
<?php if(!$supply['full']): ?><p class="note">Historia parcial. No se clasifican faltantes.</p><?php endif ?>
<?php else: ?><p class="note">Cobertura histórica sin conciliar. No se generan prioridades.</p><?php endif ?>
<?php if(!$asked): ?><p class="note">No hay preferencias de barrio registradas para este filtro. Las menciones pueden corresponder al anuncio. Verifica la ubicación y el tipo con el cliente antes de fijar una meta.</p><?php endif ?>
<?php if($pairs): ?>
<h3>Dónde validar la captación <?= $help('Se ordena por pedidos explícitos sin negocio y luego por casos sin publicación conocida del mismo barrio y tipo el día de la búsqueda. Los intervalos inciertos quedan fuera. La ausencia de una publicación no demuestra el motivo de la pérdida.') ?></h3>
<div class="scroll"><table id="priorities"><thead><tr><th>Barrio</th><th>Tipo registrado</th><th>Sin negocio</th><th>Sin publicación ese día</th><th>De ellos, pedidos</th><th>Disponibles al corte</th><th>Próximo paso</th></tr></thead><tbody>
<?php foreach(array_slice($pairs,0,8) as $pair): ?>
<tr><td><?= $h($pair['zone']) ?></td><td><?= $h($pair['type']) ?></td><td><?= $pair['lost'] ?></td><td><b><?= $pair['n'] ?></b></td><td><?= $pair['asked'] ?></td><td><?= $pair['stock'] ?></td>
<td><?= $pair['stock']?'Revisar oferta actual':($pair['asked']?'Validar para captar':'Confirmar preferencia') ?></td></tr>
<?php endforeach ?></tbody></table></div>
<p class="next-step">Contrasta las notas con el barrio solicitado y el tope de canon. Si se confirma el interés, busca propietarios de ese tipo de inmueble. Si ya había oferta, revisa las cotizaciones y los tiempos de atención.</p>
<?php elseif($summary): ?><p>No hay búsquedas sin negocio con una brecha de publicación medible para este filtro.</p><?php endif ?>
<h3>Barrios y zonas</h3>
<div class="two"><label>Buscar barrio<input id="zoneSearch" type="search" placeholder="Manga, Crespo…"></label>
<label>Acción<select id="zoneAction"><option value="">Todas las acciones</option><?php foreach(array_unique(array_column($districts,'action')) as $action): ?><option><?= $h($action) ?></option><?php endforeach ?></select></label></div>
<p id="zoneCount" aria-live="polite"></p>
<div class="scroll"><table id="zoneTable"><thead><tr>
<th>Barrio</th><th>Disponibles</th><th>Arrendados</th><th>Inciertos</th>
<th>Pedidos <?= $help('Barrio solicitado en el formulario. Cada búsqueda cuenta una vez por barrio. No sumes zonas para contar clientes.') ?></th>
<th>Solo notas <?= $help('Menciones sin ese mismo barrio en el campo solicitado. Pueden ser referencias de un anuncio.') ?></th>
<th>Sin negocio <?= $help('Desistidas o rechazadas sin entrega vinculada. Las tres columnas siguientes distribuyen esos casos según el día en que comenzó la búsqueda.') ?></th>
<th>Con publicación</th><th>Sin publicación</th><th>Sin base</th><th>Tipos sin publicación</th><th>Acción sugerida</th></tr></thead><tbody>
<?php foreach($districts as $row): ?>
<tr><td><?= $h($row['name']) ?></td>
<?php foreach(['total','leased','uncertainRent','asked','notes','lost','listed','gap','unknown'] as $field): ?><td><?= $row[$field]??'—' ?></td><?php endforeach ?>
<td><?php foreach($row['pairs'] as $pair): ?><div><?= $h($pair['type']) ?> · <?= $pair['n'] ?></div><?php endforeach ?><?= !$row['pairs']?'—':'' ?></td><td><?= $h($row['action']) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<details><summary>Academia · Cómo se cruzan las fechas</summary>
<p>Reportes → Cobertura histórica reconstruye publicaciones, retiros, republicaciones y contratos. El inventario corresponde al último día del mes o al último mes cerrado del año. No se suman saldos mensuales.</p>
<p>Para cada búsqueda sin negocio se revisan los intervalos del mismo barrio y tipo en el día de creación del primer ticket del período. Basta una publicación en cualquier momento de ese día. No se comprueba que el inmueble encajara en precio, condiciones o disponibilidad exacta. Las filas sin tipo, fecha, equivalencia de barrio o intervalo fiable quedan sin base.</p>
<p>Los registros de venta exclusiva no participan. Un inmueble mixto arrendado puede seguir anunciado. En cada zona se cuentan por separado los pedidos y las menciones. Una búsqueda puede mencionar varias zonas. El tipo de la tarea puede describir el anuncio. El listado de evidencia inferior corresponde a todo el período.</p></details></section>
