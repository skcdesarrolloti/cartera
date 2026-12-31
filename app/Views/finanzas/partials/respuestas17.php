<section <?= empty($supervision)?'id="auditorias17" data-panel="auditorias17"':'' ?> class="responses17" style="border:1px solid #c8dee7;border-radius:12px;padding:14px;margin:14px 0;background:white">
<h3><?= !empty($personalLine)?'Mis auditorías':'Auditorías de Consultores' ?> · Explicaciones y decisiones</h3>
<div class="rscore" aria-live="polite">Consultando auditorías…</div>
<button type="button" class="btn rrefresh">Actualizar explicaciones</button>
<label> Mostrar <select class="rstate"><option value="">Todas las auditorías</option><option value="request">Por explicar</option><option value="reply">Por decidir</option><option value="closed">Con decisión</option></select></label>
<div class="rlist"></div>
<details><summary>Cómo se calcula el indicador de calidad</summary>
<p>Por mes de recepción de la llamada. Calidad = favorables ÷ (favorables + fallas confirmadas) × 100. Se cuenta la última decisión por caso. Una auditoría sin conclusión o sin responsable verificado queda fuera de la calificación. Las contradicciones del cliente requieren investigación independiente.</p>
<p>Simulación del incentivo variable = 100 % menos el peso de 1.8.3 multiplicado por la proporción de fallas confirmadas. Si hay casos pendientes, la simulación queda en espera. El resultado es orientativo y no liquida pagos. Se conserva el historial al devolver un caso.</p>
</details>
<script>
(()=>{
 const root=document.currentScript.parentElement, parent=root.closest('#auditar17'), find=s=>root.querySelector(s);
 const list=find('.rlist'),score=find('.rscore'),filter=find('.rstate'),refresh=find('.rrefresh');
 const labels={request:'Por explicar',info:'En seguimiento',reply:'Por decidir',return:'Devuelta para aclaración',clear:'Favorable',fault:'Falla confirmada',unknown:'Sin conclusión'};
 const add=(p,t,s)=>{const e=document.createElement(t);e.textContent=s;p.append(e);return e};
 const pct=v=>v==null?'Sin base':v.toLocaleString('es-CO',{maximumFractionDigits:2})+' %';
 let serial=0,data=null,saving=false;
 function render(){
   list.replaceChildren();
   if(!data)return;
   for(const [key,events] of Object.entries(data.cases)){
     const row=events.at(-1),state=row.accion,assigned=Number(row.autor)>0;
     const awaiting=['request','return'].includes(state),closed=['clear','unknown','fault'].includes(state);
     if(filter.value&&!(filter.value==='closed'?closed:filter.value==='request'?awaiting:state===filter.value))continue;
     const item=add(list,'details','');
     const title=add(item,'summary',row.periodo+' · Llamada #'+row.llamada+(data.manager?' · '+(assigned?'Empleado #'+row.autor:'Autor por conciliar'):'')+' · '+events[0].nota+' · '+(assigned?labels[state]:'Sin asignar'));
     title.style.cssText='cursor:pointer;padding:10px;margin:6px 0;border-radius:6px;background:'+(!assigned?'#edf2f6':state==='fault'?'#ffded7':state==='clear'?'#d9f5ea':'#fff3d1');
     for(const h of events)add(item,'p',h.fecha+' · '+labels[h.accion]+(data.manager?' · #'+h.actor:'')+' · '+h.nota+(h.evidencia?' · Soporte '+h.evidencia:''));
     if(!assigned){add(item,'p','Falta id_autor_descarte en Comercial. No asignar por nombre o por recepción.');continue}
     if(data.manager)add(item,'p','Resultado de la revisión · '+(<?= json_encode(\App\Services\DiscardAudit17::RESULTS,JSON_UNESCAPED_UNICODE) ?>[row.resultado]||'Revisar historial'));
     const choices=data.manager?(state==='reply'?['clear','unknown','return',...(row.resultado==='overturned'?['fault']:[])]:closed?['return']:[]):awaiting?['reply']:[];
     if(!choices.length)continue;
     add(item,'p',data.manager?'Documente la decisión. Una falla exige investigación previa con descarte desvirtuado. El consultor verá la justificación.':'Explique qué gestionó, por qué descartó la solicitud y qué hizo para corregirla. Use solo referencias internas, sin datos del cliente.');
     const action=add(add(item,'label','Acción '),'select','');
     if(choices.length>1)action.add(new Option('Seleccione una decisión',''));
     for(const k of choices)action.add(new Option(k==='reply'?'Presentar explicación':k==='return'?'Solicitar aclaración':labels[k],k));
     const note=add(add(item,'label',data.manager?' Justificación ':' Explicación '),'textarea','');
     note.maxLength=800;note.rows=3;note.style.width='100%';
     const proof=add(add(item,'label','Referencia de soporte '),'input','');proof.maxLength=60;
     const save=add(item,'button',data.manager?'Registrar decisión':'Enviar explicación');save.type='button';save.className='btn';
     const feedback=add(item,'p','');feedback.setAttribute('role','status');
     save.onclick=()=>{
       if(!action.value||note.value.trim().length<15||proof.value.trim().length<3){feedback.textContent='Seleccione la acción, escriba al menos 15 caracteres y agregue el soporte.';return}
       load(new URLSearchParams({key,step:row.paso,action:action.value,note:note.value,proof:proof.value,csrf:data.token}),feedback);
     };
   }
   if(!list.children.length)add(list,'p','Sin auditorías vinculadas a esta selección. Se requiere autor identificado y registro de Supervisión para responder.');
 }
 async function load(payload=null,feedback=null){
   if(saving)return;
   const id=++serial;
   const [year,m]=parent?parent.querySelector('[type=month]').value.split('-'):['<?= (int)$year ?>','<?= (int)$m ?>'];
   const line=parent?parent.querySelector('.op').value:'<?= $sales?'venta':'arriendo' ?>';
   const params=new URLSearchParams({replies17:1,view:parent?'supervision':'month',line,year,month:m,advisor:parent?0:<?= (int)($selectedAdvisor??$id??0) ?>});
   saving=!!payload;
   refresh.disabled=filter.disabled=saving;
   if(parent&&saving)for(const field of parent.querySelectorAll('.op,[type=month],.reload'))field.disabled=true;
   if(!payload){data=null;list.replaceChildren();score.textContent='Consultando auditorías…'}
   else feedback.textContent='Guardando…';
   try{
     const res=await fetch('?'+params,{cache:'no-store',...(payload?{method:'POST',body:payload}:{})});
     const d=await res.json();
     if(id!==serial)return;
     if(!res.ok||!d.scores)throw Error(d.error||'Acceso no disponible.');
     data=d;
     score.replaceChildren();
     add(score,'b',(payload?'Registro guardado · ':'')+(line==='venta'?'Ventas':'Arriendos')+' · '+year+(Number(m)?' hasta mes '+Number(m):'')+(d.team?' · Equipo':''));
     for(const [period,s] of Object.entries(d.scores)){
       const p=add(score,'p',period+' · '+s.pending+' pendientes · '+s.clear+' favorables · '+s.fault+' fallas · '+s.unknown+' sin conclusión · Calidad '+pct(s.quality));
       if(!d.team)add(p,'strong',' · Incentivo simulado con peso '+s.weight+' % · '+(s.pending?'En espera':pct(s.factor)));
     }
     if(payload)filter.value='';
     render();
   }catch(e){if(id===serial)(feedback||score).textContent=e instanceof SyntaxError?'No se pudo obtener la auditoría. Actualice.':e.message}
   finally{if(parent&&payload)for(const field of parent.querySelectorAll('.op,[type=month],.reload'))field.disabled=false;saving=false;refresh.disabled=filter.disabled=false}
 }
 refresh.onclick=()=>load();filter.onchange=render;
 if(parent){
   parent.addEventListener('auditloaded',()=>load());
   for(const input of parent.querySelectorAll('.op,[type=month]'))input.addEventListener('change',()=>{serial++;data=null;list.replaceChildren();score.textContent='Actualizando período…'});
 }else {
   const show=()=>{
     if(<?= $sales?'true':'false' ?>)root.hidden=location.hash!=='#auditorias17';
     if(location.hash==='#auditorias17'&&!data)load();
   };
   window.addEventListener('hashchange',show);show();
 }
})();
</script>
</section>
