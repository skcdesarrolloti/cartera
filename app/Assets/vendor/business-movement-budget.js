(()=>{'use strict';let dirty=false;const form=document.getElementById('plan-form');
function open(key){for(const b of document.querySelectorAll('[data-tab]')){const active=b.dataset.tab===key;b.setAttribute('aria-selected',String(active));b.classList.toggle('btn-primary',active);b.classList.toggle('btn-outline-primary',!active);}for(const p of document.querySelectorAll('[role=tabpanel]'))p.hidden=p.id!=='pane-'+key;const u=new URL(location.href);u.searchParams.set('tab',key);history.replaceState(null,'',u);}
for(const b of document.querySelectorAll('[data-tab]'))b.addEventListener('click',()=>open(b.dataset.tab));
for(const a of document.querySelectorAll('[data-open]'))a.addEventListener('click',e=>{e.preventDefault();open(a.dataset.open);});
document.getElementById('history-year')?.addEventListener('change',e=>{for(const p of document.querySelectorAll('[data-history-year]'))p.hidden=p.dataset.historyYear!==e.target.value;});
document.getElementById('planning-mode')?.addEventListener('change',e=>{for(const p of document.querySelectorAll('[data-manual-inputs]'))p.hidden=e.target.value!=='manual';document.getElementById('model-comparisons').open=e.target.value==='manual';});
form?.addEventListener('input',()=>{dirty=true;document.getElementById('edit-status').textContent='Cambios sin calcular ni guardar. Pulsa Calcular meta necesaria.';});
form?.addEventListener('submit',()=>{dirty=false;});
document.getElementById('refresh-form')?.addEventListener('submit',e=>{if(dirty&&!confirm('Actualizar históricos descartará los cambios de meta que no hayas guardado. ¿Continuar?'))e.preventDefault();else dirty=false;});
window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue='';}});
})();
