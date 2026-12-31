<style>
#programs16 {margin:12px 0 20px; font-size:.95rem}
#programs16 .row16{display:grid;grid-template-columns:1.45fr 1fr 1fr 1.05fr 1fr;gap:10px;align-items:center;padding:11px;border-bottom:1px solid #d6e4ee}
#programs16 .row16>*{min-width:0;overflow-wrap:anywhere}
#programs16 .row16 small{display:block;color:#44627b;margin-top:4px}
#programs16 .bar16{display:flex;flex-wrap:wrap;align-items:center;gap:10px}
#programs16 .head16{background:#eaf3f7;font-weight:bold}
#programs16 button{border:1px solid #aacadd;background:#f3f8fc;color:#10466c;border-radius:6px;padding:8px;cursor:pointer;font:inherit}
#programs16 button.primary16{background:#006d65;color:white}
#programs16 .edit16{padding:16px;background:#eff7f8;border-left:4px solid #00776e}
#programs16 label{display:block;font-weight:600}
#programs16 input,#programs16 select{display:block;max-width:100%;width:155px;font:inherit;padding:7px;background:white;color:#153b58;border:1px solid #a5c4d4;border-radius:5px;box-sizing:border-box}
#programs16 .wide16{width:100%}
#programs16 .flag16{font-size:.88em;display:inline-block;border-radius:5px;padding:3px 6px;margin-top:4px;background:#edf2f6;color:#43566b}
#programs16 .ok16{background:#d9f4ea;color:#005842}
#programs16 .warn16{background:#fff1cc;color:#734600}
#programs16 .bad16{background:#ffe5df;color:#922e21}
#programs16 .cap16{display:none}
@media(max-width:1050px){#programs16 .row16{grid-template-columns:1fr 1fr}#programs16 .head16{display:none}#programs16 .row16>:first-child{grid-column:1/-1}#programs16 .cap16{display:block;font-weight:bold}}
</style>
<div id="programs16">
<div class="bar16">
<label>Evaluar hasta<select id="period16"><?php foreach(\App\Services\AdvisorReview::MONTHS as $k16=>$name16): if($k16<1||$k16>12)continue; ?><option value="<?= (int)$k16 ?>" <?= $k16===($m?:max(1,$cut))?'selected':'' ?>><?= $h($name16) ?> <?= (int)$year ?></option><?php endforeach ?></select></label>
<button type="button" id="refresh16">Actualizar ejecución</button>
<span role="status" id="notice16"></span>
</div>
<p class="muted">Cada fila compara ejecución y meta. Verde desde 100 % de cumplimiento, amarillo desde <?= (int)\App\Services\Goals18::lights($pilotBoard??[],$year,$line)['amber'] ?> % y rojo por debajo. Gris indica una base sin evaluar. El asterisco identifica una referencia sin confirmar para el mes.</p>
<?php require __DIR__.'/canales454.php'; ?>
<div id="net162" hidden>
<nav class="goal-nav" id="tabs162" aria-label="Redes y aliados" style="margin-top:12px"></nav>
<div id="info162" aria-live="polite"></div>
<details><summary>Cómo interpretarlo y qué verificar</summary>
<p>Mercadeo digital responde por el contenido y el origen registrado. Comercial confirma las visitas y cierres. Un contacto cuenta una vez por año y operación en su primera red comprobada. En el resumen mensual registre solo contactos nuevos de ese año. Una búsqueda puede repetirse.</p>
<p>Las metas de cantidad se distribuyen por avance del año y redondeo acumulado. Un mes sin cuota no se penaliza. El consolidado distribuye el total anual y puede diferir por redondeo. La conversión divide búsquedas con negocio entre búsquedas. La calidad mide la proporción con primer medio identificado. Solo se califican meses cerrados. Los períodos sin evidencia quedan en gris.</p>
<p>Para automatizar contactos y reuniones se requiere el identificador de persona, campaña y pieza en Comercial. Para alcance, seguidores, interacción y publicaciones se necesitan los informes de cada red. Inversión, ingresos y rentabilidad requieren conciliar gastos y recaudos por campaña. No atribuya esas cifras a partir de clics.</p>
</details>
</div>
<div id="list16"></div>
<details><summary>Cómo interpretar las metas y el acumulado</summary>
<p>El acumulado llega hasta el mes elegido. «En curso» señala un mes abierto y «Por iniciar» un período futuro. Se suman cantidades y pesos. En porcentajes se dividen los casos cumplidos entre los evaluados y se ponderan las metas por la base de cada mes. Una base cero confirmada no aporta peso. Un mes sin dato impide calificar el acumulado.</p>
<p>Las referencias de inventario y comunicación siguen 3.1.3 y 3.1.5. Redes distribuye la meta anual de contactos de 4.5.4 entre doce meses. Las demás referencias son orientativas. Gerencia puede fijar una meta específica por mes y operación. El cambio no modifica las metas de origen ni Compensación.</p>
<p>Se consultan las alertas, el inventario, la calidad de las búsquedas, los recaudos y los cierres. Cuando hay evidencia automática, tiene prioridad sobre la carga con soporte. Los demás resultados requieren soporte mensual. Los grupos inferiores conservan el período del encabezado. Las fichas mixtas pueden estar en ambas líneas. No sume los dos resultados como clientes únicos.</p>
</details>
</div>
<script>
(()=>{
const programs=<?= json_encode(\App\Services\Programs16::LIST,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) ?>,
 year=<?= (int)$year ?>,cut=<?= (int)$cut ?>,line=<?= json_encode($line) ?>,allowed=<?= json_encode(!empty($mayUpdate)&&empty($personalLine)) ?>;
const light162=<?= (int)\App\Services\Goals18::lights($pilotBoard??[],$year,$line)['amber'] ?>/100;
const plan162=<?= json_encode($year>=2027?($plan454[$line]??null):null,JSON_HEX_TAG) ?>,guide162=<?= json_encode($channels454,JSON_HEX_TAG) ?>;
<?php readfile(__DIR__.'/resultados_core.js'); readfile(__DIR__.'/programas16.js'); readfile(__DIR__.'/redes162.js'); ?>
})()
</script>