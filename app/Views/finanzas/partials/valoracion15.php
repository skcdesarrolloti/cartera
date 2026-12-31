<?php
$months15=explode(' ','Mes Enero Febrero Marzo Abril Mayo Junio Julio Agosto Septiembre Octubre Noviembre Diciembre');
$rows15=[];
for($i15=1;$i15<=12;$i15++){
    $rows15[$i15]=\App\Services\PromotionScore::build($promotionData??[],$year,$i15,$cut,$growth['monthlyGoals']??[])['rows'];
}
?>
<nav class="goal-nav" aria-label="Valoración de Mercadeo">
<a data-sub15 href="#resultado15">1.5.1 Mes y acumulado</a>
<a data-sub15 href="#constancia15">1.5.2 Constancia mensual</a>
<a data-sub15 href="#efectividad15">1.5.3 Calidad y conversión</a>
<?php if(\App\Services\PromotionScore::demandPilot($year)): ?><a data-sub15 href="#kpi-piloto">1.5.4 Piloto de demanda</a><?php endif ?>
</nav>
<div id="periodo15">
<label>Evaluar hasta <select id="month15"><?php for($i15=1;$i15<=12;$i15++): ?><option value="<?= $i15 ?>" <?= $i15===($m?:($cut?:1))?'selected':'' ?>><?= $months15[$i15] ?> <?= $year ?></option><?php endfor ?></select></label>
<span id="state15" role="status"></span> <button type="button" id="retry15" hidden>Reintentar</button>
</div>
<div data-panel15 id="resultado15" hidden>
<h3>¿Qué cumplimos y dónde intervenir?</h3>
<p>Promoción controla avisos y tickets de ambas líneas. Mercadeo debe demostrar qué propietarios y publicaciones originó. Las tareas y el valor colocado son resultados compartidos de Arriendos. La simulación no modifica Compensación.</p>
<div id="score15"></div>
<p class="muted">Sumamos cantidades y pesos colombianos desde enero. Para porcentajes dividimos la suma de casos cumplidos entre los evaluados en los cierres mensuales del equipo actual. Un caso puede aparecer en varios cierres. Se aplican los umbrales vigentes. Cada indicador aporta su peso × cumplimiento, hasta el máximo de su peso. Una base incompleta queda sin puntuar y su peso no se redistribuye.</p>
</div>
<div data-panel15 id="constancia15" hidden>
<h3>¿El cumplimiento se sostiene mes a mes?</h3>
<p>Compare los puntos con el peso evaluable en cada período. La constancia cuenta los meses en que se alcanzó la meta entre los meses evaluables hasta el mes elegido.</p>
<div id="track15"></div></div>
<div data-panel15 id="efectividad15" hidden>
<h3>¿Qué proporción de oportunidades de propietarios llega a la oferta?</h3>
<label>Operación <select id="line15"><option value="arriendo">Arriendos</option><option value="venta">Ventas</option></select></label>
<p>Seguimos las oportunidades creadas en cada mes, incluidos sus avances posteriores. Las recientes han tenido menos tiempo para convertirse. Los datos incluyen todos los canales de la empresa y no suman puntos a Mercadeo.</p>
<div id="quality15"></div>
<h4>Variables propuestas para la siguiente revisión</h4>
<p>Medir cobertura por barrio (1.4) sumando captaciones hasta el tope de cada meta y dividiendo por la meta total. Medir referidos efectivos (5.3.1) como referidos que generan captación sobre referidos válidos. Medir costo por captación cotizable (1.3) dividiendo gasto conciliado entre captaciones aptas atribuibles al canal. Validar fuentes y metas antes de asignar peso.</p>
</div>
<script>
(()=>{
const amber15=<?= (int)\App\Services\Goals18::lights($pilotBoard??[],$year,$line??'arriendo')['amber'] ?>;
const rows=<?= json_encode($rows15,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>,
months=<?= json_encode($months15) ?>,year=<?= (int)$year ?>,cut=<?= (int)$cut ?>,allowed=<?= json_encode(!empty($mayUpdate)&&empty($personalLine)) ?>;
<?php readfile(__DIR__.'/valoracion15.js'); ?>
})();
</script>
