<?php
$number=static fn($n)=>number_format($n,0,',','.');
$label=$sales?'Ventas':'Arriendos';
$search=$profile['search']??null;
$closed=$cut && $m<=$cut;
$range=$m?$months[$m]:($cut && $cut<12?'Enero a '.mb_strtolower($months[$cut]):'Todo el año');
$budget=$sales?'Precio de compra':'Canon mensual';
?>
<section id="caracterizacion">
<style>
#caracterizacion .profile-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,265px),1fr));gap:16px;margin:16px 0}
#caracterizacion article{padding:14px;border:1px solid #dae6ef;border-radius:10px}
#caracterizacion .metric{display:flex;justify-content:space-between;gap:8px;align-items:baseline}
#caracterizacion .metric strong{white-space:nowrap}
#caracterizacion progress{display:block;width:100%;height:10px;accent-color:#008477;margin:3px 0 10px}
#caracterizacion h3{margin-top:12px}
#caracterizacion nav{margin-bottom:16px}
</style>
<nav aria-label="Línea de demanda">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $key=>$name):?>
<a class="btn <?= $line===$key?'active':'' ?>" <?= $line===$key?'aria-current="page"':'' ?> href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','line'=>$key,'year'=>$year,'month'=>$m,'advisor'=>$selectedAdvisor])) ?>#caracterizacion"><?= $name ?></a>
<?php endforeach ?>
</nav>
<h2>2.1 Caracterización de la demanda · <?= $label ?> · <?= $h($range) ?> <?= $year ?></h2>
<?php if(!$closed):?>
<p class="warn">Este período aún no tiene cierre. Selecciona un mes cerrado para consultar la demanda registrada.</p>
<?php elseif(!$profile):?>
<p class="warn">Reportes no entregó una base verificable para este período. Vuelve a consultar.</p>
<?php else:?>
<p class="muted">Reportes Gerenciales · Consulta del <?= (new DateTimeImmutable('now',new DateTimeZone('America/Bogota')))->format('d/m/Y H:i') ?> en Bogotá. Actualizar vuelve a consultar todas las fuentes para esta línea y período. Solo meses cerrados.</p>
<?php if($search): $total=$search['count'];?>
<h3><?= $number($total) ?> búsquedas únicas · <?= $number($search['complete']) ?> con los tres datos declarados</h3>
<?php if($total): $labels=['direct'=>'Declarado','note'=>'Inferido','ad'=>'Observado','missing'=>'Sin dato'];?>
<div class="scroll"><table>
<thead><tr><th>Dato</th><th>Declarado por el cliente</th><th>Inferido de notas e historial</th><th>Observado en anuncios</th><th>Sin dato</th><th>Total</th></tr></thead>
<tbody>
<?php foreach(['type'=>'Tipo de inmueble','area'=>'Ubicación','price'=>$budget] as $field=>$title):?>
<tr><td><?= $title ?></td>
<?php foreach($search['sources'][$field] as $source=>$n):?><td><?= $field==='price'&&$source==='ad'?'No aplica':$number($n) ?></td><?php endforeach ?>
<td><strong><?= $number($total) ?></strong></td></tr>
<?php endforeach ?>
</tbody></table></div>
<p class="muted">Lee cada fila por separado. Cada búsqueda cuenta una vez por dato, de izquierda a derecha. El precio del anuncio nunca se usa como presupuesto.</p>
<?php if($search['open']):?><p>Ubicación declarada incluye <?= $search['open'] ?> búsquedas sin preferencia de barrio.</p><?php endif ?>
<?php if($search['conflicts']):?><p class="warn"><?= $search['conflicts'] ?> búsquedas con varios topes en las notas. Quedan sin dato hasta confirmar el valor.</p><?php endif ?>
<details><summary>Características, presupuesto mínimo y urgencia · ver cobertura y valores</summary>
<p>Abre cada característica para ver su distribución. Cada búsqueda figura una sola vez por característica. Las alternativas se muestran juntas.</p>
<?php if(!$search['coverage']):?><p class="warn">Cruce con las fichas de inmuebles pendiente. Se conservan los datos del ticket.</p><?php endif ?>
<div class="scroll"><table>
<thead><tr><th>Característica</th><th>Ficha de solicitud</th><th>Notas e historial</th><th>Anuncio consultado</th><th>Sin dato</th></tr></thead>
<tbody>
<?php foreach($search['attributes'] as $attribute):?>
<tr><td>
<?php if(!$attribute['values']):?><?= $h($attribute['title']) ?> · Pendiente
<?php else: uasort($attribute['values'],static fn($a,$b)=>$b['count']<=>$a['count']);?>
<details style="margin:0"><summary><?= $h($attribute['title']) ?></summary>
<div style="max-height:235px;overflow:auto"><table>
<tr><th>Valor</th><th>Ficha</th><th>Notas</th><th>Anuncio</th></tr>
<?php foreach($attribute['values'] as $value=>$counts):?>
<tr><td><?= $h($value) ?></td><td><?= $number($counts['direct']) ?></td><td><?= $number($counts['note']) ?></td><td><?= $number($counts['ad']) ?></td></tr>
<?php endforeach ?>
</table></div></details>
<?php endif ?>
</td>
<?php foreach(['direct','note','ad','missing'] as $key):?><td><?= $number($attribute[$key]) ?></td><?php endforeach ?>
</tr>
<?php endforeach ?>
</tbody></table></div>
<p class="muted">Los anuncios se cruzan por referencia con la cobertura del período. Las fichas pueden haber cambiado desde la consulta. Un dato observado orienta la validación y no acredita un requisito. El plazo se mide desde la creación de la tarea.</p>
</details>
<?php require __DIR__.'/mercados_barrios_resumen.php'; ?>
<details><summary>Perfiles de búsqueda · origen de cada dato</summary>
<div class="scroll" style="max-height:320px"><table>
<thead style="position:sticky;top:0"><tr><th>Tipo</th><th>Barrios</th><th>Búsquedas</th><th><?= $budget ?> · mediana del tope</th></tr></thead><tbody>
<?php foreach($search['segments'] as $segment):?>
<tr>
<?php foreach(['type','area'] as $field):?><td class="wrap"><?= $h($segment[$field]) ?><?php if($segment['origin'][$field]!=='missing'):?><br><small><?= $labels[$segment['origin'][$field]] ?></small><?php endif ?></td><?php endforeach ?>
<td><?= $number($segment['count']) ?></td><td><?= $money($segment['median']) ?><?php if($segment['priced']):?><br><small><?= $labels[$segment['origin']['price']] ?></small><?php endif ?></td></tr>
<?php endforeach ?>
</tbody></table></div>
</details>
<?php if($search['zones']):?>
<details><summary>Barrios aceptados · una búsqueda puede mencionar varios</summary>
<p>Los conteos por barrio se superponen. Usa el cuadro anterior para contar búsquedas.</p>
<div class="scroll" style="max-height:260px"><table><tr><th>Barrio</th><th>Búsquedas</th></tr>
<?php foreach($search['zones'] as $zone):?><tr><td><?= $h($zone['name']) ?></td><td><?= $zone['count'] ?></td></tr><?php endforeach ?>
</table></div></details>
<?php endif ?>
<p><strong>Para Mercadeo</strong> · Usa los anuncios consultados para identificar zonas de interés. Valida las preferencias inferidas con Comercial antes de definir metas de captación.</p>
<?php if($sales&&$search['sources']['price']['missing']===$total):?><p class="warn">Precio máximo de compra pendiente. Se requiere el presupuesto del comprador en COP.</p><?php endif ?>
<?php endif ?>
<?php else:?>
<p class="warn">Búsquedas únicas, barrios y presupuestos pendientes de verificar en el detalle de la API. Solo se muestra la actividad registrada.</p>
<?php endif ?>
<?php if(isset($profile['tasks'])): $tasks=$profile['tasks'];?>
<h3>Actividad registrada · <?= $number($tasks) ?> tareas de <?= $sales?'venta':'arriendo' ?></h3>
<p class="muted">Una búsqueda puede generar varias tareas. El tipo puede venir del anuncio. El medio corresponde al registro de la tarea.</p>
<?php if($tasks):?>
<div class="profile-grid">
<?php foreach($profile['groups'] as $title=>$group):?>
<article><h3><?= $h($title) ?></h3>
<?php $rank=0;foreach($group as $category=>$n):if(++$rank===4):?><details><summary>Ver <?= count($group)-3 ?> más</summary><?php endif ?>
<div class="metric"><span><?= $h($category) ?></span><strong><?= $number($n) ?> · <?= number_format(100*$n/$tasks,1,',','.') ?> %</strong></div>
<progress aria-label="<?= $h($category) ?>" value="<?= $n ?>" max="<?= $tasks ?>"></progress>
<?php endforeach; if($rank>3):?></details><?php endif ?>
</article>
<?php endforeach ?>
</div>
<?php if($profile['groups']):?>
<p><strong>Cómo usarlo</strong> · <?= $sales?'Separa las campañas para habitar y para invertir. Confirma el precio total de compra antes de segmentar.':'Diferencia vivienda y comercio en los anuncios. Confirma el canon máximo y si incluye administración.' ?></p>
<?php endif; endif; else:?><p>Actividad por tarea pendiente de conciliación.</p><?php endif ?>
<details><summary>¿De dónde salen los datos?</summary>
<p>El detalle de conversión excluye captaciones, recaptaciones y duplicados. Para cada búsqueda se prioriza la ficha de su tarea más reciente del período. Si falta un dato se usan los indicios extraídos por la API de las notas e historial de sus tareas y después los datos del inmueble consultado. Los barrios y tipos alternativos se agrupan en una sola fila. Una consulta no confirma una preferencia.</p>
<p>La mediana separa topes declarados e inferidos en pesos. Solo se acepta un tope inferido distinto por búsqueda. En Ventas se exige un precio de compra identificable.</p>
<p>El resumen de tickets incluye todos los estados del tema seleccionado. Cada porcentaje divide las tareas de la categoría entre el total de tareas de la línea. Solo se muestran distribuciones que suman ese total.</p></details>
<?php endif ?>
</section>
