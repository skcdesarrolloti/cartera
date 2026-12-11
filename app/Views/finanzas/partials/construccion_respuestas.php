<details id="construction-responses" class="my-3">
<summary>Respuesta del arquitecto y cotizaciones · archivos y versiones</summary>
<p class="note mt-2">PDF o XLSX sin macros, hasta 5 MB por archivo. Se conserva el original y cada revisión. Subir un archivo no lee automáticamente sus importes ni modifica el presupuesto; los valores se revisan antes de sustituir una partida.</p>
<?php if(!$readOnly): ?>
<div class="grid">
<div class="field"><label for="construction-doc-type">Tipo de soporte</label><select id="construction-doc-type" class="form-select"><option value="response">Respuesta / documento técnico del arquitecto</option><option value="quotation">Cotización para presupuesto</option></select></div>
<div class="field"><label for="construction-doc-previous">Documento nuevo o revisión</label><select id="construction-doc-previous" class="form-select"><option value="0">Documento nuevo</option></select></div>
<div class="field"><label for="construction-doc-supplier">Remitente o proveedor</label><input id="construction-doc-supplier" class="form-control" maxlength="200"></div>
<div class="field"><label for="construction-doc-reference">Referencia del documento</label><input id="construction-doc-reference" class="form-control" maxlength="200"></div>
<div class="field"><label for="construction-doc-date">Fecha del documento</label><input id="construction-doc-date" class="form-control" type="date"></div>
<div class="field"><label for="construction-doc-file">Archivo de respuesta o cotización</label><input id="construction-doc-file" class="form-control" type="file" accept=".pdf,.xlsx"></div>
</div>
<div class="field mt-2"><label for="construction-doc-notes">Observaciones del soporte</label><textarea id="construction-doc-notes" class="form-control" rows="2" maxlength="3000"></textarea></div>
<button type="button" id="construction-upload" class="btn btn-outline-primary mt-2">Guardar archivo y conservar versiones</button>
<p id="construction-upload-status" role="status" class="note mt-2"></p>
<?php endif; ?>
<details class="my-2"><summary>Archivos recibidos e historial de versiones</summary><div id="construction-document-list" class="scroll"></div></details>
<?php if(!$readOnly): ?>
<details class="my-2"><summary>Revisar una cotización y sustituir una partida</summary>
<p class="note">Elige la cotización recibida y la partida que reemplaza. No se agrega una segunda línea. Si la oferta cubre varios capítulos, distribuye y concilia sus importes antes de actualizar cada partida; no repitas el total del documento en todas ellas.</p>
<div class="grid">
<div class="field"><label for="construction-review-document">Cotización recibida</label><select id="construction-review-document" class="form-select"></select></div>
<div class="field"><label for="construction-review-row">Partida a sustituir</label><select id="construction-review-row" class="form-select"></select></div>
<div class="field"><label for="construction-review-quantity">Cantidad cotizada</label><input id="construction-review-quantity" class="form-control" inputmode="decimal"></div>
<div class="field"><label for="construction-review-unit">Unidad cotizada</label><select id="construction-review-unit" class="form-select"><option value="m2">m²</option><option value="unit">Unidad</option><option value="global">Global</option></select></div>
<div class="field"><label for="construction-review-price">Precio unitario cotizado · COP</label><input id="construction-review-price" class="form-control" inputmode="decimal"></div>
</div>
<div class="field mt-2"><label for="construction-review-notes">Observaciones de la actualización</label><textarea id="construction-review-notes" class="form-control" maxlength="1800" rows="2"></textarea></div>
<label class="d-block mt-2"><input type="checkbox" id="construction-review-confirm" class="form-check-input me-2">Revisé alcance, cantidades, impuestos, recargos y descuentos para no repetir costos.</label>
<button type="button" id="construction-prepare-quote" class="btn btn-outline-primary mt-2">Preparar sustitución de partida</button>
<p id="construction-review-status" role="status" class="note mt-2"></p>
<p class="note">La sustitución queda en edición hasta pulsar <strong>Guardar análisis sin cambiar presupuesto</strong>. Si necesitas descontar alcances incluidos en otros paquetes o retirar reservas, hazlo antes de guardar. El archivo permanece aunque no utilices su cotización.</p>
</details>
<?php endif; ?>
</details>
