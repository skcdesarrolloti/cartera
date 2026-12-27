function inventoryRentPlan({table,note,mean,pct,cop,param},strategy,model,res){
 const id='rentplan',base=strategy.strata||{};
 const high=Math.ceil(res*param('high')/100);
 const mix=[1,2,3,4,5,6],counts=[];
 for(const [keys,n] of [[mix.slice(0,4),res-high],[mix.slice(4),high]]){
   const split=distributeInventory(n,keys.map(k=>base[k]?.n||0));
   counts.push(...split);
 }
 note(id,'Entregas SKC del '+strategy.from+' al '+strategy.to+' como referencia. Los objetivos de uso se reparten entre tipos con antecedente de vivienda. El resto corresponde a comercio.');
 const homes=model.map(x=>Math.min(x.q,Math.round(x.q*x.r.homes/x.r.n)));
 let delta=res-homes.reduce((a,b)=>a+b,0);
 while(delta){
   const direction=Math.sign(delta);
   const candidates=model.map(({r,q},i)=>({i,q,r,room:direction>0?q-homes[i]:homes[i]}))
     .filter(x=>x.room>0&&x.r.homes>0)
     .sort((a,b)=>{
       const score=x=>direction>0?x.r.homes/(homes[x.i]+1):(x.r.n-x.r.homes)/(x.q-homes[x.i]+1);
       return score(b)-score(a)||b.room-a.room;
     });
   if(!candidates.length)break;
   homes[candidates[0].i]+=direction;
   delta-=direction;
 }
 if(delta)note(id,'La meta de vivienda supera la capacidad de los tipos con antecedentes residenciales. Ajusta el porcentaje de comercio.');
 const captures=strategy.plan.captures;
 const guide=captures>0?distributeInventory(captures,model.map(x=>x.q)):[];
 table(id,'Tipo|Entregas base|Meta total|Vivienda|Comercio|Canon medio base|Canon objetivo|Captaciones guía',model.map(({name,r,q,price,target},i)=>[name,r.n,q,delta?'—':homes[i],delta?'—':q-homes[i],cop(price),cop(target),guide[i]??'—']));
 if(guide.length)note(id,'Las '+fmt(captures)+' captaciones presupuestadas se distribuyen inicialmente según el peso de cada tipo en las entregas objetivo. Es un escenario de reparto. Para emitir solicitudes hay que descontar la cobertura útil y validar demanda y rotación.');
 note(id,'Vivienda · '+res+' entregas propuestas, con al menos '+high+' de estratos 5 y 6. Dentro de cada bloque se mantiene la participación histórica de los estratos identificados.');
 table(id,'Estrato|Base vivienda|Peso base|Canon medio base|Meta unidades|Peso meta',mix.map((k,i)=>[k,base[k]?.n||0,pct(base[k]?.n||0,strategy.homes),cop(mean(base[k]?.prices||[])),counts[i],pct(counts[i],res)]));
 const pending=res-counts.reduce((a,b)=>a+b,0);
 if(pending)note(id,pending+' viviendas por distribuir por falta de histórico en su bloque.');
 if(base[0]?.n)note(id,base[0].n+' contratos residenciales sin estrato válido se incluyen en el total histórico y quedan fuera de los pesos de reparto.');
 note(id,'Los objetivos de canon se aplican al promedio de cierre de cada tipo. El estrato describe el inmueble y se usa para planificar la oferta.');
}

// Distribución entera por restos mayores. Mantiene el total incluso en períodos cortos.
function distributeInventory(total,weights){
 const base=weights.reduce((s,v)=>s+v,0);
 if(!base)return weights.map(()=>0);
 const raw=weights.map(v=>v*total/base),result=raw.map(Math.floor);
 const left=total-result.reduce((s,v)=>s+v,0);
 const order=raw.map((v,i)=>({i,f:v-result[i]})).sort((a,b)=>b.f-a.f);
 for(const {i} of order.slice(0,left))result[i]++;
 return result;
}

function inventoryProfile(id,rows,{table,note,pct,med,days,cop,by,param}){
 if(!$(id)||!rows.length)return;
 const present=v=>v!=null&&v!=='';
 const positive=(list,key)=>list.filter(r=>r[key]>0);
 const old=r=>r.age!=null&&r.age>=param('limit');
 const aging=rows.filter(old),stale=rows.filter(r=>r.stale==null||r.stale>=param('fresh'));
 const measured=rows.filter(r=>r.age!=null);
 note(id,rows.length+' referencias · '+aging.length+' con al menos '+param('limit')+' días. Reto de pasar de '+pct(aging.length,measured.length)+' a '+pct(aging.length*(1-param('reduce')/100),measured.length)+' sobre las medibles. Verificar '+stale.length+' fichas sin fecha o con actualización de hace '+param('fresh')+' días o más.');
 const matrix=by(rows,'type').map(([type,list])=>{
   const area=positive(list,'area'),rent=list.filter(r=>r.rent&&r.canon>0),sale=list.filter(r=>r.sale&&r.price>0);
   const admin=rent.filter(r=>present(r.admin)&&Number(r.admin)>=0);
   return [type,list.length,pct(list.length,rows.length),days(med(area.map(r=>+r.area))),positive(list,'privateArea').length,
    days(med(positive(list,'rooms').map(r=>+r.rooms))),cop(med(rent.map(r=>+r.canon))),cop(med(sale.map(r=>+r.price))),
    cop(med(admin.map(r=>+r.admin))),list.filter(old).length,list.filter(r=>r.stale==null||r.stale>=param('fresh')).length];
 });
 table(id,'Tipo|Total|Peso|m² mediana|Con área privada|Habitaciones mediana|Canon mediano|Venta mediana|Administración mediana¹|Envejecidos|Revisar ficha',matrix);
 note(id,'¹ Administración informada en oferta de arriendo. Falta confirmar si está incluida. Las medianas de área y habitaciones usan datos positivos. Un dato ausente queda pendiente.');
 const coverage=[
  ['Área total',positive(rows,'area').length],['Área privada',positive(rows,'privateArea').length],
  ['Habitaciones',positive(rows,'rooms').length],['Administración informada',rows.filter(r=>present(r.admin)).length],
  ['Ruta',rows.filter(r=>present(r.route)).length],['Destinación',rows.filter(r=>r.use!=='Sin confirmar').length],
  ['Amoblamiento',rows.filter(r=>r.furnished!=='Sin confirmar').length],
  ['Disponibilidad verificada',rows.filter(r=>present(r.validated)).length],
  ['Área privada mayor que total · revisar',rows.filter(r=>r.area>0&&+r.privateArea>+r.area).length]
 ];
 const pending=[];
 for(const [k,title] of Object.entries({parqueaderos:'Parqueaderos',banos:'Baños',piso:'Piso',ascensor:'Ascensor',vista:'Vista',estado_fisico:'Estado físico',anio_construccion:'Año de construcción',fotos_vigentes:'Fotos vigentes',administracion_incluida:'Administración incluida',frente_m:'Frente del local',altura_m:'Altura',acceso_carga:'Acceso de carga',potencia_kva:'Potencia eléctrica'})){
   const n=rows.filter(r=>present(r.features?.[k])).length;
   if(n)coverage.push([title,n]);else pending.push(title);
 }
 table(id,'Control|Fichas|% del conjunto',coverage.map(([title,n])=>[title,n,pct(n,rows.length)]));
 note(id,'Meta de calidad · validar el 100 % de campos aplicables antes de invertir en publicidad. La cobertura sobre el total no mide incumplimiento. No todos los campos aplican a todos los tipos.');
 if(pending.length)note(id,'Sin información en este conjunto · '+pending.join(', ')+'.');
}

function inventoryDeadlines({table,note,by,mean,med,days,param},strategy){
 const id='deadlines',speed=1-param('speed')/100,min=param('sample');
 const {wait,from,to,exits=[]}=strategy;
 if(!from||from>to){note(id,'Sin histórico comparable disponible.');return}
 note(id,'Referencia del '+from+' al '+to+'. Objetivo de reducir el promedio de días un '+param('speed')+' %.');
 if(wait?.n>0&&wait.total>=wait.n)note(id,'Entregas SKC · '+wait.n+' de '+wait.total+' con plazo medido. De '+days(wait.days/wait.n)+' a '+days(wait.days/wait.n*speed)+' días. La API no desglosa este plazo contractual por tipo.');
 const matrix=[];
 for(const [reason,group] of by(exits,'reason')){
   const pool=group.map(r=>r.days).filter(Number.isFinite);
   for(const [type,list] of by(group,'type')){
     const a=list.map(r=>r.days).filter(Number.isFinite);
     const baseline=a.length>=min?a:pool;
     matrix.push([type,reason,a.length+' / '+list.length,days(mean(a)),days(med(a)),baseline.length>=min?days(mean(baseline)*speed):'—',a.length>=min?'Tipo':pool.length>=min?'Línea':'Pendiente']);
   }
 }
 if(matrix.length)table(id,'Tipo|Retiro informado|Medibles|Media días|Mediana días|Meta días|Base',matrix);
 else note(id,'Sin retiros comparables para este período.');
 note(id,'Los retiros por arriendo o venta pueden incluir negocios de terceros. Se usa la última salida comercial por referencia. Con menos de '+min+' casos el plazo de la línea sirve solo como guía. Medir cierres de SKC aparte.');
}

function inventorySales({table,note,by,mean,cop,param},strategy){
 if(!$('saleplan'))return;
 const id='saleplan',qty=param('saleqty'),value=strategy.plan?.sales;
 if(!(qty>0&&value>0)){note(id,'Pendiente de presupuesto o número de cierres propuestos.');return}
 const low=param('low'),high=param('upper');
 if(low>=high){note(id,'Revisa los límites del precio de venta.');return}
 const pool=planningStock.filter(r=>r.sale&&r.price>=low&&r.price<=high);
 note(id,qty+' ventas propuestas · '+cop(value)+' presupuestados · promedio requerido '+cop(value/qty)+'.');
 if(!pool.length){note(id,'Sin referencias verificadas dentro del rango.');return}
 note(id,'Oferta al '+strategy.referenceDate+' · '+pool.length+' opciones de '+cop(low)+' a '+cop(high)+'. Hipótesis según la composición de la oferta. No acredita asignación a un consultor ni probabilidad de venta.');
 const groups=by(pool,'type'),counts=distributeInventory(qty,groups.map(([,l])=>l.length));
 const prices=groups.map(([,l])=>mean(l.map(r=>+r.price)));
 const amount=prices.reduce((s,v,i)=>s+v*counts[i],0);
 table(id,'Tipo|Opciones|Precio medio pedido|Cierres guía|Precio medio requerido',groups.map(([t,l],i)=>[t,l.length,cop(prices[i]),counts[i],counts[i]?cop(prices[i]*value/amount):'—']));
 const difference=Math.round(value-amount)
 note(id,difference>0?'Faltan '+cop(difference)+' para cubrir el presupuesto con esta mezcla.':'La mezcla cubre el presupuesto a precios pedidos. Verificar el efecto de las negociaciones.')
 note(id,'Se reparte por peso de cada tipo en la franja. Con precios pedidos medios la mezcla sumaría '+cop(amount)+'. La columna requerida escala esos promedios al presupuesto. Buscar inmuebles del valor adecuado y validar su disponibilidad antes de pautar.');
 if(groups.some(([,l],i)=>counts[i]>l.length||counts[i]&&(prices[i]*value/amount>high||prices[i]*value/amount<low)))note(id,'La franja no cubre la cantidad o el precio requerido de algún tipo. Revisar la selección.');
}
