<?php if($year!==2026||$m): ?>
<a class="btn" href="?view=markets&amp;focus=demand&amp;trend=1&amp;year=2026&amp;month=0&amp;line=<?= $line ?>&amp;tab22=media&amp;media223=district&amp;matrix223=1#comportamiento">Matriz enero–marzo 2027 · Abrir la base anual de 2026</a>
<?php else: ?>
<section id="plan223">
<style>
#plan223 {padding:14px 0}
#plan223 [hidden]{display:none!important}
#plan223 .scroll{max-height:520px;overflow:auto}
#plan223 table{min-width:950px}
#plan223 tr>*:first-child{position:sticky;left:0;background:#eff6fa;text-align:left;z-index:1}
#plan223 thead th{position:sticky;top:0;background:#e5f2f6;z-index:2}
#plan223 tfoot th{position:sticky;bottom:0;background:#d9f1eb;z-index:2}
#plan223 thead th:first-child,#plan223 tfoot th:first-child{z-index:3}
#plan223 .trial{color:#864600;background:#fff3d8}
#plan223 .matrix-note{padding:12px;background:#eaf6f4;border-left:4px solid #00766c}
</style>
<button type="button" class="btn" id="historicButton223">Histórico por barrio</button>
<button type="button" class="btn" id="open223" aria-controls="matrix223" aria-expanded="false">Matriz barrio × medio · Enero a marzo de 2027</button>
<div id="matrix223" hidden>
<h4>Distribución de búsquedas adicionales · <?= $h($label) ?> · Primer trimestre de 2027</h4>
<p role="status" class="matrix-note"></p><progress hidden aria-label="Consultando la proyección territorial"></progress>
<button type="button" class="btn" id="again223" hidden>Reintentar</button>
<div id="table223" hidden>
<label>Oferta <select id="stage223"><option value="all">Total del trimestre</option><option value="ready">Con oferta</option><option value="reserve">Condicionadas a completar oferta</option></select></label>
<button type="button" class="btn" id="csv223">Descargar matriz CSV</button>
<p>Las dos etapas forman el total. Cada búsqueda se atribuye a un solo barrio y medio. El asterisco señala una prueba sin búsquedas locales por ese medio en la comparación. Los avisos requieren solicitud del propietario.</p>
<div class="scroll"></div>
<details><summary>Cómo se reparte y qué verificar</summary>
<p>La brecha del 2.2.1 para los primeros 90 días de 2027 se distribuye por barrio y tipo en 2.2.2.7. Se agrupan los tipos por barrio después de separar los perfiles con tres o más opciones y los que requieren completar oferta. La matriz usa los pesos de la propuesta trimestral de ocho medios y el histórico visible del 2.2.3.5. Los filtros del histórico no alteran el plan.</p>
<p>Para orientar cada cruce se propone dar un punto por búsqueda de 2026 y un cuarto por búsqueda de 2025, por la debilidad de su atribución. En arriendo se añaden tres puntos por búsqueda de 2026 con entrega y primer contacto identificado. En ventas la muestra de cierres es insuficiente. Se añade un cuarto de punto a todas las celdas para admitir pruebas. El ajuste proporcional y el redondeo conservan ambos totales. Antes de invertir, confirme precio, disponibilidad y visitas. La distribución es orientativa y no cambia metas guardadas.</p>
</details>
</div>
</div>
</section>
<?php endif ?>
