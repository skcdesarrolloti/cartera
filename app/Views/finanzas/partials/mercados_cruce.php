<?php $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); ?>
<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>1.1 · Conciliación de publicaciones</title>
<style>body{font:16px/1.5 system-ui;color:#143956;background:#edf5fa;margin:3%}main{padding:2%;background:white;border-radius:14px}table{border-collapse:collapse;width:100%;white-space:nowrap}div{overflow:auto}th,td{text-align:right;padding:8px;border-bottom:1px solid #dce6ef}th{background:#edf5fa}td:first-child,th:first-child{text-align:left}summary,a,b{color:#006c61;cursor:pointer}details{margin-top:20px}</style>
<main><a href="?view=markets&amp;focus=growth&amp;year=<?= $year ?>&amp;periodo=<?= $m ?>">← Volver a Objetivos de Mercadeo</a>
<h1>1.1 · Tareas de captación y publicaciones</h1>
<?php if(isset($auditError)):?><p><?= $esc($auditError) ?></p>
<?php else:
$modes=[];
foreach($audit['groups'] as $group)$modes+=$group['modes'];
$published=array_sum(array_column($audit['groups'],'published'));
?>
<p>Selección de llamadas · Tareas creadas en <?= $year ?> · Resultado observado al <?= date('d/m/Y') ?></p>
<b><?= $audit['n'] ?> tareas únicas · <?= $audit['cycles'] ?> ciclos publicados · <?= $audit['refs'] ?> referencias · <?= $audit['attributed'] ?> publicaciones con área Mercadeo</b>
<p>El medio procede del listado de llamadas. La modalidad y la publicación provienen de la API de oportunidades. Una tarea puede incluir varios inmuebles. La recaptación se marca por tema o estado. Los ciclos compartidos se cuentan una vez en el total y quedan sin asignar a medios.</p>
<div><table><thead><tr><th>Medio</th><th>Tareas</th><?php foreach($modes as $mode=>$v):?><th><?= $esc($mode) ?></th><?php endforeach ?><th>Publicadas asignables</th><th>Tareas con publicación</th><th>De las publicaciones, recaptación</th></tr></thead><tbody>
<?php foreach($audit['groups'] as $name=>$g):?><tr><td><?= $esc($name) ?></td><td><?= $g['n'] ?></td><?php foreach($modes as $mode=>$v):?><td><?= $g['modes'][$mode]??0 ?></td><?php endforeach ?><td><?= $g['published'] ?></td><td><?= $g['converted'] ?></td><td><?= $g['repeat'] ?></td></tr><?php endforeach ?>
</tbody><tfoot><tr><th>Total</th><th><?= $audit['n'] ?></th><?php foreach($modes as $mode=>$v):?><th><?= array_sum(array_column(array_column($audit['groups'],'modes'),$mode)) ?></th><?php endforeach ?><th><?= $published ?></th><th><?= array_sum(array_column($audit['groups'],'converted')) ?></th><th><?= array_sum(array_column($audit['groups'],'repeat')) ?></th></tr></tfoot></table></div>
<details><summary>Ver evidencia por tarea</summary><div><table><thead><tr><?php foreach(['Tarea','Llamada · medio','Estado','Modalidad','Control','Publicación','Área','Referencia','Ciclo','Tema','Canal API','Calificación','Creación','Unidades','Captación'] as $title):?><th><?= $title ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach($audit['detail'] as $row):?><tr><?php foreach($row as $value):?><td><?= $esc($value) ?></td><?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div></details>
<p>Una tarea sin publicación comprobada puede estar en gestión. La atribución a Mercadeo exige verificar el origen. El conteo es de solo lectura.</p>
<?php endif ?></main></html>
