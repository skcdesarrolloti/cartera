<?php
use App\Services\MarketLeaseBaseline as Base24;
$base24 = !$sales && $year===Base24::YEAR && $m<=Base24::THROUGH && $closed;
?>
<section id="demostrado24" hidden>
<nav aria-label="Operación de demanda potencial">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op24=>$label24): ?>
<a class="btn <?= $line===$op24?'active':'' ?>" href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','line'=>$op24,'year'=>$year,'month'=>$m])) ?>#demostrado24"><?= $label24 ?></a>
<?php endforeach ?>
</nav>
<h2>2.4B Potencial comercial demostrado · <?= $sales?'Ventas':'Arriendos' ?> · <?= $h($range) ?> <?= $year ?></h2>
<h3>¿Dónde se concretaron negocios y a qué valor?</h3>
<?php if(!$base24): ?>
<p><?= $sales?'Pendiente de la API de ventas con precio de cierre, área y días en vitrina.':'Sin entregas conciliadas para este período. Pendiente de la API de contratos.' ?></p>
<?php if(!$sales): ?><a href="?view=markets&amp;focus=demand&amp;year=<?= Base24::YEAR ?>&amp;month=0&amp;line=arriendo#demostrado24">Consultar el histórico de <?= Base24::YEAR ?></a><?php endif ?>
<?php else: ?>
<p><b>Entregas de arriendo · <?= $m?$h($months[$m]):'Enero a '.$h(mb_strtolower($months[Base24::THROUGH])) ?> <?= Base24::YEAR ?></b> · Corte histórico conciliado de Reportes Gerenciales. Actualización automática pendiente de la API de cierres.</p>
<div class="options24">
<label>Tipo <select id="proofType"></select></label>
<label>Destinación <select id="proofUse"></select></label>
<label>Área (m²) <select id="proofArea"></select></label>
<label>Barrio <select id="proofZone"></select></label>
<button type="button" id="proofReset">Ver todos los negocios</button>
</div>
<p id="proofCount" aria-live="polite"></p>
<details><summary>? ¿Qué significan los valores y la participación?</summary>
<p>Participación = entregas del estrato ÷ entregas de la selección. El área, canon mensual sin administración, canon por m² y días son medianas. Cada canon se divide por su propia área antes de tomar la mediana. Entre paréntesis se muestra cuántos datos respaldan cada cifra. Un guion indica falta de base.</p>
<p>Área vinculada por coincidencia única de fecha de entrega, barrio y tipo, con desempate por canon. Amoblamiento al cierre sin confirmar. Días del reporte por mes, consultor, medio y canon, individuales o con suma de plazos verificada. Solo incluye inmuebles entregados. La clasificación comercial o el código 7 se conservan como figuran en el registro.</p></details>
<div class="scroll"><table><thead><tr><th>Estrato</th><th>Negocios</th><th>Participación</th><th>Área m²</th><th>Canon COP</th><th>COP/m² (n)</th><th>Días (n)</th></tr></thead><tbody id="proofRows"></tbody></table></div>
<h3>Detalle por barrio, tipo y estrato</h3>
<p>La referencia usa todos los barrios del mismo tipo, destino, estrato y rango de área. Es orientativa porque falta confirmar el amoblamiento. Un valor menor indica un canon por m² inferior a esa referencia. Revisa el tamaño y los días antes de priorizar. Con menos de tres valores en el segmento se indica «Muestra pequeña».</p>
<details><summary>? ¿Qué casos se deben revisar?</summary>
<p>Con 8 o más valores comparables se señalan los que quedan a más de 1,5 veces el rango intercuartílico por debajo del primer cuartil o por encima del tercero. Se conserva el negocio. Sin suficiente muestra o dispersión se indica «Sin base». Verifica superficie, unidad, administración, amoblamiento y estado de la ficha antes de ajustar un precio. Esta señal estadística es independiente de los bloqueos de publicación del Dashboard Comercial.</p></details>
<div class="scroll"><table><thead><tr><th>Barrio</th><th>Tipo</th><th>Destino</th><th>Estrato</th><th>Rango m²</th><th>Negocios</th><th>Área mediana</th><th>Canon COP</th><th>COP/m² (n)</th><th>Días (n)</th><th>Referencia/m² (n)</th><th>Variación</th><th>Revisar</th></tr></thead><tbody id="proofDetail"></tbody></table></div>
<?php endif ?>
</section>
<script>
(()=>{
 <?php if($base24): ?>
 const data=<?= json_encode(array_values(array_filter(Base24::ROWS,static fn($row)=>!$m||$row[6]==$m)),JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) ?>;
 const bands=['< 50','50 a < 80','80 a < 120','120 a < 200','200 o más','Sin dato']
 const band=a=>bands[!(a>0)?5:a<50?0:a<80?1:a<120?2:a<200?3:4]
 for(const r of data)r.push(band(r[4]))
 const el=id=>document.getElementById('proof'+id)
 const filters=[['Type',1,'Apartamento'],['Use',7,'Vivienda'],['Zone',0,''],['Area',8,'']]
 for(const [field,index,start] of filters){
   const select=el(field)
   select.add(new Option('Todos',''))
   for(const v of [...new Set(data.map(r=>r[index]))].sort((a,b)=>index===8?bands.indexOf(a)-bands.indexOf(b):a.localeCompare(b,'es')))select.add(new Option(v,v))
   if(data.some(r=>r[index]===start))select.value=start
   select.onchange=render
 }
 el('Reset').onclick=()=>{for(const [f] of filters)el(f).value='';render()}
 const fmt=(v,n=0)=>v==null?'—':v.toLocaleString('es-CO',{maximumFractionDigits:n})
 function median(values){
   const v=values.filter(Number.isFinite).sort((a,b)=>a-b),i=Math.floor(v.length/2)
   return v.length?(v[i]+v[v.length-1-i])/2:null
 }
 function stats(rows){
   const rates=rows.filter(r=>r[4]>0&&r[3]>0).map(r=>r[3]/r[4])
   const days=rows.map(r=>r[5]).filter(Number.isFinite)
   return {rates,n:rates.length,rate:median(rates),cells:[fmt(median(rows.map(r=>r[4])),1),fmt(median(rows.map(r=>r[3]))),
    fmt(median(rates))+' ('+rates.length+')',fmt(median(days),1)+' ('+days.length+')']}
 }
 function add(body,values){
   const tr=el(body).insertRow()
   for(const v of values)tr.insertCell().textContent=v
 }
 function render(){
   const rows=data.filter(r=>filters.every(([f,i])=>!el(f).value||el(f).value===r[i]))
   el('Rows').replaceChildren();el('Detail').replaceChildren()
   el('Count').textContent=rows.length+' de '+data.length+' negocios · '+stats(rows).n+' con área vinculada'
   const strata=new Set(['1','2','3','4','5','6',...rows.map(r=>r[2])])
   for(const s of strata){
     const group=rows.filter(r=>r[2]===s)
     add('Rows',[s,group.length,rows.length?fmt(100*group.length/rows.length,2)+' %':'—',...stats(group).cells])
   }
   const groups=new Map()
   for(const r of rows){
     const key=JSON.stringify([r[0],r[1],r[7],r[2],r[8]])
     if(!groups.has(key))groups.set(key,[])
     groups.get(key).push(r)
   }
   for(const [key,g] of [...groups].sort((a,b)=>b[1].length-a[1].length)){
     const ref=stats(data.filter(r=>[1,2,7,8].every(i=>r[i]===g[0][i])))
     const s=stats(g)
     const values=ref.rates.sort((a,b)=>a-b)
     const half=Math.floor(values.length/2)
     const q1=median(values.slice(0,half)),q3=median(values.slice(values.length-half))
     const margin=1.5*(q3-q1)
     const valid=g[0][7]!=='Sin dato' && g[0][2]!=='Sin dato' && s.n>0
     const flags=!s.n?'Ver área':!valid||values.length<8||margin<=0?'Sin base':s.rates.filter(x=>x<q1-margin||x>q3+margin).length
     add('Detail',[...JSON.parse(key),g.length,...s.cells,valid?fmt(ref.rate)+' ('+ref.n+')':'—',!valid?'—':Math.min(s.n,ref.n)<3?'Muestra pequeña':fmt(100*(s.rate/ref.rate-1),1)+' %',flags])
   }
 }
 render()
 <?php endif ?>
})()
</script>
