<?php
declare(strict_types=1);
$guideMoney=static fn($v)=>$v===null?'Sin dato':number_format((float)$v,2,',','.').' COP';
$catalogLessons=[];$specificCount=0;
foreach($componentRows as $row){$guide=\App\Services\BudgetAccountGuidance::profile((string)$row['code'],(string)$row['name']);$catalogLessons[]=[$row,$guide];if($guide['specific'])$specificCount++;}
?>
<section class="panel" id="budget-catalog-academy" aria-labelledby="catalog-academy-title">
  <h2 class="h4" id="catalog-academy-title">Fundamento y academia de todas las cuentas</h2>
  <p><strong><?php echo count($catalogLessons); ?> cuentas de detalle · <?php echo $specificCount; ?> con guía específica.</strong> Primero documentamos qué se presupuesta y cómo; los valores se definirán después. Las cuentas agrupadoras reúnen sus auxiliares y no requieren una segunda asignación.</p>
  <p class="small">Cada ficha contiene fundamento propuesto, alcance, soporte, método, controles y orientación para observaciones. Su preparación no registra presupuesto, no cambia los importes guardados y no quita el color de una cuenta sin valores. Los campos editables de fundamento y observaciones se abren con «Preparar análisis de esta cuenta».</p>
  <div class="d-flex gap-2 flex-wrap mb-3"><?php foreach(\App\Support\BudgetWorkspace::CATEGORIES as $key=>$category): ?><a class="btn btn-sm <?php echo $selectedCategory===$key?'btn-primary':'btn-outline-primary'; ?>" href="<?php echo $h($link(\App\Support\BudgetWorkspace::PATH.'/'.$key,['vista'=>'academia','cuenta'=>''])); ?>"><?php echo $h($category['title']); ?></a><?php endforeach; ?><a class="btn btn-sm btn-outline-primary" href="<?php echo $h($link(\App\Support\BudgetWorkspace::PATH,['vista'=>'academia','cuenta'=>''])); ?>">Todas</a></div>
  <label for="catalog-academy-search" class="form-label">Buscar en la documentación por cuenta o concepto</label><input type="search" id="catalog-academy-search" class="form-control mb-3" placeholder="Ejemplo: predial, acueducto, garantía, bancos...">
  <?php if($previousActualError): ?><div class="alert alert-warning">No fue posible consultar los resultados reales de <?php echo $budgetYear-1; ?>. No se sustituyeron por presupuesto ni por cero.</div><?php endif; ?>
  <div id="catalog-academy-status" class="small text-secondary mb-3" role="status"></div>
  <div id="catalog-academy-list">
  <?php foreach($catalogLessons as [$row,$guide]): $reference=\App\Services\BudgetPreviousActualService::summarize($actualSource,$budgetYear-1,(string)$row['code']); ?>
    <details class="border rounded p-3 mb-3 catalog-account-guide" data-code="<?php echo $h($row['code']); ?>">
      <summary><strong><?php echo $h($row['code'].' · '.$row['name']); ?></strong> <span class="small text-secondary">· <?php echo $guide['specific']?'Guía específica disponible':'Guía de familia; revisar alcance'; ?></span></summary>
      <dl class="mt-3 mb-3">
        <dt>Fundamento propuesto para esta cuenta</dt><dd><?php echo $h($guide['foundation']); ?></dd>
        <dt>Academia · alcance y soporte</dt><dd><?php echo $h($guide['scope'].' '.$guide['support']); ?></dd>
        <dt>Método y fórmula</dt><dd><?php echo isset($guide['payrollLesson'])?'Componente automático de nómina; confirmar mapeo vigente.':$h(\App\Services\BudgetAccountAnalysisService::METHODS[$guide['method']]).'.'; ?> <?php echo $h($guide['calculation']); ?></dd>
        <dt>Controles y límites</dt><dd><?php echo $h($guide['control']); ?></dd>
        <dt>Observaciones que debe completar el analista</dt><dd><?php echo $h($guide['observations']); ?></dd>
      </dl>
      <?php $normative=$guide['payrollLesson']['legal']['rules']??match($guide['key']){'board'=>\App\Services\BudgetAccountAcademy::boardRules(),'legal'=>\App\Services\BudgetAccountAcademy::legalAdviceRules(),'accounting'=>\App\Services\BudgetAccountAcademy::accountingRules(),default=>[]}; ?>
      <?php if($normative): ?><details class="mb-3"><summary>Fundamento normativo explicado</summary><?php foreach($normative as $rule): ?><p class="small mt-2"><strong><?php echo $h($rule['title']); ?>:</strong> <?php echo $h($rule['summary']??$rule['text']); ?> <a href="<?php echo $h($rule['source']??$rule['url']); ?>" target="_blank" rel="noopener">Fuente oficial</a></p><?php endforeach; ?></details><?php endif; ?>
      <?php if(isset($guide['payrollLesson'])): ?><p class="small"><strong>Ejemplo ilustrativo:</strong> <?php echo $h($guide['payrollLesson']['legal']['example']); ?> <strong>Evidencia:</strong> <?php echo $h($guide['payrollLesson']['legal']['evidence']); ?></p><?php endif; ?>
      <?php if(!isset($guide['payrollLesson'])): $lesson=\App\Services\BudgetAccountAcademy::methods()[$guide['method']]; ?><details class="mb-3"><summary>Definiciones, campos y ejemplo del método</summary><dl class="small mt-2"><?php foreach(['definition'=>'Definición','use'=>'Cuándo usarlo','formula'=>'Fórmula del motor','fields'=>'Campos','example'=>'Ejemplo ilustrativo','scope'=>'Alcance del método']as $field=>$label): ?><dt><?php echo $label; ?></dt><dd><?php echo $h($lesson[$field]); ?></dd><?php endforeach; ?></dl></details><?php endif; ?>
      <div class="bg-light rounded p-3 mb-3"><strong>Referencia real <?php echo $budgetYear-1; ?> · misma cuenta, área y perfil <?php echo $h($profile); ?></strong>
        <?php if($previousActualError): ?><p class="mb-0">Consulta no disponible.</p><?php else: ?><p class="mb-1"><?php echo $reference['count']; ?>/12 meses cargados · <?php echo $reference['count']===12?'Total anual real':'Suma parcial disponible'; ?>: <strong><?php echo $h($guideMoney($reference['known'])); ?></strong>.</p>
        <details><summary>Ver meses de referencia</summary><div class="table-responsive"><table class="table table-sm"><thead><tr><?php foreach([1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic']as $month): ?><th><?php echo $month; ?></th><?php endforeach; ?></tr></thead><tbody><tr><?php foreach($reference['months']as $value): ?><td><?php echo $h($guideMoney($value)); ?></td><?php endforeach; ?></tr></tbody></table></div></details><?php endif; ?>
      </div>
      <a class="btn btn-outline-primary btn-sm" href="<?php echo $h($link($budgetPath,['vista'=>'componentes','cuenta'=>$row['code']])); ?>#account-analysis">Preparar análisis de esta cuenta</a>
    </details>
  <?php endforeach; ?>
  </div>
  <nav class="d-flex gap-3 align-items-center mt-3" aria-label="Páginas de academia"><button class="btn btn-outline-primary btn-sm" type="button" id="catalog-academy-prev">Anterior</button><span id="catalog-academy-page" class="small"></span><button class="btn btn-outline-primary btn-sm" type="button" id="catalog-academy-next">Siguiente</button></nav>
  <p class="small text-secondary mt-3 mb-0">Los resultados reales se consultan sin escribir datos, excluyendo ausencias y agrupadoras. Cero cargado y mes sin dato son diferentes; no se anualiza una cobertura incompleta ni se convierte automáticamente el gasto pasado en presupuesto futuro. Documenta la fecha, cobertura y criterio cuando uses la referencia. Las guías proponen criterios: los contratos, decisiones y tarifas de la empresa deberán validarse antes de asignar recursos.</p>
</section>
<script>
(()=>{'use strict';const search=document.getElementById('catalog-academy-search'),rows=[...document.querySelectorAll('.catalog-account-guide')],prev=document.getElementById('catalog-academy-prev'),next=document.getElementById('catalog-academy-next');const normalize=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase('es');const texts=rows.map(n=>normalize(n.textContent));let page=0;const size=10;
function render(){const q=normalize(search.value.trim()),matches=rows.filter((n,i)=>texts[i].includes(q)),pages=Math.max(1,Math.ceil(matches.length/size));page=Math.min(page,pages-1);rows.forEach(n=>{n.hidden=true;n.open=false;});matches.slice(page*size,(page+1)*size).forEach(n=>n.hidden=false);prev.disabled=page===0;next.disabled=page>=pages-1;document.getElementById('catalog-academy-page').textContent=`Página ${page+1} de ${pages}`;document.getElementById('catalog-academy-status').textContent=matches.length?`${matches.length} cuentas encontradas · se muestran ${page*size+1} a ${Math.min((page+1)*size,matches.length)}.`:'No hay cuentas que coincidan con la búsqueda.';}
search.addEventListener('input',()=>{page=0;render();});prev.addEventListener('click',()=>{page--;render();});next.addEventListener('click',()=>{page++;render();});render();})();
</script>
