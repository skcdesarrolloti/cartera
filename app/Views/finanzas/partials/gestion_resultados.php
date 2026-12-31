<?php if(empty($mayUpdate)||!empty($personalLine))return; ?>
<style>
#gestion-resultados{margin:10px 0 16px;padding:12px;background:#f2f8fa;border-radius:9px;border-left:4px solid #08776c;color:#163c55}
#gestion-resultados .gr-head{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
#gestion-resultados .gr-head strong{margin-right:auto}
#gestion-resultados small{display:block;margin:4px 0}
#gestion-resultados textarea{width:100%;box-sizing:border-box}
#gestion-resultados .gr-item{display:grid;grid-template-columns:1fr 1fr 1fr 1.35fr;gap:12px;padding:9px 0;border-top:1px solid #d6e4ee;align-items:center}
.gr-pill{display:inline-block;padding:3px 8px;border-radius:6px;background:#e6edf3;color:#344f64;font-size:.9em}
.gr-pill.bad16,.market-goals .growth-state.bad{background:#ffe4e1;color:#982417}
.gr-pill.warn16{background:#ffefc7;color:#794500}
.gr-pill.ok16{background:#d6f5eb;color:#075646}
@media(max-width:850px){#gestion-resultados .gr-item{grid-template-columns:1fr 1fr}}
</style>
<div hidden role="region" id="gestion-resultados" aria-label="Seguimiento gerencial">
<div class="gr-head"><strong>Gestión del período</strong><label>Línea de seguimiento
<select data-gr-line><option value="arriendo">Arriendos</option><option value="venta">Ventas</option></select></label>
<button type="button" class="btn" data-gr-add>Preparar acción</button></div>
<small data-gr-info></small><div data-gr-out aria-live="polite"></div>
<form hidden method="post">
<input type="hidden" name="csrf" value="<?= $h($csrf??'') ?>">
<input type="hidden" name="marketTask[review]" value="1">
<input type="hidden" name="marketTask[origin]">
<label>Acción, brecha que se busca corregir y evidencia esperada
<textarea rows="3" required maxlength="440" name="marketTask[action]"></textarea></label>
<div class="board-form">
<label>Responsable<input name="marketTask[owner]" required maxlength="100"></label>
<label>Vencimiento<input type="date" name="marketTask[due]" required min="<?= (int)min($marketYears) ?>-01-01" max="<?= (int)max($marketYears) ?>-12-31"></label>
<?php if(!empty($manager)&&!empty($csrf)): ?>
<button>Registrar en Acciones de Mercadeo</button>
<?php else: ?>
<button type="button" data-gr-copy>Descargar propuesta para Supervisión</button>
<?php endif ?>
<button type="button" data-gr-close>Cancelar</button></div><small data-gr-context></small>
</form>
</div>
<script>
(()=>{
const programs=<?= json_encode(\App\Services\Programs16::LIST,JSON_HEX_TAG) ?>,year=<?= (int)$year ?>,cut=<?= (int)($cut??\App\Services\StrategicObjectivesService::closedMonth($year)) ?>,selected=<?= (int)$m ?>,initial=<?= json_encode($line??'arriendo') ?>;
function series1(line){
 let d,external={}
 <?php readfile(__DIR__.'/resultados_core.js'); ?>
 return {point,roll16,distance1,sources,load:async()=>d=await request({programs16:1})}
}
<?php readfile(__DIR__.'/gestion_resultados.js'); ?>
})()
</script>
