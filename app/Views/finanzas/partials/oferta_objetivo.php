<?php
$targets=$insight['targets']??[];
$reference=$insight['reference']??0;
$cop=static fn($v)=>'$'.number_format($v,0,',','.');
$bandLabel=static fn($a,$b)=>$a===null?'Pendiente':($b===null?'Desde '.$cop($a):($a?$cop($a).' a ':'').'menos de '.$cop($b));
$forecastParams=$insight['options']??$projectionOptions??\App\Services\OfferProjection::options();
$groups=[];
foreach($targets as $row)$groups[$row['op']][\App\Services\DistrictCoverage::key($row['zone'])][]=$row;
?>
<section id="objetivo-oferta">
<style>
#objetivo-oferta .projection-fields{display:flex;gap:12px;align-items:end;flex-wrap:wrap;margin:14px 0}
#objetivo-oferta .projection-fields label{display:grid;gap:5px;min-width:140px;flex:1}
#objetivo-oferta input{border:1px solid #aec7db;padding:10px;border-radius:7px;min-width:0;width:100%}
#objetivo-oferta .zone-summary{cursor:pointer;display:flex;gap:12px;align-items:center;flex-wrap:wrap;padding:12px;background:#edf5fa;border-radius:8px;margin:8px 0}
#objetivo-oferta .zone-summary strong{margin-right:auto}
#objetivo-oferta .zone-summary::-webkit-details-marker{display:none}
#objetivo-oferta .zone-summary:before{content:'▸'}
#objetivo-oferta details[open]>.zone-summary:before{content:'▾'}
#objetivo-oferta [hidden]{display:none!important}
#objetivo-oferta .projection-scroll{overflow:auto}
#objetivo-oferta small{display:block;white-space:normal;min-width:155px}
</style>
<h2>¿Cuántos inmuebles captar?<?= isset($insight['forecastYear'])?' · '.($m?$h($months[$m]):'Mes típico').' de '.$insight['forecastYear']:'' ?></h2>
<?php if($reference):?>
<p>Consultas de <?= $m?$h($months[$m]):'enero a '.mb_strtolower($months[$reference]) ?> de <?= $insight['baseYear'] ?> · Oferta al <?= $h($insight['current']['date']??'corte pendiente') ?>.</p>
<?php endif ?>
<p><strong>Fuente de demanda · Reportes Gerenciales SKC → Tickets de colocación y Cobertura de oferta.</strong></p>
<?php $stats=$insight['searchStats']??null;if($stats):?>
<p>Arriendo · <?= $stats['tasks'] ?> tareas · <?= $stats['unique'] ?> búsquedas únicas · <?= $stats['linked'] ?> con anuncio identificable · <?= $stats['unlinked'] ?> sin asignar. <?= $stats['unknown'] ?> tareas sin identificador.</p>
<?php else:?><p class="warn">Cruce de búsquedas pendiente. La referencia por anuncios puede incluir varias consultas del mismo cliente. No emitir nuevas solicitudes con esta estimación.</p><?php endif ?>
<?php if(!empty($projectionWarning)):?><p class="warn"><?= $h($projectionWarning) ?></p><?php endif ?>
<details <?= !empty($projectionWarning)?'open':'' ?>><summary>Parámetros de proyección<?= $forecastParams!==\App\Services\OfferProjection::options()?' · personalizados':'' ?></summary>
<form method="get" action="#objetivo-oferta" id="forecast-settings">
<?php foreach(['view'=>'markets','year'=>$year,'month'=>$m,'advisor'=>$selectedAdvisor,'line'=>$line] as $field=>$value):?>
<input type="hidden" name="<?= $field ?>" value="<?= $h((string)$value) ?>"><?php endforeach ?>
<div class="projection-fields">
<?php foreach(\App\Services\OfferProjection::LIMITS as $field=>[$title,,$min,$max]):?>
<label><?= $title ?><input type="number" required min="<?= $min ?>" max="<?= $max ?>" name="projection[<?= $field ?>]" value="<?= $forecastParams[$field] ?>"></label>
<?php endforeach ?></div>
<p>Límites de precio en millones de pesos. Separa los valores con punto y coma. Por ejemplo, 1,5 equivale a $1.500.000.</p>
<div class="projection-fields">
<?php foreach(['arriendo','venta'] as $op):?>
<label><?= ucfirst($op) ?><input required maxlength="200" name="projection[<?= $op ?>]" value="<?= $h($forecastParams[$op]) ?>"></label>
<?php endforeach ?>
<button type="submit">Recalcular</button><button type="button" id="projection-reset">Restablecer</button></div>
<p>La simulación se conserva en este enlace y se refleja en el PDF semanal. No altera presupuestos ni solicitudes registradas.</p>
</form></details>
<script>
document.getElementById('projection-reset').onclick=()=>{
 const form=document.getElementById('forecast-settings');
 for(const input of form.querySelectorAll('.projection-fields input'))input.disabled=true;
 form.requestSubmit();
};
</script>
<?php if(!$targets):?>
<p class="warn">Estimación pendiente. Revisa el inventario, el período cerrado y el mínimo de <?= $forecastParams['min'] ?> consultas por segmento.</p>
<?php else:?>
<div id="segment-filters" style="display:flex;flex-wrap:wrap;gap:12px;align-items:end">
<label>Operación<select id="segment-op"><option value="arriendo">Arriendo</option><option value="venta">Venta</option></select></label>
<?php foreach(['zone'=>'Barrio','type'=>'Tipo','stratum'=>'Estrato o uso','price'=>'Precio en COP'] as $field=>$title):?>
<label><?= $title ?><select data-field="<?= $field ?>"><option value="">Todos</option></select></label>
<?php endforeach ?>
<button id="segment-reset" type="button">Limpiar filtros</button>
</div>
<div class="cards" aria-live="polite" style="margin:16px 0">
<?php foreach(['Disponibles en los segmentos','Objetivo mensual','Objetivo cubierto','Por captar','Por validar'] as $i=>$title):?>
<div class="card" <?= $i===3?'style="background:#d3f3e8"':'' ?>><?= $title ?><b data-result="<?= $i ?>">—</b></div>
<?php endforeach ?></div>
<p id="segment-note"></p>
<?php foreach($groups as $operation=>$zones):foreach($zones as $zoneRows):?>
<details class="zone-block" hidden>
<summary class="zone-summary"><strong><?= $h($zoneRows[0]['zone']) ?></strong><span></span></summary>
<div class="projection-scroll"><table>
<thead><tr><?php foreach(['Tipo','Estrato o uso','Precio COP','Consultas','Anuncios','Conversión y días en oferta','Disponibles','Objetivo','Cubiertos','Por captar','Por validar','Siguiente paso'] as $title):?><th><?= $title ?></th><?php endforeach ?></tr></thead>
<tbody>
<?php foreach($zoneRows as $r):
$range=$bandLabel($r['low'],$r['high']);
$action=match(true){
    $r['goal']===null=>'Completar ficha',
    $r['verify']>0&&$r['unknown']>0=>'Verificar fichas de oferta',
    $r['verify']>0=>'Confirmar interés · un anuncio',
    $r['gap']>0=>'Buscar propietarios',
    default=>'Confirmar disponibilidad'
};
?>
<tr data-op="<?= $h($r['op']) ?>" data-zone="<?= $h($r['zone']) ?>" data-type="<?= $h($r['type']) ?>" data-stratum="<?= $h($r['stratum']??'Pendiente') ?>" data-price="<?= $h($range) ?>"
 data-available="<?= $r['available'] ?>" data-hits="<?= $r['hits'] ?>" data-goal="<?= $r['goal'] ?>" data-gap="<?= $r['gap'] ?>" data-verify="<?= $r['verify'] ?>">
<td><?= $h($r['type']) ?></td><td><?= $h($r['stratum']??'—') ?></td><td><?= $h($range) ?></td>
<td><?= $r['hits'] ?></td><td><?= $r['ads'] ?></td>
<td><?php if($r['goal']!==null):?>
<b><?= number_format(100*$r['rate'],2,',','.') ?> %</b> · <?= $r['median']===null?'Sin duración':str_replace('.',',',(string)$r['median']).' días' ?>
<small><?= $h($r['source']) ?></small>
<details><summary>Ver base del cálculo</summary>
<small><?= $r['baseClosed'] ?> cierres / <?= $r['baseHits'] ?> consultas · <?= $r['sampleSize'] ?> cierres con fechas.</small>
<?php if($r['sampleSize']<$forecastParams['sample']):?><small>Muestra insuficiente. El objetivo usa la regla provisional.</small>
<?php elseif($r['source']!=='Segmento'):?><small>Referencia compartida entre segmentos. No sumes estas cifras.</small><?php endif ?>
</details>
<?php else:?>Sin base<?php endif ?></td>
<td><?= $r['available']??'—' ?></td><td><?= $r['goal']??'—' ?><?= ($r['uncapped']??0)>$forecastParams['max']?'<small>Antes del límite · '.$r['uncapped'].'</small>':'' ?></td>
<td><?= $r['goal']===null?'—':min($r['goal'],$r['available']) ?></td>
<td style="color:#006759"><b><?= $r['gap']??'—' ?></b></td><td><?= $r['verify']??'—' ?></td><td><?= $action ?></td>
</tr>
<?php endforeach ?>
</tbody></table></div></details>
<?php endforeach;endforeach ?>
<details><summary>¿De dónde sale la estimación?</summary>
<p>En arriendo usamos <code>reportes/tickets/conversion/detalle</code> con compradores y arrendatarios. Cada id_busqueda cuenta una vez aunque acepte varios barrios. Tomamos el primer anuncio consultado en el período, sin incluir los que solo se cotizaron. Si no se identifica un único primer anuncio compatible, queda sin asignar. En ventas y cuando falta el cruce de arriendo se mantienen las consultas agregadas.</p>
<p>La API <code>reportes/oferta/cobertura</code> entrega el número de tareas por referencia en <code>inmuebles[].consultas.tareas</code>. El barrio, tipo, estrato y precio corresponden al anuncio. El cliente pudo haber solicitado otros barrios o presupuestos. Revisa esas preferencias en <a href="#estrategia">Solicitudes y cobertura</a>.</p>
<p>Los cierres proceden de los intervalos de publicación y su motivo de finalización. Un inmueble sin consultas registradas puede tener demanda que este cálculo no detecta.</p>
<p>Cada referencia cuenta una vez por operación. Se muestran los segmentos con al menos <?= $forecastParams['min'] ?> consultas. Disponibles incluye solo las fichas compatibles con esos segmentos. Cubiertos suma el menor entre objetivo y disponibles de cada segmento. Los excedentes de un rango no cubren otro.</p>
<p>Conversión estimada = anuncios consultados con cierre «Arrendado» o «Vendido» en el período ÷ consultas de los anuncios. Es una aproximación por referencia, sin atribución al cliente. La rotación se mide con la mediana de días desde publicación hasta cierre, con un mínimo de un día. Solo cuenta el último cierre de cada referencia en el período.</p>
<p>Objetivo = consultas mensuales × conversión estimada × días en oferta ÷ 30,44. Para todo el año usamos el promedio de <?= $reference ?> meses cerrados. Si hay menos de <?= $forecastParams['sample'] ?> cierres con fechas, usamos el mismo tipo y operación en todos los barrios. Si aún falta muestra, usamos una opción por cada <?= $forecastParams['fallback'] ?> consultas mensuales. Aplicamos el margen del <?= $forecastParams['reserve'] ?> %, redondeamos hacia arriba y limitamos a <?= $forecastParams['max'] ?> por segmento.</p>
<p>Se descuentan las referencias compatibles hasta cubrir el objetivo. Si solo hubo un anuncio, se valida toda la brecha. Si faltan precios o estratos actuales, se reserva la parte que podrían cubrir. Los guiones indican datos insuficientes. Un barrio sin anuncios requiere investigación.</p>
<p>Los anuncios mixtos se incluyen en demanda solo cuando la búsqueda se identifica como arriendo. La oferta mixta cuenta en cada operación habilitada. No sumes arriendo y venta. Los rangos usan el precio registrado en la ficha y excluyen el extremo superior.</p>
</details>
<script>
(()=>{
 const box=document.getElementById('objetivo-oferta'),op=box.querySelector('#segment-op');
 const filters=[...box.querySelectorAll('[data-field]')],rows=[...box.querySelectorAll('tbody tr')];
 const blocks=[...box.querySelectorAll('.zone-block')];
 const render=(changed=-1)=>{
   let list=rows.filter(r=>r.dataset.op===op.value);
   filters.forEach((f,i)=>{
     const key=f.dataset.field;
     if(i>changed){
       const options=[...new Set(list.map(r=>r.dataset[key]))].sort((a,b)=>a.localeCompare(b,'es',{numeric:true}));
       f.replaceChildren(new Option('Todos',''),...options.map(s=>new Option(s,s)));
     }
     if(f.value)list=list.filter(r=>r.dataset[key]===f.value);
   });
   const visible=new Set(list);
   rows.forEach(r=>r.hidden=!visible.has(r));
   const totals=items=>{
     const valid=items.filter(r=>r.dataset.goal!=='');
     const sum=k=>valid.reduce((n,r)=>n+Number(r.dataset[k]),0);
     const goal=sum('goal'),gap=sum('gap'),check=sum('verify');
     return valid.length?[sum('available'),goal,goal-gap-check,gap,check]:Array(5).fill('—');
   };
   const result=totals(list);
   box.querySelectorAll('[data-result]').forEach((el,i)=>el.textContent=result[i]);
   for(const block of blocks){
     const items=[...block.querySelectorAll('tbody tr')].filter(r=>visible.has(r));
     block.hidden=!items.length;
     if(block.hidden)continue;
     const [stock,goal,covered,gap,check]=totals(items);
     const hits=items.reduce((n,r)=>n+Number(r.dataset.hits),0);
     block.querySelector('summary span').textContent=hits+' consultas · Disponibles '+stock+' · Cubiertos '+covered+' de '+goal+' · Captar '+gap+' · Validar '+check+' · Ver detalle';
   }
   const pending=list.filter(r=>!r.dataset.goal).length;
   box.querySelector('#segment-note').textContent=list.length?
     list.length+' segmentos · '+pending+' sin estimación. Abre un barrio para revisar los rangos y el cálculo.':
     'Sin segmentos con suficiente información. La demanda puede existir aunque falten anuncios.';
   const url=new URL(location.href);
   url.searchParams.set('operation',op.value);
   for(const f of filters)f.value?url.searchParams.set(f.dataset.field,f.value):url.searchParams.delete(f.dataset.field);
   history.replaceState(null,'',url);
 };
 op.onchange=()=>render();
 filters.forEach((f,i)=>f.onchange=()=>render(i));
 box.querySelector('#segment-reset').onclick=()=>render();
 const saved=new URLSearchParams(location.search);
 if(saved.get('operation')==='venta')op.value='venta';
 render();
 filters.forEach((f,i)=>{
   const value=saved.get(f.dataset.field);
   if(value&&[...f.options].some(o=>o.value===value)){f.value=value;render(i)}
 });
 for(const form of [document.getElementById('forecast-settings'),document.getElementById('advisor-year')]){
   form?.addEventListener('submit',()=>{
     for(const f of [op,...filters]){
       if(!f.value)continue;
       const input=document.createElement('input');
       input.type='hidden';input.name=f.dataset.field||'operation';input.value=f.value;form.append(input);
     }
   });
 }
})();
</script>
<?php endif ?>
</section>
