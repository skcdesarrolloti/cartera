function setupMatrix223(){
 const panel=root.querySelector('#matrix223'),button=root.querySelector('#open223'),ahead=document.getElementById('ahead221');
 if(!panel||!ahead)return;
 const retry=panel.querySelector('#again223'),stage=panel.querySelector('#stage223'),status=panel.querySelector('[role=status]'),bar=panel.querySelector('progress'),area=panel.querySelector('#table223');
 let model,loading=false;
 function error(text){
   model=null;loading=false;bar.hidden=true;area.hidden=true;retry.hidden=false;status.textContent=text;
 }
 function draw(){
   const grouped=new Map(),view=stage.value;
   for(const profile of model.results){
     if(view!=='all'&&((view==='ready')!==(profile.ready>=3)))continue;
     if(!grouped.has(profile.zone))grouped.set(profile.zone,{name:profile.zone,info:profile.info,n:0,cells:mediaPlan223.map(()=>0)});
     const r=grouped.get(profile.zone);r.n+=profile.extra;
     profile.cells.forEach((v,i)=>r.cells[i]+=v);
   }
   const rows=[...grouped.values()].sort((a,b)=>b.n-a.n||a.name.localeCompare(b.name,'es'));
   const holder=area.querySelector('.scroll');holder.replaceChildren();
   const table=add(holder,'table',''),head=table.createTHead().insertRow(),body=table.createTBody();
   const cols=['Barrio',...mediaPlan223,'Total'],exportRows=[cols];
   for(const name of cols)add(head,'th',name);
   const totals=mediaPlan223.map(()=>0);
   for(const row of rows){
     const tr=body.insertRow();add(tr,'th',row.name);
     row.cells.forEach((n,j)=>{
       const c=tr.insertCell(),v=row.info[j],trial=n&&!v.old&&!v.n;
       c.textContent=String(n)+(trial?' *':'');
       if(trial)c.className='trial';
       c.title=mediaPlan223[j]+' · Búsquedas 2025 / 2026 · '+v.old+' / '+v.n+' · Con negocio y primer contacto 2026 · '+v.won;
       totals[j]+=n;
     });
     add(tr,'th',row.n);exportRows.push([row.name,...row.cells,row.n]);
   }
   const foot=table.createTFoot().insertRow(),sum=totals.reduce((a,b)=>a+b,0);
   const end=['Total',...totals,sum];
   for(const v of end)add(foot,'th',v);
   exportRows.push(end);
   if(view==='all'&&totals.some((n,j)=>n!==model.targets[j]))return error('Distribución por conciliar. Vuelve a consultar el 2.2.2.7.');
   panel.querySelector('#csv223').onclick=()=>download223(exportRows,'Matriz-T1-2027-'+view);
 }
 stage.onchange=draw;
 function load(){
   if(model||loading)return;
   if(!data[1]||!Object.keys(data[1]).length)return error('Faltan medios por barrio para 2026.');
   loading=true;bar.hidden=false;retry.hidden=true;area.hidden=true;
   status.textContent='Consultando la misma proyección de inventario y demanda del 2.2.2.7…';
   ahead.dispatchEvent(new Event('requestForecast'));
 }
 retry.onclick=load;
 ahead.addEventListener('forecastFailed',()=>error('No se pudo consultar la proyección de 2.2.1.'));
 ahead.addEventListener('forecastLoading',()=>{
   model=null;area.hidden=true;loading=true;bar.hidden=false;status.textContent='Actualizando la proyección…';
 });
 ahead.addEventListener('quarter223',e=>{
   const {dist,date,gap}=e.detail;loading=false;bar.hidden=true;
   if(!dist)return error('Faltan datos de oferta, demanda o presupuesto para el trimestre.');
   if(dist.pending)return error('Hay '+dist.pending+' búsquedas sin perfil territorial. Revisar la oferta del 2.2.2.7 antes de asignar canales.');
   model=matrix223(dist,data,sale223);
   const ready=model.results.reduce((s,r)=>s+(r.ready>=3?r.extra:0),0);
   status.textContent=gap+' adicionales · '+ready+' con oferta · '+(gap-ready)+' condicionadas · Oferta al '+date+(sale223?' · Ventas provisionales':'')+(!data[0]?' · Sin histórico anterior':'');
   area.hidden=false;retry.hidden=true;draw();
 });
 function toggle(open){
   panel.hidden=!open;button.setAttribute('aria-expanded',String(open));button.classList.toggle('active',open);
   root.querySelector('#historic223').hidden=open;
   const url=new URL(location.href);
   if(open)url.searchParams.set('matrix223','1');else url.searchParams.delete('matrix223');
   history.replaceState(history.state,'',url);
   for(const a of document.querySelectorAll('#comportamiento nav a[href*="trend=1"]')){
     const link=new URL(a.href);
     if(open)link.searchParams.set('matrix223','1');else link.searchParams.delete('matrix223');
     a.href=link.href;
   }
   if(open)load();
 }
 button.onclick=()=>toggle(panel.hidden);
 root.querySelector('#historicButton223').onclick=()=>toggle(false);
 document.getElementById('goMatrix223')?.addEventListener('click',()=>{
   document.querySelector('[data-trend="media"]').click();show('district',true);toggle(true);
   button.scrollIntoView({block:'center'});
 });
 if(new URL(location.href).searchParams.get('matrix223')==='1'&&!root.querySelector('#district223').hidden)toggle(true);
}
