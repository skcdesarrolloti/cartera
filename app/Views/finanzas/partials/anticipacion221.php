<?php
$history221=[];
if($year===2026&&!$m&&$trend){
    foreach($trend['series'] as $n221=>$row221)$history221[2026][$n221]=$row221['n'];
    foreach($previousTrend['series']??[] as $n221=>$row221)$history221[2025][$n221]=$row221['n'];
}
$start221=$year===2027&&$m?sprintf('2027-%02d-01',$m):max('2027-01-01',min('2027-12-31',(new DateTimeImmutable('today',new DateTimeZone('America/Bogota')))->format('Y-m-d')));
?>
<div id="ahead221" style="border:1px solid #bad8dc;border-radius:12px;padding:16px;margin:14px 0">
<h3>Anticipación comercial 2027 · <?= $sales?'Ventas':'Arriendos' ?></h3>
<p>¿Qué debemos preparar en los próximos 30, 60 y 90 días? Cada columna cuenta desde la misma fecha. Los períodos se superponen.</p>
<form style="display:flex;align-items:end;flex-wrap:wrap;gap:12px">
<label>Primer día del plan<input type="date" required min="2027-01-01" max="2027-12-31" value="<?= $start221 ?>"></label>
<label>Captaciones por referidos (%)<input type="number" min="0" max="100" required value="<?= \App\Services\Territory14::REFERRAL_SCENARIO ?>"></label>
<button type="submit">Calcular anticipación</button></form>
<small>Escenario de 1.4.3, editable aquí solo para simular. Las metas guardadas permanecen intactas.</small>
<p role="status"></p><progress hidden aria-label="Cargando fuentes"></progress>
<div class="ahead-results"></div>
<p><a href="?view=markets&amp;focus=relaciones&amp;rel=9&amp;line=<?= $line ?>&amp;year=2027&amp;month=0#relacionamiento">5.3.1 · Preparar referidos</a> · <a href="?view=markets&amp;focus=demand&amp;trend=1&amp;line=<?= $line ?>&amp;year=2026&amp;month=0#acciones-mercadeo">Calendario de Mercadeo 2027</a></p>
<details><summary>Cómo se calcula y qué verificar</summary>
<p>La demanda estimada usa el promedio de las búsquedas únicas de cada mes cerrado de 2025 y 2026. Si solo hay un año se marca la limitación. La columna de 60 días incluye los primeros 30. Se prorratea cada mes según los días incluidos y se redondea una vez al final. Solo se calculan ventanas completas de 2027.</p>
<p>Las búsquedas necesarias provienen del escenario de 1.1. La brecha es la parte que excede la demanda prevista. Captaciones y negocios proceden del presupuesto de 1.4.1. El asterisco identifica referencias de ventas cuando falta una cuota oficial. Referidos más gestión directa suman las captaciones previstas.</p>
<p>La oferta cotizable se consulta en 4.7. El saldo teórico suma captaciones a las fichas cotizables actuales y descuenta negocios. Supone que cada alta será cotizable, cada negocio retirará una unidad y no habrá otras salidas. Es una simulación desde la foto actual, incluso al cambiar el inicio del plan. Antes de captar, valide faltantes por barrio, tipo y precio en 3.2 y 4.7. Un inmueble puede atender varias búsquedas.</p>
<p>Los referidos históricos cuentan inmuebles con resultado verificado en 2026 y código único vinculado por operación según 1.4.3. Si falta el cruce se indica pendiente. Los mixtos participan en ambas líneas. Un guion significa dato pendiente.</p>
</details>
<script>
(()=>{
<?php require __DIR__.'/anticipacion221.js'; ?>
 const root=document.currentScript.parentElement,form=root.querySelector('form'),out=root.querySelector('.ahead-results'),status=root.querySelector('[role=status]'),bar=root.querySelector('progress');
 const line='<?= $sales?'venta':'arriendo' ?>',sale=line==='venta';
 let history=<?= json_encode($history221?:new stdClass()) ?>,data=null;
 const add=(p,tag,text)=>{const n=document.createElement(tag);n.textContent=text;p.append(n);return n};
 const fmt=n=>Number.isFinite(n)?n.toLocaleString('es-CO'):'—',date=s=>s.split('-').reverse().join('/');
 async function fetchPart(part){
   for(let i=0;i<19;i++){
     const response=await fetch('?'+new URLSearchParams({view:'markets',line,year:2027,month:0,ahead221:part}),{cache:'no-store'});
     if(!response.ok)throw Error();
     const d=await response.json();
     if(!d.step)return d;
     status.textContent='Actualizando fuentes · Etapa '+d.step;
   }
   throw Error();
 }
 function draw(){
   out.replaceChildren();
   if(!data||!form.checkValidity())return;
   const stock=data.inventory;
   const rows=planAhead221(form.elements[0].value,history,data.plans,form.elements[1].valueAsNumber,stock?.ready);
   const start=form.elements[0].value;
   const quarter=(start==='2027-01-01'?rows:planAhead221('2027-01-01',history,data.plans,form.elements[1].valueAsNumber,stock?.ready)).find(r=>r.horizon===90);
   root.dispatchEvent(new CustomEvent('forecast',{detail:{rows,data,start,quarter}}));
   if(rows.every(r=>r.outside)){status.textContent='Quedan menos de 30 días del plan. Elija una fecha anterior.';return}
   status.textContent=stock?'Oferta al '+date(stock.date)+' · '+fmt(stock.ready)+' cotizables · '+fmt(stock.renew)+' por renovar · '+fmt(stock.check)+' por verificar.':'Oferta pendiente de consulta.';
   add(out,'p','Inmuebles con referido verificado en 2026 · '+(data.referred??'Cruce pendiente en 5.3.1'));
   const table=add(add(out,'div',''),'table','');table.parentElement.className='scroll';
   const header=add(add(table,'thead',''),'tr','');add(header,'th','Indicador acumulado');
   for(const r of rows)add(header,'th',r.horizon+' días · '+(r.outside?'Fuera del plan':date(r.until)));
   const body=add(table,'tbody','');
   for(const [key,title] of Object.entries({search:'Búsquedas estimadas',need:'Búsquedas necesarias · 1.1',gap:'Búsquedas adicionales necesarias',capture:'Captaciones previstas',referrals:'De ellas, por referidos',direct:'De ellas, por gestión directa',deal:sale?'Negocios de venta':'Entregas de arriendo',inventory:'Saldo teórico de oferta'})){
     const tr=add(body,'tr','');add(tr,'th',title).style.textAlign='left';
     for(const r of rows){
       const approx=key==='deal'?r.refDeal:['capture','direct','referrals'].includes(key)?r.refCapture:key==='inventory'&&(r.refDeal||r.refCapture);
       const cell=add(tr,'td',fmt(r[key])+(approx&&r[key]!=null?' *':''));
       if(key==='gap'&&r.gap!=null)cell.style.background=r.gap>0?'#fff0cb':'#dff4eb';
     }
   }
   if(rows.some(r=>r.refCapture||r.refDeal))add(out,'p','* Referencia de planificación de ventas. Por confirmar en el presupuesto.');
   if(rows.some(r=>!r.outside&&r.search==null))add(out,'p','Falta demanda histórica para algún mes. Revise el cierre en 2.2.1 y vuelva a calcular.');
   if(rows.some(r=>r.single))add(out,'p','Algún mes cuenta con un solo año de respaldo.');
   const cards=add(out,'div','');cards.className='cards';
   for(const r of rows.filter(r=>!r.outside)){
     const card=add(cards,'div','');card.className='card';
     add(card,'strong',r.horizon+' días · '+({30:'Supervisión',60:'Captación',90:'Mercadeo'})[r.horizon]);
     add(card,'p',r.horizon===30?(stock?'Revisar '+fmt(stock.renew)+' fichas por renovar. ':'Confirmar la oferta. ')+(sale?'Validar financiación y agendar visitas.':'Confirmar canon total, disponibilidad y visitas.'):
     r.horizon===60?(r.referrals==null?'Conciliar la meta de captaciones.':'Preparar referidos para '+r.referrals+' captaciones, previa revisión de faltantes y autorizaciones.'):
     r.gap==null?'Completar el histórico o el escenario de negocios de 1.1.':r.gap?'Generar '+r.gap+' búsquedas adicionales. Revisar semanalmente los canales y la capacidad de atención.':'Priorizar el seguimiento de solicitudes y verificar cierres.');
   }
 }
 form.addEventListener('input',()=>{out.replaceChildren();status.textContent='';if(data)draw()});
 root.addEventListener('requestForecast',()=>{
   if(data&&form.checkValidity())draw();
   else if(!form.querySelector('button').disabled&&form.checkValidity())form.requestSubmit();
 });
 form.onsubmit=async event=>{
   event.preventDefault();root.dispatchEvent(new Event('forecastLoading'));out.replaceChildren();data=null;bar.hidden=false;form.querySelector('button').disabled=true;
   status.textContent='Consultando inventario, referidos y presupuesto…';
   try{
     data=await fetchPart('resources');
     root.dispatchEvent(new CustomEvent('stockReady',{detail:{data}}));
     if(!history[2025]||!history[2026]){
       status.textContent='Consultando las búsquedas únicas de 2025 y 2026…';
       try{history={...history,...await fetchPart('history')}}catch{}
     }
     draw();
   }catch{root.dispatchEvent(new Event('forecastFailed'));status.textContent='Consulta incompleta. Vuelva a calcular para reintentar.'}
   finally{bar.hidden=true;form.querySelector('button').disabled=false}
 };
})();
</script>
</div>
