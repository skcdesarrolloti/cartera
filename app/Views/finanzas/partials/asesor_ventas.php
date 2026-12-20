<section id="resumen">
<h2><?= $supervision?'Revisión de ventas':'Desempeño en ventas' ?> · <?= $h($team[$id]['name']??'Equipo consolidado') ?> · <?= $h($salesReport['caption']) ?></h2>
<p class="muted">Metas de Presupuestos y resultados de Ejecución mensual de Ventas. Solo se evalúan meses cerrados. Sin meta positiva se deja el cumplimiento pendiente.</p>
<div class="scroll"><table>
<thead><tr><th>Actividad</th><th>Meta</th><th>Resultado</th><th>Cumplimiento</th><th>Faltan</th></tr></thead>
<tbody><?php foreach($salesReport['rows'] as $cells):?><tr>
<?php foreach($cells as $cell):?><td class="<?= $cell==='Pendiente'?'warn':'' ?>"><?= $h($cell) ?></td><?php endforeach ?>
</tr><?php endforeach ?></tbody></table></div>
<?php if(!$id):?><p>El consolidado incluye la ejecución de toda la línea, incluso de antiguos colaboradores. Las metas corresponden a las asignaciones publicadas. Selecciona un consultor para revisar su gestión.</p><?php endif ?>
<?php if($supervision):?><p>Revisa las brechas de captación y cierre. Acuerda con el consultor una acción medible, fecha y evidencia de cumplimiento.</p><?php endif ?>
<button type="button" onclick="window.print()">Imprimir informe / Guardar PDF</button>
</section>
