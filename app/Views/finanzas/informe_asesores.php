<?php
use App\Services\AdvisorReview as R;
$h=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$money=static fn($n)=>$n===null?'Pendiente':'$ '.number_format($n,0,',','.');
$months=R::MONTHS;
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Asesores y mercadeo · SKC</title><style>
*{box-sizing:border-box}body{margin:0;color:#183957;background:#eef4f8;font:15px/1.5 system-ui,sans-serif}.shell{display:grid;grid-template-columns:245px minmax(0,1fr)}aside{background:#204c72;color:white;padding:18px}.menu-link{color:white;display:block;text-decoration:none;padding:7px;font-size:14px}.menu-section-title{margin-top:18px;font-size:11px;font-weight:700}main{padding:24px;min-width:0}section,header{background:white;border-radius:14px;padding:22px;margin:0 0 18px;border:1px solid #d4e1ea}
h1,h2,h3{margin:0 0 10px;line-height:1.25}h1{font-size:26px}h2{font-size:20px}h3{font-size:16px;color:#006a64}a{color:#0756a1}p{margin:8px 0 14px}nav,form.flex,.cards{display:flex;flex-wrap:wrap;gap:10px;align-items:end}button,.btn,select,textarea{font:inherit;padding:9px 13px;border:1px solid #b5cadb;border-radius:7px;background:white;color:#184777}button,.btn{cursor:pointer;font-weight:600;text-decoration:none}.active,button{background:#155d98;color:white}label{display:block;font-weight:600}textarea,select{display:block;width:100%;font-weight:400}textarea{margin-bottom:15px;min-height:90px}.scroll{overflow:auto;margin-bottom:12px}table{border-collapse:collapse;width:100%;font-size:14px}td,th{text-align:right;padding:9px;border-bottom:1px solid #d9e5ed;white-space:nowrap}td:first-child,th:first-child{text-align:left}th,tfoot{background:#e8f1f7;font-weight:700}td.wrap{white-space:normal;text-align:left;min-width:220px}.card{background:#e9f6f3;padding:14px;flex:1 1 155px;border-radius:9px}.card b{display:block;color:#00665d;font-size:21px}.warn{background:#fff2c9;padding:10px;border-radius:6px}.muted,small{color:#476783}summary{cursor:pointer;font-weight:650}details{margin-top:12px}button:disabled{opacity:.45} @media(max-width:850px){.shell{display:block}aside{display:none}main{padding:10px}section,header{padding:14px}}
main>header{position:relative}main>header p{font-size:13px;margin:0 0 5px}main>header h1{margin:0;font-size:23px}
main>.advisor-menu{padding:14px 20px 0}
@media(max-width:1200px){#advisor-year{width:100%}#advisor-year label{flex:1 1 auto}#advisor-year select{max-width:100%}}
@media(max-width:650px){#advisor-year{display:grid;grid-template-columns:1fr 1fr}#advisor-year label:nth-of-type(3){grid-column:1/-1}#advisor-year button{grid-column-end:-1}}
.advisor-title,#advisor-year{display:flex;align-items:center;gap:9px;flex-wrap:wrap}
.advisor-title{justify-content:space-between;margin-bottom:14px}
#advisor-year{align-items:end}#advisor-year select{max-width:245px;padding:8px 10px}#advisor-year label{font-size:14px;color:#35536b}#report-year{display:block;min-width:92px;font-weight:600}
#advisor-year button{padding:8px 14px}
.advisor-menu nav{position:relative;flex-wrap:nowrap;white-space:nowrap;overflow-x:auto;scrollbar-width:thin;scrollbar-color:#8aafc8 transparent;overscroll-behavior-x:contain}
.advisor-menu .report-nav{margin:5px 0 0;border:none;gap:2px 18px;flex-wrap:wrap}
.advisor-menu .report-nav a{font-size:14px;padding:9px 2px}.advisor-menu .report-nav a[aria-current]{color:#006a64;background:#eef9f7;border-radius:6px 6px 0 0;padding-inline:8px}
.report-download{display:flex;gap:8px;flex-wrap:wrap}
.report-download .btn{border-color:#ffda78;background:#ffeaac;color:#533600;font-weight:700}
.report-download .btn:hover{background:#ffda78}
main [hidden]{display:none!important}
@media(max-width:650px){#advisor-year label{min-width:0}#advisor-year select{width:100%;max-width:100%}}
#desarrollo .director-letter{padding:12px 20px;background:#eef8f6;border-left:4px solid #00675e;border-radius:8px;margin:18px 0 26px}#desarrollo .director-letter p{max-width:90ch;line-height:1.55}
#desarrollo .consultant-links,#desarrollo .agreement{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,235px),1fr));gap:14px;margin:24px 0;padding:16px;background:#eef5fa;border:1px solid #d2e3ed;border-radius:12px}
#desarrollo .consultant-links a{display:block;padding:7px}
#desarrollo .agreement input,#desarrollo .agreement select{display:block;width:100%;padding:9px;min-width:0;box-sizing:border-box}
#desarrollo .agreement label{min-width:0}
#desarrollo .review-check input{flex:none}
#desarrollo .sheet{overflow:auto;margin:12px 0 22px}
#desarrollo .review-check{display:flex;gap:10px;align-items:center;margin:16px 0}
#desarrollo input[type=checkbox]{width:20px;height:20px}
@media print{#desarrollo{display:none}}
.advisor-menu .report-nav a:hover{color:#00776d}
.advisor-menu a:focus-visible{outline:2px solid #007c76;outline-offset:-2px}
@media(min-width:900px) and (min-height:720px){main>.advisor-menu{position:sticky;top:0;z-index:5;box-shadow:0 4px 10px #15375409}main [id]{scroll-margin-top:var(--bar-height,230px)}}
@media(max-width:850px){main>.advisor-menu{padding:12px 12px 0}.advisor-title h1{font-size:19px}}
@media screen{.switching [data-panel]:not(.current){display:none}}
.report-nav{flex-wrap:wrap;gap:6px 16px;border-bottom:1px solid #d6e4ec;margin-bottom:16px}
.report-nav a{padding:8px 3px;text-decoration:none;color:#496179;font-weight:600;border-bottom:3px solid transparent}
.report-nav a[aria-current]{color:#005da0;border-color:#007c76}
.team-bars td{vertical-align:top}.team-bars td:first-child,.team-bars th:first-child{position:sticky;left:0;background:#f3f8fb;white-space:normal;min-width:125px}
.team-bars .track{display:block;height:7px;background:#e7eef4;margin:5px 0;border-radius:5px;min-width:76px}
.team-bars i{display:block;height:100%;border-radius:5px;background:#17689e}
.team-bars td:nth-child(-n+3) i{background:#007e73}
@media print{.team-bars td,.team-bars th{font-size:10px;padding:4px}}
#acuerdos input,#acuerdos select,#acuerdos textarea{border:1px solid #b5cadb;border-radius:7px;padding:9px;width:100%;font:inherit;min-width:0}
#acuerdos .board-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(190px,100%),1fr));align-items:end;gap:12px;margin-top:14px}
#acuerdos article{border-top:1px solid #d9e5ed;padding:12px 0}
#equipo a[aria-current]{background:#00685f;color:white}
@media print{body.market aside,body.market header,body.market #acuerdos,body.market button,body.market .btn{display:none!important}body.market .shell{display:block}body.market td,body.market th{font-size:9px;white-space:normal}body.market .scroll{overflow:visible}}
#solicitudes article{border-top:1px solid #d9e5ed;padding:14px 0;overflow-wrap:anywhere}
#solicitudes form{display:flex;align-items:end;gap:12px;flex-wrap:wrap;margin-top:12px}
#solicitudes label{flex:1 1 200px;min-width:0}
#solicitudes input,#solicitudes textarea,#solicitudes select{width:100%;padding:9px;border:1px solid #aac2d5;border-radius:7px;font:inherit}
#solicitudes textarea{min-height:74px}
@media print{#solicitudes form,body.sales aside,body.sales header,body.sales button{display:none!important}body.sales .shell{display:block}body.sales .scroll{overflow:visible}body.sales article{break-inside:avoid}}
</style></head><body class="<?= $view==='markets'?'market':(!empty($sales)?'sales':'') ?>"><div class="shell"><?php
$intelContext=['line'=>!empty($sales)?'venta':'arriendo','year'=>$year,'month'=>$m??0,'advisor'=>$selectedAdvisor??$id];
$intelModule=!empty($supervision)?'supervision':$view;
require __DIR__.'/partials/intelligence_sidebar.php'; ?>
<main>
<?php require __DIR__.'/partials/asesor_menu.php'; ?>
<?php if($supervision&&$view==='month'&&!empty($manager)&&empty($personalLine))require __DIR__.'/partials/supervision_diaria.php'; ?>
<?php if($view==='month'&&$id&&$m&&($manager||$personalLine)&&!isset($qualityKpi)&&!isset($listingQuality)):
$diagnosis=$sales?($salesReport['preventive']??[]):($data['preventive']??[]); if($diagnosis):?>
<section style="padding:14px;border-left:4px solid #007269;background:#f1f8f9">
<h3>Diagnóstico y apoyo · <?= $sales?'Ventas':'Arriendos' ?> · <?= $h(sprintf('%02d/%04d',$m,$year)) ?></h3>
<?php foreach($diagnosis as $title=>$message):?><p><strong><?= $h($title) ?></strong> · <?= $h($message) ?></p><?php endforeach ?>
</section>
<?php endif;endif ?>
<?php if(!empty($pairEnabled))require __DIR__.'/partials/compromisos_mes.php'; ?>
<?php if($view==='month'&&!$supervision&&(!empty($personalLine)||!empty($manager))&&!isset($qualityKpi)&&!isset($listingQuality))require __DIR__.'/partials/respuestas17.php'; ?>
<?php if(isset($qualityKpi)):require __DIR__.'/partials/asesor_kpi_calidad.php'; elseif(isset($listingQuality)):require __DIR__.'/partials/asesor_calidad.php'; elseif(!empty($teamTiming)):?>
<section id="tiempos-equipo">
<h2>Atención del equipo · Arriendos · <?= $m?$months[$m]:'Meses cerrados' ?> <?= $year ?></h2>
<?php if(!empty($search['timingGroups'])):
    require __DIR__.'/partials/mercados_tiempos.php';
    require __DIR__.'/partials/mercados_ayudas_demanda.php';
else:?><p>Sin grupos comparables para este período.</p><?php endif ?>
</section>
<?php elseif($view==='markets'): require __DIR__.'/partials/mercados.php';
elseif(!empty($sales)&&$view==='month'): require __DIR__.'/partials/asesor_ventas.php';
elseif($supervision): require __DIR__.'/partials/supervision.php';
elseif($year===2026&&in_array($view,['annual','marketing'],true)):require __DIR__.'/partials/asesor_historico.php'; ?>
<?php elseif($view==='weekly'):require __DIR__.'/partials/asesor_semanal.php'; ?>
<?php elseif($view==='annual'):?>
<?php require __DIR__.'/partials/asesor_acuerdo.php'; ?>
<?php elseif($view==='month'):?>
<?php if(!$post)require __DIR__.'/partials/asesor_anual.php'; ?>
<section data-panel="indicadores" id="detalle-mes"><h2><?= $h($data['name'].' · '.$data['period']) ?></h2><p class="muted"><?= $h($data['source'].' · '.$data['date']) ?> · Bogotá</p>
<?php if(!$m):?><p>Las metas del cuadro inferior corresponden a los meses con resultado disponible por actividad. Si el año no ha comenzado se presenta el plan anual.</p><?php endif ?>
<?php if($company):?><p>Consolidado de todos los registros del área, incluidos asesores anteriores. Base de productividad · <?= $data['staff']??'pendiente' ?> cupos de asesor con meta <?= $m?'en el mes':'sumados por mes' ?>.</p><?php endif ?>
<?php if(!$closed||!$data['actual']):?><p class="warn"><?= !$closed?'Mes abierto o futuro. Se muestran metas, sin calificar resultados.':'Sin resultados confirmados para esta asesora. Verifica el identificador y la carga del mes.' ?></p><?php endif ?>
<div class="scroll"><table><tr><th>Actividad</th><th>Meta</th><th>Resultado</th><th>Ejecución</th></tr>
<?php foreach($data['metrics']as$row):?><tr><?php foreach($row as $x):?><td class="<?= $x==='Pendiente'?'warn':'' ?>"><?= $h($x) ?></td><?php endforeach ?></tr><?php endforeach ?></table></div>
<h2>Indicadores y porcentajes de conversión</h2>
<p>Conversión necesaria del período <b><?= $data['targetRate'] ?></b> · Meta de negocios ÷ meta de estudios.</p>
<div class="scroll"><table><tr><th>Indicador</th><th>Fórmula</th><th>Resultado</th></tr>
<?php foreach($data['kpi']as[$label,$formula,$v]):?><tr><td><?= $h($label) ?></td><td class="wrap"><?= $h($formula) ?></td><td class="<?= $v==='Pendiente'?'warn':'' ?>"><?= $h($v) ?></td></tr><?php endforeach ?></table></div>
<details open><summary>Estudios y causas de seguimiento</summary><p>
<?php foreach(['aprobados'=>'Aprobados','entregados'=>'Entregados','aprobados_caidos'=>'Desistidos tras aprobación','rechazados'=>'Rechazados','aplazados'=>'Aplazados','desistidos'=>'Desistidos iniciales','esperando'=>'Esperando','tasks'=>'Tareas','linked'=>'Tareas con estudio'] as $k=>$l):?><?= $l ?> <b><?= $data['actual'][$k]??'Pendiente' ?></b> · <?php endforeach ?></p></details>
<details><summary>Academia · ¿Por qué las cifras pueden diferir?</summary><p>Los estudios se agrupan por fecha de solicitud. Los negocios se cuentan en Ocupaciones según la entrega. Un trámite puede cerrarse en otro mes. Captaciones ÷ precaptaciones es una relación de volúmenes del período, no el seguimiento de los mismos inmuebles. La eficiencia mide el avance de tareas a estudio. La productividad es negocios por asesor con meta, por mes. En empresa se divide el total de entregas del área por el número de personas con meta de negocios positiva, incluso si no cerraron. El acumulado usa la suma de esos cupos mensuales.</p><p>Una base sin registros o un denominador cero queda pendiente. Un registro de cero confirmado dentro de una serie con datos sí puede ser resultado. Las fuentes se actualizan al consultar. Las evaluaciones guardadas mantienen su versión.</p></details></section>
<?php if(isset($data['score'])): ?><section data-panel="kpi" id="kpi"><?php require __DIR__.'/partials/asesor_kpi.php'; ?></section><?php endif ?>
<section data-panel="evaluacion" id="evaluacion"><h2>Evaluación y compromisos</h2>
<?php if($error):?><p class="warn"><?= $h($error) ?></p><?php endif ?>
<?php if($closed&&$data['actual']):?>
<p>Revisa las sugerencias antes de guardar. Si ya hay versiones, se muestran las notas de la última evaluación.</p><form method="post" id="review"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="nonce" value="<?= $h($nonce) ?>">
<?php foreach($fields as $j=>$label):?><label><?= $label ?><textarea maxlength="1200" name="note<?= $j ?>" <?= $j<2?'required':'' ?>><?= $h($notes[$label]) ?></textarea></label><?php endforeach ?>
<p>Se conserva la información de esta consulta, incluidos los campos pendientes. No cambia la compensación ni envía mensajes.</p><button>Guardar evaluación</button></form>
<script>const form=document.querySelector('#review');let dirty=false;form.oninput=()=>dirty=true;form.onsubmit=()=>dirty=false;window.onbeforeunload=e=>{if(dirty){e.preventDefault();e.returnValue=''}};</script>
<?php else:?><p>La evaluación escrita se habilita con resultados de un mes cerrado.</p><?php endif ?></section>
<?php if(!empty($showRequests))require __DIR__.'/partials/solicitudes_comerciales.php'; ?>
<?php if($id){require __DIR__.'/partials/asesor_desarrollo.php';} ?>
<?php else:require __DIR__.'/partials/plan_mercadeo.php';endif ?>
<?php if(!empty($showRequests)&&($sales||$supervision||$view==='markets'))require __DIR__.'/partials/solicitudes_comerciales.php'; ?>
<?php require __DIR__.'/partials/asesor_lectura.php'; ?>
</main></div></body></html>
