<?php
$today21=new DateTimeImmutable('now',new DateTimeZone('America/Bogota'));
$nowYear21=(int)$today21->format('Y');
$nowMonth21=(int)$today21->format('n');
$through21=$m?:($cut?:($year===$nowYear21?$nowMonth21:12));
$questions21=[
 ['Búsquedas únicas','Una necesidad cuenta una vez por línea y período aunque genere varias tareas o admita varios barrios. Mide el volumen de demanda recibida.'],
 ['Con cinco características físicas','Barrio específico, tipo, estrato, área y habitaciones. Permite identificar qué producto promocionar. Puede incluir datos recuperados de notas o anuncios.'],
 ['Con cinco características y presupuesto','De las anteriores, cuántas tienen además un tope declarado o inferido de notas. Sirve para orientar campañas por capacidad de pago. El precio del anuncio nunca se toma como presupuesto.'],
 ['Con presupuesto declarado','Búsquedas con un máximo registrado en la ficha, aunque falten características físicas. Permite distinguir la capacidad de pago declarada de las estimaciones.'],
 ['Sin ubicación identificada','Sin ubicación en la ficha, notas ni anuncios. Aceptar cualquier barrio es una respuesta válida y no se cuenta aquí. Indica cuántas búsquedas no se pueden orientar geográficamente.']
];
?>
<div id="summary21" data-part="resumen">
<style>
:is(#summary21,#history21) .controls21{display:flex;gap:12px;align-items:end;flex-wrap:wrap;margin:10px 0}
:is(#summary21,#history21) label{display:grid;gap:4px}
:is(#summary21,#history21) :is(select,input){padding:7px;width:auto;max-width:210px}
:is(#summary21,#history21) table :is(td,th):not(:first-child){text-align:right;white-space:nowrap}
:is(#summary21,#history21) small{color:#45617b}
:is(#summary21,#history21) .quality21{border-left:3px solid #008477;padding:9px 12px;background:#edf8f7}
:is(#summary21,#history21) summary{font-weight:600;cursor:pointer;color:#006d66}
</style>
<h3>¿Qué sabemos de las búsquedas? · <?= $h($range) ?> <?= $year ?></h3>
<div class="scroll"><table>
<thead><tr><th>Indicador</th><th>Arriendos</th><th>Participación</th><th>Ventas</th><th>Participación</th></tr></thead>
<tbody id="totals21">
<?php foreach($questions21 as $i21=>[$name21,$help21]): ?>
<tr><td class="wrap"><?= $h($name21) ?> <button type="button" class="deal-question" aria-label="Explicar <?= $h($name21) ?>" popovertarget="hint21-<?= $i21 ?>">?</button>
<div class="deal-note" id="hint21-<?= $i21 ?>" popover><strong><?= $h($name21) ?></strong><p><?= $h($help21) ?></p><button type="button" popovertarget="hint21-<?= $i21 ?>" popovertargetaction="hide">Cerrar</button></div></td>
<td>—</td><td>—</td><td>—</td><td>—</td></tr>
<?php endforeach ?>
</tbody></table></div>
<small>Porcentajes sobre las búsquedas únicas de cada línea. Las filas se superponen y no se suman. El guion indica que falta una base verificable.</small>
<p class="quality21" aria-live="polite"><b>Los seis datos registrados directamente en la ficha</b><br><span id="quality21-0"></span> · <span id="quality21-1"></span></p>
</div>
<div id="history21" data-part="historico" hidden>
<h3>Histórico y avance del año · mes, acumulado y comparación</h3>
<p>Elige un año con registros. Para incluir el mes en curso, selecciónalo en «Hasta». Esta consulta conserva los filtros generales del módulo. El acumulado cuenta búsquedas únicas desde enero, sin sumar meses.</p>
<div class="controls21">
<label>Tipo de negocio<select id="line21"><option value="arriendo">Arriendos</option><option value="venta" <?= $sales?'selected':'' ?>>Ventas</option><option value="both">Ambas líneas</option></select></label>
<label>Año<input id="year21" type="number" min="1900" max="<?= max($year,$nowYear21) ?>" value="<?= $year ?>" required></label>
<label>Hasta<select id="month21"><?php foreach($months as $k21=>$month21): if($k21<1||$k21>12)continue; ?><option value="<?= (int)$k21 ?>" <?= $k21==$through21?'selected':'' ?>><?= $h($month21) ?></option><?php endforeach ?></select></label>
<label>Comparar con<input id="prior21" type="number" min="1900" max="<?= $nowYear21 ?>" value="<?= $year-1 ?>" required></label>
<button class="btn" type="button" id="load21">Consultar avance</button>
</div>
<p id="status21" aria-live="polite"></p><div id="results21"></div>

<script>
(()=>{
 const root=document.getElementById('summary21'), by=id=>document.getElementById(id)
 const [year,month,end,nowY,nowM,line,initial]=<?= json_encode([$year,$m,$through21,$nowYear21,$nowMonth21,$line,\App\Services\MarketDemandProfile::indicators($closed?$search:null)]) ?>;
 const names=<?= json_encode(array_column($questions21,0),JSON_HEX_TAG) ?>;
 const labels={arriendo:'Arriendos',venta:'Ventas'}
 const fmt=n=>n==null?'—':n.toLocaleString('es-CO')
 const pct=(n,d)=>n==null||!d?'—':(100*n/d).toLocaleString('es-CO',{minimumFractionDigits:1,maximumFractionDigits:1})+' %'
 const key=(...p)=>p.join('/')
 const cache=new Map()
 if(initial)cache.set(key(line,year,month||1,end),initial)
 async function load(op,y,start,stop){
   const id=key(op,y,start,stop)
   if(cache.has(id))return cache.get(id)
   if(y*100+stop>nowY*100+nowM)return null
   const url=new URL(location.pathname,location.origin)
   url.search=new URLSearchParams({view:'markets',focus:'demand',summary21:1,year,month:0,line:op,historyYear:y,from21:start,to21:stop,consulta:Date.now()})
   try{
     for(let step=0;step<19;step++){
       const res=await (window.marketFetch || fetch)(url,{cache:'no-store'})
       if(!res.ok)return null
       const body=await res.json()
       if(body.step)continue
       if(body.summary)cache.set(id,body.summary)
       return body.summary
     }
   }catch{}
   return null
 }
 function quality(d){
   return d?fmt(d.direct)+' de '+fmt(d.counts[0])+' ('+pct(d.direct,d.counts[0])+')'+(d.coverage?'':' · Cobertura de anuncios parcial'):'Sin base verificada'
 }
 let started=false
 function start(){
   if(started||!root.getClientRects().length)return
   started=true
   const future=year*100+end>nowY*100+nowM
   for(const [i,op] of Object.keys(labels).entries()){
     const status=by('quality21-'+i)
     status.textContent=labels[op]+' · '+(future?'Período futuro':'Consultando…')
     if(future)continue
     load(op,year,month||1,end).then(d=>{
       status.textContent=labels[op]+' · '+quality(d)+(year===nowY&&end===nowM?' · Provisional':'')
       if(!d)return
       for(const [k,row] of [...by('totals21').rows].entries()){
         row.cells[1+2*i].textContent=fmt(d.counts[k])
         row.cells[2+2*i].textContent=pct(d.counts[k],d.counts[0])
       }
     })
   }
 }
 new ResizeObserver(start).observe(root)
 window.addEventListener('hashchange',start)
 document.addEventListener('DOMContentLoaded',start)
 const output=by('results21'),status=by('status21')
 const controls=by('history21').querySelectorAll('input,select,button')
 function add(parent,tag,text){const el=document.createElement(tag);el.textContent=text;parent.append(el);return el}
 by('year21').onchange=()=>{if(by('year21').checkValidity())by('prior21').value=+by('year21').value-1}
 for(const el of controls)el.oninput=()=>{output.replaceChildren();status.textContent=''}
 by('load21').onclick=async()=>{
   const y=+by('year21').value,p=+by('prior21').value,m=+by('month21').value,op=by('line21').value
   if(!by('year21').reportValidity()||!by('prior21').reportValidity())return
   output.replaceChildren()
   if(p>=y){status.textContent='Elige un año anterior para comparar.';return}
   if(y*100+m>nowY*100+nowM){status.textContent='El período aún no ha comenzado.';return}
   const live=y===nowY&&m===nowM, name=by('month21').selectedOptions[0].textContent
   controls.forEach(e=>e.disabled=true)
   try{
     for(const l of op==='both'?Object.keys(labels):[op]){
       status.textContent='Consultando '+labels[l]+'…'
       const current=await load(l,y,m,m),total=await load(l,y,1,m)
       const prior=await load(l,p,1,m)
       add(output,'h3',labels[l]+' · '+name+' '+y+(live?' · Provisional al <?= $today21->format('d/m/Y') ?>':''))
       const box=add(output,'div','');box.className='scroll'
       const t=add(box,'table',''),head=t.createTHead().insertRow()
       for(const v of ['Indicador',name+' '+y,'Acum. '+y,'Acum. '+p,'Diferencia','Variación'])add(head,'th',v)
       const body=t.createTBody()
       for(const [i,label] of names.entries()){
         const a=total?.counts[i],b=prior?.counts[i],diff=!live&&a!=null&&b!=null?a-b:null
         const tr=body.insertRow()
         for(const v of [label,fmt(current?.counts[i]),fmt(a),fmt(b),fmt(diff),pct(diff,b)])tr.insertCell().textContent=v
       }
       add(output,'p','Seis datos en ficha · '+y+' acumulado '+quality(total)+' · '+p+' acumulado '+quality(prior))
       if(!current||!total||!prior)add(output,'p','Faltan datos verificables para uno o más períodos. Reintenta la consulta.')
       if(current&&!current.coverage)add(output,'p','Cobertura de anuncios del mes parcial.')
     }
     status.textContent=live?'El mes está en curso. Se muestra el acumulado anterior a mes completo como referencia y se omite la variación hasta el cierre.':'Variación sobre el acumulado del año de comparación. Sin porcentaje si la base es cero.'
   }finally{controls.forEach(e=>e.disabled=false)}
 }
})()
</script>
</div>
