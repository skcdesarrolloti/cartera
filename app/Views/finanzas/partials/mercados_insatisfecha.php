<?php
use App\Services\MarketUnmet;
$loss=$search['unmet']??[];
$lost=$loss['states']['lost']??0;
$causes=MarketUnmet::CAUSES;
$counts=[];
foreach($causes as $code23=>$unused)$counts[$code23]=array_sum($loss['months'][$code23]??[]);
arsort($counts);
$explainer=static fn($text)=>'<button type="button" class="question23" aria-label="Ayuda" title="'.$h($text).'">?</button>';
?>
<section id="insatisfecha" hidden>
<style>
#insatisfecha [hidden]{display:none!important}
#insatisfecha nav,#insatisfecha .axes23{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0}
#insatisfecha [data-unmet]{background:#edf4f8;color:#184777;border:0;padding:9px 14px}
#insatisfecha [aria-pressed=true]{background:#006d66;color:white}
#insatisfecha .question23{padding:0;border-radius:50%;width:22px;height:22px;background:white;color:#125685;border:1px solid}
#insatisfecha .cards23{display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:10px}
#insatisfecha article{padding:14px;background:#edf4f8;border-radius:10px}
#insatisfecha article:first-child{background:#d9f5ed}
#insatisfecha article strong{display:block;font-size:1.5rem}
#insatisfecha .scroll23{overflow:auto;max-height:55vh}
#insatisfecha th{white-space:nowrap;position:sticky;top:0;background:#eaf3f9}
#insatisfecha td:not(:first-child){text-align:right}
#insatisfecha progress{accent-color:#00756b;width:75px}
</style>
<nav aria-label="Operación de demanda insatisfecha">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op23=>$title23): ?>
<a class="btn <?= $line===$op23?'active':'' ?>" href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','line'=>$op23,'year'=>$year,'month'=>$m])) ?>#insatisfecha"><?= $title23 ?></a>
<?php endforeach ?>
</nav>
<h2>2.3 Demanda insatisfecha · <?= $sales?'Ventas':'Arriendos' ?> · <?= $h($range) ?> <?= $year ?></h2>
<nav aria-label="Apartados de demanda insatisfecha">
<?php foreach(['resumen'=>'Resumen','causas'=>'Causas de pérdida','impacto'=>'Impacto económico','tabla'=>'Tabla dinámica'] as $key23=>$title23): ?>
<button type="button" data-unmet="<?= $key23 ?>"><?= $title23 ?></button>
<?php endforeach ?>
</nav>
<p id="help23" role="status" hidden></p>
<?php if(!$closed): ?><p>El período aún no tiene meses cerrados.</p>
<?php elseif(!$loss): ?><p>Sin base conciliada de búsquedas. Actualiza los datos antes de interpretar las pérdidas.</p>
<?php else:
$base23=array_sum($loss['states']);
$money23=$loss['money']??[];
$n23=array_sum(array_column($money23,'n'));
$sum23=array_sum(array_column($money23,'sum'));
?>
<div data-section23="resumen">
<h3>¿Qué pasó con las <?= $number($base23) ?> búsquedas únicas? <?= $explainer('Se agrupan todas las tareas del mismo id de búsqueda dentro de la línea y período. Un negocio vinculado prevalece sobre un cierre anterior. Las demás se clasifican por su última tarea.') ?></h3>
<div class="cards23">
<?php foreach(MarketUnmet::STATES as $id23=>$name23): ?>
<article><?= $name23 ?><strong><?= $number($loss['states'][$id23]??0) ?></strong>
<progress max="<?= $base23 ?>" value="<?= $loss['states'][$id23]??0 ?>"></progress> <?= number_format(100*($loss['states'][$id23]??0)/$base23,1,',','.') ?> %</article>
<?php endforeach ?>
</div>
<p>Las postergadas pueden recuperarse. Los cierres por falta de respuesta quedan por confirmar. Las causas desconocidas de pérdidas registradas se muestran en la siguiente pestaña.</p>
<h3>Origen de las causas de pérdida <?= $explainer('Solo se atribuye al cliente una confirmación explícita. Una causa inferida es una hipótesis. La ausencia de confirmación puede deberse a falta de integración.') ?></h3>
<?php foreach($loss['sources']??[] as $src23=>$num23): ?><span style="margin-right:18px"><?= $h($src23) ?> · <b><?= $number($num23) ?></b></span><?php endforeach ?>
<?php if(empty($loss['sources']['Cliente'])): ?><p>Sin confirmaciones del cliente identificadas en el detalle recibido.</p><?php endif ?>
</div>
<div data-section23="causas" hidden>
<h3>¿Qué causas concentran las <?= $number($lost) ?> pérdidas registradas?</h3>
<div class="scroll23"><table><thead><tr><th>Causa principal <?= $explainer('Una por búsqueda. Las causas ambiguas o sin evidencia suficiente quedan sin confirmar.') ?></th><th>Total</th><th>Participación <?= $explainer('Porcentaje de todas las pérdidas registradas, incluidas las de causa desconocida.') ?></th>
<?php $span23=range($m?:1,$m?:$cut);foreach($span23 as $mo23): ?><th><?= $h($months[$mo23]) ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach($counts as $k23=>$qty23): ?><tr><td><?= $causes[$k23] ?></td><td><?= $qty23 ?></td><td><?php if($lost): ?><progress max="<?= $lost ?>" value="<?= $qty23 ?>"></progress> <?= number_format(100*$qty23/$lost,1,',','.') ?> %<?php else: ?>—<?php endif ?></td>
<?php foreach($span23 as $mo23): ?><td><?= $loss['months'][$k23][$mo23]??0 ?></td><?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
<p>Mes de creación de la última tarea del período. Un cero indica que no se identificaron casos con esa clasificación.</p>
</div>
<div data-section23="impacto" hidden>
<h3><?= $sales?'Precio máximo de compra':'Canon máximo mensual' ?> · COP <?= $explainer('Suma de los topes declarados en las búsquedas perdidas. Excluye montos inferidos de notas o anuncios. No representa ingresos, comisiones ni negocios garantizados.') ?></h3>
<p><strong><?= $n23?'$ '.$number($sum23):'Sin base monetaria' ?></strong> · <?= $n23 ?> de <?= $lost ?> pérdidas con tope registrado. Quedan <?= $lost-$n23 ?> sin valorar.</p>
<p>Este valor mide presupuesto potencial de clientes. El ingreso dejado de percibir sigue sin determinar.</p>
<div class="scroll23"><table><thead><tr><th>Causa</th><th>Con tope / perdidas</th><th>Suma de topes</th><th>Promedio con dato</th></tr></thead><tbody>
<?php foreach($counts as $k23=>$qty23): if(!$qty23)continue;$v23=$money23[$k23]??null; ?>
<tr><td><?= $causes[$k23] ?></td><td><?= $v23['n']??0 ?> / <?= $qty23 ?></td><td><?= $v23?'$ '.$number($v23['sum']):'—' ?></td><td><?= $v23?'$ '.$number($v23['sum']/$v23['n']):'—' ?></td></tr>
<?php endforeach ?></tbody></table></div>
</div>
<div data-section23="tabla" hidden>
<h3>¿Dónde se concentran las pérdidas? <?= $explainer('Cada celda cuenta búsquedas únicas. Los barrios alternativos se mantienen juntos. El consultor y el medio corresponden a la última tarea, sin atribuir responsabilidad por la pérdida.') ?></h3>
<p>Barrio, tipo, estrato y presupuesto pueden incluir indicios del 2.1. El impacto económico utiliza solo topes declarados.</p>
<div class="axes23"><label>Filas<select id="row23"></select></label><label>Columnas<select id="col23"></select></label><label>Origen de la causa<select id="source23"><option value="">Todos</option></select></label></div>
<div class="scroll23"><table id="pivot23"></table></div>
</div>
<p><small>Fuente · Reportes Gerenciales SKC · Detalle de conversión de tickets · Meses cerrados. Vuelve a consultar el año completo para contar búsquedas únicas entre meses.</small></p>
<?php endif ?>
<script>
(()=>{
 const rows=<?= json_encode(array_values($loss['pivot']??[]),JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
<?php require __DIR__.'/unmet.js'; ?>
})();
</script>
</section>
