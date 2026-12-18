<?php
$modules=['annual'=>'Informe anual','month'=>'Desempeño comercial','weekly'=>'Seguimiento semanal','marketing'=>'Mercadeo'];
$submenus=[
    'annual'=>$year===2026?['historico'=>'Resultados','conversiones'=>'Conversiones','fichas'=>'Asesores']:
        ['acuerdo'=>'Metas de conversión']+(!empty($_GET['periodo'])?[]:['prevencion'=>'Rechazos y desistimientos'])+['fichas'=>'Fichas y PDF'],
    'month'=>['resumen'=>'Resumen','actividad'=>'Evolución mensual','indicadores'=>'Indicadores','evaluacion'=>'Evaluación escrita'],
    'weekly'=>['corte'=>'Resumen','semana'=>'Semana','acumulado'=>'Acumulado','causas'=>'Causas','acciones'=>'Acciones correctivas'],
    'marketing'=>$year===2026?['historico'=>'Resultados','canales'=>'Canales','publicidad'=>'Publicidad']:
        ['plan'=>'Plan','canales'=>'Canales','calendario'=>'Calendario']
];
$period=$view==='month'?$m:(int)($_GET['periodo']??0);
$period=$period>=0&&$period<=12?$period:0;
$weekKey=$view==='weekly'?$from:(string)($_GET['week']??'');
$common=['year'=>$year,'advisor'=>$id];
if($weekKey&&str_starts_with($weekKey,$year.'-'))$common['week']=$weekKey;
if($period)$common['periodo']=$period;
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
<?php foreach($navigation[$view] as $param=>$val):if($param==='year'||$param==='week')continue;?>
<input type="hidden" name="<?= $param ?>" value="<?= $h($val) ?>">
<?php endforeach ?>
<label for="report-year">Año</label>
<input id="report-year" type="text" name="year" list="available-years" inputmode="numeric" required pattern="2026|2027" maxlength="4" title="Años disponibles 2026 y 2027" value="<?= $year ?>">
<datalist id="available-years"><option value="2026"></option><option value="2027"></option></datalist>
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
 const nav=header.querySelector('.module-row'),sub=header.querySelector('.report-nav');
 const reveal=(bar,item)=>{if(item)bar.scrollLeft=item.offsetLeft-(bar.clientWidth-item.offsetWidth)/2};
 reveal(nav,nav.querySelector('[aria-current]'));
 const mark=()=>{
   const key=location.hash.slice(1);
   const matched=[...sub.children].find(a=>a.hash==='#'+key)||sub.firstElementChild;
   for(const a of sub.children) a===matched?a.setAttribute('aria-current','location'):a.removeAttribute('aria-current');
   reveal(sub,matched);
 };
 mark();window.addEventListener('hashchange',mark);
 year.addEventListener('focus',()=>year.select());
 for(const a of nav.children)a.addEventListener('click',e=>{
   if(!year.reportValidity()){e.preventDefault();return}
   const target=new URL(a.href);
   if(target.searchParams.get('year')!==year.value)target.searchParams.delete('week');
   target.searchParams.set('year',year.value);a.href=target.href;
 });
 document.addEventListener('submit',e=>{
   if(e.target.method.toLowerCase()!=='get'||!e.target.querySelector('input[type=hidden][name=year]'))return;
   if(!year.reportValidity()){e.preventDefault();return}
   e.target.elements.year.value=year.value;
 });
})();
</script>
