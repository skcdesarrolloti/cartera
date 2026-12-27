<?php
use App\Services\AdvisorQualityGoals;
$qualityLink=static fn(string $op,int $person)=>'?'.http_build_query(['view'=>'month','line'=>$op,'year'=>2027,'month'=>$m,'advisor'=>$person,'qualityInfo'=>1,'kpiInfo'=>1]).'#kpi-calidad';
?>
<section id="kpi-calidad">
<h2>KPI de Consultores · Calidad de la información · <?= $sales?'Ventas':'Arriendos' ?></h2>
<?php if($year!==2027): ?>
<p>Estas metas se definieron para 2027. <a href="<?= $h($qualityLink($line,$id)) ?>">Consultar metas de 2027</a></p>
<?php else: ?>
<nav aria-label="Metas por línea">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op=>$title): ?>
<a class="btn <?= $line===$op?'active':'' ?>" href="<?= $h($qualityLink($op,$line===$op?$id:0)) ?>"><?= $title ?></a>
<?php endforeach ?>
</nav>
<p><strong><?= $h($team[$id]['name']??'Equipo consolidado') ?> · <?= $h($m?$months[$m]:'Todo el año') ?> 2027</strong>. Las metas mensuales son comunes a todos los consultores de esta línea durante 2027. Editarlas afecta a toda la línea.</p>
<p>Control interno de la calidad del registro. No modifica la compensación ni suma puntos al indicador de calidad comercial del 3.1.6.</p>
<?php if(!isset($qualityRecord)): ?><p class="warn">No fue posible leer las metas. Vuelva a consultar antes de editar.</p>
<?php else: ?>
<?php if($qualityNotice==='saved'&&$qualityRecord): ?><p role="status">Metas guardadas.</p><?php elseif($qualityNotice==='failed'): ?><p class="warn">No se guardaron los cambios. Revise los valores y la versión vigente.</p><?php endif ?>
<p><b><?= $qualityRecord?'Versión guardada '.(int)$qualityRecord['version']:'Propuesta inicial · sin guardar' ?></b> · Un mínimo se cumple al igualarlo o superarlo. Un máximo se cumple al quedar en el límite o por debajo.</p>
<?php if($editQuality): ?>
<form method="post" action="<?= $h($qualityLink($line,$id)) ?>">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
<input type="hidden" name="qualityLine" value="<?= $h($line) ?>">
<input type="hidden" name="qualityVersion" value="<?= (int)($qualityRecord['version']??0) ?>">
<?php endif ?>
<div class="scroll"><table><thead><tr><th>Indicador</th><th>Cómo se calcula</th><th>Exigencia</th><th>Meta 2027</th><th>Resultado</th></tr></thead><tbody>
<?php foreach(AdvisorQualityGoals::RULES as $key=>[$name,$formula,$direction,$unit,$default]):
$value=$qualityRecord['values'][$key]??$default; ?>
<tr><td><?= $h($name) ?></td><td class="wrap"><?= $h($formula) ?></td><td><?= $direction ?></td><td>
<?php if($editQuality): ?><input type="number" style="width:87px;padding:6px" required step="0.01" min="<?= $unit==='%'?'0':'0.01' ?>" max="<?= $unit==='%'?100:8760 ?>" name="qualityGoals[<?= $key ?>]" aria-label="<?= $h($name.' · '.$line.' ('.$unit.')') ?>" value="<?= (float)$value ?>"><?php else: ?><?= (float)$value ?><?php endif ?> <?= $unit ?></td><td>Pendiente de API</td></tr>
<?php endforeach ?></tbody></table></div>
<?php if($editQuality): ?><button type="submit">Guardar metas de <?= $sales?'Ventas':'Arriendos' ?> · 2027</button></form><?php endif ?>
<?php endif ?>
<p class="warn">Falta el historial de intentos de publicación, campo, editor, devolución y corrección validada. Hasta conciliarlo, no se muestran ceros ni se califica a los consultores.</p>
<details><summary>¿A quién se atribuye el error y cómo se cuenta?</summary>
<p>Se usa el editor confirmado de cada dato y el responsable del primer envío para la revisión de la ficha completa. Se excluyen las excepciones justificadas y la falta de comparables como motivos de error. Los casos sin trazabilidad se informan aparte.</p>
<p>Una corrección repetida sobre la misma incidencia no crea otra falla. Los mixtos se evalúan por operación. El acumulado se calcula sobre registros únicos y tiempos individuales del período, sin promediar porcentajes mensuales.</p>
</details>
<a href="<?= $h($to('month').'&qualityInfo=1#calidad-informacion') ?>">Revisar diagnóstico por inmueble</a>
<?php endif ?>
</section>
