/* Ejercicios independientes. Ninguna función consulta red ni guarda datos. */
(function(root,factory){
  const api=factory(typeof module==='object'&&module.exports?require('./financing-simulator.js'):root.FinancingSimulator);
  if(typeof module==='object'&&module.exports)module.exports=api;else root.FinancingDecisions=api;
})(typeof window==='object'?window:globalThis,function(math){
  'use strict';
  const valid=n=>typeof n==='number'&&Number.isFinite(n);
  const fail=reason=>({ok:false,reason});
  function weightedDebtCost(rows){
    if(!Array.isArray(rows)||!rows.length)return fail('Completa al menos un crédito; sin información no equivale a deuda cero.');
    let balance=0,total=0;
    for(const row of rows){
      if(!row||![row.balance,row.rate].every(valid)||row.balance<0||row.rate<0)return fail('Cada crédito utilizado necesita saldo no negativo y costo anual antes de impuestos.');
      balance+=row.balance;total+=row.balance*row.rate;
    }
    if(balance<=0||![balance,total].every(valid))return fail('No hay saldo positivo válido para ponderar Kd.');
    return {ok:true,balance,rate:total/balance};
  }
  function factors(x){
    const labels={tes:'rendimiento soberano',spread:'spread soberano',erp:'prima de mercado',volatility:'volatilidad relativa',beta:'Beta U',debt:'deuda D',equity:'patrimonio E',kd:'Kd',tax:'efecto fiscal T',size:'prima tamaño',specific:'prima específica'};
    const missing=Object.keys(labels).filter(k=>!x||!valid(x[k]));
    if(missing.length)return fail(missing.length===11?'Completa todos los insumos de los factores. Un espacio vacío no es cero.':'Faltan o son inválidos: '+missing.map(k=>labels[k]).join(', ')+'. Los vacíos no se sustituyen por cero.');
    if(x.spread<0||x.erp<0||x.volatility<=0||x.size<0||x.specific<0)return fail('Revisa spread, prima de mercado, volatilidad y primas adicionales no negativas.');
    const rf=x.tes-x.spread,rm=rf+x.erp,country=x.spread*x.volatility;
    const capital=math.capital({debt:x.debt,equity:x.equity,rf,rm,beta:x.beta,kd:x.kd,tax:x.tax,premiums:country+x.size+x.specific});
    if(!capital.ok)return capital;
    return {ok:true,rf,rm,erp:rm-rf,country,...capital};
  }
  function valuation(x,capital){
    if(!x||!['firm','equity'].includes(x.flowType)||!['same','different'].includes(x.risk))return fail('Elige para quién son los flujos y si el proyecto tiene riesgo comparable.');
    const rate=x.risk==='different'?x.specificRate:capital&&capital.ok?(x.flowType==='firm'?capital.wacc:capital.ke):null;
    const p=math.project(x.investment,x.flows,rate);
    if(!p.ok)return fail(x.risk==='different'&&!valid(rate)?'Para otro sector o riesgo, introduce una tasa específica sustentada. No se copia el WACC de la empresa.':p.reason);
    return {...p,rate,basis:x.flowType==='firm'?'Flujos libres para la empresa (FCFF)':'Flujos para los accionistas (FCFE)',rateOrigin:x.risk==='different'?'Tasa específica del supuesto':x.flowType==='firm'?'WACC del ejercicio':'Ke del ejercicio'};
  }
  function capacity(x){
    if(!x||!['ownCash','reserve','target','investment','newPrincipal'].every(k=>valid(x[k]))||x.ownCash<0||x.reserve<0||x.target<1||x.investment<0||x.newPrincipal<0)return fail('Completa caja propia, reserva, meta de cobertura (al menos 1), inversión y crédito nuevo (puede ser cero).');
    if(!Array.isArray(x.months)||x.months.length!==12||!x.months.every(r=>r&&valid(r.cfads)&&valid(r.existingDebt)&&r.existingDebt>=0))return fail('Completa los 12 meses: caja disponible antes de deuda y pagos de deuda existente. Los meses vacíos no se completan con cero.');
    let loan=null,upfront=0;
    if(x.newPrincipal>0){
      if(!valid(x.upfront)||x.upfront<0||x.upfront>=x.newPrincipal)return fail('Los cargos iniciales deben estar informados, ser no negativos y menores al desembolso.');
      loan=math.loan(x.newPrincipal,x.loanRate,x.loanMonths,x.monthlyCharges);if(!loan.ok)return loan;upfront=x.upfront;
    }
    const initialCash=x.ownCash+x.newPrincipal-upfront-x.investment;
    let cash=initialCash,sumCfads=0,sumService=0,minCash=initialCash,minimumCoverage=null,minQuota=Infinity;
    const rows=x.months.map((m,i)=>{
      const opening=cash;
      const newService=loan&&i<loan.rows.length?loan.rows[i].payment+loan.charges:0;
      const service=m.existingDebt+newService;cash+=m.cfads-service;sumCfads+=m.cfads;sumService+=service;minCash=Math.min(minCash,cash);
      const coverage=service>0?m.cfads/service:null;
      if(coverage!==null)minimumCoverage=minimumCoverage===null?coverage:Math.min(minimumCoverage,coverage);
      const rawHeadroom=m.cfads/x.target-m.existingDebt;minQuota=Math.min(minQuota,rawHeadroom);
      return {month:i+1,opening,cfads:m.cfads,existingDebt:m.existingDebt,newService,service,closing:cash,coverage,rawHeadroom,reserveGap:cash-x.reserve};
    });
    if(![initialCash,cash,sumCfads,sumService,minCash,minQuota].every(valid))return fail('Los importes exceden el rango de cálculo.');
    return {ok:true,initialCash,closing:cash,minCash,minimumCoverage,coverage:sumService>0?sumCfads/sumService:null,additionalQuota:Math.max(0,minQuota),existingCoverageShortfall:minQuota<0,reserveShortfall:Math.max(0,x.reserve-minCash),firstReserveBreach:initialCash<x.reserve?0:(rows.find(r=>r.closing<x.reserve)?.month??null),meetsTarget:minimumCoverage===null?true:minimumCoverage>=x.target,rows,loanHorizonBeyondYear:loan?loan.rows.length>12:false};
  }
  function stress(x){
    const base=capacity(x);if(!base.ok)return base;
    return capacity({...x,loanRate:valid(x.loanRate)?x.loanRate+3:x.loanRate,months:x.months.map(m=>({...m,cfads:m.cfads>=0?m.cfads*.8:m.cfads*1.2}))});
  }
  return {weightedDebtCost,factors,valuation,capacity,stress};
});
