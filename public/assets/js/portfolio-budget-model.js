/* Monthly portfolio projection: shared by the calculator and independent boundary tests. */
(function(root){'use strict';
const round=v=>Math.round((v+Number.EPSILON)*100)/100;
function resolveOpening(settings,proposal){const candidate=proposal.candidate??null;let value=settings.opening,kind=value===null?'pending':'estimate',source=settings.opening_source;
if(settings.opening_mode==='auto'&&candidate!==null&&(candidate.value>0||candidate.fingerprint!==(settings.opening_baseline??''))){value=candidate.value;kind='real';source='Cierre diciembre '+proposal.year+' cargado: Saldos de Cartera · registro '+candidate.id+' · actualizado '+candidate.updated_at+'. Registro real pendiente de conciliación documental.';}
return {value,kind,source};}
function calculate(settings,rows){const out={};let opening=settings.opening;
for(let m=1;m<=12;m++){const v=settings.months[m],b=rows[m].billing,r=rows[m].total,excluded=v.excluded_receipts,adjustment=v.adjustments;let warning='';
const difference=b===null||r===null?null:round(b-r);
if(r!==null&&excluded!==null&&excluded>r)warning='Las exclusiones superan el recaudo total.';
const applied=!settings.scope_confirmed||r===null||excluded===null||warning!==''?null:round(r-excluded);
const movement=b===null||applied===null||adjustment===null?null:round(b-applied+adjustment);
let closing=opening===null||movement===null?null:round(opening+movement);
if(closing!==null&&closing<0){warning='Saldo negativo: revisar anticipos, aplicaciones y ajustes; no se arrastra como cartera.';closing=null;}
out[m]={opening,billing:b,total:r,difference,excluded_receipts:excluded,applied,adjustments:adjustment,movement,closing,warning};opening=closing;}
const values=Object.values(out).map(r=>r.closing),movements=Object.values(out).map(r=>r.movement);
return {months:out,closing:out[12].closing,variation:movements.every(v=>v!==null)?round(movements.reduce((a,b)=>a+b,0)):null,average:values.every(v=>v!==null)?round(values.reduce((a,b)=>a+b,0)/12):null};}
if(typeof module==='object'&&module.exports)module.exports={calculate,resolveOpening};else root.CollectionPortfolioModel={calculate,resolveOpening};
})(globalThis);
