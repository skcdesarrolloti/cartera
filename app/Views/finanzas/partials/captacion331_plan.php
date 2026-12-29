<?php
use App\Services\CaptureStrategy331 as Plan331;
$esc331=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$months331=\App\Services\AdvisorReview::MONTHS;
$before=$yr-1;
$counts331=static fn($rows,$key)=>$rows===null?null:($rows[$key][0]??0);
?>
<div data-comparison331>
<?php if(!$available||!$audit): ?>
<p><?= !$available?'Sin dos períodos cerrados comparables. Seleccione otro período.':'No fue posible conciliar las fuentes. Vuelva a consultar.' ?></p>
<?php else: ?>
<h3>Diagnóstico de captación · <?= $period?$months331[$period]:'Enero a '.mb_strtolower($months331[$last]) ?> · <?= $before ?> y <?= $yr ?></h3>
<?php if($selected331!==$yr): ?><p class="warn">El año <?= $selected331 ?> aún no tiene meses cerrados. La referencia histórica llega hasta <?= $yr ?>.</p><?php endif ?>
<?php foreach(['rent'=>'Arriendos','sale'=>'Ventas','mixed'=>'Mixtos'] as $mode=>$title):
$a=$audit['groups'][$before][$mode]??null;$b=$audit['groups'][$yr][$mode]??null; ?>
<div data-line331="<?= $mode ?>">
<?php if(!$a||!$b): ?><p>Falta conciliar una de las dos bases de <?= $title ?>.</p></div><?php continue;endif ?>
<h3><?= $title ?> · <?= $a['totals'][0] ?> → <?= $b['totals'][0] ?> captaciones · <?= Plan331::delta($a['totals'][0],$b['totals'][0]) ?></h3>
<div class="scroll"><table><thead><tr><th>Procedencia declarada</th><th><?= $before ?></th><th><?= $yr ?></th><th>Variación</th><th>Meses con caída</th></tr></thead><tbody>
<?php foreach(Plan331::CHANNELS as $key):
$x=$counts331($a['items'],$key);$z=$counts331($b['items'],$key);
$down=0;foreach($b['months'] as $i=>$row)if($row[$key]<$a['months'][$i][$key])++$down; ?>
<tr><th><?= $key ?></th><td><?= $x ?></td><td><?= $z ?></td><td><?= Plan331::delta($x,$z) ?></td><td><?= $down ?> de <?= count($b['months']) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<p>«Aviso» cuenta fichas cuya procedencia se registró así. Para revisar instalaciones y retoques consulte Mercado y publicidad → Avisos en fachada → Gestión de avisos. Club PPH conserva su procedencia propia. Un cero indica que no hubo fichas registradas en esa fuente.</p>
<details><summary>¿Cuándo cambió cada fuente? · Detalle mensual</summary>
<p>Cada par muestra <?= $before ?> → <?= $yr ?> por fecha de publicación. Un mes con menos captaciones cuenta como caída, independientemente de su tamaño.</p>
<div class="scroll"><table><thead><tr><th>Mes</th><?php foreach(Plan331::CHANNELS as $key): ?><th><?= $key ?></th><?php endforeach ?></tr></thead>
<tbody><?php foreach($b['months'] as $i=>$row): ?><tr><th><?= $months331[$i] ?></th><?php foreach(Plan331::CHANNELS as $key): ?><td><?= $a['months'][$i][$key] ?> → <?= $row[$key] ?></td><?php endforeach ?></tr><?php endforeach ?></tbody></table></div></details>
<?php if($mode!=='mixed'): ?>
<details><summary>¿En qué consultores se concentra el cambio?</summary>
<p>Hasta tres consultores con mayor volumen combinado de todas las fuentes. Cada par compara <?= $before ?> → <?= $yr ?>. Un guion indica falta de conciliación. Revise asignación y meses activos antes de evaluar desempeño.</p>
<div class="scroll"><table><thead><tr><th>Consultor</th><th>Todas las fuentes</th><?php foreach(Plan331::CHANNELS as $key): ?><th><?= $key ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach($audit['people'][$mode]??[] as $id=>$values): ?>
<tr><th><?= $esc331($audit['names'][$id]??'Sin nombre') ?></th><td><?= $counts331($a['staff'],$id)??'—' ?> → <?= $counts331($b['staff'],$id)??'—' ?></td>
<?php foreach(Plan331::CHANNELS as $key): ?><td><?= $counts331($values[$before]??null,$key)??'—' ?> → <?= $counts331($values[$yr]??null,$key)??'—' ?></td><?php endforeach ?></tr>
<?php endforeach ?></tbody></table></div></details>
<?php endif ?>
<div class="intro331">
<b>¿Cambió la gestión o la clasificación?</b>
<?php
$refs=static fn($group)=>array_sum(array_map(static fn($key)=>$group['items'][$key][0]??0,['Referido','Referido propietario','Referido inquilino']));
$other=static fn($g)=>$g['totals'][0]-array_sum(array_map(static fn($key)=>$g['items'][$key][0]??0,Plan331::CHANNELS));
$fall=[];foreach(Plan331::CHANNELS as $key)if($counts331($a['items'],$key)>$counts331($b['items'],$key))$fall[]=$key;
?>
<p>Referido sin subtipo · <?= $counts331($a['items'],'Referido') ?> → <?= $counts331($b['items'],'Referido') ?>. Referidos de las tres categorías · <?= $refs($a) ?> → <?= $refs($b) ?>. Resto de fuentes fuera del cuadro · <?= $other($a) ?> → <?= $other($b) ?>.</p>
<?php if($counts331($a['items'],'Ruta')||$counts331($b['items'],'Ruta')): ?><p>Existe otra etiqueta «Ruta» · <?= $counts331($a['items'],'Ruta') ?> → <?= $counts331($b['items'],'Ruta') ?>. Valide su equivalencia antes de sumar.</p><?php endif ?>
<p><?= $counts331($b['items'],'Referido propietario')<$counts331($a['items'],'Referido propietario')&&$counts331($b['items'],'Referido')>$counts331($a['items'],'Referido')?'El aumento de referidos genéricos podría ocultar parte de la caída de propietarios. Compruebe el subtipo original.':'La evolución de los referidos genéricos no permite atribuir una reclasificación.' ?> Las publicaciones miden resultados registrados. Para separar el efecto de la gestión del registro se necesita el historial del origen por ficha y la actividad previa.</p>
<b>Prioridades para <?= max($selected331,$yr+1) ?></b>
<p><?= $fall?'Revisar primero las fuentes que disminuyeron · '.implode(', ',$fall).'.':'Ninguna de las fuentes disminuyó. Compruebe calidad y continuidad.' ?></p>
<p>Por ruta · Compare recorridos realizados, oportunidades y publicaciones. Captadores · Revise asignaciones activas y precaptaciones que llegaron a publicación. Propietarios · Verifique el referente original y su subtipo en Llamadas. <?= $mode==='sale'?'Compruebe mandato y autorización de venta.':($mode==='rent'?'Confirme disponibilidad y canon.':'Conserve una sola ficha por inmueble.') ?></p>
</div></div>
<?php endforeach ?>
<details><summary>Control de registro · Llamadas de captación de toda la empresa</summary>
<p>Se cuentan llamadas, incluso repetidas. Las dos líneas comparten este dato. La fecha del contacto puede diferir de la publicación. No sume estos conteos a los inmuebles.</p>
<?php foreach([$before,$yr] as $y):$c=$audit['calls'][$y]??[]; ?>
<p><b><?= $y ?></b> · Llamadas <?= $c['n']??'—' ?> · Tareas <?= $c['tickets']??'—' ?></p>
<p><?php foreach($c['medios']??[] as [$key,$qty]): ?><?= $esc331($key) ?> (<?= $qty ?>) · <?php endforeach ?></p>
<?php endforeach ?></details>
<?php endif ?></div>