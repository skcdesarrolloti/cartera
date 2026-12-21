<?php
$flow=$panel['totals'];
$until=mb_strtolower(\App\Services\AdvisorReview::MONTHS[$panel['end']]);
$renderFlow=static function($label,$counts,$goal=null)use($h){
    [$first,$second]=\App\Services\PrecaptureFlow::rates($counts);
    $fmt=static fn($v)=>$v===null?'—':$v;
    ?>
    <tr><th scope="row"><?= $h($label) ?></th>
    <td><?= $fmt($counts['total']) ?></td><td><?= $fmt($counts['convertidas']) ?></td>
    <td><?= $fmt($counts['publicadas']) ?></td><td><?= $first ?></td>
    <td><?= $goal===null?'—':number_format($goal,2,',','.').' %' ?></td><td><?= $second ?></td></tr>
    <?php
};
?>
<h3>Precaptaciones · acumulado de enero a <?= $h($until) ?></h3>
<p>Consultores de la línea seleccionada · Todas las modalidades registradas por cada persona, incluso si cambió el responsable.</p>
<div class="scroll"><table><thead><tr><th>Origen</th><th>Registradas</th><th>Con tarea</th><th>Publicadas</th>
<th>Con tarea ÷ registradas</th><th>Meta a tarea</th><th>Publicadas ÷ con tarea</th></tr></thead><tbody>
<?php
if(!empty($panel['company']))foreach($panel['comparison'] as [$originName,$counts])$renderFlow($originName,$counts);
$renderFlow(!empty($panel['company'])?'Equipo al corte':'Al corte',$flow,$panel['series'][$panel['end']][1]);
if($m)$renderFlow('Solo '.\App\Services\AdvisorReview::MONTHS[$m],$panel['months'][$m]);
?>
</tbody></table></div>
<p>Contacto acreditado en el acumulado · <?= $flow['contactadas']??'Pendiente' ?>. La meta corresponde al paso a tarea. La publicación requiere un inmueble vinculado a esa tarea y no confirma su aparición en portales.</p>
<details><summary>Ver evolución acumulada y fórmulas</summary>
<p>Se cuentan precaptaciones por mes de registro. Los porcentajes del equipo se calculan con las sumas de cada etapa. Un denominador cero o datos incompletos dejan la tasa pendiente.</p>
<div class="scroll"><table><tr><th>Hasta</th><th>Precaptación a tarea</th><th>Meta a tarea</th><th>Tarea a publicación</th></tr>
<?php foreach($panel['series'] as $n=>$values):?><tr><td><?= \App\Services\AdvisorReview::MONTHS[$n] ?></td>
<?php foreach($values as $value):?><td><?= $value===null?'—':number_format($value,2,',','.').' %' ?></td><?php endforeach ?></tr><?php endforeach ?></table></div></details>
