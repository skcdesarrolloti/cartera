<?php
$number=static fn($n)=>number_format($n,0,',','.');
$label=$sales?'Ventas':'Arriendos';
$search=$profile['search']??null;
$closed=$cut && $m<=$cut;
$range=$m?$months[$m]:($cut && $cut<12?'Enero a '.mb_strtolower($months[$cut]):'Todo el año');
$budget=$sales?'Precio de compra':'Canon mensual';
?>
<section id="caracterizacion">
<style>
#caracterizacion .profile-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,265px),1fr));gap:16px;margin:16px 0}
#caracterizacion article{padding:14px;border:1px solid #dae6ef;border-radius:10px}
#caracterizacion .metric{display:flex;justify-content:space-between;gap:8px;align-items:baseline}
#caracterizacion .metric strong{white-space:nowrap}
#caracterizacion progress{display:block;width:100%;height:10px;accent-color:#008477;margin:3px 0 10px}
#caracterizacion h3{margin-top:12px}
#caracterizacion nav{margin-bottom:16px}
</style>
<nav aria-label="Línea de demanda">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $key=>$name):?>
<a class="btn <?= $line===$key?'active':'' ?>" <?= $line===$key?'aria-current="page"':'' ?> href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','line'=>$key,'year'=>$year,'month'=>$m,'advisor'=>$selectedAdvisor])) ?>#caracterizacion"><?= $name ?></a>
<?php endforeach ?>
</nav>
<h2>2.1 Caracterización de la demanda · <?= $label ?> · <?= $h($range) ?> <?= $year ?></h2>
<?php if(!$closed):?>
<p class="warn">Este período aún no tiene cierre. Selecciona un mes cerrado para consultar la demanda registrada.</p>
<?php elseif(!$profile):?>
<p class="warn">Reportes no entregó una base verificable para este período. Vuelve a consultar.</p>
<?php else:?>
<p class="muted">Reportes Gerenciales · Tareas creadas en el período seleccionado. Solo se incluyen meses cerrados.</p>
<?php if($search): $total=$search['count'];?>
<div class="cards">
<div class="card">Búsquedas únicas<b><?= $number($total) ?></b></div>
<div class="card">Tipo pedido<b><?= $number($search['typed']) ?></b></div>
<div class="card">Con barrio pedido<b><?= $number($search['located']) ?></b></div>
<div class="card">Con tope en COP<b><?= $number($search['priced']) ?></b></div>
<div class="card">Con los tres datos¹<b><?= $number($search['complete']) ?></b></div>
</div>
<p><small>¹ Incluye a quienes aceptan cualquier barrio (<?= $search['open'] ?>). <?= $number($total-$search['located']-$search['open']) ?> búsquedas sin ubicación definida.</small></p>
<?php if($total):?>
<h3>Qué pide el cliente</h3>
<div class="scroll" style="max-height:320px"><table>
<thead><tr><th>Tipo pedido</th><th>Barrios alternativos</th><th>Búsquedas</th><th><?= $budget ?> · mediana del tope</th><th>Con tope</th></tr></thead><tbody>
<?php foreach($search['segments'] as $segment):?>
<tr><td><?= $h($segment['type']) ?></td><td class="wrap"><?= $h($segment['area']) ?></td><td><?= $segment['count'] ?></td><td><?= $money($segment['median']) ?></td><td><?= $segment['priced'] ?> de <?= $segment['count'] ?></td></tr>
<?php endforeach ?>
</tbody></table></div>
<?php if($search['zones']):?>
<details><summary>Barrios aceptados · una búsqueda puede mencionar varios</summary>
<p>Los conteos por barrio se superponen. Usa el cuadro anterior para contar búsquedas.</p>
<div class="scroll" style="max-height:260px"><table><tr><th>Barrio</th><th>Búsquedas</th></tr>
<?php foreach($search['zones'] as $zone):?><tr><td><?= $h($zone['name']) ?></td><td><?= $zone['count'] ?></td></tr><?php endforeach ?>
</table></div></details>
<?php endif ?>
<p><strong>Para Mercadeo</strong> · <?= $total>$search['complete']?'Coordina con Comercial la confirmación de los datos faltantes en '.$number($total-$search['complete']).' búsquedas antes de segmentar campañas.':'Prioriza los perfiles más frecuentes y adapta los mensajes al presupuesto registrado.' ?></p>
<?php if($sales&&!$search['priced']):?><p class="warn">Precio máximo de compra pendiente. Se requiere el presupuesto del comprador en COP.</p><?php endif ?>
<?php endif ?>
<?php else:?>
<p class="warn">Búsquedas únicas, barrios y presupuestos pendientes de verificar en el detalle de la API. Solo se muestra la actividad registrada.</p>
<?php endif ?>
<?php if(isset($profile['tasks'])): $tasks=$profile['tasks'];?>
<h3>Actividad registrada · <?= $number($tasks) ?> tareas de <?= $sales?'venta':'arriendo' ?></h3>
<p class="muted">Una búsqueda puede generar varias tareas. El tipo puede venir del anuncio. El medio corresponde al registro de la tarea.</p>
<?php if($tasks):?>
<div class="profile-grid">
<?php foreach($profile['groups'] as $title=>$group):?>
<article><h3><?= $h($title) ?></h3>
<?php $rank=0;foreach($group as $category=>$n):if(++$rank===4):?><details><summary>Ver <?= count($group)-3 ?> más</summary><?php endif ?>
<div class="metric"><span><?= $h($category) ?></span><strong><?= $number($n) ?> · <?= number_format(100*$n/$tasks,1,',','.') ?> %</strong></div>
<progress aria-label="<?= $h($category) ?>" value="<?= $n ?>" max="<?= $tasks ?>"></progress>
<?php endforeach; if($rank>3):?></details><?php endif ?>
</article>
<?php endforeach ?>
</div>
<?php if($profile['groups']):?>
<p><strong>Cómo usarlo</strong> · <?= $sales?'Separa las campañas para habitar y para invertir. Confirma el precio total de compra antes de segmentar.':'Diferencia vivienda y comercio en los anuncios. Confirma el canon máximo y si incluye administración.' ?></p>
<?php endif; endif; else:?><p>Actividad por tarea pendiente de conciliación.</p><?php endif ?>
<details><summary>¿De dónde salen los datos?</summary>
<p>El detalle de conversión de tickets filtra solicitudes de clientes y excluye captaciones, recaptaciones y duplicados. Se toma la tarea más reciente del período por identificador de búsqueda. Se conservan juntos los barrios alternativos. El tope central se calcula solo con presupuestos registrados en pesos, sin usar el precio del anuncio.</p>
<p>El resumen de tickets incluye todos los estados del tema seleccionado. Cada porcentaje divide las tareas de la categoría entre el total de tareas de la línea. Solo se muestran distribuciones que suman ese total.</p></details>
<?php endif ?>
</section>
