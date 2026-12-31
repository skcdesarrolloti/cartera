<?php
use App\Services\AdvisorQualityGoals;
$qualityLink=static fn(string $op,int $person)=>'?'.http_build_query(['view'=>'month','line'=>$op,'year'=>2027,'month'=>$m,'advisor'=>$person,'qualityInfo'=>1,'kpiInfo'=>1]).'#kpi-calidad';
?>
<section id="kpi-calidad">
<h2>KPI de Consultores · Calidad de la información · <?= $sales?'Ventas':'Arriendos' ?></h2>
<?php if(!empty($mayUpdate)&&empty($personalLine))require __DIR__.'/kpi_descartes.php'; ?>
<?php if($year!==2027): ?>
<p>Estas metas se definieron para 2027. <a href="<?= $h($qualityLink($line,$id)) ?>">Consultar metas de 2027</a></p>
<?php else: ?>
<nav aria-label="Metas por línea">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op=>$title): ?>
<a class="btn <?= $line===$op?'active':'' ?>" href="<?= $h($qualityLink($op,$line===$op?$id:0)) ?>"><?= $title ?></a>
<?php endforeach ?>
</nav>
<p><strong><?= $h($team[$id]['name']??'Equipo consolidado') ?> · <?= $h($m?$months[$m]:'Todo el año') ?> 2027</strong>. Las metas mensuales son comunes a todos los consultores de esta línea durante 2027. Editarlas afecta a toda la línea.</p>
<p>Control interno de la calidad del registro. No modifica la compensación ni suma puntos al indicador de calidad comercial del 3.1.6.</p>
<?php if(!isset($qualityRecord)): ?><p class="warn">No fue posible leer las metas. Vuelva a consultar antes de editar.</p>
<?php else: ?>
<?php if($qualityNotice==='saved'&&$qualityRecord): ?><p role="status">Metas guardadas.</p><?php elseif($qualityNotice==='failed'): ?><p class="warn">No se guardaron los cambios. Revise los valores y la versión vigente.</p><?php endif ?>
<p><b><?= $qualityRecord?'Versión guardada '.(int)$qualityRecord['version']:'Propuesta inicial · sin guardar' ?></b> · Un mínimo se cumple al igualarlo o superarlo. Un máximo se cumple al quedar en el límite o por debajo.</p>
<?php if(empty($mayUpdate)&&$editQuality): ?>
<form method="post" action="<?= $h($qualityLink($line,$id)) ?>">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
<input type="hidden" name="qualityLine" value="<?= $h($line) ?>">
<input type="hidden" name="qualityVersion" value="<?= (int)($qualityRecord['version']??0) ?>">
<?php endif ?>
<div class="scroll"><table><thead><tr><th>Indicador</th><th>Cómo se calcula</th><th>Exigencia</th><th>Meta 2027</th><th>Resultado</th></tr></thead><tbody>
<?php foreach(AdvisorQualityGoals::RULES as $key=>[$name,$formula,$direction,$unit,$default]):
$value=$qualityRecord['values'][$key]??$default; ?>
<tr><td><?= $h($name) ?></td><td class="wrap"><?= $h($formula) ?></td><td><?= $direction ?></td><td>
<?php if(empty($mayUpdate)&&$editQuality): ?><input type="number" style="width:87px;padding:6px" required step="0.01" min="<?= $unit==='%'?'0':'0.01' ?>" max="<?= $unit==='%'?100:8760 ?>" name="qualityGoals[<?= $key ?>]" aria-label="<?= $h($name.' · '.$line.' ('.$unit.')') ?>" value="<?= (float)$value ?>"><?php else: ?><?= (float)$value ?><?php endif ?> <?= $unit ?></td><td><?php if($key==='budget'): ?><span id="budgetResult47"><?= isset($qualityRecord['values'][$key])?'Por consultar':'Meta propuesta' ?></span><?php else: ?>Pendiente de API<?php endif ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php if(empty($mayUpdate)&&$editQuality): ?><button type="submit">Guardar metas de <?= $sales?'Ventas':'Arriendos' ?> · 2027</button></form><?php endif ?>
<div style="margin:16px 0">
<h3>Registro del presupuesto en Llamadas · 4.7</h3>
<?php if(!isset($qualityRecord['values']['budget'])): ?><p>Meta propuesta del 95 % para esta línea. Pendiente de guardar por Gerencia.</p><?php endif ?>
<details><summary>¿Cuándo cuenta como registro correcto?</summary>
<p>Se evalúa la última tarea de cada búsqueda en los meses cerrados. Solo se incluye cuando la API confirma la conciliación con la llamada, la respuesta y quién registró el dato. Una búsqueda con varios barrios cuenta una vez.</p>
<p><b>Sí tiene presupuesto.</b> <?= $sales?'Precio máximo de compra en COP totales.':'Canon máximo mensual en COP e indicación de si incluye administración.' ?> El máximo debe ser positivo. El mínimo es opcional y, si se registra, debe ser positivo y no superar el máximo.</p>
<p><b>No tiene presupuesto.</b> Es válido si se registró expresamente y no se consignaron importes. Una respuesta contradictoria o un «Sí» sin máximo válido reduce el resultado solo cuando el registro está conciliado.</p>
<p>El precio anunciado y los importes inferidos de notas no sustituyen la respuesta. Los casos sin trazabilidad quedan pendientes. El consolidado indica cuántos se excluyen. La evaluación individual se atribuye al editor confirmado, aunque otro consultor atienda la tarea.</p>
</details>
<button type="button" data-budget-year="2027">Consultar resultado 2027</button>
<?php if(!$id): ?><button type="button" data-budget-year="2026">Revisar base 2026</button><?php endif ?>
<p role="status" id="budgetStatus47">Pendiente de verificar la trazabilidad de Llamadas. La falta de evidencia no se califica como incumplimiento.</p>
</div>
<script>
(()=>{
 const status=document.getElementById('budgetStatus47'),result=document.getElementById('budgetResult47')
 const buttons=document.querySelectorAll('#kpi-calidad [data-budget-year]')
 const target=<?= json_encode($qualityRecord['values']['budget']??null) ?>;
 const fmt=x=>x.toLocaleString('es-CO',{maximumFractionDigits:2})
 for(const b of buttons)b.onclick=async()=>{
   const y=b.dataset.budgetYear,live=y==='2027'
   const params=new URLSearchParams({year:y,view:'month',month:'<?= (int)$m ?>',line:<?= json_encode($line) ?>,advisor:'<?= (int)$id ?>',qualityInfo:'1',kpiInfo:'1',budgetQuality:'1'})
   buttons.forEach(x=>x.disabled=true)
   if(live)result.textContent='Consultando…'
   status.textContent='Consultando Llamadas · '+y
   try{
     for(let step=0;step<18;step++){
       const res=await (window.marketFetch || fetch)(location.pathname+'?'+params,{cache:'no-store'})
       if(!res.ok)throw Error()
       const data=await res.json()
       if(data?.step){status.textContent='Consultando '+y+' · Etapa '+data.step;continue}
       if(data?.closed===false){
         if(live)result.textContent='Sin cierre'
         status.textContent=y+' · Período sin cierre. No se califica.';return
       }
       const r=data?.result
       if(!r)throw Error()
       const period=y+' · '+(data.from===data.to?'Mes '+data.from:'Meses '+data.from+' a '+data.to)
       const context=r.total==null?'':' · '+fmt(r.total)+' búsquedas · '+fmt(r.direct)+' con máximo directo válido · '+fmt(r.notes)+' con importe inferido · '+fmt(r.total-r.base)+' pendientes de trazabilidad'
       const label=r.base?fmt(r.rate)+' % ('+fmt(r.valid)+' de '+fmt(r.base)+')':'Sin registros evaluables'
       status.textContent=period+context+' · '+label+(live?'':' · Referencia histórica sin calificación.')
       if(live)result.textContent=!r.base?'Sin base evaluable':label+' · '+(target==null?'Meta por guardar':r.rate>=target?'Cumple':'Por mejorar')
       return
     }
     throw Error()
   }catch{
     if(live)result.textContent='Sin dato'
     status.textContent='No fue posible verificar '+y+'. Intente de nuevo o consulte un mes cerrado.'
   }finally{buttons.forEach(x=>x.disabled=false)}
 }
})()
</script>
<?php endif ?>
<p class="warn">Para los cuatro indicadores de fichas falta el historial de intentos de publicación, campo, editor, devolución y corrección validada. Hasta conciliarlo, no se muestran ceros ni se califica a los consultores.</p>
<details><summary>¿A quién se atribuye el error y cómo se cuenta?</summary>
<p>Se usa el editor confirmado de cada dato y el responsable del primer envío para la revisión de la ficha completa. Se excluyen las excepciones justificadas y la falta de comparables como motivos de error. Los casos sin trazabilidad se informan aparte.</p>
<p>Una corrección repetida sobre la misma incidencia no crea otra falla. Los mixtos se evalúan por operación. El acumulado se calcula sobre registros únicos y tiempos individuales del período, sin promediar porcentajes mensuales.</p>
</details>
<a href="<?= $h($to('month').'&qualityInfo=1#calidad-informacion') ?>">Revisar diagnóstico por inmueble</a>
<?php endif ?>
</section>
