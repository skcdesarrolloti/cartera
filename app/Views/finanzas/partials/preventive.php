<section id="preventive" hidden data-daily="preventive" style="padding:16px;border:1px solid #cadde8;border-radius:12px;margin:14px 0">
<h3>Auditoría preventiva · Tickets en tránsito</h3>
<p>Para intervenir hoy, consulte <a href="https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php?tab=seguimiento">Alertas de seguimiento de Comercial</a>. Allí se aplican los plazos por hora, incluidas las tareas de meses anteriores. Registre la gestión en la tarea original.</p>
<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center"><label>Operación <select class="operation"><option value="arriendo">Arriendos</option><option value="venta" <?= $sales?'selected':'' ?>>Ventas</option></select></label>
<label>Mes de creación <input type="month" min="2024-01" max="<?= $now21->format('Y-m') ?>" value="<?= min($now21->format('Y-m'),sprintf('%04d-%02d',$year,$m?:$last21)) ?>"></label>
<label>Consultor <select class="person"></select></label>
<label>Estado <select class="state"><option value="">Todos</option><option value="check">Revisar</option><option value="pause">En pausa</option><option value="reconcile">Conciliar</option><option value="ok">Al día</option><option value="unknown">Sin dato</option></select></label>
<button type="button" class="btn refresh">Consultar tickets</button></div>
<p role="status"></p>
<div style="overflow:auto;max-height:350px"><table><thead><tr><th>Tarea</th><th>Responsable actual</th><th>Etapa</th><th>Días / límite</th><th>Alerta horaria</th><th>Revisión</th><th>Apoyo</th></tr></thead><tbody></tbody></table></div>
<div class="support" hidden style="background:#eef7f7;padding:14px"></div>
<details><summary>¿Cómo intervenir sin duplicar contactos?</summary>
<p>Un atraso en días orienta la revisión. Confirme en Comercial la alerta por horas hábiles, la última conversación y la próxima cita. Una pausa, un cierre o un estudio aprobado requieren verificar la etapa antes de actuar. Las alertas internas por WhatsApp siguen la activación de Comercial.</p>
<p>Supervisión acuerda un único responsable. Si el cliente necesita otras opciones, la analista de Inteligencia de Mercados puede llamar con autorización y registrar el resultado en la misma tarea. El consultor confirma visita o próximo paso. Una notificación por sí sola no acredita conversación, visita o recuperación.</p></details>
<script>
(()=>{
 const root=document.currentScript.parentElement,q=s=>root.querySelector(s),op=q('.operation'),month=q('input'),person=q('.person'),state=q('.state'),body=q('tbody'),info=q('[role=status]'),box=q('.support');
 const labels={check:'🔴 Revisar',unknown:'⚪ Sin dato',reconcile:'🟠 Conciliar',pause:'⏸ En pausa',ok:'🟢 Al día'};
 const add=(p,t,v)=>{const n=document.createElement(t);n.textContent=v;p.append(n);return n};
 let serial=0,data;
 function show(r){
   box.replaceChildren();box.hidden=false;
   add(box,'strong','Tarea #'+r.ticket+' · '+r.name);
   add(box,'p',/estudio/i.test(r.stage)?'Confirme documentos, estado del estudio y entrega antes de solicitar otra visita.':'Verifique con el consultor la última respuesta. Si hay un bloqueo, asigne apoyo y acuerde la siguiente fecha.');
   const label=add(box,'label','');const check=add(label,'input','');check.type='checkbox';
   label.append(' Verifiqué la alerta, la vigencia, el permiso de WhatsApp y que no hay cita, pausa ni contacto duplicado.');
   const draft=add(box,'div','');draft.hidden=true;
   add(draft,'p','Borrador para el canal autorizado de Comercial · Sin envío automático desde esta pantalla.');
   const msg=add(draft,'textarea','');msg.readOnly=true;msg.rows=3;msg.style.width='100%';
   msg.value='Hola, te escribe el equipo de SuCasa. ¿Cómo va tu solicitud de '+(op.value==='venta'?'compra':'arriendo')+'? '+(/estudio/i.test(r.stage)?'¿Necesitas ayuda con algún documento o con la respuesta del estudio?':'¿Recibiste opciones adecuadas? Podemos ayudarte a coordinar una visita o revisar alternativas.')+' Si prefieres que no te contactemos, indícanoslo.';
   check.onchange=()=>draft.hidden=!check.checked;
   box.scrollIntoView({block:'nearest'});
 }
 function render(){
   body.replaceChildren();box.hidden=true;
   if(!data)return;
   const rows=data.rows.filter(r=>(!person.value||String(r.owner)===person.value)&&(!state.value||r.status===state.value));
   info.textContent=rows.length+' tareas visibles · '+rows.filter(r=>r.status==='check').length+' para revisar · Estado actual de las creadas en el mes. '+(data.partial?'Muestra limitada a 500. ':'')+'Cuando falta la alerta horaria, la revisión se orienta por días. Confirme en Comercial.';
   for(const r of rows){
     const tr=add(body,'tr',''),link=add(add(tr,'td',''),'a','#'+r.ticket);
     link.href='https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php?tab=abiertos&ticket_id='+r.ticket;
     for(const v of [r.name,r.stage,(r.days??'—')+' / '+(r.limit??'—'),['A tiempo','Por vencer','Vencida','En Supervisión'][r.level]??'Sin conexión',r.level===1&&r.status==='ok'?'🟡 Avisar':labels[r.status]])add(tr,'td',v);
     const td=add(tr,'td','');
     if(r.status==='check'&&r.owner!==<?= (int)$actor ?>&&r.owner>0){const b=add(td,'button','Preparar apoyo');b.type='button';b.onclick=()=>show(r)}
     else td.textContent=r.status==='pause'?'Respetar retoma':'Verificar en Comercial';
   }
 }
 async function load(){
   const key=++serial;data=null;render();person.replaceChildren(new Option('Todos',''));
   if(!month.value||!month.validity.valid){info.textContent='Seleccione un mes disponible.';return}
   info.textContent='Consultando tickets…';
   const [year,m]=month.value.split('-');
   try{
     const res=await fetch('?'+new URLSearchParams({view:'supervision',preventive:1,line:op.value,year,month:m}),{cache:'no-store'});
     if(!res.ok)throw Error();
     const result=await res.json();if(key!==serial)return;
     data=result;
     for(const [id,name] of new Map(data.rows.map(r=>[r.owner,r.name])))person.add(new Option(name,id));
     render();
   }catch{if(key===serial)info.textContent='Consulta no disponible. Revise Comercial o vuelva a intentar.'}
 }
 op.onchange=month.onchange=q('.refresh').onclick=load;person.onchange=state.onchange=render;
 root.addEventListener('showdaily',()=>load(),{once:true});
})();
</script>
</section>
