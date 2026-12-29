<section id="origenes">
<h2>3.3 Estrategia de captación y crecimiento del inventario</h2>
<p>Revise qué fuentes aportan inmuebles. Para cubrir una necesidad del 3.2, identifique aliados del sector y elija un beneficio adecuado. Cada inmueble captado cuenta una vez, aunque intervengan varios canales.</p>
<?php $supplyLink=static fn(array $options,string $anchor)=>'?'.http_build_query($options+['view'=>'markets','year'=>$year,'month'=>$m,'line'=>$line,'advisor'=>$selectedAdvisor]).'#'.$anchor; ?>
<nav aria-label="Recursos de captación">
<a href="<?= $h($supplyLink(['focus'=>'review','year'=>max(2027,$year),'scope'=>$line],'kpi316')) ?>">KPI de Captación · Calidad comercial y verificación inicial</a>
<a href="#objetivo-oferta">3.2 Necesidades de captación</a>
<a href="<?= $h($supplyLink(['focus'=>'relaciones','rel'=>2],'relacionamiento')) ?>">Red de relaciones</a>
<a href="<?= $h($supplyLink(['focus'=>'relaciones','rel'=>5],'relacionamiento')) ?>">Beneficios por actor</a>
<a href="<?= $h($supplyLink(['focus'=>'demand','trend'=>1,'actions'=>'club'],'acciones-mercadeo')) ?>">Actualización del Club PPH</a>
</nav>
<details><summary>¿Dónde se gestiona la promoción?</summary>
<p><a href="<?= $h($supplyLink(['focus'=>'portals','portalTab'=>'campanas'],'mercado-canales')) ?>">Mercado y publicidad</a> reúne los canales, las campañas y su atribución. La revista Esencia y los envíos se gestionan en Comercial.</p>
<p><a href="<?= $h($supplyLink(['focus'=>'demand','trend'=>1],'acciones-mercadeo')) ?>">Acciones de Mercadeo</a> reúne las intervenciones. Los informes a propietarios están en 5.8. <a href="#seguimiento">Plan y seguimiento</a> reúne el calendario y los compromisos.</p>
</details>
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
