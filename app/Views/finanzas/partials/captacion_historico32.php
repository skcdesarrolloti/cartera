<div id="historico-demanda" data-sub32="history" hidden>
<h3>Cobertura histórica de la oferta · <?= $h($periodLabel) ?></h3>
<p>La serie mensual corresponde al período elegido. En arriendo, una búsqueda cuenta una vez si se conoce el pedido. Basta una publicación del tipo solicitado en uno de los barrios aceptados ese día. En venta se cuentan tickets y la cobertura histórica del pedido sigue pendiente.</p>
<?php foreach(['arriendo','venta'] as $histLine32):
$rent32=$histLine32==='arriendo';
$monthly32=array_filter($insight['byMonth']??[],static fn($v)=>isset($v[$rent32?'rent':'sales']));
$signals32=array_filter($insight['signals']??[],static fn($v)=>$v[0]===$histLine32);
?>
<div data-source="<?= $histLine32 ?>">
<?php if($monthly32):?>
<div class="projection-scroll"><table class="plan-table"><thead><tr><th>Mes</th>
<?php if($rent32):?><th>Búsquedas de arriendo</th><th>Con zona y tipo medibles</th><th>Con publicación</th><th>Sin publicación</th>
<?php else:?><th>Tickets de venta</th><?php endif ?></tr></thead><tbody>
<?php foreach($monthly32 as $n=>$v32):
$measured32=($v32['listed']??0)+($v32['gap']??0);
$urlMonth32='?'.http_build_query(['view'=>'markets','line'=>$histLine32,'operation'=>$histLine32,'advisor'=>$selectedAdvisor,'year'=>$year,'month'=>(int)$n,'tab32'=>2,'sub32'=>'history']).'#objetivo-oferta';?>
<tr><td><a href="<?= $h($urlMonth32) ?>"><?= $h($months[$n]) ?></a></td>
<?php if($rent32):?><td><?= (int)$v32['rent'] ?></td><td><?= $measured32 ?></td><td><?= $measured32?($v32['listed']??0):'—' ?></td><td><?= $measured32?($v32['gap']??0):'—' ?></td>
<?php else:?><td><?= (int)$v32['sales'] ?></td><?php endif ?></tr>
<?php endforeach ?></tbody></table></div>
<?php else:?><p class="warn">Sin meses cerrados conciliados para esta línea y período. El balance puede usar un año anterior para planear.</p>
<?php if($historyYear!==$year):?><a class="btn" href="<?= $h('?'.http_build_query(['view'=>'markets','operation'=>$histLine32,'line'=>$histLine32,'year'=>$historyYear,'month'=>$m,'advisor'=>$selectedAdvisor,'tab32'=>2,'sub32'=>'history']).'#objetivo-oferta') ?>">Ver histórico de <?= (int)$historyYear ?></a><?php endif ?><?php endif ?>
<?php if($signals32):?>
<details><summary>Consultas de anuncios del período frente a las opciones actuales</summary>
<p>Incluye anuncios retirados y excluye mixtos del conteo de tareas. Tres o más tareas con dos opciones o menos sugieren revisar el perfil. Las opciones actuales todavía requieren validar su disponibilidad. El barrio del anuncio puede diferir del solicitado.</p>
<div class="projection-scroll pivot32"><table class="plan-table"><thead><tr><th>Barrio</th><th>Tipo</th><th>Tareas</th><th>Anuncios</th><th>Opciones hoy</th><th>Desde COP</th><th>Hasta COP</th><th>Revisión</th></tr></thead><tbody>
<?php foreach($signals32 as [,$zone32,$type32,$hits32,$listed32,$count32,$low32,$high32]):?>
<tr><td><?= $h($zone32) ?></td><td><?= $h($type32) ?></td><td><?= $hits32 ?></td><td><?= $listed32 ?></td><td><?= $count32??'—' ?></td><td><?= $money($low32) ?></td><td><?= $money($high32) ?></td><td><?= $count32===null?'Sin base':($hits32>=3&&$count32<=2?'Pocas alternativas':'—') ?></td></tr>
<?php endforeach ?></tbody></table></div></details>
<?php endif ?>
</div>
<?php endforeach ?>
</div>
