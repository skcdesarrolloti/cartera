<?php
$prefix=empty($auditPivot)?"cross":"audit";
$axes=empty($auditPivot)?["area","type"]:["month","outcome"];
$dimensions=['area'=>'Barrio y alternativas','type'=>'Tipo de inmueble','budget'=>$budget.' máximo (COP)']
    +\App\Services\MarketDemandAttributes::fields($sales)
    +['month'=>'Mes de la tarea más reciente','medium'=>'Medio de la tarea más reciente'];
if(!empty($auditPivot))$dimensions=["outcome"=>"Resultado de la búsqueda"]+($sales?[]:["attention"=>"Primera gestión"]+\App\Services\MarketSearchAudit::FIELDS)+$dimensions;
if(empty($auditPivot)){
    $dimensions=['business'=>'Tipo de negocio','period'=>'Año','budget'=>'Presupuesto máximo (COP)','urgencia_dias'=>'Urgencia','forma_pago'=>'Forma de pago en compra']+$dimensions;
    $dimensions+=\App\Services\MarketQuality21::DIMENSIONS;
    $dimensions+=['precio_compra_minimo'=>'Compra mínima','canon_minimo'=>'Canon mínimo'];
}
$levelNames=['complete'=>'Completa','partial'=>'Parcial','exploratory'=>'Exploratoria','pending'=>'Sin clasificar'];
$sourceNames=$labels+['task'=>'Tarea'];
$jsonPivot=static fn($data)=>json_encode($data,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
?>
<?php if(empty($auditPivot)):?><script id="demand-series" type="application/json"><?= $jsonPivot($search["crosses"]) ?></script><?php endif ?>
<style>
#<?= $prefix ?>-panel .pivot-controls{display:flex;flex-wrap:wrap;align-items:end;gap:10px;margin:12px 0}
#<?= $prefix ?>-panel label{flex:1 1 170px;min-width:0}
#<?= $prefix ?>-panel select{width:100%;max-width:100%}
#<?= $prefix ?>-panel summary{cursor:pointer;color:#154979;font-weight:600}
#<?= $prefix ?>-panel .scroll{max-height:420px;overflow:auto;margin:10px 0}
#<?= $prefix ?>-panel th{white-space:normal;min-width:95px;background:#edf5fa}
#<?= $prefix ?>-panel thead th{position:sticky;top:0;z-index:2}
#<?= $prefix ?>-panel th:first-child{position:sticky;left:0;text-align:left;min-width:145px;max-width:220px}
#<?= $prefix ?>-panel thead th:first-child{z-index:3}
#<?= $prefix ?>-panel tfoot th{background:#dcf4ee}
#<?= $prefix ?>-panel td{text-align:right}
#<?= $prefix ?>-panel tbody tr:hover td{outline:1px solid #a1d9ce}
#<?= $prefix ?>-panel details{padding:10px 0}
</style>
<div id="<?= $prefix ?>-panel">
<?php if(empty($auditPivot)): ?>
<p>Combina hasta dos variables por eje. Cada búsqueda cuenta una vez en su tipo de negocio y año, aunque acepte varios barrios. Usa los filtros para seleccionar varios barrios o estratos. Los rangos de presupuesto corresponden al máximo.</p>
<?php if(!empty($search['quality21']['pending'])): ?><small>Pendiente API · <?= $h(implode(', ',$search['quality21']['pending'])) ?></small><?php endif ?>
<details><summary>¿Cómo interpretar los requisitos y los campos pendientes?</summary>
<p>La fecha es la prevista para ocupar el inmueble. El presupuesto conserva el tope indicado por el cliente. La flexibilidad requiere confirmación. Un requisito deseable expresa una preferencia y no garantiza que el cliente acepte renunciar a ella.</p>
<p>«Pendiente API» indica que el campo no llegó en ninguna búsqueda aplicable. «Sin dato» indica que falta la respuesta. «No aplica» excluye variables de otra operación o destinación. Los requisitos se agrupan por búsqueda y pueden filtrarse por separado.</p></details>
<div class="pivot-controls">
<label>Consulta frecuente<select id="cross-quick">
<option value="">Personalizada</option>
<option value="area,type">Barrio y tipo de inmueble</option>
<option value="estratos_aceptados,budget">Estrato y presupuesto</option>
<option value="area_m2,habitaciones">Área y habitaciones</option>
<option value="destinacion,uso">Destinación y uso</option>
<option value="business,type">Tipo de negocio y de inmueble</option>
<option value="area,urgencia_dias">Barrio y urgencia</option>
<option value="fecha_mudanza,area">Ocupación y barrio</option>
<option value="budget,canon_incluye_administracion">Presupuesto y administración</option>
<option value="finalidad_compra,forma_pago">Finalidad y forma de pago</option>
<option value="sector_economico,type">Sector y tipo de inmueble</option>
</select></label>
<label>Comparar con el año<input type="number" min="1900" max="<?= $year-1 ?>" value="<?= $year-1 ?>" id="cross-year"></label>
<button type="button" id="cross-compare">Comparar mismo período</button>
<button type="button" id="cross-other">Incluir <?= $sales?'Arriendos':'Ventas' ?></button>
</div>
<p role="status" id="cross-status"></p>
<?php endif ?>
<?php if(!empty($auditPivot)): ?>
<label>2.2.6 · ¿Qué quiere comparar?
<select id="audit-quick">
<option value="">Personalizar filas y columnas</option>
<option value="month,outcome" selected>Mes y resultado</option>
<option value="area,outcome">Barrio y resultado</option>
<option value="medium,outcome">Medio y resultado</option>
<option value="type,outcome">Tipo de inmueble y resultado</option>
<option value="budget,outcome">Presupuesto y resultado</option>
<option value="area,type">Barrio y tipo de inmueble</option>
</select></label>
<p>Elija «Todas» en Grupo de búsquedas para comparar resultados. Para estudiar un solo grupo, selecciónelo y cruce barrio con tipo. En 2.3.2 compruebe los motivos antes de atribuir una pérdida al consultor o al canal.</p>
<?php endif ?>
<div class="pivot-controls" data-axes>
<?php foreach(['row'=>'Filas','col'=>'Columnas'] as $axis=>$caption):?>
<label><?= $caption ?><select id="<?= $prefix ?>-<?= $axis ?>">
<?php foreach($dimensions+['classification'=>'Nivel de caracterización'] as $key=>$name):?>
<option value="<?= $key ?>" <?= $key===$axes[$axis==='row'?0:1]?'selected':'' ?>><?= $h($name) ?></option>
<?php endforeach ?>
</select></label>
<?php endforeach ?><button type="button" id="<?= $prefix ?>-swap">Intercambiar ejes</button>
<label>Mostrar<select id="<?= $prefix ?>-mode"><option value="n">Búsquedas únicas</option><option value="row">% de cada fila</option><option value="total">% del total filtrado</option></select></label>
<button type="button" id="<?= $prefix ?>-reset">Restablecer</button>
</div>
<?php if(!empty($auditPivot)):?><label>Grupo de búsquedas<select data-filter="outcome"><option value="">Todas</option></select></label><?php endif ?>
<?php if(empty($auditPivot)): ?>
<div class="pivot-controls">
<label>Segunda fila<select id="cross-row2"></select></label>
<label>Segunda columna<select id="cross-col2"></select></label>
<button type="button" id="cross-save">Guardar consulta</button>
<button type="button" id="cross-restore">Recuperar consulta</button>
</div>
<small>Guarda una configuración por tipo de negocio en este navegador, sin resultados ni datos de contacto. Restablecer vuelve al período y negocio iniciales.</small>
<?php endif ?>
<details id="<?= $prefix ?>-filters"><summary>Filtros <span id="<?= $prefix ?>-active"></span></summary>
<div class="pivot-controls">
<label>Barrio<select id="<?= $prefix ?>-zone"><option value="">Todos los barrios</option>
<?php foreach($search['districts'] as $district):?>
<option value="<?= $h(\App\Services\DistrictCoverage::key($district['name'])) ?>"><?= $h($district['name']) ?></option>
<?php endforeach ?>
<option value="*">Sin preferencia</option><option value="__none">Sin ubicación</option></select></label>
<?php foreach($dimensions as $key=>$name):if(in_array($key,['area','outcome'],true))continue;?>
<label><?= $h($name) ?><select data-filter="<?= $key ?>"><option value="">Todos</option></select></label>
<?php endforeach ?>
<label>Caracterización<select id="<?= $prefix ?>-level"><option value="">Todos los niveles</option>
<option value="physical">Cinco datos físicos con o sin tope</option>
<?php foreach($levelNames as $key=>$name):?><option value="<?= $key ?>"><?= $name ?></option><?php endforeach ?>
</select></label>
<label>Fuentes de los ejes<select id="<?= $prefix ?>-source"><option value="">Todas</option><option value="known">Solo con ambos datos</option><option value="direct">Solo declarados</option><option value="note">Declarados o inferidos</option></select></label>
</div>
</details>
<?php if(empty($auditPivot)): ?><p id="cross-scope"></p><?php endif ?>
<div class="cards" aria-live="polite">
<div class="card">Búsquedas<b id="<?= $prefix ?>-count"><?= $number($total) ?></b></div>
<div class="card">Con los seis datos<b id="<?= $prefix ?>-full"></b></div>
<div class="card">Con tope conocido o inferido<b id="<?= $prefix ?>-priced"></b></div>
</div>
<p class="muted">Cada búsqueda cuenta una vez por línea y año. Las alternativas quedan juntas y puedes filtrar por cualquiera de los barrios. El color destaca las mayores cantidades o porcentajes de cada cruce.</p>
<div class="scroll"><table data-guide="pivot" id="<?= $prefix ?>-table"></table></div>
<p id="<?= $prefix ?>-empty" hidden>Sin coincidencias. Cambia los filtros o pulsa Restablecer.</p>
<details id="<?= $prefix ?>-detail"><summary>Ver perfiles y fuentes de los datos</summary>
<p>Los anuncios aportan atributos si hay una sola referencia y coinciden barrio y tipo. El precio publicado no sustituye al presupuesto. El mes y el medio corresponden a la última tarea del período.</p>
<div class="scroll"><table data-guide="profiles" id="<?= $prefix ?>-profiles"></table></div>
</details>
</div>
<script>
(()=>{
 let data=JSON.parse(document.getElementById("demand-series").textContent);
 const labels=<?= $jsonPivot($sourceNames) ?>, levels=<?= $jsonPivot($levelNames) ?>;
 const el=id=>document.getElementById('<?= $prefix ?>-'+id);
 const [row,col,mode,zone,level,source]=['row','col','mode','zone','level','source'].map(el);
 const filters=[...el('panel').querySelectorAll('[data-filter]')];
 const compare=new Intl.Collator('es',{numeric:true}).compare;
 const num=n=>n.toLocaleString('es-CO');
 const pct=n=>n.toLocaleString('es-CO',{style:'percent',maximumFractionDigits:1});
 const extended=<?= empty($auditPivot)?'true':'false' ?>;
 let extra=()=>[],matches=(d,f)=>d[f.dataset.filter][0]===f.value;
 let selectedValues=f=>[f.value].filter(Boolean);
 let resetExtra=()=>{},group=(d,k)=>d[k][0];
 <?php if(empty($auditPivot))require __DIR__.'/mercados_filtros21.php'; ?>
 if(!extended)for(const d of data){
   d.classification=[levels[d.level],'computed'];
   if(!d.districts.length)d.districts=['__none'];
 }
 if(!extended)for(const f of filters){
   const values=new Set(data.map(d=>d[f.dataset.filter][0]));
   for(const v of [...values].sort(compare))f.add(new Option(v==='—'?'Sin dato':v,v));
 }
 function cell(tr,text,tag='th'){
   const c=document.createElement(tag);
   c.textContent=text;
   tr.append(c);
   return c;
 }
 const dimension=k=>[...row.options].find(o=>o.value===k).text;
 function details(rows){
   const table=el('profiles');
   table.replaceChildren();
   if(!el('detail').open||!rows.length)return;
   const keys=new Set([row.value,col.value,...extra(),...(extended?['business','period']:[]),'area','type','estratos_aceptados','area_m2','habitaciones','budget']);
   const head=table.createTHead().insertRow();
   for(const key of keys)cell(head,dimension(key));
   cell(head,'Búsquedas');
   const body=table.createTBody();
   for(const d of rows){
     const tr=body.insertRow();
     for(const k of keys){
       const [v,s]=d[k],td=cell(tr,v,'td');
       if(labels[s]&&s!=='missing'){
         const small=document.createElement('small');
         small.textContent=labels[s];
         td.append(document.createElement('br'),small);
       }
     }
     cell(tr,num(d.count),'td');
   }
 }
 function axisName(axis){return [axis.value,extended?el(axis===row?'row2':'col2').value:''].filter(Boolean).map(dimension).join(' / ')}
 function render(){
   const active=filters.filter(f=>selectedValues(f).length);
   const selected=[zone,...active,level,source].filter(f=>selectedValues(f).length);
   el('active').textContent=selected.length?'· '+selected.flatMap(f=>[...f.selectedOptions].filter(o=>o.value).map(o=>o.text)).join(' · '):'· Todos';
   const keys=[row.value,col.value,...extra()];
   const rows=data.filter(d=>{
     if(selectedValues(zone).length&&!selectedValues(zone).some(v=>d.districts.includes(v)))return false;
     if(level.value&&(level.value==='physical'?!['complete','partial'].includes(d.level):d.level!==level.value))return false;
     if(active.some(f=>!matches(d,f)))return false;
     return keys.every(k=>{
       const s=d[k][1];
       if(!source.value||s==='computed'||s==='task')return true;
       return source.value==='known'?s!=='missing':s==='direct'||(source.value==='note'&&s==='note');
     });
   });
   const matrix=new Map(),cols=new Map();
   const split=extended && new Set(rows.map(d=>d.business[0]+' '+d.period[0])).size>1;
   const separate=split?['business','period'].filter(k=>!keys.includes(k)&&new Set(rows.map(d=>d[k][0])).size>1):[];
   if(extended)el('scope').textContent=split?'Comparación por negocio y año. Las tarjetas suman búsquedas de los dos grupos, no personas únicas. Los porcentajes del total usan esa suma.':'';
   let count=0,full=0,priced=0;
   for(const d of rows){
     const n=d.count,r=group(d,row.value),c=[...separate.map(k=>d[k][0]),group(d,col.value)].join(' · ');
     count+=n;
     if(d.level==='complete')full+=n;
     if(d.budget[1]!=='missing')priced+=n;
     if(!matrix.has(r))matrix.set(r,{total:0,cells:new Map()});
     const entry=matrix.get(r);
     entry.total+=n;
     entry.cells.set(c,(entry.cells.get(c)||0)+n);
     cols.set(c,(cols.get(c)||0)+n);
   }
   for(const [k,n] of Object.entries({count,full,priced}))el(k).textContent=num(n);
   el('empty').hidden=!!count;
   el('detail').hidden=!count;
   details(rows);
   const table=el('table');
   table.replaceChildren();
   if(!count)return;
   const head=table.createTHead().insertRow();
   cell(head,axisName(row)+' × '+axisName(col));
   const columns=[...cols.keys()].sort(compare);
   for(const c of columns)cell(head,c==='—'?'Sin dato':c);
   cell(head,'Total');
   const value=(n,total)=>mode.value==='n'?n:n/(mode.value==='row'?total:count);
   const format=(n,total)=>mode.value==='n'?num(n):pct(value(n,total));
   let max=0;
   for(const {cells,total} of matrix.values())for(const n of cells.values())max=Math.max(max,value(n,total));
   const body=table.createTBody();
   for(const [r,{cells,total}] of [...matrix].sort((a,b)=>b[1].total-a[1].total||compare(a[0],b[0]))){
     const tr=body.insertRow();
     cell(tr,r==='—'?'Sin dato':r);
     for(const c of columns){
       const n=cells.get(c)||0,td=cell(tr,format(n,total),'td');
       td.title=r+' · '+c+' · '+num(n)+' de '+num(total)+' en la fila';
       if(n)td.style.backgroundColor='rgba(15,173,143,'+(.06+.35*value(n,total)/max)+')';
     }
     cell(tr,format(total,total));
   }
   const foot=table.createTFoot().insertRow();
   cell(foot,'Total');
   for(const c of columns)cell(foot,format(cols.get(c),count));
   cell(foot,format(count,count));
   table.dispatchEvent(new Event('pivot-render',{bubbles:true}));
 }
 let axes=[row.value,col.value];
 function update(event){
   if(row.value===col.value){
     if(event?.target===row)col.value=axes[0];else row.value=axes[1];
   }
   if(extended){
     const used=new Set([row.value,col.value]);
     for(const f of [el('row2'),el('col2')]){
       if(used.has(f.value))f.value='';
       used.add(f.value);
     }
     if(event?.target!==el('quick'))el('quick').value='';
   }
   axes=[row.value,col.value];
   render();
 }
 if(!extended){
   const quick=el('quick')
   quick.onchange=()=>{if(quick.value)[row.value,col.value]=quick.value.split(',')}
   const sync=()=>{
     const value=row.value+','+col.value
     quick.value=Array.from(quick.options).some(o=>o.value===value)?value:''
   }
   el('panel').addEventListener('change',()=>queueMicrotask(sync))
   for(const id of ['swap','reset'])el(id).addEventListener('click',()=>queueMicrotask(sync))
 }
 el('panel').addEventListener('change',e=>{if(e.target!==el('year'))update(e)});
 el('detail').addEventListener('toggle',render);
 el('swap').onclick=()=>{if(extended)[el('row2').value,el('col2').value]=[el('col2').value,el('row2').value];[row.value,col.value]=[col.value,row.value];update()};
 el('reset').onclick=()=>{
   for(const f of el('panel').querySelectorAll('select'))f.selectedIndex=0;
   resetExtra();
   [row.value,col.value]=<?= $jsonPivot($axes) ?>;
   update();
 };
 render();
})();
</script>
