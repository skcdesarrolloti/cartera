<section id="origenes">
<h2>Origen de las captaciones nuevas · <?= $h($periodLabel) ?></h2>
<p>Fecha de publicación en Reportes. Los mixtos cuentan una vez en Arriendo. La procedencia del inmueble y el origen de una precaptación pueden ser distintos.</p>
<?php foreach(['Arriendo y mixtos'=>'Arrendado','Solo venta'=>'Vendido'] as $group=>$state):
$stats=$marketData['origins'][$group]??null; ?>
<h3><?= $group ?></h3>
<?php if(!$stats): ?><p class="warn">Sin datos conciliados para el período seleccionado.</p><?php continue;endif ?>
<div class="cards">
<div class="card">Captaciones nuevas<b><?= $stats['total'] ?></b></div>
<div class="card">Mismo período de <?= $year-1 ?><b><?= $stats['previous']??'Pendiente' ?></b></div>
<div class="card">Referidos · tres categorías<b><?= $stats['referrals'] ?> · <?= \App\Services\AdvisorReview::pct($stats['referrals'],$stats['total']) ?></b></div>
<div class="card">Estado actual · <?= $state ?><b><?= $stats['linked']??'Pendiente' ?></b></div>
</div>
<?php if($stats['total']): [$leader,$volume]=$stats['items'][0]; ?>
<p><strong><?= $h($leader) ?> · <?= $volume ?> captaciones.</strong> <?= $leader==='Sin identificar'?'Completar la procedencia antes de invertir.':'Es el mayor volumen registrado. Verifica si puede aportar el tipo y barrio solicitados antes de ampliar la campaña.' ?></p>
<?php endif ?>
<?php if($stats['items']): ?>
<div class="scroll"><table><thead><tr><th>Procedencia</th><th><?= $year-1 ?></th><th><?= $year ?></th><th>Cambio</th><th>Participación</th><th><?= $state ?> hoy</th></tr></thead><tbody>
<?php foreach($stats['items'] as [$originName,$n,$prior,$currentState]): ?>
<tr><th scope="row"><?= $h($originName) ?></th><td><?= $prior??'—' ?></td><td><?= $n ?></td><td><?= $prior===null?'—':sprintf('%+d',$n-$prior) ?></td>
<td><?php if($stats['total']):?><meter min="0" max="<?= $stats['total'] ?>" value="<?= $n ?>" aria-label="<?= $h($originName) ?>"></meter> <?php endif ?><?= \App\Services\AdvisorReview::pct($n,$stats['total']) ?></td><td><?= $currentState??'—' ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php endif;endforeach ?>
<details><summary>Cómo interpretar los canales</summary><p>Referidos agrupa la categoría general, propietarios e inquilinos. Se comparan los mismos meses en ambos años. En el mes en curso se aplica un corte parcial al mismo día. La situación actual de una ficha puede cambiar. Para evaluar una campaña, identifica los contratos únicos y el gasto de esa campaña a 30 y 60 días.</p></details>
<a class="btn" href="#estrategia">Volver a las prioridades</a> <a class="btn" href="#solicitudes">Revisar solicitudes y compromisos</a>
</section>
