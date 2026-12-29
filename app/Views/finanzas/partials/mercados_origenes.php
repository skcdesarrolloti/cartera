<section id="origenes">
<h2>3.3 Estrategia de captación y crecimiento del inventario</h2>

<style>
#origenes [hidden]{display:none!important}
#origenes .nav331{display:flex;gap:7px;flex-wrap:wrap;margin:12px 0}
#origenes .nav331 button{background:#edf4f8;color:#174465;border:0;border-radius:8px;padding:11px;font:inherit;font-weight:600;cursor:pointer}
#origenes .nav331 button[aria-pressed=true]{background:#006d66;color:white}
#origenes .intro331{background:#f1f7fa;border-radius:10px;padding:16px;line-height:1.5}
#origenes .intro331 p{margin:7px 0 13px}
#origenes summary{cursor:pointer;font-weight:600}
#origenes [data-extra332]{margin:12px 0;background:#f3f8fb;padding:12px;border-radius:9px}
#origenes .signal332{display:inline-block;border-radius:6px;padding:4px 8px;font-weight:600;background:#edf1f5;color:#33475a}
#origenes .signal332.good{background:#dcf6eb;color:#075e48}
#origenes .signal332.warn{background:#fff2c7;color:#764500}
#origenes .signal332.low{background:#ffe7e4;color:#9d291f}
#origenes [data-help332]{border:1px solid #317392;color:#14557b;background:white;border-radius:50%;cursor:pointer;margin-left:5px}
#origenes [data-output331] th{white-space:nowrap}
#origenes [data-output331] td{vertical-align:middle}
#origenes [data-output331] input{max-width:100%}
</style>
<nav class="nav331" aria-label="Estrategia de captación">
<button type="button" data-group33="strategy" aria-pressed="true">3.3.1 Generalidades y estrategia de captación</button>
<button type="button" data-group33="sources" aria-pressed="false">3.3.2 Fuentes y resultados de captación</button>
</nav>
<nav class="nav331" data-tabs33="strategy" aria-label="Estrategia">
<button type="button" data-view331="guide" aria-pressed="true">Generalidades</button>
<button type="button" data-view331="plan">Diagnóstico por modalidad</button>
</nav>
<nav class="nav331" data-tabs33="sources" aria-label="Fuentes de captación" hidden>
<?php foreach(['intro'=>'Generalidades','growth'=>'Evolución y participación','quality'=>'Efectividad y calidad comercial','priority'=>'Fortalecer, recuperar o desarrollar','pivot'=>'Tabla dinámica'] as $key332=>$label332): ?>
<button type="button" data-view331="<?= $key332 ?>"><?= $label332 ?></button>
<?php endforeach ?>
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
<div data-page331="intro" class="intro331" hidden>
<b>¿Qué fuentes ayudan a cubrir las necesidades del inventario?</b>
<p><b>Definición.</b> La fuente identifica cómo conseguimos el inmueble. Si lo recomienda un propietario y el cliente llega por un aviso, la captación corresponde al referido. El rendimiento del aviso se estudia en Mercado y publicidad.</p>
<p><b>Objetivo.</b> Identificar qué fuentes sostienen el inventario, dónde se perdieron aportes y qué canales conviene probar para cubrir los perfiles faltantes del 3.2.</p>
<p><b>Alcance.</b> Se comparan publicaciones nuevas de los mismos meses cerrados de dos años. Arriendos y ventas son exclusivos. Los mixtos se cuentan una sola vez, por separado.</p>
<p><b>Cómo decidir.</b> Revise el volumen y la participación, compruebe los estados actuales y valide los cierres propios antes de asignar recursos. Las fichas antiguas han tenido más tiempo para cerrar. Los costos y el margen requieren una evaluación aparte.</p>
<details><summary>¿Dónde se profundiza cada resultado?</summary><p>En Evolución consulte el detalle por consultor. En la vista de prioridades encontrará Captadores y Club PPH. Los beneficios se gestionan en el numeral 5, las intervenciones en Acciones de Mercadeo y las metas en los KPI.</p></details>
</div>
<div data-page331="compare" hidden>
<nav class="nav331" aria-label="Modalidad de captación">
<?php foreach(['rent'=>'Arriendos','sale'=>'Ventas','mixed'=>'Mixtos'] as $op331=>$name331): ?>
<button type="button" data-mode331="<?= $op331 ?>"><?= $name331 ?></button>
<?php endforeach ?>
</nav>
<div class="origin-board" data-output331 aria-live="polite"></div>
</div>
<div data-page331="plan" hidden>
<nav class="nav331" aria-label="Diagnóstico por modalidad">
<button type="button" data-mode331="rent">Arriendos</button>
<button type="button" data-mode331="sale">Ventas</button>
<button type="button" data-mode331="mixed">Mixtos</button>
</nav>
<div data-plan331 aria-live="polite" class="origin-board"></div>
</div>
<details data-extra332="priority" data-kind332="agents" hidden><summary>Captadores · Aportes y simulación del cargo interno</summary>
<div class="intro331"><b>Captador de inmuebles · Cargo interno</b>
<p>0 ocupantes · Vacante según Gerencia al 29/12/2026. Este dato corresponde al último reporte manual de personal y es independiente del período de captaciones.</p>
</div>
<div data-agents331 aria-live="polite" class="origin-board"></div>
<div class="intro331" data-pilot331>
<h4>Decisión de Gerencia · ¿Se justifica recuperar el cargo?</h4>
<p>Pruebe durante 90 días con un responsable identificado. Priorice aliados del Club con vínculo vigente y perfiles faltantes del 3.2. El equipo operativo conserva la instalación y el retoque. Compare con rutas similares sin intervención, antes y después, y verifique cada negocio adicional.</p>
<details><summary>Simular el punto de equilibrio del piloto</summary>
<p>Use el costo total del piloto, incluidos desplazamientos y prestaciones. Para cada negocio propio use el margen que queda a SuCasa después de sus costos variables, sin descontar dos veces el costo del cargo. Use el mismo horizonte de ingresos y costos.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(220px,100%),1fr));gap:12px">
<?php foreach(['cost'=>'Costo total del piloto en COP','rent'=>'Margen por arriendo en COP','sale'=>'Margen por venta en COP','nr'=>'Arriendos adicionales','ns'=>'Ventas adicionales'] as $k=>$label): ?>
<label><?= $label ?><input type="number" min="0" step="1" style="display:block;width:100%;box-sizing:border-box" data-cost331="<?= $k ?>" placeholder="<?= in_array($k,['nr','ns'])?'0':'Por definir' ?>"></label>
<?php endforeach ?>
</div>
<p aria-live="polite" data-balance331>Ingrese el costo y al menos un margen. La simulación no modifica metas ni presupuestos.</p>
</details>
</div>
</details>
<details data-extra332="priority" data-kind332="field" hidden><summary>Club PPH · Red y captaciones de todas las modalidades</summary>
<div class="intro331"><b>¿Cuántos inmuebles aporta el Club PPH?</b>
<p>Compare las afiliaciones con las fichas nuevas por modalidad. Una afiliación puede aportar varios inmuebles. La gestión de beneficios corresponde a Relacionamiento y fidelización.</p></div>
<div data-field331 aria-live="polite" class="origin-board"></div>
</details>
<details data-extra332="growth" data-kind332="detail" hidden><summary>Detalle por consultor y canal · Consulta histórica independiente</summary>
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
</details>
<script>
(()=>{
 const root=document.getElementById('origenes'),all=s=>root.querySelectorAll(s)
 let mode='<?= $line==='venta'?'sale':'rent' ?>'
 let view332='intro'
 <?php require __DIR__.'/captacion332.js'; ?>
 function filter(){
   for(const b of all('[data-mode331]'))b.setAttribute('aria-pressed',String(b.dataset.mode331===mode))
   for(const p of all('[data-line331]'))p.hidden=p.dataset.line331!==mode
   render332()
 }
 function pilot331(){
   const panel=root.querySelector('[data-pilot331]'),out=panel.querySelector('[data-balance331]')
   const fmt=n=>n.toLocaleString('es-CO')
   panel.oninput=()=>{
     const vals={}
     for(const input of panel.querySelectorAll('[data-cost331]')){
       const n=Number(input.value)
       if(!input.validity.valid||!Number.isSafeInteger(n)||n<0){out.textContent='Ingrese valores enteros sin negativos.';return}
       vals[input.dataset.cost331]=n
     }
     const {cost,rent,sale,nr,ns}=vals
     if(!cost||!(rent||sale)){out.textContent='Ingrese el costo total y al menos un margen positivo.';return}
     const lines=[]
     if(rent)lines.push('Solo arriendo · '+fmt(Math.ceil(cost/rent))+' negocios')
     if(sale)lines.push('Solo venta · '+fmt(Math.ceil(cost/sale))+' negocios')
     if(nr&&!rent||ns&&!sale)lines.push('Falta el margen de una línea con negocios.')
     else if(!Number.isSafeInteger(nr*rent+ns*sale))lines.push('Revise los valores ingresados.')
     else {
       const net=nr*rent+ns*sale-cost
       lines.push(net===0?'Punto de equilibrio':(net>0?'Excedente':'Faltante')+' del piloto · $'+fmt(Math.abs(net))+' COP')
     }
     out.textContent=lines.join('  /  ')
   }
 }
 pilot331()
 async function compare(plan,agents,field){
   const output=root.querySelector(field?'[data-field331]':agents?'[data-agents331]':plan?'[data-plan331]':'[data-output331]')
   if(output.dataset.loaded)return
   output.dataset.loaded='1';output.textContent=plan?'Comparando fuentes, meses y consultores…':'Consultando captaciones y negocios de ambos años…'
   try{
     const q=new URLSearchParams({view:'origins',compare331:1,field331:field?1:0,agents331:agents?1:0,strategy331:plan?1:0,year:<?= (int)$year ?>,month:<?= (int)$m ?>,advisor:0})
     const response=await fetch(root.querySelector('[data-service]').dataset.service+'?'+q,{cache:'no-store'})
     const result=new DOMParser().parseFromString(await response.text(),'text/html').querySelector('[data-comparison331]')
     if(!response.ok||!result)throw Error()
     output.replaceChildren(result);filter()
   }catch{delete output.dataset.loaded;output.textContent='Consulta pendiente. Vuelva a seleccionar esta pestaña para reintentar.'}
 }
 for(const extra of all('[data-extra332]'))extra.ontoggle=()=>{
   if(extra.open&&extra.dataset.kind332!=='detail')compare(false,extra.dataset.kind332==='agents',extra.dataset.kind332==='field')
 }
 for(const b of all('[data-mode331]'))b.onclick=()=>{if(mode!==b.dataset.mode331)params332.selected.clear();mode=b.dataset.mode331;filter()}
 for(const group of all('[data-group33]'))group.onclick=()=>{
   for(const tab of all('[data-group33]'))tab.setAttribute('aria-pressed',String(tab===group))
   for(const nav of all('[data-tabs33]')){
     nav.hidden=nav.dataset.tabs33!==group.dataset.group33
     if(!nav.hidden)nav.querySelector('[data-view331]').click()
   }
 }
 for(const b of all('[data-view331]'))b.onclick=()=>{
   for(const tab of all('[data-view331]'))tab.setAttribute('aria-pressed',String(tab===b))
   view332=b.dataset.view331
   const sources=['growth','quality','priority','pivot'].includes(view332)
   for(const p of all('[data-page331]'))p.hidden=p.dataset.page331!==(sources?'compare':view332)
   for(const p of all('[data-extra332]'))p.hidden=p.dataset.extra332!==view332
   filter()
   if(sources||view332==='plan')compare(view332==='plan',false,false)
 }
})()
</script>
</section>
