<?php
$goalIndex=[
 'objetivos-mercadeo'=>'1.1 Crecimiento y metas',
 'origen-metas'=>'1.2 Origen de oportunidades',
 'presupuesto-portales'=>'1.3 Portales y publicidad',
 'revision-mercadeo'=>'1.4 Resultados de empresa',
 'gestion-metas'=>'1.5 Valoración de Mercadeo',
 'programas-metas'=>'1.6 Indicadores por programa',
];
if(!empty($mayUpdate)&&empty($personalLine))$goalIndex['kpi-descartes']='1.7 Control de descartes';
if(!empty($mayUpdate)&&empty($personalLine))$goalIndex['config18']='1.8 Configuración de metas';
?>
<style>
.market-goals [data-panel16][hidden],.market-goals [data-panel14][hidden],.market-goals [hidden][data-panel15],.market-goals [data-goal-panel][hidden],.market-goals [data-origin-group][hidden]{display:none!important}
.market-goals .goal-nav{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 15px}
.market-goals .goal-nav :is(a,button){background:#edf4f8;color:#163c5a;font:inherit;font-weight:600;border:0;border-radius:7px;padding:10px 12px;text-decoration:none;cursor:pointer}
.market-goals .goal-nav :is(a,button):hover{box-shadow:inset 0 0 0 1px #008479}
.market-goals .goal-nav :is([aria-current],[aria-pressed=true]){background:#006d65;color:white}
.market-goals [data-goal-panel]{scroll-margin-top:var(--bar-height,180px)}
</style>
<nav class="goal-nav" aria-label="Temas de Objetivos de Mercadeo">
<?php foreach($goalIndex as $goalPos=>$goalTextNav):
$goalReview=array_search($goalPos,array_keys($goalIndex),true)>=3;
$goalQuery=['view'=>'markets','focus'=>$goalReview?'review':'growth','year'=>$year,'month'=>$m,'scope'=>$budgetScope??'total','line'=>$line,'advisor'=>$selectedAdvisor??0];
if(!empty($salesScenario))$goalQuery['scenario']=$salesScenario;
if($goalPos==='gestion-metas'&&!empty($mayUpdate)&&empty($personalLine))$goalQuery['panel15']=1;
if($goalPos==='programas-metas')$goalQuery['panel16']=1;
$localGoal=!empty($programOnly)?$goalPos==='programas-metas':(!empty($scoreOnly)?$goalPos==='gestion-metas':$goalReview===!empty($reviewOnly));
if($goalPos==='config18'){
 $goalQuery['panel16']=1;$goalQuery['config18']=1;$goalQuery['year']=max(2027,$year);$localGoal=false;
}
$goalHref=($localGoal?'':'?'.http_build_query($goalQuery)).'#'.$goalPos;
?>
<a data-goal-link="<?= $goalPos ?>" href="<?= $h($goalHref) ?>"><?= $goalTextNav ?></a>
<?php endforeach ?>
</nav>
<script>
(()=>{
 const section=document.currentScript.closest('.market-goals');
 function selectGoal(){
  const single=<?= json_encode(!empty($scoreOnly)?'gestion-metas':(!empty($programOnly)?'programas-metas':'')) ?>;
  const key=single&&(location.hash==='#revision-mercadeo'||!section.contains(document.getElementById(location.hash.slice(1))))?single:location.hash.slice(1),target=document.getElementById(key);
  const selected=target?.closest('[data-goal-panel]')?.dataset.goalPanel||section.id;
  section.querySelectorAll('[data-goal-panel]').forEach(p=>p.hidden=p.dataset.goalPanel!==selected);
  section.querySelectorAll('[data-goal-link]').forEach(a=>{
   if(a.dataset.goalLink===selected)a.setAttribute('aria-current','location');
   else a.removeAttribute('aria-current');
  });
  if(selected==='programas-metas'){
   const panel=target.closest('[data-panel16]')||section.querySelector('#todos16')
   section.querySelectorAll('[data-panel16]').forEach(p=>p.hidden=p!==panel)
   section.querySelectorAll('[data-sub16]').forEach(a=>a.hash==='#'+panel.id?a.setAttribute('aria-current','page'):a.removeAttribute('aria-current'))
   section.querySelectorAll('[data-line16]').forEach(a=>a.hash=panel.id)
   const detail=target.closest('details')||panel.querySelector('#control23')||(panel.id==='canales16'?null:panel.querySelector(':scope > details'))
   if(detail)detail.open=true
   section.querySelector('#programs16')?.dispatchEvent(new CustomEvent('program16',{detail:panel.id}))
   if(key===panel.id)requestAnimationFrame(()=>section.scrollIntoView())
  }
  if(selected==='gestion-metas'){
   const panel=target?.closest('[data-panel15]')||section.querySelector('#resultado15')
   section.querySelectorAll('[data-panel15]').forEach(el=>el.hidden=el!==panel)
   section.querySelectorAll('[data-sub15]').forEach(a=>a.hash==='#'+panel.id?a.setAttribute('aria-current','page'):a.removeAttribute('aria-current'))
   if(panel&&key===panel.id)requestAnimationFrame(()=>section.scrollIntoView())
   section.querySelector('#periodo15').hidden=panel?.id==='kpi-piloto'
   if(panel?.id!=='kpi-piloto')document.getElementById('gestion-metas')?.dispatchEvent(new Event('show15'))
  }
  if(selected==='revision-mercadeo'){
   const panel=target?.closest('[data-panel14]')||section.querySelector('#control14')
   section.querySelectorAll('[data-panel14]').forEach(el=>el.hidden=el!==panel)
   section.querySelectorAll('[data-sub14]').forEach(a=>a.hash==='#'+panel.id?a.setAttribute('aria-current','page'):a.removeAttribute('aria-current'))
   panel?.dispatchEvent(new Event('show14'))
   if(panel&&key===panel.id)requestAnimationFrame(()=>section.scrollIntoView())
  }
  if(selected==='kpi-descartes')target.open=true;
  window.dispatchEvent(new Event('market-panel'));
  if((!single||!location.hash||location.hash==='#'+single)&&target&&section.contains(target)&&section.querySelector('[aria-current][data-goal-link]')?.dataset.goalLink===key){
   requestAnimationFrame(()=>section.scrollIntoView());
  }
 }
 document.addEventListener('DOMContentLoaded',selectGoal);
 window.addEventListener('hashchange',selectGoal);
})();
</script>
