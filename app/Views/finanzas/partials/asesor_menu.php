<?php
$supervision=$supervision??false;
$selectedAdvisor=$selectedAdvisor??$id;
$workArea=$supervision||$view==='weekly'?'supervision':(in_array($view,['marketing','markets'],true)?'markets':'month');
$workLabels=['month'=>'Consultores','markets'=>'Inteligencia de Mercados','supervision'=>'Supervisión'];
$modules=['annual'=>'Informe anual','month'=>'Desempeño comercial','weekly'=>'Seguimiento semanal','marketing'=>'Plan de mercadeo','markets'=>'Inteligencia de Mercados'];
$sales=$sales??false;
$line=$sales?'venta':'arriendo';
$period=$m??0;
$common=$context??['year'=>$year,'advisor'=>$id,'periodo'=>$period];
$navigation=[];
foreach($modules as $key=>$label){
    $navigation[$key]=['view'=>$key,'line'=>$line,'advisor'=>$selectedAdvisor]+$common;
    if($key==='month')$navigation[$key]['month']=$period;
}
?>
<header class="advisor-menu">
<div class="advisor-title">
<div>
<?php if($workArea==='month'):?>
<?php if(!empty($personalLine)&&$view==='month'):?>Mi informe<?php elseif($view!=='month'||$selectedAdvisor):?>
<a href="?<?= $h(http_build_query(['view'=>'month','line'=>$line,'year'=>$year,'month'=>$period,'advisor'=>$workArea==='month'&&$view==='month'?0:$selectedAdvisor])) ?>">← <?= $workArea==='month'&&$view==='month'?'Volver al equipo':'Volver a Consultores' ?></a>
<?php else:?><a href="<?= $h($base.\App\Controllers\StrategicObjectivesController::PATH) ?>?presupuesto_anio=<?= $year ?>">← Objetivos estratégicos</a><?php endif ?>
<br><?php endif ?><small>Inteligencia inmobiliaria · <?= $workArea==='markets'?'Mercadeo':($sales?'Ventas':'Arriendos') ?></small>
<h1><?= $workLabels[$workArea] ?></h1></div>
<form method="get" id="advisor-year">
<?php if(isset($qualityKpi)): ?><input type="hidden" name="kpiInfo" value="1"><?php endif ?>
<?php if(isset($listingQuality)||isset($qualityKpi)): ?><input type="hidden" name="qualityInfo" value="1"><?php endif ?>
<?php if(!empty($portalOnly)): ?>
<input type="hidden" name="focus" value="<?= !empty($relationships)?'relaciones':'portals' ?>"><input type="hidden" name="portalTab" value="<?= $h($portalTab) ?>">
<?php if($portalErrors): ?><input type="hidden" name="errors" value="1"><?php endif ?>
<?php endif ?>
<?php if(!empty($teamTiming)):?><input type="hidden" name="timing" value="1"><?php endif ?>
<?php if(!empty($demandOnly)):?><input type="hidden" name="focus" value="demand"><input type="hidden" name="consulta" value="<?= bin2hex(random_bytes(8)) ?>"><?php endif ?>
<?php if(!empty($inventoryOnly)):?><input type="hidden" name="focus" value="inventory"><?php endif ?>
<?php if(!empty($growthOnly)):?><input type="hidden" name="focus" value="<?= !empty($reviewOnly)?'review':'growth' ?>"><input type="hidden" name="scope" value="<?= $h($budgetScope??'total') ?>"><?php endif ?>
<?php if($view==='markets')foreach($projectionOptions??[] as $key=>$value)if(is_scalar($value)):?>
<input type="hidden" name="projection[<?= $h($key) ?>]" value="<?= $h((string)$value) ?>">
<?php endif ?>
<input type="hidden" name="view" value="<?= $supervision?'supervision':$view ?>">
<?php if($workArea==='markets'||!empty($personalLine)):?><input type="hidden" name="line" value="<?= $line ?>">
<?php else:?><label>Línea<select name="line"><option value="arriendo">Arriendos</option><option value="venta" <?= $sales?'selected':'' ?>>Ventas</option></select></label><?php endif ?>
<label>Año<select id="report-year" name="year">
<?php foreach(($view==='markets'?($marketYears??[2026,2027]):[2026,2027]) as $yr):?><option value="<?= $yr ?>" <?= $year===$yr?'selected':'' ?>><?= $yr ?></option><?php endforeach ?>
</select></label>
<label>Período<select name="periodo">
<?php foreach([0=>'Todo el año']+$months as $num=>$monthName):?><option value="<?= $num ?>" <?= $num===$period?'selected':'' ?>><?= $monthName ?></option><?php endforeach ?></select></label>
<?php if($workArea==='markets'):?><input type="hidden" name="advisor" value="<?= $selectedAdvisor ?>"><strong>Empresa consolidada</strong>
<?php else:?><label>Consultor<select name="advisor">
<?php foreach((empty($personalLine)?[0=>['name'=>'Consolidado']]:[])+$team as $pid=>$p):?>
<option value="<?= $pid ?>" <?= $pid===$id?'selected':'' ?>><?= $h($p['name']) ?></option><?php endforeach ?></select></label><?php endif ?>
<?php if($view==='weekly'):?>
<label>Semana<select name="week"><option value="">Todas</option>
<?php foreach($weeks as $start=>$end):if($period&&(int)substr($start,5,2)!==$period&&(int)substr($end,5,2)!==$period)continue;?>
<option value="<?= $start ?>" <?= $start===($weekKey??$from)?'selected':'' ?>><?= date('d/m',strtotime($start)) ?> – <?= date('d/m',strtotime($end)) ?></option><?php endforeach ?></select></label>
<?php elseif(!empty($weekKey)):?><input type="hidden" name="week" value="<?= $weekKey ?>"><?php endif ?>
<?php if($view==='markets'): ?>
<button type="submit" id="market-update" title="Consultar Reportes para las dos líneas y volver al apartado actual">Actualizar todo</button>
<?php else: ?><button><?= $sales&&$workArea!=='markets'?'Consultar y actualizar':'Aplicar' ?></button><?php endif ?>
</form></div>
<?php if($view==='markets')require __DIR__.'/mercados_actualizar.php'; ?>
<nav class="report-nav" aria-label="Secciones de <?= $workLabels[$workArea] ?>">
<?php
$to=static fn($dest,$hash='')=>'?'.http_build_query(['view'=>$dest,'line'=>$line,'year'=>$year,'month'=>$period,'advisor'=>$selectedAdvisor]+(empty($weekKey)?[]:['week'=>$weekKey])).$hash;
$demand=static fn($key)=>$base.\App\Controllers\RentalDemandController::PATH.'?'.http_build_query(['view'=>$key,'line'=>$line,'year'=>$year,'month'=>$period,'advisor'=>$selectedAdvisor,'origin'=>$workArea]);
$tabs=[];
if($workArea==='month'){
    if(!$sales&&!$id&&!empty($mayUpdate)&&empty($personalLine))
        $timingLink=!empty($teamTiming)?'#tiempos-equipo':$to('month').'&timing=1#tiempos-equipo';
    $tabs['Resultados']=$view==='annual'?$to('month'):'#resumen';
    if(!$sales)$tabs[$id?'9 KPI y conversiones':'Conversiones del equipo']=$view==='annual'?$to('month','#kpi'):'#kpi';
    $tabs['Demanda y atención']=$demand($sales?'alertas':'inmuebles');
    if(isset($timingLink))$tabs['Atención del equipo']=$timingLink;
    if(!$sales){
        $tabs[$id?'Mi oferta':'Oferta del equipo']=$demand('oferta');
        $tabs['Indicadores']=$view==='annual'?$to('month','#indicadores'):'#indicadores';
        $tabs['Evaluación y compromisos']=$view==='annual'?$to('month','#evaluacion'):'#evaluacion';
    }else{
        if($id)$tabs['Mi oferta']='#oferta';
        if(!empty($showRequests))$tabs['Evaluación y compromisos']='#solicitudes';
    }
    if(isset($listingQuality)||isset($qualityKpi))foreach($tabs as $name=>$href)if(str_starts_with($href,'#'))$tabs[$name]=$to('month',$href);
    if(!empty($mayUpdate)&&empty($personalLine)){
        $qualityUrl='?'.http_build_query(['view'=>'month','year'=>2027,'month'=>$period,'line'=>$line,'advisor'=>$selectedAdvisor,'qualityInfo'=>1,'kpiInfo'=>1]).'#kpi-calidad';
        $tabs['KPI de calidad']=isset($qualityKpi)?'#kpi-calidad':$qualityUrl;
    }
    if(!empty($mayUpdate)&&empty($personalLine))$tabs['Calidad de la información']=isset($listingQuality)?'#calidad-informacion':$to('month').'&qualityInfo=1#calidad-informacion';
}elseif($workArea==='markets'){
    $markets=$view==='markets'&&empty($growthOnly)&&empty($inventoryOnly)&&empty($demandOnly)&&empty($portalOnly)?'':$to('markets');
    $tabs['1. Objetivos de Mercadeo']=(!empty($growthOnly)&&empty($reviewOnly)?'':$to('markets').'&focus=growth').'#objetivos-mercadeo';
    $path24=!empty($demandOnly)?'':$to('markets').'&focus=demand';
    $tabs['2. Demanda']=$path24.'#caracterizacion';
    $tabs['3. Oferta']=($markets&&empty($inventoryOnly)?$markets.'&focus=inventory':'').'#inventario';
    $marketGroups=[
        'demanda'=>['Demanda',[
            '2.1 Caracterización de la demanda'=>$tabs['2. Demanda'],
            '2.2 Comportamiento de la demanda'=>(isset($previousTrend)?'':$to('markets').'&focus=demand&trend=1').'#comportamiento',
            '2.3 Demanda insatisfecha'=>$path24.'#insatisfecha',
            '2.4 Demanda invisible y potencial'=>$path24.'#invisible24'
        ]],
        'potencial'=>['Demanda invisible y potencial',[
            '2.4.1 Demanda invisible'=>$path24.'#invisible24',
            '2.4.2 Potencial comercial demostrado'=>$path24.'#demostrado24'
        ]],
        'oferta'=>['Oferta',[
            '3.1 Caracterización y gestión del inventario'=>$tabs['3. Oferta'],
            '3.2 Necesidades de captación'=>$markets.'#objetivo-oferta',
            '3.3 Estrategia de captación y crecimiento del inventario'=>$markets.'#origenes',
            '3.4 Valoración y preparación del inmueble'=>(!empty($inventoryOnly)?'':$to('markets').'&focus=inventory').'#valor-oferta'
        ]]
    ];
    $tabs['Mercado y publicidad']=$view==='marketing'&&$year!==2027?'#historico':$markets.'#mercado-canales';
    if(!empty($portalOnly)&&empty($relationships))$tabs['Mercado y publicidad']='#mercado-canales';
    elseif(!empty($mayUpdate)&&$view==='markets'&&empty($legacyPortal))
        $tabs['Mercado y publicidad']=$to('markets').'&focus=portals#mercado-canales';
    $tabs['Acciones de Mercadeo']=(isset($previousTrend)?'':$to('markets').'&focus=demand&trend=1').'#acciones-mercadeo';
    $tabs['Plan y seguimiento']=$view==='marketing'&&$year===2027?'#plan':$markets.'#seguimiento';
    if(!empty($reviewOnly))$tabs['Resultados y valoración']='#revision-mercadeo';
}else{
    $super=$view==='weekly'?$to('supervision'):'';
    $tabs['Equipo comercial']=$super.($sales?'#resumen':'#equipo');
    $tabs['Alertas e intervención']=$demand('alertas');
    if(!$sales&&$id&&$period)$tabs['Evaluación individual']=$super.'#desarrollo';
    if(!$sales||!empty($showRequests))$tabs['Reuniones y compromisos']=$super.(!$sales&&!empty($canReview)&&isset($data['development']['questions'])?'#reunion':'#solicitudes');
    if(!$sales)$tabs['Seguimiento semanal']=$view==='weekly'?'#corte':$to('weekly');
    if(!empty($mayUpdate))$tabs['Seguimiento a Mercadeo']=$to('markets','#necesidades');
    if(!empty($canDiagnose)&&!empty($mayUpdate))$tabs['Portales']=$to('markets').'&focus=portals#mercado-canales';
}
if(!empty($teamTiming))foreach($tabs as $key=>$target){
    if($target!=='#tiempos-equipo'&&str_starts_with($target,'#'))$tabs[$key]=$to('month',$target);
}
foreach($tabs as $label=>$dest):?>
<a <?= str_starts_with($dest,'#')?'':'data-route' ?> href="<?= $h($dest) ?>"><?= $h($label) ?></a>
<?php if($label==='3. Oferta'&&!empty($marketGroups)): ?>
<button type="button" id="open-competition" aria-haspopup="dialog" aria-controls="competition-scope">4. Competencia</button>
<?php if(!empty($mayUpdate)&&empty($personalLine)): ?>
<a id="relationships-link" <?= !empty($relationships)?'':'data-route' ?> href="<?= $h((!empty($relationships)?'':$to('markets').'&focus=relaciones').'#relacionamiento') ?>">5. Relacionamiento y fidelización</a>
<?php endif ?>
<?php endif ?>
<?php endforeach ?>
</nav>
<?php if(!empty($marketGroups)): ?>
<?php require __DIR__.'/mercados_competencia.php'; ?>
<style>
main>.advisor-menu{overflow:visible}
@media(max-width:899px),(max-height:719px){main>.advisor-menu{position:relative;z-index:5}}
.advisor-menu .report-nav[hidden],.advisor-menu .market-drop[hidden]{display:none}
.advisor-menu .market-drop{position:absolute;z-index:10;width:340px;max-width:calc(100% - 12px);box-sizing:border-box;overflow:auto;background:white;padding:6px;border:1px solid #d6e4ec;border-radius:10px;box-shadow:0 8px 22px #14395a24}
.advisor-menu .report-nav[data-group]:not([hidden]){display:grid;grid-template-columns:1fr;gap:2px;margin:0;white-space:normal;overflow:visible}
.advisor-menu .report-nav[data-group] a{display:block;padding:10px;border:0;border-radius:6px}
.advisor-menu .report-nav[data-group] a:hover{background:#edf6fb}
.advisor-menu .report-nav[data-group="potencial"]{margin-left:14px;border-left:2px solid #008477;padding-left:4px}
.advisor-menu a[aria-expanded]::after{content:" ▾";font-size:.8em}
.advisor-menu a[aria-expanded=true]::after{content:" ▴"}
.advisor-menu>#menu-oferta:not([hidden]){display:flex;flex-wrap:wrap;gap:4px;background:#f4f8fa;padding:4px;border-radius:8px}
.advisor-menu>#menu-oferta a{padding:6px 10px;font-size:.9rem}
.advisor-menu>#menu-oferta a[aria-current]{background:#006d68;color:white}
@media(max-width:600px){.advisor-menu>#menu-oferta:not([hidden]){display:grid;grid-template-columns:1fr 1fr}}
#market-links:not(:has([data-tab]:not([hidden]))){display:none!important}
</style>
<div class="market-drop" hidden>
<?php foreach($marketGroups as $group=>[$title,$links]): ?>
<nav hidden id="menu-<?= $group ?>" class="report-nav" data-group="<?= $group ?>" aria-label="<?= $h($title) ?>">
<?php foreach($links as $label=>$dest): ?>
<a <?= str_starts_with($dest,'#')?'':'data-route' ?> href="<?= $h($dest) ?>"><?= $h($label) ?></a>
<?php endforeach ?>
</nav>
<?php endforeach ?>
</div>
<?php endif ?>
<?php if($view==='markets'):?>
<nav id="market-links" style="display:flex;flex-wrap:wrap;gap:6px 18px;padding:10px 4px;font-size:.9rem">
<span data-tab="valor-oferta" hidden><a href="<?= $h($base.\App\Controllers\RentalDemandController::PATH.'?'.http_build_query(['view'=>'precios','year'=>$year,'month'=>$period,'advisor'=>0,'origin'=>'markets','backAdvisor'=>$selectedAdvisor,'backLine'=>$line])) ?>">Inteligencia de precios de arriendo</a></span>
<?php if(!empty($canDiagnose)&&empty($portalOnly)):?><span data-tab="mercado-canales" hidden><a href="#portales">Diagnóstico de portales</a> · <a href="#cupos">Cupos</a></span><?php endif ?>
<span data-tab="<?= $year===2027?'seguimiento':'mercado-canales' ?>" hidden><a href="<?= $h($to('marketing')) ?>"><?= $year===2027?'Plan de mercadeo y calendario':'Canales y publicidad' ?></a></span>
<span data-tab="seguimiento" hidden><a href="#necesidades">Gestión de necesidades inmobiliarias</a> · <a href="#acuerdos">Compromisos</a><?php if(!empty($showRequests)):?> · <a href="#solicitudes">Solicitudes</a><?php endif ?></span>
</nav>
<?php elseif($view==='marketing'):?><a href="<?= $h($to('markets',$year===2027?'#seguimiento':'#mercado-canales')) ?>">← Volver a Inteligencia de Mercados</a><?php endif ?>
</header>
<script>
(()=>{
 const header=document.querySelector('.advisor-menu'),year=document.getElementById('report-year');
 new ResizeObserver(()=>header.parentElement.style.setProperty('--bar-height',(header.offsetHeight+10)+'px')).observe(header);
 const sub=header.querySelector('.report-nav');
 const drop=header.querySelector('.market-drop');
 let positionSupply;
 if(drop){
   const demand=drop.querySelector('[data-group=demanda]'), supply=drop.querySelector('[data-group=oferta]'), potential=drop.querySelector('[data-group=potencial]');
   const triggers=new Map([[sub.querySelector('a[href$="#caracterizacion"]'),demand],[sub.querySelector('a[href$="#inventario"]'),supply],[demand.lastElementChild,potential]]);
   const offer=sub.querySelector('a[href$="#inventario"]');
   const titles=[...supply.children].map(a=>a.textContent);
   const short=['3.1 Inventario','3.2 Necesidades','3.3 Captación','3.4 Valoración y preparación'];
   positionSupply=active=>{
     if(active===(supply.parentNode===header))return;
     hide();
     (active?header:drop).insertBefore(supply,active?drop:potential);
     supply.hidden=!active;
     if(active)offer.removeAttribute('aria-expanded');
     else offer.setAttribute('aria-expanded','false');
     [...supply.children].forEach((a,i)=>{
       a.title=titles[i];
       a.textContent=active?(short[i]||titles[i]):titles[i];
     });
   };
   let opener=null, pinned=null, timer;
   const cancel=()=>clearTimeout(timer);
   function hide(){
     cancel();
     drop.hidden=true;
     for(const [a,nav] of triggers){if(nav.parentNode!==drop)continue;nav.hidden=true;a.setAttribute('aria-expanded','false')}
     opener=pinned=null;
   }
   function show(a){
     cancel();
     const nav=triggers.get(a);
     if(nav.parentNode!==drop)return;
     if(nav!==potential){
       if(opener===a)return;
       hide();
       opener=a;
       const rect=a.getBoundingClientRect(), box=header.getBoundingClientRect();
       drop.hidden=false;
       drop.style.left=Math.max(4,Math.min(rect.left-box.left,box.width-drop.offsetWidth-6))+'px';
       drop.style.top=(rect.bottom-box.top-1)+'px';
       drop.style.maxHeight=Math.max(150,window.innerHeight-rect.bottom-12)+'px';
     }
     nav.hidden=false;
     a.setAttribute('aria-expanded','true');
   }
   function leave(){cancel();timer=setTimeout(()=>{if(!pinned&&!drop.contains(document.activeElement))hide()},200)}
   for(const [a,nav] of triggers){
     a.setAttribute('aria-controls',nav.id);
     a.setAttribute('aria-expanded','false');
     a.addEventListener('pointerenter',e=>{if(e.pointerType==='mouse')show(a)});
     if(nav!==potential)a.addEventListener('pointerleave',leave);
     a.addEventListener('click',e=>{
       if(e.ctrlKey||e.metaKey||e.shiftKey)return;
       e.preventDefault();
       if(nav.parentNode!==drop){
         hide();
         nav.querySelector('[aria-current]')?.focus();
         return;
       }
       if(a===pinned&&!nav.hidden){
         if(nav===potential){nav.hidden=true;a.setAttribute('aria-expanded','false');pinned=opener}
         else hide();
         return;
       }
       show(a);pinned=a;
       if(!e.detail)nav.firstElementChild.focus();
     });
     a.addEventListener('keydown',e=>{
       if(['ArrowDown',' '].includes(e.key)){e.preventDefault();show(a);pinned=a;nav.firstElementChild.focus()}
     });
   }
   drop.addEventListener('pointerenter',cancel);
   drop.addEventListener('pointerleave',leave);
   document.addEventListener('click',e=>{if(!triggers.has(e.target.closest('a'))&&(!drop.contains(e.target)||e.target.closest('a')))hide()});
   document.addEventListener('focusin',e=>{if(!drop.contains(e.target)&&!triggers.has(e.target))hide()});
   document.addEventListener('keydown',e=>{if(e.key==='Escape'&&opener){opener.focus();hide()}});
   window.addEventListener('hashchange',hide);
   window.addEventListener('resize',hide);
 }
 const reveal=(bar,item)=>{if(item)bar.scrollLeft=item.offsetLeft-(bar.clientWidth-item.offsetWidth)/2};
 if(<?= json_encode(!empty($demandOnly)) ?> && !location.hash && new URLSearchParams(location.search).get("trend")==="1")history.replaceState(null,"","#comportamiento");
 const mark=()=>{
   if(location.hash==='#potencial' && document.getElementById('invisible24')){
     const legacy=new URL(location.href)
     legacy.hash=legacy.searchParams.get('proof')==='1'?'demostrado24':'invisible24'
     legacy.searchParams.delete('proof')
     history.replaceState(history.state,'',legacy)
   }
   if(location.hash==='#invisible24' && document.getElementById('oferta-segmentos')){
     const legacy=new URL(location.href);
     if(legacy.searchParams.get('tab241')==='value'){
       legacy.searchParams.delete('tab241');legacy.hash='oferta-segmentos';history.replaceState(history.state,'',legacy)
     }
   }
   const key=location.hash.slice(1);
   const aliases={score:'kpi',actividad:'resumen','detalle-mes':'indicadores',documentos:'evaluacion',cupos:'portales',acuerdos:'solicitudes'};
   if(<?= json_encode($workArea==='month'&&!$sales) ?>)Object.assign(aliases,{solicitudes:'evaluacion',desarrollo:'evaluacion'});
   if(<?= json_encode($supervision) ?>)Object.assign(aliases,{solicitudes:'reunion',acuerdos:'reunion',reunion:'solicitudes'});
   if(<?= json_encode($view==='markets') ?>)Object.assign(aliases,{
     acciones322:'acciones-mercadeo',kpi322:'revision-mercadeo',acciones315:'acciones-mercadeo',kpi314:'revision-mercadeo',acciones314:'acciones-mercadeo',kpi316:'revision-mercadeo',kpi313:'revision-mercadeo',acciones313:'acciones-mercadeo','kpi-club':'revision-mercadeo',pilot24:'revision-mercadeo',campaigns24:'acciones-mercadeo',control23:'revision-mercadeo','kpi-piloto':'revision-mercadeo','presupuesto-portales':'objetivos-mercadeo',invisible:'objetivo-oferta',estrategia:'objetivo-oferta','historico-demanda':'objetivo-oferta',
     portales:'mercado-canales',cupos:'mercado-canales',necesidades:'seguimiento',acuerdos:'seguimiento',solicitudes:'seguimiento'
   });
   if(document.getElementById('relacionamiento')&&key==='mercado-canales')aliases[key]='relacionamiento';
   const mapped=aliases[key]||key;
   if(key==='acciones322'&&document.getElementById('acciones315'))document.getElementById('acciones315').open=true;
   if(['kpi316','kpi322'].includes(key)&&document.getElementById('kpi313'))document.getElementById('kpi313').open=true;
   if(['acciones315','kpi314','acciones314','kpi313','acciones313','control23','pilot24','campaigns24','kpi-club'].includes(key)&&document.getElementById(key))document.getElementById(key).open=true;
   const local=[...header.querySelectorAll('.report-nav a:not([data-route])')];
   if(mapped==='mercado-canales'&&document.getElementById(mapped)&&!local.some(a=>a.hash==='#'+mapped)){
     const old=[...sub.children].find(a=>a.hash==='#'+mapped);
     if(old)local.push(old);
   }
   const matched=local.find(a=>a.hash==='#'+mapped)||local.find(a=>a.hash==='#'+key)||(key==='acuerdos'&&local.find(a=>a.hash==='#solicitudes'))||local[0]||sub.firstElementChild;
   const detail=<?= json_encode(!empty($demandOnly)) ?>&&['oferta-segmentos','oferta-ficha'].includes(key)&&document.getElementById(key);
   const panel=detail?key:matched?.hash.slice(1);
   const potential=['invisible24','demostrado24'].includes(panel);
   const demand=potential||['caracterizacion','comportamiento','insatisfecha'].includes(panel);
   const supply=detail||['inventario','objetivo-oferta','origenes','valor-oferta'].includes(panel);
   positionSupply?.(!!supply);
   for(const bar of header.querySelectorAll('.report-nav')){
     const group=bar.dataset.group;
     let active=group?[...bar.children].find(a=>a.hash===matched?.hash):matched;
     if(!group && (demand||supply))active=[...bar.children].find(a=>a.hash===(demand?'#caracterizacion':'#inventario'));
     if(detail)active=group==='oferta'?[...bar.children].find(a=>a.hash===(key==='oferta-ficha'?'#valor-oferta':'#inventario')):group?null:active;
     if(group==='demanda'&&potential)active=bar.lastElementChild;
     for(const a of bar.children)a===active?a.setAttribute('aria-current','location'):a.removeAttribute('aria-current');
     if(!bar.hidden)reveal(bar,active);
   }
   if(<?= json_encode($view==='month'&&!$supervision&&!$sales&&empty($post)) ?>){
     const groups={actividad:'resumen',solicitudes:'evaluacion',desarrollo:'evaluacion'};
     document.querySelectorAll('[data-panel]').forEach(el=>{
       const name=el.dataset.panel;
       el.classList.toggle('current',(groups[name]||name)===panel);
     });
     document.body.classList.add('switching');
   }
   if(<?= json_encode($supervision&&!$sales) ?>){
     const meeting=panel==='reunion'||panel==='solicitudes';
     for(const section of document.querySelectorAll('main > section[id]')){
       section.hidden=section.id==='equipo'?panel!=='equipo':section.id==='desarrollo'?panel!=='desarrollo'&&panel!=='reunion':!meeting;
     }
     const form=document.getElementById('reunion');
     if(form)form.hidden=!meeting;

   }
   if(<?= json_encode($view==='markets') ?>){
     document.querySelectorAll('#market-links [data-tab]').forEach(el=>el.hidden=el.dataset.tab!==panel);
     const links32=document.getElementById('market-links');
     if(links32)links32.style.display=links32.querySelector('[data-tab]:not([hidden])')?'flex':'none';
     document.querySelectorAll('main > section[id]').forEach(el=>{
       el.hidden=(aliases[el.id]||el.id)!==panel;
     });
   }
 };
 document.addEventListener('DOMContentLoaded',mark);
 window.addEventListener('hashchange',()=>{
   mark();
   const key=location.hash.slice(1);
   const el=document.getElementById(key);
   if(el&&!el.hidden&&el.getClientRects().length)el.scrollIntoView();
   else document.querySelector('main > section:not([hidden])')?.scrollIntoView();
 });

 const form=year.form,fields=form.elements;

 fields.line.addEventListener('change',()=>{
   const next=new URL(location.pathname,location.origin);
   let advisor=0;
   try{
     sessionStorage.setItem('skc.consultor.<?= $line ?>',fields.advisor.value);
     advisor=sessionStorage.getItem('skc.consultor.'+fields.line.value)||0;
   }catch{}
   next.search=new URLSearchParams({view:'<?= $workArea ?>',line:fields.line.value,year:year.value,month:fields.periodo.value,advisor});
   if(fields.qualityInfo){next.searchParams.set('qualityInfo','1');next.hash='calidad-informacion'}
   if(fields.kpiInfo){next.searchParams.set('kpiInfo','1');next.hash='kpi-calidad'}
   if(['#resumen','#solicitudes'].includes(location.hash))next.hash=location.hash;
   location.assign(next);
 });
 const refreshWeeks=()=>{
   if(!fields.week)return;
   if(fields.week.tagName!=='SELECT'){fields.week.value='';return;}
   const options=<?= json_encode($view==='weekly'?[2026=>\App\Services\AdvisorWeekly::weeks(2026),2027=>\App\Services\AdvisorWeekly::weeks(2027)]:[]) ?>;
   const month=Number(fields.periodo.value);
   fields.week.replaceChildren(new Option('Todas',''));
   const short=date=>date.slice(8)+'/'+date.slice(5,7);
   for(const [start,end] of Object.entries(options[year.value])){
     if(!month||[start,end].some(d=>Number(d.slice(5,7))===month))
       fields.week.add(new Option(short(start)+' – '+short(end),start));
   }
 };
 year.addEventListener('change',refreshWeeks);
 fields.periodo.addEventListener('change',refreshWeeks);
 form.addEventListener('submit',()=>{

   if(<?= json_encode($view==='markets') ?>&&document.getElementById(location.hash.slice(1))?.matches('main > section')){
     if(location.hash==='#insatisfecha'){
       const tab=document.createElement('input');tab.type='hidden';tab.name='tab23';
       tab.value=document.querySelector('[data-unmet][aria-pressed=true]')?.dataset.unmet||'resumen';form.append(tab);
     }
     if(['#comportamiento','#oferta-ficha','#acciones-mercadeo','#acciones313','#acciones314','#acciones315','#acciones322'].includes(location.hash)){
       const trend=document.createElement('input');
       if(location.hash==='#comportamiento'){
         const tab=document.createElement('input');tab.type='hidden';tab.name='tab22';
         tab.value=document.querySelector('[data-trend][aria-pressed=true]')?.dataset.trend||'history';form.append(tab);
         if(tab.value==='geo'){
           const geo=document.createElement('input');geo.type='hidden';geo.name='geo222';
           geo.value=document.querySelector('[data-geo222][aria-pressed=true]')?.dataset.geo222||'context';form.append(geo);
           const band=new URL(location.href).searchParams.get('geoRange');
           if(geo.value==='map'&&band){
             const range=document.createElement('input');range.type='hidden';range.name='geoRange';range.value=band;form.append(range);
           }
         }
       }
       trend.type='hidden';trend.name='trend';trend.value='1';form.append(trend);
     }
     form.action=location.pathname+location.hash;
     return;
   }
   const active=sub.querySelector('[aria-current]');
   if(active&&!active.hasAttribute('data-route'))form.action=location.pathname+active.hash;
 });
 const changed=()=>year.value!=='<?= $year ?>'||fields.advisor.value!=='<?= $selectedAdvisor ?>'||fields.periodo.value!=='<?= $period ?>'||(fields.week?.value||'')!=='<?= $weekKey??'' ?>';
 document.addEventListener('DOMContentLoaded',()=>{
   const download=document.querySelector('.report-download a,.sales-download,#portales a.btn.active');
   if(!download)return;
   download.addEventListener('click',e=>{
     if(!changed())return;
     e.preventDefault();
     form.requestSubmit();
   });
   const label=download;
   const text=label.textContent;
   form.addEventListener('change',()=>{label.textContent=changed()?'Actualizar antes de descargar':text});
 });
 for(const a of [...document.querySelectorAll('#intel-sidebar .skc-tree a'),...header.querySelectorAll('.report-nav a')])a.addEventListener('click',e=>{
   if(e.defaultPrevented)return;
   if(!year.reportValidity()){e.preventDefault();return}


   if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;
   const same=a.parentNode.classList.contains('report-nav')&&!a.hasAttribute('data-route');
   const target=new URL(same?location.href:a.href);
   if(same&&!changed())return;
   if(same){e.preventDefault();target.hash=a.hash;}
   for(const k of ['year','advisor','periodo'])target.searchParams.set(k,fields[k].value);
   if(target.searchParams.get('view')==='precios'){target.searchParams.set('advisor','0');target.searchParams.set('backAdvisor',fields.advisor.value);}
   target.searchParams.set('month',fields.periodo.value);
   if(fields.week&&fields.week.value.startsWith(year.value+'-'))target.searchParams.set('week',fields.week.value);
   else target.searchParams.delete('week');
   if(same)for(const k of ['person','stage','saved'])target.searchParams.delete(k);
   e.preventDefault();
   location.assign(target.href);
 });
})();
</script>
