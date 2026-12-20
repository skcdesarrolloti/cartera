<?php
$ticketFields=static function()use($requestToken,$requestScope,$h){?>
<input type="hidden" name="csrf" value="<?= $h($requestToken) ?>">
<input type="hidden" name="scope" value="<?= $h($requestScope) ?>">
<?php }; ?>
<section id="solicitudes" data-panel="solicitudes">
<h2><?= $isMarket?'Solicitudes de Arriendos y Ventas':($supervision?'Seguimiento del consultor':'Solicitudes y compromisos') ?> · <?= $h($months[$m]??'Todo el año') ?> <?= $year ?></h2>
<?php if($requestError):?><p class="warn"><?= $h($requestError) ?></p>
<?php else:?>
<p class="muted"><?= $isMarket?'Convierte cada necesidad en una estrategia con canal, zona y meta.':'Los pendientes de meses anteriores siguen visibles hasta su cierre.' ?></p>
<?php if(!$isMarket&&(!$supervision||$sales)&&$canRequest&&$m):?>
<form method="post" action="#solicitudes">
<?php $ticketFields(); ?>
<label><?= $supervision?'Compromiso medible del consultor':'¿Qué apoyo necesitas?' ?>
<textarea name="commercial[solicitud]" maxlength="500" required placeholder="<?= $supervision?'Acción, indicador y meta':'Barrio, tipo de inmueble, rango de precio y cantidad' ?>"></textarea></label>
<label>Fecha prevista<input type="date" name="commercial[plazo]" min="<?= sprintf('%04d-%02d-01',$year,$m) ?>" required></label>
<button><?= $supervision?'Asignar compromiso':'Solicitar apoyo a Mercadeo' ?></button>
</form>
<?php elseif(!$m||(!$id&&!$isMarket)):?><p>Para registrar avances elige un mes<?= $isMarket?'':' y un consultor' ?>.</p><?php endif ?>
<?php if(!$requests):?><p>Sin registros visibles para este filtro.</p><?php endif ?>
<?php foreach($requests as $req):
$editable=$m&&!$req['cierre']&&($isMarket||($supervision&&$sales&&$id&&$req['clase']==='Compromiso'));?>
<article>
<strong><?= $req['linea']==='venta'?'Ventas':'Arriendos' ?> · <?= $h($req['nombre']) ?> · <?= $h($req['clase']) ?> #<?= (int)$req['id'] ?></strong>
<p><?= $h($req['solicitud']) ?></p>
<p>Fecha prevista <?= $h($req['plazo']) ?> · <b><?= $h($req['estado']) ?></b></p>
<?php if($editable):?>
<form method="post" action="#solicitudes">
<?php $ticketFields(); ?>
<input type="hidden" name="commercial[id]" value="<?= (int)$req['id'] ?>">
<input type="hidden" name="commercial[version]" value="<?= (int)$req['version'] ?>">
<?php if($isMarket):?><label>Estrategia, canal y meta<textarea required maxlength="500" name="commercial[estrategia]"><?= $h($req['estrategia']) ?></textarea></label><?php endif ?>
<label>Avance compartido o evidencia al cerrar<textarea maxlength="500" name="commercial[evidencia]"><?= $h($req['evidencia']) ?></textarea></label>
<label>Estado<select name="commercial[estado]"><option>En curso</option><option>Cumplido</option></select></label>
<button>Guardar avance</button>
</form>
<?php else:?>
<?php if(($isMarket||$supervision)&&!empty($req['estrategia'])):?><p>Estrategia · <?= $h($req['estrategia']) ?></p><?php endif ?>
<?php if($req['evidencia']):?><p>Resultado · <?= $h($req['evidencia']) ?></p><?php endif ?>
<?php endif ?></article>
<?php endforeach;endif ?></section>
