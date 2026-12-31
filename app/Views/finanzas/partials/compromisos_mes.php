<?php
use App\Repositories\MonthlyCommitments as Pair;
$pairUrl=static fn($d,$mode)=>'?'.http_build_query(['view'=>$mode,'line'=>$line,'advisor'=>$id,'year'=>$d->format('Y'),'month'=>$d->format('n')]).'#compromisos-mes';
?>
<section id="compromisos-mes" data-panel="compromisos-mes" style="scroll-margin-top:210px">
<h2>Compromisos del mes · <?= $h($pairName) ?> · <?= $sales?'Ventas':'Arriendos' ?> · <?= $h($pairMonth) ?></h2>
<?php if(!empty($pairError)):?><p class="warn">No fue posible consultar los compromisos. Actualiza antes de continuar.</p>
<?php else:?>
<p>En la reunión acuerden qué hará el consultor y qué ayuda recibirá. Indiquen el resultado esperado y cómo comprobarlo. Los dos acuerdos se comparten en el informe individual.</p>
<?php if(isset($_GET['pairSaved'])):?><p role="status">Consulta abajo la última versión guardada.</p><?php endif ?>
<?php foreach(['review'=>$pairPrior,'plan'=>$pairCurrent] as $modePair=>$pairRecord):
$isPrior=$modePair==='review';
$canChange=$pairEdit&&($isPrior||!isset($pairRecord['items']['consultor']['result'])); ?>
<h3><?= $isPrior?'Seguimiento de lo acordado en '.$pairPrev:'Dos compromisos para '.$pairNext->format('Y-m') ?></h3>
<?php if(!$pairRecord['version']&&(!$canChange||$isPrior)):?><p>Sin compromisos registrados para este período.</p><?php continue;endif ?>
<form method="post" action="<?= $h($pairUrl($pairDate,'supervision')) ?>">
<input type="hidden" name="pair" value="<?= $modePair ?>">
<input type="hidden" name="version" value="<?= $pairRecord['version'] ?>">
<input type="hidden" name="csrf" value="<?= $canChange?$h($csrf):'' ?>">
<input type="hidden" name="scope" value="<?= $h($pairScope) ?>">
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(300px,100%),1fr));gap:12px">
<?php foreach(Pair::ROLES as $keyPair=>$titlePair):$itemPair=$pairRecord['items'][$keyPair]??[];$fieldPair="items[$keyPair]";?>
<fieldset style="min-width:0;background:#f3f8fa;border:1px solid #cadde8;border-radius:8px;overflow-wrap:anywhere"><legend><strong><?= $titlePair ?></strong></legend>
<?php if(!$isPrior&&$canChange):?>
<label>Responsable <input style="width:100%;padding:7px" <?= $keyPair==='consultor'?'readonly':'required maxlength="80"' ?> name="<?= $fieldPair ?>[owner]" value="<?= $h($keyPair==='consultor'?$pairName:($itemPair['owner']??'')) ?>" placeholder="Nombre y cargo de quien apoyará"></label>
<label>Acción y resultado esperado<textarea required maxlength="240" name="<?= $fieldPair ?>[action]" placeholder="<?= $keyPair==='consultor'?'Ej. Retomar cinco solicitudes y registrar las visitas realizadas.':'Ej. Llamar a los clientes que pidieron ayuda y entregar alternativas al consultor.' ?>"><?= $h($itemPair['action']??'') ?></textarea></label>
<label>Fecha límite <input type="date" required min="<?= $pairNext->format('Y-m-d') ?>" max="<?= $pairNext->format('Y-m-t') ?>" name="<?= $fieldPair ?>[date]" value="<?= $h($itemPair['date']??'') ?>"></label>
<?php else:?>
<p><strong><?= $h($itemPair['owner']) ?></strong> · <?= $h($itemPair['date']) ?></p><p><?= $h($itemPair['action']) ?></p>
<?php if($canChange):?>
<label>Estado <select name="<?= $fieldPair ?>[state]"><?php foreach(Pair::STATES as $codePair=>$statePair):?><option value="<?= $codePair ?>" <?= ($itemPair['state']??'pending')===$codePair?'selected':'' ?>><?= $statePair ?></option><?php endforeach ?></select></label>
<label>Resultado, evidencia o próximo paso<textarea required maxlength="240" name="<?= $fieldPair ?>[result]"><?= $h($itemPair['result']??'') ?></textarea></label>
<?php elseif($isPrior):?><p><?= isset($itemPair['result'])?$h(Pair::STATES[$itemPair['state']].' · '.$itemPair['result']):'Pendiente de revisión' ?></p><?php endif;endif ?>
</fieldset><?php endforeach ?></div>
<?php if($canChange):?><button type="submit" style="margin-top:10px"><?= $isPrior?'Guardar seguimiento':'Guardar los dos compromisos' ?></button><?php endif ?>
</form>
<?php endforeach ?>
<p><?= $pairEdit?'Guarda cada bloque antes de continuar. ':'' ?>Las ediciones anteriores del PDF conservan su contenido.<?= !$sales?' Para ver cambios recientes elige Datos actuales al descargar.':'' ?></p>
<?php if($pairNext->format('Y')<=2027):?><a href="<?= $h($pairUrl($pairNext,$supervision?'supervision':'month')) ?>">Ver seguimiento en <?= $pairNext->format('m/Y') ?></a><?php endif ?>
<?php endif ?>
</section>
