<section id="acciones-mercadeo" hidden>
<h2>Acciones de Mercadeo · <?= $label ?> · <?= $h($range) ?> <?= $year ?></h2>
<nav aria-label="Línea de acciones">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $key=>$name):?>
<a class="btn <?= $line===$key?'active':'' ?>" href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','line'=>$key,'year'=>$year,'month'=>$m])) ?>#acciones-mercadeo"><?= $name ?></a>
<?php endforeach ?>
<a href="#caracterizacion">Volver al 2.1</a>
<a href="<?= $h($to('markets','#acuerdos')) ?>">Seguimiento de compromisos</a>
</nav>
<?php
$notice=['saved'=>'Tarea registrada para el mes de vencimiento.','existing'=>'Ya existe una tarea pendiente con este texto y origen.','error'=>'No se pudo registrar. Verifica acción, responsable y fecha.','unavailable'=>'No se pudo consultar el registro de compromisos.'];
if(isset($notice[$taskStatus??''])):?><p role="status" class="warn"><?= $notice[$taskStatus] ?></p><?php endif ?>
<?php if($closed&&!empty($search['count'])):
$proposals=[];
foreach($search['districts'] as $district){
    $top=$district['types'][0];
    $band=$top['bands'][0];
    $zone=$district['name'];
    $evidence=$top['count'].' de '.$district['count'].' búsquedas asociadas a '.$top['name'];
    if(!$district['note']&&!$district['direct'])$action='Confirmar si el cliente acepta otros inmuebles en la zona.';
    elseif($top['missing'])$action='Validar el tipo con Comercial antes de segmentar.';
    elseif(!$top['priced'])$action='Solicitar el tope de '.mb_strtolower($budget).' y la fecha prevista.';
    else{
        $evidence.=' · '.$band['count'].' de '.$top['priced'].' topes en '.$band['name'];
        $action='Validar barrio, tipo y rango con un formulario antes de pautar.';
    }
    $proposals[]=[$zone,$evidence,$action];
}
$priorities=[
    ['Valor promedio','Probar una campaña para propietarios de inmuebles de mayor valor y comparar el resultado con el presupuesto.',$sales?'Precio medio vendido':'Canon medio entregado'],
    ['Volumen','Probar anuncios por tipo y zona con demanda repetida. Confirmar qué alternativas aceptaría cada interesado.','Oportunidades calificadas y cierres'],
    ['Estratos 5 y 6','Validar la preferencia de estrato y probar captación de propietarios en las zonas confirmadas.','Participación de estratos 5 y 6 en captaciones'],
    ['Ventas','Separar campañas para inversión y vivienda propia. Confirmar financiación y tope de compra.','Compradores calificados, ofertas y ventas'],
    ['Diversificación','Separar locales, oficinas y bodegas. Preguntar uso y área antes de promocionar.','Captaciones comerciales calificadas'],
    ['Calidad de datos','Solicitar barrios alternativos, presupuesto y urgencia en el primer contacto.','Porcentaje de búsquedas con ficha completa']
];
?>
<h3 style="margin-top:20px">2.1 · Estrategias propuestas</h3>
<p>Las propuestas se basan en el período consultado. Solo las tareas guardadas generan compromisos.</p>
<div class="scroll"><table><thead><tr><th>Objetivo</th><th>Acción propuesta</th><th>Cómo medirla</th></tr></thead><tbody>
<?php foreach($priorities as [$goal,$action,$metric]):if(!$sales&&$goal==='Ventas')continue;?>
<tr><td><?= $goal ?></td><td class="wrap"><?= $action ?></td><td class="wrap"><?= $metric ?></td></tr>
<?php endforeach ?>
</tbody></table></div>
<details><summary>Acciones por barrio · <?= count($proposals) ?> zonas</summary>
<div class="scroll" style="max-height:340px"><table><tr><th>Barrio</th><th>Señal del período</th><th>Acción</th></tr>
<?php foreach($proposals as [$zone,$evidence,$action]):?><tr><td><?= $h($zone) ?></td><td class="wrap"><?= $h($evidence) ?></td><td class="wrap"><?= $h($action) ?></td></tr><?php endforeach ?>
</table></div></details>
<?php else:?><p>Sin base cerrada para generar recomendaciones del 2.1.</p><?php endif ?>
<?php if(!empty($manager)&&!empty($mayUpdate)&&($taskStatus??'')!=='unavailable'):?>
<details><summary>Registrar tarea de Mercadeo · origen 2.1</summary>
<form method="post" action="#acciones-mercadeo">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
<?php if(isset($priorities)):?>
<label>Partir de una propuesta<select id="task-template"><option value="">Escribir otra acción</option>
<?php foreach($priorities as [$goal,$action,$metric]):if(!$sales&&$goal==='Ventas')continue;?>
<option value="<?= $h($action.' Indicador · '.$metric.'.') ?>"><?= $goal ?></option>
<?php endforeach ?>
<?php foreach($proposals as [$zone,$evidence,$action]):?>
<option value="<?= $h($zone.' · '.$action) ?>"><?= $h($zone) ?></option>
<?php endforeach ?>
</select></label>
<?php endif ?>
<label>Acción, zona, indicador y meta<textarea id="task-action" name="marketTask[action]" maxlength="440" required></textarea></label>
<script>document.getElementById('task-template')?.addEventListener('change',event=>{
 const field=document.getElementById('task-action');
 if(!field.value||window.confirm('¿Reemplazar el borrador de la tarea?'))field.value=event.target.value;
});</script>
<div class="board-form"><label>Responsable<input name="marketTask[owner]" required maxlength="100"></label>
<label>Fecha límite<input type="date" name="marketTask[due]" required min="<?= min($marketYears) ?>-01-01" max="<?= max($marketYears) ?>-12-31"></label>
<button>Guardar tarea</button></div>
<small>Se registra en el mes de vencimiento con la línea y el período de origen.</small>
</form></details>
<?php endif ?>
<h3 style="margin-top:20px">Tareas del período y pendientes anteriores</h3>
<?php if(empty($actionRows)):?><p>Sin tareas visibles para este filtro.</p><?php endif ?>
<?php foreach($actionRows??[] as $entry):?>
<p><strong><?= $h($entry['estado']) ?></strong> · <?= $h($entry['responsable']) ?> · <?= $h($entry['plazo']) ?><br><?= $h($entry['accion']) ?></p>
<?php endforeach ?>
</section>
