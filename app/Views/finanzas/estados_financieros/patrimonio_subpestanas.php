<style>
  [data-patrimonio-panel][hidden] { display: none !important; }
  #patrimonio-subpestanas .nav-link { text-align: left; }
  @media print {
    [data-patrimonio-panel="estado"], [data-patrimonio-panel="estado"][hidden] { display: block !important; }
    [data-patrimonio-panel="analisis"] { display: none !important; }
  }
</style>
<div class="nav nav-tabs mb-3 screen-only" id="patrimonio-subpestanas" role="tablist" aria-label="Secciones del estado de cambios en el patrimonio">
  <button class="nav-link active" id="patrimonio-estado-tab" type="button" role="tab" aria-selected="true" aria-controls="patrimonio-estado-panel" tabindex="0" data-patrimonio-tab="estado">Estado de cambios en el patrimonio</button>
  <button class="nav-link" id="patrimonio-analisis-tab" type="button" role="tab" aria-selected="false" aria-controls="patrimonio-analisis-panel" tabindex="-1" data-patrimonio-tab="analisis">Análisis del patrimonio y distribución de utilidades</button>
</div>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const tablist = document.getElementById('patrimonio-subpestanas');
    if (!tablist) return;
    const tabs = Array.from(tablist.querySelectorAll('[data-patrimonio-tab]'));
    const panels = Array.from(document.querySelectorAll('[data-patrimonio-panel]'));
    const show = function (key, updateHash) {
      if (!tabs.some(tab => tab.dataset.patrimonioTab === key)) key = 'estado';
      tabs.forEach(function (tab) {
        const selected = tab.dataset.patrimonioTab === key;
        tab.classList.toggle('active', selected);
        tab.setAttribute('aria-selected', selected ? 'true' : 'false');
        tab.tabIndex = selected ? 0 : -1;
      });
      panels.forEach(panel => { panel.hidden = panel.dataset.patrimonioPanel !== key; });
      if (updateHash) history.replaceState(null, '', key === 'analisis' ? '#patrimonio-analisis' : '#patrimonio-estado');
      // Chart.js vuelve a medir sus graficas al regresar al informe.
      requestAnimationFrame(() => window.dispatchEvent(new Event('resize')));
    };
    tabs.forEach(function (tab, index) {
      tab.addEventListener('click', () => show(tab.dataset.patrimonioTab, true));
      tab.addEventListener('keydown', function (event) {
        let next = index;
        if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
        else if (event.key === 'ArrowLeft') next = (index + tabs.length - 1) % tabs.length;
        else if (event.key === 'Home') next = 0;
        else if (event.key === 'End') next = tabs.length - 1;
        else return;
        event.preventDefault();
        show(tabs[next].dataset.patrimonioTab, true);
        tabs[next].focus();
      });
    });
    document.querySelectorAll('[data-patrimonio-volver]').forEach(button => {
      button.addEventListener('click', function () {
        show('estado', true);
        tabs[0].focus();
        document.getElementById('patrimonio-conciliacion')?.scrollIntoView({ block: 'start' });
      });
    });
    const fromHash = () => show(location.hash === '#patrimonio-analisis' ? 'analisis' : 'estado', false);
    window.addEventListener('hashchange', fromHash);
    fromHash();
  });
</script>
