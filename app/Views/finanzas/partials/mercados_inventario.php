<?php
$live=$insight['current'];
$past=$insight['stock'];
$minimum=$year===2026?1750905:null;
?>
<?php if($year===2027)require __DIR__.'/oferta_objetivo.php'; ?>
<section id="inventario">
<h2>Oferta inmobiliaria · Empresa</h2>
<?php if($live):?>
<p>Catálogo actual al <?= $h($live['date']) ?>. Los filtros de año y mes determinan el corte histórico y las solicitudes que se comparan con la oferta de hoy.</p>
<div class="cards">
<div class="card">Anuncios en Reportes<b><?= count($insight['counts'])===3?array_sum($insight['counts']):'Pendiente' ?></b></div>
<div class="card">Referencias depuradas<b><?= count($live['units']) ?></b></div>
<div class="card">Admiten arriendo<b><?= array_sum(array_column($live['units'],'rent')) ?></b></div>
<div class="card">Admiten venta<b><?= array_sum(array_column($live['units'],'sale')) ?></b></div>
</div>
<p>Los mixtos cuentan una vez en el total. Si tienen un contrato de arriendo vigente solo se consideran para venta.</p>
<div class="scroll"><table><tr><th>Operación</th><th>Publicados hoy</th><th>Depurados hoy</th><th><?= $past?'Al '.$h($past['date']):'Corte pendiente' ?></th></tr>
<?php foreach(['arriendo'=>'Solo arriendo','venta'=>'Solo venta','mixta'=>'Arriendo y venta'] as $k=>$label):?>
<tr><td><?= $label ?></td><td><?= $insight['counts'][$k]??'—' ?></td><td><?= $live['modes'][$k] ?></td><td><?= $past['modes'][$k]??'—' ?></td></tr><?php endforeach ?>
</table></div>
<details><summary>Revisar antes de publicar · <?= count($live['issues']) ?> alertas</summary>
<p>Verifica los casos con Captación antes de retirar anuncios. Un mixto ocupado puede mantenerse en venta.</p>
<div class="scroll"><table><tr><th>Control</th><th>Inmueble</th><th>Referencia de Reportes</th></tr>
<?php foreach($live['issues'] as $issue):?><tr><?php foreach($issue as $cell):?><td><?= $h($cell) ?></td><?php endforeach ?></tr><?php endforeach ?></table></div></details>
<?php else:?><p class="warn">Inventario actual pendiente de conciliación.</p><?php endif ?>
<?php if($live||$past):?>
<h3 style="margin-top:22px">Explorar el inventario</h3>
<div class="cards" id="stock-controls">
<label>Oferta<select id="stock-date"><?php if($live):?><option value="current">Hoy</option><?php endif ?><?php if($past):?><option value="stock"><?= $h($past['date']) ?></option><?php endif ?></select></label>
<label>Operación<select id="stock-line"><option value="rent">Arriendo</option><option value="sale">Venta</option></select></label>
<label>Modalidad<select id="stock-mode"><option value="">Todas</option><option value="mixta">Solo mixtos</option><option value="exclusive">Sin mixtos</option></select></label>
<label>Tipo<select id="stock-type"></select></label>
<label>Barrio<select id="stock-zone"></select></label>
<label>Precio en pesos<select id="stock-price"></select></label>
<label>Agrupar por<select id="stock-group"><option value="type">Tipo de inmueble</option><option value="zone">Barrio</option><option value="band">Rango en pesos</option><option value="route">Ruta</option><option value="stratum">Estrato</option></select></label>
<button type="button" id="stock-reset">Limpiar filtros</button>
</div>
<p id="stock-summary" aria-live="polite"></p>
<div class="scroll" style="max-height:365px"><table><thead><tr><th>Grupo</th><th>Inmuebles</th><th>Mediana COP</th><th>Con consultas</th><th>Sin consultas</th><th>m² medianos</th></tr></thead><tbody id="stock-groups"></tbody></table></div>
<p class="muted" id="stock-note"></p>
<details><summary>¿Cómo leer los rangos y las consultas?</summary><p>El canon excluye administración. Precios y características corresponden a la ficha disponible y pueden haber cambiado desde el corte. Los límites se calculan con el salario mínimo sin auxilio. En arriendo se usan 1, 2, 3, 5 y 10 salarios. En venta, 100, 200, 300, 500 y 1.000. Cada límite superior está incluido. Son segmentos de análisis comercial.</p>
<p>Con consultas cuenta inmuebles con al menos una tarea vinculada durante el período. Un anuncio mixto puede recibir consultas de ambas líneas. Sin consultas puede indicar baja exposición, precio o poco tiempo publicado. No demuestra ausencia de demanda.</p></details>
<details><summary>Estrato de los anuncios publicados hoy</summary>
<div class="scroll"><table><tr><th>Clasificación</th><th>Solo arriendo</th><th>Mixtos</th><th>Solo venta</th></tr>
<?php foreach($insight['strata'] as $label=>$row):?><tr><td><?= $h($label) ?></td><?php foreach(['arriendo','mixta','venta'] as $k):?><td><?= isset($insight['counts'][$k])?($row[$k]??0):'—' ?></td><?php endforeach ?></tr><?php endforeach ?></table></div>
<p>El estrato agregado procede de Reportes antes de la depuración. Las categorías Comercial, Rural y Suburbano se conservan separadas.</p></details>
<script>
(()=>{
const sets=<?= json_encode(['current'=>$live['units']??[],'stock'=>$past['units']??[]],JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
<?php if(!empty($canDiagnose)):?>window.skcMarketCatalog=sets.current.map(({ref,rent,canon,sale,price})=>({ref,rent,canon,sale,price}));<?php endif ?>
const $=id=>document.getElementById('stock-'+id),fmt=n=>n.toLocaleString('es-CO'),money=n=>'$ '+fmt(n);
const options=(id,labels)=>{const old=$(id).value;$(id).replaceChildren(new Option('Todos',''),...labels.map(x=>new Option(x,x)));$(id).value=labels.includes(old)?old:''};
function render(){
 const current=$('date').value==='current',line=$('line').value,rent=line==='rent',mode=$('mode').value;
 const minimum=current?<?= substr($live['date']??'',0,4)==='2026'?1750905:'null' ?>:<?= json_encode($minimum) ?>;
 const ends=(rent?[1,2,3,5,10]:[100,200,300,500,1000]).map(n=>n*minimum);
 const labels=minimum?[...ends.map((n,i)=>i?'Más de '+money(ends[i-1])+' hasta '+money(n):'Hasta '+money(n)),'Más de '+money(ends.at(-1))]:[];
 const rows=sets[$('date').value].filter(r=>r[line]&&(!mode||(mode==='mixta')===(r.mode==='mixta')));
 for(const key of ['type','zone'])options(key,[...new Set(rows.map(r=>r[key]))].sort((a,b)=>a.localeCompare(b,'es')));
 options('price',minimum?[...labels,'Sin precio']:[]);
 const median=values=>{const numbers=values.map(Number).filter(n=>n>0).sort((a,b)=>a-b),i=numbers.length/2;return numbers.length?Math.round((numbers[Math.floor(i)]+numbers[Math.ceil(i)-1])/2):null};
 const groups=new Map(),group=$('group').value;let count=0;
 for(const r of rows){
   const p=Number(r[rent?'canon':'price']);
   const band=!minimum?'SMMLV pendiente':p>0?labels[ends.filter(n=>p>n).length]:'Sin precio';
   if(['type','zone'].some(k=>$(k).value&&$(k).value!==r[k])||($('price').value&&$('price').value!==band))continue;
   const name=group==='band'?band:(r[group]||'Pendiente en la API');
   if(!groups.has(name))groups.set(name,[]);
   groups.get(name).push([p,r.queries,r.area]);count++;
 }
 $('groups').replaceChildren();
 for(const [name,list] of [...groups].sort((a,b)=>group==='band'?labels.indexOf(a[0])-labels.indexOf(b[0]):b[1].length-a[1].length)){
   const tr=$('groups').insertRow(),price=median(list.map(a=>a[0]));
   for(const val of [name,list.length,price?money(price):'—',list.filter(a=>a[1]>0).length,list.filter(a=>a[1]===0).length,median(list.map(a=>a[2]))??'—'])tr.insertCell().textContent=val;
 }
 $('summary').textContent=count+' inmuebles · '+(minimum?'Salario mínimo '+money(minimum):'Falta confirmar el salario mínimo de la vigencia');
 $('note').textContent=(current?'Consultas del mes en curso hasta hoy.':'Consultas del período seleccionado para inmuebles publicados al cierre.')+' La ruta y el estrato por referencia requieren datos del sistema comercial.';
}
$('controls').addEventListener('change',render);
$('reset').onclick=()=>{for(const s of $('controls').querySelectorAll('select'))s.selectedIndex=0;render()};
render();
})();
</script>
<?php endif ?>
<?php if($insight['signals']):?>
<h3 style="margin-top:22px">Dónde validar captaciones · <?= $h($periodLabel) ?></h3>
<p>Consultas vinculadas a anuncios del período frente a las opciones de hoy. Se incluyen anuncios retirados y se excluyen mixtos del conteo de consultas porque falta identificar la operación. El barrio del anuncio no acredita la preferencia del cliente.</p>
<div class="scroll" style="max-height:340px"><table><tr><th>Zona</th><th>Negocio</th><th>Tipo</th><th>Tareas vinculadas</th><th>Anuncios consultados</th><th>Opciones hoy</th><th>Desde COP</th><th>Hasta COP</th><th>Acción sugerida</th></tr>
<?php foreach($insight['signals'] as [$op,$zone,$type,$hits,$listings,$count,$low,$high]):?>
<tr><td><?= $h($zone) ?></td><td><?= $h(ucfirst($op)) ?></td><td><?= $h($type) ?></td><td><?= $hits ?></td><td><?= $listings ?></td><td><?= $count??'—' ?></td><td><?= $money($low) ?></td><td><?= $money($high) ?></td><td><?= $count===null?'Verificar oferta':($hits>=3&&$count<=2?'Confirmar demanda y captar':($count?'Revisar precio y exposición':'Validar preferencia')) ?></td></tr>
<?php endforeach ?></table></div>
<p class="muted">Criterio inicial de revisión · tres o más tareas y máximo dos opciones actuales. No equivale a clientes únicos ni a demanda perdida.</p>
<?php endif ?>
<h3 style="margin-top:22px">Demanda por mes · <?= $h($periodLabel) ?></h3>
<?php if(!$insight['byMonth']):?><p class="warn">Sin meses cerrados conciliados para este filtro.</p><?php else:?>
<div class="scroll"><table><tr><th>Mes</th><th>Búsquedas de arriendo</th><th>Con zona y tipo medibles</th><th>Sin publicación</th><th>Tickets de venta</th></tr>
<?php foreach($insight['byMonth'] as $n=>$row):$measured=($row['listed']??0)+($row['gap']??0);?>
<tr><td><a href="?view=markets&amp;line=<?= $sales?'venta':'arriendo' ?>&amp;advisor=<?= $selectedAdvisor ?>&amp;year=<?= $year ?>&amp;month=<?= (int)$n ?>#inventario"><?= $h($months[$n]) ?></a></td><td><?= $row['rent']??'—' ?></td><td><?= isset($row['rent'])?$measured:'—' ?></td><td><?= $measured?($row['gap']??0):'—' ?></td><td><?= $row['sales']??'—' ?></td></tr><?php endforeach ?></table></div>
<p>En arriendo cada búsqueda cuenta una vez. Si pidió varios barrios, basta una publicación del tipo solicitado en uno de ellos el día del pedido. El precio se contrasta por separado. Ventas muestra tickets, sin afirmar preferencias de compra.</p>
<?php if(!$insight['needs']):?><p class="warn">Sin barrio y tipo explícitos suficientes para orientar captación. Registrar preferencias y presupuesto antes de decidir.</p>
<?php else:?><div class="scroll" style="max-height:340px"><table><tr><th>Barrios pedidos</th><th>Tipo</th><th>Tope COP</th><th>Pedidos</th><th>Publicación ese día</th><th>Hoy dentro del tope</th><th>Acción</th></tr>
<?php foreach($insight['needs'] as [$zone,$kind,$limit,$status,$qty,$matches,$missing]):?>
<tr><td><?= $h($zone) ?></td><td><?= $h($kind) ?></td><td><?= $money($limit) ?></td><td><?= $qty ?></td><td><?= ['gap'=>'Sin oferta','listed'=>'Sí','unknown'=>'Sin base'][$status] ?></td><td><?= $matches??'—' ?></td><td><?= !$limit?'Confirmar presupuesto':($matches?'Validar y cotizar':($missing||$matches===null?'Revisar fichas':'Validar captación')) ?></td></tr>
<?php endforeach ?></table></div><?php endif;endif ?>
</section>
