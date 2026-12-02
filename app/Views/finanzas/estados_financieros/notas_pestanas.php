<style>
  [id^="notes-panel-"][hidden]{display:none!important;}
  .notes-note{scroll-margin-top:160px;}
  .notes-note summary{cursor:pointer;}
  .notes-note[open]{border-color:#0d6efd!important;}
  .notes-workspace-tabs{display:flex;gap:.5rem;flex-wrap:wrap;}
</style>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <div class="notes-workspace-tabs" role="tablist" aria-label="Secciones del informe de notas">
    <?php foreach(['resumen'=>$selectedQuarter===4?'Resumen del cierre anual':'Resumen del trimestre','notas'=>'Notas del período','documento'=>'Preparar documento']as$notePanel=>$notePanelLabel): ?>
      <button type="button" id="notes-tab-<?php echo $notePanel; ?>" class="btn <?php echo $notePanel==='resumen'?'btn-primary':'btn-outline-primary'; ?>" role="tab" aria-controls="notes-panel-<?php echo $notePanel; ?>" aria-selected="<?php echo $notePanel==='resumen'?'true':'false'; ?>" data-notes-panel="<?php echo $notePanel; ?>"><?php echo $h($notePanelLabel); ?></button>
    <?php endforeach; ?>
  </div>
  <span class="small text-muted"><?php echo (int)($notesSummary['total']??0); ?> notas · <?php echo $h('T'.$selectedQuarter.' '.$selectedYear); ?></span>
</div>
<script>
document.addEventListener('DOMContentLoaded',function(){
  const tabs=Array.from(document.querySelectorAll('[data-notes-panel]'));
  function showPanel(key){
    tabs.forEach(function(tab){
      const active=tab.dataset.notesPanel===key;
      tab.setAttribute('aria-selected',active?'true':'false');
      tab.classList.toggle('btn-primary',active);tab.classList.toggle('btn-outline-primary',!active);
      tab.tabIndex=active?0:-1;
      document.getElementById('notes-panel-'+tab.dataset.notesPanel).hidden=!active;
    });
  }
  tabs.forEach(function(tab,index){
    tab.addEventListener('click',function(){showPanel(tab.dataset.notesPanel);});
    tab.addEventListener('keydown',function(event){
      if(!['ArrowLeft','ArrowRight','Home','End'].includes(event.key))return;
      event.preventDefault();
      const next=event.key==='Home'?0:event.key==='End'?tabs.length-1:(index+(event.key==='ArrowRight'?1:-1)+tabs.length)%tabs.length;
      showPanel(tabs[next].dataset.notesPanel);tabs[next].focus();
    });
  });
  function openNote(){
    if(!/^#nota-\d+$/.test(location.hash))return;
    const note=document.getElementById(location.hash.slice(1));if(!note)return;
    showPanel('notas');note.open=true;note.scrollIntoView({block:'start'});
  }
  document.querySelectorAll('#notas-indice a[href^="#nota-"]').forEach(function(link){
    link.addEventListener('click',function(){
      const note=document.getElementById(link.getAttribute('href').slice(1));
      if(note){showPanel('notas');note.open=true;}
    });
  });
  window.addEventListener('hashchange',openNote);showPanel('resumen');openNote();
});
</script>
