<?php
use App\Services\InventoryAvailability as Availability313;
$score313=!empty($reviewOnly);
$year313=max(2027,$year);
$record313=$pilotBoard['goals313'][$year313][$line]??[];
$goals313=($record313['values']??[])+Availability313::goals($line);
$link313=static fn($focus,$op,$target)=>'?'.http_build_query(['view'=>'markets','focus'=>$focus,'year'=>$year313,'month'=>$m,'line'=>$op,'scope'=>$op,'trend'=>$focus==='demand'?1:null]).'#'.$target;
?>
<details id="<?= $score313?'kpi313':'acciones313' ?>" style="scroll-margin-top:var(--bar-height,180px)">
<summary>3.1.3 · Disponibilidad y vigencia · <?= $sales?'Ventas':'Arriendos' ?> · <?= $year313 ?></summary>
<?php if(!$score313): ?>
<p>Base de planeación al 27/12/2026. <?= $sales?'268 de 617 referencias de venta estaban vencidas.':'8 de 425 referencias de arriendo estaban vencidas.' ?> En total había 36 por vencer entre ambas líneas, contando cada mixto una vez. Consulte el corte actual antes de intervenir.</p>
<div class="scroll"><table><thead><tr><th>Prioridad</th><th>Acción de Mercadeo</th><th>Indicador</th></tr></thead><tbody>
<?php foreach(Availability313::RULES as [$name313,$action313,$formula313]): ?>
<tr><td><?= $h($name313) ?></td><td class="wrap"><?= $h($action313) ?></td><td class="wrap"><?= $h($formula313) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<a href="<?= $h($link313('review',$line,'kpi313')) ?>">Ver metas e indicadores del área</a> · <a href="<?= $h($link313('promotion',$line,'')) ?>">Abrir Revisión diaria</a>
<?php elseif(!isset($pilotBoard)): ?><p class="warn">No se pudo consultar el registro de metas.</p>
<?php else: ?>
<nav><?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op313=>$text313): ?><a class="btn <?= $op313===$line?'active':'' ?>" href="<?= $h($link313('review',$op313,'kpi313')) ?>"><?= $text313 ?></a> <?php endforeach ?></nav>
<p>Metas mensuales de <?= $year313 ?> · <?= $record313?'Versión '.(int)$record313['version']:'Propuesta inicial' ?>. Se mide cada línea por separado. Un mixto puede ofrecerse en ambas. Sin puntos adicionales en Compensación.</p>
<?php if(($status313??'')==='saved'): ?><p role="status">Metas guardadas.</p><?php elseif(($status313??'')==='failed'): ?><p class="warn">No se guardó. Revise los porcentajes y la versión vigente.</p><?php endif ?>
<?php $edit313=!empty($manager)&&!empty($actor)&&empty($personalLine); if($edit313): ?>
<form method="post" action="<?= $h($link313('review',$line,'kpi313')) ?>">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="save313" value="1"><input type="hidden" name="version313" value="<?= (int)($record313['version']??0) ?>">
<?php endif ?>
<div class="scroll"><table><thead><tr><th>Indicador mensual</th><th>Cálculo × 100</th><th>Meta mínima %</th></tr></thead><tbody>
<?php foreach(Availability313::RULES as $key313=>[$name313,,$formula313]): ?>
<tr><td><?= $h($name313) ?></td><td class="wrap"><?= $h($formula313) ?></td><td><?php if($edit313): ?><input style="width:90px" type="number" min="0" max="100" step="0.01" required aria-label="<?= $h($name313) ?> (%)" name="goals313[<?= $key313 ?>]" value="<?= (float)$goals313[$key313] ?>"><?php else: ?><?= (float)$goals313[$key313] ?><?php endif ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php if($edit313): ?><button type="submit">Guardar metas de disponibilidad</button></form><?php endif ?>
<p>Revisión diaria registra los cortes desde 2027. Cada vencido cuenta una vez al mes y cada alerta una vez por ficha y plazo. Solo se reconoce la renovación si Comercial confirma la nueva fecha y la habilitación antes del vencimiento. Retirar una ficha no cuenta como recuperación.</p>
<?php $periods313=array_filter($pilotBoard['ledger313']??[],static fn($row,$key)=>str_starts_with($key,$m?sprintf('%04d-%02d',$year,$m):$year.'-')&&isset($row[$line]['ready']),ARRAY_FILTER_USE_BOTH);ksort($periods313); ?>
<?php if(!$periods313): ?><p>Sin corte registrado para el período. El primer corte abre el seguimiento, sin imputar resultados de 2026.</p><?php else: ?>
<div class="scroll"><table><thead><tr><th>Último corte del mes</th><th>Recuperación</th><th>Prevención</th><th>Cotizables</th></tr></thead><tbody>
<?php foreach($periods313 as $period313): ?><tr><td><?= $h($period313[$line]['ready'][2]) ?></td>
<?php foreach(Availability313::results($period313[$line]) as $k313=>[$num313,$den313]): ?><td><?= $den313?$num313.'/'.$den313.' · '.number_format(100*$num313/$den313,1,',','.').' % · '.($num313*100>=$den313*$goals313[$k313]?'Cumple':'Revisar'):'Sin base' ?></td><?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div><?php endif ?>
<a href="<?= $h($link313('demand',$line,'acciones313')) ?>">Ver acciones de Mercadeo</a>
<?php endif ?>
 · <a href="<?= $h(str_replace('#inventario','&tab31=3#inventario',$link313('inventory',$line,'inventario'))) ?>">Consultar 3.1.3</a>
</details>
