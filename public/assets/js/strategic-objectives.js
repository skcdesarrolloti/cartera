(() => {
 'use strict';
 const boot=JSON.parse(document.getElementById('objective-data').textContent), year=boot.year, data=boot.sources;
 const months=['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
 const number=new Intl.NumberFormat('es-CO',{maximumFractionDigits:2}), percent=new Intl.NumberFormat('es-CO',{maximumFractionDigits:2});
 const known=v=>v!==null&&v!==undefined&&Number.isFinite(Number(v));
 const value=(v,meta)=>known(v)?(meta.unit==='COP'?'$ ':'')+number.format(Number(v))+(meta.unit==='veces'?' veces':meta.unit==='%'?' %':''):'Pendiente';
 const agg=(series,cut,last=false)=>{
   if(!cut)return {value:null,partial:null,count:0};
   if(last)return {value:series[cut]??null,partial:series[cut]??null,count:known(series[cut])?1:0};
   const values=Array.from({length:cut},(_,i)=>series[i+1]).filter(known);
   return {value:values.length===cut?values.reduce((a,b)=>a+Number(b),0):null,partial:values.length?values.reduce((a,b)=>a+Number(b),0):null,count:values.length};
 };
 const cell=(text,pending=false)=>{const td=document.createElement('td');td.textContent=text;if(pending)td.className='pending';return td;};
 const ratio=(actual,target,inverse)=>{
   if(!known(actual)||!known(target))return 'Pendiente';
   if(Number(target)===0)return Number(actual)===0?'Meta cero · sin actividad':'Meta cero · revisar';
   if(inverse&&Number(actual)===0)return 'Sin salidas / saldo';
   return percent.format((inverse?Number(target)/Number(actual):Number(actual)/Number(target))*100)+' %';
 };
 const formatted=(r,meta)=>known(r.value)?value(r.value,meta):known(r.partial)?value(r.partial,meta)+' · parcial':'Pendiente';
 function render(){
   for(const y of [year-1,year])for(const kind of ['budget','actual'])for(let m=1;m<=12;m++){const a=data.entries_count[y][kind][m],b=data.exits_count[y][kind][m];data.net_contracts[y][kind][m]=known(a)&&known(b)?Number(a)-Number(b):null;}
   const cut=Number(document.getElementById('cut').value);let ready=0,pendingCount=0;
   for(const [id,meta] of Object.entries(boot.catalog)){
     const previous=data[id][year-1], current=data[id][year], last=meta.aggregation==='last';
     const actualMonths=Object.keys(previous.actual).map(Number).filter(m=>m<=boot.closed[year-1]&&known(previous.actual[m]));
     const previousCut=actualMonths.length?Math.max(...actualMonths):0;
     const pb=agg(previous.budget,12,last),pa=agg(previous.actual,previousCut,last),pc=agg(previous.budget,previousCut,last),cb=agg(current.budget,12,last),cp=agg(current.budget,cut,last),ca=agg(current.actual,cut,last);
     if(!known(cb.value)&&current.budget_known)cb.partial=agg(current.budget_known,12,last).partial;
     const pending=[pb.value,pa.value,cb.value].some(v=>!known(v))||Boolean(current.issue)||Boolean(previous.issue)||(cut>0&&!known(ca.value));
     if(known(cb.value))ready++;if(pending)pendingCount++;
     for(const node of document.querySelectorAll(`[data-metric="${id}"]`)){
       node.dataset.pending=String(pending);
       const row=node.querySelector('[data-summary]');row.replaceChildren(
         cell(formatted(pb,meta),!known(pb.value)),cell(formatted(pa,meta)+(previousCut?' · Ene–'+months[previousCut-1]:''),!known(pa.value)),
         cell(ratio(pa.value,pc.value,meta.inverse),!known(pa.value)||!known(pc.value)),cell(formatted(cb,meta),!known(cb.value)||Boolean(current.issue)),
         cell(cut?formatted(cp,meta):'Año por iniciar',cut>0&&!known(cp.value)),cell(cut?formatted(ca,meta):'Año por iniciar',!known(ca.value)),cell(cut?ratio(ca.value,cp.value,meta.inverse):'Pendiente',!known(ca.value)));
       const status=node.querySelector('[data-status]');status.classList.toggle('pending',pending);
       status.textContent=[current.issue||'',previous.issue?`${year-1}: ${previous.issue}`:'',!known(cb.value)?'Falta completar el presupuesto anual.':'Presupuesto anual disponible.',cut>boot.closed[year]?'El corte incluye meses abiertos o futuros; sus resultados siguen pendientes.':'',!known(pa.value)&&known(pa.partial)?'El resultado anterior es parcial: faltan meses de la base.':''].filter(Boolean).join(' ');
       node.querySelector('[data-source]').textContent=`${year-1}: ${previous.source}${previous.updated_at?' · '+(previous.timestamp_label||'Actualizado')+' '+previous.updated_at:''}. ${year}: ${current.source}${current.updated_at?' · '+(current.timestamp_label||'Actualizado')+' '+current.updated_at:''}. Hora de Colombia.`;
       const body=node.querySelector('[data-months]');body.replaceChildren();
       for(let m=1;m<=12;m++){const tr=document.createElement('tr');tr.append(cell(months[m-1]),cell(value(previous.budget[m],meta),!known(previous.budget[m])),cell(value(previous.actual[m],meta),!known(previous.actual[m])),cell(value(current.budget[m],meta),!known(current.budget[m])),cell(value(current.actual[m],meta),!known(current.actual[m])),cell(known(current.actual[m])&&known(current.budget[m])?value(Number(current.actual[m])-Number(current.budget[m]),meta):'Pendiente',!known(current.actual[m])||!known(current.budget[m])));body.append(tr);}
     }
   }
   document.getElementById('ready-count').textContent=ready;document.getElementById('pending-count').textContent=pendingCount;filter();
 }
 function filter(){const search=document.getElementById('search').value.toLocaleLowerCase('es').normalize('NFD').replace(/\p{Diacritic}/gu,''),only=document.getElementById('only-pending').checked,selected=document.getElementById('objective-filter').value;for(const node of document.querySelectorAll('[data-metric]')){const hay=node.dataset.search.normalize('NFD').replace(/\p{Diacritic}/gu,'');node.hidden=!hay.includes(search)||(only&&node.dataset.pending!=='true');}for(const group of document.querySelectorAll('.objective-group'))group.hidden=(selected!==''&&group.getAttribute('data-objective')!==selected)||![...group.querySelectorAll('[data-metric]')].some(n=>!n.hidden);}
 let running=false;
 async function refresh(force=false){
   if(running)return;running=true;const button=document.getElementById('refresh'),status=document.getElementById('load-status');button.disabled=true;let count=0,errors=0;
   if(force){status.textContent='Actualizando presupuestos y resultados de Gestión Financiera…';try{const url=new URL(boot.url,location.origin);url.searchParams.set('presupuesto_anio',year);url.searchParams.set('source','local');const response=await fetch(url,{headers:{Accept:'application/json'},cache:'no-store'});const r=await response.json();if(!response.ok||!r.ok)throw Error(r.error||'No se recibió la fuente financiera');for(const [id,years] of Object.entries(r.data))data[id]=years;count++;render();}catch(e){errors++;status.textContent='Fuente financiera pendiente: '+e.message;}}
   // Small independent requests avoid blocking the page or its session behind slow external reports.
   for(const id of boot.remote)for(const y of [year-1,year]){
     status.textContent=`Consultando ${boot.catalog[id].label} · ${y}…`;
     try{const url=new URL(boot.url,location.origin);url.searchParams.set('presupuesto_anio',year);url.searchParams.set('source',id);url.searchParams.set('source_year',y);if(force)url.searchParams.set('refresh','1');const response=await fetch(url,{headers:{Accept:'application/json'},cache:'no-store'});const r=await response.json();if(!response.ok||!r.ok)throw Error(r.error||'Fuente no disponible');const original=data[id][y],sourced=r.data;
       // Local approved plans take precedence. Remote detail is never added on top.
       if(boot.catalog[id].source==='remote')data[id][y]=sourced;
       else {original.actual=sourced.actual;if(y===year-1||['loan_count','loan_value'].includes(id)){original.budget=sourced.budget;original.source=sourced.source;original.updated_at=sourced.updated_at;original.timestamp_label=sourced.timestamp_label;}original.actual_source=sourced.source;}
       count++;
     }catch(e){errors++;data[id][y].issue='Fuente comercial pendiente: '+e.message;}
     render();
   }
   status.textContent=`Consulta terminada: ${count} fuentes verificadas${errors?', '+errors+' pendientes':''}. No se modificaron los presupuestos originales.`;button.disabled=false;running=false;
 }
 for(const id of ['search','only-pending'])document.getElementById(id).addEventListener('input',filter);
 document.getElementById('objective-filter').addEventListener('change',filter);
 document.getElementById('cut').addEventListener('change',render);document.getElementById('refresh').addEventListener('click',()=>refresh(true));
 document.querySelectorAll('.editor form').forEach(form=>form.addEventListener('input',()=>{form.dataset.dirty='true';}));
 window.addEventListener('beforeunload',event=>{if(document.querySelector('form[data-dirty="true"]')){event.preventDefault();event.returnValue='';}});
 document.querySelectorAll('.editor form').forEach(form=>form.addEventListener('submit',()=>{document.querySelectorAll('form[data-dirty]').forEach(f=>delete f.dataset.dirty);}));
 render();refresh();
})();
