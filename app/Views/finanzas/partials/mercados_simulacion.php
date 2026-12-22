<?php
$scenario=['all'=>$search['scenario']['all']];
$baseline=$scenario['all'];
$programYear=$year+1;
?>
<details id="tiempos-escenario">
<summary>Simulación de negocios adicionales · <?= $number($baseline['n']) ?> búsquedas · <?= $programYear ?></summary>
<p>Se conserva el volumen de <?= $h($range) ?> de <?= $year ?> y sus <?= $baseline['won'] ?> búsquedas con entrega. El escenario estima cierres extra si mejoran los tiempos. La recuperación es un supuesto editable, sin efecto en el presupuesto.</p>
<nav aria-label="Supuestos de simulación">
<label>Base de recuperación<select id="sim-base">
<option value="affected">Sin respuesta con publicación o compatibilidad</option>
<option value="priced">De ellas, con tope conocido o inferido</option>
<option value="strict">De ellas, con compatibilidad verificada</option>
<option value="wide">Todas sin entrega con publicación o compatibilidad</option>
</select></label>
<label>Recuperación adicional (%)<input id="sim-rate" type="number" min="0" max="100" step="0.1" value="5"></label>
<label>Meta anual de negocios<input id="sim-goal" type="number" min="1" step="1" value="<?= $programYear===2027?292:'' ?>"></label>
</nav>
<p id="sim-summary" aria-live="polite"></p>
<div class="scroll"><table data-guide="scenario"><thead><tr><th>Responsable</th><th>Búsquedas</th><th>Con entrega</th><th>Sin respuesta</th><th>Con mejora estimada en la base</th><th>Adicionales</th><th>Total simulado</th></tr></thead><tbody>
<?php foreach($scenario as $person):?>
<tr data-sim="<?= $h(json_encode(array_intersect_key($person,array_flip(['affected','priced','strict','wide','won'])))) ?>">
<td><?= $h($person['name']) ?></td><td><?= $person['n'] ?></td><td><?= $person['won'] ?></td><td><?= $person['silent'] ?></td><td></td><td></td><td></td></tr>
<?php endforeach ?>
</tbody></table></div>
<details><summary>Metas y cálculo del equipo</summary>
<p>Cada celda muestra los casos en plazo sobre la base de la etapa y los adicionales necesarios para alcanzar su meta. Las tres columnas pueden incluir la misma búsqueda.</p>
<div class="scroll"><table data-guide="targets"><thead><tr><th>Responsable de la última tarea</th><th>Primer intento humano ≤ 1 h · 90 %</th><th>Cotización ≤ 2 h · 85 %</th><th>Retoma ≤ 8 h · 90 %</th></tr></thead><tbody>
<?php foreach($scenario as $person):?><tr><td><?= $h($person['name']) ?></td>
<?php foreach(\App\Services\DemandTimeScenario::TARGETS as $k=>$pct):?><td><?= $person['ok'][$k] ?> de <?= $person['base'][$k] ?> · +<?= $person['gap'][$k] ?></td><?php endforeach ?>
</tr><?php endforeach ?>
</tbody></table></div>
<p>Horas hábiles de Bogotá. Atención y cotización usan todas las búsquedas. Sin hora válida no se acredita cumplimiento. En retoma se mantiene la base histórica evaluable, sin estudios previos o en plazo que no requirieron retoma ni casos sin base. No se simulan nuevas retomas para cotizaciones faltantes.</p>
<p>Por responsable y etapa se divide la brecha hasta la meta, redondeada hacia arriba, entre los casos sin cumplimiento acreditado. Se supone que las mejoras se distribuyen al azar e independientemente. Cada búsqueda pesa uno menos el producto de las probabilidades de permanecer igual en sus etapas pendientes. Así se cuenta una vez como máximo.</p>
<p>Se multiplica la suma de esos pesos por la recuperación elegida. El 5 % es ilustrativo. Una publicación del mismo barrio y tipo no garantiza precio ni disponibilidad. La opción amplia incluye casos abiertos y otros motivos, por lo que puede sobrestimar el potencial. Las cifras decimales son valores esperados. El total usa datos sin redondear.</p>
</details></details>
<script>
(()=>{
 const find=id=>document.getElementById('sim-'+id);
 const rows=[...document.querySelectorAll('#tiempos-escenario [data-sim]')];
 const fmt=n=>n.toLocaleString('es-CO',{maximumFractionDigits:1});
 function simulate(){
   const rate=find('rate').valueAsNumber/100,goal=find('goal').valueAsNumber;
   const valid=rate>=0&&rate<=1;
   let summary='Ingresa una recuperación entre 0 y 100 %.';
   rows.forEach((tr,i)=>{
     const d=JSON.parse(tr.dataset.sim),n=d[find('base').value],extra=n*rate,total=d.won+extra;
     tr.cells[4].textContent=fmt(n);
     tr.cells[5].textContent=valid?fmt(extra):'—';
     tr.cells[6].textContent=valid?fmt(total):'—';
     if(!i&&valid){
       const volume=<?= (int)$baseline['n'] ?>;
       summary='Conversión simulada del período · '+(total*100/volume).toFixed(2).replace('.',',')+' %. ';
       if(goal>0&&Number.isInteger(goal)){
         summary+='Brecha frente a la meta anual con este volumen · '+fmt(Math.max(0,goal-total))+' negocios. ';
         if(total>0)summary+='Búsquedas únicas requeridas al mismo rendimiento · '+fmt(Math.ceil(goal*volume/total))+'.';
       }
       if(!n)summary+=' Sin casos verificables en esta base. Esto no descarta oportunidades.';
     }
   });
   find('summary').textContent=summary;
 }
 for(const id of ['rate','base','goal'])find(id).addEventListener('input',simulate);
 simulate();
})();
</script>
