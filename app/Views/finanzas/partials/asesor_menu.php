<?php
$supervision=$supervision??false;
$selectedAdvisor=$selectedAdvisor??$id;
$workArea=$supervision||$view==='weekly'?'supervision':(in_array($view,['marketing','markets'],true)?'markets':'month');
$workLabels=['month'=>'Consultores','markets'=>'Inteligencia de Mercados','supervision'=>'Supervisión'];
$modules=['annual'=>'Informe anual','month'=>'Desempeño comercial','weekly'=>'Seguimiento semanal','marketing'=>'Plan de mercadeo','markets'=>'Inteligencia de Mercados'];
$submenus=[
    'markets'=>['estrategia'=>'Demanda','inventario'=>'Oferta inmobiliaria',...($year===2027?['objetivo-oferta'=>'Oferta objetivo']:[]),'portales'=>'Portales','cupos'=>'Auditar cupos','acuerdos'=>'Acuerdos con Supervisión'],
    'annual'=>$year===2026?['historico'=>'Resumen','conversiones'=>'Conversiones','fichas'=>'Fichas y PDF']:
        ['acuerdo'=>'Resumen','conversiones'=>'Conversiones']+(!empty($m)?[]:['prevencion'=>'Rechazos y desistimientos'])+['fichas'=>'Fichas y PDF'],
    'month'=>['resumen'=>'Resumen','actividad'=>'Evolución mensual','indicadores'=>'Indicadores','evaluacion'=>'Evaluación escrita','desarrollo'=>!empty($m)?'Informe mensual · PDF':'Informe anual · PDF'],
    'weekly'=>['corte'=>'Resumen','semana'=>!empty($allWeeks)?'Período':'Semana','acumulado'=>'Acumulado','causas'=>'Causas','acciones'=>'Acciones correctivas'],
    'marketing'=>$year===2026?['historico'=>'Resultados','canales'=>'Canales','publicidad'=>'Publicidad']:
        ['plan'=>'Plan','canales'=>'Canales','calendario'=>'Calendario']
];
if($supervision)$submenus['month']=['equipo'=>'Equipo','acuerdos'=>'Acuerdos con Mercadeo']+($id&&$m?['desarrollo'=>'Informe individual']+(!empty($data['development'])&&!empty($canReview)?['reunion'=>'Reunión y compromisos']:[]):[]);
if(empty($canDiagnose))unset($submenus['markets']['portales'],$submenus['markets']['cupos']);
$sales=$sales??false;
$line=$sales?'venta':'arriendo';
if($sales&&$workArea!=='markets')$submenus['month']=['resumen'=>'Metas y resultados']+(!empty($salesReport['schedule'])?['presupuesto'=>'Mes a mes']:[]);
if(!empty($showRequests))$submenus[$view]['solicitudes']=$workArea==='markets'?'Solicitudes del equipo':($supervision?'Seguimiento':'Solicitudes y compromisos');
$period=$m??0;
$common=$context??['year'=>$year,'advisor'=>$id,'periodo'=>$period];
$navigation=[];
foreach($modules as $key=>$label){
    $navigation[$key]=['view'=>$key]+$common;
    if($key==='month')$navigation[$key]['month']=$period;
}
?>
<header class="advisor-menu">
<div class="advisor-title">
<div>
<?php if(!empty($personalLine)&&$view==='month'):?>Mi informe<?php elseif($workArea!=='month'||$view!=='month'||$selectedAdvisor):?>
<a href="?<?= $h(http_build_query(['view'=>'month','line'=>$line,'year'=>$year,'month'=>$period,'advisor'=>$workArea==='month'&&$view==='month'?0:$selectedAdvisor])) ?>">← <?= $workArea==='month'&&$view==='month'?'Volver al equipo':'Volver a Consultores' ?></a>
<?php else:?><a href="<?= $h($base.\App\Controllers\StrategicObjectivesController::PATH) ?>?presupuesto_anio=<?= $year ?>">← Objetivos estratégicos</a><?php endif ?>
<br><small>Inteligencia inmobiliaria · <?= $workArea==='markets'?'Mercadeo':($sales?'Ventas':'Arriendos') ?></small>
<h1><?= $workLabels[$workArea] ?></h1></div>
<form method="get" id="advisor-year">
<input type="hidden" name="view" value="<?= $supervision?'supervision':$view ?>">
<?php if($workArea==='markets'||!empty($personalLine)):?><input type="hidden" name="line" value="<?= $line ?>">
<?php else:?><label>Línea<select name="line"><option value="arriendo">Arriendos</option><option value="venta" <?= $sales?'selected':'' ?>>Ventas</option></select></label><?php endif ?>
<label>Año<select id="report-year" name="year">
<?php foreach([2026,2027] as $yr):?><option value="<?= $yr ?>" <?= $year===$yr?'selected':'' ?>><?= $yr ?></option><?php endforeach ?>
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
<button><?= $sales&&$workArea!=='markets'?'Consultar y actualizar':'Aplicar' ?></button>
</form></div>
<nav class="module-row" aria-label="Informes comerciales">
<?php foreach($workLabels as $key=>$label):if($key==='markets'&&isset($mayUpdate)&&!$mayUpdate)continue;if($key==='supervision'&&isset($manager)&&!$manager)continue;?>
<a href="?<?= $h(http_build_query(['view'=>$key,'line'=>$line,'advisor'=>$selectedAdvisor,'year'=>$year,'month'=>$period])) ?>" <?= $workArea===$key?'aria-current="page"':'' ?>><?= $label ?></a>
<?php endforeach ?></nav>
<nav class="report-nav" aria-label="Secciones de <?= $modules[$view] ?>">
<?php foreach($submenus[$view] as $anchor=>$label):?><a href="#<?= $anchor ?>"><?= $label ?></a><?php endforeach ?>
<?php if($workArea==='supervision'&&!empty($canDiagnose)):?><a data-route href="?view=markets&amp;line=<?= $line ?>&amp;year=<?= $year ?>&amp;advisor=<?= $selectedAdvisor ?>&amp;month=<?= $period ?>#portales">Diagnóstico de portales</a><?php endif ?>
<?php if($sales&&$workArea!=='markets'):?>
<a data-route href="<?= $h($base.\App\Controllers\RentalDemandController::PATH.'?'.http_build_query(['view'=>'alertas','line'=>'venta','advisor'=>$id,'year'=>$year,'month'=>$period])) ?>">Atención de ventas</a>
<?php elseif($workArea==='month'):?>
<a data-route href="<?= $h($base.\App\Controllers\RentalDemandController::PATH.'?'.http_build_query(['view'=>'evolucion','advisor'=>$id,'year'=>$year,'month'=>$period])) ?>">Demanda y atención</a>
<a data-route href="?<?= $h(http_build_query($navigation[$view==='annual'?'month':'annual'])) ?>"><?= $view==='annual'?'Desempeño mensual':'Informe anual' ?></a>
<?php elseif($workArea==='supervision'):?>
<a data-route href="?<?= $h(http_build_query(['view'=>$view==='weekly'?'supervision':'weekly','advisor'=>$id,'year'=>$year,'month'=>$period])) ?>"><?= $view==='weekly'?'Reuniones':'Seguimiento semanal' ?></a>
<?php elseif($view==='markets'):?>
<a data-plan href="?view=marketing&amp;line=<?= $line ?>&amp;year=2027&amp;advisor=<?= $selectedAdvisor ?>&amp;month=<?= $period ?>">Plan 2027</a>
<?php endif ?>
</nav>
</header>
<script>
(()=>{
 const header=document.querySelector('.advisor-menu'),year=document.getElementById('report-year');
 new ResizeObserver(()=>header.parentElement.style.setProperty('--bar-height',(header.offsetHeight+10)+'px')).observe(header);
 const nav=header.querySelector('.module-row'),sub=header.querySelector('.report-nav');
 const reveal=(bar,item)=>{if(item)bar.scrollLeft=item.offsetLeft-(bar.clientWidth-item.offsetWidth)/2};
 reveal(nav,nav.querySelector('[aria-current]'));
 const mark=()=>{
   const key=location.hash.slice(1);
   const mapped=key==='actividad'&&sub.querySelector('a[href="#calendario"]')?'calendario':key;
   const matched=[...sub.children].find(a=>a.hash==='#'+mapped)||sub.firstElementChild;
   for(const a of sub.children) a===matched?a.setAttribute('aria-current','location'):a.removeAttribute('aria-current');
   reveal(sub,matched);
 };
 mark();window.addEventListener('hashchange',mark);

 const form=year.form,fields=form.elements;
 form.addEventListener('submit',()=>{if(location.hash==='#desarrollo')form.action=location.pathname+'#desarrollo';});
 fields.line.addEventListener('change',()=>{
   const next=new URL(location.pathname,location.origin);
   let advisor=0;
   try{
     sessionStorage.setItem('skc.consultor.<?= $line ?>',fields.advisor.value);
     advisor=sessionStorage.getItem('skc.consultor.'+fields.line.value)||0;
   }catch{}
   next.search=new URLSearchParams({view:'<?= $workArea ?>',line:fields.line.value,year:year.value,month:fields.periodo.value,advisor});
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

   if(location.hash&&sub.querySelector('[aria-current]')?.hash===location.hash)form.action=location.hash;
 });
 for(const a of [...nav.children,...sub.children])a.addEventListener('click',e=>{
   if(!year.reportValidity()){e.preventDefault();return}

   if(a.hasAttribute('data-plan')){const plan=new URL(a.href);plan.searchParams.set('month',fields.periodo.value);a.href=plan.href;return;}
   const same=a.parentNode===sub&&!a.hasAttribute('data-route');
   const target=new URL(same?location.href:a.href);
   const changed=year.value!=='<?= $year ?>'||fields.advisor.value!=='<?= $selectedAdvisor ?>'||fields.periodo.value!=='<?= $period ?>'||(fields.week?.value||'')!=='<?= $weekKey??'' ?>';
   if(same&&!changed)return;
   if(same){e.preventDefault();target.hash=a.hash;}
   for(const k of ['year','advisor','periodo'])target.searchParams.set(k,fields[k].value);
   target.searchParams.set('month',fields.periodo.value);
   if(fields.week&&fields.week.value.startsWith(year.value+'-'))target.searchParams.set('week',fields.week.value);
   else target.searchParams.delete('week');
   if(same){for(const k of ['person','stage','saved'])target.searchParams.delete(k);location.assign(target.href)}
   else a.href=target.href;
 });
})();
</script>
