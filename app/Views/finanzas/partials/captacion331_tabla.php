<?php
$escape331=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$months331=\App\Services\AdvisorReview::MONTHS;
?>
<div data-comparison331>
<?php if(!$comparison): ?><p>Elija un período con meses cerrados y dos años de historia disponibles.</p>
<?php else: ?>
<h3><?= $period?$months331[$period]:'Enero a '.mb_strtolower($months331[$last]) ?> · <?= $yr-1 ?> y <?= $yr ?> · Empresa consolidada</h3>
<p>Las columnas de estado indican cómo figuran hoy los inmuebles publicados en esos meses. Las fichas más antiguas han tenido más tiempo para cambiar de estado. El guion indica que falta información conciliada.</p>
<?php foreach(['rent'=>'Arriendos','sale'=>'Ventas','mixed'=>'Mixtos'] as $mode=>$title):
$cols=$mode==='mixed'?[2=>'Arrendados',3=>'Vendidos']:($mode==='rent'?[2=>'Arrendados']:[3=>'Vendidos']);
$rows=[];
foreach(array_reverse($comparison,true) as $c)$rows+=($c['groups'][$mode]['items']??[]);
?>
<div data-line331="<?= $mode ?>">
<h3><?= $title ?> · Captaciones nuevas por fuente</h3>
<div class="scroll"><table><thead><tr><th scope="col">Fuente</th>
<?php foreach($comparison as $y=>$c): ?><th>Captados <?= $y ?></th><?php foreach($cols as $label): ?><th><?= $label ?> hoy · <?= $y ?></th><?php endforeach;endforeach ?>
<th>Variación en captados</th></tr></thead><tbody>
<?php foreach(array_merge(array_keys($rows),[null]) as $name):
$numbers=[]; ?>
<tr <?= $name===null?'class="origin-total"':'' ?>><th scope="row"><?= $escape331($name??'Total') ?></th>
<?php foreach($comparison as $y=>$c):
$g=$c['groups'][$mode]??null;
foreach([0=>'Captados']+$cols as $i=>$label):
$value=($g['totals'][$i]??null)===null?null:($name===null?$g['totals'][$i]:($g['items'][$name][$i]??0));
if(!$i)$numbers[]=$value; ?>
<td><?= $value??'—' ?></td>
<?php endforeach;endforeach ?>
<td><?= in_array(null,$numbers,true)?'—':sprintf('%+d',$numbers[1]-$numbers[0]) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php if($mode!=='mixed'): ?>
<h3>Negocios por fecha de ejecución · <?= $title ?></h3>
<?php foreach($comparison as $y=>$c):$deal=$c['deals'][$mode==='sale'?'venta':'arriendo']??null; ?>
<p><b><?= $y ?></b> · <?= !$deal?'Pendiente':$deal['count'].($mode==='sale'?' ventas propias confirmadas':' entregas de arriendo').($deal['complete']?'':' · detalle por conciliar') ?>
<?php if($mode==='sale'&&$deal): ?>
 · Propias por confirmar <?= $deal['unsigned']??'—' ?> · Externas <?= $deal['outside']??'—' ?> · Pendientes de clasificación <?= $deal['pending']??'—' ?>
<?php endif ?></p>
<?php endforeach ?>
<p>La ejecución puede incluir inmuebles captados en otros años y mixtos. <?= $mode==='sale'?'El resultado exige intermediación propia confirmada. Cero confirmadas no descarta operaciones pendientes de soporte.':'' ?> Falta vincular el contrato único con la fuente del inmueble para atribuir estos negocios. No divida los cierres del año entre las captaciones de la tabla.</p>
<?php else: ?><p>Un inmueble ofrecido en ambas modalidades se cuenta una vez aquí. Sus resultados por ejecución se consultan en la línea correspondiente.</p><?php endif ?>
</div>
<?php endforeach;endif ?>
</div>