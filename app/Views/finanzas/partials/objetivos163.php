<?php if($year<2027): ?>
<p><a href="?view=markets&amp;focus=review&amp;panel16=1&amp;year=2027&amp;line=<?= $line ?>#objetivos163">Consultar las metas de inventario de 2027</a></p>
<?php else: ?>
<details id="objetivos163"><summary>Metas de inventario y penetración · <?= (int)$year ?> · <?= $line==='venta'?'Ventas':'Arriendos' ?></summary>
<?php if(!empty($status163)): ?><p role="status"><?= in_array($status163,['saved','territory'],true)?'Metas guardadas.':'No se guardaron los cambios. Revise la versión y los valores.' ?></p><?php endif ?>
<p>Guarde cada bloque antes de pasar al siguiente. Oferta y Competencia consultan estos valores. Cada grupo de composición debe sumar 100 %.</p>
<?php if(!isset($rotationRecords,$mixRecords,$valueRecords)): ?><p>Lectura pendiente. Actualice antes de editar.</p>
<?php else:
$central163=true;
$mixCanEdit=$edit314=!empty($manager)&&!empty($actor);
$mixNames=['arriendo'=>'Arriendos','venta'=>'Ventas'];
$mixLabels=['type'=>'Tipo de inmueble','use'=>'Destinación','stratum'=>'Estrato de vivienda'];
if($year===2027): ?>
<h4>Composición del inventario</h4>
<?php require __DIR__.'/meta163_mix.php'; ?>
<h4>Valor por segmento en COP</h4>
<?php require __DIR__.'/meta163_valor.php'; ?>
<script>
for(const box of document.querySelectorAll('#objetivos163 [data-sum31]')){
 const form=box.closest('form'),inputs=[...form.querySelectorAll('[data-field31="'+box.dataset.sum31+'"]')]
 function update(){
  const total=inputs.reduce((s,i)=>s+Math.round(100*i.value),0)
  box.textContent=(total/100)+' %'
  inputs[0].setCustomValidity(total===10000?'':'El grupo debe sumar 100 %')
 }
 form.addEventListener('input',update);form.addEventListener('reset',()=>setTimeout(update))
 form.addEventListener('invalid',e=>{if(inputs.includes(e.target))box.closest('details').open=true},true)
 update()
}
</script>
<?php endif;
require __DIR__.'/meta163_rotacion.php';
unset($central163);
endif ?>
</details>
<?php endif ?>
