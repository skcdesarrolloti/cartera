<?php if(isset($v['plan']['portfolio'],$v['result']['portfolio'])):$savedPortfolio=$v['plan']['portfolio']; ?>
<details class="mt-3"><summary>Cartera guardada: bases, observaciones y cierres</summary>
<p>Saldo inicial: <?= $money($savedPortfolio['opening']) ?> · Fuente: <?= $h($savedPortfolio['opening_source']) ?> · Comparabilidad declarada: <?= $savedPortfolio['scope_confirmed']?'Sí':'Pendiente' ?>.</p>
<p>Cierre de diciembre: <?= $money($v['result']['portfolio']['closing']) ?> · Variación anual: <?= $money($v['result']['portfolio']['variation']) ?> · Promedio mensual: <?= $money($v['result']['portfolio']['average']) ?>.</p>
<div class="scroll"><table class="table"><thead><tr><th>Mes</th><th>Inicial COP</th><th>Cobros ajenos COP</th><th>Cobros aplicables COP</th><th>Ajustes ± COP</th><th>Final COP</th><th>Observaciones / alertas</th></tr></thead><tbody>
<?php foreach($months as$m=>$label):$sp=$savedPortfolio['months'][$m];$sr=$v['result']['portfolio']['months'][$m]; ?><tr><th><?= $label ?></th><?php foreach(['opening','excluded_receipts','applied','adjustments','closing']as$k): ?><td><?= $money($sr[$k]) ?></td><?php endforeach ?><td><?= $h($sp['observations']) ?> <?= $h($sr['warning']) ?></td></tr><?php endforeach ?>
</tbody></table></div></details>
<?php else: ?><p class="pending p-2">Esta versión anterior no contiene el modelo mensual de cartera. Sus saldos no se reconstruyen como si hubieran sido guardados.</p><?php endif ?>
