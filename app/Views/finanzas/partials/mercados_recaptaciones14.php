<details><summary>Recaptaciones · Cómo fijar la meta mensual por línea</summary>
<p><b>Qué cuenta.</b> Un inmueble retirado que vuelve a estar cotizable con nueva autorización comprobada, precio vigente, fecha de publicación e identificador de ciclo. Contar una vez por inmueble, ciclo y línea. Una actualización de datos, una llamada o una renovación sin retiro se registran aparte.</p>
<p><b>Cómo medir.</b> Al inicio del mes, tomar del 3.2.3 las fichas retiradas recuperables que aún tengan demanda y se puedan contactar. Excluir duplicados, inmuebles activos, vendidos y casos sin posibilidad de retorno. Asignar la gestión en Comercial y comprobar el regreso a vitrina al cierre.</p>
<p><b>Meta propuesta.</b> Multiplicar los casos elegibles del mes por la tasa histórica de la misma línea y redondear hacia arriba. Usar las recaptaciones de las tres últimas cohortes mensuales cerradas dentro de su mes de asignación, divididas entre sus elegibles. Sin historial, medir un mes piloto antes de fijar una cuota.</p>
<div class="scroll"><table class="growth-board"><thead><tr><th>Línea</th><th>Elegibles del mes</th><th>Elegibles históricos</th><th>Recuperados históricos</th><th>Tasa</th><th>Meta propuesta</th></tr></thead><tbody>
<?php foreach(['Arriendos','Ventas'] as $op14): ?>
<tr data-recapture14><td><?= $op14 ?></td>
<?php foreach(['Elegibles del mes','Elegibles históricos','Recuperados históricos'] as $input14): ?>
<td><input aria-label="<?= $op14.' · '.$input14 ?>" type="number" min="0" step="1" style="width:7rem" placeholder="Sin dato"></td>
<?php endforeach ?><td><output>—</output></td><td><output aria-live="polite">Por calcular</output></td></tr>
<?php endforeach ?></tbody></table></div>
<small>Simulación de un mes. No guarda cambios. Para formalizar la meta, registrar las cantidades mensuales en Presupuesto, tipo 7 en Arriendos y 23 en Ventas. El consolidado de inmuebles mixtos requiere eliminar duplicados.</small>
<script>
document.querySelectorAll('[data-recapture14]').forEach(row=>{
 row.addEventListener('input',()=>{
  const [current,base,done]=Array.from(row.querySelectorAll('input'),el=>el.valueAsNumber)
  const [rate,goal]=row.querySelectorAll('output')
  const valid=n=>Number.isSafeInteger(n)&&n>=0
  rate.textContent='—'
  goal.textContent='Revise las cantidades'
  if(!valid(current)||!valid(base)||!valid(done)||done>base)return
  if(!base){goal.textContent='Medir piloto';return}
  rate.textContent=(done/base).toLocaleString('es-CO',{style:'percent',maximumFractionDigits:1})
  goal.textContent=String(Math.ceil(current*done/base))
 })
})
</script></details>
