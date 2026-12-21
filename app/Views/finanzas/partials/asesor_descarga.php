<?php
$private=!empty($supervision);
$choices=[];
$preferred='current';
foreach($versions as $snapshot){
    $saved=json_decode($snapshot['contenido'],true);
    if($private&&(!isset($saved['meeting'])||empty($saved['reviewed'])))continue;
    $num=(int)$snapshot['version'];
    if($m&&!$private&&$preferred==='current'&&!empty($saved['reviewed']))$preferred='v'.$num;
    $choices['v'.$num]=(!empty($saved['reviewed'])?'Revisado':'Guardado').' · v'.$num;
}
$choices['current']=$private?'Guía para la reunión':'Datos actuales';
?>
<form class="report-download screen-only" method="get">
<input type="hidden" name="view" value="month">
<input type="hidden" name="year" value="<?= $year ?>">
<input type="hidden" name="month" value="<?= $m ?>">
<input type="hidden" name="advisor" value="<?= $id ?>">
<?php if($private):?><input type="hidden" name="guide" value="1"><?php endif ?>
<?php if(count($choices)>1):?>
<select name="edition" aria-label="Versión del informe">
<?php foreach($choices as $value=>$caption):?><option value="<?= $h($value) ?>" <?= $value===$preferred?'selected':'' ?>><?= $h($caption) ?></option><?php endforeach ?>
</select>
<?php endif ?>
<input type="hidden" name="preview" value="<?= $h($nonce) ?>">
<button type="submit"><?= $private?'Descargar guía':'Descargar informe' ?> <?= $m?'mensual':'anual' ?> · PDF</button>
</form>
