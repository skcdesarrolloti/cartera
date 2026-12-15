(()=>{'use strict';
const sources=JSON.parse(document.getElementById('collection-data').textContent),form=document.getElementById('collection-form'),rows=[...document.querySelectorAll('#collection-months tbody tr')];
const numeric=v=>v!==null&&v!==undefined&&v!==''&&Number.isFinite(Number(v))?Number(v):null;
const round=v=>Math.round((v+Number.EPSILON)*100)/100;
const money=v=>v===null?'Pendiente':new Intl.NumberFormat('es-CO',{style:'currency',currency:'COP',minimumFractionDigits:2}).format(v);
const percent=v=>v===null?'Pendiente':new Intl.NumberFormat('es-CO',{maximumFractionDigits:2}).format(v)+' %';
function collect(){const plan={foundation:document.getElementById('foundation').value,months:{}};for(const row of rows){const p={};for(const input of row.querySelectorAll('[data-field]'))p[input.dataset.field]=input.dataset.field==='observations'?input.value:numeric(input.value);plan.months[row.dataset.month]=p;}return plan;}
function update(){const p=collect(),calc={};for(const row of rows){const m=row.dataset.month,v=p.months[m],b=numeric(sources.billing[m]),current=b===null||v.current_pct===null?null:round(b*v.current_pct/100),recovery=v.recovery,total=current===null||recovery===null?null:round(current+recovery),first=b===null||v.first_pct===null?null:round(b*v.first_pct/100);calc[m]={billing:b,current,recovery,total,first,effectiveness:b===null||b===0||total===null?null:100*total/b,portfolio:null,portfolio_ratio:null,income:numeric(sources.income[m]),entries_canon:numeric(sources.commercial[m]?.entries_canon),entries_count:numeric(sources.commercial[m]?.entries_count)};
const firstInput=row.querySelector('[data-field="first_pct"]');firstInput.setCustomValidity(v.first_pct!==null&&v.current_pct!==null&&v.first_pct>v.current_pct?'Primera fecha no puede superar el cobro corriente.':'');
for(const cell of row.querySelectorAll('[data-result]')){const value=calc[m][cell.dataset.result];cell.textContent=money(value);cell.classList.toggle('pending',value===null||cell.dataset.result==='total');}}
const sum=k=>Object.values(calc).every(r=>r[k]!==null)?round(Object.values(calc).reduce((a,r)=>a+r[k],0)):null;
for(const cell of document.querySelectorAll('[data-kpi]')){const k=cell.dataset.kpi;let value;if(cell.dataset.m==='annual'){if(k==='portfolio'||k==='portfolio_ratio')value=null;else if(k==='effectiveness'){const b=sum('billing'),t=sum('total');value=b===null||b===0||t===null?null:100*t/b;}else value=sum(k);}else value=calc[cell.dataset.m][k];cell.textContent=k==='effectiveness'||k==='portfolio_ratio'?percent(value):k==='entries_count'?(value===null?'Pendiente':String(value)):money(value);cell.classList.toggle('pending',value===null||['total','effectiveness','first'].includes(k));}
document.getElementById('annual-total').textContent=money(sum('total'));return p;}
form.addEventListener('input',()=>{update();document.getElementById('dirty').textContent='Cambios sin guardar. Revisa y guarda para conservarlos.';window.collectionDirty=true;});
form.addEventListener('submit',()=>{document.getElementById('payload').value=JSON.stringify(update());window.collectionDirty=false;});
window.addEventListener('beforeunload',e=>{if(window.collectionDirty){e.preventDefault();e.returnValue='';}});
for(const button of document.querySelectorAll('[data-step]'))button.addEventListener('click',()=>{for(const pane of document.querySelectorAll('[data-pane]'))pane.hidden=pane.dataset.pane!==button.dataset.step;for(const b of document.querySelectorAll('[data-step]')){b.classList.toggle('btn-primary',b===button);b.classList.toggle('btn-outline-primary',b!==button);}});
update();
})();
