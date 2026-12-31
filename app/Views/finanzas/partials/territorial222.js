function distribute222(segments,stock,start,days,gap,minimum){
 const rows=[],totals=new Map(),peaks=new Map(),weights={};
 for(let i=0;i<days;i++){
   const d=new Date(Date.parse(start+'T00:00:00Z')+i*86400000);
   const key='2026-'+d.toISOString().slice(5,7);
   weights[key]=(weights[key]||0)+1/new Date(Date.UTC(2026,d.getUTCMonth()+1,0)).getUTCDate();
 }
 for(const [key,s] of Object.entries(segments)){
   const count=Object.entries(weights).reduce((sum,[m,w])=>sum+w*(s.months[m]||0),0);
   if(!count)continue;
   const ready=stock[key]?.ready||0;
   rows.push({...s,count,ready,extra:0});
   totals.set(s.zone,(totals.get(s.zone)||0)+count);
   peaks.set(s.zone,Math.max(peaks.get(s.zone)||0,count));
 }
 const selected=rows.filter(r=>r.zone.toLowerCase()!=='turbaco'&&totals.get(r.zone)+1e-8>=minimum&&
   (r.count===peaks.get(r.zone)||r.count+1e-8>=5&&r.count>=totals.get(r.zone)*.2));
 const reserve=Math.round(gap*.2);
 let pending=0;
 for(const [available,n] of [[true,gap-reserve],[false,reserve]]){
   const group=selected.filter(r=>(r.ready>=3)===available);
   const total=group.reduce((sum,r)=>sum+r.count,0);
   if(!total){pending+=n;continue}
   let left=n;
   for(const r of group){
     const quota=n*r.count/total;
     r.extra=Math.floor(quota);r.rem=quota-r.extra;left-=r.extra;
   }
   group.sort((a,b)=>b.rem-a.rem||b.count-a.count||a.zone.localeCompare(b.zone,'es'));
   for(let i=0;i<left;i++)group[i].extra++;
 }
 return {rows:selected.sort((a,b)=>b.extra-a.extra||b.count-a.count),pending};
}
