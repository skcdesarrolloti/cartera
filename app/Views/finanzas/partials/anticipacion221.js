function planAhead221(start,history,plans,share,ready){
 const first=Date.parse(start+'T00:00:00Z'),day=86400000;
 const date=i=>new Date(first+i*day);
 const result=[];
 for(const horizon of [30,60,90]){
   const sums={search:0,need:0,capture:0,deal:0};
   let refCapture=false,refDeal=false,single=false;
   const until=date(horizon-1);
   if(until.getUTCFullYear()!==2027){result.push({horizon,outside:true});continue}
   for(let i=0;i<horizon;i++){
     const d=date(i),m=d.getUTCMonth()+1,days=new Date(Date.UTC(2027,m,0)).getUTCDate();
     const values=[history[2025]?.[m],history[2026]?.[m]].filter(Number.isFinite);
     if(values.length===1)single=true;
     const p=plans[m]||{};
     const fields={...p,search:values.length?values.reduce((a,b)=>a+b,0)/values.length:null};
     refCapture ||= p.captureRef;refDeal ||= p.dealRef;
     for(const key of Object.keys(sums)){
       const v=fields[key];
       if(!Number.isFinite(v)||v<0)sums[key]=null;
       else if(sums[key]!==null)sums[key]+=v/days;
     }
   }
   for(const k in sums)if(sums[k]!==null)sums[k]=Math.round(sums[k]+1e-8);
   const {search,need,capture,deal}=sums;
   const referrals=capture===null?null:Math.round(capture*share/100);
   result.push({horizon,until:until.toISOString().slice(0,10),...sums,refCapture,refDeal,single,referrals,
     direct:capture===null?null:capture-referrals,gap:need===null||search===null?null:Math.max(0,need-search),
     inventory:Number.isFinite(ready)&&deal!==null&&capture!==null?ready+capture-deal:null});
 }
 return result;
}
