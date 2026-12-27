<section id="calidad-informacion">
<h2>Calidad de la información · <?= $sales?'Ventas':'Arriendos' ?> · <?= $h($team[$id]['name']??'Consolidado') ?></h2>
<p>Informe interno para preparar la retroalimentación al consultor. La captura y la corrección corresponden al Dashboard Comercial. Se cruzan las captaciones registradas a nombre del consultor con la oferta del período. Cada inmueble cuenta una vez en la línea. El estado observado puede haber cambiado desde el ingreso.</p>
<p><a href="<?= $h($qualityUrl) ?>">KPI de calidad y metas de la línea · 2027</a></p>
<nav id="quality-sections"><?php foreach(['Diagnóstico por inmueble','Control antes de publicar','Justificación de precio'] as $index=>$title): ?><button type="button" aria-pressed="<?= $index?'false':'true' ?>"><?= $index+1 ?>. <?= $title ?></button><?php endforeach ?></nav>
<style>#quality-sections [aria-pressed=true]{background:#006a64;color:white}#calidad-informacion [hidden]{display:none}</style>
<div data-quality>
<?php if(isset($listingQuality['notice'])): ?><p class="warn"><?= $h($listingQuality['notice']) ?></p>
<?php else:
$checks=$listingQuality['rows'];$totals=array_count_values(array_column($checks,'state'));
$states=['Revisar datos','Por encima','Por debajo','Muestra insuficiente','En rango'];
$cop=static fn($v)=>$v===null?'—':'$ '.number_format($v,0,',','.');
?>
<p><?= $h($listingQuality['from']) ?> a <?= $h($listingQuality['end']) ?> · <?= count($checks) ?> fichas vinculadas · <?= $listingQuality['unlinked'] ?> registros sin cruce fiable. <?= $listingQuality['partial']?'Corte parcial. Hay meses sin detalle conciliado.':'' ?></p>
<?php if($checks): ?>
<label>Revisión <select id="review-state"><option value="">Todas</option><?php foreach($states as $state): ?><option value="<?= $h($state) ?>"><?= $h($state) ?> (<?= $totals[$state]??0 ?>)</option><?php endforeach ?></select></label>
<label>Código <input type="search" id="review-code" placeholder="Ej. 32302"></label>
<p id="review-n" role="status"></p>
<div class="scroll"><table><thead><tr><th>Código</th><th>Barrio</th><th>Revisión</th><th>Qué verificar</th><th>Área m²</th><th><?= $sales?'Precio':'Canon' ?>/m²</th><th>Comparables</th><th>Mediana/m²</th><th>Diferencia</th></tr></thead>
<tbody id="review-list"><?php foreach($checks as $c): ?>
<tr><td><?= $c['code']?'#'.$h($c['code']):'Sin código' ?></td><td><?= $h($c['zone']) ?></td><td><?= $h($c['state']) ?></td>
<td class="wrap"><?= $h(implode(', ',$c['missing'])?:match($c['state']){'En rango'=>'Confirmar soporte y disponibilidad','Por encima'=>'Validar área y precio. Documentar atributo diferencial.','Por debajo'=>'Validar área y precio. Documentar limitación o condición especial.',default=>'Buscar referencias o pedir revisión manual.'}) ?></td>
<td><?= $c['area']>0?$h($c['area']):'—' ?></td><td><?= $cop($c['rate']) ?></td><td><?= $c['missing']?'—':$c['size'] ?></td><td><?= $cop($c['median']) ?></td><td><?= $c['diff']===null?'—':number_format($c['diff'],2,',','.').' %' ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php else: ?><p>No hay fichas vinculadas para estos filtros. Sin base para calificar al consultor.</p><?php endif ?>
<?php endif ?>
<p>Comparación orientativa con otras fichas disponibles de igual línea, barrio, tipo, destinación, estrato y amoblamiento, entre 80 % y 120 % del área. Con cinco o más se compara el valor por m² con la mediana. Fuera de ±15 % se solicita explicación. Una muestra escasa no prueba un error.</p>
</div>
<div data-quality hidden><h3>Antes de publicar</h3>
<p>Guía interna para comunicar al consultor qué debe verificar en Comercial. No guarda datos ni habilita la publicación. El bloqueo efectivo y la auditoría del primer intento están pendientes de integración en Comercial.</p>
<?php foreach(['Autorización vigente y disponibilidad para cotizar y visitar','Código, modalidad, barrio, tipo, destinación y estrato aplicable confirmados','Área contrastada con soporte, sin confundir lote, área privada y construida','Amoblamiento y atributos físicos aplicables verificados',$sales?'Precio total en COP y condiciones de venta confirmados':'Canon mensual, administración e inclusión confirmados','Comparables revisados y excepción sustentada y aprobada si aplica','Fotos actuales y descripción coherente'] as $rule): ?><p><label><input type="checkbox"> <?= $h($rule) ?></label></p><?php endforeach ?>
<strong id="check-progress" role="status"></strong> <button type="button" id="check-reset">Reiniciar</button></div>
<div data-quality hidden><h3>¿Qué explica la diferencia?</h3>
<p>Primero comprueba la operación, los pesos y el área. Con el mismo importe, registrar 50 m² en lugar de 100 m² duplica el valor por m². Corrige el dato si el soporte lo contradice.</p>
<p><b>Por encima.</b> Comprueba si hay vista, remodelación, dotación o ubicación diferencial. <b>Por debajo.</b> Revisa estado físico, ruido, acceso, reparaciones o condiciones de negociación. No supongas un defecto solo por el precio.</p>
<p>Si los datos son correctos, registra en Comercial el atributo o limitación, su efecto, el soporte y quién autorizó la excepción cuando el ingeniero habilite ese control. La revisión manual también aplica si faltan comparables.</p></div>
<p class="muted">La captación identifica la cartera revisada. Para atribuir un error hace falta el historial del usuario que editó el campo. Esta revisión no altera metas, puntajes ni comisiones.</p>
</section>
<script>
(()=>{
 const section=document.getElementById('calidad-informacion'),buttons=section.querySelectorAll('nav button')
 buttons.forEach((b,i)=>b.onclick=()=>{
  buttons.forEach(t=>t.setAttribute('aria-pressed',String(t===b)))
  section.querySelectorAll('[data-quality]').forEach((p,j)=>p.hidden=i!==j)
 })
 const checks=[...section.querySelectorAll('input[type=checkbox]')]
 const update=()=>document.getElementById('check-progress').textContent=checks.filter(c=>c.checked).length+' de '+checks.length+' revisiones marcadas'
 checks.forEach(c=>c.onchange=update);update()
 document.getElementById('check-reset').onclick=()=>{checks.forEach(c=>c.checked=false);update()}
 const filter=document.getElementById('review-state'),code=document.getElementById('review-code')
 if(!filter)return
 const refresh=()=>{
  let count=0
  for(const r of document.getElementById('review-list').rows){
   r.hidden=!!((filter.value&&filter.value!==r.cells[2].textContent)||!r.cells[0].textContent.includes(code.value.trim()))
   if(!r.hidden)count++
  }
  document.getElementById('review-n').textContent=count+' fichas visibles'
 }
 filter.onchange=code.oninput=refresh;refresh()
})()
</script>
