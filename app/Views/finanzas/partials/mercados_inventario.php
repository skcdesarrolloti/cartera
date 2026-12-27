<?php
$live=$insight['current'];
$past=$insight['stock'];
$strategy=$insight['strategy']??[];
$windowEnd=$strategy['windowEnd']??null;
$selectedUnits=$strategy['selected']??($windowEnd&&($past['date']??null)===$windowEnd?$past['units']:null);
unset($strategy['selected']);
if(empty($manager)||!empty($personalLine)){
    unset($strategy['codesByRef']);
    if(isset($strategy['productivity']['rows']))foreach($strategy['productivity']['rows'] as &$unit316)unset($unit316['code']);
    unset($unit316);
}
require_once __DIR__.'/inventario_muestra.php';
$minimum=$year===2026?1750905:null;
$periodName=$m?$months[$m].' '.$year:(string)$year;
?>
<section id="inventario">
<h2>3.1 Caracterización y gestión del inventario · <?= $h($periodName) ?></h2>
<?php require __DIR__.'/inventario_guia31.php'; ?>
<style>
#stock-tabs{align-items:stretch;margin:14px 0}
#stock-tabs button{flex:1 1 155px;text-align:left;background:#eff5fa;color:#153d5b;border:1px solid #d7e5ef;border-radius:10px;padding:12px 16px}
#stock-tabs button:hover{border-color:#00766c}
#stock-tabs button[aria-pressed=true]{background:#006d65;color:white;border-color:#006d65}
#stock-tabs b{display:block;font-size:1.45em}
#stock-controls label{max-width:100%}
:is(#inventario,#valor-oferta) .stock-box{background:#f3f8fa;border-radius:12px;padding:14px;margin:14px 0}
:is(#inventario,#valor-oferta) .stock-box h3{margin:0 0 8px}
:is(#inventario,#valor-oferta) .stock-box input{width:90px;padding:7px;border:1px solid #95b6c5;border-radius:6px}
:is(#inventario,#valor-oferta) .stock-box label{display:inline-grid;margin:5px 12px 5px 0;gap:4px}
:is(#inventario,#valor-oferta) .stock-box .scroll{max-height:390px}
:is(#inventario,#valor-oferta) .stock-box td,:is(#inventario,#valor-oferta) .stock-box th{white-space:nowrap}
#stock-priority{padding:12px;border-left:4px solid #00766c;background:#e5f6f2}
:is(#inventario,#valor-oferta) .stock-box summary{cursor:pointer;padding:8px 0}
</style>
<?php if(!$windowEnd):?>
<p class="warn">El período aún no comienza. Consulte las metas en 3.1.7. Los resultados se habilitarán al tener un corte. Las referencias de planeación corresponden a sus fechas indicadas.</p>
<?php elseif($selectedUnits===null):?>
<p class="warn">Sin corte conciliado para la selección. No se sustituyen datos por los de hoy.</p>
<?php else:?>
<p>Inventario al <?= $h($windowEnd) ?> · Consultas desde <?= $h($strategy['windowStart']) ?>. La antigüedad puede comenzar antes del período.</p>
<?php endif ?>
<div data-panel31="7" hidden>
<div class="stock-box">
<h3>Metas propuestas · Empresa · <?= $h($periodName) ?></h3>
<p id="stock-outlook"></p>
<div id="stock-useplan"></div>
<details><summary>Arriendos · metas por tipo, destinación y estrato</summary><div id="stock-rentplan"></div></details>
<details><summary>Vitrina · plazos de salida por tipo</summary><div id="stock-deadlines"></div></details>
<?php if(!$m):?>
<details><summary>Ventas · mezcla propuesta por tipo de inmueble</summary><div id="stock-saleplan"></div></details>
<?php endif ?>
<details><summary>Ajustar escenario y criterios de revisión</summary>
<div id="stock-params">
<?php if(!$m):?>
<label>Cierres de venta propuestos<input id="stock-saleqty" type="number" min="1" max="10000" value="<?= $year===2027?22:'' ?>"></label>
<label>Precio mínimo de venta COP<input id="stock-low" type="number" style="width:145px" min="1" value="200000000"></label>
<label>Precio máximo de venta COP<input id="stock-upper" type="number" style="width:145px" min="1" value="350000000"></label>
<?php endif ?>
<label>Comercio en entregas (%)<input id="stock-commerce" type="number" min="0" max="100" value="30"></label>
<label>Reducir oferta envejecida (%)<input id="stock-reduce" type="number" min="0" max="100" value="20"></label>
<?php foreach(['high'=>['Vivienda entregada en estratos 5 y 6 (%)',20,100],'gain'=>['Mejora del canon (%)',5,100],'speed'=>['Reducir días en vitrina (%)',10,100],'limit'=>['Revisar desde (días)',180,3650],'fresh'=>['Actualizar ficha cada (días)',90,3650],'sample'=>['Mínimo de casos',5,1000]] as $key=>[$text,$default,$max]):?>
<label><?= $text ?><input id="stock-<?= $key ?>" type="number" min="<?= in_array($key,['gain','speed','high'])?0:1 ?>" max="<?= $max ?>" value="<?= $default ?>"></label>
<?php endforeach ?>
</div><p>Simulación durante esta consulta. Los ajustes conservan los presupuestos oficiales.</p></details>
<details><summary>Base histórica, presupuesto y escenario de arriendos</summary>
<p>Escenario de la empresa con base en el período anterior. Compara contratos entregados de SKC con el presupuesto seleccionado. Los cánones excluyen administración.</p>
<?php if($year===2027&&!$m):?>
<label>Escenario de arriendos<select id="stock-scenario"><option value="pilot">Propuesta comercial 2027</option><option value="trend">Mezcla histórica y mejora porcentual</option></select></label>
<?php endif ?>
<div id="stock-goals"></div></details>
</div>
</div>
<?php require __DIR__.'/inventario_valor.php';require __DIR__.'/inventario_rotacion.php';require __DIR__.'/inventario_productividad.php'; ?>
<div <?= $selectedUnits===null?'hidden':'' ?>>
<div class="cards" id="stock-tabs" role="group" aria-label="Modalidad del inmueble">
<?php foreach(['all'=>'Consolidado','arriendo'=>'Arriendo exclusivo','venta'=>'Venta exclusiva','mixta'=>'Arriendo y venta'] as $modeKey=>$label):?>
<button type="button" data-mode="<?= $modeKey ?>" aria-pressed="<?= $modeKey==='all'?'true':'false' ?>"><?= $label ?><b></b></button>
<?php endforeach ?>
</div>
<p id="stock-balance"></p>
<details id="stock-filterbox"><summary>Filtros de inventario <span id="stock-filtercount"></span></summary>
<div class="cards" id="stock-controls">
<label>Tipo<select id="stock-type"></select></label>
<label>Barrio<select id="stock-zone"></select></label>
<label>Estrato o uso<select id="stock-stratum"></select></label>
<label>Destinación<select id="stock-use"></select></label>
<label>Amoblamiento<select id="stock-furnished"></select></label>
<label>Precio en pesos<select id="stock-price"></select></label>
<button type="button" id="stock-reset">Limpiar filtros</button>
</div>
</details>
<p id="stock-summary" aria-live="polite"></p>
<div hidden id="stock-validity"></div>
<div class="stock-box" id="stock-list314" data-panel31="4" hidden>
<h3>3.1.4 · ¿Cuánto vale la oferta anunciada?</h3>
<p>Arriendos suma el canon mensual de ficha. Ventas suma los precios pedidos. El valor potencial anunciado no equivale al ingreso de SKC. Los mixtos participan en cada línea sin sumar canon y precio de venta.</p>
<label>Base de valoración<select id="stock-pricebase"><option value="catalog">Inventario del corte</option>
<?php if($windowEnd&&$windowEnd===($strategy['referenceDate']??null)&&!empty($strategy['publicNow'])): ?><option value="ready">Solo cotizables del corte actual</option><?php endif ?></select></label>
<div id="stock-valtotals" aria-live="polite"></div>
<details><summary>¿Qué revisar antes de usar el valor por m²?</summary>
<p>Compare la mediana dentro del mismo barrio, tipo, rango de área, estrato, uso y amoblamiento. El promedio es sensible a los extremos. El cálculo usa el importe de la API y el área total informada. La administración se muestra aparte, sin sumarla de nuevo. Si las superficies o el precio no coinciden con Comercial, verifique la ficha antes de sugerir un ajuste.</p>
<?php if(!empty($manager)&&empty($personalLine)): ?>
<label>Simular sin estos códigos <input type="text" autocomplete="off" id="stock-skip314" style="width:200px" placeholder="Separados por comas"></label>
<button type="button" id="stock-apply314">Simular</button> <button type="button" id="stock-clear314">Restablecer</button>
<p>Solo recalcula esta tabla. Los demás indicadores y las fichas originales se conservan.</p>
<?php endif ?></details>
<nav><a id="stock-rates" class="btn" href="?view=markets&amp;focus=demand&amp;line=<?= $sales?'venta':'arriendo' ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>#oferta-segmentos">Comparar por estrato, área y valor por m²</a></nav>
<p>Pulse el CV para revisar la muestra y los precios atípicos del grupo.</p><div id="stock-values"></div>
</div>
<div class="stock-box" data-panel31="5" hidden>
<details id="stock-prior315"><summary>Detalle anterior por tipo y salidas del año previo · usa los filtros generales</summary>
<div id="stock-age"></div>
<p>Vitrina activa mide días desde el inicio del intervalo abierto al corte. Una republicación inicia otro intervalo. Sin inicio comprobable queda fuera del promedio. La comparación histórica usa la última salida por referencia marcada Arrendado o Vendido en el período comparable del año anterior. Puede incluir cierres de terceros. Se filtra por modalidad, tipo y barrio de la ficha. Falta el precio y el estrato originales de la salida.</p></details>
</div>
<div class="stock-box" data-panel31="6" hidden><details id="stock-prior316"><summary>Inventario disponible al corte · detalle por grupo y filtros generales</summary><div id="stock-activity"></div><p>Las cotizaciones enviadas, visitas realizadas y cierres atribuibles por inmueble requieren eventos conciliados. Una ficha sin consultas registradas puede tener poca exposición.</p>
<label>Agrupar por<select id="stock-group"><option value="type">Tipo de inmueble</option><option value="zone">Barrio</option><option value="band">Rango en pesos</option><option value="route">Ruta</option><option value="stratum">Estrato</option></select></label>
<details open><summary>Explorar inventario por la agrupación elegida</summary>
<div class="scroll" style="max-height:365px"><table><thead><tr><th>Grupo</th><th>Inmuebles</th><th>Canon mediano COP</th><th>Venta mediana COP</th><th>Con consultas</th><th>Sin consultas</th><th>m² medianos</th></tr></thead><tbody id="stock-groups"></tbody></table></div>
<p class="muted" id="stock-note"></p>
</details>
<details><summary>¿Cómo leer los rangos y las consultas?</summary><p>El canon excluye administración. Precios y características corresponden a la ficha disponible y pueden haber cambiado desde el corte. Los límites se calculan con el salario mínimo sin auxilio. En arriendo se usan 1, 2, 3, 5 y 10 salarios. En venta, 100, 200, 300, 500 y 1.000. Cada límite superior está incluido. Son segmentos de análisis comercial.</p>
<p>Con consultas cuenta inmuebles con al menos una tarea vinculada durante el período. Un anuncio mixto puede recibir consultas de ambas líneas. Sin consultas puede indicar baja exposición, precio o poco tiempo publicado. No demuestra ausencia de demanda.</p></details></details>
</div>
<div class="stock-box" data-panel31="8" hidden><div class="nav31"><label>Filas <select id="stock-rows"></select></label><label>Columnas <select id="stock-columns"></select></label><label>Medida <select id="stock-measure"><option value="n">Inmuebles únicos</option><option value="pct">% del total filtrado</option></select></label></div><div id="stock-pivot"></div></div>
<div class="stock-box" data-panel31="9" hidden>
<p id="stock-priority" aria-live="polite"></p>
<details open><summary>Características, calidad de fichas y datos pendientes del período</summary><div id="stock-attributes"></div></details>
<details><summary>Qué revisar primero · fichas y referencias</summary>
<label>Prioridad<select id="stock-action"><option value="">Las diez primeras</option><option>Datos incompletos</option><option>Precio por m²</option><option>Vitrina prolongada</option><option>Actualización</option><option>Todas</option></select></label>
<div id="stock-queue"></div></details>
<details><summary>¿Cómo se calculan las prioridades?</summary>
<p>La oferta usa referencias únicas del corte. Cada precio y cada mediana por m² usa solo valores positivos de la operación correspondiente. Los mixtos disponibles pueden aportar precio a las dos líneas. Los porcentajes por estrato incluyen las clasificaciones pendientes.</p>
<p>Comparar el tiempo de las salidas con el de los anuncios activos orienta la revisión. No predice el plazo de cierre. La falta de consultas durante la ventana seleccionada tampoco demuestra sobreprecio. Verifica comparables, área, ubicación y condiciones con el propietario.</p></details>
</div>
</div>
<div class="stock-box" data-panel31="3" hidden>
<h3 id="stock-now"></h3>
<p>La cotización requiere habilitación de Comercial y disponibilidad en el corte actual. Un contrato vigente excluye el arriendo, pero permite evaluar la venta de un mixto. El consolidado cuenta una referencia una sola vez si se puede ofrecer en alguna línea.</p>
<p id="stock-ready"></p><p id="stock-reasons"></p>
<nav><a class="btn" id="stock-reports313" href="?view=markets&amp;focus=demand&amp;trend=1&amp;actions=reports&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>&amp;line=<?= $sales?'venta':'arriendo' ?>#acciones-mercadeo">Revisar informes a propietarios · PDF</a>
<a href="https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php?tab=inmuebles&amp;property_subtab=avisos_propietario">Aprobación y respuestas en Comercial</a></nav>
<details id="stock-directory"><summary>Consultar inmuebles y motivos por código</summary>
<label>Estado<select id="stock-state"><option value="off">Bloqueados</option><option value="check">Por confirmar</option><option value="alerta">Por vencer</option><option value="on">Cotizables</option><option value="">Todos</option></select></label>
<label>Código o barrio<input id="stock-find" type="search" style="width:175px"></label>
<span id="stock-found"></span>
<div class="scroll"><table><thead><tr><th>Código</th><th>Barrio</th><th>Tipo</th><th>Modalidad</th><th>Vence revisión</th><th>Vigencia</th><th>Resultado</th></tr></thead><tbody id="stock-public"></tbody></table></div></details>
<a href="https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php?tab=inmuebles&amp;property_subtab=publicos">Consultar inmuebles públicos en Comercial</a></div>
<?php require __DIR__.'/inventario_composicion.php'; ?>
</section>
<section id="valor-oferta" hidden>
<h2>3.4 Valoración y preparación del inmueble</h2>
<?php if(!empty($mayUpdate)&&empty($personalLine)): ?>
<nav><a class="btn" href="?view=markets&amp;focus=demand&amp;trend=1&amp;line=<?= $sales?'venta':'arriendo' ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>#oferta-ficha">Diagnóstico por código del inmueble</a></nav>
<?php endif ?>
<p><b>¿Está listo para publicarse?</b> Confirme disponibilidad, uso permitido, área privada y construida, estado, fotografías y condiciones con el propietario. Revise las alertas antes de recomendar un precio.</p>
<details class="stock-box"><summary>¿Cómo elegir los comparables?</summary>
<p>Separe arriendo y venta, vivienda y comercio, amoblados y sin amoblar. Compare barrio, tipo, estrato y superficie. Excluya el propio inmueble y los anuncios duplicados. El intervalo del 80 % al 120 % del área está en prueba.</p>
<p>Separe canon y administración. Distinga precios anunciados de negocios propios confirmados. Si faltan referencias equivalentes, solicite una revisión. El promedio del barrio por sí solo no permite recomendar un ajuste.</p></details>
<nav><a href="#inventario">3.1 Composición y valor del período</a>
<a href="https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php?tab=calculadora_mercado">Calculadora de mercado · Comercial</a>
<a href="?view=markets&amp;focus=demand&amp;trend=1&amp;actions=reports&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>&amp;line=<?= $sales?'venta':'arriendo' ?>#acciones-mercadeo">Informes a propietarios · Acciones</a></nav>
<?php if($live):?>
<p><b>Corte operativo del <?= $h($live['date']) ?> · Todas las modalidades.</b> Independiente de la selección histórica de <?= $h($periodName) ?>.</p>
<details class="stock-box"><summary>Diagnóstico de la oferta actual · <?= $h($live['date']) ?> · Empresa</summary>
<p>Referencia independiente para planear. Incluye las tres modalidades una vez por referencia. Los filtros del período se aplican en el 3.1.</p>
<div id="stock-reference"></div></details>
<details class="stock-box"><summary>Referencia independiente · Anuncios al <?= $h($live['date']) ?> por destinación</summary>
<p>Reportes de oferta antes de depurar. Este corte de hoy es independiente del período y de los filtros de ficha. Uso mixto significa vivienda y comercio. Un anuncio de arriendo y venta puede tener cualquier destinación.</p>
<div id="stock-published"></div>
<details><summary>Conciliar anuncios y referencias · <?= $h($live['date']) ?></summary>
<p>Anuncios en Reportes · <?= count($insight['counts'])===3?array_sum($insight['counts']):'Pendiente' ?>. Se excluyen referencias duplicadas, disponibilidad incierta y arriendos exclusivos con contrato vigente.</p>
<div class="scroll"><table><tr><th>Operación</th><th>Publicados hoy</th><th>Depurados hoy</th><th><?= $past?'Al '.$h($past['date']):'Corte pendiente' ?></th></tr>
<?php foreach(['arriendo'=>'Solo arriendo','venta'=>'Solo venta','mixta'=>'Arriendo y venta'] as $k=>$label):?>
<tr><td><?= $label ?></td><td><?= $insight['counts'][$k]??'—' ?></td><td><?= $live['modes'][$k] ?></td><td><?= $past['modes'][$k]??'—' ?></td></tr><?php endforeach ?>
</table></div>
<details><summary>Revisar antes de publicar · <?= count($live['issues']) ?> alertas</summary>
<p>Verifica los casos con Captación antes de retirar anuncios. Un mixto ocupado puede mantenerse en venta.</p>
<div class="scroll"><table><tr><th>Control</th><th>Inmueble</th><th>Referencia de Reportes</th></tr>
<?php foreach($live['issues'] as $issue):?><tr><?php foreach($issue as $cell):?><td><?= $h($cell) ?></td><?php endforeach ?></tr><?php endforeach ?></table></div></details>
</details>
<details><summary>Estrato de los anuncios publicados hoy</summary>
<div class="scroll"><table><tr><th>Clasificación</th><th>Solo arriendo</th><th>Mixtos</th><th>Solo venta</th></tr>
<?php foreach($insight['strata'] as $label=>$row):?><tr><td><?= $h($label) ?></td><?php foreach(['arriendo','mixta','venta'] as $k):?><td><?= isset($insight['counts'][$k])?($row[$k]??0):'—' ?></td><?php endforeach ?></tr><?php endforeach ?></table></div>
<p>El estrato agregado procede de Reportes antes de la depuración. Las categorías Comercial, Rural y Suburbano se conservan separadas.</p></details>
</details><?php else:?><p class="warn">Sin corte operativo disponible para revisar la publicación.</p><?php endif ?>
<script>
(()=>{
const catalog=<?= json_encode($selectedUnits??[],JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const planningStock=<?= $selectedUnits!==null&&$windowEnd===($live['date']??null)?'catalog':json_encode($live['units']??[],JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
<?php if(!empty($canDiagnose)&&empty($inventoryOnly)):?>window.skcMarketCatalog=<?= json_encode(array_map(static fn($r)=>array_intersect_key($r,array_flip(['ref','rent','canon','sale','price'])),$live['units']??[]),JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;<?php endif ?>
const $=id=>document.getElementById('stock-'+id),fmt=n=>n.toLocaleString('es-CO'),money=n=>'$ '+fmt(n);
const options=(id,labels)=>{const old=$(id).value;$(id).replaceChildren(new Option('Todos',''),...labels.map(x=>new Option(x,x)));$(id).value=labels.includes(old)?old:''};
const tabs=[...$('tabs').querySelectorAll('button')];
const strategy=<?= json_encode($strategy,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
<?php require __DIR__.'/inventario_plan.js'; ?>
<?php require __DIR__.'/inventario_retos.js'; ?>
const defaultLine31=<?= json_encode($sales?'venta':'arriendo') ?>;
const valueInfo314=<?= json_encode(['segments'=>\App\Services\InventoryValue::SEGMENTS,'metrics'=>\App\Services\InventoryValue::METRICS,'base'=>\App\Services\InventoryValue::BASE,'cut'=>$windowEnd,'readable'=>isset($valueRecords)],JSON_HEX_TAG) ?>;
<?php require __DIR__.'/inventario_vigencia.js';require __DIR__.'/inventario_31.js';require __DIR__.'/inventario_comparables.js';require __DIR__.'/inventario_valor.js';require __DIR__.'/inventario_revision.js';require __DIR__.'/inventario_rotacion.js';require __DIR__.'/inventario_calidad316.js';require __DIR__.'/inventario_productividad.js'; ?>
select31(false);
const mixGroups31=<?= json_encode(\App\Services\InventoryMix::GROUPS,JSON_HEX_TAG) ?>;
const mixConfig31=<?= json_encode(['preview'=>!$windowEnd&&$year===2027&&!$m&&!empty($live['date'])&&!empty($live['units']),'date'=>$live['date']??null,'cut'=>$windowEnd,'readable'=>isset($mixRecords)],JSON_HEX_TAG) ?>;
<?php require __DIR__.'/inventario_composicion.js'; ?>
function render(){
 const rows=inventoryLine(catalog,line31);
 const minimum=<?=  json_encode($minimum) ?>;
 const ranges=(prefix,limits)=>limits.map((v,i)=>prefix+(i?'más de '+money(limits[i-1]*minimum)+' hasta ':'hasta ')+money(v*minimum))
   .concat(prefix+'más de '+money(limits.at(-1)*minimum),prefix+'sin precio');
 const rents=[1,2,3,5,10],sales=[100,200,300,500,1000];
 const rentLabels=ranges('Canon · ',rents),saleLabels=ranges('Venta · ',sales);
 const band=(n,limits,labels)=>n>0?labels[limits.filter(v=>n>v*minimum).length]:labels.at(-1);

 for(const key of ['type','zone','stratum','use','furnished'])options(key,[...new Set(rows.map(r=>String(r[key]||'Sin dato')))].sort((a,b)=>a.localeCompare(b,'es')));
 options('price',minimum?(line31==='venta'?saleLabels:line31==='arriendo'?rentLabels:[...rentLabels,...saleLabels]):[]);
 $('price').disabled=!minimum;
 const median=values=>{const numbers=values.map(Number).filter(n=>n>0).sort((a,b)=>a-b),i=numbers.length/2;return numbers.length?Math.round((numbers[Math.floor(i)]+numbers[Math.ceil(i)-1])/2):null};
 const groups=new Map(),group=$('group').value,counts={all:0,arriendo:0,venta:0,mixta:0};
 let occupied=0;
 for(const r of rows){
   if(['type','zone','stratum','use','furnished'].some(k=>$(k).value&&$(k).value!==String(r[k]||'Sin dato')))continue;
   const bands=[];
   if(r.rent)bands.push(band(r.canon,rents,rentLabels));
   if(r.sale)bands.push(band(r.price,sales,saleLabels));
   if($('price').value&&!bands.includes($('price').value))continue;
   counts.all++;counts[r.mode]++;
   if(mode!=='all'&&mode!==r.mode)continue;
   if(r.mode==='mixta'&&!r.rent)occupied++;
   const name=group==='band'?(minimum?bands.join(' / '):'SMMLV pendiente'):(r[group]||'Pendiente en la API');
   if(!groups.has(name))groups.set(name,[]);
   groups.get(name).push(r);
 }
 for(const tab of tabs){
   tab.hidden=(line31==='venta'&&tab.dataset.mode==='arriendo')||(line31==='arriendo'&&tab.dataset.mode==='venta');
   tab.setAttribute('aria-pressed',String(mode===tab.dataset.mode));
   tab.querySelector('b').textContent=fmt(counts[tab.dataset.mode]);
 }
 $('balance').textContent=(line31==='all'?'Las tres modalidades suman el consolidado.':'El total incluye los mixtos de esta línea. No sume Arriendos y Ventas.')+
    (occupied?' Mixtos con contrato vigente disponibles solo para venta · '+fmt(occupied)+'.':'');
 $('groups').replaceChildren();
 for(const [name,list] of [...groups].sort((a,b)=>b[1].length-a[1].length)){
   const tr=$('groups').insertRow(),canon=median(list.map(r=>r.rent?r.canon:null)),sale=median(list.map(r=>r.sale?r.price:null));
   for(const val of [name,fmt(list.length),canon?money(canon):'—',sale?money(sale):'—',list.filter(r=>r.queries>0).length,list.filter(r=>r.queries===0).length,median(list.map(r=>r.area))??'—'])tr.insertCell().textContent=val;
 }
 const filtered=[...groups.values()].flat();
 showStrategy(filtered,mode);
 report31(filtered,rows,r=>minimum?[r.rent&&band(r.canon,rents,rentLabels),r.sale&&band(r.price,sales,saleLabels)].filter(Boolean).join(' / '):'SMMLV pendiente');
 const selected=tabs.find(t=>t.dataset.mode===mode);
 $('summary').textContent=(mode==='all'?lineNames31[line31]:selected.firstChild.textContent)+' · '+fmt(counts[mode])+' inmuebles únicos'+(counts[mode]?'':' · Prueba con otros filtros');
 $('note').textContent='Precios y características de la ficha disponible. Pueden haber cambiado desde el corte. '+(minimum?'Salario mínimo '+money(minimum):'Rangos pendientes del salario mínimo de la vigencia')+'.';
}
for(const tab of tabs)tab.onclick=()=>{mode=tab.dataset.mode;render()};

let omit314=new Set();
if($('apply314')){
 $('apply314').onclick=()=>{omit314=new Set($('skip314').value.match(/[0-9]+/g)||[]);render()};
 $('clear314').onclick=()=>{$('skip314').value='';omit314.clear();render()};
}
$('pricebase').onchange=render;
$('action').onchange=render;
$('group').onchange=render;
if($('scenario'))$('scenario').onchange=render;
$('controls').addEventListener('change',render);
$('params').addEventListener('change',e=>{
 if(!e.target.value||!e.target.checkValidity())e.target.value=e.target.defaultValue;
 if(e.target===$('gain')&&$('scenario'))$('scenario').value='trend';
 render();
});
$('reset').onclick=()=>{$('group').selectedIndex=0;for(const s of $('controls').querySelectorAll('select'))s.selectedIndex=0;render()};
render();
})();
</script>
</section>
