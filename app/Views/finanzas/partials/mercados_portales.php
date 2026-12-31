<?php
use App\Services\MarketPortals;
$portalUrl=static fn($tab,$op=null,$cursor=0,$errors=false)=>'?'.http_build_query([
    'view'=>'markets','focus'=>'portals','portalTab'=>$tab,'line'=>$op??$line,'year'=>$year,'month'=>$m,
    'advisor'=>$selectedAdvisor,'cursor'=>$cursor,'errors'=>(int)$errors]).'#mercado-canales';
$pd=$portalReport['data']??[];
$pq=$portalReport['query']??[];
$fmtPortal=static function($value)use($h){
    if($value===null||$value===''||is_array($value))return '<span class="pending">Pendiente</span>';
    if(is_bool($value))return $value?'Sí':'No';
    return $h(str_replace('_',' ',(string)$value));
};
$pn=static fn($n)=>is_numeric($n)?number_format((float)$n,0,',','.'):$fmtPortal(null);
$pc=static fn($n)=>is_numeric($n)?'$ '.$pn($n):$fmtPortal(null);
$pt=static function($headers,$rows,$empty='Sin registros para esta consulta.')use($h){
    if(!$rows){echo '<p class="warn">'.$h($empty).'</p>';return;}
    echo '<div class="scroll"><table><thead><tr>';
    foreach($headers as $name)echo '<th>'.$h($name).'</th>';
    echo '</tr></thead><tbody>';
    foreach($rows as $cells)echo '<tr><td>'.implode('</td><td>',$cells).'</td></tr>';
    echo '</tbody></table></div>';
};
$cardsPortal=static function($fields,$record)use($pn,$h){
    echo '<div class="cards">';
    foreach($fields as $key=>$text)echo '<div class="card">'.$h($text).'<b>'.$pn($record[$key]??null).'</b></div>';
    echo '</div>';
};
$byLine=in_array($portalTab,['evaluacion','red','fachadas','origen','campanas','resultados','conciliacion','anuncios'],true);
$opTitle=$sales?'Ventas':'Arriendos';
if($portalTab==='red'){require __DIR__.'/mercados_relaciones.php';return;}
?>
<section id="mercado-canales">
<style>
#mercado-canales .pending{color:#8d4800;font-weight:600}
#mercado-canales .portal-nav{margin:14px 0;gap:6px}
#mercado-canales .portal-nav a{font-size:14px;background:#edf4f8;padding:8px 12px;border:0}
#mercado-canales .portal-nav a.active{background:#006d66;color:white}
#mercado-canales .scroll{max-height:56vh}
#mercado-canales th{position:sticky;top:0}
#mercado-canales h3{margin-top:16px}
</style>
<h2 class="market-period"><span class="market-heading-only">Mercado y publicidad</span><?= $byLine?$opTitle:'Empresa' ?></h2>
<nav aria-label="Operación de portales">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op=>$name): ?>
<a class="btn <?= $op===$line?'active':'' ?>" href="<?= $h($portalUrl($portalTab,$op,0,$portalErrors)) ?>"><?= $name ?></a>
<?php endforeach ?>
<?php if(!$byLine): ?><small>Datos compartidos por las dos líneas. No sumes ambas vistas.</small><?php endif ?>
</nav>
<nav class="portal-nav" aria-label="Consultas de portales">
<?php foreach(MarketPortals::TABS as $key=>$title): if($key==='red')continue; ?>
<a class="btn <?= $portalTab===$key?'active':'' ?>" <?= $portalTab===$key?'aria-current="page"':'' ?> href="<?= $h($portalUrl($key)) ?>"><?= $title ?></a>
<?php endforeach ?>
</nav>
<?php if($portalTab==='evaluacion'): require __DIR__.'/mercados_evaluacion.php'; elseif($portalTab==='fachadas'): require __DIR__.'/mercados_fachadas.php'; elseif($portalTab==='campanas'): ?>
<h3>¿Qué negocios generó cada campaña?</h3>
<p><b>Origen acreditado</b> · La primera interacción comprobable recibe el crédito. Los contactos posteriores son asistencias. Sin evidencia, el origen queda por confirmar.</p>
<?php $cardsPortal(['busquedas'=>'Búsquedas','confirmadas'=>'Origen confirmado','sin_confirmar'=>'Por confirmar','entregas'=>'Entregas vinculadas'],$pd['total']??[]); ?>
<p class="pending">El origen identifica el medio. El gasto real y los negocios por campaña están pendientes del vínculo con Comercial. No se atribuye a una campaña el costo completo del portal.</p>
<details><summary>¿Cómo se calcularán los resultados?</summary>
<p>Una oportunidad por necesidad. Una campaña de origen por oportunidad. Una captación por inmueble y ciclo. Cada contrato y cada gasto se cuentan una sola vez.</p>
<p>Separar propietarios, compradores y arrendatarios. Dividir la inversión ejecutada por las oportunidades calificadas o los cierres vinculados. Sin gasto verificable o sin denominador, el costo unitario queda pendiente.</p>
<p>Revisar los resultados a 30, 60 y 90 días, también a 180 y 365 en ventas. Usar el margen de SKC, sin tomar el valor comercial del inmueble como ingreso. Las asistencias no reciben crédito adicional.</p></details>
<?php elseif($portalTab==='pendientes'): ?>
<h3>Pendientes de cierre · Validación con Mercadeo</h3>
<p>Control de archivos y contratos. La confirmación de estos puntos requiere revisión del equipo.</p>
<ul>
<li>Completar contratos históricos y valor de Ciencuadras para validar costos por entrega.</li>
<li>Cargar los archivos de cada portal para medir visitas, contactos y costos.</li>
<li>Separar oportunidades de propietarios y búsquedas de clientes antes de atribuir resultados.</li>
<li>Completar la prueba de cuatro semanas antes de atribuir crecimiento al uso de destacados o ampliar el plan.</li>
<li>Conciliar el historial diario y las versiones de metas con la fase 7.</li>
</ul>
<?php elseif(!$pd): ?><p class="warn"><?= $h($portalReport['message']??'Datos pendientes.') ?></p>
<?php else: ?>
<p class="muted">Reportes Gerenciales · <?= isset($pq['desde'])?$h($pq['desde'].' a '.$pq['hasta']).' · El mes en curso es parcial.':'Último corte operativo, independiente del año y período elegidos.' ?> · Generado <?= $fmtPortal($pd['generado']??null) ?></p>
<?php $rowsPortal=[];
if($portalTab==='origen'): ?>
<h3>¿Qué canal originó cada búsqueda?</h3>
<?php $cardsPortal(['busquedas'=>'Búsquedas','confirmadas'=>'Origen confirmado','sin_confirmar'=>'Sin confirmar','sin_contacto'=>'Sin contacto','entregas'=>'Entregas vinculadas'],$pd['total']??[]); ?>
<p>El primer contacto puede diferir del medio registrado en la tarea. Las asistencias son participaciones adicionales y no se suman al primer origen.</p>
<?php foreach($pd['canales']??[] as $c){
    $rowsPortal[]=[$fmtPortal($c['canal']??null),$pn($c['primero']??null),$pn($c['por_tarea']??null),$pn($c['asiste']??null),
        $pn($c['estudios']??null),$pn($c['aprobadas']??null),$pn($c['entregas']??null),$pn($c['sin_confirmar']??null),
        $pc($c['costo_por_busqueda']??null),$pc($c['costo_por_entrega']??null)];
}
$pt(['Canal','Primer origen','Por tarea','Asistencias','Estudios','Aprobadas','Entregas','Sin confirmar','COP / búsqueda','COP / entrega'],$rowsPortal); ?>
<small>Costos devueltos por Reportes. Un contrato compartido no representa inversión exclusiva de la línea. Los contratos incompletos impiden validar el costo histórico.</small>
<?php elseif($portalTab==='cupos'): ?>
<h3>¿Cuánto se contrató y qué queda disponible?</h3>
<p>Contratación anual · Primero revise cupos simultáneos libres, publicaciones vigentes y contactos por anuncio. Los ascensos se consumen por uso. El pago anticipado, trimestral o mensual afecta la caja. Evalúe el costo del contrato y sus resultados acumulados al renovar, sin sumar de nuevo las cuotas.</p>
<?php foreach($pd['contratos']??[] as $c): ?>
<h3><?= $fmtPortal($c['nombre']??$c['portal']??null) ?> · <?= $fmtPortal($c['plan']??null) ?></h3>
<p><?= $fmtPortal($c['estado']??null) ?> · <?= $fmtPortal($c['inicio']??null) ?> a <?= $fmtPortal($c['fin']??null) ?> · Cobro informado <?= $fmtPortal($c['cobro']??null) ?> · Importe registrado <?= $pc($c['costo']??null) ?> · Equivalente mensual <?= $pc($c['costo_mensual']??null) ?></p>
<?php $rowsPortal=[];
foreach($c['productos']??[] as $item){
    $used=$item['usados']??null;$cap=$item['contratados']??null;
    $rowsPortal[]=[$fmtPortal($item['producto']??null),$fmtPortal($item['ciclo']??null),$pn($cap),$pn($used),$pn($item['libres']??null),
        $pn($item['exceso']??null),is_numeric($used)&&is_numeric($cap)&&$cap>0?number_format(100*$used/$cap,1,',','.').' %':$fmtPortal(null),
        $fmtPortal($item['fuente']??null),$fmtPortal($item['fecha']??null)];
}
$pt(['Producto','Ciclo','Contratados','Usados','Libres','Exceso','Uso','Fuente','Corte'],$rowsPortal);endforeach;
if(empty($pd['contratos']))echo '<p class="warn">Contratos pendientes de registro o verificación.</p>'; ?>
<details><summary>Asignación interna y activación automática</summary>
<?php $rowsPortal=[];
foreach($pd['productos']??[] as $c)$rowsPortal[]=[$fmtPortal($c['portal']??null),$fmtPortal($c['producto']??null),$pn($c['limite_interno']??null),$pn($c['asignados']??null),$pn($c['marcados']['publicos']??null),$pn($c['solicitudes_pendientes']??null),$fmtPortal($c['estado']??null)];
$pt(['Portal','Producto','Límite interno','Asignados','Públicos marcados','Solicitudes pendientes','Estado'],$rowsPortal);
$rowsPortal=[];
foreach($pd['activacion_automatica']??[] as $c)$rowsPortal[]=[$fmtPortal($c['clave']??null),$pn($c['enviados']??null),$pn($c['confirmados']??null),$pn($c['rechazados']??null),$pn($c['en_revision']??null)];
$pt(['Producto','Enviados','Confirmados','Rechazados','En revisión'],$rowsPortal); ?>
</details>
<?php elseif($portalTab==='resultados'): ?>
<h3>¿Qué alcance y contactos acreditan los archivos de cada portal?</h3>
<p>Los contactos se filtran por operación. Visitas e impresiones son de la empresa. El costo por contacto de la línea requiere inversión distribuida.</p>
<?php $hasMetrics=false;
foreach($pd['portales']??[] as $c){
    $load=$c['carga']??[];
    $missing=implode(', ',array_filter($load['pendientes']??[],'is_string'));
    $status=$fmtPortal($load['estado']??null).($missing?' · '.$h($missing):'');
    if(($load['estado']??null)==='sin_carga')$c=array_intersect_key($c,['portal'=>1,'nombre'=>1]);
    foreach(['impresiones','visitas','contactos','personas'] as $field)if(is_numeric($c[$field]??null))$hasMetrics=true;
    $rowsPortal[]=[$fmtPortal($c['nombre']??$c['portal']??null),$pn($c['impresiones']??null),$pn($c['visitas']??null),$pn($c['contactos']??null),$pn($c['personas']??null),$pn($c['personas_en_otro_portal']??null),$pc(!empty($c['costo_distribuido'])?($c['costo']??null):null),$pc(!empty($c['costo_distribuido'])?($c['costo_por_contacto']??null):null),$status];
}
if(!$hasMetrics)echo '<p class="warn">Pendiente de carga de archivos de los portales para este período. No equivale a cero contactos.</p>';
if($rowsPortal)$pt(['Portal','Impresiones','Visitas web','Contactos','Personas','También en otro portal','Costo COP','COP / contacto','Carga y meses pendientes'],$rowsPortal);
$cardsPortal(['personas'=>'Personas distintas','personas_en_varios_portales'=>'En varios portales'],$pd); ?>
<?php elseif($portalTab==='lectura'): ?>
<h3>¿Qué anuncios se pudieron verificar en cada portal?</h3>
<p>Una lectura parcial o fallida puede conservar datos anteriores. Comprueba la fecha de la última lectura válida antes de interpretar ausencias.</p>
<?php foreach($pd['portales']??[] as $c){
    $read=$c['lectura_valida']??[];
    $rowsPortal[]=[$fmtPortal($c['nombre']??$c['portal']??null),$fmtPortal($c['estado']??null),$fmtPortal($c['ultimo_intento']['resultado']??null),$fmtPortal($read['fecha']??null),$fmtPortal($read['cobertura']??null),$pn($read['anuncios']??null),$pn($read['sin_comprobar']??null),$pn($c['duplicados']['inmuebles']??null),$pn($c['clases']['no_visible']??null),$pn($c['clases']['precio_distinto']??null)];
}
$pt(['Portal','Estado','Último intento','Lectura válida','Cobertura','Anuncios','Sin comprobar','Duplicados','No visibles','Precio distinto'],$rowsPortal); ?>
<?php elseif($portalTab==='conciliacion'): ?>
<h3>¿El registro de publicación coincide con el inventario elegible?</h3>
<p><b><?= $pn($pd['inventario']['operaciones_elegibles'][$line]??null) ?></b> operaciones elegibles de <?= $opTitle ?>. Un inmueble mixto puede participar en ambas líneas. No sumes operaciones ni portales para obtener inmuebles únicos.</p>
<?php foreach($pd['portales']??[] as $c){
    $ops=$c['por_operacion'][$line]??null;
    $classes=$ops['clases']??$ops;
    if(!is_array($classes))$classes=['Total'=> $ops];
    foreach($classes as $cls=>$n)if(!is_array($n))$rowsPortal[]=[$fmtPortal($c['nombre']??$c['portal']??null),$fmtPortal($cls),$pn($n),$fmtPortal($c['estado']??null),$fmtPortal($c['ultima_confirmacion']??null)];
}
$pt(['Portal','Clasificación','Cantidad','Registro','Última confirmación'],$rowsPortal,'Desglose de inventario pendiente.'); ?>
<?php elseif($portalTab==='anuncios'): ?>
<h3>¿Qué anuncios requieren revisión?</h3>
<?php if(isset($pd['totales']))$cardsPortal(['empresa'=>'Empresa','arriendo'=>'Arriendo','venta'=>'Venta','sin_identificar'=>'Sin identificar'],$pd['totales']); ?>
<small>Los mixtos figuran en ambas líneas. Usa el total de empresa para contar sin duplicarlos.</small>
<nav><a class="btn <?= !$portalErrors?'active':'' ?>" href="<?= $h($portalUrl('anuncios')) ?>">Todos</a>
<a class="btn <?= $portalErrors?'active':'' ?>" href="<?= $h($portalUrl('anuncios',$line,0,true)) ?>">Solo errores</a></nav>
<?php [$items,$unknown]=MarketPortals::ads($pd['anuncios']??[],$line);
$next=(int)($pd['paginacion']['siguiente_cursor']??0); ?>
<p><?= count($items) ?> anuncios de <?= $opTitle ?> en este bloque de <?= count($pd['anuncios']??[]) ?> registros recibidos · <?= $unknown ?> sin operación verificable. Reportes filtra la operación antes de paginar.</p>
<?php foreach($items as $c)$rowsPortal[]=[$fmtPortal($c['portal']??null),$fmtPortal($c['codigo']??$c['ref']??null),$fmtPortal($c['variante']??null),$fmtPortal($c['estado_deseado']??null),$fmtPortal($c['estado_registrado']??null),$fmtPortal($c['estado_observado']??null),$fmtPortal($c['causa_rechazo']??'—'),$fmtPortal($c['cambio_sin_enviar']??null),$fmtPortal($c['fecha_confirmacion']??null)];
$pt(['Portal','Inmueble','Variante','Deseado','Registrado','Observado','Motivo de rechazo','Cambio sin enviar','Confirmación'],$rowsPortal,'Sin anuncios de esta línea en el bloque.'); ?>
<?php if($portalCursor): ?><a class="btn" href="<?= $h($portalUrl('anuncios',$line,0,$portalErrors)) ?>">Primer bloque</a><?php endif ?>
<?php if($next>$portalCursor): ?><a class="btn" href="<?= $h($portalUrl('anuncios',$line,$next,$portalErrors)) ?>">Siguiente bloque</a><?php endif ?>
<?php endif;endif ?>
<hr>
<?php if(!empty($canDiagnose)): ?><a href="<?= $h($to('markets').'&focus=portal-history#portales') ?>">Diagnóstico anterior y PDF por tareas</a> ·<?php endif ?>
<a href="<?= $h($to('marketing')) ?>">Plan de publicidad</a>
</section>
