<div id="auditar17" style="border:1px solid #bedcd9;border-radius:10px;padding:14px;margin:12px 0">
<h3>Auditoría de descartes · Supervisión</h3>
<p>Revise primero las visitas y las solicitudes sin causa. Consulte el historial original y confirme la vigencia y el permiso de contacto antes de llamar.</p>
<label>Operación <select class="op"><option value="arriendo">Arriendos</option><option value="venta">Ventas</option></select></label>
<label>Mes de recepción <input type="month" min="2024-01" max="<?= $now21->format('Y-m') ?>" value="<?= min($now21->format('Y-m'),sprintf('%04d-%02d',$year,$m?:$last21)) ?>"></label>
<label>Responsable <select class="owner"><option value="">Todos</option></select></label>
<label>Mostrar <select class="filter"><option value="">Todos</option><option value="new">Sin revisar</option><option value="visit">Visitas</option><option value="sample">Muestra aleatoria</option><option value="action">Próxima acción</option><option value="due">Vencidos</option><option value="alert">Recuperar o investigar</option></select></label>
<button class="btn reload" type="button">Actualizar auditoría</button>
<p role="status"></p><div class="summary17"></div>
<div style="overflow:auto;max-height:340px"><table><thead><tr><th>Llamada</th><th>Fecha</th><th>Responsable</th><th>Inmueble</th><th>Prioridad</th><th>Verificación</th><th>Próxima acción</th></tr></thead><tbody></tbody></table></div>
<div class="case17" hidden></div>
<?php require __DIR__.'/avance_auditoria17.php'; ?>
<script>
(()=>{
 const root=document.currentScript.parentElement,get=s=>root.querySelector(s),line=get('.op'),month=get('[type=month]'),owner=get('.owner'),filter=get('.filter'),box=get('.case17'),status=get('[role=status]'),body=get('tbody');
 const labels=<?= json_encode(\App\Services\DiscardAudit17::RESULTS,JSON_UNESCAPED_UNICODE) ?>;
 const el=(p,t,s)=>{const n=document.createElement(t);n.textContent=s;p.append(n);return n};
 line.value=new URLSearchParams(location.search).get('auditLine')==='venta'?'venta':'<?= $sales?'venta':'arriendo' ?>';
 let data,seq=0,saving=false;
 const historyOf=r=>data.history[r.id]||[],last=r=>historyOf(r).at(-1);
 const due=r=>last(r)?.siguiente&&last(r).siguiente<data.today;
 function render(){
   body.replaceChildren();box.hidden=true;box.replaceChildren();
   if(!data)return;
   const rows=data.rows.filter(r=>!owner.value||r.owner===owner.value);
   if(!data.complete&&!data.rows.length&&data.pending.length){
     get('.summary17').textContent='Pendientes de detalle por llamada · '+data.pending.map(p=>p.name+' ('+p.count+')').join(' · ');
     return;
   }
   const displayed=rows.filter(r=>!filter.value||({new:!last(r),visit:r.priority===1,sample:r.sample,action:last(r)?.siguiente,due:due(r),alert:['recover','conflict'].includes(last(r)?.resultado)})[filter.value]);
   get('.summary17').textContent=rows.length+' en cola · '+rows.filter(r=>!last(r)).length+' sin revisar · '+rows.filter(r=>r.priority===1).length+' visitas · '+rows.filter(r=>due(r)).length+' vencidos · '+displayed.length+' visibles';
   displayed.sort((a,b)=>Number(!!due(b))-Number(!!due(a))||Number(!!last(a))-Number(!!last(b))||a.priority-b.priority||b.id-a.id);
   for(const r of displayed){
     const tr=el(body,'tr',''),button=el(el(tr,'td',''),'button','Revisar #'+r.id);
     button.className='btn';button.type='button';button.onclick=()=>open(r);
     for(const value of [r.date,r.owner,r.code||'Por precisar',r.sample?'3 · Muestra':r.priority===1?'1 · Visita':r.priority===2?'2 · Sin soporte':'3 · Control',labels[last(r)?.resultado]||'Sin revisar',last(r)?.siguiente||'—'])el(tr,'td',value);
     if(due(r)||last(r)?.resultado==='conflict')tr.style.background='#ffebe8';
     else if(r.priority===1&&!last(r))tr.style.background='#fff3cd';
   }
 }
 function open(r){
   if(saving)return;
   box.hidden=false;box.replaceChildren();
   el(box,'h4','Llamada #'+r.id+' · '+r.owner+' · Inmueble '+(r.code||'por precisar'));
   el(box,'p',r.signal+' · '+r.cause);
   for(const h of historyOf(r))el(box,'p',h.fecha+' Bogotá · Supervisor #'+h.supervisor+' · '+labels[h.resultado]+' · Soporte '+h.soporte+(h.siguiente?' · Próxima acción '+h.siguiente:''));
   const blocked=r.allowed===false||last(r)?.resultado==='blocked';
   const link=el(box,'a','Consultar Llamadas en Comercial');
   link.href='https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php?tab=llamadas';link.target='_blank';link.rel='noopener';
   el(box,'p','Busque la referencia en Comercial. Confirme que no existe una tarea posterior. Pregunte si recibió atención, si solicitó visita y si aún necesita opciones. Registre la versión del cliente sin sugerirle una respuesta.');
   if(blocked){el(box,'p','Contacto bloqueado. Verifique las autorizaciones en Comercial.');return}
   const independent=el(el(box,'label','No soy responsable de la solicitud ni autor del descarte '),'input','');independent.type='checkbox';
   const authorized=el(el(box,'label',' Verifiqué identidad de la ficha y autorización vigente para llamar '),'input','');authorized.type='checkbox';
   const call=el(box,'div','');call.hidden=true;
   const phone=el(el(call,'label','Teléfono de Comercial · No se guarda '),'input','');phone.type='tel';phone.autocomplete='off';phone.placeholder='Número autorizado';
   const dial=el(call,'a','Abrir marcador');dial.className='btn';
   function check(){
     call.hidden=!(independent.checked&&authorized.checked);
     const n=phone.value.replace(/[\s()-]/g,'');
     if(!call.hidden&&/^\+?[0-9]{7,15}$/.test(n))dial.href='tel:'+n;
     else dial.removeAttribute('href');
   }
   independent.onchange=authorized.onchange=phone.oninput=check;
   const result=el(el(box,'label','Resultado '),'select','');
   result.add(new Option('Seleccione el resultado',''));
   for(const [key,label] of Object.entries(labels)){
     if(key==='confirmed'&&r.cause.startsWith('Sin causa'))continue;
     if(key==='assigned'&&last(r)?.resultado!=='recover')continue;
     if(key==='investigated'&&last(r)?.resultado!=='conflict')continue;
     result.add(new Option(label,key));
   }
   const ref=el(el(box,'label',' Referencia interna de evidencia o tarea '),'input','');ref.maxLength=60;ref.placeholder='Sin datos del cliente';
   const next=el(el(box,'label',' Próxima acción '),'input','');next.type='date';next.min=data.today;
   el(box,'p','Sin respuesta no valida el descarte. Si continúa interesado, asigne la tarea en Comercial y registre aquí su número. Esta auditoría no cambia el estado original ni la calificación.');
   const save=el(box,'button','Registrar verificación');save.type='button';save.className='btn';
   const feedback=el(box,'p','');feedback.setAttribute('role','status');
   save.onclick=async()=>{
     if(saving)return;
     if(!independent.checked||!result.value||!ref.value.trim()||(!authorized.checked&&!['blocked','assigned','investigated'].includes(result.value))){
       feedback.textContent='Verifique independencia, permiso, resultado y soporte.';return;
     }
     if(['retry','recover','conflict','incorrect'].includes(result.value)&&(!next.value||!next.reportValidity())){feedback.textContent='Indique la fecha de seguimiento.';return}
     await load(new URLSearchParams({id:r.id,version:historyOf(r).length,csrf:data.csrf,result:result.value,ref:ref.value,next:next.value,authorized:+authorized.checked,independent:+independent.checked}),feedback);
   };
   box.scrollIntoView({block:'nearest'});
 }
 async function load(payload=null,feedback=null){
   if(saving)return;
   const id=++seq;
   if(!payload){data=null;render();get('.summary17').textContent=''}
   saving=!!payload;
   const controls=[line,month,owner,filter,get('.reload')];
   controls.forEach(x=>x.disabled=saving);
   status.textContent=payload?'Registrando…':'Consultando descartes…';
   try{
     const [year,m]=month.value.split('-');
     const url='?'+new URLSearchParams({view:'supervision',audit17:1,line:line.value,year,month:m});
     const res=await fetch(url,{cache:'no-store',...(payload?{method:'POST',body:payload}:{})});
     const d=await res.json().catch(()=>null);
     if(id!==seq)return;
     if(!res.ok||!Array.isArray(d?.rows)){
       status.textContent=d?.error||'No se pudo confirmar la operación. Actualice antes de reintentar.';
       if(feedback)feedback.textContent=status.textContent;return;
     }
     data=d;
     root.dispatchEvent(new CustomEvent('auditloaded'));
     const prior=owner.value;
     owner.replaceChildren(new Option('Todos',''));
     for(const name of [...new Set(d.rows.map(r=>r.owner))].sort())owner.add(new Option(name,name));
     if(d.rows.some(r=>r.owner===prior))owner.value=prior;
     status.textContent=(payload?'Verificación guardada. ':'')+(d.archive?'Incluye el corte de Llamadas del 31/12/2026. Verifique la situación actual. ':d.complete?'Detalle conciliado. ':'Detalle individual incompleto. ')+(d.total===null?'Falta conciliar Reportes.':d.total+' descartes en Reportes.')+(!d.complete?' La carga automática completa requiere detalle por llamada.':'');
     render();
   }catch{if(id===seq)status.textContent='No se pudo verificar el resultado. Actualice antes de reintentar.'}
   finally{if(id===seq){saving=false;controls.forEach(x=>x.disabled=false)}}
 }
 owner.onchange=filter.onchange=render;
 line.onchange=month.onchange=get('.reload').onclick=()=>{owner.value=filter.value='';load()};
 load();
})();
</script>
</div>
