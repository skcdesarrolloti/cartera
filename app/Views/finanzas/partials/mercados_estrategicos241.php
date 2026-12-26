<div id="strategy24" data-line="<?= $sales?'venta':'arriendo' ?>" hidden>
<style>
#strategy24 [aria-pressed=true]{background:#124f77;color:white;outline:none}
#strategy24 .intro241{padding:14px 18px;background:#f0f7fa;border-radius:10px;max-width:95ch}
#strategy24 .controls241{display:flex;flex-wrap:wrap;gap:10px;margin:12px 0}
#strategy24 select,#strategy24 input{display:block;max-width:195px}
#strategy24 td:not(:first-child){text-align:right}
#strategy24 caption{text-align:left;font-weight:bold;margin:10px 0}
#strategy24 [data-summary]{border-left:4px solid #00766b;padding:10px;background:#edf8f5}
</style>
<h3>2.4.1.5 Mercados de interés estratégico · <?= $sales?'Ventas':'Arriendos' ?></h3>
<nav aria-label="Análisis de mercados estratégicos">
<?php foreach(['intro'=>'Generalidades','home'=>'Vivienda por estrato','business'=>'Comercio por tipo','rate'=>'Mayor valor por m²','low'=>'Baja presencia de SKC','pivot'=>'Tabla dinámica'] as $id241=>$title241): ?>
<button type="button" data-strategy="<?= $id241 ?>" aria-pressed="<?= $id241==='intro'?'true':'false' ?>"><?= $title241 ?></button>
<?php endforeach ?>
</nav>
<div class="intro241" data-intro>
<b>¿En qué mercados conviene investigar una mayor presencia de SKC?</b>
<p><b>Definición.</b> Un mercado estratégico es un segmento que puede mejorar el valor de los negocios, diversificar el portafolio o ampliar la cobertura. Pocas consultas también pueden reflejar poca exposición.</p>
<p><b>Objetivo.</b> Identificar dónde investigar antes de comprometer recursos. En vivienda, examine los estratos 5 y 6 por separado. En comercio, distinga locales, oficinas, bodegas y otros usos.</p>
<p><b>Alcance.</b> Se cruzan las búsquedas de <?= $sales?'compra':'arriendo' ?> asociadas al directorio de Cartagena con el inventario al corte. Cada búsqueda cuenta una vez en el total. Una nota o un anuncio consultado aporta una pista sobre el barrio. El cliente puede aceptar alternativas.</p>
<p><b>Cómo interpretarlo.</b> Compare inmuebles de igual tipo, destinación, rango de área y amoblamiento. Un <?= $sales?'precio de venta':'canon mensual' ?> alto por m² puede coexistir con escasas consultas. Revise el tamaño de la muestra y contraste los cierres en 2.4.2 antes de fijar metas.</p>
<p><b>Utilidad para Mercadeo.</b> Identificar segmentos para validar. Las campañas se gestionan en Acciones de Mercadeo y los compromisos en Plan y seguimiento.</p>
</div>
<?php if($closed&&$potential24): ?>
<div data-work hidden>
<p data-context></p>
<div class="controls241" data-fields></div>
<div class="controls241" data-limits hidden>
<label>Disponibles hasta<input type="number" min="0" step="1" value="1" data-cap></label>
<label>Búsquedas hasta<input type="number" min="0" step="1" value="3" data-few></label>
</div>
<div class="controls241" data-axes hidden></div>
<button type="button" data-clear>Limpiar filtros de este análisis</button>
<p data-summary aria-live="polite"></p>
<div class="scroll"><table><caption></caption><thead></thead><tbody></tbody></table></div>
<p data-foot></p>
</div>
<?php else: ?>
<p data-work hidden>Esta consulta requiere búsquedas y un corte de inventario conciliado. Los datos pendientes se mantienen separados de los valores en cero.</p>
<?php endif ?>
<script>
(()=>{
 const root=document.getElementById('strategy24')
 const tabs=[...root.querySelectorAll('[data-strategy]')]
 function openPanel(btn,save){
   const key=btn.dataset.strategy
   for(const b of tabs)b.setAttribute('aria-pressed',String(b===btn))
   root.querySelector('[data-intro]').hidden=key!=='intro'
   root.querySelector('[data-work]').hidden=key==='intro'
   for(const a of document.querySelectorAll('#invisible24 nav a,#invisible24 a[data-history241]')){
     const u=new URL(a.href);u.searchParams.set('market241',key);a.href=u
   }
   if(save){
     const url=new URL(location.href);url.searchParams.set('market241',key);history.replaceState(history.state,'',url)
   }
   root.dispatchEvent(new Event('strategychange'))
 }
 tabs.forEach(b=>b.onclick=()=>openPanel(b,true))
 document.addEventListener('DOMContentLoaded',()=>openPanel(tabs.find(b=>b.dataset.strategy===new URL(location.href).searchParams.get('market241'))||tabs[0],false))
})()
</script>
</div>
