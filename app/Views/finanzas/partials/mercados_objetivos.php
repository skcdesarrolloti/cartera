<?php
$growth=$marketData['growth']??[];
$goalPeriod=($m?$months[$m]:'Todo el año').' '.$year;
$hasCut=$cut>0&&$m<=$cut;
$fmtGoal=static fn($n)=>$n===null?'—':number_format($n,0,',','.');
?>
<section id="objetivos-mercadeo">
<style>
#objetivos-mercadeo .actions{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,265px),1fr));gap:14px;margin:16px 0}
#objetivos-mercadeo article{background:#eef6fa;border-radius:10px;padding:16px;line-height:1.55}
#objetivos-mercadeo article p{margin:6px 0 10px}
#objetivos-mercadeo .scroll{overflow-x:auto}
#objetivos-mercadeo progress{accent-color:#00786c;width:7rem;display:block;margin:4px 0 0 auto}
#objetivos-mercadeo details{margin:14px 0;padding:12px;border:1px solid #d6e4ee;border-radius:8px}
#objetivos-mercadeo summary{cursor:pointer;font-weight:600}
#objetivos-mercadeo .why{display:inline-grid;place-items:center;width:26px;height:26px;padding:0;margin-left:5px;border:1px solid #57839e;background:white;color:#104f77;border-radius:50%;font-weight:bold;cursor:pointer}
#objetivos-mercadeo .why[aria-expanded=true]{background:#104f77;color:white}
#objetivos-mercadeo .explanation{background:#e8f6f3;padding:14px;line-height:1.55;border-radius:8px;margin:10px 0;max-width:85ch}
</style>
<small>ARRENDAMIENTOS · <?= $h($goalPeriod) ?></small>
<h2>1.1 Crecimiento y fortalecimiento comercial</h2>
<p>Mercadeo ayuda a conseguir los inmuebles que buscan los clientes y a llevar interesados a los consultores. El resultado compartido se mide en contratos entregados y en cuántos permanecen en la empresa.</p>
<?php if(empty($growth['rows'])):?>
<p class="warn">No se pudo consultar el presupuesto. Vuelve a intentar antes de fijar prioridades.</p>
<?php else:?>
<h3>¿Dónde queremos llegar?</h3>
<?php if($hasCut):?>
<p><?= $h($periodLabel) ?> · Comparamos solo meses cerrados. Un saldo positivo es favorable, también cuando las salidas quedan por debajo del máximo.</p>
<?php else:?><p>Estamos en planeación. La comparación aparecerá al cerrar el período.</p><?php endif ?>
<div class="scroll"><table>
<thead><tr><th>Indicador de empresa</th><th><?= $m?'Meta del mes':'Meta anual' ?></th>
<?php if($hasCut):?><?php if(!$m):?><th>Meta al corte</th><?php endif ?><th>Resultado</th><th>Saldo frente al plan</th><?php endif ?></tr></thead>
<tbody>
<?php foreach($growth['rows'] as $code=>$metric):?>
<tr><td><?= $h($metric['label']) ?></td><td><strong><?= $fmtGoal($metric['target']) ?></strong></td>
<?php if($hasCut):?>
<?php if(!$m):?><td><?= $fmtGoal($metric['plan']) ?></td><?php endif ?>
<td><?= $fmtGoal($metric['actual']) ?>
<?php if($code!==50&&$metric['plan']>0&&$metric['actual']!==null):?>
<progress aria-label="<?= $h($metric['label']) ?> frente al plan" value="<?= min($metric['actual'],$metric['plan']) ?>" max="<?= $metric['plan'] ?>"></progress>
<?php endif ?></td>
<td><?= $metric['gap']>0?'+':'' ?><?= $fmtGoal($metric['gap']) ?></td>
<?php endif ?></tr>
<?php endforeach ?>
</tbody></table></div>
<?php $entries=$growth['rows'][9]['target'];$exits=$growth['rows'][50]['target'];
if(isset($entries,$exits)):?>
<p><strong>Crecimiento neto previsto de la cartera · <?= $fmtGoal($entries-$exits) ?> contratos</strong> si se cumplen las entregas y se alcanza el máximo de salidas.</p>
<?php endif ?>
<small>Fuente · Reportes Gerenciales, presupuesto de Arrendamientos por funcionario, ejecución mensual, estudios, colocaciones y desocupaciones. El guion indica que falta información para el período completo.</small>
<?php endif ?>
<h3>¿Qué le corresponde a Mercadeo?</h3>
<div class="actions">
<article><strong>1 · Identificar qué falta</strong><p>Compara las solicitudes con los inmuebles disponibles por barrio, tipo y precio. Confirma los casos inciertos antes de pautar.</p><a href="<?= $h($markets??'') ?>#objetivo-oferta">Revisar demanda y oferta →</a></article>
<article><strong>2 · Conseguir propietarios</strong><p>Elige un canal para cada faltante. Registra la procedencia y confirma con Captación qué unidades llegaron a publicarse.</p><a href="<?= $h($markets??'') ?>#origenes">Ver origen de captaciones →</a></article>
<article><strong>3 · Atraer arrendatarios</strong><p>Promueve la oferta disponible. Revisa con los consultores qué consultas pasaron a estudio y llegaron a entrega.</p><a href="<?= $h($markets??'') ?>#mercado-canales">Comparar canales →</a></article>
</div>
<?php if($year>=2027){
    require __DIR__.'/mercados_propietarios.php';
    require __DIR__.'/mercados_canales_plan.php';
} ?>
<?php if(!empty($growth['scenarios'])):?>
<h3>Oportunidades de Mercadeo · escenarios anuales <?= $year ?></h3>
<p>Propuesta pendiente de validación para todo el año. Pulsa cada <strong>?</strong> para ver su cálculo. El mínimo y el superior usan un margen propuesto del 10 %.</p>
<div class="scroll"><table><thead><tr><th>Oportunidades</th><th>Mínimo</th><th>Objetivo</th><th>Superior</th></tr></thead><tbody>
<?php $explanations=[];
foreach($growth['scenarios'] as $segment=>$scenario):?>
<tr><td><?= $h($segment) ?></td>
<?php foreach($scenario['levels'] as $i=>$level):
    $label=$segment.' · '.['Mínimo','Objetivo','Superior'][$i];
    $reason=$scenario['help'];
    if($i!==1&&$level!==null){
        $percentage=$i===0?90:110;
        $reason='Tomamos el '.$percentage.' % del objetivo anual. '.$fmtGoal($scenario['levels'][1]).' × '.$percentage.' % = '.number_format($scenario['levels'][1]*$percentage/100,1,',','.').'. Redondeamos hacia arriba a '.$fmtGoal($level).' oportunidades. El margen es una decisión de planeación pendiente de aprobación.';
    }
    $helpId='growth-help-'.count($explanations);
    $explanations[$helpId]=[$label,$reason];?>
<td><?= $fmtGoal($level) ?><button class="why" type="button" aria-label="<?= $h('Ver cálculo de '.$label) ?>" aria-controls="<?= $helpId ?>" aria-expanded="false">?</button></td>
<?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
<?php foreach($explanations as $helpId=>[$label,$reason]):?>
<div class="explanation" id="<?= $helpId ?>" hidden><strong><?= $h($label) ?></strong><br><?= $h($reason) ?></div>
<?php endforeach ?>
<script>
{
 const buttons=document.querySelectorAll('#objetivos-mercadeo .why');
 for(const button of buttons)button.addEventListener('click',()=>{
   const show=button.getAttribute('aria-expanded')!=='true';
   for(const item of buttons){
     const open=show&&item===button;
     item.setAttribute('aria-expanded',String(open));
     document.getElementById(item.getAttribute('aria-controls')).hidden=!open;
   }
 });
}
</script>
<p>Propietarios · una oportunidad por tarea de captación o recaptación. Arrendatarios · una búsqueda puede abarcar varios barrios.</p>
<?php endif ?>
<p><strong>Aporte atribuible a Mercadeo · por confirmar.</strong> El canal de la tarea por sí solo no acredita la campaña ni el área que generó el contacto.</p>
<p><strong>Cierre semanal</strong> · Revisa los pendientes antes de abrir otra solicitud. Acuerda con el consultor una acción, un responsable y una fecha de revisión.</p>
<a class="btn active" href="<?= $h($markets??'') ?>#necesidades">Revisar solicitudes y pendientes →</a>
</section>
