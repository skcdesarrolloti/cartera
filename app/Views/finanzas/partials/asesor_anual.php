<?php
use App\Services\AdvisorReview as Review;
use App\Services\StrategicObjectivesService;
$through=StrategicObjectivesService::closedMonth($year);
$activities=[9=>'Negocios',14=>'Estudios',3=>'Precaptaciones',5=>'Captaciones'];
$observed=static fn(int $month,int $key)=>$results[$month][$key===14?'total':$key]??null;
$detail=static fn(int $month)=>'?'.http_build_query(['view'=>'month','advisor'=>$id,'year'=>$year,'month'=>$month]).'#detalle-mes';
?>
<style>
.annual-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:16px}
.annual-head,.trend header,.series-key{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.trend{margin:0;background:#fbfdff;border:1px solid #dce7ed;border-radius:12px;padding:14px 14px 6px}
.trend header{margin:0 0 4px;border:0;background:none;padding:0}.trend h3{font-size:17px;margin:0;color:#173853}
.trend svg{display:block;width:100%;height:auto}.trend .pct{border-radius:7px;background:#dff4ed;color:#065747;padding:3px 8px;font-weight:700}
.trend .under{background:#fff0d2;color:#774c00}.trend .focus{fill:#e3effc}.trend .selection:hover rect:first-child,.trend .selection:focus rect:first-child{fill:#d2e6fd}
.trend svg text{font:12px system-ui;fill:#244567}.trend .real{fill:#007b70}.trend .goal{fill:#234d80}
.series-key{justify-content:flex-start;gap:16px;font-size:14px}.series-key i{display:inline-block;width:16px;border-radius:2px;margin-right:6px}.series-key .goal{height:4px;background:#234d80;vertical-align:middle}.series-key .real{height:13px;background:#007b70}.series-key .missing{height:12px;background:#ffdfa0}
.year-table th{text-align:right}.year-table th:first-child{text-align:left}.year-table th:first-child,.year-table td:first-child{position:sticky;left:0;background:#edf4fa}
.year-table .chosen td{background:#ddecfc;font-weight:650}.year-table td.unavailable{background:#fff4d7;color:#725315}
.year-table .yes{color:#006657}.year-table .goal-text{color:#48657d}.year-table .selected{font-weight:700}
.year-charts .muted{font-size:13px}.annual-head h2{margin:0}
@media(max-width:1150px){.annual-grid{grid-template-columns:1fr}}
@media print{
 @page{size:A4 landscape;margin:9mm}
 body,.shell,main{display:block;background:white;margin:0;padding:0}
 aside,main>header,main>section:not(.year-charts),.year-charts button,.screen-only{display:none!important}
 .year-charts{border:none;padding:0;margin:0;overflow:visible}
 .annual-grid{grid-template-columns:repeat(2,1fr);gap:6px}.trend{padding:5px;break-inside:avoid}.trend svg{max-height:47mm}
 .performance,.year-table{break-before:page}.performance svg{max-height:37mm}.performance .annual-grid{margin-top:4px}.performance .muted{font-size:11px}.performance .trend header{font-size:11px;margin:0}.performance .trend h3{font-size:13px}.year-charts .scroll{overflow:visible}.year-table th,.year-table td{font-size:11px;padding:6px 4px}
 .year-charts *{print-color-adjust:exact}.year-table a{text-decoration:none;color:inherit}
}
</style>
<section class="year-charts" id="comparativo">
<div class="annual-head"><h2><?= $h($data['name']) ?> · <?= $h($data['period']) ?></h2>
<a class="btn active screen-only" href="?view=month&amp;advisor=<?= $id ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?>&amp;preview=<?= $h($nonce) ?>">Descargar PDF</a></div>
<p class="muted"><?= $h($data['source'].' · '.$data['date']) ?> · Bogotá. <?= $through?'Resultados hasta '.mb_strtolower($months[$through]).' en meses con datos.':'Año por iniciar. Se muestran las metas.' ?></p>
<nav class="report-nav screen-only" aria-label="Secciones del informe">
<a href="#resumen">Resumen</a><a href="#actividad">Evolución mensual</a><a href="#indicadores">Indicadores</a><a href="#evaluacion">Evaluación escrita</a>
</nav>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const links=document.querySelectorAll('.report-nav a');
 function choose(){
   const key=location.hash.slice(1);
   const target=({'detalle-mes':'evaluacion',documentos:'evaluacion'})[key]||(['actividad','indicadores','evaluacion'].includes(key)?key:'resumen');
   document.querySelectorAll('[data-panel]').forEach(el=>el.classList.toggle('current',el.dataset.panel===target));
   links.forEach(link=>link.hash==='#'+target?link.setAttribute('aria-current','page'):link.removeAttribute('aria-current'));
   document.body.classList.add('switching');
   if(key==='documentos')document.getElementById(key).scrollIntoView();
 }
 choose();window.addEventListener('hashchange',choose);
});
</script>
<?php require __DIR__.'/asesor_valores.php'; ?>
<div data-panel="actividad"><h2 class="activity-print">Actividad por mes · <?= $year ?></h2>
<div class="series-key"><span><i class="real"></i>Resultado</span><span><i class="goal"></i>Meta mensual</span><span><i class="missing"></i>Sin resultado confirmado</span><span class="screen-only">Elige un mes para abrir su evaluación.</span></div>
<div class="annual-grid">
<?php foreach($activities as $code=>$activity):
$done=$expected=$count=$annual=$valid=0;$peak=1;
foreach($months as $j=>$label){
    $goal=$goals[$j][$code]??null;$value=$observed($j,$code);
    $peak=max($peak,$goal??0,$value??0);
    if($goal!==null){$annual+=$goal;$valid++;}
    if($value!==null&&$goal!==null){$done+=$value;$expected+=$goal;$count++;}
}
?>
<figure class="trend" style="order:<?= [9=>1,14=>5,5=>7,3=>8][$code] ?>">
<header><h3><?= $activity ?></h3>
<?php if($expected>0):?><span class="pct <?= $done<$expected?'under':'' ?>"><?= Review::pct($done,$expected) ?> acumulado</span><?php endif ?></header>
<div class="muted"><?= $count?"$done de $expected en $count meses comparables":'Sin resultados comparables' ?> · Meta anual <?= $valid===12?$annual:'pendiente' ?></div>
<svg viewBox="0 0 504 175" role="group" aria-label="<?= $activity ?> por mes">
<?php foreach([0,1,2]as$step):$y=137-$step*51;?>
<line x1="0" x2="504" y1="<?= $y ?>" y2="<?= $y ?>" stroke="#d6e2e9" stroke-dasharray="3 3"/>
<?php endforeach ?>
<?php foreach($months as $j=>$label):
$x=21+42*($j-1);$goal=$goals[$j][$code]??null;$val=$observed($j,$code);
$gy=137-round(102*($goal??0)/$peak);$vy=137-round(102*($val??0)/$peak);
$missing=$goal===0&&$val===null?'Sin meta activa':($j>$through?'Abierto o futuro':'Pendiente');
$desc=$label.' · '.$activity.' · Meta '.($goal??'pendiente').' · Resultado '.($val??$missing);
?>
<a class="selection" href="<?= $h($detail($j)) ?>" aria-label="<?= $h($desc) ?>">
<title><?= $h($desc) ?></title>
<rect x="<?= $x-20 ?>" y="4" width="40" height="169" rx="5" fill="transparent" class="<?= $j===$m?'focus':'' ?>"/>
<?php if($val!==null):?>
<rect x="<?= $x-10 ?>" y="<?= $vy ?>" width="20" height="<?= 137-$vy ?>" rx="3" class="real"/>
<?php elseif($goal!==0):?><rect x="<?= $x-9 ?>" y="131" width="18" height="6" rx="2" fill="#ffdfa0"/><?php endif ?>
<?php if($goal!==null&&$goal>0):?>
<rect x="<?= $x-15 ?>" y="<?= $gy-2 ?>" width="30" height="4" rx="2" stroke="white" class="goal"/>
<?php endif ?>
<text x="<?= $x ?>" y="<?= min($vy,$gy)-8 ?>" text-anchor="middle" style="font-weight:650"><?= $val??($goal?:'—') ?></text>
<text x="<?= $x ?>" y="159" text-anchor="middle" <?= $j===$m?'style="font-weight:bold"':'' ?>><?= mb_substr($label,0,3) ?></text>
</a>
<?php endforeach ?></svg></figure>
<?php endforeach ?>
<?php require __DIR__."/asesor_canon.php"; ?></div>
<p class="muted">Sobre la barra se muestra el resultado. Si falta, el número sobre la línea azul indica la meta. El acumulado compara solo meses con resultado y meta disponibles.</p>
</div><div data-panel="indicadores">
<?php require __DIR__.'/asesor_indicadores.php'; ?>
<div class="year-table"><h2><?= $h($data['name']) ?> · Cuadro mensual <?= $year ?></h2>
<p>En cada actividad se lee <strong>resultado / meta</strong>. El azul identifica el mes seleccionado. Un guion sin meta indica que no hay asignación activa.</p>
<div class="scroll"><table><thead><tr><th>Mes</th><?php foreach($activities as $activity):?><th><?= $activity ?></th><?php endforeach ?><th>Eficacia</th><th>Eficiencia</th><th>Efectividad</th><th>Productividad</th><th>Aprobación</th><th>Cierre</th></tr></thead><tbody>
<?php foreach($months as $j=>$label):$ind=Review::indicators($results[$j],$goals[$j]);?>
<tr class="<?= $m===$j?'chosen':'' ?>"><td><a href="<?= $h($detail($j)) ?>"><?= $label ?></a></td>
<?php foreach($activities as $code=>$activity):
$val=$observed($j,$code);$goal=$goals[$j][$code]??null;
$off=$val===null&&$goal===0;?>
<td class="<?= $off?'':($val===null||$goal===null?'unavailable':($val>=$goal?'yes':'')) ?>"><?= $off?'—':($val??'…').' / '.($goal??'…') ?></td>
<?php endforeach ?>
<?php foreach([0,1,2,3,5,6] as $i):$v=$ind[$i][2];?><td title="<?= $h($ind[$i][1]) ?>" class="<?= $v==='Pendiente'?'unavailable':'' ?>"><?= $v==='Pendiente'?'—':$v ?></td><?php endforeach ?></tr>
<?php endforeach ?></tbody><tfoot><tr><td><?= $through?'Al corte':'Plan anual' ?></td>
<?php foreach($activities as $code=>$activity):?><td><?= $accActual[$code===14?'total':$code]??'…' ?> / <?= $accTargets[$code]??'…' ?></td><?php endforeach ?>
<?php foreach([0,1,2,3,5,6] as $i):?><td><?= Review::format($i,$data['aggregate'][$i]) ?></td><?php endforeach ?></tr></tfoot></table></div>
<p class="muted">Eficacia = negocios entregados / meta. Eficiencia = tareas con estudio / tareas. Efectividad = entregas de aprobados / estudios. Aprobación = aprobados / estudios. Cierre = entregas de aprobados / aprobados. Productividad = entregas por asesor con meta y mes. El acumulado usa los cupos de asesor de cada mes con resultados.</p></div>
</div></section>
