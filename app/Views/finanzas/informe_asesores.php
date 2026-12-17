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
.more{margin:0}.more nav{margin-top:10px}
@media(min-width:1000px){.more{position:absolute;right:18px;top:24px;background:white;z-index:2;border-radius:10px;padding:8px 15px}.more[open]{box-shadow:0 5px 24px #18395722}.more nav{display:grid}}
@media screen{.switching [data-panel]:not(.current){display:none}}
.report-nav{gap:16px;border-bottom:1px solid #d6e4ec;margin-bottom:16px}
.report-nav a{padding:8px 3px;text-decoration:none;color:#496179;font-weight:600;border-bottom:3px solid transparent}
.report-nav a[aria-current]{color:#005da0;border-color:#007c76}
.team-bars td{vertical-align:top}.team-bars td:first-child,.team-bars th:first-child{position:sticky;left:0;background:#f3f8fb;white-space:normal;min-width:125px}
.team-bars .track{display:block;height:7px;background:#e7eef4;margin:5px 0;border-radius:5px;min-width:76px}
.team-bars i{display:block;height:100%;border-radius:5px;background:#17689e}
.team-bars td:nth-child(-n+3) i{background:#007e73}
@media print{.team-bars td,.team-bars th{font-size:10px;padding:4px}}
</style></head><body><div class="shell"><aside><b>SKC · Gestión financiera</b>
<?php require dirname(__DIR__).'/dashboard/partials/legacy_sidebar_menu.php'; ?></aside><main>
<header><p><a href="<?= $h($base) ?>/finanzas/objetivos-estrategicos?presupuesto_anio=2027">← Seguimiento de objetivos estratégicos</a></p>
<h1><?= ['annual'=>'Informe anual de asesores','month'=>'Desempeño comercial','weekly'=>'Seguimiento semanal','marketing'=>'Plan de mercadeo 2027'][$view] ?> · Arrendamientos</h1><?php if(in_array($view,["annual","month"],true)):?><a href="?view=weekly&amp;year=<?= $view==="annual"?2027:$year ?>&amp;advisor=<?= $view==="annual"?0:$id ?>">Seguimiento semanal de rechazos y desistimientos →</a><?php endif ?>
<details class="more"><summary>Otros informes</summary><nav>
<?php foreach(['annual'=>'Informe anual de asesores','month'=>'Desempeño comercial','weekly'=>'Seguimiento semanal','marketing'=>'Plan de mercadeo 2027']as$key=>$title):if($key===$view)continue;?>
<a class="btn <?= $key===$view?'active':'' ?>" href="<?= $h($url) ?>?view=<?= $key ?>"><?= $title ?></a><?php endforeach ?></nav></details></header>
<?php if($view==='weekly'):require __DIR__.'/partials/asesor_semanal.php'; ?>
<?php elseif($view==='annual'):?>
<?php require __DIR__.'/partials/asesor_acuerdo.php'; ?>
<?php elseif($view==='month'):?>
<section><form class="flex" method="get"><input type="hidden" name="view" value="month">
<?php foreach(['advisor'=>array_column($team,'name',null),'year'=>[2026=>2026,2027=>2027],'month'=>[0=>'Todo el año']+$months]as$field=>$options):
if($field==='advisor')$options=[0=>'Empresa consolidada']+array_combine(array_keys($team),$options);?>
<label><?= ['advisor'=>'Asesor o empresa','year'=>'Año','month'=>'Período'][$field] ?><select name="<?= $field ?>">
<?php foreach($options as $v=>$l):?><option value="<?= $v ?>" <?= $v===['advisor'=>$id,'year'=>$year,'month'=>$m][$field]?'selected':'' ?>><?= $h($l) ?></option><?php endforeach ?></select></label><?php endforeach ?>
<button>Consultar</button></form>
<script>
const reportYear=document.querySelector('select[name="year"]');
reportYear.addEventListener('change',()=>reportYear.form.requestSubmit());
</script></section>
<?php if(!$post)require __DIR__.'/partials/asesor_anual.php'; ?>
<section data-panel="evaluacion" id="detalle-mes"><h2><?= $h($data['name'].' · '.$data['period']) ?></h2><p class="muted"><?= $h($data['source'].' · '.$data['date']) ?> · Bogotá</p>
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
<section data-panel="evaluacion" id="documentos"><h2>Evaluación escrita y versiones</h2>
<?php if($error):?><p class="warn"><?= $h($error) ?></p><?php endif ?>
<?php foreach($versions as $v):?><p><a href="?view=month&amp;advisor=<?= $id ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?>&amp;pdf=<?= (int)$v['version'] ?>">Descargar evaluación PDF · Versión <?= (int)$v['version'] ?></a></p><?php endforeach ?>
<?php if($closed&&$data['actual']):?>
<p>Revisa las sugerencias antes de guardar. Si ya hay versiones, se muestran las notas de la última evaluación.</p><form method="post" id="review"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="nonce" value="<?= $h($nonce) ?>">
<?php foreach($fields as $j=>$label):?><label><?= $label ?><textarea maxlength="1200" name="note<?= $j ?>" <?= $j<2?'required':'' ?>><?= $h($notes[$label]) ?></textarea></label><?php endforeach ?>
<p>Se conserva la información de esta consulta, incluidos los campos pendientes. No cambia la compensación ni envía mensajes.</p><button>Guardar evaluación y habilitar PDF</button></form>
<script>const form=document.querySelector('#review');let dirty=false;form.oninput=()=>dirty=true;form.onsubmit=()=>dirty=false;window.onbeforeunload=e=>{if(dirty){e.preventDefault();e.returnValue=''}};</script>
<?php else:?><p>La evaluación escrita se habilita con resultados de un mes cerrado.</p><?php endif ?></section>
<?php else:require __DIR__.'/partials/plan_mercadeo.php';endif ?>
</main></div></body></html>
