(function(root,factory){if(typeof module==='object'&&module.exports)module.exports=factory();else root.CajaDisponible=factory();})(typeof globalThis!=='undefined'?globalThis:this,function(){
'use strict';
function evaluate(input){
 const n={};
 for(const key of ['cash','third','restricted','commitments','minimum']){
  const v=input[key];
  if(typeof v!=='number'||!Number.isFinite(v)||v<0||v>1e12)throw new Error('Completa importes válidos, incluidos los ceros confirmados. Vacío no equivale a cero.');
  n[key]=Math.round(v*100);
 }
 if(n.third>n.cash)throw new Error('Los fondos de terceros contenidos en este efectivo no pueden superar el saldo. Las obligaciones sin respaldo se investigan aparte.');
 const own=n.cash-n.third;
 if(n.restricted>own)throw new Error('Las restricciones propias superan la caja propia identificada. Revisa si duplicaste fondos de terceros u obligaciones.');
 const unrestricted=own-n.restricted,afterPayments=unrestricted-n.commitments;
 return {own:own/100,unrestricted:unrestricted/100,afterPayments:afterPayments/100,margin:(afterPayments-n.minimum)/100};
}
function horizon(cut,days){
 if(!/^\d{4}-(0[1-9]|1[0-2])$/.test(cut)||![7,15,30].includes(days))return null;
 const [year,month]=cut.split('-').map(Number),start=new Date(Date.UTC(year,month,1)),end=new Date(start);
 end.setUTCDate(end.getUTCDate()+days-1);
 return {from:start.toISOString().slice(0,10),to:end.toISOString().slice(0,10)};
}
if(typeof document!=='undefined')document.addEventListener('DOMContentLoaded',function(){
 const form=document.getElementById('ca-review-form');if(!form)return;
 const get=key=>document.getElementById('ca-'+key),money=v=>'$'+new Intl.NumberFormat('es-CO',{minimumFractionDigits:2,maximumFractionDigits:2}).format(v);
 const diagnosis=get('diagnosis'),bridge=get('bridge');
 const resetCards=()=>{for(const key of ['own','commitments','margin'])get('card-'+key).textContent='Pendiente de identificar';document.querySelectorAll('[data-ca-card-note]').forEach(el=>el.textContent='Faltan soportes y revisión.');bridge.hidden=true;};
 let lastDays=get('days').value;
 function refresh(){
  resetCards();
  const interval=horizon(form.dataset.cut,Number(get('days').value));
  get('horizon').textContent=interval?'Del '+interval.from+' al '+interval.to+'. Horizonte de consulta; no es una política de reserva.':'Selecciona un mes concreto en el filtro principal para definir el intervalo.';
  if(form.dataset.cash===''||!interval){diagnosis.textContent='Pendiente: falta un saldo con detalle consistente o un mes concreto de consulta.';return;}
  try{
   const input={cash:Number(form.dataset.cash)};
   for(const key of ['third','restricted','commitments','minimum']){
    const el=get(key);if(el.value.trim()===''||!el.validity.valid)throw new Error('Pendiente: completa los cuatro importes. Un cero también requiere revisión y soporte.');
    input[key]=el.valueAsNumber;
    if(get(key+'-source').value.trim()==='')throw new Error('Pendiente: indica soporte y fecha para cada importe, incluso si es cero.');
   }
   if(!get('confirm').checked)throw new Error('Pendiente: confirma la revisión del saldo, la separación y que no duplicaste deducciones.');
   const r=evaluate(input);
   get('card-own').textContent=money(r.own);get('card-commitments').textContent=money(input.commitments);get('card-margin').textContent=money(r.margin);
   document.querySelectorAll('[data-ca-card-note]').forEach(el=>el.textContent='Ejercicio provisional · datos declarados, sin guardar.');
   const verdict=r.afterPayments<0?'Los fondos propios sin restricciones no alcanzan para los pagos declarados: faltan '+money(-r.afterPayments)+', antes de conservar la reserva.':r.margin<0?'Los pagos declarados se cubren aritméticamente, pero faltan '+money(-r.margin)+' para conservar la reserva mínima.':'Después de los pagos declarados y la reserva queda un margen de '+money(r.margin)+'.';
   diagnosis.textContent=verdict+' No incorpora cobros futuros ni certifica disponibilidad bancaria. La conciliación histórica y los soportes siguen sujetos a revisión; no autoriza pagos ni dividendos.';
   bridge.textContent='Efectivo '+money(input.cash)+' − terceros '+money(input.third)+' = caja propia '+money(r.own)+'. Menos restricciones '+money(input.restricted)+' = propia sin restricciones '+money(r.unrestricted)+'. Menos pagos '+money(input.commitments)+' ('+interval.from+' a '+interval.to+') = '+money(r.afterPayments)+'. Menos reserva '+money(input.minimum)+' = margen '+money(r.margin)+'.';bridge.hidden=false;
  }catch(error){diagnosis.textContent=error.message;}
 }
 form.addEventListener('submit',e=>e.preventDefault());
 form.addEventListener('input',refresh);
 form.addEventListener('change',function(){if(lastDays!==get('days').value){lastDays=get('days').value;get('commitments').value='';get('commitments-source').value='';get('confirm').checked=false;}refresh();});
 form.addEventListener('reset',()=>setTimeout(()=>{lastDays=get('days').value;refresh();},0));refresh();
});
return {evaluate,horizon};
});
