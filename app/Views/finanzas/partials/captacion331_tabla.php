<?php
$escape331=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$months331=\App\Services\AdvisorReview::MONTHS;
?>
<div data-comparison331>
<?php if(!$comparison): ?><p>Elija un período con meses cerrados y dos años de historia disponibles.</p>
<?php else: ?>
<h3><?= $period?$months331[$period]:'Enero a '.mb_strtolower($months331[$last]) ?> · <?= $yr-1 ?> y <?= $yr ?> · Empresa consolidada</h3>
<?php if($selected331!==$yr): ?><p class="warn">El año seleccionado aún no tiene meses cerrados. Se muestra la última comparación disponible para planear <?= (int)$selected331 ?>.</p><?php endif ?>
<div data-controls333="<?= $escape331(json_encode($balances333??[],JSON_THROW_ON_ERROR)) ?>" data-base332="<?= $escape331(json_encode(array_map(static fn($c)=>$c['groups'],$comparison),JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)) ?>" data-year332="<?= (int)$yr ?>">
<div data-table332></div>
<div data-deals332 hidden>
<?php foreach(['rent'=>'Arriendos','sale'=>'Ventas','mixed'=>'Mixtos'] as $mode=>$title): ?>
<div data-line331="<?= $mode ?>">
<?php if($mode!=='mixed'): ?>
<h3>Negocios por fecha de ejecución · <?= $title ?></h3>
<?php foreach($comparison as $y=>$c):$deal=$c['deals'][$mode==='sale'?'venta':'arriendo']??null; ?>
<p><b><?= $y ?></b> · <?= !$deal?'Pendiente':$deal['count'].($mode==='sale'?' ventas propias confirmadas':' entregas de arriendo').($deal['complete']?'':' · detalle por conciliar') ?>
<?php if($mode==='sale'&&$deal): ?>
 · Propias por confirmar <?= $deal['unsigned']??'—' ?> · Externas <?= $deal['outside']??'—' ?> · Pendientes de clasificación <?= $deal['pending']??'—' ?>
<?php endif ?></p>
<?php endforeach ?>
<p>La ejecución puede incluir inmuebles captados en otros años y mixtos. <?= $mode==='sale'?'El resultado exige intermediación propia confirmada. Cero confirmadas no descarta operaciones pendientes de soporte.':'' ?> Falta vincular el contrato único con la fuente del inmueble para atribuir estos negocios. No divida los cierres del año entre las captaciones de la tabla.</p>
<?php else: ?><p>Un inmueble ofrecido en ambas modalidades se cuenta una vez aquí. Sus resultados por ejecución se consultan en la línea correspondiente.</p><?php endif ?>
</div>
<?php endforeach ?>
</div></div>
<?php endif ?>
</div>