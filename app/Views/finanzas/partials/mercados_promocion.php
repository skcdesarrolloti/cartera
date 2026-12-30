<?php
use App\Services\PromotionWatch as Watch;
use App\Repositories\PromotionBoard as Board;
$esc=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$waiting=$boardData['waiting']??[];
$cases=array_merge($boardData['cases'],$waiting);
uasort($cases,static fn($a,$b)=>[isset($a['handled']),isset($a['inactive']),-$a['item']['priority'],($a['due']??'')]<=>[isset($b['handled']),isset($b['inactive']),-$b['item']['priority'],($b['due']??'')]);
?>
<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Promoción y propietarios · SKC</title>
<style>
*{box-sizing:border-box}body{background:#eef4f8;color:#153858;font:16px/1.45 system-ui;margin:0 auto;padding:24px;max-width:1100px}
a{color:#135e96}section,details{background:white;border:1px solid #cddfeb;border-radius:12px;padding:16px;margin:12px 0}
summary{cursor:pointer;font-weight:650}h1{font-size:1.55rem}h2{font-size:1.15rem;color:#00695f}
button,input,select,textarea,.btn{font:inherit;padding:9px;border:1px solid #abbfcc;border-radius:6px;max-width:100%}
button,.btn{background:#126197;color:white;cursor:pointer;text-decoration:none;display:inline-block}textarea{width:100%}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(215px,1fr));gap:12px}.grid input{display:block;width:100%}
strong{color:#00695f}.notice{background:#fff2cf;padding:12px}small{display:block}nav{display:flex;flex-wrap:wrap;gap:16px}
</style>
<nav><a href="<?= $esc($back) ?>&amp;focus=demand&amp;trend=1#acciones-mercadeo">← Acciones de Mercadeo</a>
<a href="<?= $esc($back) ?>&amp;focus=relaciones&amp;rel=8#relacionamiento">Informes a propietarios · PDF</a>
<a href="<?= $esc($back) ?>&amp;focus=review#revision-mercadeo">Resultados y valoración</a>
<a href="https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php?tab=inmuebles&amp;property_subtab=publicos">Inmuebles en el Dashboard</a> <a href="https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php?tab=inmuebles&amp;property_subtab=avisos_propietario">Avisos a propietarios · aprobación y respuestas</a></nav>
<section><strong>INTELIGENCIA DE MERCADOS · ACCIONES DE MERCADEO</strong>
<h1>Revisión diaria de promoción y contacto con propietarios</h1>
<?php if($error):?><p class="notice" role="alert"><?= $esc($error) ?></p><?php elseif($r->query('saved')):?><p role="status">Registro guardado.</p><?php endif ?>
<?php if(!$live):?><p class="notice">El seguimiento inicia el 1 de enero de 2027. La simulación usa el inventario actual del <?= $esc($today) ?> y queda fuera de los KPI.</p><?php endif ?>
<?php if(!$live): ?><a class="btn" href="<?= $esc($self) ?>&amp;preview=1">Simular con el inventario de hoy</a><?php endif ?>
<p>Primero verifica el vencimiento en el Dashboard. Revisa el borrador, gestiona la aprobación y el contacto desde Comercial y registra el soporte. Solo el Dashboard confirma la disponibilidad para cotizar. Esta página no envía mensajes ni modifica anuncios.</p>
<details><summary>Parámetros de las alertas · ¿Cómo se calculan?</summary>
<p>Se cuenta una búsqueda por referencia y operación dentro de la publicación actual. Un mixto genera una sola ficha. El tiempo en vitrina parte de la publicación vigente. Si falta el vencimiento oficial, se estima sumando la vigencia a la última validación.</p>
<p>Una consulta sin vínculo no se puede asignar. Revisa el expediente antes de concluir que faltó interés, estudio, oferta o cierre. Los destacados por sí solos no prueban publicación.</p>
<form method="post" action="<?= $esc($self) ?>"><input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
<div class="grid"><?php foreach(Watch::RULES as $key=>[$text]):?>
<label><?= $esc($text) ?><input type="number" name="rules[<?= $key ?>]" min="1" max="<?= $key==='period'?180:730 ?>" value="<?= $boardData['rules'][$key] ?>" required disabled></label>
<?php endforeach ?></div>
<p><a href="?view=markets&amp;focus=review&amp;panel16=1&amp;config18=1&amp;year=<?= max(2027,(int)$year) ?>&amp;line=<?= $esc($line) ?>&amp;block18=alerts#config18">Configurar alertas en 1.8 Configuración de metas</a></p></form></details></section>
<?php if($boardData['day']):
$s=$boardData['stats'];?>
<h2><?= $preview?'Simulación':'Corte' ?> · <?= $esc($boardData['day']) ?> · Todas las modalidades</h2>
<p><?= $s['official'] ?> fechas oficiales · <?= $s['estimated'] ?> estimadas · <?= $s['missing'] ?> pendientes de fecha · <?= $s['unlinked'] ?> tareas sin vínculo utilizable. <?= $s['duplicates']??0 ?> filas repetidas · <?= count($s['conflicts']??[]) ?> referencias apartadas por discrepancias.</p>
<p><strong><?= count($boardData['current']??[]) ?> fichas operativas · <?= count($waiting) ?> señales por identificar</strong></p>
<?php if($waiting):?><p class="notice">Falta el código del Dashboard en las señales por identificar. Son diagnósticos internos, fuera de los KPI. Para comprobar los vencimientos consulta Actualizaciones del equipo en el Dashboard.</p><?php endif ?>
<select id="state" aria-label="Estado"><option value="open">Por gestionar</option><option value="wait" <?= empty($boardData['current'])&&$waiting?'selected':'' ?>>Por identificar · API</option><option value="done">Con gestión</option><option value="old">Fuera del corte actual</option></select>
<select id="mode" aria-label="Modalidad"><option value="">Todas</option><option value="arriendo">Arriendo</option><option value="venta">Venta</option><option value="mixta">Mixta</option></select>
<input id="search" placeholder="Referencia, barrio o alerta" aria-label="Buscar ficha"> <strong id="total"></strong>
<?php foreach($cases as $key=>$c):$i=$c['item'];?>
<details class="case" hidden data-mode="<?= $esc($i['mode']) ?>" data-state="<?= !empty($i['pending'])?'wait':(isset($c['inactive'])?'old':(isset($c['handled'])?'done':'open')) ?>">
<summary><?= $esc($i['code'].' · '.$i['name'].' · '.reset($i['actions'])) ?> <?= count($i['actions'])>1?' (+'.(count($i['actions'])-1).')':'' ?></summary>
<small><?= $esc($i['dueText'].(isset($c['due'])?' · Gestión hasta '.$c['due']:' · Falta código operativo').' · Última señal '.$c['seen']) ?></small>
<ul><?php foreach($i['actions'] as $act):?><li><?= $esc($act) ?></li><?php endforeach ?></ul>
<p><?= $esc($i['since'].' a '.$i['until'].' · '.implode(' · ',array_merge($i['counts'],[$i['portalText']],$i['signals']))) ?></p>
<?php if($i['draft']&&!isset($c['inactive'])):?><h2>Borrador para validar con el propietario</h2>
<small>Los interesados, toques, cotizaciones, visitas, estudios, ofertas y retoques omitidos están pendientes de confirmación. Verifica la ficha antes de compartirla.</small>
<textarea readonly rows="8" aria-label="Borrador para el propietario"><?= $esc($i['draft']) ?></textarea><?php endif ?>
<?php foreach($c['history'] as $log):?><p><?= $esc($log['day'].' · '.$log['status'].' · '.$log['proof']) ?></p><?php endforeach ?>
<?php if($live&&empty($i['pending'])&&!isset($c['inactive'])):?><form method="post" action="<?= $esc($self) ?>">
<input type="hidden" name="csrf" value="<?= $esc($csrf) ?>"><input type="hidden" name="key" value="<?= $esc($key) ?>"><input type="hidden" name="version" value="<?= $c['version'] ?>">
<select name="status" aria-label="Resultado"><?php foreach(Board::STATES as $status):?><option><?= $esc($status) ?></option><?php endforeach ?></select>
<?php $pending322=array_filter($c['checks322']??[],static fn($v)=>empty($v['done']));if($pending322): ?>
<p><label><input type="checkbox" required name="confirm322" value="1"> Confirmo que revisé cada control pendiente del 3.2.2 y registro el soporte y el próximo paso.</label></p>
<?php foreach($pending322 as $k=>$check): ?><div><?= $esc(Watch::PREVENTION[$k][0].' · hasta '.$check['due']) ?></div><?php endforeach;endif ?>
<input name="proof" size="48" placeholder="Resultado y soporte sin datos personales" aria-label="Evidencia" minlength="5" maxlength="400" required> <button>Registrar gestión</button></form><?php endif ?>
</details>
<?php endforeach ?>
<button id="more">Mostrar más</button>
<script>
const [state,mode,query,total,more]=['state','mode','search','total','more'].map(id=>document.getElementById(id))
let limit=15
function show(){
 let n=0
 for(const d of document.querySelectorAll('.case')){
 const ok=d.dataset.state===state.value&&(!mode.value||mode.value===d.dataset.mode)&&d.innerTextFallback.includes(query.value.trim().toLowerCase())
 d.hidden=!ok||++n>limit
 }
 total.textContent=n+' fichas'
 more.hidden=n<=limit
}
for(const d of document.querySelectorAll('.case'))d.innerTextFallback=d.textContent.toLowerCase()
for(const field of [state,mode,query])field.oninput=()=>{limit=15;show()}
more.onclick=()=>{limit+=15;show()}
show()
</script>
<?php endif ?></html>
