<?php
$targets=$insight['targets']??[];
$reference=$insight['reference']??0;
$cop=static fn($v)=>'$'.number_format($v,0,',','.');
$bandLabel=static fn($a,$b)=>$a===null?'Pendiente':($b===null?'Desde '.$cop($a):($a?$cop($a).' a ':'').'menos de '.$cop($b));
$forecastParams=$insight['options']??$projectionOptions??\App\Services\OfferProjection::options();
$budget=$marketData['offer']['goals']??[];
$planFor=static function(int $k)use($budget,$m){
    if($m)return $budget[$m][$k]??null;
    $values=array_column($budget,$k);
    return count($values)===12?array_sum($values):null;
};
$planQty=$planFor(5);
$historyYear=$insight['baseYear']??$year;
$priorities=\App\Services\CompetitionNeeds::priorities($insight);
$keyFor=[\App\Services\CompetitionNeeds::class,'key'];
$groups=[];
foreach($targets as $row)$groups[$row['op']][\App\Services\DistrictCoverage::key($row['zone'])][]=$row;
?>
<script type="application/json" id="needsData41"><?= json_encode(\App\Services\CompetitionNeeds::report($insight,$year,$m),JSON_HEX_TAG) ?></script>
<section id="objetivo-oferta">
<style>
#objetivo-oferta .projection-fields{display:flex;gap:12px;align-items:end;flex-wrap:wrap;margin:14px 0}
#objetivo-oferta .projection-fields label{display:grid;gap:5px;min-width:140px;flex:1}
#objetivo-oferta input{border:1px solid #aec7db;padding:10px;border-radius:7px;min-width:0;width:100%}
#objetivo-oferta .zone-summary{cursor:pointer;display:flex;gap:12px;align-items:center;flex-wrap:wrap;padding:12px;background:#edf5fa;border-radius:8px;margin:8px 0}
#objetivo-oferta .zone-summary strong{margin-right:auto}
#objetivo-oferta .zone-summary::-webkit-details-marker{display:none}
#objetivo-oferta .zone-summary:before{content:'▸'}
#objetivo-oferta details[open]>.zone-summary:before{content:'▾'}
#objetivo-oferta [hidden]{display:none!important}
#objetivo-oferta .projection-scroll{overflow:auto}
#objetivo-oferta small{display:block;white-space:normal;min-width:155px}
#objetivo-oferta .metric-help{border:1px solid #588193;background:white;color:#125575;padding:0;border-radius:50%;width:22px;height:22px;min-height:0;line-height:20px;margin-left:5px;cursor:pointer}
#objetivo-oferta .metric-help[aria-expanded=true]{background:#145781;color:white}
#objetivo-oferta .explanation{border-left:3px solid #008578;background:#f1f8f7;padding:12px}
#objetivo-oferta .zone-summary .types{flex-basis:100%;font-weight:400;color:#275471}
#objetivo-oferta .ref-list{margin:10px 0}
#objetivo-oferta .ref-list td{text-align:left;white-space:nowrap}
#objetivo-oferta .ref-list summary{color:#065878;cursor:pointer}
#objetivo-oferta .metric-grid{grid-template-columns:repeat(auto-fit,minmax(170px,1fr))}
#objetivo-oferta .plan-table{width:100%;margin:8px 0 14px}
#objetivo-oferta .plan-table td,#objetivo-oferta .plan-table th{text-align:left;padding:10px 14px}
#objetivo-oferta .plan-table tfoot,#objetivo-oferta .priority-count{background:#ddf5ed;color:#07594f;font-weight:700}
#objetivo-oferta .plan-table summary,#objetivo-oferta summary{cursor:pointer}
#objetivo-oferta .plan-table button{padding:4px 8px;min-height:30px;background:#edf5fa;color:#155882;border:1px solid #bad3e2}
#objetivo-oferta h3{margin:18px 0 8px}
#objetivo-oferta .projection-scroll{max-width:100%}
</style>
<h2 class="market-period"><span class="market-heading-only">3.2 Necesidades de captación</span>¿Cuántos inmuebles captar? <span id="forecast-line"></span> · <?= $m?$h($months[$m]):'Todo el año' ?> <?= (int)$year ?></h2>
<?php if($reference):?>
<p>Histórico de <?= $m?$h($months[$m]):'enero a '.mb_strtolower($months[$reference]) ?> de <?= $insight['baseYear'] ?> · Oferta al <?= $h($insight['current']['date']??'corte pendiente') ?>.</p>
<?php endif ?>
<?php require __DIR__.'/captacion32.php'; ?>
<div class="nav32 subnav32" data-page32="7" hidden><button type="button" data-view32="net">Necesidad neta</button><button type="button" data-view32="weekly">Informe semanal de captación</button></div>
<div data-sub32="net" hidden>
<p data-source="venta">La cuota de captaciones de venta queda sujeta al presupuesto aprobado. Aquí se estima únicamente el faltante del corte.</p>
<p data-source="arriendo"><strong>Presupuesto de Arrendamientos · <?= $m?$h($months[$m]):'Año' ?> <?= (int)$year ?></strong> &nbsp; <?= $planFor(9)??'Pendiente' ?> negocios · <?= $planQty??'Pendiente' ?> captaciones · <?= $planFor(3)??'Pendiente' ?> precaptaciones</p>
<?php if(!empty($insight['mix']['groups'])):?>
<div data-source="arriendo">
<details><summary>Distribución sugerida de las <?= $planQty ?> captaciones · Empresa</summary>
<p>Abre cada tipo para ver barrios, estratos y cánones. La prioridad inmediata ya está incluida en la propuesta.</p>
<div class="projection-scroll"><table class="plan-table" id="monthly-mix">
<thead><tr><th>Tipo de inmueble</th><th>Captaciones sugeridas</th><th>Participación</th><th>Prioridad inmediata</th></tr></thead>
<tbody>
<?php $firstTotal=0;foreach($insight['mix']['groups'] as $typeName=>$profiles):
$qty=array_sum(array_column($profiles,'qty'));$first=array_sum(array_column($profiles,'first'));$firstTotal+=$first;
usort($profiles,static fn($a,$b)=>$b['first']<=>$a['first']?:$b['qty']<=>$a['qty']?:strcmp($a['zone'],$b['zone']));?>
<tr><td><details><summary><strong><?= $h($typeName) ?></strong> · Ver barrios</summary>
<table class="plan-table"><thead><tr><th>Barrio</th><th>Estrato o uso</th><th>Canon mensual COP</th><th>Arrendados</th><th>Disponibles</th><th>Captar</th></tr></thead>
<tbody><?php foreach($profiles as $p):?>
<tr><td><?= $h($p['zone']) ?><?= $p['first']?' · Prioridad ('.$p['first'].')':'' ?></td><td><?= $h($p['stratum']) ?></td>
<td><?= $h($bandLabel($p['low'],$p['high'])) ?></td><td><?= $p['leased'] ?></td><td><?= $p['stock'] ?></td><td class="priority-count"><?= $p['qty'] ?></td></tr>
<?php endforeach ?></tbody></table></details></td>
<td class="priority-count"><?= $qty ?></td><td><?= number_format(100*$qty/$planQty,1,',','.') ?> %</td><td><?= $first ?></td></tr>
<?php endforeach ?></tbody><tfoot><tr><td>Total del mes</td><td><?= $planQty ?></td><td>100 %</td><td><?= $firstTotal ?></td></tr></tfoot></table></div>
<p>Prioridad inmediata · <?= $firstTotal ?> de <?= $planQty ?>. Saldo distribuido por el histórico · <?= $planQty-$firstTotal ?>. Valida estas últimas con Comercial antes de contactar propietarios.</p>
<details><summary>¿Cómo se distribuyó la meta?</summary>
<p>Usamos <?= $insight['mix']['total'] ?> referencias distintas arrendadas con perfil completo entre enero y <?= $h($months[$reference]) ?> de <?= $historyYear ?>. Cada perfil pesa según sus arriendos divididos entre uno más sus disponibles y sus prioridades ya asignadas. Repartimos por tipo y después por perfil, redondeando los mayores residuos. Los empates exactos se ordenan por nombre. Los precios corresponden a las fichas.</p>
<p>Es una propuesta para distribuir el presupuesto completo. Los filtros de perfil solo afectan el diagnóstico de demanda del período comparable. Confirma los perfiles con pocas observaciones y revisa las solicitudes abiertas antes de actuar.</p></details></details></div>
<?php elseif($m && $historyYear!==$year && $planQty):?><p data-source="arriendo" class="warn">Distribución pendiente. Falta conciliar los arriendos históricos, el mapa o las búsquedas.</p><?php endif ?>
</div>
<div data-page32="1" hidden>
<details <?= !empty($projectionWarning)?'open':'' ?>><summary>Fuentes, búsquedas y parámetros de proyección</summary>
<div data-source="arriendo">
<p><a class="btn" href="<?= $h('?'.http_build_query(['view'=>'markets','year'=>$historyYear,'month'=>$m,'advisor'=>$selectedAdvisor,'listingReview'=>1])) ?>">Inmuebles más consultados por barrio · <?= (int)$historyYear ?></a></p>
<p><strong>Fuente · Tickets de colocación de arriendo y cobertura de oferta</strong></p>
<?php $stats=$insight['searchStats']??null;if($stats):?>
<details><summary><?= $stats['unique'] ?> búsquedas únicas en la empresa · <?= $stats['linked'] ?> con anuncio identificado · <?= $stats['unlinked'] ?> sin asignar</summary>
<p>El período incluye <?= $stats['tasks'] ?> tareas y <?= $stats['unknown'] ?> sin identificador de búsqueda. Cada búsqueda se asigna una sola vez al primer anuncio consultado. Si hay empate o falta referencia, queda sin asignar. Estos totales corresponden a toda la empresa antes de aplicar los filtros.</p></details>
<?php else:?><p class="warn">Cruce de búsquedas pendiente. Proyección de arriendos pendiente para evitar duplicar solicitudes.</p><?php endif ?>
</div>
<p data-source="venta" hidden><strong>Fuente · Cobertura de oferta de venta.</strong> Las consultas son tareas del anuncio. Un cliente puede generar varias.</p>
<?php if(!empty($projectionWarning)):?><p class="warn"><?= $h($projectionWarning) ?></p><?php endif ?>
<details <?= !empty($projectionWarning)?'open':'' ?>><summary>Parámetros de proyección<?= $forecastParams!==\App\Services\OfferProjection::options()?' · personalizados':'' ?></summary>
<form method="get" action="#objetivo-oferta" id="forecast-settings">
<?php foreach(['view'=>'markets','year'=>$year,'month'=>$m,'advisor'=>$selectedAdvisor,'line'=>$line] as $field=>$value):?>
<input type="hidden" name="<?= $field ?>" value="<?= $h((string)$value) ?>"><?php endforeach ?>
<div class="projection-fields">
<?php foreach(\App\Services\OfferProjection::LIMITS as $field=>[$title,,$min,$max]):?>
<label><?= $title ?><input type="number" required min="<?= $min ?>" max="<?= $max ?>" name="projection[<?= $field ?>]" value="<?= $forecastParams[$field] ?>"></label>
<?php endforeach ?></div>
<p>Límites de precio en millones de pesos. Separa los valores con punto y coma. Por ejemplo, 1,5 equivale a $1.500.000.</p>
<div class="projection-fields">
<?php foreach(['arriendo','venta'] as $op):?>
<label><?= ucfirst($op) ?><input required maxlength="200" name="projection[<?= $op ?>]" value="<?= $h($forecastParams[$op]) ?>"></label>
<?php endforeach ?>
<button type="submit">Recalcular</button><button type="button" id="projection-reset">Restablecer</button></div>
<p>La simulación se conserva en este enlace y se refleja en el PDF semanal. No altera presupuestos ni solicitudes registradas.</p>
</form></details>
<script>
document.getElementById('projection-reset').onclick=()=>{
 const form=document.getElementById('forecast-settings');
 for(const input of form.querySelectorAll('.projection-fields input'))input.disabled=true;
 form.requestSubmit();
};
</script>
<p>Presupuesto consolidado de Reportes Gerenciales por funcionario. La oferta se estima con el histórico del período comparable y la disponibilidad al corte. Los filtros de inmuebles no modifican el presupuesto de la empresa.</p>
</details>
</div>
<select id="segment-op" hidden aria-label="Operación"><option value="arriendo">Arriendo</option><option value="venta">Venta</option></select>
<nav class="nav32 subnav32" data-page32="2" aria-label="Consultas del balance" hidden>
<button type="button" data-view32="balance">Balance por tipo</button>
<button type="button" data-view32="method">Cálculo por perfil</button>
<button type="button" data-view32="requests">Solicitudes y cobertura</button>
<button type="button" data-view32="history">Cobertura histórica</button>
</nav>
<?php if(!$targets):?>
<p class="warn">Estimación pendiente. Revisa el inventario, el período cerrado y el mínimo de <?= $forecastParams['min'] ?> consultas por segmento.</p>
<?php endif ?>
<?php
$catalog32=$insight['catalog32']??[];
$raw32=[];
foreach($catalog32['profiles']??[] as $p32){
    $raw32[]=['op'=>$p32['op'],'zone'=>$p32['zone'],'type'=>$p32['type'],'stratum'=>$p32['stratum']??'Pendiente','price'=>$bandLabel($p32['low'],$p32['high']),'hits'=>$p32['hits']];
}
$catalog32['profiles']=$raw32;
?>
<div data-sub32="balance" hidden>
<nav class="nav32 subnav32" aria-label="Consultar el plan anual">
<a id="annual32" class="btn" href="#objetivo-oferta">Ver plan 2027 · Todo el año</a>
<button id="recoverLink32" type="button">3.2.3 Ver recuperables</button>
<button id="validateLink32" type="button">3.2.3 Validaciones pendientes</button>
<button id="netLink32" type="button">3.2.7 Ver faltantes por barrio</button>
</nav>
</div>
<div id="segment-filters" hidden>
<?php foreach(['zone'=>'Barrio','type'=>'Tipo','stratum'=>'Estrato o uso','price'=>'Precio en COP'] as $field=>$title):?>
<label><?= $title ?><select data-field="<?= $field ?>"><option value="">Todos</option></select></label>
<?php endforeach ?>
<button id="segment-reset" type="button">Limpiar filtros</button>
<div style="flex-basis:100%"><div class="explanation" id="filterHint32" aria-live="polite"></div>
<details id="below32" hidden><summary id="belowTitle32"></summary><div id="belowList32"></div></details></div>
</div>
<div data-sub32="balance" hidden>
<p id="status32" aria-live="polite"></p><p class="explanation" id="explain32" hidden aria-live="polite"></p>
<div class="projection-scroll"><table class="plan-table" id="type-plan">
<thead><tr><?php foreach([
 'Tipo de inmueble'=>'Cada tipo reúne perfiles del mismo barrio, estrato o uso y rango de precio. Cada perfil tiene su propio objetivo.',
 'Consultas'=>'Solo perfiles estimables. Arriendos usa búsquedas asignadas una vez. Ventas usa tareas y puede incluir varios contactos de la misma persona.',
 'Oferta objetivo'=>'Cantidad de opciones que conviene mantener simultáneamente. En Cálculo por perfil se explican la fórmula, la muestra y el límite.',
 'Cubiertos hoy'=>'Se cuentan las opciones cotizables hasta completar el objetivo de cada perfil. Una ficha sobrante no cubre otro perfil.',
 'Por recuperar'=>'Cupos que podrían cubrirse al renovar fichas vencidas compatibles. Compruebe la respuesta del propietario y la habilitación en Comercial.',
 'Captar primero'=>'Faltante respaldado por varios anuncios tras comprobar inventario y mapa. Verifique solicitudes abiertas antes de encargar la captación.',
 'Por validar'=>'Cupos sin certeza suficiente por un solo anuncio, datos incompletos o dudas de mapa y disponibilidad. Vea Validaciones pendientes en 3.2.3.',
 'Detalle'=>'Ver barrios abre el perfil del 3.2.6 con el tipo seleccionado.'
] as $col32=>$tip32):?><th<?= $col32==='Consultas'?' id="count32"':'' ?>><?= $h($col32) ?><button type="button" class="metric-help" aria-label="Ayuda de <?= $h($col32) ?>" aria-controls="explain32" aria-expanded="false" data-explain="<?= $h($tip32) ?>">?</button></th><?php endforeach ?></tr></thead>
<tbody></tbody><tfoot></tfoot></table></div>
</div>
<div data-page32="3" hidden>
<p id="status323" aria-live="polite"></p>
<nav class="nav32 subnav32" aria-label="Prioridad de recuperación"><button type="button" id="need323">Con faltante</button><button type="button" id="extra323">Perfiles ya cubiertos</button><button type="button" id="pendingTab323">Validaciones pendientes</button></nav>
<p id="tip323" hidden class="explanation" aria-live="polite"></p>
<div id="recover32"></div>
<section id="pending323" hidden>
<p><strong id="validate-label"></strong></p>
<details class="guide32"><summary>¿Qué debemos comprobar? <span>?</span></summary>
<p>Un cupo es una opción que falta para cubrir un perfil. Una ficha incierta solo afecta a su línea, barrio y tipo cuando el estrato o uso y el rango de precio conocidos son compatibles. Los rangos incluyen el límite inferior y excluyen el superior. Si falta precio o estrato, confirme el dato antes de asignar la ficha. Una misma ficha incompleta puede ser candidata en varios perfiles y no cuenta como recuperada.</p>
<p><b>Disponibilidad.</b> Verifique la vigencia y la habilitación en Comercial. El guion indica que no hay un código visible para revisar. <b>Un solo anuncio.</b> Confirme que el cliente aceptaría una alternativa y que su solicitud sigue vigente. En Ventas, varias tareas pueden pertenecer a un mismo comprador.</p>
<p>Si coinciden varios motivos, el cupo se cuenta una vez. Descuente las opciones ya habilitadas y las renovaciones compatibles antes de decidir si hay que captar. Los pendientes no se suman a las metas.</p>
</details>
<div class="projection-scroll"><table class="plan-table" id="validate-list"><thead><tr><th>Barrio</th><th>Tipo</th><th>Estrato o uso</th><th id="amount323">Precio COP</th><th id="hits323">Consultas</th><th>Anuncios</th><th>Cupos pendientes</th><th>Qué validar</th><th>Fichas inciertas</th></tr></thead><tbody></tbody></table></div>
</section>
</div>
<div data-page32="5" hidden>
<h3>3.2.5 · Captación estratégica</h3>
<p>Priorice perfiles de comercio y vivienda de estratos altos con interés medible. El grupo se aproxima por tipo y estrato o uso. Verifique destinación, área, precio y rotación antes de incorporar una ficha.</p>
<nav class="nav32 subnav32" id="groups325" aria-label="Mercados estratégicos"></nav>
<div id="growth32"></div>
<p><button type="button" id="pilot325">Consultar pilotos del 3.2.4</button> Los pilotos se estudian por separado. El enlace abre el histórico completo del segmento.</p>
</div>
<div data-page32="8" hidden>
<h3>3.2.8 · Tabla dinámica del inventario requerido</h3>
<p>Elija filas, columnas y medida. Cruce, por ejemplo, barrio y tipo con «Reposición incluida». Se aplican los filtros superiores. El guion indica ausencia de perfil estimable.</p>
<div class="nav32"><label>Filas <select id="row32"></select></label><label>Columnas <select id="col32"></select></label><label>Medida <select id="metric32"></select></label></div>
<nav class="nav32 subnav32"><button type="button" id="swap328">Intercambiar ejes</button><button type="button" id="reset328">Restablecer tabla</button></nav>
<p id="count328" aria-live="polite"></p><div id="pivot32"></div>
</div>
<div data-sub32="net" hidden>
<h3>3.2.7 · Necesidad neta de captación</h3>
<p>Este balance mide opciones simultáneas. La meta anual incluye las incorporaciones de todo el año. La reposición y la ampliación descomponen la prioridad actual. No sume cortes semanales ni salidas históricas.</p>
<p class="explanation" id="plan-message" aria-live="polite"></p>
<div id="net32"></div>
</div>
<div data-page32="6" hidden>
<h3>3.2.6 · Perfil del inmueble requerido</h3>
<p>Use «Ver perfil» para preparar la búsqueda con Comercial. El precio corresponde al anuncio y excluye el límite superior. Confirme los requisitos del cliente antes de asignar una captación.</p>
<div id="brief326" class="guide32" hidden aria-live="polite"></div>
<div class="projection-scroll"><table class="plan-table" id="capture-list">
<thead><tr><th>Prioridad</th><th>Tipo</th><th>Barrio</th><th>Estrato o uso</th><th>Precio COP</th><th>Consultas</th><th>Captar</th><th>Detalle</th></tr></thead><tbody></tbody></table></div>
<button class="btn" type="button" id="pendingLink323">Ver validaciones pendientes en 3.2.3</button>
</div>
<div data-sub32="method" hidden>
<h3>¿Cómo se calcula la oferta objetivo?</h3>
<p><strong>Consultas al mes × conversión estimada × días típicos en vitrina ÷ 30,44</strong></p>
<p>30,44 es fijo. Usamos 365,25 días ÷ 12 = 30,4375 sin redondear en el cálculo. Así, 60 días equivalen a 1,97 meses, incluso en febrero. El resultado estima cuántos inmuebles conviene tener a la vez. Para decidir cuántos captar hay que descontar la cobertura y revisar los recuperables.</p>
<p>Dividimos las consultas entre <?= $m?1:$reference ?> mes(es). La conversión aproxima cierres por consulta y el plazo es la mediana de los días de publicación hasta el cierre. Aplicamos el margen del <?= $forecastParams['reserve'] ?> %, redondeamos hacia arriba y limitamos a <?= $forecastParams['max'] ?> por perfil.</p>
<h3>Confiabilidad de la estimación</h3>
<p id="models32" aria-live="polite"></p>
<p><b style="color:#126342">● Verde · Perfil propio</b> con al menos <?= $forecastParams['sample'] ?> cierres fechados. <b style="color:#865200">● Amarillo · Referencia compartida</b> del mismo tipo y operación en todos los barrios. Verifique similitud de zona y precio. <b style="color:#ab2929">● Rojo · Provisional</b> sin muestra suficiente en ambas bases. Usamos las consultas mensuales divididas entre <?= $forecastParams['fallback'] ?>.</p>
<p>El color indica el origen de la evidencia, no una probabilidad de acierto. Una muestra pequeña o un único anuncio requieren revisión. Sin base queda fuera del cálculo.</p>
<?php if(!empty($manager)&&empty($personalLine)&&$year===2027&&!$m&&$historyYear===2026): ?>
<?php
$base322=array_filter($targets,static fn($x)=>$x['op']==='venta'&&isset($x['goal']));
$rule322=array_sum(array_map(static fn($x)=>\App\Services\OfferProjection::estimate(['hits'=>$x['hits']],[],$reference,$forecastParams)['goal'],$base322));
?>
<details data-source="venta" hidden id="history322" data-count="<?= count($base322) ?>" data-rule="<?= $rule322 ?>" data-before="<?= array_sum(array_column($base322,'goal')) ?>"><summary>Histórico de ventas · SKC y terceros · Comparar la oferta de 2027</summary>
<div aria-live="polite">Consultando cierres y cobertura de ventas…</div></details>
<?php endif ?>
<details><summary>¿Qué cambia si ajustamos los cuatro parámetros?</summary>
<p>Se modifica un solo valor por fila sobre la selección actual. Compare los cupos objetivo y cuántos perfiles conservan evidencia propia. Esta prueba no modifica las metas.</p>
<div class="projection-scroll"><table class="plan-table"><thead><tr><th>Parámetro</th><th>Actual → prueba</th><th>Perfiles</th><th>Con base propia</th><th>Cupos objetivo</th><th>Variación en cupos</th></tr></thead><tbody id="trials32">
<?php foreach(['base'=>null]+\App\Services\OfferProjection::trials($forecastParams) as $key=>$value): ?>
<tr data-trial="<?= $key ?>"><th><?= $key==='base'?'Selección actual':$h(\App\Services\OfferProjection::LIMITS[$key][0]) ?></th><td><?= $value===null?'—':$forecastParams[$key].' → '.$value ?></td><td></td><td></td><td></td><td></td></tr>
<?php endforeach ?></tbody></table></div>
<p>Más consultas mínimas excluyen perfiles poco frecuentes del período. Más cierres mínimos exigen mejor respaldo local y pueden cambiar la fuente. Ampliar el máximo revela demanda limitada por el tope. Reducir el divisor provisional aumenta la oferta sugerida solo donde falta histórico suficiente.</p>
<p>Para ensayar otros valores use 3.2.1 Generalidades, en Parámetros de proyección.</p>
</details>
<details><summary>¿De dónde sale la estimación?</summary>
<p>En arriendo usamos <code>reportes/tickets/conversion/detalle</code> con compradores y arrendatarios. Cada id_busqueda cuenta una vez aunque acepte varios barrios. Tomamos el primer anuncio consultado en el período, sin incluir los que solo se cotizaron. Si no se identifica un único primer anuncio compatible, queda sin asignar. En ventas se mantienen las consultas agregadas.</p>
<p>La API <code>reportes/oferta/cobertura</code> entrega el número de tareas por referencia en <code>inmuebles[].consultas.tareas</code>. El barrio, tipo, estrato y precio corresponden al anuncio. El cliente pudo haber solicitado otros barrios o presupuestos. Verifique la solicitud cuando esté disponible.</p>
<p>Los cierres proceden de los intervalos de publicación y su motivo de finalización. Un inmueble sin consultas registradas puede tener demanda que este cálculo no detecta.</p>
<p>Cada referencia cuenta una vez por operación. Se muestran los segmentos con al menos <?= $forecastParams['min'] ?> consultas. Disponibles incluye solo las fichas compatibles con esos segmentos. Cubiertos suma el menor entre objetivo y disponibles de cada segmento. Los excedentes de un rango no cubren otro.</p>
<p>Conversión estimada = anuncios consultados con cierre «Arrendado» o «Vendido» en el período ÷ consultas de los anuncios. Es una aproximación por referencia, sin atribución al cliente. La rotación se mide con la mediana de días desde publicación hasta cierre, con un mínimo de un día. Solo cuenta el último cierre de cada referencia en el período.</p>
<p>Objetivo = consultas mensuales × conversión estimada × días en oferta ÷ 30,44. La base usa <?= $m?1:$reference ?> mes(es) de referencia. Si hay menos de <?= $forecastParams['sample'] ?> cierres con fechas, usamos el mismo tipo y operación en todos los barrios. Si aún falta muestra, usamos una opción por cada <?= $forecastParams['fallback'] ?> consultas mensuales. Aplicamos el margen del <?= $forecastParams['reserve'] ?> %, redondeamos hacia arriba y limitamos a <?= $forecastParams['max'] ?> por segmento.</p>
<p>Se descuentan las referencias compatibles hasta cubrir el objetivo. Si solo hubo un anuncio, se valida toda la brecha. Si faltan precios o estratos actuales, se reserva la parte que podrían cubrir. Los guiones indican datos insuficientes. Un barrio sin anuncios requiere investigación.</p>
<p>Los anuncios mixtos se incluyen en demanda solo cuando la búsqueda se identifica como arriendo. La oferta mixta cuenta en cada operación habilitada. No sumes arriendo y venta. Los rangos usan el precio registrado en la ficha y excluyen el extremo superior.</p>
</details>
<details><summary>Ver el cálculo preliminar antes de comprobar el mapa y la disponibilidad</summary>
<?php $metrics=[
 ['Disponibles al corte','Referencias distintas disponibles al corte que coinciden con el barrio, tipo, estrato y precio de los segmentos evaluados. Fuente · Cobertura de oferta. Puede haber otras propiedades fuera de estos filtros.'],
 ['Objetivo de oferta','Inmuebles que conviene tener disponibles al mismo tiempo. Para cada segmento se multiplican las consultas mensuales por la conversión estimada y por los días típicos en oferta, divididos entre 30,44. Se aplican los parámetros de proyección. Es una estimación de inventario, no una cuota de nuevas captaciones.'],
 ['Objetivo cubierto','En cada segmento se toma el menor entre disponibles y objetivo. El excedente de un rango de precio no cubre el faltante de otro.'],
 ['Por captar · preliminar','Faltante preliminar después de descontar lo cubierto y lo pendiente de validar. El informe semanal revisa además las dudas de disponibilidad del barrio antes de recomendar una captación.'],
 ['Por validar','Parte del faltante que requiere confirmar interés por tratarse de un solo anuncio o verificar fichas con precio o estrato incompletos. No se suma a las órdenes de captación.']
];?>
<div class="cards metric-grid" aria-live="polite" style="margin:16px 0">
<?php foreach($metrics as $i=>[$title,$explanation]):?>
<div class="card" <?= $i===3?'style="background:#d3f3e8"':'' ?>><?= $title ?><button type="button" class="metric-help" aria-label="Explicar <?= $title ?>" aria-expanded="false" aria-controls="metric-explanation" data-explain="<?= $h($explanation) ?>">?</button><b data-result="<?= $i ?>">—</b></div>
<?php endforeach ?></div>
<p id="metric-explanation" class="explanation" hidden aria-live="polite"></p>
<p id="metric-balance"></p>
<?php if(isset($insight['weekly']['lines']['arriendo'],$stats)):?>
<p data-source="arriendo"><a href="#invisible">Prioridad semanal de la empresa · <?= $insight['weekly']['lines']['arriendo']['qty'] ?> <?= $insight['weekly']['lines']['arriendo']['qty']===1?'unidad':'unidades' ?> de arriendo</a> tras revisar disponibilidad incierta y cobertura del mapa. Incluye todos los barrios.</p>
<?php endif ?>
</details>
<p id="segment-note"></p>
<?php foreach($groups as $operation=>$zones):foreach($zones as $zoneRows):?>
<details class="zone-block" hidden>
<summary class="zone-summary"><strong><?= $h($zoneRows[0]['zone']) ?></strong><span></span><span class="types"></span></summary>
<details class="ref-list"><summary>Consultas por inmueble</summary>
<p><?= $operation==='arriendo'?'Búsquedas distintas que consultaron cada referencia, incluso como alternativa. Solo la columna «Asignadas» alimenta la proyección. Una búsqueda puede consultar varios inmuebles.':'Las tareas de venta indican frecuencia de consulta, sin identificar clientes únicos.' ?></p>
<div class="projection-scroll"><table><thead><tr><th>Referencia del anuncio</th><th>Tipo</th><th>Estrato o uso</th><th><?= $operation==='arriendo'?'Canon':'Precio' ?></th>
<?php if($operation==='arriendo'):?><th>Búsquedas distintas</th><th>Asignadas</th><?php else:?><th>Tareas</th><?php endif ?></tr></thead>
<tbody>
<?php $listings=[];
foreach($zoneRows as $position=>$segment)foreach($segment['listings'] as $ref=>$listing)$listings[]=$listing+compact('position','ref');
usort($listings,static fn($a,$b)=>$b['mentions']<=>$a['mentions']);
foreach($listings as $listing):$segment=$zoneRows[$listing['position']];?>
<tr data-position="<?= $listing['position'] ?>" data-frequency="<?= $listing['mentions'] ?>"><td><?= $h((string)$listing['ref']) ?></td><td><?= $h($segment['type']) ?></td><td><?= $h($segment['stratum']??'—') ?></td><td><?= $listing['price']?$cop($listing['price']):'—' ?></td>
<?php if($operation==='arriendo'):?><td><strong><?= $listing['mentions'] ?></strong></td><?php endif ?><td><?= $listing['assigned'] ?></td></tr>
<?php endforeach ?></tbody></table></div></details>
<div class="projection-scroll"><table>
<thead><tr><?php foreach(['Tipo','Estrato o uso','Precio COP','Consultas','Anuncios','Conversión y días en oferta','Disponibles','Objetivo','Cubiertos','Por captar','Por validar','Siguiente paso'] as $title):?><th><?= $title ?></th><?php endforeach ?></tr></thead>
<tbody>
<?php foreach($zoneRows as $r):
$range=$bandLabel($r['low'],$r['high']);
$motivos323=[];
if($r['verify']>0){
    if($r['ads']===1)$motivos323[]='Confirmar interés · un anuncio';
    if(!empty($r['uncertainRefs']))$motivos323[]='Verificar disponibilidad del perfil';
    if($r['unknown']>0)$motivos323[]='Completar precio o estrato de la oferta';
}
$action=match(true){
    $r['goal']===null=>'Completar ficha',
    $r['verify']>0=>implode(' y ',$motivos323),
    $r['gap']>0=>'Buscar propietarios',
    default=>'Confirmar disponibilidad'
};
?>
<tr data-min4="<?= $r['low']??'' ?>" data-max4="<?= $r['high']??'' ?>" data-op="<?= $h($r['op']) ?>" data-zone="<?= $h($r['zone']) ?>" data-type="<?= $h($r['type']) ?>" data-stratum="<?= $h($r['stratum']??'Pendiente') ?>" data-price="<?= $h($range) ?>"
 data-key324="<?= $h($profile324($r)) ?>" data-ads="<?= (int)$r['ads'] ?>" data-uncertain="<?= $h(implode(', ',array_filter(array_map(static fn($ref)=>!empty($manager)&&empty($personalLine)&&isset($strategy32['codesByRef'][$ref])?'#'.$strategy32['codesByRef'][$ref]:null,$r['uncertainRefs']??[])))) ?>"
 data-trials="<?= $h(json_encode($r['trials']??[])) ?>" data-model="<?= $h($r['source']??'') ?>" data-ready="<?= $r['ready']??'' ?>" data-renew="<?= count($r['renew']??[]) ?>"
 data-codes="<?= $h(implode(', ',array_filter(array_map(static fn($ref)=>!empty($manager)&&empty($personalLine)&&isset($strategy32['codesByRef'][$ref])?'#'.$strategy32['codesByRef'][$ref]:null,$r['renew']??[])))) ?>"
 data-rank="<?= $priorities[$operation][$keyFor($r)]??0 ?>" data-reason="<?= $h($r['verify']?$action:'Revisar mapa y disponibilidad') ?>" data-available="<?= $r['available'] ?>" data-hits="<?= $r['hits'] ?>" data-goal="<?= $r['goal'] ?>" data-gap="<?= $r['gap'] ?>" data-verify="<?= $r['verify'] ?>">
<td><?= $h($r['type']) ?></td><td><?= $h($r['stratum']??'—') ?></td><td><?= $h($range) ?></td>
<td><?= $r['hits'] ?></td><td><?= $r['ads'] ?></td>
<td><?php if($r['goal']!==null):?>
<?php if($r['source']==='Regla provisional'): ?>
<small style="color:#ab2929">● Rojo · Regla provisional</small>
<?= number_format($r['monthly'],2,',','.') ?> al mes ÷ <?= $forecastParams['fallback'] ?>
<?php else: ?>
<b><?= number_format(100*$r['rate'],2,',','.') ?> %</b> · <?= $r['median']===null?'Sin duración':str_replace('.',',',(string)$r['median']).' días' ?>
<small style="color:<?= $r['source']==='Segmento'?'#126342':'#865200' ?>">● <?= $r['source']==='Segmento'?'Verde · Perfil propio':'Amarillo · '.$h($r['source']) ?></small>
<?php endif ?>
<details><summary>Ver base del cálculo</summary>
<small><?= $r['baseClosed'] ?> cierres / <?= $r['baseHits'] ?> consultas · <?= $r['sampleSize'] ?> cierres con fechas.</small>
<?php if($r['sampleSize']<$forecastParams['sample']):?><small>Muestra insuficiente. El objetivo usa la regla provisional.</small>
<?php elseif($r['source']!=='Segmento'):?><small>Referencia compartida entre segmentos. No sumes estas cifras.</small><?php endif ?>
</details>
<?php else:?>Sin base<?php endif ?></td>
<td><?= $r['available']??'—' ?></td><td><?= $r['goal']??'—' ?><?= ($r['uncapped']??0)>$forecastParams['max']?'<small>Antes del límite · '.$r['uncapped'].'</small>':'' ?></td>
<td><?= $r['goal']===null?'—':min($r['goal'],$r['available']) ?></td>
<td style="color:#006759"><b><?= $r['gap']??'—' ?></b></td><td><?= $r['verify']??'—' ?></td><td><?= $action ?></td>
</tr>
<?php endforeach ?>
</tbody></table></div></details>
<?php endforeach;endforeach ?>

</div>
<div data-sub32="requests" hidden>
<?php require __DIR__.'/captacion_solicitudes32.php'; ?>
<p data-source="venta" class="warn" hidden>Las solicitudes de compra por cliente aún no están conciliadas. Revise las tareas en Balance por tipo y los tickets en Cobertura histórica.</p>
</div>
<?php require __DIR__.'/captacion_historico32.php'; ?>
<div data-sub32="weekly" hidden><?php require __DIR__.'/mercados_invisible.php'; ?></div>
<script>
(()=>{
 const box=document.getElementById('objetivo-oferta'),op=box.querySelector('#segment-op');
 const filters=[...box.querySelectorAll('[data-field]')],rows=[...box.querySelectorAll('tr[data-op]')];
 const blocks=[...box.querySelectorAll('.zone-block')];
 const buttons=box.querySelectorAll('.metric-help');
 buttons.forEach(button=>button.onclick=()=>{
   const show=button.getAttribute('aria-expanded')!=='true';
   buttons.forEach(b=>b.setAttribute('aria-expanded',String(show&&b===button)));
   const help=box.querySelector('#'+button.getAttribute('aria-controls'));
   for(const other of box.querySelectorAll('#metric-explanation,#explain32'))other.hidden=true;
   help.hidden=!show;
   help.textContent=button.dataset.explain;
 });
 const catalog32=<?= json_encode($catalog32,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
 const min32=<?= (int)$forecastParams['min'] ?>;
 const planQty=<?= json_encode($planQty) ?>;
 const exits32=<?= json_encode($exit32,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
 <?php require __DIR__.'/captacion32.js'; ?>
 const renderPlan=list=>{
   const body=id=>{const el=box.querySelector(id);el.replaceChildren();return el};
   const summary=body('#type-plan tbody'),foot=body('#type-plan tfoot'),actions=body('#capture-list tbody'),checks=body('#validate-list tbody');
   const row=(parent,values)=>{
     const tr=parent.insertRow();
     for(const value of values)tr.insertCell().textContent=value;
     return tr;
   };
   const valid=list.filter(r=>r.dataset.goal!=='');
   const ready=r=>profile32(r).first;
   const count=items=>items.reduce((n,r)=>n+ready(r),0);
   const group=(parent,type,items)=>{
     const qty=count(items);
     const v=aggregate32(items);
     const tr=row(parent,[type,v.hits,v.goal,v.covered,v.restore,qty,v.check]);
     tr.cells[5].className='priority-count';
     return tr.insertCell();
   };
   const byType=new Map();
   for(const r of valid){
     if(!byType.has(r.dataset.type))byType.set(r.dataset.type,[]);
     byType.get(r.dataset.type).push(r);
   }
   for(const [type,items] of [...byType].sort((a,b)=>count(b[1])-count(a[1]))){
     const cell=group(summary,type,items),button=document.createElement('button');
     button.type='button';
     const filter=box.querySelector('[data-field="type"]');
     button.textContent='Ver barrios';
     button.onclick=()=>{page32='6';filter.value=type;render(filters.indexOf(filter))};
     cell.append(button);
   }
   if(valid.length)group(foot,'Total',valid);
   else row(summary,['Sin perfiles estimables para esta selección.']).cells[0].colSpan=8;
   explainBalance32(valid);
   const needed=count(valid),msg=box.querySelector('#plan-message');
   const all=op.value==='arriendo'&&filters.every(f=>!f.value);
   msg.textContent=valid.length?(needed?'Priorizar '+needed+(needed===1?' inmueble':' inmuebles')+' al corte. ':'Sin captaciones inmediatas confirmadas para este corte. '):'Sin base suficiente para recomendar captaciones.';
   if(valid.length&&all&&planQty!==null)msg.textContent+=' Presupuesto anual y cupos simultáneos se interpretan por separado.';
   if(valid.length)msg.textContent+=' Confirme disponibilidad y revise las solicitudes abiertas. Las prioridades pueden repetirse entre semanas.';
   let pending=0;
   for(const r of valid.sort((a,b)=>a.dataset.rank-b.dataset.rank||b.dataset.hits-a.dataset.hits)){
     const d=r.dataset,profile=[d.type,d.zone,d.stratum,d.price];
     if(ready(r)){
       const tr=row(actions,[d.rank==='1'?'1 · Sin oferta':'2 · Falta perfil',...profile,d.hits,ready(r)]);
       tr.cells[6].className='priority-count';
       const b=document.createElement('button');b.type='button';b.textContent='Ver perfil';
       b.onclick=()=>brief326(r);
       tr.insertCell().append(b);
     }
     const check=profile32(r).check;
     if(check){
       const reasons=[];
       if(+d.gap + +d.verify>ready(r))reasons.push(d.reason);
       if(check>Number(d.gap)+Number(d.verify)-ready(r))reasons.push('Verificar habilitación comercial');
       row(checks,[d.zone,d.type,d.stratum,d.price,d.hits,d.ads,check,reasons.join(' · '),d.uncertain||'—']);
       pending+=check;
     }
   }
   if(!needed)row(actions,[valid.length?'Sin captaciones prioritarias para este filtro.':'Pendiente de datos.']).cells[0].colSpan=8;
   q32('amount323').textContent=op.value==='venta'?'Precio de venta COP':'Canon mensual COP';
   q32('hits323').textContent=op.value==='venta'?'Tareas':'Búsquedas';
   q32('validate-label').textContent=valid.length?(pending?pending+' cupos por validar · '+checks.rows.length+' perfiles':'Sin cupos pendientes para esta selección.'):'Sin perfiles estimables para esta selección.';
 };
 const render=(changed=-1)=>{
   box.querySelector('#forecast-line').textContent='· '+op.selectedOptions[0].text;
   box.querySelectorAll('[data-source]').forEach(el=>el.hidden=el.dataset.source!==op.value);
   let list=rows.filter(r=>r.dataset.op===op.value)
   let raw=catalog32.profiles.filter(d=>d.op===op.value)
   const norm=s=>String(s).trim().toLocaleLowerCase('es').normalize('NFD').replace(/[\u0300-\u036f]/g,'')
   filters.forEach((f,i)=>{
     const key=f.dataset.field
     const fields=key==='zone'?catalog32.zones:key==='type'?catalog32.types:[]
     if(i>changed){
       const previous=changed>=0&&key==='type'?f.value:''
       const options=new Map()
       for(const s of [...(fields||[]),...raw.map(r=>r[key]),...list.map(r=>r.dataset[key])])if(s)options.set(norm(s),String(s))
       const sorted=[...options.values()].sort((a,b)=>a.localeCompare(b,'es',{numeric:true}))
       f.replaceChildren(new Option('Todos',''),...sorted.map(s=>new Option(s,s)))
       if(previous&&options.has(norm(previous)))f.value=options.get(norm(previous))
     }
     if(f.value){
       list=list.filter(r=>norm(r.dataset[key])===norm(f.value))
       raw=raw.filter(r=>norm(r[key])===norm(f.value))
     }
   })
   const below=raw.filter(d=>d.hits<min32)
   const unit=op.value==='venta'?'tareas':'búsquedas'
   const details=q32('below32')
   details.hidden=!below.length
   q32('belowTitle32').textContent='Ver '+below.length+' perfiles por debajo del mínimo · '+below.reduce((n,d)=>n+d.hits,0)+' '+unit
   q32('belowList32').replaceChildren()
   if(below.length)table32(q32('belowList32'),['Barrio','Tipo','Estrato o uso','Precio COP',op.value==='venta'?'Tareas':'Búsquedas'],below.sort((x,y)=>y.hits-x.hits).map(d=>[d.zone,d.type,d.stratum,d.price,d.hits]))
   q32('filterHint32').textContent='El balance exige al menos '+min32+' '+unit+' por combinación de barrio, tipo, estrato o uso y precio. '+(!list.length?(raw.length?'Los perfiles seleccionados no alcanzan el mínimo.':'Sin consultas vinculadas a esta combinación en la base disponible. No implica ausencia de demanda.'):'Los filtros incluyen también barrios y tipos sin estimación.')
   const annual=new URL(location.href)
   for(const k of [...annual.searchParams.keys()])if(['zone','type','price','stratum','sub32','consulta'].includes(k)||k.startsWith('projection['))annual.searchParams.delete(k)
   for(const [k,v] of Object.entries({view:'markets',year:2027,month:0,line:op.value,operation:op.value,tab32:2,periodo:0}))annual.searchParams.set(k,v)
   annual.hash='objetivo-oferta'
   q32('annual32').href=annual.href
   q32('annual32').hidden=<?= (int)$year ?>===2027&&<?= (int)$m ?>===0&&filters.every(f=>!f.value)&&!location.search.includes('projection')
   const visible=new Set(list);
   rows.forEach(r=>r.hidden=!visible.has(r));
   const totals=items=>{
     const valid=items.filter(r=>r.dataset.goal!=='');
     const sum=k=>valid.reduce((n,r)=>n+Number(r.dataset[k]),0);
     const goal=sum('goal'),gap=sum('gap'),check=sum('verify');
     return valid.length?[sum('available'),goal,goal-gap-check,gap,check]:Array(5).fill('—');
   };
   selected32=list.filter(r=>r.dataset.goal!=='');
   display32();
   if(!box.querySelector('#type-plan'))return;
   const result=totals(list);
   renderPlan(list);
   box.querySelectorAll('[data-result]').forEach((el,i)=>el.textContent=result[i]);
   box.querySelector('#metric-balance').textContent=result[1]==='—'?'':'Objetivo '+result[1]+' = '+result[2]+' cubiertos + '+result[3]+' por captar + '+result[4]+' por validar. De los '+result[0]+' disponibles, '+(result[0]-result[2])+' exceden el objetivo de su segmento.';
   for(const block of blocks){
     const segments=[...block.querySelectorAll('tr[data-op]')];
     const items=segments.filter(r=>visible.has(r));
     block.hidden=!items.length;
     if(block.hidden)continue;
     const [stock,goal,covered,gap,check]=totals(items);
     const hits=items.reduce((n,r)=>n+Number(r.dataset.hits),0);
     const types=new Map();
     for(const item of items)types.set(item.dataset.type,(types.get(item.dataset.type)||0)+Number(item.dataset.hits));
     const refs=[...block.querySelectorAll('[data-position]')].filter(el=>{
       el.hidden=!visible.has(segments[el.dataset.position]);
       return !el.hidden;
     });
     const repeat=refs.filter(el=>Number(el.dataset.frequency)>1).length;
     const unit=op.value==='arriendo'?'búsquedas':'tareas';
     block.querySelector('.types').textContent=[...types].sort((a,b)=>b[1]-a[1]).map(([type,n])=>type+' ('+n+')').join(' · ')+'  |  '+repeat+' de '+refs.length+' inmuebles con varias '+unit;
     block.querySelector('.ref-list summary').textContent='Ver referencias ('+refs.length+') · Máximo de '+unit+' por anuncio · '+(refs[0]?.dataset.frequency||0);
     block.querySelector('summary span').textContent=hits+(hits===1?' consulta · Disponibles ':' consultas · Disponibles ')+stock+' · Cubiertos '+covered+' de '+goal+' · Captar '+gap+' · Validar '+check+' · Ver detalle';
   }
   const pending=list.filter(r=>!r.dataset.goal).length;
   box.querySelector('#segment-note').textContent=list.length?
     list.length+(list.length===1?' segmento · ':' segmentos · ')+pending+' sin estimación. Cada segmento combina barrio, tipo, estrato o uso y precio. Abre el barrio para ver las referencias.':
     'Sin segmentos con suficiente información. La demanda puede existir aunque falten anuncios.';
   const url=new URL(location.href);
   url.searchParams.set('operation',op.value);
   for(const f of filters)f.value?url.searchParams.set(f.dataset.field,f.value):url.searchParams.delete(f.dataset.field);
   if(location.hash==='#objetivo-oferta')history.replaceState(history.state,'',url);
 };
 q32('recoverLink32').onclick=()=>{page32='3';view323='need';display32()}
 q32('validateLink32').onclick=q32('pendingLink323').onclick=()=>{
   page32='3';view323='pending';display32()
   q32('pendingTab323').scrollIntoView({block:'center'})
 }
 q32('netLink32').onclick=()=>{page32='7';netView32='net';display32()}
 op.onchange=()=>render();
 filters.forEach((f,i)=>f.onchange=()=>render(i));
 if(q32('segment-reset'))q32('segment-reset').onclick=()=>render();
 const saved=new URLSearchParams(location.search);
 op.value=(saved.get('operation')||saved.get('line'))==='venta'?'venta':'arriendo';
 route32();
 filters.forEach((f,i)=>{
   const value=saved.get(f.dataset.field);
   if(value&&[...f.options].some(o=>o.value===value)){f.value=value;render(i)}
 });
 for(const form of [document.getElementById('forecast-settings'),document.getElementById('advisor-year')]){
   form?.addEventListener('submit',()=>{
     if(box.hidden)return;
     const sub=document.createElement('input');sub.type='hidden';sub.name='sub32';sub.value=current32();form.append(sub);
     const page=document.createElement('input');page.type='hidden';page.name='tab32';page.value=page32;form.append(page);
     for(const f of [op,...filters]){
       if(!f.value)continue;
       const input=document.createElement('input');
       input.type='hidden';input.name=f.dataset.field||'operation';input.value=f.value;form.append(input);
     }
   });
 }
})();
</script>
</section>
