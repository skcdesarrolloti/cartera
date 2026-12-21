<?php
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$when=static fn($v)=>$v?date('d/m/Y',strtotime($v)):'—';
?>
<article>
<h3>Conciliación automática · Oferta compatible al <?= $when($needsReport['end']) ?></h3>
<p>Desde el <?= $when(\App\Services\PropertyNeeds::START) ?> · <?= $check['inPeriod'] ?> eventos del período · <?= $check['references'] ?> inmuebles distintos.</p>
<p><?php foreach($check['types'] as $kind=>$n):?><?= $esc(ucfirst($kind)) ?> · <?= $n ?> &nbsp; <?php endforeach ?></p>
<div class="cards">
<?php foreach(['capture'=>'Captadas compatibles','publish'=>'Con publicación','close'=>'Arrendadas','withdraw'=>'Retiradas sin arriendo'] as $key=>$label):?>
<div class="card"><?= $label ?><b><?= $check['totals'][$key] ?></b></div>
<?php endforeach ?>
</div>
<p>Una referencia por solicitud y un solo ciclo por inmueble. Coincidir en barrio, tipo, estrato y canon no acredita la intervención de Mercadeo. La API aún no identifica la solicitud de origen.</p>
<?php if($check['missing']):?><p class="warn"><?= $check['missing'] ?> eventos sin fecha o identificación suficiente para el cruce.</p><?php endif ?>
<details open><summary>Detalle de las <?= count($needsReport['rows']) ?> solicitudes · <?= count($needsReport['rows'])-count($check['results']) ?> sin coincidencia</summary>
<div class="scroll"><table><thead><tr><th>Solicitud</th><th>Barrio</th><th>Referencia</th><th>Captación</th><th>Publicación</th><th>Retiro</th><th>Arriendo</th><th>Validación</th></tr></thead><tbody>
<?php foreach($needsReport['rows'] as $id=>$slot):$result=$check['results'][$id]??null;?>
<tr><td><?= sprintf('%03d',$id) ?></td><td><?= $esc($slot['zone']) ?></td>
<?php if(!$result):?><td colspan="6">Sin coincidencia confirmada</td>
<?php else:?><td><?= $esc($result['ref']) ?></td>
<?php foreach(['capture','publish','withdraw','close'] as $date):?><td><?= $when($result[$date]) ?></td><?php endforeach ?>
<td><?= $result['approx']?'Validar ficha actual':'Compatible' ?><?= $result['alternatives']?' · otras opciones sin sumar '.$result['alternatives']:'' ?></td>
<?php endif ?></tr>
<?php endforeach ?></tbody></table></div></details>
<p>Control de referencias · Ejecución de captaciones <?= $check['year'] ?> frente a Cobertura de oferta · <?= $check['execution']?$check['matched'].' de '.$check['execution'].' coinciden · '.$check['unique'].' referencias únicas':'Pendiente' ?>. Historial consultado · <?= $check['read'] ?> eventos.</p>
</article>
