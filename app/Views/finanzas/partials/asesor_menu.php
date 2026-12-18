<?php
$modules=['annual'=>'Informe anual','month'=>'Desempeño comercial','weekly'=>'Seguimiento semanal','marketing'=>'Mercadeo'];
$submenus=[
    'annual'=>$year===2026?['historico'=>'Resultados','conversiones'=>'Conversiones','fichas'=>'Asesores']:
        ['acuerdo'=>'Metas de conversión']+(!empty($m)?[]:['prevencion'=>'Rechazos y desistimientos'])+['fichas'=>'Fichas y PDF'],
    'month'=>['resumen'=>'Resumen','actividad'=>'Evolución mensual','indicadores'=>'Indicadores','evaluacion'=>'Evaluación escrita'],
    'weekly'=>['corte'=>'Resumen','semana'=>'Semana','acumulado'=>'Acumulado','causas'=>'Causas','acciones'=>'Acciones correctivas'],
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
<label>Asesor o empresa<select name="advisor">
<?php foreach([0=>['name'=>'Empresa consolidada']]+$team as $pid=>$p):?>
<option value="<?= $pid ?>" <?= $pid===$id?'selected':'' ?>><?= $h($p['name']) ?></option><?php endforeach ?></select></label>
<label>Año
<input id="report-year" type="text" name="year" list="available-years" inputmode="numeric" required pattern="2026|2027" maxlength="4" title="Años disponibles 2026 y 2027" value="<?= $year ?>">
<datalist id="available-years"><option value="2026"></option><option value="2027"></option></datalist></label>
<?php if($view==='weekly'):?>
<label>Semana<select name="week"><?php foreach($weeks as $start=>$end):?>
<option value="<?= $start ?>" <?= $start===$from?'selected':'' ?>><?= date('d/m',strtotime($start)) ?> – <?= date('d/m',strtotime($end)) ?></option><?php endforeach ?></select></label>
<input type="hidden" name="periodo" value="<?= $period ?>">
<?php else:?>
<label>Período<select name="periodo">
<?php foreach([0=>'Todo el año']+$months as $num=>$monthName):?><option value="<?= $num ?>" <?= $num===$period?'selected':'' ?>><?= $monthName ?></option><?php endforeach ?></select></label>
<?php if(!empty($weekKey)):?><input type="hidden" name="week" value="<?= $weekKey ?>"><?php endif ?>
<?php endif ?>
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
 year.addEventListener('focus',()=>year.select());
 const form=year.form,fields=form.elements;
 const sync=()=>{
   if(fields.week?.tagName==='SELECT'&&fields.week.value!==fields.week.querySelector('option[selected]')?.value)
     fields.periodo.value=Number(fields.week.value.slice(5,7));
 };
 form.addEventListener('submit',()=>{
   sync();
   if(location.hash&&sub.querySelector('[aria-current]')?.hash===location.hash)form.action=location.hash;
 });
 for(const a of [...nav.children,...sub.children])a.addEventListener('click',e=>{
   if(!year.reportValidity()){e.preventDefault();return}
   sync();
   const same=a.parentNode===sub;
   const target=new URL(same?location.href:a.href);
   const changed=year.value!==year.defaultValue||fields.advisor.value!=='<?= $id ?>'||fields.periodo.value!=='<?= $period ?>'||(fields.week?.value||'')!=='<?= $weekKey??'' ?>';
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
