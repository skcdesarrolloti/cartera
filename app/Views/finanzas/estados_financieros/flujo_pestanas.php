<div class="nav nav-tabs mb-3 screen-only" role="tablist" aria-label="Secciones de Flujo de caja" id="flujo-pestanas">
<button class="nav-link" id="flujo-academia-tab" role="tab" type="button" aria-selected="false" aria-controls="flujo-academia-panel" tabindex="-1" data-fc-tab="academia">Academia</button>
<button class="nav-link active" id="flujo-resultados-tab" role="tab" type="button" aria-selected="true" aria-controls="flujo-resultados-panel" data-fc-tab="resultados">1. Flujos de efectivo · cifras y gráficas</button>
<button class="nav-link" id="flujo-disponible-tab" role="tab" type="button" aria-selected="false" aria-controls="flujo-disponible-panel" tabindex="-1" data-fc-tab="disponible">2. Caja disponible</button>
</div>
<?php require __DIR__ . '/flujo_academia.php'; ?>
<script>
document.addEventListener('DOMContentLoaded',function(){
 const tabs=Array.from(document.querySelectorAll('[data-fc-tab]'));
 const keys=tabs.map(t=>t.dataset.fcTab);
 const show=function(key,update){if(!keys.includes(key))key='resultados';tabs.forEach(t=>{const active=t.dataset.fcTab===key;t.classList.toggle('active',active);t.setAttribute('aria-selected',String(active));t.tabIndex=active?0:-1;});keys.forEach(k=>{const panel=document.getElementById('flujo-'+k+'-panel');if(panel)panel.hidden=k!==key;});if(update)history.replaceState(null,'',location.pathname+location.search+'#flujo-'+key);requestAnimationFrame(()=>window.dispatchEvent(new Event('resize')));};
 tabs.forEach((tab,i)=>{tab.addEventListener('click',()=>show(tab.dataset.fcTab,true));tab.addEventListener('keydown',e=>{let n=i;if(e.key==='ArrowRight')n=(i+1)%tabs.length;else if(e.key==='ArrowLeft')n=(i-1+tabs.length)%tabs.length;else if(e.key==='Home')n=0;else if(e.key==='End')n=tabs.length-1;else return;e.preventDefault();show(tabs[n].dataset.fcTab,true);tabs[n].focus();});});
 const fromHash=()=>show(location.hash.replace('#flujo-',''),false);window.addEventListener('hashchange',fromHash);fromHash();
});
</script>
