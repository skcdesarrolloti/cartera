<div id="district223" hidden>
<h3 class="trend-heading">2.2.3.5 Medios por barrio · <?= $h($label) ?> · <?= $h($range) ?></h3>
<?php require __DIR__.'/matriz223.php'; ?>
<div id="historic223">
<p>¿Qué medio atrae más búsquedas y cuál registra más <?= $sales?'búsquedas con venta':'búsquedas con entrega' ?>? Selecciona un barrio para comparar todos los medios y comprobar la evidencia.</p>
<p id="base223"></p>
<details><summary>Cómo interpretarlo y qué verificar</summary>
<p>Una búsqueda cuenta una vez por línea y período. Usamos el barrio declarado, luego las notas y después el anuncio consultado. Las alternativas múltiples y los casos sin zona específica quedan aparte. El barrio corresponde al interés registrado y puede diferir del inmueble finalmente negociado.</p>
<p>Si el primer contacto falta se usa provisionalmente la primera tarea. Los casos sin medio o por conciliar se incluyen en los totales pero no compiten por el liderazgo. Se muestran los empates. «Con negocio» exige una tarea con cierre vinculado, aunque sea posterior. Un solo caso es evidencia limitada. El guion indica que falta la base de comparación.</p>
</details>
<div style="display:flex;gap:10px;align-items:end;flex-wrap:wrap;margin:12px 0">
<label>Barrio o zona <select id="pick223"><option value="">Todos los barrios</option></select></label>
<label>Ordenar por <select id="sort223"><option value="n">Búsquedas</option><option value="won">Con negocio</option></select></label>
<button type="button" class="btn" id="export223">Descargar detalle CSV</button></div>
<div class="scroll" style="max-height:440px;overflow:auto"><table><thead><tr><th>Barrio</th>
<?php foreach([$year-1,$year] as $yr223): ?><th>Total <?= $yr223 ?></th><th>Más búsquedas <?= $yr223 ?></th><th>Más con negocio <?= $yr223 ?></th><?php endforeach ?>
</tr></thead><tbody id="leaders223"></tbody></table></div>
<div id="detail223"></div>
</div>
<p>Valida las alternativas cotizables en 2.2.2.6 antes de promover. La ejecución se gestiona en <a href="#acciones-mercadeo">Acciones de Mercadeo</a>.</p>
</div>
<script>
(()=>{
 const root=document.getElementById('trend-media'),pick=root.querySelector('#pick223'),order=root.querySelector('#sort223');
 const years=[<?= $year-1 ?>,<?= $year ?>],data=<?= json_encode([$prev223['channelsByZone']??null,$behavior['channelsByZone']??null],JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
 const keys=[...new Set(data.flatMap(d=>Object.keys(d||{})))],name=k=>data[1]?.[k]?.name||data[0]?.[k]?.name;
 const extra=k=>['varias zonas','sin zona especifica'].includes(k);
 const channels=(i,k)=>Object.entries(data[i]?.[k]?.channels||{});
 const sum=(i,k,f)=>channels(i,k).reduce((n,[,c])=>n+c[f],0);
 const add=(p,tag,text)=>{const el=document.createElement(tag);el.textContent=text;p.append(el);return el};
 const leader=(i,k,f)=>{
   const known=channels(i,k).filter(([s,c])=>!['Sin dato','Por conciliar'].includes(s)&&c[f]>0);
   if(!known.length)return sum(i,k,f)?'Sin atribuir':'0';
   const high=Math.max(...known.map(([,c])=>c[f]));
   return known.filter(([,c])=>c[f]===high).map(([s])=>s).join(' / ')+' ('+high+')';
 };
 root.querySelector('#base223').textContent=years.map((year,i)=>{
   const count=f=>keys.reduce((s,k)=>s+sum(i,k,f),0);
   const single=keys.filter(k=>!extra(k)).reduce((s,k)=>s+sum(i,k,'n'),0);
   return year+' · '+(data[i]?single+' de '+count('n')+' con barrio único · '+count('first')+' con primer contacto · '+count('won')+' con negocio':'Pendiente');
 }).join('   |   ');
 keys.sort((a,b)=>name(a).localeCompare(name(b),'es'));
 for(const k of keys)pick.add(new Option(name(k),k));
 const cols=['Año','Barrio','Medio','Búsquedas','Con negocio','Conversión','Primer contacto','Negocio con primer contacto','Barrio por notas','Barrio por anuncio'];
 function details(k){
   return [1,0].flatMap(i=>channels(i,k).sort((a,b)=>b[1][order.value]-a[1][order.value]||b[1].n-a[1].n).map(([s,c])=>[years[i],name(k),s,c.n,c.won,(100*c.won/c.n).toFixed(1).replace('.',',')+' %',c.first,c.firstWon,c.note,c.ad]));
 }
 function render(){
   const body=root.querySelector('#leaders223'),detail=root.querySelector('#detail223');
   body.replaceChildren();detail.replaceChildren();
   const sorted=pick.value?[pick.value]:[...keys].sort((a,b)=>Number(extra(a))-Number(extra(b))||sum(1,b,order.value)-sum(1,a,order.value)||sum(1,b,'n')-sum(1,a,'n'));
   for(const k of sorted){
     const tr=body.insertRow(),b=add(tr.insertCell(),'button',name(k));b.type='button';b.className='btn';b.onclick=()=>{pick.value=k;render()};
     for(let i=0;i<2;i++)for(const v of [sum(i,k,'n'),leader(i,k,'n'),leader(i,k,'won')])tr.insertCell().textContent=data[i]?v:'—';
   }
   if(!pick.value)return;
   const k=pick.value;
   add(detail,'h4',name(k)+' · Comparación de medios');
   add(detail,'p',extra(k)?'Confirma el barrio antes de orientar una campaña.':sum(1,k,'won')<2?'Hay menos de dos búsquedas con negocio en el período actual. Usa el volumen como señal para una prueba y verifica las visitas.':'Contrasta los cierres con el primer contacto y la oferta disponible antes de ampliar la campaña.');
   const wrap=add(detail,'div','');wrap.className='scroll';
   const table=add(wrap,'table',''),head=table.createTHead().insertRow(),rows=table.createTBody();
   for(const c of cols)add(head,'th',c);
   for(const row of details(k)){const tr=rows.insertRow();for(const v of row)tr.insertCell().textContent=v}
 }
 pick.onchange=order.onchange=render;
 function download223(rows,filename){
   const quote=v=>'"'+String(v).replace(/^(?=\s*[=+@-])/,"'").replaceAll('"','""')+'"';
   const text=rows.map(row=>row.map(quote).join(';')).join('\r\n');
   const a=document.createElement('a');a.download=filename+'-<?= $line ?>.csv';
   a.href=URL.createObjectURL(new Blob(['\uFEFF',text],{type:'text/csv;charset=utf-8'}));a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1500);
 };
 root.querySelector('#export223').onclick=()=>download223([cols,...(pick.value?[pick.value]:keys).flatMap(details)],'Medios-<?= $year ?>-<?= (int)$m ?>');
 function show(mode,save){
   root.querySelector('#district223').hidden=mode!=='district';root.querySelector('#summary223').hidden=mode==='district';
   for(const b of root.querySelectorAll('[data-channel223]')){
     const on=b.dataset.channel223===mode;b.classList.toggle('active',on);b.setAttribute('aria-pressed',String(on));
   }
   if(mode==='district')render();
   for(const a of document.querySelectorAll('#comportamiento nav a[href*="trend=1"]')){
     const u=new URL(a.href);u.searchParams.set('media223',mode);a.href=u.href;
   }
   if(save){const u=new URL(location.href);u.searchParams.set('media223',mode);history.replaceState(history.state,'',u)}
 }
 for(const b of root.querySelectorAll('[data-channel223]'))b.onclick=()=>show(b.dataset.channel223,true);
 show(new URL(location.href).searchParams.get('media223')==='district'?'district':'summary',false);
<?php if($year===2026&&!$m): ?>
 const sale223=<?= $sales?'true':'false' ?>;
 <?php require __DIR__.'/matriz223.js'; ?>
 <?php require __DIR__.'/matriz223_ui.js'; ?>
 setupMatrix223();
<?php endif ?>
})();
</script>
