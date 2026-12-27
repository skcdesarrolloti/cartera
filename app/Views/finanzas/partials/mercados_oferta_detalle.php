<?php
// Dos vistas de Oferta reutilizan la misma consulta autorizada del período.
foreach (['oferta-segmentos'=>'3.1 Inventario por estrato y valor por m²','oferta-ficha'=>'3.4 Diagnóstico por inmueble'] as $detailId=>$detailTitle):
    $isFicha=$detailId==='oferta-ficha';
    if ($isFicha && (empty($mayUpdate)||!empty($personalLine))) continue;
?>
<section id="<?= $detailId ?>" hidden>
<h2><?= $detailTitle ?> · <?= $sales?'Ventas':'Arriendos' ?> · <?= $h($range) ?> <?= (int)$year ?></h2>
<nav>
<?php foreach (['arriendo'=>'Arriendos','venta'=>'Ventas'] as $detailLine=>$detailLabel): ?>
<a class="btn <?= $line===$detailLine?'active':'' ?>" href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','year'=>$year,'month'=>$m,'line'=>$detailLine]+($isFicha?['trend'=>1,'tab22'=>'listings']:[]))) ?>#<?= $detailId ?>"><?= $detailLabel ?></a>
<?php endforeach ?>
<a href="?view=markets&amp;focus=inventory&amp;line=<?= $line ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?><?= $isFicha?'':'&amp;tab31=4' ?>#<?= $isFicha?'valor-oferta':'inventario' ?>"><?= $isFicha?'3.4 Valoración y preparación':'3.1 Inventario general' ?></a>
<?php if($isFicha): ?>
<a href="#comportamiento" id="return225">2.2.5 Interés por inmueble</a>
<?php else: ?>
<a href="#invisible24">2.4.1 Presencia por barrio</a>
<?php endif ?>
</nav>
<?php if(!$closed): ?>
<p class="warn">El período aún no tiene cierre. Seleccione un mes cerrado para comparar la oferta.</p>
<?php elseif($isFicha): ?>
<p>Revise el tiempo publicado y el resultado del inmueble. Un cierre de la ficha no implica que todas sus búsquedas terminaran en negocio.</p>
<div id="offerLookup"><?php if(empty($behavior['lookup'])): ?><p class="warn">Sin fichas conciliadas en este período y operación.</p><?php endif ?></div>
<?php elseif(empty($potential24)): ?>
<p class="warn">Pendiente de conciliar el inventario al corte y el directorio de barrios.</p>
<?php else: ?>
<p>Compare el valor anunciado entre segmentos similares. Los filtros se comparten con Presencia por barrio. Los límites de búsquedas y rutas del mapa solo clasifican las zonas en Demanda.</p>
<div id="offerRates"></div>
<?php endif ?>
</section>
<?php endforeach ?>
<script>
(()=>{
 const back=document.getElementById('return225')
 if(back)back.onclick=()=>document.querySelector('[data-trend="listings"]')?.click()
 const mapLink=r=>r?.querySelector('a[href="#invisible24"]')
 const link=mapLink(document.getElementById('oferta-segmentos'))
 if(link)link.onclick=()=>document.querySelector('[data-view24="map"]')?.click()
 const rates=document.getElementById('offerRates'),filters=document.querySelector('#invisible24 [data-analysis241]')
 if(!rates||!filters)return
 const home=document.createComment('Filtros de presencia'),values=document.getElementById('value24')
 filters.before(home)
 rates.append(values)
 values.hidden=false
 function place(){
   if(location.hash==='#oferta-segmentos'){
     rates.prepend(filters)
     filters.hidden=false
   }else{
     home.after(filters)
     filters.hidden=document.querySelector('[data-view24="map"]')?.getAttribute('aria-pressed')!=='true'
   }
 }
 document.addEventListener('DOMContentLoaded',place)
 window.addEventListener('hashchange',place)
})()
</script>
