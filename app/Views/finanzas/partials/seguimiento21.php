<?php
$now21=new DateTimeImmutable('now',new DateTimeZone('America/Bogota'));
$last21=$year==(int)$now21->format('Y')?(int)$now21->format('n'):12;
$super21=!empty($supervision);
?>
<?php if($super21)require __DIR__.'/preventive.php'; ?>
<?php if($super21)require __DIR__.'/auditar17.php'; ?>
<div <?= $super21?'id="presupuestos-supervision" data-daily="presupuestos-supervision" hidden':'' ?> class="follow21" style="border:1px solid #cadde8;padding:14px;border-radius:9px;margin:12px 0">
<h3>2.1.5 · Contacto y confirmación de presupuesto · <?= $super21?'Alertas de Supervisión':'Gestión por consultor' ?></h3>
<?php if($year>(int)$now21->format('Y')||$year<2025): ?>
<p>Sin período consultable para este año.</p>
<?php else: ?>
<label>Mes de seguimiento · <?= (int)$year ?>
<select><?php for($i21=1;$i21<=$last21;$i21++): ?>
<option value="<?= $i21 ?>" <?= $i21===($m?:$last21)?'selected':'' ?>><?= $h($months[$i21]??(string)$i21) ?></option>
<?php endfor ?></select></label>
<label>Solicitudes <select class="scope21"><option value="pending">Pendientes de confirmación</option><option value="all">Todas las búsquedas del mes</option></select></label>
<button type="button" class="btn">Actualizar seguimiento</button>
<?php foreach([$line] as $op21): ?>
<div data-op="<?= $op21 ?>"><h4><?= $op21==='venta'?'Ventas':'Arriendos' ?></h4><div aria-live="polite"></div></div>
<?php endforeach ?>
<details><summary>Cómo interpretar y gestionar las alertas</summary>
<p>La vista inicial conserva las solicitudes por confirmar del 2.3. Use «Todas las búsquedas del mes» para incluir las que ya avanzaron. Cada búsqueda se asigna al responsable de su última tarea válida del mes. Los estados se actualizan con Comercial.</p>
<p><b>1. Intento.</b> Búsquedas con intento humano o llamada saliente sobre las seleccionadas. Se exige hora real desde la creación de la tarea y dentro del mes. El 100 % del 1.8 se evalúa sobre las pendientes. En la vista completa el intento es informativo.</p>
<p><b>2. Conversación.</b> Búsquedas con respuesta efectiva documentada desde el intento, sobre búsquedas con intento. Un envío automático, una cotización y una cita no acreditan conversación. Una respuesta entrante sin intento vinculado se muestra en el detalle, fuera de esta conversión.</p>
<p><b>3. Presupuesto.</b> Conversaciones con respuesta afirmativa, máximo válido en COP y registro conciliado en Comercial, sobre conversaciones efectivas. En arriendos se exige indicar si el canon incluye administración. Una nota o el precio del anuncio no sustituyen la declaración del cliente. Se muestra el dato vigente de la tarea, sin atribuir su registro al consultor ni asumir que se confirmó durante la llamada.</p>
<p>Los porcentajes se calculan por solicitudes únicas. Las etapas con trazabilidad pendiente quedan sin calificar. Las metas piloto de conversación y presupuesto se revisan sobre el conjunto mensual. En la vista de pendientes son referencias para gestión.</p>
<p>Supervisión debe revisar las tareas sin intento, asignar las que no tienen responsable y comprobar las que carecen de trazabilidad. El consultor debe conversar con el cliente, confirmar el presupuesto y registrar el resultado en Comercial. Si no responde, documentar el intento y acordar el siguiente seguimiento.</p></details>
<script>
(()=>{
 const root=document.currentScript.parentElement, month=root.querySelector('select'), year=<?= (int)$year ?>;
 const element=(p,tag,text)=>{const e=document.createElement(tag);e.textContent=text;p.append(e);return e};
 const pct=n=>n.toLocaleString('es-CO',{maximumFractionDigits:1})+' %';
 const scope=root.querySelector('.scope21'), cache=new Map();
 function render(box,data){
   const {groups,goals,amber,cut,open}=data, pending=scope.value==='pending';
   box.replaceChildren();
   const stats=tasks=>{
     const attempts=tasks.filter(t=>t.contact), talks=attempts.filter(t=>t.talk);
     const u=tasks.filter(t=>t.contact===null).length, v=attempts.filter(t=>t.talk===null).length;
     return [[attempts.length,tasks.length,u],[talks.length,attempts.length,v],
       [talks.filter(t=>t.budget==='yes').length,talks.length,talks.filter(t=>t.budget==='unknown').length]];
   };
   const rows=groups.map(g=>({...g,tasks:g.tasks.filter(t=>!pending||t.pending)})).filter(g=>g.tasks.length);
   const all=rows.flatMap(g=>g.tasks), totals=stats(all);
   element(box,'p',month.selectedOptions[0].text+' '+year+' · '+(open?'Provisional':'Consultado')+' · '+cut+' Bogotá');
   if(!all.length){element(box,'p','Sin solicitudes en esta selección · Sin base para evaluar.');return}
   const checkSource=groups.some(g=>g.tasks.some(t=>t.contact))&&!groups.some(g=>g.tasks.some(t=>t.contact&&t.talk));
   const missing=all.filter(t=>t.contact==='').length, waiting=all.filter(t=>t.contact&&t.talk==='').length;
   const alert=element(box,'p',all.length+' búsquedas · '+missing+' sin intento registrado · '+waiting+' intentos sin respuesta efectiva registrada · '+all.filter(t=>t.direct).length+' con monto directo · '+all.filter(t=>t.budget==='yes').length+' con presupuesto conciliado en la ficha');
   alert.style.cssText='padding:10px;font-weight:bold;background:'+(missing?'#ffebe8':waiting||totals.some(a=>a[2])?'#fff3cd':'#ddf5ee');
   if(checkSource)element(box,'p','Revisar con Ingeniería y Supervisión. No hay respuestas efectivas posteriores al intento acreditadas en toda la línea del mes. Se suspende la calificación de conversaciones hasta validar la cobertura de Reportes. Los montos de las fichas se muestran aparte.');
   const wrap=element(box,'div','');wrap.style.overflowX='auto';
   const table=element(wrap,'table',''),header=element(element(table,'thead',''),'tr','');
   const titles=['Intento','Conversación efectiva','Presupuesto confirmado'];
   for(const s of ['Consultor y tareas','Perfil parcial','Montos directos',...titles.map((s,i)=>s+' · '+goals[i]+' %')])element(header,'th',s);
   const body=element(table,'tbody','');
   function cells(row,tasks){
     element(row,'td',tasks.filter(t=>t.partial).length);
     element(row,'td',tasks.filter(t=>t.direct).length);
     const values=stats(tasks);values.forEach(([n,base,unknown],i)=>{
       const goal=goals[i], val=100*n/base, evaluate=pending===(i===0)&&!values.slice(0,i).some(a=>a[2]);
       const verify=i===1&&checkSource;
       const tag=!base?'Sin base':verify?'Verificar fuente':unknown?unknown+' por verificar':!evaluate?'Referencia':val>=goal?'Cumple':(val>=goal*amber/100?'Atención':'Intervenir')+' · Faltan '+(Math.ceil(base*goal/100)-n);
       const cell=element(row,'td',!base?'Sin base':n+' de '+base+(unknown||verify?'':' · '+pct(val)));
       cell.style.whiteSpace='normal';
       if(base)element(cell,'div',tag);
       cell.style.backgroundColor=!base||verify||unknown||!evaluate?'#edf2f6':val>=goal?'#ddf5ee':val>=goal*amber/100?'#fff3cd':'#ffebe8';
     });
   }
   const total=element(body,'tr','');element(total,'th','Equipo');cells(total,all);
   const gaps=g=>g.tasks.filter(t=>!t.contact).length;
   rows.sort((a,b)=>gaps(b)-gaps(a));
   for(const g of rows){
     const row=element(body,'tr',''),details=element(element(row,'td',''),'details','');
     details.style.cssText='white-space:normal;max-width:360px';
     element(details,'summary',g.name+' · Ver tareas');
     for(const t of g.tasks){
       const budget={yes:'Presupuesto conciliado',no:'Cliente sin presupuesto definido',invalid:'Corregir registro',unknown:t.direct?'Monto por verificar':'Presupuesto sin trazabilidad'}[t.budget];
       element(details,'p','#'+t.id+' · '+t.date+(t.partial?' · Parcial':'')+' · '+(t.contact===null?'Verificar historial':t.contact?'Intento '+t.contact:'Gestionar contacto')+' · '+(t.talk===null?'Verificar respuesta':t.talk?'Respuesta '+t.talk:'Sin respuesta efectiva registrada')+' · '+budget);
     }
     cells(row,g.tasks);
   }
 }
 scope.onchange=()=>cache.forEach((data,box)=>render(box,data));
 let version=0;
 function load(){
   const run=++version;cache.clear();
   root.querySelectorAll('[data-op]').forEach(async panel=>{
     const box=panel.lastElementChild;
     box.textContent='Consultando tareas y eventos…';
     const q=new URLSearchParams({view:'<?= $super21?'supervision':'markets' ?>',year,month:month.value,line:panel.dataset.op,follow21:1});
     try{
       const res=await fetch('?'+q,{cache:'no-store'});
       if(!res.ok)throw Error();
       const data=await res.json();
       if(run===version){cache.set(box,data);render(box,data)}
     }catch{if(run===version)box.textContent='Sin evaluación. No fue posible verificar las tareas. Actualice el seguimiento.'}
   });
 }
 month.onchange=load;root.querySelector('button').onclick=load;
 <?php if($super21): ?>
 root.addEventListener('showdaily',()=>load(),{once:true});
 const timer=setInterval(()=>{if(!root.isConnected)clearInterval(timer);else if(!document.hidden&&root.getClientRects().length)load()},900000);
 <?php else: ?>
 const panel=root.closest('[data-part]');
 const observer=new MutationObserver(()=>{if(!panel.hidden&&!version)load()});
 observer.observe(panel,{attributes:true,attributeFilter:['hidden']});
 if(!panel.hidden)load();
 <?php endif ?>
})();
</script>
<?php if(!$super21)require __DIR__.'/control17.php'; ?>
<?php endif ?>
</div>
