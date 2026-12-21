<style>
#intel-toggle,#intel-close{display:none}
@media screen{
 #intel-sidebar{height:100dvh;position:sticky;top:0;overflow:auto;overscroll-behavior:contain}
 #intel-sidebar .skc-tree a[aria-current]{box-shadow:inset 3px 0 #90e4d5;font-weight:700}
}
@media screen and (max-width:1050px){
 #intel-close{display:block;position:sticky;top:0;z-index:1;width:100%}
 .shell{display:block}
 #intel-toggle{display:block;margin:10px 10px 0}
 #intel-sidebar{display:none}
 #intel-sidebar.expanded{display:block;position:fixed;z-index:9999;inset:0 auto 0 0;width:min(310px,92vw);box-shadow:0 0 0 100vmax #102c4655}
 #intel-sidebar .skc-tree a{padding-block:12px}
}
@media print{#intel-sidebar{display:none}}
</style>
<button id="intel-toggle" type="button" aria-expanded="false" aria-controls="intel-sidebar">☰ Menú</button>
<aside id="intel-sidebar" aria-label="Navegación principal">
<button type="button" id="intel-close">Cerrar menú</button>
<a class="menu-link sidebar-title" href="<?= $h($base) ?>/finanzas/dashboard">SKC · Gestión financiera</a>
<?php require dirname(__DIR__,2).'/dashboard/partials/legacy_sidebar_menu.php'; ?>
</aside>
<script>
(()=>{
 const side=document.getElementById('intel-sidebar'),toggle=document.getElementById('intel-toggle');
 const active=side.querySelector('.skc-tree a[aria-current]');
 function center(){
   if(active&&side.clientHeight)side.scrollTop+=active.getBoundingClientRect().top-side.getBoundingClientRect().top-side.clientHeight/2;
 }
 function setOpen(open){
   side.classList.toggle('expanded',open);
   toggle.setAttribute('aria-expanded',String(open));
   if(open){center();active?.focus({preventScroll:true})}
   else toggle.focus({preventScroll:true});
 }
 document.getElementById('intel-close').onclick=()=>setOpen(false);
 toggle.onclick=()=>setOpen(true);
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&side.classList.contains('expanded'))setOpen(false)});
 document.addEventListener('click',e=>{
   if(side.classList.contains('expanded')&&!side.contains(e.target)&&!toggle.contains(e.target)){
     e.preventDefault();e.stopPropagation();setOpen(false);
   }
 },true);
 window.addEventListener('DOMContentLoaded',center);
})();
</script>
