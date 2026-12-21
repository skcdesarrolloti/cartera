<?php
$p=$offer['portfolio']??null;
$g=$offer['goals']??[];
$c=$offer['coverage']??null;
$end=$month?:$cut;
$money=static fn($n)=>$n===null?'Pendiente':'$ '.number_format($n,0,',','.');
$target=$g[$end][13]??null;
$currentEnd=$year===$current&&(int)$now->format('n')===$end;
$diff=isset($p,$target)&&$currentEnd&&$target>0?$target-$p['count']:null;
?>
<style>
.offer-download{padding:10px 14px;border-radius:8px;background:#00685f;color:white;font-weight:650;text-decoration:none}.offer-download:hover{background:#125987;color:white}
.offer-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px}
.offer-columns{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(270px,100%),1fr));gap:18px}
.offer-columns table{min-width:0;width:100%}.offer-columns td:first-child{white-space:normal}
.offer-columns .scroll{max-height:365px}
.offer-meter{height:6px;background:#deebf3;border-radius:4px;overflow:hidden;margin:6px 0}
.offer-meter span{display:block;height:100%;background:#00776f}
@media print{aside,header,nav,.offer-head button,#progress,.switch-tool,.lines,.explain{display:none!important}.shell,.offer-columns{display:block!important}.offer-columns .scroll,.scroll{max-height:none!important;overflow:visible!important}tr,.cards,.next-step,h3{break-inside:avoid}section{box-shadow:none;padding:10px}table{min-width:0!important;font-size:10px}}
</style>
<section>
<div class="offer-head"><h2><?= $id?'Oferta del consultor':'Oferta de la empresa · Supervisión y Mercadeo' ?></h2><?php if($p):?><a class="offer-download" href="<?= $h($viewUrl('oferta').'&pdf=1') ?>">Abrir <?= $id?'informe individual':'informe consolidado' ?> · PDF</a><?php endif ?></div>
<p><b><?= $h($who) ?></b> · <?= $h($label) ?></p>
<?php if($id){$originCompany=false;$originMonth=$month;require __DIR__.'/partials/captaciones_panel.php';} ?>
<h3>Inventario publicado hoy · <?= $now->format('d/m/Y') ?></h3>
<?php if(!$p):?><p class="note">Pendiente de conciliar la oferta de arriendos de este filtro.</p>
<?php else:?>
<div class="cards"><?php foreach(['Publicados para arriendo'=>$num($p['count']),'Con canon'=>$num($p['known']),'Canon medio'=>$money($p['known']?$p['sum']/$p['known']:null),'Suma de cánones conocidos'=>$money($p['sum'])] as $title=>$amount):?><div><?= $h($title) ?><b><?= $h($amount) ?></b></div><?php endforeach ?></div>
<p>Incluye arriendo y oferta mixta. Falta confirmar el canon de <?= $num($p['count']-$p['known']) ?> inmuebles. Verifica disponibilidad antes de ofrecerlos.</p>
<?php if(!$currentEnd):?><p>Meta de oferta al corte seleccionado · <b><?= $num($target) ?></b>. El saldo histórico por responsable está pendiente. Selecciona el mes en curso para comparar con la oferta actual.</p><?php endif ?>
<?php if(isset($diff)):?><p class="next-step"><?= $diff>0?'Faltan '.$num($diff):'Excedente de '.$num(-$diff) ?> publicaciones frente a la meta de <?= $num($target) ?> del mes actual. Referencia provisional hasta conciliar el alcance del presupuesto.</p><?php endif ?>
<div class="offer-columns"><?php foreach(['barrio'=>'Dónde está la oferta','tipo'=>'Qué inmuebles hay','valor_arriendo'=>'Rango de canon mensual'] as $key=>$title):
$list=$p['mix'][$key];?>
<div><h3><?= $title ?></h3>
<?php if(!$list):?><p class="note">El desglose no está disponible o no concilia.</p><?php else:?>
<div class="scroll"><table><thead><tr><th>Grupo</th><th>Inmuebles</th><th>Participación</th></tr></thead><tbody>
<?php foreach($list as $name=>$number):?><tr><td><?= $h($name) ?><div class="offer-meter"><span style="width:<?= (int)round(100*$number/max($list)) ?>%"></span></div></td><td><?= $num($number) ?></td><td><?= $pct($number,$p['count']) ?></td></tr><?php endforeach ?>
</tbody></table></div><?php endif ?></div><?php endforeach ?></div>
<small>Distribuciones independientes del inventario actual. El período elegido se aplica a las metas y las búsquedas. Reportes entrega los cánones agrupados sin vínculo individual con el barrio.</small>
<?php endif ?></section>
<section><h2>Metas y gestión · <?= $year ?></h2>
<p>La oferta es el saldo esperado al final de cada mes. Precaptaciones y captaciones son actividades del mes que se acumulan por separado.</p>
<div class="scroll"><table><thead><tr><th>Mes</th><th>Meta de oferta</th><th>Incremento</th><th>Precaptación / meta</th><th>Captación / meta</th><th>Precaptaciones acum.</th><th>Captaciones acum.</th></tr></thead><tbody>
<?php $sum=[3=>0,5=>0];foreach(\App\Services\AdvisorReview::MONTHS as $i=>$name):
$plan=$g[$i]??[];$r=$offer['results'][$i]??[];
foreach([3,5] as $k)$sum[$k]=isset($r[$k],$sum[$k])?$sum[$k]+$r[$k]:null;
if($month&&$i>$month)break;?>
<tr <?= $i===$end?'style="background:#e1f3ee;font-weight:bold"':'' ?>><td><?= $name ?></td><td><?= $num($plan[13]??null) ?></td><td><?= isset($plan[13],$g[$i-1][13])?$num($plan[13]-$g[$i-1][13]):'—' ?></td>
<?php foreach([3,5] as $k):?><td><?= $num($r[$k]??null) ?> / <?= $num($plan[$k]??null) ?></td><?php endforeach ?>
<td><?= $num($sum[3]) ?></td><td><?= $num($sum[5]) ?></td></tr><?php endforeach ?></tbody></table></div>
<p class="note">Falta el vínculo entre precaptación y captación por inmueble para medir conversión. El inventario de hoy no reemplaza el saldo histórico del consultor. Las actividades sin ejecución verificable quedan pendientes.</p>
</section>
<section><h2><?= $id?'Qué falta para atender tus búsquedas':'Cobertura de demanda · Supervisión y Mercadeo' ?> · <?= $h($label) ?></h2>
<?php if(!$c||!$c['n']):?><p class="note"><?= $pending?'Mes sin cerrar.':'Sin búsquedas conciliadas.' ?> La tasa queda pendiente.</p>
<?php else:?>
<div class="cards">
<div>Búsquedas únicas<b><?= $num($c['n']) ?></b></div>
<div>Ficha completa <?= $help('Barrio confirmado, tipo y presupuesto con rango o tope, divididos por las búsquedas únicas.') ?><b><?= $pct($c['full'],$c['n']) ?></b></div>
<div>Sin publicación por zona y tipo <?= $help('Solo entre búsquedas medibles. Se exige ausencia en todos los barrios pedidos en la fecha de la búsqueda. La prueba no incluye precio, tamaño ni condiciones.') ?><b><?= $c['measured']?$pct($c['gap'],$c['measured']):'Pendiente' ?></b><?= $c['gap'] ?> de <?= $c['measured'] ?> medibles</div>
<div>Sin base de cobertura<b><?= $num($c['n']-$c['measured']) ?></b></div>
</div>
<p>Presupuestos · <?= $c['ranges'] ?> con rango, <?= $c['limits'] ?> solo con tope y <?= $c['n']-$c['ranges']-$c['limits'] ?> pendientes. Faltan <?= $c['unknown']['Barrio pedido']??0 ?> barrios solicitados y <?= $c['unknown']['Tipo solicitado']??0 ?> tipos. Una búsqueda puede tener varios faltantes.</p>
<div class="scroll"><table><thead><tr><th>Mes</th><th>Búsquedas</th><th>Fichas completas</th><th>Medibles</th><th>Sin publicación</th><th>De ellas, sin negocio</th></tr></thead><tbody>
<?php foreach($c['monthly'] as $i=>$line):?><tr><td><?= $months[$i]??'Sin fecha' ?></td><td><?= $line['all'] ?></td><td><?= $line['full'] ?></td><td><?= $line['measured'] ?></td><td><?= $line['measured']?$line['gap']:'—' ?></td><td><?= $line['measured']?$line['lost']:'—' ?></td></tr><?php endforeach ?>
</tbody></table></div>
<h3>Prioridades de captación por barrio y tipo</h3>
<?php if(!$c['priority']):?><p class="note">Sin brechas confirmadas con esta base. Completar los datos pendientes antes de concluir que la demanda está cubierta.</p>
<?php else:foreach($c['priority'] as $key=>$n):?><p><?= $h($key) ?> · <?= $n ?> búsquedas</p><?php endforeach;endif ?>
<div class="next-step"><b><?= $id?'Próximo contacto':'Indicadores propuestos para la empresa' ?></b>
<?php if($id):?> · Confirmar ubicación, tipo, canon mínimo y máximo, administración y área antes de pedir otra captación.
<?php else:?> · Supervisión debe verificar el 100 % de las fichas. Mercadeo y Captación deben reducir hacia el 0 % las búsquedas medibles sin publicación. Revisar juntos las pérdidas y documentar si faltó oferta, precio compatible o seguimiento.<?php endif ?></div>
<p>Se cuenta una vez cada búsqueda, aunque acepte varios barrios. Una publicación no garantiza que el canon sea compatible. La demanda insatisfecha por todas las causas sigue pendiente de verificación.</p>
<?php endif ?></section>
