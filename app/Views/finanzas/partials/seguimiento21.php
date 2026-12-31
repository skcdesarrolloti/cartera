<?php
$now21=new DateTimeImmutable('now',new DateTimeZone('America/Bogota'));
$last21=$year==(int)$now21->format('Y')?(int)$now21->format('n'):12;
$super21=!empty($supervision);
?>
<div class="follow21" style="border:1px solid #cadde8;padding:14px;border-radius:9px;margin:12px 0">
<h3>2.1.5 · Solicitudes pendientes de confirmación · <?= $super21?'Alertas de Supervisión':'Gestión por consultor' ?></h3>
<?php if($year>(int)$now21->format('Y')||$year<2025): ?>
<p>Sin período consultable para este año.</p>
<?php else: ?>
<label>Mes de seguimiento · <?= (int)$year ?>
<select><?php for($i21=1;$i21<=$last21;$i21++): ?>
<option value="<?= $i21 ?>" <?= $i21===($m?:$last21)?'selected':'' ?>><?= $h($months[$i21]??(string)$i21) ?></option>
<?php endfor ?></select></label>
<button type="button" class="btn">Actualizar seguimiento</button>
<?php foreach($super21?['arriendo','venta']:[$line] as $op21): ?>
<div data-op="<?= $op21 ?>"><h4><?= $op21==='venta'?'Ventas':'Arriendos' ?></h4><div aria-live="polite"></div></div>
<?php endforeach ?>
<details><summary>Cómo interpretar y gestionar las alertas</summary>
<p>Se cuentan todas las búsquedas por confirmar del 2.3 en el mes elegido, incluidas las de perfil parcial. Cada búsqueda se asigna al responsable de su última tarea del mes. La gestión exige un intento humano o llamada saliente con hora real en esa tarea, desde su creación y dentro del mes. No acredita que el cliente haya respondido ni que el intento sea posterior al cambio de estado.</p>
<p>Gestión mensual = solicitudes con evidencia ÷ solicitudes por confirmar × 100. La meta y el umbral amarillo provienen del 1.8. Sin trazabilidad completa se deja la evaluación pendiente. Los estados pueden cambiar al actualizar Comercial.</p>
<p>Supervisión debe revisar las tareas sin intento, asignar las que no tienen responsable y comprobar las que carecen de trazabilidad. El consultor debe conversar con el cliente, confirmar el presupuesto y registrar el resultado en Comercial. Si no responde, documentar el intento y acordar el siguiente seguimiento.</p></details>
<script>
(()=>{
 const root=document.currentScript.parentElement, month=root.querySelector('select'), year=<?= (int)$year ?>;
 const element=(p,tag,text)=>{const e=document.createElement(tag);e.textContent=text;p.append(e);return e};
 const pct=n=>n.toLocaleString('es-CO',{maximumFractionDigits:1})+' %';
 function render(box,data){
   const {groups,goal,amber,cut,open}=data;
   box.replaceChildren();
   const count=tasks=>({total:tasks.length,done:tasks.filter(t=>t.contact).length,
     missing:tasks.filter(t=>t.contact==='').length,unknown:tasks.filter(t=>t.contact===null).length});
   const all=count(groups.flatMap(g=>g.tasks));
   element(box,'p',month.selectedOptions[0].text+' '+year+' · Meta mensual ≥ '+goal+' % · '+(open?'Provisional':'Consultado')+' · '+cut+' Bogotá');
   if(!all.total){element(box,'p','Sin solicitudes por confirmar · Sin base para evaluar.');return}
   const alert=element(box,'p',all.done+' de '+all.total+' con gestión · '+all.missing+' sin intento registrado · '+all.unknown+' por verificar');
   alert.style.cssText='padding:10px;font-weight:bold;background:'+(all.missing?'#ffebe8':all.unknown?'#fff3cd':'#ddf5ee');
   const wrap=element(box,'div','');wrap.style.overflowX='auto';
   const table=element(wrap,'table',''),header=element(element(table,'thead',''),'tr','');
   for(const s of ['Consultor y tareas','Por confirmar','Perfil parcial','Con gestión','Sin intento','Verificar','Cumplimiento','Faltan para meta'])element(header,'th',s);
   const body=element(table,'tbody','');
   for(const g of groups)Object.assign(g,count(g.tasks));
   groups.sort((a,b)=>b.missing-a.missing||b.unknown-a.unknown);
   for(const g of groups){
     const row=element(body,'tr',''),details=element(element(row,'td',''),'details','');
     element(details,'summary',g.name+' · Ver tareas');
     for(const t of g.tasks)element(details,'p','#'+t.id+' · '+t.date+(t.partial?' · Parcial':'')+' · '+(t.contact===null?'Verificar historial':t.contact?'Intento '+t.contact:'Gestionar contacto'));
     for(const n of [g.total,g.tasks.filter(t=>t.partial).length,g.done,g.missing,g.unknown])element(row,'td',n);
     const value=g.done*100/g.total;
     const cell=element(row,'td',g.unknown?'Sin evaluar':pct(value)+(value>=goal?' · Cumple':value>=goal*amber/100?' · Atención':' · Intervenir'));
     cell.style.backgroundColor=g.unknown?'#edf2f6':value>=goal?'#ddf5ee':value>=goal*amber/100?'#fff3cd':'#ffebe8';
     element(row,'td',g.unknown?'—':Math.max(0,Math.ceil(g.total*goal/100)-g.done));
   }
 }
 let version=0;
 function load(){
   const run=++version;
   root.querySelectorAll('[data-op]').forEach(async panel=>{
     const box=panel.lastElementChild;
     box.textContent='Consultando tareas y eventos…';
     const q=new URLSearchParams({view:'<?= $super21?'supervision':'markets' ?>',year,month:month.value,line:panel.dataset.op,follow21:1});
     try{
       const res=await fetch('?'+q,{cache:'no-store'});
       if(!res.ok)throw Error();
       const data=await res.json();
       if(run===version)render(box,data);
     }catch{if(run===version)box.textContent='Sin evaluación. No fue posible verificar las tareas. Actualice el seguimiento.'}
   });
 }
 month.onchange=load;root.querySelector('button').onclick=load;
 <?php if($super21): ?>
 load();
 const timer=setInterval(()=>{if(!root.isConnected)clearInterval(timer);else if(!document.hidden&&root.getClientRects().length)load()},900000);
 <?php else: ?>
 const panel=root.closest('[data-part]');
 const observer=new MutationObserver(()=>{if(!panel.hidden&&!version)load()});
 observer.observe(panel,{attributes:true,attributeFilter:['hidden']});
 if(!panel.hidden)load();
 <?php endif ?>
})();
</script>
<?php endif ?>
</div>
