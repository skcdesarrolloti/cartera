<?php
use App\Services\MarketPilot;
$pilotYear??=max($year,MarketPilot::YEAR);
$pilotGoals??=MarketPilot::goals($line);
$pilotStatus??='';
$pilotVersion??=0;
$pilotName=$sales?'Ventas':'Arriendos';
$pilotLink=static fn($focus,$op,$anchor)=>'?'.http_build_query(['view'=>'markets','focus'=>$focus,'year'=>$pilotYear,'month'=>$m,'line'=>$op]).'#'.$anchor;
$goal24=static fn($k)=>isset($pilotGoals[$k])?number_format($pilotGoals[$k],is_float($pilotGoals[$k])?2:0,',','.'): 'Por definir';
$score24=!empty($reviewOnly);
?>
<details id="<?= $score24?'pilot24':'campaigns24' ?>">
<summary>2.4 · <?= $score24?'KPI de campañas y colocación':'Campañas y estrategias por barrio' ?> · <?= $pilotName ?> · <?= $pilotYear ?></summary>
<?php if($pilotStatus==='unavailable'): ?>
<p>No se pudieron leer las metas guardadas. Vuelve a consultar.</p>
<?php else: ?>
<p>Metas por campaña · <?= $pilotVersion?'Versión '.$pilotVersion:'Propuesta inicial' ?> · <?= $goal24('days') ?> días · <?= $goal24('impressions') ?> impresiones · <?= $goal24('clients') ?> clientes y <?= $goal24('owners') ?> propietarios calificados · <?= $goal24('captures') ?> <?= $pilotGoals['captures']===1?'captación':'captaciones' ?>.</p>
<?php if(!$score24): ?>
<?php if($pilotYear===MarketPilot::YEAR): ?>
<?php if(!$sales): ?>
<h3>Potencial comercial demostrado · estrategias propuestas</h3>
<div class="scroll"><table><thead><tr><th>Estrategia</th><th>Acción de Mercadeo</th><th>Seguimiento</th></tr></thead><tbody>
<?php foreach([
['Penetrar estratos altos','Probar Crespo y Manga en estrato 5. En Bocagrande, validar demanda y rotación de estrato 6 antes de ampliar.','Participación por estrato y días en vitrina'],
['Elevar el canon por m²','Probar apartamentos de 47 a 60 m² en Manga y alrededor de 83 m² en Crespo. Verificar área, estrato y amoblamiento.','Canon contratado por m²'],
['Sostener volumen','Buscar apartamentos en Ternera, El Campestre y Paseo Bolívar.','Entregas y canon mensual'],
['Diversificar','Separar campañas de locales, oficinas y bodegas por uso y superficie.','Captaciones y negocios por tipo'],
['Reducir días en vitrina','Generar contactos desde la publicación y revisar anuncios sin respuesta.','Días hasta entrega'],
['Expandir cobertura','Contrastar barrios con poca exposición y zonas con entregas comparables antes de ampliar la pauta.','Oportunidades calificadas por campaña']
] as $row24): ?><tr><?php foreach($row24 as $cell24): ?><td class="wrap"><?= $h($cell24) ?></td><?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
<h3>Demanda invisible · campañas piloto</h3>
<?php endif ?>
<div class="scroll"><table><thead><tr><th>Barrio</th><th>Tipo</th><th>Acción de Mercadeo</th></tr></thead><tbody>
<?php foreach(MarketPilot::CAMPAIGNS[$line] as [$zone24,$type24,$action24]): ?>
<tr><td><?= $h($zone24) ?></td><td><?= $h($type24) ?></td><td class="wrap"><?= $h($action24) ?></td></tr>
<?php endforeach ?>
</tbody></table></div>
<p>Probar un formulario de interés para <?= $sales?'compradores':'arrendatarios' ?> y otro para propietarios. Registrar barrio principal, alternativas, tipo, área, estrato, amoblamiento, presupuesto y plazo. Confirmar contacto y necesidad antes de calificar. Comparar con otra zona de exposición similar. Sin publicar ofertas ficticias.</p>
<?php if(!$sales): ?>
<p><b>Objetivo de valor</b> · Contrastar apartamentos de estratos 5 y 6 con los de 3 y 4 del mismo tipo y amoblamiento. Priorizar donde suba el canon por m² sin alargar la colocación. Verificar el estrato de cada ficha y explorar también casas, locales, oficinas y bodegas por separado en el 2.4.</p>
<?php endif ?>
<p>Propuestas para validar con el histórico de enero a noviembre de 2026. Sin pauta activada. Medir visitas y negocios a 30, 60 y 90 días desde cada oportunidad.</p>
<?php else: ?><p>Barrios de este año pendientes de selección.</p><?php endif ?>
<a href="<?= $h($pilotLink('review',$line,'pilot24')) ?>">Ver y editar metas del piloto →</a>
<?php else: ?>
<nav aria-label="KPI por línea"><?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $op24=>$name24): ?>
<a class="btn <?= $line===$op24?'active':'' ?>" href="<?= $h($pilotLink('review',$op24,'pilot24')) ?>"><?= $name24 ?></a>
<?php endforeach ?></nav>
<?php if($pilotStatus==='saved'&&$pilotVersion): ?><p role="status">Metas guardadas.</p>
<?php elseif($pilotStatus==='failed'): ?><p class="warn">No se guardaron las metas. Actualiza y verifica los valores y la versión.</p><?php endif ?>
<div class="scroll"><table><thead><tr><th>Indicador</th><th>Cómo se calcula por campaña</th><th>Meta</th><th>Resultado</th></tr></thead><tbody>
<?php foreach([
['Eficacia','Mínimo entre cumplimiento de clientes y de propietarios calificados, en porcentaje.','≥ '.$goal24('efficacy').' %'],
['Eficiencia','Gasto real dividido por oportunidades calificadas únicas. Menor es mejor.',isset($pilotGoals['cost'])?'≤ $ '.$goal24('cost'):'Tope COP por definir'],
['Efectividad','Captaciones únicas vinculadas ÷ oportunidades calificadas de propietarios × 100.','≥ '.$goal24('conversion').' %'],
['Productividad','Captaciones únicas ÷ campañas ejecutadas.','≥ '.$goal24('captures')]
] as [$name24,$formula24,$target24]): ?>
<tr><td><?= $name24 ?></td><td class="wrap"><?= $formula24 ?></td><td><?= $target24 ?></td><td>Pendiente API</td></tr>
<?php endforeach ?>
</tbody></table></div>
<p>Asignar cada oportunidad a una sola campaña de origen. Sin base no hay calificación. Las metas de piloto no se suman al presupuesto del 1.1 ni cambian Compensación.</p>
<?php if(!$sales): ?>
<p><b>Control de valor</b> · Aumento de la mediana del canon contratado por m² frente al mismo período del año anterior, por tipo, estrato y amoblamiento. Meta <?= isset($pilotGoals['uplift'])?$goal24('uplift').' %':'por definir' ?>. Pendiente de vincular los contratos y las áreas del cierre.</p>
<?php endif ?>
<?php $edit24=!empty($manager)&&!empty($actor); if($edit24): ?>
<form method="post" action="<?= $h($pilotLink('review',$line,'pilot24')) ?>">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="pilotVersion" value="<?= $pilotVersion ?>">
<h3>Editar metas de <?= $pilotName ?> · <?= $pilotYear ?></h3>
<p>Aplica a todas las campañas piloto de esta línea en el año. Los campos opcionales vacíos quedan por definir.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:12px">
<?php foreach(array_intersect_key($pilotGoals,MarketPilot::FIELDS) as $field24=>$value24):
[$label24,$default24,$max24]=MarketPilot::FIELDS[$field24];
$step24=in_array($field24,['efficacy','conversion','uplift'],true)?'0.01':'1'; ?>
<label><?= $h($label24) ?><?= $default24===null?' · opcional':'' ?><input style="display:block;width:100%" type="number" name="pilot24[<?= $field24 ?>]" value="<?= $h((string)$value24) ?>" min="<?= $step24 ?>" max="<?= $max24 ?>" step="<?= $step24 ?>" <?= $default24===null?'':'required' ?>></label>
<?php endforeach ?>
</div>
<?php endif ?>
<?php if(!$sales): ?>
<h3>Potencial demostrado · apartamentos para vivienda · <?= $pilotYear ?></h3>
<p>Propuesta inicial basada en enero a noviembre de 2026. La participación suma los estratos 5 y 6 sobre todas las entregas residenciales de apartamentos. El 2.4 presenta cada estrato separado. En días, menor es mejor. Medición automática pendiente de la API.</p>
<div class="scroll"><table><thead><tr><th>Indicador</th><th>Mínimo</th><th>Objetivo</th><th>Superior</th></tr></thead><tbody>
<?php foreach(MarketPilot::LEASE_TARGETS as $id24=>$config24): ?>
<tr><td><?= $h($config24[0]) ?></td>
<?php foreach([1=>'Mínimo',2=>'Objetivo',3=>'Superior'] as $n24=>$level24): $key24=$id24.'_'.$n24; ?>
<td><?php if($edit24): ?><input type="number" style="width:110px" aria-label="<?= $h($config24[0].' · '.$level24) ?>" name="pilot24[<?= $key24 ?>]" min="1" max="<?= $config24[4] ?>" required value="<?= (int)$pilotGoals[$key24] ?>"><?php else: ?><?= $goal24($key24) ?><?php endif ?></td>
<?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
<?php endif ?>
<?php if($edit24): ?><button type="submit">Guardar metas · <?= $pilotName ?></button>
</form>
<?php endif ?>
<?php endif ?>
<?php endif ?>
</details>
