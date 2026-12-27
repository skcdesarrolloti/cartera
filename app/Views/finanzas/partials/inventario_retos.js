function showStrategy(rows,mode){
 const {from,to,types={},plan={},homes=0,high=0}=strategy;
 const exits=(strategy.exits||[]).filter(r=>line31==='all'||r.reason===(line31==='venta'?'Vendido':'Arrendado'));
 const param=k=>Number($(k).value),limit=param('limit'),sample=param('sample');
 const sum=a=>a.reduce((s,v)=>s+v,0),mean=a=>a.length?sum(a)/a.length:null;
 const med=a=>{const b=[...a].sort((x,y)=>x-y);return b.length?(b[Math.floor((b.length-1)/2)]+b[Math.floor(b.length/2)])/2:null};
 const pct=(a,b)=>b?(100*a/b).toLocaleString('es-CO',{maximumFractionDigits:1})+' %':'—';
 const cop=n=>n>0?money(Math.round(n)):'—',days=n=>n==null?'—':fmt(Math.round(n*10)/10);
 const by=(a,k)=>{const m=new Map();for(const r of a){const v=String(r[k]||'Sin dato');if(!m.has(v))m.set(v,[]);m.get(v).push(r)}
   return [...m].sort((a,b)=>b[1].length-a[1].length)};
 const note=(id,text)=>{const p=document.createElement('p');p.textContent=text;$(id).append(p)};
 function table(id,headers,data){
   if(!data.length)return;
   const box=document.createElement('div'),t=document.createElement('table');
   box.className='scroll';box.append(t);$(id).append(box);
   const head=t.createTHead().insertRow();
   for(const title of headers.split('|')){const th=document.createElement('th');th.textContent=title;head.append(th)}
   const body=t.createTBody();
   for(const cells of data){const tr=body.insertRow();for(const v of cells)tr.insertCell().append(v??"—")}
 }
 for(const id of ['values','age','goals','mix','queue','quality','useplan'])$(id).replaceChildren();
 for(const id of ['rentplan','deadlines','saleplan','attributes','reference'])$(id)?.replaceChildren();
 const tools={table,note,pct,med,days,cop,by,param,mean};
 inventoryProfile('attributes',rows,tools);
 inventoryProfile('reference',planningStock,tools);
 inventoryDeadlines(tools,{...strategy,exits,wait:line31==='venta'?null:strategy.wait});
 inventorySales(tools,strategy);
 const groups=by(rows,'type'),classes=by(rows,'stratum').map(([name])=>name).sort();
 const stale=r=>r.stale==null||r.stale>=param('fresh');
 const errors=r=>[! (r.area>0)&&'área',r.rent&&!(r.canon>0)&&'canon',r.sale&&!(r.price>0)&&'precio',!r.stratum&&'estrato o uso',r.zone==='Sin barrio'&&'barrio',r.type==='Sin tipo'&&'tipo',r.age==null&&'inicio'].filter(Boolean);
 const known=r=>r.use!=='Sin confirmar'&&r.furnished!=='Sin confirmar';
 const peers=new Map();
 for(const r of catalog){
   if(!known(r)||!(r.area>0&&r.stratum&&r.zoneKey)||r.type==='Sin tipo')continue;
   for(const [flag,key] of [['rent','canon'],['sale','price']]){
     if(!r[flag]||!(r[key]>0))continue;
     const id=JSON.stringify([r.zoneKey,r.type,r.stratum,r.use,r.furnished,key]);
     if(!peers.has(id))peers.set(id,[]);
     peers.get(id).push(r);
   }
 }
 const queue=rows.map(r=>{
   const missing=errors(r),old=r.age>=limit;
   const signals=[];
   if(old)for(const [flag,key] of [['rent','canon'],['sale','price']]){
     if(!r[flag]||!(r.area>0&&r[key]>0))continue;
     const others=(peers.get(JSON.stringify([r.zoneKey,r.type,r.stratum,r.use,r.furnished,key]))||[]).filter(x=>x.ref!==r.ref&&Math.abs(x.area/r.area-1)<=0.25);
     if(others.length<Math.max(3,sample))continue;
     const base=med(others.map(x=>x[key]/x.area)),value=r[key]/r.area;
     if(value>base*1.2)signals.push((flag==='rent'?'Canon':'Venta')+' por m² '+cop(value)+' frente a '+cop(base)+' ('+others.length+' pares)');
   }
   const reason=[missing.length?'Completar '+missing.join(', '):'',...signals,old?(r.queries===0?'Revisar visibilidad':'Revisar condiciones'):'',stale(r)?'Confirmar ficha':''].filter(Boolean);
   const category=missing.length?'Datos incompletos':signals.length?'Precio por m²':old?'Vitrina prolongada':'Actualización';
   return {r,reason,category,score:8*Number(!!missing.length)+4*Number(!!signals.length)+2*Number(old)+Number(stale(r))};
 }).filter(x=>x.score).sort((a,b)=>b.score-a.score||b.r.age-a.r.age);
 const action=$('action').value;
 const focus=!action?queue.slice(0,10):action==='Todas'?queue:queue.filter(x=>x.category===action);
 $('priority').textContent=!rows.length?'Sin inmuebles para esta selección.':queue.length?
   'Revisar '+queue.length+' de '+rows.length+' fichas únicas. '+by(queue,'category').map(([name,list])=>name+' ('+list.length+')').join(' · ')+'.':'Sin alertas para estos criterios.';
 note('queue','Meta · verificar el 100 % de las alertas. Cada ficha aparece una vez por su primera prioridad. Se muestran '+focus.length+' casos.');
 table('queue','Referencia|Tipo|Barrio|Días|Consultas|Acción sugerida',focus.map(({r,reason})=>[r.ref,r.type,r.zone,days(r.age),r.queries??'—',reason.join(' · ')]));
 note('queue','Precio por m² señala anuncios antiguos que superan en más de 20 % la mediana de al menos '+Math.max(3,sample)+' otras ofertas de la misma operación, barrio, tipo y estrato, con área comparable (±25 %). Se usa todo el corte. Confirmar acabados y condiciones antes de negociar.');
 const counts=(name,list)=>[name,list.length,...classes.map(k=>{const n=list.filter(r=>String(r.stratum||'Sin dato')===k).length;return n?n+' · '+pct(n,list.length):'—'})];
 if(rows.length)table('mix',['Tipo','Total',...classes].join('|'),[...groups.map(([t,l])=>counts(t,l)),counts('Total',rows)]);
 const prices=[];
 const bases=[['rent','canon','Arriendo'],['sale','price','Venta']];
 const isReady=(r,flag)=>{
   const live=strategy.publicNow?.[r.ref];
   return r[flag]&&!omit314.has(String(strategy.codesByRef?.[r.ref]))&&($('pricebase').value!=='ready'||(live&&quote31(live,flag==='rent'?'arriendo':'venta')[0]==='on'));
 };
 const totals=$('valtotals');totals.replaceChildren();
 if(omit314.size)note('valtotals','Simulación sin códigos '+[...omit314].join(', ')+' · Coincidencias en la selección: '+rows.filter(r=>omit314.has(String(strategy.codesByRef?.[r.ref]))).length);
 for(const [flag,key,label] of bases){
   if((flag==='rent'&&line31==='venta')||(flag==='sale'&&line31==='arriendo'))continue;
   const selected=rows.filter(r=>isReady(r,flag)),amounts=selected.filter(r=>r[key]>0).map(r=>+r[key]);
   const p=document.createElement('p');
   p.textContent=label+' · '+selected.length+' inmuebles · '+amounts.length+' con importe · '+(amounts.length?cop(sum(amounts))+(flag==='rent'?' al mes':'')+' · Mediana '+cop(med(amounts)):'Sin importes verificables');
   totals.append(p);
 }
 const unknown=rows.filter(r=>!known(r)).length;
 if(unknown)note('quality',unknown+' de '+rows.length+' referencias sin destinación o amoblamiento confirmado. Se excluyen de comparables y alertas por m². Meta de fichas clasificadas · 100 %.');
 if(rows.length)table('quality','Destinación|Unidades|Participación|Amoblado|Sin amoblar|Parcial|Sin confirmar',by(rows,'use').map(([use,list])=>[use,list.length,pct(list.length,rows.length),...['Amoblado','Sin amoblar','Parcial','Sin confirmar'].map(f=>list.filter(r=>r.furnished===f).length)]));
 for(const [type,units] of groups)for(const [use,bucket] of by(units,'use'))for(const [furnishing,list] of by(bucket,'furnished')){
   for(const [flag,key,label] of bases){
     const eligible=list.filter(r=>isReady(r,flag)),valid=eligible.filter(r=>r[key]>0),values=valid.map(r=>Number(r[key]));
     if(!eligible.length)continue;
     const meters=valid.filter(r=>known(r)&&r.area>0).map(r=>r[key]/r.area);
     prices.push([type,label,use,furnishing,valid.length+' / '+eligible.length,cop(mean(values)),cop(med(values)),cop(med(meters)),meters.length,priceSample31(eligible,key,[label,type,use,furnishing].join(" · "),strategy)]);
   }
 }
 table('values','Tipo|Oferta|Destinación|Amoblamiento|Con precio|Promedio COP|Mediana COP|Mediana $/m²|Base m²|CV · atípicos',prices);
 const issues=rows.filter(r=>errors(r).length).length;
 if(rows.length){
   const [zone,top]=by(rows,'zone')[0];
   note('attributes',issues+' fichas incompletas · '+rows.filter(stale).length+' por actualizar o verificar. Mayor concentración en '+zone+' ('+pct(top.length,rows.length)+').');
 }
 const reduction=1-param('reduce')/100;
 const measured=rows.filter(r=>Number.isFinite(r.age)),over=measured.filter(r=>r.age>=limit).length;
 if(measured.length)note('age','Con '+limit+' días o más · '+over+' de '+measured.length+' ('+pct(over,measured.length)+'). Reto de bajar a '+pct(over*reduction,measured.length)+' al cierre. Priorizar cierres y verificar retiros. Republicar no acredita un negocio.');
 const active=groups.map(([type,list])=>{
   const ages=list.map(r=>r.age).filter(Number.isFinite),old=list.filter(r=>r.age>=limit);
   return [type, list.length,pct(list.length,rows.length),ages.length,days(mean(ages)),days(med(ages)),old.length,pct(old.length,ages.length),pct(old.length*reduction,ages.length),old.filter(r=>r.queries===0).length, list.length-ages.length];
 });
 table('age','Publicados|Total|Peso|Medibles|Promedio|Mediana|≥ '+limit+' días|Peso actual|Reto máximo|De ellos sin consultas|Sin fecha',active);
 const filtered=exits.filter(r=>(mode==='all'||r.mode===mode)&&['type','zone'].every(k=>!$(k).value||$(k).value===r[k]));
 const history=[];
 for(const [type,list] of by(filtered,'type')){
   for(const [reason,group] of by(list,'reason')){
     const ages=group.map(r=>r.days).filter(Number.isFinite);
     history.push([type,reason,ages.length+' / '+group.length,days(mean(ages)),days(med(ages)),ages.length>=sample?days(mean(ages)*(1-param('speed')/100)):'Poca base']);
   }
 }
 if(['price','stratum','use','furnished'].some(k=>$(k).value))note('age','Quita los filtros de precio, estrato, destinación y amoblamiento para comparar con salidas históricas.');
 else if(history.length&&from<=to){
   const extra=document.createElement('details'),title=document.createElement('summary');
   title.textContent='Salidas de vitrina y plazo objetivo · '+from+' a '+to;
   extra.append(title);$('age').append(extra);
   const target=document.createElement('div');target.id='stock-exits';extra.append(target);
   note('exits','Motivo del retiro del anuncio, incluidos posibles negocios de terceros. Reto de reducir el promedio un '+param('speed')+' % con al menos '+sample+' casos medibles.');
   table('exits','Tipo|Salida|Medibles|Promedio|Mediana|Reto en días',history);
 }else note('age','Sin salidas comparables verificables.');
 const mix=Object.entries(types).sort((a,b)=>b[1].n-a[1].n);
 const total=sum(mix.map(([,r])=>r.n)),budget=plan.rent;
 const commercial=Math.round((budget||0)*param('commerce')/100),res=(budget||0)-commercial;
 const uses=strategy.uses||{},published=strategy.published||{};
 $('outlook').textContent=(budget?fmt(budget)+' entregas de arriendo · '+Math.ceil(res*param('high')/100)+' viviendas en estratos 5 y 6 como mínimo.':'Presupuesto de entregas pendiente.')+(line31!=='arriendo'&&plan.sales?' Ventas · '+cop(plan.sales)+'.':'');
 if(budget){
   table('useplan','Destinación de arriendos|Entregas objetivo|Participación resultante', [['Vivienda',res,pct(res,budget)],['Comercio',commercial,pct(commercial,budget)]]);
   note('useplan','Escenario de entregas en dos usos. Se redondea comercio al entero más cercano y se asigna el resto a vivienda. El escenario de anuncios incluye también uso mixto.');
 }
 if($('published')){
   $('published').replaceChildren();
   const channels=[['arriendo','Arriendo'],['venta','Venta'],['mixta','Arriendo y venta']];
   if(channels.every(([k])=>published[k])){
     const labels=[...new Set(Object.values(published).flatMap(g=>Object.keys(g)))];
     const all=labels.map(use=>[use,...channels.map(([k])=>published[k][use]||0)]);
     const n=sum(all.map(a=>sum(a.slice(1))));
     table('published','Destinación|Solo arriendo|Solo venta|Arriendo y venta|Anuncios|Peso',all.map(a=>[...a,sum(a.slice(1)),pct(sum(a.slice(1)),n)]));
   }else note('published','Pendiente de conciliación por destinación.');
 }
 if(line31==='all'&&plan.sales>0)note('goals','Ventas · presupuesto '+cop(plan.sales)+'. Revisar áreas, vigencia y comparables antes de fijar metas de precio por tipo. El precio publicado no equivale al precio de cierre.');
 if(!total||!(budget>0)){for(const id of ['goals','rentplan'])note(id,'Pendiente de histórico comparable o presupuesto de arriendos.');return}
 // Pesos y cánones de la propuesta anual. Los resultados siempre vienen de Reportes.
 const proposal=new Map([['Apartamento',[185,1600000]],['Casa',[41,3000000]],['Local',[30,2850000]],['Oficina',[15,2100000]],['Apartaestudio',[10,1400000]],['Bodega',[6,8000000]],['Lote',[4,3750000]],['Casa comercial',[1,2924488]]]);
 const pilot=$('scenario')?.value==='pilot'&&mix.length===proposal.size&&mix.every(([name])=>proposal.has(name));
 if($('scenario')?.value==='pilot'&&!pilot)note('goals','Cambió la composición de la base. Se aplica la mezcla histórica disponible.');
 const quantities=distributeInventory(budget,mix.map(([name,r])=>pilot?proposal.get(name)[0]:r.n));
 const model=mix.map(([name,r],i)=>{
   const price=mean(r.prices),target=pilot?proposal.get(name)[1]:price?Math.round(price*(r.prices.length>=sample?1+param('gain')/100:1)):null;
   return {name,r,q:quantities[i],price,target};
 });
 const goal=sum(model.map(r=>r.q*r.target));
 inventoryRentPlan(tools,strategy,model,res);

 if(model.every(r=>r.r.prices.length===r.r.n))$('outlook').textContent+=' Canon de cierre propuesto '+cop(goal/budget)+'.';
 note('goals','Base histórica de entregas · '+from+' a '+to+'. El canon por uso ayuda a evaluar si se puede mejorar el valor sin perder volumen.');
 table('goals','Destinación|Entregas base|Peso base|Canon medio base|Meta|Diferencia de participación',Object.entries(uses).map(([k,v])=>{
   const n=k==='Vivienda'?res:k==='Comercio'?commercial:null;
   return [k,v.n,pct(v.n,total),cop(v.sum/v.priced),n??'—',n===null?'—':fmt(Math.round(1000*(n/budget-v.n/total))/10)+' pp'];
 }));
 if(uses.Vivienda?.priced&&uses.Comercio?.priced){
   const projected=(res*uses.Vivienda.sum/uses.Vivienda.priced+commercial*uses.Comercio.sum/uses.Comercio.priced)/budget;
   note('goals','Con los cánones medios históricos de vivienda y comercio, la mezcla propuesta daría '+cop(projected)+' por entrega.'+(goal/budget>projected?' Para lograr el reto por tipo todavía se requieren '+cop(goal/budget-projected)+' adicionales por entrega.':''));
 }
 note('goals','Arriendos · base '+from+' a '+to+' · '+total+' entregas. Reto de '+budget+' entregas. Canon medio de presupuesto '+cop(plan.value/budget)+'.');
 if(model.every(r=>r.r.prices.length===r.r.n))note('goals','Canon medio de cierre propuesto '+cop(goal/budget)+' · '+cop(goal)+' en total.'+(plan.value>goal?' Faltan '+cop(plan.value-goal)+' para cubrir el presupuesto.':''));
 if(homes)note('goals','Vivienda en estratos 5 y 6 · de '+high+' de '+homes+' ('+pct(high,homes)+') a '+Math.ceil(res*param('high')/100)+' de '+res+' entregas previstas. Objetivo mínimo '+param('high')+' %.');
 table('goals','Tipo|Entregas base|Reto|Canon medio|Canon reto|Vivienda 5 y 6 / vivienda',model.map(({name,r,q,price,target})=>[name,r.n,q,cop(price),cop(target),r.homes?r.high+' / '+r.homes:'—']));
 note('goals',pilot?'Propuesta anual de Dirección para revisar. Conserva aproximadamente la mezcla de entregas de 2026 y propone cánones por tipo. Las cantidades se ajustan al presupuesto vigente. Cambia de escenario para simular otro incremento.':'Se reparte el presupuesto según la participación histórica, asignando las unidades restantes a las mayores fracciones. Se propone mejorar el canon medio un '+param('gain')+' % con al menos '+sample+' precios y conservar la referencia en muestras menores. El cambio se busca con la mezcla de inmuebles. Evita subir precios de forma automática.');
}
