<section id="origenes">
<h2>3.3 Estrategia de captación y crecimiento del inventario</h2>
<h3>3.3.1 Generalidades y estrategia de captación</h3>
<style>
#origenes [hidden]{display:none!important}
#origenes .nav331{display:flex;gap:7px;flex-wrap:wrap;margin:12px 0}
#origenes .nav331 button{background:#edf4f8;color:#174465;border:0;border-radius:8px;padding:11px;font:inherit;font-weight:600;cursor:pointer}
#origenes .nav331 button[aria-pressed=true]{background:#006d66;color:white}
#origenes .intro331{background:#f1f7fa;border-radius:10px;padding:16px;line-height:1.5}
#origenes .intro331 p{margin:7px 0 13px}
#origenes summary{cursor:pointer;font-weight:600}
</style>
<nav class="nav331" aria-label="Estrategia de captación">
<button type="button" data-view331="guide" aria-pressed="true">Generalidades</button>
<button type="button" data-view331="compare">Fuentes y resultados</button>
<button type="button" data-view331="detail">Detalle por consultor y canal</button>
<button type="button" data-view331="plan">Estrategia 2027</button>
</nav>
<div data-page331="guide" class="intro331">
<b>¿De dónde vienen los inmuebles que incorporamos?</b>
<p>La fuente de captación identifica cómo llegó el inmueble a SuCasa. Si un propietario nos recomienda un apartamento y el arrendatario llega por un portal, el referido explica la captación y el portal explica la llegada del interesado.</p>
<b>Objetivo de SuCasa</b>
<p>Elegir qué fuentes conviene desarrollar para conseguir los perfiles que faltan en el inventario. Una fuente con mucho volumen puede aportar pocos inmuebles que se ajusten a lo solicitado.</p>
<b>Alcance y lectura</b>
<p>Comparamos las nuevas publicaciones de los mismos meses cerrados de dos años. Arriendos y ventas excluyen los mixtos, que se muestran aparte. Analice primero las fuentes, después los consultores y finalmente los negocios por fecha de ejecución.</p>
<details><summary>¿Cómo usarlo para tomar decisiones?</summary><p>Revise si la fuente conserva volumen, si sus fichas figuran arrendadas o vendidas y si coinciden con los perfiles prioritarios del 3.2. Antes de asignar presupuesto, confirme el cierre propio y su costo. No sume el desglose de consultores al de canales.</p></details>
</div>
<div data-page331="compare" hidden>
<nav class="nav331" aria-label="Modalidad">
<?php foreach(['rent'=>'Arriendos','sale'=>'Ventas','mixed'=>'Mixtos'] as $op331=>$name331): ?>
<button type="button" data-mode331="<?= $op331 ?>"><?= $name331 ?></button>
<?php endforeach ?>
</nav>
<div class="origin-board" data-output331 aria-live="polite"></div>
<details><summary>¿Qué significa cada columna?</summary>
<p><b>Fuente</b> es la procedencia declarada de la captación. <b>Captados</b> cuenta las fichas nuevas por fecha de publicación. <b>Arrendados o vendidos hoy</b> cuenta las de ese grupo que ahora tienen ese estado, incluso si cerró un tercero. <b>Variación</b> resta las captaciones del período anterior a las del más reciente.</p>
<p>El informe de ejecución cuenta una sola vez cada identificador de negocio. Si faltan registros para conciliar el total, se indica que el detalle es parcial.</p></details>
</div>
<div data-page331="plan" hidden class="intro331">
<b>¿Qué fuente debemos activar para cubrir una necesidad del 3.2?</b>
<p><b>Base de decisión · enero a noviembre de 2025 y 2026.</b> Esta referencia del plan 2027 se conserva al cambiar el período del cuadro.</p>
<h4>Arriendos · sostener los referidos y revisar la cobertura en calle</h4>
<p>Las tres categorías de referidos pasaron de 171 a 183 captaciones y aportaron 81 de las 124 fichas de 2026 que figuran arrendadas. Revise qué perfiles del 3.2 pueden resolver los propietarios y aliados. Las entradas por ruta bajaron de 62 a 22 y Club PPH de 26 a 5. Compruebe cambios de registro y actividad por barrio antes de ampliar recorridos.</p>
<h4>Ventas · recuperar fuentes y comprobar la intermediación</h4>
<p>Inmobiliaria pasó de 73 a 24 captaciones, captadores de 28 a 3 y referidos de propietarios de 25 a 5. Revise qué incluye cada categoría y por qué disminuyó. El sitio web pasó de 1 a 12, con una ficha marcada vendida. Compruebe mandato, precio y cierre propio antes de aumentar la inversión.</p>
<h4>Mixtos · asignar una sola gestión por inmueble</h4>
<p>Pasaron de 61 a 48. Confirme con el propietario qué modalidad prefiere y conserve ambas opciones en la misma ficha hasta conocer el resultado.</p>
<p>Registre la procedencia inicial y el código de cada nuevo inmueble. Revise a los 30, 60 y 90 días las consultas, visitas y negocios propios por fuente. La ejecución corresponde a Acciones de Mercadeo y las metas a los KPI.</p>
</div>
<div data-page331="detail" hidden>
<?php $originCompany=true;$originMonth=$m;require __DIR__.'/captaciones_panel.php'; ?>
<?php if(!empty($manager)&&!empty($mayUpdate)):?>
<details><summary>Conciliar llamadas con publicaciones · Todas las modalidades</summary>
<p>Selecciona en Llamadas el período que deseas comprobar. Se buscan las tareas creadas en <?= $year ?> y sus publicaciones hasta hoy. Las tareas de otros años quedarán sin cruce.</p>
<form method="post" action="?view=markets&amp;year=<?= (int)$year ?>&amp;periodo=<?= (int)$m ?>">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
<label>Tickets de captación <textarea name="publicationTickets" rows="4" maxlength="150000" required style="display:block;width:100%" placeholder="ID | Medio de llamada | Estado (opcional)"></textarea></label>
<p>Una fila por tarea. Admite tabulaciones o |. Usa el primer medio comprobado. Omite datos personales.</p>
<button type="submit">Verificar publicaciones</button></form></details>
<?php endif ?>
</div>
<script>
(()=>{
 const root=document.getElementById('origenes'),all=s=>root.querySelectorAll(s),output=root.querySelector('[data-output331]')
 let mode='<?= $line==='venta'?'sale':'rent' ?>',loaded=false
 function filter(){
   for(const b of all('[data-mode331]'))b.setAttribute('aria-pressed',String(b.dataset.mode331===mode))
   for(const p of all('[data-line331]'))p.hidden=p.dataset.line331!==mode
 }
 async function compare(){
   if(loaded)return
   loaded=true;output.textContent='Consultando captaciones y negocios de ambos años…'
   try{
     const q=new URLSearchParams({view:'origins',compare331:1,year:<?= (int)$year ?>,month:<?= (int)$m ?>,advisor:0})
     const response=await fetch(root.querySelector('[data-service]').dataset.service+'?'+q,{cache:'no-store'})
     const result=new DOMParser().parseFromString(await response.text(),'text/html').querySelector('[data-comparison331]')
     if(!response.ok||!result)throw Error()
     output.replaceChildren(result);filter()
   }catch{loaded=false;output.textContent='Consulta pendiente. Vuelva a seleccionar Fuentes y resultados para reintentar.'}
 }
 for(const b of all('[data-mode331]'))b.onclick=()=>{mode=b.dataset.mode331;filter()}
 for(const b of all('[data-view331]'))b.onclick=()=>{
   for(const tab of all('[data-view331]'))tab.setAttribute('aria-pressed',String(tab===b))
   for(const p of all('[data-page331]'))p.hidden=p.dataset.page331!==b.dataset.view331
   if(b.dataset.view331==='compare'){filter();compare()}
 }
})()
</script>
</section>
