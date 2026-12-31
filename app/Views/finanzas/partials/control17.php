<div style="border-left:4px solid #00756d;padding:4px 14px;margin:16px 0">
<h3>Descartes por consultor · Todos los medios</h3>
<p>Incluye llamadas sin tarea. El filtro de portal y el de búsquedas por confirmar no restringen este control.</p>
<div aria-live="polite"></div>
<details><summary>Cómo verificar y corregir los descartes</summary>
<p>Justificados = descartes con causa documentada, evidencia y aprobación exigible ÷ descartes evaluables. Visitas sin revisión = solicitudes de visita descartadas sin revisión documentada de Supervisión ÷ solicitudes de visita descartadas. Las visitas sin gestión del portal son otro control.</p>
<p>Gris indica datos insuficientes o ausencia de casos. Los registros históricos sin causa se revisan aparte. La persona asignada en Llamadas puede diferir de quien decidió el descarte. Supervisión debe comprobar el motivo, el soporte y la revisión antes de cerrar. Si la solicitud sigue vigente, verificar autorización y duplicados antes de crear la tarea.</p></details>
<script>
(()=>{
 const root=document.currentScript.parentElement,box=root.querySelector('[aria-live]'),portal=root.closest('#kpi-descartes');
 const host=portal||root.closest('.follow21'),month=host.querySelector(portal?'[data-month]':'select');
 const op=portal?.querySelector('[data-op]'),year=portal?.querySelector('[data-year]');
 const el=(p,tag,text)=>{const node=document.createElement(tag);node.textContent=text;p.append(node);return node};
 const fmt=n=>n.toLocaleString('es-CO',{maximumFractionDigits:2});
 function draw(d,title){
   box.replaceChildren();
   el(box,'b',title+(d.partial?' · Mes parcial':'')+' · Justificados ≥ '+d.min+' % · Visitas descartadas sin revisión ≤ '+d.max+' %');
   const jump=el(box,'a','Auditar descartes en Supervisión');
   const y=portal?month.value.slice(0,4):'<?= (int)$year ?>',m=portal?month.value.slice(5):month.value;
   jump.href='?'+new URLSearchParams({view:'supervision',year:y,month:m,line:'arriendo',advisor:0,auditLine:op?.value||'<?= $line==='venta'?'venta':'arriendo' ?>'})+'#equipo';
   const tableOf=labels=>{
     const w=el(box,'div','');w.style.overflowX='auto';
     const table=el(w,'table',''),head=el(el(table,'thead',''),'tr','');
     labels.forEach(l=>el(head,'th',l));return el(table,'tbody','');
   };
   function metric(row,value,goal,min,empty){
     const cell=el(row,'td',empty?'Sin base':'Por verificar');
     cell.style.background='#eef2f6';cell.style.whiteSpace='normal';
     if(empty||!Number.isFinite(value))return;
     const gap=min?goal-value:value-goal;
     cell.textContent=fmt(value)+' % · '+(gap>0?'Incumple por '+fmt(gap)+' pp':'Cumple');
     cell.style.background=gap>0?'#ffe1de':'#dff5ec';
   }
   if(d.people.length&&d.total!==null){
     const body=tableOf(['Responsable','Descartes','Evaluables','Justificados','Visitas descartadas','Sin revisión','% sin revisión']);
     for(const p of d.people.filter(p=>p.discard>0).sort((a,b)=>b.discard-a.discard)){
       const row=el(body,'tr','');
       for(const val of [p.name,p.discard,p.validated??'—'])el(row,'td',val);
       metric(row,p.percent,d.min,true,p.validated===0);
       el(row,'td',p.visits??'—');el(row,'td',p.missing??'—');
       metric(row,p.visits&&Number.isInteger(p.missing)?100*p.missing/p.visits:null,d.max,false,p.visits===0);
     }
     el(box,'p',d.total+' descartes en Reportes · Si falta el desglose de visitas, comprobar el acta de revisión en Comercial.');
   }else el(box,'p',d.total===0?'Sin descartes · Sin base': 'Sin detalle mensual conciliado de Reportes. No se asigna cumplimiento.');
   if(d.audit.length){
     const n=d.audit.reduce((s,x)=>s+x.discard,0);
     el(box,'b','Auditoría histórica de Llamadas · '+n+' sin motivo explícito visible');
     el(box,'p','Corte del 31/12/2026. Estos casos forman parte del historial y no se suman a Reportes. Una solicitud de visita en las notas requiere verificar si Supervisión intervino.');
     const body=tableOf(['Responsable en Llamadas','Sin motivo visible','Solicitud de visita · Verificar revisión']);
     for(const p of d.audit){
       const r=el(body,'tr','');el(r,'td',p.name);el(r,'td',p.discard);
       el(r,'td',p.visits.join(', ')||'Sin indicio en notas').style.background=p.visits.length?'#fff0c2':'#eef2f6';
     }
   }
 }
 let last='',seq=0;
 async function load(force=false){
   if(!root.getClientRects().length)return;
   const [y,m]=portal?month.value.split('-'):['<?= (int)$year ?>',month.value];
   const line=op?.value||'<?= $line==='venta'?'venta':'arriendo' ?>',goalYear=year?.value||y;
   const q=new URLSearchParams({view:'markets',review17:1,line,year:y,month:m,goalYear}).toString();
   if(!force&&last===q)return;
   last=q;const id=++seq;
   box.textContent='Consultando descartes y revisiones…';
   try{
     const r=await fetch('?'+q,{cache:'no-store'});if(!r.ok)throw Error();
     const d=await r.json();
     if(id===seq)draw(d,(line==='venta'?'Ventas':'Arriendos')+' · '+String(m).padStart(2,'0')+'/'+y+' · Metas '+goalYear);
   }catch{if(id===seq){last='';box.textContent='No se pudo consultar el control de descartes. Vuelva a consultar.'}}
 }
 for(const input of [month,op,year])input?.addEventListener('change',()=>load());
 host.querySelector(portal?'[data-reload]':'button')?.addEventListener('click',()=>load(true));
 const observer=new ResizeObserver(()=>load());observer.observe(root);load();
})();
</script>
</div>
