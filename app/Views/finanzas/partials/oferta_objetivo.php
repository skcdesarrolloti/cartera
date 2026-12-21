<?php
$targets=$insight['targets']??[];
$reference=$insight['reference']??0;
$cop=static fn($v)=>'$'.number_format($v,0,',','.');
$bandLabel=static fn($a,$b)=>$a===null?'Pendiente':($b===null?'Desde '.$cop($a):($a?$cop($a).' a ':'').'menos de '.$cop($b));
?>
<section id="objetivo-oferta">
<h2>¿Cuántos inmuebles captar? · <?= $m?$h($months[$m]):'Mes típico' ?> de 2027</h2>
<?php if(!$targets):?>
<p class="warn">Estimación pendiente. Se necesita inventario vigente y al menos tres consultas en el mismo segmento del período cerrado de 2026.</p>
<?php else:?>
<p>Consultas de <?= $m?$h($months[$m]):'enero a '.mb_strtolower($months[$reference]) ?> de 2026 frente a la oferta del <?= $h($insight['current']['date']) ?>. Propuesta para validar con Comercial.</p>
<div id="segment-filters" style="display:flex;flex-wrap:wrap;gap:12px;align-items:end">
<label>Operación<select id="segment-op"><option value="arriendo">Arriendo</option><option value="venta">Venta</option></select></label>
<?php foreach(['zone'=>'Barrio','type'=>'Tipo','stratum'=>'Estrato o uso','price'=>'Precio en COP'] as $field=>$title):?>
<label><?= $title ?><select data-field="<?= $field ?>"><option value="">Todos</option></select></label>
<?php endforeach ?>
<button id="segment-reset" type="button">Limpiar filtros</button>
</div>
<div class="cards" aria-live="polite" style="margin:16px 0">
<?php foreach(['Objetivo de oferta','Cubiertos hoy','Por captar · estimación','Por validar'] as $i=>$title):?>
<div class="card" <?= $i===2?'style="background:#d3f3e8"':'' ?>><?= $title ?><b data-result="<?= $i ?>">—</b></div>
<?php endforeach ?></div>
<p id="segment-note"></p>
<div class="scroll" style="max-height:420px"><table id="segment-table">
<thead><tr><?php foreach(['Barrio','Tipo','Estrato o uso','Precio COP','Consultas','Anuncios','Objetivo','Disponibles','Por captar','Por validar','Siguiente paso'] as $title):?><th style="position:sticky;top:0;background:#edf5fb"><?= $title ?></th><?php endforeach ?></tr></thead>
<tbody>
<?php foreach($targets as $r):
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
 data-goal="<?= $r['goal'] ?>" data-gap="<?= $r['gap'] ?>" data-verify="<?= $r['verify'] ?>">
<td><?= $h($r['zone']) ?></td><td><?= $h($r['type']) ?></td><td><?= $h($r['stratum']??'—') ?></td><td><?= $h($range) ?></td>
<td><?= $r['hits'] ?></td><td><?= $r['ads'] ?></td><td><?= $r['goal']??'—' ?></td><td><?= $r['available']??'—' ?></td>
<td style="color:#006759"><b><?= $r['gap']??'—' ?></b></td><td><?= $r['verify']??'—' ?></td><td><?= $action ?></td>
</tr>
<?php endforeach ?>
</tbody></table></div>
<details><summary>¿De dónde sale la estimación?</summary>
<p>Reportes · Cobertura de oferta. Se agrupan consultas por operación, barrio, tipo, estrato y precio del anuncio. Un cliente puede consultar varios anuncios. Los pedidos explícitos se revisan en Solicitudes y cobertura y se mantienen separados.</p>
<p>Regla piloto desde tres consultas por segmento. Una opción por cada cinco consultas mensuales, redondeando hacia arriba, con máximo tres. Todo el año usa el promedio de <?= $reference ?> meses cerrados. El objetivo es disponibilidad simultánea. Evita sumar los faltantes de distintos meses.</p>
<p>Se descuentan las referencias compatibles hasta cubrir el objetivo. Si solo hubo un anuncio, se valida toda la brecha. Si faltan precios o estratos actuales, se reserva la parte que podrían cubrir. Los guiones indican datos insuficientes. Un barrio sin anuncios requiere investigación.</p>
<p>Se excluyen las consultas de anuncios mixtos. La oferta mixta cuenta en cada operación habilitada. No sumes arriendo y venta. Los rangos usan el precio registrado en la ficha y excluyen el extremo superior.</p>
</details>
<script>
(()=>{
 const box=document.getElementById('objetivo-oferta'),op=box.querySelector('#segment-op');
 const filters=[...box.querySelectorAll('[data-field]')],rows=[...box.querySelectorAll('#segment-table tbody tr')];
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
   const valid=list.filter(r=>r.dataset.goal);
   const total=k=>valid.reduce((sum,r)=>sum+Number(r.dataset[k]),0);
   const goal=total('goal'),gap=total('gap'),check=total('verify');
   box.querySelectorAll('[data-result]').forEach((el,i)=>el.textContent=valid.length?[goal,goal-gap-check,gap,check][i]:'—');
   box.querySelector('#segment-note').textContent=list.length?
     list.length+' segmentos · '+(list.length-valid.length)+' sin estimación. Confirma las preferencias antes de invertir en pauta.':
     'Sin segmentos con suficiente información. La demanda puede existir aunque falten anuncios.';
   box.querySelector('.scroll').hidden=!list.length;
 };
 op.onchange=()=>render();
 filters.forEach((f,i)=>f.onchange=()=>render(i));
 box.querySelector('#segment-reset').onclick=()=>render();
 render();
})();
</script>
<?php endif ?>
</section>
