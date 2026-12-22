<section id="origenes">
<?php $originCompany=true;$originMonth=$m;require __DIR__.'/captaciones_panel.php'; ?>
<?php if(!empty($manager)&&!empty($mayUpdate)):?>
<details><summary>Conciliar llamadas con publicaciones · Todas las modalidades</summary>
<p>Selecciona en Llamadas el período que deseas comprobar. Se buscan las tareas creadas en <?= $year ?> y sus publicaciones hasta hoy. Las tareas de otros años quedarán sin cruce.</p>
<form method="post" action="?view=markets&amp;year=<?= (int)$year ?>&amp;periodo=<?= (int)$m ?>">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
<label>Tickets de captación <textarea name="publicationTickets" rows="4" maxlength="150000" required style="display:block;width:100%" placeholder="ID | Medio de llamada | Estado (opcional)"></textarea></label>
<p>Una fila por tarea. Admite tabulaciones o |. Usa el primer medio comprobado. Omite datos personales.</p>
<button type="submit">Verificar publicaciones</button></form></details>
<?php endif ?>
<a class="btn" href="#estrategia">Volver a las prioridades</a> <a class="btn" href="#solicitudes">Revisar solicitudes y compromisos</a>
</section>
