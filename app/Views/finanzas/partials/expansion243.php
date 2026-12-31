<?php
$month243=(int)($m?:$cut);
$date243=sprintf('%04d-%02d',$year,$month243);
$today243=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
$preview243=!$closed&&$date243===$today243->format('Y-m');
$valid243=$month243>0&&($closed||$preview243);
$next243=$month243%12+1;
$plan243=$year+(int)($month243===12);
$record243=$pilotBoard['lead243'][$plan243][$line]??[];
$weights243=$record243['values']??\App\Services\Goals18::LEAD243;
$nav243=['intro'=>'Generalidades','capture'=>'Captación prioritaria','demand'=>'Generación de demanda','test'=>'Mercados por descubrir','leader'=>'Liderazgo rentable','top'=>'Priorización mensual'];
?>
<section id="expansion243" hidden data-weights="<?= $h(json_encode($weights243)) ?>" data-firms="<?= $h(json_encode(array_column(\App\Services\CompetitionClose::SOURCES,0))) ?>"  data-month="<?= $date243 ?>" data-line="<?= $line ?>">
<style>
#expansion243 [hidden]{display:none!important}
#expansion243 nav{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:12px 0}
#expansion243 [data-view243]{border:0;border-radius:7px;padding:10px;background:#edf4f8;color:#124673;font:inherit;cursor:pointer}
#expansion243 [aria-pressed=true]{background:#006d66;color:white}
#expansion243 .explain243{border-left:4px solid #00746a;padding:12px 16px;background:#eef7f8}
#expansion243 .scroll243{overflow:auto;max-height:52vh}
#expansion243 th{position:sticky;top:0;background:#eaf3f9}
#expansion243 td{white-space:normal;vertical-align:top}
#expansion243 td:first-child{min-width:145px;font-weight:600}
#expansion243 td:last-child{min-width:210px}
</style>
<nav class="market-operation" aria-label="Operación de expansión">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op243=>$name243): ?>
<a class="btn <?= $line===$op243?'active':'' ?>" href="?view=markets&amp;focus=demand&amp;line=<?= $op243 ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>#expansion243"><?= $name243 ?></a>
<?php endforeach ?>
<?php if($valid243): ?><strong><?= $preview243?"Avance provisional · ":"" ?>Plan de <?= $h($months[$next243]) ?> <?= $plan243 ?> · Base de <?= $h($months[$month243]) ?> <?= (int)$year ?></strong><?php endif ?>
</nav>
<nav aria-label="Oportunidades de expansión comercial">
<?php $i243=0;foreach($nav243 as $key243=>$title243): ?>
<button type="button" data-view243="<?= $key243 ?>" aria-pressed="<?= $key243==='top'?'true':'false' ?>">2.4.3.<?= ++$i243 ?> <?= $title243 ?></button>
<?php endforeach ?>
</nav>
<div id="intro243" hidden class="explain243">
<b>¿Conviene buscar propietarios, atraer clientes o explorar otro mercado?</b>
<p>Elija un mes cerrado o el mes en curso para un avance provisional. Todo el año toma solo el último mes cerrado. Cada fila combina barrio y tipo. Se cuenta una búsqueda una vez por combinación aceptada. Evite sumar las filas porque una persona puede admitir alternativas.</p>
<p>Se ordenan hasta cinco segmentos por línea con los puntos sustentados del trimestre móvil. Captar, promover, explorar o defender describe la necesidad. La oferta incierta que puede cambiar la decisión exige verificación previa. La selección es para análisis y no autoriza gastos.</p>
<p>2.4.3.5 y 2.4.3.6 comparten el cálculo. Sin evidencia suficiente, la prioridad es provisional. La simulación permite probar un escenario y se pierde al recargar o cambiar de línea.</p>
<p>Se aplican los límites de 2.4.1.2 a la oferta del corte y al promedio mensual de búsquedas. La lista se recalcula al consultar. El tipo, el barrio y la disponibilidad deben confirmarse en Comercial.</p>
</div>
<?php if(!$valid243): ?>
<p>Seleccione un mes cerrado o el mes en curso.</p>
<?php if(!$closed): ?><a href="?view=markets&amp;focus=demand&amp;line=<?= $line ?>&amp;year=<?= (int)$refYear ?>&amp;month=<?= (int)$refMonth ?>#expansion243">Ver último corte disponible</a><?php endif ?>
<?php else: ?>
<?php if($preview243): ?><a href="?view=markets&amp;focus=demand&amp;line=<?= $line ?>&amp;year=<?= $refYear ?>&amp;month=<?= $refMonth ?>#expansion243">Ver último corte cerrado · <?= $h($refLabel) ?> <?= $refYear ?></a><?php endif ?>
<div id="result243">
<p id="dates243"></p>
<p id="status243" class="explain243" role="status"></p>
<div id="rank243" hidden>
<p id="feedback243" role="status"></p>
<p><b>Pesos de <?= $plan243 ?> · <?= !isset($pilotBoard)?'Sin conexión a metas, valores de referencia':($record243?'Guardados':'Propuesta') ?></b> ·
<?= $h(implode(' · ',array_map(fn($k)=>\App\Services\Goals18::LABEL243[$k].' '.$weights243[$k].' %',array_keys($weights243)))) ?></p>
<details><summary>Academia AIIM · Cómo se eligen los cinco segmentos</summary>
<p>Se compara cada barrio y tipo con la misma línea durante los tres meses hasta el corte. Demanda divide búsquedas por el máximo observado. Insuficiencia mide la proporción de búsquedas que excede la oferta, con mínimo cero. Es una señal de presión, una ficha puede atender varias búsquedas. Proximidad divide disponibles por fichas del líder, hasta 100 %.</p>
<p>Velocidad divide la mediana de días de la línea más uno por esa cantidad más los días medianos del segmento. Exige tres tiempos propios. Rentabilidad usa la contribución simulada sobre ingreso, entre cero y 100 %. Un resultado en equilibrio o negativo aparta el segmento de los cinco para revisar costos.</p>
<p>Se suman los puntos acreditados sin redistribuir pesos ausentes. Por ejemplo, 35 de 45 evaluables deja 55 puntos pendientes. Desempatan las solicitudes directas, las de barrio único y el nombre. Se excluyen disponibilidades que puedan cambiar el grupo. Las fichas externas son una muestra. Un guion indica falta de datos.</p>
</details>
<form id="sim243" hidden class="explain243">
<strong id="title243"></strong>
<p><label>Base de la evaluación <select id="basis243" name="basis"><option value="plan">Proyección anual</option><option value="history">Importes de los últimos 12 meses</option></select></label></p>
<div id="history243" hidden>
<label>Ingresos propios cobrados COP <input name="income" type="number" min="0.01" step="0.01" required disabled></label>
<label>Costos totales atribuibles COP <input name="expense" type="number" min="0" step="0.01" required disabled></label>
<p>Use soportes contables de la línea, barrio y tipo desde el inicio de la ventana de cierres hasta el corte. Incluya costos directos, captación y promoción una sola vez. Esta prueba local no acredita conciliación contable.</p>
</div>
<div id="plan243">
<div style="display:flex;flex-wrap:wrap;gap:12px;margin:10px 0">
<?php foreach(['qty'=>'Negocios previstos (editable)',...($line==='venta'?['fee'=>'Comisión propia por venta COP']:['canon'=>'Canon mensual COP','rate'=>'Administración %','months'=>'Meses cobrados en el año']),'cost'=>'Costo directo por negocio COP','spend'=>'Captación y promoción anual COP'] as $input243=>$caption): ?>
<label><?= $caption ?><br><input style="padding:7px;width:145px" name="<?= $input243 ?>" required type="number" min="<?= $input243==='qty'?1:0 ?>" step="<?= in_array($input243,['qty','months'])?1:'0.01' ?>" <?= $input243==='months'?'max="12"':($input243==='rate'?'max="100"':'') ?>></label>
<?php endforeach ?>
</div>
<output aria-live="polite"></output>
<p><?= $line==='venta'?'Use la comisión que recibe SuCasa.':'La cantidad inicial usa los cierres de 12 meses o una unidad para probar. El canon sugerido es la mediana de los últimos doce meses. Indique la tarifa y meses efectivos de cobro por contrato.' ?> Reste el costo por cierre y multiplique por negocios previstos. Descuente una sola vez la inversión anual, como en 1.4.3. Ingrese cero solo si corresponde.</p>
</div>
<button class="btn" type="submit">Aplicar al escenario</button> <button class="btn" type="button" id="reset243">Quitar escenario</button> <button class="btn" type="button" id="close243">Cerrar</button>
</form>
</div>
<div class="scroll243"><table><thead id="heads243"></thead><tbody id="rows243"></tbody></table></div>

<small>Las búsquedas del trimestre se comparan con la oferta puntual como señal de presión. La tendencia compara los mismos tres meses del año anterior y sirve de contexto. Si el último mes sigue abierto, el comparativo es parcial frente a meses completos. Los días y los cierres cubren doce meses. Sin ingresos y costos conciliados por segmento, el margen queda pendiente. Las simulaciones duran esta consulta. Las notas y los anuncios son indicios. Al cierre se trasladan hasta cinco prioridades por línea a Acciones de Mercadeo con los pesos del 1.8.4 y los límites base de 1 inmueble y 3 búsquedas mensuales. Se excluyen las simulaciones.</small>
</div>
<?php endif ?>
<nav aria-label="Validar oportunidades">
<a href="?view=markets&amp;focus=review&amp;panel16=1&amp;config18=1&amp;block18=weights&amp;line=<?= $line ?>&amp;year=<?= max(2027,$plan243) ?>&amp;month=<?= $next243 ?>#config18">Ponderaciones en 1.8.4</a> ·
<a href="#invisible24">Ver presencia</a> · <a href="#demostrado24">Ver cierres</a> ·
<a href="?view=markets&amp;focus=review&amp;config18=1&amp;block18=program&amp;line=<?= $line ?>&amp;year=<?= max(2027,$plan243) ?>&amp;month=<?= $next243 ?>#config18">Metas en 1.8.2</a> ·
<a href="?view=markets&amp;focus=demand&amp;trend=1&amp;actions=expansion&amp;line=<?= $line ?>&amp;year=<?= $plan243 ?>&amp;month=<?= $next243 ?>#acciones-mercadeo">Campañas en Acciones de Mercadeo</a>
</nav>
<script>
(()=>{
 const root=document.getElementById('expansion243'),buttons=[...root.querySelectorAll('[data-view243]')]
 function show(b){
   const mode=b.dataset.view243
   root.dataset.mode=mode
   for(const item of buttons)item.setAttribute('aria-pressed',String(item===b))
   root.querySelector('#intro243').hidden=mode!=='intro'
   const result=root.querySelector('#result243')
   if(result)result.hidden=mode==='intro'
   for(const a of root.querySelectorAll('.market-operation a')){
     const dest=new URL(a.href);dest.searchParams.set('tab243',mode);a.href=dest
   }
   root.dispatchEvent(new Event('change243'))
 }
 document.getElementById('advisor-year')?.addEventListener('submit',e=>{
   if(root.hidden)return
   const field=document.createElement('input')
   field.type='hidden';field.name='tab243';field.value=root.dataset.mode;e.target.append(field)
 })
 for(const b of buttons)b.onclick=()=>{
   show(b)
   const url=new URL(location.href);url.searchParams.set('tab243',b.dataset.view243);history.replaceState(history.state,'',url)
 }
 show(buttons.find(b=>b.dataset.view243===new URL(location.href).searchParams.get('tab243'))||buttons.at(-1))
})()
document.addEventListener('DOMContentLoaded',()=>{
 <?php require __DIR__.'/expansion243.js'; ?>
})
</script>
</section>
