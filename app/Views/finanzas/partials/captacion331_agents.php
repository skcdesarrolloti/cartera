<?php
use App\Services\AdvisorReview;
$esc=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$months=AdvisorReview::MONTHS;
?>
<div data-comparison331>
<?php if(!$available||!$audit): ?>
<p><?= !$available?'Seleccione un período cerrado comparable.':'Consulta pendiente. Vuelva a consultar.' ?></p>
<?php else: ?>
<h3>Fuente Captadores · <?= $period?$months[$period]:'Enero a '.mb_strtolower($months[$last]) ?> · <?= $yr-1 ?> y <?= $yr ?></h3>
<?php if($selected331!==$yr): ?><p>Para planear <?= $selected331 ?> se usa el último año con meses cerrados.</p><?php endif ?>
<p>Activo significa que el funcionario figura en al menos una ficha nueva publicada en el período. La fuente no identifica por separado al captador externo. Una cuenta de retirado puede agrupar personas.</p>
<details class="intro331"><summary>¿Cómo interpretar las cifras y los códigos?</summary>
<p>Las fichas mixtas se cuentan aparte. Un funcionario puede aportar en varias modalidades. El estado actual puede cambiar y las fichas antiguas han tenido más tiempo para cerrar.</p>
<p>Abra cada fila para ver barrio y tipo. El código se infiere únicamente si coincide la cantidad de candidatos por funcionario, mes, modalidad y barrio con tipos compatibles. Una coincidencia requiere validación en Comercial.</p>
<p>El cruce busca negocios del mismo inmueble desde su publicación hasta el último mes seleccionado del año más reciente. En ventas exige intermediación propia confirmada. Puede corresponder a otro ciclo. La ausencia de cruce no descarta un negocio. El guion indica dato pendiente.</p></details>
<?php foreach(['rent'=>'Arriendos','sale'=>'Ventas','mixed'=>'Mixtos'] as $mode=>$title): ?>
<div data-line331="<?= $mode ?>">
<?php foreach([$yr,$yr-1] as $y):
$g=$audit[$y][$mode]??null;
if(!$g){echo "<p>$y · Pendiente de conciliación</p>";continue;}
$total=array_sum(array_column($g['people'],1));
?>
<h3><?= $title ?> · <?= $y ?> · <?= $total ?> fichas · <?= count(array_filter(array_keys($g['people']))) ?> cuentas activas</h3>
<?php if(!$total)continue; ?>
<p><?= $esc(implode(" · ",array_map(static fn($t)=>$t["categoria"]." (".$t["total"].")",$g["types"]))) ?></p>
<div class="scroll"><table><thead><tr><th>Funcionario de captación</th><th>Fichas nuevas</th>
<?php if($mode!=='sale'): ?><th>Arrendadas hoy</th><?php endif ?>
<?php if($mode!=='rent'): ?><th>Vendidas hoy</th><?php endif ?>
<th>Con cruce de negocio</th></tr></thead><tbody>
<?php $matched=0;foreach($g['people'] as $id=>[$name,$n]):
$rows=$g['rows'][$id]??[];
$hits=count(array_filter($rows,static fn($r)=>str_contains($r[5],' · ')));
$matched+=$hits; ?>
<tr><th><details><summary><?= $esc($name) ?></summary>
<?php if(!$rows): ?>Detalle pendiente<?php endif ?>
<?php foreach($rows as [$m,$zone,$type,$qty,$code,$status]): ?>
<p style="white-space:normal;font-weight:400"><?= $esc($months[$m].' · '.$zone.' · '.$type.' × '.$qty) ?><br><?= $code?'#'.$esc($code):'Código pendiente' ?> · <?= $esc($status) ?></p>
<?php endforeach ?></details></th><td><?= $n ?></td>
<?php foreach(['rent','sale'] as $k)if($mode==='mixed'||$mode===$k): ?><td><?= $g[$k]===null?'—':($g[$k][$id][1]??0) ?></td><?php endif ?>
<td><?= $hits?:'—' ?></td></tr>
<?php endforeach ?>
<tr><th>Total</th><td><?= $total ?></td>
<?php foreach(['rent','sale'] as $k)if($mode==='mixed'||$mode===$k): ?><td><?= $g[$k]===null?'—':array_sum(array_column($g[$k],1)) ?></td><?php endif ?>
<td><?= $matched?:'—' ?></td></tr></tbody></table></div>
<?php endforeach ?></div>
<?php endforeach;endif ?>
</div>
