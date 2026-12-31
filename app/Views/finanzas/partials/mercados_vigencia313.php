<?php
use App\Services\InventoryAvailability as Availability313;
$score313=!empty($reviewOnly);
$year313=max(2027,$year);
$record313=$pilotBoard['goals313'][$year313][$line]??[];
$goals313=($record313['values']??[])+Availability313::period($line,$year313,(int)$m);
$link313=static fn($focus,$op,$target)=>'?'.http_build_query(['view'=>'markets','focus'=>$focus,'year'=>$year313,'month'=>$m,'line'=>$op,'scope'=>$op,'trend'=>$focus==='demand'?1:null]).'#'.$target;
?>
<details id="<?= $score313?'kpi313':'acciones313' ?>" style="scroll-margin-top:var(--bar-height,180px)">
<summary>3.1.3 · Disponibilidad y vigencia <?= $score313?'· 3.1.5 Comunicación con propietarios · 3.1.6 Calidad de captaciones · 3.2.2 Prevención':'' ?> · <?= $sales?'Ventas':'Arriendos' ?> · <?= $year313 ?></summary>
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
<?php $edit313=!empty($manager)&&!empty($mayUpdate)&&!empty($actor)&&empty($personalLine); if($edit313): ?>
<form method="post" action="<?= $h($link313('review',$line,'kpi313')) ?>">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="save313" value="1"><input type="hidden" name="version313" value="<?= (int)($record313['version']??0) ?>">
<?php endif ?>
<h4 id="kpi316" style="scroll-margin-top:190px">3.1.6 · KPI de Captación y Mercadeo</h4>
<p>Una sola meta de calidad por línea. Captación verifica disponibilidad (25), precio sustentado (25) y ficha (20). Mercadeo verifica demanda compatible o estrategia aprobada (15) y material de promoción (15). Cada equipo responde por documentar su parte.</p>
<p>Evaluado significa que hay un sí o un no sustentado. Un pendiente sigue en el denominador e impide aprobar. Se requieren los cinco resultados y al menos 85 de 100 puntos. Los controles de cobertura se superponen y no se suman.</p>
<p class="muted">Resultado pendiente de la API de evidencia al ingreso. Sin captaciones válidas se mostrará «Sin base». Un mixto cuenta una vez por línea y una sola vez en el consolidado, donde debe aprobar ambas.</p>
<a href="<?= $h(str_replace('#inventario','&tab31=6#inventario',$link313('inventory',$line,'inventario'))) ?>">Consultar criterios y simular en 3.1.6</a>
<?php foreach([Availability313::QUALITY_RULES, Availability313::OWNER_RULES+Availability313::RULES] as $group313): if(isset($group313['restore'])): ?>
<h4>3.1.5 · Seis metas de comunicación y recuperación</h4>
<p>Renovación y recuperación comparten meta con 3.1.3. La propuesta 2027 es 95 % y 70 % respectivamente. Se conservan los valores guardados. El último indicador de cotización sigue siendo independiente.</p>
<?php endif ?>
<div class="scroll"><table><thead><tr><th>Indicador mensual</th><th>Cálculo × 100</th><th>Meta mínima %</th></tr></thead><tbody>
<?php foreach($group313 as $key313=>[$name313,,$formula313]): ?>
<?php if($key313==='ready'): ?><tr><th colspan="3">3.1.3 · Disponibilidad para cotizar</th></tr><?php endif ?>
<tr><td><?= $h($name313) ?></td><td class="wrap"><?= $h($formula313) ?></td><td><?php if($edit313): ?><input style="width:90px" type="number" min="0" max="100" step="0.01" required aria-label="<?= $h($name313) ?> (%)" name="goals313[<?= $key313 ?>]" value="<?= (float)$goals313[$key313] ?>"><?php else: ?><?= (float)$goals313[$key313] ?><?php endif ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php endforeach ?>
<?php
$rules322=($pilotBoard['rules']??[])+\App\Services\PromotionWatch::rules();
$stats322=\App\Services\PromotionWatch::results322($pilotBoard['cases']??[],$year313,$m,$line,(new DateTimeImmutable('now',new DateTimeZone('America/Bogota')))->format('Y-m-d'));
?>
<h4 id="kpi322" style="scroll-margin-top:var(--bar-height,180px)">3.2.2 · Prevención de pérdidas · <?= $sales?'Ventas':'Arriendos' ?> · <?= (int)$year313 ?></h4>
<p>Metas mensuales editables. El resultado usa la primera alerta de cada tipo por inmueble y ciclo de publicación, en su mes de apertura. El año reúne los casos del período. Cada revisión exige confirmación y soporte. Los pendientes dentro del plazo entran al resolverse o vencer.</p>
<div class="scroll"><table><thead><tr><th>Control de Mercadeo</th><th>Cómo se mide</th><th>Meta %</th><th>En plazo / evaluables</th><th>Aún en plazo</th></tr></thead><tbody>
<?php foreach(\App\Services\PromotionWatch::PREVENTION as $k322=>[$label322,,$task322,$formula322]):
[$ok322,$base322,$waiting322]=$stats322[$k322]; ?>
<tr><td><?= $h($label322) ?></td><td class="wrap"><?= $h($formula322) ?></td>
<td><?php if($edit313): ?><input type="number" style="width:90px" min="0" max="100" step="0.01" required name="goals313[<?= $k322 ?>]" aria-label="<?= $h($label322) ?> (%)" value="<?= (float)$goals313[$k322] ?>"><?php else: ?><?= (float)$goals313[$k322] ?><?php endif ?></td>
<td><?= $base322?$ok322.'/'.$base322.' · '.number_format(100*$ok322/$base322,1,',','.').' % · '.($ok322*100>=$base322*$goals313[$k322]?'Cumple':'Revisar'):'Sin base' ?></td><td><?= $waiting322 ?></td></tr>
<?php endforeach ?></tbody></table></div>
<p>Desde enero de 2027. Último corte de revisión diaria · <?= $h(($pilotBoard['day']??'')?:'pendiente') ?>. Los indicadores pueden coincidir en una ficha. Los informes, respuestas y renovaciones conservan sus metas anteriores. <a href="<?= $h($link313('demand',$line,'acciones322')) ?>">Consultar controles y calendario</a></p>
<?php if($edit313): ?><?php if($year313===2027&&$line==='venta'): ?><p>Al guardar, la meta de cotizables reemplaza la escala trimestral para toda la vigencia. Use 1.6 para excepciones mensuales del programa.</p><?php endif ?><button type="submit">Guardar metas de calidad, disponibilidad, comunicación y prevención</button></form><?php endif ?>
<p>Informes, respuestas y diagnósticos revisados quedan pendientes de confirmación por Comercial. Preparar un PDF no acredita envío ni respuesta. El diagnóstico automático no acredita revisión. Cada propietario cuenta una vez por línea y mes. No sume las líneas.</p>
<a href="<?= $h($link313('demand',$line,'acciones315')) ?>">Ver calendario de comunicación</a>
<p>Revisión diaria registra los cortes desde 2027. Cada vencido cuenta una vez al mes y cada alerta una vez por ficha y plazo. Solo se reconoce la renovación si Comercial confirma la nueva fecha y la habilitación antes del vencimiento. Retirar una ficha no cuenta como recuperación.</p>
<?php $periods313=array_filter($pilotBoard['ledger313']??[],static fn($row,$key)=>str_starts_with($key,$m?sprintf('%04d-%02d',$year,$m):$year.'-')&&isset($row[$line]['ready']),ARRAY_FILTER_USE_BOTH);ksort($periods313); ?>
<?php if(!$periods313): ?><p>Sin corte registrado para el período. El primer corte abre el seguimiento, sin imputar resultados de 2026.</p><?php else: ?>
<div class="scroll"><table><thead><tr><th>Último corte del mes</th><th>Recuperación</th><th>Prevención</th><th>Cotizables</th><th>Validación vigente</th></tr></thead><tbody>
<?php foreach($periods313 as $date313=>$period313):
$threshold313=($record313['values']??[])+Availability313::period($line,$year313,(int)substr($date313,5,2)); ?><tr><td><?= $h($period313[$line]['ready'][2]) ?></td>
<?php foreach(Availability313::results($period313[$line])+['valid'=>$period313[$line]['valid']??[0,0]] as $k313=>[$num313,$den313]): ?><td><?= $den313?$num313.'/'.$den313.' · '.number_format(100*$num313/$den313,1,',','.').' % · '.($num313*100>=$den313*$threshold313[$k313]?'Cumple':'Revisar'):'Sin base' ?></td><?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div><?php endif ?>
<a href="<?= $h($link313('demand',$line,'acciones313')) ?>">Ver acciones de Mercadeo</a>
<?php endif ?>
 · <a href="<?= $h(str_replace('#inventario','&tab31=3#inventario',$link313('inventory',$line,'inventario'))) ?>">Consultar 3.1.3</a>
</details>
<?php if(!$score313)require __DIR__.'/mercados_calendario315.php'; ?>
