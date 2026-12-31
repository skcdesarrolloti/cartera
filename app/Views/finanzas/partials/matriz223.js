// Pesos relativos del escenario de medios T1. El único total viene de 2.2.1.
const mediaPlan223=['Finca Raíz','Aviso','Referido','Sitio Web','Cien Cuadras','WhatsApp','Proppit','Mercado libre'];
function shares223(total,weights){
 const base=weights.reduce((a,b)=>a+b,0);
 const counts=weights.map(w=>Math.floor(total*w/base));
 const ranks=weights.map((w,i)=>({i,rest:total*w%base})).sort((a,b)=>b.rest-a.rest);
 const left=total-counts.reduce((a,b)=>a+b,0);
 for(let k=0;k<left;k++)counts[ranks[k].i]++;
 return counts;
}
function matrix223(dist,history,sales){
 const sum=ns=>ns.reduce((a,b)=>a+b,0);
 const weights=sales?[8,4,3,3,5,4,2,3]:[97,78,80,24,23,21,14,14];
 const rows=dist.rows.filter(r=>r.extra>0);
 const total=sum(rows.map(r=>r.extra))+dist.pending;
 const targets=shares223(total,weights);
 const ready=shares223(sum(rows.filter(r=>r.ready>=3).map(r=>r.extra)),targets.map(n=>total?n:1));
 const key=s=>s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').trim().replace(/\s+/g,' ').replace(/^castillo grande$/,'castillogrande');
 const results=[];
 for(const open of [true,false]){
   const columns=targets.map((n,j)=>open?ready[j]:n-ready[j]);
   const stage=rows.filter(r=>(r.ready>=3)===open);
   if(!stage.length)continue;
   const profiles=stage.map(r=>{
     const region=key(r.zone);
     const info=mediaPlan223.map(m=>{
       const old=history[0]?.[region]?.channels[m]?.n||0;
       const now=history[1]?.[region]?.channels[m];
       const n=now?.n||0,won=now?.firstWon||0;
       return {old,n,won,weight:0.25+old*.25+n+(sales?0:won*3)};
     });
     return {...r,info,cells:info.map(v=>v.weight)};
   });
   // Ajuste proporcional iterativo con márgenes fijos. Conservar ceros de columna.
   for(let step=0;step<50;step++){
     for(const p of profiles){
       const factor=p.extra/sum(p.cells);
       p.cells=p.cells.map(v=>v*factor);
     }
     columns.forEach((n,j)=>{
       const factor=n?n/sum(profiles.map(p=>p.cells[j])):0;
       for(const p of profiles)p.cells[j]*=factor;
     });
   }
   const remaining=columns.slice(),fractions=[];
   profiles.forEach((p,i)=>{
     p.left=p.extra;
     p.cells=p.cells.map((v,j)=>{
       const floor=Math.min(Math.floor(v),remaining[j],p.left);
       remaining[j]-=floor;p.left-=floor;
       fractions.push({i,j,f:v-floor});
       return floor;
     });
   });
   fractions.sort((a,b)=>b.f-a.f);
   while(sum(remaining)>0){
     for(const {i,j} of fractions){
       const p=profiles[i];
       if(p.left&&remaining[j]){p.cells[j]++;p.left--;remaining[j]--}
     }
   }
   results.push(...profiles);
 }
 return {results,targets,total};
}
