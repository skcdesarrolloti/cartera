<h3>Perfil por barrio · búsquedas únicas</h3>
<nav aria-label="Filtros del cruce">
<label>Barrio<select id="cross-zone"><option value="">Todos los barrios</option>
<?php foreach($search['districts'] as $district):?>
<option value="<?= $h(\App\Services\DistrictCoverage::key($district['name'])) ?>"><?= $h($district['name']) ?></option>
<?php endforeach ?>
<option value="*">Sin preferencia</option><option value="__none">Sin ubicación</option></select></label>
<label>Tipo de inmueble<select id="cross-type"><option value="">Todos los tipos</option>
<?php foreach($search['types'] as $name=>$_):?><option><?= $h($name) ?></option><?php endforeach ?>
</select></label>
<label>Tope en COP<select id="cross-budget"><option value="">Todos los rangos</option>
<?php foreach($search['budgets'] as $name=>$_):?><option><?= $h($name) ?></option><?php endforeach ?>
</select></label>
<label>Caracterización<select id="cross-level"><option value="">Todos los niveles</option>
<option value="physical">Cinco datos físicos con o sin tope</option>
<option value="complete">Completa</option><option value="partial">Parcial</option>
<option value="exploratory">Exploratoria</option><option value="pending">Sin clasificar</option></select></label>
<button type="button" id="cross-reset">Limpiar</button>
</nav>
<div class="cards">
<div class="card">Búsquedas<b id="cross-count"><?= $number($total) ?></b></div>
<div class="card">Con los seis datos<b id="cross-full"></b></div>
<div class="card">Con tope conocido o inferido<b id="cross-priced"></b></div>
</div>
<p class="muted">Cada fila reúne búsquedas con el mismo perfil y fuentes. Un barrio alternativo permite encontrar la búsqueda sin duplicarla. El guion indica información pendiente.</p>
<div class="scroll" style="max-height:440px"><table id="cross-table">
<thead style="position:sticky;top:0"><tr><th>Barrio y alternativas</th><th>Tipo</th><th>Estrato</th><th>Área m²</th><th>Habitaciones</th><th><?= $budget ?> · tope COP</th><th>Búsquedas</th></tr></thead>
<tbody>
<?php foreach($search['crosses'] as $row):
    $keys=['area','type','estratos_aceptados','area_m2','habitaciones','budget'];
    $full=$row['level']==='complete';
?>
<tr data-level="<?= $row['level'] ?>" data-zones="<?= $h(json_encode($row['districts']?:['__none'])) ?>" data-type="<?= $h($row['type'][0]) ?>" data-band="<?= $h($row['budget'][0]) ?>" data-count="<?= $row['count'] ?>" data-full="<?= (int)$full ?>" data-priced="<?= (int)($row['budget'][1]!=='missing') ?>">
<?php foreach($keys as $field):[$value,$source]=$row[$field];?>
<td <?= $field==='area'?'class="wrap"':'' ?>><?= $h($value) ?><?php if($source!=='missing'):?><br><small><?= $labels[$source] ?></small><?php endif ?></td>
<?php endforeach ?>
<td><strong><?= $number($row['count']) ?></strong></td></tr>
<?php endforeach ?>
</tbody></table></div>
<p id="cross-empty" hidden>Sin coincidencias para estos filtros.</p>
<small>Los seis datos pueden incluir indicios y atributos observados. Para incorporar estrato, área o habitaciones del anuncio se exige una sola referencia consultada que coincida con el barrio y el tipo. El precio del anuncio nunca sustituye al presupuesto.</small>
<script>
(()=>{
 const byId=id=>document.getElementById('cross-'+id);
 const filters=['zone','type','budget','level'].map(byId);
 const rows=Array.from(byId('table').tBodies[0].rows,r=>({r,d:r.dataset,z:JSON.parse(r.dataset.zones)}));
 function filter(){
   const [zone,type,band,level]=filters.map(s=>s.value);
   let count=0,full=0,priced=0;
   for(const {r,d,z} of rows){
     const matches=!level||(level==='physical'?['complete','partial'].includes(d.level):level===d.level);
     r.hidden=!!(!matches||(zone&&!z.includes(zone))||(type&&type!==d.type)||(band&&band!==d.band));
     if(!r.hidden){count+=Number(d.count);full+=d.full*d.count;priced+=d.priced*d.count}
   }
   for(const [key,n] of Object.entries({count,full,priced}))byId(key).textContent=n.toLocaleString('es-CO');
   byId('empty').hidden=count>0;
 }
 filters.forEach(s=>s.addEventListener('change',filter));
 byId('reset').onclick=()=>{filters.forEach(s=>s.selectedIndex=0);filter()};
 filter();
})();
</script>
