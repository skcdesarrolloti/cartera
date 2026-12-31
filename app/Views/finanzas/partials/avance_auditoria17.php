<div style="margin:14px 0;padding:12px;border:1px solid #c8dce6;border-radius:9px">
<h3>Supervisión · Cumplimiento mensual y acumulado</h3>
<p aria-live="polite"></p>
<div style="overflow:auto"><table style="width:100%"><thead><tr><th>Auditoría de descartes</th><th>Meta</th><th>Mes</th><th>Acumulado desde enero</th></tr></thead><tbody></tbody></table></div>
<details><summary>Cómo interpretar y qué verificar</summary>
<p>Se agrupa por mes de recepción y se consideran las verificaciones hasta el corte elegido. El acumulado suma casos desde enero. Cada llamada cuenta una vez por indicador. Las visitas sin soporte pueden aparecer en dos controles. Los filtros de responsable y estado solo afectan la cola.</p>
<p>La muestra se selecciona de forma reproducible por operación y mes entre descartes justificados con soporte que no sean visitas. Se redondea hacia arriba cada mes. Una llamada sin respuesta no completa la auditoría. Investigar exige registrar la conclusión con soporte. Reasignar exige registrar la tarea.</p>
<p>El plazo muestra el máximo hábil desde el descarte hasta la primera actuación de Supervisión, incluidos pendientes vencidos. Bogotá, lunes a viernes de 8 a 12 y 14 a 18, sábados de 8 a 12, sin domingos ni festivos. Gris indica cobertura incompleta, ausencia de casos o falta de hora verificable.</p></details>
<script>
(()=>{
 const root=document.currentScript.parentElement, parent=root.closest('#auditar17'), body=root.querySelector('tbody'),status=root.querySelector('p');
 const add=(p,tag,s)=>{const e=document.createElement(tag);e.textContent=s;p.append(e);return e};
 const format=n=>n.toLocaleString('es-CO',{maximumFractionDigits:2});
 const fixed='<?= !empty($auditStatic17)?sprintf('%04d-%02d',$year,$month18):'' ?>';
 <?php
 $preview17=[];
 if(!empty($auditStatic17))foreach(\App\Services\SupervisionGoals17::RULES as $field17=>$spec17)
     $preview17[]=[$spec17[1],$light18[$field17],$field17==='hoursAudit'];
 ?>
 const labels=<?= json_encode($preview17,JSON_UNESCAPED_UNICODE) ?>;
 let generation=0;
 function draw(tr,v,amber){
   const cell=add(tr,'td','');cell.style.cssText='background:#edf2f6;white-space:normal;min-width:140px';
   if(!v.d&&!v.missing){cell.textContent=v.partial?'Sin cobertura':v.due?v.due+' en plazo':'Sin base';return}
   if(v.hours){
     if(v.worst!==null)add(cell,'b',format(v.worst)+' h');
     if(v.missing)add(cell,'div',v.missing+' sin hora verificable');
     if(v.due)add(cell,'div',v.due+' en plazo');
   }else add(cell,'b',v.n+' de '+v.d+' · '+format(100*v.n/v.d)+' %');
   if(v.partial||v.missing){add(cell,'div','Parcial · Sin calificar');return}
   const ok=v.gap===0, warn=!v.hours&&10000*v.n>=amber*v.goal*v.d;
   cell.style.background=ok?'#def5eb':warn?'#fff1c8':'#fce7e5';
   add(cell,'div',ok?'Cumple':v.hours?'Exceso de '+format(v.gap)+' h':'Faltan '+v.gap);
 }
 async function refresh(){
   const run=++generation;
   const period=fixed||parent.querySelector('[type=month]').value;
   const line=parent?.querySelector('.op').value||'<?= $sales?'venta':'arriendo' ?>';
   const [year,month]=period.split('-');
   const caption=(line==='venta'?'Ventas':'Arriendos')+' · '+period+' · ';
   body.replaceChildren();
   if(!period||period>'<?= (new DateTimeImmutable('now',new DateTimeZone('America/Bogota')))->format('Y-m') ?>'){
     status.textContent=caption+'Sin ejecución disponible';
     for(const [title,goal,hours] of labels){
       const tr=add(body,'tr','');for(const s of [title,hours?'≤ '+goal+' h':'≥ '+goal+' %','Sin ejecución','Sin ejecución'])add(tr,'td',s);
     }
     return;
   }
   status.textContent=caption+'Consultando el mes y el acumulado…';
   try{
     const r=await fetch('?'+new URLSearchParams({view:'supervision',audit17:1,score17:1,line,year,month}),{cache:'no-store'});
     if(!r.ok)throw Error();
     const result=await r.json();
     if(run!==generation)return;
     status.textContent=caption+(result.open?'Mes en curso · ':'')+result.complete+' de '+Number(month)+' meses con detalle completo.'+(result.coverage.length?' Cobertura pendiente en '+result.coverage.join(', ')+'.':'');
     for(const [key,v] of Object.entries(result.month)){
       const tr=add(body,'tr','');add(tr,'td',v.label).style.whiteSpace='normal';
       add(tr,'td',v.hours?'≤ '+v.goal+' h':'≥ '+v.goal+' %');
       draw(tr,v,result.amber);draw(tr,result.year[key],result.amber);
     }
     if(parent)for(const metric of ['Descartes desvirtuados','Negocios recuperados']){
       const tr=add(body,'tr','');add(tr,'td',metric);add(tr,'td','Seguimiento');
       for(const x of result.impact){
         const ratio=metric.startsWith('Descartes');
         const text=ratio?(x.d?x.n+' de '+x.d+' · '+format(100*x.n/x.d)+' %':'Sin base'):
           (x.missing||x.partial)&&!x.count?'Sin confirmar':String(x.count);
         add(tr,'td',text+(x.partial?' · Parcial':'')+(!ratio&&x.missing?' · Conciliar cierres':''));
       }
     }
   }catch{if(run===generation)status.textContent=caption+'No se pudo conciliar el período. Actualice la consulta.'}
 }
 if(parent){
   parent.addEventListener('auditloaded',refresh);
   for(const node of parent.querySelectorAll('.op,[type=month]'))node.addEventListener('change',()=>{generation++;body.replaceChildren();status.textContent='Actualizando período…'});
 }else{
   const observer=new ResizeObserver(()=>{if(root.getClientRects().length){observer.disconnect();refresh()}});
   observer.observe(root);
 }
})();
</script>
</div>
