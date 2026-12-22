<?php
use App\Services\SalesReview;
?>
<small>VENTAS · <?= $h($goalPeriod) ?></small>
<h2>1.1 Crecimiento y fortalecimiento comercial</h2>
<p><b>Actualizar metas</b> consulta el presupuesto de Ventas de Reportes Gerenciales. Solo se incluyen personas con valor de negocios positivo en el año. Cada alianza se muestra por separado.</p>
<?php if(!$salesTargets):?>
<p class="warn"><?= $salesTargets===null?'No se pudo conciliar el presupuesto. Vuelve a consultar.':'Sin presupuesto de ventas en pesos para este año.' ?></p>
<?php return; endif ?>
<?php foreach($salesTargets as $personId=>$plan):
$ref=$plan['ref'];
$visible=$m?array_intersect_key($plan['rows'],[$m=>true]):$plan['rows'];
$sumSales=static function($key)use($visible){
    $values=array_column($visible,$key);
    return !$values||in_array(null,$values,true)?null:array_sum($values);
};
$ally=isset(SalesReview::EXTERNAL[$personId]);
?>
<h3><?= $h($plan['name']) ?> · <?= $ally?'Alianza · apoyo propuesto':'Plan comercial' ?></h3>
<?php if($ally):?><small><?= $h(SalesReview::SUPPORT) ?></small><?php endif ?>
<?php if(!$visible):?><p>Sin asignación para este mes.</p><?php continue;endif ?>
<?php if(count($plan['rows'])<12):?><p>El presupuesto tiene <?= count($plan['rows']) ?> meses registrados. Se calculan solo los meses asignados.</p><?php endif ?>
<div class="cards">
<?php foreach(['budget'=>'Presupuesto de ventas','sales'=>'Ventas por cerrar','marketing'=>'Compradores de Mercadeo','captures'=>'Captaciones estimadas'] as $key=>$label):?>
<div><?= $label ?><strong><?= $key==='budget'?$money($sumSales($key)):$fmtGoal($sumSales($key)) ?></strong></div>
<?php endforeach ?>
</div>
<p>Escenario <?= $plan['strict']?'con cumplimiento independiente de cada mes':'con compensación entre meses' ?>. Solo el valor en pesos viene del presupuesto. Los compradores de Mercadeo están incluidos en el total de compradores.</p>
<?php if(!$plan['price']||$plan['share']===null):?><p class="warn">Falta referencia histórica. Completa los supuestos para calcular las cifras pendientes.</p><?php endif ?>
<div class="scroll"><table class="growth-board"><thead><tr><th>Mes</th><th>Presupuesto COP</th><th>Cierres</th><th>Compradores totales</th><th>De Mercadeo</th><th>Captaciones</th></tr></thead><tbody>
<?php foreach($visible as $n=>$v):?>
<tr><td><?= $h($months[$n]) ?></td><td><?= $money($v['budget']) ?></td>
<?php foreach(['sales','buyers','marketing','captures'] as $key):?><td><?= $fmtGoal($v[$key]) ?></td><?php endforeach ?></tr>
<?php endforeach ?></tbody>
<?php if(!$m):?><tfoot><tr><th>Total</th><?php foreach(['budget','sales','buyers','marketing','captures'] as $key):?><th><?= $fmtGoal($sumSales($key)) ?></th><?php endforeach ?></tr></tfoot><?php endif ?>
</table></div>
<p><b>Supuestos de trabajo</b> · <?= $money($plan['price']) ?> por venta · cierre del <?= $h($plan['buyers']) ?> % de compradores · <?= $plan['share']===null?'aporte pendiente':number_format($plan['share'],2,',','.').' % de Mercadeo' ?> · venta del <?= $h($plan['rotation']) ?> % de los inmuebles · <?= $plan['inventory'] ?> disponibles descontados al inicio del año.</p>
<p>Prepara compradores e inventario antes del mes de cierre. Cada necesidad de compra cuenta una vez, aunque consulte varios inmuebles.</p>
<details <?= !$plan['price']||$plan['share']===null?'open':'' ?>><summary>¿Cómo se calcula? · Ajustar supuestos</summary>
<p><b>Referencia de enero a <?= $h($months[$plan['cut']]??'sin cierre') ?> de <?= $year-1 ?>.</b> Ejecución de ventas · <?= $ref['sales'] ?> registros con precio, promedio <?= $money($ref['price']) ?>. Tickets de Venta · <?= $ref['share']===null?'sin base verificable':$ref['digital'].' de '.$ref['all'].' por medios digitales' ?>. Captaciones exclusivas de venta · <?= $ref['sold'] ?> de <?= $ref['stock'] ?> con estado Vendido. Ese estado por sí solo no acredita un cierre de SKC.</p>
<p>El presupuesto en COP se divide por el precio estimado y se redondea hacia arriba. En modo acumulado se restan los cierres previstos hasta el mes anterior. El redondeo de compradores y captaciones también se compensa entre meses.</p>
<p>El piloto supone un cierre por cada 50 compradores (2 %) y uno por cada 10 inmuebles (10 %). Son hipótesis para probar. La participación digital histórica aproxima el aporte de Mercadeo, pendiente de confirmar con campañas. El inventario apto se descuenta una sola vez del año. Cero indica que se calcula la necesidad bruta.</p>
<div style="display:flex;gap:14px;flex-wrap:wrap;align-items:end">
<?php foreach(['price'=>'Precio estimado COP','buyers'=>'Comprador a venta %','share'=>'Aporte de Mercadeo %','rotation'=>'Inmueble a venta %','inventory'=>'Inventario inicial apto'] as $key=>$title):?>
<label><?= $title ?><input form="advisor-year" style="display:block;max-width:160px" type="number" min="<?= $key==='price'?1:(in_array($key,['share','inventory'])?0:0.01) ?>" max="<?= $key==='price'?10000000000000:($key==='inventory'?100000:100) ?>" step="<?= in_array($key,['price','inventory'])?'1':'0.0001' ?>" name="scenario[<?= $personId ?>][<?= $key ?>]" value="<?= $h($plan[$key]??'') ?>"></label>
<?php endforeach ?>
<label>Exigencia<select form="advisor-year" name="scenario[<?= $personId ?>][strict]"><option value="0">Acumulada</option><option value="1" <?= $plan['strict']?'selected':'' ?>>Cada mes</option></select></label>
<button form="advisor-year">Recalcular escenario</button>
</div>
<p>Los cambios son de consulta. <a href="?view=markets&amp;focus=growth&amp;line=venta&amp;year=<?= $year ?>&amp;periodo=<?= $m ?>">Restablecer referencias</a></p>
</details>
<?php endforeach ?>
<script>
document.getElementById('advisor-year').addEventListener('formdata',event=>{
 if(document.getElementById('report-year').value!=='<?= $year ?>'){
   for(const key of [...event.formData.keys()])if(key.startsWith('scenario['))event.formData.delete(key);
 }
});
</script>
