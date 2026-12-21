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
$pdfUrl=static fn($choice)=>'?'.http_build_query(
    ['view'=>'month','advisor'=>$id,'year'=>$year,'month'=>$m]
    +($private?['guide'=>1]:[])
    +($choice==='current'?['preview'=>$nonce]:['pdf'=>substr($choice,1)])
);
?>
<div class="report-download screen-only">
<?php if(count($choices)>1):?>
<select onchange="this.nextElementSibling.href=this.value" name="edition"  aria-label="Versión del informe">
<?php foreach($choices as $value=>$caption):?><option value="<?= $h($pdfUrl($value)) ?>" <?= $value===$preferred?'selected':'' ?>><?= $h($caption) ?></option><?php endforeach ?>
</select>
<?php endif ?>
<a class="btn" download href="<?= $h($pdfUrl($preferred)) ?>"><?= $private?'Descargar guía':'Descargar informe' ?> <?= $m?'mensual':'anual' ?> · PDF</a>
</div>
