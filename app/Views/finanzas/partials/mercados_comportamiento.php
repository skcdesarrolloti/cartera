<?php
require __DIR__.'/mercados_guia22.php';
$shareOf=static fn($n,$total)=>$total?number_format(100*$n/$total,1,',','.').' %':'—';
$trend=$closed&&$search?\App\Services\MarketDemandTrend::summarize($search,$year,$m?:1,$m?:$cut):[];

$annualUrl='?'.http_build_query(['view'=>'markets','focus'=>'demand','trend'=>1,'line'=>$line,'year'=>$year,'month'=>0]).'#comportamiento';
?>
<section id="comportamiento" hidden>
<h2 class="trend-heading">2.2 Comportamiento de la demanda</h2>
<div class="trend-tools">
<nav aria-label="Operación del histórico">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $key=>$name):?>
<a class="btn <?= $line===$key?'active':'' ?>" <?= $line===$key?'aria-current="page"':'' ?> href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','trend'=>1,'line'=>$key,'year'=>$year,'month'=>$m])) ?>#comportamiento"><?= $name ?></a>
<?php endforeach ?>
<strong><?= $h($range) ?> <?= $year ?></strong>
<a href="?view=markets&amp;focus=growth&amp;scope=<?= $line ?>&amp;line=<?= $line ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?>#objetivos-mercadeo">Metas en 1.1</a>
<?php if($m):?><a href="<?= $h($annualUrl) ?>">Ver todo el año</a><?php endif ?>
</nav>
<details id="trend-quality" hidden>
<summary>Fichas completas · 2.1.5 <span data-quality-status></span></summary>
<p>Este semáforo mide qué porcentaje de búsquedas tiene la información requerida. Es común a las consultas del 2.2. Un 0 % con base evaluada indica que ninguna ficha cumplió todos los requisitos. Revise los campos faltantes en 2.1.5 y contraste el registro con la fuente antes de atribuir una causa.</p>
</details>
</div>
<?php if(!$closed): ?>
<nav class="warn">Sin cierre para <?= $h($range) ?> de <?= $year ?>. Para planear, consulta el histórico de <?= $label ?>. El botón cambia el año y conserva la consulta.
<a class="btn" href="?<?= $h(http_build_query($refQuery+['trend'=>1])) ?>#comportamiento">Ver <?= $h($refLabel) ?> <?= $refYear ?></a></nav>
<?php endif ?>
<?php
$panels=['history'=>'2.2.1 Evolución y estacionalidad','geo'=>'2.2.2 Concentración geográfica','media'=>'2.2.3 Medios de procedencia','clients'=>'2.2.4 Clientes recurrentes','listings'=>'2.2.5 Inmuebles más consultados','pivot'=>'2.2.6 Tabla dinámica'];
$questions=['history'=>'¿Qué meses crecen o caen frente al año anterior?','geo'=>'¿Dónde se concentra la demanda?','media'=>'¿Qué medios originan búsquedas?','clients'=>'¿Cuántos clientes realizan varias búsquedas?','listings'=>'¿Qué inmuebles reciben consultas de distintas búsquedas?','pivot'=>'¿Cómo se relacionan las características y los resultados?'];
?>
<style>
#comportamiento .trend-heading{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);margin:0}
#comportamiento .trend-tools{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:16px}
#comportamiento .trend-tools>nav{align-items:center;font-size:14px;gap:6px}
#comportamiento .trend-tools>nav strong{margin-inline:8px}
#comportamiento .trend-tools>nav .btn{padding:6px 12px;font-size:14px}
#trend-quality{margin:0;padding:0;background:transparent;border:0;font-size:14px}
#trend-quality[open]{width:100%}
#trend-quality summary{cursor:pointer;color:#24506b}
#trend-quality .gr-pill{margin:2px 0 2px 5px;font-weight:600}
#trend-quality .gr-head label,#trend-quality[open] summary span{display:none}
#comportamiento .trend-tabs{gap:5px;align-items:stretch;margin:0 0 12px}
#comportamiento [data-trend]{flex:1 1 auto;font-size:14px;font-weight:600;background:#edf4f8;color:#184777;border:0;padding:9px 8px}
#comportamiento [data-trend][aria-pressed=true]{background:#006d66;color:white}
#comportamiento .trend-detail{align-items:stretch;gap:4px 8px;border-bottom:1px solid #d7e4eb;margin:0 0 18px}
#comportamiento .trend-detail button{font-size:13px;font-weight:500;background:white;color:#385571;border:0;border-bottom:3px solid transparent;border-radius:0;padding:8px 5px}
#comportamiento .trend-detail button[aria-pressed=true]{color:#00665f;border-bottom-color:#007b71;font-weight:700}
#comportamiento :is(.trend-detail,.trend-tabs) button[aria-pressed=false]:hover{background:#e3f4f2;color:#005c57}
#comportamiento button:focus-visible{outline:2px solid #145b91;outline-offset:2px}
#comportamiento [data-panel222]>h4:first-child{font-size:1.1rem;margin:0 0 8px}
@media(max-width:760px){
 #comportamiento :is(.trend-tabs,.trend-detail){display:grid;grid-template-columns:repeat(auto-fit,minmax(min(155px,100%),1fr))}
 #comportamiento :is(.trend-tabs,.trend-detail) button{white-space:normal;text-align:left}
}
/* Las dos filas siguen al encabezado real, incluso si cambian el zoom o los filtros. */
@media screen {
 #comportamiento :is(.trend-tabs,.trend-detail){
   position:sticky;z-index:4;background:white;padding-block:5px;
   box-shadow:0 3px 0 white,0 -3px 0 white;
 }
 #comportamiento .trend-tabs{top:var(--top22,0px);margin-bottom:0}
 #comportamiento .trend-detail{top:calc(var(--top22,0px) + var(--tabs22,0px));z-index:3}
 #comportamiento [data-trend-panel] [id]{scroll-margin-top:calc(var(--top22,0px) + var(--tabs22,0px) + var(--detail22,0px) + 10px)}
}
@media screen and (min-width:951px) and (min-height:720px){
 main:has(> #comportamiento:not([hidden])) > .advisor-menu{top:calc(0px - var(--lift22,0px))}
 #comportamiento{--top22:calc(var(--bar-height,10px) - 10px - var(--lift22,0px))}
}
@media screen and (min-width:1201px) and (min-height:600px){
 #comportamiento :is(.trend-tabs,.trend-detail) button{flex:1 1 0;min-width:0;white-space:normal;line-height:1.3;overflow-wrap:anywhere;padding:6px 4px}
}
@media screen and (max-width:1201px),screen and (max-height:599px){
 #comportamiento :is(.trend-tabs,.trend-detail){display:flex;flex-wrap:nowrap;overflow-x:auto;scrollbar-width:thin;scrollbar-color:#8aafc8 transparent}
 #comportamiento :is(.trend-tabs,.trend-detail) button{flex:none;white-space:nowrap;padding:6px 8px}
}
</style>
<nav aria-label="Consultas del 2.2" class="trend-tabs">
<?php foreach($panels as $key=>$caption):?>
<button type="button" data-trend="<?= $key ?>" aria-controls="trend-<?= $key ?>" aria-pressed="<?= $key===array_key_first($panels)?'true':'false' ?>"><?= $caption ?></button>
<?php endforeach ?></nav>
<?php if(!$trend):?>
<?php foreach($questions as $key=>$question):?>
<div id="trend-<?= $key ?>" data-trend-panel <?= $key==='history'?'':'hidden' ?>>
<?php $guide22($key,$sales);if($key==='history')require __DIR__.'/mercados_contexto221.php';
if($key==='geo'):require __DIR__.'/mercados_geo222.php';else: ?>
<p><?= $question ?> <button type="button" class="deal-question" popovertarget="empty-help-<?= $key ?>" aria-label="Explicar <?= $panels[$key] ?>">?</button></p>
<div id="empty-help-<?= $key ?>" class="deal-note" popover>Selecciona un período cerrado y actualiza el 2.2. Solo se cuentan búsquedas verificadas de <?= $label ?>. Un período pendiente no equivale a cero.<p><button type="button" popovertarget="empty-help-<?= $key ?>">Cerrar</button></p></div>
<?php if($closed): ?><p class="warn"><?= ($search['count']??null)===0?'Sin búsquedas en este período.':'Falta conciliar las búsquedas de la API.' ?></p><?php endif ?>
<?php endif ?></div>
<?php endforeach ?>
<?php else:?>
<div id="trend-history" data-trend-panel>
<?php require __DIR__.'/mercados_contexto221.php'; ?>
<?php
$series=$trend['series'];
$extreme=static fn($n)=>implode(', ',array_intersect_key($months,array_filter($series,static fn($r)=>$r['n']===$n)));
$compare=count($series)>1;
$comparison=\App\Services\MarketDemandTrend::compare($trend,$previousTrend??[]);
$priorTotal=array_sum(array_column($comparison,'before'));
$changeLabel=static fn($a,$b)=>$a?($b>$a?'+':'').number_format(100*($b-$a)/$a,1,',','.').' %':'—';
?>
<p><strong><?= $questions["history"] ?></strong> · Reportes Gerenciales · Meses cerrados</p>
<div class="cards">
<div class="card">Búsquedas únicas<b><?= $number($search['count']) ?></b></div>
<?php if($compare):?>
<div class="card">Promedio mensual<b><?= number_format($trend['mean'],1,',','.') ?></b></div>
<?php if($trend['max']!==$trend['min']):?>
<div class="card">Mayor demanda<b><?= $h($extreme($trend['max'])) ?> · <?= $number($trend['max']) ?></b></div>
<div class="card">Menor demanda<b><?= $h($extreme($trend['min'])) ?> · <?= $number($trend['min']) ?></b></div>
<?php endif;endif ?>
</div>
<?php if($comparison):?>
<?php if($compare): ?>
<?php $signals221=\App\Services\MarketDemandTrend::patterns($comparison,$trendDeals??[],$year); ?>
<div style="border-left:4px solid #008477;padding:10px 14px;background:#eef8f7">
<strong>Lectura del período · <?= $changeLabel($priorTotal,$search['count']) ?> en búsquedas frente a <?= $year-1 ?></strong>
<?php foreach(['high'=>'Sobre el promedio en ambos años','new'=>'Sobre el promedio solo en '.$year,'low'=>'Bajo el promedio en ambos años'] as $k221=>$name221): ?>
<div><?= $h($name221) ?> · <?= $h(implode(', ',array_intersect_key($months,array_flip($signals221[$k221])))?:'Ningún mes') ?></div>
<?php endforeach ?>
</div>
<div class="scroll" style="margin:12px 0"><div style="min-width:530px">
<div><span style="color:#406491">■ <?= $year-1 ?></span> · <span style="color:#00766c">■ <?= $year ?></span> · Búsquedas únicas por mes</div>
<div style="display:flex;gap:5px" role="img" aria-label="Búsquedas por mes en ambos años. Cifras exactas en la tabla siguiente.">
<?php $peak221=max(1,$trend['max'],$previousTrend['max']);foreach($comparison as $i221=>$pair221): ?>
<div style="flex:1;text-align:center"><div style="height:107px;display:flex;justify-content:center;align-items:end;gap:2px">
<?php foreach(['before'=>'#406491','now'=>'#00766c'] as $when221=>$color221): ?>
<div style="width:44%;font-size:12px;color:<?= $color221 ?>"><?= $pair221[$when221] ?><div style="height:<?= round(85*$pair221[$when221]/$peak221) ?>px;background:<?= $color221 ?>;border-radius:3px 3px 0 0"></div></div>
<?php endforeach ?></div><?= $h(mb_substr($months[$i221],0,3)) ?></div>
<?php endforeach ?>
</div></div></div>
<?php endif ?>
<?php require __DIR__."/mercados_negocios.php"; ?><h3><?= $year-1 ?> frente a <?= $year ?> · <?= $h($range) ?></h3>
<?php if($compare):?><p>Alta y baja indican si el mes superó o quedó por debajo del promedio de su propio año en el período comparable. Promedios de <?= number_format($previousTrend['mean'],1,',','.') ?> y <?= number_format($trend['mean'],1,',','.') ?> búsquedas. Dos años dan una señal preliminar.</p><?php endif ?>
<div class="scroll"><table data-guide="pattern"><thead><tr><th>Mes</th><th><?= $year-1 ?></th><th><?= $year ?></th><th>Diferencia</th><th>Cambio interanual</th><th>Patrón</th></tr></thead><tbody>
<?php foreach($comparison as $i=>$pair):?>
<tr><td><?= $months[$i] ?></td><td><?= $number($pair['before']) ?></td><td><?= $number($pair['now']) ?></td><td><?= sprintf('%+d',$pair['delta']) ?></td><td><?= $changeLabel($pair['before'],$pair['now']) ?></td>
<td <?= $pair['signal']==='Alta en ambos años'?'style="background:#dcf4ee;font-weight:700"':'' ?>><?= $h($pair['signal']) ?></td></tr>
<?php endforeach ?>
</tbody><tfoot><tr><th>Total</th><th><?= $number($priorTotal) ?></th><th><?= $number($search['count']) ?></th><th><?= sprintf('%+d',$search['count']-$priorTotal) ?></th><th><?= $changeLabel($priorTotal,$search['count']) ?></th><th></th></tr></tfoot></table></div>
</details>
<?php elseif(isset($previousTrend)):?><p>Sin comparación verificada del año anterior.</p>
<?php else:?><a href="<?= $h(str_replace('month=0','month='.$m,$annualUrl)) ?>">Comparar con <?= $year-1 ?></a><?php endif ?>
<?php if(!$comparison):?><div class="scroll"><table data-guide="months"><tr><th>Mes</th><th>Búsquedas únicas</th></tr><?php foreach($series as $i=>$entry):?><tr><td><?= $months[$i] ?></td><td><?= $number($entry['n']) ?></td></tr><?php endforeach ?></table></div><?php endif ?>
<?php if(!$sales&&!empty($search['scenario']))require __DIR__.'/mercados_simulacion.php'; ?>
</div>
<?php require __DIR__.'/mercados_comportamiento_detalle.php'; ?>
<div id="trend-pivot" data-trend-panel hidden>
<?php $guide22('pivot',$sales); ?>
<?php if(isset($search['crosses'][0]['outcome'])):?>
<?php $auditPivot=true;require __DIR__.'/mercados_perfiles_barrio.php';unset($auditPivot); ?>
<?php else:?><p>Actualiza el 2.2 para cargar el detalle de resultados.</p><?php endif ?>
</div>
<?php endif ?>
<?php if(isset($readAt22)): ?><p><small>Consulta reutilizada de esta sesión · hace <?= max(0,time()-$readAt22) ?> segundos. «Actualizar todo» consulta las fuentes de nuevo.</small></p><?php endif ?>
<div data-report-market="seguimiento" hidden></div>
<script>
(()=>{
 const root=document.getElementById('comportamiento');
 const buttons=root.querySelectorAll('[data-trend]');
 <?php readfile(__DIR__.'/mercados_consultas22.js'); ?>
 const main=root.closest('main'),header=main.querySelector('.advisor-menu')
 const tabs=root.querySelector('.trend-tabs'),details=[...root.querySelectorAll('.trend-detail')]
 function positionMenus(){
   if(!root.getClientRects().length){main.style.removeProperty('--lift22');return}
   const detail=details.find(nav=>nav.offsetHeight)
   const height=tabs.offsetHeight,extra=detail?.offsetHeight||0
   root.style.setProperty('--tabs22',height+'px')
   root.style.setProperty('--detail22',extra+'px')
   // Si falta espacio, al bajar salen los filtros y quedan los niveles de navegación.
   const nav=header?.querySelector('.report-nav')
   const lift=nav&&header.offsetHeight+height+extra>innerHeight*.43?nav.offsetTop:0
   main.style.setProperty('--lift22',lift+'px')
   for(const bar of [tabs,detail]){
     if(!bar||bar.scrollWidth<=bar.clientWidth)continue
     const active=bar.querySelector('[aria-pressed=true]')
     if(!active)continue
     const left=active.offsetLeft-bar.scrollLeft
     if(left<0||left+active.offsetWidth>bar.clientWidth)
       bar.scrollLeft=active.offsetLeft-(bar.clientWidth-active.offsetWidth)/2
   }
 }
 const measure=new ResizeObserver(positionMenus)
 for(const node of [header,tabs,...details])if(node)measure.observe(node)
 window.addEventListener('resize',positionMenus)
 root.addEventListener('click',e=>{
   if(!e.target.closest('[data-trend],.trend-detail button'))return
   positionMenus()
   const top=parseFloat(getComputedStyle(tabs).top)
   if(tabs.getBoundingClientRect().top<=top+1){
     const first=root.querySelector('[data-trend-panel]:not([hidden])')
     if(first&&first.getBoundingClientRect().top<top+tabs.offsetHeight)
       window.scrollBy(0,first.getBoundingClientRect().top-top-tabs.offsetHeight)
   }
 })
 function select(button){
   root.querySelector('[data-report-market="seguimiento"]').hidden=button.dataset.trend!=='pivot';
   const current=new URL(location.href);
   current.searchParams.set('tab22',button.dataset.trend);
   history.replaceState(history.state,'',current);
   for(const link of root.querySelectorAll('nav a[href*="trend=1"]')){
     const url=new URL(link.href);url.searchParams.set('tab22',button.dataset.trend);link.href=url;
   }
   for(const b of buttons)b.setAttribute('aria-pressed',String(b===button));
   for(const p of root.querySelectorAll('[data-trend-panel]'))p.hidden=p.id!==button.getAttribute('aria-controls');
 }
 for(const button of buttons)button.addEventListener('click',()=>select(button));
 // El identificador de actualización solo corresponde al envío que ya terminó.
 const loaded=new URL(location.href);
 if(loaded.searchParams.has('consulta')){
   loaded.searchParams.delete('consulta');
   history.replaceState(history.state,'',loaded);
 }
 const initial=loaded.searchParams.get('tab22');
 if(initial)for(const button of buttons)if(button.dataset.trend===initial)select(button);
})();
</script>
</section>
