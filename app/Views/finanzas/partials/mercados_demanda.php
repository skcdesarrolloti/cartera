<?php
$number=static fn($n)=>number_format($n,0,',','.');
$label=$sales?'Ventas':'Arriendos';
$search=$profile['search']??null;
$closed=$cut && $m<=$cut;
$range=$m?$months[$m]:($cut && $cut<12?'Enero a '.mb_strtolower($months[$cut]):'Todo el año');
$budget=$sales?'Precio de compra':'Canon mensual';
if(!$closed){
    $lastClose=(new \DateTimeImmutable('first day of this month',new \DateTimeZone('America/Bogota')))->modify('-1 month');
    $refYear=(int)$lastClose->format('Y');
    if($m>(int)$lastClose->format('n'))$refYear--;
    $refMonth=$m?:($refYear===(int)$lastClose->format('Y')?(int)$lastClose->format('n'):12);
    $refLabel=$m?$months[$m]:'Enero a '.mb_strtolower($months[$refMonth]);
    $refQuery=['view'=>'markets','focus'=>'demand','line'=>$line,'year'=>$refYear,'month'=>$m];
}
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
<nav class="market-operation" aria-label="Tipo de negocio">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $key=>$name):?>
<a class="btn <?= $line===$key?'active':'' ?>" <?= $line===$key?'aria-current="page"':'' ?> href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','line'=>$key,'year'=>$year,'month'=>$m,'advisor'=>$selectedAdvisor])) ?>#caracterizacion"><?= $name ?></a>
<?php endforeach ?>
<strong><?= $h($range) ?> <?= $year ?></strong>
</nav>
<h2 class="market-heading-only">2.1 Caracterización de la demanda</h2>
<?php $panels=['contexto'=>'2.1.1 Generalidades','resumen'=>'2.1.2 Resumen','historico'=>'2.1.3 Histórico y evolución','cruce'=>'2.1.4 Tabla dinámica','calidad'=>'2.1.5 Calidad de la información']; ?>
<p>El perfil describe lo que busca el cliente. <a href="?view=markets&amp;focus=inventory&amp;line=<?= $line ?>&amp;year=<?= $year ?>&amp;month=<?= $m ?>#inventario">3.1 Consultar la composición del inventario</a></p>
<nav class="demand-nav" aria-label="Componentes de la demanda">
<?php foreach($panels as $slug=>$title):?><button type="button" data-demand="<?= $slug ?>" aria-pressed="<?= $slug==='resumen'?'true':'false' ?>"><?= $title ?></button><?php endforeach ?>
</nav>
<div data-part="contexto" hidden>
<h3>¿Qué es la caracterización de la demanda y para qué sirve?</h3>
<p><b>Tipo de negocio.</b> En Arriendos se estudia a quienes buscan arrendar. En Ventas se estudia a quienes buscan comprar. Un anuncio mixto no genera por sí solo dos búsquedas. Compara el canon mensual y el precio total de compra por separado.</p>
<p><b>Definición.</b> Identificamos qué inmueble busca cada cliente, dónde lo necesita, qué condiciones requiere y cuánto puede pagar.</p>
<p><b>Alcance.</b> Incluimos búsquedas de arriendo y compra de los distintos medios, con o sin negocio. Una búsqueda puede tener varias tareas, anuncios y barrios alternativos. El resumen la cuenta una sola vez dentro de su línea y período.</p>
<p><b>Objetivo.</b> Orientar la captación y las campañas hacia las necesidades de los clientes, anticipar plazos y reducir las oportunidades que perdemos por falta de opciones adecuadas.</p>
<p><b>¿Por qué importa?</b> Mercadeo puede elegir a qué propietarios contactar y qué ofrecer a los interesados. El tipo, ubicación, estrato, área y distribución describen el inmueble. El presupuesto delimita el precio y la urgencia indica cuándo actuar. Verifica los indicios de notas y anuncios antes de decidir una inversión.</p>
</div>
<?php require __DIR__.'/mercados_resumen21.php';
$total=$closed?(int)($search['count']??0):0;
if($total):
$labels=['direct'=>'Declarado','note'=>'Inferido','ad'=>'Observado','missing'=>'Sin dato'];
?>
<div data-part="cruce" hidden><?php require __DIR__.'/mercados_perfiles_barrio.php'; ?></div>
<div data-part="calidad" hidden>
<?php if(!empty($manager)&&empty($personalLine))require __DIR__.'/seguimiento21.php'; ?>
<div data-report-market="fichas"></div>
<p class="muted">Reportes Gerenciales · Consulta del <?= (new DateTimeImmutable('now',new DateTimeZone('America/Bogota')))->format('d/m/Y H:i') ?> en Bogotá. Detalle de la línea seleccionada en meses cerrados.</p>
<?php $levels=$search['levels'];$physicalTotal=$levels['complete']+$levels['partial']; ?>
<h3>Niveles de caracterización · <?= $number($physicalTotal) ?> con los cinco datos físicos · <?= $number($levels['complete']) ?> de ellas con presupuesto</h3>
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
<?php if(!empty($manager)&&!empty($search['review21']))require __DIR__.'/parciales21.php'; ?>
<p>De los <?= $number($levels['complete']) ?> perfiles completos, <?= $number($search['directProfiles']) ?> tienen los seis datos en la ficha. Los demás incluyen notas o anuncios. Puedes filtrar cada grupo en <strong>Tabla dinámica</strong>.</p>
<?php if(!$search['coverage']):?><p class="warn">Cobertura de anuncios pendiente. Estos niveles pueden cambiar al recuperar las fichas.</p><?php endif ?>
<h3>Origen de los datos · ficha, notas y anuncios</h3><div class="scroll"><table data-guide="sources">
<thead><tr><th>Dato</th><th>Registrado en ficha</th><th>Inferido de notas e historial</th><th>Observado en anuncios</th><th>Sin dato</th><th>Total</th></tr></thead>
<tbody>
<?php foreach(['type'=>'Tipo de inmueble','area'=>'Ubicación','price'=>$budget] as $field=>$title):?>
<tr><td><?= $title ?></td>
<?php foreach($search['sources'][$field] as $source=>$n):?><td><?= $field==='price'&&$source==='ad'?'No aplica':$number($n) ?></td><?php endforeach ?>
<td><strong><?= $number($total) ?></strong></td></tr>
<?php endforeach ?>
<?php foreach(\App\Services\MarketDemandAttributes::fields($sales) as $key21=>$name21):
$dist21=array_fill_keys(['direct','note','ad','missing'],0);
foreach($search['crosses'] as $item21)$dist21[$item21[$key21][1]]+=$item21['count']; ?>
<tr><td><?= $h($name21) ?></td><?php foreach($dist21 as $value21):?><td><?= $number($value21) ?></td><?php endforeach ?><td><?= $number($total) ?></td></tr>
<?php endforeach ?>
</tbody></table></div>
<p class="muted">Lee cada fila por separado. Cada búsqueda cuenta una vez por dato, de izquierda a derecha. El precio del anuncio nunca se usa como presupuesto.</p>
<?php if($search['open']):?><p>Ubicación declarada incluye <?= $search['open'] ?> búsquedas sin preferencia de barrio.</p><?php endif ?>
<?php if($search['conflicts']):?><p class="warn"><?= $search['conflicts'] ?> búsquedas con varios topes en las notas. Quedan sin dato hasta confirmar el valor.</p><?php endif ?>
<h3>¿Cómo obtenemos y calculamos esta información?</h3>
<p>El detalle de conversión excluye captaciones, recaptaciones y duplicados. Para cada búsqueda se prioriza la ficha de su tarea más reciente del período. Si falta un dato se usan los indicios extraídos por la API de las notas e historial de sus tareas y después los datos del inmueble consultado. Los barrios y tipos alternativos se agrupan en una sola fila. Una consulta no confirma una preferencia.</p>
<p>La comparación histórica utiliza el mismo criterio de cinco datos físicos y un tope. Una superficie indicada solo como rango se puede consultar por sus límites en la tabla. El registro directo indica procedencia de la ficha, sin acreditar por sí mismo la confirmación del cliente.</p>
</div>
<?php else: ?>
<?php foreach(['cruce','calidad'] as $panel21): ?>
<div data-part="<?= $panel21 ?>" hidden><?php if($panel21==='calidad'&&!empty($manager)&&empty($personalLine))require __DIR__.'/seguimiento21.php'; ?><p><?= !$closed?'El período aún no tiene cierre. El detalle se habilita al cerrar el mes. Consulta el avance provisional en Histórico y evolución.':'Sin búsquedas verificables para el período y tipo de negocio seleccionados.' ?></p></div>
<?php endforeach; endif ?>
<script>
(()=>{
 const root=document.getElementById('caracterizacion');
 const tabs=[...root.querySelectorAll('[data-demand]')];
 const params=new URL(location.href).searchParams;
 const form=document.getElementById('advisor-year');
 const input=document.createElement('input');
 input.type='hidden';input.name='panel';form?.append(input);
 function pick(name){
   if(!tabs.some(b=>b.dataset.demand===name))name='resumen';
   input.value=name;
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
</section>

<?php require __DIR__.'/mercados_comportamiento.php'; ?>
<?php require __DIR__.'/mercados_insatisfecha.php'; ?>
<?php require __DIR__.'/mercados_potencial.php'; ?>
<?php require __DIR__.'/mercados_oferta_detalle.php'; ?>
<?php require __DIR__.'/mercados_acciones.php'; ?>

<?php require __DIR__.'/mercados_ayudas_demanda.php'; ?>
