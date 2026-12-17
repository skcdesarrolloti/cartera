<?php
use App\Services\AdvisorAmounts as Balance;
$movement=$data['movement'];
$selectedEnd=$m&&$m<=$through?$m:$through;
?>
<div class="annual-head"><h2>Aporte al crecimiento por asesor</h2>
<label>Mes de cierre
<select id="growth-month">
<?php for($i=1;$i<=$through;$i++):?><option value="<?= $i ?>" <?= $selectedEnd===$i?'selected':'' ?>><?= $months[$i] ?> <?= $year ?></option><?php endfor ?>
</select></label></div>
<p class="muted">Cada celda reúne contratos y cánones en COP. El saldo resta las desocupaciones a los negocios nuevos. Las salidas corresponden al asesor original, incluso si ya se retiró.</p>
<?php for($i=1;$i<=$through;$i++):
$overall=Balance::totals($results,$i);
$sumMonth=Balance::derive($results[$i]);
$rowsToShow=[];
foreach($movement as $pid=>$person){
    $running=$person['running'][$i];
    if(!array_sum($running)&&isset($running['net']))continue;
    $rowsToShow[]=[$person['name'],$person['months'][$i],$running];
}
?>
<div class="scroll" data-growth="<?= $i ?>" <?= $i!==$selectedEnd?'hidden':'' ?>>
<?php if(!$movement||count(array_column(array_column($rowsToShow,2),'net'))!==count($rowsToShow)):?>
<p class="warn">Falta conciliar el detalle de uno o más meses. Las cifras incompletas aparecen con guion.</p>
<?php endif ?>
<table class="mini"><thead><tr><th rowspan="2">Asesor</th>
<th colspan="3" style="text-align:center"><?= $months[$i] ?></th><th colspan="3" style="text-align:center;background:#d8eee9">Acumulado a <?= mb_strtolower($months[$i]) ?></th></tr>
<tr><?php foreach(['Entradas','Salidas','Saldo','Entradas','Salidas','Saldo'] as $title):?><th><?= $title ?></th><?php endforeach ?></tr></thead>
<tbody>
<?php $rowsToShow[]=['Empresa',$sumMonth,$overall];
foreach($rowsToShow as $index=>[$who,$one,$all]):?>
<tr class="<?= $index===count($rowsToShow)-1?'chosen':'' ?>"><td><?= $h($who) ?></td>
<?php foreach([$one,$all] as $record)foreach([[9,'entryCop'],[50,49],['net','netCop']] as [$nKey,$vKey]):?>
<td style="<?= $nKey==='net'?'background:#eff8f6;font-weight:650':'' ?>">
<span class="<?= ($record[$nKey]??0)<0?'negative':'' ?>"><?= Balance::number($record[$nKey]??null,false) ?></span><br>
<span class="<?= ($record[$vKey]??0)<0?'negative':'' ?>"><?= Balance::number($record[$vKey]??null) ?></span></td>
<?php endforeach ?></tr><?php endforeach ?></tbody></table></div>
<?php endfor ?>
<script>
document.getElementById('growth-month').addEventListener('change',function(){
 document.querySelectorAll('[data-growth]').forEach(row=>row.hidden=row.dataset.growth!==this.value);
});
</script>
<p class="muted">Este selector solo cambia el cuadro de crecimiento. El acumulado incluye el mes elegido. La empresa incluye los contratos sin asignar. Los saldos no se suman a la facturación.</p>
