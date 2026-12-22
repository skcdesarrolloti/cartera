function showStrategy(rows,mode){
 const {from,to,types={},plan={},exits=[],homes=0,high=0}=strategy;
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
   for(const cells of data){const tr=body.insertRow();for(const v of cells)tr.insertCell().textContent=v}
 }
 for(const id of ['values','age','goals','mix','queue'])$(id).replaceChildren();
 const groups=by(rows,'type'),classes=by(rows,'stratum').map(([name])=>name).sort();
 const stale=r=>r.stale==null||r.stale>=param('fresh');
 const errors=r=>[! (r.area>0)&&'área',r.rent&&!(r.canon>0)&&'canon',r.sale&&!(r.price>0)&&'precio',!r.stratum&&'estrato o uso',r.zone==='Sin barrio'&&'barrio',r.type==='Sin tipo'&&'tipo',r.age==null&&'inicio'].filter(Boolean);
 const peers=new Map();
 for(const r of sets[$('date').value]){
   if(!(r.area>0&&r.stratum&&r.zoneKey)||r.type==='Sin tipo')continue;
   for(const [flag,key] of [['rent','canon'],['sale','price']]){
     if(!r[flag]||!(r[key]>0))continue;
     const id=JSON.stringify([r.zoneKey,r.type,r.stratum,key]);
     if(!peers.has(id))peers.set(id,[]);
     peers.get(id).push(r);
   }
 }
 const queue=rows.map(r=>{
   const missing=errors(r),old=r.age>=limit;
   const signals=[];
   if(old)for(const [flag,key] of [['rent','canon'],['sale','price']]){
     if(!r[flag]||!(r.area>0&&r[key]>0))continue;
     const others=(peers.get(JSON.stringify([r.zoneKey,r.type,r.stratum,key]))||[]).filter(x=>x.ref!==r.ref&&Math.abs(x.area/r.area-1)<=0.25);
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
 for(const [type,list] of groups){
   for(const [flag,key,label] of [['rent','canon','Arriendo'],['sale','price','Venta']]){
     const eligible=list.filter(r=>r[flag]),valid=eligible.filter(r=>r[key]>0),values=valid.map(r=>Number(r[key]));
     if(!eligible.length)continue;
     const meters=valid.filter(r=>r.area>0).map(r=>r[key]/r.area);
     prices.push([type,label,valid.length+' / '+eligible.length,cop(mean(values)),cop(med(values)),cop(med(meters)),meters.length]);
   }
 }
 table('values','Tipo|Oferta|Con precio|Promedio COP|Mediana COP|Mediana $/m²|Con área y precio',prices);
 const issues=rows.filter(r=>errors(r).length).length;
 if(rows.length){
   const [zone,top]=by(rows,'zone')[0];
   note('values',issues+' fichas incompletas · '+rows.filter(stale).length+' por actualizar o verificar. Mayor concentración en '+zone+' ('+pct(top.length,rows.length)+').');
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
 if($('price').value||$('stratum').value)note('age','Quita los filtros de precio y estrato para comparar con salidas históricas.');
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
 $('outlook').textContent='Empresa · referencia de entregas pendiente de presupuesto o histórico comparable.';
 if(plan.sales>0)note('goals','Ventas · presupuesto '+cop(plan.sales)+'. Revisar áreas, vigencia y comparables antes de fijar metas de precio por tipo. El precio publicado no equivale al precio de cierre.');
 if(!total||!(budget>0)){note('goals','Pendiente de histórico comparable o presupuesto de arriendos.');return}
 // Pesos y cánones de la propuesta anual. Los resultados siempre vienen de Reportes.
 const proposal=new Map([['Apartamento',[185,1600000]],['Casa',[41,3000000]],['Local',[30,2850000]],['Oficina',[15,2100000]],['Apartaestudio',[10,1400000]],['Bodega',[6,8000000]],['Lote',[4,3750000]],['Casa comercial',[1,2924488]]]);
 const pilot=$('scenario')?.value==='pilot'&&mix.length===proposal.size&&mix.every(([name])=>proposal.has(name));
 if($('scenario')?.value==='pilot'&&!pilot)note('goals','Cambió la composición de la base. Se aplica la mezcla histórica disponible.');
 const weights=sum([...proposal.values()].map(([weight])=>weight));
 const model=mix.map(([name,r])=>{
   const raw=budget*(pilot?proposal.get(name)[0]/weights:r.n/total);
   const price=mean(r.prices),target=pilot?proposal.get(name)[1]:price?Math.round(price*(r.prices.length>=sample?1+param('gain')/100:1)):null;
   return {name,r,q:Math.floor(raw),rest:raw%1,price,target};
 });
 const left=budget-sum(model.map(r=>r.q));
 for(const row of [...model].sort((a,b)=>b.rest-a.rest).slice(0,left))row.q++;
 const goal=sum(model.map(r=>r.q*r.target)),res=Math.round(homes*budget/total);
 const actual=mean(mix.flatMap(([,r])=>r.prices));
 $('outlook').textContent='Empresa · '+budget+' arriendos previstos.'+(model.every(r=>r.r.prices.length===r.r.n)?' Canon medio de cierre de '+cop(actual)+' a '+cop(goal/budget)+'.':'')+(homes?' Vivienda en estratos 5 y 6 de '+pct(high,homes)+' a '+param('high')+' %.':'')+' Ver metas de colocación debajo.';
 note('goals','Arriendos · base '+from+' a '+to+' · '+total+' entregas. Reto de '+budget+' entregas. Canon medio de presupuesto '+cop(plan.value/budget)+'.');
 if(model.every(r=>r.r.prices.length===r.r.n))note('goals','Canon medio de cierre propuesto '+cop(goal/budget)+' · '+cop(goal)+' en total.'+(plan.value>goal?' Faltan '+cop(plan.value-goal)+' para cubrir el presupuesto.':''));
 if(homes)note('goals','Vivienda en estratos 5 y 6 · de '+high+' de '+homes+' ('+pct(high,homes)+') a '+Math.ceil(res*param('high')/100)+' de '+res+' entregas previstas. Objetivo mínimo '+param('high')+' %.');
 table('goals','Tipo|Entregas base|Reto|Canon medio|Canon reto|Vivienda 5 y 6 / vivienda',model.map(({name,r,q,price,target})=>[name,r.n,q,cop(price),cop(target),r.homes?r.high+' / '+r.homes:'—']));
 note('goals',pilot?'Propuesta anual de Dirección para revisar. Conserva aproximadamente la mezcla de entregas de 2026 y propone cánones por tipo. Las cantidades se ajustan al presupuesto vigente. Cambia de escenario para simular otro incremento.':'Se reparte el presupuesto según la participación histórica, asignando las unidades restantes a las mayores fracciones. Se propone mejorar el canon medio un '+param('gain')+' % con al menos '+sample+' precios y conservar la referencia en muestras menores. El cambio se busca con la mezcla de inmuebles. Evita subir precios de forma automática.');
}
