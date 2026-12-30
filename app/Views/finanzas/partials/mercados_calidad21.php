<details id="calidad-kpi21">
<summary>2.1 · Calidad de la caracterización de la demanda · <?= $h($goalPeriod) ?></summary>
<p>¿Qué porcentaje de búsquedas tiene una ficha completa para orientar la captación? <button type="button" class="deal-question" popovertarget="formula-calidad21" aria-label="Cómo se mide la calidad de la caracterización">?</button></p>
<div id="formula-calidad21" popover style="max-width:min(480px,85vw);padding:18px">
Fichas completas ÷ búsquedas únicas de la línea × 100. Se revisa la última tarea del período, con tipo, zona o flexibilidad expresa, presupuesto, destinación, estrato, área, habitaciones cuando corresponden, requisitos y datos aplicables confirmados.
Arriendos incluye fecha y administración. Ventas incluye forma de pago y finalidad. El sector económico se exige para inmuebles comerciales. Se verifica la flexibilidad presupuestal en ambas líneas.
Las hipótesis y los anuncios no completan la ficha. Un campo ausente de la API deja la medición pendiente. Una respuesta vacía en una ficha cuenta como incompleta.
</div>
<p><?php foreach(\App\Services\MarketQuality21::LEVELS as $name21=>$target21): ?>
<span class="growth-state"><?= $h($name21) ?> · <?= $target21 ?> %</span>
<?php endforeach ?></p>
<?php if(!$hasCut): ?><p>Sin período cerrado para evaluar.</p>
<?php else: ?>
<p><?= $m?$h($months[$m]):'Enero a '.mb_strtolower($h($months[$cut]??('mes '.$cut))) ?> de <?= $year ?> · Meses cerrados</p>
<div class="scroll"><table><thead><tr><th>Línea</th><th>Fichas completas</th><th>Búsquedas únicas</th><th>Calidad</th><th>Estado</th></tr></thead><tbody>
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op21=>$label21): ?>
<tr data-line21="<?= $op21 ?>"><th><?= $label21 ?></th><td>—</td><td>—</td><td>—</td><td class="wrap">Pendiente de consulta</td></tr>
<?php endforeach ?></tbody></table></div>
<script>
(()=>{
 const root=document.getElementById('calidad-kpi21');
 const [year,start,end]=<?= json_encode([$year,$m?:1,$m?:$cut]) ?>;
 async function read(row){
   const target=row.cells[4],url=new URL(location.pathname,location.origin);
   url.search=new URLSearchParams({view:'markets',focus:'demand',summary21:1,year,month:0,line:row.dataset.line21,historyYear:year,from21:start,to21:end,consulta:Date.now()});
   target.textContent='Consultando…';
   try{
     for(let i=0;i<19;i++){
       const res=await (window.marketFetch || fetch)(url,{cache:'no-store'});
       if(!res.ok)break;
       const response=await res.json();
       if(response.step)continue;
       const q=response.quality;
       if(!q||q.total!==response.summary?.counts?.[0])break;
       row.cells[1].textContent=q.complete??'—';
       row.cells[2].textContent=q.total;
       row.cells[3].textContent=q.pct==null?'—':q.pct.toLocaleString('es-CO',{maximumFractionDigits:2})+' %';
       target.textContent=!q.total?'Sin búsquedas':q.pct==null?'Pendiente API · '+Object.values(q.pending).join(', '):q.level;
       return;
     }
   }catch{}
   target.textContent='Sin base verificable';
 }
 root.addEventListener('toggle',async()=>{
   if(!root.open||root.dataset.loaded)return;
   root.dataset.loaded='1';
   for(const row of root.querySelectorAll('[data-line21]'))await read(row);
 });
})();
</script>
<?php endif ?>
<p>Comercial confirma la ficha y Mercadeo controla los faltantes. Indicador de gestión sin peso en Compensación.</p>
</details>
