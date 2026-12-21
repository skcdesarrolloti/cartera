<?php $weekly=$insight['weekly']??[]; ?>
<section id="invisible">
<h2>Demanda invisible · Informe semanal de Mercadeo</h2>
<?php if(!$weekly):?>
<p class="warn">Falta el inventario, el mapa o la base cerrada del período. Selecciona un período con información comparable.</p>
<?php else:?>
<p><b>Semana del <?= $h($weekly['week']) ?></b> · Oferta al <?= $weekly['date'] ?> · Consultas de <?= $h($weekly['base']) ?> de <?= $insight['baseYear'] ?></p>
<div style="display:flex;align-items:center;gap:15px;flex-wrap:wrap">
<label>Informe por operación <select id="weekly-mode"><option value="arriendo">Arriendo</option><option value="venta">Venta</option></select></label>
<a class="btn active" id="weekly-file" download="SKC-Mercadeo-<?= str_replace('/','-',$weekly['date']) ?>-<?= $year ?>-<?= $m ?>.pdf" href="data:application/pdf;base64,<?= base64_encode(\App\Services\MarketWeeklyPdf::render($weekly)) ?>">Descargar informe semanal · PDF de ambas líneas</a>
<button type="button" id="weekly-preview" aria-expanded="false" aria-controls="weekly-frame">Ver PDF</button>
</div>
<iframe hidden id="weekly-frame" title="Informe semanal de Mercadeo" style="width:100%;height:72vh;border:0;margin-top:12px"></iframe>
<p><strong>Fuente · Reportes Gerenciales SKC.</strong> P1 y P2 cruzan la demanda de anuncios con el inventario disponible y el mapa de barrios. P3 reúne casos para validar, incluidos pedidos y notas cuando están disponibles.</p>
<p><a href="#necesidades">Seguimiento de las 14 solicitudes iniciales →</a></p>
<p>Revisa primero los barrios sin oferta (P1), luego los segmentos faltantes (P2). En P3 confirma el interés o el inventario antes de buscar propietarios. Las cantidades son faltantes al corte y pueden repetirse entre semanas.</p>
<?php foreach($weekly['lines'] as $op=>$detail):?>
<div data-weekly="<?= $op ?>" <?= $op==='venta'?'hidden':'' ?>>
<?php if($op==='arriendo'&&!isset($insight['searchStats'])):?><p class="warn">Pendiente el cruce de búsquedas. No se calcularon nuevas captaciones de arriendo.</p></div><?php continue;endif ?>
<div class="cards">
<div class="card">Zonas sin oferta<b><?= count($detail['missing']) ?> de <?= $weekly['catalog'] ?></b></div>
<div class="card">De ellas, sin consultas en <?= $insight['baseYear'] ?> para el período<b><?= $detail['silent'] ?></b></div>
<div class="card">Zonas sin disponibilidad confirmada y con dudas<b><?= $detail['uncertain'] ?></b></div>
<div class="card">Unidades sugeridas · P1 y P2<b><?= $detail['qty'] ?></b></div>
</div>
<?php if($op==='arriendo'&&!$weekly['evidence']):?><p class="warn">Los pedidos y las notas sin anuncio se revisan por separado. Una búsqueda de arriendo solo se asigna a un anuncio.</p><?php endif ?>
<?php if($detail['rows']):?>
<div class="scroll" style="max-height:425px"><table><thead><tr>
<?php foreach(['Prioridad','Barrio','Tipo','Estrato o uso','Rango COP','Disponibles','Captar','Validar','Evidencia'] as $title):?><th style="position:sticky;top:0;background:#edf5fb"><?= $title ?></th><?php endforeach ?>
</tr></thead><tbody>
<?php foreach($detail['rows'] as $row):?>
<tr><td><b>P<?= $row['rank'] ?></b></td><td><?= $h($row['zone']) ?></td><td><?= $h($row['type']) ?></td><td><?= $h($row['stratum']) ?></td><td><?= $h($row['price']) ?></td><td><?= $row['available'] ?></td><td><b><?= $row['qty'] ?></b></td><td><?= $row['check']??'Medir' ?></td><td><?= $h($row['reason']) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php else:?><p>Sin segmentos suficientes para sugerir captaciones.</p><?php endif ?>
<details><summary>Explorar las <?= count($detail['missing']) ?> zonas sin oferta · mismo período de <?= $insight['baseYear']-1 ?> y <?= $insight['baseYear'] ?></summary>
<div class="scroll" style="max-height:315px"><table><tr><th>Barrio o zona</th><th>Consultas <?= $insight['baseYear']-1 ?></th><th>Consultas <?= $insight['baseYear'] ?></th><th>Acción</th></tr>
<?php foreach($detail['missing'] as $z):?><tr><td><?= $h($z['zone']) ?></td><td><?= $z['prior']??'Pendiente' ?></td><td><?= $z['hits'] ?></td><td><?= $z['hits']?'Validar interés':($z['prior']?'Revisar interés anterior':'Probar formulario de búsqueda') ?></td></tr><?php endforeach ?>
</table></div></details>
</div>
<?php endforeach ?>
<details><summary>Cómo medir la demanda sin anuncios</summary>
<p>Durante 14 días, recoge búsquedas sin ofrecer propiedades inexistentes. Confirma barrio principal, alternativas, tipo, estrato, presupuesto y fecha. Cuenta una vez cada cliente con búsqueda vigente y sin oferta compatible en ninguna zona aceptada. Con tres clientes distintos en el mismo segmento, prueba una captación. Revisa visitas y cierres.</p>
<p>Se parte de Necesidades futuras. Si hay disponibilidad incierta en el barrio, el faltante pasa a validación. Las consultas pueden repetirse entre anuncios. Las zonas del directorio etiquetadas Cartagena incluyen municipios vecinos.</p>
<p>En arriendo también se revisan búsquedas sin negocio y sin publicación compatible ese día del período seleccionado. Desde tres casos, si falta ese tipo hoy, se muestran pedidos y notas sin sumarlos a las consultas. Las notas requieren confirmación. Cuando existe una única combinación de ruta y estrato en las fichas del barrio y tipo, se usa el 50 % central de al menos cinco anuncios consultados de otros barrios de esa ruta, tipo y estrato, excluyendo Turbaco. El precio de ficha es orientativo.</p>
</details>
<script>
(()=>{
 const link=document.getElementById('weekly-file'),preview=document.getElementById('weekly-preview'),frame=document.getElementById('weekly-frame');
 const bytes=Uint8Array.from(atob(link.href.split(',')[1]),c=>c.charCodeAt(0));
 link.href=URL.createObjectURL(new Blob([bytes],{type:'application/pdf'}));
 preview.onclick=()=>{
   if(!frame.src)frame.src=link.href;
   frame.hidden=!frame.hidden;
   preview.setAttribute('aria-expanded',String(!frame.hidden));
   preview.textContent=frame.hidden?'Ver PDF':'Ocultar PDF';
 };
})();
document.getElementById('weekly-mode').addEventListener('change',function(){
  for(const box of document.querySelectorAll('[data-weekly]'))box.hidden=box.dataset.weekly!==this.value;
});
</script>
<?php endif ?>
</section>
