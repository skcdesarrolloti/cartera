(()=>{
 'use strict';
 const root=document.getElementById('pane-statistics');if(!root)return;
 const $=id=>document.getElementById(id),button=$('statistics-load'),configured=!button.disabled;let snapshot=null,sequence=0;
 const money=n=>Number.isFinite(n)?'$ '+new Intl.NumberFormat('es-CO',{maximumFractionDigits:2}).format(n):'Sin dato';
 const count=n=>Number.isFinite(n)?new Intl.NumberFormat('es-CO').format(n):'Sin dato';
 const pct=n=>Number.isFinite(n)?new Intl.NumberFormat('es-CO',{maximumFractionDigits:2}).format(n)+' %':'Sin dato';
 const amount=c=>c?money(c.known)+(c.missing?' + pendiente ('+c.missing+')':''):'Sin dato';
 const node=(tag,text)=>{const n=document.createElement(tag);n.textContent=String(text??'Sin dato');return n;};
 function table(key,headers,rows,notes=[],cellNotes=[]){
  const head=$('mirror-head-'+key),body=$('mirror-body-'+key),tr=node('tr','');head.replaceChildren();body.replaceChildren();
  for(const [i,title] of headers.entries()){const th=node('th',title);th.scope='col';if(notes[i]){th.title=notes[i];th.setAttribute('aria-description',notes[i]);th.tabIndex=0;if(title==='Administración · % ponderado'||title==='Administración · % media simple'){th.removeAttribute('title');window.BusinessDealsStatistics.help(th,title,notes[i]);}}tr.append(th);}head.append(tr);
  for(const [ri,values] of rows.entries()){const row=node('tr','');for(const [ci,value] of values.entries()){const cell=node('td',value);if(cellNotes[ri]?.[ci])window.BusinessDealsStatistics.help(cell,headers[ci],cellNotes[ri][ci]);row.append(cell);}body.append(row);}
  if(!rows.length){const row=node('tr',''),cell=node('td','No hay registros en el período consultado.');cell.colSpan=headers.length;row.append(cell);body.append(row);}
 }
 function kpis(values){$('statistics-summary').replaceChildren(...values.map(([label,value,help,origin])=>{const card=node('article','');card.append(node('span',label),node('strong',value),node('small',help));if(origin){const badge=node('span',origin.label);badge.className='badge text-bg-light border mt-2';badge.title=origin.description;badge.setAttribute('aria-description',origin.description);card.append(badge);}return card;}));}
 function render(){if(snapshot)window.BusinessDealsStatistics.render(snapshot.statistics,$('mirror-employee').value,{table,kpis,money,count,pct,amount});}
 async function load(){
  if(button.disabled)return;const id=++sequence;button.disabled=true;button.textContent='Actualizando…';$('statistics-status').className='alert alert-info';$('statistics-results').hidden=true;$('statistics-warning').hidden=true;$('statistics-status').textContent='Consultando los datos reales del año base…';
  const url=new URL(root.dataset.endpoint,location.origin);url.searchParams.set('action','data');url.searchParams.set('anio',root.dataset.year);url.searchParams.set('mes',$('statistics-month').value);
  try{
   const response=await fetch(url,{cache:'no-store',headers:{Accept:'application/json'}});let result;try{result=await response.json();}catch{throw Error('La sesión o la respuesta no son válidas. Actualiza e intenta de nuevo.');}
   if(id!==sequence)return;if(!response.ok||!result.success||!result.data.statistics)throw Error(result.message||'No se pudo consultar el análisis de negocios.');
   snapshot=result.data;const old=$('mirror-employee').value,options=[node('option','Todos los funcionarios')];options[0].value='';
   for(const employee of snapshot.statistics.employees){const option=node('option',employee.label);option.value=employee.key;options.push(option);}$('mirror-employee').replaceChildren(...options);if(options.some(o=>o.value===old))$('mirror-employee').value=old;
   render();$('statistics-results').hidden=false;
   const period=snapshot.statistics.period;$('statistics-period').textContent='Datos reales: '+period.desde+' a '+period.hasta+'. Hora de Colombia. El mes abierto es parcial. El plan guardado conserva sus valores.';
   const complete=!(snapshot.errors||[]).length,time=new Date(snapshot.queried_at);
   if(typeof snapshot.queried_at!=='string'||!Number.isFinite(time.getTime()))throw Error('La respuesta no confirmó la fecha de consulta. Intenta actualizar de nuevo.');
   $('statistics-status').textContent=complete?'Actualización Exitosa':'Actualización parcial: algunos reportes no pudieron consultarse. Reintenta Actualizar.';
   $('statistics-status').className=complete?'alert alert-success':'alert alert-warning';
   if(complete){const updated=$('statistics-updated');updated.textContent='Última actualización exitosa: '+time.toLocaleString('es-CO',{timeZone:'America/Bogota'})+' · período '+period.desde+' a '+period.hasta;updated.dataset.updatedAt=snapshot.queried_at;}

   const warnings=[...(snapshot.errors||[]),...snapshot.statistics.warnings];$('statistics-warning').textContent=warnings.join(' ');$('statistics-warning').hidden=!warnings.length;
  }catch(error){if(id===sequence){snapshot=null;$('statistics-results').hidden=true;$('statistics-status').className='alert alert-danger';$('statistics-status').textContent='No se pudo actualizar: '+error.message;}}finally{if(id===sequence){button.disabled=false;button.textContent='Actualizar';}}
 }
 button.addEventListener('click',load);$('mirror-employee').addEventListener('change',render);
 $('statistics-month').addEventListener('change',()=>{sequence++;snapshot=null;if(configured){button.disabled=false;load();}});
 document.addEventListener('business-budget-tab',event=>{if(event.detail==='statistics'&&!snapshot)load();});
 if(!root.hidden)load();
})();
