<div id="geo222-stock" data-panel222 hidden>
<h4>¿Para qué búsquedas contamos con tres opciones?</h4>
<p>Demanda del período seleccionado frente a la oferta actual de SuCasa. Se cruzan barrio único y tipo identificado. Verifica el presupuesto, el área y la disponibilidad. Un cero significa que no se encontró esa combinación en el corte.</p>
</div>
<div id="geo222-ahead" data-panel222 hidden>
<h4>¿Dónde se concentra la brecha de búsquedas de 2027?</h4>
<?php if($year!==2026||$m): ?>
<p>Se necesita el histórico mensual de 2026. <a href="?view=markets&amp;focus=demand&amp;trend=1&amp;line=<?= $line ?>&amp;year=2026&amp;month=0&amp;tab22=geo&amp;geo222=ahead#comportamiento">Consultar la base anual de 2026</a></p>
<?php else: ?>
<p>Elige el inicio en 2.2.1. Los plazos son acumulados y se superponen. Selecciona uno para ver la distribución sugerida por barrio.</p>
<button type="button" class="btn" id="goMatrix223">2.2.3.5 · Matriz barrio × medio · T1 2027</button>
<label>Horizonte <select id="days222"><option value="30">30 días</option><option value="60">60 días</option><option value="90" selected>90 días</option></select></label>
<details><summary>Cómo se estima y qué verificar</summary>
<p>Se toma la brecha del 2.2.1 y se ponderan las búsquedas de los mismos meses de 2026 según los días incluidos. Para este escenario se consideran barrios con al menos <?= $sales?2:8 ?> búsquedas ponderadas con tipo, excluyendo Turbaco y las zonas múltiples o indeterminadas. Se usa el tipo principal y los que reúnen al menos cinco búsquedas y el 20 % del barrio. Validar las zonas de influencia y la ubicación inferida por anuncio.</p>
<p>Se distribuye cerca de 80 % entre perfiles con tres opciones cotizables y 20 % donde falta oferta, proporcionalmente a la demanda de cada grupo. El redondeo asigna las unidades pendientes a las mayores fracciones. Si falta un grupo, su parte queda sin asignar. Es una simulación, sujeta a validación comercial. Las metas guardadas se conservan.</p></details>
<?php endif ?>
</div>
<div id="cross222" hidden>
<p role="status"></p><progress hidden aria-label="Consultando oferta"></progress>
<button type="button" hidden>Reintentar consulta</button>
<div class="scroll"></div>
</div>
<script>
(()=>{
<?php require __DIR__.'/territorial222.js'; ?>
 const root=document.getElementById('trend-geo'),ahead=document.getElementById('ahead221');
 const box=root.querySelector('#cross222'),status=box.querySelector('p'),bar=box.querySelector('progress'),out=box.querySelector('div'),retry=box.querySelector('button'),days=root.querySelector('#days222');
 const segments=<?= json_encode($segments222,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
 const projection=(start,d,gap)=>distribute222(segments,forecast.data.zones,start,d,gap,<?= $sales?2:8 ?>);
 const cut=<?= (int)$cut ?>;
 let mode,forecast,loading=false;
 function error(message){out.replaceChildren();bar.hidden=true;retry.hidden=false;status.textContent=message}
 function render(){
   out.replaceChildren();
   const plan=mode==='ahead';
   box.hidden=!['stock','ahead'].includes(mode)||(plan&&!days);
   if(box.hidden)return;
   retry.hidden=true;
   if(!ahead||!Object.keys(segments).length){status.textContent='Sin base de búsquedas con una zona y tipo identificado para este período.';return}
   if(loading&&(plan||!forecast)){bar.hidden=false;status.textContent='Consultando las fuentes del 2.2.1…';return}
   if(!forecast){ahead.dispatchEvent(new Event('requestForecast'));return}
   bar.hidden=true;
   const {data,rows,start}=forecast;
   if(!data.inventory||!data.zones)return error('Inventario pendiente. No se puede calcular el faltante.');
   const stock=data.zones;
   const date=data.inventory.date.split('-').reverse().join('/');
   let values;
   if(plan){
     const d=Number(days.value),r=rows.find(v=>v.horizon===d);
     if(!r||r.outside){status.textContent='Este plazo excede 2027. Elige un plazo menor o cambia el inicio en 2.2.1.';return}
     if(+r.until.slice(5,7)>cut){status.textContent='Faltan meses cerrados de 2026 para distribuir esta ventana.';return}
     if(r.gap==null)return error('Falta histórico o meta de búsquedas en 2.2.1.');
     const dist=start==='2027-01-01'&&d===90&&forecast.dist?forecast.dist:projection(start,d,r.gap);
     values=dist.rows;
     status.textContent=start+' a '+r.until+' · '+r.gap+' búsquedas adicionales · '+values.reduce((n,s)=>n+(s.ready>=3?s.extra:0),0)+' con oferta · '+values.reduce((n,s)=>n+(s.ready<3?s.extra:0),0)+' condicionadas · '+dist.pending+' sin asignar · Oferta al '+date+'<?= $sales?' · Ventas provisionales':'' ?>';
   }else{
     values=Object.entries(segments).map(([key,s])=>({...s,count:Object.values(s.months).reduce((a,b)=>a+b,0),ready:stock[key]?.ready||0,renew:stock[key]?.renew||0})).sort((a,b)=>b.count-a.count);
     status.textContent='Oferta al '+date+' · '+values.length+' perfiles · '+values.filter(s=>s.ready<3).length+' con menos de tres opciones. Revisa las renovaciones antes de captar.';
   }
   if(!values.length)return;
   const table=document.createElement('table'),head=table.createTHead().insertRow(),body=table.createTBody();
   for(const label of ['Barrio','Tipo',plan?'Búsquedas ponderadas':'Búsquedas','Cotizables','Faltan para 3',plan?'Adicionales sugeridas':'Por renovar','Diagnóstico']){
     const th=document.createElement('th');th.textContent=label;head.append(th);
   }
   for(const s of values){
     const tr=body.insertRow();
     for(const value of [s.zone,s.type,s.count.toLocaleString('es-CO',{maximumFractionDigits:1}),s.ready,Math.max(0,3-s.ready),plan?s.extra:s.renew,s.ready>=3?'Validar compatibilidad':s.ready?'Oferta limitada':'Sin cotizables'])tr.insertCell().textContent=value;
     tr.lastChild.style.color=s.ready>=3?'#006961':s.ready?'#865000':'#a31621';
   }
   out.append(table);
 }
 root.addEventListener('geoSelection',e=>{mode=e.detail;render()});
 ahead?.addEventListener('forecastLoading',()=>{forecast=null;loading=true;render()});
 ahead?.addEventListener('stockReady',e=>{forecast=e.detail;render()});
 ahead?.addEventListener('forecastFailed',()=>{loading=false;error('Consulta incompleta. Vuelve a intentar.')});
 ahead?.addEventListener('forecast',e=>{
   loading=false;forecast=e.detail;
   if(days){
     const {data,quarter}=forecast,gap=quarter?.gap;
     forecast.dist=cut>=3&&data.inventory&&data.zones&&Number.isInteger(gap)?projection('2027-01-01',90,gap):null;
     ahead.dispatchEvent(new CustomEvent('quarter223',{detail:{dist:forecast.dist,date:data.inventory?.date,gap}}));
   }
   render();
 });
 retry.onclick=()=>ahead.querySelector('form').requestSubmit();
 days?.addEventListener('change',render);
})();
</script>
