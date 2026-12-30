<?php
$nowPortal=(new DateTimeImmutable('now',new DateTimeZone('America/Bogota')))->format('Y-m');
$endPortal=min($nowPortal,sprintf('%04d-12',$year));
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
<form>
<label>Desde<input required type="month" min="2024-01" max="<?= $nowPortal ?>" value="<?= substr($endPortal,0,4) ?>-01"></label>
<label>Hasta<input required type="month" min="2024-01" max="<?= $nowPortal ?>" value="<?= $endPortal ?>"></label>
<label>Comparar con<select><option value="year">Mismos meses del año anterior</option><option value="prev">Período anterior de igual duración</option></select></label>
<button class="btn" type="submit">Comparar</button>
</form>
<p role="status"></p>
<div class="pr-results"></div>
<details><summary>Cómo interpretar las diferencias y verificar la mejora</summary>
<p>Llamadas cuenta solicitudes por medio y motivo, incluso repetidas. Descarte = solicitudes menos las que merecían tarea. Pendientes = merecían tarea menos tareas creadas. Verifique el motivo de cada descarte en Comercial. Si falta la clasificación, se muestra —.</p>
<p>Reportes atribuye cada búsqueda a su primer origen. Conversión = negocios registrados ÷ búsquedas. Las cohortes recientes aún pueden cerrar. Valide ventas propias y anulaciones. Las visitas provienen del detalle de tareas y pueden tener otra base. Una visita registrada requiere verificar asistencia. Una solicitud puede generar varias tareas o compartir una búsqueda.</p>
<p>El cambio se expresa en puntos porcentuales frente al período de referencia. Menor descarte es una señal favorable solo si se mantiene la calidad. Revise también visitas y cierres. Con pocos negocios, amplíe el rango antes de decidir.</p>
</details>
</div>
<script>
(()=>{
const root=document.getElementById('portal-review'), form=root.querySelector('form'), result=root.querySelector('.pr-results'), status=root.querySelector('[role=status]');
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
function draw(data,ranges,visits){
 let html='<h3>Solicitudes y seguimiento</h3>', calls=[],sales=[],log=[],actions=[];
 const rate=r=>ratio(r.discard,r.calls), conversion=r=>ratio(r.wins,r.searches);
 names.forEach((n,i)=>{
 const prev=data[1]?.[i]||{},r=data[0]?.[i]||{};
 ranges.forEach((pair,j)=>{
 const t=data[j]?.[i]||{},label=j?'Base':'Actual',v=visits?.[j]?.[i];
 calls.push([n,label,num(t.calls),num(t.tasks),num(t.pending),num(t.discard),pct(rate(t)),j?'':delta(rate(t),rate(prev),-1)]);
 sales.push([n,label,num(t.searches),num(t.wins),pct(conversion(t)),j?'':delta(conversion(t),conversion(prev),1),num(t.cost),num(t.wins>0&&ok(t.cost)?t.cost/t.wins:null)]);
 log.push([n,label,num(v?.searches),num(v?.visited),num(v?.events),num(v?.fallback)]);
 });
 let todo=[];
 if(r.pending>0)todo.push('Asignar las solicitudes pendientes.');
 if(!ok(rate(r)))todo.push('Conciliar el estado de las llamadas.');
 else if(rate(r)>=(rate(prev)??100)||rate(r)>70)todo.push('Auditar descartes, primero las peticiones de visita y los contactos repetidos.');
 if(r.calls<prev.calls)todo.push('Revisar cupos, fotos, rechazos y anuncios vencidos por barrio.');
 if(r.wins===0&&r.searches>0)todo.push('Conciliar cierres y revisar las búsquedas sin visita.');
 else if(conversion(r)!==null&&conversion(r)<conversion(prev))todo.push('Revisar el paso de visita a negocio antes de ampliar la pauta.');
 if(!ok(r.cost))todo.push('Conciliar el costo de la línea.');
 actions.push('<li><b>'+n+'</b> · '+(todo.join(' ')||'Mantener el seguimiento mensual y comprobar el margen.')+'</li>');
 });
 html+=table(['Portal','Corte','Solicitudes','Con tarea','Pendientes','Descartadas','% descarte','Cambio'],calls);
 html+='<h3>Primer contacto y negocios</h3>'+table(['Portal','Corte','Búsquedas',line==='venta'?'Ventas':'Entregas','Conversión','Cambio','Costo asignado COP','COP / negocio'],sales);
 html+='<p>— indica información pendiente o cálculo sin base. Los costos solo aparecen con distribución por operación. El pago al proveedor y el margen requieren conciliación.</p>';
 html+='<h3>Visitas registradas en tareas</h3>'+(visits?table(['Portal','Corte','Búsquedas en tareas','Con visita','Visitas totales','Origen según tarea'],log):'<p>Consultando visitas…</p>');
 html+='<h3>Acciones sugeridas</h3><p>Comercial revisa descartes si aumentan o superan el 70 % (alerta inicial). Mercadeo valida publicaciones y Financiera los costos.</p><ul>'+actions.join('')+'</ul>';
 html+='<details><summary>Evaluar rentabilidad del período actual en COP</summary><p>Simulación temporal. Ingrese el costo asignado a esta operación y la contribución total de sus negocios después de los demás costos. Evite cargar el plan completo a ambas líneas. El retorno divide el resultado después de pauta entre el costo asignado.</p>'+names.map((n,i)=>'<p><b>'+n+'</b></p><div class="pr-inputs"><label>Costo del portal<input type="number" min="0" value="'+(ok(data[0]?.[i]?.cost)?data[0][i].cost:'')+'"></label><label>Contribución total<input type="number"></label><output>Faltan importes</output></div>').join('')+'</details>';
 result.innerHTML=html;
}
result.addEventListener('input',e=>{
 const row=e.target.closest('.pr-inputs');if(!row)return;
 const [c,m]=Array.from(row.querySelectorAll('input'),x=>x.valueAsNumber);
 row.querySelector('output').textContent=ok(c)&&c>=0&&ok(m)?'Resultado $ '+num(m-c)+' · Retorno '+pct(ratio(m-c,c)):'Faltan importes válidos';
});
async function run(e){
 e?.preventDefault();
 const a=start.value,b=end.value;
 if(!a||!b||a>b||a.slice(0,4)!==b.slice(0,4)){status.textContent='Elija meses en orden dentro del mismo año.';return}
 const k=mode.value==='year'?12:Number(b.slice(5))-Number(a.slice(5))+1;
 const ranges=[[a,b],[shift(a,k),shift(b,k)]];
 if(ranges[1][0]<'2024-01'||ranges[1][0].slice(0,4)!==ranges[1][1].slice(0,4))ranges.pop();
 const caption='Actual '+a+' a '+b+(ranges[1]?' · Base '+ranges[1].join(' a '):' · Base fuera de cobertura o cruza años');
 Array.from(form.elements).forEach(x=>x.disabled=true);
 result.innerHTML='';status.textContent=caption+' · Consultando…';
 try{
 const data=await Promise.all(ranges.map(p=>read(p,'results')));
 const visits=await Promise.all(ranges.map(p=>read(p,'visits')));
 draw(data,ranges,visits);
 status.textContent=caption+([...data,...visits].some(r=>!r.length)?' · Consulta parcial. Vuelva a comparar.':'');
 }finally{Array.from(form.elements).forEach(x=>x.disabled=false)}
}
form.addEventListener('submit',run);run();
})();
</script>
