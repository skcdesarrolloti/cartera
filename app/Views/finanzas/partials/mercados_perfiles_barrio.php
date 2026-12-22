<?php
$prefix=empty($auditPivot)?"cross":"audit";
$axes=empty($auditPivot)?["area","type"]:($sales?["month","outcome"]:["quote","follow"]);
$dimensions=['area'=>'Barrio y alternativas','type'=>'Tipo de inmueble','budget'=>$budget.' máximo (COP)']
    +\App\Services\MarketDemandAttributes::fields($sales)
    +['month'=>'Mes de la tarea más reciente','medium'=>'Medio de la tarea más reciente'];
if(!empty($auditPivot))$dimensions=["outcome"=>"Resultado de la búsqueda"]+($sales?[]:\App\Services\MarketSearchAudit::FIELDS)+$dimensions;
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
<div class="pivot-controls">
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
<label>Fuentes de los dos ejes<select id="<?= $prefix ?>-source"><option value="">Todas</option><option value="known">Solo con ambos datos</option><option value="direct">Solo declarados</option><option value="note">Declarados o inferidos</option></select></label>
</div>
</details>
<div class="cards" aria-live="polite">
<div class="card">Búsquedas<b id="<?= $prefix ?>-count"><?= $number($total) ?></b></div>
<div class="card">Con los seis datos<b id="<?= $prefix ?>-full"></b></div>
<div class="card">Con tope conocido o inferido<b id="<?= $prefix ?>-priced"></b></div>
</div>
<p class="muted">Cada búsqueda cuenta una vez. Las alternativas quedan juntas y puedes filtrar por cualquiera de los barrios. El color destaca las mayores cantidades o porcentajes de cada cruce.</p>
<div class="scroll"><table id="<?= $prefix ?>-table"></table></div>
<p id="<?= $prefix ?>-empty" hidden>Sin coincidencias. Cambia los filtros o pulsa Restablecer.</p>
<details id="<?= $prefix ?>-detail"><summary>Ver perfiles y fuentes de los datos</summary>
<p>Los anuncios aportan atributos si hay una sola referencia y coinciden barrio y tipo. El precio publicado no sustituye al presupuesto. El mes y el medio corresponden a la última tarea del período. Los totales de Actividad cuentan tareas y pueden diferir.</p>
<div class="scroll"><table id="<?= $prefix ?>-profiles"></table></div>
</details>
</div>
<script>
(()=>{
 const data=JSON.parse(document.getElementById("demand-series").textContent);
 const labels=<?= $jsonPivot($sourceNames) ?>, levels=<?= $jsonPivot($levelNames) ?>;
 const el=id=>document.getElementById('<?= $prefix ?>-'+id);
 const [row,col,mode,zone,level,source]=['row','col','mode','zone','level','source'].map(el);
 const filters=[...el('panel').querySelectorAll('[data-filter]')];
 const compare=new Intl.Collator('es',{numeric:true}).compare;
 const num=n=>n.toLocaleString('es-CO');
 const pct=n=>n.toLocaleString('es-CO',{style:'percent',maximumFractionDigits:1});
 for(const d of data){
   d.classification=[levels[d.level],'computed'];
   if(!d.districts.length)d.districts=['__none'];
 }
 for(const f of filters){
   const values=new Set(data.map(d=>d[f.dataset.filter][0]));
   for(const v of [...values].sort(compare))f.add(new Option(v==='—'?'Sin dato':v,v));
 }
 <?php if(!empty($auditPivot)&&!$sales):?>
 const cohort=filters.find(f=>f.dataset.filter==="outcome");
 if([...cohort.options].some(o=>o.value==="Sin respuesta"))cohort.value="Sin respuesta";
 <?php endif ?>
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
   const keys=new Set([row.value,col.value,'area','type','estratos_aceptados','area_m2','habitaciones','budget']);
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
 function render(){
   const active=filters.filter(f=>f.value);
   const selected=[zone,...active,level,source].filter(f=>f.value);
   el('active').textContent=selected.length?'· '+selected.map(f=>f.selectedOptions[0].text).join(' · '):'· Todos';
   const keys=[row.value,col.value];
   const rows=data.filter(d=>{
     if(zone.value&&!d.districts.includes(zone.value))return false;
     if(level.value&&(level.value==='physical'?!['complete','partial'].includes(d.level):d.level!==level.value))return false;
     if(active.some(f=>d[f.dataset.filter][0]!==f.value))return false;
     return keys.every(k=>{
       const s=d[k][1];
       if(!source.value||s==='computed'||s==='task')return true;
       return source.value==='known'?s!=='missing':s==='direct'||(source.value==='note'&&s==='note');
     });
   });
   const matrix=new Map(),cols=new Map();
   let count=0,full=0,priced=0;
   for(const d of rows){
     const n=d.count,r=d[row.value][0],c=d[col.value][0];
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
   cell(head,dimension(row.value)+' × '+dimension(col.value));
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
 }
 let axes=[row.value,col.value];
 function update(event){
   if(row.value===col.value){
     if(event.target===row)col.value=axes[0];else row.value=axes[1];
   }
   axes=[row.value,col.value];
   render();
 }
 el('panel').addEventListener('change',update);
 el('detail').addEventListener('toggle',render);
 el('swap').onclick=()=>{[row.value,col.value]=[col.value,row.value];update()};
 el('reset').onclick=()=>{
   for(const f of el('panel').querySelectorAll('select'))f.selectedIndex=0;
   [row.value,col.value]=<?= $jsonPivot($axes) ?>;
   update();
 };
 render();
})();
</script>
