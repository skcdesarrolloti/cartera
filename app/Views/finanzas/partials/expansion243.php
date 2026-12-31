<?php
$month243=(int)($m?:$cut);
$date243=sprintf('%04d-%02d',$year,$month243);
$next243=$month243%12+1;
$plan243=$year+(int)($month243===12);
$nav243=['intro'=>'Generalidades','capture'=>'Captación prioritaria','demand'=>'Generación de demanda','test'=>'Mercados por descubrir','leader'=>'Liderazgo rentable','top'=>'Priorización mensual'];
?>
<section id="expansion243" hidden data-month="<?= $date243 ?>" data-line="<?= $line ?>">
<style>
#expansion243 [hidden]{display:none!important}
#expansion243 nav{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:12px 0}
#expansion243 [data-view243]{border:0;border-radius:7px;padding:10px;background:#edf4f8;color:#124673;font:inherit;cursor:pointer}
#expansion243 [aria-pressed=true]{background:#006d66;color:white}
#expansion243 .explain243{border-left:4px solid #00746a;padding:12px 16px;background:#eef7f8}
#expansion243 .scroll243{overflow:auto;max-height:52vh}
#expansion243 th{position:sticky;top:0;background:#eaf3f9}
#expansion243 td{white-space:normal;vertical-align:top}
#expansion243 td:first-child{min-width:145px;font-weight:600}
#expansion243 td:last-child{min-width:210px}
</style>
<nav class="market-operation" aria-label="Operación de expansión">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op243=>$name243): ?>
<a class="btn <?= $line===$op243?'active':'' ?>" href="?view=markets&amp;focus=demand&amp;line=<?= $op243 ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>#expansion243"><?= $name243 ?></a>
<?php endforeach ?>
<?php if($closed): ?><strong>Plan de <?= $h($months[$next243]) ?> <?= $plan243 ?> · Base de <?= $h($months[$month243]) ?> <?= (int)$year ?></strong><?php endif ?>
</nav>
<nav aria-label="Oportunidades de expansión comercial">
<?php $i243=0;foreach($nav243 as $key243=>$title243): ?>
<button type="button" data-view243="<?= $key243 ?>" aria-pressed="<?= $key243==='top'?'true':'false' ?>">2.4.3.<?= ++$i243 ?> <?= $title243 ?></button>
<?php endforeach ?>
</nav>
<div id="intro243" hidden class="explain243">
<b>¿Conviene buscar propietarios, atraer clientes o explorar otro mercado?</b>
<p>Elija un mes cerrado en el encabezado. Todo el año toma solo el último mes cerrado. Cada fila combina barrio y tipo. Se cuenta una búsqueda una vez por combinación aceptada. Evite sumar las filas porque una persona puede admitir alternativas.</p>
<p>La prioridad propone tres segmentos para captar, uno para promover inventario y uno para explorar. Si faltan candidatos, se completan hasta cinco con los demás grupos, primero captación, luego promoción y exploración. Nunca se inventan segmentos. Las fichas inciertas que cambian de grupo quedan pendientes de verificación.</p>
<p>Captación se ordena por búsquedas por disponible, usando uno como divisor si no hay oferta. Promoción se ordena por disponibles por búsqueda, con el mismo criterio para cero. Exploración se ordena por búsquedas. Desempatan las solicitudes directas, las búsquedas de un único barrio y el nombre. Los cierres y el liderazgo sirven para validar la inversión.</p>
<p>Los límites de oferta y búsquedas se comparten con 2.4.1.2. La lista se recalcula al consultar. El tipo, el barrio y la disponibilidad deben confirmarse en Comercial.</p>
</div>
<?php if(!$closed||!$potential24||substr($potential24['date']??'',0,7)!==$date243): ?>
<p>Sin oferta y demanda conciliadas para este mes cerrado. Seleccione otro período o actualice las fuentes.</p>
<?php if(!$closed): ?><a href="?view=markets&amp;focus=demand&amp;line=<?= $line ?>&amp;year=<?= (int)$refYear ?>&amp;month=<?= (int)$refMonth ?>#expansion243">Ver último corte disponible</a><?php endif ?>
<?php else: ?>
<div id="result243">
<p id="status243" class="explain243" role="status"></p>
<div class="scroll243"><table><thead id="heads243"></thead><tbody id="rows243"></tbody></table></div>
<p id="proof243" data-report-market="negocios" aria-live="polite">Consultando cierres del 2.4.2…</p>
<small>Oferta de SuCasa al <?= $h($potential24['date']) ?>. <?= $potential24['partial']?'Cobertura histórica parcial. ':'' ?>Las notas y los anuncios son indicios. El diagnóstico no crea campañas ni modifica metas.</small>
</div>
<?php endif ?>
<nav aria-label="Validar oportunidades">
<a href="#invisible24">Ver presencia</a> · <a href="#demostrado24">Ver cierres</a> ·
<a href="?view=markets&amp;focus=review&amp;config18=1&amp;block18=program&amp;line=<?= $line ?>&amp;year=<?= max(2027,$plan243) ?>&amp;month=<?= $next243 ?>#config18">Metas en 1.8.2</a> ·
<a href="?view=markets&amp;focus=demand&amp;trend=1&amp;line=<?= $line ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>#acciones-mercadeo">Acciones de Mercadeo</a>
</nav>
<script>
(()=>{
 const root=document.getElementById('expansion243'),buttons=[...root.querySelectorAll('[data-view243]')]
 function show(b){
   const mode=b.dataset.view243
   root.dataset.mode=mode
   for(const item of buttons)item.setAttribute('aria-pressed',String(item===b))
   root.querySelector('#intro243').hidden=mode!=='intro'
   const result=root.querySelector('#result243')
   if(result)result.hidden=mode==='intro'
   for(const a of root.querySelectorAll('.market-operation a')){
     const dest=new URL(a.href);dest.searchParams.set('tab243',mode);a.href=dest
   }
   root.dispatchEvent(new Event('change243'))
 }
 document.getElementById('advisor-year')?.addEventListener('submit',e=>{
   if(root.hidden)return
   const field=document.createElement('input')
   field.type='hidden';field.name='tab243';field.value=root.dataset.mode;e.target.append(field)
 })
 for(const b of buttons)b.onclick=()=>{
   show(b)
   const url=new URL(location.href);url.searchParams.set('tab243',b.dataset.view243);history.replaceState(history.state,'',url)
 }
 show(buttons.find(b=>b.dataset.view243===new URL(location.href).searchParams.get('tab243'))||buttons.at(-1))
})()
</script>
</section>
