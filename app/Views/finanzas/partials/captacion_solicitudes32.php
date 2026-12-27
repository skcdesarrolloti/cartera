<div id="estrategia" data-source="arriendo">
<h3>Solicitudes y cobertura · Arriendos · <?= $h($periodLabel) ?></h3>
<?php if($message):?><p class="warn"><?= $h($message) ?></p><?php endif ?>
<p>Esta consulta usa los requisitos registrados por los clientes en el período elegido. Una publicación compatible por zona y tipo puede no estar cotizable o superar su presupuesto. No sume las solicitudes al objetivo.</p>
<div class="cards">
<div class="card">Búsquedas únicas<b><?= $coverage['n']??'Pendiente' ?></b></div>
<div class="card">Fichas completas<b><?= $coverage?\App\Services\AdvisorReview::pct($coverage['full'],$coverage['n']):'Pendiente' ?></b></div>
<div class="card">Sin oferta por zona y tipo<b><?= $coverage&&$coverage['measured']?$coverage['gap'].' de '.$coverage['measured']:'Pendiente' ?></b></div>
<div class="card">Publicados hoy · arriendo y mixtos<b><?= $portfolio['count']??'Pendiente' ?></b></div>
</div>
<?php if(!$coverage||!$coverage['n']):?><p class="warn">Sin demanda conciliada para este corte. La oferta publicada hoy se consulta por separado.</p>
<?php if($historyYear!==$year):?><a class="btn" href="<?= $h('?'.http_build_query(['view'=>'markets','operation'=>'arriendo','line'=>'arriendo','year'=>$historyYear,'month'=>$m,'advisor'=>$selectedAdvisor,'tab32'=>2,'sub32'=>'requests']).'#objetivo-oferta') ?>">Ver solicitudes de <?= (int)$historyYear ?></a><?php endif ?>
<?php else:?>
<p>Por completar · <?= $coverage['unknown']['Barrio pedido']??0 ?> sin barrio, <?= $coverage['unknown']['Tipo solicitado']??0 ?> sin tipo y <?= $coverage['unknown']['Presupuesto']??0 ?> sin presupuesto. Una búsqueda puede tener varios faltantes.</p>
<?php endif ?>
<?php require __DIR__.'/mercados_prioridades.php'; ?>
<?php if(!empty($portfolio['mix']['barrio'])):?><p><b>Mayor oferta actual</b> · <?php foreach(array_slice($portfolio['mix']['barrio'],0,4,true) as $zone=>$n):?><?= $h($zone) ?> (<?= $n ?>)  <?php endforeach ?></p><?php endif ?>
<nav><a href="#inventario">Ver inventario</a><?php if(empty($marketData['through'])):?><a href="<?= $h($demandUrl('barrios')) ?>">Cobertura por barrio</a><?php endif ?></nav>
</div>
