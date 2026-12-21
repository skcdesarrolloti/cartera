<?php
$esc=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$monthsList=\App\Services\AdvisorReview::MONTHS;
$span=$period?$monthsList[$period]:($last&&$last<12?'Enero a '.mb_strtolower($monthsList[$last]):'Todo el año');
$whoName='';
foreach($groups as $g)if(!empty($g['names'][$person])){$whoName=$g['names'][$person];break;}
$pctOrigin=static fn($n,$d)=>$n===null?'Pendiente':($d?number_format(100*$n/$d,2,',','.').' %':'—');
?>
<div data-origin-result>
<h3><?= $esc($person?($whoName?:'Consulta individual'):'Empresa consolidada') ?> · <?= $esc($span) ?> <?= $yr ?><?= $partial?' · parcial al '.$today->format('d/m'):'' ?></h3>
<?php if(!$groups): ?><p class="warn">Pendiente · sin datos conciliados para este período.</p>
<?php else: ?>
<div class="origin-metrics">
<?php foreach(['rent'=>'Solo arriendo','sale'=>'Solo venta','mixed'=>'Mixtos'] as $op=>$title):
$tot=$groups[$op]['totals']??null; ?>
<div><?= $title ?><strong><?= $tot?$tot[0]:'Pendiente' ?></strong>
<?php if($tot):foreach([2=>'arrendados',3=>'vendidos'] as $index=>$status):
if(($op==='sale'&&$index===2)||($op==='rent'&&$index===3))continue; ?>
<span><?= $tot[$index]??'Pendiente' ?> <?= $status ?> · <?= $pctOrigin($tot[$index],$tot[0]) ?></span>
<?php endforeach;endif ?></div>
<?php endforeach ?>
</div>
<p>Captaciones nuevas por fecha de publicación. Cada porcentaje de estado divide las fichas que hoy figuran arrendadas o vendidas entre las captadas en esa fila. Las antiguas han tenido más tiempo para cerrar.</p>
<?php foreach(['rent'=>'Solo arriendo','sale'=>'Solo venta','mixed'=>'Arriendo y venta · mixtos'] as $op=>$title): ?>
<div data-operation="<?= $op ?>">
<h3><?= $title ?></h3>
<?php if(!isset($groups[$op])): ?><p class="warn">Pendiente de conciliar con Reportes.</p></div><?php continue;endif;
$group=$groups[$op];$tot=$group['totals'];
$cols=$op==='mixed'?[2=>'Arrendados',3=>'Vendidos']:($op==='rent'?[2=>'Arrendados']:[3=>'Vendidos']);
$counts=$group['items'];$leader=array_key_first($counts);
if($tot[0]>0): ?>
<p><b><?= $esc($leader) ?></b> aportó <?= $counts[$leader][0] ?> de <?= $tot[0] ?> captaciones (<?= $pctOrigin($counts[$leader][0],$tot[0]) ?>). <?php if($tot[1]!==null): ?>Variación frente al mismo período de <?= $yr-1 ?> · <?= sprintf('%+d',$tot[0]-$tot[1]) ?>.<?php endif ?></p>
<?php
$refN=$refWon=$refBefore=0;
foreach(['Referido','Referido propietario','Referido inquilino'] as $ref){
    $item=$counts[$ref]??[0,0,0,0];
    $refN+=$item[0];$refBefore+=$item[1];$refWon+=($item[2]??0)+($item[3]??0);
}
if($refN): ?>
<p>Referidos de todas las categorías · <b><?= $refN ?></b><?= $tot[1]!==null?' frente a '.$refBefore.' del año anterior':'' ?>. <?php if(!in_array(null,array_intersect_key($tot,$cols),true)): ?>Con estado de cierre hoy · <?= $refWon ?> de <?= $refN ?> (<?= $pctOrigin($refWon,$refN) ?>).<?php endif ?></p>
<?php endif;endif;
foreach($person?['items'=>'Canal']:['staff'=>'Consultor','items'=>'Canal'] as $kind=>$heading):
if($group[$kind]===null): ?><p class="warn">Desglose por consultor pendiente de conciliación.</p><?php continue;endif; ?>
<div class="scroll"><table><thead><tr><th><?= $heading ?></th><th><?= $yr-1 ?></th><th>Captados <?= $yr ?></th><th>Participación</th>
<?php foreach($cols as $labelState): ?><th><?= $labelState ?> hoy</th><th>% actual</th><?php endforeach ?></tr></thead>
<tbody>
<?php foreach($group[$kind]+['__total__'=>$tot] as $key=>$row):
$totalRow=$key==='__total__';$labelRow=$totalRow?'Total':($kind==='items'?$key:($group['names'][$key]??'Sin identificar')); ?>
<tr <?= $totalRow?'class="origin-total"':'' ?>><th scope="row">
<?php if(!$totalRow&&$kind==='staff'&&$key>0): ?><button type="button" data-person="<?= (int)$key ?>"><?= $esc($labelRow) ?></button>
<?php else: ?><?= $esc($labelRow) ?><?php endif ?></th>
<td><?= $row[1]??'Pendiente' ?></td><td><?= $row[0] ?></td><td><?= $pctOrigin($row[0],$tot[0]) ?></td>
<?php foreach($cols as $index=>$labelState): ?><td><?= $row[$index]??'Pendiente' ?></td><td>
<?php if($row[0]&&$row[$index]!==null):?><meter min="0" max="<?= $row[0] ?>" value="<?= $row[$index] ?>" aria-label="<?= $esc($labelState.' · '.$labelRow) ?>"></meter> <?php endif ?><?= $pctOrigin($row[$index],$row[0]) ?></td><?php endforeach ?></tr>
<?php endforeach ?></tbody></table></div>
<?php endforeach ?></div>
<?php endforeach;endif ?>
</div>
