<?php
use App\Services\AdvisorGrowth as Growth;
use App\Services\AdvisorReview as Plan;
$selectedPlan=$period;
$agreed=Growth::funnel($team,[],0,2027,$selectedPlan,0,[],[]);
$baseline=[];
if(!$selectedPlan)foreach(['tasks','total','aprobados','entregados'] as $field)
    $baseline[$field]=array_sum(array_column(array_column($agreed,'actual'),$field));
$combined=Growth::consolidated($agreed,$baseline);
?>
<section id="acuerdo">
<div style="display:flex;gap:14px;flex-wrap:wrap;justify-content:space-between;align-items:center">
<h2><?= $h($id?$team[$id]['name']:'Consolidado') ?> · <?= $months[$period]??"Todo el año" ?> 2027</h2>
</div>
<?php $shownPlan=$id?$agreed[$id]:$combined; ?>
<div class="cards" style="margin:16px 0">
<?php foreach(['tasks'=>'1. Tareas previstas','studies'=>'2. Estudios','approved'=>'3. Aprobados · propuesta','deals'=>'4. Entregas'] as $field=>$name):?>
<div class="card <?= $field==='approved'?'warn':'' ?>"><?= $name ?><b><?= isset($shownPlan[$field])?number_format($shownPlan[$field],0,',','.'):'Pendiente' ?></b></div>
<?php endforeach ?></div>
<p class="muted">Metas del período. Las aprobaciones son una propuesta. La reserva de gestión se controla aparte.</p>
</section>
<section id="conversiones"><h2>Conversión por etapa · <?= $months[$period]??"Todo el año" ?> 2027</h2>
<?php $stageRows=$id?[$id=>$agreed[$id]]:$agreed+['company'=>$combined];require __DIR__.'/asesor_etapas.php'; ?>
<?php if(!$selectedPlan&&!$id):?><p class="muted">Referencia de enero a noviembre de 2026 · Tres asesoras con historial propio. Las dos nuevas usan las tasas conjuntas para estimar sus metas, sin volver a sumar los datos del equipo.</p><?php endif ?>
<details><summary>Academia · Cómo se proponen las aprobaciones</summary>
<p>Las metas de estudios y negocios admiten varias combinaciones de aprobación y cierre. Suponemos la misma mejora relativa en ambas tasas frente al historial. Multiplicamos cada tasa histórica por la raíz cuadrada de la efectividad necesaria dividida por la histórica. Redondeamos las aprobaciones anuales por asesor y distribuimos las adicionales a las entregas según la diferencia mensual entre estudios y negocios.</p>
<p>Las aprobaciones son una hipótesis de gestión. Las decide la aseguradora. El asesor puede revisar requisitos antes de radicar y hacer seguimiento a los aprobados hasta la firma. El consolidado divide los totales de cada etapa. Los porcentajes de meses con pocos casos pueden variar por redondeo.</p></details>
</section>
<?php if(!$selectedPlan)require __DIR__.'/asesor_prevencion.php'; ?>
<section id="fichas"><h2>Fichas y seguimiento</h2>
<p>Las fichas originales conservan la negociación del 17 de diciembre de 2026. La evaluación consulta el dashboard vigente e incluye las metas por etapa.</p>
<div class="scroll"><table><tr><th>Asesor</th><th>Ficha original</th><th>Evaluación y PDF actualizado</th></tr>
<?php foreach($team+[0=>['name'=>'Empresa consolidada']] as $key=>$person):if($id&&$id!==$key)continue;?>
<tr><td><?= $h($person['name']) ?></td><td><a href="?annual=<?= $key?:'equipo' ?>">Descargar PDF</a></td>
<td><a href="?<?= $h(http_build_query(['advisor'=>$key]+$navigation['month'])) ?>">Ver <?= $selectedPlan?mb_strtolower(Plan::MONTHS[$selectedPlan]):'todo el año' ?></a></td></tr>
<?php endforeach ?></table></div>
<?php if(!$id):?><a href="?annual=mercadeo">Plan inicial de mercadeo · PDF</a><?php endif ?></section>
