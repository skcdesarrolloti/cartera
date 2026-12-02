/* Simulador propio del aplicativo. Cálculo puro, sin red ni persistencia. */
(function(root){
  'use strict';
  const valid=n=>typeof n==='number'&&Number.isFinite(n);
  function capital(x){
    if(!x||!['debt','equity','rf','rm','beta','kd','tax','premiums'].every(k=>valid(x[k]))||Object.keys(x).length!==8)return {ok:false,reason:'Completa deuda, patrimonio y todos los supuestos del costo de capital.'};
    if(x.debt<0||x.equity<=0||x.beta<0||x.kd<0||x.tax<0||x.tax>100||x.rm<x.rf)return {ok:false,reason:'Revisa patrimonio positivo, deuda no negativa, beta, tasas y efecto fiscal (0–100%).'};
    const t=x.tax/100,betaL=x.beta*(1+(1-t)*x.debt/x.equity),ke=x.rf+betaL*(x.rm-x.rf)+x.premiums,wd=x.debt/(x.debt+x.equity);
    if(![x.debt+x.equity,betaL,ke,wd,(1-wd)*ke+wd*x.kd].every(valid))return {ok:false,reason:'Los importes exceden el rango de cálculo; revisa las unidades.'};
    return {ok:true,betaL,ke,wacc:(1-wd)*ke+wd*x.kd*(1-t),noTax:(1-wd)*ke+wd*x.kd};
  }
  function npv(flows,rate){return flows.reduce((sum,f,i)=>sum+f/Math.pow(1+rate,i),0);}
  function annualFlows(text){
    if(typeof text!=='string')return [];
    const lines=text.replace(/\r/g,'').split('\n');while(lines.length&&lines.at(-1).trim()==='')lines.pop();
    return lines.map(line=>line.trim()===''?null:Number(line.trim().replace(',','.')));
  }
  function project(investment,flows,rate){
    if(!valid(investment)||investment<=0||!Array.isArray(flows)||!flows.length||flows.length>100||!flows.every(valid)||!valid(rate)||rate<=-100)return {ok:false,reason:'Completa una inversión positiva, hasta 100 flujos anuales válidos y el WACC del ejercicio.'};
    const all=[-investment,...flows],v=npv(all,rate/100);let previous=-1,changes=0;
    if(!valid(v))return {ok:false,reason:'El VPN excede el rango de cálculo. Revisa tasa, plazo e importes.'};
    all.forEach(f=>{if(f===0)return;const sign=Math.sign(f);if(sign!==previous){changes++;previous=sign;}});
    let irr=null;
    if(changes===1){let low=-.9999,high=1,a=npv(all,low),b=npv(all,high);while(b>0&&high<1e6){high*=2;b=npv(all,high);}if(Number.isFinite(a)&&a*b<=0){for(let i=0;i<150;i++){const mid=(low+high)/2,z=npv(all,mid);if(z>0)low=mid;else high=mid;}irr=(low+high)/2*100;}}
    return {ok:true,npv:v,irr,reason:changes>1?'Varios cambios de signo: no se presenta una TIR única. Revisar VPN y escenarios.':(v>0?'VPN positivo bajo estos supuestos; no garantiza rentabilidad ni liquidez.':v<0?'VPN negativo bajo estos supuestos.':'VPN aproximadamente de equilibrio bajo estos supuestos.')};
  }
  function loan(principal,ea,months,charges){
    if(![principal,ea,months,charges].every(valid)||principal<=0||ea<0||!Number.isInteger(months)||months<1||months>600||charges<0)return {ok:false,reason:'Completa capital positivo, EA no negativa, plazo entero de 1–600 meses y cargos no negativos (pueden ser cero).'};
    const monthlyRate=Math.pow(1+ea/100,1/12)-1,payment=monthlyRate===0?principal/months:principal*monthlyRate/(1-Math.pow(1+monthlyRate,-months));
    if(![monthlyRate,payment,payment+charges].every(valid))return {ok:false,reason:'La cuota excede el rango de cálculo. Revisa tasa e importes.'};
    let balance=principal,interest=0;const rows=[];
    for(let month=1;month<=months;month++){const opening=balance,i=opening*monthlyRate,p=month===months?opening:Math.min(opening,payment-i);balance=Math.max(0,opening-p);interest+=i;rows.push({month,opening,principal:p,interest:i,payment:p+i,closing:balance});}
    return {ok:true,payment,charges,monthlyRate,interest,rows};
  }
  const api={capital,project,loan,annualFlows};if(typeof module==='object'&&module.exports)module.exports=api;else root.FinancingSimulator=api;
})(typeof window==='object'?window:globalThis);
