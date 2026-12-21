<?php
$esc=static fn($x)=>htmlspecialchars((string)$x,ENT_QUOTES,'UTF-8');
$back='?'.http_build_query(['view'=>'markets','year'=>$year,'month'=>$m,'advisor'=>$id,'operation'=>'arriendo']).'#objetivo-oferta';
$date=static fn($x)=>date('d/m/Y',strtotime($x));
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Consultas por barrio · <?= $year ?></title>
<style>
*{box-sizing:border-box}body{margin:0;background:#eef4f8;color:#153654;font:16px/1.45 system-ui,sans-serif}
main{max-width:1540px;margin:auto;padding:clamp(12px,2vw,32px)}section,header{background:white;border:1px solid #cfdfeb;border-radius:14px;margin-bottom:16px;padding:clamp(12px,2vw,25px)}
h1{font-size:clamp(21px,3vw,30px);margin:14px 0 4px}h2{font-size:18px}a,summary{color:#105f92;cursor:pointer;font-weight:600}
p{margin:10px 0}.stats,label{display:flex;flex-wrap:wrap;gap:12px;align-items:center}.stats b{background:#e2f4ef;color:#085f58;padding:10px 16px;border-radius:8px}
select,button{background:white;color:inherit;font:inherit;padding:8px;border:1px solid #a6c2d8;border-radius:8px}button{cursor:pointer}
.scroll{overflow:auto;max-height:70vh}table{width:100%;border-collapse:collapse;font-size:14px}th,td{text-align:left;padding:12px 9px;border-bottom:1px solid #d8e4ec;vertical-align:top}th{position:sticky;top:0;background:#e8f1f6}small{display:block;color:#466580}td:first-child{min-width:145px}td:last-child{min-width:200px}td strong{color:#007066;font-size:17px}
@media print{body,main{background:white;padding:0}section,header{padding:5px;border:0}.scroll{max-height:none;overflow:visible}button,a,select{display:none}tr{break-inside:avoid}th,td{font-size:10px;padding:4px}th{position:static}}
</style></head><body><main><header>
<a href="<?= $esc($back) ?>">← Demanda y oferta</a>
<h1>Inmuebles más consultados por barrio · Arriendo · <?= $m?$esc(\App\Services\AdvisorReview::MONTHS[$m]).' ':'' ?><?= $year ?></h1>
<form method="get" class="stats">
<input type="hidden" name="view" value="markets"><input type="hidden" name="listingReview" value="1"><input type="hidden" name="advisor" value="<?= $id ?>">
<label>Año <select name="year"><?php foreach($marketYears as $yr):?><option <?= $yr===$year?'selected':'' ?>><?= $yr ?></option><?php endforeach ?></select></label>
<label>Período <select name="month"><?php foreach([0=>'Todo el año']+\App\Services\AdvisorReview::MONTHS as $num=>$title):?><option value="<?= $num ?>" <?= $num===$m?'selected':'' ?>><?= $esc($title) ?></option><?php endforeach ?></select></label>
<button type="submit">Consultar</button></form>
<?php if(!$ranking||isset($ranking['future'])):?>
<p><?= $ranking?'El período seleccionado todavía no tiene resultados.':'No fue posible conciliar todas las páginas de Reportes. Actualiza para volver a consultar.' ?></p></header>
<?php else:?>
<p><?= $date($ranking['from']) ?> al <?= $date($ranking['to']) ?> · Tickets de colocación y cobertura de oferta · Incluye el mes en curso hasta la fecha de corte cuando corresponda.</p>
<div class="stats"><b><?= $ranking['total'] ?> búsquedas únicas</b><b><?= $ranking['linked'] ?> con referencia</b><b><?= count($ranking['rows']) ?> inmuebles</b><b><?= $ranking['zones'] ?> barrios o zonas</b></div>
<p><?= $ranking['total']-$ranking['linked'] ?> búsquedas sin referencia compatible · <?= $ranking['missing'] ?> tareas sin identificador · <?= $ranking['conflicts'] ?> referencias con fichas contradictorias excluidas.</p>
<details><summary>Cómo leer los resultados y las causas</summary>
<p>Cada búsqueda cuenta una vez por anuncio consultado. Si buscó varios inmuebles, aparece en cada uno, pero una sola vez en el total. Se excluyen las simples cotizaciones. Se muestran todos los empates. La proyección mensual usa meses cerrados y asigna una sola referencia por búsqueda.</p>
<p>Los días van desde la publicación hasta la primera baja por arriendo registrada a partir de la primera consulta del período. Una entrega registrada por contrato se indica por separado. Un guion señala que falta una fecha verificable. El canon y las características corresponden a la ficha disponible.</p>
<p>Los motivos comerciales pertenecen al último estado de cada búsqueda. Una entrega puede corresponder a otro inmueble. Los motivos inferidos requieren validación. El historial de publicaciones indica los retiros y cierres del inmueble.</p></details>
</header>
<section><h2>Motivos de búsquedas perdidas con anuncio · Empresa</h2>
<p><?= array_sum($ranking['lost']) ?> búsquedas perdidas de <?= $ranking['linked'] ?> vinculadas. Se cuentan una sola vez aunque consultaran varios inmuebles.</p>
<?php foreach($ranking['lost'] as $cause=>$n):?><div><?= $esc($cause) ?> · <b><?= $n ?></b></div><?php endforeach ?>
</section>
<section>
<div class="stats">
<label>Barrio <select id="zone"><option value="">Todos</option><?php $names=array_unique(array_column($ranking['rows'],'zone'));natcasesort($names);foreach($names as $name):?><option><?= $esc($name) ?></option><?php endforeach ?></select></label>
<label>Mostrar <select id="mode"><option value="lead">Más consultados por barrio</option><option value="all">Todos los inmuebles</option><option value="open">Sin arriendo confirmado</option><option value="won">Con arriendo confirmado</option></select></label>
<button onclick="window.print()">Imprimir / PDF</button></div>
<p id="balance" aria-live="polite"></p>
<div class="scroll"><table><thead><tr><th>Barrio y referencia</th><th>Inmueble</th><th>Canon COP</th><th>Búsquedas</th><th>Resultado al corte</th><th>Días en oferta hasta arriendo</th><th>Seguimiento de las búsquedas</th></tr></thead><tbody>
<?php foreach($ranking['rows'] as $unit):?>
<tr data-zone="<?= $esc($unit['zone']) ?>" data-lead="<?= (int)$unit['lead'] ?>" data-won="<?= (int)(bool)$unit['closed'] ?>">
<td><b><?= $esc($unit['zone']) ?></b><small><?= $esc($unit['ref']) ?></small></td>
<td><?= $esc($unit['type']) ?><small><?= $unit['stratum']?'Estrato o uso '.$esc($unit['stratum']):'Sin estrato' ?>
<?php if(isset($unit['dimensions']['area'])):?> · <?= $esc($unit['dimensions']['area']) ?> m²<?php endif ?>
<?php if(isset($unit['dimensions']['rooms'])):?> · <?= $esc($unit['dimensions']['rooms']) ?> hab.<?php endif ?></small></td>
<td><?= $unit['price']?'$'.number_format($unit['price'],0,',','.'):'—' ?></td>
<td><strong><?= $unit['n'] ?></strong></td>
<td><?= $esc($unit['status']) ?><small><?= $unit['closed']?$date($unit['closed']):'' ?></small></td><td><?= $unit['days']??'—' ?></td>
<td><?php foreach($unit['breakdown'] as $label=>$count):?><div><?= $esc($label) ?> · <?= $count ?></div><?php endforeach ?></td>
</tr><?php endforeach ?></tbody></table></div></section>
<script>
const zone=document.querySelector('#zone'),mode=document.querySelector('#mode'),rows=[...document.querySelectorAll('tbody tr')];
function render(){
 let shown=0,won=0;
 for(const row of rows){
   const d=row.dataset;
   row.hidden=Boolean((zone.value&&zone.value!==d.zone)||(mode.value==='lead'&&d.lead==='0')||(mode.value==='won'&&d.won==='0')||(mode.value==='open'&&d.won==='1'));
   if(!row.hidden){shown++;won+=Number(d.won)}
 }
 document.querySelector('#balance').textContent=shown+' referencias · '+won+' con arriendo o entrega · '+(shown-won)+' sin confirmación. Las causas describen la búsqueda, no prueban por qué un inmueble quedó disponible.';
}
zone.onchange=mode.onchange=render;render();
</script>
<?php endif ?></main></body></html>
