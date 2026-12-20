<?php
$modules=['annual'=>'Informe anual','month'=>'Desempeño comercial','weekly'=>'Seguimiento semanal','marketing'=>'Mercadeo'];
$submenus=[
    'annual'=>$year===2026?['historico'=>'Resumen','conversiones'=>'Conversiones','fichas'=>'Fichas y PDF']:
        ['acuerdo'=>'Resumen','conversiones'=>'Conversiones']+(!empty($m)?[]:['prevencion'=>'Rechazos y desistimientos'])+['fichas'=>'Fichas y PDF'],
    'month'=>['resumen'=>'Resumen','actividad'=>'Evolución mensual','indicadores'=>'Indicadores','evaluacion'=>'Evaluación escrita','desarrollo'=>'Informe mensual · PDF'],
    'weekly'=>['corte'=>'Resumen','semana'=>!empty($allWeeks)?'Período':'Semana','acumulado'=>'Acumulado','causas'=>'Causas','acciones'=>'Acciones correctivas'],
    'marketing'=>$year===2026?['historico'=>'Resultados','canales'=>'Canales','publicidad'=>'Publicidad']:
        ['plan'=>'Plan','canales'=>'Canales','calendario'=>'Calendario']
];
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
<div><p><a href="<?= $h($base) ?>/finanzas/objetivos-estrategicos?presupuesto_anio=<?= $year ?>">← Objetivos estratégicos</a></p>
<h1><?= $modules[$view] ?> · Arrendamientos</h1></div>
<form method="get" id="advisor-year">
<input type="hidden" name="view" value="<?= $view ?>">
<label>Año<select id="report-year" name="year">
<?php foreach([2026,2027] as $yr):?><option value="<?= $yr ?>" <?= $year===$yr?'selected':'' ?>><?= $yr ?></option><?php endforeach ?>
</select></label>
<label>Período<select name="periodo">
<?php foreach([0=>'Todo el año']+$months as $num=>$monthName):?><option value="<?= $num ?>" <?= $num===$period?'selected':'' ?>><?= $monthName ?></option><?php endforeach ?></select></label>
<label>Consultor<select name="advisor">
<?php foreach([0=>['name'=>'Consolidado']]+$team as $pid=>$p):?>
<option value="<?= $pid ?>" <?= $pid===$id?'selected':'' ?>><?= $h($p['name']) ?></option><?php endforeach ?></select></label>
<?php if($view==='weekly'):?>
<label>Semana<select name="week"><option value="">Todas</option>
<?php foreach($weeks as $start=>$end):if($period&&(int)substr($start,5,2)!==$period&&(int)substr($end,5,2)!==$period)continue;?>
<option value="<?= $start ?>" <?= $start===($weekKey??$from)?'selected':'' ?>><?= date('d/m',strtotime($start)) ?> – <?= date('d/m',strtotime($end)) ?></option><?php endforeach ?></select></label>
<?php elseif(!empty($weekKey)):?><input type="hidden" name="week" value="<?= $weekKey ?>"><?php endif ?>
<button>Aplicar</button>
</form></div>
<nav class="module-row" aria-label="Informes de arrendamientos">
<?php foreach($modules as $key=>$label):?>
<a href="?<?= $h(http_build_query($navigation[$key])) ?>" <?= $view===$key?'aria-current="page"':'' ?>><?= $label ?></a>
<?php endforeach ?></nav>
<nav class="report-nav" aria-label="Secciones de <?= $modules[$view] ?>">
<?php foreach($submenus[$view] as $anchor=>$label):?><a href="#<?= $anchor ?>"><?= $label ?></a><?php endforeach ?>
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

   const same=a.parentNode===sub;
   const target=new URL(same?location.href:a.href);
   const changed=year.value!=='<?= $year ?>'||fields.advisor.value!=='<?= $id ?>'||fields.periodo.value!=='<?= $period ?>'||(fields.week?.value||'')!=='<?= $weekKey??'' ?>';
   if(same&&!changed)return;
   if(same){e.preventDefault();target.hash=a.hash;}
   for(const k of ['year','advisor','periodo'])target.searchParams.set(k,fields[k].value);
   if(target.searchParams.get('view')==='month')target.searchParams.set('month',fields.periodo.value);
   if(fields.week&&fields.week.value.startsWith(year.value+'-'))target.searchParams.set('week',fields.week.value);
   else target.searchParams.delete('week');
   if(same){for(const k of ['person','stage','saved'])target.searchParams.delete(k);location.assign(target.href)}
   else a.href=target.href;
 });
})();
</script>
