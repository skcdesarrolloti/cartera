<?php
use App\Services\DiscardGoals;
$dcNow=(new DateTimeImmutable('now',new DateTimeZone('America/Bogota')))->format('Y-m');
$dcYear=max(2027,(int)$year);
$dcMonth=$m?sprintf('%04d-%02d',$year,$m):min($dcNow,sprintf('%04d-12',$year));
?>
<details id="kpi-descartes" style="scroll-margin-top:var(--bar-height,180px);padding:12px;border:1px solid #d6e4ee;border-radius:8px;margin:14px 0">
<summary style="cursor:pointer;font-weight:600"><?= !empty($reviewOnly)?'1.7 · ':'' ?>Control de descartes en Llamadas · KPI de Consultores y Mercadeo</summary>
<p>Metas mensuales del equipo. Cada operación tiene su propio límite de descarte y cuatro controles de seguimiento. Los cambios se comparten entre ambas áreas y Evaluación de portales. No afectan las compensaciones.</p>
<div style="display:flex;gap:10px;flex-wrap:wrap">
<label>Operación del control<br><select data-op><?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $dcOp=>$dcName): ?><option value="<?= $dcOp ?>" <?= $dcOp===$line?'selected':'' ?>><?= $dcName ?></option><?php endforeach ?></select></label>
<label>Portal del control<br><select data-portal><option value="2">Proppit</option><option value="0">Finca Raíz</option><option value="1">Ciencuadras</option></select></label>
<label>Año de las metas<br><input data-year type="number" min="2024" max="2100" required value="<?= $dcYear ?>" style="width:100px"></label>
<label>Mes observado<br><input data-month required type="month" min="2024-01" max="<?= $dcNow ?>" value="<?= min($dcMonth,$dcNow) ?>"></label>
</div>
<?php if(sprintf('%04d-%02d',$year,$m?:1)>$dcNow): ?><p class="growth-alerts">El período elegido aún no tiene ejecución. Se muestra como referencia el mes observado disponible en el selector. Compare su año con el año de las metas antes de evaluar.</p><?php endif ?>
<?php if(!empty($manager)&&!empty($reviewOnly))require __DIR__.'/control17.php'; ?>
<h3>Detalle por portal</h3>
<p role="status"></p>
<div class="scroll"><table><thead><tr><th>Indicador y cálculo</th><th>Responsable</th><th>Exigencia</th><th>Meta</th><th>Resultado mensual</th></tr></thead>
<tbody>
<?php foreach(DiscardGoals::RULES as $dcKey=>[$dcTitle,$dcDir,$dcUnit,$dcHelp,$dcOwner]): ?>
<tr><td style="white-space:normal;min-width:210px"><b><?= $h($dcTitle) ?></b><br><small><?= $h($dcHelp) ?></small></td><td style="white-space:normal"><?= $h($dcOwner) ?></td><td><?= $dcDir ?></td>
<td><input type="number" required disabled data-goal="<?= $dcKey ?>" aria-label="<?= $h($dcTitle) ?>" step="<?= $dcUnit==='%'?'0.01':'1' ?>" min="0" <?= $dcUnit==='%'?'max="100"':'' ?> style="width:84px;padding:6px"> <?= $dcUnit ?></td>
<td style="white-space:normal;min-width:125px"><?= $dcKey==='rate'?'<span data-actual>Por consultar</span>':'<span data-control="'.$dcKey.'">Por consultar</span>' ?></td></tr>
<?php endforeach ?>
<tr><td style="white-space:normal"><b>Constancia mensual</b><br><small>Meses que cumplen el límite de descarte ÷ meses con al menos 10 solicitudes × 100.</small></td>
<td>Consultores y Mercadeo</td><td>Mínimos</td><td>
<?php foreach(['green'=>'Verde','amber'=>'Amarillo'] as $keyDC=>$labelDC): ?>
<label style="display:block"><?= $labelDC ?> <input type="number" required disabled data-goal="<?= $keyDC ?>" min="0" max="100" step="0.01" style="width:78px;padding:6px"> %</label>
<?php endforeach ?></td><td data-consistency style="white-space:normal">Ver matriz anual</td></tr>
</tbody></table></div>
<button type="button" data-save hidden disabled>Guardar metas del equipo</button>
<button type="button" class="btn" data-reload>Volver a consultar</button>
<p><small>La tasa se consulta en Reportes para el equipo completo. El mes en curso es parcial. Con menos de diez solicitudes se indica base pequeña. Un año de meta distinto al observado sirve de referencia. Las causas, asignaciones al cierre, visitas solicitadas y plazos de corrección salen del módulo de descartes de Comercial, que está en prueba. Las llamadas anteriores no tienen estos datos.</small></p>
<?php require __DIR__.'/matriz_descartes.php'; ?>
</details>
<script>
(()=>{
 const root=document.getElementById('kpi-descartes'),get=k=>root.querySelector('[data-'+k+']');
 const op=get('op'),portal=get('portal'),year=get('year'),month=get('month'),save=get('save'),reload=get('reload'),status=root.querySelector('[role=status]'),actual=get('actual');
 const inputs=[...root.querySelectorAll('[data-goal]')],filters=[op,portal,year,month];
 let current,metrics,version=0,dirty=false,prior=[];
 <?php require __DIR__.'/matriz_descartes_js.php'; ?>
 function url(part,number=Number(month.value.slice(5))){
  const monthly=part==='month';
  return '?'+new URLSearchParams({view:'markets',line:op.value,portal:portal.value,discardReview:part,year:monthly?month.value.slice(0,4):year.value,month:monthly?number:0});
 }
 function controls(){
  for(const el of root.querySelectorAll('[data-control]')){
   const key=el.dataset.control,c=metrics?.controls,v=c?.[key],input=inputs.find(x=>x.dataset.goal===key);
   if(!metrics){el.textContent='Por consultar';continue}
   if(!c){el.textContent='Pendiente de API';continue}
   if(!Number.isFinite(v)){el.textContent=c.registered?'Sin base este mes':'Sin registro: módulo de descartes en prueba';continue}
   const pct=key==='evidence'||key==='actions',goal=input?.valueAsNumber;
   const good=pct?v>=goal:v<=goal;
   el.textContent=(pct?v.toFixed(1).replace('.',',')+' %':v+' casos')+' · '+(Number.isFinite(goal)?(good?'🟢 Cumple':'🔴 Revisar'):'Sin meta')+' · '+c.registered+' con registro';
  }
 }
 function paint(){
  controls();
  if(!metrics||!Number.isFinite(metrics.discard)){actual.textContent='Pendiente de conciliación';return}
  if(!metrics.calls){actual.textContent='Sin base';return}
  const value=100*metrics.discard/metrics.calls;
  const reading=metrics.calls<10?'Base pequeña':!current||!inputs[0].validity.valid?'Sin meta':
    (year.value===month.value.slice(0,4)?'':'Referencia · ')+(value<=inputs[0].valueAsNumber?'🟢 Cumple':'🔴 Revisar');
  actual.textContent=metrics.discard+' de '+metrics.calls+' · '+value.toFixed(1).replace('.',',')+' % · '+reading;
 }
 function show(data){
  current=data;dirty=false;
  for(const el of inputs){el.value=data.values[el.dataset.goal];el.disabled=true}
  save.hidden=true;save.disabled=true;
  status.textContent=(data.complete?'Metas guardadas · versión '+data.version:data.version?'Límite guardado. Los demás controles son propuestas.':'Propuesta inicial · configuración en 1.8.3')+' · '+op.selectedOptions[0].text+' · '+portal.selectedOptions[0].text+' · '+year.value;
  if(metrics)paint();renderMatrix();
 }
 async function load(){
  if(dirty&&!confirm('¿Descartar los cambios sin guardar y volver a consultar?')){filters.forEach((e,i)=>e.value=prior[i]);return}
  prior=filters.map(e=>e.value);dirty=false;
  const id=++version;current=null;metrics=null;
  save.disabled=true;inputs.forEach(e=>{e.disabled=true;e.value=''});
  actual.textContent='Por consultar';controls();resetMatrix();
  if(filters.some(f=>!f.validity.valid)){status.textContent='Revise el año y el mes del control.';return}
  status.textContent='Consultando metas…';
  void (window.marketFetch || fetch)(url('month'),{cache:'no-store'}).then(r=>r.json()).then(d=>{if(id===version){metrics=d;paint()}}).catch(()=>{if(id===version)actual.textContent='Consulta pendiente'});
  try{
   const r=await (window.marketFetch || fetch)(url('goal'),{cache:'no-store'});if(!r.ok)throw Error();
   const d=await r.json();if(id===version)show(d);
  }catch{if(id===version)status.textContent='Metas no disponibles. Vuelva a consultar.'}
 }
 inputs.forEach(el=>el.oninput=()=>{dirty=true;save.disabled=false;status.textContent='Cambios sin guardar';paint();renderMatrix()});
 save.onclick=async()=>{
  if(!validBands()){status.textContent='El mínimo verde debe superar al amarillo. Revise los porcentajes.';return}
  if(!current?.token||inputs.some(x=>!x.reportValidity()))return;
  const body=new URLSearchParams({line:op.value,csrf:current.token,version:current.version,rate:inputs[0].value});
  for(const input of inputs.slice(1))body.set('controls['+input.dataset.goal+']',input.value);
  [...filters,...inputs,reload,save].forEach(x=>x.disabled=true);
  try{
   const res=await (window.marketFetch || fetch)(url('goal'),{method:'POST',body});if(!res.ok)throw Error();
   show(await res.json());
  }catch{status.textContent='No se guardaron las metas. Revise la versión vigente antes de reintentar.';inputs.forEach(x=>x.disabled=false);save.disabled=false}
  finally{[...filters,reload].forEach(x=>x.disabled=false)}
 };
 filters.forEach(f=>f.onchange=load);reload.onclick=load;
 root.addEventListener('toggle',()=>{if(root.open&&!dirty)load()});
 if(location.hash==='#kpi-descartes')root.open=true;
})();
</script>
