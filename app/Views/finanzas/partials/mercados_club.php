<?php
$clubAreas=['Parque Heredia'=>[26,21],'Manga'=>[196,176],'Castillogrande'=>[24,24]];
$clubBase=array_sum(array_column($clubAreas,1));
$clubDays=20;
$clubRate=(int)ceil($clubBase/$clubDays);
$clubMetrics=[
 ['Eficacia','Fichas revisadas con evidencia ÷ '.$clubBase.' fichas iniciales. Cada ficha cuenta una vez.',['80 % · '.ceil($clubBase*.8),'95 % · '.ceil($clubBase*.95),'100 % · '.$clubBase]],
 ['Eficiencia','Minutos de gestión documentados para las fichas resueltas ÷ fichas resueltas. Menos tiempo con igual calidad es mejor.',['Por medir','Por medir','Por medir']],
 ['Efectividad','Aliados activos únicos con conjunto, vínculo vigente y canal confirmados ÷ aliados activos únicos del grupo inicial.',['70 %','85 %','95 %']],
 ['Productividad','Fichas distintas revisadas ÷ jornadas efectivas dedicadas. Una jornada parcial cuenta según el tiempo dedicado.',['10 por jornada',$clubRate.' por jornada','15 por jornada']]
];
$clubLink='?view=markets&year=2027&month=0&line='.($line==='venta'?'venta':'arriendo');
?>
<style>
#club-plan[hidden]{display:none!important}
.pphPlan{line-height:1.5}
.pphPlan .note{border-left:4px solid #00766b;background:#edf8f5;padding:14px 18px;margin:12px 0;border-radius:6px}
.pphPlan .blocks{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(220px,100%),1fr));gap:10px;margin:12px 0}
.pphPlan .blocks>div{padding:14px;background:#f1f6fa;border-radius:9px}
.pphPlan .blocks b{display:block;color:#0b5865}
.pphPlan td.wrap{min-width:215px;white-space:normal;text-align:left}
.pphPlan details{margin:12px 0;padding:10px;border:1px solid #cddfea;border-radius:8px}
.pphPlan summary{cursor:pointer;font-weight:600;color:#076661}
.pphPlan input{width:100%;box-sizing:border-box;padding:8px;border:1px solid #a7c3d8;border-radius:6px}
.pphPlan a{display:inline-block;margin:5px 16px 5px 0}
</style>
<div class="pphPlan">
<?php if(empty($reviewOnly)): ?>
<h3>Club PPH · Tus puntos y el siguiente paso para canjearlos</h3>
<p><b>Plan piloto 2027 · Empresa · 30 días desde la aprobación</b> · En preparación, sin envíos. Es una sola campaña para ambas líneas. El filtro del informe no modifica la base inicial.</p>
<div class="note"><b>¿Qué gana el aliado?</b>
<p>Propuesta para validar con el Club antes de invitar a participar</p>
«Revisemos juntos tus puntos. Te contamos qué puedes canjear hoy o cuánto te falta para el premio que te interesa. Si alguna recomendación tuya no aparece, te ayudamos a revisarla y te dejamos un número de seguimiento».</div>
<div class="blocks">
<div><b>Con puntos</b>Verificar la identidad en privado. Entregar saldo, movimientos y una opción del catálogo vigente con su costo y los puntos que faltan. Confirmar disponibilidad antes de ofrecer un canje.</div>
<div><b>Sin puntos</b>Ofrecer una guía para registrar su primera recomendación por el canal oficial, comprobar que quede a su nombre y consultar su avance sin divulgar datos de terceros.</div>
<div><b>Con una novedad</b>Revisar tarjeta, conjunto y referidos pendientes. Dejar responsable y fecha de respuesta. Propuesta de servicio inicial en dos días hábiles, por validar con el Club.</div>
</div>
<p>El aliado conserva sus beneficios aunque rechace publicidad. No se ofrecen bonos, puntos adicionales ni premios garantizados. La revisión del saldo requiere verificar identidad y acceso al historial.</p>
<h3>Meta de cierre · Revisar las <?= $clubBase ?> fichas</h3>
<p>Mercadeo coordina el piloto. El responsable del Club valida el catálogo, los saldos, el canal para reclamaciones y la capacidad de respuesta antes de iniciar.</p>
<div class="blocks">
<?php foreach($clubAreas as $zoneClub=>[$foundClub,$flagClub]): ?>
<div><b><?= $zoneClub ?> · <?= $flagClub ?> revisiones</b><?= $flagClub ?> de <?= $foundClub ?> registros con alerta. <?= match($zoneClub){'Parque Heredia'=>'Confirmar conjunto y su relación con Ternera.','Manga'=>'Revisar los registros de otros barrios y los inactivos.',default=>'Unificar las dos grafías sin repetir aliados.'} ?></div>
<?php endforeach ?>
</div>
<small>Club PPH · Búsqueda por texto del 26/12/2026 · 246 coincidencias. Son fichas para revisión. La cantidad de personas autorizadas sigue pendiente.</small>
<details open><summary>¿Qué hace Mercadeo en los 30 días?</summary>
<ol>
<li><b>Días 1 a 5.</b> Conciliar el listado inicial por ID con Comercial. Separar duplicados, inactivos, bajas y datos compartidos. Habilitar la consulta de puntos y validar el procedimiento de atención.</li>
<li><b>Días 6 a 25.</b> En interacciones permitidas, confirmar cargo, copropiedad, barrio y canal vigente. Ofrecer la revisión de beneficios. Derivar discrepancias al Club. No exigir datos opcionales para entregar la información.</li>
<li><b>Días 26 a 30.</b> Conciliar corregidas, verificadas sin cambio, duplicadas, inactivas y pendientes. Documentar motivo y próxima acción. El aliado sin respuesta queda pendiente de verificación.</li>
</ol>
<p>Ante una negativa, registrar y tramitar la restricción en Comercial. Respetar los permisos y exclusiones antes de cualquier contacto. No convertir una actualización en una autorización de publicidad.</p>
</details>
<a class="btn" href="<?= $h($clubLink.'&focus=review#kpi-club') ?>">Ver metas y cuatro KPI del área</a>
<a href="<?= $h($clubLink.'&focus=portals&portalTab=red#mercado-canales') ?>">Consultar Red de relaciones</a>
<?php else: ?>
<p><b>2027 · Piloto único de 30 días · Empresa</b> · Se evalúa una vez para ambas líneas. Las metas son propuestas del piloto, sin puntos adicionales en Compensación.</p>
<p class="note"><b>Resultado pendiente de la API de Comercial.</b> Falta el registro de revisiones por ficha, tiempo efectivo y validación de aliados únicos. Sin evidencia no se asigna cero ni se califica al funcionario.</p>
<div class="scroll"><table><thead><tr><th>Indicador</th><th>Cálculo del piloto</th><th>Mínimo</th><th>Objetivo</th><th>Superior</th></tr></thead><tbody>
<?php foreach($clubMetrics as [$titleClub,$calcClub,$levelsClub]): ?>
<tr><td><b><?= $h($titleClub) ?></b></td><td class="wrap"><?= $h($calcClub) ?></td><?php foreach($levelsClub as $levelClub): ?><td><?= $h($levelClub) ?></td><?php endforeach ?></tr>
<?php endforeach ?>
</tbody></table></div>
<details><summary>¿Cómo se originan las metas y qué cuenta como revisión?</summary>
<p>Base fija del 26/12/2026 · Parque Heredia 21, Manga 176 y Castillogrande 24. El objetivo de desempeño de 95 % exige 210 revisiones al redondear hacia arriba. El compromiso de cierre son las 221. Con 20 jornadas previstas, 221 ÷ 20 = 11,05. Se propone un ritmo de 12 hasta agotar el listado, sin repetir fichas. Si se termina el listado dentro de las 20 jornadas, se considera cumplido el objetivo de productividad aunque el promedio sea inferior a 12. El nivel superior exige 15 por jornada.</p>
<p>Registrar fecha, responsable, comprobaciones, resultado y siguiente paso. Abrir una ficha o intentar una llamada no basta. Una negativa documentada es válida como gestión si se revisó la ficha. No acredita un canal confirmado. Resolver exige corregir o confirmar el dato o cerrar justificadamente un duplicado o inactivo. Una gestión sin respuesta no equivale a resolución.</p>
<p>El primer ciclo medirá eficiencia para proponer sus umbrales. Las metas de efectividad son provisionales. La confirmación de canal no equivale a permiso publicitario. Las bajas se respetan siempre y la aceptación de publicidad no puntúa.</p>
</details>
<details><summary>Simular los cuatro indicadores sin guardar datos</summary>
<p>Solo cifras agregadas. La simulación no cambia los resultados oficiales.</p>
<form id="pphSim"><div class="blocks">
<?php foreach(['Revisadas','Resueltas','Minutos en resueltas','Activos únicos','Con vínculo y canal confirmados','Jornadas efectivas'] as $iiClub=>$labelClub): ?>
<label><?= $labelClub ?><input type="number" min="0" <?= $iiClub===2?'':'max="'.($iiClub===5?30:$clubBase).'"' ?> step="<?= $iiClub===5?'0.01':'1' ?>" autocomplete="off"></label>
<?php endforeach ?></div><button type="reset">Limpiar simulación</button>
<p role="status">Complete las cifras disponibles. Un guion indica falta de base.</p></form>
<script>
;(()=>{
 const f=document.getElementById('pphSim'),out=f.querySelector('[role=status]'),n=<?= $clubBase ?>;
 function calc(){
 const [a,b,c,d,e,j]=[...f.querySelectorAll('input')].map(i=>i.value===''?null:i.valueAsNumber)
 if(!f.checkValidity()||(a!==null&&b>a)||(d!==null&&e>d)||(b>0&&c===0)||(a>0&&j===0)){out.textContent='Revise los valores. Las resueltas no pueden superar las revisadas ni los confirmados superar los activos. Verifique el tiempo y las jornadas.';return}
 const ratio=(x,y,k=1)=>x===null||!y?'—':(x*k/y).toLocaleString('es-CO',{maximumFractionDigits:2})
 out.textContent='Eficacia (%) · '+ratio(a,n,100)+' | Eficiencia (min/ficha) · '+ratio(c,b)+' | Efectividad (%) · '+ratio(e,d,100)+' | Productividad (fichas/jornada) · '+ratio(a,j)
 }
 f.oninput=calc;f.onreset=()=>queueMicrotask(calc);f.onsubmit=e=>e.preventDefault()
})()
</script></details>
<a href="<?= $h($clubLink.'&focus=demand&trend=1&actions=club#acciones-mercadeo') ?>">Volver a la campaña de actualización</a>
<?php endif ?>
</div>
