<?php
use App\Services\InventoryPriorities as Profiles314;
use App\Services\InventoryAvailability as AvailabilityFor314;
$priorityLink=static fn($score,$op,$id)=>$link313($score?'review':'demand',$op,$id);
$priorityRecord=$pilotBoard['priorityGoals'][2027][$line]??[];
$priorityGoals=$priorityRecord['values']??Profiles314::goals($line);
$priorityCanEdit=isset($pilotBoard)&&!empty($manager)&&!empty($actor)&&!empty($mayUpdate)&&empty($personalLine);
?>
<details id="<?= $score313?'kpi314':'acciones314' ?>" style="scroll-margin-top:var(--bar-height,180px)">
<summary>3.1.4 · Seis prioridades de valor y rotación · <?= $sales?'Ventas':'Arriendos' ?> · 2027</summary>
<nav><?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $opP=>$nameP): ?>
<a class="btn <?= $opP===$line?'active':'' ?>" href="<?= $h($priorityLink($score313,$opP,$score313?'kpi314':'acciones314')) ?>"><?= $nameP ?></a>
<?php endforeach ?></nav>
<?php if(!$score313): ?>
<p>Use los perfiles para focalizar las campañas del 2.4 y las revisiones vigentes. Registre cada inmueble una sola vez por gestión. El aporte de cada perfil forma parte de las metas del 1.1.</p>
<div class="scroll"><table><thead><tr><th>Prioridad</th><th>Estrategia</th><th>Acción de Mercadeo</th><th>Indicador</th></tr></thead><tbody>
<?php foreach(Profiles314::ACTIONS as $keyP=>[$tierP,$titleP,$actionP,$measureP]): ?>
<tr><td><?= $tierP ?></td><td class="wrap"><strong><?= $titleP ?></strong></td><td class="wrap">
<?php if($keyP==='restore'): ?><a href="#acciones313">Continuar con la gestión de vencidos del 3.1.3</a>. Revisar el informe antes de solicitar aprobación en Comercial.
<?php else: ?><?= $actionP ?>
<?php if($sales&&in_array($keyP,['local','e6'],true)): ?>Validar primero la demanda de compradores. Solo hay cuatro ofertas de referencia.
<?php elseif($sales&&$keyP==='e5'): ?>Contrastar con la capacidad de compra y el presupuesto de ventas.
<?php elseif(!$sales&&$keyP==='local'): ?>Separar canon y administración y comparar locales del mismo sector.
<?php endif;endif ?></td><td class="wrap"><?= $measureP ?></td></tr>
<?php endforeach ?></tbody></table></div>
<a href="<?= $h($priorityLink(true,$line,'kpi314')) ?>">Ver KPI y editar metas de las seis prioridades</a>
<?php elseif(!isset($pilotBoard)): ?><p class="warn">No se pudo consultar el registro de indicadores. Vuelva a cargar la página.</p>
<?php else:
$cutsP=array_filter($pilotBoard['priorityCuts']??[],static fn($cutP,$keyP)=>str_starts_with($keyP,$m?sprintf('2027-%02d',$m):'2027-')&&isset($cutP['results'][$line]),ARRAY_FILTER_USE_BOTH);
ksort($cutsP);
$cutP=$cutsP?end($cutsP):[];
$resultsP=$cutP['results'][$line]??[];
$fmtP=static fn($v,$metric)=>$v===null?'—':($metric==='rate'?'$ ':'').number_format($v,$metric==='days'&&$v!=floor($v)?1:0,',','.');
?>
<p><b><?= $priorityRecord?'Versión '.(int)$priorityRecord['version']:'Propuesta sin aprobar' ?></b> · Metas mensuales por perfil. <?= $cutP?'Última revisión registrada en el período · '.$h($cutP['date']):'Sin revisión diaria registrada en el período. Los valores de 2026 son la referencia.' ?></p>
<details><summary>¿Cómo se mide y de dónde salen las metas?</summary>
<p>Base al 27/12/2026. Se cuentan referencias públicas cotizables por línea en el último corte de Revisión diaria del mes. En la vista anual se presenta el último corte disponible. Un mixto con contrato de arriendo solo aporta a venta si sigue habilitado.</p>
<p>En vivienda de estratos 5 y 6 se miden apartamentos sin amoblar de 80 a menos de 120 m². Para amoblados se toman apartamentos residenciales de cualquier área. En comercio se separan locales de menos de 50 m², oficinas y bodegas. Los grupos pueden coincidir con otras campañas y no se suman.</p>
<p>Proponemos una referencia adicional en estrato 5 y reducir un 10 % la mediana de días activos por perfil, redondeando a días enteros. Esta antigüedad mide la vitrina actual. Confirme salidas y retiros antes de atribuir una mejora a Mercadeo.</p>
<p>Para los perfiles de valor se propone aumentar la mediana anunciada por m² un 5 % en arriendo y un 3 % en venta. Se usa el canon o precio positivo dividido por área válida, sin añadir administración. Se excluyen áreas en revisión y amoblamiento sin confirmar. Con menos de cinco casos en la referencia se conserva el precio inicial como orientación. Con menos de cinco observaciones actuales la mediana es preliminar.</p>
<p>La meta de recuperación pertenece al 3.1.3. Las metas generales por destinación siguen en 3.1.7. No se añaden captaciones ni puntos de compensación.</p></details>
<?php if(($priorityNotice??'')==='saved'): ?><p role="status">Metas de las prioridades guardadas.</p><?php elseif(($priorityNotice??'')==='failed'): ?><p class="warn">No se guardó. Verifique valores y versión vigente.</p><?php endif ?>
<?php if($priorityCanEdit): ?>
<form method="post" action="<?= $h($priorityLink(true,$line,'kpi314')) ?>">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="savePriorities" value="1"><input type="hidden" name="priorityVersion" value="<?= (int)($priorityRecord['version']??0) ?>">
<?php endif ?>
<div class="scroll"><table><thead><tr><th>Perfil</th><th>Indicador</th><th>Referencia 2026</th><th>Meta 2027</th><th>Resultado · base</th><th>Lectura</th></tr></thead><tbody>
<?php foreach(Profiles314::ACTIONS as $profileP=>[$tierP,$titleP]):
if($profileP==='restore'):
$backP=AvailabilityFor314::results($pilotBoard['ledger313'][substr($cutP['date']??'',0,7)][$line]??[])['restore'];
?>
<tr><td><?= $titleP ?></td><td>Recuperación mensual</td><td><?= $sales?268:8 ?> vencidos</td><td>≥ <?= $h((string)$goals313['restore']) ?> %</td><td><?= $backP[1]?$backP[0].' / '.$backP[1]:'Sin base' ?></td><td><a href="#kpi313">Editar en 3.1.3</a></td></tr>
<?php continue;endif;
foreach($profileP==='office'?['office'=>'Oficinas','warehouse'=>'Bodegas']:[$profileP=>$titleP] as $codeP=>$labelP):
$baseP=Profiles314::BASE[$line][$codeP];
foreach(['count'=>['Cotizables',0],'rate'=>['Mediana COP/m²',1],'days'=>['Mediana días activos',2]] as $metricP=>[$captionP,$indexP]):
$idP=$codeP.'_'.$metricP;
if(!isset($priorityGoals[$idP]))continue;
$maxP=$metricP==='days';
$goalP=$priorityGoals[$idP];
[$actualP,$nP]=$resultsP[$idP]??[null,0];
$signalP=$actualP===null?'Sin base':($metricP!=='count'&&($nP<5||($metricP==='rate'&&$baseP[0]<5&&!$priorityRecord))?'Preliminar':(($maxP?$actualP<=$goalP:$actualP>=$goalP)?'Cumple':'Revisar'));
?>
<tr><td class="wrap"><?= $h($labelP) ?></td><td><?= $captionP ?></td><td><?= $fmtP($baseP[$indexP],$metricP) ?></td>
<td style="white-space:nowrap"><?= $maxP?'≤':'≥' ?> <?php if($priorityCanEdit): ?><input style="width:112px" type="number" min="1" max="<?= $metricP==='rate'?999999999999:10000 ?>" step="1" required aria-label="<?= $h($labelP.' · '.$captionP) ?>" name="priorities[<?= $idP ?>]" value="<?= (int)$goalP ?>"><?php else: ?><?= $fmtP($goalP,$metricP) ?><?php endif ?></td>
<td><?= $fmtP($actualP,$metricP) ?><?= $metricP!=='count'&&$nP?' · '.$nP.' fichas':'' ?></td><td><?= $signalP ?><?= $metricP==='rate'&&$baseP[0]<5?' · base inicial pequeña':'' ?></td></tr>
<?php endforeach;endforeach;endforeach ?>
</tbody></table></div>
<?php if($priorityCanEdit): ?><button type="submit">Guardar metas por perfil · <?= $sales?'Ventas':'Arriendos' ?></button> <button type="reset">Deshacer cambios</button></form><?php endif ?>
<a href="<?= $h($priorityLink(false,$line,'acciones314')) ?>">Ver las seis acciones</a>
<?php endif ?>
 · <a href="<?= $h(str_replace('#inventario','&tab31=4&valueView=compare#inventario',$link313('inventory',$line,'inventario'))) ?>">Consultar comparables del 3.1.4</a>
</details>
