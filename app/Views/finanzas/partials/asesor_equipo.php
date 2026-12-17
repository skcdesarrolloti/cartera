<?php
use App\Services\AdvisorAmounts as Amount;
use App\Services\AdvisorReview as Review;
$people=$data['comparison'];
$columns=['count'=>'Negocios','amount'=>'Cánones COP',0=>'Eficacia',1=>'Eficiencia',2=>'Efectividad',3=>'Productividad'];
if(!$closed)$columns=['count'=>'Meta de negocios','amount'=>'Meta en COP','studies'=>'Estudios','required'=>'Conversión requerida'];
$bars=$peaks=[];
foreach($people as $personId=>$person){
    $p=$person['plan'];$real=$person['actual'];$shown=$closed?$real:$p;
    $bars[$personId]=['count'=>$shown[9]??null,'amount'=>$shown['entryCop']??null,
        'studies'=>$p[14]??null,'required'=>isset($p[9])&&($p[14]??0)>0?100*$p[9]/$p[14]:null]+$person['rates'];
    foreach($columns as $k=>$label)$peaks[$k]=max($peaks[$k]??0,$bars[$personId][$k]??0);
}
?>
<h2><?= $closed?'Resultados por asesor':'Metas por asesor' ?></h2>
<?php if(!$people):?><p class="warn">Sin desglose disponible para este período.</p><?php else:?>
<div class="scroll"><table class="team-bars">
<thead><tr><th>Asesor</th><?php foreach($columns as $k=>$label):?>
<th title="<?= $h(Review::FORMULAS[$k]??$label) ?>"><?= $label ?></th><?php endforeach ?></tr></thead>
<tbody>
<?php foreach($people as $personId=>$person): $p=$person['plan']; ?>
<?php if(!($p[9]??0)&&!($person['actual'][9]??0)&&!($person['actual']['total']??0))continue; ?>
<tr><td><?php if(isset($team[$personId])):?><a href="?view=month&amp;advisor=<?= $personId ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?>"><?= $h($person['name']) ?></a><?php else:?><?= $h($person['name']) ?><?php endif ?></td>
<?php foreach($columns as $k=>$label):$value=$bars[$personId][$k];?>
<td><?php if($value===null):?>—<?php else:?>
<strong><?= is_int($k)||$k==='required'?Review::format($k==='required'?0:$k,$value):Amount::number($value,$k==='amount') ?></strong>
<span class="track"><i style="width:<?= $peaks[$k]?round(100*$value/$peaks[$k],2):0 ?>%"></i></span>
<?php endif ?>
<?php if($closed&&in_array($k,['count','amount'],true)&&isset($p[$k==='count'?9:'entryCop'])):?>
<small>Meta <?= Amount::number($p[$k==='count'?9:'entryCop'],$k==='amount') ?></small><?php endif ?></td>
<?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
<p class="muted">Cada columna compara a los asesores con el mayor valor de esa columna. El guion indica que falta una base comparable. <?= $closed?'La productividad se mide en negocios por mes con meta.':'La conversión requerida es la meta de negocios dividida entre los estudios previstos.' ?></p>
<?php if($closed):?>
<details><summary>Desocupaciones y bases de los indicadores por asesor</summary>
<div class="scroll"><table><tr><th>Asesor</th><th>Salidas</th><th>Canon de salida</th><th>Tareas</th><th>Con estudio</th><th>Estudios</th><th>Entregados de aprobados</th></tr>
<?php foreach($people as $person):?><tr><td><?= $h($person['name']) ?></td>
<?php foreach([50,49,'tasks','linked','total','entregados'] as $k):?><td><?= Amount::number($person['actual'][$k]??null,$k===49) ?></td><?php endforeach ?></tr><?php endforeach ?></table></div>
<p class="muted">Las salidas corresponden al asesor original. La meta de desocupaciones es de la empresa.</p></details>
<?php endif;endif ?>
