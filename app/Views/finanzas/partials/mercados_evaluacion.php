<?php
$nowPortal=(new DateTimeImmutable('now',new DateTimeZone('America/Bogota')))->format('Y-m');
$endPortal=min($nowPortal,sprintf('%04d-12',$year));
$auditPortal=json_decode(file_get_contents(dirname(__DIR__,3).'/Data/portales-2026-12-30.json'),true,512,JSON_THROW_ON_ERROR);
?>
<div id="portal-review">
<style>
#portal-review form,#portal-review .pr-inputs{display:flex;flex-wrap:wrap;align-items:end;gap:10px}
#portal-review label{display:grid;gap:4px}
#portal-review td,#portal-review th{white-space:nowrap;text-align:right;padding:9px}
#portal-review td:first-child,#portal-review th:first-child{text-align:left}
#portal-review details{margin:14px 0}#portal-review summary{cursor:pointer;color:#00645f;font-weight:bold}
#portal-review .pr-good{color:#00665c}#portal-review .pr-bad{color:#9c3909}
#portal-review input[type=number]{width:150px}
</style>
<h3>¿Qué portal convierte mejor y dónde debemos intervenir?</h3>
<p>Compare meses de un mismo año por operación. El rango de este informe es independiente del encabezado. El mes en curso es parcial.</p>
<?php require __DIR__.'/mercados_descartes.php'; ?>
<form>
<label>Desde<input required type="month" min="2024-01" max="<?= $nowPortal ?>" value="<?= substr($endPortal,0,4) ?>-01"></label>
<label>Hasta<input required type="month" min="2024-01" max="<?= $nowPortal ?>" value="<?= $endPortal ?>"></label>
<label>Comparar con<select><option value="year">Mismos meses del año anterior</option><option value="prev">Período anterior de igual duración</option></select></label>
<button class="btn" type="submit">Comparar en línea</button>
<button type="button" class="btn" id="pr-audit">Corte 2026 vs. 2025</button>
</form>
<p role="status"></p>
<div class="pr-results"></div>
<details><summary>Qué corregir y cómo medirlo cada mes</summary>
<p><b>Finca Raíz.</b> Validar los anuncios sin cupo y retirar de la pauta los que ya no estén disponibles. Comercial debe revisar las solicitudes explícitas de visita sin tarea. Contrastar visitas y entregas por búsqueda.</p>
<p><b>Ciencuadras.</b> Revisar fotos rechazadas, duplicados y precios inconsistentes. Solicitar el valor del contrato. Comparar solicitudes y cierre con el mismo mes del año anterior.</p>
<p><b>Proppit.</b> Revisar por consultor los descartes, los duplicados y la respuesta dada. Comprobar la venta propia y su contribución. Evaluar si aumenta el porcentaje con visita al mejorar el registro.</p>
<p><b>Meta de seguimiento.</b> Seleccionar un mes cerrado frente al anterior. Revisar que bajen los descartes sin perder visitas ni negocios. Comparar también con el año anterior para comprobar estacionalidad. Solicitar a Sistemas la conciliación por ID de llamada, búsqueda, tarea, visita y cierre.</p>
</details>
<details><summary>Cómo interpretar las diferencias y verificar la mejora</summary>
<p>Llamadas cuenta solicitudes por medio y motivo, incluso repetidas. Descarte = solicitudes menos las que merecían tarea. Pendientes = merecían tarea menos tareas creadas. Verifique el motivo de cada descarte en Comercial. Si falta la clasificación, se muestra —.</p>
<p>Reportes atribuye cada búsqueda a su primer origen. Conversión = negocios registrados ÷ búsquedas. Las cohortes recientes aún pueden cerrar. Valide ventas propias y anulaciones. Las visitas provienen del detalle de tareas y pueden tener otra base. Una visita registrada requiere verificar asistencia. Una solicitud puede generar varias tareas o compartir una búsqueda.</p>
<p>El cambio se expresa en puntos porcentuales frente al período de referencia. Menor descarte es una señal favorable solo si se mantiene la calidad. Revise también visitas y cierres. Con pocos negocios, amplíe el rango antes de decidir.</p>
</details>
</div>
<script>
(()=>{
const root=document.getElementById('portal-review'), form=root.querySelector('form'), result=root.querySelector('.pr-results'), status=root.querySelector(':scope > [role=status]');
const limits=<?= json_encode($portalLimits??[]) ?>,defaultRate=<?= json_encode(\App\Services\DiscardGoals::get([],$line)['rate']) ?>;
const audit=<?= json_encode($auditPortal[$line],JSON_THROW_ON_ERROR) ?>;
const [start,end,mode,button]=form.elements, line=<?= json_encode($line) ?>, names=['Finca Raíz','Ciencuadras','Proppit'];
const fmt=new Intl.NumberFormat('es-CO',{maximumFractionDigits:2}), ok=x=>typeof x==='number'&&Number.isFinite(x), num=x=>ok(x)?fmt.format(x):'—',ratio=(a,b)=>ok(a)&&b>0?100*a/b:null,pct=x=>ok(x)?num(x)+' %':'—';
const table=(head,rows)=>'<div class="scroll"><table><thead><tr>'+head.map(x=>'<th>'+x+'</th>').join('')+'</tr></thead><tbody>'+rows.map(r=>'<tr>'+r.map(x=>'<td>'+x+'</td>').join('')+'</tr>').join('')+'</tbody></table></div>';
const delta=(a,b,dir)=>!ok(a)||!ok(b)?'—':Math.abs(a-b)<.005?'Sin cambio':'<b class="'+((a-b)*dir>0?'pr-good':'pr-bad')+'">'+(a>b?'↑ +':'↓ ')+num(a-b)+' pp</b>';
function shift(d,k){const x=new Date(d+'-01T00:00:00Z');x.setUTCMonth(x.getUTCMonth()-k);return x.toISOString().slice(0,7)}
async function read(pair,part){
 const q=new URLSearchParams({view:'markets',line,portalReview:part,startMonth:pair[0],endMonth:pair[1]});
 try{const r=await fetch('?'+q,{cache:'no-store'});if(r.ok){const a=await r.json();if(Array.isArray(a))return a}}catch{}
 return [];
}
function visitsTable(log){
 return table(['Portal','Corte','Búsquedas en tareas','Con visita','% con visita','Visitas totales','Origen según tarea'],log);
}
function draw(data,ranges,visits,offline=false){
 const checks=[];
 let html='<h3>Solicitudes y seguimiento</h3>', calls=[],sales=[],log=[],actions=[];
 const rate=r=>ratio(r.discard,r.calls), conversion=r=>ratio(r.wins,r.searches);
 names.forEach((n,i)=>{
 const prev=data[1]?.[i]||{},r=data[0]?.[i]||{};
 ranges.forEach((pair,j)=>{
 const t=data[j]?.[i]||{},label=j?'Base':'Actual',v=visits?.[j]?.[i];
 const snap=audit[pair.join('/')]?.[i];
 if(!offline&&snap)checks.push([n,label,num(snap[0]),num(t.calls),num(snap[1]),num(t.tasks),num(snap[0]-snap[1]),num(t.discard),snap[0]===t.calls&&snap[1]===t.tasks&&snap[0]-snap[1]===t.discard?'Coincide':'Conciliar']);
 calls.push([n,label,num(t.calls),num(t.tasks),num(t.pending),num(t.discard),pct(rate(t)),j?'':delta(rate(t),rate(prev),-1)]);
 sales.push([n,label,num(t.searches),num(t.wins),pct(conversion(t)),j?'':delta(conversion(t),conversion(prev),1),num(t.cost),num(t.wins>0&&ok(t.cost)?t.cost/t.wins:null)]);
 log.push([n,label,num(v?.searches),num(v?.visited),pct(ratio(v?.visited,v?.searches)),num(v?.events),num(v?.fallback)]);
 });
 let todo=[];
 if(r.pending>0)todo.push('Asignar las solicitudes pendientes.');
 if(!ok(rate(r)))todo.push('Conciliar el estado de las llamadas.');
 else if(rate(r)>(rate(prev)??100)||rate(r)>(limits[ranges[0][0].slice(0,4)]?.[i]??defaultRate))todo.push('Auditar descartes, primero las peticiones de visita y los contactos repetidos.');
 if(ok(r.calls)&&ok(prev.calls)&&r.calls<prev.calls)todo.push('Revisar cupos, fotos, rechazos y anuncios vencidos por barrio.');
 if(r.wins===0&&r.searches>0)todo.push('Conciliar cierres y revisar las búsquedas sin visita.');
 else if(conversion(r)!==null&&conversion(r)<conversion(prev))todo.push('Revisar el paso de visita a negocio antes de ampliar la pauta.');
 if(!ok(r.cost))todo.push('Conciliar el costo de la línea.');
 actions.push('<li><b>'+n+'</b> · '+(todo.join(' ')||'Mantener el seguimiento mensual y comprobar el margen.')+'</li>');
 });
 html+=table(['Portal','Corte','Solicitudes','Con tarea','Pendientes','Descartadas','% descarte','Cambio'],calls);
 if(checks.length)html+='<details open><summary>Conciliar con Llamadas · corte del 30/12/2026</summary><p>Panel = Dashboard Comercial consultado en esa fecha. API = consulta actual. Revisar cambios de estado, filtros y registros por identificador antes de atribuir diferencias a gestión.</p>'+table(['Portal','Corte','Panel','API','Tareas panel','Tareas API','Desc. panel','Desc. API','Control'],checks)+'</details>';
 html+='<h3>Primer contacto y negocios</h3>'+table(['Portal','Corte','Búsquedas',line==='venta'?'Ventas':'Entregas','Conversión','Cambio','Costo asignado COP','COP / negocio'],sales);
 html+='<p>— indica información pendiente o cálculo sin base. Los costos solo aparecen con distribución por operación. El pago al proveedor y el margen requieren conciliación.</p>';
 html+='<h3>Visitas registradas en tareas</h3><div class="pr-visits">'+(visits?visitsTable(log):'<p>Consultando el detalle de visitas. Puede tardar unos minutos…</p>')+'</div><small>Origen según tarea indica búsquedas sin primer medio único que usan el canal de la tarea. Un cero puede reflejar falta de registro. El detalle puede diferir del primer origen.</small>';
 html+='<h3>Acciones sugeridas</h3><p>Comercial revisa descartes si aumentan o superan la meta del portal para el año del rango (o la propuesta inicial). Mercadeo valida publicaciones y Financiera los costos.</p><ul>'+actions.join('')+'</ul>';
 html+='<details><summary>Evaluar rentabilidad del período actual en COP</summary><p>Simulación temporal. Ingrese el costo asignado a esta operación y la contribución total de sus negocios después de los demás costos. Evite cargar el plan completo a ambas líneas. El retorno divide el resultado después de pauta entre el costo asignado.</p>'+names.map((n,i)=>'<p><b>'+n+'</b></p><div class="pr-inputs"><label>Costo del portal<input type="number" min="0" value="'+(ok(data[0]?.[i]?.cost)?data[0][i].cost:'')+'"></label><label>Contribución total<input type="number"></label><output>Faltan importes</output></div>').join('')+'</details>';
 result.innerHTML=html;
}
result.addEventListener('input',e=>{
 const row=e.target.closest('.pr-inputs');if(!row)return;
 const [c,m]=Array.from(row.querySelectorAll('input'),x=>x.valueAsNumber);
 row.querySelector('output').textContent=ok(c)&&c>=0&&ok(m)?'Resultado $ '+num(m-c)+' · Retorno '+pct(ratio(m-c,c)):'Faltan importes válidos';
});
let version=0;
async function run(e){
 const request=++version;button.disabled=false;
 e?.preventDefault();
 const a=start.value,b=end.value;result.innerHTML="";
 if(!a||!b||a>b||a.slice(0,4)!==b.slice(0,4)){status.textContent='Elija meses en orden dentro del mismo año.';return}
 const k=mode.value==='year'?12:Number(b.slice(5))-Number(a.slice(5))+1;
 const ranges=[[a,b],[shift(a,k),shift(b,k)]];
 if(ranges[1][0]<'2024-01'||ranges[1][0].slice(0,4)!==ranges[1][1].slice(0,4))ranges.pop();
 const caption='Actual '+a+' a '+b+(ranges[1]?' · Base '+ranges[1].join(' a '):' · Base fuera de cobertura o cruza años');
 const saved=ranges.map(p=>audit[p.join('/')]);
 if(!e&&saved.every(rows=>rows?.every(r=>r.length===8))){
   status.textContent=caption+' · Corte guardado del 30/12/2026. Pulse Comparar en línea para consultar la API. Los descartes del corte corresponden a solicitudes sin tarea y sin pendientes.';
   draw(saved.map(rows=>rows.map(([calls,tasks,searches,wins])=>({calls,tasks,pending:0,discard:calls-tasks,searches,wins}))),ranges,
     saved.map(rows=>rows.map(r=>({searches:r[4],visited:r[5],events:r[6],fallback:r[7]}))),true);
   return;
 }
 loading('Comparando resultados de portales…');
 status.textContent=caption+' · Consultando…';
 button.disabled=true;
 const data=[];
 for(const p of ranges){
   data.push(await read(p,'results'));
   if(request!==version)return;
 }
 button.disabled=false;
 draw(data,ranges,null);
 status.textContent=caption+' · API de Reportes'+(data.some(rows=>rows.length!==3||rows.some(t=>!ok(t.calls)||!ok(t.searches)))?' · Datos parciales. Repita la consulta o revise otro rango.':'');
 loading('Consultando visitas de los dos períodos…');
 const visits=await Promise.all(ranges.map(p=>read(p,'visits')));
 if(request!==version)return;
 loading();
 const rows=[];
 names.forEach((name,i)=>ranges.forEach((p,j)=>{
   const v=visits[j]?.[i];
   rows.push([name,j?'Base':'Actual',num(v?.searches),num(v?.visited),pct(ratio(v?.visited,v?.searches)),num(v?.events),num(v?.fallback)]);
 }));
 result.querySelector('.pr-visits').innerHTML=visitsTable(rows);
}
function loading(text){document.dispatchEvent(new CustomEvent('market-loading',{detail:{id:'portales',text}}))}
form.addEventListener('change',()=>{loading();version++;button.disabled=false;result.innerHTML='';status.textContent='Pulse Comparar en línea para aplicar los filtros.'});
root.querySelector('#pr-audit').onclick=()=>{loading();start.value='2026-01';end.value='2026-12';mode.value='year';run()};
form.addEventListener('submit',run);run();
})();
</script>
