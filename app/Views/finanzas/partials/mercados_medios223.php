<h3 class="trend-heading">2.2.3 · Medios de procedencia · <?= $h($label) ?> · <?= $h($range) ?> <?= $year ?></h3>
<?php
if(empty($behavior['wins'])){$guide22('media',$sales);echo '<p>Medios pendientes de consulta.</p>';return;}
$prev223=!empty($comparison)&&!empty($previousBehavior['wins'])?$previousBehavior:null;
$aggregate223=static function($data){
    $rows=[];
    foreach($data['media']??[] as $name=>$cnt){
        $rows[$name]=[array_sum($cnt),array_sum($data['wins'][$name]),$data['wins'][$name]['first']];
    }
    uasort($rows,static fn($a,$b)=>$b<=>$a);
    return $rows;
};
$now223=$aggregate223($behavior);
$old223=$aggregate223($prev223);
$leader223=static function($rows,$col){
    unset($rows['Sin dato'],$rows['Por conciliar']);
    $best=$rows?max(array_column($rows,$col)):0;
    return $best?implode(' / ',array_keys(array_filter($rows,static fn($r)=>$r[$col]===$best))).' ('.$best.')':'Sin casos identificados';
};
$signal223=static function($old,$now){
    if($old===null||(!$old&&!$now))return '—';
    if(!$old)return '<span style="color:#405675">Sin base</span>';
    $diff=$now-$old;
    $color=$diff>0?'#00754d':($diff<0?'#ae2a19':'#855700');
    return '<strong style="color:'.$color.'">'.($diff>0?'▲ +':($diff<0?'▼ ':'● ')).number_format(100*$diff/$old,1,',','.').' %</strong>';
};
$sum223=static fn($rows)=>array_map(static fn($i)=>array_sum(array_column($rows,$i)),[0,1,2]);
?>
<nav aria-label="Detalle de medios" class="trend-detail">
<button type="button" class="btn active" data-channel223="summary" aria-pressed="true">Resumen por medio</button>
<button type="button" class="btn" data-channel223="district" aria-pressed="false">2.2.3.5 Medios por barrio</button>
</nav>
<?php $guide22('media',$sales); ?>
<div id="summary223">
<p><strong>Más búsquedas</strong> · <?= $h($leader223($now223,0)) ?> &nbsp; <strong>Más búsquedas con negocio</strong> · <?= $h($leader223($now223,1)) ?></p>
<p>Primer contacto identificado en <?= $number($behavior['first']) ?> de <?= $number($search['count']) ?> búsquedas<?= $prev223?' y en '.$number($prev223['first']).' de '.$number($sum223($old223)[0]).' en '.($year-1):'. Comparación anterior pendiente' ?>. Cuando falta, se usa provisionalmente la primera tarea del período. Los orígenes contradictorios quedan por conciliar.</p>
<p><small>▲ Verde · aumentó &nbsp; ● Amarillo · igual &nbsp; ▼ Rojo · disminuyó. Sin base indica que el año anterior registró cero. El guion indica falta de comparación. Los colores describen volumen, sin valorar rentabilidad.</small></p>
<div class="scroll"><table data-guide="media223"><thead><tr><th>Medio</th><th>Búsquedas <?= $year-1 ?></th><th>Búsquedas <?= $year ?></th><th>Variación</th><th>Con negocio <?= $year-1 ?></th><th>Con negocio <?= $year ?></th><th>Variación</th><th>Conversión <?= $year ?></th><th>Con negocio y origen identificado <?= $year ?></th></tr></thead><tbody>
<?php foreach([...array_keys($now223+$old223),null] as $src223):
$a223=$prev223?($src223===null?$sum223($old223):($old223[$src223]??[0,0,0])):null;
$b223=$src223===null?$sum223($now223):($now223[$src223]??[0,0,0]); ?>
<tr<?= $src223===null?' style="background:#edf5fa;font-weight:bold"':'' ?>><td><?= $h((string)($src223??'Total')) ?></td>
<?php foreach([0,1] as $i223): ?><td><?= $a223?$number($a223[$i223]):'—' ?></td><td><?= $number($b223[$i223]) ?></td><td><?= $signal223($a223[$i223]??null,$b223[$i223]) ?></td><?php endforeach ?>
<td><?= $shareOf($b223[1],$b223[0]) ?></td><td><?= $number($b223[2]) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<p>Cada búsqueda cuenta una sola vez aunque consulte varios portales. Con negocio significa que al menos una tarea registra <?= $sales?'una venta':'una entrega' ?> vinculada. El cierre puede ser posterior y las búsquedas recientes han tenido menos tiempo para concretarse. El total puede diferir de los contratos ejecutados en el período.</p>
<details><summary>Ver primer contacto, medios provisionales y participación de <?= $year ?></summary>
<div class="scroll"><table data-guide="channels"><thead><tr><th>Medio</th><th>Primer contacto</th><th>Provisionales</th><th>Búsquedas</th><th>Del total</th></tr></thead><tbody>
<?php foreach($behavior['media'] as $source=>$counts):?>
<tr><td><?= $h((string)$source) ?></td><td><?= $number($counts['first']) ?></td><td><?= $number($counts['task']) ?></td><td><?= $number(array_sum($counts)) ?></td><td><?= $shareOf(array_sum($counts),$search['count']) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<p>La tabla dinámica usa el medio de la última tarea para analizar la gestión. Puede diferir del origen.</p></details>

</div>
<?php require __DIR__.'/barrios223.php'; ?>
