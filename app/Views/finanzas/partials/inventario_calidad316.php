<?php
$goalQuality=[];
foreach(['arriendo','venta'] as $opQuality)$goalQuality[$opQuality]=$qualityRecords[$opQuality]['values']['quality']??\App\Services\InventoryAvailability::goals($opQuality)['quality'];
?>
<div id="stock-quality316" hidden data-goals="<?= $h(json_encode($goalQuality)) ?>">
<h4>Calidad comercial de las nuevas captaciones · Metas <?= max(2027,$year) ?></h4>
<p><strong>¿Qué mide?</strong> Qué proporción de los inmuebles que captamos entra con condiciones verificadas para ofrecerlo al cliente. Se evalúa la ficha al aceptar la captación. Las consultas, visitas y negocios posteriores sirven para comprobar si el criterio funciona.</p>
<p><strong>Indicador mensual (%) = 100 × captaciones con 85 puntos o más al ingreso ÷ nuevas captaciones válidas del mes.</strong> La misma ficha debe tener los cinco criterios evaluados. Una verificación pendiente impide aprobarla y permanece en la base. Sin captaciones, el resultado queda sin base.</p>
<div id="stock-targetQuality316"></div>
<p><?php if(!isset($qualityRecords)): ?>Registro no disponible. Se muestran metas de referencia.<?php else: ?>Se usa la propuesta inicial cuando aún no se ha guardado una meta.<?php endif ?>
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $opQuality=>$labelQuality): ?>
<a href="?view=markets&amp;focus=review&amp;year=<?= max(2027,$year) ?>&amp;month=0&amp;line=<?= $opQuality ?>&amp;scope=<?= $opQuality ?>#kpi316">KPI de Captación y Mercadeo · <?= $labelQuality ?></a>
<?php endforeach ?> Durante el primer trimestre revise la cobertura de precios de venta y la calidad de las muestras en ambas líneas. Compare la actividad a 90 días de las fichas aprobadas y las demás dentro del mismo tipo y barrio, solo cuando hayan completado el plazo.</p>
<details><summary>¿Qué cuenta como nueva captación y cómo evitamos duplicados?</summary>
<p>Use la fecha de la primera captación válida de cada inmueble y ciclo. Excluya anulaciones, precaptaciones, traslados, retoques, reactivaciones y publicaciones repetidas. Una recaptación requiere un nuevo ciclo documentado. En mixtos evalúe las condiciones de cada operación por separado. En el consolidado cuente una vez el inmueble y ciclo, aprobado solo si cumplen ambas líneas. Calcule el año con los totales acumulados.</p>
<p>Conserve la evidencia del ingreso para medir la calidad inicial. Las correcciones posteriores se revisan aparte. Si faltan identificadores para conciliar la base, deje el corte pendiente. El registro de eventos permite identificar ciclos, pero falta validar la evidencia histórica de los cinco criterios. No se calcula un resultado real a partir de la ficha actual.</p>
</details>
<div id="stock-simQuality316">
<details><summary>Simular el cumplimiento mensual</summary>
<label>Nuevas captaciones válidas <input id="stock-baseQuality316" type="number" min="0" step="1"></label>
<label>De ellas, aprobadas <input id="stock-passQuality316" type="number" min="0" step="1"></label>
<p id="stock-monthQuality316" role="status"></p>
</details>
<h4>Simular una captación · <span id="stock-opQuality316"></span></h4>
<p>Cada criterio recibe todos sus puntos si se comprueba y cero si se incumple. Use «Pendiente» si no hay evidencia.</p>
<div class="scroll"><table><thead><tr><th>Criterio</th><th>Qué comprobar al ingreso</th><th>Puntos</th><th>Resultado</th></tr></thead><tbody id="stock-rulesQuality316"></tbody></table></div>
<p id="stock-resultQuality316" role="status"></p>
<button type="button" id="stock-clearQuality316">Reiniciar simulación</button>
<p>Simulación local sin guardar. La puntuación no es una probabilidad de cierre, no bloquea publicaciones ni modifica presupuestos o comisiones.</p>
</div>
</div>
