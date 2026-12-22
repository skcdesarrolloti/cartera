<?php
$live=$insight['current'];
$past=$insight['stock'];
$minimum=$year===2026?1750905:null;
?>
<section id="inventario">
<h2>Gestión del inventario · Empresa</h2>
<?php if(!$live):?><p class="warn">Inventario actual pendiente de conciliación.</p><?php endif ?>
<?php if($live||$past):?>
<style>
#stock-tabs{align-items:stretch;margin:14px 0}
#stock-tabs button{flex:1 1 155px;text-align:left;background:#eff5fa;color:#153d5b;border:1px solid #d7e5ef;border-radius:10px;padding:12px 16px}
#stock-tabs button:hover{border-color:#00766c}
#stock-tabs button[aria-pressed=true]{background:#006d65;color:white;border-color:#006d65}
#stock-tabs b{display:block;font-size:1.45em}
#stock-controls label{max-width:100%}
</style>
<label style="max-width:300px">Fecha de la oferta<select id="stock-date"><?php if($live):?><option value="current">Actual · <?= $h($live['date']) ?></option><?php endif ?><?php if($past):?><option value="stock">Corte · <?= $h($past['date']) ?></option><?php endif ?></select></label>
<div class="cards" id="stock-tabs" role="group" aria-label="Modalidad del inmueble">
<?php foreach(['all'=>'Consolidado','arriendo'=>'Arriendo exclusivo','venta'=>'Venta exclusiva','mixta'=>'Arriendo y venta'] as $modeKey=>$label):?>
<button type="button" data-mode="<?= $modeKey ?>" aria-pressed="<?= $modeKey==='all'?'true':'false' ?>"><?= $label ?><b></b></button>
<?php endforeach ?>
</div>
<p id="stock-balance"></p>
<div class="cards" id="stock-controls">
<label>Tipo<select id="stock-type"></select></label>
<label>Barrio<select id="stock-zone"></select></label>
<label>Precio en pesos<select id="stock-price"></select></label>
<label>Agrupar por<select id="stock-group"><option value="type">Tipo de inmueble</option><option value="zone">Barrio</option><option value="band">Rango en pesos</option><option value="route">Ruta</option><option value="stratum">Estrato</option></select></label>
<button type="button" id="stock-reset">Limpiar filtros</button>
</div>
<p id="stock-summary" aria-live="polite"></p>
<div class="scroll" style="max-height:365px"><table><thead><tr><th>Grupo</th><th>Inmuebles</th><th>Canon mediano COP</th><th>Venta mediana COP</th><th>Con consultas</th><th>Sin consultas</th><th>m² medianos</th></tr></thead><tbody id="stock-groups"></tbody></table></div>
<p class="muted" id="stock-note"></p>
<details><summary>¿Cómo leer los rangos y las consultas?</summary><p>El canon excluye administración. Precios y características corresponden a la ficha disponible y pueden haber cambiado desde el corte. Los límites se calculan con el salario mínimo sin auxilio. En arriendo se usan 1, 2, 3, 5 y 10 salarios. En venta, 100, 200, 300, 500 y 1.000. Cada límite superior está incluido. Son segmentos de análisis comercial.</p>
<p>Con consultas cuenta inmuebles con al menos una tarea vinculada durante el período. Un anuncio mixto puede recibir consultas de ambas líneas. Sin consultas puede indicar baja exposición, precio o poco tiempo publicado. No demuestra ausencia de demanda.</p></details>
<?php if($live):?>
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
<?php endif ?>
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
const tabs=[...$('tabs').querySelectorAll('button')];
let mode='all';
function render(){
 const current=$('date').value==='current';
 const minimum=current?<?= substr($live['date']??'',0,4)==='2026'?1750905:'null' ?>:<?= json_encode($minimum) ?>;
 const ranges=(prefix,limits)=>limits.map((v,i)=>prefix+(i?'más de '+money(limits[i-1]*minimum)+' hasta ':'hasta ')+money(v*minimum))
   .concat(prefix+'más de '+money(limits.at(-1)*minimum),prefix+'sin precio');
 const rents=[1,2,3,5,10],sales=[100,200,300,500,1000];
 const rentLabels=ranges('Canon · ',rents),saleLabels=ranges('Venta · ',sales);
 const band=(n,limits,labels)=>n>0?labels[limits.filter(v=>n>v*minimum).length]:labels.at(-1);
 const rows=sets[$('date').value];
 for(const key of ['type','zone'])options(key,[...new Set(rows.map(r=>r[key]))].sort((a,b)=>a.localeCompare(b,'es')));
 options('price',minimum?[...rentLabels,...saleLabels]:[]);
 $('price').disabled=!minimum;
 const median=values=>{const numbers=values.map(Number).filter(n=>n>0).sort((a,b)=>a-b),i=numbers.length/2;return numbers.length?Math.round((numbers[Math.floor(i)]+numbers[Math.ceil(i)-1])/2):null};
 const groups=new Map(),group=$('group').value,counts={all:0,arriendo:0,venta:0,mixta:0};
 let occupied=0;
 for(const r of rows){
   if(['type','zone'].some(k=>$(k).value&&$(k).value!==r[k]))continue;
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
   tab.setAttribute('aria-pressed',String(mode===tab.dataset.mode));
   tab.querySelector('b').textContent=fmt(counts[tab.dataset.mode]);
 }
 $('balance').textContent='Cada referencia cuenta una vez. Las tres modalidades suman el consolidado.'+
    (occupied?' Mixtos con contrato vigente disponibles solo para venta · '+fmt(occupied)+'.':'');
 $('groups').replaceChildren();
 for(const [name,list] of [...groups].sort((a,b)=>b[1].length-a[1].length)){
   const tr=$('groups').insertRow(),canon=median(list.map(r=>r.rent?r.canon:null)),sale=median(list.map(r=>r.sale?r.price:null));
   for(const val of [name,fmt(list.length),canon?money(canon):'—',sale?money(sale):'—',list.filter(r=>r.queries>0).length,list.filter(r=>r.queries===0).length,median(list.map(r=>r.area))??'—'])tr.insertCell().textContent=val;
 }
 const selected=tabs.find(t=>t.dataset.mode===mode);
 $('summary').textContent=selected.firstChild.textContent+' · '+fmt(counts[mode])+' inmuebles únicos'+(counts[mode]?'':' · Prueba con otros filtros');
 $('note').textContent=(current?'Consultas del mes en curso hasta hoy.':'Consultas del período seleccionado para inmuebles publicados al cierre.')+' '+(minimum?'Salario mínimo '+money(minimum):'Rangos pendientes del salario mínimo de la vigencia')+'.';
}
for(const tab of tabs)tab.onclick=()=>{mode=tab.dataset.mode;render()};
$('date').onchange=render;
$('controls').addEventListener('change',render);
$('reset').onclick=()=>{for(const s of $('controls').querySelectorAll('select'))s.selectedIndex=0;render()};
render();
})();
</script>
<?php endif ?>
</section>
