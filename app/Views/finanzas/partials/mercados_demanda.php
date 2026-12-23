<?php
$number=static fn($n)=>number_format($n,0,',','.');
$label=$sales?'Ventas':'Arriendos';
$search=$profile['search']??null;
$closed=$cut && $m<=$cut;
$range=$m?$months[$m]:($cut && $cut<12?'Enero a '.mb_strtolower($months[$cut]):'Todo el año');
$budget=$sales?'Precio de compra':'Canon mensual';
?>
<section id="caracterizacion">
<style>
#caracterizacion .profile-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,265px),1fr));gap:16px;margin:16px 0}
#caracterizacion article{padding:14px;border:1px solid #dae6ef;border-radius:10px}
#caracterizacion .metric{display:flex;justify-content:space-between;gap:8px;align-items:baseline}
#caracterizacion .metric strong{white-space:nowrap}
#caracterizacion progress{display:block;width:100%;height:10px;accent-color:#008477;margin:3px 0 10px}
#caracterizacion h3{margin-top:12px}
#caracterizacion nav{margin-bottom:16px}
#caracterizacion .demand-nav{gap:5px;border-bottom:1px solid #d4e1ea;padding-bottom:8px}
#caracterizacion .demand-nav button{font-size:14px;padding:7px 10px;background:#edf4f8;border:0;color:#184777}
#caracterizacion .demand-nav button[aria-pressed=true]{background:#006d66;color:white}
#caracterizacion [hidden]{display:none!important}
</style>
<nav aria-label="Línea de demanda">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $key=>$name):?>
<a class="btn <?= $line===$key?'active':'' ?>" <?= $line===$key?'aria-current="page"':'' ?> href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','line'=>$key,'year'=>$year,'month'=>$m,'advisor'=>$selectedAdvisor])) ?>#caracterizacion"><?= $name ?></a>
<?php endforeach ?>
</nav>
<h2>2.1 Caracterización de la demanda · <?= $label ?> · <?= $h($range) ?> <?= $year ?></h2>
<details style="margin:10px 0;padding:10px;background:#eef6fa;border-radius:8px">
<summary><b>¿Qué es la caracterización de la demanda y para qué sirve?</b></summary>
<p><b>Definición.</b> Identificamos qué inmueble busca cada cliente, dónde lo necesita, qué condiciones requiere y cuánto puede pagar.</p>
<p><b>Alcance.</b> Incluimos búsquedas de arriendo y compra de los distintos medios, con o sin negocio. Una búsqueda puede tener varias tareas, anuncios y barrios alternativos. El resumen la cuenta una sola vez dentro de su línea y período.</p>
<p><b>Objetivo.</b> Orientar la captación y las campañas hacia las necesidades de los clientes, anticipar plazos y reducir las oportunidades que perdemos por falta de opciones adecuadas.</p>
<p><b>¿Por qué importa?</b> Mercadeo puede elegir a qué propietarios contactar y qué ofrecer a los interesados. El tipo, ubicación, estrato, área y distribución describen el inmueble. El presupuesto delimita el precio y la urgencia indica cuándo actuar. Verifica los indicios de notas y anuncios antes de decidir una inversión.</p>
</details>
<?php if(!$closed||empty($search['count']))require __DIR__.'/mercados_resumen21.php'; ?>
<?php if(!$closed):?>
<p class="warn">El detalle por característica se habilita al cerrar el mes. En el resumen, un período futuro queda sin cifras y el mes en curso es provisional.</p>
<?php elseif(!$profile):?>
<p class="warn">Reportes no entregó una base verificable para este período. Vuelve a consultar.</p>
<?php else:?>
<p class="muted">Reportes Gerenciales · Consulta del <?= (new DateTimeImmutable('now',new DateTimeZone('America/Bogota')))->format('d/m/Y H:i') ?> en Bogotá. Detalle de la línea seleccionada en meses cerrados.</p>
<?php if($search): $total=$search['count'];?>

<?php if($total): $labels=['direct'=>'Declarado','note'=>'Inferido','ad'=>'Observado','missing'=>'Sin dato'];?>
<?php
$panels=['resumen'=>'Resumen','cruce'=>'Tabla dinámica','tipo'=>'Tipo','barrios'=>'Barrios','estrato'=>'Estrato','destino'=>'Destinación y uso','precio'=>'Presupuesto','metros'=>'Área','habitaciones'=>'Habitaciones','banos'=>'Baños','parqueaderos'=>'Parqueaderos','muebles'=>'Amoblamiento','especiales'=>'Características especiales','plazo'=>'Urgencia'];
$attributesByPanel=['estrato'=>['estratos_aceptados'],'destino'=>['destinacion','uso'],'precio'=>[$sales?'precio_compra_minimo':'canon_minimo','forma_pago'],'metros'=>['area_m2','area_m2_minima','area_m2_maxima'],'habitaciones'=>['habitaciones'],'banos'=>['banos'],'parqueaderos'=>['parqueaderos'],'muebles'=>['amoblado'],'especiales'=>['caracteristicas_especiales'],'plazo'=>['urgencia_dias']];
?>
<nav class="demand-nav" aria-label="Componentes de la demanda">
<?php foreach($panels as $slug=>$title):?><button type="button" data-demand="<?= $slug ?>" aria-pressed="<?= $slug==='resumen'?'true':'false' ?>"><?= $title ?></button><?php endforeach ?>
</nav>
<?php
$uses21=[
 'cruce'=>'Cruza preferencias para encontrar segmentos repetidos. Comprueba el origen de los datos antes de invertir.',
 'tipo'=>'Elige qué tipos de inmueble destacar en cada campaña.',
 'barrios'=>'Localiza las zonas solicitadas y sus alternativas sin sumar barrios como clientes distintos.',
 'estrato'=>'Distingue los estratos solicitados del estrato de un anuncio consultado.',
 'destino'=>'Diferencia mensajes para vivienda, comercio y otros usos.',
 'precio'=>'Ajusta la campaña al rango del cliente. Distingue canon mensual y valor de compra.',
 'metros'=>'Segmenta por tamaño para promocionar superficies compatibles.',
 'habitaciones'=>'Identifica qué distribuciones buscan los hogares.',
 'banos'=>'Valida los mínimos que podrían descartar una opción.',
 'parqueaderos'=>'Identifica cuándo conviene destacar el número de plazas.',
 'muebles'=>'Separa las campañas de inmuebles amoblados y sin amoblar.',
 'especiales'=>'Destaca los requisitos que se repiten, como ascensor o acceso sin escalones.',
 'plazo'=>'Prioriza las necesidades próximas y confirma la fecha con el cliente.'
];
?>
<p id="use21" hidden></p>
<div data-part="resumen">
<?php require __DIR__.'/mercados_resumen21.php'; ?>
<?php $levels=$search['levels'];$physicalTotal=$levels['complete']+$levels['partial']; ?>
<details style="margin:12px 0;padding:12px;background:#eef6fa;border-radius:8px">
<summary>Niveles de caracterización · <?= $number($physicalTotal) ?> con los cinco datos físicos · <?= $number($levels['complete']) ?> de ellas con presupuesto</summary>
<p>Los cinco datos son barrio, tipo, estrato, área y habitaciones. Cada búsqueda aparece en una sola fila.</p>
<div class="scroll"><table data-guide="levels"><thead><tr><th>Nivel</th><th>Datos disponibles</th><th>Búsquedas</th><th>% del total</th></tr></thead><tbody>
<?php foreach([
    'complete'=>['Completa','Cinco datos físicos y tope de presupuesto'],
    'partial'=>['Parcial','Cinco datos físicos, falta el tope'],
    'exploratory'=>['Exploratoria','Barrio y tipo identificados, faltan otros datos físicos'],
    'pending'=>['Sin clasificar','Falta tipo o barrio específico, o se acepta cualquier zona']
] as $code=>[$name,$description]):?>
<tr><td><strong><?= $name ?></strong></td><td class="wrap"><?= $description ?></td><td><?= $number($levels[$code]) ?></td><td><?= number_format(100*$levels[$code]/$total,1,',','.') ?> %</td></tr>
<?php endforeach ?>
</tbody><tfoot><tr><th colspan="2">Búsquedas únicas</th><th><?= $number($total) ?></th><th>100 %</th></tr></tfoot></table></div>
<p>De los <?= $number($levels['complete']) ?> perfiles completos, <?= $number($search['directProfiles']) ?> tienen los seis datos declarados. Los demás incluyen notas o anuncios. Puedes filtrar cada grupo en <strong>Tabla dinámica</strong>.</p>
<?php if(!$search['coverage']):?><p class="warn">Cobertura de anuncios pendiente. Estos niveles pueden cambiar al recuperar las fichas.</p><?php endif ?>
</details>
<details><summary>Origen de los datos · ficha, notas y anuncios</summary><div class="scroll"><table data-guide="sources">
<thead><tr><th>Dato</th><th>Declarado por el cliente</th><th>Inferido de notas e historial</th><th>Observado en anuncios</th><th>Sin dato</th><th>Total</th></tr></thead>
<tbody>
<?php foreach(['type'=>'Tipo de inmueble','area'=>'Ubicación','price'=>$budget] as $field=>$title):?>
<tr><td><?= $title ?></td>
<?php foreach($search['sources'][$field] as $source=>$n):?><td><?= $field==='price'&&$source==='ad'?'No aplica':$number($n) ?></td><?php endforeach ?>
<td><strong><?= $number($total) ?></strong></td></tr>
<?php endforeach ?>
</tbody></table></div>
<p class="muted">Lee cada fila por separado. Cada búsqueda cuenta una vez por dato, de izquierda a derecha. El precio del anuncio nunca se usa como presupuesto.</p>
<?php if($search['open']):?><p>Ubicación declarada incluye <?= $search['open'] ?> búsquedas sin preferencia de barrio.</p><?php endif ?>
<?php if($search['conflicts']):?><p class="warn"><?= $search['conflicts'] ?> búsquedas con varios topes en las notas. Quedan sin dato hasta confirmar el valor.</p><?php endif ?>
</details>
<a href="#acciones-mercadeo">Ver acciones de Mercadeo →</a>
</div>
<div data-part="cruce" hidden><?php require __DIR__.'/mercados_perfiles_barrio.php'; ?></div>
<?php foreach(['tipo'=>'types','precio'=>'budgets'] as $slug=>$dataset):?>
<div data-part="<?= $slug ?>" hidden>
<h3><?= $slug==='tipo'?'Tipo de inmueble':$budget.' · rangos de tope en COP' ?></h3>
<div class="scroll"><table data-guide="bands"><thead><tr><th><?= $slug==='tipo'?'Tipo':'Rango' ?></th><th>Declarado</th><th>Inferido</th><?php if($slug==='tipo'):?><th>Observado</th><?php endif ?><th>Búsquedas</th><th>Participación</th></tr></thead><tbody>
<?php foreach($search[$dataset] as $title=>$counts):?>
<tr><td><?= $h($title) ?></td><td><?= $counts['direct'] ?></td><td><?= $counts['note'] ?></td><?php if($slug==='tipo'):?><td><?= $counts['ad'] ?></td><?php endif ?><td><?= $number($counts['count']) ?></td><td><?= number_format(100*$counts['count']/$total,1,',','.') ?> %</td></tr>
<?php endforeach ?>
</tbody></table></div></div>
<?php endforeach ?>
<?php foreach($attributesByPanel as $slug=>$fields):?>
<div data-part="<?= $slug ?>" hidden>
<h3><?= $slug==='precio'?'Presupuesto mínimo y condiciones':$panels[$slug] ?></h3>
<?php if(!$search['coverage']):?><p class="warn">Cruce con las fichas de inmuebles pendiente. Se conservan los datos del ticket.</p><?php endif ?>
<div class="scroll"><table data-guide="attributes">
<thead><tr><th>Característica</th><th>Ficha de solicitud</th><th>Notas e historial</th><th>Anuncio consultado</th><th>Sin dato</th></tr></thead>
<tbody>
<?php foreach(array_intersect_key($search['attributes'],array_flip($fields)) as $attribute):?>
<tr><td>
<?php if(!$attribute['values']):?><?= $h($attribute['title']) ?> · Pendiente
<?php else: uasort($attribute['values'],static fn($a,$b)=>$b['count']<=>$a['count']);?>
<details style="margin:0"><summary><?= $h($attribute['title']) ?></summary>
<div style="max-height:235px;overflow:auto"><table data-guide="values">
<tr><th>Valor</th><th>Ficha</th><th>Notas</th><th>Anuncio</th></tr>
<?php foreach($attribute['values'] as $value=>$counts):?>
<tr><td><?= $h($value) ?></td><td><?= $number($counts['direct']) ?></td><td><?= $number($counts['note']) ?></td><td><?= $number($counts['ad']) ?></td></tr>
<?php endforeach ?>
</table></div></details>
<?php endif ?>
</td>
<?php foreach(['direct','note','ad','missing'] as $key):?><td><?= $number($attribute[$key]) ?></td><?php endforeach ?>
</tr>
<?php endforeach ?>
</tbody></table></div>
<p class="muted">Cada búsqueda cuenta una vez. Las alternativas aparecen juntas. Las fichas de anuncios pueden haber cambiado desde la consulta.</p>
<?php if($slug==='plazo'):?><p>El plazo parte de la creación de la tarea. Verifica si la opción inmediata se asignó automáticamente antes de usarla.</p><?php endif ?>
</div>
<?php endforeach ?>
<div data-part="barrios" hidden>
<?php require __DIR__.'/mercados_barrios_resumen.php'; ?>
<?php if($search['zones']):?>
<details><summary>Barrios aceptados · una búsqueda puede mencionar varios</summary>
<p>Los conteos por barrio se superponen. Usa la tabla dinámica para contar búsquedas únicas.</p>
<div class="scroll" style="max-height:260px"><table data-guide="zones"><tr><th>Barrio</th><th>Búsquedas</th></tr>
<?php foreach($search['zones'] as $zone):?><tr><td><?= $h($zone['name']) ?></td><td><?= $zone['count'] ?></td></tr><?php endforeach ?>
</table></div></details>
<?php endif ?>
</div>

<?php endif ?>
<?php else:?>
<p class="warn">Búsquedas únicas, barrios y presupuestos pendientes de verificar en el detalle de la API. Consulta el desglose de tareas en la metodología.</p>
<?php endif ?>
<?php if(!empty($search['count'])):?>
<script>
(()=>{
 const root=document.getElementById('caracterizacion');
 const tabs=[...root.querySelectorAll('[data-demand]')];
 const params=new URL(location.href).searchParams;
 const form=document.getElementById('advisor-year');
 const input=document.createElement('input');
 input.type='hidden';input.name='panel';form.append(input);
 const uses=<?= json_encode($uses21,JSON_HEX_TAG) ?>;
 const guide=root.querySelector('#use21');
 function pick(name){
   if(!tabs.some(b=>b.dataset.demand===name))name='resumen';
   input.value=name;
   guide.hidden=!uses[name];
   guide.textContent=uses[name]?'Para Mercadeo · '+uses[name]:'';
   for(const tab of tabs)tab.setAttribute('aria-pressed',String(tab.dataset.demand===name));
   for(const part of root.querySelectorAll('[data-part]'))part.hidden=part.dataset.part!==name;
   for(const link of root.querySelectorAll('nav a.btn')){
     const dest=new URL(link.href);dest.searchParams.set('panel',name);link.href=dest.href;
   }
 }
 for(const tab of tabs)tab.onclick=()=>{
   pick(tab.dataset.demand);
   const dest=new URL(location.href);dest.searchParams.set('panel',input.value);history.replaceState(null,'',dest);
 };
 pick(params.get('panel'));
})();
</script>
<?php endif ?>
<details><summary>¿Cómo obtenemos y calculamos esta información?</summary>
<p>El detalle de conversión excluye captaciones, recaptaciones y duplicados. Para cada búsqueda se prioriza la ficha de su tarea más reciente del período. Si falta un dato se usan los indicios extraídos por la API de las notas e historial de sus tareas y después los datos del inmueble consultado. Los barrios y tipos alternativos se agrupan en una sola fila. Una consulta no confirma una preferencia.</p>
<p>La mediana separa topes declarados e inferidos en pesos. Solo se acepta un tope inferido distinto por búsqueda. En Ventas se exige un precio de compra identificable.</p>
<p>El resumen de tickets incluye todos los estados del tema seleccionado. Cada porcentaje divide las tareas de la categoría entre el total de tareas de la línea. Solo se muestran distribuciones que suman ese total.</p>
<?php if(isset($profile['tasks'])): $tasks=$profile['tasks'];?>
<h3>Actividad registrada · <?= $number($tasks) ?> tareas de <?= $sales?'venta':'arriendo' ?></h3>
<p class="muted">Una búsqueda puede generar varias tareas. El tipo puede venir del anuncio.</p>
<?php if($tasks):?>
<div class="profile-grid">
<?php foreach($profile['groups'] as $title=>$group): if($title==='Medio de la tarea')continue; ?>
<article><h3><?= $h($title) ?></h3>
<?php $rank=0;foreach($group as $category=>$n):if(++$rank===4):?><details><summary>Ver <?= count($group)-3 ?> más</summary><?php endif ?>
<div class="metric"><span><?= $h($category) ?></span><strong><?= $number($n) ?> · <?= number_format(100*$n/$tasks,1,',','.') ?> %</strong></div>
<progress aria-label="<?= $h($category) ?>" value="<?= $n ?>" max="<?= $tasks ?>"></progress>
<?php endforeach; if($rank>3):?></details><?php endif ?>
</article>
<?php endforeach ?>
</div>
<?php endif; else:?><p>Actividad por tarea pendiente de conciliación.</p><?php endif ?>
</details>
<?php endif ?>
</section>

<?php require __DIR__.'/mercados_comportamiento.php'; ?>
<?php require __DIR__.'/mercados_insatisfecha.php'; ?>
<?php require __DIR__.'/mercados_potencial.php'; ?>
<?php require __DIR__.'/mercados_acciones.php'; ?>

<?php require __DIR__.'/mercados_ayudas_demanda.php'; ?>
