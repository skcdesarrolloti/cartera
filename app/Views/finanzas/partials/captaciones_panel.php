<?php
(static function($companyOrigins,$base,$h,$yr,$period,$person,$groups){
$today=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
$partial=$period&&$today->format('Y-n')==="$yr-$period";
$last=$partial?$period:\App\Services\StrategicObjectivesService::closedMonth($yr,$today);
?>
<div class="origin-board" data-service="<?= $h($base.\App\Controllers\AdvisorReviewController::PATH) ?>" data-owner="<?= (int)$person ?>">
<style>
.origin-board{padding:12px 0;min-width:0}.origin-board h3{margin:20px 0 9px}.origin-board .scroll{max-height:390px;overflow:auto}
.origin-board table{width:100%;font-size:14px}.origin-board thead th{position:sticky;top:0;background:#e8f1f7;z-index:1}
.origin-board .origin-total td,.origin-board .origin-total th{font-weight:bold;background:#def2ee}
.origin-board [data-person]{border:none;padding:2px;background:none;text-decoration:underline;color:#145d92;text-align:left;cursor:pointer}
.origin-board meter{width:65px;vertical-align:middle}.origin-board [hidden]{display:none!important}
.origin-filters,.origin-metrics{display:flex;flex-wrap:wrap;align-items:end;gap:12px;margin:12px 0}
.origin-filters select{display:block;min-width:115px}.origin-metrics{align-items:stretch}
.origin-metrics>div{flex:1 1 155px;border-radius:10px;background:#e9f6f3;padding:14px}
.origin-metrics strong,.origin-metrics span{display:block}.origin-metrics strong{font-size:22px;color:#00665d}
.origin-board .warn{background:#fff3cf;color:#704400;padding:10px;border-radius:7px}
</style>
<h2><?= $companyOrigins?'Origen y efectividad de las captaciones':'Mis captaciones por canal' ?></h2>
<div class="origin-filters">
<label>Año histórico<select data-year><?php foreach(range((int)$today->format('Y')+1,2023) as $y): ?><option value="<?= $y ?>" <?= $y===$yr?'selected':'' ?>><?= $y ?></option><?php endforeach ?></select></label>
<label>Período del cuadro<select data-period><?php foreach([0=>'Todo el año']+\App\Services\AdvisorReview::MONTHS as $i=>$nameMonth):?><option value="<?= $i ?>" <?= $i===$period?'selected':'' ?>><?= $nameMonth ?></option><?php endforeach ?></select></label>
<label>Modalidad<select data-mode><option value="">Todas</option><option value="rent">Solo arriendo</option><option value="sale">Solo venta</option><option value="mixed">Mixtos</option></select></label>
<button type="button" data-run>Consultar</button>
<?php if($companyOrigins): ?><button type="button" data-company hidden>Volver al consolidado</button><?php endif ?>
</div>
<?php if($companyOrigins): ?><small>Selecciona el nombre de un consultor para ver sus canales. Los dos desgloses corresponden a las mismas captaciones.</small><?php endif ?>
<div data-output aria-live="polite"><?php if($companyOrigins):require __DIR__.'/captaciones_tabla.php';endif ?></div>
<p class="warn"><b>Pendiente de API</b> · Conversión por contrato confirmado, días hasta el cierre y canon o precio final promedio<?= $companyOrigins?', gasto atribuible y costo por negocio':'' ?>.</p>
<details><summary>Cómo interpretar el cuadro</summary>
<p>Fuente · Reportes, captaciones nuevas. Se comparan los mismos meses de publicación. Todo el año incluye meses cerrados. El mes actual usa un corte parcial. Los mixtos aparecen una sola vez, en su propia sección. Una ficha puede cambiar de estado tras el corte.</p>
<p>El estado actual es una señal de resultado. Para medir efectividad a 30 y 60 días faltan la relación verificable entre captación, inmueble y contrato único, las fechas y el valor del cierre. El guion indica que no hay base para calcular la tasa.</p>
<?php if($companyOrigins):?><p>Para atribuir costos también se necesita el identificador de campaña, el gasto conciliado del canal y la regla para asignar cada contrato a un solo origen.</p><?php endif ?></details>
<script>
(()=>{
const board=document.currentScript.parentElement,find=s=>board.querySelector(s),output=find('[data-output]');
const company=find('[data-company]'),mode=find('[data-mode]');
let person=board.dataset.owner,seq=0;
function filter(){
 for(const part of output.querySelectorAll('[data-operation]'))part.hidden=!!mode.value&&part.dataset.operation!==mode.value;
}
async function consult(){
 const request=++seq;
 const query=new URLSearchParams({view:'origins',year:find('[data-year]').value,month:find('[data-period]').value,advisor:person});
 output.textContent='Consultando captaciones…';
 if(company)company.hidden=person==='0';
 try{
   const res=await (window.marketFetch || fetch)(board.dataset.service+'?'+query,{cache:'no-store'});
   if(!res.ok||res.redirected)throw new Error();
   const doc=new DOMParser().parseFromString(await res.text(),'text/html');
   const result=doc.querySelector('[data-origin-result]');
   if(!result)throw new Error();
   if(request===seq){output.replaceChildren(result);filter();}
 }catch{if(request===seq)output.textContent='Pendiente de consulta. Actualiza la sesión o vuelve a consultar.';}
}
find('[data-run]').onclick=consult;
find('[data-year]').onchange=find('[data-period]').onchange=consult;
mode.onchange=filter;
if(company)board.addEventListener('click',e=>{
 const btn=e.target.closest('[data-person],[data-company]');
 if(!btn)return;
 if(btn.dataset.person)mode.value=btn.closest('[data-operation]').dataset.operation;
 else mode.value='';
 person=btn.dataset.person||'0';consult();board.scrollIntoView({block:'start'});
});
else consult();
})();
</script>
</div>
<?php })($originCompany,$base,$h,$year,$originMonth,$originCompany?0:$id,$originCompany?($marketData['origins']??[]):[]); ?>
