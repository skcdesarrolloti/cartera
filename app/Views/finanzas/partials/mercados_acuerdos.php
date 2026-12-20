<section id="acuerdos">
<?php if(!$mayUpdate):?><p>Los acuerdos están disponibles para los perfiles de Mercadeo, Supervisión y Gerencia.</p></section><?php return;endif ?>
<h2>Compromisos con Mercadeo</h2>
<p><?= $supervision&&$id?'Consultor elegido y compromisos generales':'Toda la empresa' ?> · Incluye pendientes de meses anteriores. Aquí solo aparecen acciones compartidas, sin el acta privada.</p>
<?php if($marketError):?><p class="warn"><?= $h($marketError) ?></p><?php endif ?>
<?php if($supervision&&$manager):?>
<?php if(!$m):?><p class="warn">Selecciona un mes para registrar un acuerdo con Mercadeo.</p>
<?php else:?>
<details <?= $marketError?'open':'' ?>><summary>Nuevo compromiso · <?= $h($team[$id]['name']??'Toda la empresa') ?></summary>
<form method="post" action="#acuerdos">
<input type="hidden" name="csrf" value="<?= $h($boardCsrf) ?>"><input type="hidden" name="context" value="<?= $h("$year-$m-$selectedAdvisor-$requested") ?>">
<label>Acción, indicador y meta<textarea required maxlength="500" name="board[action]" placeholder="Ejemplo: verificar cinco apartamentos en Manga, con tope y fecha de disponibilidad."><?= $h($input['action']??'') ?></textarea></label>
<div class="board-form"><label>Responsable<input required name="board[owner]" maxlength="100" value="<?= $h($input['owner']??'') ?>"></label>
<label>Fecha límite<input required name="board[due]" type="date" value="<?= $h($input['due']??'') ?>"></label>
<button>Guardar para Mercadeo</button></div></form></details>
<?php endif;endif ?>
<?php $shown=0;foreach($marketRows as $row):
if($supervision&&$id&&$row['asesor']&&$id!==(int)$row['asesor'])continue;
$shown++;?>
<article><b><?= $h($team[$row['asesor']]['name']??'Empresa') ?> · <?= $h($row['estado']) ?></b>
<p><?= $h($row['accion']) ?></p><small><?= $h($row['responsable'].' · Vence '.$row['plazo'].' · Origen '.substr((string)$row['periodo'],4).'/'.substr((string)$row['periodo'],0,4)) ?></small>
<?php if($mayUpdate):?>
<form method="post" class="board-form" action="#acuerdos">
<input type="hidden" name="csrf" value="<?= $h($boardCsrf) ?>"><input type="hidden" name="context" value="<?= $h("$year-$m-$selectedAdvisor-$requested") ?>">
<input type="hidden" name="board[id]" value="<?= (int)$row['id'] ?>"><input type="hidden" name="board[version]" value="<?= (int)$row['version'] ?>">
<label>Estado<select name="board[state]"><?php foreach(\App\Repositories\MarketCommitments::STATES as $status):?><option <?= $status===$row['estado']?'selected':'' ?>><?= $status ?></option><?php endforeach ?></select></label>
<label>Avance o evidencia de cierre<input name="board[proof]" maxlength="500" value="<?= $h($row['evidencia']) ?>"></label><button>Actualizar avance</button></form>
<?php else:?><p><?= $h($row['evidencia']) ?></p><?php endif ?></article>
<?php endforeach;if(!$shown&&!$marketError):?><p class="muted">Sin acuerdos registrados para esta consulta.</p><?php endif ?>
</section>